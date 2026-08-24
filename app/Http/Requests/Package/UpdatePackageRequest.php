<?php

namespace App\Http\Requests\Package;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'is_active' => ['sometimes', 'boolean'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => [
                'integer',
                Rule::exists('services', 'id')->where(function ($query) use ($userId) {
                    return $query->where('user_id', $userId);
                }),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'اسم الباقة',
            'price' => 'سعر الباقة',
            'is_active' => 'حالة الباقة',
            'service_ids' => 'الخدمات المشمولة',
            'service_ids.*' => 'الخدمة المحددة',
        ];
    }

    public function packageData(): array
    {
        $validated = $this->validated();
        return [
            'name' => $validated['name'],
            'price' => (int) round(((float) $validated['price']) * 100),
            'is_active' => $this->boolean('is_active', false),
        ];
    }

    public function selectedServiceIds(): array
    {
        return $this->validated('service_ids') ?? [];
    }
}
