<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Difficulty a designer gives a hunt. The player app draws it as one to three knots.
 */
enum HuntDifficulty: string
{
    case Easy = 'easy';
    case Medium = 'medium';
    case Hard = 'hard';
}
