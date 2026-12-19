<?php

namespace Tests\Unit;

use App\Support\DemandFilters;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class DemandFiltersTest extends TestCase
{
    public function test_from_request_trims_and_limits_input(): void
    {
        $filters = DemandFilters::fromRequest(Request::create('/', 'GET', [
            'q' => '  سعادت‌آباد  ',
            'section' => 'residential',
            'status' => 'active',
        ]));

        $this->assertSame('سعادت‌آباد', $filters->q);
        $this->assertSame('residential', $filters->section);
        $this->assertSame('active', $filters->status);
        $this->assertTrue($filters->hasAny());
    }

    public function test_non_string_values_are_ignored(): void
    {
        $filters = DemandFilters::fromRequest(Request::create('/', 'GET', [
            'q' => ['بد'],
            'section' => 12,
        ]));

        $this->assertSame('', $filters->q);
        $this->assertSame('', $filters->section);
        $this->assertFalse($filters->hasAny());
    }

    public function test_chips_and_without_build_removal_links(): void
    {
        $filters = new DemandFilters(q: 'ولیعصر', section: 'residential', status: 'closed');

        $labels = $filters->chips()->pluck('label')->all();

        $this->assertSame('جست‌وجو: ولیعصر', $labels[0]);
        $this->assertSame('بخش: مسکونی', $labels[1]);
        $this->assertSame('وضعیت: بسته‌شده', $labels[2]);

        $this->assertSame(
            ['q' => 'ولیعصر', 'status' => 'closed'],
            $filters->without('section')
        );
    }

    public function test_show_archived_defaults_to_false_and_turns_on_with_query(): void
    {
        $off = DemandFilters::fromRequest(Request::create('/demands', 'GET', []));
        $this->assertFalse($off->showArchived);
        $this->assertSame([], $off->toQuery());

        $on = DemandFilters::fromRequest(Request::create('/demands', 'GET', ['archived' => '1']));
        $this->assertTrue($on->showArchived);
        $this->assertSame(['archived' => 1], $on->toQuery());
        $this->assertTrue($on->hasAny());
    }

    public function test_archived_chip_is_last_and_without_removes_it(): void
    {
        $filters = new DemandFilters(q: 'ولیعصر', status: 'active', showArchived: true);

        $this->assertSame(
            ['جست‌وجو: ولیعصر', 'وضعیت: فعال', 'شامل آرشیوها'],
            $filters->chips()->pluck('label')->all()
        );
        $this->assertSame(['q' => 'ولیعصر', 'status' => 'active'], $filters->without('archived'));
        $this->assertSame(['q' => 'ولیعصر', 'archived' => 1], $filters->without('status'));
    }
}
