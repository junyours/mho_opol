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
        Schema::create('treasury_records', function (Blueprint $table) {
            $table->id('treasury_id');

            $table->unsignedBigInteger('recorded_by');
            $table->foreign('recorded_by')->references('user_id')->on('users')->restrictOnDelete();

            $table->date('record_date');

            $table->unsignedInteger('total_patients_handled')->default(0);
            $table->unsignedInteger('total_services_covered')->default(0);
            $table->decimal('total_income', 10, 2)->default(0);
            $table->decimal('cash_on_hand', 10, 2)->default(0);
            $table->decimal('difference', 10, 2)->default(0);

            $table->enum('status', ['matched','mismatched','invalidated'])->default('mismatched');

      
            $table->unsignedBigInteger('overridden_by')->nullable();
            $table->foreign('overridden_by')->references('user_id')->on('users')->nullOnDelete();
            $table->unsignedInteger('override_total_patients_handled')->nullable();
            $table->unsignedInteger('override_total_services_covered')->nullable();
            $table->decimal('override_total_income', 10, 2)->nullable();
            $table->decimal('override_cash_on_hand', 10, 2)->nullable();
            $table->text('override_notes')->nullable();
            $table->dateTime('overridden_at')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->index('record_date');
            $table->index('recorded_by');
            $table->unique(['record_date', 'deleted_at'], 'treasury_records_date_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('treasury_records');
    }
};
