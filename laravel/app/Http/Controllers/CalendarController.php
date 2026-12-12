<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /**
     * تقویم شمسی پیگیری‌ها با فهرست عقب‌افتاده و امروز.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FollowUp::class);

        $user = $request->user();
        [$currentYear, $currentMonth] = Jalali::currentMonth();
        [$year, $month] = Jalali::parseMonthParam($request->query('month')) ?? [$currentYear, $currentMonth];

        $visible = FollowUp::query()->visibleTo($user);

        $events = (clone $visible)
            ->with(['customer:id,name', 'property:id,title', 'demand:id,customer_id'])
            ->where('due_at', '>=', $this->monthStart($year, $month))
            ->where('due_at', '<', $this->monthStart(...Jalali::shiftMonth($year, $month, 1)))
            ->orderBy('due_at')
            ->get();

        $eventsByDay = [];

        foreach ($events as $event) {
            $eventsByDay[$this->tehranDay($event)][] = $event;
        }

        [$todayStart, $todayEnd] = $this->todayBounds();

        $overdue = (clone $visible)
            ->pending()
            ->with(['customer:id,name', 'property:id,title'])
            ->where('due_at', '<', $todayStart)
            ->orderBy('due_at')
            ->limit(10)
            ->get();

        $today = (clone $visible)
            ->with(['customer:id,name', 'property:id,title'])
            ->where('due_at', '>=', $todayStart)
            ->where('due_at', '<', $todayEnd)
            ->orderBy('completed_at')
            ->orderBy('due_at')
            ->limit(10)
            ->get();

        return view('calendar.index', [
            'year' => $year,
            'month' => $month,
            'monthLabel' => Jalali::monthLabel($year, $month),
            'previousMonth' => $this->monthParam(...Jalali::shiftMonth($year, $month, -1)),
            'nextMonth' => $this->monthParam(...Jalali::shiftMonth($year, $month, 1)),
            'isCurrentMonth' => $year === $currentYear && $month === $currentMonth,
            'todayDay' => $this->todayDay($year, $month, $currentYear, $currentMonth),
            'grid' => Jalali::monthGrid($year, $month),
            'weekDays' => Jalali::WEEKDAYS,
            'eventsByDay' => $eventsByDay,
            'overdue' => $overdue,
            'today' => $today,
        ]);
    }

    private function monthStart(int $year, int $month): CarbonImmutable
    {
        [$gy, $gm, $gd] = Jalali::toGregorian($year, $month, 1);

        return CarbonImmutable::create($gy, $gm, $gd, 0, 0, 0, 'Asia/Tehran')->utc();
    }

    private function monthParam(int $year, int $month): string
    {
        return sprintf('%04d-%02d', $year, $month);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function todayBounds(): array
    {
        $start = CarbonImmutable::now('Asia/Tehran')->startOfDay()->utc();

        return [$start, $start->addDay()];
    }

    private function tehranDay(FollowUp $followUp): int
    {
        $tehran = $followUp->due_at->setTimezone('Asia/Tehran');

        [, , $day] = Jalali::fromGregorian((int) $tehran->format('Y'), (int) $tehran->format('n'), (int) $tehran->format('j'));

        return $day;
    }

    private function todayDay(int $year, int $month, int $currentYear, int $currentMonth): ?int
    {
        if ($year !== $currentYear || $month !== $currentMonth) {
            return null;
        }

        $now = CarbonImmutable::now('Asia/Tehran');

        [, , $day] = Jalali::fromGregorian((int) $now->format('Y'), (int) $now->format('n'), (int) $now->format('j'));

        return $day;
    }
}
