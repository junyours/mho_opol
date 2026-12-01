@php
    $queueItems = collect($receptionQueue ?? []);
    $activeQueueStatuses = ['waiting', 'serving', 'skipped', 'on_hold'];
    $activeQueueCount = $queueItems
        ->filter(function ($row) use ($activeQueueStatuses) {
            return in_array(strtolower((string) ($row->status ?? '')), $activeQueueStatuses, true);
        })
        ->count();
    $tableQueueItems = $queueItems
        ->filter(function ($row) {
            return strtolower((string) ($row->status ?? '')) !== 'no_show';
        })
        ->sortBy(function ($row) {
            $status = strtolower((string) ($row->status ?? ''));
            $statusRank = match ($status) {
                'waiting', 'skipped' => 0,
                'serving' => 1,
                'on_hold' => 2,
                'un_queued' => 99,
                default => 3,
            };
            $priority = (int) ($row->priority_level ?? 5);
            $number = (int) ($row->queue_number ?? 999999);
            return str_pad((string) $statusRank, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $priority, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
        })
        ->values();
    $doctorSlots = collect($receptionDoctorSlots ?? [])
        ->filter(function ($slot) {
            return $slot && $slot->doctor;
        })
        ->values();
    $servingItems = $queueItems->where('status', 'serving')->values()->take(4)->values();
    $boardItems = $queueItems
        ->filter(function ($row) {
            return in_array((string) ($row->status ?? ''), ['waiting', 'skipped', 'on_hold'], true);
        })
        ->sortBy(function ($row) {
            $status = strtolower((string) ($row->status ?? ''));
            $statusRank = match ($status) {
                'waiting', 'skipped' => 0,
                'on_hold' => 1,
                'un_queued' => 99,
                default => 2,
            };
            $priority = (int) ($row->priority_level ?? 5);
            $number = (int) ($row->queue_number ?? 999999);
            return str_pad((string) $statusRank, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $priority, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
        })
        ->values();
    $nextItems = $boardItems->take(5);
    $doctorPanelItems = $doctorSlots->map(function ($slot) use ($queueItems, $activeQueueStatuses) {
        $doctorId = (int) ($slot->doctor_id ?? 0);
        $doctorName = optional($slot->doctor)->personalInformation->full_name ?: (optional($slot->doctor)->email ?? 'Doctor');
        $doctorDesignation = (string) (optional($slot->doctor)->designation ?? '');
        $queueForDoctor = $queueItems
            ->filter(function ($row) use ($doctorId) {
                return (int) (optional($row->appointment)->doctor_id ?? 0) === $doctorId;
            })
            ->values();
        $doctorQueueCount = $queueForDoctor
            ->filter(function ($row) use ($activeQueueStatuses) {
                return in_array(strtolower((string) ($row->status ?? '')), $activeQueueStatuses, true);
            })
            ->count();
        $serving = $queueForDoctor
            ->first(function ($row) {
                return (string) ($row->status ?? '') === 'serving';
            });
        $nextWaiting = $queueForDoctor
            ->filter(function ($row) {
                return (string) ($row->status ?? '') === 'waiting';
            })
            ->sortBy(function ($row) {
                $priority = (int) ($row->priority_level ?? 5);
                $number = (int) ($row->queue_number ?? 999999);
                return str_pad((string) $priority, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
            })
            ->first();

        return (object) [
            'doctor_id' => $doctorId,
            'doctor_name' => $doctorName,
            'doctor_uuid' => (string) (optional($slot->doctor)->uuid ?? ''),
            'doctor_designation' => $doctorDesignation,
            'slot_start' => $slot->start_time ?? null,
            'slot_end' => $slot->end_time ?? null,
            'room_number' => $slot->room_number ?? null,
            'serving' => $serving,
            'next_waiting' => $nextWaiting,
            'queue_count' => $doctorQueueCount,
        ];
    })->values();
    $walkInDoctorOptions = $doctorPanelItems
        ->filter(function ($doctor) {
            return in_array(strtolower(trim((string) ($doctor->doctor_designation ?? ''))), ['general medicine', 'pediatrics'], true);
        })
        ->values();
@endphp

{{-- ═══════════════════════ PART 1: new tokens + page + panels ═══════════════════════ --}}
@php
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $infoLabel  = 'text-[0.72rem] font-medium text-slate-500';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $thead      = 'bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200';
    $th         = 'py-2.5 px-3 font-semibold text-left whitespace-nowrap';
@endphp

<div class="space-y-5">

    {{-- Header bar: title + live counter on the left, call-next / public link on the right --}}
    <div class="{{ $cardBase }} p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Today&apos;s queue</h2>
                    <span id="recTodayQueueCounter" class="inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-[0.68rem] font-semibold text-green-700">
                        <x-lucide-users class="w-[13px] h-[13px]" />
                        Patients in queue:
                        <span id="recTodayQueueCounterValue" class="min-w-[1.2rem] text-center tabular-nums">{{ $activeQueueCount }}</span>
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Monitor today&apos;s flow, call the next patient, and adjust priority.</p>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div class="relative min-w-[220px] flex-1 lg:flex-none lg:w-[320px]">
                    <label for="receptionCallNextTrigger" class="{{ $label }}">Call next for</label>
                    <input type="hidden" id="receptionCallNextDoctorId" value="">
                    <button type="button" id="receptionCallNextTrigger" class="w-full h-10 flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-left transition-colors hover:border-slate-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                        <span id="receptionCallNextTriggerText" class="flex-1 text-slate-400 truncate">Auto (any active doctor)</span>
                        <x-lucide-chevron-down class="w-4 h-4 text-slate-400 shrink-0" />
                    </button>
                    <div id="receptionCallNextDropdown" class="hidden absolute left-0 right-0 top-full mt-1 z-50 rounded-xl border border-slate-200 bg-white shadow-[0_12px_30px_rgba(15,23,42,0.12)]">
                        <div class="p-2 border-b border-line">
                            <input type="text" id="receptionCallNextSearch" class="{{ $field }} h-9 bg-slate-50" placeholder="Search doctor…">
                        </div>
                        <div id="receptionCallNextList" class="max-h-64 overflow-y-auto divide-y divide-slate-100">
                            <button type="button" class="reception-callnext-option w-full text-left px-3 py-2.5 transition-colors hover:bg-slate-50" data-value="">
                                <div data-callnext-label class="text-[0.78rem] font-medium text-slate-800">Auto (any active doctor)</div>
                                <div class="text-[0.7rem] text-slate-400">Let the system pick the next available doctor</div>
                            </button>
                            @foreach ($doctorPanelItems as $doctorState)
                                @php
                                    $doctorNameRaw = trim((string) ($doctorState->doctor_name ?? ''));
                                    $doctorDesignation = trim((string) ($doctorState->doctor_designation ?? ''));
                                    $doctorRoom = trim((string) ($doctorState->room_number ?? '')) !== '' ? ('Room ' . $doctorState->room_number) : '';
                                @endphp
                                <button type="button" class="reception-callnext-option w-full text-left px-3 py-2.5 transition-colors hover:bg-slate-50" data-value="{{ $doctorState->doctor_id }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <div data-callnext-label class="text-[0.78rem] font-medium text-slate-800 truncate">Dr. {{ $doctorNameRaw }}</div>
                                        @if ($doctorRoom)
                                            <div class="text-[0.68rem] text-slate-400 whitespace-nowrap">{{ $doctorRoom }}</div>
                                        @endif
                                    </div>
                                    @if ($doctorDesignation)
                                        <div class="text-[0.7rem] text-slate-500 mt-0.5">{{ $doctorDesignation }}</div>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <button id="receptionCallNextButton" type="button" class="{{ $btnPrimary }} h-10 min-w-[128px] relative">
                    <span id="receptionCallNextSpinner" class="hidden absolute w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    <span id="receptionCallNextContent" class="inline-flex items-center gap-2">
                        <x-lucide-megaphone class="w-[16px] h-[16px]" />
                        Call next
                    </span>
                </button>
                <a href="{{ route('queue.display', ['date' => now()->toDateString()]) }}" target="_blank" rel="noopener" id="receptionPublicQueueLinkButton" class="{{ $pillBtn }} h-10">
                    <x-lucide-link class="w-[16px] h-[16px]" />
                    Public link
                </a>
            </div>
        </div>
    </div>

    {{-- JS shows toasts; these stay for compatibility --}}
    <div id="receptionQueueError" class="hidden"></div>
    <div id="receptionQueueSuccess" class="hidden"></div>

    {{-- Doctor serving monitor. refreshFullPage() swaps this whole node (outerHTML) from a fresh page fetch, so keep the id. --}}
    <div id="receptionDoctorMonitorContainer" class="{{ $cardBase }} overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-brand-soft text-brand">
                <x-lucide-stethoscope class="w-[18px] h-[18px]" />
            </span>
            <div>
                <h2 class="text-[0.95rem] font-semibold text-slate-900">Doctor serving monitor</h2>
                <p class="text-xs text-slate-500">Based on today&apos;s active schedule. Click a doctor to see their queue.</p>
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 p-5 max-h-[360px] overflow-y-auto scrollbar-thin">
            @forelse ($doctorPanelItems as $doctorState)
                @php
                    $servingQueue = $doctorState->serving;
                    $nextQueue = $doctorState->next_waiting;
                    $servingPatient = optional(optional($servingQueue)->appointment?->patient)->personalInformation->full_name ?? null;
                    $nextPatient = optional(optional($nextQueue)->appointment?->patient)->personalInformation->full_name ?? null;
                    $servingServices = collect(optional(optional($servingQueue)->appointment)->services ?? [])->pluck('service_name')->filter()->values();
                    $nextServices = collect(optional(optional($nextQueue)->appointment)->services ?? [])->pluck('service_name')->filter()->values();
                @endphp
                {{-- A div, not a button: the doctor's name inside is its own link, and buttons cannot nest. --}}
                <div
                    class="rec-doctor-monitor-card w-full text-left rounded-xl border border-slate-200 bg-white px-4 py-3.5 transition-colors hover:border-green-300 hover:bg-green-50/30 cursor-pointer"
                    data-monitor-doctor-id="{{ $doctorState->doctor_id }}"
                    data-monitor-doctor-name="{{ $doctorState->doctor_name }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <button type="button"
                                class="block max-w-full truncate text-left text-[0.82rem] font-semibold text-slate-900 hover:text-green-700 hover:underline"
                                data-up-open-user="{{ json_encode([
                                    'role' => 'doctor',
                                    'userId' => $doctorState->doctor_id,
                                    'user' => ['user_id' => $doctorState->doctor_id, 'uuid' => $doctorState->doctor_uuid ?: null, 'role' => 'doctor'],
                                ]) }}">{{ $doctorState->doctor_name }}</button>
                            <div class="text-[0.72rem] text-slate-400 mt-0.5">
                                @if ($doctorState->slot_start && $doctorState->slot_end)
                                    {{ substr((string) $doctorState->slot_start, 0, 5) }}-{{ substr((string) $doctorState->slot_end, 0, 5) }}
                                @else
                                    Schedule today
                                @endif
                                @if (trim((string) ($doctorState->room_number ?? '')) !== '')
                                    &middot; Room {{ $doctorState->room_number }}
                                @endif
                            </div>
                        </div>
                        <div class="shrink-0">
                            @if ($servingQueue)
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.68rem] font-semibold border border-emerald-200 bg-emerald-50 text-emerald-700">Serving</span>
                            @else
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.68rem] font-semibold border border-amber-200 bg-amber-50 text-amber-700">No serving patient</span>
                            @endif
                        </div>
                    </div>
                    <div class="mt-2">
                        <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[0.68rem] font-semibold text-blue-700" data-reception-queue-badge data-doctor-id="{{ $doctorState->doctor_id }}">
                            <x-lucide-users class="w-[12px] h-[12px]" />
                            Patients in queue:
                            <span class="min-w-[1.1rem] text-center tabular-nums" data-reception-queue-badge-value>{{ $doctorState->queue_count }}</span>
                        </span>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <div class="text-[0.76rem] text-slate-600">
                            @if ($servingQueue)
                                <span class="font-semibold text-slate-700">Serving:</span>
                                <span>{{ $servingPatient ?: 'Patient' }}</span>
                                @if ($servingServices->count())
                                    <span class="text-slate-400">&middot;</span>
                                    <span class="text-slate-500">{{ $servingServices->join(', ') }}</span>
                                @endif
                            @else
                                <span class="text-slate-400 italic">No patient currently being served</span>
                            @endif
                        </div>
                        <div class="text-[0.76rem] text-slate-500">
                            @if ($nextQueue)
                                <span class="font-semibold text-slate-700">Next up:</span>
                                <span>{{ $nextPatient ?: 'Patient' }}</span>
                                @if ($nextServices->count())
                                    <span class="text-slate-400">&middot;</span>
                                    <span>{{ $nextServices->join(', ') }}</span>
                                @endif
                            @else
                                <span class="italic text-slate-400">No waiting patient for this doctor.</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-[0.78rem] text-slate-500">
                    <div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-2.5 text-slate-300">
                        <x-lucide-stethoscope class="w-5 h-5" />
                    </div>
                    No active doctor schedule found for this time.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Filters --}}
    <div class="{{ $cardBase }} p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
            <div>
                <h2 class="text-[0.95rem] font-semibold text-slate-900">Queue entries</h2>
                <p class="text-xs text-slate-500">Search by queue number, patient or doctor.</p>
            </div>
            <button type="button" id="recQueueRefreshBtn" class="{{ $pillBtn }} self-start">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-3 min-w-0">
                <label for="reception_queue_status_filter" class="{{ $label }}">Filter by status</label>
                <select id="reception_queue_status_filter" class="{{ $field }}">
                    <option value="">All statuses</option>
                    <option value="waiting">Waiting</option>
                    <option value="serving">Serving</option>
                    <option value="skipped">Skipped</option>
                    <option value="on_hold">On hold</option>
                    <option value="un_queued">Unqueue</option>
                    <option value="awaiting_payment">Awaiting payment</option>
                    <option value="done">Done</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="sm:col-span-2 lg:col-span-6 min-w-0">
                <label for="reception_queue_search" class="{{ $label }}">Search queue</label>
                <input id="reception_queue_search" type="text" class="{{ $field }}" placeholder="Queue number, patient or doctor">
            </div>
            <div class="lg:col-span-3 min-w-0">
                <label for="reception_queue_doctor_filter" class="{{ $label }}">Filter by doctor</label>
                <select id="reception_queue_doctor_filter" class="{{ $field }}">
                    <option value="">All doctors</option>
                    @foreach ($walkInDoctorOptions as $doctorOption)
                        <option value="{{ $doctorOption->doctor_id }}">{{ $doctorOption->doctor_name }} ({{ $doctorOption->doctor_designation }})</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Queue table. Row hooks (.reception-queue-row + data-*, .reception-status-dropdown-*, .reception-queue-status,
         .reception-queue-config, .rec-queue-change-doctor, .rec-queue-view-services) are what the JS reads. Cell ORDER matters:
         the doctor drill-down reads the patient name from the 2nd cell. --}}
    <div class="{{ $cardBase }} overflow-hidden">
        <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[420px]">
            <table class="min-w-[860px] w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="{{ $thead }}">
                        <th class="{{ $th }} rounded-l-lg">Queue #</th>
                        <th class="{{ $th }}">Patient</th>
                        <th class="{{ $th }}">Doctor</th>
                        <th class="{{ $th }}">Services</th>
                        <th class="{{ $th }}">Priority</th>
                        <th class="{{ $th }}">Time</th>
                        <th class="{{ $th }}">Status</th>
                        <th class="{{ $th }} text-right rounded-r-lg">Actions</th>
                    </tr>
                </thead>
                <tbody id="receptionQueueTableBody">
                    @forelse ($tableQueueItems as $qi => $queue)
                        @php
                            $patientName = optional(optional($queue->appointment)->patient)->personalInformation->full_name ?? '';
                            $doctorName = optional(optional($queue->appointment)->doctor)->personalInformation->full_name ?? '';
                            $patientUser = optional($queue->appointment)->patient;
                            $doctorUser = optional($queue->appointment)->doctor;
                            $patientLinkPayload = $patientUser && $patientUser->user_id
                                ? json_encode(['role' => 'patient', 'userId' => $patientUser->user_id, 'user' => ['user_id' => $patientUser->user_id, 'uuid' => $patientUser->uuid, 'role' => 'patient']])
                                : null;
                            $doctorLinkPayload = $doctorUser && $doctorUser->user_id
                                ? json_encode(['role' => 'doctor', 'userId' => $doctorUser->user_id, 'user' => ['user_id' => $doctorUser->user_id, 'uuid' => $doctorUser->uuid, 'role' => 'doctor']])
                                : null;
                            $statusName = (string) ($queue->status ?? '');
                            $statusDisplayName = strtolower($statusName) === 'un_queued' ? 'Unqueue' : ucfirst(str_replace('_', ' ', $statusName));
                            $statusDropdownColor = match(strtolower($statusName)) {
                                'waiting' => 'text-orange-700 border-orange-300 bg-orange-50',
                                'serving' => 'text-blue-700 border-blue-300 bg-blue-50',
                                'awaiting_payment' => 'text-blue-700 border-blue-300 bg-blue-50',
                                'skipped' => 'text-orange-700 border-orange-300 bg-orange-50',
                                'on_hold' => 'text-purple-700 border-purple-300 bg-purple-50',
                                default => 'text-slate-700 border-slate-200 bg-white',
                            };
                            $dateKey = $queue->queue_datetime ? $queue->queue_datetime->format('H:i') : '';
                            $queueId = $queue->queue_id ?? null;
                            $priority = (int) ($queue->priority_level ?? 5);
                            $priorityLabel = match ($priority) {
                                1 => 'Emergency',
                                2 => 'Priority',
                                default => 'Regular',
                            };
                            $priorityChip = match ($priority) {
                                1 => 'border-red-200 bg-red-50 text-red-700',
                                2 => 'border-amber-200 bg-amber-50 text-amber-700',
                                default => 'border-slate-200 bg-slate-50 text-slate-600',
                            };
                            $services = collect(optional(optional($queue)->appointment)->services ?? [])
                                ->filter(function ($s) { return $s && $s->service_name; })
                                ->values()
                                ->map(function ($s) {
                                    return [
                                        'name' => (string) ($s->service_name ?? ''),
                                        'description' => (string) ($s->description ?? ''),
                                        'service_id' => $s->service_id ?? null,
                                        'status' => (string) (optional($s->pivot)->status ?? 'pending'),
                                    ];
                                });
                            $serviceCount = $services->count();
                            $serviceLabels = $services->map(function ($svc) {
                                return $svc['name'] . ($svc['description'] ? ' - ' . $svc['description'] : '');
                            });
                            $servicesDisplay = $serviceLabels->join(', ');
                            $statusNameLower = strtolower($statusName);
                            $statusBadgeColor = match($statusNameLower) {
                                'waiting' => 'border-orange-200 bg-orange-50 text-orange-700',
                                'serving' => 'bg-blue-50 text-blue-700 border-blue-100',
                                'awaiting_payment' => 'bg-blue-50 text-blue-700 border-blue-100',
                                'done' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                                'cancelled' => 'bg-red-50 text-red-700 border-red-100',
                                'no_show' => 'bg-slate-100 text-slate-600 border-slate-200',
                                'skipped' => 'bg-orange-50 text-orange-700 border-orange-100',
                                'on_hold' => 'bg-purple-50 text-purple-700 border-purple-100',
                                default => 'bg-slate-50 text-slate-700 border-line',
                            };
                        @endphp
                        <tr class="reception-queue-row border-b border-slate-300 last:border-0 {{ strtolower($statusName) === 'un_queued' ? 'bg-slate-100 grayscale opacity-80' : '' }}"
                            data-qi="{{ $qi }}"
                            data-queue-number="{{ $queue->queue_number }}"
                            data-queue-code="{{ $queue->queue_code }}"
                            data-patient="{{ strtolower($patientName) }}"
                            data-doctor="{{ strtolower($doctorName) }}"
                            data-date="{{ $dateKey }}"
                            data-status="{{ strtolower($statusName) }}"
                            data-priority="{{ $priority }}"
                            @if ($queueId)
                                data-queue-id="{{ $queueId }}"
                            @endif
                            @if (optional($queue->appointment)->appointment_id)
                                data-appointment-id="{{ optional($queue->appointment)->appointment_id }}"
                            @endif
                            @if (optional(optional($queue->appointment)->doctor)->user_id)
                                data-doctor-id="{{ optional(optional($queue->appointment)->doctor)->user_id }}"
                            @endif
                            @if ($serviceCount > 0)
                                data-services-json="{{ $services->toJson() }}"
                            @endif>
                            <td class="py-3 px-3 text-[0.8rem] font-semibold text-slate-800 whitespace-nowrap">{{ $queue->queue_code ?? $queue->queue_number }}</td>
                            <td class="py-3 px-3 text-[0.8rem] text-slate-700">
                                @if ($patientName)
                                    @if ($patientLinkPayload)
                                        <button type="button" class="text-left font-semibold text-green-700 hover:text-green-800 hover:underline" data-up-open-user="{{ $patientLinkPayload }}">{{ $patientName }}</button>
                                    @else
                                        {{ $patientName }}
                                    @endif
                                @else
                                    <span class="text-slate-400">Patient</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-[0.78rem] text-slate-500">
                                @php $canChangeDoctor = in_array(strtolower($statusName), ['waiting', 'serving', 'skipped'], true); @endphp
                                @if ($doctorName)
                                    <span class="inline-flex items-center gap-1.5">
                                        @if ($doctorLinkPayload)
                                            <button type="button" class="text-left font-semibold text-green-700 hover:text-green-800 hover:underline max-w-[150px] truncate" data-up-open-user="{{ $doctorLinkPayload }}">{{ $doctorName }}</button>
                                        @else
                                            <span class="text-slate-700 truncate max-w-[150px]">{{ $doctorName }}</span>
                                        @endif
                                        @if ($canChangeDoctor)
                                            <button type="button" class="rec-queue-change-doctor inline-flex items-center justify-center shrink-0 text-slate-400 hover:text-green-700" title="Change doctor" aria-label="Change doctor">
                                                <x-lucide-refresh-cw class="w-[12px] h-[12px]" />
                                            </button>
                                        @endif
                                    </span>
                                @else
                                    @if ($canChangeDoctor)
                                        <button type="button" class="rec-queue-change-doctor inline-flex items-center gap-1 text-[0.72rem] font-semibold text-green-700 hover:text-green-800">
                                            <span>Assign doctor</span>
                                            <x-lucide-refresh-cw class="w-[12px] h-[12px] shrink-0" />
                                        </button>
                                    @else
                                        <span class="text-[0.72rem] text-slate-400">Not assigned</span>
                                    @endif
                                @endif
                            </td>
                            <td class="py-3 px-3 text-[0.78rem] text-slate-500 max-w-[220px]">
                                @if ($serviceCount > 0)
                                    <button type="button" class="rec-queue-view-services text-left inline-flex items-center gap-1 w-full hover:text-green-700"
                                        title="{{ $servicesDisplay }}">
                                        <span class="truncate">{{ $servicesDisplay }}</span>
                                        <x-lucide-chevron-right class="w-[12px] h-[12px] shrink-0 text-slate-400" />
                                    </button>
                                @else
                                    <span class="text-[0.72rem] text-slate-400">No service</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[0.68rem] font-semibold {{ $priorityChip }}">{{ $priorityLabel }}</span>
                            </td>
                            <td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap">{{ mho_time($queue->queue_datetime) }}</td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if ($statusName)
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.68rem] font-semibold border {{ $statusBadgeColor }}">{{ $statusDisplayName }}</span>
                                @else
                                    <span class="text-[0.72rem] text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                @if ($queueId ?? null)
                                    @if (in_array(strtolower($statusName), ['done', 'cancelled', 'no_show', 'awaiting_payment'], true))
                                        <span class="inline-flex items-center gap-1.5 text-[0.72rem] text-slate-400">
                                            @if (strtolower($statusName) === 'awaiting_payment')
                                                <span class="inline-flex items-center gap-1.5 h-8 rounded-xl border border-slate-200 bg-slate-50 px-3 text-[0.72rem] font-semibold text-slate-600 cursor-pointer hover:bg-slate-100" onclick="window.navigateSpa('{{ route('dashboard', ['role' => 'receptionist', 'section' => 'record-payment']) }}&select_appt={{ optional($queue->appointment)->appointment_id }}')">
                                                    <x-lucide-lock class="w-3 h-3" />
                                                    Waiting for payment
                                                </span>
                                            @else
                                                <x-lucide-lock class="w-3 h-3" />
                                                <span>{{ $statusDisplayName }}</span>
                                            @endif
                                        </span>
                                    @else
                                        <div class="inline-flex items-center gap-2">
                                            <div class="relative reception-status-dropdown-container">
                                                <button type="button" class="inline-flex items-center gap-1.5 h-8 rounded-xl border px-3 text-[0.72rem] font-semibold transition-colors hover:brightness-95 reception-status-dropdown-trigger {{ $statusDropdownColor }}">
                                                    <span>{{ $statusDisplayName }}</span>
                                                    <x-lucide-chevron-down class="w-[14px] h-[14px] opacity-60" />
                                                </button>
                                                <div class="hidden absolute right-0 top-full mt-1 w-[150px] rounded-xl border border-slate-200 bg-white shadow-[0_12px_30px_rgba(15,23,42,0.12)] z-50 reception-status-dropdown-menu">
                                                    <div class="py-1">
                                                        @if (strtolower($statusName) === 'un_queued')
                                                        <button type="button" class="w-full text-left px-3 py-2 text-[0.76rem] text-green-700 hover:bg-green-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="waiting" data-requeue-position="1">
                                                            <x-lucide-undo-2 class="w-[14px] h-[14px] text-green-600" />
                                                            Queue patient
                                                        </button>
                                                        @else
                                                        @if (strtolower($statusName) !== 'serving')
                                                        <button type="button" class="w-full text-left px-3 py-2 text-[0.76rem] text-slate-700 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="serving">
                                                            <x-lucide-play class="w-[14px] h-[14px] text-emerald-500" />
                                                            Serve
                                                        </button>
                                                        @endif
                                                        @if (strtolower($statusName) !== 'skipped')
                                                        <button type="button" class="w-full text-left px-3 py-2 text-[0.76rem] text-slate-700 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="skipped">
                                                            <x-lucide-skip-forward class="w-[14px] h-[14px] text-orange-500" />
                                                            Skip
                                                        </button>
                                                        @endif
                                                        @if (strtolower($statusName) !== 'on_hold')
                                                        <button type="button" class="w-full text-left px-3 py-2 text-[0.76rem] text-slate-700 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="on_hold">
                                                            <x-lucide-pause class="w-[14px] h-[14px] text-purple-500" />
                                                            On hold
                                                        </button>
                                                        @endif
                                                        <button type="button" class="w-full text-left px-3 py-2 text-[0.76rem] text-slate-600 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="un_queued">
                                                            <x-lucide-eye-off class="w-[14px] h-[14px] text-slate-500" />
                                                            Unqueue
                                                        </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            <button type="button" class="inline-flex items-center gap-1.5 h-8 rounded-xl border border-slate-200 bg-white px-3 text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 reception-queue-config" data-queue-id="{{ $queueId }}" data-priority-level="{{ $priority }}">
                                                <x-lucide-settings class="w-[14px] h-[14px]" />
                                                Config
                                            </button>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-[0.72rem] text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center gap-2.5">
                                    <div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                                    </div>
                                    <span class="text-sm font-medium text-slate-400">No queue entries for today.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <span id="receptionQueueResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="receptionQueuePagination" class="flex items-center gap-1.5 flex-wrap"></div>
        </div>
    </div>
