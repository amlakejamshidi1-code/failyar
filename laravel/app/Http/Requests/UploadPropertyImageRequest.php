<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadPropertyImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image' => [
                'required',
                'file',
                'max:3072',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:min_width=200,min_height=200,max_width=12000,max_height=12000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'تصویری انتخاب نشده است.',
            'image.file' => 'فایل ارسالی معتبر نیست.',
            'image.max' => 'حجم هر تصویر نباید بیشتر از ۳ مگابایت باشد.',
            'image.image' => 'فایل ارسالی تصویر معتبری نیست.',
            'image.mimes' => 'فقط تصویر JPG، PNG یا WebP مجاز است.',
            'image.uploaded' => 'بارگذاری تصویر ناموفق بود؛ دوباره تلاش کنید.',
            'image.dimensions' => 'ابعاد تصویر باید بین ۲۰۰ تا ۱۲٬۰۰۰ پیکسل باشد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'image' => 'تصویر',
        ];
    }
}
