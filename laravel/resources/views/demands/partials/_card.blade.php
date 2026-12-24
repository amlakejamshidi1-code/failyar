@php
    $isClosed = $demand->isClosed();
    $isArchived = $demand->trashed();
    $priceSummary = \App\Support\DemandOptions::priceSummary($demand->min_price, $demand->max_price);
    $rentSummary = \App\Support\DemandOptions::rentSummary($demand->min_rent, $demand->max_rent);
    $areaSummary = \App\Support\DemandOptions::areaSummary($demand->min_area_sqm, $demand->max_area_sqm);
@endphp

<article class="demand-card{{ $isArchived ? ' demand-card--archived' : ($isClosed ? ' demand-card--closed' : '') }}">
    <header class="demand-card__head">
        @if ($isArchived)
            <span class="badge badge--muted">
                <span class="badge__dot"></span>
                آرشیوشده
            </span>
        @else
            <span class="badge {{ $isClosed ? 'badge--muted' : 'badge--success' }}">
                <span class="badge__dot"></span>
                {{ $demand->statusLabel() }}
            </span>
        @endif

        <div class="demand-card__titles">
            <h2 class="demand-card__name">
                @php
                    // مشتریِ آرشیوشده صفحهٔ جزئیات ندارد (show بدون withTrashed است)؛
                    // لینک مرده بهتر از نام بی‌لینک نیست، پس فقط برای مشتری فعال لینک می‌دهیم.
                    $customerArchived = $demand->customer?->trashed() ?? false;
                @endphp
                @if ($isArchived || $customerArchived || ! $demand->customer)
                    {{ $demand->customer?->name ?? 'مشتری نامشخص' }}
                @else
                    <a href="{{ route('customers.show', $demand->customer_id) }}">{{ $demand->customer->name }}</a>
                @endif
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
        @if (($demand->matches_count ?? 0) > 0)
            <div class="demand-card__row">
                <dt>اتصال</dt>
                <dd>
                    @if ($isArchived)
                        {{ \App\Support\Digits::formatted($demand->matches_count) }} ملک متصل
                    @else
                        <a href="{{ route('demands.matching', $demand) }}">
                            {{ \App\Support\Digits::formatted($demand->matches_count) }} ملک متصل
                        </a>
                    @endif
                </dd>
            </div>
        @endif
    </dl>

    @if ($isClosed && ! $isArchived)
        <div class="demand-close-reason">
            <p class="demand-close-reason__line">
                <span class="demand-close-reason__label">دلیل بستن:</span>
                {{ $demand->closeReasonLabel() }}
            </p>
            @if ($demand->close_note)
                <p class="demand-close-reason__note">{{ $demand->close_note }}</p>
            @endif
        </div>
    @endif

    @if ($demand->tags->isNotEmpty() || $demand->amenities->isNotEmpty())
        <div class="demand-card__tags">
            @foreach ($demand->tags->take(3) as $tag)
                <span class="badge badge--tag">{{ $tag->name }}</span>
            @endforeach
            @if ($demand->tags->count() > 3)
                <span class="badge badge--outline">+{{ \App\Support\Digits::toPersian($demand->tags->count() - 3) }}</span>
            @endif
            @if ($demand->amenities->isNotEmpty())
                <span class="badge badge--outline">{{ \App\Support\Digits::toPersian($demand->amenities->count()) }} امکان</span>
            @endif
        </div>
    @endif

    <footer class="demand-card__footer">
        @if ($isArchived)
            {{-- رکورد آرشیوشده فقط بازگردانی دارد؛ مسیرهای تطبیق/ویرایش/بستن روی آن ۴۰۴ می‌دهند. --}}
            @can('restore', $demand)
                <form method="POST" action="{{ route('demands.restore', $demand) }}" data-confirm="این تقاضا به فهرست فعال بازگردانده شود؟">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn--secondary btn--block" type="submit">
                        <x-icon name="rotate" :size="16" />
                        بازگردانی
                    </button>
                </form>
            @else
                <span class="btn btn--secondary btn--block is-disabled" aria-disabled="true">بازگردانی</span>
            @endcan
        @else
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
                    @php
                        $closeFormOpen = (int) old('_close_target', 0) === (int) $demand->id
                            && ($errors->has('close_reason') || $errors->has('close_note'));
                    @endphp
                    @if (! $isClosed)
                        <details class="close-demand" @if ($closeFormOpen) open @endif>
                            <summary class="demand-card__action">بستن تقاضا</summary>
                            @include('demands.partials._close_form', [
                                'demand' => $demand,
                                'closeMode' => 'close',
                                'closeAction' => route('demands.close', $demand),
                            ])
                        </details>
                    @else
                        <details class="close-demand" @if ($closeFormOpen) open @endif>
                            <summary class="demand-card__action">تغییر دلیل بستن</summary>
                            @include('demands.partials._close_form', [
                                'demand' => $demand,
                                'closeMode' => 'edit',
                                'closeAction' => route('demands.close-reason', $demand),
                            ])
                        </details>
                    @endif
                @endcan

                @can('delete', $demand)
                    <form method="POST" action="{{ route('demands.destroy', $demand) }}" data-confirm="این تقاضا به آرشیو منتقل شود؟ بعداً از فیلتر «نمایش تقاضاهای آرشیوشده» قابل بازگردانی است.">
                        @csrf
                        @method('DELETE')
                        <button class="demand-card__action demand-card__action--danger" type="submit">حذف</button>
                    </form>
                @endcan
            </div>
        @endif
    </footer>
</article>
