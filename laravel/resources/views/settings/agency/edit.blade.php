@extends('layouts.app')

@section('title', 'اطلاعات آژانس')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">تنظیمات</h1>
            <p class="page-subtitle">اطلاعات پایه آژانس را ویرایش کنید.</p>
        </div>
    </div>

    @include('settings._tabs')

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert-circle" :size="20" />
            <span>لطفاً خطاهای مشخص‌شده را برطرف کنید.</span>
        </div>
    @endif

    <section class="panel settings-panel">
        <h2 class="panel__title">اطلاعات آژانس</h2>

        <form class="settings-form" method="POST" action="{{ route('settings.agency.update') }}" novalidate>
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="name">نام آژانس <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input @error('name') is-invalid @enderror"
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $agency->name) }}"
                    maxlength="255"
                    required
                    autofocus
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                >
                @error('name')
                    <p class="form-error" id="name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">شماره تماس</label>
                <input
                    class="form-input ltr @error('phone') is-invalid @enderror"
                    id="phone"
                    name="phone"
                    type="text"
                    inputmode="tel"
                    value="{{ old('phone', $agency->phone) }}"
                    maxlength="20"
                    @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                >
                @error('phone')
                    <p class="form-error" id="phone-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="address">نشانی</label>
                <textarea
                    class="form-input @error('address') is-invalid @enderror"
                    id="address"
                    name="address"
                    rows="3"
                    maxlength="1000"
                    @error('address') aria-invalid="true" aria-describedby="address-error" @enderror
                >{{ old('address', $agency->address) }}</textarea>
                @error('address')
                    <p class="form-error" id="address-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="deposit_rent_rate">درصد نرخ تبدیل ودیعه به اجاره</label>
                <input
                    class="form-input ltr @error('deposit_rent_rate') is-invalid @enderror"
                    id="deposit_rent_rate"
                    name="deposit_rent_rate"
                    type="text"
                    inputmode="decimal"
                    value="{{ old('deposit_rent_rate', $agency->deposit_rent_rate ?? \App\Models\Agency::DEFAULT_DEPOSIT_RENT_RATE) }}"
                    @error('deposit_rent_rate') aria-invalid="true" aria-describedby="deposit_rent_rate-error" @enderror
                >
                <p class="form-hint">
                    اجارهٔ معادل هر ملک رهن، از درصد ماهانهٔ ودیعه محاسبه می‌شود (پیش‌فرض
                    <span dir="ltr">۳</span>٪) و برای هر ملک به‌صورت تخمینی ثبت می‌شود.
                </p>
                @error('deposit_rent_rate')
                    <p class="form-error" id="deposit_rent_rate-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit">ذخیرهٔ تغییرات</button>
            </div>
        </form>
    </section>
@endsection
