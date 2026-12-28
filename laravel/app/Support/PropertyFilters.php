<?php

namespace App\Support;

use App\Models\Amenity;
use App\Models\Property;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * فیلترهای فهرست فایل‌ها؛ همهٔ مقادیر از ورودی GET پاک‌سازی و نرمال می‌شوند.
 */
final class PropertyFilters
{
    /**
     * @param  list<int>  $amenities  شناسهٔ امکانات؛ همه باید موجود باشند (AND).
     * @param  list<int>  $tags  شناسهٔ برچسب‌ها؛ دست‌کم یکی کافی است (OR).
     */
    public function __construct(
        public readonly string $q = '',
        public readonly string $section = '',
        public readonly string $area = '',
        public readonly ?int $priceMin = null,
        public readonly ?int $priceMax = null,
        public readonly ?int $areaMin = null,
        public readonly ?int $areaMax = null,
        public readonly bool $showArchived = false,
        public readonly array $amenities = [],
        public readonly array $tags = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            q: self::stringValue($request->query('q')),
            section: self::stringValue($request->query('section')),
            area: self::stringValue($request->query('area')),
            priceMin: self::intValue($request->query('price_min')),
            priceMax: self::intValue($request->query('price_max')),
            areaMin: self::intValue($request->query('area_min')),
            areaMax: self::intValue($request->query('area_max')),
            showArchived: $request->boolean('archived'),
            amenities: self::idList($request->query('amenities')),
            tags: self::idList($request->query('tags')),
        );
    }

    /**
     * @param  Builder<Property>  $query
     * @return Builder<Property>
     */
    public function apply(Builder $query): Builder
    {
        if (! $this->showArchived) {
            $query->active();
        }

        if ($this->q !== '') {
            $term = str_replace(['%', '_'], '', Digits::toLatin($this->q));
            $like = '%'.$term.'%';

            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('code', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('area_name', 'like', $like);
            });
        }

        if ($this->section !== '' && array_key_exists($this->section, PropertyOptions::listingSections())) {
            $query->where('listing_section', $this->section);
        }

        if ($this->area !== '') {
            $term = str_replace(['%', '_'], '', $this->area);
            $query->where('area_name', 'like', '%'.$term.'%');
        }

        if ($this->priceMin !== null || $this->priceMax !== null) {
            $query->where(function (Builder $inner): void {
                $inner->where(function (Builder $sale): void {
                    $sale->where('deal_type', Property::DEAL_SALE);
                    $this->applyRange($sale, 'sale_price', $this->priceMin, $this->priceMax);
                })->orWhere(function (Builder $rent): void {
                    $rent->where('deal_type', Property::DEAL_RENT);
                    $this->applyRange($rent, 'deposit_amount', $this->priceMin, $this->priceMax);
                });
            });
        }

        $this->applyRange($query, 'area_sqm', $this->areaMin, $this->areaMax);

        foreach ($this->amenities as $amenityId) {
            $query->whereHas('amenities', function (Builder $inner) use ($amenityId): void {
                $inner->where('amenities.id', $amenityId);
            });
        }

        if ($this->tags !== []) {
            $query->whereHas('tags', function (Builder $inner): void {
                $inner->whereIn('tags.id', $this->tags);
            });
        }

        return $query;
    }

    public function hasAny(): bool
    {
        return $this->toQuery() !== [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->q !== '' ? $this->q : null,
            'section' => $this->section !== '' ? $this->section : null,
            'area' => $this->area !== '' ? $this->area : null,
            'price_min' => $this->priceMin,
            'price_max' => $this->priceMax,
            'area_min' => $this->areaMin,
            'area_max' => $this->areaMax,
            'archived' => $this->showArchived ? 1 : null,
            'amenities' => $this->amenities !== [] ? $this->amenities : null,
            'tags' => $this->tags !== [] ? $this->tags : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * پارامترهای فیلتر بدون یک گروه، برای لینک حذف هر برچسب.
     *
     * @return array<string, mixed>
     */
    public function without(string $key): array
    {
        $query = $this->toQuery();

        if (str_starts_with($key, 'amenity-')) {
            $id = (int) substr($key, strlen('amenity-'));
            $remaining = array_values(array_filter(
                $this->amenities,
                static fn (int $amenityId): bool => $amenityId !== $id
            ));

            if ($remaining === []) {
                unset($query['amenities']);
            } else {
                $query['amenities'] = $remaining;
            }

            return $query;
        }

        if (str_starts_with($key, 'tag-')) {
            $id = (int) substr($key, strlen('tag-'));
            $remaining = array_values(array_filter(
                $this->tags,
                static fn (int $tagId): bool => $tagId !== $id
            ));

            if ($remaining === []) {
                unset($query['tags']);
            } else {
                $query['tags'] = $remaining;
            }

            return $query;
        }

        $remove = match ($key) {
            'price' => ['price_min', 'price_max'],
            'size' => ['area_min', 'area_max'],
            default => [$key],
        };

        return array_diff_key($query, array_flip($remove));
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public function chips(): array
    {
        $chips = [];

        if ($this->q !== '') {
            $chips[] = ['key' => 'q', 'label' => 'جست‌وجو: '.$this->q];
        }

        if ($this->section !== '') {
            $chips[] = [
                'key' => 'section',
                'label' => 'بخش: '.PropertyOptions::listingSectionLabel($this->section),
            ];
        }

        if ($this->area !== '') {
            $chips[] = ['key' => 'area', 'label' => 'محدوده: '.$this->area];
        }

        if ($this->priceMin !== null || $this->priceMax !== null) {
            $chips[] = ['key' => 'price', 'label' => 'قیمت: '.$this->rangeLabel($this->priceMin, $this->priceMax)];
        }

        if ($this->areaMin !== null || $this->areaMax !== null) {
            $chips[] = ['key' => 'size', 'label' => 'متراژ: '.$this->rangeLabel($this->areaMin, $this->areaMax)];
        }

        if ($this->showArchived) {
            $chips[] = ['key' => 'archived', 'label' => 'شامل آرشیوها'];
        }

        if ($this->amenities !== []) {
            $names = Amenity::query()->whereIn('id', $this->amenities)->pluck('name', 'id');

            foreach ($this->amenities as $amenityId) {
                $chips[] = [
                    'key' => 'amenity-'.$amenityId,
                    'label' => 'امکان: '.($names[$amenityId] ?? '—'),
                ];
            }
        }

        if ($this->tags !== []) {
            $names = Tag::query()->whereIn('id', $this->tags)->pluck('name', 'id');

            foreach ($this->tags as $tagId) {
                $chips[] = [
                    'key' => 'tag-'.$tagId,
                    'label' => 'برچسب: '.($names[$tagId] ?? '—'),
                ];
            }
        }

        return $chips;
    }

    private function rangeLabel(?int $min, ?int $max): string
    {
        if ($min !== null && $max !== null) {
            return Digits::formatted($min).' تا '.Digits::formatted($max);
        }

        if ($min !== null) {
            return 'از '.Digits::formatted($min);
        }

        return 'تا '.Digits::formatted($max);
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function applyRange(Builder $query, string $column, ?int $min, ?int $max): void
    {
        if ($min !== null) {
            $query->where($column, '>=', $min);
        }

        if ($max !== null) {
            $query->where($column, '<=', $max);
        }
    }

    private static function stringValue(mixed $value, int $limit = 120): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = trim($value);

        return mb_substr($value, 0, $limit);
    }

    /**
     * @return list<int>
     */
    private static function idList(mixed $value, int $limit = 50): array
    {
        if (! is_array($value)) {
            return [];
        }

        $ids = [];

        foreach ($value as $item) {
            $normalized = Digits::normalizeAmount($item);

            if ($normalized === null || ! is_numeric($normalized)) {
                continue;
            }

            $id = (int) $normalized;

            if ($id > 0 && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return array_slice($ids, 0, $limit);
    }

    private static function intValue(mixed $value): ?int
    {
        $normalized = Digits::normalizeAmount($value);

        if ($normalized === null || ! is_numeric($normalized)) {
            return null;
        }

        $number = (int) $normalized;

        return $number >= 0 ? $number : null;
    }
}
