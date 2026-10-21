<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Entity\GeoRiddle;

/**
 * No latitude nor longitude: they are the answer. The place fields show where to go.
 */
final class CurrentGeoRiddle extends CurrentRiddle
{
    public int $radiusMeter;

    public static function from(GeoRiddle $riddle): self
    {
        $currentRiddle = new self();
        $currentRiddle->type = 'geo';
        $currentRiddle->radiusMeter = $riddle->getRadiusMeter();

        return $currentRiddle;
    }
}
