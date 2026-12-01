{{-- Laboratory inventory (admin).
     Title, breadcrumb and subtitle come from the shell. Two views: the
     laboratory personnel's inventory (included as-is) and the stock-movement
     log with the admin-only override.
     API contract (unchanged):
       GET   /laboratory/inventory-transactions?page&search&type&from&to
             -> { transactions: <paginator>, summary: { stock_in, stock_out, adjustments, total } }
       PATCH /laboratory/inventory-transactions/{id}/override  { quantity, previous_quantity, new_quantity, reason }
       GET   /api/inventory/report/print?start_date&end_date&embed=1  -> HTML --}}
@php
    $card = 'bg-white border border-slate-200/70 rounded-2xl';
    $field = 'w-full h-10 rounded-lg border border-slate-200 bg-white px-3 text-base sm:text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-bright focus:border-transparent';
    $area = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-base sm:text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-bright focus:border-transparent resize-y';
    $label = 'block text-[0.78rem] font-medium text-slate-700 mb-1.5';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-brand text-white text-[13px] font-semibold transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright focus-visible:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnGhost = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60 disabled:cursor-not-allowed';
    $btnAmber = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-amber-300 bg-amber-50 text-[13px] font-semibold text-amber-800 transition-colors hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
@endphp

<style>
    .inv-clamp { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    dialog.inv-dialog { margin: auto; padding: 0; }
    dialog.inv-dialog::backdrop { background: rgba(15, 23, 42, 0.5); }
</style>

{{-- ── Tabs + report action ── --}}
<div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
    <div role="tablist" aria-label="Laboratory inventory views" class="flex flex-wrap items-center gap-2">
        <button id="adminLabInvTabInventory" type="button" role="tab" aria-selected="true" aria-controls="adminLabInvInventoryPanel"
                class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright border-brand bg-brand text-white">
            <x-lucide-package class="w-4 h-4" /> Inventory
        </button>
        <button id="adminLabInvTabTransactions" type="button" role="tab" aria-selected="false" aria-controls="adminLabInvTransactionsPanel" tabindex="-1"
                class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright border-slate-200 bg-white text-ink hover:border-brand-bright hover:text-brand">
            <x-lucide-arrow-left-right class="w-4 h-4" /> Stock movements
        </button>
    </div>
        <button type="button" id="adminLabInvReportBtn" class="{{ $btnGhost }} !h-9 my-2 self-start sm:self-auto">
            <x-lucide-clipboard-list class="w-4 h-4" />
            Generate report
        </button>
</div>

<div id="adminLabInvSection" class="{{ $card }} overflow-hidden">

    {{-- ── View 1: Inventory (same view the laboratory personnel use) ── --}}
    <div id="adminLabInvInventoryPanel" role="tabpanel" aria-labelledby="adminLabInvTabInventory" class="p-4 sm:p-5">
        @include('dashviews.laboratory.lab_inventory', ['embedded' => true])
    </div>

    {{-- ── View 2: Stock movements ── --}}
    <div id="adminLabInvTransactionsPanel" role="tabpanel" aria-labelledby="adminLabInvTabTransactions" class="hidden p-4 sm:p-5 space-y-4">

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-[0.78rem] font-medium text-mute">Units received</div>
                <div id="adminInvTxStatIn" class="mt-1.5 text-2xl font-bold tabular-nums text-emerald-700">-</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-[0.78rem] font-medium text-mute">Units used</div>
                <div id="adminInvTxStatOut" class="mt-1.5 text-2xl font-bold tabular-nums text-rose-700">-</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-[0.78rem] font-medium text-mute">Adjustments</div>
                <div id="adminInvTxStatAdj" class="mt-1.5 text-2xl font-bold tabular-nums text-amber-700">-</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-[0.78rem] font-medium text-mute">Total movements</div>
                <div id="adminInvTxStatTotal" class="mt-1.5 text-2xl font-bold tabular-nums text-ink">-</div>
            </div>
        </div>

        {{-- Filters --}}
        <div>
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1 lg:max-w-sm">
                    <label for="adminInvTxSearch" class="sr-only">Search movements</label>
                    <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input id="adminInvTxSearch" type="search" autocomplete="off" placeholder="Search item, reference or reason" class="{{ $field }} pl-9">
                </div>
                <div class="lg:w-40">
                    <label for="adminInvTxTypeFilter" class="sr-only">Movement type</label>
                    <select id="adminInvTxTypeFilter" class="{{ $field }}">
                        <option value="">All types</option>
                        <option value="in">Stock in</option>
                        <option value="out">Stock out</option>
                        <option value="adjustment">Adjustment</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label for="adminInvTxFrom" class="text-[0.78rem] text-slate-500">From</label>
                    <input id="adminInvTxFrom" type="date" class="{{ $field }} w-auto">
                    <label for="adminInvTxTo" class="text-[0.78rem] text-slate-500">To</label>
                    <input id="adminInvTxTo" type="date" class="{{ $field }} w-auto">
                </div>
                <div class="flex items-center gap-2 lg:ml-auto">
                    <button type="button" id="adminInvTxClearBtn" class="hidden {{ $btnGhost }} !h-10">Clear filters</button>
                    <button type="button" id="adminInvTxRefreshBtn" class="{{ $btnGhost }}" aria-label="Refresh movements">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                        Refresh
                    </button>
                </div>
            </div>
            <p id="adminInvTxDateErr" role="alert" class="hidden mt-2 text-[0.78rem] text-red-600">The start date is after the end date.</p>
        </div>

        {{-- List --}}
        <div class="rounded-xl border border-slate-200 overflow-hidden">
            <div id="adminInvTxState" class="hidden" aria-live="polite"></div>

            <div id="adminInvTxList">
                <div class="hidden md:block overflow-x-auto scrollbar-hidden">
                    <table class="min-w-full text-left text-xs text-slate-600">
                        <thead>
                            <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                                <th class="py-2.5 px-4 font-semibold">Date</th>
                                <th class="py-2.5 px-4 font-semibold">Item</th>
                                <th class="py-2.5 px-4 font-semibold">Type</th>
                                <th class="py-2.5 px-4 font-semibold">Quantity</th>
                                <th class="py-2.5 px-4 font-semibold">Stock</th>
                                <th class="py-2.5 px-4 font-semibold">Recorded by</th>
                                <th class="py-2.5 px-4 font-semibold">Reference and reason</th>
                                <th class="py-2.5 px-4 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminInvTxTableBody"></tbody>
                    </table>
                </div>
                <div id="adminInvTxCards" class="md:hidden"></div>
            </div>

            <div class="flex flex-col gap-3 px-4 sm:px-5 py-3.5 border-t border-line md:flex-row md:items-center md:justify-between">
                <span id="adminInvTxCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                <div id="adminInvTxPager" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>
    </div>
</div>

{{-- ── Movement details ── --}}
<dialog id="adminInvTxDetailsModal" class="inv-dialog w-[calc(100%-2rem)] max-w-xl rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="adminInvTxDetailsTitle">
    <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3">
        <div>
            <h2 id="adminInvTxDetailsTitle" class="text-base font-semibold text-slate-900">Stock movement</h2>
            <p class="text-[0.78rem] text-slate-500">What was recorded, who recorded it, and any admin correction.</p>
        </div>
        <button type="button" id="adminInvTxDetailsCloseBtn" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
            <x-lucide-x class="w-5 h-5" />
        </button>
    </div>
    <div id="adminInvTxDetailsBody" class="px-5 py-4 max-h-[60vh] overflow-y-auto"></div>
    <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-between gap-2">
        <button type="button" id="adminInvTxDetailsOverrideBtn" class="hidden {{ $btnAmber }}">
            <x-lucide-sliders-horizontal class="w-4 h-4" />
            Correct this movement
        </button>
        <button type="button" id="adminInvTxDetailsDoneBtn" class="{{ $btnPrimary }} ml-auto">Done</button>
    </div>
</dialog>

{{-- ── Override a movement ── --}}
<dialog id="adminInvTxOverrideModal" class="inv-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="adminInvTxOverrideTitle">
    <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3">
        <div>
            <h2 id="adminInvTxOverrideTitle" class="text-base font-semibold text-slate-900">Correct stock movement</h2>
            <p class="text-[0.78rem] text-slate-500">The original figures stay in the audit trail, and the item's stock on hand is realigned.</p>
        </div>
        <button type="button" id="adminInvTxOverrideCloseBtn" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
            <x-lucide-x class="w-5 h-5" />
        </button>
    </div>

    <div class="px-5 py-4 space-y-4 max-h-[70vh] overflow-y-auto">
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[0.8rem] text-slate-600">
            <div id="adminInvTxOverrideItem" class="font-semibold text-slate-900">-</div>
            <div id="adminInvTxOverrideRecorded" class="mt-0.5">-</div>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div>
                <label for="adminInvTxOverrideQty" class="{{ $label }}">Quantity</label>
                <input id="adminInvTxOverrideQty" type="number" min="0" step="1" inputmode="numeric" class="{{ $field }}">
            </div>
            <div>
                <label for="adminInvTxOverridePrev" class="{{ $label }}">Stock before</label>
                <input id="adminInvTxOverridePrev" type="number" min="0" step="1" inputmode="numeric" class="{{ $field }}">
            </div>
            <div>
                <label for="adminInvTxOverrideNew" class="{{ $label }}">Stock after</label>
                <input id="adminInvTxOverrideNew" type="number" min="0" step="1" inputmode="numeric" class="{{ $field }}">
            </div>
        </div>

        <p id="adminInvTxOverrideHint" class="text-[0.78rem] text-slate-500"></p>
        <p id="adminInvTxOverridePreview" role="status" class="text-[0.82rem] font-medium"></p>

        <div>
            <label for="adminInvTxOverrideReason" class="{{ $label }}">Reason for the correction <span class="text-red-600" aria-hidden="true">*</span></label>
            <textarea id="adminInvTxOverrideReason" rows="3" maxlength="500" class="{{ $area }}" placeholder="e.g. Mistyped quantity: the delivery slip shows 20, not 200"></textarea>
            <p id="adminInvTxOverrideReasonErr" class="hidden mt-1 text-[0.75rem] text-red-600">Enter a reason so the change can be audited.</p>
        </div>

        <div id="adminInvTxOverrideFeedback" role="alert" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.8rem] text-red-700"></div>
    </div>

    <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-end gap-2">
        <button type="button" id="adminInvTxOverrideCancelBtn" class="{{ $btnGhost }}">Cancel</button>
        <button type="button" id="adminInvTxOverrideSubmitBtn" class="{{ $btnPrimary }}">
            <span id="adminInvTxOverrideSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
            Save correction
        </button>
    </div>
