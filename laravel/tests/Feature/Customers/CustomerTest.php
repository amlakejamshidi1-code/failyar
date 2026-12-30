<?php

namespace Tests\Feature\Customers;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\User;
use App\Support\Digits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = Agency::factory()->create(['property_code_seq' => 1000]);
        $this->manager = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_MANAGER,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);
        $this->agent1 = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $this->agent2 = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $this->agentAgency = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);

        $this->otherAgency = Agency::factory()->create(['property_code_seq' => 1000]);
        $this->otherManager = User::factory()->create([
            'agency_id' => $this->otherAgency->id,
            'role' => User::ROLE_MANAGER,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    /** @test */
    public function test_manager_can_list_all_customers_in_agency(): void
    {
        $customer1 = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);
        $customer2 = Customer::factory()->forAgency($this->agency->id)->buyer()->create(['assigned_user_id' => $this->agent2->id]);
        Customer::factory()->forAgency($this->otherAgency->id)->create();

        $response = $this->actingAs($this->manager)->get(route('customers.index'));

        $response->assertOk();
        $response->assertSee($customer1->name);
        $response->assertSee($customer2->name);
        $response->assertDontSee('مشتری آژانس دیگر');
    }

    /** @test */
    public function test_agent_with_own_scope_only_sees_own_customers(): void
    {
        $myCustomer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);
        $otherCustomer = Customer::factory()->forAgency($this->agency->id)->buyer()->create(['assigned_user_id' => $this->agent2->id]);

        $response = $this->actingAs($this->agent1)->get(route('customers.index'));

        $response->assertOk();
        $response->assertSee($myCustomer->name);
        $response->assertDontSee($otherCustomer->name);
    }

    /** @test */
    public function test_agent_with_agency_scope_sees_all_customers(): void
    {
        $customer1 = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);
        $customer2 = Customer::factory()->forAgency($this->agency->id)->buyer()->create(['assigned_user_id' => $this->agent2->id]);

        $response = $this->actingAs($this->agentAgency)->get(route('customers.index'));

        $response->assertOk();
        $response->assertSee($customer1->name);
        $response->assertSee($customer2->name);
    }

    /** @test */
    public function test_guest_cannot_access_customers(): void
    {
        $response = $this->get(route('customers.index'));
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function test_manager_can_create_customer(): void
    {
        $data = [
            'name' => 'احمد محمدی',
            'phone' => '۰۹۱۲۳۴۵۶۷۸۹',
            'type' => 'owner',
            'notes' => 'مشتری مهم',
        ];

        $response = $this->actingAs($this->manager)->post(route('customers.store'), $data);

        $response->assertRedirect(route('customers.show', Customer::first()));
        $this->assertDatabaseHas('customers', [
            'name' => 'احمد محمدی',
            'phone' => '09123456789',
            'type' => 'owner',
            'agency_id' => $this->agency->id,
        ]);
    }

    /** @test */
    public function test_agent_can_create_customer_assigned_to_self(): void
    {
        $data = [
            'name' => 'فاطمه احمدی',
            'phone' => '۰۹۱۲۳۴۵۶۷۸۰',
            'type' => 'buyer',
        ];

        $response = $this->actingAs($this->agent1)->post(route('customers.store'), $data);

        $response->assertRedirect(route('customers.show', Customer::first()));
        $customer = Customer::first();
        $this->assertEquals($this->agent1->id, $customer->assigned_user_id);
        $this->assertEquals('buyer', $customer->type);
    }

    /** @test */
    public function test_agent_cannot_set_assigned_user_id(): void
    {
        $data = [
            'name' => 'رضا رضایی',
            'phone' => '۰۹۱۲۳۴۵۶۷۸۱',
            'type' => 'both',
            'assigned_user_id' => $this->agent2->id,
        ];

        $response = $this->actingAs($this->agent1)->post(route('customers.store'), $data);

        $response->assertSessionHasErrors('assigned_user_id');
    }

    /** @test */
    public function test_manager_can_set_assigned_user_id(): void
    {
        $data = [
            'name' => 'مریم محمدی',
            'phone' => '۰۹۱۲۳۴۵۶۷۸۲',
            'type' => 'owner',
            'assigned_user_id' => $this->agent1->id,
        ];

        $response = $this->actingAs($this->manager)->post(route('customers.store'), $data);

        $response->assertRedirect();
        $customer = Customer::first();
        $this->assertEquals($this->agent1->id, $customer->assigned_user_id);
    }

    /** @test */
    public function test_phone_normalization_works_for_various_formats(): void
    {
        $formats = [
            '۰۹۱۲۳۴۵۶۷۸۹' => '09123456789',
            '09123456789' => '09123456789',
            '+989123456789' => '09123456789',
            '00989123456789' => '09123456789',
            '989123456789' => '09123456789',
            ' 0912 345 6789 ' => '09123456789',
        ];

        foreach ($formats as $input => $expected) {
            $input = (string) $input; // کلید عددی PHP به int تبدیل می‌شود؛ ورودی باید رشته بماند
            Customer::truncate();
            $response = $this->actingAs($this->manager)->post(route('customers.store'), [
                'name' => 'تست',
                'phone' => $input,
                'type' => 'owner',
            ]);

            $response->assertRedirect();
            $customer = Customer::first();
            $this->assertNotNull($customer, "برای فرمت «{$input}» مشتری ساخته نشد. خطاها: ".json_encode(session('errors')));
            $this->assertEquals($expected, $customer->phone, "فرمت {$input} باید به {$expected} نرمال شود");
        }
    }

    /** @test */
    public function test_duplicate_phone_in_same_agency_fails_validation(): void
    {
        Customer::factory()->forAgency($this->agency->id)->owner()->create(['phone' => '09123456789']);

        $response = $this->actingAs($this->manager)->post(route('customers.store'), [
            'name' => 'مشتری تکراری',
            'phone' => '۰۹۱۲۳۴۵۶۷۸۹',
            'type' => 'buyer',
        ]);

        $response->assertStatus(302); // فرم وب با خطای اعتبارسنجی به عقب هدایت می‌شود
        $response->assertSessionHasErrors('phone');
    }

    /** @test */
    public function test_check_phone_returns_existing_customer_in_same_agency(): void
    {
        $existing = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'name' => 'رضا محمدی',
            'phone' => '09120001122',
        ]);

        $response = $this->actingAs($this->manager)
            ->getJson(route('customers.check-phone', ['phone' => '۰۹۱۲ ۰۰۰ ۱۱۲۲']));

        $response->assertOk();
        $response->assertJsonPath('customer.id', $existing->id);
        $response->assertJsonPath('customer.name', 'رضا محمدی');
        $response->assertJsonPath('customer.phone', Digits::toPersian('09120001122'));
        $response->assertJsonPath('customer.type_label', 'مالک');
        $response->assertJsonPath('customer.url', route('customers.show', $existing));
    }

    /** @test */
    public function test_check_phone_returns_null_when_no_match(): void
    {
        $this->actingAs($this->manager)
            ->getJson(route('customers.check-phone', ['phone' => '09129999999']))
            ->assertOk()
            ->assertJsonPath('customer', null);
    }

    /** @test */
    public function test_check_phone_ignores_customers_from_other_agency(): void
    {
        Customer::factory()->forAgency($this->otherAgency->id)->owner()->create(['phone' => '09120001122']);

        $this->actingAs($this->manager)
            ->getJson(route('customers.check-phone', ['phone' => '09120001122']))
            ->assertOk()
            ->assertJsonPath('customer', null);
    }

    /** @test */
    public function test_check_phone_rejects_invalid_phone(): void
    {
        $this->actingAs($this->manager)
            ->getJson(route('customers.check-phone', ['phone' => '123']))
            ->assertOk()
            ->assertJsonPath('customer', null);
    }

    /** @test */
    public function test_guest_cannot_check_phone(): void
    {
        $this->getJson(route('customers.check-phone', ['phone' => '09120001122']))
            ->assertUnauthorized();
    }

    /** @test */
    public function test_phone_of_soft_deleted_customer_stays_reserved(): void
    {
        // ایندکس یکتای پایگاه داده شامل رکورد آرشیوشده است (تصمیم ۳۵):
        // شمارهٔ مشتری آرشیوشده آزاد نمی‌شود تا داده تاریخی از دست نرود.
        $old = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'phone' => '09125557777',
        ]);
        $old->delete();

        $response = $this->actingAs($this->manager)->post(route('customers.store'), [
            'name' => 'مشتری جدید با شماره تکراری',
            'phone' => '09125557777',
            'type' => 'buyer',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('customers', [
            'phone' => '09125557777',
            'deleted_at' => null,
        ]);
    }

    /** @test */
    public function test_merge_into_existing_customer_updates_instead_of_creating(): void
    {
        $existing = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'name' => 'رضا محمدی',
            'phone' => '09120001122',
            'notes' => 'یادداشت قبلی',
        ]);

        $response = $this->actingAs($this->manager)->post(route('customers.store'), [
            'name' => 'رضا محمدی',
            'phone' => '09120001122',
            'type' => 'buyer',
            'notes' => 'یادداشت تازه',
            'merge_target_id' => $existing->id,
        ]);

        $response->assertRedirect(route('customers.show', $existing));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('customers', 1);

        $existing->refresh();
        $this->assertSame(Customer::TYPE_BOTH, $existing->type, 'مالک + متقاضی باید «هر دو» شود');
        $this->assertStringContainsString('یادداشت قبلی', $existing->notes);
        $this->assertStringContainsString('یادداشت تازه', $existing->notes);
    }

    /** @test */
    public function test_merge_into_another_agency_customer_is_rejected(): void
    {
        $foreign = Customer::factory()->forAgency($this->otherAgency->id)->owner()->create([
            'phone' => '09120001122',
        ]);

        $response = $this->actingAs($this->manager)->post(route('customers.store'), [
            'name' => 'مشتری من',
            'phone' => '09120001122',
            'type' => 'buyer',
            'merge_target_id' => $foreign->id,
        ]);

        $response->assertSessionHasErrors('merge_target_id');
        $this->assertDatabaseCount('customers', 1);
    }

    /** @test */
    public function test_merge_requires_permission_to_update_the_target(): void
    {
        // مشتری متعلق به مشاور دیگر است؛ مشاور با دسترسی محدود نمی‌تواند آن را ادغام کند.
        $existing = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'phone' => '09120001122',
            'assigned_user_id' => $this->agent2->id,
        ]);

        $response = $this->actingAs($this->agent1)->post(route('customers.store'), [
            'name' => 'مشتری من',
            'phone' => '09120001122',
            'type' => 'buyer',
            'merge_target_id' => $existing->id,
        ]);

        $response->assertForbidden();
        $existing->refresh();
        $this->assertSame(Customer::TYPE_OWNER, $existing->type);
    }

    /** @test */
    public function test_same_phone_allowed_in_different_agencies(): void
    {
        Customer::factory()->forAgency($this->agency->id)->owner()->create(['phone' => '09123456789']);

        $response = $this->actingAs($this->otherManager)->post(route('customers.store'), [
            'name' => 'مشتری آژانس دیگر',
            'phone' => '۰۹۱۲۳۴۵۶۷۸۹',
            'type' => 'buyer',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', [
            'phone' => '09123456789',
            'agency_id' => $this->otherAgency->id,
        ]);
    }

    /** @test */
    public function test_validation_requires_name_phone_type(): void
    {
        $response = $this->actingAs($this->manager)->post(route('customers.store'), []);
        $response->assertSessionHasErrors(['name', 'phone', 'type']);
    }

    /** @test */
    public function test_invalid_type_rejected(): void
    {
        $response = $this->actingAs($this->manager)->post(route('customers.store'), [
            'name' => 'تست',
            'phone' => '09123456789',
            'type' => 'invalid',
        ]);
        $response->assertSessionHasErrors('type');
    }

    /** @test */
    public function test_manager_can_view_customer_details(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);

        $response = $this->actingAs($this->manager)->get(route('customers.show', $customer));

        $response->assertOk();
        $response->assertSee($customer->name);
        $response->assertSee($customer->typeLabel());
        $response->assertSee(Digits::toPersian($customer->phone));
    }

    /** @test */
    public function test_agent_can_view_own_customer_details(): void
    {
        $myCustomer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);
        $otherCustomer = Customer::factory()->forAgency($this->agency->id)->buyer()->create(['assigned_user_id' => $this->agent2->id]);

        $response = $this->actingAs($this->agent1)->get(route('customers.show', $myCustomer));
        $response->assertOk();

        $response = $this->actingAs($this->agent1)->get(route('customers.show', $otherCustomer));
        $response->assertNotFound(); // 404 via global scope
    }

    /** @test */
    public function test_agent_with_agency_scope_can_view_all_customers(): void
    {
        $customer1 = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);
        $customer2 = Customer::factory()->forAgency($this->agency->id)->buyer()->create(['assigned_user_id' => $this->agent2->id]);

        $response = $this->actingAs($this->agentAgency)->get(route('customers.show', $customer1));
        $response->assertOk();

        $response = $this->actingAs($this->agentAgency)->get(route('customers.show', $customer2));
        $response->assertOk();
    }

    /** @test */
    public function test_customer_from_other_agency_returns_404(): void
    {
        $otherCustomer = Customer::factory()->forAgency($this->otherAgency->id)->owner()->create();

        $response = $this->actingAs($this->manager)->get(route('customers.show', $otherCustomer));
        $response->assertNotFound();
    }

    /** @test */
    public function test_manager_can_update_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);

        $response = $this->actingAs($this->manager)->put(route('customers.update', $customer), [
            'name' => 'نام جدید',
            'phone' => '09123456780',
            'type' => 'both',
            'assigned_user_id' => $this->agent2->id,
            'notes' => 'یادداشت جدید',
        ]);

        $response->assertRedirect(route('customers.show', $customer));
        $customer->refresh();
        $this->assertEquals('نام جدید', $customer->name);
        $this->assertEquals('09123456780', $customer->phone);
        $this->assertEquals('both', $customer->type);
        $this->assertEquals($this->agent2->id, $customer->assigned_user_id);
        $this->assertEquals('یادداشت جدید', $customer->notes);
    }

    /** @test */
    public function test_agent_can_update_own_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);

        $response = $this->actingAs($this->agent1)->put(route('customers.update', $customer), [
            'name' => 'نام بروزرسانی شده',
            'phone' => '09123456781',
            'type' => 'buyer',
            'notes' => 'یادداشت مشاور',
        ]);

        $response->assertRedirect();
        $customer->refresh();
        $this->assertEquals('نام بروزرسانی شده', $customer->name);
        $this->assertEquals('buyer', $customer->type);
        // assigned_user_id نباید تغییر کند
        $this->assertEquals($this->agent1->id, $customer->assigned_user_id);
    }

    /** @test */
    public function test_agent_cannot_update_other_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent2->id]);

        $response = $this->actingAs($this->agent1)->put(route('customers.update', $customer), [
            'name' => 'هک',
            'phone' => '09123456782',
            'type' => 'owner',
        ]);

        $response->assertNotFound();
    }

    /** @test */
    public function test_agent_cannot_change_assigned_user_id_on_update(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);

        $response = $this->actingAs($this->agent1)->put(route('customers.update', $customer), [
            'name' => 'نام',
            'phone' => '09123456783',
            'type' => 'owner',
            'assigned_user_id' => $this->agent2->id,
        ]);

        $response->assertSessionHasErrors('assigned_user_id');
    }

    /** @test */
    public function test_manager_can_soft_delete_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);

        $response = $this->actingAs($this->manager)->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.index'));
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    /** @test */
    public function test_agent_can_soft_delete_own_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);

        $response = $this->actingAs($this->agent1)->delete(route('customers.destroy', $customer));

        $response->assertRedirect();
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    /** @test */
    public function test_agent_cannot_soft_delete_other_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent2->id]);

        $response = $this->actingAs($this->agent1)->delete(route('customers.destroy', $customer));

        $response->assertNotFound();
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deleted_at' => null]);
    }

    /** @test */
    public function test_soft_deleted_customers_excluded_from_index(): void
    {
        $active = Customer::factory()->forAgency($this->agency->id)->owner()->create();
        $deleted = Customer::factory()->forAgency($this->agency->id)->buyer()->create();
        $deleted->delete();

        $response = $this->actingAs($this->manager)->get(route('customers.index'));

        $response->assertSee($active->name);
        $response->assertDontSee($deleted->name);
    }

    /** @test */
    public function test_search_by_name_works(): void
    {
        Customer::factory()->forAgency($this->agency->id)->owner()->create(['name' => 'احمد محمدی']);
        Customer::factory()->forAgency($this->agency->id)->buyer()->create(['name' => 'فاطمه رضایی']);

        $response = $this->actingAs($this->manager)->get(route('customers.index', ['q' => 'احمد']));

        $response->assertSee('احمد محمدی');
        $response->assertDontSee('فاطمه رضایی');
    }

    /** @test */
    public function test_search_by_phone_works(): void
    {
        Customer::factory()->forAgency($this->agency->id)->owner()->create(['phone' => '09123456789']);
        Customer::factory()->forAgency($this->agency->id)->buyer()->create(['phone' => '09123456780']);

        $response = $this->actingAs($this->manager)->get(route('customers.index', ['q' => '09123456789']));

        $response->assertSee('09123456789');
        $response->assertDontSee('09123456780');
    }

    /** @test */
    public function test_filter_by_type_works(): void
    {
        $owner = Customer::factory()->forAgency($this->agency->id)->owner()->create();
        $buyer = Customer::factory()->forAgency($this->agency->id)->buyer()->create();
        $both = Customer::factory()->forAgency($this->agency->id)->both()->create();

        $response = $this->actingAs($this->manager)->get(route('customers.index', ['type' => 'owner']));

        $response->assertSee($owner->name);
        $response->assertDontSee($buyer->name);
        $response->assertDontSee($both->name);
    }

    /** @test */
    public function test_filter_by_assigned_user_works_for_manager(): void
    {
        $c1 = Customer::factory()->forAgency($this->agency->id)->owner()->create(['assigned_user_id' => $this->agent1->id]);
        $c2 = Customer::factory()->forAgency($this->agency->id)->buyer()->create(['assigned_user_id' => $this->agent2->id]);

        $response = $this->actingAs($this->manager)->get(route('customers.index', ['assigned_user_id' => $this->agent1->id]));

        $response->assertSee($c1->name);
        $response->assertDontSee($c2->name);
    }

    /** @test */
    public function test_type_label_method_returns_correct_labels(): void
    {
        $owner = Customer::factory()->forAgency($this->agency->id)->owner()->make();
        $buyer = Customer::factory()->forAgency($this->agency->id)->buyer()->make();
        $both = Customer::factory()->forAgency($this->agency->id)->both()->make();

        $this->assertEquals('مالک', $owner->typeLabel());
        $this->assertEquals('متقاضی', $buyer->typeLabel());
        $this->assertEquals('هر دو', $both->typeLabel());
    }

    /** @test */
    public function test_is_owner_and_is_buyer_methods_work(): void
    {
        $owner = Customer::factory()->forAgency($this->agency->id)->owner()->make();
        $buyer = Customer::factory()->forAgency($this->agency->id)->buyer()->make();
        $both = Customer::factory()->forAgency($this->agency->id)->both()->make();

        $this->assertTrue($owner->isOwner());
        $this->assertFalse($owner->isBuyer());

        $this->assertFalse($buyer->isOwner());
        $this->assertTrue($buyer->isBuyer());

        $this->assertTrue($both->isOwner());
        $this->assertTrue($both->isBuyer());
    }

    /** @test */
    public function test_agent_with_agency_scope_cannot_update_or_delete_another_agents_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'assigned_user_id' => $this->agent1->id,
            'phone' => '09121110000',
        ]);

        // مشاهده مجاز است (access_scope=agency)؛ ویرایش و حذف نه (تصمیم ۱۵).
        $this->actingAs($this->agentAgency)->get(route('customers.show', $customer))->assertOk();

        $this->actingAs($this->agentAgency)->put(route('customers.update', $customer), [
            'name' => 'هک',
            'phone' => '09121110000',
            'type' => 'owner',
        ])->assertForbidden();

        $this->actingAs($this->agentAgency)->delete(route('customers.destroy', $customer))->assertForbidden();

        $customer->refresh();
        $this->assertNotEquals('هک', $customer->name);
        $this->assertNull($customer->deleted_at);
    }

    /** @test */
    public function test_check_phone_hides_identity_of_another_agents_customer(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'assigned_user_id' => $this->agent2->id,
            'phone' => '09121110001',
        ]);

        $this->actingAs($this->agent1)
            ->getJson(route('customers.check-phone', ['phone' => '09121110001']))
            ->assertOk()
            ->assertJsonPath('customer.id', null)
            ->assertJsonPath('customer.name', null)
            ->assertJsonPath('customer.url', null)
            ->assertJsonPath('customer.can_merge', false);

        $this->actingAs($this->manager)
            ->getJson(route('customers.check-phone', ['phone' => '09121110001']))
            ->assertOk()
            ->assertJsonPath('customer.name', $customer->name)
            ->assertJsonPath('customer.can_merge', true);
    }

    /** @test */
    public function test_check_phone_reports_archived_customer_and_blocks_merge(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'assigned_user_id' => $this->manager->id,
            'phone' => '09121110002',
        ]);
        $customer->delete();

        $this->actingAs($this->manager)
            ->getJson(route('customers.check-phone', ['phone' => '09121110002']))
            ->assertOk()
            ->assertJsonPath('customer.archived', true)
            ->assertJsonPath('customer.can_merge', false)
            ->assertJsonPath('customer.id', null);

        $this->actingAs($this->manager)->post(route('customers.store'), [
            'name' => 'تلاش دوباره',
            'phone' => '09121110002',
            'type' => 'owner',
            'merge_target_id' => $customer->id,
        ])->assertSessionHasErrors('phone');
    }

    /** @test */
    public function test_archived_count_is_shown_next_to_the_archived_filter(): void
    {
        Customer::factory()->forAgency($this->agency->id)->owner()->create()->delete();
        Customer::factory()->forAgency($this->agency->id)->owner()->create()->delete();

        $this->actingAs($this->manager)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertViewHas('archivedCount', 2)
            ->assertSee('شامل آرشیوها')
            ->assertSee('(۲)');
    }

    /** @test */
    public function test_archived_count_is_digits_persian_and_scoped(): void
    {
        Customer::factory()->forAgency($this->agency->id)->owner()
            ->create(['assigned_user_id' => $this->agent2->id])->delete();
        Customer::factory()->forAgency($this->otherAgency->id)->owner()->create()->delete();

        $this->actingAs($this->agent1)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertViewHas('archivedCount', 0)
            ->assertSee('(۰)');

        $this->actingAs($this->manager)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertViewHas('archivedCount', 1);
    }

    /** @test */
    public function test_merge_requires_matching_phone(): void
    {
        $target = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'assigned_user_id' => $this->manager->id,
            'phone' => '09121110003',
        ]);

        $originalNotes = $target->notes;

        $this->actingAs($this->manager)->post(route('customers.store'), [
            'name' => 'متفرقه',
            'phone' => '09121110004',
            'type' => 'buyer',
            'notes' => 'یادداشت ناخواسته',
            'merge_target_id' => $target->id,
        ])->assertSessionHasErrors('phone');

        $target->refresh();
        $this->assertEquals('owner', $target->type);
        $this->assertEquals($originalNotes, $target->notes);
        $this->assertDatabaseMissing('customers', ['phone' => '09121110004']);
    }
}
