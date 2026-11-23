<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: "Donne un nom à l'équipe.")]
    #[Assert\Length(max: 120, maxMessage: "Le nom d'une équipe fait au plus {{ limit }} caractères.")]
    private string $name = '';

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
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'teams')]
    #[ORM\JoinTable(name: 'team_membership')]
    private Collection $members;

    public function __construct()
    {
        $this->treasureHunts = new ArrayCollection();
        $this->members = new ArrayCollection();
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

    /**
     * Also adds the leader to the members: a team's leader always belongs to it.
     */
    public function setLeader(?User $leader): static
    {
        $this->leader = $leader;

        if (null !== $leader) {
            $this->addMember($leader);
        }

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
    public function getMembers(): Collection
    {
        return $this->members;
    }

    public function addMember(User $member): static
    {
        if (!$this->members->contains($member)) {
            $this->members->add($member);
            $member->addTeam($this);
        }

        return $this;
    }

    public function removeMember(User $member): static
    {
        if ($this->members->removeElement($member)) {
            $member->removeTeam($this);
        }

        return $this;
    }

    public function isLeader(User $user): bool
    {
        return $this->leader === $user;
    }

    public function isMember(User $user): bool
    {
        return $this->isLeader($user) || $this->members->contains($user);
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
