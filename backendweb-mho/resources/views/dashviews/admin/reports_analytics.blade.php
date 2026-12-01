@php
    // Same tokens as the admin dashboard so every page reads as one system.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $btnAmber   = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-amber-500 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnAmberSoft = 'inline-flex items-center justify-center gap-1.5 h-9 px-4 rounded-xl border border-amber-300 bg-amber-50 text-[0.78rem] font-semibold text-amber-700 whitespace-nowrap transition-colors hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/40';
    $btnRedSoft = 'inline-flex items-center justify-center gap-1.5 h-9 px-4 rounded-xl border border-red-300 bg-red-50 text-[0.78rem] font-semibold text-red-700 whitespace-nowrap transition-colors hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40';
    $btnRed     = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-red-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $textarea   = 'w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none resize-none';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $kpiChip    = 'w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand';
    $kpiNum     = 'mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $chartBtn   = 'hidden items-center gap-1.5 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $presetBtn  = 'admin-report-preset inline-flex items-center h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $thBase     = 'py-2.5 px-3 font-semibold whitespace-nowrap';
@endphp

<div class="space-y-5">

{{-- ── Report period (drives every figure, the chart and both tables) ── --}}
<div class="{{ $cardBase }} p-5">
    <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div class="min-w-0 xl:pb-1">
            <h2 class="text-[0.95rem] font-semibold text-slate-900">Report period</h2>
            <p class="text-xs text-slate-500 mt-0.5">Every figure, the chart and both record tables follow this period. Leave it empty to see today.</p>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:flex sm:flex-nowrap sm:items-end">
            <div class="min-w-0 sm:w-40">
                <label for="adminReportPeriodFrom" class="{{ $label }}">From</label>
                <input id="adminReportPeriodFrom" type="date" class="{{ $field }}" title="From date">
            </div>
            <div class="min-w-0 sm:w-40">
                <label for="adminReportPeriodTo" class="{{ $label }}">To</label>
                <input id="adminReportPeriodTo" type="date" class="{{ $field }}" title="To date">
            </div>
            <div class="col-span-2 flex items-center gap-2 sm:col-span-1">
                <button type="button" id="adminReportPeriodApply" class="{{ $btnPrimary }} h-10 flex-1 sm:flex-none">
                    <x-lucide-calendar-days class="w-[15px] h-[15px]" />
                    Apply date
                </button>
                <button type="button" id="adminReportPeriodClear" class="{{ $btnGhost }} h-10 flex-1 sm:flex-none">Today</button>
            </div>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-2">
        <span class="text-[0.72rem] font-medium text-slate-500 mr-1">Quick range</span>
        <button type="button" class="{{ $presetBtn }}" data-preset="7d">Last 7 days</button>
        <button type="button" class="{{ $presetBtn }}" data-preset="month">This month</button>
        <button type="button" class="{{ $presetBtn }}" data-preset="year">This year</button>
    </div>
</div>

    {{-- ── Income summary ── --}}
    <div class="grid gap-4 grid-cols-1 md:grid-cols-2">
        <div class="{{ $cardBase }} p-5">
            <div class="flex items-center gap-2.5">
                <span class="{{ $kpiChip }}"><x-lucide-calendar class="w-[18px] h-[18px]" /></span>
                <span class="text-[0.82rem] font-medium text-mute">Cash received <span id="adminReportIncomePeriodLabel" class="text-slate-400">(today)</span></span>
            </div>
            <p id="adminMetricRevenueToday" class="{{ $kpiNum }}"><span class="skeleton h-8 w-28"></span></p>
            <div class="mt-4 pt-3 border-t border-line grid grid-cols-2 gap-3">
                <div class="min-w-0">
                    <div class="text-[0.72rem] text-slate-500">Discounted</div>
                    <div id="adminMetricDiscountToday" class="text-[0.85rem] font-semibold text-amber-700 tabular-nums truncate">₱0.00</div>
                </div>
                <div class="min-w-0">
                    <div class="text-[0.72rem] text-slate-500">Billed</div>
                    <div id="adminMetricGrossToday" class="text-[0.85rem] font-semibold text-slate-700 tabular-nums truncate">₱0.00</div>
                </div>
            </div>
        </div>
        <div class="{{ $cardBase }} p-5">
            <div class="flex items-center gap-2.5">
                <span class="{{ $kpiChip }}"><x-lucide-chart-column class="w-[18px] h-[18px]" /></span>
                <span class="text-[0.82rem] font-medium text-mute">Appointments <span id="adminReportApptPeriodLabel" class="text-slate-400">(today)</span></span>
            </div>
                  <p id="adminMetricRevenueMonth" class="{{ $kpiNum }}"><span class="skeleton h-8 w-20"></span></p>
            <div class="mt-4 pt-3 border-t border-line grid grid-cols-3 gap-3">
                <div class="min-w-0">
                    <div class="text-[0.72rem] text-slate-500">Completed</div>
                    <div id="adminMetricDiscountMonth" class="text-[0.85rem] font-semibold text-green-700 tabular-nums">0</div>
                </div>
                <div class="min-w-0">
                    <div class="text-[0.72rem] text-slate-500">No-show</div>
                    <div id="adminMetricApptNoShow" class="text-[0.85rem] font-semibold text-slate-700 tabular-nums">0</div>
                </div>
                <div class="min-w-0">
                    <div class="text-[0.72rem] text-slate-500">Cancelled</div>
                    <div id="adminMetricApptCancelled" class="text-[0.85rem] font-semibold text-rose-700 tabular-nums">0</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Income chart ── --}}
    <div class="{{ $cardBase }} p-5">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="{{ $kpiChip }}"><x-lucide-chart-column class="w-[18px] h-[18px]" /></span>
                <div class="min-w-0">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Income chart</h2>
                    <p id="adminIncomeChartCaption" class="text-xs text-slate-500">Months (current year)</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="adminIncomeChartBackToMonths" class="{{ $chartBtn }}">
                    <x-lucide-arrow-left class="w-[13px] h-[13px]" />
                    Back to months
                </button>
                <button type="button" id="adminIncomeChartSeeYear" class="{{ $chartBtn }}">
                    <x-lucide-chart-column class="w-[13px] h-[13px]" />
                    See year
                </button>
            </div>
        </div>
        <div class="overflow-x-auto scrollbar-hidden">
            <div id="adminIncomeChart" class="relative h-[250px]" style="min-width: 720px;"><div class="skeleton w-full h-full"></div></div>
        </div>
        <p class="text-[0.72rem] text-slate-400 mt-2">Tip: select a bar to filter the whole report to that period (month / day / year).</p>
    </div>



    {{-- ── Records ── --}}
    <div role="tablist" aria-label="Admin records views" class="mb-4 flex flex-wrap items-center gap-2">
        <button id="adminTxnTabTransactions" type="button" role="tab" aria-selected="true" aria-controls="adminTxnPanelTransactions"
            class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-green-600 bg-green-600 text-white">
            <x-lucide-receipt class="w-4 h-4" /> Transaction Records
        </button>
        <button id="adminTxnTabTreasury" type="button" role="tab" aria-selected="false" tabindex="-1" aria-controls="adminTxnPanelTreasury"
            class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700">
            <x-lucide-wallet class="w-4 h-4" /> Treasury Records
        </button>
    </div>

    <div class="{{ $cardBase }} overflow-visible">

        {{-- Transaction records --}}
        <div id="adminTxnPanelTransactions">
            <div class="px-4 sm:px-5 pt-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span id="adminTxnTodayCount" class="inline-flex items-center h-7 px-2.5 rounded-full bg-slate-100 text-[0.72rem] font-semibold text-slate-600 tabular-nums">- entries</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="adminTxnTodayToggle" class="inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Show today only</button>
                        <button type="button" id="adminTxnTodayRefreshBtn" class="{{ $pillBtn }}">
                            <x-lucide-refresh-cw class="w-[14px] h-[14px]" />
                            Refresh
                        </button>
                        <button type="button" id="adminGenReportBtn" class="{{ $btnPrimary }}">Generate Report</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-2 lg:col-span-8 min-w-0">
                        <label for="admin_txn_today_search" class="{{ $label }}">Search by patient / doctor</label>
                        <input id="admin_txn_today_search" type="text" class="{{ $field }}" placeholder="Type patient or doctor name…">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4 min-w-0">
                        <label for="admin_txn_today_service" class="{{ $label }}">Filter by service</label>
                        <select id="admin_txn_today_service" class="{{ $field }}">
                            <option value="">All services</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="px-3 sm:px-4 mt-3 overflow-visible scrollbar-hidden min-h-[460px]">
                <table class="min-w-[640px] w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            <th class="{{ $thBase }} rounded-l-lg">Date / Time</th>
                            <th class="{{ $thBase }}">Patient</th>
                            <th class="{{ $thBase }} hidden lg:table-cell">Doctor</th>
                            <th class="{{ $thBase }} hidden md:table-cell">Service</th>
                            <th class="{{ $thBase }} text-right">Amount</th>
                            <th class="{{ $thBase }} hidden md:table-cell">Discount</th>
                            <th class="{{ $thBase }}">Status</th>
                            <th class="{{ $thBase }} hidden xl:table-cell">Processed by</th>
                            <th class="{{ $thBase }} text-right rounded-r-lg">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminTxnTodayBody">
                        @for ($i = 0; $i < 8; $i++)
                        <tr class="border-b border-line">
                            <td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>
                            <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-28"></span></div></td>
                            <td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>
                            <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-28"></span></td>
                            <td class="py-3 px-3"><span class="skeleton h-3 w-16 ml-auto"></span></td>
                            <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-14"></span></td>
                            <td class="py-3 px-3"><span class="skeleton h-5 w-16 rounded-full"></span></td>
                            <td class="py-3 px-3 hidden xl:table-cell"><span class="skeleton h-3 w-24"></span></td>
                            <td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>
                        </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            <div id="adminTxnTodayPagination" class="flex items-center justify-end gap-1.5 flex-wrap px-4 sm:px-5 py-3.5 border-t border-line"></div>
        </div>

        {{-- Treasury records --}}
        <div id="adminTxnPanelTreasury" class="hidden">
            <div class="px-4 sm:px-5 pt-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span id="adminTreasuryCount" class="inline-flex items-center h-7 px-2.5 rounded-full bg-slate-100 text-[0.72rem] font-semibold text-slate-600 tabular-nums">- entries</span>
                    <button type="button" id="adminTreasuryRefreshBtn" class="{{ $pillBtn }}">
                        <x-lucide-refresh-cw class="w-[14px] h-[14px]" />
                        Refresh
                    </button>
                </div>
            </div>
            <div class="px-3 sm:px-4 mt-3 overflow-visible scrollbar-hidden min-h-[460px]">
                <table class="min-w-[560px] w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            <th class="{{ $thBase }} rounded-l-lg">Proceed by</th>
                            <th class="{{ $thBase }}">Date</th>
                            <th class="{{ $thBase }} hidden sm:table-cell">Time</th>
                            <th class="{{ $thBase }}">Status</th>
                            <th class="{{ $thBase }} text-right rounded-r-lg">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminTreasuryBody">
                        @for ($i = 0; $i < 6; $i++)
                        <tr class="border-b border-line">
                            <td class="py-3 px-3"><span class="skeleton h-3 w-32"></span></td>
                            <td class="py-3 px-3"><span class="skeleton h-3 w-20"></span></td>
                            <td class="py-3 px-3 hidden sm:table-cell"><span class="skeleton h-3 w-16"></span></td>
                            <td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>
                            <td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>
                        </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            <div id="adminTreasuryPagination" class="flex items-center justify-end gap-1.5 flex-wrap px-4 sm:px-5 py-3.5 border-t border-line"></div>
        </div>
    </div>
</div>

