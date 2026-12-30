<?php

namespace App\Support;

use App\Models\User;

/**
 * تعریف ناوبری اصلی برنامه.
 *
 * ماژول‌های ساخته‌نشده با route = null تعریف می‌شوند تا در رابط غیرفعال
 * نمایش داده شوند و لینک شکسته ساخته نشود. هر ماژول جدید فقط route خود
 * را در همین فایل مقدار می‌دهد.
 */
final class Navigation
{
    /**
     * @return list<array{label: ?string, items: list<array{key: string, label: string, icon: string, route: ?string, match: ?string, role: ?string, enabled: bool}>}>
     */
    public static function groups(?User $user): array
    {
        $groups = [
            ['label' => null, 'items' => self::mainItems()],
            // بخش «حساب کاربری» فقط برای کاربر وارد‌شده معنا دارد؛ مهمان آن را نمی‌بیند.
            ['label' => 'حساب کاربری', 'items' => $user === null ? [] : self::accountItems()],
        ];

        $groups = array_map(function (array $group) use ($user): array {
            $group['items'] = array_values(array_filter(
                $group['items'],
                static fn (array $item): bool => $item['role'] === null
                    || ($user !== null && $user->role === $item['role'])
            ));

            return $group;
        }, $groups);

        return array_values(array_filter(
            $groups,
            static fn (array $group): bool => $group['items'] !== []
        ));
    }

    /**
     * @return list<array{key: string, label: string, icon: string, route: ?string, match: ?string, role: ?string, enabled: bool}>
     */
    public static function mainItems(): array
    {
        return [
            self::item('dashboard', 'داشبورد', 'grid', route: 'dashboard'),
            self::item('properties', 'فایل‌ها', 'home', route: 'properties.index', activePattern: 'properties.*'),
            self::item('customers', 'مشتریان', 'users', route: 'customers.index', activePattern: 'customers.*'),
            self::item('demands', 'درخواست‌ها', 'list', route: 'demands.index', activePattern: 'demands.*'),
            self::item('calendar', 'تقویم و پیگیری', 'calendar', route: 'calendar.index', activePattern: 'calendar.*'),
            self::item('matching', 'تطبیق', 'matching', route: 'matching.index', activePattern: 'matching.*'),
            self::item('notifications', 'اعلان‌ها', 'bell', route: 'notifications.index', activePattern: 'notifications.*'),
        ];
    }

    /**
     * @return list<array{key: string, label: string, icon: string, route: ?string, match: ?string, role: ?string, enabled: bool}>
     */
    public static function accountItems(): array
    {
        return [
            self::item('password', 'تغییر رمز عبور', 'user', route: 'account.password.edit', activePattern: 'account.password.*'),
            self::item('settings', 'تنظیمات', 'settings', route: 'settings.agency.edit', activePattern: 'settings.*', role: User::ROLE_MANAGER),
        ];
    }

    /**
     * @return array{key: string, label: string, icon: string, route: ?string, match: ?string, role: ?string, enabled: bool}
     */
    private static function item(
        string $key,
        string $label,
        string $icon,
        ?string $route = null,
        ?string $activePattern = null,
        ?string $role = null,
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            'route' => $route,
            'match' => $activePattern ?? $route,
            'role' => $role,
            'enabled' => $route !== null,
        ];
    }
}
