<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds dated stock movements for the items created by InventorySeeder so the
 * "Movement Date" filter (filter_by=transactions) has data.
 *
 * EVERY day from $startDate up to today gets at least one transaction.
 *
 * Run AFTER InventorySeeder:
 *   php artisan db:seed --class=InventorySeeder
 *   php artisan db:seed --class=InventoryTransactionSeeder
 *
 * Stock logic: the item's CURRENT quantity (e.g. 500 from InventorySeeder) is
 * assumed to be the stock already on hand. Each day shows stock being TAKEN
 * (out / damaged) in the transaction history, and the same total is DEDUCTED
 * from the item's quantity AND quantity per pack in the inventory table. There is no
 * "Initial delivery" transaction.
 *
 * NOTE: because the inventory quantity is deducted, re-running this seeder
 * alone would start from the already-reduced quantity. To start fresh, re-run
 * InventorySeeder first, then this seeder.
 */
class InventoryTransactionSeeder extends Seeder
{
    // CHANGE if your tables are named differently.
    private string $itemsTable = 'inventory';
    private string $txTable    = 'inventory_transactions';

    // The JS sends 'damaged'; the Blade header comment says 'damage'.
    // Use the value your enum / validation accepts.
    private string $damageType = 'damaged';

    // Type used for stock that was taken out. CHANGE if your enum uses another value.
    private string $outType = 'out';

    // Column of the items table shown as "Quantity per pack". CHANGE if it is named differently.
    private string $packColumn = 'quantity_per_pack';

    // Data starts on this date and runs up to today. Every day in between gets a transaction.
    private string $startDate = '2026-11-01';

    // Number of days from $startDate up to today (calculated in run()).
    private int $days = 0;

    // Running counter used for reference numbers and transaction times (no random functions needed).
    private int $seq = 0;

    // The transactions table requires a user_id. Put a specific user id here,
    // or leave null to use the first user in the users table.
    private ?int $userId = null;

    // true = delete the existing transactions of these items first, so the
    // seeder can be re-run and old test data does not mix with the new data.
    private bool $reset = true;

    public function run(): void
    {
        if (! Schema::hasTable($this->txTable)) {
            $this->command?->warn("Table '{$this->txTable}' not found. Change \$txTable in this seeder.");
            return;
        }

        $pk    = $this->primaryKey($this->itemsTable);
        $today = Carbon::today();
        $start = Carbon::parse($this->startDate)->startOfDay();

        if ($start->isFuture()) {
            $this->command?->warn("startDate {$this->startDate} is in the future. Change \$startDate in this seeder.");
            return;
        }

        $this->days = (int) $start->diffInDays($today) + 1;
        $items = DB::table($this->itemsTable)->orderBy($pk)->get()->values();
        $count = $items->count();

        if ($count === 0) {
            $this->command?->warn("No rows in '{$this->itemsTable}'. Run InventorySeeder first.");
            return;
        }

        // user_id is required by the transactions table.
        if ($this->userId === null && Schema::hasColumn($this->txTable, 'user_id')) {
            $userPk       = $this->primaryKey('users');
            $this->userId = DB::table('users')->orderBy($userPk)->value($userPk);

            if ($this->userId === null) {
                $this->command?->warn("No users found. Create a user first, or set \$userId in this seeder.");
                return;
            }
        }

        // Stop early with a clear message if the table needs columns this seeder does not fill.
        $missing = $this->missingRequiredColumns([
            'inventory_id', 'type', 'quantity', 'reference_number', 'reason',
            'transaction_date', 'user_id', 'previous_quantity', 'new_quantity',
            'created_at', 'updated_at',
        ]);
        if (! empty($missing)) {
            $this->command?->error("'{$this->txTable}' also requires: " . implode(', ', $missing) . '. Add them to addTx() in this seeder.');
            return;
        }

        if ($this->reset) {
            DB::table($this->txTable)->whereIn('inventory_id', $items->pluck($pk))->delete();
        }

        // Plan: one movement per day, rotating through the items.
        // Every 7th day is a damage report, the other days are stock taken out.
        $plan = [];
        for ($d = 0; $d < $this->days; $d++) {
            $i = $d % $count;
            $plan[$i][] = ($d % 7 === 3)
                ? [$this->damageType, 1 + ($d % 3), $d, 'Damage report - Broken / Damaged Packaging']
                : [$this->outType, 5 + ($d % 6) * 5, $d, 'Stock taken out'];
        }

        foreach ($items as $index => $item) {
            $id    = $item->{$pk};
            $moves = $plan[$index] ?? [];

            // ASSUMPTION: the item's current quantity is the stock already on hand.
            $running = (int) $item->quantity;

            // "Quantity per pack" is deducted by the same amount that was taken.
            $packCol = $this->packColumn;
            $hasPack = Schema::hasColumn($this->itemsTable, $packCol);
            $pack    = $hasPack ? (int) $item->{$packCol} : 0;

            // Every item is received on the start date.
            $received = $start->copy();

            // The page shows "date received" from the item's created_at.
            $dates = ['created_at' => $received->copy()->setTime(7, 0)];
            if (Schema::hasColumn($this->itemsTable, 'date_received')) {
                $dates['date_received'] = $received->toDateString();
            }

            // Oldest first, so previous_quantity / new_quantity follow the real running stock.
            usort($moves, fn ($x, $y) => $y[2] <=> $x[2]);

            foreach ($moves as [$type, $qty, $daysAgo, $reason]) {
                // Stock taken can never be more than what is on hand.
                $qty = min($qty, $running);
                if ($qty <= 0) {
                    continue;
                }

                $new = $running - $qty;
                $this->addTx($id, $type, $qty, $today->copy()->subDays($daysAgo), $reason, $running, $new);
                $running = $new;
                $pack    = max(0, $pack - $qty);
            }

            // The stock taken out is also deducted from the original inventory quantity.
            $dates['quantity'] = $running;
            if ($hasPack) {
                $dates[$packCol] = $pack;
            } else {
                $this->command?->warn("Column '{$packCol}' not found in '{$this->itemsTable}'. Change \$packColumn in this seeder.");
            }
            DB::table($this->itemsTable)->where($pk, $id)->update($dates);
        }
    }

