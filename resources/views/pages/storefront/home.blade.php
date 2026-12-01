<?php

use App\Services\Storefront\CartService;
use App\Services\Storefront\StorefrontCatalogService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::storefront')] #[Title('Vestora')] class extends Component {
    /**
     * @return Collection<int, \App\Models\Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return app(StorefrontCatalogService::class)->featuredCategories(6);
    }

    /**
     * @return Collection<int, \App\Models\Product>
     */
    #[Computed]
    public function newArrivals(): Collection
    {
        return app(StorefrontCatalogService::class)->newArrivals(8);
    }

    /**
     * @return Collection<int, \App\Models\Product>
     */
    #[Computed]
    public function bestSellers(): Collection
    {
        return app(StorefrontCatalogService::class)->bestSellers(8);
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    public function availability(): array
    {
        return app(StorefrontCatalogService::class)->availability(
            $this->newArrivals->merge($this->bestSellers),
        );
    }

    #[Computed]
    public function freeShippingThreshold(): ?float
    {
        return app(CartService::class)->freeShippingThreshold();
    }
}; ?>

<div>
    <section class="relative overflow-hidden bg-zinc-900 text-white">
        <div class="mx-auto flex max-w-7xl flex-col items-start gap-6 px-4 py-20 sm:px-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-zinc-400">
                {{ __('storefront.brand.name') }}
            </p>

            <h1 class="max-w-2xl text-4xl font-semibold tracking-tight sm:text-5xl">
                {{ __('storefront.brand.tagline') }}
            </h1>

            <div class="flex flex-wrap gap-3">
                <a
                    href="{{ route('storefront.shop') }}"
                    wire:navigate
                    class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-zinc-900 transition hover:bg-zinc-200"
                >
                    {{ __('storefront.nav.shop') }}
                    <flux:icon name="arrow-right" class="size-4 rtl:rotate-180" />
                </a>

                <a
                    href="{{ route('storefront.stores') }}"
                    wire:navigate
                    class="inline-flex items-center gap-2 rounded-full border border-white/30 px-6 py-3 text-sm font-semibold text-white transition hover:border-white"
                >
                    {{ __('storefront.home.visit_us') }}
                </a>
            </div>
        </div>
    </section>

    <div class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900">
        <div class="mx-auto grid max-w-7xl gap-4 px-4 py-4 text-xs font-medium text-zinc-600 dark:text-zinc-300 sm:grid-cols-3 sm:px-6 lg:px-8">
            <p class="flex items-center gap-2">
                <flux:icon name="truck" class="size-4" />
                {{ __('storefront.home.trust_delivery') }}
            </p>
            <p class="flex items-center gap-2">
                <flux:icon name="arrow-path" class="size-4" />
                {{ __('storefront.announcements.returns', ['days' => config('erp.return_window_days', 14)]) }}
            </p>
            <p class="flex items-center gap-2">
                <flux:icon name="banknotes" class="size-4" />
                {{ __('storefront.announcements.cod') }}
            </p>
        </div>
    </div>

    @if ($this->categories->isNotEmpty())
        <section class="mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-2xl font-semibold tracking-tight">{{ __('storefront.home.shop_categories') }}</h2>

                <a href="{{ route('storefront.shop') }}" wire:navigate class="text-sm font-medium text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
                    {{ __('storefront.home.view_all') }}
                </a>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($this->categories as $category)
                    <a
                        href="{{ route('storefront.shop') }}"
                        wire:navigate
                        class="group flex flex-col items-center justify-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-8 text-center transition hover:border-zinc-400 hover:shadow-sm dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-600"
                    >
                        <span class="flex size-10 items-center justify-center rounded-full bg-zinc-100 text-zinc-500 group-hover:bg-zinc-900 group-hover:text-white dark:bg-zinc-800 dark:text-zinc-400">
                            <flux:icon name="tag" class="size-5" />
                        </span>
                        <span class="text-sm font-medium">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($this->newArrivals->isNotEmpty())
        <section class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-2xl font-semibold tracking-tight">{{ __('storefront.home.new_arrivals') }}</h2>

                <a href="{{ route('storefront.shop') }}" wire:navigate class="text-sm font-medium text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
                    {{ __('storefront.home.view_all') }}
                </a>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($this->newArrivals as $product)
                    <x-storefront.product-card :product="$product" :availability="$this->availability" :eager="$loop->first" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($this->bestSellers->isNotEmpty())
        <section class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-2xl font-semibold tracking-tight">{{ __('storefront.home.best_sellers') }}</h2>

                <a href="{{ route('storefront.shop') }}" wire:navigate class="text-sm font-medium text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
                    {{ __('storefront.home.view_all') }}
                </a>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($this->bestSellers as $product)
                    <x-storefront.product-card :product="$product" :availability="$this->availability" />
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto w-full max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <flux:icon name="truck" class="size-6 text-zinc-400" />
                <h3 class="mt-4 text-sm font-semibold">{{ __('storefront.home.trust_delivery') }}</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('storefront.home.trust_delivery_text') }}</p>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <flux:icon name="arrow-path" class="size-6 text-zinc-400" />
                <h3 class="mt-4 text-sm font-semibold">{{ __('storefront.home.trust_returns') }}</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('storefront.home.trust_returns_text', ['days' => config('erp.return_window_days', 14)]) }}
                </p>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <flux:icon name="banknotes" class="size-6 text-zinc-400" />
                <h3 class="mt-4 text-sm font-semibold">{{ __('storefront.home.trust_payment') }}</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('storefront.home.trust_payment_text') }}</p>
            </div>
        </div>

        @if ($this->freeShippingThreshold !== null)
            <p class="mt-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('storefront.announcements.free_shipping', ['amount' => \App\Support\Money::format($this->freeShippingThreshold)]) }}
            </p>
        @endif
    </section>
</div>
