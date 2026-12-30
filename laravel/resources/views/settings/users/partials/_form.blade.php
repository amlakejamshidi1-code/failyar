@php
    $isEdit = isset($user);
    $selectedRole = old('role', $user->role ?? 'agent');
    $selectedScope = old('access_scope', ($isEdit && $user->isManager()) ? 'agency' : ($user->access_scope ?? 'own'));
    $selectedStatus = old('status', $user->status ?? 'active');
    $isSelf = $isEdit && $user->id === auth()->id();
@endphp

<form
    class="settings-form"
    method="POST"
    action="{{ $isEdit ? route('settings.users.update', $user) : route('settings.users.store') }}"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="form-alert" role="alert">
            <x-icon name="alert-circle" :size="20" />
            <span>لطفاً خطاهای مشخص‌شده را برطرف کنید.</span>
        </div>
    @endif

    <div class="form-group">
        <label class="form-label" for="name">نام کاربر <span class="form-label__required" aria-hidden="true">*</span></label>
        <input
            class="form-input @error('name') is-invalid @enderror"
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $user->name ?? '') }}"
            maxlength="255"
            required
            autofocus
            autocomplete="name"
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
        >
        @error('name')
            <p class="form-error" id="name-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="phone">شمارهٔ موبایل (نام کاربری) <span class="form-label__required" aria-hidden="true">*</span></label>
        <input
            class="form-input ltr @error('phone') is-invalid @enderror"
            id="phone"
            name="phone"
            type="text"
            inputmode="tel"
            value="{{ old('phone', $user->phone ?? '') }}"
            maxlength="20"
            required
            autocomplete="tel"
            @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
        >
        @error('phone')
            <p class="form-error" id="phone-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="role">نقش <span class="form-label__required" aria-hidden="true">*</span></label>
        <select
            class="form-input form-select @error('role') is-invalid @enderror"
            id="role"
            name="role"
            required
            @disabled($isSelf)
        >
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected($selectedRole === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($isSelf)
            <input type="hidden" name="role" value="{{ $selectedRole }}">
            <p class="form-hint">نقش خودتان را نمی‌توانید تغییر دهید.</p>
        @endif
        @error('role')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="access_scope">دامنهٔ دسترسی</label>
        <select
            class="form-input form-select @error('access_scope') is-invalid @enderror"
            id="access_scope"
            name="access_scope"
            @disabled($isSelf)
        >
            @foreach ($scopes as $value => $label)
                <option value="{{ $value }}" @selected($selectedScope === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($isSelf)
            <input type="hidden" name="access_scope" value="{{ $selectedScope }}">
            <p class="form-hint">دامنهٔ دسترسی خودتان را نمی‌توانید تغییر دهید.</p>
        @else
            <p class="form-hint">مدیر آژانس همیشه به همهٔ رکوردهای آژانس دسترسی دارد.</p>
        @endif
        @error('access_scope')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="password">
            رمز عبور
            @unless ($isEdit)
                <span class="form-label__required" aria-hidden="true">*</span>
            @endunless
        </label>
        <input
            class="form-input ltr @error('password') is-invalid @enderror"
            id="password"
            name="password"
            type="password"
            @unless ($isEdit) required @endunless
            autocomplete="new-password"
            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
        >
        @if ($isEdit)
            <p class="form-hint">برای تغییر رمز، مقدار تازه را وارد کنید؛ در غیر این صورت خالی بگذارید.</p>
        @endif
        @error('password')
            <p class="form-error" id="password-error">{{ $message }}</p>
        @enderror
    </div>

    @if ($isEdit)
        <div class="form-group">
            <label class="form-label" for="status">وضعیت حساب <span class="form-label__required" aria-hidden="true">*</span></label>
            <select
                class="form-input form-select @error('status') is-invalid @enderror"
                id="status"
                name="status"
                required
                @disabled($isSelf)
            >
                <option value="active" @selected($selectedStatus === 'active')>فعال</option>
                <option value="inactive" @selected($selectedStatus === 'inactive')>غیرفعال</option>
            </select>
            @if ($isSelf)
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
                <p class="form-hint">حساب خودتان را نمی‌توانید غیرفعال کنید.</p>
            @endif
            @error('status')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="form-actions">
        <a class="btn btn--secondary" href="{{ route('settings.users.index') }}">انصراف</a>
        <button class="btn btn--primary" type="submit">ذخیرهٔ تغییرات</button>
    </div>
</form>