</dialog>

{{-- ── Inventory report ── --}}
<dialog id="adminLabInvReportModal" class="inv-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="adminLabInvReportModalTitle">
    <div class="flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3">
            <div>
                <h2 id="adminLabInvReportModalTitle" class="text-base font-semibold text-slate-900">Generate inventory report</h2>
                <p id="adminLabInvReportModalSubtitle" class="text-[0.78rem] text-slate-500">Pick the dates to cover. For a single day, use the same date twice.</p>
            </div>
            <button type="button" id="adminLabInvReportModalCloseBtn" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <div id="adminLabInvReportForm" class="px-5 py-4 space-y-4 overflow-y-auto">
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Quick ranges">
                <button type="button" data-preset="today" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Today</button>
                <button type="button" data-preset="week" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Last 7 days</button>
                <button type="button" data-preset="month" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">This month</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="adminLabInvReportStartDate" class="{{ $label }}">From</label>
                    <input id="adminLabInvReportStartDate" type="date" class="{{ $field }}">
                </div>
                <div>
                    <label for="adminLabInvReportEndDate" class="{{ $label }}">To</label>
                    <input id="adminLabInvReportEndDate" type="date" class="{{ $field }}">
                </div>
            </div>
            <div id="adminLabInvReportFeedback" role="alert" class="hidden rounded-lg border px-3 py-2 text-[0.8rem]"></div>
        </div>

        <div id="adminLabInvReportPreviewWrap" class="hidden px-5 py-4 flex-1 min-h-0">
            <div class="overflow-hidden rounded-xl border border-slate-200">
                <iframe id="adminLabInvReportPreviewFrame" title="Inventory report preview" class="block w-full h-[68vh] bg-white"></iframe>
            </div>
        </div>

        <div id="adminLabInvReportInitialActions" class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-end gap-2">
            <button type="button" id="adminLabInvReportCancelBtn" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="adminLabInvReportSubmitBtn" class="{{ $btnPrimary }}">Generate report</button>
        </div>

        <div id="adminLabInvReportPreviewActions" class="hidden px-5 py-4 border-t border-line bg-slate-50/60 items-center justify-between gap-2">
            <button type="button" id="adminLabInvReportResetBtn" class="{{ $btnGhost }}">Change dates</button>
            <div class="flex items-center gap-2">
                <button type="button" id="adminLabInvReportPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                <button type="button" id="adminLabInvReportPrintBtn" class="{{ $btnPrimary }}">Print or save as PDF</button>
            </div>
        </div>
    </div>
