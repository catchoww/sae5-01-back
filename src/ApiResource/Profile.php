<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use App\State\ProfileProcessor;
use App\State\ProfileProvider;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Profile of the signed-in player. It is always built from the user of the JWT,
 * so no route reads another player, and it never holds the password nor the roles.
 */
#[ApiResource(
    shortName: 'Profile',
    operations: [
        new Get(
            uriTemplate: '/me',
            description: 'Returns the profile of the signed-in player.',
            provider: ProfileProvider::class,
        ),
        new Patch(
            uriTemplate: '/me',
            description: 'Renames the signed-in player.',
            denormalizationContext: ['groups' => ['profile:write']],
            // /me has no URI variable, and API Platform only reads without one on GET: the merge
            // patch would then start from an empty Profile and lose the name that is not sent.
            read: true,
            provider: ProfileProvider::class,
            processor: ProfileProcessor::class,
        ),
    ],
)]
final class Profile
{
    public int $id;

    #[Groups(['profile:write'])]
    #[Assert\NotBlank(message: 'Indique ton prénom.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Le prénom fait au plus {{ limit }} caractères.')]
    public string $firstName;

    #[Groups(['profile:write'])]
    #[Assert\NotBlank(message: 'Indique ton nom.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Le nom fait au plus {{ limit }} caractères.')]
    public string $lastName;

    public string $email;

    public int $sealCount;

    public int $riddlesSolved;

    /** Best place among the players of a finished hunt, without the crews. */
    #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => false])]
    public ?int $bestRank = null;

    /** Sum of the times of the finished hunts. */
    public int $totalTimeSeconds;
}
