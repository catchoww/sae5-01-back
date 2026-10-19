<?php

declare(strict_types=1);

namespace App\ApiResource;

use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Figures shown on a hunt card. Computed by the query, never stored.
 */
final readonly class HuntStats
{
    public function __construct(
        #[Groups(['hunt:read'])]
        public int $riddlesCount,
        #[Groups(['hunt:read'])]
        public int $players,
        #[Groups(['hunt:read'])]
        public int $finishers,
        #[Groups(['hunt:read'])]
        public ?int $record,
    ) {
    }
}
