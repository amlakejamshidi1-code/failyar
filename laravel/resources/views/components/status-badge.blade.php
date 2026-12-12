@props(['status'])

@php($archived = $status === \App\Models\Property::STATUS_ARCHIVED)

<span {{ $attributes->merge(['class' => 'badge '.($archived ? 'badge--muted' : 'badge--success')]) }}>
    <span class="badge__dot" aria-hidden="true"></span>
    {{ $archived ? 'آرشیو' : 'فعال' }}
</span>
