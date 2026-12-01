<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\OpenClosed;
use Database\Factories\RegisterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Register extends Model
{
    /** @use HasFactory<RegisterFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(CashierShift::class);
    }

    public function openShift(): HasOne
    {
        return $this->hasOne(CashierShift::class)->where('status', OpenClosed::Open)->latestOfMany();
    }
}
