<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\CrewJoin;
use App\ApiResource\PlayerCrew;
use App\Entity\CrewMembership;
use App\Entity\User;
use App\Repository\CrewMembershipRepository;
use App\Repository\CrewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<CrewJoin, PlayerCrew>
 */
final readonly class JoinCrewProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private CrewRepository $crewRepository,
        private CrewMembershipRepository $membershipRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlayerCrew
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The crew routes need a signed-in user.');
        }

        $crew = $this->crewRepository->findOneBy(['joinCode' => strtoupper(trim($data->code))]);
        if (null === $crew) {
            throw new NotFoundHttpException('Aucun équipage ne correspond à ce code.');
        }

        if (null !== $this->membershipRepository->findOneBy(['crew' => $crew, 'member' => $player])) {
            throw new ConflictHttpException('Tu fais déjà partie de cet équipage.');
        }

        $membership = new CrewMembership();
        $membership->setCrew($crew);
        $membership->setMember($player);
        $membership->setJoinedAt(new \DateTimeImmutable());

        $this->entityManager->persist($membership);
        $this->entityManager->flush();

        return PlayerCrew::of($crew, $this->membershipRepository->findInCrew($crew));
    }
}
