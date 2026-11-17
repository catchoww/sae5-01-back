<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Answer\GeoAnswerChecker;
use App\ApiResource\RiddleAnswer;
use App\Entity\GeoRiddle;
use Codeception\Test\Unit;

final class GeoAnswerCheckerTest extends Unit
{
    public function testAPlayerInsideTheRadiusIsRight(): void
    {
        // About 55 m north of the point.
        $this->assertTrue($this->check(49.2535, 4.0333));
    }

    public function testAPlayerOutsideTheRadiusIsWrong(): void
    {
        // About 220 m north of the point.
        $this->assertFalse($this->check(49.2550, 4.0333));
    }

    public function testTheDistanceBetweenReimsAndParisIsAbout130Km(): void
    {
        $distance = GeoAnswerChecker::distanceInMeters(49.2583, 4.0317, 48.8566, 2.3522);
        $this->assertEqualsWithDelta(130_000, $distance, 3_000);
    }

    private function check(float $latitude, float $longitude): bool
    {
        $riddle = new GeoRiddle()->setLatitude('49.2530')->setLongitude('4.0333')->setRadiusMeter(100);
        $answer = new RiddleAnswer();
        $answer->latitude = $latitude;
        $answer->longitude = $longitude;

        return new GeoAnswerChecker()->isRight($riddle, $answer);
    }
}
