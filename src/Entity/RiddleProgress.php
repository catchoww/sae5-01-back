<?php

namespace App\Entity;

use App\Repository\RiddleProgressRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * A riddle is opened once per participation: the unique key keeps a double « halte suivante »
 * from opening it twice, which would leave a progress unsolved for good.
 */
#[ORM\Entity(repositoryClass: RiddleProgressRepository::class)]
#[ORM\UniqueConstraint(columns: ['participation_id', 'riddle_id'])]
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

    /**
     * @var Collection<int, Attempt>
     */
    #[ORM\OneToMany(targetEntity: Attempt::class, mappedBy: 'riddleProgress')]
    private Collection $validate;

    public function __construct()
    {
        $this->validate = new ArrayCollection();
    }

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

    /**
     * @return Collection<int, Attempt>
     */
    public function getValidate(): Collection
    {
        return $this->validate;
    }

    public function addValidate(Attempt $validate): static
    {
        if (!$this->validate->contains($validate)) {
            $this->validate->add($validate);
            $validate->setRiddleProgress($this);
        }

        return $this;
    }

    public function removeValidate(Attempt $validate): static
    {
        if ($this->validate->removeElement($validate)) {
            // set the owning side to null (unless already changed)
            if ($validate->getRiddleProgress() === $this) {
                $validate->setRiddleProgress(null);
            }
        }

        return $this;
    }

    /**
     * Counted time of this riddle, in seconds: from its unlock to its solve, or to $now while
     * it runs, capped at the riddle's time limit when it has one. Penalties are not included.
     */
    public function elapsedSeconds(\DateTimeImmutable $now): int
    {
        $end = $this->solvedAt ?? $now;
        $seconds = max(0, $end->getTimestamp() - $this->unlockedAt->getTimestamp());
        $limit = $this->riddle->getTimeLimitSeconds();

        return null === $limit ? $seconds : min($seconds, $limit);
    }
}
