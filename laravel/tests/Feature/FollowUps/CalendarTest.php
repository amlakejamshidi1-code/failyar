<?php

namespace Tests\Feature\FollowUps;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private Agency $agency;

    private User $manager;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // ۲۱ آذر ۱۴۰۵، ساعت ۱۰:۰۰ به وقت تهران.
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 10, 0, 0, 'Asia/Tehran'));

        $this->agency = Agency::factory()->create(['property_code_seq' => 1000]);
        $this->manager = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_MANAGER,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);
        $this->customer = Customer::factory()
            ->forAgency($this->agency->id)
            ->create(['assigned_user_id' => $this->manager->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @test */
    #[Test]
    public function the_calendar_shows_only_the_requested_shamsi_month(): void
    {
        $this->makeFollowUp('2026-12-12 06:30:00');
        $nextMonth = $this->makeFollowUp('2026-12-30 06:30:00', ['customer_id' => null]);

        $response = $this->actingAs($this->manager)->get(route('calendar.index', ['month' => '1405-09']));

        $response->assertOk();
        $response->assertSee('آذر ۱۴۰۵');
        $response->assertSee($this->customer->name);
        $response->assertSee('month=1405-08', false);
        $response->assertSee('month=1405-10', false);
        $response->assertViewHas('eventsByDay', function (array $days) use ($nextMonth): bool {
            return array_keys($days) === [21] && $days[21][0]->id !== $nextMonth->id;
        });
    }

    /** @test */
    #[Test]
    public function it_falls_back_to_the_current_month_for_an_invalid_parameter(): void
    {
        $this->actingAs($this->manager)
            ->get(route('calendar.index', ['month' => '1405-13']))
            ->assertOk()
            ->assertSee('آذر ۱۴۰۵')
            ->assertViewHas('month', 9)
            ->assertViewHas('year', 1405);
    }

    /** @test */
    #[Test]
    public function overdue_follow_ups_are_listed_without_completed_ones(): void
    {
        $overdueCustomer = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری عقب‌افتاده']);
        $doneCustomer = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری انجام‌شده']);

        $this->makeFollowUp('2026-12-11 09:00:00', ['customer_id' => $overdueCustomer->id]);
        $this->makeFollowUp('2026-12-11 09:00:00', ['customer_id' => $doneCustomer->id, 'completed_at' => '2026-12-11 10:00:00', 'result' => 'انجام شد']);

        $response = $this->actingAs($this->manager)->get(route('calendar.index'));

        $response->assertOk();
        $response->assertSee('مشتری عقب‌افتاده');

        $overdue = $response->viewData('overdue');
        $this->assertCount(1, $overdue);
        $this->assertSame($overdueCustomer->id, $overdue->first()->customer_id);
    }

    /** @test */
    #[Test]
    public function today_list_contains_todays_follow_ups_in_tehran_time(): void
    {
        $todayCustomer = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری امروز']);

        $this->makeFollowUp('2026-12-11 20:35:00', ['customer_id' => $todayCustomer->id]); // ۰۰:۰۵ امروز تهران
        $this->makeFollowUp('2026-12-12 20:00:00', ['customer_id' => null]); // ۲۳:۳۰ امروز تهران

        $response = $this->actingAs($this->manager)->get(route('calendar.index'));

        $response->assertOk();
        $response->assertSee('مشتری امروز');
        $response->assertViewHas('todayDay', 21);

        $today = $response->viewData('today');
        $this->assertCount(2, $today);
    }

    /** @test */
    #[Test]
    public function other_agency_follow_ups_never_reach_the_calendar(): void
    {
        $otherAgency = Agency::factory()->create(['property_code_seq' => 1000]);
        $foreignCustomer = Customer::factory()->forAgency($otherAgency->id)->create(['name' => 'مشتری آژانس دیگر']);

        FollowUp::factory()
            ->forAgency($otherAgency->id)
            ->create([
                'customer_id' => $foreignCustomer->id,
                'due_at' => '2026-12-12 06:30:00',
            ]);

        $this->actingAs($this->manager)
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertDontSee('مشتری آژانس دیگر');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeFollowUp(string $dueAt, array $overrides = []): FollowUp
    {
        return FollowUp::factory()
            ->forAgency($this->agency->id)
            ->assignedTo($this->manager->id)
            ->create(array_merge([
                'customer_id' => $this->customer->id,
                'type' => 'call',
                'due_at' => $dueAt,
            ], $overrides));
    }
}
