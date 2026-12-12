<?php

namespace TestsUnit;

use App\Models\Demand;
use App\Models\Property;
use App\Support\DemandMatching;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class DemandMatchingTest extends TestCase
{
    public function test_sale_property_inside_budget_and_area_matches(): void
    {
        $demand = $this->demand([
            'deal_type' => Property::DEAL_SALE,
            'min_price' => 3_000_000_000,
            'max_price' => 6_000_000_000,
            'min_area_sqm' => 80,
            'max_area_sqm' => 150,
        ]);

        $property = $this->property([
            'deal_type' => Property::DEAL_SALE,
            'sale_price' => 5_000_000_000,
            'area_sqm' => 120,
        ]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::MATCH, $result['status']);
        $this->assertStringContainsString('قیمت', $result['reason']);
    }

    public function test_price_above_budget_is_mismatch(): void
    {
        $demand = $this->demand(['max_price' => 4_000_000_000, 'min_price' => null]);
        $property = $this->property(['sale_price' => 7_000_000_000]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::MISMATCH, $result['status']);
        $this->assertStringContainsString('بالاتر', $result['reason']);
    }

    public function test_price_below_budget_is_mismatch(): void
    {
        $demand = $this->demand(['min_price' => 4_000_000_000, 'max_price' => null]);
        $property = $this->property(['sale_price' => 1_000_000_000]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::MISMATCH, $result['status']);
        $this->assertStringContainsString('پایین‌تر', $result['reason']);
    }

    public function test_missing_price_is_unknown(): void
    {
        $demand = $this->demand(['max_price' => 4_000_000_000]);
        $property = $this->property(['sale_price' => null]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::UNKNOWN, $result['status']);
        $this->assertStringContainsString('ثبت‌نشده', $result['reason']);
    }

    public function test_demand_without_any_range_is_unknown(): void
    {
        $demand = $this->demand([
            'min_price' => null,
            'max_price' => null,
            'min_area_sqm' => null,
            'max_area_sqm' => null,
        ]);

        $property = $this->property(['sale_price' => 5_000_000_000, 'area_sqm' => 120]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::UNKNOWN, $result['status']);
    }

    public function test_rent_compares_both_deposit_and_monthly_rent(): void
    {
        $demand = $this->demand([
            'deal_type' => Property::DEAL_RENT,
            'min_price' => 500_000_000,
            'max_price' => 2_000_000_000,
            'min_rent' => 10_000_000,
            'max_rent' => 30_000_000,
        ]);

        $property = $this->property([
            'deal_type' => Property::DEAL_RENT,
            'deposit_amount' => 1_500_000_000,
            'monthly_rent' => 45_000_000,
        ]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::MISMATCH, $result['status']);
        $this->assertStringContainsString('اجارهٔ ماهانه', $result['reason']);
        $this->assertStringContainsString('بالاتر', $result['reason']);
    }

    public function test_rent_with_deposit_and_rent_in_range_matches(): void
    {
        $demand = $this->demand([
            'deal_type' => Property::DEAL_RENT,
            'min_price' => 500_000_000,
            'max_price' => 2_000_000_000,
            'min_rent' => 10_000_000,
            'max_rent' => 30_000_000,
        ]);

        $property = $this->property([
            'deal_type' => Property::DEAL_RENT,
            'deposit_amount' => 1_000_000_000,
            'monthly_rent' => 20_000_000,
        ]);

        $this->assertSame(DemandMatching::MATCH, DemandMatching::classify($demand, $property)['status']);
    }

    public function test_area_out_of_range_is_mismatch(): void
    {
        $demand = $this->demand([
            'min_area_sqm' => 90,
            'max_area_sqm' => 120,
        ]);

        $property = $this->property([
            'sale_price' => 5_000_000_000,
            'area_sqm' => 200,
        ]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::MISMATCH, $result['status']);
        $this->assertStringContainsString('متراژ', $result['reason']);
    }

    public function test_mismatch_wins_over_missing_data(): void
    {
        $demand = $this->demand([
            'min_area_sqm' => 200,
            'max_area_sqm' => null,
            'min_price' => null,
            'max_price' => null,
        ]);

        $property = $this->property([
            'sale_price' => null,
            'area_sqm' => 120,
        ]);

        $result = DemandMatching::classify($demand, $property);

        $this->assertSame(DemandMatching::MISMATCH, $result['status']);
    }

    public function test_counts_groups_all_three_statuses(): void
    {
        $demand = $this->demand([
            'min_price' => 3_000_000_000,
            'max_price' => 6_000_000_000,
            'min_area_sqm' => 80,
            'max_area_sqm' => 150,
        ]);

        $properties = new Collection([
            $this->property(['sale_price' => 4_000_000_000, 'area_sqm' => 100]),
            $this->property(['sale_price' => null, 'area_sqm' => 100]),
            $this->property(['sale_price' => 9_000_000_000, 'area_sqm' => 100]),
        ]);

        $counts = DemandMatching::counts($demand, $properties);

        $this->assertSame(1, $counts['match']);
        $this->assertSame(1, $counts['unknown']);
        $this->assertSame(1, $counts['mismatch']);
        $this->assertSame(3, $counts['total']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function demand(array $attributes): Demand
    {
        $demand = new Demand;
        $demand->forceFill(array_merge([
            'agency_id' => 1,
            'listing_section' => 'residential',
            'deal_type' => Property::DEAL_SALE,
            'min_price' => null,
            'max_price' => null,
            'min_rent' => null,
            'max_rent' => null,
            'min_area_sqm' => null,
            'max_area_sqm' => null,
        ], $attributes));

        return $demand;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function property(array $attributes): Property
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
}
