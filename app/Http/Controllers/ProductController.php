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
            $query->where('active', true);

            if (!empty($filters['size'])) {
                $query->where('size', $filters['size']);
            }

            if (!empty($filters['color'])) {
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
            ->whereHas('category', function ($query) {
                $query->where('active', true);
            })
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
                'variants' => $variantFilter,
            ], 'price');

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['category'])) {
            $categoryId = $filters['category'];

            $query->whereHas('category', function ($query) use ($categoryId) {
                $query->where(function ($query) use ($categoryId) {
                    $query->where('id', $categoryId)
                        ->orWhere('parent_id', $categoryId);
                });
            });
        }

        switch ($filters['sort'] ?? 'newest') {
            case 'price_asc':
                $query->orderBy('variants_min_price', 'asc');
                break;

            case 'price_desc':
                $query->orderBy('variants_min_price', 'desc');
                break;

            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;

            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;

            default:
                $query->latest('created_at');
                break;
        }

        $products = $query->paginate($filters['per_page'] ?? 12);

        return response()->json([
            'items' => $products->getCollection()
                ->map(fn($product) => $this->productData($product))
                ->values(),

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
        $product = Product::query()
            ->where('active', true)
            ->whereHas('category', function ($query) {
                $query->where('active', true);
            })
            ->whereHas('variants', function ($query) {
                $query->where('active', true);
            })
            ->with([
                'category',
                'images',
                'tags',
                'variants' => function ($query) {
                    $query->where('active', true)
                        ->with('inventory');
                },
            ])
            ->findOrFail($id);

        return response()->json($this->productData($product));
    }

    private function productData(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'brand' => $product->brand,
            'active' => $product->active,

            'category' => $product->category,
            'tags' => $product->tags,

            'styles' => $product->styles ?? [],
            'occasions' => $product->occasions ?? [],
            'seasons' => $product->seasons ?? [],

            'min_price' => (float) $product->variants->min('price'),
            'max_price' => (float) $product->variants->max('price'),

            'primary_image' => $product->images->first()?->url ?? asset('images/placeholder.svg'),

            'images' => $product->images->map(fn($image) => [
                'id' => $image->id,
                'variant_id' => $image->variant_id,
                'path' => $image->path,
                'url' => $image->url,
                'sort_order' => $image->sort_order,
                'alt' => $image->alt,
                'is_primary' => $image->is_primary,
            ])->values(),

            'variants' => $product->variants->map(function ($variant) {
                $stock = $variant->inventory?->available ?? 0;

                return [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'gender' => $variant->gender,
                    'price' => (float) $variant->price,
                    'stock' => $stock,
                    'available' => $stock > 0,
                    'status' => $stock > 0
                        ? 'available'
                        : 'out_of_stock',
                ];
            })->values(),
        ];
    }
}
