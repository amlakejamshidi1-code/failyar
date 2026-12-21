@extends('layouts.app')

@section('title', 'تطبیق')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">تطبیق</h1>
            <p class="page-subtitle">تقاضاهای باز و تعداد ملک‌های مطابق، نامشخص و ناسازگار برای هر تقاضا.</p>
        </div>
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @if ($demands->isEmpty())
        <div class="empty-panel">
            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="matching" :size="28" /></span>
            @if ($onlyCompatible)
                <p class="empty-panel__title">تقاضایی با ملک سازگار پیدا نشد.</p>
                <p class="empty-panel__text">فیلتر «فقط تقاضاهای دارای ملک سازگار» را بردارید یا ملک هم‌بخشی ثبت کنید.</p>
                <a class="btn btn--secondary" href="{{ route('matching.index') }}">برداشتن فیلتر</a>
            @else
                <p class="empty-panel__title">تقاضای بازی برای تطبیق وجود ندارد.</p>
                <p class="empty-panel__text">با ثبت یک تقاضا و چند ملک هم‌بخش، این صفحه وضعیت تطبیق را نشان می‌دهد.</p>
                <a class="btn btn--primary" href="{{ route('demands.create') }}">
                    <x-icon name="plus" />
                    ثبت تقاضا
                </a>
            @endif
        </div>
    @else
        <form class="filters" method="GET" action="{{ route('matching.index') }}">
            <div class="filters__row">
                <label class="checkbox">
                    <input type="checkbox" name="compatible" value="1" data-auto-submit @checked($onlyCompatible)>
                    <span>فقط تقاضاهای دارای ملک سازگار</span>
                </label>
            </div>
        </form>

        <p class="results-count" aria-live="polite">
            {{ \App\Support\Digits::formatted($demands->count()) }} تقاضای باز در حال پیگیری.
        </p>

        <div class="match-overview">
            @foreach ($demands as $demand)
                    @php
                    $stat = $counts[(int) $demand->id] ?? ['match' => 0, 'unknown' => 0, 'mismatch' => 0, 'total' => 0, 'fresh' => 0];
                @endphp

                <article class="overview-card">
                    <header class="overview-card__head">
                        <div>
                            <h2 class="overview-card__name">
                                <a href="{{ route('demands.matching', $demand) }}">{{ $demand->customer?->name ?? 'مشتری نامشخص' }}</a>
                            </h2>
                            <p class="overview-card__sub">
                                {{ \App\Support\PropertyOptions::dealTypeLabel($demand->deal_type) }}
                                <span aria-hidden="true">·</span>
                                {{ \App\Support\PropertyOptions::listingSectionLabel($demand->listing_section) }}
                            </p>
                        </div>

                        <span class="badge badge--success">
                            <span class="badge__dot"></span>
                            فعال
                        </span>
                    </header>

                    <p class="overview-card__line">{{ \App\Support\DemandOptions::summaryLine($demand) }}</p>

                    <ul class="overview-card__stats" aria-label="شمارش تطبیق">
                        <li class="overview-stat overview-stat--match">
                            <span class="overview-stat__value">{{ \App\Support\Digits::formatted($stat['match']) }}</span>
                            <span class="overview-stat__label">مطابق</span>
                        </li>
                        <li class="overview-stat overview-stat--unknown">
                            <span class="overview-stat__value">{{ \App\Support\Digits::formatted($stat['unknown']) }}</span>
                            <span class="overview-stat__label">نامشخص</span>
                        </li>
                        <li class="overview-stat overview-stat--mismatch">
                            <span class="overview-stat__value">{{ \App\Support\Digits::formatted($stat['mismatch']) }}</span>
                            <span class="overview-stat__label">ناسازگار</span>
                        </li>
                        <li class="overview-stat overview-stat--fresh">
                            <span class="overview-stat__value">{{ \App\Support\Digits::formatted($stat['fresh'] ?? 0) }}</span>
                            <span class="overview-stat__label">ملک تازه</span>
                        </li>
                    </ul>

                    <footer class="overview-card__footer">
                        <span class="overview-card__total">
                            از {{ \App\Support\Digits::formatted($stat['total']) }} ملک هم‌بخش
                        </span>
                        <a class="btn btn--primary btn--sm" href="{{ route('demands.matching', $demand) }}">
                            مشاهدهٔ تطبیق
                            <x-icon name="chevron-left" :size="16" />
                        </a>
                    </footer>
                </article>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/properties.js') }}" defer></script>
@endpush
