<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\CrewCreation;
use App\ApiResource\PlayerCrew;
use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\Entity\User;
use App\Service\JoinCodeGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProcessorInterface<CrewCreation, PlayerCrew>
 */
final readonly class CreateCrewProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private JoinCodeGenerator $joinCodeGenerator,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlayerCrew
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The crew routes need a signed-in user.');
        }

        $now = new \DateTimeImmutable();

        $crew = new Crew();
        $crew->setName(trim($data->name));
        $crew->setJoinCode($this->joinCodeGenerator->generate());
        $crew->setCreatedAt($now);

        $membership = new CrewMembership();
        $membership->setCrew($crew);
        $membership->setMember($player);
        $membership->setJoinedAt($now);

        $this->entityManager->persist($crew);
        $this->entityManager->persist($membership);
        $this->entityManager->flush();

        return PlayerCrew::of($crew, [$membership]);
    }
}
