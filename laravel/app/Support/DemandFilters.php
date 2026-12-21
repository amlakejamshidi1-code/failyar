<?php

namespace App\Support;

use App\Models\Amenity;
use App\Models\Demand;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * فیلترهای فهرست تقاضاها؛ همهٔ مقادیر از ورودی GET پاک‌سازی و نرمال می‌شوند.
 */
final class DemandFilters
{
    /**
     * @param  list<int>  $amenities  شناسهٔ امکانات؛ همه باید موجود باشند (AND).
     * @param  list<int>  $tags  شناسهٔ برچسب‌ها؛ دست‌کم یکی کافی است (OR).
     */
    public function __construct(
        public readonly string $q = '',
        public readonly string $section = '',
        public readonly string $status = '',
        public readonly bool $showArchived = false,
        public readonly array $amenities = [],
        public readonly array $tags = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            q: self::stringValue($request->query('q')),
            section: self::stringValue($request->query('section')),
            status: self::stringValue($request->query('status')),
            showArchived: $request->boolean('archived'),
            amenities: self::idList($request->query('amenities')),
            tags: self::idList($request->query('tags')),
        );
    }

    /**
     * @param  Builder<Demand>  $query
     * @return Builder<Demand>
     */
    public function apply(Builder $query): Builder
    {
        if ($this->q !== '') {
            $term = str_replace(['%', '_'], '', Digits::toLatin($this->q));
            $like = '%'.$term.'%';

            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('area_name', 'like', $like)
                    ->orWhereHas('customer', function (Builder $customer) use ($like): void {
                        $customer->where('name', 'like', $like);
                    });
            });
        }

        if ($this->section !== '' && array_key_exists($this->section, PropertyOptions::listingSections())) {
            $query->where('listing_section', $this->section);
        }

        if ($this->status !== '' && array_key_exists($this->status, DemandOptions::statuses())) {
            $query->where('status', $this->status);
        }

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
            'status' => $this->status !== '' ? $this->status : null,
            'archived' => $this->showArchived ? 1 : null,
            'amenities' => $this->amenities !== [] ? $this->amenities : null,
            'tags' => $this->tags !== [] ? $this->tags : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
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

        return array_diff_key($query, array_flip([$key]));
    }

    /**
     * @return Collection<int, array{key: string, label: string}>
     */
    public function chips(): Collection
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

        if ($this->status !== '') {
            $chips[] = [
                'key' => 'status',
                'label' => 'وضعیت: '.DemandOptions::statusLabel($this->status),
            ];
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

        return collect($chips);
    }

    private static function stringValue(mixed $value, int $limit = 120): string
    {
        if (! is_string($value)) {
            return '';
        }

        return mb_substr(trim($value), 0, $limit);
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
}
