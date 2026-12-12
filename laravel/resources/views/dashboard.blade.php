@extends('layouts.app')

@section('title', 'داشبورد')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">داشبورد</h1>
            <p class="page-subtitle">خلاصه‌ای از وضعیت امروز آژانس.</p>
        </div>

        <a class="btn btn--primary btn--inline" href="{{ route('properties.create') }}">
            <x-icon name="plus" />
            ملک جدید
        </a>
    </div>

    <section class="stats" aria-label="آمار آژانس">
        <article class="stat-card">
            <span class="stat-card__icon stat-card__icon--green" aria-hidden="true"><x-icon name="home" /></span>
            <p class="stat-card__label">ملک‌های فعال</p>
            <p class="stat-card__value">{{ \App\Support\Digits::formatted($activePropertyCount) }}</p>
            <p class="stat-card__note">{{ auth()->user()->hasAgencyWideAccess() ? 'در آژانس شما' : 'تخصیص‌یافته به شما' }}</p>
        </article>

        <article class="stat-card">
            <span class="stat-card__icon stat-card__icon--green" aria-hidden="true"><x-icon name="list" /></span>
            <p class="stat-card__label">تقاضاهای فعال</p>
            <p class="stat-card__value">{{ \App\Support\Digits::formatted($activeDemandCount) }}</p>
            <p class="stat-card__note">{{ auth()->user()->hasAgencyWideAccess() ? 'در آژانس شما' : 'تخصیص‌یافته به شما' }}</p>
        </article>

        <a class="stat-card stat-card--link" href="{{ route('calendar.index') }}">
            <span class="stat-card__icon stat-card__icon--amber" aria-hidden="true"><x-icon name="clock" /></span>
            <p class="stat-card__label">پیگیری امروز</p>
            <p class="stat-card__value">{{ \App\Support\Digits::formatted($followUpTodayCount) }}</p>
            <p class="stat-card__note">
                @if ($overdueFollowUpCount > 0)
                    {{ \App\Support\Digits::toPersian($overdueFollowUpCount) }} عقب‌افتاده
                @else
                    برای امروز
                @endif
            </p>
        </a>

        <article class="stat-card">
            <span class="stat-card__icon stat-card__icon--slate" aria-hidden="true"><x-icon name="wallet" /></span>
            <p class="stat-card__label">معاملات این ماه</p>
            <p class="stat-card__value"><span aria-hidden="true">—</span><span class="sr-only">در دسترس نیست</span></p>
            <p class="stat-card__note">پس از فعال‌شدن ماژول</p>
        </article>
    </section>

    <div class="dash-grid">
        <section class="panel panel--activity" aria-labelledby="activity-title">
            <div class="panel__head">
                <h2 class="panel__title" id="activity-title">فعالیت اخیر</h2>
            </div>

            @if ($recentProperties->isEmpty())
                <p class="empty-state">هنوز موردی ثبت نشده است.</p>
            @else
                <ul class="mini-list">
                    @foreach ($recentProperties as $property)
                        <li class="mini-list__item">
                            <span class="mini-list__main">
                                <a class="mini-list__title" href="{{ route('properties.show', $property) }}">{{ $property->title }}</a>
                                <span class="mini-list__meta">
                                    کد <span dir="ltr">{{ $property->code }}</span>
                                    <span aria-hidden="true">·</span>
                                    {{ $property->area_name }}
                                    <span aria-hidden="true">·</span>
                                    <x-jalali-date :value="$property->created_at" />
                                </span>
                            </span>
                            <x-status-badge :status="$property->status" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel panel--quick" aria-labelledby="quick-title">
            <div class="panel__head">
                <h2 class="panel__title" id="quick-title">خلاصه سریع</h2>
            </div>

            <div class="quick-row">
                <div class="quick-row__head">
                    <span class="quick-row__label">نرخ تبدیل</span>
                    <span class="quick-row__value"><span aria-hidden="true">—</span><span class="sr-only">در دسترس نیست</span></span>
                </div>
                <div class="progress" aria-hidden="true"><span class="progress__bar" style="width: 0"></span></div>
            </div>

            <div class="quick-row">
                <div class="quick-row__head">
                    <span class="quick-row__label">هدف فروش ماه</span>
                    <span class="quick-row__value"><span aria-hidden="true">—</span><span class="sr-only">در دسترس نیست</span></span>
                </div>
                <div class="progress" aria-hidden="true"><span class="progress__bar" style="width: 0"></span></div>
            </div>

            <div class="quick-row">
                <div class="quick-row__head">
                    <span class="quick-row__label">پاسخ‌گویی</span>
                    <span class="quick-row__value"><span aria-hidden="true">—</span><span class="sr-only">در دسترس نیست</span></span>
                </div>
                <div class="progress" aria-hidden="true"><span class="progress__bar" style="width: 0"></span></div>
            </div>
        </section>

        <section class="panel panel--top" aria-labelledby="top-title">
            <div class="panel__head">
                <h2 class="panel__title" id="top-title">گران‌ترین فایل‌ها</h2>
            </div>

            @if ($topProperties->isEmpty())
                <p class="empty-state">هنوز ملکی ثبت نشده است.</p>
            @else
                <ul class="mini-list">
                    @foreach ($topProperties as $property)
                        <li class="mini-list__item">
                            <span class="mini-list__main">
                                <a class="mini-list__title" href="{{ route('properties.show', $property) }}">{{ $property->title }}</a>
                                <span class="mini-list__meta">
                                    {{ \App\Support\PropertyOptions::propertyTypeLabel($property->property_type) }}
                                    <span aria-hidden="true">·</span>
                                    {{ $property->area_name }}
                                </span>
                            </span>
                            <x-money class="mini-list__amount" :amount="$property->headlineAmount()" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel panel--followups" aria-labelledby="followups-title">
            <div class="panel__head">
                <h2 class="panel__title" id="followups-title">پیگیری‌های امروز</h2>

                @if ($overdueFollowUpCount > 0)
                    <a class="badge badge--warning" href="{{ route('calendar.index') }}">
                        {{ \App\Support\Digits::toPersian($overdueFollowUpCount) }} عقب‌افتاده
                    </a>
                @endif
            </div>

            @if ($todayFollowUps->isEmpty())
                <p class="empty-state">برای امروز پیگیری‌ای ثبت نشده است.</p>
            @else
                <ul class="follow-list">
                    @foreach ($todayFollowUps as $followUp)
                        @include('calendar.partials._entry', [
                            'followUp' => $followUp,
                            'badge' => $followUp->isCompleted() ? 'muted' : 'success',
                            'badgeLabel' => $followUp->isCompleted() ? 'انجام‌شده' : 'فعال',
                        ])
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
