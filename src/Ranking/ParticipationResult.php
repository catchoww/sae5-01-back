<?php

declare(strict_types=1);

namespace App\Ranking;

use App\Enum\ParticipationStatus;

/**
 * A participation of a hunt with what the rankings show, read in the same query as the others.
 */
final readonly class ParticipationResult
{
    public function __construct(
        public int $participationId,
        public ParticipationStatus $status,
        public ?\DateTimeImmutable $startedAt,
        public ?\DateTimeImmutable $finishedAt,
        public ?int $totalTimeSeconds,
        public int $playerId,
        public string $firstName,
        public string $lastName,
        public ?int $crewId,
        public ?string $crewName,
        public int $solvedRiddles,
        public int $penaltySeconds,
    ) {
    }

    public function isFinished(): bool
    {
        return ParticipationStatus::Finished === $this->status;
    }
}
