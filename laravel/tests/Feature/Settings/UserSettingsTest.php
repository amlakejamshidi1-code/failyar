<?php

namespace Tests\Feature\Settings;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class UserSettingsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = $this->createAgency();
        $this->manager = $this->createUser($this->agency, [
            'role' => User::ROLE_MANAGER,
            'name' => 'مدیر اصلی',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'کاربر تازه',
            'phone' => '09121112233',
            'password' => 'password-123',
            'role' => User::ROLE_AGENT,
            'access_scope' => User::ACCESS_OWN,
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.users.index'))->assertRedirect('/login');
    }

    public function test_agents_cannot_manage_users(): void
    {
        $agent = $this->createUser($this->agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)->get(route('settings.users.index'))->assertForbidden();
        $this->actingAs($agent)->get(route('settings.users.create'))->assertForbidden();
        $this->actingAs($agent)
            ->post(route('settings.users.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_manager_sees_only_users_of_the_own_agency(): void
    {
        $this->createUser($this->agency, ['name' => 'مشاور خودی']);
        $other = $this->createAgency();
        $this->createUser($other, ['name' => 'مشاور غریبه']);

        $this->actingAs($this->manager)
            ->get(route('settings.users.index'))
            ->assertOk()
            ->assertSee('مدیر اصلی')
            ->assertSee('مشاور خودی')
            ->assertDontSee('مشاور غریبه');
    }

    public function test_create_page_lists_roles_and_scopes(): void
    {
        $this->actingAs($this->manager)
            ->get(route('settings.users.create'))
            ->assertOk()
            ->assertSee('مدیر آژانس')
            ->assertSee('مشاور')
            ->assertSee('فقط رکوردهای خودش')
            ->assertSee('همهٔ رکوردهای آژانس');
    }

    public function test_manager_invites_a_user_with_a_manager_chosen_password(): void
    {
        $this->actingAs($this->manager)
            ->post(route('settings.users.store'), $this->payload([
                'name' => 'مشاور یک',
                'phone' => '۰۹۱۲۱۱۱۲۲۳۳',
            ]))
            ->assertRedirect(route('settings.users.index'))
            ->assertSessionHas('status');

        $user = User::query()->where('name', 'مشاور یک')->firstOrFail();

        $this->assertSame($this->agency->id, $user->agency_id);
        $this->assertSame('09121112233', $user->phone);
        $this->assertSame(User::ROLE_AGENT, $user->role);
        $this->assertSame(User::ACCESS_OWN, $user->access_scope);
        $this->assertSame(User::STATUS_ACTIVE, $user->status);
        $this->assertTrue(Hash::check('password-123', $user->password));
    }

    public function test_manager_role_always_gets_agency_wide_access(): void
    {
        $this->actingAs($this->manager)
            ->post(route('settings.users.store'), $this->payload([
                'name' => 'مدیر دوم',
                'phone' => '09121112244',
                'role' => User::ROLE_MANAGER,
                'access_scope' => User::ACCESS_OWN,
            ]))
            ->assertRedirect(route('settings.users.index'));

        $user = User::query()->where('name', 'مدیر دوم')->firstOrFail();

        $this->assertSame(User::ACCESS_AGENCY, $user->access_scope);
    }

    public function test_agency_id_cannot_be_injected_from_the_form(): void
    {
        $other = $this->createAgency();

        $this->actingAs($this->manager)
            ->post(route('settings.users.store'), $this->payload([
                'phone' => '09121112255',
                'agency_id' => $other->id,
                'status' => User::STATUS_INACTIVE,
            ]))
            ->assertRedirect(route('settings.users.index'));

        $user = User::query()->where('phone', '09121112255')->firstOrFail();

        $this->assertSame($this->agency->id, $user->agency_id);
        $this->assertSame(User::STATUS_ACTIVE, $user->status);
    }

    public function test_phone_must_be_unique_across_the_whole_system(): void
    {
        $other = $this->createAgency();
        $this->createUser($other, ['phone' => '09121112266']);

        $this->actingAs($this->manager)
            ->post(route('settings.users.store'), $this->payload(['phone' => '09121112266']))
            ->assertSessionHasErrors('phone');

        $this->assertSame(1, User::query()->where('phone', '09121112266')->count());
    }

    public function test_password_is_required_and_at_least_eight_characters(): void
    {
        $this->actingAs($this->manager)
            ->post(route('settings.users.store'), $this->payload(['password' => '']))
            ->assertSessionHasErrors('password');

        $this->actingAs($this->manager)
            ->post(route('settings.users.store'), $this->payload(['password' => 'short']))
            ->assertSessionHasErrors('password');
    }

    public function test_manager_can_edit_a_user_without_changing_the_password(): void
    {
        $target = $this->createUser($this->agency, ['name' => 'مشاور قدیمی']);
        $originalHash = $target->password;

        $this->actingAs($this->manager)
            ->get(route('settings.users.edit', $target))
            ->assertOk()
            ->assertSee('مشاور قدیمی');

        $this->actingAs($this->manager)
            ->put(route('settings.users.update', $target), [
                'name' => 'مشاور تازه',
                'phone' => $target->phone,
                'password' => '',
                'role' => User::ROLE_AGENT,
                'access_scope' => User::ACCESS_AGENCY,
                'status' => User::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('settings.users.index'));

        $target->refresh();

        $this->assertSame('مشاور تازه', $target->name);
        $this->assertSame(User::ACCESS_AGENCY, $target->access_scope);
        $this->assertSame($originalHash, $target->password);
    }

    public function test_manager_can_change_the_password(): void
    {
        $target = $this->createUser($this->agency);

        $this->actingAs($this->manager)
            ->put(route('settings.users.update', $target), [
                'name' => $target->name,
                'phone' => $target->phone,
                'password' => 'new-password-1',
                'role' => User::ROLE_AGENT,
                'access_scope' => User::ACCESS_OWN,
                'status' => User::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('settings.users.index'));

        $this->assertTrue(Hash::check('new-password-1', $target->refresh()->password));
    }

    public function test_manager_cannot_change_the_own_role_or_deactivate_themselves(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.users.update', $this->manager), [
                'name' => $this->manager->name,
                'phone' => $this->manager->phone,
                'password' => '',
                'role' => User::ROLE_AGENT,
                'access_scope' => User::ACCESS_AGENCY,
                'status' => User::STATUS_INACTIVE,
            ])
            ->assertSessionHasErrors(['role', 'status']);

        $this->manager->refresh();

        $this->assertSame(User::ROLE_MANAGER, $this->manager->role);
        $this->assertSame(User::STATUS_ACTIVE, $this->manager->status);
    }

    public function test_manager_can_demote_another_manager_while_remaining_manager(): void
    {
        $second = $this->createUser($this->agency, ['role' => User::ROLE_MANAGER, 'name' => 'مدیر دوم']);

        $this->actingAs($this->manager)
            ->put(route('settings.users.update', $second), [
                'name' => $second->name,
                'phone' => $second->phone,
                'password' => '',
                'role' => User::ROLE_AGENT,
                'access_scope' => User::ACCESS_OWN,
                'status' => User::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('settings.users.index'));

        $this->assertSame(User::ROLE_AGENT, $second->refresh()->role);
    }

    public function test_deactivated_user_cannot_log_in_and_can_be_reactivated(): void
    {
        $target = $this->createUser($this->agency);

        $this->actingAs($this->manager)
            ->patch(route('settings.users.toggle', $target))
            ->assertRedirect();

        $this->assertSame(User::STATUS_INACTIVE, $target->refresh()->status);

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'phone' => $target->phone,
            'password' => $this->plainPassword,
        ])->assertSessionHasErrors('phone');

        $this->actingAs($this->manager)
            ->patch(route('settings.users.toggle', $target))
            ->assertRedirect();

        $this->assertSame(User::STATUS_ACTIVE, $target->refresh()->status);
    }

    public function test_manager_cannot_deactivate_themselves_via_toggle(): void
    {
        $this->actingAs($this->manager)
            ->patch(route('settings.users.toggle', $this->manager))
            ->assertSessionHasErrors('user');

        $this->assertSame(User::STATUS_ACTIVE, $this->manager->refresh()->status);
    }

    public function test_users_of_another_agency_are_not_found(): void
    {
        $otherAgency = $this->createAgency();
        $stranger = $this->createUser($otherAgency);

        $this->actingAs($this->manager)
            ->get(route('settings.users.edit', $stranger))
            ->assertNotFound();

        $this->actingAs($this->manager)
            ->put(route('settings.users.update', $stranger), [
                'name' => 'نفوذ',
                'phone' => $stranger->phone,
                'password' => '',
                'role' => User::ROLE_AGENT,
                'access_scope' => User::ACCESS_OWN,
                'status' => User::STATUS_ACTIVE,
            ])
            ->assertNotFound();

        $this->actingAs($this->manager)
            ->patch(route('settings.users.toggle', $stranger))
            ->assertNotFound();

        $this->assertNotSame('نفوذ', $stranger->refresh()->name);
    }
}
