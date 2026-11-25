<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Answer\GeoAnswerChecker;
use App\ApiResource\Riddle\ZoneView;
use App\Entity\FreeTextRiddle;
use App\Entity\Riddle;
use App\Service\HalteZoneDrawer;
use Codeception\Test\Unit;

final class HalteZoneDrawerTest extends Unit
{
    public function testThePlaceLiesInsideTheZoneAwayFromItsCenter(): void
    {
        $drawer = new HalteZoneDrawer('test-secret');

        for ($id = 1; $id <= 50; ++$id) {
            $zone = $drawer->around($this->riddle($id));
            $this->assertInstanceOf(ZoneView::class, $zone);

            $distance = GeoAnswerChecker::distanceInMeters(49.2433117, 4.0623589, $zone->centerLatitude, $zone->centerLongitude);
            $this->assertGreaterThan(0.25 * HalteZoneDrawer::RADIUS_METERS, $distance, "Riddle $id lies too close to the center.");
            $this->assertLessThan(0.75 * HalteZoneDrawer::RADIUS_METERS, $distance, "Riddle $id lies too close to the edge.");
        }
    }

    public function testTheZoneIsTheSameAtEveryRequest(): void
    {
        $riddle = $this->riddle(7);

        $this->assertEquals(new HalteZoneDrawer('test-secret')->around($riddle), new HalteZoneDrawer('test-secret')->around($riddle));
    }

    public function testAnotherSecretMovesTheZone(): void
    {
        $riddle = $this->riddle(7);

        $this->assertNotEquals(new HalteZoneDrawer('test-secret')->around($riddle), new HalteZoneDrawer('prod-secret')->around($riddle));
    }

    public function testARiddleWithoutPlaceHasNoZone(): void
    {
        $riddle = $this->riddle(7)->setPlaceLatitude(null)->setPlaceLongitude(null);

        $this->assertNull(new HalteZoneDrawer('test-secret')->around($riddle));
    }

    private function riddle(int $id): Riddle
    {
        $riddle = new FreeTextRiddle()->setPlaceLatitude('49.2433117')->setPlaceLongitude('4.0623589');
        new \ReflectionProperty(Riddle::class, 'id')->setValue($riddle, $id);

        return $riddle;
    }
}
