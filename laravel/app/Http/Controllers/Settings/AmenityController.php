<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\AmenityRequest;
use App\Models\Amenity;
use App\Support\AmenityGroups;
use App\Support\SortOrder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AmenityController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Amenity::class);

        return view('settings.amenities.index', [
            'amenities' => Amenity::query()->withCount('properties')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Amenity::class);

        return view('settings.amenities.create', [
            'groups' => AmenityGroups::all(),
        ]);
    }

    public function store(AmenityRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $amenity = new Amenity([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'group' => $data['group'],
            'sort_order' => $this->nextSortOrder(),
            'is_active' => true,
        ]);
        $amenity->save();

        return redirect()
            ->route('settings.amenities.index')
            ->with('status', 'امکان «'.$amenity->name.'» افزوده شد.');
    }

    public function edit(Amenity $amenity): View
    {
        $this->authorize('update', $amenity);

        return view('settings.amenities.edit', [
            'amenity' => $amenity,
            'groups' => AmenityGroups::all(),
        ]);
    }

    public function update(AmenityRequest $request, Amenity $amenity): RedirectResponse
    {
        $data = $request->validated();

        $amenity->fill([
            'name' => $data['name'],
            'group' => $data['group'],
        ]);
        $amenity->save();

        return redirect()
            ->route('settings.amenities.index')
            ->with('status', 'تغییرات امکان ذخیره شد.');
    }

    public function toggle(Amenity $amenity): RedirectResponse
    {
        $this->authorize('toggle', $amenity);

        $amenity->is_active = ! $amenity->is_active;
        $amenity->save();

        return redirect()
            ->route('settings.amenities.index')
            ->with('status', $amenity->is_active
                ? 'امکان فعال شد.'
                : 'امکان غیرفعال شد؛ در فرم و فیلترهای جدید نمایش داده نمی‌شود.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('reorder', Amenity::class);

        $data = $request->validate([
            'id' => ['required', 'integer'],
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        /** @var Collection<int, Amenity> $items */
        $items = Amenity::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $items->search(fn (Amenity $amenity): bool => (int) $amenity->id === (int) $data['id']);

        if ($index === false) {
            abort(404);
        }

        $target = $data['direction'] === 'up' ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= $items->count()) {
            return back();
        }

        $ids = $items->pluck('id')->all();
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $position => $id) {
                Amenity::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        });

        return back()->with('status', 'ترتیب امکانات ذخیره شد.');
    }

    /**
     * بازنویسی کامل ترتیب از فهرست کشیدنی.
     *
     * payload باید دقیقاً همان مجموعهٔ شناسه‌های آژانس باشد؛ مجموعهٔ ناقص،
     * تکراری یا دارای شناسهٔ آژانس دیگر رد می‌شود تا ترتیب نیمه‌کاره ذخیره نشود.
     */
    public function sort(Request $request): RedirectResponse
    {
        $this->authorize('reorder', Amenity::class);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        /** @var list<int> $ids */
        $ids = array_map(static fn (mixed $id): int => (int) $id, $data['ids']);

        $existing = Amenity::query()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        if (! SortOrder::matchesSet($ids, $existing)) {
            abort(404);
        }

        SortOrder::persist(Amenity::class, $ids);

        return back()->with('status', 'ترتیب امکانات ذخیره شد.');
    }

    public function destroy(Amenity $amenity): RedirectResponse
    {
        $this->authorize('delete', $amenity);

        $linked = $amenity->properties()->count();

        DB::transaction(function () use ($amenity): void {
            $amenity->properties()->detach();
            $amenity->delete();
        });

        return redirect()
            ->route('settings.amenities.index')
            ->with('status', $linked > 0
                ? 'امکان حذف شد و از '.$linked.' ملک جدا شد.'
                : 'امکان حذف شد.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = 'amenity';
        }

        $slug = $base;
        $suffix = 2;

        while (Amenity::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function nextSortOrder(): int
    {
        return (int) Amenity::query()->max('sort_order') + 1;
    }
}
