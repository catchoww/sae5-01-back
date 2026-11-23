<?php

declare(strict_types=1);

namespace App\Answer;

use App\ApiResource\RiddleAnswer;
use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\Riddle;
use App\Repository\AttemptRepository;

use function Symfony\Component\String\u;

/**
 * What the players answered at a free text or choice halte, so that a designer can spot a right
 * answer they forgot to accept. Each answer is checked against the riddle as it is now.
 */
final readonly class HalteAnswers
{
    /** From this many players, a refused free text answer is offered to the designer. */
    public const int SUGGESTION_PLAYERS = 3;

    public function __construct(
        private AttemptRepository $attemptRepository,
        private FreeTextAnswerChecker $freeTextChecker,
        private ChoiceAnswerChecker $choiceChecker,
    ) {
    }

    public static function supports(Riddle $riddle): bool
    {
        return $riddle instanceof FreeTextRiddle || $riddle instanceof ChoiceRiddle;
    }

    /**
     * The answers given at the halte, the most given first.
     *
     * @return list<GivenAnswer>
     */
    public function of(Riddle $riddle): array
    {
        /** @var array<string, array{label: string, accepted: bool, players: array<int, true>}> $groups */
        $groups = [];
        foreach ($this->attemptRepository->findAnswersTo($riddle) as $row) {
            $answer = self::decode($row['submittedAnswer']);
            $group = match (true) {
                $riddle instanceof FreeTextRiddle => $this->freeTextGroup($riddle, $answer),
                $riddle instanceof ChoiceRiddle => $this->choiceGroup($riddle, $answer),
                default => null,
            };
            if (null === $group) {
                continue;
            }

            [$key, $label, $accepted] = $group;
            $groups[$key] ??= ['label' => $label, 'accepted' => $accepted, 'players' => []];
            $groups[$key]['players'][$row['participationId']] = true;
        }

        $most = max([1, ...array_map(static fn (array $group): int => \count($group['players']), $groups)]);
        $answers = array_map(static fn (array $group): GivenAnswer => new GivenAnswer(
            $group['label'],
            \count($group['players']),
            $group['accepted'],
            (int) round(\count($group['players']) * 100 / $most),
            $riddle instanceof FreeTextRiddle && !$group['accepted'] && \count($group['players']) >= self::SUGGESTION_PLAYERS,
        ), array_values($groups));

        usort($answers, static fn (GivenAnswer $a, GivenAnswer $b): int => [$b->players, $a->label] <=> [$a->players, $b->label]);

        return $answers;
    }

    /**
     * @return array{string, string, bool}|null the grouping key, the label and whether it is accepted
     */
    private function freeTextGroup(FreeTextRiddle $riddle, RiddleAnswer $answer): ?array
    {
        $text = u($answer->text ?? '')->collapseWhitespace()->toString();
        if ('' === $text) {
            return null;
        }

        return [$this->freeTextChecker->normalize($text, $riddle), $text, $this->freeTextChecker->isRight($riddle, $answer)];
    }

    /**
     * @return array{string, string, bool}|null the grouping key, the label and whether it is accepted
     */
    private function choiceGroup(ChoiceRiddle $riddle, RiddleAnswer $answer): ?array
    {
        $ids = array_values(array_unique($answer->choiceIds ?? []));
        if ([] === $ids) {
            return null;
        }
        sort($ids);

        $labels = array_column($riddle->getChoices(), 'label', 'id');
        $label = implode(', ', array_map(static fn (string $id): string => $labels[$id] ?? $id, $ids));

        return [implode(',', $ids), $label, $this->choiceChecker->isRight($riddle, $answer)];
    }

    /**
     * Attempt::$submittedAnswer holds the JSON of RiddleAnswer::summary().
     */
    private static function decode(string $submitted): RiddleAnswer
    {
        $sent = json_decode($submitted, true);
        $answer = new RiddleAnswer();
        if (!\is_array($sent)) {
            return $answer;
        }

        if (\is_string($sent['text'] ?? null)) {
            $answer->text = $sent['text'];
        }
        if (\is_array($sent['choiceIds'] ?? null)) {
            $answer->choiceIds = array_values(array_map(strval(...), $sent['choiceIds']));
        }

        return $answer;
    }
}
