<?php

namespace App\Factory;

use App\Entity\ChoiceRiddle;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<ChoiceRiddle>
 */
final class ChoiceRiddleFactory extends PersistentObjectFactory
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
        return ChoiceRiddle::class;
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
            'choices' => [],
            'correctChoiceIds' => [],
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
            // ->afterInstantiate(function(ChoiceRiddle $choiceRiddle): void {})
        ;
    }
}
