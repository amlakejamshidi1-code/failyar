<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | فایلیار</title>
    <link rel="preload" href="{{ \App\Support\Assets::url('fonts/IRANYekan-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/app.css') }}">
</head>
<body>
<main class="auth-page">
    <div class="auth-shell auth-shell--single">

        <section class="auth-panel" aria-labelledby="auth-title">
            <div class="auth-panel__inner">

                <div class="auth-brand-row">
                    <span class="auth-brand__mark" aria-hidden="true">ف</span>
                    <span>
                        <span class="auth-brand__name">فایلیار<span class="auth-brand__latin" dir="ltr">Failyar</span></span>
                        <span class="auth-brand__tagline">پنل مدیریت آژانس</span>
                    </span>
                </div>

                <h1 class="auth-title" id="auth-title">@yield('heading')</h1>
                <p class="auth-subtitle">@yield('subheading')</p>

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

                @yield('content')

                <p class="auth-footer">
                    <a class="link-muted" href="{{ route('login') }}">بازگشت به صفحهٔ ورود</a>
                </p>
            </div>
        </section>

    </div>
</main>
@stack('scripts')
</body>
</html>
