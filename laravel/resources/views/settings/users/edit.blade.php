@extends('layouts.app')

@section('title', 'ویرایش کاربر')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ویرایش کاربر</h1>
            <p class="page-subtitle">{{ $user->name }}</p>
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
