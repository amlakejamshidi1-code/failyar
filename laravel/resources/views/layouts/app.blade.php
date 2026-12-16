<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'داشبورد') | فایلیار</title>
    <link rel="preload" href="{{ \App\Support\Assets::url('fonts/IRANYekan-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/app.css') }}">
    <script>
        (function () {
            try {
                var stored = window.localStorage.getItem('crm.sidebar.collapsed');
                var compact = window.matchMedia('(max-width: 1023px)').matches;

                if (stored === '1' || (stored === null && compact)) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (error) {
                /* دسترسی به localStorage ممکن نیست؛ منو باز می‌ماند. */
            }
        })();
    </script>
</head>
<body class="app-body">
    <a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

    <div class="app-shell" id="app-shell">
        @include('partials.app-sidebar')

        <div class="app-scrim" data-drawer-close hidden></div>

        <div class="app-main">
            @include('partials.app-topbar')

            <main class="app-content" id="main-content" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ \App\Support\Assets::url('js/app-shell.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
