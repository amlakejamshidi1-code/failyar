@extends('layouts.auth')

@section('title', 'بازیابی رمز عبور')
@section('heading', 'بازیابی رمز عبور')
@section('subheading', 'شماره موبایلی که با آن وارد می‌شوید را بزنید؛ کد بازیابی پیامک می‌شود.')

@section('content')
    <form method="POST" action="{{ route('password.send') }}" novalidate data-reset-send-form>
        @csrf

        <div class="form-group">
            <label class="form-label" for="reset-mobile">
                شماره موبایل <span class="form-label__required" aria-hidden="true">*</span>
            </label>
            <div class="field @error('phone') field--invalid @enderror">
                <input
                    class="form-input ltr"
                    id="reset-mobile"
                    name="phone"
                    type="tel"
                    inputmode="numeric"
                    autocomplete="tel"
                    maxlength="11"
                    placeholder="09xxxxxxxxx"
                    dir="ltr"
                    value="{{ old('phone', $phone) }}"
                    required
                >
                <span class="field__prefix">+98 ایران</span>
            </div>
        </div>

        <button class="btn btn--primary" type="submit" data-reset-send-button>
            دریافت کد بازیابی
        </button>
    </form>

    @if ($phone)
        {{-- مرحلهٔ دوم فقط بعد از ارسال کد دیده می‌شود؛ تا آن موقع فیلد کد
             بی‌معنی است و کاربر را گیج می‌کند. --}}
        <form method="POST" action="{{ route('password.verify') }}" novalidate data-reset-verify-form>
            @csrf

            <div class="form-group">
                <label class="form-label" for="reset-code">
                    کد ۶ رقمی پیامک‌شده <span class="form-label__required" aria-hidden="true">*</span>
                </label>
                <div class="field @error('code') field--invalid @enderror">
                    <input
                        class="form-input ltr otp-code-input"
                        id="reset-code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        placeholder="- - - - - -"
                        dir="ltr"
                        required
                        @unless ($errors->has('phone')) autofocus @endunless
                    >
                </div>
                <span class="form-hint">کد تا ۲ دقیقه معتبر است.</span>
            </div>

            <input type="hidden" name="phone" value="{{ old('phone', $phone) }}">

            <button class="btn btn--primary" type="submit" data-reset-verify-button>
                تأیید کد
            </button>
        </form>
    @endif

    <p class="auth-note">
        پیامکی نرسید؟ شماره را دوباره بزنید و «دریافت کد بازیابی» را بفشارید.
    </p>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/reset.js') }}" defer></script>
@endpush
