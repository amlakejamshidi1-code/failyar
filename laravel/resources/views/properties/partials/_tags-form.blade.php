@php
    $selectedTagIds = collect(old('tags', $property->tags->pluck('id')->all()))
        ->map(fn ($id): int => (int) $id)
        ->all();
    $selectedTags = $tags->whereIn('id', $selectedTagIds)->values();
    $tagOptions = $tags->map(fn ($tag): array => ['id' => (int) $tag->id, 'name' => $tag->name])->values();
@endphp

<fieldset class="form-section">
    <legend class="form-section__title">برچسب‌ها</legend>

    @if ($tags->isEmpty())
        <p class="empty-state">
            هنوز برچسبی تعریف نشده است.
            @if (auth()->user()->isManager())
                <a class="link-muted" href="{{ route('settings.tags.index') }}">در تنظیمات برچسب‌ها، موارد دلخواه را بسازید.</a>
            @endif
        </p>
    @else
        <div class="tag-field" data-tag-field data-tag-max="10">
            <div class="tag-field__selected" data-tag-selected>
                @foreach ($selectedTags as $tag)
                    <span class="tag-chip" data-tag-chip="{{ $tag->id }}">
                        {{ $tag->name }}
                        <button class="tag-chip__remove" type="button" data-tag-remove aria-label="حذف برچسب {{ $tag->name }}">×</button>
                        <input type="hidden" name="tags[]" value="{{ $tag->id }}" data-tag-hidden>
                    </span>
                @endforeach
            </div>

            <label class="sr-only" for="tag-input">افزودن برچسب</label>
            <input
                class="form-input tag-field__input"
                id="tag-input"
                type="text"
                list="tag-options"
                placeholder="نام برچسب را بنویسید و Enter بزنید…"
                autocomplete="off"
                data-tag-input
            >

            <datalist id="tag-options">
                @foreach ($tags as $tag)
                    <option value="{{ $tag->name }}"></option>
                @endforeach
            </datalist>

            <p class="form-hint">با Enter یا کاما برچسب را اضافه کنید؛ برای حذف روی × بزنید. حداکثر ۱۰ برچسب.</p>
            <p class="form-error" data-tag-limit hidden>حداکثر ۱۰ برچسب برای هر ملک مجاز است.</p>

            <script type="application/json" data-tag-data>@json($tagOptions)</script>
        </div>
    @endif

    @error('tags')
        <p class="form-error">{{ $message }}</p>
    @enderror
    @error('tags.*')
        <p class="form-error">{{ $message }}</p>
    @enderror
</fieldset>
