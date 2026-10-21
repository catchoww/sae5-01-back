<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use App\Ranking\ParticipationResult;

/**
 * A finished participation in the leaderboard. A crew member also shows here under their own name.
 */
final readonly class LeaderboardPlayerLine
{
    public string $kind;

    public function __construct(
        public int $rank,
        public int $participationId,
        #[ApiProperty(genId: false)]
        public RankedPlayer $player,
        #[ApiProperty(genId: false)]
        public ?RankedCrew $crew,
        public ?int $totalTimeSeconds,
        public bool $mine,
    ) {
        $this->kind = 'player';
    }

    public static function of(int $rank, ParticipationResult $result, bool $mine): self
    {
        return new self(
            $rank,
            $result->participationId,
            RankedPlayer::of($result->playerId, $result->firstName, $result->lastName),
            null === $result->crewId ? null : new RankedCrew($result->crewId, (string) $result->crewName),
            $result->totalTimeSeconds,
            $mine,
        );
    }
}
