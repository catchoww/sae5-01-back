<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\LeaderboardProvider;

#[ApiResource(
    shortName: 'Leaderboard',
    operations: [
        new Get(
            uriTemplate: '/treasure_hunts/{id}/leaderboard',
            requirements: ['id' => '\d+'],
            description: 'Ranks the finished participations of a hunt, for the players who joined it.',
            provider: LeaderboardProvider::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final class HuntLeaderboard
{
    /** The hunt's id. */
    #[ApiProperty(identifier: true)]
    public int $id;

    /** @var list<LeaderboardPlayerLine|LeaderboardCrewLine> the top of the ranking, then the signed-in player's lines when further down */
    #[ApiProperty(genId: false)]
    public array $lines = [];
}