</dialog>

<script>
;(function () {
    function init() {
        var ENDPOINT = "{{ url('/laboratory/inventory-transactions') }}"
        var REPORT_URL = "{{ url('/api/inventory/report/print') }}"
        var apiBasePath = "{{ request()->getBasePath() }}"

        // Overriding is an administrative correction: offered to admins only
        // (the route enforces the same).
        var canOverride = String(window.__dashboardRole || '').toLowerCase() === 'admin'

        var TYPE_META = {
            'in': { label: 'Stock in', cls: 'bg-emerald-50 text-emerald-700 border-emerald-100' },
            'out': { label: 'Stock out', cls: 'bg-rose-50 text-rose-700 border-rose-100' },
            'adjustment': { label: 'Adjustment', cls: 'bg-amber-50 text-amber-700 border-amber-100' },
            'damaged': { label: 'Damaged', cls: 'bg-rose-50 text-rose-700 border-rose-100' },
            'expired': { label: 'Expired', cls: 'bg-slate-50 text-slate-600 border-slate-200' },
            'donation': { label: 'Donation', cls: 'bg-sky-50 text-sky-700 border-sky-100' }
        }
        var BTN_PRIMARY = 'inline-flex items-center justify-center h-9 px-4 rounded-lg bg-brand text-white text-[0.78rem] font-semibold hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright'
        var BTN_GHOST = 'inline-flex items-center justify-center h-9 px-4 rounded-lg border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright'
        var ICON_BOX = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>'

        function $(id) { return document.getElementById(id) }
        if (!$('adminLabInvSection')) return

        // ---------- helpers ----------
        function esc(v) {
            return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;')
        }
        function trim(v) { return String(v == null ? '' : v).trim() }
        function pad2(v) { return String(v).padStart(2, '0') }
        function fmt(n) { var v = Number(n); return isNaN(v) ? '0' : v.toLocaleString('en-US') }
        function dash() { return '<span class="text-slate-400">-</span>' }
        function toast(msg, type) { if (msg && typeof showToast === 'function') showToast(msg, type) }
        function isoDate(d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) }
        function todayIso() { return isoDate(new Date()) }

        function fmtDate(value) {
            if (!value) return dash()
            var d = new Date(value)
            if (isNaN(d.getTime())) return esc(value)
            return '<div class="text-ink whitespace-nowrap">' + esc(d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })) + '</div>' +
                '<div class="text-slate-400">' + esc(d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })) + '</div>'
        }
        function fmtDateInline(value) {
            if (!value) return dash()
            var d = new Date(value)
            if (isNaN(d.getTime())) return esc(value)
            return esc(d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ', ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }))
        }

        function personName(u) {
            if (!u) return ''
            var name = [u.firstname, u.middlename, u.lastname].filter(function (v) { return v }).join(' ').trim()
            return name || u.email || ''
        }
        function personText(u) {
            var name = personName(u)
            return name ? esc(name) : dash()
        }
        // Admin accounts have no profile view, so they are plain text. Everyone
        // else links to their profile when there is an account behind the name.
        function personCell(u, fallbackRole) {
            var role = String((u && u.role) || fallbackRole || '').toLowerCase()
            if (role === 'admin') return personText(u)
            var name = personName(u)
            if (!name) return dash()
            if (u && u.user_id != null && typeof window.userProfileLink === 'function') {
                var link = window.userProfileLink(u, (u && u.role) || fallbackRole || 'laboratory_personnel', name)
                if (link) return link
            }
            return esc(name)
        }

        function openDlg(d) { if (d && !d.open) d.showModal() }
        function closeDlg(d) { if (d && d.open) d.close() }

        // ---------- tabs ----------
        var tabInv = $('adminLabInvTabInventory')
        var tabTx = $('adminLabInvTabTransactions')
        var panelInv = $('adminLabInvInventoryPanel')
        var panelTx = $('adminLabInvTransactionsPanel')
        var txLoaded = false

        function switchTab(which) {
            var inv = which === 'inventory'
            ;[[tabInv, inv], [tabTx, !inv]].forEach(function (pair) {
                var t = pair[0], on = pair[1]
                t.setAttribute('aria-selected', on ? 'true' : 'false')
                t.tabIndex = on ? 0 : -1
                t.className = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright ' +
                    (on ? 'border-brand bg-brand text-white' : 'border-slate-200 bg-white text-ink hover:border-brand-bright hover:text-brand')
            })
            panelInv.classList.toggle('hidden', !inv)
            panelTx.classList.toggle('hidden', inv)
            if (!inv && !txLoaded) { txLoaded = true; load(1) }
        }
        tabInv.addEventListener('click', function () { switchTab('inventory') })
        tabTx.addEventListener('click', function () { switchTab('transactions') })
        ;[tabInv, tabTx].forEach(function (t) {
            t.addEventListener('keydown', function (e) {
                if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return
                e.preventDefault()
                var goTx = t === tabInv
                switchTab(goTx ? 'transactions' : 'inventory')
                ;(goTx ? tabTx : tabInv).focus()
            })
        })

        // ---------- movements: state ----------
        var el = {
            search: $('adminInvTxSearch'), type: $('adminInvTxTypeFilter'), from: $('adminInvTxFrom'), to: $('adminInvTxTo'),
            clear: $('adminInvTxClearBtn'), refresh: $('adminInvTxRefreshBtn'), dateErr: $('adminInvTxDateErr'),
            state: $('adminInvTxState'), list: $('adminInvTxList'), body: $('adminInvTxTableBody'), cards: $('adminInvTxCards'),
            count: $('adminInvTxCount'), pager: $('adminInvTxPager')
        }
        var S = { page: 1, lastPage: 1, total: 0, from: 0, to: 0 }
        var rowById = {}
        var seq = 0
        var searchTimer = null

        function hasFilters() { return !!(trim(el.search.value) || el.type.value || el.from.value || el.to.value) }

        function show(kind, html) {
            var rows = kind === 'rows'
            el.list.classList.toggle('hidden', !rows)
            el.state.classList.toggle('hidden', rows)
            el.state.setAttribute('aria-busy', kind === 'loading' ? 'true' : 'false')
            if (!rows) el.state.innerHTML = html
        }
        function stateBox(title, body, actions) {
            return '<div class="py-14 px-4 flex flex-col items-center text-center gap-2">' +
                '<div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">' + ICON_BOX + '</div>' +
                '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
                '<div class="text-[0.8rem] text-slate-500 max-w-sm">' + body + '</div>' +
                (actions ? '<div class="mt-2 flex items-center gap-2">' + actions + '</div>' : '') + '</div>'
        }
        function skeleton() {
            var out = ''
            for (var i = 0; i < 6; i++) {
                out += '<div class="flex items-center gap-4 px-5 py-4 border-b border-line last:border-0">' +
                    '<span class="skeleton block h-4 w-24"></span><span class="skeleton block h-4 w-40"></span>' +
                    '<span class="skeleton block h-6 w-20 rounded-full"></span><span class="skeleton block h-4 flex-1"></span></div>'
            }
            return out
        }
        function syncClearBtn() { el.clear.classList.toggle('hidden', !hasFilters()) }

        // ---------- movements: load ----------
        function datesValid() {
            var bad = !!(el.from.value && el.to.value && el.from.value > el.to.value)
            el.dateErr.classList.toggle('hidden', !bad)
            return !bad
        }

        function load(page) {
            syncClearBtn()
            if (!datesValid()) return Promise.resolve()
            var mySeq = ++seq
            var params = ['page=' + (page || 1)]
            var q = trim(el.search.value)
            if (q) params.push('search=' + encodeURIComponent(q))
            if (el.type.value) params.push('type=' + encodeURIComponent(el.type.value))
            if (el.from.value) params.push('from=' + encodeURIComponent(el.from.value))
            if (el.to.value) params.push('to=' + encodeURIComponent(el.to.value))

            var spinIcon = el.refresh.querySelector('svg')
            if (spinIcon) spinIcon.classList.add('animate-spin')
            show('loading', skeleton())

            return apiFetch(ENDPOINT + '?' + params.join('&'), { method: 'GET' })
                .then(function (r) { return r.json() })
                .then(function (payload) {
                    if (mySeq !== seq) return
                    if (!payload || !payload.transactions) { fail(); return }
                    var pg = payload.transactions
                    S.page = Number(pg.current_page) || 1
                    S.lastPage = Number(pg.last_page) || 1
                    S.total = Number(pg.total) || 0
                    var data = pg.data || []
                    S.from = Number(pg.from) || (data.length ? (S.page - 1) * (Number(pg.per_page) || data.length) + 1 : 0)
                    S.to = Number(pg.to) || (S.from + data.length - 1)
                    renderSummary(payload.summary)
                    renderRows(data)
                })
                .catch(function () { if (mySeq === seq) fail() })
                .then(function () { if (mySeq === seq && spinIcon) spinIcon.classList.remove('animate-spin') })
        }

        function fail() {
            el.count.innerHTML = '&nbsp;'; el.pager.innerHTML = ''
            show('error', stateBox('Could not load stock movements', 'Check your connection and try again.', '<button type="button" data-state="retry" class="' + BTN_PRIMARY + '">Try again</button>'))
        }

        function renderSummary(s) {
            s = s || {}
            $('adminInvTxStatIn').textContent = fmt(s.stock_in)
            $('adminInvTxStatOut').textContent = fmt(s.stock_out)
            $('adminInvTxStatAdj').textContent = fmt(s.adjustments)
            $('adminInvTxStatTotal').textContent = fmt(s.total)
        }

        // ---------- movements: render ----------
        function typeBadge(type) {
            var m = TYPE_META[type] || { label: String(type || '-'), cls: 'bg-slate-50 text-slate-600 border-slate-200' }
            return '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.7rem] font-medium border ' + m.cls + '">' + esc(m.label) + '</span>'
        }
        function overriddenChip() {
            return '<span class="ml-1.5 inline-flex items-center rounded-full border border-amber-100 bg-amber-50 px-2 py-0.5 text-[0.65rem] font-medium text-amber-700">Corrected</span>'
        }

        function renderRows(list) {
            rowById = {}
            if (!list.length) {
                el.count.innerHTML = '&nbsp;'; el.pager.innerHTML = ''
                if (hasFilters()) {
                    show('empty', stateBox('No movements match', 'Try different dates or clear the filters.', '<button type="button" data-state="clear" class="' + BTN_GHOST + '">Clear filters</button>'))
                } else {
                    show('empty', stateBox('No stock movements yet', 'Stock in and stock out recorded by laboratory personnel will show up here.', ''))
                }
                return
            }

            var table = '', cards = ''
            list.forEach(function (t) {
                var id = t.inventory_transaction_id
                rowById[id] = t
                var prev = Number(t.previous_quantity) || 0
                var next = Number(t.new_quantity) || 0
                var diff = next - prev
                var sign = diff > 0 ? '+' : (diff < 0 ? '\u2212' : '')
                var qtyCls = diff > 0 ? 'text-emerald-700' : (diff < 0 ? 'text-rose-700' : 'text-slate-700')
                var itemName = t.item && t.item.item_name ? t.item.item_name : ''
                var unit = t.item && t.item.unit ? t.item.unit : ''
                var reason = t.reason || ''
                var ref = t.reference_number || ''
                var qty = '<span class="font-semibold ' + qtyCls + '">' + sign + fmt(t.quantity) + '</span>' + (unit ? ' <span class="text-slate-400">' + esc(unit) + '</span>' : '')
                var stock = fmt(prev) + ' \u2192 ' + fmt(next)
                var item = (itemName ? '<span class="font-semibold text-ink">' + esc(itemName) + '</span>' : '<span class="text-slate-400">Deleted item</span>') + (t.overridden_at ? overriddenChip() : '')
                var btn = '<button type="button" data-action="details" data-id="' + esc(id) + '" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Details</button>'

                table += '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors align-top">' +
                    '<td class="py-3 px-4 text-[0.78rem]">' + fmtDate(t.created_at) + '</td>' +
                    '<td class="py-3 px-4 text-[0.8rem] min-w-[150px]">' + item + '</td>' +
                    '<td class="py-3 px-4 whitespace-nowrap">' + typeBadge(t.type) + '</td>' +
                    '<td class="py-3 px-4 text-[0.8rem] whitespace-nowrap">' + qty + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-500 whitespace-nowrap">' + stock + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem]">' + personCell(t.user, 'laboratory_personnel') + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] max-w-[240px]">' +
                        (ref ? '<div class="font-medium text-slate-700">' + esc(ref) + '</div>' : '') +
                        (reason ? '<div class="inv-clamp text-slate-500" title="' + esc(reason) + '">' + esc(reason) + '</div>' : '') +
                        (!ref && !reason ? dash() : '') +
                    '</td>' +
                    '<td class="py-3 px-4 text-right">' + btn + '</td></tr>'

                cards += '<div class="p-4 border-b border-line last:border-0 space-y-2">' +
                    '<div class="flex items-start justify-between gap-3"><div class="text-[0.85rem] min-w-0">' + item + '</div>' + typeBadge(t.type) + '</div>' +
                    '<div class="text-[0.8rem]">' + qty + ' <span class="text-slate-400">&middot;</span> <span class="text-slate-500">Stock ' + stock + '</span></div>' +
                    '<div class="text-[0.75rem] text-slate-500">' + fmtDateInline(t.created_at) + ' &middot; ' + personText(t.user) + '</div>' +
                    (ref || reason ? '<div class="text-[0.78rem] text-slate-600">' + (ref ? '<span class="font-medium">' + esc(ref) + '</span> ' : '') + esc(reason) + '</div>' : '') +
                    '<div class="pt-1">' + btn + '</div></div>'
            })
            el.body.innerHTML = table
            el.cards.innerHTML = cards
            show('rows')
            el.count.textContent = 'Showing ' + fmt(S.from) + '\u2013' + fmt(S.to) + ' of ' + fmt(S.total) + ' movement' + (S.total === 1 ? '' : 's')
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

        // ---------- movements: events ----------
        function onRowClick(e) {
            var b = e.target.closest ? e.target.closest('button[data-action]') : null
            if (b) openDetails(b.getAttribute('data-id'))
        }
        el.body.addEventListener('click', onRowClick)
        el.cards.addEventListener('click', onRowClick)

        el.state.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-state]') : null
            if (!b) return
            if (b.getAttribute('data-state') === 'retry') load(S.page)
            else if (b.getAttribute('data-state') === 'clear') clearFilters()
        })
        el.pager.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-page]') : null
            if (!b || b.disabled) return
            load(parseInt(b.getAttribute('data-page'), 10) || 1)
        })
        function clearFilters() {
            el.search.value = ''; el.type.value = ''; el.from.value = ''; el.to.value = ''
            load(1)
        }
        el.clear.addEventListener('click', clearFilters)
        el.refresh.addEventListener('click', function () { load(S.page) })
        el.search.addEventListener('input', function () {
            clearTimeout(searchTimer)
            searchTimer = setTimeout(function () { load(1) }, 300)
        })
        ;[el.type, el.from, el.to].forEach(function (c) { c.addEventListener('change', function () { load(1) }) })

        // ---------- details dialog ----------
        var dDlg = $('adminInvTxDetailsModal')
        var dBody = $('adminInvTxDetailsBody')
        var dOverrideBtn = $('adminInvTxDetailsOverrideBtn')
        var currentId = null

        function detailRow(label, value) {
            return '<div class="flex items-start justify-between gap-4 py-2.5 border-b border-line last:border-0">' +
                '<span class="text-[0.78rem] text-slate-500">' + label + '</span>' +
                '<span class="text-right text-[0.82rem] font-semibold text-slate-900">' + value + '</span></div>'
        }

        function openDetails(id) {
            var t = rowById[id]
            if (!t) return
            currentId = id
            var meta = TYPE_META[t.type] || { label: String(t.type || '-') }
            var unit = t.item && t.item.unit ? ' ' + esc(t.item.unit) : ''
            var html = '<div class="rounded-xl border border-slate-200 px-4">' +
                detailRow('Item', t.item && t.item.item_name ? esc(t.item.item_name) : '<span class="text-slate-400">Deleted item</span>') +
                detailRow('Type', esc(meta.label)) +
                detailRow('Quantity', fmt(t.quantity) + unit) +
                detailRow('Stock', fmt(t.previous_quantity) + ' \u2192 ' + fmt(t.new_quantity)) +
                detailRow('Recorded on', fmtDateInline(t.created_at)) +
                detailRow('Recorded by', personText(t.user)) +
                detailRow('Reference', t.reference_number ? esc(t.reference_number) : dash()) +
                detailRow('Reason', t.reason ? esc(t.reason) : dash()) +
                '</div>'

            if (t.overridden_at) {
                html += '<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">' +
                    '<p class="text-[0.82rem] font-semibold text-amber-800">Corrected by an admin</p>' +
                    '<p class="mt-1 text-[0.8rem] text-amber-800">' + personText(t.overrider) + ' on ' + fmtDateInline(t.overridden_at) + '</p>' +
                    (t.override_notes ? '<p class="mt-1 text-[0.8rem] text-amber-900">Reason: ' + esc(t.override_notes) + '</p>' : '') +
                    '<p class="mt-2 text-[0.78rem] text-amber-800">Original figures: quantity ' + fmt(t.original_quantity) + ', stock ' + fmt(t.original_previous_quantity) + ' \u2192 ' + fmt(t.original_new_quantity) + '</p></div>'
            }
            dBody.innerHTML = html
            dOverrideBtn.classList.toggle('hidden', !canOverride)
            dOverrideBtn.classList.toggle('inline-flex', canOverride)
            openDlg(dDlg)
        }

        $('adminInvTxDetailsCloseBtn').addEventListener('click', function () { closeDlg(dDlg) })
        $('adminInvTxDetailsDoneBtn').addEventListener('click', function () { closeDlg(dDlg) })
        dDlg.addEventListener('click', function (e) { if (e.target === dDlg) closeDlg(dDlg) })
        dOverrideBtn.addEventListener('click', function () {
            var id = currentId
            closeDlg(dDlg)
            if (id != null) openOverride(id)
        })

        // ---------- override dialog ----------
        var oDlg = $('adminInvTxOverrideModal')
        var oq = $('adminInvTxOverrideQty'), op = $('adminInvTxOverridePrev'), on = $('adminInvTxOverrideNew')
        var oHint = $('adminInvTxOverrideHint'), oPreview = $('adminInvTxOverridePreview')
        var oReason = $('adminInvTxOverrideReason'), oReasonErr = $('adminInvTxOverrideReasonErr')
        var oFeedback = $('adminInvTxOverrideFeedback')
        var oSubmit = $('adminInvTxOverrideSubmitBtn'), oSpinner = $('adminInvTxOverrideSpinner')
        var overrideId = null

        function num(input) { return input.value === '' ? NaN : Number(input.value) }

        function hintFor(type) {
            if (type === 'in') return 'Stock after = stock before + quantity. Change the quantity and the rest follows.'
            if (type === 'out') return 'Stock after = stock before \u2212 quantity. Change the quantity and the rest follows.'
            return 'Quantity is the difference between stock before and stock after.'
        }

        // Keep the three numbers consistent so the admin only has to fix the one that was wrong.
        function sync(changed) {
            var t = rowById[overrideId]
            if (!t) return
            var q = num(oq), p = num(op), n = num(on)
            if (t.type === 'in' || t.type === 'out') {
                var s = t.type === 'in' ? 1 : -1
                if (changed === 'next') {
                    var derived = s * (n - p)
                    if (!isNaN(derived) && derived >= 0) oq.value = derived
                } else if (!isNaN(q) && !isNaN(p)) {
                    on.value = p + s * q
                }
            } else if (changed !== 'qty' && !isNaN(n) && !isNaN(p)) {
                oq.value = Math.abs(n - p)
            }
            validateOverride()
        }

        // Returns an error message, or '' when the figures are consistent.
        function validateOverride() {
            var t = rowById[overrideId]
            var q = num(oq), p = num(op), n = num(on), msg = ''
            if (isNaN(q) || isNaN(p) || isNaN(n)) msg = 'Fill in all three numbers.'
            else if ([q, p, n].some(function (v) { return v < 0 || Math.floor(v) !== v })) msg = 'Use whole numbers of 0 or more.'
            else if (t && t.type === 'in' && n !== p + q) msg = 'For stock in, stock after must equal stock before + quantity.'
            else if (t && t.type === 'out' && n !== p - q) msg = 'For stock out, stock after must equal stock before \u2212 quantity.'
            else if (t && t.type !== 'in' && t.type !== 'out' && q !== Math.abs(n - p)) msg = 'Quantity must equal the difference between stock before and after.'

            if (msg) {
                oPreview.textContent = msg
                oPreview.className = 'text-[0.82rem] font-medium text-red-600'
            } else {
                oPreview.textContent = 'Stock on hand will read ' + fmt(n) + ' (was ' + fmt(t ? t.new_quantity : 0) + ' after this movement).'
                oPreview.className = 'text-[0.82rem] font-medium text-slate-700'
            }
            return msg
        }

        function openOverride(id) {
            var t = rowById[id]
            if (!t) return
            overrideId = id
            oFeedback.classList.add('hidden'); oReasonErr.classList.add('hidden')
            $('adminInvTxOverrideItem').textContent = t.item && t.item.item_name ? t.item.item_name : 'Deleted item'
            var meta = TYPE_META[t.type] || { label: String(t.type || '-') }
            $('adminInvTxOverrideRecorded').textContent = 'Recorded as ' + meta.label + ': quantity ' + fmt(t.quantity) + ', stock ' + fmt(t.previous_quantity) + ' \u2192 ' + fmt(t.new_quantity)
            oHint.textContent = hintFor(t.type)
            oq.value = Number(t.quantity) || 0
            op.value = Number(t.previous_quantity) || 0
            on.value = Number(t.new_quantity) || 0
            oReason.value = ''
            setOverrideSaving(false)
            validateOverride()
            openDlg(oDlg)
            oq.focus()
        }

        function setOverrideSaving(saving) {
            oSubmit.disabled = saving
            oSpinner.classList.toggle('hidden', !saving)
        }

        function submitOverride() {
            if (overrideId == null) return
            var msg = validateOverride()
            if (msg) { oq.focus(); return }
            var reason = trim(oReason.value)
            if (!reason) {
                oReasonErr.classList.remove('hidden')
                oReason.focus()
                return
            }
            oReasonErr.classList.add('hidden')
            oFeedback.classList.add('hidden')
            setOverrideSaving(true)

            apiFetch(ENDPOINT + '/' + overrideId + '/override', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ quantity: num(oq), previous_quantity: num(op), new_quantity: num(on), reason: reason })
            })
                .then(function (r) {
                    return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } })
                })
                .then(function (res) {
                    if (!res.ok) {
                        var message = 'Could not save the correction. Please try again.'
                        var d = res.data
                        if (d && d.errors) {
                            var key = Object.keys(d.errors)[0]
                            if (key && d.errors[key] && d.errors[key][0]) message = String(d.errors[key][0])
                        } else if (d && d.message) {
                            message = String(d.message)
                        }
                        oFeedback.textContent = message
                        oFeedback.classList.remove('hidden')
                        return
                    }
                    closeDlg(oDlg)
                    toast('Stock movement corrected.', 'success')
                    load(S.page)
                    var invRefresh = $('labInvRefreshBtn')
                    if (invRefresh) invRefresh.click()
                })
                .catch(function () {
                    oFeedback.textContent = 'Network error. The correction was not saved.'
                    oFeedback.classList.remove('hidden')
                })
                .then(function () { setOverrideSaving(false) })
        }

        oq.addEventListener('input', function () { sync('qty') })
        op.addEventListener('input', function () { sync('prev') })
        on.addEventListener('input', function () { sync('next') })
        oReason.addEventListener('input', function () { if (trim(oReason.value)) oReasonErr.classList.add('hidden') })
        $('adminInvTxOverrideCloseBtn').addEventListener('click', function () { closeDlg(oDlg) })
        $('adminInvTxOverrideCancelBtn').addEventListener('click', function () { closeDlg(oDlg) })
        oSubmit.addEventListener('click', submitOverride)

        // ---------- report dialog ----------
        var rDlg = $('adminLabInvReportModal')
        var rStart = $('adminLabInvReportStartDate'), rEnd = $('adminLabInvReportEndDate')
        var rFeedback = $('adminLabInvReportFeedback')
        var rForm = $('adminLabInvReportForm'), rPreviewWrap = $('adminLabInvReportPreviewWrap')
        var rFrame = $('adminLabInvReportPreviewFrame')
        var rInitial = $('adminLabInvReportInitialActions'), rPreviewActions = $('adminLabInvReportPreviewActions')
        var rSubmit = $('adminLabInvReportSubmitBtn')
        var rTitle = $('adminLabInvReportModalTitle'), rSubtitle = $('adminLabInvReportModalSubtitle')
        var rPreviewLoaded = false

        function getApiToken() {
            try { return window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { return null }
        }
        // The app can live in a sub-directory, so root-relative API paths need the prefix.
        function apiUrl(path) {
            var p = String(path || '')
            if (/^https?:\/\//i.test(p)) return p
            if (p.charAt(0) === '/' && apiBasePath) return apiBasePath + p
            return p
        }
        // The preview needs raw HTML, so this bypasses apiFetch.
        function fetchWithAuth(url, options) {
            var token = getApiToken()
            var opts = options || {}
            var headers = Object.assign({}, opts.headers || {})
            headers['X-Requested-With'] = 'XMLHttpRequest'
            if (token) headers['Authorization'] = 'Bearer ' + token
            return fetch(apiUrl(url), Object.assign({}, opts, { headers: headers }))
        }

        function setReportFeedback(message, tone) {
            if (!message) { rFeedback.className = 'hidden rounded-lg border px-3 py-2 text-[0.8rem]'; rFeedback.textContent = ''; return }
            rFeedback.className = 'rounded-lg border px-3 py-2 text-[0.8rem] ' +
                (tone === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-slate-200 bg-slate-50 text-slate-600')
            rFeedback.textContent = message
        }

        function setReportMode(preview) {
            rDlg.classList.toggle('max-w-lg', !preview)
            rDlg.classList.toggle('max-w-5xl', preview)
            rForm.classList.toggle('hidden', preview)
            rPreviewWrap.classList.toggle('hidden', !preview)
            rInitial.classList.toggle('hidden', preview)
            rPreviewActions.classList.toggle('hidden', !preview)
            rPreviewActions.classList.toggle('flex', preview)
            rTitle.textContent = preview ? 'Inventory report preview' : 'Generate inventory report'
            rSubtitle.textContent = preview
                ? 'Review the report, then print it or save it as a PDF.'
                : 'Pick the dates to cover. For a single day, use the same date twice.'
        }

        function resetReport(clearDates) {
            rPreviewLoaded = false
            rFrame.srcdoc = ''
            setReportMode(false)
            setReportFeedback('', '')
            if (clearDates) { rStart.value = todayIso(); rEnd.value = todayIso() }
        }

        function applyPreset(name) {
            var now = new Date(), start = new Date()
            if (name === 'week') start.setDate(now.getDate() - 6)
            else if (name === 'month') start = new Date(now.getFullYear(), now.getMonth(), 1)
            rStart.value = isoDate(start)
            rEnd.value = isoDate(now)
            setReportFeedback('', '')
        }

        function generateReport() {
            var start = trim(rStart.value), end = trim(rEnd.value)
            if (!start || !end) { setReportFeedback('Choose both a start and an end date.', 'error'); return }
            if (start > end) { setReportFeedback('The start date is after the end date.', 'error'); return }

            rSubmit.disabled = true
            rSubmit.textContent = 'Preparing report...'
            setReportFeedback('Generating the preview...', 'info')

            fetchWithAuth(REPORT_URL + '?start_date=' + encodeURIComponent(start) + '&end_date=' + encodeURIComponent(end) + '&embed=1', { headers: { 'Accept': 'text/html' } })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, status: r.status, html: html } }) })
                .then(function (res) {
                    if (!res.ok) throw new Error(res.status === 403 ? 'You are not allowed to generate this report.' : 'Could not generate the inventory report.')
                    rPreviewLoaded = false
                    rFrame.srcdoc = res.html
                    setReportMode(true)
                    setReportFeedback('', '')
                })
                .catch(function (err) { setReportFeedback(err && err.message ? err.message : 'Could not generate the inventory report.', 'error') })
                .then(function () { rSubmit.disabled = false; rSubmit.textContent = 'Generate report' })
        }

        function printReport() {
            if (!rFrame.contentWindow || !rPreviewLoaded) return
            // Set the page title so the browser suggests a sensible PDF file name.
            var orig = document.title
            var label = rStart.value === rEnd.value ? rStart.value : rStart.value + ' to ' + rEnd.value
            document.title = 'OPOL MHO - Inventory Report ' + label
            rFrame.contentWindow.focus()
            rFrame.contentWindow.print()
            setTimeout(function () { document.title = orig }, 100)
        }

        rStart.value = todayIso(); rEnd.value = todayIso()
        rFrame.addEventListener('load', function () { rPreviewLoaded = true })
        $('adminLabInvReportBtn').addEventListener('click', function () { resetReport(false); openDlg(rDlg); rStart.focus() })
        $('adminLabInvReportModalCloseBtn').addEventListener('click', function () { closeDlg(rDlg) })
        $('adminLabInvReportCancelBtn').addEventListener('click', function () { closeDlg(rDlg) })
        $('adminLabInvReportPreviewCloseBtn').addEventListener('click', function () { closeDlg(rDlg) })
        $('adminLabInvReportResetBtn').addEventListener('click', function () { resetReport(false) })
        $('adminLabInvReportPrintBtn').addEventListener('click', printReport)
        rSubmit.addEventListener('click', generateReport)
        rForm.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-preset]') : null
            if (b) applyPreset(b.getAttribute('data-preset'))
        })
        rDlg.addEventListener('close', function () { rPreviewLoaded = false; rFrame.srcdoc = ''; setReportMode(false) })

        switchTab('inventory')
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init)
    else init()
})()
</script>