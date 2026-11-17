<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\Entity\Participation;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;
use Doctrine\ORM\EntityManagerInterface;

final class CrewRankingCest
{
    private function signedInPlayer(ApiTester $I): User
    {
        $email = sprintf('player-%s@example.com', uniqid());
        $password = 'P@ssw0rd-1234';

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => $password,
            'firstName' => 'Jean',
            'lastName' => 'Moussaillon',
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

    private function user(ApiTester $I): User
    {
        $user = new User();
        $user->setEmail(sprintf('user-%s@example.com', uniqid()));
        $user->setPassword('not-used');
        $user->setFirstName('Anne');
        $user->setLastName('Bonny');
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
        $hunt->setDescription('Une chasse pour les tests des équipages.');
        $hunt->setArea('Bâtiment M');
        $hunt->setStatus(TreasureHuntStatus::Published);
        $hunt->setTeam($team);
        $hunt->setCreator($designer);
        $I->haveInRepository($hunt);

        return $hunt;
    }

    private function crew(ApiTester $I, User ...$members): Crew
    {
        $crew = new Crew();
        $crew->setName('Les Testeurs '.uniqid());
        $crew->setJoinCode(substr(strtoupper(uniqid()), -8));
        $crew->setCreatedAt(new \DateTimeImmutable('-1 week'));
        $I->haveInRepository($crew);

        foreach ($members as $member) {
            $membership = new CrewMembership();
            $membership->setCrew($crew);
            $membership->setMember($member);
            $membership->setJoinedAt(new \DateTimeImmutable('-1 week'));
            $I->haveInRepository($membership);
        }

        return $crew;
    }

    private function finished(ApiTester $I, TreasureHunt $hunt, User $player, ?Crew $crew, int $totalTimeSeconds, string $finishedAt = '2026-10-21 10:00'): Participation
    {
        $participation = $this->participation($I, $hunt, $player, $crew, ParticipationStatus::Finished);
        $participation->setTotalTimeSeconds($totalTimeSeconds);
        $participation->setFinishedAt(new \DateTimeImmutable($finishedAt));
        $I->flushToDatabase();

        return $participation;
    }

    private function participation(ApiTester $I, TreasureHunt $hunt, User $player, ?Crew $crew, ParticipationStatus $status): Participation
    {
        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($hunt);
        $participation->setCrew($crew);
        $participation->setStatus($status);
        $participation->setStartedAt(new \DateTimeImmutable('2026-10-21 09:00'));
        $I->haveInRepository($participation);

        return $participation;
    }

    /**
     * @return array<string, mixed>
     */
    private function crewLine(ApiTester $I, Crew $crew): array
    {
        $I->seeResponseCodeIs(HttpCode::OK);
        /** @var array{lines: list<array<string, mixed>>} $leaderboard */
        $leaderboard = json_decode($I->grabResponse(), true, 512, JSON_THROW_ON_ERROR);
        foreach ($leaderboard['lines'] as $line) {
            if ('crew' === $line['kind'] && $crew->getId() === $line['crewId']) {
                return $line;
            }
        }

        $I->fail('The crew is not in the leaderboard.');
    }

    public function twoFinishedMembersAt5And7MinutesGive6Minutes(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $mate = $this->user($I);
        $crew = $this->crew($I, $player, $mate);
        $this->finished($I, $hunt, $player, $crew, 5 * 60);
        $this->finished($I, $hunt, $mate, $crew, 7 * 60);

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $line = $this->crewLine($I, $crew);
        $I->assertSame(6 * 60, $line['totalTimeSeconds']);
        $I->assertSame(2, $line['membersCounted']);
        $I->assertFalse($line['provisional']);
        $I->assertTrue($line['mine']);
        $I->assertSame($crew->getName(), $line['name']);
        $I->dontSeeResponseContains($crew->getJoinCode());
    }

    public function aMemberStillPlayingMakesTheScoreProvisionalAndAnAbandonIsIgnored(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $playing = $this->user($I);
        $quitter = $this->user($I);
        $crew = $this->crew($I, $player, $playing, $quitter);
        $this->finished($I, $hunt, $player, $crew, 5 * 60);
        $this->participation($I, $hunt, $playing, $crew, ParticipationStatus::InProgress);
        $abandoned = $this->participation($I, $hunt, $quitter, $crew, ParticipationStatus::Abandoned);
        $abandoned->setTotalTimeSeconds(60);
        $I->flushToDatabase();

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $line = $this->crewLine($I, $crew);
        $I->assertSame(5 * 60, $line['totalTimeSeconds']);
        $I->assertSame(1, $line['membersCounted']);
        $I->assertTrue($line['provisional']);
    }

    public function aMemberWhoLeftTheCrewAfterFinishingStillCounts(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $former = $this->user($I);
        $crew = $this->crew($I, $player, $former);
        $this->finished($I, $hunt, $player, $crew, 5 * 60);
        $this->finished($I, $hunt, $former, $crew, 7 * 60);

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $I->grabService('doctrine.orm.entity_manager');
        $entityManager->remove($entityManager->getRepository(CrewMembership::class)->findOneBy(['crew' => $crew, 'member' => $former]));
        $entityManager->flush();

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $line = $this->crewLine($I, $crew);
        $I->assertSame(6 * 60, $line['totalTimeSeconds']);
        $I->assertSame(2, $line['membersCounted']);
    }

    public function playersAndCrewsShareOneRankingWithTiesToTheFirstArrived(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $fastMate = $this->user($I);
        $slowMate = $this->user($I);
        $lateCrew = $this->crew($I, $fastMate, $slowMate);
        $earlyCrew = $this->crew($I, $player);

        $fast = $this->finished($I, $hunt, $fastMate, $lateCrew, 250, '2026-10-21 10:10');
        $slow = $this->finished($I, $hunt, $slowMate, $lateCrew, 350, '2026-10-21 10:20');
        $mine = $this->finished($I, $hunt, $player, $earlyCrew, 300, '2026-10-21 10:00');
        $solo = $this->finished($I, $hunt, $this->user($I), null, 300, '2026-10-21 10:05');

        $I->sendGet(sprintf('/api/treasure_hunts/%d/leaderboard', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['player', 'player', 'crew', 'player', 'crew', 'player'], $I->grabDataFromResponseByJsonPath('$.lines[*].kind'));
        $I->assertSame([1, 2, 3, 4, 5, 6], $I->grabDataFromResponseByJsonPath('$.lines[*].rank'));
        $I->assertSame([250, 300, 300, 300, 300, 350], $I->grabDataFromResponseByJsonPath('$.lines[*].totalTimeSeconds'));
        $I->assertSame(
            [$fast->getId(), $mine->getId(), $solo->getId(), $slow->getId()],
            $I->grabDataFromResponseByJsonPath('$.lines[?(@.kind == "player")].participationId'),
        );
        $I->assertSame(
            [$earlyCrew->getId(), $lateCrew->getId()],
            $I->grabDataFromResponseByJsonPath('$.lines[?(@.kind == "crew")].crewId'),
        );
        $I->seeResponseContainsJson([
            'participationId' => $solo->getId(),
            'crew' => null,
        ]);
        $I->seeResponseContainsJson([
            'participationId' => $mine->getId(),
            'crew' => ['id' => $earlyCrew->getId(), 'name' => $earlyCrew->getName()],
        ]);
    }

    public function myParticipationsShowTheScoreOfMyCrew(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $hunt = $this->publishedHunt($I);
        $mate = $this->user($I);
        $crew = $this->crew($I, $player, $mate);
        $this->finished($I, $hunt, $mate, $crew, 7 * 60);
        $this->participation($I, $hunt, $player, $crew, ParticipationStatus::InProgress);
        $this->finished($I, $this->publishedHunt($I), $player, null, 300);

        $I->sendGet('/api/me/participations');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['crewScore' => ['totalTimeSeconds' => 7 * 60, 'provisional' => true]]);
        $I->assertCount(1, $I->grabDataFromResponseByJsonPath('$..crewScore'));
    }

    public function aCrewListsTheHuntsPlayedWithIt(ApiTester $I): void
    {
        $player = $this->signedInPlayer($I);
        $finishedHunt = $this->publishedHunt($I);
        $startedHunt = $this->publishedHunt($I);
        $crew = $this->crew($I, $player);
        $this->finished($I, $finishedHunt, $player, $crew, 300);
        $this->participation($I, $startedHunt, $player, $crew, ParticipationStatus::InProgress);

        $I->sendGet(sprintf('/api/crews/%d', $crew->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['results' => [
            ['huntId' => $finishedHunt->getId(), 'totalTimeSeconds' => 300, 'membersCounted' => 1, 'provisional' => false],
        ]]);
        $I->seeResponseContainsJson(['results' => [
            ['huntId' => $startedHunt->getId(), 'totalTimeSeconds' => null, 'membersCounted' => 0, 'provisional' => true],
        ]]);
    }
}
