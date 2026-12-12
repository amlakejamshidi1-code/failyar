@php
    $selectedAmenityIds = collect(old('amenities', $property->amenities->pluck('id')->all()))
        ->map(fn ($id): int => (int) $id)
        ->all();
@endphp

<fieldset class="form-section">
    <legend class="form-section__title">امکانات</legend>

    @if ($amenityGroups->isEmpty())
        <p class="empty-state">
            هنوز امکانی تعریف نشده است.
            @if (auth()->user()->isManager())
                <a class="link-muted" href="{{ route('settings.amenities.index') }}">در تنظیمات امکانات، موارد دلخواه را بسازید.</a>
            @endif
        </p>
    @else
        <div class="check-groups">
            @foreach ($amenityGroups as $groupKey => $groupAmenities)
                <div class="check-group">
                    <p class="check-group__title">{{ \App\Support\AmenityGroups::label($groupKey) }}</p>
                    <div class="check-group__grid">
                        @foreach ($groupAmenities as $amenity)
                            <label class="check-chip">
                                <input
                                    type="checkbox"
                                    name="amenities[]"
                                    value="{{ $amenity->id }}"
                                    @checked(in_array((int) $amenity->id, $selectedAmenityIds, true))
                                >
                                <span>{{ $amenity->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @error('amenities')
        <p class="form-error">{{ $message }}</p>
    @enderror
    @error('amenities.*')
        <p class="form-error">{{ $message }}</p>
    @enderror
</fieldset>
