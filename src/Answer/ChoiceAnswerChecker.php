<?php

declare(strict_types=1);

namespace App\Answer;

use App\ApiResource\RiddleAnswer;
use App\Entity\ChoiceRiddle;
use App\Entity\Riddle;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Right when the ticked choices are exactly the right ones, whatever their order.
 */
final readonly class ChoiceAnswerChecker implements AnswerChecker
{
    public function supports(Riddle $riddle): bool
    {
        return $riddle instanceof ChoiceRiddle;
    }

    public function isRight(Riddle $riddle, RiddleAnswer $answer): bool
    {
        \assert($riddle instanceof ChoiceRiddle);
        if (null === $answer->choiceIds || [] === $answer->choiceIds) {
            throw new UnprocessableEntityHttpException('Choisis au moins une réponse.');
        }

        return self::sorted($answer->choiceIds) === self::sorted($riddle->getCorrectChoiceIds());
    }

    /**
     * @param array<int, string> $ids
     *
     * @return list<string>
     */
    private static function sorted(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }
}
