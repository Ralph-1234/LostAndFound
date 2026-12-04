<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Item extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'category',
        'description',
        'location',
        'date_reported',
        'type',
        'status',
        'image_path',
    ];

    protected $casts = [
        'date_reported' => 'date',
    ];

    // Accessor & Mutator #1: Title-case location on save
    protected function location(): Attribute {
        return Attribute::make(
            get: fn (string $value) => ucwords($value),
            set: fn (string $value) => ucwords(strtolower(trim($value))),
        );
    }

    // Accessor #2: Formatted date label
    protected function formattedDate(): Attribute {
        return Attribute::make(
            get: fn () => $this->date_reported?->format('M d, Y') ?? 'N/A',
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categoryModel() { 
        return $this->belongsTo(Category::class, 'category_id'); 
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function tags() {
        return $this->belongsToMany(Tag::class)->withPivot(['tag_note', 'is_primary'])->withTimestamps();
    }
}
