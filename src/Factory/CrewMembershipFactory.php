<?php

namespace App\Factory;

use App\Entity\CrewMembership;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Members join after the crew was created: CrewFactory dates crews more than a month back.
 *
 * @extends PersistentObjectFactory<CrewMembership>
 */
final class CrewMembershipFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return CrewMembership::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'crew' => CrewFactory::new(),
            'joinedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '-1 hour')),
            'member' => UserFactory::new(),
        ];
    }
}
