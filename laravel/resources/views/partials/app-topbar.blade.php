@php
    $topbarUser = auth()->user();
    $topbarInitial = $topbarUser ? mb_substr($topbarUser->name, 0, 1) : 'م';
@endphp

<header class="app-topbar">
    <button
        class="icon-btn app-topbar__menu"
        type="button"
        data-drawer-open
        aria-controls="app-sidebar"
        aria-expanded="false"
        aria-label="باز کردن منو"
    >
        <x-icon name="menu" />
    </button>

    <div class="app-topbar__actions">
        <label class="topbar-search">
            <x-icon name="search" />
            <span class="sr-only">جست‌وجوی سراسری</span>
            <input
                type="search"
                placeholder="جست‌وجو…"
                disabled
                title="جست‌وجوی سراسری پس از فعال‌شدن ماژول‌ها در دسترس می‌شود"
            >
        </label>

        <button
            class="icon-btn"
            type="button"
            disabled
            title="اعلان‌ها پس از فعال‌شدن در دسترس می‌شوند"
            aria-label="اعلان‌ها (به‌زودی)"
        >
            <x-icon name="bell" />
        </button>

        <button
            class="icon-btn"
            type="button"
            disabled
            title="حالت شب هنوز تعریف نشده است"
            aria-label="حالت شب (به‌زودی)"
        >
            <x-icon name="moon" />
        </button>

        <div class="topbar-user">
            <span class="avatar avatar--square" aria-hidden="true">{{ $topbarInitial }}</span>
            <span class="topbar-user__name">{{ $topbarUser?->name }}</span>
        </div>
    </div>
</header>
