<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory, HasMediaUrls;

    protected $appends = ['image_url'];

    protected $fillable = [
        'name',
        'slug',
        'subtitle',
        'brand',
        'description',
        'image',
        'is_visible',
        'is_best_seller',
        'is_draft',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'is_best_seller' => 'boolean',
        'is_draft' => 'boolean',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->resolvePublicMediaUrl($this->image);
    }
}
