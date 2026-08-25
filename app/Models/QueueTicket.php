<?php

namespace App\Models;

use App\Enums\QueueTicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class QueueTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'number',
        'queue_date',
        'status',
        'serving_started_at',
        'notified_at',
    ];

    /**
     * Mirrors the DB defaults so a ticket built in memory behaves like a saved one.
     */
    protected $attributes = [
        'status' => QueueTicketStatus::Waiting->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            // 'queue_date' is handled by the queueDate() accessor/mutator below, NOT by a
            // 'date' cast. See the note there — the cast writes a datetime string.
            'status' => QueueTicketStatus::class,
            'serving_started_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * The queue day, always stored as a bare Y-m-d string and read back as a Carbon.
     *
     * Why not the plain 'date' cast: Eloquent formats every date attribute on write with
     * the connection's *datetime* format, so a 'date' cast stores "2026-08-25 00:00:00".
     * MySQL silently truncates that to fit the DATE column, but SQLite (what the test suite
     * runs on) keeps the string verbatim — so `where('queue_date', '2026-08-25')` matched
     * in production and quietly matched nothing in tests.
     *
     * Normalizing on write fixes the whole class of bug instead of this one instance, and
     * keeps plain equality comparisons — so the (user_id, queue_date, ...) indexes stay
     * usable, which whereDate() would have given up.
     */
    protected function queueDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => filled($value) ? Carbon::parse($value)->startOfDay() : null,
            set: fn (mixed $value): ?string => filled($value) ? Carbon::parse($value)->toDateString() : null,
        );
    }

    /**
     * The barber this coupon belongs to. Each barber has a completely separate queue.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Optional — a coupon can be taken with no customer data at all (REQUIREMENTS §4).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Scope to a single queue day. Numbers restart every day, per barber.
     *
     * The value is normalized the same way the mutator normalizes writes, so passing a
     * Carbon, a datetime string or a bare "Y-m-d" all compare correctly.
     */
    public function scopeForDate(Builder $query, mixed $date): Builder
    {
        return $query->where('queue_date', Carbon::parse($date)->toDateString());
    }

    /**
     * Scope to the coupons that currently hold their number (waiting or serving).
     */
    public function scopeOccupying(Builder $query): Builder
    {
        return $query->whereIn('status', QueueTicketStatus::occupying());
    }
}
