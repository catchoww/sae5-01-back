<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Participation;
use App\Entity\Riddle;
use App\Entity\TreasureHunt;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class NextRiddleCest
{
    public function anonymousGetsA401(ApiTester $I): void
    {
        $I->sendPost('/api/participations/1/next-riddle');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function anUnknownParticipationGivesA404(ApiTester $I): void
    {
        $this->joinAsNewPlayer($I);
        $I->sendPost('/api/participations/999999/next-riddle');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function theFirstStartSetsStartedAtAndOpensTheFirstRiddle(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::OK);

        $data = $this->json($I);
        $I->assertSame('in_progress', $data['status']);
        $I->assertNotNull($data['startedAt']);
        $I->assertSame($this->riddlesInOrder($hunt)[0]->getId(), $data['currentRiddle']['id']);
        $I->assertSame(0, $data['currentRiddle']['progress']['attemptCount']);
        $I->assertSame($data['startedAt'], $data['currentRiddle']['progress']['unlockedAt']);
    }

    public function startingTwiceInARowGivesA409(ApiTester $I): void
    {
        [$participationId] = $this->joinAsNewPlayer($I);

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function theDatabaseNeverOpensTheSameRiddleTwice(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $firstRiddleId = $this->riddlesInOrder($hunt)[0]->getId();
        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::OK);

        // What a double tap wrote before the lock: a second progress for the riddle already open.
        /** @var Connection $connection */
        $connection = $I->grabService('doctrine.dbal.default_connection');
        $connection->beginTransaction();
        try {
            $I->expectThrowable(UniqueConstraintViolationException::class, static fn () => $connection->insert('riddle_progress', [
                'participation_id' => $participationId,
                'riddle_id' => $firstRiddleId,
                'unlocked_at' => '2026-11-24 10:00:00',
                'attempt_count' => 0,
                'penalty_seconds' => 0,
            ]));
        } finally {
            $connection->rollBack();
        }
    }

    public function startingAfterARightAnswerOpensTheNextRiddle(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $riddles = $this->riddlesInOrder($hunt);

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::OK);

        $this->solveRunningRiddle($I, $participationId);
        // Moved back an hour: a second start within the same second would not show it was reset.
        $participation = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);
        $participation->setStartedAt(new \DateTimeImmutable('2026-10-01T10:00:00+00:00'));
        $I->flushToDatabase();

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::OK);

        $data = $this->json($I);
        $I->assertSame($riddles[1]->getId(), $data['currentRiddle']['id']);
        // Only the first start sets startedAt.
        $I->assertSame('2026-10-01T10:00:00+00:00', $data['startedAt']);
    }

    public function nothingOpensOnceEveryRiddleIsUnlocked(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);

        foreach ($hunt->getRiddles() as $ignored) {
            $I->sendPost($this->nextRiddleUrl($participationId));
            $I->seeResponseCodeIs(HttpCode::OK);
            $this->solveRunningRiddle($I, $participationId);
        }

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function aFinishedParticipationGivesA409(ApiTester $I): void
    {
        [$participationId] = $this->joinAsNewPlayer($I);
        $participation = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);
        $participation->setStatus(ParticipationStatus::Finished);
        $I->flushToDatabase();

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function anAbandonedParticipationGivesA409(ApiTester $I): void
    {
        [$participationId] = $this->joinAsNewPlayer($I);
        $I->sendPost(sprintf('/api/participations/%d/abandon', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function anotherPlayerGetsA403(ApiTester $I): void
    {
        [$participationId] = $this->joinAsNewPlayer($I);
        $this->joinAsNewPlayer($I);

        $I->sendPost($this->nextRiddleUrl($participationId));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    private function nextRiddleUrl(int $participationId): string
    {
        return sprintf('/api/participations/%d/next-riddle', $participationId);
    }

    /**
     * "Check a player's answer" (#32) does not exist yet: the running riddle is solved directly.
     */
    private function solveRunningRiddle(ApiTester $I, int $participationId): void
    {
        $I->clearEntityManager();
        $participation = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);
        $participation->getRunningProgress()?->setSolvedAt(new \DateTimeImmutable());
        $I->flushToDatabase();
    }

    /**
     * @return list<Riddle>
     */
    private function riddlesInOrder(TreasureHunt $hunt): array
    {
        $riddles = $hunt->getRiddles()->toArray();
        usort($riddles, static fn (Riddle $a, Riddle $b): int => $a->getOrderInHunt() <=> $b->getOrderInHunt());

        return $riddles;
    }

    /**
     * @return array{0: int, 1: TreasureHunt}
     */
    private function joinAsNewPlayer(ApiTester $I): array
    {
        $email = sprintf('player-%s@example.com', uniqid());
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => 'P@ssw0rd-1234',
            'firstName' => 'Mary',
            'lastName' => 'Read',
        ], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $this->signIn($I, $email, 'P@ssw0rd-1234');

        $hunt = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published])[0];
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $hunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::CREATED);

        return [(int) $I->grabDataFromResponseByJsonPath('$.id')[0], $hunt];
    }

    private function signIn(ApiTester $I, string $email, string $password): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => $password], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->amBearerAuthenticated($I->grabDataFromResponseByJsonPath('$.token')[0]);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ApiTester $I): array
    {
        return json_decode($I->grabResponse(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
