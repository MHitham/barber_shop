<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/**
 * Phone normalization and per-barber duplicate lookup for customers.
 *
 * The duplicate check is deliberately application-level (never a DB unique constraint):
 * requirements say a repeated phone must warn the barber, not block them.
 */
class CustomerLookupService
{
    /**
     * Normalize a user-entered phone into E.164 (+201012345678) so that
     * "01012345678", "0101 234 5678" and "+201012345678" all compare equal.
     * Returns null for blank input and the trimmed raw value if it cannot be parsed.
     */
    public function normalizePhone(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        try {
            return phone($phone, 'EG')->formatE164();
        } catch (Throwable) {
            return trim($phone);
        }
    }

    /**
     * Existing customers of this barber that already use the given phone number.
     *
     * Scoped to the barber's own list only — the same number under the other
     * barber is a separate, legitimate record and must not warn.
     *
     * @param  string|null  $phone  Already normalized via normalizePhone().
     * @param  int|null  $ignoreId  Customer being edited, excluded from its own check.
     * @return Collection<int, Customer>
     */
    public function findDuplicatesByPhone(User $barber, ?string $phone, ?int $ignoreId = null): Collection
    {
        if (blank($phone)) {
            return new Collection();
        }

        return $barber->customers()
            ->withPhone($phone)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->orderBy('name')
            ->get();
    }
}
