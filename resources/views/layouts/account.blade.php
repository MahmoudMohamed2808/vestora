<x-layouts.storefront :title="$title ?? null">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-8 lg:flex-row">
            <aside class="w-full shrink-0 lg:w-64">
                <div class="mb-6">
                    <h1 class="text-2xl font-semibold tracking-tight">{{ __('storefront.account.title') }}</h1>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('storefront.account.greeting', ['name' => auth()->user()?->name]) }}
                    </p>
                </div>

                <nav aria-label="{{ __('storefront.account.title') }}" class="flex gap-1 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible lg:pb-0">
                    @php
                        $links = [
                            ['route' => 'account.overview', 'label' => __('storefront.account.overview'), 'icon' => 'home'],
                            ['route' => 'account.orders', 'label' => __('storefront.account.orders'), 'icon' => 'shopping-bag'],
                            ['route' => 'account.addresses', 'label' => __('storefront.account.addresses'), 'icon' => 'map-pin'],
                            ['route' => 'account.profile', 'label' => __('storefront.account.profile'), 'icon' => 'user'],
                            ['route' => 'account.security', 'label' => __('storefront.account.security'), 'icon' => 'shield-check'],
                        ];
                    @endphp

                    @foreach ($links as $link)
                        @php
                            $active = request()->routeIs($link['route']) || request()->routeIs($link['route'].'.*');
                        @endphp
                        <a
                            href="{{ route($link['route']) }}"
                            wire:navigate
                            @class([
                                'inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition',
                                'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => $active,
                                'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => ! $active,
                            ])
                        >
                            <flux:icon :name="$link['icon']" class="size-4" />
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="mt-6 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white">
                            <flux:icon name="arrow-right-start-on-rectangle" class="size-4 rtl:rotate-180" />
                            {{ __('storefront.account.logout') }}
                        </button>
                    </form>
                </div>
            </aside>

            <section class="min-w-0 flex-1">
                {{ $slot }}
            </section>
        </div>
    </div>
</x-layouts.storefront>
