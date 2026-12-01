<?php

namespace App\Facades;

use App\Services\Storefront\ContentService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\ContentPage page(string $slug)
 * @method static \Illuminate\Support\Collection banners(string $placement)
 *
 * @see ContentService
 */
class Content extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ContentService::class;
    }
}
