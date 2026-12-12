@php
    $agencyActive = request()->routeIs('settings.agency.*');
    $listsActive = request()->routeIs('settings.amenities.*', 'settings.tags.*');
    $usersActive = request()->routeIs('settings.users.*');
@endphp

<nav class="settings-tabs" aria-label="بخش‌های تنظیمات">
    @if ($agencyActive)
        <a class="settings-tabs__link is-active" href="{{ route('settings.agency.edit') }}" aria-current="page">
            <x-icon name="building" :size="18" />
            آژانس
        </a>
    @else
        <a class="settings-tabs__link" href="{{ route('settings.agency.edit') }}">
            <x-icon name="building" :size="18" />
            آژانس
        </a>
    @endif

    @if ($listsActive)
        <a class="settings-tabs__link is-active" href="{{ route('settings.amenities.index') }}" aria-current="page">
            <x-icon name="list" :size="18" />
            فهرست‌ها
        </a>
    @else
        <a class="settings-tabs__link" href="{{ route('settings.amenities.index') }}">
            <x-icon name="list" :size="18" />
            فهرست‌ها
        </a>
    @endif

    @if ($usersActive)
        <a class="settings-tabs__link is-active" href="{{ route('settings.users.index') }}" aria-current="page">
            <x-icon name="users" :size="18" />
            کاربران و نقش‌ها
        </a>
    @else
        <a class="settings-tabs__link" href="{{ route('settings.users.index') }}">
            <x-icon name="users" :size="18" />
            کاربران و نقش‌ها
        </a>
    @endif
</nav>
