{{-- ═══════════════════════ Tokens + page + panels ═══════════════════════ --}}
@php
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $infoLabel  = 'text-[0.72rem] font-medium text-slate-500';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $pageTab    = 'inline-flex items-center gap-2 h-9 px-4 rounded-xl border text-[0.78rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $pageTabOn  = 'border-green-600 bg-green-600 text-white';
    $pageTabOff = 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
    $thead      = 'bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200';
    $th         = 'py-2.5 px-3 font-semibold text-left whitespace-nowrap';
@endphp

<div class="space-y-5">

    {{-- Page tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        <button id="receptionTreasuryTabRemit" type="button" class="{{ $pageTab }} {{ $pageTabOn }}">
            <x-lucide-banknote class="w-[15px] h-[15px]" /> Record &amp; Remit
        </button>
        <button id="receptionTreasuryTabRecords" type="button" class="{{ $pageTab }} {{ $pageTabOff }}">
            <x-lucide-history class="w-[15px] h-[15px]" /> Treasury Records
        </button>
    </div>

    {{-- ═════════ RECORD & REMIT ═════════ --}}
    <div id="receptionTreasuryPanelRemit" class="space-y-5">
        <div id="receptionTreasuryError" class="hidden"></div>
        <div id="receptionTreasurySuccess" class="hidden"></div>

        {{-- Summary cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="{{ $cardBase }} p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="{{ $infoLabel }}">Today&apos;s total income</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-[9px] bg-green-50 border border-green-100 text-green-700">
                        <x-lucide-banknote class="w-[16px] h-[16px]" />
                    </span>
                </div>
                <div id="receptionTreasuryIncomeValue" class="text-2xl font-bold text-slate-900 tabular-nums">&#8369;0.00</div>
            </div>
            <div class="{{ $cardBase }} p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="{{ $infoLabel }}">Today&apos;s total services covered</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-[9px] bg-slate-50 border border-slate-100 text-slate-500">
                        <x-lucide-layers class="w-[16px] h-[16px]" />
                    </span>
                </div>
                <div id="receptionTreasuryServicesValue" class="text-2xl font-bold text-slate-900 tabular-nums">0</div>
            </div>
            <div class="{{ $cardBase }} p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="{{ $infoLabel }}">Total patients handled</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-[9px] bg-slate-50 border border-slate-100 text-slate-500">
                        <x-lucide-users class="w-[16px] h-[16px]" />
                    </span>
                </div>
                <div id="receptionTreasuryPatientsValue" class="text-2xl font-bold text-slate-900 tabular-nums">0</div>
            </div>
        </div>

        {{-- Already recorded (locked) --}}
        <div id="receptionTreasuryLockedCard" class="hidden {{ $cardBase }} p-5 border-emerald-200 bg-emerald-50/60">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-emerald-100 border border-emerald-200 text-emerald-700">
                        <x-lucide-check class="w-[18px] h-[18px]" />
                    </span>
                    <div>
                        <p class="text-[0.95rem] font-semibold text-emerald-800">Today&apos;s income is already recorded</p>
                        <p class="text-[0.75rem] text-emerald-700 mt-0.5">Payments are locked until 12:00 AM tomorrow.</p>
                    </div>
                </div>
                <button type="button" id="receptionTreasuryLockedPrintBtn" class="{{ $btnGhost }} border-emerald-200 text-emerald-700 hover:bg-emerald-100">
                    <x-lucide-printer class="w-[14px] h-[14px]" /> Print receipt
                </button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-5">
                <div>
                    <span class="{{ $infoLabel }} block">Total income</span>
                    <span id="receptionTreasuryLockedIncome" class="block text-[0.95rem] font-bold text-emerald-900 tabular-nums mt-0.5">&#8369;0.00</span>
                </div>
                <div>
                    <span class="{{ $infoLabel }} block">Services covered</span>
                    <span id="receptionTreasuryLockedServices" class="block text-[0.95rem] font-bold text-emerald-900 tabular-nums mt-0.5">0</span>
                </div>
                <div>
                    <span class="{{ $infoLabel }} block">Cash on hand</span>
                    <span id="receptionTreasuryLockedCash" class="block text-[0.95rem] font-bold text-emerald-900 tabular-nums mt-0.5">&#8369;0.00</span>
                </div>
                <div>
                    <span class="{{ $infoLabel }} block">Status</span>
                    <span id="receptionTreasuryLockedStatus" class="block text-[0.95rem] font-bold text-emerald-900 mt-0.5">-</span>
                </div>
            </div>
        </div>

        {{-- Record invalidated by admin (unlocked) --}}
        <div id="receptionTreasuryInvalidatedCard" class="hidden {{ $cardBase }} p-5 border-amber-200 bg-amber-50/60">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-amber-100 border border-amber-200 text-amber-700">
                        <x-lucide-alert-triangle class="w-[18px] h-[18px]" />
                    </span>
                    <div>
                        <p class="text-[0.95rem] font-semibold text-amber-800">Today&apos;s income record was invalidated</p>
                        <p class="text-[0.75rem] text-amber-700 mt-0.5">Payments are unlocked. Record payments again, then remit today&apos;s income below.</p>
                    </div>
                </div>
                <button type="button" id="receptionTreasuryInvalidatedPrintBtn" class="{{ $btnGhost }} border-amber-200 text-amber-700 hover:bg-amber-100">
                    <x-lucide-printer class="w-[14px] h-[14px]" /> Print receipt
                </button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-5">
                <div>
                    <span class="{{ $infoLabel }} block">Total income</span>
                    <span id="receptionTreasuryInvalidatedIncome" class="block text-[0.95rem] font-bold text-amber-900 tabular-nums mt-0.5">&#8369;0.00</span>
                </div>
                <div>
                    <span class="{{ $infoLabel }} block">Services covered</span>
                    <span id="receptionTreasuryInvalidatedServices" class="block text-[0.95rem] font-bold text-amber-900 tabular-nums mt-0.5">0</span>
                </div>
                <div>
                    <span class="{{ $infoLabel }} block">Cash on hand</span>
                    <span id="receptionTreasuryInvalidatedCash" class="block text-[0.95rem] font-bold text-amber-900 tabular-nums mt-0.5">&#8369;0.00</span>
                </div>
                <div>
                    <span class="{{ $infoLabel }} block">Status</span>
                    <span class="block text-[0.95rem] font-bold text-amber-900 mt-0.5">Invalidated</span>
                </div>
            </div>
        </div>

        {{-- Record & remit --}}
        <div id="receptionTreasuryRecordWrap">
    <button id="receptionTreasuryRecordToggle" type="button" class="w-full inline-flex items-center justify-center gap-2 rounded-xl border-2 border-green-600 bg-green-600 px-5 py-3.5 text-[0.9rem] font-semibold text-white shadow-sm transition-colors hover:bg-green-700 hover:border-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 focus-visible:ring-offset-2">
    <x-lucide-banknote class="w-4 h-4" />
    <span>Record &amp; remit today&apos;s income</span>
    <x-lucide-chevron-down id="receptionTreasuryRecordToggleIcon" class="w-4 h-4 transition-transform" />
</button>

            <div id="receptionTreasuryCashWrap" class="hidden mt-4 {{ $cardBase }} p-5">
                <h2 class="text-[0.95rem] font-semibold text-slate-900">Remit cash</h2>
                <p class="text-xs text-slate-500 mt-0.5 mb-4">Count the cash on hand and type the total. It must equal today&apos;s income above.</p>

                <label for="receptionTreasuryCashInput" class="{{ $label }}">Total cash on hand <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[0.85rem] font-semibold text-slate-400">&#8369;</span>
                    <input id="receptionTreasuryCashInput" type="text" inputmode="decimal" autocomplete="off" class="{{ $field }} h-12 pl-8 text-[1.05rem] font-bold tabular-nums" placeholder="0.00">
                </div>
                <div id="receptionTreasuryCashError" class="hidden mt-1.5 text-[0.78rem] text-red-600"></div>

                <button id="receptionTreasuryCheckBtn" type="button" disabled class="{{ $btnPrimary }} w-full mt-4 h-11 text-[0.85rem]">
                    Continue
                </button>
                <p id="receptionTreasuryCheckHelp" class="mt-2 text-[0.75rem] text-slate-500 text-center">Type the total cash to continue.</p>
            </div>
        </div>
    </div>

    {{-- ═════════ TREASURY RECORDS ═════════ --}}
    <div id="receptionTreasuryPanelRecords" class="hidden space-y-5">
        <div class="{{ $cardBase }} p-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between mb-4">
                <div class="min-w-0">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Treasury records</h2>
                    <p class="text-xs text-slate-500">Every remittance recorded by the front desk, newest first.</p>
                </div>
                <div class="flex flex-wrap items-end gap-2">
                    <div class="min-w-0">
                        <label for="receptionTreasuryDateFrom" class="{{ $label }}">From</label>
                        <input id="receptionTreasuryDateFrom" type="date" class="{{ $field }}" title="Show records from this date">
                    </div>
                    <div class="min-w-0">
                        <label for="receptionTreasuryDateTo" class="{{ $label }}">To</label>
                        <input id="receptionTreasuryDateTo" type="date" class="{{ $field }}" title="Show records up to this date">
                    </div>
                    <button id="receptionTreasuryDateClear" type="button" class="hidden {{ $btnGhost }}">
                        Clear dates
                    </button>
                    <button id="receptionTreasuryRecordsRefresh" type="button" class="{{ $pillBtn }}">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" /> Refresh
                    </button>
                </div>
            </div>

            <div class="{{ $cardBase }} overflow-hidden -mx-5 -mb-5 border-0 rounded-none">
                <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[340px]">
                    <table class="min-w-[1040px] w-full text-left text-xs text-slate-600">
                        <thead>
                            <tr class="{{ $thead }}">
                                <th class="{{ $th }} rounded-l-lg">Recorded by</th>
                                <th class="{{ $th }}">Date</th>
                                <th class="{{ $th }}">Time</th>
                                <th class="{{ $th }}">Status</th>
                                <th class="{{ $th }}">Notes</th>
                                <th class="{{ $th }}">Statused by</th>
                                <th class="{{ $th }} text-right rounded-r-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="receptionTreasuryRecordsBody">
                            <tr>
                                <td colspan="7" class="py-8 text-center text-[0.78rem] text-slate-400">Loading treasury records…</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                    <span id="receptionTreasuryResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                    <div id="receptionTreasuryRecordsPagination" class="flex items-center gap-1.5 flex-wrap"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════ Modals ═══════════════════════ --}}

{{-- Confirm save --}}
<div id="receptionTreasuryConfirmModal" class="hidden fixed inset-0 z-[80] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md max-h-[92vh] flex flex-col {{ $modalCard }}">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 id="receptionTreasuryConfirmTitle" class="text-[0.95rem] font-semibold text-slate-900">Save today&apos;s income?</h3>
                <p class="text-[0.75rem] text-slate-500 mt-0.5">This is the final step.</p>
            </div>
            <button id="receptionTreasuryConfirmClose" type="button" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="px-5 py-4 overflow-y-auto min-h-0">
            <p id="receptionTreasuryConfirmMessage" class="text-[0.85rem] text-slate-700 leading-relaxed"></p>
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 flex items-start gap-2.5">
                <x-lucide-alert-triangle class="w-[16px] h-[16px] text-red-500 shrink-0 mt-0.5" />
                <p class="text-[0.78rem] text-red-700 leading-relaxed">
                    <span class="font-semibold">Note:</span> Once saved, you can&apos;t record any other payment today.
                </p>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button id="receptionTreasuryConfirmCancelBtn" type="button" class="{{ $btnGhost }}">Cancel</button>
            <button id="receptionTreasuryConfirmSaveBtn" type="button" class="{{ $btnPrimary }}">
                <span id="receptionTreasuryConfirmSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                Save income
            </button>
        </div>
    </div>
</div>

{{-- Record details --}}
<div id="receptionTreasuryDetailsModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md max-h-[92vh] flex flex-col {{ $modalCard }}">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[0.95rem] font-semibold text-slate-900">Treasury record details</h3>
                <p class="text-[0.75rem] text-slate-500 mt-0.5">Everything saved for this record.</p>
            </div>
            <button id="receptionTreasuryDetailsClose" type="button" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div id="receptionTreasuryDetailsBody" class="px-5 py-4 overflow-y-auto min-h-0"></div>
    </div>
</div>

{{-- Receipt preview --}}
<div id="receptionTreasuryPreviewModal" class="hidden fixed inset-0 z-[97] bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6 overflow-y-auto">
    <div class="min-h-full flex items-center justify-center">
        <div class="w-full max-w-7xl {{ $modalCard }} overflow-hidden flex flex-col max-h-[94vh]">
            <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-[0.95rem] font-semibold text-slate-900">Remittance receipt preview</h3>
                    <p class="mt-1 text-[0.78rem] text-slate-500">Review the receipt here, then print it or save it as PDF when ready.</p>
                </div>
                <button type="button" id="receptionTreasuryPreviewClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-4 bg-slate-50 flex-1 overflow-auto min-h-0">
                <iframe id="receptionTreasuryPreviewFrame" title="Remittance receipt preview" class="block w-full h-[72vh] bg-white rounded-xl border border-slate-200"></iframe>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4 shrink-0">
                <button type="button" id="receptionTreasuryPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                <button type="button" id="receptionTreasuryPreviewPrintBtn" disabled aria-disabled="true" class="{{ $btnPrimary }} disabled:cursor-not-allowed disabled:opacity-50"><x-lucide-printer class="w-4 h-4" /> Download / Print</button>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════ Script (with patches applied) ═══════════════════════ --}}
<script>
    ;(function () {
        function onReady() {
            var tabRemit = document.getElementById('receptionTreasuryTabRemit')
            var tabRecords = document.getElementById('receptionTreasuryTabRecords')
            var panelRemit = document.getElementById('receptionTreasuryPanelRemit')
            var panelRecords = document.getElementById('receptionTreasuryPanelRecords')

            var treasuryError = document.getElementById('receptionTreasuryError')
            var treasurySuccess = document.getElementById('receptionTreasurySuccess')
            var incomeValue = document.getElementById('receptionTreasuryIncomeValue')
            var servicesValue = document.getElementById('receptionTreasuryServicesValue')
            var patientsValue = document.getElementById('receptionTreasuryPatientsValue')
            var lockedCard = document.getElementById('receptionTreasuryLockedCard')
            var lockedIncome = document.getElementById('receptionTreasuryLockedIncome')
            var lockedServices = document.getElementById('receptionTreasuryLockedServices')
            var lockedCash = document.getElementById('receptionTreasuryLockedCash')
            var lockedStatus = document.getElementById('receptionTreasuryLockedStatus')
            var lockedPrintBtn = document.getElementById('receptionTreasuryLockedPrintBtn')

            var invalidatedCard = document.getElementById('receptionTreasuryInvalidatedCard')
            var invalidatedIncome = document.getElementById('receptionTreasuryInvalidatedIncome')
            var invalidatedServices = document.getElementById('receptionTreasuryInvalidatedServices')
            var invalidatedCash = document.getElementById('receptionTreasuryInvalidatedCash')
            var invalidatedPrintBtn = document.getElementById('receptionTreasuryInvalidatedPrintBtn')

            var previewModal = document.getElementById('receptionTreasuryPreviewModal')
            var previewClose = document.getElementById('receptionTreasuryPreviewClose')
            var previewCloseBtn = document.getElementById('receptionTreasuryPreviewCloseBtn')
            var previewPrintBtn = document.getElementById('receptionTreasuryPreviewPrintBtn')
            var previewFrame = document.getElementById('receptionTreasuryPreviewFrame')

            var recordWrap = document.getElementById('receptionTreasuryRecordWrap')
            var recordToggle = document.getElementById('receptionTreasuryRecordToggle')
            var recordToggleIcon = document.getElementById('receptionTreasuryRecordToggleIcon')
            var cashWrap = document.getElementById('receptionTreasuryCashWrap')
            var cashInput = document.getElementById('receptionTreasuryCashInput')
            var cashError = document.getElementById('receptionTreasuryCashError')
            var checkBtn = document.getElementById('receptionTreasuryCheckBtn')
            var checkHelp = document.getElementById('receptionTreasuryCheckHelp')

            var confirmModal = document.getElementById('receptionTreasuryConfirmModal')
            var confirmClose = document.getElementById('receptionTreasuryConfirmClose')
            var confirmTitle = document.getElementById('receptionTreasuryConfirmTitle')
            var confirmMessage = document.getElementById('receptionTreasuryConfirmMessage')
            var confirmCancelBtn = document.getElementById('receptionTreasuryConfirmCancelBtn')
            var confirmSaveBtn = document.getElementById('receptionTreasuryConfirmSaveBtn')
            var confirmSpinner = document.getElementById('receptionTreasuryConfirmSpinner')

            var recordsRefresh = document.getElementById('receptionTreasuryRecordsRefresh')
            var recordsBody = document.getElementById('receptionTreasuryRecordsBody')
            var recordsPagination = document.getElementById('receptionTreasuryRecordsPagination')
            var trDateFrom = document.getElementById('receptionTreasuryDateFrom')
            var trDateTo = document.getElementById('receptionTreasuryDateTo')
            var trDateClear = document.getElementById('receptionTreasuryDateClear')

            var detailsModal = document.getElementById('receptionTreasuryDetailsModal')
            var detailsClose = document.getElementById('receptionTreasuryDetailsClose')
            var detailsBody = document.getElementById('receptionTreasuryDetailsBody')

            var pendingCash = 0
            var summaryData = null
            var recordsPage = 1
            var recordsLastPage = 1
            var recordsTotal = 0

            function treasuryEscHtml(str) {
                if (str === null || str === undefined) return ''
                return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;')
            }

            function money(v) {
                var n = parseFloat(v)
                if (isNaN(n)) n = 0
                return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
            }

            function fmtTime(v) {
                if (!v) return ''
                if (typeof window.mhoFormatTime === 'function') return window.mhoFormatTime(v)
                var d = new Date(v)
                return !isNaN(d.getTime()) ? d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : ''
            }

            function fmtDateTime(v) {
                if (!v) return '-'
                if (typeof window.mhoFormatDateTime === 'function') return window.mhoFormatDateTime(v)
                var d = new Date(v)
                return !isNaN(d.getTime()) ? d.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }) : String(v)
            }

            function statusBadge(status) {
                var s = String(status || '').toLowerCase()
                if (s === 'matched') return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-semibold border border-emerald-200 bg-emerald-50 text-emerald-700">Matched</span>'
                if (s === 'invalidated') return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-semibold border border-amber-200 bg-amber-50 text-amber-700">Invalidated</span>'
                return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-semibold border border-red-200 bg-red-50 text-red-700">Mismatched</span>'
            }

            function showTreasuryError(msg) {
                if (msg && typeof showToast === 'function') showToast(msg, 'error')
            }

            function showTreasurySuccess(msg) {
                if (msg && typeof showToast === 'function') showToast(msg, 'success')
            }

            function parseCash() {
                if (!cashInput) return 0
                return parseFloat(String(cashInput.value).replace(/,/g, '')) || 0
            }

            function expectedIncome() {
                var totals = summaryData && summaryData.totals ? summaryData.totals : null
                if (!totals) return null
                var v = parseFloat(totals.total_income)
                return isNaN(v) ? 0 : v
            }

            function userName(u, fallback) {
                if (!u) return fallback || 'Unknown'
                var name = [u.firstname, u.middlename, u.lastname].filter(function (x) { return x && String(x).trim() !== '' }).join(' ').trim()
                if (name) return name
                return u.email || fallback || 'Unknown'
            }

            function treasuryStatusNotes(record) {
                var note = record && record.override_notes ? String(record.override_notes).trim() : ''
                return note || '-'
            }

            function treasuryStatusOwner(record) {
                var status = String((record && record.status) || '').toLowerCase()
                if (status === 'mismatched') {
                    return userName(record ? record.recorded_by : null, 'Unknown')
                }
                if (status === 'invalidated') {
                    return userName(record ? record.overridden_by : null, 'Unknown')
                }
                return '-'
            }

            function loadTreasurySummary() {
                if (typeof apiFetch !== 'function') return
                apiFetch('{{ url('/api/treasury/summary') }}', { method: 'GET' })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                    .then(function (res) {
                        if (!res.ok || !res.data) {
                            showTreasuryError((res.data && res.data.message) ? String(res.data.message) : 'Could not load today\'s treasury summary.')
                            return
                        }
                        summaryData = res.data
                        var totals = res.data.totals || {}
                        if (incomeValue) incomeValue.textContent = '\u20B1' + money(totals.total_income)
                        if (servicesValue) servicesValue.textContent = (totals.total_services_covered || 0).toLocaleString()
                        if (patientsValue) patientsValue.textContent = (totals.total_patients_handled || 0).toLocaleString()

                        if (res.data.today_recorded && res.data.record) {
                            var rec = res.data.record
                            var isInvalidated = String(rec.status || '').toLowerCase() === 'invalidated'
                            if (lockedCard) lockedCard.classList.toggle('hidden', isInvalidated)
                            if (invalidatedCard) invalidatedCard.classList.toggle('hidden', !isInvalidated)
                            if (recordWrap) recordWrap.classList.toggle('hidden', !isInvalidated)
                            if (lockedIncome) lockedIncome.textContent = '\u20B1' + money(rec.total_income)
                            if (lockedServices) lockedServices.textContent = (rec.total_services_covered || 0).toLocaleString()
                            if (lockedCash) lockedCash.textContent = '\u20B1' + money(rec.cash_on_hand)
                            if (lockedStatus) lockedStatus.textContent = rec.status === 'matched' ? 'Matched' : 'Mismatched'
                            if (lockedPrintBtn) lockedPrintBtn.setAttribute('data-record-id', rec.treasury_id)
                            if (invalidatedIncome) invalidatedIncome.textContent = '\u20B1' + money(rec.total_income)
                            if (invalidatedServices) invalidatedServices.textContent = (rec.total_services_covered || 0).toLocaleString()
                            if (invalidatedCash) invalidatedCash.textContent = '\u20B1' + money(rec.cash_on_hand)
                            if (invalidatedPrintBtn) invalidatedPrintBtn.setAttribute('data-record-id', rec.treasury_id)
                        } else {
                            if (lockedCard) lockedCard.classList.add('hidden')
                            if (invalidatedCard) invalidatedCard.classList.add('hidden')
                            if (recordWrap) recordWrap.classList.remove('hidden')
                        }
                        syncCashState()
                    })
                    .catch(function () { showTreasuryError('Network error while loading today\'s treasury summary.') })
            }

            function getApiToken() {
                try {
                    return window.localStorage ? window.localStorage.getItem('api_token') : null
                } catch (e) {
                    return null
                }
            }

            function fetchReceiptHtml(url) {
                var token = getApiToken()
                var headers = { 'Accept': 'text/html' }
                if (token) headers['Authorization'] = 'Bearer ' + token
                return fetch(url, { method: 'GET', headers: headers, credentials: 'same-origin' })
            }

            function openTreasuryPreview() {
                if (!previewModal) return
                previewModal.classList.remove('hidden')
            }

            function closeTreasuryPreview() {
                previewRequestId++
                if (previewPrintBtn) {
                    previewPrintBtn.disabled = true
                    previewPrintBtn.setAttribute('aria-disabled', 'true')
                }
                if (previewFrame) {
                    previewFrame.onload = null
                    previewFrame.srcdoc = ''
                }
                if (previewModal) {
                    previewModal.classList.add('hidden')
                }
            }

            var previewRequestId = 0

            function printTreasuryReceipt(id) {
                if (!id || !previewFrame) return
                var requestId = ++previewRequestId
                if (previewPrintBtn) {
                    previewPrintBtn.disabled = true
                    previewPrintBtn.setAttribute('aria-disabled', 'true')
                }
                var url = '{{ url('/api/treasury/records') }}/' + encodeURIComponent(id) + '/print?embed=1'
                fetchReceiptHtml(url)
                    .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
                    .then(function (res) {
                        if (requestId !== previewRequestId) return
                        if (!res.ok || !res.html || res.html.indexOf('REMITTANCE RECEIPT') === -1) { showTreasuryError('Could not load the remittance receipt.'); return }
                        previewFrame.onload = function () {
                            if (requestId !== previewRequestId) return
                            var loadedDocument = previewFrame.contentDocument
                            var receiptReady = !!(loadedDocument && loadedDocument.querySelector('.report-shell'))
                            if (previewPrintBtn) {
                                previewPrintBtn.disabled = !receiptReady
                                previewPrintBtn.setAttribute('aria-disabled', receiptReady ? 'false' : 'true')
                            }
                            if (!receiptReady) showTreasuryError('The remittance receipt did not finish loading. Please try again.')
                        }
                        previewFrame.srcdoc = res.html
                        openTreasuryPreview()
                    })
                    .catch(function () {
                        if (requestId !== previewRequestId) return
                        showTreasuryError('Network error while loading the remittance receipt.')
                    })
            }

            if (previewClose) previewClose.addEventListener('click', closeTreasuryPreview)
            if (previewCloseBtn) previewCloseBtn.addEventListener('click', closeTreasuryPreview)
            if (previewModal) previewModal.addEventListener('click', function (e) { if (e.target === previewModal) closeTreasuryPreview() })
            if (previewPrintBtn) previewPrintBtn.addEventListener('click', function () {
                if (previewPrintBtn.disabled) return
                if (previewFrame && previewFrame.contentWindow && previewFrame.contentDocument && previewFrame.contentDocument.querySelector('.report-shell')) {
                    try {
                        previewFrame.contentWindow.focus()
                        previewFrame.contentWindow.print()
                    } catch (e) { showTreasuryError('Receipt loaded. Use the print dialog to print it.') }
                }
            })

            // ── Record & remit flow ──
            if (recordToggle && cashWrap) {
                recordToggle.addEventListener('click', function () {
                    var hidden = cashWrap.classList.contains('hidden')
                    cashWrap.classList.toggle('hidden', !hidden)
                    if (recordToggleIcon) recordToggleIcon.style.transform = hidden ? 'rotate(180deg)' : ''
                })
            }

            function hasCashEntry() {
                return !!cashInput && String(cashInput.value).trim() !== ''
            }

            function setHelp(text, tone) {
                if (!checkHelp) return
                checkHelp.textContent = text
                checkHelp.className = 'mt-2 text-[0.75rem] text-center ' + (tone === 'ok' ? 'text-green-700 font-medium' : 'text-slate-500')
            }

            function syncCashState() {
                if (!checkBtn) return
                var expected = expectedIncome()
                var cash = parseCash()
                var entered = hasCashEntry()
                var matches = expected !== null && entered && Math.abs(cash - expected) < 0.005
                checkBtn.disabled = !matches

                if (expected === null) {
                    setHelp('Loading today\'s income…')
                } else if (!entered) {
                    setHelp('Type the total cash to continue.')
                } else if (matches) {
                    setHelp('The amount matches today\'s income. You can continue.', 'ok')
                } else {
                    setHelp('Continue unlocks when the amount equals \u20B1' + money(expected) + '.')
                }

                if (!cashError) return
                if (entered && !matches && expected !== null) {
                    cashError.textContent = 'This doesn\'t match today\'s income of \u20B1' + money(expected) + '. Recount the cash and try again.'
                    cashError.classList.remove('hidden')
                } else {
                    cashError.textContent = ''
                    cashError.classList.add('hidden')
                }
            }

            if (cashInput) cashInput.addEventListener('input', function () {
                var raw = this.value.replace(/[^0-9.]/g, '')
                var parts = raw.split('.')
                if (parts.length > 2) parts = [parts[0], parts.slice(1).join('')]
                if (parts[0]) parts[0] = parseInt(parts[0], 10).toLocaleString('en-US')
                this.value = parts[0] + (parts.length > 1 && parts[1] !== undefined ? '.' + parts[1] : '')
                syncCashState()
            })

            if (checkBtn) checkBtn.addEventListener('click', function () {
                var cash = parseCash()
                if (!hasCashEntry() || (cash <= 0 && expectedIncome() !== 0)) {
                    if (cashError) { cashError.textContent = 'Enter the total cash on hand.'; cashError.classList.remove('hidden') }
                    return
                }

                pendingCash = cash
                if (confirmTitle) confirmTitle.textContent = 'Save today\'s income?'
                if (confirmMessage) confirmMessage.textContent = 'You are about to save \u20B1' + money(cash) + ' as today\'s remitted income.'
                if (confirmModal) {
                    confirmModal.classList.remove('hidden')
                    confirmModal.classList.add('flex')
                }
            })

            function closeConfirmModal() {
                if (confirmModal) {
                    confirmModal.classList.add('hidden')
                    confirmModal.classList.remove('flex')
                }
            }

            if (confirmClose) confirmClose.addEventListener('click', closeConfirmModal)
            if (confirmCancelBtn) confirmCancelBtn.addEventListener('click', closeConfirmModal)
            if (confirmModal) confirmModal.addEventListener('click', function (e) { if (e.target === confirmModal) closeConfirmModal() })

            if (confirmSaveBtn) confirmSaveBtn.addEventListener('click', function () {
                confirmSaveBtn.disabled = true
                if (confirmSpinner) confirmSpinner.classList.remove('hidden')

                apiFetch('{{ url('/api/treasury/remit') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ cash_on_hand: pendingCash, confirm: true })
                }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                    .then(function (res) {
                        confirmSaveBtn.disabled = false
                        if (confirmSpinner) confirmSpinner.classList.add('hidden')
                        closeConfirmModal()

                        if (!res.ok || !res.data) {
                            var msg = (res.data && res.data.message) ? String(res.data.message) : 'Could not save today\'s income.'
                            if (res.data && res.data.code === 'TODAY_ALREADY_RECORDED') {
                                showTreasurySuccess('Today\'s income has already been recorded.')
                                loadTreasurySummary()
                                return
                            }
                            showTreasuryError(msg)
                            return
                        }

                        showTreasurySuccess('Today\'s income was saved. Payments are locked until tomorrow.')
                        loadTreasurySummary()
                        recordsPage = 1
                        loadTreasuryRecords(1)
                        if (cashInput) cashInput.value = ''
                        syncCashState()
                        if (cashWrap && !cashWrap.classList.contains('hidden') && recordToggle) recordToggle.click()
                        var id = res.data.record ? res.data.record.treasury_id : null
                        if (id) setTimeout(function () { printTreasuryReceipt(id) }, 400)
                    })
                    .catch(function () {
                        confirmSaveBtn.disabled = false
                        if (confirmSpinner) confirmSpinner.classList.add('hidden')
                        closeConfirmModal()
                        showTreasuryError('Network error while saving today\'s income.')
                    })
            })

            if (lockedPrintBtn) lockedPrintBtn.addEventListener('click', function () {
                var id = lockedPrintBtn.getAttribute('data-record-id')
                printTreasuryReceipt(id)
            })

            if (invalidatedPrintBtn) invalidatedPrintBtn.addEventListener('click', function () {
                var id = invalidatedPrintBtn.getAttribute('data-record-id')
                printTreasuryReceipt(id)
            })

            // ── Tab switching (patch: green pill toggle) ──
            function switchTreasuryTab(tab) {
                var isRemit = tab === 'remit'
                var on  = ['border-green-600', 'bg-green-600', 'text-white']
                var off = ['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50']
                if (panelRemit) panelRemit.classList.toggle('hidden', !isRemit)
                if (panelRecords) panelRecords.classList.toggle('hidden', isRemit)
                ;[[tabRemit, isRemit], [tabRecords, !isRemit]].forEach(function (pair) {
                    var btn = pair[0], active = pair[1]
                    if (!btn) return
                    on.forEach(function (c) { btn.classList.toggle(c, active) })
                    off.forEach(function (c) { btn.classList.toggle(c, !active) })
                })
                if (!isRemit) {
                    recordsPage = 1
                    loadTreasuryRecords(1)
                }
            }

            if (tabRemit) tabRemit.addEventListener('click', function () { switchTreasuryTab('remit') })
            if (tabRecords) tabRecords.addEventListener('click', function () { switchTreasuryTab('records') })

            // ── Treasury records list ──
            function loadTreasuryRecords(page) {
                if (typeof apiFetch !== 'function' || !recordsBody) return
                page = page || recordsPage
                recordsBody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-[0.78rem] text-slate-400">Loading treasury records…</td></tr>'
                var q = 'per_page=10&page=' + page
                if (trDateFrom && trDateFrom.value) q += '&start_date=' + encodeURIComponent(trDateFrom.value)
                if (trDateTo && trDateTo.value) q += '&end_date=' + encodeURIComponent(trDateTo.value)
                var url = '{{ url('/api/treasury/records') }}?' + q
                apiFetch(url, { method: 'GET' })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                    .then(function (res) {
                        if (!res.ok || !res.data) {
                            recordsBody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-[0.78rem] text-slate-500">Could not load treasury records. Select Refresh to try again.</td></tr>'
                            return
                        }
                        var rows = Array.isArray(res.data.data) ? res.data.data : []
                        recordsPage = res.data.current_page || page
                        recordsLastPage = res.data.last_page || 1
                        recordsTotal = res.data.total || 0
                        renderTreasuryRecords(rows)
                    })
                    .catch(function () {
                        recordsBody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-[0.78rem] text-slate-500">Network error. Check your connection, then select Refresh.</td></tr>'
                    })
            }

            function renderTreasuryRecords(rows) {
                if (!recordsBody) return
                if (!rows.length) {
                    var emptyMsg = trDateRangeActive() ? 'No records in this date range. Try different dates or clear them.' : 'No treasury records yet. Saved remittances will show up here.'
                    recordsBody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-[0.78rem] text-slate-500">' + emptyMsg + '</td></tr>'
                    if (recordsPagination) recordsPagination.innerHTML = ''
                    var c0 = document.getElementById('receptionTreasuryResultCount'); if (c0) c0.textContent = 'No entries'
                    return
                }

                recordsBody.innerHTML = rows.map(function (r) {
                    var recBy = userName(r.recorded_by, 'Unknown')
                    var recByIsSelf = typeof window.mhoIsSignedInUser === 'function' && window.mhoIsSignedInUser(r.recorded_by)
                    var recByCell = (typeof window.userProfileLink === 'function' && !recByIsSelf)
                        ? (window.userProfileLink(r.recorded_by, (r.recorded_by && r.recorded_by.role) || 'receptionist', recBy) || treasuryEscHtml(recBy))
                        : treasuryEscHtml(recBy)
                    var dateLabel = r.record_date || ''
                    var timeLabel = fmtTime(r.created_at)
                    var statusHtml = statusBadge(r.status)
                    var notesLabel = treasuryStatusNotes(r)
                    var statusOwner = treasuryStatusOwner(r)
                    return '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-700 min-w-[11rem] whitespace-nowrap">' + recByCell + '</td>' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap">' + treasuryEscHtml(dateLabel) + '</td>' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap">' + treasuryEscHtml(timeLabel) + '</td>' +
                        '<td class="py-3 px-3 whitespace-nowrap">' + statusHtml + '</td>' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-500 min-w-[9rem] max-w-[12rem] whitespace-normal break-words align-top">' + treasuryEscHtml(notesLabel) + '</td>' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-700 min-w-[11rem] whitespace-nowrap">' + treasuryEscHtml(statusOwner) + '</td>' +
                        '<td class="py-3 px-3 text-right whitespace-nowrap">' +
                            '<div class="inline-flex items-center justify-end gap-2">' +
                                '<button type="button" class="tr-see-details inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap" data-record-id="' + r.treasury_id + '">' +
                                    '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>View details</button>' +
                                '<button type="button" class="tr-print inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap" data-record-id="' + r.treasury_id + '">' +
                                    '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3h12v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>Print receipt</button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>'
                }).join('')
                renderTreasuryPagination()
            }

            // ── Pagination (patch: windowed pager + footer count) ──
            function renderTreasuryPagination() {
                if (!recordsPagination) return
                var countEl = document.getElementById('receptionTreasuryResultCount')
                var cur = recordsPage, totalPages = recordsLastPage, per = 10
                if (countEl) countEl.textContent = recordsTotal > 0
                    ? 'Showing ' + (((cur - 1) * per) + 1) + '–' + Math.min(cur * per, recordsTotal) + ' of ' + recordsTotal
                    : 'No entries'
                if (recordsTotal === 0 || totalPages <= 1) { recordsPagination.innerHTML = ''; return }
                var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
                var inactive = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
                var disabled = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
                var active = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
                var first = Math.max(1, cur - 2), last = Math.min(totalPages, first + 4)
                first = Math.max(1, last - 4)
                var h = '<button type="button" class="' + (cur === 1 ? disabled : inactive) + '" data-page="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
                if (first > 1) { h += '<button type="button" class="' + inactive + '" data-page="1">1</button>'; if (first > 2) h += '<span class="px-1 text-slate-400">…</span>' }
                for (var i = first; i <= last; i++) h += '<button type="button" class="' + (i === cur ? active : inactive) + '" data-page="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
                if (last < totalPages) { if (last < totalPages - 1) h += '<span class="px-1 text-slate-400">…</span>'; h += '<button type="button" class="' + inactive + '" data-page="' + totalPages + '">' + totalPages + '</button>' }
                h += '<button type="button" class="' + (cur === totalPages ? disabled : inactive) + '" data-page="next"' + (cur === totalPages ? ' disabled' : '') + '>Next ›</button>'
                recordsPagination.innerHTML = h
                recordsPagination.querySelectorAll('button[data-page]').forEach(function (b) {
                    b.addEventListener('click', function () {
                        var p = b.getAttribute('data-page'), next = cur
                        if (p === 'prev' && cur > 1) next = cur - 1
                        else if (p === 'next' && cur < totalPages) next = cur + 1
                        else if (p !== 'prev' && p !== 'next') next = parseInt(p, 10) || cur
                        if (next === cur) return
                        recordsPage = next
                        loadTreasuryRecords(next)
                    })
                })
            }

            if (recordsBody) recordsBody.addEventListener('click', function (e) {
                var detailBtn = e.target.closest ? e.target.closest('.tr-see-details') : null
                var printBtn = e.target.closest ? e.target.closest('.tr-print') : null
                if (detailBtn) {
                    fetchTreasuryDetail(detailBtn.getAttribute('data-record-id'))
                } else if (printBtn) {
                    printTreasuryReceipt(printBtn.getAttribute('data-record-id'))
                }
            })

            function fetchTreasuryDetail(id) {
                if (typeof apiFetch !== 'function' || !id || !detailsBody) return
                detailsBody.innerHTML = '<p class="text-sm text-slate-400 py-6 text-center">Loading details…</p>'
                if (detailsModal) {
                    detailsModal.classList.remove('hidden')
                    detailsModal.classList.add('flex')
                }
                apiFetch('{{ url('/api/treasury/records') }}/' + encodeURIComponent(id), { method: 'GET' })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                    .then(function (res) {
                        if (!res.ok || !res.data) {
                            detailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Could not load this record.</p>'
                            return
                        }
                        renderTreasuryDetail(res.data)
                    })
                    .catch(function () {
                        detailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Network error while loading details.</p>'
                    })
            }

            function renderTreasuryDetail(rec) {
                if (!detailsBody) return
                var matched = rec.status === 'matched'
                var diff = parseFloat(rec.difference) || 0
                var recBy = userName(rec.recorded_by, 'Unknown')
                var dateLabel = rec.record_date || '-'
                var timeLabel = fmtDateTime(rec.created_at)
                var statusHtml = statusBadge(rec.status)
                var overrideHtml = ''
                if (rec.overridden_by || rec.override_total_income !== null || rec.override_cash_on_hand !== null) {
                    overrideHtml = '<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">' +
                        '<p class="text-[0.78rem] font-semibold text-amber-700 mb-2">Changed by an admin</p>' +
                        '<div class="text-[0.78rem] text-amber-800 space-y-1">' +
                            '<p>Income: \u20B1' + money(rec.override_total_income) + (rec.total_income !== null ? ' <span class="text-amber-600">(was \u20B1' + money(rec.total_income) + ')</span>' : '') + '</p>' +
                            '<p>Cash: \u20B1' + money(rec.override_cash_on_hand) + (rec.cash_on_hand !== null ? ' <span class="text-amber-600">(was \u20B1' + money(rec.cash_on_hand) + ')</span>' : '') + '</p>' +
                            (rec.override_total_services_covered !== null ? '<p>Services covered: ' + rec.override_total_services_covered + ' <span class="text-amber-600">(was ' + rec.total_services_covered + ')</span></p>' : '') +
                            (rec.override_total_patients_handled !== null ? '<p>Patients handled: ' + rec.override_total_patients_handled + ' <span class="text-amber-600">(was ' + rec.total_patients_handled + ')</span></p>' : '') +
                            (rec.override_notes ? '<p class="pt-1 text-amber-900">' + treasuryEscHtml(rec.override_notes) + '</p>' : '') +
                            '<p class="pt-1 text-amber-700">By: ' + treasuryEscHtml(userName(rec.overridden_by, 'Admin')) + '</p>' +
                        '</div>' +
                    '</div>'
                }

                var row = function (label, value, extra) {
                    return '<div class="flex items-center justify-between gap-3 px-4 py-3"><span class="text-[0.78rem] text-slate-500">' + label + '</span><span class="text-[0.82rem] font-semibold text-slate-900 text-right">' + value + ' ' + (extra || '') + '</span></div>'
                }

                detailsBody.innerHTML =
                    '<div class="rounded-xl border border-slate-200 divide-y divide-slate-200">' +
                        row('Recorded by', treasuryEscHtml(recBy)) +
                        row('Date', treasuryEscHtml(dateLabel)) +
                        row('Time', treasuryEscHtml(timeLabel)) +
                        row('Patients handled', (rec.total_patients_handled || 0).toLocaleString()) +
                        row('Services covered', (rec.total_services_covered || 0).toLocaleString()) +
                        row('Total income', '\u20B1' + money(rec.total_income)) +
                        row('Cash on hand', '\u20B1' + money(rec.cash_on_hand)) +
                        row('Difference', (diff < 0 ? '-' : '+') + money(Math.abs(diff)), matched ? '' : (diff < 0 ? '<span class="text-red-600 text-[0.72rem]">(less than income)</span>' : '<span class="text-amber-600 text-[0.72rem]">(more than income)</span>')) +
                        row('Status', statusHtml) +
                    '</div>' + overrideHtml
            }

            if (detailsClose) detailsClose.addEventListener('click', function () {
                if (detailsModal) { detailsModal.classList.add('hidden'); detailsModal.classList.remove('flex') }
            })
            if (detailsModal) detailsModal.addEventListener('click', function (e) {
                if (e.target === detailsModal) { detailsModal.classList.add('hidden'); detailsModal.classList.remove('flex') }
            })

            if (recordsRefresh) recordsRefresh.addEventListener('click', function () { loadTreasuryRecords(recordsPage) })

            function trDateRangeActive() {
                return !!((trDateFrom && trDateFrom.value) || (trDateTo && trDateTo.value))
            }
            function trDateRangeChanged() {
                if (trDateClear) trDateClear.classList.toggle('hidden', !trDateRangeActive())
                recordsPage = 1
                loadTreasuryRecords(1)
            }
            if (trDateFrom) trDateFrom.addEventListener('change', trDateRangeChanged)
            if (trDateTo) trDateTo.addEventListener('change', trDateRangeChanged)
            if (trDateClear) trDateClear.addEventListener('click', function () {
                if (trDateFrom) trDateFrom.value = ''
                if (trDateTo) trDateTo.value = ''
                trDateRangeChanged()
            })

            syncCashState()
            loadTreasurySummary()
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>
