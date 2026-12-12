@extends('layouts.app')

@section('title', 'افزودن برچسب')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">افزودن برچسب</h1>
            <p class="page-subtitle">برچسب تازه در پایان فهرست قرار می‌گیرد و می‌توانید ترتیبش را تغییر دهید.</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('settings.tags.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت به برچسب‌ها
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
        <form class="settings-form" method="POST" action="{{ route('settings.tags.store') }}" novalidate>
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">نام برچسب <span class="form-label__required" aria-hidden="true">*</span></label>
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
                <p class="form-hint">مثلاً «ویژه»، «فوری» یا «قابل مذاکره».</p>
                @error('name')
                    <p class="form-error" id="name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions">
                <a class="btn btn--secondary" href="{{ route('settings.tags.index') }}">انصراف</a>
                <button class="btn btn--primary" type="submit">ذخیرهٔ برچسب</button>
            </div>
        </form>
    </section>
@endsection
