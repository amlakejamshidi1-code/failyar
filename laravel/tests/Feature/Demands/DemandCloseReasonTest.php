<?php

namespace Tests\Feature\Demands;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class DemandCloseReasonTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private User $manager;

    private User $owner;

    private User $colleague;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = $this->createAgency(['property_code_seq' => 1000]);
        $this->manager = $this->createUser($this->agency, [
            'role' => User::ROLE_MANAGER,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);
        $this->owner = $this->createUser($this->agency, [
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $this->colleague = $this->createUser($this->agency, [
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);
        $this->customer = Customer::factory()->forAgency($this->agency->id)->buyer()->create();
    }

    /** @test */
    public function test_closing_without_reason_is_rejected_and_status_unchanged(): void
    {
        $demand = $this->makeDemand();

        $response = $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), []);

        $response->assertSessionHasErrors('close_reason');
        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);
        $this->assertNull($demand->fresh()->close_reason);
    }

    /** @test */
    public function test_closing_with_valid_reason_saves_status_reason_and_note(): void
    {
        $demand = $this->makeDemand();

        $response = $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), [
                'close_reason' => 'sold',
                'close_note' => 'معامله با ملک کد ۱۰۰۱ انجام شد.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $fresh = $demand->fresh();
        $this->assertSame(Demand::STATUS_CLOSED, $fresh->status);
        $this->assertSame('sold', $fresh->close_reason);
        $this->assertSame('معامله با ملک کد ۱۰۰۱ انجام شد.', $fresh->close_note);
    }

    /** @test */
    public function test_other_reason_requires_note_and_accepts_it_when_given(): void
    {
        $demand = $this->makeDemand();

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), ['close_reason' => 'other'])
            ->assertSessionHasErrors('close_note');

        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), ['close_reason' => 'other', 'close_note' => 'دلیل خاص مشتری'])
            ->assertRedirect();

        $fresh = $demand->fresh();
        $this->assertSame(Demand::STATUS_CLOSED, $fresh->status);
        $this->assertSame('other', $fresh->close_reason);
        $this->assertSame('دلیل خاص مشتری', $fresh->close_note);
    }

    /** @test */
    public function test_other_reason_with_whitespace_only_note_is_rejected(): void
    {
        $demand = $this->makeDemand();

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), ['close_reason' => 'other', 'close_note' => '   '])
            ->assertSessionHasErrors('close_note');

        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);
    }

    /** @test */
    public function test_invalid_reason_key_is_rejected(): void
    {
        $demand = $this->makeDemand();

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), ['close_reason' => 'nonsense'])
            ->assertSessionHasErrors('close_reason');

        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);
    }

    /** @test */
    public function test_note_longer_than_1000_characters_is_rejected(): void
    {
        $demand = $this->makeDemand();

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), [
                'close_reason' => 'sold',
                'close_note' => str_repeat('ا', 1001),
            ])
            ->assertSessionHasErrors('close_note');

        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);
    }

    /** @test */
    public function test_reopen_clears_reason_and_note(): void
    {
        $demand = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'sold',
            'close_note' => 'توضیح قبلی',
        ]);

        $this->actingAs($this->manager)
            ->patch(route('demands.reopen', $demand))
            ->assertRedirect();

        $fresh = $demand->fresh();
        $this->assertSame(Demand::STATUS_ACTIVE, $fresh->status);
        $this->assertNull($fresh->close_reason);
        $this->assertNull($fresh->close_note);
    }

    /** @test */
    public function test_close_reason_route_changes_reason_on_closed_demand_only(): void
    {
        $demand = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'sold',
        ]);

        $this->actingAs($this->manager)
            ->patch(route('demands.close-reason', $demand), ['close_reason' => 'cancelled'])
            ->assertRedirect();

        $fresh = $demand->fresh();
        $this->assertSame(Demand::STATUS_CLOSED, $fresh->status);
        $this->assertSame('cancelled', $fresh->close_reason);

        $active = $this->makeDemand();

        $this->actingAs($this->manager)
            ->patch(route('demands.close-reason', $active), ['close_reason' => 'sold'])
            ->assertSessionHasErrors('close_reason');

        $this->assertSame(Demand::STATUS_ACTIVE, $active->fresh()->status);
        $this->assertNull($active->fresh()->close_reason);
    }

    /** @test */
    public function test_close_reason_route_validates_reason_like_close(): void
    {
        $demand = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'sold',
        ]);

        $this->actingAs($this->manager)
            ->patch(route('demands.close-reason', $demand), ['close_reason' => 'other'])
            ->assertSessionHasErrors('close_note');

        $this->actingAs($this->manager)
            ->patch(route('demands.close-reason', $demand), [])
            ->assertSessionHasErrors('close_reason');

        $this->assertSame('sold', $demand->fresh()->close_reason);
    }

    /** @test */
    public function test_owner_agent_can_close_and_edit_own_demand(): void
    {
        $demand = $this->makeDemand(['assigned_user_id' => $this->owner->id]);

        $this->actingAs($this->owner)
            ->patch(route('demands.close', $demand), ['close_reason' => 'expired'])
            ->assertRedirect();

        $this->assertSame('expired', $demand->fresh()->close_reason);

        $this->actingAs($this->owner)
            ->patch(route('demands.close-reason', $demand), ['close_reason' => 'duplicate'])
            ->assertRedirect();

        $this->assertSame('duplicate', $demand->fresh()->close_reason);
    }

    /** @test */
    public function test_colleague_with_agency_scope_cannot_close_or_edit_reason(): void
    {
        $demand = $this->makeDemand();

        $this->actingAs($this->colleague)
            ->patch(route('demands.close', $demand), ['close_reason' => 'sold'])
            ->assertForbidden();

        $closed = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'sold',
        ]);

        $this->actingAs($this->colleague)
            ->patch(route('demands.close-reason', $closed), ['close_reason' => 'cancelled'])
            ->assertForbidden();

        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);
        $this->assertSame('sold', $closed->fresh()->close_reason);
    }

    /** @test */
    public function test_non_owner_agent_gets_not_found(): void
    {
        $demand = $this->makeDemand([
            'assigned_user_id' => $this->colleague->id,
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'sold',
        ]);

        $this->actingAs($this->owner)
            ->patch(route('demands.close-reason', $demand), ['close_reason' => 'cancelled'])
            ->assertNotFound();

        $this->assertSame('sold', $demand->fresh()->close_reason);
    }

    /** @test */
    public function test_other_agency_demand_is_not_found(): void
    {
        $otherAgency = $this->createAgency(['property_code_seq' => 1000]);
        $otherCustomer = Customer::factory()->forAgency($otherAgency->id)->buyer()->create();
        $foreign = Demand::factory()->forAgency($otherAgency->id)->create([
            'customer_id' => $otherCustomer->id,
            'status' => Demand::STATUS_ACTIVE,
        ]);

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $foreign), ['close_reason' => 'sold'])
            ->assertNotFound();

        $this->assertSame(Demand::STATUS_ACTIVE, $foreign->fresh()->status);
    }

    /** @test */
    public function test_guest_is_redirected_to_login(): void
    {
        $demand = $this->makeDemand();

        $this->patch(route('demands.close', $demand), ['close_reason' => 'sold'])
            ->assertRedirect(route('login'));

        $this->patch(route('demands.close-reason', $demand), ['close_reason' => 'sold'])
            ->assertRedirect(route('login'));
    }

    /** @test */
    public function test_spoofed_agency_id_status_and_note_never_override_server_values(): void
    {
        $otherAgency = $this->createAgency(['property_code_seq' => 1000]);
        $demand = $this->makeDemand();

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), [
                'close_reason' => 'sold',
                'agency_id' => $otherAgency->id,
                'status' => Demand::STATUS_ACTIVE,
            ])
            ->assertRedirect();

        $fresh = $demand->fresh();
        $this->assertSame($this->agency->id, (int) $fresh->agency_id);
        $this->assertSame(Demand::STATUS_CLOSED, $fresh->status);
    }

    /** @test */
    public function test_store_and_update_cannot_write_close_fields_or_status(): void
    {
        $this->actingAs($this->manager)
            ->post(route('demands.store'), $this->payload([
                'close_reason' => 'sold',
                'close_note' => 'جعل از فرم',
                'status' => Demand::STATUS_CLOSED,
            ]))
            ->assertRedirect(route('demands.index'));

        $created = Demand::firstOrFail();
        $this->assertSame(Demand::STATUS_ACTIVE, $created->status);
        $this->assertNull($created->close_reason);
        $this->assertNull($created->close_note);

        $this->actingAs($this->manager)
            ->put(route('demands.update', $created), $this->payload([
                'close_reason' => 'cancelled',
                'close_note' => 'جعل در ویرایش',
                'status' => Demand::STATUS_CLOSED,
            ]))
            ->assertRedirect(route('demands.index'));

        $fresh = $created->fresh();
        $this->assertSame(Demand::STATUS_ACTIVE, $fresh->status);
        $this->assertNull($fresh->close_reason);
        $this->assertNull($fresh->close_note);
    }

    /** @test */
    public function test_card_shows_close_reason_label_and_note_for_closed_demand_only(): void
    {
        $closed = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'sold',
            'close_note' => 'توضیح دلیل بستن',
        ]);
        $active = $this->makeDemand([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)->buyer()->create(['name' => 'مشتری فعال'])->id,
        ]);

        $response = $this->actingAs($this->manager)->get(route('demands.index'));

        $response->assertOk();
        $response->assertSee('دلیل بستن:');
        $response->assertSee('ملک پیدا شد و معامله انجام شد');
        $response->assertSee('توضیح دلیل بستن');
        $response->assertSee(route('demands.close', $active), false);
        $response->assertSee(route('demands.close-reason', $closed), false);
        $response->assertSee('تغییر دلیل بستن');
    }

    /** @test */
    public function test_card_shows_dash_for_legacy_closed_demand_without_reason(): void
    {
        $legacy = $this->makeDemand(['status' => Demand::STATUS_CLOSED]);

        $response = $this->actingAs($this->manager)->get(route('demands.index'));

        $response->assertOk();
        $response->assertSee('دلیل بستن:');
        $response->assertSee('—');
        $response->assertSee(route('demands.close-reason', $legacy), false);
    }

    /** @test */
    public function test_archived_demand_does_not_show_close_reason_block(): void
    {
        $demand = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'sold',
            'close_note' => 'توضیح آرشیو',
        ]);
        $demand->delete();

        $response = $this->actingAs($this->manager)->get(route('demands.index', ['archived' => 1]));

        $response->assertOk();
        $response->assertSee('آرشیوشده');
        $response->assertDontSee('توضیح آرشیو');
        $response->assertDontSee('دلیل بستن:');
    }

    /** @test */
    public function test_matching_page_shows_close_reason_and_change_form_in_closed_hint(): void
    {
        $demand = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'cancelled',
            'close_note' => 'مشتری بی‌نظر شد',
        ]);

        $response = $this->actingAs($this->manager)->get(route('demands.matching', $demand));

        $response->assertOk();
        $response->assertSee('این تقاضا بسته شده است');
        $response->assertSee('مشتری منصرف شد');
        $response->assertSee('مشتری بی‌نظر شد');
        $response->assertSee(route('demands.close-reason', $demand), false);
        $response->assertSee('تغییر دلیل بستن');
    }

    /** @test */
    public function test_note_is_escaped_on_card_and_matching_page(): void
    {
        $demand = $this->makeDemand([
            'status' => Demand::STATUS_CLOSED,
            'close_reason' => 'other',
            'close_note' => '<script>alert(1)</script>',
        ]);

        $card = $this->actingAs($this->manager)->get(route('demands.index'));
        $card->assertOk();
        $card->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $card->assertDontSee('<script>alert(1)</script>', false);

        $matching = $this->actingAs($this->manager)->get(route('demands.matching', $demand));
        $matching->assertOk();
        $matching->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $matching->assertDontSee('<script>alert(1)</script>', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeDemand(array $overrides = []): Demand
    {
        return Demand::factory()
            ->forAgency($this->agency->id)
            ->create(array_merge([
                'customer_id' => $this->customer->id,
                'assigned_user_id' => $this->owner->id,
                'status' => Demand::STATUS_ACTIVE,
            ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'listing_section' => 'residential',
            'deal_type' => 'sale',
            'property_type' => 'apartment',
            'min_price' => '3,000,000,000',
            'max_price' => '6,000,000,000',
            'min_area_sqm' => '80',
            'max_area_sqm' => '150',
            'area_name' => 'سعادت‌آباد',
            'notes' => 'تقاضای آزمون',
        ], $overrides);
    }
}
