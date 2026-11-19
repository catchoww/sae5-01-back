<?php

namespace App\Entity;

use App\Repository\RiddleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\MaxDepth;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'riddle')]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'type', type: 'string', length: 50)]
#[ORM\DiscriminatorMap([
    'free_text' => FreeTextRiddle::class,
    'choice' => ChoiceRiddle::class,
    'qr_code' => QrCodeRiddle::class,
    'geo' => GeoRiddle::class,
])]
#[ORM\UniqueConstraint(name: 'uniq_riddle_order_per_hunt', columns: ['treasure_hunt_id', 'order_in_hunt'])]
#[ORM\Entity(repositoryClass: RiddleRepository::class)]
abstract class Riddle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column]
    private int $orderInHunt;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Écris la question de l’énigme.', normalizer: 'trim')]
    private string $question = '';

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'La pénalité ne peut pas être négative.')]
    private int $penaltySeconds = 30;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: 'Le temps limite doit être positif.')]
    private ?int $timeLimitSeconds = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150, maxMessage: 'Le nom du lieu fait au plus {{ limit }} caractères.')]
    private ?string $placeName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $placeImagePath = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7, nullable: true)]
    #[Assert\Range(notInRangeMessage: 'La latitude va de {{ min }} à {{ max }}.', min: -90, max: 90)]
    private ?string $placeLatitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7, nullable: true)]
    #[Assert\Range(notInRangeMessage: 'La longitude va de {{ min }} à {{ max }}.', min: -180, max: 180)]
    private ?string $placeLongitude = null;

    #[MaxDepth(1)]
    #[ORM\ManyToOne(inversedBy: 'riddles')]
    #[ORM\JoinColumn(nullable: false)]
    private TreasureHunt $treasureHunt;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrderInHunt(): ?int
    {
        return $this->orderInHunt;
    }

    public function setOrderInHunt(int $orderInHunt): static
    {
        $this->orderInHunt = $orderInHunt;

        return $this;
    }

    public function getQuestion(): ?string
    {
        return $this->question;
    }

    public function setQuestion(string $question): static
    {
        $this->question = $question;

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

    public function getTimeLimitSeconds(): ?int
    {
        return $this->timeLimitSeconds;
    }

    public function setTimeLimitSeconds(?int $timeLimitSeconds): static
    {
        $this->timeLimitSeconds = $timeLimitSeconds;

        return $this;
    }

    public function getPlaceName(): ?string
    {
        return $this->placeName;
    }

    public function setPlaceName(?string $placeName): static
    {
        $this->placeName = $placeName;

        return $this;
    }

    public function getPlaceImagePath(): ?string
    {
        return $this->placeImagePath;
    }

    public function setPlaceImagePath(?string $placeImagePath): static
    {
        $this->placeImagePath = $placeImagePath;

        return $this;
    }

    public function getPlaceLatitude(): ?string
    {
        return $this->placeLatitude;
    }

    public function setPlaceLatitude(?string $placeLatitude): static
    {
        $this->placeLatitude = $placeLatitude;

        return $this;
    }

    public function getPlaceLongitude(): ?string
    {
        return $this->placeLongitude;
    }

    public function setPlaceLongitude(?string $placeLongitude): static
    {
        $this->placeLongitude = $placeLongitude;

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
}