{{-- ── Generate transaction report modal ── --}}
<div id="adminReportModal" class="hidden fixed inset-0 z-[90] bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6 overflow-y-auto">
    <div class="min-h-full flex items-center justify-center">
        <div id="adminReportModalCard" class="w-full max-w-lg {{ $modalCard }} transition-all duration-200">
            <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                <div class="min-w-0">
                    <h3 id="adminReportModalTitle" class="text-[0.95rem] font-semibold text-slate-900">Generate transaction report</h3>
                    <p id="adminReportModalSubtitle" class="mt-1 text-[0.78rem] text-slate-500">Choose a single date or a custom date range, then generate a report preview inside this window.</p>
                </div>
                <button type="button" id="adminReportModalCloseBtn" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            <div id="adminReportModalForm" class="px-5 py-4 space-y-4">
                <div id="adminReportFormFields">
                    <label for="adminReportType" class="{{ $label }}">Report type</label>
                    <select id="adminReportType" class="{{ $field }}">
                        <option value="date">Single date</option>
                        <option value="range">Date range</option>
                    </select>
                </div>

                <div id="adminReportSingleDateWrap">
                    <label for="adminReportDate" class="{{ $label }}">Date</label>
                    <input id="adminReportDate" type="date" class="{{ $field }}">
                </div>

                <div id="adminReportRangeWrap" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="min-w-0">
                        <label for="adminReportStartDate" class="{{ $label }}">Starting date</label>
                        <input id="adminReportStartDate" type="date" class="{{ $field }}">
                    </div>
                    <div class="min-w-0">
                        <label for="adminReportEndDate" class="{{ $label }}">End date</label>
                        <input id="adminReportEndDate" type="date" class="{{ $field }}">
                    </div>
                </div>

                <div id="adminReportFeedback" class="hidden rounded-xl border px-3 py-2 text-[0.78rem]"></div>
            </div>

            <div id="adminReportPreviewWrap" class="hidden px-5 py-4">
                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                    <iframe id="adminReportPreviewFrame" title="Transaction report preview" class="block w-full h-[68vh] bg-white"></iframe>
                </div>
            </div>

            <div id="adminReportInitialActions" class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4">
                <button type="button" id="adminReportCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="adminReportSubmitBtn" class="{{ $btnPrimary }}">Generate Report</button>
            </div>

            <div id="adminReportPreviewActions" class="hidden flex-wrap items-center justify-between gap-2 border-t border-line px-5 py-4">
                <button type="button" id="adminReportResetBtn" class="{{ $btnGhost }}">Generate Another Report</button>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="adminReportPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                    <button type="button" id="adminReportPrintBtn" class="{{ $btnPrimary }}">Download / Print</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===== Treasury Record Details Modal (admin) ===== --}}
<div id="adminTreasuryDetailsModal" class="hidden fixed inset-0 z-[95] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md {{ $modalCard }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[0.95rem] font-semibold text-slate-900">Treasury record details</h3>
                <p class="text-xs text-slate-500 mt-0.5">Full details of the saved income record.</p>
            </div>
            <button type="button" id="adminTreasuryDetailsClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
        <div id="adminTreasuryDetailsBody" class="px-5 py-4 overflow-y-auto min-h-0"></div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button" id="adminTreasuryDetailsOverrideBtn" class="{{ $btnAmberSoft }}">
                <x-lucide-pencil class="w-[13px] h-[13px]" />
                Override Details
            </button>
            <button type="button" id="adminTreasuryDetailsPrintBtn" class="{{ $btnPrimary }}">
                <x-lucide-printer class="w-[13px] h-[13px]" />
                Print Receipt
            </button>
        </div>
    </div>
</div>

{{-- ===== Override Modal (admin) ===== --}}
<div id="adminTreasuryOverrideModal" class="hidden fixed inset-0 z-[95] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg {{ $modalCard }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[0.95rem] font-semibold text-slate-900">Override treasury record</h3>
                <p class="text-xs text-slate-500 mt-0.5">Correct the details recorded by the receptionist in case of wrong inputs.</p>
            </div>
            <button type="button" id="adminTreasuryOverrideClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
        <div class="px-5 py-4 overflow-y-auto min-h-0">
            <div id="adminTreasuryOverrideError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>
            <p id="adminTreasuryOverrideMeta" class="text-xs text-slate-500 mb-4"></p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <label for="adminTreasuryOverridePatients" class="{{ $label }}">Total patients handled</label>
                    <input id="adminTreasuryOverridePatients" type="number" min="0" step="1" class="{{ $field }}">
                </div>
                <div class="min-w-0">
                    <label for="adminTreasuryOverrideServices" class="{{ $label }}">Total services covered</label>
                    <input id="adminTreasuryOverrideServices" type="number" min="0" step="1" class="{{ $field }}">
                </div>
                <div class="min-w-0">
                    <label for="adminTreasuryOverrideIncome" class="{{ $label }}">Total income (&#8369;)</label>
                    <input id="adminTreasuryOverrideIncome" type="number" min="0" step="0.01" class="{{ $field }}">
                </div>
                <div class="min-w-0">
                    <label for="adminTreasuryOverrideCash" class="{{ $label }}">Cash on hand (&#8369;)</label>
                    <input id="adminTreasuryOverrideCash" type="number" min="0" step="0.01" class="{{ $field }}">
                </div>
            </div>
            <div class="mt-3">
                <label for="adminTreasuryOverrideNotes" class="{{ $label }}">Notes (optional)</label>
                <textarea id="adminTreasuryOverrideNotes" rows="2" class="{{ $textarea }}" placeholder="Reason for the correction…"></textarea>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-between gap-2 shrink-0">
            <button type="button" id="adminTreasuryOverrideInvalidateBtn" class="{{ $btnRedSoft }}">
                <x-lucide-ban class="w-[13px] h-[13px]" />
                Set as Invalidated
            </button>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="adminTreasuryOverrideCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="adminTreasuryOverrideSave" class="{{ $btnAmber }}">
                    <span id="adminTreasuryOverrideSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    Save Override
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ===== Invalidate Confirmation Modal (admin) ===== --}}
<div id="adminTreasuryInvalidateConfirmModal" class="hidden fixed inset-0 z-[96] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md {{ $modalCard }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[0.95rem] font-semibold text-slate-900">Invalidate this treasury record?</h3>
                <p class="text-xs text-slate-500 mt-0.5">This unlocks payment recording for the day.</p>
            </div>
            <button type="button" id="adminTreasuryInvalidateConfirmClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
        <div class="px-5 py-4 overflow-y-auto min-h-0">
            <p id="adminTreasuryInvalidateConfirmMessage" class="text-sm text-slate-600 leading-relaxed"></p>
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 flex items-start gap-2.5">
                <x-lucide-alert-triangle class="w-[16px] h-[16px] text-red-500 shrink-0 mt-0.5" />
                <p class="text-xs text-red-700 leading-relaxed">
                    <span class="font-bold">Note:</span> Invalidating today's record will unlock payment recording for the receptionist. The record will remain visible with an <span class="font-bold">Invalidated</span> status in the history.
                </p>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button" id="adminTreasuryInvalidateConfirmCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="adminTreasuryInvalidateConfirmSave" class="{{ $btnRed }}">
                <span id="adminTreasuryInvalidateConfirmSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                Yes, Invalidate
            </button>
        </div>
    </div>
</div>

{{-- ===== Receipt Preview Modal (admin) ===== --}}
<div id="adminTreasuryPreviewModal" class="hidden fixed inset-0 z-[97] bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6 overflow-y-auto">
    <div class="min-h-full flex items-center justify-center">
        <div class="w-full max-w-7xl {{ $modalCard }} overflow-hidden flex flex-col max-h-[94vh]">
            <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-[0.95rem] font-semibold text-slate-900">Remittance receipt preview</h3>
                    <p class="mt-1 text-[0.78rem] text-slate-500">Review the receipt here, then print it or save it as PDF when ready.</p>
                </div>
                <button type="button" id="adminTreasuryPreviewClose" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>
            <div class="px-5 py-4 bg-slate-50 flex-1 overflow-auto min-h-0">
                <iframe id="adminTreasuryPreviewFrame" title="Remittance receipt preview" class="block w-full h-[72vh] bg-white rounded-xl border border-slate-200"></iframe>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4 shrink-0">
                <button type="button" id="adminTreasuryPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                <button type="button" id="adminTreasuryPreviewPrintBtn" class="{{ $btnPrimary }}">Download / Print</button>
            </div>
        </div>
    </div>
</div>

{{-- ===== Transaction Details Modal (admin) ===== --}}
<div id="adminTxnDetailsModal" class="hidden fixed inset-0 z-[95] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md {{ $modalCard }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[0.95rem] font-semibold text-slate-900">Transaction details</h3>
                <p class="text-xs text-slate-500 mt-0.5">Full details of the recorded payment.</p>
            </div>
            <button type="button" id="adminTxnDetailsClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
        <div id="adminTxnDetailsBody" class="px-5 py-4 overflow-y-auto min-h-0"></div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button" id="adminTxnDetailsOverrideBtn" class="{{ $btnAmberSoft }}">
                <x-lucide-pencil class="w-[13px] h-[13px]" />
                Override Details
            </button>
            <button type="button" id="adminTxnDetailsPrintBtn" class="{{ $btnPrimary }}">
                <x-lucide-printer class="w-[13px] h-[13px]" />
                Print Receipt
            </button>
        </div>
    </div>
</div>

