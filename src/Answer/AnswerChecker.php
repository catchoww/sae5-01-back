<?php

declare(strict_types=1);

namespace App\Answer;

use App\ApiResource\RiddleAnswer;
use App\Entity\Riddle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Checks the answer to one type of riddle. Every class implementing it is tagged on its own.
 */
#[AutoconfigureTag]
interface AnswerChecker
{
    public function supports(Riddle $riddle): bool;

    /**
     * @throws UnprocessableEntityHttpException when the body lacks the field of this type
     */
    public function isRight(Riddle $riddle, RiddleAnswer $answer): bool;
}
