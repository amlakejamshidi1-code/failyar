<?php

namespace App\Http\Controllers;

use App\Models\Demand;
use App\Models\Property;
use App\Support\DemandOptions;
use App\Support\PropertyMatching;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * تطبیق معکوس: از یک ملک به تقاضاهای فعال سازگار با آن.
 *
 * موتور همان DemandMatching است و امتیاز و وضعیت هیچ‌جا ذخیره نمی‌شود؛ پس
 * نتیجهٔ این صفحه از صفحهٔ تقاضا جدا نمی‌افتد.
 */
class PropertyMatchingController extends Controller
{
    private const PER_PAGE = 24;

    public function show(Request $request, Property $property): View
    {
        $this->authorize('matching', $property);

        $user = $request->user();
        $property->load('assignedUser');

        $areaFilter = $this->stringQuery($request, 'area');
        $priceKey = $this->stringQuery($request, 'price');
        $sizeKey = $this->stringQuery($request, 'size');

        $candidates = PropertyMatching::candidatesQuery($property, $user)
            ->with('customer')
            ->latest('id')
            ->limit(PropertyMatching::CANDIDATE_LIMIT)
            ->get();

        $connectedIds = $property->matches()
            ->pluck('demand_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $counts = PropertyMatching::counts($property, $candidates, $connectedIds);

        $cards = PropertyMatching::cards($property, $candidates, $connectedIds);

        $cards = collect($cards)
            ->filter(fn (array $card): bool => PropertyMatching::passesArea($card['demand'], $areaFilter)
                && PropertyMatching::passesPrice($card['demand'], DemandOptions::priceBounds($priceKey))
                && PropertyMatching::passesSize($card['demand'], DemandOptions::sizeBounds($sizeKey)))
            // امتیاز نزولی، سپس تازگی تقاضا.
            ->sortBy(fn (array $card): string => sprintf(
                '%03d-%012d',
                999 - $card['score'],
                9_999_999_999_999 - (int) $card['demand']->created_at?->timestamp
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

        return view('properties.matching', [
            'property' => $property,
            'cards' => $paginator,
            'counts' => $counts,
            'areas' => $this->areaOptions($candidates),
            'priceRanges' => DemandOptions::PRICE_RANGES,
            'sizeRanges' => DemandOptions::SIZE_RANGES,
            'filters' => [
                'area' => $areaFilter,
                'price' => $priceKey,
                'size' => $sizeKey,
            ],
            'rangeLabels' => [
                'price' => DemandOptions::priceLabel($property->deal_type),
            ],
        ]);
    }

    /**
     * @param  Collection<int, Demand>  $candidates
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

    private function stringQuery(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, 120) : '';
    }
}
