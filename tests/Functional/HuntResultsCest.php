<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\DemoHuntFixtures;
use App\Entity\Crew;
use App\Entity\FreeTextRiddle;
use App\Entity\Participation;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

final class HuntResultsCest
{
    private function creator(FunctionalTester $I, string $email): User
    {
        /** @var User $creator */
        $creator = $I->grabEntityFromRepository(User::class, ['email' => $email]);

        return $creator;
    }

    private function teamLedBy(FunctionalTester $I, User $leader): Team
    {
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $leader]);

        return $team;
    }

    private function publishedHuntOf(FunctionalTester $I, User $leader): TreasureHunt
    {
        $hunts = array_filter(
            $I->grabEntitiesFromRepository(TreasureHunt::class, [
                'team' => $this->teamLedBy($I, $leader),
                'status' => TreasureHuntStatus::Published,
            ]),
            static fn (TreasureHunt $hunt): bool => DemoHuntFixtures::NAME !== $hunt->getName(),
        );
        $hunt = reset($hunts);
        $I->assertInstanceOf(TreasureHunt::class, $hunt);

        return $hunt;
    }

    private function player(FunctionalTester $I, string $firstName): User
    {
        $player = new User();
        $player->setEmail(sprintf('player-%s@example.com', uniqid()));
        $player->setPassword('not-used');
        $player->setFirstName($firstName);
        $player->setLastName('Matelot');
        $I->haveInRepository($player);

        return $player;
    }

    private function riddle(FunctionalTester $I, TreasureHunt $hunt, int $orderInHunt): FreeTextRiddle
    {
        $riddle = new FreeTextRiddle();
        $riddle->setTreasureHunt($hunt);
        $riddle->setOrderInHunt($orderInHunt);
        $riddle->setQuestion(sprintf('Énigme numéro %d ?', $orderInHunt));
        $riddle->setPenaltySeconds(60);
        $riddle->setAcceptedAnswers(['réponse']);
        $I->haveInRepository($riddle);

        return $riddle;
    }

    private function participation(FunctionalTester $I, TreasureHunt $hunt, User $player, ParticipationStatus $status, ?string $startedAt): Participation
    {
        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($hunt);
        $participation->setStatus($status);
        $participation->setStartedAt(null === $startedAt ? null : new \DateTimeImmutable($startedAt));
        $I->haveInRepository($participation);

        return $participation;
    }

    private function solved(FunctionalTester $I, Participation $participation, Riddle $riddle, string $unlockedAt, string $solvedAt): void
    {
        $progress = new RiddleProgress();
        $progress->setParticipation($participation);
        $progress->setRiddle($riddle);
        $progress->setUnlockedAt(new \DateTimeImmutable($unlockedAt));
        $progress->setSolvedAt(new \DateTimeImmutable($solvedAt));
        $progress->setAttemptCount(2);
        $I->haveInRepository($progress);
    }

    public function aCreatorOutsideTheTeamGets403(FunctionalTester $I): void
    {
        $hunt = $this->publishedHuntOf($I, $this->creator($I, 'createur1@test.com'));

        $I->amLoggedInAs($this->creator($I, 'createur2@test.com'));
        $I->amOnPage(sprintf('/creator/hunts/%d/results', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function anUnknownHuntGets404(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));
        $I->amOnPage('/creator/hunts/999999/results');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function aParticipationOfAnotherHuntGets404EvenForAMemberOfBothTeams(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $ownHunt = $this->publishedHuntOf($I, $creator);
        $otherHunt = $this->publishedHuntOf($I, $this->creator($I, 'createur2@test.com'));
        $otherHunt->getTeam()->addMember($creator);
        $participation = $this->participation($I, $otherHunt, $this->player($I, 'Anne'), ParticipationStatus::InProgress, '2026-10-21 09:00');

        $I->amLoggedInAs($creator);
        $I->amOnPage(sprintf('/creator/hunts/%d/results/%d', $ownHunt->getId(), $participation->getId()));
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);

        $I->amOnPage(sprintf('/creator/hunts/%d/results/%d', $otherHunt->getId(), $participation->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function theResultsFollowTheRankingOrder(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->publishedHuntOf($I, $creator);
        $riddle = $hunt->getRiddles()->first();
        $I->assertInstanceOf(Riddle::class, $riddle);

        $slow = $this->participation($I, $hunt, $this->player($I, 'Lent'), ParticipationStatus::Finished, '2026-10-21 09:00');
        $slow->setTotalTimeSeconds(500);
        $slow->setFinishedAt(new \DateTimeImmutable('2026-10-21 09:10'));
        $fast = $this->participation($I, $hunt, $this->player($I, 'Rapide'), ParticipationStatus::Finished, '2026-10-21 09:00');
        $fast->setTotalTimeSeconds(300);
        $fast->setFinishedAt(new \DateTimeImmutable('2026-10-21 09:20'));
        $ahead = $this->participation($I, $hunt, $this->player($I, 'Avancé'), ParticipationStatus::InProgress, '2026-10-21 09:30');
        $this->solved($I, $ahead, $riddle, '2026-10-21 09:30', '2026-10-21 09:35');
        $this->participation($I, $hunt, $this->player($I, 'Matinal'), ParticipationStatus::InProgress, '2026-10-21 08:00');
        $this->participation($I, $hunt, $this->player($I, 'Inscrit'), ParticipationStatus::Registered, null);
        $I->flushToDatabase();
        $I->clearEntityManager();
        $creator = $this->creator($I, 'createur1@test.com');

        $I->amLoggedInAs($creator);
        $I->amOnPage(sprintf('/creator/hunts/%d/results', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);

        $names = array_map(trim(...), $I->grabMultiple('tbody th'));
        $ranked = array_values(array_filter($names, static fn (string $name): bool => str_ends_with($name, 'Matelot')));
        $I->assertSame(['Rapide Matelot', 'Lent Matelot', 'Avancé Matelot', 'Matinal Matelot', 'Inscrit Matelot'], $ranked);
        $I->see('5 min 00 s');
        $I->see('1 / 4');
    }

    public function theResultsShowEachCrewAndItsScore(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->publishedHuntOf($I, $creator);
        $crew = new Crew();
        $crew->setName('Les Gabiers du port');
        $crew->setJoinCode('GABIERS2');
        $crew->setCreatedAt(new \DateTimeImmutable('-1 week'));
        $I->haveInRepository($crew);

        foreach ([300, 420] as $totalTimeSeconds) {
            $member = $this->participation($I, $hunt, $this->player($I, 'Gabier'), ParticipationStatus::Finished, '2026-10-21 09:00');
            $member->setCrew($crew);
            $member->setTotalTimeSeconds($totalTimeSeconds);
            $member->setFinishedAt(new \DateTimeImmutable('2026-10-21 10:00'));
        }
        $playing = $this->participation($I, $hunt, $this->player($I, 'Mousse'), ParticipationStatus::InProgress, '2026-10-21 09:00');
        $playing->setCrew($crew);
        $I->flushToDatabase();

        $I->amLoggedInAs($creator);
        $I->amOnPage(sprintf('/creator/hunts/%d/results', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->see('Les Gabiers du port', 'tbody td');
        $I->see('Seul', 'tbody td');
        $I->see('Les Gabiers du port', 'tbody th');
        $I->see('6 min 00 s (provisoire)');
        $I->dontSee('GABIERS2');
    }

    public function aHuntNobodyJoinedShowsAnEmptyState(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        /** @var TreasureHunt $draft */
        $draft = $I->grabEntityFromRepository(TreasureHunt::class, [
            'team' => $this->teamLedBy($I, $creator),
            'status' => TreasureHuntStatus::Draft,
        ]);

        $I->amLoggedInAs($creator);
        $I->amOnPage(sprintf('/creator/hunts/%d/results', $draft->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->see("Personne n'a encore rejoint cette chasse.");
    }

    public function theDetailShowsEachRiddleInHuntOrder(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = new TreasureHunt();
        $hunt->setName('Chasse du détail');
        $hunt->setDescription('Deux énigmes, créées dans le désordre.');
        $hunt->setArea('Bâtiment M');
        $hunt->setStatus(TreasureHuntStatus::Published);
        $hunt->setTeam($this->teamLedBy($I, $creator));
        $hunt->setCreator($creator);
        $I->haveInRepository($hunt);
        $this->riddle($I, $hunt, 2);
        $first = $this->riddle($I, $hunt, 1);

        $participation = $this->participation($I, $hunt, $this->player($I, 'Anne'), ParticipationStatus::InProgress, '2026-10-21 09:00');
        $this->solved($I, $participation, $first, '2026-10-21 09:00', '2026-10-21 09:04');
        $I->clearEntityManager();

        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));
        $I->amOnPage(sprintf('/creator/hunts/%d/results/%d', $hunt->getId(), $participation->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['1', '2'], array_map(trim(...), $I->grabMultiple('tbody th')));
        $I->see('4 min 00 s');
        $I->see('Pas encore commencée');
    }
}
