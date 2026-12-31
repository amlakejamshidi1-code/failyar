<?php

namespace Tests\Feature\Settings;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AgencySettingsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = $this->createAgency(['name' => 'آژانس نمونه']);
        $this->manager = $this->createUser($this->agency, ['role' => User::ROLE_MANAGER]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.agency.edit'))->assertRedirect('/login');
        $this->put(route('settings.agency.update'), ['name' => 'تغییر'])->assertRedirect('/login');
    }

    public function test_agents_cannot_access_agency_settings(): void
    {
        $agent = $this->createUser($this->agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)->get(route('settings.agency.edit'))->assertForbidden();
        $this->actingAs($agent)
            ->put(route('settings.agency.update'), ['name' => 'تغییر'])
            ->assertForbidden();
    }

    public function test_manager_sees_agency_settings_with_the_three_tabs(): void
    {
        $this->actingAs($this->manager)
            ->get(route('settings.agency.edit'))
            ->assertOk()
            ->assertSee('آژانس نمونه')
            ->assertSee('فهرست‌ها')
            ->assertSee('کاربران و نقش‌ها');
    }

    public function test_manager_can_update_agency_information(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.agency.update'), [
                'name' => '  آژانس  تازه  ',
                'phone' => '021-12345678',
                'address' => 'تهران، خیابان ولیعصر',
            ])
            ->assertRedirect(route('settings.agency.edit'))
            ->assertSessionHas('status');

        $this->agency->refresh();

        $this->assertSame('آژانس تازه', $this->agency->name);
        $this->assertSame('021-12345678', $this->agency->phone);
        $this->assertSame('تهران، خیابان ولیعصر', $this->agency->address);
    }

    public function test_agency_name_is_required(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.agency.update'), ['name' => '', 'phone' => null, 'address' => null])
            ->assertSessionHasErrors('name');

        $this->assertSame('آژانس نمونه', $this->agency->refresh()->name);
    }

    public function test_update_only_touches_the_own_agency(): void
    {
        $other = $this->createAgency(['name' => 'آژانس دیگر']);

        $this->actingAs($this->manager)
            ->put(route('settings.agency.update'), ['name' => 'نام من'])
            ->assertRedirect(route('settings.agency.edit'));

        $this->assertSame('نام من', $this->agency->refresh()->name);
        $this->assertSame('آژانس دیگر', $other->refresh()->name);
    }

    public function test_manager_can_update_deposit_rent_rate(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.agency.update'), [
                'name' => 'آژانس نمونه',
                'deposit_rent_rate' => 5.50,
            ])
            ->assertRedirect(route('settings.agency.edit'))
            ->assertSessionHas('status');

        $this->agency->refresh();

        $this->assertSame(5.50, $this->agency->deposit_rent_rate);
        $this->assertCount(1, $this->agency->rateChanges);

        $change = $this->agency->rateChanges->first();
        $this->assertSame(3.00, $change->old_rate);
        $this->assertSame(5.50, $change->new_rate);
        $this->assertSame($this->manager->id, $change->changed_by_user_id);
    }

    public function test_unchanged_rate_does_not_record_history(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.agency.update'), [
                'name' => 'آژانس نمونه',
                'deposit_rent_rate' => 3.00,
            ])
            ->assertRedirect(route('settings.agency.edit'))
            ->assertSessionHas('status');

        $this->agency->refresh();

        $this->assertSame(3.00, $this->agency->deposit_rent_rate);
        $this->assertCount(0, $this->agency->rateChanges);
    }

    public function test_deposit_rent_rate_must_be_a_percentage(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.agency.update'), [
                'name' => 'آژانس نمونه',
                'deposit_rent_rate' => 150,
            ])
            ->assertSessionHasErrors('deposit_rent_rate');

        $this->assertSame(3.00, (float) $this->agency->refresh()->deposit_rent_rate);
        $this->assertCount(0, $this->agency->rateChanges);
    }
}
