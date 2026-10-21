<?php

declare(strict_types=1);

namespace App\ApiResource;

/**
 * The crew a participation was played with, as the leaderboard shows it: never its join code.
 */
final readonly class RankedCrew
{
    public function __construct(
        public int $id,
        public string $name,
    ) {
    }
}
