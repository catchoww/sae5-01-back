<?php

declare(strict_types=1);

namespace App\ApiResource;

use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Answer of POST /participations/{id}/answers. Never holds the expected answer.
 */
final readonly class AnswerResult
{
    public function __construct(
        #[Groups(['answer:read'])]
        public bool $correct,
        /** Seconds added by this answer: the riddle's penalty when wrong, 0 when right. */
        #[Groups(['answer:read'])]
        public int $penaltyAdded,
        /** Answers sent on this riddle so far, this one included. */
        #[Groups(['answer:read'])]
        public int $attemptCount,
        /** True once the last riddle is solved. */
        #[Groups(['answer:read'])]
        public bool $finished,
    ) {
    }
}
