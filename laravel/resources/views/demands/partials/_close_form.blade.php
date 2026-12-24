@php
    // فرم مشترک بستن تقاضا و تغییر دلیل بستن (TASK-022).
    // $closeMode = 'close' روی کارت تقاضای فعال، 'edit' روی کارت/صفحهٔ تطبیق تقاضای بسته.
    // old() فقط برای همان تقاضایی خوانده می‌شود که فرمش ارسال شده؛ وگرنه با
    // چند کارت در یک صفحه، مقدار فرم خطادار روی همهٔ کارت‌ها می‌نشیند.
    $closeMode = $closeMode ?? 'close';
    $fieldPrefix = ($closeMode === 'close' ? 'close-demand' : 'change-close-reason').'-'.$demand->id;
    $oldTarget = (int) old('_close_target', 0);
    $isOldForThis = $oldTarget === (int) $demand->id;
    $selectedReason = $isOldForThis
        ? (string) old('close_reason', '')
        : (string) ($demand->close_reason ?? '');
    $selectedNote = $isOldForThis
        ? (string) old('close_note', '')
        : (string) ($demand->close_note ?? '');
    $showErrors = $isOldForThis && ($errors->has('close_reason') || $errors->has('close_note'));
@endphp

<form class="close-demand__form" method="POST" action="{{ $closeAction }}" novalidate>
    @csrf
    @method('PATCH')
    <input type="hidden" name="_close_target" value="{{ $demand->id }}">

    <div class="form-group">
        <label class="form-label" for="{{ $fieldPrefix }}-reason">
            دلیل بستن <span class="form-label__required" aria-hidden="true">*</span>
        </label>
        <select
            class="form-input form-select @if ($showErrors && $errors->has('close_reason')) is-invalid @endif"
            id="{{ $fieldPrefix }}-reason"
            name="close_reason"
            required
        >
            <option value="">انتخاب دلیل…</option>
            @foreach (\App\Support\DemandOptions::closeReasons() as $key => $label)
                <option value="{{ $key }}" @selected($selectedReason === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($showErrors && $errors->has('close_reason'))
            <p class="form-error">{{ $errors->first('close_reason') }}</p>
        @endif
    </div>

    <div class="form-group">
        <label class="form-label" for="{{ $fieldPrefix }}-note">توضیح (اختیاری)</label>
        <textarea
            class="form-input form-textarea @if ($showErrors && $errors->has('close_note')) is-invalid @endif"
            id="{{ $fieldPrefix }}-note"
            name="close_note"
            rows="2"
            maxlength="1000"
            placeholder="برای گزینهٔ «سایر» نوشتن توضیح الزامی است."
        >{{ $selectedNote }}</textarea>
        @if ($showErrors && $errors->has('close_note'))
            <p class="form-error">{{ $errors->first('close_note') }}</p>
        @endif
    </div>

    <button class="btn btn--primary btn--sm" type="submit">
        {{ $closeMode === 'close' ? 'ثبت دلیل و بستن تقاضا' : 'ذخیرهٔ دلیل جدید' }}
    </button>
</form>
