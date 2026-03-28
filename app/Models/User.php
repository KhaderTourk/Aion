<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'wallet_address',
        'kyc_status',
        'kyc_document_path',
        'wallet_verification_nonce',
        'wallet_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'kyc_status' => 'boolean',
            'wallet_verified_at' => 'datetime',
        ];
    }

    public function projectsAsClient(): HasMany
    {
        return $this->hasMany(Project::class, 'client_id');
    }

    public function projectsAsFreelancer(): HasMany
    {
        return $this->hasMany(Project::class, 'freelancer_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isKycVerified(): bool
    {
        return $this->kyc_status === true;
    }
}
