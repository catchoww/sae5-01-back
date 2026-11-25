<?php

declare(strict_types=1);

namespace App\Service;

use App\ApiResource\Riddle\ZoneView;
use App\Entity\Riddle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The zone sent instead of the place of the running halte. The center is moved away from the
 * place in a direction and by a distance drawn from the riddle and the app secret, so:
 * - the zone is the same at every request, and comparing several gives nothing away;
 * - the code alone does not lead back to the place, as an offset given by the order would.
 */
final readonly class HalteZoneDrawer
{
    public const int RADIUS_METERS = 80;
    /** The place stays between 30 % and 70 % of the radius from the center. */
    private const float MIN_OFFSET = 0.3;
    private const float MAX_OFFSET = 0.7;
    private const float METERS_PER_DEGREE = 111_320.0;

    public function __construct(
        #[Autowire('%kernel.secret%')]
        private string $secret,
    ) {
    }

    public function around(Riddle $riddle): ?ZoneView
    {
        if (null === $riddle->getPlaceLatitude() || null === $riddle->getPlaceLongitude()) {
            return null;
        }

        $hash = hash_hmac('sha256', 'halte-zone-'.$riddle->getId(), $this->secret);
        $bearing = 2 * M_PI * self::fraction($hash, 0);
        $offset = self::RADIUS_METERS * (self::MIN_OFFSET + (self::MAX_OFFSET - self::MIN_OFFSET) * self::fraction($hash, 8));

        $latitude = (float) $riddle->getPlaceLatitude();
        $longitude = (float) $riddle->getPlaceLongitude();

        return new ZoneView(
            $latitude + $offset * cos($bearing) / self::METERS_PER_DEGREE,
            $longitude + $offset * sin($bearing) / (self::METERS_PER_DEGREE * cos(deg2rad($latitude))),
            self::RADIUS_METERS,
        );
    }

    /**
     * A number between 0 and 1, read from eight hex digits of the hash.
     */
    private static function fraction(string $hash, int $start): float
    {
        return hexdec(substr($hash, $start, 8)) / 0xFFFFFFFF;
    }
}
