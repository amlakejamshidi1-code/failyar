<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\Demand;
use App\Models\FollowUp;
use App\Models\Property;
use App\Support\Digits;
use App\Support\FollowUpOptions;
use App\Support\Jalali;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', FollowUp::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $agencyId = (int) $this->user()->agency_id;

        return [
            'type' => ['required', Rule::in(FollowUpOptions::typeKeys())],
            'due_date' => ['required', 'string'],
            'due_time' => ['nullable', 'string'],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('agency_id', $agencyId)
                    ->whereNull('deleted_at'),
            ],
            'demand_id' => [
                'nullable',
                'integer',
                Rule::exists('demands', 'id')
                    ->where('agency_id', $agencyId)
                    ->whereNull('deleted_at'),
            ],
            'property_id' => [
                'nullable',
                'integer',
                Rule::exists('properties', 'id')
                    ->where('agency_id', $agencyId)
                    ->whereNull('deleted_at'),
            ],
            'result' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (Jalali::toUtc($this->input('due_date'), $this->input('due_time')) === null) {
                $validator->errors()->add('due_date', 'تاریخ پیگیری معتبر نیست؛ نمونهٔ درست: ۱۴۰۵/۰۹/۲۱.');
            }

            $customer = $this->filled('customer_id')
                ? Customer::query()->find((int) $this->input('customer_id'))
                : null;

            if ($customer !== null && ! $this->user()->can('view', $customer)) {
                $validator->errors()->add('customer_id', 'این مشتری در دسترس شما نیست.');
            }

            $demand = $this->filled('demand_id')
                ? Demand::query()->find((int) $this->input('demand_id'))
                : null;

            if ($demand !== null && ! $this->user()->can('view', $demand)) {
                $validator->errors()->add('demand_id', 'این تقاضا در دسترس شما نیست.');
            }

            if ($customer !== null && $demand !== null && (int) $demand->customer_id !== (int) $customer->id) {
                $validator->errors()->add('demand_id', 'تقاضای انتخاب‌شده به این مشتری تعلق ندارد.');
            }

            $property = $this->filled('property_id')
                ? Property::query()->find((int) $this->input('property_id'))
                : null;

            if ($property !== null && ! $this->user()->can('view', $property)) {
                $validator->errors()->add('property_id', 'این فایل در دسترس شما نیست.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        // فیلدهای سمت سرور هرگز از فرم پذیرفته نمی‌شوند.
        $this->request->remove('agency_id');
        $this->request->remove('assigned_user_id');
        $this->request->remove('completed_at');

        $this->merge([
            'due_date' => Digits::toLatin($this->input('due_date')),
            'due_time' => Digits::toLatin($this->input('due_time')),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'نوع پیگیری را انتخاب کنید.',
            'type.in' => 'نوع پیگیری انتخاب‌شده معتبر نیست.',
            'due_date.required' => 'تاریخ پیگیری را وارد کنید.',
            'customer_id.exists' => 'مشتری انتخاب‌شده در این آژانس پیدا نشد.',
            'demand_id.exists' => 'تقاضای انتخاب‌شده در این آژانس پیدا نشد.',
            'property_id.exists' => 'فایل انتخاب‌شده در این آژانس پیدا نشد.',
            'result.max' => 'متن نتیجه بیش از حد طولانی است (حداکثر ۲٬۰۰۰ کاراکتر).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'نوع پیگیری',
            'due_date' => 'تاریخ پیگیری',
            'due_time' => 'ساعت پیگیری',
            'customer_id' => 'مشتری',
            'demand_id' => 'تقاضا',
            'property_id' => 'فایل',
            'result' => 'نتیجه یا یادداشت',
        ];
    }

    /**
     * لحظهٔ UTC پیگیری؛ پس از اعتبارسنجی همیشه مقدار دارد.
     */
    public function dueAt(): ?\Carbon\CarbonImmutable
    {
        return Jalali::toUtc($this->input('due_date'), $this->input('due_time'));
    }
}
