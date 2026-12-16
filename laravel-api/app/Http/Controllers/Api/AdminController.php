<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AdminController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => Str::lower($credentials['email']),
            'password' => $credentials['password'],
            'role' => 'admin',
            'active' => true,
        ])) {
            return response()->json(['error' => 'Email or password is incorrect.'], 401);
        }

        $user = Auth::user();

        if ($user->must_reset_password) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['error' => 'Reset this account password before signing in.'], 403);
        }

        $request->session()->regenerate();

        return response()->json(['admin' => ['email' => $user->email]]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['admin' => ['email' => $request->user()->email]]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $orders = $this->orders();
        $settings = DB::table('settings')->pluck('value', 'key')->all();
        $instagramToken = $settings['instagram_access_token'] ?? '';
        unset($settings['instagram_access_token']);

        $customers = DB::table('users as u')
            ->where('u.role', 'customer')
            ->select([
                'u.id', 'u.first_name', 'u.last_name', 'u.email', 'u.phone',
                'u.city', 'u.active', 'u.created_at',
            ])
            ->selectRaw('(SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id OR o.email = u.email) AS orders')
            ->selectRaw('(SELECT COALESCE(SUM(o.total), 0) FROM orders o WHERE o.user_id = u.id OR o.email = u.email) AS spent')
            ->selectRaw('(SELECT MAX(o.created_at) FROM orders o WHERE o.user_id = u.id OR o.email = u.email) AS last_order')
            ->orderByDesc('u.id')
            ->get()
            ->map(fn ($row) => [
                ...((array) $row),
                'name' => trim($row->first_name.' '.$row->last_name),
                'active' => (bool) $row->active,
            ]);

        $reviews = DB::table('reviews as r')
            ->leftJoin('products as p', 'p.id', '=', 'r.product_id')
            ->select('r.*', 'p.name as product_name')
            ->orderByDesc('r.id')
            ->get()
            ->map(fn ($row) => [...((array) $row), 'verified' => (bool) $row->verified]);

        return response()->json([
            'admin' => ['email' => $request->user()->email],
            'stats' => [
                'products' => DB::table('products')->where('active', true)->count(),
                'categories' => DB::table('categories')->where('active', true)->count(),
                'newOrders' => DB::table('orders')->where('status', 'new')->count(),
                'revenue' => DB::table('orders')->where('status', '!=', 'cancelled')->sum('total'),
                'lowStock' => DB::table('product_variants')->where('active', true)->where('stock', '<=', 5)->count(),
            ],
            'orders' => $orders,
            'products' => $this->products(),
            'bundles' => $this->catalogBundles(),
            'categories' => $this->categories(),
            'slides' => $this->orderedRows('hero_slides'),
            'announcements' => $this->orderedRows('announcements'),
            'articles' => DB::table('articles')->orderByDesc('publish_date')->orderByDesc('id')->get(),
            'reels' => $this->orderedRows('instagram_reels', 'id', 'desc'),
            'promos' => $this->promos(),
            'media' => DB::table('media_files')->orderByDesc('id')->get(),
            'coupons' => DB::table('coupons')->orderByDesc('id')->get(),
            'reviews' => $reviews,
            'customers' => $customers,
            'emailOutbox' => DB::table('email_outbox')
                ->select('id', 'order_id', 'recipient', 'subject', 'event', 'status', 'attempts', 'last_error', 'created_at', 'sent_at')
                ->orderByDesc('id')->limit(100)->get(),
            'settings' => $settings,
            'imageRules' => $this->imageRules(),
            'instagram' => [
                'configured' => (bool) ($instagramToken || config('diran.instagram_access_token')),
                'userId' => $settings['instagram_user_id'] ?? config('diran.instagram_user_id', ''),
                'lastSync' => $settings['instagram_last_sync'] ?? '',
            ],
        ]);
    }

    public function store(Request $request, string $entity): JsonResponse
    {
        return $this->saveEntity($request, $entity);
    }

    public function update(Request $request, string $entity, int $id): JsonResponse
    {
        if (! $this->entityExists($entity, $id)) {
            return response()->json(['error' => 'Item not found.'], 404);
        }

        return $this->saveEntity($request, $entity, $id);
    }

    public function hide(string $entity, int $id): JsonResponse
    {
        $table = $this->entityTable($entity);

        if (! $table || ! DB::table($table)->where('id', $id)->exists()) {
            return response()->json(['error' => 'Item not found.'], 404);
        }

        DB::table($table)->where('id', $id)->update([
            'active' => false,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function updateOrder(Request $request, int $id): JsonResponse
    {
        $order = DB::table('orders')->where('id', $id)->first();
        $validated = $request->validate([
            'status' => ['required', 'in:new,confirmed,processing,shipped,delivered,cancelled'],
            'tracking_number' => ['nullable', 'string', 'max:255'],
            'admin_note' => ['nullable', 'string', 'max:10000'],
        ]);

        if (! $order) {
            return response()->json(['error' => 'Order not found.'], 404);
        }

        DB::transaction(function () use ($order, $validated, $id): void {
            $tracking = trim($validated['tracking_number'] ?? '') ?: $order->tracking_number;
            $note = trim($validated['admin_note'] ?? '');
            DB::table('orders')->where('id', $id)->update([
                'status' => $validated['status'],
                'tracking_number' => $tracking,
                'admin_note' => $note,
                'updated_at' => now(),
            ]);

            if ($validated['status'] !== $order->status) {
                DB::table('order_status_history')->insert([
                    'order_id' => $id,
                    'status' => $validated['status'],
                    'note' => $note,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                if ($order->email) {
                    DB::table('email_outbox')->insert([
                        'order_id' => $id,
                        'recipient' => $order->email,
                        'subject' => 'Your Diran Naturals order status was updated',
                        'html' => '<p>Your order status is now '.e($validated['status']).'.</p>',
                        'event' => 'order-status',
                        'status' => 'pending',
                        'attempts' => 0,
                        'last_error' => '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return response()->json(['order' => collect($this->orders())->firstWhere('id', $id)]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        foreach ($request->all() as $key => $value) {
            if (! preg_match('/^[a-z0-9_]+$/', $key)) {
                continue;
            }
            if (! is_string($value) && ! is_bool($value) && ! is_numeric($value)) {
                return response()->json(['error' => 'Settings values must be text or booleans.'], 422);
            }
            $value = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
            if (strlen($value) > 10000) {
                return response()->json(['error' => 'A setting value is too long.'], 422);
            }
            if ($key === 'instagram_access_token' && trim((string) $value) === '') {
                continue;
            }

            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'updated_at' => now(), 'created_at' => now()],
            );
        }

        return response()->json(['ok' => true]);
    }

    public function updateReview(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:pending,approved,rejected']]);
        if (! DB::table('reviews')->where('id', $id)->exists()) {
            return response()->json(['error' => 'Review not found.'], 404);
        }
        DB::table('reviews')->where('id', $id)->update([
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'data' => ['required', 'string'],
            'purpose' => ['nullable', 'in:hero,article,promo,product,category,general'],
        ]);
        if (! preg_match('/^data:image\/(png|jpeg|webp|gif);base64,([A-Za-z0-9+\/=]+)$/', $validated['data'], $match)) {
            return response()->json(['error' => 'Choose a PNG, JPG, WEBP or GIF image.'], 422);
        }

        $bytes = base64_decode($match[2], true);
        if ($bytes === false || strlen($bytes) > 5_000_000) {
            return response()->json(['error' => 'Image must be 5MB or smaller.'], 422);
        }
        $image = @getimagesizefromstring($bytes);
        $mime = $image['mime'] ?? '';
        $expectedMime = ['png' => 'image/png', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif'][$match[1]];
        if (! $image || $mime !== $expectedMime) {
            return response()->json(['error' => 'The uploaded file is not a valid image.'], 422);
        }
        $purpose = $validated['purpose'] ?? 'general';
        $dimensionError = $this->validateImageDimensions((int) $image[0], (int) $image[1], $purpose);
        if ($dimensionError) {
            return response()->json(['error' => $dimensionError], 422);
        }

        $extension = ['jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'gif' => 'gif'][$match[1]];
        $base = Str::slug(pathinfo($validated['name'], PATHINFO_FILENAME)) ?: 'image';
        $filename = now()->format('YmdHis').'-'.Str::random(8).'-'.$base.'.'.$extension;
        $directory = dirname(base_path()).DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'uploads';
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create the shared uploads directory.');
        }
        if (file_put_contents($directory.DIRECTORY_SEPARATOR.$filename, $bytes, LOCK_EX) === false) {
            throw new RuntimeException('Unable to save the uploaded image.');
        }

        $path = 'assets/uploads/'.$filename;
        $id = DB::table('media_files')->insertGetId([
            'filename' => $filename,
            'path' => $path,
            'alt_text' => '',
            'width' => $image[0],
            'height' => $image[1],
            'purpose' => $purpose,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['media' => DB::table('media_files')->where('id', $id)->first()], 201);
    }

    public function syncInstagram(): JsonResponse
    {
        $settings = DB::table('settings')->pluck('value', 'key')->all();
        $userId = trim((string) ($settings['instagram_user_id'] ?? config('diran.instagram_user_id')));
        $token = trim((string) ($settings['instagram_access_token'] ?? config('diran.instagram_access_token')));

        if ($userId === '' || $token === '') {
            return response()->json(['error' => 'Set the Instagram User ID in Settings and configure the access token on the server.'], 422);
        }

        $version = trim((string) config('diran.instagram_graph_api_version', 'v23.0'));
        $next = 'https://graph.instagram.com/'.rawurlencode($version).'/'.rawurlencode($userId)
            .'/media?fields='.rawurlencode('id,caption,media_type,media_product_type,media_url,permalink,thumbnail_url,timestamp')
            .'&limit=100&access_token='.rawurlencode($token);
        $media = [];
        $page = 0;

        while ($next !== '' && $page < 10) {
            $url = parse_url($next);
            if (! in_array($url['host'] ?? '', ['graph.instagram.com', 'graph.facebook.com'], true)) {
                return response()->json(['error' => 'Instagram returned an invalid paging URL.'], 422);
            }

            $response = Http::acceptJson()->timeout(20)->get($next);
            if (! $response->successful()) {
                return response()->json(['error' => $response->json('error.message') ?: 'Instagram API request failed.'], 422);
            }

            $payload = $response->json();
            $media = [...$media, ...($payload['data'] ?? [])];
            $next = (string) data_get($payload, 'paging.next', '');
            $page++;
        }

        $reels = array_values(array_filter($media, fn ($item) => ($item['media_product_type'] ?? '') === 'REELS'
            || str_contains((string) ($item['permalink'] ?? ''), '/reel/')
        ));
        $syncedAt = now();

        DB::transaction(function () use ($reels, $syncedAt): void {
            DB::table('instagram_reels')->where('source', 'instagram')->update([
                'active' => false,
                'updated_at' => $syncedAt,
            ]);

            foreach ($reels as $index => $item) {
                $url = trim((string) ($item['permalink'] ?? ''));
                if ($url === '') {
                    continue;
                }
                DB::table('instagram_reels')->updateOrInsert(
                    ['reel_url' => $url],
                    [
                        'caption' => (string) ($item['caption'] ?? ''),
                        'thumbnail' => (string) ($item['thumbnail_url'] ?? $item['media_url'] ?? ''),
                        'media_id' => (string) ($item['id'] ?? ''),
                        'media_type' => (string) ($item['media_type'] ?? ''),
                        'source' => 'instagram',
                        'published_at' => $item['timestamp'] ?? null,
                        'active' => true,
                        'sort_order' => $index,
                        'updated_at' => $syncedAt,
                        'created_at' => $syncedAt,
                    ],
                );
            }

            DB::table('settings')->updateOrInsert(
                ['key' => 'instagram_last_sync'],
                ['value' => $syncedAt->toISOString(), 'created_at' => $syncedAt, 'updated_at' => $syncedAt],
            );
        });

        return response()->json([
            'synced' => count($reels),
            'totalMedia' => count($media),
            'lastSync' => $syncedAt->toISOString(),
        ]);
    }

    private function saveEntity(Request $request, string $entity, ?int $id = null): JsonResponse
    {
        try {
            $data = match ($entity) {
                'products' => $this->saveProduct($request, $id),
                'categories' => $this->saveCategory($request, $id),
                'bundles' => $this->saveCatalogBundle($request, $id),
                'slides' => $this->saveSlide($request, $id),
                'announcements' => $this->saveAnnouncement($request, $id),
                'articles' => $this->saveArticle($request, $id),
                'promos' => $this->savePromo($request, $id),
                'reels' => $this->saveReel($request, $id),
                'customers' => $this->saveCustomer($request, $id),
                'reviews' => $this->saveReview($request),
                default => null,
            };
        } catch (ValidationException $exception) {
            return response()->json(['error' => $exception->validator->errors()->first()], 422);
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE') || str_contains($exception->getMessage(), 'Duplicate entry')) {
                return response()->json(['error' => 'This value is already in use.'], 409);
            }

            throw $exception;
        }

        if ($data === null) {
            return response()->json(['error' => 'Unknown admin resource.'], 404);
        }

        return response()->json([$this->singular($entity) => $data], $id ? 200 : 201);
    }

    private function saveProduct(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'image' => ['required', 'string', 'max:2048'],
            'gallery' => ['array'],
            'gallery.*' => ['string', 'max:2048'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.name' => ['required', 'string', 'max:255'],
            'variants.*.sku' => ['nullable', 'string', 'max:255'],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
            'variants.*.stock' => ['required', 'integer', 'min:0'],
            'bundles' => ['required', 'array', 'min:1'],
            'bundles.*.name' => ['required', 'string', 'max:255'],
            'bundles.*.quantity' => ['required', 'integer', 'min:1'],
            'bundles.*.price' => ['required', 'numeric', 'min:0'],
        ]);
        if (isset($data['sale_price']) && $data['sale_price'] !== '' && (float) $data['sale_price'] >= (float) $data['price']) {
            throw ValidationException::withMessages(['sale_price' => 'Sale price must be lower than base price.']);
        }

        return DB::transaction(function () use ($data, $request, $id): array {
            $now = now();
            $fields = [
                'name' => trim($data['name']),
                'slug' => $data['slug'],
                'category_id' => (int) $data['category_id'],
                'short_description' => trim((string) $request->input('short_description', '')),
                'description' => $this->sanitizeRichHtml((string) $request->input('description', '')),
                'price' => $data['price'],
                'sale_price' => $data['sale_price'] ?? null,
                'image' => trim($data['image']),
                'section' => in_array($request->input('section'), ['best', 'bundle'], true) ? $request->input('section') : 'best',
                'seo_title' => trim((string) $request->input('seo_title', '')),
                'seo_description' => trim((string) $request->input('seo_description', '')),
                'og_image' => trim((string) $request->input('og_image', '')),
                'canonical_url' => trim((string) $request->input('canonical_url', '')),
                'search_visible' => $request->boolean('search_visible', true),
                'active' => $request->boolean('active', true),
                'updated_at' => $now,
            ];
            if ($id) {
                DB::table('products')->where('id', $id)->update($fields);
                $productId = $id;
            } else {
                $fields['created_at'] = $now;
                $productId = DB::table('products')->insertGetId($fields);
            }

            DB::table('product_variants')->where('product_id', $productId)->delete();
            DB::table('product_pack_options')->where('product_id', $productId)->delete();
            DB::table('product_images')->where('product_id', $productId)->delete();
            foreach ($data['variants'] as $index => $variant) {
                DB::table('product_variants')->insert([
                    'product_id' => $productId,
                    'name' => trim($variant['name']),
                    'sku' => trim($variant['sku'] ?? '') ?: $data['slug'].'-'.($index + 1),
                    'price' => $variant['price'],
                    'stock' => $variant['stock'],
                    'active' => $variant['active'] ?? true,
                    'sort_order' => $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            foreach ($data['bundles'] as $index => $bundle) {
                DB::table('product_pack_options')->insert([
                    'product_id' => $productId,
                    'name' => trim($bundle['name']),
                    'quantity' => $bundle['quantity'],
                    'price' => $bundle['price'],
                    'badge' => trim($bundle['badge'] ?? ''),
                    'active' => $bundle['active'] ?? true,
                    'sort_order' => $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            foreach (array_values(array_unique($data['gallery'] ?? [])) as $index => $image) {
                DB::table('product_images')->insert([
                    'product_id' => $productId,
                    'path' => $image,
                    'is_primary' => $image === $fields['image'],
                    'sort_order' => $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('products')->where('id', $productId)->update([
                'stock' => array_sum(array_column($data['variants'], 'stock')),
            ]);

            return $this->product($productId);
        });
    }

    private function saveCategory(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        if ($id && (int) ($data['parent_id'] ?? 0) === $id) {
            throw ValidationException::withMessages(['parent_id' => 'A category cannot be its own parent.']);
        }

        $now = now();
        $values = [
            'name' => trim($data['name']),
            'slug' => $data['slug'],
            'parent_id' => $data['parent_id'] ?? null,
            'description' => trim((string) $request->input('description', '')),
            'image' => trim((string) $request->input('image', '')),
            'seo_title' => trim((string) $request->input('seo_title', '')),
            'seo_description' => trim((string) $request->input('seo_description', '')),
            'nav_visible' => $request->boolean('nav_visible', true),
            'featured' => $request->boolean('featured'),
            'active' => $request->boolean('active', true),
            'sort_order' => $data['sort_order'] ?? 0,
            'updated_at' => $now,
        ];
        if ($id) {
            DB::table('categories')->where('id', $id)->update($values);
            $categoryId = $id;
        } else {
            $values['created_at'] = $now;
            $categoryId = DB::table('categories')->insertGetId($values);
        }

        return $this->categories()->firstWhere('id', $categoryId);
    }

    private function saveCatalogBundle(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
        $productIds = array_column($data['items'], 'product_id');
        if (count($productIds) !== count(array_unique($productIds))) {
            throw ValidationException::withMessages(['items' => 'Each product can only be selected once per bundle.']);
        }
        $regularTotal = 0;
        foreach ($data['items'] as $item) {
            $product = DB::table('products')->where('id', $item['product_id'])->first();
            $regularTotal += (float) ($product->sale_price ?: $product->price) * $item['quantity'];
        }
        if ((float) $data['price'] > $regularTotal) {
            throw ValidationException::withMessages(['price' => 'Bundle price cannot exceed the products total.']);
        }

        return DB::transaction(function () use ($request, $data, $id): array {
            $now = now();
            $values = [
                'name' => trim($data['name']),
                'slug' => $data['slug'],
                'description' => trim((string) $request->input('description', '')),
                'image' => trim((string) $request->input('image', '')),
                'price' => $data['price'],
                'badge' => trim((string) $request->input('badge', '')),
                'active' => $request->boolean('active', true),
                'sort_order' => max(0, (int) $request->input('sort_order', 0)),
                'updated_at' => $now,
            ];
            if ($id) {
                DB::table('catalog_bundles')->where('id', $id)->update($values);
                $bundleId = $id;
            } else {
                $values['created_at'] = $now;
                $bundleId = DB::table('catalog_bundles')->insertGetId($values);
            }
            DB::table('catalog_bundle_items')->where('bundle_id', $bundleId)->delete();
            foreach ($data['items'] as $item) {
                DB::table('catalog_bundle_items')->insert([
                    'bundle_id' => $bundleId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                ]);
            }

            return $this->catalogBundles()->firstWhere('id', $bundleId);
        });
    }

    private function saveSlide(Request $request, ?int $id): array
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'image' => ['required', 'string', 'max:2048']]);

        return $this->saveSimpleRow('hero_slides', $id, [
            'title' => trim($data['title']),
            'subtitle' => trim((string) $request->input('subtitle', '')),
            'button_label' => trim((string) $request->input('button_label', 'SHOP NOW')),
            'button_url' => trim((string) $request->input('button_url', '#products')),
            'image' => $data['image'],
            'active' => $request->boolean('active', true),
            'sort_order' => max(0, (int) $request->input('sort_order', 0)),
        ]);
    }

    private function saveAnnouncement(Request $request, ?int $id): array
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:1000']]);

        return $this->saveSimpleRow('announcements', $id, [
            'text' => trim($data['text']),
            'active' => $request->boolean('active', true),
            'sort_order' => max(0, (int) $request->input('sort_order', 0)),
        ]);
    }

    private function saveArticle(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:255'],
            'image' => ['required', 'string', 'max:2048'],
            'publish_date' => ['nullable', 'date'],
        ]);

        return $this->saveSimpleRow('articles', $id, [
            'title' => trim($data['title']),
            'slug' => $data['slug'],
            'excerpt' => trim((string) $request->input('excerpt', '')),
            'content' => $this->sanitizeRichHtml((string) $request->input('content', '')),
            'image' => $data['image'],
            'category' => trim((string) $request->input('category', 'Wellness')),
            'tags' => trim((string) $request->input('tags', '')),
            'author' => trim((string) $request->input('author', 'Diran Naturals')),
            'publish_date' => $data['publish_date'] ?? null,
            'seo_title' => trim((string) $request->input('seo_title', '')),
            'seo_description' => trim((string) $request->input('seo_description', '')),
            'active' => $request->boolean('active', true),
        ]);
    }

    private function savePromo(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'image' => ['required', 'string', 'max:2048'],
        ]);
        if ($request->boolean('active', true)
            && DB::table('promo_blocks')->where('active', true)->when($id, fn ($query) => $query->where('id', '!=', $id))->count() >= 3) {
            throw ValidationException::withMessages(['active' => 'Only three active category promotions are allowed.']);
        }

        return $this->saveSimpleRow('promo_blocks', $id, [
            'category_id' => $data['category_id'],
            'title' => trim($data['title']),
            'image' => $data['image'],
            'active' => $request->boolean('active', true),
            'sort_order' => max(0, (int) $request->input('sort_order', 0)),
        ], fn ($row) => [...$row, 'category_name' => DB::table('categories')->where('id', $row['category_id'])->value('name')]);
    }

    private function saveReel(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'reel_url' => ['required', 'url', 'regex:/^https:\/\/(www\.)?instagram\.com\/(reel|p)\//i', 'max:2048'],
        ]);

        return $this->saveSimpleRow('instagram_reels', $id, [
            'reel_url' => trim($data['reel_url']),
            'caption' => trim((string) $request->input('caption', '')),
            'thumbnail' => trim((string) $request->input('thumbnail', '')),
            'active' => $request->boolean('active', true),
            'sort_order' => max(0, (int) $request->input('sort_order', 0)),
        ]);
    }

    private function saveCustomer(Request $request, ?int $id): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^(?:\+92|0)3\d{9}$/'],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
        $values = [
            'name' => trim($data['first_name'].' '.($data['last_name'] ?? '')),
            'first_name' => trim($data['first_name']),
            'last_name' => trim($data['last_name'] ?? ''),
            'email' => Str::lower($data['email']),
            'phone' => $data['phone'],
            'address' => trim((string) $request->input('address', '')),
            'city' => trim((string) $request->input('city', '')),
            'postal_code' => trim((string) $request->input('postal_code', '')),
            'role' => 'customer',
            'active' => $request->boolean('active', true),
            'updated_at' => now(),
        ];
        if (! empty($data['password'])) {
            $values['password'] = Hash::make($data['password']);
            $values['must_reset_password'] = false;
        }
        if ($id) {
            DB::table('users')->where('id', $id)->where('role', 'customer')->update($values);
            $customer = (array) DB::table('users')->where('id', $id)->first();
            unset($customer['password'], $customer['remember_token']);

            return $customer;
        }
        $values['created_at'] = now();
        $customerId = DB::table('users')->insertGetId($values + ['password' => Hash::make($data['password'])]);
        $customer = (array) DB::table('users')->where('id', $customerId)->first();
        unset($customer['password'], $customer['remember_token']);

        return $customer;
    }

    private function saveReview(Request $request): array
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_text' => ['required', 'string', 'min:10', 'max:10000'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
        ]);
        $now = now();
        $id = DB::table('reviews')->insertGetId([
            ...$data,
            'status' => $data['status'] ?? 'approved',
            'verified' => $request->boolean('verified'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (array) DB::table('reviews')->where('id', $id)->first();
    }

    private function saveSimpleRow(string $table, ?int $id, array $values, ?callable $transform = null): array
    {
        $now = now();
        $values['updated_at'] = $now;
        if ($id) {
            DB::table($table)->where('id', $id)->update($values);
            $rowId = $id;
        } else {
            $values['created_at'] = $now;
            $rowId = DB::table($table)->insertGetId($values);
        }
        $row = (array) DB::table($table)->where('id', $rowId)->first();

        return $transform ? $transform($row) : $row;
    }

    private function product(int $id): array
    {
        $row = DB::table('products as p')->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.id', $id)->select('p.*', 'c.name as category_name')->first();
        if (! $row) {
            return [];
        }
        $product = (array) $row;
        $product['category'] = $row->category_name ?? '';
        unset($product['category_name']);
        $product['active'] = (bool) $row->active;
        $product['search_visible'] = (bool) $row->search_visible;
        $product['gallery'] = DB::table('product_images')->where('product_id', $id)->orderBy('sort_order')->pluck('path')->all();
        $product['variants'] = DB::table('product_variants')->where('product_id', $id)->orderBy('sort_order')->get()
            ->map(fn ($variant) => [...((array) $variant), 'active' => (bool) $variant->active])->all();
        $product['bundles'] = DB::table('product_pack_options')->where('product_id', $id)->orderBy('sort_order')->get()
            ->map(fn ($bundle) => [...((array) $bundle), 'active' => (bool) $bundle->active, 'pack' => $bundle->quantity, 'label' => $bundle->name])->all();
        $product['reviews'] = DB::table('reviews')->where('product_id', $id)->where('status', 'approved')
            ->orderByDesc('id')->get(['id', 'customer_name', 'rating', 'review_text', 'verified', 'created_at'])
            ->map(fn ($review) => [...((array) $review), 'verified' => (bool) $review->verified])->all();

        return $product;
    }

    private function products(): array
    {
        return DB::table('products')->orderBy('id')->pluck('id')
            ->map(fn ($id) => $this->product((int) $id))->all();
    }

    private function categories(): array
    {
        return DB::table('categories as c')
            ->leftJoin('categories as parent', 'parent.id', '=', 'c.parent_id')
            ->select('c.*', 'parent.name as parent_name')
            ->selectRaw('(SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count')
            ->orderBy('c.sort_order')->orderBy('c.id')->get()
            ->map(fn ($category) => [
                ...((array) $category),
                'active' => (bool) $category->active,
                'nav_visible' => (bool) $category->nav_visible,
                'featured' => (bool) $category->featured,
            ])->all();
    }

    private function catalogBundles(): array
    {
        return DB::table('catalog_bundles')->orderBy('sort_order')->orderByDesc('id')->get()
            ->map(function ($bundle) {
                $items = DB::table('catalog_bundle_items as i')
                    ->join('products as p', 'p.id', '=', 'i.product_id')
                    ->where('i.bundle_id', $bundle->id)
                    ->select('i.*', 'p.name as product_name', 'p.image as product_image', 'p.price as regular_price', 'p.sale_price')
                    ->orderBy('i.id')->get();

                return [
                    ...((array) $bundle),
                    'active' => (bool) $bundle->active,
                    'items' => $items,
                    'regular_total' => $items->sum(fn ($item) => (float) ($item->sale_price ?: $item->regular_price) * $item->quantity),
                ];
            })->all();
    }

    private function promos(): array
    {
        return DB::table('promo_blocks as p')->join('categories as c', 'c.id', '=', 'p.category_id')
            ->select('p.*', 'c.name as category_name', 'c.slug as category_slug')
            ->orderBy('p.sort_order')->orderBy('p.id')->get()
            ->map(fn ($row) => [...((array) $row), 'active' => (bool) $row->active])->all();
    }

    private function orders(): array
    {
        return DB::table('orders')->orderByDesc('id')->limit(500)->get()
            ->map(function ($order) {
                $row = (array) $order;
                $row['customer_id'] = $order->user_id;
                $row['items'] = DB::table('order_items')->where('order_id', $order->id)->orderBy('id')->get()
                    ->map(fn ($item) => [
                        ...((array) $item),
                        'size' => $item->variant_name,
                        'pack' => $item->pack,
                    ])->all();
                $row['history'] = DB::table('order_status_history')->where('order_id', $order->id)->orderBy('id')->get()->all();

                return $row;
            })->all();
    }

    private function orderedRows(string $table, string $orderColumn = 'sort_order', string $direction = 'asc'): array
    {
        return DB::table($table)->orderBy($orderColumn, $direction)->orderBy('id')->get()
            ->map(fn ($row) => [...((array) $row), 'active' => (bool) $row->active])->all();
    }

    private function entityTable(string $entity): ?string
    {
        return [
            'products' => 'products',
            'categories' => 'categories',
            'bundles' => 'catalog_bundles',
            'articles' => 'articles',
            'slides' => 'hero_slides',
            'announcements' => 'announcements',
            'promos' => 'promo_blocks',
            'reels' => 'instagram_reels',
        ][$entity] ?? null;
    }

    private function entityExists(string $entity, int $id): bool
    {
        $table = $this->entityTable($entity);
        if ($entity === 'customers') {
            return DB::table('users')->where('id', $id)->where('role', 'customer')->exists();
        }
        if ($entity === 'reviews') {
            return DB::table('reviews')->where('id', $id)->exists();
        }

        return $table !== null && DB::table($table)->where('id', $id)->exists();
    }

    private function singular(string $entity): string
    {
        return [
            'products' => 'product',
            'categories' => 'category',
            'bundles' => 'bundle',
            'articles' => 'article',
            'slides' => 'slide',
            'announcements' => 'announcement',
            'promos' => 'promo',
            'reels' => 'reel',
            'customers' => 'customer',
            'reviews' => 'review',
        ][$entity] ?? $entity;
    }

    private function imageRules(): array
    {
        return [
            'hero' => ['width' => 965, 'height' => 850],
            'article' => ['ratio' => 1.5, 'minWidth' => 600, 'minHeight' => 400],
            'promo' => ['ratio' => 4 / 3, 'minWidth' => 600, 'minHeight' => 450],
            'product' => ['minWidth' => 400, 'minHeight' => 400],
            'category' => ['minWidth' => 600, 'minHeight' => 400],
        ];
    }

    private function validateImageDimensions(int $width, int $height, string $purpose): ?string
    {
        $rule = $this->imageRules()[$purpose] ?? null;
        if (! $rule) {
            return null;
        }
        if (isset($rule['width']) && ($width !== $rule['width'] || $height !== $rule['height'])) {
            return 'Hero images must be exactly 965 × 850 px.';
        }
        if (isset($rule['minWidth']) && ($width < $rule['minWidth'] || $height < $rule['minHeight'])) {
            return match ($purpose) {
                'article' => 'Article images must be at least 600 × 400 px with a 3:2 ratio.',
                'promo' => 'Promotion images must be at least 600 × 450 px with a 4:3 ratio.',
                'category' => 'Category images must be at least 600 × 400 px.',
                default => 'Product images must be at least 400 × 400 px.',
            };
        }
        if (isset($rule['ratio']) && abs($width / $height - $rule['ratio']) > 0.03) {
            return $purpose === 'promo'
                ? 'Promotion images must be at least 600 × 450 px with a 4:3 ratio.'
                : 'Article images must be at least 600 × 400 px with a 3:2 ratio.';
        }

        return null;
    }

    private function sanitizeRichHtml(string $html): string
    {
        // Everything the admin rich editor can produce; scripts, frames, forms and styles are removed.
        $html = strip_tags($html, '<p><br><hr><strong><b><em><i><u><s><del><sub><sup><span><ul><ol><li><h2><h3><h4><a><img><figure><figcaption><blockquote><pre><code><table><caption><colgroup><col><thead><tbody><tfoot><tr><th><td>');
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/(?:javascript|vbscript)\s*:/i', '', $html) ?? '';

        return preg_replace('/\s+src\s*=\s*(["\'])\s*data:(?!image\/(?:png|jpe?g|gif|webp);)[^"\']*\1/i', '', $html) ?? '';
    }
}
