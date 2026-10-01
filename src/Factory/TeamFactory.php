<?php

namespace App\Factory;

use App\Entity\Team;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Team>
 */
final class TeamFactory extends PersistentObjectFactory
{
    private const NAMES = [
        'Les Boucaniers',
        'Les Cartographes',
        'Les Corsaires',
        'Les Flibustiers',
        'Les Gabiers',
        'Les Moussaillons',
        'Les Timoniers',
        'Les Vigies',
    ];

    #[\Override]
    public static function class(): string
    {
        return Team::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'leader' => UserFactory::new(),
            'name' => self::faker()->randomElement(self::NAMES),
        ];
    }
}
