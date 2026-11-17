<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Emblem of a hunt: one of the illustrations the player app ships, picked by the designer.
 */
enum HuntEmblem: string
{
    case Anchor = 'anchor';
    case Book = 'book';
    case Compass = 'compass';
    case Crown = 'crown';
    case Lighthouse = 'lighthouse';
    case Tower = 'tower';
}
