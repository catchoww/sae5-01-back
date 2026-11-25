<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

use ApiPlatform\Metadata\ApiProperty;

/**
 * A riddle as the player sees it. It only holds what may be shown: the answers of the
 * riddle entities have no property here, so they cannot be serialized by mistake.
 */
abstract class RiddleView
{
    public int $id;
    public int $order;
    public string $type;
    public string $question;
    /** Penalty of a wrong answer, in seconds. */
    public int $penaltySeconds;
    public ?int $timeLimitSeconds;
    public ?string $placeName;
    public ?string $placeImagePath;
    public ?float $placeLatitude;
    public ?float $placeLongitude;
    /** Where to look on the map; null when the riddle has no place. */
    #[ApiProperty(genId: false)]
    public ?ZoneView $zone;

    #[ApiProperty(genId: false)]
    public RiddleProgressView $progress;
}
