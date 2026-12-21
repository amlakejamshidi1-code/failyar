@extends('layouts.app')

@section('title', 'ثبت مشتری جدید')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ثبت مشتری جدید</h1>
            <p class="page-subtitle">اطلاعات مشتری را وارد کنید.</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('customers.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت به مشتریان
        </a>
    </div>

    @include('customers.partials._form', [
        'types' => $types,
        'agents' => $agents,
        'showAgentSelect' => $showAgentSelect,
    ])
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/customers.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/amenities-tags.js') }}" defer></script>
@endpush
