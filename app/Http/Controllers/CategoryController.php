<?php

namespace App\Http\Controllers;

use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::whereHas(
            'products',
            fn ($query) => $query->where('active', true)
        )
        ->orderBy('name')
        ->get(['id', 'name']);

        return response()->json([
            'categories' => $categories,
        ]);
    }
}