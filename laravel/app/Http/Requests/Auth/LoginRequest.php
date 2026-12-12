<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'remember' => $this->boolean('remember'),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'phone.regex' => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'password.required' => 'رمز عبور را وارد کنید.',
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $phone = (string) $this->string('phone');
        $password = (string) $this->string('password');

        $user = User::query()->where('phone', $phone)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            $this->failWithGenericMessage();
        }

        if (! $user->isActive() || ! $user->agency?->isActive()) {
            $this->recordFailure();

            throw ValidationException::withMessages([
                'phone' => 'حساب کاربری یا آژانس شما غیرفعال است. با مدیر آژانس تماس بگیرید.',
            ]);
        }

        if (! Auth::attempt(['phone' => $phone, 'password' => $password], $this->boolean('remember'))) {
            $this->failWithGenericMessage();
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'phone' => 'تعداد تلاش‌های ورود بیش از حد مجاز است. لطفاً پس از '.$seconds.' ثانیه دوباره تلاش کنید.',
        ]);
    }

    private function recordFailure(): void
    {
        RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
    }

    /**
     * @throws ValidationException
     */
    private function failWithGenericMessage(): never
    {
        $this->recordFailure();

        throw ValidationException::withMessages([
            'phone' => 'شماره موبایل یا رمز عبور نادرست است.',
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->string('phone'))).'|'.$this->ip();
    }
}
