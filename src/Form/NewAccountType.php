<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Team;
use App\Entity\User;
use App\Repository\TeamRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * An account a leader creates for one of the teams they lead. The password is a temporary one,
 * with the sign-up rules: its owner changes it on their profile.
 *
 * @extends AbstractType<User>
 */
final class NewAccountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $leader */
        $leader = $options['leader'];

        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
                'empty_data' => '',
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nom',
                'empty_data' => '',
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse universitaire',
                'help' => 'Elle servira à se connecter.',
                'empty_data' => '',
            ])
            ->add('temporaryPassword', PasswordType::class, [
                'label' => 'Mot de passe temporaire',
                'help' => '12 caractères au moins. Transmets-le à son propriétaire : il le changera dans son profil.',
                'mapped' => false,
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank(message: 'Choisis un mot de passe temporaire.'),
                    new Length(
                        min: 12,
                        max: 4096,
                        minMessage: 'Le mot de passe doit faire au moins {{ limit }} caractères.',
                    ),
                ],
            ])
            ->add('team', EntityType::class, [
                'label' => 'Équipe',
                'help' => 'Le compte rejoint cette équipe.',
                'class' => Team::class,
                'choice_label' => 'name',
                'mapped' => false,
                'invalid_message' => 'Choisis une des équipes que tu diriges.',
                'query_builder' => static fn (TeamRepository $teams): QueryBuilder => $teams->createQueryBuilder('t')
                    ->where('t.leader = :leader')
                    ->setParameter('leader', $leader)
                    ->orderBy('t.name', 'ASC'),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
        $resolver->setRequired('leader');
        $resolver->setAllowedTypes('leader', User::class);
    }
}
