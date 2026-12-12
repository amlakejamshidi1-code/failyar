<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PropertyArchiveController extends Controller
{
    public function archive(Request $request, Property $property): RedirectResponse
    {
        $this->authorize('archive', $property);

        if (! $property->isArchived()) {
            $property->status = Property::STATUS_ARCHIVED;
            $property->save();
        }

        return redirect()
            ->route('properties.show', $property)
            ->with('status', 'ملک آرشیو شد. در صورت نیاز می‌توانید آن را بازگردانی کنید.');
    }

    public function restore(Request $request, Property $property): RedirectResponse
    {
        $this->authorize('restore', $property);

        if ($property->isArchived()) {
            $property->status = Property::STATUS_ACTIVE;
            $property->save();
        }

        return redirect()
            ->route('properties.show', $property)
            ->with('status', 'ملک به فهرست فعال بازگردانده شد.');
    }
}
