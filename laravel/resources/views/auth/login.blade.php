<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ورود | فایلیار</title>
    <link rel="preload" href="{{ \App\Support\Assets::url('fonts/IRANYekan-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/app.css') }}">
</head>
<body>
<main class="auth-page">
    <div class="auth-shell">

        {{-- ستون فرم (در RTL سمت راست) --}}
        <section class="auth-panel" aria-labelledby="auth-title">
            <div class="auth-panel__inner">

                <div class="auth-brand-row">
                    <span class="auth-brand__mark" aria-hidden="true">ف</span>
                    <span>
                        <span class="auth-brand__name">فایلیار<span class="auth-brand__latin" dir="ltr">Failyar</span></span>
                        <span class="auth-brand__tagline">پنل مدیریت آژانس</span>
                    </span>
                </div>

                <h1 class="auth-title" id="auth-title">خوش آمدید</h1>
                <p class="auth-subtitle">برای ادامه، وارد حساب کاربری خود شوید.</p>

                @if (session('status'))
                    <div class="auth-alert auth-alert--success" role="status">
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="auth-alert" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" novalidate data-login-form>
                    @csrf

                    <div class="form-group">
                        <label class="form-label" for="mobile">
                            شماره موبایل <span class="form-label__required" aria-hidden="true">*</span>
                        </label>
                        <div class="field @error('phone') field--invalid @enderror">
                            <input
                                class="form-input ltr"
                                id="mobile"
                                name="phone"
                                type="tel"
                                inputmode="numeric"
                                autocomplete="username"
                                maxlength="11"
                                placeholder="09xxxxxxxxx"
                                dir="ltr"
                                value="{{ old('phone') }}"
                                aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                                required
                            >
                            <span class="field__prefix">+98 ایران</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">
                            رمز عبور <span class="form-label__required" aria-hidden="true">*</span>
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
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                dir="ltr"
                                required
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
                    </div>

                    <div class="form-row">
                        <label class="checkbox">
                            {{-- input مخفی: چک‌باکس تیک‌نخورده هیچ مقداری نمی‌فرستد، پس بدون این
                                 خط، تیک پیش‌فرض بعد از خطای اعتبارسنجی دوباره روشن می‌شد. --}}
                            <input type="hidden" name="remember" value="0">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember', '1') === '1')>
                            مرا به خاطر بسپار
                        </label>
                        <a class="link-muted" href="{{ route('password.request') }}">رمز عبور را فراموش کرده‌اید؟</a>
                    </div>

                    <button class="btn btn--primary" type="submit" data-submit-button>
                        ورود به پنل
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5"></path>
                            <path d="M11 18l-6-6 6-6"></path>
                        </svg>
                    </button>
                </form>

                <div class="auth-divider">یا</div>

                <button
                    class="btn btn--secondary"
                    type="button"
                    data-otp-open
                    aria-expanded="false"
                    aria-controls="otp-panel"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="16" rx="3"></rect>
                        <path d="M9 9h6v6H9z"></path>
                    </svg>
                    ورود با رمز یکبار مصرف
                </button>

                {{-- ورود با کد پیامکی — فاز B. بیرون از فرم رمز، چون فرم تودرتو در HTML مجاز نیست. --}}
                <section class="otp-panel" id="otp-panel" data-otp-panel hidden aria-label="ورود با کد پیامکی">
                    <form method="POST" action="{{ route('login.otp.send') }}" novalidate data-otp-send-form>
                        @csrf

                        <div class="form-group">
                            <label class="form-label" for="otp-mobile">
                                شماره موبایل <span class="form-label__required" aria-hidden="true">*</span>
                            </label>
                            <div class="field @error('phone') field--invalid @enderror">
                                <input
                                    class="form-input ltr"
                                    id="otp-mobile"
                                    name="phone"
                                    type="tel"
                                    inputmode="numeric"
                                    autocomplete="tel"
                                    maxlength="11"
                                    placeholder="09xxxxxxxxx"
                                    dir="ltr"
                                    value="{{ old('phone', session('otp_phone')) }}"
                                    required
                                >
                                <span class="field__prefix">+98 ایران</span>
                            </div>
                        </div>

                        <button class="btn btn--primary" type="submit" data-otp-send-button>
                            دریافت کد ورود
                        </button>
                    </form>

                    <form method="POST" action="{{ route('login.otp.verify') }}" novalidate data-otp-verify-form>
                        @csrf

                        <div class="form-group">
                            <label class="form-label" for="otp-code">
                                کد ۶ رقمی پیامک‌شده <span class="form-label__required" aria-hidden="true">*</span>
                            </label>
                            <div class="field @error('code') field--invalid @enderror">
                                <input
                                    class="form-input ltr otp-code-input"
                                    id="otp-code"
                                    name="code"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    maxlength="6"
                                    placeholder="- - - - - -"
                                    dir="ltr"
                                    required
                                >
                            </div>
                            <span class="form-hint">کد تا ۲ دقیقه معتبر است.</span>
                        </div>

                        <input type="hidden" name="phone" value="{{ old('phone', session('otp_phone')) }}" data-otp-verify-phone>

                        <button class="btn btn--primary" type="submit" data-otp-verify-button>
                            ورود با کد
                        </button>
                    </form>

                    <p class="auth-note">
                        کد نرسید؟
                        <button class="link-muted otp-resend" type="button" data-otp-resend-button>
                            ارسال دوباره
                        </button>
                    </p>
                </section>

                <p class="auth-footer">
                    حساب کاربری ندارید؟ <strong>با مدیر آژانس خود تماس بگیرید.</strong>
                </p>
            </div>
        </section>

        {{-- پنل برند (فقط دسکتاپ) — بدون داده نمونه --}}
        <aside class="auth-showcase" aria-label="معرفی سامانه">
            <span class="auth-showcase__chip">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"></path>
                    <path d="M9.5 12l1.8 1.8L15 10"></path>
                </svg>
                امن و بهینه برای هر آژانس
            </span>

            <p class="auth-showcase__title">
                همه فایل‌ها، مشتریان و پیگیری‌هایتان؛ در یک پنل سریع و یکپارچه.
            </p>

            <ul class="auth-showcase__features">
                <li class="auth-feature">
                    <span class="auth-feature__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                            <circle cx="9" cy="10" r="1.6"></circle>
                            <path d="M4 17l5-4 4 3 3-2 4 3"></path>
                        </svg>
                    </span>
                    <div>
                        <p class="auth-feature__title">مدیریت فایل و تصاویر ملک</p>
                        <p class="auth-feature__text">تصاویر به‌صورت خودکار فشرده و WebP می‌شوند.</p>
                    </div>
                </li>
                <li class="auth-feature">
                    <span class="auth-feature__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 7h8"></path>
                            <path d="M8 4v6"></path>
                            <path d="M14 17h6"></path>
                            <path d="M17 14v6"></path>
                            <path d="M14 7l6 0"></path>
                        </svg>
                    </span>
                    <div>
                        <p class="auth-feature__title">تطبیق ملک با تقاضا</p>
                        <p class="auth-feature__text">پیشنهاد گزینه‌های مطابق بودجه و محدوده.</p>
                    </div>
                </li>
                <li class="auth-feature">
                    <span class="auth-feature__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="5" width="16" height="15" rx="2"></rect>
                            <path d="M8 3v4"></path>
                            <path d="M16 3v4"></path>
                            <path d="M4 10h16"></path>
                        </svg>
                    </span>
                    <div>
                        <p class="auth-feature__title">پیگیری و تقویم</p>
                        <p class="auth-feature__text">تماس‌ها و بازدیدها را از دست ندهید.</p>
                    </div>
                </li>
            </ul>

            <div class="auth-preview" aria-hidden="true">
                <span class="auth-preview__thumb">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 11l8-7 8 7"></path>
                        <path d="M6 10v9h12v-9"></path>
                        <path d="M10 19v-5h4v5"></path>
                    </svg>
                </span>
                <span class="auth-preview__bars">
                    <span class="auth-preview__bar"></span>
                    <span class="auth-preview__bar auth-preview__bar--short"></span>
                </span>
            </div>

            <p class="auth-showcase__closing">
                سرعت ثبت فایل و پیدا کردن مشتری مناسب، چند برابر شده.
            </p>
        </aside>

    </div>
</main>

<script src="{{ \App\Support\Assets::url('js/login.js') }}" defer></script>
</body>
</html>
