<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\HuntLeaderboard;
use App\ApiResource\LeaderboardPlayerLine;
use App\Entity\User;
use App\Ranking\ParticipationResult;
use App\Repository\ParticipationRepository;
use App\Repository\TreasureHuntRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * GET /api/treasure_hunts/{id}/leaderboard, for the players who joined the hunt only.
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

        $finished = array_values(array_filter(
            $this->participationRepository->findResultsForHunt($hunt),
            static fn (ParticipationResult $result): bool => $result->isFinished(),
        ));

        $leaderboard = new HuntLeaderboard();
        $leaderboard->id = $hunt->getId();
        foreach ($finished as $index => $result) {
            $rank = $index + 1;
            $mine = $result->participationId === $ownParticipation->getId();
            if ($rank <= self::TOP || $mine) {
                $leaderboard->lines[] = LeaderboardPlayerLine::of($rank, $result, $mine);
            }
        }

        return $leaderboard;
    }
}
