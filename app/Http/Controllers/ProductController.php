<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductIndexRequest;
use App\Models\Product;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request)
    {
        $filters = $request->validated();

        $variantFilter = function ($query) use ($filters) {
            if (isset($filters['size'])) {
                $query->where('size', $filters['size']);
            }

            if (isset($filters['color'])) {
                $query->where('color', $filters['color']);
            }

            if (isset($filters['min_price'])) {
                $query->where('price', '>=', $filters['min_price']);
            }

            if (isset($filters['max_price'])) {
                $query->where('price', '<=', $filters['max_price']);
            }
        };

        $query = Product::query()
            ->where('active', true)
            ->whereHas('variants', $variantFilter)
            ->with([
                'category',
                'images',
                'tags',
                'variants' => function ($query) use ($variantFilter) {
                    $variantFilter($query);
                    $query->with('inventory');
                },
            ])
            ->withMin([
                'variants as min_price' => $variantFilter,
            ], 'price');

        if (isset($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('min_price', 'asc'),
            'price_desc' => $query->orderBy('min_price', 'desc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            default => $query->orderByDesc('created_at'),
        };

        $products = $query->orderBy('id')
            ->paginate($filters['per_page'] ?? 12);

        return response()->json([
            'items' => $products->getCollection()
                ->map(fn($product) => $this->productData($product)),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(int $id)
    {
        $product = Product::where('active', true)
            ->with([
                'category',
                'images',
                'tags',
                'variants.inventory',
            ])
            ->findOrFail($id);

        return response()->json(
            $this->productData($product)
        );
    }

    private function productData(Product $product): array
    {
        $primaryImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();

        return [
            'primary_image' => $primaryImage?->url ?? asset('images/placeholder.svg'),
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'brand' => $product->brand,
            'active' => $product->active,
            'category' => $product->category,
            'tags' => $product->tags,
            'min_price' => $product->variants->min('price'),
            'max_price' => $product->variants->max('price'),

            'images' => $product->images->map(function ($image) {
                return [
                    'id' => $image->id,
                    'variant_id' => $image->variant_id,
                    'path' => $image->path,
                    'url' => $image->url,
                    'alt' => $image->alt,
                    'sort_order' => $image->sort_order,
                    'is_primary' => $image->is_primary,
                ];
            })->values(),

            'variants' => $product->variants->map(function ($variant) {
                $available = $variant->inventory?->available ?? 0;

                return [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'gender' => $variant->gender,
                    'price' => $variant->price,
                    'stock' => $available,
                    'available' => $available > 0,
                    'status' => $available > 0
                        ? 'available'
                        : 'out_of_stock',
                ];
            }),
        ];
    }
}