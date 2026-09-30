<?php

namespace App\Entity;

use App\Repository\AttemptRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AttemptRepository::class)]
class Attempt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(length: 255)]
    private string $submittedAnswer = "";

    #[ORM\Column]
    private bool $correct = false;

    #[ORM\Column]
    private \DateTimeImmutable $submittedAt;

    #[ORM\ManyToOne(inversedBy: 'validate')]
    #[ORM\JoinColumn(nullable: false)]
    private RiddleProgress $riddleProgress;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubmittedAnswer(): ?string
    {
        return $this->submittedAnswer;
    }

    public function setSubmittedAnswer(string $submittedAnswer): static
    {
        $this->submittedAnswer = $submittedAnswer;

        return $this;
    }

    public function isCorrect(): ?bool
    {
        return $this->correct;
    }

    public function setCorrect(bool $correct): static
    {
        $this->correct = $correct;

        return $this;
    }

    public function getSubmittedAt(): ?\DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function setSubmittedAt(\DateTimeImmutable $submittedAt): static
    {
        $this->submittedAt = $submittedAt;

        return $this;
    }

    public function getRiddleProgress(): ?RiddleProgress
    {
        return $this->riddleProgress;
    }

    public function setRiddleProgress(?RiddleProgress $riddleProgress): static
    {
        $this->riddleProgress = $riddleProgress;

        return $this;
    }
}
