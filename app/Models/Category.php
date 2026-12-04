<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'office_location',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /**
     * The claims made on the items in this category.
     *
     * One category reaches its claims through its items, so the claims are
     * read in a single query rather than once per item.
     */
    public function claims(): HasManyThrough
    {
        return $this->hasManyThrough(Claim::class, Item::class);
    }
}
