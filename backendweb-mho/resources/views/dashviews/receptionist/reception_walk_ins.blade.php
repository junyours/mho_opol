{{-- ═══════════════════════ PART 1: tokens + page + both panels ═══════════════════════ --}}
@php
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60';
    // Toggle buttons get their colours from JS (it adds/removes bg-green-600 / bg-white…), so the base carries none.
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
@endphp

<div class="space-y-5">

    {{-- Page tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        <button id="receptionWalkInTabAccount" type="button" class="{{ $pageTab }} {{ $pageTabOn }}">
            <x-lucide-footprints class="w-[15px] h-[15px]" /> Walk-in
        </button>
        <button id="receptionWalkInTabGuest" type="button" class="{{ $pageTab }} {{ $pageTabOff }}">
            <x-lucide-history class="w-[15px] h-[15px]" /> Walk-ins history
        </button>
    </div>

    {{-- ═════════ CREATE WALK-IN ═════════ --}}
    <div id="receptionWalkInPanelAccount">
        <div id="receptionWalkInAccountFormWrapper">
            <div id="receptionWalkInAccountError" class="hidden"></div>
            <div id="receptionWalkInAccountSuccess" class="hidden"></div>

            <form id="receptionWalkInAccountForm" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" novalidate>
                <div class="lg:col-span-8 space-y-5 min-w-0">

                    {{-- 1. Patient --}}
                    <section class="{{ $cardBase }} p-5">
                        <div class="flex items-start gap-3 mb-4">
                            <span class="{{ $step }}">1</span>
                            <div>
                                <h2 class="text-[0.95rem] font-semibold text-slate-900">Who is walking in?</h2>
                                <p class="text-xs text-slate-500">Pick an existing patient. Anyone already in the queue is greyed out.</p>
                            </div>
                        </div>
                        <label for="reception_walkin_patient_search" class="{{ $label }}">Patient <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input id="reception_walkin_patient_search" type="text" readonly class="{{ $field }} cursor-pointer pr-24" placeholder="Choose a patient">
                            <input id="reception_walkin_patient_id" type="hidden" required>
                            <button id="reception_walkin_patient_picker_btn" type="button" class="{{ $pickerBtn }}">Browse</button>
                        </div>
                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div id="receptionWalkInPatientPreview" class="hidden rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 max-h-28 overflow-y-auto overscroll-contain space-y-0.5"></div>
                            <div id="receptionWalkInPatientSummaryCard" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 min-h-[4rem] sm:col-start-2">
                                <div class="{{ $infoLabel }} mb-1">Last walk-in visit</div>
                                <div id="receptionWalkInPatientSummaryEmpty" class="text-[0.75rem] text-slate-400">No patient selected.</div>
                                <div id="receptionWalkInPatientSummaryDetails" class="hidden space-y-1 text-[0.75rem] text-slate-700">
                                    <div><span class="font-semibold text-slate-800">Last visit:</span> <span id="receptionWalkInPatientSummaryVisit">-</span></div>
                                    <div><span class="font-semibold text-slate-800">Service:</span> <span id="receptionWalkInPatientSummaryService">-</span></div>
                                    <div><span class="font-semibold text-slate-800">Doctor:</span> <span id="receptionWalkInPatientSummaryDoctor">-</span></div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 2. Services + doctor --}}
                    <section class="{{ $cardBase }} p-5">
                        <div class="flex items-start gap-3 mb-4">
                            <span class="{{ $step }}">2</span>
                            <div>
                                <h2 class="text-[0.95rem] font-semibold text-slate-900">Services and doctor</h2>
                                <p class="text-xs text-slate-500">A doctor is only needed when a consultation is selected. Laboratory-only walk-ins go straight to the lab.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="min-w-0">
                                <label for="reception_walkin_service_search" class="{{ $label }}">Services <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input id="reception_walkin_service_search" type="text" readonly class="{{ $field }} cursor-pointer pr-24" placeholder="Choose services">
                                    <input id="reception_walkin_service_ids" type="hidden">
                                    <button id="reception_walkin_service_picker_btn" type="button" class="{{ $pickerBtn }}">Browse</button>
                                </div>
                                <div id="receptionWalkInSelectedServices" class="mt-2 rounded-xl border border-slate-200 bg-white px-3 py-1 min-h-[3rem] max-h-32 overflow-y-auto overscroll-contain">
                                    <span id="receptionWalkInSelectedServicesEmpty" class="block py-2.5 text-[0.78rem] text-slate-400">No services selected yet.</span>
                                </div>
                            </div>
                            <div class="min-w-0" id="receptionWalkInDoctorField">
                                <label for="reception_walkin_doctor_search" class="{{ $label }}">Doctor <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input id="reception_walkin_doctor_search" type="text" readonly class="{{ $field }} cursor-pointer pr-24" placeholder="Choose a service first" disabled>
                                    <input id="reception_walkin_doctor_id" type="hidden" required>
                                    <button id="reception_walkin_doctor_picker_btn" type="button" class="{{ $pickerBtn }}" disabled>Browse</button>
                                </div>
                                <div id="receptionWalkInDoctorPreview" class="hidden mt-2 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 max-h-28 overflow-y-auto overscroll-contain space-y-0.5"></div>
                            </div>
                        </div>
                    </section>

                    {{-- 3. Priority + reason --}}
                    <section class="{{ $cardBase }} p-5">
                        <div class="flex items-start gap-3 mb-4">
                            <span class="{{ $step }}">3</span>
                            <div>
                                <h2 class="text-[0.95rem] font-semibold text-slate-900">Priority and reason</h2>
                                <p class="text-xs text-slate-500">Both are optional. Priority decides where the patient lands in the queue.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                            <div class="min-w-0">
                                <label id="reception_walkin_priority_label" class="{{ $label }}">Priority level</label>
                                <select id="reception_walkin_priority" class="sr-only" tabindex="-1" aria-hidden="true">
                                    <option value="">Select priority</option>
                                    <option value="1">1 : Emergency</option>
                                    <option value="2">2 : Priority</option>
                                    <option value="5">5 : Regular</option>
                                </select>
                                <div class="grid grid-cols-3 gap-2" role="group" aria-labelledby="reception_walkin_priority_label">
                                    <button type="button" data-priority="1" class="reception-priority-btn h-10 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Emergency</button>
                                    <button type="button" data-priority="2" class="reception-priority-btn h-10 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Priority</button>
                                    <button type="button" data-priority="5" class="reception-priority-btn h-10 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Regular</button>
                                </div>
                                <div id="receptionWalkInPriorityHelp" class="mt-1.5 text-[0.72rem] text-slate-400">Reception assigns Emergency, Priority, or Regular based on the situation.</div>
                            </div>
                            <div class="min-w-0">
                                <label for="reception_walkin_reason" class="{{ $label }}">Reason for visit</label>
                                <div class="relative">
                                    <input id="reception_walkin_reason" type="text" class="{{ $field }}" placeholder="e.g. Cough and fever for 3 days" autocomplete="off">
                                    <x-reason-suggestions input="reception_walkin_reason" />
                                </div>
                            </div>
                        </div>
                        <input id="reception_walkin_type" type="hidden" value="walk_in">
                    </section>
                </div>

                {{-- Summary + submit --}}
                <aside class="lg:col-span-4 lg:sticky lg:top-4 min-w-0">
                    <div class="{{ $cardBase }} p-5">
                        <h2 class="text-[0.95rem] font-semibold text-slate-900">Ready to add to the queue?</h2>
                        <p id="receptionWalkInProgressText" class="text-xs text-slate-500 mt-0.5">0 of 3 required steps done.</p>
                        <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div id="receptionWalkInProgressBar" class="h-full w-0 rounded-full bg-green-600 transition-all duration-200"></div>
                        </div>
                        <ul id="receptionWalkInChecklist" class="mt-4 space-y-3 text-[0.78rem]">
                            <li data-check="patient" class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Patient</div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                            <li data-check="service" class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Services</div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                            <li data-check="doctor" class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Doctor</div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                            <li data-check="priority" data-optional class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Priority <span class="text-slate-400">(optional)</span></div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                        </ul>
                        <button id="receptionWalkInAccountSubmit" type="submit" class="{{ $btnPrimary }} w-full mt-5 h-10">
                            <span id="receptionWalkInAccountSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                            <span id="receptionWalkInAccountSubmitLabel">Create walk-in</span>
                        </button>
                        <p class="mt-3 text-[0.72rem] leading-relaxed text-slate-400">The patient joins the queue right away. A queue card with their code shows after you confirm.</p>
                    </div>
                </aside>
            </form>
        </div>
    </div>

    {{-- ═════════ HISTORY ═════════ --}}
    <div id="receptionWalkInPanelGuest" class="hidden space-y-5">
        <div class="{{ $cardBase }} p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
                <div>
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Walk-ins history</h2>
                    <p class="text-xs text-slate-500">Browse walk-ins by day on the calendar, or search and filter the table.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button id="walkInCalendarToggle" type="button" class="{{ $toggleBase }} {{ $toggleOn }}">
                        <x-lucide-calendar class="w-[15px] h-[15px]" />
                        <span id="walkInCalendarToggleText">Table view</span>
                    </button>
                    <button id="walkinTodayOnlyBtn" type="button" class="{{ $toggleBase }} {{ $toggleOn }}">Today only</button>
                    <button id="walkInClearFilterBtn" type="button" style="display:none" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-xl border border-red-200 bg-white text-[0.78rem] font-semibold text-red-700 transition-colors hover:bg-red-50">
                        <x-lucide-x class="w-[14px] h-[14px]" /> Clear filter
                    </button>
                    <button type="button" id="recWalkinsRefreshBtn" class="{{ $pillBtn }}">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" /> Refresh
                    </button>
                </div>
            </div>

            <div id="receptionWalkInHistoryError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-3 min-w-0">
                    <label for="receptionWalkInHistorySearch" class="{{ $label }}">Search</label>
                    <input id="receptionWalkInHistorySearch" type="text" class="{{ $field }}" placeholder="Patient or doctor">
                </div>
                <div class="sm:col-span-2 lg:col-span-4 min-w-0">
                    <label class="{{ $label }}">Date range</label>
                    <div class="flex items-center gap-2">
                        <input id="receptionWalkInHistoryDateFrom" type="date" class="{{ $field }}" title="From date">
                        <span class="text-[0.72rem] text-slate-400">to</span>
                        <input id="receptionWalkInHistoryDateTo" type="date" class="{{ $field }}" title="To date">
                    </div>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="receptionWalkInHistoryServiceSearch" class="{{ $label }}">Service</label>
                    <div class="relative">
                        <input id="receptionWalkInHistoryServiceSearch" type="text" class="{{ $field }}" placeholder="All services" autocomplete="off">
                        <input id="receptionWalkInHistoryServiceId" type="hidden">
                        <div id="receptionWalkInHistoryServiceResults" class="hidden absolute left-0 right-0 top-full mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-[0_12px_30px_rgba(15,23,42,0.12)] max-h-64 overflow-y-auto overscroll-contain z-50"></div>
                    </div>
                </div>
                <div class="lg:col-span-1 min-w-0">
                    <label for="receptionWalkInHistorySort" class="{{ $label }}">Sort</label>
                    <select id="receptionWalkInHistorySort" class="{{ $field }} !px-2">
                        <option value="latest">Latest</option>
                        <option value="oldest">Oldest</option>
                    </select>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="receptionWalkInHistoryStatus" class="{{ $label }}">Status</label>
                    <select id="receptionWalkInHistoryStatus" class="{{ $field }}">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="no_show">No-show</option>
                    </select>
                </div>
            </div>

            {{-- JS drives this with style.display, so it must NOT carry the `hidden` class. --}}
            <div id="walkInDateHeader" style="display:none" class="mt-3 rounded-xl border border-green-200 bg-green-50/60 px-3.5 py-2 text-[0.78rem] font-semibold text-green-800"></div>
        </div>

        {{-- Table view --}}
        <div id="walkInTableArea" class="hidden">
            <div class="{{ $cardBase }} overflow-hidden">
                <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[420px]">
                    <table class="min-w-[720px] w-full text-left text-xs text-slate-600">
                        <thead>
                            <tr class="{{ $thead }}">
                                <th class="{{ $th }} rounded-l-lg">Time</th>
                                <th class="{{ $th }}">Patient</th>
                                <th class="{{ $th }}">Service</th>
                                <th class="{{ $th }}">Doctor</th>
                                <th class="{{ $th }}">Status</th>
                                <th class="{{ $th }} text-right rounded-r-lg">Action</th>
                            </tr>
                        </thead>
                        <tbody id="receptionWalkInHistoryTableBody"></tbody>
                    </table>
                </div>
                <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                    <span id="receptionWalkInHistoryMeta" class="text-[0.75rem] text-slate-500">Loading walk-in history…</span>
                    <div id="receptionWalkInPagination" class="flex items-center gap-1.5 flex-wrap"></div>
                </div>
            </div>
        </div>

        {{-- Calendar view (default) --}}
        <div id="walkInCalendarArea" class="hidden {{ $cardBase }} overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between">
                <button id="walkInCalDatePrev" type="button" aria-label="Previous month" class="{{ $closeBtn }} border border-slate-200 bg-white text-slate-600 hover:text-slate-800">‹</button>
                <div id="walkInCalMonthLabel" class="text-[0.95rem] font-semibold text-slate-900"></div>
                <button id="walkInCalDateNext" type="button" aria-label="Next month" class="{{ $closeBtn }} border border-slate-200 bg-white text-slate-600 hover:text-slate-800">›</button>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-7 gap-1.5 text-[0.72rem] text-slate-500 mb-3 text-center font-medium">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div id="walkInCalDateGrid" class="grid grid-cols-7 grid-rows-[repeat(6,1fr)] gap-1.5 h-[520px]"></div>
            </div>
        </div>
    </div>
</div>

