<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Entity\FreeTextRiddle;

final class CurrentFreeTextRiddle extends CurrentRiddle
{
    public bool $caseSensitive;

    public bool $accentSensitive;

    public static function from(FreeTextRiddle $riddle): self
    {
        $currentRiddle = new self();
        $currentRiddle->type = 'free_text';
        $currentRiddle->caseSensitive = $riddle->isCaseSensitive();
        $currentRiddle->accentSensitive = $riddle->isAccentSensitive();

        return $currentRiddle;
    }
}
