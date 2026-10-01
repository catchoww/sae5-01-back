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
     * Each question, its choices and the position of the right one.
     */
    private const QUESTIONS = [
        ['Combien de bits contient un octet ?', ['4', '8', '16', '32'], 1],
        ['Quel port utilise HTTPS par défaut ?', ['21', '22', '80', '443'], 3],
        ['Quel langage décrit la structure d’une page web ?', ['CSS', 'HTML', 'PHP', 'SQL'], 1],
        ['Comment appelle-t-on le drapeau des pirates ?', ['Le Jolly Roger', 'Le grand pavois', 'L’Union Jack', 'Le pavillon royal'], 0],
        ['Quelle commande Git envoie tes commits vers le dépôt distant ?', ['git pull', 'git push', 'git fetch', 'git clone'], 1],
        ['Quel code renvoie un serveur web pour une page introuvable ?', ['200', '301', '404', '500'], 2],
    ];

    private const CHOICE_IDS = ['a', 'b', 'c', 'd'];

    #[\Override]
    public static function class(): string
    {
        return ChoiceRiddle::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        [$question, $labels, $rightChoice] = self::faker()->randomElement(self::QUESTIONS);

        $choices = [];
        foreach ($labels as $position => $label) {
            $choices[] = ['id' => self::CHOICE_IDS[$position], 'label' => $label];
        }

        return [
            'choices' => $choices,
            'correctChoiceIds' => [self::CHOICE_IDS[$rightChoice]],
            'orderInHunt' => self::faker()->unique()->numberBetween(1, 1_000_000),
            'penaltySeconds' => self::faker()->randomElement([30, 60, 90, 120]),
            'question' => $question,
            'timeLimitSeconds' => self::faker()->optional(0.3)->randomElement([300, 600, 900]),
            'treasureHunt' => TreasureHuntFactory::new(),
        ];
    }
}
