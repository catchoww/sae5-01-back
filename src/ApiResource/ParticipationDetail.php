<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use App\ApiResource\Riddle\FoundRiddleView;
use App\ApiResource\Riddle\RiddleView;
use App\Enum\ParticipationStatus;
use App\State\ParticipationDetailProvider;
use App\State\StartNextRiddleProcessor;

/**
 * One participation of the signed-in player, with the riddle they are on. Riddles that are
 * not unlocked yet, and the answers of every riddle, never leave the server.
 */
#[ApiResource(
    shortName: 'ParticipationDetail',
    operations: [
        new Get(
            uriTemplate: '/participations/{id}',
            description: 'Returns one of the signed-in player\'s participations and its running riddle, without the answers.',
        ),
        new Post(
            uriTemplate: '/participations/{id}/next-riddle',
            requirements: ['id' => '\d+'],
            status: 200,
            description: 'Opens the next riddle of the signed-in player\'s participation and starts its clock.',
            input: false,
            read: false,
            processor: StartNextRiddleProcessor::class,
        ),
    ],
    // API Platform drops null values by default: the front expects them.
    normalizationContext: ['skip_null_values' => false],
    provider: ParticipationDetailProvider::class,
)]
final class ParticipationDetail
{
    #[ApiProperty(identifier: true)]
    public int $id;

    public ParticipationStatus $status;
    public ?\DateTimeImmutable $startedAt = null;
    /** Order of the last unlocked riddle, 0 before the first one. */
    public int $currentRiddleNumber;
    public int $totalRiddles;
    public int $elapsedSeconds;
    /** Penalties of the whole participation, in seconds. */
    public int $penaltySeconds;

    /** The running riddle, or null when none runs. */
    #[ApiProperty(genId: false)]
    public ?RiddleView $currentRiddle = null;

    /**
     * The riddles already solved, in hunt order, for the map of the player app.
     *
     * @var list<FoundRiddleView>
     */
    #[ApiProperty(genId: false)]
    public array $foundRiddles = [];
}
