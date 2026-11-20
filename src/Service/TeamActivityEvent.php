<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Something that happened in a hunt of the team: a player set off, solved a halte or found the treasure.
 * The player is named as on the leaderboard: first name and initial of the last name.
 */
final readonly class TeamActivityEvent
{
    public const string EMBARKED = 'embarked';
    public const string HALTE = 'halte';
    public const string TREASURE = 'treasure';

    public function __construct(
        public string $kind,
        public \DateTimeImmutable $happenedAt,
        public string $player,
        public ?string $crew,
        public string $hunt,
        public ?string $halte = null,
        public ?int $totalTimeSeconds = null,
    ) {
    }
}
