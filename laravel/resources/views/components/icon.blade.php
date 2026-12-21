@props(['name', 'size' => 20])

@php
    $icons = [
        'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5" /><rect x="13.5" y="3.5" width="7" height="7" rx="1.5" /><rect x="3.5" y="13.5" width="7" height="7" rx="1.5" /><rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />',
        'home' => '<path d="M4 10.6 12 4l8 6.6V19a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19Z" /><path d="M9.5 20.5v-5.8h5v5.8" />',
        'users' => '<circle cx="9" cy="8" r="3.2" /><path d="M3.5 19.5c0-3 2.5-5.2 5.5-5.2s5.5 2.2 5.5 5.2" /><path d="M16 5.1a3.2 3.2 0 0 1 0 5.8" /><path d="M17.6 14.5c1.8.7 2.9 2.2 2.9 4.4" />',
        'list' => '<path d="M4 7h16" /><path d="M4 12h16" /><path d="M4 17h10" />',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2" /><path d="M8 3v4" /><path d="M16 3v4" /><path d="M3.5 10h17" />',
        'matching' => '<path d="M8 4H5.5A1.5 1.5 0 0 0 4 5.5V8" /><path d="M16 4h2.5A1.5 1.5 0 0 1 20 5.5V8" /><path d="M8 20H5.5A1.5 1.5 0 0 1 4 18.5V16" /><path d="M16 20h2.5a1.5 1.5 0 0 0 1.5-1.5V16" /><path d="m9 12 2 2 4-4" />',
        'settings' => '<circle cx="12" cy="12" r="3" /><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3h.1a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5h.1a1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9v.1a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z" />',
        'search' => '<circle cx="11" cy="11" r="6.5" /><path d="m16 16 4 4" />',
        'bell' => '<path d="M6 9.5a6 6 0 0 1 12 0c0 3.7 1.3 5.2 1.9 5.8H4.1C4.7 14.7 6 13.2 6 9.5Z" /><path d="M9.6 19a2.4 2.4 0 0 0 4.8 0" />',
        'moon' => '<path d="M20 13.6A8.2 8.2 0 0 1 10.4 4a8.2 8.2 0 1 0 9.6 9.6Z" />',
        'menu' => '<path d="M4 7h16" /><path d="M4 12h16" /><path d="M4 17h16" />',
        'close' => '<path d="m6 6 12 12" /><path d="m18 6-12 12" />',
        'chevrons-right' => '<path d="m10 6 6 6-6 6" /><path d="m4 6 6 6-6 6" />',
        'chevrons-left' => '<path d="m14 6-6 6 6 6" /><path d="m20 6-6 6 6 6" />',
        'logout' => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3" /><path d="m15 8 4 4-4 4" /><path d="M19 12H9" />',
        'plus' => '<path d="M12 5v14" /><path d="M5 12h14" />',
        'clock' => '<circle cx="12" cy="12" r="8.5" /><path d="M12 7.5V12l3 2" />',
        'wallet' => '<path d="M12 3v18" /><path d="M16.5 7.5c0-1.9-2-3.1-4.5-3.1s-4.5 1.2-4.5 3.1 2 3 4.5 3 4.5 1.2 4.5 3.1-2 3.1-4.5 3.1-4.5-1.2-4.5-3.1" />',
        'back' => '<path d="M4 12h16" /><path d="m14 6 6 6-6 6" />',
        'pencil' => '<path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3Z" /><path d="m13.5 6.5 3 3" />',
        'archive' => '<rect x="3.5" y="4.5" width="17" height="4" rx="1" /><path d="M5 8.5V19a1.5 1.5 0 0 0 1.5 1.5h11A1.5 1.5 0 0 0 19 19V8.5" /><path d="M10 12.5h4" />',
        'rotate' => '<path d="M4 12a8 8 0 1 0 2.6-5.9" /><path d="M4 4v4.5h4.5" />',
        'chevron-down' => '<path d="m6 9 6 6 6-6" />',
        'chevron-up' => '<path d="m6 15 6-6 6 6" />',
        'trash' => '<path d="M5 7h14" /><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7" /><path d="M6.5 7l.8 12A1.5 1.5 0 0 0 8.8 20.5h6.4a1.5 1.5 0 0 0 1.5-1.5l.8-12" /><path d="M10 11v5.5" /><path d="M14 11v5.5" />',
        'chevron-left' => '<path d="m14 6-6 6 6 6" />',
        'chevron-right' => '<path d="m10 6 6 6-6 6" />',
        'grip' => '<circle cx="9" cy="6" r="1.3" /><circle cx="15" cy="6" r="1.3" /><circle cx="9" cy="12" r="1.3" /><circle cx="15" cy="12" r="1.3" /><circle cx="9" cy="18" r="1.3" /><circle cx="15" cy="18" r="1.3" />',
        'sliders' => '<path d="M4 7h10" /><path d="M18 7h2" /><circle cx="16" cy="7" r="2" /><path d="M4 17h4" /><path d="M12 17h8" /><circle cx="10" cy="17" r="2" />',
        'image' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2" /><circle cx="9" cy="10" r="1.8" /><path d="m4.5 17 5-4.5 4 3.5 2.5-2.2 3.5 3.2" />',
        'map-pin' => '<path d="M12 21s6.5-5.2 6.5-10.2a6.5 6.5 0 1 0-13 0C5.5 15.8 12 21 12 21Z" /><circle cx="12" cy="10.5" r="2.3" />',
        'ruler' => '<path d="m4 15 11-11 5 5L9 20l-5-5Z" /><path d="m8 11 2 2" /><path d="m11 8 2 2" /><path d="m14 5 2 2" />',
        'bed' => '<path d="M3.5 19v-8.5h13a4 4 0 0 1 4 4V19" /><path d="M3.5 15.5h17" /><path d="M7 10.5V8h4.5v2.5" />',
        'building' => '<rect x="5" y="3.5" width="14" height="17" rx="1.5" /><path d="M9 7.5h2" /><path d="M13 7.5h2" /><path d="M9 11.5h2" /><path d="M13 11.5h2" /><path d="M10.5 20.5v-4h3v4" />',
        'tag' => '<path d="M4 4h7l9 9-7 7-9-9V4Z" /><circle cx="8" cy="8" r="1.4" />',
        'info' => '<circle cx="12" cy="12" r="8.5" /><path d="M12 11v5" /><path d="M12 8h.01" />',
        'alert-circle' => '<circle cx="12" cy="12" r="8.5" /><path d="M12 7.5V13" /><path d="M12 16h.01" />',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5" />',
        'inbox' => '<path d="M4 13.5 6.5 5h11L20 13.5" /><path d="M4 13.5h4l1.5 3h5l1.5-3h4V18a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18v-4.5Z" />',
        'phone' => '<path d="M7.5 4.5h-2A1.5 1.5 0 0 0 4 6.2c.4 6.7 5.1 11.4 11.8 11.8a1.5 1.5 0 0 0 1.7-1.5v-2l-4-1.5-1.5 1.5a12 12 0 0 1-4-4L9.5 9l-2-4.5Z" />',
        'user' => '<circle cx="12" cy="8" r="3.5" /><path d="M5.5 20c0-3.4 2.9-6 6.5-6s6.5 2.6 6.5 6" />',
    ];
@endphp

<svg
    {{ $attributes->merge([
        'class' => 'icon',
        'width' => $size,
        'height' => $size,
        'viewBox' => '0 0 24 24',
        'fill' => 'none',
        'stroke' => 'currentColor',
        'stroke-width' => '1.8',
        'stroke-linecap' => 'round',
        'stroke-linejoin' => 'round',
        'aria-hidden' => 'true',
        'focusable' => 'false',
    ]) }}
>
    {!! $icons[$name] ?? '' !!}
</svg>
