<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabInventoryTransaction extends Model
{
    protected $table = 'inventory_transactions';
    protected $primaryKey = 'inventory_transaction_id';

    protected $fillable = [
        'inventory_id',
        'user_id',
        'type',
        'quantity',
        'previous_quantity',
        'new_quantity',
        'pieces_used',
        'pack_before',
        'pack_after',
        'reason',
        'reference_number',
        'damaged_image',
        'overridden_by',
        'overridden_at',
        'override_notes',
        'original_quantity',
        'original_previous_quantity',
        'original_new_quantity',
    ];

    protected $casts = [
        'quantity'                    => 'integer',
        'previous_quantity'           => 'integer',
        'new_quantity'                => 'integer',
        'pieces_used'                 => 'integer',
        'pack_before'                 => 'integer',
        'pack_after'                  => 'integer',
        'overridden_at'               => 'datetime',
        'original_quantity'           => 'integer',
        'original_previous_quantity'  => 'integer',
        'original_new_quantity'       => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_id', 'inventory_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function overrider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by', 'user_id');
    }
}