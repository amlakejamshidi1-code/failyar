<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('customer')) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $agencyId = (int) $this->user()->agency_id;
        $customerId = $this->route('customer')->id;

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
                // ایندکس یکتای پایگاه داده شامل رکوردهای آرشیوشده هم می‌شود.
                Rule::unique('customers', 'phone')
                    ->where('agency_id', $agencyId)
                    ->ignore($customerId),
            ],
            'type' => ['required', Rule::in(array_keys(Customer::types()))],
            'assigned_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('agency_id', $agencyId)->where('status', 'active'),
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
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
            'notes.max' => 'یادداشت بیش از حد طولانی است (حداکثر ۵٬۰۰۰ کاراکتر).',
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
            'notes' => 'یادداشت',
        ];
    }
}