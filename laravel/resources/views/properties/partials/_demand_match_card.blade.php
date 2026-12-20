@props(['property', 'card'])

@php
    $demand = $card['demand'];
    $status = $card['status'];
    $fresh = $card['fresh'];
@endphp

<article class="match-card match-card--{{ $status }}">
    <div class="match-card__cover">
        <span class="match-score" title="امتیاز تطبیق از ۱۰۰">
            {{ \App\Support\Digits::formatted($card['score']) }}
        </span>

        <span class="match-card__client" aria-hidden="true">
            {{ mb_substr((string) ($demand->customer?->name ?? 'م'), 0, 1) }}
        </span>

        <span class="match-pill match-pill--{{ $status }}">
            {{ \App\Support\DemandMatching::label($status) }}
        </span>

        @if ($fresh)
            <span class="match-fresh-badge" title="این ملک بعد از ثبت این تقاضا اضافه شده است">
                ملک تازه
            </span>
        @endif
    </div>

    <div class="match-card__body">
        <h2 class="match-card__title">
            @if ($demand->customer && ! $demand->customer->trashed())
                <a href="{{ route('customers.show', $demand->customer_id) }}">{{ $demand->customer->name }}</a>
            @else
                {{ $demand->customer?->name ?? 'مشتری نامشخص' }}
            @endif
        </h2>

        <p class="match-card__meta">{{ \App\Support\DemandOptions::summaryLine($demand) }}</p>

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
