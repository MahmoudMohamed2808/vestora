<?php

namespace App\Models;

use Database\Factories\SizeGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SizeGroup extends Model
{
    /** @use HasFactory<SizeGroupFactory> */
    use HasFactory;

    public function sizes(): HasMany
    {
        return $this->hasMany(Size::class)->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
