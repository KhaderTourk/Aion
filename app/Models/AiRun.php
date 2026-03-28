<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRun extends Model
{
    use HasUuids;

    public const TYPE_BLUEPRINT = 'blueprint';

    public const TYPE_AUDIT = 'audit';

    protected $fillable = [
        'run_type',
        'project_id',
        'model',
        'prompt_tokens',
        'completion_tokens',
        'latency_ms',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
