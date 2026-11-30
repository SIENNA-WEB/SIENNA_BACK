<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'category' => 'Camisetas',
                'name' => 'Camiseta basica',
                'description' => 'Camiseta de algodon de uso diario.',
                'brand' => 'Sienna',
                'active' => true,
                'tags' => ['Casual', 'Basicos'],
            ],
            [
                'category' => 'Pantalones',
                'name' => 'Pantalon cargo',
                'description' => 'Pantalon con bolsillos laterales.',
                'brand' => 'Sienna',
                'active' => true,
                'tags' => ['Casual', 'Urbano'],
            ],
            [
                'category' => 'Sudaderas',
                'name' => 'Sudadera oversize',
                'description' => 'Sudadera de corte amplio.',
                'brand' => 'Sienna',
                'active' => true,
                'tags' => ['Urbano', 'Temporada'],
            ],
            [
                'category' => 'Chamarras',
                'name' => 'Chamarra de mezclilla',
                'description' => 'Chamarra de mezclilla clasica.',
                'brand' => 'Sienna',
                'active' => false,
                'tags' => ['Casual', 'Temporada'],
            ],
        ];

        foreach ($products as $data) {
            $category = Category::where(
                'name',
                $data['category']
            )->firstOrFail();

            $product = Product::updateOrCreate(
                [
                    'name' => $data['name'],
                    'category_id' => $category->id,
                ],
                [
                    'description' => $data['description'],
                    'brand' => $data['brand'],
                    'active' => $data['active'],
                ]
            );

            $tagIds = Tag::whereIn(
                'name',
                $data['tags']
            )->pluck('id');

            $product->tags()->sync($tagIds);
        }
    }
}