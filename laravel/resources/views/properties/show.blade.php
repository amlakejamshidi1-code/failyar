@extends('layouts.app')

@section('title', $property->title)

@section('content')
    <div class="detail-top">
        <a class="btn btn--ghost btn--sm" href="{{ route('properties.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت
        </a>

        <div class="detail-top__actions">
            <a class="btn btn--secondary btn--sm" href="{{ route('properties.edit', $property) }}">
                <x-icon name="pencil" :size="16" />
                ویرایش
            </a>

            @if ($property->isArchived())
                <form method="POST" action="{{ route('properties.restore', $property) }}" data-confirm="این ملک به فهرست فعال بازگردانده شود؟">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn--secondary btn--sm" type="submit">
                        <x-icon name="rotate" :size="16" />
                        بازگردانی
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('properties.archive', $property) }}" data-confirm="این ملک آرشیو شود؟ فایل از فهرست فعال پنهان می‌شود و بعداً قابل بازگردانی است.">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn--danger btn--sm" type="submit">
                        <x-icon name="archive" :size="16" />
                        آرشیو
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    <section class="detail-head" aria-labelledby="property-title">
        <div class="detail-head__main">
            <div class="detail-head__badges">
                <x-status-badge :status="$property->status" />
                <span class="badge badge--outline">{{ \App\Support\PropertyOptions::dealTypeLabel($property->deal_type) }}</span>
            </div>

            <h1 class="detail-title" id="property-title">{{ $property->title }}</h1>

            <p class="detail-sub">
                کد فایل <span dir="ltr">{{ $property->code }}</span>
                <span aria-hidden="true">·</span>
                {{ \App\Support\PropertyOptions::listingSectionLabel($property->listing_section) }}
                <span aria-hidden="true">·</span>
                {{ $property->area_name }}
            </p>
        </div>

        <div class="detail-price">
            <span class="detail-price__label">{{ $property->isForSale() ? 'قیمت فروش' : 'ودیعه' }}</span>
            <x-money class="detail-price__value" :amount="$property->headlineAmount()" />
            @if (! $property->isForSale() && $property->monthly_rent !== null)
                <span class="detail-price__extra">
                    اجارهٔ ماهانه:
                    <x-money :amount="$property->monthly_rent" />
                </span>
            @endif
            @if (! $property->isForSale() && $property->hasEquivalentRent())
                <span class="detail-price__extra">
                    اجارهٔ معادل (تخمینی):
                    <x-money :amount="$property->equivalent_rent" />
                </span>
            @endif
        </div>
    </section>

    @php
        $galleryImages = $property->images;
        $galleryCount = $galleryImages->count();
        $galleryPayload = $galleryImages->values()->map(fn ($image, $index) => [
            'url' => route('properties.images.show', [$property, $image]),
            'alt' => $property->title.' — تصویر '.\App\Support\Digits::toPersian($index + 1),
        ])->all();
    @endphp

    <section class="gallery" aria-label="تصاویر ملک" data-gallery>
        @if ($galleryCount === 0)
            @for ($slot = 1; $slot <= 5; $slot++)
                <div class="gallery__tile">
                    <x-icon name="image" :size="22" />
                    <span>بدون تصویر</span>
                </div>
            @endfor
        @else
            @for ($slot = 0; $slot < 5; $slot++)
                @if ($slot < 4 && $galleryImages->has($slot))
                    @php $galleryImage = $galleryImages->get($slot); @endphp
                    <button
                        class="gallery__tile gallery__tile--image"
                        type="button"
                        data-image-open="{{ $slot }}"
                        aria-label="نمایش تصویر {{ \App\Support\Digits::toPersian($slot + 1) }} از {{ \App\Support\Digits::toPersian($galleryCount) }}"
                    >
                        <img
                            src="{{ route('properties.images.thumb', [$property, $galleryImage]) }}"
                            alt="{{ $property->title }} — تصویر {{ \App\Support\Digits::toPersian($slot + 1) }}"
                            loading="lazy"
                            width="{{ $galleryImage->width }}"
                            height="{{ $galleryImage->height }}"
                        >
                    </button>
                @elseif ($slot === 4 && $galleryCount > 4)
                    <button
                        class="gallery__tile gallery__tile--more"
                        type="button"
                        data-image-open="4"
                        aria-label="نمایش {{ \App\Support\Digits::toPersian($galleryCount - 4) }} تصویر بیشتر"
                    >
                        <span>+{{ \App\Support\Digits::toPersian($galleryCount - 4) }}</span>
                        <small>تصویر</small>
                    </button>
                @else
                    <div class="gallery__tile">
                        <x-icon name="image" :size="22" />
                        <span>بدون تصویر</span>
                    </div>
                @endif
            @endfor
        @endif
    </section>

    <div class="detail-layout">
        <div class="detail-main">
            <section class="detail-panel" aria-label="اطلاعات تفصیلی ملک">
            <div class="tabs" role="tablist" aria-label="اطلاعات ملک">
                <button class="tabs__tab" id="tab-info" type="button" role="tab" aria-selected="true" aria-controls="panel-info" tabindex="0">
                    اطلاعات
                </button>
                <button class="tabs__tab" id="tab-amenities" type="button" role="tab" aria-selected="false" aria-controls="panel-amenities" tabindex="-1">
                    امکانات
                </button>
                <button class="tabs__tab" id="tab-description" type="button" role="tab" aria-selected="false" aria-controls="panel-description" tabindex="-1">
                    توضیحات
                </button>
                <span class="tabs__disabled" aria-disabled="true" title="پس از فعال‌شدن ماژول پیگیری">پیگیری‌ها</span>
            </div>

            <div class="tab-panel" id="panel-info" role="tabpanel" aria-labelledby="tab-info">
                <div class="info-columns">
                    <section class="info-column" aria-labelledby="specs-title">
                        <h2 class="info-column__title" id="specs-title">مشخصات</h2>

                        <dl class="spec-list">
                            <div class="spec"><dt>نوع ملک</dt><dd>{{ \App\Support\PropertyOptions::propertyTypeLabel($property->property_type) }}</dd></div>
                            <div class="spec"><dt>متراژ</dt><dd>{{ \App\Support\Digits::formatted((float) $property->area_sqm) }} متر</dd></div>
                            <div class="spec"><dt>تعداد اتاق</dt><dd>{{ $property->rooms === null ? '—' : \App\Support\Digits::formatted($property->rooms) }}</dd></div>
                            <div class="spec"><dt>طبقه</dt><dd>{{ $property->floor === null ? '—' : \App\Support\Digits::formatted($property->floor) }}</dd></div>
                            <div class="spec"><dt>تعداد کل طبقات</dt><dd>{{ $property->total_floors === null ? '—' : \App\Support\Digits::formatted($property->total_floors) }}</dd></div>
                            <div class="spec"><dt>سال ساخت</dt><dd>{{ $property->build_year === null ? '—' : \App\Support\Digits::toPersian($property->build_year) }}</dd></div>
                            <div class="spec"><dt>وضعیت</dt><dd>{{ \App\Support\PropertyOptions::statusLabel($property->status) }}</dd></div>
                            <div class="spec"><dt>تاریخ ثبت</dt><dd><x-jalali-date :value="$property->created_at" /></dd></div>
                            <div class="spec"><dt>آخرین به‌روزرسانی</dt><dd><x-jalali-date :value="$property->updated_at" with-time /></dd></div>
                            <div class="spec"><dt>مشاور مسئول</dt><dd>{{ $property->assignedUser?->name ?? '—' }}</dd></div>
                        </dl>
                    </section>

                    <section class="info-column" aria-labelledby="owner-title">
                        <h2 class="info-column__title" id="owner-title">مالک</h2>

                        <dl class="spec-list">
                            <div class="spec"><dt>نام</dt><dd>{{ $property->owner_name }}</dd></div>
                            <div class="spec">
                                <dt>شمارهٔ تماس</dt>
                                <dd><a class="ltr owner-phone" href="tel:{{ $property->owner_phone }}">{{ \App\Support\Digits::toPersian($property->owner_phone) }}</a></dd>
                            </div>
                            <div class="spec"><dt>نقش</dt><dd>مالک</dd></div>
                        </dl>

                        <div class="info-column__note">
                            <x-icon name="info" :size="16" />
                            <span>پروندهٔ مالک در ماژول مشتریان ساخته می‌شود؛ تا آن زمان اطلاعات مالک به‌صورت متن نگه‌داری می‌شود.</span>
                        </div>
                    </section>
                </div>

                @if ($property->address)
                    <div class="spec-block">
                        <h3 class="spec-block__title">نشانی</h3>
                        <p>{{ $property->address }}</p>
                    </div>
                @endif
            </div>

            <div class="tab-panel" id="panel-amenities" role="tabpanel" aria-labelledby="tab-amenities" hidden>
                <h2 class="tab-panel__title">امکانات و برچسب‌ها</h2>

                @php
                    $propertyAmenities = $property->amenities;
                    $propertyTags = $property->tags;
                    $amenitiesByGroup = $propertyAmenities->groupBy('group');
                    $knownGroupKeys = \App\Support\AmenityGroups::keys();
                    $extraGroupKeys = $amenitiesByGroup->keys()->diff($knownGroupKeys);
                @endphp

                @if ($propertyAmenities->isEmpty() && $propertyTags->isEmpty())
                    <p class="empty-state">امکانی یا برچسبی برای این ملک ثبت نشده است.</p>
                @else
                    @foreach ($knownGroupKeys as $groupKey)
                        @if ($amenitiesByGroup->has($groupKey))
                            <section class="amenity-group">
                                <h3 class="amenity-group__title">{{ \App\Support\AmenityGroups::label($groupKey) }}</h3>
                                <ul class="badge-list">
                                    @foreach ($amenitiesByGroup->get($groupKey) as $amenity)
                                        <li><span class="badge badge--outline">{{ $amenity->name }}</span></li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    @endforeach

                    @foreach ($extraGroupKeys as $groupKey)
                        <section class="amenity-group">
                            <h3 class="amenity-group__title">{{ \App\Support\AmenityGroups::label($groupKey) }}</h3>
                            <ul class="badge-list">
                                @foreach ($amenitiesByGroup->get($groupKey) as $amenity)
                                    <li><span class="badge badge--outline">{{ $amenity->name }}</span></li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach

                    @if ($propertyTags->isNotEmpty())
                        <section class="amenity-group">
                            <h3 class="amenity-group__title">برچسب‌ها</h3>
                            <ul class="badge-list">
                                @foreach ($propertyTags as $tag)
                                    <li><span class="badge badge--tag">{{ $tag->name }}</span></li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                @endif
            </div>

            <div class="tab-panel" id="panel-description" role="tabpanel" aria-labelledby="tab-description" hidden>
                <h2 class="tab-panel__title">توضیحات</h2>
                @if ($property->description)
                    <p class="description-text">{{ $property->description }}</p>
                @else
                    <p class="empty-state">توضیحی برای این ملک ثبت نشده است.</p>
                @endif
            </div>
            </section>
        </div>

        <aside class="detail-side" aria-label="کارهای مرتبط">
            <section class="side-card" aria-labelledby="followup-title">
                <div class="side-card__head">
                    <h2 class="side-card__title" id="followup-title">پیگیری بعدی</h2>
                    <span class="side-card__icon" aria-hidden="true"><x-icon name="clock" :size="18" /></span>
                </div>
                <p class="empty-state">هنوز پیگیری‌ای ثبت نشده است.</p>
                <button class="btn btn--secondary btn--block" type="button" disabled title="پس از فعال‌شدن ماژول پیگیری در دسترس می‌شود">
                    ثبت پیگیری
                </button>
            </section>

            <section class="side-card" aria-labelledby="match-title">
                <div class="side-card__head">
                    <h2 class="side-card__title" id="match-title">تطبیق با تقاضا</h2>
                    <span class="side-card__icon" aria-hidden="true"><x-icon name="matching" :size="18" /></span>
                </div>
                @if ($matchingSummary['total'] === 0)
                    <p class="empty-state">هنوز تقاضای فعالی در همین بخش و نوع معامله ثبت نشده است.</p>
                @else
                    <p class="empty-state">
                        {{ \App\Support\Digits::formatted($matchingSummary['match']) }} تقاضای سازگار از
                        {{ \App\Support\Digits::formatted($matchingSummary['total']) }} تقاضای هم‌بخش.
                        @if ($matchingSummary['fresh'] > 0)
                            <br>
                            <span class="side-card__fresh">
                                {{ \App\Support\Digits::formatted($matchingSummary['fresh']) }} تقاضا این ملک را تازه می‌بیند.
                            </span>
                        @endif
                    </p>
                @endif
                <a class="btn btn--secondary btn--block" href="{{ route('properties.matching', $property) }}">
                    <x-icon name="matching" :size="16" />
                    مشاهدهٔ تطبیق
                </a>
            </section>
        </aside>
    </div>

    @if ($galleryCount > 0)
        <dialog class="image-dialog" data-image-dialog aria-labelledby="image-dialog-title">
            <div class="image-dialog__head">
                <h2 class="image-dialog__title" id="image-dialog-title">{{ $property->title }}</h2>
                <button class="image-dialog__close" type="button" data-image-dialog-close aria-label="بستن نمایش تصویر">×</button>
            </div>

            <div class="image-dialog__stage">
                <button class="image-dialog__nav" type="button" data-image-dialog-prev aria-label="تصویر قبلی">›</button>
                <img class="image-dialog__img" data-image-dialog-img alt="">
                <button class="image-dialog__nav" type="button" data-image-dialog-next aria-label="تصویر بعدی">‹</button>
            </div>

            <p class="image-dialog__meta" data-image-dialog-meta></p>

            <script type="application/json" data-image-dialog-data>@json($galleryPayload)</script>
        </dialog>
    @endif

    <dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-title">
        <h2 class="confirm-dialog__title" id="confirm-title">تأیید عملیات</h2>
        <p class="confirm-dialog__text" data-confirm-text></p>
        <div class="confirm-dialog__actions">
            <button class="btn btn--secondary" type="button" data-confirm-cancel>انصراف</button>
            <button class="btn btn--danger" type="button" data-confirm-accept>تأیید</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/properties.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/property-images.js') }}" defer></script>
@endpush