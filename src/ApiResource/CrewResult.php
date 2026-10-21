<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Ranking\CrewScore;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A hunt played with the crew and the crew's score on it.
 */
final readonly class CrewResult
{
    public function __construct(
        public int $huntId,
        public string $huntName,
        /** null while no member has finished */
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => false])]
        public ?int $totalTimeSeconds,
        public int $membersCounted,
        public bool $provisional,
    ) {
    }

    public static function of(CrewScore $score): self
    {
        return new self(
            $score->huntId,
            $score->huntName,
            $score->totalTimeSeconds,
            $score->membersCounted,
            $score->isProvisional(),
        );
    }
}
