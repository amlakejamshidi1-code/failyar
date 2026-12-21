@extends('layouts.app')

@section('title', 'ثبت تقاضا')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ثبت تقاضا</h1>
            <p class="page-subtitle">درخواست خرید یا رهن و اجارهٔ یک مشتری را ثبت کنید.</p>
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
