@extends('layouts.app')

@section('title', 'ویرایش برچسب')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ویرایش برچسب</h1>
            <p class="page-subtitle">{{ $tag->name }}</p>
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
        <form class="settings-form" method="POST" action="{{ route('settings.tags.update', $tag) }}" novalidate>
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="name">نام برچسب <span class="form-label__required" aria-hidden="true">*</span></label>
                <input
                    class="form-input @error('name') is-invalid @enderror"
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $tag->name) }}"
                    maxlength="100"
                    required
                    autofocus
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                >
                @error('name')
                    <p class="form-error" id="name-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions">
                <a class="btn btn--secondary" href="{{ route('settings.tags.index') }}">انصراف</a>
                <button class="btn btn--primary" type="submit">ذخیرهٔ تغییرات</button>
            </div>
        </form>
    </section>
@endsection
