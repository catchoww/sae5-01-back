<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

final class ChoiceRiddleView extends RiddleView
{
    /**
     * @param list<array{id: string, label: string}> $choices
     */
    public function __construct(
        public array $choices,
        public bool $multipleAnswers,
    ) {
        $this->type = 'choice';
    }
}
