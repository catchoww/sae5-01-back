<?php

namespace App\Factory;

use App\Entity\Crew;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Crew>
 */
final class CrewFactory extends PersistentObjectFactory
{
    private const ANIMALS = [
        'Les Albatros',
        'Les Baleines',
        'Les Dauphins',
        'Les Mouettes',
        'Les Murènes',
        'Les Pieuvres',
        'Les Requins',
        'Les Tortues',
    ];

    private const PLACES = [
        'de la baie',
        'de la lagune',
        'des abysses',
        'des récifs',
        'du large',
        'du phare',
        'du port',
    ];

    #[\Override]
    public static function class(): string
    {
        return Crew::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'createdAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-3 months', '-1 month')),
            'joinCode' => self::faker()->unique()->regexify('[A-Z0-9]{8}'),
            'name' => self::faker()->unique()->randomElement(self::names()),
        ];
    }

    /**
     * @return list<string>
     */
    private static function names(): array
    {
        $names = [];
        foreach (self::ANIMALS as $animal) {
            foreach (self::PLACES as $place) {
                $names[] = $animal.' '.$place;
            }
        }

        return $names;
    }
}
