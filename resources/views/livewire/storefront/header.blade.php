<?php

use App\Services\Storefront\CartService;
use App\Services\Storefront\StorefrontCatalogService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public int $cartCount = 0;

    public function mount(CartService $cart): void
    {
        $this->cartCount = $cart->count();
    }

    #[On('cart-updated')]
    public function refreshCartCount(CartService $cart): void
    {
        $this->cartCount = $cart->count();
    }

    /**
     * @return Collection<int, \App\Models\Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return app(StorefrontCatalogService::class)->menuCategories();
    }

    #[Computed]
    public function freeShippingThreshold(): ?float
    {
        return app(CartService::class)->freeShippingThreshold();
    }
}; ?>

<header class="sticky top-0 z-40 border-b border-zinc-200 bg-white/95 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95">
    <div class="bg-zinc-900 text-white dark:bg-zinc-800">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-6 gap-y-1 px-4 py-2 text-[11px] font-medium sm:px-6 lg:px-8">
            @if ($this->freeShippingThreshold !== null)
                <span>{{ __('storefront.announcements.free_shipping', ['amount' => \App\Support\Money::format($this->freeShippingThreshold)]) }}</span>
            @endif
            <span>{{ __('storefront.announcements.returns', ['days' => config('erp.return_window_days', 14)]) }}</span>
            <span>{{ __('storefront.announcements.cod') }}</span>
        </div>
    </div>

    <div class="mx-auto flex w-full max-w-7xl items-center gap-3 px-4 py-4 sm:px-6 lg:px-8" x-data="{ mobileOpen: false }">
        <button
            type="button"
            class="inline-flex size-10 items-center justify-center rounded-md text-zinc-600 hover:bg-zinc-100 lg:hidden dark:text-zinc-300 dark:hover:bg-zinc-800"
            x-on:click="mobileOpen = ! mobileOpen"
            :aria-expanded="mobileOpen"
            aria-label="{{ __('storefront.nav.menu') }}"
        >
            <flux:icon name="bars-3" class="size-5" x-show="! mobileOpen" />
            <flux:icon name="x-mark" class="size-5" x-show="mobileOpen" x-cloak />
        </button>

        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2 text-lg font-semibold tracking-tight">
            <span class="flex size-9 items-center justify-center rounded-md bg-zinc-900 text-white dark:bg-white dark:text-zinc-900">
                <x-app-logo-icon class="size-5 fill-current" />
            </span>
            <span>{{ __('storefront.brand.name') }}</span>
        </a>

        <nav class="ms-4 hidden items-center gap-1 lg:flex" aria-label="{{ __('storefront.nav.menu') }}">
            <a href="{{ route('home') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">
                {{ __('storefront.nav.home') }}
            </a>
            <a href="{{ route('storefront.shop') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">
                {{ __('storefront.nav.shop') }}
            </a>
            <a href="{{ route('storefront.stores') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">
                {{ __('storefront.nav.stores') }}
            </a>
            <a href="{{ route('storefront.track-order') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">
                {{ __('storefront.nav.track_order') }}
            </a>
        </nav>

        <div class="ms-auto flex items-center gap-1">
            <form action="{{ route('storefront.search') }}" method="GET" class="hidden items-center md:flex">
                <flux:input
                    name="q"
                    type="search"
                    size="sm"
                    icon="magnifying-glass"
                    :placeholder="__('storefront.search.placeholder')"
                    class="w-56"
                />
            </form>

            <div class="hidden items-center gap-1 sm:flex">
                @foreach (['en', 'ar'] as $locale)
                    <a
                        href="{{ route('locale.switch', $locale) }}"
                        class="rounded-md px-2 py-1 text-xs font-semibold uppercase {{ app()->getLocale() === $locale ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' }}"
                    >
                        {{ $locale }}
                    </a>
                @endforeach
            </div>

            <a
                href="{{ auth()->check() ? route('account.overview') : route('login') }}"
                wire:navigate
                class="inline-flex size-10 items-center justify-center rounded-md text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800"
                aria-label="{{ __('storefront.nav.account') }}"
            >
                <flux:icon name="user" class="size-5" />
            </a>

            <button
                type="button"
                wire:click="$dispatch('cart-open')"
                class="relative inline-flex size-10 items-center justify-center rounded-md text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800"
                aria-label="{{ __('storefront.nav.cart') }}"
            >
                <flux:icon name="shopping-bag" class="size-5" />

                @if ($cartCount > 0)
                    <span class="absolute -end-0.5 -top-0.5 flex min-w-5 items-center justify-center rounded-full bg-zinc-900 px-1.5 text-[10px] font-semibold leading-5 text-white dark:bg-white dark:text-zinc-900">
                        {{ $cartCount > 99 ? '99+' : $cartCount }}
                    </span>
                @endif
            </button>
        </div>
    </div>

    @if ($this->categories->isNotEmpty())
        <div class="hidden border-t border-zinc-100 dark:border-zinc-800 lg:block">
            <nav class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 py-2 sm:px-6 lg:px-8" aria-label="{{ __('storefront.home.shop_categories') }}">
                @foreach ($this->categories as $category)
                    <a
                        href="{{ route('storefront.shop') }}"
                        wire:navigate
                        class="whitespace-nowrap rounded-md px-3 py-1.5 text-sm text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white"
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </nav>
        </div>
    @endif

    <div class="border-t border-zinc-100 dark:border-zinc-800 lg:hidden" x-show="mobileOpen" x-cloak>
        <nav class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-4 sm:px-6" aria-label="{{ __('storefront.nav.menu') }}">
            <a href="{{ route('home') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('storefront.nav.home') }}</a>
            <a href="{{ route('storefront.shop') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('storefront.nav.shop') }}</a>
            <a href="{{ route('storefront.stores') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('storefront.nav.stores') }}</a>
            <a href="{{ route('storefront.track-order') }}" wire:navigate class="rounded-md px-3 py-2 text-sm font-medium hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('storefront.nav.track_order') }}</a>

            <form action="{{ route('storefront.search') }}" method="GET" class="mt-2">
                <flux:input name="q" type="search" icon="magnifying-glass" :placeholder="__('storefront.search.placeholder')" />
            </form>

            <div class="mt-2 flex items-center gap-2">
                @foreach (['en', 'ar'] as $locale)
                    <a
                        href="{{ route('locale.switch', $locale) }}"
                        class="rounded-md border px-2 py-1 text-xs font-semibold uppercase {{ app()->getLocale() === $locale ? 'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-900' : 'border-zinc-300 text-zinc-500 dark:border-zinc-700 dark:text-zinc-400' }}"
                    >
                        {{ $locale }}
                    </a>
                @endforeach
            </div>
        </nav>
    </div>
</header>
