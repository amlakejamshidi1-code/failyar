@php
    $isEdit = isset($customer) && $customer->exists;
    $selectedType = old('type', $customer->type ?? '');
@endphp

<form
    class="property-form"
    method="POST"
    action="{{ $isEdit ? route('customers.update', $customer) : route('customers.store') }}"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert-circle" :size="20" />
            <span>لطفاً خطاهای مشخص‌شده را برطرف کنید.</span>
        </div>
    @endif

    <fieldset class="form-section">
        <legend class="form-section__title">اطلاعات مشتری</legend>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="name">نام مشتری <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input @error('name') is-invalid @enderror"
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $customer->name ?? '') }}"
                    maxlength="255"
                    required
                    autofocus
                    autocomplete="name"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                >
                @error('name')
                    <p class="form-error" id="name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">شماره تماس <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input ltr @error('phone') is-invalid @enderror"
                    id="phone"
                    name="phone"
                    type="tel"
                    value="{{ old('phone', $customer->phone ?? '') }}"
                    maxlength="20"
                    required
                    dir="ltr"
                    inputmode="tel"
                    autocomplete="tel"
                    placeholder="۰۹۱۲۳۴۵۶۷۸۹"
                    @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                >
                <p class="form-hint">ارقام فارسی یا انگلیسی پذیرفته می‌شود؛ شماره به‌صورت یکسان (۱۱ رقم) ذخیره می‌شود.</p>
                @error('phone')
                    <p class="form-error" id="phone-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <span class="form-label" id="type-label">نوع مشتری <span class="form-label__required" aria-hidden="true">*</span></span>
            <div class="segmented" role="radiogroup" aria-labelledby="type-label">
                @foreach ($types as $key => $label)
                    <label class="segmented__option">
                        <input
                            type="radio"
                            name="type"
                            value="{{ $key }}"
                            @checked($selectedType === $key)
                        >
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('type')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        @if ($showAgentSelect)
            <div class="form-group">
                <label class="form-label" for="assigned_user_id">مشاور مسئول</label>
                <select class="form-input form-select @error('assigned_user_id') is-invalid @enderror" id="assigned_user_id" name="assigned_user_id">
                    <option value="">بدون مشاور</option>
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}" @selected((int) old('assigned_user_id', $customer->assigned_user_id ?? 0) === (int) $agent->id)>
                            {{ $agent->name }}
                        </option>
                    @endforeach
                </select>
                <p class="form-hint">فقط مدیر آژانس می‌تواند مشاور مسئول را تعیین کند.</p>
                @error('assigned_user_id')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div class="form-group">
            <label class="form-label" for="notes">یادداشت</label>
            <textarea
                class="form-textarea @error('notes') is-invalid @enderror"
                id="notes"
                name="notes"
                rows="4"
                maxlength="5000"
                placeholder="یادداشت‌های مربوط به این مشتری…"
                @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
            >{{ old('notes', $customer->notes ?? '') }}</textarea>
            @error('notes')
                <p class="form-error" id="notes-error">{{ $message }}</p>
            @enderror
        </div>
    </fieldset>

    <x-amenities-form
        :groups="$amenityGroups"
        :selected="old('amenities', isset($customer) ? $customer->amenities->pluck('id')->all() : [])"
    />

    <x-tags-form
        :tags="$tags"
        :selected="old('tags', isset($customer) ? $customer->tags->pluck('id')->all() : [])"
    />

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ $isEdit ? route('customers.show', $customer) : route('customers.index') }}">
            <x-icon name="close" :size="16" />
            انصراف
        </a>
        <button class="btn btn--primary" type="submit">
            <x-icon name="check" :size="16" />
            {{ $isEdit ? 'ذخیره تغییرات' : 'ثبت مشتری' }}
        </button>
    </div>

    @if (! $isEdit)
        <dialog class="confirm-dialog duplicate-dialog" data-duplicate-dialog data-check-url="{{ route('customers.check-phone') }}" aria-labelledby="duplicate-title">
            <div class="duplicate-dialog__head">
                <h2 class="confirm-dialog__title" id="duplicate-title">شماره تماس تکراری</h2>
                <button class="duplicate-dialog__close" type="button" data-duplicate-cancel aria-label="بستن">×</button>
            </div>

            <p class="duplicate-dialog__alert">
                <x-icon name="alert-circle" :size="18" />
                <span>این شماره در آژانس شما قبلاً ثبت شده است.</span>
            </p>

            <div class="duplicate-dialog__card" data-duplicate-card>
                <span class="avatar" aria-hidden="true" data-duplicate-initial>?</span>
                <span class="duplicate-dialog__meta">
                    <strong data-duplicate-name>—</strong>
                    <span data-duplicate-sub>—</span>
                </span>
            </div>

            <p class="duplicate-dialog__note" data-duplicate-note hidden></p>

            <input type="hidden" name="merge_target_id" value="" data-duplicate-target>

            <div class="confirm-dialog__actions duplicate-dialog__actions">
                <button class="btn btn--primary" type="submit" data-duplicate-accept>ادغام با مشتری موجود</button>
                <a class="btn btn--secondary" href="#" data-duplicate-view>مشاهده مشتری موجود</a>
                <button class="btn btn--secondary" type="button" data-duplicate-dismiss>بستن</button>
            </div>
        </dialog>
    @endif
</form>
