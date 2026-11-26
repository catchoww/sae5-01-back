<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

/**
 * What the API and the back office say once the sign-in attempts are used up: the same
 * sentence on both sides, with the minutes left before the next try.
 */
final class TooManyAttemptsMessage
{
    public static function for(TooManyLoginAttemptsAuthenticationException $exception): string
    {
        $minutes = (int) ($exception->getMessageData()['%minutes%'] ?? 1);

        return \sprintf(
            'Trop de tentatives de connexion : réessaie dans %d minute%s.',
            $minutes,
            $minutes > 1 ? 's' : '',
        );
    }
}
