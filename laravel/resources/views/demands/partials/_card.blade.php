@php
    $isClosed = $demand->isClosed();
    $priceSummary = \App\Support\DemandOptions::priceSummary($demand->min_price, $demand->max_price);
    $rentSummary = \App\Support\DemandOptions::rentSummary($demand->min_rent, $demand->max_rent);
    $areaSummary = \App\Support\DemandOptions::areaSummary($demand->min_area_sqm, $demand->max_area_sqm);
@endphp

<article class="demand-card{{ $isClosed ? ' demand-card--closed' : '' }}">
    <header class="demand-card__head">
        <span class="badge {{ $isClosed ? 'badge--muted' : 'badge--success' }}">
            <span class="badge__dot"></span>
            {{ $demand->statusLabel() }}
        </span>

        <div class="demand-card__titles">
            <h2 class="demand-card__name">
                <a href="{{ route('customers.show', $demand->customer_id) }}">{{ $demand->customer?->name ?? 'مشتری نامشخص' }}</a>
            </h2>
            <p class="demand-card__sub">
                {{ $demand->customer?->typeLabel() ?? 'متقاضی' }}
                <span aria-hidden="true">·</span>
                {{ \App\Support\PropertyOptions::dealTypeLabel($demand->deal_type) }}
                @if ($demand->property_type)
                    <span aria-hidden="true">·</span>
                    {{ \App\Support\PropertyOptions::propertyTypeLabel($demand->property_type) }}
                @endif
            </p>
        </div>
    </header>

    <dl class="demand-card__rows">
        <div class="demand-card__row">
            <dt>بخش</dt>
            <dd>{{ \App\Support\PropertyOptions::listingSectionLabel($demand->listing_section) }}</dd>
        </div>
        <div class="demand-card__row">
            <dt>محدوده</dt>
            <dd>{{ $demand->area_name ?: '—' }}</dd>
        </div>
        <div class="demand-card__row">
            <dt>{{ $demand->isForSale() ? 'بودجه' : 'ودیعه' }}</dt>
            <dd>{{ $priceSummary }}</dd>
        </div>
        @if ($rentSummary !== '—')
            <div class="demand-card__row">
                <dt>اجاره</dt>
                <dd>{{ $rentSummary }}</dd>
            </div>
        @endif
        <div class="demand-card__row">
            <dt>متراژ</dt>
            <dd>{{ $areaSummary }}</dd>
        </div>
    </dl>

    <footer class="demand-card__footer">
        @if ($isClosed)
            @can('reopen', $demand)
                <form method="POST" action="{{ route('demands.reopen', $demand) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn--secondary btn--block" type="submit">باز کردن تقاضا</button>
                </form>
            @else
                <span class="btn btn--secondary btn--block is-disabled" aria-disabled="true">باز کردن تقاضا</span>
            @endcan
        @else
            <a class="btn btn--primary btn--block" href="{{ route('demands.matching', $demand) }}">مشاهده تطبیق</a>
        @endif

        <div class="demand-card__actions">
            @can('update', $demand)
                <a class="demand-card__action" href="{{ route('demands.edit', $demand) }}">
                    <x-icon name="pencil" :size="14" />
                    ویرایش
                </a>
            @endcan

            @can('close', $demand)
                @if (! $isClosed)
                    <form method="POST" action="{{ route('demands.close', $demand) }}" data-confirm="این تقاضا بسته شود؟ بعداً می‌توانید بازش کنید.">
                        @csrf
                        @method('PATCH')
                        <button class="demand-card__action" type="submit">بستن تقاضا</button>
                    </form>
                @endif
            @endcan

            @can('delete', $demand)
                <form method="POST" action="{{ route('demands.destroy', $demand) }}" data-confirm="این تقاضا به آرشیو منتقل شود؟">
                    @csrf
                    @method('DELETE')
                    <button class="demand-card__action demand-card__action--danger" type="submit">حذف</button>
                </form>
            @endcan
        </div>
    </footer>
</article>
