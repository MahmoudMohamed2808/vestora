<?php

namespace App\Models;

use Database\Factories\AddonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Addon extends Model
{
    /** @use HasFactory<AddonFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function isActive(): bool
    {
        return $this->is_enabled && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_enabled', true)->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
