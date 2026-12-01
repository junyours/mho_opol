{{-- Laboratory inventory (shared by laboratory personnel and the admin Inventory tab).
     `embedded` drops the card chrome when this view is reused inside the admin
     Laboratory Inventory tab, which supplies its own card and padding.
     API contract:
       GET   data-items-url?per_page&page&category&status&search&sort&date_from&date_to&filter_by -> paginator of items
       POST  data-items-url   |  PATCH data-items-url/{id}
       GET   data-stats-url   -> { total_items, low_stock, expiring_soon, expired, total_suppliers }
       POST  data-transactions-url { inventory_id, type: in|adjustment|damage, quantity, reference_number, reason, damage_image? }
     date_from / date_to (Y-m-d) filter by the date the stock was received OR transactions (item.date_received).
     Damage reports use type: damage with the damaged quantity and optional image.
     Items carry two separate fields: pack_size (pieces in one unit) and quantity_per_pack (minimum 0 - 0 means empty pack).
     Also publishes expiry alerts for the notifications dropdown (events/globals unchanged). --}}
@php
    $embedded = $embedded ?? false;
    $card = 'bg-white border border-slate-200/70 rounded-2xl';
    $field = 'w-full h-10 rounded-lg border border-slate-200 bg-white px-3 text-base sm:text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-bright focus:border-transparent disabled:bg-slate-50 disabled:text-slate-500 disabled:cursor-not-allowed';
    $label = 'block text-[0.78rem] font-medium text-slate-700 mb-1.5';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-brand text-white text-[13px] font-semibold transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright focus-visible:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnGhost = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60 disabled:cursor-not-allowed';
    $stats = [
        ['id' => 'lab_inv_stat_total', 'label' => 'Total items', 'icon' => 'lucide-package', 'desc' => 'All items currently tracked in the laboratory inventory.', 'filter' => ''],
        ['id' => 'lab_inv_stat_low_stock', 'label' => 'Low stock', 'icon' => 'lucide-triangle-alert', 'desc' => 'Items at or below their minimum stock level.', 'filter' => 'low_stock'],
        ['id' => 'lab_inv_stat_expiring', 'label' => 'Expiring soon', 'icon' => 'lucide-clock', 'desc' => 'Items expiring within the next 30 days.', 'filter' => 'expiring_soon'],
        ['id' => 'lab_inv_stat_expired', 'label' => 'Expired', 'icon' => 'lucide-calendar-x', 'desc' => 'Items that are already past their expiry date.', 'filter' => 'expired'],
        ['id' => 'lab_inv_stat_suppliers', 'label' => 'Suppliers', 'icon' => 'lucide-truck', 'desc' => 'Suppliers providing laboratory, ultrasound and x-ray items.', 'filter' => null],
    ];
@endphp

<style>
    dialog.lab-dialog { margin: auto; padding: 0; }
    dialog.lab-dialog::backdrop { background: rgba(15, 23, 42, 0.5); }
    #labInvClearBtn.hidden, #labInvDamagePhotoRemove.hidden { display: none !important; }
</style>

<div id="labInvRoot" class="{{ $embedded ? '' : $card . ' p-4 sm:p-5' }} space-y-4"
     data-items-url="{{ url('/laboratory/inventory-items') }}"
     data-stats-url="{{ url('/laboratory/inventory-stats') }}"
     data-transactions-url="{{ url('/laboratory/inventory-transactions') }}">

    {{-- ── Top Header with Add Button ── --}}
    <div class="flex items-center justify-between">
        <h1 class="text-lg font-semibold text-slate-900">Laboratory Inventory</h1>
        <button type="button" id="labInvAddBtn" class="{{ $btnPrimary }}">
            <x-lucide-plus class="w-4 h-4" />
            Add item
        </button>
    </div>

    {{-- ── Summary ── --}}
    <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-5">
        @foreach ($stats as $s)
            @if ($s['filter'] !== null)
                <button type="button" data-stat-filter="{{ $s['filter'] }}" aria-pressed="false"
                        class="lab-stat min-h-[150px] p-5 text-left bg-white border border-slate-200/70 rounded-[18px] transition-colors hover:border-brand-bright focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5 text-sm font-semibold text-ink">
                            <span class="flex items-center justify-center w-8 h-8 rounded-full shrink-0 bg-slate-100 text-ink"><x-dynamic-component :component="$s['icon']" class="w-4 h-4" /></span>
                            {{ $s['label'] }}
                        </div>
                        <x-lucide-ellipsis class="w-[18px] h-[18px] text-ink" aria-hidden="true" />
                    </div>
                    <div id="{{ $s['id'] }}" class="mt-[18px] mb-2 text-[28px] font-semibold leading-none tracking-tight tabular-nums text-ink">-</div>
                    <div class="text-[11px] leading-normal text-slate-500 max-w-[85%]">{{ $s['desc'] }}</div>
                </button>
            @else
                <div class="min-h-[150px] p-5 bg-white border border-slate-200/70 rounded-[18px]">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5 text-sm font-semibold text-ink">
                            <span class="flex items-center justify-center w-8 h-8 rounded-full shrink-0 bg-slate-100 text-ink"><x-dynamic-component :component="$s['icon']" class="w-4 h-4" /></span>
                            {{ $s['label'] }}
                        </div>
                        <x-lucide-ellipsis class="w-[18px] h-[18px] text-ink" aria-hidden="true" />
                    </div>
                    <div id="{{ $s['id'] }}" class="mt-[18px] mb-2 text-[28px] font-semibold leading-none tracking-tight tabular-nums text-ink">-</div>
                    <div class="text-[11px] leading-normal text-slate-500 max-w-[85%]">{{ $s['desc'] }}</div>
                </div>
            @endif
        @endforeach
    </div>

    {{-- ── Toolbar ── --}}
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
        <div class="relative flex-1 xl:max-w-sm">
            <label for="lab_inv_search" class="sr-only">Search inventory</label>
            <x-lucide-search class="absolute w-4 h-4 -translate-y-1/2 pointer-events-none text-slate-400 left-3 top-1/2" />
            <input id="lab_inv_search" type="search" autocomplete="off" placeholder="Search item name, SKU or category" class="{{ $field }} pl-9">
        </div>

        <div class="flex flex-wrap items-center gap-2 xl:ml-auto xl:flex-nowrap">
            <div class="w-full sm:w-48">
                <label for="lab_inv_category_filter" class="sr-only">Category</label>
                <select id="lab_inv_category_filter" class="{{ $field }}">
                    <option value="">All categories</option>
                    <option value="xray_equipment">X-ray equipment</option>
                    <option value="xray_supplies">X-ray supplies</option>
                    <option value="lab_equipment">Laboratory equipment</option>
                    <option value="lab_supplies">Laboratory supplies</option>
                    <option value="ultrasound_equipment">Ultrasound equipment</option>
                    <option value="ultrasound_supplies">Ultrasound supplies</option>
                </select>
            </div>
            <div class="w-full sm:w-40">
                <label for="lab_inv_status_filter" class="sr-only">Status</label>
                <select id="lab_inv_status_filter" class="{{ $field }}">
                    <option value="">All statuses</option>
                    <option value="in_stock">In stock</option>
                    <option value="low_stock">Low stock</option>
                    <option value="out_of_stock">Out of stock</option>
                    <option value="expired">Expired</option>
                    <option value="expiring_soon">Expiring soon</option>
                </select>
            </div>

            {{-- Date click-to-filter --}}
            <div class="relative w-full sm:w-auto">
                <button type="button" id="labInvDateBtn" class="{{ $btnGhost }}" aria-haspopup="dialog" aria-expanded="false">
                    <x-lucide-calendar class="w-4 h-4" />
                    <span id="labInvDateBtnLabel">Movement Date</span>
                </button>
                <div id="labInvDatePopover"
                     class="absolute right-0 z-30 hidden p-3 mt-2 bg-white border shadow-lg w-72 rounded-xl border-slate-200"
                     role="dialog" aria-label="Filter by movement date">
                    <div class="space-y-2">
                        <div>
                            <label for="lab_inv_date_from" class="{{ $label }}">From</label>
                            <input id="lab_inv_date_from" type="date" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="lab_inv_date_to" class="{{ $label }}">To</label>
                            <input id="lab_inv_date_to" type="date" class="{{ $field }}">
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-1">
                            <button type="button" id="labInvDateClear" class="{{ $btnGhost }} !h-8 !px-3 !text-[0.75rem]">Clear</button>
                            <button type="button" id="labInvDateApply" class="{{ $btnPrimary }} !h-8 !px-3 !text-[0.75rem]">Apply</button>
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" id="labInvClearBtn" class="hidden {{ $btnGhost }}">Clear filters</button>
        </div>
    </div>

    {{-- ── List ── --}}
    <div class="overflow-visible border rounded-xl border-slate-200">
        <div id="labInvState" class="hidden" aria-live="polite"></div>

        <div id="labInvList">
            <div class="hidden overflow-visible md:block scrollbar-hidden">
                <table class="min-w-full text-xs text-left text-slate-600">
                    <thead>
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            <th class="py-2.5 px-4 font-semibold">Item</th>
                            <th class="py-2.5 px-4 font-semibold">Category</th>
                            <th class="py-2.5 px-4 font-semibold">Stock</th>
                            <th class="py-2.5 px-4 font-semibold">Pack size</th>
                            <th class="py-2.5 px-4 font-semibold">Quantity per pack</th>
                            <th class="py-2.5 px-4 font-semibold">Expiry</th>
                            <th class="py-2.5 px-4 font-semibold">Supplier and location</th>
                            <th class="py-2.5 px-4 font-semibold">Status</th>
                            <th class="py-2.5 px-4 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="lab_inv_table_body"></tbody>
                </table>
            </div>
            <div id="labInvCards" class="md:hidden"></div>
        </div>

        <div class="flex flex-col gap-3 px-4 sm:px-5 py-3.5 border-t border-line md:flex-row md:items-center md:justify-between">
            <span id="labInvCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="labInvPagination" class="flex items-center gap-1.5 flex-wrap"></div>
        </div>
    </div>
