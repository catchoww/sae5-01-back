<?php

declare(strict_types=1);

namespace App\Ranking;

use Symfony\Component\Serializer\Attribute\Groups;

/**
 * The score of a crew on a hunt: the average total time of its members who finished. Members who
 * abandoned do not count at all, so every counted member did every riddle.
 */
final readonly class CrewScore
{
    public function __construct(
        public int $crewId,
        public string $crewName,
        public int $huntId,
        public string $huntName,
        /** null while no member has finished */
        #[Groups(['participation:read'])]
        public ?int $totalTimeSeconds,
        public int $membersCounted,
        public int $membersPlaying,
        /** when the last counted member finished */
        public ?\DateTimeImmutable $arrivedAt,
    ) {
    }

    /**
     * The score can still change while a member who joined with the crew has neither finished nor abandoned.
     */
    #[Groups(['participation:read'])]
    public function isProvisional(): bool
    {
        return $this->membersPlaying > 0;
    }
}
