<?php

namespace App\Http\LabControllers;

use App\Models\InventoryItem;
use App\Models\LogEntry;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class LabInventoryController extends LabController
{
    protected array $validCategories = [
        'xray_equipment',
        'xray_supplies',
        'lab_equipment',
        'lab_supplies',
        'ultrasound_equipment',
        'ultrasound_supplies',
    ];

    /**
     * Compute the item's status the same way the frontend expects it:
     * out_of_stock > expired > expiring_soon > low_stock > in_stock
     */
    protected function computeStatus(InventoryItem $item): string
    {
        return InventoryItem::statusOf($item);
    }

    protected function transform(InventoryItem $item): array
    {
        $packSize = max(1, (int) $item->pack_size);

        // For non-packed items (pack_size = 1) the quantity_per_pack should stay 1.
        // For packed items, allow 0 (empty pack) up to pack_size.
        $qpp = (int) $item->quantity_per_pack;
        if ($packSize <= 1) {
            $qpp = 1;
        } else {
            $qpp = max(0, min($packSize, $qpp));
        }

        return [
            'item_id' => $item->inventory_id,
            'name' => $item->item_name,
            'sku' => $item->sku,
            'category' => $item->category,
            'quantity' => (int) $item->quantity,
            'min_stock' => (int) $item->min_stock_level,
            'unit' => $item->unit,
            'pack_size' => $packSize,
            'quantity_per_pack' => $qpp,
            'total_pieces' => $item->total_pieces,
            'expiry_date' => $item->expiry_date ? $item->expiry_date->format('Y-m-d') : null,
            // Date the stock was obtained / added to the inventory.
            'date_received' => $item->created_at ? $item->created_at->format('Y-m-d') : null,
            'supplier' => $item->supplier,
            'location' => $item->location,
            'status' => $this->computeStatus($item),
        ];
    }

    /**
     * Validation rules shared by store() and update().
     */
    protected function rules(): array
    {
        return [
            'item_name' => 'required|string|max:150',
            'sku' => 'nullable|string|max:100',
            'category' => 'required|string|in:' . implode(',', $this->validCategories),
            'quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'max_stock_level' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:30',
            'pack_size' => 'nullable|integer|min:1',
            'quantity_per_pack' => 'nullable|integer|min:0',   //  gi-allow ang 0
            'expiry_date' => 'nullable|date',
            'supplier' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'unit_cost' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'track_expiry' => 'nullable|boolean',
            'status' => 'nullable|in:available,low_stock,out_of_stock,expired,inactive',
        ];
    }

    /**
     * GET /api/inventory-items
     * Query params: per_page, page, category, status, search, sort, date_from, date_to, filter_by
     */
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
        ]);

        $query = InventoryItem::query();

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Date range
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        // If the dates were entered the wrong way round, swap them.
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        if ($dateFrom || $dateTo) {
            // Check if we need to filter by transactions (Stock in/out/Damage)
            if ($request->query('filter_by') === 'transactions') {
                
                // This uses the relationship in InventoryItem model
                $query->whereHas('transactions', function ($q) use ($dateFrom, $dateTo) {
                    if ($dateFrom) $q->whereDate('created_at', '>=', $dateFrom);
                    if ($dateTo) $q->whereDate('created_at', '<=', $dateTo);
                });

            } else {
                // Default: filter by date the item was created
                if ($dateFrom) $query->whereDate('created_at', '>=', $dateFrom);
                if ($dateTo) $query->whereDate('created_at', '<=', $dateTo);
            }
        }

        $sort = $request->query('sort', 'name_asc');
        $query->orderBy('item_name', $sort === 'name_desc' ? 'desc' : 'asc');

        // Status is computed (not a DB column), so filter/paginate in memory.
        $transformed = $query->get()->map(fn ($item) => $this->transform($item));

        if ($status = $request->query('status')) {
            $transformed = $transformed->filter(fn ($row) => $row['status'] === $status)->values();
        }

        $perPage = max(1, (int) $request->query('per_page', 10));
        $page = max(1, (int) $request->query('page', 1));

        $pageItems = $transformed->slice(($page - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $pageItems,
            $transformed->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return response()->json([
            'data' => $paginator->items(),
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
        ]);
    }

    /**
     * GET /api/inventory-items/{inventoryItem}
     */
    public function show(InventoryItem $inventoryItem)
    {
        return response()->json($this->transform($inventoryItem));
    }

    /**
     * GET /api/inventory-stats
     */
    public function stats()
    {
        $items = InventoryItem::all();

        $lowStock = 0;
        $expiringSoon = 0;
        $expired = 0;
        $outOfStock = 0;

        foreach ($items as $item) {
            $status = $this->computeStatus($item);

            if ($status === 'low_stock') {
                $lowStock++;
            }
            if ($status === 'expiring_soon') {
                $expiringSoon++;
            }
            if ($status === 'expired') {
                $expired++;
            }
            if ($status === 'out_of_stock') {
                $outOfStock++;
            }
        }

        $totalSuppliers = InventoryItem::whereNotNull('supplier')
            ->where('supplier', '!=', '')
            ->distinct()
            ->count('supplier');

        return response()->json([
            'total_items' => $items->count(),
            'low_stock' => $lowStock,
            'expiring_soon' => $expiringSoon,
            'expired' => $expired,
            'out_of_stock' => $outOfStock,
            'total_suppliers' => $totalSuppliers,
        ]);
    }

    /**
     * POST /api/inventory-items
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        // pack_size / quantity_per_pack columns are NOT NULL (default 1):
        // drop null so the default applies.
        foreach (['pack_size', 'quantity_per_pack'] as $column) {
            if (array_key_exists($column, $validated) && $validated[$column] === null) {
                unset($validated[$column]);
            }
        }

        $item = InventoryItem::create($validated);

        // Reload so DB defaults (e.g. pack_size = 1) are present in the response.
        $item->refresh();

        LogEntry::write(
            $request->user()?->getKey(),
            'inventory_item_created',
            'inventory',
            (int) $item->getKey(),
            [
                'item_name' => $item->item_name,
                'category' => $item->category,
                'quantity' => (int) $item->quantity,
                'pack_size' => (int) $item->pack_size,
                'quantity_per_pack' => (int) $item->quantity_per_pack,
            ]
        );

        return response()->json($this->transform($item), 201);
    }

    /**
     * PATCH /api/inventory-items/{inventoryItem}
     */
    public function update(Request $request, InventoryItem $inventoryItem)
    {
        $validated = $request->validate($this->rules());

        // Keep the current pack_size / quantity_per_pack if the client sends null/empty.
        foreach (['pack_size', 'quantity_per_pack'] as $column) {
            if (array_key_exists($column, $validated) && $validated[$column] === null) {
                unset($validated[$column]);
            }
        }

        // Clamp quantity_per_pack sa pack_size (kung packed item).
        // Kung pack_size = 1 (non-packed), force qpp = 1.
        $packSize = isset($validated['pack_size'])
            ? max(1, (int) $validated['pack_size'])
            : max(1, (int) $inventoryItem->pack_size);

        if (array_key_exists('quantity_per_pack', $validated)) {
            if ($packSize <= 1) {
                $validated['quantity_per_pack'] = 1;
            } else {
                $validated['quantity_per_pack'] = max(0, min($packSize, (int) $validated['quantity_per_pack']));
            }
        }

        $inventoryItem->update($validated);

        $changes = $inventoryItem->getChanges();
        unset($changes['updated_at']);

        LogEntry::write(
            $request->user()?->getKey(),
            'inventory_item_updated',
            'inventory',
            (int) $inventoryItem->getKey(),
            ['item_name' => $inventoryItem->item_name, 'changes' => $changes]
        );

        return response()->json($this->transform($inventoryItem));
    }

    /**
     * DELETE /api/inventory-items/{inventoryItem}
     */
    public function destroy(Request $request, InventoryItem $inventoryItem)
    {
        LogEntry::write(
            $request->user()?->getKey(),
            'inventory_item_deleted',
            'inventory',
            (int) $inventoryItem->getKey(),
            ['item_name' => $inventoryItem->item_name, 'quantity' => (int) $inventoryItem->quantity]
        );

        $inventoryItem->delete();

        return response()->json(['message' => 'Deleted']);
    }
}