</div>

{{-- ── Add / edit item ── --}}
<dialog id="labInvItemDialog" class="lab-dialog w-[calc(100%-2rem)] max-w-2xl rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="labInvItemModalTitle">
    <form id="labInvItemForm" novalidate>
        <input type="hidden" id="lab_inv_item_id" value="">
        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-line">
            <div>
                <h2 id="labInvItemModalTitle" class="text-base font-semibold text-slate-900">Add item</h2>
                <p id="labInvItemModalSubtitle" class="text-[0.78rem] text-slate-500">Only the item name is required.</p>
            </div>
            <button type="button" id="labInvItemModalClose" aria-label="Close" class="flex items-center justify-center w-8 h-8 rounded-lg shrink-0 text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <div class="px-5 py-4 max-h-[70vh] overflow-y-auto space-y-4">
            <div id="labInvItemError" role="alert" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.8rem] text-red-700"></div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="lab_inv_item_name" class="{{ $label }}">Item name <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="lab_inv_item_name" type="text" maxlength="255" autocomplete="off" class="{{ $field }}" placeholder="e.g. X-ray film 8x10" aria-describedby="lab_inv_item_name_err">
                    <p id="lab_inv_item_name_err" class="hidden mt-1 text-[0.75rem] text-red-600">Enter the item name.</p>
                </div>
                <div>
                    <label for="lab_inv_item_sku" class="{{ $label }}">SKU</label>
                    <input id="lab_inv_item_sku" type="text" maxlength="100" autocomplete="off" class="{{ $field }}" placeholder="Optional">
                </div>
                <div>
                    <label for="lab_inv_item_category" class="{{ $label }}">Category</label>
                    <select id="lab_inv_item_category" class="{{ $field }}">
                        <option value="xray_equipment">X-ray equipment</option>
                        <option value="xray_supplies">X-ray supplies</option>
                        <option value="lab_equipment">Laboratory equipment</option>
                        <option value="lab_supplies">Laboratory supplies</option>
                        <option value="ultrasound_equipment">Ultrasound equipment</option>
                        <option value="ultrasound_supplies">Ultrasound supplies</option>
                    </select>
                </div>
                <div>
                    <label for="lab_inv_item_quantity" class="{{ $label }}">Stock</label>
                    <input id="lab_inv_item_quantity" type="number" min="0" step="1" inputmode="numeric" class="{{ $field }}" placeholder="0">
                    <p id="lab_inv_qty_hint" class="hidden mt-1.5 text-[0.75rem] text-slate-500">To change the stock, use Stock in or Adjust so the change is recorded.</p>
                </div>
                <div>
                    <label for="lab_inv_item_unit" class="{{ $label }}">Unit</label>
                    <select id="lab_inv_item_unit" class="{{ $field }}">
                        <option value="Piece">Piece</option>
                        <option value="Box">Box</option>
                        <option value="Pack">Pack</option>
                        <option value="Bottle">Bottle</option>
                        <option value="Set">Set</option>
                        <option value="Unit">Unit</option>
                        <option value="Rack">Rack</option>
                        <option value="Roll">Roll</option>
                        <option value="Vial">Vial</option>
                        <option value="Kit">Kit</option>
                    </select>
                </div>
                <div>
                    <label for="lab_inv_item_pack" class="{{ $label }}">Pack size</label>
                    <input id="lab_inv_item_pack" type="number" min="1" step="1" inputmode="numeric" value="1" class="{{ $field }}" placeholder="1">
                    <p class="mt-1.5 text-[0.75rem] text-slate-500">Pieces in one unit. e.g. 1 Box = 100 pcs, enter 100.</p>
                </div>
                <div>
                    <label for="lab_inv_item_qty_per_pack" class="{{ $label }}">Quantity per pack</label>
                    <input id="lab_inv_item_qty_per_pack" type="number" min="0" step="1" inputmode="numeric" value="1" class="{{ $field }}" placeholder="1">
                    <p class="mt-1.5 text-[0.75rem] text-slate-500">Quantity inside one pack. e.g. 1 pack = 10 pcs, enter 10. Enter 0 if empty.</p>
                </div>
                <div>
                    <label for="lab_inv_item_min_stock" class="{{ $label }}">Minimum stock</label>
                    <input id="lab_inv_item_min_stock" type="number" min="0" step="1" inputmode="numeric" class="{{ $field }}" placeholder="0">
                    <p class="mt-1.5 text-[0.75rem] text-slate-500">The item shows as low stock at or below this number.</p>
                </div>
                <div>
                    <label for="lab_inv_item_expiry" class="{{ $label }}">Expiry date</label>
                    <input id="lab_inv_item_expiry" type="date" class="{{ $field }}">
                </div>
                <div>
                    <label for="lab_inv_item_supplier" class="{{ $label }}">Supplier</label>
                    <input id="lab_inv_item_supplier" type="text" maxlength="255" autocomplete="off" class="{{ $field }}" placeholder="e.g. MediSupply Co.">
                </div>
                <div>
                    <label for="lab_inv_item_location" class="{{ $label }}">Location</label>
                    <input id="lab_inv_item_location" type="text" maxlength="255" autocomplete="off" class="{{ $field }}" placeholder="e.g. Radiology room">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 px-5 py-4 border-t border-line bg-slate-50/60">
            <button type="button" id="labInvItemCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="submit" id="labInvItemSave" class="{{ $btnPrimary }}">
                <span id="labInvItemSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                <span id="labInvItemSaveLabel">Save item</span>
            </button>
        </div>
    </form>
</dialog>

{{-- ── Stock in / Adjustment ── --}}
<dialog id="labInvStockDialog" class="lab-dialog w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="labInvStockTitle">
    <form id="labInvStockForm" novalidate>
        <input type="hidden" id="lab_inv_stock_id" value="">
        <input type="hidden" id="lab_inv_stock_type" value="in">

        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-line">
            <div>
                <h2 id="labInvStockTitle" class="text-base font-semibold text-slate-900">Stock in</h2>
                <p id="labInvStockSubtitle" class="text-[0.78rem] text-slate-500">Add received stock to inventory.</p>
            </div>
            <button type="button" id="labInvStockClose" aria-label="Close" class="flex items-center justify-center w-8 h-8 rounded-lg shrink-0 text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <div class="px-5 py-4 max-h-[70vh] overflow-y-auto space-y-4">
            <div id="labInvStockError" role="alert" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.8rem] text-red-700"></div>

            <div class="px-4 py-3 border rounded-xl border-slate-200 bg-slate-50">
                <div id="labInvStockItemName" class="text-[0.85rem] font-semibold text-slate-900 truncate">-</div>
                <div class="mt-0.5 text-[0.8rem] text-slate-600">Current stock: <span id="labInvStockPrevQty" class="font-semibold text-slate-900">-</span></div>
            </div>

            <div>
                <label id="lab_inv_stock_qty_label" for="lab_inv_stock_qty" class="{{ $label }}">Quantity received</label>
                <div class="flex items-center gap-2">
                    <button type="button" id="labInvStockQtyMinus" aria-label="Decrease" class="flex items-center justify-center w-10 h-10 bg-white border rounded-lg shrink-0 border-slate-200 text-slate-600 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                        <x-lucide-minus class="w-4 h-4" />
                    </button>
                    <input id="lab_inv_stock_qty" type="number" step="1" inputmode="numeric" class="{{ $field }} text-center" placeholder="0">
                    <button type="button" id="labInvStockQtyPlus" aria-label="Increase" class="flex items-center justify-center w-10 h-10 bg-white border rounded-lg shrink-0 border-slate-200 text-slate-600 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                        <x-lucide-plus class="w-4 h-4" />
                    </button>
                </div>
                <p id="labInvStockQtyHelp" class="mt-1.5 text-[0.75rem] text-slate-500"></p>
                <p id="labInvStockNewQty" role="status" class="mt-2 text-[0.85rem] font-semibold text-slate-700">-</p>
            </div>

            <div>
                <label id="lab_inv_stock_reason_label" class="{{ $label }}">Reason (optional)</label>
                <div id="labInvStockReasonSelectWrap" class="hidden space-y-3">
                    <select id="lab_inv_stock_reason_select" class="{{ $field }}" aria-labelledby="lab_inv_stock_reason_label">
                        <option value="">Select a reason</option>
                        <option value="Damaged / Missing">Damaged / Missing</option>
                        <option value="Stock count correction">Stock count correction</option>
                        <option value="Expired / Discarded">Expired / Discarded</option>
                        <option value="Found / Extra stock">Found / Extra stock</option>
                        <option value="Other">Other</option>
                    </select>
                    <div id="labInvStockReasonOtherWrap" class="hidden">
                        <input id="lab_inv_stock_reason_other" type="text" maxlength="500" class="{{ $field }}" placeholder="Please specify" aria-label="Other reason">
                    </div>
                </div>
                <div id="labInvStockReasonTextWrap">
                    <input id="lab_inv_stock_reason" type="text" maxlength="500" class="{{ $field }}" placeholder="e.g. Delivery from supplier" aria-labelledby="lab_inv_stock_reason_label">
                </div>
            </div>

            <div>
                <label for="lab_inv_stock_ref" class="{{ $label }}">Reference number</label>
                <div class="flex items-center gap-2">
                    <select id="lab_inv_stock_ref" class="{{ $field }}"></select>
                    <button type="button" id="labInvStockRefRegen" title="Generate new reference numbers" aria-label="Generate new reference numbers" class="flex items-center justify-center w-10 h-10 bg-white border rounded-lg shrink-0 border-slate-200 text-slate-500 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                    </button>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 px-5 py-4 border-t border-line bg-slate-50/60">
            <button type="button" id="labInvStockCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="submit" id="labInvStockSave" class="{{ $btnPrimary }}">
                <span id="labInvStockSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                <span id="labInvStockSaveLabel">Add stock</span>
            </button>
        </div>
    </form>
