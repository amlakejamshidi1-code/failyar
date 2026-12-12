<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained('agencies')->restrictOnDelete();

            // کلید خارجی مشتری در وظیفهٔ ماژول مشتریان اضافه می‌شود؛ تا آن زمان
            // مالک به‌صورت متن روی خود ملک نگهداری می‌شود.
            $table->unsignedBigInteger('owner_customer_id')->nullable()->index();

            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 20);
            $table->string('title');
            $table->string('listing_section', 30);
            $table->string('property_type', 30);
            $table->string('deal_type', 20);
            $table->unsignedBigInteger('sale_price')->nullable();
            $table->unsignedBigInteger('deposit_amount')->nullable();
            $table->unsignedBigInteger('monthly_rent')->nullable();
            $table->decimal('area_sqm', 8, 2);
            $table->unsignedTinyInteger('rooms')->nullable();
            $table->unsignedSmallInteger('floor')->nullable();
            $table->unsignedSmallInteger('total_floors')->nullable();
            $table->unsignedSmallInteger('build_year')->nullable();
            $table->string('area_name', 100);
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->string('owner_name');
            $table->string('owner_phone', 20);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['agency_id', 'code']);
            $table->index(['agency_id', 'status']);
            $table->index(['agency_id', 'listing_section']);
            $table->index(['agency_id', 'deal_type']);
            $table->index(['agency_id', 'assigned_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
