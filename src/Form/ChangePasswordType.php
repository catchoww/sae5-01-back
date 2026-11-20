<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * The new password follows the sign-up rules of RegistrationFormType.
 *
 * @extends AbstractType<array{currentPassword: ?string, newPassword: ?string}>
 */
final class ChangePasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [
                    new UserPassword(message: 'Ce n’est pas ton mot de passe actuel.'),
                ],
            ])
            ->add('newPassword', PasswordType::class, [
                'label' => 'Nouveau mot de passe',
                'attr' => [
                    'autocomplete' => 'new-password',
                    'placeholder' => 'Douze caractères au moins',
                ],
                'constraints' => [
                    new NotBlank(message: 'Choisis un mot de passe.'),
                    new Length(
                        min: 12,
                        max: 4096,
                        minMessage: 'Ton mot de passe doit faire au moins {{ limit }} caractères.',
                    ),
                ],
            ]);
    }
}
