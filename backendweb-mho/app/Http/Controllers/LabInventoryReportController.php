<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\LabInventoryTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LabInventoryReportController extends Controller
{
    /**
     * Printable laboratory inventory report: a snapshot of every item plus the
     * stock movements recorded in the selected period.
     *
     * Admin only, because the Laboratory Inventory section it belongs to lives in
     * the admin dashboard.
     */
    public function printReport(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || strtolower((string) $currentUser->role) !== 'admin') {
            abort(403);
        }

        $data = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $start = ! empty($data['start_date'])
            ? Carbon::parse($data['start_date'])->startOfDay()
            : now()->startOfDay();
        $end = ! empty($data['end_date'])
            ? Carbon::parse($data['end_date'])->endOfDay()
            : $start->copy()->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $items = InventoryItem::query()->orderBy('item_name')->get();

        $statusCounts = [
            'in_stock' => 0,
            'low_stock' => 0,
            'expiring_soon' => 0,
            'expired' => 0,
            'out_of_stock' => 0,
        ];

        $itemRows = [];
        $categorySummary = [];

        foreach ($items as $item) {
            $status = InventoryItem::statusOf($item);
            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;

            $itemRows[] = [
                'name' => (string) $item->item_name,
                'sku' => (string) ($item->sku ?? ''),
                'category' => $this->categoryLabel($item->category),
                'quantity' => (int) $item->quantity,
                'unit' => (string) ($item->unit ?? ''),
                'min_stock' => (int) $item->min_stock_level,
                'expiry_date' => $item->expiry_date ? $item->expiry_date->format('M j, Y') : '',
                'supplier' => (string) ($item->supplier ?? ''),
                'location' => (string) ($item->location ?? ''),
                'status' => self::statusLabel($status),
            ];

            $key = (string) ($item->category ?? 'uncategorised');
            $categorySummary[$key] ??= ['label' => $this->categoryLabel($item->category), 'items' => 0, 'units' => 0, 'attention' => 0];
            $categorySummary[$key]['items']++;
            $categorySummary[$key]['units'] += (int) $item->quantity;

            if (in_array($status, ['low_stock', 'out_of_stock', 'expired', 'expiring_soon'], true)) {
                $categorySummary[$key]['attention']++;
            }
        }

        $transactions = LabInventoryTransaction::query()
            ->with(['item', 'user', 'overrider'])
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->orderBy('inventory_transaction_id')
            ->get();

        $transactionRows = $transactions->map(function (LabInventoryTransaction $transaction) {
            return [
                'date_label' => $transaction->created_at?->format('M j, Y g:i A') ?? '-',
                'item_name' => $transaction->item?->item_name ?? 'Deleted item',
                'unit' => (string) ($transaction->item?->unit ?? ''),
                'type' => self::typeLabel($transaction->type),
                'quantity' => (int) $transaction->quantity,
                'previous_quantity' => (int) $transaction->previous_quantity,
                'new_quantity' => (int) $transaction->new_quantity,
                'reference_number' => (string) ($transaction->reference_number ?? ''),
                'recorded_by' => $this->userDisplayName($transaction->user, 'Unknown'),
                'reason' => (string) ($transaction->reason ?? ''),
                'overridden' => $transaction->overridden_at !== null,
                'overridden_by' => $transaction->overridden_at !== null
                    ? $this->userDisplayName($transaction->overrider, 'Administrator')
                    : '',
                'override_notes' => (string) ($transaction->override_notes ?? ''),
            ];
        })->all();

        $summary = [
            'total_items' => $items->count(),
            'in_stock' => $statusCounts['in_stock'],
            'low_stock' => $statusCounts['low_stock'],
            'expiring_soon' => $statusCounts['expiring_soon'],
            'expired' => $statusCounts['expired'],
            'out_of_stock' => $statusCounts['out_of_stock'],
            'total_suppliers' => $items
                ->filter(fn (InventoryItem $item) => trim((string) $item->supplier) !== '')
                ->pluck('supplier')
                ->unique()
                ->count(),
            'total_transactions' => $transactions->count(),
            'units_received' => (int) $transactions->where('type', 'in')->sum('quantity'),
            'units_used' => (int) $transactions->where('type', 'out')->sum('quantity'),
            'adjustments' => $transactions->where('type', 'adjustment')->count(),
            'overridden' => $transactions->filter(fn (LabInventoryTransaction $t) => $t->overridden_at !== null)->count(),
        ];

        return response()->view('print.lab_inventory_report', [
            'clinicName' => 'OPOL PRIMARY HEALTHCARE CLINIC',
            'embedded' => $request->boolean('embed'),
            'reportPeriodLabel' => $start->isSameDay($end)
                ? $start->format('F j, Y')
                : $start->format('F j, Y').' - '.$end->format('F j, Y'),
            'generatedOn' => now(),
            'generatedBy' => $this->userDisplayName($currentUser, 'Administrator'),
            'summary' => $summary,
            'itemRows' => $itemRows,
            'transactionRows' => $transactionRows,
            'categorySummary' => array_values($categorySummary),
        ]);
    }

    public static function statusLabel(?string $status): string
    {
        return match ((string) $status) {
            'in_stock' => 'In Stock',
            'low_stock' => 'Low Stock',
            'out_of_stock' => 'Out of Stock',
            'expired' => 'Expired',
            'expiring_soon' => 'Expiring Soon',
            default => ucfirst(str_replace('_', ' ', (string) $status)),
        };
    }

    public static function typeLabel(?string $type): string
    {
        return match ((string) $type) {
            'in' => 'Stock in',
            'out' => 'Stock out',
            'adjustment' => 'Adjustment',
            'damaged' => 'Damaged',
            'expired' => 'Expired',
            'donation' => 'Donation',
            default => ucfirst(str_replace('_', ' ', (string) $type)),
        };
    }

    private function categoryLabel(?string $category): string
    {
        return match ((string) $category) {
            'xray_equipment' => 'X-ray Equipment',
            'xray_supplies' => 'X-ray Supplies',
            'lab_equipment' => 'Laboratory Equipment',
            'lab_supplies' => 'Laboratory Supplies',
            'ultrasound_equipment' => 'Ultrasound Equipment',
            'ultrasound_supplies' => 'Ultrasound Supplies',
            default => $category ? (string) $category : '-',
        };
    }

    private function userDisplayName($user, string $fallback = 'User'): string
    {
        if (! $user) {
            return $fallback;
        }

        $name = trim(implode(' ', array_filter([
            $user->firstname ?? null,
            $user->middlename ?? null,
            $user->lastname ?? null,
        ], function ($value) {
            return trim((string) $value) !== '';
        })));

        if ($name !== '') {
            return $name;
        }

        $email = trim((string) ($user->email ?? ''));

        return $email !== '' ? $email : $fallback;
    }
}
