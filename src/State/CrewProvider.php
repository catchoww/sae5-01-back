<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\CrewResult;
use App\ApiResource\PlayerCrew;
use App\Entity\CrewMembership;
use App\Entity\User;
use App\Repository\CrewMembershipRepository;
use App\Repository\CrewRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * GET /api/crews/{id}, for the members of the crew only.
 *
 * @implements ProviderInterface<PlayerCrew>
 */
final readonly class CrewProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private CrewRepository $crewRepository,
        private CrewMembershipRepository $membershipRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): PlayerCrew
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The crew routes need a signed-in user.');
        }

        $crew = $this->crewRepository->find($uriVariables['id']);
        if (null === $crew) {
            throw new NotFoundHttpException('Équipage introuvable.');
        }

        $memberships = $this->membershipRepository->findInCrew($crew);
        if (!array_any($memberships, static fn (CrewMembership $membership): bool => $membership->getMember()->getId() === $player->getId())) {
            throw new AccessDeniedHttpException('Tu ne fais pas partie de cet équipage.');
        }

        $playerCrew = PlayerCrew::of($crew, $memberships);
        $playerCrew->results = array_map(CrewResult::of(...), $this->crewRepository->scoresOf($crew));

        return $playerCrew;
    }
}
