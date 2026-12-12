@props(['followUp', 'badge', 'badgeLabel'])

<li class="follow-list__item">
    <a class="follow-item" href="{{ route('follow-ups.edit', $followUp) }}">
        <span class="follow-item__icon" aria-hidden="true">
            <x-icon :name="\App\Support\FollowUpOptions::typeIcon($followUp->type)" :size="18" />
        </span>

        <span class="follow-item__main">
            <span class="follow-item__title">{{ $followUp->subjectLabel() }}</span>
            <span class="follow-item__meta">{{ \App\Support\FollowUpOptions::typeLabel($followUp->type) }} · {{ \App\Support\Jalali::dateTime($followUp->due_at) }}</span>
        </span>

        <span class="badge badge--{{ $badge }}">
            <span class="badge__dot"></span>
            {{ $badgeLabel }}
        </span>
    </a>
</li>
