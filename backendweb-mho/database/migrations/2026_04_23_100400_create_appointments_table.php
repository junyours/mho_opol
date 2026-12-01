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
        Schema::create('appointments', function (Blueprint $table) {
            $table->id('appointment_id');

            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('doctor_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('patient_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('doctor_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();

            $table->dateTime('appointment_datetime')->nullable();
            $table->enum('appointment_type', ['walk_in', 'scheduled']);
            $table->enum('status', ['pending', 'confirmed', 'awaiting_payment' ,  'completed', 'cancelled', 'no_show'])->default('pending');

            $table->text('reason_for_visit')->nullable();
            $table->string('reason_for_visit_hash', 64)->nullable()->index();
            $table->integer('priority_level')->default(5);
            $table->dateTime('check_in_time')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->index('patient_id');
            $table->index('doctor_id');
            $table->index('appointment_datetime', 'idx_appointments_datetime');
            $table->index(['doctor_id', 'appointment_datetime'], 'idx_appointments_doctor_datetime');
            $table->index(['patient_id', 'appointment_type', 'appointment_datetime'], 'idx_appointments_patient_type_datetime');
            $table->index('status');
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
