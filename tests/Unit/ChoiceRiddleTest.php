<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\ChoiceRiddle;
use Codeception\Test\Unit;

final class ChoiceRiddleTest extends Unit
{
    public function testOneRightChoiceIsNotAMultipleAnswer(): void
    {
        $riddle = new ChoiceRiddle()->setCorrectChoiceIds(['b']);

        $this->assertFalse($riddle->hasMultipleAnswers());
    }

    public function testSeveralRightChoicesAreAMultipleAnswer(): void
    {
        $riddle = new ChoiceRiddle()->setCorrectChoiceIds(['a', 'c']);

        $this->assertTrue($riddle->hasMultipleAnswers());
    }

    public function testARepeatedChoiceCountsOnce(): void
    {
        $riddle = new ChoiceRiddle()->setCorrectChoiceIds(['a', 'a']);

        $this->assertFalse($riddle->hasMultipleAnswers());
    }
}