<style>
    .rec-dot { width: 1rem; height: 1rem; border-radius: 9999px; border: 1.5px solid #cbd5e1; flex-shrink: 0; background: #fff; }
    #receptionWalkInChecklist li.is-done > div > div:first-child { color: #15803d; }
    #receptionWalkInChecklist li.is-done .rec-dot { border-color: #16a34a; background: #16a34a url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center/70% no-repeat; }
</style>


{{-- ═══════════════════════ PART 2 + 3: restyled modals ═══════════════════════ --}}

<!-- Patient History Modal (PART 3 class rules) -->
<div id="receptionWalkInHistoryOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none {{ $modalCard }} flex overflow-hidden">
        <div class="w-1/2 border-r border-slate-200 flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-center justify-between">
                <div>
                    <div class="text-[0.95rem] font-semibold text-slate-900">Patient History</div>
                    <div id="receptionWalkInHistorySubtitle" class="text-[0.75rem] text-slate-500">Loading…</div>
                </div>
                <button type="button" id="receptionWalkInHistoryClose" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div class="px-5 py-3 border-b border-line shrink-0 grid grid-cols-4 gap-2">
                <div class="col-span-2">
                    <label class="{{ $label }}">Date range</label>
                    <div class="flex items-center gap-1">
                        <input id="receptionWalkInHistDateFrom" type="date" class="{{ $field }} h-9 text-[0.75rem] !px-2" title="From date">
                        <span class="text-[0.7rem] text-slate-400">to</span>
                        <input id="receptionWalkInHistDateTo" type="date" class="{{ $field }} h-9 text-[0.75rem] !px-2" title="To date">
                    </div>
                </div>
                <div>
                    <label class="{{ $label }}">Status</label>
                    <select id="receptionWalkInHistStatus" class="{{ $field }} h-9 text-[0.75rem] !px-2">
                        <option value="">All</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="no_show">No-show</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Type</label>
                    <select id="receptionWalkInHistType" class="{{ $field }} h-9 text-[0.75rem] !px-2">
                        <option value="">All</option>
                        <option value="walk_in">Walk In</option>
                        <option value="scheduled">Scheduled</option>
                    </select>
                </div>
            </div>
            <div id="receptionWalkInHistBody" class="flex-1 overflow-y-auto p-3 space-y-2">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>
            </div>
        </div>
        <div id="receptionWalkInHistDetailPanel" class="w-1/2 flex flex-col min-h-0 bg-slate-50/50">
            <div class="px-5 py-4 border-b border-slate-200 shrink-0 flex items-center justify-between bg-white">
                <div class="text-[0.95rem] font-semibold text-slate-900">Appointment Details</div>
            </div>
            <div id="receptionWalkInHistDetailBody" class="flex-1 overflow-y-auto p-4">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>
            </div>
        </div>
    </div>
</div>

{{-- Consultation Receipt Modal (PART 3 class rules) --}}
<div id="walkinConsultReceiptModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Consultation Summary</div>
                <div id="walkinConsultReceiptSubtitle" class="text-[0.75rem] text-slate-500">Printable consultation summary.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="walkinConsultReceiptPrintBtn" class="{{ $btnPrimary }}">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="walkinConsultReceiptCloseBtn" class="{{ $pillBtn }}">
                    Close
                </button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="walkinConsultReceiptIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

{{-- Generic confirm --}}
<div id="receptionWalkInConfirmOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-sm {{ $modalCard }} p-5">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-amber-50 border border-amber-100 text-amber-700"><x-lucide-info class="w-[18px] h-[18px]" /></span>
            <div class="flex-1 min-w-0">
                <div id="receptionWalkInConfirmMessage" class="text-[0.9rem] font-semibold text-slate-900">Confirm action</div>
                <p class="text-[0.78rem] text-slate-500 mt-0.5">Please review before confirming.</p>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <button type="button" id="receptionWalkInConfirmCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="receptionWalkInConfirmOk" class="{{ $btnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

{{-- Review --}}
<div id="receptionWalkInReviewOverlay" class="hidden fixed inset-0 z-[55] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[90vh] flex flex-col {{ $modalCard }}">
        <div class="px-5 py-4 border-b border-line flex items-start gap-3 shrink-0">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-brand-soft text-brand"><x-lucide-clipboard-check class="w-[18px] h-[18px]" /></span>
            <div class="min-w-0">
                <div id="receptionWalkInReviewTitle" class="text-[0.95rem] font-semibold text-slate-900">Review walk-in details</div>
                <p class="text-[0.75rem] text-slate-500">Check the details below before adding the patient to the queue.</p>
            </div>
        </div>
        <div id="receptionWalkInReviewContent" class="px-5 py-4 overflow-y-auto min-h-0 text-[0.8rem] text-slate-700 leading-relaxed"></div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button" id="receptionWalkInReviewCancel" class="{{ $btnGhost }}">Go back</button>
            <button type="button" id="receptionWalkInReviewOk" class="{{ $btnPrimary }}">Confirm walk-in</button>
        </div>
    </div>
</div>

{{-- Selector --}}
<div id="receptionWalkInSelectorOverlay" class="hidden fixed inset-0 z-[80] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-5xl h-[88vh] {{ $modalCard }} overflow-hidden grid grid-cols-1 grid-rows-1 md:grid-cols-2">
        <div class="border-b md:border-b-0 md:border-r border-line flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div id="receptionWalkInSelectorTitle" class="text-[0.95rem] font-semibold text-slate-900">Select record</div>
                    <div id="receptionWalkInSelectorSubtitle" class="text-[0.75rem] text-slate-500">Recent records appear here.</div>
                </div>
                <button type="button" id="receptionWalkInSelectorClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-3 border-b border-line shrink-0">
                <label for="receptionWalkInSelectorSearch" class="{{ $label }}">Search</label>
                <div class="flex items-center gap-2">
                    <input id="receptionWalkInSelectorSearch" type="text" class="{{ $field }} flex-1" placeholder="Search records">
                    <button type="button" id="receptionWalkInSelectorRefreshBtn" title="Refresh list" aria-label="Refresh list" class="{{ $pillBtn }} !px-0 w-10 h-10 shrink-0"><x-lucide-refresh-cw class="w-[15px] h-[15px]" /></button>
                </div>
                <div id="receptionWalkInSelectorMatchWrap" class="hidden mt-2">
                    <button type="button" id="receptionWalkInSelectorMatchBtn" class="w-full h-9 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700">
                        <x-lucide-user-search class="w-[14px] h-[14px]" /> Match a patient
                    </button>
                </div>
                <div id="receptionWalkInSelectorMatchBar" class="hidden mt-2 items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50/60 px-3 py-1.5">
                    <span id="receptionWalkInSelectorMatchSummary" class="text-[0.72rem] font-semibold text-green-800 truncate">Matching active</span>
                    <button type="button" id="receptionWalkInSelectorMatchClearBtn" class="shrink-0 inline-flex items-center gap-1 h-7 px-2 rounded-lg border border-red-200 bg-white text-[0.7rem] font-semibold text-red-700 hover:bg-red-50"><x-lucide-x class="w-3 h-3" /> Clear</button>
                </div>
                <div id="receptionWalkInServiceFilterRow" class="hidden mt-3 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <div>
                        <span class="{{ $label }}">Category</span>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" data-walkin-category="consultation" aria-pressed="true" class="walkin-category-btn flex h-9 items-center justify-center rounded-xl border border-violet-200 bg-violet-50 px-3 text-[0.75rem] font-semibold text-violet-700">Consultation</button>
                            <button type="button" data-walkin-category="laboratory" aria-pressed="false" class="walkin-category-btn flex h-9 items-center justify-center rounded-xl border border-slate-200 bg-white px-3 text-[0.75rem] font-semibold text-slate-500 hover:text-slate-700">Laboratory</button>
                        </div>
                    </div>
                    <div>
                        <label for="receptionWalkInServiceDeptFilterDisplay" class="{{ $label }}">Department</label>
                        <input id="receptionWalkInServiceDeptFilterDisplay" type="text" readonly class="{{ $field }} h-9 cursor-pointer text-[0.75rem]" placeholder="All departments">
                        <input id="receptionWalkInServiceDeptFilter" type="hidden" value="">
                    </div>
                    <div id="receptionWalkInServiceConsultField">
                        <label for="receptionWalkInServiceConsultFilter" class="{{ $label }}">Requires consultation</label>
                        <select id="receptionWalkInServiceConsultFilter" class="{{ $field }} h-9 text-[0.75rem]">
                            <option value="">All</option>
                            <option value="1">Requires consultation</option>
                            <option value="0">Does not require</option>
                        </select>
                    </div>
                </div>
                <div id="receptionWalkInSelectorError" class="hidden mt-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>
                <div id="receptionWalkInSelectorListLabel" class="mt-2 text-[0.72rem] text-slate-500">Latest records</div>
            </div>
            <div id="receptionWalkInSelectorListBody" class="flex-1 overflow-y-auto p-4 space-y-2 scrollbar-hidden">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading records…</div>
            </div>
        </div>
        <div class="flex flex-col min-h-0 bg-slate-50/60">
            <div class="hidden md:block px-5 py-4 border-b border-line shrink-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Details</div>
                <div class="text-[0.75rem] text-slate-500">Review the selected record before confirming.</div>
            </div>
            <div id="receptionWalkInSelectorDetailBody" class="hidden md:block flex-1 overflow-y-auto p-5">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a record to view details.</div>
            </div>
            <div class="px-5 py-4 border-t border-line bg-white shrink-0 flex flex-wrap items-center justify-end gap-2">
                <button type="button" id="receptionWalkInSelectorCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="receptionWalkInSelectorConfirm" class="{{ $btnPrimary }}" disabled>Select</button>
            </div>
        </div>
    </div>
</div>

{{-- Department picker --}}
<div id="receptionWalkInServiceDeptPickerOverlay" class="hidden fixed inset-0 z-[85] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md h-[85vh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Filter by department</div>
                <div class="text-[0.75rem] text-slate-500">Tap a department to apply it.</div>
            </div>
            <button type="button" id="receptionWalkInServiceDeptPickerClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="px-5 py-3 border-b border-line shrink-0">
            <label for="receptionWalkInServiceDeptPickerSearch" class="{{ $label }}">Search</label>
            <div class="relative">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><x-lucide-search class="w-[14px] h-[14px]" /></span>
                <input id="receptionWalkInServiceDeptPickerSearch" type="text" autocomplete="off" class="{{ $field }} pl-9" placeholder="Search department">
            </div>
        </div>
        <div id="receptionWalkInServiceDeptPickerListBody" class="flex-1 overflow-y-auto p-4 space-y-1.5 scrollbar-hidden">
            <div class="py-8 text-center text-[0.78rem] text-slate-400">Loading departments&hellip;</div>
        </div>
        <div class="px-5 py-4 border-t border-line flex items-center justify-between gap-2 shrink-0">
            <button type="button" id="receptionWalkInServiceDeptPickerClear" class="{{ $btnGhost }}">Clear selection</button>
            <button type="button" id="receptionWalkInServiceDeptPickerCancel" class="{{ $btnGhost }}">Cancel</button>
        </div>
    </div>
</div>

{{-- Queue card --}}
<div id="receptionQueueCardOverlay" class="hidden fixed inset-0 z-[90] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-xl {{ $modalCard }} overflow-hidden">
        <div class="px-8 pt-8 pb-6 text-center">
            <p class="text-[0.78rem] font-semibold text-green-700">Queue code</p>
            <div id="receptionQueueCardCode" class="mt-2"></div>
            <div class="mt-6 pt-5 border-t border-line grid grid-cols-2 gap-6 text-left">
                <div class="min-w-0">
                    <p class="{{ $infoLabel }} mb-1">Patient</p>
                    <p id="receptionQueueCardPatientName" class="text-[1.05rem] font-semibold text-slate-900 break-words">-</p>
                </div>
                <div class="min-w-0 text-right">
                    <p class="{{ $infoLabel }} mb-1">Doctor</p>
                    <p id="receptionQueueCardDoctorName" class="text-[1.05rem] font-semibold text-slate-900 break-words">-</p>
                </div>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex justify-center">
            <button type="button" id="receptionQueueCardClose" class="{{ $btnPrimary }} px-8">Done</button>
        </div>
    </div>
</div>

<x-patient-match-modal />

<template id="receptionWalkInsIconX">
    <x-lucide-x class="w-[18px] h-[18px]" />
</template>

{{-- ═══════════════════════ Existing scripts (with PATCHES A–F applied) ═══════════════════════ --}}

<script>
    window.receptionWalkInsIconX = '';
    ;(function () {
        function onReady() {
        window.receptionWalkInsIconX = (function () {
            var tpl = document.getElementById('receptionWalkInsIconX')
            return tpl ? String(tpl.innerHTML || '').trim() : ''
        })()
        var tabAccountBtn = document.getElementById('receptionWalkInTabAccount')
        var tabGuestBtn = document.getElementById('receptionWalkInTabGuest')
        var panelAccount = document.getElementById('receptionWalkInPanelAccount')
        var panelGuest = document.getElementById('receptionWalkInPanelGuest')

        // ── PATCH A: setWalkInTab ──
        function setWalkInTab(tab) {
            var isAccount = tab === 'account'
            var on  = ['border-green-600', 'bg-green-600', 'text-white']
            var off = ['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50']
            if (panelAccount) panelAccount.classList.toggle('hidden', !isAccount)
            if (panelGuest) panelGuest.classList.toggle('hidden', isAccount)
            ;[[tabAccountBtn, isAccount], [tabGuestBtn, !isAccount]].forEach(function (pair) {
                var btn = pair[0], active = pair[1]
                if (!btn) return
                on.forEach(function (c) { btn.classList.toggle(c, active) })
                off.forEach(function (c) { btn.classList.toggle(c, !active) })
            })
        }
        if (tabAccountBtn) tabAccountBtn.addEventListener('click', function () { setWalkInTab('account') })
        if (tabGuestBtn) tabGuestBtn.addEventListener('click', function () { setWalkInTab('guest') })
        setWalkInTab('account')
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady)
    } else {
        onReady()
    }
})()
</script>

<script>
    // ── Queue Card ──
    function formatQueueInitials(person) {
        if (!person) return '-'
        var first = (person.firstname || '').trim()
        var middle = (person.middlename || '').trim()
        var last = (person.lastname || '').trim()
        var parts = []
        if (first) parts.push(first[0].toUpperCase() + '.')
        if (middle) parts.push(middle[0].toUpperCase() + '.')
        if (last) parts.push(last)
        return parts.join(' ') || '-'
    }
    function receptionShowQueueCard(queueCodes, patient, doctor) {
        var overlay = document.getElementById('receptionQueueCardOverlay')
        var codeEl = document.getElementById('receptionQueueCardCode')
        var pNameEl = document.getElementById('receptionQueueCardPatientName')
        var dNameEl = document.getElementById('receptionQueueCardDoctorName')
        if (codeEl) {
            var entries = []
            if (queueCodes) {
                entries = Array.isArray(queueCodes) ? queueCodes.slice() : [queueCodes]
            }
            var rows = entries
                .filter(function (e) { return e && String(e.code || e).trim() })
                .map(function (e) {
                    var code = String(e.code || e).trim()
                    var label = e.label ? String(e.label).trim() : ''
                    return '<div class="text-center">'
                        + (label ? '<p class="text-[0.7rem] font-semibold text-slate-400 uppercase tracking-wider">' + label + '</p>' : '')
                        + '<p class="text-4xl font-bold text-slate-800 tracking-wider mt-0.5"># ' + code + '</p>'
                        + '</div>'
                })
            codeEl.innerHTML = rows.length
                ? rows.join('<div class="w-10 h-px bg-slate-200 mx-auto my-2"></div>')
                : '<p class="text-5xl font-bold text-slate-800 tracking-wider">-</p>'
        }
        if (pNameEl) pNameEl.textContent = patient ? formatQueueInitials(patient) : '-'
        if (dNameEl) dNameEl.textContent = doctor ? formatQueueInitials(doctor) : '-'
        if (overlay) {
            overlay.classList.remove('hidden')
            overlay.classList.add('flex')
        }
    }
    window.receptionShowQueueCard = receptionShowQueueCard

    ;(function () {
        function onReady() {
        function closeQueueCard() {
            var overlay = document.getElementById('receptionQueueCardOverlay')
            if (overlay) {
                overlay.classList.add('hidden')
                overlay.classList.remove('flex')
            }
        }
        var closeBtn = document.getElementById('receptionQueueCardClose')
        var overlay = document.getElementById('receptionQueueCardOverlay')
        if (closeBtn) closeBtn.addEventListener('click', closeQueueCard)
        if (overlay) {
            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) closeQueueCard()
            })
        }

        var errorBox = document.getElementById('receptionWalkInHistoryError')
        var searchInput = document.getElementById('receptionWalkInHistorySearch')
        var serviceSearch = document.getElementById('receptionWalkInHistoryServiceSearch')
        var serviceIdInput = document.getElementById('receptionWalkInHistoryServiceId')
        var serviceResults = document.getElementById('receptionWalkInHistoryServiceResults')
        var sortSelect = document.getElementById('receptionWalkInHistorySort')
        var statusSelect = document.getElementById('receptionWalkInHistoryStatus')
        var tableBody = document.getElementById('receptionWalkInHistoryTableBody')
        var refreshBtn = document.getElementById('recWalkinsRefreshBtn')
        var walkinTodayOnlyBtn = document.getElementById('walkinTodayOnlyBtn')
        var searchTimer = null
        var services = []
        var servicesLoaded = false
        var servicesLoading = false
        var walkinCurrentPage = 1
        var walkinPerPage = 10
        var walkinVisibleCount = 5
        var walkinLastPage = 1
        var walkinTotal = 0
        var walkinFilterDate = ''
        var walkinShowTodayOnly = true

        var walkinConsultReceiptModal = document.getElementById('walkinConsultReceiptModal')
        var walkinConsultReceiptIframe = document.getElementById('walkinConsultReceiptIframe')
        var walkinConsultReceiptPrintBtn = document.getElementById('walkinConsultReceiptPrintBtn')
        var walkinConsultReceiptCloseBtn = document.getElementById('walkinConsultReceiptCloseBtn')

        var walkInCalMonth = new Date()
        walkInCalMonth.setDate(1)
        var walkInMonthAppointments = {}
        var walkInCalMonthLabel = document.getElementById('walkInCalMonthLabel')
        var walkInCalDateGrid = document.getElementById('walkInCalDateGrid')
        var walkInCalDatePrev = document.getElementById('walkInCalDatePrev')
        var walkInCalDateNext = document.getElementById('walkInCalDateNext')
        var walkInCalendarToggle = document.getElementById('walkInCalendarToggle')
        var walkInCalendarToggleText = document.getElementById('walkInCalendarToggleText')
        var walkInTableArea = document.getElementById('walkInTableArea')
        var walkInCalendarArea = document.getElementById('walkInCalendarArea')
        var walkInDateHeader = document.getElementById('walkInDateHeader')
        var walkInClearFilterBtn = document.getElementById('walkInClearFilterBtn')
        var walkinDateFromEl = document.getElementById('receptionWalkInHistoryDateFrom')
        var walkinDateToEl = document.getElementById('receptionWalkInHistoryDateTo')
        var walkInShowCalendar = true

        function normalizeText(value) {
            return String(value || '').trim().toLowerCase()
        }

        function escapeHtml(input) {
            return String(input == null ? '' : input)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function formatLocalDateIso(date) {
            var value = date instanceof Date ? date : new Date()
            var y = value.getFullYear()
            var m = String(value.getMonth() + 1).padStart(2, '0')
            var d = String(value.getDate()).padStart(2, '0')
            return y + '-' + m + '-' + d
        }

        // ── PATCH B: updateWalkinTodayButton ──
        function updateWalkinTodayButton() {
            if (!walkinTodayOnlyBtn) return
            walkinTodayOnlyBtn.textContent = walkinShowTodayOnly ? 'Today only' : 'All dates'
            ;['bg-green-600', 'text-white', 'border-green-600'].forEach(function (c) { walkinTodayOnlyBtn.classList.toggle(c, walkinShowTodayOnly) })
            ;['bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50'].forEach(function (c) { walkinTodayOnlyBtn.classList.toggle(c, !walkinShowTodayOnly) })
        }

        function safeIsoParts(raw) {
            var value = String(raw || '')
            if (!value) return { date: '', time: '' }
            if (value.indexOf('T') !== -1) value = value.replace('T', ' ')
            return {
                date: value.slice(0, 10),
                time: value.slice(11, 16)
            }
        }

        function personName(person, fallback) {
            var parts = person ? [person.firstname, person.middlename, person.lastname] : []
            var name = parts.filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            return name || fallback || '-'
        }

        function ageFromBirthdate(value) {
            var raw = String(value || '').slice(0, 10)
            if (!/^\d{4}-\d{2}-\d{2}$/.test(raw)) return ''
            var birth = new Date(raw + 'T00:00:00')
            if (isNaN(birth.getTime())) return ''
            var now = new Date()
            var age = now.getFullYear() - birth.getFullYear()
            var monthDiff = now.getMonth() - birth.getMonth()
            if (monthDiff < 0 || (monthDiff === 0 && now.getDate() < birth.getDate())) age -= 1
            return age >= 0 ? String(age) : ''
        }

        function loadWalkinConsultReceipt(frame, url) {
            if (!frame) return
            frame.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;}</style></head><body><div>Loading preview&hellip;</div></body></html>'
            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
            var headers = { 'Accept': 'text/html' }
            if (token) headers['Authorization'] = 'Bearer ' + token
            fetch(url, { method: 'GET', headers: headers })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
                .then(function (res) {
                    if (!res.ok || !res.html) {
                        if (typeof showToast === 'function') showToast('Failed to load the consultation summary.', 'error')
                        frame.srcdoc = ''
                        return
                    }
                    frame.srcdoc = res.html
                })
                .catch(function () {
                    if (typeof showToast === 'function') showToast('Network error while loading the consultation summary.', 'error')
                    frame.srcdoc = ''
                })
        }

        window.openWalkinConsultReceipt = function (txId) {
            if (!walkinConsultReceiptModal || !walkinConsultReceiptIframe || !txId) return
            walkinConsultReceiptModal.classList.remove('hidden')
            loadWalkinConsultReceipt(walkinConsultReceiptIframe, '{{ url('/print/consultations') }}/' + encodeURIComponent(String(txId)))
        }

        function closeWalkinConsultReceipt() {
            if (!walkinConsultReceiptModal) return
            walkinConsultReceiptModal.classList.add('hidden')
            if (walkinConsultReceiptIframe) walkinConsultReceiptIframe.srcdoc = ''
        }

        if (walkinConsultReceiptCloseBtn) {
            walkinConsultReceiptCloseBtn.addEventListener('click', closeWalkinConsultReceipt)
        }
        if (walkinConsultReceiptPrintBtn && walkinConsultReceiptIframe) {
            walkinConsultReceiptPrintBtn.addEventListener('click', function () {
                var iframeWin = walkinConsultReceiptIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }
        if (walkinConsultReceiptModal) {
            walkinConsultReceiptModal.addEventListener('click', function (e) {
                if (e.target === walkinConsultReceiptModal) closeWalkinConsultReceipt()
            })
        }

        if (!window.__receptionWalkInsKeydownBound) {
            window.__receptionWalkInsKeydownBound = true
            document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && walkinConsultReceiptModal && !walkinConsultReceiptModal.classList.contains('hidden')) {
                closeWalkinConsultReceipt()
            }
            })
        }

        function serviceSummary(appt) {
            var list = appt && Array.isArray(appt.services) ? appt.services : []
            var labels = list.map(function (item) {
                var name = String(item && item.service_name ? item.service_name : '').trim()
                var desc = String(item && item.description ? item.description : '').trim()
                if (!name) return ''
                return desc ? name + ' - ' + desc : name
            }).filter(Boolean)
            return labels.length ? labels.join(', ') : '-'
        }

        function statusText(appt) {
            var status = appt && appt.status ? String(appt.status) : ''
            if (!status) return '-'
            if (status === 'confirmed' && appt && appt.check_in_time) return 'checked-in'
            return status.replace(/_/g, ' ')
        }

        function statusBadgeClass(appt) {
            var status = normalizeText(appt && appt.status ? appt.status : '')
            if (status === 'completed') return 'border-green-200 bg-green-50 text-green-700'
            if (status === 'confirmed') return 'border-orange-200 bg-orange-50 text-orange-700'
            if (status === 'awaiting_payment') return 'border-purple-200 bg-purple-50 text-purple-700'
            if (status === 'cancelled') return 'border-rose-200 bg-rose-50 text-rose-700'
            if (status === 'no_show') return 'border-slate-200 bg-slate-100 text-slate-600'
            if (status === 'pending') return 'border-amber-200 bg-amber-50 text-amber-700'
            return 'border-slate-200 bg-slate-100 text-slate-600'
        }

        function showError(message) {
            if (!errorBox) return
            errorBox.textContent = message || ''
            errorBox.classList.toggle('hidden', !message)
        }

        // ── PATCH E: table rows ──
        function renderRows(rows) {
            if (!tableBody) return
            var list = Array.isArray(rows) ? rows : []
            if (!list.length) {
                tableBody.innerHTML = '<tr><td colspan="6" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No walk-in appointments found.</span></div></td></tr>'
                var pag = document.getElementById('receptionWalkInPagination')
                if (pag) pag.innerHTML = ''
                return
            }

            tableBody.innerHTML = list.map(function (appt) {
                var when = safeIsoParts(appt && appt.appointment_datetime ? appt.appointment_datetime : '')
                var patient = appt && appt.patient ? appt.patient : null
                var doctor = appt && appt.doctor ? appt.doctor : null
                var patientFallback = patient && patient.email ? String(patient.email) : ''
                var patientName = personName(patient, patientFallback)
                var doctorName = personName(doctor, doctor && doctor.email ? doctor.email : '-')
                var status = statusText(appt)
                var patientCell = (typeof window.userProfileLink === 'function' ? window.userProfileLink(patient, 'patient', patientName) : '') || escapeHtml(patientName)
                var doctorCell = (typeof window.userProfileLink === 'function' ? window.userProfileLink(doctor, 'doctor', doctorName) : '') || escapeHtml(doctorName)

                return '' +
                    '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-700 whitespace-nowrap">' + escapeHtml(mhoFormatTime(when.time)) + '</td>' +
                        '<td class="py-3 px-3 text-[0.8rem] font-semibold text-slate-800 min-w-[12rem]">' + patientCell + '</td>' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-500 truncate max-w-[18rem]" title="' + escapeHtml(serviceSummary(appt).replace(/"/g, '&quot;')) + '">' + escapeHtml(serviceSummary(appt)) + '</td>' +
                        '<td class="py-3 px-3 text-[0.78rem] text-slate-500 min-w-[12rem]">' + doctorCell + '</td>' +
                        '<td class="py-3 px-3 whitespace-nowrap"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-semibold border ' + statusBadgeClass(appt) + '">' + escapeHtml(status) + '</span></td>' +
                        '<td class="py-3 px-3 text-right whitespace-nowrap">' +
                            '<button type="button" class="walkin-see-history-btn inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap" data-patient-id="' + escapeHtml(patient && patient.user_id != null ? patient.user_id : '') + '" data-patient-name="' + escapeHtml(patientName) + '">Details &amp; history</button>' +
                        '</td>' +
                    '</tr>'
            }).join('')
            renderWalkinPagination()
        }

        // ── PATCH C: pagination ──
        function renderWalkinPagination() {
            var pag = document.getElementById('receptionWalkInPagination')
            if (!pag) return
            if (walkinTotal === 0 || walkinLastPage <= 1) { pag.innerHTML = ''; return }
            var cur = walkinCurrentPage, totalPages = walkinLastPage
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var inactive = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var disabled = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var active = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var first = Math.max(1, cur - 2), last = Math.min(totalPages, first + 4)
            first = Math.max(1, last - 4)
            var h = '<button type="button" class="' + (cur === 1 ? disabled : inactive) + '" data-walkin-page="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) { h += '<button type="button" class="' + inactive + '" data-walkin-page="1">1</button>'; if (first > 2) h += '<span class="px-1 text-slate-400">…</span>' }
            for (var i = first; i <= last; i++) h += '<button type="button" class="' + (i === cur ? active : inactive) + '" data-walkin-page="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
            if (last < totalPages) { if (last < totalPages - 1) h += '<span class="px-1 text-slate-400">…</span>'; h += '<button type="button" class="' + inactive + '" data-walkin-page="' + totalPages + '">' + totalPages + '</button>' }
            h += '<button type="button" class="' + (cur === totalPages ? disabled : inactive) + '" data-walkin-page="next"' + (cur === totalPages ? ' disabled' : '') + '>Next ›</button>'
            pag.innerHTML = h
            pag.querySelectorAll('button[data-walkin-page]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var p = b.getAttribute('data-walkin-page'), next = cur
                    if (p === 'prev' && cur > 1) next = cur - 1
                    else if (p === 'next' && cur < totalPages) next = cur + 1
                    else if (p !== 'prev' && p !== 'next') next = parseInt(p, 10) || cur
                    if (next === cur) return
                    walkinCurrentPage = next
                    loadHistory()
                })
            })
        }

        function renderWalkInCalendar() {
            if (!walkInCalDateGrid || !walkInCalMonthLabel) return
            var year = walkInCalMonth.getFullYear()
            var month = walkInCalMonth.getMonth()
            var first = new Date(year, month, 1)
            var firstDow = first.getDay()
            var daysIn = new Date(year, month + 1, 0).getDate()
            walkInCalMonthLabel.textContent = first.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })
            var today = new Date()
            today.setHours(0, 0, 0, 0)
            var cells = []
            for (var i = 0; i < firstDow; i++) cells.push('')
            for (var day = 1; day <= daysIn; day++) {
                var d = new Date(year, month, day)
                var iso = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
                var isPast = d.getTime() < today.getTime()
                var base = 'relative w-full rounded-lg text-[0.75rem] font-semibold border transition-colors flex items-center justify-center'
                var cls = base + ' ' + (isPast
                    ? 'bg-slate-100 text-slate-400 border-slate-200 hover:bg-slate-200'
                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50')
                var count = walkInMonthAppointments[iso] || 0
                var showBadge = count > 0
                var badgeCls = isPast ? 'bg-red-300' : 'bg-red-500'
                var badge = showBadge ? '<span class="absolute -top-1 -right-1 min-w-[14px] h-[14px] ' + badgeCls + ' text-white text-[0.5rem] leading-[14px] font-bold rounded-full px-0.5 text-center">' + count + '</span>' : ''
                cells.push('<button type="button" class="' + cls + '" data-date="' + iso + '">' + day + badge + '</button>')
            }
            var total = Math.ceil(cells.length / 7) * 7
            while (cells.length < total) cells.push('')
            walkInCalDateGrid.innerHTML = cells.map(function (html) {
                return html ? html : '<div></div>'
            }).join('')
        }

        function loadWalkInMonthAppointments() {
            if (typeof apiFetch !== 'function') return
            var y = walkInCalMonth.getFullYear()
            var m = walkInCalMonth.getMonth()
            var startDate = y + '-' + String(m + 1).padStart(2, '0') + '-01'
            var lastDay = new Date(y, m + 1, 0).getDate()
            var endDate = y + '-' + String(m + 1).padStart(2, '0') + '-' + String(lastDay).padStart(2, '0')
            apiFetch("{{ url('/api/appointments') }}?appointment_type=walk_in&start_date=" + encodeURIComponent(startDate) + "&end_date=" + encodeURIComponent(endDate) + "&per_page=200", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok) { walkInMonthAppointments = {}; renderWalkInCalendar(); return }
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    var map = {}
                    raw.forEach(function (a) {
                        if (!a || !a.appointment_datetime) return
                        if (String(a.status || '').toLowerCase() === 'cancelled') return
                        var d = new Date(a.appointment_datetime)
                        if (!isNaN(d.getTime())) {
                            var datePart = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
                            map[datePart] = (map[datePart] || 0) + 1
                        }
                    })
                    walkInMonthAppointments = map
                    renderWalkInCalendar()
                })
                .catch(function () {
                    walkInMonthAppointments = {}
                    renderWalkInCalendar()
                })
        }

        function wordPrefixMatch(value, query) {
            var source = normalizeText(value)
            var term = normalizeText(query)
            if (!term) return true
            if (!source) return false
            if (source.indexOf(term) === 0) return true
            return source.split(/\s+/).some(function (piece) { return piece.indexOf(term) === 0 })
        }

        function renderServiceResults() {
            if (!serviceResults || !serviceSearch) return
            var query = String(serviceSearch.value || '').trim()
            var filtered = (Array.isArray(services) ? services : []).filter(function (item) {
                return wordPrefixMatch(item && item.service_name ? item.service_name : '', query)
            }).slice(0, 25)

            if (!filtered.length) {
                serviceResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No services found.</div>'
            } else {
                serviceResults.innerHTML = filtered.map(function (item) {
                    var id = item && item.service_id != null ? item.service_id : ''
                    var name = item && item.service_name ? item.service_name : ('Service #' + id)
                    return '<button type="button" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-[0.78rem] text-slate-700" data-service-id="' + escapeHtml(id) + '">' + escapeHtml(name) + '</button>'
                }).join('')
            }

            serviceResults.classList.remove('hidden')
        }

        function setServiceSelection(service) {
            if (serviceIdInput) {
                serviceIdInput.value = service && service.service_id != null ? String(service.service_id) : ''
            }
            if (serviceSearch) {
                serviceSearch.value = service && service.service_name ? String(service.service_name) : ''
                if (!service) serviceSearch.placeholder = 'All services'
            }
            if (serviceResults) serviceResults.classList.add('hidden')
        }

        function loadServices() {
            if (servicesLoaded || servicesLoading || typeof apiFetch !== 'function') return
            servicesLoading = true
            apiFetch("{{ url('/api/services') }}?per_page=15&service_type=both,walk_in", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok) return
                    services = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    servicesLoaded = true
                })
                .catch(function () {})
                .finally(function () {
                    servicesLoading = false
                })
        }

        function loadHistory(page) {
            if (typeof apiFetch !== 'function') return
            page = page || walkinCurrentPage
            walkinCurrentPage = page
            showError('')
            tableBody.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-[0.78rem] text-slate-400">Loading walk-in history…</td></tr>'
            var metaBox = document.getElementById('receptionWalkInHistoryMeta')
            if (metaBox) metaBox.textContent = 'Loading walk-in history…'

            var baseUrl = "{{ url('/api/appointments') }}" + '?per_page=10&appointment_type=walk_in'
            var order = sortSelect && sortSelect.value === 'oldest' ? 'oldest' : 'latest'
            baseUrl += '&order=' + encodeURIComponent(order)

            var rangeFrom = walkinDateFromEl && walkinDateFromEl.value ? walkinDateFromEl.value : ''
            var rangeTo = walkinDateToEl && walkinDateToEl.value ? walkinDateToEl.value : ''

            if (rangeFrom || rangeTo) {
                if (rangeFrom) baseUrl += '&start_date=' + encodeURIComponent(rangeFrom)
                if (rangeTo) baseUrl += '&end_date=' + encodeURIComponent(rangeTo)
            } else if (walkinFilterDate) {
                baseUrl += '&start_date=' + encodeURIComponent(walkinFilterDate)
                baseUrl += '&end_date=' + encodeURIComponent(walkinFilterDate)
            } else if (walkinShowTodayOnly) {
                var todayIso = formatLocalDateIso(new Date())
                baseUrl += '&start_date=' + encodeURIComponent(todayIso)
                baseUrl += '&end_date=' + encodeURIComponent(todayIso)
            }

            var search = searchInput ? normalizeText(searchInput.value) : ''
            if (search) baseUrl += '&search=' + encodeURIComponent(search)

            var serviceId = serviceIdInput && serviceIdInput.value ? parseInt(serviceIdInput.value, 10) : 0
            if (serviceId) baseUrl += '&service_id=' + encodeURIComponent(serviceId)

            var status = statusSelect && statusSelect.value ? String(statusSelect.value) : ''
            if (status) baseUrl += '&status=' + encodeURIComponent(status)

            baseUrl += '&unique_patients=1&page=' + encodeURIComponent(page)

            apiFetch(baseUrl, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok || !result.data || !Array.isArray(result.data.data)) {
                        finish({ data: [], current_page: page, last_page: 1, total: 0 })
                        return
                    }
                    finish(result.data)
                })
                .catch(function () {
                    finish({ data: [], current_page: page, last_page: 1, total: 0 })
                })

            function finish(d) {
                var rows = Array.isArray(d.data) ? d.data : []

                walkinCurrentPage = Math.min(page, d.last_page || 1)
                walkinLastPage = d.last_page || 1
                walkinTotal = d.total || rows.length

                renderRows(rows)
                // ── PATCH D: footer count text ──
                var scope = walkinFilterDate ? walkinFilterDate : (walkinShowTodayOnly ? 'today' : 'all dates')
                if (metaBox) metaBox.textContent = walkinTotal > 0
                    ? 'Showing ' + (((walkinCurrentPage - 1) * 10) + 1) + '–' + Math.min(walkinCurrentPage * 10, walkinTotal) + ' of ' + walkinTotal + ' · ' + scope
                    : 'No walk-ins · ' + scope
            }
        }

        // ── Patient history modal functions ──
        var historyPatientId = null
        var historyAppointments = []

        function openWalkinHistoryModal(patientId, patientName) {
            historyPatientId = patientId
            var subtitle = document.getElementById('receptionWalkInHistorySubtitle')
            if (subtitle) subtitle.textContent = patientName || 'Patient'
            var body = document.getElementById('receptionWalkInHistBody')
            if (body) body.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>'
            var detailBody = document.getElementById('receptionWalkInHistDetailBody')
            if (detailBody) detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>'
            var dateFrom = document.getElementById('receptionWalkInHistDateFrom')
            if (dateFrom) dateFrom.value = ''
            var dateTo = document.getElementById('receptionWalkInHistDateTo')
            if (dateTo) dateTo.value = ''
            var statusFilter = document.getElementById('receptionWalkInHistStatus')
            if (statusFilter) statusFilter.value = ''
            var typeFilter = document.getElementById('receptionWalkInHistType')
            if (typeFilter) typeFilter.value = 'walk_in'
            var overlay = document.getElementById('receptionWalkInHistoryOverlay')
            if (overlay) {
                overlay.classList.remove('hidden')
                overlay.classList.add('flex')
            }
            loadWalkinPatientHistory(patientId)
        }

        function closeWalkinHistoryModal() {
            var overlay = document.getElementById('receptionWalkInHistoryOverlay')
            if (overlay) {
                overlay.classList.add('hidden')
                overlay.classList.remove('flex')
            }
            historyPatientId = null
            historyAppointments = []
        }

        function loadWalkinPatientHistory(patientId) {
            if (!patientId) return
            apiFetch("{{ url('/api/appointments') }}?per_page=15&patient_id=" + patientId, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () { return { ok: false, data: null } })
                })
                .then(function (result) {
                    if (!result.ok) {
                        var body = document.getElementById('receptionWalkInHistBody')
                        if (body) body.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Failed to load history.</div>'
                        return
                    }
                    historyAppointments = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    var subtitle = document.getElementById('receptionWalkInHistorySubtitle')
                    if (subtitle) {
                        var first = historyAppointments[0]
                        var label = first && first.patient ? personName(first.patient, first.patient.email ? String(first.patient.email) : '') : 'Patient'
                        subtitle.textContent = label + ' - ' + historyAppointments.length + ' appointment(s)'
                    }
                    renderWalkinPatientHistory()
                })
                .catch(function () {
                    var body = document.getElementById('receptionWalkInHistBody')
                    if (body) body.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Network error loading history.</div>'
                })
        }

        function renderWalkinPatientHistory() {
            var body = document.getElementById('receptionWalkInHistBody')
            if (!body) return
            var filtered = historyAppointments.slice()

            var selDateFrom = document.getElementById('receptionWalkInHistDateFrom')
            var selDateTo = document.getElementById('receptionWalkInHistDateTo')
            var selStatus = document.getElementById('receptionWalkInHistStatus')
            var selType = document.getElementById('receptionWalkInHistType')
            var dateFromVal = selDateFrom ? selDateFrom.value : ''
            var dateToVal = selDateTo ? selDateTo.value : ''
            var statusVal = selStatus ? selStatus.value : ''
            var typeVal = selType ? selType.value : ''

            if (dateFromVal) filtered = filtered.filter(function (a) { return (a.appointment_datetime || '').slice(0, 10) >= dateFromVal })
            if (dateToVal) filtered = filtered.filter(function (a) { return (a.appointment_datetime || '').slice(0, 10) <= dateToVal })
            if (statusVal) filtered = filtered.filter(function (a) { return String(a.status || '') === statusVal })
            if (typeVal) filtered = filtered.filter(function (a) { return String(a.appointment_type || '') === typeVal })

            filtered.sort(function (a, b) {
                return ((b.appointment_datetime || '') > (a.appointment_datetime || '')) ? 1 : -1
            })

            if (!filtered.length) {
                body.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No matching appointments found.</div>'
                return
            }

            var html = ''
            filtered.forEach(function (a) {
                var dt = a.appointment_datetime ? mhoFormatDateTime(a.appointment_datetime) : '-'
                var doctor = a.doctor ? personName(a.doctor, '-') : '-'
                var typeLabel = a.appointment_type ? String(a.appointment_type).replace(/_/g, ' ') : '-'
                var services = Array.isArray(a.services) ? a.services : []
                var serviceParts = services.map(function (s) {
                    var name = String(s && s.service_name ? s.service_name : '').trim()
                    var desc = String(s && s.description ? s.description : '').trim()
                    var fee = s && s.price != null ? '\u20B1' + String(s.price) : ''
                    var parts = [name]
                    if (desc) parts.push(desc)
                    if (fee) parts.push(fee)
                    return parts.join(' - ')
                }).filter(Boolean)
                var serviceInfo = ''
                if (serviceParts.length === 1) {
                    serviceInfo = serviceParts[0]
                } else if (serviceParts.length > 1) {
                    serviceInfo = serviceParts[0] + ' <span class="text-green-600 font-medium">...' + (serviceParts.length - 1) + ' more ›</span>'
                } else {
                    serviceInfo = 'No services'
                }
                html += '<div class="rounded-xl border border-slate-200 bg-white p-3 hover:border-green-200 transition-colors cursor-pointer walkin-history-row" data-appointment-id="' + a.appointment_id + '">' +
                    '<div class="flex items-center justify-between mb-1">' +
                        '<span class="text-[0.78rem] font-semibold text-slate-800">' + escapeHtml(dt) + '</span>' +
                        '<span class="inline-flex items-center gap-1.5">' +
                            '<span class="inline-flex items-center px-2 py-0.5 rounded text-[0.6rem] font-medium border ' + (String(typeLabel).toLowerCase().trim() === 'walk in' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-purple-50 text-purple-700 border-purple-200') + '">' + escapeHtml(typeLabel) + '</span>' +
                            '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] border ' + statusBadgeClass(a) + '">' + escapeHtml(statusText(a)) + '</span>' +
                        '</span>' +
                    '</div>' +
                    '<div class="text-[0.72rem] text-slate-500 mb-1">' + escapeHtml(doctor) + '</div>' +
                    '<div class="text-[0.68rem] text-slate-500 mb-1 truncate">' + serviceInfo + '</div>' +
                    '<button type="button" class="text-[0.7rem] font-semibold text-green-700 hover:text-green-800 walkin-history-details" data-appointment-id="' + a.appointment_id + '">View Details →</button>' +
                '</div>'
            })
            body.innerHTML = html

            body.querySelectorAll('.walkin-history-details').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    var apptId = this.getAttribute('data-appointment-id')
                    var found = historyAppointments.find(function (a) { return String(a.appointment_id) === apptId })
                    if (found) renderWalkinAppointmentDetail(found)
                })
            })
            body.querySelectorAll('.walkin-history-row').forEach(function (row) {
                row.addEventListener('click', function () {
                    var apptId = this.getAttribute('data-appointment-id')
                    var found = historyAppointments.find(function (a) { return String(a.appointment_id) === apptId })
                    if (found) renderWalkinAppointmentDetail(found)
                })
            })
        }

        function renderWalkinAppointmentDetail(appt) {
            var detailBody = document.getElementById('receptionWalkInHistDetailBody')
            if (!detailBody) return
            var dt = appt.appointment_datetime ? mhoFormatDateTime(appt.appointment_datetime) : '-'
            var tx = appt.transaction || null
            var services = Array.isArray(appt.services) ? appt.services : []
            var serviceRows = services.length ? services.map(function (s) {
                var sn = String(s && s.service_name ? s.service_name : '').trim()
                var sd = String(s && s.description ? s.description : '').trim()
                var sp = s && s.price != null ? '\u20B1' + String(s.price) : ''
                var parts = []
                if (sd) parts.push(escapeHtml(sd))
                if (sp) parts.push(escapeHtml(sp))
                return '<div class="text-[0.7rem] text-slate-800">' +
                    '<div class="font-semibold">' + escapeHtml(sn) + '</div>' +
                    (parts.length ? '<div class="text-slate-500">' + parts.join(' - ') + '</div>' : '') +
                '</div>'
            }).join('<div class="h-2"></div>') : '<div class="text-[0.72rem] text-slate-400">-</div>'
            var amount = tx ? (tx.amount || 0) : 0
            var discountAmount = tx ? (tx.discount_amount || 0) : 0
            var discountType = tx ? (tx.discount_type || 'none') : 'none'
            var net = parseFloat(amount) - parseFloat(discountAmount)
            var diagnosis = tx ? (tx.diagnosis || '-') : '-'
            var treatment = tx ? (tx.treatment_notes || '-') : '-'
            var doctorName = appt.doctor ? personName(appt.doctor, '-') : '-'
            var typeLabel = appt.appointment_type ? String(appt.appointment_type).replace(/_/g, ' ') : '-'
            var reason = appt.reason_for_visit ? escapeHtml(appt.reason_for_visit) : '<span class="text-slate-400">-</span>'

            var html = '<div class="space-y-3">' +
                (String(appt.status || '').toLowerCase().trim() === 'completed' && (tx ? (tx.transaction_id || tx.id || '') : '') ?
                    '<div class="text-right">' +
                        '<button type="button" class="text-[0.72rem] font-semibold text-green-700 hover:text-green-800 underline underline-offset-2" onclick="window.openWalkinConsultReceipt(\'' + String(tx.transaction_id || tx.id || '').replace(/'/g, "\\'") + '\')">Generate Consultation Summary</button>' +
                    '</div>' :
                '') +
                '<div class="rounded-xl border border-slate-200 bg-white p-3">' +
                    '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Appointment</div>' +
                    '<div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[0.78rem]">' +
                        '<div class="text-slate-500">Date & Time</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(dt) + '</div>' +
                        '<div class="text-slate-500">Doctor</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(doctorName) + '</div>' +
                        '<div class="text-slate-500">Type</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(typeLabel) + '</div>' +
                        '<div class="text-slate-500">Status</div>' +
                        '<div><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] border ' + statusBadgeClass(appt) + '">' + escapeHtml(statusText(appt)) + '</span></div>' +
                        '<div class="text-slate-500">Reason</div>' +
                        '<div class="text-slate-800">' + reason + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="rounded-xl border border-slate-200 bg-white p-3">' +
                    '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Services & Payment</div>' +
                    '<div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[0.78rem]">' +
                        '<div class="text-slate-500">Services</div>' +
                        '<div class="text-slate-800">' + serviceRows + '</div>' +
                        '<div class="text-slate-500">Gross Amount</div>' +
                        '<div class="text-slate-800 font-medium">₱' + escapeHtml(Number(amount).toFixed(2)) + '</div>' +
                        '<div class="text-slate-500">Discount (' + escapeHtml(discountType !== 'none' ? discountType.toUpperCase() : 'None') + ')</div>' +
                        '<div class="text-slate-800">−₱' + escapeHtml(Number(discountAmount).toFixed(2)) + '</div>' +
                        '<div class="text-slate-500 font-semibold">Net</div>' +
                        '<div class="text-slate-800 font-bold text-green-700">₱' + escapeHtml(net.toFixed(2)) + '</div>' +
                        '<div class="text-slate-500">Payment Mode</div>' +
                        '<div class="text-slate-800">' + (tx ? escapeHtml(tx.payment_mode || '-') : '-') + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="rounded-xl border border-slate-200 bg-white p-3">' +
                    '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Diagnosis & Treatment</div>' +
                    '<div class="text-[0.78rem] space-y-2">' +
                        '<div><span class="text-slate-500">Diagnosis:</span><br><span class="text-slate-800">' + escapeHtml(diagnosis) + '</span></div>' +
                        '<div><span class="text-slate-500">Treatment Notes:</span><br><span class="text-slate-800">' + escapeHtml(treatment) + '</span></div>' +
                    '</div>' +
                '</div>' +
                '<div id="walkinHistPrescriptionsWrap" class="rounded-xl border border-slate-200 bg-white p-3">' +
                    '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Prescriptions & Medicines</div>' +
                    '<div class="text-[0.78rem] text-slate-400">Loading prescriptions…</div>' +
                '</div>' +
            '</div>'
            detailBody.innerHTML = html

            var txId = tx ? (tx.transaction_id || tx.id || '') : ''
            if (txId && typeof apiFetch === 'function') {
                apiFetch("{{ url('/api/prescriptions') }}?per_page=20&transaction_id=" + encodeURIComponent(txId), { method: 'GET' })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data }
                        }).catch(function () {
                            return { ok: response.ok, data: null }
                        })
                    })
                    .then(function (result) {
                        var wrap = document.getElementById('walkinHistPrescriptionsWrap')
                        if (!wrap) return
                        var items = (result && result.ok && result.data) ? (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])) : []
                        if (!items.length) {
                            wrap.innerHTML =
                                '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Prescriptions & Medicines</div>' +
                                '<div class="text-[0.78rem] text-slate-500">No prescriptions found.</div>'
                            return
                        }
                        var rxHtml = ''
                        items.forEach(function (rx) {
                            var rxDr = rx.doctor ? personName(rx.doctor, '-') : '-'
                            var rxDate = rx.prescribed_datetime ? String(rx.prescribed_datetime).replace('T', ' ').slice(0, 10) : '-'
                            var rxNotes = rx.notes ? escapeHtml(rx.notes) : ''
                            rxHtml += '<div class="border-b border-line pb-2 mb-2 last:border-0 last:pb-0 last:mb-0">' +
                                '<div class="flex items-center justify-between text-[0.72rem] text-slate-500 mb-1">' +
                                    '<span class="font-medium text-slate-700">' + escapeHtml(rxDate) + '</span>' +
                                    '<span>' + escapeHtml(rxDr) + '</span>' +
                                '</div>' +
                                (rxNotes ? '<div class="text-[0.72rem] text-slate-600 mb-1">' + rxNotes + '</div>' : '') +
                                '<div class="overflow-x-auto">' +
                                    '<table class="w-full text-[0.72rem] text-slate-700">' +
                                        '<thead>' +
                                            '<tr class="text-[0.6rem] uppercase tracking-wider text-slate-400 border-b border-slate-300">' +
                                                '<th class="py-1 pr-2 text-left">Medicine</th>' +
                                                '<th class="py-1 pr-2 text-left">Dosage</th>' +
                                                '<th class="py-1 pr-2 text-left">Frequency</th>' +
                                                '<th class="py-1 pr-0 text-left">Duration</th>' +
                                            '</tr>' +
                                        '</thead>' +
                                        '<tbody>'
                            var rxItems = Array.isArray(rx.items) ? rx.items : []
                            if (rxItems.length) {
                                rxItems.forEach(function (it) {
                                    var med = it.medicine || {}
                                    var medName = it.medicine_name || med.brand_name || med.generic_name || '-'
                                    rxHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                                        '<td class="py-1 pr-2 font-medium">' + escapeHtml(medName) + '</td>' +
                                        '<td class="py-1 pr-2">' + escapeHtml(it.dosage || '-') + '</td>' +
                                        '<td class="py-1 pr-2">' + escapeHtml(it.frequency || '-') + '</td>' +
                                        '<td class="py-1 pr-0">' + escapeHtml(it.duration || '-') + '</td>' +
                                    '</tr>'
                                })
                            } else {
                                rxHtml += '<tr><td colspan="4" class="py-1 text-slate-400">No items</td></tr>'
                            }
                            rxHtml += '</tbody></table></div></div>'
                        })
                        wrap.innerHTML =
                            '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Prescriptions & Medicines</div>' +
                            rxHtml
                    })
                    .catch(function () {
                        var wrap = document.getElementById('walkinHistPrescriptionsWrap')
                        if (wrap) {
                            wrap.innerHTML =
                                '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Prescriptions & Medicines</div>' +
                                '<div class="text-[0.78rem] text-slate-500">Failed to load prescriptions.</div>'
                        }
                    })
            } else {
                var wrap = document.getElementById('walkinHistPrescriptionsWrap')
                if (wrap) {
                    wrap.innerHTML =
                        '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Prescriptions & Medicines</div>' +
                        '<div class="text-[0.78rem] text-slate-500">No info.</div>'
                }
            }
        }

        loadServices()
        loadHistory()

        if (refreshBtn) {
            refreshBtn.addEventListener('click', function (e) {
                e.preventDefault()
                walkinCurrentPage = 1
                loadHistory()
            })
        }

        if (walkinTodayOnlyBtn) {
            updateWalkinTodayButton()
            walkinTodayOnlyBtn.addEventListener('click', function () {
                walkinShowTodayOnly = !walkinShowTodayOnly
                if (!walkinShowTodayOnly && walkinFilterDate) {
                    walkinFilterDate = ''
                    if (walkInDateHeader) walkInDateHeader.style.display = 'none'
                    if (walkInClearFilterBtn) walkInClearFilterBtn.style.display = 'none'
                }
                if (walkinDateFromEl) walkinDateFromEl.value = ''
                if (walkinDateToEl) walkinDateToEl.value = ''
                updateWalkinTodayButton()
                walkinCurrentPage = 1
                loadHistory()
            })
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                if (searchTimer) clearTimeout(searchTimer)
                searchTimer = setTimeout(function () {
                    walkinCurrentPage = 1
                    loadHistory()
                }, 250)
            })
        }

        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                walkinCurrentPage = 1
                loadHistory()
            })
        }

        if (statusSelect) {
            statusSelect.addEventListener('change', function () {
                walkinCurrentPage = 1
                loadHistory()
            })
        }

        if (serviceSearch) {
            serviceSearch.addEventListener('focus', function () {
                loadServices()
                renderServiceResults()
            })
            serviceSearch.addEventListener('input', function () {
                if (serviceIdInput && serviceIdInput.value) {
                    var chosen = services.find(function (item) {
                        return String(item && item.service_id) === String(serviceIdInput.value)
                    }) || null
                    var chosenName = chosen && chosen.service_name ? String(chosen.service_name) : ''
                    if (normalizeText(serviceSearch.value) !== normalizeText(chosenName)) {
                        setServiceSelection(null)
                        loadHistory()
                    }
                }
                loadServices()
                renderServiceResults()
            })
        }

        if (serviceResults) {
            serviceResults.addEventListener('click', function (e) {
                var button = e.target && e.target.closest ? e.target.closest('button[data-service-id]') : null
                if (!button) return
                var id = button.getAttribute('data-service-id') || ''
                var picked = services.find(function (item) {
                    return String(item && item.service_id) === String(id)
                }) || null
                setServiceSelection(picked)
                walkinCurrentPage = 1
                loadHistory()
            })
        }

        if (!window.__receptionWalkInsClickBound) {
            window.__receptionWalkInsClickBound = true
            document.addEventListener('click', function (e) {
            if (!serviceResults || !serviceSearch) return
            if (serviceSearch.contains(e.target) || serviceResults.contains(e.target)) return
            serviceResults.classList.add('hidden')
            })
        }

        tableBody.addEventListener('click', function (e) {
            var btn = e.target.closest('.walkin-see-history-btn')
            if (btn) {
                var pid = btn.getAttribute('data-patient-id')
                var pname = btn.getAttribute('data-patient-name')
                if (pid) openWalkinHistoryModal(pid, pname)
            }
        })

        var histOverlay = document.getElementById('receptionWalkInHistoryOverlay')
        var histClose = document.getElementById('receptionWalkInHistoryClose')
        if (histOverlay) {
            histOverlay.addEventListener('click', function (e) {
                if (e.target === histOverlay) closeWalkinHistoryModal()
            })
        }
        if (histClose) {
            histClose.addEventListener('click', closeWalkinHistoryModal)
        }

        var histDateFrom = document.getElementById('receptionWalkInHistDateFrom')
        var histDateTo = document.getElementById('receptionWalkInHistDateTo')
        var histStatus = document.getElementById('receptionWalkInHistStatus')
        var histType = document.getElementById('receptionWalkInHistType')
        if (histDateFrom) histDateFrom.addEventListener('change', renderWalkinPatientHistory)
        if (histDateTo) histDateTo.addEventListener('change', renderWalkinPatientHistory)
        if (histStatus) histStatus.addEventListener('change', renderWalkinPatientHistory)
        if (histType) histType.addEventListener('change', renderWalkinPatientHistory)

        if (walkInCalendarToggle && walkInTableArea && walkInCalendarArea) {
            walkInCalendarToggle.addEventListener('click', function () {
                walkInShowCalendar = !walkInShowCalendar
                if (walkInShowCalendar) {
                    walkInTableArea.classList.add('hidden')
                    walkInCalendarArea.classList.remove('hidden')
                    walkInCalendarToggle.classList.add('bg-green-600', 'text-white', 'border-green-600')
                    walkInCalendarToggle.classList.remove('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50', 'hover:border-slate-300')
                    if (walkInCalendarToggleText) walkInCalendarToggleText.textContent = 'Table view'
                    if (walkInDateHeader) walkInDateHeader.style.display = 'none'
                    if (walkInClearFilterBtn) walkInClearFilterBtn.style.display = 'none'
                    walkInCalMonth = new Date()
                    walkInCalMonth.setDate(1)
                    loadWalkInMonthAppointments()
                } else {
                    walkInCalendarArea.classList.add('hidden')
                    walkInTableArea.classList.remove('hidden')
                    walkInCalendarToggle.classList.remove('bg-green-600', 'text-white', 'border-green-600')
                    walkInCalendarToggle.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50', 'hover:border-slate-300')
                    if (walkInCalendarToggleText) walkInCalendarToggleText.textContent = 'Calendar view'
                    if (walkinFilterDate && walkInDateHeader && walkInClearFilterBtn) {
                        walkInDateHeader.style.display = ''
                        walkInClearFilterBtn.style.display = ''
                    }
                }
            })
        }

        if (walkInClearFilterBtn) {
            walkInClearFilterBtn.addEventListener('click', function () {
                walkinFilterDate = ''
                if (walkInDateHeader) walkInDateHeader.style.display = 'none'
                walkInClearFilterBtn.style.display = 'none'
                walkinCurrentPage = 1
                loadHistory()
            })
        }

        if (walkInCalDatePrev) {
            walkInCalDatePrev.addEventListener('click', function () {
                walkInCalMonth.setMonth(walkInCalMonth.getMonth() - 1)
                loadWalkInMonthAppointments()
            })
        }
        if (walkInCalDateNext) {
            walkInCalDateNext.addEventListener('click', function () {
                walkInCalMonth.setMonth(walkInCalMonth.getMonth() + 1)
                loadWalkInMonthAppointments()
            })
        }

        if (walkInCalDateGrid) {
            walkInCalDateGrid.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-date]') : null
                if (!btn || btn.disabled) return
                var dateIso = btn.getAttribute('data-date') || ''
                if (!dateIso) return
                walkinFilterDate = dateIso
                if (walkinDateFromEl) walkinDateFromEl.value = ''
                if (walkinDateToEl) walkinDateToEl.value = ''
                walkinCurrentPage = 1
                if (walkInDateHeader) {
                    var d = new Date(dateIso + 'T00:00:00')
                    var formatted = d.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' })
                    walkInDateHeader.textContent = 'Showing ' + formatted + ' Walk-ins'
                    walkInDateHeader.style.display = ''
                }
                if (walkInClearFilterBtn) walkInClearFilterBtn.style.display = ''
                if (walkInCalendarToggle && walkInTableArea && walkInCalendarArea) {
                    walkInShowCalendar = false
                    walkInCalendarArea.classList.add('hidden')
                    walkInTableArea.classList.remove('hidden')
                    walkInCalendarToggle.classList.remove('bg-green-600', 'text-white', 'border-green-600')
                    walkInCalendarToggle.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50', 'hover:border-slate-300')
                    if (walkInCalendarToggleText) walkInCalendarToggleText.textContent = 'Calendar view'
                }
                loadHistory()
            })
        }

        walkInCalMonth = new Date()
        walkInCalMonth.setDate(1)
        if (walkInDateHeader) walkInDateHeader.style.display = 'none'
        if (walkInClearFilterBtn) walkInClearFilterBtn.style.display = 'none'
        if (walkInCalendarArea) walkInCalendarArea.classList.remove('hidden')
        if (walkInTableArea) walkInTableArea.classList.add('hidden')
        loadWalkInMonthAppointments()
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady)
    } else {
        onReady()
    }
})()
</script>

