<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * شمارندهٔ کد فایل هر آژانس — تصمیم تأییدشدهٔ TASK-006.
 *
 * کد از ۱۰۰۱ شروع می‌شود تا حجم کل سیستم افشا نشود و شمارنده هرگز عقب نرود.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->unsignedInteger('property_code_seq')->default(1000)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropColumn('property_code_seq');
        });
    }
};
