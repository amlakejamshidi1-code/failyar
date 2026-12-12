<?php

namespace App\Http\Requests\Settings;

use App\Support\Digits;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAgencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->user()->agency) === true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $phone = $this->input('phone');

        $this->merge([
            'name' => is_string($name) ? trim((string) preg_replace('/\s+/u', ' ', $name)) : $name,
            'phone' => is_string($phone) ? trim(Digits::toLatin($phone)) : $phone,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام آژانس را وارد کنید.',
            'name.max' => 'نام آژانس حداکثر ۲۵۵ کاراکتر است.',
            'phone.max' => 'شمارهٔ تماس حداکثر ۲۰ کاراکتر است.',
            'address.max' => 'نشانی بیش از حد طولانی است (حداکثر ۱٬۰۰۰ کاراکتر).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام آژانس',
            'phone' => 'شمارهٔ تماس',
            'address' => 'نشانی',
        ];
    }
}
