<?php

namespace App\Services;

use App\Enums\QueueTicketStatus;
use App\Models\Customer;
use App\Models\QueueTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All coupon-number logic lives here, not in the controller (AI_AGENT_INSTRUCTIONS §2).
 *
 * The rule it enforces (REQUIREMENTS §4 + §8 note): a manually chosen number must be free
 * among the barber's OWN coupons, on the SAME queue date, that are still
 * status IN ('waiting','serving'). Anything completed or cancelled releases its number
 * immediately — which is why the check filters on those two statuses instead of tracking
 * released numbers anywhere.
 */
class QueueTicketService
{
    public function __construct(private readonly CustomerLookupService $customers)
    {
    }

    /**
     * The queue day new coupons belong to. queue_date has no DB-level default because
     * "today" is not portable as a column default — it is applied here, on the single
     * path that creates tickets.
     */
    public function today(): string
    {
        return now()->toDateString();
    }

    /**
     * Is this number free to hand out right now?
     */
    public function isNumberAvailable(User $barber, int $number, ?string $queueDate = null): bool
    {
        return ! $this->occupyingQuery($barber, $queueDate)
            ->where('number', $number)
            ->exists();
    }

    /**
     * The number the form pre-fills: one past the highest number handed out today.
     *
     * Deliberately NOT the smallest free number. Coupons are displayed in ascending order
     * (REQUIREMENTS §4), so defaulting to a freed low number would seat a customer who
     * just walked in ahead of people already waiting on higher numbers. Counting forward
     * keeps the display order equal to the arrival order, and matches how a physical
     * tear-off coupon pad actually behaves.
     *
     * Counts every status, not just the occupying ones: a completed 7 still means 7 was
     * handed out today. Reuse stays fully available — the barber can type any freed number
     * and isNumberAvailable() will accept it. This only picks the default.
     *
     * Returns 1 on an empty day, so numbering restarts at 1 each morning (REQUIREMENTS §4).
     */
    public function suggestNextNumber(User $barber, ?string $queueDate = null): int
    {
        $highest = (int) $barber->queueTickets()
            ->forDate($queueDate ?: $this->today())
            ->max('number');

        return $highest + 1;
    }

    /**
     * Today's coupons for this barber, smallest number first (REQUIREMENTS §4:
     * "ترتيب الطابور = برقم الكوبون تصاعدي").
     *
     * @return Collection<int, QueueTicket>
     */
    public function ticketsForDate(User $barber, ?string $queueDate = null): Collection
    {
        return $barber->queueTickets()
            ->with('customer')
            ->forDate($queueDate ?: $this->today())
            ->orderBy('number')
            ->get();
    }

    /**
     * Create a coupon for this barber, resolving the optional customer data first.
     *
     * @param  array{number: int|string, customer_name?: string|null, customer_phone?: string|null}  $data
     *
     * @throws ValidationException if the number got taken between validation and here.
     */
    public function createTicket(User $barber, array $data, ?string $queueDate = null): QueueTicket
    {
        $queueDate = $queueDate ?: $this->today();
        $number = (int) $data['number'];

        return DB::transaction(function () use ($barber, $data, $queueDate, $number) {
            // Re-checked inside the transaction: the Form Request validated this a few
            // milliseconds ago, and there is no DB unique constraint to fall back on
            // (numbers are reusable, so one cannot exist). This closes the common
            // double-submit window. It narrows the race rather than removing it, which is
            // more than enough for a two-barber shop.
            if (! $this->isNumberAvailable($barber, $number, $queueDate)) {
                throw ValidationException::withMessages([
                    'number' => $this->numberTakenMessage($number),
                ]);
            }

            return $barber->queueTickets()->create([
                'customer_id' => $this->resolveCustomer($barber, $data)?->id,
                'number' => $number,
                'queue_date' => $queueDate,
                'status' => QueueTicketStatus::Waiting,
            ]);
        });
    }

    /**
     * Turn the optional name/phone into a customer record, reusing an existing one when
     * the phone already belongs to a customer of THIS barber.
     *
     * Unlike the Customers screen there is no duplicate warning here: at the counter the
     * barber wants the coupon out fast, and a returning customer should just link to their
     * existing record. Same normalization and same per-barber scoping via
     * CustomerLookupService, so a number typed either way still matches.
     *
     * @param  array{customer_name?: string|null, customer_phone?: string|null}  $data
     */
    public function resolveCustomer(User $barber, array $data): ?Customer
    {
        $name = trim((string) ($data['customer_name'] ?? ''));
        $phone = $this->customers->normalizePhone($data['customer_phone'] ?? null);

        if (blank($name) && blank($phone)) {
            return null;
        }

        if (filled($phone)) {
            $existing = $this->customers->findDuplicatesByPhone($barber, $phone)->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        // Guarded by required_with in StoreQueueTicketRequest: customers.name is NOT NULL,
        // so we never invent a placeholder name here.
        if (blank($name)) {
            return null;
        }

        return $barber->customers()->create([
            'name' => $name,
            'phone' => $phone,
        ]);
    }

    public function numberTakenMessage(int $number): string
    {
        return "الرقم {$number} مستخدم دلوقتي في طابورك (مستني أو على الكرسي). اختار رقم تاني، أو استخدمه تاني بعد ما الكوبون الحالي يخلص أو يتلغي.";
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<QueueTicket, User>
     */
    private function occupyingQuery(User $barber, ?string $queueDate = null)
    {
        return $barber->queueTickets()
            ->forDate($queueDate ?: $this->today())
            ->occupying();
    }
}
