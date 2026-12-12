@extends('layouts.app')

@section('title', 'تقویم و پیگیری')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">تقویم و پیگیری</h1>
            <p class="page-subtitle">پیگیری‌های آژانس را در تقویم شمسی ببینید و نتیجه را ثبت کنید.</p>
        </div>

        <div class="page-head__actions">
            <a class="btn btn--secondary btn--inline" href="{{ route('calendar.index') }}">این ماه</a>

            @can('create', \App\Models\FollowUp::class)
                <a class="btn btn--primary btn--inline" href="{{ route('follow-ups.create') }}">
                    <x-icon name="plus" />
                    پیگیری جدید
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

    <div class="calendar-layout">
        <section class="calendar-card" aria-labelledby="calendar-title">
            <div class="calendar-card__head">
                <h2 class="calendar-card__title" id="calendar-title">{{ $monthLabel }}</h2>

                <div class="calendar-nav">
                    <a class="calendar-nav__btn" href="{{ route('calendar.index', ['month' => $previousMonth]) }}" aria-label="ماه قبل">
                        <x-icon name="chevron-right" :size="18" />
                    </a>
                    <a class="calendar-nav__btn" href="{{ route('calendar.index', ['month' => $nextMonth]) }}" aria-label="ماه بعد">
                        <x-icon name="chevron-left" :size="18" />
                    </a>
                </div>
            </div>

            <div class="calendar-grid" role="table" aria-label="تقویم {{ $monthLabel }}">
                <div class="calendar-grid__row calendar-grid__row--head" role="row">
                    @foreach ($weekDays as $weekDay)
                        <div class="calendar-grid__weekday" role="columnheader">{{ $weekDay }}</div>
                    @endforeach
                </div>

                @foreach (array_chunk($grid, 7) as $week)
                    <div class="calendar-grid__row" role="row">
                        @foreach ($week as $day)
                            @if ($day === null)
                                <div class="calendar-day calendar-day--empty" role="cell" aria-hidden="true"></div>
                            @else
                                <div class="calendar-day @if ($todayDay === $day) calendar-day--today @endif" role="cell">
                                    <span class="calendar-day__number">{{ \App\Support\Digits::toPersian($day) }}</span>

                                    @php($dayEvents = $eventsByDay[$day] ?? [])
                                    @if ($dayEvents !== [])
                                        <div class="calendar-day__events">
                                            @foreach (array_slice($dayEvents, 0, 2) as $event)
                                                <a
                                                    class="event-pill event-pill--{{ $event->type }} @if ($event->isCompleted()) event-pill--done @endif"
                                                    href="{{ route('follow-ups.edit', $event) }}"
                                                    title="{{ $event->subjectLabel() }} — {{ \App\Support\Jalali::dateTime($event->due_at) }}"
                                                >{{ $event->typeLabel() }}@if ($event->customer) · {{ $event->customer->name }}@endif</a>
                                            @endforeach

                                            @if (count($dayEvents) > 2)
                                                <span class="event-pill event-pill--more">+{{ \App\Support\Digits::toPersian(count($dayEvents) - 2) }} مورد</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>

        <div class="calendar-side">
            <section class="panel follow-panel" aria-labelledby="overdue-title">
                <div class="panel__head">
                    <h2 class="panel__title" id="overdue-title">عقب‌افتاده</h2>
                    @if ($overdue->isNotEmpty())
                        <span class="badge badge--warning">{{ \App\Support\Digits::toPersian($overdue->count()) }}</span>
                    @endif
                </div>

                @if ($overdue->isEmpty())
                    <p class="empty-state">پیگیری عقب‌افتاده‌ای نیست.</p>
                @else
                    <ul class="follow-list">
                        @foreach ($overdue as $followUp)
                            @include('calendar.partials._entry', ['followUp' => $followUp, 'badge' => 'warning', 'badgeLabel' => 'عقب‌افتاده'])
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="panel follow-panel" aria-labelledby="today-title">
                <div class="panel__head">
                    <h2 class="panel__title" id="today-title">امروز</h2>
                    @if ($today->isNotEmpty())
                        <span class="badge badge--outline">{{ \App\Support\Digits::toPersian($today->count()) }}</span>
                    @endif
                </div>

                @if ($today->isEmpty())
                    <p class="empty-state">برای امروز پیگیری‌ای ثبت نشده است.</p>
                @else
                    <ul class="follow-list">
                        @foreach ($today as $followUp)
                            @include('calendar.partials._entry', [
                                'followUp' => $followUp,
                                'badge' => $followUp->isCompleted() ? 'muted' : 'success',
                                'badgeLabel' => $followUp->isCompleted() ? 'انجام‌شده' : 'فعال',
                            ])
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
