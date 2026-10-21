<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Participation;
use App\Enum\ParticipationStatus;

/**
 * A participation as its player follows it. Only the riddle that runs is shown: the riddles
 * not unlocked yet never leave the server.
 */
final class PlayerParticipation
{
    #[ApiProperty(identifier: true)]
    public int $id;

    public ParticipationStatus $status;

    public ?\DateTimeImmutable $startedAt;

    public int $currentRiddleNumber;

    public int $totalRiddles;

    public int $elapsedSeconds;

    public int $penalties;

    /** Null while no riddle runs: before the first start, between two riddles, once over. */
    #[ApiProperty(genId: false)]
    public ?CurrentRiddle $currentRiddle = null;

    public static function of(Participation $participation): self
    {
        $playerParticipation = new self();
        $playerParticipation->id = $participation->getId();
        $playerParticipation->status = $participation->getStatus();
        $playerParticipation->startedAt = $participation->getStartedAt();
        $playerParticipation->currentRiddleNumber = $participation->getCurrentRiddleNumber();
        $playerParticipation->totalRiddles = $participation->getTotalRiddles();
        $playerParticipation->elapsedSeconds = $participation->getElapsedSeconds();
        $playerParticipation->penalties = $participation->getPenalties();

        if (ParticipationStatus::InProgress === $participation->getStatus()) {
            foreach ($participation->getProgress() as $progress) {
                if (null === $progress->getSolvedAt()) {
                    $playerParticipation->currentRiddle = CurrentRiddle::of($progress);
                    break;
                }
            }
        }

        return $playerParticipation;
    }
}
