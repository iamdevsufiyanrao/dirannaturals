<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('image')->default('');
            $table->string('seo_title')->default('');
            $table->string('seo_description', 255)->default('');
            $table->boolean('nav_visible')->default(true);
            $table->boolean('featured')->default(false);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('price', 12, 2);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->string('image')->default('');
            $table->unsignedInteger('stock')->default(0);
            $table->string('section', 32)->default('best');
            $table->string('seo_title')->default('');
            $table->string('seo_description', 255)->default('');
            $table->string('og_image')->default('');
            $table->string('canonical_url', 2048)->default('');
            $table->boolean('search_visible')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'section']);
            $table->index(['category_id', 'active']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text')->default('');
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'sort_order']);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->unique();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'active', 'sort_order']);
        });

        Schema::create('product_pack_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('price', 12, 2);
            $table->string('badge')->default('');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'active', 'sort_order']);
        });

        Schema::create('catalog_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->default('');
            $table->decimal('price', 12, 2);
            $table->string('badge')->default('');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        Schema::create('catalog_bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained('catalog_bundles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unique(['bundle_id', 'product_id']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type', 16)->default('percent');
            $table->decimal('value', 12, 2)->default(0);
            $table->decimal('minimum_order', 12, 2)->default(0);
            $table->unsignedInteger('usage_limit')->default(0);
            $table->unsignedInteger('used_count')->default(0);
            $table->date('expires_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'expires_at']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('tracking_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone', 32);
            $table->string('email')->default('');
            $table->text('address');
            $table->string('city');
            $table->string('postal_code')->default('');
            $table->string('payment_method', 32)->default('cod');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('delivery', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->string('coupon_code')->default('');
            $table->decimal('total', 12, 2);
            $table->string('status', 32)->default('new')->index();
            $table->text('admin_note')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['created_at', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('pack_option_id')->nullable()->constrained('product_pack_options')->nullOnDelete();
            $table->foreignId('catalog_bundle_id')->nullable()->constrained('catalog_bundles')->nullOnDelete();
            $table->string('product_name');
            $table->string('variant_name')->default('');
            $table->string('bundle_name')->default('');
            $table->unsignedInteger('pack')->default(1);
            $table->unsignedInteger('units')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 2);
            $table->index(['order_id', 'product_id']);
        });

        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 32);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('quantity_change');
            $table->unsignedInteger('stock_after');
            $table->string('reason', 48);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['variant_id', 'created_at']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('review_text');
            $table->string('status', 16)->default('pending')->index();
            $table->boolean('verified')->default(false);
            $table->timestamps();
            $table->index(['product_id', 'status']);
        });

        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('subtitle')->nullable();
            $table->string('button_label')->default('SHOP NOW');
            $table->string('button_url')->default('#products');
            $table->string('image');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->text('text');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->string('image')->default('');
            $table->string('category')->default('Wellness');
            $table->text('tags')->nullable();
            $table->string('author')->default('Diran Naturals');
            $table->date('publish_date')->nullable();
            $table->string('seo_title')->default('');
            $table->string('seo_description', 255)->default('');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'publish_date']);
        });

        Schema::create('instagram_reels', function (Blueprint $table) {
            $table->id();
            $table->string('reel_url', 512)->unique();
            $table->text('caption')->nullable();
            $table->string('thumbnail')->default('');
            $table->string('media_id')->default('');
            $table->string('media_type')->default('');
            $table->string('source', 24)->default('manual');
            $table->timestamp('published_at')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        Schema::create('promo_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('image');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->unique();
            $table->string('path', 512)->unique();
            $table->string('alt_text')->default('');
            $table->unsignedInteger('width')->default(0);
            $table->unsignedInteger('height')->default(0);
            $table->string('purpose', 32)->default('general');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('email_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient');
            $table->string('subject');
            $table->longText('html');
            $table->string('event', 48);
            $table->string('status', 24)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_outbox');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('promo_blocks');
        Schema::dropIfExists('instagram_reels');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('hero_slides');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('catalog_bundle_items');
        Schema::dropIfExists('catalog_bundles');
        Schema::dropIfExists('product_pack_options');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
