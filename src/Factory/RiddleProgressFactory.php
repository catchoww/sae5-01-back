<?php

namespace App\Factory;

use App\Entity\RiddleProgress;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * A riddle the participant has unlocked; solved() also gives it a solving date.
 *
 * @extends PersistentObjectFactory<RiddleProgress>
 */
final class RiddleProgressFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return RiddleProgress::class;
    }

    public function solved(): static
    {
        return $this->with(static function (): array {
            $unlockedAt = \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '-2 hours'));

            return [
                'solvedAt' => $unlockedAt->modify(\sprintf('+%d seconds', self::faker()->numberBetween(60, 30 * 60))),
                'unlockedAt' => $unlockedAt,
            ];
        });
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'attemptCount' => 0,
            'participation' => ParticipationFactory::new(),
            'penaltySeconds' => 0,
            'riddle' => FreeTextRiddleFactory::new(),
            'unlockedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '-1 hour')),
        ];
    }
}
