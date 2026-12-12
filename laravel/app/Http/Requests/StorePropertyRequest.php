<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Support\Digits;
use App\Support\PhoneNumber;
use App\Support\PropertyOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Property::class) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $agencyId = (int) $this->user()->agency_id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'listing_section' => ['required', Rule::in(PropertyOptions::listingSectionKeys())],
            'property_type' => ['required', Rule::in(PropertyOptions::propertyTypeKeys())],
            'deal_type' => ['required', Rule::in(PropertyOptions::dealTypeKeys())],
            'area_name' => ['required', 'string', 'max:100'],
            'area_sqm' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'rooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:200'],
            'total_floors' => ['nullable', 'integer', 'min:0', 'max:200'],
            'build_year' => ['nullable', 'integer', 'between:1300,1410'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'max:1000000000000000'],
            'deposit_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000000000'],
            'monthly_rent' => ['nullable', 'integer', 'min:0', 'max:1000000000000000'],
            'address' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneNumber::isValid((string) $value)) {
                        $fail('شمارهٔ تماس مالک معتبر نیست. نمونهٔ درست: ۰۹۱۲۳۴۵۶۷۸۹');
                    }
                },
            ],
            'assigned_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('agency_id', $agencyId),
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
            'image_order' => ['nullable', 'array', 'max:10'],
            'image_order.*' => ['string', 'max:80'],
            'removed_images' => ['nullable', 'array', 'max:10'],
            'removed_images.*' => ['integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('deal_type') === 'sale') {
                if ((int) $this->input('sale_price') <= 0) {
                    $validator->errors()->add('sale_price', 'برای فایل فروش، قیمت فروش الزامی و بزرگ‌تر از صفر است.');
                }
            }

            if ($this->input('deal_type') === 'rent') {
                $deposit = (int) ($this->input('deposit_amount') ?? 0);
                $rent = (int) ($this->input('monthly_rent') ?? 0);

                if ($deposit <= 0 && $rent <= 0) {
                    $validator->errors()->add('deposit_amount', 'حداقل یکی از ودیعه یا اجارهٔ ماهانه باید بزرگ‌تر از صفر باشد.');
                }
            }

            $floor = $this->input('floor');
            $totalFloors = $this->input('total_floors');

            if ($floor !== null && $floor !== '' && $totalFloors !== null && $totalFloors !== ''
                && (int) $floor > (int) $totalFloors) {
                $validator->errors()->add('floor', 'طبقه نمی‌تواند از تعداد کل طبقات بیشتر باشد.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['sale_price', 'deposit_amount', 'monthly_rent'] as $field) {
            $normalized[$field] = Digits::normalizeAmount($this->input($field));
        }

        $normalized['area_sqm'] = Digits::normalizeDecimal($this->input('area_sqm'));

        foreach (['rooms', 'floor', 'total_floors', 'build_year'] as $field) {
            $value = $this->input($field);
            $normalized[$field] = is_string($value) ? (Digits::normalizeAmount($value) ?? null) : $value;
        }

        $normalized['owner_phone'] = PhoneNumber::normalize(
            is_string($this->input('owner_phone')) ? $this->input('owner_phone') : null
        );

        $this->merge($normalized);

        // فیلدهای سمت سرور هرگز از فرم پذیرفته نمی‌شوند.
        $this->request->remove('code');
        $this->request->remove('status');
        $this->request->remove('agency_id');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'عنوان ملک را وارد کنید.',
            'listing_section.required' => 'بخش فایلینگ را انتخاب کنید.',
            'listing_section.in' => 'بخش فایلینگ انتخاب‌شده معتبر نیست.',
            'property_type.required' => 'نوع ملک را انتخاب کنید.',
            'property_type.in' => 'نوع ملک انتخاب‌شده معتبر نیست.',
            'deal_type.required' => 'نوع معامله را انتخاب کنید.',
            'deal_type.in' => 'نوع معامله انتخاب‌شده معتبر نیست.',
            'area_name.required' => 'محدودهٔ ملک را وارد کنید.',
            'area_sqm.required' => 'متراژ ملک را وارد کنید.',
            'area_sqm.numeric' => 'متراژ باید عدد باشد.',
            'area_sqm.gt' => 'متراژ باید بزرگ‌تر از صفر باشد.',
            'rooms.integer' => 'تعداد اتاق باید عدد صحیح باشد.',
            'rooms.min' => 'تعداد اتاق نمی‌تواند منفی باشد.',
            'floor.integer' => 'طبقه باید عدد صحیح باشد.',
            'total_floors.integer' => 'تعداد کل طبقات باید عدد صحیح باشد.',
            'build_year.between' => 'سال ساخت باید بین ۱۳۰۰ تا ۱۴۱۰ باشد.',
            'sale_price.integer' => 'قیمت فروش باید عدد صحیح به تومان باشد.',
            'sale_price.min' => 'مبلغ نمی‌تواند منفی باشد.',
            'deposit_amount.min' => 'ودیعه نمی‌تواند منفی باشد.',
            'monthly_rent.min' => 'اجاره نمی‌تواند منفی باشد.',
            'owner_name.required' => 'نام مالک را وارد کنید.',
            'owner_phone.required' => 'شمارهٔ تماس مالک را وارد کنید.',
            'assigned_user_id.exists' => 'مشاور انتخاب‌شده در این آژانس وجود ندارد.',
            'description.max' => 'توضیحات بیش از حد طولانی است (حداکثر ۵٬۰۰۰ کاراکتر).',
            'amenities.array' => 'فهرست امکانات معتبر نیست.',
            'amenities.max' => 'حداکثر ۵۰ امکان برای هر ملک مجاز است.',
            'amenities.*.integer' => 'شناسهٔ امکان معتبر نیست.',
            'amenities.*.exists' => 'یکی از امکانات انتخاب‌شده در آژانس شما فعال نیست.',
            'tags.array' => 'فهرست برچسب‌ها معتبر نیست.',
            'tags.max' => 'حداکثر ۱۰ برچسب برای هر ملک مجاز است.',
            'tags.*.integer' => 'شناسهٔ برچسب معتبر نیست.',
            'tags.*.exists' => 'یکی از برچسب‌های انتخاب‌شده در آژانس شما فعال نیست.',
            'image_order.max' => 'حداکثر ۱۰ تصویر برای هر ملک مجاز است.',
            'image_order.*.string' => 'ترتیب تصاویر معتبر نیست.',
            'removed_images.*.integer' => 'شناسهٔ تصویر برای حذف معتبر نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'عنوان ملک',
            'listing_section' => 'بخش فایلینگ',
            'property_type' => 'نوع ملک',
            'deal_type' => 'نوع معامله',
            'area_name' => 'محدوده',
            'area_sqm' => 'متراژ',
            'rooms' => 'تعداد اتاق',
            'floor' => 'طبقه',
            'total_floors' => 'تعداد کل طبقات',
            'build_year' => 'سال ساخت',
            'sale_price' => 'قیمت فروش',
            'deposit_amount' => 'ودیعه',
            'monthly_rent' => 'اجارهٔ ماهانه',
            'address' => 'نشانی',
            'description' => 'توضیحات',
            'owner_name' => 'نام مالک',
            'owner_phone' => 'شمارهٔ تماس مالک',
            'assigned_user_id' => 'مشاور مسئول',
            'amenities' => 'امکانات',
            'tags' => 'برچسب‌ها',
            'image_order' => 'ترتیب تصاویر',
        ];
    }
}
