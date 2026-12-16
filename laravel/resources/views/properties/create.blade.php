@extends('layouts.app')

@section('title', 'ثبت ملک جدید')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ثبت ملک جدید</h1>
            <p class="page-subtitle">کد فایل پس از ذخیره به‌صورت خودکار تولید می‌شود.</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('properties.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت به فایل‌ها
        </a>
    </div>

    @include('properties._form')
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/properties.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/property-images.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/amenities-tags.js') }}" defer></script>
@endpush