<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Profile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Saves the new first and last name of the signed-in player.
 *
 * @implements ProcessorInterface<Profile, Profile>
 */
final readonly class ProfileProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Profile
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('The /api/me routes need a signed-in user.');
        }

        $data->firstName = trim($data->firstName);
        $data->lastName = trim($data->lastName);

        $user->setFirstName($data->firstName);
        $user->setLastName($data->lastName);
        $this->entityManager->flush();

        return $data;
    }
}
