<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Customer::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $agencyId = (int) $this->user()->agency_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = PhoneNumber::normalize((string) $value);
                    if (! PhoneNumber::isValid($normalized)) {
                        $fail('شمارهٔ تماس معتبر نیست. نمونهٔ درست: ۰۹۱۲۳۴۵۶۷۸۹');
                    }
                },
                // ایندکس یکتای پایگاه داده شامل رکوردهای آرشیوشده هم می‌شود؛
                // اعتبارسنجی دقیقاً همان قاعده را بازتاب می‌دهد تا خطای ۵۰۰ پیش نیاید.
                // در مسیر ادغام، همین مشتری موجود هدف است و نباید تکرار شمرده شود.
                Rule::unique('customers', 'phone')
                    ->where('agency_id', $agencyId)
                    ->ignore($this->input('merge_target_id')),
            ],
            'merge_target_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('agency_id', $agencyId),
            ],
            'type' => ['required', Rule::in(array_keys(Customer::types()))],
            'assigned_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('agency_id', $agencyId)->where('status', 'active'),
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'amenities' => ['nullable', 'array', 'max:50'],
            'amenities.*' => [
                'integer',
                'distinct',
                Rule::exists('amenities', 'id')
                    ->where('agency_id', $agencyId)
                    ->where('is_active', true),
            ],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => [
                'integer',
                'distinct',
                Rule::exists('tags', 'id')
                    ->where('agency_id', $agencyId)
                    ->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            // فقط مدیر می‌تواند assigned_user_id تعیین کند
            if ($this->filled('assigned_user_id') && ! $this->user()->isManager()) {
                $validator->errors()->add('assigned_user_id', 'فقط مدیر آژانس می‌تواند مشاور مسئول را تعیین کند.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        $normalized['phone'] = PhoneNumber::normalize(
            is_string($this->input('phone')) ? $this->input('phone') : null
        );

        // فیلدهای سمت سرور هرگز از فرم پذیرفته نمی‌شوند
        $this->request->remove('agency_id');
        $this->request->remove('deleted_at');

        $this->merge($normalized);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام مشتری را وارد کنید.',
            'phone.required' => 'شمارهٔ تماس را وارد کنید.',
            'phone.unique' => 'مشتری دیگری با این شماره در آژانس شما وجود دارد.',
            'type.required' => 'نوع مشتری را انتخاب کنید.',
            'type.in' => 'نوع مشتری انتخاب‌شده معتبر نیست.',
            'assigned_user_id.exists' => 'مشاور انتخاب‌شده در این آژانس وجود ندارد یا غیرفعال است.',
            'merge_target_id.exists' => 'مشتری انتخاب‌شده برای ادغام در این آژانس پیدا نشد.',
            'notes.max' => 'یادداشت بیش از حد طولانی است (حداکثر ۵٬۰۰۰ کاراکتر).',
            'amenities.max' => 'حداکثر ۵۰ امکان برای هر مشتری مجاز است.',
            'amenities.*.exists' => 'یکی از امکانات انتخاب‌شده در آژانس شما فعال نیست.',
            'tags.max' => 'حداکثر ۱۰ برچسب برای هر مشتری مجاز است.',
            'tags.*.exists' => 'یکی از برچسب‌های انتخاب‌شده در آژانس شما فعال نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام مشتری',
            'phone' => 'شمارهٔ تماس',
            'type' => 'نوع مشتری',
            'assigned_user_id' => 'مشاور مسئول',
            'merge_target_id' => 'مشتری موجود',
            'notes' => 'یادداشت',
            'amenities' => 'امکانات',
            'tags' => 'برچسب‌ها',
        ];
    }
}
