@php
    $isArchived = $property->isArchived();
    $headline = $property->headlineAmount();
    $cover = $property->coverImage;
@endphp

<article class="property-card{{ $isArchived ? ' property-card--archived' : '' }}">
    <div class="property-card__media{{ $cover ? ' property-card__media--photo' : '' }}" aria-hidden="true">
        @if ($cover)
            <img
                class="property-card__cover"
                src="{{ route('properties.images.thumb', [$property, $cover]) }}"
                alt=""
                loading="lazy"
                width="{{ $cover->width }}"
                height="{{ $cover->height }}"
            >
        @else
            <x-icon name="image" :size="26" />
            <span class="property-card__media-text">بدون تصویر</span>
        @endif
        <span class="property-card__code" dir="ltr">{{ $property->code }}</span>
    </div>

    <div class="property-card__body">
        <h2 class="property-card__title">
            <a
                class="property-card__stretch"
                href="{{ route('properties.show', $property) }}"
                aria-label="مشاهدهٔ {{ $property->title }} — کد {{ $property->code }}"
            >{{ $property->title }}</a>
        </h2>

        <p class="property-card__price">
            @if ($property->isForSale())
                <x-money :amount="$headline" />
            @else
                <span class="property-card__price-label">ودیعه</span>
                <x-money :amount="$headline" />
            @endif
        </p>

        @if (! $property->isForSale() && $property->monthly_rent !== null)
            <p class="property-card__subprice">
                اجارهٔ ماهانه:
                <x-money :amount="$property->monthly_rent" />
            </p>
        @endif

        <p class="property-card__meta">
            <span>{{ \App\Support\Digits::formatted((float) $property->area_sqm) }} متر</span>
            @if ($property->rooms !== null)
                <span>{{ \App\Support\Digits::formatted($property->rooms) }} {{ $property->rooms === 0 ? '(بدون اتاق)' : 'اتاق' }}</span>
            @endif
            <span>{{ $property->area_name }}</span>
        </p>

        <div class="property-card__tags">
            <span class="badge badge--outline">{{ \App\Support\PropertyOptions::listingSectionLabel($property->listing_section) }}</span>
            <span class="badge badge--outline">{{ \App\Support\PropertyOptions::propertyTypeLabel($property->property_type) }}</span>
        </div>

        @if ($property->tags->isNotEmpty())
            <div class="property-card__tags property-card__tags--labels">
                @foreach ($property->tags->take(3) as $tag)
                    <span class="badge badge--tag">{{ $tag->name }}</span>
                @endforeach
                @if ($property->tags->count() > 3)
                    <span class="badge badge--outline">+{{ \App\Support\Digits::toPersian($property->tags->count() - 3) }}</span>
                @endif
            </div>
        @endif
    </div>

    <footer class="property-card__footer">
        @if ($isArchived)
            <span class="badge badge--muted property-card__archived-badge">
                <span class="badge__dot"></span>
                آرشیوشده
            </span>
            @can('restore', $property)
                <form class="property-card__restore" method="POST" action="{{ route('properties.restore', $property) }}" data-confirm="این ملک به فهرست فعال بازگردانده شود؟">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn--secondary btn--block" type="submit">
                        <x-icon name="rotate" :size="16" />
                        بازگردانی
                    </button>
                </form>
            @else
                <span class="btn btn--secondary btn--block is-disabled property-card__restore" aria-disabled="true">بازگردانی</span>
            @endcan
        @else
            <span class="property-card__more">
                جزئیات
                <x-icon name="chevron-left" :size="16" />
            </span>
            <x-status-badge :status="$property->status" />
        @endif
    </footer>
</article>
