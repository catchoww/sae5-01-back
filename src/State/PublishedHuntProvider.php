<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\HuntStats;
use App\ApiResource\PublishedHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Repository\TreasureHuntRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Builds the hunts of GET /api/treasure_hunts and GET /api/treasure_hunts/{id}.
 *
 * @implements ProviderInterface<PublishedHunt>
 */
final readonly class PublishedHuntProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private TreasureHuntRepository $treasureHuntRepository,
    ) {
    }

    /**
     * @return array<int, PublishedHunt>|PublishedHunt|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|PublishedHunt|null
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The hunt routes need a signed-in user.');
        }

        if ($operation instanceof CollectionOperationInterface) {
            return array_map($this->toResource(...), $this->treasureHuntRepository->findJoinableBy($player));
        }

        $row = $this->treasureHuntRepository->findOneJoinableBy($player, (int) $uriVariables['id']);

        // A draft, an archived hunt or a hunt of the player's own team answers 404, like a missing one.
        return null === $row ? null : $this->toResource($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toResource(array $row): PublishedHunt
    {
        $hunt = new PublishedHunt();
        $hunt->id = (int) $row['id'];
        $hunt->name = (string) $row['name'];
        $hunt->description = (string) $row['description'];
        $hunt->area = (string) $row['area'];
        $hunt->difficulty = $row['difficulty'];
        $hunt->emblem = $row['emblem'];
        $hunt->emblemImageUrl = $row['emblemImagePath'];
        $hunt->publishedAt = $row['publishedAt'];
        $hunt->stats = new HuntStats(
            (int) $row['riddlesCount'],
            (int) $row['players'],
            (int) $row['finishers'],
            null === $row['record'] ? null : (int) $row['record'],
        );
        // A subquery returns the raw column value, not the enum.
        $hunt->participationStatus = ParticipationStatus::tryFrom((string) ($row['participationStatus'] ?? ''));

        return $hunt;
    }
}
