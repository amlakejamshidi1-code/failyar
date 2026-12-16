<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * صفحهٔ عمومی محصول در `/`.
 *
 * کاربر واردشده به داشبورد می‌رود؛ مهمان صفحهٔ معرفی را می‌بیند. پیش از این،
 * `/` مستقیم به `/dashboard` ریدایرکت می‌کرد و هیچ صفحهٔ عمومی‌ای وجود نداشت.
 */
class LandingController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('dashboard');
        }

        return view('landing');
    }
}
