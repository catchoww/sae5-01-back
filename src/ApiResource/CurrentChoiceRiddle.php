<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Entity\ChoiceRiddle;

final class CurrentChoiceRiddle extends CurrentRiddle
{
    /** @var list<array{id: string, label: string}> */
    public array $choices;

    public static function from(ChoiceRiddle $riddle): self
    {
        $currentRiddle = new self();
        $currentRiddle->type = 'choice';
        // Only the id and the label: whatever else a choice holds stays on the server.
        $currentRiddle->choices = array_values(array_map(
            static fn (array $choice): array => ['id' => (string) $choice['id'], 'label' => (string) $choice['label']],
            $riddle->getChoices(),
        ));

        return $currentRiddle;
    }
}
