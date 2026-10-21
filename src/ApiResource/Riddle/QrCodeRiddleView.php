<?php

declare(strict_types=1);

namespace App\ApiResource\Riddle;

final class QrCodeRiddleView extends RiddleView
{
    public function __construct()
    {
        $this->type = 'qr_code';
    }
}
