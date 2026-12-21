@extends('layouts.app')

@section('title', 'ویرایش مشتری: '.$customer->name)

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ویرایش مشتری</h1>
            <p class="page-subtitle">{{ $customer->name }}</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('customers.show', $customer) }}">
            <x-icon name="back" :size="18" />
            بازگشت به جزئیات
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
