@extends('layouts.app')

@section('title', 'تطبیق تقاضا')

@php
    $initial = mb_substr((string) ($demand->customer?->name ?? 'م'), 0, 1);
@endphp

@section('content')
    <div class="detail-top">
        <a class="btn btn--ghost btn--sm" href="{{ route('demands.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت به درخواست‌ها
        </a>

        <div class="detail-top__actions">
            @can('update', $demand)
                <a class="btn btn--secondary btn--sm" href="{{ route('demands.edit', $demand) }}">
                    <x-icon name="pencil" :size="16" />
                    ویرایش تقاضا
                </a>
            @endcan

            @can('create', \App\Models\FollowUp::class)
                <a class="btn btn--secondary btn--sm" href="{{ route('follow-ups.create', ['demand_id' => $demand->id, 'customer_id' => $demand->customer_id]) }}">
                    <x-icon name="calendar" :size="16" />
                    ثبت پیگیری
                </a>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @if ($errors->any())
        <p class="flash flash--danger" role="alert">
            <x-icon name="alert-circle" :size="18" />
            {{ $errors->first() }}
        </p>
    @endif

    <section class="demand-summary" aria-labelledby="demand-summary-title">
        <span class="demand-summary__avatar" aria-hidden="true">{{ $initial }}</span>

        <div class="demand-summary__main">
            <div class="demand-summary__head">
                <h1 class="demand-summary__name" id="demand-summary-title">
                    {{ $demand->customer?->name ?? 'مشتری نامشخص' }}
                </h1>
                <span class="badge {{ $demand->isClosed() ? 'badge--muted' : 'badge--success' }}">
                    <span class="badge__dot"></span>
                    {{ $demand->statusLabel() }}
                </span>
            </div>

            <p class="demand-summary__sub">
                {{ $demand->customer?->typeLabel() ?? 'متقاضی' }}
                <span aria-hidden="true">·</span>
                {{ \App\Support\PropertyOptions::dealTypeLabel($demand->deal_type) }}
            </p>

            <p class="demand-summary__line">{{ \App\Support\DemandOptions::summaryLine($demand) }}</p>
        </div>

        @can('update', $demand)
            <a class="btn btn--ghost btn--sm demand-summary__edit" href="{{ route('demands.edit', $demand) }}">
                <x-icon name="pencil" :size="16" />
                ویرایش بازه‌ها
            </a>
        @endcan
    </section>

    @if ($demand->isClosed())
        <div class="demand-hint demand-hint--warning" role="status">
            <x-icon name="info" :size="16" />
            <div class="demand-close-reason">
                <p class="demand-close-reason__line">
                    این تقاضا بسته شده است — دلیل:
                    <strong>{{ $demand->closeReasonLabel() }}</strong>.
                    اتصال تازه نمی‌پذیرد.
                </p>
                @if ($demand->close_note)
                    <p class="demand-close-reason__note">{{ $demand->close_note }}</p>
                @endif
                <p class="demand-close-reason__line">
                    @can('reopen', $demand)
                        <button class="link-button" type="button" form="reopen-demand-form">باز کردن تقاضا</button>
                        <form id="reopen-demand-form" method="POST" action="{{ route('demands.reopen', $demand) }}" hidden>
                            @csrf
                            @method('PATCH')
                        </form>
                    @else
                        برای اتصال، از مدیر آژانس بخواهید تقاضا را باز کند.
                    @endcan
                </p>

                @can('close', $demand)
                    <details class="close-demand" @if ((int) old('_close_target', 0) === (int) $demand->id && ($errors->has('close_reason') || $errors->has('close_note'))) open @endif>
                        <summary class="link-button">تغییر دلیل بستن</summary>
                        @include('demands.partials._close_form', [
                            'demand' => $demand,
                            'closeMode' => 'edit',
                            'closeAction' => route('demands.close-reason', $demand),
                        ])
                    </details>
                @endcan
            </div>
        </div>
    @endif

    <form class="match-toolbar" method="GET" action="{{ route('demands.matching', $demand) }}">
        <ul class="match-legend" aria-label="شمارش وضعیت تطبیق">
            <li class="match-legend__item match-legend__item--match">
                <span class="match-legend__dot"></span>
                مطابق
                <strong>{{ \App\Support\Digits::formatted($counts['match']) }}</strong>
            </li>
            <li class="match-legend__item match-legend__item--unknown">
                <span class="match-legend__dot"></span>
                نامشخص
                <strong>{{ \App\Support\Digits::formatted($counts['unknown']) }}</strong>
            </li>
            <li class="match-legend__item match-legend__item--mismatch">
                <span class="match-legend__dot"></span>
                ناسازگار
                <strong>{{ \App\Support\Digits::formatted($counts['mismatch']) }}</strong>
            </li>
            <li class="match-legend__item match-legend__item--fresh">
                <span class="match-legend__dot"></span>
                ملک تازه
                <strong data-fresh-count>{{ \App\Support\Digits::formatted($counts['fresh'] ?? 0) }}</strong>
            </li>
        </ul>

        <div class="match-toolbar__filters">
            <label class="check-inline">
                <input type="checkbox" name="archived" value="1" @checked($filters['archived']) data-auto-submit>
                <span>نمایش ملک‌های آرشیوشده</span>
            </label>

            <div class="filters__select">
                <label class="sr-only" for="match-area">محدوده</label>
                <select id="match-area" name="area" data-auto-submit>
                    <option value="">همه محدوده‌ها</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area }}" @selected($filters['area'] === $area)>{{ $area }}</option>
                    @endforeach
                </select>
                <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
            </div>

            <div class="filters__select">
                <label class="sr-only" for="match-price">بازهٔ {{ $rangeLabels['price'] }}</label>
                <select id="match-price" name="price" data-auto-submit>
                    @foreach ($priceRanges as $key => $label)
                        <option value="{{ $key }}" @selected($filters['price'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
            </div>

            <div class="filters__select">
                <label class="sr-only" for="match-size">بازهٔ متراژ</label>
                <select id="match-size" name="size" data-auto-submit>
                    @foreach ($sizeRanges as $key => $label)
                        <option value="{{ $key }}" @selected($filters['size'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
            </div>
        </div>
    </form>

    @if ($cards->isEmpty())
        <div class="empty-panel">
            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="matching" :size="28" /></span>
            <p class="empty-panel__title">ملکی برای تطبیق پیدا نشد.</p>
            <p class="empty-panel__text">
                @if ($filters['area'] !== '' || $filters['price'] !== '' || $filters['size'] !== '')
                    فیلترها را بردارید یا ملک تازه‌ای در همین بخش و نوع معامله ثبت کنید.
                @else
                    هنوز ملکی در بخش «{{ \App\Support\PropertyOptions::listingSectionLabel($demand->listing_section) }}»
                    با نوع معاملهٔ «{{ \App\Support\PropertyOptions::dealTypeLabel($demand->deal_type) }}» ثبت نشده است.
                @endif
            </p>
            <a class="btn btn--secondary" href="{{ route('properties.create') }}">
                <x-icon name="plus" />
                ثبت ملک
            </a>
        </div>
    @else
        <p class="results-count" aria-live="polite">
            {{ \App\Support\Digits::formatted($cards->total()) }} ملک بررسی شد؛
            ناسازگارها با دکمهٔ غیرفعال جدا شده‌اند.
        </p>

        <div class="match-grid">
            @foreach ($cards as $card)
                @php
                    $property = $card['property'];
                    $status = $card['status'];
                @endphp

                <article class="match-card match-card--{{ $status }}">
                    <div class="match-card__cover">
                        <span class="match-card__code" dir="ltr">{{ $property->code }}</span>

                        <span class="match-score" title="امتیاز تطبیق از ۱۰۰">
                            {{ \App\Support\Digits::formatted($card['score']) }}
                        </span>

                        <span class="match-card__home" aria-hidden="true">
                            <x-icon name="home" :size="42" />
                        </span>

                        <span class="match-pill match-pill--{{ $status }}">
                            {{ \App\Support\DemandMatching::label($status) }}
                        </span>

                        @if ($card['fresh'])
                            <span class="match-fresh-badge" title="این ملک بعد از ثبت تقاضا اضافه شده است">
                                ملک تازه
                            </span>
                        @endif
                    </div>

                    <div class="match-card__body">
                        <h2 class="match-card__title">
                            <a href="{{ route('properties.show', $property) }}">{{ $property->title }}</a>
                        </h2>

                        <p class="match-card__meta">
                            @if ($property->area_sqm !== null)
                                {{ \App\Support\Digits::formatted((float) $property->area_sqm) }} متر
                            @else
                                متراژ نامشخص
                            @endif
                            <span aria-hidden="true">·</span>
                            {{ $property->area_name ?: 'محدوده نامشخص' }}
                        </p>

                        <p class="match-card__price">
                            @if ($property->headlineAmount() !== null)
                                <x-money :amount="$property->headlineAmount()" />
                            @else
                                <span class="muted">قیمت توافقی</span>
                            @endif
                        </p>

                        @if (! $property->isForSale())
                            <p class="match-card__rent">
                                اجارهٔ ماهانه:
                                @if ($property->monthly_rent !== null)
                                    <x-money :amount="$property->monthly_rent" />
                                @else
                                    <span class="muted">نامشخص</span>
                                @endif
                            </p>
                        @endif

                        <p class="match-card__reason">
                        <x-icon name="info" :size="15" />
                        {{ $card['reason'] }}
                    </p>

                    <footer class="match-card__footer">
                        @if ($card['connected'])
                            <form method="POST" action="{{ route('demands.matching.disconnect', [$demand, $property]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--secondary btn--block" type="submit">
                                    <x-icon name="check" :size="16" />
                                    متصل شده — قطع اتصال
                                </button>
                            </form>
                        @elseif ($status === \App\Support\DemandMatching::MISMATCH)
                            <button class="btn btn--secondary btn--block is-disabled" type="button" disabled>
                                اتصال (غیرفعال)
                            </button>
                            <p class="match-card__hint">برای اتصال، بازهٔ تقاضا را اصلاح کنید.</p>
                        @elseif ($property->isArchived())
                            <button class="btn btn--secondary btn--block is-disabled" type="button" disabled>
                                ملک آرشیوشده
                            </button>
                        @elseif ($demand->isClosed())
                            <button class="btn btn--secondary btn--block is-disabled" type="button" disabled>
                                تقاضا بسته است
                            </button>
                        @else
                            @can('connect', $demand)
                                <form method="POST" action="{{ route('demands.matching.connect', [$demand, $property]) }}">
                                    @csrf
                                    <button class="btn btn--primary btn--block" type="submit">
                                        اتصال به تقاضا
                                    </button>
                                </form>
                            @else
                                <span class="btn btn--secondary btn--block is-disabled" aria-disabled="true">اتصال</span>
                            @endcan
                        @endif
                    </footer>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($cards->hasPages())
            <nav class="pagination" aria-label="صفحه‌بندی ملک‌های تطبیق">
                <p class="pagination__summary">
                    نمایش {{ \App\Support\Digits::formatted($cards->firstItem()) }}
                    تا {{ \App\Support\Digits::formatted($cards->lastItem()) }}
                    از {{ \App\Support\Digits::formatted($cards->total()) }} ملک
                </p>

                <ul class="pagination__list">
                    <li>
                        @if ($cards->onFirstPage())
                            <span class="pagination__link is-disabled" aria-disabled="true">قبلی</span>
                        @else
                            <a class="pagination__link" href="{{ $cards->previousPageUrl() }}" rel="prev">قبلی</a>
                        @endif
                    </li>

                    @for ($page = 1; $page <= $cards->lastPage(); $page++)
                        <li>
                            @if ($page === $cards->currentPage())
                                <span class="pagination__link is-current" aria-current="page">{{ \App\Support\Digits::toPersian($page) }}</span>
                            @else
                                <a class="pagination__link" href="{{ $cards->url($page) }}">{{ \App\Support\Digits::toPersian($page) }}</a>
                            @endif
                        </li>
                    @endfor

                    <li>
                        @if ($cards->hasMorePages())
                            <a class="pagination__link" href="{{ $cards->nextPageUrl() }}" rel="next">بعدی</a>
                        @else
                            <span class="pagination__link is-disabled" aria-disabled="true">بعدی</span>
                        @endif
                    </li>
                </ul>
            </nav>
        @endif
    @endif
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/properties.js') }}" defer></script>
@endpush
