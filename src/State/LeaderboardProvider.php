<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\HuntLeaderboard;
use App\ApiResource\LeaderboardCrewLine;
use App\ApiResource\LeaderboardPlayerLine;
use App\Entity\User;
use App\Ranking\CrewScore;
use App\Ranking\ParticipationResult;
use App\Repository\CrewRepository;
use App\Repository\ParticipationRepository;
use App\Repository\TreasureHuntRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * GET /api/treasure_hunts/{id}/leaderboard, for the players who joined the hunt only. Players and
 * crews share one ranking: a crew member shows twice, under their own name and in their crew.
 *
 * @implements ProviderInterface<HuntLeaderboard>
 */
final readonly class LeaderboardProvider implements ProviderInterface
{
    private const TOP = 10;

    public function __construct(
        private Security $security,
        private TreasureHuntRepository $huntRepository,
        private ParticipationRepository $participationRepository,
        private CrewRepository $crewRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): HuntLeaderboard
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The hunt routes need a signed-in user.');
        }

        $hunt = $this->huntRepository->find($uriVariables['id']);
        if (null === $hunt) {
            throw new NotFoundHttpException('Chasse introuvable.');
        }

        $ownParticipation = $this->participationRepository->findOneBy(['participant' => $player, 'treasureHunt' => $hunt]);
        if (null === $ownParticipation) {
            throw new AccessDeniedHttpException('Rejoins cette chasse pour voir son classement.');
        }

        $entries = [
            ...array_filter(
                $this->participationRepository->findResultsForHunt($hunt),
                static fn (ParticipationResult $result): bool => $result->isFinished(),
            ),
            ...$this->crewRepository->scoresForHunt($hunt),
        ];
        usort($entries, static fn (ParticipationResult|CrewScore $a, ParticipationResult|CrewScore $b): int => self::rankingKey($a) <=> self::rankingKey($b));

        $ownCrewId = $ownParticipation->getCrew()?->getId();
        $leaderboard = new HuntLeaderboard();
        $leaderboard->id = $hunt->getId();
        foreach ($entries as $index => $entry) {
            $rank = $index + 1;
            $line = $entry instanceof ParticipationResult
                ? LeaderboardPlayerLine::of($rank, $entry, $entry->participationId === $ownParticipation->getId())
                : LeaderboardCrewLine::of($rank, $entry, $entry->crewId === $ownCrewId);

            if ($rank <= self::TOP || $line->mine) {
                $leaderboard->lines[] = $line;
            }
        }

        return $leaderboard;
    }

    /**
     * By time, then the first arrived, then the player before the crew so that equal lines keep one order.
     *
     * @return array{int, ?\DateTimeImmutable, int}
     */
    private static function rankingKey(ParticipationResult|CrewScore $entry): array
    {
        return $entry instanceof ParticipationResult
            ? [$entry->totalTimeSeconds ?? \PHP_INT_MAX, $entry->finishedAt, 0]
            : [$entry->totalTimeSeconds ?? \PHP_INT_MAX, $entry->arrivedAt, 1];
    }
}
