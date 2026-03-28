<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAudit extends Model
{
    use HasUuids;

    protected $fillable = [
        'project_id',
        'submission_version',
        'audit_report',
        'quality_score',
        'is_passed',
    ];

    protected function casts(): array
    {
        return [
            'audit_report' => 'array',
            'quality_score' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
