<?php

use App\Services\Storefront\CartService;
use App\Support\Money;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public bool $open = false;

    #[On('cart-open')]
    public function openDrawer(): void
    {
        $this->open = true;
    }

    public function closeDrawer(): void
    {
        $this->open = false;
    }

    /**
     * @return array{subtotal: float, discount_total: float, tax_total: float, shipping_fee: float, total: float, coupon_discount: float, items: array<int, array<string, mixed>>, lines: array<int, array<string, mixed>>, coupon: ?\App\Models\Coupon, free_shipping_remaining: ?float}
     */
    #[Computed]
    public function totals(): array
    {
        return app(CartService::class)->totals();
    }
}; ?>

<div>
    @if ($open)
        <div class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="{{ __('storefront.cart.drawer_title') }}">
            <div class="absolute inset-0 bg-zinc-900/50 backdrop-blur-sm" wire:click="closeDrawer"></div>

            <aside class="absolute inset-y-0 end-0 flex w-full max-w-md flex-col bg-white shadow-2xl dark:bg-zinc-900">
                <header class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <h2 class="text-base font-semibold">{{ __('storefront.cart.drawer_title') }}</h2>

                    <button
                        type="button"
                        wire:click="closeDrawer"
                        class="inline-flex size-9 items-center justify-center rounded-md text-zinc-500 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800"
                        aria-label="{{ __('storefront.nav.close') }}"
                    >
                        <flux:icon name="x-mark" class="size-5" />
                    </button>
                </header>

                <div class="flex-1 overflow-y-auto px-5 py-4">
                    @if (count($this->totals['lines']) === 0)
                        <div class="flex h-full flex-col items-center justify-center gap-4 text-center">
                            <span class="flex size-14 items-center justify-center rounded-full bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                                <flux:icon name="shopping-bag" class="size-6" />
                            </span>

                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('storefront.cart.empty_drawer') }}</p>

                            <a href="{{ route('storefront.shop') }}" wire:navigate class="rounded-full bg-zinc-900 px-5 py-2.5 text-sm font-semibold text-white dark:bg-white dark:text-zinc-900">
                                {{ __('storefront.cart.continue') }}
                            </a>
                        </div>
                    @else
                        <ul class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach ($this->totals['lines'] as $line)
                                <li class="flex gap-3 py-4">
                                    @php
                                        $cover = $line['product']->getFirstMediaUrl('cover', 'thumb') ?: $line['product']->getFirstMediaUrl('cover');
                                    @endphp

                                    <div class="size-20 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                        @if ($cover)
                                            <img src="{{ $cover }}" alt="{{ $line['product']->name }}" class="size-full object-cover" loading="lazy">
                                        @else
                                            <div class="flex size-full items-center justify-center text-zinc-400">
                                                <flux:icon name="photo" class="size-6" />
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                                        <p class="truncate text-sm font-medium">{{ $line['product']->name }}</p>

                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ $line['variant']->color?->name }}
                                            @if ($line['variant']->color?->name && $line['variant']->size?->name)
                                                &middot;
                                            @endif
                                            {{ $line['variant']->size?->name }}
                                        </p>

                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ __('storefront.cart.quantity') }}: {{ $line['quantity'] }}
                                        </p>

                                        @if ($line['unavailable'])
                                            <p class="text-xs font-medium text-red-600 dark:text-red-400">
                                                {{ __('storefront.cart.unavailable_item', ['name' => $line['product']->name]) }}
                                            </p>
                                        @elseif ($line['low_stock'])
                                            <p class="text-xs font-medium text-amber-600 dark:text-amber-400">
                                                {{ __('storefront.cart.only_left', ['count' => $line['available']]) }}
                                            </p>
                                        @endif
                                    </div>

                                    <p class="whitespace-nowrap text-sm font-semibold">
                                        {{ Money::format((float) $line['price'] * (int) $line['quantity']) }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if (count($this->totals['lines']) > 0)
                    <footer class="space-y-3 border-t border-zinc-200 px-5 py-4 dark:border-zinc-800">
                        @if ($this->totals['free_shipping_remaining'] !== null)
                            <p class="rounded-md bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                                {{ __('storefront.cart.free_shipping_remaining', ['amount' => Money::format($this->totals['free_shipping_remaining'])]) }}
                            </p>
                        @endif

                        <dl class="space-y-1 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('storefront.cart.subtotal') }}</dt>
                                <dd>{{ Money::format($this->totals['subtotal']) }}</dd>
                            </div>

                            @if ($this->totals['discount_total'] > 0)
                                <div class="flex items-center justify-between">
                                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('storefront.cart.discount') }}</dt>
                                    <dd class="text-emerald-600 dark:text-emerald-400">-{{ Money::format($this->totals['discount_total']) }}</dd>
                                </div>
                            @endif

                            <div class="flex items-center justify-between">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('storefront.cart.tax') }}</dt>
                                <dd>{{ Money::format($this->totals['tax_total']) }}</dd>
                            </div>

                            <div class="flex items-center justify-between border-t border-zinc-200 pt-2 text-base font-semibold dark:border-zinc-800">
                                <dt>{{ __('storefront.cart.grand_total') }}</dt>
                                <dd>{{ Money::format($this->totals['total']) }}</dd>
                            </div>
                        </dl>

                        <a
                            href="{{ route('storefront.cart') }}"
                            wire:navigate
                            class="block rounded-full bg-zinc-900 px-5 py-3 text-center text-sm font-semibold text-white dark:bg-white dark:text-zinc-900"
                        >
                            {{ __('storefront.cart.view_cart') }}
                        </a>
                    </footer>
                @endif
            </aside>
        </div>
    @endif
</div>
