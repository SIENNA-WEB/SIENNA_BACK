<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminCategoryRequest;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class AdminCategoryController extends Controller
{
    public function index()
    {
        return response()->json([
            'categories' => Category::with('parent')
                ->withCount('products')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(AdminCategoryRequest $request)
    {
        $category = Category::create($request->validated());

        return response()->json([
            'message' => 'Categoria creada correctamente.',
            'category' => $category->refresh(),
        ], 201);
    }

    public function update(AdminCategoryRequest $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $category = Category::lockForUpdate()->findOrFail($id);

            $data = $request->validated();

            if (array_key_exists('parent_id', $data)
                && $data['parent_id'] !== null) {

                abort_if(
                    (int) $data['parent_id'] === $id,
                    422,
                    'Una categoria no puede ser su propio padre.'
                );

                abort_if(
                    $category->children()->exists(),
                    409,
                    'La categoria tiene subcategorias.'
                );
            }

            if (array_key_exists('active', $data)
                && !$data['active']) {

                $this->validateDeactivation($category);
            }

            $category->update($data);

            return response()->json([
                'message' => 'Categoria actualizada correctamente.',
                'category' => $category->refresh(),
            ]);
        });
    }

    public function destroy(int $id)
    {
        return DB::transaction(function () use ($id) {
            $category = Category::lockForUpdate()->findOrFail($id);

            $this->validateDeactivation($category);

            $category->update(['active' => false]);

            return response()->noContent();
        });
    }

    private function validateDeactivation(Category $category): void
    {
        abort_if(
            $category->products()->where('active', true)->exists()
                || $category->children()->where('active', true)->exists(),
            409,
            'La categoria tiene productos o subcategorias activas.'
        );
    }
}