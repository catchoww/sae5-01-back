<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\ApiResource\AnswerResult;
use App\ApiResource\HuntJoin;
use App\ApiResource\RiddleAnswer;
use App\Enum\ParticipationStatus;
use App\Ranking\CrewScore;
use App\Repository\ParticipationRepository;
use App\State\AbandonParticipationProcessor;
use App\State\JoinHuntProcessor;
use App\State\MeParticipationsProvider;
use App\State\SubmitAnswerProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

#[ORM\Entity(repositoryClass: ParticipationRepository::class)]
#[ORM\UniqueConstraint(columns: ['participant_id', 'treasure_hunt_id'])]
#[UniqueEntity(
    fields: ['participant', 'treasureHunt'],
    message: 'Tu participes déjà à cette chasse.',
    errorPath: 'treasureHunt',
)]
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/me/participations',
            provider: MeParticipationsProvider::class,
        ),
        new Post(
            uriTemplate: '/treasure_hunts/{id}/participations',
            description: 'Registers the signed-in player to the hunt, alone or with one of their crews.',
            input: HuntJoin::class,
            read: false,
            processor: JoinHuntProcessor::class,
        ),
        new Post(
            uriTemplate: '/participations/{id}/abandon',
            requirements: ['id' => '\d+'],
            status: 200,
            description: 'Abandons the participation of the signed-in player, for good.',
            input: false,
            read: false,
            processor: AbandonParticipationProcessor::class,
        ),
        new Post(
            uriTemplate: '/participations/{id}/answers',
            requirements: ['id' => '\d+'],
            status: 200,
            description: 'Checks an answer to the running riddle of the signed-in player\'s participation.',
            normalizationContext: ['groups' => ['answer:read']],
            input: RiddleAnswer::class,
            output: AnswerResult::class,
            read: false,
            processor: SubmitAnswerProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['participation:read']]
)]
class Participation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['participation:read'])]
    private int $id;

    #[ORM\Column(length: 50, enumType: ParticipationStatus::class)]
    #[Groups(['participation:read'])]
    private ParticipationStatus $status;

    #[ORM\Column(nullable: true)]
    #[Groups(['participation:read'])]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['participation:read'])]
    private ?\DateTimeImmutable $finishedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['participation:read'])]
    private ?int $totalTimeSeconds = null;

    #[ORM\ManyToOne(inversedBy: 'participations')]
    #[ORM\JoinColumn(nullable: false)]
    private User $participant;

    #[ORM\ManyToOne(inversedBy: 'participations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['participation:read'])]
    private TreasureHunt $treasureHunt;

    #[ORM\ManyToOne]
    #[Groups(['participation:read'])]
    #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => false])]
    #[ApiProperty(genId: false)]
    private ?Crew $crew = null;

    /** Not stored: GET /me/participations sets it for a participation played with a crew. */
    #[Groups(['participation:read'])]
    #[ApiProperty(genId: false)]
    private ?CrewScore $crewScore = null;

    /**
     * @var Collection<int, RiddleProgress>
     */
    #[ORM\OneToMany(targetEntity: RiddleProgress::class, mappedBy: 'participation', orphanRemoval: true)]
    private Collection $progress;

    public function __construct()
    {
        $this->progress = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): ?ParticipationStatus
    {
        return $this->status;
    }

    public function setStatus(ParticipationStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(?\DateTimeImmutable $startedAt): static
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function setFinishedAt(?\DateTimeImmutable $finishedAt): static
    {
        $this->finishedAt = $finishedAt;

        return $this;
    }

    public function getTotalTimeSeconds(): ?int
    {
        return $this->totalTimeSeconds;
    }

    public function setTotalTimeSeconds(?int $totalTimeSeconds): static
    {
        $this->totalTimeSeconds = $totalTimeSeconds;

        return $this;
    }

    public function getParticipant(): ?User
    {
        return $this->participant;
    }

    public function setParticipant(?User $participant): static
    {
        $this->participant = $participant;

        return $this;
    }

    public function getTreasureHunt(): ?TreasureHunt
    {
        return $this->treasureHunt;
    }

    public function setTreasureHunt(?TreasureHunt $treasureHunt): static
    {
        $this->treasureHunt = $treasureHunt;

        return $this;
    }

    public function getCrew(): ?Crew
    {
        return $this->crew;
    }

    public function setCrew(?Crew $crew): static
    {
        $this->crew = $crew;

        return $this;
    }

    public function getCrewScore(): ?CrewScore
    {
        return $this->crewScore;
    }

    public function setCrewScore(?CrewScore $crewScore): static
    {
        $this->crewScore = $crewScore;

        return $this;
    }

    /**
     * @return Collection<int, RiddleProgress>
     */
    public function getProgress(): Collection
    {
        return $this->progress;
    }

    public function addProgress(RiddleProgress $progress): static
    {
        if (!$this->progress->contains($progress)) {
            $this->progress->add($progress);
            $progress->setParticipation($this);
        }

        return $this;
    }

    public function removeProgress(RiddleProgress $progress): static
    {
        if ($this->progress->removeElement($progress)) {
            if ($progress->getParticipation() === $this) {
                $progress->setParticipation(null);
            }
        }

        return $this;
    }

    #[Groups(['participation:read'])]
    public function getCurrentRiddleNumber(): int
    {
        $maxOrder = 0;
        foreach ($this->progress as $riddleProgress) {
            $order = $riddleProgress->getRiddle()?->getOrderInHunt() ?? 0;
            if ($order > $maxOrder) {
                $maxOrder = $order;
            }
        }

        return $maxOrder;
    }

    #[Groups(['participation:read'])]
    public function getTotalRiddles(): int
    {
        return $this->treasureHunt->getRiddles()->count();
    }

    #[Groups(['participation:read'])]
    public function getPenalties(): int
    {
        $penalties = 0;
        foreach ($this->progress as $riddleProgress) {
            $penalties += $riddleProgress->getPenaltySeconds() ?? 0;
        }

        return $penalties;
    }

    /**
     * The riddle being played: unlocked and not solved yet. There is at most one at a time.
     */
    public function getRunningProgress(): ?RiddleProgress
    {
        foreach ($this->progress as $riddleProgress) {
            if (null === $riddleProgress->getSolvedAt()) {
                return $riddleProgress;
            }
        }

        return null;
    }

    /**
     * The riddle to start next: the lowest orderInHunt among the riddles not unlocked yet,
     * or null once they all are. The hunt's riddles are only sorted when Doctrine loads them,
     * so the order is compared here rather than trusted.
     */
    public function nextRiddle(): ?Riddle
    {
        $unlocked = [];
        foreach ($this->progress as $riddleProgress) {
            $unlocked[] = $riddleProgress->getRiddle();
        }

        $next = null;
        foreach ($this->treasureHunt->getRiddles() as $riddle) {
            if (in_array($riddle, $unlocked, true)) {
                continue;
            }
            if (null === $next || $riddle->getOrderInHunt() < $next->getOrderInHunt()) {
                $next = $riddle;
            }
        }

        return $next;
    }

    /**
     * Counted time of the participation, in seconds: the time of each riddle (capped at its
     * limit) plus their penalties. The time between two riddles is never counted, since it
     * falls between a solve and the next unlock. Once the hunt is finished, the stored total wins.
     */
    public function elapsedSeconds(\DateTimeImmutable $now): int
    {
        if (null !== $this->totalTimeSeconds) {
            return $this->totalTimeSeconds;
        }

        $elapsed = 0;
        foreach ($this->progress as $riddleProgress) {
            $elapsed += $riddleProgress->elapsedSeconds($now);
        }

        return $elapsed + $this->getPenalties();
    }

    /**
     * The API's clock: the only place that reads the current time.
     */
    #[Groups(['participation:read'])]
    public function getElapsedSeconds(): int
    {
        return $this->elapsedSeconds(new \DateTimeImmutable());
    }
}
