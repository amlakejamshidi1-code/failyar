@extends('layouts.app')

@section('title', 'مشتریان')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">مشتریان</h1>
            <p class="page-subtitle">مشتریان آژانس شما.</p>
        </div>

        <a class="btn btn--primary btn--inline" href="{{ route('customers.create') }}">
            <x-icon name="plus" />
            ثبت مشتری
        </a>
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @if (session('view_merge_survivor'))
        <p>
            <a class="btn btn--secondary btn--sm" href="{{ route('customers.show', session('view_merge_survivor')) }}">مشاهدهٔ مشتری</a>
        </p>
    @endif

    <form class="filters" method="GET" action="{{ route('customers.index') }}">
        <div class="filters__row">
            <div class="filters__search">
                <label class="sr-only" for="filter-q">جست‌وجوی نام یا شماره تماس</label>
                <span class="filters__leading" aria-hidden="true"><x-icon name="search" :size="18" /></span>
                <input
                    id="filter-q"
                    name="q"
                    type="search"
                    value="{{ $filters->q }}"
                    placeholder="جست‌وجو با نام یا شماره تماس…"
                >
            </div>

            <div class="filters__select">
                <label class="sr-only" for="filter-type">نقش مشتری</label>
                <select id="filter-type" name="type" data-auto-submit>
                    <option value="">همه نقش‌ها</option>
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected($filters->type === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
            </div>

            @if ($showAgentFilter)
                <div class="filters__select">
                    <label class="sr-only" for="filter-agent">مشاور مسئول</label>
                    <select id="filter-agent" name="assigned_user_id" data-auto-submit>
                        <option value="">همه مشاوران</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected($filters->assignedUserId === (int) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                    <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
                </div>
            @endif

            <label class="checkbox">
                <input type="checkbox" name="archived" value="1" data-auto-submit @checked($filters->showArchived)>
                <span>شامل آرشیوها</span>
                <span class="checkbox__count">({{ \App\Support\Digits::toPersian($archivedCount) }})</span>
            </label>

            @php
                $moreFilterCount = count($filters->amenities) + count($filters->tags);
            @endphp

            <details class="filters__more" @if ($moreFilterCount > 0) open @endif>
                <summary class="filters__button">
                    <x-icon name="sliders" :size="18" />
                    فیلتر بیشتر
                    @if ($moreFilterCount > 0)
                        <span class="filters__count">{{ \App\Support\Digits::toPersian($moreFilterCount) }}</span>
                    @endif
                </summary>
                <div class="filters__panel">
                    @if ($amenityFilterGroups->isNotEmpty())
                        <fieldset class="filter-block">
                            <legend class="filter-block__title">امکانات <span class="filter-block__hint">(همهٔ انتخاب‌ها باید موجود باشند)</span></legend>

                            <div class="check-groups check-groups--compact">
                                @foreach ($amenityFilterGroups as $groupKey => $groupAmenities)
                                    <div class="check-group">
                                        <p class="check-group__title">{{ \App\Support\AmenityGroups::label($groupKey) }}</p>
                                        <div class="check-group__grid">
                                            @foreach ($groupAmenities as $amenity)
                                                <label class="check-chip">
                                                    <input
                                                        type="checkbox"
                                                        name="amenities[]"
                                                        value="{{ $amenity->id }}"
                                                        @checked(in_array((int) $amenity->id, $filters->amenities, true))
                                                    >
                                                    <span>{{ $amenity->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    @if ($tagFilters->isNotEmpty())
                        <fieldset class="filter-block">
                            <legend class="filter-block__title">برچسب‌ها <span class="filter-block__hint">(دست‌کم یکی کافی است)</span></legend>

                            <label class="sr-only" for="filter-tags">انتخاب برچسب‌ها</label>
                            <select class="filters__multi" id="filter-tags" name="tags[]" multiple size="{{ min(6, max(3, $tagFilters->count())) }}">
                                @foreach ($tagFilters as $tag)
                                    <option value="{{ $tag->id }}" @selected(in_array((int) $tag->id, $filters->tags, true))>{{ $tag->name }}</option>
                                @endforeach
                            </select>
                            <p class="filters__hint">با Ctrl (یا ⌘) چند برچسب را انتخاب کنید.</p>
                        </fieldset>
                    @endif

                    <button class="btn btn--secondary btn--sm" type="submit">اعمال فیلتر</button>
                </div>
            </details>

            <button class="filters__submit btn btn--secondary btn--sm" type="submit">اعمال</button>
        </div>

        @if ($filters->hasAny())
            <div class="filters__active">
                <ul class="chips" aria-label="فیلترهای فعال">
                    @foreach ($filters->chips() as $chip)
                        <li>
                            <a class="chip" href="{{ route('customers.index', $filters->without($chip['key'])) }}">
                                {{ $chip['label'] }}
                                <x-icon name="close" :size="14" />
                                <span class="sr-only">حذف این فیلتر</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <a class="filters__clear" href="{{ route('customers.index') }}">پاک کردن فیلترها</a>
            </div>
        @endif
    </form>

    @if ($customers->isEmpty())
        <div class="empty-panel">
            @if ($filters->hasAny())
                <span class="empty-panel__icon" aria-hidden="true"><x-icon name="search" :size="28" /></span>
                <p class="empty-panel__title">مشتری‌ای با این مشخصات پیدا نشد.</p>
                <p class="empty-panel__text">فیلترها را تغییر دهید یا همهٔ فیلترها را پاک کنید.</p>
                <a class="btn btn--secondary" href="{{ route('customers.index') }}">پاک کردن فیلترها</a>
            @else
                <span class="empty-panel__icon" aria-hidden="true"><x-icon name="users" :size="28" /></span>
                <p class="empty-panel__title">هنوز مشتری‌ای ثبت نشده است.</p>
                <p class="empty-panel__text">نخستین مشتری آژانس را با دکمهٔ زیر ثبت کنید.</p>
                <a class="btn btn--primary" href="{{ route('customers.create') }}">
                    <x-icon name="plus" />
                    ثبت مشتری
                </a>
            @endif
        </div>
    @else
        <p class="results-count" aria-live="polite">
            {{ \App\Support\Digits::formatted($customers->total()) }} مشتری یافت شد.
        </p>

        {{-- دسکتاپ: جدول --}}
        <div class="customers-panel customers-view--desktop">
            <div class="table-scroll">
                <table class="customers-table">
                    <caption class="sr-only">لیست مشتریان آژانس</caption>
                    <thead>
                        <tr>
                            <th scope="col">نام</th>
                            <th scope="col">نقش</th>
                            <th scope="col">شماره تماس</th>
                            <th scope="col">یادداشت</th>
                            <th scope="col">آخرین به‌روزرسانی</th>
                            <th scope="col"><span class="sr-only">عملیات</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            @php $isArchived = $customer->trashed(); @endphp
                            <tr class="{{ $isArchived ? 'is-archived' : '' }}">
                                <td class="col-name">
                                    @if ($isArchived)
                                        {{ $customer->name }}
                                    @else
                                        <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $customer->type === 'buyer' ? 'badge--muted' : 'badge--success' }}">
                                        <span class="badge__dot"></span>
                                        {{ $customer->typeLabel() }}
                                    </span>
                                    @if ($isArchived)
                                        @if ($customer->isMerged())
                                            <span class="badge badge--outline">
                                                <span class="badge__dot"></span>
                                                ادغام‌شده در {{ $customer->mergedInto?->name ?? '—' }}
                                            </span>
                                        @else
                                            <span class="badge badge--muted">
                                                <span class="badge__dot"></span>
                                                آرشیوشده
                                            </span>
                                        @endif
                                    @endif
                                </td>
                                <td class="col-phone" dir="ltr">{{ \App\Support\Digits::toPersian($customer->phone) }}</td>
                                <td class="col-notes">{{ $customer->notes ?: '—' }}</td>
                                <td class="col-date">{{ \App\Support\Jalali::date($customer->updated_at) }}</td>
                                <td class="col-actions">
                                    @if ($isArchived)
                                        @if ($customer->isMerged())
                                            <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">ادغام‌شده</span>
                                        @else
                                            @can('restore', $customer)
                                                <form method="POST" action="{{ route('customers.restore', $customer) }}" data-confirm="این مشتری به فهرست فعال بازگردانده شود؟">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn--secondary btn--sm" type="submit">
                                                        <x-icon name="rotate" :size="16" />
                                                        بازگردانی
                                                    </button>
                                                </form>
                                            @else
                                                <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">بازگردانی</span>
                                            @endcan
                                        @endif
                                    @else
                                        <a class="btn btn--secondary btn--sm" href="{{ route('customers.show', $customer) }}">جزئیات</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- موبایل: کارت --}}
        <div class="customer-cards customers-view--mobile">
            @foreach ($customers as $customer)
                @php $isArchived = $customer->trashed(); @endphp
                <article class="customer-card{{ $isArchived ? ' customer-card--archived' : '' }}">
                    <div class="customer-card__head">
                        <h2 class="customer-card__name">
                            @if ($isArchived)
                                {{ $customer->name }}
                            @else
                                <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a>
                            @endif
                        </h2>
                        <span class="badge {{ $customer->type === 'buyer' ? 'badge--muted' : 'badge--success' }}">
                            <span class="badge__dot"></span>
                            {{ $customer->typeLabel() }}
                        </span>
                        @if ($isArchived)
                            @if ($customer->isMerged())
                                <span class="badge badge--outline">
                                    <span class="badge__dot"></span>
                                    ادغام‌شده در {{ $customer->mergedInto?->name ?? '—' }}
                                </span>
                            @else
                                <span class="badge badge--muted">
                                    <span class="badge__dot"></span>
                                    آرشیوشده
                                </span>
                            @endif
                        @endif
                    </div>

                    <dl class="customer-card__rows">
                        <div class="customer-card__row">
                            <dt>شماره تماس</dt>
                            <dd dir="ltr">{{ \App\Support\Digits::toPersian($customer->phone) }}</dd>
                        </div>
                        <div class="customer-card__row">
                            <dt>یادداشت</dt>
                            <dd>{{ $customer->notes ?: '—' }}</dd>
                        </div>
                        <div class="customer-card__row">
                            <dt>آخرین به‌روزرسانی</dt>
                            <dd>{{ \App\Support\Jalali::date($customer->updated_at) }}</dd>
                        </div>
                    </dl>

                    @if ($isArchived)
                        @if ($customer->isMerged())
                            <span class="btn btn--secondary btn--sm btn--block is-disabled" aria-disabled="true">ادغام‌شده</span>
                        @else
                            @can('restore', $customer)
                                <form method="POST" action="{{ route('customers.restore', $customer) }}" data-confirm="این مشتری به فهرست فعال بازگردانده شود؟">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn--secondary btn--sm btn--block" type="submit">
                                        <x-icon name="rotate" :size="16" />
                                        بازگردانی
                                    </button>
                                </form>
                            @else
                                <span class="btn btn--secondary btn--sm btn--block is-disabled" aria-disabled="true">بازگردانی</span>
                            @endcan
                        @endif
                    @else
                        <a class="btn btn--secondary btn--sm" href="{{ route('customers.show', $customer) }}">جزئیات</a>
                    @endif
                </article>
            @endforeach
        </div>

        @if ($customers->hasPages())
            <nav class="pagination" aria-label="صفحه‌بندی مشتریان">
                <p class="pagination__summary">
                    نمایش {{ \App\Support\Digits::formatted($customers->firstItem()) }}
                    تا {{ \App\Support\Digits::formatted($customers->lastItem()) }}
                    از {{ \App\Support\Digits::formatted($customers->total()) }} مورد
                </p>

                <ul class="pagination__list">
                    <li>
                        @if ($customers->onFirstPage())
                            <span class="pagination__link is-disabled" aria-disabled="true">قبلی</span>
                        @else
                            <a class="pagination__link" href="{{ $customers->previousPageUrl() }}" rel="prev">قبلی</a>
                        @endif
                    </li>

                    @php
                        $currentPage = $customers->currentPage();
                        $lastPage = $customers->lastPage();
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($lastPage, $currentPage + 2);
                    @endphp

                    @if ($startPage > 1)
                        <li>
                            <a class="pagination__link" href="{{ $customers->url(1) }}" aria-label="صفحهٔ اول">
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
                                <a class="pagination__link" href="{{ $customers->url($page) }}">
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
                            <a class="pagination__link" href="{{ $customers->url($lastPage) }}" aria-label="صفحهٔ آخر">
                                {{ \App\Support\Digits::toPersian($lastPage) }}
                            </a>
                        </li>
                    @endif

                    <li>
                        @if ($customers->hasMorePages())
                            <a class="pagination__link" href="{{ $customers->nextPageUrl() }}" rel="next">بعدی</a>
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
