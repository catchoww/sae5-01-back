<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Profile;
use App\Entity\User;
use App\Repository\ParticipationRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Builds the Profile of the signed-in player for GET and PATCH /api/me.
 *
 * @implements ProviderInterface<Profile>
 */
final readonly class ProfileProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private ParticipationRepository $participationRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Profile
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The /api/me routes need a signed-in user.');
        }

        $profile = new Profile();
        $profile->id = $user->getId();
        $profile->firstName = $user->getFirstName();
        $profile->lastName = $user->getLastName();
        $profile->email = $user->getEmail();
        $profile->sealCount = $this->participationRepository->countFinishedBy($user);
        $profile->riddlesSolved = $this->participationRepository->countRiddlesSolvedBy($user);
        $profile->bestRank = $this->participationRepository->bestRankOf($user);
        $profile->totalTimeSeconds = $this->participationRepository->sumFinishedTimeOf($user);

        return $profile;
    }
}
