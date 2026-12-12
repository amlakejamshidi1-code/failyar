<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('demands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained('agencies')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('listing_section', 50);
            $table->string('deal_type', 20); // sale, rent
            $table->string('property_type', 50)->nullable();

            // فروش: قیمت ملک — رهن: ودیعه
            $table->unsignedBigInteger('min_price')->nullable();
            $table->unsignedBigInteger('max_price')->nullable();

            // فقط رهن: اجارهٔ ماهانهٔ موردنظر
            $table->unsignedBigInteger('min_rent')->nullable();
            $table->unsignedBigInteger('max_rent')->nullable();

            $table->decimal('min_area_sqm', 8, 2)->nullable();
            $table->decimal('max_area_sqm', 8, 2)->nullable();

            $table->string('area_name', 255)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active'); // active, closed
            $table->timestamps();
            $table->softDeletes();

            $table->index(['agency_id', 'status']);
            $table->index(['agency_id', 'customer_id']);
            $table->index(['agency_id', 'listing_section', 'deal_type']);
            $table->index(['agency_id', 'assigned_user_id']);
            $table->index(['agency_id', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demands');
    }
};
