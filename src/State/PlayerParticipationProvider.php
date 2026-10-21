<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\PlayerParticipation;
use App\Entity\User;
use App\Repository\ParticipationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * GET /api/participations/{id}, for its player only.
 *
 * @implements ProviderInterface<PlayerParticipation>
 */
final readonly class PlayerParticipationProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private ParticipationRepository $participationRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): PlayerParticipation
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The participation routes need a signed-in user.');
        }

        $participation = $this->participationRepository->find($uriVariables['id']);
        if (null === $participation) {
            throw new NotFoundHttpException('Participation introuvable.');
        }

        if ($participation->getParticipant()?->getId() !== $player->getId()) {
            throw new AccessDeniedHttpException("Cette participation n'est pas la tienne.");
        }

        return PlayerParticipation::of($participation);
    }
}
