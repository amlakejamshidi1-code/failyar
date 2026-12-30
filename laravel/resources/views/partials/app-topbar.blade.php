@php
    $topbarUser = auth()->user();
    $topbarInitial = $topbarUser ? mb_substr($topbarUser->name, 0, 1) : 'م';
    $unreadCount = $topbarUser
        ? \App\Models\Notification::query()->where('user_id', $topbarUser->id)->unread()->count()
        : 0;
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

        <div
            class="notification-bell"
            data-notification-bell
            data-notifications-url="{{ route('notifications.latest') }}"
            data-notification-read-url="{{ url('/notifications/__ID__/read') }}"
            data-notification-read-all-url="{{ route('notifications.read-all') }}"
        >
            <button
                class="icon-btn notification-bell__trigger"
                type="button"
                data-notification-toggle
                aria-haspopup="true"
                aria-expanded="false"
                aria-controls="notification-panel"
                aria-label="{{ $unreadCount > 0 ? 'اعلان‌ها، ' . $unreadCount . ' ناخوانده' : 'اعلان‌ها' }}"
            >
                <x-icon name="bell" />
                <span
                    class="notification-bell__badge"
                    data-notification-badge
                    @if ($unreadCount === 0) hidden @endif
                >{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            </button>

            <div
                class="notification-panel"
                id="notification-panel"
                role="menu"
                aria-label="اعلان‌ها"
                data-notification-panel
                hidden
            >
                <div class="notification-panel__head">
                    <span class="notification-panel__title">اعلان‌ها</span>
                    <button
                        class="notification-panel__action"
                        type="button"
                        data-notification-read-all
                    >خواندن همه</button>
                </div>

                <div class="notification-panel__list" data-notification-list>
                    <p class="notification-panel__empty">در حال بارگذاری…</p>
                </div>

                <a class="notification-panel__footer" href="{{ route('notifications.index') }}">همهٔ اعلان‌ها</a>
            </div>
        </div>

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