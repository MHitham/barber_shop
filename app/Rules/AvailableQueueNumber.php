<?php

namespace App\Rules;

use App\Models\User;
use App\Services\QueueTicketService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The manually chosen coupon number must not be held by one of this barber's own
 * still-running coupons on the same queue date (REQUIREMENTS §4).
 *
 * The actual rule lives in QueueTicketService — this class only adapts it to the
 * validator so the Form Request stays declarative.
 */
class AvailableQueueNumber implements ValidationRule
{
    public function __construct(
        private readonly User $barber,
        private readonly ?string $queueDate = null,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Not a number at all: the `integer` rule already reports that, so stay quiet
        // instead of stacking a second, more confusing error on the same field.
        if (! is_numeric($value)) {
            return;
        }

        $service = app(QueueTicketService::class);
        $number = (int) $value;

        if (! $service->isNumberAvailable($this->barber, $number, $this->queueDate)) {
            $fail($service->numberTakenMessage($number));
        }
    }
}
