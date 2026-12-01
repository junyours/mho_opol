@php
    $metrics = $receptionMetrics ?? [];
    $sectionKey = $section ?? 'overview';
    $sectionTitles = [
        'queue-management' => 'Queue Management',
        'register-patient' => 'Register Patient',
        'book-appointment' => 'Book Appointment',
        'walk-ins' => 'Walk-ins',
        'record-payment' => 'Record Payment',
        'treasury' => 'Treasury',
        'verification-oversight' => 'Verification Approvals',
        'settings-reception' => 'Settings',
    ];

    $newRegistrationsToday = (int) ($metrics['newRegistrationsToday'] ?? 0);
    $appointmentsToday = (int) ($metrics['appointmentsToday'] ?? 0);
    $walkInsToday = (int) ($metrics['walkInsToday'] ?? 0);
    $pendingQueueRequests = (int) ($metrics['pendingQueueRequests'] ?? 0);
    $waitingInQueue = (int) ($metrics['waitingCount'] ?? 0);
    $currentQueueCount = (int) ($metrics['currentQueueCount'] ?? 0);
    $transactionsToday = (float) ($metrics['transactionsToday'] ?? 0);
    $activeCallNextDoctors = collect($receptionDoctorSlots ?? [])
        ->map(function ($slot) {
            $doctor = optional($slot)->doctor;
            return (object) [
                'doctor_id' => (int) ($slot->doctor_id ?? 0),
                'doctor_name' => (string) (
                    optional(optional($doctor)->personalInformation)->full_name
                    ?? $slot->doctor_name
                    ?? 'Doctor'
                ),
                'doctor_designation' => (string) (
                    optional($doctor)->designation
                    ?? $slot->doctor_designation
                    ?? ''
                ),
                'slot_start' => $slot->start_time ?? null,
                'slot_end' => $slot->end_time ?? null,
            ];
        })
        ->filter(function ($slot) {
            return $slot->doctor_id > 0;
        })
        ->values();

    // Same tokens as the admin dashboard so every page reads as one system.
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $navCard  = $cardBase . ' reception-nav-card cursor-pointer transition-all hover:border-green-300 hover:shadow-[0_8px_24px_rgba(22,163,74,0.10)] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $pillBtn  = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $linkBtn  = 'inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $kpiChip  = 'w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand';
    $kpiNum   = 'mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums';
    $thBase   = 'py-2.5 px-3 font-semibold whitespace-nowrap';

    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
@endphp

