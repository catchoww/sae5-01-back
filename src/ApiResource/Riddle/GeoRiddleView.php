<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

/**
 * The arrival point is the answer: only the radius is shown. The place fields of the
 * riddle already tell where to go.
 */
final class GeoRiddleView extends RiddleView
{
    public function __construct(
        public int $radiusMeter,
    ) {
        $this->type = 'geo';
    }
}
