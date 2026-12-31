<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateAgencyRequest;
use App\Models\Agency;
use App\Models\AgencyRateChange;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgencyController extends Controller
{
    public function edit(Request $request): View
    {
        $agency = $this->agency($request);

        $this->authorize('update', $agency);

        return view('settings.agency.edit', [
            'agency' => $agency,
        ]);
    }

    public function update(UpdateAgencyRequest $request): RedirectResponse
    {
        $agency = $this->agency($request);

        $this->authorize('update', $agency);

        $data = $request->validated();

        $oldRate = (float) ($agency->deposit_rent_rate ?? Agency::DEFAULT_DEPOSIT_RENT_RATE);
        $newRate = array_key_exists('deposit_rent_rate', $data) && $data['deposit_rent_rate'] !== null
            ? (float) $data['deposit_rent_rate']
            : $oldRate;

        $agency->name = $data['name'];
        $agency->phone = $data['phone'] ?? null;
        $agency->address = $data['address'] ?? null;
        $agency->deposit_rent_rate = $newRate;
        $agency->save();

        // هر تغییر نرخ (فقط وقتی واقعاً عوض شده) با مقدار قبلی، مقدار
        // جدید، کاربر تغییردهنده و تاریخ ثبت می‌شود (تصمیم ۶۴).
        if (abs($newRate - $oldRate) > 0.0001) {
            $change = new AgencyRateChange([
                'old_rate' => $oldRate,
                'new_rate' => $newRate,
                'changed_by_user_id' => $request->user()->id,
            ]);
            $change->agency_id = $agency->id;
            $change->save();
        }

        return redirect()
            ->route('settings.agency.edit')
            ->with('status', 'اطلاعات آژانس ذخیره شد.');
    }

    private function agency(Request $request): Agency
    {
        /** @var User $user */
        $user = $request->user();

        return $user->agency;
    }
}