<div class="space-y-5">
    @if ($sectionKey === 'overview')
        {{-- The overview is the dashboard root, so the breadcrumb is just the page
             name - the same header the admin dashboard uses. --}}
        <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
            <span class="truncate font-semibold text-ink" aria-current="page">Dashboard</span>
        </nav>

        {{-- ── Greeting ── --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-[1.65rem] leading-tight font-bold tracking-tight text-slate-900 mb-1">{{ $greeting }}, Receptionist</h1>
                <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}. Here is how the front desk is doing today.</p>
            </div>
            <button type="button" id="receptionOverviewRefresh" class="{{ $pillBtn }} self-start sm:self-auto" aria-label="Refresh dashboard">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>

        {{-- ── Front desk shortcuts (each card opens the matching page), in the order
             the desk works them: register, see who is waiting, book, walk-ins. ── --}}
        <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['id' => 'recMetricNewRegistrations', 'label' => 'Newly registered patients', 'hint' => 'Open registration',  'icon' => 'lucide-user-plus',      'section' => 'register-patient'],
                ['id' => 'recMetricWaiting',          'label' => 'Patients waiting in queue', 'hint' => 'Open queue',         'icon' => 'lucide-clock',          'section' => 'queue-management'],
                ['id' => 'recMetricAppointments',     'label' => 'Appointments booked',       'hint' => 'Open booking',       'icon' => 'lucide-calendar-check', 'section' => 'book-appointment'],
                ['id' => 'recMetricWalkIns',          'label' => 'Walk-in patients',          'hint' => 'Open walk-ins',      'icon' => 'lucide-door-open',      'section' => 'walk-ins'],
            ] as $m)
                <div class="{{ $navCard }} p-5" role="button" tabindex="0"
                     aria-label="{{ $m['label'] }}. {{ $m['hint'] }}"
                     data-nav-url="{{ route('dashboard', ['role' => 'receptionist', 'section' => $m['section']]) }}">
                    <div class="flex items-center gap-2.5">
                        <span class="{{ $kpiChip }}"><x-dynamic-component :component="$m['icon']" class="w-[18px] h-[18px]" /></span>
                        <span class="text-[0.82rem] font-medium text-mute">{{ $m['label'] }}</span>
                    </div>
                    <div id="{{ $m['id'] }}" class="{{ $kpiNum }}"><span class="skeleton h-8 w-16"></span></div>
                    <div class="mt-3 inline-flex items-center gap-1 text-[0.72rem] font-medium text-green-700">{{ $m['hint'] }}<x-lucide-arrow-up-right class="w-[13px] h-[13px]" /></div>
                </div>
            @endforeach
        </div>

        {{-- The money card gets a row of its own: the headline is cash actually
             received. A waived discount is never income, so it is reported on its
             own line instead of being folded into that figure. --}}
        <div class="{{ $navCard }} p-5" role="button" tabindex="0"
             aria-label="Money received today. Open payments"
             data-nav-url="{{ route('dashboard', ['role' => 'receptionist', 'section' => 'record-payment']) }}">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <span class="{{ $kpiChip }}"><x-lucide-coins class="w-[18px] h-[18px]" /></span>
                        <span class="text-[0.82rem] font-medium text-mute">Money received today</span>
                    </div>
                    <div class="mt-4 text-[2.2rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums" id="recMetricTransactions"><span class="skeleton h-9 w-32"></span></div>
                </div>
                <div class="grid grid-cols-2 gap-6 sm:gap-8">
                    <div class="min-w-0">
                        <div class="text-[0.72rem] text-slate-500">Discounted</div>
                        <div id="recMetricDiscount" class="text-[0.95rem] font-semibold text-amber-700 tabular-nums">₱0.00</div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[0.72rem] text-slate-500">Billed</div>
                        <div id="recMetricGross" class="text-[0.95rem] font-semibold text-slate-700 tabular-nums">₱0.00</div>
                    </div>
                </div>
            </div>
            <div class="mt-3 inline-flex items-center gap-1 text-[0.72rem] font-medium text-green-700">Open payments<x-lucide-arrow-up-right class="w-[13px] h-[13px]" /></div>
        </div>

        {{-- ── Work area: each card stands on its own with a full gap between them ── --}}
        <div class="grid gap-5 grid-cols-1 lg:grid-cols-[1.6fr_1fr] items-stretch">

            {{-- Today's transactions --}}
            <div class="{{ $cardBase }} overflow-hidden flex flex-col min-w-0">
                <div class="flex items-start justify-between gap-3 px-4 sm:px-5 py-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="{{ $kpiChip }}"><x-lucide-receipt class="w-[18px] h-[18px]" /></span>
                        <div class="min-w-0">
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Today's transactions</h2>
                            <p class="text-xs text-slate-500">Completed payments today</p>
                        </div>
                    </div>
                    <button type="button" class="{{ $linkBtn }}" data-nav-url="{{ route('dashboard', ['role' => 'receptionist', 'section' => 'record-payment']) }}">Open payments</button>
                </div>
                <div class="px-3 sm:px-4 flex-1 min-h-[26rem] max-h-[40rem] overflow-auto scrollbar-hidden">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead>
                            <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                                <th class="{{ $thBase }} rounded-l-lg">Time</th>
                                <th class="{{ $thBase }}">Patient</th>
                                <th class="{{ $thBase }} hidden md:table-cell">Type</th>
                                <th class="{{ $thBase }} hidden xl:table-cell">Discount</th>
                                <th class="{{ $thBase }} text-right">Net</th>
                                <th class="{{ $thBase }}">Status</th>
                                <th class="{{ $thBase }} hidden lg:table-cell rounded-r-lg">Processed by</th>
                            </tr>
                        </thead>
                        <tbody id="receptionTodaysTransactionsTableBody">
                            @for ($i = 0; $i < 8; $i++)
                            <tr class="border-b border-line">
                                <td class="py-3 px-3"><span class="skeleton h-3 w-12"></span></td>
                                <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-28"></span></div></td>
                                <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-5 w-16 rounded-full"></span></td>
                                <td class="py-3 px-3 hidden xl:table-cell"><span class="skeleton h-3 w-20"></span></td>
                                <td class="py-3 px-3"><span class="skeleton h-3 w-16 ml-auto"></span></td>
                                <td class="py-3 px-3"><span class="skeleton h-5 w-14 rounded-full"></span></td>
                                <td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>
                            </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
                <div id="receptionTransactionsPagination" class="flex items-center justify-end gap-1.5 flex-wrap px-4 sm:px-5 py-3.5 border-t border-line shrink-0"></div>
            </div>

            {{-- Queue + upcoming appointments: two separate cards, a full gap apart --}}
            <div class="flex flex-col gap-5 min-w-0">

                {{-- Queue list --}}
                <div class="{{ $cardBase }} overflow-hidden flex flex-col">
                    <div class="flex items-start justify-between gap-3 px-4 sm:px-5 py-4">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="{{ $kpiChip }}"><x-lucide-list class="w-[18px] h-[18px]" /></span>
                            <div class="min-w-0">
                                <h2 class="text-[0.95rem] font-semibold text-slate-900">Queue list</h2>
                                <p id="receptionNextQueueMeta" class="text-xs text-slate-500 truncate">Today's patient flow</p>
                            </div>
                        </div>
                        <button type="button" class="{{ $linkBtn }}" data-nav-url="{{ route('dashboard', ['role' => 'receptionist', 'section' => 'queue-management']) }}">Open queue</button>
                    </div>

                    {{-- Controls get their own row so the doctor name is never squeezed --}}
                    <div class="px-4 sm:px-5 pb-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                        <select id="receptionNextQueueDoctorSelect" aria-label="Doctor to call the next patient for" class="flex-1 min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                            <option value="">Auto (any active doctor)</option>
                        </select>
                        <button type="button" id="receptionNextQueueNextBtn" class="shrink-0 inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-white text-[0.8rem] font-semibold whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:pointer-events-none">
                            <span id="receptionNextQueueNextSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                            <x-lucide-megaphone class="w-[15px] h-[15px]" />
                            <span id="receptionNextQueueNextLabel">Call next</span>
                        </button>
                    </div>

                    <div id="receptionNextQueueInlineMessage" class="hidden mx-4 sm:mx-5 mb-3 rounded-xl border px-3 py-2 text-[0.75rem]"></div>

                    <div class="px-4 sm:px-5 pb-4 max-h-[20rem] overflow-y-auto scrollbar-hidden">
                        <ul id="receptionNextQueue" class="space-y-1">
                            <li class="text-center text-[0.78rem] text-slate-400 py-6">No patients in queue</li>
                        </ul>
                    </div>
                </div>

                {{-- Upcoming appointments --}}
                <div class="{{ $cardBase }} overflow-hidden flex flex-col">
                    <div class="flex items-start justify-between gap-3 px-4 sm:px-5 py-4">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="{{ $kpiChip }}"><x-lucide-calendar-clock class="w-[18px] h-[18px]" /></span>
                            <div class="min-w-0">
                                <h2 class="text-[0.95rem] font-semibold text-slate-900">Upcoming appointments</h2>
                                <p id="receptionNextAppointmentsMeta" class="text-xs text-slate-500 truncate">Scheduled visits</p>
                            </div>
                        </div>
                        <button type="button" class="{{ $linkBtn }}" data-nav-url="{{ route('dashboard', ['role' => 'receptionist', 'section' => 'book-appointment']) }}">Open booking</button>
                    </div>
                    <div class="px-4 sm:px-5 pb-4 max-h-[20rem] overflow-y-auto scrollbar-hidden">
                        <ul id="receptionNextAppointments" class="space-y-2">
                            <li class="text-center text-[0.78rem] text-slate-400 py-6">No appointments scheduled</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <script>
            ;(function () {
                function onReady() {
                var nextApptsList = document.getElementById('receptionNextAppointments')
                var nextApptsMeta = document.getElementById('receptionNextAppointmentsMeta')
                var nextQueueList = document.getElementById('receptionNextQueue')
                var nextQueueMeta = document.getElementById('receptionNextQueueMeta')
                var nextQueueBtn = document.getElementById('receptionNextQueueNextBtn')
                var nextQueueSpinner = document.getElementById('receptionNextQueueNextSpinner')
                var nextQueueLabel = document.getElementById('receptionNextQueueNextLabel')
                var nextQueueInlineMessage = document.getElementById('receptionNextQueueInlineMessage')
                var nextQueueDoctorSelect = document.getElementById('receptionNextQueueDoctorSelect')

                // ── Clickable overview cards and "Open ..." buttons ──
                // Each one carries the dashboard section it opens; the SPA swap
                // replaces the view in place. Controls sitting inside a card keep
                // their own behaviour instead of navigating. Property handlers (not
                // addEventListener) so re-running on an SPA cache hit cannot
                // double-navigate.
                document.querySelectorAll('[data-nav-url]').forEach(function (card) {
                    function go() {
                        var url = card.getAttribute('data-nav-url')
                        if (!url) return
                        if (typeof window.navigateSpa === 'function') {
                            window.navigateSpa(url)
                        } else {
                            window.location.href = url
                        }
                    }

                    card.onclick = function (event) {
                        var inner = event.target.closest('button, a, select, input, textarea, label')
                        if (inner && inner !== card) return
                        go()
                    }

                    card.onkeydown = function (event) {
                        if (event.target !== card || card.tagName === 'BUTTON') return
                        if (event.key !== 'Enter' && event.key !== ' ') return
                        event.preventDefault()
                        go()
                    }
                })

                if (typeof apiFetch !== 'function') return

                function escapeHtml(input) {
                    var s = String(input == null ? '' : input)
                    return s
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;')
                }

                function isoDate(d) {
                    var yr = d.getFullYear()
                    var mo = String(d.getMonth() + 1).padStart(2, '0')
                    var da = String(d.getDate()).padStart(2, '0')
                    return yr + '-' + mo + '-' + da
                }

                function parseApiDate(value) {
                    if (!value) return null
                    var raw = String(value)
                    var dt = new Date(raw)
                    if (!isNaN(dt.getTime())) return dt
                    var cleaned = raw.replace(' ', 'T')
                    dt = new Date(cleaned)
                    if (!isNaN(dt.getTime())) return dt
                    return null
                }

                function nameForUser(user) {
                    if (!user) return ''
                    var parts = [user.firstname, user.middlename, user.lastname].filter(function (v) { return String(v || '').trim() !== '' })
                    var name = parts.join(' ').trim()
                    if (!name) name = String(user.email || '').trim()
                    if (!name) name = 'Patient'
                    return name
                }

                // Two-letter initials for the avatar beside a patient's name.
                function initials(name) {
                    var words = String(name || '').split(/[\s@._#-]+/).filter(Boolean)
                    return (words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('') || '?').toUpperCase()
                }

                function formatTime(dt) {
                    try {
                        return new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit', hour12: true }).format(dt)
                    } catch (_) {
                        return ''
                    }
                }

                function listMessage(text) {
                    return '<li class="text-center text-[0.78rem] text-slate-400 py-6">' + text + '</li>'
                }

                function showNextQueueMessage(message, tone) {
                    if (!nextQueueInlineMessage) return
                    var kind = String(tone || 'info').toLowerCase()
                    nextQueueInlineMessage.textContent = message || ''
                    nextQueueInlineMessage.className = 'mx-4 sm:mx-5 mb-3 rounded-xl border px-3 py-2 text-[0.75rem]'
                    if (!message) {
                        nextQueueInlineMessage.classList.add('hidden')
                        return
                    }
                    if (kind === 'error') {
                        nextQueueInlineMessage.classList.add('border-red-200', 'bg-red-50', 'text-red-700')
                    } else if (kind === 'success') {
                        nextQueueInlineMessage.classList.add('border-green-200', 'bg-green-50', 'text-green-700')
                    } else {
                        nextQueueInlineMessage.classList.add('border-slate-200', 'bg-slate-50', 'text-slate-700')
                    }
                }

                function queueLabel(q) {
                    if (q && q.queue_code) return String(q.queue_code)
                    var n = q && q.queue_number != null ? String(q.queue_number) : ''
                    while (n.length && n.length < 3) n = '0' + n
                    return n || '---'
                }

                function waitLabel(minutes) {
                    if (minutes == null) return ''
                    var n = parseInt(minutes, 10)
                    if (isNaN(n) || n < 1) return ''
                    return 'Est. ' + n + 'min - ' + (n + 5) + 'min'
                }

                function load() {
                    if (nextApptsList) nextApptsList.innerHTML = listMessage('Loading…')
                    if (nextQueueList) nextQueueList.innerHTML = listMessage('Loading…')
                    if (nextApptsMeta) nextApptsMeta.textContent = ''
                    if (nextQueueMeta) nextQueueMeta.textContent = ''
                    if (nextQueueBtn) nextQueueBtn.disabled = true

                    var now = new Date()
                    var today = isoDate(now)

                    var queueSnapshotUrl = "{{ route('queue.display.data') }}" + '?date=' + encodeURIComponent(today)
                    var apptsUrl = "{{ url('/api/appointments') }}" + '?start_date=' + encodeURIComponent(today) + '&end_date=' + encodeURIComponent(today) + '&status=confirmed&per_page=10'

                    return Promise.all([
                        apiFetch(queueSnapshotUrl, { method: 'GET' }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) }).catch(function () { return { ok: false, data: null } }),
                        apiFetch(apptsUrl, { method: 'GET' }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) }).catch(function () { return { ok: false, data: null } })
                    ])
                        .then(function (results) {
                            var queuePayload = null
                            if (results[0] && results[0].ok && results[0].data) {
                                queuePayload = results[0].data
                            }

                            var appts = []
                            if (results[1] && results[1].ok && results[1].data) {
                                appts = Array.isArray(results[1].data.data) ? results[1].data.data : []
                            }

                            if (nextApptsList) {
                                var upcoming = appts.slice().map(function (a) {
                                    var dt3 = parseApiDate(a && a.appointment_datetime ? a.appointment_datetime : null)
                                    return { row: a, dt: dt3 }
                                }).filter(function (x) {
                                    return x.dt && x.dt.getTime() >= now.getTime()
                                }).sort(function (a, b) {
                                    return a.dt.getTime() - b.dt.getTime()
                                }).slice(0, 5)

                                if (!upcoming.length) {
                                    nextApptsList.innerHTML = listMessage('No upcoming appointments.')
                                } else {
                                    nextApptsList.innerHTML = upcoming.map(function (x) {
                                        var patient = x.row && x.row.patient ? nameForUser(x.row.patient) : 'Patient'
                                        var doctor = x.row && x.row.doctor ? nameForUser(x.row.doctor) : 'Doctor'
                                        var t = formatTime(x.dt)
                                        return '<li class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-white border border-line">' +
                                            '<span class="shrink-0 w-[4.5rem] text-[0.75rem] font-semibold text-green-700 tabular-nums">' + escapeHtml(t) + '</span>' +
                                            '<span class="flex-1 min-w-0 text-[0.8rem] text-slate-800 font-medium truncate" title="' + escapeHtml(patient) + '">' + escapeHtml(patient) + '</span>' +
                                            '<span class="hidden sm:block max-w-[40%] shrink text-[0.72rem] text-slate-400 truncate" title="' + escapeHtml(doctor) + '">' + escapeHtml(doctor) + '</span>' +
                                        '</li>'
                                    }).join('')
                                }
                            }

                            if (nextQueueList) {
                                var serving = queuePayload && Array.isArray(queuePayload.now_serving) ? queuePayload.now_serving : []
                                var next = queuePayload && Array.isArray(queuePayload.next) ? queuePayload.next.slice(0, 5) : []
                                var waitingCount = queuePayload && queuePayload.counts && queuePayload.counts.waiting != null
                                    ? parseInt(String(queuePayload.counts.waiting), 10)
                                    : next.length
                                if (isNaN(waitingCount) || waitingCount < 0) waitingCount = next.length

                                var nowServingLabels = serving.slice(0, 4).map(function (q) {
                                    var patientName = q && q.patient && q.patient.name ? String(q.patient.name) : 'Patient'
                                    var doctorName = q && q.doctor && q.doctor.name ? String(q.doctor.name) : ''
                                    return queueLabel(q) + ' ' + patientName + (doctorName ? (' - ' + doctorName) : '')
                                })

                                var html = '<li class="pt-1">' +
                                    '<div class="text-[0.72rem] font-semibold text-slate-500 mb-2">Now serving</div>'
                                if (nowServingLabels.length) {
                                    html += nowServingLabels.map(function (label) {
                                        return '<div class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-green-50 border border-green-100 mb-1.5">' +
                                            '<span class="w-2 h-2 rounded-full bg-green-500 shrink-0"></span>' +
                                            '<span class="min-w-0 text-[0.78rem] text-green-800 font-medium truncate" title="' + escapeHtml(label) + '">' + escapeHtml(label) + '</span>' +
                                        '</div>'
                                    }).join('')
                                } else {
                                    html += '<div class="text-[0.78rem] text-slate-400 py-1.5">Nobody is being served right now.</div>'
                                }
                                html += '</li>'

                                if (!next.length) {
                                    html += '<li class="text-[0.78rem] text-slate-400 pt-2">No one waiting.</li>'
                                } else {
                                    html += '<li class="pt-3">' +
                                        '<div class="text-[0.72rem] font-semibold text-slate-500 mb-2">Next in line</div>' +
                                        '<div class="space-y-1.5">' +
                                        next.map(function (q) {
                                            var nm = q && q.patient && q.patient.name ? String(q.patient.name) : 'Patient'
                                            var qn = queueLabel(q)
                                            var doctorName = q && q.doctor && q.doctor.name ? String(q.doctor.name) : 'Doctor'
                                            var estLabel = waitLabel(q && q.estimated_wait_minutes != null ? q.estimated_wait_minutes : null)
                                            return '<div class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-white border border-line">' +
                                                '<span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md text-[0.68rem] font-bold border border-slate-200 text-slate-700 bg-slate-50">#' + escapeHtml(qn) + '</span>' +
                                                '<div class="flex-1 min-w-0">' +
                                                    '<div class="text-[0.8rem] text-slate-800 font-medium truncate" title="' + escapeHtml(nm) + '">' + escapeHtml(nm) + '</div>' +
                                                    '<div class="text-[0.7rem] text-slate-400 truncate">' + escapeHtml(doctorName) + '</div>' +
                                                '</div>' +
                                                (estLabel ? '<span class="hidden sm:block shrink-0 text-[0.68rem] text-slate-400 whitespace-nowrap">' + escapeHtml(estLabel) + '</span>' : '') +
                                            '</div>'
                                        }).join('') +
                                        '</div></li>'
                                }

                                nextQueueList.innerHTML = html
                                if (nextQueueBtn) nextQueueBtn.disabled = waitingCount < 1
                                if (nextQueueBtn) nextQueueBtn.setAttribute('data-can-call', waitingCount > 0 ? '1' : '0')
                                if (nextQueueLabel) nextQueueLabel.textContent = 'Call next'
                            }

                            var stamp = 'Updated ' + new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit', hour12: true }).format(now)
                            if (nextApptsMeta) nextApptsMeta.textContent = stamp
                            if (nextQueueMeta) nextQueueMeta.textContent = stamp
                        })
                        .catch(function () {
                            if (nextApptsList) nextApptsList.innerHTML = listMessage('Unable to load.')
                            if (nextQueueList) nextQueueList.innerHTML = listMessage('Unable to load.')
                            if (nextQueueBtn) nextQueueBtn.disabled = true
                            showNextQueueMessage('Unable to refresh queue snapshot right now.', 'error')
                        })
                }

                function setNextQueueSubmitting(isSubmitting) {
                    if (nextQueueSpinner) nextQueueSpinner.classList.toggle('hidden', !isSubmitting)
                    if (nextQueueBtn) {
                        if (isSubmitting) {
                            nextQueueBtn.disabled = true
                        } else {
                            var canCall = String(nextQueueBtn.getAttribute('data-can-call') || '') === '1'
                            nextQueueBtn.disabled = !canCall
                        }
                    }
                }

                function readApiResult(response) {
                    return response.json().then(function (d) {
                        return { ok: response.ok, data: d }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                }

                function callNextOnce(doctorId) {
                    var payload = {}
                    if (doctorId) payload.doctor_id = doctorId
                    return apiFetch("{{ url('/api/queues/call-next') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    })
                        .then(readApiResult)
                        .then(function (result) {
                            if (!result.ok) {
                                var code = result && result.data && result.data.code ? String(result.data.code) : ''
                                var graceful = code === 'SERVING_SLOTS_FULL' || code === 'NO_AVAILABLE_SLOTS' || code === 'NO_ELIGIBLE_WAITING' || code === 'NO_ACTIVE_DOCTORS'
                                if (graceful) return { called: false, tone: 'error', message: 'No available slots to call next right now.' }
                                var message = (result && result.data && result.data.message) ? String(result.data.message) : 'Unable to call next right now.'
                                throw new Error(message)
                            }
                            return { called: true, message: 'Next patient is now serving.' }
                        })
                }

                if (nextQueueBtn) {
                    nextQueueBtn.addEventListener('click', function () {
                        var canCall = String(nextQueueBtn.getAttribute('data-can-call') || '') === '1'
                        if (!canCall) return

                        var selectedDoctorId = nextQueueDoctorSelect ? parseInt(String(nextQueueDoctorSelect.value || '').trim(), 10) : 0
                        setNextQueueSubmitting(true)

                        callNextOnce(selectedDoctorId)
                            .then(function (state) {
                                var message = state && state.message ? state.message : 'Call next finished.'
                                var tone = state && state.tone ? String(state.tone) : (state && state.called ? 'success' : 'info')
                                showNextQueueMessage(message, tone)
                                load()
                            })
                            .catch(function (err) {
                                var message = (err && err.message) ? err.message : 'Network error while calling next.'
                                showNextQueueMessage(message, 'error')
                            })
                            .finally(function () {
                                setNextQueueSubmitting(false)
                            })
                    })
                }

                // ── Today's Transactions with Server-side Pagination ──
                var txTableBody = document.getElementById('receptionTodaysTransactionsTableBody')
                var transactions = []
                var txPerPage = 10
                var txCurrentPage = 1
                var txLastPage = 1
                var txTotal = 0

                // Always shows the first and last page plus a window around the
                // current one, with "…" marking skipped ranges, so any page is
                // reachable in one click from any other page.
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

                function renderTxPagination() {
                    var pagination = document.getElementById('receptionTransactionsPagination')
                    if (!pagination) return
                    if (txTotal === 0) {
                        pagination.innerHTML = '<span class="text-[0.75rem] text-slate-400 mr-auto">No entries</span>'
                        return
                    }
                    var totalPages = txLastPage
                    var from = (txCurrentPage - 1) * txPerPage + 1
                    var to = Math.min(txCurrentPage * txPerPage, txTotal)
                    var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
                    var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
                    var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
                    var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
                    var html = '<span class="text-[0.75rem] text-slate-500 mr-auto">Showing ' + from + '–' + to + ' of ' + txTotal + ' entries</span>'
                    if (totalPages > 1) {
                        html += '<button type="button" class="' + (txCurrentPage === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (txCurrentPage === 1 ? ' disabled' : '') + '>‹ Prev</button>'
                        pageList(txCurrentPage, totalPages).forEach(function (p) {
                            if (p === 'gap') {
                                html += '<span class="px-1 text-[0.72rem] text-slate-400 select-none">…</span>'
                            } else {
                                html += '<button type="button" class="' + (p === txCurrentPage ? btnActive : btnInactive) + '" data-page="' + p + '"' + (p === txCurrentPage ? ' aria-current="page"' : '') + '>' + p + '</button>'
                            }
                        })
                        html += '<button type="button" class="' + (txCurrentPage === totalPages ? btnDisabled : btnInactive) + '" data-page="next"' + (txCurrentPage === totalPages ? ' disabled' : '') + '>Next ›</button>'
                    }
                    pagination.innerHTML = html
                    pagination.querySelectorAll('button[data-page]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            if (btn.disabled) return
                            var p = btn.getAttribute('data-page')
                            if (p === 'prev') txCurrentPage--
                            else if (p === 'next') txCurrentPage++
                            else txCurrentPage = parseInt(p, 10) || 1
                            loadTransactions()
                        })
                    })
                }

                function txSkeletonRows() {
                    var row = '<tr class="border-b border-line">' +
                        '<td class="py-3 px-3"><span class="skeleton h-3 w-12"></span></td>' +
                        '<td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                        '<td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-28"></span></div></td>' +
                        '<td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-5 w-16 rounded-full"></span></td>' +
                        '<td class="py-3 px-3 hidden xl:table-cell"><span class="skeleton h-3 w-20"></span></td>' +
                        '<td class="py-3 px-3"><span class="skeleton h-3 w-16 ml-auto"></span></td>' +
                        '<td class="py-3 px-3"><span class="skeleton h-5 w-14 rounded-full"></span></td>' +
                        '<td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                    '</tr>'
                    var out = ''
                    for (var i = 0; i < 8; i++) out += row
                    return out
                }

                function txEmptyRow(title, hint) {
                    return '<tr><td colspan="7" class="py-14 text-center"><div class="flex flex-col items-center justify-center gap-2 px-4"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">' + title + '</div><div class="text-[0.78rem] text-slate-500 max-w-xs">' + hint + '</div></div></td></tr>'
                }

                function renderTransactions() {
                    if (!txTableBody) return
                    if (!transactions.length) {
                        txTableBody.innerHTML = txEmptyRow('No transactions recorded today', 'Completed payments will show up here as they are recorded.')
                        renderTxPagination()
                        return
                    }

                    var html = ''
                    transactions.forEach(function (tx) {
                        var dateStr = txDatePart(tx)
                        var patient = txPatientName(tx)
                        var appt = tx && tx.appointment ? tx.appointment : null
                        var rawType = appt && appt.appointment_type ? String(appt.appointment_type).toLowerCase().trim() : ''
                        var typeLabel = (rawType === 'walk_in' || rawType === 'walkin') ? 'Walk-in' : 'Scheduled'
                        var gross = tx.amount || 0
                        var disc = tx.discount_amount || 0
                        var net = parseFloat(gross) - parseFloat(disc)
                        // "Local Resident Subsidy · 100% · ₱250.00", or "None".
                        var discountText = window.mhoDiscountText(gross, disc, tx.discount_type)
                        var txStatus = tx && (tx.status || tx.payment_status) ? String(tx.status || tx.payment_status) : 'Pending'
                        var isPaid = txStatus.toLowerCase() === 'paid'
                        var statusBadge = isPaid
                            ? 'bg-green-50 text-green-700 border-green-100'
                            : 'bg-amber-50 text-amber-700 border-amber-100'
                        var statusDot = isPaid ? 'bg-green-500' : 'bg-amber-500'
                        var statusLabel = txStatus.charAt(0).toUpperCase() + txStatus.slice(1)
                        var typeBadge = typeLabel === 'Walk-in'
                            ? 'bg-sky-50 text-sky-700 border-sky-100'
                            : 'bg-slate-50 text-slate-600 border-slate-200'
                        html += '<tr class="cursor-pointer border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors" onclick="window.navigateSpa(\'{{ route('dashboard', ['role' => 'receptionist', 'section' => 'record-payment']) }}&tab=transactions\')">' +
                            '<td class="py-3 px-3 text-[0.78rem] text-slate-600 whitespace-nowrap tabular-nums">' + escapeHtml(dateStr) + '</td>' +
                            '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                                '<span class="w-8 h-8 shrink-0 rounded-full bg-green-50 text-green-700 text-[0.68rem] font-semibold flex items-center justify-center">' + escapeHtml(initials(patient)) + '</span>' +
                                '<span class="text-[0.8rem] font-semibold text-slate-800 truncate max-w-[180px]" title="' + escapeHtml(patient) + '">' + escapeHtml(patient) + '</span>' +
                            '</div></td>' +
                            '<td class="py-3 px-3 hidden md:table-cell"><span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap ' + typeBadge + '">' + escapeHtml(typeLabel) + '</span></td>' +
                            '<td class="py-3 px-3 text-[0.75rem] hidden xl:table-cell ' + (parseFloat(disc) > 0 ? 'text-amber-700' : 'text-slate-400') + '"><div class="max-w-[180px] truncate" title="' + escapeHtml(discountText) + '">' + escapeHtml(discountText) + '</div></td>' +
                            '<td class="py-3 px-3 text-right text-[0.8rem] font-semibold text-slate-800 tabular-nums whitespace-nowrap">₱' + escapeHtml(net.toFixed(2)) + '</td>' +
                            '<td class="py-3 px-3"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap ' + statusBadge + '"><span class="w-1.5 h-1.5 rounded-full ' + statusDot + '"></span>' + escapeHtml(statusLabel) + '</span></td>' +
                            '<td class="py-3 px-3 text-[0.78rem] whitespace-nowrap hidden lg:table-cell">' + txProcessedByCell(tx) + '</td>' +
                        '</tr>'
                    })
                    txTableBody.innerHTML = html
                    renderTxPagination()
                }

                // Delegated in the capture phase so a "Processed by" click opens
                // the staff profile instead of the row's own navigateSpa onclick.
                if (txTableBody) txTableBody.addEventListener('click', function (e) {
                    var processedByBtn = e.target.closest ? e.target.closest('.rec-tx-processed-by') : null
                    if (!processedByBtn) return
                    e.stopPropagation()
                    var staff = null
                    try { staff = JSON.parse(processedByBtn.getAttribute('data-processed-by') || 'null') } catch (err) { staff = null }
                    if (staff && typeof window.openUserProfilePage === 'function') {
                        window.openUserProfilePage(staff.role || 'receptionist', staff)
                    }
                }, true)

                function txDatePart(tx) {
                    var raw = tx && tx.transaction_datetime ? String(tx.transaction_datetime) : ''
                    if (!raw) raw = tx && tx.created_at ? String(tx.created_at) : ''
                    if (!raw) return '-'
                    var match = raw.match(/(\d{2}:\d{2})/)
                    return match ? match[1] : '-'
                }

                function txPatientName(tx) {
                    var appt = tx && tx.appointment ? tx.appointment : null
                    if (!appt) return 'Patient'
                    var patient = appt.patient
                    if (!patient) return 'Patient'
                    var parts = [patient.firstname, patient.middlename, patient.lastname].filter(function (v) { return String(v || '').trim() !== '' })
                    var name = parts.join(' ').trim()
                    return name || (patient.email ? String(patient.email) : 'Patient')
                }

                // Clickable "Processed by" staff name; opens that member's profile.
                // Your own name stays plain text - the row was your own work.
                function txProcessedByCell(tx) {
                    var staff = tx && tx.processed_by_user ? tx.processed_by_user : null
                    if (!staff || staff.user_id == null) return '-'
                    var parts = [staff.firstname, staff.middlename, staff.lastname].filter(function (v) { return String(v || '').trim() !== '' })
                    var name = parts.join(' ').trim()
                    if (!name) name = staff.email ? String(staff.email) : 'Staff'
                    var isSelf = typeof window.mhoIsSignedInUser === 'function' && window.mhoIsSignedInUser(staff)
                    if (isSelf) return escapeHtml(name)
                    return '<button type="button" class="rec-tx-processed-by text-left font-semibold text-green-700 hover:text-green-800 hover:underline" data-processed-by="' + escapeHtml(JSON.stringify(staff)) + '">' + escapeHtml(name) + '</button>'
                }

                function txServiceSummary(tx) {
                    var appt = tx && tx.appointment ? tx.appointment : null
                    var services = appt && Array.isArray(appt.services) ? appt.services : []
                    var names = services.map(function (s) { return String((s && s.service_name) ? s.service_name : '').trim() }).filter(function (v) { return v !== '' })
                    if (!names.length) return '-'
                    return names.join(', ')
                }

                function loadTransactions(page) {
                    if (typeof apiFetch !== 'function') return
                    page = page || txCurrentPage
                    if (txTableBody) txTableBody.innerHTML = txSkeletonRows()
                    var now = new Date()
                    var yyyy = now.getFullYear()
                    var mm = String(now.getMonth() + 1).padStart(2, '0')
                    var dd = String(now.getDate()).padStart(2, '0')
                    var today = yyyy + '-' + mm + '-' + dd
                    var url = "{{ url('/api/transactions') }}" + '?per_page=10&page=' + page + '&start_date=' + encodeURIComponent(today) + '&end_date=' + encodeURIComponent(today)

                    return apiFetch(url, { method: 'GET' })
                        .then(function (response) {
                            return response.json().then(function (data) { return { ok: response.ok, data: data } }).catch(function () { return { ok: false, data: null } })
                        })
                        .then(function (result) {
                            if (!result.ok || !result.data) {
                                if (txTableBody) txTableBody.innerHTML = txEmptyRow('Unable to load transactions', 'Check your connection and press Refresh to try again.')
                                return
                            }
                            transactions = (Array.isArray(result.data.data) ? result.data.data.slice() : (Array.isArray(result.data) ? result.data.slice() : []))
                                .filter(function(tx) {
                                    return tx && String(tx.payment_status || '').toLowerCase() === 'paid'
                                })
                            txCurrentPage = result.data.current_page || page
                            txLastPage = result.data.last_page || 1
                            txTotal = result.data.total || transactions.length
                            renderTransactions()
                        })
                        .catch(function () {
                            if (txTableBody) txTableBody.innerHTML = txEmptyRow('Unable to load transactions', 'Check your connection and press Refresh to try again.')
                        })
                }

                loadTransactions(1)

                load()

                // ── Fresh overview data (metrics + doctor slots) via the shell-cache endpoint ──
                function initReceptionOverview() {
                    if (typeof window.fetchDashboardData !== 'function') return
                    return window.fetchDashboardData('overview')
                        .then(function (body) {
                            if (!body || !body.ok || !body.data) return
                            var d = body.data
                            var m = d.metrics || {}
                            var metricIds = {
                                newRegistrationsToday: 'recMetricNewRegistrations',
                                appointmentsToday: 'recMetricAppointments',
                                waitingCount: 'recMetricWaiting',
                                walkInsToday: 'recMetricWalkIns'
                            }
                            Object.keys(metricIds).forEach(function (key) {
                                var el = document.getElementById(metricIds[key])
                                if (el) el.textContent = Number(m[key] != null ? m[key] : 0).toLocaleString()
                            })
                            // Money received is the headline; the waived discount and
                            // the gross billed sit beside it so the two are never
                            // confused with each other.
                            function money2(n) {
                                return '₱' + Number(n != null ? n : 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                            }
                            var txEl = document.getElementById('recMetricTransactions')
                            if (txEl) txEl.innerHTML = money2(m.transactionsToday)
                            var discEl = document.getElementById('recMetricDiscount')
                            if (discEl) discEl.textContent = money2(m.discountToday)
                            var grossEl = document.getElementById('recMetricGross')
                            if (grossEl) grossEl.textContent = money2(m.grossToday)

                            // Populate the "Call next" doctor select from fresh slots
                            var doctorSelect = document.getElementById('receptionNextQueueDoctorSelect')
                            if (doctorSelect) {
                                var slots = Array.isArray(d.doctorSlots) ? d.doctorSlots : []
                                var curVal = doctorSelect.value
                                doctorSelect.querySelectorAll('option:not([value=""])').forEach(function (o) { o.remove() })
                                slots.forEach(function (s) {
                                    var nameRaw = String(s.doctor_name || '').trim().replace(/^\s*dr\.?\s*/i, '')
                                    var label = 'Dr. ' + (nameRaw || 'Doctor')
                                    if (s.doctor_designation) label += ' - ' + String(s.doctor_designation).trim()
                                    var opt = document.createElement('option')
                                    opt.value = String(s.doctor_id)
                                    opt.textContent = label
                                    doctorSelect.appendChild(opt)
                                })
                                if (curVal) doctorSelect.value = curVal
                            }
                        })
                        .catch(function () {})
                }
                initReceptionOverview()

                // Refresh: reloads every block on the page and spins the icon until
                // all of them are done.
                var refreshBtn = document.getElementById('receptionOverviewRefresh')
                if (refreshBtn) {
                    refreshBtn.onclick = function () {
                        var icon = refreshBtn.querySelector('svg')
                        if (icon) icon.classList.add('animate-spin')
                        Promise.all([load(), loadTransactions(txCurrentPage), initReceptionOverview()])
                            .catch(function () {})
                            .then(function () {
                                if (icon) icon.classList.remove('animate-spin')
                            })
                    }
                }

                if (typeof window.Echo !== 'undefined' && window.Echo && !window.__receptionOverviewEchoBound) {
                    window.__receptionOverviewEchoBound = true
                    try {
                        window.Echo.private('queue.all')
                            .listen('.queue.updated', function () {
                                load()
                            })
                    } catch (_) {}
                }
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
            $sectionTitle = $sectionTitles[$sectionKey] ?? 'Receptionist workspace';
            $dashUrl = route('dashboard', ['role' => 'receptionist']);
        @endphp
        <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
            <a href="{{ $dashUrl }}" data-spa-nav="1" class="shrink-0 font-medium text-mute rounded transition-colors hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Dashboard</a>
            <span class="shrink-0 text-slate-400" aria-hidden="true">/</span>
            <span class="truncate font-semibold text-ink" aria-current="page">{{ $sectionTitle }}</span>
        </nav>

        @if ($sectionKey === 'queue-management')
            @include('dashviews.receptionist.reception_queue_management')
        @elseif ($sectionKey === 'register-patient')
            @include('dashviews.receptionist.reception_register_patient')
        @elseif ($sectionKey === 'book-appointment')
            @include('dashviews.receptionist.reception_book_appointment')
        @elseif ($sectionKey === 'walk-ins')
            @include('dashviews.receptionist.reception_walk_ins')
        @elseif ($sectionKey === 'record-payment')
            @include('dashviews.receptionist.reception_record_payment')
        @elseif ($sectionKey === 'treasury')
            @include('dashviews.receptionist.reception_treasury')
        @elseif ($sectionKey === 'verification-oversight')
            @include('dashviews.receptionist.reception_verification_approvals')
        @elseif ($sectionKey === 'settings-reception')
            @include('dashviews.receptionist.reception_settings')
        @endif
    @endif
</div>