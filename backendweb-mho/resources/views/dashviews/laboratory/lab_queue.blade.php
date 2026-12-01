@php
    // Laboratory queue: only queue_type = 'laboratory' entries (passed from
    // DashboardController::show() as $labTodayQueue).
    $labQueueItems = collect($labTodayQueue ?? [])
        ->sortBy(function ($queue) {
            $status = strtolower((string) ($queue->status ?? ''));
            $rank = match ($status) {
                'serving' => 0,
                'waiting' => 1,
                'skipped' => 2,
                'on_hold' => 3,
                'un_queued' => 99,
                default => 4,
            };
            $priority = (int) ($queue->priority_level ?? 5);
            $number = (int) ($queue->queue_number ?? 999999);
            return str_pad((string) $rank, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $priority, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
        })
        ->values();

    $labRoleKey = strtolower((string) ($role ?? 'laboratory'));
    $labUserUuid = request()->query('user_uuid');
    $labActiveQueueCount = $labQueueItems
        ->filter(function ($queue) {
            return in_array(strtolower((string) ($queue->status ?? '')), ['waiting', 'serving', 'skipped', 'on_hold'], true);
        })
        ->count();
@endphp

@php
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

    // Only the laboratory services that actually belong to this queue row
    // should be listed as "Requested Service(s)". Each doctor-requested lab
    // queue is scoped to one appointment service (appointment_service_id set),
    // while the grouped direct-lab queue (appointment_service_id null) only
    // contains laboratory services that do not require consultation.
    $labQueueServices = function ($queue) {
        $queueServiceId = (int) ($queue->appointment_service_id ?? 0);
        $allServices = collect(optional($queue->appointment)->services ?? []);

        // Same rule as LabRequestController::ensureDirectLabRequests(): a lab-only visit
        // (no consultation service at all) is enqueued directly even when the lab's
        // requires_consultation flag is true, so those labs must be listed too.
        $hasConsultation = $allServices->contains(function ($service) {
            return strtolower(trim((string) ($service->service_category ?? ''))) === 'consultation';
        });

        return $allServices
            ->filter(function ($service) use ($queueServiceId, $hasConsultation) {
                $isLaboratory = strtolower(trim((string) ($service->service_category ?? ''))) === 'laboratory';
                if (! $isLaboratory) {
                    return false;
                }

                if ($queueServiceId > 0) {
                    return (int) ($service->pivot->id ?? 0) === $queueServiceId;
                }

                return (bool) $service->requires_consultation === false || ! $hasConsultation;
            })
            ->values();
    };

    // Resolve which department the queue's requested services belong to so the
    // Start button can navigate to the matching lab department view.
    $labDeptTarget = function ($queue) use ($labQueueServices) {
        $depts = $labQueueServices($queue)
            ->pluck('service_dept')
            ->filter()
            ->unique()
            ->values();
        foreach ($depts as $d) {
            $dl = strtolower((string) $d);
            if (str_contains($dl, 'x')) {
                return ['xray-records', 'X-Ray'];
            }
            if (str_contains($dl, 'ultra')) {
                return ['ultrasound-records', 'Ultrasound'];
            }
            if (str_contains($dl, 'lab')) {
                return ['laboratory-records', 'Laboratory'];
            }
        }
        return ['laboratory-records', 'Laboratory'];
    };

    $labServiceNames = function ($queue) use ($labQueueServices) {
        return $labQueueServices($queue)
            ->pluck('service_name')
            ->filter()
            ->unique()
            ->implode(', ');
    };

    $servingEntry = collect($labTodayQueue ?? [])->first(fn($q) => strtolower((string) ($q->status ?? '')) === 'serving');
    $onHoldQueueForCards = collect($labTodayQueue ?? [])->filter(fn($q) => strtolower((string) ($q->status ?? '')) === 'on_hold')->values();

    // One-at-a-time rule PER ROOM: X-Ray, Laboratory and Ultrasound each serve one patient at a time.
    // A serving patient's room is read from room_number (e.g. "X-RAY ROOM 2"); if that is empty,
    // it falls back to the department of the requested service.
    $deptFromText = function ($text) {
        $t = strtolower((string) $text);
        if (preg_match('/x[\s-]?ray/', $t)) return 'X-Ray';
        if (str_contains($t, 'ultra')) return 'Ultrasound';
        if (str_contains($t, 'lab')) return 'Laboratory';
        return null;
    };
    $servingByDept = [];
    foreach (collect($labTodayQueue ?? []) as $sq) {
        if (strtolower((string) ($sq->status ?? '')) !== 'serving') {
            continue;
        }
        $roomText = trim(
            (is_scalar($sq->room_number ?? null) ? $sq->room_number : '') . ' ' .
            (is_scalar($sq->room_name ?? null) ? $sq->room_name : '') . ' ' .
            (is_object($sq->room ?? null) ? ($sq->room->name ?? '') : '')
        );
        $sqDept = $deptFromText($roomText) ?? $labDeptTarget($sq)[1];
        $servingByDept[$sqDept] = $sq->queue_code ?? $sq->queue_number;
    }
    $servingDepts = array_keys($servingByDept);
    $allDeptsBusy = count(array_intersect(['X-Ray', 'Laboratory', 'Ultrasound'], $servingDepts)) === 3;
@endphp

<div class="flex flex-col flex-1 min-h-0 gap-4">
    {{-- ══════ Serving + On Hold display cards ══════ --}}
    <div class="grid flex-shrink-0 grid-cols-1 gap-4 md:grid-cols-2">
        {{-- Currently Serving --}}
        <div id="labQueueServingCard" class="bg-white border border-line rounded-2xl shadow-xl overflow-hidden h-[11rem] flex flex-col">
        <div class="flex-shrink-0 px-5 py-4 border-b border-line bg-gradient-to-r from-blue-50/60 to-white">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex items-center justify-center w-8 h-8 text-blue-600 border border-blue-100 rounded-xl bg-blue-50">
                        <x-lucide-user-check class="w-4 h-4" />
                    </div>
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-slate-800">Currently Serving</h2>
                        <p class="text-[0.7rem] text-slate-500 mt-0.5">Laboratory patient being attended</p>
                    </div>
                </div>
                <span id="labQueueCountBadge" class="inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-[0.68rem] font-semibold text-green-700">
                    <x-lucide-users class="w-[13px] h-[13px]" />
                    Patients In Queue:
                    <span id="labQueueCountValue" class="min-w-[1.2rem] text-center">{{ $labActiveQueueCount }}</span>
                </span>
            </div>
        </div>
        <div class="flex-1 overflow-y-auto scrollbar-thin scrollbar-thumb-slate-200 scrollbar-track-slate-50">
            @if ($servingEntry)
                @php
                    $patientName = $formatUserName(optional(optional($servingEntry->appointment)->patient));
                    $timeKey = optional($servingEntry->queue_datetime)->format('H:i') ?? '-';
                @endphp
                <div class="flex flex-col items-center justify-center h-full px-5 py-6">
                    <span class="inline-flex items-center gap-1.5 text-2xl font-bold text-slate-800">
                        <x-lucide-hash class="w-5 h-5 text-slate-400" />
                        {{ $servingEntry->queue_code }}
                    </span>
                    <span class="mt-1 text-[0.9rem] text-slate-600 font-medium">{{ $patientName }}</span>
                    <span class="mt-1 text-xs text-slate-400">{{ $timeKey }}</span>
                </div>
            @else
                <div class="flex flex-col items-center justify-center h-full px-4 text-center">
                    <div class="flex items-center justify-center w-10 h-10 mb-2 border border-blue-100 rounded-full bg-blue-50">
                        <x-lucide-user-check class="w-5 h-5 text-blue-300" />
                    </div>
                    <p class="text-[0.78rem] font-medium text-slate-500">No one being served</p>
                    <p class="text-[0.68rem] text-slate-400 mt-0.5">No laboratory queue is in progress</p>
                </div>
            @endif
        </div>
        </div>

        {{-- On Hold (display only, no action buttons) --}}
        <div id="labQueueOnHoldCard" class="bg-white border border-line rounded-2xl shadow-xl overflow-hidden h-[11rem] flex flex-col">
            <div class="flex-shrink-0 px-5 py-4 border-b border-line bg-gradient-to-r from-purple-50/60 to-white">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex items-center justify-center w-8 h-8 text-purple-600 border border-purple-100 rounded-xl bg-purple-50">
                            <x-lucide-pause class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-semibold tracking-tight text-slate-800">On Hold</h2>
                            <p class="text-[0.7rem] text-slate-500 mt-0.5">Laboratory patients currently on hold</p>
                        </div>
                    </div>
                    @if (count($onHoldQueueForCards))
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-purple-50 border border-purple-100 text-purple-700 text-[0.7rem] font-semibold">
                            {{ count($onHoldQueueForCards) }} {{ Str::plural('patient', count($onHoldQueueForCards)) }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="flex-1 overflow-y-auto scrollbar-thin scrollbar-thumb-slate-200 scrollbar-track-slate-50">
                @if (count($onHoldQueueForCards))
                    <div class="divide-y divide-line">
                        @foreach ($onHoldQueueForCards as $queue)
                            @php
                                $patientName = $formatUserName(optional(optional($queue->appointment)->patient));
                                $timeKey = mho_time($queue->queue_datetime);
                            @endphp
                            <div class="px-5 py-3.5 hover:bg-slate-50/50 transition-all duration-150">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center min-w-0 gap-2">
                                        <span class="inline-flex items-center gap-1.5 text-[0.75rem] font-semibold text-slate-700">
                                            <x-lucide-hash class="w-3 h-3 text-slate-400" />
                                            {{ $queue->queue_code }}
                                        </span>
                                        <span class="text-[0.72rem] text-slate-600 truncate">{{ $patientName }}</span>
                                    </div>
                                    <span class="text-[0.65rem] text-slate-400 flex-shrink-0">{{ $timeKey }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="flex flex-col items-center justify-center h-full px-4 text-center">
                        <div class="flex items-center justify-center w-10 h-10 mb-2 border border-purple-100 rounded-full bg-purple-50">
                            <x-lucide-pause class="w-5 h-5 text-purple-300" />
                        </div>
                        <p class="text-[0.78rem] font-medium text-slate-500">No laboratory patients on hold</p>
                        <p class="text-[0.68rem] text-slate-400 mt-0.5">On hold queue is empty</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-[18px] p-5 shadow-[0_2px_10px_rgba(15,23,42,0.04)] flex flex-col flex-1 min-h-0">
        <div class="flex flex-col flex-shrink-0 gap-2 mb-3 md:flex-row md:items-end">
            <div class="w-full md:w-40">
                <label for="lab_queue_status_filter" class="block text-[0.7rem] text-slate-600 mb-1">Filter by status</label>
                <select id="lab_queue_status_filter" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                    <option value="">All statuses</option>
                    <option value="waiting">Waiting</option>
                    <option value="serving">Serving</option>
                    <option value="skipped">Skipped</option>
                    <option value="on_hold">On hold</option>
                    <option value="un_queued">Unqueue</option>
                    <option value="awaiting_payment">Awaiting payment</option>
                    <option value="done">Done</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="no_show">No show</option>
                </select>
            </div>
            <div class="flex-1">
                <label for="lab_queue_search" class="block text-[0.7rem] text-slate-600 mb-1">Search queue</label>
                <input id="lab_queue_search" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Queue number or patient">
            </div>
            <div class="w-full md:w-auto">
                <label class="block text-[0.7rem] text-slate-600 mb-1">&nbsp;</label>
                <button type="button" id="labQueueRefreshBtn" class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 rounded-lg border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700 hover:bg-orange-100">
                    <x-lucide-refresh-cw class="w-[14px] h-[14px]" />
                    Refresh
                </button>
            </div>
            <div class="w-full md:w-auto">
                <label class="block text-[0.7rem] text-slate-600 mb-1">&nbsp;</label>
                <a href="{{ route('queue.display', ['queue_type' => 'laboratory', 'date' => now()->toDateString()]) }}" target="_blank" id="labQueuePublicLinkButton" class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 transition-colors">
                    <x-lucide-link class="w-[14px] h-[14px]" />
                    Public View
                </a>
            </div>
            <div class="w-full md:w-auto">
                <label class="block text-[0.7rem] text-slate-600 mb-1">&nbsp;</label>
                <button type="button" id="labQueueCallNextBtn"
                    data-all-busy="{{ $allDeptsBusy ? '1' : '0' }}"
                    @if ($allDeptsBusy) disabled title="All rooms are busy" @endif
                    class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-60 disabled:cursor-not-allowed transition-colors">
                    <x-lucide-user-check class="w-[14px] h-[14px]" />
                    Call Next
                </button>
            </div>
        </div>

        <div class="flex-1 min-h-0 overflow-x-auto overflow-y-auto scrollbar-thin scrollbar-thumb-slate-200 scrollbar-track-slate-50">
            <table class="min-w-full text-xs text-left text-slate-600">
                <thead>
                    <tr class="border-b border-slate-300 text-[0.68rem] uppercase tracking-widest text-slate-400">
                        <th class="py-2 pr-4 font-semibold">Queue #</th>
                        <th class="py-2 pr-4 font-semibold">Patient</th>
                        <th class="py-2 pr-4 font-semibold">Date</th>
                        <th class="py-2 pr-4 font-semibold">Time</th>
                        <th class="py-2 pr-4 font-semibold">Status</th>
                        <th class="py-2 pr-4 font-semibold">Requested Service(s)</th>
                        <th class="py-2 pr-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="labQueueTbody">
                    @forelse ($labQueueItems as $queue)
                        @php
                            $patientName = $formatUserName(optional(optional($queue->appointment)->patient));
                            $statusName = strtolower((string) ($queue->status ?? ''));
                            $statusDisplayName = $statusName === 'un_queued' ? 'Unqueue' : ucfirst(str_replace('_', ' ', $statusName));
                            $queueId = $queue->queue_id ?? null;
                            $dateKey = optional($queue->queue_datetime)->format('Y-m-d') ?? '';
                            $timeKey = mho_time($queue->queue_datetime);
                            $dateTimeKey = optional($queue->queue_datetime)->format('Y-m-d H:i:s') ?? '';
                            [$sectionTarget, $deptLabel] = $labDeptTarget($queue);
                            $serviceNames = $labServiceNames($queue);
                            $serveBlocked = $statusName !== 'serving' && in_array($deptLabel, $servingDepts, true);
                            $startUrl = route('dashboard', ['role' => $labRoleKey, 'section' => $sectionTarget]);
                            if ($labUserUuid) {
                                $startUrl .= (str_contains($startUrl, '?') ? '&' : '?') . 'user_uuid=' . urlencode($labUserUuid);
                            }
                            $statusBadgeColor = match($statusName) {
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
                            $statusDropdownColor = match($statusName) {
                                'waiting' => 'text-orange-700 border-orange-300 bg-orange-50',
                                'serving' => 'text-blue-700 border-blue-300 bg-blue-50',
                                'awaiting_payment' => 'text-blue-700 border-blue-300 bg-blue-50',
                                'skipped' => 'text-orange-700 border-orange-300 bg-orange-50',
                                'on_hold' => 'text-purple-700 border-purple-300 bg-purple-50',
                                default => 'text-slate-700 border-slate-200 bg-white',
                            };
                        @endphp
                        <tr class="border-b border-slate-300 last:border-0 lab-queue-row {{ $statusName === 'un_queued' ? 'bg-slate-100 grayscale opacity-80' : '' }}"
                            data-queue-id="{{ $queueId }}"
                            data-queue-number="{{ $queue->queue_number }}"
                            data-queue-code="{{ $queue->queue_code }}"
                            data-patient="{{ strtolower($patientName) }}"
                            data-status="{{ $statusName }}"
                            data-serve-blocked="{{ $serveBlocked ? '1' : '0' }}"
                            data-datetime="{{ $dateTimeKey }}">
                            <td class="py-2 pr-4 text-[0.78rem] text-slate-500">{{ $queue->queue_code ?? $queue->queue_number }}</td>
                            <td class="py-2 pr-4 text-[0.78rem] text-slate-700">
                                @if ($patientName)
                                    {{ $patientName }}
                                @else
                                    <span class="text-slate-400">Patient</span>
                                @endif
                            </td>
                            <td class="py-2 pr-4 text-[0.78rem] text-slate-500">{{ $dateKey ?: '-' }}</td>
                            <td class="py-2 pr-4 text-[0.78rem] text-slate-500">{{ $timeKey ?: '-' }}</td>
                            <td class="py-2 pr-4 text-[0.78rem] text-slate-500">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.68rem] font-medium border {{ $statusBadgeColor }}">
                                    {{ $statusName === 'un_queued' ? 'Unqueue' : ucfirst(str_replace('_', ' ', $statusName ?: 'unknown')) }}
                                </span>
                            </td>
                            <td class="py-2 pr-4 text-[0.78rem] text-slate-600">
                                @if ($serviceNames)
                                    <div class="flex items-center gap-2">
                                        <span class="truncate max-w-[180px]">{{ $serviceNames }}</span>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.62rem] font-semibold border border-slate-200 bg-slate-50 text-slate-500 flex-shrink-0">
                                            {{ $deptLabel }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-2 pr-4 text-right">
                                @if (! $queueId || in_array($statusName, ['done', 'cancelled', 'no_show'], true))
                                    <span class="text-[0.7rem] text-slate-400">-</span>
                                @else
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <div class="relative reception-status-dropdown-container">
                                            <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-[0.7rem] hover:bg-slate-50 reception-status-dropdown-trigger {{ $statusDropdownColor }}">
                                                <span class="font-medium">{{ $statusDisplayName }}</span>
                                                <x-lucide-chevron-down class="w-[14px] h-[14px] text-slate-400" />
                                            </button>
                                            <div class="hidden absolute right-0 top-full mt-1 w-[140px] rounded-lg border border-slate-200 bg-white shadow-lg z-50 reception-status-dropdown-menu">
                                                <div class="py-1">
                                                    @if ($statusName === 'un_queued')
                                                        <button type="button" class="w-full text-left px-3 py-1.5 text-[0.72rem] text-green-700 hover:bg-green-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="waiting" data-requeue-position="1">
                                                            <x-lucide-undo-2 class="w-[14px] h-[14px] text-green-600" />
                                                            Queue patient
                                                        </button>
                                                    @else
                                                    @if ($statusName !== 'serving')
                                                        @if ($serveBlocked)
                                                            <button type="button" disabled class="w-full text-left px-3 py-1.5 text-[0.72rem] text-slate-400 cursor-not-allowed flex items-center gap-2" title="{{ $deptLabel }} room is busy (serving {{ $servingByDept[$deptLabel] ?? '' }}). Finish the current patient first.">
                                                                <x-lucide-play class="w-[14px] h-[14px] text-slate-300" />
                                                                Serve
                                                            </button>
                                                        @else
                                                            <button type="button" class="w-full text-left px-3 py-1.5 text-[0.72rem] text-slate-700 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="serving" title="Serve or resume this patient">
                                                                <x-lucide-play class="w-[14px] h-[14px] text-emerald-500" />
                                                                Serve
                                                            </button>
                                                        @endif
                                                    @endif
                                                    @if ($statusName !== 'skipped')
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-[0.72rem] text-slate-700 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="skipped" title="Skip this patient for now">
                                                        <x-lucide-skip-forward class="w-[14px] h-[14px] text-orange-500" />
                                                        Skipped
                                                    </button>
                                                    @endif
                                                    @if ($statusName !== 'on_hold')
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-[0.72rem] text-slate-700 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="on_hold" title="Put this patient on hold">
                                                        <x-lucide-pause class="w-[14px] h-[14px] text-purple-500" />
                                                        On hold
                                                    </button>
                                                    @endif
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-[0.72rem] text-slate-600 hover:bg-slate-50 reception-queue-status flex items-center gap-2" data-queue-id="{{ $queueId }}" data-status="un_queued">
                                                        <x-lucide-eye-off class="w-[14px] h-[14px] text-slate-500" />
                                                        Unqueue
                                                    </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        @if ($serveBlocked)
                                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-200 px-3 py-1.5 text-[0.7rem] font-semibold text-slate-400 cursor-not-allowed" title="{{ $deptLabel }} room is busy (serving {{ $servingByDept[$deptLabel] ?? '' }}). Finish the current patient first.">
                                                <x-lucide-play class="w-[14px] h-[14px]" />
                                                Start
                                            </span>
                                        @else
                                            <a href="{{ $startUrl }}"
                                               data-spa-nav="1"
                                               class="lab-queue-start inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-[0.7rem] font-semibold text-white hover:bg-green-700 transition-colors"
                                               title="Open the {{ $deptLabel }} department view"
                                               onclick="var m=document.getElementById('labQueueModal');if(m){m.classList.add('hidden');m.classList.remove('flex');}">
                                                <x-lucide-play class="w-[14px] h-[14px]" />
                                                Start
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center gap-2.5">
                                    <div class="flex items-center justify-center rounded-full w-11 h-11 bg-slate-100 text-slate-300">
                                        <x-lucide-inbox class="w-5 h-5" />
                                    </div>
                                    <span class="text-sm font-medium text-slate-400">No laboratory queue entries today.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
            var searchInput = document.getElementById('lab_queue_search')
            var statusFilter = document.getElementById('lab_queue_status_filter')
            var tbody = document.getElementById('labQueueTbody')
            var refreshBtn = document.getElementById('labQueueRefreshBtn')
            var rows = Array.prototype.slice.call(document.querySelectorAll('.lab-queue-row'))

            // ── One-at-a-time rule (per room) ─────────────────────────────
            var callNextBtn = document.getElementById('labQueueCallNextBtn')
            var callNextBusy = false
            var labAllBusy = @json($allDeptsBusy)

            function applyCallNextState() {
                if (!callNextBtn) return
                callNextBtn.disabled = callNextBusy || labAllBusy
                callNextBtn.title = labAllBusy ? 'All rooms are busy' : ''
            }

            function applyLabQueueFilters() {
                var query = searchInput ? String(searchInput.value || '').toLowerCase().trim() : ''
                var selectedStatus = statusFilter ? String(statusFilter.value || '').toLowerCase() : ''

                rows.forEach(function (row) {
                    var number = ((row.getAttribute('data-queue-code') || '') + ' ' + (row.getAttribute('data-queue-number') || '')).trim()
                    var patient = row.getAttribute('data-patient') || ''
                    var matches = !selectedStatus || String(row.getAttribute('data-status') || '').toLowerCase() === selectedStatus

                    if (query) {
                        matches = matches && (('#' + number).indexOf(query) !== -1 || patient.indexOf(query) !== -1)
                    }

                    row.style.display = matches ? '' : 'none'
                })
            }

            function refreshTableFromServer(silent) {
                if (!tbody) return
                if (!silent) {
                    tbody.innerHTML = '<tr><td colspan="999" class="py-4 text-center text-[0.78rem] text-slate-400">Loading…</td></tr>'
                }
                var url = window.location.href
                fetch(url)
                    .then(function (r) { return r.text() })
                    .then(function (html) {
                        var parser = new DOMParser()
                        var doc = parser.parseFromString(html, 'text/html')
                        var freshBody = doc.getElementById(tbody.id)
                        if (freshBody) {
                            tbody.innerHTML = freshBody.innerHTML
                        }
                        var servingCard = document.getElementById('labQueueServingCard')
                        if (servingCard) {
                            var freshServing = doc.getElementById('labQueueServingCard')
                            if (freshServing) servingCard.outerHTML = freshServing.outerHTML
                        }
                        var onHoldCard = document.getElementById('labQueueOnHoldCard')
                        if (onHoldCard) {
                            var freshOnHold = doc.getElementById('labQueueOnHoldCard')
                            if (freshOnHold) onHoldCard.outerHTML = freshOnHold.outerHTML
                        }
                        rows = Array.prototype.slice.call(document.querySelectorAll('.lab-queue-row'))

                        // Call Next lives outside the table, so sync its state from the fresh HTML
                        var freshCallNext = doc.getElementById('labQueueCallNextBtn')
                        if (freshCallNext) {
                            labAllBusy = freshCallNext.getAttribute('data-all-busy') === '1'
                            if (callNextBtn) callNextBtn.setAttribute('data-all-busy', labAllBusy ? '1' : '0')
                            applyCallNextState()
                        }

                        applyLabQueueFilters()
                    })
                    .catch(function () {
                        if (!silent) {
                            tbody.innerHTML = '<tr><td colspan="999" class="py-4 text-center text-[0.78rem] text-slate-400 text-red-500">Refresh failed.</td></tr>'
                        }
                    })
            }

            if (searchInput) {
                searchInput.addEventListener('input', applyLabQueueFilters)
            }
            if (statusFilter) {
                statusFilter.addEventListener('change', applyLabQueueFilters)
            }
            if (refreshBtn) {
                refreshBtn.addEventListener('click', function () { refreshTableFromServer(false) })
            }

            // ── Laboratory queue actions ──────────────────────────────────
            function labToast(message, type) {
                if (typeof showToast === 'function') showToast(message, type || 'success')
            }

            function setCallNextBusy(busy) {
                callNextBusy = busy
                applyCallNextState()
            }

            function labUpdateQueueStatus(queueId, status, successMessage, placement) {
                if (status === 'serving') {
                    var targetRow = document.querySelector('.lab-queue-row[data-queue-id="' + queueId + '"]')
                    if (targetRow && targetRow.getAttribute('data-serve-blocked') === '1') {
                        labToast('Naay gina-serve pa sa room. Tapusa una ang current patient.', 'error')
                        return
                    }
                }
                if (!queueId || typeof apiFetch !== 'function') {
                    labToast('API client is not available.', 'error')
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
                    headers: { 'Content-Type': 'application/json' },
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
                            if (result.data && result.data.message) message = result.data.message
                            labToast(message, 'error')
                            return
                        }
                        labToast(successMessage || 'Queue updated.')
                        refreshTableFromServer(true)
                    })
                    .catch(function () {
                        labToast('Network error while updating queue.', 'error')
                    })
            }

            if (callNextBtn) {
                callNextBtn.addEventListener('click', function () {
                    if (callNextBusy || labAllBusy || typeof apiFetch !== 'function') return
                    setCallNextBusy(true)
                    apiFetch("{{ url('/api/queues/call-next') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ queue_type: 'laboratory' })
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
                                if (result.data && result.data.message) message = result.data.message
                                labToast(message, 'error')
                                return
                            }
                            labToast('Next laboratory patient is now being served.')
                            refreshTableFromServer(true)
                        })
                        .catch(function () {
                            labToast('Network error while calling next.', 'error')
                        })
                        .finally(function () {
                            setCallNextBusy(false)
                        })
                })
            }

            // Event delegation: status dropdown toggle + status option clicks
            // Shared handler name across queue pages so SPA navigation never leaves
            // duplicate document listeners behind (which would double-toggle menus).
            if (window.__queueStatusDocClick) {
                document.removeEventListener('click', window.__queueStatusDocClick)
            }
            if (window.__labQueueDocClick) {
                document.removeEventListener('click', window.__labQueueDocClick)
            }
            if (window.__doctorQueueDocClick) {
                document.removeEventListener('click', window.__doctorQueueDocClick)
            }
            if (window.__receptionQueueDocClick) {
                document.removeEventListener('click', window.__receptionQueueDocClick)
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
                    var statusMenu = statusBtn.closest('.reception-status-dropdown-menu')
                    if (statusMenu && window.mhoQueueDropdown) window.mhoQueueDropdown.close(statusMenu)
                    if (statusBtn.getAttribute('data-requeue-position') === '1') {
                        if (typeof window.mhoOpenQueuePositionModal !== 'function') {
                            labToast('Queue position dialog is not available.', 'error')
                            return
                        }
                        window.mhoOpenQueuePositionModal(function (placement) {
                            labUpdateQueueStatus(queueId, status, 'Patient added back to the queue.', placement)
                        })
                    } else {
                        labUpdateQueueStatus(queueId, status, 'Queue status updated to ' + (status === 'un_queued' ? 'Unqueue' : String(status).replace(/_/g, ' ')) + '.')
                    }
                    return
                }
                if (window.mhoQueueDropdown) window.mhoQueueDropdown.closeAll()
            }
            document.addEventListener('click', window.__queueStatusDocClick)

            var publicLinkButton = document.getElementById('labQueuePublicLinkButton')
            if (publicLinkButton) {
                publicLinkButton.addEventListener('click', function (e) {
                    e.preventDefault()
                    var link = "{{ route('queue.display', ['queue_type' => 'laboratory', 'date' => now()->toDateString()]) }}"
                    try {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(link)
                        }
                    } catch (_) {
                    }
                    try {
                        window.open(link, '_blank', 'noopener')
                    } catch (_) {
                        window.location.href = link
                    }
                })
            }

            applyLabQueueFilters()
            applyCallNextState()

            // Realtime laboratory queue counter + refresh via Reverb
            function applyLabQueueCount(counts) {
                if (!counts) return
                var valEl = document.getElementById('labQueueCountValue')
                if (valEl && typeof counts.laboratory_total === 'number') {
                    valEl.textContent = counts.laboratory_total
                }
            }

            if (typeof window.Echo !== 'undefined' && window.Echo && !window.__labQueueEchoAttached) {
                window.__labQueueEchoAttached = true
                try {
                    window.Echo.private('queue.all')
                        .listen('.queue.updated', function (data) {
                            applyLabQueueCount(data && data.counts)
                            refreshTableFromServer(true)
                        })
                    console.log('[LabQueue] Echo listener attached to private queue.all')
                } catch (e) {
                    console.error('[LabQueue] Echo subscribe failed:', e)
                }
            }

            // Lightweight auto-refresh while the modal is open (no Echo auth needed).
            if (!window.__labQueuePollInterval) {
                window.__labQueuePollInterval = setInterval(function () {
                    var modal = document.getElementById('labQueueModal')
                    if (modal && !modal.classList.contains('hidden')) {
                        refreshTableFromServer(true)
                    }
                }, 30000)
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