<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم الخدمة',
            'price' => 'سعر الخدمة',
            'is_active' => 'حالة الخدمة',
        ];
    }

    /**
     * Get validated data with price converted to piasters (قرش).
     */
    public function serviceData(): array
    {
        $validated = $this->validated();
        $validated['price'] = (int) round(((float) $validated['price']) * 100);
        $validated['is_active'] = $this->boolean('is_active', false);
        return $validated;
    }
}
