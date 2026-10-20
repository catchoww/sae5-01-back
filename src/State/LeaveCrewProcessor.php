<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use App\Repository\CrewMembershipRepository;
use App\Repository\CrewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Only the membership goes: the crew stays, and so does the crew of the participations played with it.
 *
 * @implements ProcessorInterface<null, null>
 */
final readonly class LeaveCrewProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private CrewRepository $crewRepository,
        private CrewMembershipRepository $membershipRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The crew routes need a signed-in user');
        }

        $crew = $this->crewRepository->find($uriVariables['id']);
        $membership = null === $crew ? null : $this->membershipRepository->findOneBy(['crew' => $crew, 'member' => $player]);
        if (null === $membership) {
            throw new NotFoundHttpException('Tu ne fais pas partie de cet équipage.');
        }

        $this->entityManager->remove($membership);
        $this->entityManager->flush();

        return null;
    }
}
