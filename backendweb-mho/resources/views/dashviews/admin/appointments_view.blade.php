@php
    // Same tokens as the admin dashboard so the two pages read as one system.
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn  = 'inline-flex items-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $field    = 'w-full h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $fieldSm  = 'w-full h-8 rounded-lg border border-slate-200 bg-white px-2 text-[0.72rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $label    = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
@endphp

<div class="space-y-5">

    {{-- ── Filters ── --}}
    <div class="{{ $cardBase }} p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
            <div>
                <h2 class="text-[0.95rem] font-semibold text-slate-900">Filters</h2>
                <p class="text-xs text-slate-500">Narrow the list by patient, doctor, date, type or status.</p>
            </div>
            <button type="button" id="adminApptRefreshBtn" class="{{ $pillBtn }} self-start">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>

        <div id="adminAppointmentsError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 md:items-end">
            <div>
                <label for="admin_appt_search" class="{{ $label }}">Search</label>
                <input id="admin_appt_search" type="text" class="{{ $field }}" placeholder="Patient or doctor name">
            </div>
            <div class="sm:col-span-2 md:col-span-1">
                <label class="{{ $label }}">Date range</label>
                <div class="flex items-center gap-2">
                    <input id="admin_appt_date_from" type="date" class="{{ $field }}" title="From date">
                    <span class="text-[0.72rem] text-slate-400">to</span>
                    <input id="admin_appt_date_to" type="date" class="{{ $field }}" title="To date">
                </div>
            </div>
            <div>
                <label for="admin_appt_doctor" class="{{ $label }}">Doctor</label>
                <select id="admin_appt_doctor" class="{{ $field }}">
                    <option value="">All doctors</option>
                </select>
            </div>
            <div>
                <label for="admin_appt_type" class="{{ $label }}">Type</label>
                <select id="admin_appt_type" class="{{ $field }}">
                    <option value="">All types</option>
                    <option value="walk_in">Walk In</option>
                    <option value="scheduled">Scheduled</option>
                </select>
            </div>
            <div>
                <label for="admin_appt_status" class="{{ $label }}">Status</label>
                <select id="admin_appt_status" class="{{ $field }}">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="no_show">No-show</option>
                </select>
            </div>
            <div>
                <label for="admin_appt_sort" class="{{ $label }}">Sort</label>
                <select id="admin_appt_sort" class="{{ $field }}">
                    <option value="newest" selected>Newest first</option>
                    <option value="oldest">Oldest first</option>
                </select>
            </div>
        </div>
    </div>

    {{-- ── Key numbers (follow the filters above) ── --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach ([
            ['id' => 'adminApptCountTotal',     'label' => 'Total appointments', 'icon' => 'lucide-calendar-days'],
            ['id' => 'adminApptCountCompleted', 'label' => 'Completed',          'icon' => 'lucide-check-circle-2'],
            ['id' => 'adminApptCountNoShow',    'label' => 'No-show',            'icon' => 'lucide-user-x'],
            ['id' => 'adminApptCountCancelled', 'label' => 'Cancelled',          'icon' => 'lucide-circle-x'],
        ] as $k)
            <div class="{{ $cardBase }} p-4 sm:p-5">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-dynamic-component :component="$k['icon']" class="w-[18px] h-[18px]" /></span>
                    <span class="text-[0.82rem] font-medium text-mute">{{ $k['label'] }}</span>
                </div>
                <div id="{{ $k['id'] }}" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums"><span class="skeleton h-8 w-14"></span></div>
            </div>
        @endforeach
    </div>

    {{-- ── Appointments per day ── --}}
    <div class="{{ $cardBase }} p-5">
        <div class="flex items-start justify-between gap-3 mb-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-lucide-chart-line class="w-[18px] h-[18px]" /></span>
                <div>
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Appointments per day</h2>
                    <p id="adminApptDayChartSubtitle" class="text-xs text-slate-500">Last 14 days</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto scrollbar-hidden">
            <div id="adminApptDayChart" class="relative h-[220px]" style="min-width: 680px;"><div class="skeleton w-full h-full"></div></div>
        </div>
        <p class="text-[0.72rem] text-slate-400 mt-2">Select any day to show only that day's appointments in the table below.</p>
    </div>

    {{-- ── Table ── --}}
    <div class="{{ $cardBase }} overflow-hidden">
        <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[400px]">
            <table class="min-w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-3 font-semibold rounded-l-lg whitespace-nowrap">Date &amp; time</th>
                        <th class="py-2.5 px-3 font-semibold">Patient</th>
                        <th class="py-2.5 px-3 font-semibold">Doctor</th>
                        <th class="py-2.5 px-3 font-semibold hidden md:table-cell">Type</th>
                        <th class="py-2.5 px-3 font-semibold">Status</th>
                        <th class="py-2.5 px-3 font-semibold rounded-r-lg">Actions</th>
                    </tr>
                </thead>
                <tbody id="admin_appt_table_body">
                    @for ($i = 0; $i < 6; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>
                        <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>
                        <td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>
                        <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-16"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        {{-- Same footer as Staff Management: the count sits on its own line so
             the page numbers keep the right edge and stay centred on the row. --}}
        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <span id="adminApptResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="adminApptPagination" class="flex items-center gap-1.5 flex-wrap"></div>
        </div>
    </div>
</div>

<!-- Appointment History Modal -->
<div id="adminApptHistoryOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none rounded-2xl bg-white border border-slate-200/70 shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex flex-col md:flex-row overflow-hidden">
        <!-- History list (left) -->
        <div class="w-full md:w-1/2 flex-1 md:flex-none border-b md:border-b-0 md:border-r border-slate-200 flex flex-col min-h-0">
            <div class="px-4 py-3.5 border-b border-line shrink-0 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[0.95rem] font-semibold text-slate-900">Appointment history</div>
                    <div id="adminApptHistorySubtitle" class="text-[0.75rem] text-slate-500 truncate">Loading…</div>
                </div>
                <button type="button" id="adminApptHistoryClose" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div class="px-4 py-3 border-b border-line shrink-0 grid grid-cols-2 gap-2.5">
                <div class="col-span-2">
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Date range</label>
                    <div class="flex items-center gap-1.5">
                        <input id="adminApptHistoryDateFrom" type="date" class="{{ $fieldSm }}" title="From date">
                        <span class="text-[0.7rem] text-slate-400">to</span>
                        <input id="adminApptHistoryDateTo" type="date" class="{{ $fieldSm }}" title="To date">
                    </div>
                </div>
                <div>
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Status</label>
                    <select id="adminApptHistoryStatus" class="{{ $fieldSm }}">
                        <option value="">All</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="no_show">No-show</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Type</label>
                    <select id="adminApptHistoryType" class="{{ $fieldSm }}">
                        <option value="">All</option>
                        <option value="walk_in">Walk In</option>
                        <option value="scheduled">Scheduled</option>
                    </select>
                </div>
            </div>
            <div id="adminApptHistoryBody" class="flex-1 overflow-y-auto p-3 space-y-2">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>
            </div>
        </div>
        <!-- Detail panel (right) -->
        <div id="adminApptDetailPanel" class="w-full md:w-1/2 flex-1 md:flex-none flex flex-col min-h-0 bg-slate-50/60">
            <div class="px-4 py-3.5 border-b border-slate-200 shrink-0 flex items-center justify-between bg-white">
                <div class="text-[0.95rem] font-semibold text-slate-900">Appointment details</div>
            </div>
            <div id="adminApptDetailBody" class="flex-1 overflow-y-auto p-4">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>
            </div>
            <div class="px-4 py-3 border-t border-slate-200 shrink-0 bg-white flex items-center gap-3">
                <div class="flex-1">
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Change status</label>
                    <select id="adminApptDetailStatusSelect" class="{{ $field }} disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed" disabled>
                        <option value="">Select status</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="no_show">No-show</option>
                    </select>
                </div>
                <button id="adminApptDetailUpdateBtn" type="button" class="shrink-0 self-end inline-flex items-center justify-center h-10 px-4 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed" disabled>Update Status</button>
            </div>
        </div>
    </div>
</div>

{{-- Consultation Receipt Modal --}}
<div id="adminConsultReceiptModal" class="hidden fixed inset-0 z-[70] bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] rounded-2xl bg-white border border-slate-200/70 shadow-[0_20px_60px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Consultation summary</div>
                <div id="adminConsultReceiptSubtitle" class="text-[0.75rem] text-slate-500">Printable consultation summary.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="adminConsultReceiptPrintBtn" class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="adminConsultReceiptCloseBtn" class="{{ $pillBtn }} justify-center">
                    Close
                </button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="adminConsultReceiptIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
        var errorBox = document.getElementById('adminAppointmentsError')
        var dateFromInput = document.getElementById('admin_appt_date_from')
        var dateToInput = document.getElementById('admin_appt_date_to')
        var doctorSelect = document.getElementById('admin_appt_doctor')
        var typeSelect = document.getElementById('admin_appt_type')
        var statusSelect = document.getElementById('admin_appt_status')
        var sortSelect = document.getElementById('admin_appt_sort')
        var searchInput = document.getElementById('admin_appt_search')
        var tableBody = document.getElementById('admin_appt_table_body')

        var appointments = []
        var apptCurrentPage = 1
        var apptMeta = { current_page: 1, last_page: 1, total: 0 }
        var apptCounts = null

        // When arrived from the overview chart's "appointments per day" slice,
        // a ?date=YYYY-MM-DD query param prefills the From/To filters so the
        // table lands on exactly that day.
        try {
            var urlDate = new URLSearchParams(window.location.search).get('date');
            if (urlDate && dateFromInput && dateToInput) {
                dateFromInput.value = urlDate;
                dateToInput.value = urlDate;
            }
        } catch (_) {}

        // Placeholder rows shown while the table loads (same shape as a real row,
        // so the layout does not jump when the data arrives).
        function apptSkeletonRows() {
            var row = '<tr class="border-b border-line">' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>' +
                '<td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>' +
                '<td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-16"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg"></span></td>' +
            '</tr>'
            var out = ''
            for (var i = 0; i < 6; i++) out += row
            return out
        }

        // Mirrors Staff Management: the window stays centred on the current page
        // and page 1 / the last page are always pinned with an ellipsis between.
        // The previous version started the window AT the current page, so walking
        // towards the end pushed the highest numbers into the leading slots.
        function renderApptPagination() {
            var pagination = document.getElementById('adminApptPagination')
            var count = document.getElementById('adminApptResultCount')
            if (!pagination) return
            var total = apptMeta.total || 0
            var lastPage = apptMeta.last_page || 1
            var cur = apptMeta.current_page || 1
            var per = apptMeta.per_page || 10
            var from = apptMeta.from || ((cur - 1) * per + 1)
            var to = apptMeta.to || Math.min(cur * per, total)

            if (count) count.textContent = total > 0 ? 'Showing ' + from + '–' + to + ' of ' + total : 'No entries'
            if (total === 0 || lastPage <= 1) { pagination.innerHTML = ''; return }

            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors ';
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer';
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default';
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]';
            var first = Math.max(1, cur - 2), lastShown = Math.min(lastPage, first + 4);
            first = Math.max(1, lastShown - 4);

            var html = '<button type="button" class="' + (cur === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) {
                html += '<button type="button" class="' + btnInactive + '" data-page="1">1</button>'
                if (first > 2) html += '<span class="px-1 text-slate-400">…</span>'
            }
            for (var i = first; i <= lastShown; i++) {
                html += '<button type="button" class="' + (i === cur ? btnActive : btnInactive) + '" data-page="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
            }
            if (lastShown < lastPage) {
                if (lastShown < lastPage - 1) html += '<span class="px-1 text-slate-400">…</span>'
                html += '<button type="button" class="' + btnInactive + '" data-page="' + lastPage + '">' + lastPage + '</button>'
            }
            html += '<button type="button" class="' + (cur === lastPage ? btnDisabled : btnInactive) + '" data-page="next"' + (cur === lastPage ? ' disabled' : '') + '>Next ›</button>'
            pagination.innerHTML = html

            pagination.querySelectorAll('button[data-page]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var p = btn.getAttribute('data-page')
                    if (p === 'prev' && cur > 1) { loadAppointments(cur - 1) }
                    else if (p === 'next' && cur < lastPage) { loadAppointments(cur + 1) }
                    else if (p !== 'prev' && p !== 'next') { loadAppointments(parseInt(p, 10)) }
                })
            })
        }

        var doctors = []

        function showError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function escapeHtml(text) {
            return String(text || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function personLabel(u, fallback) {
            if (!u) return fallback || '-'
            var name = ((u.firstname || '') + ' ' + (u.lastname || '')).trim()
            if (name) return name
            if (u.email) return u.email
            return fallback || ('User #' + u.user_id)
        }

        // Two-letter initials for the avatar beside a patient's name.
        function initials(name) {
            var words = String(name || '').split(/[\s@._#-]+/).filter(Boolean)
            return (words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('') || '?').toUpperCase()
        }

        function statusBadge(status) {
            var key = String(status || '').toLowerCase()
            var map = {
                pending: 'bg-amber-50 text-amber-700 border-amber-100',
                confirmed: 'bg-sky-50 text-sky-700 border-sky-100',
                awaiting_payment: 'bg-purple-50 text-purple-700 border-purple-100',
                completed: 'bg-green-50 text-green-700 border-green-100',
                cancelled: 'bg-slate-50 text-slate-600 border-slate-200',
                no_show: 'bg-rose-50 text-rose-700 border-rose-100'
            }
            var dots = {
                pending: 'bg-amber-500',
                confirmed: 'bg-sky-500',
                awaiting_payment: 'bg-purple-500',
                completed: 'bg-green-500',
                cancelled: 'bg-slate-400',
                no_show: 'bg-rose-500'
            }
            var cls = map[key] || 'bg-slate-50 text-slate-600 border-slate-200'
            var dot = dots[key] || 'bg-slate-400'
            var label = key ? key.replace(/_/g, ' ') : 'Unknown'
            label = label.charAt(0).toUpperCase() + label.slice(1)
            return '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap ' + cls + '"><span class="w-1.5 h-1.5 rounded-full ' + dot + '"></span>' + escapeHtml(label) + '</span>'
        }

        function apptTypeLabel(type) {
            var map = { walk_in: 'Walk In', scheduled: 'Scheduled' }
            return map[String(type || '').toLowerCase()] || type || '-'
        }

        // ── History modal state ──
        var historyOverlay = document.getElementById('adminApptHistoryOverlay')
        var historyClose = document.getElementById('adminApptHistoryClose')
        var historySubtitle = document.getElementById('adminApptHistorySubtitle')
        var historyBody = document.getElementById('adminApptHistoryBody')
        var historyDateFrom = document.getElementById('adminApptHistoryDateFrom')
        var historyDateTo = document.getElementById('adminApptHistoryDateTo')
        var historyStatus = document.getElementById('adminApptHistoryStatus')
        var historyType = document.getElementById('adminApptHistoryType')
        var detailBody = document.getElementById('adminApptDetailBody')
        var detailStatusSelect = document.getElementById('adminApptDetailStatusSelect')
        var detailUpdateBtn = document.getElementById('adminApptDetailUpdateBtn')

        // Consultation Receipt Modal
        var adminConsultReceiptModal = document.getElementById('adminConsultReceiptModal')
        var adminConsultReceiptIframe = document.getElementById('adminConsultReceiptIframe')
        var adminConsultReceiptPrintBtn = document.getElementById('adminConsultReceiptPrintBtn')
        var adminConsultReceiptCloseBtn = document.getElementById('adminConsultReceiptCloseBtn')
        var historyPatientId = null
        var historyAppointments = []

        function openHistoryModal(patientId, patientName) {
            historyPatientId = patientId
            if (historySubtitle) historySubtitle.textContent = patientName || 'Patient #' + patientId
            if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>'
            if (detailBody) detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>'
            if (historyDateFrom) historyDateFrom.value = ''
            if (historyDateTo) historyDateTo.value = ''
            if (historyStatus) historyStatus.value = ''
            if (historyType) historyType.value = ''
            if (detailStatusSelect) { detailStatusSelect.value = ''; detailStatusSelect.disabled = true }
            if (detailUpdateBtn) detailUpdateBtn.disabled = true
            window.__adminCurrentApptId = null
            if (historyOverlay) {
                historyOverlay.classList.remove('hidden')
                historyOverlay.classList.add('flex')
            }
            loadPatientHistory(patientId)
        }

        function closeHistoryModal() {
            if (historyOverlay) {
                historyOverlay.classList.add('hidden')
                historyOverlay.classList.remove('flex')
            }
            historyPatientId = null
            historyAppointments = []
            if (detailStatusSelect) { detailStatusSelect.value = ''; detailStatusSelect.disabled = true }
            if (detailUpdateBtn) detailUpdateBtn.disabled = true
            window.__adminCurrentApptId = null
        }

        function loadPatientHistory(patientId) {
            if (!patientId) return
            apiFetch("{{ url('/api/appointments') }}?per_page=15&patient_id=" + patientId, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () { return { ok: false, data: null } })
                })
                .then(function (result) {
                    if (!result.ok) {
                        if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Failed to load history.</div>'
                        return
                    }
                    historyAppointments = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    if (historySubtitle) historySubtitle.textContent = (historyAppointments[0] ? personLabel(historyAppointments[0].patient) : 'Patient #' + patientId) + ' - ' + historyAppointments.length + ' appointment(s)'
                    renderHistory()
                })
                .catch(function () {
                    if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Network error loading history.</div>'
                })
        }

        function renderHistory() {
            if (!historyBody) return
            var filtered = historyAppointments.slice()

            var selDateFrom = historyDateFrom ? historyDateFrom.value : ''
            var selDateTo = historyDateTo ? historyDateTo.value : ''
            var selStatus = historyStatus ? historyStatus.value : ''
            var selType = historyType ? historyType.value : ''

            if (selDateFrom) filtered = filtered.filter(function (a) { return (a.appointment_datetime || '').slice(0, 10) >= selDateFrom })
            if (selDateTo) filtered = filtered.filter(function (a) { return (a.appointment_datetime || '').slice(0, 10) <= selDateTo })
            if (selStatus) filtered = filtered.filter(function (a) { return String(a.status || '') === selStatus })
            if (selType) filtered = filtered.filter(function (a) { return String(a.appointment_type || '') === selType })

            filtered.sort(function (a, b) {
                return ((b.appointment_datetime || '') > (a.appointment_datetime || '')) ? 1 : -1
            })

            if (!filtered.length) {
                historyBody.innerHTML = '<div class="flex flex-col items-center justify-center gap-2 py-12 px-4 text-center"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">No matching appointments</div><div class="text-[0.78rem] text-slate-500 max-w-xs">Try changing the filters above.</div></div>'
                return
            }

            var html = ''
            filtered.forEach(function (a) {
                var dt = a.appointment_datetime ? mhoFormatDateTime(a.appointment_datetime) : '-'
                var doctor = personLabel(a.doctor, '-')
                html += '<div class="rounded-xl border border-slate-200 bg-white p-3 transition-all hover:border-green-300 hover:shadow-[0_6px_18px_rgba(22,163,74,0.08)] cursor-pointer admin-history-row" data-appointment-id="' + a.appointment_id + '">' +
                    '<div class="flex items-center justify-between gap-2 mb-1">' +
                        '<span class="text-[0.8rem] font-semibold text-slate-800">' + escapeHtml(dt) + '</span>' +
                        statusBadge(a.status) +
                    '</div>' +
                    '<div class="text-[0.75rem] text-slate-500 mb-2">' + (window.userProfileLink(a.doctor || { user_id: a.doctor_id }, 'doctor', doctor) || escapeHtml(doctor)) + ' · ' + escapeHtml(apptTypeLabel(a.appointment_type)) + '</div>' +
                    '<button type="button" class="text-[0.72rem] font-semibold text-green-700 hover:text-green-800 admin-history-details" data-appointment-id="' + a.appointment_id + '">View Details →</button>' +
                '</div>'
            })
            historyBody.innerHTML = html

            historyBody.querySelectorAll('.admin-history-details').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    var apptId = this.getAttribute('data-appointment-id')
                    loadAppointmentDetail(apptId)
                })
            })
            historyBody.querySelectorAll('.admin-history-row').forEach(function (row) {
                row.addEventListener('click', function () {
                    var apptId = this.getAttribute('data-appointment-id')
                    loadAppointmentDetail(apptId)
                })
            })
        }

        function loadAppointmentDetail(appointmentId) {
            if (!detailBody) return
            detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading details…</div>'
            apiFetch("{{ url('/api/appointments') }}/" + appointmentId, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () { return { ok: false, data: null } })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Failed to load details.</div>'
                        return
                    }
                    renderAppointmentDetail(result.data)
                })
                .catch(function () {
                    detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Network error loading details.</div>'
                })
        }

        function renderPrescriptions(appt) {
            var tx = appt.transaction || null
            if (!tx) return '<span class="text-slate-400">-</span>'
            var prescriptions = Array.isArray(tx.prescriptions) ? tx.prescriptions : []
            if (!prescriptions.length) return '<span class="text-slate-400">No prescriptions.</span>'
            var html = ''
            prescriptions.forEach(function (p) {
                html += '<div class="mb-3 last:mb-0">' +
                    '<div class="text-[0.72rem] text-slate-500 mb-1">' + (p.notes ? escapeHtml(p.notes) : '') + '</div>'
                var items = Array.isArray(p.items) ? p.items : []
                if (items.length) {
                    html += '<div class="space-y-1">'
                    items.forEach(function (item) {
                        var med = item.medicine || {}
                        // Medicines expose generic_name/brand_name (no medicine_name/name
                        // fields); item.medicine_name is a free-text snapshot fallback.
                        var medName = item.medicine_name || med.brand_name || med.generic_name || 'Medicine #' + (med.medicine_id || '')
                        var dosage = item.dosage || med.dosage || ''
                        var quantity = item.quantity || ''
                        var instructions = item.instructions || ''
                        html += '<div class="flex items-center justify-between gap-3 text-[0.78rem] bg-slate-50 rounded-lg px-2.5 py-1.5">' +
                            '<span class="text-slate-800 font-medium">' + escapeHtml(medName) + '</span>' +
                            '<span class="text-slate-500 text-[0.72rem] tabular-nums">' + escapeHtml(dosage ? dosage : '') + (dosage && quantity ? ' · ' : '') + escapeHtml(quantity ? 'x' + quantity : '') + '</span>' +
                        '</div>'
                        if (instructions) {
                            html += '<div class="text-[0.72rem] text-slate-400 pl-2.5">' + escapeHtml(instructions) + '</div>'
                        }
                    })
                    html += '</div>'
                }
                html += '</div>'
            })
            return html
        }

        function renderAppointmentDetail(appt) {
            if (!detailBody) return
            if (!appt) {
                detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>'
                if (detailStatusSelect) { detailStatusSelect.value = ''; detailStatusSelect.disabled = true }
                if (detailUpdateBtn) detailUpdateBtn.disabled = true
                return
            }
            var patient = appt.patient || {}
            var patientName = personLabel(patient, 'N/A')
            var dt = appt.appointment_datetime ? mhoFormatDateTime(appt.appointment_datetime) : '-'
            var tx = appt.transaction || null
            var services = Array.isArray(appt.services) ? appt.services : []
            var serviceRows = services.length ? services.map(function (s) {
                var sn = String(s && s.service_name ? s.service_name : '').trim()
                var sd = String(s && s.description ? s.description : '').trim()
                var sp = s && s.price != null ? '\u20B1' + String(s.price) : ''
                var text = sn
                if (sd) text += ' - ' + sd
                if (sp) text += ' : ' + sp
                return '<div class="text-[0.75rem] text-slate-800">' + escapeHtml(text) + '</div>'
            }).join('') : '<div class="text-[0.75rem] text-slate-400">-</div>'
            var amount = tx ? (tx.amount || 0) : 0
            var discountAmount = tx ? (tx.discount_amount || 0) : 0
            var discountType = tx ? (tx.discount_type || 'none') : 'none'
            var net = parseFloat(amount) - parseFloat(discountAmount)
            var diagnosis = tx ? (tx.diagnosis || '-') : '-'
            var treatment = tx ? (tx.treatment_notes || '-') : '-'

            var card = 'rounded-xl border border-slate-200 bg-white p-3.5'
            var cardTitle = 'text-[0.8rem] font-semibold text-slate-900 mb-2.5'

            var html = '<div class="space-y-3">' +
                (String(appt.status || '').toLowerCase() === 'completed' && tx ?
                    '<div class="text-right">' +
                        '<button type="button" class="inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700" onclick="window.openAdminConsultReceipt(\'' + String(tx.transaction_id || tx.id || '').replace(/'/g, "\\'") + '\')">Generate Consultation Summary</button>' +
                    '</div>' :
                '') +
                '<div class="' + card + '">' +
                    '<div class="' + cardTitle + '">Appointment</div>' +
                    '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' +
                        '<div class="text-slate-500">Patient</div>' +
                        '<div class="text-slate-800 font-medium">' + (window.userProfileLink(appt.patient, 'patient', patientName) || escapeHtml(patientName)) + '</div>' +
                        '<div class="text-slate-500">Date & Time</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(dt) + '</div>' +
                        '<div class="text-slate-500">Doctor</div>' +
                        '<div class="text-slate-800 font-medium">' + (window.userProfileLink(appt.doctor, 'doctor', personLabel(appt.doctor, '-')) || escapeHtml(personLabel(appt.doctor, '-'))) + '</div>' +
                        '<div class="text-slate-500">Type</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(apptTypeLabel(appt.appointment_type)) + '</div>' +
                        '<div class="text-slate-500">Status</div>' +
                        '<div>' + statusBadge(appt.status) + '</div>' +
                        '<div class="text-slate-500">Reason</div>' +
                        '<div class="text-slate-800">' + (appt.reason_for_visit ? escapeHtml(appt.reason_for_visit) : '<span class="text-slate-400">-</span>') + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="' + card + '">' +
                    '<div class="' + cardTitle + '">Services & Payment</div>' +
                    '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' +
                        '<div class="text-slate-500">Services</div>' +
                        '<div class="text-slate-800">' + serviceRows + '</div>' +
                        '<div class="text-slate-500">Gross Amount</div>' +
                        '<div class="text-slate-800 font-medium tabular-nums">₱' + escapeHtml(Number(amount).toFixed(2)) + '</div>' +
                        '<div class="text-slate-500">Discount (' + escapeHtml(discountType !== 'none' ? discountType.toUpperCase() : 'None') + ')</div>' +
                        '<div class="text-slate-800 tabular-nums">−₱' + escapeHtml(Number(discountAmount).toFixed(2)) + '</div>' +
                        '<div class="text-slate-500 font-semibold">Net</div>' +
                        '<div class="font-bold text-green-700 tabular-nums">₱' + escapeHtml(net.toFixed(2)) + '</div>' +
                        '<div class="text-slate-500">Payment Mode</div>' +
                        '<div class="text-slate-800">' + (tx ? escapeHtml(tx.payment_mode || '-') : '-') + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="' + card + '">' +
                    '<div class="' + cardTitle + '">Diagnosis & Treatment</div>' +
                    '<div class="text-[0.78rem] space-y-2.5">' +
                        '<div><span class="text-slate-500">Diagnosis</span><br><span class="text-slate-800">' + escapeHtml(diagnosis) + '</span></div>' +
                        '<div><span class="text-slate-500">Treatment notes</span><br><span class="text-slate-800">' + escapeHtml(treatment) + '</span></div>' +
                    '</div>' +
                '</div>' +
                '<div class="' + card + '">' +
                    '<div class="' + cardTitle + '">Prescriptions</div>' +
                    '<div class="text-[0.78rem]">' +
                        renderPrescriptions(appt) +
                    '</div>' +
                '</div>' +
            '</div>'
            detailBody.innerHTML = html

            // Enable status select
            var currentStatus = String(appt && appt.status ? appt.status : '').toLowerCase()
            if (detailStatusSelect) {
                detailStatusSelect.value = currentStatus
                detailStatusSelect.disabled = false
            }
            if (detailUpdateBtn) {
                detailUpdateBtn.disabled = false
            }
            // Store current appointment ID for status update
            window.__adminCurrentApptId = appt.appointment_id || appt.id || null
        }

        // ── Consultation Receipt Modal ──
        // The print route sits behind auth:sanctum, so a plain iframe src sends no
        // Authorization header and the modal renders the web login instead of the
        // document. The HTML is fetched with the bearer token and injected.
        function loadAdminConsultReceipt(frame, url) {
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

        window.openAdminConsultReceipt = function (txId) {
            if (!adminConsultReceiptModal || !adminConsultReceiptIframe || !txId) return
            adminConsultReceiptModal.classList.remove('hidden')
            loadAdminConsultReceipt(adminConsultReceiptIframe, '{{ url('/print/consultations') }}/' + encodeURIComponent(String(txId)))
        }

        function closeAdminConsultReceipt() {
            if (!adminConsultReceiptModal) return
            adminConsultReceiptModal.classList.add('hidden')
            if (adminConsultReceiptIframe) adminConsultReceiptIframe.srcdoc = ''
        }

        // ── Consultation Receipt Modal events ──
        if (adminConsultReceiptCloseBtn) {
            adminConsultReceiptCloseBtn.addEventListener('click', closeAdminConsultReceipt)
        }
        if (adminConsultReceiptPrintBtn && adminConsultReceiptIframe) {
            adminConsultReceiptPrintBtn.addEventListener('click', function () {
                var iframeWin = adminConsultReceiptIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }
        if (adminConsultReceiptModal) {
            adminConsultReceiptModal.addEventListener('click', function (e) {
                if (e.target === adminConsultReceiptModal) closeAdminConsultReceipt()
            })
        }

        if (!window.__adminApptKeydownBound) {
            window.__adminApptKeydownBound = true
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && adminConsultReceiptModal && !adminConsultReceiptModal.classList.contains('hidden')) {
                    closeAdminConsultReceipt()
                }
            })
        }

        // ── Status update handler ──
        if (detailUpdateBtn) {
            detailUpdateBtn.addEventListener('click', function () {
                var apptId = window.__adminCurrentApptId
                if (!apptId) return
                var newStatus = detailStatusSelect ? detailStatusSelect.value : ''
                if (!newStatus) {
                    if (typeof showToast === 'function') showToast('Please select a status.', 'error')
                    return
                }
                detailUpdateBtn.disabled = true
                detailUpdateBtn.textContent = 'Updating...'
                apiFetch("{{ url('/api/appointments') }}/" + encodeURIComponent(apptId) + "/status", {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: newStatus })
                })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data }
                        }).catch(function () { return { ok: false, data: null } })
                    })
                    .then(function (r) {
                        if (!r.ok) {
                            if (typeof showToast === 'function') showToast(r.data && r.data.message ? r.data.message : 'Failed to update status.', 'error')
                            return
                        }
                        if (typeof showToast === 'function') showToast('Status updated successfully.', 'success')
                        loadAppointments()
                        loadAppointmentDetail(apptId)
                    })
                    .catch(function () {
                        if (typeof showToast === 'function') showToast('Network error.', 'error')
                    })
                    .finally(function () {
                        detailUpdateBtn.disabled = false
                        detailUpdateBtn.textContent = 'Update Status'
                    })
            })
        }

        // ── Modal event bindings ──
        if (historyClose) historyClose.addEventListener('click', closeHistoryModal)
        if (historyOverlay) {
            historyOverlay.addEventListener('click', function (e) {
                if (e.target === historyOverlay) closeHistoryModal()
            })
        }
        if (historyDateFrom) historyDateFrom.addEventListener('change', renderHistory)
        if (historyDateTo) historyDateTo.addEventListener('change', renderHistory)
        if (historyStatus) historyStatus.addEventListener('change', renderHistory)
        if (historyType) historyType.addEventListener('change', renderHistory)

        function loadDoctors() {
            apiFetch("{{ url('/api/doctors') }}?per_page=15", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    })
                })
                .then(function (result) {
                    if (!result.ok) return
                    doctors = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    renderDoctorOptions()
                })
                .catch(function () {})
        }

        function renderDoctorOptions() {
            if (!doctorSelect) return
            var selected = doctorSelect.value
            var html = '<option value="">All doctors</option>'
            doctors.forEach(function (d) {
                html += '<option value="' + d.user_id + '">' + escapeHtml(personLabel(d, 'Doctor #' + d.user_id)) + '</option>'
            })
            doctorSelect.innerHTML = html
            doctorSelect.value = selected
        }

        function loadAppointments(page) {
            if (!tableBody) return
            tableBody.innerHTML = apptSkeletonRows()
            showError('')
            page = page || 1
            apptCurrentPage = page

            // Filters are applied server-side and pagination is driven by the API,
            // so only the single current page is ever downloaded. The backend
            // deduplicates to the latest appointment per patient and returns the
            // status counters in the same response.
            var sortMode = (sortSelect && sortSelect.value === 'oldest') ? 'oldest' : 'latest'
            var qs = 'per_page=10&order=' + sortMode + '&unique_patients=1&with_counts=1&page=' + page

            if (dateFromInput && dateFromInput.value) qs += '&start_date=' + encodeURIComponent(dateFromInput.value)
            if (dateToInput && dateToInput.value) qs += '&end_date=' + encodeURIComponent(dateToInput.value)
            if (doctorSelect && doctorSelect.value) qs += '&doctor_id=' + encodeURIComponent(doctorSelect.value)
            if (typeSelect && typeSelect.value) qs += '&appointment_type=' + encodeURIComponent(typeSelect.value)
            if (statusSelect && statusSelect.value) qs += '&status=' + encodeURIComponent(statusSelect.value)
            var q = searchInput ? searchInput.value.trim() : ''
            if (q) qs += '&search=' + encodeURIComponent(q)

            apiFetch("{{ url('/api/appointments') }}?" + qs, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () { return { ok: false, data: null } })
                })
                .then(function (result) {
                    if (!result.ok) { renderAppointments(); return }
                    var d = result.data
                    appointments = Array.isArray(d.data) ? d.data : []
                    apptMeta = {
                        current_page: d.current_page || 1,
                        last_page: d.last_page || 1,
                        total: d.total || appointments.length,
                        // From/to drive the "Showing X–Y of Z" line; they come
                        // straight off the paginator.
                        per_page: d.per_page || 10,
                        from: d.from || 0,
                        to: d.to || 0
                    }
                    apptCurrentPage = d.current_page || page
                    apptCounts = (d.counts && typeof d.counts === 'object') ? d.counts : null
                    renderAppointments()
                })
                .catch(function () { renderAppointments() })
        }

        function renderAppointments() {
            if (!tableBody) return

            var rows = appointments || []
            updateApptCounterCards(rows)

            if (!rows.length) {
                tableBody.innerHTML = '<tr><td colspan="6" class="py-14 text-center"><div class="flex flex-col items-center justify-center gap-2 px-4"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">No appointments found</div><div class="text-[0.78rem] text-slate-500 max-w-xs">Try a different search or change the filters above.</div></div></td></tr>'
                renderApptPagination()
                return
            }

            var html = ''
            rows.forEach(function (a) {
                var dt = a.appointment_datetime ? mhoFormatDateTime(a.appointment_datetime) : '-'
                var patient = personLabel(a.patient, 'Patient #' + (a.patient_id || ''))
                var patientId = a.patient_id || (a.patient && a.patient.user_id) || ''
                var doctor = personLabel(a.doctor, 'Doctor #' + (a.doctor_id || ''))
                html += '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                    '<td class="py-3 px-3 text-[0.8rem] text-slate-700 whitespace-nowrap">' + escapeHtml(dt) + '</td>' +
                    '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                        '<span class="w-8 h-8 shrink-0 rounded-full bg-green-50 text-green-700 text-[0.68rem] font-semibold flex items-center justify-center">' + escapeHtml(initials(patient)) + '</span>' +
                        '<span class="text-[0.8rem] font-semibold text-slate-800 truncate max-w-[220px]">' + (window.userProfileLink(a.patient || { user_id: a.patient_id }, 'patient', patient) || escapeHtml(patient)) + '</span>' +
                    '</div></td>' +
                    '<td class="py-3 px-3 text-[0.8rem] text-slate-700">' + (window.userProfileLink(a.doctor || { user_id: a.doctor_id }, 'doctor', doctor) || escapeHtml(doctor)) + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden md:table-cell whitespace-nowrap">' + escapeHtml(apptTypeLabel(a.appointment_type)) + '</td>' +
                    '<td class="py-3 px-3">' + statusBadge(a.status) + '</td>' +
                    '<td class="py-3 px-3">' +
                        '<button type="button" class="admin-see-history inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40" data-patient-id="' + escapeHtml(patientId) + '" data-patient-name="' + escapeHtml(patient) + '">' +
                            'See Appointment History' +
                        '</button>' +
                    '</td>' +
                '</tr>'
            })
            tableBody.innerHTML = html

            tableBody.querySelectorAll('.admin-see-history').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var pid = this.getAttribute('data-patient-id')
                    var pname = this.getAttribute('data-patient-name')
                    openHistoryModal(pid, pname)
                })
            })
            renderApptPagination()
        }

        function updateApptCounterCards(rows) {
            function setCount(id, n) {
                var el = document.getElementById(id)
                if (el) el.textContent = Number(n || 0).toLocaleString('en-US')
            }
            if (apptCounts) {
                setCount('adminApptCountTotal', apptCounts.total)
                setCount('adminApptCountCompleted', apptCounts.completed)
                setCount('adminApptCountNoShow', apptCounts.no_show)
                setCount('adminApptCountCancelled', apptCounts.cancelled)
                return
            }
            var statuses = rows.map(function (a) { return String(a.status || '').toLowerCase() })
            setCount('adminApptCountTotal', rows.length)
            setCount('adminApptCountCompleted', statuses.filter(function (s) { return s === 'completed' }).length)
            setCount('adminApptCountNoShow', statuses.filter(function (s) { return s === 'no_show' }).length)
            setCount('adminApptCountCancelled', statuses.filter(function (s) { return s === 'cancelled' }).length)
        }

        // ── Appointments-per-day chart (same look as the dashboard line chart) ──
        var ADMIN_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
        var ADMIN_MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
        var ADMIN_CHART_GREEN = '#16a34a'

        function adminApptChartEsc(s) {
            return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;')
        }
        function adminApptNiceAxis(maxValue, targetTicks) {
            var max = Math.max(1, Math.ceil(maxValue))
            var steps = [1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000, 5000, 10000, 20000, 50000, 100000]
            var raw = max / Math.max(1, targetTicks)
            var step = steps[steps.length - 1]
            for (var i = 0; i < steps.length; i++) { if (steps[i] >= raw) { step = steps[i]; break } }
            return { step: step, top: Math.ceil(max / step) * step }
        }
        function adminApptLabelIndexes(count, target) {
            var out = []
            var stride = Math.max(1, Math.ceil(count / Math.max(1, target)))
            for (var i = count - 1; i >= 0; i -= stride) out.unshift(i)
            return out
        }
        function adminApptShortLabel(label) {
            var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(label || ''))
            if (!m) return String(label || '')
            return ADMIN_MONTHS_SHORT[parseInt(m[2], 10) - 1] + ' ' + m[3]
        }
        function adminApptLongLabel(label) {
            var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(label || ''))
            if (!m) return String(label || '')
            return ADMIN_MONTHS[parseInt(m[2], 10) - 1] + ' ' + parseInt(m[3], 10) + ', ' + m[1]
        }
        // Catmull-Rom -> cubic bezier for a smooth line; y is clamped to the
        // baseline so the curve never dips below zero.
        function adminApptSmoothPath(pts, baseY) {
            var d = 'M' + pts[0][0].toFixed(2) + ',' + pts[0][1].toFixed(2)
            for (var i = 0; i < pts.length - 1; i++) {
                var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2
                var c1y = Math.min(baseY, p1[1] + (p2[1] - p0[1]) / 6), c2y = Math.min(baseY, p2[1] - (p3[1] - p1[1]) / 6)
                d += ' C' + (p1[0] + (p2[0] - p0[0]) / 6).toFixed(2) + ',' + c1y.toFixed(2) + ' ' + (p2[0] - (p3[0] - p1[0]) / 6).toFixed(2) + ',' + c2y.toFixed(2) + ' ' + p2[0].toFixed(2) + ',' + p2[1].toFixed(2)
            }
            return d
        }

        function renderAdminApptDayChart(container, labels, values) {
            if (!container) return
            labels = labels || []
            values = (values || []).map(function (v) { var n = parseFloat(v); return isFinite(n) ? n : 0 })
            if (!values.length) {
                container.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.78rem] text-slate-500">No appointment data available yet.</div>'
                return
            }
            var w = Math.max(680, values.length * 92), h = 220
            var padL = 42, padR = 14, padT = 16, padB = 30
            var innerW = w - padL - padR, innerH = h - padT - padB
            var baseY = padT + innerH

            var maxVal = 0
            values.forEach(function (v) { if (v > maxVal) maxVal = v })
            var axis = adminApptNiceAxis(maxVal, 4)
            var top = axis.top
            function yFor(v) { return padT + (innerH - (v / top) * innerH) }
            function xFor(i) { return values.length > 1 ? padL + i * (innerW / (values.length - 1)) : padL + innerW / 2 }

            var parts = ['<defs><linearGradient id="adminApptDayGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + ADMIN_CHART_GREEN + '" stop-opacity="0.22"/><stop offset="1" stop-color="' + ADMIN_CHART_GREEN + '" stop-opacity="0"/></linearGradient></defs>']
            var tickCount = Math.max(1, Math.round(top / axis.step))
            for (var t = 0; t <= tickCount; t++) {
                var tickVal = t * axis.step
                var tickY = yFor(tickVal)
                parts.push('<line x1="' + padL + '" y1="' + tickY.toFixed(2) + '" x2="' + (w - padR) + '" y2="' + tickY.toFixed(2) + '" stroke="#e2e8f0" stroke-dasharray="' + (t === 0 ? '0' : '4 4') + '" />')
                parts.push('<text x="' + (padL - 8) + '" y="' + (tickY + 4).toFixed(2) + '" text-anchor="end" font-size="11" fill="#64748b">' + tickVal.toLocaleString('en-US') + '</text>')
            }
            adminApptLabelIndexes(values.length, 6).forEach(function (idx) {
                parts.push('<text x="' + xFor(idx).toFixed(2) + '" y="' + (baseY + 19) + '" text-anchor="middle" font-size="11" fill="#64748b">' + adminApptChartEsc(adminApptShortLabel(labels[idx])) + '</text>')
            })
            if (maxVal <= 0) {
                parts.push('<line x1="' + padL + '" y1="' + yFor(0).toFixed(2) + '" x2="' + (w - padR) + '" y2="' + yFor(0).toFixed(2) + '" stroke="' + ADMIN_CHART_GREEN + '" stroke-width="2.5" stroke-dasharray="6 5" stroke-linecap="round" />')
            } else {
                var pts = values.map(function (v, idx) { return [xFor(idx), yFor(v)] })
                var line = values.length > 1 ? adminApptSmoothPath(pts, baseY) : 'M' + pts[0][0] + ',' + pts[0][1]
                if (values.length > 1) {
                    parts.push('<path d="' + line + ' L' + pts[pts.length - 1][0].toFixed(2) + ',' + baseY + ' L' + pts[0][0].toFixed(2) + ',' + baseY + ' Z" fill="url(#adminApptDayGrad)" />')
                }
                parts.push('<path d="' + line + '" fill="none" stroke="' + ADMIN_CHART_GREEN + '" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round" />')
                var lp = pts[pts.length - 1]
                parts.push('<circle cx="' + lp[0].toFixed(2) + '" cy="' + lp[1].toFixed(2) + '" r="8" fill="' + ADMIN_CHART_GREEN + '" opacity="0.18" />')
                parts.push('<circle cx="' + lp[0].toFixed(2) + '" cy="' + lp[1].toFixed(2) + '" r="4" fill="#fff" stroke="' + ADMIN_CHART_GREEN + '" stroke-width="2.5" />')
            }
            // Clickable hover bands
            for (var b = 0; b < values.length; b++) {
                var left = b === 0 ? padL : (xFor(b - 1) + xFor(b)) / 2
                var right = b === values.length - 1 ? (w - padR) : (xFor(b) + xFor(b + 1)) / 2
                parts.push('<rect class="admin-appt-day-band" x="' + left.toFixed(2) + '" y="' + padT + '" width="' + Math.max(1, right - left).toFixed(2) + '" height="' + innerH +
                    '" fill="transparent" data-idx="' + b + '" data-label="' + adminApptChartEsc(adminApptLongLabel(labels[b])) + '" data-tip="' + values[b] + ' appointment' + (values[b] === 1 ? '' : 's') + '" />')
            }
            container.innerHTML =
                '<svg viewBox="0 0 ' + w + ' ' + h + '" style="height:100%;width:' + w + 'px;display:block" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Line chart of appointments per day">' +
                    '<style>.admin-appt-day-band{cursor:pointer}.admin-appt-day-band:hover{fill:rgba(22,163,74,0.07)}</style>' +
                    parts.join('') + '</svg>'

            // Tooltip
            var tip = document.getElementById('adminApptDayTip')
            if (!tip) {
                tip = document.createElement('div')
                tip.id = 'adminApptDayTip'
                tip.style.cssText = 'position:absolute;display:none;pointer-events:none;z-index:20;background:#16a34a;color:#fff;border-radius:10px;padding:6px 10px;font-size:0.72rem;line-height:1.35;font-weight:600;white-space:nowrap;box-shadow:0 10px 30px rgba(22,163,74,0.35)'
                container.appendChild(tip)
            }
            container.onmouseover = function (e) {
                var band = (e.target && e.target.closest) ? e.target.closest('.admin-appt-day-band') : null
                if (!band) return
                tip.innerHTML = '<div style="opacity:0.8;font-weight:500">' + band.getAttribute('data-label') + '</div><div>' + band.getAttribute('data-tip') + '</div>'
                tip.style.display = 'block'
                var cr = container.getBoundingClientRect()
                var x = Math.max(4, Math.min(e.clientX - cr.left - tip.offsetWidth / 2, cr.width - tip.offsetWidth - 4))
                tip.style.left = x + 'px'
                tip.style.top = Math.max(4, e.clientY - cr.top - tip.offsetHeight - 10) + 'px'
            }
            container.onmousemove = function (e) {
                if (tip.style.display !== 'block') return
                var cr = container.getBoundingClientRect()
                var x = Math.max(4, Math.min(e.clientX - cr.left - tip.offsetWidth / 2, cr.width - tip.offsetWidth - 4))
                tip.style.left = x + 'px'
                tip.style.top = Math.max(4, e.clientY - cr.top - tip.offsetHeight - 10) + 'px'
            }
            container.onmouseout = function (e) { tip.style.display = 'none' }
            container.onclick = function (e) {
                var band = (e.target && e.target.closest) ? e.target.closest('.admin-appt-day-band') : null
                if (!band || !container.contains(band)) return
                var day = band.getAttribute('data-label')
                var iso = labels[parseInt(band.getAttribute('data-idx'), 10)]
                if (dateFromInput) dateFromInput.value = iso
                if (dateToInput) dateToInput.value = iso
                var sub = document.getElementById('adminApptDayChartSubtitle')
                if (sub) sub.textContent = 'Showing ' + day + ' in the table below'
                reloadAppts()
            }
        }

        function loadAdminApptDayChart() {
            var el = document.getElementById('adminApptDayChart')
            if (!el) return
            var chartEl = document.getElementById('adminApptDayChart')
            var end = new Date()
            var start = new Date(end.getTime() - 13 * 24 * 60 * 60 * 1000)
            function iso(d) {
                var mm = String(d.getMonth() + 1).padStart(2, '0')
                var dd = String(d.getDate()).padStart(2, '0')
                return d.getFullYear() + '-' + mm + '-' + dd
            }
            function chartFailed() {
                chartEl.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.78rem] text-slate-500">Could not load this chart.</div>'
            }
            var params = { chart_type: 'appointmentsByDay', chart_start: iso(start), chart_end: iso(end) }
            if (typeof window.fetchDashboardData === 'function') {
                window.fetchDashboardData('chart', params).then(function (res) {
                    if (res && res.data && res.data.labels) renderAdminApptDayChart(chartEl, res.data.labels, res.data.values)
                    else chartFailed()
                }).catch(chartFailed)
            } else {
                chartFailed()
            }
        }

        function reloadAppts() {
            // Filters are sent to the API, so any change re-fetches just the first
            // page from the server - no more downloading the whole history.
            loadAppointments(1)
        }

        if (dateFromInput) dateFromInput.addEventListener('change', reloadAppts)
        if (dateToInput) dateToInput.addEventListener('change', reloadAppts)
        if (doctorSelect) doctorSelect.addEventListener('change', reloadAppts)
        if (typeSelect) typeSelect.addEventListener('change', reloadAppts)
        if (statusSelect) statusSelect.addEventListener('change', reloadAppts)
        if (sortSelect) sortSelect.addEventListener('change', reloadAppts)
        if (searchInput) searchInput.addEventListener('input', reloadAppts)

        var apptRefreshBtn = document.getElementById('adminApptRefreshBtn')
        if (apptRefreshBtn) {
            apptRefreshBtn.addEventListener('click', function () { loadAppointments(apptCurrentPage) })
        }

        loadDoctors()
        loadAppointments(1)
        try {
            var chartDate = new URLSearchParams(window.location.search).get('date')
            if (chartDate && dateFromInput) {
                var sub = document.getElementById('adminApptDayChartSubtitle')
                if (sub && dateFromInput.value) sub.textContent = 'Showing ' + dateFromInput.value + ' in the table below'
            }
        } catch (_) {}
        loadAdminApptDayChart()
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>