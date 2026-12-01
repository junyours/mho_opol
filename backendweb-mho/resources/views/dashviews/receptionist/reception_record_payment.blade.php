{{-- ═══════════════════════ PART 1: new tokens + page + panels + appointment picker ═══════════════════════ --}}
@php
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60';
    // Toggle buttons get their colours from JS, so the base carries none (see the walk-ins file for why).
    $toggleBase = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border text-[0.78rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60';
    $toggleOn   = 'bg-green-600 text-white border-green-600';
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
    $step       = 'flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-green-50 border border-green-200 text-[0.7rem] font-semibold text-green-700';
    $pickerBtn  = 'absolute right-1 top-1 inline-flex h-8 items-center rounded-lg border border-green-200 bg-green-50 px-3 text-[0.72rem] font-semibold text-green-700 transition-colors hover:bg-green-100 disabled:cursor-not-allowed disabled:opacity-60';
    $thead      = 'bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200';
    $th         = 'py-2.5 px-3 font-semibold text-left whitespace-nowrap';
    $quickBtn   = 'reception-quick-amount h-10 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 disabled:cursor-not-allowed';
    $discBtn    = 'reception-discount-option w-full text-left rounded-xl border px-3 py-2.5 transition-colors disabled:cursor-not-allowed';
@endphp

<div class="space-y-5">

    {{-- Page tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        <button id="receptionBillingTabRecord" type="button" class="{{ $pageTab }} {{ $pageTabOn }}">
            <x-lucide-banknote class="w-[15px] h-[15px]" /> Record payment
        </button>
        <button id="receptionBillingTabTransactions" type="button" class="{{ $pageTab }} {{ $pageTabOff }}">
            <x-lucide-receipt class="w-[15px] h-[15px]" /> Transactions record
        </button>
    </div>

    {{-- ═════════ RECORD PAYMENT ═════════ --}}
    <div id="receptionBillingPanelRecord" class="space-y-5">
        {{-- Toasts carry the messages; these stay for compatibility. --}}
        <div id="receptionPaymentError" class="hidden"></div>
        <div id="receptionPaymentSuccess" class="hidden"></div>

        <div id="receptionPaymentLockNotice" class="hidden rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[0.8rem] text-amber-800 flex items-start gap-2.5">
            <x-lucide-lock class="w-4 h-4 mt-0.5 shrink-0" />
            <span>Today&apos;s income has already been recorded and remitted. Payment recording is locked until tomorrow.</span>
        </div>

        <form id="receptionPaymentForm" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" novalidate>

            {{-- Left: which visit + the bill --}}
            <div class="lg:col-span-7 space-y-5 min-w-0">
                <section class="{{ $cardBase }} p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="{{ $step }}">1</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Which visit is being paid?</h2>
                            <p class="text-xs text-slate-500">Pick from today&apos;s served visits that are waiting for payment.</p>
                        </div>
                    </div>
                    <label for="reception_payment_appointment_display" class="{{ $label }}">Appointment <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input id="reception_payment_appointment_display" type="text" readonly class="{{ $field }} cursor-pointer pr-24" placeholder="Choose an appointment">
                        <input id="reception_payment_appointment_id" type="hidden" required>
                        <button id="receptionPaymentBrowseBtn" type="button" class="{{ $pickerBtn }}">Browse</button>
                    </div>

                    <div id="receptionPaymentAppointmentPreview" class="mt-4 rounded-xl border border-slate-200 bg-slate-50/50 p-4 flex flex-col min-h-[220px]">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="text-[0.82rem] font-semibold text-slate-900">Appointment summary</span>
                            <span id="receptionPaymentApptTypeBadge" class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-[0.68rem] font-semibold text-blue-700 empty:hidden"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                            <div class="min-w-0">
                                <span class="{{ $infoLabel }} block">Patient</span>
                                <span id="receptionPaymentSummaryPatient" class="block text-[0.9rem] font-semibold text-slate-900 break-words">-</span>
                            </div>
                            <div class="min-w-0">
                                <span class="{{ $infoLabel }} block">Doctor</span>
                                <span id="receptionPaymentSummaryDoctor" class="block text-[0.9rem] font-semibold text-slate-900 break-words">-</span>
                            </div>
                        </div>
                        <div class="border-t border-line pt-3 flex-1">
                            <span class="{{ $infoLabel }} block mb-1.5">Services</span>
                            <div id="receptionPaymentServicesDisplay" class="text-[0.8rem] text-slate-400">Select an appointment first</div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-line grid grid-cols-3 gap-2 text-center">
                            <div>
                                <span class="{{ $infoLabel }} block">Original</span>
                                <span id="receptionPaymentAmountDisplay" class="block text-[0.95rem] font-bold text-slate-800 tabular-nums">PHP 0.00</span>
                            </div>
                            <div class="border-x border-line">
                                <span class="{{ $infoLabel }} block">Net due</span>
                                <span id="receptionPaymentNetAmountDisplay" class="block text-[0.95rem] font-bold text-emerald-700 tabular-nums">PHP 0.00</span>
                            </div>
                            <div>
                                <span class="{{ $infoLabel }} block">Change</span>
                                <span id="receptionPaymentChangeDisplay" class="block text-[0.95rem] font-bold text-slate-800 tabular-nums">PHP 0.00</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right: take the money --}}
            <div class="lg:col-span-5 lg:sticky lg:top-4 min-w-0">
                <section class="{{ $cardBase }} p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="{{ $step }}">2</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Take the payment</h2>
                            <p class="text-xs text-slate-500">Choose any discount, then enter the cash received.</p>
                        </div>
                    </div>

                    {{-- Discounts are always visible. The hidden input holds the value; the cards are its only visible state. --}}
                    <div id="receptionPaymentDiscountWrap" class="mb-4">
                        <label class="{{ $label }}">Discount type</label>
                        <input type="hidden" id="reception_payment_discount_type" value="none">
                        <div id="receptionPaymentDiscountOptions" class="grid grid-cols-2 gap-2">
                            <button type="button" data-discount-type="none" class="{{ $discBtn }}">
                                <span class="block text-[0.78rem] font-semibold text-slate-800">No discount</span>
                                <span class="block text-[0.7rem] text-slate-500">Full price</span>
                            </button>
                            <button type="button" data-discount-type="senior" class="{{ $discBtn }}">
                                <span class="block text-[0.78rem] font-semibold text-slate-800">Senior</span>
                                <span class="block text-[0.7rem] text-slate-500">20% off</span>
                            </button>
                            <button type="button" data-discount-type="pwd" class="{{ $discBtn }}">
                                <span class="block text-[0.78rem] font-semibold text-slate-800">PWD</span>
                                <span class="block text-[0.7rem] text-slate-500">20% off</span>
                            </button>
                            <button type="button" data-discount-type="local_resident" class="{{ $discBtn }}">
                                <span class="block text-[0.78rem] font-semibold text-slate-800">Local Resident Subsidy</span>
                                <span class="block text-[0.7rem] text-slate-500">100% off</span>
                            </button>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                            <span class="{{ $infoLabel }}">Discount amount</span>
                            <span id="receptionPaymentDiscountAmountDisplay" class="text-[0.85rem] font-semibold text-slate-800 tabular-nums">PHP 0.00</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="reception_payment_money_paid" class="{{ $label }}">Money received <span class="text-red-500">*</span></label>
                        {{-- The one deliberately large field on this page: it is what the cashier types most. --}}
                        <input id="reception_payment_money_paid" type="text" inputmode="decimal" autocomplete="off" class="{{ $field }} h-12 text-[1.1rem] font-bold tabular-nums disabled:opacity-60" placeholder="0.00">
                        <div id="reception_payment_money_paid_error" class="hidden mt-1.5 text-[0.78rem] text-red-600"></div>
                        <div id="receptionPaymentQuickAmounts" class="mt-2.5 grid grid-cols-3 gap-2">
                            <button type="button" data-quick-amount="exact" class="reception-quick-amount h-10 rounded-xl border border-green-200 bg-green-50 text-[0.8rem] font-semibold text-green-700 transition-colors hover:border-green-400 hover:bg-green-100 disabled:cursor-not-allowed">Exact</button>
                            <button type="button" data-quick-amount="100" class="{{ $quickBtn }}">100</button>
                            <button type="button" data-quick-amount="200" class="{{ $quickBtn }}">200</button>
                            <button type="button" data-quick-amount="300" class="{{ $quickBtn }}">300</button>
                            <button type="button" data-quick-amount="500" class="{{ $quickBtn }}">500</button>
                            <button type="button" data-quick-amount="1000" class="{{ $quickBtn }}">1000</button>
                        </div>
                    </div>

                    <div class="mb-5 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                        <span class="{{ $infoLabel }}">Payment mode</span>
                        <span class="text-[0.82rem] font-semibold text-slate-700">Cash</span>
                    </div>

                    <button id="receptionPaymentSubmit" type="submit" class="{{ $btnPrimary }} w-full h-11 text-[0.85rem]">
                        <span id="receptionPaymentSubmitSpinner" class="hidden w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span id="receptionPaymentSubmitLabel">Record payment</span>
                    </button>
                    <p class="mt-3 text-[0.72rem] leading-relaxed text-slate-400">You will review the receipt before the payment is saved.</p>
                </section>
            </div>
        </form>
    </div>

    {{-- ═════════ TRANSACTIONS ═════════ --}}
    <div id="receptionBillingPanelTransactions" class="hidden space-y-5">
        <div class="{{ $cardBase }} p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
                <div>
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Transactions record</h2>
                    <p class="text-xs text-slate-500">One row per patient per day. Open a row to see every payment.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button id="receptionTransactionsTodayOnlyBtn" type="button" class="{{ $toggleBase }} {{ $toggleOn }}">Today only</button>
                    <button type="button" id="recTransRefreshBtn" class="{{ $pillBtn }}">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" /> Refresh
                    </button>
                </div>
            </div>

            <div id="receptionTransactionsError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-3 min-w-0">
                    <label for="receptionTransactionsSearch" class="{{ $label }}">Search</label>
                    <input id="receptionTransactionsSearch" type="text" class="{{ $field }}" placeholder="Patient name or ref #">
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="receptionTransactionsType" class="{{ $label }}">Type</label>
                    <select id="receptionTransactionsType" class="{{ $field }}">
                        <option value="">All types</option>
                        <option value="walk-in">Walk-in</option>
                        <option value="scheduled">Scheduled</option>
                    </select>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="receptionTransactionsStatus" class="{{ $label }}">Status</label>
                    <select id="receptionTransactionsStatus" class="{{ $field }}">
                        <option value="">All statuses</option>
                        <option value="paid">Paid</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-3 min-w-0">
                    <label class="{{ $label }}">Date range</label>
                    <div class="flex items-center gap-2">
                        <input id="receptionTransactionsDateFrom" type="date" class="{{ $field }}" title="From date">
                        <span class="text-[0.72rem] text-slate-400">to</span>
                        <input id="receptionTransactionsDateTo" type="date" class="{{ $field }}" title="To date">
                    </div>
                </div>
                <div class="sm:col-span-2 lg:col-span-2 min-w-0">
                    <label for="receptionTransactionsServiceSearch" class="{{ $label }}">Service</label>
                    <div class="relative">
                        <input id="receptionTransactionsServiceSearch" type="text" class="{{ $field }}" placeholder="All services" autocomplete="off">
                        <input id="receptionTransactionsServiceId" type="hidden">
                        <div id="receptionTransactionsServiceResults" class="hidden absolute left-0 right-0 top-full mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-[0_12px_30px_rgba(15,23,42,0.12)] max-h-64 overflow-y-auto overscroll-contain z-50"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="{{ $cardBase }} overflow-hidden">
            <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[420px]">
                <table class="min-w-[860px] w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="{{ $thead }}">
                            <th class="{{ $th }} rounded-l-lg">Date</th>
                            <th class="{{ $th }}">Patient</th>
                            <th class="{{ $th }}">Type</th>
                            <th class="{{ $th }}">Discount</th>
                            <th class="{{ $th }} text-right">Net</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }}">Processed by</th>
                            <th class="{{ $th }} text-right rounded-r-lg">Action</th>
                        </tr>
                    </thead>
                    <tbody id="receptionTransactionsTableBody"></tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                <span id="receptionTransactionsResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                <div id="receptionTransactionsPagination" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>
    </div>