</dialog>

{{-- ── Report damaged inventory ── --}}
<dialog id="labInvDamageDialog" class="lab-dialog w-[calc(100%-2rem)] max-w-6xl rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="labInvDamageTitle">
    <form id="labInvDamageForm" novalidate>
        <input type="hidden" id="lab_inv_damage_id" value="">

        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-line">
            <div>
                <h2 id="labInvDamageTitle" class="text-base font-semibold text-slate-900">Report Damaged Inventory</h2>
                <p class="text-[0.78rem] text-slate-500">Record damaged or broken stock so it is removed from the count.</p>
            </div>
            <button type="button" id="labInvDamageClose" aria-label="Close" class="flex items-center justify-center w-8 h-8 rounded-lg shrink-0 text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <div class="px-5 py-4 max-h-[75vh] overflow-y-auto space-y-4">
            <div id="labInvDamageError" role="alert" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.8rem] text-red-700"></div>

            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_380px]">
                <div class="min-w-0">
                    <section>
                        <h3 class="text-sm font-semibold text-slate-900">Damage information</h3>
                        <p class="text-[0.75rem] text-slate-500 mb-4">Item, quantity, type and date of the damage.</p>

                        <div class="grid gap-x-6 gap-y-5 sm:grid-cols-3">
                            <div class="min-w-0">
                                <label for="lab_inv_damage_item" class="{{ $label }}">Item</label>
                                <select id="lab_inv_damage_item" class="{{ $field }}"></select>
                            </div>
                            <div>
                                <span class="{{ $label }}">Stock</span>
                                <div id="labInvDamageCurrentStock" class="{{ $field }} flex items-center font-semibold tabular-nums !bg-slate-50 !text-slate-900" aria-live="polite">-</div>
                            </div>
                            <div>
                                <label for="lab_inv_damage_location" class="{{ $label }}">Location</label>
                                <input id="lab_inv_damage_location" type="text" maxlength="255" autocomplete="off" class="{{ $field }}" placeholder="e.g. Laboratory Refrigerator">
                            </div>

                            <div>
                                <label for="lab_inv_damage_qty" class="{{ $label }}">Damaged quantity</label>
                                <div class="flex items-center gap-2">
                                    <input id="lab_inv_damage_qty" type="number" min="1" step="1" inputmode="numeric" class="{{ $field }}" placeholder="0">
                                    <span id="labInvDamageQtyUnit" class="shrink-0 text-[0.8rem] font-medium text-slate-500"></span>
                                </div>
                            </div>
                            <div>
                                <label for="lab_inv_damage_type" class="{{ $label }}">Damage type</label>
                                <select id="lab_inv_damage_type" class="{{ $field }}">
                                    <option value="Broken / Damaged Packaging">Broken / Damaged Packaging</option>
                                    <option value="Expired">Expired</option>
                                    <option value="Contaminated">Contaminated</option>
                                    <option value="Leaked / Spilled">Leaked / Spilled</option>
                                    <option value="Defective / Malfunctioning">Defective / Malfunctioning</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label for="lab_inv_damage_date" class="{{ $label }}">Date damaged</label>
                                <input id="lab_inv_damage_date" type="date" class="{{ $field }}">
                            </div>

                            <div class="sm:col-span-3">
                                <label for="lab_inv_damage_desc" class="{{ $label }}">Description</label>
                                <textarea id="lab_inv_damage_desc" rows="3" maxlength="1000" class="w-full px-3 py-2 text-base bg-white border rounded-lg border-slate-200 sm:text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-bright focus:border-transparent" placeholder="Describe what happened/damage..."></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="pt-5 mt-5 border-t border-slate-200">
                        <h3 class="text-sm font-semibold text-slate-900">Record details</h3>
                        <p class="text-[0.75rem] text-slate-500 mb-4">The reference number is generated automatically.</p>

                        <div class="grid gap-x-6 gap-y-5 sm:grid-cols-3">
                            <div>
                                <label for="lab_inv_damage_ref" class="{{ $label }}">Reference number</label>
                                <input id="lab_inv_damage_ref" type="text" readonly tabindex="-1" class="{{ $field }} bg-slate-50 text-slate-600 tabular-nums">
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="flex flex-col overflow-hidden text-center bg-white border rounded-2xl border-slate-200">
                    <h3 class="px-5 pt-5 pb-3 text-[0.78rem] font-semibold text-slate-900">Damage Supplies</h3>

                    <label for="lab_inv_damage_photo" class="relative flex items-center justify-center flex-1 w-full min-h-[220px] overflow-hidden transition-colors border-y cursor-pointer border-slate-200 bg-slate-50 text-slate-400 hover:text-brand">
                        <img id="labInvDamagePhotoImg" src="" alt="Damage photo preview" class="absolute inset-0 hidden object-cover w-full h-full">
                        <x-lucide-image id="labInvDamagePhotoIcon" class="w-10 h-10" />
                    </label>
                    <input id="lab_inv_damage_photo" type="file" accept="image/*" class="hidden">

                    <div class="px-5 py-4">
                        <div class="flex items-center justify-center gap-2">
                            <label for="lab_inv_damage_photo" class="{{ $btnGhost }} !h-8 !px-3 !text-[0.75rem] cursor-pointer">
                                <span id="labInvDamagePhotoPick">Upload photo</span>
                            </label>
                            <button type="button" id="labInvDamagePhotoRemove" class="hidden {{ $btnGhost }} !h-8 !px-3 !text-[0.75rem]">Remove</button>
                        </div>
                        <p class="mt-3 text-[0.72rem] text-slate-500">One photo only. Max 5 MB.</p>
                    </div>
                </aside>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 px-5 py-4 border-t border-line">
            <button type="button" id="labInvDamageCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="submit" id="labInvDamageSave" class="{{ $btnPrimary }}">
                <span id="labInvDamageSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                <span>Report</span>
            </button>
        </div>
    </form>
</dialog>

