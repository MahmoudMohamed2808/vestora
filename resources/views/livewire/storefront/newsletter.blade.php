<?php

use App\Models\NewsletterSubscriber;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public string $email = '';

    public function subscribe(): void
    {
        $validated = $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        NewsletterSubscriber::query()->updateOrCreate(
            ['email' => $validated['email']],
            [
                'locale' => app()->getLocale(),
                'is_active' => true,
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ],
        );

        $this->reset('email');

        Flux::toast(text: __('storefront.footer.subscribed'));
    }
}; ?>

<form wire:submit="subscribe" class="flex flex-col gap-2">
    <label for="newsletter-email" class="sr-only">{{ __('storefront.footer.email_placeholder') }}</label>

    <div class="flex gap-2">
        <flux:input
            id="newsletter-email"
            wire:model="email"
            type="email"
            name="email"
            autocomplete="email"
            :placeholder="__('storefront.footer.email_placeholder')"
            class="min-w-0 flex-1"
        />

        <flux:button type="submit" variant="primary">
            {{ __('storefront.footer.subscribe') }}
        </flux:button>
    </div>

    @error('email')
        <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror

    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('storefront.footer.newsletter_hint') }}</p>
</form>
