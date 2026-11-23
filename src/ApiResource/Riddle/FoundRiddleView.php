<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

/**
 * A riddle the player has solved, as the map pins it: where it was and when it was found.
 * Its question and its answer stay on the server.
 */
final readonly class FoundRiddleView
{
    public function __construct(
        public int $order,
        public ?string $placeName,
        public ?float $placeLatitude,
        public ?float $placeLongitude,
        public \DateTimeImmutable $solvedAt,
    ) {
    }
}
