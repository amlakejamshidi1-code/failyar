<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteFollowUpRequest;
use App\Http\Requests\StoreFollowUpRequest;
use App\Http\Requests\UpdateFollowUpRequest;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\FollowUp;
use App\Models\Property;
use App\Models\User;
use App\Support\FollowUpOptions;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    public function create(Request $request): View
    {
        $this->authorize('create', FollowUp::class);

        $user = $request->user();

        return view('follow-ups.create', [
            'followUp' => null,
            'types' => FollowUpOptions::types(),
            'customers' => $this->customerOptions($user),
            'demands' => $this->demandOptions($user),
            'properties' => $this->propertyOptions($user),
            'selectedCustomerId' => $this->selectedId($request, 'customer_id'),
            'selectedDemandId' => $this->selectedId($request, 'demand_id'),
            'selectedPropertyId' => $this->selectedId($request, 'property_id'),
        ]);
    }

    public function store(StoreFollowUpRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $followUp = new FollowUp([
            'customer_id' => $validated['customer_id'] ?? null,
            'demand_id' => $validated['demand_id'] ?? null,
            'property_id' => $validated['property_id'] ?? null,
            'type' => $validated['type'],
            'due_at' => $request->dueAt(),
            'result' => $validated['result'] ?? null,
        ]);

        $followUp->agency_id = $user->agency_id;
        $followUp->assigned_user_id = $this->assignedUserId($followUp, $user);
        $followUp->save();

        return redirect()
            ->route('calendar.index', ['month' => $this->monthParam($followUp)])
            ->with('status', 'پیگیری ثبت شد.');
    }

    public function edit(Request $request, FollowUp $followUp): View
    {
        $this->authorize('update', $followUp);

        $user = $request->user();

        return view('follow-ups.edit', [
            'followUp' => $followUp,
            'types' => FollowUpOptions::types(),
            'customers' => $this->customerOptions($user),
            'demands' => $this->demandOptions($user),
            'properties' => $this->propertyOptions($user),
            'selectedCustomerId' => (int) $followUp->customer_id,
            'selectedDemandId' => (int) $followUp->demand_id,
            'selectedPropertyId' => (int) $followUp->property_id,
        ]);
    }

    public function update(UpdateFollowUpRequest $request, FollowUp $followUp): RedirectResponse
    {
        $validated = $request->validated();

        $previousCustomerId = $followUp->customer_id;

        $followUp->fill([
            'customer_id' => $validated['customer_id'] ?? null,
            'demand_id' => $validated['demand_id'] ?? null,
            'property_id' => $validated['property_id'] ?? null,
            'type' => $validated['type'],
            'due_at' => $request->dueAt(),
            'result' => $validated['result'] ?? null,
        ]);

        // مشاور همیشه مالک پیگیری خودش می‌ماند؛ مدیر با تغییر مشتری، مالک را از مشتری جدید می‌گیرد.
        if ($request->user()->isManager() && (int) $previousCustomerId !== (int) $followUp->customer_id) {
            $followUp->assigned_user_id = $this->assignedUserId($followUp, $request->user());
        }

        $followUp->save();

        return redirect()
            ->route('calendar.index', ['month' => $this->monthParam($followUp)])
            ->with('status', 'تغییرات پیگیری ذخیره شد.');
    }

    public function complete(CompleteFollowUpRequest $request, FollowUp $followUp): RedirectResponse
    {
        $followUp->result = (string) $request->validated('result');
        $followUp->completed_at = now();
        $followUp->save();

        return back()->with('status', 'پیگیری تکمیل شد.');
    }

    public function reopen(FollowUp $followUp): RedirectResponse
    {
        $this->authorize('reopen', $followUp);

        // نتیجهٔ قبلی برای مرجع می‌ماند؛ فقط زمان تکمیل پاک می‌شود.
        $followUp->completed_at = null;
        $followUp->save();

        return back()->with('status', 'پیگیری دوباره باز شد.');
    }

    public function destroy(FollowUp $followUp): RedirectResponse
    {
        $this->authorize('delete', $followUp);

        $followUp->delete();

        return redirect()
            ->route('calendar.index')
            ->with('status', 'پیگیری حذف شد.');
    }

    private function assignedUserId(FollowUp $followUp, User $user): int
    {
        if (! $user->isManager()) {
            return (int) $user->id;
        }

        $customerOwner = $followUp->customer?->assigned_user_id;

        return $customerOwner === null ? (int) $user->id : (int) $customerOwner;
    }

    private function monthParam(FollowUp $followUp): string
    {
        $local = $followUp->due_at->setTimezone('Asia/Tehran');
        [$jy, $jm] = Jalali::fromGregorian(
            (int) $local->format('Y'),
            (int) $local->format('n'),
            (int) $local->format('j'),
        );

        return sprintf('%04d-%02d', $jy, $jm);
    }

    private function selectedId(Request $request, string $key): ?int
    {
        $value = $request->query($key);

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return Collection<int, Customer>
     */
    private function customerOptions(User $user): Collection
    {
        return Customer::query()
            ->visibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'assigned_user_id']);
    }

    /**
     * @return Collection<int, Demand>
     */
    private function demandOptions(User $user): Collection
    {
        return Demand::query()
            ->visibleTo($user)
            ->with('customer:id,name')
            ->latest()
            ->limit(200)
            ->get(['id', 'customer_id', 'listing_section', 'deal_type', 'status']);
    }

    /**
     * @return Collection<int, Property>
     */
    private function propertyOptions(User $user): Collection
    {
        return Property::query()
            ->visibleTo($user)
            ->orderBy('title')
            ->get(['id', 'title', 'code', 'status']);
    }
}
