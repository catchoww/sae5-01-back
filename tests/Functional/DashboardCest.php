<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Crew;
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

final class DashboardCest
{
    public function theCountsMatchTheDemoDataset(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunts = [];
        foreach ($creator->getTeams() as $team) {
            array_push($hunts, ...$team->getTreasureHunts()->toArray());
        }
        $participations = array_merge(...array_map(
            static fn (TreasureHunt $hunt): array => $hunt->getParticipations()->toArray(),
            $hunts,
        ));
        $I->assertNotEmpty($participations);

        $I->amLoggedInAs($creator);
        $I->amOnPage('/creator/');
        $I->seeResponseCodeIs(HttpCode::OK);

        $expected = [
            'foam' => \count(array_filter($hunts, static fn (TreasureHunt $hunt): bool => TreasureHuntStatus::Published === $hunt->getStatus())),
            'paper' => \count(array_filter($hunts, static fn (TreasureHunt $hunt): bool => TreasureHuntStatus::Draft === $hunt->getStatus())),
            'sand' => \count(array_unique(array_map(static fn (Participation $p): int => $p->getParticipant()->getId(), $participations))),
            'gold' => \count(array_filter($participations, static fn (Participation $p): bool => ParticipationStatus::Finished === $p->getStatus())),
        ];
        foreach ($expected as $tone => $count) {
            $I->assertSame((string) $count, $I->grabTextFrom(\sprintf('.stat-%s .stat-value', $tone)));
        }
    }

    public function theDashboardGreetsTheCreatorAndIsMarkedInTheMenu(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));

        $I->amOnPage('/creator/');
        $I->see('Ahoy, ', 'h1');
        $I->seeElement('nav a[aria-current="page"][href="/creator/"]');
        $I->seeLink('Nouvelle chasse', '/creator/hunts/new');
        $I->seeLink('Tout voir les chasses', '/creator/hunts');
    }

    public function theLatestEventComesFirstWithTheCrew(FunctionalTester $I): void
    {
        $hunt = $this->publishedHuntOf($I, 'createur1@test.com');
        $crew = $this->crew($I, 'Les Mouettes du quai');
        $this->participation($I, $hunt, $this->player($I, 'Zoé'), $crew)->setStartedAt(new \DateTimeImmutable());
        $I->flushToDatabase();

        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));
        $I->amOnPage('/creator/');

        $I->see('Zoé M. avec Les Mouettes du quai vient d’embarquer', '.activity li:first-child');
        $I->see($hunt->getName(), '.activity li:first-child');
    }

    public function aSolvedRiddleShowsItsHalteInRomanNumerals(FunctionalTester $I): void
    {
        $hunt = $this->publishedHuntOf($I, 'createur1@test.com');
        $third = $hunt->getRiddles()->get(2);
        $I->assertInstanceOf(Riddle::class, $third);
        $participation = $this->participation($I, $hunt, $this->player($I, 'Yanis'));
        $participation->setStartedAt(new \DateTimeImmutable('-20 minutes'));
        $this->solved($I, $participation, $third, new \DateTimeImmutable());
        $I->flushToDatabase();

        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));
        $I->amOnPage('/creator/');

        $I->see('Yanis M. halte III', '.activity li:first-child');
    }

    public function aFinishedHuntShowsTheTreasureOnly(FunctionalTester $I): void
    {
        $hunt = $this->publishedHuntOf($I, 'createur1@test.com');
        $last = $hunt->getRiddles()->last();
        $I->assertInstanceOf(Riddle::class, $last);
        $finishedAt = new \DateTimeImmutable();
        $participation = $this->participation($I, $hunt, $this->player($I, 'Inès'));
        $participation->setStatus(ParticipationStatus::Finished)
            ->setStartedAt(new \DateTimeImmutable('-30 minutes'))
            ->setFinishedAt($finishedAt)
            ->setTotalTimeSeconds(1265);
        $this->solved($I, $participation, $last, $finishedAt);
        $I->flushToDatabase();

        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));
        $I->amOnPage('/creator/');

        $I->see('Inès M. a trouvé le trésor en 21 min 05 s', '.activity li:first-child');
        $I->dontSee('Inès M. halte');
    }

    public function anotherTeamsActivityNeverAppears(FunctionalTester $I): void
    {
        $otherHunt = $this->publishedHuntOf($I, 'createur2@test.com');
        $participation = $this->participation($I, $otherHunt, $this->player($I, 'Zéphyrin'));
        $participation->setStatus(ParticipationStatus::Finished)
            ->setStartedAt(new \DateTimeImmutable('-10 minutes'))
            ->setFinishedAt(new \DateTimeImmutable())
            ->setTotalTimeSeconds(600);
        $I->flushToDatabase();

        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));
        $I->amOnPage('/creator/');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->dontSee('Zéphyrin');
        $I->dontSee($otherHunt->getName());
    }

    private function creator(FunctionalTester $I, string $email): User
    {
        /** @var User $creator */
        $creator = $I->grabEntityFromRepository(User::class, ['email' => $email]);

        return $creator;
    }

    private function publishedHuntOf(FunctionalTester $I, string $leaderEmail): TreasureHunt
    {
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $this->creator($I, $leaderEmail)]);
        /** @var TreasureHunt $hunt */
        $hunt = $I->grabEntitiesFromRepository(TreasureHunt::class, ['team' => $team, 'status' => TreasureHuntStatus::Published])[0];

        return $hunt;
    }

    private function player(FunctionalTester $I, string $firstName): User
    {
        $player = new User();
        $player->setEmail(\sprintf('player-%s@example.com', uniqid()));
        $player->setPassword('not-used');
        $player->setFirstName($firstName);
        $player->setLastName('Matelot');
        $I->haveInRepository($player);

        return $player;
    }

    private function crew(FunctionalTester $I, string $name): Crew
    {
        $crew = new Crew();
        $crew->setName($name);
        $crew->setJoinCode('MOUETTE2');
        $crew->setCreatedAt(new \DateTimeImmutable('-1 week'));
        $I->haveInRepository($crew);

        return $crew;
    }

    private function participation(FunctionalTester $I, TreasureHunt $hunt, User $player, ?Crew $crew = null): Participation
    {
        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($hunt);
        $participation->setStatus(ParticipationStatus::InProgress);
        $participation->setCrew($crew);
        $I->haveInRepository($participation);

        return $participation;
    }

    private function solved(FunctionalTester $I, Participation $participation, Riddle $riddle, \DateTimeImmutable $solvedAt): void
    {
        $progress = new RiddleProgress();
        $progress->setParticipation($participation);
        $progress->setRiddle($riddle);
        $progress->setUnlockedAt($solvedAt->sub(new \DateInterval('PT5M')));
        $progress->setSolvedAt($solvedAt);
        $I->haveInRepository($progress);
    }
}
