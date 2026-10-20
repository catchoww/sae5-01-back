<?php

namespace App\Entity;

use App\Repository\CrewMembershipRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CrewMembershipRepository::class)]
#[ORM\UniqueConstraint(columns: ['crew_id', 'member_id'])]
class CrewMembership
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Crew $crew;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $member;

    #[ORM\Column]
    private \DateTimeImmutable $joinedAt;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCrew(): ?Crew
    {
        return $this->crew;
    }

    public function setCrew(Crew $crew): static
    {
        $this->crew = $crew;

        return $this;
    }

    public function getMember(): ?User
    {
        return $this->member;
    }

    public function setMember(User $member): static
    {
        $this->member = $member;

        return $this;
    }

    public function getJoinedAt(): ?\DateTimeImmutable
    {
        return $this->joinedAt;
    }

    public function setJoinedAt(\DateTimeImmutable $joinedAt): static
    {
        $this->joinedAt = $joinedAt;

        return $this;
    }
}
