<?php

namespace App\Services\Storefront;

use App\Models\NewsletterSubscriber;

class NewsletterService
{
    /**
     * Idempotent: resubscribes an inactive address and refreshes its locale.
     */
    public function subscribe(string $email, string $locale = 'ar'): NewsletterSubscriber
    {
        $email = mb_strtolower(trim($email));

        $subscriber = NewsletterSubscriber::query()->firstOrNew(['email' => $email]);

        $subscriber->fill([
            'locale' => $locale,
            'is_active' => true,
            'subscribed_at' => now(),
            'unsubscribed_at' => null,
        ]);

        $subscriber->save();

        return $subscriber;
    }

    public function unsubscribe(string $email): bool
    {
        $subscriber = NewsletterSubscriber::query()
            ->where('email', mb_strtolower(trim($email)))
            ->where('is_active', true)
            ->first();

        if ($subscriber === null) {
            return false;
        }

        $subscriber->is_active = false;
        $subscriber->unsubscribed_at = now();
        $subscriber->save();

        return true;
    }
}