</div>

{{-- ═══════════════════════ Kiosk board (untouched) ═══════════════════════ --}}
<div id="queueDisplayOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/95 flex flex-col">
    <div class="flex items-center justify-between px-8 py-4 border-b border-slate-700">
        <div>
            <div class="text-[0.8rem] text-slate-400 uppercase tracking-widest">Opol Clinic</div>
            <div class="text-lg font-semibold text-white">Queue display</div>
        </div>
        <div class="flex items-center gap-2">
            <button id="queueDisplayFullscreenButton" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 text-slate-100 text-[0.78rem] font-semibold hover:bg-slate-700">
                <x-lucide-fullscreen class="w-[18px] h-[18px]" />
                Full screen
            </button>
            <button id="queueDisplayCloseButton" type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-700 text-slate-100 text-[0.78rem] font-semibold hover:bg-slate-600">
                <x-lucide-x class="w-[18px] h-[18px]" />
                Close
            </button>
        </div>
    </div>

    <div class="flex-1 flex flex-col lg:flex-row">
        <div class="flex-1 flex items-center justify-center p-6">
            <div class="w-full max-w-xl" id="queueDisplayNowServing">
                <div class="text-[0.85rem] text-green-300 uppercase tracking-[0.3em] mb-3">Now serving</div>
                @if ($servingItems->count())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($servingItems as $serving)
                            @php
                                $servingPatient = optional(optional($serving->appointment)->patient)->personalInformation->full_name ?? 'Patient';
                                $servingDoctor = optional(optional($serving->appointment)->doctor)->personalInformation->full_name ?? null;
                                $servingLabel = $serving->queue_code ?? $serving->queue_number;
                            @endphp
                            <div class="rounded-3xl bg-slate-800/80 border border-slate-600/80 px-6 py-6 shadow-[0_0_40px_rgba(8,47,73,0.9)]">
                                <div class="text-[0.9rem] text-slate-300 mb-2">Queue</div>
                                <div class="text-5xl md:text-6xl font-serif font-bold text-white tracking-[0.18em]">
                                    {{ $servingLabel }}
                                </div>
                                <div class="mt-4 text-[0.95rem] text-slate-100 font-semibold">
                                    {{ $servingPatient }}
                                </div>
                                <div class="mt-1 text-[0.8rem] text-slate-400">
                                    @if ($servingDoctor)
                                        {{ $servingDoctor }}
                                    @else
                                        Waiting for doctor assignment
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-3xl bg-slate-800/80 border border-slate-600/80 px-6 py-8 text-center text-slate-300">
                        No queue is currently being served.
                    </div>
                @endif
            </div>
        </div>

        <div class="w-full lg:w-[420px] border-t lg:border-t-0 lg:border-l border-slate-700 bg-slate-950/70 p-6">
            <div class="flex items-center justify-between mb-3">
                <div class="text-[0.8rem] text-slate-400 uppercase tracking-[0.25em]">Next in line</div>
                <div class="text-[0.75rem] text-slate-500" id="queueDisplayNextCount">{{ $nextItems->count() }} shown</div>
            </div>
            <div class="space-y-3 max-h-full overflow-y-auto scrollbar-hidden" id="queueDisplayNextList">
                @forelse ($nextItems as $queue)
                    @php
                        $patientName = optional(optional($queue->appointment)->patient)->personalInformation->full_name ?? 'Patient';
                        $doctorName = optional(optional($queue->appointment)->doctor)->personalInformation->full_name ?? null;
                        $statusName = (string) ($queue->status ?? '');
                    @endphp
                    <div class="rounded-2xl bg-slate-800/60 border border-slate-600/70 px-4 py-3 flex items-center justify-between">
                        <div>
                                    <div class="text-[0.75rem] text-slate-400 mb-1">Queue #{{ $queue->queue_code ?? $queue->queue_number }}</div>
                            <div class="text-[0.9rem] text-slate-100 font-semibold">{{ $patientName }}</div>
                            <div class="text-[0.75rem] text-slate-400">
                                @if ($doctorName)
                                    Doctor: {{ $doctorName }}
                                @else
                                    Doctor not assigned
                                @endif
                            </div>
                        </div>
                        <div class="text-right">
                            @if ($statusName)
                                <div class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold bg-green-500/10 text-green-300 border border-green-500/40">
                                    {{ strtoupper($statusName) }}
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-[0.8rem] text-slate-400">
                        No additional queue entries.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════ PART 2: restyled overlays ═══════════════════════ --}}

