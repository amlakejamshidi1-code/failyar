<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * رمز تازه پس از تأیید کد پیامکی.
 *
 * سیاست رمز عمداً همان `min:8` + `confirmed` بقیهٔ برنامه است
 * (UpdatePasswordRequest، StoreUserRequest، UpdateUserRequest) تا یک جا
 * عوض شود، همه‌جا عوض شود.
 *
 * رمز فعلی اینجا پرسیده نمی‌شود: کاربری که رمزش را فراموش کرده، رمز فعلی
 * ندارد. جای آن، نشست تأییدشدهٔ کد در کنترلر بررسی می‌شود.
 */
class PasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'password' => [
                'required',
                'string',
                'min:8',
                'max:255',
                'confirmed',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'رمز جدید را وارد کنید.',
            'password.min' => 'رمز جدید باید حداقل ۸ کاراکتر باشد.',
            'password.max' => 'رمز جدید حداکثر ۲۵۵ کاراکتر است.',
            'password.confirmed' => 'تکرار رمز جدید با آن یکسان نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'password' => 'رمز جدید',
        ];
    }
}
