<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\DocumentSequenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSequence extends Model
{
    /** @use HasFactory<DocumentSequenceFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['year' => 'integer', 'last_number' => 'integer'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
