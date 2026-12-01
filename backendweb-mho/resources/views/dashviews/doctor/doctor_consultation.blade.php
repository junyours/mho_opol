@php
    $appointments = $doctorTodayAppointments ?? $doctorRecentAppointments ?? [];
    $initialAppointmentId = request()->query('appointment_id');
    $now = now();

    // Auto-detect the currently serving patient from the queue
    $servingAppointmentId = null;
    if (!$initialAppointmentId) {
        foreach ($appointments as $appt) {
            if ($appt->queue && strtolower(trim($appt->queue->status ?? '')) === 'serving') {
                $servingAppointmentId = $appt->appointment_id;
                break;
            }
        }
    }
    $scheduledCurrentSlotAppointmentId = null;
    if (!$initialAppointmentId && !$servingAppointmentId) {
        foreach ($appointments as $appt) {
            $appointmentType = strtolower(trim((string) ($appt->appointment_type ?? '')));
            $appointmentStatus = strtolower(trim((string) ($appt->status ?? '')));
            $scheduledAt = $appt->appointment_datetime ? \Carbon\Carbon::parse($appt->appointment_datetime) : null;

            if ($appointmentType !== 'scheduled' || $appointmentStatus !== 'confirmed' || ! $scheduledAt) {
                continue;
            }

            $slotEnd = $scheduledAt->copy()->addMinutes(30);
            if ($now->greaterThanOrEqualTo($scheduledAt) && $now->lt($slotEnd)) {
                $scheduledCurrentSlotAppointmentId = $appt->appointment_id;
                break;
            }
        }
    }
    $preselectedAppointmentId = $initialAppointmentId ?: $servingAppointmentId ?: $scheduledCurrentSlotAppointmentId;

    $formatUserName = function ($user) {
        if (! $user) {
            return '';
        }
        $parts = array_filter([
            $user->firstname ?? null,
            $user->middlename ?? null,
            $user->lastname ?? null,
        ], function ($v) {
            return (string) $v !== '';
        });
        $name = trim(implode(' ', $parts));
        return $name !== '' ? $name : ($user->email ?? '');
    };
@endphp

{{-- ═══════════════════════ PART 0: tokens ═══════════════════════ --}}
@php
    $cardElev   = 'bg-white border border-slate-200/70 rounded-[18px] shadow-[0_2px_10px_rgba(15,23,42,0.04)]';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-[18px] shadow-[0_24px_70px_rgba(15,23,42,0.30)]';
    $headGreen  = 'bg-gradient-to-r from-green-50/80 via-white to-white';
    $headTeal   = 'bg-gradient-to-r from-teal-50/80 via-white to-white';
    $headBlue   = 'bg-gradient-to-r from-blue-50/70 via-white to-white';
    $tileBase   = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border shadow-sm';
    $tileGreen  = $tileBase . ' border-green-100 bg-green-50 text-green-600';
    $tileTeal   = $tileBase . ' border-teal-100 bg-teal-50 text-teal-600';
    $tileBlue   = $tileBase . ' border-blue-100 bg-blue-50 text-blue-600';
    $tileAmber  = $tileBase . ' border-amber-100 bg-amber-50 text-amber-600';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 whitespace-nowrap shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-5 rounded-xl bg-green-600 text-sm font-semibold text-white whitespace-nowrap shadow-[0_4px_12px_rgba(22,163,74,0.30)] transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnSoft    = 'inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-xl border border-green-200 bg-green-50 text-sm font-semibold text-green-700 whitespace-nowrap transition-colors hover:bg-green-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $label      = 'block text-sm font-medium text-slate-700 mb-1.5';
    $area       = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $chip       = 'inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600';
    $tab        = 'consult-tab inline-flex items-center gap-2 h-10 px-4 rounded-xl border text-sm font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
    $tabStep    = 'flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[0.68rem] font-bold text-slate-600';
    $tabBadge   = 'inline-flex min-w-[1.25rem] h-5 items-center justify-center rounded-full px-1.5 text-[0.68rem] font-bold empty:hidden';
@endphp

<style>
    /* Styled horizontal scrollbar for card carousels (services, prescriptions, etc.) */
    .scrollbar-ui-x {
        scrollbar-width: thin;
        scrollbar-color: rgba(22, 163, 74, 0.55) rgba(220, 252, 231, 0.7);
    }
    .scrollbar-ui-x::-webkit-scrollbar {
        width: 0;
        height: 7px;
    }
    .scrollbar-ui-x::-webkit-scrollbar-track {
        background: rgba(220, 252, 231, 0.7);
        border-radius: 999px;
    }
    .scrollbar-ui-x::-webkit-scrollbar-thumb {
        background: rgba(22, 163, 74, 0.55);
        border-radius: 999px;
        border: 2px solid rgba(220, 252, 231, 0.7);
        background-clip: content-box;
    }
    .scrollbar-ui-x::-webkit-scrollbar-thumb:hover {
        background: rgba(22, 163, 74, 0.85);
        border: 2px solid rgba(220, 252, 231, 0.7);
        background-clip: content-box;
    }

    /* Gated submit button: greyed out but still hoverable/clickable so the
       doctor can get feedback (tooltip on hover, toast on click). */
    .consult-btn-gated {
        background-color: #94a3b8;
        color: #ffffff;
    }
    .consult-btn-gated:hover {
        background-color: #64748b;
    }
</style>

<div class="space-y-5">

    {{-- Hidden select for JS compatibility --}}
    <select id="consult_appointment" class="hidden">
        <option value="">Select today&rsquo;s appointment</option>
        @foreach ($appointments as $appointment)
            @php
                $patientName = $formatUserName($appointment->patient);
                $labelDate = optional($appointment->appointment_datetime)->format('Y-m-d') ?? '-';
                $labelTime = mho_time($appointment->appointment_datetime);
                $statusName = strtolower((string) ($appointment->status ?? ''));
            @endphp
            <option
                value="{{ $appointment->appointment_id }}"
                data-status="{{ $statusName }}"
                data-label="{{ $patientName }} - {{ $labelDate }} {{ $labelTime }}"
                data-appointment-type="{{ $appointment->appointment_type ?? '' }}"
                data-queue-status="{{ optional($appointment->queue)->status ?? '' }}"
                {{ (string) $appointment->appointment_id === (string) $preselectedAppointmentId ? 'selected' : '' }}
            >
                {{ $statusName === 'awaiting_payment' ? '[ Awaiting_payment ] ' : '' }}{{ $patientName }} - {{ $labelDate }} {{ $labelTime }}
            </option>
        @endforeach
    </select>

    {{-- ───────── Empty state: nothing but one clear action until a patient is chosen ───────── --}}
    <div id="consultEmpty" class="{{ $cardElev }} relative overflow-hidden px-6 py-16 text-center">
        <div class="pointer-events-none absolute -right-10 -top-14 h-52 w-52 rounded-full bg-green-200/30 blur-2xl"></div>
        <div class="pointer-events-none absolute -left-10 -bottom-16 h-44 w-44 rounded-full bg-emerald-200/20 blur-2xl"></div>
        <div class="relative mx-auto max-w-md">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-green-100 bg-white text-green-600 shadow-[0_4px_14px_rgba(22,163,74,0.15)]">
                <x-lucide-user-round class="w-8 h-8" />
            </span>
            <h2 class="mt-5 text-lg font-semibold text-slate-900">Select a patient to start</h2>
            <p class="mt-1 text-sm text-slate-500">Choose from today&rsquo;s patients. Their services, notes and prescription open here, one step at a time.</p>
            <button type="button" id="consultEmptyPickBtn" class="{{ $btnPrimary }} mt-6 h-11 px-6">
                <x-lucide-users class="w-4 h-4" />
                Choose patient
            </button>
        </div>
    </div>

    {{-- ───────── Workspace (shown once a patient is chosen) ───────── --}}
    <div id="consultWorkspace" class="hidden space-y-5">

        {{-- Allergy / safety warning: pinned above the steps so it is visible everywhere --}}
        <div id="consultSafetyBox" class="hidden rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 whitespace-pre-line shadow-sm"></div>

        {{-- Patient header: replaces the old top bar AND the left-hand patient card --}}
        <section class="{{ $cardElev }} overflow-hidden">
            <div id="consultSnapshotLoading" class="hidden border-b border-line bg-slate-50 px-5 py-2 text-sm text-slate-600">Loading patient&hellip;</div>

            <div class="px-5 py-5 {{ $headGreen }} flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4 min-w-0">
                    <div id="consultPatientPhoto" class="w-16 h-16 shrink-0 rounded-2xl bg-slate-100 border border-slate-200 shadow-sm overflow-hidden flex items-center justify-center text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="consultPatientName" class="text-xl font-semibold leading-tight text-slate-900 break-words">-</h2>
                            {{-- JS writes "Status: Serving" etc. here --}}
                            <span id="consultAppointmentMeta" class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700 empty:hidden"></span>
                        </div>
                        <div id="consultPatientMeta" class="mt-0.5 text-sm text-slate-500">-</div>
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            <span class="{{ $chip }}"><x-lucide-calendar class="w-3.5 h-3.5 text-slate-400" /><span id="consultApptDateTime">-</span></span>
                            <span class="{{ $chip }} capitalize"><x-lucide-tag class="w-3.5 h-3.5 text-slate-400" /><span id="consultApptType">-</span></span>
                            <span class="{{ $chip }}">Last visit <b id="consultLastVisit" class="font-semibold text-slate-800">-</b></span>
                            <span class="{{ $chip }}">Total visits <b id="consultTotalVisits" class="font-semibold text-slate-800">-</b></span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{-- The sr-only span keeps the id the JS writes the selected label into --}}
                    <button type="button" id="consultAppointmentBtn" class="{{ $btnGhost }}">
                        <span id="consultAppointmentDisplay" class="sr-only">Select a patient to start</span>
                        <x-lucide-repeat class="w-4 h-4" />
                        Change patient
                    </button>
                    <button type="button" id="consultHistoryBtn" class="{{ $btnGhost }}">
                        <x-lucide-history class="w-4 h-4" />
                        History
                    </button>
                    <button type="button" id="consultViewProfileBtn" class="{{ $btnGhost }}">
                        <x-lucide-external-link class="w-4 h-4" />
                        Profile
                    </button>
                </div>
            </div>

            {{-- Everything secondary lives here, closed by default --}}
            <details id="consultMoreDetails" class="group border-t border-line">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50/70 [&::-webkit-details-marker]:hidden">
                    <span class="inline-flex items-center gap-2"><x-lucide-info class="w-4 h-4 text-slate-400" /> More details: contact, address, reason for visit</span>
                    <x-lucide-chevron-down class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" />
                </summary>
                <div class="grid gap-x-8 gap-y-3 px-5 pb-5 pt-1 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div><div class="text-xs text-slate-500">Sex</div><div id="consultPatientSex" class="font-medium text-slate-800">-</div></div>
                    <div><div class="text-xs text-slate-500">Phone</div><div id="consultPatientPhone" class="font-medium text-slate-800">-</div></div>
                    <div><div class="text-xs text-slate-500">Email</div><div id="consultPatientEmail" class="font-medium text-slate-800 break-all">-</div></div>
                    <div><div class="text-xs text-slate-500">Barangay</div><div id="consultPatientBarangay" class="font-medium text-slate-800">-</div></div>
                    <div class="sm:col-span-2"><div class="text-xs text-slate-500">Address</div><div id="consultPatientAddress" class="font-medium text-slate-800 break-words">-</div></div>
                    <div class="sm:col-span-2 lg:col-span-3"><div class="text-xs text-slate-500">Reason for visit</div><div id="consultApptReason" class="font-medium text-slate-800 break-words">-</div></div>
                    <div class="sm:col-span-2 lg:col-span-3"><div class="mb-1 text-xs text-slate-500">Services booked</div><div id="consultApptServices" class="font-medium text-slate-800">-</div></div>
                </div>
            </details>
        </section>

        {{-- Step tabs --}}
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Consultation steps">
            <button type="button" role="tab" data-consult-tab="services" class="{{ $tab }}">
                <span class="{{ $tabStep }}">1</span> Services
                <span id="consultTabServicesBadge" class="{{ $tabBadge }}"></span>
            </button>
            <button type="button" role="tab" data-consult-tab="notes" class="{{ $tab }}">
                <span class="{{ $tabStep }}">2</span> Notes &amp; vitals
                <span id="consultTabNotesBadge" class="{{ $tabBadge }}"></span>
            </button>
            <button type="button" role="tab" data-consult-tab="rx" class="{{ $tab }}">
                <span class="{{ $tabStep }}">3</span> Prescription
                <span id="consultTabRxBadge" class="{{ $tabBadge }}"></span>
            </button>
        </div>

        {{-- ═════════ Step 1: Services ═════════ --}}
        <section data-consult-panel="services" class="{{ $cardElev }} overflow-hidden">
            <div class="px-5 py-4 border-b border-line {{ $headTeal }} flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="{{ $tileTeal }}"><x-lucide-clipboard-list class="w-5 h-5" /></span>
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-slate-900">Services for this visit</h2>
                        <p class="text-sm text-slate-500">Finish every service before you submit.</p>
                    </div>
                </div>
                {{-- JS adds/removes `hidden` and `inline-flex` on this one --}}
                <button type="button" id="consultAddServiceBtn" class="hidden items-center justify-center gap-1.5 h-10 px-4 rounded-xl bg-teal-600 text-sm font-semibold text-white shadow-[0_4px_12px_rgba(13,148,136,0.30)] hover:bg-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-300 disabled:opacity-60" title="Add laboratory services to this appointment">
                    <x-lucide-plus class="w-4 h-4" />
                    Add laboratory
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div id="consultServicesEmpty" class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-sm text-slate-500">
                    Select a patient above to see their services.
                </div>
                <div id="consultServicesSummary" class="hidden rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3"></div>
                <div id="consultServicesLockNote" class="hidden rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-500">
                    This visit is closed. Its services can no longer be changed.
                </div>
                <div id="consultServicesGrid" class="grid gap-3 sm:grid-cols-2"></div>
            </div>
            <div class="px-5 py-3.5 border-t border-line bg-slate-50/60 flex items-center justify-end">
                <button type="button" data-consult-goto="notes" class="{{ $btnSoft }}">Continue to notes <x-lucide-arrow-right class="w-4 h-4" /></button>
            </div>
        </section>

        {{-- ═════════ Step 2: Notes & vitals ═════════ --}}
        <section data-consult-panel="notes" class="hidden">
            <div class="grid gap-5 lg:grid-cols-3 items-start">
                <div class="{{ $cardElev }} overflow-hidden lg:col-span-2">
                    <div class="px-5 py-4 border-b border-line {{ $headGreen }} flex items-center gap-3">
                        <span class="{{ $tileGreen }}"><x-lucide-stethoscope class="w-5 h-5" /></span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Consultation notes</h2>
                            <p class="text-sm text-slate-500">Record the diagnosis and the treatment plan.</p>
                        </div>
                    </div>
                    <div class="p-5 space-y-4">
                        <div>
                            <label for="consult_diagnosis" class="{{ $label }}">Diagnosis</label>
                            <textarea id="consult_diagnosis" class="{{ $area }} min-h-[110px]" placeholder="What is the patient's diagnosis?"></textarea>
                        </div>
                        <div>
                            <label for="consult_treatment" class="{{ $label }}">Treatment notes</label>
                            <textarea id="consult_treatment" class="{{ $area }} min-h-[150px]" placeholder="Treatment plan, follow-up instructions, and other notes"></textarea>
                        </div>
                    </div>
                    <div class="px-5 py-3.5 border-t border-line bg-slate-50/60 flex items-center justify-between gap-3">
                        <button type="button" data-consult-goto="services" class="{{ $btnGhost }}"><x-lucide-arrow-left class="w-4 h-4" /> Back</button>
                        <button type="button" data-consult-goto="rx" class="{{ $btnSoft }}">Continue to prescription <x-lucide-arrow-right class="w-4 h-4" /></button>
                    </div>
                </div>

                <div class="space-y-5">
                    <div class="{{ $cardElev }} overflow-hidden">
                        <div class="px-5 py-4 border-b border-line {{ $headBlue }} flex items-center gap-3">
                            <span class="{{ $tileBlue }}"><x-lucide-activity class="w-5 h-5" /></span>
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">Vitals</h2>
                                <p class="text-sm text-slate-500">Optional</p>
                            </div>
                        </div>
                        <div class="p-5">
                            <div class="mb-3 rounded-xl border border-blue-100 bg-blue-50/60 px-3 py-2.5">
                                <div class="text-[0.7rem] font-semibold uppercase tracking-wide text-blue-800">Latest vitals recorded today</div>
                                <div id="consultTodayVitalsSummary" class="mt-1 text-sm text-slate-600" aria-live="polite">Select a patient to view today's vitals.</div>
                            </div>
                            <div id="consultVitalsSummary" class="text-sm text-slate-600">No vitals recorded yet.</div>
                            <div id="consultVitalsFeedback" class="hidden"></div>
                            <button type="button" id="consultVitalsBtn" class="{{ $btnGhost }} mt-4 w-full">Record vitals</button>
                        </div>
                    </div>

                    {{-- Hidden until JS decides a follow-up applies to this appointment --}}
                    <div id="consultFollowUpWrap" class="hidden {{ $cardElev }} overflow-hidden">
                        <div class="px-5 py-4 border-b border-line {{ $headGreen }} flex items-center gap-3">
                            <span class="{{ $tileAmber }}"><x-lucide-calendar-clock class="w-5 h-5" /></span>
                            <h2 class="text-base font-semibold text-slate-900">Follow-up</h2>
                        </div>
                        <div class="p-5">
                            <div id="consultFollowUpHint" class="text-sm text-slate-500">Set the patient's next visit.</div>
                            <button type="button" id="consultFollowUpButton" class="{{ $btnSoft }} mt-4 w-full disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
                                Set follow up visit
                            </button>
                            <div id="consultFollowUpSummary" class="hidden mt-3 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2 text-sm text-emerald-800"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ═════════ Step 3: Prescription ═════════ --}}
        <section data-consult-panel="rx" class="hidden {{ $cardElev }} overflow-hidden">
            <div class="px-5 py-4 border-b border-line {{ $headGreen }} flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="{{ $tileGreen }}"><x-lucide-pill class="w-5 h-5" /></span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-slate-900">Prescription</h2>
                            <span id="consultRxCount" class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">0 medicines</span>
                        </div>
                        <p class="text-sm text-slate-500">Medicines to prescribe for this visit. Optional.</p>
                    </div>
                </div>
                <button type="button" id="consultAddMedicine" class="{{ $btnPrimary }}">
                    <x-lucide-plus class="w-4 h-4" />
                    Add medicine
                </button>
            </div>
            <div class="p-5">
                <div id="consultRxEmpty" class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-sm text-slate-500">
                    No medicines yet. Select &ldquo;Add medicine&rdquo; if this visit needs a prescription.
                </div>
                <div id="consultRxGrid" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"></div>
            </div>
            <div class="px-5 py-3.5 border-t border-line bg-slate-50/60 flex items-center justify-start">
                <button type="button" data-consult-goto="notes" class="{{ $btnGhost }}"><x-lucide-arrow-left class="w-4 h-4" /> Back</button>
            </div>
        </section>

        {{-- Submit bar: progress chips jump to the step they describe --}}
        <div class="sticky bottom-3 z-30">
            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white/95 backdrop-blur px-5 py-3.5 shadow-[0_8px_30px_rgba(15,23,42,0.12)] md:flex-row md:items-center md:justify-between">
                <div class="min-w-0 space-y-1.5">
                    <div id="consultProgress" class="flex flex-wrap items-center gap-2"></div>
                    <p id="consultSubmitHint" class="text-sm text-slate-600">Select a patient to begin.</p>
                </div>
                <button type="button" id="consultSave" class="{{ $btnPrimary }} h-11 px-6 text-base shrink-0 disabled:opacity-70 disabled:hover:bg-green-600">
                    <span id="consultSaveSpinner" class="hidden w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    <span id="consultSaveLabel">Submit consultation</span>
                </button>
            </div>
        </div>
    </div>{{-- end consultWorkspace --}}

    {{-- ───────── History drawer (replaces the permanent right column) ───────── --}}
    <div id="consultHistoryDrawer" class="hidden fixed inset-0 z-40">
        <div id="consultHistoryBackdrop" class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]"></div>
        <aside class="absolute right-0 top-0 flex h-full w-full max-w-md flex-col bg-white shadow-[-12px_0_40px_rgba(15,23,42,0.18)]">
            <div class="px-5 py-4 border-b border-line {{ $headBlue }} shrink-0 flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="{{ $tileBlue }}"><x-lucide-history class="w-5 h-5" /></span>
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-slate-900">Patient history</h2>
                        <p class="text-sm text-slate-500">Recent visits. Select one for details.</p>
                    </div>
                </div>
                <button type="button" id="consultHistoryClose" aria-label="Close history" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="flex-1 min-h-0 overflow-y-auto p-4 space-y-3 scrollbar-hidden">
                <div id="consultHistoryLoading" class="hidden rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">Loading history&hellip;</div>
                <div id="consultHistoryTimeline" class="space-y-3"></div>
            </div>
        </aside>
    </div>
</div>{{-- end space-y-5 --}}

{{-- ═══════════════════════ PART 2: modals ═══════════════════════ --}}

{{-- Patient picker. KEEP this exact nesting (overlay > absolute wrapper > .max-w-4xl card): the JS closes on outside click by looking for `.max-w-4xl`. --}}
<div id="consultAppointmentModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px]">
    <div class="absolute inset-0 flex items-center justify-center px-4 py-6">
        <div class="w-full max-w-4xl max-h-[80vh] h-[32rem] {{ $modalCard }} overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-line {{ $headGreen }} flex items-start justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="{{ $tileGreen }}"><x-lucide-users class="w-5 h-5" /></span>
                    <div class="min-w-0">
                        <div class="text-base font-semibold text-slate-900">Choose a patient</div>
                        <div class="text-sm text-slate-500">Select from today&rsquo;s appointments to open their consultation.</div>
                    </div>
                </div>
                <button type="button" id="consultAppointmentModalClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-4 flex-1 overflow-y-auto">
                <div id="consultAppointmentModalGrid" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="col-span-full flex flex-col items-center justify-center py-12 text-center">
                        <div class="w-10 h-10 rounded-full bg-slate-50 border border-line flex items-center justify-center mb-2">
                            <svg class="w-5 h-5 text-slate-300 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                        </div>
                        <p class="text-sm font-medium text-slate-500">Loading patients...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="consultSafetyModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px]">
    <div class="absolute inset-0 flex items-center justify-center px-4 py-6">
        <div class="w-full max-w-lg rounded-[18px] bg-white border border-slate-200 shadow-[0_20px_60px_rgba(15,23,42,0.35)] overflow-hidden">
            <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-start justify-between gap-3">
                <div>
                    <div class="text-base font-semibold text-slate-900">Possible allergy conflict detected</div>
                    <div class="text-xs text-slate-500 mt-1">Review before continuing. Override is required to save if conflicts remain.</div>
                </div>
                <button type="button" id="consultSafetyModalClose" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div class="px-5 py-4">
                <div id="consultSafetyModalBody" class="text-sm text-slate-700 whitespace-pre-line"></div>
                <div class="mt-4 flex items-center justify-between gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
                    <div class="text-sm text-amber-900">
                        Check <span class="font-semibold">Override safety warnings</span> to proceed with saving.
                    </div>
                    <button type="button" id="consultSafetyModalAcknowledge" class="inline-flex items-center justify-center rounded-xl bg-amber-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-amber-700">
                        Override
                    </button>
                </div>
                <label class="mt-3 flex items-center gap-2 text-sm text-amber-900 cursor-pointer select-none">
                    <input type="checkbox" id="consultAcknowledgeConflicts" class="w-4 h-4 rounded border-slate-300 accent-amber-600">
                    Override safety warnings and proceed
                </label>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- Visit Details Modal --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div id="consultVisitDetailOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-[18px] bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)]">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-center justify-between sticky top-0 z-10">
            <div>
                <div class="text-base font-semibold text-slate-900">Visit Details</div>
                <div id="consultVisitDetailSubtitle" class="text-sm text-slate-500">Appointment and clinical information.</div>
            </div>
            <button type="button" id="consultVisitDetailClose" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>
        <div class="p-5 space-y-4" id="consultVisitDetailBody">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-xs text-slate-400">Appointment date</div>
                    <div id="consultVisitDetailDate" class="text-base font-semibold text-slate-800 mt-1">-</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-xs text-slate-400">Doctor</div>
                    <div id="consultVisitDetailDoctor" class="text-base font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-xs text-slate-400">Services inquired</div>
                <div id="consultVisitDetailServices" class="text-sm text-slate-700 mt-1">-</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-xs text-slate-400">Fees</div>
                    <div id="consultVisitDetailFees" class="text-base font-semibold text-slate-800 mt-1">-</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-xs text-slate-400">Payment status</div>
                    <div id="consultVisitDetailPayment" class="text-base font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-xs text-slate-400">Status</div>
                    <div id="consultVisitDetailStatus" class="mt-1">-</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-xs text-slate-400">Appointment type</div>
                    <div id="consultVisitDetailApptType" class="text-base font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-xs text-slate-400">Diagnosis</div>
                <div id="consultVisitDetailDiagnosis" class="text-sm text-slate-700 mt-1">-</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-xs text-slate-400">Treatment notes</div>
                <div id="consultVisitDetailTreatment" class="text-sm text-slate-700 mt-1">-</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-xs text-slate-400">Prescriptions</div>
                <div id="consultVisitDetailPrescriptions" class="text-sm text-slate-700 mt-1">-</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-xs text-slate-400">Laboratory</div>
                <div id="consultVisitDetailLab" class="text-sm text-slate-700 mt-1">-</div>
            </div>
        </div>
    </div>
</div>

{{-- Service Detail Modal --}}
<div id="consultServiceDetailOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-[18px] bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)]">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-center justify-between sticky top-0 z-10">
            <div>
                <div class="text-base font-semibold text-slate-900">Service Details</div>
                <div id="consultServiceDetailCategory" class="text-sm text-slate-500">-</div>
            </div>
            <button type="button" id="consultServiceDetailClose" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>
        <div class="p-5 space-y-4">
            <div>
                <div id="consultServiceDetailName" class="text-base font-semibold text-slate-900">-</div>
                <div id="consultServiceDetailStatus" class="mt-1.5"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <div class="text-xs text-slate-400">Fee</div>
                    <div id="consultServiceDetailFee" class="text-base font-semibold text-slate-800 mt-0.5">-</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <div class="text-xs text-slate-400">Duration</div>
                    <div id="consultServiceDetailDuration" class="text-base font-semibold text-slate-800 mt-0.5">-</div>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                <div class="text-xs text-slate-400">Department</div>
                <div id="consultServiceDetailDept" class="text-sm font-semibold text-slate-700 mt-0.5">-</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                <div class="text-xs text-slate-400">Description</div>
                <div id="consultServiceDetailDescription" class="text-sm text-slate-700 mt-0.5 whitespace-pre-line">-</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                <div class="text-xs text-slate-400">Status Override</div>
                <div class="mt-2 flex items-center gap-2">
                    <select id="consultServiceDetailStatusSelect" class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-green-400 focus:outline-none focus:ring-2 focus:ring-green-100">
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="awaiting_lab">Awaiting Lab</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <button type="button" id="consultServiceDetailStatusUpdate" class="inline-flex shrink-0 items-center gap-1 rounded-xl bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-200">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                        Update
                    </button>
                </div>
                <div id="consultServiceDetailStatusHint" class="mt-1.5 text-xs text-slate-400">Use only to override an accidental status change.</div>
            </div>
        </div>
    </div>
</div>

{{-- Medicine Detail Modal --}}
<div id="consultRxDetailOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-[18px] bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)]">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-center justify-between sticky top-0 z-10">
            <div>
                <div class="text-base font-semibold text-slate-900">Medicine Details</div>
                <div id="consultRxDetailGeneric" class="text-sm text-slate-500">-</div>
            </div>
            <button type="button" id="consultRxDetailClose" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>
        <div class="p-5 space-y-4">
            <div>
                <div id="consultRxDetailName" class="text-base font-semibold text-slate-900">-</div>
                <div id="consultRxDetailCategory" class="mt-1"></div>
            </div>
            <div id="consultRxDetailPrescription" class="rounded-xl border border-green-200 bg-green-50/40 px-3 py-2.5">
                <div class="text-xs text-slate-400">Prescription</div>
                <div id="consultRxDetailRxRows" class="mt-2 space-y-1.5"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <div class="text-xs text-slate-400">Dosage Form</div>
                    <div id="consultRxDetailDosageForm" class="text-sm font-semibold text-slate-700 mt-0.5">-</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <div class="text-xs text-slate-400">Strength</div>
                    <div id="consultRxDetailStrength" class="text-sm font-semibold text-slate-700 mt-0.5">-</div>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                <div class="text-xs text-slate-400">Indications</div>
                <div id="consultRxDetailIndications" class="text-sm text-slate-700 mt-0.5 whitespace-pre-line">-</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                <div class="text-xs text-slate-400">Contraindications</div>
                <div id="consultRxDetailContra" class="text-sm text-slate-700 mt-0.5 whitespace-pre-line">-</div>
            </div>
        </div>
    </div>
</div>

{{-- Medicine Selector Modal --}}
<div id="consultMedicineModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px]">
    <div class="absolute inset-0 flex items-center justify-center px-4 py-6">
        <div id="consultMedicineModalContainer" class="w-full max-w-5xl h-[88vh] {{ $modalCard }} overflow-hidden grid grid-cols-1 md:grid-cols-2">
            {{-- Left Panel: Medicine List --}}
            <div class="flex flex-col border-r border-line overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white">
                    <div class="text-base font-semibold text-slate-900">Select Medicine</div>
                    <button type="button" id="consultMedicineClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
                </div>
                <div class="px-5 py-3 border-b border-slate-50">
                    <label class="text-xs text-slate-400 block mb-1.5">Search Medicine</label>
                    <div class="relative">
                        <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
                        <input type="text" id="consultMedicineSearch" class="w-full rounded-xl border border-slate-200 bg-white pl-9 pr-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Type to search..." autocomplete="off">
                    </div>
                </div>
                <div class="flex-1 overflow-y-auto px-5 py-3">
                    <div id="consultMedicineListLabel" class="text-xs text-slate-400 mb-2">Medicine List</div>
                    <div id="consultMedicineListBody" class="space-y-1.5"></div>
                    <div class="pt-3 text-center">
                        <button type="button" id="consultMedicineLoadMore" class="text-sm font-semibold text-green-700 underline underline-offset-2 hover:text-green-800 disabled:text-slate-300 disabled:no-underline disabled:cursor-not-allowed">See more</button>
                    </div>
                </div>
            </div>
            {{-- Right Panel: Details & Selected --}}
            <div class="flex flex-col overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white">
                    <div class="text-base font-semibold text-slate-900">Medicine Details</div>
                </div>
                <div class="flex-1 overflow-y-auto px-5 py-3 space-y-4">
                    <div id="consultMedicineDetailBody" class="text-sm text-slate-500">Select a medicine from the list to view details.</div>
                    <div>
                        <div id="consultMedicineSelectedLabel" class="text-xs text-slate-400 mb-2 hidden">Selected Medicines</div>
                        <div id="consultMedicineSelectedBody" class="space-y-2"></div>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3 px-5 py-3 border-t border-line bg-slate-50/60">
                    <button type="button" id="consultMedicineClearBtn" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Clear All</button>
                    <button type="button" id="consultMedicineConfirmBtn" class="rounded-xl border border-green-300 bg-green-600 px-5 py-2 text-sm font-semibold text-white hover:bg-green-700">Confirm Selection</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="consultAddServiceModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px]">
    <div class="absolute inset-0 flex items-center justify-center px-4 py-6">
        <div class="w-full max-w-3xl h-[80vh] {{ $modalCard }} overflow-hidden flex flex-col">
            <div class="flex items-center justify-between gap-3 px-5 py-3 border-b border-line bg-gradient-to-r from-teal-50/80 via-white to-white">
                <div class="min-w-0">
                    <div class="text-base font-semibold text-slate-900">Add Laboratory</div>
                    <div class="text-sm text-slate-500 mt-0.5">Attach laboratory services to this appointment. They are billed with the visit and follow the normal laboratory workflow.</div>
                </div>
                <button type="button" id="consultAddServiceClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-3 border-b border-slate-50">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="min-w-0">
                        <label for="consultAddServiceSearch" class="text-xs text-slate-400 block mb-1.5">Search Service</label>
                        <div class="relative">
                            <x-lucide-search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
                            <input type="text" id="consultAddServiceSearch" class="w-full rounded-xl border border-slate-200 bg-white pl-9 pr-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 outline-none" placeholder="Type to search..." autocomplete="off">
                        </div>
                    </div>
                    <div class="min-w-0">
                        <label for="consultAddServiceDeptDisplay" class="text-xs text-slate-400 block mb-1.5">Department</label>
                        <input id="consultAddServiceDeptDisplay" type="text" readonly class="w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 outline-none" placeholder="Filter department">
                        <input id="consultAddServiceDept" type="hidden" value="">
                    </div>
                    <div class="min-w-0">
                        <label for="consultAddServiceConsult" class="text-xs text-slate-400 block mb-1.5">Requires Consultation</label>
                        <select id="consultAddServiceConsult" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 outline-none">
                            <option value="">All services</option>
                            <option value="1">Requires consultation</option>
                            <option value="0">Not requires consultation</option>
                        </select>
                    </div>
                </div>
            </div>
            <div id="consultAddServiceError" class="hidden mx-5 mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700"></div>
            <div class="flex-1 overflow-y-auto px-5 py-3">
                <div id="consultAddServiceListLabel" class="text-xs text-slate-400 mb-2">Service List</div>
                <div id="consultAddServiceListBody" class="space-y-1.5"></div>
                <div class="pt-3 text-center">
                    <button type="button" id="consultAddServiceLoadMore" class="text-sm font-semibold text-teal-700 underline underline-offset-2 hover:text-teal-800 disabled:text-slate-300 disabled:no-underline disabled:cursor-not-allowed">See more</button>
                </div>
            </div>
            <div class="flex items-center justify-between gap-3 px-5 py-3 border-t border-line bg-slate-50/60">
                <div id="consultAddServiceSelectedLabel" class="min-w-0 truncate text-sm text-slate-500">No services selected.</div>
                <div class="flex flex-shrink-0 items-center gap-2">
                    <button type="button" id="consultAddServiceCancel" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                    <button type="button" id="consultAddServiceConfirm" class="rounded-xl border border-teal-300 bg-teal-600 px-5 py-2 text-sm font-semibold text-white hover:bg-teal-700 disabled:opacity-60 disabled:cursor-not-allowed" disabled>Add Laboratory</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Department picker for the add-laboratory modal --}}
<div id="consultAddServiceDeptPickerOverlay" class="hidden fixed inset-0 z-[85] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md h-[85vh] rounded-[18px] bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-start justify-between gap-3 shrink-0">
            <div>
                <div class="text-base font-semibold text-slate-900">Filter by department</div>
                <div class="text-sm text-slate-500">Tap a department to apply it right away.</div>
            </div>
            <button type="button" id="consultAddServiceDeptPickerClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>
        <div class="px-5 py-3 border-b border-line shrink-0">
            <label for="consultAddServiceDeptPickerSearch" class="block text-xs text-slate-400 mb-1">Search</label>
            <div class="relative">
                <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <x-lucide-search class="w-[14px] h-[14px]" />
                </span>
                <input id="consultAddServiceDeptPickerSearch" type="text" autocomplete="off" class="w-full rounded-xl border border-slate-200 bg-white pl-8 pr-3 py-2.5 text-sm text-slate-800 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 outline-none" placeholder="Search department">
            </div>
        </div>
        <div id="consultAddServiceDeptPickerListBody" class="flex-1 overflow-y-auto p-4 space-y-1.5">
            <div class="py-8 text-center text-sm text-slate-400">Loading departments&hellip;</div>
        </div>
        <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-between gap-2 shrink-0">
            <button type="button" id="consultAddServiceDeptPickerClear" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50">Clear</button>
            <button type="button" id="consultAddServiceDeptPickerCancel" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
        </div>
    </div>
</div>

