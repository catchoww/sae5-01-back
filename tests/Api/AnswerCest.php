<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\Participation;
use App\Entity\QrCodeRiddle;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\TreasureHunt;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class AnswerCest
{
    /** @var list<class-string<Riddle>> */
    private const array RIDDLE_TYPES = [ChoiceRiddle::class, FreeTextRiddle::class, QrCodeRiddle::class, GeoRiddle::class];

    public function anonymousGetsA401(ApiTester $I): void
    {
        $this->answer($I, 1, ['text' => 'Reims']);
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function eachTypeTakesItsRightAnswer(ApiTester $I): void
    {
        foreach (self::RIDDLE_TYPES as $type) {
            [$participationId, $riddle] = $this->playRiddleOfType($I, $type);

            $this->answer($I, $participationId, $this->rightAnswer($riddle));
            $I->seeResponseCodeIs(HttpCode::OK);

            // The exact keys: the expected answer is never sent back.
            $I->assertSame(
                ['correct' => true, 'penaltyAdded' => 0, 'attemptCount' => 1, 'finished' => false],
                $this->json($I),
                $type,
            );
            $I->seeInRepository(Participation::class, ['id' => $participationId, 'status' => ParticipationStatus::Paused]);
        }
    }

    public function eachTypeRefusesAWrongAnswerAndAddsThePenalty(ApiTester $I): void
    {
        foreach (self::RIDDLE_TYPES as $type) {
            [$participationId, $riddle] = $this->playRiddleOfType($I, $type);

            $this->answer($I, $participationId, $this->wrongAnswer($riddle));
            $I->seeResponseCodeIs(HttpCode::OK);

            $penalty = $riddle->getPenaltySeconds();
            $I->assertSame(
                ['correct' => false, 'penaltyAdded' => $penalty, 'attemptCount' => 1, 'finished' => false],
                $this->json($I),
                $type,
            );
            $I->assertSame($penalty, $I->grabFromRepository(RiddleProgress::class, 'penaltySeconds', ['participation' => $participationId]));
            $I->seeInRepository(Participation::class, ['id' => $participationId, 'status' => ParticipationStatus::InProgress]);
        }
    }

    public function theLastRightAnswerFinishesTheHunt(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);

        $I->clearEntityManager();
        $participation = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);
        $riddles = $I->grabEntitiesFromRepository(Riddle::class, ['treasureHunt' => $hunt->getId()]);
        usort($riddles, static fn (Riddle $a, Riddle $b): int => $a->getOrderInHunt() <=> $b->getOrderInHunt());
        $last = array_pop($riddles);

        // Every riddle but the last solved in 2 minutes, the last one open for 1 minute, no limit.
        $participation->setStatus(ParticipationStatus::InProgress)->setStartedAt(new \DateTimeImmutable('-10 minutes'));
        foreach ($riddles as $riddle) {
            $riddle->setTimeLimitSeconds(null);
            $progress = new RiddleProgress()
                ->setRiddle($riddle)
                ->setUnlockedAt(new \DateTimeImmutable('-10 minutes'))
                ->setSolvedAt(new \DateTimeImmutable('-8 minutes'));
            $participation->addProgress($progress);
            $I->haveInRepository($progress);
        }
        $last->setTimeLimitSeconds(null);
        $progress = new RiddleProgress()->setRiddle($last)->setUnlockedAt(new \DateTimeImmutable('-1 minute'));
        $participation->addProgress($progress);
        $I->haveInRepository($progress);

        $this->answer($I, $participationId, $this->rightAnswer($last));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertTrue($this->json($I)['finished']);

        $I->clearEntityManager();
        $finished = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);
        $I->assertSame(ParticipationStatus::Finished, $finished->getStatus());
        $I->assertNotNull($finished->getFinishedAt());
        $I->assertEqualsWithDelta(\count($riddles) * 120 + 60, $finished->getTotalTimeSeconds(), 3);
    }

    public function answeringWhilePausedGivesA409(ApiTester $I): void
    {
        [$participationId, $riddle] = $this->playRiddleOfType($I, QrCodeRiddle::class);

        $this->answer($I, $participationId, $this->rightAnswer($riddle));
        $I->seeResponseCodeIs(HttpCode::OK);
        $this->answer($I, $participationId, $this->rightAnswer($riddle));
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function anAnswerWithoutTheFieldOfItsTypeGivesA422(ApiTester $I): void
    {
        [$participationId] = $this->playRiddleOfType($I, ChoiceRiddle::class);

        $this->answer($I, $participationId, ['text' => 'b']);
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->assertSame(0, $I->grabFromRepository(RiddleProgress::class, 'attemptCount', ['participation' => $participationId]));
    }

    public function anotherPlayerGetsA403(ApiTester $I): void
    {
        [$participationId, $riddle] = $this->playRiddleOfType($I, QrCodeRiddle::class);
        $this->joinAsNewPlayer($I);

        $this->answer($I, $participationId, $this->rightAnswer($riddle));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function answer(ApiTester $I, int $participationId, array $body): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost(\sprintf('/api/participations/%d/answers', $participationId), json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     */
    private function rightAnswer(Riddle $riddle): array
    {
        return match (true) {
            // Reversed: the order of the choices must not matter.
            $riddle instanceof ChoiceRiddle => ['choiceIds' => array_reverse($riddle->getCorrectChoiceIds())],
            $riddle instanceof FreeTextRiddle => ['text' => $riddle->getAcceptedAnswers()[0]],
            $riddle instanceof QrCodeRiddle => ['token' => $riddle->getExpectedToken()],
            $riddle instanceof GeoRiddle => ['latitude' => (float) $riddle->getLatitude(), 'longitude' => (float) $riddle->getLongitude()],
            default => throw new \LogicException('Unknown riddle type.'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function wrongAnswer(Riddle $riddle): array
    {
        return match (true) {
            $riddle instanceof ChoiceRiddle => ['choiceIds' => ['not-a-choice']],
            $riddle instanceof FreeTextRiddle => ['text' => 'certainement pas ça'],
            $riddle instanceof QrCodeRiddle => ['token' => 'not-the-token'],
            // One degree north: about 111 km away.
            $riddle instanceof GeoRiddle => ['latitude' => (float) $riddle->getLatitude() + 1.0, 'longitude' => (float) $riddle->getLongitude()],
            default => throw new \LogicException('Unknown riddle type.'),
        };
    }

    /**
     * Joins a hunt as a new player and opens its riddle of the given type.
     *
     * @param class-string<Riddle> $riddleClass
     *
     * @return array{0: int, 1: Riddle}
     */
    private function playRiddleOfType(ApiTester $I, string $riddleClass): array
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);

        $riddle = $I->grabEntityFromRepository($riddleClass, ['treasureHunt' => $hunt->getId()]);
        $participation = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);
        $progress = new RiddleProgress()->setRiddle($riddle)->setUnlockedAt(new \DateTimeImmutable('-2 minutes'));
        $participation->addProgress($progress);
        $participation->setStatus(ParticipationStatus::InProgress)->setStartedAt(new \DateTimeImmutable('-2 minutes'));
        $I->haveInRepository($progress);

        return [$participationId, $riddle];
    }

    /**
     * @return array{0: int, 1: TreasureHunt}
     */
    private function joinAsNewPlayer(ApiTester $I): array
    {
        $email = \sprintf('player-%s@example.com', uniqid());
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => 'P@ssw0rd-1234',
            'firstName' => 'Grace',
            'lastName' => 'O\'Malley',
        ], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $this->signIn($I, $email, 'P@ssw0rd-1234');

        $hunt = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published])[0];
        $I->sendPost(\sprintf('/api/treasure_hunts/%d/participations', $hunt->getId()), '{}');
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
