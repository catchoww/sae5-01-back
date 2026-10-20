<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Entity\Crew;
use App\State\CreateCrewProcessor;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    shortName: 'CrewCreation',
    operations: [
        new Post(
            uriTemplate: '/crews',
            description: 'Creates a crew whose first member is the signed-in player.',
            output: PlayerCrew::class,
            processor: CreateCrewProcessor::class,
        ),
    ],
)]
#[UniqueEntity(fields: ['name'], entityClass: Crew::class, message: "Ce nom d'équipage est déjà pris.")]
final class CrewCreation
{
    #[Assert\NotBlank(message: 'Donne un nom à ton équipage.', normalizer: 'trim')]
    #[Assert\Length(max: 50, maxMessage: "Le nom d'un équipage fait au plus {{ limit }} caractères.")]
    public string $name = '';
}
