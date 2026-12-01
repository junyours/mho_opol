{{-- ═══════════════════════ PART 1: PHP tokens ═══════════════════════ --}}
@php
    // Same tokens as the admin Patient Records view.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $btnSoft    = 'inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-green-200 bg-green-50 text-[0.75rem] font-semibold text-green-700 whitespace-nowrap transition-colors hover:bg-green-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:cursor-not-allowed disabled:opacity-60';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $hintText   = 'mt-1 text-[0.72rem] text-slate-400';
    $infoCard   = 'rounded-xl border border-slate-200 bg-white px-4 py-3';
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
        <button id="receptionAppointmentTabBook" type="button" class="{{ $pageTab }} {{ $pageTabOn }}">
            <x-lucide-calendar-plus class="w-[15px] h-[15px]" /> Book appointment
        </button>
        <button id="receptionAppointmentTabRequests" type="button" class="{{ $pageTab }} {{ $pageTabOff }}">
            <x-lucide-inbox class="w-[15px] h-[15px]" /> Appointment requests
        </button>
        <button id="receptionAppointmentTabManage" type="button" class="{{ $pageTab }} {{ $pageTabOff }}">
            <x-lucide-calendar-days class="w-[15px] h-[15px]" /> Details &amp; history
        </button>
    </div>

    {{-- ═════════ BOOK ═════════ --}}
    <div id="receptionAppointmentPanelBook">
        <div id="receptionBookAppointmentError" class="hidden mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

        <form id="receptionBookAppointmentForm" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" novalidate>
            <div class="lg:col-span-8 space-y-5 min-w-0">

                {{-- 1. Patient --}}
                <section class="{{ $cardBase }} p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="{{ $step }}">1</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Who is the appointment for?</h2>
                            <p class="text-xs text-slate-500">Pick an existing patient. Their last visit shows up right after.</p>
                        </div>
                    </div>
                    <label for="reception_patient_search" class="{{ $label }}">Patient <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input id="reception_patient_search" type="text" readonly class="{{ $field }} cursor-pointer pr-24" placeholder="Choose a patient">
                        <input id="reception_appointment_patient_id" type="hidden" required>
                        <button id="reception_patient_picker_btn" type="button" class="{{ $pickerBtn }}">Browse</button>
                    </div>
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div id="receptionPatientPreview" class="hidden rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 max-h-28 overflow-y-auto overscroll-contain space-y-0.5"></div>
                        <div id="receptionAppointmentPatientSummaryCard" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 min-h-[4rem] sm:col-start-2">
                            <div class="{{ $infoLabel }} mb-1">Last scheduled visit</div>
                            <div id="receptionAppointmentPatientSummaryEmpty" class="text-[0.75rem] text-slate-400">No patient selected.</div>
                            <div id="receptionAppointmentPatientSummaryDetails" class="hidden space-y-1 text-[0.75rem] text-slate-700">
                                <div><span class="font-semibold text-slate-800">Last visit:</span> <span id="receptionAppointmentPatientSummaryVisit">-</span></div>
                                <div><span class="font-semibold text-slate-800">Service:</span> <span id="receptionAppointmentPatientSummaryService">-</span></div>
                                <div><span class="font-semibold text-slate-800">Doctor:</span> <span id="receptionAppointmentPatientSummaryDoctor">-</span></div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 2. Service + doctor --}}
                <section class="{{ $cardBase }} p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="{{ $step }}">2</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Service and doctor</h2>
                            <p class="text-xs text-slate-500">Choose the service first. Doctors are matched to its department.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="min-w-0">
                            <label for="reception_service_search" class="{{ $label }}">Service <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input id="reception_service_search" type="text" readonly class="{{ $field }} cursor-pointer pr-24" placeholder="Choose a service">
                                <input id="reception_appointment_service_id" type="hidden">
                                <button id="reception_service_picker_btn" type="button" class="{{ $pickerBtn }}">Browse</button>
                            </div>
                            <div id="receptionSelectedServices" class="mt-2 rounded-xl border border-slate-200 bg-white px-3 py-1 min-h-[3rem] max-h-32 overflow-y-auto overscroll-contain">
                                <span id="receptionSelectedServicesEmpty" class="block py-2.5 text-[0.78rem] text-slate-400">No services selected yet.</span>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="reception_doctor_search" class="{{ $label }}">Doctor <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input id="reception_doctor_search" type="text" readonly class="{{ $field }} cursor-pointer pr-24" placeholder="Choose a service first" disabled>
                                <input id="reception_appointment_doctor_id" type="hidden" required>
                                <button id="reception_doctor_picker_btn" type="button" class="{{ $pickerBtn }}" disabled>Browse</button>
                            </div>
                            <div id="receptionDoctorPreview" class="hidden mt-2 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 max-h-28 overflow-y-auto overscroll-contain space-y-0.5"></div>
                        </div>
                    </div>
                </section>

                {{-- 3. Schedule + reason --}}
                <section class="{{ $cardBase }} p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="{{ $step }}">3</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Date, time and reason</h2>
                            <p class="text-xs text-slate-500">Open slots come from the doctor's schedule. Taken slots are greyed out.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                        <div id="receptionAppointmentScheduleWrap" class="min-w-0">
                            <label class="{{ $label }}">Schedule <span class="text-red-500">*</span></label>
                            <input id="reception_appointment_date" type="hidden" required>
                            <input id="reception_appointment_time" type="hidden" required>
                            <button id="receptionScheduleTrigger" type="button" class="{{ $btnGhost }} w-full h-10 justify-start disabled:opacity-60 disabled:cursor-not-allowed" disabled>Select a doctor first</button>
                        </div>
                        <div class="min-w-0">
                            <div id="receptionScheduleCard" class="hidden rounded-xl border border-green-200 bg-green-50/60 px-3.5 py-2.5">
                                <div class="text-[0.72rem] font-medium text-green-700">Selected schedule</div>
                                <div id="receptionScheduleCardText" class="mt-0.5 text-[0.82rem] font-semibold text-green-800"></div>
                                <button id="receptionScheduleClearBtn" type="button" class="mt-1 text-[0.72rem] font-semibold text-green-700 underline hover:text-green-800">Clear</button>
                            </div>
                        </div>
                        <input id="reception_appointment_type" type="hidden" value="scheduled">
                        <div class="md:col-span-2 min-w-0">
                            <label for="reception_appointment_reason" class="{{ $label }}">Reason for visit <span class="text-slate-400">(optional)</span></label>
                            <div class="relative">
                                <input id="reception_appointment_reason" type="text" class="{{ $field }}" placeholder="e.g. Cough and fever for 3 days" autocomplete="off">
                                <x-reason-suggestions input="reception_appointment_reason" />
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Summary + submit --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-4 min-w-0">
                <div class="{{ $cardBase }} p-5">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Ready to book?</h2>
                    <p id="receptionBookProgressText" class="text-xs text-slate-500 mt-0.5">0 of 4 required steps done.</p>
                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div id="receptionBookProgressBar" class="h-full w-0 rounded-full bg-green-600 transition-all duration-200"></div>
                    </div>
                    <ul id="receptionBookChecklist" class="mt-4 space-y-3 text-[0.78rem]">
                        <li data-check="patient" class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Patient</div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                        <li data-check="service" class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Service</div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                        <li data-check="doctor" class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Doctor</div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                        <li data-check="schedule" class="flex items-start gap-2 text-slate-500"><span class="rec-dot mt-0.5"></span><div class="min-w-0"><div>Date and time</div><div data-summary class="truncate text-[0.72rem] font-medium text-slate-800"></div></div></li>
                    </ul>
                    <button id="receptionBookAppointmentSubmit" type="submit" class="{{ $btnPrimary }} w-full mt-5 h-10">
                        <span id="receptionBookAppointmentSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span id="receptionBookAppointmentSubmitLabel">Book appointment</span>
                    </button>
                    <p class="mt-3 text-[0.72rem] leading-relaxed text-slate-400">Appointments booked by receptionists are confirmed right away.</p>
                </div>
            </aside>
        </form>

        {{-- Hidden stubs for legacy result containers referenced by JS --}}
        <div id="receptionPatientResults" class="hidden absolute z-50 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-sm max-h-64 overflow-y-auto overscroll-contain"></div>
        <div id="receptionServiceResults" class="hidden absolute z-50 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-sm max-h-64 overflow-y-auto overscroll-contain"></div>
        <div id="receptionDoctorResults" class="hidden absolute z-50 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-sm max-h-64 overflow-y-auto overscroll-contain"></div>
    </div>

    {{-- ═════════ REQUESTS ═════════ --}}
    <div id="receptionAppointmentPanelRequests" class="hidden space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-[0.95rem] font-semibold text-slate-900">Appointment requests</h2>
                <p class="text-xs text-slate-500">Requests from the patient app and cancellation requests wait here for review.</p>
            </div>
            <button type="button" id="receptionRequestRefreshBtn" class="{{ $pillBtn }} self-start">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                <span id="receptionRequestRefreshLabel">Refresh</span>
            </button>
        </div>

        <div id="receptionRequestTableArea" class="{{ $cardBase }} overflow-hidden">
            <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[420px]">
                <table class="min-w-[560px] w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="{{ $thead }}">
                            <th class="{{ $th }} rounded-l-lg">Date</th>
                            <th class="{{ $th }}">Patient</th>
                            <th class="{{ $th }}">Service</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }} text-right rounded-r-lg">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="receptionRequestTableBody"></tbody>
                </table>
            </div>
            <div id="receptionRequestTableFooter" class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                <span id="receptionRequestMeta" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                <div id="receptionRequestPagination" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>
    </div>

    {{-- ═════════ MANAGE ═════════ --}}
    <div id="receptionAppointmentPanelManage" class="hidden space-y-5">
        <div id="receptionManageAppointmentError" class="hidden"></div>
        <div id="receptionManageAppointmentSuccess" class="hidden"></div>

        <div class="{{ $cardBase }} p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
                <div>
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Appointments</h2>
                    <p class="text-xs text-slate-500">Search by patient or doctor, or switch between calendar and table.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button id="receptionManageCalendarToggle" type="button" class="{{ $pillBtn }} border-green-600 bg-green-600 text-white hover:text-white hover:border-green-600">
                        <x-lucide-calendar class="w-[15px] h-[15px]" />
                        <span id="receptionManageCalendarToggleText">Table view</span>
                    </button>
                    <button id="receptionManageTodayOnlyBtn" type="button" class="{{ $pillBtn }} border-green-600 bg-green-600 text-white hover:text-white hover:border-green-600">Today only</button>
                    <button id="receptionManageClearFilterBtn" type="button" style="display:none" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-xl border border-red-200 bg-white text-[0.78rem] font-semibold text-red-700 transition-colors hover:bg-red-50">
                        <x-lucide-x class="w-[14px] h-[14px]" /> Clear filter
                    </button>
                    <button type="button" id="recBookRefreshBtn" class="{{ $pillBtn }}">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" /> Refresh
                    </button>
                </div>
            </div>

            <div id="receptionManageDateHeader" class="hidden mb-3 rounded-xl border border-green-200 bg-green-50/60 px-3.5 py-2 text-[0.78rem] font-semibold text-green-800"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-5 min-w-0">
                    <label for="receptionManageApptSearch" class="{{ $label }}">Search</label>
                    <input id="receptionManageApptSearch" type="text" class="{{ $field }}" placeholder="Search by patient or doctor">
                </div>
                <div class="lg:col-span-3 min-w-0">
                    <label for="receptionManageServiceSearch" class="{{ $label }}">Service</label>
                    <div class="relative">
                        <input id="receptionManageServiceSearch" type="text" class="{{ $field }}" placeholder="All services" autocomplete="off">
                        <input id="receptionManageServiceId" type="hidden">
                        <div id="receptionManageServiceResults" class="hidden absolute left-0 right-0 top-full mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-[0_12px_30px_rgba(15,23,42,0.12)] max-h-64 overflow-y-auto overscroll-contain z-50"></div>
                    </div>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="receptionManageSort" class="{{ $label }}">Sort by date</label>
                    <select id="receptionManageSort" class="{{ $field }}">
                        <option value="latest">Latest first</option>
                        <option value="oldest">Oldest first</option>
                    </select>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="receptionManageStatus" class="{{ $label }}">Status</label>
                    <select id="receptionManageStatus" class="{{ $field }}">
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="no_show">No-show</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Table view --}}
        <div id="receptionManageTableArea" class="hidden">
            <div class="{{ $cardBase }} overflow-hidden">
                <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[420px]">
                    <table class="min-w-[760px] w-full text-left text-xs text-slate-600">
                        <thead>
                            <tr class="{{ $thead }}">
                                <th class="{{ $th }} rounded-l-lg">Date</th>
                                <th class="{{ $th }}">Time</th>
                                <th class="{{ $th }}">Patient</th>
                                <th class="{{ $th }}">Service</th>
                                <th class="{{ $th }}">Doctor</th>
                                <th class="{{ $th }}">Status</th>
                                <th class="{{ $th }} text-right rounded-r-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="receptionManageAppointmentTableBody"></tbody>
                    </table>
                </div>
                <div id="receptionManageAppointmentTableFooter" class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                    <span id="receptionManageAppointmentMeta" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                    <div id="receptionManagePagination" class="flex items-center gap-1.5 flex-wrap"></div>
                </div>
            </div>
            <pre id="receptionManageAppointmentResult" class="hidden mt-3 text-[0.68rem] text-slate-600 bg-slate-50 border border-line rounded-xl px-3 py-2 overflow-x-auto"></pre>
        </div>

        {{-- Calendar view --}}
        <div id="receptionManageCalendarArea" class="{{ $cardBase }} overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between">
                <button id="receptionManageCalDatePrev" type="button" aria-label="Previous month" class="{{ $closeBtn }} border border-slate-200 bg-white text-slate-600 hover:text-slate-800">‹</button>
                <div id="receptionManageCalMonthLabel" class="text-[0.95rem] font-semibold text-slate-900"></div>
                <button id="receptionManageCalDateNext" type="button" aria-label="Next month" class="{{ $closeBtn }} border border-slate-200 bg-white text-slate-600 hover:text-slate-800">›</button>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-7 gap-1.5 text-[0.72rem] text-slate-500 mb-3 text-center font-medium">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div id="receptionManageCalDateGrid" class="grid grid-cols-7 grid-rows-[repeat(6,1fr)] gap-1.5 h-[520px]"></div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Checklist dots (Ready to book? card) */
    .rec-dot { width: 1rem; height: 1rem; border-radius: 9999px; border: 1.5px solid #cbd5e1; flex-shrink: 0; background: #fff; }
    #receptionBookChecklist li.is-done > div > div:first-child { color: #15803d; }
    #receptionBookChecklist li.is-done .rec-dot { border-color: #16a34a; background: #16a34a url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center/70% no-repeat; }
</style>


{{-- ═══════════════════════ PART 2: restyled modals ═══════════════════════ --}}

{{-- Selector (patient / service / doctor) --}}
<div id="receptionSelectorOverlay" class="hidden fixed inset-0 z-[80] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-5xl h-[88vh] {{ $modalCard }} overflow-hidden grid grid-cols-1 grid-rows-1 md:grid-cols-2">
        <div class="border-b md:border-b-0 md:border-r border-line flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div id="receptionSelectorTitle" class="text-[0.95rem] font-semibold text-slate-900">Select record</div>
                    <div id="receptionSelectorSubtitle" class="text-[0.75rem] text-slate-500">Recent records appear here.</div>
                </div>
                <button type="button" id="receptionSelectorClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-3 border-b border-line shrink-0">
                <label for="receptionSelectorSearch" class="{{ $label }}">Search</label>
                <div class="flex items-center gap-2">
                    <input id="receptionSelectorSearch" type="text" class="{{ $field }} flex-1" placeholder="Search records">
                    <button type="button" id="receptionSelectorRefreshBtn" title="Refresh list" aria-label="Refresh list" class="{{ $pillBtn }} !px-0 w-10 h-10 shrink-0">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                    </button>
                </div>
                <div id="receptionSelectorMatchWrap" class="hidden mt-2">
                    <button type="button" id="receptionSelectorMatchBtn" class="w-full h-9 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700">
                        <x-lucide-user-search class="w-[14px] h-[14px]" /> Match a patient
                    </button>
                </div>
                <div id="receptionSelectorMatchBar" class="hidden mt-2 items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50/60 px-3 py-1.5">
                    <span id="receptionSelectorMatchSummary" class="text-[0.72rem] font-semibold text-green-800 truncate">Matching active</span>
                    <button type="button" id="receptionSelectorMatchClearBtn" class="shrink-0 inline-flex items-center gap-1 h-7 px-2 rounded-lg border border-red-200 bg-white text-[0.7rem] font-semibold text-red-700 hover:bg-red-50">
                        <x-lucide-x class="w-3 h-3" /> Clear
                    </button>
                </div>
                <div id="receptionServiceFilterRow" class="hidden mt-2">
                    <label for="receptionServiceDeptFilterDisplay" class="{{ $label }}">Department</label>
                    <input id="receptionServiceDeptFilterDisplay" type="text" readonly class="{{ $field }} cursor-pointer" placeholder="All departments">
                    <input id="receptionServiceDeptFilter" type="hidden" value="">
                </div>
                <div id="receptionSelectorError" class="hidden mt-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>
                <div id="receptionSelectorListLabel" class="mt-2 text-[0.72rem] text-slate-500">Latest records</div>
            </div>
            <div id="receptionSelectorListBody" class="flex-1 overflow-y-auto p-4 space-y-2 scrollbar-hidden">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading records…</div>
            </div>
        </div>
        <div class="flex flex-col min-h-0 bg-slate-50/60">
            <div class="hidden md:block px-5 py-4 border-b border-line shrink-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Details</div>
                <div class="text-[0.75rem] text-slate-500">Review the selected record before confirming.</div>
            </div>
            <div id="receptionSelectorDetailBody" class="hidden md:block flex-1 overflow-y-auto p-5">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a record to view details.</div>
            </div>
            <div class="px-5 py-4 border-t border-line bg-white shrink-0 flex flex-wrap items-center justify-end gap-2">
                <button type="button" id="receptionSelectorCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="receptionSelectorConfirm" class="{{ $btnPrimary }}" disabled>Select</button>
            </div>
        </div>
    </div>
</div>

{{-- Department picker --}}
<div id="receptionServiceDeptPickerOverlay" class="hidden fixed inset-0 z-[85] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md h-[85vh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Filter by department</div>
                <div class="text-[0.75rem] text-slate-500">Tap a department to apply it right away.</div>
            </div>
            <button type="button" id="receptionServiceDeptPickerClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="px-5 py-3 border-b border-line shrink-0">
            <label for="receptionServiceDeptPickerSearch" class="{{ $label }}">Search</label>
            <div class="relative">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><x-lucide-search class="w-[14px] h-[14px]" /></span>
                <input id="receptionServiceDeptPickerSearch" type="text" autocomplete="off" class="{{ $field }} pl-9" placeholder="Search department">
            </div>
        </div>
        <div id="receptionServiceDeptPickerListBody" class="flex-1 overflow-y-auto p-4 space-y-1.5 scrollbar-hidden">
            <div class="py-8 text-center text-[0.78rem] text-slate-400">Loading departments&hellip;</div>
        </div>
        <div class="px-5 py-4 border-t border-line flex items-center justify-between gap-2 shrink-0">
            <button type="button" id="receptionServiceDeptPickerClear" class="{{ $btnGhost }}">Clear</button>
            <button type="button" id="receptionServiceDeptPickerCancel" class="{{ $btnGhost }}">Cancel</button>
        </div>
    </div>
</div>

<x-patient-match-modal />

{{-- Book confirm --}}
<div id="receptionBookConfirmOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-sm {{ $modalCard }} p-5">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-amber-50 border border-amber-100 text-amber-700"><x-lucide-info class="w-[18px] h-[18px]" /></span>
            <div class="flex-1 min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Confirm</div>
                <div id="receptionBookConfirmMessage" class="text-[0.8rem] text-slate-600 mt-0.5">Are you sure?</div>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <button type="button" id="receptionBookConfirmCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="receptionBookConfirmOk" class="{{ $btnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

{{-- Book review --}}
<div id="receptionBookReviewOverlay" class="hidden fixed inset-0 z-[75] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[90vh] flex flex-col {{ $modalCard }}">
        <div class="px-5 py-4 border-b border-line flex items-start gap-3 shrink-0">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-brand-soft text-brand"><x-lucide-calendar-check class="w-[18px] h-[18px]" /></span>
            <div class="min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Review appointment</div>
                <p class="text-[0.75rem] text-slate-500">Check the details below before booking.</p>
            </div>
        </div>
        <div id="receptionBookReviewContent" class="px-5 py-4 overflow-y-auto min-h-0 text-[0.8rem] text-slate-700 leading-relaxed"></div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button" id="receptionBookReviewCancel" class="{{ $btnGhost }}">Go back</button>
            <button type="button" id="receptionBookReviewOk" class="{{ $btnPrimary }}">Book appointment</button>
        </div>
    </div>
</div>

{{-- Schedule picker --}}
<div id="receptionScheduleOverlay" class="hidden fixed inset-0 z-[80] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-5xl h-[88vh] {{ $modalCard }} overflow-hidden grid grid-cols-1 md:grid-cols-2">
        <div class="border-b md:border-b-0 md:border-r border-line flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[0.95rem] font-semibold text-slate-900">Select date</div>
                    <div class="text-[0.75rem] text-slate-500">Dates with a red badge already have bookings.</div>
                </div>
                <button type="button" id="receptionScheduleClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-3 border-b border-line shrink-0 flex items-center justify-between">
                <button id="receptionScheduleDatePrev" type="button" aria-label="Previous month" class="{{ $closeBtn }} border border-slate-200 bg-white">‹</button>
                <div id="receptionScheduleMonthLabel" class="text-[0.85rem] font-semibold text-slate-900"></div>
                <button id="receptionScheduleDateNext" type="button" aria-label="Next month" class="{{ $closeBtn }} border border-slate-200 bg-white">›</button>
            </div>
            <div class="p-4 flex-1 overflow-y-auto">
                <div class="grid grid-cols-7 gap-1 text-[0.72rem] text-slate-500 mb-2 text-center font-medium">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div id="receptionScheduleDateGrid" class="grid grid-cols-7 gap-1"></div>
            </div>
        </div>
        <div class="flex flex-col min-h-0 bg-slate-50/60">
            <div class="px-5 py-4 border-b border-line shrink-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Select time</div>
                <div id="receptionScheduleTimeHint" class="text-[0.75rem] text-slate-500">Select a date to view time slots.</div>
            </div>
            <div id="receptionScheduleTimeBody" class="flex-1 overflow-y-auto p-5">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a date to load time slots.</div>
            </div>
            <div class="px-5 py-4 border-t border-line bg-white shrink-0 flex flex-wrap items-center justify-end gap-2">
                <button type="button" id="receptionScheduleCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="receptionScheduleSetBtn" class="{{ $btnPrimary }}" disabled>Set schedule</button>
            </div>
        </div>
    </div>
</div>


{{-- ═══════════════════════ PART 3: class-only restyled modals (same IDs) ═══════════════════════ --}}

<!-- Manage Patient History Modal -->
<div id="managePatientHistoryOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none {{ $modalCard }} flex overflow-hidden">
        <!-- History list (left) -->
        <div class="w-1/2 border-r border-slate-200 flex flex-col min-h-0">
            <div id="manageHistListSection" class="flex flex-col min-h-0 h-full">
                <div class="px-5 py-4 border-b border-line shrink-0 flex items-center justify-between">
                    <div>
                        <div class="text-[0.95rem] font-semibold text-slate-900">Patient History</div>
                        <div id="managePatientHistSubtitle" class="text-[0.75rem] text-slate-500">Loading…</div>
                    </div>
                    <button type="button" id="managePatientHistClose" class="{{ $closeBtn }}">
                        <x-lucide-x class="w-[18px] h-[18px]" />
                    </button>
                </div>
                <div class="px-5 py-3 border-b border-line shrink-0 grid grid-cols-4 gap-2">
                    <div class="col-span-2">
                        <label class="{{ $label }}">Date range</label>
                        <div class="flex items-center gap-1">
                            <input id="managePatientHistDateFrom" type="date" class="{{ $field }} !h-8 !text-[0.7rem] !px-2" title="From date">
                            <span class="text-[0.7rem] text-slate-400">to</span>
                            <input id="managePatientHistDateTo" type="date" class="{{ $field }} !h-8 !text-[0.7rem] !px-2" title="To date">
                        </div>
                    </div>
                    <div>
                        <label class="{{ $label }}">Status</label>
                        <select id="managePatientHistStatus" class="{{ $field }} !h-8 !text-[0.7rem] !px-2">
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
                        <select id="managePatientHistType" class="{{ $field }} !h-8 !text-[0.7rem] !px-2">
                            <option value="">All</option>
                            <option value="walk_in">Walk In</option>
                            <option value="scheduled">Scheduled</option>
                        </select>
                    </div>
                </div>
                <div id="managePatientHistBody" class="flex-1 overflow-y-auto p-3 space-y-2">
                    <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>
                </div>
            </div>
            <!-- Reschedule Appointment panel -->
            <div id="manageHistChangePanel" class="hidden flex-1 flex flex-col min-h-0">
                <div class="px-5 py-4 border-b border-line shrink-0 flex items-center gap-3">
                    <button id="manageHistChangeBack" type="button" class="{{ $closeBtn }} border border-slate-200 bg-white">
                        <x-lucide-arrow-left class="w-[14px] h-[14px]" />
                    </button>
                    <div class="flex-1 min-w-0">
                        <div class="text-[0.95rem] font-semibold text-slate-900">Reschedule Appointment</div>
                        <div id="manageHistChangeSubtitle" class="text-[0.75rem] text-slate-500">Select a new doctor, date and time.</div>
                    </div>
                    <button id="manageHistChangeRefreshBtn" type="button" class="{{ $closeBtn }} border border-slate-200 bg-white" title="Refresh dates" aria-label="Refresh dates">
                        <x-lucide-refresh-cw class="w-[14px] h-[14px]" />
                    </button>
                </div>
                <div class="px-5 py-3 border-b border-line shrink-0">
                    <label class="{{ $label }}">Doctor</label>
                    <select id="manageHistChangeDoctor" class="{{ $field }}"></select>
                </div>
                <div class="flex-1 overflow-y-auto">
                    <div class="px-5 py-3 border-b border-line">
                        <label class="{{ $label }}">Select Date</label>
                        <div id="manageHistChangeNotice" class="hidden mb-2 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-2 text-[0.7rem] leading-snug text-amber-800"></div>
                        <div class="flex items-center justify-between mb-2">
                            <button id="manageHistChangeCalPrev" type="button" class="{{ $closeBtn }} border border-slate-200 bg-white">‹</button>
                            <div id="manageHistChangeCalMonth" class="text-xs font-semibold text-slate-800"></div>
                            <button id="manageHistChangeCalNext" type="button" class="{{ $closeBtn }} border border-slate-200 bg-white">›</button>
                        </div>
                        <div class="grid grid-cols-7 gap-0.5 text-[0.6rem] text-slate-400 mb-1 text-center font-medium">
                            <div>Su</div><div>Mo</div><div>Tu</div><div>We</div><div>Th</div><div>Fr</div><div>Sa</div>
                        </div>
                        <div id="manageHistChangeCalGrid" class="grid grid-cols-7 gap-0.5"></div>
                    </div>
                    <div class="px-5 py-3">
                        <label class="{{ $label }}">Select Time</label>
                        <div id="manageHistChangeTimeBody">
                            <div class="text-center text-[0.72rem] text-slate-400 py-4">Select a date to view time slots.</div>
                        </div>
                    </div>
                </div>
                <div class="px-5 py-4 border-t border-line shrink-0 bg-white">
                    <button id="manageHistChangeConfirmBtn" type="button" class="{{ $btnPrimary }} w-full" disabled>Confirm Reschedule</button>
                </div>
            </div>
        </div>
        <!-- Detail panel (right) -->
        <div id="managePatientHistDetailPanel" class="w-1/2 flex flex-col min-h-0 bg-slate-50/50">
            <div class="px-5 py-4 border-b border-slate-200 shrink-0 flex items-center justify-between bg-white">
                <div class="text-[0.95rem] font-semibold text-slate-900">Appointment Details</div>
            </div>
            <div id="managePatientHistDetailBody" class="flex-1 overflow-y-auto p-4">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>
            </div>
            <div class="px-5 py-4 border-t border-slate-200 shrink-0 bg-white flex items-center gap-3">
                <div class="flex-1">
                    <label class="{{ $label }}">Change Status</label>
                    <select id="managePatientHistStatusSelect" class="{{ $field }}" disabled>
                        <option value="">Select status</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="no_show">No-show</option>
                    </select>
                </div>
                <button id="managePatientHistUpdateBtn" type="button" class="{{ $btnPrimary }} self-end" disabled>Update Status</button>
            </div>
        </div>
    </div>
</div>

{{-- Review Appointment Request Modal --}}
<div id="reqReviewOverlay" class="hidden fixed inset-0 z-[75] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none {{ $modalCard }} flex overflow-hidden">
        <div id="reqReviewLeftPanel" class="w-1/2 border-r border-slate-200 flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-center justify-between">
                <div>
                    <div class="text-[0.95rem] font-semibold text-slate-900">Appointment Request</div>
                    <div id="reqReviewSubtitle" class="text-[0.75rem] text-slate-500">Review the patient's request.</div>
                </div>
                <button type="button" id="reqReviewClose" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div id="reqReviewDetailBody" class="flex-1 overflow-y-auto p-4">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading request…</div>
            </div>
        </div>
        <div class="w-1/2 flex flex-col min-h-0 bg-slate-50/50 relative">
            <div id="reqReviewAssignHeader" class="px-5 py-4 border-b border-slate-200 shrink-0 bg-white flex items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="text-[0.95rem] font-semibold text-slate-900">Assign Doctor &amp; Schedule</div>
                    <div class="text-[0.75rem] text-slate-500">Pick a doctor, then a date and time.</div>
                </div>
                <button id="reqReviewRefreshBtn" type="button" class="{{ $closeBtn }} border border-slate-200 bg-white" title="Refresh doctors and schedule" aria-label="Refresh doctors and schedule">
                    <x-lucide-refresh-cw class="w-[14px] h-[14px]" />
                </button>
            </div>
            <div id="reqReviewDoctorRow" class="px-5 py-3 border-b border-line shrink-0 bg-white">
                <label class="{{ $label }}">Doctor</label>
                <select id="reqReviewDoctor" class="{{ $field }}"></select>
            </div>
            <div id="reqReviewPickerBody" class="flex-1 overflow-y-auto">
                <div class="px-5 py-3 border-b border-line">
                    <label class="{{ $label }}">Select Date</label>
                    <div id="reqReviewNotice" class="hidden mb-2 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-2 text-[0.7rem] leading-snug text-amber-800"></div>
                    <div class="flex items-center justify-between mb-2">
                        <button id="reqReviewCalPrev" type="button" class="{{ $closeBtn }} border border-slate-200 bg-white">‹</button>
                        <div id="reqReviewCalMonth" class="text-xs font-semibold text-slate-800"></div>
                        <button id="reqReviewCalNext" type="button" class="{{ $closeBtn }} border border-slate-200 bg-white">›</button>
                    </div>
                    <div class="grid grid-cols-7 gap-0.5 text-[0.6rem] text-slate-400 mb-1 text-center font-medium">
                        <div>Su</div><div>Mo</div><div>Tu</div><div>We</div><div>Th</div><div>Fr</div><div>Sa</div>
                    </div>
                    <div id="reqReviewCalGrid" class="grid grid-cols-7 gap-0.5"></div>
                </div>
                <div class="px-5 py-3">
                    <label class="{{ $label }}">Select Time</label>
                    <div id="reqReviewTimeBody">
                        <div class="text-center text-[0.72rem] text-slate-400 py-4">Select a date to view time slots.</div>
                    </div>
                </div>
            </div>
            <div class="px-5 py-4 border-t border-line shrink-0 bg-white flex items-center gap-2">
                <button id="reqReviewCancel" type="button" class="{{ $btnGhost }}">{{ 'Cancel' }}</button>
                <button id="reqReviewApprove" type="button" class="{{ $btnPrimary }} flex-1" disabled>Approve Appointment</button>
            </div>
            <div id="reqReviewAssignLoading" class="hidden absolute inset-0 z-20 bg-white/85">
                <div class="w-full h-full flex flex-col items-center justify-center gap-2">
                    <span class="w-5 h-5 border-2 border-slate-300 border-t-green-600 rounded-full animate-spin"></span>
                    <span class="text-[0.75rem] font-medium text-slate-500">Loading doctors and schedule…</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Consultation Receipt Modal --}}
<div id="manageApptConsultReceiptModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Consultation Summary</div>
                <div id="manageApptConsultReceiptSubtitle" class="text-[0.75rem] text-slate-500">Printable consultation summary.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="manageApptConsultReceiptPrintBtn" class="{{ $btnPrimary }}">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="manageApptConsultReceiptCloseBtn" class="{{ $pillBtn }}">
                    Close
                </button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="manageApptConsultReceiptIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

{{-- Change Appointment / Doctor picker (leave structure intact; JS drives it) --}}
<div id="receptionBookDocPickerOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg {{ $modalCard }}">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Reschedule Appointment</div>
                <div id="recBookPickerSubtitle" class="text-[0.75rem] text-slate-500">Select a new date and time.</div>
            </div>
            <button id="receptionBookDocPickerClose" type="button" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>
        <div class="px-5 py-2 border-b border-slate-50">
            <button type="button" id="recBookToggleDoctor" class="inline-flex items-center gap-1.5 text-[0.72rem] font-medium text-slate-600 hover:text-green-600 transition-colors">
                <x-lucide-user-plus class="w-[14px] h-[14px]" />
                <span>Change Doctor</span>
                <span id="recBookToggleDoctorCaret" class="text-[0.6rem] ml-1">&#x25BC;</span>
            </button>
            <div id="recBookCurrentDoctorLabel" class="text-[0.68rem] text-slate-400 mt-0.5"></div>
        </div>
        <div id="recBookDoctorListWrap" class="hidden px-4 py-3 max-h-56 overflow-y-auto scrollbar-hidden space-y-2 border-b border-line">
            <div id="receptionBookDocPickerBody" class="space-y-2">
                <div class="text-[0.78rem] text-slate-400">Loading doctors...</div>
            </div>
        </div>
        <div id="recBookSlotPicker" class="border-t border-line">
            <div class="px-4 py-3 space-y-3">
                <div>
                    <label class="{{ $label }}">Select Date</label>
                    <div id="recBookDateOptions" class="flex gap-2 overflow-x-auto pb-1 scrollbar-thin scrollbar-thumb-slate-200"></div>
                </div>
                <div>
                    <label class="{{ $label }}">Select Time</label>
                    <div id="recBookTimeOptions" class="flex flex-wrap gap-1.5"></div>
                </div>
                <button type="button" id="recBookConfirmSlotBtn" class="{{ $btnPrimary }} w-full" disabled>
                    Confirm Reschedule
                </button>
            </div>
        </div>
    </div>
</div>

<template id="receptionBookAppointmentIconX">
    <x-lucide-x class="w-[18px] h-[18px]" />
</template>


<script>
    ;(function () {
        function onReady() {
        // The schedule picker and the date/time helpers it needs are shared with
        // the header's rescheduling panel, so they live in one place now
        // (components/schedule-picker.blade.php). Aliased here rather than
        // renamed so the rest of this file keeps reading naturally.
        var mhoSchedule = window.mhoSchedulePicker || {}
        var createSchedulePicker = mhoSchedule.create
        var normalizeDayKey = mhoSchedule.normalizeDayKey
        var minutesFromHHMM = mhoSchedule.minutesFromHHMM
        var doctorSchedulesForDay = mhoSchedule.schedulesForDay
        var doctorDisplayName = mhoSchedule.doctorDisplayName
        var doctorLabel = mhoSchedule.doctorLabel
        var designationMatches = mhoSchedule.designationMatches

        function bindPerRender(key, eventName, handler) {
            var registry = window.__receptionBookApptDocHandlers || (window.__receptionBookApptDocHandlers = {})
            if (registry[key]) document.removeEventListener(eventName, registry[key])
            registry[key] = handler
            document.addEventListener(eventName, handler)
            return true
        }

        var iconX = (function () {
            var tpl = document.getElementById('receptionBookAppointmentIconX')
            return tpl ? String(tpl.innerHTML || '').trim() : ''
        })()
        var tabBookBtn = document.getElementById('receptionAppointmentTabBook')
        var tabRequestsBtn = document.getElementById('receptionAppointmentTabRequests')
        var tabManageBtn = document.getElementById('receptionAppointmentTabManage')
        var panelBook = document.getElementById('receptionAppointmentPanelBook')
        var panelRequests = document.getElementById('receptionAppointmentPanelRequests')
        var panelManage = document.getElementById('receptionAppointmentPanelManage')

        var appointmentTabs = [
            { key: 'book', button: tabBookBtn, panel: panelBook },
            { key: 'requests', button: tabRequestsBtn, panel: panelRequests },
            { key: 'manage', button: tabManageBtn, panel: panelManage }
        ]

        // ── PATCH A: setAppointmentTab ──
        function setAppointmentTab(tab) {
            var on  = ['border-green-600', 'bg-green-600', 'text-white']
            var off = ['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50']
            appointmentTabs.forEach(function (entry) {
                var isActive = entry.key === tab
                if (entry.panel) entry.panel.classList.toggle('hidden', !isActive)
                if (!entry.button) return
                on.forEach(function (c) { entry.button.classList.toggle(c, isActive) })
                off.forEach(function (c) { entry.button.classList.toggle(c, !isActive) })
            })
            if (tab === 'requests' && typeof loadAppointmentRequests === 'function') {
                loadAppointmentRequests(1)
            }
        }

        appointmentTabs.forEach(function (entry) {
            if (!entry.button) return
            entry.button.addEventListener('click', function () { setAppointmentTab(entry.key) })
        })
        setAppointmentTab('book')

        var form = document.getElementById('receptionBookAppointmentForm')
        var errorBox = document.getElementById('receptionBookAppointmentError')
        var submitBtn = document.getElementById('receptionBookAppointmentSubmit')
        var submitSpinner = document.getElementById('receptionBookAppointmentSpinner')
        var submitLabel = document.getElementById('receptionBookAppointmentSubmitLabel')
        var patientSearch = document.getElementById('reception_patient_search')
        var patientSelect = document.getElementById('reception_appointment_patient_id')
        var patientResults = document.getElementById('receptionPatientResults')
        var patientPreview = document.getElementById('receptionPatientPreview')
        var patientSummaryEmpty = document.getElementById('receptionAppointmentPatientSummaryEmpty')
        var patientSummaryDetails = document.getElementById('receptionAppointmentPatientSummaryDetails')
        var patientSummaryVisit = document.getElementById('receptionAppointmentPatientSummaryVisit')
        var patientSummaryService = document.getElementById('receptionAppointmentPatientSummaryService')
        var patientSummaryDoctor = document.getElementById('receptionAppointmentPatientSummaryDoctor')
        var patientPickerBtn = document.getElementById('reception_patient_picker_btn')
        var serviceSearch = document.getElementById('reception_service_search')
        var serviceSelect = document.getElementById('reception_appointment_service_id')
        var serviceResults = document.getElementById('receptionServiceResults')
        var selectedServicesEl = document.getElementById('receptionSelectedServices')
        var servicePickerBtn = document.getElementById('reception_service_picker_btn')
        var doctorSearch = document.getElementById('reception_doctor_search')
        var doctorSelect = document.getElementById('reception_appointment_doctor_id')
        var doctorResults = document.getElementById('receptionDoctorResults')
        var doctorPreview = document.getElementById('receptionDoctorPreview')
        var doctorPickerBtn = document.getElementById('reception_doctor_picker_btn')
        var dateInput = document.getElementById('reception_appointment_date')
        var timeInput = document.getElementById('reception_appointment_time')
        var scheduleWrap = document.getElementById('receptionAppointmentScheduleWrap')
        var scheduleTrigger = document.getElementById('receptionScheduleTrigger')
        var scheduleCard = document.getElementById('receptionScheduleCard')
        var scheduleCardText = document.getElementById('receptionScheduleCardText')
        var scheduleClearBtn = document.getElementById('receptionScheduleClearBtn')
        var scheduleOverlay = document.getElementById('receptionScheduleOverlay')
        var scheduleCloseBtn = document.getElementById('receptionScheduleClose')
        var scheduleDateGrid = document.getElementById('receptionScheduleDateGrid')
        var scheduleMonthLabel = document.getElementById('receptionScheduleMonthLabel')
        var scheduleDatePrev = document.getElementById('receptionScheduleDatePrev')
        var scheduleDateNext = document.getElementById('receptionScheduleDateNext')
        var scheduleTimeBody = document.getElementById('receptionScheduleTimeBody')
        var scheduleTimeHint = document.getElementById('receptionScheduleTimeHint')
        var scheduleCancelBtn = document.getElementById('receptionScheduleCancel')
        var scheduleSetBtn = document.getElementById('receptionScheduleSetBtn')
        var services = []
        var doctors = []
        var servicesLoaded = false
        var servicesLoading = false
        var doctorsLoaded = false
        var doctorsLoading = false
        var doctorSchedules = []
        var doctorAvailableDaySet = {}
        var doctorAppointments = []
        var doctorMonthAppointments = {}
        var selectedSlotStart = null
        var slotMinutes = 30
        var patientSearchTimer = null
        var selectedPatient = null
        var bookServiceSearchPage = 1
        var bookServiceSearchResults = []
        var bookServiceSearchHasMore = false
        var bookServiceSearchQuery = ''
        var bookServiceSearchLoading = false
        var bookServiceDeptFilter = ''
        var bookPatientSearchPage = 1
        var bookPatientSearchResults = []
        var bookPatientSearchHasMore = false
        var bookPatientSearchQuery = ''
        var bookPatientSearchLoading = false
        var receptionBrowseCacheKeyPrefix = 'reception_browse_cache:'
        var bookDoctorSearchPage = 1
        var bookDoctorSearchResults = []
        var bookDoctorSearchHasMore = false
        var bookDoctorSearchQuery = ''
        var bookDoctorSearchLoading = false
        var selectedServices = []
        var selectedDoctor = null
        var previousDoctorId = 0
        var previousServiceIds = []
        var previousServiceIdSet = {}
        var selectorOverlay = document.getElementById('receptionSelectorOverlay')
        var selectorCloseBtn = document.getElementById('receptionSelectorClose')
        var selectorTitle = document.getElementById('receptionSelectorTitle')
        var selectorSubtitle = document.getElementById('receptionSelectorSubtitle')
        var selectorSearch = document.getElementById('receptionSelectorSearch')
        var selectorRefreshBtn = document.getElementById('receptionSelectorRefreshBtn')
        var selectorListLabel = document.getElementById('receptionSelectorListLabel')
        var selectorListBody = document.getElementById('receptionSelectorListBody')
        var selectorDetailBody = document.getElementById('receptionSelectorDetailBody')
        var selectorCancelBtn = document.getElementById('receptionSelectorCancel')
        var selectorConfirmBtn = document.getElementById('receptionSelectorConfirm')
        var serviceFilterRow = document.getElementById('receptionServiceFilterRow')
        var serviceDeptFilter = document.getElementById('receptionServiceDeptFilter')
        var serviceDeptFilterDisplay = document.getElementById('receptionServiceDeptFilterDisplay')
        var serviceDeptPickerOverlay = document.getElementById('receptionServiceDeptPickerOverlay')
        var serviceDeptPickerSearch = document.getElementById('receptionServiceDeptPickerSearch')
        var serviceDeptPickerListBody = document.getElementById('receptionServiceDeptPickerListBody')
        var serviceDeptPickerClose = document.getElementById('receptionServiceDeptPickerClose')
        var serviceDeptPickerCancel = document.getElementById('receptionServiceDeptPickerCancel')
        var serviceDeptPickerClear = document.getElementById('receptionServiceDeptPickerClear')
        var serviceDeptOptions = []
        var selectorError = document.getElementById('receptionSelectorError')
        var selectorMatchWrap = document.getElementById('receptionSelectorMatchWrap')
        var selectorMatchBtn = document.getElementById('receptionSelectorMatchBtn')
        var selectorMatchBar = document.getElementById('receptionSelectorMatchBar')
        var selectorMatchSummary = document.getElementById('receptionSelectorMatchSummary')
        var selectorMatchClearBtn = document.getElementById('receptionSelectorMatchClearBtn')

        var bookPatientMatchCriteria = {}

        function bookPatientMatchActive() {
            return Object.keys(bookPatientMatchCriteria).length > 0
        }

        function setBookPatientMatchBar(criteria) {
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

        function refreshBookPatientList() {
            if (selectorState.type !== 'patient') return
            var query = String(selectorSearch ? selectorSearch.value : '').trim()
            var matching = bookPatientMatchActive()
            var requestId = ++selectorState.searchSeq
            setSelectorLoading(matching ? 'Matching patients…' : (query ? 'Searching patients…' : 'Loading patients…'))
            bookPatientSearchQuery = matching ? '' : query
            bookPatientSearchPage = 1
            var request = matching
                ? fetchBookPatientsPage('', 1, bookPatientMatchCriteria)
                : (query ? fetchBookPatientsPage(query, 1) : ensureBookPatientsLoaded())
            request.then(function (result) {
                if (selectorState.type !== 'patient' || selectorState.searchSeq !== requestId) return
                bookPatientSearchResults = result.data
                bookPatientSearchHasMore = result.hasMore
                buildBookPatientList(result.data, matching ? '' : query, result.hasMore)
                if (matching && selectorListLabel) selectorListLabel.textContent = 'Match results'
            })
        }

        if (selectorMatchBtn) {
            selectorMatchBtn.addEventListener('click', function () {
                if (!window.MhoPatientMatch) return
                window.MhoPatientMatch.open({
                    title: 'Match a patient',
                    subtitle: 'Fill in any details you know - only patients matching every filled field are returned.',
                    submitLabel: 'Match patients',
                    onSearch: function (criteria) {
                        bookPatientMatchCriteria = criteria || {}
                        setBookPatientMatchBar(bookPatientMatchCriteria)
                        if (selectorSearch) selectorSearch.value = ''
                        refreshBookPatientList()
                    }
                })
            })
        }
        if (selectorMatchClearBtn) {
            selectorMatchClearBtn.addEventListener('click', function () {
                bookPatientMatchCriteria = {}
                setBookPatientMatchBar(null)
                if (selectorSearch) selectorSearch.value = ''
                refreshBookPatientList()
            })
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

        function stagedHasConsultation() {
            return (selectorState.stagedServices || []).some(function (entry) {
                return serviceCategoryOf(entry) === 'consultation'
            })
        }

        function stagedSetValid() {
            var list = Array.isArray(selectorState.stagedServices) ? selectorState.stagedServices : []
            var labRequiresConsultation = list.some(function (entry) {
                return serviceCategoryOf(entry) === 'laboratory' && entry.requires_consultation === true
            })
            return !(labRequiresConsultation && !stagedHasConsultation())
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
        var selectorState = {
            type: '',
            items: [],
            activeItem: null,
            stagedServices: [],
            searchTimer: null,
            searchSeq: 0
        }

        function setBookSubmitting(isSubmitting) {
            if (submitBtn) submitBtn.disabled = !!isSubmitting
            if (submitSpinner) submitSpinner.classList.toggle('hidden', !isSubmitting)
            if (submitLabel) submitLabel.textContent = isSubmitting ? 'Booking…' : 'Book appointment'
        }

        function showBookAppointmentError(message) {
            if (!errorBox) return
            errorBox.textContent = message || ''
            if (message) {
                errorBox.classList.remove('hidden')
            } else {
                errorBox.classList.add('hidden')
            }
        }

        function showBookAppointmentSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function normalizeText(value) {
            return String(value || '').trim().toLowerCase()
        }

        function extractServiceCategory(serviceName) {
            var s = String(serviceName || '').trim()
            if (!s) return ''
            var parts = s.split(':')
            return normalizeText(parts[0] || s)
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

        function patientLabel(p) {
            var parts = [p && p.firstname, p && p.middlename, p && p.lastname].filter(function (v) { return String(v || '').trim() !== '' })
            var name = parts.join(' ').trim()
            if (name) return name
            if (p && p.email) return String(p.email)
            return 'Patient'
        }

        function patientDisplayName(patient) {
            if (!patient) return ''
            var name = [patient.firstname, patient.middlename, patient.lastname]
                .filter(function (v) { return String(v || '').trim() !== '' })
                .join(' ')
                .trim()
            if (!name) name = patient.email ? String(patient.email) : ''
            return name
        }

        function serviceDisplayName(service) {
            if (!service) return ''
            return String(service.service_name || service.name || '').trim()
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
            return t === 'both' || t === 'scheduled'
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

        function bookServiceFilterPass(service, stagedServices) {
            if (!service) return false
            if (!serviceTypeAllowed(service)) return false
            if (serviceCategoryOf(service) !== 'consultation') return false
            if (bookServiceDeptFilter && serviceDeptOf(service) !== bookServiceDeptFilter) return false
            var anchorDept = consultationAnchorDept(stagedServices)
            if (anchorDept && serviceDeptOf(service) !== anchorDept) return false
            return true
        }

        function fetchServiceDepartments() {
            if (typeof apiFetch !== 'function') return Promise.resolve([])
            var params = 'per_page=1&service_type=both,scheduled&category=consultation&with_departments=1'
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
                var isSel = bookServiceDeptFilter !== '' && bookServiceDeptFilter === dept.toLowerCase()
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
                    setBookServiceDept(this.getAttribute('data-dept') || '')
                    closeServiceDeptPicker()
                    renderSelectorServiceList()
                }
            })
        }

        function setBookServiceDept(dept) {
            var next = String(dept || '').trim()
            bookServiceDeptFilter = next ? next.toLowerCase() : ''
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
            if (selectorListBody) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">' + escapeHtml(message || 'Loading records…') + '</div>'
            }
        }

        function updateSelectorConfirmState() {
            if (!selectorConfirmBtn) return
            var hasSelection = false
            if (selectorState.type === 'service') {
                hasSelection = !!(selectorState.stagedServices && selectorState.stagedServices.length && stagedSetValid())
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
                    '<div class="{{ $infoCard }}">' +
                        '<div class="flex items-start gap-3">' +
                            renderProfileAvatar(patient, name) +
                            '<div class="min-w-0 flex-1">' +
                                '<div class="{{ $infoLabel }}">Patient</div>' +
                                '<div class="text-base font-semibold text-slate-900 break-words">' + escapeHtml(name) + '</div>' +
                                '<div class="mt-1 text-[0.78rem] text-slate-500">' + escapeHtml(patient && patient.email ? patient.email : '') + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Patient Summary</div>' +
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
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Selected Services</div>' +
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
                    '<div class="{{ $infoCard }}">' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.82rem] font-semibold text-slate-900">' + escapeHtml(serviceDisplayName(service) || 'Service') + '</div>' +
                                '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || '-') + '</div>' +
                                svcBadges +
                            '</div>' +
                            '<button type="button" class="selector-service-remove shrink-0 inline-flex items-center justify-center w-6 h-6 rounded-md border border-slate-200 bg-white text-slate-400 hover:bg-red-50 hover:text-red-500 hover:border-red-200 transition-colors" data-service-id="' + escapeHtml(sid) + '" title="Remove service">' + iconX + '</button>' +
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
                    refreshBookServiceList()
                    renderSelectorServiceDetail()
                })
            })
            if (!stagedSetValid()) {
                showSelectorServiceError('This service requires a consultation. Please add a consultation service first.')
            } else {
                showSelectorServiceError('')
            }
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
                    '<div class="{{ $infoCard }}">' +
                        '<div class="flex items-start gap-3">' +
                            renderProfileAvatar(doctor, name) +
                            '<div class="min-w-0 flex-1">' +
                                '<div class="{{ $infoLabel }}">Doctor</div>' +
                                '<div class="text-base font-semibold text-slate-900 break-words">' + escapeHtml(name) + '</div>' +
                                '<div class="mt-1 text-[0.78rem] text-slate-500">' + escapeHtml(doctor.designation || 'No designation') + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Doctor Summary</div>' +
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

        function fetchBookPatients(query) {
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

        function fetchBookPatientsPage(query, page, matchCriteria) {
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

        function ensureBookPatientsLoaded() {
            var cacheKey = 'patients_latest'
            var cacheEntry = loadReceptionBrowseCacheEntry(cacheKey)
            if (cacheEntry.loaded) {
                bookPatientSearchResults = Array.isArray(cacheEntry.items) ? cacheEntry.items.slice() : []
                bookPatientSearchHasMore = !!cacheEntry.hasMore
                bookPatientSearchQuery = ''
                bookPatientSearchPage = 1
                return Promise.resolve(cloneBrowsePageResult(bookPatientSearchResults, bookPatientSearchHasMore))
            }
            if (cacheEntry.promise) {
                return cacheEntry.promise.then(function (result) {
                    bookPatientSearchResults = Array.isArray(result.data) ? result.data.slice() : []
                    bookPatientSearchHasMore = !!result.hasMore
                    bookPatientSearchQuery = ''
                    bookPatientSearchPage = 1
                    return cloneBrowsePageResult(bookPatientSearchResults, bookPatientSearchHasMore)
                })
            }
            cacheEntry.promise = fetchBookPatientsPage('', 1)
                .then(function (result) {
                    saveReceptionBrowseCacheEntry(cacheKey, result.data, result.hasMore)
                    bookPatientSearchResults = Array.isArray(result.data) ? result.data.slice() : []
                    bookPatientSearchHasMore = !!result.hasMore
                    bookPatientSearchQuery = ''
                    bookPatientSearchPage = 1
                    return cloneBrowsePageResult(bookPatientSearchResults, bookPatientSearchHasMore)
                })
                .finally(function () {
                    cacheEntry.promise = null
                })
            return cacheEntry.promise
        }

        function fetchBookDoctorsPage(query, page) {
            if (typeof apiFetch !== 'function') return Promise.resolve({ data: [], hasMore: false })
            var params = 'per_page=10&page=' + page
            if (query) params += '&search=' + encodeURIComponent(query)
            return apiFetch("{{ url('/api/doctors') }}?" + params, { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!res.ok) return { data: [], hasMore: false }
                    var items = Array.isArray(res.data.data) ? res.data.data : []
                    if (query) {
                        var q = normalizeText(query)
                        items = items.filter(function (doc) {
                            return normalizeText(doc.designation || '') === q
                        })
                    }
                    return {
                        data: items,
                        hasMore: (res.data.current_page || 1) < (res.data.last_page || 1)
                    }
                })
                .catch(function () { return { data: [], hasMore: false } })
        }

        function buildBookPatientList(items, query, hasMore) {
            if (!selectorListBody) return
            selectorState.items = Array.isArray(items) ? items : []
            if (selectorListLabel) {
                selectorListLabel.textContent = query ? 'Patient search results' : 'Latest patients'
            }
            if (!selectorState.items.length) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No patients found.</div>'
                renderSelectorDetail()
                return
            }
            var html = ''
            selectorState.items.forEach(function (patient, idx) {
                var active = selectorState.activeItem && String(selectorState.activeItem.user_id) === String(patient.user_id)
                var name = patientDisplayName(patient)
                var meta = []
                if (patient.email) meta.push(patient.email)
                if (patient.contact_number) meta.push(patient.contact_number)
                html += '' +
                    '<button type="button" class="reception-selector-patient w-full rounded-xl border px-3 py-3 text-left transition-colors ' + (active ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50') + '" data-index="' + idx + '">' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.8rem] font-semibold text-slate-900 truncate">' + escapeHtml(name) + '</div>' +
                                '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || '#'+ String(patient.user_id)) + '</div>' +
                            '</div>' +
                            '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold border ' + (active ? 'border-green-200 bg-white text-green-700' : 'border-slate-200 bg-slate-50 text-slate-500') + '">' + (active ? 'Selected' : 'Recent') + '</span>' +
                        '</div>' +
                    '</button>'
            })
            if (hasMore) {
                html += '<button type="button" id="bookPatientLoadMoreBtn" class="w-full text-center py-2.5 mt-1 text-[0.75rem] font-semibold text-green-600 hover:text-green-700 hover:bg-green-50 rounded-lg border border-dashed border-slate-200 transition-colors">Load more patients</button>'
            }
            selectorListBody.innerHTML = html
            Array.prototype.forEach.call(selectorListBody.querySelectorAll('.reception-selector-patient'), function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-index') || '-1', 10)
                    selectorState.activeItem = selectorState.items[idx] || null
                    buildBookPatientList(selectorState.items, query, hasMore)
                    renderSelectorDetail()
                })
            })
            var loadMoreBtn = document.getElementById('bookPatientLoadMoreBtn')
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', function () {
                    if (bookPatientSearchLoading) return
                    bookPatientSearchLoading = true
                    bookPatientSearchPage++
                    var page = bookPatientSearchPage
                    loadMoreBtn.textContent = 'Loading…'
                    loadMoreBtn.disabled = true
                    var matchActive = bookPatientMatchActive()
                    fetchBookPatientsPage(bookPatientSearchQuery, page, matchActive ? bookPatientMatchCriteria : null).then(function (result) {
                        if (result.data.length) {
                            bookPatientSearchResults = bookPatientSearchResults.concat(result.data)
                        }
                        bookPatientSearchHasMore = result.hasMore
                        bookPatientSearchLoading = false
                        buildBookPatientList(bookPatientSearchResults, bookPatientSearchQuery, bookPatientSearchHasMore)
                        if (matchActive && selectorListLabel) selectorListLabel.textContent = 'Match results'
                    })
                })
            }
            renderSelectorDetail()
        }

        function fetchBookServicesPage(query, page) {
            if (typeof apiFetch !== 'function') return Promise.resolve({ data: [], hasMore: false })
            var params = 'per_page=10&page=' + page + '&sort=created_desc&service_type=both,scheduled&category=consultation'
            if (query) params += '&search=' + encodeURIComponent(query)
            if (bookServiceDeptFilter) params += '&dept=' + encodeURIComponent(bookServiceDeptFilter)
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

        function orderBookServiceListWithPrevious(list, prevIds) {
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

            bookServiceSearchQuery = rawQuery
            bookServiceSearchPage = 1
            bookServiceSearchLoading = true
            setSelectorLoading(query ? 'Searching services…' : 'Loading services…')
            fetchBookServicesPage(rawQuery, 1).then(function (result) {
                if (selectorState.type !== 'service') return
                if (String(selectorSearch ? selectorSearch.value : '').trim() !== rawQuery) return
                var visible = result.data.filter(function (service) {
                    return bookServiceFilterPass(service, selectorState.stagedServices)
                })
                var list = orderBookServiceListWithPrevious(visible, previousServiceIds)
                bookServiceSearchResults = list
                bookServiceSearchHasMore = result.hasMore
                bookServiceSearchLoading = false
                buildBookServiceList(list, rawQuery, result.hasMore)
            })
        }

        function refreshBookServiceList() {
            var visible = (bookServiceSearchResults || []).filter(function (service) {
                return bookServiceFilterPass(service, selectorState.stagedServices)
            })
            buildBookServiceList(visible, bookServiceSearchQuery, bookServiceSearchHasMore)
        }

        function bookServiceLoadMoreBtnHtml() {
            return '<button type="button" id="bookServiceLoadMoreBtn" class="w-full text-center py-2.5 mt-1 text-[0.75rem] font-semibold text-green-600 hover:text-green-700 hover:bg-green-50 rounded-lg border border-dashed border-slate-200 transition-colors">Load more services</button>'
        }

        function bindBookServiceLoadMore() {
            var loadMoreBtn = document.getElementById('bookServiceLoadMoreBtn')
            if (!loadMoreBtn) return
            loadMoreBtn.addEventListener('click', function () {
                if (bookServiceSearchLoading) return
                bookServiceSearchLoading = true
                bookServiceSearchPage++
                loadMoreBtn.textContent = 'Loading…'
                loadMoreBtn.disabled = true
                fetchBookServicesPage(bookServiceSearchQuery, bookServiceSearchPage).then(function (result) {
                    if (selectorState.type !== 'service') {
                        bookServiceSearchLoading = false
                        return
                    }
                    var visible = result.data.filter(function (service) {
                        return bookServiceFilterPass(service, selectorState.stagedServices)
                    })
                    bookServiceSearchResults = orderBookServiceListWithPrevious(bookServiceSearchResults.concat(visible), previousServiceIds)
                    bookServiceSearchHasMore = result.hasMore
                    bookServiceSearchLoading = false
                    buildBookServiceList(bookServiceSearchResults, bookServiceSearchQuery, bookServiceSearchHasMore)
                })
            })
        }

        function buildBookServiceList(items, query, hasMore) {
            if (!selectorListBody) return
            if (selectorListLabel) { selectorListLabel.textContent = query ? 'Service search results' : 'Latest services' }
            if (!items.length) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No services found.</div>' + (hasMore ? bookServiceLoadMoreBtnHtml() : '')
                selectorState.items = []
                bindBookServiceLoadMore()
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
                var isLast = !!(previousServiceIdSet && previousServiceIdSet[String(service.service_id)])
                var cat = serviceCategoryOf(service)
                var catBadge = cat === 'laboratory'
                    ? '<span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[0.65rem] font-semibold text-sky-700">Laboratory</span>'
                    : (cat === 'consultation' ? '<span class="inline-flex items-center rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-[0.65rem] font-semibold text-violet-700">Consultation</span>' : '')
                var dept = service && service.service_dept ? String(service.service_dept).trim() : ''
                html += '' +
                    '<button type="button" class="reception-selector-service w-full rounded-xl border px-3 py-3 text-left transition-colors ' + (isSelected ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50') + '" data-index="' + idx + '">' +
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
                                '<span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[0.65rem] font-semibold ' + (isSelected ? 'border-green-200 bg-white text-green-700' : 'border-slate-200 bg-slate-50 text-slate-500') + '">' + (isSelected ? 'Selected' : 'Add') + '</span>' +
                            '</div>' +
                        '</div>' +
                    '</button>'
            })
            if (hasMore) {
                html += bookServiceLoadMoreBtnHtml()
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
                        if (serviceCategoryOf(chosen) === 'laboratory' && chosen.requires_consultation === true && !stagedHasConsultation()) {
                            showSelectorServiceError('This service requires a consultation. Please add a consultation service first.')
                            refreshBookServiceList()
                            renderSelectorDetail()
                            return
                        }
                        showSelectorServiceError('')
                        selectorState.stagedServices = (selectorState.stagedServices || []).concat([chosen])
                    }
                    refreshBookServiceList()
                    renderSelectorDetail()
                })
            })
            bindBookServiceLoadMore()
            renderSelectorDetail()
        }

        function bookDoctorSourceList() {
            if (!Array.isArray(selectedServices) || !selectedServices.length) {
                return { needsService: true, list: [] }
            }
            var category = serviceMatchDept(selectedServices)
            if (!category) {
                return { needsService: true, list: [] }
            }
            var query = normalizeText(selectorSearch ? selectorSearch.value : '')
            var dateStr = dateInput && dateInput.value ? String(dateInput.value).slice(0, 10) : localDateIso()
            var dayKey = dayKeyFromDate(dateStr)
            var checkTime = selectedSlotStart ? String(selectedSlotStart).slice(0, 5) : ''
            var list = (doctors || []).filter(function (doctor) {
                return designationMatches(category, doctor.designation)
            })
            if (query) {
                list = list.filter(function (doctor) {
                    return wordPrefixMatch(doctorDisplayName(doctor) + ' ' + (doctor.designation || ''), query)
                })
            }
            list.sort(function (a, b) {
                var ai = a && a.user_id != null ? parseInt(a.user_id, 10) : 0
                var bi = b && b.user_id != null ? parseInt(b.user_id, 10) : 0
                return (isNaN(bi) ? 0 : bi) - (isNaN(ai) ? 0 : ai)
            })
            var enriched = list.map(function (doctor) {
                var isDoctorAvailable = doctor && doctor.is_available !== false
                var hasSchedule = !!dayKey && hasScheduleAtTime(doctor, dayKey, dateStr, checkTime)
                var isSelectable = isDoctorAvailable && hasSchedule
                var tag = ''
                if (!isDoctorAvailable) tag = 'Unavailable'
                else if (!hasSchedule) tag = 'No schedule on this time'
                else if (previousDoctorId && parseInt(doctor.user_id, 10) === previousDoctorId) tag = 'Last provider'
                return {
                    doctor: doctor,
                    isSelectable: isSelectable,
                    tag: tag
                }
            })
            enriched.sort(function (a, b) {
                if (a.isSelectable !== b.isSelectable) return a.isSelectable ? -1 : 1
                if ((a.tag === 'Last provider') !== (b.tag === 'Last provider')) return a.tag === 'Last provider' ? -1 : 1
                return normalizeText(doctorDisplayName(a.doctor)).localeCompare(normalizeText(doctorDisplayName(b.doctor)))
            })
            return { needsService: false, list: enriched.slice(0, 10) }
        }

        function renderSelectorDoctorList() {
            if (!selectorListBody) return
            var rawQuery = String(selectorSearch ? selectorSearch.value : '').trim()
            var query = normalizeText(rawQuery)
            var searchActive = !!query

            if (searchActive) {
                bookDoctorSearchQuery = rawQuery
                bookDoctorSearchPage = 1
                setSelectorLoading('Searching doctors…')
                fetchBookDoctorsPage(rawQuery, 1).then(function (result) {
                    if (selectorState.type !== 'doctor') return
                    if (String(selectorSearch ? selectorSearch.value : '').trim() !== rawQuery) return
                    bookDoctorSearchResults = result.data
                    bookDoctorSearchHasMore = result.hasMore
                    buildBookDoctorList(result.data, rawQuery, result.hasMore)
                    if (!selectorState.activeItem && result.data.length) {
                        selectorState.activeItem = result.data[0]
                        renderSelectorDetail()
                    }
                })
                return
            }

            if (!Array.isArray(selectedServices) || !selectedServices.length) {
                selectorState.items = []
                if (selectorListLabel) selectorListLabel.textContent = 'Latest doctors'
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a service first to load matching doctors.</div>'
                renderSelectorDetail()
                return
            }
            var category = serviceMatchDept(selectedServices)

            bookDoctorSearchQuery = category
            bookDoctorSearchPage = 1
            setSelectorLoading('Loading doctors…')
            var q = normalizeText(category)
            var filtered = (Array.isArray(doctors) ? doctors : []).filter(function (d) {
                return normalizeText(d.designation || '') === q
            })
            bookDoctorSearchResults = filtered
            bookDoctorSearchHasMore = false
            if (selectorListLabel) selectorListLabel.textContent = 'Latest doctors'
            buildBookDoctorList(filtered, category, false)
            if (!selectorState.activeItem && filtered.length) {
                selectorState.activeItem = filtered[0]
                renderSelectorDetail()
            }
        }

        function buildBookDoctorList(items, query, hasMore) {
            if (!selectorListBody) return
            selectorState.items = Array.isArray(items) ? items : []
            if (!selectorState.items.length) {
                selectorListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No doctors found.</div>'
                renderSelectorDetail()
                return
            }
            var html = ''
            selectorState.items.forEach(function (doctor, idx) {
                var isActive = selectorState.activeItem && String(selectorState.activeItem.user_id) === String(doctor.user_id)
                html += '' +
                    '<button type="button" class="reception-selector-doctor w-full rounded-xl border px-3 py-3 text-left transition-colors ' + (isActive ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50') + '" data-index="' + idx + '">' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.8rem] font-semibold text-slate-900 truncate">' + escapeHtml('Dr. ' + doctorDisplayName(doctor)) + '</div>' +
                                '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(doctor.designation || '-') + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</button>'
            })
            if (hasMore) {
                html += '<button type="button" id="bookDoctorLoadMoreBtn" class="w-full text-center py-2.5 mt-1 text-[0.75rem] font-semibold text-green-600 hover:text-green-700 hover:bg-green-50 rounded-lg border border-dashed border-slate-200 transition-colors">Load more doctors</button>'
            }
            selectorListBody.innerHTML = html
            Array.prototype.forEach.call(selectorListBody.querySelectorAll('.reception-selector-doctor'), function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-index') || '-1', 10)
                    var chosen = selectorState.items[idx] || null
                    selectorState.activeItem = chosen
                    buildBookDoctorList(selectorState.items, query, hasMore)
                    renderSelectorDetail()
                })
            })
            var loadMoreBtn = document.getElementById('bookDoctorLoadMoreBtn')
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', function () {
                    if (bookDoctorSearchLoading) return
                    bookDoctorSearchLoading = true
                    bookDoctorSearchPage++
                    var page = bookDoctorSearchPage
                    loadMoreBtn.textContent = 'Loading…'
                    loadMoreBtn.disabled = true
                    fetchBookDoctorsPage(bookDoctorSearchQuery, page).then(function (result) {
                        if (result.data.length) {
                            bookDoctorSearchResults = bookDoctorSearchResults.concat(result.data)
                        }
                        bookDoctorSearchHasMore = result.hasMore
                        bookDoctorSearchLoading = false
                        buildBookDoctorList(bookDoctorSearchResults, bookDoctorSearchQuery, bookDoctorSearchHasMore)
                    })
                })
            }
            renderSelectorDetail()
        }

        function ensureBookServicesLoaded() {
            var cacheKey = 'book_services_latest'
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

        function ensureBookDoctorsLoaded(forceRefresh) {
            var cacheKey = 'doctors_latest'
            if (forceRefresh) {
                try {
                    if (window.sessionStorage) window.sessionStorage.removeItem(receptionBrowseCacheKeyPrefix + cacheKey)
                } catch (e) {}
                var root = getReceptionBrowseCacheRoot()
                if (root[cacheKey]) root[cacheKey].loaded = false
            }
            var cacheEntry = loadReceptionBrowseCacheEntry(cacheKey)
            if (cacheEntry.loaded) {
                doctors = Array.isArray(cacheEntry.items) ? cacheEntry.items.slice() : []
                doctorsLoaded = true
                return Promise.resolve(doctors)
            }
            if (cacheEntry.promise) {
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

        function openSelectorModal(type) {
            selectorState.type = type
            selectorState.items = []
            selectorState.activeItem = null
            selectorState.stagedServices = []
            showSelectorServiceError('')
            if (selectorSearch) selectorSearch.value = ''
            bookPatientMatchCriteria = {}
            setBookPatientMatchBar(null)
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
                ensureBookPatientsLoaded().then(function (result) {
                    if (selectorState.type !== 'patient') return
                    buildBookPatientList(result.data, '', result.hasMore)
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
                ensureBookServicesLoaded().then(function () {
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
                ensureBookDoctorsLoaded(true).then(function () {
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

        function formatAppointmentVisitLabel(value) {
            if (!value) return 'No scheduled visit yet.'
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

        function setPatientSelection(patient) {
            selectedPatient = patient || null
            if (patientSelect) patientSelect.value = patient && patient.user_id ? String(patient.user_id) : ''
            syncSelectionTriggers()
            previousDoctorId = 0
            previousServiceIds = []
            previousServiceIdSet = {}
            setPatientSummaryCard(null)

            if (patientPreview) {
                if (!patient) {
                    patientPreview.innerHTML = ''
                    patientPreview.classList.add('hidden')
                } else {
                    var lines = []
                    var name = [patient.firstname, patient.middlename, patient.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                    if (!name) name = patient.email ? String(patient.email) : ''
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
            }
        }

        function loadPreviousProvider(patientId) {
            if (!patientId || typeof apiFetch !== 'function') return
            apiFetch("{{ url('/api/appointments') }}?patient_id=" + encodeURIComponent(patientId) + "&appointment_type=scheduled&per_page=1&order=latest", { method: 'GET' })
                .then(function (r) { return readResponse(r) })
                .then(function (res) {
                    if (!selectedPatient || String(selectedPatient.user_id || '') !== String(patientId)) return
                    if (!res.ok) {
                        setPatientSummaryCard({
                            lastVisit: 'No scheduled visit yet.',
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

                    renderDoctorResults()
                    if (serviceSearch && (document.activeElement === serviceSearch || (serviceResults && !serviceResults.classList.contains('hidden')))) {
                        renderServiceResults()
                    }
                })
                .catch(function () {
                    if (!selectedPatient || String(selectedPatient.user_id || '') !== String(patientId)) return
                    setPatientSummaryCard({
                        lastVisit: 'No scheduled visit yet.',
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
                if (!name) name = p.email ? String(p.email) : ''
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
                    if (patientSearch) {
                        patientSearch.value = patientDisplayName(chosen)
                    }
                })
            })
        }

        var patientInitialList = []
        var patientInitialLoaded = false
        var patientInitialLoading = false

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

        function loadInitialPatients() {
            if (patientInitialLoaded || patientInitialLoading || typeof apiFetch !== 'function') return
            patientInitialLoading = true
            apiFetch("{{ url('/api/patients') }}?per_page=15&sort=desc", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok) return
                    var list = []
                    if (result.data && Array.isArray(result.data.data)) {
                        list = result.data.data
                    } else if (Array.isArray(result.data)) {
                        list = result.data
                    }
                    patientInitialList = Array.isArray(list) ? list : []
                    patientInitialLoaded = true
                })
                .catch(function () {})
                .finally(function () {
                    patientInitialLoading = false
                })
        }

        function dayKeyFromDate(dateStr) {
            if (!dateStr) return ''
            var d = new Date(dateStr + 'T00:00:00')
            if (isNaN(d.getTime())) return ''
            var keys = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat']
            return keys[d.getDay()] || ''
        }

        function dayLabelFromKey(key) {
            var map = { sun: 'Sun', mon: 'Mon', tue: 'Tue', wed: 'Wed', thu: 'Thu', fri: 'Fri', sat: 'Sat' }
            return map[String(key || '').toLowerCase()] || String(key || '')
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

        function formatLocalDateIso(dateObj) {
            var d = dateObj instanceof Date ? dateObj : new Date()
            var y = d.getFullYear()
            var m = String(d.getMonth() + 1).padStart(2, '0')
            var day = String(d.getDate()).padStart(2, '0')
            return String(y) + '-' + m + '-' + day
        }

        function localDateIso() {
            return formatLocalDateIso(new Date())
        }

        function clearAvailability() {
            doctorSchedules = []
            doctorAvailableDaySet = {}
            doctorAppointments = []
            doctorMonthAppointments = {}
            selectedSlotStart = null
            if (timeInput) timeInput.value = ''
            if (dateInput) dateInput.value = ''
            datePickerMonth = (function () {
                var now = new Date()
                return new Date(now.getFullYear(), now.getMonth(), 1)
            })()
            updateScheduleCard()
            syncScheduleUI()
            if (scheduleOverlay && !scheduleOverlay.classList.contains('hidden')) {
                scheduleOverlay.classList.add('hidden')
            }
        }

        function updateScheduleCard() {
            if (!scheduleCard || !scheduleCardText) return
            var date = dateInput && dateInput.value ? String(dateInput.value).slice(0, 10) : ''
            var time = timeInput ? timeInput.value : ''
            if (date && time) {
                scheduleCard.classList.remove('hidden')
                scheduleCardText.textContent = friendlyDateLabelFromIso(date) + ' · ' + mhoFormatTime(time)
                scheduleTrigger.textContent = 'Change Schedule'
            } else {
                scheduleCard.classList.add('hidden')
                scheduleCardText.textContent = ''
                scheduleTrigger.textContent = 'Select Schedule'
            }
        }

        function openScheduleModal() {
            if (!scheduleOverlay) return
            scheduleOverlay.classList.remove('hidden')
            scheduleOverlay.classList.add('flex')
            renderScheduleDatePicker()
            renderScheduleTimeSlotsInModal()
            if (doctorSelect && doctorSelect.value) loadMonthAppointments(doctorSelect.value)
        }

        function closeScheduleModal() {
            if (scheduleOverlay) {
                scheduleOverlay.classList.add('hidden')
                scheduleOverlay.classList.remove('flex')
            }
        }

        function serviceKey(service) {
            var id = service && service.service_id != null ? parseInt(service.service_id, 10) : 0
            return String(id || '')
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
                .map(function (s) { return s && s.service_id != null ? parseInt(s.service_id, 10) : 0 })
                .filter(function (v) { return !!v && !isNaN(v) })
        }

        function syncServiceHiddenInput() {
            if (!serviceSelect) return
            var ids = selectedServiceIds()
            serviceSelect.value = ids.length ? String(ids[0]) : ''
        }

        // ── PATCH G: py-1.5 → py-2 ──
        function renderSelectedServices() {
            if (!selectedServicesEl) return
            var list = Array.isArray(selectedServices) ? selectedServices : []
            syncSelectionTriggers()
            if (!list.length) {
                var emptyMsg = document.getElementById('receptionSelectedServicesEmpty')
                if (emptyMsg) {
                    selectedServicesEl.innerHTML = ''
                    emptyMsg.style.display = ''
                    selectedServicesEl.appendChild(emptyMsg)
                } else {
                    selectedServicesEl.innerHTML = '<span id="receptionSelectedServicesEmpty" class="block py-2.5 text-[0.78rem] text-slate-400">No services selected yet.</span>'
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
                            iconX +
                        '</button>' +
                    '</div>'
            }).join('')

            var buttons = selectedServicesEl.querySelectorAll('.reception-remove-service')
            Array.prototype.forEach.call(buttons, function (btn) {
                btn.addEventListener('click', function () {
                    var id = parseInt(btn.getAttribute('data-service-id') || '0', 10)
                    if (!id) return
                    selectedServices = (selectedServices || []).filter(function (s) {
                        return parseInt(s && s.service_id ? s.service_id : 0, 10) !== id
                    })
                    syncServiceHiddenInput()
                    renderSelectedServices()

                    if (!selectedServices.length) {
                        if (doctorSearch) doctorSearch.disabled = true
                        if (doctorSearch) doctorSearch.value = ''
                        setDoctorSelection(null)
                        renderServiceResults()
                    } else {
                        if (doctorSearch) doctorSearch.disabled = false
                        setDoctorSelection(null)
                        renderDoctorResults()
                        renderServiceResults()
                    }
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

            if (doctorSearch) doctorSearch.disabled = selectedServices.length === 0
            setDoctorSelection(null)
        }

        function renderServiceResults() {
            if (!serviceResults) return
            var q = serviceSearch ? normalizeText(serviceSearch.value) : ''
            var list = (services || []).slice()

            if (selectedServices && selectedServices.length) {
                var base = serviceGroup(selectedServices[0])
                if (base) {
                    list = list.filter(function (s) {
                        return serviceGroup(s) === base
                    })
                }
            }

            if (q) {
                list = list.filter(function (s) {
                    var name = normalizeText(s && s.service_name ? s.service_name : '')
                    return wordPrefixMatch(name, q)
                })
            }
            list.sort(function (a, b) {
                var ai = a && a.service_id != null ? parseInt(a.service_id, 10) : 0
                var bi = b && b.service_id != null ? parseInt(b.service_id, 10) : 0
                return (isNaN(bi) ? 0 : bi) - (isNaN(ai) ? 0 : ai)
            })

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

            list = list.slice(0, 10)
            if (!list.length) {
                serviceResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No services found.</div>'
                serviceResults.classList.remove('hidden')
                return
            }
            var html = ''
            list.forEach(function (s) {
                var title = s.service_name || ('Service #' + s.service_id)
                var meta = []
                if (s && s.duration_minutes != null) meta.push(String(s.duration_minutes) + ' min')
                if (s && s.price != null) meta.push('₱' + String(s.price))
                var sub = s.description ? String(s.description).trim() : ''
                var isLast = !!(previousServiceIdSet && previousServiceIdSet[String(s.service_id)])
                var tag = isLast
                    ? '<span class="ml-2 inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Last inquired</span>'
                    : ''
                html += '<button type="button" class="w-full text-left px-3 py-2 hover:bg-slate-50 border-b border-line last:border-0">' +
                    '<div class="text-[0.78rem] text-slate-800 font-semibold flex items-center justify-between gap-2">' +
                        '<span class="min-w-0 truncate">' + escapeHtml(title) + '</span>' +
                        tag +
                    '</div>' +
                    '<div class="text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || '-') + '</div>' +
                    (sub ? '<div class="mt-0.5 text-[0.72rem] text-slate-500">' + escapeHtml(sub) + '</div>' : '') +
                '</button>'
            })
            serviceResults.innerHTML = html
            serviceResults.classList.remove('hidden')

            var buttons = serviceResults.querySelectorAll('button')
            Array.prototype.forEach.call(buttons, function (btn, idx) {
                btn.addEventListener('click', function () {
                    var chosen = list[idx]
                    addService(chosen)
                })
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

        function setDoctorSelection(doctor) {
            selectedDoctor = doctor || null
            if (doctorSelect) doctorSelect.value = doctor && doctor.user_id ? String(doctor.user_id) : ''
            syncSelectionTriggers()

            if (doctorPreview) {
                if (!doctor) {
                    doctorPreview.textContent = ''
                    doctorPreview.classList.add('hidden')
                } else {
                    var name = doctorDisplayName(doctor) || (doctor.email || '')
                    var spec = doctor.designation ? String(doctor.designation).trim() : 'N/A'
                    var sched = doctorScheduleSummary(doctor)
                    var lines = []
                    lines.push('<div class="text-[0.78rem] text-slate-700 font-semibold">' + escapeHtml(name) + '</div>')
                    lines.push('<div class="text-[0.7rem] text-slate-500">Designation: ' + escapeHtml(spec) + '</div>')
                    lines.push('<div class="text-[0.7rem] text-slate-500">Schedule: ' + escapeHtml(sched) + '</div>')
                    doctorPreview.innerHTML = lines.join('')
                    doctorPreview.classList.remove('hidden')
                }
            }

            if (doctorResults) {
                doctorResults.innerHTML = ''
                doctorResults.classList.add('hidden')
            }

            clearAvailability()

            if (doctor && doctor.user_id) {
                var embedded = doctor.doctor_schedules
                if (Array.isArray(embedded) && embedded.length) {
                    doctorSchedules = embedded.slice()
                    buildAvailableDaySet()
                    syncScheduleUI()
                    renderScheduleDatePicker()
                }
                loadDoctorSchedulesAndAvailability(doctor.user_id, dateInput ? dateInput.value : '')
                applyAppointmentTypeUI()
            }
        }

        function renderDoctorResults() {
            if (!doctorResults) return
            var q = doctorSearch ? normalizeText(doctorSearch.value) : ''

            var hasServices = Array.isArray(selectedServices) && selectedServices.length > 0
            var category = hasServices ? serviceMatchDept(selectedServices) : ''
            var list = []
            if (category) {
                list = (doctors || []).filter(function (d) {
                    return designationMatches(category, d.designation)
                })
            } else if (hasServices) {
                list = (doctors || []).slice()
            }

            if (q) {
                list = list.filter(function (d) {
                    return wordPrefixMatch(doctorLabel(d), q)
                })
            }

            list.sort(function (a, b) {
                var ai = a && a.user_id != null ? parseInt(a.user_id, 10) : 0
                var bi = b && b.user_id != null ? parseInt(b.user_id, 10) : 0
                return (isNaN(bi) ? 0 : bi) - (isNaN(ai) ? 0 : ai)
            })
            list = list.slice(0, 8)

            if (!hasServices) {
                doctorResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">Select a service first.</div>'
                doctorResults.classList.remove('hidden')
                return
            }

            if (!list.length) {
                doctorResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No doctors found.</div>'
                doctorResults.classList.remove('hidden')
                return
            }

            var dateStr = dateInput && dateInput.value ? String(dateInput.value).slice(0, 10) : localDateIso()
            var dayKey = dayKeyFromDate(dateStr)
            var checkTime = selectedSlotStart ? String(selectedSlotStart).slice(0, 5) : ''

            var enriched = list.map(function (d) {
                var name = [d.firstname, d.middlename, d.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                if (!name) name = d.email || ''
                var isDoctorAvailable = d && d.is_available !== false
                var hasSchedule = !!dayKey && hasScheduleAtTime(d, dayKey, dateStr, checkTime)
                var isSelectable = isDoctorAvailable && hasSchedule
                var tag = ''
                if (!isDoctorAvailable) tag = 'Unavailable'
                else if (!hasSchedule) tag = 'No schedule on this time'
                else if (previousDoctorId && parseInt(d.user_id, 10) === previousDoctorId) tag = 'Last provider'
                return { d: d, name: name, isSelectable: isSelectable, tag: tag }
            })

            enriched.sort(function (a, b) {
                if (a.isSelectable !== b.isSelectable) return a.isSelectable ? -1 : 1
                if ((a.tag === 'Last provider') !== (b.tag === 'Last provider')) return a.tag === 'Last provider' ? -1 : 1
                var ai = a.d && a.d.user_id != null ? parseInt(a.d.user_id, 10) : 0
                var bi = b.d && b.d.user_id != null ? parseInt(b.d.user_id, 10) : 0
                return (isNaN(bi) ? 0 : bi) - (isNaN(ai) ? 0 : ai)
            })

            enriched = enriched.slice(0, 8)

            var html = ''
            enriched.forEach(function (x) {
                var d = x.d
                var name = x.name
                html += '<button type="button" class="w-full text-left px-3 py-2 border-b border-line last:border-0 flex items-start justify-between gap-3 ' + (x.isSelectable ? 'hover:bg-slate-50' : 'bg-slate-50/60 cursor-not-allowed') + '" ' + (x.isSelectable ? '' : 'disabled') + '>' +
                    '<div class="min-w-0">' +
                        '<div class="text-[0.78rem] text-slate-800 font-semibold">' + escapeHtml('Dr. ' + name) + '</div>' +
                        '<div class="text-[0.72rem] text-slate-500">' + escapeHtml(d.designation || '-') + '</div>' +
                    '</div>' +
                    (x.tag
                        ? '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold ' + ((x.tag === 'Last provider') ? 'bg-green-500/10 text-green-700 border border-green-200' : 'bg-slate-100 text-slate-500 border border-slate-200') + '">' + escapeHtml(x.tag) + '</span>'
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
                    if (doctorSearch) doctorSearch.value = [chosen.firstname, chosen.middlename, chosen.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim() || (chosen.email || '')
                })
            })
        }

        if (selectorSearch) {
            selectorSearch.addEventListener('input', function () {
                if (selectorState.searchTimer) clearTimeout(selectorState.searchTimer)
                if (selectorState.type === 'patient') {
                    if (bookPatientMatchActive()) return
                    selectorState.searchTimer = window.setTimeout(function () {
                        refreshBookPatientList()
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

        if (selectorRefreshBtn) {
            selectorRefreshBtn.addEventListener('click', function () {
                if (selectorState.type === 'patient') {
                    invalidateReceptionBrowseCache('patients_latest')
                    refreshBookPatientList()
                    return
                }
                if (selectorState.type === 'service') {
                    invalidateReceptionBrowseCache('book_services_latest')
                    ensureBookServicesLoaded().then(function () { renderSelectorServiceList() })
                    return
                }
                if (selectorState.type === 'doctor') {
                    ensureBookDoctorsLoaded(true).then(function () { renderSelectorDoctorList() })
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
                setBookServiceDept('')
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
                    if (!selectorState.activeItem) return
                    setPatientSelection(selectorState.activeItem)
                    closeSelectorModal()
                    return
                }
                if (selectorState.type === 'service') {
                    var nextServices = Array.isArray(selectorState.stagedServices) ? selectorState.stagedServices.slice() : []
                    var currentIds = selectedServiceIds()
                    var nextIds = nextServices.map(function (service) { return service && service.service_id != null ? parseInt(service.service_id, 10) : 0 }).filter(function (id) { return !!id && !isNaN(id) })
                    var changed = !sameIdList(currentIds, nextIds)
                    selectedServices = nextServices
                    syncServiceHiddenInput()
                    renderSelectedServices()
                    if (doctorSearch) doctorSearch.disabled = selectedServices.length === 0
                    if (doctorPickerBtn) doctorPickerBtn.disabled = doctorSearch ? doctorSearch.disabled : true
                    if (changed) {
                        if (!selectedServices.length && doctorSearch) doctorSearch.value = ''
                        setDoctorSelection(null)
                    }
                    closeSelectorModal()
                    return
                }
                if (selectorState.type === 'doctor') {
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

        function buildAvailableDaySet() {
            doctorAvailableDaySet = {}
            doctorSchedules.forEach(function (s) {
                var dayKey = normalizeDayKey(s && s.day_of_week != null ? s.day_of_week : '')
                if (dayKey) doctorAvailableDaySet[dayKey] = true
            })
        }

        function formatDateIso(d) {
            var yyyy = String(d.getFullYear())
            var mm = String(d.getMonth() + 1).padStart(2, '0')
            var dd = String(d.getDate()).padStart(2, '0')
            return yyyy + '-' + mm + '-' + dd
        }

        function formatDateLabel(d) {
            var keys = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
            return formatDateIso(d) + ' (' + (keys[d.getDay()] || '') + ')'
        }

        var datePickerMonth = (function () {
            var now = new Date()
            return new Date(now.getFullYear(), now.getMonth(), 1)
        })()

        function isoFromDate(d) {
            var yr = d.getFullYear()
            var mo = String(d.getMonth() + 1).padStart(2, '0')
            var da = String(d.getDate()).padStart(2, '0')
            return yr + '-' + mo + '-' + da
        }

        function friendlyDateLabelFromIso(iso) {
            var datePart = String(iso || '').slice(0, 10)
            if (!/^\d{4}-\d{2}-\d{2}$/.test(datePart)) return datePart || 'Select a date'
            var d = new Date(datePart + 'T00:00:00')
            if (isNaN(d.getTime())) return datePart
            return d.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: '2-digit', year: 'numeric' })
        }

        function syncScheduleUI() {
            if (!scheduleTrigger) return
            var allowedKeys = doctorAvailableDaySet && Object.keys(doctorAvailableDaySet).length ? doctorAvailableDaySet : null
            var doctorId = doctorSelect && doctorSelect.value ? String(doctorSelect.value) : ''
            var enabled = !!doctorId && !!allowedKeys
            scheduleTrigger.disabled = !enabled
            scheduleTrigger.textContent = enabled ? 'Select Schedule' : 'Select a doctor first'
        }

        function renderScheduleDatePicker() {
            if (!scheduleDateGrid || !scheduleMonthLabel) return

            var allowedKeys = doctorAvailableDaySet && Object.keys(doctorAvailableDaySet).length ? doctorAvailableDaySet : null
            var doctorId = doctorSelect && doctorSelect.value ? String(doctorSelect.value) : ''
            if (!doctorId) {
                scheduleMonthLabel.textContent = ''
                scheduleDateGrid.innerHTML = '<div class="col-span-7 text-[0.75rem] text-slate-500 py-2">Select a doctor first.</div>'
                return
            }
            if (!allowedKeys) {
                scheduleMonthLabel.textContent = ''
                scheduleDateGrid.innerHTML = '<div class="col-span-7 text-[0.75rem] text-slate-500 py-2">No available schedule days.</div>'
                return
            }

            var year = datePickerMonth.getFullYear()
            var month = datePickerMonth.getMonth()
            var first = new Date(year, month, 1)
            var firstDow = first.getDay()
            var daysIn = new Date(year, month + 1, 0).getDate()

            scheduleMonthLabel.textContent = first.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })

            var today = new Date()
            today.setHours(0, 0, 0, 0)

            var selectedIso = dateInput && dateInput.value ? String(dateInput.value).slice(0, 10) : ''
            var keys = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat']

            var cells = []
            for (var i = 0; i < firstDow; i++) cells.push('')
            for (var day = 1; day <= daysIn; day++) {
                var d = new Date(year, month, day)
                var iso = isoFromDate(d)
                var dayKey = keys[d.getDay()] || ''
                var allowed = !!allowedKeys[dayKey]
                var notPast = d.getTime() > today.getTime()
                var enabled = allowed && notPast
                var selected = selectedIso && selectedIso === iso
                var base =
                    'relative w-full aspect-square rounded-lg text-[0.75rem] font-semibold border transition-colors flex items-center justify-center'
                var cls = base + ' ' + (enabled
                    ? (selected ? 'bg-green-600 text-white border-green-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50')
                    : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed')
                var count = doctorMonthAppointments[iso] || 0
                var showBadge = count > 0 && d.getTime() >= today.getTime()
                var badge = showBadge ? '<span class="absolute -top-1 -right-1 min-w-[14px] h-[14px] bg-red-500 text-white text-[0.5rem] leading-[14px] font-bold rounded-full px-0.5 text-center">' + count + '</span>' : ''
                cells.push('<button type="button" class="' + cls + '" data-date="' + iso + '"' + (enabled ? '' : ' disabled') + '>' + day + badge + '</button>')
            }

            scheduleDateGrid.innerHTML = cells.map(function (html) {
                return html ? html : '<div></div>'
            }).join('')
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
        }

        function renderScheduleTimeSlotsInModal() {
            if (!scheduleTimeBody) return

            if (!doctorSelect || !doctorSelect.value) {
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'Select a doctor first.'
                scheduleTimeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a doctor to load time slots.</div>'
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
                return
            }
            if (!dateInput || !dateInput.value) {
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'Select a date to view time slots.'
                scheduleTimeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a date to load time slots.</div>'
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
                return
            }
            if (!doctorSchedules.length) {
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'No schedules found.'
                scheduleTimeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No schedules found for this doctor.</div>'
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
                return
            }

            var dayKey = dayKeyFromDate(dateInput.value)
            if (!dayKey) {
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'Invalid date.'
                scheduleTimeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Invalid date selected.</div>'
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
                return
            }
            if (doctorAvailableDaySet && Object.keys(doctorAvailableDaySet).length && !doctorAvailableDaySet[dayKey]) {
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'Doctor not available on this day.'
                scheduleTimeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Doctor is not available on this day.</div>'
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
                return
            }

            var todayIso = localDateIso()
            var isToday = String(dateInput.value) === todayIso
            var daySchedules = doctorSchedules.filter(function (s) {
                if (!s) return false
                if (normalizeDayKey(s.day_of_week) !== normalizeDayKey(dayKey)) return false
                if (isToday && s.is_available === false) return false
                return true
            })

            if (!daySchedules.length) {
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'No available slots.'
                scheduleTimeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Doctor has no available slots on this day.</div>'
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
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
                var d = new Date(a.appointment_datetime)
                if (isNaN(d.getTime())) return
                var y = d.getFullYear()
                var m = String(d.getMonth() + 1).padStart(2, '0')
                var dd = String(d.getDate()).padStart(2, '0')
                var datePart = y + '-' + m + '-' + dd
                var timePart = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0')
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
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'No time slots available.'
                scheduleTimeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No time slots available for this day.</div>'
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
                return
            }

            var availableCount = slots.filter(function (slot) {
                var startHHMM = hhmmFromMinutes(slot.start)
                return !bookedSet[startHHMM]
            }).length
            if (scheduleTimeHint) scheduleTimeHint.textContent = String(availableCount) + ' available slot' + (availableCount !== 1 ? 's' : '') + ' · Click a slot to select.'

            var container = document.createElement('div')
            container.className = 'grid grid-cols-2 gap-2'
            container.style.gridAutoFlow = 'column'
            var gridRows = Math.ceil(slots.length / 2)
            if (gridRows > 1) container.style.gridTemplateRows = 'repeat(' + gridRows + ', auto)'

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
                    if (scheduleTimeHint) scheduleTimeHint.textContent = 'Selected: ' + mhoFormatTime(startHHMM)
                    if (scheduleSetBtn) scheduleSetBtn.disabled = false
                    renderScheduleTimeSlotsInModal()
                })
                container.appendChild(btn)
            })

            scheduleTimeBody.innerHTML = ''
            scheduleTimeBody.appendChild(container)
        }

        if (bindPerRender('clickBound', 'click', function (e) {
            if (scheduleOverlay && !scheduleOverlay.classList.contains('hidden')) {
                if (e.target === scheduleOverlay) {
                    closeScheduleModal()
                }
            }
            }))

        if (bindPerRender('keydownBound', 'keydown', function (e) {
            if (e.key === 'Escape') {
                closeSelectorModal()
                closeScheduleModal()
            }
            }))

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
                        showBookAppointmentError(msg)
                        buildAvailableDaySet()
                        syncScheduleUI()
                        renderScheduleDatePicker()
                        renderScheduleTimeSlotsInModal()
                        return
                    }

                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    doctorSchedules = raw || []
                    buildAvailableDaySet()
                    syncScheduleUI()
                    renderScheduleDatePicker()
                    if (dateStr) {
                        loadDoctorAppointments(doctorId, dateStr)
                    } else {
                        renderScheduleTimeSlotsInModal()
                    }
                    loadMonthAppointments(doctorId)
                })
                .catch(function () {
                    showBookAppointmentError('Network error while loading doctor schedules.')
                    buildAvailableDaySet()
                    syncScheduleUI()
                    renderScheduleDatePicker()
                    renderScheduleTimeSlotsInModal()
                    if (doctorId) loadMonthAppointments(doctorId)
                })
        }

        function loadDoctorAppointments(doctorId, dateStr) {
            if (!doctorId || !dateStr || typeof apiFetch !== 'function') return
            apiFetch("{{ url('/api/appointments') }}?doctor_id=" + encodeURIComponent(doctorId) + "&start_date=" + encodeURIComponent(dateStr) + "&end_date=" + encodeURIComponent(dateStr) + "&per_page=30", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    doctorAppointments = raw || []
                    renderScheduleTimeSlotsInModal()
                })
                .catch(function () {
                    doctorAppointments = []
                    renderScheduleTimeSlotsInModal()
                })
        }

        function loadMonthAppointments(doctorId) {
            if (!doctorId || typeof apiFetch !== 'function') return
            var y = datePickerMonth.getFullYear()
            var m = datePickerMonth.getMonth()
            var startDate = y + '-' + String(m + 1).padStart(2, '0') + '-01'
            var lastDay = new Date(y, m + 1, 0).getDate()
            var endDate = y + '-' + String(m + 1).padStart(2, '0') + '-' + String(lastDay).padStart(2, '0')
            apiFetch("{{ url('/api/appointments') }}?doctor_id=" + encodeURIComponent(doctorId) + "&appointment_type=scheduled&start_date=" + encodeURIComponent(startDate) + "&end_date=" + encodeURIComponent(endDate) + "&per_page=200", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    var map = {}
                    raw.forEach(function (a) {
                        if (!a || !a.appointment_datetime) return
                        if (String(a.status || '').toLowerCase() === 'cancelled') return
                        if (String(a.appointment_type || '').toLowerCase() !== 'scheduled') return
                        var d = new Date(a.appointment_datetime)
                        if (!isNaN(d.getTime())) {
                            var datePart = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
                            map[datePart] = (map[datePart] || 0) + 1
                        }
                    })
                    doctorMonthAppointments = map
                    renderScheduleDatePicker()
                })
                .catch(function () {
                    doctorMonthAppointments = {}
                    renderScheduleDatePicker()
                })
        }

        function loadServicesAndDoctors() {
            if (typeof apiFetch !== 'function') return
            if (window.__spaCacheLoad) {
                var root = getReceptionBrowseCacheRoot()
                delete root.patients
                delete root.services
                delete root.doctors
            }
            ensureBookPatientsLoaded().catch(function () {})
            ensureBookServicesLoaded()
                .then(function () {
                    if (serviceSearch && serviceSearch.value) renderServiceResults()
                })
                .catch(function () {})
            ensureBookDoctorsLoaded()
                .then(function () {
                    if (doctorSearch && doctorSearch.value) renderDoctorResults()
                })
                .catch(function () {})
        }

        function bindSelectorTrigger(inputEl, buttonEl, type) {
            function openCurrentSelector() {
                showBookAppointmentError('')
                showBookAppointmentSuccess('')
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

        if (scheduleTrigger) {
            scheduleTrigger.addEventListener('click', function () {
                if (scheduleTrigger.disabled) return
                openScheduleModal()
            })
        }

        if (scheduleCloseBtn) scheduleCloseBtn.addEventListener('click', closeScheduleModal)
        if (scheduleCancelBtn) scheduleCancelBtn.addEventListener('click', closeScheduleModal)

        if (scheduleSetBtn) {
            scheduleSetBtn.addEventListener('click', function () {
                if (scheduleSetBtn.disabled) return
                var date = dateInput && dateInput.value ? String(dateInput.value).slice(0, 10) : ''
                var time = selectedSlotStart
                if (date && time) {
                    dateInput.value = date
                    timeInput.value = time
                    updateScheduleCard()
                    closeScheduleModal()
                    updateSelectorConfirmState()
                }
            })
        }

        if (scheduleClearBtn) {
            scheduleClearBtn.addEventListener('click', function () {
                dateInput.value = ''
                timeInput.value = ''
                selectedSlotStart = null
                updateScheduleCard()
                updateSelectorConfirmState()
            })
        }

        if (scheduleDatePrev) {
            scheduleDatePrev.addEventListener('click', function () {
                datePickerMonth = new Date(datePickerMonth.getFullYear(), datePickerMonth.getMonth() - 1, 1)
                renderScheduleDatePicker()
                if (doctorSelect && doctorSelect.value) loadMonthAppointments(doctorSelect.value)
            })
        }
        if (scheduleDateNext) {
            scheduleDateNext.addEventListener('click', function () {
                datePickerMonth = new Date(datePickerMonth.getFullYear(), datePickerMonth.getMonth() + 1, 1)
                renderScheduleDatePicker()
                if (doctorSelect && doctorSelect.value) loadMonthAppointments(doctorSelect.value)
            })
        }

        if (scheduleDateGrid) {
            scheduleDateGrid.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-date]') : null
                if (!btn || btn.disabled) return
                var dateIso = btn.getAttribute('data-date') || ''
                if (!dateIso) return
                dateInput.value = dateIso
                selectedSlotStart = null
                timeInput.value = ''
                if (scheduleSetBtn) scheduleSetBtn.disabled = true
                if (scheduleTimeHint) scheduleTimeHint.textContent = 'Loading appointments…'
                renderScheduleDatePicker()
                loadDoctorAppointments(doctorSelect ? doctorSelect.value : '', dateIso)
            })
        }

        var typeInput = document.getElementById('reception_appointment_type')
        var typeScheduledBtn = document.getElementById('receptionApptTypeScheduledBtn')
        var typeWalkInBtn = document.getElementById('receptionApptTypeWalkInBtn')

        function setTypeButtonState(btn, isActive) {
            if (!btn) return
            btn.classList.toggle('bg-green-500', isActive)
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
            var type = typeInput && typeInput.value ? typeInput.value : 'scheduled'
            setTypeButtonState(typeScheduledBtn, type === 'scheduled')
            setTypeButtonState(typeWalkInBtn, type === 'walk_in')
        }

        function setAppointmentType(nextType) {
            var type = nextType === 'walk_in' ? 'walk_in' : 'scheduled'
            if (typeInput) typeInput.value = type
            showBookAppointmentError('')
            showBookAppointmentSuccess('')
            applyAppointmentTypeUI()
            syncTypeToggleUI()
        }

        function applyAppointmentTypeUI() {
            if (typeInput) typeInput.value = 'scheduled'
            var isWalkIn = false
            if (scheduleWrap) scheduleWrap.classList.toggle('hidden', isWalkIn)
            if (dateInput) dateInput.required = false
            if (timeInput) timeInput.required = !isWalkIn
            if (isWalkIn) {
                if (dateInput) dateInput.value = ''
                if (timeInput) timeInput.value = ''
                selectedSlotStart = null
                updateScheduleCard()
            }
        }
        if (typeScheduledBtn) {
            typeScheduledBtn.addEventListener('click', function () { setAppointmentType('scheduled') })
        }
        if (typeWalkInBtn) {
            typeWalkInBtn.addEventListener('click', function () { setAppointmentType('walk_in') })
        }

        if (bindPerRender('clickBound2', 'click', function (e) {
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
            }))

        loadServicesAndDoctors()
        if (dateInput) {
            var today = new Date()
            var yyyy = String(today.getFullYear())
            var mm = String(today.getMonth() + 1).padStart(2, '0')
            var dd = String(today.getDate()).padStart(2, '0')
            dateInput.min = yyyy + '-' + mm + '-' + dd
        }
        if (typeInput && !typeInput.value) typeInput.value = 'scheduled'
        applyAppointmentTypeUI()
        syncTypeToggleUI()
        syncScheduleUI()
        updateScheduleCard()
        syncSelectionTriggers()

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault()

                showBookAppointmentError('')
                showBookAppointmentSuccess('')
                setBookSubmitting(true)

                var patientInput = document.getElementById('reception_appointment_patient_id')
                var doctorInput = document.getElementById('reception_appointment_doctor_id')
                var serviceInput = document.getElementById('reception_appointment_service_id')
                var dateInput = document.getElementById('reception_appointment_date')
                var timeInput = document.getElementById('reception_appointment_time')
                var typeInput = document.getElementById('reception_appointment_type')
                var reasonInput = document.getElementById('reception_appointment_reason')

                var patientId = patientInput ? parseInt(patientInput.value, 10) : 0
                var doctorId = doctorInput ? parseInt(doctorInput.value, 10) : 0
                var serviceIds = selectedServiceIds()
                var date = (dateInput && dateInput.value ? dateInput.value : '')
                var time = timeInput ? timeInput.value : ''
                var type = 'scheduled'
                var reason = reasonInput ? reasonInput.value : ''

                if (!patientId || !doctorId || !serviceIds.length) {
                    showBookAppointmentError('Patient, service, and doctor are required.')
                    setBookSubmitting(false)
                    return
                }

                if (!date || !time) {
                    showBookAppointmentError('Date and time are required for scheduled appointments.')
                    setBookSubmitting(false)
                    return
                }

                if (typeof apiFetch !== 'function') {
                    showBookAppointmentError('API client is not available.')
                    setBookSubmitting(false)
                    return
                }

                var body = {
                    patient_id: patientId,
                    doctor_id: doctorId,
                    service_ids: serviceIds,
                    appointment_type: type,
                    status: 'confirmed'
                }

                body.appointment_datetime = date + ' ' + time
                if (reason) {
                    body.reason_for_visit = reason
                }

                var reviewDetails = {
                    'Patient': selectedPatient ? patientDisplayName(selectedPatient) : ('#' + String(patientId)),
                    'Doctor': selectedDoctor ? doctorLabel(selectedDoctor) : ('#' + String(doctorId)),
                    'Services': (selectedServices || []).map(function (s) { return s && s.service_name ? s.service_name : '' }).filter(Boolean).join(', ') || 'N/A',
                    'Date': date || 'N/A',
                    'Time': time ? mhoFormatTime(time) : 'N/A',
                    'Reason': reason || 'N/A'
                }

                function submitAppointment() {
                    apiFetch("{{ url('/api/appointments') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(body)
                    })
                        .then(function (response) { return readResponse(response) })
                        .then(function (result) {
                            if (!result.ok) {
                                var message = 'Failed to book appointment.'
                                if (result.data && result.data.message) {
                                    message = result.data.message
                                }
                                showBookAppointmentError(message)
                                return
                            }

                            var createdId = result.data && result.data.appointment_id ? parseInt(result.data.appointment_id, 10) : 0
                            if (!createdId || isNaN(createdId)) {
                                showBookAppointmentError('Appointment was not saved. Please refresh and try again.')
                                return
                            }

                            showBookAppointmentSuccess('Appointment has been created successfully.')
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
                            if (typeInput) typeInput.value = 'scheduled'
                            if (reasonInput) reasonInput.value = ''
                            updateScheduleCard()
                            syncScheduleUI()
                            applyAppointmentTypeUI()
                            syncTypeToggleUI()
                            loadManageAppointments()
                        })
                        .catch(function () {
                            showBookAppointmentError('Network error while booking appointment.')
                        })
                        .finally(function () {
                            setBookSubmitting(false)
                        })
                }

                apiFetch("{{ url('/api/appointments/active-exists') }}?appointment_type=scheduled&patient_id=" + encodeURIComponent(String(patientId)), { method: 'GET' })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                    .then(function (res) {
                        var data = (res && res.ok && res.data) ? res.data : null
                        var existing = (data && Array.isArray(data.appointments)) ? data.appointments : []
                        var max = (data && data.max != null) ? parseInt(data.max, 10) : 5
                        if (isNaN(max) || max < 1) max = 5

                        if (existing.length >= max) {
                            showBookAppointmentError('This patient already has the maximum of ' + max + ' booked appointments. Complete or cancel one to book again.')
                            setBookSubmitting(false)
                            return
                        }

                        if (date && existing.some(function (a) { return existingBookingDay(a) === date })) {
                            showBookAppointmentError('This patient already has an appointment on ' + friendlyDateLabelFromIso(date) + '. Choose a different day.')
                            setBookSubmitting(false)
                            return
                        }

                        return openReview(reviewDetails, {
                            existingAppointments: existing.map(formatExistingBookingLine),
                            question: existing.length
                                ? 'This patient already has ' + existing.length + ' booked appointment' + (existing.length === 1 ? '' : 's') + '. Are you sure you want to book another appointment?'
                                : ''
                        }).then(function (reviewOk) {
                            if (!reviewOk) {
                                setBookSubmitting(false)
                                return
                            }
                            submitAppointment()
                        })
                    })
                    .catch(function () {
                        openReview(reviewDetails).then(function (reviewOk) {
                            if (!reviewOk) {
                                setBookSubmitting(false)
                                return
                            }
                            submitAppointment()
                        })
                    })
            })
        }

        var manageError = document.getElementById('receptionManageAppointmentError')
        var manageSuccess = document.getElementById('receptionManageAppointmentSuccess')
        var manageResult = document.getElementById('receptionManageAppointmentResult')
        var manageSearchInput = document.getElementById('receptionManageApptSearch')
        var manageServiceSearch = document.getElementById('receptionManageServiceSearch')
        var manageServiceId = document.getElementById('receptionManageServiceId')
        var manageServiceResults = document.getElementById('receptionManageServiceResults')
        var manageSortSelect = document.getElementById('receptionManageSort')
        var manageStatusSelect = document.getElementById('receptionManageStatus')
        var manageTableBody = document.getElementById('receptionManageAppointmentTableBody')
        var manageMeta = document.getElementById('receptionManageAppointmentMeta')
        var manageRefreshBtn = document.getElementById('recBookRefreshBtn')
        var manageTodayOnlyBtn = document.getElementById('receptionManageTodayOnlyBtn')
        var manageApptConsultReceiptModal = document.getElementById('manageApptConsultReceiptModal')
        var manageApptConsultReceiptIframe = document.getElementById('manageApptConsultReceiptIframe')
        var manageApptConsultReceiptPrintBtn = document.getElementById('manageApptConsultReceiptPrintBtn')
        var manageApptConsultReceiptCloseBtn = document.getElementById('manageApptConsultReceiptCloseBtn')
        var manageShowTodayOnly = true
        var manageSearchTimer = null
        var manageServices = []
        var manageServicesLoaded = false
        var manageServicesLoading = false
        var manageCurrentPage = 1
        var managePerPage = 10
        var manageVisibleCount = 5
        var manageLastPage = 1
        var manageTotal = 0
        var manageFilterDate = ''
        var manageDateHeader = document.getElementById('receptionManageDateHeader')
        var manageClearFilterBtn = document.getElementById('receptionManageClearFilterBtn')
        var manageDateFromEl = document.getElementById('receptionManageDateFrom')
        var manageDateToEl = document.getElementById('receptionManageDateTo')

        var manageHistOverlay = document.getElementById('managePatientHistoryOverlay')
        var manageHistClose = document.getElementById('managePatientHistClose')
        var manageHistSubtitle = document.getElementById('managePatientHistSubtitle')
        var manageHistBody = document.getElementById('managePatientHistBody')
        var manageHistDetailBody = document.getElementById('managePatientHistDetailBody')
        var manageHistDateFrom = document.getElementById('managePatientHistDateFrom')
        var manageHistDateTo = document.getElementById('managePatientHistDateTo')
        var manageHistStatus = document.getElementById('managePatientHistStatus')
        var manageHistType = document.getElementById('managePatientHistType')
        var manageHistStatusSelect = document.getElementById('managePatientHistStatusSelect')
        var manageHistUpdateBtn = document.getElementById('managePatientHistUpdateBtn')
        var manageHistoryPatientId = ''
        var manageHistoryAppointments = []

        var manageCalMonth = new Date()
        manageCalMonth.setDate(1)
        var manageMonthAppointments = {}
        var manageCalMonthLabel = document.getElementById('receptionManageCalMonthLabel')
        var manageCalDateGrid = document.getElementById('receptionManageCalDateGrid')
        var manageCalDatePrev = document.getElementById('receptionManageCalDatePrev')
        var manageCalDateNext = document.getElementById('receptionManageCalDateNext')

        function renderManageCalendar() {
            if (!manageCalDateGrid || !manageCalMonthLabel) return

            var year = manageCalMonth.getFullYear()
            var month = manageCalMonth.getMonth()
            var first = new Date(year, month, 1)
            var firstDow = first.getDay()
            var daysIn = new Date(year, month + 1, 0).getDate()

            manageCalMonthLabel.textContent = first.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })

            var today = new Date()
            today.setHours(0, 0, 0, 0)

            var selectedIso = ''
            var cells = []
            for (var i = 0; i < firstDow; i++) cells.push('')
            for (var day = 1; day <= daysIn; day++) {
                var d = new Date(year, month, day)
                var iso = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
                var isPast = d.getTime() < today.getTime()
                var selected = selectedIso && selectedIso === iso
                var base = 'relative w-full rounded-lg text-[0.75rem] font-semibold border transition-colors flex items-center justify-center'
                var cls = base + ' ' + (isPast
                    ? 'bg-slate-100 text-slate-400 border-slate-200 hover:bg-slate-200'
                    : (selected ? 'bg-green-600 text-white border-green-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'))
                var count = manageMonthAppointments[iso] || 0
                var showBadge = count > 0
                var badgeCls = isPast ? 'bg-red-300' : 'bg-red-500'
                var badge = showBadge ? '<span class="absolute -top-1 -right-1 min-w-[14px] h-[14px] ' + badgeCls + ' text-white text-[0.5rem] leading-[14px] font-bold rounded-full px-0.5 text-center">' + count + '</span>' : ''
                cells.push('<button type="button" class="' + cls + '" data-date="' + iso + '">' + day + badge + '</button>')
            }
            manageCalDateGrid.innerHTML = cells.map(function (html) {
                return html ? html : '<div></div>'
            }).join('')
        }

        function loadManageMonthAppointments() {
            if (typeof apiFetch !== 'function') return
            var y = manageCalMonth.getFullYear()
            var m = manageCalMonth.getMonth()
            var startDate = y + '-' + String(m + 1).padStart(2, '0') + '-01'
            var lastDay = new Date(y, m + 1, 0).getDate()
            var endDate = y + '-' + String(m + 1).padStart(2, '0') + '-' + String(lastDay).padStart(2, '0')
            apiFetch("{{ url('/api/appointments') }}?appointment_type=scheduled&start_date=" + encodeURIComponent(startDate) + "&end_date=" + encodeURIComponent(endDate) + "&per_page=200", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    var map = {}
                    raw.forEach(function (a) {
                        if (!a || !a.appointment_datetime) return
                        if (String(a.status || '').toLowerCase() === 'cancelled') return
                        if (String(a.appointment_type || '').toLowerCase() !== 'scheduled') return
                        var d = new Date(a.appointment_datetime)
                        if (!isNaN(d.getTime())) {
                            var datePart = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
                            map[datePart] = (map[datePart] || 0) + 1
                        }
                    })
                    manageMonthAppointments = map
                    renderManageCalendar()
                })
                .catch(function () {
                    manageMonthAppointments = {}
                    renderManageCalendar()
                })
        }

        var confirmOverlay = document.getElementById('receptionBookConfirmOverlay')
        var confirmMessage = document.getElementById('receptionBookConfirmMessage')
        var confirmOk = document.getElementById('receptionBookConfirmOk')
        var confirmCancel = document.getElementById('receptionBookConfirmCancel')
        var reviewOverlay = document.getElementById('receptionBookReviewOverlay')
        var reviewContent = document.getElementById('receptionBookReviewContent')
        var reviewOk = document.getElementById('receptionBookReviewOk')
        var reviewCancel = document.getElementById('receptionBookReviewCancel')
        var confirmResolver = null
        var reviewResolver = null
        var confirmDelayTimer = null
        var confirmOkDefaultHtml = confirmOk ? confirmOk.innerHTML : ''

        function setManageSubmitting(isSubmitting) {
            var disabled = !!isSubmitting
            if (manageSortSelect) manageSortSelect.disabled = disabled
            if (manageStatusSelect) manageStatusSelect.disabled = disabled
            if (manageRefreshBtn) manageRefreshBtn.disabled = disabled
            if (manageTodayOnlyBtn) manageTodayOnlyBtn.disabled = disabled
        }

        // ── PATCH B: updateManageTodayButton ──
        function updateManageTodayButton() {
            if (!manageTodayOnlyBtn) return
            manageTodayOnlyBtn.textContent = manageShowTodayOnly ? 'Today only' : 'All dates'
            ;['border-green-600', 'bg-green-600', 'text-white', 'hover:text-white', 'hover:border-green-600'].forEach(function (c) { manageTodayOnlyBtn.classList.toggle(c, manageShowTodayOnly) })
            ;['border-slate-200', 'bg-white', 'text-ink'].forEach(function (c) { manageTodayOnlyBtn.classList.toggle(c, !manageShowTodayOnly) })
        }

        // ── PATCH C: shared pager ──
        function recPagerHtml(cur, totalPages, attr) {
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var inactive = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var disabled = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var active = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var first = Math.max(1, cur - 2), last = Math.min(totalPages, first + 4)
            first = Math.max(1, last - 4)
            var h = '<button type="button" class="' + (cur === 1 ? disabled : inactive) + '" ' + attr + '="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) { h += '<button type="button" class="' + inactive + '" ' + attr + '="1">1</button>'; if (first > 2) h += '<span class="px-1 text-slate-400">…</span>' }
            for (var i = first; i <= last; i++) h += '<button type="button" class="' + (i === cur ? active : inactive) + '" ' + attr + '="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
            if (last < totalPages) { if (last < totalPages - 1) h += '<span class="px-1 text-slate-400">…</span>'; h += '<button type="button" class="' + inactive + '" ' + attr + '="' + totalPages + '">' + totalPages + '</button>' }
            h += '<button type="button" class="' + (cur === totalPages ? disabled : inactive) + '" ' + attr + '="next"' + (cur === totalPages ? ' disabled' : '') + '>Next ›</button>'
            return h
        }
        function recPagerTarget(p, cur, totalPages) {
            if (p === 'prev') return cur > 1 ? cur - 1 : cur
            if (p === 'next') return cur < totalPages ? cur + 1 : cur
            return parseInt(p, 10) || cur
        }

        function confirmAction(message, options) {
            return new Promise(function (resolve) {
                if (!confirmOverlay || !confirmMessage || !confirmOk || !confirmCancel) {
                    resolve(window.confirm(message || 'Are you sure?'))
                    return
                }
                if (confirmDelayTimer) {
                    clearTimeout(confirmDelayTimer)
                    confirmDelayTimer = null
                }
                var opts = (options && typeof options === 'object') ? options : {}
                var okText = String(opts.okText || 'Confirm')
                var delayMs = opts.delayMs != null ? parseInt(opts.delayMs, 10) : 0
                if (isNaN(delayMs) || delayMs < 0) delayMs = 0

                confirmMessage.textContent = message || 'Are you sure?'
                confirmOk.disabled = delayMs > 0
                if (delayMs > 0) {
                    confirmOk.innerHTML = '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span><span>' + okText + '</span></span>'
                    confirmDelayTimer = setTimeout(function () {
                        confirmOk.disabled = false
                        confirmOk.textContent = okText
                        confirmDelayTimer = null
                    }, delayMs)
                } else {
                    confirmOk.textContent = okText
                }
                confirmResolver = resolve
                confirmOverlay.classList.remove('hidden')
                confirmOverlay.classList.add('flex')
            })
        }

        function closeConfirm(result) {
            if (confirmOverlay) {
                confirmOverlay.classList.add('hidden')
                confirmOverlay.classList.remove('flex')
            }
            if (confirmDelayTimer) {
                clearTimeout(confirmDelayTimer)
                confirmDelayTimer = null
            }
            if (confirmOk) {
                confirmOk.disabled = false
                confirmOk.innerHTML = confirmOkDefaultHtml || 'Confirm'
            }
            var resolver = confirmResolver
            confirmResolver = null
            if (typeof resolver === 'function') {
                resolver(!!result)
            }
        }

        if (confirmOk) confirmOk.addEventListener('click', function () { closeConfirm(true) })
        if (confirmCancel) confirmCancel.addEventListener('click', function () { closeConfirm(false) })
        if (confirmOverlay) {
            confirmOverlay.addEventListener('click', function (e) {
                if (e.target === confirmOverlay) closeConfirm(false)
            })
        }

        function closeReview(result) {
            if (reviewOverlay) {
                reviewOverlay.classList.add('hidden')
                reviewOverlay.classList.remove('flex')
            }
            var resolver = reviewResolver
            reviewResolver = null
            if (typeof resolver === 'function') resolver(!!result)
        }

        function openReview(details, options) {
            return new Promise(function (resolve) {
                if (!reviewOverlay || !reviewContent || !reviewOk || !reviewCancel) {
                    resolve(window.confirm('Please review appointment details before submitting.'))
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
                var source = details && typeof details === 'object' ? details : {}
                var opts = (options && typeof options === 'object') ? options : {}
                var rows = Object.keys(source).map(function (key) {
                    return '<li><strong class="font-semibold text-slate-800">' + esc(key) + ':</strong> ' + esc(source[key]) + '</li>'
                })
                var html = '<ul class="space-y-1">' + rows.join('') + '</ul>'

                var existing = Array.isArray(opts.existingAppointments) ? opts.existingAppointments : []
                if (existing.length) {
                    html +=
                        '<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3">' +
                            '<div class="text-[0.68rem] font-semibold uppercase tracking-wider text-amber-700 mb-1.5">' +
                                esc('This patient already has ' + existing.length + ' booked appointment' + (existing.length === 1 ? '' : 's')) +
                            '</div>' +
                            '<ul class="space-y-1">' +
                                existing.map(function (line) {
                                    return '<li class="text-[0.78rem] text-amber-800">' + esc(line) + '</li>'
                                }).join('') +
                            '</ul>' +
                        '</div>'
                }

                if (opts.question) {
                    html += '<div class="mt-4 text-[0.82rem] font-semibold text-slate-800">' + esc(opts.question) + '</div>'
                }

                reviewContent.innerHTML = html
                reviewResolver = resolve
                reviewOverlay.classList.remove('hidden')
                reviewOverlay.classList.add('flex')
            })
        }

        if (reviewOk) reviewOk.addEventListener('click', function () { closeReview(true) })
        if (reviewCancel) reviewCancel.addEventListener('click', function () { closeReview(false) })
        if (reviewOverlay) {
            reviewOverlay.addEventListener('click', function (e) {
                if (e.target === reviewOverlay) closeReview(false)
            })
        }

        function showManageError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function showManageSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function showManageResult(data) {
            if (!manageResult) return
            if (!data) {
                manageResult.classList.add('hidden')
                manageResult.textContent = ''
                return
            }
            try {
                manageResult.textContent = JSON.stringify(data, null, 2)
            } catch (e) {
                manageResult.textContent = String(data)
            }
            manageResult.classList.remove('hidden')
        }

        function wordPrefixMatch(value, query) {
            var v = normalizeText(value || '')
            var q = normalizeText(query || '')
            if (!q) return true
            if (!v) return false
            if (v.indexOf(q) === 0) return true
            return v.split(/\s+/).some(function (part) { return part.indexOf(q) === 0 })
        }

        function patientFullName(patient) {
            if (!patient) return ''
            return [patient.firstname, patient.middlename, patient.lastname]
                .filter(function (v) { return String(v || '').trim() !== '' })
                .join(' ')
                .trim()
        }

        function ageFromBirthdate(dateStr) {
            var raw = String(dateStr || '').slice(0, 10)
            if (!/^\d{4}-\d{2}-\d{2}$/.test(raw)) return ''
            var now = new Date()
            var y = parseInt(raw.slice(0, 4), 10)
            var m = parseInt(raw.slice(5, 7), 10) - 1
            var d = parseInt(raw.slice(8, 10), 10)
            var dob = new Date(y, m, d)
            if (isNaN(dob.getTime())) return ''
            var age = now.getFullYear() - dob.getFullYear()
            var monthDiff = now.getMonth() - dob.getMonth()
            if (monthDiff < 0 || (monthDiff === 0 && now.getDate() < dob.getDate())) {
                age -= 1
            }
            return age < 0 ? '' : String(age)
        }

        function safeIsoParts(iso) {
            var raw = String(iso || '').replace('T', ' ')
            if (raw.length >= 16) raw = raw.slice(0, 16)
            var datePart = raw.slice(0, 10)
            var timePart = raw.slice(11, 16)
            return { date: datePart, time: timePart }
        }

        function localDateTimeParts(iso) {
            var raw = String(iso || '').trim()
            if (!raw) return { date: '', time: '' }
            var d = new Date(raw)
            if (isNaN(d.getTime())) return safeIsoParts(raw)
            return {
                date: isoFromDate(d),
                time: String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'),
            }
        }

        function localDateTimeText(iso) {
            var parts = localDateTimeParts(iso)
            if (!parts.date) return '-'
            return parts.time ? parts.date + ' ' + parts.time : parts.date
        }

        function formatExistingBookingLine(appt) {
            var when = localDateTimeParts(appt && appt.appointment_datetime ? String(appt.appointment_datetime) : '')
            var dateLabel = when.date ? friendlyDateLabelFromIso(when.date) : 'Date to be confirmed'
            var timeLabel = (when.time && when.time !== '00:00')
                ? (typeof window.mhoFormatTime === 'function' ? window.mhoFormatTime(when.time) : when.time)
                : 'Time to be confirmed'
            var doctorLabel = (appt && appt.doctor_name) ? String(appt.doctor_name) : 'Doctor to be assigned'
            return dateLabel + ' · ' + timeLabel + ' · ' + doctorLabel
        }

        function existingBookingDay(appt) {
            var when = localDateTimeParts(appt && appt.appointment_datetime ? String(appt.appointment_datetime) : '')
            return when.date || ''
        }

        function serviceSummary(appt) {
            var services = appt && Array.isArray(appt.services) ? appt.services : []
            var labels = services
                .map(function (s) {
                    var name = String((s && s.service_name) ? s.service_name : '').trim()
                    var desc = String((s && s.description) ? s.description : '').trim()
                    if (!name) return ''
                    return desc ? name + ' - ' + desc : name
                })
                .filter(function (v) { return v !== '' })
            if (!labels.length) return '-'
            return labels.join(', ')
        }

        function personName(person, fallback) {
            var parts = person ? [person.firstname, person.middlename, person.lastname] : []
            var name = parts.filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            return name || fallback || '-'
        }

        function manageStatusLabel(appt) {
            var status = appt && appt.status ? String(appt.status) : ''
            if (!status) return ''
            if (status === 'confirmed') {
                if (appt && appt.check_in_time) return 'checked-in'
            }
            return status.replace(/_/g, ' ')
        }

        // ── PATCH F (manage): row template ──
        function manageRowHtml(appt) {
            if (!appt) return ''
            var id = appt.id || appt.appointment_id || ''
            var patient = appt.patient || {}
            var patientFallback = patient && patient.email ? String(patient.email) : ''
            var patientName = personName(patient, patientFallback)
            var doctor = appt.doctor || {}
            var doctorName = personName(doctor, doctor && doctor.email ? doctor.email : '-')
            var when = localDateTimeParts(appt && appt.appointment_datetime ? String(appt.appointment_datetime) : '')
            if (!when) when = { date: '-', time: '-' }
            var serviceText = serviceSummary(appt)
            var statusLabel = manageStatusLabel(appt)

            var statusKey = String(appt && appt.status ? appt.status : '').toLowerCase()
            var isCheckedIn = statusKey === 'confirmed' && (appt && appt.check_in_time)
            var statusClass = ''
            if (statusKey === 'completed') {
                statusClass = 'border-green-200 bg-green-50 text-green-700'
            } else if (isCheckedIn || statusKey === 'confirmed') {
                statusClass = 'border-orange-200 bg-orange-50 text-orange-700'
            } else if (statusKey === 'awaiting_payment') {
                statusClass = 'border-purple-200 bg-purple-50 text-purple-700'
            } else if (statusKey === 'cancelled') {
                statusClass = 'border-rose-200 bg-rose-50 text-rose-700'
            } else if (statusKey === 'no_show') {
                statusClass = 'border-slate-200 bg-slate-100 text-slate-600'
            } else if (statusKey === 'pending') {
                statusClass = 'border-amber-200 bg-amber-50 text-amber-700'
            } else {
                statusClass = 'border-slate-200 bg-slate-100 text-slate-600'
            }
            var statusDisplay = statusLabel
                ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] border ' + statusClass + '">' + escapeHtml(statusLabel) + '</span>'
                : '-'

            var patientId = patient && patient.user_id != null ? patient.user_id : ''
            var doctorId = doctor && doctor.user_id != null ? doctor.user_id : (doctor && doctor.doctor_id != null ? doctor.doctor_id : '')

            var patientCell = (typeof window.userProfileLink === 'function' ? window.userProfileLink(patient, 'patient', patientName) : '') || escapeHtml(patientName)
            var doctorLinkCell = (typeof window.userProfileLink === 'function' ? window.userProfileLink(doctor, 'doctor', doctorName) : '') || escapeHtml(doctorName)

            var rescheduleBtn = statusKey === 'confirmed'
                ? '<button type="button" class="manage-reschedule-btn inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-green-200 bg-green-50 text-[0.72rem] font-semibold text-green-700 hover:bg-green-100 whitespace-nowrap" data-appointment-id="' + escapeHtml(id) + '" data-doctor-id="' + escapeHtml(doctorId) + '" data-patient-id="' + escapeHtml(patientId) + '" data-patient-name="' + escapeHtml(patientName) + '">Reschedule Appointment</button>'
                : ''

            return (
                '<tr class="border-b border-slate-300 last:border-0" data-appointment-id="' + escapeHtml(id) + '">' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-700 whitespace-nowrap">' + escapeHtml(when.date || '-') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap">' + escapeHtml(when.time ? mhoFormatTime(when.time) : '-') + '</td>' +
                    '<td class="py-3 px-3 text-[0.8rem] font-semibold text-slate-800 break-words">' + patientCell + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 truncate max-w-[14rem]" title="' + escapeHtml(serviceText.replace(/"/g, '&quot;')) + '">' + escapeHtml(serviceText) + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 break-words">' + doctorLinkCell + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap">' + statusDisplay + '</td>' +
                    '<td class="py-3 px-3"><div class="flex flex-wrap items-center justify-end gap-2">' +
                        '<button type="button" class="manage-see-history-btn inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap" data-patient-id="' + escapeHtml(patientId) + '" data-patient-name="' + escapeHtml(patientName) + '">Details &amp; history</button>' +
                        rescheduleBtn +
                    '</div></td>' +
                '</tr>'
            )
        }

        function openManageHistoryModal(patientId, patientName) {
            manageHistoryPatientId = patientId
            if (manageHistSubtitle) manageHistSubtitle.textContent = patientName || 'Loading…'
            if (manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>'
            if (manageHistDetailBody) manageHistDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>'
            if (manageHistDateFrom) manageHistDateFrom.value = ''
            if (manageHistDateTo) manageHistDateTo.value = ''
            if (manageHistStatus) manageHistStatus.value = ''
            if (manageHistType) manageHistType.value = 'scheduled'
            if (manageHistStatusSelect) { manageHistStatusSelect.value = ''; manageHistStatusSelect.disabled = true }
            if (manageHistUpdateBtn) { manageHistUpdateBtn.disabled = true }
            if (manageHistOverlay) {
                manageHistOverlay.classList.remove('hidden')
                manageHistOverlay.classList.add('flex')
            }
            return loadManagePatientHistory(patientId)
        }

        function closeManageHistoryModal() {
            if (manageHistOverlay) {
                manageHistOverlay.classList.add('hidden')
                manageHistOverlay.classList.remove('flex')
            }
            manageHistoryPatientId = ''
            manageHistoryAppointments = []
        }

        function loadManagePatientHistory(patientId) {
            if (!patientId || typeof apiFetch !== 'function') return Promise.resolve()
            if (manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>'
            return apiFetch("{{ url('/api/appointments') }}?per_page=15&patient_id=" + encodeURIComponent(patientId), { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result || !result.ok || !result.data) {
                        if (manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Failed to load history.</div>'
                        return
                    }
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    manageHistoryAppointments = Array.isArray(raw) ? raw.slice() : []
                    if (manageHistSubtitle) {
                        manageHistSubtitle.textContent = (manageHistSubtitle.textContent || '') + ' (' + String(manageHistoryAppointments.length) + ' records)'
                    }
                    renderManagePatientHistory()
                })
                .catch(function () {
                    if (manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Network error.</div>'
                })
        }

        function fetchManageAppointmentById(appointmentId) {
            if (typeof apiFetch !== 'function') return Promise.resolve(null)
            return apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(appointmentId), { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result || !result.ok || !result.data) return null
                    return result.data && result.data.data ? result.data.data : result.data
                })
                .catch(function () { return null })
        }

        function showManageRescheduleBlocked(appt) {
            if (!manageHistDetailBody) return
            var label = manageStatusLabel(appt) || 'unknown'
            var notice = document.createElement('div')
            notice.className = 'mb-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[0.72rem] leading-snug text-amber-800'
            notice.textContent = 'This appointment cannot be rescheduled because its status is "' + label + '". Only confirmed visits can be moved.'
            manageHistDetailBody.insertBefore(notice, manageHistDetailBody.firstChild)
        }

        function openManageReschedule(appointmentId, patientId, patientName) {
            if (!appointmentId || !patientId) return
            openManageHistoryModal(patientId, patientName).then(function () {
                if (!manageHistBody) return

                var findAppt = function () {
                    for (var i = 0; i < manageHistoryAppointments.length; i++) {
                        var a = manageHistoryAppointments[i]
                        if (String(a.id || a.appointment_id || '') === String(appointmentId)) return a
                    }
                    return null
                }

                var appt = findAppt()
                if (manageHistType && manageHistType.value) {
                    manageHistType.value = ''
                    renderManagePatientHistory()
                    appt = findAppt()
                }

                var openPanel = function (record) {
                    if (!record) return
                    if (!findAppt()) {
                        manageHistoryAppointments = manageHistoryAppointments.concat([record])
                        renderManagePatientHistory()
                    }

                    Array.prototype.forEach.call(manageHistBody.querySelectorAll('.manage-hist-item-btn'), function (el) {
                        el.classList.remove('border-green-400', 'bg-green-50')
                        if (String(el.getAttribute('data-appointment-id')) === String(appointmentId)) {
                            el.classList.add('border-green-400', 'bg-green-50')
                        }
                    })

                    renderManageApptDetail(record)

                    var trigger = manageHistDetailBody ? manageHistDetailBody.querySelector('.rec-book-change-appt') : null
                    if (trigger) {
                        trigger.click()
                        return
                    }
                    showManageRescheduleBlocked(record)
                }

                if (appt) {
                    openPanel(appt)
                    return
                }
                fetchManageAppointmentById(appointmentId).then(openPanel)
            })
        }

        function openManageRescheduleById(appointmentId) {
            var id = String(appointmentId || '').trim()
            if (!/^\d+$/.test(id)) return Promise.resolve(null)

            return fetchManageAppointmentById(id).then(function (appt) {
                if (!appt) return null
                var patient = appt.patient || {}
                var patientId = patient.user_id != null ? patient.user_id : (appt.patient_id != null ? appt.patient_id : null)
                return openManageReschedule(id, patientId, personName(patient, 'Patient'))
            })
        }

        function renderManagePatientHistory() {
            if (!manageHistBody) return
            var list = Array.isArray(manageHistoryAppointments) ? manageHistoryAppointments.slice() : []

            var filterDateFrom = manageHistDateFrom ? String(manageHistDateFrom.value).trim() : ''
            var filterDateTo = manageHistDateTo ? String(manageHistDateTo.value).trim() : ''
            var filterStatus = manageHistStatus ? manageHistStatus.value : ''
            var filterType = manageHistType ? manageHistType.value : ''

            if (filterDateFrom || filterDateTo) {
                list = list.filter(function (a) {
                    var d = a && a.appointment_datetime ? String(a.appointment_datetime).slice(0, 10) : ''
                    if (filterDateFrom && d < filterDateFrom) return false
                    if (filterDateTo && d > filterDateTo) return false
                    return true
                })
            }
            if (filterStatus) {
                list = list.filter(function (a) {
                    return String(a && a.status ? a.status : '').toLowerCase() === filterStatus
                })
            }
            if (filterType) {
                list = list.filter(function (a) {
                    return String(a && a.appointment_type ? a.appointment_type : '').toLowerCase() === filterType
                })
            }

            list.sort(function (a, b) {
                var da = a && a.appointment_datetime ? String(a.appointment_datetime) : ''
                var db = b && b.appointment_datetime ? String(b.appointment_datetime) : ''
                if (da < db) return 1; if (da > db) return -1; return 0
            })

            if (list.length === 0) {
                manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No records found.</div>'
                return
            }

            manageHistBody.innerHTML = list.map(function (a) {
                var aid = a.id || a.appointment_id || ''
                var w = localDateTimeParts(a && a.appointment_datetime ? String(a.appointment_datetime) : '')
                var d = w ? (w.date || '') : ''
                var t = w ? (w.time ? mhoFormatTime(w.time) : '') : ''
                var doctor = a.doctor ? personName(a.doctor, '-') : '-'
                var stLabel = manageStatusLabel(a)
                var stKey = String(a && a.status ? a.status : '').toLowerCase()
                var isCI = stKey === 'confirmed' && (a && a.check_in_time)
                var sc = ''
                if (stKey === 'completed') sc = 'border-green-200 bg-green-50 text-green-700'
                else if (isCI || stKey === 'confirmed') sc = 'border-orange-200 bg-orange-50 text-orange-700'
                else if (stKey === 'awaiting_payment') sc = 'border-purple-200 bg-purple-50 text-purple-700'
                else if (stKey === 'cancelled') sc = 'border-rose-200 bg-rose-50 text-rose-700'
                else if (stKey === 'no_show') sc = 'border-slate-200 bg-slate-100 text-slate-600'
                else if (stKey === 'pending') sc = 'border-amber-200 bg-amber-50 text-amber-700'
                else sc = 'border-slate-200 bg-slate-100 text-slate-600'
                var typeRaw = String(a && a.appointment_type ? a.appointment_type : '').toLowerCase()
                var typeLabel = (typeRaw === 'walk_in' || typeRaw === 'walk-in' || typeRaw === 'walk in') ? 'Walk In' : (typeRaw === 'scheduled' ? 'Scheduled' : typeRaw)

                var services = Array.isArray(a.services) ? a.services : []
                var serviceParts = services.map(function (s) {
                    var name = String(s && s.service_name ? s.service_name : '').trim()
                    var desc = String(s && s.description ? s.description : '').trim()
                    var fee = s && s.price != null ? '\u20B1' + String(s.price) : ''
                    var p = [name]
                    if (desc) p.push(desc)
                    if (fee) p.push(fee)
                    return p.join(' - ')
                }).filter(Boolean)
                var serviceInfo = ''
                if (serviceParts.length === 1) {
                    serviceInfo = serviceParts[0]
                } else if (serviceParts.length > 1) {
                    serviceInfo = serviceParts[0] + ' <span class="text-green-600 font-medium">...' + (serviceParts.length - 1) + ' more ›</span>'
                } else {
                    serviceInfo = 'No services'
                }

                return (
                    '<button type="button" class="manage-hist-item-btn w-full text-left rounded-xl border border-slate-200 bg-white p-3 hover:border-green-300 hover:shadow-sm transition-all cursor-pointer active-appt-item" data-appointment-id="' + escapeHtml(aid) + '">' +
                        '<div class="flex items-center justify-between mb-1">' +
                            '<span class="text-[0.78rem] font-semibold text-slate-800 truncate">' + escapeHtml(d) + ' ' + escapeHtml(t) + '</span>' +
                            '<span class="inline-flex items-center gap-1.5 shrink-0">' +
                                '<span class="inline-flex items-center px-2 py-0.5 rounded text-[0.6rem] font-medium border ' + (String(typeLabel).toLowerCase().trim() === 'walk in' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-purple-50 text-purple-700 border-purple-200') + '">' + escapeHtml(typeLabel) + '</span>' +
                                '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.62rem] border ' + sc + '">' + escapeHtml(stLabel || '-') + '</span>' +
                            '</span>' +
                        '</div>' +
                        '<div class="text-[0.72rem] text-slate-500 mb-1">' + escapeHtml(doctor) + '</div>' +
                        '<div class="text-[0.68rem] text-slate-500 mb-1 truncate">' + serviceInfo + '</div>' +
                        '<span class="text-[0.7rem] font-semibold text-green-700">View Details →</span>' +
                    '</button>'
                )
            }).join('')
        }

        function loadManageApptConsultReceipt(frame, url) {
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

        window.openManageApptConsultReceipt = function (txId) {
            if (!manageApptConsultReceiptModal || !manageApptConsultReceiptIframe || !txId) return
            manageApptConsultReceiptModal.classList.remove('hidden')
            loadManageApptConsultReceipt(manageApptConsultReceiptIframe, '{{ url('/print/consultations') }}/' + encodeURIComponent(String(txId)))
        }

        function closeManageApptConsultReceipt() {
            if (!manageApptConsultReceiptModal) return
            manageApptConsultReceiptModal.classList.add('hidden')
            if (manageApptConsultReceiptIframe) manageApptConsultReceiptIframe.srcdoc = ''
        }

        if (manageApptConsultReceiptCloseBtn) {
            manageApptConsultReceiptCloseBtn.addEventListener('click', closeManageApptConsultReceipt)
        }
        if (manageApptConsultReceiptPrintBtn && manageApptConsultReceiptIframe) {
            manageApptConsultReceiptPrintBtn.addEventListener('click', function () {
                var iframeWin = manageApptConsultReceiptIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }
        if (manageApptConsultReceiptModal) {
            manageApptConsultReceiptModal.addEventListener('click', function (e) {
                if (e.target === manageApptConsultReceiptModal) closeManageApptConsultReceipt()
            })
        }

        if (bindPerRender('keydownBound2', 'keydown', function (e) {
            if (e.key === 'Escape' && manageApptConsultReceiptModal && !manageApptConsultReceiptModal.classList.contains('hidden')) {
                closeManageApptConsultReceipt()
            }
            }))

        function renderManageApptDetail(appt) {
            if (!appt || !manageHistDetailBody) {
                if (manageHistDetailBody) manageHistDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No appointment selected.</div>'
                if (manageHistStatusSelect) { manageHistStatusSelect.value = ''; manageHistStatusSelect.disabled = true }
                if (manageHistUpdateBtn) manageHistUpdateBtn.disabled = true
                return
            }

            var patient = appt.patient || {}
            var doctor = appt.doctor || {}
            var patientName = personName(patient, 'N/A')
            var doctorName = personName(doctor, 'N/A')
            var stLabel = manageStatusLabel(appt)
            var apptId = appt.id || appt.appointment_id || ''
            var docId = doctor.user_id || doctor.doctor_id || ''

            var apptTypeRaw = String(appt && appt.appointment_type ? appt.appointment_type : '').toLowerCase()
            var apptTypeLabel = (apptTypeRaw === 'walk_in' || apptTypeRaw === 'walk-in' || apptTypeRaw === 'walk in') ? 'Walk In' : (apptTypeRaw === 'scheduled' ? 'Scheduled' : apptTypeRaw)
            var currentStatus = String(appt && appt.status ? appt.status : '').toLowerCase()

            var stKey = currentStatus
            var isCI = stKey === 'confirmed' && (appt && appt.check_in_time)
            var sc = ''
            if (stKey === 'completed') sc = 'border-green-200 bg-green-50 text-green-700'
            else if (isCI || stKey === 'confirmed') sc = 'border-orange-200 bg-orange-50 text-orange-700'
            else if (stKey === 'awaiting_payment') sc = 'border-purple-200 bg-purple-50 text-purple-700'
            else if (stKey === 'cancelled') sc = 'border-rose-200 bg-rose-50 text-rose-700'
            else if (stKey === 'no_show') sc = 'border-slate-200 bg-slate-100 text-slate-600'
            else if (stKey === 'pending') sc = 'border-amber-200 bg-amber-50 text-amber-700'
            else sc = 'border-slate-200 bg-slate-100 text-slate-600'

            var dtParts = localDateTimeParts(appt.appointment_datetime ? String(appt.appointment_datetime) : '')
            var dt = dtParts.date ? (dtParts.date + ' ' + mhoFormatTime(dtParts.time)) : '-'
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
            var reason = appt.reason_for_visit ? escapeHtml(appt.reason_for_visit) : '<span class="text-slate-400">-</span>'
            var diagnosis = tx ? (tx.diagnosis || '-') : '-'
            var treatment = tx ? (tx.treatment_notes || '-') : '-'
            var txId = tx ? (tx.transaction_id || tx.id || '') : ''

            manageHistDetailBody.innerHTML =
                '<div class="space-y-3">' +
                    (stKey === 'completed' && txId ?
                        '<div class="text-right">' +
                            '<button type="button" class="text-[0.72rem] font-semibold text-green-700 hover:text-green-800 underline underline-offset-2" onclick="window.openManageApptConsultReceipt(\'' + String(txId).replace(/'/g, "\\'") + '\')">Generate Consultation Summary</button>' +
                        '</div>' :
                    '') +
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Appointment</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[0.78rem]">' +
                            '<div class="text-slate-500">Patient</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patientName) + '</div>' +
                            '<div class="text-slate-500">Date & Time</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(dt) + '</div>' +
                            '<div class="text-slate-500">Doctor</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(doctorName) + '</div>' +
                            '<div class="text-slate-500">Type</div>' +
                            '<div><span class="inline-flex items-center px-2 py-0.5 rounded text-[0.6rem] font-medium border ' + (String(apptTypeLabel).toLowerCase().trim() === 'walk in' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-purple-50 text-purple-700 border-purple-200') + '">' + escapeHtml(apptTypeLabel) + '</span></div>' +
                            '<div class="text-slate-500">Status</div>' +
                            '<div><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] border ' + sc + '">' + escapeHtml(stLabel || '-') + '</span></div>' +
                            '<div class="text-slate-500">Reason</div>' +
                            '<div class="text-slate-800">' + reason + '</div>' +
                            (currentStatus === 'confirmed'
                                ? '<div class="col-span-2 mt-1 pt-2 border-t border-line"><button type="button" class="rec-book-change-appt text-[0.7rem] font-semibold text-emerald-600 hover:text-emerald-700 hover:underline" data-appointment-id="' + escapeHtml(apptId) + '" data-doctor-id="' + escapeHtml(docId) + '">Reschedule Appointment &#8594;</button></div>'
                                : '') +
                        '</div>' +
                    '</div>' +
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Services & Payment</div>' +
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
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Diagnosis & Treatment</div>' +
                        '<div class="text-[0.78rem] space-y-2">' +
                            '<div><span class="text-slate-500">Diagnosis:</span><br><span class="text-slate-800">' + escapeHtml(diagnosis) + '</span></div>' +
                            '<div><span class="text-slate-500">Treatment Notes:</span><br><span class="text-slate-800">' + escapeHtml(treatment) + '</span></div>' +
                        '</div>' +
                    '</div>' +
                    '<div id="manageHistPrescriptionsWrap" class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Prescriptions & Medicines</div>' +
                        '<div class="text-[0.78rem] text-slate-400">Loading prescriptions…</div>' +
                    '</div>' +
                '</div>'

            if (manageHistStatusSelect) {
                manageHistStatusSelect.disabled = false
                manageHistStatusSelect.value = currentStatus
            }
            if (manageHistUpdateBtn) {
                manageHistUpdateBtn.disabled = false
                manageHistUpdateBtn.setAttribute('data-appointment-id', apptId)
            }

            if (txId && typeof apiFetch === 'function') {
                apiFetch("{{ url('/api/prescriptions') }}?per_page=20&transaction_id=" + encodeURIComponent(txId), { method: 'GET' })
                    .then(function (response) { return readResponse(response) })
                    .then(function (result) {
                        var wrap = document.getElementById('manageHistPrescriptionsWrap')
                        if (!wrap) return
                        var items = (result && result.ok && result.data) ? (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])) : []
                        if (!items.length) {
                            wrap.innerHTML =
                                '<div class="{{ $infoLabel }} mb-2">Prescriptions & Medicines</div>' +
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
                            '<div class="{{ $infoLabel }} mb-2">Prescriptions & Medicines</div>' +
                            rxHtml
                    })
                    .catch(function () {
                        var wrap = document.getElementById('manageHistPrescriptionsWrap')
                        if (wrap) {
                            wrap.innerHTML =
                                '<div class="{{ $infoLabel }} mb-2">Prescriptions & Medicines</div>' +
                                '<div class="text-[0.78rem] text-slate-500">Failed to load prescriptions.</div>'
                        }
                    })
            } else {
                var wrap = document.getElementById('manageHistPrescriptionsWrap')
                if (wrap) {
                    wrap.innerHTML =
                        '<div class="{{ $infoLabel }} mb-2">Prescriptions & Medicines</div>' +
                        '<div class="text-[0.78rem] text-slate-500">No info.</div>'
                }
            }
        }

        function updateManageApptStatus(appointmentId, newStatus) {
            if (!appointmentId || !newStatus || typeof apiFetch !== 'function') return
            if (manageHistUpdateBtn) {
                manageHistUpdateBtn.disabled = true
                manageHistUpdateBtn.textContent = 'Updating…'
            }
            apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(appointmentId), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: newStatus })
            })
            .then(function (response) {
                return readResponse(response).then(function (result) {
                    if (manageHistUpdateBtn) { manageHistUpdateBtn.disabled = false; manageHistUpdateBtn.textContent = 'Update Status' }
                    if (!result.ok) {
                        var msg = (result.data && result.data.message) ? result.data.message : 'Failed to update status.'
                        if (typeof showToast === 'function') showToast(msg, 'error')
                        return
                    }
                    if (typeof showToast === 'function') showToast('Status updated successfully.', 'success')
                    if (manageHistoryPatientId) loadManagePatientHistory(manageHistoryPatientId)
                    loadManageAppointments()
                })
            })
            .catch(function () {
                if (manageHistUpdateBtn) { manageHistUpdateBtn.disabled = false; manageHistUpdateBtn.textContent = 'Update Status' }
                if (typeof showToast === 'function') showToast('Network error while updating status.', 'error')
            })
        }

        function applyManageRowUpdate(appt) {
            if (!manageTableBody) return
            if (!appt || appt.appointment_id == null) return
            var id = String(appt.appointment_id)
            var row = manageTableBody.querySelector('tr[data-appointment-id="' + id + '"]')
            if (!row) return
            row.outerHTML = manageRowHtml(appt)
        }

        function renderManageServiceResults() {
            if (!manageServiceResults || !manageServiceSearch) return
            var q = String(manageServiceSearch.value || '').trim()
            var list = Array.isArray(manageServices) ? manageServices : []
            var filtered = list.filter(function (s) {
                var name = s && s.service_name ? String(s.service_name) : ''
                return wordPrefixMatch(name, q)
            })
            filtered = filtered.slice(0, 25)
            if (!filtered.length) {
                manageServiceResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No services found.</div>'
            } else {
                manageServiceResults.innerHTML = filtered.map(function (s) {
                    var id = s.service_id != null ? s.service_id : ''
                    var name = s.service_name != null ? s.service_name : ('Service #' + id)
                    return '<button type="button" class="w-full text-left px-3 py-2 hover:bg-slate-50 text-[0.78rem] text-slate-700" data-service-id="' + escapeHtml(id) + '">' + escapeHtml(name) + '</button>'
                }).join('')
            }
            manageServiceResults.classList.remove('hidden')
        }

        function setManageServiceSelection(service) {
            if (manageServiceId) manageServiceId.value = service && service.service_id != null ? String(service.service_id) : ''
            if (manageServiceSearch) {
                manageServiceSearch.value = service && service.service_name ? String(service.service_name) : ''
                if (!service) manageServiceSearch.placeholder = 'All services'
            }
            if (manageServiceResults) manageServiceResults.classList.add('hidden')
        }

        function loadManageServices() {
            if (manageServicesLoaded || manageServicesLoading || typeof apiFetch !== 'function') return
            manageServicesLoading = true
            apiFetch("{{ url('/api/services') }}?per_page=15", { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok) return
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    manageServices = raw || []
                    manageServicesLoaded = true
                })
                .catch(function () {})
                .finally(function () {
                    manageServicesLoading = false
                })
        }

        function renderManageAppointments(list) {
            if (!manageTableBody) return
            var rows = Array.isArray(list) ? list : []
            if (!rows.length) {
                manageTableBody.innerHTML = '<tr><td colspan="7" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No appointments found.</span></div></td></tr>'
                var pag = document.getElementById('receptionManagePagination')
                if (pag) pag.innerHTML = ''
                return
            }
            manageTableBody.innerHTML = rows.map(manageRowHtml).join('')
            renderManagePagination()
        }

        // ── PATCH D (manage) ──
        function renderManagePagination() {
            var pag = document.getElementById('receptionManagePagination')
            if (!pag) return
            if (manageTotal === 0 || manageLastPage <= 1) { pag.innerHTML = ''; return }
            pag.innerHTML = recPagerHtml(manageCurrentPage, manageLastPage, 'data-manage-page')
            pag.querySelectorAll('button[data-manage-page]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var next = recPagerTarget(b.getAttribute('data-manage-page'), manageCurrentPage, manageLastPage)
                    if (next === manageCurrentPage) return
                    manageCurrentPage = next
                    loadManageAppointments()
                })
            })
        }

        function loadManageAppointments(page) {
            if (typeof apiFetch !== 'function') return
            page = page || manageCurrentPage
            manageCurrentPage = page
            showManageError('')
            showManageSuccess('')
            showManageResult(null)
            setManageSubmitting(true)
            manageTableBody.innerHTML = '<tr><td colspan="7" class="py-4 text-center text-[0.78rem] text-slate-400">Loading appointments…</td></tr>'

            var baseUrl = "{{ url('/api/appointments') }}" + '?per_page=10&appointment_type=scheduled'
            var order = manageSortSelect && manageSortSelect.value ? String(manageSortSelect.value) : 'latest'
            baseUrl += '&order=' + encodeURIComponent(order === 'oldest' ? 'oldest' : 'latest')

            var now = new Date()
            var startIso = ''
            var endIso = ''
            var hasDateFilter = false
            var rangeFrom = manageDateFromEl && manageDateFromEl.value ? manageDateFromEl.value : ''
            var rangeTo = manageDateToEl && manageDateToEl.value ? manageDateToEl.value : ''
            if (rangeFrom || rangeTo) {
                startIso = rangeFrom
                endIso = rangeTo
                hasDateFilter = true
            } else if (manageFilterDate) {
                startIso = manageFilterDate
                endIso = manageFilterDate
                hasDateFilter = true
            } else if (manageShowTodayOnly) {
                var todayIso = formatLocalDateIso(now)
                startIso = todayIso
                endIso = todayIso
                hasDateFilter = true
            }
            if (hasDateFilter) {
                if (startIso) baseUrl += '&start_date=' + encodeURIComponent(startIso)
                if (endIso) baseUrl += '&end_date=' + encodeURIComponent(endIso)
            }

            var search = manageSearchInput ? normalizeText(manageSearchInput.value) : ''
            if (search) baseUrl += '&search=' + encodeURIComponent(search)

            var serviceId = manageServiceId && manageServiceId.value ? parseInt(manageServiceId.value, 10) : 0
            if (serviceId) baseUrl += '&service_id=' + encodeURIComponent(serviceId)

            var statusFilter = manageStatusSelect && manageStatusSelect.value ? String(manageStatusSelect.value) : ''
            if (statusFilter) baseUrl += '&status=' + encodeURIComponent(statusFilter)

            baseUrl += '&unique_patients=1&page=' + encodeURIComponent(page)

            apiFetch(baseUrl, { method: 'GET' })
                .then(function (response) { return readResponse(response) })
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

                manageCurrentPage = Math.min(page, d.last_page || 1)
                manageLastPage = d.last_page || 1
                manageTotal = d.total || rows.length

                renderManageAppointments(rows)

                // ── PATCH E (manage meta) ──
                if (manageMeta) {
                    var scopeLabel = manageFilterDate ? manageFilterDate : (manageShowTodayOnly ? startIso : 'all dates')
                    manageMeta.textContent = manageTotal > 0
                        ? 'Showing ' + (((manageCurrentPage - 1) * 10) + 1) + '–' + Math.min(manageCurrentPage * 10, manageTotal) + ' of ' + manageTotal + ' · ' + scopeLabel
                        : 'No appointments'
                }
                setManageSubmitting(false)
            }
        }

        // ------------------------------------------------------------------
        // Appointment requests table
        // ------------------------------------------------------------------
        var requestTableBody = document.getElementById('receptionRequestTableBody')
        var requestMeta = document.getElementById('receptionRequestMeta')
        var requestPagination = document.getElementById('receptionRequestPagination')
        var requestRefreshBtn = document.getElementById('receptionRequestRefreshBtn')
        var requestRefreshLabel = document.getElementById('receptionRequestRefreshLabel')
        var requestVisibleCount = 5
        var requestCurrentPage = 1
        var requestLastPage = 1
        var requestTotal = 0
        var requestAppointmentsById = {}

        function isCancellationRequest(appt) {
            if (!appt) return false
            var status = String(appt.status != null ? appt.status : '').toLowerCase().trim()
            if (status !== 'pending') return false
            var doctorId = appt.doctor_id
            if (doctorId == null && appt.doctor) doctorId = appt.doctor.user_id
            return doctorId != null && String(doctorId) !== '' && String(doctorId) !== '0'
        }

        // ── PATCH F (request): row template ──
        function requestRowHtml(appt) {
            if (!appt) return ''
            var id = appt.id || appt.appointment_id || ''
            var patient = appt.patient || {}
            var patientFallback = patient && patient.email ? String(patient.email) : ''
            var patientName = personName(patient, patientFallback)
            var when = localDateTimeParts(appt && appt.appointment_datetime ? String(appt.appointment_datetime) : '')
            if (!when) when = { date: '-', time: '-' }
            var serviceText = serviceSummary(appt)
            var isCancellation = isCancellationRequest(appt)
            var statusLabel = isCancellation ? 'Cancellation requested' : manageStatusLabel(appt)
            var statusClass = isCancellation
                ? 'border-rose-200 bg-rose-50 text-rose-700'
                : 'border-amber-200 bg-amber-50 text-amber-700'
            var statusDisplay = statusLabel
                ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] border ' + statusClass + '">' + escapeHtml(statusLabel) + '</span>'
                : '-'
            var patientCell = (typeof window.userProfileLink === 'function' ? window.userProfileLink(patient, 'patient', patientName) : '') || escapeHtml(patientName)
            var actionLabel = isCancellation ? 'Review Cancellation' : 'Review Request'
            var actionClass = isCancellation
                ? 'request-review-btn inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-rose-200 bg-rose-50 text-[0.72rem] font-semibold text-rose-700 hover:bg-rose-100 whitespace-nowrap'
                : 'request-review-btn inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 whitespace-nowrap'

            return (
                '<tr class="border-b border-slate-300 last:border-0" data-appointment-id="' + escapeHtml(id) + '">' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-700 whitespace-nowrap">' + escapeHtml(when.date || '-') + '</td>' +
                    '<td class="py-3 px-3 text-[0.8rem] font-semibold text-slate-800 break-words">' + patientCell + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 truncate max-w-[14rem]" title="' + escapeHtml(serviceText.replace(/"/g, '&quot;')) + '">' + escapeHtml(serviceText) + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap">' + statusDisplay + '</td>' +
                    '<td class="py-3 px-3 text-right"><button type="button" class="' + actionClass + '" data-appointment-id="' + escapeHtml(id) + '">' + actionLabel + '</button></td>' +
                '</tr>'
            )
        }

        function renderRequestAppointments(list) {
            if (!requestTableBody) return
            var rows = Array.isArray(list) ? list : []
            if (!rows.length) {
                requestTableBody.innerHTML = '<tr><td colspan="5" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No appointment requests.</span></div></td></tr>'
                if (requestPagination) requestPagination.innerHTML = ''
                return
            }
            requestTableBody.innerHTML = rows.map(requestRowHtml).join('')
            renderRequestPagination()
        }

        // ── PATCH D (request) ──
        function renderRequestPagination() {
            if (!requestPagination) return
            if (requestTotal === 0 || requestLastPage <= 1) { requestPagination.innerHTML = ''; return }
            requestPagination.innerHTML = recPagerHtml(requestCurrentPage, requestLastPage, 'data-request-page')
            requestPagination.querySelectorAll('button[data-request-page]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var next = recPagerTarget(b.getAttribute('data-request-page'), requestCurrentPage, requestLastPage)
                    if (next === requestCurrentPage) return
                    requestCurrentPage = next
                    loadAppointmentRequests(requestCurrentPage)
                })
            })
        }

        function loadAppointmentRequests(page) {
            if (!requestTableBody || typeof apiFetch !== 'function') return
            page = page || 1
            requestCurrentPage = page
            setRequestRefreshing(true)
            requestTableBody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-[0.78rem] text-slate-400">Loading appointment requests…</td></tr>'
            apiFetch("{{ url('/api/appointments') }}?per_page=10&appointment_type=scheduled&status=pending&order=oldest&page=" + encodeURIComponent(page), { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok) {
                        requestTableBody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-[0.78rem] text-slate-400">Failed to load appointment requests.</td></tr>'
                        if (requestMeta) requestMeta.textContent = 'Unable to load appointment requests.'
                        if (requestPagination) requestPagination.innerHTML = ''
                        return
                    }
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    requestLastPage = result.data && result.data.last_page ? parseInt(result.data.last_page, 10) : 1
                    requestTotal = result.data && result.data.total != null ? parseInt(result.data.total, 10) : raw.length
                    requestCurrentPage = result.data && result.data.current_page ? parseInt(result.data.current_page, 10) : page
                    requestAppointmentsById = {}
                    raw.forEach(function (a) {
                        if (!a) return
                        if (a.appointment_id != null) requestAppointmentsById[String(a.appointment_id)] = a
                        if (a.id != null) requestAppointmentsById[String(a.id)] = a
                    })
                    renderRequestAppointments(raw)
                    // ── PATCH E (request meta) ──
                    if (requestMeta) requestMeta.textContent = requestTotal > 0
                        ? 'Showing ' + (((requestCurrentPage - 1) * 10) + 1) + '–' + Math.min(requestCurrentPage * 10, requestTotal) + ' of ' + requestTotal + ' open requests'
                        : 'No open requests'
                })
                .catch(function () {
                    requestTableBody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-[0.78rem] text-slate-400">Network error while loading appointment requests.</td></tr>'
                    if (requestPagination) requestPagination.innerHTML = ''
                })
                .finally(function () {
                    setRequestRefreshing(false)
                })
        }

        function setRequestRefreshing(isRefreshing) {
            if (requestRefreshBtn) requestRefreshBtn.disabled = !!isRefreshing
            if (requestRefreshLabel) requestRefreshLabel.textContent = isRefreshing ? 'Refreshing…' : 'Refresh'
        }

        if (requestRefreshBtn) {
            requestRefreshBtn.addEventListener('click', function () {
                loadAppointmentRequests(requestCurrentPage || 1)
            })
        }

        if (manageServiceSearch) {
            manageServiceSearch.addEventListener('focus', function () {
                loadManageServices()
                renderManageServiceResults()
            })
            manageServiceSearch.addEventListener('input', function () {
                if (manageServiceId && manageServiceId.value) {
                    var picked = manageServices.find(function (s) { return String(s.service_id) === String(manageServiceId.value) }) || null
                    var pickedName = picked && picked.service_name ? String(picked.service_name) : ''
                    if (normalizeText(manageServiceSearch.value) !== normalizeText(pickedName)) {
                        setManageServiceSelection(null)
                        manageCurrentPage = 1
                        loadManageAppointments()
                    }
                }
                loadManageServices()
                renderManageServiceResults()
            })
        }

        if (manageServiceResults) {
            manageServiceResults.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-service-id]') : null
                if (!btn) return
                var id = btn.getAttribute('data-service-id')
                var picked = manageServices.find(function (s) { return String(s.service_id) === String(id) }) || null
                setManageServiceSelection(picked)
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        if (manageSearchInput) {
            manageSearchInput.addEventListener('input', function () {
                if (manageSearchTimer) clearTimeout(manageSearchTimer)
                manageSearchTimer = setTimeout(function () {
                    manageCurrentPage = 1
                    loadManageAppointments()
                }, 250)
            })
        }

        if (manageSortSelect) {
            manageSortSelect.addEventListener('change', function () {
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }
        if (manageStatusSelect) {
            manageStatusSelect.addEventListener('change', function () {
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        if (manageRefreshBtn) {
            manageRefreshBtn.addEventListener('click', function () {
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }
        if (manageTodayOnlyBtn) {
            updateManageTodayButton()
            manageTodayOnlyBtn.addEventListener('click', function () {
                manageShowTodayOnly = !manageShowTodayOnly
                if (!manageShowTodayOnly && manageFilterDate) {
                    manageFilterDate = ''
                    if (manageDateHeader) {
                        manageDateHeader.textContent = ''
                        manageDateHeader.style.display = 'none'
                    }
                    if (manageClearFilterBtn) manageClearFilterBtn.style.display = 'none'
                }
                if (manageDateFromEl) manageDateFromEl.value = ''
                if (manageDateToEl) manageDateToEl.value = ''
                updateManageTodayButton()
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        var manageCalendarToggle = document.getElementById('receptionManageCalendarToggle')
        var manageCalendarToggleText = document.getElementById('receptionManageCalendarToggleText')
        var manageTableArea = document.getElementById('receptionManageTableArea')
        var manageCalendarArea = document.getElementById('receptionManageCalendarArea')
        var manageShowCalendar = true
        if (manageCalendarToggle && manageTableArea && manageCalendarArea) {
            manageCalendarToggle.addEventListener('click', function () {
                manageShowCalendar = !manageShowCalendar
                if (manageShowCalendar) {
                    manageTableArea.classList.add('hidden')
                    manageCalendarArea.classList.remove('hidden')
                    manageCalendarToggle.classList.add('bg-green-600', 'text-white', 'border-green-600')
                    manageCalendarToggle.classList.remove('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50', 'hover:border-slate-300')
                    if (manageCalendarToggleText) manageCalendarToggleText.textContent = 'Table view'
                    if (manageDateHeader) manageDateHeader.style.display = 'none'
                    if (manageClearFilterBtn) manageClearFilterBtn.style.display = 'none'
                    manageCalMonth = new Date()
                    manageCalMonth.setDate(1)
                    loadManageMonthAppointments()
                } else {
                    manageCalendarArea.classList.add('hidden')
                    manageTableArea.classList.remove('hidden')
                    manageCalendarToggle.classList.remove('bg-green-600', 'text-white', 'border-green-600')
                    manageCalendarToggle.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50', 'hover:border-slate-300')
                    if (manageCalendarToggleText) manageCalendarToggleText.textContent = 'Calendar view'
                    if (manageFilterDate && manageDateHeader && manageClearFilterBtn) {
                        manageDateHeader.style.display = ''
                        manageClearFilterBtn.style.display = ''
                    }
                }
            })
        }

        if (manageCalDatePrev) {
            manageCalDatePrev.addEventListener('click', function () {
                manageCalMonth.setMonth(manageCalMonth.getMonth() - 1)
                loadManageMonthAppointments()
            })
        }
        if (manageCalDateNext) {
            manageCalDateNext.addEventListener('click', function () {
                manageCalMonth.setMonth(manageCalMonth.getMonth() + 1)
                loadManageMonthAppointments()
            })
        }

        manageCalMonth = new Date()
        manageCalMonth.setDate(1)
        if (manageDateHeader) manageDateHeader.style.display = 'none'
        if (manageClearFilterBtn) manageClearFilterBtn.style.display = 'none'
        loadManageMonthAppointments()

        if (manageCalDateGrid) {
            manageCalDateGrid.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-date]') : null
                if (!btn || btn.disabled) return
                var dateIso = btn.getAttribute('data-date') || ''
                if (!dateIso) return
                manageFilterDate = dateIso
                if (manageDateFromEl) manageDateFromEl.value = ''
                if (manageDateToEl) manageDateToEl.value = ''
                manageCurrentPage = 1
                if (manageDateHeader) {
                    var d = new Date(dateIso + 'T00:00:00')
                    var formatted = d.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' })
                    manageDateHeader.textContent = 'Showing ' + formatted + ' Appointments'
                    manageDateHeader.style.display = ''
                }
                if (manageClearFilterBtn) manageClearFilterBtn.style.display = ''
                if (manageCalendarToggle && manageTableArea && manageCalendarArea) {
                    manageShowCalendar = false
                    manageCalendarArea.classList.add('hidden')
                    manageTableArea.classList.remove('hidden')
                    manageCalendarToggle.classList.remove('bg-green-600', 'text-white', 'border-green-600', 'hover:bg-slate-50', 'hover:border-slate-300')
                    manageCalendarToggle.classList.add('bg-white', 'text-slate-700', 'border-slate-200')
                    if (manageCalendarToggleText) manageCalendarToggleText.textContent = 'Calendar view'
                }
                loadManageAppointments()
            })
        }

        if (manageClearFilterBtn) {
            manageClearFilterBtn.addEventListener('click', function () {
                manageFilterDate = ''
                if (manageDateFromEl) manageDateFromEl.value = ''
                if (manageDateToEl) manageDateToEl.value = ''
                if (manageDateHeader) {
                    manageDateHeader.textContent = ''
                    manageDateHeader.style.display = 'none'
                }
                manageClearFilterBtn.style.display = 'none'
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        function manageDateRangeChanged() {
            manageFilterDate = ''
            if (manageDateHeader) {
                manageDateHeader.textContent = ''
                manageDateHeader.style.display = 'none'
            }
            if (manageClearFilterBtn) manageClearFilterBtn.style.display = ''
            manageCurrentPage = 1
            loadManageAppointments()
        }
        if (manageDateFromEl) manageDateFromEl.addEventListener('change', manageDateRangeChanged)
        if (manageDateToEl) manageDateToEl.addEventListener('change', manageDateRangeChanged)

        if (manageTableBody) {
            manageTableBody.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-action][data-id]') : null
                if (!btn) return
                var action = btn.getAttribute('data-action') || ''
                var id = parseInt(btn.getAttribute('data-id') || '0', 10)
                if (!id) return

                showManageError('')
                showManageSuccess('')
                setManageSubmitting(true)

                var url = "{{ url('/api/appointments') }}/" + encodeURIComponent(id)

                if (action === 'view') {
                    apiFetch(url, { method: 'GET' })
                        .then(function (response) { return readResponse(response) })
                        .then(function (result) {
                            if (!result.ok) {
                                var msg = (result.data && result.data.message) ? String(result.data.message) : 'Failed to fetch appointment.'
                                showManageError(msg)
                                return
                            }
                            showManageSuccess('Appointment details loaded.')
                            showManageResult(result.data)
                        })
                        .catch(function () {
                            showManageError('Network error while fetching appointment.')
                        })
                        .finally(function () {
                            setManageSubmitting(false)
                        })
                    return
                }

                var body = {}
                var confirmText = 'Apply this action?'
                if (action === 'check_in') {
                    var nowCheckIn = new Date()
                    body.check_in_time = formatLocalDateIso(nowCheckIn) + ' ' + nowCheckIn.toTimeString().slice(0, 8)
                    confirmText = 'Mark this appointment as checked-in now?'
                } else if (action === 'cancel') {
                    body.status = 'cancelled'
                    confirmText = 'Cancel this appointment?'
                } else {
                    setManageSubmitting(false)
                    return
                }

                confirmAction(confirmText)
                    .then(function (confirmed) {
                        if (!confirmed) return
                        return apiFetch(url, {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(body)
                        })
                            .then(function (response) { return readResponse(response) })
                            .then(function (result) {
                                if (!result.ok) {
                                    var msg = (result.data && result.data.message) ? String(result.data.message) : 'Failed to update appointment.'
                                    showManageError(msg)
                                    return
                                }
                                showManageSuccess('Appointment has been updated.')
                                showManageResult(result.data)
                                applyManageRowUpdate(result.data)
                                loadManageAppointments()
                            })
                    })
                    .catch(function () {
                        showManageError('Network error while updating appointment.')
                    })
                    .finally(function () {
                        setManageSubmitting(false)
                    })
            })
        }

        if (manageTableBody) {
            manageTableBody.addEventListener('click', function (e) {
                var rescheduleBtn = e.target.closest('.manage-reschedule-btn')
                if (rescheduleBtn) {
                    openManageReschedule(
                        rescheduleBtn.getAttribute('data-appointment-id'),
                        rescheduleBtn.getAttribute('data-patient-id'),
                        rescheduleBtn.getAttribute('data-patient-name')
                    )
                    return
                }
                var btn = e.target.closest('.manage-see-history-btn')
                if (btn) {
                    var pid = btn.getAttribute('data-patient-id')
                    var pname = btn.getAttribute('data-patient-name')
                    if (pid) openManageHistoryModal(pid, pname)
                }
            })
        }

        if (manageHistOverlay) {
            manageHistOverlay.addEventListener('click', function (e) {
                if (e.target === manageHistOverlay) closeManageHistoryModal()
            })
        }
        if (manageHistClose) {
            manageHistClose.addEventListener('click', closeManageHistoryModal)
        }

        if (manageHistDateFrom) manageHistDateFrom.addEventListener('change', renderManagePatientHistory)
        if (manageHistDateTo) manageHistDateTo.addEventListener('change', renderManagePatientHistory)
        if (manageHistStatus) manageHistStatus.addEventListener('change', renderManagePatientHistory)
        if (manageHistType) manageHistType.addEventListener('change', renderManagePatientHistory)

        if (manageHistBody) {
            manageHistBody.addEventListener('click', function (e) {
                var item = e.target.closest('.manage-hist-item-btn')
                if (item) {
                    var aid = item.getAttribute('data-appointment-id')
                    var appt = manageHistoryAppointments.find(function (a) {
                        return String(a.id || a.appointment_id || '') === aid
                    })
                    if (appt) {
                        var allItems = manageHistBody.querySelectorAll('.manage-hist-item-btn')
                        allItems.forEach(function (el) { el.classList.remove('border-green-400', 'bg-green-50') })
                        item.classList.add('border-green-400', 'bg-green-50')
                        renderManageApptDetail(appt)
                    }
                }
            })
        }

        if (manageHistUpdateBtn) {
            manageHistUpdateBtn.addEventListener('click', function () {
                var aid = manageHistUpdateBtn.getAttribute('data-appointment-id')
                var newStatus = manageHistStatusSelect ? manageHistStatusSelect.value : ''
                if (aid && newStatus) updateManageApptStatus(aid, newStatus)
            })
        }

        if (bindPerRender('clickBound3', 'click', function (e) {
            if (!manageServiceResults || !manageServiceSearch) return
            if (manageServiceSearch.contains(e.target) || manageServiceResults.contains(e.target)) return
            manageServiceResults.classList.add('hidden')
        }))

        var recBookDocPickerOverlay = document.getElementById('receptionBookDocPickerOverlay')
        var recBookDocPickerBody = document.getElementById('receptionBookDocPickerBody')
        var recBookDocPickerClose = document.getElementById('receptionBookDocPickerClose')
        var recBookPendingDoctorId = null
        var recBookPendingAppointmentId = null
        var recBookCurrentDoctor = null
        var recBookPendingDoctorChanged = false

        var recBookSelectedDate = null
        var recBookSelectedTime = null
        var recBookDocPickerSubtitle = document.getElementById('recBookPickerSubtitle')
        var recBookSlotPicker = document.getElementById('recBookSlotPicker')
        var recBookDateOptions = document.getElementById('recBookDateOptions')
        var recBookTimeOptions = document.getElementById('recBookTimeOptions')
        var recBookConfirmSlotBtn = document.getElementById('recBookConfirmSlotBtn')
        var recBookToggleDoctor = document.getElementById('recBookToggleDoctor')
        var recBookToggleDoctorCaret = document.getElementById('recBookToggleDoctorCaret')
        var recBookCurrentDoctorLabel = document.getElementById('recBookCurrentDoctorLabel')
        var recBookDoctorListWrap = document.getElementById('recBookDoctorListWrap')

        var manageHistChangePanel = document.getElementById('manageHistChangePanel')
        var manageHistListSection = document.getElementById('manageHistListSection')
        var manageHistChangeBack = document.getElementById('manageHistChangeBack')
        var manageHistChangeRefreshBtn = document.getElementById('manageHistChangeRefreshBtn')
        var manageHistChangeDoctor = document.getElementById('manageHistChangeDoctor')
        var manageHistChangeCalPrev = document.getElementById('manageHistChangeCalPrev')
        var manageHistChangeCalNext = document.getElementById('manageHistChangeCalNext')
        var manageHistChangeCalMonth = document.getElementById('manageHistChangeCalMonth')
        var manageHistChangeCalGrid = document.getElementById('manageHistChangeCalGrid')
        var manageHistChangeTimeBody = document.getElementById('manageHistChangeTimeBody')
        var manageHistChangeConfirmBtn = document.getElementById('manageHistChangeConfirmBtn')
        var manageHistChangeNotice = document.getElementById('manageHistChangeNotice')

        function createSchedulePicker(ctx) {
            return mhoSchedule.create(ctx)
        }

        var reschedulePicker = createSchedulePicker({
            doctorSelect: manageHistChangeDoctor,
            notice: manageHistChangeNotice,
            calGrid: manageHistChangeCalGrid,
            calMonth: manageHistChangeCalMonth,
            calPrev: manageHistChangeCalPrev,
            calNext: manageHistChangeCalNext,
            timeBody: manageHistChangeTimeBody,
            confirmBtn: manageHistChangeConfirmBtn,
            doctors: function () { return doctors },
            state: { calDate: new Date(), monthAppts: {}, selectedDate: null, selectedTime: null }
        })

        function recBookStartReschedule(appointmentId, currentDoctorId) {
            if (!appointmentId) return
            recBookPendingAppointmentId = appointmentId
            recBookCurrentDoctor = null
            recBookPendingDoctorChanged = false
            recBookPendingDoctorId = currentDoctorId || ''

            if (manageHistListSection) manageHistListSection.classList.add('hidden')
            if (manageHistChangePanel) manageHistChangePanel.classList.remove('hidden')

            reschedulePicker.reset()

            var openReschedulePanel = function () {
                var currentDoctor = mhoSchedule.doctorById(doctors, currentDoctorId)
                recBookCurrentDoctor = currentDoctor
                reschedulePicker.renderDoctorDropdown(doctors, currentDoctorId, currentDoctor ? currentDoctor.designation : '')
                reschedulePicker.renderCalendar()
                reschedulePicker.loadMonth()
            }

            if (typeof ensureBookDoctorsLoaded === 'function') {
                ensureBookDoctorsLoaded().then(openReschedulePanel).catch(openReschedulePanel)
            } else {
                openReschedulePanel()
            }
        }

        if (bindPerRender('clickBound4', 'click', function (e) {
                var btn = e.target.closest('.rec-book-change-appt')
                if (!btn) return
                recBookStartReschedule(btn.getAttribute('data-appointment-id'), btn.getAttribute('data-doctor-id') || '')
        }))

        if (manageHistChangeBack) {
            manageHistChangeBack.addEventListener('click', function () {
                if (manageHistChangePanel) manageHistChangePanel.classList.add('hidden')
                if (manageHistListSection) manageHistListSection.classList.remove('hidden')
            })
        }

        if (manageHistChangeRefreshBtn) {
            manageHistChangeRefreshBtn.addEventListener('click', function () {
                reschedulePicker.state.selectedDate = null
                reschedulePicker.state.selectedTime = null
                if (manageHistChangeConfirmBtn) manageHistChangeConfirmBtn.disabled = true
                if (manageHistChangeTimeBody) manageHistChangeTimeBody.innerHTML = '<div class="text-center text-[0.72rem] text-slate-400 py-4">Select a date to view time slots.</div>'
                reschedulePicker.renderCalendar()
                reschedulePicker.loadMonth()
            })
        }

        if (manageHistChangeDoctor) {
            manageHistChangeDoctor.addEventListener('change', function () {
                reschedulePicker.state.selectedDate = null
                reschedulePicker.state.selectedTime = null
                if (manageHistChangeConfirmBtn) manageHistChangeConfirmBtn.disabled = true
                if (manageHistChangeTimeBody) manageHistChangeTimeBody.innerHTML = '<div class="text-center text-[0.72rem] text-slate-400 py-4">Select a date to view time slots.</div>'
                reschedulePicker.renderCalendar()
                reschedulePicker.loadMonth()
            })
        }

        if (manageHistChangeCalPrev) {
            manageHistChangeCalPrev.addEventListener('click', function () {
                reschedulePicker.state.calDate.setMonth(reschedulePicker.state.calDate.getMonth() - 1)
                reschedulePicker.loadMonth()
            })
        }
        if (manageHistChangeCalNext) {
            manageHistChangeCalNext.addEventListener('click', function () {
                reschedulePicker.state.calDate.setMonth(reschedulePicker.state.calDate.getMonth() + 1)
                reschedulePicker.loadMonth()
            })
        }

        if (manageHistChangeCalGrid) {
            manageHistChangeCalGrid.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-date]') : null
                if (!btn || btn.disabled) return
                reschedulePicker.chooseDate(btn.getAttribute('data-date') || '')
            })
        }

        if (manageHistChangeTimeBody) {
            manageHistChangeTimeBody.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-time]') : null
                if (!btn || btn.disabled) return
                var timeStr = btn.getAttribute('data-time') || ''
                if (!timeStr) return
                reschedulePicker.selectTimeSlot(timeStr)
            })
        }

        if (manageHistChangeConfirmBtn) {
            manageHistChangeConfirmBtn.addEventListener('click', function () {
                var appointmentId = recBookPendingAppointmentId
                var doctorId = manageHistChangeDoctor ? manageHistChangeDoctor.value : ''
                var dateIso = reschedulePicker.state.selectedDate
                var timeStr = reschedulePicker.state.selectedTime
                if (!appointmentId || !doctorId || !dateIso || !timeStr) return
                manageHistChangeConfirmBtn.disabled = true
                manageHistChangeConfirmBtn.textContent = 'Updating…'

                apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(appointmentId), {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        doctor_id: doctorId,
                        appointment_datetime: dateIso + ' ' + timeStr + ':00'
                    })
                })
                .then(function (r) { return readResponse(r) })
                .then(function (result) {
                    if (result.ok) {
                        manageHistChangeConfirmBtn.textContent = 'Updated ✓'
                        if (manageHistChangeBack) manageHistChangeBack.click()
                        loadManageAppointments()
                        setTimeout(function () {
                            manageHistChangeConfirmBtn.textContent = 'Confirm Reschedule'
                            manageHistChangeConfirmBtn.disabled = false
                        }, 1500)
                    } else {
                        manageHistChangeConfirmBtn.textContent = 'Failed - ' + (result.data && result.data.message ? result.data.message : 'Error')
                        setTimeout(function () {
                            manageHistChangeConfirmBtn.textContent = 'Confirm Reschedule'
                            manageHistChangeConfirmBtn.disabled = false
                        }, 3000)
                    }
                })
                .catch(function () {
                    manageHistChangeConfirmBtn.textContent = 'Error - try again'
                    setTimeout(function () {
                        manageHistChangeConfirmBtn.textContent = 'Confirm Reschedule'
                        manageHistChangeConfirmBtn.disabled = false
                    }, 3000)
                })
            })
        }

        var reqReviewOverlay = document.getElementById('reqReviewOverlay')
        var reqReviewClose = document.getElementById('reqReviewClose')
        var reqReviewSubtitle = document.getElementById('reqReviewSubtitle')
        var reqReviewDetailBody = document.getElementById('reqReviewDetailBody')
        var reqReviewDoctor = document.getElementById('reqReviewDoctor')
        var reqReviewNotice = document.getElementById('reqReviewNotice')
        var reqReviewCalPrev = document.getElementById('reqReviewCalPrev')
        var reqReviewCalMonth = document.getElementById('reqReviewCalMonth')
        var reqReviewCalNext = document.getElementById('reqReviewCalNext')
        var reqReviewCalGrid = document.getElementById('reqReviewCalGrid')
        var reqReviewTimeBody = document.getElementById('reqReviewTimeBody')
        var reqReviewCancel = document.getElementById('reqReviewCancel')
        var reqReviewApprove = document.getElementById('reqReviewApprove')
        var reqReviewLeftPanel = document.getElementById('reqReviewLeftPanel')
        var reqReviewAssignHeader = document.getElementById('reqReviewAssignHeader')
        var reqReviewDoctorRow = document.getElementById('reqReviewDoctorRow')
        var reqReviewPickerBody = document.getElementById('reqReviewPickerBody')
        var reqReviewRefreshBtn = document.getElementById('reqReviewRefreshBtn')
        var reqReviewAssignLoading = document.getElementById('reqReviewAssignLoading')
        var reqReviewAppointment = null

        var reqReviewPicker = createSchedulePicker({
            doctorSelect: reqReviewDoctor,
            notice: reqReviewNotice,
            calGrid: reqReviewCalGrid,
            calMonth: reqReviewCalMonth,
            calPrev: reqReviewCalPrev,
            calNext: reqReviewCalNext,
            timeBody: reqReviewTimeBody,
            confirmBtn: reqReviewApprove,
            doctors: function () { return doctors },
            state: { calDate: new Date(), monthAppts: {}, selectedDate: null, selectedTime: null }
        })

        function requestServiceDept(appt) {
            var list = appt && Array.isArray(appt.services) ? appt.services : []
            if (!list.length) return ''
            var svc = list[0] || {}
            var dept = String(svc.service_dept != null ? svc.service_dept : '').trim()
            if (!dept) dept = String(svc.service_category != null ? svc.service_category : '').trim()
            return dept
        }

        function renderRequestDetail(appt) {
            if (!reqReviewDetailBody) return
            if (!appt) {
                reqReviewDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No request selected.</div>'
                return
            }
            var patient = appt.patient || {}
            var patientName = personName(patient, patient.email ? String(patient.email) : 'N/A')
            var contact = patient.contact_number ? String(patient.contact_number) : '-'
            var when = localDateTimeParts(appt.appointment_datetime ? String(appt.appointment_datetime) : '')
            var requestedDate = when && when.date ? friendlyDateLabelFromIso(when.date) : '-'
            var services = Array.isArray(appt.services) ? appt.services : []
            var serviceRows = services.length ? services.map(function (s) {
                var sn = String(s && s.service_name ? s.service_name : '').trim()
                var sd = String(s && s.description ? s.description : '').trim()
                var parts = [sn]
                if (sd) parts.push(sd)
                return '<div class="text-[0.7rem] text-slate-800">' + escapeHtml(parts.join(' - ')) + '</div>'
            }).join('') : '<div class="text-[0.72rem] text-slate-400">-</div>'
            var reason = appt.reason_for_visit ? escapeHtml(appt.reason_for_visit) : '<span class="text-slate-400">-</span>'
            var submittedAt = appt.created_at ? mhoFormatDateTime(localDateTimeText(appt.created_at)) : '-'
            var cancelBanner = isCancellationRequest(appt)
                ? '<div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-[0.72rem] leading-snug text-rose-700">' +
                        '<span class="font-semibold">Cancellation requested.</span> ' +
                        'This patient asked to cancel the appointment below. Approving cancels the booking; keeping it restores the appointment to confirmed.' +
                    '</div>'
                : ''

            reqReviewDetailBody.innerHTML =
                '<div class="space-y-3">' +
                    cancelBanner +
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Patient</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[0.78rem]">' +
                            '<div class="text-slate-500">Name</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patientName) + '</div>' +
                            '<div class="text-slate-500">Contact Number</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(contact) + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="{{ $infoCard }}">' +
                        '<div class="{{ $infoLabel }} mb-2">Request</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[0.78rem]">' +
                            '<div class="text-slate-500">Requested Date</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(requestedDate) + '</div>' +
                            '<div class="text-slate-500">Service(s)</div>' +
                            '<div class="text-slate-800">' + serviceRows + '</div>' +
                            '<div class="text-slate-500">Reason for Visit</div>' +
                            '<div class="text-slate-800">' + reason + '</div>' +
                            '<div class="text-slate-500">Submitted</div>' +
                            '<div class="text-slate-800">' + escapeHtml(submittedAt) + '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
        }

        function setRequestReviewMode(isCancellation) {
            if (reqReviewAssignHeader) reqReviewAssignHeader.classList.toggle('hidden', isCancellation)
            if (reqReviewDoctorRow) reqReviewDoctorRow.classList.toggle('hidden', isCancellation)
            if (reqReviewPickerBody) reqReviewPickerBody.classList.toggle('hidden', isCancellation)
            if (reqReviewLeftPanel) {
                reqReviewLeftPanel.classList.toggle('w-1/2', !isCancellation)
                reqReviewLeftPanel.classList.toggle('w-full', isCancellation)
                reqReviewLeftPanel.classList.toggle('border-r', !isCancellation)
            }
            if (reqReviewCancel) reqReviewCancel.textContent = isCancellation ? 'Keep appointment' : 'Cancel'
            if (reqReviewApprove) {
                reqReviewApprove.textContent = isCancellation ? 'Cancel Appointment' : 'Approve Appointment'
                reqReviewApprove.disabled = !isCancellation
            }
        }

        function resolveCancellationRequest(nextStatus) {
            var apptId = reqReviewAppointment ? (reqReviewAppointment.id || reqReviewAppointment.appointment_id) : ''
            if (!apptId || typeof apiFetch !== 'function') return
            var isCancelling = nextStatus === 'cancelled'
            if (reqReviewApprove) {
                reqReviewApprove.disabled = true
                reqReviewApprove.textContent = isCancelling ? 'Cancelling…' : 'Keeping…'
            }
            var restoreButtons = function () {
                if (reqReviewApprove) {
                    reqReviewApprove.disabled = false
                    reqReviewApprove.textContent = isCancelling ? 'Cancel Appointment' : 'Approve Appointment'
                }
            }
            apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(apptId), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: nextStatus })
            })
            .then(function (response) { return readResponse(response) })
            .then(function (result) {
                if (!result.ok) {
                    restoreButtons()
                    var msg = (result.data && result.data.message) ? result.data.message : 'Failed to update the cancellation request.'
                    if (typeof showToast === 'function') showToast(msg, 'error')
                    return
                }
                if (typeof showToast === 'function') {
                    showToast(isCancelling ? 'Appointment cancelled.' : 'Appointment kept as confirmed.', 'success')
                }
                closeRequestReview()
                loadAppointmentRequests(1)
                if (typeof loadManageAppointments === 'function') loadManageAppointments()
            })
            .catch(function () {
                restoreButtons()
                if (typeof showToast === 'function') showToast('Network error while updating the cancellation request.', 'error')
            })
        }

        function closeRequestReview() {
            if (reqReviewOverlay) {
                reqReviewOverlay.classList.add('hidden')
                reqReviewOverlay.classList.remove('flex')
            }
            setReviewAssignLoading(false)
            reqReviewAppointment = null
            setRequestReviewMode(false)
        }

        function populateRequestReview(appt) {
            reqReviewAppointment = appt || null
            var isCancellation = isCancellationRequest(appt)
            renderRequestDetail(appt)
            if (reqReviewSubtitle) {
                reqReviewSubtitle.textContent = isCancellation
                    ? 'Approve or decline the patient\'s cancellation request.'
                    : 'Review the request, then assign a doctor and schedule.'
            }
            reqReviewPicker.reset()
            setRequestReviewMode(isCancellation)
            if (isCancellation) return
            var dept = requestServiceDept(appt)
            var openPanel = function () {
                reqReviewPicker.renderDoctorDropdown(doctors, '', dept)
                reqReviewPicker.renderCalendar()
                reqReviewPicker.loadMonth()
            }
            if (typeof ensureBookDoctorsLoaded === 'function') {
                ensureBookDoctorsLoaded().then(openPanel).catch(openPanel)
            } else {
                openPanel()
            }
        }

        function setReviewAssignLoading(isLoading) {
            if (reqReviewAssignLoading) reqReviewAssignLoading.classList.toggle('hidden', !isLoading)
            if (reqReviewRefreshBtn) reqReviewRefreshBtn.disabled = !!isLoading
        }

        function refreshRequestReviewPicker() {
            if (!reqReviewAppointment || isCancellationRequest(reqReviewAppointment)) return
            var appt = reqReviewAppointment
            var dept = requestServiceDept(appt)
            setReviewAssignLoading(true)
            reqReviewPicker.reset()

            var render = function () {
                if (reqReviewAppointment !== appt) return Promise.resolve()
                reqReviewPicker.renderDoctorDropdown(doctors, '', dept)
                reqReviewPicker.renderCalendar()
                return reqReviewPicker.loadMonth()
            }
            var finish = function () { setReviewAssignLoading(false) }

            var load = (typeof ensureBookDoctorsLoaded === 'function')
                ? ensureBookDoctorsLoaded(true)
                : Promise.resolve(null)

            Promise.resolve(load).then(render, render).then(finish, finish)
        }

        if (reqReviewRefreshBtn) {
            reqReviewRefreshBtn.addEventListener('click', refreshRequestReviewPicker)
        }

        function openRequestReview(appointmentId) {
            if (!appointmentId) return
            if (reqReviewOverlay) {
                reqReviewOverlay.classList.remove('hidden')
                reqReviewOverlay.classList.add('flex')
            }
            if (reqReviewDetailBody) reqReviewDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading request…</div>'
            if (reqReviewSubtitle) reqReviewSubtitle.textContent = 'Loading request…'
            reqReviewPicker.reset()
            var cached = requestAppointmentsById[String(appointmentId)] || null
            if (cached) {
                populateRequestReview(cached)
                return
            }
            if (typeof apiFetch !== 'function') {
                renderRequestDetail(null)
                return
            }
            apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(appointmentId), { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        if (reqReviewSubtitle) reqReviewSubtitle.textContent = 'Request unavailable.'
                        renderRequestDetail(null)
                        return
                    }
                    populateRequestReview(result.data)
                })
                .catch(function () {
                    if (reqReviewSubtitle) reqReviewSubtitle.textContent = 'Request unavailable.'
                    renderRequestDetail(null)
                })
        }

        function approveRequestReview() {
            if (reqReviewAppointment && isCancellationRequest(reqReviewAppointment)) {
                resolveCancellationRequest('cancelled')
                return
            }
            var apptId = reqReviewAppointment ? (reqReviewAppointment.id || reqReviewAppointment.appointment_id) : ''
            var doctorId = reqReviewDoctor ? reqReviewDoctor.value : ''
            var dateIso = reqReviewPicker.state.selectedDate
            var timeStr = reqReviewPicker.state.selectedTime
            if (!apptId || !doctorId || !dateIso || !timeStr || typeof apiFetch !== 'function') return
            if (reqReviewApprove) {
                reqReviewApprove.disabled = true
                reqReviewApprove.textContent = 'Approving…'
            }
            apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(apptId), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    doctor_id: doctorId,
                    appointment_datetime: dateIso + ' ' + timeStr + ':00',
                    status: 'confirmed'
                })
            })
            .then(function (response) { return readResponse(response) })
            .then(function (result) {
                if (!result.ok) {
                    if (reqReviewApprove) {
                        reqReviewApprove.disabled = false
                        reqReviewApprove.textContent = 'Approve Appointment'
                    }
                    var msg = (result.data && result.data.message) ? result.data.message : 'Failed to approve appointment request.'
                    if (typeof showToast === 'function') showToast(msg, 'error')
                    return
                }
                if (typeof showToast === 'function') showToast('Appointment request approved.', 'success')
                closeRequestReview()
                loadAppointmentRequests(1)
                if (typeof loadManageAppointments === 'function') loadManageAppointments()
            })
            .catch(function () {
                if (reqReviewApprove) {
                    reqReviewApprove.disabled = false
                    reqReviewApprove.textContent = 'Approve Appointment'
                }
                if (typeof showToast === 'function') showToast('Network error while approving appointment request.', 'error')
            })
        }

        if (bindPerRender('clickBoundReview', 'click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('.request-review-btn') : null
                if (!btn) return
                var appointmentId = btn.getAttribute('data-appointment-id')
                if (!appointmentId) return
                openRequestReview(appointmentId)
        }))

        if (reqReviewClose) reqReviewClose.addEventListener('click', closeRequestReview)
        if (reqReviewCancel) {
            reqReviewCancel.addEventListener('click', function () {
                if (reqReviewAppointment && isCancellationRequest(reqReviewAppointment)) {
                    resolveCancellationRequest('confirmed')
                    return
                }
                closeRequestReview()
            })
        }
        if (reqReviewOverlay) {
            reqReviewOverlay.addEventListener('click', function (e) {
                if (e.target === reqReviewOverlay) closeRequestReview()
            })
        }
        if (reqReviewDoctor) {
            reqReviewDoctor.addEventListener('change', function () {
                reqReviewPicker.state.selectedDate = null
                reqReviewPicker.state.selectedTime = null
                if (reqReviewApprove) reqReviewApprove.disabled = true
                if (reqReviewTimeBody) reqReviewTimeBody.innerHTML = '<div class="text-center text-[0.72rem] text-slate-400 py-4">Select a date to view time slots.</div>'
                reqReviewPicker.renderCalendar()
                reqReviewPicker.loadMonth()
            })
        }
        if (reqReviewCalPrev) {
            reqReviewCalPrev.addEventListener('click', function () {
                reqReviewPicker.state.calDate.setMonth(reqReviewPicker.state.calDate.getMonth() - 1)
                reqReviewPicker.loadMonth()
            })
        }
        if (reqReviewCalNext) {
            reqReviewCalNext.addEventListener('click', function () {
                reqReviewPicker.state.calDate.setMonth(reqReviewPicker.state.calDate.getMonth() + 1)
                reqReviewPicker.loadMonth()
            })
        }
        if (reqReviewCalGrid) {
            reqReviewCalGrid.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-date]') : null
                if (!btn || btn.disabled) return
                reqReviewPicker.chooseDate(btn.getAttribute('data-date') || '')
            })
        }
        if (reqReviewTimeBody) {
            reqReviewTimeBody.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-time]') : null
                if (!btn || btn.disabled) return
                var timeStr = btn.getAttribute('data-time') || ''
                if (!timeStr) return
                reqReviewPicker.selectTimeSlot(timeStr)
            })
        }
        if (reqReviewApprove) reqReviewApprove.addEventListener('click', approveRequestReview)
        if (bindPerRender('keydownBoundReview', 'keydown', function (e) {
                if (e.key === 'Escape' && reqReviewOverlay && !reqReviewOverlay.classList.contains('hidden')) {
                    closeRequestReview()
                }
        }))

        if (recBookToggleDoctor) {
            recBookToggleDoctor.addEventListener('click', function () {
                if (!recBookDoctorListWrap) return
                var isHidden = recBookDoctorListWrap.classList.contains('hidden')
                if (isHidden) {
                    recBookDoctorListWrap.classList.remove('hidden')
                    if (recBookToggleDoctorCaret) recBookToggleDoctorCaret.textContent = '\u25B2'
                    recBookRenderDoctorList()
                } else {
                    recBookDoctorListWrap.classList.add('hidden')
                    if (recBookToggleDoctorCaret) recBookToggleDoctorCaret.textContent = '\u25BC'
                    recBookPendingDoctorChanged = false
                    recBookPendingDoctorId = recBookCurrentDoctor ? String(recBookCurrentDoctor.user_id) : recBookPendingDoctorId
                    recBookSelectedDate = null
                    recBookSelectedTime = null
                    recBookRenderDateOptions()
                    if (recBookTimeOptions) recBookTimeOptions.innerHTML = ''
                    if (recBookConfirmSlotBtn) recBookConfirmSlotBtn.disabled = true
                }
            })
        }

        function recBookRenderDoctorList() {
            if (!recBookDocPickerBody || !recBookCurrentDoctor) return
            if (typeof doctors === 'undefined' || !Array.isArray(doctors) || !doctors.length) {
                recBookDocPickerBody.innerHTML = '<div class="text-[0.78rem] text-slate-400">Loading doctors...</div>'
                if (typeof ensureBookDoctorsLoaded === 'function') {
                    ensureBookDoctorsLoaded().then(function () { recBookRenderDoctorList() })
                }
                return
            }
            var currentDoctorId = String(recBookCurrentDoctor.user_id)
            var allDoctors = doctors.filter(function (d) {
                    var spec = String(d.designation || '').trim().toLowerCase()
                    var allowedSpecs = ['general surgeon', 'obstetrician-gynecologist', 'obstetrician - gynecologist', 'internal medicine']
                    if (allowedSpecs.indexOf(spec) === -1) return false
                    var schedules = Array.isArray(d.doctor_schedules) ? d.doctor_schedules : []
                    return schedules.length > 0
                })
            if (!allDoctors.length) {
                recBookDocPickerBody.innerHTML = '<div class="text-[0.78rem] text-slate-400">No doctors available.</div>'
            } else {
                recBookDocPickerBody.innerHTML = allDoctors.map(function (d) {
                    var isCurrent = String(d.user_id) === currentDoctorId
                    return '<button type="button" data-doc-id="' + escapeHtml(String(d.user_id)) + '"' +
                        (isCurrent ? ' disabled' : '') +
                        ' class="rec-book-pick-doctor w-full text-left px-3 py-2.5 rounded-xl border ' +
                        (isCurrent ? 'border-green-300 bg-green-50 text-green-800 cursor-not-allowed opacity-60' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300') +
                        '">' +
                        '<div class="font-semibold text-[0.78rem]">' + escapeHtml(doctorDisplayName(d)) + '</div>' +
                        '<div class="text-[0.68rem] text-slate-400">' + escapeHtml(doctorScheduleSummary(d)) + '</div>' +
                        (isCurrent ? '<div class="text-[0.65rem] text-green-600 mt-0.5">Currently assigned</div>' : '') +
                    '</button>'
                }).join('')
            }
        }

        if (bindPerRender('clickBound5', 'click', function (e) {
            var opt = e.target.closest('.rec-book-pick-doctor')
            if (!opt || opt.disabled) return
            var newDocId = opt.getAttribute('data-doc-id')
            if (!recBookPendingAppointmentId || !newDocId) return
            recBookPendingDoctorId = newDocId
            recBookSelectedDate = null
            recBookSelectedTime = null
            recBookPendingDoctorChanged = true

            var newDoctor = null
            if (typeof doctors !== 'undefined' && Array.isArray(doctors)) {
                for (var _di = 0; _di < doctors.length; _di++) {
                    if (String(doctors[_di].user_id) === String(newDocId)) {
                        newDoctor = doctors[_di]
                        break
                    }
                }
            }

            if (recBookCurrentDoctorLabel && newDoctor) {
                recBookCurrentDoctorLabel.textContent = 'Selected: ' + doctorDisplayName(newDoctor)
            }

            recBookRenderDateOptions(newDoctor)
            if (recBookTimeOptions) recBookTimeOptions.innerHTML = ''
            if (recBookConfirmSlotBtn) recBookConfirmSlotBtn.disabled = true
        }))

        function recBookRenderDateOptions(doctorObj) {
            if (!recBookDateOptions) return
            var activeDoctor = doctorObj || recBookCurrentDoctor
            if (!activeDoctor) {
                recBookDateOptions.innerHTML = '<span class="text-[0.72rem] text-slate-400">No schedule available.</span>'
                return
            }
            var schedules = Array.isArray(activeDoctor.doctor_schedules) ? activeDoctor.doctor_schedules : []
            if (!schedules.length) {
                recBookDateOptions.innerHTML = '<span class="text-[0.72rem] text-slate-400">No schedule available.</span>'
                return
            }
            var dayNames = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']
            var availableDays = {}
            schedules.forEach(function (s) {
                var dayNorm = normalizeDayKey(s.day_of_week)
                availableDays[dayNorm] = { start_time: s.start_time || '08:00', end_time: s.end_time || '17:00', schedule: s }
            })
            var html = ''
            var today = new Date()
            for (var d = 0; d < 14; d++) {
                var dateObj = new Date(today)
                dateObj.setDate(today.getDate() + d)
                var dateStr = dateObj.toISOString().split('T')[0]
                var dayIdx = dateObj.getDay()
                var dayName = dayNames[dayIdx]
                if (!availableDays[dayName]) continue
                var label = d === 0 ? 'Today' : (d === 1 ? 'Tomorrow' : dateStr)
                html += '<button type="button" class="rec-book-date-opt flex-shrink-0 px-3 py-1.5 rounded-lg border text-[0.72rem] font-medium border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50" data-date="' + dateStr + '" data-day="' + dayName + '">' + label + '</button>'
            }
            recBookDateOptions.innerHTML = html || '<span class="text-[0.72rem] text-slate-400">No dates available.</span>'
        }

        if (bindPerRender('clickBound6', 'click', function (e) {
            var btn = e.target.closest('.rec-book-date-opt')
            if (!btn) return
            document.querySelectorAll('.rec-book-date-opt').forEach(function (b) {
                b.classList.remove('border-green-500', 'bg-green-50', 'text-green-700')
                b.classList.add('border-slate-200', 'bg-white', 'text-slate-700')
            })
            btn.classList.remove('border-slate-200', 'bg-white', 'text-slate-700')
            btn.classList.add('border-green-500', 'bg-green-50', 'text-green-700')
            recBookSelectedDate = btn.getAttribute('data-date')
            recBookSelectedTime = null
            recBookRenderTimeOptions(btn.getAttribute('data-day'))
        }))

        function recBookRenderTimeOptions(dayName) {
            if (!recBookTimeOptions) return
            var activeDoctor = recBookPendingDoctorChanged ? null : recBookCurrentDoctor
            if (recBookPendingDoctorChanged) {
                if (typeof doctors !== 'undefined' && Array.isArray(doctors)) {
                    for (var _di2 = 0; _di2 < doctors.length; _di2++) {
                        if (String(doctors[_di2].user_id) === String(recBookPendingDoctorId)) {
                            activeDoctor = doctors[_di2]
                            break
                        }
                    }
                }
            }
            if (!activeDoctor) {
                recBookTimeOptions.innerHTML = '<span class="text-[0.72rem] text-slate-400">No doctor selected.</span>'
                return
            }
            var schedules = Array.isArray(activeDoctor.doctor_schedules) ? activeDoctor.doctor_schedules : []
            var schedule = null
            for (var _s = 0; _s < schedules.length; _s++) {
                if (normalizeDayKey(schedules[_s].day_of_week) === dayName) { schedule = schedules[_s]; break }
            }
            if (!schedule) {
                recBookTimeOptions.innerHTML = '<span class="text-[0.72rem] text-slate-400">No time slots available.</span>'
                return
            }
            var start = schedule.start_time || '08:00', end = schedule.end_time || '17:00'
            var startMin = parseInt(start.split(':')[0], 10) * 60 + parseInt(start.split(':')[1], 10)
            var endMin = parseInt(end.split(':')[0], 10) * 60 + parseInt(end.split(':')[1], 10)
            var html = ''
            for (var m = startMin; m < endMin; m += 30) {
                var hh = String(Math.floor(m / 60)).padStart(2, '0'), mm = String(m % 60).padStart(2, '0')
                var timeVal = hh + ':' + mm
                var h = parseInt(hh, 10)
                var display = (h === 0 ? '12' : (h > 12 ? h - 12 : h)) + ':' + mm + ' ' + (h < 12 ? 'AM' : h === 12 && parseInt(mm, 10) === 0 ? 'NN' : 'PM')
                html += '<button type="button" class="rec-book-time-opt px-3 py-1.5 rounded-lg border text-[0.7rem] font-medium border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50" data-time="' + timeVal + '">' + display + '</button>'
            }
            recBookTimeOptions.innerHTML = html || '<span class="text-[0.72rem] text-slate-400">No time slots available.</span>'
        }

        if (bindPerRender('clickBound7', 'click', function (e) {
            var btn = e.target.closest('.rec-book-time-opt')
            if (!btn) return
            document.querySelectorAll('.rec-book-time-opt').forEach(function (b) {
                b.classList.remove('border-green-500', 'bg-green-50', 'text-green-700')
                b.classList.add('border-slate-200', 'bg-white', 'text-slate-700')
            })
            btn.classList.remove('border-slate-200', 'bg-white', 'text-slate-700')
            btn.classList.add('border-green-500', 'bg-green-50', 'text-green-700')
            recBookSelectedTime = btn.getAttribute('data-time')
            if (recBookConfirmSlotBtn) recBookConfirmSlotBtn.disabled = false
        }))

        if (recBookConfirmSlotBtn) {
            recBookConfirmSlotBtn.addEventListener('click', function () {
                if (!recBookSelectedDate || !recBookSelectedTime || !recBookPendingDoctorId) return
                if (recBookDocPickerOverlay) { recBookDocPickerOverlay.classList.add('hidden'); recBookDocPickerOverlay.classList.remove('flex') }
                var dateTimeStr = recBookSelectedDate + 'T' + recBookSelectedTime + ':00'
                var activeDoctor = recBookCurrentDoctor
                if (recBookPendingDoctorChanged && typeof doctors !== 'undefined' && Array.isArray(doctors)) {
                    for (var _di3 = 0; _di3 < doctors.length; _di3++) {
                        if (String(doctors[_di3].user_id) === String(recBookPendingDoctorId)) {
                            activeDoctor = doctors[_di3]
                            break
                        }
                    }
                }
                var docName = activeDoctor ? doctorDisplayName(activeDoctor) : 'selected'
                var msg = 'Change appointment to <strong>' + escapeHtml(docName) + '</strong> on ' + recBookSelectedDate + ' at ' + recBookSelectedTime + '?'
                confirmAction(msg, { okText: 'Confirm', delayMs: 3000 })
                    .then(function (confirmed) {
                        if (!confirmed) {
                            recBookPendingDoctorId = null
                            recBookSelectedDate = null
                            recBookSelectedTime = null
                            return
                        }
                        recBookDoChangeAppointment(dateTimeStr)
                    })
            })
        }

        function recBookResetPicker() {
            recBookPendingDoctorId = null
            recBookPendingAppointmentId = null
            recBookCurrentDoctor = null
            recBookPendingDoctorChanged = false
            recBookSelectedDate = null
            recBookSelectedTime = null
            if (recBookDoctorListWrap) recBookDoctorListWrap.classList.add('hidden')
            if (recBookToggleDoctorCaret) recBookToggleDoctorCaret.textContent = '\u25BC'
            if (recBookDocPickerSubtitle) recBookDocPickerSubtitle.textContent = 'Select a new date and time.'
            if (recBookCurrentDoctorLabel) recBookCurrentDoctorLabel.textContent = ''
            if (recBookDateOptions) recBookDateOptions.innerHTML = ''
            if (recBookTimeOptions) recBookTimeOptions.innerHTML = ''
            if (recBookConfirmSlotBtn) recBookConfirmSlotBtn.disabled = true
        }

        if (recBookDocPickerClose) {
            recBookDocPickerClose.addEventListener('click', function () { recBookResetPicker(); if (recBookDocPickerOverlay) { recBookDocPickerOverlay.classList.add('hidden'); recBookDocPickerOverlay.classList.remove('flex') } })
        }
        if (recBookDocPickerOverlay) {
            recBookDocPickerOverlay.addEventListener('click', function (e) {
                if (e.target === recBookDocPickerOverlay) { recBookResetPicker(); recBookDocPickerOverlay.classList.add('hidden'); recBookDocPickerOverlay.classList.remove('flex') }
            })
        }

        function recBookDoChangeAppointment(dateTimeStr) {
            if (!recBookPendingAppointmentId || !recBookPendingDoctorId) return
            if (typeof apiFetch !== 'function') {
                if (typeof showToast === 'function') showToast('API client unavailable.', 'error')
                return
            }
            var payload = {}
            if (recBookPendingDoctorChanged) {
                payload.doctor_id = parseInt(recBookPendingDoctorId, 10)
            }
            if (dateTimeStr) payload.appointment_datetime = dateTimeStr
            apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(recBookPendingAppointmentId), {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(function (response) {
                return readResponse(response)
            })
            .then(function (result) {
                if (!result.ok) {
                    var msg = (result.data && result.data.message) ? result.data.message : 'Failed to update appointment.'
                    if (typeof showToast === 'function') showToast(msg, 'error')
                    return
                }
                if (typeof showToast === 'function') showToast('Appointment updated successfully.', 'success')
                recBookPendingAppointmentId = null
                recBookPendingDoctorId = null
                recBookCurrentDoctor = null
                recBookPendingDoctorChanged = false
                recBookSelectedDate = null
                recBookSelectedTime = null
                if (typeof loadManageAppointments === 'function') loadManageAppointments()
                if (manageHistoryPatientId && typeof loadManagePatientHistory === 'function') loadManagePatientHistory(manageHistoryPatientId)
            })
            .catch(function () {
                if (typeof showToast === 'function') showToast('Network error while updating appointment.', 'error')
            })
        }

        var receptionInitialTab = ''
        try {
            receptionInitialTab = new URLSearchParams(window.location.search).get('tab') || ''
        } catch (e) {
            receptionInitialTab = ''
        }

        loadManageAppointments()

        if (receptionInitialTab === 'requests') {
            setAppointmentTab('requests')
        }

        var receptionRescheduleId = ''
        try {
            receptionRescheduleId = new URLSearchParams(window.location.search).get('reschedule') || ''
        } catch (e) {
            receptionRescheduleId = ''
        }

        if (/^\d+$/.test(receptionRescheduleId)) {
            setAppointmentTab('manage')
            openManageRescheduleById(receptionRescheduleId)

            try {
                var rescheduleUrl = new URL(window.location.href)
                rescheduleUrl.searchParams.delete('reschedule')
                window.history.replaceState(null, '', rescheduleUrl.toString())
            } catch (e) {
            }
        }

        if (typeof window.Echo !== 'undefined' && window.Echo && !window.__receptionBookApptEchoBound) {
            window.__receptionBookApptEchoBound = true

            window.Echo.private('appointments.all')
                .listen('.appointment.updated', function (e) {
                    if (typeof loadManageAppointments === 'function') loadManageAppointments()
                    if (typeof loadManageMonthAppointments === 'function') loadManageMonthAppointments()

                    if (recBookCurrentDoctor && recBookCurrentDoctor.user_id) {
                        var docId = recBookCurrentDoctor.user_id
                        if (typeof loadDoctorSchedulesAndAvailability === 'function') {
                            loadDoctorSchedulesAndAvailability(docId, recBookSelectedDate || null)
                        } else if (typeof loadDoctorAppointments === 'function' && recBookSelectedDate) {
                            loadDoctorAppointments(docId, recBookSelectedDate)
                        }
                    }

                    if (scheduleOverlay && !scheduleOverlay.classList.contains('hidden')) {
                        var sDocId = doctorSelect && doctorSelect.value ? String(doctorSelect.value) : ''
                        if (sDocId) {
                            if (typeof loadMonthAppointments === 'function') loadMonthAppointments(sDocId)
                            if (dateInput && dateInput.value && typeof loadDoctorAppointments === 'function') {
                                loadDoctorAppointments(sDocId, dateInput.value)
                            }
                        }
                    }

                    if (manageHistChangePanel && !manageHistChangePanel.classList.contains('hidden')) {
                        if (reschedulePicker) {
                            reschedulePicker.loadMonth()
                            if (reschedulePicker.state.selectedDate) {
                                reschedulePicker.loadTime(reschedulePicker.state.selectedDate)
                            }
                        }
                    }
                });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady)
    } else {
        onReady()
    }
})()
</script>

