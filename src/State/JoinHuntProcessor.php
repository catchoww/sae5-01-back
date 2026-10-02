<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Participation;
use App\Entity\RiddleProgress;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<mixed, Participation>
 */
final readonly class JoinHuntProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Participation
    {
        /** @var User|null $user */
        $user = $this->security->getUser();

        if (!$user) {
            throw new AccessDeniedHttpException('Vous devez être connecté pour rejoindre une chasse.');
        }

        $huntId = $uriVariables['id'] ?? null;
        $hunt = $this->entityManager->getRepository(TreasureHunt::class)->find($huntId);

        if (!$hunt) {
            throw new NotFoundHttpException('Chasse au trésor introuvable.');
        }

        if ($hunt->getTeam()->isMember($user)) {
            throw new AccessDeniedHttpException('Vous ne pouvez pas participer à une chasse créée par votre propre équipe.');
        }

        $existingParticipation = $this->entityManager->getRepository(Participation::class)->findOneBy([
            'participant' => $user,
            'treasureHunt' => $hunt,
        ]);

        if ($existingParticipation) {
            throw new ConflictHttpException('Vous participez déjà à cette chasse au trésor.');
        }

        $participation = new Participation();
        $participation->setParticipant($user);
        $participation->setTreasureHunt($hunt);
        $participation->setStatus(ParticipationStatus::InProgress);
        $participation->setStartedAt(new \DateTimeImmutable());

        $firstRiddle = $hunt->getRiddles()->first();
        if ($firstRiddle) {
            $progress = new RiddleProgress();
            $progress->setParticipation($participation);
            $progress->setRiddle($firstRiddle);
            $progress->setUnlockedAt(new \DateTimeImmutable());

            $this->entityManager->persist($progress);
        }

        $this->entityManager->persist($participation);
        $this->entityManager->flush();

        return $participation;
    }
}