<script>
    ;(function () {
        function onReady() {
        var overlay = document.getElementById('receptionWalkInConfirmOverlay')
        var messageEl = document.getElementById('receptionWalkInConfirmMessage')
        var okBtn = document.getElementById('receptionWalkInConfirmOk')
        var cancelBtn = document.getElementById('receptionWalkInConfirmCancel')
        var reviewOverlay = document.getElementById('receptionWalkInReviewOverlay')
        var reviewTitleEl = document.getElementById('receptionWalkInReviewTitle')
        var reviewContentEl = document.getElementById('receptionWalkInReviewContent')
        var reviewOkBtn = document.getElementById('receptionWalkInReviewOk')
        var reviewCancelBtn = document.getElementById('receptionWalkInReviewCancel')
        var resolver = null
        var reviewResolver = null
        var timer = null
        var okDefaultHtml = okBtn ? okBtn.innerHTML : ''

        function close(result) {
            if (overlay) {
                overlay.classList.add('hidden')
                overlay.classList.remove('flex')
            }
            if (timer) {
                clearTimeout(timer)
                timer = null
            }
            if (okBtn) {
                okBtn.disabled = false
                okBtn.innerHTML = okDefaultHtml || 'Yes'
            }
            var r = resolver
            resolver = null
            if (typeof r === 'function') r(!!result)
        }

        function open(message, delayMs) {
            return new Promise(function (resolve) {
                if (!overlay || !messageEl || !okBtn || !cancelBtn) {
                    resolve(window.confirm(message || 'Are you sure?'))
                    return
                }
                if (timer) {
                    clearTimeout(timer)
                    timer = null
                }
                resolver = resolve
                messageEl.textContent = message || 'Are you sure?'
                var ms = delayMs != null ? parseInt(delayMs, 10) : 0
                if (isNaN(ms) || ms < 0) ms = 0
                okBtn.disabled = ms > 0
                if (ms > 0) {
                    okBtn.innerHTML = '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span><span>Yes</span></span>'
                    timer = setTimeout(function () {
                        okBtn.disabled = false
                        okBtn.textContent = 'Yes'
                        timer = null
                    }, ms)
                } else {
                    okBtn.textContent = 'Yes'
                }
                overlay.classList.remove('hidden')
                overlay.classList.add('flex')
            })
        }

        function closeReview(result) {
            if (reviewOverlay) {
                reviewOverlay.classList.add('hidden')
                reviewOverlay.classList.remove('flex')
            }
            var r = reviewResolver
            reviewResolver = null
            if (typeof r === 'function') r(!!result)
        }

        function openReview(title, details) {
            return new Promise(function (resolve) {
                if (!reviewOverlay || !reviewContentEl || !reviewOkBtn || !reviewCancelBtn) {
                    resolve(window.confirm('Please review details before continuing.'))
                    return
                }
                function esc(input) {
                    return String(input == null ? '' : input)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;')
                }
                reviewResolver = resolve
                if (reviewTitleEl) reviewTitleEl.textContent = title || 'Review Details'
                var rows = []
                var source = details && typeof details === 'object' ? details : {}
                Object.keys(source).forEach(function (key) {
                    rows.push('<li><strong class="font-semibold text-slate-800">' + esc(key) + ':</strong> ' + esc(source[key]) + '</li>')
                })
                reviewContentEl.innerHTML = '<ul class="space-y-1">' + rows.join('') + '</ul>'
                reviewOverlay.classList.remove('hidden')
                reviewOverlay.classList.add('flex')
            })
        }

        if (okBtn) okBtn.addEventListener('click', function () { close(true) })
        if (cancelBtn) cancelBtn.addEventListener('click', function () { close(false) })
        if (overlay) overlay.addEventListener('click', function (e) { if (e.target === overlay) close(false) })
        if (reviewOkBtn) reviewOkBtn.addEventListener('click', function () { closeReview(true) })
        if (reviewCancelBtn) reviewCancelBtn.addEventListener('click', function () { closeReview(false) })
        if (reviewOverlay) reviewOverlay.addEventListener('click', function (e) { if (e.target === reviewOverlay) closeReview(false) })

        window.receptionWalkInConfirm = open
        window.receptionWalkInReview = openReview
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady)
    } else {
        onReady()
    }
})()
</script>

