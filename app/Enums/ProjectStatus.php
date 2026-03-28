<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Draft = 'draft';
    case BlueprintPhase = 'blueprint_phase';
    case Hiring = 'hiring';
    case InProgress = 'in_progress';
    case Auditing = 'auditing';
    case Completed = 'completed';
    case Disputed = 'disputed';
}
