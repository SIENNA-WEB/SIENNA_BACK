<?php

namespace App\Http\Controllers;

use App\Http\Requests\FavoriteRequest;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $favorites = $request->user()
            ->favorites()
            ->with([
                'product.category',
                'product.images',
                'product.variants' => fn($query) => $query->where('active', true)->with('inventory'),
            ])
            ->orderByDesc('saved_at')
            ->get();

        return response()->json([
            'items' => $favorites,
        ]);
    }

    public function store(FavoriteRequest $request)
    {
        $favorite = $request->user()
            ->favorites()
            ->firstOrCreate(
                ['product_id' => $request->validated('product_id')],
                ['saved_at' => now()]
            );

        $status = $favorite->wasRecentlyCreated ? 201 : 200;

        return response()->json(
            $favorite->load('product'),
            $status
        );
    }

    public function destroy(Request $request, int $id)
    {
        $favorite = Favorite::findOrFail($id);

        Gate::authorize('delete', $favorite);

        $favorite->delete();

        return response()->noContent();
    }
}