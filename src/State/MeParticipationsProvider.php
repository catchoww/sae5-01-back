<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Participation;
use App\Entity\User;
use App\Repository\CrewRepository;
use App\Repository\ParticipationRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<Participation>
 */
final readonly class MeParticipationsProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private ParticipationRepository $participationRepository,
        private CrewRepository $crewRepository,
    ) {
    }

    /**
     * @return array<int, Participation>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Connectes toi pour voir vos chasses.');
        }

        $participations = $this->participationRepository->findPlayedBy($user);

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
