<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

final class FreeTextRiddleView extends RiddleView
{
    public function __construct(
        public bool $caseSensitive,
        public bool $accentSensitive,
    ) {
        $this->type = 'free_text';
    }
}
