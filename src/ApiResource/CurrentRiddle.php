<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\QrCodeRiddle;
use App\Entity\RiddleProgress;

/**
 * The riddle a player is on, with the fields of the front types (src/types/Riddle.ts).
 *
 * Copied field by field from the entity, never serialized from it: the accepted answers,
 * the right choices, the QR token and the arrival point of a position riddle must not reach
 * the client, or a hunt can be solved from the browser's network tab.
 */
abstract class CurrentRiddle
{
    public int $id;

    public int $huntId;

    public int $order;

    public string $type;

    public string $question;

    public int $penaltySeconds;

    public ?int $timeLimitSeconds;

    public ?string $placeName;

    public ?string $placeImagePath;

    public ?float $placeLatitude;

    public ?float $placeLongitude;

    #[ApiProperty(genId: false)]
    public CurrentRiddleProgress $progress;

    public static function of(RiddleProgress $progress): self
    {
        $riddle = $progress->getRiddle();

        $currentRiddle = match (true) {
            $riddle instanceof FreeTextRiddle => CurrentFreeTextRiddle::from($riddle),
            $riddle instanceof ChoiceRiddle => CurrentChoiceRiddle::from($riddle),
            $riddle instanceof QrCodeRiddle => CurrentQrCodeRiddle::from($riddle),
            $riddle instanceof GeoRiddle => CurrentGeoRiddle::from($riddle),
            default => throw new \LogicException(\sprintf('No read model for the riddle %s.', get_debug_type($riddle))),
        };

        $currentRiddle->id = $riddle->getId();
        $currentRiddle->huntId = $riddle->getTreasureHunt()->getId();
        $currentRiddle->order = $riddle->getOrderInHunt();
        $currentRiddle->question = $riddle->getQuestion();
        $currentRiddle->penaltySeconds = $riddle->getPenaltySeconds();
        $currentRiddle->timeLimitSeconds = $riddle->getTimeLimitSeconds();
        $currentRiddle->placeName = $riddle->getPlaceName();
        $currentRiddle->placeImagePath = $riddle->getPlaceImagePath();
        // Doctrine reads the decimal columns as strings, the front expects numbers.
        $currentRiddle->placeLatitude = self::toFloat($riddle->getPlaceLatitude());
        $currentRiddle->placeLongitude = self::toFloat($riddle->getPlaceLongitude());
        $currentRiddle->progress = CurrentRiddleProgress::of($progress);

        return $currentRiddle;
    }

    private static function toFloat(?string $decimal): ?float
    {
        return null === $decimal ? null : (float) $decimal;
    }
}
