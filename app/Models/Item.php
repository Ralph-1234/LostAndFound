<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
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

    /**
     * Accessor and mutator: the campus location is stored title cased, so a
     * report typed in capitals does not shout on the listing.
     */
    protected function location(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): string => ucwords($value),
            set: fn (string $value): string => ucwords(strtolower(trim($value))),
        );
    }

    /**
     * Accessor: the date reported, ready to print.
     */
    protected function formattedDate(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->date_reported?->format('M d, Y') ?? 'N/A',
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The category this item belongs to.
     *
     * Named categoryModel because the items table still carries the older
     * category string alongside the foreign key.
     */
    public function categoryModel(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * The descriptive tags on this item, with the pivot data.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)
            ->withPivot(['tag_note', 'is_primary'])
            ->withTimestamps();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ItemStatusHistory::class);
    }
}
