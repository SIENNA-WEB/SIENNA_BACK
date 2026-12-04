<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'brand',
        'active',
        'styles',
        'occasions',
        'seasons',
        'shopify_product_gid',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'styles' => 'array',
            'occasions' => 'array',
            'seasons' => 'array',
        ];
    }


    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(Variant::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function recentViews()
    {
        return $this->hasMany(RecentView::class);
    }

    public function outfits()
    {
        return $this->belongsToMany(
            Outfit::class,
            'outfit_items'
        )->withTimestamps();
    }
}
