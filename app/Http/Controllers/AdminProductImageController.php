<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class AdminProductImageController extends Controller
{
    public function index(int $productId)
    {
        $product = Product::findOrFail($productId);

        return response()->json([
            'items' => $product->images()->get(),
        ]);
    }

    public function store(Request $request, int $productId)
    {
        $product = Product::findOrFail($productId);

        $data = $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096',
            'variant_id' => [
                'nullable',
                'integer',
                Rule::exists('variants', 'id')
                    ->where('product_id', $productId),
            ],
            'alt' => 'nullable|string|max:255',
            'sort_order' => 'sometimes|integer|min:0|max:10000',
            'is_primary' => 'sometimes|boolean',
        ]);

        $path = $request->file('image')->store(
            "products/{$productId}",
            'public'
        );

        abort_unless($path, 500);

        try {
            $image = DB::transaction(function () use ($product, $data, $path) {

                Product::whereKey($product->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $primary = $data['is_primary']
                    ?? !$product->images()->exists();

                if ($primary) {
                    $product->images()->update([
                        'is_primary' => false,
                    ]);
                }

                return $product->images()->create([
                    'variant_id' => $data['variant_id'] ?? null,
                    'path' => $path,
                    'alt' => $data['alt'] ?? null,
                    'sort_order' => $data['sort_order'] ?? 0,
                    'is_primary' => $primary,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        return response()->json([
            'message' => 'Imagen registrada correctamente.',
            'image' => $image,
        ], 201);
    }

    public function update(
        Request $request,
        int $productId,
        int $imageId
    ) {
        $data = $request->validate([
            'alt' => 'sometimes|nullable|string|max:255',
            'sort_order' => 'sometimes|integer|min:0|max:10000',
            'is_primary' => 'sometimes|boolean',
            'variant_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('variants', 'id')
                    ->where('product_id', $productId),
            ],
        ]);

        $image = DB::transaction(function () use ($productId, $imageId, $data) {

            $product = Product::whereKey($productId)
                ->lockForUpdate()
                ->firstOrFail();

            $image = $product->images()->findOrFail($imageId);

            if ($data['is_primary'] ?? false) {
                $product->images()->update([
                    'is_primary' => false,
                ]);
            }

            $image->update($data);

            $this->ensurePrimary($product);

            return $image->refresh();
        });

        return response()->json([
            'message' => 'Imagen actualizada correctamente.',
            'image' => $image,
        ]);
    }

    public function replace(
        Request $request,
        int $productId,
        int $imageId
    ) {
        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096',
        ]);

        ProductImage::where('product_id', $productId)
            ->findOrFail($imageId);

        $path = $request->file('image')->store(
            "products/{$productId}",
            'public'
        );

        abort_unless($path, 500);

        try {
            [$image, $oldPath] = DB::transaction(
                function () use ($productId, $imageId, $path) {

                    $product = Product::whereKey($productId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $image = $product->images()
                        ->findOrFail($imageId);

                    $oldPath = $image->path;

                    $image->update([
                        'path' => $path,
                    ]);

                    return [$image->refresh(), $oldPath];
                }
            );
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        $this->deleteUnusedFile($oldPath);

        return response()->json([
            'message' => 'Imagen sustituida correctamente.',
            'image' => $image,
        ]);
    }

    public function destroy(int $productId, int $imageId)
    {
        $path = DB::transaction(function () use ($productId, $imageId) {

            $product = Product::whereKey($productId)
                ->lockForUpdate()
                ->firstOrFail();

            $image = $product->images()->findOrFail($imageId);

            $path = $image->path;

            $image->delete();

            $this->ensurePrimary($product);

            return $path;
        });

        $this->deleteUnusedFile($path);

        return response()->noContent();
    }

    private function ensurePrimary(Product $product): void
    {
        if (!$product->images()->where('is_primary', true)->exists()) {

            $product->images()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first()
                ?->update(['is_primary' => true]);
        }
    }

    private function deleteUnusedFile(string $path): void
    {
        if (
            str_starts_with($path, 'products/')
            && !str_contains($path, '..')
            && !ProductImage::where('path', $path)->exists()
        ) {
            Storage::disk('public')->delete($path);
        }
    }
}