<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\Notification;
use App\Models\Property;
use App\Models\User;
use App\Support\NotificationGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * مرکز اعلان درون‌برنامه‌ای (TASK-023).
 *
 * - هر کاربر فقط اعلان‌های خودش را می‌بیند و می‌شمارد.
 * - اعلان آژانس دیگر یا کاربر دیگر ۴۰۴ می‌شود، نه ۴۰۳.
 * - خواندن یک اعلان یا همهٔ اعلان‌ها فقط ردیف‌های خود کاربر را تغییر می‌دهد.
 */
class NotificationCenterTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private Agency $otherAgency;

    private User $manager;

    private User $colleague;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = $this->createAgency();
        $this->otherAgency = $this->createAgency();

        $this->manager = $this->createUser($this->agency, ['role' => User::ROLE_MANAGER]);
        $this->colleague = $this->createUser($this->agency, ['role' => User::ROLE_AGENT]);
        $this->stranger = $this->createUser($this->otherAgency, ['role' => User::ROLE_MANAGER]);
    }

    private function notificationFor(User $user, array $attributes = []): Notification
    {
        return Notification::factory()->forUser($user)->create($attributes);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->getJson(route('notifications.latest'))->assertUnauthorized();
    }

    public function test_index_lists_only_own_notifications(): void
    {
        $mine = $this->notificationFor($this->manager, ['title' => 'اعلان من']);
        $this->notificationFor($this->colleague, ['title' => 'اعلان همکار']);
        $this->notificationFor($this->stranger, ['title' => 'اعلان آژانس دیگر']);

        $response = $this->actingAs($this->manager)->get(route('notifications.index'));

        $response->assertOk();
        $response->assertSee('اعلان من');
        $response->assertDontSee('اعلان همکار');
        $response->assertDontSee('اعلان آژانس دیگر');
        $this->assertNotNull($mine->fresh());
    }

    public function test_index_shows_empty_state_when_no_notifications(): void
    {
        $this->actingAs($this->manager)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('اعلانی ندارید.');
    }

    public function test_latest_returns_unread_count_and_own_items_only(): void
    {
        $this->notificationFor($this->manager);
        $this->notificationFor($this->manager);
        $this->notificationFor($this->manager, ['read_at' => now()]);
        $this->notificationFor($this->colleague);

        $response = $this->actingAs($this->manager)
            ->getJson(route('notifications.latest'));

        $response->assertOk();
        $response->assertJsonPath('unread_count', 2);
        $this->assertCount(3, $response->json('items'));
        $this->assertSame(
            ['id', 'title', 'body', 'type', 'type_label', 'link', 'unread', 'created_at'],
            array_keys($response->json('items.0'))
        );
    }

    public function test_latest_does_not_leak_other_agency_items(): void
    {
        $this->notificationFor($this->stranger, ['title' => 'راز آژانس دیگر']);
        $this->notificationFor($this->colleague);

        $response = $this->actingAs($this->manager)
            ->getJson(route('notifications.latest'));

        $response->assertOk();
        $response->assertJsonPath('unread_count', 0);
        $this->assertCount(0, $response->json('items'));
        $response->assertDontSee('راز آژانس دیگر');
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $notification = $this->notificationFor($this->manager);
        $this->assertFalse($notification->isRead());

        $this->actingAs($this->manager)
            ->patchJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $fresh = $notification->fresh();
        $this->assertTrue($fresh->isRead());
        $this->assertNotNull($fresh->read_at);
    }

    public function test_marking_read_via_form_redirects_back_with_status(): void
    {
        $notification = $this->notificationFor($this->manager);

        $this->actingAs($this->manager)
            ->from(route('notifications.index'))
            ->patch(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'اعلان خوانده شد.');

        $this->assertTrue($notification->fresh()->isRead());
    }

    public function test_marking_colleague_notification_returns_not_found(): void
    {
        $theirs = $this->notificationFor($this->colleague);

        $this->actingAs($this->manager)
            ->patchJson(route('notifications.read', $theirs->id))
            ->assertNotFound();

        $this->assertFalse($theirs->fresh()->isRead());
    }

    public function test_marking_other_agency_notification_returns_not_found(): void
    {
        $foreign = $this->notificationFor($this->stranger);

        $this->actingAs($this->manager)
            ->patchJson(route('notifications.read', $foreign->id))
            ->assertNotFound();

        $this->assertFalse($foreign->fresh()->isRead());
    }

    public function test_read_all_marks_only_own_notifications(): void
    {
        $first = $this->notificationFor($this->manager);
        $second = $this->notificationFor($this->manager);
        $colleagueUnread = $this->notificationFor($this->colleague);
        $foreignUnread = $this->notificationFor($this->stranger);

        $this->actingAs($this->manager)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertTrue($first->fresh()->isRead());
        $this->assertTrue($second->fresh()->isRead());
        $this->assertFalse($colleagueUnread->fresh()->isRead());
        $this->assertFalse($foreignUnread->fresh()->isRead());
    }

    public function test_read_all_leaves_already_read_timestamp_untouched(): void
    {
        $stamp = now()->subDays(3)->startOfSecond();
        $read = $this->notificationFor($this->manager, ['read_at' => $stamp]);

        $this->actingAs($this->manager)->postJson(route('notifications.read-all'))->assertOk();

        $this->assertTrue($read->fresh()->read_at->equalTo($stamp));
    }

    public function test_topbar_shows_unread_badge_for_logged_in_user(): void
    {
        $this->notificationFor($this->manager);
        $this->notificationFor($this->manager);

        $this->actingAs($this->manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-notification-badge', false)
            ->assertSee('>2<', false);
    }

    public function test_topbar_badge_is_hidden_when_nothing_unread(): void
    {
        $this->notificationFor($this->manager, ['read_at' => now()]);

        $response = $this->actingAs($this->manager)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-notification-badge', false);
        $response->assertSee('hidden', false);
    }

    public function test_agency_scope_hides_foreign_notifications_from_model_queries(): void
    {
        $this->notificationFor($this->stranger, ['title' => 'خارج از دسترس']);

        $this->actingAs($this->manager);

        $this->assertSame(0, Notification::query()->count());
        $this->assertNull(Notification::query()->where('title', 'خارج از دسترس')->first());
    }

    public function test_notification_requires_authentication_for_all_endpoints(): void
    {
        $notification = $this->notificationFor($this->manager);

        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->get(route('notifications.latest'))->assertRedirect(route('login'));
        $this->patch(route('notifications.read', $notification->id))->assertRedirect(route('login'));
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
    }

    public function test_mark_all_as_read_is_idempotent(): void
    {
        $notification = $this->notificationFor($this->manager);

        $this->actingAs($this->manager)->postJson(route('notifications.read-all'))->assertOk();
        $firstStamp = $notification->fresh()->read_at;

        $this->travel(2)->minutes();

        $this->actingAs($this->manager)->postJson(route('notifications.read-all'))->assertOk();

        $this->assertTrue($notification->fresh()->read_at->equalTo($firstStamp));
    }

    public function test_property_store_generates_notification_for_matching_demand(): void
    {
        $customer = Customer::factory()->create(['agency_id' => $this->agency->id]);

        $demand = Demand::factory()->forAgency($this->agency->id)->create([
            'customer_id' => $customer->id,
            'listing_section' => 'residential',
            'deal_type' => 'sale',
            'min_price' => 3000000000,
            'max_price' => 6000000000,
            'min_area_sqm' => 80,
            'max_area_sqm' => 150,
            'assigned_user_id' => $this->colleague->id,
        ]);

        $this->actingAs($this->manager)
            ->post(route('properties.store'), [
                'title' => 'آپارتمان سازگار',
                'listing_section' => 'residential',
                'property_type' => 'apartment',
                'deal_type' => 'sale',
                'area_name' => 'سعادت‌آباد',
                'area_sqm' => '۱۲۰',
                'rooms' => '۳',
                'sale_price' => '۵,۰۰۰,۰۰۰,۰۰۰',
                'owner_name' => 'مالک آزمون',
                'owner_phone' => '۰۹۱۲۳۴۵۶۷۸۹',
            ])
            ->assertRedirect();

        $created = Notification::query()
            ->where('user_id', $this->colleague->id)
            ->where('type', Notification::TYPE_MATCH)
            ->get();

        $this->assertCount(1, $created);
        $this->assertStringContainsString($demand->customer?->name, $created->first()->body);
    }

    public function test_generation_does_not_notify_users_of_other_agencies(): void
    {
        Customer::factory()->create(['agency_id' => $this->otherAgency->id]);
        $foreignDemand = Demand::factory()->forAgency($this->otherAgency->id)->create([
            'customer_id' => Customer::query()->withoutGlobalScopes()->where('agency_id', $this->otherAgency->id)->value('id'),
            'assigned_user_id' => $this->stranger->id,
        ]);

        $property = Property::factory()->create(['agency_id' => $this->agency->id]);

        $this->actingAs($this->manager);

        $created = NotificationGenerator::propertyMatched($property);

        $this->assertSame(0, $created);
        $this->assertSame(0, Notification::query()->withoutGlobalScopes()->where('user_id', $this->stranger->id)->count());
        $this->assertNotNull($foreignDemand->fresh());
    }
}
