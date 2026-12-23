<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Exports the store catalogue, customers, articles and URL redirects as
 * Shopify-importable CSV files. Read-only: nothing in the database changes.
 */
class ExportShopify extends Command
{
    protected $signature = 'diran:export-shopify
        {--base-url=https://dirannaturals.com : Public site URL, used to build image URLs Shopify can download}
        {--out= : Output directory (default storage/app/shopify-export)}
        {--include-inactive : Also export hidden products as draft}';

    protected $description = 'Export products, collections, customers, blog articles and redirects as Shopify CSV files';

    private string $base;

    public function handle(): int
    {
        $this->base = rtrim((string) $this->option('base-url'), '/');
        $out = $this->option('out') ?: storage_path('app/shopify-export');
        if (! is_dir($out)) {
            mkdir($out, 0775, true);
        }

        $report = [];
        $report['products.csv'] = $this->products($out.'/products.csv');
        $report['collections.csv'] = $this->collections($out.'/collections.csv');
        $report['customers.csv'] = $this->customers($out.'/customers.csv');
        $report['articles.csv'] = $this->articles($out.'/articles.csv');
        $report['redirects.csv'] = $this->redirects($out.'/redirects.csv');

        foreach ($report as $file => $rows) {
            $this->line(sprintf('%-18s %d rows', $file, $rows));
        }
        $this->info('Export written to '.$out);

        return self::SUCCESS;
    }

    private function products(string $file): int
    {
        $q = DB::table('products as p')->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->select('p.*', 'c.name as category_name', 'c.slug as category_slug')->orderBy('p.id');
        if (! $this->option('include-inactive')) {
            $q->where('p.active', true);
        }

        $header = ['Handle', 'Title', 'Body (HTML)', 'Vendor', 'Type', 'Tags', 'Published',
            'Option1 Name', 'Option1 Value', 'Option2 Name', 'Option2 Value',
            'Variant SKU', 'Variant Grams', 'Variant Inventory Tracker', 'Variant Inventory Qty',
            'Variant Inventory Policy', 'Variant Fulfillment Service', 'Variant Price',
            'Variant Compare At Price', 'Variant Requires Shipping', 'Variant Taxable',
            'Image Src', 'Image Position', 'Image Alt Text', 'SEO Title', 'SEO Description', 'Status'];
        $fh = $this->open($file, $header);
        $count = 0;

        foreach ($q->get() as $p) {
            $variants = DB::table('product_variants')->where('product_id', $p->id)->where('active', true)->orderBy('sort_order')->get();
            $packs = DB::table('product_pack_options')->where('product_id', $p->id)->where('active', true)->orderBy('sort_order')->get();
            if ($variants->isEmpty()) {
                $this->warn("Skipped {$p->slug}: no active variants");

                continue;
            }

            $images = DB::table('product_images')->where('product_id', $p->id)->orderByDesc('is_primary')->orderBy('sort_order')->get()
                ->map(fn ($i) => [$this->url($i->path), $i->alt_text ?: $p->name])->all();
            if (! $images && $p->image) {
                $images[] = [$this->url($p->image), $p->name];
            }

            $useSize = $variants->count() > 1;
            $usePack = $packs->count() > 1;
            $o1 = $useSize ? 'Size' : ($usePack ? 'Pack' : 'Title');
            $o2 = $useSize && $usePack ? 'Pack' : '';

            // Build every size x pack combination (mirrors CheckoutController pricing).
            $rows = [];
            foreach ($variants as $v) {
                foreach ($usePack ? $packs : [null] as $pk) {
                    $qty = $pk ? max(1, (int) $pk->quantity) : 1;
                    $price = $pk && $qty > 1 ? (float) $pk->price : (float) ($p->sale_price ?? $v->price);
                    $compare = $pk && $qty > 1 ? null : ($p->sale_price !== null ? (float) $v->price : null);
                    // Keep size price differences when both options exist.
                    if ($useSize && $usePack && $qty > 1) {
                        $price += ((float) $v->price - (float) $p->price) * $qty;
                    }
                    $name1 = $useSize ? $v->name : ($usePack ? $pk->name : 'Default Title');
                    $rows[] = [
                        $name1, ($useSize && $usePack) ? $pk->name : '',
                        $v->sku.($pk && $usePack ? '-'.$qty.'pk' : ''),
                        (int) floor($v->stock / $qty), number_format($price, 2, '.', ''),
                        $compare !== null ? number_format($compare, 2, '.', '') : '',
                    ];
                }
            }

            $tags = array_filter([$p->category_slug, $p->section === 'best' ? 'best-seller' : $p->section]);
            $n = max(count($rows), count($images));
            for ($i = 0; $i < $n; $i++) {
                $first = $i === 0;
                $r = $rows[$i] ?? null;
                $img = $images[$i] ?? null;
                fputcsv($fh, [
                    $p->slug,
                    $first ? $p->name : '',
                    $first ? ($p->description ?: $p->short_description) : '',
                    $first ? 'Diran Naturals' : '',
                    $first ? ($p->category_name ?? '') : '',
                    $first ? implode(', ', $tags) : '',
                    $first ? 'TRUE' : '',
                    $first ? $o1 : '', $r ? $r[0] : '',
                    $first ? $o2 : '', $r ? $r[1] : '',
                    $r ? $r[2] : '', '', $r ? 'shopify' : '', $r ? $r[3] : '',
                    $r ? 'deny' : '', $r ? 'manual' : '', $r ? $r[4] : '',
                    $r ? $r[5] : '', $r ? 'TRUE' : '', $r ? 'FALSE' : '',
                    $img ? $img[0] : '', $img ? $i + 1 : '', $img ? $img[1] : '',
                    $first ? ($p->seo_title ?: $p->name) : '',
                    $first ? ($p->seo_description ?: strip_tags((string) $p->short_description)) : '',
                    $first ? ($p->active ? 'active' : 'draft') : '',
                ]);
            }
            $count++;
        }
        fclose($fh);

        return $count;
    }

    private function collections(string $file): int
    {
        // Import with the free "Matrixify" app, or create manual/automated
        // collections by hand: products are already tagged with the category slug.
        $fh = $this->open($file, ['Handle', 'Title', 'Body HTML', 'Image Src', 'SEO Title', 'SEO Description',
            'Published', 'Rule: Product Column', 'Rule: Condition Type', 'Rule: Condition', 'Parent Handle']);
        $rows = DB::table('categories')->where('active', true)->orderBy('sort_order')->get();
        foreach ($rows as $c) {
            $parent = $c->parent_id ? DB::table('categories')->where('id', $c->parent_id)->value('slug') : '';
            fputcsv($fh, [$c->slug, $c->name, $c->description, $c->image ? $this->url($c->image) : '',
                $c->seo_title, $c->seo_description, 'TRUE', 'Tag', 'Equal To', $c->slug, $parent]);
        }
        fclose($fh);

        return $rows->count();
    }

    private function customers(string $file): int
    {
        $fh = $this->open($file, ['First Name', 'Last Name', 'Email', 'Phone', 'Accepts Email Marketing',
            'Default Address Address1', 'Default Address City', 'Default Address Zip', 'Default Address Country Code', 'Tags']);
        $rows = DB::table('users')->where('role', '!=', 'admin')->where('active', true)->get();
        foreach ($rows as $u) {
            fputcsv($fh, [$u->first_name, $u->last_name, $u->email, $this->phone((string) $u->phone), 'no',
                $u->address, $u->city, $u->postal_code, 'PK', 'migrated']);
        }
        fclose($fh);

        return $rows->count();
    }

    private function articles(string $file): int
    {
        // Matrixify "Blog Posts" layout. Without Matrixify, paste each body into Online Store > Blog posts.
        $fh = $this->open($file, ['Handle', 'Title', 'Author', 'Body HTML', 'Summary HTML', 'Tags', 'Published',
            'Published At', 'Image Src', 'SEO Title', 'SEO Description', 'Blog: Handle']);
        $rows = DB::table('articles')->where('active', true)->orderBy('publish_date')->get();
        foreach ($rows as $a) {
            $tags = implode(', ', array_filter(array_map('trim', explode(',', (string) $a->tags))));
            fputcsv($fh, [$a->slug, $a->title, $a->author, $a->content, $a->excerpt, $tags, 'TRUE',
                $a->publish_date ? $a->publish_date.'T00:00:00+05:00' : '', $a->image ? $this->url($a->image) : '',
                $a->seo_title ?: $a->title, $a->seo_description, 'news']);
        }
        fclose($fh);

        return $rows->count();
    }

    private function redirects(string $file): int
    {
        // Upload in Shopify admin: Content > Menus > URL Redirects > Import.
        $fh = $this->open($file, ['Redirect from', 'Redirect to']);
        $n = 0;
        $put = function (string $from, string $to) use ($fh, &$n): void {
            fputcsv($fh, [$from, $to]);
            $n++;
        };
        // /products/{slug} keeps the same path on Shopify, so it needs no redirect.
        foreach (DB::table('categories')->where('active', true)->pluck('slug') as $s) {
            $put("/category/$s", "/collections/$s");
        }
        foreach (DB::table('articles')->where('active', true)->pluck('slug') as $s) {
            $put("/article/$s", "/blogs/news/$s");
        }
        $put('/articles', '/blogs/news');
        fclose($fh);

        return $n;
    }

    private function open(string $file, array $header)
    {
        $fh = fopen($file, 'w');
        fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel and Shopify read it correctly
        fputcsv($fh, $header);

        return $fh;
    }

    private function url(string $path): string
    {
        return preg_match('#^https?://#i', $path) ? $path : $this->base.'/'.ltrim($path, '/');
    }

    private function phone(string $raw): string
    {
        $d = preg_replace('/\D+/', '', $raw);
        if ($d === '') {
            return '';
        }
        if (str_starts_with($d, '92')) {
            return '+'.$d;
        }
        if (str_starts_with($d, '0')) {
            return '+92'.substr($d, 1);
        }

        return '+'.$d;
    }
}
