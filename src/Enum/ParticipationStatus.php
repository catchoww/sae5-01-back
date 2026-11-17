<?php

namespace App\Enum;

enum ParticipationStatus: string
{
    case Registered = 'registered';
    case InProgress = 'in_progress';
    case Finished = 'finished';
    case Abandoned = 'abandoned';
    case Paused = 'paused';
}
