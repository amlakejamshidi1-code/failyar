<?php

namespace Tests\Unit;

use App\Models\Demand;
use App\Models\Property;
use App\Support\DemandOptions;
use PHPUnit\Framework\TestCase;

class DemandOptionsTest extends TestCase
{
    public function test_price_summary_handles_range_and_single_bound(): void
    {
        $this->assertSame('۳ تا ۶ میلیارد', DemandOptions::priceSummary(3_000_000_000, 6_000_000_000));
        $this->assertSame('از ۳ میلیارد', DemandOptions::priceSummary(3_000_000_000, null));
        $this->assertSame('تا ۶ میلیارد', DemandOptions::priceSummary(null, 6_000_000_000));
        $this->assertSame('—', DemandOptions::priceSummary(null, null));
    }

    public function test_area_summary_formats_decimals(): void
    {
        $this->assertSame('۸۰ تا ۱۲۰ متر', DemandOptions::areaSummary(80, 120));
        $this->assertSame('حداقل ۹۰.۵ متر', DemandOptions::areaSummary(90.5, null));
        $this->assertSame('—', DemandOptions::areaSummary(null, null));
    }

    public function test_price_label_depends_on_deal_type(): void
    {
        $this->assertSame('قیمت', DemandOptions::priceLabel(Property::DEAL_SALE));
        $this->assertSame('ودیعه', DemandOptions::priceLabel(Property::DEAL_RENT));
    }

    public function test_summary_line_includes_section_area_and_ranges(): void
    {
        $demand = new Demand;
        $demand->forceFill([
            'listing_section' => 'residential',
            'deal_type' => Property::DEAL_SALE,
            'area_name' => 'سعادت‌آباد',
            'min_price' => 3_000_000_000,
            'max_price' => 6_000_000_000,
            'min_area_sqm' => 80,
            'max_area_sqm' => 120,
        ]);

        $line = DemandOptions::summaryLine($demand);

        $this->assertStringContainsString('مسکونی', $line);
        $this->assertStringContainsString('سعادت‌آباد', $line);
        $this->assertStringContainsString('قیمت', $line);
        $this->assertStringContainsString('۸۰ تا ۱۲۰ متر', $line);
    }

    public function test_price_bounds_returns_null_for_unknown_key(): void
    {
        $this->assertNull(DemandOptions::priceBounds(''));
        $this->assertSame([5_000_000_000, 15_000_000_000], DemandOptions::priceBounds('5-15'));
    }

    public function test_close_reasons_list_and_labels(): void
    {
        $this->assertSame(
            ['sold', 'rented', 'cancelled', 'expired', 'duplicate', 'other'],
            DemandOptions::closeReasonKeys()
        );
        $this->assertSame('ملک پیدا شد و معامله انجام شد', DemandOptions::closeReasonLabel('sold'));
        $this->assertSame('سایر', DemandOptions::closeReasonLabel('other'));
    }

    public function test_unknown_close_reason_label_falls_back_to_dash(): void
    {
        $this->assertSame('—', DemandOptions::closeReasonLabel(null));
        $this->assertSame('—', DemandOptions::closeReasonLabel('made-up'));
    }
}
