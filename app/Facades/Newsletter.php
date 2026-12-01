<?php

namespace App\Facades;

use App\Services\Storefront\NewsletterService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\NewsletterSubscriber subscribe(string $email, string $locale = 'ar')
 * @method static bool unsubscribe(string $email)
 *
 * @see NewsletterService
 */
class Newsletter extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return NewsletterService::class;
    }
}
