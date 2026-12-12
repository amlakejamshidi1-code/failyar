@props(['value' => null, 'withTime' => false])

@php($moment = $value instanceof \DateTimeInterface ? $value : null)

<time
    {{ $attributes->merge(['class' => 'jalali-date']) }}
    @if ($moment) datetime="{{ $moment->format('Y-m-d\TH:i:s\Z') }}" @endif
>{{ $withTime ? \App\Support\Jalali::dateTime($moment) : \App\Support\Jalali::date($moment) }}</time>
