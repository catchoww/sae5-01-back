<?php

declare(strict_types=1);

namespace App\ApiResource;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of POST /participations/{id}/answers: only the field of the riddle's type is read.
 */
final class RiddleAnswer
{
    /** @var list<string>|null choice riddle */
    #[Assert\All([new Assert\Type('string')])]
    public ?array $choiceIds = null;

    /** free text riddle */
    public ?string $text = null;

    /** QR code riddle: the content of the scanned code */
    public ?string $token = null;

    /** position riddle */
    public ?float $latitude = null;
    public ?float $longitude = null;

    /**
     * What the player sent, as stored in Attempt::submittedAnswer (255 characters at most).
     */
    public function summary(): string
    {
        $sent = array_filter(get_object_vars($this), static fn (mixed $value): bool => null !== $value);

        return mb_substr(json_encode($sent, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE), 0, 255);
    }
}
