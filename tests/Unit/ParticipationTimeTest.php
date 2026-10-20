<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\FreeTextRiddle;
use App\Entity\Participation;
use App\Entity\RiddleProgress;
use App\Tests\Support\UnitTester;
use Codeception\Test\Unit;

/**
 * The time rule of #44, checked with a fixed clock: every date is a number of seconds after T0.
 */
final class ParticipationTimeTest extends Unit
{
    private const int T0 = 1_792_000_000;
    private const int LATER = 100_000;

    protected UnitTester $tester;

    public function testARiddleSolvedUnderItsLimitCountsFromUnlockToSolve(): void
    {
        $participation = new Participation();
        $progress = $this->addRiddle($participation, unlockedAt: 0, solvedAt: 300, timeLimit: 600);

        $this->assertSame(300, $progress->elapsedSeconds($this->at(self::LATER)));
        $this->assertSame(300, $participation->elapsedSeconds($this->at(self::LATER)));
    }

    public function testARiddleSolvedOverItsLimitIsCapped(): void
    {
        $participation = new Participation();
        $this->addRiddle($participation, unlockedAt: 0, solvedAt: 900, timeLimit: 600);

        $this->assertSame(600, $participation->elapsedSeconds($this->at(self::LATER)));
    }

    public function testARunningRiddleCountsUntilNowAndStaysCapped(): void
    {
        $participation = new Participation();
        $running = $this->addRiddle($participation, unlockedAt: 0, timeLimit: 600);

        $this->assertSame(120, $running->elapsedSeconds($this->at(120)));
        $this->assertSame(600, $running->elapsedSeconds($this->at(5_000)));
    }

    public function testThePenaltiesAreAddedToTheParticipation(): void
    {
        $participation = new Participation();
        $first = $this->addRiddle($participation, unlockedAt: 0, solvedAt: 300, penalty: 30);
        $this->addRiddle($participation, unlockedAt: 400, solvedAt: 500, penalty: 60);

        // The riddle's own time leaves its penalty out; the participation adds them all.
        $this->assertSame(300, $first->elapsedSeconds($this->at(self::LATER)));
        $this->assertSame(300 + 100 + 30 + 60, $participation->elapsedSeconds($this->at(self::LATER)));
    }

    public function testAParticipationWithNoRiddleStartedIsZero(): void
    {
        $this->assertSame(0, new Participation()->elapsedSeconds($this->at(self::LATER)));
    }

    public function testALongPauseBetweenTwoRiddlesChangesNothing(): void
    {
        $participation = new Participation();
        $this->addRiddle($participation, unlockedAt: 0, solvedAt: 100);
        // The next riddle starts a day later: that day is never counted.
        $this->addRiddle($participation, unlockedAt: 86_400, solvedAt: 86_500);

        $this->assertSame(200, $participation->elapsedSeconds($this->at(self::LATER * 2)));
    }

    private function addRiddle(
        Participation $participation,
        int $unlockedAt,
        ?int $solvedAt = null,
        ?int $timeLimit = null,
        int $penalty = 0,
    ): RiddleProgress {
        $progress = new RiddleProgress()
            ->setRiddle(new FreeTextRiddle()->setTimeLimitSeconds($timeLimit))
            ->setUnlockedAt($this->at($unlockedAt))
            ->setSolvedAt(null === $solvedAt ? null : $this->at($solvedAt))
            ->setPenaltySeconds($penalty);
        $participation->addProgress($progress);

        return $progress;
    }

    private function at(int $seconds): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@'.(self::T0 + $seconds));
    }
}
