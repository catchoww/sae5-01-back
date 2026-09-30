<?php

namespace App\Entity;

use App\Repository\RiddleProgressRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RiddleProgressRepository::class)]
class RiddleProgress
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column]
    private \DateTimeImmutable $unlockedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $solvedAt = null;

    #[ORM\Column]
    private int $attemptCount = 0;

    #[ORM\Column]
    private int $penaltySeconds = 0;

    #[ORM\ManyToOne(inversedBy: 'progress')]
    #[ORM\JoinColumn(nullable: false)]
    private Participation $participation;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Riddle $riddle;

    public function getId(): int
    {
        return $this->id;
    }

    public function getUnlockedAt(): ?\DateTimeImmutable
    {
        return $this->unlockedAt;
    }

    public function setUnlockedAt(\DateTimeImmutable $unlockedAt): static
    {
        $this->unlockedAt = $unlockedAt;

        return $this;
    }

    public function getSolvedAt(): ?\DateTimeImmutable
    {
        return $this->solvedAt;
    }

    public function setSolvedAt(?\DateTimeImmutable $solvedAt): static
    {
        $this->solvedAt = $solvedAt;

        return $this;
    }

    public function getAttemptCount(): ?int
    {
        return $this->attemptCount;
    }

    public function setAttemptCount(int $attemptCount): static
    {
        $this->attemptCount = $attemptCount;

        return $this;
    }

    public function getPenaltySeconds(): ?int
    {
        return $this->penaltySeconds;
    }

    public function setPenaltySeconds(int $penaltySeconds): static
    {
        $this->penaltySeconds = $penaltySeconds;

        return $this;
    }

    public function getParticipation(): ?Participation
    {
        return $this->participation;
    }

    public function setParticipation(?Participation $participation): static
    {
        $this->participation = $participation;

        return $this;
    }

    public function getRiddle(): ?Riddle
    {
        return $this->riddle;
    }

    public function setRiddle(?Riddle $riddle): static
    {
        $this->riddle = $riddle;

        return $this;
    }
}
