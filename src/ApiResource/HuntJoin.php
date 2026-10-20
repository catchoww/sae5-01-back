<?php

declare(strict_types=1);

namespace App\ApiResource;

/**
 * Body of POST /treasure_hunts/{id}/participations: without a crew, the player plays alone.
 */
final class HuntJoin
{
    public ?int $crewId = null;
}
