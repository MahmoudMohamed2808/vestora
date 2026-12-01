<?php

namespace App\Services\Storefront;

use App\Models\Banner;
use App\Models\ContentPage;
use Illuminate\Support\Collection;

class ContentService
{
    /**
     * Published page by slug; throws ModelNotFoundException when missing or unpublished.
     */
    public function page(string $slug): ContentPage
    {
        return ContentPage::query()->published()->where('slug', $slug)->firstOrFail();
    }

    /**
     * Active banners for a placement, inside their schedule, ordered by sort_order.
     *
     * @return Collection<int, Banner>
     */
    public function banners(string $placement): Collection
    {
        return Banner::query()
            ->active()
            ->where('placement', $placement)
            ->orderBy('sort_order')
            ->get();
    }
}
