<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    protected $table = 'inventory';
    protected $primaryKey = 'inventory_id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'item_name',
        'sku',
        'category',
        'quantity',
        'min_stock_level',
        'max_stock_level',
        'unit',
        'pack_size',
        'quantity_per_pack',
        'unit_cost',
        'selling_price',
        'description',
        'supplier',
        'expiry_date',
        'track_expiry',
        'location',
        'status',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity' => 'integer',
        'pack_size' => 'integer',
        'quantity_per_pack' => 'integer',
        'min_stock_level' => 'integer',
        'max_stock_level' => 'integer',
        'unit_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'track_expiry' => 'boolean',
    ];

    /** Days before expiry at which an item starts reporting as expiring soon. */
    public const EXPIRING_SOON_DAYS = 30;

    /**
     * Relationship to the transactions (Stock in, out, damage).
     * Points to the LabInventoryTransaction model.
     */
    public function transactions()
    {
        return $this->hasMany(LabInventoryTransaction::class, 'inventory_id', 'inventory_id');
    }

    /**
     * Total pieces on hand. `quantity` is counted in `unit` (e.g. boxes),
     * `pack_size` is the number of pieces inside one unit.
     */
    public function getTotalPiecesAttribute(): int
    {
        return (int) $this->quantity * max(1, (int) $this->pack_size);
    }

    /** Convert a number of units (boxes/packs) into pieces. */
    public function toPieces(int $units): int
    {
        return $units * max(1, (int) $this->pack_size);
    }

    /**
     * The item's stock status, in the priority order the views and the alerts
     * both rely on: out_of_stock > expired > expiring_soon > low_stock > in_stock.
     */
    public static function statusOf(self $item): string
    {
        if ((int) $item->quantity <= 0) {
            return 'out_of_stock';
        }

        if ($item->expiry_date) {
            $daysUntilExpiry = now()->startOfDay()
                ->diffInDays($item->expiry_date->copy()->startOfDay(), false);

            // Today or already past counts as expired, matching the calendar-date
            // comparison the inventory views use.
            if ($daysUntilExpiry <= 0) {
                return 'expired';
            }

            if ($daysUntilExpiry <= self::EXPIRING_SOON_DAYS) {
                return 'expiring_soon';
            }
        }

        if ((int) $item->quantity <= (int) $item->min_stock_level) {
            return 'low_stock';
        }

        return 'in_stock';
    }
}