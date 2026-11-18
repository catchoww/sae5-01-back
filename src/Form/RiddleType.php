<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Riddle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields every riddle has. The image is not mapped: the controller stores the file and keeps its path.
 *
 * @extends AbstractType<Riddle>
 */
final class RiddleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $coordinate = [
            'required' => false,
            'input' => 'string',
            'scale' => 7,
            'html5' => true,
            'attr' => ['step' => 'any'],
        ];

        $builder
            ->add('question', TextareaType::class, [
                'label' => 'Question',
                'empty_data' => '',
            ])
            ->add('placeName', TextType::class, [
                'label' => 'Lieu',
                'required' => false,
                'help' => 'Où se trouve la halte : une salle, un hall, une statue…',
            ])
            ->add('placeImage', FileType::class, [
                'label' => 'Photo du lieu',
                'mapped' => false,
                'required' => false,
                'help' => 'JPEG, PNG ou WebP, 2 Mo au plus.',
                'constraints' => [
                    new Assert\File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        maxSizeMessage: 'La photo fait plus de 2 Mo.',
                        mimeTypesMessage: 'Envoie une photo JPEG, PNG ou WebP.',
                    ),
                ],
            ])
            ->add('placeLatitude', NumberType::class, ['label' => 'Latitude du lieu', 'help' => 'Facultatif. Situe la halte sur la carte, ne sert pas à la valider.'] + $coordinate)
            ->add('placeLongitude', NumberType::class, ['label' => 'Longitude du lieu'] + $coordinate)
            ->add('penaltySeconds', IntegerType::class, [
                'label' => 'Pénalité par mauvaise réponse (secondes)',
                'empty_data' => '0',
            ])
            ->add('timeLimitSeconds', IntegerType::class, [
                'label' => 'Temps limite (secondes)',
                'required' => false,
                'help' => 'Facultatif. Au-delà, le temps compté de la halte s’arrête, le joueur peut toujours répondre.',
            ]);
    }
}
