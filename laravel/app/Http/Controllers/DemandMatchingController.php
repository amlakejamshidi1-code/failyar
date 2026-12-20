<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\DemandPropertyMatch;
use App\Models\Property;
use App\Support\DemandMatching;
use App\Support\DemandOptions;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DemandMatchingController extends Controller
{
    private const PER_PAGE = 24;

    /**
     * صفحهٔ تطبیق یک تقاضا با ملک‌های کاندید.
     */
    public function show(Request $request, Demand $demand): View
    {
        $this->authorize('matching', $demand);

        $user = $request->user();
        $demand->load('customer');

        $includeArchived = $request->boolean('archived');
        $areaFilter = $this->stringQuery($request, 'area');
        $priceKey = $this->stringQuery($request, 'price');
        $sizeKey = $this->stringQuery($request, 'size');

        $candidates = DemandMatching::candidatesQuery($demand, $user)
            ->when(! $includeArchived, fn ($query) => $query->active())
            ->get();

        $connectedIds = $demand->matches()
            ->pluck('property_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $counts = DemandMatching::counts($demand, $candidates, $connectedIds);

        $cards = $candidates
            ->map(function (Property $property) use ($demand, $connectedIds): array {
                $evaluation = DemandMatching::evaluate($demand, $property);
                $connected = in_array((int) $property->id, $connectedIds, true);

                return [
                    'property' => $property,
                    'status' => $evaluation['status'],
                    'reason' => $evaluation['reason'],
                    'score' => $evaluation['score'],
                    'connected' => $connected,
                    'fresh' => DemandMatching::isFresh($demand, $property, $connected),
                ];
            })
            ->filter(fn (array $card): bool => $this->passesFilters($card['property'], $areaFilter, $priceKey, $sizeKey))
            ->sortBy(fn (array $card): string => sprintf(
                '%03d-%012d',
                999 - $card['score'],
                9_999_999_999_999 - (int) $card['property']->created_at?->timestamp
            ))
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();

        $paginator = new LengthAwarePaginator(
            $cards->forPage($page, self::PER_PAGE)->values(),
            $cards->count(),
            self::PER_PAGE,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('demands.matching', [
            'demand' => $demand,
            'cards' => $paginator,
            'counts' => $counts,
            'areas' => $this->areaOptions($candidates),
            'priceRanges' => DemandOptions::PRICE_RANGES,
            'sizeRanges' => DemandOptions::SIZE_RANGES,
            'filters' => [
                'archived' => $includeArchived,
                'area' => $areaFilter,
                'price' => $priceKey,
                'size' => $sizeKey,
            ],
            'rangeLabels' => [
                'price' => DemandOptions::priceLabel($demand->deal_type),
            ],
        ]);
    }

    /**
     * اتصال صریح یک ملک به تقاضا.
     */
    public function connect(Request $request, Demand $demand, Property $property): RedirectResponse
    {
        $this->authorize('connect', $demand);
        $this->authorize('view', $property);

        if ($demand->isClosed()) {
            return back()->withErrors(['matching' => 'تقاضای بسته‌شده قابل اتصال نیست؛ ابتدا آن را باز کنید.']);
        }

        if ($property->isArchived()) {
            return back()->withErrors(['matching' => 'ملک آرشیوشده قابل اتصال نیست.']);
        }

        if ($property->listing_section !== $demand->listing_section
            || $property->deal_type !== $demand->deal_type) {
            return back()->withErrors(['matching' => 'این ملک با بخش یا نوع معاملهٔ تقاضا هم‌خوان نیست.']);
        }

        $classification = DemandMatching::classify($demand, $property);

        if ($classification['status'] === DemandMatching::MISMATCH) {
            return back()->withErrors([
                'matching' => 'این ملک خارج از بازهٔ تقاضاست؛ ابتدا بازهٔ تقاضا را اصلاح کنید.',
            ]);
        }

        $exists = $demand->matches()->where('property_id', $property->id)->exists();

        if ($exists) {
            return back()->withErrors(['matching' => 'این ملک قبلاً به این تقاضا متصل شده است.']);
        }

        $user = $request->user();

        try {
            $match = new DemandPropertyMatch;
            $match->agency_id = $user->agency_id;
            $match->demand_id = $demand->id;
            $match->property_id = $property->id;
            $match->connected_by_user_id = $user->id;
            $match->save();
        } catch (QueryException $exception) {
            // ایندکس یکتا در برابر درخواست هم‌زمان محافظت می‌کند.
            if ($exception->getCode() === '23000') {
                return back()->withErrors(['matching' => 'این ملک قبلاً به این تقاضا متصل شده است.']);
            }

            throw $exception;
        }

        return back()->with('status', 'ملک به تقاضا متصل شد.');
    }

    /**
     * قطع اتصال ملک از تقاضا.
     */
    public function disconnect(Demand $demand, Property $property): RedirectResponse
    {
        $this->authorize('connect', $demand);

        $demand->matches()->where('property_id', $property->id)->delete();

        return back()->with('status', 'اتصال ملک قطع شد.');
    }

    /**
     * @param  Collection<int, Property>  $candidates
     * @return list<string>
     */
    private function areaOptions($candidates): array
    {
        return $candidates
            ->pluck('area_name')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function passesFilters(Property $property, string $area, string $priceKey, string $sizeKey): bool
    {
        if ($area !== '') {
            $haystack = (string) $property->area_name;

            if (mb_stripos($haystack, $area) === false) {
                return false;
            }
        }

        $priceBounds = DemandOptions::priceBounds($priceKey);

        if ($priceBounds !== null) {
            $amount = $property->headlineAmount();

            // ملک بدون قیمت حذف نمی‌شود؛ همان «نامشخص» است که باید بررسی شود.
            if ($amount !== null && $this->outside($amount, $priceBounds[0], $priceBounds[1])) {
                return false;
            }
        }

        $sizeBounds = DemandOptions::sizeBounds($sizeKey);

        if ($sizeBounds !== null) {
            $areaSqm = $property->area_sqm === null ? null : (float) $property->area_sqm;

            if ($areaSqm !== null && $this->outside($areaSqm, $sizeBounds[0], $sizeBounds[1])) {
                return false;
            }
        }

        return true;
    }

    private function outside(int|float $value, int|float|null $min, int|float|null $max): bool
    {
        if ($min !== null && $value < $min) {
            return true;
        }

        return $max !== null && $value > $max;
    }

    private function stringQuery(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, 120) : '';
    }
}
