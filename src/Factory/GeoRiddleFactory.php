<?php

namespace App\Factory;

use App\Entity\GeoRiddle;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Generated targets fall within about 200 metres of the IUT bus stop, rue des Crayères.
 *
 * @extends PersistentObjectFactory<GeoRiddle>
 */
final class GeoRiddleFactory extends PersistentObjectFactory
{
    private const QUESTIONS = [
        'Rejoins le point marqué sur la carte.',
        'Le trésor t’attend à l’endroit indiqué : rends-toi sur place.',
        'Suis la boussole jusqu’au repère.',
    ];

    #[\Override]
    public static function class(): string
    {
        return GeoRiddle::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'latitude' => (string) self::faker()->randomFloat(6, 49.2416, 49.2452),
            'longitude' => (string) self::faker()->randomFloat(6, 4.0549, 4.0603),
            'orderInHunt' => self::faker()->unique()->numberBetween(1, 1_000_000),
            'penaltySeconds' => self::faker()->randomElement([30, 60, 90, 120]),
            'question' => self::faker()->randomElement(self::QUESTIONS),
            'radiusMeter' => self::faker()->randomElement([15, 20, 30, 50]),
            'timeLimitSeconds' => self::faker()->optional(0.3)->randomElement([300, 600, 900]),
            'treasureHunt' => TreasureHuntFactory::new(),
        ];
    }
}
