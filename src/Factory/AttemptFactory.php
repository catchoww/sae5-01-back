<?php

namespace App\Factory;

use App\ApiResource\RiddleAnswer;
use App\Entity\Attempt;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Attempts are wrong answers unless told otherwise, stored as the API stores them.
 *
 * @extends PersistentObjectFactory<Attempt>
 */
final class AttemptFactory extends PersistentObjectFactory
{
    private const WRONG_ANSWERS = ['boussole', 'ancre', 'perroquet', 'coffre', 'sabre', 'longue-vue', 'tonneau'];

    #[\Override]
    public static function class(): string
    {
        return Attempt::class;
    }

    /**
     * A text answer as Attempt::$submittedAnswer holds it.
     */
    public static function text(string $text): string
    {
        $answer = new RiddleAnswer();
        $answer->text = $text;

        return $answer->summary();
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'correct' => false,
            'riddleProgress' => RiddleProgressFactory::new(),
            'submittedAnswer' => self::text(self::faker()->randomElement(self::WRONG_ANSWERS)),
            'submittedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '-1 hour')),
        ];
    }
}
