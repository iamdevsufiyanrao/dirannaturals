<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\CustomerPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StorefrontApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_catalog_and_category_endpoints_return_active_data(): void
    {
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Honey',
            'slug' => 'honey',
            'description' => 'Natural honey.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productId = $this->createProduct($categoryId);

        $this->getJson('/api/storefront')
            ->assertOk()
            ->assertJsonPath('products.0.id', $productId)
            ->assertJsonPath('categories.0.slug', 'honey');
        $this->getJson('/api/categories/honey')
            ->assertOk()
            ->assertJsonPath('category.id', $categoryId)
            ->assertJsonPath('products.0.id', $productId);
        $this->getJson('/api/products/sidr-honey')
            ->assertOk()
            ->assertJsonPath('product.slug', 'sidr-honey')
            ->assertJsonPath('product.variants.0.stock', 10)
            ->assertJsonPath('product.bundles.0.quantity', 2);
    }

    public function test_database_seeder_adds_core_category_and_product_data_idempotently(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('categories', 3);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_variants', 2);
        $this->assertDatabaseCount('product_pack_options', 3);

        $this->getJson('/api/categories/panjeeri')
            ->assertOk()
            ->assertJsonPath('products.0.slug', 'khalis-desi-panjeeri-mix');
        $this->getJson('/api/products/khalis-desi-panjeeri-mix')
            ->assertOk()
            ->assertJsonPath('product.variants.0.sku', 'khalis-desi-panjeeri-mix-500gms')
            ->assertJsonPath('product.bundles.2.quantity', 3);
    }

    public function test_article_endpoint_returns_article_and_related_articles(): void
    {
        $articleId = DB::table('articles')->insertGetId([
            'title' => 'Panjeeri Guide',
            'slug' => 'panjeeri-guide',
            'excerpt' => 'A practical guide.',
            'content' => '<p>Traditional Panjeeri information.</p>',
            'category' => 'Wellness',
            'publish_date' => now()->toDateString(),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('articles')->insert([
            'title' => 'Honey Guide',
            'slug' => 'honey-guide',
            'excerpt' => 'A honey guide.',
            'content' => '<p>Natural honey information.</p>',
            'category' => 'Wellness',
            'publish_date' => now()->toDateString(),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson('/api/articles/panjeeri-guide')
            ->assertOk()
            ->assertJsonPath('article.id', $articleId)
            ->assertJsonPath('related.0.slug', 'honey-guide');
    }

    public function test_order_uses_database_prices_and_updates_stock_and_inventory_history(): void
    {
        $productId = $this->createProduct();
        $this->setSetting('flat_shipping', '300');
        $this->setSetting('free_shipping_minimum', '10000');
        DB::table('coupons')->insert([
            'code' => 'SAVE10',
            'type' => 'percent',
            'value' => 10,
            'minimum_order' => 0,
            'usage_limit' => 5,
            'used_count' => 0,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->postJson('/api/coupons/validate', ['code' => 'save10', 'subtotal' => 3600])
            ->assertOk()
            ->assertJsonPath('code', 'SAVE10')
            ->assertJsonPath('discount', 360);

        $this->postJson('/api/orders', [
            'customer' => [
                'firstName' => 'Test',
                'lastName' => 'Customer',
                'email' => 'customer@example.test',
                'phone' => '03001234567',
                'address' => '1 Test Street',
                'city' => 'Lahore',
            ],
            'items' => [[
                'productId' => $productId,
                'variantId' => 1,
                'bundleId' => 1,
                'quantity' => 2,
            ]],
            'couponCode' => 'SAVE10',
        ])->assertCreated()
            ->assertJsonPath('subtotal', 3600)
            ->assertJsonPath('discount', 360)
            ->assertJsonPath('delivery', 300)
            ->assertJsonPath('total', 3540)
            ->assertJsonPath('message', 'Order received successfully.');

        $this->assertDatabaseHas('product_variants', ['id' => 1, 'stock' => 6]);
        $this->assertDatabaseHas('products', ['id' => $productId, 'stock' => 6]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $productId,
            'pack' => 2,
            'units' => 4,
            'quantity' => 2,
            'line_total' => 3600,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $productId,
            'quantity_change' => -4,
            'stock_after' => 6,
        ]);
        $this->assertDatabaseHas('coupons', ['code' => 'SAVE10', 'used_count' => 1]);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_order_does_not_create_an_order_when_stock_is_insufficient(): void
    {
        $productId = $this->createProduct(stock: 2);

        $this->postJson('/api/orders', [
            'customer' => [
                'firstName' => 'Test',
                'lastName' => 'Customer',
                'email' => 'customer@example.test',
                'phone' => '03001234567',
                'address' => '1 Test Street',
                'city' => 'Lahore',
            ],
            'items' => [[
                'productId' => $productId,
                'variantId' => 1,
                'bundleId' => 1,
                'quantity' => 2,
            ]],
        ])->assertUnprocessable()
            ->assertJsonPath('error', 'Only 2 unit(s) of Sidr Honey - 500g are available.');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('product_variants', ['id' => 1, 'stock' => 2]);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_reviews_wait_for_approval_before_appearing_on_product_pages(): void
    {
        $productId = $this->createProduct();

        $this->postJson('/api/reviews', [
            'productId' => $productId,
            'name' => 'Verified Customer',
            'rating' => 5,
            'review' => 'Fresh and delicious honey.',
        ])->assertCreated();

        $this->assertDatabaseHas('reviews', [
            'product_id' => $productId,
            'status' => 'pending',
            'verified' => false,
        ]);
        $this->getJson('/api/products/sidr-honey')->assertJsonPath('product.reviews', []);

        DB::table('reviews')->where('product_id', $productId)->update(['status' => 'approved']);
        $this->getJson('/api/products/sidr-honey')
            ->assertJsonPath('product.reviews.0.customer_name', 'Verified Customer')
            ->assertJsonPath('product.reviews.0.rating', 5);
    }

    public function test_customer_can_register_view_account_and_reset_password(): void
    {
        Notification::fake();

        $this->postJson('/api/account/register', [
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'email' => 'customer@example.test',
            'phone' => '03001234567',
            'password' => 'Customer-password-123',
        ])->assertCreated()->assertJsonPath('customer.email', 'customer@example.test');

        $this->getJson('/api/account/me')
            ->assertOk()
            ->assertJsonPath('customer.first_name', 'Test')
            ->assertJsonPath('orders', []);

        $this->postJson('/api/account/forgot', ['email' => 'customer@example.test'])
            ->assertOk()
            ->assertJsonPath('message', 'If that email exists, a reset link has been queued.');
        $customer = User::query()->where('email', 'customer@example.test')->firstOrFail();
        Notification::assertSentTo($customer, CustomerPasswordReset::class);
        $this->assertDatabaseHas('email_outbox', ['event' => 'password-reset', 'status' => 'sent', 'attempts' => 1]);
        $html = DB::table('email_outbox')->where('event', 'password-reset')->value('html');
        preg_match('/href="([^"]+)"/', $html, $matches);
        $query = [];
        parse_str((string) parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $query);

        $this->postJson('/api/account/reset', [
            'email' => $query['email'],
            'token' => $query['token'],
            'password' => 'New-customer-password-123',
        ])->assertOk()->assertJsonPath('message', 'Password updated. You can now sign in.');

        $this->postJson('/api/account/logout')->assertOk();
        $this->postJson('/api/account/login', [
            'email' => 'customer@example.test',
            'password' => 'New-customer-password-123',
        ])->assertOk();
        $this->postJson('/api/account/logout')->assertOk();
        $this->getJson('/api/account/me')->assertUnauthorized();

        $this->assertTrue(Hash::check(
            'New-customer-password-123',
            User::query()->where('email', 'customer@example.test')->value('password'),
        ));
    }

    private function createProduct(int $categoryId = 0, int $stock = 10): int
    {
        if ($categoryId === 0) {
            $categoryId = DB::table('categories')->insertGetId([
                'name' => 'Honey',
                'slug' => 'honey',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $productId = DB::table('products')->insertGetId([
            'slug' => 'sidr-honey',
            'name' => 'Sidr Honey',
            'category_id' => $categoryId,
            'price' => 2000,
            'sale_price' => 1500,
            'stock' => $stock,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_variants')->insert([
            'id' => 1,
            'product_id' => $productId,
            'name' => '500g',
            'sku' => 'sidr-500',
            'price' => 2000,
            'stock' => $stock,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_pack_options')->insert([
            'id' => 1,
            'product_id' => $productId,
            'name' => 'Two pack',
            'quantity' => 2,
            'price' => 1800,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $productId;
    }

    private function setSetting(string $key, string $value): void
    {
        DB::table('settings')->insert([
            'key' => $key,
            'value' => $value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
