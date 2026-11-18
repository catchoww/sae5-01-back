<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\ChoiceRiddle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A riddle answered by ticking: six fixed rows, each a label and a « bonne réponse » box. An
 * empty row is no choice. The id of a choice is the letter of its row, so it stays the same
 * when its label changes.
 *
 * @extends AbstractType<ChoiceRiddle>
 */
final class ChoiceRiddleType extends AbstractType
{
    private const array IDS = ['a', 'b', 'c', 'd', 'e', 'f'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        foreach (self::IDS as $index => $id) {
            $builder
                ->add('choice_'.$id, TextType::class, [
                    'label' => \sprintf('Choix %d', $index + 1),
                    'mapped' => false,
                    'required' => $index < 2,
                ])
                ->add('correct_'.$id, CheckboxType::class, [
                    'label' => \sprintf('Le choix %d est une bonne réponse', $index + 1),
                    'mapped' => false,
                    'required' => false,
                ]);
        }

        // Fills the rows from the riddle being edited.
        $builder->addEventListener(FormEvents::POST_SET_DATA, static function (FormEvent $event): void {
            $riddle = $event->getData();
            if (!$riddle instanceof ChoiceRiddle) {
                return;
            }

            $form = $event->getForm();
            foreach ($riddle->getChoices() as $choice) {
                if ($form->has('choice_'.$choice['id'])) {
                    $form->get('choice_'.$choice['id'])->setData($choice['label']);
                    $form->get('correct_'.$choice['id'])->setData(\in_array($choice['id'], $riddle->getCorrectChoiceIds(), true));
                }
            }
        });

        // Writes the filled rows back to the riddle, before the validation runs.
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event): void {
            $riddle = $event->getData();
            if (!$riddle instanceof ChoiceRiddle) {
                return;
            }

            $form = $event->getForm();
            $choices = [];
            $correct = [];
            foreach (self::IDS as $id) {
                $label = trim((string) $form->get('choice_'.$id)->getData());
                if ('' === $label) {
                    continue;
                }
                $choices[] = ['id' => $id, 'label' => $label];
                if (true === $form->get('correct_'.$id)->getData()) {
                    $correct[] = $id;
                }
            }

            $riddle->setChoices($choices)->setCorrectChoiceIds($correct);
        });
    }

    public function getParent(): string
    {
        return RiddleType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ChoiceRiddle::class]);
    }
}
