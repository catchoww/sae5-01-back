<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\FreeTextRiddle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A riddle answered by typing: the accepted answers are written one per line.
 *
 * @extends AbstractType<FreeTextRiddle>
 */
final class FreeTextRiddleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('acceptedAnswers', TextareaType::class, [
                'label' => 'Réponses acceptées',
                'help' => 'Une par ligne. Les espaces en trop sont ignorés au moment de répondre.',
                'empty_data' => '',
            ])
            ->add('caseSensitive', CheckboxType::class, [
                'label' => 'Respecter les majuscules',
                'required' => false,
            ])
            ->add('accentSensitive', CheckboxType::class, [
                'label' => 'Respecter les accents',
                'required' => false,
            ]);

        $builder->get('acceptedAnswers')->addModelTransformer(new CallbackTransformer(
            /** @param list<string>|null $answers */
            static fn (?array $answers): string => implode("\n", $answers ?? []),
            /** @return list<string> */
            static fn (?string $text): array => array_values(array_filter(
                array_map(trim(...), preg_split('/\R/', (string) $text) ?: []),
                static fn (string $line): bool => '' !== $line,
            )),
        ));
    }

    public function getParent(): string
    {
        return RiddleType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => FreeTextRiddle::class]);
    }
}
