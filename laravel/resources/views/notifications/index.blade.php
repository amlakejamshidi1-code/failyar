@extends('layouts.app')

@section('title', 'اعلان‌ها')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">اعلان‌ها</h1>
            <p class="page-subtitle">اعلان‌های درون‌برنامه‌ای شما؛ با باز کردن هر اعلان، خوانده‌شده علامت می‌خورد.</p>
        </div>

        @if ($notifications->isNotEmpty() && $notifications->contains(fn ($item) => ! $item->isRead()))
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn btn--secondary" type="submit">
                    <x-icon name="check" />
                    خواندن همه
                </button>
            </form>
        @endif
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @if ($notifications->isEmpty())
        <div class="empty-panel">
            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="bell" :size="28" /></span>
            <p class="empty-panel__title">اعلانی ندارید.</p>
            <p class="empty-panel__text">وقتی ملک تازه‌ای با تقاضای شما هم‌خوانی داشته باشد، اینجا خبردار می‌شوید.</p>
            <a class="btn btn--secondary" href="{{ route('matching.index') }}">مشاهدهٔ تطبیق‌ها</a>
        </div>
    @else
        <ul class="notification-list">
            @foreach ($notifications as $notification)
                @php($unread = ! $notification->isRead())
                <li @class(['notification-item', 'notification-item--unread' => $unread])>
                    <span class="notification-item__icon" aria-hidden="true">
                        <x-icon name="bell" :size="18" />
                    </span>

                    <div class="notification-item__body">
                        <div class="notification-item__head">
                            <p class="notification-item__title">{{ $notification->title }}</p>
                            <span class="badge badge--muted">{{ \App\Models\Notification::typeLabel($notification->type) }}</span>
                            @if ($unread)
                                <span class="badge badge--success">
                                    <span class="badge__dot"></span>
                                    ناخوانده
                                </span>
                            @endif
                        </div>

                        <p class="notification-item__text">{{ $notification->body }}</p>

                        <div class="notification-item__meta">
                            <x-jalali-date :value="$notification->created_at" with-time />

                            @if ($notification->link)
                                <a class="notification-item__link" href="{{ $notification->link }}">مشاهده</a>
                            @endif

                            @if ($unread)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="notification-item__action" type="submit">خوانده شد</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($notifications->hasPages())
            <nav class="pagination" aria-label="صفحه‌بندی اعلان‌ها">
                <p class="pagination__summary">
                    {{ \App\Support\Digits::formatted($notifications->firstItem()) }} تا
                    {{ \App\Support\Digits::formatted($notifications->lastItem()) }} از
                    {{ \App\Support\Digits::formatted($notifications->total()) }} اعلان
                </p>

                <ul class="pagination__list">
                    <li>
                        @if ($notifications->onFirstPage())
                            <span class="pagination__link is-disabled" aria-disabled="true">قبلی</span>
                        @else
                            <a class="pagination__link" href="{{ $notifications->previousPageUrl() }}" rel="prev">قبلی</a>
                        @endif
                    </li>

                    <li>
                        @if ($notifications->hasMorePages())
                            <a class="pagination__link" href="{{ $notifications->nextPageUrl() }}" rel="next">بعدی</a>
                        @else
                            <span class="pagination__link is-disabled" aria-disabled="true">بعدی</span>
                        @endif
                    </li>
                </ul>
            </nav>
        @endif
    @endif
@endsection