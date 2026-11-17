<?php

namespace App\Factory;

use App\Entity\TreasureHunt;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Hunts are drafts unless published(); their creator always belongs to their team.
 *
 * @extends PersistentObjectFactory<TreasureHunt>
 */
final class TreasureHuntFactory extends PersistentObjectFactory
{
    private const TREASURES = ['Le trésor', 'La carte', 'Le secret', 'Le coffre', 'La boussole', 'Le butin'];

    private const OWNERS = [
        'de Barbe-Noire',
        'des corsaires',
        'du vieux phare',
        'de la crique aux mouettes',
        'du galion englouti',
        'de l’île sans nom',
    ];

    #[\Override]
    public static function class(): string
    {
        return TreasureHunt::class;
    }

    public function published(): static
    {
        return $this->with(static fn (): array => [
            'status' => 'published',
            'publishedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-2 months', '-1 day')),
        ]);
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'area' => 'Campus du Moulin de la Housse',
            'creator' => UserFactory::new(),
            'description' => self::faker()->realText(200),
            'difficulty' => HuntDifficulty::Medium,
            'emblem' => HuntEmblem::Compass,
            'name' => self::faker()->randomElement(self::TREASURES).' '.self::faker()->randomElement(self::OWNERS),
            'status' => 'draft',
            'team' => TeamFactory::new(),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this->afterInstantiate(static function (TreasureHunt $treasureHunt): void {
            $treasureHunt->getTeam()?->addMember($treasureHunt->getCreator());
        });
    }
}
