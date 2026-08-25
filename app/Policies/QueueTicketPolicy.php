<?php

namespace App\Policies;

use App\Models\QueueTicket;
use App\Models\User;

class QueueTicketPolicy
{
    /**
     * Each barber sees only their own coupons — this is what stops one barber opening
     * the other's printable ticket by guessing an id.
     */
    public function view(User $user, QueueTicket $queueTicket): bool
    {
        return $user->id === $queueTicket->user_id;
    }

    // No update()/delete() abilities yet on purpose: the coupon actions
    // (بدأ الحلاقة / نادي اللي بعده / لغي / فاتورة) belong to Phase 6, and leaving the
    // methods out means any premature authorize() call fails closed instead of passing.
}
