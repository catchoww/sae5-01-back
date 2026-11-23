<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Repository\TeamRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Name, description, area, difficulty, emblem and team of a hunt. The team is chosen among
 * the user's teams only: a forged id of another team is refused by the form itself. The emblem
 * image and its removal are not mapped: the controller stores and deletes the file.
 *
 * @extends AbstractType<TreasureHunt>
 */
final class TreasureHuntType extends AbstractType
{
    private const array DIFFICULTY_LABELS = [
        'easy' => 'Facile',
        'medium' => 'Moyenne',
        'hard' => 'Difficile',
    ];

    private const array EMBLEM_LABELS = [
        'anchor' => 'Ancre',
        'book' => 'Livre',
        'compass' => 'Boussole',
        'crown' => 'Couronne',
        'lighthouse' => 'Phare',
        'tower' => 'Tour',
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $options['user'];

        $builder
            ->add('name', TextType::class, [
                'label' => 'Titre de la chasse',
                'empty_data' => '',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Ce que liront les joueurs',
                'help' => 'La solution des énigmes n’a rien à faire ici.',
                'empty_data' => '',
            ])
            ->add('area', TextType::class, [
                'label' => 'Zone',
                'help' => 'Où se joue la chasse : un bâtiment, une partie du campus…',
                'empty_data' => '',
            ])
            ->add('difficulty', EnumType::class, [
                'label' => 'Difficulté',
                'class' => HuntDifficulty::class,
                'choice_label' => static fn (HuntDifficulty $difficulty): string => self::DIFFICULTY_LABELS[$difficulty->value],
                'expanded' => true,
                'block_prefix' => 'hunt_difficulty',
            ])
            ->add('emblem', EnumType::class, [
                'label' => 'Emblème',
                'help' => 'L’illustration qui représente la chasse dans l’application des joueurs.',
                'class' => HuntEmblem::class,
                'choice_label' => static fn (HuntEmblem $emblem): string => self::EMBLEM_LABELS[$emblem->value],
                'expanded' => true,
                'block_prefix' => 'hunt_emblem',
            ])
            ->add('emblemImage', FileType::class, [
                'label' => 'Image de l’emblème',
                'mapped' => false,
                'required' => false,
                'help' => 'Facultatif. PNG, WebP ou JPEG, carrée, 1 Mo au plus. Elle remplace l’illustration choisie.',
                'constraints' => [
                    new Assert\Image(
                        maxSize: '1M',
                        mimeTypes: ['image/png', 'image/webp', 'image/jpeg'],
                        allowLandscape: false,
                        allowPortrait: false,
                        maxSizeMessage: 'L’image fait plus de 1 Mo.',
                        mimeTypesMessage: 'Envoie une image PNG, WebP ou JPEG.',
                        allowLandscapeMessage: 'L’image doit être carrée.',
                        allowPortraitMessage: 'L’image doit être carrée.',
                    ),
                ],
            ])
            ->add('team', EntityType::class, [
                'label' => 'Équipe',
                'class' => Team::class,
                'choice_label' => 'name',
                'invalid_message' => 'Choisis une de tes équipes.',
                'query_builder' => static fn (TeamRepository $teams): QueryBuilder => $teams->createQueryBuilder('t')
                    ->innerJoin('t.members', 'm')
                    ->where('m = :user')
                    ->setParameter('user', $user)
                    ->orderBy('t.name', 'ASC'),
            ]);

        $hunt = $options['data'] ?? null;
        if ($hunt instanceof TreasureHunt && null !== $hunt->getEmblemImagePath()) {
            $builder->add('removeEmblemImage', CheckboxType::class, [
                'label' => 'Retirer l’image et revenir à l’illustration',
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TreasureHunt::class,
        ]);
        $resolver->setRequired('user');
        $resolver->setAllowedTypes('user', User::class);
    }
}
