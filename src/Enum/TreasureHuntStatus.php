<?php

namespace App\Enum;

enum TreasureHuntStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
