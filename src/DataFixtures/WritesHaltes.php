<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Riddle;
use App\Entity\TreasureHunt;
use Doctrine\Persistence\ObjectManager;

/**
 * Haltes written by hand, each on a real place of the campus, read on OpenStreetMap.
 */
trait WritesHaltes
{
    /**
     * Adds the riddle after the last halte of the hunt.
     *
     * @param array{string, string, string} $place its name, latitude and longitude
     */
    private function halte(ObjectManager $manager, TreasureHunt $hunt, Riddle $riddle, string $question, array $place, int $penaltySeconds, ?int $timeLimitSeconds = null): void
    {
        [$placeName, $latitude, $longitude] = $place;
        $riddle
            ->setOrderInHunt($hunt->getRiddles()->count() + 1)
            ->setQuestion($question)
            ->setPenaltySeconds($penaltySeconds)
            ->setTimeLimitSeconds($timeLimitSeconds)
            ->setPlaceName($placeName)
            ->setPlaceLatitude($latitude)
            ->setPlaceLongitude($longitude);
        $hunt->addRiddle($riddle);
        $manager->persist($riddle);
    }
}
