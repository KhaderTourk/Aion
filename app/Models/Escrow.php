<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EscrowStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Escrow extends Model
{
    use HasUuids;

    protected $fillable = [
        'project_id',
        'smart_contract_address',
        'escrow_status',
        'transaction_hash',
    ];

    protected function casts(): array
    {
        return [
            'escrow_status' => EscrowStatus::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
