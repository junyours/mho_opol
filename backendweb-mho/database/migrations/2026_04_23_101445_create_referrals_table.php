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
        Schema::create('referrals', function (Blueprint $table) {

    $table->id('referral_id');

    $table->unsignedBigInteger('appointment_id')->nullable();
    $table->unsignedBigInteger('patient_id')->nullable();

  
    $table->unsignedBigInteger('doctor_id')->nullable();

    $table->string('destination_hospital', 150);
    $table->string('destination_department', 150);
    $table->text('transfer_reason');

    $table->enum('urgency_level', ['routine', 'urgent', 'stat'])->default('routine');

    $table->timestamps();

    $table->index('appointment_id');
    $table->index('patient_id');
    $table->index('doctor_id');
    $table->index('urgency_level');

    $table->foreign('appointment_id')
        ->references('appointment_id')
        ->on('appointments')
        ->cascadeOnDelete();

    $table->foreign('patient_id')
        ->references('user_id')
        ->on('users')
        ->cascadeOnDelete();

 
    $table->foreign('doctor_id')
        ->references('user_id')
        ->on('users')
        ->nullOnDelete();

});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
