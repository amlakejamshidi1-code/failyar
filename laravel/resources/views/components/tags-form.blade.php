@props(['tags', 'selected' => [], 'max' => 10])

@php
    $selectedTagIds = collect($selected)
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
        <div class="tag-field" data-tag-field data-tag-max="{{ $max }}">
            <div class="tag-field__selected" data-tag-selected>
                @foreach ($selectedTags as $tag)
                    <span class="tag-chip" data-tag-chip="{{ $tag->id }}">
                        {{ $tag->name }}
                        <button class="tag-chip__remove" type="button" data-tag-remove aria-label="حذف برچسب {{ $tag->name }}">×</button>
                        <input type="hidden" name="tags[]" value="{{ $tag->id }}" data-tag-hidden>
                    </span>
                @endforeach
            </div>

            <div class="tag-field__combo">
                <label class="sr-only" for="tag-input">افزودن برچسب</label>
                <input
                    class="form-input tag-field__input"
                    id="tag-input"
                    type="text"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-controls="tag-options"
                    placeholder="نام برچسب را بنویسید…"
                    autocomplete="off"
                    data-tag-input
                >

                <ul
                    class="tag-field__options"
                    id="tag-options"
                    role="listbox"
                    aria-label="پیشنهاد برچسب"
                    data-tag-options
                    hidden
                >
                    @foreach ($tags as $tag)
                        @if (! in_array((int) $tag->id, $selectedTagIds, true))
                            <li role="option" id="tag-option-{{ $tag->id }}" data-tag-option="{{ $tag->id }}">{{ $tag->name }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>

            <p class="form-hint">با تایپ، گزینه‌ها فیلتر می‌شوند؛ با Enter یا کاما برچسب را اضافه کنید و برای حذف روی × بزنید. حداکثر {{ \App\Support\Digits::toPersian($max) }} برچسب.</p>
            <p class="form-error" data-tag-limit hidden>حداکثر {{ \App\Support\Digits::toPersian($max) }} برچسب مجاز است.</p>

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