{{-- ═══════════════════════ PART 5: "Ready to book?" checklist script ═══════════════════════ --}}
<script>
    ;(function () {
        function onReady() {
            var form = document.getElementById('receptionBookAppointmentForm')
            if (!form) return

            var bar = document.getElementById('receptionBookProgressBar')
            var text = document.getElementById('receptionBookProgressText')
            var items = {}
            form.querySelectorAll('#receptionBookChecklist li').forEach(function (li) { items[li.getAttribute('data-check')] = li })

            function val(id) { var el = document.getElementById(id); return el ? String(el.value || '').trim() : '' }
            function txt(id) { var el = document.getElementById(id); return el ? String(el.textContent || '').trim() : '' }

            function refresh() {
                var schedule = txt('receptionScheduleCardText')
                var state = {
                    patient: { done: !!val('reception_appointment_patient_id'), summary: val('reception_patient_search') },
                    service: { done: !!val('reception_appointment_service_id'), summary: val('reception_service_search') },
                    doctor:  { done: !!val('reception_appointment_doctor_id'), summary: val('reception_doctor_search') },
                    schedule: { done: !!val('reception_appointment_date') && !!val('reception_appointment_time'), summary: schedule }
                }
                var done = 0, keys = Object.keys(state)
                keys.forEach(function (k) {
                    var li = items[k]
                    if (!li) return
                    li.classList.toggle('is-done', state[k].done)
                    var s = li.querySelector('[data-summary]')
                    if (s) s.textContent = state[k].done ? state[k].summary : ''
                    if (state[k].done) done++
                })
                if (bar) bar.style.width = Math.round((done / keys.length) * 100) + '%'
                if (text) text.textContent = done === keys.length ? 'All required steps are done.' : done + ' of ' + keys.length + ' required steps done.'
            }

            if (window.__recBookProgressTimer) clearInterval(window.__recBookProgressTimer)
            window.__recBookProgressTimer = setInterval(function () {
                if (!document.body.contains(form)) { clearInterval(window.__recBookProgressTimer); return }
                refresh()
            }, 500)
            refresh()
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>