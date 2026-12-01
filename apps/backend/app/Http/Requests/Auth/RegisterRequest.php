<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            'username' => ['required', 'string', 'max:50', 'unique:accounts,username'],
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
                'unique:accounts,phone',
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'اسم المستخدم مطلوب.',
            'username.unique' => 'اسم المستخدم مسجل مسبقاً.',
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.unique' => 'رقم الهاتف مسجل مسبقاً.',
            'password.required' => 'الرقم السري مطلوب.',
            'password.min' => 'الرقم السري يجب أن يكون 8 أحرف على الأقل.',
            'password.confirmed' => 'تأكيد الرقم السري غير متطابق.',
        ];
    }
}
