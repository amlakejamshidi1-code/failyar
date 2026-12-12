<?php

namespace App\Http\Requests;

use App\Models\Amenity;
use App\Support\AmenityGroups;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AmenityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $amenity = $this->route('amenity');

        if ($amenity instanceof Amenity) {
            return $this->user()?->can('update', $amenity) === true;
        }

        return $this->user()?->can('create', Amenity::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $amenity = $this->route('amenity');
        $ignoreId = $amenity instanceof Amenity ? $amenity->id : null;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId): void {
                    $query = Amenity::query()->whereRaw('lower(name) = lower(?)', [(string) $value]);

                    if ($ignoreId !== null) {
                        $query->whereKeyNot($ignoreId);
                    }

                    if ($query->exists()) {
                        $fail('امکانی با همین نام در آژانس شما وجود دارد.');
                    }
                },
            ],
            'group' => ['required', Rule::in(AmenityGroups::keys())],
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (is_string($name)) {
            $this->merge(['name' => trim((string) preg_replace('/\\s+/u', ' ', $name))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام امکان را وارد کنید.',
            'name.max' => 'نام امکان حداکثر ۱۰۰ کاراکتر است.',
            'group.required' => 'گروه امکان را انتخاب کنید.',
            'group.in' => 'گروه انتخاب‌شده معتبر نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام امکان',
            'group' => 'گروه',
        ];
    }
}
