<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'notes',
    ];

    /**
     * The barber that owns this customer record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to customers holding a given (already normalized) phone number.
     */
    public function scopeWithPhone($query, ?string $phone)
    {
        return $query->where('phone', $phone);
    }

    /**
     * Queue coupons taken under this customer's name.
     */
    public function queueTickets(): HasMany
    {
        return $this->hasMany(QueueTicket::class);
    }

    /**
     * The phone rendered in readable Egyptian national format (010 1234 5678).
     * Falls back to the raw stored value if it cannot be parsed.
     */
    protected function formattedPhone(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (blank($this->phone)) {
                return null;
            }

            try {
                return phone($this->phone, 'EG')->formatNational();
            } catch (Throwable) {
                return $this->phone;
            }
        });
    }
}
