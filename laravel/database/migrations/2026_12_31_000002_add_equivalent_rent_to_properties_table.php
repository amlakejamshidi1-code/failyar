<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Snapshot اجارهٔ معادل و نرخ به‌کاررفته روی خود ملک؛ تغییر نرخ
        // بعدی فایل‌های قدیمی را بی‌صدا تغییر نمی‌دهد (تصمیم ۶۴).
        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedBigInteger('equivalent_rent')->nullable()->after('monthly_rent');
            $table->decimal('equivalent_rent_rate', 5, 2)->nullable()->after('equivalent_rent');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['equivalent_rent', 'equivalent_rent_rate']);
        });
    }
};
