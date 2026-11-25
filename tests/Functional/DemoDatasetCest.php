<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\ArchivedHuntFixtures;
use App\DataFixtures\DemoHuntFixtures;
use App\Entity\Participation;
use App\Entity\Riddle;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Repository\CrewRepository;
use App\Tests\Support\FunctionalTester;

/**
 * What the teachers find in the dataset: full leaderboards, haltes on real places, players who
 * come back from one hunt to the next.
 */
final class DemoDatasetCest
{
    public function everyPublishedHuntRanksFiveToTenLines(FunctionalTester $I): void
    {
        /** @var CrewRepository $crewRepository */
        $crewRepository = $I->grabService(CrewRepository::class);

        /** @var TreasureHunt $hunt */
        foreach ($I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published]) as $hunt) {
            $lines = \count($this->finished($hunt)) + \count($crewRepository->scoresForHunt($hunt));
            $I->assertGreaterThanOrEqual(5, $lines, (string) $hunt->getName());
            $I->assertLessThanOrEqual(10, $lines, (string) $hunt->getName());
        }
    }

    public function theHaltesOfEachHuntAreNumberedFromOne(FunctionalTester $I): void
    {
        /** @var TreasureHunt $hunt */
        foreach ($I->grabEntitiesFromRepository(TreasureHunt::class) as $hunt) {
            $orders = $hunt->getRiddles()->map(static fn (Riddle $riddle): int => (int) $riddle->getOrderInHunt())->getValues();
            $I->assertSame([] === $orders ? [] : range(1, \count($orders)), $orders, (string) $hunt->getName());
        }
    }

    public function everyHalteOnTheCampusHasAPlace(FunctionalTester $I): void
    {
        /** @var TreasureHunt $hunt */
        foreach ($I->grabEntitiesFromRepository(TreasureHunt::class) as $hunt) {
            // The defence room gets its coordinates the day before, in DemoHuntFixtures.
            if (DemoHuntFixtures::NAME === $hunt->getName()) {
                continue;
            }

            foreach ($hunt->getRiddles() as $riddle) {
                $halte = \sprintf('%s, halte %d', $hunt->getName(), $riddle->getOrderInHunt());
                $I->assertNotNull($riddle->getPlaceName(), $halte);
                $I->assertNotNull($riddle->getPlaceLatitude(), $halte);
                $I->assertNotNull($riddle->getPlaceLongitude(), $halte);
            }
        }
    }

    public function theCampusHuntsOfferARefusedAnswerToAccept(FunctionalTester $I): void
    {
        $I->amLoggedInAs($I->grabEntityFromRepository(User::class, ['email' => 'createur2@test.com']));

        foreach (['La boussole des corsaires' => ['West', 4], 'Le butin de la tour de guet' => ['Puits', 3]] as $name => [$answer, $order]) {
            /** @var TreasureHunt $hunt */
            $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['name' => $name]);
            /** @var Riddle $riddle */
            $riddle = $I->grabEntityFromRepository(Riddle::class, ['treasureHunt' => $hunt, 'orderInHunt' => $order]);

            $I->amOnPage(\sprintf('/creator/hunts/%d/results?halte=%d', $hunt->getId(), $riddle->getId()));
            $I->see("3 joueurs ont écrit «\u{a0}{$answer}\u{a0}»", '.answers-suggestion');
        }
    }

    public function somePlayersFinishedSeveralHunts(FunctionalTester $I): void
    {
        /** @var list<Participation> $finished */
        $finished = $I->grabEntitiesFromRepository(Participation::class, ['status' => ParticipationStatus::Finished]);
        $huntsByPlayer = array_count_values(array_map(static fn (Participation $participation): int => (int) $participation->getParticipant()?->getId(), $finished));

        $I->assertGreaterThanOrEqual(5, \count(array_filter($huntsByPlayer, static fn (int $hunts): bool => $hunts >= 2)));
    }

    public function theArchivedHuntKeepsItsResults(FunctionalTester $I): void
    {
        /** @var TreasureHunt $hunt */
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['name' => ArchivedHuntFixtures::NAME]);

        $I->assertSame(TreasureHuntStatus::Archived, $hunt->getStatus());
        $I->assertCount(5, $this->finished($hunt));
    }

    /**
     * @return list<Participation>
     */
    private function finished(TreasureHunt $hunt): array
    {
        return $hunt->getParticipations()
            ->filter(static fn (Participation $participation): bool => ParticipationStatus::Finished === $participation->getStatus())
            ->getValues();
    }
}
