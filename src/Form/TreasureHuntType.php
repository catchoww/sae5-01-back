<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Repository\TeamRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Name, description and team of a hunt. The team is chosen among the user's teams only:
 * a forged id of another team is refused by the form itself.
 *
 * @extends AbstractType<TreasureHunt>
 */
final class TreasureHuntType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $options['user'];

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la chasse',
                'empty_data' => '',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'help' => 'Ce que les joueurs lisent avant de rejoindre la chasse.',
                'empty_data' => '',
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
