<?php

use App\Http\Controllers\Account\LogoutOtherDevicesController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerMergeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandController;
use App\Http\Controllers\DemandMatchingController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MatchingOverviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PropertyArchiveController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyImageController;
use App\Http\Controllers\PropertyImagePendingController;
use App\Http\Controllers\PropertyMatchingController;
use App\Http\Controllers\Settings\AgencyController;
use App\Http\Controllers\Settings\AmenityController;
use App\Http\Controllers\Settings\TagController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

// صفحهٔ عمومی محصول. کاربر واردشده در کنترلر به داشبورد می‌رود.
Route::get('/', LandingController::class)->name('landing');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('login.store');

    // ورود با کد یکبارمصرف پیامکی. سقف واقعی در OtpService است و روی
    // ردیف‌های دیتابیس شمرده می‌شود؛ throttle اینجا فقط جلوی سیل درخواست
    // را می‌گیرد و جای سقف کسب‌وکار را نمی‌گیرد.
    Route::post('/login/otp', [OtpLoginController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('login.otp.send');
    Route::post('/login/otp/verify', [OtpLoginController::class, 'verify'])
        ->middleware('throttle:20,1')
        ->name('login.otp.verify');

    // بازیابی رمز عبور با کد پیامکی — TASK-016 فاز C. کد با هدف
    // password_reset ساخته و سنجیده می‌شود، پس کد ورود در این مسیر معتبر
    // نیست و برعکس.
    Route::get('/forgot-password', [PasswordResetController::class, 'showRequestForm'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendCode'])
        ->middleware('throttle:60,1')
        ->name('password.send');
    Route::post('/forgot-password/verify', [PasswordResetController::class, 'verify'])
        ->middleware('throttle:20,1')
        ->name('password.verify');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:20,1')
        ->name('password.update');
});

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // مرکز اعلان درون‌برنامه‌ای (TASK-023). هر پاسخ فقط اعلان‌های
    // کاربر جاری را برمی‌گرداند؛ اعلان آژانس دیگر ۴۰۴ می‌شود.
    Route::prefix('notifications')->name('notifications.')->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/latest', [NotificationController::class, 'latest'])->name('latest');
        Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::patch('/{notification}/read', [NotificationController::class, 'read'])
            ->whereNumber('notification')
            ->name('read');
    });

    // آپلود موقت تصاویر پیش از ذخیرهٔ فرم ملک.
    Route::post('/properties/images/pending', [PropertyImagePendingController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('properties.images.pending.store');
    Route::get('/properties/images/pending/{token}', [PropertyImagePendingController::class, 'show'])
        ->name('properties.images.pending.show');
    Route::delete('/properties/images/pending/{token}', [PropertyImagePendingController::class, 'destroy'])
        ->name('properties.images.pending.destroy');

    // سرو تصاویر ذخیره‌شده از دیسک خصوصی با بررسی دسترسی.
    Route::get('/properties/{property}/images/{image}', [PropertyImageController::class, 'show'])
        ->name('properties.images.show');
    Route::get('/properties/{property}/images/{image}/thumb', [PropertyImageController::class, 'thumb'])
        ->name('properties.images.thumb');

    Route::resource('properties', PropertyController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
        ->parameters(['properties' => 'property']);

    // تطبیق معکوس: از ملک به تقاضاهای سازگار (TASK-019).
    Route::get('/properties/{property}/matching', [PropertyMatchingController::class, 'show'])
        ->name('properties.matching');

    Route::patch('/properties/{property}/archive', [PropertyArchiveController::class, 'archive'])
        ->name('properties.archive');
    Route::patch('/properties/{property}/restore', [PropertyArchiveController::class, 'restore'])
        ->name('properties.restore');

    // تنظیمات امکانات و برچسب‌ها — فقط مدیر آژانس (Policy در کنترلر).
    Route::prefix('settings')->name('settings.')->group(function (): void {
        // اطلاعات آژانس و اعضای آن — فقط مدیر آژانس (Policy در کنترلر).
        Route::get('/agency', [AgencyController::class, 'edit'])->name('agency.edit');
        Route::put('/agency', [AgencyController::class, 'update'])->name('agency.update');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

        Route::resource('amenities', AmenityController::class)->except(['show']);
        Route::patch('/amenities/{amenity}/toggle', [AmenityController::class, 'toggle'])
            ->name('amenities.toggle');
        Route::post('/amenities/reorder', [AmenityController::class, 'reorder'])
            ->name('amenities.reorder');
        Route::post('/amenities/sort', [AmenityController::class, 'sort'])
            ->name('amenities.sort');

        Route::resource('tags', TagController::class)->except(['show']);
        Route::patch('/tags/{tag}/toggle', [TagController::class, 'toggle'])
            ->name('tags.toggle');
        Route::post('/tags/reorder', [TagController::class, 'reorder'])
            ->name('tags.reorder');
        Route::post('/tags/sort', [TagController::class, 'sort'])
            ->name('tags.sort');
    });

    // مشتریان
    Route::get('/customers/check-phone', [CustomerController::class, 'checkPhone'])
        ->name('customers.check-phone');

    Route::resource('customers', CustomerController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->parameters(['customers' => 'customer']);

    // ادغام کامل دو مشتری فعال با شماره‌های متفاوت (TASK-018، تصمیم ۵۵).
    Route::get('/customers/{customer}/merge', [CustomerMergeController::class, 'create'])
        ->name('customers.merge.create');
    Route::post('/customers/{customer}/merge', [CustomerMergeController::class, 'store'])
        ->name('customers.merge.store');

    // بازگردانی مشتری آرشیوشده؛ withTrashed تا binding رکورد حذف‌شده را پیدا کند.
    Route::patch('/customers/{customer}/restore', [CustomerController::class, 'restore'])
        ->withTrashed()
        ->name('customers.restore');

    // تقاضاها و تطبیق ساده
    Route::prefix('demands')->name('demands.')->group(function (): void {
        Route::get('/', [DemandController::class, 'index'])->name('index');
        Route::get('/create', [DemandController::class, 'create'])->name('create');
        Route::post('/', [DemandController::class, 'store'])->name('store');
        Route::get('/{demand}/edit', [DemandController::class, 'edit'])->name('edit');
        Route::put('/{demand}', [DemandController::class, 'update'])->name('update');
        Route::patch('/{demand}/close', [DemandController::class, 'close'])->name('close');
        Route::patch('/{demand}/reopen', [DemandController::class, 'reopen'])->name('reopen');
        Route::patch('/{demand}/close-reason', [DemandController::class, 'closeReason'])->name('close-reason');
        Route::delete('/{demand}', [DemandController::class, 'destroy'])->name('destroy');

        // بازگردانی تقاضای حذف‌شده؛ withTrashed تا binding رکورد آرشیوشده را پیدا کند.
        Route::patch('/{demand}/restore', [DemandController::class, 'restore'])
            ->withTrashed()
            ->name('restore');

        Route::get('/{demand}/matching', [DemandMatchingController::class, 'show'])->name('matching');
        Route::post('/{demand}/matching/{property}', [DemandMatchingController::class, 'connect'])
            ->name('matching.connect');
        Route::delete('/{demand}/matching/{property}', [DemandMatchingController::class, 'disconnect'])
            ->name('matching.disconnect');
    });

    // تقویم و پیگیری‌ها
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

    Route::prefix('follow-ups')->name('follow-ups.')->group(function (): void {
        Route::get('/create', [FollowUpController::class, 'create'])->name('create');
        Route::post('/', [FollowUpController::class, 'store'])->name('store');
        Route::get('/{follow_up}/edit', [FollowUpController::class, 'edit'])->name('edit');
        Route::put('/{follow_up}', [FollowUpController::class, 'update'])->name('update');
        Route::patch('/{follow_up}/complete', [FollowUpController::class, 'complete'])->name('complete');
        Route::patch('/{follow_up}/reopen', [FollowUpController::class, 'reopen'])->name('reopen');
        Route::delete('/{follow_up}', [FollowUpController::class, 'destroy'])->name('destroy');
    });

    Route::get('/matching', MatchingOverviewController::class)->name('matching.index');

    // تغییر رمز عبور
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update');

    // بیرون‌کردن همهٔ دستگاه‌ها — با تأیید رمز فعلی.
    Route::post('/account/logout-other-devices', LogoutOtherDevicesController::class)
        ->name('account.logout-other-devices');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
