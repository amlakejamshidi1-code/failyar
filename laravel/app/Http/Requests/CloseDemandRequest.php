<?php

namespace App\Http\Requests;

use App\Support\DemandOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * اعتبارسنجی بستن تقاضا و تغییر دلیل بستن (تصمیم ۵۹).
 *
 * دلیل بستن اجباری و از فهرست ثابت است؛ گزینهٔ «سایر» توضیح متنی اجباری دارد.
 * مجوز همان `DemandPolicy::close` است و مجوز تازه‌ای ساخته نمی‌شود.
 */
class CloseDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('close', $this->route('demand')) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'close_reason' => ['required', 'string', Rule::in(DemandOptions::closeReasonKeys())],
            'close_note' => ['nullable', 'string', 'max:1000'],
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

            $note = trim((string) $this->input('close_note', ''));

            if ($this->input('close_reason') === DemandOptions::CLOSE_REASON_OTHER && $note === '') {
                $validator->errors()->add('close_note', 'برای گزینهٔ سایر، توضیح دلیل را بنویسید.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        // فیلدهای سمت سرور هرگز از فرم بستن پذیرفته نمی‌شوند.
        $this->request->remove('agency_id');
        $this->request->remove('status');
        $this->request->remove('deleted_at');

        // توضیح فقط فاصله، خالی حساب می‌شود تا «سایر» بی‌توضیح رد شود.
        $note = $this->input('close_note');

        if (is_string($note)) {
            $note = trim($note);
            $this->merge(['close_note' => $note === '' ? null : $note]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'close_reason.required' => 'دلیل بستن تقاضا را انتخاب کنید.',
            'close_reason.string' => 'دلیل بستن تقاضا را انتخاب کنید.',
            'close_reason.in' => 'دلیل بستن انتخاب‌شده معتبر نیست.',
            'close_note.string' => 'توضیح دلیل بستن باید متن باشد.',
            'close_note.max' => 'توضیح دلیل بستن بیش از حد طولانی است (حداکثر ۱٬۰۰۰ کاراکتر).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'close_reason' => 'دلیل بستن',
            'close_note' => 'توضیح دلیل بستن',
        ];
    }
}
