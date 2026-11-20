<?php

declare(strict_types=1);

namespace App\Service;

/**
 * The token a QR code riddle expects: drawn by the server, never typed by a designer, so it
 * cannot be guessed from the hunt or the place. The QR code printed on the poster holds it alone.
 */
final readonly class QrCodeTokenGenerator
{
    /** No 0, O, 1 nor I: the token stays readable if someone has to copy it by hand. */
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const int LENGTH = 20;

    public function generate(): string
    {
        $token = '';
        for ($i = 0; $i < self::LENGTH; ++$i) {
            $token .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
        }

        return $token;
    }
}
