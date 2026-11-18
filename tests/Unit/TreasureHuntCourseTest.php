<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\FreeTextRiddle;
use App\Entity\Participation;
use App\Entity\Riddle;
use App\Entity\TreasureHunt;
use Codeception\Test\Unit;

final class TreasureHuntCourseTest extends Unit
{
    public function testTheFirstRiddleGetsOrderOne(): void
    {
        $this->assertSame(1, new TreasureHunt()->nextRiddleOrder());
    }

    public function testANewRiddleGoesAfterTheLast(): void
    {
        [$hunt] = $this->huntWith(7, 3);

        $this->assertSame(8, $hunt->nextRiddleOrder());
    }

    public function testTheNeighboursFollowTheOrderDespiteGaps(): void
    {
        [$hunt, $riddles] = $this->huntWith(40, 10, 25);

        $this->assertSame($riddles[2], $hunt->neighbourOf($riddles[1], 1));
        $this->assertSame($riddles[0], $hunt->neighbourOf($riddles[2], 1));
        $this->assertSame($riddles[1], $hunt->neighbourOf($riddles[2], -1));
    }

    public function testThereIsNoNeighbourPastTheEnds(): void
    {
        [$hunt, $riddles] = $this->huntWith(1, 2);

        $this->assertNull($hunt->neighbourOf($riddles[0], -1));
        $this->assertNull($hunt->neighbourOf($riddles[1], 1));
    }

    public function testAJoinedHuntCannotChangeItsCourse(): void
    {
        $hunt = new TreasureHunt();
        $this->assertTrue($hunt->canChangeItsCourse());

        $hunt->addParticipation(new Participation());
        $this->assertFalse($hunt->canChangeItsCourse());
    }

    /**
     * @return array{0: TreasureHunt, 1: list<Riddle>}
     */
    private function huntWith(int ...$orders): array
    {
        $hunt = new TreasureHunt();
        $riddles = [];
        foreach ($orders as $order) {
            $riddle = new FreeTextRiddle()->setOrderInHunt($order);
            $hunt->addRiddle($riddle);
            $riddles[] = $riddle;
        }

        return [$hunt, $riddles];
    }
}
