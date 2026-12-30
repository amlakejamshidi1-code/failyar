<?php

namespace App\Http\Controllers;

use App\Http\Requests\MergeCustomerRequest;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\FollowUp;
use App\Models\Property;
use App\Models\User;
use App\Support\Digits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * ادغام کامل دو مشتری (TASK-018، تصمیم ۵۵).
 *
 * رکورد جاری از مسیر می‌آید و رکورد دوم از فرم. هر دو باید فعال، در همان
 * آژانس و قابل‌ویرایش برای کاربر باشند. انتقال رابطه‌ها و حذف نرم بازنده
 * در یک تراکنش انجام می‌شود.
 */
class CustomerMergeController extends Controller
{
    public function create(Request $request, Customer $customer): View
    {
        $this->authorize('update', $customer);

        $user = $request->user();

        return view('customers.merge', [
            'customer' => $customer,
            'candidates' => $this->candidates($user, $customer),
            'agents' => $this->assignableUsers($user),
            'showAgentSelect' => $user->isManager(),
        ]);
    }

    public function store(MergeCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // رکورد دوم با اسکوپ آژانس، حذف نرم و دامنهٔ دید کاربر پیدا می‌شود؛
        // رکورد آژانس دیگر یا آرشیوشده ۴۰۴ می‌گیرد و وجودش لو نمی‌رود.
        $other = Customer::query()
            ->visibleTo($user)
            ->findOrFail((int) $validated['other_customer_id']);

        $this->authorize('update', $other);

        if ($other->is($customer)) {
            return back()
                ->withInput()
                ->withErrors(['other_customer_id' => 'ادغام یک مشتری با خودش ممکن نیست.']);
        }

        // `name_source` به رکورد مسیر («current») و مشتری انتخاب‌شده («other»)
        // اشاره دارد، نه به ماندگار/بازنده؛ تا جابه‌جا کردن آن‌ها معنا را عوض نکند.
        $nameRecord = $validated['name_source'] === 'other' ? $other : $customer;

        [$keep, $drop] = $validated['survivor'] === 'other'
            ? [$other, $customer]
            : [$customer, $other];

        // نام‌ها پیش از تغییر ذخیره می‌شوند؛ وگرنه وقتی نام از رکورد بازنده
        // برداشته شود، پیام موفقیت «X در X ادغام شد» می‌شود.
        $keepNameBefore = $keep->name;
        $dropNameBefore = $drop->name;

        $counts = DB::transaction(function () use ($keep, $drop, $nameRecord, $validated, $user): array {
            // قفل ردیف‌ها داخل تراکنش: ارسال دوبارهٔ هم‌زمان همان فرم یا ادغام
            // هم‌زمان دو درخواست، انتقال و شمارش را تکرار نمی‌کند. رکوردی که در
            // این فاصله آرشیو شده باشد با findOrFail به ۴۰۴ می‌رسد.
            $keep = Customer::query()->lockForUpdate()->findOrFail($keep->id);
            $drop = Customer::query()->lockForUpdate()->findOrFail($drop->id);

            $counts = [
                'properties' => Property::withTrashed()
                    ->where('owner_customer_id', $drop->id)
                    ->update(['owner_customer_id' => $keep->id]),
                'demands' => Demand::withTrashed()
                    ->where('customer_id', $drop->id)
                    ->update(['customer_id' => $keep->id]),
                'follow_ups' => FollowUp::query()
                    ->where('customer_id', $drop->id)
                    ->update(['customer_id' => $keep->id]),
            ];

            $keep->name = $nameRecord->name;
            $keep->type = $this->mergedType($keep->type, $drop->type);
            $keep->notes = $this->mergeNotes($keep->notes, $drop->notes);

            // مشاور مسئول: «بدون تغییر» یعنی مقدار رکورد ماندگار بماند.
            if ($user->isManager() && isset($validated['assigned_user_id'])) {
                $choice = $validated['assigned_user_id'];

                if ($choice === 'none') {
                    $keep->assigned_user_id = null;
                } elseif ($choice !== 'keep') {
                    $keep->assigned_user_id = (int) $choice;
                }
            }

            $keep->save();

            // اجتماع امکانات/برچسب‌ها: موارد ماندگار حفظ می‌شوند و موارد بازنده اضافه می‌شوند.
            $keep->amenities()->syncWithoutDetaching($drop->amenities()->pluck('amenities.id')->all());
            $keep->tags()->syncWithoutDetaching($drop->tags()->pluck('tags.id')->all());

            $drop->merged_into_id = $keep->id;
            $drop->save();
            $drop->delete();

            return $counts;
        });

        return redirect()
            ->route('customers.index')
            ->with('status', $this->successMessage($dropNameBefore, $keepNameBefore, $counts))
            ->with('view_merge_survivor', $keep->id);
    }

    /**
     * @param  array{properties: int, demands: int, follow_ups: int}  $counts
     */
    private function successMessage(string $dropName, string $keepName, array $counts): string
    {
        return sprintf(
            'مشتری «%s» در «%s» ادغام شد؛ %s ملک، %s تقاضا و %s پیگیری منتقل شد.',
            $dropName,
            $keepName,
            Digits::toPersian($counts['properties']),
            Digits::toPersian($counts['demands']),
            Digits::toPersian($counts['follow_ups']),
        );
    }

    private function mergedType(string $current, string $incoming): string
    {
        return $current === $incoming ? $current : Customer::TYPE_BOTH;
    }

    private function mergeNotes(?string $current, ?string $incoming): ?string
    {
        $current = trim((string) $current);
        $incoming = trim((string) $incoming);

        if ($incoming === '') {
            return $current === '' ? null : $current;
        }

        return $current === '' ? $incoming : $current."\n\n".$incoming;
    }

    /**
     * مشتریان فعالی که کاربر می‌تواند ویرایش کند و طرف دوم ادغام می‌شوند.
     *
     * @return Collection<int, Customer>
     */
    private function candidates(User $user, Customer $customer): Collection
    {
        return Customer::query()
            ->visibleTo($user)
            ->whereKeyNot($customer->id)
            ->orderBy('name')
            ->get()
            ->filter(fn (Customer $candidate): bool => $user->can('update', $candidate))
            ->values();
    }

    /**
     * @return Collection<int, User>
     */
    private function assignableUsers(User $user): Collection
    {
        if (! $user->isManager()) {
            return collect([$user]);
        }

        return User::query()
            ->where('agency_id', $user->agency_id)
            ->where('status', User::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();
    }
}
