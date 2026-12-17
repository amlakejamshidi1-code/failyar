@extends('layouts.auth')

@section('title', 'رمز عبور تازه')
@section('heading', 'رمز عبور تازه')
@section('subheading', 'کد پیامکی تأیید شد. حالا رمز تازه‌تان را انتخاب کنید.')

@section('content')
    <p class="auth-note auth-note--start">
        شمارهٔ حساب: <bdi dir="ltr">{{ \App\Support\Digits::toPersian($phone) }}</bdi>
    </p>

    <form method="POST" action="{{ route('password.update') }}" novalidate data-password-reset-form>
        @csrf

        <div class="form-group">
            <label class="form-label" for="new-password">
                رمز جدید <span class="form-label__required" aria-hidden="true">*</span>
            </label>
            <div class="field @error('password') field--invalid @enderror">
                <span class="field__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="10" width="16" height="10" rx="2"></rect>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                    </svg>
                </span>
                <input
                    class="form-input ltr"
                    id="new-password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    dir="ltr"
                    required
                    autofocus
                >
                <button
                    class="field__action"
                    type="button"
                    aria-label="نمایش رمز عبور"
                    aria-pressed="false"
                    data-toggle-password
                >
                    <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12z"></path>
                        <circle cx="12" cy="12" r="2.6"></circle>
                    </svg>
                    <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3l18 18"></path>
                        <path d="M10.6 6.2A9.7 9.7 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-2.6 3.4"></path>
                        <path d="M6.3 7.9A17 17 0 0 0 2 12s3.6 6 10 6a9.8 9.8 0 0 0 4.1-.9"></path>
                        <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                    </svg>
                </button>
            </div>
            <span class="form-hint">حداقل ۸ کاراکتر.</span>
        </div>

        <div class="form-group">
            <label class="form-label" for="new-password-confirmation">
                تکرار رمز جدید <span class="form-label__required" aria-hidden="true">*</span>
            </label>
            <div class="field @error('password_confirmation') field--invalid @enderror">
                <input
                    class="form-input ltr"
                    id="new-password-confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    dir="ltr"
                    required
                >
            </div>
        </div>

        <button class="btn btn--primary" type="submit" data-password-reset-button>
            ثبت رمز تازه
        </button>
    </form>

    <p class="auth-note">
        با ثبت رمز تازه، همهٔ دستگاه‌هایی که از حساب شما باز مانده‌اند بیرون می‌آیند.
    </p>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/reset.js') }}" defer></script>
@endpush
