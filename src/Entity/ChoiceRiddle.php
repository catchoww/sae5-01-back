<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ChoiceRiddleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ChoiceRiddleRepository::class)]
class ChoiceRiddle extends Riddle
{
    /**
     * @var array<int, array{id: string, label: string}>
     */
    #[ORM\Column]
    #[Assert\Count(min: 2, minMessage: 'A choice riddle must have at least 2 choices.')]
    private array $choices = [];

    /**
     * @var array<int, string>
     */
    #[ORM\Column]
    #[Assert\Count(min: 1, minMessage: 'A choice riddle must have at least 1 correct choice.')]
    private array $correctChoiceIds = [];

    /**
     * @return array<int, array{id: string, label: string}>
     */
    public function getChoices(): array
    {
        return $this->choices;
    }

    /**
     * @param array<int, array{id: string, label: string}> $choices
     */
    public function setChoices(array $choices): static
    {
        $this->choices = $choices;

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function getCorrectChoiceIds(): array
    {
        return $this->correctChoiceIds;
    }

    /**
     * @param array<int, string> $correctChoiceIds
     */
    public function setCorrectChoiceIds(array $correctChoiceIds): static
    {
        $this->correctChoiceIds = $correctChoiceIds;

        return $this;
    }

    /**
     * Whether the player has to tick several choices. Safe to show: it does not say which ones.
     */
    public function hasMultipleAnswers(): bool
    {
        return \count(array_unique($this->correctChoiceIds)) > 1;
    }

    #[Assert\Callback]
    public function validateCorrectChoiceIds(ExecutionContextInterface $context): void
    {
        $availableIds = array_column($this->choices, 'id');
        $invalidIds = array_diff($this->correctChoiceIds, $availableIds);

        if (!empty($invalidIds)) {
            $context->buildViolation('Correct choice ids must all exist in the choices list. Invalid: {{ ids }}')
                ->setParameter('{{ ids }}', implode(', ', $invalidIds))
                ->atPath('correctChoiceIds')
                ->addViolation();
        }
    }
}
