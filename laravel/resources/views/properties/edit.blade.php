@extends('layouts.app')

@section('title', 'ویرایش ملک')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ویرایش ملک</h1>
            <p class="page-subtitle">{{ $property->title }}</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('properties.show', $property) }}">
            <x-icon name="back" :size="18" />
            بازگشت به جزئیات
        </a>
    </div>

    @include('properties._form')
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/properties.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/property-images.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/amenities-tags.js') }}" defer></script>
@endpush