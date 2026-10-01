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
     * Classic riddles and the answers they accept.
     */
    private const RIDDLES = [
        ['Je suis plein de trous et pourtant je retiens l’eau. Qui suis-je ?', ['éponge', 'une éponge']],
        ['Qu’est-ce qui a des dents mais ne mord jamais ?', ['peigne', 'un peigne']],
        ['Plus j’ai de gardiens, moins je suis gardé. Qui suis-je ?', ['secret', 'un secret']],
        ['Qu’est-ce qui monte et descend sans jamais bouger ?', ['escalier', 'un escalier']],
        ['J’ai des aiguilles mais je ne pique pas. Qui suis-je ?', ['montre', 'une montre', 'horloge', 'une horloge']],
        ['Qu’est-ce qui a un cou mais pas de tête ?', ['bouteille', 'une bouteille']],
        ['Je fais le tour du monde sans quitter mon coin. Qui suis-je ?', ['timbre', 'un timbre']],
        ['Plus on m’enlève de terre, plus je deviens grand. Qui suis-je ?', ['trou', 'un trou']],
    ];

    #[\Override]
    public static function class(): string
    {
        return FreeTextRiddle::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        [$question, $acceptedAnswers] = self::faker()->randomElement(self::RIDDLES);

        return [
            'acceptedAnswers' => $acceptedAnswers,
            'accentSensitive' => false,
            'caseSensitive' => false,
            'orderInHunt' => self::faker()->unique()->numberBetween(1, 1_000_000),
            'penaltySeconds' => self::faker()->randomElement([30, 60, 90, 120]),
            'question' => $question,
            'timeLimitSeconds' => self::faker()->optional(0.3)->randomElement([300, 600, 900]),
            'treasureHunt' => TreasureHuntFactory::new(),
        ];
    }
}
