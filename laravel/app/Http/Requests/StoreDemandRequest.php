<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\Demand;
use App\Support\Digits;
use App\Support\PropertyOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Demand::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $agencyId = (int) $this->user()->agency_id;

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('agency_id', $agencyId)
                    ->whereNull('deleted_at'),
            ],
            'listing_section' => ['required', Rule::in(PropertyOptions::listingSectionKeys())],
            'deal_type' => ['required', Rule::in(PropertyOptions::dealTypeKeys())],
            'property_type' => ['nullable', Rule::in(PropertyOptions::propertyTypeKeys())],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'min_rent' => ['nullable', 'integer', 'min:0'],
            'max_rent' => ['nullable', 'integer', 'min:0'],
            'min_area_sqm' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'max_area_sqm' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'area_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'assigned_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('agency_id', $agencyId)
                    ->where('status', 'active'),
            ],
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
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->validateRange($validator, 'min_price', 'max_price', 'حداقل بودجه', 'حداکثر بودجه');
            $this->validateRange($validator, 'min_rent', 'max_rent', 'حداقل اجاره', 'حداکثر اجاره');
            $this->validateRange($validator, 'min_area_sqm', 'max_area_sqm', 'حداقل متراژ', 'حداکثر متراژ');

            if ($this->filled('assigned_user_id') && ! $this->user()->isManager()) {
                $validator->errors()->add('assigned_user_id', 'فقط مدیر آژانس می‌تواند مشاور مسئول را تعیین کند.');
            }

            $customerId = (int) $this->input('customer_id');
            $customer = Customer::query()->find($customerId);

            // مشاور بدون دسترسی آژانسی نمی‌تواند برای مشتری همکار تقاضا ثبت کند.
            if ($customer !== null && ! $this->user()->can('view', $customer)) {
                $validator->errors()->add('customer_id', 'این مشتری در دسترس شما نیست.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['min_price', 'max_price', 'min_rent', 'max_rent'] as $amountField) {
            $value = Digits::normalizeAmount($this->input($amountField));
            $normalized[$amountField] = ($value === null || $value === '') ? null : $value;
        }

        foreach (['min_area_sqm', 'max_area_sqm'] as $areaField) {
            // جداکنندهٔ اعشار فارسی/عربی پذیرفته می‌شود؛ جداکنندهٔ هزارگان حذف.
            $value = Digits::normalizeDecimal($this->input($areaField));
            $normalized[$areaField] = ($value === null || $value === '') ? null : $value;
        }

        // اجارهٔ ماهانه فقط برای رهن معنا دارد؛ در فروش پاک می‌شود تا داده‌ی
        // بی‌معنا در جدول نماند.
        if ($this->input('deal_type') !== 'rent') {
            $normalized['min_rent'] = null;
            $normalized['max_rent'] = null;
        }

        // فیلدهای سمت سرور هرگز از فرم پذیرفته نمی‌شوند
        $this->request->remove('agency_id');
        $this->request->remove('deleted_at');
        $this->request->remove('status');

        $this->merge($normalized);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'مشتری تقاضا را انتخاب کنید.',
            'customer_id.exists' => 'مشتری انتخاب‌شده در این آژانس پیدا نشد.',
            'listing_section.required' => 'بخش فایلینگ را انتخاب کنید.',
            'listing_section.in' => 'بخش انتخاب‌شده معتبر نیست.',
            'deal_type.required' => 'نوع معامله را انتخاب کنید.',
            'deal_type.in' => 'نوع معاملهٔ انتخاب‌شده معتبر نیست.',
            'property_type.in' => 'نوع ملک انتخاب‌شده معتبر نیست.',
            'min_price.integer' => 'مبلغ بودجه باید عدد صحیح تومان باشد.',
            'max_price.integer' => 'مبلغ بودجه باید عدد صحیح تومان باشد.',
            'min_rent.integer' => 'اجارهٔ ماهانه باید عدد صحیح تومان باشد.',
            'max_rent.integer' => 'اجارهٔ ماهانه باید عدد صحیح تومان باشد.',
            'min_area_sqm.numeric' => 'متراژ باید عدد باشد.',
            'max_area_sqm.numeric' => 'متراژ باید عدد باشد.',
            'assigned_user_id.exists' => 'مشاور انتخاب‌شده در این آژانس وجود ندارد یا غیرفعال است.',
            'notes.max' => 'یادداشت بیش از حد طولانی است (حداکثر ۵٬۰۰۰ کاراکتر).',
            'amenities.max' => 'حداکثر ۵۰ امکان برای هر تقاضا مجاز است.',
            'amenities.*.exists' => 'یکی از امکانات انتخاب‌شده در آژانس شما فعال نیست.',
            'tags.max' => 'حداکثر ۱۰ برچسب برای هر تقاضا مجاز است.',
            'tags.*.exists' => 'یکی از برچسب‌های انتخاب‌شده در آژانس شما فعال نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => 'مشتری',
            'listing_section' => 'بخش فایلینگ',
            'deal_type' => 'نوع معامله',
            'property_type' => 'نوع ملک',
            'min_price' => 'حداقل بودجه',
            'max_price' => 'حداکثر بودجه',
            'min_rent' => 'حداقل اجاره',
            'max_rent' => 'حداکثر اجاره',
            'min_area_sqm' => 'حداقل متراژ',
            'max_area_sqm' => 'حداکثر متراژ',
            'area_name' => 'محدوده',
            'assigned_user_id' => 'مشاور مسئول',
            'notes' => 'یادداشت',
            'amenities' => 'امکانات',
            'tags' => 'برچسب‌ها',
        ];
    }

    private function validateRange(Validator $validator, string $minKey, string $maxKey, string $minLabel, string $maxLabel): void
    {
        $min = $this->input($minKey);
        $max = $this->input($maxKey);

        if ($min === null || $max === null) {
            return;
        }

        if ((float) $min > (float) $max) {
            $validator->errors()->add($maxKey, "{$maxLabel} باید بزرگ‌تر یا مساوی {$minLabel} باشد.");
        }
    }
}
