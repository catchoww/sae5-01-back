<?php

declare(strict_types=1);

namespace App\Answer;

use App\ApiResource\RiddleAnswer;
use App\Entity\FreeTextRiddle;
use App\Entity\Riddle;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

use function Symfony\Component\String\u;

/**
 * Right when the text matches one of the accepted answers, spaces trimmed and collapsed,
 * case and accents ignored unless the riddle says otherwise.
 */
final readonly class FreeTextAnswerChecker implements AnswerChecker
{
    public function supports(Riddle $riddle): bool
    {
        return $riddle instanceof FreeTextRiddle;
    }

    public function isRight(Riddle $riddle, RiddleAnswer $answer): bool
    {
        \assert($riddle instanceof FreeTextRiddle);
        if (null === $answer->text || '' === trim($answer->text)) {
            throw new UnprocessableEntityHttpException('Écris ta réponse.');
        }

        $given = $this->normalize($answer->text, $riddle);
        foreach ($riddle->getAcceptedAnswers() as $accepted) {
            if ($this->normalize($accepted, $riddle) === $given) {
                return true;
            }
        }

        return false;
    }

    /**
     * The form two answers share when the riddle takes them as the same one.
     */
    public function normalize(string $text, FreeTextRiddle $riddle): string
    {
        $text = u($text)->collapseWhitespace();
        if (!$riddle->isCaseSensitive()) {
            $text = $text->lower();
        }
        if (!$riddle->isAccentSensitive()) {
            $text = $text->ascii();
        }

        return $text->toString();
    }
}
