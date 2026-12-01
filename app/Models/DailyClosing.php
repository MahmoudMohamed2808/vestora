<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\OpenClosed;
use Database\Factories\DailyClosingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClosing extends Model
{
    /** @use HasFactory<DailyClosingFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OpenClosed::class,
            'business_date' => 'date',
            'total_sales' => 'decimal:2', 'total_returns' => 'decimal:2',
            'cash_expected' => 'decimal:2', 'cash_counted' => 'decimal:2', 'difference' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