{{-- ===== Transaction Override Modal (admin) ===== --}}
<div id="adminTxnOverrideModal" class="hidden fixed inset-0 z-[95] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg {{ $modalCard }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[0.95rem] font-semibold text-slate-900">Override transaction</h3>
                <p class="text-xs text-slate-500 mt-0.5">Correct the payment details recorded by the receptionist in case of wrong inputs.</p>
            </div>
            <button type="button" id="adminTxnOverrideClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
        <div class="px-5 py-4 overflow-y-auto min-h-0">
            <div id="adminTxnOverrideError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>
            <p id="adminTxnOverrideMeta" class="text-xs text-slate-500 mb-4"></p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <label for="adminTxnOverrideAmount" class="{{ $label }}">Gross amount (&#8369;)</label>
                    <input id="adminTxnOverrideAmount" type="number" min="0" step="0.01" class="{{ $field }}">
                </div>
                <div class="min-w-0">
                    <label for="adminTxnOverrideDiscountAmount" class="{{ $label }}">Discount amount (&#8369;)</label>
                    <input id="adminTxnOverrideDiscountAmount" type="number" min="0" step="0.01" class="{{ $field }}">
                </div>
                <div class="min-w-0">
                    <label for="adminTxnOverrideDiscountType" class="{{ $label }}">Discount type</label>
                    <select id="adminTxnOverrideDiscountType" class="{{ $field }}">
                        <option value="none">None</option>
                        <option value="senior">Senior</option>
                        <option value="pwd">PWD</option>
                        <option value="local_resident">Local Resident Subsidy</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="adminTxnOverridePaymentMode" class="{{ $label }}">Payment mode</label>
                    <select id="adminTxnOverridePaymentMode" class="{{ $field }}">
                        <option value="cash">Cash</option>
                        <option value="gcash">GCash</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="adminTxnOverridePaymentStatus" class="{{ $label }}">Payment status</label>
                    <select id="adminTxnOverridePaymentStatus" class="{{ $field }}">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="adminTxnOverrideReference" class="{{ $label }}">Reference number</label>
                    <input id="adminTxnOverrideReference" type="text" class="{{ $field }}">
                </div>
                <div class="sm:col-span-2 min-w-0">
                    <label for="adminTxnOverrideDatetime" class="{{ $label }}">Transaction date / time</label>
                    <input id="adminTxnOverrideDatetime" type="datetime-local" class="{{ $field }}">
                </div>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button" id="adminTxnOverrideCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="adminTxnOverrideSave" class="{{ $btnAmber }}">
                <span id="adminTxnOverrideSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                Save Override
            </button>
        </div>
    </div>
</div>

{{-- ===== Payment Receipt Preview Modal (admin) ===== --}}
<div id="adminTxnPreviewModal" class="hidden fixed inset-0 z-[97] bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6 overflow-y-auto">
    <div class="min-h-full flex items-center justify-center">
        <div class="w-full max-w-7xl {{ $modalCard }} overflow-hidden flex flex-col max-h-[94vh]">
            <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-[0.95rem] font-semibold text-slate-900">Payment receipt preview</h3>
                    <p class="mt-1 text-[0.78rem] text-slate-500">Review the receipt here, then print it or save it as PDF when ready.</p>
                </div>
                <button type="button" id="adminTxnPreviewClose" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>
            <div class="px-5 py-4 bg-slate-50 flex-1 overflow-auto min-h-0">
                <iframe id="adminTxnPreviewFrame" title="Payment receipt preview" class="block w-full h-[72vh] bg-white rounded-xl border border-slate-200"></iframe>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4 shrink-0">
                <button type="button" id="adminTxnPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                <button type="button" id="adminTxnPreviewPrintBtn" class="{{ $btnPrimary }}">Download / Print</button>
            </div>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
        var txnBody = document.getElementById('adminTxnTodayBody')
        var txnPagination = document.getElementById('adminTxnTodayPagination')
        var txnCount = document.getElementById('adminTxnTodayCount')
        var txnSearch = document.getElementById('admin_txn_today_search')
        var txnServiceFilter = document.getElementById('admin_txn_today_service')
        var txnToggle = document.getElementById('adminTxnTodayToggle')
        var showTodayOnly = false
        var genReportBtn = document.getElementById('adminGenReportBtn')
        var reportModal = document.getElementById('adminReportModal')
        var reportModalCard = document.getElementById('adminReportModalCard')
        var reportModalCloseBtn = document.getElementById('adminReportModalCloseBtn')
        var reportModalTitle = document.getElementById('adminReportModalTitle')
        var reportModalSubtitle = document.getElementById('adminReportModalSubtitle')
        var reportModalForm = document.getElementById('adminReportModalForm')
        var reportPreviewWrap = document.getElementById('adminReportPreviewWrap')
        var reportPreviewFrame = document.getElementById('adminReportPreviewFrame')
        var reportInitialActions = document.getElementById('adminReportInitialActions')
        var reportPreviewActions = document.getElementById('adminReportPreviewActions')
        var reportCancelBtn = document.getElementById('adminReportCancelBtn')
        var reportSubmitBtn = document.getElementById('adminReportSubmitBtn')
        var reportResetBtn = document.getElementById('adminReportResetBtn')
        var reportPreviewCloseBtn = document.getElementById('adminReportPreviewCloseBtn')
        var reportPrintBtn = document.getElementById('adminReportPrintBtn')
        var reportType = document.getElementById('adminReportType')
        var reportDate = document.getElementById('adminReportDate')
        var reportStartDate = document.getElementById('adminReportStartDate')
        var reportEndDate = document.getElementById('adminReportEndDate')
        var reportSingleDateWrap = document.getElementById('adminReportSingleDateWrap')
        var reportRangeWrap = document.getElementById('adminReportRangeWrap')
        var reportFeedback = document.getElementById('adminReportFeedback')

        var txPerPage = 10
        var txLastPayload = null
        var reportPreviewLoaded = false

        // Button looks that the script swaps at runtime (kept in one place so the
        // markup above and the toggles below can never drift apart).
        var TAB_ON = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-green-600 bg-green-600 text-white'
        var TAB_OFF = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700'
        var TOGGLE_OFF = 'inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40'
        var TOGGLE_ON = 'inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-green-200 bg-green-50 text-[0.75rem] font-semibold text-green-700 whitespace-nowrap transition-colors hover:bg-green-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40'
        var ROW_ACTIONS = 'flex flex-wrap items-center justify-end gap-1.5'
        var TR_CLASS = 'border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors'

        // Card-style action layout: a single "See Details" button plus a ⋯ menu
        // that holds the remaining row actions.
    function rowActionsHtml(id, kind) {
    var attr = kind === 'treasury' ? 'data-record-id' : 'data-transaction-id'
    return '<div class="relative" data-row-menu>' +
        '<button type="button" data-row-menu-toggle aria-haspopup="true" aria-expanded="false" aria-label="More actions" ' +
            'class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' +
            '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>' +
        '</button>' +
        '<div data-row-menu-panel class="hidden absolute right-0 z-30 mt-1 w-44 rounded-xl border border-slate-200 bg-white shadow-lg py-1">' +
            '<button type="button" class="admin-row-details w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-slate-700 hover:bg-slate-50" ' + attr + '="' + id + '">See Details</button>' +
            '<button type="button" class="admin-row-print w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-slate-700 hover:bg-slate-50" ' + attr + '="' + id + '">Print Receipt</button>' +
            '<button type="button" class="admin-row-override w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-amber-800 hover:bg-amber-50" ' + attr + '="' + id + '">Override</button>' +
        '</div>' +
    '</div>'
}
        function closeAllRowMenus() {
            document.querySelectorAll('[data-row-menu-panel]').forEach(function (p) { p.classList.add('hidden') })
            document.querySelectorAll('[data-row-menu-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', 'false') })
        }
        function toggleRowMenu(btn) {
            var wrap = btn.closest('[data-row-menu]')
            if (!wrap) return
            var panel = wrap.querySelector('[data-row-menu-panel]')
            var open = panel && !panel.classList.contains('hidden')
            closeAllRowMenus()
            if (panel && !open) {
                panel.classList.remove('hidden')
                btn.setAttribute('aria-expanded', 'true')
            }
        }

        function pad2(v) { return String(v).padStart(2, '0') }
        function trim(s) { return String(s || '').trim() }

        function todayIsoDate() {
            var d = new Date()
            return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate())
        }

        function getApiToken() {
            try {
                return window.localStorage ? window.localStorage.getItem('api_token') : null
            } catch (e) {
                return null
            }
        }

        var apiBasePath = "{{ request()->getBasePath() }}"

        function apiUrl(path) {
            var p = String(path || '')
            if (/^https?:\/\//i.test(p)) return p
            if (p.charAt(0) === '/' && apiBasePath) return apiBasePath + p
            return p
        }

        function fetchWithAuth(url, options) {
            var token = getApiToken()
            var opts = options || {}
            var headers = Object.assign({}, opts.headers || {})
            headers['X-Requested-With'] = 'XMLHttpRequest'
            if (token) headers['Authorization'] = 'Bearer ' + token
            return fetch(apiUrl(url), Object.assign({}, opts, { headers: headers }))
        }

        function pageList(current, total) {
            if (total <= 7) {
                var all = []
                for (var p = 1; p <= total; p++) all.push(p)
                return all
            }
            var start = Math.max(2, current - 1)
            var end = Math.min(total - 1, current + 1)
            if (current <= 3) { start = 2; end = 4 }
            if (current >= total - 2) { start = total - 3; end = total - 1 }
            var out = [1]
            if (start > 2) out.push('gap')
            for (var i = start; i <= end; i++) out.push(i)
            if (end < total - 1) out.push('gap')
            out.push(total)
            return out
        }

        function pagerHtml(current, lastPage, total, perPage, attr) {
            var from = (current - 1) * perPage + 1
            var to = Math.min(current * perPage, total)
            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var html = '<span class="text-[0.75rem] text-slate-500 mr-auto">Showing ' + from + '–' + to + ' of ' + total + ' entries</span>'
            if (lastPage > 1) {
                html += '<button type="button" class="' + (current === 1 ? btnDisabled : btnInactive) + '" ' + attr + '="prev"' + (current === 1 ? ' disabled' : '') + '>‹ Prev</button>'
                pageList(current, lastPage).forEach(function (p) {
                    if (p === 'gap') {
                        html += '<span class="px-1 text-[0.72rem] text-slate-400 select-none">…</span>'
                    } else {
                        html += '<button type="button" class="' + (p === current ? btnActive : btnInactive) + '" ' + attr + '="' + p + '"' + (p === current ? ' aria-current="page"' : '') + '>' + p + '</button>'
                    }
                })
                html += '<button type="button" class="' + (current === lastPage ? btnDisabled : btnInactive) + '" ' + attr + '="next"' + (current === lastPage ? ' disabled' : '') + '>Next ›</button>'
            }
            return html
        }

        function txnSkeletonRows() {
            var row = '<tr class="border-b border-line">' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>' +
                '<td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-28"></span></div></td>' +
                '<td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                '<td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-28"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-16 ml-auto"></span></td>' +
                '<td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-14"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-5 w-16 rounded-full"></span></td>' +
                '<td class="py-3 px-3 hidden xl:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>' +
            '</tr>'
            var out = ''
            for (var i = 0; i < 8; i++) out += row
            return out
        }

        function treasurySkeletonRows() {
            var row = '<tr class="border-b border-line">' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-32"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-20"></span></td>' +
                '<td class="py-3 px-3 hidden sm:table-cell"><span class="skeleton h-3 w-16"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>' +
            '</tr>'
            var out = ''
            for (var i = 0; i < 6; i++) out += row
            return out
        }

        function emptyRow(colspan, message) {
            return '<tr><td colspan="' + colspan + '" class="py-14 text-center"><div class="flex flex-col items-center justify-center gap-2 px-4"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">' + message + '</div><div class="text-[0.78rem] text-slate-500 max-w-xs">Try a different search or change the report period.</div></div></td></tr>'
        }

        function errorRow(colspan, message) {
            return '<tr><td colspan="' + colspan + '" class="py-14 text-center text-[0.78rem] text-red-500">' + message + '</td></tr>'
        }

        function initials(name) {
            var words = String(name || '').split(/[\s@._#-]+/).filter(Boolean)
            return (words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('') || '?').toUpperCase()
        }

        function detailRow(label, value, extra) {
            return '<div class="flex items-start justify-between gap-4 px-4 py-2.5"><span class="shrink-0 text-xs text-slate-500">' + label + '</span><span class="min-w-0 text-right text-[0.82rem] font-semibold text-slate-900 break-words">' + value + (extra ? ' ' + extra : '') + '</span></div>'
        }

        function setReportFeedback(message, tone) {
            if (!reportFeedback) return
            if (!message) {
                reportFeedback.className = 'hidden rounded-xl border px-3 py-2 text-[0.78rem]'
                reportFeedback.textContent = ''
                return
            }

            var cls = 'rounded-xl border px-3 py-2 text-[0.78rem] '
            if (tone === 'error') cls += 'border-rose-200 bg-rose-50 text-rose-700'
            else if (tone === 'success') cls += 'border-emerald-200 bg-emerald-50 text-emerald-700'
            else cls += 'border-slate-200 bg-slate-50 text-slate-600'

            reportFeedback.className = cls
            reportFeedback.textContent = message
        }

        function syncReportInputs() {
            var isRange = reportType && reportType.value === 'range'
            if (reportSingleDateWrap) reportSingleDateWrap.classList.toggle('hidden', isRange)
            if (reportRangeWrap) reportRangeWrap.classList.toggle('hidden', !isRange)
            setReportFeedback('', '')
        }

        function setReportModalMode(mode) {
            var previewMode = mode === 'preview'

            if (reportModalCard) {
                reportModalCard.classList.toggle('max-w-lg', !previewMode)
                reportModalCard.classList.toggle('max-w-7xl', previewMode)
            }
            if (reportModalForm) reportModalForm.classList.toggle('hidden', previewMode)
            if (reportPreviewWrap) reportPreviewWrap.classList.toggle('hidden', !previewMode)
            if (reportInitialActions) {
                reportInitialActions.classList.toggle('hidden', previewMode)
                reportInitialActions.classList.toggle('flex', !previewMode)
            }
            if (reportPreviewActions) {
                reportPreviewActions.classList.toggle('hidden', !previewMode)
                reportPreviewActions.classList.toggle('flex', previewMode)
            }
            if (reportModalTitle) reportModalTitle.textContent = previewMode ? 'Transaction report preview' : 'Generate transaction report'
            if (reportModalSubtitle) {
                reportModalSubtitle.textContent = previewMode
                    ? 'Review the generated report here, then print it or save it as PDF when ready.'
                    : 'Choose a single date or a custom date range, then generate a report preview inside this window.'
            }
        }

        function resetReportModal(clearDates) {
            reportPreviewLoaded = false
            if (reportPreviewFrame) reportPreviewFrame.srcdoc = ''
            setReportModalMode('form')
            setReportFeedback('', '')
            if (clearDates) {
                var defaultDate = todayIsoDate()
                if (reportType) reportType.value = 'date'
                if (reportDate) reportDate.value = defaultDate
                if (reportStartDate) reportStartDate.value = defaultDate
                if (reportEndDate) reportEndDate.value = defaultDate
            }
            syncReportInputs()
        }

        function openReportModal() {
            if (!reportModal) return
            reportModal.classList.remove('hidden')
            resetReportModal(false)
        }

        function closeReportModal() {
            if (!reportModal) return
            reportModal.classList.add('hidden')
            resetReportModal(false)
        }

        function buildReportQuery() {
            var mode = reportType ? reportType.value : 'date'
            if (mode === 'range') {
                var start = trim(reportStartDate ? reportStartDate.value : '')
                var end = trim(reportEndDate ? reportEndDate.value : '')
                if (!start || !end) {
                    throw new Error('Starting date and end date are required.')
                }
                return '?start_date=' + encodeURIComponent(start) + '&end_date=' + encodeURIComponent(end)
            }

            var singleDate = trim(reportDate ? reportDate.value : '')
            if (!singleDate) {
                throw new Error('Date is required.')
            }
            return '?start_date=' + encodeURIComponent(singleDate) + '&end_date=' + encodeURIComponent(singleDate)
        }

        function formatDate(iso) {
            if (!iso) return '-'
            var d = new Date(iso)
            if (isNaN(d.getTime())) return iso
            return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) + ' ' + pad2(d.getHours()) + ':' + pad2(d.getMinutes())
        }

        function patientName(tx) {
            var p = tx && tx.appointment && tx.appointment.patient ? tx.appointment.patient : null
            if (!p) return '-'
            return trim((p.firstname || '') + ' ' + (p.lastname || ''))
        }

        function doctorName(tx) {
            var d = tx && tx.appointment && tx.appointment.doctor ? tx.appointment.doctor : null
            if (!d) return '-'
            return trim((d.firstname || '') + ' ' + (d.lastname || ''))
        }

        function serviceNames(tx) {
            var svcs = tx && tx.appointment && Array.isArray(tx.appointment.services) ? tx.appointment.services : []
            var names = svcs.map(function (s) { return String(s.service_name || '').trim() }).filter(function (v) { return v !== '' })
            return names.length ? names.join(', ') : '-'
        }

        function statusHtml(status) {
            var s = trim(String(status || '')).toLowerCase()
            var label = s || 'unknown'
            var cls = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold capitalize whitespace-nowrap '
            var dot = 'bg-slate-400'
            if (s === 'paid') { cls += 'bg-green-50 text-green-700 border border-green-100'; dot = 'bg-green-500' }
            else if (s === 'pending') { cls += 'bg-amber-50 text-amber-700 border border-amber-100'; dot = 'bg-amber-500' }
            else if (s === 'failed') { cls += 'bg-rose-50 text-rose-700 border border-rose-100'; dot = 'bg-rose-500' }
            else cls += 'bg-slate-50 text-slate-600 border border-slate-200'
            return '<span class="' + cls + '"><span class="w-1.5 h-1.5 rounded-full ' + dot + '"></span>' + label + '</span>'
        }

        function renderTodaysTransactions() {
            if (!txnBody) return
            var payload = txLastPayload || {}
            var list = Array.isArray(payload.data) ? payload.data : []

            if (!list.length) {
                txnBody.innerHTML = emptyRow(9, showTodayOnly ? 'No transactions recorded today' : 'No transactions found')
                if (txnPagination) txnPagination.innerHTML = ''
                if (txnCount) txnCount.textContent = '0 entries'
                return
            }

            if (txnCount) txnCount.textContent = (payload.total || 0) + ' entries'

            var html = ''
            list.forEach(function (tx) {
                var pName = patientName(tx)
                var svc = serviceNames(tx)
                html += '<tr class="' + TR_CLASS + '">'
                html += '<td class="py-3 px-3 text-[0.78rem] text-slate-600 whitespace-nowrap">' + formatDate(tx.transaction_datetime) + '</td>'
                html += '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                    '<span class="w-8 h-8 shrink-0 rounded-full bg-green-50 text-green-700 text-[0.68rem] font-semibold flex items-center justify-center">' + txEsc(initials(pName)) + '</span>' +
                    '<span class="text-[0.8rem] font-semibold text-slate-800 truncate max-w-[200px]">' + (window.userProfileLink(tx && tx.appointment ? tx.appointment.patient : null, 'patient', pName) || txEsc(pName)) + '</span>' +
                '</div></td>'
                html += '<td class="py-3 px-3 text-[0.78rem] text-slate-700 hidden lg:table-cell">' + (window.userProfileLink(tx && tx.appointment ? tx.appointment.doctor : null, 'doctor', doctorName(tx)) || txEsc(doctorName(tx))) + '</td>'
                html += '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden md:table-cell"><div class="max-w-[220px] truncate" title="' + txEsc(svc) + '">' + txEsc(svc) + '</div></td>'
                html += '<td class="py-3 px-3 text-right text-[0.8rem] font-semibold text-slate-800 tabular-nums whitespace-nowrap">₱' + Number(tx.amount || 0).toFixed(2) + '</td>'
                var disc = Number(tx.discount_amount || 0)
                var discText = window.mhoDiscountText(Number(tx.amount || 0), disc, tx.discount_type)
                html += '<td class="py-3 px-3 text-[0.75rem] hidden md:table-cell ' + (disc > 0 ? 'text-amber-700' : 'text-slate-400') + '">' + txEsc(discText) + '</td>'
                html += '<td class="py-3 px-3">' + statusHtml(tx.payment_status) + '</td>'
                html += '<td class="py-3 px-3 text-[0.78rem] whitespace-nowrap hidden xl:table-cell">' + txnProcessedByCell(tx) + '</td>'
                html += '<td class="py-3 px-3">' +
                    '<div class="' + ROW_ACTIONS + '">' + rowActionsHtml(tx.transaction_id, 'txn') + '</div>' +
                '</td>'
                html += '</tr>'
            })
            txnBody.innerHTML = html
            renderTxnPagination(payload)
        }

        function renderTxnPagination(payload) {
            if (!txnPagination) return
            var total = payload.total || 0
            var lastPage = payload.last_page || 1
            var current = payload.current_page || 1

            if (total === 0) {
                txnPagination.innerHTML = '<span class="text-[0.75rem] text-slate-400 mr-auto">No entries</span>'
                return
            }
            txnPagination.innerHTML = pagerHtml(current, lastPage, total, txPerPage, 'data-txpage')
            txnPagination.querySelectorAll('button[data-txpage]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.disabled) return
                    var p = btn.getAttribute('data-txpage')
                    var goTo
                    if (p === 'prev') goTo = current - 1
                    else if (p === 'next') goTo = current + 1
                    else goTo = parseInt(p, 10)
                    if (goTo) loadTodaysTransactions(goTo)
                })
            })
        }

        function filterTransactions() {
            loadTodaysTransactions(1)
        }

        function loadTodaysTransactions(page) {
            var q = trim(txnSearch ? txnSearch.value : '').toLowerCase()
            var svc = txnServiceFilter ? txnServiceFilter.value : ''
            txnBody.innerHTML = txnSkeletonRows()
            var url = '/api/transactions?per_page=10&order=latest'
            var rangeFrom = reportPeriodFrom ? reportPeriodFrom.value : ''
            var rangeTo = reportPeriodTo ? reportPeriodTo.value : ''
            if (rangeFrom || rangeTo) {
                if (rangeFrom) url += '&start_date=' + encodeURIComponent(rangeFrom)
                if (rangeTo) url += '&end_date=' + encodeURIComponent(rangeTo)
            } else if (showTodayOnly) {
                var ds = todayIsoDate()
                url += '&start_date=' + ds + '&end_date=' + ds
            }
            url += '&page=' + (page || 1)
            if (q) url += '&search=' + encodeURIComponent(q)
            if (svc) url += '&service_id=' + encodeURIComponent(svc)
            fetchWithAuth(url, {
                headers: { 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json() })
            .then(function (result) {
                txLastPayload = result || {}
                renderTodaysTransactions()
            })
            .catch(function () {
                if (txnBody) txnBody.innerHTML = errorRow(9, 'Failed to load transactions.')
            })
        }

        function loadServices() {
            fetchWithAuth('/api/services', {
                headers: { 'Accept': 'application/json' }
            })
            .then(function (r) { return r.json() })
            .then(function (result) {
                var data = result && result.data ? result.data : []
                var services = Array.isArray(data) ? data : []
                if (!txnServiceFilter) return
                txnServiceFilter.innerHTML = '<option value="">All services</option>'
                services.forEach(function (s) {
                    var opt = document.createElement('option')
                    opt.value = s.service_id
                    opt.textContent = s.service_name || 'Unnamed'
                    txnServiceFilter.appendChild(opt)
                })
            })
            .catch(function () {})
        }

        function openPrintableReport() {
            try {
                var query = buildReportQuery()
                if (!reportSubmitBtn) return

                reportSubmitBtn.disabled = true
                reportSubmitBtn.textContent = 'Preparing report...'
                setReportFeedback('Generating report preview...', 'info')

                fetchWithAuth('/api/transactions/report/print' + query + '&embed=1', {
                    headers: { 'Accept': 'text/html' }
                })
                .then(function (response) {
                    return response.text().then(function (html) {
                        return { ok: response.ok, status: response.status, html: html }
                    })
                })
                .then(function (result) {
                    if (!result.ok) {
                        if (result.status === 403) throw new Error('You are not allowed to generate this report.')
                        throw new Error('Failed to generate transaction report.')
                    }

                    if (!reportPreviewFrame) throw new Error('Report preview is unavailable.')

                    reportPreviewLoaded = false
                    reportPreviewFrame.srcdoc = result.html
                    setReportModalMode('preview')
                    setReportFeedback('', '')
                })
                .catch(function (error) {
                    setReportFeedback(error && error.message ? error.message : 'Failed to generate transaction report.', 'error')
                })
                .finally(function () {
                    if (reportSubmitBtn) {
                        reportSubmitBtn.disabled = false
                        reportSubmitBtn.textContent = 'Generate Report'
                    }
                })
            } catch (error) {
                setReportFeedback(error && error.message ? error.message : 'Please review the report dates.', 'error')
                if (reportSubmitBtn) {
                    reportSubmitBtn.disabled = false
                    reportSubmitBtn.textContent = 'Generate Report'
                }
            }
        }

        function printPreviewReport() {
            if (!reportPreviewFrame || !reportPreviewFrame.contentWindow || !reportPreviewLoaded) {
                return
            }

            var origTitle = document.title
            var mode = reportType ? reportType.value : 'date'
            var dateLabel
            if (mode === 'range') {
                var start = reportStartDate ? reportStartDate.value : ''
                var end = reportEndDate ? reportEndDate.value : ''
                dateLabel = start === end ? start : start + ' - ' + end
            } else {
                dateLabel = reportDate ? reportDate.value : ''
            }
            document.title = 'OPOL MHO - Report ' + (dateLabel || '')

            reportPreviewFrame.contentWindow.focus()
            reportPreviewFrame.contentWindow.print()

            setTimeout(function () {
                document.title = origTitle
            }, 100)
        }

        var defaultDate = todayIsoDate()
        if (reportDate) reportDate.value = defaultDate
        if (reportStartDate) reportStartDate.value = defaultDate
        if (reportEndDate) reportEndDate.value = defaultDate
        if (reportPreviewFrame) {
            reportPreviewFrame.addEventListener('load', function () {
                reportPreviewLoaded = true
            })
        }

        if (txnSearch) txnSearch.addEventListener('input', filterTransactions)
        if (txnServiceFilter) txnServiceFilter.addEventListener('change', filterTransactions)
        if (reportType) reportType.addEventListener('change', syncReportInputs)

        if (genReportBtn) {
            genReportBtn.addEventListener('click', function () {
                openReportModal()
            })
        }

        if (reportModalCloseBtn) reportModalCloseBtn.addEventListener('click', closeReportModal)
        if (reportCancelBtn) reportCancelBtn.addEventListener('click', closeReportModal)
        if (reportSubmitBtn) reportSubmitBtn.addEventListener('click', openPrintableReport)
        if (reportResetBtn) reportResetBtn.addEventListener('click', function () { resetReportModal(true) })
        if (reportPreviewCloseBtn) reportPreviewCloseBtn.addEventListener('click', closeReportModal)
        if (reportPrintBtn) reportPrintBtn.addEventListener('click', printPreviewReport)
        if (reportModal) {
            reportModal.addEventListener('click', function (event) {
                if (event.target === reportModal) closeReportModal()
            })
        }
        if (!window.__adminReportKeydownBound) {
            window.__adminReportKeydownBound = true
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && reportModal && !reportModal.classList.contains('hidden')) {
                    closeReportModal()
                }
            })
        }

        // ── Report summary (fresh JSON on every shell show; replaces skeletons) ──
        var reportPeriodFrom = document.getElementById('adminReportPeriodFrom')
        var reportPeriodTo = document.getElementById('adminReportPeriodTo')
        var reportPeriodApply = document.getElementById('adminReportPeriodApply')
        var reportPeriodClear = document.getElementById('adminReportPeriodClear')

        function reportPeriodLabel(from, to) {
            if (from && to) {
                if (from === to) return '(' + from + ')'
                return '(' + from + ' to ' + to + ')'
            }
            return '(today)'
        }

        function loadReportSummary() {
            if (typeof window.fetchDashboardData !== 'function') return
            var from = reportPeriodFrom ? reportPeriodFrom.value : ''
            var to = reportPeriodTo ? reportPeriodTo.value : ''
            var params = {}
            if (from) params.report_start_date = from
            if (to) params.report_end_date = to
            window.fetchDashboardData('reports', params).then(function (body) {
                if (!body || !body.ok || !body.data || !body.data.metrics) return
                var m = body.data.metrics
                function setVal(id, text) {
                    var el = document.getElementById(id)
                    if (el) el.textContent = text
                }
                function num(n) { return Number(n || 0).toLocaleString('en-US') }
                function money(n) { return '₱' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }
                setVal('adminReportIncomePeriodLabel', reportPeriodLabel(from, to))
                setVal('adminReportApptPeriodLabel', reportPeriodLabel(from, to))
                // Income figures for the period.
                setVal('adminMetricRevenueToday', money(m.revenue))
                setVal('adminMetricGrossToday', money(m.gross))
                setVal('adminMetricDiscountToday', money(m.discount))
                setVal('adminMetricRevenueMonth', num(m.appointmentTotal))
                setVal('adminMetricDiscountMonth', num(m.appointmentCompleted))
                setVal('adminMetricApptNoShow', num(m.appointmentNoShow))
                setVal('adminMetricApptCancelled', num(m.appointmentCancelled))
            }).catch(function () {})
        }

        function applyGlobalReportPeriod(from, to) {
            if (reportPeriodFrom) reportPeriodFrom.value = from || ''
            if (reportPeriodTo) reportPeriodTo.value = to || ''
            loadReportSummary()
            loadTodaysTransactions(1)
            loadAdminTreasuryRecords(1)
        }

        if (reportPeriodApply) {
            reportPeriodApply.addEventListener('click', function () {
                applyGlobalReportPeriod(reportPeriodFrom ? reportPeriodFrom.value : '', reportPeriodTo ? reportPeriodTo.value : '')
            })
        }
        if (reportPeriodClear) {
            reportPeriodClear.addEventListener('click', function () {
                applyGlobalReportPeriod('', '')
            })
        }

        function isoOf(d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) }
        document.querySelectorAll('.admin-report-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var kind = btn.getAttribute('data-preset')
                var now = new Date()
                var from = ''
                var to = isoOf(now)
                if (kind === '7d') {
                    var past = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6)
                    from = isoOf(past)
                } else if (kind === 'month') {
                    from = isoOf(new Date(now.getFullYear(), now.getMonth(), 1))
                } else if (kind === 'year') {
                    from = isoOf(new Date(now.getFullYear(), 0, 1))
                }
                if (from) applyGlobalReportPeriod(from, to)
            })
        })

        // ── Income chart: Years / Months / Days drill-down ──
        var INCOME_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
        var INCOME_MONTHS_S = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
        var INCOME_GREEN = '#16a34a'
        var incomeChartEl = document.getElementById('adminIncomeChart')
        var incomeCaptionEl = document.getElementById('adminIncomeChartCaption')
        var incomeBackBtn = document.getElementById('adminIncomeChartBackToMonths')
        var incomeYearBtn = document.getElementById('adminIncomeChartSeeYear')

        function incomeEsc(s) {
            return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;')
        }
        function incomeNiceAxis(maxValue, targetTicks) {
            var max = Math.max(1, Math.ceil(maxValue))
            var steps = [1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000, 2500, 5000, 10000, 20000, 25000, 50000, 100000, 200000, 250000, 500000]
            var raw = max / Math.max(1, targetTicks)
            var step = steps[steps.length - 1]
            for (var i = 0; i < steps.length; i++) { if (steps[i] >= raw) { step = steps[i]; break } }
            return { step: step, top: Math.ceil(max / step) * step }
        }
        function incomeCompactMoney(v) {
            var n = Number(v || 0)
            if (n >= 1000000) return '₱' + (n / 1000000).toFixed(n % 1000000 === 0 ? 0 : 1) + 'M'
            if (n >= 1000) return '₱' + (n / 1000).toFixed(n % 1000 === 0 ? 0 : 1) + 'k'
            return '₱' + n.toLocaleString('en-US')
        }
        function incomeFullMoney(v) {
            return '₱' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        }
        function incomeLabelIndexes(count, target) {
            var out = [], stride = Math.max(1, Math.ceil(count / Math.max(1, target)))
            for (var i = count - 1; i >= 0; i -= stride) out.unshift(i)
            return out
        }
        function incomeShortLabel(label, type) {
            if (type === 'year') return String(label || '')
            var m = /^(\d{4})-(\d{2})/.exec(String(label || ''))
            if (m) return INCOME_MONTHS_S[parseInt(m[2], 10) - 1] + " '" + m[1].slice(2)
            var d = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(label || ''))
            if (d) return INCOME_MONTHS_S[parseInt(d[2], 10) - 1] + ' ' + parseInt(d[3], 10)
            return String(label || '')
        }
        function incomeLongLabel(label, type) {
            if (type === 'year') return 'Year ' + String(label || '')
            var m = /^(\d{4})-(\d{2})/.exec(String(label || ''))
            if (m) return INCOME_MONTHS[parseInt(m[2], 10) - 1] + ' ' + m[1]
            var d = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(label || ''))
            if (d) return INCOME_MONTHS[parseInt(d[2], 10) - 1] + ' ' + parseInt(d[3], 10) + ', ' + d[1]
            return String(label || '')
        }

        function renderIncomeBarChart(container, labels, values, type, onClick) {
            if (!container) return
            labels = labels || []
            values = (values || []).map(function (v) { var n = parseFloat(v); return isFinite(n) ? n : 0 })
            if (!values.length) {
                container.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.78rem] text-slate-500">No income data available for this view.</div>'
                return
            }
            var w = Math.max(720, values.length * 74), h = 250
            var padL = 52, padR = 16, padT = 16, padB = 32
            var innerW = w - padL - padR, innerH = h - padT - padB
            var baseY = padT + innerH

            var maxVal = 0
            values.forEach(function (v) { if (v > maxVal) maxVal = v })
            var axis = incomeNiceAxis(maxVal, 4)
            var top = axis.top
            function yFor(v) { return padT + (innerH - (v / top) * innerH) }

            var parts = []
            var slot = innerW / values.length
            var barW = Math.min(38, Math.max(4, slot * 0.62))
            var tickCount = Math.max(1, Math.round(top / axis.step))
            for (var t = 0; t <= tickCount; t++) {
                var tv = t * axis.step
                var ty = yFor(tv)
                parts.push('<line x1="' + padL + '" y1="' + ty.toFixed(2) + '" x2="' + (w - padR) + '" y2="' + ty.toFixed(2) + '" stroke="#e2e8f0" stroke-dasharray="' + (t === 0 ? '0' : '4 4') + '" />')
                parts.push('<text x="' + (padL - 8) + '" y="' + (ty + 4).toFixed(2) + '" text-anchor="end" font-size="11" fill="#64748b">' + incomeCompactMoney(tv) + '</text>')
            }
            incomeLabelIndexes(values.length, values.length > 14 ? 10 : 7).forEach(function (idx) {
                parts.push('<text x="' + (padL + idx * slot + slot / 2).toFixed(2) + '" y="' + (baseY + 19) + '" text-anchor="middle" font-size="11" fill="#64748b">' + incomeEsc(incomeShortLabel(labels[idx], type)) + '</text>')
            })
            values.forEach(function (v, idx) {
                var barH = (v / top) * innerH
                if (barH <= 0) return
                var x = padL + idx * slot + (slot - barW) / 2
                parts.push('<rect x="' + x.toFixed(2) + '" y="' + yFor(v).toFixed(2) + '" width="' + barW.toFixed(2) + '" height="' + barH.toFixed(2) + '" rx="6" fill="' + INCOME_GREEN + '" opacity="0.85" />')
            })
            if (maxVal <= 0) {
                parts.push('<text x="' + (padL + innerW / 2).toFixed(2) + '" y="' + (padT + innerH / 2).toFixed(2) + '" text-anchor="middle" font-size="12" fill="#64748b">No paid transactions in this range.</text>')
            }
            values.forEach(function (v, idx) {
                parts.push('<rect class="admin-income-bar-band" x="' + (padL + idx * slot).toFixed(2) + '" y="' + padT + '" width="' + slot.toFixed(2) + '" height="' + innerH +
                    '" fill="transparent" data-idx="' + idx + '" data-label="' + incomeEsc(incomeLongLabel(labels[idx], type)) + '" data-tip="' + incomeFullMoney(v) + '" />')
            })
            container.innerHTML =
                '<svg viewBox="0 0 ' + w + ' ' + h + '" style="height:100%;width:' + w + 'px;display:block" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Bar chart of income">' +
                    '<style>.admin-income-bar-band{cursor:pointer}.admin-income-bar-band:hover{fill:rgba(22,163,74,0.07)}</style>' +
                    parts.join('') + '</svg>'

            var tip = document.getElementById('adminIncomeChartTip')
            if (!tip) {
                tip = document.createElement('div')
                tip.id = 'adminIncomeChartTip'
                tip.style.cssText = 'position:absolute;display:none;pointer-events:none;z-index:20;background:#16a34a;color:#fff;border-radius:10px;padding:6px 10px;font-size:0.72rem;line-height:1.35;font-weight:600;white-space:nowrap;box-shadow:0 10px 30px rgba(22,163,74,0.35)'
                container.appendChild(tip)
            }
            container.onmouseover = function (e) {
                var band = (e.target && e.target.closest) ? e.target.closest('.admin-income-bar-band') : null
                if (!band) return
                tip.innerHTML = '<div style="opacity:0.8;font-weight:500">' + band.getAttribute('data-label') + '</div><div>' + band.getAttribute('data-tip') + '</div>'
                tip.style.display = 'block'
                var cr = container.getBoundingClientRect()
                tip.style.left = Math.max(4, Math.min(e.clientX - cr.left - tip.offsetWidth / 2, cr.width - tip.offsetWidth - 4)) + 'px'
                tip.style.top = Math.max(4, e.clientY - cr.top - tip.offsetHeight - 10) + 'px'
            }
            container.onmousemove = function (e) {
                if (tip.style.display !== 'block') return
                var cr = container.getBoundingClientRect()
                tip.style.left = Math.max(4, Math.min(e.clientX - cr.left - tip.offsetWidth / 2, cr.width - tip.offsetWidth - 4)) + 'px'
                tip.style.top = Math.max(4, e.clientY - cr.top - tip.offsetHeight - 10) + 'px'
            }
            container.onmouseout = function (e) { tip.style.display = 'none' }
            container.onclick = function (e) {
                var band = (e.target && e.target.closest) ? e.target.closest('.admin-income-bar-band') : null
                if (!band || !container.contains(band)) return
                if (onClick) onClick(parseInt(band.getAttribute('data-idx'), 10), labels[parseInt(band.getAttribute('data-idx'), 10)])
            }
        }

        function fetchIncomeChart(params, render) {
            if (typeof window.fetchDashboardData !== 'function') return
            window.fetchDashboardData('chart', params).then(function (res) {
                if (res && res.data && res.data.labels) render(res.data.labels, res.data.values)
                else if (incomeChartEl) incomeChartEl.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.78rem] text-slate-500">Could not load this chart.</div>'
            }).catch(function () {
                if (incomeChartEl) incomeChartEl.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.78rem] text-slate-500">Could not load this chart.</div>'
            })
        }

        function incomeMonthRange(month) {
            var m = /^(\d{4})-(\d{2})$/.exec(String(month || ''))
            if (!m) return null
            var y = parseInt(m[1], 10), mo = parseInt(m[2], 10)
            var lastDay = new Date(y, mo, 0).getDate()
            return { from: y + '-' + pad2(mo) + '-01', to: y + '-' + pad2(mo) + '-' + pad2(lastDay) }
        }
        var incomeChartYear = String(new Date().getFullYear())
        function incomeShowBtn(el) {
            if (!el) return
            el.classList.remove('hidden')
            el.classList.add('inline-flex')
        }
        function incomeHideBtn(el) {
            if (!el) return
            el.classList.add('hidden')
            el.classList.remove('inline-flex')
        }
        function incomeChartMonths(year) {
            incomeChartYear = String(year || new Date().getFullYear())
            fetchIncomeChart({ chart_type: 'revenueByMonth', chart_year: incomeChartYear }, function (labels, values) {
                if (incomeCaptionEl) incomeCaptionEl.textContent = 'Months (' + incomeChartYear + ')'
                incomeHideBtn(incomeBackBtn)
                incomeShowBtn(incomeYearBtn)
                renderIncomeBarChart(incomeChartEl, labels, values, 'month', function (idx, label) {
                    var range = incomeMonthRange(label)
                    if (!range) return
                    applyGlobalReportPeriod(range.from, range.to)
                    incomeChartDays(String(label || '').slice(0, 7))
                })
            })
        }
        function incomeChartDays(month) {
            fetchIncomeChart({ chart_type: 'revenueByDay', chart_month: month }, function (labels, values) {
                var mCap = incomeLongLabel(month, 'month')
                if (incomeCaptionEl) incomeCaptionEl.textContent = 'Days (' + mCap + ')'
                incomeShowBtn(incomeBackBtn)
                incomeShowBtn(incomeYearBtn)
                renderIncomeBarChart(incomeChartEl, labels, values, 'day', function (idx, label) {
                    applyGlobalReportPeriod(label, label)
                })
            })
        }
        function incomeChartYears() {
            fetchIncomeChart({ chart_type: 'revenueByYear' }, function (labels, values) {
                if (incomeCaptionEl) incomeCaptionEl.textContent = 'Years'
                incomeShowBtn(incomeBackBtn)
                incomeHideBtn(incomeYearBtn)
                renderIncomeBarChart(incomeChartEl, labels, values, 'year', function (idx, label) {
                    var y = String(label || '')
                    applyGlobalReportPeriod(y + '-01-01', y + '-12-31')
                    incomeChartMonths(y)
                })
            })
        }

        if (incomeYearBtn) incomeYearBtn.addEventListener('click', incomeChartYears)
        if (incomeBackBtn) incomeBackBtn.addEventListener('click', function () { incomeChartMonths(incomeChartYear) })
        incomeChartMonths(incomeChartYear)

        loadServices()
        loadTodaysTransactions()
        loadReportSummary()

        var txnRefreshBtn = document.getElementById('adminTxnTodayRefreshBtn')
        if (txnRefreshBtn) {
            txnRefreshBtn.addEventListener('click', function () { loadTodaysTransactions() })
        }

        if (txnToggle) {
            txnToggle.addEventListener('click', function () {
                showTodayOnly = !showTodayOnly
                txnToggle.textContent = showTodayOnly ? 'Show all records' : 'Show today only'
                txnToggle.className = showTodayOnly ? TOGGLE_ON : TOGGLE_OFF
                loadTodaysTransactions()
            })
        }

        function txnDateRangeChanged() {
            loadTodaysTransactions(1)
        }
        if (reportPeriodFrom) reportPeriodFrom.addEventListener('change', txnDateRangeChanged)
        if (reportPeriodTo) reportPeriodTo.addEventListener('change', txnDateRangeChanged)

        // ══ Transaction row actions (admin) ══
        var txDetailsModal = document.getElementById('adminTxnDetailsModal')
        var txDetailsClose = document.getElementById('adminTxnDetailsClose')
        var txDetailsBody = document.getElementById('adminTxnDetailsBody')
        var txDetailsOverrideBtn = document.getElementById('adminTxnDetailsOverrideBtn')
        var txDetailsPrintBtn = document.getElementById('adminTxnDetailsPrintBtn')
        var txOverrideModal = document.getElementById('adminTxnOverrideModal')
        var txOverrideClose = document.getElementById('adminTxnOverrideClose')
        var txOverrideCancel = document.getElementById('adminTxnOverrideCancel')
        var txOverrideSave = document.getElementById('adminTxnOverrideSave')
        var txOverrideSpinner = document.getElementById('adminTxnOverrideSpinner')
        var txOverrideError = document.getElementById('adminTxnOverrideError')
        var txOverrideMeta = document.getElementById('adminTxnOverrideMeta')
        var txOverrideAmount = document.getElementById('adminTxnOverrideAmount')
        var txOverrideDiscountAmount = document.getElementById('adminTxnOverrideDiscountAmount')
        var txOverrideDiscountType = document.getElementById('adminTxnOverrideDiscountType')
        var txOverridePaymentMode = document.getElementById('adminTxnOverridePaymentMode')
        var txOverridePaymentStatus = document.getElementById('adminTxnOverridePaymentStatus')
        var txOverrideReference = document.getElementById('adminTxnOverrideReference')
        var txOverrideDatetime = document.getElementById('adminTxnOverrideDatetime')
        var txPreviewModal = document.getElementById('adminTxnPreviewModal')
        var txPreviewClose = document.getElementById('adminTxnPreviewClose')
        var txPreviewCloseBtn = document.getElementById('adminTxnPreviewCloseBtn')
        var txPreviewPrintBtn = document.getElementById('adminTxnPreviewPrintBtn')
        var txPreviewFrame = document.getElementById('adminTxnPreviewFrame')

        var txDetailsId = null
        var txCurrent = null

        function txMoney(v) {
            var n = Number(v || 0)
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        }

        function txEsc(str) {
            if (str === null || str === undefined) return ''
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;')
        }

        function txPersonName(u) {
            if (!u) return '-'
            var name = [u.firstname, u.middlename, u.lastname].filter(function (x) { return x && String(x).trim() !== '' }).join(' ').trim()
            return name || '-'
        }

        var txnRoleLabels = { receptionist: 'Receptionist', doctor: 'Doctor', triage_staff: 'Triage Staff', laboratory_personnel: 'Lab Personnel', admin: 'Admin' }

        function txnProcessedByLabel(tx) {
            var staff = tx && tx.processed_by_user ? tx.processed_by_user : null
            if (!staff || staff.user_id == null) return '-'
            var name = txPersonName(staff)
            var role = txnRoleLabels[String(staff.role || '').toLowerCase()] || String(staff.role || '')
            return role ? name + ' (' + role + ')' : name
        }

        function txnProcessedByCell(tx) {
            var staff = tx && tx.processed_by_user ? tx.processed_by_user : null
            if (!staff || staff.user_id == null) return '-'
            return '<button type="button" class="admin-txn-processed-by text-left text-[0.78rem] font-semibold text-green-700 hover:text-green-800 hover:underline" data-processed-by="' + txEsc(JSON.stringify(staff)) + '">' + txEsc(txPersonName(staff)) + '</button>'
        }

        function txLocalInputValue(v) {
            if (!v) return ''
            var d = new Date(v)
            if (isNaN(d.getTime())) return ''
            return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) + 'T' + pad2(d.getHours()) + ':' + pad2(d.getMinutes())
        }

        if (txnBody) txnBody.addEventListener('click', function (e) {
            var processedByBtn = e.target.closest ? e.target.closest('.admin-txn-processed-by') : null
            if (processedByBtn) {
                var staff = null
                try { staff = JSON.parse(processedByBtn.getAttribute('data-processed-by') || 'null') } catch (err) { staff = null }
                if (staff && typeof window.openUserProfilePage === 'function') {
                    window.openUserProfilePage(staff.role || 'receptionist', staff)
                }
                return
            }
            var menuToggle = e.target.closest ? e.target.closest('[data-row-menu-toggle]') : null
            if (menuToggle) { toggleRowMenu(menuToggle); return }
            var btn = e.target.closest ? e.target.closest('.admin-row-details, .admin-row-print, .admin-row-override') : null
            if (!btn) return
            closeAllRowMenus()
            var id = btn.getAttribute('data-transaction-id')
            if (btn.classList.contains('admin-row-details')) openAdminTxnDetails(id)
            else if (btn.classList.contains('admin-row-print')) printAdminTxnReceipt(id)
            else if (btn.classList.contains('admin-row-override')) openAdminTxnOverride(id)
        })

        function openAdminTxnDetails(id) {
            if (!id) return
            txDetailsId = id
            txDetailsBody.innerHTML = '<p class="text-sm text-slate-400 py-6 text-center">Loading details…</p>'
            txDetailsModal.classList.remove('hidden')
            txDetailsModal.classList.add('flex')
            fetchWithAuth('/api/transactions/' + encodeURIComponent(id), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (!res.ok || !res.data) {
                        txDetailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Failed to load transaction details.</p>'
                        return
                    }
                    renderAdminTxnDetail(res.data)
                })
                .catch(function () {
                    txDetailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Network error while loading details.</p>'
                })
        }

        function renderAdminTxnDetail(tx) {
            var appt = tx.appointment || null
            var gross = Number(tx.amount || 0)
            var disc = Number(tx.discount_amount || 0)
            var net = Math.max(0, gross - disc)
            var paid = Number(tx.money_paid || 0)
            var change = Number(tx.money_change || 0)
            var svcs = appt && Array.isArray(appt.services) ? appt.services : []
            var servicesHtml = svcs.length
                ? '<div class="px-4 py-2.5"><div class="text-xs text-slate-500 mb-1.5">Services</div><div class="space-y-1">' +
                    svcs.map(function (s) {
                        return '<div class="flex items-start justify-between gap-3 text-[0.8rem]"><span class="min-w-0 break-words text-slate-700">' + txEsc(s.service_name) + '</span><span class="shrink-0 font-semibold text-slate-900 tabular-nums">\u20B1' + txMoney(s.price) + '</span></div>'
                    }).join('') +
                '</div></div>'
                : detailRow('Services', '-')
            txDetailsBody.innerHTML =
                '<div class="rounded-xl border border-slate-200 divide-y divide-line">' +
                    detailRow('Transaction #', txEsc(tx.transaction_id)) +
                    detailRow('Patient', txEsc(txPersonName(appt ? appt.patient : null))) +
                    detailRow('Doctor', txEsc(txPersonName(appt ? appt.doctor : null))) +
                    servicesHtml +
                    detailRow('Gross amount', '\u20B1' + txMoney(gross)) +
                    detailRow('Discount type', txEsc(tx.discount_type || 'none')) +
                    detailRow('Discount amount', '\u20B1' + txMoney(disc)) +
                    detailRow('Net amount', '\u20B1' + txMoney(net)) +
                    detailRow('Payment mode', txEsc(String(tx.payment_mode || 'cash').toUpperCase())) +
                    detailRow('Status', statusHtml(tx.payment_status)) +
                    detailRow('Reference #', txEsc(tx.reference_number || '-')) +
                    detailRow('Paid', '\u20B1' + txMoney(paid)) +
                    detailRow('Change', '\u20B1' + txMoney(change)) +
                    detailRow('Transaction date', txEsc(formatDate(tx.transaction_datetime))) +
                    detailRow('Processed by', txEsc(txnProcessedByLabel(tx))) +
                '</div>'
        }

        function closeAdminTxnDetails() {
            txDetailsModal.classList.add('hidden')
            txDetailsModal.classList.remove('flex')
        }

        if (txDetailsClose) txDetailsClose.addEventListener('click', closeAdminTxnDetails)
        if (txDetailsModal) txDetailsModal.addEventListener('click', function (e) { if (e.target === txDetailsModal) closeAdminTxnDetails() })
        if (txDetailsPrintBtn) txDetailsPrintBtn.addEventListener('click', function () { if (txDetailsId) printAdminTxnReceipt(txDetailsId) })
        if (txDetailsOverrideBtn) txDetailsOverrideBtn.addEventListener('click', function () { if (txDetailsId) openAdminTxnOverride(txDetailsId) })

        function printAdminTxnReceipt(id) {
            if (!id) return
            fetchWithAuth('/api/transactions/' + encodeURIComponent(id) + '/print?embed=1', {
                headers: { 'Accept': 'text/html' }
            })
            .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
            .then(function (res) {
                if (!res.ok || !res.html) { setReportFeedback('Failed to load the payment receipt.', 'error'); return }
                if (txPreviewFrame) txPreviewFrame.srcdoc = res.html
                if (txPreviewModal) {
                    txPreviewModal.classList.remove('hidden')
                }
            })
            .catch(function () { setReportFeedback('Network error while loading the payment receipt.', 'error') })
        }

        function closeAdminTxnPreview() {
            if (txPreviewFrame) txPreviewFrame.srcdoc = ''
            if (txPreviewModal) {
                txPreviewModal.classList.add('hidden')
            }
        }

        if (txPreviewClose) txPreviewClose.addEventListener('click', closeAdminTxnPreview)
        if (txPreviewCloseBtn) txPreviewCloseBtn.addEventListener('click', closeAdminTxnPreview)
        if (txPreviewModal) txPreviewModal.addEventListener('click', function (e) { if (e.target === txPreviewModal) closeAdminTxnPreview() })
        if (txPreviewPrintBtn) txPreviewPrintBtn.addEventListener('click', function () {
            if (txPreviewFrame && txPreviewFrame.contentWindow) {
                try {
                    txPreviewFrame.contentWindow.focus()
                    txPreviewFrame.contentWindow.print()
                } catch (e) { setReportFeedback('Receipt loaded. Use the print dialog to print it.', 'info') }
            }
        })

        function openAdminTxnOverride(id) {
            if (!id) return
            txOverrideError.classList.add('hidden')
            txOverrideError.textContent = ''
            txOverrideModal.classList.remove('hidden')
            txOverrideModal.classList.add('flex')
            txOverrideMeta.textContent = 'Loading transaction…'
            txOverrideAmount.value = ''
            txOverrideDiscountAmount.value = ''
            txOverrideDiscountType.value = 'none'
            txOverridePaymentMode.value = 'cash'
            txOverridePaymentStatus.value = 'pending'
            txOverrideReference.value = ''
            txOverrideDatetime.value = ''
            fetchWithAuth('/api/transactions/' + encodeURIComponent(id), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (!res.ok || !res.data) {
                        txOverrideMeta.textContent = 'Failed to load the transaction.'
                        return
                    }
                    txCurrent = res.data
                    var cur = txCurrent
                    var appt = cur.appointment || null
                    txOverrideMeta.textContent = 'Txn #' + cur.transaction_id + ' - ' + txPersonName(appt ? appt.patient : null) + ' · recorded ' + formatDate(cur.transaction_datetime) + '.'
                    txOverrideAmount.value = cur.amount != null ? cur.amount : ''
                    txOverrideDiscountAmount.value = cur.discount_amount != null ? cur.discount_amount : ''
                    txOverrideDiscountType.value = cur.discount_type || 'none'
                    txOverridePaymentMode.value = cur.payment_mode || 'cash'
                    txOverridePaymentStatus.value = cur.payment_status || 'pending'
                    txOverrideReference.value = cur.reference_number || ''
                    txOverrideDatetime.value = txLocalInputValue(cur.transaction_datetime)
                })
                .catch(function () { txOverrideMeta.textContent = 'Network error while loading the transaction.' })
        }

        function closeAdminTxnOverride() {
            txOverrideModal.classList.add('hidden')
            txOverrideModal.classList.remove('flex')
            txCurrent = null
        }

        if (txOverrideClose) txOverrideClose.addEventListener('click', closeAdminTxnOverride)
        if (txOverrideCancel) txOverrideCancel.addEventListener('click', closeAdminTxnOverride)
        if (txOverrideModal) txOverrideModal.addEventListener('click', function (e) { if (e.target === txOverrideModal) closeAdminTxnOverride() })

        if (txOverrideSave) txOverrideSave.addEventListener('click', function () {
            txOverrideError.classList.add('hidden')
            txOverrideError.textContent = ''
            if (!txCurrent) return

            var payload = {
                discount_type: txOverrideDiscountType.value,
                payment_mode: txOverridePaymentMode.value,
                payment_status: txOverridePaymentStatus.value,
                reference_number: txOverrideReference.value === '' ? null : String(txOverrideReference.value).trim(),
                transaction_datetime: txOverrideDatetime.value === '' ? null : txOverrideDatetime.value
            }
            if (txOverrideAmount.value !== '' && !isNaN(Number(txOverrideAmount.value))) {
                payload.amount = Number(txOverrideAmount.value)
            }
            if (txOverrideDiscountAmount.value !== '' && !isNaN(Number(txOverrideDiscountAmount.value))) {
                payload.discount_amount = Number(txOverrideDiscountAmount.value)
            }

            txOverrideSave.disabled = true
            txOverrideSpinner.classList.remove('hidden')

            fetchWithAuth('/api/transactions/' + encodeURIComponent(txCurrent.transaction_id), {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
            .then(function (res) {
                txOverrideSave.disabled = false
                txOverrideSpinner.classList.add('hidden')
                if (!res.ok || !res.data) {
                    var msg = (res.data && res.data.message) ? String(res.data.message) : 'Failed to save the override.'
                    txOverrideError.textContent = msg
                    txOverrideError.classList.remove('hidden')
                    return
                }
                closeAdminTxnOverride()
                setReportFeedback('Transaction override saved.', 'success')
                if (txDetailsId) openAdminTxnDetails(txDetailsId)
                loadTodaysTransactions()
            })
            .catch(function () {
                txOverrideSave.disabled = false
                txOverrideSpinner.classList.add('hidden')
                txOverrideError.textContent = 'Network error while saving the override.'
                txOverrideError.classList.remove('hidden')
            })
        })

        // ══ Treasury Records tab (admin) ══
        var trTabTransactions = document.getElementById('adminTxnTabTransactions')
        var trTabTreasury = document.getElementById('adminTxnTabTreasury')
        var trPanelTransactions = document.getElementById('adminTxnPanelTransactions')
        var trPanelTreasury = document.getElementById('adminTxnPanelTreasury')
        var trBody = document.getElementById('adminTreasuryBody')
        var trPagination = document.getElementById('adminTreasuryPagination')
        var trCount = document.getElementById('adminTreasuryCount')
        var trRefreshBtn = document.getElementById('adminTreasuryRefreshBtn')
        var trDetailsModal = document.getElementById('adminTreasuryDetailsModal')
        var trDetailsClose = document.getElementById('adminTreasuryDetailsClose')
        var trDetailsBody = document.getElementById('adminTreasuryDetailsBody')
        var trDetailsOverrideBtn = document.getElementById('adminTreasuryDetailsOverrideBtn')
        var trDetailsPrintBtn = document.getElementById('adminTreasuryDetailsPrintBtn')
        var trOverrideModal = document.getElementById('adminTreasuryOverrideModal')
        var trOverrideClose = document.getElementById('adminTreasuryOverrideClose')
        var trOverrideCancel = document.getElementById('adminTreasuryOverrideCancel')
        var trOverrideSave = document.getElementById('adminTreasuryOverrideSave')
        var trOverrideSpinner = document.getElementById('adminTreasuryOverrideSpinner')
        var trOverrideError = document.getElementById('adminTreasuryOverrideError')
        var trOverrideMeta = document.getElementById('adminTreasuryOverrideMeta')
        var trOverridePatients = document.getElementById('adminTreasuryOverridePatients')
        var trOverrideServices = document.getElementById('adminTreasuryOverrideServices')
        var trOverrideIncome = document.getElementById('adminTreasuryOverrideIncome')
        var trOverrideCash = document.getElementById('adminTreasuryOverrideCash')
        var trOverrideNotes = document.getElementById('adminTreasuryOverrideNotes')
        var trOverrideInvalidateBtn = document.getElementById('adminTreasuryOverrideInvalidateBtn')
        var trInvalidateConfirmModal = document.getElementById('adminTreasuryInvalidateConfirmModal')
        var trInvalidateConfirmClose = document.getElementById('adminTreasuryInvalidateConfirmClose')
        var trInvalidateConfirmCancel = document.getElementById('adminTreasuryInvalidateConfirmCancel')
        var trInvalidateConfirmSave = document.getElementById('adminTreasuryInvalidateConfirmSave')
        var trInvalidateConfirmSpinner = document.getElementById('adminTreasuryInvalidateConfirmSpinner')
        var trInvalidateConfirmMessage = document.getElementById('adminTreasuryInvalidateConfirmMessage')
        var trPreviewModal = document.getElementById('adminTreasuryPreviewModal')
        var trPreviewClose = document.getElementById('adminTreasuryPreviewClose')
        var trPreviewCloseBtn = document.getElementById('adminTreasuryPreviewCloseBtn')
        var trPreviewPrintBtn = document.getElementById('adminTreasuryPreviewPrintBtn')
        var trPreviewFrame = document.getElementById('adminTreasuryPreviewFrame')

        var trPage = 1
        var trLastPage = 1
        var trTotal = 0
        var trPerPage = 10
        var trCurrent = null
        var trDetailsId = null

        function trMoney(v) {
            var n = Number(v || 0)
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        }

        function trEsc(str) {
            if (str === null || str === undefined) return ''
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;')
        }

        function trUserName(u, fallback) {
            if (!u) return fallback || 'Unknown'
            var name = [u.firstname, u.middlename, u.lastname].filter(function (x) { return x && String(x).trim() !== '' }).join(' ').trim()
            if (name) return name
            return u.email || fallback || 'Unknown'
        }

        function trFmtTime(v) {
            if (!v) return ''
            if (typeof window.mhoFormatTime === 'function') return window.mhoFormatTime(v)
            var d = new Date(v)
            return !isNaN(d.getTime()) ? d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : ''
        }

        function trFmtDateTime(v) {
            if (!v) return '-'
            if (typeof window.mhoFormatDateTime === 'function') return window.mhoFormatDateTime(v)
            var d = new Date(v)
            return !isNaN(d.getTime()) ? d.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }) : String(v)
        }

        function trStatusBadge(status) {
            var s = String(status || '').toLowerCase()
            var base = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap '
            if (s === 'matched') return '<span class="' + base + 'border-green-100 bg-green-50 text-green-700"><span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>Matched</span>'
            if (s === 'invalidated') return '<span class="' + base + 'border-amber-200 bg-amber-50 text-amber-700"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Invalidated</span>'
            return '<span class="' + base + 'border-rose-100 bg-rose-50 text-rose-700"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Mismatched</span>'
        }

        function switchAdminTxnTab(tab) {
            var isTx = tab === 'transactions'
            trTabTransactions.className = isTx ? TAB_ON : TAB_OFF
            trTabTreasury.className = isTx ? TAB_OFF : TAB_ON
            trTabTransactions.setAttribute('aria-selected', isTx ? 'true' : 'false')
            trTabTreasury.setAttribute('aria-selected', isTx ? 'false' : 'true')
            trTabTransactions.setAttribute('tabindex', isTx ? '0' : '-1')
            trTabTreasury.setAttribute('tabindex', isTx ? '-1' : '0')
            trPanelTransactions.classList.toggle('hidden', !isTx)
            trPanelTreasury.classList.toggle('hidden', isTx)
            if (!isTx) {
                trPage = 1
                loadAdminTreasuryRecords(1)
            }
        }

        if (trTabTransactions) trTabTransactions.addEventListener('click', function () { switchAdminTxnTab('transactions') })
        if (trTabTreasury) trTabTreasury.addEventListener('click', function () { switchAdminTxnTab('treasury') })

        function loadAdminTreasuryRecords(page) {
            if (!trBody) return
            page = page || trPage
            trBody.innerHTML = treasurySkeletonRows()
            var q = 'per_page=10&page=' + page
            if (reportPeriodFrom && reportPeriodFrom.value) q += '&start_date=' + encodeURIComponent(reportPeriodFrom.value)
            if (reportPeriodTo && reportPeriodTo.value) q += '&end_date=' + encodeURIComponent(reportPeriodTo.value)
            fetchWithAuth('/api/treasury/records?' + q, { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (!res.ok || !res.data) {
                        trBody.innerHTML = errorRow(5, 'Failed to load treasury records.')
                        if (trPagination) trPagination.innerHTML = ''
                        return
                    }
                    var rows = Array.isArray(res.data.data) ? res.data.data : []
                    trPage = res.data.current_page || page
                    trLastPage = res.data.last_page || 1
                    trTotal = res.data.total || 0
                    renderAdminTreasuryRecords(rows)
                })
                .catch(function () {
                    trBody.innerHTML = errorRow(5, 'Network error while loading treasury records.')
                    if (trPagination) trPagination.innerHTML = ''
                })
        }

        function renderAdminTreasuryRecords(rows) {
            if (!rows.length) {
                trBody.innerHTML = emptyRow(5, 'No treasury records found')
                if (trPagination) trPagination.innerHTML = ''
                if (trCount) trCount.textContent = '0 entries'
                return
            }
            if (trCount) trCount.textContent = trTotal + ' entries'
            var html = ''
            rows.forEach(function (r) {
                var recBy = window.userProfileLink(r.recorded_by, null, trUserName(r.recorded_by, 'Unknown')) || trEsc(trUserName(r.recorded_by, 'Unknown'))
                var timeLabel = trFmtTime(r.created_at)
                var statusHtml = trStatusBadge(r.status)
                html += '<tr class="' + TR_CLASS + '">' +
                    '<td class="py-3 px-3 text-[0.8rem] font-semibold text-slate-800">' + recBy + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap text-[0.78rem] text-slate-700">' + trEsc(r.record_date || '') + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap text-[0.78rem] text-slate-500 hidden sm:table-cell">' + trEsc(timeLabel) + '</td>' +
                    '<td class="py-3 px-3">' + statusHtml + '</td>' +
                    '<td class="py-3 px-3">' +
                        '<div class="' + ROW_ACTIONS + '">' + rowActionsHtml(r.treasury_id, 'treasury') + '</div>' +
                    '</td>' +
                    '</tr>'
            })
            trBody.innerHTML = html
            renderAdminTreasuryPagination()
        }

        function renderAdminTreasuryPagination() {
            if (!trPagination) return
            if (!trTotal) { trPagination.innerHTML = ''; return }
            trPagination.innerHTML = pagerHtml(trPage, trLastPage, trTotal, trPerPage, 'data-trpage')
            trPagination.querySelectorAll('button[data-trpage]').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (b.disabled) return
                    var p = b.getAttribute('data-trpage')
                    if (p === 'prev') trPage = trPage - 1
                    else if (p === 'next') trPage = trPage + 1
                    else trPage = parseInt(p, 10) || 1
                    loadAdminTreasuryRecords(trPage)
                })
            })
        }

        if (trBody) trBody.addEventListener('click', function (e) {
            var menuToggle = e.target.closest ? e.target.closest('[data-row-menu-toggle]') : null
            if (menuToggle) { toggleRowMenu(menuToggle); return }
            var btn = e.target.closest ? e.target.closest('.admin-row-details, .admin-row-print, .admin-row-override') : null
            if (!btn) return
            closeAllRowMenus()
            var id = btn.getAttribute('data-record-id')
            if (btn.classList.contains('admin-row-details')) openAdminTreasuryDetails(id)
            else if (btn.classList.contains('admin-row-print')) printAdminTreasuryReceipt(id)
            else if (btn.classList.contains('admin-row-override')) openAdminTreasuryOverride(id)
        })

        function openAdminTreasuryDetails(id) {
            if (!id) return
            trDetailsId = id
            trDetailsBody.innerHTML = '<p class="text-sm text-slate-400 py-6 text-center">Loading details…</p>'
            trDetailsModal.classList.remove('hidden')
            trDetailsModal.classList.add('flex')
            fetchWithAuth('/api/treasury/records/' + encodeURIComponent(id), { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (!res.ok || !res.data) {
                        trDetailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Failed to load record details.</p>'
                        return
                    }
                    renderAdminTreasuryDetail(res.data)
                })
                .catch(function () {
                    trDetailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Network error while loading details.</p>'
                })
        }

        function renderAdminTreasuryDetail(rec) {
            var matched = rec.status === 'matched'
            var diff = Number(rec.difference || 0)
            var recBy = window.userProfileLink(rec.recorded_by, null, trUserName(rec.recorded_by, 'Unknown')) || trEsc(trUserName(rec.recorded_by, 'Unknown'))
            var dateLabel = rec.record_date || '-'
            var timeLabel = trFmtDateTime(rec.created_at)
            var statusHtml = trStatusBadge(rec.status)
            var invalidatedHtml = ''
            if (String(rec.status || '').toLowerCase() === 'invalidated') {
                invalidatedHtml = '<div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3">' +
                    '<p class="text-[0.72rem] font-bold text-amber-700 uppercase tracking-widest mb-1">Invalidated by admin</p>' +
                    '<p class="text-xs text-amber-800">This record was invalidated. Payment recording is unlocked and the receptionist may re-remit today\'s income.</p>' +
                    (rec.override_notes ? '<p class="pt-1 text-xs text-amber-900">Note: ' + trEsc(rec.override_notes) + '</p>' : '') +
                '</div>'
            }
            var overrideHtml = ''
            if (rec.overridden_by || rec.override_total_income !== null || rec.override_cash_on_hand !== null) {
                overrideHtml = '<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">' +
                    '<p class="text-[0.72rem] font-bold text-amber-700 uppercase tracking-widest mb-2">Overridden by admin</p>' +
                    '<div class="text-xs text-amber-800 space-y-1">' +
                        '<p>Income: \u20B1' + trMoney(rec.override_total_income) + (rec.total_income !== null ? ' <span class="text-amber-500">(was \u20B1' + trMoney(rec.total_income) + ')</span>' : '') + '</p>' +
                        '<p>Cash: \u20B1' + trMoney(rec.override_cash_on_hand) + (rec.cash_on_hand !== null ? ' <span class="text-amber-500">(was \u20B1' + trMoney(rec.cash_on_hand) + ')</span>' : '') + '</p>' +
                        (rec.override_total_services_covered !== null ? '<p>Services covered: ' + rec.override_total_services_covered + ' <span class="text-amber-500">(was ' + rec.total_services_covered + ')</span></p>' : '') +
                        (rec.override_total_patients_handled !== null ? '<p>Patients handled: ' + rec.override_total_patients_handled + ' <span class="text-amber-500">(was ' + rec.total_patients_handled + ')</span></p>' : '') +
                        (rec.override_notes ? '<p class="pt-1 text-amber-900">' + trEsc(rec.override_notes) + '</p>' : '') +
                        '<p class="pt-1 text-amber-700">By: ' + trEsc(trUserName(rec.overridden_by, 'Admin')) + '</p>' +
                    '</div>' +
                '</div>'
            }
            trDetailsBody.innerHTML =
                '<div class="rounded-xl border border-slate-200 divide-y divide-line">' +
                    detailRow('Recorded by', recBy) +
                    detailRow('Date', trEsc(dateLabel)) +
                    detailRow('Time', trEsc(timeLabel)) +
                    detailRow('Total patients handled', (rec.total_patients_handled || 0).toLocaleString()) +
                    detailRow('Total services covered', (rec.total_services_covered || 0).toLocaleString()) +
                    detailRow('Total income', '\u20B1' + trMoney(rec.total_income)) +
                    detailRow('Cash on hand', '\u20B1' + trMoney(rec.cash_on_hand)) +
                    detailRow('Difference', (diff < 0 ? '-' : '+') + trMoney(Math.abs(diff)), matched ? '' : (diff < 0 ? '<span class="text-red-600 text-xs">(less than income)</span>' : '<span class="text-amber-600 text-xs">(more than income)</span>')) +
                    detailRow('Status', statusHtml) +
                '</div>' + invalidatedHtml + overrideHtml
        }

        function closeAdminTreasuryDetails() {
            trDetailsModal.classList.add('hidden')
            trDetailsModal.classList.remove('flex')
        }

        if (trDetailsClose) trDetailsClose.addEventListener('click', closeAdminTreasuryDetails)
        if (trDetailsModal) trDetailsModal.addEventListener('click', function (e) { if (e.target === trDetailsModal) closeAdminTreasuryDetails() })
        if (trDetailsPrintBtn) trDetailsPrintBtn.addEventListener('click', function () { if (trDetailsId) printAdminTreasuryReceipt(trDetailsId) })
        if (trDetailsOverrideBtn) trDetailsOverrideBtn.addEventListener('click', function () { if (trDetailsId) openAdminTreasuryOverride(trDetailsId) })

        function printAdminTreasuryReceipt(id) {
            if (!id) return
            fetchWithAuth('/api/treasury/records/' + encodeURIComponent(id) + '/print?embed=1', {
                headers: { 'Accept': 'text/html' }
            })
            .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
            .then(function (res) {
                if (!res.ok || !res.html) { setReportFeedback('Failed to load the remittance receipt.', 'error'); return }
                if (trPreviewFrame) trPreviewFrame.srcdoc = res.html
                if (trPreviewModal) {
                    trPreviewModal.classList.remove('hidden')
                }
            })
            .catch(function () { setReportFeedback('Network error while loading the remittance receipt.', 'error') })
        }

        function closeAdminTreasuryPreview() {
            if (trPreviewFrame) trPreviewFrame.srcdoc = ''
            if (trPreviewModal) {
                trPreviewModal.classList.add('hidden')
            }
        }

        if (trPreviewClose) trPreviewClose.addEventListener('click', closeAdminTreasuryPreview)
        if (trPreviewCloseBtn) trPreviewCloseBtn.addEventListener('click', closeAdminTreasuryPreview)
        if (trPreviewModal) trPreviewModal.addEventListener('click', function (e) { if (e.target === trPreviewModal) closeAdminTreasuryPreview() })
        if (trPreviewPrintBtn) trPreviewPrintBtn.addEventListener('click', function () {
            if (trPreviewFrame && trPreviewFrame.contentWindow) {
                try {
                    trPreviewFrame.contentWindow.focus()
                    trPreviewFrame.contentWindow.print()
                } catch (e) { setReportFeedback('Receipt loaded. Use the print dialog to print it.', 'info') }
            }
        })

        function openAdminTreasuryOverride(id) {
            if (!id) return
            trOverrideError.classList.add('hidden')
            trOverrideError.textContent = ''
            trOverrideModal.classList.remove('hidden')
            trOverrideModal.classList.add('flex')
            trOverrideMeta.textContent = 'Loading record…'
            trOverridePatients.value = ''
            trOverrideServices.value = ''
            trOverrideIncome.value = ''
            trOverrideCash.value = ''
            trOverrideNotes.value = ''
            fetchWithAuth('/api/treasury/records/' + encodeURIComponent(id), { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (!res.ok || !res.data) {
                        trOverrideMeta.textContent = 'Failed to load the record.'
                        return
                    }
                    trCurrent = res.data
                    var cur = trCurrent
                    trOverrideMeta.textContent = 'Recorded by ' + trUserName(cur.recorded_by, 'Unknown') + ' on ' + (cur.record_date || '') + ' - original totals: \u20B1' + trMoney(cur.total_income) + ' income, \u20B1' + trMoney(cur.cash_on_hand) + ' cash.'
                    trOverridePatients.value = cur.override_total_patients_handled != null ? cur.override_total_patients_handled : cur.total_patients_handled
                    trOverrideServices.value = cur.override_total_services_covered != null ? cur.override_total_services_covered : cur.total_services_covered
                    trOverrideIncome.value = cur.override_total_income != null ? cur.override_total_income : cur.total_income
                    trOverrideCash.value = cur.override_cash_on_hand != null ? cur.override_cash_on_hand : cur.cash_on_hand
                    trOverrideNotes.value = cur.override_notes || ''
                })
                .catch(function () { trOverrideMeta.textContent = 'Network error while loading the record.' })
        }

        function closeAdminTreasuryOverride() {
            trOverrideModal.classList.add('hidden')
            trOverrideModal.classList.remove('flex')
            trCurrent = null
        }

        if (trOverrideClose) trOverrideClose.addEventListener('click', closeAdminTreasuryOverride)
        if (trOverrideCancel) trOverrideCancel.addEventListener('click', closeAdminTreasuryOverride)
        if (trOverrideModal) trOverrideModal.addEventListener('click', function (e) { if (e.target === trOverrideModal) closeAdminTreasuryOverride() })

        function buildTrOverridePayload() {
            var payload = {
                override_total_patients_handled: trOverridePatients.value === '' ? null : parseInt(trOverridePatients.value, 10),
                override_total_services_covered: trOverrideServices.value === '' ? null : parseInt(trOverrideServices.value, 10),
                override_total_income: trOverrideIncome.value === '' ? null : Number(trOverrideIncome.value),
                override_cash_on_hand: trOverrideCash.value === '' ? null : Number(trOverrideCash.value),
                override_notes: trOverrideNotes.value === '' ? null : String(trOverrideNotes.value).trim()
            }
            if (payload.override_total_patients_handled !== null && isNaN(payload.override_total_patients_handled)) payload.override_total_patients_handled = null
            if (payload.override_total_services_covered !== null && isNaN(payload.override_total_services_covered)) payload.override_total_services_covered = null
            if (payload.override_total_income !== null && isNaN(payload.override_total_income)) payload.override_total_income = null
            if (payload.override_cash_on_hand !== null && isNaN(payload.override_cash_on_hand)) payload.override_cash_on_hand = null
            return payload
        }

        function closeAdminTreasuryInvalidateConfirm() {
            if (trInvalidateConfirmModal) {
                trInvalidateConfirmModal.classList.add('hidden')
                trInvalidateConfirmModal.classList.remove('flex')
            }
            if (trInvalidateConfirmSave) trInvalidateConfirmSave.disabled = false
            if (trInvalidateConfirmSpinner) trInvalidateConfirmSpinner.classList.add('hidden')
        }

        if (trInvalidateConfirmClose) trInvalidateConfirmClose.addEventListener('click', closeAdminTreasuryInvalidateConfirm)
        if (trInvalidateConfirmCancel) trInvalidateConfirmCancel.addEventListener('click', closeAdminTreasuryInvalidateConfirm)
        if (trInvalidateConfirmModal) trInvalidateConfirmModal.addEventListener('click', function (e) { if (e.target === trInvalidateConfirmModal) closeAdminTreasuryInvalidateConfirm() })

        if (trOverrideInvalidateBtn) trOverrideInvalidateBtn.addEventListener('click', function () {
            if (!trCurrent) return
            if (trInvalidateConfirmMessage) {
                trInvalidateConfirmMessage.textContent = 'Are you sure you want to mark the record for ' + trUserName(trCurrent.recorded_by, 'Unknown') + ' on ' + (trCurrent.record_date || '') + ' as invalidated?'
            }
            if (trInvalidateConfirmModal) {
                trInvalidateConfirmModal.classList.remove('hidden')
                trInvalidateConfirmModal.classList.add('flex')
            }
        })

        if (trInvalidateConfirmSave) trInvalidateConfirmSave.addEventListener('click', function () {
            if (!trCurrent) { closeAdminTreasuryInvalidateConfirm(); return }
            trInvalidateConfirmSave.disabled = true
            trInvalidateConfirmSpinner.classList.remove('hidden')

            var payload = buildTrOverridePayload()
            payload.set_invalidated = true

            fetchWithAuth('/api/treasury/records/' + encodeURIComponent(trCurrent.treasury_id) + '/override', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
            .then(function (res) {
                trInvalidateConfirmSave.disabled = false
                trInvalidateConfirmSpinner.classList.add('hidden')
                if (!res.ok || !res.data) {
                    var msg = (res.data && res.data.message) ? String(res.data.message) : 'Failed to invalidate the record.'
                    trOverrideError.textContent = msg
                    trOverrideError.classList.remove('hidden')
                    closeAdminTreasuryInvalidateConfirm()
                    return
                }
                closeAdminTreasuryInvalidateConfirm()
                closeAdminTreasuryOverride()
                setReportFeedback('Treasury record marked as invalidated. Payment recording is unlocked.', 'success')
                if (trDetailsId) openAdminTreasuryDetails(trDetailsId)
                loadAdminTreasuryRecords(trPage)
            })
            .catch(function () {
                trInvalidateConfirmSave.disabled = false
                trInvalidateConfirmSpinner.classList.add('hidden')
                trOverrideError.textContent = 'Network error while invalidating the record.'
                trOverrideError.classList.remove('hidden')
                closeAdminTreasuryInvalidateConfirm()
            })
        })

        if (trOverrideSave) trOverrideSave.addEventListener('click', function () {
            trOverrideError.classList.add('hidden')
            trOverrideError.textContent = ''
            if (!trCurrent) return
            var payload = buildTrOverridePayload()

            trOverrideSave.disabled = true
            trOverrideSpinner.classList.remove('hidden')

            fetchWithAuth('/api/treasury/records/' + encodeURIComponent(trCurrent.treasury_id) + '/override', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
            .then(function (res) {
                trOverrideSave.disabled = false
                trOverrideSpinner.classList.add('hidden')
                if (!res.ok || !res.data) {
                    var msg = (res.data && res.data.message) ? String(res.data.message) : 'Failed to save the override.'
                    trOverrideError.textContent = msg
                    trOverrideError.classList.remove('hidden')
                    return
                }
                closeAdminTreasuryOverride()
                setReportFeedback('Treasury record override saved.', 'success')
                if (trDetailsId) openAdminTreasuryDetails(trDetailsId)
                loadAdminTreasuryRecords(trPage)
            })
            .catch(function () {
                trOverrideSave.disabled = false
                trOverrideSpinner.classList.add('hidden')
                trOverrideError.textContent = 'Network error while saving the override.'
                trOverrideError.classList.remove('hidden')
            })
        })

        if (trRefreshBtn) trRefreshBtn.addEventListener('click', function () { loadAdminTreasuryRecords(trPage) })

        function trDateRangeChanged() {
            trPage = 1
            loadAdminTreasuryRecords(1)
        }
        if (reportPeriodFrom) reportPeriodFrom.addEventListener('change', trDateRangeChanged)
        if (reportPeriodTo) reportPeriodTo.addEventListener('change', trDateRangeChanged)

        // Close any open ⋯ menu when clicking outside or pressing Escape.
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('[data-row-menu]')) return
            closeAllRowMenus()
        })
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAllRowMenus()
        })
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>