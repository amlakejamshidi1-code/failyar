<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * کدهای یکبارمصرف پیامکی — TASK-016 فاز B.
 *
 * چرا جدول جدا و نه `password_reset_tokens`: ورود با کد و بازیابی رمز دو
 * جریان مختلف‌اند. اگر یکی شوند، کد ورود می‌تواند رمز را عوض کند — یک
 * نقص امنیتی. ستون `purpose` همان جدایی را نگه می‌دارد.
 *
 * کد خام هرگز ذخیره نمی‌شود؛ فقط هش. اگر دیتابیس لو برود، کدها بی‌مصرف‌اند.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 11);
            $table->string('code_hash');
            $table->string('purpose', 20)->default('login');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip', 45)->nullable();

            // updated_at لازم نیست: ردیف یا مصرف می‌شود یا منقضی؛ ویرایش محتوایی ندارد.
            $table->timestamp('created_at')->nullable();

            // شمارش سقف‌ها: سه کد در ۱۵ دقیقه برای هر شماره، و سقف روزانهٔ کل.
            $table->index(['phone', 'purpose', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
    }
};
