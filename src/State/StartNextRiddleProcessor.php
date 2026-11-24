<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\ParticipationDetail;
use App\Entity\RiddleProgress;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "C'est parti" and "Énigme suivante": opens the next riddle, whose clock starts now. The time
 * between two riddles is never counted, since a riddle only counts from its unlock.
 *
 * @implements ProcessorInterface<null, ParticipationDetail>
 */
final readonly class StartNextRiddleProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private ParticipationRepository $participationRepository,
        private ClockInterface $clock,
        private ParticipationDetailProvider $participationDetailProvider,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ParticipationDetail
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The participation routes need a signed-in user.');
        }

        $participation = $this->participationRepository->findWithRiddles((int) $uriVariables['id']);
        if (null === $participation) {
            throw new NotFoundHttpException('Participation introuvable.');
        }

        if ($participation->getParticipant()?->getId() !== $player->getId()) {
            throw new AccessDeniedHttpException("Cette participation n'est pas la tienne.");
        }

        if (ParticipationStatus::Finished === $participation->getStatus()) {
            throw new ConflictHttpException('Tu as déjà terminé cette chasse.');
        }

        if (ParticipationStatus::Abandoned === $participation->getStatus()) {
            throw new ConflictHttpException('Tu as abandonné cette chasse.');
        }

        if (null !== $participation->getRunningProgress()) {
            throw new ConflictHttpException("Termine d'abord l'énigme en cours.");
        }

        $riddle = $participation->nextRiddle();
        if (null === $riddle) {
            throw new ConflictHttpException('Il ne reste aucune énigme à ouvrir.');
        }

        $now = $this->clock->now();
        $progress = new RiddleProgress()
            ->setRiddle($riddle)
            ->setUnlockedAt($now);
        $participation->addProgress($progress);
        $participation->setStatus(ParticipationStatus::InProgress);
        if (null === $participation->getStartedAt()) {
            $participation->setStartedAt($now);
        }

        $this->entityManager->persist($progress);
        $this->entityManager->flush();

        // The same answer as GET /api/participations/{id}, with the riddle just opened.
        $detail = $this->participationDetailProvider->provide($operation, $uriVariables, $context);
        if (null === $detail) {
            throw new \LogicException('The participation was just updated, it must still exist.');
        }

        return $detail;
    }
}
