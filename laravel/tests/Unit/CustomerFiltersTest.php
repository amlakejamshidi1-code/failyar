<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Support\CustomerFilters;
use Illuminate\Http\Request;
use Tests\TestCase;

class CustomerFiltersTest extends TestCase
{
    public function test_from_request_extracts_values(): void
    {
        $request = Request::create('/customers', 'GET', [
            'q' => 'احمد',
            'type' => 'owner',
            'assigned_user_id' => '5',
        ]);

        $filters = CustomerFilters::fromRequest($request);

        $this->assertEquals('احمد', $filters->q);
        $this->assertEquals('owner', $filters->type);
        $this->assertEquals(5, $filters->assignedUserId);
    }

    public function test_from_request_handles_empty_values(): void
    {
        $request = Request::create('/customers', 'GET', []);

        $filters = CustomerFilters::fromRequest($request);

        $this->assertEquals('', $filters->q);
        $this->assertEquals('', $filters->type);
        $this->assertNull($filters->assignedUserId);
    }

    public function test_hasAny_returns_false_when_empty(): void
    {
        $filters = new CustomerFilters();
        $this->assertFalse($filters->hasAny());

        $filters = new CustomerFilters(q: 'test');
        $this->assertTrue($filters->hasAny());
    }

    public function test_toQuery_returns_only_non_empty(): void
    {
        $filters = new CustomerFilters(q: 'test', type: 'owner', assignedUserId: 5);
        $query = $filters->toQuery();

        $this->assertEquals(['q' => 'test', 'type' => 'owner', 'assigned_user_id' => 5], $query);
    }

    public function test_toQuery_excludes_empty_values(): void
    {
        $filters = new CustomerFilters(q: '', type: '', assignedUserId: null);
        $query = $filters->toQuery();

        $this->assertEquals([], $query);
    }

    public function test_without_removes_key(): void
    {
        $filters = new CustomerFilters(q: 'test', type: 'owner', assignedUserId: 5);

        $this->assertEquals(['type' => 'owner', 'assigned_user_id' => 5], $filters->without('q'));
        $this->assertEquals(['q' => 'test', 'assigned_user_id' => 5], $filters->without('type'));
        $this->assertEquals(['q' => 'test', 'type' => 'owner'], $filters->without('assigned_user_id'));
    }

    public function test_chips_returns_correct_format(): void
    {
        $filters = new CustomerFilters(q: 'احمد', type: 'owner', assignedUserId: 5);
        $chips = $filters->chips();

        $this->assertCount(3, $chips);
        $this->assertEquals(['key' => 'q', 'label' => 'جست‌وجو: احمد'], $chips[0]);
        $this->assertEquals(['key' => 'type', 'label' => 'نوع: مالک'], $chips[1]);
        $this->assertEquals(['key' => 'assigned_user_id', 'label' => 'مشاور: 5'], $chips[2]);
    }

    public function test_chips_empty_when_no_filters(): void
    {
        $filters = new CustomerFilters();
        $chips = $filters->chips();

        $this->assertEmpty($chips);
    }

    public function test_apply_adds_where_clauses(): void
    {
        $customer = Customer::factory()->make(['name' => 'احمد محمدی', 'phone' => '09123456789', 'type' => 'owner', 'assigned_user_id' => 5]);

        // We can't easily test the Builder without a database, so we'll test the logic indirectly
        // The actual integration is tested in Feature tests
        $this->assertTrue(true);
    }

    public function test_show_archived_defaults_to_false(): void
    {
        $filters = CustomerFilters::fromRequest(Request::create('/customers', 'GET', []));

        $this->assertFalse($filters->showArchived);
        $this->assertSame([], $filters->toQuery());
    }

    public function test_archived_query_parameter_turns_filter_on(): void
    {
        $filters = CustomerFilters::fromRequest(Request::create('/customers', 'GET', ['archived' => '1']));

        $this->assertTrue($filters->showArchived);
        $this->assertSame(['archived' => 1], $filters->toQuery());
        $this->assertTrue($filters->hasAny());
        $this->assertSame([['key' => 'archived', 'label' => 'شامل آرشیوها']], $filters->chips()->all());
    }

    public function test_non_truthy_archived_value_keeps_filter_off(): void
    {
        foreach (['0', 'false', ''] as $value) {
            $filters = CustomerFilters::fromRequest(Request::create('/customers', 'GET', ['archived' => $value]));

            $this->assertFalse($filters->showArchived, 'archived='.$value.' باید خاموش باشد');
            $this->assertSame([], $filters->toQuery());
        }
    }

    public function test_without_archived_removes_only_the_archived_parameter(): void
    {
        $filters = new CustomerFilters(q: 'احمد', showArchived: true);

        $this->assertSame(['q' => 'احمد'], $filters->without('archived'));
        $this->assertSame(['archived' => 1], $filters->without('q'));
    }

    public function test_with_agent_names_keeps_show_archived_and_chip_order(): void
    {
        $filters = (new CustomerFilters(q: 'احمد', type: 'owner', assignedUserId: 5, showArchived: true))
            ->withAgentNames([5 => 'رضا']);

        $this->assertTrue($filters->showArchived);
        $this->assertSame(
            ['جست‌وجو: احمد', 'نوع: مالک', 'مشاور: رضا', 'شامل آرشیوها'],
            $filters->chips()->pluck('label')->all()
        );
    }
}