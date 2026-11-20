<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Entity\User;
use App\State\RegistrationProcessor;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Sign-up form of the player app. It creates a User and returns nothing:
 * the front signs the player in afterwards with POST /api/login.
 */
#[ApiResource(
    shortName: 'Registration',
    operations: [
        new Post(
            uriTemplate: '/register',
            status: 201,
            description: 'Creates a player account.',
            output: false,
            processor: RegistrationProcessor::class,
        ),
    ],
)]
#[UniqueEntity(fields: ['email'], entityClass: User::class, message: 'Un compte existe déjà avec cette adresse.')]
final class Registration
{
    #[Assert\NotBlank(message: 'Indique ton prénom.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Le prénom fait au plus {{ limit }} caractères.')]
    public string $firstName = '';

    #[Assert\NotBlank(message: 'Indique ton nom.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Le nom fait au plus {{ limit }} caractères.')]
    public string $lastName = '';

    #[Assert\NotBlank(message: 'Indique ton adresse universitaire.', normalizer: 'trim')]
    #[Assert\Email(message: 'Cette adresse ne ressemble pas à une adresse mail.')]
    #[Assert\Length(max: 180, maxMessage: "L'adresse fait au plus {{ limit }} caractères.")]
    public string $email = '';

    #[Assert\NotBlank(message: 'Choisis un mot de passe.')]
    #[Assert\Length(
        min: 12,
        max: 4096,
        minMessage: 'Ton mot de passe doit faire au moins {{ limit }} caractères.',
    )]
    public string $password = '';
}
