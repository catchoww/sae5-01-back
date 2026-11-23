<?php

declare(strict_types=1);

namespace App\Answer;

/**
 * One answer the players gave at a halte, the forms the riddle takes as the same one counted together.
 */
final readonly class GivenAnswer
{
    public function __construct(
        /** The answer as the first player wrote it, or the labels of the choices ticked. */
        public string $label,
        /** Players who sent it at least once. */
        public int $players,
        public bool $accepted,
        /** Its share of the most given answer, from 0 to 100, for the bar. */
        public int $share,
        /** A refused free text answer that enough players gave to be worth accepting. */
        public bool $suggested,
    ) {
    }
}
