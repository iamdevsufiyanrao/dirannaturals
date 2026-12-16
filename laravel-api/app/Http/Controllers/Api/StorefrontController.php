<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StorefrontCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StorefrontController extends Controller
{
    public function __construct(private readonly StorefrontCatalog $catalog) {}

    public function home(): JsonResponse
    {
        return response()->json($this->catalog->storefront());
    }

    public function products(Request $request): JsonResponse
    {
        $section = $request->query('section');

        return response()->json([
            'products' => $this->catalog->products(true, is_string($section) && $section !== '' ? $section : null),
        ]);
    }

    public function product(string $slug): JsonResponse
    {
        $product = DB::table('products')->where('slug', $slug)->where('active', true)->first();
        if (! $product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        return response()->json(['product' => $this->catalog->product((int) $product->id)]);
    }

    public function category(string $slug): JsonResponse
    {
        $category = collect($this->catalog->categories())->firstWhere('slug', $slug);
        if (! $category) {
            return response()->json(['error' => 'Category not found.'], 404);
        }

        return response()->json([
            'category' => $category,
            'products' => array_values(array_filter(
                $this->catalog->products(),
                fn ($product) => (int) $product['category_id'] === (int) $category['id'],
            )),
        ]);
    }

    public function articles(): JsonResponse
    {
        return response()->json(['articles' => $this->catalog->articles()->all()]);
    }

    public function article(string $slug): JsonResponse
    {
        $article = $this->catalog->articles()->firstWhere('slug', $slug);
        if (! $article) {
            return response()->json(['error' => 'Article not found.'], 404);
        }

        return response()->json([
            'article' => $article,
            'related' => $this->catalog->articles()
                ->filter(fn (array $row) => $row['id'] !== $article['id'] && $row['category'] === $article['category'])
                ->take(3)->values()->all(),
        ]);
    }
}
