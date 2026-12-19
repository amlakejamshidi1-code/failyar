<?php

namespace App\Support;

use App\Models\Demand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * فیلترهای فهرست تقاضاها؛ همهٔ مقادیر از ورودی GET پاک‌سازی و نرمال می‌شوند.
 */
final class DemandFilters
{
    public function __construct(
        public readonly string $q = '',
        public readonly string $section = '',
        public readonly string $status = '',
        public readonly bool $showArchived = false,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            q: self::stringValue($request->query('q')),
            section: self::stringValue($request->query('section')),
            status: self::stringValue($request->query('status')),
            showArchived: $request->boolean('archived'),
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
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * پارامترهای فیلتر بدون یک گروه، برای لینک حذف هر برچسب.
     *
     * @return array<string, mixed>
     */
    public function without(string $key): array
    {
        return array_diff_key($this->toQuery(), array_flip([$key]));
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

        return collect($chips);
    }

    private static function stringValue(mixed $value, int $limit = 120): string
    {
        if (! is_string($value)) {
            return '';
        }

        return mb_substr(trim($value), 0, $limit);
    }
}
