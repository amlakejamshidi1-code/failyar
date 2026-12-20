<?php

namespace Tests\Unit;

use App\Models\Demand;
use App\Models\Property;
use App\Support\DemandMatching;
use PHPUnit\Framework\TestCase;

class DemandMatchingScoreTest extends TestCase
{
    public function test_sale_at_budget_floor_and_area_in_range_scores_full(): void
    {
        $demand = $this->saleDemand();
        $property = $this->saleProperty(['sale_price' => 3_000_000_000, 'area_sqm' => 100]);

        $result = DemandMatching::evaluate($demand, $property);

        $this->assertSame(DemandMatching::MATCH, $result['status']);
        $this->assertSame(100, $result['score']);
    }

    public function test_sale_at_budget_ceiling_scores_lower_than_floor(): void
    {
        $demand = $this->saleDemand();
        $cheap = $this->saleProperty(['sale_price' => 3_000_000_000, 'area_sqm' => 100]);
        $mid = $this->saleProperty(['sale_price' => 4_500_000_000, 'area_sqm' => 100]);
        $cap = $this->saleProperty(['sale_price' => 6_000_000_000, 'area_sqm' => 100]);

        // قیمت ۶۰ وزن، متراژ ۴۰: در کف ۱۰۰، در میانه ۹۱، در سقف ۸۲.
        $this->assertSame(100, DemandMatching::score($demand, $cheap));
        $this->assertSame(91, DemandMatching::score($demand, $mid));
        $this->assertSame(82, DemandMatching::score($demand, $cap));
    }

    public function test_within_range_cheaper_property_outscores_expensive_one(): void
    {
        $demand = $this->saleDemand();
        $cheaper = $this->saleProperty(['sale_price' => 3_500_000_000, 'area_sqm' => 100]);
        $expensive = $this->saleProperty(['sale_price' => 5_500_000_000, 'area_sqm' => 100]);

        $this->assertGreaterThan(
            DemandMatching::score($demand, $expensive),
            DemandMatching::score($demand, $cheaper)
        );
    }

    public function test_area_has_no_directionality(): void
    {
        $demand = $this->saleDemand();
        $small = $this->saleProperty(['sale_price' => 3_000_000_000, 'area_sqm' => 80]);
        $large = $this->saleProperty(['sale_price' => 3_000_000_000, 'area_sqm' => 150]);

        $this->assertSame(DemandMatching::score($demand, $small), DemandMatching::score($demand, $large));
    }

    public function test_missing_price_is_unknown_with_thirty_percent_weight(): void
    {
        $demand = $this->saleDemand();
        $property = $this->saleProperty(['sale_price' => null, 'area_sqm' => 100]);

        $result = DemandMatching::evaluate($demand, $property);

        // ۶۰×۰٫۳ + ۴۰×۱ = ۵۸
        $this->assertSame(DemandMatching::UNKNOWN, $result['status']);
        $this->assertSame(58, $result['score']);
    }

    public function test_out_of_range_is_mismatch_capped_below_unknown(): void
    {
        $demand = $this->saleDemand();
        $property = $this->saleProperty(['sale_price' => 9_000_000_000, 'area_sqm' => 100]);

        $result = DemandMatching::evaluate($demand, $property);

        $this->assertSame(DemandMatching::MISMATCH, $result['status']);
        $this->assertLessThan(25, $result['score']);
    }

    public function test_demand_without_any_range_scores_25(): void
    {
        $demand = $this->saleDemand([
            'min_price' => null,
            'max_price' => null,
            'min_area_sqm' => null,
            'max_area_sqm' => null,
        ]);
        $property = $this->saleProperty(['sale_price' => 5_000_000_000, 'area_sqm' => 100]);

        $result = DemandMatching::evaluate($demand, $property);

        $this->assertSame(DemandMatching::UNKNOWN, $result['status']);
        $this->assertSame(25, $result['score']);
    }

