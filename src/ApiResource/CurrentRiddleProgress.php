<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Entity\RiddleProgress;

/**
 * Where the player stands on the riddle that runs.
 */
final readonly class CurrentRiddleProgress
{
    public function __construct(
        public \DateTimeImmutable $unlockedAt,
        public int $attemptCount,
        public int $penaltySeconds,
    ) {
    }

    public static function of(RiddleProgress $progress): self
    {
        return new self(
            $progress->getUnlockedAt(),
            $progress->getAttemptCount(),
            $progress->getPenaltySeconds(),
        );
    }
}
