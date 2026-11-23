<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Repository\ParticipationRepository;
use App\Repository\RiddleProgressRepository;
use App\Repository\TreasureHuntRepository;

/**
 * What the dashboard shows of the hunts of a member's teams: the four counts and the latest events.
 */
final readonly class TeamActivity
{
    private const array ROMAN = [50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];

    public function __construct(
        private TreasureHuntRepository $treasureHuntRepository,
        private ParticipationRepository $participationRepository,
        private RiddleProgressRepository $riddleProgressRepository,
    ) {
    }

    /**
     * @return array{published: int, drafts: int, players: int, finishers: int}
     */
    public function counts(User $member): array
    {
        return $this->treasureHuntRepository->countPublishedAndDraftsFor($member)
            + $this->participationRepository->countPlayersFor($member);
    }

    /**
     * The latest events of the team's hunts, newest first. Each kind is read with the same limit,
     * so the merged list holds the true latest ones.
     *
     * @return list<TeamActivityEvent>
     */
    public function latestEvents(User $member, int $limit = 5): array
    {
        $events = [];

        foreach ($this->participationRepository->findLatestStartsFor($member, $limit) as $row) {
            $events[] = $this->event(TeamActivityEvent::EMBARKED, $row);
        }
        foreach ($this->riddleProgressRepository->findLatestSolvesFor($member, $limit) as $row) {
            $events[] = $this->event(TeamActivityEvent::HALTE, $row, halte: self::roman((int) $row['halte']));
        }
        foreach ($this->participationRepository->findLatestFinishesFor($member, $limit) as $row) {
            $events[] = $this->event(TeamActivityEvent::TREASURE, $row, totalTimeSeconds: $row['totalTimeSeconds']);
        }

        usort($events, static fn (TeamActivityEvent $a, TeamActivityEvent $b): int => $b->happenedAt <=> $a->happenedAt);

        return \array_slice($events, 0, $limit);
    }

    /**
     * @param array{happenedAt: \DateTimeImmutable, firstName: string, lastName: string, crewName: ?string, huntName: string} $row
     */
    private function event(string $kind, array $row, ?string $halte = null, ?int $totalTimeSeconds = null): TeamActivityEvent
    {
        return new TeamActivityEvent(
            $kind,
            $row['happenedAt'],
            \sprintf('%s %s.', $row['firstName'], mb_strtoupper(mb_substr($row['lastName'], 0, 1))),
            $row['crewName'],
            $row['huntName'],
            $halte,
            $totalTimeSeconds,
        );
    }

    private static function roman(int $number): string
    {
        $roman = '';
        foreach (self::ROMAN as $value => $letters) {
            while ($number >= $value) {
                $roman .= $letters;
                $number -= $value;
            }
        }

        return $roman;
    }
}