<div id="consultFollowUpModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px]">
    <div class="absolute inset-0 flex items-center justify-center px-4 py-6">
        <div class="w-full max-w-5xl h-[88vh] {{ $modalCard }} overflow-hidden flex flex-col">
            <div class="flex items-center justify-between px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white">
                <div>
                    <div id="consultFollowUpModalTitle" class="text-base font-semibold text-slate-900">Set follow up visit</div>
                    <div id="consultFollowUpModalSubtitle" class="text-sm text-slate-500 mt-0.5">Select a future date and time slot.</div>
                </div>
                <button type="button" id="consultFollowUpClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>

            <div id="consultFollowUpGrid" class="flex-1 grid grid-cols-1 lg:grid-cols-[1.2fr_1fr] overflow-hidden">
                <div class="border-b lg:border-b-0 lg:border-r border-line flex flex-col overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-3 border-b border-line">
                        <button type="button" id="consultFollowUpPrevMonth" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">&larr;</button>
                        <div id="consultFollowUpMonthLabel" class="text-sm font-semibold text-slate-800">Month</div>
                        <button type="button" id="consultFollowUpNextMonth" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">&rarr;</button>
                    </div>
                    <div class="px-5 py-3 border-b border-slate-50">
                        <div class="grid grid-cols-7 gap-2 text-center text-xs text-slate-400">
                            <div>Sun</div>
                            <div>Mon</div>
                            <div>Tue</div>
                            <div>Wed</div>
                            <div>Thu</div>
                            <div>Fri</div>
                            <div>Sat</div>
                        </div>
                    </div>
                    <div class="flex-1 overflow-y-auto px-5 py-4">
                        <div id="consultFollowUpDateGrid" class="grid grid-cols-7 gap-2"></div>
                    </div>
                    <div id="consultFollowUpWalkInInfo" class="hidden px-5 py-3 border-t border-line text-center">
                        <div id="consultFollowUpWalkInInfoText" class="text-sm text-slate-700"></div>
                    </div>
                </div>

                <div id="consultFollowUpTimePanel" class="flex flex-col overflow-hidden">
                    <div class="px-5 py-4 border-b border-line">
                        <div class="text-base font-semibold text-slate-900">Time Slots</div>
                        <div id="consultFollowUpTimeHint" class="text-sm text-slate-500 mt-1">Select a date to view time slots.</div>
                    </div>
                    <div id="consultFollowUpTimeBody" class="flex-1 overflow-y-auto px-5 py-4">
                        <div class="text-center text-sm text-slate-400 py-8">Select a future date to load time slots.</div>
                    </div>
                    <div class="px-5 py-4 border-t border-line">
                        <div id="consultFollowUpSelectionMeta" class="text-sm text-slate-500 min-h-[1.2rem]">No follow-up schedule selected yet.</div>
                    </div>
                </div>
            </div>

            <div id="consultFollowUpReview" class="hidden px-5 py-4 border-t border-line max-h-[32vh] overflow-y-auto shrink-0">
                <div id="consultFollowUpExisting" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3">
                    <div id="consultFollowUpExistingLabel" class="text-xs font-semibold text-amber-700 mb-1.5"></div>
                    <ul id="consultFollowUpExistingList" class="space-y-1"></ul>
                </div>
                <div id="consultFollowUpReviewQuestion" class="hidden mt-3 text-sm font-semibold text-slate-800"></div>
            </div>

            <div class="flex items-center justify-between gap-3 px-5 py-4 border-t border-line bg-slate-50/60">
                <div id="consultFollowUpError" class="hidden rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"></div>
                <div class="ml-auto flex items-center gap-2">
                    <button type="button" id="consultFollowUpCancel" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                    <button type="button" id="consultFollowUpConfirm" class="rounded-xl border border-green-300 bg-green-600 px-5 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400">Confirm</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="consultVitalsModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px]">
    <div class="absolute inset-0 flex items-center justify-center px-4 py-6">
        <div class="w-full max-w-xl {{ $modalCard }} overflow-hidden">
            <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-start justify-between gap-3">
                <div>
                    <div class="text-base font-semibold text-slate-900">Record patient vitals</div>
                    <div class="text-xs text-slate-500 mt-1">You can save any of these fields now or close this modal to skip.</div>
                </div>
                <button type="button" id="consultVitalsClose" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div class="px-5 py-4 space-y-4">
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label for="consult_height_cm" class="block text-sm text-slate-600 mb-1">Height (cm)</label>
                        <input id="consult_height_cm" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Optional">
                    </div>
                    <div>
                        <label for="consult_weight_kg" class="block text-sm text-slate-600 mb-1">Weight (kg)</label>
                        <input id="consult_weight_kg" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Optional">
                    </div>
                    <div>
                        <label for="consult_blood_pressure" class="block text-sm text-slate-600 mb-1">Blood pressure</label>
                        <input id="consult_blood_pressure" type="text" maxlength="20" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Optional">
                    </div>
                    <div>
                        <label for="consult_temperature" class="block text-sm text-slate-600 mb-1">Temperature</label>
                        <input id="consult_temperature" type="number" step="0.1" min="0" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Optional">
                    </div>
                    <div class="md:col-span-2">
                        <label for="consult_pulse_rate" class="block text-sm text-slate-600 mb-1">Pulse rate</label>
                        <input id="consult_pulse_rate" type="number" step="1" min="0" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Optional">
                    </div>
                </div>
            </div>
            <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-end gap-2">
                <button type="button" id="consultVitalsSkip" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Skip
                </button>
                <button type="button" id="consultVitalsSave" class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    <span id="consultVitalsSaveSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    <span id="consultVitalsSaveLabel">Save vitals</span>
                </button>
            </div>
        </div>
    </div>
</div>

