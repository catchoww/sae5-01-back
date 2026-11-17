<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Answer\FreeTextAnswerChecker;
use App\ApiResource\RiddleAnswer;
use App\Entity\FreeTextRiddle;
use Codeception\Test\Unit;

final class FreeTextAnswerCheckerTest extends Unit
{
    public function testSpacesCaseAndAccentsAreIgnoredByDefault(): void
    {
        $this->assertTrue($this->check(new FreeTextRiddle()->setAcceptedAnswers(['Cathédrale de Reims']), '  cathedrale   DE reims '));
    }

    public function testAnyAcceptedAnswerIsRight(): void
    {
        $this->assertTrue($this->check(new FreeTextRiddle()->setAcceptedAnswers(['Notre-Dame', 'Cathédrale']), 'cathédrale'));
    }

    public function testACaseSensitiveRiddleRefusesAnotherCase(): void
    {
        $riddle = new FreeTextRiddle()->setAcceptedAnswers(['Reims'])->setCaseSensitive(true);
        $this->assertFalse($this->check($riddle, 'reims'));
    }

    public function testAnAccentSensitiveRiddleRefusesAMissingAccent(): void
    {
        $riddle = new FreeTextRiddle()->setAcceptedAnswers(['Épernay'])->setAccentSensitive(true);
        $this->assertFalse($this->check($riddle, 'epernay'));
    }

    public function testAnotherWordIsWrong(): void
    {
        $this->assertFalse($this->check(new FreeTextRiddle()->setAcceptedAnswers(['Reims']), 'Paris'));
    }

    private function check(FreeTextRiddle $riddle, string $text): bool
    {
        $answer = new RiddleAnswer();
        $answer->text = $text;

        return new FreeTextAnswerChecker()->isRight($riddle, $answer);
    }
}
