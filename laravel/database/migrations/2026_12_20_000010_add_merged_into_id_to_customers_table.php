<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نشانهٔ «ادغام‌شده» برای رکورد بازندهٔ ادغام مشتری (TASK-018).
 *
 * ستون nullable و غیرمخرب است: رکوردهای موجود مقدار NULL می‌گیرند و
 * هیچ داده‌ای تغییر یا حذف نمی‌شود. `nullOnDelete` یعنی حذف دائمی رکورد
 * ماندگار (فقط با ابزار مدیر) نشانه را پاک می‌کند، نه خود رکورد بازنده را.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('merged_into_id')
                ->nullable()
                ->after('assigned_user_id')
                ->constrained('customers')
                ->nullOnDelete();

            $table->index(['agency_id', 'merged_into_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['agency_id', 'merged_into_id']);
            $table->dropConstrainedForeignId('merged_into_id');
        });
    }
};
