<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminProductRequest;
use App\Models\Product;

class AdminProductController extends Controller
{
    public function index()
    {
        $products = Product::with([
            'category',
            'variants.inventory',
            'images',
            'tags',
        ])
            ->orderByDesc('id')
            ->paginate(50);

        return response()->json([
            'items' => $products->items(),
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
        $product = Product::with([
            'category',
            'variants.inventory',
            'images',
            'tags',
        ])->findOrFail($id);

        return response()->json($product);
    }

    public function store(AdminProductRequest $request)
    {
        $product = Product::create($request->validated());

        return response()->json([
            'message' => 'Producto creado correctamente.',
            'product' => $product->refresh()->load('category'),
        ], 201);
    }

    public function update(AdminProductRequest $request, int $id)
    {
        $product = Product::findOrFail($id);

        $product->update($request->validated());

        return response()->json([
            'message' => 'Producto actualizado correctamente.',
            'product' => $product->refresh()->load([
                'category',
                'variants.inventory',
                'images',
            ]),
        ]);
    }

    public function destroy(int $id)
    {
        $product = Product::findOrFail($id);

        $product->update([
            'active' => false,
        ]);

        return response()->noContent();
    }
}