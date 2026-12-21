@php
    $demand = $demand ?? null;
    $isEdit = $demand !== null && $demand->exists;
    $selectedDeal = old('deal_type', $demand->deal_type ?? \App\Models\Property::DEAL_SALE);
    $selectedSection = old('listing_section', $demand->listing_section ?? 'residential');
    $selectedPropertyType = old('property_type', $demand->property_type ?? '');
    $selectedCustomer = (int) old('customer_id', $selectedCustomerId ?? 0);
    $selectedAgent = (int) old('assigned_user_id', $demand->assigned_user_id ?? 0);
@endphp

<form
    class="property-form"
    method="POST"
    action="{{ $isEdit ? route('demands.update', $demand) : route('demands.store') }}"
    data-demand-form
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
        <legend class="form-section__title">اطلاعات تقاضا</legend>

        <div class="form-group">
            <label class="form-label" for="customer_id">مشتری <span class="form-label__required" aria-hidden="true">*</span></label>
            <select
                class="form-input form-select @error('customer_id') is-invalid @enderror"
                id="customer_id"
                name="customer_id"
                required
                data-customer-select
            >
                <option value="">انتخاب مشتری…</option>
                @foreach ($customers as $option)
                    <option
                        value="{{ $option->id }}"
                        data-type="{{ $option->type }}"
                        data-edit-url="{{ route('customers.edit', $option) }}"
                        @selected($selectedCustomer === (int) $option->id)
                    >{{ $option->name }} — {{ \App\Support\Digits::toPersian($option->phone) }}</option>
                @endforeach
            </select>
            @error('customer_id')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <div class="demand-hint" data-customer-hint hidden>
                <x-icon name="info" :size="16" />
                <span>
                    این مشتری فقط «مالک» ثبت شده است. اگر می‌خواهید در فهرست متقاضیان هم دیده شود،
                    <a href="#" data-customer-hint-link target="_blank" rel="noopener">نوع او را «هر دو» کنید</a>.
                    ثبت تقاضا نوع مشتری را خودکار تغییر نمی‌دهد.
                </span>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="listing_section">بخش فایلینگ <span class="form-label__required" aria-hidden="true">*</span></label>
                <select class="form-input form-select @error('listing_section') is-invalid @enderror" id="listing_section" name="listing_section" required>
                    @foreach ($sections as $key => $label)
                        <option value="{{ $key }}" @selected($selectedSection === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('listing_section')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="property_type">نوع ملک</label>
                <select class="form-input form-select @error('property_type') is-invalid @enderror" id="property_type" name="property_type">
                    <option value="">همه انواع</option>
                    @foreach ($propertyTypes as $key => $label)
                        <option value="{{ $key }}" @selected($selectedPropertyType === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('property_type')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <span class="form-label" id="deal-type-label">نوع معامله <span class="form-label__required" aria-hidden="true">*</span></span>
            <div class="segmented" role="radiogroup" aria-labelledby="deal-type-label" data-demand-deal-toggle>
                @foreach ($dealTypes as $key => $label)
                    <label class="segmented__option">
                        <input type="radio" name="deal_type" value="{{ $key }}" @checked($selectedDeal === $key)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('deal_type')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="min_price">
                    <span data-price-label>{{ $selectedDeal === 'rent' ? 'ودیعه' : 'بودجه' }}</span> از (تومان)
                </label>
                <input
                    class="form-input ltr @error('min_price') is-invalid @enderror"
                    id="min_price"
                    name="min_price"
                    type="text"
                    inputmode="numeric"
                    dir="ltr"
                    value="{{ old('min_price', $demand?->min_price === null ? '' : number_format((float) $demand->min_price)) }}"
                    data-money
                    @error('min_price') aria-invalid="true" @enderror
                >
                @error('min_price')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_price">
                    <span data-price-label>{{ $selectedDeal === 'rent' ? 'ودیعه' : 'بودجه' }}</span> تا (تومان)
                </label>
                <input
                    class="form-input ltr @error('max_price') is-invalid @enderror"
                    id="max_price"
                    name="max_price"
                    type="text"
                    inputmode="numeric"
                    dir="ltr"
                    value="{{ old('max_price', $demand?->max_price === null ? '' : number_format((float) $demand->max_price)) }}"
                    data-money
                    @error('max_price') aria-invalid="true" @enderror
                >
                @error('max_price')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="form-grid" data-rent-group @if ($selectedDeal !== 'rent') hidden @endif>
            <div class="form-group">
                <label class="form-label" for="min_rent">اجارهٔ ماهانه از (تومان)</label>
                <input
                    class="form-input ltr @error('min_rent') is-invalid @enderror"
                    id="min_rent"
                    name="min_rent"
                    type="text"
                    inputmode="numeric"
                    dir="ltr"
                    value="{{ old('min_rent', $demand?->min_rent === null ? '' : number_format((float) $demand->min_rent)) }}"
                    data-money
                    @error('min_rent') aria-invalid="true" @enderror
                >
                <p class="form-hint">اجارهٔ ماهانه فقط برای تقاضای رهن و اجاره معنا دارد.</p>
                @error('min_rent')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_rent">اجارهٔ ماهانه تا (تومان)</label>
                <input
                    class="form-input ltr @error('max_rent') is-invalid @enderror"
                    id="max_rent"
                    name="max_rent"
                    type="text"
                    inputmode="numeric"
                    dir="ltr"
                    value="{{ old('max_rent', $demand?->max_rent === null ? '' : number_format((float) $demand->max_rent)) }}"
                    data-money
                    @error('max_rent') aria-invalid="true" @enderror
                >
                @error('max_rent')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="min_area_sqm">حداقل متراژ (متر)</label>
                <input
                    class="form-input ltr @error('min_area_sqm') is-invalid @enderror"
                    id="min_area_sqm"
                    name="min_area_sqm"
                    type="text"
                    inputmode="decimal"
                    dir="ltr"
                    value="{{ old('min_area_sqm', $demand?->min_area_sqm === null ? '' : rtrim(rtrim((string) $demand->min_area_sqm, '0'), '.')) }}"
                    @error('min_area_sqm') aria-invalid="true" @enderror
                >
                @error('min_area_sqm')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="max_area_sqm">حداکثر متراژ (متر)</label>
                <input
                    class="form-input ltr @error('max_area_sqm') is-invalid @enderror"
                    id="max_area_sqm"
                    name="max_area_sqm"
                    type="text"
                    inputmode="decimal"
                    dir="ltr"
                    value="{{ old('max_area_sqm', $demand?->max_area_sqm === null ? '' : rtrim(rtrim((string) $demand->max_area_sqm, '0'), '.')) }}"
                    @error('max_area_sqm') aria-invalid="true" @enderror
                >
                @error('max_area_sqm')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="area_name">محدوده</label>
                <input
                    class="form-input @error('area_name') is-invalid @enderror"
                    id="area_name"
                    name="area_name"
                    type="text"
                    maxlength="255"
                    value="{{ old('area_name', $demand->area_name ?? '') }}"
                    placeholder="مثلاً منطقه ۲۲، سعادت‌آباد"
                >
                @error('area_name')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            @if ($showAgentSelect)
                <div class="form-group">
                    <label class="form-label" for="assigned_user_id">مشاور مسئول</label>
                    <select class="form-input form-select @error('assigned_user_id') is-invalid @enderror" id="assigned_user_id" name="assigned_user_id">
                        <option value="">بدون مشاور</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected($selectedAgent === (int) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint">فقط مدیر آژانس می‌تواند مشاور مسئول را تعیین کند.</p>
                    @error('assigned_user_id')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>

        <div class="form-group">
            <label class="form-label" for="notes">یادداشت</label>
            <textarea
                class="form-input form-textarea @error('notes') is-invalid @enderror"
                id="notes"
                name="notes"
                rows="4"
                maxlength="5000"
                placeholder="توضیحات و خواسته‌های مشتری…"
            >{{ old('notes', $demand->notes ?? '') }}</textarea>
            @error('notes')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </fieldset>

    <x-amenities-form
        :groups="$amenityGroups"
        :selected="old('amenities', $demand?->amenities->pluck('id')->all() ?? [])"
    />

    <x-tags-form
        :tags="$tags"
        :selected="old('tags', $demand?->tags->pluck('id')->all() ?? [])"
    />

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ $isEdit ? route('demands.index') : route('demands.index') }}">
            <x-icon name="close" :size="16" />
            انصراف
        </a>
        <button class="btn btn--primary" type="submit">
            <x-icon name="check" :size="16" />
            {{ $isEdit ? 'ذخیره تغییرات' : 'ثبت تقاضا' }}
        </button>
    </div>
</form>
