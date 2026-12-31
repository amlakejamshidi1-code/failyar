<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // تغییر نرخ تبدیل ودیعه به اجارهٔ معادل: هر تغییر با مقدار قبلی،
        // مقدار جدید، کاربر تغییردهنده و تاریخ ثبت می‌شود (تصمیم ۶۴).
        Schema::create('agency_rate_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained('agencies')->cascadeOnDelete();
            $table->foreignId('changed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('old_rate', 5, 2)->nullable();
            $table->decimal('new_rate', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_rate_changes');
    }
};