<script>
;(function () {
    function init() {
        var root = document.getElementById('labInvRoot')
        if (!root) return
        var itemsUrl = root.getAttribute('data-items-url') || '/api/inventory-items'
        var statsUrl = root.getAttribute('data-stats-url') || '/api/inventory-stats'
        var transactionsUrl = root.getAttribute('data-transactions-url') || '/laboratory/inventory-transactions'

        var PER_PAGE = 10
        var EXPIRY_WARNING_DAYS = 30

        function $(id) { return document.getElementById(id) }
        var el = {
            search: $('lab_inv_search'), category: $('lab_inv_category_filter'), status: $('lab_inv_status_filter'),
            dateFrom: $('lab_inv_date_from'), dateTo: $('lab_inv_date_to'),
            clear: $('labInvClearBtn'), add: $('labInvAddBtn'),
            state: $('labInvState'), list: $('labInvList'), body: $('lab_inv_table_body'), cards: $('labInvCards'),
            count: $('labInvCount'), pager: $('labInvPagination'),
            statTotal: $('lab_inv_stat_total'), statLow: $('lab_inv_stat_low_stock'), statExpiring: $('lab_inv_stat_expiring'),
            statExpired: $('lab_inv_stat_expired'), statSuppliers: $('lab_inv_stat_suppliers'),
            iDlg: $('labInvItemDialog'), iForm: $('labInvItemForm'), iTitle: $('labInvItemModalTitle'), iSub: $('labInvItemModalSubtitle'),
            iClose: $('labInvItemModalClose'), iCancel: $('labInvItemCancel'), iErr: $('labInvItemError'),
            iId: $('lab_inv_item_id'), iName: $('lab_inv_item_name'), iNameErr: $('lab_inv_item_name_err'), iSku: $('lab_inv_item_sku'),
            iCategory: $('lab_inv_item_category'), iQty: $('lab_inv_item_quantity'), iQtyHint: $('lab_inv_qty_hint'),
            iMin: $('lab_inv_item_min_stock'), iUnit: $('lab_inv_item_unit'), iPack: $('lab_inv_item_pack'), iQtyPack: $('lab_inv_item_qty_per_pack'), iExpiry: $('lab_inv_item_expiry'),
            iSupplier: $('lab_inv_item_supplier'), iLocation: $('lab_inv_item_location'),
            iSave: $('labInvItemSave'), iSpinner: $('labInvItemSpinner'), iSaveLabel: $('labInvItemSaveLabel'),
            sDlg: $('labInvStockDialog'), sForm: $('labInvStockForm'), sTitle: $('labInvStockTitle'), sSub: $('labInvStockSubtitle'),
            sClose: $('labInvStockClose'), sCancel: $('labInvStockCancel'), sErr: $('labInvStockError'),
            sId: $('lab_inv_stock_id'), sType: $('lab_inv_stock_type'), sItem: $('labInvStockItemName'), sPrev: $('labInvStockPrevQty'),
            sQtyLabel: $('lab_inv_stock_qty_label'), sQty: $('lab_inv_stock_qty'), sQtyHelp: $('labInvStockQtyHelp'), sNew: $('labInvStockNewQty'),
            sMinus: $('labInvStockQtyMinus'), sPlus: $('labInvStockQtyPlus'),
            sReasonLabel: $('lab_inv_stock_reason_label'), sReasonSelectWrap: $('labInvStockReasonSelectWrap'),
            sReasonOtherWrap: $('labInvStockReasonOtherWrap'), sReasonTextWrap: $('labInvStockReasonTextWrap'),
            sReasonSelect: $('lab_inv_stock_reason_select'), sReasonOther: $('lab_inv_stock_reason_other'), sReason: $('lab_inv_stock_reason'),
            sRef: $('lab_inv_stock_ref'), sRefRegen: $('labInvStockRefRegen'),
            sSave: $('labInvStockSave'), sSpinner: $('labInvStockSpinner'), sSaveLabel: $('labInvStockSaveLabel'),
            dDlg: $('labInvDamageDialog'), dForm: $('labInvDamageForm'), dClose: $('labInvDamageClose'), dCancel: $('labInvDamageCancel'),
            dErr: $('labInvDamageError'), dId: $('lab_inv_damage_id'), dItem: $('lab_inv_damage_item'),
            dStock: $('labInvDamageCurrentStock'), dQty: $('lab_inv_damage_qty'), dQtyUnit: $('labInvDamageQtyUnit'),
            dType: $('lab_inv_damage_type'), dDate: $('lab_inv_damage_date'), dLocation: $('lab_inv_damage_location'),
            dDesc: $('lab_inv_damage_desc'), dRef: $('lab_inv_damage_ref'),
            dPhoto: $('lab_inv_damage_photo'), dPhotoImg: $('labInvDamagePhotoImg'), dPhotoIcon: $('labInvDamagePhotoIcon'),
            dPhotoPick: $('labInvDamagePhotoPick'), dPhotoRemove: $('labInvDamagePhotoRemove'),
            dSave: $('labInvDamageSave'), dSpinner: $('labInvDamageSpinner'),
            dateBtn: $('labInvDateBtn'), datePopover: $('labInvDatePopover'), dateBtnLabel: $('labInvDateBtnLabel'),
            dateClear: $('labInvDateClear'), dateApply: $('labInvDateApply')
        }
        if (!el.state || !el.iForm || !el.sForm || !el.dForm) return

        var S = { page: 1, lastPage: 1, total: 0, from: 0, to: 0, rows: [], token: 0, itemSaving: false, stockSaving: false, damageSaving: false }
        var searchTimer = null

        // ---------- helpers ----------
        function esc(v) {
            return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;')
        }
        function fmt(n) { var v = Number(n); return isNaN(v) ? '0' : v.toLocaleString('en-US') }
        function dash() { return '<span class="text-slate-400">-</span>' }
        function toast(msg, type) { if (msg && typeof showToast === 'function') showToast(msg, type) }
        function apiJson(url, opts) {
            return apiFetch(url, opts).then(function (r) {
                return r.json().catch(function () { return null }).then(function (d) { return { ok: r.ok, data: d } })
            })
        }
        function readMsg(res, fallback) {
            var d = res && res.data
            if (d && d.errors) {
                var key = Object.keys(d.errors)[0]
                if (key && d.errors[key] && d.errors[key][0]) return String(d.errors[key][0])
            }
            return d && d.message ? String(d.message) : fallback
        }
        function itemId(item) { return item.item_id != null ? item.item_id : item.id }
        function findItem(id) {
            return S.rows.filter(function (i) { return String(itemId(i)) === String(id) })[0] || null
        }

        var ICON_BOX = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>'
        var BTN_PRIMARY = 'inline-flex items-center justify-center h-9 px-4 rounded-lg bg-brand text-white text-[0.78rem] font-semibold hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright'
        var BTN_GHOST = 'inline-flex items-center justify-center h-9 px-4 rounded-lg border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright'

        var CATEGORY_LABELS = {
            xray_equipment: 'X-ray equipment', xray_supplies: 'X-ray supplies', lab_equipment: 'Laboratory equipment',
            lab_supplies: 'Laboratory supplies', ultrasound_equipment: 'Ultrasound equipment', ultrasound_supplies: 'Ultrasound supplies'
        }
        var CATEGORY_CLASSES = {
            xray_equipment: 'bg-sky-50 text-sky-700 border-sky-100', xray_supplies: 'bg-cyan-50 text-cyan-700 border-cyan-100',
            lab_equipment: 'bg-indigo-50 text-indigo-700 border-indigo-100', lab_supplies: 'bg-violet-50 text-violet-700 border-violet-100',
            ultrasound_equipment: 'bg-purple-50 text-purple-700 border-purple-100', ultrasound_supplies: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-100'
        }
        function categoryBadge(v) {
            var cls = CATEGORY_CLASSES[v] || 'bg-slate-50 text-slate-600 border-slate-200'
            return '<span class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-[0.7rem] font-medium border ' + cls + '">' + esc(CATEGORY_LABELS[v] || (v ? String(v) : '-')) + '</span>'
        }

        // ---------- dates / expiry ----------
        function parseDate(value) {
            if (!value) return null
            var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value))
            var d = m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : new Date(value)
            return isNaN(d.getTime()) ? null : d
        }
        function formatDate(value) {
            var d = parseDate(value)
            if (!d) return value ? esc(value) : '-'
            return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
        }
        function daysUntil(value) {
            var d = parseDate(value)
            if (!d) return null
            var today = new Date()
            today.setHours(0, 0, 0, 0)
            d.setHours(0, 0, 0, 0)
            return Math.round((d - today) / 86400000)
        }
        function expiryInfo(value) {
            var days = daysUntil(value)
            if (days === null) return null
            if (days <= 0) return { type: 'expired', days: Math.abs(days) }
            if (days <= EXPIRY_WARNING_DAYS) return { type: 'expiring_soon', days: days }
            return null
        }
        function expiryMessage(info, value) {
            if (info.type === 'expired') {
                return info.days === 0
                    ? 'Expires today (' + formatDate(value) + ')'
                    : 'Expired ' + info.days + ' day' + (info.days === 1 ? '' : 's') + ' ago (' + formatDate(value) + ')'
            }
            return 'Expires in ' + info.days + ' day' + (info.days === 1 ? '' : 's') + ' (' + formatDate(value) + ')'
        }
        function expiryCell(item) {
            if (!item.expiry_date) return dash()
            var info = expiryInfo(item.expiry_date)
            var note = ''
            if (info) {
                var text = info.type === 'expired'
                    ? (info.days === 0 ? 'Expires today' : 'Expired ' + info.days + ' day' + (info.days === 1 ? '' : 's') + ' ago')
                    : 'Expires in ' + info.days + ' day' + (info.days === 1 ? '' : 's')
                note = '<div class="text-[0.72rem] font-medium ' + (info.type === 'expired' ? 'text-red-600' : 'text-amber-700') + '">' + esc(text) + '</div>'
            }
            return '<div class="text-ink whitespace-nowrap">' + formatDate(item.expiry_date) + '</div>' + note
        }

        function stockStatus(item) {
            var qty = Number(item.quantity != null ? item.quantity : 0)
            var min = Number(item.min_stock != null ? item.min_stock : 0)
            if (isNaN(qty)) qty = 0
            if (isNaN(min)) min = 0
            if (qty <= 0) return 'out_of_stock'
            var exp = expiryInfo(item.expiry_date)
            if (exp) return exp.type
            if (min > 0 && qty <= min) return 'low_stock'
            return 'in_stock'
        }
        var STATUS_LABELS = { in_stock: 'In stock', low_stock: 'Low stock', out_of_stock: 'Out of stock', expired: 'Expired', expiring_soon: 'Expiring soon' }
        var STATUS_CLASSES = {
            in_stock: 'bg-emerald-50 text-emerald-700 border-emerald-100', low_stock: 'bg-amber-50 text-amber-700 border-amber-100',
            out_of_stock: 'bg-slate-100 text-slate-500 border-slate-200', expired: 'bg-red-50 text-red-700 border-red-100',
            expiring_soon: 'bg-orange-50 text-orange-700 border-orange-100'
        }
        function statusBadge(v) {
            return '<span class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-[0.7rem] font-medium border ' + (STATUS_CLASSES[v] || 'bg-slate-50 text-slate-600 border-slate-200') + '">' + esc(STATUS_LABELS[v] || '-') + '</span>'
        }
        function rowStyle(item) {
            var exp = expiryInfo(item.expiry_date)
            if (!exp) return ''
            return exp.type === 'expired'
                ? ' style="background-color:#fef2f2;box-shadow:inset 3px 0 0 #ef4444"'
                : ' style="background-color:#fefce8;box-shadow:inset 3px 0 0 #eab308"'
        }

        // ---------- notifications ----------
        function publishExpiryAlerts(alerts) {
            window.labInventoryAlerts = alerts
            document.dispatchEvent(new CustomEvent('lab-inv:expiry-alerts', { detail: alerts }))
            if (typeof window.renderLabNotifications === 'function') window.renderLabNotifications(alerts)
        }
        function loadExpiryAlerts() {
            apiJson(itemsUrl + '?per_page=200&page=1', { method: 'GET' }).then(function (res) {
                if (!res.ok) return
                var list = res.data && Array.isArray(res.data.data) ? res.data.data : []
                var alerts = []
                list.forEach(function (item) {
                    var info = expiryInfo(item.expiry_date)
                    if (!info) return
                    alerts.push({
                        id: itemId(item), name: item.name || '-', sku: item.sku || '', location: item.location || '',
                        expiry_date: item.expiry_date, type: info.type, days: info.days,
                        message: expiryMessage(info, item.expiry_date)
                    })
                })
                alerts.sort(function (a, b) {
                    if (a.type !== b.type) return a.type === 'expired' ? -1 : 1
                    return a.type === 'expired' ? b.days - a.days : a.days - b.days
                })
                publishExpiryAlerts(alerts)
            }).catch(function () {})
        }

        function loadStats() {
            apiJson(statsUrl, { method: 'GET' }).then(function (res) {
                if (!res.ok) return
                var d = res.data || {}
                el.statTotal.textContent = fmt(d.total_items)
                el.statLow.textContent = fmt(d.low_stock)
                el.statExpiring.textContent = fmt(d.expiring_soon)
                el.statExpired.textContent = fmt(d.expired)
                el.statSuppliers.textContent = fmt(d.total_suppliers)
            }).catch(function () {})
        }

        // ---------- list states ----------
        function show(kind, html) {
            var rows = kind === 'rows'
            el.list.classList.toggle('hidden', !rows)
            el.state.classList.toggle('hidden', rows)
            el.state.setAttribute('aria-busy', kind === 'loading' ? 'true' : 'false')
            if (!rows) el.state.innerHTML = html
        }
        function stateBox(title, body, actions) {
            return '<div class="flex flex-col items-center gap-2 px-4 text-center py-14">' +
                '<div class="flex items-center justify-center rounded-full w-11 h-11 bg-slate-100 text-slate-400">' + ICON_BOX + '</div>' +
                '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
                '<div class="text-[0.8rem] text-slate-500 max-w-sm">' + body + '</div>' +
                (actions ? '<div class="flex items-center gap-2 mt-2">' + actions + '</div>' : '') + '</div>'
        }
        function skeleton() {
            var out = ''
            for (var i = 0; i < 6; i++) {
                out += '<div class="flex items-center gap-4 px-5 py-4 border-b border-line last:border-0">' +
                    '<span class="block w-40 h-4 skeleton"></span><span class="block h-6 rounded-full skeleton w-28"></span>' +
                    '<span class="flex-1 block h-4 skeleton"></span><span class="block w-20 h-6 rounded-full skeleton"></span></div>'
            }
            return out
        }
        function hasFilters() {
            return !!(el.search.value.trim() || el.category.value || el.status.value || el.dateFrom.value || el.dateTo.value)
        }
        function syncFilterUi() {
            el.clear.classList.toggle('hidden', !hasFilters())
            el.clear.style.display = hasFilters() ? '' : 'none'
            document.querySelectorAll('.lab-stat').forEach(function (card) {
                var f = card.getAttribute('data-stat-filter')
                var on = f !== '' && f === el.status.value
                card.setAttribute('aria-pressed', on ? 'true' : 'false')
                card.classList.toggle('border-brand-bright', on)
                card.classList.toggle('ring-2', on)
                card.classList.toggle('ring-brand-bright', on)
            })
        }

        // ---------- list loading ----------
        function query(page) {
            var p = ['per_page=' + PER_PAGE, 'page=' + encodeURIComponent(page || 1)]
            if (el.category.value) p.push('category=' + encodeURIComponent(el.category.value))
            if (el.status.value) p.push('status=' + encodeURIComponent(el.status.value))
            var q = el.search.value.trim()
            if (q) p.push('search=' + encodeURIComponent(q))
            
            // Send date and the filter_by flag to trigger transaction checking in backend
            if (el.dateFrom.value || el.dateTo.value) {
                if (el.dateFrom.value) p.push('date_from=' + encodeURIComponent(el.dateFrom.value))
                if (el.dateTo.value) p.push('date_to=' + encodeURIComponent(el.dateTo.value))
                p.push('filter_by=transactions')
            }
            
            p.push('sort=name_asc')
            return p.join('&')
        }

        function load(page) {
            syncFilterUi()
            var token = ++S.token
            show('loading', skeleton())

            apiJson(itemsUrl + '?' + query(page), { method: 'GET' }).then(function (res) {
                if (token !== S.token) return
                if (!res.ok || !res.data) { fail(); return }
                var d = res.data
                S.rows = Array.isArray(d.data) ? d.data : []
                S.page = Number(d.current_page) || 1
                S.lastPage = Number(d.last_page) || 1
                S.total = Number(d.total) || 0
                var per = Number(d.per_page) || PER_PAGE
                S.from = Number(d.from) || (S.rows.length ? (S.page - 1) * per + 1 : 0)
                S.to = Number(d.to) || (S.from + S.rows.length - 1)
                render()
            }).catch(function () { if (token === S.token) fail() })
        }

        function fail() {
            S.rows = []
            el.count.innerHTML = '&nbsp;'; el.pager.innerHTML = ''
            show('error', stateBox('Could not load the inventory', 'Check your connection and try again.', '<button type="button" data-state="retry" class="' + BTN_PRIMARY + '">Try again</button>'))
        }

        // ---------- list rendering ----------
        function actionButtons(id) {
            var base = 'inline-flex items-center justify-center h-8 px-3 rounded-lg border text-[0.75rem] font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright '
            var editBtn = '<button type="button" data-action="edit" data-id="' + esc(id) + '" class="' + base + 'border-slate-200 bg-white text-ink hover:border-brand-bright hover:text-brand">Edit</button>'
            var menuBtn = '<div class="relative" data-menu>' +
                '<button type="button" data-action="menu" data-id="' + esc(id) + '" aria-haspopup="true" aria-expanded="false" aria-label="More actions" ' +
                'class="inline-flex items-center justify-center w-8 h-8 bg-white border rounded-lg border-slate-200 text-slate-500 hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>' +
                '</button>' +
                '<div data-menu-panel class="absolute right-0 z-20 hidden w-40 py-1 mt-1 bg-white border shadow-lg rounded-xl border-slate-200">' +
                    '<button type="button" data-action="stockin" data-id="' + esc(id) + '" class="w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-emerald-700 hover:bg-emerald-50">Stock in</button>' +
                    '<button type="button" data-action="adjust" data-id="' + esc(id) + '" class="w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-amber-800 hover:bg-amber-50">Adjust</button>' +
                    '<button type="button" data-action="damage" data-id="' + esc(id) + '" class="w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-red-700 hover:bg-red-50">Damage</button>' +
                '</div>' +
            '</div>'
            return editBtn + menuBtn
        }
        function itemCell(item) {
            return '<div class="font-semibold text-[0.82rem] text-ink">' + esc(item.name || '-') + '</div>' +
                (item.sku ? '<div class="text-[0.75rem] text-slate-500">SKU ' + esc(item.sku) + '</div>' : '')
        }
        // mobile card - allows 0
        function stockCell(item) {
            var min = Number(item.min_stock)
            var pack = Number(item.pack_size) || 1
            var qppRaw = Number(item.quantity_per_pack)
            var qpp = isNaN(qppRaw) ? 0 : qppRaw
            return '<div class="font-semibold text-ink tabular-nums whitespace-nowrap">' + fmt(item.quantity) +
                (item.unit ? ' <span class="font-normal text-slate-400">' + esc(item.unit) + '</span>' : '') + '</div>' +
                (pack > 1 ? '<div class="text-[0.72rem] text-slate-400">Pack size ' + fmt(pack) + ' pcs / ' + esc(item.unit || 'unit') + '</div>' : '') +
                (pack > 1 ? '<div class="text-[0.72rem] text-slate-400">Quantity per pack ' + fmt(qpp) + '</div>' : '') +
                (min > 0 ? '<div class="text-[0.72rem] text-slate-400">Min ' + fmt(min) + '</div>' : '')
        }
        function quantityCell(item) {
            var min = Number(item.min_stock)
            return '<div class="font-semibold text-ink tabular-nums whitespace-nowrap">' + fmt(item.quantity) +
                (item.unit ? ' <span class="font-normal text-slate-400">' + esc(item.unit) + '</span>' : '') + '</div>' +
                (min > 0 ? '<div class="text-[0.72rem] text-slate-400">Min ' + fmt(min) + '</div>' : '')
        }
        function stockLevelCell(item) {
            var min = Number(item.min_stock)
            var unit = item.unit ? '<div class="text-slate-600">' + esc(item.unit) + '</div>' : ''
            var minText = min > 0 ? '<div class="text-[0.72rem] text-slate-400">Min ' + fmt(min) + '</div>' : ''
            return (unit || minText) ? unit + minText : dash()
        }
        function packSizeCell(item) {
            var pack = Number(item.pack_size) || 1
            return '<div class="font-semibold text-ink tabular-nums whitespace-nowrap">' + fmt(pack) + (pack === 1 ? ' pc' : ' pcs') + '</div>' +
                '<div class="text-[0.72rem] text-slate-400">per ' + esc(item.unit || 'unit') + '</div>'
        }
        // desktop table - allows 0
        function qtyPerPackCell(item) {
            var raw = Number(item.quantity_per_pack)
            var qpp = isNaN(raw) ? 0 : raw
            return '<div class="font-semibold text-ink tabular-nums whitespace-nowrap">' + fmt(qpp) + '</div>' +
                '<div class="text-[0.72rem] text-slate-400">per pack</div>'
        }
        function supplierCell(item) {
            if (!item.supplier && !item.location) return dash()
            return (item.supplier ? '<div class="text-slate-700">' + esc(item.supplier) + '</div>' : '') +
                (item.location ? '<div class="text-[0.75rem] text-slate-500">' + esc(item.location) + '</div>' : '')
        }

        function render() {
            if (!S.rows.length) {
                el.count.innerHTML = '&nbsp;'; el.pager.innerHTML = ''
                if (hasFilters()) {
                    show('empty', stateBox('No items match', 'Try a different search, date range or clear the filters.', '<button type="button" data-state="clear" class="' + BTN_GHOST + '">Clear filters</button>'))
                } else {
                    show('empty', stateBox('No inventory items yet', 'Add the first item to start tracking stock.', '<button type="button" data-state="add" class="' + BTN_PRIMARY + '">Add item</button>'))
                }
                return
            }

            var table = '', cards = ''
            S.rows.forEach(function (item) {
                var id = itemId(item)
                var status = stockStatus(item)
                var style = rowStyle(item)
                table += '<tr class="align-top border-b border-line last:border-0"' + style + '>' +
                    '<td class="py-3 px-4 min-w-[170px]">' + itemCell(item) + '</td>' +
                    '<td class="px-4 py-3">' + categoryBadge(item.category) + '</td>' +
                    '<td class="py-3 px-4 text-[0.8rem]">' + quantityCell(item) + '</td>' +
                    '<td class="py-3 px-4 text-[0.8rem]">' + packSizeCell(item) + '</td>' +
                    '<td class="py-3 px-4 text-[0.8rem]">' + qtyPerPackCell(item) + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem]">' + expiryCell(item) + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] min-w-[140px]">' + supplierCell(item) + '</td>' +
                    '<td class="px-4 py-3">' + statusBadge(status) + '</td>' +
                    '<td class="px-4 py-3"><div class="flex items-center justify-end gap-1.5 flex-wrap">' + actionButtons(id) + '</div></td></tr>'

                cards += '<div class="p-4 space-y-2 border-b border-line last:border-0"' + style + '>' +
                    '<div class="flex items-start justify-between gap-3"><div class="min-w-0">' + itemCell(item) + '</div>' + statusBadge(status) + '</div>' +
                    '<div>' + categoryBadge(item.category) + '</div>' +
                    '<div class="text-[0.8rem]">' + stockCell(item) + '</div>' +
                    (item.expiry_date ? '<div class="text-[0.78rem]">' + expiryCell(item) + '</div>' : '') +
                    (item.supplier || item.location ? '<div class="text-[0.78rem]">' + supplierCell(item) + '</div>' : '') +
                    '<div class="flex items-center gap-1.5 flex-wrap pt-1">' + actionButtons(id) + '</div></div>'
            })
            el.body.innerHTML = table
            el.cards.innerHTML = cards
            show('rows')
            el.count.textContent = 'Showing ' + fmt(S.from) + '\u2013' + fmt(S.to) + ' of ' + fmt(S.total) + ' item' + (S.total === 1 ? '' : 's')
            renderPager()
        }

        function renderPager() {
            var total = S.lastPage, cur = S.page
            if (total <= 1) { el.pager.innerHTML = ''; return }
            var set = {}
            ;[1, total, cur - 1, cur, cur + 1].forEach(function (n) { if (n >= 1 && n <= total) set[n] = true })
            var nums = Object.keys(set).map(Number).sort(function (a, b) { return a - b })
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var on = base + 'border-slate-200 bg-white text-slate-600 hover:bg-brand-soft hover:border-brand-bright hover:text-brand'
            var off = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var act = base + 'bg-brand text-white border-transparent'
            var html = '<button type="button" data-page="' + (cur - 1) + '" class="' + (cur === 1 ? off : on) + '"' + (cur === 1 ? ' disabled' : '') + '>\u2039 Prev</button>'
            var prev = 0
            nums.forEach(function (n) {
                if (prev && n - prev > 1) html += '<span class="px-1 text-slate-400" aria-hidden="true">\u2026</span>'
                html += '<button type="button" data-page="' + n + '" class="' + (n === cur ? act : on) + '"' + (n === cur ? ' aria-current="page"' : '') + '>' + n + '</button>'
                prev = n
            })
            html += '<button type="button" data-page="' + (cur + 1) + '" class="' + (cur === total ? off : on) + '"' + (cur === total ? ' disabled' : '') + '>Next \u203A</button>'
            el.pager.innerHTML = html
        }

        // ---------- list events ----------
        function closeAllMenus() {
            document.querySelectorAll('[data-menu-panel]').forEach(function (p) { p.classList.add('hidden') })
            document.querySelectorAll('button[data-action="menu"]').forEach(function (b) { b.setAttribute('aria-expanded', 'false') })
        }
        function toggleMenu(btn) {
            var wrap = btn.closest ? btn.closest('[data-menu]') : null
            if (!wrap) return
            var panel = wrap.querySelector('[data-menu-panel]')
            var isOpen = panel && !panel.classList.contains('hidden')
            closeAllMenus()
            if (panel && !isOpen) {
                panel.classList.remove('hidden')
                btn.setAttribute('aria-expanded', 'true')
            }
        }
        function onRowClick(e) {
            var b = e.target.closest ? e.target.closest('button[data-action]') : null
            if (!b) return
            var id = b.getAttribute('data-id'), a = b.getAttribute('data-action')

            if (a === 'menu') { toggleMenu(b); return }
            closeAllMenus()

            if (a === 'edit') openEdit(id)
            else if (a === 'stockin') openStock(id, 'in')
            else if (a === 'adjust') openStock(id, 'adjustment')
            else if (a === 'damage') openDamage(id)
        }
        el.body.addEventListener('click', onRowClick)
        el.cards.addEventListener('click', onRowClick)

        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('[data-menu]')) return
            closeAllMenus()
        })
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAllMenus()
        })

        el.state.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-state]') : null
            if (!b) return
            var k = b.getAttribute('data-state')
            if (k === 'retry') load(S.page)
            else if (k === 'add') openAdd()
            else if (k === 'clear') clearFilters()
        })
        el.pager.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-page]') : null
            if (!b || b.disabled) return
            load(parseInt(b.getAttribute('data-page'), 10) || 1)
        })
        function clearFilters() {
            el.search.value = ''; el.category.value = ''; el.status.value = ''
            el.dateFrom.value = ''; el.dateTo.value = ''
            el.dateFrom.max = ''; el.dateTo.min = ''
            syncDateBtnLabel()
            load(1)
        }
        el.clear.addEventListener('click', clearFilters)
        el.search.addEventListener('input', function () {
            clearTimeout(searchTimer)
            searchTimer = setTimeout(function () { load(1) }, 300)
        })
        el.category.addEventListener('change', function () { load(1) })
        el.status.addEventListener('change', function () { load(1) })

        // "To" cannot be earlier than "From" and vice versa.
        function onDateChange() {
            el.dateTo.min = el.dateFrom.value || ''
            el.dateFrom.max = el.dateTo.value || ''
            syncDateBtnLabel()
            load(1)
        }
        el.dateFrom.addEventListener('change', onDateChange)
        el.dateTo.addEventListener('change', onDateChange)

        document.querySelectorAll('.lab-stat').forEach(function (card) {
            card.addEventListener('click', function () {
                var f = card.getAttribute('data-stat-filter')
                el.status.value = (f && el.status.value === f) ? '' : f
                load(1)
            })
        })

        // ---------- date popover ----------
        function syncDateBtnLabel() {
            var f = el.dateFrom.value, t = el.dateTo.value
            if (!f && !t) { el.dateBtnLabel.textContent = 'Movement Date'; return }
            if (f && t) { el.dateBtnLabel.textContent = formatDate(f) + ' \u2013 ' + formatDate(t); return }
            if (f) { el.dateBtnLabel.textContent = 'From ' + formatDate(f); return }
            el.dateBtnLabel.textContent = 'Until ' + formatDate(t)
        }
        function closeDatePopover() {
            el.datePopover.classList.add('hidden')
            el.dateBtn.setAttribute('aria-expanded', 'false')
        }
        el.dateBtn.addEventListener('click', function (e) {
            e.stopPropagation()
            var open = !el.datePopover.classList.contains('hidden')
            el.datePopover.classList.toggle('hidden', open)
            el.dateBtn.setAttribute('aria-expanded', open ? 'false' : 'true')
        })
        el.dateApply.addEventListener('click', function () {
            closeDatePopover()
            syncDateBtnLabel()
            load(1)
        })
        el.dateClear.addEventListener('click', function () {
            el.dateFrom.value = ''
            el.dateTo.value = ''
            el.dateFrom.max = ''
            el.dateTo.min = ''
            syncDateBtnLabel()
            closeDatePopover()
            load(1)
        })
        document.addEventListener('click', function (e) {
            if (el.datePopover.classList.contains('hidden')) return
            if (el.datePopover.contains(e.target) || el.dateBtn.contains(e.target)) return
            closeDatePopover()
        })
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDatePopover()
        })

        // ---------- add / edit item ----------
        function openDlg(d) { if (d && !d.open) d.showModal() }
        function closeDlg(d) { if (d && d.open) d.close() }

        function setItemError(msg) { el.iErr.textContent = msg || ''; el.iErr.classList.toggle('hidden', !msg) }
        function setNameInvalid(bad) {
            el.iNameErr.classList.toggle('hidden', !bad)
            el.iName.setAttribute('aria-invalid', bad ? 'true' : 'false')
            el.iName.classList.toggle('border-red-400', bad)
        }
        function setItemSaving(on) {
            S.itemSaving = on
            el.iSave.disabled = on
            el.iCancel.disabled = on
            el.iSpinner.classList.toggle('hidden', !on)
        }
        function resetItemForm() {
            el.iId.value = ''; el.iName.value = ''; el.iSku.value = ''; el.iCategory.value = 'xray_equipment'
            el.iQty.value = ''; el.iQty.disabled = false; el.iQtyHint.classList.add('hidden')
            el.iMin.value = ''; el.iUnit.value = 'Piece'; el.iPack.value = '1'; el.iQtyPack.value = '1'; el.iExpiry.value = ''; el.iLocation.value = ''; el.iSupplier.value = ''
            setItemError(''); setNameInvalid(false); setItemSaving(false)
        }

        function openAdd() {
            resetItemForm()
            el.iTitle.textContent = 'Add item'
            el.iSub.textContent = 'Only the item name is required.'
            el.iSaveLabel.textContent = 'Save item'
            openDlg(el.iDlg)
            el.iName.focus()
        }

        function openEdit(id) {
            var item = findItem(id)
            if (!item) { toast('Unable to find the selected item.', 'error'); return }
            resetItemForm()
            el.iId.value = itemId(item)
            el.iName.value = item.name || ''
            el.iSku.value = item.sku || ''
            el.iCategory.value = item.category || 'xray_equipment'
            el.iQty.value = item.quantity != null ? item.quantity : ''
            el.iQty.disabled = true
            el.iQtyHint.classList.remove('hidden')
            el.iMin.value = item.min_stock != null ? item.min_stock : ''
            el.iUnit.value = item.unit || 'Piece'
            el.iPack.value = Number(item.pack_size) >= 1 ? item.pack_size : 1
            var qpp = Number(item.quantity_per_pack)
            el.iQtyPack.value = isNaN(qpp) ? 1 : qpp
            el.iExpiry.value = item.expiry_date ? String(item.expiry_date).slice(0, 10) : ''
            el.iLocation.value = item.location || ''
            el.iSupplier.value = item.supplier || ''
            el.iTitle.textContent = 'Edit item'
            el.iSub.textContent = item.name || ''
            el.iSaveLabel.textContent = 'Save changes'
            openDlg(el.iDlg)
            el.iName.focus()
        }

        function wholeNumber(input) {
            var raw = String(input.value || '').trim()
            if (raw === '') return 0
            var n = Number(raw)
            return isNaN(n) || n < 0 || Math.floor(n) !== n ? NaN : n
        }

        el.iForm.addEventListener('submit', function (e) {
            e.preventDefault()
            if (S.itemSaving) return
            setItemError('')

            var name = el.iName.value.trim()
            if (!name) { setNameInvalid(true); el.iName.focus(); return }
            setNameInvalid(false)

            var qty = wholeNumber(el.iQty), min = wholeNumber(el.iMin)
            if (isNaN(qty)) { setItemError('Quantity must be a whole number of 0 or more.'); el.iQty.focus(); return }
            if (isNaN(min)) { setItemError('Minimum stock must be a whole number of 0 or more.'); el.iMin.focus(); return }
            var pack = wholeNumber(el.iPack)
            if (isNaN(pack) || pack < 1) { setItemError('Pack size must be a whole number of 1 or more.'); el.iPack.focus(); return }
            var qtyPerPack = wholeNumber(el.iQtyPack)
            if (isNaN(qtyPerPack) || qtyPerPack < 0) { setItemError('Quantity per pack must be a whole number of 0 or more.'); el.iQtyPack.focus(); return }

            var payload = {
                item_name: name,
                sku: el.iSku.value.trim(),
                category: el.iCategory.value,
                quantity: qty,
                min_stock_level: min,
                pack_size: pack,
                quantity_per_pack: qtyPerPack,
                unit: el.iUnit.value.trim(),
                expiry_date: el.iExpiry.value || null,
                location: el.iLocation.value.trim(),
                supplier: el.iSupplier.value.trim()
            }

            var id = el.iId.value
            var isEdit = !!id
            setItemSaving(true)

            apiJson(isEdit ? itemsUrl + '/' + encodeURIComponent(id) : itemsUrl, {
                method: isEdit ? 'PATCH' : 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (res) {
                if (!res.ok) { setItemError(readMsg(res, 'Could not save the item. Please try again.')); return }
                closeDlg(el.iDlg)
                toast(isEdit ? 'Item updated.' : 'Item added.', 'success')
                loadStats(); load(S.page); loadExpiryAlerts()
            }).catch(function () {
                setItemError('Network error. The item was not saved.')
            }).then(function () { setItemSaving(false) })
        })
        el.iName.addEventListener('input', function () { setNameInvalid(false) })
        el.iClose.addEventListener('click', function () { closeDlg(el.iDlg) })
        el.iCancel.addEventListener('click', function () { closeDlg(el.iDlg) })
        el.add.addEventListener('click', openAdd)

        // ---------- stock in / adjustment ----------
        function setStockError(msg) { el.sErr.textContent = msg || ''; el.sErr.classList.toggle('hidden', !msg) }
        function setStockSaving(on) {
            S.stockSaving = on
            el.sSave.disabled = on
            el.sCancel.disabled = on
            el.sSpinner.classList.toggle('hidden', !on)
        }
        function stockCurrent() {
            var item = findItem(el.sId.value)
            var n = item ? Number(item.quantity != null ? item.quantity : 0) : 0
            return isNaN(n) ? 0 : n
        }
        function stockUnit() {
            var item = findItem(el.sId.value)
            return item && item.unit ? ' ' + item.unit : ''
        }
        function updateNewQty() {
            var raw = String(el.sQty.value || '').trim(), val = Number(raw)
            if (raw === '' || isNaN(val)) {
                el.sNew.textContent = 'Enter a quantity to see the new stock level.'
                el.sNew.className = 'mt-2 text-[0.82rem] text-slate-500'
                return
            }
            var next = stockCurrent() + val
            el.sNew.textContent = 'New stock: ' + fmt(next) + stockUnit()
            el.sNew.className = 'mt-2 text-[0.85rem] font-semibold ' + (next < 0 ? 'text-red-600' : 'text-slate-700')
        }
        function stepStockQty(delta) {
            var isAdj = el.sType.value === 'adjustment'
            var raw = String(el.sQty.value || '').trim()
            var val = raw === '' ? 0 : Number(raw)
            if (isNaN(val)) val = 0
            val += delta
            if (!isAdj && val < 1) val = 1
            if (isAdj && stockCurrent() + val < 0) val = -stockCurrent()
            el.sQty.value = String(val)
            updateNewQty()
        }

        function genRef() {
            var digits = '', letters = '', alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'
            for (var i = 0; i < 7; i++) digits += Math.floor(Math.random() * 10)
            for (var j = 0; j < 2; j++) letters += alpha.charAt(Math.floor(Math.random() * alpha.length))
            return 'REF-' + digits + letters
        }
        function fillRefs(count) {
            var codes = [], seen = {}
            while (codes.length < count) {
                var c = genRef()
                if (seen[c]) continue
                seen[c] = true; codes.push(c)
            }
            el.sRef.innerHTML = codes.map(function (c) { return '<option value="' + c + '">' + c + '</option>' }).join('')
            el.sRef.value = codes[0]
        }

        function openStock(id, type) {
            var item = findItem(id)
            if (!item) { toast('Unable to find the selected item.', 'error'); return }
            type = type === 'adjustment' ? 'adjustment' : 'in'
            var isAdj = type === 'adjustment'

            el.sId.value = id
            el.sType.value = type
            el.sQty.value = isAdj ? '0' : ''
            el.sQty.min = isAdj ? '' : '1'
            fillRefs(5)
            el.sReason.value = ''
            el.sReasonSelect.value = ''
            el.sReasonOther.value = ''
            setStockError(''); setStockSaving(false)

            el.sTitle.textContent = isAdj ? 'Adjust stock' : 'Stock in'
            el.sSub.textContent = isAdj ? 'Correct the stock count after a recount or loss.' : 'Add received stock to inventory.'
            el.sItem.textContent = item.name || 'Item'
            el.sPrev.textContent = fmt(stockCurrent()) + stockUnit()
            el.sQtyLabel.textContent = isAdj ? 'Change in stock' : 'Quantity received'
            el.sQtyHelp.textContent = isAdj ? 'Use a positive number to add or a negative number to remove.' : 'Enter a whole number of 1 or more.'
            el.sReasonSelectWrap.classList.toggle('hidden', !isAdj)
            el.sReasonTextWrap.classList.toggle('hidden', isAdj)
            el.sReasonOtherWrap.classList.add('hidden')
            el.sReasonLabel.textContent = isAdj ? 'Reason' : 'Reason (optional)'
            el.sSaveLabel.textContent = isAdj ? 'Save adjustment' : 'Add stock'
            updateNewQty()
            openDlg(el.sDlg)
            el.sQty.focus()
        }

        el.sForm.addEventListener('submit', function (e) {
            e.preventDefault()
            if (S.stockSaving) return
            setStockError('')

            var id = el.sId.value
            var isAdj = el.sType.value === 'adjustment'
            var type = isAdj ? 'adjustment' : 'in'
            var raw = String(el.sQty.value || '').trim()
            var val = Number(raw)

            if (raw === '' || isNaN(val) || Math.floor(val) !== val) {
                setStockError(isAdj ? 'Enter the change as a whole number.' : 'Enter the quantity as a whole number of at least 1.')
                el.sQty.focus(); return
            }
            if (!isAdj && val < 1) {
                setStockError('Enter the quantity as a whole number of at least 1.')
                el.sQty.focus(); return
            }

            var current = stockCurrent()
            var qtyToSend, reason

            if (isAdj) {
                if (val === 0) { setStockError('Enter a change other than 0.'); el.sQty.focus(); return }
                var newCount = current + val
                if (newCount < 0) { setStockError('This adjustment would make the stock negative.'); el.sQty.focus(); return }
                qtyToSend = newCount

                var selected = el.sReasonSelect.value
                if (!selected) { setStockError('Select a reason for the adjustment.'); el.sReasonSelect.focus(); return }
                if (selected === 'Other') {
                    reason = el.sReasonOther.value.trim()
                    if (!reason) { setStockError('Please specify the reason.'); el.sReasonOther.focus(); return }
                } else {
                    reason = selected
                }
            } else {
                qtyToSend = val
                reason = el.sReason.value.trim()
            }

            setStockSaving(true)
            apiJson(transactionsUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    inventory_id: Number(id),
                    type: type,
                    quantity: qtyToSend,
                    reference_number: el.sRef.value.trim() || null,
                    reason: reason || null
                })
            }).then(function (res) {
                if (!res.ok) { setStockError(readMsg(res, 'Could not record the transaction. Please try again.')); return }
                closeDlg(el.sDlg)
                toast(isAdj ? 'Stock adjusted.' : 'Stock added.', 'success')
                loadStats(); load(S.page); loadExpiryAlerts()
            }).catch(function () {
                setStockError('Network error. The transaction was not recorded.')
            }).then(function () { setStockSaving(false) })
        })

        el.sQty.addEventListener('input', updateNewQty)
        el.sMinus.addEventListener('click', function () { stepStockQty(-1) })
        el.sPlus.addEventListener('click', function () { stepStockQty(1) })
        el.sRefRegen.addEventListener('click', function () { fillRefs(5) })
        el.sReasonSelect.addEventListener('change', function () {
            var other = el.sReasonSelect.value === 'Other'
            el.sReasonOtherWrap.classList.toggle('hidden', !other)
            if (other) el.sReasonOther.focus()
        })
        el.sClose.addEventListener('click', function () { closeDlg(el.sDlg) })
        el.sCancel.addEventListener('click', function () { closeDlg(el.sDlg) })

        // ---------- report damaged inventory ----------
        var damagePhoto = null
        var MAX_PHOTO_BYTES = 5 * 1024 * 1024

        function setDamageError(msg) { el.dErr.textContent = msg || ''; el.dErr.classList.toggle('hidden', !msg) }
        function setDamageSaving(on) {
            S.damageSaving = on
            el.dSave.disabled = on
            el.dCancel.disabled = on
            el.dSpinner.classList.toggle('hidden', !on)
        }
        function todayLocal() {
            var d = new Date()
            var m = String(d.getMonth() + 1), day = String(d.getDate())
            return d.getFullYear() + '-' + (m.length < 2 ? '0' + m : m) + '-' + (day.length < 2 ? '0' + day : day)
        }
        function damageItem() { return findItem(el.dId.value) }
        function syncDamageItemInfo() {
            var item = damageItem()
            var qty = item ? Number(item.quantity != null ? item.quantity : 0) : 0
            if (isNaN(qty)) qty = 0
            el.dStock.textContent = item ? fmt(qty) + (item.unit ? ' ' + item.unit : '') : '-'
            el.dQtyUnit.textContent = item && item.unit ? item.unit : ''
            el.dQty.max = String(qty)
        }
        function renderDamagePhoto() {
            var has = !!damagePhoto
            el.dPhotoImg.classList.toggle('hidden', !has)
            el.dPhotoIcon.classList.toggle('hidden', has)
            el.dPhotoRemove.classList.toggle('hidden', !has)
            el.dPhotoRemove.style.display = has ? '' : 'none'
            el.dPhotoPick.textContent = has ? 'Change photo' : 'Upload photo'
            el.dPhotoImg.src = has ? damagePhoto.url : ''
        }
        function clearDamagePhoto() {
            if (damagePhoto) URL.revokeObjectURL(damagePhoto.url)
            damagePhoto = null
            el.dPhoto.value = ''
            renderDamagePhoto()
        }

        function openDamage(id) {
            var item = findItem(id)
            if (!item) { toast('Unable to find the selected item.', 'error'); return }
            el.dId.value = id
            el.dItem.innerHTML = S.rows.map(function (i) {
                var iid = itemId(i)
                return '<option value="' + esc(iid) + '"' + (String(iid) === String(id) ? ' selected' : '') + '>' + esc(i.name || 'Item') + '</option>'
            }).join('')
            el.dItem.value = String(id)
            el.dQty.value = ''
            el.dType.value = 'Broken / Damaged Packaging'
            el.dDate.value = todayLocal()
            el.dDate.max = todayLocal()
            el.dLocation.value = item.location || ''
            el.dDesc.value = ''
            el.dRef.value = genRef()
            clearDamagePhoto()
            setDamageError('')
            setDamageSaving(false)
            syncDamageItemInfo()
            openDlg(el.dDlg)
            el.dQty.focus()
        }

        el.dItem.addEventListener('change', function () {
            el.dId.value = el.dItem.value
            var item = damageItem()
            if (item) el.dLocation.value = item.location || ''
            syncDamageItemInfo()
        })
        el.dPhoto.addEventListener('change', function () {
            var f = el.dPhoto.files && el.dPhoto.files[0]
            el.dPhoto.value = ''
            if (!f) return
            if (!/^image\//.test(f.type)) { setDamageError('Please choose an image file.'); return }
            if (f.size > MAX_PHOTO_BYTES) { setDamageError('The photo is larger than 5 MB.'); return }
            setDamageError('')
            if (damagePhoto) URL.revokeObjectURL(damagePhoto.url)
            damagePhoto = { file: f, url: URL.createObjectURL(f) }
            renderDamagePhoto()
        })
        el.dPhotoRemove.addEventListener('click', clearDamagePhoto)

        el.dForm.addEventListener('submit', function (e) {
            e.preventDefault()
            if (S.damageSaving) return
            setDamageError('')

            var id = el.dId.value
            var item = damageItem()
            if (!item) { setDamageError('Select an item.'); el.dItem.focus(); return }

            var raw = String(el.dQty.value || '').trim()
            var qty = Number(raw)
            if (raw === '' || isNaN(qty) || Math.floor(qty) !== qty || qty < 1) {
                setDamageError('Enter the damaged quantity as a whole number of at least 1.')
                el.dQty.focus(); return
            }
            var current = Number(item.quantity != null ? item.quantity : 0)
            if (isNaN(current)) current = 0
            if (qty > current) {
                setDamageError('The damaged quantity cannot be more than the current stock (' + fmt(current) + ').')
                el.dQty.focus(); return
            }
            if (!el.dDate.value) { setDamageError('Pick the date the damage happened.'); el.dDate.focus(); return }

            var parts = ['Damage report - ' + el.dType.value]
            var meta = ['date ' + el.dDate.value]
            if (el.dLocation.value.trim()) meta.push('location: ' + el.dLocation.value.trim())
            parts.push('(' + meta.join(', ') + ')')
            if (el.dDesc.value.trim()) parts.push('- ' + el.dDesc.value.trim())
            var reason = parts.join(' ')
            if (reason.length > 500) reason = reason.slice(0, 497) + '...'

            var formData = new FormData()
            formData.append('inventory_id', String(Number(id)))
            formData.append('type', 'damaged')
            formData.append('quantity', String(qty))
            formData.append('reason', reason)
            if (el.dRef.value) formData.append('reference_number', el.dRef.value)
            if (damagePhoto) {
                formData.append('damaged_image', damagePhoto.file, damagePhoto.file.name)
            }

            setDamageSaving(true)
            apiJson(transactionsUrl, {
                method: 'POST',
                body: formData
            }).then(function (res) {
                if (!res.ok) { setDamageError(readMsg(res, 'Could not report the damage. Please try again.')); return }
                closeDlg(el.dDlg)
                toast('Damaged stock reported.', 'success')
                loadStats(); load(S.page); loadExpiryAlerts()
            }).catch(function () {
                setDamageError('Network error. The damage report was not saved.')
            }).then(function () { setDamageSaving(false) })
        })
        el.dClose.addEventListener('click', function () { closeDlg(el.dDlg) })
        el.dCancel.addEventListener('click', function () { closeDlg(el.dDlg) })

        document.addEventListener('lab-inv:request-alerts', loadExpiryAlerts)

        syncFilterUi()
        syncDateBtnLabel()
        loadStats()
        load(1)
        loadExpiryAlerts()
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init)
    else init()
})()
</script>