<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\GeoRiddle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A riddle answered by reaching a point: its latitude and longitude, and the radius around it
 * within which the player's position is accepted. That point is not the riddle's place, which
 * only situates the halte on the map.
 *
 * @extends AbstractType<GeoRiddle>
 */
final class GeoRiddleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $coordinate = [
            'required' => true,
            'input' => 'string',
            'scale' => 7,
            'html5' => true,
        ];

        $builder
            ->add('latitude', NumberType::class, [
                'label' => 'Latitude du point à atteindre',
                'help' => 'Le point où le joueur doit se tenir pour valider la halte, pas le lieu de l’énigme.',
                'attr' => ['step' => 'any', 'min' => -90, 'max' => 90, 'data-position' => 'latitude'],
            ] + $coordinate)
            ->add('longitude', NumberType::class, [
                'label' => 'Longitude du point à atteindre',
                'attr' => ['step' => 'any', 'min' => -180, 'max' => 180, 'data-position' => 'longitude'],
            ] + $coordinate)
            ->add('radiusMeter', IntegerType::class, [
                'label' => 'Rayon de validation (mètres)',
                'help' => 'De 10 à 500 m. Le GPS d’un téléphone se trompe souvent d’une vingtaine de mètres.',
                'attr' => ['min' => 10, 'max' => 500],
            ]);
    }

    public function getParent(): string
    {
        return RiddleType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => GeoRiddle::class]);
    }
}