<script>
    ;(function () {
        function onReady() {
        var accountPanel = document.getElementById('receptionWalkInPanelAccount')
        function accountQuery(selector) {
            return accountPanel ? accountPanel.querySelector(selector) : null
        }

        var form = accountQuery('#receptionWalkInAccountForm')
        var errorBox = accountQuery('#receptionWalkInAccountError')
        var successBox = accountQuery('#receptionWalkInAccountSuccess')
        var submitBtn = accountQuery('#receptionWalkInAccountSubmit')
        var submitSpinner = accountQuery('#receptionWalkInAccountSpinner')
        var submitLabel = accountQuery('#receptionWalkInAccountSubmitLabel')
        var patientSearch = accountQuery('#reception_walkin_patient_search')
        var patientPickerBtn = accountQuery('#reception_walkin_patient_picker_btn')
        var patientSelect = accountQuery('#reception_walkin_patient_id')
        var patientResults = accountQuery('#receptionWalkInPatientResults')
        var patientPreview = accountQuery('#receptionWalkInPatientPreview')
        var serviceSearch = accountQuery('#reception_walkin_service_search')
        var servicePickerBtn = accountQuery('#reception_walkin_service_picker_btn')
        var serviceIdsInput = accountQuery('#reception_walkin_service_ids')
        var serviceResults = accountQuery('#receptionWalkInServiceResults')
        var selectedServicesEl = accountQuery('#receptionWalkInSelectedServices')
        var doctorSearch = accountQuery('#reception_walkin_doctor_search')
        var doctorPickerBtn = accountQuery('#reception_walkin_doctor_picker_btn')
        var doctorSelect = accountQuery('#reception_walkin_doctor_id')
        var doctorResults = accountQuery('#receptionWalkInDoctorResults')
        var doctorPreview = accountQuery('#receptionWalkInDoctorPreview')
        var patientSummaryEmpty = accountQuery('#receptionWalkInPatientSummaryEmpty')
        var patientSummaryDetails = accountQuery('#receptionWalkInPatientSummaryDetails')
        var patientSummaryVisit = accountQuery('#receptionWalkInPatientSummaryVisit')
        var patientSummaryService = accountQuery('#receptionWalkInPatientSummaryService')
        var patientSummaryDoctor = accountQuery('#receptionWalkInPatientSummaryDoctor')
        var dateSelect = accountQuery('#reception_walkin_date_select')
        var dateInput = accountQuery('#reception_walkin_date')
        var dateLoadMore = accountQuery('#reception_walkin_date_load_more')
        var dateRangeHint = accountQuery('#reception_walkin_date_range_hint')
        var dateWrap = accountQuery('#receptionWalkInDateWrap')
        var dateTrigger = accountQuery('#receptionWalkInDateTrigger')
        var dateOverlay = accountQuery('#receptionWalkInDateOverlay')
        var dateGrid = accountQuery('#receptionWalkInDateGrid')
        var dateList = dateGrid
        var datePrevBtn = accountQuery('#receptionWalkInDatePrev')
        var dateNextBtn = accountQuery('#receptionWalkInDateNext')
        var dateMonthLabel = accountQuery('#receptionWalkInDateMonthLabel')
        var timeInput = accountQuery('#reception_walkin_time')
        var timeWrap = accountQuery('#receptionWalkInTimeWrap')
        var timeTrigger = accountQuery('#receptionWalkInTimeTrigger')
        var timeOverlay = accountQuery('#receptionWalkInTimeOverlay')
        var availableDaysEl = accountQuery('#reception_walkin_available_days')
        var timeSlotsEl = accountQuery('#reception_walkin_time_slots')
        var priorityInput = accountQuery('#reception_walkin_priority')
        var priorityHelp = accountQuery('#receptionWalkInPriorityHelp')
        var previousDoctorId = 0
        var previousServiceIds = []
        var previousServiceIdSet = {}
        var approvedVerificationType = ''
        var services = []
        var doctors = []
        var walkInQueueCounts = {}
        var servicesLoaded = false
        var servicesLoading = false
        var servicesLoadError = ''
        var popularServices = []
        var popularServicesLoaded = false
        var popularServicesLoading = false
        var popularServicesLoadError = ''
        var doctorsLoaded = false
        var doctorsLoading = false
        var doctorsLoadError = ''
        var doctorSchedules = []
        var doctorAvailableDaySet = {}
        var doctorAppointments = []
        var selectedSlotStart = null
        var slotMinutes = 60
        var patientSearchTimer = null
        var selectedPatient = null
        var walkInServiceSearchPage = 1
        var walkInServiceSearchResults = []
        var walkInServiceSearchHasMore = false
        var walkInServiceSearchQuery = ''
        var walkInServiceSearchLoading = false
        var walkInPatientSearchPage = 1
        var walkInPatientSearchResults = []
        var walkInPatientSearchHasMore = false
        var walkInPatientSearchQuery = ''
        var walkInPatientSearchLoading = false
        var receptionBrowseCacheKeyPrefix = 'reception_browse_cache:'
        var walkInDoctorSearchPage = 1
        var walkInDoctorSearchResults = []
        var walkInDoctorSearchHasMore = false
        var walkInDoctorSearchQuery = ''
        var walkInDoctorSearchLoading = false
        var selectedServices = []
        var selectedDoctor = null
        var dateCursorFirstIso = null
        var dateCursorLastIso = null
        var dateCursorIndex = 0
        var typeInput = accountQuery('#reception_walkin_type')
        var selectorOverlay = document.getElementById('receptionWalkInSelectorOverlay')
        var selectorCloseBtn = document.getElementById('receptionWalkInSelectorClose')
        var selectorTitle = document.getElementById('receptionWalkInSelectorTitle')
        var selectorSubtitle = document.getElementById('receptionWalkInSelectorSubtitle')
        var selectorSearch = document.getElementById('receptionWalkInSelectorSearch')
        var selectorRefreshBtn = document.getElementById('receptionWalkInSelectorRefreshBtn')
        var selectorListLabel = document.getElementById('receptionWalkInSelectorListLabel')
        var selectorListBody = document.getElementById('receptionWalkInSelectorListBody')
        var selectorDetailBody = document.getElementById('receptionWalkInSelectorDetailBody')
        var selectorCancelBtn = document.getElementById('receptionWalkInSelectorCancel')
        var selectorConfirmBtn = document.getElementById('receptionWalkInSelectorConfirm')
        var serviceFilterRow = document.getElementById('receptionWalkInServiceFilterRow')
        var serviceDeptFilter = document.getElementById('receptionWalkInServiceDeptFilter')
        var serviceDeptFilterDisplay = document.getElementById('receptionWalkInServiceDeptFilterDisplay')
        var serviceConsultFilter = document.getElementById('receptionWalkInServiceConsultFilter')
        var serviceConsultField = document.getElementById('receptionWalkInServiceConsultField')
        var serviceDeptPickerOverlay = document.getElementById('receptionWalkInServiceDeptPickerOverlay')
        var serviceDeptPickerSearch = document.getElementById('receptionWalkInServiceDeptPickerSearch')
        var serviceDeptPickerListBody = document.getElementById('receptionWalkInServiceDeptPickerListBody')
        var serviceDeptPickerClose = document.getElementById('receptionWalkInServiceDeptPickerClose')
        var serviceDeptPickerCancel = document.getElementById('receptionWalkInServiceDeptPickerCancel')
        var serviceDeptPickerClear = document.getElementById('receptionWalkInServiceDeptPickerClear')
        var serviceDeptOptions = []
        var selectorError = document.getElementById('receptionWalkInSelectorError')
        var doctorField = document.getElementById('receptionWalkInDoctorField')
        var walkInServiceCategoryFilter = 'consultation'
        var walkInServiceDeptFilter = ''
        var walkInServiceConsultFilter = ''
        var selectorMatchWrap = document.getElementById('receptionWalkInSelectorMatchWrap')
        var selectorMatchBtn = document.getElementById('receptionWalkInSelectorMatchBtn')
        var selectorMatchBar = document.getElementById('receptionWalkInSelectorMatchBar')
        var selectorMatchSummary = document.getElementById('receptionWalkInSelectorMatchSummary')
        var selectorMatchClearBtn = document.getElementById('receptionWalkInSelectorMatchClearBtn')

        var walkInPatientMatchCriteria = {}

        function walkInPatientMatchActive() {
            return Object.keys(walkInPatientMatchCriteria).length > 0
        }

        function setWalkInPatientMatchBar(criteria) {
            var active = !!criteria && Object.keys(criteria).length > 0
            if (selectorMatchBar) {
                selectorMatchBar.classList.toggle('hidden', !active)
                selectorMatchBar.classList.toggle('flex', active)
            }
            if (selectorMatchSummary) {
                var label = active && window.MhoPatientMatch ? window.MhoPatientMatch.summary(criteria) : ''
                selectorMatchSummary.textContent = label || 'Deep matching active'
            }
            if (selectorSearch) {
                selectorSearch.disabled = active
                selectorSearch.classList.toggle('opacity-60', active)
                selectorSearch.classList.toggle('cursor-not-allowed', active)
            }
        }

        if (selectorMatchBtn) {
            selectorMatchBtn.addEventListener('click', function () {
                if (!window.MhoPatientMatch) return
                window.MhoPatientMatch.open({
                    title: 'Match a patient',
                    subtitle: 'Fill in any details you know - only patients matching every filled field are returned.',
                    submitLabel: 'Match patients',
                    onSearch: function (criteria) {
                        walkInPatientMatchCriteria = criteria || {}
                        setWalkInPatientMatchBar(walkInPatientMatchCriteria)
                        if (selectorSearch) selectorSearch.value = ''
                        renderSelectorPatientList()
                    }
                })
            })
        }
        if (selectorMatchClearBtn) {
            selectorMatchClearBtn.addEventListener('click', function () {
                walkInPatientMatchCriteria = {}
                setWalkInPatientMatchBar(null)
                if (selectorSearch) selectorSearch.value = ''
                renderSelectorPatientList()
            })
        }

        function getReceptionBrowseCacheRoot() {
            if (typeof window === 'undefined') return {}
            if (!window.__receptionBrowseModalCache) window.__receptionBrowseModalCache = {}
            return window.__receptionBrowseModalCache
        }

        function getReceptionBrowseCacheEntry(key) {
            var root = getReceptionBrowseCacheRoot()
            if (!root[key]) {
                root[key] = {
                    items: [],
                    hasMore: false,
                    loaded: false,
                    promise: null
                }
            }
            return root[key]
        }

        function loadReceptionBrowseCacheEntry(key) {
            var entry = getReceptionBrowseCacheEntry(key)
            if (entry.loaded) return entry
            try {
                if (!window.sessionStorage) return entry
                var raw = window.sessionStorage.getItem(receptionBrowseCacheKeyPrefix + key)
                if (!raw) return entry
                var parsed = JSON.parse(raw)
                if (!parsed || !Array.isArray(parsed.items)) return entry
                if (parsed.saved_at && (Date.now() - parsed.saved_at) > (5 * 60 * 1000)) return entry
                entry.items = parsed.items.slice()
                entry.hasMore = !!parsed.hasMore
                entry.loaded = true
            } catch (e) {}
            return entry
        }

        function invalidateReceptionBrowseCache(key) {
            var entry = getReceptionBrowseCacheEntry(key)
            entry.items = []
            entry.hasMore = false
            entry.loaded = false
            entry.promise = null
            try {
                if (window.sessionStorage) window.sessionStorage.removeItem(receptionBrowseCacheKeyPrefix + key)
            } catch (e) {}
        }

        function saveReceptionBrowseCacheEntry(key, items, hasMore) {
            var entry = getReceptionBrowseCacheEntry(key)
            entry.items = Array.isArray(items) ? items.slice() : []
            entry.hasMore = !!hasMore
            entry.loaded = true
            try {
                if (!window.sessionStorage) return
                window.sessionStorage.setItem(receptionBrowseCacheKeyPrefix + key, JSON.stringify({
                    items: entry.items,
                    hasMore: entry.hasMore,
                    saved_at: Date.now()
                }))
            } catch (e) {}
        }

        function cloneBrowsePageResult(items, hasMore) {
            return {
                data: Array.isArray(items) ? items.slice() : [],
                hasMore: !!hasMore
            }
        }
        var selectorState = {
            type: '',
            items: [],
            activeItem: null,
            stagedServices: [],
            searchTimer: null,
            searchSeq: 0,
            mode: 'account'
        }

        function getAppointmentType() {
            return typeInput && typeInput.value ? String(typeInput.value) : 'walk_in'
        }

        function setSubmitting(isSubmitting) {
            if (submitBtn) submitBtn.disabled = !!isSubmitting
            if (submitSpinner) submitSpinner.classList.toggle('hidden', !isSubmitting)
            if (submitLabel) submitLabel.textContent = isSubmitting ? 'Creating…' : 'Create walk-in'
        }

        function showError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function showSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function normalizeText(value) {
            return String(value || '').trim().toLowerCase()
        }

        function localDateIso() {
            var now = new Date()
            var y = now.getFullYear()
            var m = String(now.getMonth() + 1).padStart(2, '0')
            var d = String(now.getDate()).padStart(2, '0')
            return y + '-' + m + '-' + d
        }

        function wordPrefixMatch(value, query) {
            var v = normalizeText(value || '')
            var q = normalizeText(query || '')
            if (!q) return true
            if (!v) return false
            if (v.indexOf(q) === 0) return true
            return v.split(/\s+/).some(function (part) { return part.indexOf(q) === 0 })
        }

        function extractServiceCategory(serviceName) {
            var s = String(serviceName || '').trim()
            if (!s) return ''
            var parts = s.split(':')
            return normalizeText(parts[0] || s)
        }

        function designationMatches(serviceCategory, doctorDesignation) {
            var a = normalizeText(serviceCategory)
            var b = normalizeText(doctorDesignation)
            if (!a || !b) return false
            return b.indexOf(a) !== -1 || a.indexOf(b) !== -1
        }

        function serviceCategoryOf(service) {
            var c = service && service.service_category != null ? String(service.service_category).trim().toLowerCase() : ''
            return c
        }

        function serviceDeptOf(service) {
            var d = service && service.service_dept != null ? String(service.service_dept).trim().toLowerCase() : ''
            return d
        }

        function serviceTypeAllowed(service) {
            if (!service) return false
            var t = String(service.service_type || '').trim().toLowerCase()
            return t === 'both' || t === 'walk_in' || t === 'walk-in' || t === 'walkin'
        }

        function consultationAnchorDept(stagedServices) {
            var staged = Array.isArray(stagedServices) ? stagedServices : []
            for (var i = 0; i < staged.length; i++) {
                var sv = staged[i]
                if (serviceCategoryOf(sv) === 'consultation' && serviceDeptOf(sv)) {
                    return serviceDeptOf(sv)
                }
            }
            return ''
        }

        function serviceMatchDept(serviceList) {
            var list = Array.isArray(serviceList) ? serviceList : []
            var anchor = consultationAnchorDept(list)
            if (anchor) return anchor
            for (var i = 0; i < list.length; i++) {
                var dept = serviceDeptOf(list[i])
                if (dept) return dept
            }
            for (var j = 0; j < list.length; j++) {
                var cat = extractServiceCategory(list[j] ? list[j].service_name : '')
                if (cat) return cat
            }
            return ''
        }

        function doctorMatchesServiceList(doctor, serviceList) {
            var list = Array.isArray(serviceList) ? serviceList : []
            if (!list.length) return true
            var dept = serviceMatchDept(list)
            if (!dept) return true
            return designationMatches(dept, doctor && doctor.designation)
        }

        function walkInServiceFilterPass(service, stagedServices) {
            if (!service) return false
            if (!serviceTypeAllowed(service)) return false
            var cat = serviceCategoryOf(service)
            if (walkInServiceCategoryFilter && cat !== walkInServiceCategoryFilter) return false
            if (walkInServiceDeptFilter && serviceDeptOf(service) !== walkInServiceDeptFilter) return false
            if (walkInServiceCategoryFilter === 'laboratory' && walkInServiceConsultFilter !== '' && (service.requires_consultation === true) !== (walkInServiceConsultFilter === '1')) return false
            var anchorDept = consultationAnchorDept(stagedServices)
            if (anchorDept && cat === 'consultation' && serviceDeptOf(service) !== anchorDept) return false
            return true
        }

        function fetchServiceDepartments() {
            if (typeof apiFetch !== 'function') return Promise.resolve([])
            var params = 'per_page=1&service_type=both,walk_in&with_departments=1'
            if (walkInServiceCategoryFilter) params += '&category=' + encodeURIComponent(walkInServiceCategoryFilter)
            if (walkInServiceCategoryFilter === 'laboratory' && walkInServiceConsultFilter !== '') params += '&requires_consultation=' + encodeURIComponent(walkInServiceConsultFilter)
            var anchor = consultationAnchorDept(selectorState.stagedServices)
            if (anchor) params += '&anchor_dept=' + encodeURIComponent(anchor)
            return apiFetch("{{ url('/api/services') }}?" + params, { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!res.ok) return []
                    return Array.isArray(res.data.departments) ? res.data.departments : []
                })
                .catch(function () { return [] })
        }

        function renderServiceDeptPickerList() {
            if (!serviceDeptPickerListBody) return
            var query = String(serviceDeptPickerSearch ? serviceDeptPickerSearch.value : '').trim().toLowerCase()
            var rows = query
                ? serviceDeptOptions.filter(function (d) { return d.toLowerCase().indexOf(query) !== -1 })
                : serviceDeptOptions
            if (!rows.length) {
                serviceDeptPickerListBody.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">' +
                    (query ? 'No department matches that search.' : 'No departments available for this selection.') + '</div>'
                return
            }
            var html = ''
            rows.forEach(function (dept) {
                var isSel = walkInServiceDeptFilter !== '' && walkInServiceDeptFilter === dept.toLowerCase()
                html += '<button type="button" class="w-full flex items-center gap-2 rounded-xl border px-3 py-2 text-left transition-colors rec-dept-option ' +
                    (isSel ? 'border-green-400 bg-green-50 ring-1 ring-green-200' : 'border-slate-200 bg-white hover:border-green-300 hover:bg-green-50/40') +
                    '" data-dept="' + escapeAttr(dept) + '">' +
                    '<span class="flex-1 min-w-0 truncate text-[0.8rem] text-slate-700">' + escapeHtml(dept) + '</span>' +
                    (isSel ? '<span class="shrink-0 text-[0.62rem] font-semibold uppercase tracking-widest text-green-600">Selected</span>' : '') +
                '</button>'
            })
            serviceDeptPickerListBody.innerHTML = html
            Array.prototype.forEach.call(serviceDeptPickerListBody.querySelectorAll('.rec-dept-option'), function (btn) {
                btn.onclick = function () {
                    setWalkInServiceDept(this.getAttribute('data-dept') || '')
                    closeServiceDeptPicker()
                    renderSelectorServiceList()
                }
            })
        }

        function setWalkInServiceDept(dept) {
            var next = String(dept || '').trim()
            walkInServiceDeptFilter = next ? next.toLowerCase() : ''
            if (serviceDeptFilter) serviceDeptFilter.value = next
            if (serviceDeptFilterDisplay) serviceDeptFilterDisplay.value = next
        }

        function openServiceDeptPicker() {
            if (serviceDeptPickerSearch) serviceDeptPickerSearch.value = ''
            if (serviceDeptPickerOverlay) {
                serviceDeptPickerOverlay.classList.remove('hidden')
                serviceDeptPickerOverlay.classList.add('flex')
            }
            if (serviceDeptPickerListBody) {
                serviceDeptPickerListBody.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">Loading departments&hellip;</div>'
            }
            fetchServiceDepartments().then(function (list) {
                serviceDeptOptions = list
                renderServiceDeptPickerList()
            })
            if (serviceDeptPickerSearch) serviceDeptPickerSearch.focus()
        }

        function closeServiceDeptPicker() {
            if (serviceDeptPickerOverlay) {
                serviceDeptPickerOverlay.classList.add('hidden')
                serviceDeptPickerOverlay.classList.remove('flex')
            }
        }

        function showSelectorServiceError(message) {
            if (!selectorError) return
            selectorError.textContent = message || ''
            if (message) {
                selectorError.classList.remove('hidden')
            } else {
                selectorError.classList.add('hidden')
            }
        }

        function appointmentRequiresDoctor() {
            var list = Array.isArray(selectedServices) ? selectedServices : []
            return list.some(function (s) { return serviceCategoryOf(s) === 'consultation' })
        }

        function syncDoctorRequirementUI() {
            if (!doctorField) return
            var isWalkIn = getAppointmentType() === 'walk_in'
            var hasSelectedServices = !!(selectedServices && selectedServices.length)
            var requiresDoctor = !isWalkIn || !hasSelectedServices || appointmentRequiresDoctor()
            doctorField.classList.toggle('hidden', !requiresDoctor)
            if (!requiresDoctor) {
                setDoctorSelection(null)
                if (doctorSearch) doctorSearch.disabled = true
                if (doctorPickerBtn) doctorPickerBtn.disabled = true
            } else {
                filterDoctorsByService()
            }
        }

        function escapeHtml(input) {
            var s = String(input == null ? '' : input)
            return s
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function escapeAttr(input) {
            return escapeHtml(input).replace(/`/g, '&#096;')
        }

        function patientDisplayName(patient) {
            if (!patient) return ''
            var name = [patient.firstname, patient.middlename, patient.lastname]
                .filter(function (v) { return String(v || '').trim() !== '' })
                .join(' ')
                .trim()
            if (!name) name = patient.email || ''
            return name
        }
        window.patientDisplayName = patientDisplayName

        function appointmentDoctorDisplayName(appointment) {
            if (!appointment) return '-'
            var doctor = appointment.doctor || null
            if (doctor) {
                var name = [doctor.firstname, doctor.middlename, doctor.lastname]
                    .filter(function (v) { return String(v || '').trim() !== '' })
                    .join(' ')
                    .trim()
                if (name) return name
                if (doctor.email) return doctor.email
            }
            return '-'
        }

        function selectedServicesLabel() {
            var list = Array.isArray(selectedServices) ? selectedServices : []
            if (!list.length) return ''
            if (list.length === 1) return serviceDisplayName(list[0]) || '1 service selected'
            return String(list.length) + ' services selected'
        }

        function syncSelectionTriggers() {
            if (patientSearch) patientSearch.value = selectedPatient ? patientDisplayName(selectedPatient) : ''
            if (serviceSearch) serviceSearch.value = selectedServicesLabel()
            if (doctorSearch) doctorSearch.value = selectedDoctor ? doctorDisplayName(selectedDoctor) : ''
            if (doctorPickerBtn) doctorPickerBtn.disabled = !(doctorSearch && !doctorSearch.disabled)
        }

        var selectorUserIcon = '' +
            '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                '<path d="M18 20a6 6 0 0 0-12 0"/>' +
                '<circle cx="12" cy="10" r="4"/>' +
                '<circle cx="12" cy="12" r="10"/>' +
            '</svg>'

        function profilePhotoUrl(record) {
            if (!record) return ''
            return String(record.prof_path_url || record.profile_photo_url || '').trim()
        }

        function renderProfileAvatar(record, labelText) {
            var photo = profilePhotoUrl(record)
            if (photo) {
                return '<img src="' + escapeAttr(photo) + '" alt="' + escapeAttr(labelText || '') + '" class="w-20 h-20 rounded-2xl object-cover border border-slate-200 bg-white">'
            }
            return '' +
                '<div class="w-20 h-20 rounded-2xl border border-slate-200 bg-white text-slate-400 flex items-center justify-center">' +
                    selectorUserIcon +
                '</div>'
        }

        function ageFromBirthdate(birthdate) {
            if (!birthdate) return ''
            var date = new Date(String(birthdate))
            if (isNaN(date.getTime())) return ''
            var today = new Date()
            var age = today.getFullYear() - date.getFullYear()
            var monthDiff = today.getMonth() - date.getMonth()
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < date.getDate())) {
                age -= 1
            }
            return age >= 0 ? String(age) : ''
        }

        function titleCase(value) {
            var raw = String(value || '').trim()
            if (!raw) return ''
            return raw.replace(/[_\-]+/g, ' ').replace(/\b\w/g, function (chr) { return chr.toUpperCase() })
        }

        function patientTypeLabel(patient) {
            return titleCase(patient && (patient.account_type || patient.patient_type || 'patient')) || 'Patient'
        }

        function dayChipLabel(key) {
            var map = {
                mon: 'Mon',
                tue: 'Tue',
                wed: 'Wed',
                thu: 'Thu',
                fri: 'Fri',
                sat: 'Sat',
                sun: 'Sun'
            }
            return map[String(key || '').toLowerCase()] || ''
        }

        function normalizeDayKey(raw) {
            var v = String(raw == null ? '' : raw).trim().toLowerCase()
            if (!v) return ''
            if (/^\d+$/.test(v)) {
                var n = parseInt(v, 10)
                var keys = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat']
                return keys[n] || ''
            }
            var map = {
                sun: 'sun', sunday: 'sun',
                mon: 'mon', monday: 'mon',
                tue: 'tue', tues: 'tue', tuesday: 'tue',
                wed: 'wed', wednesday: 'wed',
                thu: 'thu', thur: 'thu', thurs: 'thu', thursday: 'thu',
                fri: 'fri', friday: 'fri',
                sat: 'sat', saturday: 'sat'
            }
            if (map[v]) return map[v]
            var s3 = v.slice(0, 3)
            return map[s3] || ''
        }

        function doctorScheduleSummary(doctor) {
            var schedules = doctor && Array.isArray(doctor.doctor_schedules) ? doctor.doctor_schedules : []
            if (!schedules.length) return 'No schedule posted.'
            var order = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
            var unique = []
            schedules.forEach(function (entry) {
                var key = normalizeDayKey(entry && entry.day_of_week != null ? entry.day_of_week : '')
                if (key && unique.indexOf(key) === -1) unique.push(key)
            })
            unique.sort(function (a, b) { return order.indexOf(a) - order.indexOf(b) })
            if (!unique.length) return 'No schedule posted.'
            var ranges = []
            var start = unique[0]
            var previous = unique[0]
            for (var i = 1; i <= unique.length; i++) {
                var current = unique[i]
                var prevIndex = order.indexOf(previous)
                var currentIndex = order.indexOf(current)
                if (current && currentIndex === prevIndex + 1) {
                    previous = current
                    continue
                }
                ranges.push(start === previous ? dayChipLabel(start) : (dayChipLabel(start) + ' - ' + dayChipLabel(previous)))
                start = current
                previous = current
            }
            return ranges.join(', ')
        }

        function sameIdList(a, b) {
            var left = Array.isArray(a) ? a.slice().map(String).sort() : []
            var right = Array.isArray(b) ? b.slice().map(String).sort() : []
            if (left.length !== right.length) return false
            for (var i = 0; i < left.length; i++) {
                if (left[i] !== right[i]) return false
            }
            return true
        }

        function setSelectorOpen(isOpen) {
            if (!selectorOverlay) return
            selectorOverlay.classList.toggle('hidden', !isOpen)
            selectorOverlay.classList.toggle('flex', !!isOpen)
        }

        function closeSelectorModal() {
            if (selectorState.searchTimer) clearTimeout(selectorState.searchTimer)
            selectorState.searchTimer = null
            selectorState.searchSeq += 1
            selectorState.type = ''
            selectorState.items = []
            selectorState.activeItem = null
            selectorState.stagedServices = []
            if (selectorSearch) selectorSearch.value = ''
            showSelectorServiceError('')
            setSelectorOpen(false)
        }

        function setSelectorLoading(message) {
            if (!selectorListBody) return
            selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">' + escapeHtml(message || 'Loading records…') + '</div>'
        }

        function updateSelectorConfirmState() {
            if (!selectorConfirmBtn) return
            var hasSelection = false
            if (selectorState.type === 'service') {
                hasSelection = !!(selectorState.stagedServices && selectorState.stagedServices.length)
            } else {
                hasSelection = !!selectorState.activeItem
            }
            selectorConfirmBtn.disabled = !hasSelection
        }

        function renderSelectorPatientDetail(patient) {
            if (!selectorDetailBody) return
            if (!patient) {
                selectorDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a patient to view details.</div>'
                updateSelectorConfirmState()
                return
            }
            var name = patientDisplayName(patient)
            var age = ageFromBirthdate(patient.birthdate)
            selectorDetailBody.innerHTML = '' +
                '<div class="space-y-3">' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-4">' +
                        '<div class="flex items-start gap-3">' +
                            renderProfileAvatar(patient, name) +
                            '<div class="min-w-0 flex-1">' +
                                '<div class="text-[0.72rem] font-medium text-slate-500 mb-1">Patient</div>' +
                                '<div class="text-base font-semibold text-slate-900 break-words">' + escapeHtml(name) + '</div>' +
                                '<div class="mt-1 text-[0.78rem] text-slate-500">' + escapeHtml(patient && patient.email ? patient.email : '') + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-4">' +
                        '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Patient Summary</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' +
                            '<div class="text-slate-500">Age</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(age ? (age + ' years old') : '-') + '</div>' +
                            '<div class="text-slate-500">Date of Birth</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patient.birthdate ? String(patient.birthdate).slice(0, 10) : '-') + '</div>' +
                            '<div class="text-slate-500">Barangay</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patient.barangay_name || '-') + '</div>' +
                            '<div class="text-slate-500">Address</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patient.address || '-') + '</div>' +
                            '<div class="text-slate-500">Patient Type</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patientTypeLabel(patient)) + '</div>' +
                            '<div class="text-slate-500">Sex</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(titleCase(patient.sex || '-') || '-') + '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            updateSelectorConfirmState()
        }

        function renderSelectorServiceDetail() {
            if (!selectorDetailBody) return
            var list = Array.isArray(selectorState.stagedServices) ? selectorState.stagedServices : []
            if (!list.length) {
                selectorDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select one or more services to review them here.</div>'
                updateSelectorConfirmState()
                return
            }
            var html = '' +
                '<div class="space-y-3">' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-4">' +
                        '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Selected Services</div>' +
                        '<div class="text-[0.78rem] text-slate-500">' + escapeHtml(String(list.length)) + ' service(s) selected</div>' +
                    '</div>' +
                    '<div class="space-y-2">'
            list.forEach(function (service) {
                var meta = []
                if (service && service.duration_minutes != null) meta.push(String(service.duration_minutes) + ' min')
                if (service && service.price != null) meta.push('₱' + String(service.price))
                var sid = service && service.service_id != null ? String(service.service_id) : ''
                var svcCat = serviceCategoryOf(service)
                var svcCatBadge = svcCat === 'laboratory'
                    ? '<span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[0.65rem] font-semibold text-sky-700">Laboratory</span>'
                    : (svcCat === 'consultation' ? '<span class="inline-flex items-center rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-[0.65rem] font-semibold text-violet-700">Consultation</span>' : '')
                var svcDept = service && service.service_dept ? String(service.service_dept).trim() : ''
                var svcDeptBadge = svcDept
                    ? '<span class="inline-flex items-center rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[0.65rem] font-semibold text-slate-700">' + escapeHtml(svcDept) + ' Department</span>'
                    : ''
                var svcBadges = (svcCatBadge || svcDeptBadge)
                    ? '<div class="mt-1.5 flex flex-wrap gap-1">' + svcCatBadge + svcDeptBadge + '</div>'
                    : ''
                html += '' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-4">' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.82rem] font-semibold text-slate-900">' + escapeHtml(serviceDisplayName(service) || 'Service') + '</div>' +
                                '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || '-') + '</div>' +
                                svcBadges +
                            '</div>' +
                            '<button type="button" class="selector-service-remove shrink-0 inline-flex items-center justify-center w-6 h-6 rounded-md border border-slate-200 bg-white text-slate-400 hover:bg-red-50 hover:text-red-500 hover:border-red-200 transition-colors" data-service-id="' + escapeHtml(sid) + '" title="Remove service">' + (window.receptionWalkInsIconX || '') + '</button>' +
                        '</div>' +
                        '<div class="mt-2 text-[0.75rem] text-slate-600">' + escapeHtml(service && service.description ? service.description : 'No description provided.') + '</div>' +
                    '</div>'
            })
            html += '</div></div>'
            selectorDetailBody.innerHTML = html
            Array.prototype.forEach.call(selectorDetailBody.querySelectorAll('.selector-service-remove'), function (btn) {
                btn.addEventListener('click', function () {
                    var sid = this.getAttribute('data-service-id') || ''
                    selectorState.stagedServices = (selectorState.stagedServices || []).filter(function (entry) {
                        return String(entry && entry.service_id) !== sid
                    })
                    showSelectorServiceError('')
                    refreshSelectorServiceList()
                    renderSelectorServiceDetail()
                })
            })
            showSelectorServiceError('')
            updateSelectorConfirmState()
        }

        function renderSelectorDoctorDetail(doctor) {
            if (!selectorDetailBody) return
            if (!doctor) {
                selectorDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a doctor to view details.</div>'
                updateSelectorConfirmState()
                return
            }
            var name = 'Dr. ' + doctorDisplayName(doctor)
            selectorDetailBody.innerHTML = '' +
                '<div class="space-y-3">' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-4">' +
                        '<div class="flex items-start gap-3">' +
                            renderProfileAvatar(doctor, name) +
                            '<div class="min-w-0 flex-1">' +
                                '<div class="text-[0.72rem] font-medium text-slate-500 mb-1">Doctor</div>' +
                                '<div class="text-base font-semibold text-slate-900 break-words">' + escapeHtml(name) + '</div>' +
                                '<div class="mt-1 text-[0.78rem] text-slate-500">' + escapeHtml(doctor.designation || 'No designation') + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-4">' +
                        '<div class="text-[0.72rem] font-medium text-slate-500 mb-2">Doctor Summary</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' +
                            '<div class="text-slate-500">Full Name</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(name) + '</div>' +
                            '<div class="text-slate-500">Designation</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(doctor.designation || '-') + '</div>' +
                            '<div class="text-slate-500">Schedule</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(doctorScheduleSummary(doctor)) + '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            updateSelectorConfirmState()
        }

        function renderSelectorDetail() {
            if (selectorState.type === 'patient') {
                renderSelectorPatientDetail(selectorState.activeItem)
                return
            }
            if (selectorState.type === 'service') {
                renderSelectorServiceDetail()
                return
            }
            if (selectorState.type === 'doctor') {
                renderSelectorDoctorDetail(selectorState.activeItem)
                return
            }
            if (selectorDetailBody) {
                selectorDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a record to view details.</div>'
            }
            updateSelectorConfirmState()
        }

        function fetchWalkInPatients(query) {
            if (typeof apiFetch !== 'function') return Promise.resolve([])
            var url = "{{ url('/api/patients') }}?per_page=15&sort=desc"
            var trimmed = String(query || '').trim()
            if (trimmed) url += '&search=' + encodeURIComponent(trimmed)
            return apiFetch(url, { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok) return []
                    return result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                })
                .catch(function () { return [] })
        }

        function fetchWalkInPatientsPage(query, page, matchCriteria) {
            if (typeof apiFetch !== 'function') return Promise.resolve({ data: [], hasMore: false })
            var params = 'per_page=10&page=' + page + '&sort=desc'
            if (query) params += '&search=' + encodeURIComponent(query)
            if (matchCriteria) {
                Object.keys(matchCriteria).forEach(function (key) {
                    var value = String(matchCriteria[key] || '').trim()
                    if (value !== '') params += '&' + key + '=' + encodeURIComponent(value)
                })
            }
            return apiFetch("{{ url('/api/patients') }}?" + params, { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!res.ok) return { data: [], hasMore: false }
                    var items = Array.isArray(res.data.data) ? res.data.data : []
                    return {
                        data: items,
                        hasMore: (res.data.current_page || 1) < (res.data.last_page || 1)
                    }
                })
                .catch(function () { return { data: [], hasMore: false } })
        }

        function ensureWalkInPatientsLoaded() {
            var cacheKey = 'patients_latest'
            var cacheEntry = loadReceptionBrowseCacheEntry(cacheKey)
            if (cacheEntry.loaded) {
                walkInPatientSearchResults = Array.isArray(cacheEntry.items) ? cacheEntry.items.slice() : []
                walkInPatientSearchHasMore = !!cacheEntry.hasMore
                walkInPatientSearchQuery = ''
                walkInPatientSearchPage = 1
                fetchWalkInPatientsPage('', 1).then(function (result) {
                    saveReceptionBrowseCacheEntry(cacheKey, result.data, result.hasMore)
                    walkInPatientSearchResults = Array.isArray(result.data) ? result.data.slice() : []
                    walkInPatientSearchHasMore = !!result.hasMore
                    walkInPatientSearchQuery = ''
                    walkInPatientSearchPage = 1
                    if (selectorState && selectorState.type === 'patient' && typeof buildWalkInPatientList === 'function') {
                        buildWalkInPatientList(walkInPatientSearchResults, '', walkInPatientSearchHasMore)
                    }
                }).catch(function () {})
                return Promise.resolve(cloneBrowsePageResult(walkInPatientSearchResults, walkInPatientSearchHasMore))
            }
            if (cacheEntry.promise) {
                return cacheEntry.promise.then(function (result) {
                    walkInPatientSearchResults = Array.isArray(result.data) ? result.data.slice() : []
                    walkInPatientSearchHasMore = !!result.hasMore
                    walkInPatientSearchQuery = ''
                    walkInPatientSearchPage = 1
                    return cloneBrowsePageResult(walkInPatientSearchResults, walkInPatientSearchHasMore)
                })
            }
            cacheEntry.promise = fetchWalkInPatientsPage('', 1)
                .then(function (result) {
                    saveReceptionBrowseCacheEntry(cacheKey, result.data, result.hasMore)
                    walkInPatientSearchResults = Array.isArray(result.data) ? result.data.slice() : []
                    walkInPatientSearchHasMore = !!result.hasMore
                    walkInPatientSearchQuery = ''
                    walkInPatientSearchPage = 1
                    return cloneBrowsePageResult(walkInPatientSearchResults, walkInPatientSearchHasMore)
                })
                .finally(function () {
                    cacheEntry.promise = null
                })
            return cacheEntry.promise
        }

        function fetchWalkInDoctorsPage(query, page) {
            if (typeof apiFetch !== 'function') return Promise.resolve({ data: [], hasMore: false })
            var params = 'per_page=10&page=' + page
            if (query) params += '&search=' + encodeURIComponent(query)
            return apiFetch("{{ url('/api/doctors') }}?" + params, { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!res.ok) return { data: [], hasMore: false }
                    var items = Array.isArray(res.data.data) ? res.data.data : []
                    return {
                        data: items,
                        hasMore: (res.data.current_page || 1) < (res.data.last_page || 1)
                    }
                })
                .catch(function () { return { data: [], hasMore: false } })
        }

        function renderSelectorPatientList() {
            if (!selectorListBody) return
            var rawQuery = String(selectorSearch ? selectorSearch.value : '').trim()
            var query = normalizeText(rawQuery)
            var searchActive = !!query

            if (walkInPatientMatchActive()) {
                walkInPatientSearchQuery = ''
                walkInPatientSearchPage = 1
                setSelectorLoading('Matching patients…')
                fetchWalkInPatientsPage('', 1, walkInPatientMatchCriteria).then(function (result) {
                    if (selectorState.type !== 'patient') return
                    walkInPatientSearchResults = result.data
                    walkInPatientSearchHasMore = result.hasMore
                    buildWalkInPatientList(result.data, '', result.hasMore)
                    if (selectorListLabel) selectorListLabel.textContent = 'Match results'
                })
                return
            }

            if (searchActive) {
                walkInPatientSearchQuery = rawQuery
                walkInPatientSearchPage = 1
                setSelectorLoading('Searching patients…')
                fetchWalkInPatientsPage(rawQuery, 1).then(function (result) {
                    if (selectorState.type !== 'patient') return
                    if (String(selectorSearch ? selectorSearch.value : '').trim() !== rawQuery) return
                    walkInPatientSearchResults = result.data
                    walkInPatientSearchHasMore = result.hasMore
                    buildWalkInPatientList(result.data, rawQuery, result.hasMore)
                })
            } else {
                setSelectorLoading('Loading patients…')
                ensureWalkInPatientsLoaded().then(function (result) {
                    if (selectorState.type !== 'patient') return
                    buildWalkInPatientList(result.data, '', result.hasMore)
                })
            }
        }

        function buildWalkInPatientList(items, query, hasMore) {
            if (!selectorListBody) return
            selectorState.items = Array.isArray(items) ? items : []
            if (selectorListLabel) selectorListLabel.textContent = query ? 'Patient search results' : 'Latest patients'
            if (!selectorState.items.length) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No patients found.</div>'
                renderSelectorDetail()
                return
            }
            var html = ''
            selectorState.items.forEach(function (patient, idx) {
                var active = selectorState.activeItem && String(selectorState.activeItem.user_id) === String(patient.user_id)
                var inQueue = !!(patient.in_queue)
                var name = patientDisplayName(patient)
                var meta = []
                if (patient.email) meta.push(patient.email)
                if (patient.contact_number) meta.push(patient.contact_number)
                var cardClasses = 'reception-selector-patient w-full rounded-xl border px-3 py-3 text-left transition-colors '
                if (inQueue) {
                    cardClasses += 'border-slate-200 bg-slate-100 opacity-50 cursor-not-allowed'
                } else if (active) {
                    cardClasses += 'border-green-200 bg-green-50'
                } else {
                    cardClasses += 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50'
                }
                var badgeClasses = 'inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold border '
                var badgeText = ''
                if (inQueue) {
                    badgeClasses += 'border-amber-200 bg-amber-50 text-amber-700'
                    badgeText = 'On queue'
                } else if (active) {
                    badgeClasses += 'border-green-200 bg-white text-green-700'
                    badgeText = 'Selected'
                } else {
                    badgeClasses += 'border-slate-200 bg-slate-50 text-slate-500'
                    badgeText = 'Recent'
                }
                html += '' +
                    '<button type="button" class="' + cardClasses + '" data-index="' + idx + '"' + (inQueue ? ' disabled' : '') + '>' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.8rem] font-semibold text-slate-900 truncate">' + escapeHtml(name) + '</div>' +
                                '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || (patient && patient.email ? patient.email : '')) + '</div>' +
                            '</div>' +
                            '<span class="' + badgeClasses + '">' + badgeText + '</span>' +
                        '</div>' +
                    '</button>'
            })
            if (hasMore) {
                html += '<button type="button" id="walkInPatientLoadMoreBtn" class="w-full text-center py-2.5 mt-1 text-[0.75rem] font-semibold text-green-600 hover:text-green-700 hover:bg-green-50 rounded-lg border border-dashed border-slate-200 transition-colors">Load more patients</button>'
            }
            selectorListBody.innerHTML = html
            selectorState.items = items
            Array.prototype.forEach.call(selectorListBody.querySelectorAll('.reception-selector-patient'), function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-index') || '-1', 10)
                    selectorState.activeItem = selectorState.items[idx] || null
                    buildWalkInPatientList(selectorState.items, query, hasMore)
                    renderSelectorDetail()
                })
            })
            var loadMoreBtn = document.getElementById('walkInPatientLoadMoreBtn')
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', function () {
                    if (walkInPatientSearchLoading) return
                    walkInPatientSearchLoading = true
                    walkInPatientSearchPage++
                    var page = walkInPatientSearchPage
                    loadMoreBtn.textContent = 'Loading…'
                    loadMoreBtn.disabled = true
                    var matchActive = walkInPatientMatchActive()
                    fetchWalkInPatientsPage(walkInPatientSearchQuery, page, matchActive ? walkInPatientMatchCriteria : null).then(function (result) {
                        if (result.data.length) {
                            walkInPatientSearchResults = walkInPatientSearchResults.concat(result.data)
                        }
                        walkInPatientSearchHasMore = result.hasMore
                        walkInPatientSearchLoading = false
                        buildWalkInPatientList(walkInPatientSearchResults, walkInPatientSearchQuery, walkInPatientSearchHasMore)
                        if (matchActive && selectorListLabel) selectorListLabel.textContent = 'Match results'
                    })
                })
            }
            renderSelectorDetail()
        }

        function walkInServiceSourceList() {
            var query = normalizeText(selectorSearch ? selectorSearch.value : '')
            var srcServices, srcPrevIds, srcPrevIdSet
            if (selectorState.mode === 'guest') {
                var gd = window._guestData || {}
                srcServices = Array.isArray(gd.services) ? gd.services : []
                srcPrevIds = Array.isArray(gd.previousServiceIds) ? gd.previousServiceIds : []
                srcPrevIdSet = gd.previousServiceIdSet || {}
            } else {
                srcServices = (services || []).slice()
                srcPrevIds = previousServiceIds || []
                srcPrevIdSet = previousServiceIdSet || {}
            }
            var list = srcServices.slice()
            list = list.filter(function (service) {
                return walkInServiceFilterPass(service, selectorState.stagedServices)
            })
            if (query) {
                list = list.filter(function (service) {
                    if (!service) return false
                    var name = service.service_name || ''
                    var desc = service.description || ''
                    return wordPrefixMatch(name, query) || wordPrefixMatch(desc, query)
                })
            }
            list.sort(function (a, b) {
                var ai = a && a.service_id != null ? parseInt(a.service_id, 10) : 0
                var bi = b && b.service_id != null ? parseInt(b.service_id, 10) : 0
                return (isNaN(bi) ? 0 : bi) - (isNaN(ai) ? 0 : ai)
            })
            if (srcPrevIds && srcPrevIds.length) {
                var order = {}
                srcPrevIds.forEach(function (id, idx) { order[String(id)] = idx })
                var pinned = []
                var rest = []
                list.forEach(function (service) {
                    var sid = service && service.service_id != null ? String(service.service_id) : ''
                    if (sid && order[sid] != null) pinned.push(service)
                    else rest.push(service)
                })
                pinned.sort(function (a, b) {
                    return (order[String(a.service_id)] || 0) - (order[String(b.service_id)] || 0)
                })
                list = pinned.concat(rest)
            }
            return list.slice(0, 12)
        }

        function fetchWalkInServicesPage(query, page) {
            if (typeof apiFetch !== 'function') return Promise.resolve({ data: [], hasMore: false })
            var params = 'per_page=10&page=' + page + '&sort=created_desc&service_type=both,walk_in'
            if (query) params += '&search=' + encodeURIComponent(query)
            if (walkInServiceCategoryFilter) params += '&category=' + encodeURIComponent(walkInServiceCategoryFilter)
            if (walkInServiceDeptFilter) params += '&dept=' + encodeURIComponent(walkInServiceDeptFilter)
            if (walkInServiceCategoryFilter === 'laboratory' && walkInServiceConsultFilter !== '') params += '&requires_consultation=' + encodeURIComponent(walkInServiceConsultFilter)
            var anchor = consultationAnchorDept(selectorState.stagedServices)
            if (anchor) params += '&anchor_dept=' + encodeURIComponent(anchor)
            return apiFetch("{{ url('/api/services') }}?" + params, { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!res.ok) return { data: [], hasMore: false }
                    var items = Array.isArray(res.data.data) ? res.data.data : []
                    return {
                        data: items,
                        hasMore: (res.data.current_page || 1) < (res.data.last_page || 1)
                    }
                })
                .catch(function () { return { data: [], hasMore: false } })
        }

        function orderServiceListWithPrevious(list, prevIds) {
            var sorted = (Array.isArray(list) ? list : []).slice().sort(function (a, b) {
                var ai = a && a.service_id != null ? parseInt(a.service_id, 10) : 0
                var bi = b && b.service_id != null ? parseInt(b.service_id, 10) : 0
                return (isNaN(bi) ? 0 : bi) - (isNaN(ai) ? 0 : ai)
            })
            if (!prevIds || !prevIds.length) return sorted

            var order = {}
            prevIds.forEach(function (id, idx) { order[String(id)] = idx })
            var pinned = []
            var rest = []
            sorted.forEach(function (service) {
                var sid = service && service.service_id != null ? String(service.service_id) : ''
                if (sid && order[sid] != null) pinned.push(service)
                else rest.push(service)
            })
            pinned.sort(function (a, b) {
                return (order[String(a.service_id)] || 0) - (order[String(b.service_id)] || 0)
            })

            return pinned.concat(rest)
        }

        function renderSelectorServiceList() {
            if (!selectorListBody) return
            var rawQuery = String(selectorSearch ? selectorSearch.value : '').trim()
            var query = normalizeText(rawQuery)

            if (selectorState.mode === 'guest') {
                walkInServiceSearchQuery = ''
                walkInServiceSearchPage = 1
                var guestList = walkInServiceSourceList()
                walkInServiceSearchResults = guestList
                walkInServiceSearchHasMore = false
                buildSelectorServiceList(guestList, '', false)
                return
            }

            walkInServiceSearchQuery = rawQuery
            walkInServiceSearchPage = 1
            walkInServiceSearchLoading = true
            setSelectorLoading(query ? 'Searching services…' : 'Loading services…')
            fetchWalkInServicesPage(rawQuery, 1).then(function (result) {
                if (selectorState.type !== 'service') return
                if (String(selectorSearch ? selectorSearch.value : '').trim() !== rawQuery) return
                var visible = result.data.filter(function (service) {
                    return walkInServiceFilterPass(service, selectorState.stagedServices)
                })
                var list = orderServiceListWithPrevious(visible, previousServiceIds)
                walkInServiceSearchResults = list
                walkInServiceSearchHasMore = result.hasMore
                walkInServiceSearchLoading = false
                buildSelectorServiceList(list, rawQuery, result.hasMore)
            })
        }

        function refreshSelectorServiceList() {
            var visible = (walkInServiceSearchResults || []).filter(function (service) {
                return walkInServiceFilterPass(service, selectorState.stagedServices)
            })
            buildSelectorServiceList(visible, walkInServiceSearchQuery, walkInServiceSearchHasMore)
        }

        function serviceLoadMoreBtnHtml() {
            return '<button type="button" id="walkInServiceLoadMoreBtn" class="w-full text-center py-2.5 mt-1 text-[0.75rem] font-semibold text-green-600 hover:text-green-700 hover:bg-green-50 rounded-lg border border-dashed border-slate-200 transition-colors">Load more services</button>'
        }

        function bindSelectorServiceLoadMore() {
            var loadMoreBtn = document.getElementById('walkInServiceLoadMoreBtn')
            if (!loadMoreBtn) return
            loadMoreBtn.addEventListener('click', function () {
                if (walkInServiceSearchLoading) return
                walkInServiceSearchLoading = true
                walkInServiceSearchPage++
                loadMoreBtn.textContent = 'Loading…'
                loadMoreBtn.disabled = true
                fetchWalkInServicesPage(walkInServiceSearchQuery, walkInServiceSearchPage).then(function (result) {
                    if (selectorState.type !== 'service') {
                        walkInServiceSearchLoading = false
                        return
                    }
                    var visible = result.data.filter(function (service) {
                        return walkInServiceFilterPass(service, selectorState.stagedServices)
                    })
                    walkInServiceSearchResults = orderServiceListWithPrevious(walkInServiceSearchResults.concat(visible), previousServiceIds)
                    walkInServiceSearchHasMore = result.hasMore
                    walkInServiceSearchLoading = false
                    buildSelectorServiceList(walkInServiceSearchResults, walkInServiceSearchQuery, walkInServiceSearchHasMore)
                })
            })
        }

        function buildSelectorServiceList(items, query, hasMore) {
            if (!selectorListBody) return
            if (selectorListLabel) selectorListLabel.textContent = query ? 'Service search results' : 'Latest services'
            if (!items.length) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No services found.</div>' + (hasMore ? serviceLoadMoreBtnHtml() : '')
                selectorState.items = []
                bindSelectorServiceLoadMore()
                renderSelectorDetail()
                return
            }
            var html = ''
            items.forEach(function (service, idx) {
                var isSelected = (selectorState.stagedServices || []).some(function (entry) {
                    return String(entry && entry.service_id) === String(service && service.service_id)
                })
                var meta = []
                if (service && service.duration_minutes != null) meta.push(String(service.duration_minutes) + ' min')
                if (service && service.price != null) meta.push('₱' + String(service.price))
                var prevIdSet = selectorState.mode === 'guest' ? (window._guestData ? window._guestData.previousServiceIdSet : {}) : (previousServiceIdSet || {})
                var isLast = !!(prevIdSet[String(service.service_id)])
                var cat = serviceCategoryOf(service)
                var catBadge = cat === 'laboratory'
                    ? '<span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[0.65rem] font-semibold text-sky-700">Laboratory</span>'
                    : (cat === 'consultation' ? '<span class="inline-flex items-center rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-[0.65rem] font-semibold text-violet-700">Consultation</span>' : '')
                var dept = service && service.service_dept ? String(service.service_dept).trim() : ''
                var needsConsultation = !!(service && service.requires_consultation === true && cat === 'laboratory')
                var cardClass = isSelected
                    ? 'border-green-200 bg-green-50'
                    : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50'
                html += '' +
                    '<button type="button" class="reception-selector-service w-full rounded-xl border px-3 py-3 text-left transition-colors ' + cardClass + '" data-index="' + idx + '">' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.8rem] font-semibold text-slate-900 truncate">' + escapeHtml(serviceDisplayName(service) || 'Service') + '</div>' +
                                '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || '-') + '</div>' +
                                (dept ? '<div class="mt-1"><span class="inline-flex items-center rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[0.65rem] font-semibold text-slate-700">' + escapeHtml(dept) + ' Department</span></div>' : '') +
                                (service && service.description ? '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(service.description) + '</div>' : '') +
                            '</div>' +
                            '<div class="shrink-0 flex flex-col items-end gap-1">' +
                                (isLast ? '<span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[0.65rem] font-semibold text-amber-700">Last inquired</span>' : '') +
                                catBadge +
                                (needsConsultation ? '<span class="inline-flex items-center rounded-full border border-orange-200 bg-orange-50 px-2 py-0.5 text-[0.65rem] font-semibold text-orange-700">Requires consultation</span>' : '') +
                                '<span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[0.65rem] font-semibold ' + (isSelected ? 'border-green-200 bg-white text-green-700' : 'border-slate-200 bg-slate-50 text-slate-500') + '">' + (isSelected ? 'Selected' : 'Add') + '</span>' +
                            '</div>' +
                        '</div>' +
                    '</button>'
            })
            if (hasMore) {
                html += serviceLoadMoreBtnHtml()
            }
            selectorListBody.innerHTML = html
            selectorState.items = items
            Array.prototype.forEach.call(selectorListBody.querySelectorAll('.reception-selector-service'), function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-index') || '-1', 10)
                    var chosen = selectorState.items[idx] || null
                    if (!chosen || chosen.service_id == null) return
                    var key = String(chosen.service_id)
                    var exists = (selectorState.stagedServices || []).some(function (entry) {
                        return String(entry && entry.service_id) === key
                    })
                    if (exists) {
                        selectorState.stagedServices = (selectorState.stagedServices || []).filter(function (entry) {
                            return String(entry && entry.service_id) !== key
                        })
                        showSelectorServiceError('')
                    } else {
                        showSelectorServiceError('')
                        selectorState.stagedServices = (selectorState.stagedServices || []).concat([chosen])
                    }
                    refreshSelectorServiceList()
                    renderSelectorDetail()
                })
            })
            bindSelectorServiceLoadMore()
            renderSelectorDetail()
        }

        function walkInDoctorSourceList() {
            var srcSelectedServices, srcDoctorList, srcPreviousDoctorId
            if (selectorState.mode === 'guest') {
                var gd = window._guestData || {}
                srcSelectedServices = Array.isArray(gd.selectedServices) ? gd.selectedServices : []
                srcDoctorList = Array.isArray(gd.doctors) ? gd.doctors : []
                srcPreviousDoctorId = gd.previousDoctorId || 0
            } else {
                srcSelectedServices = selectedServices || []
                srcDoctorList = doctors || []
                srcPreviousDoctorId = previousDoctorId || 0
            }
            if (!srcSelectedServices || !srcSelectedServices.length) {
                return { needsService: true, list: [] }
            }
            var query = normalizeText(selectorSearch ? selectorSearch.value : '')
            var isGuest = selectorState.mode === 'guest'
            var type = isGuest ? 'walk_in' : getAppointmentType()
            var dateStr = type === 'walk_in'
                ? localDateIso()
                : ((dateSelect && dateSelect.value) ? String(dateSelect.value) : localDateIso())
            var dayKey = dayKeyFromDate(dateStr)
            var checkTime = type === 'walk_in'
                ? new Date().toTimeString().slice(0, 5)
                : (selectedSlotStart ? String(selectedSlotStart).slice(0, 5) : '')
            var list = (srcDoctorList || []).filter(function (doctor) {
                return doctorMatchesServiceList(doctor, srcSelectedServices)
            })
            if (query) {
                list = list.filter(function (doctor) {
                    var spec = doctor && doctor.designation ? doctor.designation : ''
                    return wordPrefixMatch(doctorDisplayName(doctor) + ' ' + spec, query)
                })
            }
            var enriched = list.map(function (doctor) {
                var isDoctorAvailable = doctor && doctor.is_available !== false
                var hasSchedule = !!dayKey && hasScheduleAtTime(doctor, dayKey, dateStr, checkTime)
                var isSelectable = isDoctorAvailable && hasSchedule
                var tag = ''
                if (!isDoctorAvailable) tag = 'Unavailable'
                else if (!hasSchedule) tag = 'No schedule on this time'
                else if (srcPreviousDoctorId && parseInt(doctor.user_id, 10) === srcPreviousDoctorId) tag = 'Last provider'
                return { doctor: doctor, isSelectable: isSelectable, tag: tag }
            })
            enriched.sort(function (a, b) {
                if (a.isSelectable !== b.isSelectable) return a.isSelectable ? -1 : 1
                if ((a.tag === 'Last provider') !== (b.tag === 'Last provider')) return a.tag === 'Last provider' ? -1 : 1
                return normalizeText(doctorDisplayName(a.doctor)).localeCompare(normalizeText(doctorDisplayName(b.doctor)))
            })
            return { needsService: false, list: enriched.slice(0, 10) }
        }

        function walkInDoctorEnrichItems(rawDoctors) {
            var srcSelectedServices, srcPreviousDoctorId
            if (selectorState.mode === 'guest') {
                var gd = window._guestData || {}
                srcSelectedServices = Array.isArray(gd.selectedServices) ? gd.selectedServices : []
                srcPreviousDoctorId = gd.previousDoctorId || 0
            } else {
                srcSelectedServices = selectedServices || []
                srcPreviousDoctorId = previousDoctorId || 0
            }
            var isGuest = selectorState.mode === 'guest'
            var type = isGuest ? 'walk_in' : getAppointmentType()
            var dateStr = type === 'walk_in'
                ? localDateIso()
                : ((dateSelect && dateSelect.value) ? String(dateSelect.value) : localDateIso())
            var dayKey = dayKeyFromDate(dateStr)
            var checkTime = type === 'walk_in'
                ? new Date().toTimeString().slice(0, 5)
                : (selectedSlotStart ? String(selectedSlotStart).slice(0, 5) : '')
            var list = (rawDoctors || []).filter(function (doctor) {
                return doctorMatchesServiceList(doctor, srcSelectedServices)
            })
            var enriched = list.map(function (doctor) {
                var isDoctorAvailable = doctor && doctor.is_available !== false
                var hasSchedule = !!dayKey && hasScheduleAtTime(doctor, dayKey, dateStr, checkTime)
                var isSelectable = isDoctorAvailable && hasSchedule
                var tag = ''
                if (!isDoctorAvailable) tag = 'Unavailable'
                else if (!hasSchedule) tag = 'No schedule on this time'
                else if (srcPreviousDoctorId && parseInt(doctor.user_id, 10) === srcPreviousDoctorId) tag = 'Last provider'
                return { doctor: doctor, isSelectable: isSelectable, tag: tag }
            })
            enriched.sort(function (a, b) {
                if (a.isSelectable !== b.isSelectable) return a.isSelectable ? -1 : 1
                if ((a.tag === 'Last provider') !== (b.tag === 'Last provider')) return a.tag === 'Last provider' ? -1 : 1
                return normalizeText(doctorDisplayName(a.doctor)).localeCompare(normalizeText(doctorDisplayName(b.doctor)))
            })
            return enriched
        }

        function renderSelectorDoctorList() {
            if (!selectorListBody) return
            var rawQuery = String(selectorSearch ? selectorSearch.value : '').trim()
            var query = normalizeText(rawQuery)
            var searchActive = !!query

            var srcSelectedServices
            if (selectorState.mode === 'guest') {
                srcSelectedServices = Array.isArray(window._guestData && window._guestData.selectedServices) ? window._guestData.selectedServices : []
            } else {
                srcSelectedServices = selectedServices || []
            }
            var needsService = !srcSelectedServices || !srcSelectedServices.length

            if (needsService) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a service first to load matching doctors.</div>'
                renderSelectorDetail()
                return
            }

            if (searchActive) {
                walkInDoctorSearchQuery = rawQuery
                walkInDoctorSearchPage = 1
                setSelectorLoading('Searching doctors…')
                fetchWalkInDoctorsPage(rawQuery, 1).then(function (result) {
                    if (selectorState.type !== 'doctor') return
                    if (String(selectorSearch ? selectorSearch.value : '').trim() !== rawQuery) return
                    var enriched = walkInDoctorEnrichItems(result.data)
                    walkInDoctorSearchResults = enriched
                    walkInDoctorSearchHasMore = result.hasMore
                    buildWalkInDoctorList(enriched, rawQuery, result.hasMore)
                    if (!selectorState.activeItem && enriched.length) {
                        selectorState.activeItem = enriched[0].doctor
                        renderSelectorDetail()
                    }
                })
            } else {
                walkInDoctorSearchQuery = ''
                walkInDoctorSearchPage = 1
                setSelectorLoading('Loading doctors…')
                var todayDate = localDateIso()
                var todayKey = dayKeyFromDate(todayDate)
                var nowTime = new Date().toTimeString().slice(0, 5)
                var filtered = (Array.isArray(doctors) ? doctors : []).filter(function (d) {
                    return doctorMatchesServiceList(d, srcSelectedServices)
                })
                var enriched = filtered.map(function (d) {
                    var hasSchedule = !!todayKey && hasScheduleAtTime(d, todayKey, todayDate, nowTime)
                    var isAvailable = d && d.is_available !== false
                    var tag = ''
                    if (!isAvailable) tag = 'Unavailable'
                    else if (!hasSchedule) tag = 'No schedule on this time'
                    return { doctor: d, isSelectable: isAvailable && hasSchedule, tag: tag }
                })
                walkInDoctorSearchResults = enriched
                walkInDoctorSearchHasMore = false
                buildWalkInDoctorList(enriched, '', false)

                if (!selectorState.activeItem && enriched.length) {
                    var firstSelectable = enriched.find(function (e) { return e.isSelectable })
                    if (firstSelectable) {
                        selectorState.activeItem = firstSelectable.doctor
                        renderSelectorDetail()
                    }
                }
            }
        }

        function buildWalkInDoctorList(items, query, hasMore) {
            if (!selectorListBody) return
            selectorState.items = Array.isArray(items) ? items : []
            if (selectorListLabel) selectorListLabel.textContent = query ? 'Doctor search results' : 'Latest doctors'
            if (!selectorState.items.length) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No doctors found.</div>'
                renderSelectorDetail()
                return
            }
            var html = ''
            selectorState.items.forEach(function (entry, idx) {
                var doctor = entry.doctor
                var isActive = selectorState.activeItem && String(selectorState.activeItem.user_id) === String(doctor.user_id)
                var docIdKey = String(doctor.user_id)
                var qCount = (walkInQueueCounts[docIdKey] != null) ? walkInQueueCounts[docIdKey] : (doctor.queue_count || 0)
                html += '' +
                    '<button type="button" class="reception-selector-doctor w-full rounded-xl border px-3 py-3 text-left transition-colors ' + (entry.isSelectable ? (isActive ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50') : 'border-line bg-slate-50 opacity-50 cursor-not-allowed') + '" data-index="' + idx + '"' + (entry.isSelectable ? '' : ' disabled') + '>' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.8rem] font-semibold text-slate-900 truncate">' + escapeHtml('Dr. ' + doctorDisplayName(doctor)) + '</div>' +
                                '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(doctor.designation || '-') + '</div>' +
                                '<div class="mt-1.5">' +
                                    '<span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[0.65rem] font-semibold text-blue-700">' +
                                        '<svg class="w-[11px] h-[11px]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>' +
                                        'Patients In Queue: <span class="min-w-[1rem] text-center" data-walkin-queue-count data-doctor-id="' + docIdKey + '">' + qCount + '</span>' +
                                    '</span>' +
                                '</div>' +
                            '</div>' +
                            (entry.tag ? '<span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[0.65rem] font-semibold ' + (entry.tag === 'Last provider' ? 'border-green-200 bg-white text-green-700' : 'border-slate-200 bg-white text-slate-500') + '">' + escapeHtml(entry.tag) + '</span>' : '') +
                        '</div>' +
                    '</button>'
            })
            if (hasMore) {
                html += '<button type="button" id="walkInDoctorLoadMoreBtn" class="w-full text-center py-2.5 mt-1 text-[0.75rem] font-semibold text-green-600 hover:text-green-700 hover:bg-green-50 rounded-lg border border-dashed border-slate-200 transition-colors">Load more doctors</button>'
            }
            selectorListBody.innerHTML = html
            selectorState.items = items
            Array.prototype.forEach.call(selectorListBody.querySelectorAll('.reception-selector-doctor'), function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-index') || '-1', 10)
                    selectorState.activeItem = selectorState.items[idx] ? selectorState.items[idx].doctor : null
                    buildWalkInDoctorList(selectorState.items, query, hasMore)
                    renderSelectorDetail()
                })
            })
            var loadMoreBtn = document.getElementById('walkInDoctorLoadMoreBtn')
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', function () {
                    if (walkInDoctorSearchLoading) return
                    walkInDoctorSearchLoading = true
                    walkInDoctorSearchPage++
                    var page = walkInDoctorSearchPage
                    loadMoreBtn.textContent = 'Loading…'
                    loadMoreBtn.disabled = true
                    fetchWalkInDoctorsPage(walkInDoctorSearchQuery, page).then(function (result) {
                        if (result.data.length) {
                            var enriched = walkInDoctorEnrichItems(result.data)
                            walkInDoctorSearchResults = walkInDoctorSearchResults.concat(enriched)
                        }
                        walkInDoctorSearchHasMore = result.hasMore
                        walkInDoctorSearchLoading = false
                        buildWalkInDoctorList(walkInDoctorSearchResults, walkInDoctorSearchQuery, walkInDoctorSearchHasMore)
                    })
                })
            }
            renderSelectorDetail()
        }

        function ensureWalkInServicesLoaded() {
            var cacheKey = 'walkin_services_latest'
            var cacheEntry = loadReceptionBrowseCacheEntry(cacheKey)
            if (cacheEntry.loaded) {
                services = Array.isArray(cacheEntry.items) ? cacheEntry.items.slice() : []
                servicesLoaded = true
                return Promise.resolve(services)
            }
            if (cacheEntry.promise) {
                return cacheEntry.promise.then(function (items) {
                    services = Array.isArray(items) ? items.slice() : []
                    servicesLoaded = true
                    return services
                })
            }
            if (typeof apiFetch !== 'function') return Promise.resolve([])
            servicesLoading = true
            cacheEntry.promise = apiFetch("{{ url('/api/services') }}?per_page=15", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok) return services || []
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    services = raw || []
                    servicesLoaded = true
                    saveReceptionBrowseCacheEntry(cacheKey, services, false)
                    return services
                })
                .catch(function () { return services || [] })
                .finally(function () {
                    servicesLoading = false
                    cacheEntry.promise = null
                })
            return cacheEntry.promise
        }

        function ensureWalkInDoctorsLoaded(forceRefresh) {
            var cacheKey = 'doctors_latest'
            if (forceRefresh) {
                try {
                    if (window.sessionStorage) window.sessionStorage.removeItem(receptionBrowseCacheKeyPrefix + cacheKey)
                } catch (e) {}
                var root = getReceptionBrowseCacheRoot()
                if (root[cacheKey]) root[cacheKey].loaded = false
            }
            var cacheEntry = loadReceptionBrowseCacheEntry(cacheKey)
            if (!forceRefresh && cacheEntry.loaded) {
                doctors = Array.isArray(cacheEntry.items) ? cacheEntry.items.slice() : []
                doctorsLoaded = true
                return Promise.resolve(doctors)
            }
            if (!forceRefresh && cacheEntry.promise) {
                return cacheEntry.promise.then(function (items) {
                    doctors = Array.isArray(items) ? items.slice() : []
                    doctorsLoaded = true
                    return doctors
                })
            }
            if (typeof apiFetch !== 'function') return Promise.resolve([])
            doctorsLoading = true
            cacheEntry.promise = apiFetch("{{ url('/api/doctors') }}?per_page=15", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok) return doctors || []
                    doctors = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    doctorsLoaded = true
                    saveReceptionBrowseCacheEntry(cacheKey, doctors, false)
                    return doctors
                })
                .catch(function () { return doctors || [] })
                .finally(function () {
                    doctorsLoading = false
                    cacheEntry.promise = null
                })
            return cacheEntry.promise
        }

        function openSelectorModal(type, mode) {
            selectorState.type = type
            selectorState.mode = mode || 'account'
            selectorState.items = []
            selectorState.activeItem = null
            selectorState.stagedServices = []
            showSelectorServiceError('')
            if (selectorSearch) selectorSearch.value = ''
            walkInPatientMatchCriteria = {}
            setWalkInPatientMatchBar(null)
            if (selectorMatchWrap) selectorMatchWrap.classList.toggle('hidden', type !== 'patient')
            if (type !== 'service' && serviceFilterRow) serviceFilterRow.classList.add('hidden')
            if (type === 'patient') {
                selectorState.activeItem = selectedPatient
                if (selectorTitle) selectorTitle.textContent = 'Select Patient'
                if (selectorSubtitle) selectorSubtitle.textContent = 'Choose from the most recently created patient records or search for another patient.'
                if (selectorSearch) selectorSearch.placeholder = 'Search patient by name, email, contact, or address'
                if (selectorConfirmBtn) selectorConfirmBtn.textContent = 'Select Patient'
                setSelectorOpen(true)
                setSelectorLoading('Loading patients…')
                ensureWalkInPatientsLoaded().then(function (result) {
                    if (selectorState.type !== 'patient') return
                    buildWalkInPatientList(result.data, '', result.hasMore)
                })
            } else if (type === 'service') {
                selectorState.stagedServices = Array.isArray(selectedServices) ? selectedServices.slice() : []
                if (selectorTitle) selectorTitle.textContent = 'Select Service/s'
                if (selectorSubtitle) selectorSubtitle.textContent = 'Choose one or more services from the latest records or search for another service.'
                if (selectorSearch) selectorSearch.placeholder = 'Search service name'
                if (selectorConfirmBtn) selectorConfirmBtn.textContent = 'Select Service/s'
                if (serviceFilterRow) serviceFilterRow.classList.remove('hidden')
                setSelectorOpen(true)
                setSelectorLoading('Loading services…')
                ensureWalkInServicesLoaded().then(function () {
                    if (selectorState.type !== 'service') return
                    renderSelectorServiceList()
                })
            } else if (type === 'doctor') {
                selectorState.activeItem = selectedDoctor
                if (selectorTitle) selectorTitle.textContent = 'Select Doctor'
                if (selectorSubtitle) selectorSubtitle.textContent = 'Choose from the most recently created matching doctors or search for another doctor.'
                if (selectorSearch) selectorSearch.placeholder = 'Search doctor name or designation'
                if (selectorConfirmBtn) selectorConfirmBtn.textContent = 'Select Doctor'
                setSelectorOpen(true)
                setSelectorLoading('Loading doctors…')
                ensureWalkInDoctorsLoaded(true).then(function () {
                    if (selectorState.type !== 'doctor') return
                    renderSelectorDoctorList()
                })
            } else {
                return
            }
            renderSelectorDetail()
            updateSelectorConfirmState()
            window.setTimeout(function () {
                if (selectorSearch && selectorState.type === type) selectorSearch.focus()
            }, 80)
        }

        function formatAppointmentVisitLabel(value) {
            if (!value) return 'No walk-in visit yet.'
            return mhoFormatDateTime(value)
        }

        function setPatientSummaryCard(summary) {
            if (!patientSummaryEmpty || !patientSummaryDetails || !patientSummaryVisit || !patientSummaryService || !patientSummaryDoctor) return
            if (!summary) {
                patientSummaryEmpty.textContent = 'No patient selected.'
                patientSummaryEmpty.classList.remove('hidden')
                patientSummaryDetails.classList.add('hidden')
                patientSummaryVisit.textContent = '-'
                patientSummaryService.textContent = '-'
                patientSummaryDoctor.textContent = '-'
                return
            }
            patientSummaryEmpty.classList.add('hidden')
            patientSummaryDetails.classList.remove('hidden')
            patientSummaryVisit.textContent = summary.lastVisit || '-'
            patientSummaryService.textContent = summary.serviceInquired || '-'
            patientSummaryDoctor.textContent = summary.doctor || '-'
        }

        function verificationTypeLabel(type) {
            var key = normalizeText(type || '')
            if (key === 'pwd') return 'PWD'
            if (key === 'pregnant') return 'Pregnant'
            if (key === 'senior') return 'Senior'
            if (key === 'hinterlands') return 'Hinterlands'
            if (key === 'none') return 'None'
            return ''
        }

        function priorityTypeLabel(level) {
            var value = parseInt(level, 10)
            if (value === 1) return 'Emergency'
            if (value === 2) return 'Priority'
            if (value === 5) return 'Regular'
            return ''
        }

        // A hinterlands-verified patient starts on the Priority lane. The level
        // is only pre-filled when reception has not chosen one, so the front
        // desk can still override it for the actual situation.
        function verificationPriorityLevel(type) {
            var key = normalizeText(type || '')
            if (key === 'hinterlands') return 2
            return null
        }

        function syncPriorityInputState() {
            if (!priorityInput) return
            var verificationType = normalizeText(approvedVerificationType || '')
            priorityInput.disabled = false
            if (getAppointmentType() !== 'walk_in') {
                if (priorityHelp) priorityHelp.textContent = 'Priority can be adjusted manually for this appointment.'
                return
            }

            if (verificationType && verificationType !== 'none') {
                var autoLevel = verificationPriorityLevel(verificationType)
                if (autoLevel !== null && !priorityInput.value) {
                    priorityInput.value = String(autoLevel)
                }
                if (priorityHelp) {
                    priorityHelp.textContent = autoLevel !== null
                        ? 'Verified hinterlands patient - Priority (2) is preselected and can still be changed.'
                        : 'Verified patient type: ' + verificationTypeLabel(verificationType) + '. Priority is still assigned manually.'
                }
                return
            }

            if (priorityHelp) priorityHelp.textContent = 'Reception manually assigns Emergency, Priority, or Regular based on the situation.'
        }

        function loadApprovedPatientVerification(patientId) {
            approvedVerificationType = ''
            syncPriorityInputState()

            if (!patientId || typeof apiFetch !== 'function') return
            apiFetch("{{ url('/api/patient-verifications') }}?patient_id=" + encodeURIComponent(patientId) + "&per_page=15", { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!res.ok) return
                    var list = res.data && Array.isArray(res.data.data) ? res.data.data : (Array.isArray(res.data) ? res.data : [])
                    var approved = list.find(function (v) { return String((v && v.status) || '').toLowerCase() === 'approved' })
                    // Hinterlands counts even while the ID is still pending, so
                    // the front desk gets the priority lane right away.
                    var hinterlands = list.find(function (v) { return normalizeText((v && v.type) || '') === 'hinterlands' })
                    approvedVerificationType = approved && approved.type ? String(approved.type) : (hinterlands ? 'hinterlands' : '')
                    syncPriorityInputState()
                })
                .catch(function () {})
        }

        function setPatientSelection(patient) {
            selectedPatient = patient || null
            if (patientSelect) patientSelect.value = patient && patient.user_id ? String(patient.user_id) : ''
            syncSelectionTriggers()
            previousDoctorId = 0
            previousServiceIds = []
            previousServiceIdSet = {}
            approvedVerificationType = ''
            if (priorityInput) priorityInput.value = ''
            syncPriorityInputState()
            setPatientSummaryCard(null)

            if (patientPreview) {
                if (!patient) {
                    patientPreview.innerHTML = ''
                    patientPreview.classList.add('hidden')
                } else {
                    var lines = []
                    var name = [patient.firstname, patient.middlename, patient.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                    if (!name) name = patient.email || ''
                    lines.push('<div class="text-[0.78rem] text-slate-700"><span class="font-semibold text-slate-800">Name:</span> ' + escapeHtml(name) + '</div>')
                    if (patient.birthdate) lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Birthdate:</span> ' + escapeHtml(String(patient.birthdate).slice(0, 10)) + '</div>')
                    if (patient.contact_number) lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Contact:</span> ' + escapeHtml(patient.contact_number) + '</div>')
                    if (patient.barangay_name) lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Barangay:</span> ' + escapeHtml(patient.barangay_name) + '</div>')
                    if (patient.address) lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Address:</span> ' + escapeHtml(patient.address) + '</div>')
                    patientPreview.innerHTML = lines.join('')
                    patientPreview.classList.remove('hidden')
                }
            }

            if (patientResults) {
                patientResults.innerHTML = ''
                patientResults.classList.add('hidden')
            }

            if (patient && patient.user_id) {
                setPatientSummaryCard({
                    lastVisit: 'Loading...',
                    serviceInquired: 'Loading...',
                    doctor: 'Loading...'
                })
                loadPreviousProvider(String(patient.user_id))
                loadApprovedPatientVerification(String(patient.user_id))
            }
        }

        function loadPreviousProvider(patientId) {
            if (!patientId || typeof apiFetch !== 'function') return
            apiFetch("{{ url('/api/appointments') }}?patient_id=" + encodeURIComponent(patientId) + "&appointment_type=walk_in&per_page=1&order=latest", { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!selectedPatient || String(selectedPatient.user_id || '') !== String(patientId)) return
                    if (!res.ok) {
                        setPatientSummaryCard({
                            lastVisit: 'No walk-in visit yet.',
                            serviceInquired: '-',
                            doctor: '-'
                        })
                        return
                    }
                    var list = res.data && Array.isArray(res.data.data) ? res.data.data : (Array.isArray(res.data) ? res.data : [])
                    var last = list && list.length ? list[0] : null
                    var docId = last && last.doctor_id != null ? parseInt(last.doctor_id, 10) : 0
                    previousDoctorId = (!docId || isNaN(docId)) ? 0 : docId

                    previousServiceIds = []
                    previousServiceIdSet = {}
                    var lastServices = last && Array.isArray(last.services) ? last.services : []
                    lastServices.forEach(function (s) {
                        var sid = s && s.service_id != null ? parseInt(s.service_id, 10) : 0
                        if (!sid || isNaN(sid)) return
                        if (previousServiceIdSet[String(sid)]) return
                        previousServiceIdSet[String(sid)] = true
                        previousServiceIds.push(sid)
                    })

                    var serviceText = lastServices
                        .map(function (service) { return serviceDisplayName(service) })
                        .filter(function (name) { return !!String(name || '').trim() })
                        .join(', ')

                    setPatientSummaryCard({
                        lastVisit: formatAppointmentVisitLabel(last && last.appointment_datetime ? last.appointment_datetime : ''),
                        serviceInquired: serviceText || '-',
                        doctor: appointmentDoctorDisplayName(last)
                    })

                    if (doctorSearch && doctorResults && !doctorResults.classList.contains('hidden')) {
                        searchDoctors(String(doctorSearch.value || '').trim())
                    }
                    if (serviceSearch && serviceResults && !serviceResults.classList.contains('hidden')) {
                        searchServices(String(serviceSearch.value || '').trim())
                    }
                })
                .catch(function () {
                    if (!selectedPatient || String(selectedPatient.user_id || '') !== String(patientId)) return
                    setPatientSummaryCard({
                        lastVisit: 'No walk-in visit yet.',
                        serviceInquired: '-',
                        doctor: '-'
                    })
                })
        }

        function renderPatientResults(items) {
            if (!patientResults) return
            var list = Array.isArray(items) ? items : []
            if (!list.length) {
                patientResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No patients found.</div>'
                patientResults.classList.remove('hidden')
                return
            }

            var html = ''
            list.forEach(function (p) {
                var name = [p.firstname, p.middlename, p.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                if (!name) name = p.email || ''
                var meta = [p.email, p.contact_number].filter(Boolean).join(' • ')
                html += '<button type="button" class="w-full text-left px-3 py-2 hover:bg-slate-50 border-b border-line last:border-0">' +
                    '<div class="text-[0.78rem] text-slate-800 font-semibold">' + escapeHtml(name) + '</div>' +
                    '<div class="text-[0.72rem] text-slate-500">' + (meta ? escapeHtml(meta) : '-') + '</div>' +
                '</button>'
            })
            patientResults.innerHTML = html
            patientResults.classList.remove('hidden')

            var buttons = patientResults.querySelectorAll('button')
            Array.prototype.forEach.call(buttons, function (btn, idx) {
                btn.addEventListener('click', function () {
                    var chosen = list[idx]
                    setPatientSelection(chosen)
                    if (patientSearch) patientSearch.value = patientDisplayName(chosen)
                })
            })
        }

        function searchPatients(query) {
            if (typeof apiFetch !== 'function') return
            apiFetch("{{ url('/api/patients') }}?per_page=15&sort=desc&search=" + encodeURIComponent(query), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok) {
                        renderPatientResults([])
                        return
                    }
                    var list = []
                    if (result.data && Array.isArray(result.data.data)) {
                        list = result.data.data
                    } else if (Array.isArray(result.data)) {
                        list = result.data
                    }
                    renderPatientResults(list)
                })
                .catch(function () {
                    renderPatientResults([])
                })
        }

        function serviceDisplayName(service) {
            if (!service) return ''
            return String(service.service_name || service.name || '').trim()
        }

        function serviceKey(service) {
            if (!service || service.service_id == null) return ''
            return String(service.service_id)
        }

        function serviceGroup(service) {
            if (!service) return ''
            var name = String(service.service_name || '').trim()
            if (!name) return ''
            var parts = name.split(':')
            var group = String(parts[0] || name).trim().toLowerCase()
            return group
        }

        function selectedServiceIds() {
            return (selectedServices || [])
                .map(function (s) { return parseInt(s && s.service_id != null ? s.service_id : 0, 10) })
                .filter(function (id) { return !!id && !isNaN(id) })
        }

        function syncServiceHiddenInput() {
            if (!serviceIdsInput) return
            var ids = selectedServiceIds()
            serviceIdsInput.value = ids.join(',')
        }

        function renderSelectedServices() {
            if (!selectedServicesEl) return
            var list = Array.isArray(selectedServices) ? selectedServices : []
            syncSelectionTriggers()
            if (!list.length) {
                var emptyMsg = document.getElementById('receptionWalkInSelectedServicesEmpty')
                if (emptyMsg) {
                    selectedServicesEl.innerHTML = ''
                    emptyMsg.style.display = ''
                    selectedServicesEl.appendChild(emptyMsg)
                } else {
                    selectedServicesEl.innerHTML = '<span id="receptionWalkInSelectedServicesEmpty" class="block py-2.5 text-[0.78rem] text-slate-400">No services selected yet.</span>'
                }
                return
            }

            selectedServicesEl.innerHTML = list.map(function (s) {
                var id = parseInt(s && s.service_id != null ? s.service_id : 0, 10)
                var name = String(s && s.service_name ? s.service_name : '').trim() || 'Service'
                var fee = s && s.price != null ? '\u20B1' + String(s.price) : ''
                var time = s && s.duration_minutes != null ? String(s.duration_minutes) + ' min' : ''
                var desc = s && s.description != null ? String(s.description).trim() : ''
                var parts = []
                if (fee) parts.push('<span class="text-emerald-600">' + escapeHtml(fee) + '</span>')
                if (time) parts.push('<span>' + escapeHtml(time) + '</span>')
                if (desc) parts.push('<span class="text-slate-500">' + escapeHtml(desc) + '</span>')
                return '' +
                    '<div class="flex items-center gap-2 py-2 border-b border-line last:border-0">' +
                        '<div class="flex-1 min-w-0">' +
                            '<div class="text-[0.78rem] text-slate-800 font-semibold truncate">' + escapeHtml(name) + '</div>' +
                            (parts.length ? '<div class="text-[0.68rem] text-slate-400">' + parts.join(' <span class="text-slate-300">|</span> ') + '</div>' : '') +
                        '</div>' +
                        '<button type="button" class="reception-remove-service shrink-0 inline-flex items-center justify-center w-6 h-6 rounded-md border border-slate-200 bg-white text-slate-400 hover:bg-red-50 hover:text-red-500 hover:border-red-200 transition-colors" data-service-id="' + escapeHtml(id) + '">' +
                            window.receptionWalkInsIconX +
                        '</button>' +
                    '</div>'
            }).join('')

            var buttons = selectedServicesEl.querySelectorAll('.reception-remove-service')
            Array.prototype.forEach.call(buttons, function (btn) {
                btn.addEventListener('click', function () {
                    var id = parseInt(btn.getAttribute('data-service-id') || '0', 10)
                    if (!id) return
                    selectedServices = (selectedServices || []).filter(function (s) {
                        return parseInt(s && s.service_id != null ? s.service_id : 0, 10) !== id
                    })
                    syncServiceHiddenInput()
                    renderSelectedServices()
                    filterDoctorsByService()
                    syncDoctorRequirementUI()
                    searchServices(String(serviceSearch && serviceSearch.value ? serviceSearch.value : '').trim())
                })
            })
        }

        function addService(service) {
            if (!service || service.service_id == null) return
            var key = serviceKey(service)
            if (!key) return
            var exists = (selectedServices || []).some(function (s) { return serviceKey(s) === key })
            if (exists) return

            selectedServices = (selectedServices || []).concat([service])
            syncServiceHiddenInput()
            renderSelectedServices()

            if (serviceResults) {
                serviceResults.innerHTML = ''
                serviceResults.classList.add('hidden')
            }
            if (serviceSearch) serviceSearch.value = ''
        }

        function renderServiceResults(items) {
            if (!serviceResults) return
            var list = Array.isArray(items) ? items : []

            list = list.filter(serviceTypeAllowed)

            if (selectedServices && selectedServices.length) {
                var base = serviceGroup(selectedServices[0])
                if (base) {
                    list = list.filter(function (s) {
                        return serviceGroup(s) === base
                    })
                }
            }

            if (previousServiceIds && previousServiceIds.length) {
                var order = {}
                previousServiceIds.forEach(function (id, idx) {
                    order[String(id)] = idx
                })
                var pinned = []
                var rest = []
                list.forEach(function (s) {
                    var sid = s && s.service_id != null ? String(s.service_id) : ''
                    if (sid !== '' && order[sid] != null) pinned.push(s)
                    else rest.push(s)
                })
                pinned.sort(function (a, b) {
                    return (order[String(a.service_id)] || 0) - (order[String(b.service_id)] || 0)
                })
                list = pinned.concat(rest)
            }

            if (!list.length) {
                serviceResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No services found.</div>'
                serviceResults.classList.remove('hidden')
                return
            }
            var html = ''
            list.slice(0, 12).forEach(function (s) {
                var name = String(s.service_name || '').trim() || 'Service'
                var isLast = !!(previousServiceIdSet && previousServiceIdSet[String(s.service_id)])
                var tag = isLast
                    ? '<span class="ml-2 inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Last inquired</span>'
                    : ''
                var meta = []
                if (s.duration_minutes != null) meta.push(String(s.duration_minutes) + ' min')
                if (s.price != null) meta.push('₱' + String(s.price))
                var desc = s.description != null ? String(s.description).trim() : ''
                html += '<button type="button" class="w-full text-left px-3 py-2 hover:bg-slate-50 border-b border-line last:border-0">' +
                    '<div class="text-[0.78rem] text-slate-800 font-semibold flex items-center justify-between gap-2">' +
                        '<span class="min-w-0 truncate">' + escapeHtml(name) + '</span>' +
                        tag +
                    '</div>' +
                    '<div class="text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || '-') + '</div>' +
                    (desc ? '<div class="mt-0.5 text-[0.72rem] text-slate-500">' + escapeHtml(desc) + '</div>' : '') +
                '</button>'
            })
            serviceResults.innerHTML = html
            serviceResults.classList.remove('hidden')

            var buttons = serviceResults.querySelectorAll('button')
            Array.prototype.forEach.call(buttons, function (btn, idx) {
                btn.addEventListener('click', function () {
                    var chosen = list[idx]
                    addService(chosen)
                    filterDoctorsByService()
                })
            })
        }

        function searchServices(query) {
            var q = normalizeText(query)
            var list = Array.isArray(services) ? services : []

            if (!q) {
                if (selectedServices && selectedServices.length) {
                    renderServiceResults(list)
                    return
                }

                var popularList = Array.isArray(popularServices) ? popularServices : []
                if (popularServicesLoaded && popularList.length) {
                    renderServiceResults(popularList.slice(0, 10))
                    return
                }

                if (servicesLoaded && list.length) {
                    renderServiceResults(list.slice(0, 10))
                    return
                }

                if (serviceResults) {
                    var isLoading = servicesLoading || popularServicesLoading
                    var hasLoadError = !isLoading && !servicesLoaded && !!servicesLoadError
                    var message = hasLoadError ? servicesLoadError : (isLoading ? 'Loading services…' : 'No services available.')
                    serviceResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">' + escapeHtml(message) + '</div>'
                    serviceResults.classList.remove('hidden')
                }
                return
            }
            var filtered = list.filter(function (s) {
                var name = normalizeText(s && s.service_name ? s.service_name : '')
                return wordPrefixMatch(name, q)
            })
            renderServiceResults(filtered)
        }

        function doctorDisplayName(doctor) {
            if (!doctor) return ''
            var parts = [doctor.firstname, doctor.middlename, doctor.lastname].filter(function (v) { return String(v || '').trim() !== '' })
            var name = parts.join(' ').trim()
            if (!name) name = 'Doctor #' + (doctor.user_id != null ? doctor.user_id : '')
            return name
        }
        window.doctorDisplayName = doctorDisplayName

        function setDoctorSelection(doctor) {
            selectedDoctor = doctor || null
            if (doctorSelect) doctorSelect.value = doctor && doctor.user_id ? String(doctor.user_id) : ''
            syncSelectionTriggers()

            if (doctorPreview) {
                if (!doctor) {
                    doctorPreview.innerHTML = ''
                    doctorPreview.classList.add('hidden')
                } else {
                    var lines = []
                    var name = [doctor.firstname, doctor.middlename, doctor.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                    if (!name) name = doctor.email || ''
                    var type = getAppointmentType()
                    var dateStr = type === 'walk_in'
                        ? localDateIso()
                        : ((dateSelect && dateSelect.value) ? String(dateSelect.value) : localDateIso())
                    var dayKey = dayKeyFromDate(dateStr)
                    var checkTime = type === 'walk_in'
                        ? new Date().toTimeString().slice(0, 5)
                        : (selectedSlotStart ? String(selectedSlotStart).slice(0, 5) : '')
                    var hasSchedule = !!dayKey && hasScheduleAtTime(doctor, dayKey, dateStr, checkTime)
                    var matchesService = doctorMatchesServiceList(doctor, selectedServices)

                    lines.push('<div class="text-[0.78rem] text-slate-700"><span class="font-semibold text-slate-800">Name:</span> ' + escapeHtml(name) + '</div>')
                    if (doctor.designation) lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Designation:</span> ' + escapeHtml(doctor.designation) + '</div>')
                    if (previousDoctorId && parseInt(doctor.user_id, 10) === previousDoctorId) lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Note:</span> Last provider</div>')
                    lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Availability:</span> ' + ((doctor.is_available !== false && hasSchedule) ? 'Available' : 'Unavailable') + '</div>')
                    if (selectedServices && selectedServices.length) lines.push('<div class="text-[0.7rem] text-slate-500"><span class="font-semibold text-slate-600">Service match:</span> ' + (matchesService ? 'Yes' : 'No') + '</div>')
                    doctorPreview.innerHTML = lines.join('')
                    doctorPreview.classList.remove('hidden')
                }
            }

            if (doctorResults) {
                doctorResults.innerHTML = ''
                doctorResults.classList.add('hidden')
            }

            var type = getAppointmentType()
            if (type !== 'walk_in') {
                clearAvailability()
                if (doctor && doctor.user_id) {
                    loadDoctorSchedulesAndAvailability(String(doctor.user_id), null)
                } else {
                    renderTimeSlots()
                }
            } else {
                renderTimeSlots()
            }
        }

        function doctorSchedulesForDay(doctor, dayKey, dateStr) {
            var list = doctor && doctor.doctor_schedules && Array.isArray(doctor.doctor_schedules) ? doctor.doctor_schedules : []
            var isToday = false
            if (dateStr) {
                var today = localDateIso()
                isToday = String(dateStr) === today
            }
            return list.filter(function (s) {
                if (!s) return false
                if (String(s.day_of_week || '').toLowerCase() !== String(dayKey || '').toLowerCase()) return false
                if (isToday && s.is_available === false) return false
                return true
            })
        }

        function hasScheduleAtTime(doctor, dayKey, dateStr, hhmm) {
            var slots = doctorSchedulesForDay(doctor, dayKey, dateStr)
            if (!hhmm) return slots.length > 0
            var t = minutesFromHHMM(String(hhmm || '').slice(0, 5))
            if (isNaN(t)) return slots.length > 0
            return slots.some(function (s) {
                var st = minutesFromHHMM(String(s.start_time || '').slice(0, 5))
                var en = minutesFromHHMM(String(s.end_time || '').slice(0, 5))
                if (isNaN(st) || isNaN(en)) return false
                return t >= st && t < en
            })
        }

        function renderDoctorResults(items) {
            if (!doctorResults) return
            var list = Array.isArray(items) ? items : []
            if (!list.length) {
                doctorResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No doctors found.</div>'
                doctorResults.classList.remove('hidden')
                return
            }
            var type = getAppointmentType()
            var dateStr = ''
            if (type === 'walk_in') {
                dateStr = localDateIso()
            } else {
                dateStr = (dateSelect && dateSelect.value) ? String(dateSelect.value) : localDateIso()
            }
            var dayKey = dayKeyFromDate(dateStr)
            var checkTime = ''
            if (type === 'walk_in') {
                checkTime = new Date().toTimeString().slice(0, 5)
            } else if (selectedSlotStart) {
                checkTime = String(selectedSlotStart).slice(0, 5)
            }

            var enriched = list.map(function (d) {
                var name = [d.firstname, d.middlename, d.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                if (!name) name = d.email || ''
                var spec = d && d.designation ? String(d.designation) : ''
                var isDoctorAvailable = d && d.is_available !== false
                var hasSchedule = !!dayKey && hasScheduleAtTime(d, dayKey, dateStr, checkTime)
                var isSelectable = isDoctorAvailable && hasSchedule
                var tag = ''
                if (!isDoctorAvailable) tag = 'Unavailable'
                else if (!hasSchedule) tag = 'No schedule on this time'
                else if (previousDoctorId && parseInt(d.user_id, 10) === previousDoctorId) tag = 'Last provider'
                return {
                    d: d,
                    name: name,
                    spec: spec,
                    isSelectable: isSelectable,
                    tag: tag,
                }
            })

            enriched.sort(function (a, b) {
                if (a.isSelectable !== b.isSelectable) return a.isSelectable ? -1 : 1
                if ((a.tag === 'Last provider') !== (b.tag === 'Last provider')) return a.tag === 'Last provider' ? -1 : 1
                return normalizeText(a.name).localeCompare(normalizeText(b.name))
            })

            var html = ''
            enriched.forEach(function (x) {
                var d = x.d
                var meta = [x.spec].filter(Boolean).join(' • ')
                var docIdKey = String(d.user_id)
                var qCount = (walkInQueueCounts[docIdKey] != null) ? walkInQueueCounts[docIdKey] : (d.queue_count || 0)
                html += '<button type="button" class="w-full text-left px-3 py-2 border-b border-line last:border-0 flex items-start justify-between gap-3 ' + (x.isSelectable ? 'hover:bg-slate-50' : 'bg-slate-50/60 cursor-not-allowed') + '" ' + (x.isSelectable ? '' : 'disabled') + '>' +
                    '<div class="min-w-0">' +
                        '<div class="text-[0.78rem] text-slate-800 font-semibold">' + escapeHtml('Dr. ' + x.name) + '</div>' +
                        '<div class="text-[0.72rem] text-slate-500">#' + escapeHtml(d.user_id) + (meta ? ' • ' + escapeHtml(meta) : '') + '</div>' +
                        '<div class="mt-1.5">' +
                            '<span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[0.65rem] font-semibold text-blue-700">' +
                                '<svg class="w-[11px] h-[11px]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>' +
                                'Patients In Queue: <span class="min-w-[1rem] text-center" data-walkin-queue-count data-doctor-id="' + docIdKey + '">' + qCount + '</span>' +
                            '</span>' +
                        '</div>' +
                    '</div>' +
                    (x.tag
                        ? '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold ' + (x.tag === 'Last provider' ? 'bg-green-500/10 text-green-700 border border-green-200' : 'bg-slate-100 text-slate-500 border border-slate-200') + '">' + escapeHtml(x.tag) + '</span>'
                        : '') +
                '</button>'
            })
            doctorResults.innerHTML = html
            doctorResults.classList.remove('hidden')

            var buttons = doctorResults.querySelectorAll('button')
            Array.prototype.forEach.call(buttons, function (btn, idx) {
                btn.addEventListener('click', function () {
                    var chosen = enriched[idx] ? enriched[idx].d : null
                    if (!chosen) return
                    setDoctorSelection(chosen)
                    if (doctorSearch) doctorSearch.value = doctorDisplayName(chosen)
                })
            })
        }

        function filterDoctorsByService() {
            var list = Array.isArray(doctors) ? doctors : []
            if (!selectedServices || !selectedServices.length) {
                if (doctorSearch) doctorSearch.disabled = true
                setDoctorSelection(null)
                if (doctorSearch) doctorSearch.value = ''
                syncSelectionTriggers()
                if (doctorResults) doctorResults.classList.add('hidden')
                return
            }
            var filtered = list.filter(function (d) {
                return doctorMatchesServiceList(d, selectedServices)
            })
            if (doctorSearch) doctorSearch.disabled = false
            if (filtered.length === 1) {
                var candidate = filtered[0]
                var type = getAppointmentType()
                var dateStr = type === 'walk_in'
                    ? localDateIso()
                    : ((dateSelect && dateSelect.value) ? String(dateSelect.value) : localDateIso())
                var dayKey = dayKeyFromDate(dateStr)
                var checkTime = type === 'walk_in' ? new Date().toTimeString().slice(0, 5) : (selectedSlotStart ? String(selectedSlotStart).slice(0, 5) : '')
                var isSelectable = candidate && candidate.is_available !== false && !!dayKey && hasScheduleAtTime(candidate, dayKey, dateStr, checkTime)
                if (isSelectable) {
                    setDoctorSelection(candidate)
                    if (doctorSearch) doctorSearch.value = doctorDisplayName(candidate)
                } else {
                    setDoctorSelection(null)
                    if (doctorSearch) doctorSearch.value = ''
                }
            } else {
                if (selectedDoctor) {
                    var stillOk = filtered.some(function (d) { return String(d.user_id) === String(selectedDoctor.user_id) })
                    if (!stillOk) {
                        setDoctorSelection(null)
                        if (doctorSearch) doctorSearch.value = ''
                    }
                }
            }
            syncSelectionTriggers()
        }

        if (selectorSearch) {
            selectorSearch.addEventListener('input', function () {
                if (selectorState.searchTimer) clearTimeout(selectorState.searchTimer)
                if (selectorState.type === 'patient') {
                    if (walkInPatientMatchActive()) return
                    selectorState.searchTimer = window.setTimeout(function () {
                        renderSelectorPatientList()
                    }, 250)
                    return
                }
                if (selectorState.type === 'service') {
                    selectorState.searchTimer = window.setTimeout(function () {
                        renderSelectorServiceList()
                    }, 250)
                    return
                }
                if (selectorState.type === 'doctor') {
                    renderSelectorDoctorList()
                }
            })
        }

        var walkInCategoryButtons = Array.prototype.slice.call(document.querySelectorAll('.walkin-category-btn'))

        function setWalkInServiceCategory(category) {
            var next = String(category || '').trim().toLowerCase()
            if (next !== 'consultation' && next !== 'laboratory') next = 'consultation'
            walkInServiceCategoryFilter = next

            if (serviceConsultField) serviceConsultField.classList.toggle('hidden', next !== 'laboratory')
            setWalkInServiceConsultFilter(next === 'laboratory' ? walkInServiceConsultFilter : '')

            walkInCategoryButtons.forEach(function (btn) {
                var btnCategory = btn.getAttribute('data-walkin-category')
                var isActive = btnCategory === next
                var active = btnCategory === 'laboratory'
                    ? 'border-sky-200 bg-sky-50 text-sky-700'
                    : 'border-violet-200 bg-violet-50 text-violet-700'
                // ── PATCH F: category buttons ──
                btn.className = 'walkin-category-btn flex h-9 items-center justify-center rounded-xl border px-3 text-[0.75rem] font-semibold '
                    + (isActive ? active : 'border-slate-200 bg-white text-slate-500 hover:text-slate-700')
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false')
            })
        }

        walkInCategoryButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = btn.getAttribute('data-walkin-category') || ''
                if (next === walkInServiceCategoryFilter) return
                setWalkInServiceCategory(next)
                renderSelectorServiceList()
            })
        })

        setWalkInServiceCategory(walkInServiceCategoryFilter)

        function setWalkInServiceConsultFilter(value) {
            walkInServiceConsultFilter = String(value === null || value === undefined ? '' : value)
            if (serviceConsultFilter) serviceConsultFilter.value = walkInServiceConsultFilter
        }

        if (serviceConsultFilter) {
            serviceConsultFilter.addEventListener('change', function () {
                setWalkInServiceConsultFilter(serviceConsultFilter.value)
                renderSelectorServiceList()
            })
        }

        setWalkInServiceConsultFilter(walkInServiceConsultFilter)

        if (selectorRefreshBtn) {
            selectorRefreshBtn.addEventListener('click', function () {
                if (selectorState.type === 'patient') {
                    invalidateReceptionBrowseCache('patients_latest')
                    renderSelectorPatientList()
                    return
                }
                if (selectorState.type === 'service') {
                    invalidateReceptionBrowseCache('walkin_services_latest')
                    ensureWalkInServicesLoaded().then(function () { renderSelectorServiceList() })
                    return
                }
                if (selectorState.type === 'doctor') {
                    ensureWalkInDoctorsLoaded(true).then(function () { renderSelectorDoctorList() })
                }
            })
        }

        if (serviceDeptFilterDisplay) {
            serviceDeptFilterDisplay.addEventListener('click', function () { openServiceDeptPicker() })
        }
        if (serviceDeptPickerClose) {
            serviceDeptPickerClose.addEventListener('click', function () { closeServiceDeptPicker() })
        }
        if (serviceDeptPickerCancel) {
            serviceDeptPickerCancel.addEventListener('click', function () { closeServiceDeptPicker() })
        }
        if (serviceDeptPickerClear) {
            serviceDeptPickerClear.addEventListener('click', function () {
                setWalkInServiceDept('')
                closeServiceDeptPicker()
                renderSelectorServiceList()
            })
        }
        if (serviceDeptPickerSearch) {
            serviceDeptPickerSearch.addEventListener('input', function () { renderServiceDeptPickerList() })
        }

        if (selectorConfirmBtn) {
            selectorConfirmBtn.addEventListener('click', function () {
                if (selectorState.type === 'patient') {
                    if (selectorState.mode === 'guest') return
                    if (!selectorState.activeItem) return
                    if (selectorState.activeItem && selectorState.activeItem.in_queue) {
                        if (typeof showError === 'function') showError('This patient is already in the queue.')
                        return
                    }
                    setPatientSelection(selectorState.activeItem)
                    closeSelectorModal()
                    return
                }
                if (selectorState.type === 'service') {
                    if (selectorState.mode === 'guest') {
                        var gd = window._guestData || {}
                        if (gd && typeof gd.applyServices === 'function') {
                            gd.applyServices(Array.isArray(selectorState.stagedServices) ? selectorState.stagedServices.slice() : [])
                        }
                        closeSelectorModal()
                        return
                    }
                    var nextServices = Array.isArray(selectorState.stagedServices) ? selectorState.stagedServices.slice() : []
                    var currentIds = selectedServiceIds()
                    var nextIds = nextServices.map(function (service) { return service && service.service_id != null ? parseInt(service.service_id, 10) : 0 }).filter(function (id) { return !!id && !isNaN(id) })
                    var changed = !sameIdList(currentIds, nextIds)
                    selectedServices = nextServices
                    syncServiceHiddenInput()
                    renderSelectedServices()
                    filterDoctorsByService()
                    syncDoctorRequirementUI()
                    if (changed && !selectedServices.length && doctorSearch) {
                        doctorSearch.value = ''
                    }
                    closeSelectorModal()
                    return
                }
                if (selectorState.type === 'doctor') {
                    if (selectorState.mode === 'guest') {
                        if (!selectorState.activeItem) return
                        var gd = window._guestData || {}
                        if (gd && typeof gd.applyDoctor === 'function') {
                            gd.applyDoctor(selectorState.activeItem)
                        }
                        closeSelectorModal()
                        return
                    }
                    if (!selectorState.activeItem) return
                    setDoctorSelection(selectorState.activeItem)
                    closeSelectorModal()
                }
            })
        }

        if (selectorCloseBtn) selectorCloseBtn.addEventListener('click', closeSelectorModal)
        if (selectorCancelBtn) selectorCancelBtn.addEventListener('click', closeSelectorModal)
        if (selectorOverlay) {
            selectorOverlay.addEventListener('click', function (e) {
                if (e.target === selectorOverlay) closeSelectorModal()
            })
        }

        function searchDoctors(query) {
            var q = normalizeText(query)
            var list = Array.isArray(doctors) ? doctors : []
            if (selectedServices && selectedServices.length) {
                list = list.filter(function (d) {
                    return doctorMatchesServiceList(d, selectedServices)
                })
            }
            if (!q) {
                renderDoctorResults(list.slice(0, 30))
                return
            }
            var filtered = list.filter(function (d) {
                var name = normalizeText([d.firstname, d.middlename, d.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' '))
                var spec = normalizeText(d && d.designation ? d.designation : '')
                return wordPrefixMatch(name, q) || wordPrefixMatch(spec, q)
            })
            renderDoctorResults(filtered.slice(0, 30))
        }

        function dayKeyFromDate(dateStr) {
            if (!dateStr) return ''
            var d = new Date(dateStr + 'T00:00:00')
            if (isNaN(d.getTime())) return ''
            var keys = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat']
            return keys[d.getDay()] || ''
        }

        function minutesFromHHMM(timeStr) {
            var t = String(timeStr || '').slice(0, 5)
            if (!/^\d{2}:\d{2}$/.test(t)) return NaN
            var parts = t.split(':')
            return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10)
        }

        function readResponse(response) {
            return response.text().then(function (text) {
                var data = null
                try {
                    data = text ? JSON.parse(text) : null
                } catch (e) {
                    data = null
                }
                return { ok: response.ok, status: response.status, data: data, raw: text }
            })
        }

        function isoDate(d) {
            var yr = d.getFullYear()
            var mo = String(d.getMonth() + 1).padStart(2, '0')
            var da = String(d.getDate()).padStart(2, '0')
            return yr + '-' + mo + '-' + da
        }

        function resetDateCursor() {
            var now = new Date()
            dateCursorFirstIso = isoDate(now)
            var end = new Date(now.getTime() + (1000 * 60 * 60 * 24 * 365))
            dateCursorLastIso = isoDate(end)
            dateCursorIndex = 0
        }

        function appendAllowedDates(daysToAdd) {
            if (!dateSelect) return
            var allowedKeys = doctorAvailableDaySet && Object.keys(doctorAvailableDaySet).length ? doctorAvailableDaySet : null
            if (!allowedKeys) return
            var start = new Date(dateCursorFirstIso + 'T00:00:00')
            if (isNaN(start.getTime())) return
            var added = 0
            var limit = parseInt(daysToAdd || 0, 10)
            if (isNaN(limit) || limit <= 0) limit = 60

            for (var i = 0; i < limit * 3 && added < limit; i++) {
                var d = new Date(start.getTime() + (1000 * 60 * 60 * 24 * (dateCursorIndex + i)))
                if (d.getTime() > new Date(dateCursorLastIso + 'T00:00:00').getTime()) break
                var key = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'][d.getDay()] || ''
                if (!key || !allowedKeys[key]) continue
                var value = isoDate(d)
                if (dateSelect.querySelector('option[value="' + value + '"]')) continue
                var opt = document.createElement('option')
                opt.value = value
                opt.textContent = value
                dateSelect.appendChild(opt)
                added += 1
            }

            dateCursorIndex += limit
            if (dateLoadMore) dateLoadMore.classList.toggle('hidden', dateSelect.options.length <= 1)
            if (dateRangeHint) {
                dateRangeHint.textContent = dateCursorFirstIso + ' → ' + dateCursorLastIso
                dateRangeHint.classList.remove('hidden')
            }

            syncDateRollerFromSelect()
        }

        function friendlyDateLabelFromIso(iso) {
            var datePart = String(iso || '').slice(0, 10)
            if (!/^\d{4}-\d{2}-\d{2}$/.test(datePart)) return datePart || 'Select a date'
            var d = new Date(datePart + 'T00:00:00')
            if (isNaN(d.getTime())) return datePart
            var parts = d.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: '2-digit' })
            return parts + ' · ' + datePart
        }

        function closeDateOverlay() {
            if (dateOverlay) dateOverlay.classList.add('hidden')
        }

        function closeTimeOverlay() {
            if (timeOverlay) timeOverlay.classList.add('hidden')
        }

        function syncDateRollerFromSelect() {
            if (!dateSelect || !dateTrigger) return
            dateTrigger.disabled = !!dateSelect.disabled

            var selected = dateSelect.value ? String(dateSelect.value) : ''
            if (dateSelect.disabled) {
                dateTrigger.textContent = 'Select a doctor first'
            } else if (selected) {
                dateTrigger.textContent = friendlyDateLabelFromIso(selected)
            } else {
                dateTrigger.textContent = 'Select a date'
            }

            if (!dateList) return
            var html = ''
            var opts = Array.prototype.slice.call(dateSelect.options || [])
            var usable = opts.filter(function (o) { return o && o.value })
            if (!usable.length) {
                html = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No dates available.</div>'
            } else {
                html = usable.map(function (o) {
                    var isActive = selected && String(o.value) === selected
                    return (
                        '<button type="button" class="w-full text-left px-3 py-2 text-[0.78rem] snap-start ' +
                        (isActive ? 'bg-green-50 text-green-800 font-semibold' : 'text-slate-700 hover:bg-slate-50') +
                        '" data-date="' + escapeHtml(o.value) + '">' + escapeHtml(o.textContent || o.value) + '</button>'
                    )
                }).join('')
            }
            dateList.innerHTML = html
        }

        function populateAllowedDates() {
            if (!dateSelect) return
            dateSelect.innerHTML = ''
            var placeholder = document.createElement('option')
            placeholder.value = ''
            placeholder.textContent = 'Select a date'
            dateSelect.appendChild(placeholder)

            resetDateCursor()
            var allowedKeys = doctorAvailableDaySet && Object.keys(doctorAvailableDaySet).length ? doctorAvailableDaySet : null
            if (!allowedKeys) {
                var opt = document.createElement('option')
                opt.value = ''
                opt.textContent = 'No available schedule days'
                dateSelect.appendChild(opt)
                dateSelect.disabled = false
                if (dateLoadMore) dateLoadMore.classList.add('hidden')
                if (dateRangeHint) {
                    dateRangeHint.textContent = ''
                    dateRangeHint.classList.add('hidden')
                }
                syncDateRollerFromSelect()
                return
            }
            appendAllowedDates(60)
            dateSelect.disabled = false
            if (dateSelect.options && dateSelect.options.length <= 1) {
                var none = document.createElement('option')
                none.value = ''
                none.textContent = 'No available dates in range'
                dateSelect.appendChild(none)
            }
            syncDateRollerFromSelect()
        }

        function renderAvailableDays() {
            if (!availableDaysEl) return
            if (!doctorSchedules || !doctorSchedules.length) {
                availableDaysEl.textContent = ''
                return
            }
            var days = {}
            doctorSchedules.forEach(function (s) {
                if (!s) return
                var k = String(s.day_of_week || '').toLowerCase()
                if (!k) return
                days[k] = true
            })
            doctorAvailableDaySet = days
            var order = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
            var labels = { mon: 'Mon', tue: 'Tue', wed: 'Wed', thu: 'Thu', fri: 'Fri', sat: 'Sat', sun: 'Sun' }
            var list = order.filter(function (k) { return !!days[k] }).map(function (k) { return labels[k] || k })
            availableDaysEl.textContent = list.length ? ('Available: ' + list.join(', ')) : ''
        }

        function clearAvailability() {
            doctorSchedules = []
            doctorAvailableDaySet = {}
            doctorAppointments = []
            selectedSlotStart = null
            if (timeInput) timeInput.value = ''
            if (dateSelect) {
                if (selectedDoctor && selectedDoctor.user_id) {
                    dateSelect.innerHTML = '<option value="">Loading available dates…</option>'
                    dateSelect.disabled = false
                } else {
                    dateSelect.innerHTML = '<option value="">Select a doctor first</option>'
                    dateSelect.disabled = true
                }
            }
            syncDateRollerFromSelect()
            if (dateLoadMore) dateLoadMore.classList.add('hidden')
            if (dateRangeHint) {
                dateRangeHint.textContent = ''
                dateRangeHint.classList.add('hidden')
            }

            if (timeTrigger) {
                timeTrigger.disabled = true
                timeTrigger.textContent = 'Select a date first'
            }
            closeTimeOverlay()
        }

        function hhmmFromMinutes(mins) {
            var m = parseInt(mins, 10)
            if (isNaN(m)) return ''
            var hh = Math.floor(m / 60)
            var mm = m % 60
            var hhStr = String(hh).padStart(2, '0')
            var mmStr = String(mm).padStart(2, '0')
            return hhStr + ':' + mmStr
        }

        function renderTimeSlots() {
            if (!timeSlotsEl) return
            timeSlotsEl.innerHTML = ''

            var apptType = getAppointmentType()
            if (apptType === 'walk_in') {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'Walk-in does not require a time slot'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">Walk-in visits do not require a time slot.</div>'
                return
            }

            if (!doctorSelect || !doctorSelect.value) {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'Select a doctor first'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">Select a doctor to load time slots.</div>'
                return
            }
            if (!dateInput || !dateInput.value) {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'Select a date first'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">Select a date to load time slots.</div>'
                return
            }
            if (!doctorSchedules.length) {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'No schedules found'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">No schedules found for this doctor.</div>'
                return
            }

            var dayKey = dayKeyFromDate(dateInput.value)
            if (!dayKey) {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'Invalid date'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">Invalid date selected.</div>'
                return
            }
            if (doctorAvailableDaySet && Object.keys(doctorAvailableDaySet).length && !doctorAvailableDaySet[dayKey]) {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'Doctor not available'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">Doctor is not available on this day.</div>'
                return
            }

            var todayIso = localDateIso()
            var isToday = String(dateInput.value) === todayIso
            var daySchedules = doctorSchedules.filter(function (s) {
                if (!s) return false
                if (String(s.day_of_week || '').toLowerCase() !== dayKey) return false
                if (isToday && s.is_available === false) return false
                return true
            })

            if (!daySchedules.length) {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'No available slots'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">Doctor has no available slots on this day.</div>'
                return
            }

            daySchedules.sort(function (a, b) {
                var sa = minutesFromHHMM(String(a.start_time || ''))
                var sb = minutesFromHHMM(String(b.start_time || ''))
                if (isNaN(sa) || isNaN(sb)) return 0
                return sa - sb
            })

            var intervals = []
            daySchedules.forEach(function (s) {
                var st = minutesFromHHMM(String(s.start_time || ''))
                var en = minutesFromHHMM(String(s.end_time || ''))
                if (isNaN(st) || isNaN(en) || en <= st) return
                intervals.push({ start: st, end: en })
            })
            intervals.sort(function (a, b) { return a.start - b.start })
            var merged = []
            intervals.forEach(function (i) {
                var last = merged.length ? merged[merged.length - 1] : null
                if (!last) {
                    merged.push({ start: i.start, end: i.end })
                    return
                }
                if (i.start <= last.end) {
                    last.end = Math.max(last.end, i.end)
                    return
                }
                merged.push({ start: i.start, end: i.end })
            })

            var appts = Array.isArray(doctorAppointments) ? doctorAppointments : []
            var bookedSet = {}
            appts.forEach(function (a) {
                if (!a || !a.appointment_datetime) return
                if (String(a.status || '').toLowerCase() === 'cancelled') return
                if (a.appointment_type && String(a.appointment_type) !== 'scheduled') return
                var dt = String(a.appointment_datetime).replace('T', ' ').slice(0, 16)
                if (!/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(dt)) return
                var datePart = dt.slice(0, 10)
                var timePart = dt.slice(11, 16)
                if (datePart !== dateInput.value) return
                bookedSet[timePart] = true
            })

            var slots = []
            merged.forEach(function (block) {
                for (var m = block.start; m + slotMinutes <= block.end; m += slotMinutes) {
                    slots.push({ start: m, end: m + slotMinutes })
                }
            })

            if (!slots.length) {
                if (timeTrigger) {
                    timeTrigger.disabled = true
                    timeTrigger.textContent = 'No time slots available'
                }
                closeTimeOverlay()
                timeSlotsEl.innerHTML = '<div class="text-[0.7rem] text-slate-400">No time slots available for this day.</div>'
                return
            }

            if (timeTrigger) {
                timeTrigger.disabled = false
                timeTrigger.textContent = selectedSlotStart ? ('Selected: ' + mhoFormatTime(selectedSlotStart)) : 'Select a time slot'
            }

            slots.forEach(function (slot) {
                var startHHMM = hhmmFromMinutes(slot.start)
                var endHHMM = hhmmFromMinutes(slot.end)
                var isBooked = !!bookedSet[startHHMM]
                var isSelected = String(selectedSlotStart || '') === startHHMM
                var label = mhoFormatTime(startHHMM) + '–' + mhoFormatTime(endHHMM)

                var btn = document.createElement('button')
                btn.type = 'button'
                btn.className =
                    'w-full px-3 py-2 rounded-xl text-[0.75rem] font-semibold border transition-colors flex items-center justify-between ' +
                    (isBooked
                        ? 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed'
                        : (isSelected
                            ? 'border-green-600 bg-green-600 text-white'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'))
                btn.disabled = !!isBooked
                btn.textContent = label + (isBooked ? ' · Booked' : '')
                btn.addEventListener('click', function () {
                    selectedSlotStart = startHHMM
                    if (timeInput) timeInput.value = startHHMM
                    closeTimeOverlay()
                    renderTimeSlots()
                })
                timeSlotsEl.appendChild(btn)
            })
        }

        function loadDoctorSchedulesAndAvailability(doctorId, dateStr) {
            if (!doctorId || typeof apiFetch !== 'function') return
            clearAvailability()
            apiFetch("{{ url('/api/doctor-schedules') }}?doctor_id=" + encodeURIComponent(doctorId) + "&per_page=500", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok) {
                        var msg = (result.data && result.data.message) ? String(result.data.message) : 'Failed to load doctor schedules.'
                        if (result.status === 401) msg = 'Session expired. Please log in again.'
                        if (result.status === 403) msg = 'Forbidden (403). Your account does not have permission to view this doctor’s schedules.'
                        showError(msg)
                        if ((!doctorSchedules || !doctorSchedules.length) && dateSelect) {
                            dateSelect.innerHTML = '<option value="">Failed to load schedules</option>'
                            dateSelect.disabled = false
                        }
                        renderAvailableDays()
                        populateAllowedDates()
                        renderTimeSlots()
                        return
                    }

                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    doctorSchedules = raw || []
                    renderAvailableDays()
                    populateAllowedDates()
                    if (dateSelect) dateSelect.disabled = false
                    if (dateStr) {
                        loadDoctorAppointments(doctorId, dateStr)
                    } else {
                        renderTimeSlots()
                    }
                })
                .catch(function () {
                    showError('Network error while loading doctor schedules.')
                    if ((!doctorSchedules || !doctorSchedules.length) && dateSelect) {
                        dateSelect.innerHTML = '<option value="">Network error loading schedules</option>'
                        dateSelect.disabled = false
                    }
                    renderAvailableDays()
                    populateAllowedDates()
                    renderTimeSlots()
                })
        }

        function loadDoctorAppointments(doctorId, dateStr) {
            if (!doctorId || !dateStr || typeof apiFetch !== 'function') return
            apiFetch("{{ url('/api/appointments') }}?doctor_id=" + encodeURIComponent(doctorId) + "&start_date=" + encodeURIComponent(dateStr) + "&end_date=" + encodeURIComponent(dateStr) + "&per_page=15", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    doctorAppointments = raw || []
                    renderTimeSlots()
                })
                .catch(function () { renderTimeSlots() })
        }

        function onDateChanged() {
            showError('')
            showSuccess('')
            selectedSlotStart = null
            if (timeInput) timeInput.value = ''
            syncDateRollerFromSelect()
            closeDateOverlay()
            closeTimeOverlay()
            if (!doctorSelect || !doctorSelect.value) {
                renderTimeSlots()
                return
            }
            var dateStr = dateSelect && dateSelect.value ? dateSelect.value : ''
            if (!dateStr) {
                if (dateInput) dateInput.value = ''
                renderTimeSlots()
                return
            }
            if (dateInput) dateInput.value = dateStr
            loadDoctorAppointments(doctorSelect.value, dateStr)
        }

        function loadServicesAndDoctors() {
            if (typeof apiFetch !== 'function') return
            if (window.__spaCacheLoad) {
                var root = getReceptionBrowseCacheRoot()
                delete root.patients
                delete root.services
                delete root.doctors
            }
            ensureWalkInPatientsLoaded().catch(function () {})
            ensureWalkInServicesLoaded()
                .then(function () {
                    servicesLoadError = ''
                    if (serviceSearch && document.activeElement === serviceSearch) {
                        searchServices(String(serviceSearch.value || '').trim())
                    }
                })
                .catch(function () { servicesLoadError = 'Failed to load services.' })
            if (!popularServicesLoaded && !popularServicesLoading) {
                popularServicesLoading = true
                popularServicesLoadError = ''
                apiFetch("{{ url('/api/services-popular') }}?limit=10", { method: 'GET' })
                    .then(function (r) { return readResponse(r) })
                    .then(function (res) {
                        if (res.ok) {
                            popularServices = Array.isArray(res.data) ? res.data : (res.data && Array.isArray(res.data.data) ? res.data.data : [])
                            popularServicesLoaded = true
                        } else {
                            popularServicesLoadError = (res.data && res.data.message) ? String(res.data.message) : 'Failed to load popular services.'
                        }
                    })
                    .catch(function () { popularServicesLoadError = 'Failed to load popular services.' })
                    .finally(function () { popularServicesLoading = false })
            }
            ensureWalkInDoctorsLoaded()
                .then(function () {
                    doctorsLoadError = ''
                    filterDoctorsByService()
                    if (doctorSearch && document.activeElement === doctorSearch) {
                        searchDoctors(String(doctorSearch.value || '').trim())
                    }
                })
                .catch(function () { doctorsLoadError = 'Failed to load doctors.' })
        }

        var typeScheduledBtn = accountQuery('#receptionWalkInTypeScheduledBtn')
        var typeWalkInBtn = accountQuery('#receptionWalkInTypeWalkInBtn')

        function setTypeButtonState(btn, isActive) {
            if (!btn) return
            btn.classList.toggle('bg-white', isActive)
            btn.classList.toggle('text-slate-900', isActive)
            btn.classList.toggle('shadow-sm', isActive)
            btn.classList.toggle('border', isActive)
            btn.classList.toggle('border-slate-200', isActive)
            btn.classList.toggle('bg-transparent', !isActive)
            btn.classList.toggle('text-slate-600', !isActive)
        }

        function syncTypeToggleUI() {
            if (typeScheduledBtn) typeScheduledBtn.textContent = 'Scheduled'
            if (typeWalkInBtn) typeWalkInBtn.textContent = 'Walk-in'
            var type = typeInput && typeInput.value ? typeInput.value : 'walk_in'
            setTypeButtonState(typeScheduledBtn, type === 'scheduled')
            setTypeButtonState(typeWalkInBtn, type === 'walk_in')
        }

        function applyAppointmentTypeUI() {
            var type = typeInput && typeInput.value ? String(typeInput.value) : 'walk_in'
            var isWalkIn = type === 'walk_in'
            if (dateWrap) dateWrap.classList.toggle('hidden', isWalkIn)
            if (timeWrap) timeWrap.classList.toggle('hidden', isWalkIn)
            if (dateSelect) {
                dateSelect.required = !isWalkIn
                dateSelect.disabled = isWalkIn || !doctorSelect || !doctorSelect.value
            }
            if (dateLoadMore) {
                var canShowMore = !isWalkIn && !!(doctorSelect && doctorSelect.value) && !!(doctorAvailableDaySet && Object.keys(doctorAvailableDaySet).length)
                dateLoadMore.classList.toggle('hidden', !canShowMore)
            }
            if (dateRangeHint) {
                var canShowHint = !isWalkIn && !!(doctorSelect && doctorSelect.value) && !!(dateCursorFirstIso && dateCursorLastIso)
                dateRangeHint.classList.toggle('hidden', !canShowHint)
            }
            if (dateInput) dateInput.required = false
            if (timeInput) timeInput.required = !isWalkIn
            if (isWalkIn) {
                if (dateSelect) dateSelect.value = ''
                if (dateInput) dateInput.value = ''
                if (timeInput) timeInput.value = ''
                selectedSlotStart = null
                var filteredServices = (selectedServices || []).filter(serviceTypeAllowed)
                if (filteredServices.length !== (selectedServices || []).length) {
                    selectedServices = filteredServices
                    syncServiceHiddenInput()
                    renderSelectedServices()
                    filterDoctorsByService()
                }
            } else {
                if (doctorSelect && doctorSelect.value && (!doctorSchedules || !doctorSchedules.length)) {
                    clearAvailability()
                    loadDoctorSchedulesAndAvailability(String(doctorSelect.value), null)
                }
            }
            syncPriorityInputState()
            renderTimeSlots()
            syncDoctorRequirementUI()
        }

        function setAppointmentType(nextType) {
            if (typeInput) typeInput.value = nextType === 'scheduled' ? 'scheduled' : 'walk_in'
            applyAppointmentTypeUI()
            syncTypeToggleUI()
        }

        if (typeScheduledBtn) typeScheduledBtn.addEventListener('click', function () { setAppointmentType('scheduled') })
        if (typeWalkInBtn) typeWalkInBtn.addEventListener('click', function () { setAppointmentType('walk_in') })

        function bindSelectorTrigger(inputEl, buttonEl, type) {
            function openCurrentSelector() {
                showError('')
                showSuccess('')
                if (type === 'doctor' && inputEl && inputEl.disabled) return
                openSelectorModal(type)
            }
            if (inputEl) {
                inputEl.addEventListener('click', openCurrentSelector)
                inputEl.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault()
                        openCurrentSelector()
                    }
                })
            }
            if (buttonEl) {
                buttonEl.addEventListener('click', openCurrentSelector)
            }
        }

        bindSelectorTrigger(patientSearch, patientPickerBtn, 'patient')
        bindSelectorTrigger(serviceSearch, servicePickerBtn, 'service')
        bindSelectorTrigger(doctorSearch, doctorPickerBtn, 'doctor')

        if (!window.__receptionWalkInsClickBound2) {
            window.__receptionWalkInsClickBound2 = true
            document.addEventListener('click', function (e) {
            var target = e && e.target ? e.target : null
            if (patientResults && !patientResults.classList.contains('hidden')) {
                if (!(patientResults.contains(target) || (patientSearch && patientSearch.contains(target)))) {
                    patientResults.classList.add('hidden')
                }
            }
            if (serviceResults && !serviceResults.classList.contains('hidden')) {
                if (!(serviceResults.contains(target) || (serviceSearch && serviceSearch.contains(target)))) {
                    serviceResults.classList.add('hidden')
                }
            }
            if (doctorResults && !doctorResults.classList.contains('hidden')) {
                if (!(doctorResults.contains(target) || (doctorSearch && doctorSearch.contains(target)))) {
                    doctorResults.classList.add('hidden')
                }
            }
            })
        }

        if (dateSelect) {
            dateSelect.addEventListener('change', onDateChanged)
            if (dateLoadMore) {
                dateLoadMore.addEventListener('click', function () {
                    if (dateLoadMore.disabled) return
                    appendAllowedDates(60)
                })
            }
            syncDateRollerFromSelect()
        }

        if (dateTrigger) {
            dateTrigger.addEventListener('click', function () {
                if (!dateSelect || dateSelect.disabled) return
                if (!dateOverlay) return
                syncDateRollerFromSelect()
                dateOverlay.classList.toggle('hidden')
            })
        }

        if (dateList) {
            dateList.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-date]') : null
                if (!btn || !dateSelect) return
                var iso = btn.getAttribute('data-date') || ''
                if (!iso) return
                dateSelect.value = iso
                dateSelect.dispatchEvent(new Event('change', { bubbles: true }))
            })
        }

        if (timeTrigger) {
            timeTrigger.addEventListener('click', function () {
                if (timeTrigger.disabled) return
                if (!timeOverlay) return
                renderTimeSlots()
                timeOverlay.classList.toggle('hidden')
            })
        }

        loadServicesAndDoctors()
        syncServiceHiddenInput()
        renderSelectedServices()
        if (typeInput && !typeInput.value) typeInput.value = 'walk_in'
        syncTypeToggleUI()
        applyAppointmentTypeUI()
        syncSelectionTriggers()

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault()

                showError('')
                showSuccess('')
                setSubmitting(true)

                var patientInput = accountQuery('#reception_walkin_patient_id')
                var doctorInput = accountQuery('#reception_walkin_doctor_id')
                var dateSelect = accountQuery('#reception_walkin_date_select')
                var dateInput = accountQuery('#reception_walkin_date')
                var timeInput = accountQuery('#reception_walkin_time')
                var currentTypeInput = accountQuery('#reception_walkin_type')
                var priorityInput = accountQuery('#reception_walkin_priority')
                var reasonInput = accountQuery('#reception_walkin_reason')

                var patientId = patientInput ? parseInt(patientInput.value, 10) : 0
                var doctorId = doctorInput ? parseInt(doctorInput.value, 10) : 0
                var serviceIds = selectedServiceIds()
                var date = dateSelect && dateSelect.value ? dateSelect.value : (dateInput ? dateInput.value : '')
                var time = timeInput ? timeInput.value : ''
                var type = currentTypeInput && currentTypeInput.value ? String(currentTypeInput.value) : 'walk_in'
                var priority = priorityInput && priorityInput.value ? parseInt(priorityInput.value, 10) : null
                var reason = reasonInput ? reasonInput.value : ''
                var patientType = verificationTypeLabel(approvedVerificationType) || ((priority !== null && !isNaN(priority)) ? priorityTypeLabel(priority) : '')
                var autoQueue = true
                var doctorRequired = getAppointmentType() !== 'walk_in' || appointmentRequiresDoctor()

                if (!patientId || !serviceIds.length || (doctorRequired && !doctorId)) {
                    showError(doctorRequired ? 'Patient, services, and doctor are required.' : 'Patient and services are required.')
                    setSubmitting(false)
                    return
                }

                if (type !== 'walk_in') {
                    if (!date || !time) {
                        showError('Date and time are required for scheduled visits.')
                        setSubmitting(false)
                        return
                    }
                }

                if (typeof apiFetch !== 'function') {
                    showError('API client is not available.')
                    setSubmitting(false)
                    return
                }

                var body = {
                    patient_id: patientId,
                    doctor_id: doctorRequired ? doctorId : null,
                    service_ids: serviceIds,
                    appointment_type: type,
                    status: 'confirmed'
                }

                if (type !== 'walk_in') {
                    body.appointment_datetime = date + ' ' + time
                }
                if (reason) body.reason_for_visit = reason
                if (priority !== null && !isNaN(priority)) body.priority_level = priority

                var patientName = selectedPatient ? patientDisplayName(selectedPatient) : ''
                var doctorName = !doctorRequired ? 'Not required' : (selectedDoctor ? doctorDisplayName(selectedDoctor) : ('#' + String(doctorId)))
                var serviceText = (selectedServices || []).map(function (s) { return s && s.service_name ? s.service_name : '' }).filter(Boolean).join(', ')
                var reviewDetails = {
                    'Appointment Type': type === 'walk_in' ? 'Walk-in' : 'Scheduled',
                    'Patient': patientName,
                    'Doctor': doctorName,
                    'Services': serviceText || 'N/A',
                    'Date': type === 'walk_in' ? localDateIso() : date,
                    'Time': type === 'walk_in' ? 'Now' : time,
                    'Reason': reason || 'N/A',
                    'Patient Type': patientType || 'Manual / General',
                    'Priority Level': (priority !== null && !isNaN(priority)) ? String(priority) : 'N/A'
                }

                function readJson(response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, status: response.status, data: data }
                    }).catch(function () {
                        return { ok: response.ok, status: response.status, data: null }
                    })
                }

                function resetFormState() {
                    if (patientSearch) patientSearch.value = ''
                    if (serviceSearch) serviceSearch.value = ''
                    if (doctorSearch) doctorSearch.value = ''
                    setPatientSelection(null)
                    selectedServices = []
                    syncServiceHiddenInput()
                    renderSelectedServices()
                    setDoctorSelection(null)
                    if (dateInput) dateInput.value = ''
                    if (timeInput) timeInput.value = ''
                    if (priorityInput) priorityInput.value = ''
                    if (reasonInput) reasonInput.value = ''
                    if (currentTypeInput) currentTypeInput.value = 'walk_in'
                    syncTypeToggleUI()
                    applyAppointmentTypeUI()
                }

                function createAndQueue(options) {
                    var opts = options && typeof options === 'object' ? options : {}
                    var createUrl = type === 'walk_in' ? "{{ url('/api/walk-ins') }}" : "{{ url('/api/appointments') }}"
                    var requestBody = Object.assign({}, body)
                    if (type === 'walk_in' && opts.forceDuplicateQueue) {
                        requestBody.force_duplicate_queue = true
                    }

                    return apiFetch(createUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(requestBody)
                    })
                        .then(readJson)
                        .then(function (result) {
                            if (!result.ok) {
                                var message = 'Failed to create appointment.'
                                if (result.data && result.data.message) message = result.data.message
                                showError(message)
                                return
                            }

                            var created = result.data || {}
                            function afterQueue(queueCodes) {
                                showSuccess(type === 'walk_in'
                                    ? 'Walk-in successfuly created and currently on the queue.'
                                    : 'Appointment has been created successfully. Queue entry created.')
                                var codesToShow = Array.isArray(queueCodes) ? queueCodes : (queueCodes ? [queueCodes] : [])
                                if (type === 'walk_in' && codesToShow.length && typeof receptionShowQueueCard === 'function') {
                                    receptionShowQueueCard(codesToShow, selectedPatient, selectedDoctor)
                                }
                                resetFormState()
                                var cacheKey = 'patients_latest'
                                fetchWalkInPatientsPage('', 1).then(function (result) {
                                    saveReceptionBrowseCacheEntry(cacheKey, result.data, result.hasMore)
                                    walkInPatientSearchResults = Array.isArray(result.data) ? result.data.slice() : []
                                    walkInPatientSearchHasMore = !!result.hasMore
                                    walkInPatientSearchQuery = ''
                                    walkInPatientSearchPage = 1
                                }).catch(function () {})
                            }

                            if (autoQueue && created && created.appointment_id) {
                                var labCode = created.queue_code || ''
                                if (labCode && !doctorRequired) {
                                    afterQueue([{ code: labCode, label: 'Laboratory' }])
                                    return
                                }
                                var queueBody = { appointment_id: created.appointment_id }
                                if (type === 'walk_in' && opts.forceDuplicatePatient) {
                                    queueBody.force_duplicate_patient = true
                                }
                                return apiFetch("{{ url('/api/queues') }}", {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify(queueBody)
                                })
                                    .then(function (resp) { return resp.json().catch(function () { return {} }) })
                                    .then(function (queueResult) {
                                        var queueCode = queueResult && queueResult.queue_code ? queueResult.queue_code : ''
                                        if (queueCode) {
                                            var codes = []
                                            if (labCode) codes.push({ code: labCode, label: 'Laboratory' })
                                            codes.push({ code: queueCode, label: doctorRequired ? 'Consultation' : 'Queue' })
                                            afterQueue(codes)
                                        } else {
                                            afterQueue(labCode)
                                        }
                                    })
                                    .catch(function () { afterQueue(labCode) })
                            }
                            afterQueue('')
                        })
                        .catch(function () {
                            showError('Network error while creating appointment.')
                        })
                        .finally(function () {
                            setSubmitting(false)
                        })
                }

                function continueAfterReview() {
                    if (type === 'walk_in') {
                        return apiFetch("{{ url('/api/queues/active-exists') }}?patient_id=" + encodeURIComponent(String(patientId)), { method: 'GET' })
                            .then(readJson)
                            .then(function (res) {
                                var exists = !!(res && res.ok && res.data && res.data.exists)
                                if (!exists) return createAndQueue()
                                showError('This patient already has an active queue.')
                                setSubmitting(false)
                                return
                            })
                            .catch(function () {
                                return createAndQueue()
                            })
                    }

                    return apiFetch("{{ url('/api/appointments/active-exists') }}?patient_id=" + encodeURIComponent(String(patientId)), { method: 'GET' })
                        .then(readJson)
                        .then(function (res) {
                            var exists = !!(res && res.ok && res.data && res.data.exists)
                            if (!exists) return createAndQueue()
                            var ask = window.receptionWalkInConfirm
                            if (typeof ask === 'function') {
                                return ask('This patient has an active appointment already, would you still like to book this appointment?', 3000)
                                    .then(function (confirmed) {
                                        if (!confirmed) {
                                            setSubmitting(false)
                                            return
                                        }
                                        return createAndQueue()
                                    })
                            }
                            if (!window.confirm('This patient has an active appointment already, would you still like to book this appointment?')) {
                                setSubmitting(false)
                                return
                            }
                            return createAndQueue()
                        })
                        .catch(function () {
                            return createAndQueue()
                        })
                }

                var askReview = window.receptionWalkInReview
                var reviewPromise = (typeof askReview === 'function')
                    ? askReview('Review Walk-in Details', reviewDetails)
                    : Promise.resolve(window.confirm('Please review details before submitting this walk-in.'))

                reviewPromise.then(function (reviewOk) {
                    if (!reviewOk) {
                        setSubmitting(false)
                        return
                    }
                    return continueAfterReview()
                })
            })
        }

        window._openSelectorModal = openSelectorModal
        window._closeSelectorModal = closeSelectorModal

        function applyWalkInQueueCounts(counts) {
            if (!counts || !counts.by_doctor) return
            walkInQueueCounts = counts.by_doctor
            Array.prototype.forEach.call(document.querySelectorAll('[data-walkin-queue-count]'), function (el) {
                var docId = el.getAttribute('data-doctor-id')
                if (docId && walkInQueueCounts[docId] != null) {
                    el.textContent = walkInQueueCounts[docId]
                }
            })
        }

        if (typeof window.Echo !== 'undefined' && window.Echo && !window.__walkInQueueEchoAttached) {
            window.__walkInQueueEchoAttached = true
            try {
                window.Echo.private('queue.all')
                    .listen('.queue.updated', function (data) {
                        applyWalkInQueueCounts(data && data.counts)
                    })
                console.log('[WalkIns] Echo listener attached to private queue.all')
            } catch (e) {
                console.error('[WalkIns] Echo subscribe failed:', e)
            }
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady)
    } else {
        onReady()
    }
})()
</script>

{{-- ═══════════════════════ PART 5: "Ready to add to queue?" checklist + priority buttons ═══════════════════════ --}}
<script>
    ;(function () {
        var form = document.getElementById('receptionWalkInAccountForm')
        if (!form) return

        var priority = document.getElementById('reception_walkin_priority')
        var priorityBtns = Array.prototype.slice.call(form.querySelectorAll('.reception-priority-btn'))
        var doctorField = document.getElementById('receptionWalkInDoctorField')
        var bar = document.getElementById('receptionWalkInProgressBar')
        var text = document.getElementById('receptionWalkInProgressText')
        var items = {}
        form.querySelectorAll('#receptionWalkInChecklist li').forEach(function (li) { items[li.getAttribute('data-check')] = li })

        function val(id) { var el = document.getElementById(id); return el ? String(el.value || '').trim() : '' }

        var activeClass = {
            '1': ['border-red-300', 'bg-red-50', 'text-red-700'],
            '2': ['border-amber-300', 'bg-amber-50', 'text-amber-700'],
            '5': ['border-green-600', 'bg-green-600', 'text-white']
        }
        var idleClass = ['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50']
        var allActive = ['border-red-300', 'bg-red-50', 'text-red-700', 'border-amber-300', 'bg-amber-50', 'text-amber-700', 'border-green-600', 'bg-green-600', 'text-white']
        var labels = { '1': 'Emergency', '2': 'Priority', '5': 'Regular' }

        function paintPriority() {
            var current = priority ? priority.value : ''
            priorityBtns.forEach(function (b) {
                var key = b.getAttribute('data-priority')
                var on = key === current
                allActive.forEach(function (c) { b.classList.remove(c) })
                idleClass.forEach(function (c) { b.classList.toggle(c, !on) })
                if (on) activeClass[key].forEach(function (c) { b.classList.add(c) })
                b.setAttribute('aria-pressed', on ? 'true' : 'false')
            })
        }

        priorityBtns.forEach(function (b) {
            b.addEventListener('click', function () {
                if (!priority) return
                var key = b.getAttribute('data-priority')
                priority.value = priority.value === key ? '' : key
                priority.dispatchEvent(new Event('change', { bubbles: true }))
                refresh()
            })
        })

        function refresh() {
            var doctorNeeded = !(doctorField && doctorField.classList.contains('hidden'))
            var state = {
                patient:  { done: !!val('reception_walkin_patient_id'), summary: val('reception_walkin_patient_search'), needed: true },
                service:  { done: !!val('reception_walkin_service_ids'), summary: val('reception_walkin_service_search'), needed: true },
                doctor:   { done: !!val('reception_walkin_doctor_id'), summary: val('reception_walkin_doctor_search'), needed: doctorNeeded },
                priority: { done: !!val('reception_walkin_priority'), summary: labels[val('reception_walkin_priority')] || '', needed: false }
            }
            var done = 0, total = 0
            Object.keys(state).forEach(function (k) {
                var li = items[k], s = state[k]
                if (!li) return
                li.classList.toggle('hidden', k === 'doctor' && !doctorNeeded)
                li.classList.toggle('flex', !(k === 'doctor' && !doctorNeeded))
                li.classList.toggle('is-done', s.done)
                var sum = li.querySelector('[data-summary]')
                if (sum) sum.textContent = s.done ? s.summary : ''
                if (s.needed) { total++; if (s.done) done++ }
            })
            if (bar) bar.style.width = Math.round((done / total) * 100) + '%'
            if (text) text.textContent = done === total ? 'All required steps are done.' : done + ' of ' + total + ' required steps done.'
            paintPriority()
        }

        if (window.__recWalkInProgressTimer) clearInterval(window.__recWalkInProgressTimer)
        window.__recWalkInProgressTimer = setInterval(function () {
            if (!document.body.contains(form)) { clearInterval(window.__recWalkInProgressTimer); return }
            refresh()
        }, 500)
        refresh()
    })()
</script>