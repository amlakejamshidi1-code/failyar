@extends('layouts.app')

@section('title', 'تغییر رمز عبور')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">تغییر رمز عبور</h1>
            <p class="page-subtitle">رمز فعلی را وارد کنید و رمز تازه را انتخاب کنید.</p>
        </div>
    </div>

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
        <form class="settings-form" method="POST" action="{{ route('account.password.update') }}" novalidate>
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="current_password">
                    رمز فعلی
                    <span class="form-label__required" aria-hidden="true">*</span>
                </label>
                <input
                    class="form-input ltr @error('current_password') is-invalid @enderror"
                    id="current_password"
                    name="current_password"
                    type="password"
                    required
                    autofocus
                    autocomplete="current-password"
                    @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror
                >
                @error('current_password')
                    <p class="form-error" id="current_password-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">
                    رمز جدید
                    <span class="form-label__required" aria-hidden="true">*</span>
                </label>
                <input
                    class="form-input ltr @error('password') is-invalid @enderror"
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                >
                <p class="form-hint">حداقل ۸ کاراکتر.</p>
                @error('password')
                    <p class="form-error" id="password-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">
                    تکرار رمز جدید
                    <span class="form-label__required" aria-hidden="true">*</span>
                </label>
                <input
                    class="form-input ltr @error('password_confirmation') is-invalid @enderror"
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror
                >
                @error('password_confirmation')
                    <p class="form-error" id="password_confirmation-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-actions">
                <a class="btn btn--secondary" href="{{ route('dashboard') }}">انصراف</a>
                <button class="btn btn--primary" type="submit">تغییر رمز</button>
            </div>
        </form>
    </section>
@endsection
