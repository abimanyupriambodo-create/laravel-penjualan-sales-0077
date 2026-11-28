<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 5;

    public function index(Request $request): JsonResponse
    {
        $products = Product::query()
            ->with('category:id,name')
            ->when($request->boolean('low'), fn ($query) => $query->where('stock', '<=', self::LOW_STOCK_THRESHOLD))
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $products->map(fn (Product $product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category?->name,
                'stock' => $product->stock,
                'is_active' => $product->is_active,
                'is_low_stock' => $product->stock <= self::LOW_STOCK_THRESHOLD,
            ]),
            'summary' => [
                'total_products' => Product::count(),
                'total_stock' => (int) Product::sum('stock'),
                'low_stock_count' => Product::where('stock', '<=', self::LOW_STOCK_THRESHOLD)->count(),
                'low_stock_threshold' => self::LOW_STOCK_THRESHOLD,
            ],
        ]);
    }
}