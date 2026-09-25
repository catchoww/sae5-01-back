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
    private ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'teams')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $leader = null;

    /**
     * @var Collection<int, TreasureHunt>
     */
    #[ORM\OneToMany(targetEntity: TreasureHunt::class, mappedBy: 'team')]
    private Collection $owns;

    public function __construct()
    {
        $this->owns = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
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
    public function getOwns(): Collection
    {
        return $this->owns;
    }

    public function addOwn(TreasureHunt $own): static
    {
        if (!$this->owns->contains($own)) {
            $this->owns->add($own);
            $own->setTeam($this);
        }

        return $this;
    }

    public function removeOwn(TreasureHunt $own): static
    {
        if ($this->owns->removeElement($own)) {
            // set the owning side to null (unless already changed)
            if ($own->getTeam() === $this) {
                $own->setTeam(null);
            }
        }

        return $this;
    }
}
