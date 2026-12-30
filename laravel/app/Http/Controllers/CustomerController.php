<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\FollowUp;
use App\Models\User;
use App\Support\AmenityTagOptions;
use App\Support\CustomerFilters;
use App\Support\Digits;
use App\Support\PhoneNumber;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $user = $request->user();
        $agents = $this->assignableUsers($user);
        $filters = CustomerFilters::fromRequest($request)
            ->withAgentNames($agents->pluck('name', 'id')->all());

        $query = Customer::query()
            ->visibleTo($user)
            ->with(['assignedUser', 'mergedInto'])
            ->withTags();

        // فهرست پیش‌فرض فقط رکوردهای فعال را نشان می‌دهد؛ آرشیوشده‌ها فقط با فیلتر صریح.
        if ($filters->showArchived) {
            $query->withTrashed();
        }

        $filters->apply($query);

        $customers = $query->latest()->paginate(20)->withQueryString();

        $archivedCount = Customer::onlyTrashed()
            ->visibleTo($user)
            ->count();

        return view('customers.index', [
            'customers' => $customers,
            'filters' => $filters,
            'archivedCount' => $archivedCount,
            'types' => Customer::types(),
            'agents' => $agents,
            'showAgentFilter' => $user->hasAgencyWideAccess(),
            'amenityFilterGroups' => AmenityTagOptions::amenityGroups(),
            'tagFilters' => AmenityTagOptions::activeTags(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Customer::class);

        $user = $request->user();

        return view('customers.create', [
            'types' => Customer::types(),
            'agents' => $this->assignableUsers($user),
            'showAgentSelect' => $user->isManager(),
            'amenityGroups' => AmenityTagOptions::amenityGroups(),
            'tags' => AmenityTagOptions::activeTags(),
        ]);
    }

    /**
     * جست‌وجوی سریع مشتری با شماره، برای هشدار «شماره تکراری» در فرم ثبت.
     */
    public function checkPhone(Request $request): JsonResponse
    {
        $this->authorize('create', Customer::class);

        $phone = PhoneNumber::normalize(
            is_string($request->query('phone')) ? $request->query('phone') : null
        );

        if ($phone === null || ! PhoneNumber::isValid($phone)) {
            return response()->json(['customer' => null]);
        }

        $user = $request->user();

        // رکورد آرشیوشده هم در یکتایی سخت شماره حساب می‌شود؛ پس باید دیده شود
        // تا کاربر پیام مبهم اعتبارسنجی نگیرد.
        /** @var Customer|null $existing */
        $existing = Customer::withTrashed()
            ->where('phone', $phone)
            ->first();

        if ($existing === null) {
            return response()->json(['customer' => null]);
        }

        // تصمیم ۱۰ و ۱۵: مشاور بدون دسترسی آژانسی نباید هویت مشتری همکار را ببیند.
        $archived = $existing->trashed();
        $canView = ! $archived && $user->can('view', $existing);
        $canMerge = $canView && $user->can('update', $existing);

        return response()->json([
            'customer' => [
                'id' => $canView ? $existing->id : null,
                'name' => $canView ? $existing->name : null,
                'phone' => Digits::toPersian($existing->phone),
                'type_label' => $canView ? $existing->typeLabel() : null,
                'url' => $canView ? route('customers.show', $existing) : null,
                'can_merge' => $canMerge,
                'archived' => $archived,
            ],
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // ادغام با مشتری موجود: شماره قفل است و رکورد دوم «ثبت با همین شماره» نمی‌شود.
        if (! empty($validated['merge_target_id'])) {
            return $this->mergeInto($validated, $user);
        }

        $data = $this->payload($validated, $user);
        $assignedUserId = $this->assignedUserIdForCreate($validated, $user);

        try {
            $customer = DB::transaction(function () use ($data, $user, $assignedUserId, $validated): Customer {
                $customer = new Customer($data);
                $customer->agency_id = $user->agency_id;
                $customer->assigned_user_id = $assignedUserId;
                $customer->save();

                $customer->amenities()->sync($validated['amenities'] ?? []);
                $customer->tags()->sync($validated['tags'] ?? []);

                return $customer;
            });

            return redirect()
                ->route('customers.show', $customer)
                ->with('status', 'مشتری با موفقیت ثبت شد.');
        } catch (QueryException $e) {
            // مدیریت خطای یکتایی phone در سطح دیتابیس (race condition)
            if ($e->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->withErrors(['phone' => 'مشتری دیگری با این شماره در آژانس شما وجود دارد.']);
            }

            throw $e;
        }
    }

    /**
     * ادغام ورودی فرم با مشتری موجود (تصمیم ۳۵).
     *
     * نوع مشتری با هم جمع می‌شود، یادداشت‌ها به هم می‌پیوندند و بقیهٔ فیلدها
     * دست نمی‌خورند. رکورد تازه‌ای ساخته نمی‌شود، چون شماره یکتاست.
     *
     * @param  array<string, mixed>  $validated
     */
    private function mergeInto(array $validated, User $user): RedirectResponse
    {
        /** @var Customer $target */
        $target = Customer::withTrashed()->findOrFail((int) $validated['merge_target_id']);

        if ($target->trashed()) {
            return back()
                ->withInput()
                ->withErrors(['phone' => 'این شماره برای مشتری آرشیوشده ثبت شده است و قابل ادغام نیست.']);
        }

        // هدف ادغام باید همان شماره‌ای باشد که کاربر وارد کرده؛ وگرنه نوع و
        // یادداشت فرم روی مشتری دیگری نوشته می‌شود.
        if ((string) $target->phone !== (string) $validated['phone']) {
            return back()
                ->withInput()
                ->withErrors(['phone' => 'شمارهٔ واردشده با مشتری انتخاب‌شده برای ادغام همخوانی ندارد.']);
        }

        $this->authorize('update', $target);

        DB::transaction(function () use ($target, $validated): void {
            $target->type = $this->mergedType($target->type, (string) $validated['type']);

            $incoming = trim((string) ($validated['notes'] ?? ''));

            if ($incoming !== '') {
                $target->notes = trim(($target->notes ? $target->notes."\n\n" : '').$incoming);
            }

            $target->save();

            // اجتماع امکانات/برچسب‌ها: موارد موجود مشتری هدف حذف نمی‌شوند.
            $target->amenities()->syncWithoutDetaching($validated['amenities'] ?? []);
            $target->tags()->syncWithoutDetaching($validated['tags'] ?? []);
        });

        return redirect()
            ->route('customers.show', $target)
            ->with('status', 'اطلاعات با مشتری موجود ادغام شد.');
    }

    /**
     * دو نوع مشتری را در یک نوع جمع می‌کند: مالک + متقاضی = هر دو.
     */
    private function mergedType(string $current, string $incoming): string
    {
        return $current === $incoming ? $current : Customer::TYPE_BOTH;
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorize('view', $customer);

        $customer->load(['assignedUser', 'amenities', 'tags']);

        // تب تقاضاها فقط تقاضاهای همین مشتری را نشان می‌دهد که کاربر مجاز به دیدنشان است.
        $demands = Demand::query()
            ->visibleTo($request->user())
            ->where('customer_id', $customer->id)
            // همان کارت تقاضای فهرست اینجا هم رندر می‌شود؛ شمارش اتصال باید بیاید.
            ->withCount('matches')
            ->withTags()
            ->withAmenities()
            ->latest()
            ->get();

        // تب پیگیری‌ها فقط پیگیری‌های همین مشتری را نشان می‌دهد که کاربر مجاز به دیدنشان است.
        $followUps = FollowUp::query()
            ->visibleTo($request->user())
            ->with(['assignedUser:id,name'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('due_at')
            ->limit(30)
            ->get();

        return view('customers.show', [
            'customer' => $customer,
            'types' => Customer::types(),
            'demands' => $demands,
            'followUps' => $followUps,
        ]);
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->authorize('update', $customer);

        $user = $request->user();

        return view('customers.edit', [
            'customer' => $customer->load(['amenities', 'tags']),
            'types' => Customer::types(),
            'agents' => $this->assignableUsers($user),
            'showAgentSelect' => $user->isManager(),
            'amenityGroups' => AmenityTagOptions::amenityGroups(),
            'tags' => AmenityTagOptions::activeTags(),
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $data = $this->payload($validated, $user);

        try {
            DB::transaction(function () use ($customer, $data, $validated, $user): void {
                $customer->fill($data);

                // مدیر می‌تواند مشاور مسئول را تغییر دهد؛ مشاور هرگز.
                if ($user->isManager()) {
                    $customer->assigned_user_id = $validated['assigned_user_id'] ?? null;
                }

                $customer->save();

                $customer->amenities()->sync($validated['amenities'] ?? []);
                $customer->tags()->sync($validated['tags'] ?? []);
            });

            return redirect()
                ->route('customers.show', $customer)
                ->with('status', 'تغییرات مشتری ذخیره شد.');
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->withErrors(['phone' => 'مشتری دیگری با این شماره در آژانس شما وجود دارد.']);
            }

            throw $e;
        }
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('status', 'مشتری به آرشیو منتقل شد.');
    }

    /**
     * بازگردانی مشتری آرشیوشده (تصمیم ۶).
     *
     * روت با `withTrashed` تعریف شده تا رکورد آرشیوشده پیدا شود؛ اسکوپ آژانس و
     * `visibleTo` روی binding می‌مانند، پس رکورد آژانس دیگر یا مشاور غیرمالک ۴۰۴ می‌گیرد.
     */
    public function restore(Customer $customer): RedirectResponse
    {
        $this->authorize('restore', $customer);

        // رکورد بازندهٔ ادغام نباید بازگردانده شود؛ وگرنه مشتری خالی و
        // بی‌رابطه‌ای ساخته می‌شود که تشخیصش از دادهٔ واقعی ممکن نیست.
        if ($customer->isMerged()) {
            return redirect()
                ->route('customers.index', ['archived' => 1])
                ->with('status', 'این مشتری در مشتری دیگری ادغام شده و قابل بازگردانی نیست.');
        }

        if (! $customer->trashed()) {
            return redirect()
                ->route('customers.index')
                ->with('status', 'این مشتری از قبل فعال است.');
        }

        $customer->restore();

        return redirect()
            ->route('customers.index')
            ->with('status', 'مشتری «'.$customer->name.'» بازگردانی شد.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function payload(array $validated, User $user): array
    {
        // این فیلدها فقط کنترل جریان/رابط اند و روی مدل نوشته نمی‌شوند؛
        // امکانات و برچسب‌ها از مسیر رابطه‌های چندبه‌چند sync می‌شوند.
        unset($validated['assigned_user_id'], $validated['merge_target_id'], $validated['amenities'], $validated['tags']);

        return $validated;
    }

    /**
     * مشاور همیشه مشتری را به خودش تخصیص می‌دهد؛ مدیر می‌تواند مشاور دلخواه بدهد.
     *
     * @param  array<string, mixed>  $validated
     */
    private function assignedUserIdForCreate(array $validated, User $user): ?int
    {
        if (! $user->isManager()) {
            return (int) $user->id;
        }

        return isset($validated['assigned_user_id']) ? (int) $validated['assigned_user_id'] : null;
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
