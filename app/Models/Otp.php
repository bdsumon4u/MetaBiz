<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $expires_at
 * @property bool $verified
 */
final class Otp extends Model
{
    use HasFactory;

    protected $fillable = [
        'identifier',
        'type',
        'code',
        'expires_at',
        'verified',
        'session_id',
    ];

    public function isExpired(): bool
    {
        /** @var Carbon $expiresAt */
        $expiresAt = $this->expires_at;

        return $expiresAt->isPast();
    }

    public function isValid(): bool
    {
        return ! $this->verified && ! $this->isExpired();
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified' => 'boolean',
        ];
    }
}
