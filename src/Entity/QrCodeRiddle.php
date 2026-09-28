<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\QrCodeRiddleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: QrCodeRiddleRepository::class)]
class QrCodeRiddle extends Riddle
{
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $expectedToken = null;

    public function getExpectedToken(): ?string
    {
        return $this->expectedToken;
    }

    public function setExpectedToken(string $expectedToken): static
    {
        $this->expectedToken = $expectedToken;

        return $this;
    }
}
