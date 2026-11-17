<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Attempt;
use App\Entity\Participation;
use App\Entity\RiddleProgress;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Tests\Support\FunctionalTester;

final class DemoParticipationsCest
{
    public function eachAttemptCountIsTheNumberOfAttempts(FunctionalTester $I): void
    {
        /** @var list<RiddleProgress> $progress */
        $progress = $I->grabEntitiesFromRepository(RiddleProgress::class);
        $I->assertNotEmpty($progress);

        foreach ($progress as $riddleProgress) {
            $attempts = $riddleProgress->getValidate();
            $wrong = $attempts->filter(static fn (Attempt $attempt): bool => !$attempt->isCorrect());

            $I->assertSame($attempts->count(), $riddleProgress->getAttemptCount());
            $I->assertSame($wrong->count() * $riddleProgress->getRiddle()->getPenaltySeconds(), $riddleProgress->getPenaltySeconds());
        }
    }

    public function aFinishedParticipationStoresItsCountedTime(FunctionalTester $I): void
    {
        foreach ($this->participations($I, ParticipationStatus::Finished) as $participation) {
            // elapsedSeconds() returns the stored total once there is one
            $counted = (clone $participation)->setTotalTimeSeconds(null)->elapsedSeconds($participation->getFinishedAt());

            $I->assertSame($counted, $participation->getTotalTimeSeconds());
        }
    }

    public function theRiddlesArePlayedInOrder(FunctionalTester $I): void
    {
        /** @var list<Participation> $participations */
        $participations = $I->grabEntitiesFromRepository(Participation::class);

        foreach ($participations as $participation) {
            $riddles = $participation->getTreasureHunt()->getRiddles()->getValues();
            $progress = $participation->getProgress()->getValues();
            usort($progress, static fn (RiddleProgress $a, RiddleProgress $b): int => $a->getUnlockedAt() <=> $b->getUnlockedAt());

            foreach ($progress as $index => $riddleProgress) {
                $I->assertSame($riddles[$index], $riddleProgress->getRiddle());

                if ($index > 0) {
                    $I->assertGreaterThan($progress[$index - 1]->getSolvedAt(), $riddleProgress->getUnlockedAt());
                }
            }
        }
    }

    public function theDemoHuntIsPlayedAtEachStage(FunctionalTester $I): void
    {
        $hunt = $this->demoPlayerGame($I)->getTreasureHunt();
        $games = $hunt->getParticipations();
        $ofStatus = static fn (ParticipationStatus $status) => $games->filter(static fn (Participation $p): bool => $status === $p->getStatus());

        $finishTimes = $ofStatus(ParticipationStatus::Finished)->map(static fn (Participation $p): ?int => $p->getTotalTimeSeconds())->getValues();
        $I->assertGreaterThanOrEqual(3, \count(array_unique($finishTimes)));

        $inProgress = $ofStatus(ParticipationStatus::InProgress);
        $I->assertTrue($inProgress->exists(static fn (int $key, Participation $p): bool => null !== $p->getRunningProgress()));
        $I->assertTrue($inProgress->exists(static fn (int $key, Participation $p): bool => null === $p->getRunningProgress() && !$p->getProgress()->isEmpty()));

        $registered = $ofStatus(ParticipationStatus::Registered);
        $I->assertFalse($registered->isEmpty());
        foreach ($registered as $participation) {
            $I->assertNull($participation->getStartedAt());
            $I->assertTrue($participation->getProgress()->isEmpty());
        }
    }

    public function theDemoPlayerHasARiddleToResume(FunctionalTester $I): void
    {
        $I->assertNotNull($this->demoPlayerGame($I)->getRunningProgress());
    }

    /**
     * @return list<Participation>
     */
    private function participations(FunctionalTester $I, ParticipationStatus $status): array
    {
        /** @var list<Participation> $participations */
        $participations = $I->grabEntitiesFromRepository(Participation::class, ['status' => $status]);
        $I->assertNotEmpty($participations);

        return $participations;
    }

    private function demoPlayerGame(FunctionalTester $I): Participation
    {
        /** @var User $player */
        $player = $I->grabEntityFromRepository(User::class, ['email' => 'joueur@test.com']);
        /** @var Participation $participation */
        $participation = $I->grabEntityFromRepository(Participation::class, [
            'participant' => $player,
            'status' => ParticipationStatus::InProgress,
        ]);

        return $participation;
    }
}
