<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/**
 * بیرون‌کردن همهٔ دستگاه‌ها از حساب کاربر.
 *
 * رمز فعلی الزامی است: بدون آن، هر کسی که پشت کامپیوتر باز نشسته می‌توانست
 * همهٔ گوشی‌های کاربر را بیرون بیندازد. قاعدهٔ رمز همان الگوی
 * UpdatePasswordRequest است تا سیاست رمز در دو جا از هم جدا نشود.
 */
class LogoutOtherDevicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'برای تأیید، رمز فعلی را وارد کنید.',
            'current_password.current_password' => 'رمز فعلی درست نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'current_password' => 'رمز فعلی',
        ];
    }
}
