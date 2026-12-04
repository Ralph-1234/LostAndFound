<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Category extends Model
{
    protected $fillable = ['name', 'office_location'];

    public function items() {
        return $this->hasMany(Item::class);
    }

    public function claims(): HasManyThrough {
        return $this->hasManyThrough(Claim::class, Item::class);
    }
}
