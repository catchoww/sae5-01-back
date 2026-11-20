<?php

namespace App\Factory;

use App\Entity\Participation;
use App\Enum\ParticipationStatus;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Participations are in progress unless finished().
 *
 * @extends PersistentObjectFactory<Participation>
 */
final class ParticipationFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return Participation::class;
    }

    public function finished(): static
    {
        return $this->with(static function (): array {
            $startedAt = \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '-1 day'));
            $totalTimeSeconds = self::faker()->numberBetween(15 * 60, 90 * 60);

            return [
                'finishedAt' => $startedAt->modify(\sprintf('+%d seconds', $totalTimeSeconds)),
                'startedAt' => $startedAt,
                'status' => ParticipationStatus::Finished,
                'totalTimeSeconds' => $totalTimeSeconds,
            ];
        });
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'participant' => UserFactory::new(),
            'startedAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween('-1 month', '-1 hour')),
            'status' => ParticipationStatus::InProgress,
            'treasureHunt' => TreasureHuntFactory::new()->published(),
        ];
    }
}
