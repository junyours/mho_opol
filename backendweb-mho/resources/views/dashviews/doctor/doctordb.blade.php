@php
    $metrics = $doctorMetrics ?? [];
    $appointmentsToday = (int) ($metrics['appointmentsToday'] ?? 0);
    $queueToday = (int) ($metrics['queueToday'] ?? 0);
    $completedToday = (int) ($metrics['completedToday'] ?? 0);
    $pendingPrescriptionsToday = (int) ($metrics['pendingPrescriptionsToday'] ?? 0);
    $unreadNotificationsCount = (int) ($metrics['unreadNotificationsCount'] ?? 0);
    $recentAppointments = $doctorRecentAppointments ?? [];
    $recentVisits = $doctorRecentVisits ?? [];
    $recentQueue = $doctorRecentQueue ?? [];
    $todayAppointments = collect($doctorTodayAppointments ?? [])->sortByDesc(function ($a) {
        return optional($a->appointment_datetime)->format('Y-m-d H:i:s') ?? '';
    })->values();
    $todayQueue = $doctorTodayQueue ?? [];
    $activeQueue = collect($todayQueue)->reject(function ($q) {
        return strtolower((string) ($q->status ?? '')) === 'on_hold';
    })->sortBy(function ($queue) {
        $status = strtolower((string) ($queue->status ?? ''));
        $rank = match ($status) {
            'serving' => 1,
            'waiting', 'skipped' => 3,
            'awaiting_payment' => 4,
            'done' => 5,
            default => 6,
        };
        $priority = (int) ($queue->priority_level ?? 5);
        $number = (int) ($queue->queue_number ?? 999999);
        return str_pad((string) $rank, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $priority, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    })->values();
    $onHoldQueue = collect($todayQueue)->filter(function ($q) {
        return strtolower((string) ($q->status ?? '')) === 'on_hold';
    })->sortBy(function ($queue) {
        $status = strtolower((string) ($queue->status ?? ''));
        $rank = match ($status) {
            'on_hold' => 2,
            default => 3,
        };
        $priority = (int) ($queue->priority_level ?? 5);
        $number = (int) ($queue->queue_number ?? 999999);
        return str_pad((string) $rank, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $priority, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    })->values();
    $recentNotifications = $doctorRecentNotifications ?? collect();
    $todayIso = now()->toDateString();
    $currentUserUuidQuery = request()->query('user_uuid') ?: request()->query('user_id');
    $todayUpcomingAppointments = collect($recentAppointments)
        ->filter(function ($appointment) use ($todayIso) {
            $date = optional($appointment->appointment_datetime)->format('Y-m-d');
            return $date && $date >= $todayIso && strtolower((string) ($appointment->appointment_type ?? '')) === 'scheduled';
        })
        ->values();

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
        if ($name !== '') {
            return $name;
        }

        $email = trim((string) ($user->email ?? ''));
        return $email !== '' ? $email : 'Patient';
    };

    $sectionKey = $section ?? 'overview';

    $effectiveSectionKey = $sectionKey;

    if ($effectiveSectionKey === 'my-schedule') {
        $effectiveSectionKey = 'appointments';
    } elseif ($effectiveSectionKey === 'history' || $effectiveSectionKey === 'visits') {
        $effectiveSectionKey = 'consultation-history';
    }

    $sectionTitles = [
        'my-patients' => 'My patients',
        'appointments' => 'My Appointments',
        'queue' => 'Queue',
        'visits' => 'History',
        'history' => 'History',
        'prescriptions' => 'Prescription',
        'consultation-history' => 'Consultation History',
        'referral-history' => 'Referral History',
        'my-activity' => 'My activity',
        'patient-records' => 'Patient Records',
        'consultation' => 'Consultation',
        'settings-doctor' => 'Settings',
    ];

    $sectionSubtitles = [
        'my-patients' => 'Patients you are actively seeing or have seen recently.',
        'appointments' => 'Review upcoming and recent appointments.',
        'queue' => 'See today\'s queue and recent queue entries.',
        'visits' => 'View past patient visits and records.',
        'history' => 'View past patient visits and records.',
        'prescriptions' => 'Review prescriptions you have issued.',
        'consultation-history' => 'Combined consultation records with prescriptions and visit details.',
        'referral-history' => 'Referrals filed for your patients, with a filter for the ones you filed yourself.',
        'my-activity' => 'High-level view of your recent clinical activity.',
        'patient-records' => 'View and manage patient records.',
        'consultation' => 'Consult with a selected patient and record notes.',
        'settings-doctor' => 'Update your profile, password, and signature.',
    ];
@endphp

{{-- ═══════════════════════ PART 0: tokens ═══════════════════════ --}}
@php
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $infoLabel  = 'text-[0.72rem] font-medium text-slate-500';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $thead      = 'bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200';
    $th         = 'py-2.5 px-3 font-semibold text-left whitespace-nowrap';
    $statCard   = 'rounded-xl border border-slate-200 bg-white px-4 py-3.5 cursor-pointer transition-colors hover:border-green-300 hover:bg-green-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $iconTile   = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px]';
    $detailRow  = 'flex items-start justify-between gap-4 py-2.5 border-b border-line last:border-0';

    // Same tokens as the receptionist/admin dashboards. Added only; nothing above is
    // changed because the included doctor_* pages share these variables.
    $headBtn = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60';
    $navCard = $cardBase . ' cursor-pointer transition-all hover:border-green-300 hover:shadow-[0_8px_24px_rgba(22,163,74,0.10)] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $linkBtn = 'inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $kpiChip = 'w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand';
    $kpiNum  = 'mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums';

    // Greeting for the overview header (Good morning / afternoon / evening).
    $docHour = (int) now()->format('G');
    $docGreeting = $docHour < 12 ? 'Good morning' : ($docHour < 18 ? 'Good afternoon' : 'Good evening');
    $docLastName = trim((string) ($currentUser->lastname ?? ''));
@endphp

<div class="space-y-6">
    @if ($sectionKey === 'overview')

        {{-- ═══════════════════════ OVERVIEW ═══════════════════════ --}}
        <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
            <span class="truncate font-semibold text-ink" aria-current="page">Dashboard</span>
        </nav>

        {{-- Greeting + date + Refresh (same header as the receptionist/admin dashboards) --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-[1.65rem] leading-tight font-bold tracking-tight text-slate-900 mb-1">{{ $docGreeting }}, {{ $docLastName !== '' ? 'Dr. ' . $docLastName : 'Doctor' }}</h1>
                <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}. Here is your clinic day at a glance.</p>
            </div>
            <button type="button" id="docScheduleRefreshBtn" class="{{ $headBtn }} self-start sm:self-auto" aria-label="Refresh dashboard">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>

        {{-- KPI row: cards of their own, not nested inside the schedule card --}}
        <div id="doctorMetricsContainer" class="grid gap-4 grid-cols-1 sm:grid-cols-3">
            @foreach ([
                ['id' => 'docMetricAppointmentsToday', 'label' => 'Today’s patients', 'hint' => 'Open appointments', 'icon' => 'lucide-calendar-check', 'nav' => route('dashboard', ['role' => $role ?? 'doctor', 'section' => 'my-schedule'])],
                ['id' => 'docMetricQueueToday',        'label' => 'In queue',         'hint' => 'Open queue',        'icon' => 'lucide-users',          'action' => 'open-queue'],
                ['id' => 'docMetricCompletedToday',    'label' => 'Completed today',  'hint' => 'Open history',      'icon' => 'lucide-check-circle',   'nav' => route('dashboard', ['role' => $role ?? 'doctor', 'section' => 'consultation-history'])],
            ] as $m)
                <div class="{{ $navCard }} p-5" role="button" tabindex="0"
                     aria-label="{{ $m['label'] }}. {{ $m['hint'] }}"
                     @if (!empty($m['nav'])) data-doc-nav="{{ $m['nav'] }}" @else data-doc-action="{{ $m['action'] }}" @endif>
                    <div class="flex items-center gap-2.5">
                        <span class="{{ $kpiChip }}"><x-dynamic-component :component="$m['icon']" class="w-[18px] h-[18px]" /></span>
                        <span class="text-[0.82rem] font-medium text-mute">{{ $m['label'] }}</span>
                    </div>
                    <div id="{{ $m['id'] }}" class="{{ $kpiNum }}"><span class="skeleton h-8 w-16"></span></div>
                    <div class="mt-3 inline-flex items-center gap-1 text-[0.72rem] font-medium text-green-700">{{ $m['hint'] }}<x-lucide-arrow-up-right class="w-[13px] h-[13px]" /></div>
                </div>
            @endforeach
        </div>

        {{-- Work area: 2 columns x 2 rows, so cards line up across each row --}}
        <div class="grid gap-5 grid-cols-1 lg:grid-cols-[1.6fr_1fr] items-stretch">

            {{-- Today's schedule --}}
            <div class="{{ $cardBase }} overflow-hidden flex flex-col min-w-0">
                <div class="flex items-center gap-2.5 px-4 sm:px-5 py-4">
                    <span class="{{ $kpiChip }}"><x-lucide-calendar-check class="w-[18px] h-[18px]" /></span>
                    <div class="min-w-0">
                        <h2 class="text-[0.95rem] font-semibold text-slate-900">Today&apos;s schedule</h2>
                        <p class="text-xs text-slate-500">Your consultations for today</p>
                    </div>
                </div>
                <div class="px-3 sm:px-4 pb-3 flex-1 min-h-[22rem] max-h-[26rem] overflow-auto scrollbar-hidden">
                    <table class="min-w-[560px] w-full text-left text-xs text-slate-600">
                        <thead class="sticky top-0 z-10">
                            <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                                <th class="py-2.5 px-3 font-semibold whitespace-nowrap rounded-l-lg">Time</th>
                                <th class="py-2.5 px-3 font-semibold whitespace-nowrap">Patient</th>
                                <th class="py-2.5 px-3 font-semibold whitespace-nowrap">Type</th>
                                <th class="py-2.5 px-3 font-semibold whitespace-nowrap">Status</th>
                                <th class="py-2.5 px-3 font-semibold whitespace-nowrap text-right rounded-r-lg">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="doctorScheduleTbody">
                            @for ($i = 0; $i < 4; $i++)
                            <tr class="border-b border-line">
                                <td class="py-3 px-3"><span class="skeleton h-3 w-12"></span></td>
                                <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-28"></span></div></td>
                                <td class="py-3 px-3"><span class="skeleton h-5 w-16 rounded-full"></span></td>
                                <td class="py-3 px-3"><span class="skeleton h-5 w-16 rounded-full"></span></td>
                                <td class="py-3 px-3"><span class="skeleton h-8 w-24 rounded-xl ml-auto"></span></td>
                            </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Queue list. Open queue and Call next are separate buttons; the card itself is not clickable. --}}
            <div class="{{ $cardBase }} overflow-hidden flex flex-col min-w-0">
                <div class="flex items-start justify-between gap-3 px-4 sm:px-5 py-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="{{ $kpiChip }}"><x-lucide-list class="w-[18px] h-[18px]" /></span>
                        <div class="min-w-0">
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Queue list</h2>
                            <p class="text-xs text-slate-500">Today&apos;s patients</p>
                        </div>
                    </div>
                    <button type="button" class="{{ $linkBtn }}" data-doc-action="open-queue">Open queue</button>
                </div>
                <div class="flex-1 min-h-[22rem] max-h-[26rem] overflow-y-auto scrollbar-hidden">
                    <div id="doctorActiveQueueContainer" class="divide-y divide-line">
                        @for ($i = 0; $i < 4; $i++)
                        <div class="flex items-center gap-3 px-4 sm:px-5 py-3">
                            <div class="skeleton h-6 w-12 rounded-md"></div>
                            <div class="flex-1 min-w-0"><div class="skeleton h-3 w-32"></div></div>
                            <div class="skeleton h-5 w-16 rounded-full"></div>
                        </div>
                        @endfor
                    </div>
                </div>
                <div class="mt-auto px-4 sm:px-5 py-3.5 border-t border-line flex items-center justify-between gap-3">
                    <span id="doctorActiveQueueCountBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-green-200 bg-green-50 text-green-700 text-[0.7rem] font-semibold whitespace-nowrap">{{ count($activeQueue) }} {{ Str::plural('patient', count($activeQueue)) }}</span>
                    <button id="doctorOverviewCallNextButton" type="button" class="{{ $btnPrimary }} min-w-[108px] relative">
                        <span id="doctorOverviewCallNextSpinner" class="hidden absolute w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span id="doctorOverviewCallNextContent" class="inline-flex items-center gap-1.5">
                            <x-lucide-megaphone class="w-3.5 h-3.5" />
                            Call next
                        </span>
                    </button>
                </div>
            </div>

            {{-- Upcoming appointments --}}
            <div class="{{ $cardBase }} overflow-hidden flex flex-col min-w-0">
                <div class="flex items-start justify-between gap-3 px-4 sm:px-5 py-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="{{ $kpiChip }}"><x-lucide-calendar-clock class="w-[18px] h-[18px]" /></span>
                        <div class="min-w-0">
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Upcoming appointments</h2>
                            <p class="text-xs text-slate-500">Scheduled visits</p>
                        </div>
                    </div>
                    <a href="{{ route('dashboard', ['role' => $role ?? 'doctor', 'section' => 'my-schedule']) }}" data-spa-nav="1" class="{{ $linkBtn }}">View all</a>
                </div>
                <div class="px-3 sm:px-4 flex-1 min-h-[16rem] max-h-[22rem] overflow-auto scrollbar-hidden">
                    <div id="doctorUpcomingAppointmentsAll">
                        <p class="text-[0.78rem] text-slate-400 animate-pulse py-6 text-center">Loading…</p>
                    </div>
                </div>
                <div class="mt-auto px-4 sm:px-5 py-3.5 border-t border-line flex items-center justify-between gap-3">
                    <span id="doctorUpcomingPageInfo" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                    <div class="flex items-center gap-1.5">
                        <button id="doctorUpcomingPrev" type="button" class="min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-green-50 hover:border-green-300 hover:text-green-700 disabled:text-slate-300 disabled:hover:bg-white disabled:hover:border-slate-200 disabled:cursor-default" disabled>‹ Prev</button>
                        <button id="doctorUpcomingNext" type="button" class="min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-green-50 hover:border-green-300 hover:text-green-700 disabled:text-slate-300 disabled:hover:bg-white disabled:hover:border-slate-200 disabled:cursor-default" disabled>Next ›</button>
                    </div>
                </div>
            </div>

            {{-- On hold --}}
            <div class="{{ $cardBase }} overflow-hidden flex flex-col min-w-0">
                <div class="flex items-start justify-between gap-3 px-4 sm:px-5 py-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="{{ $kpiChip }}"><x-lucide-pause class="w-[18px] h-[18px]" /></span>
                        <div class="min-w-0">
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">On hold</h2>
                            <p class="text-xs text-slate-500">Patients currently on hold</p>
                        </div>
                    </div>
                    <span id="doctorOnHoldCountBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full border border-purple-200 bg-purple-50 text-purple-700 text-[0.7rem] font-semibold whitespace-nowrap shrink-0">{{ count($onHoldQueue) }} {{ Str::plural('patient', count($onHoldQueue)) }}</span>
                </div>
                <div class="flex-1 min-h-[16rem] max-h-[22rem] overflow-y-auto scrollbar-hidden">
                    <div id="doctorOnHoldContainer" class="divide-y divide-line">
                        @for ($i = 0; $i < 2; $i++)
                        <div class="flex items-center gap-3 px-4 sm:px-5 py-3">
                            <div class="skeleton h-6 w-12 rounded-md"></div>
                            <div class="flex-1 min-w-0"><div class="skeleton h-3 w-32"></div></div>
                            <div class="skeleton h-8 w-16 rounded-xl"></div>
                        </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>

        {{-- Appointment details modal. JS opens it with classList.remove('hidden') + style.display='flex' and closes it the other way round, so both `hidden` and the inline display:none stay. --}}
        <div id="appointmentDetailsModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4" style="display:none;">
            <div class="w-full max-w-3xl max-h-[88vh] flex flex-col {{ $modalCard }} overflow-hidden">
                <div class="px-5 py-4 border-b border-line shrink-0 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-[0.95rem] font-semibold text-slate-900">Appointment details</div>
                        <div class="text-[0.75rem] text-slate-500">Patient information and the visit.</div>
                    </div>
                    <button type="button" id="appointmentDetailsModalClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
                </div>
                <div class="flex-1 min-h-0 overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 md:divide-x divide-line">
                        {{-- Patient --}}
                        <div class="p-5 min-w-0">
                            <div class="flex items-center gap-3 mb-3">
                                <span class="{{ $iconTile }} bg-slate-100 text-slate-500"><x-lucide-user class="w-[18px] h-[18px]" /></span>
                                <div class="min-w-0">
                                    <div class="{{ $infoLabel }}">Patient</div>
                                    <div class="text-[0.9rem] font-semibold text-slate-900 break-words" id="modalPatientName">-</div>
                                </div>
                            </div>
                            <div class="text-[0.78rem]">
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Contact</span><span class="text-slate-800 font-medium text-right break-all" id="modalPatientContact">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Sex</span><span class="text-slate-800 font-medium" id="modalPatientSex">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Birthdate</span><span class="text-slate-800 font-medium" id="modalPatientBirthdate">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Age</span><span class="text-slate-800 font-medium" id="modalPatientAge">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Barangay</span><span class="text-slate-800 font-medium text-right" id="modalPatientBarangay">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Address</span><span class="text-slate-800 font-medium text-right" id="modalPatientAddress">-</span></div>
                            </div>
                        </div>
                        {{-- Appointment / queue --}}
                        <div class="p-5 min-w-0">
                            <div class="text-[0.9rem] font-semibold text-slate-900 mb-3">Visit</div>
                            <div class="text-[0.78rem]">
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Type</span><span class="text-slate-800 font-medium capitalize" id="modalApptType">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Status</span><span id="modalApptStatus">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Date</span><span class="text-slate-800 font-medium" id="modalApptDate">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Time</span><span class="text-slate-800 font-medium" id="modalApptTime">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Queue code</span><span class="text-slate-800 font-medium" id="modalQueueCode">-</span></div>
                                <div class="{{ $detailRow }}"><span class="text-slate-500">Queue status</span><span class="text-slate-800 font-medium capitalize" id="modalQueueStatus">-</span></div>
                                <div class="py-2.5 border-b border-line">
                                    <div class="text-slate-500 mb-1">Services</div>
                                    <div class="text-slate-800 font-medium" id="modalApptServices">-</div>
                                </div>
                                <div class="py-2.5">
                                    <div class="text-slate-500 mb-1">Reason for visit</div>
                                    <div class="text-slate-700 leading-relaxed" id="modalApptReason">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            ;(function () {
                function onReady() {
                    function escapeHtml(value) {
                        return String(value == null ? '' : value)
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;')
                            .replace(/'/g, '&#039;')
                    }

                    // The signed-in account, so a name never links back to its own profile.
                    var docCurrentUserId = {{ (int) (auth()->id() ?? 0) }}

                    // Clickable patient name that opens the patient's profile.
                    function patientProfileCell(patient, label) {
                        if (!patient || patient.user_id == null) return escapeHtml(label)
                        if (docCurrentUserId && String(patient.user_id) === String(docCurrentUserId)) return escapeHtml(label)
                        if (typeof window.userProfileLink === 'function') {
                            var link = window.userProfileLink(patient, 'patient', label)
                            if (link) return link
                        }
                        return escapeHtml(label)
                    }

                    function titleCase(str) {
                        var s = String(str == null ? '' : str)
                        return s ? s.charAt(0).toUpperCase() + s.slice(1) : '-'
                    }

                    function formatPatientName(patient) {
                        if (!patient) return '-'
                        var parts = [patient.firstname || '', patient.middlename || '', patient.lastname || ''].filter(function (v) { return v !== '' })
                        return parts.length ? parts.join(' ') : (patient.email || 'Patient')
                    }

                    function computeAge(birthdate) {
                        if (!birthdate) return '-'
                        var birth = new Date(birthdate)
                        var today = new Date()
                        var age = today.getFullYear() - birth.getFullYear()
                        var m = today.getMonth() - birth.getMonth()
                        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--
                        return age
                    }

                    function formatServices(services) {
                        if (!services || !services.length) return 'None'
                        return services.map(function (s) { return s.name || s.service_name || s.service_id }).join(', ')
                    }

                    var doctorIdForApi = {{ (int) ($currentUser->user_id ?? 0) }}
                    var currentUserUuidQuery = "{{ $currentUserUuidQuery }}"
                    var consultationBaseUrl = "{{ route('dashboard', ['role' => 'doctor', 'section' => 'consultation']) }}"

                    var SVG_INFO = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>'
                    var SVG_PLAY = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5"><polygon points="6 3 20 12 6 21 6 3"/></svg>'
                    var SVG_MEGAPHONE = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>'
                    var SVG_INBOX = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>'

                    // ── Shared look: one button size, one badge palette, one avatar, one empty state ──
                    var BTN_SM_GHOST = 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50'
                    var BTN_SM_PRIMARY = 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-xl bg-green-600 text-[0.72rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700'
                    var TH = 'py-2.5 px-3 font-semibold whitespace-nowrap'

                    // One palette for every status, in every table, list and modal.
                    var STATUS_STYLES = {
                        pending: 'bg-amber-50 text-amber-700 border-amber-100',
                        waiting: 'bg-amber-50 text-amber-700 border-amber-100',
                        confirmed: 'bg-sky-50 text-sky-700 border-sky-100',
                        serving: 'bg-blue-50 text-blue-700 border-blue-100',
                        awaiting_payment: 'bg-indigo-50 text-indigo-700 border-indigo-100',
                        on_hold: 'bg-purple-50 text-purple-700 border-purple-100',
                        skipped: 'bg-orange-50 text-orange-700 border-orange-100',
                        completed: 'bg-green-50 text-green-700 border-green-100',
                        done: 'bg-green-50 text-green-700 border-green-100',
                        cancelled: 'bg-red-50 text-red-700 border-red-100',
                        no_show: 'bg-slate-100 text-slate-600 border-slate-200'
                    }

                    function statusBadge(key) {
                        var k = String(key || '').toLowerCase()
                        var label = k ? titleCase(k.replace(/_/g, ' ')) : '-'
                        return '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap ' + (STATUS_STYLES[k] || 'bg-slate-50 text-slate-600 border-slate-200') + '">' + escapeHtml(label) + '</span>'
                    }

                    function typeBadge(type) {
                        var k = String(type || '').toLowerCase()
                        if (!k) return '-'
                        var walk = k === 'walk_in' || k === 'walkin'
                        var label = walk ? 'Walk-in' : titleCase(k.replace(/_/g, '-'))
                        return '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap ' + (walk ? 'bg-sky-50 text-sky-700 border-sky-100' : 'bg-slate-50 text-slate-600 border-slate-200') + '">' + escapeHtml(label) + '</span>'
                    }

                    // Two-letter initials for the avatar beside a patient's name.
                    function initials(name) {
                        var words = String(name || '').split(/[\s@._#-]+/).filter(Boolean)
                        return (words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('') || '?').toUpperCase()
                    }

                    function patientCell(patient, name) {
                        return '<div class="flex items-center gap-3 min-w-0">' +
                            '<span class="w-8 h-8 shrink-0 rounded-full bg-green-50 text-green-700 text-[0.68rem] font-semibold flex items-center justify-center">' + escapeHtml(initials(name)) + '</span>' +
                            '<span class="block truncate max-w-[180px] text-[0.8rem] font-semibold text-slate-800">' + patientProfileCell(patient, name) + '</span>' +
                        '</div>'
                    }

                    function emptyState(title, hint) {
                        return '<div class="flex flex-col items-center justify-center gap-2 px-4 py-12 text-center">' +
                            '<div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand">' + SVG_INBOX + '</div>' +
                            '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
                            '<div class="text-[0.78rem] text-slate-500 max-w-xs">' + hint + '</div></div>'
                    }

                    // One row layout for both queue lists: #code, patient + time, then a badge or button.
                    function queueRow(q, trailingHtml) {
                        var timeKey = q.queue_datetime ? mhoFormatTime(q.queue_datetime) : '-'
                        return '<div class="flex items-center gap-3 px-4 sm:px-5 py-3 hover:bg-slate-50/60 transition-colors">' +
                            '<span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md text-[0.68rem] font-bold border border-slate-200 text-slate-700 bg-slate-50">#' + escapeHtml(q.queue_code) + '</span>' +
                            '<div class="flex-1 min-w-0">' +
                                '<div class="text-[0.8rem] font-medium text-slate-800 truncate" title="' + escapeHtml(q.patient_name) + '">' + escapeHtml(q.patient_name) + '</div>' +
                                '<div class="text-[0.7rem] text-slate-400 tabular-nums">' + escapeHtml(timeKey) + '</div>' +
                            '</div>' + trailingHtml + '</div>'
                    }

                    // ── Upcoming Appointments Pagination ─────────────────────────
                    var upcomingCurrentPage = 1
                    var upcomingPerPage = 10
                    var upcomingLastPage = 1
                    var upcomingTotal = 0

                    function loadUpcomingAppointments(page) {
                        var container = document.getElementById('doctorUpcomingAppointmentsAll')
                        if (!container) return
                        container.innerHTML = '<p class="text-[0.78rem] text-slate-400 animate-pulse py-6 text-center">Loading…</p>'

                        return apiFetch("{{ url('/api/appointments') }}?per_page=" + upcomingPerPage + "&page=" + page + "&doctor_id=" + doctorIdForApi + "&appointment_type=scheduled&upcoming_only=1")
                            .then(function (r) { return r.json() })
                            .then(function (result) {
                                var data = result && result.data ? result.data : null
                                if (data) {
                                    upcomingCurrentPage = result.current_page || page
                                    upcomingLastPage = result.last_page || 1
                                    upcomingTotal = result.total || 0
                                }
                                if (!data || !data.length) {
                                    container.innerHTML = emptyState('No upcoming appointments', 'Scheduled visits will appear here.')
                                    updateUpcomingSeeMore()
                                    return
                                }
                                var html = '<table class="min-w-[480px] w-full text-left text-xs text-slate-600"><thead class="sticky top-0 z-10">' +
                                    '<tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">' +
                                    '<th class="' + TH + ' rounded-l-lg">Date</th><th class="' + TH + '">Time</th><th class="' + TH + '">Patient</th>' +
                                    '<th class="' + TH + '">Status</th><th class="' + TH + ' text-right rounded-r-lg">Actions</th></tr></thead><tbody>'
                                data.forEach(function (a) {
                                    var patient = a.patient || {}
                                    var patientName = formatPatientName(patient)
                                    var dateStr = a.appointment_datetime ? new Date(a.appointment_datetime).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' }) : '-'
                                    var timeStr = a.appointment_datetime ? mhoFormatTime(a.appointment_datetime) : '-'
                                    var apptJson = JSON.stringify(a).replace(/'/g, '&#39;')
                                    html += '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                                        '<td class="py-3 px-3 text-[0.78rem] text-slate-600 whitespace-nowrap">' + escapeHtml(dateStr) + '</td>' +
                                        '<td class="py-3 px-3 text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap tabular-nums">' + escapeHtml(timeStr) + '</td>' +
                                        '<td class="py-3 px-3">' + patientCell(patient, patientName) + '</td>' +
                                        '<td class="py-3 px-3 whitespace-nowrap">' + statusBadge(a.status) + '</td>' +
                                        '<td class="py-3 px-3 text-right"><button type="button" class="doc-details-btn ' + BTN_SM_GHOST + '" data-appointment=\'' + apptJson + '\'>' + SVG_INFO + ' Details</button></td></tr>'
                                })
                                container.innerHTML = html + '</tbody></table>'
                                updateUpcomingSeeMore()
                            })
                            .catch(function () {
                                container.innerHTML = emptyState('Unable to load appointments', 'Press Refresh to try again.')
                                updateUpcomingSeeMore()
                            })
                    }

                    function updateUpcomingSeeMore() {
                        var prev = document.getElementById('doctorUpcomingPrev')
                        var next = document.getElementById('doctorUpcomingNext')
                        var info = document.getElementById('doctorUpcomingPageInfo')
                        if (prev) prev.disabled = upcomingCurrentPage <= 1
                        if (next) next.disabled = upcomingCurrentPage >= upcomingLastPage || upcomingTotal === 0
                        if (info) info.textContent = upcomingTotal > 0
                            ? 'Showing ' + (((upcomingCurrentPage - 1) * upcomingPerPage) + 1) + '–' + Math.min(upcomingCurrentPage * upcomingPerPage, upcomingTotal) + ' of ' + upcomingTotal
                            : 'No entries'
                    }

                    var upPrev = document.getElementById('doctorUpcomingPrev')
                    var upNext = document.getElementById('doctorUpcomingNext')
                    if (upPrev) upPrev.addEventListener('click', function () { if (!this.disabled) loadUpcomingAppointments(upcomingCurrentPage - 1) })
                    if (upNext) upNext.addEventListener('click', function () { if (!this.disabled) loadUpcomingAppointments(upcomingCurrentPage + 1) })

                    loadUpcomingAppointments(1)

                    // ── Overview render (fresh JSON via shell-cache endpoint) ──
                    function renderDoctorOverview(d) {
                        if (!d) return

                        // Metrics
                        var m = d.metrics || {}
                        var metricIds = {
                            appointmentsToday: 'docMetricAppointmentsToday',
                            queueToday: 'docMetricQueueToday',
                            completedToday: 'docMetricCompletedToday'
                        }
                        Object.keys(metricIds).forEach(function (key) {
                            var el = document.getElementById(metricIds[key])
                            if (el) el.textContent = Number(m[key] != null ? m[key] : 0).toLocaleString()
                        })

                        // Today's Schedule table
                        var tbody = document.getElementById('doctorScheduleTbody')
                        var appts = Array.isArray(d.todayAppointments) ? d.todayAppointments : []
                        if (tbody) {
                            if (!appts.length) {
                                tbody.innerHTML = '<tr><td colspan="5">' + emptyState('No appointments today', 'Your scheduled consultations will appear here.') + '</td></tr>'
                            } else {
                                tbody.innerHTML = appts.map(function (a) {
                                    var patient = a.patient || {}
                                    var patientName = formatPatientName(patient)
                                    var isWalkIn = String(a.appointment_type || '').toLowerCase() === 'walk_in'
                                    var queue = a.queue || {}
                                    var statusKey = String((isWalkIn && queue) ? (queue.status || a.status || '') : (a.status || '')).toLowerCase()
                                    var showStartBtn = isWalkIn ? statusKey === 'waiting' : statusKey === 'confirmed'
                                    var apptJson = JSON.stringify(a).replace(/'/g, '&#39;')
                                    var startUrl = consultationBaseUrl + '&appointment_id=' + a.appointment_id
                                    if (currentUserUuidQuery) startUrl += '&user_uuid=' + encodeURIComponent(currentUserUuidQuery)
                                    return '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                                        '<td class="py-3 px-3 text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap tabular-nums">' + escapeHtml(mhoFormatTime(a.appointment_datetime)) + '</td>' +
                                        '<td class="py-3 px-3">' + patientCell(patient, patientName) + '</td>' +
                                        '<td class="py-3 px-3 whitespace-nowrap">' + typeBadge(a.appointment_type) + '</td>' +
                                        '<td class="py-3 px-3 whitespace-nowrap">' + statusBadge(statusKey) + '</td>' +
                                        '<td class="py-3 px-3"><div class="flex items-center justify-end gap-2">' +
                                            '<button type="button" class="doc-details-btn ' + BTN_SM_GHOST + '" data-appointment=\'' + apptJson + '\'>' + SVG_INFO + ' Details</button>' +
                                            (showStartBtn ? '<a href="' + escapeHtml(startUrl) + '" data-spa-nav="1" class="' + BTN_SM_PRIMARY + '">' + SVG_PLAY + ' Start</a>' : '') +
                                        '</div></td></tr>'
                                }).join('')
                            }
                        }

                        // Active queue list
                        var activeQEl = document.getElementById('doctorActiveQueueContainer')
                        var activeQ = Array.isArray(d.activeQueue) ? d.activeQueue : []
                        if (activeQEl) {
                            activeQEl.innerHTML = activeQ.length
                                ? activeQ.map(function (q) { return queueRow(q, statusBadge(q.status)) }).join('')
                                : emptyState('No active queue entries', 'Patients will appear here as they check in.')
                        }

                        // On hold list
                        var onHoldEl = document.getElementById('doctorOnHoldContainer')
                        var onHold = Array.isArray(d.onHoldQueue) ? d.onHoldQueue : []
                        if (onHoldEl) {
                            onHoldEl.innerHTML = onHold.length
                                ? onHold.map(function (q) {
                                    return queueRow(q, '<button type="button" class="call-on-hold-btn shrink-0 inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-xl border border-green-200 bg-green-50 text-[0.72rem] font-semibold text-green-700 hover:bg-green-100 disabled:opacity-60" data-queue-id="' + q.queue_id + '" data-doctor-id="' + doctorIdForApi + '">' + SVG_MEGAPHONE + ' Call</button>')
                                }).join('')
                                : emptyState('No patients on hold', 'Held patients will show up here.')
                        }

                        // Count badges
                        var activeBadge = document.getElementById('doctorActiveQueueCountBadge')
                        if (activeBadge) activeBadge.textContent = activeQ.length + ' ' + (activeQ.length === 1 ? 'patient' : 'patients')
                        var holdBadge = document.getElementById('doctorOnHoldCountBadge')
                        if (holdBadge) holdBadge.textContent = onHold.length + ' ' + (onHold.length === 1 ? 'patient' : 'patients')
                    }

                    function doctorOverviewParams() {
                        var p = {}
                        if (doctorIdForApi) p.doctor_id = doctorIdForApi
                        return p
                    }

                    function initDoctorOverview() {
                        if (typeof window.fetchDashboardData !== 'function') return
                        window.fetchDashboardData('overview', doctorOverviewParams())
                            .then(function (body) {
                                if (!body || !body.ok || !body.data) return
                                renderDoctorOverview(body.data)
                            })
                            .catch(function () {})
                    }

                    // ── Queue Call Next ──────────────────────────────────────────
                    var queueCallNextButton = document.getElementById('doctorOverviewCallNextButton')
                    var queueCallNextSpinner = document.getElementById('doctorOverviewCallNextSpinner')
                    var queueCallNextContent = document.getElementById('doctorOverviewCallNextContent')

                    function setQueueCallNextSubmitting(isSubmitting) {
                        if (queueCallNextButton) queueCallNextButton.disabled = !!isSubmitting
                        if (queueCallNextSpinner) queueCallNextSpinner.classList.toggle('hidden', !isSubmitting)
                        if (queueCallNextContent) queueCallNextContent.classList.toggle('opacity-0', !!isSubmitting)
                    }

                    if (queueCallNextButton && typeof apiFetch === 'function') {
                        queueCallNextButton.addEventListener('click', function () {
                            if (queueCallNextButton.disabled) return
                            setQueueCallNextSubmitting(true)

                            apiFetch("{{ url('/api/queues/call-next') }}", {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ doctor_id: {{ (int) ($currentUser->user_id ?? 0) }} })
                            })
                                .then(function (response) {
                                    return response.json().then(function (data) {
                                        return { ok: response.ok, data: data }
                                    }).catch(function () {
                                        return { ok: response.ok, data: null }
                                    })
                                })
                                .then(function (result) {
                                    if (!result.ok) {
                                        if (typeof showToast === 'function') showToast(result.data && result.data.message ? result.data.message : 'Failed to call next patient.', 'error')
                                        setQueueCallNextSubmitting(false)
                                        return
                                    }
                                    if (typeof showToast === 'function') showToast('Next patient called successfully.', 'success')
                                    setQueueCallNextSubmitting(false)
                                })
                                .catch(function () {
                                    if (typeof showToast === 'function') showToast('Network error while calling next patient.', 'error')
                                    setQueueCallNextSubmitting(false)
                                })
                        })
                    }

                    // ── On Hold Call button (document delegation, bound once) ────
                    if (!window.__doctorDashboardHoldCallBound) {
                        window.__doctorDashboardHoldCallBound = true
                        document.addEventListener('click', function (e) {
                            var btn = e.target.closest('.call-on-hold-btn')
                            if (!btn) return
                            if (btn.disabled) return
                            var queueId = btn.getAttribute('data-queue-id')
                            if (!queueId) return
                            btn.disabled = true

                            apiFetch("{{ url('/api/queues') }}/" + queueId, {
                                method: 'PUT',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ status: 'serving' })
                            })
                                .then(function (response) {
                                    return response.json().then(function (data) {
                                        return { ok: response.ok, data: data }
                                    }).catch(function () {
                                        return { ok: response.ok, data: null }
                                    })
                                })
                                .then(function (result) {
                                    if (!result.ok) {
                                        if (typeof showToast === 'function') showToast(result.data && result.data.message ? result.data.message : 'Failed to call patient.', 'error')
                                        btn.disabled = false
                                        return
                                    }
                                    if (typeof showToast === 'function') showToast('Patient called successfully.', 'success')
                                    btn.disabled = false
                                })
                                .catch(function () {
                                    if (typeof showToast === 'function') showToast('Network error while calling patient.', 'error')
                                    btn.disabled = false
                                })
                        })
                    }

                    // ── Details Modal ────────────────────────────────────────────
                    var modalEl = document.getElementById('appointmentDetailsModal')
                    var closeBtn = document.getElementById('appointmentDetailsModalClose')

                    function closeAppointmentModal() {
                        var modal = document.getElementById('appointmentDetailsModal')
                        if (!modal) return
                        modal.classList.add('hidden')
                        modal.style.display = 'none'
                    }

                    function openAppointmentModal(a) {
                        var modal = document.getElementById('appointmentDetailsModal')
                        if (!modal) return

                        var patient = a.patient || {}
                        var queue = a.queue || {}

                        // Left panel – patient profile
                        document.getElementById('modalPatientName').textContent = formatPatientName(patient)
                        document.getElementById('modalPatientContact').textContent = patient.contact_no || patient.contact || '-'
                        document.getElementById('modalPatientSex').textContent = patient.sex || '-'
                        document.getElementById('modalPatientBirthdate').textContent = patient.birthdate ? new Date(patient.birthdate).toLocaleDateString() : '-'
                        document.getElementById('modalPatientAge').textContent = computeAge(patient.birthdate)
                        document.getElementById('modalPatientBarangay').textContent = patient.barangay_name || '-'
                        document.getElementById('modalPatientAddress').textContent = patient.address || '-'

                        // Right panel – appointment / queue details
                        var apptDate = a.appointment_datetime ? new Date(a.appointment_datetime).toLocaleDateString() : '-'
                        var apptTime = a.appointment_datetime ? mhoFormatTime(a.appointment_datetime) : '-'
                        var typeLabel = a.appointment_type ? a.appointment_type.replace(/_/g, ' ') : '-'
                        var statusKey = a.status ? a.status.toLowerCase() : ''

                        document.getElementById('modalApptType').textContent = typeLabel
                        document.getElementById('modalApptStatus').innerHTML = statusBadge(statusKey)
                        document.getElementById('modalApptDate').textContent = apptDate
                        document.getElementById('modalApptTime').textContent = apptTime
                        document.getElementById('modalQueueCode').textContent = queue.queue_code || 'N/A'
                        document.getElementById('modalQueueStatus').textContent = queue.status ? queue.status.replace(/_/g, ' ') : 'N/A'
                        document.getElementById('modalApptServices').textContent = formatServices(a.services)
                        document.getElementById('modalApptReason').textContent = a.reason_for_visit || 'No reason specified'

                        modal.classList.remove('hidden')
                        modal.style.display = 'flex'
                    }

                    if (closeBtn) closeBtn.addEventListener('click', closeAppointmentModal)
                    if (modalEl) {
                        modalEl.addEventListener('click', function (e) {
                            if (e.target === modalEl) closeAppointmentModal()
                        })
                    }

                    // ── Escape key closes the details modal (bound once) ──
                    if (!window.__doctorDashboardEscBound) {
                        window.__doctorDashboardEscBound = true
                        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAppointmentModal() })
                    }

                    // Event delegation: any click on .doc-details-btn (bound once)
                    if (!window.__doctorDashboardDetailsBound) {
                        window.__doctorDashboardDetailsBound = true
                        document.addEventListener('click', function (e) {
                            var btn = e.target.closest('.doc-details-btn')
                            if (!btn) return

                            var raw = btn.getAttribute('data-appointment')
                            if (!raw) return
                            try {
                                var a = JSON.parse(raw)
                            } catch (err) {
                                return
                            }
                            openAppointmentModal(a)
                        })
                    }

                    // ── Refresh All Cards: spins the icon, keeps the content on screen, swaps in fresh data ──
                    function refreshAllCards() {
                        var refreshBtn = document.getElementById('docScheduleRefreshBtn')
                        var icon = refreshBtn ? refreshBtn.querySelector('svg') : null
                        if (refreshBtn) refreshBtn.disabled = true
                        if (icon) icon.classList.add('animate-spin')

                        var overview = window.fetchDashboardData('overview', doctorOverviewParams())
                            .then(function (body) {
                                if (body && body.ok && body.data) renderDoctorOverview(body.data)
                            })
                            .catch(function () {
                                var t = document.getElementById('doctorScheduleTbody')
                                if (t) t.innerHTML = '<tr><td colspan="5">' + emptyState('Unable to refresh', 'Check your connection and try again.') + '</td></tr>'
                            })

                        Promise.all([loadUpcomingAppointments(1), overview])
                            .catch(function () {})
                            .then(function () {
                                if (refreshBtn) refreshBtn.disabled = false
                                if (icon) icon.classList.remove('animate-spin')
                            })
                    }

                    var refreshBtn = document.getElementById('docScheduleRefreshBtn')
                    if (refreshBtn) refreshBtn.addEventListener('click', refreshAllCards)

                    // ── Silent Refresh (no loading states, used by Reverb) ──────
                    function silentRefreshCards() {
                        loadUpcomingAppointments(1)
                        window.fetchDashboardData('overview', doctorOverviewParams())
                            .then(function (body) {
                                if (body && body.ok && body.data) renderDoctorOverview(body.data)
                            })
                            .catch(function () {})
                    }

                    // ── Realtime queue updates via Reverb ──
                    if (typeof window.Echo !== 'undefined' && window.Echo && !window.__doctorDashboardQueueInited) {
                        try {
                            window.__doctorDashboardQueueInited = true
                            window.Echo.private('queue.all')
                                .listen('.queue.updated', function () {
                                    silentRefreshCards()
                                })
                            console.log('[DoctorDashboard] Echo listener attached to queue.all')
                        } catch (e) {
                            console.error('[DoctorDashboard] Echo subscribe failed:', e)
                        }
                    }

                    // ── Clickable summary cards and the "Open queue" button ──
                    function openDoctorQueueModal() {
                        var modal = document.getElementById('doctorQueueModal')
                        if (!modal) return
                        modal.classList.remove('hidden')
                        modal.classList.add('flex')
                    }

                    Array.prototype.forEach.call(
                        document.querySelectorAll('[data-doc-nav], [data-doc-action]'),
                        function (card) {
                            function activate() {
                                if (card.getAttribute('data-doc-action') === 'open-queue') {
                                    openDoctorQueueModal()
                                    return
                                }
                                var url = card.getAttribute('data-doc-nav')
                                if (url && typeof window.navigateSpa === 'function') window.navigateSpa(url)
                            }
                            // Property handlers (not addEventListener) so an SPA re-run can't double-fire.
                            card.onclick = function (event) {
                                var inner = event.target.closest('button, a, input, select, textarea')
                                if (inner && inner !== card) return
                                activate()
                            }
                            card.onkeydown = function (event) {
                                if (event.target !== card || card.tagName === 'BUTTON') return
                                if (event.key !== 'Enter' && event.key !== ' ') return
                                event.preventDefault()
                                activate()
                            }
                        }
                    )

                    initDoctorOverview()
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', onReady)
                } else {
                    onReady()
                }
            })()
        </script>
    @else
        @php
            $title = $sectionTitles[$effectiveSectionKey] ?? 'Doctor workspace';
            $subtitle = $sectionSubtitles[$effectiveSectionKey] ?? 'Clinical workspace';
            $dashUrl = route('dashboard', ['role' => 'doctor']);
        @endphp

        <div>
            <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
                <a href="{{ $dashUrl }}" data-spa-nav="1" class="shrink-0 font-medium text-mute rounded transition-colors hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Dashboard</a>
                <span class="shrink-0 text-slate-400" aria-hidden="true">/</span>
                <span class="truncate font-semibold text-ink" aria-current="page">{{ $title }}</span>
            </nav>
            <h1 class="mt-3 text-[1.25rem] font-semibold text-slate-900">{{ $title }}</h1>
            <p class="text-[0.8rem] text-slate-500">{{ $subtitle }}</p>
        </div>

        @if ($effectiveSectionKey === 'my-patients')
            @include('dashviews.doctor.doctor_my_patients')
        @elseif ($effectiveSectionKey === 'appointments')
            @include('dashviews.doctor.doctor_appointments')
        @elseif ($effectiveSectionKey === 'visits')
            @include('dashviews.doctor.doctor_visits')
        @elseif ($effectiveSectionKey === 'prescriptions')
            @include('dashviews.doctor.doctor_prescriptions')
        @elseif ($effectiveSectionKey === 'consultation-history')
            @include('dashviews.doctor.doctor_consultation_history')
        @elseif ($effectiveSectionKey === 'referral-history')
            @include('dashviews.doctor.doctor_referral_history')
        @elseif ($effectiveSectionKey === 'my-activity')
            @include('dashviews.doctor.doctor_my_activity')
        @elseif ($effectiveSectionKey === 'consultation')
            @include('dashviews.doctor.doctor_consultation')
        @elseif ($effectiveSectionKey === 'patient-records')
            @include('dashviews.doctor.doctor_patient_records')
        @elseif ($effectiveSectionKey === 'settings-doctor')
            @include('dashviews.doctor.doctor_settings')
        @endif
    @endif
</div>