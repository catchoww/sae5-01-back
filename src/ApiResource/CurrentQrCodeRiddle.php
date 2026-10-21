<?php

declare(strict_types=1);

namespace App\ApiResource;

use App\Entity\QrCodeRiddle;

final class CurrentQrCodeRiddle extends CurrentRiddle
{
    public static function from(QrCodeRiddle $riddle): self
    {
        $currentRiddle = new self();
        $currentRiddle->type = 'qr_code';

        return $currentRiddle;
    }
}
