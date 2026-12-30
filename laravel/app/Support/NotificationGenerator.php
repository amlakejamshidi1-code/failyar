<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\Notification;
use App\Models\Property;
use App\Models\User;

/**
 * ساخت اعلان درون‌برنامه‌ای برای تطبیق ملک تازه با تقاضاهای فعال.
 *
 * هر تقاضای سازگار یک اعلان برای «مسئول تقاضا» می‌سازد. اگر تقاضا مسئول
 * مشخصی نداشته باشد، اعلان برای ثبت‌کنندهٔ ملک ساخته نمی‌شود؛ به‌جای آن
 * اعلان به مدیر آژانس می‌رود تا پیگیری از دست نرود.
 *
 * اعلان‌ها همیشه در آژانس خود ملک ساخته می‌شوند؛ حتی اگر تقاضا از یک
 * کاربر دیگر همان آژانس باشد.
 */
final class NotificationGenerator
{
    /** سقف اعلان‌های هر ملک تا سیل اعلان ساخته نشود. */
    public const MAX_PER_PROPERTY = 25;

    /**
     * ساخت اعلان برای تقاضاهای سازگار با ملک تازه.
     *
     * @return int تعداد اعلان‌های ساخته‌شده
     */
    public static function propertyMatched(Property $property): int
    {
        $user = auth()->user();

        if ($user === null) {
            return 0;
        }

        $demands = PropertyMatching::candidatesQuery($property, $user)
            ->with('customer')
            ->limit(self::MAX_PER_PROPERTY)
            ->get();

        $created = 0;

        foreach ($demands as $demand) {
            if (DemandMatching::classify($demand, $property)['status'] !== DemandMatching::MATCH) {
                continue;
            }

            $recipient = self::recipientFor($demand, $user);

            if ($recipient === null) {
                continue;
            }

            Notification::create([
                'user_id' => $recipient->id,
                'title' => 'ملک تازه مطابق تقاضا',
                'body' => self::body($demand, $property),
                'type' => Notification::TYPE_MATCH,
                'link' => route('demands.matching', $demand),
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * گیرندهٔ اعلان: مسئول تقاضا، سپس مدیر آژانس، و در نهایت ثبت‌کننده.
     */
    private static function recipientFor(Demand $demand, User $actor): ?User
    {
        $assigned = $demand->assigned_user_id
            ? User::query()->whereKey($demand->assigned_user_id)->first()
            : null;

        if ($assigned !== null) {
            return $assigned;
        }

        $manager = User::query()
            ->where('role', User::ROLE_MANAGER)
            ->orderBy('id')
            ->first();

        return $manager ?? $actor;
    }

    private static function body(Demand $demand, Property $property): string
    {
        $customer = $demand->customer?->name ?? 'مشتری نامشخص';
        $code = $property->code ?? ('#'.$property->id);

        return sprintf('ملک %s با تقاضای %s سازگار است.', $code, $customer);
    }
}
