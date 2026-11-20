<?php

declare(strict_types=1);

namespace App\Service;

use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * The QR code of a poster, as an SVG data URI: sharp at any print size, and it holds the token
 * alone, which is what the player app sends when it scans it. The medium error correction
 * still reads a poster a little worn or creased.
 */
final readonly class QrCodeImage
{
    public function dataUri(string $token): string
    {
        $qrCode = new QrCode(
            data: $token,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 480,
            margin: 0,
        );

        return new SvgWriter()->write($qrCode)->getDataUri();
    }
}
