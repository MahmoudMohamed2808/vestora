@php
    $branches = \App\Models\Branch::query()->active()->orderBy('name')->limit(4)->get();
    $policyPages = [
        'about' => __('storefront.footer.about_us'),
        'contact' => __('storefront.footer.contact'),
        'shipping-returns' => __('storefront.footer.shipping_returns'),
        'size-guide' => __('storefront.footer.size_guide'),
        'faq' => __('storefront.footer.faq'),
        'terms' => __('storefront.footer.terms'),
        'privacy' => __('storefront.footer.privacy'),
    ];
@endphp

<footer class="mt-16 border-t border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900">
    <div class="mx-auto w-full max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center gap-2 text-lg font-semibold tracking-tight">
                    <span class="flex size-9 items-center justify-center rounded-md bg-zinc-900 text-white dark:bg-white dark:text-zinc-900">
                        <x-app-logo-icon class="size-5 fill-current" />
                    </span>
                    {{ __('storefront.brand.name') }}
                </a>
                <p class="mt-4 max-w-xs text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('storefront.brand.tagline') }}
                </p>

                <div class="mt-6">
                    <livewire:storefront.newsletter />
                </div>
            </div>

            <div>
                <h2 class="text-sm font-semibold">{{ __('storefront.footer.shop') }}</h2>
                <ul class="mt-4 space-y-2 text-sm text-zinc-600 dark:text-zinc-400">
                    <li><a href="{{ route('storefront.shop') }}" wire:navigate class="hover:text-zinc-900 dark:hover:text-white">{{ __('storefront.listing.all_products') }}</a></li>
                    <li><a href="{{ route('storefront.stores') }}" wire:navigate class="hover:text-zinc-900 dark:hover:text-white">{{ __('storefront.stores.title') }}</a></li>
                    <li><a href="{{ route('storefront.track-order') }}" wire:navigate class="hover:text-zinc-900 dark:hover:text-white">{{ __('storefront.nav.track_order') }}</a></li>
                    <li><a href="{{ route('account.orders') }}" wire:navigate class="hover:text-zinc-900 dark:hover:text-white">{{ __('storefront.account.orders') }}</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold">{{ __('storefront.footer.help') }}</h2>
                <ul class="mt-4 space-y-2 text-sm text-zinc-600 dark:text-zinc-400">
                    @foreach ($policyPages as $slug => $label)
                        <li>
                            <a href="{{ route('storefront.page', $slug) }}" wire:navigate class="hover:text-zinc-900 dark:hover:text-white">
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold">{{ __('storefront.footer.branches') }}</h2>
                <ul class="mt-4 space-y-3 text-sm text-zinc-600 dark:text-zinc-400">
                    @forelse ($branches as $branch)
                        <li>
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $branch->name }}</p>
                            <p>{{ $branch->city }}</p>
                            @if ($branch->phone)
                                <a href="tel:{{ $branch->phone }}" class="text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
                                    {{ $branch->phone }}
                                </a>
                            @endif
                        </li>
                    @empty
                        <li>{{ __('storefront.stores.empty') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-4 border-t border-zinc-200 pt-6 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ now()->year }} {{ __('storefront.brand.name') }}. {{ __('storefront.footer.rights') }}</p>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full border border-zinc-300 px-3 py-1 dark:border-zinc-700">
                    <flux:icon name="banknotes" class="size-4" />
                    {{ __('storefront.checkout.cod') }}
                </span>
                <span class="inline-flex items-center gap-1 rounded-full border border-zinc-300 px-3 py-1 dark:border-zinc-700">
                    <flux:icon name="truck" class="size-4" />
                    {{ __('storefront.announcements.returns', ['days' => config('erp.return_window_days', 14)]) }}
                </span>
            </div>
        </div>
    </div>
</footer>
