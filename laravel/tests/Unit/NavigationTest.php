<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\Navigation;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    public function test_built_modules_are_the_only_enabled_destinations(): void
    {
        $enabled = array_values(array_filter(
            Navigation::mainItems(),
            static fn (array $item): bool => $item['enabled']
        ));

        $this->assertSame(
            ['dashboard', 'properties', 'customers', 'demands', 'calendar', 'matching', 'notifications'],
            array_column($enabled, 'key')
        );
        $this->assertSame(
            ['dashboard', 'properties.index', 'customers.index', 'demands.index', 'calendar.index', 'matching.index', 'notifications.index'],
            array_column($enabled, 'route')
        );
    }

    public function test_properties_uses_a_route_pattern_for_active_state(): void
    {
        foreach (Navigation::mainItems() as $item) {
            if ($item['key'] !== 'properties') {
                continue;
            }

            $this->assertSame('properties.*', $item['match']);

            return;
        }

        $this->fail('آیتم properties در ناوبری وجود ندارد.');
    }

    public function test_every_main_section_now_has_a_route(): void
    {
        foreach (Navigation::mainItems() as $item) {
            $this->assertNotNull($item['route'], "آیتم {$item['key']} باید مسیر داشته باشد.");
            $this->assertTrue($item['enabled']);
        }
    }

    public function test_manager_sees_settings_item(): void
    {
        $labels = $this->labels(Navigation::groups($this->user(User::ROLE_MANAGER)));

        $this->assertSame([
            'داشبورد',
            'فایل‌ها',
            'مشتریان',
            'درخواست‌ها',
            'تقویم و پیگیری',
            'تطبیق',
            'اعلان‌ها',
            'تغییر رمز عبور',
            'تنظیمات',
        ], $labels);
    }

    public function test_agent_sees_password_item_but_not_settings(): void
    {
        $labels = $this->labels(Navigation::groups($this->user(User::ROLE_AGENT)));

        $this->assertNotContains('تنظیمات', $labels);
        $this->assertContains('تغییر رمز عبور', $labels);
        $this->assertContains('داشبورد', $labels);
    }

    public function test_agent_does_not_see_settings_item(): void
    {
        $labels = $this->labels(Navigation::groups($this->user(User::ROLE_AGENT)));

        $this->assertNotContains('تنظیمات', $labels);
        $this->assertContains('داشبورد', $labels);
    }

    public function test_guest_does_not_see_manager_only_items(): void
    {
        $groups = Navigation::groups(null);

        $this->assertNotContains('تنظیمات', $this->labels($groups));
        $this->assertCount(1, $groups);
    }

    /**
     * @param  list<array{label: ?string, items: list<array<string, mixed>>}>  $groups
     * @return list<string>
     */
    private function labels(array $groups): array
    {
        $labels = [];

        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $labels[] = $item['label'];
            }
        }

        return $labels;
    }

    private function user(string $role): User
    {
        $user = new User;
        $user->role = $role;

        return $user;
    }
}
