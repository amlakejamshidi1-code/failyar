<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateAgencyRequest;
use App\Models\Agency;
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

        $agency->name = $data['name'];
        $agency->phone = $data['phone'] ?? null;
        $agency->address = $data['address'] ?? null;
        $agency->save();

        return redirect()
            ->route('settings.agency.edit')
            ->with('status', 'اطلاعات آژانس ذخیره شد.');
    }

    private function agency(Request $request): Agency
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return $user->agency;
    }
}
