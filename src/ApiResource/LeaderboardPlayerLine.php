<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use App\Ranking\ParticipationResult;

/**
 * A finished participation in the leaderboard.
 */
final readonly class LeaderboardPlayerLine
{
    public function __construct(
        public int $rank,
        public int $participationId,
        #[ApiProperty(genId: false)]
        public RankedPlayer $player,
        public ?int $totalTimeSeconds,
        public bool $mine,
    ) {
    }

    public static function of(int $rank, ParticipationResult $result, bool $mine): self
    {
        return new self(
            $rank,
            $result->participationId,
            RankedPlayer::of($result->playerId, $result->firstName, $result->lastName),
            $result->totalTimeSeconds,
            $mine,
        );
    }
}
