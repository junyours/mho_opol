<?php

namespace App\Http\LabControllers;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\LabInventoryTransaction;
use App\Models\LogEntry;
use App\Support\InventoryAlerts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LabInventoryTransactionController extends Controller
{
    /**
     * List transactions with optional filters:
     * ?search=&type=in|out|adjustment|damaged&from=YYYY-MM-DD&to=YYYY-MM-DD&page=
     */
    public function index(Request $request): JsonResponse
    {
        // Summary ignores the type filter so the cards always show all totals.
        $summaryBase = $this->applyFilters(LabInventoryTransaction::query(), $request, false);

        $summary = [
            'stock_in'    => (clone $summaryBase)->where('type', 'in')->sum('quantity'),
            'stock_out'   => (clone $summaryBase)->where('type', 'out')->sum('quantity'),
            'adjustments' => (clone $summaryBase)->where('type', 'adjustment')->count(),
            'damages'     => (clone $summaryBase)->where('type', 'damaged')->count(),
            'total'       => (clone $summaryBase)->count(),
        ];

        // pieces_used, pack_before and pack_after are plain columns, so they are
        // included automatically in every row returned by paginate().
        $transactions = $this->applyFilters(
                LabInventoryTransaction::with(['item', 'user', 'overrider']),
                $request,
                true
            )
            ->orderBy('created_at', $request->input('sort') === 'created_asc' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return response()->json([
            'summary'      => $summary,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Show a single transaction (with damage image URL and pack details).
     */
    public function show(LabInventoryTransaction $inventoryTransaction): JsonResponse
    {
        $inventoryTransaction->load(['item', 'user', 'overrider']);

        return response()->json([
            'transaction' => [
                'inventory_transaction_id' => $inventoryTransaction->inventory_transaction_id,
                'inventory_id'             => $inventoryTransaction->inventory_id,
                'type'                     => $inventoryTransaction->type,
                'quantity'                 => (int) $inventoryTransaction->quantity,
                'previous_quantity'        => (int) $inventoryTransaction->previous_quantity,
                'new_quantity'             => (int) $inventoryTransaction->new_quantity,
                'pieces_used'              => $inventoryTransaction->pieces_used !== null ? (int) $inventoryTransaction->pieces_used : null,
                'pack_before'              => $inventoryTransaction->pack_before !== null ? (int) $inventoryTransaction->pack_before : null,
                'pack_after'               => $inventoryTransaction->pack_after !== null ? (int) $inventoryTransaction->pack_after : null,
                'reason'                   => $inventoryTransaction->reason,
                'reference_number'         => $inventoryTransaction->reference_number,
                'damaged_image'            => $inventoryTransaction->damaged_image,
                'damaged_image_url'        => $inventoryTransaction->damaged_image
                    ? asset('storage/' . $inventoryTransaction->damaged_image)
                    : null,
                'created_at'               => $inventoryTransaction->created_at,
                'updated_at'               => $inventoryTransaction->updated_at,
                'item' => $inventoryTransaction->item ? [
                    'inventory_id' => $inventoryTransaction->item->inventory_id,
                    'item_name'    => $inventoryTransaction->item->item_name,
                    'unit'         => $inventoryTransaction->item->unit,
                    'sku'          => $inventoryTransaction->item->sku,
                ] : null,
                'user' => $inventoryTransaction->user ? [
                    'user_id'    => $inventoryTransaction->user->user_id,
                    'firstname'  => $inventoryTransaction->user->firstname,
                    'middlename' => $inventoryTransaction->user->middlename,
                    'lastname'   => $inventoryTransaction->user->lastname,
                    'email'      => $inventoryTransaction->user->email,
                ] : null,
            ],
        ]);
    }

    /**
     * Record a transaction and update the item's stock in one database transaction.
     *
     * in         -> stock increases by quantity
     * out        -> stock decreases by quantity (rejected if not enough stock)
     *               OR, for packed items, send pieces_used instead of quantity:
     *               pieces are taken from the open pack first, then new boxes are
     *               opened from stock. quantity (boxes) and quantity_per_pack are
     *               both updated here, so the client no longer needs a PATCH.
     * adjustment -> quantity is the counted stock; stock is set to that value
     * damaged    -> stock decreases by quantity (like 'out' but with image)
     */
    public function store(Request $request): JsonResponse
    {
        $type         = $request->input('type');
        $isAdjustment = $type === 'adjustment';
        $isDamage     = $type === 'damaged';
        $usesPieces   = $type === 'out' && $request->filled('pieces_used');

        $data = $request->validate([
            'inventory_id'     => ['required', Rule::exists((new InventoryItem)->getTable(), 'inventory_id')],
            'type'             => ['required', Rule::in(['in', 'out', 'adjustment', 'damaged'])],
            'quantity'         => [
                Rule::requiredIf(! $usesPieces),
                'nullable',
                'integer',
                $isAdjustment ? 'min:0' : 'min:1',
            ],
            'pieces_used'      => ['nullable', 'integer', 'min:1'],
            'reason'           => [($isAdjustment || $isDamage) ? 'required' : 'nullable', 'string', 'max:500'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'damaged_image'    => ['nullable', 'image', 'max:5120'],
        ]);

        $transaction = DB::transaction(function () use ($data, $request, $isDamage, $usesPieces) {
            // Lock the row so two people can't change the same stock at the same time.
            $item = InventoryItem::lockForUpdate()->findOrFail($data['inventory_id']);

            $previous = (int) $item->quantity;
            $qty      = (int) ($data['quantity'] ?? 0);

            // Pack bookkeeping (only filled for packed items used by pieces).
            $pieces     = null;
            $packBefore = null;
            $packAfter  = null;
            $touchPack  = false;

            $full = max(1, (int) $item->pack_size);

            // Item without a pack (pack_size = 1): pieces are just units.
            if ($usesPieces && $full <= 1) {
                $qty = (int) $data['pieces_used'];
                $usesPieces = false;
            }

            switch ($data['type']) {
                case 'in':
                    $new   = $previous + $qty;
                    $moved = $qty;
                    break;

                case 'out':
                case 'damaged':
                    if ($usesPieces) {
                        $pieces     = (int) $data['pieces_used'];
                        $qpp        = $item->quantity_per_pack === null
                            ? $full
                            : max(0, (int) $item->quantity_per_pack);
                        $packBefore = $qpp;

                        if ($pieces <= $qpp) {
                            // Enough left in the open pack: no new box needed.
                            $boxes     = 0;
                            $packAfter = $qpp - $pieces;
                        } else {
                            // Open pack is not enough: open new box(es) from stock.
                            $short     = $pieces - $qpp;
                            $boxes     = (int) ceil($short / $full);
                            $packAfter = ($boxes * $full) - $short;
                        }

                        if ($boxes > $previous) {
                            throw ValidationException::withMessages([
                                'pieces_used' => "Not enough stock. Need {$boxes} box(es), only {$previous} available.",
                            ]);
                        }

                        $new       = $previous - $boxes;
                        $moved     = $boxes;
                        $touchPack = true;
                        break;
                    }

                    if ($qty > $previous) {
                        throw ValidationException::withMessages([
                            'quantity' => "Not enough stock. Only {$previous} available.",
                        ]);
                    }
                    $new   = $previous - $qty;
                    $moved = $qty;
                    break;

                default: // adjustment
                    $new   = $qty;
                    $moved = abs($new - $previous);
                    break;
            }

            // Save stock (and the open pack count, when it changed).
            $item->quantity = $new;
            if ($touchPack) {
                $item->quantity_per_pack = $packAfter;
            }
            $item->save();

            // Handle damage image upload
            $imagePath = null;
            if ($isDamage && $request->hasFile('damaged_image')) {
                $imagePath = $request->file('damaged_image')->store('damages', 'public');
            }

            return LabInventoryTransaction::create([
                'inventory_id'      => $item->inventory_id,
                'user_id'           => $request->user()?->getKey(),
                'type'              => $data['type'],
                'quantity'          => $moved,
                'previous_quantity' => $previous,
                'new_quantity'      => $new,
                'pieces_used'       => $pieces,
                'pack_before'       => $packBefore,
                'pack_after'        => $packAfter,
                'reason'            => $data['reason'] ?? null,
                'reference_number'  => $data['reference_number'] ?? null,
                'damaged_image'     => $imagePath,
            ]);
        });

        // Record in activity log and warn if stock fell low/out.
        $item = InventoryItem::find($transaction->inventory_id);

        LogEntry::write(
            $request->user()?->getKey(),
            'inventory_stock_'.$data['type'],
            'inventory_transactions',
            (int) $transaction->getKey(),
            [
                'item_name'         => $item?->item_name,
                'quantity'          => (int) $transaction->quantity,
                'previous_quantity' => (int) $transaction->previous_quantity,
                'new_quantity'      => (int) $transaction->new_quantity,
                'pieces_used'       => $transaction->pieces_used,
                'pack_before'       => $transaction->pack_before,
                'pack_after'        => $transaction->pack_after,
                'reference_number'  => $transaction->reference_number,
            ]
        );

        if ($item) {
            InventoryAlerts::announceStatus($item, ['low_stock', 'out_of_stock']);
        }

        return response()->json($transaction->load(['item', 'user']), 201);
    }

    public function override(Request $request, LabInventoryTransaction $inventoryTransaction): JsonResponse
    {
        $data = $request->validate([
            'quantity'          => ['required', 'integer', 'min:0'],
            'previous_quantity' => ['required', 'integer', 'min:0'],
            'new_quantity'      => ['required', 'integer', 'min:0'],
            'reason'            => ['required', 'string', 'max:500'],
        ]);

        $quantity = (int) $data['quantity'];
        $previous = (int) $data['previous_quantity'];
        $new      = (int) $data['new_quantity'];

        $expectedNew = match ((string) $inventoryTransaction->type) {
            'in'      => $previous + $quantity,
            'out',
            'damaged' => $previous - $quantity,
            default   => null,
        };

        if ($expectedNew !== null && $expectedNew !== $new) {
            throw ValidationException::withMessages([
                'new_quantity' => 'For a stock '.$inventoryTransaction->type.', the new stock must be the previous stock '
                    .($inventoryTransaction->type === 'in' ? 'plus' : 'minus').' the quantity.',
            ]);
        }

        if ($expectedNew === null && abs($new - $previous) !== $quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'The quantity must be the difference between the previous and the new stock.',
            ]);
        }

        $original = [
            'quantity'          => (int) $inventoryTransaction->quantity,
            'previous_quantity' => (int) $inventoryTransaction->previous_quantity,
            'new_quantity'      => (int) $inventoryTransaction->new_quantity,
        ];

        [$item, $stockOnHand] = DB::transaction(function () use ($inventoryTransaction, $request, $data, $original, $quantity, $previous, $new) {
            $item = InventoryItem::lockForUpdate()->findOrFail($inventoryTransaction->inventory_id);

            $delta = $new - (int) $inventoryTransaction->new_quantity;
            $corrected = (int) $item->quantity + $delta;

            if ($corrected < 0) {
                throw ValidationException::withMessages([
                    'new_quantity' => 'That correction would leave '.(int) $item->quantity.' on hand, which is less than the movement being removed.',
                ]);
            }

            $item->update(['quantity' => $corrected]);

            $inventoryTransaction->fill([
                'quantity'          => $quantity,
                'previous_quantity' => $previous,
                'new_quantity'      => $new,
                'override_notes'    => $data['reason'],
                'overridden_by'     => $request->user()?->getKey(),
                'overridden_at'     => now(),
            ]);

            if ($inventoryTransaction->original_new_quantity === null) {
                $inventoryTransaction->original_quantity = $original['quantity'];
                $inventoryTransaction->original_previous_quantity = $original['previous_quantity'];
                $inventoryTransaction->original_new_quantity = $original['new_quantity'];
            }

            $inventoryTransaction->save();

            return [$item, $corrected];
        });

        $transaction = $inventoryTransaction->refresh()->load(['item', 'user', 'overrider']);

        LogEntry::write(
            $request->user()?->getKey(),
            'inventory_transaction_overridden',
            'inventory_transactions',
            (int) $transaction->getKey(),
            [
                'item_name' => $item->item_name,
                'from'      => $original,
                'to'        => ['quantity' => $quantity, 'previous_quantity' => $previous, 'new_quantity' => $new],
                'stock_on_hand' => $stockOnHand,
                'reason'    => $data['reason'],
            ]
        );

        InventoryAlerts::notifyRecipients(
            'Inventory: Movement overridden',
            'An administrator corrected a recorded stock movement for '.$item->item_name.'. '.$data['reason'],
            (int) $item->getKey()
        );

        InventoryAlerts::announceStatus($item, ['low_stock', 'out_of_stock']);

        return response()->json($transaction);
    }

    /**
     * Items for the "Item" dropdown on the transactions page.
     */
    public function items(): JsonResponse
    {
        return response()->json(
            InventoryItem::whereIn('category', [
                    'xray_equipment', 'xray_supplies',
                    'lab_equipment', 'lab_supplies',
                    'ultrasound_equipment', 'ultrasound_supplies',
                ])
                ->orderBy('item_name')
                ->get(['inventory_id', 'item_name', 'unit', 'quantity', 'pack_size', 'quantity_per_pack'])
        );
    }

    private function applyFilters(Builder $query, Request $request, bool $includeType): Builder
    {
        return $query
            ->when($includeType && $request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', (int) $request->input('user_id')))
            ->when($request->filled('item_id'), fn ($q) => $q->where('inventory_id', (int) $request->input('item_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->input('search');
                $q->where(function ($w) use ($s) {
                    $w->where('reference_number', 'like', "%{$s}%")
                      ->orWhere('reason', 'like', "%{$s}%")
                      ->orWhereHas('item', fn ($i) => $i->where('item_name', 'like', "%{$s}%"));
                });
            });
    }
}