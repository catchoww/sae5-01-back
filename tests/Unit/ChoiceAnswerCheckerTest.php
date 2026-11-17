<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Answer\ChoiceAnswerChecker;
use App\ApiResource\RiddleAnswer;
use App\Entity\ChoiceRiddle;
use Codeception\Test\Unit;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ChoiceAnswerCheckerTest extends Unit
{
    public function testTheRightChoicesInAnyOrderAreRight(): void
    {
        $this->assertTrue($this->check(['a', 'c'], ['c', 'a']));
    }

    public function testAMissingChoiceIsWrong(): void
    {
        $this->assertFalse($this->check(['a', 'c'], ['a']));
    }

    public function testAnExtraChoiceIsWrong(): void
    {
        $this->assertFalse($this->check(['a'], ['a', 'b']));
    }

    public function testNoChoiceIsRefused(): void
    {
        $this->expectException(UnprocessableEntityHttpException::class);
        $this->check(['a'], []);
    }

    /**
     * @param list<string> $correct
     * @param list<string> $ticked
     */
    private function check(array $correct, array $ticked): bool
    {
        $answer = new RiddleAnswer();
        $answer->choiceIds = $ticked;

        return new ChoiceAnswerChecker()->isRight(new ChoiceRiddle()->setCorrectChoiceIds($correct), $answer);
    }
}
