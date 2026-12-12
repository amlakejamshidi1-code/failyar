<?php

namespace Database\Factories;

use App\Models\Amenity;
use App\Support\AmenityGroups;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Amenity>
 */
class AmenityFactory extends Factory
{
    protected $model = Amenity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $groups = AmenityGroups::keys();
        $group = $this->faker->randomElement($groups);

        $name = $this->faker->unique()->words(2, true);
        $slug = \Illuminate\Support\Str::slug($name).'-'.$this->faker->unique()->numberBetween(100, 999);

        return [
            'name' => $name,
            'slug' => $slug,
            'group' => $group,
            'sort_order' => $this->faker->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function group(string $group): static
    {
        return $this->state(fn (): array => ['group' => $group]);
    }
}