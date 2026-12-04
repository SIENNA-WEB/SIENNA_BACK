<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OutfitController extends Controller
{
    public function index(Request $request)
    {
        $outfits = $request->user()
            ->outfits()
            ->with('products.images', 'products.category')
            ->latest()
            ->paginate(15);

        return response()->json([
            'items' => $outfits->items(),
            'meta' => [
                'current_page' => $outfits->currentPage(),
                'last_page' => $outfits->lastPage(),
                'per_page' => $outfits->perPage(),
                'total' => $outfits->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'product_ids' => 'required|array|min:1|max:20',
            'product_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')
                    ->where('active', true),
            ],
        ]);

        $outfit = DB::transaction(function () use ($request, $data) {

            $outfit = $request->user()->outfits()->create([
                'name' => $data['name'],
            ]);

            $outfit->products()->attach(
                $data['product_ids']
            );

            return $outfit->load(
                'products.images',
                'products.category'
            );
        });

        return response()->json($outfit, 201);
    }

    public function show(Request $request, int $id)
    {
        $outfit = $request->user()
            ->outfits()
            ->with('products.images', 'products.category')
            ->findOrFail($id);

        return response()->json($outfit);
    }

    public function update(Request $request, int $id)
    {
        $outfit = $request->user()
            ->outfits()
            ->findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'product_ids' => 'sometimes|required|array|min:1|max:20',
            'product_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')
                    ->where('active', true),
            ],
        ]);

        DB::transaction(function () use ($outfit, $data) {

            if (isset($data['name'])) {
                $outfit->update([
                    'name' => $data['name'],
                ]);
            }

            if (isset($data['product_ids'])) {
                $outfit->products()->sync(
                    $data['product_ids']
                );
            }
        });

        return response()->json(
            $outfit->refresh()->load(
                'products.images',
                'products.category'
            )
        );
    }

    public function destroy(Request $request, int $id)
    {
        $request->user()
            ->outfits()
            ->findOrFail($id)
            ->delete();

        return response()->noContent();
    }
}