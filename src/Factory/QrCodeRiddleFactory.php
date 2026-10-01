<?php

namespace App\Factory;

use App\Entity\QrCodeRiddle;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<QrCodeRiddle>
 */
final class QrCodeRiddleFactory extends PersistentObjectFactory
{
    private const HIDING_PLACES = [
        'sous un banc',
        'près de l’entrée',
        'derrière le panneau d’affichage',
        'au pied de l’escalier',
        'sur la porte de la salle',
    ];

    #[\Override]
    public static function class(): string
    {
        return QrCodeRiddle::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'expectedToken' => self::faker()->unique()->bothify('QR-####-????'),
            'orderInHunt' => self::faker()->unique()->numberBetween(1, 1_000_000),
            'penaltySeconds' => self::faker()->randomElement([30, 60, 90, 120]),
            'question' => 'Trouve le QR code caché '.self::faker()->randomElement(self::HIDING_PLACES).' et scanne-le.',
            'timeLimitSeconds' => self::faker()->optional(0.3)->randomElement([300, 600, 900]),
            'treasureHunt' => TreasureHuntFactory::new(),
        ];
    }
}
