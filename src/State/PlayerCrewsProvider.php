<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\PlayerCrew;
use App\Entity\User;
use App\Repository\CrewMembershipRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * GET /api/me/crews: the crews of the signed-in player, by name.
 *
 * @implements ProviderInterface<PlayerCrew>
 */
final readonly class PlayerCrewsProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private CrewMembershipRepository $membershipRepository,
    ) {
    }

    /**
     * @return list<PlayerCrew>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The /api/me routes need a signed-in user.');
        }

        $membershipsByCrew = [];
        foreach ($this->membershipRepository->findInCrewsOf($player) as $membership) {
            $membershipsByCrew[$membership->getCrew()->getId()][] = $membership;
        }

        return array_values(array_map(
            static fn (array $memberships): PlayerCrew => PlayerCrew::of($memberships[0]->getCrew(), $memberships),
            $membershipsByCrew,
        ));
    }
}
