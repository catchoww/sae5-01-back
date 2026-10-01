<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\ManyToOne(inversedBy: 'ledTeams')]
    #[ORM\JoinColumn(nullable: false)]
    private User $leader;

    /**
     * @var Collection<int, TreasureHunt>
     */
    #[ORM\OneToMany(targetEntity: TreasureHunt::class, mappedBy: 'team')]
    private Collection $treasureHunts;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'memberships')]
    #[ORM\JoinTable(name: 'team_membership')]
    private Collection $membership;

    public function __construct()
    {
        $this->treasureHunts = new ArrayCollection();
        $this->memberships = new ArrayCollection();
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

    public function getLeader(): ?User
    {
        return $this->leader;
    }

    public function setLeader(?User $leader): static
    {
        $this->leader = $leader;

        return $this;
    }

    /**
     * @return Collection<int, TreasureHunt>
     */
    public function getTreasureHunts(): Collection
    {
        return $this->treasureHunts;
    }

    public function addTreasureHunt(TreasureHunt $treasureHunt): static
    {
        if (!$this->treasureHunts->contains($treasureHunt)) {
            $this->treasureHunts->add($treasureHunt);
            $treasureHunt->setTeam($this);
        }

        return $this;
    }

    // Getters / helpers
    /**
     * @return Collection<int, User>
     */
    public function getMembership(): Collection
    {
        return $this->membership;
    }

    public function addMembership(User $user): static
    {
        if (!$this->membership->contains($user)) {
            $this->membership->add($user);
        }

        return $this;
    }

    public function removeMembership(User $user): static
    {
        $this->membership->removeElement($user);

        return $this;
    }

    public function isLeader(User $user): bool
    {
        return $this->leader === $user;
    }

    public function isMember(User $user): bool
    {
        return $this->isLeader($user) || $this->membership->contains($user);
    }

    public function removeTreasureHunt(TreasureHunt $treasureHunt): static
    {
        if ($this->treasureHunts->removeElement($treasureHunt)) {
            // set the owning side to null (unless already changed)
            if ($treasureHunt->getTeam() === $this) {
                $treasureHunt->setTeam(null);
            }
        }

        return $this;
    }
}
