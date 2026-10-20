<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\JoinCrewProcessor;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    shortName: 'CrewJoin',
    operations: [
        new Post(
            uriTemplate: '/crews/join',
            status: 200,
            description: 'Adds the signed-in player to the crew that has this join code.',
            output: PlayerCrew::class,
            processor: JoinCrewProcessor::class,
        ),
    ],
)]
final class CrewJoin
{
    #[Assert\NotBlank(message: "Indique le code de l'équipage.", normalizer: 'trim')]
    public string $code = '';
}
