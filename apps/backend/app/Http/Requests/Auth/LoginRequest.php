<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('identifier', $this->input('phone', ''));
        $trimmed = trim((string) $raw);

        // Normalize spaces only when input looks like a phone number
        if (str_starts_with($trimmed, '+') || preg_match('/^\d[\d\s]+$/', $trimmed)) {
            $trimmed = preg_replace('/\s+/', '', $trimmed);
        }

        $this->merge(['identifier' => $trimmed]);
    }

    public function rules(): array
    {
        return [
            'identifier' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $normalized = (string) $value;
                    if (str_starts_with($normalized, '+972') || str_starts_with($normalized, '00972')) {
                        $fail('عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها.');
                    }
                },
            ],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'رقم الهاتف أو اسم المستخدم مطلوب.',
            'password.required' => 'الرقم السري مطلوب.',
        ];
    }
}