</div>

{{-- Appointment picker. JS fills the list and the details, and toggles `hidden` + `flex`. --}}
<div id="receptionPaymentAppointmentModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] {{ $modalCard }} overflow-hidden flex flex-col">
        <div class="px-5 py-4 border-b border-line shrink-0 flex items-start justify-between gap-3">
            <div>
                <h3 class="text-[0.95rem] font-semibold text-slate-900">Select today&apos;s appointment</h3>
                <p class="text-[0.75rem] text-slate-500">Choose an appointment to record payment for.</p>
            </div>
            <button id="receptionPaymentApptModalClose" type="button" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="flex flex-col md:flex-row flex-1 min-h-0">
            <div class="md:w-1/2 md:border-r border-line flex flex-col min-h-0">
                <div class="px-4 py-3 border-b border-line shrink-0 flex items-center gap-2">
                    <input id="receptionPaymentApptSearch" type="text" class="{{ $field }} flex-1" placeholder="Name, email or queue code">
                    <button type="button" id="recPaymentApptRefreshBtn" class="{{ $pillBtn }}">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" /> Refresh
                    </button>
                </div>
                <div id="receptionPaymentApptList" class="flex-1 overflow-y-auto p-3 space-y-2 scrollbar-hidden">
                    <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading today&apos;s appointments…</div>
                </div>
            </div>
            <div class="hidden md:flex md:w-1/2 flex-col min-h-0 bg-slate-50/60">
                <div class="px-5 py-3.5 border-b border-line shrink-0 bg-white">
                    <div class="text-[0.9rem] font-semibold text-slate-900">Appointment details</div>
                </div>
                <div id="receptionPaymentApptDetail" class="flex-1 overflow-y-auto p-5">
                    <div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment from the list.</div>
                </div>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line shrink-0 flex flex-wrap items-center justify-end gap-2">
            <button type="button" id="receptionPaymentApptModalCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="receptionPaymentApptModalSelect" class="{{ $btnPrimary }}" disabled>Select appointment</button>
        </div>
    </div>
</div>


{{-- ═══════════════════════ PART 2: restyled modals (same IDs) ═══════════════════════ --}}

{{-- Transaction history. --}}
<div id="receptionTxHistoryOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none {{ $modalCard }} flex overflow-hidden">
        <div class="w-1/2 border-r border-line flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[0.95rem] font-semibold text-slate-900">Transaction history</div>
                    <div id="receptionTxHistorySubtitle" class="text-[0.75rem] text-slate-500 truncate">Loading…</div>
                </div>
                <button type="button" id="receptionTxHistoryClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div id="receptionTxHistoryBody" class="flex-1 overflow-y-auto p-4 space-y-2 scrollbar-hidden">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>
            </div>
        </div>
        <div class="w-1/2 flex flex-col min-h-0 bg-slate-50/60">
            <div class="px-5 py-4 border-b border-line shrink-0 bg-white">
                <div class="text-[0.95rem] font-semibold text-slate-900">Transaction details</div>
            </div>
            <div id="receptionTxHistoryDetailBody" class="flex-1 overflow-y-auto p-5">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a transaction to view details.</div>
            </div>
        </div>
    </div>
</div>

