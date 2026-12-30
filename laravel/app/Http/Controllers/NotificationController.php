<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * مرکز اعلان درون‌برنامه‌ای (TASK-023).
 *
 * هر کوئری به agency_id کاربر احراز‌شده محدود است (GlobalScope تِرِیت
 * BelongsToAgency) و افزون بر آن به user_id همان کاربر. بنابراین اعلان
 * آژانس دیگر یا کاربر دیگر نه دیده می‌شود و نه شمارش.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = Notification::query()
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * فهرست تازه برای زنگ سرصفحه (فراخوانی با fetch در اپ‌شل).
     */
    public function latest(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Notification::query()->where('user_id', $user->id);

        $unreadCount = (clone $query)->unread()->count();

        $items = $query->latest()
            ->limit(8)
            ->get()
            ->map(fn (Notification $notification): array => [
                'id' => $notification->id,
                'title' => $notification->title,
                'body' => $notification->body,
                'type' => $notification->type,
                'type_label' => Notification::typeLabel($notification->type),
                'link' => $notification->link,
                'unread' => ! $notification->isRead(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
        ]);
    }

    /**
     * علامت‌گذاری یک اعلان به‌عنوان خوانده‌شده.
     */
    public function read(Request $request, int $notification): RedirectResponse|JsonResponse
    {
        $model = $this->findForUser($request, $notification);

        $model->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'اعلان خوانده شد.');
    }

    /**
     * علامت‌گذاری همهٔ اعلان‌های کاربر جاری به‌عنوان خوانده‌شده.
     */
    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        Notification::query()
            ->where('user_id', $user->id)
            ->unread()
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'همهٔ اعلان‌ها خوانده شدند.');
    }

    /**
     * یافتن اعلان متعلق به کاربر جاری.
     *
     * اعلان آژانس دیگر یا کاربر دیگر در دسترس نیست و ۴۰۴ می‌دهد
     * (نه ۴۰۳ تا وجود داده افشا نشود).
     */
    private function findForUser(Request $request, int $id): Notification
    {
        return Notification::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);
    }
}
