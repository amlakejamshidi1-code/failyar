<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Support\DemandMatching;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * نمای کلی تطبیق: تقاضاهای باز با شمارش مطابق/نامشخص/ناسازگار.
 *
 * این صفحه جای منوی انتخاب ساده را می‌گیرد تا مدیر بداند کدام تقاضا
 * واقعاً کاندید دارد و کدام بی‌نتیجه مانده است.
 */
class MatchingOverviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('viewAny', Demand::class);

        $user = $request->user();

        $demands = Demand::query()
            ->visibleTo($user)
            ->active()
            ->with('customer')
            ->latest()
            ->limit(100)
            ->get();

        return view('matching.index', [
            'demands' => $demands,
            'counts' => DemandMatching::summarize($demands, $user),
        ]);
    }
}
