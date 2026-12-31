<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Models\Agency;
use App\Models\Amenity;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\Tag;
use App\Models\User;
use App\Services\PropertyImageProcessor;
use App\Support\AmenityTagOptions;
use App\Support\DepositRentConverter;
use App\Support\NotificationGenerator;
use App\Support\PropertyCode;
use App\Support\PropertyFilters;
use App\Support\PropertyImagePaths;
use App\Support\PropertyMatching;
use App\Support\PropertyOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Property::class);

        $user = $request->user();
        $filters = PropertyFilters::fromRequest($request);

        $query = Property::query()
            ->visibleTo($user)
            ->with(['assignedUser', 'coverImage', 'tags'])
            ->withCount('images');

        $filters->apply($query);

        $properties = $query->latest()->paginate(20)->withQueryString();

        $archivedCount = Property::query()
            ->visibleTo($user)
            ->archived()
            ->count();

        return view('properties.index', [
            'properties' => $properties,
            'filters' => $filters,
            'archivedCount' => $archivedCount,
            'sections' => PropertyOptions::listingSections(),
            'amenityFilterGroups' => AmenityTagOptions::amenityGroups(),
            'tagFilters' => AmenityTagOptions::activeTags(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Property::class);

        $property = new Property(['deal_type' => Property::DEAL_SALE, 'listing_section' => 'residential']);
        $property->setRelation('images', collect());
        $property->setRelation('amenities', collect());
        $property->setRelation('tags', collect());

        return view('properties.create', array_merge([
            'property' => $property,
            'sections' => PropertyOptions::listingSections(),
            'types' => PropertyOptions::propertyTypes(),
            'dealTypes' => PropertyOptions::dealTypes(),
            'agents' => $this->assignableUsers($request->user()),
        ], $this->formOptions()));
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->payload($request->validated(), $user);

        $property = DB::transaction(function () use ($request, $user, $data): Property {
            $property = new Property($data);
            $property->code = PropertyCode::next($user->agency);
            $property->status = Property::STATUS_ACTIVE;
            $property->assigned_user_id = $data['assigned_user_id'] ?? $user->id;
            $this->applyEquivalentRentSnapshot($property, $user);
            $property->save();

            $property->amenities()->sync($data['amenities'] ?? []);
            $property->tags()->sync($data['tags'] ?? []);

            $this->syncImages($property, $request);

            return $property;
        });

        // اعلان درون‌برنامه‌ای برای تقاضاهای سازگار؛ پس از commit تا
        // خطای اعلان، ثبت ملک را برنگرداند.
        NotificationGenerator::propertyMatched($property);

        return redirect()
            ->route('properties.show', $property)
            ->with('status', 'ملک با کد '.$property->code.' ثبت شد.');
    }

    public function show(Request $request, Property $property): View
    {
        $this->authorize('view', $property);

        $property->load(['assignedUser', 'images', 'amenities', 'tags']);

        return view('properties.show', [
            'property' => $property,
            'matchingSummary' => PropertyMatching::summary($property, $request->user()),
        ]);
    }

    public function edit(Request $request, Property $property): View
    {
        $this->authorize('update', $property);

        $property->load(['images', 'amenities', 'tags']);

        return view('properties.edit', array_merge([
            'property' => $property,
            'sections' => PropertyOptions::listingSections(),
            'types' => PropertyOptions::propertyTypes(),
            'dealTypes' => PropertyOptions::dealTypes(),
            'agents' => $this->assignableUsers($request->user()),
        ], $this->formOptions()));
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $user = $request->user();
        $data = $this->payload($request->validated(), $user);

        DB::transaction(function () use ($request, $property, $data, $user): void {
            $property->fill($data);
            $property->assigned_user_id = $data['assigned_user_id']
                ?? $property->assigned_user_id
                ?? $user->id;
            $this->applyEquivalentRentSnapshot($property, $user);
            $property->save();

            $property->amenities()->sync($data['amenities'] ?? []);
            $property->tags()->sync($data['tags'] ?? []);

            $this->syncImages($property, $request);
        });

        return redirect()
            ->route('properties.show', $property)
            ->with('status', 'تغییرات ملک ذخیره شد.');
    }

    /**
     * حذف، جابه‌جایی و الحاق تصاویر بر اساس ترتیب ارسالی فرم.
     *
     * ترتیب فرم از ورودی‌های `image_order[]` می‌آید، هر تصویر موجود با
     * `existing-{id}` و تصویر موقت با `pending-{token}` مشخص می‌شود.
     */
    private function syncImages(Property $property, Request $request): void
    {
        $validated = $request->validated();
        $session = $request->session();
        $pending = $session->get('property_image_pending', []);
        $order = is_array($validated['image_order'] ?? null) ? $validated['image_order'] : [];
        $removedIds = array_map('intval', is_array($validated['removed_images'] ?? null) ? $validated['removed_images'] : []);

        $existing = $property->images()->get()->keyBy('id');
        $disk = Storage::disk(PropertyImagePaths::DISK);

        if ($existing->isEmpty() && $order === []) {
            return;
        }

        // بررسی می‌کنیم همهٔ تصاویر موقت ارجاع‌شده موجود باشند، پیش از هر تغییری.
        $pendingItems = [];

        foreach ($order as $entry) {
            if (! is_string($entry) || ! str_starts_with($entry, 'pending-')) {
                continue;
            }

            $token = substr($entry, strlen('pending-'));
            $item = $pending[$token] ?? null;

            if (! is_array($item) || ! $disk->exists($item['directory'].'/main.webp')) {
                throw ValidationException::withMessages([
                    'image_order' => 'یکی از تصاویر بارگذاری‌شده منقضی شده است؛ آن را حذف و دوباره بارگذاری کنید.',
                ]);
            }

            $pendingItems[$token] = $item;
        }

        $remainingExisting = $existing->reject(fn (PropertyImage $image): bool => in_array((int) $image->id, $removedIds, true));

        if ($remainingExisting->count() + count($pendingItems) > PropertyImageProcessor::MAX_PER_PROPERTY) {
            throw ValidationException::withMessages([
                'image_order' => 'حداکثر ۱۰ تصویر برای هر ملک مجاز است.',
            ]);
        }

        $items = [];

        foreach ($order as $entry) {
            if (! is_string($entry)) {
                continue;
            }

            if (str_starts_with($entry, 'existing-')) {
                $id = (int) substr($entry, strlen('existing-'));
                $image = $remainingExisting->get($id);

                if ($image instanceof PropertyImage && ! isset($items['existing-'.$id])) {
                    $items['existing-'.$id] = ['image' => $image];
                }

                continue;
            }

            if (str_starts_with($entry, 'pending-')) {
                $token = substr($entry, strlen('pending-'));

                if (isset($pendingItems[$token]) && ! isset($items['pending-'.$token])) {
                    $items['pending-'.$token] = ['token' => $token, 'pending' => $pendingItems[$token]];
                }
            }
        }

        // تصاویری که فرم به آن‌ها اشاره نکرده (مثلاً بدون جاوااسکریپت) در پایان می‌مانند.
        foreach ($remainingExisting as $image) {
            if (! isset($items['existing-'.$image->id])) {
                $items['existing-'.$image->id] = ['image' => $image];
            }
        }

        // حذف تصاویری که کاربر برداشته است.
        foreach ($removedIds as $id) {
            $image = $existing->get($id);

            if (! $image instanceof PropertyImage) {
                continue;
            }

            $image->delete();

            $files = array_values(array_filter([$image->path, $image->thumb_path]));
            DB::afterCommit(static fn () => $disk->delete($files));
        }

        $directory = PropertyImagePaths::propertyDirectory((int) $property->agency_id, (int) $property->id);
        $position = 0;

        foreach ($items as $item) {
            if (isset($item['image'])) {
                /** @var PropertyImage $image */
                $image = $item['image'];

                if ((int) $image->sort_order !== $position) {
                    $image->sort_order = $position;
                    $image->save();
                }

                $position++;

                continue;
            }

            $entry = $item['pending'];
            $mainName = PropertyImagePaths::fileName();
            $thumbName = PropertyImagePaths::fileName();

            $disk->copy($entry['directory'].'/main.webp', $directory.'/'.$mainName);
            $disk->copy($entry['directory'].'/thumb.webp', $directory.'/'.$thumbName);

            $pendingDirectory = $entry['directory'];
            DB::afterCommit(static fn () => $disk->deleteDirectory($pendingDirectory));

            $image = new PropertyImage([
                'property_id' => $property->id,
                'path' => $directory.'/'.$mainName,
                'thumb_path' => $directory.'/'.$thumbName,
                'width' => $entry['width'],
                'height' => $entry['height'],
                'size_bytes' => $entry['size'],
                'sort_order' => $position,
            ]);
            $image->agency_id = $property->agency_id;
            $image->save();

            unset($pending[$item['token']]);
            $position++;
        }

        $session->put('property_image_pending', $pending);
    }

    /**
     * Snapshot اجارهٔ معادل و نرخ به‌کاررفته روی ملک (تصمیم ۶۴).
     *
     * تغییر نرخ بعدی نباید محاسبهٔ فایل‌های قدیمی را بی‌صدا عوض کند؛ بنابراین
     * مقدار اجارهٔ معادل و نرخ همان لحظه روی خود ملک ذخیره می‌شود. فقط برای رهن
     * محاسبه می‌شود؛ ملک فروش مقادیر خالی می‌گیرد.
     */
    private function applyEquivalentRentSnapshot(Property $property, User $user): void
    {
        if ($property->isForSale()) {
            $property->equivalent_rent = null;
            $property->equivalent_rent_rate = null;

            return;
        }

        $rate = (float) ($user->agency?->deposit_rent_rate ?? Agency::DEFAULT_DEPOSIT_RENT_RATE);

        $property->equivalent_rent_rate = $rate;
        $property->equivalent_rent = DepositRentConverter::fromProperty(
            $property->deposit_amount !== null ? (int) $property->deposit_amount : null,
            $property->monthly_rent !== null ? (int) $property->monthly_rent : null,
            $rate,
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function payload(array $validated, User $user): array
    {
        $data = $validated;

        if ($data['deal_type'] === Property::DEAL_SALE) {
            $data['deposit_amount'] = null;
            $data['monthly_rent'] = null;
        } else {
            $data['sale_price'] = null;
        }

        // مشاور نمی‌تواند مالکیت فایل را به کاربر دیگری منتقل کند.
        $data['assigned_user_id'] = $user->isManager()
            ? ($data['assigned_user_id'] ?? null)
            : $user->id;

        return $data;
    }

    /**
     * @return array{amenityGroups: Collection<string, Collection<int, Amenity>>, tags: Collection<int, Tag>}
     */
    private function formOptions(): array
    {
        return [
            'amenityGroups' => AmenityTagOptions::amenityGroups(),
            'tags' => AmenityTagOptions::activeTags(),
        ];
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
