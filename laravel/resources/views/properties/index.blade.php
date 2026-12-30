@extends('layouts.app')

@section('title', 'فایل‌ها')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">فایل‌ها</h1>
            <p class="page-subtitle">املاک ثبت‌شدهٔ آژانس شما.</p>
        </div>

        <a class="btn btn--primary btn--inline" href="{{ route('properties.create') }}">
            <x-icon name="plus" />
            ثبت ملک
        </a>
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    <form class="filters" method="GET" action="{{ route('properties.index') }}" data-filters>
        <div class="filters__row">
            <div class="filters__search">
                <label class="sr-only" for="filter-q">جست‌وجوی کد فایل، عنوان یا محدوده</label>
                <span class="filters__leading" aria-hidden="true"><x-icon name="search" :size="18" /></span>
                <input
                    id="filter-q"
                    name="q"
                    type="search"
                    value="{{ $filters->q }}"
                    placeholder="جست‌وجوی کد فایل، عنوان یا محدوده…"
                >
            </div>

            <div class="filters__select">
                <label class="sr-only" for="filter-section">بخش فایلینگ</label>
                <select id="filter-section" name="section" data-auto-submit>
                    <option value="">همه بخش‌ها</option>
                    @foreach ($sections as $value => $label)
                        <option value="{{ $value }}" @selected($filters->section === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="filters__chevron" aria-hidden="true"><x-icon name="chevron-down" :size="16" /></span>
            </div>

            <div class="filters__area">
                <label class="sr-only" for="filter-area">محدوده</label>
                <input
                    id="filter-area"
                    name="area"
                    type="search"
                    value="{{ $filters->area }}"
                    placeholder="همه محدوده‌ها"
                >
            </div>

            <details class="filters__more" @if ($filters->priceMin !== null || $filters->priceMax !== null) open @endif>
                <summary class="filters__button">
                    <x-icon name="sliders" :size="18" />
                    بازه قیمت
                </summary>
                <div class="filters__panel">
                    <div class="filters__range">
                        <div class="filters__range-field">
                            <label for="filter-price-min">از (تومان)</label>
                            <input id="filter-price-min" name="price_min" inputmode="numeric" value="{{ $filters->priceMin }}" placeholder="۰">
                        </div>
                        <div class="filters__range-field">
                            <label for="filter-price-max">تا (تومان)</label>
                            <input id="filter-price-max" name="price_max" inputmode="numeric" value="{{ $filters->priceMax }}" placeholder="بدون سقف">
                        </div>
                    </div>
                    <p class="filters__hint">برای فایل‌های فروش روی قیمت فروش و برای رهن و اجاره روی ودیعه اعمال می‌شود.</p>
                    <button class="btn btn--secondary btn--sm" type="submit">اعمال بازه</button>
                </div>
            </details>

            @php
                $moreFilterCount = collect([$filters->areaMin, $filters->areaMax, $filters->showArchived])->filter()->count()
                    + count($filters->amenities)
                    + count($filters->tags);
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
                    <div class="filters__range">
                        <div class="filters__range-field">
                            <label for="filter-area-min">حداقل متراژ</label>
                            <input id="filter-area-min" name="area_min" inputmode="numeric" value="{{ $filters->areaMin }}">
                        </div>
                        <div class="filters__range-field">
                            <label for="filter-area-max">حداکثر متراژ</label>
                            <input id="filter-area-max" name="area_max" inputmode="numeric" value="{{ $filters->areaMax }}">
                        </div>
                    </div>

                    <label class="checkbox">
                        <input type="checkbox" name="archived" value="1" @checked($filters->showArchived)>
                        <span>شامل آرشیوها</span>
                        <span class="checkbox__count">({{ \App\Support\Digits::toPersian($archivedCount) }})</span>
                    </label>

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
                            <a class="chip" href="{{ route('properties.index', $filters->without($chip['key'])) }}">
                                {{ $chip['label'] }}
                                <x-icon name="close" :size="14" />
                                <span class="sr-only">حذف این فیلتر</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <a class="filters__clear" href="{{ route('properties.index') }}">پاک کردن فیلترها</a>
            </div>
        @endif
    </form>

    @if ($properties->isEmpty())
        <div class="empty-panel">
            @if ($filters->hasAny())
                <span class="empty-panel__icon" aria-hidden="true"><x-icon name="search" :size="28" /></span>
                <p class="empty-panel__title">موردی با این مشخصات پیدا نشد.</p>
                <p class="empty-panel__text">فیلترها را تغییر دهید یا همهٔ فیلترها را پاک کنید.</p>
                <a class="btn btn--secondary" href="{{ route('properties.index') }}">پاک کردن فیلترها</a>
            @else
                <span class="empty-panel__icon" aria-hidden="true"><x-icon name="home" :size="28" /></span>
                <p class="empty-panel__title">هنوز ملکی ثبت نشده است.</p>
                <p class="empty-panel__text">نخستین فایل آژانس را با دکمهٔ زیر ثبت کنید.</p>
                <a class="btn btn--primary" href="{{ route('properties.create') }}">
                    <x-icon name="plus" />
                    ثبت ملک
                </a>
            @endif
        </div>
    @else
        <p class="results-count" aria-live="polite">
            {{ \App\Support\Digits::formatted($properties->total()) }} فایل یافت شد.
        </p>

        <div class="property-grid">
            @foreach ($properties as $property)
                @include('properties._card', ['property' => $property])
            @endforeach
        </div>

        @if ($properties->hasPages())
            <nav class="pagination" aria-label="صفحه‌بندی فایل‌ها">
                <p class="pagination__summary">
                    نمایش {{ \App\Support\Digits::formatted($properties->firstItem()) }}
                    تا {{ \App\Support\Digits::formatted($properties->lastItem()) }}
                    از {{ \App\Support\Digits::formatted($properties->total()) }} مورد
                </p>

                <ul class="pagination__list">
                    <li>
                        @if ($properties->onFirstPage())
                            <span class="pagination__link is-disabled" aria-disabled="true">قبلی</span>
                        @else
                            <a class="pagination__link" href="{{ $properties->previousPageUrl() }}" rel="prev">قبلی</a>
                        @endif
                    </li>

                    @php
                        $currentPage = $properties->currentPage();
                        $lastPage = $properties->lastPage();
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($lastPage, $currentPage + 2);
                    @endphp

                    @if ($startPage > 1)
                        <li>
                            <a class="pagination__link" href="{{ $properties->url(1) }}" aria-label="صفحهٔ اول">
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
                                <a class="pagination__link" href="{{ $properties->url($page) }}">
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
                            <a class="pagination__link" href="{{ $properties->url($lastPage) }}" aria-label="صفحهٔ آخر">
                                {{ \App\Support\Digits::toPersian($lastPage) }}
                            </a>
                        </li>
                    @endif

                    <li>
                        @if ($properties->hasMorePages())
                            <a class="pagination__link" href="{{ $properties->nextPageUrl() }}" rel="next">بعدی</a>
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