<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Entity\CrewMembership;

/**
 * A crew member as the other members see them: no email, and only the initial of the last name.
 */
final readonly class CrewMember
{
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastNameInitial,
        public \DateTimeImmutable $joinedAt,
    ) {
    }

    public static function of(CrewMembership $membership): self
    {
        $member = $membership->getMember();

        return new self(
            $member->getId(),
            $member->getFirstName(),
            mb_strtoupper(mb_substr($member->getLastName(), 0, 1)),
            $membership->getJoinedAt(),
        );
    }
}
