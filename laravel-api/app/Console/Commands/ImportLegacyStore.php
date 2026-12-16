<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportLegacyStore extends Command
{
    protected $signature = 'diran:import-legacy {--source= : Path to the existing SQLite database}';

    protected $description = 'Import the existing Diran SQLite catalog, orders and settings into Laravel';

    private array $customerIds = [];

    public function handle(): int
    {
        $source = $this->option('source') ?: dirname(base_path()).DIRECTORY_SEPARATOR.'data'.DIRECTORY_SEPARATOR.'diran.sqlite';
        if (! is_file($source)) {
            $this->error('Legacy SQLite database not found: '.$source);

            return self::FAILURE;
        }

        config(['database.connections.legacy' => [
            'driver' => 'sqlite',
            'database' => $source,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);
        DB::purge('legacy');
        $legacy = DB::connection('legacy');
        $legacy->statement('PRAGMA query_only = ON');
        $legacyAdmin = $legacy->table('admins')->first();
        $adminPassword = (string) config('diran.admin_password', '');

        if ($legacyAdmin && strlen($adminPassword) < 12) {
            $this->error('Set ADMIN_PASSWORD to a unique password of at least 12 characters in laravel-api/.env before importing.');

            return self::FAILURE;
        }

        $counts = [];
        DB::transaction(function () use ($legacy, $legacyAdmin, $adminPassword, &$counts): void {
            $this->importUsers($legacy, $legacyAdmin, $adminPassword);
            $this->importCategories($legacy, $counts);
            $this->importProducts($legacy, $counts);
            $this->importBundles($legacy, $counts);
            $this->importCommerce($legacy, $counts);
            $this->importContent($legacy, $counts);
            $this->importSettings($legacy, $counts);
        });

        foreach ($counts as $table => $count) {
            $this->line(sprintf('%-28s %d', $table, $count));
        }
        $this->info('Legacy data import completed. The source SQLite database was read-only.');

        return self::SUCCESS;
    }

    private function importUsers($legacy, ?object $legacyAdmin, string $adminPassword): void
    {
        if ($legacyAdmin) {
            $email = Str::lower((string) (config('diran.admin_email') ?: $legacyAdmin->email));
            $existing = DB::table('users')->where('email', $email)->first();
            if ($existing && $existing->role !== 'admin') {
                throw new RuntimeException('The configured admin email is already assigned to a customer account.');
            }
            $values = [
                'name' => 'Diran Admin',
                'first_name' => 'Diran',
                'last_name' => 'Admin',
                'email' => $email,
                'role' => 'admin',
                'active' => true,
                'must_reset_password' => false,
                'password' => Hash::make($adminPassword),
                'updated_at' => now(),
            ];
            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update($values);
            } else {
                DB::table('users')->insert($values + ['created_at' => $legacyAdmin->created_at ?: now()]);
            }
        }

        foreach ($this->rows($legacy, 'customers') as $customer) {
            $email = Str::lower((string) $customer['email']);
            $existing = DB::table('users')->where('email', $email)->first();
            if ($existing && $existing->role !== 'customer') {
                throw new RuntimeException('A legacy customer email conflicts with an existing admin account.');
            }
            $values = [
                'name' => trim($customer['first_name'].' '.$customer['last_name']),
                'first_name' => $customer['first_name'],
                'last_name' => $customer['last_name'],
                'email' => $email,
                'phone' => $customer['phone'],
                'address' => $customer['address'],
                'city' => $customer['city'],
                'postal_code' => $customer['postal_code'],
                'role' => 'customer',
                'active' => (bool) $customer['active'],
                'must_reset_password' => true,
                'updated_at' => $customer['updated_at'] ?: now(),
            ];
            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update($values);
                $this->customerIds[(int) $customer['id']] = (int) $existing->id;
            } else {
                $newId = DB::table('users')->insertGetId($values + [
                    'password' => Hash::make(Str::random(64)),
                    'created_at' => $customer['created_at'] ?: now(),
                ]);
                $this->customerIds[(int) $customer['id']] = $newId;
            }
        }
    }

    private function importCategories($legacy, array &$counts): void
    {
        foreach ($this->rows($legacy, 'categories') as $row) {
            $values = $this->timestamps($row) + [
                'name' => $row['name'],
                'slug' => $row['slug'],
                'parent_id' => null,
                'description' => $row['description'],
                'image' => $row['image'],
                'seo_title' => $row['seo_title'],
                'seo_description' => $row['seo_description'],
                'nav_visible' => (bool) $row['nav_visible'],
                'featured' => (bool) $row['featured'],
                'active' => (bool) $row['active'],
                'sort_order' => (int) $row['sort_order'],
            ];
            $this->upsert('categories', (int) $row['id'], $values);
        }
        foreach ($this->rows($legacy, 'categories') as $row) {
            if ($row['parent_id'] !== null) {
                DB::table('categories')->where('id', $row['id'])->update(['parent_id' => $row['parent_id']]);
            }
        }
        $counts['categories'] = count($this->rows($legacy, 'categories'));
    }

    private function importProducts($legacy, array &$counts): void
    {
        foreach ($this->rows($legacy, 'products') as $row) {
            $this->upsert('products', (int) $row['id'], $this->timestamps($row) + [
                'slug' => $row['slug'],
                'name' => $row['name'],
                'short_description' => $row['short_description'],
                'description' => $row['description'],
                'category_id' => $row['category_id'],
                'price' => $row['price'],
                'sale_price' => $row['sale_price'],
                'image' => $row['image'],
                'stock' => $row['stock'],
                'section' => $row['section'],
                'seo_title' => $row['seo_title'],
                'seo_description' => $row['seo_description'],
                'og_image' => $row['og_image'],
                'canonical_url' => $row['canonical_url'],
                'search_visible' => (bool) $row['search_visible'],
                'active' => (bool) $row['active'],
            ]);

            DB::table('product_images')->where('product_id', $row['id'])->delete();
            $gallery = json_decode((string) $row['gallery_json'], true);
            foreach (is_array($gallery) ? array_values(array_unique(array_filter($gallery))) : [] as $sort => $path) {
                DB::table('product_images')->insert([
                    'product_id' => $row['id'],
                    'path' => $path,
                    'alt_text' => '',
                    'is_primary' => $path === $row['image'],
                    'sort_order' => $sort,
                    'created_at' => $row['created_at'] ?: now(),
                    'updated_at' => $row['updated_at'] ?: now(),
                ]);
            }
        }
        foreach ($this->rows($legacy, 'product_variants') as $row) {
            $this->upsert('product_variants', (int) $row['id'], $this->timestamps($row) + [
                'product_id' => $row['product_id'],
                'name' => $row['name'],
                'sku' => $row['sku'] ?: 'legacy-'.$row['id'],
                'price' => $row['price'],
                'stock' => $row['stock'],
                'active' => (bool) $row['active'],
                'sort_order' => (int) $row['sort_order'],
            ]);
        }
        foreach ($this->rows($legacy, 'product_bundles') as $row) {
            $this->upsert('product_pack_options', (int) $row['id'], $this->timestamps($row) + [
                'product_id' => $row['product_id'],
                'name' => $row['name'],
                'quantity' => $row['quantity'],
                'price' => $row['price'],
                'badge' => $row['badge'],
                'active' => (bool) $row['active'],
                'sort_order' => (int) $row['sort_order'],
            ]);
        }
        $counts['products'] = count($this->rows($legacy, 'products'));
        $counts['product_variants'] = count($this->rows($legacy, 'product_variants'));
        $counts['product_pack_options'] = count($this->rows($legacy, 'product_bundles'));
    }

    private function importBundles($legacy, array &$counts): void
    {
        foreach ($this->rows($legacy, 'catalog_bundles') as $row) {
            $this->upsert('catalog_bundles', (int) $row['id'], $this->timestamps($row) + [
                'name' => $row['name'],
                'slug' => $row['slug'],
                'description' => $row['description'],
                'image' => $row['image'],
                'price' => $row['price'],
                'badge' => $row['badge'],
                'active' => (bool) $row['active'],
                'sort_order' => (int) $row['sort_order'],
            ]);
        }
        foreach ($this->rows($legacy, 'catalog_bundle_items') as $row) {
            DB::table('catalog_bundle_items')->updateOrInsert(
                ['id' => (int) $row['id']],
                ['bundle_id' => $row['bundle_id'], 'product_id' => $row['product_id'], 'quantity' => $row['quantity']],
            );
        }
        $counts['catalog_bundles'] = count($this->rows($legacy, 'catalog_bundles'));
        $counts['catalog_bundle_items'] = count($this->rows($legacy, 'catalog_bundle_items'));
    }

    private function importCommerce($legacy, array &$counts): void
    {
        foreach ($this->rows($legacy, 'coupons') as $row) {
            $this->upsert('coupons', (int) $row['id'], $this->timestamps($row) + [
                'code' => $row['code'],
                'type' => $row['type'],
                'value' => $row['value'],
                'minimum_order' => $row['minimum_order'],
                'usage_limit' => $row['usage_limit'],
                'used_count' => $row['used_count'],
                'expires_at' => $row['expires_at'] ?: null,
                'active' => (bool) $row['active'],
            ]);
        }
        foreach ($this->rows($legacy, 'orders') as $row) {
            $this->upsert('orders', (int) $row['id'], $this->timestamps($row) + [
                'order_number' => $row['order_number'],
                'tracking_number' => $row['tracking_number'] ?: 'LEGACY-'.str_pad((string) $row['id'], 8, '0', STR_PAD_LEFT),
                'user_id' => $this->customerIds[(int) ($row['customer_id'] ?? 0)] ?? null,
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'phone' => $row['phone'],
                'email' => $row['email'],
                'address' => $row['address'],
                'city' => $row['city'],
                'postal_code' => $row['postal_code'],
                'payment_method' => $row['payment_method'],
                'subtotal' => $row['subtotal'],
                'delivery' => $row['delivery'],
                'discount' => $row['discount'],
                'coupon_code' => $row['coupon_code'],
                'total' => $row['total'],
                'status' => $row['status'],
                'admin_note' => $row['admin_note'],
            ]);
        }
        foreach ($this->rows($legacy, 'order_items') as $row) {
            $this->upsert('order_items', (int) $row['id'], [
                'order_id' => $row['order_id'],
                'product_id' => $row['product_id'],
                'variant_id' => $row['variant_id'],
                'pack_option_id' => $row['bundle_id'],
                'catalog_bundle_id' => $row['catalog_bundle_id'],
                'product_name' => $row['product_name'],
                'variant_name' => $row['variant_name'] ?: $row['size'],
                'bundle_name' => $row['bundle_name'],
                'pack' => $row['pack'],
                'units' => $row['units'],
                'unit_price' => $row['unit_price'],
                'quantity' => $row['quantity'],
                'line_total' => $row['line_total'],
            ]);
        }
        foreach ($this->rows($legacy, 'order_status_history') as $row) {
            $this->upsert('order_status_history', (int) $row['id'], $this->timestamps($row) + [
                'order_id' => $row['order_id'],
                'status' => $row['status'],
                'note' => $row['note'],
            ]);
        }
        foreach ($this->rows($legacy, 'reviews') as $row) {
            $this->upsert('reviews', (int) $row['id'], $this->timestamps($row) + [
                'product_id' => $row['product_id'],
                'customer_name' => $row['customer_name'],
                'rating' => $row['rating'],
                'review_text' => $row['review_text'],
                'status' => $row['status'],
                'verified' => (bool) $row['verified'],
            ]);
        }
        foreach ($this->rows($legacy, 'email_outbox') as $row) {
            $this->upsert('email_outbox', (int) $row['id'], [
                'order_id' => $row['order_id'],
                'recipient' => $row['recipient'],
                'subject' => $row['subject'],
                'html' => $row['html'],
                'event' => $row['event'],
                'status' => $row['status'],
                'attempts' => $row['attempts'],
                'last_error' => $row['last_error'],
                'sent_at' => $row['sent_at'] ?: null,
                'created_at' => $row['created_at'] ?: now(),
                'updated_at' => $row['created_at'] ?: now(),
            ]);
        }
        foreach (['coupons', 'orders', 'order_items', 'order_status_history', 'reviews', 'email_outbox'] as $table) {
            $counts[$table] = count($this->rows($legacy, $table));
        }
    }

    private function importContent($legacy, array &$counts): void
    {
        $maps = [
            'hero_slides' => ['title', 'subtitle', 'button_label', 'button_url', 'image', 'active', 'sort_order'],
            'announcements' => ['text', 'active', 'sort_order'],
            'articles' => ['title', 'slug', 'excerpt', 'content', 'image', 'category', 'tags', 'author', 'publish_date', 'seo_title', 'seo_description', 'active'],
            'instagram_reels' => ['reel_url', 'caption', 'thumbnail', 'media_id', 'media_type', 'source', 'published_at', 'active', 'sort_order'],
            'promo_blocks' => ['category_id', 'title', 'image', 'active', 'sort_order'],
            'media_files' => ['filename', 'path', 'alt_text', 'width', 'height', 'purpose'],
        ];
        foreach ($maps as $table => $columns) {
            foreach ($this->rows($legacy, $table) as $row) {
                if ($table === 'hero_slides' && $row['image'] === 'assets/hero-products.jpg') {
                    $row['image'] = (int) $row['sort_order'] === 0
                        ? 'assets/pdp-main.png'
                        : 'assets/best-2.jpg';
                }
                $values = [];
                foreach ($columns as $column) {
                    $value = $row[$column] ?? null;
                    if (in_array($column, ['active', 'nav_visible', 'featured', 'verified', 'search_visible'], true)) {
                        $value = (bool) $value;
                    }
                    if ($column === 'publish_date' && $value === '') {
                        $value = null;
                    }
                    if ($column === 'published_at' && $value === '') {
                        $value = null;
                    }
                    $values[$column] = $value;
                }
                $this->upsert($table, (int) $row['id'], $this->timestamps($row) + $values);
            }
            $counts[$table] = count($this->rows($legacy, $table));
        }
    }

    private function importSettings($legacy, array &$counts): void
    {
        foreach ($this->rows($legacy, 'settings') as $row) {
            DB::table('settings')->updateOrInsert(
                ['key' => $row['key']],
                ['value' => $row['value'], 'created_at' => now(), 'updated_at' => now()],
            );
        }
        $counts['settings'] = count($this->rows($legacy, 'settings'));
    }

    private function rows($connection, string $table): array
    {
        if (! $connection->getSchemaBuilder()->hasTable($table)) {
            return [];
        }

        return $connection->table($table)->get()->map(fn ($row) => (array) $row)->all();
    }

    private function timestamps(array $row): array
    {
        return [
            'created_at' => $row['created_at'] ?? now(),
            'updated_at' => $row['updated_at'] ?? $row['created_at'] ?? now(),
        ];
    }

    private function upsert(string $table, int $id, array $values): void
    {
        DB::table($table)->updateOrInsert(['id' => $id], $values);
    }
}
