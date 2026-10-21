<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\State\CrewProvider;
use App\State\LeaveCrewProcessor;
use App\State\PlayerCrewsProvider;

/**
 * Never build one for a non-member: anyone holding the join code can join the crew.
 */
#[ApiResource(
    shortName: 'Crew',
    operations: [
        new GetCollection(
            uriTemplate: '/me/crews',
            paginationEnabled: false,
            description: 'Lists the crews of the signed-in player.',
            provider: PlayerCrewsProvider::class,
        ),
        new Get(
            uriTemplate: '/crews/{id}',
            requirements: ['id' => '\d+'],
            description: 'Returns a crew of the signed-in player.',
            provider: CrewProvider::class,
        ),
        new Delete(
            uriTemplate: '/crews/{id}/members/me',
            requirements: ['id' => '\d+'],
            description: 'Makes the signed-in player leave the crew. The crew stays, even empty.',
            read: false,
            processor: LeaveCrewProcessor::class,
        ),
    ],
)]
final class PlayerCrew
{
    #[ApiProperty(identifier: true)]
    public int $id;

    public string $name;

    public string $joinCode;

    /** @var list<CrewMember> */
    #[ApiProperty(genId: false)]
    public array $members = [];

    /** @var list<CrewResult>|null the hunts played with the crew, only in GET /crews/{id} */
    #[ApiProperty(genId: false)]
    public ?array $results = null;

    /**
     * @param list<CrewMembership> $memberships all the memberships of the crew, oldest first
     */
    public static function of(Crew $crew, array $memberships): self
    {
        $playerCrew = new self();
        $playerCrew->id = $crew->getId();
        $playerCrew->name = $crew->getName();
        $playerCrew->joinCode = $crew->getJoinCode();
        $playerCrew->members = array_map(CrewMember::of(...), $memberships);

        return $playerCrew;
    }
}
