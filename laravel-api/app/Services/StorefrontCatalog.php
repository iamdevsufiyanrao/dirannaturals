<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StorefrontCatalog
{
    public function product(int $id): ?array
    {
        $row = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.id', $id)
            ->select('p.*', 'c.name as category_name')
            ->first();

        if (! $row) {
            return null;
        }

        return [
            ...((array) $row),
            'category' => $row->category_name ?? '',
            'active' => (bool) $row->active,
            'search_visible' => (bool) $row->search_visible,
            'gallery' => DB::table('product_images')->where('product_id', $id)->orderBy('sort_order')->pluck('path')->all(),
            'variants' => DB::table('product_variants')->where('product_id', $id)->orderBy('sort_order')->get()
                ->map(fn ($variant) => [...((array) $variant), 'active' => (bool) $variant->active])->all(),
            'bundles' => DB::table('product_pack_options')->where('product_id', $id)->orderBy('sort_order')->get()
                ->map(fn ($option) => [
                    ...((array) $option),
                    'active' => (bool) $option->active,
                    'pack' => $option->quantity,
                    'label' => $option->name,
                ])->all(),
            'reviews' => DB::table('reviews')->where('product_id', $id)->where('status', 'approved')
                ->orderByDesc('id')->get(['id', 'customer_name', 'rating', 'review_text', 'verified', 'created_at'])
                ->map(fn ($review) => [...((array) $review), 'verified' => (bool) $review->verified])->all(),
        ];
    }

    public function products(bool $activeOnly = true, ?string $section = null): array
    {
        $query = DB::table('products')->orderBy('id');
        if ($activeOnly) {
            $query->where('active', true);
        }
        if ($section) {
            $query->where('section', $section);
        }

        return $query->pluck('id')
            ->map(fn ($id) => $this->product((int) $id))
            ->filter()
            ->values()
            ->all();
    }

    public function categories(bool $activeOnly = true): array
    {
        $query = DB::table('categories as c')
            ->leftJoin('categories as parent', 'parent.id', '=', 'c.parent_id')
            ->select('c.*', 'parent.name as parent_name')
            ->selectRaw('(SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count')
            ->orderBy('c.sort_order')
            ->orderBy('c.id');
        if ($activeOnly) {
            $query->where('c.active', true);
        }

        return $query->get()->map(fn ($category) => [
            ...((array) $category),
            'active' => (bool) $category->active,
            'nav_visible' => (bool) $category->nav_visible,
            'featured' => (bool) $category->featured,
        ])->all();
    }

    public function bundles(bool $activeOnly = true): array
    {
        $query = DB::table('catalog_bundles')->orderBy('sort_order')->orderByDesc('id');
        if ($activeOnly) {
            $query->where('active', true);
        }

        return $query->get()->map(function ($bundle) {
            $items = DB::table('catalog_bundle_items as i')
                ->join('products as p', 'p.id', '=', 'i.product_id')
                ->where('i.bundle_id', $bundle->id)
                ->select('i.*', 'p.name as product_name', 'p.image as product_image', 'p.price', 'p.sale_price')
                ->orderBy('i.id')
                ->get();

            return [
                ...((array) $bundle),
                'active' => (bool) $bundle->active,
                'items' => $items,
                'regular_total' => $items->sum(fn ($item) => (float) ($item->sale_price ?? $item->price) * $item->quantity),
            ];
        })->all();
    }

    public function storefront(): array
    {
        $settings = DB::table('settings')->pluck('value', 'key')->all();
        unset($settings['instagram_access_token']);

        return [
            'categories' => $this->categories(),
            'slides' => $this->orderedRows('hero_slides'),
            'announcements' => $this->orderedRows('announcements'),
            'products' => $this->products(),
            'bundles' => $this->bundles(),
            'articles' => $this->articles()->take(6)->values()->all(),
            'reels' => $this->orderedRows('instagram_reels')->filter(fn ($row) => $row->source === 'instagram')->values()->all(),
            'promos' => $this->promos(),
            'settings' => $settings,
        ];
    }

    public function articles(bool $activeOnly = true): Collection
    {
        $query = DB::table('articles')->orderByDesc('publish_date')->orderByDesc('id');
        if ($activeOnly) {
            $query->where('active', true)->where(function ($query) {
                $query->whereNull('publish_date')->orWhere('publish_date', '<=', now()->toDateString());
            });
        }

        return $query->get()->map(fn ($article) => [...((array) $article), 'active' => (bool) $article->active]);
    }

    public function promos(): array
    {
        return DB::table('promo_blocks as p')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->select('p.*', 'c.name as category_name', 'c.slug as category_slug')
            ->where('p.active', true)
            ->orderBy('p.sort_order')
            ->orderBy('p.id')
            ->get()
            ->map(fn ($row) => [...((array) $row), 'active' => (bool) $row->active])
            ->all();
    }

    private function orderedRows(string $table): Collection
    {
        return DB::table($table)->where('active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn ($row) => [...((array) $row), 'active' => (bool) $row->active]);
    }
}
