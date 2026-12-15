<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/**
 * تغییر رمز توسط خود کاربر.
 *
 * رمز فعلی الزامی است تا کسی که نشست باز کاربر را در دست گرفته نتواند
 * رمز را عوض کند و صاحب حساب را بیرون بیندازد.
 *
 * قاعدهٔ طول عمداً همان `min:8` بقیهٔ برنامه است (StoreUserRequest،
 * UpdateUserRequest، CreateAgency) تا سیاست رمز در دو جا از هم جدا نشود.
 */
class UpdatePasswordRequest extends FormRequest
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
            'password' => [
                'required',
                'string',
                'min:8',
                'max:255',
                'confirmed',
                'different:current_password',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'رمز فعلی را وارد کنید.',
            'current_password.current_password' => 'رمز فعلی درست نیست.',
            'password.required' => 'رمز جدید را وارد کنید.',
            'password.min' => 'رمز جدید باید حداقل ۸ کاراکتر باشد.',
            'password.max' => 'رمز جدید حداکثر ۲۵۵ کاراکتر است.',
            'password.confirmed' => 'تکرار رمز جدید با آن یکسان نیست.',
            'password.different' => 'رمز جدید باید با رمز فعلی متفاوت باشد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'current_password' => 'رمز فعلی',
            'password' => 'رمز جدید',
        ];
    }
}
