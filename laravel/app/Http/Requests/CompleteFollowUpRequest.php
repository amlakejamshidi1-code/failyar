<?php

namespace App\Http\Requests;

use App\Models\FollowUp;
use Illuminate\Foundation\Http\FormRequest;

class CompleteFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $followUp = $this->route('follow_up');

        return $followUp instanceof FollowUp
            && $this->user()?->can('complete', $followUp) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'result' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'result.required' => 'نتیجهٔ پیگیری را بنویسید تا تکمیل شود.',
            'result.max' => 'متن نتیجه بیش از حد طولانی است (حداکثر ۲٬۰۰۰ کاراکتر).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['result' => 'نتیجهٔ پیگیری'];
    }
}
