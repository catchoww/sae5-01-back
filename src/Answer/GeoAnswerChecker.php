<?php

declare(strict_types=1);

namespace App\Answer;

use App\ApiResource\RiddleAnswer;
use App\Entity\GeoRiddle;
use App\Entity\Riddle;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Right when the player stands within the riddle's radius. GPS spoofing is out of scope.
 */
final readonly class GeoAnswerChecker implements AnswerChecker
{
    private const float EARTH_RADIUS_METERS = 6_371_000.0;

    public function supports(Riddle $riddle): bool
    {
        return $riddle instanceof GeoRiddle;
    }

    public function isRight(Riddle $riddle, RiddleAnswer $answer): bool
    {
        \assert($riddle instanceof GeoRiddle);
        if (null === $answer->latitude || null === $answer->longitude) {
            throw new UnprocessableEntityHttpException('Ta position est introuvable.');
        }

        $distance = self::distanceInMeters(
            (float) $riddle->getLatitude(),
            (float) $riddle->getLongitude(),
            $answer->latitude,
            $answer->longitude,
        );

        return $distance <= $riddle->getRadiusMeter();
    }

    /**
     * Haversine distance between two points, in meters.
     */
    public static function distanceInMeters(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude)) * sin($longitudeDelta / 2) ** 2;

        return 2 * self::EARTH_RADIUS_METERS * asin(min(1.0, sqrt($a)));
    }
}
