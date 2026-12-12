<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    /**
     * code و agency_id در Fillable نیستند؛ در محیط آزمون صریح مقداردهی می‌شوند.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function newModel(array $attributes = []): Property
    {
        $model = new Property;
        $model->forceFill($attributes);

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agency_id' => Agency::factory(),
            'code' => 'P-'.fake()->unique()->numerify('9####'),
            'title' => 'ملک آزمون '.fake()->unique()->numerify('####'),
            'listing_section' => 'residential',
            'property_type' => 'apartment',
            'deal_type' => Property::DEAL_SALE,
            'area_name' => 'محدودهٔ آزمون',
            'area_sqm' => 120,
            'rooms' => 3,
            'sale_price' => 5000000000,
            'owner_name' => 'مالک آزمون',
            'owner_phone' => '09120000000',
            'status' => Property::STATUS_ACTIVE,
        ];
    }

    public function rent(): static
    {
        return $this->state(fn (): array => [
            'deal_type' => Property::DEAL_RENT,
            'sale_price' => null,
            'deposit_amount' => 1000000000,
            'monthly_rent' => 30000000,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => Property::STATUS_ARCHIVED,
        ]);
    }

    public function forAgency(int $agencyId): static
    {
        return $this->state(fn (): array => ['agency_id' => $agencyId]);
    }
}
