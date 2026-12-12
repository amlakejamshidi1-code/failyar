@extends('layouts.app')

@section('title', 'افزودن امکان')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">افزودن امکان</h1>
            <p class="page-subtitle">امکان تازه در پایان فهرست قرار می‌گیرد و می‌توانید ترتیبش را تغییر دهید.</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('settings.amenities.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت به امکانات
        </a>
    </div>

    @include('settings._tabs')

    @include('settings._list-tabs')

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert-circle" :size="20" />
            <span>لطفاً خطاهای مشخص‌شده را برطرف کنید.</span>
        </div>
    @endif

    <section class="panel settings-panel">
        <form class="settings-form" method="POST" action="{{ route('settings.amenities.store') }}" novalidate>
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">نام امکان <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input @error('name') is-invalid @enderror"
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    maxlength="100"
                    required
                    autofocus
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                >
                @error('name')
                    <p class="form-error" id="name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="group">گروه <span class="form-label__required" aria-hidden="true">*</span></label>
                <select
                    class="form-input form-select @error('group') is-invalid @enderror"
                    id="group"
                    name="group"
                    required
                    @error('group') aria-invalid="true" aria-describedby="group-error" @enderror
                >
                    @foreach ($groups as $value => $label)
                        <option value="{{ $value }}" @selected(old('group', 'general') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('group')
                    <p class="form-error" id="group-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions">
                <a class="btn btn--secondary" href="{{ route('settings.amenities.index') }}">انصراف</a>
                <button class="btn btn--primary" type="submit">ذخیرهٔ امکان</button>
            </div>
        </form>
    </section>
@endsection
