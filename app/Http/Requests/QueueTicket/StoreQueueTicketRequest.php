<?php

namespace App\Http\Requests\QueueTicket;

use App\Rules\AvailableQueueNumber;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\Rules\Phone;

class StoreQueueTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Chosen by the barber, not auto-incremented (REQUIREMENTS §4).
            'number' => [
                'required',
                'integer',
                'min:1',
                'max:9999',
                new AvailableQueueNumber($this->user()),
            ],
            // Both customer fields are optional — a coupon can be taken with no data at
            // all. required_with is the one exception: customers.name is NOT NULL, so a
            // phone with no name would have nothing to save the customer under.
            'customer_name' => ['nullable', 'string', 'max:255', 'required_with:customer_phone'],
            'customer_phone' => ['nullable', 'string', 'max:30', (new Phone)->country('EG')->mobile()],
        ];
    }

    public function attributes(): array
    {
        return [
            'number' => 'رقم الكوبون',
            'customer_name' => 'اسم العميل',
            'customer_phone' => 'رقم تليفون العميل',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required_with' => 'لو دخّلت رقم تليفون، لازم تدخّل اسم العميل كمان.',
        ];
    }

    /**
     * @return array{number: int, customer_name: string|null, customer_phone: string|null}
     */
    public function ticketData(): array
    {
        $validated = $this->validated();

        return [
            'number' => (int) $validated['number'],
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
        ];
    }
}
