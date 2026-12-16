@extends('layouts.app')

@section('title', 'پیگیری جدید')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">پیگیری جدید</h1>
            <p class="page-subtitle">تماس، پیام، جلسه یا یادداشت را برای زمان مشخص ثبت کنید.</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('calendar.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت
        </a>
    </div>

    @include('follow-ups.partials._form')
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/follow-ups.js') }}" defer></script>
@endpush
