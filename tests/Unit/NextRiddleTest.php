<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\FreeTextRiddle;
use App\Entity\Participation;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\TreasureHunt;
use App\Tests\Support\UnitTester;
use Codeception\Test\Unit;

/**
 * Which riddle POST /api/participations/{id}/next-riddle opens (#49).
 */
final class NextRiddleTest extends Unit
{
    protected UnitTester $tester;

    public function testTheFirstRiddleComesFirst(): void
    {
        [$participation, $riddles] = $this->participationInHunt(1, 2, 3);

        $this->assertSame($riddles[1], $participation->nextRiddle());
    }

    public function testTheOrderInHuntWinsOverTheOrderOfTheCollection(): void
    {
        // Added out of order, as an unsorted collection would hold them.
        [$participation, $riddles] = $this->participationInHunt(30, 10, 20);

        $this->assertSame($riddles[10], $participation->nextRiddle());
    }

    public function testAnUnlockedRiddleIsSkipped(): void
    {
        [$participation, $riddles] = $this->participationInHunt(1, 2, 3);
        $this->unlock($participation, $riddles[1]);

        $this->assertSame($riddles[2], $participation->nextRiddle());
    }

    public function testTheOrdersNeedNotFollowEachOther(): void
    {
        [$participation, $riddles] = $this->participationInHunt(15409, 111807, 539480);
        $this->unlock($participation, $riddles[15409]);

        $this->assertSame($riddles[111807], $participation->nextRiddle());
    }

    public function testNothingIsLeftOnceEveryRiddleIsUnlocked(): void
    {
        [$participation, $riddles] = $this->participationInHunt(1, 2);
        $this->unlock($participation, $riddles[1]);
        $this->unlock($participation, $riddles[2]);

        $this->assertNull($participation->nextRiddle());
    }

    /**
     * @return array{Participation, array<int, Riddle>} the riddles keyed by their order in the hunt
     */
    private function participationInHunt(int ...$orders): array
    {
        $hunt = new TreasureHunt();
        $riddles = [];
        foreach ($orders as $order) {
            $riddles[$order] = new FreeTextRiddle()->setOrderInHunt($order);
            $hunt->addRiddle($riddles[$order]);
        }

        return [new Participation()->setTreasureHunt($hunt), $riddles];
    }

    private function unlock(Participation $participation, Riddle $riddle): void
    {
        $participation->addProgress(
            new RiddleProgress()
                ->setRiddle($riddle)
                ->setUnlockedAt(new \DateTimeImmutable('@1792000000'))
                ->setSolvedAt(new \DateTimeImmutable('@1792000100')),
        );
    }
}
