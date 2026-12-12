<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * پیگیری‌های تماس/پیام/جلسه/یادداشت (TASK-011).
     *
     * هر رکورد متعلق به یک آژانس است و می‌تواند به مشتری، تقاضا یا ملک
     * متصل شود. حذف نرم ندارد؛ حذف سخت با تأیید در رابط انجام می‌شود.
     */
    public function up(): void
    {
        Schema::create('follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agency_id')->constrained('agencies')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('demand_id')->nullable()->constrained('demands')->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->timestamp('due_at');
            $table->text('result')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['agency_id', 'due_at']);
            $table->index(['agency_id', 'completed_at']);
            $table->index(['agency_id', 'assigned_user_id']);
            $table->index(['agency_id', 'customer_id']);
            $table->index(['agency_id', 'demand_id']);
            $table->index(['agency_id', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
