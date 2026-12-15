<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * تغییر رمز عبور توسط خود کاربر.
 *
 * عمداً بیرون از گروه settings است: تنظیمات آژانس فقط برای مدیر باز است،
 * ولی هر نقشی باید بتواند رمز خودش را عوض کند.
 */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('account.password.edit');
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // cast «hashed» روی مدل، خودش رمز را هش می‌کند.
        $user->password = $request->validated('password');
        $user->save();

        // نشست تازه: شناسهٔ نشست قبلی باطل می‌شود تا کوکی دزدیده‌شده بی‌اثر شود.
        $request->session()->regenerate();
        Auth::guard('web')->login($user);

        return redirect()
            ->route('account.password.edit')
            ->with('status', 'رمز عبور تغییر کرد.');
    }
}
