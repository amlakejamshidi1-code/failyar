<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = PhoneNumber::normalize((string) $value);
                    if (! PhoneNumber::isValid($normalized)) {
                        $fail('شمارهٔ موبایل معتبر نیست. نمونهٔ درست: ۰۹۱۲۳۴۵۶۷۸۹');
                    }
                },
                // شماره ورود کاربر است و در کل سیستم یکتاست؛ رکورد حذف‌نرم‌شده هم شماره را آزاد نمی‌کند.
                Rule::unique('users', 'phone'),
            ],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_MANAGER, User::ROLE_AGENT])],
            'access_scope' => ['nullable', Rule::in([User::ACCESS_OWN, User::ACCESS_AGENCY])],
        ];
    }

    protected function prepareForValidation(): void
    {
        // فیلدهای سمت سرور هرگز از فرم پذیرفته نمی‌شوند.
        $this->request->remove('agency_id');
        $this->request->remove('status');

        $name = $this->input('name');
        $this->merge([
            'name' => is_string($name) ? trim((string) preg_replace('/\s+/u', ' ', $name)) : $name,
            'phone' => PhoneNumber::normalize(
                is_string($this->input('phone')) ? $this->input('phone') : null
            ),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام کاربر را وارد کنید.',
            'name.max' => 'نام کاربر حداکثر ۲۵۵ کاراکتر است.',
            'phone.required' => 'شمارهٔ موبایل را وارد کنید.',
            'phone.unique' => 'کاربری با این شماره در سیستم وجود دارد.',
            'password.required' => 'رمز عبور را تعیین کنید.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'role.required' => 'نقش کاربر را انتخاب کنید.',
            'role.in' => 'نقش انتخاب‌شده معتبر نیست.',
            'access_scope.in' => 'دامنهٔ دسترسی انتخاب‌شده معتبر نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام کاربر',
            'phone' => 'شمارهٔ موبایل',
            'password' => 'رمز عبور',
            'role' => 'نقش',
            'access_scope' => 'دامنهٔ دسترسی',
        ];
    }
}
