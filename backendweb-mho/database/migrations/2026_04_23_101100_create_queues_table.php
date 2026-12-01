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
        Schema::create('queues', function (Blueprint $table) {
            $table->id('queue_id');

            $table->unsignedBigInteger('appointment_id');
            $table->foreign('appointment_id')->references('appointment_id')->on('appointments')->cascadeOnDelete();

             $table->unsignedBigInteger('appointment_service_id')->nullable();
             $table->foreign('appointment_service_id')->references('id')->on('appointment_services')->nullOnDelete();

            $table->enum('queue_type', ['consultation','laboratory']);
            $table->integer('queue_number')->nullable();
            $table->string('queue_code', 20)->nullable()->unique();
            $table->dateTime('queue_datetime')->nullable();
            $table->enum('status', ['waiting', 'serving', 'awaiting_payment', 'done', 'cancelled','no_show','skipped','on_hold','un_queued'])->default('waiting');
            // Why a patient was put on hold or skipped - shown on the staff
            // queues and on the public display boards.
            $table->string('remarks', 255)->nullable();

            $table->integer('priority_level')->default(5);
            $table->unsignedInteger('skip_count')->default(0);
            $table->unsignedInteger('skip_turns_remaining')->default(0);

            $table->softDeletes();
            $table->timestamps();

            $table->index('appointment_id');
            $table->index(['queue_datetime', 'status', 'appointment_id'], 'queues_subquery_idx');
            $table->index('queue_type');
            $table->index('appointment_service_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queues');
    }
};
