<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\CrewFixtures;
use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\Entity\Participation;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Ranking\CrewScore;
use App\Repository\CrewRepository;
use App\Tests\Support\FunctionalTester;

final class DemoCrewsCest
{
    private function crew(FunctionalTester $I, string $name): Crew
    {
        /** @var Crew $crew */
        $crew = $I->grabEntityFromRepository(Crew::class, ['name' => $name]);

        return $crew;
    }

    /**
     * The score the client's rule gives: the average total time of the members who finished.
     */
    private function expectedScore(FunctionalTester $I, Crew $crew): int
    {
        /** @var list<Participation> $finished */
        $finished = $I->grabEntitiesFromRepository(Participation::class, ['crew' => $crew, 'status' => ParticipationStatus::Finished]);
        $times = array_map(static fn (Participation $participation): int => (int) $participation->getTotalTimeSeconds(), $finished);

        return (int) round(array_sum($times) / \count($times));
    }

    private function scoreOf(FunctionalTester $I, Crew $crew): CrewScore
    {
        /** @var list<Participation> $participations */
        $participations = $I->grabEntitiesFromRepository(Participation::class, ['crew' => $crew]);
        /** @var CrewRepository $crewRepository */
        $crewRepository = $I->grabService(CrewRepository::class);

        foreach ($crewRepository->scoresForHunt($participations[0]->getTreasureHunt()) as $score) {
            if ($score->crewId === $crew->getId()) {
                return $score;
            }
        }

        $I->fail(sprintf('%s has no score.', $crew->getName()));
    }

    public function lesEcumeursHaveAFinalScore(FunctionalTester $I): void
    {
        $crew = $this->crew($I, 'Les Écumeurs');
        $score = $this->scoreOf($I, $crew);

        $I->assertSame($this->expectedScore($I, $crew), $score->totalTimeSeconds);
        $I->assertSame(2, $score->membersCounted);
        $I->assertFalse($score->isProvisional());
        $I->assertSame(CrewFixtures::ECUMEURS_JOIN_CODE, $crew->getJoinCode());
    }

    public function quartDeNuitIsProvisionalWithoutItsAbandonButWithItsFormerMember(FunctionalTester $I): void
    {
        $crew = $this->crew($I, 'Quart de Nuit');
        $score = $this->scoreOf($I, $crew);

        $I->assertSame($this->expectedScore($I, $crew), $score->totalTimeSeconds);
        $I->assertSame(3, $score->membersCounted);
        $I->assertSame(1, $score->membersPlaying);
        $I->assertTrue($score->isProvisional());

        $finishedMembers = array_filter(
            $I->grabEntitiesFromRepository(Participation::class, ['crew' => $crew, 'status' => ParticipationStatus::Finished]),
            static fn (Participation $participation): bool => [] !== $I->grabEntitiesFromRepository(CrewMembership::class, ['crew' => $crew, 'member' => $participation->getParticipant()]),
        );
        $I->assertCount(2, $finishedMembers, 'One finished member has left the crew since.');
    }

    public function theDemoPlayerBelongsToLesEcumeursAndToACrewThatHasNotPlayed(FunctionalTester $I): void
    {
        /** @var User $player */
        $player = $I->grabEntityFromRepository(User::class, ['email' => 'joueur@test.com']);
        /** @var list<CrewMembership> $memberships */
        $memberships = $I->grabEntitiesFromRepository(CrewMembership::class, ['member' => $player]);
        $crews = array_map(static fn (CrewMembership $membership): Crew => $membership->getCrew(), $memberships);

        $I->assertContains('Les Écumeurs', array_map(static fn (Crew $crew): string => $crew->getName(), $crews));
        $I->assertCount(2, $crews);
        $unplayed = array_filter($crews, static fn (Crew $crew): bool => [] === $I->grabEntitiesFromRepository(Participation::class, ['crew' => $crew]));
        $I->assertCount(1, $unplayed);
    }

    public function somebodyPlayedAlone(FunctionalTester $I): void
    {
        $solo = $I->grabEntitiesFromRepository(Participation::class, ['crew' => null, 'status' => ParticipationStatus::Finished]);
        $I->assertNotEmpty($solo);
    }

    public function nobodyPlaysTheirOwnTeamsHunt(FunctionalTester $I): void
    {
        /** @var list<Participation> $participations */
        $participations = $I->grabEntitiesFromRepository(Participation::class);
        foreach ($participations as $participation) {
            $I->assertFalse($participation->getTreasureHunt()->getTeam()->isMember($participation->getParticipant()));
        }
    }
}
