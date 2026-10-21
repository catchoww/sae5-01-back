<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Ranking\CrewScore;

/**
 * A crew in the leaderboard, ranked by the average time of its members who finished.
 */
final readonly class LeaderboardCrewLine
{
    public string $kind;

    public function __construct(
        public int $rank,
        public int $crewId,
        public string $name,
        public ?int $totalTimeSeconds,
        public int $membersCounted,
        public bool $provisional,
        public bool $mine,
    ) {
        $this->kind = 'crew';
    }

    public static function of(int $rank, CrewScore $score, bool $mine): self
    {
        return new self(
            $rank,
            $score->crewId,
            $score->crewName,
            $score->totalTimeSeconds,
            $score->membersCounted,
            $score->isProvisional(),
            $mine,
        );
    }
}