    public function test_rent_uses_deposit_rent_and_area_weights(): void
    {
        $demand = $this->rentDemand();

        // وزن‌ها ۳۵+۳۵+۴۰=۱۱۰ و نرمال می‌شوند: در کف ۱۰۰، در سقف
        // (۳۵×۰٫۷ + ۳۵×۰٫۷ + ۴۰) ÷ ۱۱۰ = ۸۱.
        $floor = $this->rentProperty([
            'deposit_amount' => 500_000_000,
            'monthly_rent' => 10_000_000,
            'area_sqm' => 100,
        ]);
        $cap = $this->rentProperty([
            'deposit_amount' => 2_000_000_000,
            'monthly_rent' => 30_000_000,
            'area_sqm' => 100,
        ]);

        $this->assertSame(100, DemandMatching::score($demand, $floor));
        $this->assertSame(81, DemandMatching::score($demand, $cap));
    }

    public function test_rent_missing_deposit_is_unknown_and_below_match(): void
    {
        $demand = $this->rentDemand();
        $missing = $this->rentProperty([
            'deposit_amount' => null,
            'monthly_rent' => 10_000_000,
            'area_sqm' => 100,
        ]);
        $match = $this->rentProperty([
            'deposit_amount' => 2_000_000_000,
            'monthly_rent' => 30_000_000,
            'area_sqm' => 100,
        ]);

        $result = DemandMatching::evaluate($demand, $missing);

        $this->assertSame(DemandMatching::UNKNOWN, $result['status']);
        $this->assertSame(69, $result['score']);
        $this->assertGreaterThan($result['score'], DemandMatching::score($demand, $match));
    }

    public function test_demand_with_only_price_range_normalizes_by_its_own_weight(): void
    {
        $demand = $this->saleDemand(['min_area_sqm' => null, 'max_area_sqm' => null]);
        $property = $this->saleProperty(['sale_price' => 3_000_000_000, 'area_sqm' => null]);

        $this->assertSame(100, DemandMatching::score($demand, $property));
    }

    public function test_status_and_score_never_contradict(): void
    {
        $demand = $this->saleDemand();
        $cases = [
            'match' => $this->saleProperty(['sale_price' => 6_000_000_000, 'area_sqm' => 150]),
            'unknown' => $this->saleProperty(['sale_price' => null, 'area_sqm' => null]),
            'mismatch' => $this->saleProperty(['sale_price' => 9_000_000_000, 'area_sqm' => 100]),
        ];

        $match = DemandMatching::evaluate($demand, $cases['match'])['score'];
        $unknown = DemandMatching::evaluate($demand, $cases['unknown'])['score'];
        $mismatch = DemandMatching::evaluate($demand, $cases['mismatch'])['score'];

        $this->assertGreaterThan($unknown, $match);
        $this->assertGreaterThan($mismatch, $unknown);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function saleDemand(array $attributes = []): Demand
    {
        $demand = new Demand;
        $demand->forceFill(array_merge([
            'agency_id' => 1,
            'listing_section' => 'residential',
            'deal_type' => Property::DEAL_SALE,
            'min_price' => 3_000_000_000,
            'max_price' => 6_000_000_000,
            'min_rent' => null,
            'max_rent' => null,
            'min_area_sqm' => 80,
            'max_area_sqm' => 150,
        ], $attributes));

        return $demand;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function rentDemand(array $attributes = []): Demand
    {
        return $this->saleDemand(array_merge([
            'deal_type' => Property::DEAL_RENT,
            'min_price' => 500_000_000,
            'max_price' => 2_000_000_000,
            'min_rent' => 10_000_000,
            'max_rent' => 30_000_000,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function saleProperty(array $attributes = []): Property
    {
        $property = new Property;
        $property->forceFill(array_merge([
            'agency_id' => 1,
            'listing_section' => 'residential',
            'deal_type' => Property::DEAL_SALE,
            'sale_price' => null,
            'deposit_amount' => null,
            'monthly_rent' => null,
            'area_sqm' => null,
        ], $attributes));

        return $property;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function rentProperty(array $attributes = []): Property
    {
        return $this->saleProperty(array_merge([
            'deal_type' => Property::DEAL_RENT,
        ], $attributes));
    }
}
