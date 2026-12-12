<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\FollowUp;
use App\Models\Property;
use App\Support\Navigation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * صفحهٔ داشبورد داخل پوستهٔ مشترک برنامه.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $visibleProperties = Property::query()->visibleTo($user);

        $activePropertyCount = (clone $visibleProperties)
            ->where('status', Property::STATUS_ACTIVE)
            ->count();

        $activeDemandCount = Demand::query()
            ->visibleTo($user)
            ->active()
            ->count();

        [$todayStart, $todayEnd] = $this->todayBounds();

        $followUpTodayCount = FollowUp::query()
            ->visibleTo($user)
            ->pending()
            ->where('due_at', '>=', $todayStart)
            ->where('due_at', '<', $todayEnd)
            ->count();

        $overdueFollowUpCount = FollowUp::query()
            ->visibleTo($user)
            ->pending()
            ->where('due_at', '<', $todayStart)
            ->count();

        $todayFollowUps = FollowUp::query()
            ->visibleTo($user)
            ->with(['customer:id,name', 'property:id,title'])
            ->where('due_at', '>=', $todayStart)
            ->where('due_at', '<', $todayEnd)
            ->orderBy('completed_at')
            ->orderBy('due_at')
            ->limit(5)
            ->get();

        $topProperties = (clone $visibleProperties)
            ->active()
            ->orderByRaw('COALESCE(sale_price, deposit_amount, 0) DESC')
            ->limit(5)
            ->get();

        $recentProperties = (clone $visibleProperties)
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', [
            'user' => $user,
            'agency' => $user->agency,
            'appNavigation' => Navigation::groups($user),
            'activePropertyCount' => $activePropertyCount,
            'activeDemandCount' => $activeDemandCount,
            'followUpTodayCount' => $followUpTodayCount,
            'overdueFollowUpCount' => $overdueFollowUpCount,
            'todayFollowUps' => $todayFollowUps,
            'topProperties' => $topProperties,
            'recentProperties' => $recentProperties,
        ]);
    }

    /**
     * @return array{0: \Carbon\CarbonImmutable, 1: \Carbon\CarbonImmutable}
     */
    private function todayBounds(): array
    {
        $start = \Carbon\CarbonImmutable::now('Asia/Tehran')->startOfDay()->utc();

        return [$start, $start->addDay()];
    }
}
