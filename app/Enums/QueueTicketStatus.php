<?php

namespace App\Enums;

/**
 * Coupon lifecycle: waiting → serving → completed | cancelled (REQUIREMENTS §4).
 */
enum QueueTicketStatus: string
{
    case Waiting = 'waiting';
    case Serving = 'serving';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * The only statuses that still hold on to a coupon number.
     *
     * A number sitting on any other status is immediately available again — that is the
     * whole of the "إعادة استخدام الأرقام" rule, so the reuse behaviour falls out of this
     * list rather than needing code of its own.
     *
     * @return array<int, self>
     */
    public static function occupying(): array
    {
        return [self::Waiting, self::Serving];
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'مستني',
            self::Serving => 'على الكرسي',
            self::Completed => 'خلص',
            self::Cancelled => 'ملغي',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Waiting => 'bg-amber-100 text-amber-800',
            self::Serving => 'bg-blue-100 text-blue-800',
            self::Completed => 'bg-green-100 text-green-800',
            self::Cancelled => 'bg-gray-100 text-gray-600',
        };
    }
}
