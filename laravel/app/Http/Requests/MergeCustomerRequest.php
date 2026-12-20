<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * اعتبارسنجی ادغام کامل دو مشتری (TASK-018، تصمیم ۵۵).
 *
 * رکورد جاری از مسیر می‌آید؛ رکورد دوم از فیلد `other_customer_id`. هر دو
 * باید فعال و در دسترس کاربر باشند. مقدار `name_source` فقط نام یکی از دو
 * رکورد را انتخاب می‌کند، نه متن آزاد؛ تا کاربر نتواند نام دلخواه جا بزند.
 */
class MergeCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer
            && $this->user()?->can('update', $customer) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $agencyId = (int) $this->user()->agency_id;

        return [
            // عمداً Rule::exists نیست: رکورد آژانس دیگر یا آرشیوشده باید ۴۰۴ بدهد
            // (بدون افشای وجود)، نه خطای اعتبارسنجی. کنترلر با findOrFail و
            // اسکوپ آژانس/حذف نرم آن را برمی‌گرداند.
            'other_customer_id' => ['required', 'integer'],
            'survivor' => ['required', Rule::in(['current', 'other'])],
            'name_source' => ['required', Rule::in(['current', 'other'])],
            'assigned_user_id' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($agencyId): void {
                    if ($value === null || $value === 'keep' || $value === 'none') {
                        return;
                    }

                    if (! ctype_digit((string) $value)) {
                        $fail('مشاور انتخاب‌شده معتبر نیست.');

                        return;
                    }

                    $exists = User::query()
                        ->whereKey((int) $value)
                        ->where('agency_id', $agencyId)
                        ->where('status', User::STATUS_ACTIVE)
                        ->exists();

                    if (! $exists) {
                        $fail('مشاور انتخاب‌شده در این آژانس وجود ندارد یا غیرفعال است.');
                    }
                },
            ],
            'confirm' => ['accepted'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $current = $this->route('customer');

            if ($current instanceof Customer
                && (int) $this->input('other_customer_id') === (int) $current->id) {
                $validator->errors()->add('other_customer_id', 'ادغام یک مشتری با خودش ممکن نیست.');
            }

            if ($this->filled('assigned_user_id')
                && ! in_array($this->input('assigned_user_id'), ['keep', 'none'], true)
                && ! $this->user()->isManager()) {
                $validator->errors()->add('assigned_user_id', 'فقط مدیر آژانس می‌تواند مشاور مسئول را تعیین کند.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'other_customer_id.required' => 'مشتری دوم را برای ادغام انتخاب کنید.',
            'other_customer_id.integer' => 'مشتری انتخاب‌شده معتبر نیست.',
            'survivor.required' => 'مشخص کنید کدام رکورد ماندگار باشد.',
            'survivor.in' => 'انتخاب رکورد ماندگار معتبر نیست.',
            'name_source.required' => 'نام رکورد ماندگار را انتخاب کنید.',
            'name_source.in' => 'انتخاب نام معتبر نیست.',
            'assigned_user_id.exists' => 'مشاور انتخاب‌شده در این آژانس وجود ندارد یا غیرفعال است.',
            'confirm.accepted' => 'برای ادغام، تأیید آرشیوشدن رکورد دوم لازم است.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'other_customer_id' => 'مشتری دوم',
            'survivor' => 'رکورد ماندگار',
            'name_source' => 'نام رکورد ماندگار',
            'assigned_user_id' => 'مشاور مسئول',
            'confirm' => 'تأیید ادغام',
        ];
    }
}
