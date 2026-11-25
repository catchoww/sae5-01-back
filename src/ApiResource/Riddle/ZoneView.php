<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

/**
 * The circle the map draws for the running halte: its place lies inside, never at the center.
 */
final readonly class ZoneView
{
    public function __construct(
        public float $centerLatitude,
        public float $centerLongitude,
        public int $radiusMeter,
    ) {
    }
}
