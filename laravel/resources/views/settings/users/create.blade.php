@extends('layouts.app')

@section('title', 'دعوت کاربر جدید')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">دعوت کاربر جدید</h1>
            <p class="page-subtitle">کاربر تازه با شمارهٔ موبایل وارد می‌شود و با همین رمز به سیستم دسترسی دارد.</p>
        </div>

        <a class="btn btn--secondary btn--inline" href="{{ route('settings.users.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت به کاربران
        </a>
    </div>

    @include('settings._tabs')

    <section class="panel settings-panel">
        @include('settings.users.partials._form')
    </section>
@endsection
