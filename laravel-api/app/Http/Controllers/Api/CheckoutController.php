<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function validateCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);
        $coupon = $this->coupon(strtoupper(trim($validated['code'])));
        $subtotal = (float) $validated['subtotal'];

        if (! $coupon || $coupon->minimum_order > $subtotal || ($coupon->usage_limit > 0 && $coupon->used_count >= $coupon->usage_limit)) {
            return response()->json(['error' => 'Coupon is invalid, expired or not valid for this order.'], 422);
        }

        return response()->json([
            'code' => $coupon->code,
            'discount' => $this->discount($coupon, $subtotal),
        ]);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer.firstName' => ['required', 'string', 'max:255'],
            'customer.lastName' => ['required', 'string', 'max:255'],
            'customer.email' => ['required', 'email', 'max:255'],
            'customer.phone' => ['required', 'string', 'max:32'],
            'customer.address' => ['required', 'string', 'max:2000'],
            'customer.city' => ['required', 'string', 'max:255'],
            'customer.postal' => ['nullable', 'string', 'max:32'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.productId' => ['nullable', 'integer'],
            'items.*.variantId' => ['nullable', 'integer'],
            'items.*.bundleId' => ['nullable', 'integer'],
            'items.*.catalogBundleId' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:25'],
            'couponCode' => ['nullable', 'string', 'max:64'],
        ]);

        $phone = $this->normalizePhone($data['customer']['phone']);
        if ($phone === '') {
            throw ValidationException::withMessages([
                'customer.phone' => 'Use a valid Pakistan phone number.',
            ]);
        }

        try {
            $result = DB::transaction(function () use ($data, $phone): array {
                $lines = $this->orderLines($data['items']);
                $subtotal = array_sum(array_column($lines, 'line_total'));
                $settings = DB::table('settings')->pluck('value', 'key')->all();
                if (($settings['cod_enabled'] ?? 'true') === 'false') {
                    throw new RuntimeException('Cash on Delivery is temporarily unavailable.');
                }

                $couponCode = strtoupper(trim((string) ($data['couponCode'] ?? '')));
                $coupon = $couponCode !== ''
                    ? $this->coupon($couponCode, true)
                    : null;
                if ($couponCode !== '' && (! $coupon || $coupon->minimum_order > $subtotal || ($coupon->usage_limit > 0 && $coupon->used_count >= $coupon->usage_limit))) {
                    throw new RuntimeException('This coupon is invalid, expired or not valid for this order.');
                }
                $discount = $coupon ? $this->discount($coupon, $subtotal) : 0;
                $afterDiscount = $subtotal - $discount;
                $freeShippingMinimum = max(0, (float) ($settings['free_shipping_minimum'] ?? 0));
                $delivery = $freeShippingMinimum > 0 && $afterDiscount >= $freeShippingMinimum
                    ? 0
                    : max(0, (float) ($settings['flat_shipping'] ?? 0));
                $total = $afterDiscount + $delivery;
                $orderNumber = $this->uniqueCode('DN');
                $trackingNumber = $this->uniqueCode('DNT');
                $customer = $data['customer'];
                $user = Auth::user();
                $userId = $user && $user->role === 'customer' ? $user->id : null;
                $now = now();

                $orderId = DB::table('orders')->insertGetId([
                    'order_number' => $orderNumber,
                    'tracking_number' => $trackingNumber,
                    'user_id' => $userId,
                    'first_name' => trim($customer['firstName']),
                    'last_name' => trim($customer['lastName']),
                    'phone' => $phone,
                    'email' => strtolower(trim($customer['email'])),
                    'address' => trim($customer['address']),
                    'city' => trim($customer['city']),
                    'postal_code' => trim((string) ($customer['postal'] ?? '')),
                    'payment_method' => 'cod',
                    'subtotal' => $subtotal,
                    'delivery' => $delivery,
                    'discount' => $discount,
                    'coupon_code' => $couponCode,
                    'total' => $total,
                    'status' => 'new',
                    'admin_note' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($lines as $line) {
                    $changed = DB::table('product_variants')
                        ->where('id', $line['variant_id'])
                        ->where('stock', '>=', $line['units'])
                        ->decrement('stock', $line['units'], ['updated_at' => $now]);
                    if ($changed !== 1) {
                        throw new RuntimeException('Stock changed for '.$line['product_name'].'. Please review your cart.');
                    }

                    $remainingStock = (int) DB::table('product_variants')
                        ->where('product_id', $line['product_id'])->sum('stock');
                    DB::table('products')->where('id', $line['product_id'])->update([
                        'stock' => $remainingStock,
                        'updated_at' => $now,
                    ]);
                    DB::table('order_items')->insert([
                        'order_id' => $orderId,
                        'product_id' => $line['product_id'],
                        'variant_id' => $line['variant_id'],
                        'pack_option_id' => $line['pack_option_id'],
                        'catalog_bundle_id' => $line['catalog_bundle_id'],
                        'product_name' => $line['product_name'],
                        'variant_name' => $line['variant_name'],
                        'bundle_name' => $line['bundle_name'],
                        'pack' => $line['pack'],
                        'units' => $line['units'],
                        'unit_price' => $line['unit_price'],
                        'quantity' => $line['quantity'],
                        'line_total' => $line['line_total'],
                    ]);
                    DB::table('inventory_movements')->insert([
                        'product_id' => $line['product_id'],
                        'variant_id' => $line['variant_id'],
                        'order_id' => $orderId,
                        'user_id' => $userId,
                        'quantity_change' => -$line['units'],
                        'stock_after' => (int) DB::table('product_variants')->where('id', $line['variant_id'])->value('stock'),
                        'reason' => 'order',
                        'note' => $orderNumber,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('order_status_history')->insert([
                    'order_id' => $orderId,
                    'status' => 'new',
                    'note' => 'Order placed by customer.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                if ($coupon) {
                    DB::table('coupons')->where('id', $coupon->id)->increment('used_count', 1, ['updated_at' => $now]);
                }
                DB::table('email_outbox')->insert([
                    'order_id' => $orderId,
                    'recipient' => strtolower(trim($customer['email'])),
                    'subject' => 'Your Diran Naturals order '.$orderNumber,
                    'html' => '<p>Thank you. Your Diran Naturals order '.$orderNumber.' has been received.</p>',
                    'event' => 'order-placed',
                    'status' => 'pending',
                    'attempts' => 0,
                    'last_error' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return compact('orderNumber', 'trackingNumber', 'subtotal', 'discount', 'delivery', 'total');
            });
        } catch (RuntimeException $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        return response()->json($result + ['message' => 'Order received successfully.'], 201);
    }

    public function submitReview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'productId' => ['required', 'integer', 'exists:products,id'],
            'name' => ['required', 'string', 'max:255'],
            'review' => ['required', 'string', 'min:10', 'max:10000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ]);
        if (! DB::table('products')->where('id', $data['productId'])->where('active', true)->exists()) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        DB::table('reviews')->insert([
            'product_id' => $data['productId'],
            'customer_name' => trim($data['name']),
            'rating' => $data['rating'] ?? 5,
            'review_text' => trim($data['review']),
            'status' => 'pending',
            'verified' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Thank you. Your review is awaiting approval.'], 201);
    }

    private function orderLines(array $items): array
    {
        $lines = [];

        foreach ($items as $requested) {
            $quantity = (int) $requested['quantity'];
            if (! empty($requested['catalogBundleId'])) {
                $bundle = DB::table('catalog_bundles')->where('id', $requested['catalogBundleId'])
                    ->where('active', true)->lockForUpdate()->first();
                $bundleItems = $bundle
                    ? DB::table('catalog_bundle_items')->where('bundle_id', $bundle->id)->orderBy('id')->get()
                    : collect();
                if (! $bundle || $bundleItems->isEmpty()) {
                    throw new RuntimeException('A bundle in your cart is no longer available.');
                }

                $first = true;
                foreach ($bundleItems as $bundleItem) {
                    $product = DB::table('products')->where('id', $bundleItem->product_id)
                        ->where('active', true)->lockForUpdate()->first();
                    $requiredUnits = (int) $bundleItem->quantity * $quantity;
                    $variant = $product
                        ? DB::table('product_variants')->where('product_id', $product->id)
                            ->where('active', true)->where('stock', '>=', $requiredUnits)
                            ->orderBy('sort_order')->orderBy('id')->lockForUpdate()->first()
                        : null;
                    if (! $product || ! $variant) {
                        throw new RuntimeException(($product->name ?? 'A bundle product').' does not have enough stock for this bundle.');
                    }
                    $unitPrice = $first ? (float) $bundle->price : 0;
                    $lines[] = $this->line(
                        $product,
                        $variant,
                        null,
                        $bundle->id,
                        $quantity,
                        $requiredUnits,
                        $unitPrice,
                        $first ? $unitPrice * $quantity : 0,
                        $bundle->name.': '.$product->name.' × '.$bundleItem->quantity,
                        $bundle->name,
                    );
                    $first = false;
                }

                continue;
            }

            $productId = filter_var($requested['productId'] ?? null, FILTER_VALIDATE_INT);
            $variantId = filter_var($requested['variantId'] ?? null, FILTER_VALIDATE_INT);
            $packOptionId = filter_var($requested['bundleId'] ?? null, FILTER_VALIDATE_INT);
            if (! $productId || ! $variantId || ! $packOptionId) {
                throw new RuntimeException('Please reselect the product option in your cart.');
            }
            $product = DB::table('products')->where('id', $productId)->where('active', true)->lockForUpdate()->first();
            if (! $product) {
                throw new RuntimeException('A product in your cart is no longer available.');
            }
            $variant = DB::table('product_variants')->where('id', $variantId)->where('product_id', $productId)
                ->where('active', true)->lockForUpdate()->first();
            $packOption = DB::table('product_pack_options')->where('id', $packOptionId)->where('product_id', $productId)
                ->where('active', true)->first();
            if (! $variant || ! $packOption) {
                throw new RuntimeException('Please reselect the variation or pack for '.$product->name.'.');
            }
            $units = $quantity * (int) $packOption->quantity;
            if ($variant->stock < $units) {
                throw new RuntimeException('Only '.$variant->stock.' unit(s) of '.$product->name.' - '.$variant->name.' are available.');
            }
            $unitPrice = (int) $packOption->quantity === 1
                ? (float) ($product->sale_price ?? $variant->price)
                : (float) $packOption->price;
            $lines[] = $this->line(
                $product,
                $variant,
                $packOption->id,
                null,
                $quantity,
                $units,
                $unitPrice,
                $unitPrice * $quantity,
                $product->name,
                $packOption->name,
                (int) $packOption->quantity,
            );
        }

        return $lines;
    }

    private function line(
        object $product,
        object $variant,
        ?int $packOptionId,
        ?int $catalogBundleId,
        int $quantity,
        int $units,
        float $unitPrice,
        float $lineTotal,
        string $productName,
        string $bundleName,
        int $pack = 1,
    ): array {
        return [
            'product_id' => (int) $product->id,
            'variant_id' => (int) $variant->id,
            'pack_option_id' => $packOptionId,
            'catalog_bundle_id' => $catalogBundleId,
            'product_name' => $productName,
            'variant_name' => $variant->name,
            'bundle_name' => $bundleName,
            'pack' => $pack,
            'quantity' => $quantity,
            'units' => $units,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
        ];
    }

    private function coupon(string $code, bool $lock = false): ?object
    {
        $query = DB::table('coupons')->whereRaw('UPPER(code) = ?', [$code])
            ->where('active', true)->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString());
            });
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function discount(object $coupon, float $subtotal): float
    {
        return $coupon->type === 'percent'
            ? round($subtotal * min(100, (float) $coupon->value) / 100)
            : min($subtotal, (float) $coupon->value);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (preg_match('/^03\d{9}$/', $digits)) {
            return '+92'.substr($digits, 1);
        }
        if (preg_match('/^923\d{9}$/', $digits)) {
            return '+'.$digits;
        }

        return '';
    }

    private function uniqueCode(string $prefix): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }
}
