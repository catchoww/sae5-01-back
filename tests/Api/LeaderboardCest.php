<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Participation;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class LeaderboardCest
{
    private const string ARRIVAL = '2026-10-21 10:00:00';

    /**
     * Registers a player through the API and signs them in.
     */
    private function signedInPlayer(ApiTester $I, string $lastName = 'Moussaillon'): User
    {
        $email = sprintf('player-%s@example.com', uniqid());
        $password = 'P@ssw0rd-1234';

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => $password,
            'firstName' => 'Jean',
            'lastName' => $lastName,
        ], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => $password], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);

        /** @var list<string> $tokens */
        $tokens = $I->grabDataFromResponseByJsonPath('$.token');
        $I->amBearerAuthenticated($tokens[0]);

        /** @var User $player */
        $player = $I->grabEntityFromRepository(User::class, ['email' => $email]);

        return $player;
    }

    private function user(ApiTester $I, string $lastName = 'Pirate'): User
    {
        $user = new User();
        $user->setEmail(sprintf('user-%s@example.com', uniqid()));
        $user->setPassword('not-used');
        $user->setFirstName('Anne');
        $user->setLastName($lastName);
        $I->haveInRepository($user);

        return $user;
    }

    private function publishedHunt(ApiTester $I): TreasureHunt
    {
        $designer = $this->user($I);

        $team = new Team();
        $team->setName('Équipe '.uniqid());
        $team->setLeader($designer);
        $I->haveInRepository($team);

        $hunt = new TreasureHunt();
        $hunt->setName('Chasse '.uniqid());
        $hunt->setDescription('Une chasse pour les tests du classement.');
        $hunt->setArea('Bâtiment M');
        $hunt->setStatus(TreasureHuntStatus::Published);
        $hunt->setPublishedAt(new \DateTimeImmutable('-1 week'));
        $hunt->setTeam($team);
        $hunt->setCreator($designer);
        $I->haveInRepository($hunt);

        return $hunt;
    }

    private function finished(ApiTester $I, TreasureHunt $hunt, User $player, int $totalTimeSeconds, string $finishedAt = self::ARRIVAL): Participation
    {
        $participation = $this->participation($I, $hunt, $player, ParticipationStatus::Finished);
        $participation->setFinishedAt(new \DateTimeImmutable($finishedAt));
        $participation->setTotalTimeSeconds($totalTimeSeconds);
        $I->flushToDatabase();

        return $participation;
    }

    private function participation(ApiTester $I, TreasureHunt $hunt, User $player, ParticipationStatus $status): Participation
    {
        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($hunt);
        $participation->setStatus($status);
        $participation->setStartedAt(new \DateTimeImmutable('2026-10-21 09:00:00'));
        $I->haveInRepository($participation);

        return $participation;
    }

    public function anonymousGets401(ApiTester $I): void
    {
        $I->sendGet('/api/treasure_hunts/1/leaderboard');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function playerWhoDidNotJoinGets403AndUnknownHuntGets404(ApiTester $I): void
    {
        $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $this->finished($I, $hunt, $this->user($I), 300);

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->dontSeeResponseContains('Pirate');

        $I->sendGet('/api/treasure_hunts/999999/leaderboard');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function finishedParticipationsAreRankedByTimeThenArrival(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $lateTie = $this->finished($I, $hunt, $this->user($I), 300, '2026-10-21 10:05:00');
        $earlyTie = $this->finished($I, $hunt, $this->user($I), 300, '2026-10-21 10:00:00');
        $slowest = $this->finished($I, $hunt, $this->user($I), 500);
        $this->participation($I, $hunt, $this->user($I), ParticipationStatus::InProgress);
        $this->participation($I, $hunt, $this->user($I), ParticipationStatus::Abandoned);
        $mine = $this->finished($I, $hunt, $player, 400);

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(
            [$earlyTie->getId(), $lateTie->getId(), $mine->getId(), $slowest->getId()],
            $I->grabDataFromResponseByJsonPath('$.lines[*].participationId'),
        );
        $I->assertSame([1, 2, 3, 4], $I->grabDataFromResponseByJsonPath('$.lines[*].rank'));
        $I->assertSame([false, false, true, false], $I->grabDataFromResponseByJsonPath('$.lines[*].mine'));
        $I->seeResponseContainsJson([
            'participationId' => $mine->getId(),
            'player' => ['id' => $player->getId(), 'firstName' => 'Jean', 'lastNameInitial' => 'M'],
            'totalTimeSeconds' => 400,
        ]);
    }

    public function topTenThenTheOwnLineFurtherDown(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        for ($second = 1; $second <= 11; ++$second) {
            $this->finished($I, $hunt, $this->user($I), 600 + $second);
        }
        $mine = $this->finished($I, $hunt, $player, 900);

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 12], $I->grabDataFromResponseByJsonPath('$.lines[*].rank'));
        $I->seeResponseContainsJson(['rank' => 12, 'participationId' => $mine->getId(), 'mine' => true]);
    }

    public function aPlayerStillPlayingSeesTheRankingWithoutTheirLine(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $this->finished($I, $hunt, $this->user($I), 300);
        $this->participation($I, $hunt, $player, ParticipationStatus::InProgress);

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([false], $I->grabDataFromResponseByJsonPath('$.lines[*].mine'));
    }

    public function noEmailAndNoFullLastName(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $this->finished($I, $hunt, $this->user($I, 'Barbenoire'), 300);
        $this->finished($I, $hunt, $player, 400);

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->dontSeeResponseContains('@example.com');
        $I->dontSeeResponseContains('Barbenoire');
        $I->dontSeeResponseContains('Moussaillon');
    }
}
