@php
    $isEdit = $followUp !== null && $followUp->exists;
    $selectedType = old('type', $followUp->type ?? \App\Models\FollowUp::TYPE_CALL);
    $selectedCustomer = (int) old('customer_id', $selectedCustomerId ?? 0);
    $selectedDemand = (int) old('demand_id', $selectedDemandId ?? 0);
    $selectedProperty = (int) old('property_id', $selectedPropertyId ?? 0);

    $defaultDate = '';
    $defaultTime = '';

    if ($isEdit) {
        $local = $followUp->due_at->setTimezone('Asia/Tehran');
        [$jy, $jm, $jd] = \App\Support\Jalali::fromGregorian(
            (int) $local->format('Y'),
            (int) $local->format('n'),
            (int) $local->format('j'),
        );
        $defaultDate = \App\Support\Digits::toPersian(sprintf('%04d/%02d/%02d', $jy, $jm, $jd));
        $defaultTime = \App\Support\Digits::toPersian($local->format('H:i'));
    }
@endphp

<form
    class="property-form"
    method="POST"
    action="{{ $isEdit ? route('follow-ups.update', $followUp) : route('follow-ups.store') }}"
    data-follow-up-form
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
        <legend class="form-section__title">زمان و نوع پیگیری</legend>

        <div class="form-group">
            <span class="form-label" id="type-label">نوع پیگیری <span class="form-label__required" aria-hidden="true">*</span></span>
            <div class="segmented" role="radiogroup" aria-labelledby="type-label">
                @foreach ($types as $key => $label)
                    <label class="segmented__option">
                        <input type="radio" name="type" value="{{ $key }}" @checked($selectedType === $key) required>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('type')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="due_date">تاریخ پیگیری <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input ltr @error('due_date') is-invalid @enderror"
                    id="due_date"
                    name="due_date"
                    type="text"
                    inputmode="numeric"
                    dir="ltr"
                    placeholder="۱۴۰۵/۰۹/۲۱"
                    value="{{ old('due_date', $defaultDate) }}"
                    data-jalali-date
                    autocomplete="off"
                    required
                    @error('due_date') aria-invalid="true" @enderror
                >
                @error('due_date')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="due_time">ساعت <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input ltr @error('due_time') is-invalid @enderror"
                    id="due_time"
                    name="due_time"
                    type="text"
                    inputmode="numeric"
                    dir="ltr"
                    placeholder="۰۹:۳۰"
                    value="{{ old('due_time', $defaultTime) }}"
                    data-time-mask
                    autocomplete="off"
                    required
                    @error('due_time') aria-invalid="true" @enderror
                >
                @error('due_time')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend class="form-section__title">اتصال پیگیری (اختیاری)</legend>

        <div class="form-group">
            <label class="form-label" for="customer_id">مشتری</label>
            <select class="form-input form-select @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id" data-follow-customer>
                <option value="">بدون مشتری</option>
                @foreach ($customers as $option)
                    <option value="{{ $option->id }}" @selected($selectedCustomer === (int) $option->id)>
                        {{ $option->name }} — {{ \App\Support\Digits::toPersian($option->phone) }}
                    </option>
                @endforeach
            </select>
            @error('customer_id')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="demand_id">تقاضا</label>
                <select class="form-input form-select @error('demand_id') is-invalid @enderror" id="demand_id" name="demand_id" data-follow-demand>
                    <option value="">بدون تقاضا</option>
                    @foreach ($demands as $option)
                        <option value="{{ $option->id }}" data-customer-id="{{ $option->customer_id }}" @selected($selectedDemand === (int) $option->id)>
                            {{ $option->customer?->name ?? 'بدون مشتری' }} — {{ \App\Support\PropertyOptions::listingSectionLabel($option->listing_section) }} {{ \App\Support\PropertyOptions::dealTypeLabel($option->deal_type) }}
                        </option>
                    @endforeach
                </select>
                <p class="form-hint">با انتخاب مشتری، فقط تقاضاهای همان مشتری پیشنهاد می‌شود.</p>
                @error('demand_id')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="property_id">فایل</label>
                <select class="form-input form-select @error('property_id') is-invalid @enderror" id="property_id" name="property_id">
                    <option value="">بدون فایل</option>
                    @foreach ($properties as $option)
                        <option value="{{ $option->id }}" @selected($selectedProperty === (int) $option->id)>
                            {{ $option->title }} — کد {{ $option->code }}
                        </option>
                    @endforeach
                </select>
                @error('property_id')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend class="form-section__title">یادداشت</legend>

        <div class="form-group">
            <label class="form-label" for="result">نتیجه یا یادداشت (اختیاری)</label>
            <textarea
                class="form-input form-textarea @error('result') is-invalid @enderror"
                id="result"
                name="result"
                rows="4"
                maxlength="2000"
            >{{ old('result', $followUp->result ?? '') }}</textarea>
            @error('result')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </fieldset>

    <div class="form-actions">
        <button class="btn btn--primary" type="submit">
            <x-icon name="check" :size="18" />
            {{ $isEdit ? 'ذخیرهٔ تغییرات' : 'ثبت پیگیری' }}
        </button>

        <a class="btn btn--ghost" href="{{ route('calendar.index') }}">انصراف</a>
    </div>
</form>
