<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'gateway' => ['nullable', 'in:moyasar,streampay'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'package_id.required' => 'يرجى اختيار الباقة المطلوبة.',
            'package_id.exists' => 'الباقة المختارة غير موجودة.',
            'gateway.in' => 'بوابة الدفع غير مدعومة.',
        ];
    }
}
