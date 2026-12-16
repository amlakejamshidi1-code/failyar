<?php

namespace App\Http\Requests\Auth;

use App\Support\Digits;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * تأیید کد یکبارمصرف و ورود.
 *
 * کد با ارقام فارسی هم پذیرفته می‌شود: کاربری که کد را از پیامک می‌خواند
 * ممکن است با صفحه‌کلید فارسی تایپ کند. ارقام پیش از اعتبارسنجی به لاتین
 * تبدیل می‌شوند.
 */
class OtpVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'code' => Digits::toLatin($this->input('code')),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'code' => ['required', 'string', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'phone.regex' => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'code.required' => 'کد پیامک‌شده را وارد کنید.',
            'code.digits' => 'کد باید ۶ رقم باشد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'phone' => 'شماره موبایل',
            'code' => 'کد تأیید',
        ];
    }
}
