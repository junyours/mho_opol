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
     Schema::create('notifications', function (Blueprint $table) {
    $table->id('notification_id');

    $table->unsignedBigInteger('user_id');
    $table->foreign('user_id')
        ->references('user_id')
        ->on('users')
        ->cascadeOnDelete();

    $table->enum('type', [
        'appointment',
        'queue',
        'payment',
        'medical_record',
        'system',
        'lab',
        'inventory',
        'message',
    ]);

    $table->text('title');
    $table->longText('message');

    $table->unsignedBigInteger('reference_id')->nullable();

    $table->enum('reference_table', [
        'appointments',
        'queues',
        'payments',
        'medical_backgrounds',
        'patient_verifications',
        'users',
        'lab_requests',
        'transactions',
        'inventory'
    ])->nullable();

    $table->timestamp('read_at')->nullable();

    $table->index(['user_id', 'read_at']);

    $table->softDeletes();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
