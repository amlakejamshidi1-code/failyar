@extends('layouts.app')

@section('title', 'امکانات')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">امکانات</h1>
            <p class="page-subtitle">امکاناتی که در فرم ملک و فیلتر فایل‌ها قابل انتخاب است.</p>
        </div>

        <a class="btn btn--primary btn--inline" href="{{ route('settings.amenities.create') }}">
            <x-icon name="plus" />
            افزودن امکان
        </a>
    </div>

    @include('settings._tabs')

    @include('settings._list-tabs')

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @if ($amenities->isEmpty())
        <div class="empty-panel">
            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="list" :size="28" /></span>
            <p class="empty-panel__title">هنوز امکانی تعریف نشده است.</p>
            <p class="empty-panel__text">نخستین امکان آژانس را تعریف کنید تا در فرم ملک قابل انتخاب باشد.</p>
            <a class="btn btn--primary" href="{{ route('settings.amenities.create') }}">
                <x-icon name="plus" />
                افزودن امکان
            </a>
        </div>
    @else
        <p class="settings-sort-hint" data-sort-hint hidden>
            <x-icon name="grip" :size="16" />
            برای تغییر ترتیب، دستهٔ کنار هر ردیف را بکشید؛ دکمه‌های بالا و پایین هم کار می‌کنند.
        </p>

        <div class="settings-list" data-sortable data-sort-endpoint="{{ route('settings.amenities.sort') }}">
            @foreach ($amenities as $amenity)
                <article class="settings-row{{ $amenity->is_active ? '' : ' settings-row--inactive' }}" data-sort-id="{{ $amenity->id }}">
                    <button
                        type="button"
                        class="settings-row__handle"
                        draggable="true"
                        data-sort-handle
                        aria-label="جابه‌جایی {{ $amenity->name }} با کشیدن"
                    >
                        <x-icon name="grip" :size="16" />
                    </button>
                    <div class="settings-row__main">
                        <span class="settings-row__name">{{ $amenity->name }}</span>
                        <span class="badge badge--outline">{{ \App\Support\AmenityGroups::label($amenity->group) }}</span>
                        @if ($amenity->is_active)
                            <span class="badge badge--success">فعال</span>
                        @else
                            <span class="badge badge--muted">غیرفعال</span>
                        @endif
                    </div>

                    <div class="settings-row__actions">
                        <div class="settings-row__sort">
                            <form method="POST" action="{{ route('settings.amenities.reorder') }}">
                                @csrf
                                <input type="hidden" name="id" value="{{ $amenity->id }}">
                                <input type="hidden" name="direction" value="up">
                                <button class="icon-btn" type="submit" aria-label="انتقال {{ $amenity->name }} به بالا" @disabled($loop->first)>
                                    <x-icon name="chevron-up" :size="16" />
                                </button>
                            </form>
                            <form method="POST" action="{{ route('settings.amenities.reorder') }}">
                                @csrf
                                <input type="hidden" name="id" value="{{ $amenity->id }}">
                                <input type="hidden" name="direction" value="down">
                                <button class="icon-btn" type="submit" aria-label="انتقال {{ $amenity->name }} به پایین" @disabled($loop->last)>
                                    <x-icon name="chevron-down" :size="16" />
                                </button>
                            </form>
                        </div>

                        <a class="btn btn--secondary btn--sm" href="{{ route('settings.amenities.edit', $amenity) }}">
                            <x-icon name="pencil" :size="16" />
                            ویرایش
                        </a>

                        <form method="POST" action="{{ route('settings.amenities.toggle', $amenity) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn--secondary btn--sm" type="submit">
                                {{ $amenity->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}
                            </button>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('settings.amenities.destroy', $amenity) }}"
                            data-confirm="{{ $amenity->properties_count > 0
                                ? 'این امکان به ' . \App\Support\Digits::toPersian($amenity->properties_count) . ' ملک وصل است و با حذف از آن‌ها جدا می‌شود. حذف انجام شود؟'
                                : 'این امکان برای همیشه حذف شود؟' }}"
                        >
                            @csrf
                            @method('DELETE')
                            <button class="btn btn--danger btn--sm" type="submit">
                                <x-icon name="trash" :size="16" />
                                حذف
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @include('partials.confirm-dialog')
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/properties.js') }}" defer></script>
    <script src="{{ \App\Support\Assets::url('js/settings-sort.js') }}" defer></script>
@endpush
