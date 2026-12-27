<?php

namespace App\Models;

use App\Domain\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'category_id',
        'name',
        'english_name',
        'slug',
        'short_description',
        'full_description',
        'price',
        'old_price',
        'cost_price',
        'stock',
        'size',
        'hair_type',
        'ingredients',
        'usage_steps',
        'image',
        'gallery',
        'badge',
        'status',
        'featured',
        'rating',
        'reviews_count',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'old_price' => 'float',
            'cost_price' => 'float',
            'stock' => 'integer',
            'ingredients' => 'array',
            'usage_steps' => 'array',
            'gallery' => 'array',
            'status' => ProductStatus::class,
            'featured' => 'boolean',
            'rating' => 'float',
            'reviews_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class, 'bundle_product')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::APPROVED->value);
    }

    public function scopeLowStock(Builder $query, int $threshold = 10): Builder
    {
        return $query->where('stock', '<=', $threshold);
    }
}
