@php
    $navUser = auth()->user();
    $appNavigation = $appNavigation ?? \App\Support\Navigation::groups($navUser);
    $agencyName = $navUser?->agency?->name ?: 'فایلیار';
    $agencyInitial = mb_substr($agencyName, 0, 1);
    $userInitial = $navUser ? mb_substr($navUser->name, 0, 1) : 'م';
@endphp

<aside class="app-sidebar" id="app-sidebar" aria-label="نوار کناری">
    <div class="app-sidebar__head">
        <a class="app-brand" href="{{ route('dashboard') }}">
            <span class="app-brand__mark" aria-hidden="true">{{ $agencyInitial }}</span>
            <span class="app-brand__text">
                <span class="app-brand__name">{{ $agencyName }}</span>
                <span class="app-brand__tagline">CRM املاک</span>
            </span>
        </a>
    </div>

    <nav class="app-nav" aria-label="ناوبری اصلی">
        @foreach ($appNavigation as $group)
            <div class="app-nav__group">
                @if ($group['label'])
                    <p class="app-nav__label">{{ $group['label'] }}</p>
                @endif

                <ul class="app-nav__list">
                    @foreach ($group['items'] as $item)
                        @php($isActive = $item['enabled'] && ($item['match'] ?? $item['route']) && request()->routeIs($item['match'] ?? $item['route']))
                        <li>
                            @if ($isActive)
                                <a
                                    class="app-nav__link is-active"
                                    href="{{ route($item['route']) }}"
                                    aria-current="page"
                                >
                                    <x-icon :name="$item['icon']" />
                                    <span class="app-nav__text">{{ $item['label'] }}</span>
                                </a>
                            @elseif ($item['enabled'] && $item['route'])
                                <a class="app-nav__link" href="{{ route($item['route']) }}">
                                    <x-icon :name="$item['icon']" />
                                    <span class="app-nav__text">{{ $item['label'] }}</span>
                                </a>
                            @else
                                <span class="app-nav__link is-disabled" aria-disabled="true" title="به‌زودی">
                                    <x-icon :name="$item['icon']" />
                                    <span class="app-nav__text">{{ $item['label'] }}</span>
                                    <span class="sr-only">(به‌زودی)</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="app-sidebar__footer">
        <div class="app-user" title="{{ $navUser?->name }}">
            <span class="avatar" aria-hidden="true">{{ $userInitial }}</span>
            <span class="app-user__text">
                <strong class="app-user__name">{{ $navUser?->name }}</strong>
                <span class="app-user__role">{{ $navUser?->roleLabel() }}</span>
            </span>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="sidebar-logout" type="submit">
                <x-icon name="logout" />
                <span class="app-nav__text">خروج از حساب</span>
            </button>
        </form>

        <button
            class="sidebar-toggle"
            type="button"
            data-sidebar-toggle
            aria-controls="app-sidebar"
            aria-expanded="true"
        >
            <span class="sidebar-toggle__icon sidebar-toggle__icon--open" aria-hidden="true"><x-icon name="chevrons-right" /></span>
            <span class="sidebar-toggle__icon sidebar-toggle__icon--collapsed" aria-hidden="true"><x-icon name="chevrons-left" /></span>
            <span class="sidebar-toggle__label" data-sidebar-toggle-label>جمع کردن</span>
        </button>
    </div>
</aside>
