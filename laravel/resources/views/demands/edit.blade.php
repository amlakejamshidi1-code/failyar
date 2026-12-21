@extends('layouts.app')

@section('title', 'ویرایش تقاضا')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ویرایش تقاضا</h1>
            <p class="page-subtitle">{{ $demand->customer?->name ?? 'تقاضای مشتری' }}</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('demands.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت
        </a>
    </div>

    @include('demands.partials._form')
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/demands.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/amenities-tags.js') }}" defer></script>
@endpush
