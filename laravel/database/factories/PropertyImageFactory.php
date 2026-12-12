<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyImage>
 */
class PropertyImageFactory extends Factory
{
    protected $model = PropertyImage::class;

    /**
     * agency_id در Fillable نیست؛ در محیط آزمون صریح مقداردهی می‌شود.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function newModel(array $attributes = []): PropertyImage
    {
        $model = new PropertyImage;
        $model->forceFill($attributes);

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->uuid();

        return [
            'agency_id' => Agency::factory(),
            'property_id' => Property::factory(),
            'path' => 'properties/test/'.$name.'.webp',
            'thumb_path' => 'properties/test/'.$name.'-thumb.webp',
            'width' => 1600,
            'height' => 900,
            'size_bytes' => 120000,
            'sort_order' => 0,
        ];
    }
}
