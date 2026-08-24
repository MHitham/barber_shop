<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The barber that owns this package.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The services included in this package.
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'package_service')->withTimestamps();
    }

    /**
     * Scope a query to only include active packages.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Price formatted in Egyptian Pounds (EGP).
     */
    public function getPriceInPoundsAttribute(): float
    {
        return $this->price / 100;
    }

    /**
     * Formatted price with currency symbol.
     */
    public function getFormattedPriceAttribute(): string
    {
        $pounds = $this->price / 100;
        return (floor($pounds) == $pounds ? number_format($pounds, 0) : number_format($pounds, 2)) . ' ج.م';
    }
}
