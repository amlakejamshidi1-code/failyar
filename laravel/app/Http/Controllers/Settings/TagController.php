<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\TagRequest;
use App\Models\Tag;
use App\Support\SortOrder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Tag::class);

        return view('settings.tags.index', [
            'tags' => Tag::query()->withCount('properties')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Tag::class);

        return view('settings.tags.create');
    }

    public function store(TagRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $tag = new Tag([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'sort_order' => $this->nextSortOrder(),
            'is_active' => true,
        ]);
        $tag->save();

        return redirect()
            ->route('settings.tags.index')
            ->with('status', 'برچسب «'.$tag->name.'» افزوده شد.');
    }

    public function edit(Tag $tag): View
    {
        $this->authorize('update', $tag);

        return view('settings.tags.edit', [
            'tag' => $tag,
        ]);
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        $data = $request->validated();

        $tag->name = $data['name'];
        $tag->save();

        return redirect()
            ->route('settings.tags.index')
            ->with('status', 'تغییرات برچسب ذخیره شد.');
    }

    public function toggle(Tag $tag): RedirectResponse
    {
        $this->authorize('toggle', $tag);

        $tag->is_active = ! $tag->is_active;
        $tag->save();

        return redirect()
            ->route('settings.tags.index')
            ->with('status', $tag->is_active
                ? 'برچسب فعال شد.'
                : 'برچسب غیرفعال شد؛ در فرم و فیلترهای جدید نمایش داده نمی‌شود.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('reorder', Tag::class);

        $data = $request->validate([
            'id' => ['required', 'integer'],
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        /** @var Collection<int, Tag> $items */
        $items = Tag::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $items->search(fn (Tag $tag): bool => (int) $tag->id === (int) $data['id']);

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
                Tag::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        });

        return back()->with('status', 'ترتیب برچسب‌ها ذخیره شد.');
    }

    /**
     * بازنویسی کامل ترتیب از فهرست کشیدنی.
     *
     * payload باید دقیقاً همان مجموعهٔ شناسه‌های آژانس باشد؛ مجموعهٔ ناقص،
     * تکراری یا دارای شناسهٔ آژانس دیگر رد می‌شود تا ترتیب نیمه‌کاره ذخیره نشود.
     */
    public function sort(Request $request): RedirectResponse
    {
        $this->authorize('reorder', Tag::class);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        /** @var list<int> $ids */
        $ids = array_map(static fn (mixed $id): int => (int) $id, $data['ids']);

        $existing = Tag::query()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        if (! SortOrder::matchesSet($ids, $existing)) {
            abort(404);
        }

        SortOrder::persist(Tag::class, $ids);

        return back()->with('status', 'ترتیب برچسب‌ها ذخیره شد.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->authorize('delete', $tag);

        $linked = $tag->properties()->count();

        DB::transaction(function () use ($tag): void {
            $tag->properties()->detach();
            $tag->delete();
        });

        return redirect()
            ->route('settings.tags.index')
            ->with('status', $linked > 0
                ? 'برچسب حذف شد و از '.$linked.' ملک جدا شد.'
                : 'برچسب حذف شد.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = 'tag';
        }

        $slug = $base;
        $suffix = 2;

        while (Tag::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function nextSortOrder(): int
    {
        return (int) Tag::query()->max('sort_order') + 1;
    }
}
