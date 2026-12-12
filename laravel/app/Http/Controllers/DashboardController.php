<?php

namespace App\Http\Controllers;

use App\Models\Demand;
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
            'topProperties' => $topProperties,
            'recentProperties' => $recentProperties,
        ]);
    }
}
