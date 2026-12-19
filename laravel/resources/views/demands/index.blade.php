@extends('layouts.app')

@section('title', 'درخواست‌ها')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">درخواست‌ها</h1>
            <p class="page-subtitle">
                <span class="badge {{ $activeCount > 0 ? 'badge--success' : 'badge--muted' }}">
                    <span class="badge__dot"></span>
                    {{ \App\Support\Digits::formatted($activeCount) }} تقاضای فعال
                </span>
            </p>
        </div>

        @can('create', \App\Models\Demand::class)
            <a class="btn btn--primary btn--inline" href="{{ route('demands.create') }}">
                <x-icon name="plus" />
                ثبت تقاضا
            </a>
        @endcan
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @if (session('errors') && session('errors')->has('matching'))
        <p class="flash flash--danger" role="alert">
            <x-icon name="alert-circle" :size="18" />
            {{ session('errors')->first('matching') }}
        </p>
    @endif

    <form class="filters" method="GET" action="{{ route('demands.index') }}">
        <div class="filters__row">
            <div class="filters__search">
                <label class="sr-only" for="filter-q">جست‌وجوی نام مشتری یا محدوده</label>
                <span class="filters__leading" aria-hidden="true"><x-icon name="search" :size="18" /></span>
                <input
                    id="filter-q"
                    name="q"
                    type="search"
                    value="{{ $filters->q }}"
                    placeholder="جست‌وجوی مشتری یا محدوده…"
                >
            </div>

            <div class="filters__select">
                <label class="sr-only" for="filter-section">بخش فایلینگ</label>
                <select id="filter-section" name="section" data-auto-submit>
                    <option value="">همه بخش‌ها</option>
                    @foreach ($sections as $key => $label)
                        <option value="{{ $key }}" @selected($filters->section === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
            </div>

            <div class="filters__select">
                <label class="sr-only" for="filter-status">وضعیت تقاضا</label>
                <select id="filter-status" name="status" data-auto-submit>
                    <option value="">همه وضعیت‌ها</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($filters->status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="archived" value="1" data-auto-submit @checked($filters->showArchived)>
                <span>نمایش تقاضاهای آرشیوشده</span>
            </label>

            <button class="filters__submit btn btn--secondary btn--sm" type="submit">اعمال</button>
        </div>

        @if ($filters->hasAny())
            <div class="filters__active">
                <ul class="chips" aria-label="فیلترهای فعال">
                    @foreach ($filters->chips() as $chip)
                        <li>
                            <a class="chip" href="{{ route('demands.index', $filters->without($chip['key'])) }}">
                                {{ $chip['label'] }}
                                <x-icon name="close" :size="14" />
                                <span class="sr-only">حذف این فیلتر</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <a class="filters__clear" href="{{ route('demands.index') }}">پاک کردن فیلترها</a>
            </div>
        @endif
    </form>

    @if ($demands->isEmpty())
        <div class="empty-panel">
            @if ($filters->hasAny())
                <span class="empty-panel__icon" aria-hidden="true"><x-icon name="search" :size="28" /></span>
                <p class="empty-panel__title">تقاضایی با این مشخصات پیدا نشد.</p>
                <p class="empty-panel__text">فیلترها را تغییر دهید یا همهٔ فیلترها را پاک کنید.</p>
                <a class="btn btn--secondary" href="{{ route('demands.index') }}">پاک کردن فیلترها</a>
            @else
                <span class="empty-panel__icon" aria-hidden="true"><x-icon name="list" :size="28" /></span>
                <p class="empty-panel__title">هنوز تقاضایی ثبت نشده است.</p>
                <p class="empty-panel__text">نخستین درخواست مشتری را با دکمهٔ زیر ثبت کنید.</p>
                @can('create', \App\Models\Demand::class)
                    <a class="btn btn--primary" href="{{ route('demands.create') }}">
                        <x-icon name="plus" />
                        ثبت تقاضا
                    </a>
                @endcan
            @endif
        </div>
    @else
        <p class="results-count" aria-live="polite">
            {{ \App\Support\Digits::formatted($demands->total()) }} تقاضا یافت شد.
        </p>

        <div class="demand-grid">
            @foreach ($demands as $demand)
                @include('demands.partials._card', ['demand' => $demand])
            @endforeach
        </div>

        @if ($demands->hasPages())
            <nav class="pagination" aria-label="صفحه‌بندی تقاضاها">
                <p class="pagination__summary">
                    نمایش {{ \App\Support\Digits::formatted($demands->firstItem()) }}
                    تا {{ \App\Support\Digits::formatted($demands->lastItem()) }}
                    از {{ \App\Support\Digits::formatted($demands->total()) }} مورد
                </p>

                <ul class="pagination__list">
                    <li>
                        @if ($demands->onFirstPage())
                            <span class="pagination__link is-disabled" aria-disabled="true">قبلی</span>
                        @else
                            <a class="pagination__link" href="{{ $demands->previousPageUrl() }}" rel="prev">قبلی</a>
                        @endif
                    </li>

                    @php
                        $currentPage = $demands->currentPage();
                        $lastPage = $demands->lastPage();
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($lastPage, $currentPage + 2);
                    @endphp

                    @if ($startPage > 1)
                        <li>
                            <a class="pagination__link" href="{{ $demands->url(1) }}" aria-label="صفحهٔ اول">
                                {{ \App\Support\Digits::toPersian(1) }}
                            </a>
                        </li>
                        @if ($startPage > 2)
                            <li><span class="pagination__dots" aria-hidden="true">…</span></li>
                        @endif
                    @endif

                    @for ($page = $startPage; $page <= $endPage; $page++)
                        <li>
                            @if ($page === $currentPage)
                                <span class="pagination__link is-current" aria-current="page">
                                    {{ \App\Support\Digits::toPersian($page) }}
                                </span>
                            @else
                                <a class="pagination__link" href="{{ $demands->url($page) }}">
                                    {{ \App\Support\Digits::toPersian($page) }}
                                </a>
                            @endif
                        </li>
                    @endfor

                    @if ($endPage < $lastPage)
                        @if ($endPage < $lastPage - 1)
                            <li><span class="pagination__dots" aria-hidden="true">…</span></li>
                        @endif
                        <li>
                            <a class="pagination__link" href="{{ $demands->url($lastPage) }}" aria-label="صفحهٔ آخر">
                                {{ \App\Support\Digits::toPersian($lastPage) }}
                            </a>
                        </li>
                    @endif

                    <li>
                        @if ($demands->hasMorePages())
                            <a class="pagination__link" href="{{ $demands->nextPageUrl() }}" rel="next">بعدی</a>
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
    <script src="{{ \App\Support\Assets::url('js/demands.js') }}" defer></script>
@endpush
