<?php

namespace App\Http\Requests\Child;

use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $accountId = $this->user()?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('children', 'name')->where('account_id', $accountId),
            ],
            'date_of_birth' => [
                'required',
                'date',
                'before_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $age = Carbon::parse((string) $value)->age;
                    if ($age < 5 || $age > 15) {
                        $fail('العمر يجب أن يكون بين 5 و 15 سنة.');
                    }
                },
            ],
            'gender' => ['required', 'in:male,female'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم الطفل مطلوب.',
            'name.max' => 'اسم الطفل يجب ألا يتجاوز 50 حرفاً.',
            'name.unique' => 'اسم الطفل مسجل مسبقاً في حسابك.',
            'date_of_birth.required' => 'تاريخ الميلاد مطلوب.',
            'date_of_birth.before_or_equal' => 'تاريخ الميلاد غير صالح.',
            'gender.required' => 'يرجى تحديد النوع.',
        ];
    }
}
