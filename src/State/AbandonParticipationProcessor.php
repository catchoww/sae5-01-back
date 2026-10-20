<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Participation;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * An abandon is final: none of the player's times count and the hunt cannot be played again.
 *
 * @implements ProcessorInterface<null, Participation>
 */
final readonly class AbandonParticipationProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private ParticipationRepository $participationRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Participation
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

        if (ParticipationStatus::Abandoned === $participation->getStatus()) {
            throw new ConflictHttpException('Tu as déjà abandonné cette chasse.');
        }

        if (ParticipationStatus::Finished === $participation->getStatus()) {
            throw new ConflictHttpException('Tu as déjà terminé cette chasse.');
        }

        $participation->setStatus(ParticipationStatus::Abandoned);
        $this->entityManager->flush();

        return $participation;
    }
}
