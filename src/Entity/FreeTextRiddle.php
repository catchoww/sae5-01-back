<?php

namespace App\Entity;

use App\Repository\FreeTextRiddleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FreeTextRiddleRepository::class)]
class FreeTextRiddle extends Riddle
{
    /**
     * @var string[]
     */
    #[ORM\Column(type: Types::JSON, nullable: false)]
    #[Assert\Count(min: 1, minMessage: 'Écris au moins une réponse acceptée.')]
    #[Assert\All([
        new Assert\Type('string'),
        new Assert\NotBlank(),
    ])]
    private array $acceptedAnswers = [];

    #[ORM\Column(type: Types::BOOLEAN, nullable: false, options: ['default' => false])]
    private bool $caseSensitive = false;

    #[ORM\Column(type: Types::BOOLEAN, nullable: false, options: ['default' => false])]
    private bool $accentSensitive = false;

    /**
     * @return string[]
     */
    public function getAcceptedAnswers(): array
    {
        return $this->acceptedAnswers;
    }

    /**
     * @param string[] $acceptedAnswers
     */
    public function setAcceptedAnswers(array $acceptedAnswers): static
    {
        $this->acceptedAnswers = $acceptedAnswers;

        return $this;
    }

    public function isCaseSensitive(): bool
    {
        return $this->caseSensitive;
    }

    public function setCaseSensitive(bool $caseSensitive): static
    {
        $this->caseSensitive = $caseSensitive;

        return $this;
    }

    public function isAccentSensitive(): bool
    {
        return $this->accentSensitive;
    }

    public function setAccentSensitive(bool $accentSensitive): static
    {
        $this->accentSensitive = $accentSensitive;

        return $this;
    }
}