<div id="consultGenericConfirmOverlay" class="hidden fixed inset-0 z-[80] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-[18px] bg-white border border-slate-200 shadow-[0_20px_60px_rgba(15,23,42,0.35)] overflow-hidden">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div id="consultGenericConfirmIcon" class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                </div>
                <div>
                    <div id="consultGenericConfirmTitle" class="text-base font-semibold text-slate-900">Confirm action</div>
                    <div id="consultGenericConfirmMessage" class="text-sm text-slate-500 mt-0.5 leading-relaxed">Are you sure?</div>
                </div>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-end gap-2">
            <button type="button" id="consultGenericConfirmCancel" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancel
            </button>
            <button type="button" id="consultGenericConfirmOk" class="inline-flex items-center justify-center rounded-xl bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700">
                Confirm
            </button>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- Confirm Submission Modal --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div id="consultConfirmModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px]">
    <div class="absolute inset-0 flex items-center justify-center px-4 py-6">
        <div class="w-full max-w-2xl {{ $modalCard }} overflow-hidden">
            <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-start justify-between gap-3">
                <div>
                    <div class="text-base font-semibold text-slate-900">Review consultation before saving</div>
                    <div class="text-xs text-slate-500 mt-1">This will save the consultation notes and any prescription items listed below.</div>
                </div>
                <button type="button" id="consultConfirmClose" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div class="px-5 py-4 space-y-4 max-h-[70vh] overflow-y-auto">
                <div class="rounded-2xl border border-line bg-slate-50 px-4 py-3">
                    <div class="text-xs text-slate-400 mb-2">Consultation Notes</div>
                    <div class="space-y-3">
                        <div>
                            <div class="text-sm font-semibold text-slate-700">Diagnosis</div>
                            <div id="consultConfirmDiagnosis" class="mt-1 text-sm text-slate-700 whitespace-pre-line">-</div>
                        </div>
                        <div>
                            <div class="text-sm font-semibold text-slate-700">Treatment Notes</div>
                            <div id="consultConfirmTreatment" class="mt-1 text-sm text-slate-700 whitespace-pre-line">-</div>
                        </div>
                    </div>
                </div>
                <div class="rounded-2xl border border-line bg-slate-50 px-4 py-3">
                    <div class="text-xs text-slate-400 mb-2">Prescription Items</div>
                    <div id="consultConfirmPrescription" class="space-y-2 text-sm text-slate-700"></div>
                </div>
            </div>
            <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-end gap-2">
                <button type="button" id="consultConfirmCancel" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </button>
                <button type="button" id="consultConfirmSubmit" class="inline-flex items-center justify-center rounded-xl bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    Confirm Submit
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- Prescription Receipt Modal --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div id="rxReceiptModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] rounded-[18px] bg-white border border-slate-200 shadow-[0_20px_60px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-center justify-between shrink-0">
            <div>
                <div id="rxReceiptTitle" class="text-base font-semibold text-slate-900">Prescription Receipt</div>
                <div id="rxReceiptSubtitle" class="text-sm text-slate-500">Printable prescription slip.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="rxReceiptPrintBtn" class="inline-flex items-center gap-1.5 rounded-xl bg-green-700 px-3 py-2 text-sm font-semibold text-white hover:bg-green-800">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="rxReceiptCloseBtn" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
        </div>

        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="rxReceiptIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- Laboratory Result Preview Modal --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div id="consultLabResultModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] rounded-[18px] bg-white border border-slate-200 shadow-[0_20px_60px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-center justify-between shrink-0">
            <div>
                <div class="text-base font-semibold text-slate-900">Laboratory Result</div>
                <div id="consultLabResultSubtitle" class="text-sm text-slate-500">Laboratory result preview.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="consultLabResultPrintBtn" class="inline-flex items-center gap-1.5 rounded-xl bg-green-700 px-3 py-2 text-sm font-semibold text-white hover:bg-green-800">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="consultLabResultCloseBtn" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
        </div>

        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="consultLabResultIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- View Details and History Modal --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div id="doctorPrViewOverlay" class="hidden fixed inset-0 z-[60] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] rounded-[18px] bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)] flex flex-col">
        <div class="px-5 py-4 border-b border-line bg-gradient-to-r from-green-50/80 via-white to-white flex items-center justify-between shrink-0">
            <div>
                <div class="text-base font-semibold text-slate-900">Patient Details</div>
                <div id="doctorPrViewSubtitle" class="text-sm text-slate-500">View patient profile information.</div>
            </div>
            <button type="button" id="doctorPrViewClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>

        <div class="px-5 py-3 border-b border-line flex items-center gap-1.5 overflow-x-auto scrollbar-hidden shrink-0">
            <button type="button" class="doctor-pr-view-tab px-3 py-1.5 rounded-xl text-sm font-semibold border border-green-600 bg-green-600 text-white" data-view-tab="profile">Profile Info</button>
            <button type="button" class="doctor-pr-view-tab px-3 py-1.5 rounded-xl text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="verification">Type &amp; Verification</button>
            <button type="button" class="doctor-pr-view-tab px-3 py-1.5 rounded-xl text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="background">Medical Background</button>
            <button type="button" class="doctor-pr-view-tab px-3 py-1.5 rounded-xl text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="visits">Visit History</button>
            <button type="button" class="doctor-pr-view-tab px-3 py-1.5 rounded-xl text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="vitals">Vitals History</button>
            <button type="button" class="doctor-pr-view-tab px-3 py-1.5 rounded-xl text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="lab">Laboratory History</button>
            <button type="button" id="doctorPrViewTabDependentsBtn" class="doctor-pr-view-tab px-3 py-1.5 rounded-xl text-sm font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="dependents">Dependents</button>
        </div>

        <div id="doctorPrViewBody" class="p-5 overflow-y-auto flex-1">
            {{-- Profile Info Tab --}}
            <div id="doctorPrViewTabProfile" class="doctor-pr-view-tab-content h-[420px] overflow-y-auto">
                <div class="flex gap-2 mb-4">
                    <button type="button" id="doctorPrViewEditBtn" class="inline-flex items-center gap-1 text-sm font-semibold text-green-700 hover:text-green-800 transition-colors">
                        Edit Info
                    </button>
                </div>

                <div id="doctorPrViewProfileDisplay">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-5">
                        <div class="md:col-span-3 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Last name</label>
                                    <div id="prDetailLastname" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">First name</label>
                                    <div id="prDetailFirstname" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Middle name</label>
                                    <div id="prDetailMiddlename" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Sex</label>
                                    <div id="prDetailSex" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Birthdate</label>
                                    <div id="prDetailBirthdate" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Civil status</label>
                                    <div id="prDetailCivilStatus" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Nationality</label>
                                    <div id="prDetailNationality" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Occupation</label>
                                    <div id="prDetailOccupation" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm text-slate-600 mb-1">Address</label>
                                <div id="prDetailAddress" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">-</div>
                            </div>
                            <hr class="border-line">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">PHIC Number</label>
                                    <div id="prDetailPhic" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Emergency contact</label>
                                    <div id="prDetailEmergContact" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm text-slate-600 mb-1">Emergency contact number</label>
                                <div id="prDetailEmergNumber" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                                <div class="text-sm font-semibold text-slate-700 mb-3">Profile Photo</div>
                                <div class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                                    <div id="doctorPrViewProfilePic">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    </div>
                                </div>
                                <div class="mt-4 text-left">
                                    <label class="block text-sm text-slate-600 mb-1">Contact number</label>
                                    <div id="prDetailContact" class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="doctorPrViewProfileEdit" class="hidden">
                    <div id="doctorPrViewEditError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"></div>
                    <form id="doctorPrViewEditForm" class="grid grid-cols-1 md:grid-cols-5 gap-5">
                        <div class="md:col-span-3 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="doctorPrViewEditLastname" class="block text-sm text-slate-600 mb-1">Last name</label>
                                    <input id="doctorPrViewEditLastname" type="text" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                                <div>
                                    <label for="doctorPrViewEditFirstname" class="block text-sm text-slate-600 mb-1">First name</label>
                                    <input id="doctorPrViewEditFirstname" type="text" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                                <div>
                                    <label for="doctorPrViewEditMiddlename" class="block text-sm text-slate-600 mb-1">Middle name <span class="text-slate-400">(optional)</span></label>
                                    <input id="doctorPrViewEditMiddlename" type="text" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="N/A">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-sm text-slate-600 mb-1">Sex</label>
                                    <div class="flex items-center gap-4 pt-1">
                                        <label class="flex items-center gap-1.5 text-sm text-slate-700 cursor-pointer">
                                            <input type="radio" name="doctorPrViewEditSex" value="Male" class="rounded-full text-green-600 focus:ring-green-500"> Male
                                        </label>
                                        <label class="flex items-center gap-1.5 text-sm text-slate-700 cursor-pointer">
                                            <input type="radio" name="doctorPrViewEditSex" value="Female" class="rounded-full text-green-600 focus:ring-green-500"> Female
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <label for="doctorPrViewEditBirthdate" class="block text-sm text-slate-600 mb-1">Birthdate</label>
                                    <input id="doctorPrViewEditBirthdate" type="date" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                                <div>
                                    <label for="doctorPrViewEditCivilStatus" class="block text-sm text-slate-600 mb-1">Civil status</label>
                                    <select id="doctorPrViewEditCivilStatus" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                        <option value="">Select</option>
                                        <option value="Single">Single</option>
                                        <option value="Married">Married</option>
                                        <option value="Annulled">Annulled</option>
                                        <option value="Legally Separated">Legally Separated</option>
                                        <option value="Widowed">Widowed</option>
                                        <option value="Divorced">Divorced</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="doctorPrViewEditNationalitySelect" class="block text-sm text-slate-600 mb-1">Nationality</label>
                                    <div id="doctorPrViewEditNationalityField" class="flex gap-2">
                                        <select id="doctorPrViewEditNationalitySelect" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                            <option value="">None</option>
                                            <option value="Filipino">Filipino</option>
                                            <option value="__others__">Other/s specify</option>
                                        </select>
                                        <input id="doctorPrViewEditNationality" type="text" class="w-0 hidden rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Please specify">
                                    </div>
                                </div>
                                <div>
                                    <label for="doctorPrViewEditOccupation" class="block text-sm text-slate-600 mb-1">Occupation</label>
                                    <input id="doctorPrViewEditOccupation" type="text" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                            </div>
                            <div>
                                <label for="doctorPrViewEditAddress" class="block text-sm text-slate-600 mb-1">Address</label>
                                <textarea id="doctorPrViewEditAddress" rows="3" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none resize-y" placeholder="Street, barangay, municipality"></textarea>
                            </div>
                            <hr class="border-line">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="doctorPrViewEditPhilhealth" class="block text-sm text-slate-600 mb-1">PHIC Number</label>
                                    <input id="doctorPrViewEditPhilhealth" type="text" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="01-234567890-1" maxlength="14">
                                </div>
                                <div>
                                    <label for="doctorPrViewEditEmergencyContact" class="block text-sm text-slate-600 mb-1">Emergency contact</label>
                                    <input id="doctorPrViewEditEmergencyContact" type="text" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                            </div>
                            <div>
                                <label for="doctorPrViewEditEmergencyContactNumber" class="block text-sm text-slate-600 mb-1">Emergency contact number</label>
                                <input id="doctorPrViewEditEmergencyContactNumber" type="tel" inputmode="tel" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="+63 917 555 0123" maxlength="18">
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                                <div class="text-sm font-semibold text-slate-700 mb-3">Profile Photo</div>
                                <div id="doctorPrViewEditProfilePreview" class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </div>
                                <div class="mt-3">
                                    <label for="doctorPrViewEditProfileUpload" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-green-200 bg-green-50 text-sm font-semibold text-green-700 hover:bg-green-100 cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        Upload photo
                                    </label>
                                    <input id="doctorPrViewEditProfileUpload" type="file" accept="image/*" class="hidden">
                                </div>
                                <div class="mt-4 text-left">
                                    <label for="doctorPrViewEditContact" class="block text-sm text-slate-600 mb-1">Contact number</label>
                                    <input id="doctorPrViewEditContact" type="tel" inputmode="tel" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="+63 917 555 0123" maxlength="18">
                                </div>
                            </div>
                        </div>
                        <div class="md:col-span-5 flex items-center justify-end gap-2 pt-2 border-t border-line">
                            <button type="button" id="doctorPrViewEditCancel" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                            <button type="submit" id="doctorPrViewEditSave" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-green-600 text-white text-sm font-semibold hover:bg-green-700 transition-colors disabled:opacity-60 disabled:hover:bg-green-600">
                                <span id="doctorPrViewEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                <span id="doctorPrViewEditSaveLabel">Save changes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Type & Verification Tab --}}
            <div id="doctorPrViewTabVerification" class="hidden doctor-pr-view-tab-content min-h-[420px]">
                <div class="space-y-3">
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                        <div class="text-xs text-slate-400">Verification status</div>
                        <div id="doctorPrViewVerificationStatus" class="text-sm font-semibold text-slate-800 mt-1">-</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                        <div class="text-xs text-slate-400">Patient type</div>
                        <div id="doctorPrViewPatientType" class="text-sm font-semibold text-slate-800 mt-1">-</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                        <div class="text-xs text-slate-400">Verification ID</div>
                        <div id="doctorPrViewVerificationId" class="text-sm font-semibold text-slate-800 mt-1">-</div>
                    </div>
                </div>
            </div>

            <div id="doctorPrViewTabBackground" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            <div id="doctorPrViewTabVisits" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            <div id="doctorPrViewTabVitals" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            <div id="doctorPrViewTabLab" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            <div id="doctorPrViewTabDependents" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
        var appointmentSelect = document.getElementById('consult_appointment')
        var snapshotLoading = document.getElementById('consultSnapshotLoading')
        var safetyBox = document.getElementById('consultSafetyBox')
        var vitalsSummary = document.getElementById('consultVitalsSummary')
        var todayVitalsSummary = document.getElementById('consultTodayVitalsSummary')
        var vitalsFeedback = document.getElementById('consultVitalsFeedback')
        var diagnosisEl = document.getElementById('consult_diagnosis')
        var treatmentEl = document.getElementById('consult_treatment')
        var vitalsBtn = document.getElementById('consultVitalsBtn')
        var clearBtn = document.getElementById('consultClear')
        var saveBtn = document.getElementById('consultSave')
        var saveSpinner = document.getElementById('consultSaveSpinner')
        var saveLabel = document.getElementById('consultSaveLabel')
        var addMedBtn = document.getElementById('consultAddMedicine')
        var printBtn = document.getElementById('consultPrintReceipt')
        var acknowledgeEl = document.getElementById('consultAcknowledgeConflicts')
        var safetyModal = document.getElementById('consultSafetyModal')
        var safetyModalBody = document.getElementById('consultSafetyModalBody')
        var safetyModalClose = document.getElementById('consultSafetyModalClose')
        var safetyModalAck = document.getElementById('consultSafetyModalAcknowledge')
        var vitalsModal = document.getElementById('consultVitalsModal')
        var vitalsClose = document.getElementById('consultVitalsClose')
        var vitalsSkip = document.getElementById('consultVitalsSkip')
        var vitalsSave = document.getElementById('consultVitalsSave')
        var vitalsSaveSpinner = document.getElementById('consultVitalsSaveSpinner')
        var vitalsSaveLabel = document.getElementById('consultVitalsSaveLabel')
        var heightEl = document.getElementById('consult_height_cm')
        var weightEl = document.getElementById('consult_weight_kg')
        var bloodPressureEl = document.getElementById('consult_blood_pressure')
        var temperatureEl = document.getElementById('consult_temperature')
        var pulseRateEl = document.getElementById('consult_pulse_rate')
        var vitalsInitialValues = null
        var vitalsLoadRequestId = 0
        var clinicToday = @json(now()->toDateString());
        var clinicTimeZone = @json(config('app.timezone'));
        var confirmModal = document.getElementById('consultConfirmModal')
        var confirmClose = document.getElementById('consultConfirmClose')
        var confirmCancel = document.getElementById('consultConfirmCancel')
        var confirmSubmit = document.getElementById('consultConfirmSubmit')
        var confirmDiagnosis = document.getElementById('consultConfirmDiagnosis')
        var confirmTreatment = document.getElementById('consultConfirmTreatment')
        var confirmPrescription = document.getElementById('consultConfirmPrescription')
        var historyFilter = document.getElementById('consultHistoryFilter')
        var historyLoading = document.getElementById('consultHistoryLoading')
        var historyTimeline = document.getElementById('consultHistoryTimeline')

        var elPatientName = document.getElementById('consultPatientName')
        var elPatientMeta = document.getElementById('consultPatientMeta')
        var elPatientPhoto = document.getElementById('consultPatientPhoto')
        var elPatientSex = document.getElementById('consultPatientSex')
        var elApptDateTime = document.getElementById('consultApptDateTime')
        var elApptType = document.getElementById('consultApptType')
        var elApptServices = document.getElementById('consultApptServices')
        var elApptReason = document.getElementById('consultApptReason')
        var elServicesGrid = document.getElementById('consultServicesGrid')
        var elServicesSummary = document.getElementById('consultServicesSummary')
        var elServicesEmpty = document.getElementById('consultServicesEmpty')
        var consultAddServiceBtn = document.getElementById('consultAddServiceBtn')
        var consultServicesLockNote = document.getElementById('consultServicesLockNote')
        var elServicesScrollPrev = document.getElementById('consultServicesScrollPrev')
        var elServicesScrollNext = document.getElementById('consultServicesScrollNext')
        var elRxGrid = document.getElementById('consultRxGrid')
        var elRxEmpty = document.getElementById('consultRxEmpty')
        var elRxCount = document.getElementById('consultRxCount')
        var elRxScrollPrev = document.getElementById('consultRxScrollPrev')
        var elRxScrollNext = document.getElementById('consultRxScrollNext')
        var elPhone = document.getElementById('consultPatientPhone')
        var elEmail = document.getElementById('consultPatientEmail')
        var elAddress = document.getElementById('consultPatientAddress')
        var elBarangay = document.getElementById('consultPatientBarangay')
        var elDepStatus = document.getElementById('consultDependentStatus')
        var elParentName = document.getElementById('consultParentName')
        var elParentMeta = document.getElementById('consultParentMeta')
        var elAllergyDrug = document.getElementById('consultAllergyDrug')
        var elAllergyFood = document.getElementById('consultAllergyFood')
        var elConditions = document.getElementById('consultConditions')
        var elLastVisit = document.getElementById('consultLastVisit')
        var elTotalVisits = document.getElementById('consultTotalVisits')

        // Medicine selector modal elements
        var consultMedicineModal = document.getElementById('consultMedicineModal')
        var consultMedicineClose = document.getElementById('consultMedicineClose')
        var consultMedicineSearch = document.getElementById('consultMedicineSearch')
        var consultMedicineListBody = document.getElementById('consultMedicineListBody')
        var consultMedicineLoadMore = document.getElementById('consultMedicineLoadMore')
        var consultMedicineDetailBody = document.getElementById('consultMedicineDetailBody')
        var consultMedicineSelectedBody = document.getElementById('consultMedicineSelectedBody')
        var consultMedicineSelectedLabel = document.getElementById('consultMedicineSelectedLabel')
        var consultMedicineClearBtn = document.getElementById('consultMedicineClearBtn')
        var consultMedicineConfirmBtn = document.getElementById('consultMedicineConfirmBtn')
        var consultMedicineSearchTimer = null
        var followUpWrap = document.getElementById('consultFollowUpWrap')
        var followUpHint = document.getElementById('consultFollowUpHint')
        var followUpSummary = document.getElementById('consultFollowUpSummary')
        var followUpBtn = document.getElementById('consultFollowUpButton')
        var followUpModal = document.getElementById('consultFollowUpModal')
        var followUpModalTitle = document.getElementById('consultFollowUpModalTitle')
        var followUpModalSubtitle = document.getElementById('consultFollowUpModalSubtitle')
        var followUpClose = document.getElementById('consultFollowUpClose')
        var followUpCancel = document.getElementById('consultFollowUpCancel')
        var followUpPrevMonth = document.getElementById('consultFollowUpPrevMonth')
        var followUpNextMonth = document.getElementById('consultFollowUpNextMonth')
        var followUpMonthLabel = document.getElementById('consultFollowUpMonthLabel')
        var followUpDateGrid = document.getElementById('consultFollowUpDateGrid')
        var followUpTimeHint = document.getElementById('consultFollowUpTimeHint')
        var followUpTimeBody = document.getElementById('consultFollowUpTimeBody')
        var followUpSelectionMeta = document.getElementById('consultFollowUpSelectionMeta')
        var followUpError = document.getElementById('consultFollowUpError')
        var followUpReview = document.getElementById('consultFollowUpReview')
        var followUpExisting = document.getElementById('consultFollowUpExisting')
        var followUpExistingLabel = document.getElementById('consultFollowUpExistingLabel')
        var followUpExistingList = document.getElementById('consultFollowUpExistingList')
        var followUpReviewQuestion = document.getElementById('consultFollowUpReviewQuestion')
        var followUpConfirm = document.getElementById('consultFollowUpConfirm')
        var followUpGrid = document.getElementById('consultFollowUpGrid')
        var followUpTimePanel = document.getElementById('consultFollowUpTimePanel')
        var followUpWalkInInfo = document.getElementById('consultFollowUpWalkInInfo')
        var followUpWalkInInfoText = document.getElementById('consultFollowUpWalkInInfoText')

        var state = {
            doctorUserId: null,
            labRequesting: null,
            serviceAction: null,
            serviceDetailPivotId: null,
            appointmentId: null,
            patientId: null,
            patientRecord: null,
            parentUserId: null,
            transactionId: null,
            prescriptionId: null,
            existingItemIds: [],
            medicalBackground: [],
            medicalBackgroundLoaded: false,
            medicines: [],
            medicinesById: {},
            medicinePage: 1,
            medicinePerPage: 100,
            medicineHasMore: false,
            medicineSearchQuery: '',
            medicineLoading: false,
            medicineRequestId: 0,
            appointmentServices: [],
            appointmentServicesExpanded: false,
            labRequestByPivot: {},
            serviceCatalog: [],
            serviceCatalogById: {},
            serviceCatalogPage: 1,
            serviceCatalogPerPage: 50,
            serviceCatalogHasMore: false,
            serviceCatalogLoading: false,
            serviceCatalogQuery: '',
            serviceCatalogDept: '',
            serviceCatalogRequiresConsultation: '',
            serviceCatalogRequestId: 0,
            addServiceSelectedIds: [],
            addServiceSubmitting: false,
            history: [],
            historyLoaded: false,
            historyVitalsByAppointment: {},
            vitalsHistory: [],
            vitalsHistoryLoaded: false,
            todayVitals: null,
            todayVitalsLoaded: false,
            todayVitalsLoadFailed: false,
            lastSavedTransactionId: null,
            vitals: null,
            selectedMedicines: [],
            currentAppointmentType: '',
            currentAppointmentStatus: '',
            currentQueueStatus: '',
            currentDoctorId: null,
            currentReasonForVisit: '',
            followUpWalkInNote: '',
            followUpScheduledSummary: '',
            consultTab: 'services',
        }
        var followUpState = {
            mode: '',
            month: new Date(),
            selectedDate: '',
            selectedTime: '',
            doctorSchedules: [],
            availableDays: {},
            dayAppointments: [],
            monthAppointments: {},
            schedulesPromise: null,
            reviewed: false,
        }
        var successHideTimer = null

        // ═══════════════════════ PART 3 STEP 1: consultation tabs/drawer helpers ═══════════════════════
        var consultEmpty = document.getElementById('consultEmpty')
        var consultWorkspace = document.getElementById('consultWorkspace')
        var consultHistoryDrawer = document.getElementById('consultHistoryDrawer')
        var consultProgressEl = document.getElementById('consultProgress')
        var consultTabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-consult-tab]'))
        var consultPanels = Array.prototype.slice.call(document.querySelectorAll('[data-consult-panel]'))

        // Empty state when nobody is selected, workspace when someone is.
        function syncConsultView() {
            var has = !!state.appointmentId
            if (consultEmpty) consultEmpty.classList.toggle('hidden', has)
            if (consultWorkspace) consultWorkspace.classList.toggle('hidden', !has)
        }

        function setConsultTab(key) {
            if (['services', 'notes', 'rx'].indexOf(key) === -1) key = 'services'
            state.consultTab = key
            consultPanels.forEach(function (p) {
                p.classList.toggle('hidden', p.getAttribute('data-consult-panel') !== key)
            })
            var on = ['border-green-600', 'bg-green-600', 'text-white', 'shadow-[0_4px_12px_rgba(22,163,74,0.30)]']
            var off = ['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50']
            consultTabButtons.forEach(function (btn) {
                var active = btn.getAttribute('data-consult-tab') === key
                on.forEach(function (c) { btn.classList.toggle(c, active) })
                off.forEach(function (c) { btn.classList.toggle(c, !active) })
                btn.setAttribute('aria-selected', active ? 'true' : 'false')
            })
        }

        function setTabBadge(id, text, tone) {
            var el = document.getElementById(id)
            if (!el) return
            var tones = {
                amber: 'bg-amber-100 text-amber-700',
                green: 'bg-green-100 text-green-700',
                slate: 'bg-slate-100 text-slate-600'
            }
            el.textContent = text == null ? '' : String(text)
            el.className = 'inline-flex min-w-[1.25rem] h-5 items-center justify-center rounded-full px-1.5 text-[0.68rem] font-bold empty:hidden ' + (tones[tone] || tones.slate)
        }

        // The step badges and the chips in the submit bar read the same state.
        function renderConsultProgress() {
            var services = state.appointmentServices || []
            var pending = blockingServices().length
            var hasNotes = !!((diagnosisEl && String(diagnosisEl.value || '').trim()) || (treatmentEl && String(treatmentEl.value || '').trim()))
            var rxCount = (state.selectedMedicines || []).length

            setTabBadge('consultTabServicesBadge', services.length ? (pending ? pending : '\u2713') : '', pending ? 'amber' : 'green')
            setTabBadge('consultTabNotesBadge', hasNotes ? '\u2713' : '', 'green')
            setTabBadge('consultTabRxBadge', rxCount ? rxCount : '', 'green')

            if (!consultProgressEl) return
            function chip(goto, tone, text) {
                var tones = {
                    amber: 'border-amber-200 bg-amber-50 text-amber-700',
                    green: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                    slate: 'border-slate-200 bg-slate-50 text-slate-600'
                }
                return '<button type="button" data-consult-goto="' + goto + '" class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold transition-colors hover:brightness-95 ' + tones[tone] + '">' +
                    '<span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>' + escapeHtml(text) + '</button>'
            }
            consultProgressEl.innerHTML =
                chip('services', !services.length ? 'slate' : (pending ? 'amber' : 'green'),
                    !services.length ? 'No services' : (pending ? (pending + ' service' + (pending === 1 ? '' : 's') + ' left') : 'Services done')) +
                chip('notes', hasNotes ? 'green' : 'slate', hasNotes ? 'Notes added' : 'No notes yet') +
                chip('rx', rxCount ? 'green' : 'slate', rxCount ? (rxCount + ' medicine' + (rxCount === 1 ? '' : 's')) : 'No prescription')
        }

        // Wiring (everything here lives inside the workspace markup, so plain listeners are enough).
        consultTabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () { setConsultTab(btn.getAttribute('data-consult-tab')) })
        })
        Array.prototype.forEach.call(document.querySelectorAll('[data-consult-goto]'), function (btn) {
            btn.addEventListener('click', function () { setConsultTab(btn.getAttribute('data-consult-goto')) })
        })
        if (consultProgressEl) {
            consultProgressEl.addEventListener('click', function (e) {
                var chipBtn = e.target.closest('[data-consult-goto]')
                if (chipBtn) setConsultTab(chipBtn.getAttribute('data-consult-goto'))
            })
        }
        var consultEmptyPickBtn = document.getElementById('consultEmptyPickBtn')
        if (consultEmptyPickBtn) {
            consultEmptyPickBtn.addEventListener('click', function () {
                var pick = document.getElementById('consultAppointmentBtn')
                if (pick) pick.click()
            })
        }

        // History drawer
        function openConsultHistory() { if (consultHistoryDrawer) consultHistoryDrawer.classList.remove('hidden') }
        function closeConsultHistory() { if (consultHistoryDrawer) consultHistoryDrawer.classList.add('hidden') }
        var consultHistoryBtn = document.getElementById('consultHistoryBtn')
        var consultHistoryCloseBtn = document.getElementById('consultHistoryClose')
        var consultHistoryBackdrop = document.getElementById('consultHistoryBackdrop')
        if (consultHistoryBtn) consultHistoryBtn.addEventListener('click', openConsultHistory)
        if (consultHistoryCloseBtn) consultHistoryCloseBtn.addEventListener('click', closeConsultHistory)
        if (consultHistoryBackdrop) consultHistoryBackdrop.addEventListener('click', closeConsultHistory)
        if (!window.__consultHistoryEscBound) {
            window.__consultHistoryEscBound = true
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return
                var drawer = document.getElementById('consultHistoryDrawer')
                if (drawer && !drawer.classList.contains('hidden')) {
                    drawer.classList.add('hidden')
                    return
                }
                var modal = document.getElementById('consultVitalsModal')
                if (modal && !modal.classList.contains('hidden')) {
                    var closeButton = document.getElementById('consultVitalsClose')
                    if (closeButton) closeButton.click()
                }
            })
        }

        // Notes typed → the Notes step badge and the submit-bar chips follow.
        if (diagnosisEl) diagnosisEl.addEventListener('input', renderConsultProgress)
        if (treatmentEl) treatmentEl.addEventListener('input', renderConsultProgress)

        setConsultTab('services')

        function setVisible(el, visible) {
            if (!el) return
            if (visible) el.classList.remove('hidden')
            else el.classList.add('hidden')
        }

        function setText(el, text) {
            if (!el) return
            el.textContent = text || '-'
        }

        function setHtml(el, html) {
            if (!el) return
            el.innerHTML = html || ''
        }

        function formatLocalDateIso(date) {
            var d = date instanceof Date ? date : new Date(date)
            if (isNaN(d.getTime())) return ''
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
        }

        function recordedDateInClinicTimezone(value) {
            var date = new Date(value)
            if (isNaN(date.getTime())) return ''
            try {
                var parts = new Intl.DateTimeFormat('en-CA', {
                    timeZone: clinicTimeZone,
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                }).formatToParts(date)
                var dateParts = {}
                parts.forEach(function (part) {
                    dateParts[part.type] = part.value
                })
                return dateParts.year + '-' + dateParts.month + '-' + dateParts.day
            } catch (e) {
                return formatLocalDateIso(date)
            }
        }

        function localDateIso() {
            return formatLocalDateIso(new Date())
        }

        function isoFromDate(date) {
            return formatLocalDateIso(date)
        }

        function dayKeyFromDate(dateStr) {
            if (!dateStr) return ''
            var d = new Date(String(dateStr) + 'T00:00:00')
            if (isNaN(d.getTime())) return ''
            return ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'][d.getDay()] || ''
        }

        function minutesFromHHMM(timeStr) {
            var t = String(timeStr || '').slice(0, 5)
            if (!/^\d{2}:\d{2}$/.test(t)) return NaN
            var parts = t.split(':')
            return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10)
        }

        function hhmmFromMinutes(mins) {
            var total = parseInt(mins, 10)
            if (isNaN(total)) return ''
            return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0')
        }

        function escapeHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function clearSuccessTimer() {
            if (!successHideTimer) return
            clearTimeout(successHideTimer)
            successHideTimer = null
        }

        function setPrintVisible(visible) {
            if (!printBtn) return
            printBtn.classList.toggle('hidden', !visible)
        }

        function showSaveSuccess(message, allowPrint) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function setVitalsFeedback(message, type) {
            if (message && typeof showToast === 'function') showToast(message, type === 'error' ? 'error' : 'success')
        }

        function setVitalsModalError(message) {
            if (message && typeof showToast === 'function') {
                showToast(message, 'error')
            }
        }

        function setVitalsLoading(isLoading) {
            if (vitalsSave) vitalsSave.disabled = !!isLoading
            if (vitalsSaveSpinner) vitalsSaveSpinner.classList.toggle('hidden', !isLoading)
            if (vitalsSaveLabel) vitalsSaveLabel.textContent = isLoading ? 'Saving...' : 'Save vitals'
        }

        function modalValue(el) {
            return el ? String(el.value || '').trim() : ''
        }

        function getVitalsFormValues() {
            return [heightEl, weightEl, bloodPressureEl, temperatureEl, pulseRateEl].map(modalValue)
        }

        function hasUnsavedVitals() {
            return !!(vitalsInitialValues && JSON.stringify(getVitalsFormValues()) !== JSON.stringify(vitalsInitialValues))
        }

        function normalizeVitalPayload() {
            var payload = {
                height_cm: modalValue(heightEl),
                weight_kg: modalValue(weightEl),
                blood_pressure: modalValue(bloodPressureEl),
                temperature: modalValue(temperatureEl),
                pulse_rate: modalValue(pulseRateEl),
            }

            Object.keys(payload).forEach(function (key) {
                if (payload[key] === '') payload[key] = null
            })

            return payload
        }

        function applyVitalsToForm(vitals) {
            if (heightEl) heightEl.value = vitals && vitals.height_cm != null ? vitals.height_cm : ''
            if (weightEl) weightEl.value = vitals && vitals.weight_kg != null ? vitals.weight_kg : ''
            if (bloodPressureEl) bloodPressureEl.value = vitals && vitals.blood_pressure != null ? vitals.blood_pressure : ''
            if (temperatureEl) temperatureEl.value = vitals && vitals.temperature != null ? vitals.temperature : ''
            if (pulseRateEl) pulseRateEl.value = vitals && vitals.pulse_rate != null ? vitals.pulse_rate : ''
        }

        function formatVitalNumber(value) {
            if (value == null || value === '') return ''
            var num = Number(value)
            return isNaN(num) ? String(value) : String(num)
        }

        function renderVitalsSummary() {
            if (!vitalsSummary) return
            var vitals = state.vitals
            if (!vitals) {
                vitalsSummary.textContent = 'No vitals recorded yet.'
                return
            }

            var parts = []
            if (vitals.height_cm != null && vitals.height_cm !== '') parts.push('Height: ' + formatVitalNumber(vitals.height_cm) + ' cm')
            if (vitals.weight_kg != null && vitals.weight_kg !== '') parts.push('Weight: ' + formatVitalNumber(vitals.weight_kg) + ' kg')
            if (vitals.blood_pressure) parts.push('BP: ' + vitals.blood_pressure)
            if (vitals.temperature != null && vitals.temperature !== '') parts.push('Temp: ' + formatVitalNumber(vitals.temperature))
            if (vitals.pulse_rate != null && vitals.pulse_rate !== '') parts.push('Pulse: ' + formatVitalNumber(vitals.pulse_rate) + ' bpm')

            vitalsSummary.textContent = parts.length ? parts.join(' • ') : 'No vitals recorded yet. This step is optional.'
        }

        function renderTodayVitalsSummary() {
            if (!todayVitalsSummary) return
            if (!state.patientId) {
                todayVitalsSummary.textContent = "Select a patient to view today's vitals."
                return
            }
            if (!state.todayVitalsLoaded) {
                todayVitalsSummary.textContent = "Loading today's vitals..."
                return
            }
            if (state.todayVitalsLoadFailed) {
                todayVitalsSummary.textContent = "Unable to load today's vitals."
                return
            }

            var vitals = state.todayVitals
            if (!vitals) {
                todayVitalsSummary.textContent = 'No vitals recorded today.'
                return
            }

            var parts = []
            var recordedAt = formatRecordedAt(vitals.recorded_at || '')
            if (recordedAt && recordedAt !== '-') parts.push('Recorded: ' + recordedAt)
            if (vitals.height_cm != null && vitals.height_cm !== '') parts.push('Height: ' + formatVitalNumber(vitals.height_cm) + ' cm')
            if (vitals.weight_kg != null && vitals.weight_kg !== '') parts.push('Weight: ' + formatVitalNumber(vitals.weight_kg) + ' kg')
            if (vitals.blood_pressure) parts.push('BP: ' + vitals.blood_pressure)
            if (vitals.temperature != null && vitals.temperature !== '') parts.push('Temp: ' + formatVitalNumber(vitals.temperature) + ' °C')
            if (vitals.pulse_rate != null && vitals.pulse_rate !== '') parts.push('Pulse: ' + formatVitalNumber(vitals.pulse_rate) + ' bpm')
            todayVitalsSummary.replaceChildren()
            todayVitalsSummary.classList.add('space-y-1')
            if (!parts.length) {
                todayVitalsSummary.textContent = 'The latest vitals record has no values.'
                return
            }
            parts.forEach(function (part) {
                var line = document.createElement('div')
                line.textContent = part
                todayVitalsSummary.appendChild(line)
            })
        }

        function setSubmitLoading(isLoading) {
            if (saveBtn) saveBtn.disabled = !!isLoading
            if (saveSpinner) saveSpinner.classList.toggle('hidden', !isLoading)
            if (saveLabel) saveLabel.textContent = isLoading ? 'Processing...' : 'Submit consultation'
            if (confirmSubmit) confirmSubmit.disabled = !!isLoading
            if (saveBtn) saveBtn.classList.toggle('cursor-wait', !!isLoading)
            if (!isLoading) updateSubmitAvailability()
        }

        function syncAppointmentOptionLabel(option) {
            if (!option) return
            var baseLabel = option.getAttribute('data-label') || ''
            var status = normalizeString(option.getAttribute('data-status'))
            if (!baseLabel) {
                baseLabel = String(option.textContent || '')
                    .replace(/^\s*\[\s*Awaiting_payment\s*\]\s*/i, '')
                    .trim()
                option.setAttribute('data-label', baseLabel)
            }
            option.textContent = (status === 'awaiting_payment' ? '[ Awaiting_payment ] ' : '') + baseLabel
        }

        function formatAppointmentLabel(appt) {
            var patientName = formatName(appt && appt.patient)
            var dt = appt && appt.appointment_datetime ? String(appt.appointment_datetime) : ''
            var labelDate = dt ? dt.slice(0, 10) : '-'
            var labelTime = dt ? mhoFormatTime(dt) : '-'
            return patientName + ' - ' + labelDate + ' ' + labelTime
        }

        function appointmentStatusLabel(value) {
            var raw = String(value || '').trim()
            if (!raw) return '-'
            return raw.replace(/_/g, ' ').replace(/\b\w/g, function (ch) { return ch.toUpperCase() })
        }

        function appointmentStatusColor(statusKey) {
            var colors = {
                pending: 'bg-amber-50 text-amber-700 border-amber-200',
                confirmed: 'bg-blue-50 text-blue-700 border-blue-200',
                awaiting_payment: 'bg-green-50 text-green-700 border-green-100',
                completed: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                cancelled: 'bg-red-50 text-red-700 border-red-200',
                no_show: 'bg-slate-100 text-slate-600 border-slate-200',
                waiting: 'bg-amber-50 text-amber-700 border-amber-100',
                serving: 'bg-blue-50 text-blue-700 border-blue-100',
                done: 'bg-emerald-50 text-emerald-700 border-emerald-100',
                skipped: 'bg-orange-50 text-orange-700 border-orange-100',
                on_hold: 'bg-purple-50 text-purple-700 border-purple-100',
            }
            return colors[statusKey] || 'bg-slate-50 text-slate-600 border-line'
        }

        function renderAppointmentOption(appt) {
            if (!appt || !appointmentSelect) return ''
            var statusName = normalizeString(appt.status)
            var label = formatAppointmentLabel(appt)
            var apptType = appt.appointment_type || ''
            var queueStatus = appt.queue && appt.queue.status ? appt.queue.status : ''
            return '<option value="' + escapeHtml(appt.appointment_id) + '"' +
                ' data-status="' + escapeHtml(statusName) + '"' +
                ' data-label="' + escapeHtml(label) + '"' +
                ' data-appointment-type="' + escapeHtml(apptType) + '"' +
                ' data-queue-status="' + escapeHtml(queueStatus) + '">' +
                escapeHtml((statusName === 'awaiting_payment' ? '[ Awaiting_payment ] ' : '') + label) +
            '</option>'
        }

        function renderAppointmentCard(appt) {
            if (!appt) return ''
            var patientName = formatName(appt.patient)
            var dt = appt.appointment_datetime ? String(appt.appointment_datetime) : ''
            var apptTime = dt ? mhoFormatTime(dt) : '-'
            var apptDate = dt ? dt.slice(0, 10) : '-'
            var qStatus = normalizeString(appt.queue && appt.queue.status)
            var statusKey = qStatus || normalizeString(appt.status)
            var statusLabel = appointmentStatusLabel(statusKey)
            var statusColor = appointmentStatusColor(statusKey)
            var queueCode = appt.queue && appt.queue.queue_code ? appt.queue.queue_code : ''
            var services = Array.isArray(appt.services) ? appt.services : []
            var completedCount = 0
            var pendingCount = 0
            services.forEach(function (s) {
                var st = normalizeString(s && s.pivot && s.pivot.status)
                if (st === 'completed') completedCount++
                else if (st !== 'cancelled') pendingCount++
            })
            var labAwaiting = false
            var labComplete = false
            services.forEach(function (s) {
                var isLab = s && normalizeString(s.service_category) === 'laboratory'
                if (!isLab) return
                var lr = s.pivot && s.pivot.lab_request
                if (lr) {
                    var lrStatus = normalizeString(lr.status)
                    if (lrStatus === 'completed') labComplete = true
                    else if (lrStatus !== 'cancelled') labAwaiting = true
                } else {
                    var st = normalizeString(s.pivot && s.pivot.status)
                    if (st !== 'completed' && st !== 'cancelled') labAwaiting = true
                }
            })
            var labBadge = ''
            if (labAwaiting) {
                labBadge = '<span class="inline-flex items-center gap-0.5 rounded-full border border-sky-200 bg-sky-50 px-1.5 py-px text-xs font-semibold text-sky-700">' +
                    '<svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2"/><path d="M8.5 2h7"/><path d="M7 16h10"/></svg>' +
                    '<span>Awaiting Lab</span></span>'
            } else if (labComplete) {
                labBadge = '<span class="inline-flex items-center gap-0.5 rounded-full border border-purple-200 bg-purple-50 px-1.5 py-px text-xs font-semibold text-purple-700">' +
                    '<svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>' +
                    '<span>Lab Complete</span></span>'
            }
            var serviceBadges = services.length
                ? '<div class="mt-1.5 flex items-center gap-1.5">' +
                    '<span class="inline-flex items-center gap-0.5 rounded-full border border-emerald-200 bg-emerald-50 px-1.5 py-px text-xs font-semibold text-emerald-700">' +
                        '<svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>' +
                        '<span class="tabular-nums">' + completedCount + '</span> Completed</span>' +
                    '<span class="inline-flex items-center gap-0.5 rounded-full border border-amber-200 bg-amber-50 px-1.5 py-px text-xs font-semibold text-amber-700">' +
                        '<svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>' +
                        '<span class="tabular-nums">' + pendingCount + '</span> Pending</span>' +
                    labBadge +
                  '</div>'
                : ''
            return '' +
                '<button type="button" class="consult-appt-card text-left rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition-all hover:-translate-y-0.5 hover:border-green-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-green-200"' +
                    ' data-appointment-id="' + escapeHtml(appt.appointment_id) + '"' +
                    ' data-patient-name="' + escapeHtml(patientName) + '"' +
                    ' data-datetime="' + escapeHtml(apptDate + ' ' + apptTime) + '"' +
                    ' data-status="' + escapeHtml(statusKey) + '"' +
                    ' data-status-label="' + escapeHtml(statusLabel) + '">' +
                    '<div class="flex items-center justify-between gap-2 mb-2">' +
                        '<span class="inline-flex items-center gap-1.5 text-base font-bold text-slate-900">' +
                            '<svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="9" x2="20" y2="9"></line><line x1="4" y1="15" x2="20" y2="15"></line><line x1="10" y1="3" x2="8" y2="21"></line><line x1="16" y1="3" x2="14" y2="21"></line></svg>' +
                            (queueCode ? escapeHtml(queueCode) : '<span class="text-slate-300">-</span>') +
                        '</span>' +
                        '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border whitespace-nowrap ' + statusColor + '">' +
                            escapeHtml(statusLabel) +
                        '</span>' +
                    '</div>' +
                    '<div class="flex items-center gap-1.5 mt-1.5">' +
                        '<svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>' +
                        '<span class="text-sm text-slate-600 truncate">' + escapeHtml(patientName) + '</span>' +
                    '</div>' +
                    serviceBadges +
                    '<div class="flex items-center gap-1.5 mt-1.5 text-sm text-slate-500">' +
                        '<svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>' +
                        '<span>' + escapeHtml(apptTime) + '</span>' +
                    '</div>' +
                '</button>'
        }

        function appointmentMatchesCurrentScheduledSlot(appt) {
            if (!appt || normalizeString(appt.appointment_type) !== 'scheduled') return false
            if (normalizeString(appt.status) !== 'confirmed') return false
            if (!appt.appointment_datetime) return false
            var start = new Date(appt.appointment_datetime)
            if (isNaN(start.getTime())) return false
            var end = new Date(start.getTime() + (30 * 60 * 1000))
            var now = new Date()
            return now >= start && now < end
        }

        function findScheduledAppointmentForCurrentSlot(appointments) {
            return (appointments || []).find(function (appt) {
                return appointmentMatchesCurrentScheduledSlot(appt)
            }) || null
        }

        function refreshAppointmentOptions() {
            if (!appointmentSelect || !state.doctorUserId) return Promise.resolve()

            var currentSelectedId = String(appointmentSelect.value || '')
            var currentOption = null
            Array.prototype.slice.call(appointmentSelect.options).some(function (option) {
                if (String(option.value || '') === currentSelectedId) {
                    currentOption = option
                    return true
                }
                return false
            })
            var previousWasServing = !!(currentOption && normalizeString(currentOption.getAttribute('data-queue-status')) === 'serving')

            return api('{{ url('/api/appointments') }}?doctor_id=' + encodeURIComponent(String(state.doctorUserId)) + '&today_only=1&order=oldest&per_page=100')
                .then(function (resp) {
                    var appointments = getPaginatedData(resp).filter(function (appt) {
                        var status = normalizeString(appt && appt.status)
                        return status !== 'awaiting_payment' && status !== 'completed' && status !== 'cancelled' && status !== 'no_show'
                    })
                    var servingAppointment = appointments.find(function (appt) {
                        return normalizeString(appt && appt.queue && appt.queue.status) === 'serving'
                    }) || null
                    var scheduledSlotAppointment = servingAppointment ? null : findScheduledAppointmentForCurrentSlot(appointments)
                    var servingId = servingAppointment ? String(servingAppointment.appointment_id) : ''
                    var scheduledSlotId = scheduledSlotAppointment ? String(scheduledSlotAppointment.appointment_id) : ''
                    var currentStillExists = appointments.some(function (appt) {
                        return String(appt && appt.appointment_id) === currentSelectedId
                    })
                    var nextSelectedId = ''

                    if (previousWasServing) {
                        nextSelectedId = servingId || scheduledSlotId || ''
                    } else if (currentSelectedId && currentStillExists) {
                        nextSelectedId = currentSelectedId
                    } else {
                        nextSelectedId = servingId || scheduledSlotId || ''
                    }

                    if (scheduledSlotId && !servingId && String(currentSelectedId) !== scheduledSlotId) {
                        var scheduledPatientName = ''
                        var scheduledAppt = scheduledSlotAppointment
                        if (scheduledAppt && scheduledAppt.patient) {
                            scheduledPatientName = [scheduledAppt.patient.firstname, scheduledAppt.patient.lastname].filter(Boolean).join(' ')
                        }
                        var scheduledTime = scheduledAppt && scheduledAppt.appointment_datetime
                            ? mhoFormatTime(scheduledAppt.appointment_datetime)
                            : ''
                        if (typeof showToast === 'function') {
                            showToast('You have an appointment with ' + (scheduledPatientName || 'patient') + ' at ' + (scheduledTime || 'this time') + '.', 'info', 8000)
                        }
                    }

                    var optionsHtml = '<option value="">Select today&rsquo;s appointment</option>' +
                        appointments.map(renderAppointmentOption).join('')
                    appointmentSelect.innerHTML = optionsHtml
                    if (consultAppointmentModalGrid) {
                        consultAppointmentModalGrid.innerHTML = appointments.length
                            ? appointments.map(renderAppointmentCard).join('')
                            : '<div class="col-span-full flex flex-col items-center justify-center py-12 text-center">' +
                                '<div class="w-10 h-10 rounded-full bg-slate-50 border border-line flex items-center justify-center mb-2">' +
                                    '<svg class="w-5 h-5 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"></path><path d="M16 2v4"></path><rect width="18" height="18" x="3" y="4" rx="2"></rect><path d="M3 10h18"></path><path d="m15 16-3-3-3 3"></path></svg>' +
                                '</div>' +
                                '<p class="text-sm font-medium text-slate-500">No appointments available</p>' +
                                '<p class="text-xs text-slate-400 mt-0.5">There are no patients in today&rsquo;s queue.</p>' +
                            '</div>'
                    }
                    Array.prototype.slice.call(appointmentSelect.options).forEach(syncAppointmentOptionLabel)
                    appointmentSelect.value = nextSelectedId
                    updateAppointmentButtonDisplay()

                    if (String(state.appointmentId || '') !== String(nextSelectedId || '')) {
                        appointmentSelect.dispatchEvent(new Event('change', { bubbles: true }))
                    } else if (!nextSelectedId) {
                        resetWorkspace()
                    }
                })
        }

        function ensureConsultationQueueSync() {
            if (typeof window === 'undefined' || typeof window.Echo === 'undefined' || !window.Echo || !state.doctorUserId) return
            window.__doctorConsultationRefreshAppointments = function () {
                var activeSelect = document.getElementById('consult_appointment')
                if (!activeSelect) return
                refreshAppointmentOptions().catch(function () {})
            }

            if (window.__doctorConsultationQueueDoctorId !== state.doctorUserId) {
                try {
                    window.__doctorConsultationQueueDoctorId = state.doctorUserId
                    window.Echo.private('queue.' + state.doctorUserId)
                        .listen('.queue.updated', function () {
                            if (typeof window.__doctorConsultationRefreshAppointments === 'function') {
                                window.__doctorConsultationRefreshAppointments()
                            }
                        })
                } catch (e) {}
            }

            if (!window.__doctorConsultationAppointmentsListenerAttached) {
                try {
                    window.__doctorConsultationAppointmentsListenerAttached = true
                    window.Echo.private('appointments.all')
                        .listen('.appointment.updated', function () {
                            if (typeof window.__doctorConsultationRefreshAppointments === 'function') {
                                window.__doctorConsultationRefreshAppointments()
                            }
                            if (followUpModal && !followUpModal.classList.contains('hidden') && state.currentDoctorId) {
                                loadFollowUpDoctorSchedulesAndAvailability(state.currentDoctorId, followUpState.selectedDate || '')
                            }
                        })
                } catch (e) {}
            }
        }

        function badge(label, variant) {
            var cls = 'inline-flex items-center rounded-full border px-2 py-0.5 text-sm font-medium '
            if (variant === 'danger') cls += 'bg-red-50 border-red-200 text-red-700'
            else if (variant === 'warn') cls += 'bg-amber-50 border-amber-200 text-amber-800'
            else cls += 'bg-white border-slate-200 text-slate-700'
            return '<span class="' + cls + '">' + (label || '-') + '</span>'
        }

        function showSafetyModal(text) {
            if (safetyModalBody) safetyModalBody.textContent = text || ''
            setVisible(safetyModal, true)
        }

        function hideSafetyModal() {
            setVisible(safetyModal, false)
        }

        function openConfirmModal() {
            setVisible(confirmModal, true)
        }

        function closeConfirmModal() {
            setVisible(confirmModal, false)
        }

        var consultGenericConfirmOverlay = document.getElementById('consultGenericConfirmOverlay')
        var consultGenericConfirmTitleEl = document.getElementById('consultGenericConfirmTitle')
        var consultGenericConfirmMessageEl = document.getElementById('consultGenericConfirmMessage')
        var consultGenericConfirmOkBtn = document.getElementById('consultGenericConfirmOk')
        var consultGenericConfirmCancelBtn = document.getElementById('consultGenericConfirmCancel')
        var consultGenericConfirmCallback = null

        function closeGenericConfirm() {
            consultGenericConfirmCallback = null
            if (consultGenericConfirmOverlay) {
                consultGenericConfirmOverlay.classList.add('hidden')
                consultGenericConfirmOverlay.classList.remove('flex')
            }
        }

        function askConfirm(opts) {
            opts = opts || {}
            if (!consultGenericConfirmOverlay) {
                if (typeof opts.onConfirm === 'function') opts.onConfirm()
                return
            }
            if (consultGenericConfirmTitleEl) consultGenericConfirmTitleEl.textContent = opts.title || 'Confirm action'
            if (consultGenericConfirmMessageEl) consultGenericConfirmMessageEl.textContent = opts.message || 'Are you sure?'
            if (consultGenericConfirmOkBtn) {
                consultGenericConfirmOkBtn.textContent = opts.okText || 'Confirm'
                consultGenericConfirmOkBtn.className = 'inline-flex items-center justify-center rounded-xl px-3 py-2 text-sm font-semibold text-white ' + (opts.okClass || 'bg-green-600 hover:bg-green-700')
            }
            consultGenericConfirmCallback = opts.onConfirm || null
            consultGenericConfirmOverlay.classList.remove('hidden')
            consultGenericConfirmOverlay.classList.add('flex')
        }

        if (consultGenericConfirmOkBtn) {
            consultGenericConfirmOkBtn.addEventListener('click', function () {
                var cb = consultGenericConfirmCallback
                closeGenericConfirm()
                if (typeof cb === 'function') cb()
            })
        }
        if (consultGenericConfirmCancelBtn) {
            consultGenericConfirmCancelBtn.addEventListener('click', closeGenericConfirm)
        }
        if (consultGenericConfirmOverlay) {
            consultGenericConfirmOverlay.addEventListener('click', function (e) {
                if (e.target === consultGenericConfirmOverlay) closeGenericConfirm()
            })
        }

        function openVitalsModal() {
            if (!state.appointmentId) {
                if (typeof showToast === 'function') showToast('Select a patient first.', 'error')
                return
            }
            setVitalsModalError('')
            applyVitalsToForm(state.vitals)
            vitalsInitialValues = getVitalsFormValues()
            setVisible(vitalsModal, true)
        }

        function closeVitalsModal(force) {
            if (force !== true && vitalsSave && vitalsSave.disabled) {
                if (typeof showToast === 'function') showToast('Please wait for the vitals save to finish.', 'info')
                return false
            }
            if (force !== true && hasUnsavedVitals()) {
                if (!consultGenericConfirmOverlay || !consultGenericConfirmOkBtn || !consultGenericConfirmCancelBtn) {
                    if (typeof showToast === 'function') showToast('Unable to open the discard confirmation. Your vitals were kept.', 'error')
                    return false
                }
                askConfirm({
                    title: 'Discard unsaved vitals?',
                    message: 'You have unsaved changes to these vitals. Do you want to discard your input?',
                    okText: 'Discard changes',
                    okClass: 'bg-rose-600 hover:bg-rose-700',
                    onConfirm: function () { closeVitalsModal(true) },
                })
                return false
            }
            setVisible(vitalsModal, false)
            setVitalsModalError('')
            vitalsInitialValues = null
            return true
        }

        // === Medicine Selector Modal ===
        function openMedicineSelector() {
            setVisible(consultMedicineModal, true)
            if (consultMedicineSearch) consultMedicineSearch.value = ''
            renderMedicineDetail()
            renderSelectedMedicines()
            loadMedicines({
                reset: true,
                query: '',
            }).finally(function () {
                setTimeout(function () {
                    if (consultMedicineSearch) consultMedicineSearch.focus()
                }, 150)
            })
        }

        function closeMedicineSelector() {
            setVisible(consultMedicineModal, false)
            if (consultMedicineSearch) consultMedicineSearch.value = ''
            if (consultMedicineSearchTimer) clearTimeout(consultMedicineSearchTimer)
        }

        function renderMedicineLoadMore() {
            if (!consultMedicineLoadMore) return
            consultMedicineLoadMore.disabled = state.medicineLoading || !state.medicineHasMore
            consultMedicineLoadMore.textContent = (state.medicineHasMore && state.medicineLoading) ? 'Loading...' : (state.medicineHasMore ? 'See more' : '')
        }

        function renderMedicineList() {
            if (!consultMedicineListBody) return
            if (state.medicineLoading && !(state.medicines || []).length) {
                consultMedicineListBody.innerHTML = '<div class="text-sm text-slate-400 text-center py-6">Loading medicines...</div>'
                renderMedicineLoadMore()
                return
            }
            if (!(state.medicines || []).length) {
                consultMedicineListBody.innerHTML = '<div class="text-sm text-slate-400 text-center py-6">' + (state.medicineSearchQuery ? 'No medicines match your search.' : 'No medicines available.') + '</div>'
                renderMedicineLoadMore()
                return
            }
            var html = ''
            state.medicines.forEach(function (m) {
                var id = m.medicine_id
                var name = m.brand_name || m.generic_name || 'Unknown'
                var generic = m.generic_name ? '<span class="text-xs text-slate-400">' + escapeHtml(m.generic_name) + '</span>' : ''
                var isSelected = state.selectedMedicines.some(function (sm) { return String(sm.medicine_id) === String(id) })
                var selClasses = isSelected ? 'border-green-400 bg-green-50/60' : 'border-line hover:border-slate-300 hover:bg-slate-50'
                html += '<button type="button" class="med-item w-full text-left rounded-xl border px-3 py-2.5 transition-all duration-100 ' + selClasses + '" data-med-id="' + id + '">' +
                    '<div class="text-sm font-medium text-slate-800">' + escapeHtml(name) + '</div>' +
                    '<div class="mt-0.5 text-xs text-slate-500">' + (isSelected ? '<span class="text-green-700 font-medium">Selected</span> ' : '') + generic + '</div>' +
                '</button>'
            })
            consultMedicineListBody.innerHTML = html
            renderMedicineLoadMore()
        }

        function renderMedicineDetail(medicineId) {
            if (!consultMedicineDetailBody) return
            if (!medicineId) {
                consultMedicineDetailBody.removeAttribute('data-active-med-id')
                consultMedicineDetailBody.innerHTML = '<div class="text-sm text-slate-500">Select a medicine from the list to view details.</div>'
                return
            }
            var med = state.medicinesById[medicineId]
            if (!med) {
                consultMedicineDetailBody.removeAttribute('data-active-med-id')
                consultMedicineDetailBody.innerHTML = '<div class="text-sm text-slate-500">Medicine not found.</div>'
                return
            }
            consultMedicineDetailBody.setAttribute('data-active-med-id', String(medicineId))
            var name = med.brand_name || med.generic_name || 'Unknown'
            var generic = med.generic_name || '-'
            var indications = med.indications || '-'
            var contra = med.contraindications || '-'
            var dosageForm = med.dosage_form || '-'
            var strength = med.strength || '-'

            var existing = state.selectedMedicines.filter(function (m) { return String(m.medicine_id) === String(medicineId) })
            var existingData = existing.length ? existing[0] : null
            var dosage = existingData && existingData.dosage ? escapeHtml(String(existingData.dosage).replace(/"/g, '&quot;')) : ''
            var frequency = existingData && existingData.frequency ? escapeHtml(String(existingData.frequency).replace(/"/g, '&quot;')) : ''
            var duration = existingData && existingData.duration ? escapeHtml(String(existingData.duration).replace(/"/g, '&quot;')) : ''
            var instructions = existingData && existingData.instructions ? escapeHtml(String(existingData.instructions).replace(/"/g, '&quot;')) : ''

            consultMedicineDetailBody.innerHTML =
                '<div class="rounded-xl border border-line bg-white p-4 space-y-2.5">' +
                    '<div class="text-sm font-semibold text-slate-800">' + escapeHtml(name) + '</div>' +
                    '<div class="grid grid-cols-2 gap-2 text-sm">' +
                        '<div><span class="text-slate-400">Generic:</span><br><span class="text-slate-700">' + escapeHtml(generic) + '</span></div>' +
                        '<div><span class="text-slate-400">Dosage Form:</span><br><span class="text-slate-700">' + escapeHtml(dosageForm) + '</span></div>' +
                        '<div><span class="text-slate-400">Strength:</span><br><span class="text-slate-700">' + escapeHtml(strength) + '</span></div>' +
                    '</div>' +
                    '<div class="text-sm"><span class="text-slate-400">Indications:</span><br><span class="text-slate-600">' + escapeHtml(indications) + '</span></div>' +
                    '<div class="text-sm"><span class="text-slate-400">Contraindications:</span><br><span class="text-slate-600">' + escapeHtml(contra) + '</span></div>' +
                    '<div class="border-t border-line pt-2.5 mt-1">' +
                        '<div class="text-xs text-slate-400 mb-2">Prescription Details</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-2">' +
                            '<div>' +
                                '<label class="block text-xs text-slate-500 mb-0.5">Dosage</label>' +
                                '<input type="text" class="rx-input-dosage w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-300 focus:outline-none focus:ring-2 focus:ring-green-200 focus:border-green-300" placeholder="e.g. 500mg" value="' + dosage + '">' +
                            '</div>' +
                            '<div>' +
                                '<label class="block text-xs text-slate-500 mb-0.5">Frequency</label>' +
                                '<input type="text" class="rx-input-frequency w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-300 focus:outline-none focus:ring-2 focus:ring-green-200 focus:border-green-300" placeholder="e.g. 3x/day" value="' + frequency + '">' +
                            '</div>' +
                            '<div>' +
                                '<label class="block text-xs text-slate-500 mb-0.5">Duration</label>' +
                                '<input type="text" class="rx-input-duration w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-300 focus:outline-none focus:ring-2 focus:ring-green-200 focus:border-green-300" placeholder="e.g. 7 days" value="' + duration + '">' +
                            '</div>' +
                            '<div>' +
                                '<label class="block text-xs text-slate-500 mb-0.5">Instructions</label>' +
                                '<input type="text" class="rx-input-instructions w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-300 focus:outline-none focus:ring-2 focus:ring-green-200 focus:border-green-300" placeholder="e.g. After meals" value="' + instructions + '">' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="pt-1">' +
                        '<button type="button" class="med-item-add w-full rounded-lg px-3 py-1.5 text-sm font-semibold text-white bg-green-600 hover:bg-green-700 border border-green-500">Select this medicine</button>' +
                    '</div>' +
                '</div>'
        }

        function renderSelectedMedicines() {
            if (!consultMedicineSelectedBody || !consultMedicineSelectedLabel) return
            var meds = state.selectedMedicines || []
            if (meds.length === 0) {
                consultMedicineSelectedLabel.classList.add('hidden')
                consultMedicineSelectedBody.innerHTML = ''
                return
            }
            consultMedicineSelectedLabel.classList.remove('hidden')
            var html = ''
            meds.forEach(function (m) {
                html += '<div class="flex items-center justify-between rounded-xl border border-green-200 bg-green-50/40 px-3 py-2">' +
                    '<button type="button" class="med-selected-item min-w-0 flex-1 text-left" data-med-id="' + escapeHtml(m.medicine_id) + '">' +
                        '<div class="text-sm font-medium text-slate-700 truncate hover:text-green-700">' + escapeHtml(m.medicine_name) + '</div>' +
                        '<div class="text-xs text-slate-400">Click to view details</div>' +
                    '</button>' +
                    '<button type="button" class="med-item-remove text-xs font-semibold text-red-500 hover:text-red-700 underline shrink-0 ml-2" data-med-id="' + escapeHtml(m.medicine_id) + '">Remove</button>' +
                '</div>'
            })
            consultMedicineSelectedBody.innerHTML = html
        }

        var consultAddServiceModal = document.getElementById('consultAddServiceModal')
        var consultAddServiceSearch = document.getElementById('consultAddServiceSearch')
        var consultAddServiceDept = document.getElementById('consultAddServiceDept')
        var consultAddServiceDeptDisplay = document.getElementById('consultAddServiceDeptDisplay')
        var consultAddServiceConsult = document.getElementById('consultAddServiceConsult')
        var consultAddServiceDeptPickerOverlay = document.getElementById('consultAddServiceDeptPickerOverlay')
        var consultAddServiceDeptPickerSearch = document.getElementById('consultAddServiceDeptPickerSearch')
        var consultAddServiceDeptPickerListBody = document.getElementById('consultAddServiceDeptPickerListBody')
        var consultAddServiceDeptPickerClose = document.getElementById('consultAddServiceDeptPickerClose')
        var consultAddServiceDeptPickerCancel = document.getElementById('consultAddServiceDeptPickerCancel')
        var consultAddServiceDeptPickerClear = document.getElementById('consultAddServiceDeptPickerClear')
        var consultAddServiceDeptOptions = []
        var consultAddServiceListBody = document.getElementById('consultAddServiceListBody')
        var consultAddServiceListLabel = document.getElementById('consultAddServiceListLabel')
        var consultAddServiceLoadMore = document.getElementById('consultAddServiceLoadMore')
        var consultAddServiceClose = document.getElementById('consultAddServiceClose')
        var consultAddServiceCancel = document.getElementById('consultAddServiceCancel')
        var consultAddServiceConfirm = document.getElementById('consultAddServiceConfirm')
        var consultAddServiceSelectedLabel = document.getElementById('consultAddServiceSelectedLabel')
        var consultAddServiceError = document.getElementById('consultAddServiceError')
        var consultAddServiceSearchTimer = null

        var EDITABLE_APPOINTMENT_STATUSES = ['confirmed', 'awaiting_payment']

        function canEditAppointmentServices() {
            if (!state.appointmentId) return false
            return EDITABLE_APPOINTMENT_STATUSES.indexOf(normalizeString(state.currentAppointmentStatus)) !== -1
        }

        function apiErrorMessage(err, fallback) {
            var body = err && err.body ? String(err.body) : ''
            if (body) {
                try {
                    var parsed = JSON.parse(body)
                    if (parsed && parsed.message) return parsed.message
                } catch (e) {}
            }
            return fallback || 'Something went wrong.'
        }

        function adoptAppointmentServices(appt) {
            if (!appt || !Array.isArray(appt.services)) return
            state.appointmentServices = appt.services
            if (appt.status) {
                state.currentAppointmentStatus = appt.status
                syncSelectedAppointmentStatus(appt.status)
            }
            renderAppointmentServices()
            renderConsultServices()
            updateSubmitAvailability()
        }

        function setAddServiceError(message) {
            if (!consultAddServiceError) return
            if (message) {
                consultAddServiceError.textContent = message
                consultAddServiceError.classList.remove('hidden')
            } else {
                consultAddServiceError.textContent = ''
                consultAddServiceError.classList.add('hidden')
            }
        }

        function serviceCatalogCategoryBadge(service) {
            var cat = normalizeString(service && service.service_category)
            if (cat === 'laboratory') {
                return '<span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700">Laboratory</span>'
            }
            if (cat === 'consultation') {
                return '<span class="inline-flex items-center rounded-full border border-violet-200 bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700">Consultation</span>'
            }
            return ''
        }

        function serviceCatalogDeptBadge(service) {
            var dept = service && service.service_dept ? String(service.service_dept).trim() : ''
            if (!dept) return ''
            return '<span class="inline-flex items-center rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">' + escapeHtml(dept) + ' Department</span>'
        }

        function addServiceDisplayName(service) {
            return (service && (service.service_name || service.name)) || ('Service #' + (service && service.service_id))
        }

        function serviceAlreadyOnAppointment(serviceId) {
            var id = String(serviceId)
            return (state.appointmentServices || []).some(function (s) {
                return s && String(s.service_id) === id
            })
        }

        function serviceCatalogHasFilters() {
            return !!(state.serviceCatalogQuery || state.serviceCatalogDept || state.serviceCatalogRequiresConsultation !== '')
        }

        function renderAddServiceDeptPickerList() {
            if (!consultAddServiceDeptPickerListBody) return
            var query = String(consultAddServiceDeptPickerSearch ? consultAddServiceDeptPickerSearch.value : '').trim().toLowerCase()
            var rows = query
                ? consultAddServiceDeptOptions.filter(function (d) { return d.toLowerCase().indexOf(query) !== -1 })
                : consultAddServiceDeptOptions
            if (!rows.length) {
                consultAddServiceDeptPickerListBody.innerHTML = '<div class="py-8 text-center text-sm text-slate-400">' +
                    (query ? 'No department matches that search.' : 'No departments available for this selection.') + '</div>'
                return
            }
            var current = String(state.serviceCatalogDept || '').toLowerCase()
            var html = ''
            rows.forEach(function (dept) {
                var isSel = current !== '' && current === dept.toLowerCase()
                html += '<button type="button" class="w-full flex items-center gap-2 rounded-xl border px-3 py-2 text-left transition-colors cons-dept-option ' +
                    (isSel ? 'border-teal-400 bg-teal-50 ring-1 ring-teal-200' : 'border-slate-200 bg-white hover:border-teal-300 hover:bg-teal-50/40') +
                    '" data-dept="' + escapeHtml(dept) + '">' +
                    '<span class="flex-1 min-w-0 truncate text-sm text-slate-700">' + escapeHtml(dept) + '</span>' +
                    (isSel ? '<span class="shrink-0 text-xs font-semibold text-teal-600">Selected</span>' : '') +
                '</button>'
            })
            consultAddServiceDeptPickerListBody.innerHTML = html
            Array.prototype.forEach.call(consultAddServiceDeptPickerListBody.querySelectorAll('.cons-dept-option'), function (btn) {
                btn.onclick = function () {
                    setAddServiceDept(this.getAttribute('data-dept') || '')
                    closeAddServiceDeptPicker()
                }
            })
        }

        function setAddServiceDept(dept) {
            var next = String(dept || '').trim()
            state.serviceCatalogDept = next
            if (consultAddServiceDept) consultAddServiceDept.value = next
            if (consultAddServiceDeptDisplay) consultAddServiceDeptDisplay.value = next
            loadServiceCatalog({ reset: true, query: state.serviceCatalogQuery })
        }

        function openAddServiceDeptPicker() {
            if (consultAddServiceDeptPickerSearch) consultAddServiceDeptPickerSearch.value = ''
            if (consultAddServiceDeptPickerOverlay) {
                consultAddServiceDeptPickerOverlay.classList.remove('hidden')
                consultAddServiceDeptPickerOverlay.classList.add('flex')
            }
            if (consultAddServiceDeptPickerListBody) {
                consultAddServiceDeptPickerListBody.innerHTML = '<div class="py-8 text-center text-sm text-slate-400">Loading departments&hellip;</div>'
            }
            return api('{{ url('/api/services') }}?is_active=1&category=laboratory&with_departments=1&per_page=1')
                .then(function (resp) {
                    consultAddServiceDeptOptions = (resp && Array.isArray(resp.departments)) ? resp.departments : []
                    renderAddServiceDeptPickerList()
                })
                .catch(function () {
                    consultAddServiceDeptOptions = []
                    renderAddServiceDeptPickerList()
                })
        }

        function closeAddServiceDeptPicker() {
            if (consultAddServiceDeptPickerOverlay) {
                consultAddServiceDeptPickerOverlay.classList.add('hidden')
                consultAddServiceDeptPickerOverlay.classList.remove('flex')
            }
        }

        function renderAddServiceLoadMore() {
            if (!consultAddServiceLoadMore) return
            consultAddServiceLoadMore.disabled = state.serviceCatalogLoading || !state.serviceCatalogHasMore
            consultAddServiceLoadMore.textContent = (state.serviceCatalogHasMore && state.serviceCatalogLoading)
                ? 'Loading...'
                : (state.serviceCatalogHasMore ? 'See more' : '')
        }

        function renderAddServiceCatalog() {
            if (!consultAddServiceListBody) return
            var items = state.serviceCatalog || []
            if (consultAddServiceListLabel) {
                if (state.serviceCatalogQuery) {
                    consultAddServiceListLabel.textContent = 'Search Results'
                } else if (state.serviceCatalogDept || state.serviceCatalogRequiresConsultation !== '') {
                    consultAddServiceListLabel.textContent = 'Filtered Services'
                } else {
                    consultAddServiceListLabel.textContent = 'Service List'
                }
            }
            if (state.serviceCatalogLoading && !items.length) {
                consultAddServiceListBody.innerHTML = '<div class="text-sm text-slate-400 text-center py-6">Loading services...</div>'
                renderAddServiceLoadMore()
                return
            }
            if (!items.length) {
                consultAddServiceListBody.innerHTML = '<div class="text-sm text-slate-400 text-center py-6">' +
                    (serviceCatalogHasFilters() ? 'No services match your search.' : 'No services available.') + '</div>'
                renderAddServiceLoadMore()
                return
            }
            var html = ''
            items.forEach(function (s) {
                var id = String(s.service_id)
                var selected = state.addServiceSelectedIds.indexOf(id) !== -1
                var already = serviceAlreadyOnAppointment(id)
                var badges = serviceCatalogCategoryBadge(s) + serviceCatalogDeptBadge(s)
                var price = (s.price !== null && s.price !== undefined && s.price !== '') ? formatCurrency(s.price) : ''
                var rowCls = already
                    ? 'border-line bg-slate-50/70 opacity-60 cursor-not-allowed'
                    : (selected ? 'border-teal-400 bg-teal-50/60' : 'border-line hover:border-slate-300 hover:bg-slate-50')
                var tag = already
                    ? '<span class="text-xs font-semibold text-slate-400">Already added</span>'
                    : (selected ? '<span class="text-xs font-semibold text-teal-700">Selected</span>' : '')
                html += '<button type="button" class="add-service-item w-full text-left rounded-xl border px-3 py-2.5 transition-all duration-100 ' + rowCls + '" ' +
                        'data-add-service-id="' + escapeHtml(id) + '"' + (already ? ' disabled' : '') + '>' +
                    '<div class="flex items-start justify-between gap-3">' +
                        '<div class="min-w-0">' +
                            '<div class="text-sm font-medium text-slate-800">' + escapeHtml(String(addServiceDisplayName(s))) + '</div>' +
                            (badges ? '<div class="mt-1.5 flex flex-wrap gap-1">' + badges + '</div>' : '') +
                        '</div>' +
                        '<div class="flex flex-shrink-0 flex-col items-end gap-0.5">' +
                            (price ? '<span class="text-sm font-semibold text-slate-700">' + price + '</span>' : '') +
                            tag +
                        '</div>' +
                    '</div>' +
                    ((s.description || '') ? '<div class="mt-1 text-xs leading-snug text-slate-400 line-clamp-2">' + escapeHtml(String(s.description)) + '</div>' : '') +
                '</button>'
            })
            consultAddServiceListBody.innerHTML = html
            renderAddServiceLoadMore()
        }

        function updateAddServiceConfirmState() {
            if (!consultAddServiceConfirm) return
            var ids = state.addServiceSelectedIds || []
            consultAddServiceConfirm.disabled = !ids.length || state.addServiceSubmitting
            consultAddServiceConfirm.textContent = state.addServiceSubmitting
                ? 'Adding...'
                : (ids.length > 1 ? ('Add ' + ids.length + ' Labs') : 'Add Laboratory')
            if (consultAddServiceSelectedLabel) {
                if (!ids.length) {
                    consultAddServiceSelectedLabel.textContent = 'No services selected.'
                } else if (ids.length === 1) {
                    var only = state.serviceCatalogById[ids[0]]
                    consultAddServiceSelectedLabel.textContent = 'Selected: ' + (only ? addServiceDisplayName(only) : ('Service #' + ids[0]))
                } else {
                    consultAddServiceSelectedLabel.textContent = ids.length + ' services selected.'
                }
            }
        }

        function loadServiceCatalog(opts) {
            opts = opts || {}
            var reset = !!opts.reset
            if (reset) {
                state.serviceCatalog = []
                state.serviceCatalogById = {}
                state.serviceCatalogPage = 1
                state.serviceCatalogHasMore = false
                state.serviceCatalogQuery = normalizeString(opts.query || '')
            }
            if (state.serviceCatalogLoading) return Promise.resolve(false)
            state.serviceCatalogLoading = true
            var requestId = ++state.serviceCatalogRequestId
            var page = reset ? 1 : (state.serviceCatalogPage + 1)
            var url = '{{ url('/api/services') }}?is_active=1&category=laboratory&sort=name_asc&per_page=' +
                state.serviceCatalogPerPage + '&page=' + page
            if (state.serviceCatalogQuery) url += '&search=' + encodeURIComponent(state.serviceCatalogQuery)
            if (state.serviceCatalogDept) url += '&dept=' + encodeURIComponent(state.serviceCatalogDept)
            if (state.serviceCatalogRequiresConsultation !== '') url += '&requires_consultation=' + encodeURIComponent(state.serviceCatalogRequiresConsultation)
            if (reset) renderAddServiceCatalog()
            renderAddServiceLoadMore()
            return api(url).then(function (resp) {
                if (requestId !== state.serviceCatalogRequestId) return false
                state.serviceCatalogLoading = false
                var rows = getPaginatedData(resp)
                state.serviceCatalogPage = (resp && resp.current_page) ? Number(resp.current_page) : page
                state.serviceCatalogHasMore = !!(resp && resp.next_page_url)
                state.serviceCatalog = reset ? rows : (state.serviceCatalog || []).concat(rows)
                ;(state.serviceCatalog || []).forEach(function (s) {
                    if (s && s.service_id !== null && s.service_id !== undefined) {
                        state.serviceCatalogById[String(s.service_id)] = s
                    }
                })
                renderAddServiceCatalog()
                updateAddServiceConfirmState()
                return true
            }).catch(function () {
                if (requestId !== state.serviceCatalogRequestId) return false
                state.serviceCatalogLoading = false
                state.serviceCatalogHasMore = false
                if (reset) state.serviceCatalog = []
                renderAddServiceCatalog()
                setAddServiceError('Unable to load the service list.')
                return false
            })
        }

        function openAddServiceModal() {
            if (!state.appointmentId) {
                if (typeof showToast === 'function') showToast('Select a patient first.', 'error')
                return
            }
            if (!canEditAppointmentServices()) {
                if (typeof showToast === 'function') showToast('Services can no longer be changed for this visit.', 'error')
                return
            }
            state.addServiceSelectedIds = []
            state.serviceCatalogDept = ''
            state.serviceCatalogRequiresConsultation = ''
            setAddServiceError('')
            updateAddServiceConfirmState()
            if (consultAddServiceSearch) consultAddServiceSearch.value = ''
            if (consultAddServiceDept) consultAddServiceDept.value = ''
            if (consultAddServiceDeptDisplay) consultAddServiceDeptDisplay.value = ''
            if (consultAddServiceConsult) consultAddServiceConsult.value = ''
            setVisible(consultAddServiceModal, true)
            loadServiceCatalog({ reset: true, query: '' }).then(function () {
                setTimeout(function () {
                    if (consultAddServiceSearch) consultAddServiceSearch.focus()
                }, 150)
            })
        }

        function closeAddServiceModal() {
            setVisible(consultAddServiceModal, false)
            state.addServiceSelectedIds = []
            state.addServiceSubmitting = false
            closeAddServiceDeptPicker()
            if (consultAddServiceSearchTimer) {
                clearTimeout(consultAddServiceSearchTimer)
                consultAddServiceSearchTimer = null
            }
            setAddServiceError('')
        }

        function selectAddService(serviceId) {
            var id = String(serviceId)
            if (!id || serviceAlreadyOnAppointment(id)) return
            var index = state.addServiceSelectedIds.indexOf(id)
            if (index === -1) {
                state.addServiceSelectedIds.push(id)
            } else {
                state.addServiceSelectedIds.splice(index, 1)
            }
            setAddServiceError('')
            renderAddServiceCatalog()
            updateAddServiceConfirmState()
        }

        function confirmAddService() {
            var ids = (state.addServiceSelectedIds || []).slice()
            if (!ids.length || state.addServiceSubmitting || !state.appointmentId) return Promise.resolve(false)
            state.addServiceSubmitting = true
            setAddServiceError('')
            updateAddServiceConfirmState()

            var url = '{{ url('/api/appointments') }}/' + encodeURIComponent(String(state.appointmentId)) + '/services'
            var appointment = null
            var added = 0

            var step = function (index) {
                if (index >= ids.length) return Promise.resolve(true)
                return api(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ service_id: Number(ids[index]) })
                }).then(function (data) {
                    if (data && data.appointment) appointment = data.appointment
                    added += 1
                    return step(index + 1)
                })
            }

            return step(0).then(function () {
                state.addServiceSubmitting = false
                closeAddServiceModal()
                adoptAppointmentServices(appointment)
                if (typeof showToast === 'function') {
                    showToast(added === 1
                        ? 'Service added to the appointment.'
                        : (added + ' services added to the appointment.'), 'success')
                }
                return true
            }).catch(function (err) {
                state.addServiceSubmitting = false
                updateAddServiceConfirmState()
                if (appointment) adoptAppointmentServices(appointment)
                setAddServiceError(apiErrorMessage(err, 'Unable to add the service.'))
                return false
            })
        }

        function removeAppointmentService(pivotId) {
            if (!pivotId || !state.appointmentId || state.serviceAction === pivotId) return Promise.resolve(false)
            state.serviceAction = pivotId
            renderConsultServices()
            return api('{{ url('/api/appointments') }}/' + encodeURIComponent(String(state.appointmentId)) +
                '/services/' + encodeURIComponent(String(pivotId)), {
                method: 'DELETE',
                headers: { 'Accept': 'application/json' }
            }).then(function (data) {
                state.serviceAction = null
                adoptAppointmentServices(data && data.appointment)
                if (typeof showToast === 'function') {
                    showToast((data && data.message) || 'Service removed from the appointment.', 'success')
                }
                return true
            }).catch(function (err) {
                state.serviceAction = null
                renderConsultServices()
                if (typeof showToast === 'function') {
                    showToast(apiErrorMessage(err, 'Unable to remove the service.'), 'error')
                }
                return false
            })
        }

        if (consultAddServiceBtn) {
            consultAddServiceBtn.addEventListener('click', openAddServiceModal)
        }
        if (consultAddServiceClose) {
            consultAddServiceClose.addEventListener('click', closeAddServiceModal)
        }
        if (consultAddServiceCancel) {
            consultAddServiceCancel.addEventListener('click', closeAddServiceModal)
        }
        if (consultAddServiceConfirm) {
            consultAddServiceConfirm.addEventListener('click', confirmAddService)
        }
        if (consultAddServiceModal) {
            consultAddServiceModal.addEventListener('click', function (e) {
                if (e.target === consultAddServiceModal) closeAddServiceModal()
            })
        }
        if (consultAddServiceListBody) {
            consultAddServiceListBody.addEventListener('click', function (e) {
                var row = e.target.closest('[data-add-service-id]')
                if (!row || row.disabled) return
                selectAddService(row.getAttribute('data-add-service-id'))
            })
        }
        if (consultAddServiceLoadMore) {
            consultAddServiceLoadMore.addEventListener('click', function () {
                if (state.serviceCatalogLoading || !state.serviceCatalogHasMore) return
                loadServiceCatalog({ reset: false })
            })
        }
        if (consultAddServiceSearch) {
            consultAddServiceSearch.addEventListener('input', function () {
                var value = consultAddServiceSearch.value || ''
                if (consultAddServiceSearchTimer) clearTimeout(consultAddServiceSearchTimer)
                consultAddServiceSearchTimer = setTimeout(function () {
                    consultAddServiceSearchTimer = null
                    loadServiceCatalog({ reset: true, query: value })
                }, 250)
            })
        }
        if (consultAddServiceConsult) {
            consultAddServiceConsult.addEventListener('change', function () {
                state.serviceCatalogRequiresConsultation = String(consultAddServiceConsult.value || '')
                loadServiceCatalog({ reset: true, query: state.serviceCatalogQuery })
            })
        }
        if (consultAddServiceDeptDisplay) {
            consultAddServiceDeptDisplay.addEventListener('click', function () { openAddServiceDeptPicker() })
        }
        if (consultAddServiceDeptPickerClose) {
            consultAddServiceDeptPickerClose.addEventListener('click', function () { closeAddServiceDeptPicker() })
        }
        if (consultAddServiceDeptPickerCancel) {
            consultAddServiceDeptPickerCancel.addEventListener('click', function () { closeAddServiceDeptPicker() })
        }
        if (consultAddServiceDeptPickerClear) {
            consultAddServiceDeptPickerClear.addEventListener('click', function () {
                setAddServiceDept('')
                closeAddServiceDeptPicker()
            })
        }
        if (consultAddServiceDeptPickerSearch) {
            consultAddServiceDeptPickerSearch.addEventListener('input', function () { renderAddServiceDeptPickerList() })
        }

        function api(url, options) {
            if (!window.apiFetch) {
                return Promise.reject(new Error('API client is not available.'))
            }
            return window.apiFetch(url, options || {})
                .then(function (res) {
                    if (!res.ok) {
                        return res.text().then(function (txt) {
                            var err = new Error('Request failed')
                            err.status = res.status
                            err.body = txt
                            throw err
                        })
                    }
                    return res.json()
                })
        }

        function formatName(user) {
            if (!user) return '-'
            var parts = []
            if (user.firstname) parts.push(user.firstname)
            if (user.middlename) parts.push(user.middlename)
            if (user.lastname) parts.push(user.lastname)
            var name = parts.join(' ').trim()
            return name || (user.email || '-')
        }

        function setPatientPhoto(patient) {
            if (!elPatientPhoto) return
            var imgUrl = patient && patient.prof_path_url ? String(patient.prof_path_url).trim() : ''
            if (imgUrl) {
                elPatientPhoto.innerHTML = '<img src="' + imgUrl.replace(/"/g, '&quot;') + '" alt="Patient photo" class="w-full h-full object-cover">'
            } else {
                elPatientPhoto.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
            }
        }

        function medicineDisplayName(med) {
            if (!med) return '-'
            var generic = med.generic_name || ''
            var brand = med.brand_name || ''
            if (generic && brand) return generic + ' (' + brand + ')'
            return generic || brand || ('Medicine #' + (med.medicine_id || ''))
        }

        function computeAgeFromBirthdate(birthdate) {
            if (!birthdate) return ''
            var d = new Date(birthdate)
            if (isNaN(d.getTime())) return ''
            var now = new Date()
            var years = now.getFullYear() - d.getFullYear()
            var m = now.getMonth() - d.getMonth()
            if (m < 0 || (m === 0 && now.getDate() < d.getDate())) years--
            return years >= 0 ? String(years) : ''
        }

        function normalizeString(v) {
            return (v || '').toString().toLowerCase()
        }

        function getPaginatedData(resp) {
            if (!resp) return []
            if (Array.isArray(resp)) return resp
            if (Array.isArray(resp.data)) return resp.data
            return []
        }

        function renderAppointmentServices() {
            if (!elApptServices) return
            var services = state.appointmentServices || []
            if (!services.length) {
                elApptServices.textContent = '-'
                return
            }

            var MAX = 3
            var showAll = state.appointmentServicesExpanded === true
            var visible = showAll ? services : services.slice(0, MAX)

            var badgesHtml = visible.map(function (s) {
                var name = s.service_name || s.name || (s.service_id != null ? ('Service #' + s.service_id) : '')
                var st = consultServiceStatus(s)
                return '<span class="inline-flex items-center rounded-lg border px-2 py-1 text-xs font-medium ' + st.cls + '">' +
                    '<span class="max-w-[11rem] truncate">' + escapeHtml(String(name)) + '</span>' +
                    '</span>'
            }).join('')

            var toggleHtml = ''
            if (services.length > MAX) {
                if (showAll) {
                    toggleHtml = '<div class="pt-1"><button type="button" class="inline text-green-700 underline underline-offset-2 hover:text-green-800" data-expand-services="less">show less</button></div>'
                } else {
                    toggleHtml = '<div class="pt-1"><button type="button" class="inline text-green-700 underline underline-offset-2 hover:text-green-800" data-expand-services="more">+' + escapeHtml(String(services.length - MAX)) + ' more</button></div>'
                }
            }

            elApptServices.innerHTML = '<div class="flex flex-wrap gap-1.5">' + badgesHtml + '</div>' + toggleHtml
        }

        var consultServiceStatusMeta = {
            pending:      { label: 'Pending',      cls: 'bg-slate-100 text-slate-600 border-slate-200' },
            in_progress:  { label: 'In Progress',  cls: 'bg-blue-50 text-blue-700 border-blue-200' },
            awaiting_lab: { label: 'Awaiting Lab', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
            completed:    { label: 'Completed',    cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
            cancelled:    { label: 'Cancelled',    cls: 'bg-rose-50 text-rose-700 border-rose-200' },
        }

        function consultServiceStatus(service) {
            var st = normalizeString(service && service.pivot && service.pivot.status)
            return consultServiceStatusMeta[st] || consultServiceStatusMeta.pending
        }

        function blockingServices() {
            var services = state.appointmentServices || []
            return services.filter(function (s) {
                var st = normalizeString(s && s.pivot && s.pivot.status)
                if (st === 'completed' || st === 'cancelled') return false
                var cat = normalizeString(s.service_category)
                if (cat === 'laboratory' && s.requires_consultation !== true) return false
                return true
            })
        }

        function isAppointmentSubmittable() {
            return !!state.appointmentId && blockingServices().length === 0
        }

        // ═══════════════════════ PART 3 STEP 2: updateSubmitAvailability ═══════════════════════
        function updateSubmitAvailability() {
            syncConsultView()
            renderConsultProgress()
            if (!saveBtn) return
            var canSubmit = isAppointmentSubmittable()
            var hint = ''
            if (state.consultationSubmitted) {
                hint = 'This consultation has already been submitted for this appointment.'
            } else if (!state.appointmentId) {
                hint = 'Select a patient to begin.'
            } else if (!canSubmit) {
                var pending = blockingServices().length
                hint = 'Finish ' + pending + ' more service' + (pending === 1 ? '' : 's') + ' before submitting.'
            }
            saveBtn.classList.toggle('consult-btn-gated', !!hint)
            saveBtn.title = hint

            var hintEl = document.getElementById('consultSubmitHint')
            if (hintEl) {
                hintEl.textContent = hint || 'Everything is ready. Review your notes, then submit.'
                hintEl.className = 'text-sm ' + (hint ? 'text-slate-600' : 'text-green-700 font-medium')
            }
        }

        function updateAddServiceAvailability() {
            var canEdit = canEditAppointmentServices()
            if (consultAddServiceBtn) {
                consultAddServiceBtn.disabled = !canEdit || !!state.addServiceSubmitting
                consultAddServiceBtn.classList.toggle('hidden', !canEdit)
                consultAddServiceBtn.classList.toggle('inline-flex', canEdit)
            }
            if (consultServicesLockNote) {
                setVisible(consultServicesLockNote, !canEdit && !!state.appointmentId)
            }
        }

        function renderConsultServices() {
            if (!elServicesGrid) return
            var services = state.appointmentServices || []
            setVisible(elServicesEmpty, !services.length)
            setVisible(elServicesSummary, !!services.length)

            if (!services.length) {
                elServicesGrid.innerHTML = ''
                updateConsultServicesArrows()
                updateAddServiceAvailability()
                updateSubmitAvailability()
                return
            }

            var canRemoveServices = canEditAppointmentServices() && services.length > 1

            var totalPrice = 0
            var statusCounts = {}
            services.forEach(function (s) {
                var st = normalizeString(s && s.pivot && s.pivot.status)
                if (!consultServiceStatusMeta[st]) st = 'pending'
                statusCounts[st] = (statusCounts[st] || 0) + 1
                var price = parseFloat(s.price)
                if (!isNaN(price)) totalPrice += price
            })

            // ═══════════════════════ PART 3 STEP 6(a): summary ═══════════════════════
            var doneCount = statusCounts.completed || 0
            var pct = Math.round((doneCount / services.length) * 100)
            elServicesSummary.innerHTML =
                '<div class="flex flex-wrap items-center justify-between gap-3">' +
                    '<div class="text-sm text-slate-600"><span class="font-semibold text-slate-900 tabular-nums">' + doneCount + ' of ' + services.length + '</span> services completed</div>' +
                    '<div class="text-sm text-slate-600">Total fee <span class="font-semibold text-slate-900">' + formatCurrency(totalPrice) + '</span></div>' +
                '</div>' +
                '<div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-green-500 transition-all" style="width:' + pct + '%"></div></div>'

            elServicesGrid.innerHTML = services.map(function (s) {
                var name = s.service_name || s.name || (s.service_id != null ? ('Service #' + s.service_id) : '')
                var desc = s.description || ''
                var cat = s.service_category || ''
                var dept = s.service_dept || ''
                var duration = parseInt(s.duration_minutes, 10)
                var price = formatCurrency(s.price)
                var status = consultServiceStatus(s)
                var metaLine = [cat, dept].filter(Boolean).join(' · ')
                var requiresLab = s.requires_consultation === true
                var svcStatus = normalizeString(s.pivot && s.pivot.status)
                var svcCategory = normalizeString(s.service_category)
                var pivotId = String(s.pivot && s.pivot.id)
                var serviceBusy = state.serviceAction === pivotId
                var labReq = (s.pivot && s.pivot.lab_request) || null
                if (!labReq && state.labRequestByPivot && state.labRequestByPivot[pivotId]) {
                    labReq = { lab_request_id: state.labRequestByPivot[pivotId], lab_result: null }
                }
                var labRequested = svcStatus === 'awaiting_lab'
                var labBusy = state.labRequesting === pivotId
                var canRemoveService = canRemoveServices && svcStatus === 'pending' && !serviceBusy && !labReq
                var actionHtml = ''
                if (svcCategory === 'consultation') {
                    if (svcStatus === 'pending') {
                        actionHtml = '<span role="button" tabindex="0" data-start-consult="' + escapeHtml(pivotId) + '" class="inline-flex items-center gap-1 rounded-lg bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>' +
                            ' Start Consultation</span>'
                    } else if (svcStatus === 'in_progress') {
                        actionHtml = '<span role="button" tabindex="0" data-finish-consult="' + escapeHtml(pivotId) + '" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-200">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>' +
                            ' Finish Consultation</span>'
                    }
                } else if (svcCategory === 'laboratory' && requiresLab) {
                    var labRequestId = labReq && labReq.lab_request_id ? String(labReq.lab_request_id) : ''
                    var labHasResult = !!(labReq && labReq.lab_result && labReq.lab_result.lab_result_id)
                    if (svcStatus === 'pending') {
                        if (serviceBusy) {
                            actionHtml = '<span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-500">Updating…</span>'
                        } else if (labBusy) {
                            actionHtml = '<span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-500">Requesting…</span>'
                        } else {
                            actionHtml = '<span role="button" tabindex="0" data-request-lab="' + escapeHtml(pivotId) + '" class="inline-flex items-center gap-1 rounded-lg bg-teal-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-200">' +
                                '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 2v7.5L4.5 19a2.5 2.5 0 0 0 2.5 2.5h10a2.5 2.5 0 0 0 2.5-2.5L13.5 9.5V2"/><path d="M8.5 2h7"/></svg>' +
                                ' Request Lab</span>' +
                                '<span role="button" tabindex="0" data-skip-lab="' + escapeHtml(pivotId) + '" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-200">' +
                                '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>' +
                                ' Skip Lab</span>'
                        }
                    } else if (labRequested) {
                        if (labHasResult && labRequestId) {
                            actionHtml = '<span role="button" tabindex="0" data-view-lab-result="' + escapeHtml(labRequestId) + '" class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-200">' +
                                '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>' +
                                ' See result</span>' +
                                '<span role="button" tabindex="0" data-complete-lab="' + escapeHtml(pivotId) + '" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-200">' +
                                '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>' +
                                ' Complete Lab</span>'
                        } else {
                            actionHtml = '<span class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Lab requested</span>'
                        }
                    }
                } else if (svcCategory === 'laboratory' && !requiresLab) {
                    if (svcStatus !== 'completed' && svcStatus !== 'cancelled') {
                        actionHtml = '<span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-500">Proceeds to laboratory</span>'
                    }
                }

                // ═══════════════════════ PART 3 STEP 6(b): card ═══════════════════════
                return '' +
                    '<div role="button" tabindex="0" data-service-card-id="' + escapeHtml(String(s.service_id)) + '" class="flex w-full cursor-pointer flex-col rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm transition-all hover:-translate-y-0.5 hover:border-green-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-green-200">' +
                        '<div class="flex items-start justify-between gap-2">' +
                            '<span class="text-sm font-semibold leading-snug text-slate-900 line-clamp-2">' + escapeHtml(String(name)) + '</span>' +
                            '<div class="flex shrink-0 items-center gap-1.5">' +
                                '<span class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold ' + status.cls + '">' + status.label + '</span>' +
                                (canRemoveService
                                    ? '<span role="button" tabindex="0" data-remove-service="' + escapeHtml(pivotId) + '" title="Remove this service" aria-label="Remove this service" class="inline-flex h-6 w-6 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-400 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-200">' +
                                        '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>' +
                                      '</span>'
                                    : '') +
                            '</div>' +
                        '</div>' +
                        '<div class="mt-1 truncate text-xs text-slate-500">' + escapeHtml(metaLine || 'General service') + '</div>' +
                        '<div class="mt-2 flex items-center gap-2 text-xs text-slate-500">' +
                            (duration > 0 ? '<span>' + duration + ' min</span>' : '') +
                            (duration > 0 && price !== '-' ? '<span class="text-slate-300">\u2022</span>' : '') +
                            (price !== '-' ? '<span class="font-semibold text-slate-700">' + price + '</span>' : '') +
                        '</div>' +
                        (desc ? '<div class="mt-2 text-xs leading-snug text-slate-500 line-clamp-2">' + escapeHtml(String(desc)) + '</div>' : '') +
                        '<div class="mt-auto flex min-h-[2.25rem] flex-wrap items-center justify-end gap-1.5 border-t border-slate-100 pt-3 mt-3">' + (actionHtml || '') + '</div>' +
                    '</div>'
            }).join('')
            updateConsultServicesArrows()
            updateSubmitAvailability()
            updateAddServiceAvailability()
        }

        function syncSelectedAppointmentStatus(status) {
            if (!appointmentSelect) return
            var option = appointmentSelect.options[appointmentSelect.selectedIndex]
            if (!option) return
            option.setAttribute('data-status', status || '')
            syncAppointmentOptionLabel(option)
            updateAppointmentButtonDisplay()
        }

        function updateServiceStatus(pivotId, newStatus) {
            if (!pivotId || state.serviceAction === pivotId) return Promise.resolve(false)
            state.serviceAction = pivotId
            renderConsultServices()
            return api('{{ url('/api/appointment-services') }}/' + encodeURIComponent(pivotId) + '/status', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ status: newStatus })
            }).then(function (data) {
                state.serviceAction = null
                var updated = data && data.id != null ? data : null
                if (updated) {
                    ;(state.appointmentServices || []).forEach(function (s) {
                        if (s && s.pivot && String(s.pivot.id) === pivotId) {
                            s.pivot.status = updated.status || newStatus
                        }
                    })
                    if (updated.appointment && updated.appointment.status) {
                        state.currentAppointmentStatus = updated.appointment.status
                        syncSelectedAppointmentStatus(updated.appointment.status)
                    }
                    renderConsultServices()
                    var meta = consultServiceStatusMeta[newStatus]
                    var doneLabel = newStatus === 'in_progress'
                        ? 'Consultation started.'
                        : newStatus === 'completed'
                            ? 'Service completed.'
                            : meta
                                ? 'Service status updated to "' + meta.label + '".'
                                : 'Service status updated.'
                    if (typeof showToast === 'function') showToast(doneLabel, 'success')
                    return true
                }
                renderConsultServices()
                return false
            }).catch(function (err) {
                state.serviceAction = null
                renderConsultServices()
                var msg = err && err.body ? err.body : 'Unable to update service.'
                try { var p = JSON.parse(msg); if (p && p.message) msg = p.message } catch (e) {}
                if (typeof showToast === 'function') showToast(msg, 'error')
                return false
            })
        }

        function startConsultation(pivotId) {
            if (!pivotId || state.serviceAction === pivotId) return Promise.resolve(false)
            var others = (state.appointmentServices || []).filter(function (s) {
                return s && s.pivot && String(s.pivot.id) !== String(pivotId)
                    && normalizeString(s.pivot.status) === 'in_progress'
            })
            var resetOps = others.map(function (s) {
                var pid = String(s.pivot.id)
                return api('{{ url('/api/appointment-services') }}/' + encodeURIComponent(pid) + '/status', {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ status: 'pending' })
                }).then(function () {
                    s.pivot.status = 'pending'
                    return true
                }).catch(function () {
                    return false
                })
            })
            return Promise.all(resetOps).then(function () {
                renderConsultServices()
                return updateServiceStatus(pivotId, 'in_progress')
            })
        }

        // ═══════════════════════ PART 3 STEP 3: resetWorkspace adds setConsultTab ═══════════════════════
        function resetWorkspace() {
            state.appointmentId = null
            state.patientId = null
            state.patientRecord = null
            state.parentUserId = null
            state.transactionId = null
            state.prescriptionId = null
            state.existingItemIds = []
            state.lastSavedTransactionId = null
            state.medicalBackground = []
            state.medicalBackgroundLoaded = false
            state.history = []
            state.historyLoaded = false
            state.vitalsHistory = []
            state.vitalsHistoryLoaded = false
            state.vitals = null
            state.appointmentServices = []
            state.appointmentServicesExpanded = false
            state.servicesSelected = {}
            state.labRequestByPivot = {}
            state.addServiceSelectedIds = []
            state.addServiceSubmitting = false
            state.serviceCatalogDept = ''
            state.currentAppointmentType = ''
            state.currentAppointmentStatus = ''
            state.currentQueueStatus = ''
            state.currentQueueId = null
            state.currentDoctorId = null
            state.currentReasonForVisit = ''
            state.followUpWalkInNote = ''
            state.followUpScheduledSummary = ''
            state.consultationSubmitted = false
            setText(elPatientName, '-')
            setText(elPatientMeta, '-')
            setPatientPhoto(null)
            setText(elPatientSex, '-')
            setText(elApptDateTime, '-')
            setText(elApptType, '-')
            renderAppointmentServices()
            renderConsultServices()
            setText(elApptReason, '-')
            setText(elPhone, '-')
            setText(elEmail, '-')
            setText(elAddress, '-')
            setText(elDepStatus, '-')
            setText(elParentName, '')
            setText(elParentMeta, '')
            setHtml(elAllergyDrug, '')
            setHtml(elAllergyFood, '')
            setHtml(elConditions, '')
            setText(elLastVisit, '-')
            setText(elTotalVisits, '-')
            if (diagnosisEl) diagnosisEl.value = ''
            if (treatmentEl) treatmentEl.value = ''
            state.selectedMedicines = []
            renderPrescriptionSummary()
            if (historyTimeline) historyTimeline.innerHTML = ''
            setVisible(safetyBox, false)
            setVitalsFeedback('')
            renderVitalsSummary()
            applyVitalsToForm(null)
            if (acknowledgeEl) acknowledgeEl.checked = false
            setPrintVisible(false)
            clearSuccessTimer()
            resetFollowUpState()
            updateFollowUpAction()
            setConsultTab('services')
        }

        function ensureRow(item) {
            if (item && item.medicine_id) {
                var med = state.medicinesById[item.medicine_id]
                var exists = state.selectedMedicines.some(function (m) { return m.medicine_id === item.medicine_id })
                if (exists) return
                state.selectedMedicines.push({
                    medicine_id: item.medicine_id,
                    medicine_name: med ? medicineDisplayName(med) : ('Medicine #' + item.medicine_id),
                    dosage: item.dosage || '',
                    frequency: item.frequency || '',
                    duration: item.duration || '',
                    instructions: item.instructions || '',
                    item_id: item.item_id || null,
                })
                renderPrescriptionSummary()
                renderSafety()
            }
        }

        function getPrescriptionRows() {
            return (state.selectedMedicines || []).map(function (m) {
                return {
                    medicine_id: m.medicine_id || '',
                    medicine_name: m.medicine_name || '',
                    dosage: m.dosage || '',
                    frequency: m.frequency || '',
                    duration: m.duration || '',
                    instructions: m.instructions || '',
                }
            }).filter(function (r) {
                return r.medicine_id
            })
        }

        // ═══════════════════════ PART 3 STEP 5: renderPrescriptionSummary ═══════════════════════
        function renderPrescriptionSummary() {
            renderConsultProgress()
            if (!elRxGrid) return
            var meds = state.selectedMedicines || []
            setVisible(elRxEmpty, !meds.length)
            if (elRxCount) elRxCount.textContent = meds.length + (meds.length === 1 ? ' medicine' : ' medicines')
            if (!meds.length) {
                elRxGrid.innerHTML = ''
                updatePrescriptionArrows()
                return
            }
            elRxGrid.innerHTML = meds.map(function (m) {
                var name = m.medicine_name || 'Unknown'
                function pill(v) { return v ? '<span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">' + escapeHtml(String(v)) + '</span>' : '' }
                var pills = pill(m.dosage) + pill(m.frequency) + pill(m.duration)
                return '<button type="button" data-rx-card-id="' + escapeHtml(String(m.medicine_id)) + '" class="w-full rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm transition-all hover:-translate-y-0.5 hover:border-green-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-green-200">' +
                    '<div class="flex items-start gap-3">' +
                        '<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-green-100 bg-green-50 text-green-600">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/></svg>' +
                        '</span>' +
                        '<div class="min-w-0 flex-1">' +
                            '<div class="truncate text-sm font-semibold text-slate-900">' + escapeHtml(String(name)) + '</div>' +
                            '<div class="mt-2 flex flex-wrap gap-1.5">' + (pills || '<span class="text-xs text-slate-400">No dosage details yet</span>') + '</div>' +
                            (m.instructions ? '<div class="mt-2 text-xs leading-snug text-slate-500">' + escapeHtml(String(m.instructions)) + '</div>' : '') +
                        '</div>' +
                    '</div>' +
                '</button>'
            }).join('')
            updatePrescriptionArrows()
        }

        function rxDetailRow(label, value) {
            return '<div class="flex items-start gap-2"><span class="w-14 shrink-0 text-slate-400">' + escapeHtml(String(label)) + '</span><span class="text-slate-600 truncate">' + escapeHtml(String(value)) + '</span></div>'
        }

        function renderConfirmSummary() {
            var rows = getPrescriptionRows()
            if (confirmDiagnosis) {
                confirmDiagnosis.textContent = diagnosisEl && String(diagnosisEl.value || '').trim()
                    ? String(diagnosisEl.value || '').trim()
                    : 'No diagnosis entered.'
            }
            if (confirmTreatment) {
                confirmTreatment.textContent = treatmentEl && String(treatmentEl.value || '').trim()
                    ? String(treatmentEl.value || '').trim()
                    : 'No treatment notes entered.'
            }
            if (confirmPrescription) {
                if (!rows.length) {
                    confirmPrescription.innerHTML = '<div class="text-slate-500">No prescription items added.</div>'
                } else {
                    confirmPrescription.innerHTML = rows.map(function (row, index) {
                        var med = state.medicinesById[String(row.medicine_id)]
                        var parts = [row.dosage, row.frequency, row.duration, row.instructions]
                            .filter(function (part) { return String(part || '').trim() !== '' })
                            .map(function (part) { return escapeHtml(String(part)) })
                        return '' +
                            '<div class="rounded-xl border border-line bg-white px-3 py-2">' +
                                '<div class="font-semibold text-slate-900">' + escapeHtml((index + 1) + '. ' + medicineDisplayName(med)) + '</div>' +
                                '<div class="mt-1 text-sm text-slate-600">' + (parts.length ? parts.join(' • ') : 'No dosage details provided.') + '</div>' +
                            '</div>'
                    }).join('')
                }
            }
        }

        function renderBackground(backgrounds) {
            var drug = []
            var food = []
            var cond = []

            backgrounds.forEach(function (b) {
                var cat = normalizeString(b.category)
                if (cat === 'allergy_drug') drug.push(b)
                else if (cat === 'allergy_food') food.push(b)
                else if (cat === 'condition') cond.push(b)
            })

            setHtml(elAllergyDrug, drug.length ? drug.map(function (b) { return badge(b.name || '-', 'danger') }).join(' ') : '<span class="text-sm text-slate-400">None recorded</span>')
            setHtml(elAllergyFood, food.length ? food.map(function (b) { return badge(b.name || '-', 'warn') }).join(' ') : '<span class="text-sm text-slate-400">None recorded</span>')
            setHtml(elConditions, cond.length ? cond.map(function (b) { return badge(b.name || '-', 'default') }).join(' ') : '<span class="text-sm text-slate-400">None recorded</span>')
        }

        // ═══════════════════════ PART 3 STEP 7: renderHistory ═══════════════════════
        function renderHistory() {
            if (!historyTimeline) return
            var filter = historyFilter ? historyFilter.value : 'all'
            var items = state.history.slice()
            if (filter === 'with_rx') {
                items = items.filter(function (tx) {
                    return tx.prescriptions && tx.prescriptions.length
                })
            }

            if (!items.length) {
                historyTimeline.innerHTML = '<div class="rounded-xl border border-line bg-slate-50 px-3 py-3 text-sm text-slate-500">No visit history found.</div>'
                return
            }

            historyTimeline.innerHTML = items.map(function (tx) {
                var dt = tx.visit_datetime || tx.transaction_datetime || ''
                var dateObj = dt ? new Date(dt.replace(' ', 'T') + (dt.includes('Z') || dt.includes('+') || dt.includes('T') ? '' : 'Z')) : null
                var dateStr = dateObj ? dateObj.getFullYear() + '-' + String(dateObj.getMonth() + 1).padStart(2, '0') + '-' + String(dateObj.getDate()).padStart(2, '0') : '-'
                var timeStr = dateObj ? (function (d) { var h24 = d.getHours(), m = d.getMinutes(), ap = h24 >= 12 ? 'PM' : 'AM', h12 = h24 % 12; if (h12 === 0) h12 = 12; return h12 + ':' + String(m).padStart(2, '0') + ' ' + ap })(dateObj) : ''
                var dx = tx.diagnosis ? escapeHtml(tx.diagnosis) : 'No diagnosis'
                var notes = tx.treatment_notes ? escapeHtml(tx.treatment_notes) : ''
                var txId = escapeHtml(String(tx.transaction_id || ''))
                var appointmentId = tx && tx.appointment_id != null ? String(tx.appointment_id) : (tx && tx.appointment && tx.appointment.appointment_id != null ? String(tx.appointment.appointment_id) : '')
                var visitVitals = appointmentId ? state.historyVitalsByAppointment[appointmentId] : null

                var rxLines = []
                ;(tx.prescriptions || []).forEach(function (p) {
                    ;(p.items || []).forEach(function (it) {
                        var medName = it.medicine ? medicineDisplayName(it.medicine) : ('Medicine #' + it.medicine_id)
                        var line = medName
                        if (it.dosage) line += ' \u2022 ' + it.dosage
                        if (it.frequency) line += ' \u2022 ' + it.frequency
                        rxLines.push(line)
                    })
                })
                var rxHtml = rxLines.length
                    ? '<ul class="mt-3 space-y-1 text-sm text-slate-600">' + rxLines.slice(0, 3).map(function (l) {
                        return '<li class="flex gap-2"><span class="text-slate-300">\u2022</span><span>' + escapeHtml(l) + '</span></li>'
                    }).join('') + (rxLines.length > 3 ? '<li class="text-xs text-slate-400">+' + (rxLines.length - 3) + ' more in details</li>' : '') + '</ul>'
                    : ''

                var vitalsRows = []
                if (visitVitals && visitVitals.height_cm != null && visitVitals.height_cm !== '') vitalsRows.push('<div><span class="font-semibold text-slate-700">Height:</span> ' + escapeHtml(formatVitalNumber(visitVitals.height_cm)) + ' cm</div>')
                if (visitVitals && visitVitals.weight_kg != null && visitVitals.weight_kg !== '') vitalsRows.push('<div><span class="font-semibold text-slate-700">Weight:</span> ' + escapeHtml(formatVitalNumber(visitVitals.weight_kg)) + ' kg</div>')
                if (visitVitals && visitVitals.blood_pressure) vitalsRows.push('<div><span class="font-semibold text-slate-700">Blood pressure:</span> ' + escapeHtml(visitVitals.blood_pressure) + '</div>')
                if (visitVitals && visitVitals.temperature != null && visitVitals.temperature !== '') vitalsRows.push('<div><span class="font-semibold text-slate-700">Temperature:</span> ' + escapeHtml(formatVitalNumber(visitVitals.temperature)) + '</div>')
                if (visitVitals && visitVitals.pulse_rate != null && visitVitals.pulse_rate !== '') vitalsRows.push('<div><span class="font-semibold text-slate-700">Pulse rate:</span> ' + escapeHtml(formatVitalNumber(visitVitals.pulse_rate)) + ' bpm</div>')

                var vitalsToggle = vitalsRows.length
                    ? '<button type="button" class="inline-flex items-center rounded-lg border border-green-200 bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700 hover:bg-green-100" data-toggle-history-vitals="' + txId + '" data-expand-label="Show vitals" data-collapse-label="Hide vitals">Show vitals</button>'
                    : ''
                var vitalsBody = vitalsRows.length
                    ? '<div class="hidden mt-3 space-y-1 rounded-lg border border-green-100 bg-green-50/40 px-3 py-2 text-sm text-slate-600" data-history-vitals-body="' + txId + '">' + vitalsRows.join('') + '</div>'
                    : ''

                return '' +
                    '<div data-history-id="' + txId + '" class="group cursor-pointer rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition-all hover:-translate-y-0.5 hover:border-green-300 hover:shadow-md">' +
                        '<div class="flex items-start justify-between gap-3">' +
                            '<div class="min-w-0">' +
                                '<div class="text-[0.95rem] font-semibold text-slate-900">' + escapeHtml(dateStr) + (timeStr ? ' <span class="font-normal text-slate-500">\u00b7 ' + escapeHtml(timeStr) + '</span>' : '') + '</div>' +
                                '<div class="mt-1 text-sm text-slate-700 line-clamp-2"><span class="font-semibold">Dx:</span> ' + dx + '</div>' +
                            '</div>' +
                            '<span class="shrink-0 text-xs text-slate-400">#' + txId + '</span>' +
                        '</div>' +
                        (notes ? '<div class="mt-2 text-sm text-slate-500 line-clamp-2">' + notes + '</div>' : '') +
                        rxHtml +
                        '<div class="mt-3 flex flex-wrap items-center gap-2">' + vitalsToggle + '<span class="ml-auto text-xs font-semibold text-green-700 group-hover:underline">View details \u203a</span></div>' +
                        vitalsBody +
                    '</div>'
            }).join('')
        }

        function computeConflicts() {
            var drugAllergies = state.medicalBackground
                .filter(function (b) { return normalizeString(b.category) === 'allergy_drug' })
                .map(function (b) { return normalizeString(b.name) })
                .filter(Boolean)

            if (!drugAllergies.length) return []

            var rows = getPrescriptionRows()
            var conflicts = []
            rows.forEach(function (r) {
                var med = state.medicinesById[r.medicine_id]
                if (!med) return
                var contra = normalizeString(med.contraindications || '')
                var medName = normalizeString(medicineDisplayName(med))
                drugAllergies.forEach(function (a) {
                    if (a && (contra.indexOf(a) !== -1 || medName.indexOf(a) !== -1)) {
                        conflicts.push({ allergy: a, medicine: medicineDisplayName(med) })
                    }
                })
            })
            return conflicts
        }

        function conflictLinesText(conflicts) {
            var lines = conflicts.slice(0, 8).map(function (c) {
                return '• Possible conflict: ' + c.medicine + ' vs allergy "' + c.allergy + '"'
            })
            return 'Safety warnings:\n' + lines.join('\n')
        }

        function renderSafety() {
            var conflicts = computeConflicts()
            if (!conflicts.length) {
                setVisible(safetyBox, false)
                return
            }
            safetyBox.textContent = conflictLinesText(conflicts)
            setVisible(safetyBox, true)
        }

        function loadMedicines(options) {
            options = options || {}
            var reset = options.reset !== false
            var query = options.query != null ? String(options.query) : state.medicineSearchQuery
            var page = reset ? 1 : (Number(state.medicinePage || 1) + 1)
            var requestId = ++state.medicineRequestId
            var params = [
                'per_page=' + encodeURIComponent(String(state.medicinePerPage || 10)),
                'page=' + encodeURIComponent(String(page)),
            ]

            query = query.trim()
            state.medicineSearchQuery = query

            if (query) {
                params.push('search=' + encodeURIComponent(query))
            }

            state.medicineLoading = true
            if (reset) {
                state.medicines = []
                state.medicinePage = 1
                state.medicineHasMore = false
                renderMedicineList()
            } else {
                renderMedicineLoadMore()
            }

            return api('{{ url('/api/medicines') }}?' + params.join('&')).then(function (resp) {
                if (requestId !== state.medicineRequestId) return

                var rows = getPaginatedData(resp)
                var existingById = {}
                if (!reset) {
                    state.medicines.forEach(function (m) {
                        existingById[String(m.medicine_id)] = true
                    })
                }

                if (reset) {
                    state.medicines = []
                }

                rows.forEach(function (m) {
                    if (!m || m.medicine_id == null) return
                    state.medicinesById[String(m.medicine_id)] = m
                    if (existingById[String(m.medicine_id)]) return
                    state.medicines.push(m)
                })

                state.medicinePage = Number(resp && resp.current_page ? resp.current_page : page)
                state.medicineHasMore = !!(resp && resp.next_page_url)
                renderMedicineList()
            }).catch(function (err) {
                if (requestId !== state.medicineRequestId) return
                if (reset) {
                    state.medicines = []
                    state.medicineHasMore = false
                    renderMedicineList()
                } else {
                    renderMedicineLoadMore()
                }
                if (typeof showToast === 'function') showToast(err && err.body ? err.body : 'Unable to load medicines.', 'error')
            }).finally(function () {
                if (requestId !== state.medicineRequestId) return
                state.medicineLoading = false
                renderMedicineLoadMore()
            })
        }

        function loadDoctorUser() {
            return api('{{ url('/api/user') }}').then(function (u) {
                state.doctorUserId = u && u.user_id ? u.user_id : null
            })
        }

        function loadAppointment(appointmentId) {
            setVisible(snapshotLoading, true)
            return api('{{ url('/api/appointments') }}/' + appointmentId).then(function (appt) {
                state.appointmentId = appt.appointment_id
                state.patientId = appt.patient_id
                state.patientRecord = appt.patient || null
                state.parentUserId = appt.patient && appt.patient.parent_user_id ? appt.patient.parent_user_id : null
                state.transactionId = appt.transaction ? appt.transaction.transaction_id : null
                state.consultationSubmitted = !!(appt.transaction && appt.transaction.transaction_id)
                state.prescriptionId = null
                state.existingItemIds = []
                state.currentAppointmentType = appt.appointment_type || ''
                state.currentAppointmentStatus = appt.status || ''
                state.currentQueueStatus = appt.queue && appt.queue.status ? appt.queue.status : ''
                state.currentQueueId = appt.queue && appt.queue.queue_id ? appt.queue.queue_id : null
                state.currentDoctorId = appt.doctor_id || null
                state.currentReasonForVisit = appt.reason_for_visit || ''

                setText(elPatientName, formatName(appt.patient))
                var sex = appt.patient && appt.patient.sex ? appt.patient.sex : ''
                var age = appt.patient && appt.patient.age ? String(appt.patient.age) : computeAgeFromBirthdate(appt.patient ? appt.patient.birthdate : '')
                var metaParts = []
                if (sex) metaParts.push(sex)
                if (age) metaParts.push(age + ' yrs')
                metaParts.push(appt.patient && appt.patient.is_dependent ? 'Dependent' : 'Regular')
                setText(elPatientMeta, metaParts.filter(Boolean).join(' | ') || '-')
                setPatientPhoto(appt.patient)
                setText(elPatientSex, sex || '-')

                var dt = appt.appointment_datetime || ''
                var dateStr = dt ? dt.toString().slice(0, 10) : '-'
                var timeStr = dt ? mhoFormatTime(dt) : '-'
                state.appointmentServices = Array.isArray(appt.services) ? appt.services : []
                state.appointmentServicesExpanded = false
                setText(elApptDateTime, dateStr + ' ' + timeStr)
                setText(elApptType, appt.appointment_type ? appt.appointment_type.toString().replace('_', '-') : '-')
                renderAppointmentServices()
                renderConsultServices()
                setText(elApptReason, appt.reason_for_visit || '-')
                setText(elPhone, appt.patient && appt.patient.contact_number ? appt.patient.contact_number : '-')
                setText(elEmail, appt.patient && appt.patient.email ? appt.patient.email : '-')
                setText(elBarangay, appt.patient && appt.patient.barangay_name ? appt.patient.barangay_name : '-')
                setText(elAddress, appt.patient && appt.patient.address ? appt.patient.address : '-')

                if (appt.patient && appt.patient.is_dependent && state.parentUserId) {
                    setText(elDepStatus, 'Dependent of:')
                    return api('{{ url('/api/users') }}/' + state.parentUserId).then(function (parent) {
                        setText(elParentName, formatName(parent))
                        var pPhone = parent && parent.contact_number ? parent.contact_number : ''
                        var pEmail = parent && parent.email ? parent.email : ''
                        setText(elParentMeta, [pPhone, pEmail].filter(Boolean).join(' • '))
                    }).catch(function () {
                        setText(elParentName, 'Parent record unavailable')
                        setText(elParentMeta, '')
                    })
                }

                setText(elDepStatus, appt.patient && appt.patient.is_dependent ? 'Dependent' : 'Not a dependent')
                setText(elParentName, '')
                setText(elParentMeta, '')
                updateFollowUpAction()
            }).catch(function (err) {
                if (typeof showToast === 'function') showToast(err && err.body ? err.body : 'Unable to load appointment details.', 'error')
                throw err
            }).finally(function () {
                setVisible(snapshotLoading, false)
            })
        }

        function refreshAppointmentServices() {
            if (!state.appointmentId) return Promise.resolve()
            return api('{{ url('/api/appointments') }}/' + encodeURIComponent(String(state.appointmentId))).then(function (appt) {
                var fresh = Array.isArray(appt.services) ? appt.services : []
                var old = state.appointmentServices || []
                var changed = false
                if (fresh.length !== old.length) {
                    changed = true
                } else {
                    var oldMap = {}
                    old.forEach(function (s) { oldMap[String(s.pivot && s.pivot.id)] = s })
                    fresh.forEach(function (s) {
                        if (changed) return
                        var id = String(s.pivot && s.pivot.id)
                        var os = oldMap[id]
                        if (!os) { changed = true; return }
                        if (normalizeString(os.pivot && os.pivot.status) !== normalizeString(s.pivot && s.pivot.status)) {
                            changed = true; return
                        }
                        var oldReq = os.pivot && os.pivot.lab_request
                        var newReq = s.pivot && s.pivot.lab_request
                        var oldHasResult = !!(oldReq && oldReq.lab_result && oldReq.lab_result.lab_result_id)
                        var newHasResult = !!(newReq && newReq.lab_result && newReq.lab_result.lab_result_id)
                        if (oldHasResult !== newHasResult) changed = true
                    })
                }
                if (changed) {
                    state.appointmentServices = fresh
                    renderConsultServices()
                    updateSubmitAvailability()
                }
                return changed
            }).catch(function () {
                return false
            })
        }

        function loadMedicalBackground(patientId) {
            return api('{{ url('/api/medical-backgrounds') }}?patient_id=' + patientId + '&per_page=15').then(function (resp) {
                state.medicalBackground = getPaginatedData(resp)
                renderBackground(state.medicalBackground)
                renderSafety()
                syncCurrentPatientPanelCacheFromState(patientId)
            })
        }

        function loadVitalsData(patientId, appointmentId) {
            var requestId = ++vitalsLoadRequestId
            state.vitals = null
            state.vitalsHistory = []
            state.historyVitalsByAppointment = {}
            state.todayVitals = null
            state.todayVitalsLoaded = false
            state.todayVitalsLoadFailed = false
            renderVitalsSummary()
            renderTodayVitalsSummary()
            applyVitalsToForm(null)
            if (!patientId) {
                return Promise.resolve()
            }

            var historyPromise = api('{{ url('/api/vitals') }}?patient_id=' + encodeURIComponent(String(patientId)) + '&per_page=15')
            var currentPromise = appointmentId
                ? api('{{ url('/api/vitals') }}?patient_id=' + encodeURIComponent(String(patientId)) + '&appointment_id=' + encodeURIComponent(String(appointmentId)) + '&per_page=1')
                : Promise.resolve(null)

            return Promise.all([historyPromise, currentPromise])
                .then(function (responses) {
                    if (requestId !== vitalsLoadRequestId) return
                    var historyResp = responses[0]
                    var currentResp = responses[1]
                    var rows = getPaginatedData(historyResp)
                    state.vitalsHistory = rows
                    state.todayVitals = rows.find(function (row) {
                        return row && row.recorded_at && recordedDateInClinicTimezone(row.recorded_at) === clinicToday
                    }) || null
                    state.todayVitalsLoaded = true
                    state.todayVitalsLoadFailed = false
                    renderTodayVitalsSummary()

                    var byAppointment = {}
                    rows.forEach(function (row) {
                        if (!row || row.appointment_id == null) return
                        var key = String(row.appointment_id)
                        if (!byAppointment[key]) byAppointment[key] = row
                    })
                    state.historyVitalsByAppointment = byAppointment

                    if (appointmentId) {
                        var currentRows = getPaginatedData(currentResp)
                        state.vitals = currentRows.length ? currentRows[0] : null
                    }

                    applyVitalsToForm(state.vitals)
                    renderVitalsSummary()
                    renderHistory()
                    syncCurrentPatientPanelCacheFromState(patientId)
                }).catch(function () {
                    if (requestId !== vitalsLoadRequestId) return
                    state.vitals = null
                    state.vitalsHistory = []
                    state.historyVitalsByAppointment = {}
                    state.todayVitals = null
                    state.todayVitalsLoaded = true
                    state.todayVitalsLoadFailed = true
                    applyVitalsToForm(null)
                    renderVitalsSummary()
                    renderTodayVitalsSummary()
                    syncCurrentPatientPanelCacheFromState(patientId)
                })
        }

        function loadHistory(patientId) {
            setVisible(historyLoading, true)
            return api('{{ url('/api/visits') }}?patient_id=' + patientId + '&per_page=15').then(function (resp) {
                state.history = getPaginatedData(resp)
                setText(elTotalVisits, String(state.history.length))
                var last = state.history.length ? state.history[0] : null
                var dt = last ? (last.visit_datetime || last.transaction_datetime || '') : ''
                setText(elLastVisit, dt ? dt.toString().slice(0, 10) : '-')
                renderHistory()
                syncCurrentPatientPanelCacheFromState(patientId)
            }).catch(function (err) {
                if (typeof showToast === 'function') showToast(err && err.body ? err.body : 'Unable to load patient history.', 'error')
            }).finally(function () {
                setVisible(historyLoading, false)
            })
        }

        function loadExistingDraft() {
            if (!state.transactionId) {
                state.followUpWalkInNote = ''
                updateFollowUpAction()
                return Promise.resolve()
            }
            return api('{{ url('/api/transactions') }}/' + state.transactionId).then(function (tx) {
                if (diagnosisEl) diagnosisEl.value = tx.diagnosis || ''
                if (treatmentEl) treatmentEl.value = tx.treatment_notes || ''
                state.followUpWalkInNote = extractWalkInFollowUpNote(tx.treatment_notes || '')
                updateFollowUpAction()
                var rx = tx.prescriptions && tx.prescriptions.length ? tx.prescriptions[0] : null
                if (rx) {
                    state.prescriptionId = rx.prescription_id
                    state.existingItemIds = (rx.items || []).map(function (it) { return it.item_id })
                    state.selectedMedicines = []
                    if (rx.items && rx.items.length) {
                        rx.items.forEach(function (it) {
                            ensureRow({
                                medicine_id: it.medicine_id,
                                dosage: it.dosage,
                                frequency: it.frequency,
                                duration: it.duration,
                                instructions: it.instructions,
                                item_id: it.item_id,
                            })
                        })
                        renderPrescriptionSummary()
                    }
                }
            })
        }

        function resetFollowUpState() {
            followUpState.mode = ''
            followUpState.month = new Date()
            followUpState.selectedDate = ''
            followUpState.selectedTime = ''
            followUpState.doctorSchedules = []
            followUpState.availableDays = {}
            followUpState.dayAppointments = []
            followUpState.monthAppointments = {}
            followUpState.schedulesPromise = null
            resetFollowUpReview()
            setFollowUpError('')
            setVisible(followUpWalkInInfo, false)
            if (followUpSelectionMeta) followUpSelectionMeta.textContent = 'No follow-up schedule selected yet.'
            if (followUpTimeHint) followUpTimeHint.textContent = 'Select a date to view time slots.'
            if (followUpTimeBody) {
                followUpTimeBody.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">Select a future date to load time slots.</div>'
            }
            if (followUpConfirm) followUpConfirm.disabled = true
        }

        function isWalkInAppointment() {
            return normalizeString(state.currentAppointmentType) === 'walk_in'
        }

        function isScheduledAppointment() {
            return normalizeString(state.currentAppointmentType) === 'scheduled'
        }

        function extractWalkInFollowUpNote(text) {
            var match = String(text || '').match(/Visit for a follow up after \d+ days?\./i)
            return match ? match[0] : ''
        }

        function replaceWalkInFollowUpNote(noteText) {
            if (!treatmentEl) return
            var current = String(treatmentEl.value || '')
            var previous = String(state.followUpWalkInNote || '')
            if (previous && current.indexOf(previous) !== -1) {
                current = current.replace(previous, '')
            }
            current = current.replace(/\n{3,}/g, '\n\n').trim()
            treatmentEl.value = noteText ? (current ? current + '\n' + noteText : noteText) : current
            state.followUpWalkInNote = noteText || ''
            updateFollowUpAction()
        }

        function appointmentServiceIds() {
            return (state.appointmentServices || []).map(function (service) {
                return parseInt(service && service.service_id, 10)
            }).filter(function (id) {
                return !isNaN(id) && id > 0
            })
        }

        function buildFollowUpReasonForVisit() {
            var baseReason = String(state.currentReasonForVisit || '').trim()
            return baseReason ? ('Follow-up visit - ' + baseReason) : 'Follow-up visit'
        }

        function setFollowUpError(message) {
            if (!followUpError) return
            followUpError.textContent = message || ''
            followUpError.classList.toggle('hidden', !message)
        }

        function setFollowUpConfirmLoading(isLoading, label) {
            if (!followUpConfirm) return
            followUpConfirm.disabled = !!isLoading
            followUpConfirm.textContent = isLoading ? 'Processing...' : (label || 'Confirm')
        }

        function followUpBookingDay(appt) {
            var raw = appt && appt.appointment_datetime ? String(appt.appointment_datetime) : ''
            var dt = raw ? new Date(raw) : null
            if (!dt || isNaN(dt.getTime())) return ''
            return dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0') + '-' + String(dt.getDate()).padStart(2, '0')
        }

        function formatFollowUpBookingLine(appt) {
            var raw = appt && appt.appointment_datetime ? String(appt.appointment_datetime) : ''
            var dt = raw ? new Date(raw) : null
            var valid = !!dt && !isNaN(dt.getTime())
            var dateLabel = valid ? dt.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : 'Date to be confirmed'
            var timeLabel = valid ? dt.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' }) : 'Time to be confirmed'
            var doctorLabel = (appt && appt.doctor_name) ? String(appt.doctor_name) : 'Doctor to be assigned'
            return dateLabel + ' · ' + timeLabel + ' · ' + doctorLabel
        }

        function updateFollowUpConfirmLabel() {
            if (!followUpConfirm || followUpConfirm.disabled) return
            if (followUpState.mode === 'walk_in') {
                followUpConfirm.textContent = 'Apply follow up note'
                return
            }
            followUpConfirm.textContent = followUpState.reviewed ? 'Yes, book appointment' : 'Create follow up appointment'
        }

        function setFollowUpReview(existing) {
            var lines = (existing || []).map(formatFollowUpBookingLine)

            if (followUpExistingLabel) {
                followUpExistingLabel.textContent = 'This patient already has ' + lines.length + ' booked appointment' + (lines.length === 1 ? '' : 's')
            }
            if (followUpExistingList) {
                followUpExistingList.innerHTML = lines.map(function (line) {
                    return '<li class="text-sm text-amber-800">' + escapeHtml(line) + '</li>'
                }).join('')
            }
            setVisible(followUpExisting, lines.length > 0)

            if (followUpReviewQuestion) {
                followUpReviewQuestion.textContent = lines.length
                    ? 'This patient already has ' + lines.length + ' booked appointment' + (lines.length === 1 ? '' : 's') + '. Are you sure you want to book another appointment?'
                    : 'Are you sure you want to book this follow-up appointment?'
            }
            setVisible(followUpReviewQuestion, true)
            setVisible(followUpReview, true)
        }

        function resetFollowUpReview() {
            followUpState.reviewed = false
            setVisible(followUpReview, false)
            setVisible(followUpExisting, false)
            setVisible(followUpReviewQuestion, false)
        }

        function updateFollowUpAction() {
            if (!followUpWrap || !followUpBtn) return
            var hasAppointment = !!state.appointmentId && (isWalkInAppointment() || isScheduledAppointment())
            setVisible(followUpWrap, hasAppointment)
            if (!hasAppointment) return

            var isWalkIn = isWalkInAppointment()
            followUpBtn.textContent = isWalkIn ? 'Set follow up visit' : 'Set follow up appointment'
            followUpBtn.disabled = !state.currentDoctorId
            if (followUpHint) {
                followUpHint.textContent = isWalkIn
                    ? 'Choose a future date and slot, then add the computed follow-up note into treatment notes.'
                    : 'Book the patient’s next appointment using the same doctor and selected services.'
            }

            var summaryText = isWalkIn ? state.followUpWalkInNote : state.followUpScheduledSummary
            if (followUpSummary) {
                followUpSummary.classList.toggle('hidden', !summaryText)
                followUpSummary.textContent = summaryText || ''
            }
        }

        function renderFollowUpDatePicker() {
            if (!followUpDateGrid || !followUpMonthLabel) return
            var month = followUpState.month instanceof Date ? followUpState.month : new Date()
            followUpMonthLabel.textContent = month.toLocaleString(undefined, { month: 'long', year: 'numeric' })

            var year = month.getFullYear()
            var monthIndex = month.getMonth()
            var firstDay = new Date(year, monthIndex, 1)
            var daysInMonth = new Date(year, monthIndex + 1, 0).getDate()
            var today = new Date()
            today.setHours(0, 0, 0, 0)
            var cells = []

            for (var i = 0; i < firstDay.getDay(); i++) cells.push('')

            var hasScheduleRestriction = followUpState.mode === 'scheduled' && Object.keys(followUpState.availableDays).length > 0

            for (var day = 1; day <= daysInMonth; day++) {
                var date = new Date(year, monthIndex, day)
                var iso = isoFromDate(date)
                var dayKey = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'][date.getDay()] || ''
                var dayAllowed = hasScheduleRestriction ? !!followUpState.availableDays[dayKey] : true
                var enabled = dayAllowed && date.getTime() > today.getTime()
                var selected = followUpState.selectedDate === iso
                var count = followUpState.mode === 'scheduled' ? (followUpState.monthAppointments[iso] || 0) : 0
                var showBadge = count > 0 && date.getTime() > today.getTime()
                var badge = showBadge ? '<span class="absolute -top-1 -right-1 min-w-[14px] h-[14px] rounded-full bg-red-500 px-0.5 text-center text-xs font-bold leading-[14px] text-white">' + count + '</span>' : ''
                var classes = 'relative w-full aspect-square rounded-lg border text-sm font-semibold transition-colors flex items-center justify-center ' +
                    (enabled
                        ? (selected ? 'border-green-600 bg-green-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50')
                        : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400')
                cells.push('<button type="button" class="' + classes + '" data-followup-date="' + iso + '"' + (enabled ? '' : ' disabled') + '>' + day + badge + '</button>')
            }

            while (cells.length % 7 !== 0) cells.push('')
            followUpDateGrid.innerHTML = cells.map(function (cell) { return cell || '<div></div>' }).join('')
        }

        function renderFollowUpTimeSlots() {
            if (!followUpTimeBody) return

            if (!state.currentDoctorId) {
                if (followUpTimeHint) followUpTimeHint.textContent = 'Doctor schedule unavailable.'
                followUpTimeBody.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">Doctor schedule unavailable.</div>'
                if (followUpConfirm) followUpConfirm.disabled = true
                return
            }

            if (!followUpState.selectedDate) {
                if (followUpTimeHint) followUpTimeHint.textContent = 'Select a date to view time slots.'
                followUpTimeBody.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">Select a future date to load time slots.</div>'
                if (followUpConfirm) followUpConfirm.disabled = true
                return
            }

            var dayKey = dayKeyFromDate(followUpState.selectedDate)
            var daySchedules = (followUpState.doctorSchedules || []).filter(function (schedule) {
                return normalizeString(schedule && schedule.day_of_week) === normalizeString(dayKey) && schedule.is_available !== false
            })
            if (!daySchedules.length) {
                if (followUpTimeHint) followUpTimeHint.textContent = 'Doctor has no available slots on this day.'
                followUpTimeBody.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">Doctor has no available slots on this day.</div>'
                if (followUpConfirm) followUpConfirm.disabled = true
                return
            }

            var intervals = []
            daySchedules.forEach(function (schedule) {
                var start = minutesFromHHMM(schedule && schedule.start_time)
                var end = minutesFromHHMM(schedule && schedule.end_time)
                if (isNaN(start) || isNaN(end) || end <= start) return
                intervals.push({ start: start, end: end })
            })
            intervals.sort(function (a, b) { return a.start - b.start })

            var merged = []
            intervals.forEach(function (interval) {
                var last = merged.length ? merged[merged.length - 1] : null
                if (!last || interval.start > last.end) {
                    merged.push({ start: interval.start, end: interval.end })
                    return
                }
                last.end = Math.max(last.end, interval.end)
            })

            var bookedSet = {}
            ;(followUpState.dayAppointments || []).forEach(function (appt) {
                if (!appt || !appt.appointment_datetime) return
                if (normalizeString(appt.status) === 'cancelled') return
                if (normalizeString(appt.appointment_type) !== 'scheduled') return
                var dt = new Date(appt.appointment_datetime)
                if (isNaN(dt.getTime()) || isoFromDate(dt) !== followUpState.selectedDate) return
                bookedSet[String(dt.getHours()).padStart(2, '0') + ':' + String(dt.getMinutes()).padStart(2, '0')] = true
            })

            var slots = []
            merged.forEach(function (block) {
                for (var minute = block.start; minute + 30 <= block.end; minute += 30) {
                    slots.push({ start: minute, end: minute + 30 })
                }
            })

            if (!slots.length) {
                if (followUpTimeHint) followUpTimeHint.textContent = 'No time slots available.'
                followUpTimeBody.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">No time slots available for this day.</div>'
                if (followUpConfirm) followUpConfirm.disabled = true
                return
            }

            var availableCount = slots.filter(function (slot) {
                return !bookedSet[hhmmFromMinutes(slot.start)]
            }).length
            if (followUpTimeHint) {
                followUpTimeHint.textContent = String(availableCount) + ' available slot' + (availableCount !== 1 ? 's' : '') + ' · Click a slot to select.'
            }

            var container = document.createElement('div')
            container.className = 'grid grid-cols-2 gap-2'
            container.style.gridAutoFlow = 'column'
            var gridRows = Math.ceil(slots.length / 2)
            if (gridRows > 1) container.style.gridTemplateRows = 'repeat(' + gridRows + ', auto)'

            slots.forEach(function (slot) {
                var startHHMM = hhmmFromMinutes(slot.start)
                var endHHMM = hhmmFromMinutes(slot.end)
                var isBooked = !!bookedSet[startHHMM]
                var isSelected = followUpState.selectedTime === startHHMM
                var btn = document.createElement('button')
                btn.type = 'button'
                btn.className = 'w-full rounded-xl border px-3 py-2 text-sm font-semibold transition-colors flex items-center justify-between ' +
                    (isBooked
                        ? 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400'
                        : (isSelected ? 'border-green-600 bg-green-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'))
                btn.disabled = isBooked
                btn.textContent = mhoFormatTime(startHHMM) + ' - ' + mhoFormatTime(endHHMM) + (isBooked ? ' · Booked' : '')
                btn.addEventListener('click', function () {
                    followUpState.selectedTime = startHHMM
                    if (followUpSelectionMeta) {
                        followUpSelectionMeta.textContent = 'Selected: ' + followUpState.selectedDate + ' at ' + mhoFormatTime(startHHMM)
                    }
                    if (followUpConfirm) followUpConfirm.disabled = false
                    resetFollowUpReview()
                    updateFollowUpConfirmLabel()
                    renderFollowUpTimeSlots()
                })
                container.appendChild(btn)
            })

            followUpTimeBody.innerHTML = ''
            followUpTimeBody.appendChild(container)
        }

        function loadFollowUpDayAppointments(doctorId, dateStr) {
            if (!doctorId || !dateStr) return Promise.resolve()
            return api('{{ url('/api/appointments') }}?doctor_id=' + encodeURIComponent(String(doctorId)) + '&start_date=' + encodeURIComponent(dateStr) + '&end_date=' + encodeURIComponent(dateStr) + '&per_page=50')
                .then(function (resp) {
                    followUpState.dayAppointments = getPaginatedData(resp)
                    renderFollowUpTimeSlots()
                }).catch(function () {
                    followUpState.dayAppointments = []
                    renderFollowUpTimeSlots()
                })
        }

        function loadFollowUpMonthAppointments(doctorId) {
            if (!doctorId || followUpState.mode !== 'scheduled') {
                followUpState.monthAppointments = {}
                renderFollowUpDatePicker()
                return Promise.resolve()
            }
            var year = followUpState.month.getFullYear()
            var monthIndex = followUpState.month.getMonth()
            var startDate = year + '-' + String(monthIndex + 1).padStart(2, '0') + '-01'
            var endDate = year + '-' + String(monthIndex + 1).padStart(2, '0') + '-' + String(new Date(year, monthIndex + 1, 0).getDate()).padStart(2, '0')

            return api('{{ url('/api/appointments') }}?doctor_id=' + encodeURIComponent(String(doctorId)) + '&appointment_type=scheduled&start_date=' + encodeURIComponent(startDate) + '&end_date=' + encodeURIComponent(endDate) + '&per_page=200')
                .then(function (resp) {
                    var map = {}
                    getPaginatedData(resp).forEach(function (appt) {
                        if (!appt || !appt.appointment_datetime) return
                        if (normalizeString(appt.status) === 'cancelled') return
                        if (normalizeString(appt.appointment_type) !== 'scheduled') return
                        var dt = new Date(appt.appointment_datetime)
                        if (isNaN(dt.getTime())) return
                        var key = isoFromDate(dt)
                        map[key] = (map[key] || 0) + 1
                    })
                    followUpState.monthAppointments = map
                    renderFollowUpDatePicker()
                }).catch(function () {
                    followUpState.monthAppointments = {}
                    renderFollowUpDatePicker()
                })
        }

        function loadFollowUpDoctorSchedulesAndAvailability(doctorId, dateStr) {
            if (!doctorId) {
                followUpState.schedulesPromise = Promise.resolve()
                return followUpState.schedulesPromise
            }
            followUpState.schedulesPromise = api('{{ url('/api/doctor-schedules') }}?doctor_id=' + encodeURIComponent(String(doctorId)) + '&per_page=500')
                .then(function (resp) {
                    followUpState.doctorSchedules = getPaginatedData(resp)
                    followUpState.availableDays = {}
                    followUpState.doctorSchedules.forEach(function (schedule) {
                        var dayKey = normalizeString(schedule && schedule.day_of_week)
                        if (dayKey && schedule.is_available !== false) followUpState.availableDays[dayKey] = true
                    })
                    renderFollowUpDatePicker()
                    if (dateStr) {
                        return loadFollowUpDayAppointments(doctorId, dateStr)
                    }
                    renderFollowUpTimeSlots()
                }).catch(function (err) {
                    followUpState.doctorSchedules = []
                    followUpState.availableDays = {}
                    renderFollowUpDatePicker()
                    renderFollowUpTimeSlots()
                    if (typeof showToast === 'function') {
                        showToast(err && err.body ? err.body : 'Unable to load follow-up schedules.', 'error')
                    }
                }).then(function () {
                    return loadFollowUpMonthAppointments(doctorId)
                })
        }

        function openFollowUpModal() {
            if (!state.appointmentId || !state.currentDoctorId) {
                if (typeof showToast === 'function') showToast('Select a patient first.', 'error')
                return
            }
            resetFollowUpState()
            followUpState.mode = isWalkInAppointment() ? 'walk_in' : 'scheduled'
            setFollowUpConfirmLoading(false, followUpState.mode === 'walk_in' ? 'Apply follow up note' : 'Create follow up appointment')
            if (followUpModalTitle) {
                followUpModalTitle.textContent = followUpState.mode === 'walk_in' ? 'Set follow up visit' : 'Set follow up appointment'
            }
            if (followUpModalSubtitle) {
                followUpModalSubtitle.textContent = followUpState.mode === 'walk_in'
                    ? 'Select a future date. A follow-up note with the day count will be added to the treatment notes.'
                    : 'Book a new scheduled follow-up using the same patient, doctor, and selected services.'
            }
            setVisible(followUpModal, true)

            if (followUpState.mode === 'walk_in') {
                setVisible(followUpTimePanel, false)
                setVisible(followUpWalkInInfo, false)
                if (followUpGrid) {
                    followUpGrid.classList.remove('lg:grid-cols-[1.2fr_1fr]')
                    followUpGrid.classList.add('lg:grid-cols-1')
                }
                if (followUpConfirm) {
                    followUpConfirm.disabled = true
                    followUpConfirm.textContent = 'Apply follow up note'
                }
                renderFollowUpDatePicker()
                loadFollowUpDoctorSchedulesAndAvailability(state.currentDoctorId, '')
            } else {
                setVisible(followUpTimePanel, true)
                setVisible(followUpWalkInInfo, false)
                if (followUpGrid) {
                    followUpGrid.classList.remove('lg:grid-cols-1')
                    followUpGrid.classList.add('lg:grid-cols-[1.2fr_1fr]')
                }
                renderFollowUpDatePicker()
                renderFollowUpTimeSlots()
                loadFollowUpDoctorSchedulesAndAvailability(state.currentDoctorId, '')
            }
        }

        function closeFollowUpModal() {
            setVisible(followUpModal, false)
            setFollowUpError('')
        }

        function submitFollowUp() {
            if (!followUpState.selectedDate) {
                setFollowUpError('Select a future date first.')
                return
            }
            if (followUpState.mode === 'scheduled' && !followUpState.selectedTime) {
                setFollowUpError('Select both a future date and a time slot.')
                return
            }

            if (followUpState.mode === 'walk_in') {
                var today = new Date(localDateIso() + 'T00:00:00')
                var selected = new Date(followUpState.selectedDate + 'T00:00:00')
                var diffDays = Math.round((selected.getTime() - today.getTime()) / (24 * 60 * 60 * 1000))
                if (!(diffDays > 0)) {
                    setFollowUpError('Follow-up visit must be scheduled after today.')
                    return
                }
                replaceWalkInFollowUpNote('Visit for a follow up after ' + diffDays + ' day' + (diffDays !== 1 ? 's' : '') + '.')
                closeFollowUpModal()
                if (typeof showToast === 'function') showToast('Follow-up note added to treatment notes.', 'success')
                return
            }

            if (!followUpState.reviewed) {
                setFollowUpError('')
                setFollowUpConfirmLoading(true, 'Create follow up appointment')
                api('{{ url('/api/appointments/active-exists') }}?appointment_type=scheduled&patient_id=' + encodeURIComponent(String(state.patientId)), { method: 'GET' })
                    .then(function (data) {
                        var existing = (data && Array.isArray(data.appointments)) ? data.appointments : []
                        var max = (data && data.max != null) ? parseInt(data.max, 10) : 5
                        if (isNaN(max) || max < 1) max = 5

                        if (existing.length >= max) {
                            setFollowUpError('This patient already has the maximum of ' + max + ' booked appointments. Complete or cancel one to book again.')
                            return
                        }
                        if (existing.some(function (a) { return followUpBookingDay(a) === followUpState.selectedDate })) {
                            setFollowUpError('This patient already has an appointment on ' + followUpState.selectedDate + '. Choose a different day.')
                            return
                        }

                        followUpState.reviewed = true
                        setFollowUpReview(existing)
                    })
                    .catch(function () {
                        followUpState.reviewed = true
                        setFollowUpReview([])
                    })
                    .finally(function () {
                        setFollowUpConfirmLoading(false, followUpState.reviewed ? 'Yes, book appointment' : 'Create follow up appointment')
                    })
                return
            }

            setFollowUpError('')
            setFollowUpConfirmLoading(true, 'Yes, book appointment')
            api('{{ url('/api/appointments') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    patient_id: state.patientId,
                    doctor_id: state.currentDoctorId,
                    appointment_type: 'scheduled',
                    status: 'confirmed',
                    appointment_datetime: followUpState.selectedDate + ' ' + followUpState.selectedTime + ':00',
                    reason_for_visit: buildFollowUpReasonForVisit(),
                    service_ids: appointmentServiceIds(),
                }),
            }).then(function () {
                state.followUpScheduledSummary = 'Follow-up appointment booked for ' + followUpState.selectedDate + ' at ' + mhoFormatTime(followUpState.selectedTime) + '.'
                updateFollowUpAction()
                closeFollowUpModal()
                if (typeof showToast === 'function') showToast('Follow-up appointment booked successfully.', 'success')
            }).catch(function (err) {
                setFollowUpError(apiErrorMessage(err, 'Unable to create follow-up appointment.'))
            }).finally(function () {
                setFollowUpConfirmLoading(false, 'Yes, book appointment')
            })
        }

        function saveVitals() {
            setVitalsModalError('')
            setVitalsFeedback('')

            if (!state.appointmentId) {
                setVitalsModalError('Select a patient first.')
                return Promise.resolve(false)
            }

            var payload = normalizeVitalPayload()
            var hasAnyValue = Object.keys(payload).some(function (key) {
                return payload[key] != null && String(payload[key]).trim() !== ''
            })

            if (!hasAnyValue) {
                setVitalsModalError('Provide at least one vital sign or close the modal to skip.')
                return Promise.resolve(false)
            }

            payload.appointment_id = state.appointmentId
            setVitalsLoading(true)

            return api('{{ url('/api/vitals') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            }).then(function (vital) {
                state.vitals = vital || null
                if (vital && vital.recorded_at && recordedDateInClinicTimezone(vital.recorded_at) === clinicToday) {
                    state.todayVitals = vital
                    state.todayVitalsLoaded = true
                    state.todayVitalsLoadFailed = false
                }
                applyVitalsToForm(state.vitals)
                renderVitalsSummary()
                renderTodayVitalsSummary()
                closeVitalsModal(true)
                setVitalsFeedback('Vitals saved successfully.', 'success')
                return true
            }).catch(function (err) {
                var message = err && err.body ? err.body : 'Unable to save vitals.'
                try {
                    var parsed = JSON.parse(message)
                    if (parsed && parsed.message) message = parsed.message
                } catch (e) {}
                setVitalsModalError(message)
                setVitalsFeedback(message, 'error')
                return false
            }).finally(function () {
                setVitalsLoading(false)
            })
        }

        function saveAll() {
            clearSuccessTimer()

            if (!state.appointmentId) {
                if (typeof showToast === 'function') showToast('Select a patient first.', 'error')
                return Promise.resolve(false)
            }

            if (state.consultationSubmitted) {
                if (typeof showToast === 'function') showToast('This consultation has already been submitted for this appointment.', 'error')
                return Promise.resolve(false)
            }

            var conflicts = computeConflicts()
            if (conflicts.length && (!acknowledgeEl || !acknowledgeEl.checked)) {
                if (typeof showToast === 'function') showToast('Safety warnings detected. Check "Override safety warnings" to proceed.', 'error')
                return Promise.resolve(false)
            }

            var prescriptionRows = getPrescriptionRows()
            var shouldSavePrescription = prescriptionRows.length > 0 || !!state.prescriptionId
            var savedPrescriptionId = null
            var diagnosis = diagnosisEl ? modalValue(diagnosisEl) : ''
            var treatmentNotes = treatmentEl ? modalValue(treatmentEl) : ''

            var payload = {
                appointment_id: state.appointmentId,
                doctor_id: state.doctorUserId,
                diagnosis: diagnosis || null,
                treatment_notes: treatmentNotes || null,
                notes: null,
                items: prescriptionRows.map(function (row) {
                    return {
                        medicine_id: Number(row.medicine_id),
                        dosage: row.dosage || null,
                        frequency: row.frequency || null,
                        duration: row.duration || null,
                        instructions: row.instructions || null,
                    }
                }),
            }
            if (state.currentQueueId) {
                payload.queue_id = state.currentQueueId
            }

            return api('{{ url('/api/consultations/submit') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            }).then(function (rx) {
                state.prescriptionId = rx.prescription_id
                var tx = rx.transaction || null
                state.transactionId = tx ? tx.transaction_id : null
                state.lastSavedTransactionId = state.transactionId

                var newApptStatus = tx && tx.appointment ? normalizeString(tx.appointment.status) : ''
                var awaitingPayment = newApptStatus === 'awaiting_payment'

                savedPrescriptionId = state.prescriptionId

                var successMessage = shouldSavePrescription
                    ? (awaitingPayment
                        ? 'Consultation & prescription saved. Pending payment.'
                        : 'Consultation & prescription saved.')
                    : (awaitingPayment
                        ? 'Consultation & notes saved. Pending payment.'
                        : 'Consultation & notes saved.')
                if (!awaitingPayment) {
                    successMessage += ' Laboratory services are still being processed.'
                }
                showSaveSuccess(successMessage, !!state.lastSavedTransactionId)

                if (typeof window.openDoctorPrintSelector === 'function') {
                    window.openDoctorPrintSelector({
                        appointmentId: state.appointmentId,
                        transactionId: state.lastSavedTransactionId,
                        prescriptionId: savedPrescriptionId,
                        hasPrescription: prescriptionRows.length > 0
                    }, 'summary')
                }

                resetWorkspace()
                if (appointmentSelect) appointmentSelect.value = ''
                if (typeof window.__doctorConsultationRefreshAppointments === 'function') {
                    window.__doctorConsultationRefreshAppointments()
                } else {
                    refreshAppointmentOptions().catch(function () {})
                }
                return true
            }).catch(function (err) {
                var msg = err && err.body ? err.body : 'Unable to save consultation.'
                try { var p = JSON.parse(msg); if (p && p.message) msg = p.message } catch (e) {}
                if (typeof showToast === 'function') showToast(msg, 'error')
                return false
            })
        }

        // ═══════════════════════ PART 3 STEP 4: handleAppointmentChange ═══════════════════════
        function handleAppointmentChange() {
            var id = appointmentSelect ? appointmentSelect.value : ''
            resetWorkspace()
            if (!id) return
            state.appointmentId = id
            syncConsultView()
            loadAppointment(id).then(function () {
                warmConsultPatientPanelData(state.patientId)
                return Promise.all([
                    loadMedicalBackground(state.patientId),
                    loadHistory(state.patientId),
                    loadVitalsData(state.patientId, state.appointmentId),
                    loadExistingDraft(),
                ])
            }).then(function () {
                if (state.selectedMedicines.length === 0) {
                }
                renderSafety()
            }).catch(function () {})
        }

        if (historyFilter) {
            historyFilter.addEventListener('change', renderHistory)
        }
        if (elApptServices) {
            elApptServices.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-expand-services]')
                if (!btn) return
                var mode = btn.getAttribute('data-expand-services')
                state.appointmentServicesExpanded = mode === 'more'
                renderAppointmentServices()
            })
        }
        if (elServicesGrid) {
            elServicesGrid.addEventListener('click', function (e) {
                var labBtn = e.target.closest('[data-request-lab]')
                if (labBtn) {
                    e.preventDefault()
                    e.stopPropagation()
                    askConfirm({
                        title: 'Request Laboratory Test',
                        message: 'Request this laboratory test for the patient?',
                        okText: 'Request Lab',
                        onConfirm: function () {
                            var appointServiceId = String(labBtn.getAttribute('data-request-lab'))
                            if (!appointServiceId || state.labRequesting === appointServiceId) return
                            state.labRequesting = appointServiceId
                            renderConsultServices()
                            api('{{ url('/laboratory/requests') }}', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                                body: JSON.stringify({
                                    appointment_service_id: appointServiceId,
                                    requested_by: state.doctorUserId || null,
                                    remarks: ''
                                })
                            }).then(function (data) {
                                state.labRequesting = null
                                if (data && data.ok) {
                                    if (data.lab_request && data.lab_request.lab_request_id) {
                                        state.labRequestByPivot[appointServiceId] = data.lab_request.lab_request_id
                                    }
                                    ;(state.appointmentServices || []).forEach(function (s) {
                                        if (s && s.pivot && String(s.pivot.id) === appointServiceId) {
                                            s.pivot.status = 'awaiting_lab'
                                        }
                                    })
                                    renderConsultServices()
                                    if (typeof showToast === 'function') {
                                        showToast(data.message || 'Lab request submitted.', 'success')
                                    }
                                } else {
                                    renderConsultServices()
                                    if (typeof showToast === 'function') {
                                        showToast((data && data.message) || 'Unable to submit lab request.', 'error')
                                    }
                                }
                            }).catch(function (err) {
                                state.labRequesting = null
                                renderConsultServices()
                                if (typeof showToast === 'function') {
                                    showToast((err && err.body) || 'Unable to submit lab request.', 'error')
                                }
                            })
                        }
                    })
                    return
                }
                var viewResultBtn = e.target.closest('[data-view-lab-result]')
                if (viewResultBtn) {
                    e.preventDefault()
                    e.stopPropagation()
                    var resultId = String(viewResultBtn.getAttribute('data-view-lab-result') || '')
                    if (resultId) {
                        openLabResultPreview(resultId)
                    }
                    return
                }
                var skipLabBtn = e.target.closest('[data-skip-lab]')
                if (skipLabBtn) {
                    e.preventDefault()
                    e.stopPropagation()
                    askConfirm({
                        title: 'Skip Laboratory Service',
                        message: 'Skip this laboratory service and mark it as completed without a lab test?',
                        okText: 'Skip Lab',
                        okClass: 'bg-amber-500 hover:bg-amber-600',
                        onConfirm: function () { updateServiceStatus(String(skipLabBtn.getAttribute('data-skip-lab')), 'completed') }
                    })
                    return
                }
                var completeLabBtn = e.target.closest('[data-complete-lab]')
                if (completeLabBtn) {
                    e.preventDefault()
                    e.stopPropagation()
                    askConfirm({
                        title: 'Complete Laboratory Service',
                        message: 'Complete this laboratory service?',
                        okText: 'Complete Lab',
                        onConfirm: function () { updateServiceStatus(String(completeLabBtn.getAttribute('data-complete-lab')), 'completed') }
                    })
                    return
                }
                var startBtn = e.target.closest('[data-start-consult]')
                if (startBtn) {
                    e.preventDefault()
                    e.stopPropagation()
                    askConfirm({
                        title: 'Start Consultation',
                        message: 'Start this consultation service?',
                        okText: 'Start',
                        onConfirm: function () { startConsultation(String(startBtn.getAttribute('data-start-consult'))) }
                    })
                    return
                }
                var finishBtn = e.target.closest('[data-finish-consult]')
                if (finishBtn) {
                    e.preventDefault()
                    e.stopPropagation()
                    askConfirm({
                        title: 'Finish Consultation',
                        message: 'Mark this consultation service as completed?',
                        okText: 'Finish',
                        onConfirm: function () { updateServiceStatus(String(finishBtn.getAttribute('data-finish-consult')), 'completed') }
                    })
                    return
                }
                var removeBtn = e.target.closest('[data-remove-service]')
                if (removeBtn) {
                    e.preventDefault()
                    e.stopPropagation()
                    askConfirm({
                        title: 'Remove Service',
                        message: 'Remove this service from the appointment? It will no longer be billed with this visit.',
                        okText: 'Remove',
                        okClass: 'bg-rose-600 hover:bg-rose-700',
                        onConfirm: function () { removeAppointmentService(String(removeBtn.getAttribute('data-remove-service'))) }
                    })
                    return
                }
                var card = e.target.closest('[data-service-card-id]')
                if (!card) return
                var id = String(card.getAttribute('data-service-card-id'))
                openServiceDetail(id)
            })
        }

        function updateConsultServicesArrows() {
            if (!elServicesGrid || !elServicesScrollPrev || !elServicesScrollNext) return
            var canScroll = elServicesGrid.scrollWidth > elServicesGrid.clientWidth + 4
            var atStart = elServicesGrid.scrollLeft <= 2
            var atEnd = elServicesGrid.scrollLeft >= elServicesGrid.scrollWidth - elServicesGrid.clientWidth - 2
            elServicesScrollPrev.classList.toggle('hidden', !canScroll)
            elServicesScrollNext.classList.toggle('hidden', !canScroll)
            elServicesScrollPrev.classList.toggle('flex', !!canScroll)
            elServicesScrollNext.classList.toggle('flex', !!canScroll)
            elServicesScrollPrev.disabled = !canScroll || atStart
            elServicesScrollNext.disabled = !canScroll || atEnd
        }
        function attachHoldScroll(button, grid, direction) {
            if (!button || !grid) return
            var pressTimer = null
            var repeatTimer = null
            var holdFired = false

            function stopHold() {
                if (pressTimer) { clearTimeout(pressTimer); pressTimer = null }
                if (repeatTimer) { clearInterval(repeatTimer); repeatTimer = null }
                document.removeEventListener('mouseup', stopHold)
                button.removeEventListener('mouseleave', stopHold)
            }

            button.addEventListener('mousedown', function (e) {
                if (button.disabled) return
                e.preventDefault()
                holdFired = false
                pressTimer = setTimeout(function () {
                    pressTimer = null
                    holdFired = true
                    repeatTimer = setInterval(function () {
                        if (!button.disabled && grid.scrollLeft != null) {
                            grid.scrollLeft += direction * 28
                        }
                    }, 30)
                }, 320)
                document.addEventListener('mouseup', stopHold)
                button.addEventListener('mouseleave', stopHold)
            })

            button.addEventListener('click', function () {
                if (button.disabled) return
                if (holdFired) { holdFired = false; return }
                grid.scrollBy({ left: direction * 320, behavior: 'smooth' })
            })
        }
        attachHoldScroll(elServicesScrollPrev, elServicesGrid, -1)
        attachHoldScroll(elServicesScrollNext, elServicesGrid, 1)
        if (elServicesGrid) {
            elServicesGrid.addEventListener('scroll', updateConsultServicesArrows)
        }
        if (window.addEventListener) {
            window.addEventListener('resize', updateConsultServicesArrows)
        }

        function updatePrescriptionArrows() {
            if (!elRxGrid || !elRxScrollPrev || !elRxScrollNext) return
            var canScroll = elRxGrid.scrollWidth > elRxGrid.clientWidth + 4
            var atStart = elRxGrid.scrollLeft <= 2
            var atEnd = elRxGrid.scrollLeft >= elRxGrid.scrollWidth - elRxGrid.clientWidth - 2
            elRxScrollPrev.classList.toggle('hidden', !canScroll)
            elRxScrollNext.classList.toggle('hidden', !canScroll)
            elRxScrollPrev.classList.toggle('flex', !!canScroll)
            elRxScrollNext.classList.toggle('flex', !!canScroll)
            elRxScrollPrev.disabled = !canScroll || atStart
            elRxScrollNext.disabled = !canScroll || atEnd
        }
        attachHoldScroll(elRxScrollPrev, elRxGrid, -1)
        attachHoldScroll(elRxScrollNext, elRxGrid, 1)
        if (elRxGrid) {
            elRxGrid.addEventListener('scroll', updatePrescriptionArrows)
        }
        if (window.addEventListener) {
            window.addEventListener('resize', updatePrescriptionArrows)
        }

        if (historyTimeline) {
            historyTimeline.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('[data-toggle-history-vitals]') : null
                if (!btn || btn.disabled) return
                var id = btn.getAttribute('data-toggle-history-vitals')
                var body = historyTimeline.querySelector('[data-history-vitals-body="' + id + '"]')
                if (!body) return
                var isHidden = body.classList.contains('hidden')
                body.classList.toggle('hidden', !isHidden)
                btn.textContent = isHidden
                    ? (btn.getAttribute('data-collapse-label') || 'Retract vitals')
                    : (btn.getAttribute('data-expand-label') || 'Show vitals')
            })
        }

        if (appointmentSelect) {
            appointmentSelect.addEventListener('change', handleAppointmentChange)
        }

        if (vitalsBtn) {
            vitalsBtn.addEventListener('click', openVitalsModal)
        }
        if (vitalsClose) {
            vitalsClose.addEventListener('click', closeVitalsModal)
        }
        if (vitalsSkip) {
            vitalsSkip.addEventListener('click', closeVitalsModal)
        }
        if (vitalsModal) {
            vitalsModal.addEventListener('click', function (e) {
                if (e.target === vitalsModal) closeVitalsModal()
            })
        }
        if (vitalsSave) {
            vitalsSave.addEventListener('click', function () {
                if (vitalsSave.disabled) return
                saveVitals()
            })
        }

        if (safetyModalClose) {
            safetyModalClose.addEventListener('click', hideSafetyModal)
        }
        if (safetyModal) {
            safetyModal.addEventListener('click', function (e) {
                if (e.target === safetyModal) hideSafetyModal()
            })
        }
        if (safetyModalAck) {
            safetyModalAck.addEventListener('click', function () {
                if (acknowledgeEl) acknowledgeEl.checked = true
                hideSafetyModal()
            })
        }
        if (confirmClose) {
            confirmClose.addEventListener('click', closeConfirmModal)
        }
        if (confirmCancel) {
            confirmCancel.addEventListener('click', closeConfirmModal)
        }
        if (confirmModal) {
            confirmModal.addEventListener('click', function (e) {
                if (e.target === confirmModal) closeConfirmModal()
            })
        }
        if (confirmSubmit) {
            confirmSubmit.addEventListener('click', function () {
                if (confirmSubmit.disabled) return
                closeConfirmModal()
                setSubmitLoading(true)
                saveAll().then(function (ok) {
                }).finally(function () {
                    setSubmitLoading(false)
                })
            })
        }

        if (followUpBtn) {
            followUpBtn.addEventListener('click', function () {
                openFollowUpModal()
            })
        }
        if (followUpClose) {
            followUpClose.addEventListener('click', closeFollowUpModal)
        }
        if (followUpCancel) {
            followUpCancel.addEventListener('click', closeFollowUpModal)
        }
        if (followUpModal) {
            followUpModal.addEventListener('click', function (e) {
                if (e.target === followUpModal) closeFollowUpModal()
            })
        }
        if (followUpConfirm) {
            followUpConfirm.addEventListener('click', submitFollowUp)
        }
        if (followUpPrevMonth) {
            followUpPrevMonth.addEventListener('click', function () {
                followUpState.month.setMonth(followUpState.month.getMonth() - 1)
                renderFollowUpDatePicker()
                loadFollowUpMonthAppointments(state.currentDoctorId)
            })
        }
        if (followUpNextMonth) {
            followUpNextMonth.addEventListener('click', function () {
                followUpState.month.setMonth(followUpState.month.getMonth() + 1)
                renderFollowUpDatePicker()
                loadFollowUpMonthAppointments(state.currentDoctorId)
            })
        }
        if (followUpDateGrid) {
            followUpDateGrid.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-followup-date]') : null
                if (!btn || btn.disabled) return
                var dateIso = btn.getAttribute('data-followup-date') || ''
                if (!dateIso) return
                followUpState.selectedDate = dateIso
                followUpState.selectedTime = ''
                resetFollowUpReview()
                updateFollowUpConfirmLabel()
                renderFollowUpDatePicker()
                if (followUpState.mode === 'scheduled') {
                    Promise.resolve(followUpState.schedulesPromise).then(function () {
                        return loadFollowUpDayAppointments(state.currentDoctorId, dateIso)
                    })
                } else {
                    var today = new Date(localDateIso() + 'T00:00:00')
                    var selected = new Date(dateIso + 'T00:00:00')
                    var diffDays = Math.round((selected.getTime() - today.getTime()) / (24 * 60 * 60 * 1000))
                    if (diffDays > 0) {
                        if (followUpWalkInInfoText) {
                            followUpWalkInInfoText.innerHTML = '<div class="font-semibold text-green-700">' + diffDays + ' day' + (diffDays !== 1 ? 's' : '') + ' from today</div><div class="text-sm text-slate-500 mt-1">The treatment note will be recorded as "Visit for a follow up after ' + diffDays + ' day' + (diffDays !== 1 ? 's' : '') + '."</div>'
                        }
                        setVisible(followUpWalkInInfo, true)
                        if (followUpConfirm) {
                            followUpConfirm.disabled = false
                            followUpConfirm.textContent = 'Apply follow up note'
                        }
                    }
                }
            })
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (diagnosisEl) diagnosisEl.value = ''
                if (treatmentEl) treatmentEl.value = ''
                state.selectedMedicines = []
                renderPrescriptionSummary()
                setVitalsFeedback('')
                renderSafety()
                setPrintVisible(false)
                clearSuccessTimer()
            })
        }

        if (addMedBtn) {
            addMedBtn.addEventListener('click', function () {
                openMedicineSelector()
            })
        }

        if (saveBtn) {
            saveBtn.addEventListener('click', function () {
                if (saveBtn.disabled) return
                clearSuccessTimer()

                if (state.consultationSubmitted) {
                    if (typeof showToast === 'function') showToast('This consultation has already been submitted for this appointment.', 'error')
                    return
                }

                if (!state.appointmentId) {
                    if (typeof showToast === 'function') showToast('Select a patient first.', 'error')
                    return
                }

                if (!isAppointmentSubmittable()) {
                    if (typeof showToast === 'function') {
                        showToast('Finish all services before submitting.', 'error')
                    }
                    return
                }

                var conflicts = computeConflicts()
                if (conflicts.length && (!acknowledgeEl || !acknowledgeEl.checked)) {
                    if (typeof showToast === 'function') showToast('Safety warnings detected. Check "Override safety warnings" to proceed.', 'error')
                    return
                }

                renderConfirmSummary()
                openConfirmModal()
            })
        }

        if (printBtn) {
            printBtn.addEventListener('click', function () {
                if (!state.lastSavedTransactionId) return
                var url = "{{ url('/print/consultations') }}/" + encodeURIComponent(String(state.lastSavedTransactionId))
                openPrintInNewTab(url, 'consultation summary')
            })
        }

        if (consultMedicineClose) {
            consultMedicineClose.addEventListener('click', closeMedicineSelector)
        }
        if (consultMedicineModal) {
            consultMedicineModal.addEventListener('click', function (e) {
                if (e.target === consultMedicineModal) closeMedicineSelector()
            })
        }
        if (consultMedicineSearch) {
            consultMedicineSearch.addEventListener('input', function () {
                if (consultMedicineSearchTimer) clearTimeout(consultMedicineSearchTimer)
                consultMedicineSearchTimer = setTimeout(function () {
                    loadMedicines({
                        reset: true,
                        query: consultMedicineSearch.value,
                    })
                }, 250)
            })
        }
        if (consultMedicineLoadMore) {
            consultMedicineLoadMore.addEventListener('click', function () {
                if (consultMedicineLoadMore.disabled) return
                loadMedicines({
                    reset: false,
                })
            })
        }
        if (consultMedicineListBody) {
            consultMedicineListBody.addEventListener('click', function (e) {
                var itemBtn = e.target.closest('.med-item')
                if (itemBtn) {
                    var id = itemBtn.getAttribute('data-med-id')
                    if (id) renderMedicineDetail(id)
                    return
                }
            })
        }
        if (consultMedicineDetailBody) {
            consultMedicineDetailBody.addEventListener('click', function (e) {
                var addBtn = e.target.closest('.med-item-add')
                if (!addBtn) return
                var detailContainer = consultMedicineDetailBody.querySelector('.rounded-xl')
                if (!detailContainer) return
                var detailId = consultMedicineDetailBody.getAttribute('data-active-med-id')
                if (!detailId) return

                var detailBox = consultMedicineDetailBody.querySelector('.rounded-xl')
                var dosageVal = detailBox ? modalValue(detailBox.querySelector('.rx-input-dosage')) : ''
                var frequencyVal = detailBox ? modalValue(detailBox.querySelector('.rx-input-frequency')) : ''
                var durationVal = detailBox ? modalValue(detailBox.querySelector('.rx-input-duration')) : ''
                var instructionsVal = detailBox ? modalValue(detailBox.querySelector('.rx-input-instructions')) : ''

                var exists = state.selectedMedicines.some(function (m) { return String(m.medicine_id) === String(detailId) })
                if (exists) {
                    state.selectedMedicines.forEach(function (m) {
                        if (String(m.medicine_id) === String(detailId)) {
                            m.dosage = dosageVal
                            m.frequency = frequencyVal
                            m.duration = durationVal
                            m.instructions = instructionsVal
                        }
                    })
                    renderSelectedMedicines()
                    renderPrescriptionSummary()
                    return
                }

                var med = state.medicinesById[detailId]
                if (!med) return

                state.selectedMedicines.push({
                    medicine_id: med.medicine_id,
                    medicine_name: medicineDisplayName(med),
                    dosage: dosageVal,
                    frequency: frequencyVal,
                    duration: durationVal,
                    instructions: instructionsVal,
                })
                renderMedicineList()
                renderMedicineDetail(detailId)
                renderSelectedMedicines()
                renderPrescriptionSummary()
                renderSafety()
                var conflictsAfterAdd = computeConflicts()
                if (conflictsAfterAdd.length) showSafetyModal(conflictLinesText(conflictsAfterAdd))
            })
        }
        if (consultMedicineSelectedBody) {
            consultMedicineSelectedBody.addEventListener('click', function (e) {
                var removeBtn = e.target.closest('.med-item-remove')
                if (removeBtn) {
                    var removeId = removeBtn.getAttribute('data-med-id')
                    if (!removeId) return
                    state.selectedMedicines = state.selectedMedicines.filter(function (m) { return String(m.medicine_id) !== String(removeId) })
                    if (String(consultMedicineDetailBody && consultMedicineDetailBody.getAttribute('data-active-med-id') || '') === String(removeId)) {
                        renderMedicineDetail()
                    }
                    renderMedicineList()
                    renderSelectedMedicines()
                    renderPrescriptionSummary()
                    renderSafety()
                    return
                }

                var selectedBtn = e.target.closest('.med-selected-item')
                if (!selectedBtn) return
                var selectedId = selectedBtn.getAttribute('data-med-id')
                if (!selectedId) return
                renderMedicineDetail(selectedId)
            })
        }
        if (consultMedicineClearBtn) {
            consultMedicineClearBtn.addEventListener('click', function () {
                state.selectedMedicines = []
                renderMedicineList()
                renderMedicineDetail()
                renderSelectedMedicines()
                renderPrescriptionSummary()
                renderSafety()
                if (typeof showToast === 'function') showToast('All selections cleared.', 'info')
            })
        }
        if (consultMedicineConfirmBtn) {
            consultMedicineConfirmBtn.addEventListener('click', function () {
                closeMedicineSelector()
                renderPrescriptionSummary()
                renderSafety()
            })
        }

        loadDoctorUser().then(function () {
            ensureConsultationQueueSync()
            refreshAppointmentOptions().catch(function () {})
        })

        setInterval(function () {
            if (!state.appointmentId) return
            var hasAwaiting = (state.appointmentServices || []).some(function (s) {
                return s && s.pivot && normalizeString(s.pivot.status) === 'awaiting_lab'
            })
            if (!hasAwaiting) return
            refreshAppointmentServices().catch(function () {})
        }, 12000)

        loadMedicines().then(function () {
            if (appointmentSelect) {
                Array.prototype.slice.call(appointmentSelect.options).forEach(syncAppointmentOptionLabel)
            }
        }).catch(function () {
            if (typeof showToast === 'function') showToast('Unable to load medicines or user profile.', 'error')
        })

        var consultAppointmentBtn = document.getElementById('consultAppointmentBtn')
        var consultAppointmentModal = document.getElementById('consultAppointmentModal')
        var consultAppointmentModalClose = document.getElementById('consultAppointmentModalClose')
        var consultAppointmentModalGrid = document.getElementById('consultAppointmentModalGrid')
        var consultAppointmentDisplay = document.getElementById('consultAppointmentDisplay')
        var consultAppointmentMeta = document.getElementById('consultAppointmentMeta')

        function openAppointmentModal() {
            if (consultAppointmentModal) consultAppointmentModal.classList.remove('hidden')
        }

        function closeAppointmentModal() {
            if (consultAppointmentModal) consultAppointmentModal.classList.add('hidden')
        }

        if (consultAppointmentBtn) {
            consultAppointmentBtn.addEventListener('click', openAppointmentModal)
        }
        if (consultAppointmentModalClose) {
            consultAppointmentModalClose.addEventListener('click', closeAppointmentModal)
        }
        if (consultAppointmentModal) {
            consultAppointmentModal.addEventListener('click', function (e) {
                if (e.target === consultAppointmentModal) closeAppointmentModal()
                var wrapper = consultAppointmentModal.querySelector('.max-w-4xl')
                if (wrapper && e.target !== wrapper && !wrapper.contains(e.target)) {
                    closeAppointmentModal()
                }
            })
        }

        if (consultAppointmentModal) {
            consultAppointmentModal.addEventListener('click', function (e) {
                var card = e.target.closest('.consult-appt-card')
                if (!card) return
                var apptId = card.getAttribute('data-appointment-id')
                if (!apptId || !appointmentSelect) return
                appointmentSelect.value = apptId
                var changeEvent = new Event('change', { bubbles: true })
                appointmentSelect.dispatchEvent(changeEvent)
                closeAppointmentModal()
            })
        }

        function updateAppointmentButtonDisplay() {
            if (!consultAppointmentDisplay || !appointmentSelect) return
            var option = appointmentSelect.options[appointmentSelect.selectedIndex]
            if (!option || !option.value) {
                consultAppointmentDisplay.textContent = 'Select a patient to start'
                if (consultAppointmentMeta) consultAppointmentMeta.textContent = ''
                return
            }
            var label = option.getAttribute('data-label') || option.textContent || ''
            var apptType = option.getAttribute('data-appointment-type') || ''
            var queueStatus = option.getAttribute('data-queue-status') || ''
            var apptStatus = option.getAttribute('data-status') || ''
            var displayStatus = (apptType === 'walk_in') ? queueStatus : apptStatus
            consultAppointmentDisplay.textContent = label
            if (consultAppointmentMeta) {
                consultAppointmentMeta.textContent = displayStatus ? 'Status: ' + displayStatus.charAt(0).toUpperCase() + displayStatus.slice(1) : ''
            }
        }
        if (appointmentSelect) {
            appointmentSelect.addEventListener('change', updateAppointmentButtonDisplay)
        }
        updateAppointmentButtonDisplay()
        updateSubmitAvailability()

        var consultVisitDetailOverlay = document.getElementById('consultVisitDetailOverlay')
        var consultVisitDetailClose = document.getElementById('consultVisitDetailClose')

        if (consultVisitDetailClose) {
            consultVisitDetailClose.addEventListener('click', function () {
                if (consultVisitDetailOverlay) { consultVisitDetailOverlay.classList.add('hidden'); consultVisitDetailOverlay.classList.remove('flex') }
            })
        }
        if (consultVisitDetailOverlay) {
            consultVisitDetailOverlay.addEventListener('click', function (e) {
                if (e.target === consultVisitDetailOverlay) { consultVisitDetailOverlay.classList.add('hidden'); consultVisitDetailOverlay.classList.remove('flex') }
            })
        }

        function consultOpenVisitDetail(visit) {
            if (!consultVisitDetailOverlay || !visit) return
            var appt = visit.appointment || {}
            var doctor = appt.doctor || {}
            var services = Array.isArray(appt.services) ? appt.services : []
            var prescriptions = Array.isArray(visit.prescriptions) ? visit.prescriptions : []

            var dateRaw = visit.visit_datetime || visit.transaction_datetime || ''
            var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
            setTextById('consultVisitDetailDate', dateText)
            setTextById('consultVisitDetailDoctor', fullName(doctor, 'Doctor'))

            var svcHtml = services.length
                ? services.map(function (s) {
                    var name = s.service_name || 'Unknown service'
                    var desc = s.description ? s.description : ''
                    var price = s.price != null ? formatCurrency(s.price) : ''
                    var parts = [name]
                    if (desc) parts.push('<span class="text-slate-400">' + escapeHtml(desc) + '</span>')
                    if (price) parts.push('<span class="font-medium text-slate-600">' + price + '</span>')
                    return '<div class="flex flex-wrap items-baseline gap-x-2">' + parts.join(' ') + '</div>'
                }).join('')
                : '-'
            var svcEl = document.getElementById('consultVisitDetailServices')
            if (svcEl) svcEl.innerHTML = svcHtml
            setTextById('consultVisitDetailFees', formatCurrency(visit.amount != null ? visit.amount : ''))

            var payStatus = visit.payment_status ? String(visit.payment_status) : '-'
            setTextById('consultVisitDetailPayment', payStatus.charAt(0).toUpperCase() + payStatus.slice(1))

            var apptStatus = appt.status ? String(appt.status) : ''
            var statusColors = {
                pending: 'bg-amber-50 text-amber-700 border-amber-200',
                confirmed: 'border-orange-200 bg-orange-50 text-orange-700',
                completed: 'border-green-200 bg-green-50 text-green-700',
                cancelled: 'bg-red-50 text-red-700 border-red-200',
                no_show: 'bg-slate-100 text-slate-600 border-slate-200',
                awaiting_payment: 'border-purple-200 bg-purple-50 text-purple-700',
                waiting: 'bg-amber-50 text-amber-700 border-amber-100',
                serving: 'bg-blue-50 text-blue-700 border-blue-100',
                done: 'bg-emerald-50 text-emerald-700 border-emerald-100',
                skipped: 'bg-orange-50 text-orange-700 border-orange-100',
                on_hold: 'bg-purple-50 text-purple-700 border-purple-100',
            }
            var sc = statusColors[apptStatus] || 'bg-slate-50 text-slate-600 border-line'
            var sl = apptStatus ? apptStatus.charAt(0).toUpperCase() + apptStatus.slice(1).replace(/_/g, ' ') : '-'
            var statusEl = document.getElementById('consultVisitDetailStatus')
            if (statusEl) statusEl.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border ' + sc + '">' + escapeHtml(sl) + '</span>'

            var apptType = appt.appointment_type ? String(appt.appointment_type).replace(/_/g, '-') : '-'
            setTextById('consultVisitDetailApptType', apptType)

            setTextById('consultVisitDetailDiagnosis', visit.diagnosis || '-')
            setTextById('consultVisitDetailTreatment', visit.treatment_notes || '-')

            var rxHtml = ''
            if (prescriptions.length) {
                rxHtml = prescriptions.map(function (rx) {
                    var items = (rx.items || []).map(function (item) {
                        var med = item.medicine || {}
                        var medName = item.medicine_name || medicineDisplayName(med) || '-'
                        return medName + (item.dosage ? ' (' + item.dosage + ')' : '')
                    }).join(', ')
                    return items || (rx.notes || 'Prescription')
                }).join('; ')
            }
            setTextById('consultVisitDetailPrescriptions', rxHtml || '-')

            var labServices = services.filter(function (s) {
                return String(s.service_category || '').toLowerCase() === 'laboratory'
            }).map(function (s) {
                return s.service_name || 'Laboratory'
            })
            var labEl = document.getElementById('consultVisitDetailLab')
            if (labEl) labEl.textContent = labServices.length ? labServices.join(', ') : '-'

            consultVisitDetailOverlay.classList.remove('hidden')
            consultVisitDetailOverlay.classList.add('flex')
        }

        function setTextById(id, val) {
            var el = document.getElementById(id)
            if (el) el.textContent = val
        }

        var consultServiceDetailOverlay = document.getElementById('consultServiceDetailOverlay')
        var consultServiceDetailClose = document.getElementById('consultServiceDetailClose')

        function openServiceDetail(serviceId) {
            if (!consultServiceDetailOverlay || serviceId == null) return
            var services = state.appointmentServices || []
            var s = null
            for (var i = 0; i < services.length; i++) {
                if (String(services[i].service_id) === String(serviceId)) { s = services[i]; break }
            }
            if (!s) return
            setTextById('consultServiceDetailName', s.service_name || s.name || ('Service #' + s.service_id))
            setTextById('consultServiceDetailCategory', s.service_category || '')
            setTextById('consultServiceDetailFee', s.price != null ? formatCurrency(s.price) : '-')
            var mins = parseInt(s.duration_minutes, 10)
            setTextById('consultServiceDetailDuration', mins > 0 ? (mins + ' min') : '-')
            setTextById('consultServiceDetailDept', s.service_dept || '-')
            setTextById('consultServiceDetailDescription', s.description ? String(s.description) : 'No description available.')
            var st = consultServiceStatus(s)
            var statusEl = document.getElementById('consultServiceDetailStatus')
            if (statusEl) statusEl.innerHTML = '<span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ' + st.cls + '">' + escapeHtml(st.label) + '</span>'
            state.serviceDetailPivotId = (s.pivot && s.pivot.id) ? String(s.pivot.id) : ''
            var statusSelect = document.getElementById('consultServiceDetailStatusSelect')
            if (statusSelect) statusSelect.value = (s.pivot && s.pivot.status) ? String(s.pivot.status) : 'pending'
            var isDirectLab = normalizeString(s.service_category) === 'laboratory' && s.requires_consultation !== true
            var updateBtn = document.getElementById('consultServiceDetailStatusUpdate')
            var statusHint = document.getElementById('consultServiceDetailStatusHint')
            if (statusSelect) {
                statusSelect.disabled = isDirectLab
                statusSelect.classList.toggle('cursor-not-allowed', isDirectLab)
                statusSelect.classList.toggle('bg-slate-50', isDirectLab)
                statusSelect.classList.toggle('text-slate-400', isDirectLab)
            }
            if (updateBtn) {
                updateBtn.disabled = isDirectLab
                updateBtn.classList.toggle('opacity-50', isDirectLab)
                updateBtn.classList.toggle('cursor-not-allowed', isDirectLab)
            }
            if (statusHint) {
                statusHint.textContent = isDirectLab
                    ? 'This service does not require consultation - its status is managed by the laboratory workflow.'
                    : 'Use only to override an accidental status change.'
            }
            consultServiceDetailOverlay.classList.remove('hidden')
            consultServiceDetailOverlay.classList.add('flex')
        }
        if (consultServiceDetailClose) {
            consultServiceDetailClose.addEventListener('click', function () {
                if (consultServiceDetailOverlay) { consultServiceDetailOverlay.classList.add('hidden'); consultServiceDetailOverlay.classList.remove('flex') }
            })
        }
        var consultServiceDetailStatusUpdate = document.getElementById('consultServiceDetailStatusUpdate')
        if (consultServiceDetailStatusUpdate) {
            consultServiceDetailStatusUpdate.addEventListener('click', function () {
                var pivotId = state.serviceDetailPivotId || ''
                var statusSelect = document.getElementById('consultServiceDetailStatusSelect')
                if (!pivotId || !statusSelect) return
                if (statusSelect.disabled) {
                    if (typeof showToast === 'function') showToast('This service\'s status is managed by the laboratory workflow.', 'info')
                    return
                }
                var next = statusSelect.value
                var current = ''
                ;(state.appointmentServices || []).some(function (s) {
                    if (s && s.pivot && String(s.pivot.id) === pivotId) { current = normalizeString(s.pivot.status); return true }
                    return false
                })
                if (String(next) === current) {
                    if (typeof showToast === 'function') showToast('Status is already "' + next + '".', 'info')
                    return
                }
                var label = (consultServiceStatusMeta[next] && consultServiceStatusMeta[next].label) || next
                askConfirm({
                    title: 'Update Service Status',
                    message: 'Update this service status to "' + label + '"?',
                    okText: 'Update',
                    onConfirm: function () {
                        updateServiceStatus(pivotId, next).then(function (ok) {
                            if (ok && consultServiceDetailOverlay) {
                                consultServiceDetailOverlay.classList.add('hidden')
                                consultServiceDetailOverlay.classList.remove('flex')
                            }
                        })
                    }
                })
            })
        }
        if (consultServiceDetailOverlay) {
            consultServiceDetailOverlay.addEventListener('click', function (e) {
                if (e.target === consultServiceDetailOverlay) { consultServiceDetailOverlay.classList.add('hidden'); consultServiceDetailOverlay.classList.remove('flex') }
            })
        }

        var consultRxDetailOverlay = document.getElementById('consultRxDetailOverlay')
        var consultRxDetailClose = document.getElementById('consultRxDetailClose')

        function openMedicineDetail(medicineId) {
            if (!consultRxDetailOverlay || medicineId == null) return
            var sel = null
            ;(state.selectedMedicines || []).forEach(function (m) {
                if (String(m.medicine_id) === String(medicineId)) sel = m
            })
            if (!sel) return
            var med = state.medicinesById ? state.medicinesById[String(medicineId)] : null

            var name = sel.medicine_name || (med ? medicineDisplayName(med) : ('Medicine #' + sel.medicine_id))
            var generic = med && med.generic_name ? med.generic_name : ''
            setTextById('consultRxDetailName', name)
            setTextById('consultRxDetailGeneric', generic)

            var catEl = document.getElementById('consultRxDetailCategory')
            if (catEl) {
                catEl.innerHTML = med && med.medicine_category
                    ? '<span class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">' + escapeHtml(String(med.medicine_category)) + '</span>'
                    : ''
            }

            var rxRows = ''
            if (sel.dosage) rxRows += rxDetailRow('Dosage', sel.dosage)
            if (sel.frequency) rxRows += rxDetailRow('Frequency', sel.frequency)
            if (sel.duration) rxRows += rxDetailRow('Duration', sel.duration)
            if (sel.instructions) rxRows += rxDetailRow('Instructions', sel.instructions)
            var rxEl = document.getElementById('consultRxDetailRxRows')
            if (rxEl) rxEl.innerHTML = rxRows || '<div class="text-sm text-slate-400">No prescription details recorded.</div>'

            setTextById('consultRxDetailDosageForm', med && med.dosage_form ? med.dosage_form : '-')
            setTextById('consultRxDetailStrength', med && med.strength ? med.strength : '-')
            setTextById('consultRxDetailIndications', med && med.indications ? String(med.indications) : 'No indications recorded.')
            setTextById('consultRxDetailContra', med && med.contraindications ? String(med.contraindications) : 'No contraindications recorded.')

            consultRxDetailOverlay.classList.remove('hidden')
            consultRxDetailOverlay.classList.add('flex')
        }
        if (consultRxDetailClose) {
            consultRxDetailClose.addEventListener('click', function () {
                if (consultRxDetailOverlay) { consultRxDetailOverlay.classList.add('hidden'); consultRxDetailOverlay.classList.remove('flex') }
            })
        }
        if (consultRxDetailOverlay) {
            consultRxDetailOverlay.addEventListener('click', function (e) {
                if (e.target === consultRxDetailOverlay) { consultRxDetailOverlay.classList.add('hidden'); consultRxDetailOverlay.classList.remove('flex') }
            })
        }
        if (elRxGrid) {
            elRxGrid.addEventListener('click', function (e) {
                var card = e.target.closest('[data-rx-card-id]')
                if (!card) return
                openMedicineDetail(card.getAttribute('data-rx-card-id'))
            })
        }

        if (!window.__doctorConsultVisitDetailBound) {
            window.__doctorConsultVisitDetailBound = true
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.doctor-visit-detail-btn')
                if (!btn) return
                try {
                    var visitData = JSON.parse(btn.getAttribute('data-visit') || '{}')
                    consultOpenVisitDetail(visitData)
                } catch (err) { console.error('Visit detail open failed:', err) }
            })
        }

        if (historyTimeline) {
            historyTimeline.addEventListener('click', function (e) {
                var card = e.target.closest('[data-history-id]')
                if (!card) return
                if (e.target.closest('[data-toggle-history-vitals]')) return
                var txId = card.getAttribute('data-history-id')
                if (!txId) return
                var tx = state.history.find(function (h) {
                    return String(h.transaction_id || h.appointment_id) === txId
                })
                if (tx) {
                    consultOpenVisitDetail(tx)
                }
            })
        }

        var consultViewProfileBtn = document.getElementById('consultViewProfileBtn')

        var currentPatientId = null
        var cachedPatientData = null
        var cachedMedBgRows = null
        var cachedVisitRows = null
        var cachedVitalRows = null
        var cachedLabRows = null
        var cachedDependentRows = null
        var cachedParentData = null
        var consultPatientPanelCache = {}
        var labFilterDept = ''
        var labFilterFrom = ''
        var labFilterTo = ''
        var visitFilterFrom = ''
        var visitFilterTo = ''

        var viewOverlay = document.getElementById('doctorPrViewOverlay')
        var viewClose = document.getElementById('doctorPrViewClose')
        var viewProfilePic = document.getElementById('doctorPrViewProfilePic')
        var viewEditBtn = document.getElementById('doctorPrViewEditBtn')
        var viewTabButtons = Array.prototype.slice.call(document.querySelectorAll('.doctor-pr-view-tab'))
        var viewTabContents = {}
        document.querySelectorAll('.doctor-pr-view-tab-content').forEach(function (el) {
            var id = el.getAttribute('id') || ''
            var key = id.replace('doctorPrViewTab', '').toLowerCase()
            viewTabContents[key] = el
        })
        var prDetailFirstname = document.getElementById('prDetailFirstname')
        var prDetailMiddlename = document.getElementById('prDetailMiddlename')
        var prDetailLastname = document.getElementById('prDetailLastname')
        var prDetailBirthdate = document.getElementById('prDetailBirthdate')
        var prDetailBarangay = document.getElementById('prDetailBarangay')
        var prDetailAddress = document.getElementById('prDetailAddress')
        var prDetailSex = document.getElementById('prDetailSex')
        var prDetailCivilStatus = document.getElementById('prDetailCivilStatus')
        var prDetailNationality = document.getElementById('prDetailNationality')
        var prDetailContact = document.getElementById('prDetailContact')
        var prDetailPhic = document.getElementById('prDetailPhic')
        var prDetailOccupation = document.getElementById('prDetailOccupation')
        var prDetailEmergContact = document.getElementById('prDetailEmergContact')
        var prDetailEmergNumber = document.getElementById('prDetailEmergNumber')
        var viewVerificationStatus = document.getElementById('doctorPrViewVerificationStatus')
        var viewPatientType = document.getElementById('doctorPrViewPatientType')
        var viewVerificationId = document.getElementById('doctorPrViewVerificationId')

        var currentViewTab = 'profile'

        var activeDependentRecord = null
        var activeDependentTab = 'background'
        var activeDependentMedBgRows = null
        var activeDependentVisitRows = null
        var activeDependentVitalRows = null
        var activeDependentVerification = null

        window._doctorShowingDependentProfile = false
        window._doctorDependentProfileId = null

        var defaultProfilePicHtml = '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>'

        function cloneList(list) {
            return Array.isArray(list) ? list.slice() : []
        }

        function sortVitalsRows(rows) {
            return cloneList(rows).sort(function (a, b) {
                var aDate = new Date(a && (a.recorded_at || a.appointment_datetime || a.created_at || 0)).getTime() || 0
                var bDate = new Date(b && (b.recorded_at || b.appointment_datetime || b.created_at || 0)).getTime() || 0
                return bDate - aDate
            })
        }

        function buildVitalsRowsFromState() {
            var rows = cloneList(state.vitalsHistory)
            if (state.vitals && state.vitals.appointment_id != null) {
                var currentAppointmentId = String(state.vitals.appointment_id)
                var exists = rows.some(function (row) {
                    return row && row.appointment_id != null && String(row.appointment_id) === currentAppointmentId
                })
                if (!exists) rows.unshift(state.vitals)
            }
            return sortVitalsRows(rows)
        }

        function getConsultPatientPanelCache(patientId) {
            var key = String(patientId || '')
            if (!key) return null
            if (!consultPatientPanelCache[key]) {
                consultPatientPanelCache[key] = {
                    patient: null,
                    medBgRows: null,
                    visitRows: null,
                    vitalRows: null,
                    labRows: null,
                    verification: null,
                    dependents: null,
                    parent: null,
                    promises: {}
                }
            }
            return consultPatientPanelCache[key]
        }

        function applyVerificationToView(verification) {
            if (!verification) {
                if (viewVerificationStatus) viewVerificationStatus.textContent = '-'
                if (viewPatientType) viewPatientType.textContent = '-'
                if (viewVerificationId) viewVerificationId.textContent = '-'
                return
            }
            var verStatus = verification.status ? String(verification.status) : 'Not submitted'
            var verType = verification.type ? String(verification.type) : '-'
            if (viewVerificationStatus) viewVerificationStatus.textContent = verStatus
            if (viewPatientType) viewPatientType.textContent = verType
            var isVerified = verStatus.toLowerCase() === 'verified' || verStatus.toLowerCase() === 'approved'
            if (viewVerificationId) {
                if (isVerified && verification.document_url) {
                    var docUrl = String(verification.document_url)
                    viewVerificationId.innerHTML = '<a href="#" data-document-url="' + docUrl.replace(/"/g, '&quot;') + '" class="text-green-700 underline hover:text-green-800">View ID</a>'
                } else {
                    viewVerificationId.textContent = isVerified ? '-' : '-'
                }
            }
        }

        function syncModalRowsFromCache(patientId) {
            var entry = getConsultPatientPanelCache(patientId)
            if (!entry) return
            cachedMedBgRows = entry.medBgRows == null ? null : cloneList(entry.medBgRows)
            cachedVisitRows = entry.visitRows == null ? null : cloneList(entry.visitRows)
            cachedVitalRows = entry.vitalRows == null ? null : cloneList(entry.vitalRows)
            cachedLabRows = entry.labRows == null ? null : cloneList(entry.labRows)
            cachedDependentRows = entry.dependents == null ? null : cloneList(entry.dependents)
            cachedParentData = entry.parent || null
            applyVerificationToView(entry.verification)
        }

        function syncCurrentPatientPanelCacheFromState(patientId) {
            var entry = getConsultPatientPanelCache(patientId)
            if (!entry) return
            if (state.patientRecord && String(state.patientId || '') === String(patientId)) {
                entry.patient = Object.assign({}, entry.patient || {}, state.patientRecord)
                cachedPatientData = entry.patient
            }
            if (Array.isArray(state.medicalBackground)) {
                entry.medBgRows = cloneList(state.medicalBackground)
            }
            if (Array.isArray(state.history)) {
                entry.visitRows = cloneList(state.history)
            }
            var vitalRows = buildVitalsRowsFromState()
            entry.vitalRows = vitalRows
            if (currentPatientId && String(currentPatientId) === String(patientId)) {
                syncModalRowsFromCache(patientId)
            }
        }

        function ensureConsultPatientBasicInfo(patientId) {
            var entry = getConsultPatientPanelCache(patientId)
            if (!entry) return Promise.resolve(null)
            if (entry.patient) return Promise.resolve(entry.patient)
            if (state.patientRecord && String(state.patientId || '') === String(patientId)) {
                entry.patient = Object.assign({}, state.patientRecord)
                return Promise.resolve(entry.patient)
            }
            if (entry.promises.patient) return entry.promises.patient
            entry.promises.patient = api('{{ url('/api/users') }}/' + encodeURIComponent(String(patientId)))
                .then(function (patientData) {
                    entry.patient = patientData || null
                    if (currentPatientId && String(currentPatientId) === String(patientId) && entry.patient) {
                        cachedPatientData = entry.patient
                        populatePatientDetails(entry.patient)
                    }
                    return entry.patient
                })
                .catch(function () { return entry.patient || null })
                .finally(function () { entry.promises.patient = null })
            return entry.promises.patient
        }

        function ensureConsultPatientVerification(patientId) {
            var entry = getConsultPatientPanelCache(patientId)
            if (!entry) return Promise.resolve(null)
            if (entry.verification !== null) {
                if (currentPatientId && String(currentPatientId) === String(patientId)) applyVerificationToView(entry.verification)
                return Promise.resolve(entry.verification)
            }
            if (entry.promises.verification) return entry.promises.verification
            entry.promises.verification = api('{{ url('/api/patient-verifications') }}?per_page=1&patient_id=' + encodeURIComponent(String(patientId)))
                .then(function (data) {
                    var rows = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : [])
                    entry.verification = rows && rows.length ? rows[0] : { status: 'Not submitted', type: '-', document_url: '' }
                    if (currentPatientId && String(currentPatientId) === String(patientId)) applyVerificationToView(entry.verification)
                    return entry.verification
                })
                .catch(function () {
                    entry.verification = { status: '-', type: '-', document_url: '' }
                    if (currentPatientId && String(currentPatientId) === String(patientId)) applyVerificationToView(entry.verification)
                    return entry.verification
                })
                .finally(function () { entry.promises.verification = null })
            return entry.promises.verification
        }

        function ensureConsultPatientDependents(patientId) {
            var entry = getConsultPatientPanelCache(patientId)
            if (!entry) return Promise.resolve(null)
            if (entry.dependents !== null) {
                if (currentPatientId && String(currentPatientId) === String(patientId)) {
                    cachedDependentRows = cloneList(entry.dependents)
                }
                return Promise.resolve(entry.dependents)
            }
            if (entry.promises.dependents) return entry.promises.dependents
            entry.promises.dependents = api('{{ url('/api/users') }}/' + encodeURIComponent(String(patientId)) + '/dependents')
                .then(function (data) {
                    entry.dependents = Array.isArray(data) ? data : (Array.isArray(data.data) ? data.data : [])
                    if (currentPatientId && String(currentPatientId) === String(patientId)) {
                        cachedDependentRows = cloneList(entry.dependents)
                        if (currentViewTab === 'dependents') renderViewTabContent('dependents')
                    }
                    return entry.dependents
                })
                .catch(function () {
                    entry.dependents = []
                    if (currentPatientId && String(currentPatientId) === String(patientId)) {
                        cachedDependentRows = []
                        if (currentViewTab === 'dependents') renderViewTabContent('dependents')
                    }
                    return entry.dependents
                })
                .finally(function () { entry.promises.dependents = null })
            return entry.promises.dependents
        }

        function ensureConsultPatientLab(patientId) {
            var entry = getConsultPatientPanelCache(patientId)
            if (!entry) return Promise.resolve(null)
            if (entry.labRows !== null) {
                if (currentPatientId && String(currentPatientId) === String(patientId)) {
                    cachedLabRows = cloneList(entry.labRows)
                    if (currentViewTab === 'lab') renderViewTabContent('lab')
                }
                return Promise.resolve(entry.labRows)
            }
            if (entry.promises.lab) return entry.promises.lab
            entry.promises.lab = api('{{ url('/laboratory/requests') }}?per_page=100&patient_id=' + encodeURIComponent(String(patientId)))
                .then(function (data) {
                    entry.labRows = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : [])
                    if (currentPatientId && String(currentPatientId) === String(patientId)) {
                        cachedLabRows = cloneList(entry.labRows)
                        if (currentViewTab === 'lab') renderViewTabContent('lab')
                    }
                    return entry.labRows
                })
                .catch(function () {
                    entry.labRows = []
                    if (currentPatientId && String(currentPatientId) === String(patientId)) {
                        cachedLabRows = []
                        if (currentViewTab === 'lab') renderViewTabContent('lab')
                    }
                    return entry.labRows
                })
                .finally(function () { entry.promises.lab = null })
            return entry.promises.lab
        }

        function warmConsultPatientPanelData(patientId) {
            var entry = getConsultPatientPanelCache(patientId)
            if (!entry) return
            syncCurrentPatientPanelCacheFromState(patientId)
            ensureConsultPatientBasicInfo(patientId)
            ensureConsultPatientVerification(patientId)
            ensureConsultPatientDependents(patientId)
        }

        function displayValue(value) {
            return (value != null && value !== '') ? String(value) : '-'
        }

        function sexLabel(value) {
            var text = displayValue(value)
            if (text === '-') return text
            return text.charAt(0).toUpperCase() + text.slice(1)
        }

        function fullName(p, fallback) {
            if (!p) return fallback || '-'
            var parts = []
            if (p.firstname) parts.push(String(p.firstname))
            if (p.middlename) parts.push(String(p.middlename))
            if (p.lastname) parts.push(String(p.lastname))
            var name = parts.join(' ').trim()
            if (name) return name
            if (p.email) return String(p.email)
            return fallback || ('#' + (p.user_id || ''))
        }

        function categoryLabel(key) {
            var k = String(key || '')
            if (k === 'allergy_food') return 'Food'
            if (k === 'allergy_drug') return 'Drug'
            if (k === 'condition') return 'Condition'
            return k || '-'
        }

        function buildTableHtml(headers, rowsHtml, emptyMessage, loadingMessage) {
            var headerHtml = headers.map(function (header) {
                return '<th class="py-2 pr-4 font-semibold">' + escapeHtml(header) + '</th>'
            }).join('')
            var bodyHtml = rowsHtml
            if (!bodyHtml) {
                var message = loadingMessage || emptyMessage
                if (loadingMessage) {
                    bodyHtml = '<tr><td colspan="' + headers.length + '" class="py-4 text-center text-sm text-slate-400">' + escapeHtml(message) + '</td></tr>'
                } else {
                    bodyHtml = '<tr><td colspan="' + headers.length + '" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">' + escapeHtml(message) + '</span></div></td></tr>'
                }
            }
            return '<div class="overflow-x-auto"><table class="min-w-full text-left text-xs text-slate-600"><thead><tr class="border-b border-slate-300 text-xs text-slate-400">' + headerHtml + '</tr></thead><tbody>' + bodyHtml + '</tbody></table></div>'
        }

        function formatRecordedAt(value) {
            var raw = value ? String(value) : ''
            if (!raw) return '-'
            return mhoFormatDateTime(raw)
        }

        function formatNumeric(value, decimals) {
            if (value == null || value === '') return '-'
            var num = typeof value === 'number' ? value : parseFloat(value)
            if (isNaN(num)) return '-'
            return num.toFixed(decimals == null ? 1 : decimals)
        }

        function formatCurrency(value) {
            if (value == null || value === '') return '-'
            var num = typeof value === 'number' ? value : parseFloat(value)
            if (isNaN(num)) return '-'
            return 'PHP ' + num.toFixed(2)
        }

        function formatBirthdate(val) {
            if (!val) return '-'
            return String(val).slice(0, 10)
        }

        function ageFromBirthdate(birthdate) {
            if (!birthdate) return null
            var d = new Date(String(birthdate))
            if (isNaN(d.getTime())) return null
            var today = new Date()
            var age = today.getFullYear() - d.getFullYear()
            var m = today.getMonth() - d.getMonth()
            if (m < 0 || (m === 0 && today.getDate() < d.getDate())) age--
            if (age < 0) return null
            return age
        }

        function setViewTabActive(tabKey) {
            viewTabButtons.forEach(function (btn) {
                var key = btn.getAttribute('data-view-tab') || ''
                btn.classList.remove('bg-green-600', 'text-white', 'border-green-600', 'bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                if (key === tabKey) {
                    btn.classList.add('bg-green-600', 'text-white', 'border-green-600')
                } else {
                    btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                }
            })
        }

        var medBgEditingId = null

        function buildCategoryOptions(selected) {
            var cats = [
                { value: 'allergy_food', label: 'Food' },
                { value: 'allergy_drug', label: 'Drug' },
                { value: 'condition', label: 'Condition' },
                { value: 'history_present_illness', label: 'Present Illness' },
                { value: 'family_social_history', label: 'Family/Social' },
                { value: 'surgical_history', label: 'Surgical' },
            ]
            return cats.map(function (c) {
                var sel = c.value === selected ? ' selected' : ''
                return '<option value="' + c.value + '"' + sel + '>' + escapeHtml(c.label) + '</option>'
            }).join('')
        }

        function renderViewTabContent(tabKey) {
            var container = viewTabContents[tabKey]
            if (!container) return
            if (tabKey === 'background') {
                var headers = ['Category', 'Name', 'Diagnosis Date', 'Procedure Date', 'Notes', '']
                if (cachedMedBgRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No medical background entries found.', 'Loading medical background entries...')
                    return
                }
                var rowsHtml = ''
                cachedMedBgRows.forEach(function (row) {
                    var rowId = row && row.medical_background_id ? String(row.medical_background_id) : ''
                    var rawDate = row && row.diagnosis_date ? String(row.diagnosis_date) : ''
                    var diagnosisDate = rawDate ? rawDate.slice(0, 10) : ''
                    var procedureDate = row && row.procedure_date ? String(row.procedure_date).slice(0, 10) : ''
                    if (medBgEditingId === rowId) {
                        var prefix = 'medbg-edit-' + rowId
                        var catOpts = buildCategoryOptions(row.category)
                        var dtPicker = '<input type="date" value="' + escapeHtml(diagnosisDate) + '" class="' + prefix + '-date w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                        var procPicker = '<input type="date" value="' + escapeHtml(procedureDate) + '" class="' + prefix + '-proc w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                        var notesInput = '<input type="text" value="' + escapeHtml(row && row.notes ? String(row.notes) : '') + '" class="' + prefix + '-notes w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="Notes">'
                        rowsHtml += '<tr class="border-b border-amber-200 bg-amber-50/40">' +
                            '<td class="py-2 pr-4"><select class="' + prefix + '-cat w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' + catOpts + '</select></td>' +
                            '<td class="py-2 pr-4"><input type="text" value="' + escapeHtml(row && row.name ? String(row.name) : '') + '" class="' + prefix + '-name w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400"></td>' +
                            '<td class="py-2 pr-4">' + dtPicker + '</td>' +
                            '<td class="py-2 pr-4">' + procPicker + '</td>' +
                            '<td class="py-2 pr-4">' + notesInput + '</td>' +
                            '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                                '<button type="button" class="medbg-edit-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-medbg-id="' + escapeHtml(rowId) + '">Save</button>' +
                                '<button type="button" class="medbg-edit-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-500 hover:bg-slate-50" data-medbg-id="' + escapeHtml(rowId) + '">Cancel</button>' +
                            '</td>' +
                        '</tr>'
                    } else {
                        rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                            '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(categoryLabel(row.category)) + '</td>' +
                            '<td class="py-2 pr-4 text-sm text-slate-700">' + escapeHtml(row && row.name ? String(row.name) : '-') + '</td>' +
                            '<td class="py-2 pr-4 text-sm text-slate-500">' + (diagnosisDate ? escapeHtml(diagnosisDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-sm text-slate-500">' + (procedureDate ? escapeHtml(procedureDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-sm text-slate-500">' + (row && row.notes ? escapeHtml(String(row.notes)) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-right"><button type="button" class="medbg-edit-btn text-xs font-semibold text-green-600 hover:text-green-700 underline" data-medbg-id="' + escapeHtml(rowId) + '">Edit</button></td>' +
                        '</tr>'
                    }
                })
                var headerHtml = '<div class="flex items-center justify-between mb-3">' +
                    '<div class="text-sm font-semibold text-slate-700">Medical Background</div>' +
                    '<button type="button" class="medbg-add-btn text-sm font-semibold text-green-700 hover:text-green-800 underline">+ Add entry</button>' +
                '</div>'
                container.innerHTML = headerHtml + buildTableHtml(headers, rowsHtml, 'No medical background entries found.')
            } else if (tabKey === 'visits') {
                var headers = ['Doctor', 'Visit date', 'Fees', 'Status', 'Action']
                if (cachedVisitRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No visits found.', 'Loading visit history...')
                    return
                }
                var visitFilterBar = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
                    '<div class="text-sm font-semibold text-slate-700 mr-1">Visit History</div>' +
                    '<div class="flex-1"></div>' +
                    '<input type="date" value="' + escapeHtml(visitFilterFrom) + '" class="pr-visit-filter-from rounded-lg border border-slate-200 px-2 py-1 text-sm text-slate-600 outline-none focus:border-green-400" title="From date">' +
                    '<span class="text-sm text-slate-400">to</span>' +
                    '<input type="date" value="' + escapeHtml(visitFilterTo) + '" class="pr-visit-filter-to rounded-lg border border-slate-200 px-2 py-1 text-sm text-slate-600 outline-none focus:border-green-400" title="To date">' +
                    '<button type="button" class="pr-visit-filter-clear text-sm font-semibold text-green-700 hover:text-green-800 underline">Clear</button>' +
                '</div>'
                var filteredVisits = (visitFilterFrom || visitFilterTo)
                    ? cachedVisitRows.filter(function (visit) {
                        var raw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime).slice(0, 10) : ''
                        if (!raw) return true
                        if (visitFilterFrom && raw < visitFilterFrom) return false
                        if (visitFilterTo && raw > visitFilterTo) return false
                        return true
                    })
                    : cachedVisitRows
                var rowsHtml = ''
                filteredVisits.forEach(function (visit) {
                    var appointment = visit && visit.appointment ? visit.appointment : null
                    var doctor = appointment && appointment.doctor ? appointment.doctor : null
                    var dateRaw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime) : ''
                    var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
                    var apptStatus = (appointment && appointment.status) ? String(appointment.status) : ''
                    var statusColors = {
                        pending: 'bg-amber-50 text-amber-700 border-amber-200',
                        confirmed: 'border-orange-200 bg-orange-50 text-orange-700',
                        completed: 'border-green-200 bg-green-50 text-green-700',
                        cancelled: 'bg-red-50 text-red-700 border-red-200',
                        no_show: 'bg-slate-100 text-slate-600 border-slate-200',
                        awaiting_payment: 'border-purple-200 bg-purple-50 text-purple-700',
                        waiting: 'bg-amber-50 text-amber-700 border-amber-100',
                        serving: 'bg-blue-50 text-blue-700 border-blue-100',
                        done: 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        skipped: 'bg-orange-50 text-orange-700 border-orange-100',
                        on_hold: 'bg-purple-50 text-purple-700 border-purple-100',
                    }
                    var statusClass = statusColors[apptStatus] || 'bg-slate-50 text-slate-600 border-line'
                    var statusLabel = apptStatus ? apptStatus.charAt(0).toUpperCase() + apptStatus.slice(1).replace(/_/g, ' ') : '-'
                    rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-2 pr-4 text-sm text-slate-700">' + escapeHtml(fullName(doctor, 'Doctor')) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(dateText) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-700">' + escapeHtml(formatCurrency(visit && visit.amount != null ? visit.amount : '')) + '</td>' +
                        '<td class="py-2 pr-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border ' + statusClass + '">' + escapeHtml(statusLabel) + '</span></td>' +
                        '<td class="py-2 pr-4"><button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-300 doctor-visit-detail-btn" data-visit=\'' + escapeHtml(JSON.stringify(visit).replace(/'/g, '&#39;')) + '\'>Details</button></td>' +
                    '</tr>'
                })
                container.innerHTML = visitFilterBar + buildTableHtml(headers, rowsHtml, 'No visits found.')
                var vFrom = container.querySelector('.pr-visit-filter-from')
                var vTo = container.querySelector('.pr-visit-filter-to')
                var vClear = container.querySelector('.pr-visit-filter-clear')
                if (vFrom) vFrom.addEventListener('change', function () { visitFilterFrom = vFrom.value; setViewTab('visits') })
                if (vTo) vTo.addEventListener('change', function () { visitFilterTo = vTo.value; setViewTab('visits') })
                if (vClear) vClear.addEventListener('click', function () { visitFilterFrom = ''; visitFilterTo = ''; setViewTab('visits') })
            } else if (tabKey === 'vitals') {
                var headers = ['Recorded', 'Height (cm)', 'Weight (kg)', 'BP', 'Temp', 'Pulse']
                if (cachedVitalRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No vitals found.', 'Loading vitals history...')
                    return
                }
                var rowsHtml = ''
                cachedVitalRows.forEach(function (vital) {
                    var recorded = formatRecordedAt(vital && vital.recorded_at ? vital.recorded_at : (vital && vital.appointment_datetime ? vital.appointment_datetime : ''))
                    var height = vital && vital.height_cm != null ? formatNumeric(vital.height_cm, 1) : '-'
                    var weight = vital && vital.weight_kg != null ? formatNumeric(vital.weight_kg, 1) : '-'
                    var bp = vital && vital.blood_pressure ? String(vital.blood_pressure) : '-'
                    var temp = vital && vital.temperature != null ? formatNumeric(vital.temperature, 1) : '-'
                    var pulse = vital && vital.pulse_rate != null ? String(vital.pulse_rate) : '-'
                    rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-2 pr-4 text-sm text-slate-700">' + escapeHtml(recorded) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(height) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(weight) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(bp) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(temp) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(pulse) + '</td>' +
                    '</tr>'
                })
                container.innerHTML = buildTableHtml(headers, rowsHtml, 'No vitals found.')
            } else if (tabKey === 'lab') {
                var headers = ['Service', 'Department', 'Requested', 'Performed by', 'Status', 'Action']
                if (cachedLabRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No laboratory results found.', 'Loading laboratory history...')
                    return
                }
                var deptSet = {}
                cachedLabRows.forEach(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var dept = appSvc && appSvc.service && appSvc.service.service_dept ? String(appSvc.service.service_dept) : ''
                    if (dept) deptSet[dept] = true
                })
                var deptOptions = Object.keys(deptSet).sort().map(function (d) {
                    return '<option value="' + escapeHtml(d) + '"' + (labFilterDept === d ? ' selected' : '') + '>' + escapeHtml(d) + '</option>'
                }).join('')
                var labFilterBar = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
                    '<div class="text-sm font-semibold text-slate-700 mr-1">Laboratory History</div>' +
                    '<div class="flex-1"></div>' +
                    '<select class="pr-lab-filter-dept rounded-lg border border-slate-200 px-2 py-1 text-sm text-slate-600 outline-none focus:border-green-400" title="Filter by department">' +
                        '<option value="">All departments</option>' + deptOptions +
                    '</select>' +
                    '<input type="date" value="' + escapeHtml(labFilterFrom) + '" class="pr-lab-filter-from rounded-lg border border-slate-200 px-2 py-1 text-sm text-slate-600 outline-none focus:border-green-400" title="From date">' +
                    '<span class="text-sm text-slate-400">to</span>' +
                    '<input type="date" value="' + escapeHtml(labFilterTo) + '" class="pr-lab-filter-to rounded-lg border border-slate-200 px-2 py-1 text-sm text-slate-600 outline-none focus:border-green-400" title="To date">' +
                    '<button type="button" class="pr-lab-filter-clear text-sm font-semibold text-green-700 hover:text-green-800 underline">Clear</button>' +
                '</div>'
                var filteredLab = cachedLabRows.filter(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    if (labFilterDept) {
                        var dept = appSvc && appSvc.service && appSvc.service.service_dept ? String(appSvc.service.service_dept) : ''
                        if (dept !== labFilterDept) return false
                    }
                    var raw = lr.requested_at ? String(lr.requested_at).slice(0, 10) : ''
                    if (raw) {
                        if (labFilterFrom && raw < labFilterFrom) return false
                        if (labFilterTo && raw > labFilterTo) return false
                    }
                    return true
                })
                var labRowsHtml = ''
                filteredLab.forEach(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var svc = appSvc && appSvc.service ? appSvc.service : null
                    var svcName = svc && svc.service_name ? String(svc.service_name) : 'Laboratory'
                    var dept = svc && svc.service_dept ? String(svc.service_dept) : '-'
                    var reqRaw = lr.requested_at ? String(lr.requested_at) : ''
                    var reqText = reqRaw ? mhoFormatDateTime(reqRaw) : '-'
                    var lrStatus = lr.status ? String(lr.status) : ''
                    var lrColors = {
                        queued: 'bg-amber-50 text-amber-700 border-amber-200',
                        processing: 'bg-sky-50 text-sky-700 border-sky-200',
                        completed: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        cancelled: 'bg-rose-50 text-rose-700 border-rose-200',
                    }
                    var lrColor = lrColors[lrStatus] || 'bg-slate-100 text-slate-600 border-slate-200'
                    var lrLabel = lrStatus ? lrStatus.charAt(0).toUpperCase() + lrStatus.slice(1).replace(/_/g, ' ') : 'Pending'
                    var result = lr.lab_result || lr.labResult || {}
                    var performedBy = result.performed_by || result.performedBy || null
                    var pbParts = []
                    if (performedBy) {
                        if (performedBy.firstname) pbParts.push(String(performedBy.firstname))
                        if (performedBy.middlename) pbParts.push(String(performedBy.middlename))
                        if (performedBy.lastname) pbParts.push(String(performedBy.lastname))
                    }
                    var pbName = pbParts.join(' ').trim() || (performedBy && performedBy.email ? String(performedBy.email) : '-')
                    var hasResult = lr.lab_request_id && result.lab_result_id
                    var actionHtml = hasResult
                        ? '<button type="button" data-view-lab-result="' + escapeHtml(String(lr.lab_request_id)) + '" class="inline-flex items-center gap-1 rounded-lg border border-purple-200 bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700 hover:bg-purple-100 focus:outline-none focus:ring-2 focus:ring-purple-200">See result</button>'
                        : '<span class="text-xs text-slate-400">No result yet</span>'
                    labRowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-2 pr-4 text-sm text-slate-700">' + escapeHtml(svcName) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500">' + escapeHtml(dept) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500 whitespace-nowrap">' + escapeHtml(reqText) + '</td>' +
                        '<td class="py-2 pr-4 text-sm text-slate-500 whitespace-nowrap">' + escapeHtml(pbName) + '</td>' +
                        '<td class="py-2 pr-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border ' + lrColor + '">' + escapeHtml(lrLabel) + '</span></td>' +
                        '<td class="py-2 pr-4 text-right">' + actionHtml + '</td>' +
                    '</tr>'
                })
                container.innerHTML = labFilterBar + buildTableHtml(headers, labRowsHtml, 'No laboratory results found for this patient.')
                var dSelect = container.querySelector('.pr-lab-filter-dept')
                var lFrom = container.querySelector('.pr-lab-filter-from')
                var lTo = container.querySelector('.pr-lab-filter-to')
                var lClear = container.querySelector('.pr-lab-filter-clear')
                if (dSelect) dSelect.addEventListener('change', function () { labFilterDept = dSelect.value; setViewTab('lab') })
                if (lFrom) lFrom.addEventListener('change', function () { labFilterFrom = lFrom.value; setViewTab('lab') })
                if (lTo) lTo.addEventListener('change', function () { labFilterTo = lTo.value; setViewTab('lab') })
                if (lClear) lClear.addEventListener('click', function () { labFilterDept = ''; labFilterFrom = ''; labFilterTo = ''; setViewTab('lab') })
            } else if (tabKey === 'dependents') {
                var patient = currentPatientId ? findPatientById(currentPatientId) : null
                var isDependent = patient && patient.is_dependent
                var depBtn = document.getElementById('doctorPrViewTabDependentsBtn')
                if (depBtn) depBtn.textContent = isDependent ? 'Parent/Guardian' : 'Dependents'

                if (window._doctorShowingDependentProfile) {
                    renderDependentProfileInline(container)
                    return
                }

                if (isDependent) {
                    var parentId = patient.parent_user_id
                    if (!parentId) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-sm text-slate-500">No parent/guardian linked to this account.</div></div>'
                        return
                    }
                    if (!cachedParentData) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-sm text-slate-500">Loading parent information...</div></div>'
                        fetchConsultParentData(parentId)
                        return
                    }
                    renderParentOrDependentCards(container, [cachedParentData], 'parent')
                } else {
                    if (cachedDependentRows == null) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-sm text-slate-500">Loading dependents...</div></div>'
                        return
                    }
                    if (!cachedDependentRows.length) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-sm text-slate-500">No dependents found for this patient.</div></div>'
                        return
                    }
                    renderParentOrDependentCards(container, cachedDependentRows, 'dependent')
                }
            }
        }

        function setViewTab(tabKey) {
            if (!tabKey || !currentPatientId) return
            currentViewTab = tabKey
            setViewTabActive(tabKey)
            Object.keys(viewTabContents).forEach(function (key) {
                if (viewTabContents[key]) {
                    viewTabContents[key].classList.toggle('hidden', key !== tabKey)
                }
            })
            renderViewTabContent(tabKey)
        }

        var bgContainer = viewTabContents['background']
        if (bgContainer) {
            bgContainer.addEventListener('click', function (e) {
                var addBtn = e.target.closest('.medbg-add-btn')
                if (addBtn) {
                    e.preventDefault()
                    var tbody = bgContainer.querySelector('table tbody')
                    if (!tbody) return
                    var uid = 'new-' + Date.now()
                    var dtPicker = '<input type="date" class="medbg-' + uid + '-date w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                    var tr = document.createElement('tr')
                    tr.className = 'border-b border-green-200 bg-green-50/40'
                    tr.setAttribute('data-new-row', uid)
                    tr.innerHTML =
                        '<td class="py-2 pr-4">' +
                            '<select class="medbg-' + uid + '-cat w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' +
                                buildCategoryOptions('') +
                            '</select>' +
                        '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="text" class="medbg-' + uid + '-name w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="e.g. Penicillin">' +
                        '</td>' +
                        '<td class="py-2 pr-4">' + dtPicker + '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="date" class="medbg-' + uid + '-proc w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' +
                        '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="text" class="medbg-' + uid + '-notes w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="Notes">' +
                        '</td>' +
                        '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                            '<button type="button" class="medbg-new-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-new-uid="' + uid + '">Save</button>' +
                            '<button type="button" class="medbg-new-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-500 hover:bg-slate-50" data-new-uid="' + uid + '">Cancel</button>' +
                        '</td>'
                    tbody.insertBefore(tr, tbody.firstChild)
                    return
                }

                var editBtn = e.target.closest('.medbg-edit-btn')
                if (editBtn) {
                    medBgEditingId = editBtn.getAttribute('data-medbg-id') || null
                    renderViewTabContent('background')
                    return
                }

                var editCancel = e.target.closest('.medbg-edit-cancel')
                if (editCancel) {
                    medBgEditingId = null
                    renderViewTabContent('background')
                    return
                }

                var editSave = e.target.closest('.medbg-edit-save')
                if (editSave && !editSave.disabled) {
                    var rowId = editSave.getAttribute('data-medbg-id')
                    if (!rowId) return
                    var prefix = 'medbg-edit-' + rowId
                    var catEl = bgContainer.querySelector('.' + prefix + '-cat')
                    var nameEl = bgContainer.querySelector('.' + prefix + '-name')
                    var dateEl = bgContainer.querySelector('.' + prefix + '-date')
                    var procEl = bgContainer.querySelector('.' + prefix + '-proc')
                    var notesEl = bgContainer.querySelector('.' + prefix + '-notes')
                    if (!catEl || !nameEl) return
                    var category = catEl.value
                    var name = nameEl.value.trim()
                    if (!category || !name) {
                        if (typeof showToast === 'function') showToast('Category and Name are required.', 'error')
                        return
                    }
                    var diagnosisDate = dateEl ? dateEl.value || null : null
                    var procedureDate = procEl ? procEl.value || null : null
                    var notes = notesEl ? notesEl.value.trim() || null : null
                    editSave.disabled = true
                    editSave.textContent = 'Saving...'
                    var payload = {
                        category: category,
                        name: name,
                        diagnosis_date: diagnosisDate,
                        procedure_date: procedureDate,
                        notes: notes,
                    }
                    api('{{ url('/api/medical-backgrounds') }}/' + encodeURIComponent(rowId), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    }).then(function (result) {
                        medBgEditingId = null
                        loadPatientPanelData(currentPatientId)
                        if (typeof showToast === 'function') showToast('Entry updated.', 'success')
                    }).catch(function (err) {
                        editSave.disabled = false
                        editSave.textContent = 'Save'
                        if (typeof showToast === 'function') showToast('Failed to update entry.', 'error')
                    })
                    return
                }

                var saveBtn = e.target.closest('.medbg-new-save')
                if (!saveBtn || saveBtn.disabled) return
                var uid = saveBtn.getAttribute('data-new-uid')
                if (!uid) return
                var prefix = 'medbg-' + uid
                var catEl = bgContainer.querySelector('.' + prefix + '-cat')
                var nameEl = bgContainer.querySelector('.' + prefix + '-name')
                var dateEl = bgContainer.querySelector('.' + prefix + '-date')
                var procEl = bgContainer.querySelector('.' + prefix + '-proc')
                var notesEl = bgContainer.querySelector('.' + prefix + '-notes')
                if (!catEl || !nameEl) return
                var category = catEl.value
                var name = nameEl.value.trim()
                if (!category || !name) {
                    if (typeof showToast === 'function') showToast('Category and Name are required.', 'error')
                    return
                }
                var diagnosisDate = dateEl ? dateEl.value || null : null
                var procedureDate = procEl ? procEl.value || null : null
                var notes = notesEl ? notesEl.value.trim() || null : null
                saveBtn.disabled = true
                saveBtn.textContent = 'Saving...'
                var payload = {
                    patient_id: currentPatientId,
                    category: category,
                    name: name,
                    diagnosis_date: diagnosisDate,
                    procedure_date: procedureDate,
                    notes: notes,
                }
                api('{{ url('/api/medical-backgrounds') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                }).then(function (result) {
                    loadPatientPanelData(currentPatientId)
                    if (typeof showToast === 'function') showToast('Entry added.', 'success')
                }).catch(function (err) {
                    saveBtn.disabled = false
                    saveBtn.textContent = 'Save'
                    if (typeof showToast === 'function') showToast('Failed to save entry.', 'error')
                })
            })

            bgContainer.addEventListener('click', function (e) {
                var cancelBtn = e.target.closest('.medbg-new-cancel')
                if (!cancelBtn) return
                var uid = cancelBtn.getAttribute('data-new-uid')
                if (!uid) return
                var row = bgContainer.querySelector('tr[data-new-row="' + uid + '"]')
                if (row) row.remove()
            })
        }

        var consultLabTabContainer = viewTabContents['lab']
        if (consultLabTabContainer) {
            consultLabTabContainer.addEventListener('click', function (e) {
                var viewResultBtn = e.target.closest('[data-view-lab-result]')
                if (!viewResultBtn) return
                e.preventDefault()
                e.stopPropagation()
                var resultId = String(viewResultBtn.getAttribute('data-view-lab-result') || '')
                if (resultId) {
                    openLabResultPreview(resultId)
                }
            })
        }

        function openViewModal() {
            if (viewOverlay) {
                viewOverlay.classList.remove('hidden')
                viewOverlay.classList.add('flex')
            }
            var patient = currentPatientId ? findPatientById(currentPatientId) : null
            var depBtn = document.getElementById('doctorPrViewTabDependentsBtn')
            if (depBtn) depBtn.textContent = (patient && patient.is_dependent) ? 'Parent/Guardian' : 'Dependents'
            setViewTab('profile')
        }

        function closeViewModal() {
            currentPatientId = null
            medBgEditingId = null
            cachedMedBgRows = null
            cachedVisitRows = null
            cachedVitalRows = null
            cachedLabRows = null
            cachedDependentRows = null
            cachedParentData = null
            labFilterDept = ''
            labFilterFrom = ''
            labFilterTo = ''
            visitFilterFrom = ''
            visitFilterTo = ''
            window._doctorShowingDependentProfile = false
            window._doctorDependentProfileId = null
            var depBtn = document.getElementById('doctorPrViewTabDependentsBtn')
            if (depBtn) depBtn.textContent = 'Dependents'
            viewEditModeToggle(false)
            if (viewOverlay) {
                viewOverlay.classList.add('hidden')
                viewOverlay.classList.remove('flex')
            }
        }

        function findPatientById(patientId) {
            var value = String(patientId || '')
            if (cachedPatientData && String(cachedPatientData.user_id) === value) return cachedPatientData
            var entry = getConsultPatientPanelCache(value)
            if (entry && entry.patient && String(entry.patient.user_id || '') === value) return entry.patient
            return null
        }

        function mergePatientRecord(updatedPatient) {
            if (!updatedPatient || updatedPatient.user_id == null) return
            var updatedId = String(updatedPatient.user_id)
            var entry = getConsultPatientPanelCache(updatedId)
            if (cachedPatientData && String(cachedPatientData.user_id) === updatedId) {
                cachedPatientData = Object.assign({}, cachedPatientData, updatedPatient)
            } else {
                cachedPatientData = updatedPatient
            }
            if (entry) {
                entry.patient = Object.assign({}, entry.patient || {}, cachedPatientData)
            }
            if (currentPatientId && currentPatientId === updatedId) {
                populatePatientDetails(cachedPatientData)
            }
        }

        function resetPanelMetaFields() {
            if (viewVerificationStatus) viewVerificationStatus.textContent = '-'
            if (viewPatientType) viewPatientType.textContent = '-'
            if (viewVerificationId) viewVerificationId.textContent = '-'
        }

        function loadPatientPanelData(patientId) {
            currentPatientId = String(patientId || '')
            activeDependentRecord = null
            activeDependentTab = 'background'
            activeDependentMedBgRows = null
            activeDependentVisitRows = null
            activeDependentVitalRows = null
            activeDependentVerification = null
            resetPanelMetaFields()
            var entry = getConsultPatientPanelCache(currentPatientId)
            syncCurrentPatientPanelCacheFromState(currentPatientId)
            syncModalRowsFromCache(currentPatientId)

            cachedPatientData = entry && entry.patient ? entry.patient : null
            if (cachedPatientData) {
                populatePatientDetails(cachedPatientData)
            } else {
                populatePatientDetails(state.patientRecord || {})
            }

            ensureConsultPatientBasicInfo(currentPatientId)
            ensureConsultPatientVerification(currentPatientId)
            ensureConsultPatientDependents(currentPatientId)
            ensureConsultPatientLab(currentPatientId)

            if (entry && entry.medBgRows == null && !entry.promises.medBg) {
                entry.promises.medBg = api('{{ url('/api/medical-backgrounds') }}?per_page=15&patient_id=' + encodeURIComponent(currentPatientId))
                    .then(function (data) {
                        entry.medBgRows = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : [])
                        if (String(patientId || '') === currentPatientId) {
                            cachedMedBgRows = cloneList(entry.medBgRows)
                            if (currentViewTab === 'background') renderViewTabContent('background')
                        }
                    })
                    .catch(function () {
                        entry.medBgRows = []
                        if (String(patientId || '') === currentPatientId) {
                            cachedMedBgRows = []
                            if (currentViewTab === 'background') renderViewTabContent('background')
                        }
                    })
                    .finally(function () { entry.promises.medBg = null })
            }

            if (entry && entry.visitRows == null && !entry.promises.visits) {
                entry.promises.visits = api('{{ url('/api/visits') }}?per_page=15&patient_id=' + encodeURIComponent(currentPatientId))
                    .then(function (data) {
                        entry.visitRows = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : [])
                        if (String(patientId || '') === currentPatientId) {
                            cachedVisitRows = cloneList(entry.visitRows)
                            if (currentViewTab === 'visits') renderViewTabContent('visits')
                        }
                    })
                    .catch(function () {
                        entry.visitRows = []
                        if (String(patientId || '') === currentPatientId) {
                            cachedVisitRows = []
                            if (currentViewTab === 'visits') renderViewTabContent('visits')
                        }
                    })
                    .finally(function () { entry.promises.visits = null })
            }

            if (entry && entry.vitalRows == null && !entry.promises.vitals) {
                entry.promises.vitals = api('{{ url('/api/vitals') }}?per_page=15&patient_id=' + encodeURIComponent(currentPatientId))
                    .then(function (data) {
                        var rows = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : [])
                        entry.vitalRows = sortVitalsRows(rows)
                        if (String(patientId || '') === currentPatientId) {
                            cachedVitalRows = cloneList(entry.vitalRows)
                            if (currentViewTab === 'vitals') renderViewTabContent('vitals')
                        }
                    })
                    .catch(function () {
                        entry.vitalRows = []
                        if (String(patientId || '') === currentPatientId) {
                            cachedVitalRows = []
                            if (currentViewTab === 'vitals') renderViewTabContent('vitals')
                        }
                    })
                    .finally(function () { entry.promises.vitals = null })
            }

            if (currentViewTab && currentViewTab !== 'profile' && currentViewTab !== 'verification') {
                setViewTab(currentViewTab)
            }
        }

        function populatePatientDetails(patient) {
            var address = patient && patient.address ? String(patient.address) : ''
            var age = ageFromBirthdate(patient && patient.birthdate ? String(patient.birthdate) : null)
            var contact = patient && patient.contact_number ? String(patient.contact_number) : ''
            var profileImg = patient && patient.prof_path_url ? String(patient.prof_path_url) : ''
            var value = function (input) { return (input != null && input !== '') ? String(input) : '-' }

            if (viewProfilePic) {
                viewProfilePic.innerHTML = profileImg
                    ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                    : defaultProfilePicHtml
            }

            if (prDetailFirstname) prDetailFirstname.textContent = value(patient && patient.firstname)
            if (prDetailMiddlename) prDetailMiddlename.textContent = value(patient && patient.middlename)
            if (prDetailLastname) prDetailLastname.textContent = value(patient && patient.lastname)
            if (prDetailBirthdate) {
                var birthdate = patient && patient.birthdate ? String(patient.birthdate) : ''
                prDetailBirthdate.textContent = birthdate ? birthdate.substring(0, 10) + (age != null ? ' (Age: ' + age + ')' : '') : '-'
            }
            if (prDetailBarangay) prDetailBarangay.textContent = value(patient && patient.barangay_name)
            if (prDetailAddress) prDetailAddress.textContent = value(address)
            if (prDetailSex) prDetailSex.textContent = value(patient && patient.sex)
            if (prDetailCivilStatus) prDetailCivilStatus.textContent = value(patient && patient.civil_status)
            if (prDetailNationality) prDetailNationality.textContent = value(patient && patient.nationality)
            if (prDetailContact) prDetailContact.textContent = value(contact)
            if (prDetailPhic) prDetailPhic.textContent = value(patient && patient.philhealth_number)
            if (prDetailOccupation) prDetailOccupation.textContent = value(patient && patient.occupation)
            if (prDetailEmergContact) prDetailEmergContact.textContent = value(patient && patient.emergency_contact)
            if (prDetailEmergNumber) prDetailEmergNumber.textContent = value(patient && patient.emergency_contact_number)
        }

        function populateViewEditForm(patient) {
            if (!patient) return
            var ev = function (input) { return (input != null && input !== '') ? String(input) : '' }
            var editLastname = document.getElementById('doctorPrViewEditLastname')
            var editFirstname = document.getElementById('doctorPrViewEditFirstname')
            var editMiddlename = document.getElementById('doctorPrViewEditMiddlename')
            var editBirthdate = document.getElementById('doctorPrViewEditBirthdate')
            var editCivilStatus = document.getElementById('doctorPrViewEditCivilStatus')
            var editNationalitySelect = document.getElementById('doctorPrViewEditNationalitySelect')
            var editNationality = document.getElementById('doctorPrViewEditNationality')
            var editOccupation = document.getElementById('doctorPrViewEditOccupation')
            var editAddress = document.getElementById('doctorPrViewEditAddress')
            var editPhilhealth = document.getElementById('doctorPrViewEditPhilhealth')
            var editEmergencyContact = document.getElementById('doctorPrViewEditEmergencyContact')
            var editEmergencyContactNumber = document.getElementById('doctorPrViewEditEmergencyContactNumber')
            var editContact = document.getElementById('doctorPrViewEditContact')
            var editProfilePreview = document.getElementById('doctorPrViewEditProfilePreview')
            var editProfileUpload = document.getElementById('doctorPrViewEditProfileUpload')

            if (editLastname) editLastname.value = ev(patient && patient.lastname)
            if (editFirstname) editFirstname.value = ev(patient && patient.firstname)
            if (editMiddlename) editMiddlename.value = ev(patient && patient.middlename)
            if (editBirthdate) editBirthdate.value = patient && patient.birthdate ? String(patient.birthdate).substring(0, 10) : ''
            if (editCivilStatus) editCivilStatus.value = patient && patient.civil_status ? String(patient.civil_status) : ''
            var sexRadios = document.querySelectorAll('input[name="doctorPrViewEditSex"]')
            var patientSex = patient && patient.sex ? String(patient.sex) : ''
            sexRadios.forEach(function (r) { r.checked = r.value === patientSex })

            var natl = patient && patient.nationality ? String(patient.nationality) : ''
            if (editNationalitySelect && editNationality) {
                var isOther = natl && natl !== 'Filipino'
                editNationalitySelect.value = isOther ? '__others__' : (natl || '')
                if (isOther) {
                    editNationalitySelect.className = 'w-[30%] rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    editNationality.className = 'w-[70%] rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    editNationality.classList.remove('hidden')
                    editNationality.value = natl
                } else {
                    editNationalitySelect.className = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    editNationality.classList.add('hidden')
                    editNationality.value = ''
                }
            }
            if (editOccupation) editOccupation.value = ev(patient && patient.occupation)
            if (editAddress) editAddress.value = patient && patient.address ? String(patient.address) : ''
            if (editPhilhealth) editPhilhealth.value = patient && patient.philhealth_number ? String(patient.philhealth_number) : ''
            if (editEmergencyContact) editEmergencyContact.value = ev(patient && patient.emergency_contact)
            if (editEmergencyContactNumber) editEmergencyContactNumber.value = ev(patient && patient.emergency_contact_number)
            if (editContact) editContact.value = patient && patient.contact_number ? String(patient.contact_number) : ''

            var profileImg = patient && patient.prof_path_url ? String(patient.prof_path_url) : ''
            if (editProfilePreview) {
                editProfilePreview.innerHTML = profileImg
                    ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                    : '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
            }

            if (editProfileUpload) {
                editProfileUpload.value = ''
                editProfileUpload.onchange = function () {
                    var file = this.files && this.files[0]
                    if (!file) return
                    var reader = new FileReader()
                    reader.onload = function (e) {
                        if (editProfilePreview) {
                            editProfilePreview.innerHTML = '<img src="' + e.target.result + '" alt="" class="w-full h-full object-cover">'
                        }
                    }
                    reader.readAsDataURL(file)
                }
            }
        }

        function viewEditModeToggle(showEdit) {
            var display = document.getElementById('doctorPrViewProfileDisplay')
            var edit = document.getElementById('doctorPrViewProfileEdit')
            var editBtn = document.getElementById('doctorPrViewEditBtn')
            if (display) display.classList.toggle('hidden', showEdit)
            if (edit) edit.classList.toggle('hidden', !showEdit)
            if (editBtn) {
                if (showEdit) {
                    editBtn.innerHTML = 'Cancel'
                    editBtn.classList.add('text-slate-500', 'hover:text-slate-700')
                    editBtn.classList.remove('text-green-700', 'hover:text-green-800')
                } else {
                    editBtn.innerHTML = 'Edit Info'
                    editBtn.classList.remove('text-slate-500', 'hover:text-slate-700')
                    editBtn.classList.add('text-green-700', 'hover:text-green-800')
                }
            }
        }

        function fetchConsultParentData(parentId) {
            var entry = getConsultPatientPanelCache(currentPatientId)
            if (entry && entry.parent && String(entry.parent.user_id || '') === String(parentId || '')) {
                cachedParentData = entry.parent
                renderViewTabContent('dependents')
                return
            }
            api('{{ url('/api/users') }}/' + encodeURIComponent(parentId))
                .then(function (data) {
                    if (data && !data.error) {
                        cachedParentData = data
                        if (entry) entry.parent = data
                    } else {
                        cachedParentData = null
                        if (entry) entry.parent = null
                    }
                    renderViewTabContent('dependents')
                })
                .catch(function () {
                    cachedParentData = null
                    if (entry) entry.parent = null
                    renderViewTabContent('dependents')
                })
        }

        function renderParentOrDependentCards(container, rows, type) {
            var html = '<div class="space-y-3">'
            rows.forEach(function (person) {
                var pid = person && person.user_id != null ? String(person.user_id) : ''
                var age = ageFromBirthdate(person && person.birthdate ? String(person.birthdate) : null)
                var profileImg = person && person.prof_path_url ? String(person.prof_path_url) : ''
                html += '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 cursor-pointer hover:border-slate-300 transition-colors doctor-' + type + '-card" data-' + type + '-id="' + escapeHtml(pid) + '">' +
                    '<div class="flex items-center gap-4">' +
                        '<div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0">' +
                            (profileImg
                                ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                                : '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>') +
                        '</div>' +
                        '<div class="flex-1 min-w-0 space-y-1">' +
                            '<div class="text-base font-semibold text-slate-900 truncate">' + escapeHtml(fullName(person, type === 'parent' ? 'Parent' : 'Dependent')) + '</div>' +
                            '<div class="text-sm text-slate-500">Age: <span class="text-slate-700">' + escapeHtml(age == null ? '-' : String(age)) + '</span> &middot; Sex: <span class="text-slate-700">' + escapeHtml(sexLabel(person && person.sex)) + '</span></div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            })
            html += '</div>'
            container.innerHTML = html

            container._depClickHandler && container.removeEventListener('click', container._depClickHandler)
            container._depClickHandler = function (e) {
                var card = e.target.closest('.doctor-parent-card, .doctor-dependent-card')
                if (card) {
                    var id = card.getAttribute('data-parent-id') || card.getAttribute('data-dependent-id')
                    if (id) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-sm text-slate-500">Loading profile...</div></div>'
                        showDependentProfileInline(id)
                    }
                }
            }
            container.addEventListener('click', container._depClickHandler)
        }

        function showDependentProfileInline(personId) {
            var container = viewTabContents['dependents']
            if (!container) return
            window._doctorShowingDependentProfile = true
            window._doctorDependentProfileId = personId

            api('{{ url('/api/users') }}/' + encodeURIComponent(personId))
                .then(function (user) {
                    if (!user || user.error) {
                        container.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">Failed to load profile.</div>'
                        window._doctorShowingDependentProfile = false
                        return
                    }
                    renderDependentProfileInline(container, user)
                })
                .catch(function () {
                    container.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">Failed to load profile.</div>'
                    window._doctorShowingDependentProfile = false
                })
        }

        function renderDependentProfileInline(container, userData) {
            var user = userData || null
            if (!user && window._doctorDependentProfileId) {
                var allRows = cachedDependentRows || []
                user = allRows.find(function (r) { return String(r.user_id) === String(window._doctorDependentProfileId) }) || null
            }
            if (!user) {
                container.innerHTML = '<div class="text-center text-sm text-slate-400 py-8">Profile data not available.</div>'
                window._doctorShowingDependentProfile = false
                return
            }

            var profileImg = user.prof_path_url || ''
            container.innerHTML =
                '<div class="space-y-4">' +
                    '<button type="button" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-slate-700 doctor-profile-back-btn">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>' +
                        'Back to list' +
                    '</button>' +
                    '<div class="grid grid-cols-1 md:grid-cols-5 gap-5">' +
                        '<div class="md:col-span-3 space-y-3">' +
                            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Last name</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.lastname || '-') + '</div></div>' +
                                '<div><label class="block text-sm text-slate-600 mb-1">First name</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.firstname || '-') + '</div></div>' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Middle name</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.middlename || '-') + '</div></div>' +
                            '</div>' +
                            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Sex</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(sexLabel(user.sex)) + '</div></div>' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Birthdate</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(formatBirthdate(user.birthdate)) + '</div></div>' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Civil status</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.civil_status || '-') + '</div></div>' +
                            '</div>' +
                            '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Nationality</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.nationality || '-') + '</div></div>' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Occupation</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.occupation || '-') + '</div></div>' +
                            '</div>' +
                            '<div><label class="block text-sm text-slate-600 mb-1">Barangay</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">' + escapeHtml(user.barangay_name || '-') + '</div></div>' +
                            '<div><label class="block text-sm text-slate-600 mb-1">Address</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">' + escapeHtml(user.address || '-') + '</div></div>' +
                            '<hr class="border-line">' +
                            '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                                '<div><label class="block text-sm text-slate-600 mb-1">PHIC Number</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.philhealth_number || '-') + '</div></div>' +
                                '<div><label class="block text-sm text-slate-600 mb-1">Emergency contact</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.emergency_contact || '-') + '</div></div>' +
                            '</div>' +
                            '<div><label class="block text-sm text-slate-600 mb-1">Emergency contact number</label><div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.emergency_contact_number || '-') + '</div></div>' +
                        '</div>' +
                        '<div class="md:col-span-2">' +
                            '<div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">' +
                                '<div class="text-sm font-semibold text-slate-700 mb-3">Profile Photo</div>' +
                                '<div class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">' +
                                    (profileImg
                                        ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                                        : '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>') +
                                '</div>' +
                                '<div class="mt-4 text-left">' +
                                    '<label class="block text-sm text-slate-600 mb-1">Contact number</label>' +
                                    '<div class="text-sm text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.contact_number || '-') + '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'

            var backBtn = container.querySelector('.doctor-profile-back-btn')
            if (backBtn) {
                backBtn.addEventListener('click', function () {
                    window._doctorShowingDependentProfile = false
                    window._doctorDependentProfileId = null
                    renderViewTabContent('dependents')
                })
            }
        }

        function setupPhoneFormat(input) {
            if (!input) return
            input.addEventListener('input', function () {
                var cursor = this.selectionStart
                var oldLen = this.value.length
                var raw = this.value.replace(/[^\d]/g, '')
                if (raw.startsWith('63')) raw = raw.slice(2)
                if (raw.startsWith('0')) raw = raw.slice(1)
                if (raw.length > 10) raw = raw.slice(0, 10)
                var formatted = raw ? '+63 ' : ''
                if (raw.length > 0) formatted += raw.slice(0, 3)
                if (raw.length > 3) formatted += ' ' + raw.slice(3, 6)
                if (raw.length > 6) formatted += ' ' + raw.slice(6)
                this.value = formatted
                var newLen = this.value.length
                this.setSelectionRange(cursor + (newLen - oldLen), cursor + (newLen - oldLen))
            })
        }

        if (viewClose) viewClose.addEventListener('click', closeViewModal)
        if (viewOverlay) {
            viewOverlay.addEventListener('click', function (e) {
                if (e.target === viewOverlay) closeViewModal()
            })
        }

        viewTabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tabKey = this.getAttribute('data-view-tab') || 'profile'
                setViewTab(tabKey)
            })
        })

        if (viewEditBtn) {
            viewEditBtn.addEventListener('click', function () {
                if (!currentPatientId) return
                var isEditing = document.getElementById('doctorPrViewProfileEdit') && !document.getElementById('doctorPrViewProfileEdit').classList.contains('hidden')
                if (isEditing) {
                    viewEditModeToggle(false)
                    return
                }
                var patient = findPatientById(currentPatientId)
                if (!patient) return
                populateViewEditForm(patient)
                viewEditModeToggle(true)
            })
        }

        var doctorPrViewEditForm = document.getElementById('doctorPrViewEditForm')
        var doctorPrViewEditSave = document.getElementById('doctorPrViewEditSave')
        var doctorPrViewEditSpinner = document.getElementById('doctorPrViewEditSpinner')
        var doctorPrViewEditSaveLabel = document.getElementById('doctorPrViewEditSaveLabel')
        var doctorPrViewEditError = document.getElementById('doctorPrViewEditError')
        var doctorPrViewEditCancel = document.getElementById('doctorPrViewEditCancel')

        if (doctorPrViewEditCancel) {
            doctorPrViewEditCancel.addEventListener('click', function () {
                viewEditModeToggle(false)
                if (doctorPrViewEditError) {
                    doctorPrViewEditError.classList.add('hidden')
                    doctorPrViewEditError.textContent = ''
                }
            })
        }

        if (doctorPrViewEditForm) {
            doctorPrViewEditForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!currentPatientId) return
                if (doctorPrViewEditError) {
                    doctorPrViewEditError.classList.add('hidden')
                    doctorPrViewEditError.textContent = ''
                }
                if (doctorPrViewEditSave) doctorPrViewEditSave.disabled = true
                if (doctorPrViewEditSpinner) doctorPrViewEditSpinner.classList.remove('hidden')
                if (doctorPrViewEditSaveLabel) doctorPrViewEditSaveLabel.textContent = 'Saving...'

                var firstname = document.getElementById('doctorPrViewEditFirstname')
                var lastname = document.getElementById('doctorPrViewEditLastname')
                var middlename = document.getElementById('doctorPrViewEditMiddlename')
                var birthdate = document.getElementById('doctorPrViewEditBirthdate')
                var civilStatus = document.getElementById('doctorPrViewEditCivilStatus')
                var editNationalitySelect = document.getElementById('doctorPrViewEditNationalitySelect')
                var editNationality = document.getElementById('doctorPrViewEditNationality')
                var occupation = document.getElementById('doctorPrViewEditOccupation')
                var address = document.getElementById('doctorPrViewEditAddress')
                var philhealth = document.getElementById('doctorPrViewEditPhilhealth')
                var emergencyContact = document.getElementById('doctorPrViewEditEmergencyContact')
                var emergencyContactNumber = document.getElementById('doctorPrViewEditEmergencyContactNumber')
                var contact = document.getElementById('doctorPrViewEditContact')

                var sexVal = ''
                document.querySelectorAll('input[name="doctorPrViewEditSex"]').forEach(function (r) {
                    if (r.checked) sexVal = r.value
                })

                var natlVal = ''
                if (editNationalitySelect) {
                    natlVal = editNationalitySelect.value === '__others__'
                        ? (editNationality ? editNationality.value : '')
                        : editNationalitySelect.value
                }

                var payload = {
                    firstname: firstname ? firstname.value.trim() : '',
                    lastname: lastname ? lastname.value.trim() : '',
                    middlename: middlename ? middlename.value.trim() : '',
                    birthdate: birthdate ? birthdate.value : null,
                    sex: sexVal,
                    civil_status: civilStatus ? civilStatus.value : '',
                    nationality: natlVal,
                    occupation: occupation ? occupation.value.trim() : '',
                    address: address ? address.value.trim() : '',
                    philhealth_number: philhealth ? philhealth.value.trim() : '',
                    emergency_contact: emergencyContact ? emergencyContact.value.trim() : '',
                    emergency_contact_number: emergencyContactNumber ? emergencyContactNumber.value.trim() : '',
                    contact_number: contact ? contact.value.trim() : '',
                }

                var uploadInput = document.getElementById('doctorPrViewEditProfileUpload')
                var fd = new FormData()
                fd.append('_method', 'PUT')
                for (var key in payload) {
                    if (payload.hasOwnProperty(key)) {
                        fd.append(key, payload[key] === null ? '' : payload[key])
                    }
                }
                if (uploadInput && uploadInput.files && uploadInput.files[0]) {
                    fd.append('profile_photo', uploadInput.files[0])
                }

                api('{{ url('/api/patients') }}/' + encodeURIComponent(currentPatientId), {
                    method: 'POST',
                    body: fd,
                })
                    .then(function (result) {
                        if (doctorPrViewEditSave) doctorPrViewEditSave.disabled = false
                        if (doctorPrViewEditSpinner) doctorPrViewEditSpinner.classList.add('hidden')
                        if (doctorPrViewEditSaveLabel) doctorPrViewEditSaveLabel.textContent = 'Save changes'

                        if (!result) {
                            var msg = 'Failed to save patient info.'
                            if (doctorPrViewEditError) {
                                doctorPrViewEditError.textContent = msg
                                doctorPrViewEditError.classList.remove('hidden')
                            }
                            if (typeof showToast === 'function') showToast(msg, 'error')
                            return
                        }

                        var merged = result.data || result
                        mergePatientRecord(merged)
                        viewEditModeToggle(false)
                        if (typeof showToast === 'function') showToast('Patient updated successfully.', 'success')
                    })
                    .catch(function (err) {
                        if (doctorPrViewEditSave) doctorPrViewEditSave.disabled = false
                        if (doctorPrViewEditSpinner) doctorPrViewEditSpinner.classList.add('hidden')
                        if (doctorPrViewEditSaveLabel) doctorPrViewEditSaveLabel.textContent = 'Save changes'
                        if (doctorPrViewEditError) {
                            doctorPrViewEditError.textContent = 'An unexpected error occurred.'
                            doctorPrViewEditError.classList.remove('hidden')
                        }
                        if (typeof showToast === 'function') showToast('Network error.', 'error')
                    })
            })
        }

        setupPhoneFormat(document.getElementById('doctorPrViewEditContact'))
        setupPhoneFormat(document.getElementById('doctorPrViewEditEmergencyContactNumber'))

        if (consultViewProfileBtn) {
            consultViewProfileBtn.addEventListener('click', function () {
                if (!state.patientId) {
                    if (typeof showToast === 'function') showToast('No patient selected.', 'error')
                    return
                }
                window.openPatientProfilePage(state.patientId)
            })
        }

        function fetchPrintHtml(url) {
            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
            var headers = { 'Accept': 'text/html' }
            if (token) headers['Authorization'] = 'Bearer ' + token
            return fetch(url, { method: 'GET', headers: headers })
        }

        function renderPrintUnavailable(frame, label) {
            if (!frame) return
            frame.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;text-align:center;}</style></head><body><div>' + label + ' preview is unavailable.<br>Please close and try again.</div></body></html>'
        }

        function loadPrintPreview(frame, url, label) {
            frame.srcdoc = ''
            fetchPrintHtml(url)
                .then(function (r) {
                    return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } })
                })
                .then(function (res) {
                    if (!res.ok || !res.html) { renderPrintUnavailable(frame, label); return }
                    frame.srcdoc = res.html
                })
                .catch(function () { renderPrintUnavailable(frame, label) })
        }

        function openPrintInNewTab(url, label) {
            var win = window.open('', '_blank')
            fetchPrintHtml(url)
                .then(function (r) {
                    return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } })
                })
                .then(function (res) {
                    if (!res.ok || !res.html) {
                        if (win) win.close()
                        if (typeof showToast === 'function') showToast('Failed to load the ' + (label || 'document') + '.', 'error')
                        return
                    }
                    if (win) {
                        win.document.open()
                        win.document.write(res.html)
                        win.document.close()
                    }
                })
                .catch(function () {
                    if (win) win.close()
                    if (typeof showToast === 'function') showToast('Network error while loading the ' + (label || 'document') + '.', 'error')
                })
        }

        var rxReceiptModal = document.getElementById('rxReceiptModal')
        var rxReceiptIframe = document.getElementById('rxReceiptIframe')
        var rxReceiptPrintBtn = document.getElementById('rxReceiptPrintBtn')
        var rxReceiptCloseBtn = document.getElementById('rxReceiptCloseBtn')

        function setRxReceiptHeading(title, subtitle) {
            var titleEl = document.getElementById('rxReceiptTitle')
            if (titleEl) titleEl.textContent = title
            var subtitleEl = document.getElementById('rxReceiptSubtitle')
            if (subtitleEl) subtitleEl.textContent = subtitle
        }

        function openRxReceiptModal(prescriptionId) {
            if (!rxReceiptModal || !rxReceiptIframe) return
            setRxReceiptHeading('Prescription Receipt', 'Printable prescription slip.')
            rxReceiptModal.classList.remove('hidden')
            loadPrintPreview(rxReceiptIframe, '{{ url('/print/prescriptions') }}/' + encodeURIComponent(prescriptionId), 'Prescription')
        }

        function openConsultSummaryModal(transactionId) {
            if (!rxReceiptModal || !rxReceiptIframe || !transactionId) return
            setRxReceiptHeading('Consultation Summary', 'Printable consultation summary.')
            rxReceiptModal.classList.remove('hidden')
            loadPrintPreview(rxReceiptIframe, '{{ url('/print/consultations') }}/' + encodeURIComponent(transactionId), 'Consultation summary')
        }

        function closeRxReceiptModal() {
            if (!rxReceiptModal) return
            rxReceiptModal.classList.add('hidden')
            if (rxReceiptIframe) rxReceiptIframe.srcdoc = ''
        }

        if (rxReceiptCloseBtn) {
            rxReceiptCloseBtn.addEventListener('click', closeRxReceiptModal)
        }

        if (rxReceiptPrintBtn && rxReceiptIframe) {
            rxReceiptPrintBtn.addEventListener('click', function () {
                var iframeWin = rxReceiptIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }

        var consultLabResultModal = document.getElementById('consultLabResultModal')
        var consultLabResultIframe = document.getElementById('consultLabResultIframe')
        var consultLabResultPrintBtn = document.getElementById('consultLabResultPrintBtn')
        var consultLabResultCloseBtn = document.getElementById('consultLabResultCloseBtn')

        function openLabResultPreview(resultId) {
            if (!consultLabResultModal || !consultLabResultIframe || !resultId) return
            consultLabResultModal.classList.remove('hidden')
            loadPrintPreview(consultLabResultIframe, '{{ url('/print/lab-results') }}/' + encodeURIComponent(resultId) + '?embed=1', 'Laboratory result')
        }

        function closeLabResultPreview() {
            if (!consultLabResultModal) return
            consultLabResultModal.classList.add('hidden')
            if (consultLabResultIframe) consultLabResultIframe.srcdoc = ''
        }

        if (consultLabResultCloseBtn) {
            consultLabResultCloseBtn.addEventListener('click', closeLabResultPreview)
        }

        if (consultLabResultModal) {
            consultLabResultModal.addEventListener('click', function (e) {
                if (e.target === consultLabResultModal) closeLabResultPreview()
            })
        }

        if (consultLabResultPrintBtn && consultLabResultIframe) {
            consultLabResultPrintBtn.addEventListener('click', function () {
                var iframeWin = consultLabResultIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>