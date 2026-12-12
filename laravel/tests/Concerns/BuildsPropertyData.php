<?php

namespace Tests\Concerns;

trait BuildsPropertyData
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function propertyPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'آپارتمان آزمون',
            'listing_section' => 'residential',
            'property_type' => 'apartment',
            'deal_type' => 'sale',
            'area_name' => 'سعادت‌آباد',
            'area_sqm' => '۱۴۰',
            'rooms' => '۳',
            'floor' => '۴',
            'total_floors' => '۸',
            'build_year' => '۱۳۹۸',
            'sale_price' => '۱۸,۵۰۰,۰۰۰,۰۰۰',
            'owner_name' => 'مالک آزمون',
            'owner_phone' => '۰۹۱۲ ۳۴۵ ۶۷۸۹',
            'description' => 'توضیح آزمون برای این ملک.',
        ], $overrides);
    }
}
