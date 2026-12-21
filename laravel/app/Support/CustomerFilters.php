<?php

namespace App\Support;

use App\Models\Amenity;
use App\Models\Customer;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * فیلترهای فهرست مشتریان؛ همهٔ مقادیر از ورودی GET پاک‌سازی و نرمال می‌شوند.
 */
final class CustomerFilters
{
    /**
     * @param  list<int>  $amenities  شناسهٔ امکانات؛ همه باید موجود باشند (AND).
     * @param  list<int>  $tags  شناسهٔ برچسب‌ها؛ دست‌کم یکی کافی است (OR).
     * @param  array<int, string>  $agentNames  نگاشت شناسهٔ مشاور به نام، برای برچسب فیلتر
     */
    public function __construct(
        public readonly string $q = '',
        public readonly string $type = '',
        public readonly ?int $assignedUserId = null,
        public readonly array $agentNames = [],
        public readonly bool $showArchived = false,
        public readonly array $amenities = [],
        public readonly array $tags = [],
    ) {}

    /**
     * @param  array<int, string>  $names
     */
    public function withAgentNames(array $names): self
    {
        return new self(
            $this->q,
            $this->type,
            $this->assignedUserId,
            $names,
            $this->showArchived,
            $this->amenities,
            $this->tags,
        );
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            q: self::stringValue($request->query('q')),
            type: self::stringValue($request->query('type')),
            assignedUserId: self::intValue($request->query('assigned_user_id')),
            showArchived: $request->boolean('archived'),
            amenities: self::idList($request->query('amenities')),
            tags: self::idList($request->query('tags')),
        );
    }

    /**
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function apply(Builder $query): Builder
    {
        if ($this->q !== '') {
            $term = str_replace(['%', '_'], '', Digits::toLatin($this->q));
            $like = '%'.$term.'%';

            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        if ($this->type !== '' && array_key_exists($this->type, Customer::types())) {
            $query->where('type', $this->type);
        }

        if ($this->assignedUserId !== null) {
            $query->where('assigned_user_id', $this->assignedUserId);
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
            'type' => $this->type !== '' ? $this->type : null,
            'assigned_user_id' => $this->assignedUserId,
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

        if ($key === 'assigned_user_id') {
            unset($query['assigned_user_id']);

            return $query;
        }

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
     * برچسب‌های فیلترهای فعال؛ نوع بازگشتی Collection است تا در قالب Blade قابل زنجیره‌سازی باشد.
     *
     * @return Collection<int, array{key: string, label: string}>
     */
    public function chips(): Collection
    {
        $chips = [];

        if ($this->q !== '') {
            $chips[] = ['key' => 'q', 'label' => 'جست‌وجو: '.$this->q];
        }

        if ($this->type !== '') {
            $chips[] = [
                'key' => 'type',
                'label' => 'نوع: '.(Customer::types()[$this->type] ?? $this->type),
            ];
        }

        if ($this->assignedUserId !== null) {
            $chips[] = [
                'key' => 'assigned_user_id',
                'label' => 'مشاور: '.($this->agentNames[$this->assignedUserId] ?? $this->assignedUserId),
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

        $value = trim($value);

        return mb_substr($value, 0, $limit);
    }

    private static function intValue(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = Digits::normalizeAmount($value);

        if ($normalized === null || ! is_numeric($normalized)) {
            return null;
        }

        $number = (int) $normalized;

        return $number > 0 ? $number : null;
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
