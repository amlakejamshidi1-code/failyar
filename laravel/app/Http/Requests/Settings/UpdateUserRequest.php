<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');
        $actor = $this->user();

        if (! $target instanceof User || $actor === null) {
            return false;
        }

        // کاربر آژانس دیگر وجود ندارد؛ ۴۰۴ بدون افشای داده.
        if ((int) $target->agency_id !== (int) $actor->agency_id) {
            abort(404);
        }

        return $actor->can('update', $target);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = PhoneNumber::normalize((string) $value);
                    if (! PhoneNumber::isValid($normalized)) {
                        $fail('شمارهٔ موبایل معتبر نیست. نمونهٔ درست: ۰۹۱۲۳۴۵۶۷۸۹');
                    }
                },
                Rule::unique('users', 'phone')->ignore($target->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_MANAGER, User::ROLE_AGENT])],
            'access_scope' => ['nullable', Rule::in([User::ACCESS_OWN, User::ACCESS_AGENCY])],
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->request->remove('agency_id');
        $this->request->remove('deleted_at');

        $name = $this->input('name');
        $this->merge([
            'name' => is_string($name) ? trim((string) preg_replace('/\s+/u', ' ', $name)) : $name,
            'phone' => PhoneNumber::normalize(
                is_string($this->input('phone')) ? $this->input('phone') : null
            ),
        ]);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var User $actor */
            $actor = $this->user();
            /** @var User $target */
            $target = $this->route('user');

            $role = (string) $this->input('role');
            $status = (string) $this->input('status');

            // قفل خود: مدیر نمی‌تواند نقش خودش را عوض کند، دامنهٔ دسترسی‌اش را تغییر دهد یا خودش را غیرفعال کند.
            if ($actor->id === $target->id) {
                if ($role !== User::ROLE_MANAGER) {
                    $validator->errors()->add('role', 'نقش خودتان را نمی‌توانید تغییر دهید.');
                }

                $requestedScope = $this->input('access_scope');

                if ($requestedScope !== null && (string) $requestedScope !== User::ACCESS_AGENCY) {
                    $validator->errors()->add('access_scope', 'دامنهٔ دسترسی خودتان را نمی‌توانید تغییر دهید.');
                }

                if ($status !== User::STATUS_ACTIVE) {
                    $validator->errors()->add('status', 'حساب خودتان را نمی‌توانید غیرفعال کنید.');
                }

                return;
            }

            // قفل آخرین مدیر فعال: نمی‌شود آخرین مدیر را تنزل داد یا غیرفعال کرد.
            $demotingOrDisabling = $target->isManager()
                && ($role !== User::ROLE_MANAGER || $status !== User::STATUS_ACTIVE);

            if ($demotingOrDisabling && $this->activeManagerCount($target) <= 1) {
                $message = 'آژانس باید حداقل یک مدیر فعال داشته باشد.';

                if ($role !== User::ROLE_MANAGER) {
                    $validator->errors()->add('role', $message);
                }

                if ($status !== User::STATUS_ACTIVE) {
                    $validator->errors()->add('status', $message);
                }
            }
        }];
    }

    private function activeManagerCount(User $target): int
    {
        return User::query()
            ->where('agency_id', $target->agency_id)
            ->where('role', User::ROLE_MANAGER)
            ->where('status', User::STATUS_ACTIVE)
            ->count();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام کاربر را وارد کنید.',
            'name.max' => 'نام کاربر حداکثر ۲۵۵ کاراکتر است.',
            'phone.required' => 'شمارهٔ موبایل را وارد کنید.',
            'phone.unique' => 'کاربری با این شماره در سیستم وجود دارد.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'role.required' => 'نقش کاربر را انتخاب کنید.',
            'role.in' => 'نقش انتخاب‌شده معتبر نیست.',
            'access_scope.in' => 'دامنهٔ دسترسی انتخاب‌شده معتبر نیست.',
            'status.required' => 'وضعیت حساب را انتخاب کنید.',
            'status.in' => 'وضعیت انتخاب‌شده معتبر نیست.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام کاربر',
            'phone' => 'شمارهٔ موبایل',
            'password' => 'رمز عبور',
            'role' => 'نقش',
            'access_scope' => 'دامنهٔ دسترسی',
            'status' => 'وضعیت حساب',
        ];
    }
}
