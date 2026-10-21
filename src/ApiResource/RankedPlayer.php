<?php

declare(strict_types=1);

namespace App\ApiResource;

/**
 * A player as everybody sees them in a ranking: no email, and only the initial of the last name.
 */
final readonly class RankedPlayer
{
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastNameInitial,
    ) {
    }

    public static function of(int $id, string $firstName, string $lastName): self
    {
        return new self($id, $firstName, mb_strtoupper(mb_substr($lastName, 0, 1)));
    }
}
