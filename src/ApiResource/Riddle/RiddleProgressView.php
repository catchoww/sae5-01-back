<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

/**
 * Where the player stands on the running riddle.
 */
final readonly class RiddleProgressView
{
    public function __construct(
        public \DateTimeImmutable $unlockedAt,
        public int $attemptCount,
        /** Penalties already added on this riddle, in seconds. */
        public int $penaltySeconds,
    ) {
    }
}
