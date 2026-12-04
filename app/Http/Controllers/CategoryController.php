<?php

namespace App\Http\Controllers;

use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::where('active', true)
            ->where(function ($query) {
                $query->whereHas('products', function ($query) {
                    $query->where('active', true);
                })
                ->orWhereHas('children', function ($query) {
                    $query->where('active', true)
                        ->whereHas('products', function ($query) {
                            $query->where('active', true);
                        });
                });
            })
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'parent_id',
            ]);

        return response()->json([
            'categories' => $categories,
        ]);
    }
}