<?php

namespace App\Factory;

use App\Entity\GeoRiddle;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<GeoRiddle>
 */
final class GeoRiddleFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return GeoRiddle::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'latitude' => self::faker()->randomFloat(8, -90, 90),
            'longitude' => self::faker()->randomFloat(8, -90, 90),
            'orderInHunt' => self::faker()->randomNumber(),
            'penaltySeconds' => self::faker()->randomNumber(),
            'question' => self::faker()->text(),
            'radiusMeter' => self::faker()->randomNumber(),
            'treasureHunt' => TreasureHuntFactory::new(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(GeoRiddle $geoRiddle): void {})
        ;
    }
}
