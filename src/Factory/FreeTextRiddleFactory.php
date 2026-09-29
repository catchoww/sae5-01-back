<?php

namespace App\Factory;

use App\Entity\FreeTextRiddle;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<FreeTextRiddle>
 */
final class FreeTextRiddleFactory extends PersistentObjectFactory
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
        return FreeTextRiddle::class;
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
            'accentSensitive' => self::faker()->boolean(),
            'acceptedAnswers' => [],
            'caseSensitive' => self::faker()->boolean(),
            'orderInHunt' => self::faker()->randomNumber(),
            'penaltySeconds' => self::faker()->randomNumber(),
            'question' => self::faker()->text(),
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
            // ->afterInstantiate(function(FreeTextRiddle $freeTextRiddle): void {})
        ;
    }
}
