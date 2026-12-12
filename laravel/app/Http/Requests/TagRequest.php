<?php

namespace App\Http\Requests;

use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;

class TagRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tag = $this->route('tag');

        if ($tag instanceof Tag) {
            return $this->user()?->can('update', $tag) === true;
        }

        return $this->user()?->can('create', Tag::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tag = $this->route('tag');
        $ignoreId = $tag instanceof Tag ? $tag->id : null;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId): void {
                    $query = Tag::query()->whereRaw('lower(name) = lower(?)', [(string) $value]);

                    if ($ignoreId !== null) {
                        $query->whereKeyNot($ignoreId);
                    }

                    if ($query->exists()) {
                        $fail('برچسبی با همین نام در آژانس شما وجود دارد.');
                    }
                },
            ],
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
            'name.required' => 'نام برچسب را وارد کنید.',
            'name.max' => 'نام برچسب حداکثر ۱۰۰ کاراکتر است.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام برچسب',
        ];
    }
}
