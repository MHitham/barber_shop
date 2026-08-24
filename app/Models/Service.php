<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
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
     * The barber that owns this service.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The packages that include this service.
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'package_service')->withTimestamps();
    }

    /**
     * Scope a query to only include active services.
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
