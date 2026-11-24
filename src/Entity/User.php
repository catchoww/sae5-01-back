<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cette adresse.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Indique ton adresse universitaire.', normalizer: 'trim')]
    #[Assert\Email(message: 'Cette adresse ne ressemble pas à une adresse mail.')]
    #[Assert\Length(max: 180, maxMessage: "L'adresse fait au plus {{ limit }} caractères.")]
    private string $email;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column(length: 255)]
    private string $password;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Indique ton prénom.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Le prénom fait au plus {{ limit }} caractères.')]
    private string $firstName;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Indique ton nom.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Le nom fait au plus {{ limit }} caractères.')]
    private string $lastName;

    /**
     * @var Collection<int, Team>
     */
    #[ORM\OneToMany(targetEntity: Team::class, mappedBy: 'leader')]
    private Collection $ledTeams;

    /**
     * @var Collection<int, Team>
     */
    #[ORM\ManyToMany(targetEntity: Team::class, mappedBy: 'members')]
    private Collection $teams;

    /**
     * @var Collection<int, Participation>
     */
    #[ORM\OneToMany(targetEntity: Participation::class, mappedBy: 'participant', orphanRemoval: true)]
    private Collection $participations;

    /**
     * @var Collection<int, TreasureHunt>
     */
    #[ORM\OneToMany(targetEntity: TreasureHunt::class, mappedBy: 'creator')]
    private Collection $createdHunts;

    /** Shown as « À bord depuis » on the accounts page. */
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->ledTeams = new ArrayCollection();
        $this->teams = new ArrayCollection();
        $this->participations = new ArrayCollection();
        $this->createdHunts = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        if (!$this->teams->isEmpty()) {
            $roles[] = 'ROLE_CREATOR';
        }

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        // ROLE_CREATOR comes from team membership and is never stored
        $this->roles = array_values(array_diff($roles, ['ROLE_CREATOR']));

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return Collection<int, Team>
     */
    public function getLedTeams(): Collection
    {
        return $this->ledTeams;
    }

    public function addLedTeam(Team $team): static
    {
        if (!$this->ledTeams->contains($team)) {
            $this->ledTeams->add($team);
            $team->setLeader($this);
        }

        return $this;
    }

    public function removeLedTeam(Team $team): static
    {
        if ($this->ledTeams->removeElement($team)) {
            if ($team->getLeader() === $this) {
                $team->setLeader(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Team>
     */
    public function getTeams(): Collection
    {
        return $this->teams;
    }

    public function addTeam(Team $team): static
    {
        if (!$this->teams->contains($team)) {
            $this->teams->add($team);
            $team->addMember($this);
        }

        return $this;
    }

    public function removeTeam(Team $team): static
    {
        if ($this->teams->removeElement($team)) {
            $team->removeMember($this);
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
            $participation->setParticipant($this);
        }

        return $this;
    }

    public function removeParticipation(Participation $participation): string|static
    {
        if ($this->participations->removeElement($participation)) {
            if ($participation->getParticipant() === $this) {
                $participation->setParticipant(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, TreasureHunt>
     */
    public function getCreatedHunts(): Collection
    {
        return $this->createdHunts;
    }

    public function addCreatedHunt(TreasureHunt $treasureHunt): static
    {
        if (!$this->createdHunts->contains($treasureHunt)) {
            $this->createdHunts->add($treasureHunt);
            $treasureHunt->setCreator($this);
        }

        return $this;
    }

    public function removeCreatedHunt(TreasureHunt $treasureHunt): static
    {
        if ($this->createdHunts->removeElement($treasureHunt)) {
            if ($treasureHunt->getCreator() === $this) {
                $treasureHunt->setCreator(null);
            }
        }

        return $this;
    }
}
