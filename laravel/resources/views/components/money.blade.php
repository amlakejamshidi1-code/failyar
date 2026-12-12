@props(['amount' => null, 'unit' => 'تومان'])

@if ($amount === null)
    <span {{ $attributes->merge(['class' => 'money']) }}>—</span>
@else
    <span {{ $attributes->merge(['class' => 'money']) }}><span class="money__value">{{ \App\Support\Digits::formatted((int) $amount) }}</span><span class="money__unit">{{ $unit }}</span></span>
@endif
