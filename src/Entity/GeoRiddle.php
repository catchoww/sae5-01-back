<?php

namespace App\Entity;

use App\Repository\GeoRiddleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: GeoRiddleRepository::class)]
class GeoRiddle extends Riddle
{
    /**
     * The point to reach, not the riddle's place. The three fields stay unset in a new riddle's
     * form, so the getters answer null there and the validator asks for them.
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 8, nullable: false)]
    #[Assert\NotNull(message: 'Indique la latitude du point à atteindre.')]
    #[Assert\Range(notInRangeMessage: 'La latitude va de {{ min }} à {{ max }}.', min: -90, max: 90)]
    private string $latitude;

    #[ORM\Column(type: Types::DECIMAL, precision: 11, scale: 8, nullable: false)]
    #[Assert\NotNull(message: 'Indique la longitude du point à atteindre.')]
    #[Assert\Range(notInRangeMessage: 'La longitude va de {{ min }} à {{ max }}.', min: -180, max: 180)]
    private string $longitude;

    #[ORM\Column(type: Types::INTEGER, nullable: false)]
    #[Assert\NotNull(message: 'Indique le rayon de validation.')]
    #[Assert\Range(notInRangeMessage: 'Le rayon va de {{ min }} à {{ max }} mètres.', min: 10, max: 500)]
    private int $radiusMeter;

    public function getLatitude(): ?string
    {
        return $this->latitude ?? null;
    }

    /** A null from an empty field leaves the value as it was: the field is required. */
    public function setLatitude(?string $latitude): static
    {
        if (null !== $latitude) {
            $this->latitude = $latitude;
        }

        return $this;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude ?? null;
    }

    public function setLongitude(?string $longitude): static
    {
        if (null !== $longitude) {
            $this->longitude = $longitude;
        }

        return $this;
    }

    public function getRadiusMeter(): ?int
    {
        return $this->radiusMeter ?? null;
    }

    public function setRadiusMeter(?int $radiusMeter): static
    {
        if (null !== $radiusMeter) {
            $this->radiusMeter = $radiusMeter;
        }

        return $this;
    }
}
