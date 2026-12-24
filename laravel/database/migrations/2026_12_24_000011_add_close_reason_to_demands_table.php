<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * دلیل بستن تقاضا (TASK-022).
 *
 * دو ستون nullable و غیرمخرب: تقاضاهای بسته‌شدهٔ موجود مقدار NULL می‌گیرند و
 * هیچ داده‌ای تغییر یا حذف نمی‌شود. بدون ایندکس، چون فیلتر/گزارش بر اساس
 * دلیل در این وظیفه تعریف نشده است.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->string('close_reason', 30)->nullable()->after('status');
            $table->text('close_note')->nullable()->after('close_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('demands', function (Blueprint $table) {
            $table->dropColumn(['close_reason', 'close_note']);
        });
    }
};
