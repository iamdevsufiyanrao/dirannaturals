<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Store Admin',
            'first_name' => 'Store',
            'last_name' => 'Admin',
            'email' => 'admin@example.test',
            'role' => 'admin',
            'active' => true,
            'password' => Hash::make('Valid-password-123'),
        ]);
    }

    public function test_admin_sign_in_creates_a_session_and_dashboard_uses_store_schema(): void
    {
        $this->admin();

        $this->postJson('/api/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'Valid-password-123',
        ])->assertOk()->assertJsonPath('admin.email', 'admin@example.test');

        $this->getJson('/api/admin/me')->assertOk();
        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['admin', 'stats', 'orders', 'products', 'categories', 'settings'])
            ->assertJsonPath('stats.products', 0);

        $this->postJson('/api/admin/logout')->assertOk();
        $this->getJson('/api/admin/me')->assertUnauthorized();
    }

    public function test_admin_can_create_a_product_with_inventory_and_pack_options(): void
    {
        $admin = $this->admin();
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Honey',
            'slug' => 'honey',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->postJson('/api/admin/products', [
            'name' => 'Sidr Honey',
            'slug' => 'sidr-honey',
            'category_id' => $categoryId,
            'price' => 1800,
            'sale_price' => 1600,
            'image' => 'assets/best-1.jpg',
            'gallery' => ['assets/best-1.jpg'],
            'active' => true,
            'variants' => [['name' => '500g', 'sku' => 'sidr-500', 'price' => 1800, 'stock' => 12]],
            'bundles' => [['name' => '1 Bottle', 'quantity' => 1, 'price' => 1600]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('product.slug', 'sidr-honey')
            ->assertJsonPath('product.stock', 12)
            ->assertJsonPath('product.variants.0.sku', 'sidr-500')
            ->assertJsonPath('product.bundles.0.quantity', 1);
        $this->assertDatabaseHas('products', ['slug' => 'sidr-honey']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'sidr-500', 'stock' => 12]);
    }

    public function test_admin_api_rejects_an_untrusted_browser_origin(): void
    {
        $this->withHeader('Origin', 'https://untrusted.example')
            ->postJson('/api/admin/login', [
                'email' => 'admin@example.test',
                'password' => 'Valid-password-123',
            ])
            ->assertForbidden()
            ->assertJsonPath('error', 'Invalid request origin.');
    }

    public function test_admin_preflight_allows_the_existing_storefront_origin_with_credentials(): void
    {
        $this->call('OPTIONS', '/api/admin/login', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_legacy_import_preserves_catalog_and_order_counts(): void
    {
        config([
            'diran.admin_email' => 'admin@diran.pk',
            'diran.admin_password' => 'Import-test-password-123',
        ]);
        $source = dirname(base_path()).DIRECTORY_SEPARATOR.'data'.DIRECTORY_SEPARATOR.'diran.sqlite';

        $this->artisan('diran:import-legacy', ['--source' => $source])->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['email' => 'admin@diran.pk', 'role' => 'admin']);
        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('products', 9);
        $this->assertDatabaseCount('product_variants', 10);
        $this->assertDatabaseCount('product_pack_options', 11);
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('settings', 24);

        $this->postJson('/api/admin/login', [
            'email' => 'admin@diran.pk',
            'password' => 'Import-test-password-123',
        ])->assertOk();
        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.products', 9)
            ->assertJsonPath('orders.0.order_number', DB::table('orders')->orderByDesc('id')->value('order_number'))
            ->assertJsonPath('products.0.category', 'Panjeeri');
    }
}
