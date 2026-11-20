<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\ParticipationStatus;
use App\State\PublishedHuntProvider;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * A hunt as the players see it: published, never one of their own teams', and nothing
 * about its riddles but their count. Read only.
 */
#[ApiResource(
    shortName: 'TreasureHunt',
    operations: [
        new GetCollection(
            paginationEnabled: false,
            description: 'Lists the published hunts the signed-in player can join.',
        ),
        new Get(
            description: 'Returns a published hunt the signed-in player can join.',
        ),
    ],
    // API Platform drops null values by default: the front expects them.
    normalizationContext: ['groups' => ['hunt:read'], 'skip_null_values' => false],
    provider: PublishedHuntProvider::class,
)]
final class PublishedHunt
{
    #[ApiProperty(identifier: true)]
    #[Groups(['hunt:read'])]
    public int $id;

    #[Groups(['hunt:read'])]
    public string $name;

    #[Groups(['hunt:read'])]
    public string $description;

    #[Groups(['hunt:read'])]
    public string $area;

    #[Groups(['hunt:read'])]
    public HuntDifficulty $difficulty;

    /** Key of one of the emblem illustrations of the player app. */
    #[Groups(['hunt:read'])]
    public HuntEmblem $emblem;

    /** The image uploaded by the designers, shown instead of the illustration; null without one. */
    #[Groups(['hunt:read'])]
    public ?string $emblemImageUrl = null;

    #[Groups(['hunt:read'])]
    public ?\DateTimeImmutable $publishedAt = null;

    #[ApiProperty(genId: false)]
    #[Groups(['hunt:read'])]
    public HuntStats $stats;

    /** The signed-in player's participation in this hunt, or null if they have not joined it. */
    #[Groups(['hunt:read'])]
    public ?ParticipationStatus $participationStatus = null;
}