{{-- Queue config popover. JS positions it next to the Config button and appends it to <body>. --}}
<div id="receptionQueueConfigOverlay" class="hidden fixed" style="z-index:9999">
    <div class="w-[300px] rounded-2xl border border-slate-200/70 bg-white shadow-[0_12px_40px_rgba(15,23,42,0.2)]" style="max-height:70vh;overflow-y:auto;">
        <div id="receptionConfigFormContent">
            <div class="px-4 py-3 border-b border-line flex items-center justify-between gap-2">
                <div class="text-[0.85rem] font-semibold text-slate-900">Queue config</div>
                <div id="receptionQueueConfigMeta" class="text-[0.72rem] text-slate-500 truncate"></div>
            </div>
            <div class="px-4 py-3 space-y-3">
                <div id="receptionQueueConfigError" class="hidden rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
                <div>
                    <label for="receptionQueueConfigPriority" class="{{ $label }}">Priority level</label>
                    <select id="receptionQueueConfigPriority" class="{{ $field }}">
                        <option value="1">1 : Emergency</option>
                        <option value="2">2 : Priority</option>
                        <option value="5">5 : Regular</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <div class="flex-1">
                        <label for="receptionQueueConfigMoveSteps" class="{{ $label }}">Move steps</label>
                        <input id="receptionQueueConfigMoveSteps" type="number" min="1" max="4" value="1" class="{{ $field }}">
                    </div>
                    <div class="flex gap-1.5">
                        <button id="receptionQueueConfigMoveUp" type="button" aria-label="Move up" class="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-orange-200 bg-orange-50 text-orange-700 transition-colors hover:bg-orange-100">
                            <x-lucide-arrow-up class="w-[16px] h-[16px]" />
                        </button>
                        <button id="receptionQueueConfigMoveDown" type="button" aria-label="Move down" class="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-red-200 bg-red-50 text-red-700 transition-colors hover:bg-red-100">
                            <x-lucide-arrow-down class="w-[16px] h-[16px]" />
                        </button>
                    </div>
                </div>
            </div>
            <div class="px-4 py-3 border-t border-line flex items-center justify-end gap-2">
                <button id="receptionQueueConfigClose" type="button" class="{{ $btnGhost }}">Close</button>
                <button id="receptionQueueConfigSave" type="button" class="{{ $btnPrimary }}">
                    <x-lucide-save class="w-[14px] h-[14px]" />
                    Save
                </button>
            </div>
        </div>

        <div id="receptionConfigConfirmContent" class="hidden">
            <div class="px-4 py-3 border-b border-line">
                <div id="receptionConfigConfirmTitle" class="text-[0.85rem] font-semibold text-slate-900">Change priority</div>
                <div id="receptionConfigConfirmMessage" class="mt-1 text-[0.78rem] text-slate-600">Are you sure you want to update the priority level?</div>
            </div>
            <div class="px-4 py-3 flex items-center justify-end gap-2">
                <button id="receptionConfigConfirmCancel" type="button" class="{{ $btnGhost }}">Cancel</button>
                <button id="receptionConfigConfirmOk" type="button" class="{{ $btnPrimary }}">
                    <span id="receptionConfigConfirmOkSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    <span id="receptionConfigConfirmOkLabel">Confirm</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Generic confirm (also used by the 3-second "change doctor" confirm). --}}
<div id="receptionConfirmOverlay" class="hidden fixed inset-0 z-[60] bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-sm {{ $modalCard }} p-5">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-amber-50 border border-amber-100 text-amber-700"><x-lucide-info class="w-[18px] h-[18px]" /></span>
            <div class="flex-1 min-w-0">
                <div id="receptionConfirmTitle" class="text-[0.95rem] font-semibold text-slate-900">Confirm</div>
                <div id="receptionConfirmMessage" class="mt-0.5 text-[0.8rem] text-slate-600"></div>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <button id="receptionConfirmCancel" type="button" class="{{ $btnGhost }}">Cancel</button>
            <button id="receptionConfirmOk" type="button" class="{{ $btnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

{{-- Doctor serving monitor drill-down --}}
<div id="recQueueDoctorPatientsOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg h-[85vh] flex flex-col {{ $modalCard }} overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div id="recQueueDoctorPatientsTitle" class="text-[0.95rem] font-semibold text-slate-900 truncate">Doctor queue</div>
                <div id="recQueueDoctorPatientsSubtitle" class="text-[0.75rem] text-slate-500 mt-0.5">Patients currently on this doctor&apos;s queue.</div>
            </div>
            <button id="recQueueDoctorPatientsClose" type="button" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div id="recQueueDoctorPatientsBody" class="flex-1 overflow-y-auto scrollbar-thin p-4 space-y-2"></div>
    </div>
</div>

{{-- Change-doctor picker --}}
<div id="recQueueDoctorPickerOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[85vh] flex flex-col {{ $modalCard }} overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Change doctor</div>
                <div id="recQueueDoctorPickerSubtitle" class="text-[0.75rem] text-slate-500">Select an available doctor for this patient.</div>
            </div>
            <button id="recQueueDoctorPickerClose" type="button" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div id="recQueueDoctorPickerBody" class="px-5 py-4 overflow-y-auto scrollbar-hidden space-y-2 min-h-0">
            <div class="text-[0.78rem] text-slate-400">No doctors available.</div>
        </div>
    </div>
</div>

{{-- Services viewer --}}
<div id="recQueueServicesOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[85vh] flex flex-col {{ $modalCard }} overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Appointment services</div>
                <div id="recQueueServicesSubtitle" class="text-[0.75rem] text-slate-500">Services attached to this appointment.</div>
            </div>
            <button id="recQueueServicesClose" type="button" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div id="recQueueServicesBody" class="px-5 py-4 overflow-y-auto scrollbar-hidden space-y-2 min-h-0">
            <div class="text-[0.78rem] text-slate-400">No services attached to this appointment.</div>
        </div>
    </div>
</div>

@php
    $queueAvailableDoctors = $walkInDoctorOptions
        ->map(function ($ds) {
            return [
                'id' => $ds->doctor_id,
                'name' => $ds->doctor_name,
                'designation' => $ds->doctor_designation ?? '',
            ];
        })->values()->toArray();
@endphp

