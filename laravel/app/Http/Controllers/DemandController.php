<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseDemandRequest;
use App\Http\Requests\StoreDemandRequest;
use App\Http\Requests\UpdateDemandRequest;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\User;
use App\Support\AmenityTagOptions;
use App\Support\DemandFilters;
use App\Support\DemandOptions;
use App\Support\PropertyOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DemandController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Demand::class);

        $user = $request->user();
        $visible = Demand::query()->visibleTo($user);
        $filters = DemandFilters::fromRequest($request);

        $activeCount = (clone $visible)->active()->count();

        // رابطهٔ مشتری با withTrashed بارگذاری می‌شود: تقاضای فعال می‌تواند مشتریِ
        // آرشیوشده داشته باشد و نامش نباید «نامشخص» شود. اسکوپ آژانس سرجایش می‌ماند.
        $query = (clone $visible)
            ->with([
                'customer' => fn ($customer) => $customer->withTrashed(),
                'assignedUser',
            ])
            // شمارش اتصال‌ها روی کارت؛ withCount یک کوئری اضافه در هر صفحه است، نه در هر کارت.
            ->withCount('matches')
            ->withTags()
            ->withAmenities();

        // فهرست پیش‌فرض فقط تقاضاهای حذف‌نشده را نشان می‌دهد؛ آرشیوشده‌ها فقط با فیلتر صریح.
        if ($filters->showArchived) {
            $query->withTrashed();
        }

        $filters->apply($query);

        $demands = $query->latest()->paginate(20)->withQueryString();

        $archivedCount = Demand::onlyTrashed()
            ->visibleTo($user)
            ->count();

        return view('demands.index', [
            'demands' => $demands,
            'filters' => $filters,
            'archivedCount' => $archivedCount,
            'sections' => PropertyOptions::listingSections(),
            'statuses' => DemandOptions::statuses(),
            'activeCount' => $activeCount,
            'amenityFilterGroups' => AmenityTagOptions::amenityGroups(),
            'tagFilters' => AmenityTagOptions::activeTags(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Demand::class);

        $user = $request->user();
        $preselected = $request->query('customer_id');

        return view('demands.create', [
            'customers' => $this->customerOptions($user),
            'sections' => PropertyOptions::listingSections(),
            'dealTypes' => PropertyOptions::dealTypes(),
            'propertyTypes' => PropertyOptions::propertyTypes(),
            'agents' => $this->assignableUsers($user),
            'showAgentSelect' => $user->isManager(),
            'selectedCustomerId' => is_numeric($preselected) ? (int) $preselected : null,
            'amenityGroups' => AmenityTagOptions::amenityGroups(),
            'tags' => AmenityTagOptions::activeTags(),
        ]);
    }

    public function store(StoreDemandRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        /** @var Customer $customer */
        $customer = Customer::query()->findOrFail((int) $validated['customer_id']);

        $data = $this->payload($validated);

        $demand = new Demand($data);
        $demand->agency_id = $user->agency_id;
        $demand->assigned_user_id = $this->assignedUserIdForCreate($validated, $customer, $user);
        $demand->status = Demand::STATUS_ACTIVE;
        $demand->save();

        $demand->amenities()->sync($validated['amenities'] ?? []);
        $demand->tags()->sync($validated['tags'] ?? []);

        return redirect()
            ->route('demands.index')
            ->with('status', 'تقاضا با موفقیت ثبت شد.');
    }

    public function edit(Request $request, Demand $demand): View
    {
        $this->authorize('update', $demand);

        $user = $request->user();

        return view('demands.edit', [
            'demand' => $demand->load(['amenities', 'tags']),
            'customers' => $this->customerOptions($user),
            'sections' => PropertyOptions::listingSections(),
            'dealTypes' => PropertyOptions::dealTypes(),
            'propertyTypes' => PropertyOptions::propertyTypes(),
            'agents' => $this->assignableUsers($user),
            'showAgentSelect' => $user->isManager(),
            'selectedCustomerId' => (int) $demand->customer_id,
            'amenityGroups' => AmenityTagOptions::amenityGroups(),
            'tags' => AmenityTagOptions::activeTags(),
        ]);
    }

    public function update(UpdateDemandRequest $request, Demand $demand): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $data = $this->payload($validated);

        $demand->fill($data);

        // مدیر می‌تواند مشاور مسئول را تغییر دهد؛ مشاور هرگز.
        if ($user->isManager()) {
            $demand->assigned_user_id = isset($validated['assigned_user_id'])
                ? (int) $validated['assigned_user_id']
                : null;
        }

        $demand->save();

        $demand->amenities()->sync($validated['amenities'] ?? []);
        $demand->tags()->sync($validated['tags'] ?? []);

        return redirect()
            ->route('demands.index')
            ->with('status', 'تغییرات تقاضا ذخیره شد.');
    }

    public function close(CloseDemandRequest $request, Demand $demand): RedirectResponse
    {
        $this->authorize('close', $demand);

        $validated = $request->validated();

        $demand->status = Demand::STATUS_CLOSED;
        $demand->close_reason = $validated['close_reason'];
        $demand->close_note = $validated['close_note'] ?? null;
        $demand->save();

        return back()->with('status', 'تقاضا بسته شد.');
    }

    public function reopen(Demand $demand): RedirectResponse
    {
        $this->authorize('reopen', $demand);

        $demand->status = Demand::STATUS_ACTIVE;
        $demand->close_reason = null;
        $demand->close_note = null;
        $demand->save();

        return back()->with('status', 'تقاضا باز شد.');
    }

    /**
     * تغییر دلیل بستن یک تقاضای از قبل بسته‌شده (تصمیم ۵۹).
     *
     * وضعیت تقاضا بسته می‌ماند و فقط دلیل/توضیح به‌روزرسانی می‌شود.
     * برای تقاضای فعال ۴۰۰ برمی‌گرداند چون دلیل بستن فقط روی تقاضای بسته معنا دارد.
     */
    public function closeReason(CloseDemandRequest $request, Demand $demand): RedirectResponse
    {
        $this->authorize('close', $demand);

        if (! $demand->isClosed()) {
            return back()->withErrors(['close_reason' => 'فقط می‌توانید دلیل یک تقاضای بسته‌شده را تغییر دهید.'])->withInput();
        }

        $validated = $request->validated();

        $demand->close_reason = $validated['close_reason'];
        $demand->close_note = $validated['close_note'] ?? null;
        $demand->save();

        return back()->with('status', 'دلیل بستن تقاضا به‌روزرسانی شد.');
    }

    public function destroy(Demand $demand): RedirectResponse
    {
        $this->authorize('delete', $demand);

        $demand->delete();

        return redirect()
            ->route('demands.index')
            ->with('status', 'تقاضا به آرشیو منتقل شد.');
    }

    /**
     * بازگردانی تقاضای حذف‌شده (تصمیم ۶).
     *
     * روت با `withTrashed` تعریف شده تا رکورد آرشیوشده پیدا شود؛ اسکوپ آژانس و
     * `visibleTo` روی binding می‌مانند، پس رکورد آژانس دیگر یا مشاور غیرمالک ۴۰۴ می‌گیرد.
     */
    public function restore(Demand $demand): RedirectResponse
    {
        $this->authorize('restore', $demand);

        if (! $demand->trashed()) {
            return redirect()
                ->route('demands.index')
                ->with('status', 'این تقاضا از قبل فعال است.');
        }

        $demand->restore();

        return redirect()
            ->route('demands.index')
            ->with('status', 'تقاضا بازگردانی شد.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function payload(array $validated): array
    {
        // این فیلد فقط کنترل جریان درخواست است و روی مدل نوشته نمی‌شود؛
        // وضعیت هم فقط از مسیرهای بستن/باز کردن تغییر می‌کند و امکانات/برچسب‌ها
        // از مسیر رابطه‌های چندبه‌چند sync می‌شوند.
        unset(
            $validated['assigned_user_id'],
            $validated['amenities'],
            $validated['tags'],
            $validated['close_reason'],
            $validated['close_note'],
            $validated['status']
        );

        return $validated;
    }

    /**
     * مشاور همیشه تقاضا را به خودش تخصیص می‌دهد؛ مدیر می‌تواند مشاور دلخواه بدهد
     * و در غیر این صورت مشاور مشتری کپی می‌شود.
     *
     * @param  array<string, mixed>  $validated
     */
    private function assignedUserIdForCreate(array $validated, Customer $customer, User $user): ?int
    {
        if (! $user->isManager()) {
            return (int) $user->id;
        }

        if (isset($validated['assigned_user_id'])) {
            return (int) $validated['assigned_user_id'];
        }

        return $customer->assigned_user_id === null ? null : (int) $customer->assigned_user_id;
    }

    /**
     * @return Collection<int, Customer>
     */
    private function customerOptions(User $user): Collection
    {
        return Customer::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'type', 'assigned_user_id']);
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
