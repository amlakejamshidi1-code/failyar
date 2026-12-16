@extends('layouts.app')

@section('title', 'ویرایش پیگیری')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ویرایش پیگیری</h1>
            <p class="page-subtitle">زمان، نوع یا اتصال پیگیری را تغییر دهید.</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('calendar.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت
        </a>
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    @include('follow-ups.partials._form')

    <section class="form-section follow-status" aria-labelledby="status-title">
        <h2 class="form-section__title" id="status-title">وضعیت پیگیری</h2>

        @if ($followUp->isCompleted())
            <p class="follow-status__line">
                <span class="badge badge--success"><span class="badge__dot"></span> تکمیل‌شده</span>
                <span class="follow-status__meta">در {{ \App\Support\Jalali::dateTime($followUp->completed_at) }}</span>
            </p>

            @if ($followUp->result)
                <p class="description-text">{{ $followUp->result }}</p>
            @endif

            @can('reopen', $followUp)
                <form method="POST" action="{{ route('follow-ups.reopen', $followUp) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn--secondary" type="submit">
                        <x-icon name="rotate" :size="16" />
                        بازکردن دوباره
                    </button>
                </form>
            @endcan
        @else
            @can('complete', $followUp)
                <form class="follow-status__form" method="POST" action="{{ route('follow-ups.complete', $followUp) }}">
                    @csrf
                    @method('PATCH')

                    <div class="form-group">
                        <label class="form-label" for="complete-result">نتیجهٔ پیگیری <span class="form-label__required" aria-hidden="true">*</span></label>
                        <textarea
                            class="form-input form-textarea @error('result') is-invalid @enderror"
                            id="complete-result"
                            name="result"
                            rows="3"
                            maxlength="2000"
                            required
                        >{{ old('result', $followUp->result) }}</textarea>
                        @error('result')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="btn btn--primary" type="submit">
                        <x-icon name="check" :size="18" />
                        تکمیل پیگیری
                    </button>
                </form>
            @endcan
        @endif

        @can('delete', $followUp)
            <form class="follow-status__danger" method="POST" action="{{ route('follow-ups.destroy', $followUp) }}" data-confirm="این پیگیری حذف شود؟ این عملیات قابل بازگشت نیست.">
                @csrf
                @method('DELETE')
                <button class="btn btn--danger btn--sm" type="submit">
                    <x-icon name="trash" :size="16" />
                    حذف پیگیری
                </button>
            </form>
        @endcan
    </section>

    <dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-title">
        <h2 class="confirm-dialog__title" id="confirm-title">تأیید عملیات</h2>
        <p class="confirm-dialog__text" data-confirm-text></p>
        <div class="confirm-dialog__actions">
            <button class="btn btn--secondary" type="button" data-confirm-cancel>انصراف</button>
            <button class="btn btn--danger" type="button" data-confirm-accept>تأیید</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/follow-ups.js') }}" defer></script>
@endpush
