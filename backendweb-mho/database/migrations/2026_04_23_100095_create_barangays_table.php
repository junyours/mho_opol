<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  
    public function up(): void
    {
        Schema::create('barangays', function (Blueprint $table) {
            $table->id('barangay_id');

            $table->string('barangay_code', 20)->unique();

            $table->string('barangay_name');

            $table->boolean('is_official')->default(false);

            $table->timestamps();

            $table->index('barangay_name', 'idx_barangays_name');
            $table->index('is_official', 'idx_barangays_official');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangays');
    }
};
