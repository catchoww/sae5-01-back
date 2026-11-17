<?php

declare(strict_types=1);

namespace App\Answer;

use App\ApiResource\RiddleAnswer;
use App\Entity\QrCodeRiddle;
use App\Entity\Riddle;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Right when the scanned code holds the riddle's token.
 */
final readonly class QrCodeAnswerChecker implements AnswerChecker
{
    public function supports(Riddle $riddle): bool
    {
        return $riddle instanceof QrCodeRiddle;
    }

    public function isRight(Riddle $riddle, RiddleAnswer $answer): bool
    {
        \assert($riddle instanceof QrCodeRiddle);
        if (null === $answer->token || '' === trim($answer->token)) {
            throw new UnprocessableEntityHttpException('Scanne le QR code de la halte.');
        }

        return hash_equals((string) $riddle->getExpectedToken(), trim($answer->token));
    }
}
