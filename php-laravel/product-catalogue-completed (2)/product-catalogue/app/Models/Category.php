<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Category extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'folder_name',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * The newest product in this category. The storefront uses its image
     * as the category's cover picture.
     */
    public function coverProduct(): HasOne
    {
        return $this->hasOne(Product::class)->latestOfMany();
    }
}
