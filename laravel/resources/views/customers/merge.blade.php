@extends('layouts.app')

@section('title', 'ادغام مشتری: '.$customer->name)

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1 class="page-title">ادغام مشتری</h1>
            <p class="page-subtitle">«{{ $customer->name }}» را با مشتری دیگری در یک مشتری ادغام کنید.</p>
        </div>

        <a class="btn btn--ghost btn--inline" href="{{ route('customers.show', $customer) }}">
            <x-icon name="back" :size="18" />
            بازگشت به جزئیات
        </a>
    </div>

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert-circle" :size="20" />
            <span>لطفاً خطاهای مشخص‌شده را برطرف کنید.</span>
        </div>
    @endif

    <form
        class="property-form merge-form"
        method="POST"
        action="{{ route('customers.merge.store', $customer) }}"
        data-merge-form
        data-confirm="این ادغام انجام شود؟ رکورد بازنده به آرشیو می‌رود و بازگردانی آن ممکن نیست."
    >
        @csrf

        <div class="merge-record">
            <span class="merge-record__tag">رکورد فعلی</span>
            <strong class="merge-record__name">{{ $customer->name }}</strong>
            <span class="merge-record__meta" dir="ltr">{{ \App\Support\Digits::toPersian($customer->phone) }}</span>
            <span class="merge-record__meta">{{ $customer->typeLabel() }}</span>
            <span class="merge-record__meta">{{ $customer->assignedUser?->name ?? 'بدون مشاور' }}</span>
        </div>

        <fieldset class="form-section">
            <legend class="form-section__title">مشتری دوم</legend>

            @if ($candidates->isEmpty())
                <p class="empty-state">مشتری فعال دیگری برای ادغام وجود ندارد.</p>
            @else
                <div class="candidate-list" role="radiogroup" aria-label="انتخاب مشتری دوم">
                    @foreach ($candidates as $candidate)
                        <label class="candidate-option @error('other_customer_id') is-invalid @enderror">
                            <input
                                type="radio"
                                name="other_customer_id"
                                value="{{ $candidate->id }}"
                                @checked((int) old('other_customer_id') === $candidate->id)
                                data-candidate
                                data-candidate-name="{{ $candidate->name }}"
                                required
                            >
                            <span class="candidate-option__body">
                                <span class="candidate-option__name">{{ $candidate->name }}</span>
                                <span class="candidate-option__meta">
                                    <span dir="ltr">{{ \App\Support\Digits::toPersian($candidate->phone) }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $candidate->typeLabel() }}</span>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('other_customer_id')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            @endif
        </fieldset>

        <fieldset class="form-section">
            <legend class="form-section__title">رکورد ماندگار</legend>

            <div class="form-group">
                <span class="form-label" id="survivor-label">کدام رکورد بماند؟ <span class="form-label__required" aria-hidden="true">*</span></span>
                <div class="segmented" role="radiogroup" aria-labelledby="survivor-label">
                    <label class="segmented__option">
                        <input type="radio" name="survivor" value="current"
                            @checked(old('survivor', 'current') === 'current') required>
                        <span>رکورد فعلی — {{ $customer->name }}</span>
                    </label>
                    <label class="segmented__option">
                        <input type="radio" name="survivor" value="other"
                            @checked(old('survivor') === 'other') required>
                        <span>مشتری دوم — <span data-other-name>{{ $customer->name }}</span></span>
                    </label>
                </div>
                <p class="form-hint">شمارهٔ تماس رکورد ماندگار حفظ می‌شود؛ رکورد دیگر به آرشیو می‌رود.</p>
                @error('survivor')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <span class="form-label" id="name-label">نام رکورد ماندگار <span class="form-label__required" aria-hidden="true">*</span></span>
                <div class="segmented" role="radiogroup" aria-labelledby="name-label">
                    <label class="segmented__option">
                        <input type="radio" name="name_source" value="current"
                            @checked(old('name_source', 'current') === 'current') required>
                        <span>{{ $customer->name }}</span>
                    </label>
                    <label class="segmented__option">
                        <input type="radio" name="name_source" value="other"
                            @checked(old('name_source') === 'other') required>
                        <span data-other-name>{{ $customer->name }}</span>
                    </label>
                </div>
                @error('name_source')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            @if ($showAgentSelect)
                <div class="form-group">
                    <label class="form-label" for="assigned_user_id">مشاور مسئول رکورد ماندگار</label>
                    <select class="form-input form-select @error('assigned_user_id') is-invalid @enderror" id="assigned_user_id" name="assigned_user_id">
                        <option value="keep" @selected(old('assigned_user_id', 'keep') === 'keep')>بدون تغییر (مشاور رکورد ماندگار)</option>
                        <option value="none" @selected(old('assigned_user_id') === 'none')>بدون مشاور</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected((string) old('assigned_user_id') === (string) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint">فقط مدیر آژانس می‌تواند مشاور مسئول را تعیین کند.</p>
                    @error('assigned_user_id')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="merge-note">
                <x-icon name="info" :size="16" />
                <span>نوع مشتری جمع می‌شود (مالک + متقاضی = هر دو) و یادداشت‌های هر دو رکورد با خط خالی به هم می‌پیوندند. ملک‌ها، تقاضاها و پیگیری‌های هر دو رکورد روی رکورد ماندگار می‌مانند.</span>
            </div>
        </fieldset>

        <div class="form-group">
            <label class="checkbox" for="confirm">
                <input type="checkbox" name="confirm" id="confirm" value="1" @checked(old('confirm')) required>
                <span>تأیید می‌کنم رکورد بازنده به آرشیو منتقل شود و دیگر لازم نیست.</span>
            </label>
            @error('confirm')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('customers.show', $customer) }}">
                <x-icon name="close" :size="16" />
                انصراف
            </a>
            <button class="btn btn--primary" type="submit" @disabled($candidates->isEmpty())>
                <x-icon name="check" :size="16" />
                ادغام و آرشیو رکورد بازنده
            </button>
        </div>
    </form>

    @include('partials.confirm-dialog')
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/customers.js') }}" defer></script>
@endpush
