<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => preg_replace('/\s+/', '', (string) $this->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $normalized = (string) $value;
                    if (str_starts_with($normalized, '+972') || str_starts_with($normalized, '00972')) {
                        $fail('عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها.');
                    }
                },
            ],
        ];
    }
}
