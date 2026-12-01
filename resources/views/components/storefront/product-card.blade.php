@props([
    'product',
    'availability' => [],
    'eager' => false,
])

@php
    use App\Support\Money;

    $variants = $product->variants->filter(fn ($variant) => $variant->is_active);
    $availableTotal = $variants->sum(fn ($variant) => (int) ($availability[$variant->getKey()] ?? 0));

    $prices = $variants
        ->map(fn ($variant) => (float) ($variant->price ?? $product->default_price))
        ->filter();

    $minPrice = $prices->isNotEmpty() ? $prices->min() : (float) $product->default_price;
    $maxPrice = $prices->isNotEmpty() ? $prices->max() : $minPrice;

    $compareAt = $product->compare_at_price !== null ? (float) $product->compare_at_price : null;

    if ($compareAt === null) {
        $variantCompare = $variants->pluck('compare_at_price')->filter()->map(fn ($value) => (float) $value);
        $compareAt = $variantCompare->isNotEmpty() ? $variantCompare->max() : null;
    }

    $onSale = $compareAt !== null && $compareAt > $minPrice;
    $isNew = $product->created_at !== null && $product->created_at->gt(now()->subDays(30));
    $soldOut = $availableTotal <= 0;
    $fewLeft = ! $soldOut && $availableTotal <= (int) config('storefront.low_stock_threshold', 3);

    $cover = $product->getFirstMediaUrl('cover', 'card') ?: $product->getFirstMediaUrl('cover');
    $coverSrcset = $product->hasMedia('cover') ? $product->getSrcset('card') : '';

    $colors = $variants
        ->groupBy('color_id')
        ->map(function ($group) use ($product) {
            $first = $group->first();

            return [
                'id' => $first->color_id,
                'name' => $first->color?->name,
                'hex' => $first->color?->hex,
                'image' => $first->getFirstMediaUrl('images', 'thumb') ?: $product->getFirstMediaUrl('cover', 'card'),
            ];
        })
        ->values();

    $sizes = $variants
        ->sortBy(fn ($variant) => $variant->size?->sort_order ?? 0)
        ->map(fn ($variant) => [
            'id' => $variant->size_id,
            'name' => $variant->size?->name,
            'available' => (int) ($availability[$variant->getKey()] ?? 0),
        ])
        ->unique('id')
        ->values();

    $url = route('storefront.product', $product->slug);
@endphp

<article class="group relative flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white transition hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900">
    <div
        class="relative aspect-[3/4] overflow-hidden bg-zinc-100 dark:bg-zinc-800"
        x-data="{ image: @js($cover) }"
    >
        <a href="{{ $url }}" wire:navigate class="absolute inset-0 z-10" aria-label="{{ $product->name }}"></a>

        @if ($cover)
            <img
                :src="image || @js($cover)"
                src="{{ $cover }}"
                @if ($coverSrcset) srcset="{{ $coverSrcset }}" @endif
                sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw"
                alt="{{ $product->name }}"
                class="size-full object-cover transition duration-500 group-hover:scale-[1.03]"
                @if (! $eager) loading="lazy" @endif
                decoding="async"
            >
        @else
            <div class="flex size-full items-center justify-center text-zinc-400">
                <flux:icon name="photo" class="size-10" />
            </div>
        @endif

        <div class="absolute inset-x-0 top-0 z-20 flex items-start justify-between gap-2 p-3">
            <div class="flex flex-col gap-1">
                @if ($soldOut)
                    <span class="rounded-full bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-white dark:bg-white dark:text-zinc-900">
                        {{ __('storefront.product.sold_out') }}
                    </span>
                @elseif ($onSale)
                    <span class="rounded-full bg-red-600 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-white">
                        {{ __('storefront.product.sale') }}
                    </span>
                @elseif ($isNew)
                    <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-white">
                        {{ __('storefront.product.new') }}
                    </span>
                @endif

                @if ($fewLeft)
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                        {{ __('storefront.product.few_left', ['count' => $availableTotal]) }}
                    </span>
                @endif
            </div>
        </div>

        @if ($colors->count() > 1)
            <div class="absolute inset-x-0 bottom-0 z-20 flex flex-wrap items-center gap-1.5 p-3 opacity-0 transition group-hover:opacity-100">
                @foreach ($colors as $color)
                    <button
                        type="button"
                        class="size-5 rounded-full border border-white/80 shadow ring-1 ring-black/10"
                        style="background-color: {{ $color['hex'] ?: '#d4d4d4' }}"
                        title="{{ $color['name'] }}"
                        @if ($color['image']) @mouseenter="image = @js($color['image'])" @focus="image = @js($color['image'])" @endif
                    ></button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1 p-4">
        @if ($product->brand)
            <p class="text-[11px] font-medium uppercase tracking-wide text-zinc-400">{{ $product->brand->name }}</p>
        @endif

        <h3 class="line-clamp-2 text-sm font-medium leading-snug">
            <a href="{{ $url }}" wire:navigate class="hover:underline">{{ $product->name }}</a>
        </h3>

        <div class="mt-1 flex items-baseline gap-2">
            <span class="text-sm font-semibold">{{ Money::format($minPrice) }}</span>

            @if ($maxPrice > $minPrice)
                <span class="text-xs text-zinc-500">– {{ Money::format($maxPrice) }}</span>
            @endif

            @if ($onSale)
                <span class="text-xs text-zinc-400 line-through">{{ Money::format($compareAt) }}</span>
            @endif
        </div>

        @if ($sizes->isNotEmpty())
            <div class="mt-2 hidden flex-wrap gap-1 group-hover:flex">
                @foreach ($sizes as $size)
                    <span @class([
                        'rounded border px-1.5 py-0.5 text-[10px]',
                        'border-zinc-300 text-zinc-600 dark:border-zinc-700 dark:text-zinc-300' => $size['available'] > 0,
                        'border-zinc-200 text-zinc-300 line-through dark:border-zinc-800 dark:text-zinc-600' => $size['available'] <= 0,
                    ])>
                        {{ $size['name'] }}
                    </span>
                @endforeach
            </div>
        @endif
    </div>
</article>