<script>
    var __queueAvailableDoctors = @json($queueAvailableDoctors);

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

    ;(function () {
        function onReady() {
        var searchInput = document.getElementById('reception_queue_search')
        var statusFilter = document.getElementById('reception_queue_status_filter')
        var doctorFilter = document.getElementById('reception_queue_doctor_filter')
        var rows = Array.prototype.slice.call(document.querySelectorAll('.reception-queue-row'))
        var addQueueForm = document.getElementById('receptionAddQueueForm')
        var queueErrorBox = document.getElementById('receptionQueueError')
        var queueSuccessBox = document.getElementById('receptionQueueSuccess')
        var appointmentSearch = document.getElementById('reception_queue_appointment_search')
        var appointmentIdInput = document.getElementById('reception_add_queue_appointment_id')
        var appointmentResults = document.getElementById('receptionQueueAppointmentResults')
        var appointmentPreview = document.getElementById('receptionQueueAppointmentPreview')
        var selectedAppointmentLabel = ''
        var appointmentSearchTimer = null

        var confirmOverlay = document.getElementById('receptionConfirmOverlay')
        var confirmTitle = document.getElementById('receptionConfirmTitle')
        var confirmMessage = document.getElementById('receptionConfirmMessage')
        var confirmCancel = document.getElementById('receptionConfirmCancel')
        var confirmOk = document.getElementById('receptionConfirmOk')
        var confirmResolver = null

        var configOverlay = document.getElementById('receptionQueueConfigOverlay')
        var configClose = document.getElementById('receptionQueueConfigClose')
        var configMeta = document.getElementById('receptionQueueConfigMeta')
        var configError = document.getElementById('receptionQueueConfigError')
        var configPriority = document.getElementById('receptionQueueConfigPriority')
        var configMoveSteps = document.getElementById('receptionQueueConfigMoveSteps')
        var configMoveUp = document.getElementById('receptionQueueConfigMoveUp')
        var configMoveDown = document.getElementById('receptionQueueConfigMoveDown')
        var configSave = document.getElementById('receptionQueueConfigSave')
        var configQueueId = null
        var callNextDoctorSelect = document.getElementById('receptionCallNextDoctorId')

        var callNextTrigger = document.getElementById('receptionCallNextTrigger')
        var callNextDropdown = document.getElementById('receptionCallNextDropdown')
        var callNextSearch = document.getElementById('receptionCallNextSearch')
        var callNextTriggerText = document.getElementById('receptionCallNextTriggerText')
        var callNextOptions = function () { return Array.prototype.slice.call(document.querySelectorAll('.reception-callnext-option')) }

        if (callNextTrigger && callNextDropdown) {
            callNextTrigger.addEventListener('click', function (e) {
                e.stopPropagation()
                callNextDropdown.classList.toggle('hidden')
                if (!callNextDropdown.classList.contains('hidden') && callNextSearch) {
                    callNextSearch.value = ''
                    callNextSearch.focus()
                    callNextOptions().forEach(function (o) { o.classList.remove('hidden') })
                }
            })
            if (!window.__receptionQueueClickBound) {
                window.__receptionQueueClickBound = true
                document.addEventListener('click', function (e) {
                var dropdown = document.getElementById('receptionCallNextDropdown')
                var trigger = document.getElementById('receptionCallNextTrigger')
                if (!dropdown || !trigger || dropdown.classList.contains('hidden')) return
                if (trigger.contains(e.target) || dropdown.contains(e.target)) return
                dropdown.classList.add('hidden')
                })
            }
            if (callNextSearch) {
                callNextSearch.addEventListener('input', function () {
                    var q = callNextSearch.value.trim().toLowerCase()
                    callNextOptions().forEach(function (o) {
                        var txt = (o.textContent || '').toLowerCase()
                        o.classList.toggle('hidden', q !== '' && txt.indexOf(q) === -1)
                    })
                })
                callNextSearch.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') { callNextDropdown.classList.add('hidden'); return }
                    var vis = callNextOptions().filter(function (o) { return !o.classList.contains('hidden') })
                    if (e.key === 'ArrowDown' && vis.length) { vis[0].focus(); e.preventDefault() }
                })
            }
            if (!window.__receptionQueueClickBound2) {
                window.__receptionQueueClickBound2 = true
                document.addEventListener('click', function (e) {
                var opt = e.target && e.target.closest ? e.target.closest('.reception-callnext-option') : null
                if (!opt) return
                var select = document.getElementById('receptionCallNextDoctorId')
                var triggerText = document.getElementById('receptionCallNextTriggerText')
                var dropdown = document.getElementById('receptionCallNextDropdown')
                var val = opt.getAttribute('data-value') || ''
                if (select) select.value = val
                if (triggerText) {
                    // ── PATCH A: read the label from the data attribute, not the tailwind class selector ──
                    var labelEl = opt.querySelector('[data-callnext-label]')
                    var label = val ? (labelEl ? labelEl.textContent.trim() : 'Doctor') : 'Auto (any active doctor)'
                    triggerText.textContent = label
                    triggerText.className = 'flex-1 truncate ' + (val ? 'text-slate-800' : 'text-slate-400')
                }
                if (dropdown) dropdown.classList.add('hidden')
                })
            }
            callNextDropdown.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') callNextDropdown.classList.add('hidden')
            })
        }

        var REC_ACTIVE_QUEUE_STATUSES = @json($activeQueueStatuses)

        function recDoctorPatientsOverlayEl() {
            return document.getElementById('recQueueDoctorPatientsOverlay')
        }

        function recDoctorQueueRows(doctorId) {
            return Array.prototype.slice.call(document.querySelectorAll('.reception-queue-row'))
                .filter(function (row) {
                    if (String(row.getAttribute('data-doctor-id') || '') !== String(doctorId)) return false
                    var status = String(row.getAttribute('data-status') || '').toLowerCase()
                    return REC_ACTIVE_QUEUE_STATUSES.indexOf(status) !== -1
                })
        }

        function recDoctorQueueServiceNames(row) {
            var list = []
            try { list = JSON.parse(row.getAttribute('data-services-json') || '[]') } catch (err) { list = [] }
            if (!Array.isArray(list)) return []
            return list
                .map(function (svc) { return String(svc && svc.name ? svc.name : '').trim() })
                .filter(function (name) { return name !== '' })
        }

        function recQueueStatusBadge(status) {
            var map = {
                waiting: 'border-orange-200 bg-orange-50 text-orange-700',
                serving: 'border-blue-100 bg-blue-50 text-blue-700',
                awaiting_payment: 'border-blue-100 bg-blue-50 text-blue-700',
                done: 'border-emerald-100 bg-emerald-50 text-emerald-700',
                cancelled: 'border-red-100 bg-red-50 text-red-700',
                no_show: 'border-slate-200 bg-slate-100 text-slate-600',
                skipped: 'border-orange-100 bg-orange-50 text-orange-700',
                on_hold: 'border-purple-100 bg-purple-50 text-purple-700',
            }
            return map[String(status || '').toLowerCase()] || 'border-slate-200 bg-slate-50 text-slate-700'
        }

        function recExpandedQueueIds() {
            var overlay = recDoctorPatientsOverlayEl()
            var raw = overlay ? (overlay.getAttribute('data-expanded-queue-ids') || '') : ''
            return raw ? raw.split(',') : []
        }

        function renderDoctorQueuePatients(doctorId, doctorName) {
            var body = document.getElementById('recQueueDoctorPatientsBody')
            var title = document.getElementById('recQueueDoctorPatientsTitle')
            var subtitle = document.getElementById('recQueueDoctorPatientsSubtitle')
            if (!body) return

            var rows = recDoctorQueueRows(doctorId)
            var expandedIds = recExpandedQueueIds()

            if (title && doctorName) title.textContent = doctorName
            if (subtitle) {
                subtitle.textContent = rows.length
                    ? rows.length + ' patient' + (rows.length === 1 ? '' : 's') + ' currently on this doctor\u2019s queue.'
                    : 'No patients currently on this doctor\u2019s queue.'
            }
            if (!rows.length) {
                body.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No patients currently on this doctor\u2019s queue.</div>'
                return
            }

            body.innerHTML = rows.map(function (row) {
                var queueId = String(row.getAttribute('data-queue-id') || '')
                var code = String(row.getAttribute('data-queue-code') || row.getAttribute('data-queue-number') || '')
                var status = String(row.getAttribute('data-status') || '').toLowerCase()
                var patientCell = row.children && row.children[1] ? String(row.children[1].textContent || '').trim() : ''
                var services = recDoctorQueueServiceNames(row)
                var isExpanded = expandedIds.indexOf(queueId) !== -1
                var visible = isExpanded ? services : services.slice(0, 1)
                var remaining = Math.max(0, services.length - 1)

                var servicesHtml
                if (!services.length) {
                    servicesHtml = '<div class="mt-1 text-[0.7rem] text-slate-400">No services linked to this visit.</div>'
                } else {
                    servicesHtml = '<div class="mt-1 space-y-0.5">' + visible.map(function (name) {
                        return '<div class="text-[0.72rem] text-slate-600">&bull; ' + escapeHtml(name) + '</div>'
                    }).join('') + '</div>'
                    if (remaining > 0) {
                        servicesHtml += '<button type="button" class="rec-doctor-queue-services-toggle mt-1 text-[0.68rem] font-semibold text-green-700 hover:text-green-800" data-queue-id="' + escapeHtml(queueId) + '">' +
                            (isExpanded ? 'Show less' : 'Show ' + remaining + ' more') + '</button>'
                    }
                }

                return '<div class="rounded-xl border border-slate-200 bg-white px-3 py-3">' +
                    '<div class="flex items-start justify-between gap-2">' +
                        '<div class="min-w-0">' +
                            '<div class="text-[0.8rem] font-semibold text-slate-900 truncate">' + escapeHtml(patientCell || 'Patient') + '</div>' +
                            '<div class="text-[0.68rem] text-slate-400 mt-0.5">' + escapeHtml(code) + '</div>' +
                        '</div>' +
                        '<span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[0.65rem] font-semibold ' + recQueueStatusBadge(status) + '">' + escapeHtml(status.replace(/_/g, ' ')) + '</span>' +
                    '</div>' +
                    servicesHtml +
                '</div>'
            }).join('')
        }

        function closeDoctorQueuePatients() {
            var overlay = recDoctorPatientsOverlayEl()
            if (!overlay) return
            overlay.classList.add('hidden')
            overlay.classList.remove('flex')
        }

        function openDoctorQueuePatients(doctorId, doctorName) {
            var overlay = recDoctorPatientsOverlayEl()
            if (!overlay) return
            overlay.setAttribute('data-doctor-id', String(doctorId))
            overlay.setAttribute('data-doctor-name', String(doctorName || ''))
            overlay.setAttribute('data-expanded-queue-ids', '')
            renderDoctorQueuePatients(doctorId, doctorName)
            overlay.classList.remove('hidden')
            overlay.classList.add('flex')
        }

        var doctorPatientsCloseBtn = document.getElementById('recQueueDoctorPatientsClose')
        if (doctorPatientsCloseBtn) {
            doctorPatientsCloseBtn.addEventListener('click', closeDoctorQueuePatients)
        }
        var doctorPatientsOverlayNode = recDoctorPatientsOverlayEl()
        if (doctorPatientsOverlayNode) {
            doctorPatientsOverlayNode.addEventListener('click', function (e) {
                if (e.target === doctorPatientsOverlayNode) closeDoctorQueuePatients()
            })
        }

        if (!window.__recDoctorPatientsBound) {
            window.__recDoctorPatientsBound = true

            document.addEventListener('click', function (e) {
                if (!e.target || !e.target.closest) return

                var toggle = e.target.closest('.rec-doctor-queue-services-toggle')
                if (toggle) {
                    e.preventDefault()
                    var overlay = recDoctorPatientsOverlayEl()
                    if (!overlay) return
                    var queueId = String(toggle.getAttribute('data-queue-id') || '')
                    var ids = recExpandedQueueIds()
                    var at = ids.indexOf(queueId)
                    if (at === -1) ids.push(queueId)
                    else ids.splice(at, 1)
                    overlay.setAttribute('data-expanded-queue-ids', ids.join(','))
                    renderDoctorQueuePatients(
                        overlay.getAttribute('data-doctor-id') || '',
                        overlay.getAttribute('data-doctor-name') || ''
                    )
                    return
                }

                var card = e.target.closest('.rec-doctor-monitor-card')
                if (!card) return
                e.preventDefault()
                openDoctorQueuePatients(
                    card.getAttribute('data-monitor-doctor-id') || '',
                    card.getAttribute('data-monitor-doctor-name') || ''
                )
            })

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeDoctorQueuePatients()
            })
        }

        var doctorPickerOverlay = document.getElementById('recQueueDoctorPickerOverlay')
        var doctorPickerBody = document.getElementById('recQueueDoctorPickerBody')
        var doctorPickerSubtitle = document.getElementById('recQueueDoctorPickerSubtitle')
        var doctorPickerClose = document.getElementById('recQueueDoctorPickerClose')
        var pendingQueueAppointmentId = null
        var pendingQueueRow = null

        if (!window.__receptionQueueClickBound3) {
            window.__receptionQueueClickBound3 = true
            document.addEventListener('click', function (e) {
            var btn = e.target.closest('.rec-queue-change-doctor')
            if (!btn) return
            var row = btn.closest('.reception-queue-row')
            if (!row) return
            var rowStatus = row.getAttribute('data-status') || ''
            if (rowStatus !== 'waiting' && rowStatus !== 'serving' && rowStatus !== 'skipped') {
                return
            }
            var appointmentId = row.getAttribute('data-appointment-id')
            if (!appointmentId) {
                if (typeof showToast === 'function') showToast('No appointment linked to this queue entry.', 'error')
                return
            }
            pendingQueueAppointmentId = appointmentId
            pendingQueueRow = row

            var patientName = row.getAttribute('data-patient') || 'this patient'
            patientName = patientName.replace(/\b\w/g, function (c) { return c.toUpperCase() })
            if (doctorPickerSubtitle) doctorPickerSubtitle.textContent = 'Select an available doctor for ' + patientName + '.'

            var doctors = Array.isArray(window.__queueAvailableDoctors) ? window.__queueAvailableDoctors : []
            var currentDoctorId = row.getAttribute('data-doctor-id') || ''

            if (!doctors.length) {
                if (doctorPickerBody) doctorPickerBody.innerHTML = '<div class="text-[0.78rem] text-slate-400">No doctors available.</div>'
            } else {
                if (doctorPickerBody) {
                    doctorPickerBody.innerHTML = doctors.map(function (d) {
                        var isCurrent = String(d.id) === String(currentDoctorId)
                        var spec = d.designation ? ('<span class="text-[0.68rem] text-slate-400">' + escapeHtml(d.designation) + '</span>') : ''
                        return '<button type="button" class="rec-queue-doctor-option w-full text-left px-3 py-2.5 rounded-xl border ' +
                            (isCurrent
                                ? 'border-green-300 bg-green-50 text-green-800 cursor-not-allowed opacity-60'
                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300') +
                            '" data-doctor-id="' + escapeHtml(String(d.id)) + '"' +
                            (isCurrent ? ' disabled' : '') +
                            '>' +
                            '<div class="font-semibold text-[0.78rem]">' + escapeHtml(d.name) + '</div>' +
                            (d.designation ? '<div class="text-[0.68rem] text-slate-400">' + escapeHtml(d.designation) + '</div>' : '') +
                            (isCurrent ? '<div class="text-[0.65rem] text-green-600 mt-0.5">Currently assigned</div>' : '') +
                        '</button>'
                    }).join('')
                }
            }

            if (doctorPickerOverlay && doctorPickerOverlay.classList.contains('hidden')) {
                doctorPickerOverlay.classList.remove('hidden')
                doctorPickerOverlay.classList.add('flex')
            }
        })
        }

        if (doctorPickerClose) {
            doctorPickerClose.addEventListener('click', function () {
                if (doctorPickerOverlay) { doctorPickerOverlay.classList.add('hidden'); doctorPickerOverlay.classList.remove('flex') }
            })
        }
        if (doctorPickerOverlay) {
            doctorPickerOverlay.addEventListener('click', function (e) {
                if (e.target === doctorPickerOverlay) { doctorPickerOverlay.classList.add('hidden'); doctorPickerOverlay.classList.remove('flex') }
            })
        }

        function appointmentServiceStatusBadge(status) {
            var key = String(status || 'pending').toLowerCase()
            var map = {
                pending: { cls: 'border-orange-200 bg-orange-50 text-orange-700', label: 'Pending' },
                in_progress: { cls: 'border-blue-200 bg-blue-50 text-blue-700', label: 'In progress' },
                awaiting_lab: { cls: 'border-violet-200 bg-violet-50 text-violet-700', label: 'Awaiting lab' },
                completed: { cls: 'border-emerald-200 bg-emerald-50 text-emerald-700', label: 'Completed' },
                cancelled: { cls: 'border-red-200 bg-red-50 text-red-700', label: 'Cancelled' }
            }
            var entry = map[key]
            if (!entry) entry = { cls: 'border-slate-200 bg-slate-50 text-slate-700', label: String(status || 'Pending') }
            return entry
        }

        if (!window.__receptionQueueServicesBound) {
            window.__receptionQueueServicesBound = true
            document.addEventListener('click', function (e) {
                var overlay = document.getElementById('recQueueServicesOverlay')
                if (!overlay) return

                var openBtn = e.target.closest('.rec-queue-view-services')
                if (openBtn) {
                    var row = openBtn.closest('.reception-queue-row')
                    if (!row) return
                    var body = document.getElementById('recQueueServicesBody')
                    if (!body) return

                    var services = []
                    try { services = JSON.parse(row.getAttribute('data-services-json') || '[]') } catch (err) { services = [] }

                    var subtitle = document.getElementById('recQueueServicesSubtitle')
                    if (subtitle) {
                        var patientName = (row.getAttribute('data-patient') || '').replace(/\b\w/g, function (c) { return c.toUpperCase() })
                        subtitle.textContent = patientName
                            ? 'Services attached to ' + patientName + '\u2019s appointment.'
                            : 'Services attached to this appointment.'
                    }

                    if (!services.length) {
                        body.innerHTML = '<div class="text-[0.78rem] text-slate-400">No services attached to this appointment.</div>'
                    } else {
                        body.innerHTML = services.map(function (s) {
                            var badge = appointmentServiceStatusBadge(s.status)
                            return '<div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5">' +
                                '<div class="min-w-0">' +
                                    '<div class="text-[0.78rem] font-semibold text-slate-800 truncate">' + escapeHtml(s.name || 'Service') + '</div>' +
                                    (s.description ? '<div class="text-[0.68rem] text-slate-400 truncate">' + escapeHtml(s.description) + '</div>' : '') +
                                '</div>' +
                                '<span class="inline-flex flex-shrink-0 items-center rounded-full border px-2 py-0.5 text-[0.66rem] font-medium ' + badge.cls + '">' + badge.label + '</span>' +
                            '</div>'
                        }).join('')
                    }

                    overlay.classList.remove('hidden')
                    overlay.classList.add('flex')
                    return
                }

                if (e.target.closest('#recQueueServicesClose')) {
                    overlay.classList.add('hidden')
                    overlay.classList.remove('flex')
                    return
                }

                if (e.target === overlay) {
                    overlay.classList.add('hidden')
                    overlay.classList.remove('flex')
                }
            })
        }

        if (!window.__receptionQueueClickBound4) {
            window.__receptionQueueClickBound4 = true
            document.addEventListener('click', function (e) {
            var option = e.target.closest('.rec-queue-doctor-option')
            if (!option || option.disabled) return
            var newDoctorId = option.getAttribute('data-doctor-id')
            var newDoctorName = option.querySelector('.font-semibold') ? option.querySelector('.font-semibold').textContent : 'this doctor'

            if (!pendingQueueAppointmentId || !newDoctorId) return
            if (doctorPickerOverlay) { doctorPickerOverlay.classList.add('hidden'); doctorPickerOverlay.classList.remove('flex') }

            if (confirmOverlay && confirmMessage && confirmTitle) {
                confirmTitle.textContent = 'Change Doctor'
                confirmMessage.textContent = 'Are you sure you want to change the doctor for this patient to ' + newDoctorName.trim() + '?'
                confirmOverlay.classList.remove('hidden')
                confirmOverlay.classList.add('flex')

                var countdown = 3
                if (confirmOk) {
                    confirmOk.disabled = true
                    confirmOk.classList.add('opacity-60', 'cursor-not-allowed')
                    confirmOk.innerHTML = '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>Confirm (' + countdown + ')</span>'
                    var timer = setInterval(function () {
                        countdown--
                        if (countdown < 1) {
                            clearInterval(timer)
                            confirmOk.disabled = false
                            confirmOk.classList.remove('opacity-60', 'cursor-not-allowed')
                            confirmOk.textContent = 'Confirm'
                            return
                        }
                        confirmOk.innerHTML = '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>Confirm (' + countdown + ')</span>'
                    }, 1000)
                }

                var confirmHandler = function () {
                    if (confirmOk && confirmOk.disabled) return
                    if (confirmOverlay) { confirmOverlay.classList.add('hidden'); confirmOverlay.classList.remove('flex') }
                    if (confirmOk) { confirmOk.disabled = false; confirmOk.classList.remove('opacity-60', 'cursor-not-allowed'); confirmOk.textContent = 'Confirm' }
                    if (confirmCancel) confirmCancel.removeEventListener('click', cancelHandler)
                    confirmOk.removeEventListener('click', confirmHandler)
                    clearInterval(timer)

                    if (typeof apiFetch !== 'function') {
                        if (typeof showToast === 'function') showToast('API client unavailable.', 'error')
                        return
                    }
                    apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(pendingQueueAppointmentId), {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ doctor_id: parseInt(newDoctorId, 10) })
                    })
                    .then(function (response) {
                        return response.json().then(function (d) { return { ok: response.ok, status: response.status, data: d } }).catch(function () { return { ok: response.ok, status: response.status, data: null } })
                    })
                    .then(function (result) {
                        if (!result.ok) {
                            var msg = (result.data && result.data.message) ? result.data.message : 'Failed to change doctor.'
                            if (typeof showToast === 'function') showToast(msg, 'error')
                            return
                        }
                        if (typeof showToast === 'function') showToast('Doctor changed successfully.', 'success')
                        if (typeof refreshFullPage === 'function') refreshFullPage()
                        else window.location.reload()
                    })
                    .catch(function () {
                        if (typeof showToast === 'function') showToast('Network error while changing doctor.', 'error')
                    })
                }
                var cancelHandler = function () {
                    if (confirmOverlay) { confirmOverlay.classList.add('hidden'); confirmOverlay.classList.remove('flex') }
                    if (confirmOk) { confirmOk.disabled = false; confirmOk.classList.remove('opacity-60', 'cursor-not-allowed'); confirmOk.textContent = 'Confirm' }
                    clearInterval(timer)
                    confirmOk.removeEventListener('click', confirmHandler)
                    confirmCancel.removeEventListener('click', cancelHandler)
                }
                confirmOk.addEventListener('click', confirmHandler)
                confirmCancel.addEventListener('click', cancelHandler)
            }
        })
        }

        var serviceOverlayBackdrop = document.getElementById('receptionServiceOverlayBackdrop')
        var serviceOverlayPanel = document.getElementById('receptionServiceOverlayPanel')
        var serviceOverlayTitle = document.getElementById('receptionServiceOverlayTitle')
        var serviceOverlayMeta = document.getElementById('receptionServiceOverlayMeta')
        var serviceOverlayBody = document.getElementById('receptionServiceOverlayBody')

        function confirmAction(title, message) {
            return new Promise(function (resolve) {
                confirmResolver = resolve
                if (confirmTitle) confirmTitle.textContent = title || 'Confirm'
                if (confirmMessage) confirmMessage.textContent = message || ''
                if (confirmOverlay) confirmOverlay.classList.remove('hidden')
            })
        }

        function closeConfirm(result) {
            if (confirmOverlay) confirmOverlay.classList.add('hidden')
            if (typeof confirmResolver === 'function') {
                var fn = confirmResolver
                confirmResolver = null
                fn(!!result)
            }
        }

        if (confirmCancel) {
            confirmCancel.addEventListener('click', function () { closeConfirm(false) })
        }
        if (confirmOk) {
            confirmOk.addEventListener('click', function () { closeConfirm(true) })
        }
        if (confirmOverlay) {
            confirmOverlay.addEventListener('click', function (e) {
                if (e.target === confirmOverlay) closeConfirm(false)
            })
        }

        function showConfigError(message) {
            if (!configError) return
            configError.textContent = message || ''
            configError.classList.toggle('hidden', !message)
        }

        function closeQueueConfig() {
            var overlay = document.getElementById('receptionQueueConfigOverlay')
            if (!overlay) return
            overlay.classList.add('hidden')
            overlay.style.left = ''
            overlay.style.top = ''
            if (overlay.firstElementChild) overlay.firstElementChild.style.maxHeight = ''
            configQueueId = null
            showConfigError('')
        }

        function openQueueConfig(queueId, priorityLevel, metaText, triggerButton) {
            configQueueId = queueId ? String(queueId) : null
            if (!configQueueId) return

            var overlay = document.getElementById('receptionQueueConfigOverlay')
            if (!overlay) return
            configOverlay = overlay

            if (overlay.parentNode !== document.body) {
                document.body.appendChild(overlay)
            }

            if (configMeta) configMeta.textContent = metaText || ('Queue #' + String(queueId))
            if (configPriority) {
                var p = parseInt(priorityLevel, 10)
                    if (p !== 1 && p !== 2 && p !== 5) p = 5
                configPriority.value = String(p)
            }
            if (configMoveSteps) configMoveSteps.value = '1'
            showConfigError('')

            if (triggerButton) {
                var rect = triggerButton.getBoundingClientRect()
                var overlayWidth = 300
                var left = Math.max(8, rect.right - overlayWidth)
                if (left + overlayWidth + 8 > (window.innerWidth || 0)) {
                    left = Math.max(8, (window.innerWidth || 0) - overlayWidth - 8)
                }
                overlay.style.left = String(left) + 'px'
                overlay.style.top = '0px'
                overlay.classList.remove('hidden')

                var viewportHeight = window.innerHeight || document.documentElement.clientHeight
                var gap = 4
                var margin = 8
                var naturalHeight = overlay.getBoundingClientRect().height
                var spaceBelow = Math.max(0, viewportHeight - rect.bottom - gap - margin)
                var spaceAbove = Math.max(0, rect.top - gap - margin)
                var openAbove = naturalHeight > spaceBelow && spaceAbove > spaceBelow
                var availableSpace = openAbove ? spaceAbove : spaceBelow
                var content = overlay.firstElementChild
                if (content) content.style.maxHeight = Math.min(viewportHeight * 0.7, availableSpace) + 'px'

                var popupHeight = overlay.getBoundingClientRect().height
                var top = openAbove ? rect.top - popupHeight - gap : rect.bottom + gap
                top = Math.max(margin, Math.min(top, viewportHeight - popupHeight - margin))
                overlay.style.top = String(top) + 'px'
            }
        }

        function updateQueuePriority(nextLevel) {
            if (!configQueueId || typeof apiFetch !== 'function') return Promise.resolve(false)
            var level = parseInt(nextLevel, 10)
            if (level !== 1 && level !== 2 && level !== 5) level = 5

            if (configSave) configSave.disabled = true
            showConfigError('')
            return apiFetch("{{ url('/api/queues') }}/" + encodeURIComponent(configQueueId), {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ priority_level: level })
            })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (!res.ok) {
                        showConfigError((res.data && res.data.message) ? res.data.message : 'Failed to update priority.')
                        return false
                    }
                    return true
                })
                .catch(function () {
                    showConfigError('Network error while updating priority.')
                    return false
                })
                .finally(function () {
                    if (configSave) configSave.disabled = false
                })
        }

        if (configClose) configClose.addEventListener('click', closeQueueConfig)

        if (!window.__receptionQueueClickBound5) {
            window.__receptionQueueClickBound5 = true
            document.addEventListener('click', function (e) {
            var overlay = document.getElementById('receptionQueueConfigOverlay')
            if (!overlay || overlay.classList.contains('hidden')) return
            if (overlay.contains(e.target)) return
            if (e.target && e.target.closest && e.target.closest('.reception-queue-config')) return
            closeQueueConfig()
            })
        }

        if (!window.__receptionQueueClickBound6) {
            window.__receptionQueueClickBound6 = true
            document.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('.reception-queue-config') : null
            if (!btn) return
            var queueId = btn.getAttribute('data-queue-id')
            if (!queueId) return
            var priority = btn.getAttribute('data-priority-level') || '5'
            var row = btn.closest ? btn.closest('tr.reception-queue-row') : null
            var code = row ? (row.getAttribute('data-queue-code') || row.getAttribute('data-queue-number') || queueId) : queueId

            var overlay = document.getElementById('receptionQueueConfigOverlay')
            if (configQueueId === queueId && overlay && !overlay.classList.contains('hidden')) {
                closeQueueConfig()
                return
            }
            openQueueConfig(queueId, priority, 'Queue #' + String(code), btn)
        })
        }

        document.addEventListener('scroll', function () {
            var overlay = document.getElementById('receptionQueueConfigOverlay')
            if (!overlay || overlay.classList.contains('hidden')) return
            closeQueueConfig()
        }, { capture: true })

        function escapeHtml(input) {
            return String(input == null ? '' : input)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function normalizeText(value) {
            return String(value == null ? '' : value).toLowerCase().replace(/\s+/g, ' ').trim()
        }

        function closeServiceOverlay() {
            if (serviceOverlayBackdrop) serviceOverlayBackdrop.classList.add('hidden')
            if (serviceOverlayPanel) serviceOverlayPanel.classList.add('hidden')
        }

        function openServiceOverlay(trigger, title, meta, services) {
            if (!serviceOverlayBackdrop || !serviceOverlayPanel || !serviceOverlayBody) return
            var list = Array.isArray(services) ? services : []
            serviceOverlayTitle.textContent = title || 'Services'
            serviceOverlayMeta.textContent = meta || ''
            serviceOverlayBody.innerHTML = list.length
                ? ('<ul class="space-y-1.5">' + list.map(function (item) {
                    var name = item && item.name ? String(item.name) : ''
                    var desc = item && item.description ? String(item.description) : ''
                    var label = name + (desc ? ' - ' + desc : '')
                    return '<li class="rounded-lg bg-slate-50 border border-line px-2.5 py-1.5">' + escapeHtml(label) + '</li>'
                }).join('') + '</ul>')
                : '<div class="text-slate-500">No services listed.</div>'

            serviceOverlayBackdrop.classList.remove('hidden')
            serviceOverlayPanel.classList.remove('hidden')

            var rect = trigger && trigger.getBoundingClientRect ? trigger.getBoundingClientRect() : null
            var panelWidth = 320
            var left = 16
            var top = 16
            if (rect) {
                left = Math.max(12, Math.min((window.innerWidth || 0) - panelWidth - 12, rect.left))
                top = rect.bottom + 8
            }
            serviceOverlayPanel.style.left = String(Math.max(12, left)) + 'px'
            serviceOverlayPanel.style.top = String(Math.max(12, top)) + 'px'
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

        function appointmentLabel(appt) {
            if (!appt) return ''
            var id = appt.appointment_id != null ? appt.appointment_id : ''
            var patient = appt.patient || null
            var doctor = appt.doctor || null
            var pName = patient ? [patient.firstname, patient.middlename, patient.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim() : ''
            var dName = doctor ? [doctor.firstname, doctor.middlename, doctor.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim() : ''
            var when = appt.appointment_datetime ? mhoFormatDateTime(appt.appointment_datetime) : 'Queue request'
            return (pName || 'Patient') + ' · ' + (dName || 'Doctor') + ' · ' + when
        }

        function setAppointmentSelection(appt) {
            if (!appointmentIdInput) return
            var id = appt && appt.appointment_id != null ? parseInt(appt.appointment_id, 10) : 0
            if (!id) {
                appointmentIdInput.value = ''
                selectedAppointmentLabel = ''
                if (appointmentPreview) {
                    appointmentPreview.textContent = ''
                    appointmentPreview.classList.add('hidden')
                }
                return
            }

            appointmentIdInput.value = String(id)
            selectedAppointmentLabel = appointmentLabel(appt)
            if (appointmentSearch) appointmentSearch.value = selectedAppointmentLabel

            if (appointmentPreview) {
                appointmentPreview.textContent = selectedAppointmentLabel
                appointmentPreview.classList.remove('hidden')
            }

            if (appointmentResults) {
                appointmentResults.innerHTML = ''
                appointmentResults.classList.add('hidden')
            }
        }

        function renderAppointmentOptions(list) {
            if (!appointmentResults) return
            var items = (list || []).filter(function (a) {
                if (!a) return false
                var t = String(a.appointment_type || '').toLowerCase().trim()
                if (!t) return true
                return t === 'walk_in'
            }).slice(0, 20)
            if (!items.length) {
                appointmentResults.innerHTML = '<div class="px-3 py-2 text-[0.75rem] text-slate-500">No walk-in appointments found.</div>'
                appointmentResults.classList.remove('hidden')
                return
            }

            appointmentResults.innerHTML = items.map(function (a) {
                return '<button type="button" class="w-full text-left px-3 py-2 hover:bg-slate-50 border-b border-line last:border-0">' +
                    '<div class="text-[0.78rem] text-slate-800 font-semibold">' + escapeHtml(appointmentLabel(a)) + '</div>' +
                '</button>'
            }).join('')
            appointmentResults.classList.remove('hidden')

            var buttons = appointmentResults.querySelectorAll('button')
            Array.prototype.forEach.call(buttons, function (btn, idx) {
                btn.addEventListener('click', function () {
                    setAppointmentSelection(items[idx])
                })
            })
        }

        function loadAppointmentOptions(search) {
            if (typeof apiFetch !== 'function') return
            var today = localDateIso()
            var url = "{{ url('/api/appointments') }}" + '?per_page=15&start_date=' + encodeURIComponent(today) + '&end_date=' + encodeURIComponent(today) + '&today_only=1&order=latest&appointment_type=walk_in'
            if (search) {
                url += '&search=' + encodeURIComponent(search)
            }
            apiFetch(url, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) return
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])

                    var walkIns = raw.filter(function (a) {
                        if (!a) return false
                        var t = String(a.appointment_type || '').toLowerCase().trim()
                        if (t !== 'walk_in') return false

                        if (a.queue) {
                            var qStatus = String(a.queue.status || '').toLowerCase().trim()
                            if (qStatus === 'waiting' || qStatus === 'serving') return false
                        }

                        return true
                    })

                    renderAppointmentOptions(walkIns)
                })
                .catch(function () {})
        }

        if (appointmentSearch) {
            appointmentSearch.addEventListener('input', function () {
                if (appointmentSearchTimer) clearTimeout(appointmentSearchTimer)
                appointmentSearchTimer = setTimeout(function () {
                    var q = (appointmentSearch.value || '').trim()
                    if (appointmentIdInput && appointmentIdInput.value && selectedAppointmentLabel) {
                        if (normalizeText(q) !== normalizeText(selectedAppointmentLabel)) {
                            setAppointmentSelection(null)
                        }
                    }
                    loadAppointmentOptions(q)
                }, 250)
            })
            appointmentSearch.addEventListener('focus', function () {
                var q = String(appointmentSearch.value || '').trim()
                loadAppointmentOptions(q)
            })
            appointmentSearch.addEventListener('click', function () {
                var q = String(appointmentSearch.value || '').trim()
                loadAppointmentOptions(q)
            })
        }

        if (!window.__receptionQueueClickBound7) {
            window.__receptionQueueClickBound7 = true
            document.addEventListener('click', function (e) {
            var target = e.target
            if (appointmentResults && !appointmentResults.classList.contains('hidden')) {
                if (!(appointmentResults.contains(target) || (appointmentSearch && appointmentSearch.contains(target)))) {
                    appointmentResults.classList.add('hidden')
                }
            }
            })
        }

        if (serviceOverlayBackdrop) {
            serviceOverlayBackdrop.addEventListener('click', function (e) {
                if (e.target === serviceOverlayBackdrop) closeServiceOverlay()
            })
        }
        document.querySelectorAll('.reception-service-overlay-trigger').forEach(function (button) {
            button.addEventListener('click', function () {
                var raw = button.getAttribute('data-services') || '[]'
                var services = []
                try {
                    services = JSON.parse(raw)
                } catch (_) {
                    services = []
                }
                var patient = button.getAttribute('data-patient') || 'Patient'
                var queueLabel = button.getAttribute('data-queue-label') || ''
                openServiceOverlay(
                    button,
                    'Service inquiries',
                    queueLabel ? (patient + ' - Queue #' + queueLabel) : patient,
                    services
                )
            })
        })

        // ── PATCH C: single render function replacing applyReceptionQueueFilters, applyReceptionQueueSort, initQueuePagination ──
        var REC_QUEUE_PER_PAGE = 10

        function recQueueStatusRank(s) {
            if (s === 'serving') return 0
            if (s === 'waiting' || s === 'skipped') return 1
            if (s === 'on_hold') return 2
            if (s === 'awaiting_payment') return 3
            if (s === 'done') return 4
            if (s === 'cancelled') return 5
            if (s === 'no_show') return 6
            if (s === 'un_queued') return 99
            return 7
        }

        function renderReceptionQueue(resetPage) {
            var tbody = document.getElementById('receptionQueueTableBody')
            if (!tbody) return
            if (resetPage) window.__recQueuePage = 1

            var query = searchInput ? normalizeText(searchInput.value) : ''
            var selectedStatus = statusFilter ? String(statusFilter.value || '').toLowerCase() : ''
            var selectedDoctor = doctorFilter ? String(doctorFilter.value || '') : ''
            var all = Array.prototype.slice.call(tbody.querySelectorAll('tr.reception-queue-row'))
            var stale = document.getElementById('receptionQueueNoMatch')
            if (stale) stale.remove()

            var matched = all.filter(function (row) {
                if (selectedStatus && String(row.getAttribute('data-status') || '').toLowerCase() !== selectedStatus) return false
                if (selectedDoctor && String(row.getAttribute('data-doctor-id') || '') !== selectedDoctor) return false
                if (!query) return true
                var number = ((row.getAttribute('data-queue-code') || '') + ' ' + (row.getAttribute('data-queue-number') || '')).trim()
                return ('#' + number).indexOf(query) !== -1 ||
                    number.toLowerCase().indexOf(query) !== -1 ||
                    wordPrefixMatch(normalizeText(row.getAttribute('data-patient') || ''), query) ||
                    wordPrefixMatch(normalizeText(row.getAttribute('data-doctor') || ''), query) ||
                    normalizeText(row.getAttribute('data-date') || '').indexOf(query) === 0
            })

            matched.sort(function (a, b) {
                var ra = recQueueStatusRank(String(a.getAttribute('data-status') || '').toLowerCase())
                var rb = recQueueStatusRank(String(b.getAttribute('data-status') || '').toLowerCase())
                if (ra !== rb) return ra - rb
                var na = parseInt(a.getAttribute('data-queue-number') || '0', 10)
                var nb = parseInt(b.getAttribute('data-queue-number') || '0', 10)
                var pa = parseInt(a.getAttribute('data-priority') || '5', 10)
                var pb = parseInt(b.getAttribute('data-priority') || '5', 10)
                return pa !== pb ? pa - pb : na - nb
            })

            var totalPages = Math.max(1, Math.ceil(matched.length / REC_QUEUE_PER_PAGE))
            var cur = Math.min(Math.max(1, window.__recQueuePage || 1), totalPages)
            window.__recQueuePage = cur
            var start = (cur - 1) * REC_QUEUE_PER_PAGE
            var visible = matched.slice(start, start + REC_QUEUE_PER_PAGE)

            all.forEach(function (row) { row.style.display = 'none' })
            visible.forEach(function (row) { row.style.display = ''; tbody.appendChild(row) })

            if (all.length && !matched.length) {
                var tr = document.createElement('tr')
                tr.id = 'receptionQueueNoMatch'
                tr.innerHTML = '<td colspan="8" class="py-12 text-center text-sm font-medium text-slate-400">No queue entries match your filters.</td>'
                tbody.appendChild(tr)
            }

            var countEl = document.getElementById('receptionQueueResultCount')
            if (countEl) {
                countEl.textContent = matched.length
                    ? 'Showing ' + (start + 1) + '–' + Math.min(start + REC_QUEUE_PER_PAGE, matched.length) + ' of ' + matched.length
                    : (all.length ? 'No matches' : 'No entries')
            }

            var pag = document.getElementById('receptionQueuePagination')
            if (!pag) return
            if (totalPages <= 1) { pag.innerHTML = ''; return }
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var inactive = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var disabled = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var active = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var first = Math.max(1, cur - 2), last = Math.min(totalPages, first + 4)
            first = Math.max(1, last - 4)
            var h = '<button type="button" class="' + (cur === 1 ? disabled : inactive) + '" data-queue-page="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) { h += '<button type="button" class="' + inactive + '" data-queue-page="1">1</button>'; if (first > 2) h += '<span class="px-1 text-slate-400">…</span>' }
            for (var i = first; i <= last; i++) h += '<button type="button" class="' + (i === cur ? active : inactive) + '" data-queue-page="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
            if (last < totalPages) { if (last < totalPages - 1) h += '<span class="px-1 text-slate-400">…</span>'; h += '<button type="button" class="' + inactive + '" data-queue-page="' + totalPages + '">' + totalPages + '</button>' }
            h += '<button type="button" class="' + (cur === totalPages ? disabled : inactive) + '" data-queue-page="next"' + (cur === totalPages ? ' disabled' : '') + '>Next ›</button>'
            pag.innerHTML = h
            pag.querySelectorAll('button[data-queue-page]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var p = b.getAttribute('data-queue-page'), next = cur
                    if (p === 'prev' && cur > 1) next = cur - 1
                    else if (p === 'next' && cur < totalPages) next = cur + 1
                    else if (p !== 'prev' && p !== 'next') next = parseInt(p, 10) || cur
                    if (next === cur) return
                    window.__recQueuePage = next
                    renderReceptionQueue(false)
                })
            })
        }

        function showQueueError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function showQueueSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () { renderReceptionQueue(true) })
        }
        if (statusFilter) {
            statusFilter.addEventListener('change', function () { renderReceptionQueue(true) })
        }
        if (doctorFilter) {
            doctorFilter.addEventListener('change', function () { renderReceptionQueue(true) })
        }

        renderReceptionQueue(true)

        if (addQueueForm) {
            addQueueForm.addEventListener('submit', function (e) {
                e.preventDefault()

                showQueueError('')
                showQueueSuccess('')

                var appointmentInput = document.getElementById('reception_add_queue_appointment_id')

                var appointmentId = appointmentInput ? parseInt(appointmentInput.value, 10) : 0

                if (!appointmentId) {
                    showQueueError('Appointment ID is required to add to queue.')
                    return
                }

                if (typeof apiFetch !== 'function') {
                    showQueueError('API client is not available.')
                    return
                }

                confirmAction('Add to queue', 'Are you sure you want to add this appointment to the queue?')
                    .then(function (confirmed) {
                        if (!confirmed) return

                        apiFetch("{{ url('/api/queues') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ appointment_id: appointmentId })
                        })
                            .then(function (response) {
                                return response.json().then(function (data) {
                                    return { ok: response.ok, status: response.status, data: data }
                                }).catch(function () {
                                    return { ok: response.ok, status: response.status, data: null }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok) {
                                    var message = 'Failed to add appointment to queue.'
                                    if (result.data && result.data.message) {
                                        message = result.data.message
                                    }
                                    showQueueError(message)
                                    return
                                }

                                showQueueSuccess('Appointment added to queue.')
                                refreshFullPage()
                            })
                            .catch(function () {
                                showQueueError('Network error while adding to queue.')
                            })
                    })
            })
        }

        var configFormContent = document.getElementById('receptionConfigFormContent')
        var configConfirmContent = document.getElementById('receptionConfigConfirmContent')
        var configConfirmTitle = document.getElementById('receptionConfigConfirmTitle')
        var configConfirmMessage = document.getElementById('receptionConfigConfirmMessage')
        var configConfirmCancel = document.getElementById('receptionConfigConfirmCancel')
        var configConfirmOk = document.getElementById('receptionConfigConfirmOk')

        function showConfigConfirm() {
            if (configFormContent) configFormContent.classList.add('hidden')
            if (configConfirmContent) configConfirmContent.classList.remove('hidden')
        }
        function hideConfigConfirm() {
            if (configConfirmContent) configConfirmContent.classList.add('hidden')
            if (configFormContent) configFormContent.classList.remove('hidden')
        }

        var configOriginalPriority = null
        if (configSave) {
            configSave.addEventListener('click', function () {
                if (!configQueueId || !configPriority) return
                var newPriority = configPriority.value
                if (configOriginalPriority !== null && String(configOriginalPriority) !== String(newPriority)) {
                    showConfigConfirm()
                } else {
                    saveAndReload(newPriority)
                }
            })
        }

        if (configConfirmCancel) {
            configConfirmCancel.addEventListener('click', function () {
                if (configPriority && configOriginalPriority !== null) {
                    configPriority.value = String(configOriginalPriority)
                }
                hideConfigConfirm()
            })
        }
        var configConfirmOkBtn = document.getElementById('receptionConfigConfirmOk')
        var configConfirmOkSpinner = document.getElementById('receptionConfigConfirmOkSpinner')
        var configConfirmOkLabel = document.getElementById('receptionConfigConfirmOkLabel')
        var configSaving = false

        if (configConfirmOk) {
            configConfirmOk.addEventListener('click', function () {
                if (!configPriority || configSaving) return
                configSaving = true
                configConfirmOk.disabled = true
                if (configConfirmOkSpinner) configConfirmOkSpinner.classList.remove('hidden')
                if (configConfirmOkLabel) configConfirmOkLabel.textContent = 'Saving...'

                var level = configPriority.value
                updateQueuePriority(level).then(function (ok) {
                    if (ok) {
                        closeQueueConfig()
                        hideConfigConfirm()
                        if (typeof showToast === 'function') showToast('Priority changed successfully', 'success')
                        setTimeout(function () { refreshFullPage() }, 600)
                    } else {
                        configSaving = false
                        configConfirmOk.disabled = false
                        if (configConfirmOkSpinner) configConfirmOkSpinner.classList.add('hidden')
                        if (configConfirmOkLabel) configConfirmOkLabel.textContent = 'Confirm'
                    }
                }).catch(function () {
                    configSaving = false
                    configConfirmOk.disabled = false
                    if (configConfirmOkSpinner) configConfirmOkSpinner.classList.add('hidden')
                    if (configConfirmOkLabel) configConfirmOkLabel.textContent = 'Confirm'
                })
            })
        }

        function saveAndReload(level) {
            updateQueuePriority(level).then(function (ok) {
                if (ok) refreshFullPage()
            })
        }

        var origOpenQueueConfig = openQueueConfig
        openQueueConfig = function (queueId, priorityLevel, metaText, triggerButton) {
            configOriginalPriority = priorityLevel
            hideConfigConfirm()
            origOpenQueueConfig(queueId, priorityLevel, metaText, triggerButton)
        }

        function moveQueuePosition(queueId, direction) {
            if (!queueId || typeof apiFetch !== 'function') return Promise.resolve(false)
            showConfigError('')
            return apiFetch("{{ url('/api/queues') }}/" + encodeURIComponent(queueId) + "/move", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ direction: direction })
            })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (!res.ok) {
                        showConfigError((res.data && res.data.message) ? res.data.message : 'Failed to move queue entry.')
                        return false
                    }
                    return true
                })
                .catch(function () {
                    showConfigError('Network error while moving queue entry.')
                    return false
                })
        }

        if (configMoveUp) {
            configMoveUp.addEventListener('click', function () {
                if (!configQueueId) return
                moveQueuePosition(configQueueId, 'up').then(function (ok) {
                    if (ok) refreshFullPage()
                })
            })
        }

        if (configMoveDown) {
            configMoveDown.addEventListener('click', function () {
                if (!configQueueId) return
                moveQueuePosition(configQueueId, 'down').then(function (ok) {
                    if (ok) refreshFullPage()
                })
            })
        }

        if (!window.__receptionQueueKeydownBound) {
            window.__receptionQueueKeydownBound = true
            document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeQueueConfig()
                closeServiceOverlay()
            }
            })
        }

        if (window.__queueStatusDocClick) {
            document.removeEventListener('click', window.__queueStatusDocClick)
        }
        if (window.__receptionQueueDocClick) {
            document.removeEventListener('click', window.__receptionQueueDocClick)
        }
        if (window.__doctorQueueDocClick) {
            document.removeEventListener('click', window.__doctorQueueDocClick)
        }
        if (window.__labQueueDocClick) {
            document.removeEventListener('click', window.__labQueueDocClick)
        }
        window.__queueStatusDocClick = function (e) {
            var trigger = e.target && e.target.closest ? e.target.closest('.reception-status-dropdown-trigger') : null
            if (trigger) {
                var container = trigger.closest('.reception-status-dropdown-container')
                if (container && window.mhoQueueDropdown) window.mhoQueueDropdown.toggle(container)
                return
            }
            var statusBtn = e.target && e.target.closest ? e.target.closest('.reception-queue-status') : null
            if (statusBtn) {
                e.stopPropagation()
                var queueId = statusBtn.getAttribute('data-queue-id')
                var status = statusBtn.getAttribute('data-status')
                if (!queueId || !status) return
                var menu = statusBtn.closest('.reception-status-dropdown-menu')
                var container = (menu && menu.__queueDropdownContainer) || statusBtn.closest('.reception-status-dropdown-container')
                if (menu && window.mhoQueueDropdown) window.mhoQueueDropdown.close(menu)
                if (statusBtn.getAttribute('data-requeue-position') === '1') {
                    if (typeof window.mhoOpenQueuePositionModal !== 'function') {
                        showQueueError('Queue position dialog is not available.')
                        return
                    }
                    window.mhoOpenQueuePositionModal(function (placement) {
                        updateQueueStatus(queueId, status, 'Patient added back to the queue.', container, placement)
                    })
                } else {
                    updateQueueStatus(queueId, status, 'Queue status updated to ' + (status === 'un_queued' ? 'Unqueue' : String(status).replace(/_/g, ' ')) + '.', container)
                }
                return
            }
            if (window.mhoQueueDropdown) window.mhoQueueDropdown.closeAll()
        }
        document.addEventListener('click', window.__queueStatusDocClick)

        if (typeof window.__updatingQueueStatus === 'undefined') {
            window.__updatingQueueStatus = false
        }

        function setQueueStatusBusy(busy, container) {
            var triggers = document.querySelectorAll('.reception-status-dropdown-trigger')
            Array.prototype.forEach.call(triggers, function (btn) {
                var spinner = btn.querySelector('.reception-status-spinner')
                if (spinner) spinner.remove()
                btn.disabled = !!busy
                btn.classList.toggle('opacity-50', !!busy)
                btn.classList.toggle('cursor-not-allowed', !!busy)
                if (busy && container && container.contains(btn)) {
                    var node = document.createElement('span')
                    node.className = 'reception-status-spinner inline-block w-3 h-3 border-2 border-slate-300 border-t-slate-600 rounded-full animate-spin'
                    btn.appendChild(node)
                }
            })
            Array.prototype.forEach.call(document.querySelectorAll('.reception-queue-status'), function (btn) {
                btn.disabled = !!busy
                btn.classList.toggle('opacity-50', !!busy)
                btn.classList.toggle('cursor-not-allowed', !!busy)
            })
        }

        function updateQueueStatus(queueId, status, successMessage, container, placement) {
            if (window.__updatingQueueStatus) return
            if (!queueId) {
                return
            }

            window.__updatingQueueStatus = true
            setQueueStatusBusy(true, container || null)
            showQueueError('')
            showQueueSuccess('')

            if (typeof apiFetch !== 'function') {
                showQueueError('API client is not available.')
                window.__updatingQueueStatus = false
                setQueueStatusBusy(false)
                return
            }

            var url = "{{ url('/api/queues') }}/" + encodeURIComponent(queueId)

            var statusPayload = {
                status: status,
                // Reason picked from the hover panel; empty lets the API
                // apply the hold/skip default.
                remarks: (typeof window.mhoTakeQueueRemark === 'function') ? window.mhoTakeQueueRemark(queueId, status) : ''
            }
            if (placement) {
                statusPayload.requeue_position = placement.requeue_position
                if (placement.position) statusPayload.position = placement.position
            }

            apiFetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(statusPayload)
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, status: response.status, data: data }
                    }).catch(function () {
                        return { ok: response.ok, status: response.status, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok) {
                        var message = 'Failed to update queue.'
                        if (result.data && result.data.message) {
                            message = result.data.message
                        }
                        showQueueError(message)
                        return
                    }

                    showQueueSuccess(successMessage || 'Queue updated.')
                    refreshFullPage()
                })
                .catch(function () {
                    showQueueError('Network error while updating queue.')
                })
                .finally(function () {
                    window.__updatingQueueStatus = false
                    setQueueStatusBusy(false)
                })
        }

        var callNextButton = document.getElementById('receptionCallNextButton')
        var callNextSpinner = document.getElementById('receptionCallNextSpinner')
        var callNextContent = document.getElementById('receptionCallNextContent')
        function setCallNextSubmitting(state) {
            var disabled = !!state
            if (callNextButton) callNextButton.disabled = disabled
            if (callNextSpinner) callNextSpinner.classList.toggle('hidden', !disabled)
            if (callNextContent) callNextContent.classList.toggle('opacity-0', disabled)
        }
        if (callNextButton) {
            callNextButton.addEventListener('click', function () {
                if (callNextButton.disabled) return
                showQueueError('')
                showQueueSuccess('')

                if (typeof apiFetch !== 'function') {
                    showQueueError('API client is not available.')
                    return
                }

                var selectedDoctorId = callNextDoctorSelect ? String(callNextDoctorSelect.value || '').trim() : ''
                var payload = {}
                if (selectedDoctorId) {
                    payload.doctor_id = parseInt(selectedDoctorId, 10)
                }

                setCallNextSubmitting(true)
                apiFetch("{{ url('/api/queues/call-next') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, status: response.status, data: data }
                        }).catch(function () {
                            return { ok: response.ok, status: response.status, data: null }
                        })
                    })
                    .then(function (result) {
                        if (!result.ok) {
                            var message = 'Failed to call next.'
                            if (result.data && result.data.message) {
                                message = result.data.message
                            }
                            showQueueError(message)
                            return
                        }

                        showQueueSuccess(selectedDoctorId ? 'Next patient for selected doctor is now serving.' : 'Next patient is now serving.')
                        refreshFullPage()
                    })
                    .catch(function () {
                        showQueueError('Network error while calling next.')
                    })
                    .finally(function () {
                        setCallNextSubmitting(false)
                    })
            })
        }

        // ── PATCH B: publicLinkButton handler deleted (the <a target="_blank"> already opens it) ──

        function displayQueueLabel(item) {
            if (item && item.queue_code) return String(item.queue_code)
            if (item && item.queue_number != null) {
                var n = String(item.queue_number)
                while (n.length < 3) n = '0' + n
                return n
            }
            return '---'
        }

        function roomLabel(roomNumber) {
            if (roomNumber == null) return ''
            var label = String(roomNumber).trim()
            if (!label) return ''
            return '[ROOM ' + label + ']'
        }

        function waitLabel(minutes) {
            if (minutes == null) return ''
            var n = parseInt(minutes, 10)
            if (isNaN(n) || n < 1) return ''
            return 'Est. ' + n + 'min - ' + (n + 5) + 'min'
        }

        function buildQueueDisplay(payload) {
            var servingContainer = document.getElementById('queueDisplayNowServing')
            var nextList = document.getElementById('queueDisplayNextList')
            var nextCount = document.getElementById('queueDisplayNextCount')

            var serving = payload && Array.isArray(payload.now_serving) ? payload.now_serving : []
            var next = payload && Array.isArray(payload.next) ? payload.next : []
            var nextItems = next.slice(0, 5)

            if (servingContainer) {
                if (!serving.length) {
                    servingContainer.innerHTML =
                        '<div class="text-[0.85rem] text-green-300 uppercase tracking-[0.3em] mb-3">Now serving</div>' +
                        '<div class="rounded-3xl bg-slate-800/80 border border-slate-600/80 px-6 py-8 text-center text-slate-300">' +
                        'No queue is currently being served.' +
                        '</div>'
                } else {
                    var cards = serving.map(function (item) {
                        var qn = displayQueueLabel(item)
                        var patient = item && item.patient && item.patient.name ? item.patient.name : 'Patient'
                        var doctor = item && item.doctor && item.doctor.name ? item.doctor.name : '-'
                        var room = roomLabel(item && item.room_number != null ? item.room_number : null)

                        return '' +
                            '<div class="rounded-3xl bg-slate-800/80 border border-slate-600/80 px-6 py-6 shadow-[0_0_40px_rgba(8,47,73,0.9)]">' +
                                '<div class="text-[0.9rem] text-slate-300 mb-2">Queue</div>' +
                                '<div class="text-5xl md:text-6xl font-serif font-bold text-white tracking-[0.18em]">' + escapeHtml(qn) + '</div>' +
                                '<div class="mt-4 text-[0.95rem] text-slate-100 font-semibold">' + escapeHtml(patient) + '</div>' +
                                '<div class="mt-1 text-[0.8rem] text-slate-400">' + (room ? (escapeHtml(room) + ' ') : '') + escapeHtml(doctor) + '</div>' +
                            '</div>'
                    }).join('')

                    servingContainer.innerHTML =
                        '<div class="text-[0.85rem] text-green-300 uppercase tracking-[0.3em] mb-3">Now serving</div>' +
                        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' + cards + '</div>'
                }
            }

            if (nextList) {
                if (!nextItems.length) {
                    nextList.innerHTML = '<div class="text-[0.8rem] text-slate-400">No additional queue entries.</div>'
                } else {
                    nextList.innerHTML = nextItems.map(function (q) {
                        var qn = displayQueueLabel(q)
                        var patient = q && q.patient && q.patient.name ? q.patient.name : 'Patient'
                        var doctor = q && q.doctor && q.doctor.name ? q.doctor.name : 'Doctor'
                        var statusName = q && q.status ? String(q.status) : ''
                        var wait = waitLabel(q && q.estimated_wait_minutes != null ? q.estimated_wait_minutes : null)

                        return '' +
                            '<div class="rounded-2xl bg-slate-800/60 border border-slate-600/70 px-4 py-3 flex items-center justify-between gap-4">' +
                                '<div>' +
                                    '<div class="text-[0.75rem] text-slate-400 mb-1">Queue #' + escapeHtml(qn) + '</div>' +
                                    '<div class="text-[0.9rem] text-slate-100 font-semibold">' + escapeHtml(patient) + '</div>' +
                                    '<div class="text-[0.75rem] text-slate-400">' + escapeHtml(doctor) + '</div>' +
                                '</div>' +
                                '<div class="text-right">' +
                                    (wait ? ('<div class="text-[0.72rem] text-slate-400 mb-1">' + escapeHtml(wait) + '</div>') : '') +
                                    (statusName
                                        ? '<div class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-semibold bg-green-500/10 text-green-300 border border-green-500/40">' +
                                            escapeHtml(statusName.toUpperCase()) +
                                          '</div>'
                                        : '') +
                                '</div>' +
                            '</div>'
                    }).join('')
                }
            }

            if (nextCount) {
                nextCount.textContent = nextItems.length + ' shown'
            }
        }

        function fetchQueueSnapshot() {
            if (typeof apiFetch !== 'function') {
                return
            }

            var today = localDateIso()
            var url = "{{ route('queue.display.data') }}" + '?date=' + encodeURIComponent(today)

            apiFetch(url, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, status: response.status, data: data }
                    }).catch(function () {
                        return { ok: response.ok, status: response.status, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        return
                    }
                    buildQueueDisplay(result.data)
                })
                .catch(function () {
                })
        }

        var displayButton = document.getElementById('receptionDisplayQueueButton')
        var overlay = document.getElementById('queueDisplayOverlay')
        var closeButton = document.getElementById('queueDisplayCloseButton')
        var fullscreenButton = document.getElementById('queueDisplayFullscreenButton')

        if (displayButton && overlay) {
            displayButton.addEventListener('click', function () {
                overlay.classList.remove('hidden')
            })
        }

        function closeOverlay() {
            if (!overlay) {
                return
            }
            overlay.classList.add('hidden')
            if (document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen()
            }
        }

        if (closeButton && overlay) {
            closeButton.addEventListener('click', function () {
                closeOverlay()
            })
        }

        if (fullscreenButton && overlay) {
            fullscreenButton.addEventListener('click', function () {
                if (!document.fullscreenElement) {
                    if (overlay.requestFullscreen) {
                        overlay.requestFullscreen()
                    }
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen()
                    }
                }
            })
        }

        if (!window.__receptionQueueKeydownBound2) {
            window.__receptionQueueKeydownBound2 = true
            document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && overlay && !overlay.classList.contains('hidden')) {
                closeOverlay()
            }
            })
        }

        var __refreshPending = false
        function refreshFullPage() {
            if (__refreshPending) return
            __refreshPending = true

            var tbody = document.getElementById('receptionQueueTableBody')
            if (!tbody) { __refreshPending = false; return }

            fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text() })
                .then(function (html) {
                    var parser = new DOMParser()
                    var doc = parser.parseFromString(html, 'text/html')
                    var newTbody = doc.getElementById('receptionQueueTableBody')
                    if (newTbody) {
                        tbody.innerHTML = newTbody.innerHTML
                    }
                    var newMonitor = doc.getElementById('receptionDoctorMonitorContainer')
                    var curMonitor = document.getElementById('receptionDoctorMonitorContainer')
                    if (newMonitor && curMonitor) {
                        curMonitor.outerHTML = newMonitor.outerHTML
                    }
                    rows = Array.prototype.slice.call(document.querySelectorAll('.reception-queue-row'))
                    // ── PATCH C step 3: single render call replaces applyReceptionQueueFilters + initQueuePagination ──
                    renderReceptionQueue(false)
                })
                .catch(function () {
                    window.location.reload()
                })
                .finally(function () {
                    __refreshPending = false
                })
        }

        var queueRefreshBtn = document.getElementById('recQueueRefreshBtn')
        if (queueRefreshBtn) {
            queueRefreshBtn.addEventListener('click', function () {
                var tbody = document.getElementById('receptionQueueTableBody')
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="8" class="py-4 text-center text-[0.78rem] text-slate-400">Loading queue…</td></tr>'
                }
                refreshFullPage()
            })
        }

        function buildQueueRowHtml(qd) {
            var patientName = ''
            if (qd.appointment && qd.appointment.patient) {
                var p = qd.appointment.patient
                patientName = [p.first_name, p.last_name].filter(Boolean).join(' ')
            }
            var doctorName = ''
            if (qd.appointment && qd.appointment.doctor) {
                var d = qd.appointment.doctor
                doctorName = [d.first_name, d.last_name].filter(Boolean).join(' ')
            }
            var queueCode = qd.queue_code || String(qd.queue_number) || ''
            var rawStatus = String(qd.status_name || qd.status || 'waiting').toLowerCase()
            var priority = typeof qd.priority === 'number' ? qd.priority : 0
            var dateKey = ''
            if (qd.created_at) {
                try {
                    var dt = new Date(qd.created_at.replace(' ', 'T'))
                    dateKey = dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                } catch (_) {}
            }
            var badgeColor = 'border-slate-200 bg-slate-50 text-slate-600'
            var statusMap = {
                waiting:    'border-amber-200 bg-amber-50 text-amber-700',
                serving:    'border-emerald-200 bg-emerald-50 text-emerald-700',
                done:       'border-sky-200 bg-sky-50 text-sky-700',
                skipped:    'border-orange-200 bg-orange-50 text-orange-700',
                on_hold:    'border-violet-200 bg-violet-50 text-violet-700',
                cancelled:  'border-red-200 bg-red-50 text-red-700',
                no_show:    'border-red-200 bg-red-50 text-red-700',
                awaiting_payment:  'border-blue-200 bg-blue-50 text-blue-700',
            }
            if (statusMap[rawStatus]) badgeColor = statusMap[rawStatus]
            var statusLabel = rawStatus === 'un_queued' ? 'Unqueue' : rawStatus.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase() })

            var servicesHtml = '<span class="text-[0.7rem] text-slate-400">No service</span>'
            if (qd.appointment && qd.appointment.services && qd.appointment.services.length > 0) {
                var svc = qd.appointment.services
                var primaryLabel = svc[0].service_name || svc[0].name || 'Service'
                if (svc.length === 1) {
                    servicesHtml = '<span class="truncate">' + primaryLabel + '</span>'
                } else {
                    servicesHtml = '<div class="inline-flex items-center gap-1"><span class="truncate">' + primaryLabel + '</span><span class="inline-flex items-center rounded-lg border border-slate-200 px-2 py-0.5 text-[0.65rem] text-slate-600 bg-white">+' + (svc.length - 1) + 'more</span></div>'
                }
            }
            var priorityLabel = ['Low', 'Normal', 'High', 'Urgent'][priority] || 'Normal'

            var tr = document.createElement('tr')
            tr.className = 'reception-queue-row' + (rawStatus === 'un_queued' ? ' bg-slate-100 grayscale opacity-80' : '')
            tr.setAttribute('data-queue-id', qd.queue_id || '')
            tr.setAttribute('data-queue-number', qd.queue_number || '')
            tr.setAttribute('data-queue-code', queueCode)
            tr.setAttribute('data-patient', patientName.toLowerCase())
            tr.setAttribute('data-doctor', doctorName.toLowerCase())
            tr.setAttribute('data-date', dateKey)
            tr.setAttribute('data-status', rawStatus)
            tr.setAttribute('data-priority', priority)
            if (qd.appointment && qd.appointment.appointment_id) tr.setAttribute('data-appointment-id', qd.appointment.appointment_id)
            if (qd.appointment && qd.appointment.doctor && qd.appointment.doctor.user_id) tr.setAttribute('data-doctor-id', qd.appointment.doctor.user_id)
            tr.innerHTML = [
                '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + queueCode + '</td>',
                '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + (patientName || '<span class="text-slate-400">Patient</span>') + '</td>',
                '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (doctorName || '<span class="text-[0.7rem] text-slate-400">Assign doctor</span>') + '</td>',
                '<td class="py-2 pr-4 text-[0.78rem] text-slate-500 max-w-[180px]">' + servicesHtml + '</td>',
                '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + priority + ' - ' + priorityLabel + '</td>',
                '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + dateKey + '</td>',
                '<td class="py-2 pr-4 text-[0.78rem] text-slate-500"><span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.68rem] font-medium border ' + badgeColor + '">' + statusLabel + '</span></td>',
                '<td class="py-2 pr-4 text-[0.78rem] text-right text-slate-500"><div class="inline-flex items-center gap-1.5"><span class="text-[0.7rem] text-slate-400">-</span></div></td>',
            ].join('')
            return tr
        }

        function handleQueueEvent(eventData) {
            refreshFullPage()
        }

        function refreshDoctorMonitor() {
            fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text() })
                .then(function (html) {
                    var parser = new DOMParser()
                    var doc = parser.parseFromString(html, 'text/html')
                    var newMonitor = doc.getElementById('receptionDoctorMonitorContainer')
                    var curMonitor = document.getElementById('receptionDoctorMonitorContainer')
                    if (newMonitor && curMonitor) {
                        curMonitor.outerHTML = newMonitor.outerHTML
                    }
                })
                .catch(function () {})
        }

        function applyQueueCounts(counts) {
            if (!counts) return
            var totalEl = document.getElementById('recTodayQueueCounterValue')
            if (totalEl && typeof counts.consultation_total === 'number') {
                totalEl.textContent = counts.consultation_total
            }
            var badges = document.querySelectorAll('[data-reception-queue-badge]')
            Array.prototype.forEach.call(badges, function (badge) {
                var docId = badge.getAttribute('data-doctor-id')
                var valEl = badge.querySelector('[data-reception-queue-badge-value]')
                if (valEl && counts.by_doctor && docId) {
                    valEl.textContent = counts.by_doctor[docId] || 0
                }
            })
        }

        fetchQueueSnapshot()

        if (window.__spaCacheLoad && typeof refreshFullPage === 'function') {
            refreshFullPage()
        }

        if (typeof window.Echo !== 'undefined' && window.Echo && !window.__echoAttached_receptionQueue) {
            window.__echoAttached_receptionQueue = true
            try {
                window.Echo.private('queue.all')
                    .listen('.queue.updated', function (data) {
                        applyQueueCounts(data && data.counts)
                        refreshFullPage()
                    })
                    .listen('.queue.created', function (data) {
                        applyQueueCounts(data && data.counts)
                        refreshFullPage()
                    })
                    .listen('.queue.deleted', function (data) {
                        applyQueueCounts(data && data.counts)
                        refreshFullPage()
                    })
                console.log('[ReceptionQueue] Echo listeners attached to private queue.all')
            } catch (e) {
                console.error('[ReceptionQueue] Echo subscribe failed:', e)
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

@include('dashviews.partials.queue_remarks')