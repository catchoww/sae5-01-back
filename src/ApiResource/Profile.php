<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\ProfileProvider;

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
    ],
)]
final class Profile
{
    public int $id;

    public string $firstName;

    public string $lastName;

    public string $email;

    public int $sealCount;
}
