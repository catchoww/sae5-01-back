<?php

namespace App\Entity;

use App\Repository\GeoRiddleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: GeoRiddleRepository::class)]
class GeoRiddle extends Riddle
{
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 8, nullable: false)]
    #[Assert\NotNull]
    #[Assert\Range(min: -90, max: 90)]
    private ?string $latitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 11, scale: 8, nullable: false)]
    #[Assert\NotNull]
    #[Assert\Range(min: -180, max: 180)]
    private ?string $longitude = null;

    #[ORM\Column(type: Types::INTEGER, nullable: false)]
    #[Assert\NotNull]
    #[Assert\Positive]
    private ?int $radiusMeter = null;

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function setLatitude(string $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function setLongitude(string $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getRadiusMeter(): ?int
    {
        return $this->radiusMeter;
    }

    public function setRadiusMeter(int $radiusMeter): static
    {
        $this->radiusMeter = $radiusMeter;

        return $this;
    }
}
