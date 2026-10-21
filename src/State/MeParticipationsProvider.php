<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Participation;
use App\Entity\User;
use App\Repository\CrewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @implements ProviderInterface<Participation>
 */
final readonly class MeParticipationsProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private CrewRepository $crewRepository,
    ) {
    }

    /**
     * @return array<int, Participation>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        /** @var User|null $user */
        $user = $this->security->getUser();

        if (!$user) {
            throw new AccessDeniedHttpException('Vous devez être connecté pour voir vos chasses.');
        }

        $participations = $this->entityManager->getRepository(Participation::class)->findBy(
            ['participant' => $user],
            ['startedAt' => 'DESC']
        );

        $crewScores = $this->crewRepository->scoresOfTheCrewsPlayedBy($user);
        foreach ($participations as $participation) {
            $crew = $participation->getCrew();
            if (null !== $crew) {
                $participation->setCrewScore($crewScores[$crew->getId().'-'.$participation->getTreasureHunt()?->getId()] ?? null);
            }
        }

        return $participations;
    }
}
