<?php

namespace App\Entity;

use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\TreasureHuntStatus;
use App\Repository\TreasureHuntRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TreasureHuntRepository::class)]
class TreasureHunt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['participation:read'])]
    private int $id;

    #[ORM\Column(length: 150)]
    #[Groups(['participation:read'])]
    #[Assert\NotBlank(message: 'Donne un nom à ta chasse.', normalizer: 'trim')]
    #[Assert\Length(max: 150, maxMessage: 'Le nom fait au plus {{ limit }} caractères.')]
    private string $name;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['participation:read'])]
    #[Assert\NotBlank(message: 'Décris ta chasse en quelques mots.', normalizer: 'trim')]
    private string $description;

    /** Where the hunt is played: a building, a part of the campus. */
    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Indique où se joue ta chasse.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'La zone fait au plus {{ limit }} caractères.')]
    private string $area;

    #[ORM\Column(length: 20, enumType: HuntDifficulty::class)]
    private HuntDifficulty $difficulty = HuntDifficulty::Medium;

    #[ORM\Column(length: 20, enumType: HuntEmblem::class)]
    private HuntEmblem $emblem = HuntEmblem::Compass;

    /** An image uploaded by the designers, shown instead of the emblem illustration. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $emblemImagePath = null;

    #[ORM\Column(length: 50, enumType: TreasureHuntStatus::class)]
    #[Groups(['participation:read'])]
    private TreasureHuntStatus $status;

    #[ORM\Column(nullable: true)]
    #[Groups(['participation:read'])]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\ManyToOne(inversedBy: 'treasureHunts')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisis une équipe.')]
    private Team $team;

    #[ORM\ManyToOne(inversedBy: 'createdHunts')]
    #[ORM\JoinColumn(nullable: false)]
    private User $creator;

    /**
     * @var Collection<int, Riddle>
     */
    #[ORM\OneToMany(targetEntity: Riddle::class, mappedBy: 'treasureHunt', cascade: ['remove'])]
    #[ORM\OrderBy(['orderInHunt' => 'ASC'])]
    private Collection $riddles;

    /**
     * @var Collection<int, Participation>
     */
    #[ORM\OneToMany(targetEntity: Participation::class, mappedBy: 'treasureHunt', orphanRemoval: true)]
    private Collection $participations;

    public function __construct()
    {
        $this->riddles = new ArrayCollection();
        $this->participations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getArea(): ?string
    {
        return $this->area;
    }

    public function setArea(string $area): static
    {
        $this->area = $area;

        return $this;
    }

    public function getDifficulty(): HuntDifficulty
    {
        return $this->difficulty;
    }

    public function setDifficulty(HuntDifficulty $difficulty): static
    {
        $this->difficulty = $difficulty;

        return $this;
    }

    public function getEmblem(): HuntEmblem
    {
        return $this->emblem;
    }

    public function setEmblem(HuntEmblem $emblem): static
    {
        $this->emblem = $emblem;

        return $this;
    }

    public function getEmblemImagePath(): ?string
    {
        return $this->emblemImagePath;
    }

    public function setEmblemImagePath(?string $emblemImagePath): static
    {
        $this->emblemImagePath = $emblemImagePath;

        return $this;
    }

    public function getStatus(): ?TreasureHuntStatus
    {
        return $this->status;
    }

    public function setStatus(TreasureHuntStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?\DateTimeImmutable $publishedAt): static
    {
        $this->publishedAt = $publishedAt;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }

    public function getCreator(): ?User
    {
        return $this->creator;
    }

    public function setCreator(?User $creator): static
    {
        $this->creator = $creator;

        return $this;
    }

    /**
     * @return Collection<int, Riddle>
     */
    public function getRiddles(): Collection
    {
        return $this->riddles;
    }

    public function addRiddle(Riddle $riddle): static
    {
        if (!$this->riddles->contains($riddle)) {
            $this->riddles->add($riddle);
            $riddle->setTreasureHunt($this);
        }

        return $this;
    }

    public function removeRiddle(Riddle $riddle): static
    {
        if ($this->riddles->removeElement($riddle)) {
            if ($riddle->getTreasureHunt() === $this) {
                $riddle->setTreasureHunt(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Participation>
     */
    public function getParticipations(): Collection
    {
        return $this->participations;
    }

    public function addParticipation(Participation $participation): static
    {
        if (!$this->participations->contains($participation)) {
            $this->participations->add($participation);
            $participation->setTreasureHunt($this);
        }

        return $this;
    }

    public function removeParticipation(Participation $participation): static
    {
        if ($this->participations->removeElement($participation)) {
            if ($participation->getTreasureHunt() === $this) {
                $participation->setTreasureHunt(null);
            }
        }

        return $this;
    }

    /**
     * A draft goes public once it has at least one riddle.
     */
    public function canBePublished(): bool
    {
        return TreasureHuntStatus::Draft === $this->status && !$this->riddles->isEmpty();
    }

    public function publish(\DateTimeImmutable $now): void
    {
        if (!$this->canBePublished()) {
            throw new \LogicException('Only a draft with at least one riddle can be published.');
        }

        $this->status = TreasureHuntStatus::Published;
        $this->publishedAt = $now;
    }

    public function canBeArchived(): bool
    {
        return TreasureHuntStatus::Published === $this->status;
    }

    public function archive(): void
    {
        if (!$this->canBeArchived()) {
            throw new \LogicException('Only a published hunt can be archived.');
        }

        $this->status = TreasureHuntStatus::Archived;
    }

    /**
     * The players' times and answers hang on the participations: once joined, a hunt stays.
     */
    public function canBeDeleted(): bool
    {
        return $this->participations->isEmpty();
    }

    /**
     * Riddles can be added, deleted or moved only while nobody has joined the hunt: a player
     * must never see the course change under their feet. Editing a riddle stays allowed.
     */
    public function canChangeItsCourse(): bool
    {
        return $this->participations->isEmpty();
    }

    /**
     * A published hunt keeps at least one riddle: a player who joins it must have one to open.
     */
    public function canDeleteARiddle(): bool
    {
        return $this->canChangeItsCourse()
            && (TreasureHuntStatus::Published !== $this->status || $this->riddles->count() > 1);
    }

    /**
     * The order of a riddle added at the end of the course.
     */
    public function nextRiddleOrder(): int
    {
        $last = 0;
        foreach ($this->riddles as $riddle) {
            $last = max($last, (int) $riddle->getOrderInHunt());
        }

        return $last + 1;
    }

    /**
     * The number of a riddle in the course, from 1. Deleting a riddle leaves a gap in the
     * orders, so the players are never shown the stored order.
     */
    public function numberOf(Riddle $riddle): int
    {
        $number = 1;
        foreach ($this->riddles as $other) {
            if ($other->getOrderInHunt() < $riddle->getOrderInHunt()) {
                ++$number;
            }
        }

        return $number;
    }

    /**
     * The riddle right before ($step = -1) or right after ($step = 1) the given one, by
     * orderInHunt, or null at either end. The orders may have gaps.
     */
    public function neighbourOf(Riddle $riddle, int $step): ?Riddle
    {
        $riddles = $this->riddles->toArray();
        usort($riddles, static fn (Riddle $a, Riddle $b): int => $a->getOrderInHunt() <=> $b->getOrderInHunt());
        $index = array_search($riddle, $riddles, true);

        return false === $index ? null : ($riddles[$index + $step] ?? null);
    }
}
