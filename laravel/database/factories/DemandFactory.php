<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Demand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Demand>
 */
class DemandFactory extends Factory
{
    protected $model = Demand::class;

    /**
     * agency_id در Fillable نیست؛ در محیط آزمون صریح مقداردهی می‌شود.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function newModel(array $attributes = []): Demand
    {
        $model = new Demand;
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
            'customer_id' => Customer::factory(),
            'listing_section' => 'residential',
            'deal_type' => 'sale',
            'property_type' => 'apartment',
            'min_price' => 3000000000,
            'max_price' => 6000000000,
            'min_area_sqm' => 80,
            'max_area_sqm' => 150,
            'area_name' => 'محدودهٔ آزمون',
            'status' => Demand::STATUS_ACTIVE,
        ];
    }

    public function rent(): static
    {
        return $this->state(fn (): array => [
            'deal_type' => 'rent',
            'min_rent' => 10000000,
            'max_rent' => 40000000,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => ['status' => Demand::STATUS_CLOSED]);
    }

    public function forAgency(int $agencyId): static
    {
        return $this->state(fn (): array => ['agency_id' => $agencyId]);
    }
}
