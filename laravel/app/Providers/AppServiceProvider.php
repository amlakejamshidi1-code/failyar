<?php

namespace App\Providers;

use App\Sms\FakeSender;
use App\Sms\SmsManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // FakeSender باید یکی باشد: آزمون همان نمونه‌ای را می‌خواند که
        // سرویس پیامک در آن نوشته است. اگر هر بار نمونهٔ تازه ساخته شود،
        // آزمون همیشه «کدی ارسال نشد» می‌بیند.
        $this->app->singleton(FakeSender::class);

        $this->app->singleton(SmsManager::class, fn ($app) => new SmsManager(
            $app->make(FakeSender::class),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
