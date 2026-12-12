@extends('layouts.app')

@section('title', 'کاربران و نقش‌ها')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">تنظیمات</h1>
            <p class="page-subtitle">کاربران آژانس، نقش و دامنهٔ دسترسی هرکدام.</p>
        </div>

        <a class="btn btn--primary btn--inline" href="{{ route('settings.users.create') }}">
            <x-icon name="plus" />
            دعوت کاربر جدید
        </a>
    </div>

    @include('settings._tabs')

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @error('user')
        <p class="flash flash--danger" role="alert">
            <x-icon name="alert-circle" :size="18" />
            {{ $message }}
        </p>
    @enderror

    @if ($users->isEmpty())
        <div class="empty-panel">
            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="users" :size="28" /></span>
            <p class="empty-panel__title">هنوز کاربری در آژانس نیست.</p>
            <p class="empty-panel__text">نخستین کاربر را دعوت کنید تا در آژانس همکاری کند.</p>
        </div>
    @else
        <div class="settings-list">
            @foreach ($users as $user)
                <article class="settings-row{{ $user->isActive() ? '' : ' settings-row--inactive' }}">
                    <div class="settings-row__main">
                        <span class="settings-row__name">{{ $user->name }}</span>

                        @if ($user->isManager())
                            <span class="badge badge--success">{{ $user->roleLabel() }}</span>
                        @else
                            <span class="badge badge--muted">
                                <span class="badge__dot"></span>
                                {{ $user->roleLabel() }}
                            </span>
                        @endif

                        <span class="badge badge--outline">
                            {{ $user->hasAgencyWideAccess() ? 'همهٔ آژانس' : 'فقط خودش' }}
                        </span>

                        @unless ($user->isActive())
                            <span class="badge badge--muted">غیرفعال</span>
                        @endunless

                        @if ($user->id === $actor->id)
                            <span class="badge badge--outline">شما</span>
                        @endif
                    </div>

                    <div class="settings-row__actions">
                        <a class="btn btn--secondary btn--sm" href="{{ route('settings.users.edit', $user) }}">
                            <x-icon name="pencil" :size="16" />
                            ویرایش
                        </a>

                        @unless ($user->id === $actor->id)
                            <form method="POST" action="{{ route('settings.users.toggle', $user) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn--secondary btn--sm" type="submit">
                                    {{ $user->isActive() ? 'غیرفعال کردن' : 'فعال کردن' }}
                                </button>
                            </form>
                        @endunless
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