    // Finds the real primary key column of the items table (id, item_id, inventory_id, ...).
    private function primaryKey(string $table): string
    {
        $keys = DB::select("SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'");
        if (! empty($keys)) {
            return $keys[0]->Column_name;
        }

        $cols = Schema::getColumnListing($table);
        foreach (['id', 'item_id', 'inventory_id'] as $c) {
            if (in_array($c, $cols, true)) {
                return $c;
            }
        }

        throw new \RuntimeException("Cannot find the primary key of '{$table}'.");
    }

    // Columns that are NOT NULL, have no default and are not auto-generated.
    private function missingRequiredColumns(array $provided): array
    {
        $missing = [];
        foreach (DB::select("SHOW COLUMNS FROM `{$this->txTable}`") as $c) {
            $extra = strtolower((string) $c->Extra);
            $auto  = str_contains($extra, 'auto_increment') || str_contains($extra, 'generated');

            if ($c->Null === 'NO' && $c->Default === null && ! $auto && ! in_array($c->Field, $provided, true)) {
                $missing[] = $c->Field;
            }
        }

        return $missing;
    }

    private function addTx(int $itemId, string $type, int $qty, Carbon $date, ?string $reason, int $previous, int $new, ?int $hour = null): void
    {
        $this->seq++;
        $stamp = $date->copy()->setTime($hour ?? (8 + ($this->seq % 9)), ($this->seq * 7) % 60);
        if ($stamp->isFuture()) {
            $stamp = Carbon::now();
        }

        $row = [
            'inventory_id'      => $itemId,
            'user_id'           => $this->userId,
            'type'              => $type,
            'quantity'          => $qty,
            'previous_quantity' => $previous,
            'new_quantity'      => $new,
            'reference_number'  => $this->ref(),
            'reason'            => $reason,
            'transaction_date'  => $date->toDateString(),
            'created_at'        => $stamp,
            'updated_at'        => $stamp,
        ];

        // Keep only columns that exist, so a slightly different schema does not crash the seeder.
        $cols = array_flip(Schema::getColumnListing($this->txTable));
        DB::table($this->txTable)->insert(array_intersect_key($row, $cols));
    }

    private function ref(): string
    {
        $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $n     = 1000000 + ($this->seq * 7919) % 9000000;

        return 'REF-' . $n . $alpha[$this->seq % 26] . $alpha[intdiv($this->seq, 26) % 26];
    }
}