{{-- Payment review. JS drops the receipt card into #receptionPaymentReviewContent and runs a 3-second confirm countdown. --}}
<div id="receptionPaymentReviewOverlay" class="hidden fixed inset-0 z-[80] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg flex flex-col {{ $modalCard }}" style="max-height:90vh">
        <div class="flex-shrink-0 px-5 py-4 border-b border-line flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-brand-soft text-brand"><x-lucide-receipt class="w-[18px] h-[18px]" /></span>
            <div class="flex-1 min-w-0">
                <h3 id="receptionPaymentReviewTitle" class="text-[0.95rem] font-semibold text-slate-900">Review payment details</h3>
                <p id="receptionPaymentReviewSubtitle" class="text-[0.75rem] text-slate-500">Please verify all payment information before confirming</p>
            </div>
            <button id="receptionPaymentReviewClose" type="button" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="flex-1 overflow-y-auto px-5 py-4 min-h-0">
            <div id="receptionPaymentReviewContent" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 text-[0.82rem] text-slate-700 leading-relaxed">
                <div class="text-center text-slate-400 py-4">Loading receipt data…</div>
            </div>
        </div>
        <div id="receptionPaymentReviewFooter" class="flex-shrink-0 px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2">
            <button type="button" id="receptionPaymentReviewCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="receptionPaymentReviewConfirm" class="{{ $btnPrimary }}">Confirm Payment</button>
        </div>
    </div>
</div>

{{-- Receipt preview after the payment is saved. Toggled with `hidden` only, so the inner wrapper does the centring. --}}
<div id="receptionPaymentReceiptOverlay" class="hidden fixed inset-0 z-[97] bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6 overflow-y-auto">
    <div class="min-h-full flex items-center justify-center">
        <div class="w-full max-w-7xl {{ $modalCard }} overflow-hidden flex flex-col max-h-[94vh]">
            <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4 shrink-0">
                <div class="min-w-0">
                    <h3 id="receptionPaymentReceiptTitle" class="text-[0.95rem] font-semibold text-slate-900">Payment receipt preview</h3>
                    <p class="mt-1 text-[0.78rem] text-slate-500">Review the receipt here, then print it or save it as PDF when ready.</p>
                </div>
                <button type="button" id="receptionPaymentReceiptClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-4 bg-slate-50 flex-1 overflow-auto min-h-0">
                <iframe id="receptionPaymentReceiptFrame" title="Payment receipt preview" class="block w-full h-[72vh] bg-white rounded-xl border border-slate-200"></iframe>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4 shrink-0">
                <button type="button" id="receptionPaymentReceiptCloseBtn" class="{{ $btnGhost }}">Close</button>
                <button type="button" id="receptionPaymentReceiptPrintBtn" disabled aria-disabled="true" class="{{ $btnPrimary }} disabled:cursor-not-allowed disabled:opacity-50"><x-lucide-printer class="w-4 h-4" /> Download / Print</button>
            </div>
        </div>
    </div>
</div>

{{-- Receipt card styling and transaction detail accents --}}

<style>
    /* ── Receipt card styles (shared with print/payment_receipt.blade.php) ── */
    .letterhead-logo {
        width: 42px;
        height: 42px;
        object-fit: contain;
    }
    .receipt-figures {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum" 1;
    }
    .receipt-torn {
        height: 14px;
        background-image:
            linear-gradient(-45deg, transparent 8px, #fff 8px),
            linear-gradient(45deg, transparent 8px, #fff 8px);
        background-size: 16px 32px;
        background-position: left bottom;
        background-repeat: repeat-x;
    }
    /* State toggling: set data-state="finalized" or data-state="review" on #receiptRoot */
    #receiptRoot[data-state="finalized"] .state-review { display: none; }
    #receiptRoot[data-state="review"] .state-finalized { display: none; }
    #receiptRoot[data-state="review"] .receipt-accent { color: rgb(180 83 9); }
    #receiptRoot[data-state="finalized"] .receipt-accent { color: rgb(4 120 87); }

    * {
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    .receipt-shell,
    .receipt-shell *,
    #receptionTxHistoryDetailBody,
    #receptionTxHistoryDetailBody * {
        border-color: #0f172a !important;
    }
    .receipt-print-btn:disabled { opacity: 0.5; cursor: not-allowed; }

</style>

{{-- Hidden receipt card template (cloned and populated by JS) --}}
<div id="receiptCardTemplate" class="hidden" aria-hidden="true">
    <x-receipt-card />
</div>

{{-- ═══════════════════════ Existing script (with PATCHES A–D applied) ═══════════════════════ --}}

<script>
    ;(function () {
        function onReady() {
        var recordTab = document.getElementById('receptionBillingTabRecord')
        var txTab = document.getElementById('receptionBillingTabTransactions')
        var recordPanel = document.getElementById('receptionBillingPanelRecord')
        var txPanel = document.getElementById('receptionBillingPanelTransactions')

        var paymentError = document.getElementById('receptionPaymentError')
        var paymentSuccess = document.getElementById('receptionPaymentSuccess')
        var paymentForm = document.getElementById('receptionPaymentForm')
        var paymentSubmit = document.getElementById('receptionPaymentSubmit')
        var paymentSubmitSpinner = document.getElementById('receptionPaymentSubmitSpinner')
        var paymentSubmitLabel = document.getElementById('receptionPaymentSubmitLabel')

        var appointmentDisplay = document.getElementById('reception_payment_appointment_display')
        var appointmentIdInput = document.getElementById('reception_payment_appointment_id')
        var appointmentPreview = document.getElementById('receptionPaymentAppointmentPreview')
        var servicesDisplay = document.getElementById('receptionPaymentServicesDisplay')
        var amountDisplay = document.getElementById('receptionPaymentAmountDisplay')
        var discountDisplay = document.getElementById('receptionPaymentDiscountAmountDisplay')
        var netDisplay = document.getElementById('receptionPaymentNetAmountDisplay')
        var changeDisplay = document.getElementById('receptionPaymentChangeDisplay')
        var moneyPaidInput = document.getElementById('reception_payment_money_paid')
        var moneyPaidError = document.getElementById('reception_payment_money_paid_error')
        var MONEY_MAX_INT_DIGITS = 8
        var MONEY_MAX_DECIMAL_DIGITS = 2
        var MONEY_MAX = 99999999.99
        var MONEY_LIMIT_MESSAGE = 'Money received cannot exceed PHP 99,999,999.99.'
        if (moneyPaidInput) {
            moneyPaidInput.addEventListener('input', function () {
                var raw = this.value.replace(/[^0-9.]/g, '')
                var parts = raw.split('.')
                if (parts.length > 2) parts = [parts[0], parts.slice(1).join('')]
                var truncated = false
                var intPart = parts[0].replace(/^0+(?=\d)/, '')
                if (intPart.length > MONEY_MAX_INT_DIGITS) {
                    intPart = intPart.slice(0, MONEY_MAX_INT_DIGITS)
                    truncated = true
                }
                var decPart = parts.length > 1 && parts[1] !== undefined ? parts[1] : null
                if (decPart !== null && decPart.length > MONEY_MAX_DECIMAL_DIGITS) {
                    decPart = decPart.slice(0, MONEY_MAX_DECIMAL_DIGITS)
                    truncated = true
                }
                this.value = (intPart ? parseInt(intPart, 10).toLocaleString('en-US') : '') +
                    (decPart !== null ? '.' + decPart : '')
                if (moneyPaidError) {
                    if (truncated) {
                        moneyPaidError.textContent = MONEY_LIMIT_MESSAGE
                        moneyPaidError.classList.remove('hidden')
                    } else {
                        moneyPaidError.classList.add('hidden')
                        moneyPaidError.textContent = ''
                    }
                }
                refreshTotalsUI()
            })
        }
        var discountTypeSelect = document.getElementById('reception_payment_discount_type')
        var quickAmountButtons = function () { return Array.prototype.slice.call(document.querySelectorAll('.reception-quick-amount')) }
        var discountOptionButtons = function () { return Array.prototype.slice.call(document.querySelectorAll('.reception-discount-option')) }

        var reviewOverlay = document.getElementById('receptionPaymentReviewOverlay')
        var reviewContent = document.getElementById('receptionPaymentReviewContent')
        var reviewTitle = document.getElementById('receptionPaymentReviewTitle')
        var reviewSubtitle = document.getElementById('receptionPaymentReviewSubtitle')
        var reviewCancel = document.getElementById('receptionPaymentReviewCancel')
        var reviewConfirm = document.getElementById('receptionPaymentReviewConfirm')
        var reviewCloseBtn = document.getElementById('receptionPaymentReviewClose')
        var reviewConfirmDefaultHtml = reviewConfirm ? reviewConfirm.innerHTML : ''
        var reviewResolver = null
        var reviewDelayTimer = null

        var receiptOverlay = document.getElementById('receptionPaymentReceiptOverlay')
        var receiptFrame = document.getElementById('receptionPaymentReceiptFrame')
        var receiptTitle = document.getElementById('receptionPaymentReceiptTitle')
        var receiptCloseBtn = document.getElementById('receptionPaymentReceiptCloseBtn')
        var receiptPrintBtn = document.getElementById('receptionPaymentReceiptPrintBtn')
        var receiptCloseX = document.getElementById('receptionPaymentReceiptClose')
        var paymentLockNotice = document.getElementById('receptionPaymentLockNotice')
        var receiptPaymentAllowed = false
        if (receiptFrame) {
            receiptFrame.addEventListener('load', function () {
                var loadedDocument = receiptFrame.contentDocument
                var receiptReady = !!(loadedDocument && loadedDocument.querySelector('.receipt-shell'))
                if (receiptPrintBtn) {
                    receiptPrintBtn.disabled = !receiptReady || !receiptPaymentAllowed
                    receiptPrintBtn.setAttribute('aria-disabled', receiptPrintBtn.disabled ? 'true' : 'false')
                }
            })
        }

        var apptModal = document.getElementById('receptionPaymentAppointmentModal')
        var apptModalClose = document.getElementById('receptionPaymentApptModalClose')
        var apptModalCancel = document.getElementById('receptionPaymentApptModalCancel')
        var apptModalSelect = document.getElementById('receptionPaymentApptModalSelect')
        var apptModalSearch = document.getElementById('receptionPaymentApptSearch')
        var apptModalRefreshBtn = document.getElementById('recPaymentApptRefreshBtn')
        var apptList = document.getElementById('receptionPaymentApptList')
        var apptDetail = document.getElementById('receptionPaymentApptDetail')
        var browseBtn = document.getElementById('receptionPaymentBrowseBtn')
        var todayAppointments = []
        var todayAppointmentsFiltered = []
        var apptModalSelectedAppt = null

        var txError = document.getElementById('receptionTransactionsError')
        var txSearch = document.getElementById('receptionTransactionsSearch')
        var txServiceSearch = document.getElementById('receptionTransactionsServiceSearch')
        var txServiceId = document.getElementById('receptionTransactionsServiceId')
        var txServiceResults = document.getElementById('receptionTransactionsServiceResults')
        var txSort = document.getElementById('receptionTransactionsSort')
        var txRefresh = document.getElementById('recTransRefreshBtn')
        var txTableBody = document.getElementById('receptionTransactionsTableBody')
        var txPagination = document.getElementById('receptionTransactionsPagination')

        var txAllRows = []
        var txCurrentPage = 1
        var txPerPage = 15
        var txVisibleCount = 5
        var txLastPage = 1
        var txTotal = 0
        var txSortOrder = 'latest'
        var txTodayBtn = document.getElementById('receptionTransactionsTodayOnlyBtn')
        var txType = document.getElementById('receptionTransactionsType')
        var txStatus = document.getElementById('receptionTransactionsStatus')
        var txDateFrom = document.getElementById('receptionTransactionsDateFrom')
        var txDateTo = document.getElementById('receptionTransactionsDateTo')

        var selectedAppointment = null
        var transactionsSearchTimer = null
        var verifiedDiscountPatientId = null
        var txTodayOnly = true
        var txServices = []
        var txServicesLoaded = false
        var txServicesLoading = false

        // ── PATCH A: setBillingTab ──
        function setBillingTab(tab) {
            var isRecord = tab === 'record'
            var on  = ['border-green-600', 'bg-green-600', 'text-white']
            var off = ['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50']
            if (recordPanel) recordPanel.classList.toggle('hidden', !isRecord)
            if (txPanel) txPanel.classList.toggle('hidden', isRecord)
            ;[[recordTab, isRecord], [txTab, !isRecord]].forEach(function (pair) {
                var btn = pair[0], active = pair[1]
                if (!btn) return
                on.forEach(function (c) { btn.classList.toggle(c, active) })
                off.forEach(function (c) { btn.classList.toggle(c, !active) })
            })
        }

        function normalizeText(v) {
            return String(v || '').toLowerCase().trim().replace(/\s+/g, ' ')
        }

        function escapeHtml(input) {
            return String(input == null ? '' : input)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function wordPrefixMatch(value, query) {
            var v = normalizeText(value)
            var q = normalizeText(query)
            if (!q) return true
            if (!v) return false
            if (v.indexOf(q) === 0) return true
            return v.split(/\s+/).some(function (part) { return part.indexOf(q) === 0 })
        }

        // ── PATCH D: showPaymentError ──
        function showPaymentError(message) {
            var isMoney = /amount paid|money received/i.test(String(message || ''))
            if (moneyPaidError) {
                moneyPaidError.textContent = isMoney ? message : ''
                moneyPaidError.classList.toggle('hidden', !(isMoney && message))
            }
            if (message && !isMoney && typeof showToast === 'function') showToast(message, 'error')
            if (paymentSuccess) { paymentSuccess.classList.add('hidden'); paymentSuccess.textContent = '' }
        }

        function showPaymentSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function showTransactionsError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function money(value) {
            var n = parseFloat(value || 0)
            if (isNaN(n)) n = 0
            return 'PHP ' + n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        }

        function currentSqlDatetime() {
            var now = new Date()
            var yyyy = now.getFullYear()
            var mm = String(now.getMonth() + 1).padStart(2, '0')
            var dd = String(now.getDate()).padStart(2, '0')
            var hh = String(now.getHours()).padStart(2, '0')
            var mi = String(now.getMinutes()).padStart(2, '0')
            var ss = String(now.getSeconds()).padStart(2, '0')
            return yyyy + '-' + mm + '-' + dd + ' ' + hh + ':' + mi + ':' + ss
        }

        function appointmentPatientName(appt) {
            var p = appt && appt.patient ? appt.patient : null
            if (!p) return 'Patient'
            var name = [p.firstname, p.middlename, p.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            if (!name) name = p.email || ''
            return name
        }

        function appointmentDoctorName(appt) {
            var d = appt && appt.doctor ? appt.doctor : null
            if (!d) return 'Doctor'
            var name = [d.firstname, d.middlename, d.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            if (!name) name = d.email || ''
            return name
        }

        function normalizeAppointmentType(value) {
            var raw = String(value || '').toLowerCase().trim()
            if (!raw) return ''
            raw = raw.replace(/[\s-]+/g, '_')
            if (raw === 'walk_in' || raw === 'walkin') return 'walk_in'
            if (raw === 'scheduled') return 'scheduled'
            return ''
        }

        function appointmentTypeLabel(appt) {
            var normalized = normalizeAppointmentType(appt && appt.appointment_type ? appt.appointment_type : '')
            if (normalized === 'walk_in') return 'walk-in'
            if (normalized === 'scheduled') return 'scheduled'
            return 'unknown'
        }

        function servicesFromAppointment(appt) {
            var list = appt && Array.isArray(appt.services) ? appt.services : []
            return list.map(function (s) {
                var name = s && s.service_name ? String(s.service_name).trim() : ''
                var description = s && s.description ? String(s.description).trim() : ''
                var price = s && s.price != null ? parseFloat(s.price) : 0
                if (isNaN(price)) price = 0
                return { name: name, description: description, price: price }
            }).filter(function (x) { return x.name !== '' })
        }

        function appointmentServicesHtml(appt) {
            var svcs = servicesFromAppointment(appt)
            if (!svcs.length) return ''
            return svcs.map(function (s) {
                var desc = s.description ? ' · ' + escapeHtml(s.description) : ''
                return '<div style="display:flex;justify-content:space-between;font-size:0.72rem;padding:1px 0;"><span>' + escapeHtml(s.name) + desc + '</span><span>' + escapeHtml(money(s.price)) + '</span></div>'
            }).join('')
        }

        function originalAmount(appt) {
            return servicesFromAppointment(appt).reduce(function (sum, s) { return sum + (parseFloat(s.price) || 0) }, 0)
        }

        function discountRate() {
            var type = discountTypeSelect && discountTypeSelect.value ? String(discountTypeSelect.value) : 'none'
            if (type === 'pwd' || type === 'senior') return 0.20
            if (type === 'local_resident') return 1
            return 0
        }

        function discountAmount(appt) {
            return originalAmount(appt) * discountRate()
        }

        function currentNetDue() {
            return Math.max(0, originalAmount(selectedAppointment) - discountAmount(selectedAppointment))
        }

        function refreshTotalsUI() {
            var gross = originalAmount(selectedAppointment)
            var discount = discountAmount(selectedAppointment)
            var net = currentNetDue()
            if (amountDisplay) amountDisplay.textContent = money(gross)
            if (discountDisplay) discountDisplay.textContent = money(discount)
            if (netDisplay) netDisplay.textContent = money(net)
            var paid = 0
            if (moneyPaidInput) {
                var raw = String(moneyPaidInput.value || '').replace(/[^0-9.]/g, '')
                paid = parseFloat(raw) || 0
            }
            if (changeDisplay) changeDisplay.textContent = money(Math.max(0, paid - net))
        }

        function resetAppointmentSelection() {
            selectedAppointment = null
            verifiedDiscountPatientId = null
            if (appointmentIdInput) appointmentIdInput.value = ''
            if (appointmentDisplay) appointmentDisplay.value = ''

            var patientEl = document.getElementById('receptionPaymentSummaryPatient')
            var doctorEl = document.getElementById('receptionPaymentSummaryDoctor')
            var typeBadge = document.getElementById('receptionPaymentApptTypeBadge')
            if (patientEl) patientEl.textContent = '-'
            if (doctorEl) doctorEl.textContent = '-'
            if (typeBadge) typeBadge.textContent = ''
            if (servicesDisplay) servicesDisplay.innerHTML = '<span class="text-sm text-slate-400">Select an appointment first</span>'
            if (amountDisplay) amountDisplay.textContent = money(0)
            if (discountDisplay) discountDisplay.textContent = money(0)
            if (netDisplay) netDisplay.textContent = money(0)
            if (changeDisplay) changeDisplay.textContent = money(0)
            if (moneyPaidInput) moneyPaidInput.value = ''
            if (discountTypeSelect) discountTypeSelect.value = 'none'
            renderDiscountOptions()
            syncCashInputState()
        }

        function applyResidencyDiscountDefault(appt) {
            var patient = appt && appt.patient ? appt.patient : null
            var fromOpol = !!(patient && (patient.from_opol === true || patient.from_opol === 1 || String(patient.from_opol) === '1'))
            setDiscountType(fromOpol ? 'local_resident' : 'none')
        }

        function applyVerifiedDiscount(appt) {
            var patientId = appt && appt.patient && appt.patient.user_id != null ? String(appt.patient.user_id) : ''
            verifiedDiscountPatientId = patientId

            if (!patientId || !discountTypeSelect || typeof apiFetch !== 'function') return

            apiFetch("{{ url('/api/patient-verifications') }}?patient_id=" + encodeURIComponent(patientId) + "&status=approved&per_page=15", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: response.ok, data: null } })
                })
                .then(function (result) {
                    if (verifiedDiscountPatientId !== patientId) return
                    if (!result.ok || !result.data) return

                    var list = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    var latest = list.length ? list[0] : null
                    var type = latest && latest.type ? String(latest.type).toLowerCase().trim() : ''
                    if (type !== 'senior' && type !== 'pwd') return

                    setDiscountType(type)
                })
                .catch(function () { /* silent: the discount simply stays manual */ })
        }

        function setAppointmentSelection(appt) {
            selectedAppointment = appt || null
            if (appointmentIdInput) {
                appointmentIdInput.value = appt && appt.appointment_id != null ? String(appt.appointment_id) : ''
            }
            if (!appt) {
                resetAppointmentSelection()
                return
            }

            if (appointmentDisplay) {
                var queueCode = appt && appt.queue && appt.queue.queue_code ? String(appt.queue.queue_code) : ('#' + String(appt.appointment_id))
                var patient = appointmentPatientName(appt)
                var fallback = ''
                if (!patient || patient === 'Patient' || patient.indexOf('User #') === 0) {
                    var p = appt && appt.patient ? appt.patient : null
                    fallback = p && p.email ? String(p.email) : ''
                    if (fallback.length > 18) fallback = fallback.slice(0, 15) + '...'
                }
                appointmentDisplay.value = queueCode + ' | ' + (fallback || patient)
            }

            var serviceRows = servicesFromAppointment(appt)
            if (servicesDisplay) {
                if (!serviceRows.length) {
                    servicesDisplay.textContent = 'No services linked to this appointment.'
                } else {
                    servicesDisplay.innerHTML = serviceRows.map(function (s) {
                        var desc = s.description ? '<span class="block text-[0.6rem] text-slate-400">' + escapeHtml(s.description) + '</span>' : ''
                        return '<div class="flex items-center justify-between gap-2 py-1 border-b border-slate-200/60 last:border-0"><span class="truncate">' + escapeHtml(s.name) + desc + '</span><span class="shrink-0 font-semibold">' + escapeHtml(money(s.price)) + '</span></div>'
                    }).join('')
                }
            }

            var gross = originalAmount(appt)
            if (appointmentPreview) {
                var patientEl = document.getElementById('receptionPaymentSummaryPatient')
                var doctorEl = document.getElementById('receptionPaymentSummaryDoctor')
                var typeBadge = document.getElementById('receptionPaymentApptTypeBadge')
                if (patientEl) patientEl.textContent = appointmentPatientName(appt)
                if (doctorEl) doctorEl.textContent = appointmentDoctorName(appt)
                if (typeBadge) typeBadge.textContent = appointmentTypeLabel(appt)
            }

            refreshTotalsUI()
            applyResidencyDiscountDefault(appt)
            applyVerifiedDiscount(appt)
        }

        function setPaymentSubmitting(isSubmitting) {
            if (paymentSubmit) paymentSubmit.disabled = !!isSubmitting
            if (paymentSubmitSpinner) paymentSubmitSpinner.classList.toggle('hidden', !isSubmitting)
            if (paymentSubmitLabel) paymentSubmitLabel.textContent = isSubmitting ? 'Saving...' : 'Record payment'
        }

        var SUBSIDY_DISCOUNT_TYPE = 'local_resident'
        var treasuryCashLocked = false

        function isSubsidyDiscount() {
            return !!discountTypeSelect && String(discountTypeSelect.value || '') === SUBSIDY_DISCOUNT_TYPE
        }

        function syncCashInputState() {
            var subsidy = isSubsidyDiscount()
            var locked = subsidy || treasuryCashLocked

            if (subsidy) setMoneyReceived(0)

            var controls = moneyPaidInput ? [moneyPaidInput] : []
            controls = controls.concat(quickAmountButtons())
            for (var i = 0; i < controls.length; i++) {
                if (!controls[i]) continue
                controls[i].disabled = locked
                controls[i].classList.toggle('opacity-50', locked)
            }
        }

        function setPaymentLocked(locked) {
            treasuryCashLocked = !!locked

            var inputs = []
            if (appointmentDisplay) inputs.push(appointmentDisplay)
            if (browseBtn) inputs.push(browseBtn)
            if (paymentSubmit) inputs.push(paymentSubmit)
            inputs = inputs.concat(discountOptionButtons())

            for (var i = 0; i < inputs.length; i++) {
                if (inputs[i]) {
                    inputs[i].disabled = !!locked
                    inputs[i].classList.toggle('opacity-50', !!locked)
                }
            }
            syncCashInputState()
            if (paymentLockNotice) paymentLockNotice.classList.toggle('hidden', !locked)
        }

        function fetchTreasuryLockState() {
            if (typeof apiFetch !== 'function') return
            if (String(window.__dashboardRole || '').toLowerCase() === 'admin') return
            apiFetch("{{ url('/api/treasury/summary') }}", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: response.ok, data: null } })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) return
                    var d = result.data
                    var rec = d.record || null
                    var isRecorded = !!(d.today_recorded && rec)
                    var isInvalidated = rec && String(rec.status || '').toLowerCase() === 'invalidated'
                    setPaymentLocked(isRecorded && !isInvalidated)
                })
                .catch(function () { /* silent: leave the form enabled if the summary is unavailable */ })
        }

        function cloneReceiptCard(reference) {
            var tpl = document.getElementById('receiptCardTemplate')
            if (!tpl) return null
            var inner = tpl.firstElementChild
            if (!inner) return null
            var clone = inner.cloneNode(true)
            var refEl = clone.querySelector('.receipt-txn-id')
            if (refEl && reference != null) refEl.textContent = reference
            return clone
        }

        function populateReceiptCard(root, details) {
            if (!root || !details) return
            var patient = details['Patient'] || '-'
            var doctor = details['Doctor'] || '-'
            var servicesHtml = details['Services'] || ''
            var gross = details['Gross Amount'] || 'PHP 0.00'
            var discType = details['Discount Type'] || 'none'
            var discAmt = details['Discount Amount'] || 'PHP 0.00'
            var net = details['Net Amount'] || 'PHP 0.00'
            var mode = details['Payment Mode'] || 'cash'
            var txnDate = details['Transaction Date'] || '-'
            var paid = details['Paid'] || 'PHP 0.00'
            var change = details['Change'] || 'PHP 0.00'

            var patientEl = root.querySelector('.receipt-patient')
            var doctorEl = root.querySelector('.receipt-doctor')
            var servicesContainer = root.querySelector('.receipt-services')
            var grossEl = root.querySelector('.receipt-gross')
            var discTypeEl = root.querySelector('.receipt-discount-type')
            var discAmtEl = root.querySelector('.receipt-discount-amount')
            var netEl = root.querySelector('.receipt-net')
            var modeEl = root.querySelector('.receipt-mode')
            var dateEl = root.querySelector('.receipt-date')
            var paidEl = root.querySelector('.receipt-paid')
            var changeEl = root.querySelector('.receipt-change')
            var metaEl = root.querySelector('#receiptMeta')

            if (patientEl) patientEl.textContent = patient
            if (doctorEl) doctorEl.textContent = doctor
            if (servicesContainer) servicesContainer.innerHTML = servicesHtml || '<div class="flex justify-between text-slate-400"><span>-</span><span>-</span></div>'
            if (grossEl) grossEl.textContent = gross
            if (discTypeEl) discTypeEl.textContent = discType
            if (discAmtEl) discAmtEl.textContent = discAmt
            if (netEl) netEl.textContent = net
            if (modeEl) modeEl.textContent = mode
            if (dateEl) dateEl.textContent = txnDate
            if (paidEl) paidEl.textContent = paid
            if (changeEl) changeEl.textContent = change
            if (metaEl && txnDate) metaEl.textContent = '\u00B7  ' + txnDate
        }

        var reviewConfirming = false

        function closeReview(result) {
            if (reviewOverlay) {
                reviewOverlay.classList.add('hidden')
                reviewOverlay.classList.remove('flex')
            }
            if (reviewDelayTimer) {
                clearTimeout(reviewDelayTimer)
                reviewDelayTimer = null
            }
            if (reviewConfirm) {
                reviewConfirm.disabled = false
                reviewConfirm.innerHTML = reviewConfirmDefaultHtml || 'Confirm Payment'
            }
            if (reviewCancel) reviewCancel.classList.remove('hidden')
            reviewConfirm.classList.remove('hidden')
            reviewConfirming = false
            if (reviewContent) reviewContent.innerHTML = '<div class="text-center text-slate-400 py-4"></div>'
            var resolver = reviewResolver
            reviewResolver = null
            if (typeof resolver === 'function') resolver(!!result)
        }

        function openReview(details) {
            return new Promise(function (resolve) {
                if (!reviewOverlay || !reviewContent || !reviewConfirm || !reviewCancel) {
                    resolve(window.confirm('Please review payment details before submitting.'))
                    return
                }

                if (reviewTitle) reviewTitle.textContent = 'Review Payment Details'
                if (reviewSubtitle) reviewSubtitle.textContent = 'Please verify all payment information before confirming'
                reviewCancel.textContent = 'Cancel'
                reviewCancel.classList.remove('hidden')
                reviewConfirm.classList.remove('hidden')
                reviewConfirm.disabled = true
                reviewConfirming = false
                reviewConfirm.innerHTML = reviewConfirmDefaultHtml || 'Confirm Payment'

                var rc = cloneReceiptCard(null)
                if (rc) {
                    rc.setAttribute('data-state', 'review')
                    populateReceiptCard(rc, details)
                    reviewContent.innerHTML = ''
                    reviewContent.appendChild(rc)
                } else {
                    reviewContent.innerHTML = '<div class="text-center text-slate-400 py-4">Receipt template not found.</div>'
                }
                reviewResolver = resolve
                reviewOverlay.classList.remove('hidden')
                reviewOverlay.classList.add('flex')

                var countdown = 3
                reviewConfirm.disabled = true
                reviewConfirm.innerHTML = '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span><span>' + String(countdown) + '</span></span>'
                reviewDelayTimer = setInterval(function () {
                    countdown--
                    if (countdown > 0) {
                        reviewConfirm.innerHTML = '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span><span>' + String(countdown) + '</span></span>'
                    } else {
                        clearInterval(reviewDelayTimer)
                        reviewDelayTimer = null
                        reviewConfirm.disabled = false
                        reviewConfirm.innerHTML = reviewConfirmDefaultHtml || 'Confirm Payment'
                    }
                }, 1000)
            })
        }

        function fetchReceiptHtml(url) {
            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
            var headers = { 'Accept': 'text/html' }
            if (token) headers['Authorization'] = 'Bearer ' + token
            return fetch(url, { method: 'GET', headers: headers, credentials: 'same-origin' })
        }

        function renderReceiptLoading() {
            if (!receiptFrame) return
            receiptFrame.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#64748b;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;}</style></head><body>Preparing payment receipt...</body></html>'
        }

        function showReceipt(details, transactionId, isPaid) {
            if (!receiptOverlay || !receiptFrame) return
            receiptPaymentAllowed = isPaid === true
            if (receiptPrintBtn) {
                receiptPrintBtn.disabled = true
                receiptPrintBtn.setAttribute('aria-disabled', 'true')
            }
            renderReceiptLoading()
            receiptOverlay.classList.remove('hidden')
            if (!transactionId) {
                renderReceiptUnavailable()
                return
            }
            var url = "{{ url('/api/transactions') }}/" + encodeURIComponent(transactionId) + '/print?embed=1'
            fetchReceiptHtml(url)
                .then(function (r) {
                    return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } })
                })
                .then(function (res) {
                    if (!res.ok || !res.html || res.html.indexOf('receipt-shell') === -1) { renderReceiptUnavailable(); return }
                    receiptFrame.srcdoc = res.html
                })
                .catch(function () { renderReceiptUnavailable() })
        }

        function renderReceiptUnavailable() {
            if (!receiptFrame) return
            receiptFrame.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;text-align:center;}</style></head><body><div>Receipt preview is unavailable.<br>Please close and try printing from the transaction history.</div></body></html>'
        }

        function closeReceipt() {
            receiptPaymentAllowed = false
            if (receiptPrintBtn) {
                receiptPrintBtn.disabled = true
                receiptPrintBtn.setAttribute('aria-disabled', 'true')
            }
            if (receiptFrame) receiptFrame.srcdoc = ''
            if (receiptOverlay) {
                receiptOverlay.classList.add('hidden')
            }
        }

        function loadTodayAppointments(query) {
            if (typeof apiFetch !== 'function') return
            if (apptList) apptList.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading appointments...</div>'
            var url = "{{ url('/api/appointments') }}" + '?per_page=100&order=latest&today_only=1&status=awaiting_payment,completed'
            var q = String(query || '').trim()
            if (q) url += '&search=' + encodeURIComponent(q)
            apiFetch(url, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: response.ok, data: null } })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        if (apptList) apptList.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Failed to load appointments.</div>'
                        return
                    }
                    var list = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    todayAppointments = list
                    renderApptList(list)
                })
                .catch(function () {
                    if (apptList) apptList.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Network error loading appointments.</div>'
                })
        }

        function renderApptList(list) {
            if (!apptList) return
            list = list.filter(function (appt) {
                var s = appt && appt.status ? String(appt.status).toLowerCase() : ''
                return s === 'awaiting_payment' || s === 'completed'
            })
            list = list.slice().sort(function (a, b) {
                var aPaid = a && a.transaction && String(a.transaction.payment_status || '').toLowerCase() === 'paid'
                var bPaid = b && b.transaction && String(b.transaction.payment_status || '').toLowerCase() === 'paid'
                if (aPaid && !bPaid) return 1
                if (!aPaid && bPaid) return -1
                return 0
            })
            if (!list.length) {
                apptList.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No appointments found for today.</div>'
                return
            }
            apptList.innerHTML = list.map(function (appt, idx) {
                var patient = appointmentPatientName(appt)
                var when = appt && appt.appointment_datetime ? mhoFormatDateTime(appt.appointment_datetime) : '-'
                var timeOnly = appt && appt.appointment_datetime ? mhoFormatTime(appt.appointment_datetime) : ''
                var type = normalizeAppointmentType(appt && appt.appointment_type ? appt.appointment_type : '')
                var typeLabel = type === 'walk_in' ? 'Walk-in' : 'Scheduled'
                var typeColors = type === 'walk_in' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-purple-50 text-purple-700 border-purple-200'
                var txn = appt && appt.transaction ? appt.transaction : null
                var payStatus = txn && txn.payment_status ? String(txn.payment_status).toLowerCase() : ''
                var statusColors = { pending: 'bg-amber-50 text-amber-700 border-amber-200', paid: 'bg-emerald-50 text-emerald-700 border-emerald-200', failed: 'bg-red-50 text-red-700 border-red-200' }
                var statusBadge = payStatus ? '<span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[0.6rem] font-medium border ' + (statusColors[payStatus] || 'bg-slate-50 text-slate-600 border-slate-200') + '">' + payStatus.charAt(0).toUpperCase() + payStatus.slice(1) + '</span>' : ''
                var greyedClass = payStatus === 'paid' ? 'opacity-50' : ''
                return '<button type="button" class="appt-list-item w-full text-left px-4 py-3.5 rounded-xl border border-slate-200 bg-white hover:border-green-300 hover:shadow-sm transition-all ' + greyedClass + '" data-index="' + idx + '">' +
                    '<div class="flex items-center justify-between gap-2 mb-1.5">' +
                        '<div class="text-sm text-slate-800 font-semibold truncate">' + escapeHtml(patient) + '</div>' +
                        '<div class="flex items-center gap-1.5 shrink-0">' +
                            '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.62rem] font-medium border ' + typeColors + '">' + escapeHtml(typeLabel) + '</span>' +
                            statusBadge +
                        '</div>' +
                    '</div>' +
                    '<div class="text-[0.75rem] text-slate-500">' + escapeHtml(timeOnly) + '</div>' +
                '</button>'
            }).join('')

            todayAppointmentsFiltered = list

            apptList.querySelectorAll('.appt-list-item').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-index'), 10)
                    var appt = list[idx]
                    if (appt) {
                        selectApptModalItem(idx)
                    }
                })
            })
        }

        function selectApptModalItem(index) {
            var appt = todayAppointmentsFiltered[index]
            if (!appt) return
            apptModalSelectedAppt = appt
            apptList.querySelectorAll('.appt-list-item').forEach(function (el, i) {
                if (i === index) {
                    el.classList.add('bg-green-100', '!border-green-400', '!border-2')
                    el.classList.remove('hover:border-green-300')
                } else {
                    el.classList.remove('bg-green-100', '!border-green-400', '!border-2')
                    el.classList.add('hover:border-green-300')
                }
            })
            var txn = appt && appt.transaction ? appt.transaction : null
            var isPaid = txn && String(txn.payment_status || '').toLowerCase() === 'paid'
            if (apptModalSelect) apptModalSelect.disabled = isPaid
            renderApptDetail(appt)
        }

        function renderApptDetail(appt) {
            if (!apptDetail) return
            var patient = appointmentPatientName(appt)
            var doctor = appointmentDoctorName(appt)
            var services = servicesFromAppointment(appt)
            var gross = originalAmount(appt)
            var when = appt && appt.appointment_datetime ? mhoFormatDateTime(appt.appointment_datetime) : '-'

            var txn = appt && appt.transaction ? appt.transaction : null
            var payStatus = txn && txn.payment_status ? String(txn.payment_status).toLowerCase() : ''
            var statusBadge = ''
            if (payStatus === 'pending') {
                statusBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.65rem] font-medium border bg-blue-50 text-blue-700 border-blue-200 ml-2">Pending Payment</span>'
            } else if (payStatus === 'paid') {
                statusBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.65rem] font-medium border bg-green-50 text-green-700 border-green-200 ml-2">Paid</span>'
            } else if (payStatus === 'failed') {
                statusBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.65rem] font-medium border bg-red-50 text-red-700 border-red-200 ml-2">Failed</span>'
            }

            var servicesHtml = services.length
                ? services.map(function (s) {
                    var desc = s.description ? '<span class="block text-[0.65rem] font-normal text-slate-400">' + escapeHtml(s.description) + '</span>' : ''
                    return '<div class="flex items-start justify-between py-1.5 border-b border-line last:border-0 text-[0.78rem]"><div>' + escapeHtml(s.name) + desc + '</div><span class="font-semibold shrink-0 ml-2">' + escapeHtml(money(s.price)) + '</span></div>'
                }).join('')
                : '<div class="text-[0.75rem] text-slate-400">No services</div>'

            apptDetail.innerHTML =
                '<div class="space-y-2 text-[0.78rem]">' +
                    '<div class="flex items-center"><span class="font-semibold text-slate-800">Patient:</span> <span class="text-slate-700 ml-1">' + escapeHtml(patient) + '</span></div>' +
                    '<div><span class="font-semibold text-slate-800">Doctor:</span> <span class="text-slate-700 ml-1">' + escapeHtml(doctor) + '</span></div>' +
                    '<div><span class="font-semibold text-slate-800">Date/Time:</span> <span class="text-slate-700 ml-1">' + escapeHtml(when) + '</span></div>' +
                    '<div><span class="font-semibold text-slate-800">Type:</span> <span class="text-slate-700 ml-1">' + escapeHtml(appointmentTypeLabel(appt)) + statusBadge + '</span></div>' +
                    '<div class="border-t border-slate-200 pt-2 mt-2">' +
                        '<div class="text-[0.72rem] font-semibold text-slate-600 mb-1">Services</div>' +
                        servicesHtml +
                        '<div class="border-t border-slate-200 mt-2 pt-2 flex items-center justify-between text-[0.82rem] font-bold">' +
                            '<span>Subtotal Fees:</span><span class="text-green-700">' + escapeHtml(money(gross)) + '</span>' +
                        '</div>' +
                    '</div>' +
                '</div>'
        }

        function openAppointmentModal() {
            if (apptModal) {
                apptModal.classList.remove('hidden')
                apptModal.classList.add('flex')
            }
            apptModalSelectedAppt = null
            if (apptModalSelect) apptModalSelect.disabled = true
            if (apptDetail) apptDetail.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment from the list.</div>'
            if (apptModalSearch) apptModalSearch.value = ''
            loadTodayAppointments('')
        }

        function closeAppointmentModal() {
            if (apptModal) {
                apptModal.classList.add('hidden')
                apptModal.classList.remove('flex')
            }
        }

        function confirmApptModalSelection() {
            if (!apptModalSelectedAppt) return
            setAppointmentSelection(apptModalSelectedAppt)
            closeAppointmentModal()
        }

        function renderDiscountOptions() {
            var current = discountTypeSelect ? String(discountTypeSelect.value || 'none') : 'none'
            discountOptionButtons().forEach(function (btn) {
                var isActive = btn.getAttribute('data-discount-type') === current
                btn.classList.toggle('border-green-400', isActive)
                btn.classList.toggle('bg-green-50', isActive)
                btn.classList.toggle('border-slate-200', !isActive)
                btn.classList.toggle('bg-white', !isActive)
                btn.classList.toggle('hover:bg-slate-50', !isActive)
            })
        }

        function updateDiscountUI() {
            renderDiscountOptions()
            refreshTotalsUI()
            syncCashInputState()
        }

        function setDiscountType(type) {
            var allowed = ['none', 'senior', 'pwd', 'local_resident']
            var next = String(type == null ? '' : type)
            if (allowed.indexOf(next) === -1) next = 'none'
            if (discountTypeSelect) discountTypeSelect.value = next
            updateDiscountUI()
        }

        function setMoneyReceived(amount) {
            if (!moneyPaidInput) return
            moneyPaidInput.value = String(amount)
            moneyPaidInput.dispatchEvent(new Event('input', { bubbles: true }))
        }

        // ── PATCH B: txSetTodayButton ──
        function txSetTodayButton() {
            if (!txTodayBtn) return
            txTodayBtn.textContent = txTodayOnly ? 'Today only' : 'All dates'
            ;['bg-green-600', 'text-white', 'border-green-600'].forEach(function (c) { txTodayBtn.classList.toggle(c, txTodayOnly) })
            ;['bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50'].forEach(function (c) { txTodayBtn.classList.toggle(c, !txTodayOnly) })
        }

        function txServiceSummary(tx) {
            var appt = tx && tx.appointment ? tx.appointment : null
            var services = appt && Array.isArray(appt.services) ? appt.services : []
            var names = services.map(function (s) { return String((s && s.service_name) ? s.service_name : '').trim() }).filter(function (v) { return v !== '' })
            if (!names.length) return '-'
            return names.join(', ')
        }

        function txServicesHtml(tx) {
            var appt = tx && tx.appointment ? tx.appointment : null
            var services = appt && Array.isArray(appt.services) ? appt.services : []
            var items = services.map(function (s) {
                var name = String((s && s.service_name) ? s.service_name : '').trim()
                var description = s && s.description ? String(s.description).trim() : ''
                var price = s && s.price != null ? parseFloat(s.price) : 0
                if (isNaN(price)) price = 0
                if (!name) return ''
                var desc = description ? ' · ' + escapeHtml(description) : ''
                return '<div class="flex justify-between text-[0.85rem] receipt-figures"><span class="text-slate-700">' + escapeHtml(name) + desc + '</span><span class="text-slate-800 font-medium">PHP ' + price.toLocaleString('en-US', {minimumFractionDigits:2}) + '</span></div>'
            }).filter(function (v) { return v !== '' }).join('')
            if (!items) return ''
            return items
        }

        function txPatientName(tx) {
            var appt = tx && tx.appointment ? tx.appointment : null
            return appointmentPatientName(appt)
        }

        var txRoleLabels = { receptionist: 'Receptionist', doctor: 'Doctor', triage_staff: 'Triage Staff', laboratory_personnel: 'Lab Personnel', admin: 'Admin' }

        function processedByLabel(tx) {
            var staff = tx && tx.processed_by_user ? tx.processed_by_user : null
            if (!staff || staff.user_id == null) return '-'
            var name = [staff.firstname, staff.middlename, staff.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            var role = txRoleLabels[String(staff.role || '').toLowerCase()] || String(staff.role || '')
            if (!name) return role || '-'
            return role ? name + ' (' + role + ')' : name
        }

        function txDatePart(tx) {
            var raw = tx && tx.transaction_datetime ? String(tx.transaction_datetime) : ''
            if (!raw) raw = tx && tx.created_at ? String(tx.created_at) : ''
            return raw ? mhoFormatDateTime(raw) : '-'
        }

        // ── PATCH C step 1: transaction rows ──
        function renderTransactions(rows) {
            if (!txTableBody) return
            var list = Array.isArray(rows) ? rows : []
            if (!list.length) {
                txTableBody.innerHTML = '<tr><td colspan="8" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No transactions found.</span></div></td></tr>'
                if (txPagination) txPagination.innerHTML = ''
                var c = document.getElementById('receptionTransactionsResultCount'); if (c) c.textContent = 'No entries'
                return
            }

            txTableBody.innerHTML = list.map(function (tx) {
                var appt = tx && tx.appointment ? tx.appointment : null
                var patient = appt && appt.patient ? appt.patient : null
                var patientId = patient && patient.user_id != null ? patient.user_id : ''
                var patientName = txPatientName(tx)
                var date = txDatePart(tx)
                var type = appointmentTypeLabel(appt)
                var gross = parseFloat(tx && tx.amount != null ? tx.amount : 0)
                var disc = parseFloat(tx && tx.discount_amount != null ? tx.discount_amount : 0)
                if (isNaN(gross)) gross = 0
                if (isNaN(disc)) disc = 0
                var dayNet = tx && tx.day_net != null ? parseFloat(tx.day_net) : NaN
                if (isNaN(dayNet)) dayNet = Math.max(0, gross - disc)
                var dayGross = tx && tx.day_gross != null ? parseFloat(tx.day_gross) : gross
                var dayDiscount = tx && tx.day_discount != null ? parseFloat(tx.day_discount) : disc
                if (isNaN(dayGross)) dayGross = gross
                if (isNaN(dayDiscount)) dayDiscount = disc
                var discountText = typeof window.mhoDiscountText === 'function'
                    ? window.mhoDiscountText(dayGross, dayDiscount, tx && tx.discount_type)
                    : 'None'
                var payStatus = tx && tx.payment_status ? String(tx.payment_status).toLowerCase() : ''
                var statusColors = { pending: 'border-amber-200 bg-amber-50 text-amber-700', paid: 'border-green-200 bg-green-50 text-green-700', failed: 'border-red-200 bg-red-50 text-red-700' }
                var statusClass = statusColors[payStatus] || 'border-slate-200 bg-slate-50 text-slate-600'
                var statusLabel = payStatus.charAt(0).toUpperCase() + payStatus.slice(1)
                var processedBy = tx && tx.processed_by_user ? tx.processed_by_user : null
                var processedByName = processedBy ? [processedBy.firstname, processedBy.middlename, processedBy.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim() : ''
                var processedByIsSelf = typeof window.mhoIsSignedInUser === 'function' && window.mhoIsSignedInUser(processedBy)
                var processedByCell = (processedBy && processedBy.user_id != null && !processedByIsSelf)
                    ? '<button type="button" class="tx-processed-by text-left font-semibold text-green-700 hover:text-green-800 hover:underline" data-processed-by="' + escapeHtml(JSON.stringify(processedBy)) + '">' + escapeHtml(processedByName) + '</button>'
                    : (processedByName ? escapeHtml(processedByName) : '-')
                var patientCell = (typeof window.userProfileLink === 'function' ? window.userProfileLink(patient, 'patient', patientName) : '') || escapeHtml(patientName)

                // ── PATCH C: new row template ──
                return '<tr class="border-b border-slate-300 last:border-0">' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-700 whitespace-nowrap">' + escapeHtml(date) + '</td>' +
                    '<td class="py-3 px-3 text-[0.8rem] font-semibold text-slate-800 min-w-[12rem]">' + patientCell + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap">' + escapeHtml(type) + '</td>' +
                    '<td class="py-3 px-3 max-w-[10rem] text-[0.78rem] whitespace-normal break-words ' + (dayDiscount > 0 ? 'text-amber-700 font-semibold' : 'text-slate-400') + '">' + escapeHtml(discountText) + '</td>' +
                    '<td class="py-3 px-3 text-right text-[0.8rem] font-semibold text-slate-800 whitespace-nowrap tabular-nums">' + escapeHtml(money(dayNet)) + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-semibold border ' + statusClass + '">' + escapeHtml(statusLabel) + '</span></td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap">' + processedByCell + '</td>' +
                    '<td class="py-3 px-3 text-right whitespace-nowrap">' +
                        '<button type="button" class="tx-see-history-btn inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap" data-patient-id="' + escapeHtml(String(patientId)) + '" data-patient-name="' + escapeHtml(patientName) + '">Details &amp; history</button>' +
                    '</td>' +
                '</tr>'
            }).join('')
            renderTxPagination()
        }

        // ── PATCH C step 2: renderTxPagination ──
        function renderTxPagination() {
            if (!txPagination) return
            var countEl = document.getElementById('receptionTransactionsResultCount')
            var cur = txCurrentPage, totalPages = txLastPage, per = 10
            if (countEl) countEl.textContent = txTotal > 0
                ? 'Showing ' + (((cur - 1) * per) + 1) + '–' + Math.min(cur * per, txTotal) + ' of ' + txTotal
                : 'No entries'
            if (txTotal === 0 || totalPages <= 1) { txPagination.innerHTML = ''; return }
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
            txPagination.innerHTML = h
            txPagination.querySelectorAll('button[data-page]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var p = b.getAttribute('data-page'), next = cur
                    if (p === 'prev' && cur > 1) next = cur - 1
                    else if (p === 'next' && cur < totalPages) next = cur + 1
                    else if (p !== 'prev' && p !== 'next') next = parseInt(p, 10) || cur
                    if (next === cur) return
                    txCurrentPage = next
                    loadTransactions(txCurrentPage)
                })
            })
        }

        function loadTransactions(page) {
            if (typeof apiFetch !== 'function') return
            page = page || txCurrentPage
            showTransactionsError('')
            txTableBody.innerHTML = '<tr><td colspan="8" class="py-4 text-center text-[0.78rem] text-slate-400">Loading transactions…</td></tr>'

            var url = "{{ url('/api/transactions') }}" + '?per_page=10&page=' + page + '&group_by_patient=1'
            var order = txSort && txSort.value ? String(txSort.value) : 'latest'
            txSortOrder = order
            url += '&order=' + encodeURIComponent(order === 'oldest' ? 'oldest' : 'latest')

            var now = new Date()
            var yyyy = now.getFullYear()
            var mm = String(now.getMonth() + 1).padStart(2, '0')
            var dd = String(now.getDate()).padStart(2, '0')
            var today = yyyy + '-' + mm + '-' + dd
            var dateFrom = txDateFrom && txDateFrom.value ? txDateFrom.value : ''
            var dateTo = txDateTo && txDateTo.value ? txDateTo.value : ''
            if (dateFrom || dateTo) {
                if (dateFrom) url += '&start_date=' + encodeURIComponent(dateFrom)
                if (dateTo) url += '&end_date=' + encodeURIComponent(dateTo)
            } else if (txTodayOnly) {
                url += '&start_date=' + encodeURIComponent(today) + '&end_date=' + encodeURIComponent(today)
            }

            var search = txSearch ? normalizeText(txSearch.value) : ''
            if (search) url += '&search=' + encodeURIComponent(search)
            var serviceId = txServiceId && txServiceId.value ? parseInt(txServiceId.value, 10) : 0
            if (serviceId) url += '&service_id=' + encodeURIComponent(serviceId)

            var type = txType ? txType.value : ''
            if (type) url += '&appointment_type=' + encodeURIComponent(type)

            var status = txStatus ? txStatus.value : ''
            if (status) url += '&payment_status=' + encodeURIComponent(status)

            apiFetch(url, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: response.ok, data: null } })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        showTransactionsError((result.data && result.data.message) ? String(result.data.message) : 'Failed to load transactions.')
                        renderTransactions([])
                        return
                    }
                    var rows = Array.isArray(result.data.data) ? result.data.data.slice() : (Array.isArray(result.data) ? result.data.slice() : [])

                    txCurrentPage = result.data.current_page || page
                    txLastPage = result.data.last_page || 1
                    txTotal = typeof result.data.total === 'number' ? result.data.total : rows.length
                    txAllRows = rows

                    renderTransactions(rows)
                })
                .catch(function () {
                    showTransactionsError('Network error while loading transactions.')
                    renderTransactions([])
                })
        }

        // ── Transaction History Modal ──
        var txHistoryPatientId = null
        var txHistoryTransactions = []

        function openTxHistoryModal(patientId, patientName) {
            txHistoryPatientId = patientId
            var subtitle = document.getElementById('receptionTxHistorySubtitle')
            if (subtitle) subtitle.textContent = patientName || 'Patient #' + patientId
            var body = document.getElementById('receptionTxHistoryBody')
            if (body) body.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>'
            var detailBody = document.getElementById('receptionTxHistoryDetailBody')
            if (detailBody) detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a transaction to view details.</div>'
            var overlay = document.getElementById('receptionTxHistoryOverlay')
            if (overlay) {
                overlay.classList.remove('hidden')
                overlay.classList.add('flex')
            }
            loadTxPatientHistory(patientId)
        }

        function closeTxHistoryModal() {
            var overlay = document.getElementById('receptionTxHistoryOverlay')
            if (overlay) {
                overlay.classList.add('hidden')
                overlay.classList.remove('flex')
            }
            txHistoryPatientId = null
            txHistoryTransactions = []
        }

        function loadTxPatientHistory(patientId) {
            if (!patientId) return
            apiFetch("{{ url('/api/transactions') }}?per_page=15&patient_id=" + patientId, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: false, data: null } })
                })
                .then(function (result) {
                    if (!result.ok) {
                        var body = document.getElementById('receptionTxHistoryBody')
                        if (body) body.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Failed to load history.</div>'
                        return
                    }
                    txHistoryTransactions = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    var subtitle = document.getElementById('receptionTxHistorySubtitle')
                    if (subtitle) {
                        var first = txHistoryTransactions[0]
                        var label = first && first.appointment && first.appointment.patient ? txPatientName(first) : ('Patient #' + patientId)
                        subtitle.textContent = label + ' - ' + txHistoryTransactions.length + ' transaction(s)'
                    }
                    renderTxHistory()
                })
                .catch(function () {
                    var body = document.getElementById('receptionTxHistoryBody')
                    if (body) body.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Network error loading history.</div>'
                })
        }

        function renderTxHistory() {
            var body = document.getElementById('receptionTxHistoryBody')
            if (!body) return
            var list = txHistoryTransactions.slice()
            list.sort(function (a, b) {
                var da = (a.transaction_datetime || a.created_at || '')
                var db = (b.transaction_datetime || b.created_at || '')
                return da < db ? 1 : (da > db ? -1 : 0)
            })
            if (!list.length) {
                body.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No transactions found.</div>'
                return
            }
            var html = ''
            list.forEach(function (tx) {
                var appt = tx && tx.appointment ? tx.appointment : null
                var dt = tx.transaction_datetime ? mhoFormatDateTime(tx.transaction_datetime) : '-'
                var ref = tx && tx.reference_number ? String(tx.reference_number) : '-'
                var gross = parseFloat(tx && tx.amount != null ? tx.amount : 0)
                var disc = parseFloat(tx && tx.discount_amount != null ? tx.discount_amount : 0)
                if (isNaN(gross)) gross = 0
                if (isNaN(disc)) disc = 0
                var net = Math.max(0, gross - disc)
                var payStatus = tx && tx.payment_status ? String(tx.payment_status).toLowerCase() : ''
                var statusColors = { pending: 'border-amber-200 bg-amber-50 text-amber-700', paid: 'border-green-200 bg-green-50 text-green-700', failed: 'border-red-200 bg-red-50 text-red-700' }
                var statusClass = statusColors[payStatus] || 'border-slate-200 bg-slate-50 text-slate-600'
                var statusLabel = payStatus.charAt(0).toUpperCase() + payStatus.slice(1)
                html += '<div class="rounded-xl border border-slate-200 bg-white p-3 hover:border-green-200 transition-colors cursor-pointer tx-history-row" data-tx-id="' + (tx.transaction_id || '') + '">' +
                    '<div class="flex items-center justify-between mb-1">' +
                        '<span class="text-[0.78rem] font-semibold text-slate-800">' + escapeHtml(dt) + '</span>' +
                        '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] border ' + statusClass + '">' + escapeHtml(statusLabel) + '</span>' +
                    '</div>' +
                    '<div class="text-[0.72rem] text-slate-500">Ref: ' + escapeHtml(ref) + ' · Net: ' + escapeHtml(money(net)) + '</div>' +
                '</div>'
            })
            body.innerHTML = html
            if (list.length) {
                var firstId = list[0].transaction_id
                selectTxHistoryItem(firstId)
            }
            body.querySelectorAll('.tx-history-row').forEach(function (row) {
                row.addEventListener('click', function () {
                    var txId = this.getAttribute('data-tx-id')
                    selectTxHistoryItem(txId)
                })
            })
        }

        function selectTxHistoryItem(txId) {
            if (!txId) return
            var rows = document.querySelectorAll('#receptionTxHistoryBody .tx-history-row')
            rows.forEach(function (r) { r.classList.remove('border-green-500', 'ring-1', 'ring-green-200'); r.classList.add('border-slate-200') })
            var selected = document.querySelector('#receptionTxHistoryBody .tx-history-row[data-tx-id="' + txId + '"]')
            if (selected) { selected.classList.remove('border-slate-200'); selected.classList.add('border-green-500', 'ring-1', 'ring-green-200') }
            var tx = txHistoryTransactions.find(function (t) { return String(t.transaction_id) === String(txId) })
            if (tx) renderTxHistoryDetail(tx)
        }

        function renderTxHistoryDetail(tx) {
            var detailBody = document.getElementById('receptionTxHistoryDetailBody')
            if (!detailBody) return
            if (!tx) {
                detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a transaction to view details.</div>'
                return
            }
            var appt = tx && tx.appointment ? tx.appointment : null
            var patient = appt && appt.patient ? appt.patient : null
            var doctor = appt && appt.doctor ? appt.doctor : null
            var patientName = txPatientName(tx)
            var doctorName = doctor ? (doctor.firstname || '') + ' ' + (doctor.lastname || '') : '-'
            var gross = parseFloat(tx && tx.amount != null ? tx.amount : 0)
            var disc = parseFloat(tx && tx.discount_amount != null ? tx.discount_amount : 0)
            if (isNaN(gross)) gross = 0
            if (isNaN(disc)) disc = 0
            var net = Math.max(0, gross - disc)
            var discType = tx && tx.discount_type ? String(tx.discount_type) : 'none'
            var mode = tx && tx.payment_mode ? String(tx.payment_mode).toUpperCase() : 'CASH'
            var txnDate = tx.transaction_datetime ? mhoFormatDateTime(tx.transaction_datetime) : '-'
            var payStatus = tx && tx.payment_status ? String(tx.payment_status).toLowerCase() : ''
            var paid = parseFloat(tx && tx.money_paid != null ? tx.money_paid : (tx.amount || 0))
            if (isNaN(paid)) paid = gross
            var change = parseFloat(tx && tx.money_change != null ? tx.money_change : Math.max(0, paid - net))
            if (isNaN(change)) change = Math.max(0, paid - net)

            var details = {
                'Patient': patientName,
                'Doctor': doctorName,
                'Services': txServicesHtml(tx),
                'Gross Amount': money(gross),
                'Discount Type': discType,
                'Discount Amount': money(disc),
                'Net Amount': money(net),
                'Payment Mode': mode,
                'Transaction Date': txnDate,
                'Paid': money(paid),
                'Change': money(change),
            }
            if (payStatus === 'pending') {
                details['Gross Amount'] = '\u2014'
                details['Discount Type'] = '\u2014'
                details['Discount Amount'] = '\u2014'
                details['Net Amount'] = '\u2014'
                details['Payment Mode'] = '\u2014'
                details['Paid'] = '\u2014'
                details['Change'] = '\u2014'
            }
            var rc = cloneReceiptCard(tx.reference_number)
            if (rc) {
                rc.setAttribute('data-state', tx.payment_status === 'paid' ? 'finalized' : 'review')
                populateReceiptCard(rc, details)
                detailBody.innerHTML = '<div class="max-w-sm mx-auto"></div>'
                var wrapper = detailBody.querySelector('.max-w-sm')
                if (wrapper) {
                    wrapper.appendChild(rc)
                    var processedRow = document.createElement('div')
                    processedRow.className = 'mt-3 pt-3 border-t border-dashed border-slate-300 text-[0.85rem]'
                    processedRow.innerHTML = '<div class="flex justify-between gap-3"><span class="text-slate-500">Processed by</span><span class="font-semibold text-slate-900 text-right">' + escapeHtml(processedByLabel(tx)) + '</span></div>'
                    wrapper.appendChild(processedRow)
                    var printBtn = document.createElement('div')
                    printBtn.className = 'text-center mt-3'
                    printBtn.innerHTML = '<button type="button" class="receipt-print-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 disabled:cursor-not-allowed disabled:opacity-50"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg> Print / PDF</button>'
                    var receiptPrintControl = printBtn.querySelector('button')
                    if (receiptPrintControl && payStatus !== 'paid') {
                        receiptPrintControl.disabled = true
                        receiptPrintControl.setAttribute('aria-disabled', 'true')
                        receiptPrintControl.setAttribute('title', 'Available after payment is completed.')
                    } else if (receiptPrintControl) {
                        receiptPrintControl.addEventListener('click', function () {
                            showReceipt(null, tx.transaction_id, true)
                        })
                    }
                    wrapper.appendChild(printBtn)
                }
            } else {
                detailBody.innerHTML = '<div class="text-center text-slate-400 py-8">Receipt template not found.</div>'
            }
        }

        // Event delegation for See Details & History button
        var txTableBodyRef = document.getElementById('receptionTransactionsTableBody')
        if (txTableBodyRef) {
            txTableBodyRef.addEventListener('click', function (e) {
                var processedByBtn = e.target.closest('.tx-processed-by')
                if (processedByBtn) {
                    var staff = null
                    try { staff = JSON.parse(processedByBtn.getAttribute('data-processed-by') || 'null') } catch (err) { staff = null }
                    if (staff && typeof window.openUserProfilePage === 'function') {
                        window.openUserProfilePage(staff.role || 'receptionist', staff)
                    }
                    return
                }
                var btn = e.target.closest('.tx-see-history-btn')
                if (btn) {
                    var pid = btn.getAttribute('data-patient-id')
                    var pname = btn.getAttribute('data-patient-name')
                    if (pid) openTxHistoryModal(pid, pname)
                }
            })
        }

        // Modal close
        var txHistOverlay = document.getElementById('receptionTxHistoryOverlay')
        var txHistClose = document.getElementById('receptionTxHistoryClose')
        if (txHistOverlay) {
            txHistOverlay.addEventListener('click', function (e) {
                if (e.target === txHistOverlay) closeTxHistoryModal()
            })
        }
        if (txHistClose) {
            txHistClose.addEventListener('click', closeTxHistoryModal)
        }

        function renderTxServiceResults() {
            if (!txServiceResults || !txServiceSearch) return
            var q = String(txServiceSearch.value || '').trim()
            var filtered = (Array.isArray(txServices) ? txServices : []).filter(function (s) {
                return wordPrefixMatch(s && s.service_name ? s.service_name : '', q)
            }).slice(0, 25)

            if (!filtered.length) {
                txServiceResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No services found.</div>'
            } else {
                txServiceResults.innerHTML = filtered.map(function (s) {
                    var id = s && s.service_id != null ? s.service_id : ''
                    var name = s && s.service_name ? s.service_name : ('Service #' + id)
                    return '<button type="button" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-[0.78rem] text-slate-700" data-service-id="' + escapeHtml(id) + '">' + escapeHtml(name) + '</button>'
                }).join('')
            }
            txServiceResults.classList.remove('hidden')
        }

        function loadTxServices() {
            if (txServicesLoaded || txServicesLoading || typeof apiFetch !== 'function') return
            txServicesLoading = true
            apiFetch("{{ url('/api/services') }}?per_page=15", { method: 'GET' })
                .then(function (response) { return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: response.ok, data: null } }) })
                .then(function (result) {
                    if (!result.ok) return
                    txServices = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    txServicesLoaded = true
                })
                .catch(function () {})
                .finally(function () {
                    txServicesLoading = false
                })
        }

        function setTxServiceSelection(service) {
            if (txServiceId) txServiceId.value = service && service.service_id != null ? String(service.service_id) : ''
            if (txServiceSearch) {
                txServiceSearch.value = service && service.service_name ? String(service.service_name) : ''
                if (!service) txServiceSearch.placeholder = 'All services'
            }
            if (txServiceResults) txServiceResults.classList.add('hidden')
        }

        if (recordTab) recordTab.addEventListener('click', function () { setBillingTab('record') })
        if (txTab) txTab.addEventListener('click', function () { setBillingTab('transactions') })
        setBillingTab('record')

        ;(function () {
            var tabParam = null
            try {
                tabParam = new URL(window.location.href).searchParams.get('tab')
            } catch (_) {}
            if (tabParam === 'transactions') {
                setBillingTab('transactions')
            }
        })()

        ;(function () {
            var apptId = null
            try {
                apptId = new URL(window.location.href).searchParams.get('select_appt')
            } catch (_) {}
            if (apptId && typeof apiFetch === 'function') {
                apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(apptId), { method: 'GET' })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }) })
                    .then(function (result) {
                        if (result.ok) {
                            var appt = result.data && result.data.data ? result.data.data : result.data
                            if (appt && appt.appointment_id) {
                                setAppointmentSelection(appt)
                            }
                        }
                    })
                    .catch(function () {})
            }
        })()

        Array.prototype.forEach.call(discountOptionButtons(), function (btn) {
            btn.addEventListener('click', function () {
                setDiscountType(btn.getAttribute('data-discount-type'))
            })
        })

        Array.prototype.forEach.call(quickAmountButtons(), function (btn) {
            btn.addEventListener('click', function () {
                var quick = String(btn.getAttribute('data-quick-amount') || '')
                if (quick === 'exact') {
                    if (!selectedAppointment) return
                    setMoneyReceived(currentNetDue().toFixed(2))
                    return
                }
                var amount = parseFloat(quick)
                if (isNaN(amount) || amount <= 0) return
                setMoneyReceived(amount.toFixed(2))
            })
        })

        updateDiscountUI()
        resetAppointmentSelection()

        if (browseBtn) {
            browseBtn.addEventListener('click', function () {
                showPaymentError('')
                showPaymentSuccess('')
                openAppointmentModal()
            })
        }
        if (appointmentDisplay) {
            appointmentDisplay.addEventListener('click', function () {
                showPaymentError('')
                showPaymentSuccess('')
                openAppointmentModal()
            })
        }

        if (apptModalClose) apptModalClose.addEventListener('click', closeAppointmentModal)
        if (apptModalCancel) apptModalCancel.addEventListener('click', closeAppointmentModal)
        if (apptModalSelect) apptModalSelect.addEventListener('click', confirmApptModalSelection)
        if (apptModal) {
            apptModal.addEventListener('click', function (e) {
                if (e.target === apptModal) closeAppointmentModal()
            })
        }
        if (apptModalSearch) {
            var apptModalSearchTimer = null
            apptModalSearch.addEventListener('input', function () {
                if (apptModalSearchTimer) clearTimeout(apptModalSearchTimer)
                apptModalSearchTimer = setTimeout(function () {
                    loadTodayAppointments(String(apptModalSearch.value || '').trim())
                }, 250)
            })
        }
        if (apptModalRefreshBtn) {
            apptModalRefreshBtn.addEventListener('click', function (e) {
                e.preventDefault()
                if (apptModalSearch) apptModalSearch.value = ''
                todayAppointments = []
                todayAppointmentsFiltered = []
                apptModalSelectedAppt = null
                if (apptDetail) apptDetail.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment from the list.</div>'
                if (apptModalSelect) apptModalSelect.disabled = true
                loadTodayAppointments('')
            })
        }

        if (reviewCancel) reviewCancel.addEventListener('click', function () { closeReview(false) })
        if (reviewConfirm) {
            reviewConfirm.addEventListener('click', function () {
                if (reviewConfirming) return
                reviewConfirming = true
                reviewConfirm.disabled = true
                reviewConfirm.innerHTML = '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span><span>Processing...</span></span>'
                closeReview(true)
            })
        }
        if (reviewCloseBtn) {
            reviewCloseBtn.addEventListener('click', function () { closeReview(false) })
        }
        if (reviewOverlay) {
            reviewOverlay.addEventListener('click', function (e) {
                if (e.target === reviewOverlay) closeReview(false)
            })
        }

        if (receiptPrintBtn) {
            receiptPrintBtn.addEventListener('click', function () {
                if (receiptPrintBtn.disabled) return
                if (receiptFrame && receiptFrame.contentWindow && receiptFrame.contentDocument && receiptFrame.contentDocument.querySelector('.receipt-shell')) {
                    receiptFrame.contentWindow.focus()
                    receiptFrame.contentWindow.print()
                }
            })
        }
        if (receiptCloseBtn) {
            receiptCloseBtn.addEventListener('click', closeReceipt)
        }
        if (receiptCloseX) {
            receiptCloseX.addEventListener('click', closeReceipt)
        }
        if (receiptOverlay) {
            receiptOverlay.addEventListener('click', function (e) {
                if (e.target === receiptOverlay) closeReceipt()
            })
        }

        if (paymentForm) {
            paymentForm.addEventListener('submit', function (e) {
                e.preventDefault()
                showPaymentError('')
                showPaymentSuccess('')
                if (typeof apiFetch !== 'function') {
                    showPaymentError('API client is not available.')
                    return
                }

                var appointmentId = appointmentIdInput ? parseInt(appointmentIdInput.value || '0', 10) : 0
                if (!appointmentId || !selectedAppointment) {
                    showPaymentError('Please select an appointment.')
                    return
                }

                var gross = originalAmount(selectedAppointment)
                if (gross <= 0) {
                    showPaymentError('Selected appointment has no billable services.')
                    return
                }
                var discountType = discountTypeSelect ? String(discountTypeSelect.value || 'none') : 'none'
                var discount = discountAmount(selectedAppointment)
                var net = Math.max(0, gross - discount)
                var transactionDatetime = currentSqlDatetime()
                var amountPaid = moneyPaidInput ? parseFloat((moneyPaidInput.value || '0').replace(/,/g, '')) : 0
                if (isNaN(amountPaid)) amountPaid = 0
                var changeAmount = Math.max(0, amountPaid - net)

                if (!moneyPaidInput || String(moneyPaidInput.value).trim() === '') {
                    showPaymentError('Please enter the amount paid.')
                    moneyPaidInput && moneyPaidInput.focus()
                    return
                }
                if (amountPaid <= 0 && net > 0) {
                    showPaymentError('Please enter the amount paid.')
                    moneyPaidInput && moneyPaidInput.focus()
                    return
                }
                if (amountPaid > MONEY_MAX) {
                    showPaymentError(MONEY_LIMIT_MESSAGE)
                    moneyPaidInput && moneyPaidInput.focus()
                    return
                }
                if (amountPaid < net) {
                    showPaymentError('Amount paid (' + money(amountPaid) + ') is less than the total amount due (' + money(net) + ').')
                    moneyPaidInput && moneyPaidInput.focus()
                    return
                }

                var details = {
                    'Appointment ID': String(appointmentId),
                    'Patient': appointmentPatientName(selectedAppointment),
                    'Doctor': appointmentDoctorName(selectedAppointment),
                    'Services': appointmentServicesHtml(selectedAppointment),
                    'Gross Amount': money(gross),
                    'Discount Type': discountType,
                    'Discount Amount': money(discount),
                    'Net Amount': money(net),
                    'Payment Mode': 'cash',
                    'Transaction Date': transactionDatetime,
                    'Paid': money(amountPaid),
                    'Change': money(changeAmount),
                }

                setPaymentSubmitting(true)
                openReview(details)
                    .then(function (confirmed) {
                        if (!confirmed) {
                            setPaymentSubmitting(false)
                            return
                        }

                        return apiFetch("{{ url('/api/transactions') }}", {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                appointment_id: appointmentId,
                                amount: gross,
                                discount_type: discountType,
                                payment_mode: 'cash',
                                payment_status: 'paid',
                                money_paid: amountPaid,
                                transaction_datetime: transactionDatetime
                            })
                        })
                            .then(function (response) {
                                return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: response.ok, data: null } })
                            })
                            .then(function (result) {
                                if (!result.ok) {
                                    showPaymentError((result.data && result.data.message) ? String(result.data.message) : 'Failed to record payment.')
                                    return
                                }
                                var sv = result && result.data && result.data.data ? result.data.data : result.data
                                var svTxId = sv && sv.transaction_id != null ? sv.transaction_id : null
                                if (sv) {
                                    var svPaid = parseFloat(sv.money_paid != null ? sv.money_paid : amountPaid)
                                    var svChange = parseFloat(sv.money_change != null ? sv.money_change : changeAmount)
                                    if (isNaN(svPaid)) svPaid = amountPaid
                                    if (isNaN(svChange)) svChange = changeAmount
                                    details['Paid'] = money(svPaid)
                                    details['Change'] = money(svChange)
                                }
                                showReceipt(details, svTxId, !!(sv && String(sv.payment_status || '').toLowerCase() === 'paid'))

                                var apptType = normalizeAppointmentType(selectedAppointment && selectedAppointment.appointment_type)
                                if (apptType === 'walk_in') {
                                    var queueId = selectedAppointment && selectedAppointment.queue && selectedAppointment.queue.queue_id
                                    if (queueId) {
                                        apiFetch("{{ url('/api/queues') }}/" + encodeURIComponent(queueId), {
                                            method: 'PUT',
                                            headers: { 'Content-Type': 'application/json' },
                                            body: JSON.stringify({ status: 'done' })
                                        })
                                    }
                                    apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(appointmentId), {
                                        method: 'PATCH',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({ status: 'completed' })
                                    })
                                } else {
                                    apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(appointmentId), {
                                        method: 'PATCH',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({ status: 'completed' })
                                    })
                                }

                                resetAppointmentSelection()
                                updateDiscountUI()
                                loadTransactions()
                            })
                    })
                    .catch(function () {
                        showPaymentError('Network error while recording payment.')
                    })
                    .finally(function () {
                        setPaymentSubmitting(false)
                    })
            })
        }

        if (txTodayBtn) {
            txSetTodayButton()
            txTodayBtn.addEventListener('click', function () {
                txTodayOnly = !txTodayOnly
                if (txDateFrom) txDateFrom.value = ''
                if (txDateTo) txDateTo.value = ''
                txSetTodayButton()
                txCurrentPage = 1
                loadTransactions()
            })
        }
        if (txRefresh) txRefresh.addEventListener('click', function () { txCurrentPage = 1; loadTransactions() })
        if (txType) txType.addEventListener('change', function () { txCurrentPage = 1; loadTransactions() })
        if (txStatus) txStatus.addEventListener('change', function () { txCurrentPage = 1; loadTransactions() })
        function txDateRangeChanged() {
            txTodayOnly = false
            txSetTodayButton()
            txCurrentPage = 1
            loadTransactions()
        }
        if (txDateFrom) txDateFrom.addEventListener('change', txDateRangeChanged)
        if (txDateTo) txDateTo.addEventListener('change', txDateRangeChanged)
        if (txSearch) {
            txSearch.addEventListener('input', function () {
                if (transactionsSearchTimer) clearTimeout(transactionsSearchTimer)
                transactionsSearchTimer = setTimeout(function () { txCurrentPage = 1; loadTransactions() }, 250)
            })
        }
        if (txServiceSearch) {
            txServiceSearch.addEventListener('focus', function () {
                loadTxServices()
                renderTxServiceResults()
            })
            txServiceSearch.addEventListener('input', function () {
                if (txServiceId && txServiceId.value) {
                    var picked = txServices.find(function (s) { return String(s.service_id) === String(txServiceId.value) }) || null
                    var pickedName = picked && picked.service_name ? String(picked.service_name) : ''
                    if (normalizeText(txServiceSearch.value) !== normalizeText(pickedName)) {
                        setTxServiceSelection(null)
                        txCurrentPage = 1
                        loadTransactions()
                    }
                }
                loadTxServices()
                renderTxServiceResults()
            })
        }
        if (txServiceResults) {
            txServiceResults.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-service-id]') : null
                if (!btn) return
                var id = btn.getAttribute('data-service-id')
                var picked = txServices.find(function (s) { return String(s.service_id) === String(id) }) || null
                setTxServiceSelection(picked)
                txCurrentPage = 1
                loadTransactions()
            })
        }

        if (!window.__receptionRecordPaymentClickBound) {
            window.__receptionRecordPaymentClickBound = true
            document.addEventListener('click', function (e) {
            var target = e.target
            if (txServiceResults && !txServiceResults.classList.contains('hidden')) {
                if (!(txServiceResults.contains(target) || (txServiceSearch && txServiceSearch.contains(target)))) {
                    txServiceResults.classList.add('hidden')
                }
            }
            })
        }

        // Reverb: real-time updates for appointment modal
        if (window.Echo && !window.__receptionRecordPaymentEchoBound) {
            window.__receptionRecordPaymentEchoBound = true
            window.Echo.private('appointments.all')
                .listen('.appointment.updated', function (e) {
                    if (apptModal && !apptModal.classList.contains('hidden')) {
                        var searchTerm = apptModalSearch ? String(apptModalSearch.value || '').trim() : ''
                        loadTodayAppointments(searchTerm)
                    }
                    if (apptModalSelectedAppt && e && e.slotData) {
                        var updatedId = String(e.slotData.id || e.slotData.appointment_id || '')
                        var selectedId = String(apptModalSelectedAppt.id || apptModalSelectedAppt.appointment_id || '')
                        if (updatedId && selectedId && updatedId === selectedId) {
                            apptModalSelectedAppt = e.slotData
                            if (apptModal && !apptModal.classList.contains('hidden')) {
                                renderApptDetail(apptModalSelectedAppt)
                            }
                        }
                    }
                })
        }

        loadTransactions(1)
        fetchTreasuryLockState()
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady)
    } else {
        onReady()
    }
})()
</script>