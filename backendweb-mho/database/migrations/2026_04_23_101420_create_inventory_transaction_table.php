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
        Schema::create('inventory_transactions', function (Blueprint $table) {

            $table->id('inventory_transaction_id');

            $table->unsignedBigInteger('inventory_id');
            $table->unsignedBigInteger('user_id');

            $table->enum('type', [
                'in',
                'out',
                'adjustment',
                'damaged',
                'expired',
                'donation'
            ]);

            $table->integer('quantity');
            $table->integer('previous_quantity');
            $table->integer('new_quantity');

            // Pieces taken from a pack. quantity (boxes) can be 0 when the pieces
            // come from an already-open pack, so the pieces are recorded here.
            $table->unsignedInteger('pieces_used')->nullable();
            // quantity_per_pack of the item before and after this movement.
            $table->unsignedInteger('pack_before')->nullable();
            $table->unsignedInteger('pack_after')->nullable();
            $table->text('reason')->nullable();
            $table->string('reference_number')->nullable();
            $table->string('damaged_image')->nullable();

            // Admin correction of a recorded movement. The original figures are kept so
            // the audit trail still shows what was first recorded.
            $table->unsignedBigInteger('overridden_by')->nullable();
            $table->timestamp('overridden_at')->nullable();
            $table->text('override_notes')->nullable();

            $table->integer('original_quantity')->nullable();
            $table->integer('original_previous_quantity')->nullable();
            $table->integer('original_new_quantity')->nullable();

            $table->timestamps();

            $table->index('inventory_id');
            $table->index('user_id');
            $table->index('type');
            $table->index('overridden_by');

            $table->foreign('inventory_id')
                ->references('inventory_id')
                ->on('inventory')
                ->cascadeOnDelete();

            $table->foreign('user_id')
                ->references('user_id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('overridden_by')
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
        Schema::dropIfExists('inventory_transactions');
    }
};