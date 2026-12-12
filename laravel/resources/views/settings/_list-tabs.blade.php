@php
    $amenityActive = request()->routeIs('settings.amenities.*');
    $tagActive = request()->routeIs('settings.tags.*');
@endphp

<nav class="settings-tabs settings-tabs--sub" aria-label="بخش‌های فهرست‌ها">
    @if ($amenityActive)
        <a class="settings-tabs__link is-active" href="{{ route('settings.amenities.index') }}" aria-current="page">
            <x-icon name="list" :size="18" />
            امکانات
        </a>
    @else
        <a class="settings-tabs__link" href="{{ route('settings.amenities.index') }}">
            <x-icon name="list" :size="18" />
            امکانات
        </a>
    @endif

    @if ($tagActive)
        <a class="settings-tabs__link is-active" href="{{ route('settings.tags.index') }}" aria-current="page">
            <x-icon name="tag" :size="18" />
            برچسب‌ها
        </a>
    @else
        <a class="settings-tabs__link" href="{{ route('settings.tags.index') }}">
            <x-icon name="tag" :size="18" />
            برچسب‌ها
        </a>
    @endif
</nav>
