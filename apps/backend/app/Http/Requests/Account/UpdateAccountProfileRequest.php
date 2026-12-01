<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge(['username' => trim((string) $this->input('username'))]);
        }

        if ($this->has('phone')) {
            $this->merge(['phone' => preg_replace('/\s+/', '', (string) $this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        $accountId = $this->user()?->id;

        return [
            'username' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:50',
                Rule::unique('accounts', 'username')->ignore($accountId),
            ],
            'phone' => [
                'sometimes',
                'string',
                'min:6',
                'max:20',
                Rule::unique('accounts', 'phone')->ignore($accountId),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = preg_replace('/\s+/', '', (string) $value);
                    if (str_starts_with($normalized, '+972') || str_starts_with($normalized, '00972')) {
                        $fail('عذراً، هذا الرمز غير مدعوم في المنصة.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'اسم المستخدم مطلوب.',
            'username.min' => 'يجب أن يتكون اسم المستخدم من 3 أحرف على الأقل.',
            'username.max' => 'يجب ألا يتجاوز اسم المستخدم 50 حرفاً.',
            'username.unique' => 'اسم المستخدم مستخدم بالفعل.',
            'phone.unique' => 'رقم الهاتف مسجل لحساب آخر.',
        ];
    }
}
