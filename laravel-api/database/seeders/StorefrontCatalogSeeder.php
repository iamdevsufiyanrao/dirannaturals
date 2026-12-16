<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StorefrontCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $categories = [
            [
                'name' => 'Panjeeri',
                'slug' => 'panjeeri',
                'description' => 'Traditional Panjeeri made with natural ingredients.',
                'image' => '',
                'seo_title' => 'Panjeeri | Diran Naturals',
                'seo_description' => 'Shop traditional Panjeeri from Diran Naturals.',
                'nav_visible' => true,
                'featured' => true,
                'active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Honey',
                'slug' => 'honey',
                'description' => 'Natural honey from Diran Naturals.',
                'image' => '',
                'seo_title' => 'Honey | Diran Naturals',
                'seo_description' => 'Shop natural honey from Diran Naturals.',
                'nav_visible' => true,
                'featured' => true,
                'active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Bundles',
                'slug' => 'bundles',
                'description' => 'Curated natural product bundles from Diran Naturals.',
                'image' => '',
                'seo_title' => 'Bundles | Diran Naturals',
                'seo_description' => 'Shop Diran Naturals product bundles.',
                'nav_visible' => true,
                'featured' => false,
                'active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('categories')->insertOrIgnore($categories);

        $categoryId = DB::table('categories')->where('slug', 'panjeeri')->value('id');
        if (! $categoryId) {
            throw new RuntimeException('The Panjeeri category could not be seeded.');
        }

        if (DB::table('products')->where('slug', 'khalis-desi-panjeeri-mix')->exists()) {
            return;
        }

        $productId = DB::table('products')->insertGetId([
            'slug' => 'khalis-desi-panjeeri-mix',
            'name' => 'Khalis Desi Panjeeri Mix',
            'short_description' => 'Handcrafted with pure desi ghee and premium nuts.',
            'description' => 'Traditional Panjeeri prepared with pure desi ghee, premium nuts, and natural ingredients.',
            'category_id' => $categoryId,
            'price' => 1200,
            'image' => 'assets/pdp-main.png',
            'stock' => 100,
            'section' => 'best',
            'seo_title' => 'Khalis Desi Panjeeri Mix | Diran Naturals',
            'seo_description' => 'Traditional Khalis Desi Panjeeri Mix by Diran Naturals.',
            'og_image' => 'assets/pdp-main.png',
            'canonical_url' => '',
            'search_visible' => true,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            ['500gms', 'khalis-desi-panjeeri-mix-500gms'],
            ['1Kg', 'khalis-desi-panjeeri-mix-1kg'],
        ] as $index => [$name, $sku]) {
            DB::table('product_variants')->insert([
                'product_id' => $productId,
                'name' => $name,
                'sku' => $sku,
                'price' => 1200,
                'stock' => 100,
                'active' => true,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ([
            ['1 PACK', 1, 1200, '', 1],
            ['2 PACKS', 2, 2200, 'MOST POPULAR', 2],
            ['3 PACKS', 3, 3200, 'BEST VALUE', 3],
        ] as [$name, $quantity, $price, $badge, $sortOrder]) {
            DB::table('product_pack_options')->insert([
                'product_id' => $productId,
                'name' => $name,
                'quantity' => $quantity,
                'price' => $price,
                'badge' => $badge,
                'active' => true,
                'sort_order' => $sortOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ([
            'assets/pdp-main.png',
            'assets/pdp-thumb-1.png',
            'assets/pdp-thumb-2.png',
            'assets/pdp-thumb-3.png',
        ] as $sortOrder => $path) {
            DB::table('product_images')->insert([
                'product_id' => $productId,
                'path' => $path,
                'alt_text' => 'Khalis Desi Panjeeri Mix',
                'is_primary' => $sortOrder === 0,
                'sort_order' => $sortOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
