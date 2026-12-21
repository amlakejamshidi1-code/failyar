@extends('layouts.app')

@section('title', 'برچسب‌ها')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">برچسب‌ها</h1>
            <p class="page-subtitle">برچسب‌هایی که برای دسته‌بندی سریع فایل‌ها در فرم ملک و فیلتر استفاده می‌شوند.</p>
        </div>

        <a class="btn btn--primary btn--inline" href="{{ route('settings.tags.create') }}">
            <x-icon name="plus" />
            افزودن برچسب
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

    @if ($tags->isEmpty())
        <div class="empty-panel">
            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="tag" :size="28" /></span>
            <p class="empty-panel__title">هنوز برچسبی تعریف نشده است.</p>
            <p class="empty-panel__text">نخستین برچسب آژانس را تعریف کنید تا در فرم ملک قابل انتخاب باشد.</p>
            <a class="btn btn--primary" href="{{ route('settings.tags.create') }}">
                <x-icon name="plus" />
                افزودن برچسب
            </a>
        </div>
    @else
        <p class="settings-sort-hint" data-sort-hint hidden>
            <x-icon name="grip" :size="16" />
            برای تغییر ترتیب، دستهٔ کنار هر ردیف را بکشید؛ دکمه‌های بالا و پایین هم کار می‌کنند.
        </p>

        <div class="settings-list" data-sortable data-sort-endpoint="{{ route('settings.tags.sort') }}">
            @foreach ($tags as $tag)
                <article class="settings-row{{ $tag->is_active ? '' : ' settings-row--inactive' }}" data-sort-id="{{ $tag->id }}">
                    <button
                        type="button"
                        class="settings-row__handle"
                        draggable="true"
                        data-sort-handle
                        aria-label="جابه‌جایی {{ $tag->name }} با کشیدن"
                    >
                        <x-icon name="grip" :size="16" />
                    </button>
                    <div class="settings-row__main">
                        <span class="settings-row__name">{{ $tag->name }}</span>
                        @if ($tag->is_active)
                            <span class="badge badge--success">فعال</span>
                        @else
                            <span class="badge badge--muted">غیرفعال</span>
                        @endif
                    </div>

                    <div class="settings-row__actions">
                        <div class="settings-row__sort">
                            <form method="POST" action="{{ route('settings.tags.reorder') }}">
                                @csrf
                                <input type="hidden" name="id" value="{{ $tag->id }}">
                                <input type="hidden" name="direction" value="up">
                                <button class="icon-btn" type="submit" aria-label="انتقال {{ $tag->name }} به بالا" @disabled($loop->first)>
                                    <x-icon name="chevron-up" :size="16" />
                                </button>
                            </form>
                            <form method="POST" action="{{ route('settings.tags.reorder') }}">
                                @csrf
                                <input type="hidden" name="id" value="{{ $tag->id }}">
                                <input type="hidden" name="direction" value="down">
                                <button class="icon-btn" type="submit" aria-label="انتقال {{ $tag->name }} به پایین" @disabled($loop->last)>
                                    <x-icon name="chevron-down" :size="16" />
                                </button>
                            </form>
                        </div>

                        <a class="btn btn--secondary btn--sm" href="{{ route('settings.tags.edit', $tag) }}">
                            <x-icon name="pencil" :size="16" />
                            ویرایش
                        </a>

                        <form method="POST" action="{{ route('settings.tags.toggle', $tag) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn--secondary btn--sm" type="submit">
                                {{ $tag->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}
                            </button>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('settings.tags.destroy', $tag) }}"
                            data-confirm="{{ $tag->properties_count > 0
                                ? 'این برچسب به ' . \App\Support\Digits::toPersian($tag->properties_count) . ' ملک وصل است و با حذف از آن‌ها جدا می‌شود. حذف انجام شود؟'
                                : 'این برچسب برای همیشه حذف شود؟' }}"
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
