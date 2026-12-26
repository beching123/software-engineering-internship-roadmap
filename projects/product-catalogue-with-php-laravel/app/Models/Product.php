<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'description',
        'price',
        'image_path',
        'category_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * $product->image_url gives a browser-ready address for the stored image.
     * asset() builds it from the current request, so it keeps working whether
     * the site runs on localhost:8000, 127.0.0.1 or a real domain.
     * (Requires `php artisan storage:link` once.)
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => asset('storage/' . $this->image_path));
    }

    /** $product->formatted_price gives e.g. "$39.99" (symbol comes from config/catalogue.php). */
    protected function formattedPrice(): Attribute
    {
        return Attribute::get(
            fn () => config('catalogue.currency') . number_format((float) $this->price, 2)
        );
    }
}
