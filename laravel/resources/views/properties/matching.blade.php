@extends('layouts.app')

@section('title', 'تطبیق ملک با تقاضا')

@section('content')
    <div class="detail-top">
        <a class="btn btn--ghost btn--sm" href="{{ route('properties.show', $property) }}">
            <x-icon name="back" :size="18" />
            بازگشت به ملک
        </a>

        <div class="detail-top__actions">
            @can('update', $property)
                <a class="btn btn--secondary btn--sm" href="{{ route('properties.edit', $property) }}">
                    <x-icon name="pencil" :size="16" />
                    ویرایش ملک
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

    <section class="demand-summary" aria-labelledby="property-summary-title">
        <span class="demand-summary__avatar" aria-hidden="true">
            <x-icon name="home" :size="22" />
        </span>

        <div class="demand-summary__main">
            <div class="demand-summary__head">
                <h1 class="demand-summary__name" id="property-summary-title">{{ $property->title }}</h1>
                <span class="badge badge--tag" dir="ltr">{{ $property->code }}</span>
            </div>

            <p class="demand-summary__sub">
                {{ \App\Support\PropertyOptions::listingSectionLabel($property->listing_section) }}
                <span aria-hidden="true">·</span>
                {{ \App\Support\PropertyOptions::dealTypeLabel($property->deal_type) }}
                <span aria-hidden="true">·</span>
                {{ $property->area_name ?: 'محدوده نامشخص' }}
            </p>

            <p class="demand-summary__line">
                @if ($property->area_sqm !== null)
                    {{ \App\Support\Digits::formatted((float) $property->area_sqm) }} متر
                @else
                    متراژ نامشخص
                @endif
                <span aria-hidden="true">·</span>
                @if ($property->headlineAmount() !== null)
                    <x-money :amount="$property->headlineAmount()" />
                @else
                    قیمت توافقی
                @endif
                @if (! $property->isForSale())
                    <span aria-hidden="true">·</span>
                    اجارهٔ ماهانه:
                    @if ($property->monthly_rent !== null)
                        <x-money :amount="$property->monthly_rent" />
                    @else
                        نامشخص
                    @endif
                @endif
            </p>
        </div>
    </section>

    <form class="match-toolbar" method="GET" action="{{ route('properties.matching', $property) }}">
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
                <strong>{{ \App\Support\Digits::formatted($counts['fresh']) }}</strong>
            </li>
        </ul>

        <div class="match-toolbar__filters">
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
            <p class="empty-panel__title">تقاضایی برای تطبیق پیدا نشد.</p>
            <p class="empty-panel__text">
                @if ($filters['area'] !== '' || $filters['price'] !== '' || $filters['size'] !== '')
                    فیلترها را بردارید یا تقاضای تازه‌ای در همین بخش و نوع معامله ثبت کنید.
                @else
                    هنوز تقاضای فعالی در بخش «{{ \App\Support\PropertyOptions::listingSectionLabel($property->listing_section) }}»
                    با نوع معاملهٔ «{{ \App\Support\PropertyOptions::dealTypeLabel($property->deal_type) }}» ثبت نشده است.
                @endif
            </p>
            <a class="btn btn--secondary" href="{{ route('demands.create') }}">
                <x-icon name="plus" />
                ثبت تقاضا
            </a>
        </div>
    @else
        <p class="results-count" aria-live="polite">
            {{ \App\Support\Digits::formatted($cards->total()) }} تقاضا بررسی شد؛
            ناسازگارها با دکمهٔ غیرفعال جدا شده‌اند.
        </p>

        <div class="match-grid">
            @foreach ($cards as $card)
                @include('properties.partials._demand_match_card', ['property' => $property, 'card' => $card])
            @endforeach
        </div>

        @if ($cards->hasPages())
            <nav class="pagination" aria-label="صفحه‌بندی تقاضاهای تطبیق">
                <p class="pagination__summary">
                    نمایش {{ \App\Support\Digits::formatted($cards->firstItem()) }}
                    تا {{ \App\Support\Digits::formatted($cards->lastItem()) }}
                    از {{ \App\Support\Digits::formatted($cards->total()) }} تقاضا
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
