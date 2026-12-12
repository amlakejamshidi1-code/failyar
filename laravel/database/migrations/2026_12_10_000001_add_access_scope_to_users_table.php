<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * دامنهٔ دسترسی مشاور — تصمیم ۱۰ و تصمیم تأییدشدهٔ TASK-006.
 *
 * own: فقط رکوردهای تخصیص‌یافته به خود؛ agency: همهٔ رکوردهای آژانس.
 * مدیر آژانس همیشه دسترسی agency دارد و این ستون برای او اثری ندارد.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('access_scope', 20)->default('own')->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('access_scope');
        });
    }
};
