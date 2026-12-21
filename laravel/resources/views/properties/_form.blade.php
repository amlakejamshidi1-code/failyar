@php
    $isEdit = $property->exists;
    $dealType = old('deal_type', $property->deal_type ?? \App\Models\Property::DEAL_SALE);
    $areaValue = old('area_sqm', $property->area_sqm);
    $areaValue = $areaValue === null ? '' : rtrim(rtrim((string) $areaValue, '0'), '.');
@endphp

<form
    class="property-form"
    method="POST"
    action="{{ $isEdit ? route('properties.update', $property) : route('properties.store') }}"
    data-property-form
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

    @if ($isEdit)
        <p class="form-code">
            کد فایل:
            <span dir="ltr">{{ $property->code }}</span>
            <span class="form-hint">برای همیشه ثابت می‌ماند.</span>
        </p>
    @endif

    <fieldset class="form-section">
        <legend class="form-section__title">اطلاعات اصلی</legend>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="title">عنوان ملک <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input @error('title') is-invalid @enderror"
                    id="title"
                    name="title"
                    type="text"
                    value="{{ old('title', $property->title) }}"
                    maxlength="255"
                    required
                    @error('title') aria-invalid="true" aria-describedby="title-error" @enderror
                >
                @error('title')
                    <p class="form-error" id="title-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="listing_section">بخش فایلینگ <span class="form-label__required" aria-hidden="true">*</span></label>
                <select
                    class="form-input form-select @error('listing_section') is-invalid @enderror"
                    id="listing_section"
                    name="listing_section"
                    required
                    @error('listing_section') aria-invalid="true" aria-describedby="listing_section-error" @enderror
                >
                    @foreach ($sections as $value => $label)
                        <option value="{{ $value }}" @selected(old('listing_section', $property->listing_section) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('listing_section')
                    <p class="form-error" id="listing_section-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="property_type">نوع ملک <span class="form-label__required" aria-hidden="true">*</span></label>
                <select
                    class="form-input form-select @error('property_type') is-invalid @enderror"
                    id="property_type"
                    name="property_type"
                    required
                    @error('property_type') aria-invalid="true" aria-describedby="property_type-error" @enderror
                >
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('property_type', $property->property_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('property_type')
                    <p class="form-error" id="property_type-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="area_name">محدوده <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input @error('area_name') is-invalid @enderror"
                    id="area_name"
                    name="area_name"
                    type="text"
                    value="{{ old('area_name', $property->area_name) }}"
                    maxlength="100"
                    placeholder="مثلاً سعادت‌آباد"
                    required
                    @error('area_name') aria-invalid="true" aria-describedby="area_name-error" @enderror
                >
                @error('area_name')
                    <p class="form-error" id="area_name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="area_sqm">متراژ (متر) <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input ltr @error('area_sqm') is-invalid @enderror"
                    id="area_sqm"
                    name="area_sqm"
                    type="text"
                    inputmode="decimal"
                    value="{{ $areaValue }}"
                    placeholder="۱۴۰"
                    required
                    @error('area_sqm') aria-invalid="true" aria-describedby="area_sqm-error" @enderror
                >
                @error('area_sqm')
                    <p class="form-error" id="area_sqm-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="rooms">تعداد اتاق</label>
                <select class="form-input form-select" id="rooms" name="rooms">
                    <option value="">نامشخص</option>
                    @for ($room = 0; $room <= 6; $room++)
                        <option value="{{ $room }}" @selected((string) old('rooms', $property->rooms) === (string) $room)>
                            {{ $room === 0 ? 'بدون اتاق' : \App\Support\Digits::toPersian($room) }}
                        </option>
                    @endfor
                </select>
                @error('rooms')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="floor">طبقه</label>
                <input
                    class="form-input ltr @error('floor') is-invalid @enderror"
                    id="floor"
                    name="floor"
                    type="number"
                    min="0"
                    max="200"
                    inputmode="numeric"
                    value="{{ old('floor', $property->floor) }}"
                    @error('floor') aria-invalid="true" aria-describedby="floor-error" @enderror
                >
                @error('floor')
                    <p class="form-error" id="floor-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="total_floors">تعداد کل طبقات</label>
                <input
                    class="form-input ltr"
                    id="total_floors"
                    name="total_floors"
                    type="number"
                    min="0"
                    max="200"
                    inputmode="numeric"
                    value="{{ old('total_floors', $property->total_floors) }}"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="build_year">سال ساخت (شمسی)</label>
                <input
                    class="form-input ltr @error('build_year') is-invalid @enderror"
                    id="build_year"
                    name="build_year"
                    type="number"
                    min="1300"
                    max="1410"
                    inputmode="numeric"
                    value="{{ old('build_year', $property->build_year) }}"
                    placeholder="مثلاً ۱۳۹۸"
                    @error('build_year') aria-invalid="true" aria-describedby="build_year-error" @enderror
                >
                @error('build_year')
                    <p class="form-error" id="build_year-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend class="form-section__title">قیمت</legend>

        <div class="form-group">
            <span class="form-label" id="deal-type-label">نوع معامله <span class="form-label__required" aria-hidden="true">*</span></span>
            <div class="segmented" role="radiogroup" aria-labelledby="deal-type-label" data-deal-toggle>
                @foreach ($dealTypes as $value => $label)
                    <label class="segmented__option">
                        <input
                            type="radio"
                            name="deal_type"
                            value="{{ $value }}"
                            @checked($dealType === $value)
                        >
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('deal_type')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-grid" data-price-group="sale" @if ($dealType !== \App\Models\Property::DEAL_SALE) hidden @endif>
            <div class="form-group">
                <label class="form-label" for="sale_price">قیمت فروش (تومان) <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input ltr @error('sale_price') is-invalid @enderror"
                    id="sale_price"
                    name="sale_price"
                    type="text"
                    inputmode="numeric"
                    value="{{ old('sale_price', $property->sale_price === null ? '' : number_format((float) $property->sale_price)) }}"
                    placeholder="۱۸,۵۰۰,۰۰۰,۰۰۰"
                    data-money
                    @error('sale_price') aria-invalid="true" aria-describedby="sale_price-error" @enderror
                >
                <p class="form-hint">قیمت نهایی فروش را به تومان وارد کنید؛ جداکنندهٔ هزارگان اختیاری است.</p>
                @error('sale_price')
                    <p class="form-error" id="sale_price-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="form-grid" data-price-group="rent" @if ($dealType !== \App\Models\Property::DEAL_RENT) hidden @endif>
            <div class="form-group">
                <label class="form-label" for="deposit_amount">ودیعه (تومان)</label>
                <input
                    class="form-input ltr @error('deposit_amount') is-invalid @enderror"
                    id="deposit_amount"
                    name="deposit_amount"
                    type="text"
                    inputmode="numeric"
                    value="{{ old('deposit_amount', $property->deposit_amount === null ? '' : number_format((float) $property->deposit_amount)) }}"
                    data-money
                    @error('deposit_amount') aria-invalid="true" aria-describedby="deposit_amount-error" @enderror
                >
                @error('deposit_amount')
                    <p class="form-error" id="deposit_amount-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="monthly_rent">اجارهٔ ماهانه (تومان)</label>
                <input
                    class="form-input ltr @error('monthly_rent') is-invalid @enderror"
                    id="monthly_rent"
                    name="monthly_rent"
                    type="text"
                    inputmode="numeric"
                    value="{{ old('monthly_rent', $property->monthly_rent === null ? '' : number_format((float) $property->monthly_rent)) }}"
                    data-money
                    @error('monthly_rent') aria-invalid="true" aria-describedby="monthly_rent-error" @enderror
                >
                @error('monthly_rent')
                    <p class="form-error" id="monthly_rent-error">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend class="form-section__title">مالک</legend>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="owner_name">نام مالک <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input @error('owner_name') is-invalid @enderror"
                    id="owner_name"
                    name="owner_name"
                    type="text"
                    value="{{ old('owner_name', $property->owner_name) }}"
                    maxlength="255"
                    required
                    @error('owner_name') aria-invalid="true" aria-describedby="owner_name-error" @enderror
                >
                @error('owner_name')
                    <p class="form-error" id="owner_name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="owner_phone">شمارهٔ تماس <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input ltr @error('owner_phone') is-invalid @enderror"
                    id="owner_phone"
                    name="owner_phone"
                    type="tel"
                    inputmode="tel"
                    value="{{ old('owner_phone', $property->owner_phone) }}"
                    placeholder="09123456789"
                    required
                    @error('owner_phone') aria-invalid="true" aria-describedby="owner_phone-error" @enderror
                >
                @error('owner_phone')
                    <p class="form-error" id="owner_phone-error">{{ $message }}</p>
                @enderror
            </div>

            @if (auth()->user()->isManager())
                <div class="form-group">
                    <label class="form-label" for="assigned_user_id">مشاور مسئول</label>
                    <select class="form-input form-select" id="assigned_user_id" name="assigned_user_id">
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected((string) old('assigned_user_id', $property->assigned_user_id ?? auth()->id()) === (string) $agent->id)>
                                {{ $agent->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </fieldset>

    @include('properties.partials._images-form')

    <x-amenities-form :groups="$amenityGroups" :selected="old('amenities', $property->amenities->pluck('id')->all())" />

    <x-tags-form :tags="$tags" :selected="old('tags', $property->tags->pluck('id')->all())" />

    <fieldset class="form-section">
        <legend class="form-section__title">توضیحات</legend>

        <div class="form-group">
            <label class="form-label" for="address">نشانی</label>
            <input
                class="form-input"
                id="address"
                name="address"
                type="text"
                value="{{ old('address', $property->address) }}"
                maxlength="1000"
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="description">توضیحات</label>
            <textarea
                class="form-input form-textarea @error('description') is-invalid @enderror"
                id="description"
                name="description"
                rows="5"
                maxlength="5000"
                placeholder="جزئیات ملک، موقعیت و شرایط معامله…"
                @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
            >{{ old('description', $property->description) }}</textarea>
            @error('description')
                <p class="form-error" id="description-error">{{ $message }}</p>
            @enderror
        </div>
    </fieldset>

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ $isEdit ? route('properties.show', $property) : route('properties.index') }}">انصراف</a>
        <button class="btn btn--primary" type="submit" data-submit>
            {{ $isEdit ? 'ذخیرهٔ تغییرات' : 'ذخیرهٔ ملک' }}
        </button>
    </div>
</form>

<dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-title">
    <h2 class="confirm-dialog__title" id="confirm-title">تأیید عملیات</h2>
    <p class="confirm-dialog__text" data-confirm-text></p>
    <div class="confirm-dialog__actions">
        <button class="btn btn--secondary" type="button" data-confirm-cancel>انصراف</button>
        <button class="btn btn--danger" type="button" data-confirm-accept>تأیید</button>
    </div>
</dialog>