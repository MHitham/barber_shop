<?php

namespace App\Http\Requests\Customer;

use App\Services\CustomerLookupService;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\Rules\Phone;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Optional — a customer may be saved with a name only.
            // When present it must be a valid Egyptian mobile (010/011/012/015).
            'phone' => ['nullable', 'string', 'max:30', (new Phone)->country('EG')->mobile()],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم العميل',
            'phone' => 'رقم التليفون',
            'notes' => 'الملاحظات',
        ];
    }

    /**
     * Get validated data with the phone normalized to E.164 (+201012345678).
     */
    public function customerData(): array
    {
        $validated = $this->validated();

        return [
            'name' => $validated['name'],
            'phone' => app(CustomerLookupService::class)->normalizePhone($validated['phone'] ?? null),
            'notes' => $validated['notes'] ?? null,
        ];
    }
}
