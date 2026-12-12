@php
    $formImages = $property->images ?? collect();
    $propertyImageTitle = $property->title ?: 'ملک';
@endphp

<fieldset
    class="form-section"
    data-image-section
    data-property-title="{{ $propertyImageTitle }}"
    data-upload-url="{{ route('properties.images.pending.store') }}"
    data-max-images="10"
>
    <legend class="form-section__title">تصاویر</legend>
    <p class="form-hint">حداکثر ۱۰ تصویر، هر کدام تا ۳ مگابایت؛ تبدیل خودکار به WebP.</p>

    <div class="image-grid" data-image-list>
        @foreach ($formImages as $index => $image)
            <div class="image-tile" data-kind="existing" data-id="{{ $image->id }}">
                <img
                    class="image-tile__img"
                    src="{{ route('properties.images.thumb', [$property, $image]) }}"
                    alt="{{ $propertyImageTitle }} — تصویر {{ $index + 1 }}"
                    loading="lazy"
                    width="{{ $image->width }}"
                    height="{{ $image->height }}"
                >
                <input type="hidden" name="image_order[]" value="existing-{{ $image->id }}">
                <div class="image-tile__actions">
                    <button class="image-tile__action" type="button" data-image-move="prev" aria-label="انتقال این تصویر به قبل">‹</button>
                    <button class="image-tile__action" type="button" data-image-move="next" aria-label="انتقال این تصویر به بعد">›</button>
                    <button class="image-tile__action image-tile__action--remove" type="button" data-image-remove aria-label="حذف این تصویر">×</button>
                </div>
                @if ($index === 0)
                    <span class="image-tile__badge">کاور</span>
                @endif
            </div>
        @endforeach

        <label class="image-add" data-image-add>
            <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" multiple data-image-input>
            <span class="image-add__label">
                <x-icon name="plus" :size="18" />
                افزودن تصویر
            </span>
        </label>
    </div>

    <p class="form-hint" data-image-counter aria-live="polite"></p>
    <p class="form-error" data-image-error role="alert" hidden></p>

    @error('image_order')
        <p class="form-error">{{ $message }}</p>
    @enderror
</fieldset>
