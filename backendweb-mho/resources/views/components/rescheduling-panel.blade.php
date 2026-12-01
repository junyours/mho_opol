@php
    $rescheduleRole = strtolower((string) ($role ?? 'admin'));
    $canOpenReschedulePanel = in_array($rescheduleRole, ['admin', 'receptionist'], true);

    $backdrop   = 'bg-slate-950/45 backdrop-blur-sm';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-800 whitespace-nowrap transition-colors hover:border-green-300 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap shadow-[0_6px_16px_rgba(22,163,74,0.25)] transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:shadow-none disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $iconBtn    = 'shrink-0 w-9 h-9 rounded-xl inline-flex items-center justify-center border border-slate-200 bg-white text-slate-500 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $closeBtn   = 'shrink-0 w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $calNav     = 'w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $step       = 'w-5 h-5 rounded-full bg-green-600 text-white text-[0.65rem] font-bold inline-flex items-center justify-center shrink-0';
@endphp

@if ($canOpenReschedulePanel)

{{-- ══ Main panel ══ --}}
<div id="headerRescheduleModal" class="hidden fixed inset-0 z-[85] items-center justify-center {{ $backdrop }} p-0 sm:p-6"
     role="dialog" aria-modal="true" aria-labelledby="headerRescheduleTitle">
    <div class="w-full max-w-6xl h-[100dvh] sm:h-[90dvh] {{ $modalCard }} sm:rounded-2xl rounded-none flex flex-col overflow-hidden bg-slate-50">

        {{-- Title bar --}}
        <div class="flex items-center justify-between gap-3 px-5 py-4 bg-white border-b border-slate-200 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 shrink-0 rounded-xl bg-green-600 text-white flex items-center justify-center">
                    <x-lucide-calendar class="w-[18px] h-[18px]" />
                </span>
                <div class="min-w-0">
                    <h2 id="headerRescheduleTitle" class="text-[1rem] font-semibold text-slate-900 truncate">Reassign &amp; Reschedule</h2>
                    <p class="text-xs text-slate-500 truncate">Pick a doctor, then move their patients to someone else or a new time.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span id="headerRescheduleUpdated" class="hidden md:inline text-[0.72rem] text-slate-400"></span>
                <button type="button" id="headerRescheduleRefresh" class="{{ $pillBtn }}" aria-label="Refresh rescheduling data">
                    <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                    <span class="hidden sm:inline">Refresh</span>
                </button>
                <button type="button" id="headerRescheduleClose" aria-label="Close rescheduling panel" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
        </div>

        {{-- Summary tiles --}}
        <div class="px-5 pt-4 shrink-0">
            <div id="headerRescheduleTotals" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5" aria-live="polite"></div>
        </div>

        <div id="headerRescheduleError" class="hidden mx-5 mt-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700 shrink-0" role="alert"></div>

        <div class="flex-1 min-h-0 flex flex-col lg:flex-row gap-4 p-5">
            {{-- Doctors --}}
            <div id="headerRescheduleListCol" class="w-full lg:flex lg:flex-col lg:w-[22rem] lg:flex-none shrink-0 max-h-[40dvh] lg:max-h-none min-h-0 overflow-hidden flex flex-col rounded-2xl border border-slate-200 bg-white">
                <div class="p-4 pb-3 shrink-0 space-y-3 border-b border-slate-100">
                    <h3 class="text-[0.85rem] font-semibold text-slate-900">Doctors on duty today</h3>
                    <div class="relative">
                        <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <label for="headerRescheduleSearch" class="sr-only">Search doctors</label>
                        <input type="search" id="headerRescheduleSearch" class="{{ $field }} h-10 pl-9" placeholder="Search name, specialty or room" autocomplete="off" />
                    </div>
                    <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100" role="group" aria-label="Filter doctors">
                        <button type="button" id="headerRescheduleFilterAll" aria-pressed="true">All</button>
                        <button type="button" id="headerRescheduleFilterAffected" aria-pressed="false">Needs attention</button>
                    </div>
                </div>
                <div id="headerRescheduleDoctors" class="flex-1 min-h-0 overflow-y-auto scrollbar-hidden p-3 space-y-2"></div>
            </div>

            {{-- Selected doctor --}}
            <div id="headerRescheduleDetail" class="flex-1 min-h-0 overflow-y-auto scrollbar-hidden rounded-2xl border border-slate-200 bg-white p-5"></div>

            {{-- Rescheduling one booked visit (takes the detail column's place) --}}
            <div id="headerRescheduleMove" class="hidden flex-1 min-h-0 flex-col rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 shrink-0 flex items-center gap-3">
                    <button type="button" id="headerMoveBack" aria-label="Back to the doctor's patients" class="{{ $iconBtn }}">
                        <x-lucide-arrow-left class="w-[16px] h-[16px]" />
                    </button>
                    <div class="flex-1 min-w-0">
                        <div id="headerMoveTitle" class="text-[0.95rem] font-semibold text-slate-900 truncate">Rescheduling</div>
                        <div id="headerMoveSubtitle" class="text-[0.78rem] text-slate-500 truncate">Choose a doctor, date and time.</div>
                    </div>
                    <button type="button" id="headerMoveRefresh" aria-label="Refresh available dates" class="{{ $iconBtn }}">
                        <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                    </button>
                </div>

                <div id="headerMoveError" class="hidden mx-4 mt-3 items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700" role="alert">
                    <span id="headerMoveErrorText"></span>
                    <button type="button" id="headerMoveRetry" class="shrink-0 inline-flex items-center h-8 px-3 rounded-lg bg-red-600 text-[0.75rem] font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40">Try again</button>
                </div>

                <div class="flex-1 min-h-0 overflow-y-auto scrollbar-hidden p-4">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="space-y-4">
                            <div>
                                <div class="flex items-center gap-2 mb-2"><span class="{{ $step }}">1</span><label for="headerMoveDoctor" class="text-[0.8rem] font-semibold text-slate-800">Doctor</label></div>
                                <select id="headerMoveDoctor" class="{{ $field }}"></select>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 mb-2"><span class="{{ $step }}">2</span><span class="text-[0.8rem] font-semibold text-slate-800">Date</span></div>
                                <div id="headerMoveNotice" class="hidden mb-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[0.75rem] leading-snug text-amber-800"></div>
                                <div class="rounded-xl border border-slate-200 p-3">
                                    <div class="flex items-center justify-between mb-2">
                                        <button type="button" id="headerMoveCalPrev" aria-label="Previous month" class="{{ $calNav }}"><x-lucide-chevron-left class="w-4 h-4" /></button>
                                        <div id="headerMoveCalMonth" class="text-[0.82rem] font-semibold text-slate-800" aria-live="polite"></div>
                                        <button type="button" id="headerMoveCalNext" aria-label="Next month" class="{{ $calNav }}"><x-lucide-chevron-right class="w-4 h-4" /></button>
                                    </div>
                                    <div class="grid grid-cols-7 gap-0.5 text-[0.72rem] text-slate-400 mb-1 text-center font-medium">
                                        <div>Su</div><div>Mo</div><div>Tu</div><div>We</div><div>Th</div><div>Fr</div><div>Sa</div>
                                    </div>
                                    <div id="headerMoveCalGrid" class="grid grid-cols-7 gap-0.5"></div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-2"><span class="{{ $step }}">3</span><span class="text-[0.8rem] font-semibold text-slate-800">Time</span></div>
                            <div id="headerMoveTimeBody" class="rounded-xl border border-slate-200 p-3 min-h-[8rem]">
                                <div class="text-center text-[0.78rem] text-slate-400 py-6">Pick a date to see available times.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 border-t border-slate-200 shrink-0 bg-white">
                    <p id="headerMoveSummary" class="hidden mb-2 text-[0.75rem] text-slate-600 text-center" aria-live="polite"></p>
                    <button type="button" id="headerMoveConfirm" class="{{ $btnPrimary }} w-full" disabled>Confirm reschedule</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ══ Target doctor picker for a transfer ══ --}}
<div id="headerRescheduleTargetOverlay" class="hidden fixed inset-0 z-[90] items-center justify-center {{ $backdrop }} p-4"
     role="dialog" aria-modal="true" aria-labelledby="headerRescheduleTargetTitle">
    <div class="w-full max-w-lg h-[72dvh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-slate-200 shrink-0">
            <div class="min-w-0">
                <h3 id="headerRescheduleTargetTitle" class="text-[0.95rem] font-semibold text-slate-900">Who should take these patients?</h3>
                <p id="headerRescheduleTargetSubtitle" class="text-xs text-slate-500">Choose the doctor who will take them over.</p>
            </div>
            <button type="button" id="headerRescheduleTargetCancel" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
        <div id="headerRescheduleTargetList" class="flex-1 min-h-0 overflow-y-auto scrollbar-hidden p-4 space-y-2"></div>
        <div class="px-5 py-4 border-t border-slate-200 shrink-0 flex justify-end">
            <button type="button" id="headerRescheduleTargetBack" class="{{ $btnGhost }}">Cancel</button>
        </div>
    </div>
</div>

{{-- ══ Confirmation ══ --}}
<div id="headerRescheduleConfirmOverlay" class="hidden fixed inset-0 z-[95] items-center justify-center {{ $backdrop }} p-4"
     role="alertdialog" aria-modal="true" aria-labelledby="headerRescheduleConfirmTitle" aria-describedby="headerRescheduleConfirmBody">
    <div class="w-full max-w-md max-h-[90dvh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 shrink-0">
            <h3 id="headerRescheduleConfirmTitle" class="text-[0.95rem] font-semibold text-slate-900">Confirm transfer</h3>
        </div>
        <div class="px-5 py-4 space-y-3 overflow-y-auto scrollbar-hidden">
            <div id="headerRescheduleConfirmError" class="hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700" role="alert"></div>
            <div id="headerRescheduleConfirmBody" class="text-[0.82rem] text-slate-700 space-y-2"></div>
            <div>
                <label for="headerRescheduleReason" class="{{ $label }}">Reason for the transfer</label>
                <select id="headerRescheduleReason" class="{{ $field }}">
                    <option value="doctor_unavailable">Doctor unavailable</option>
                    <option value="queue_balancing">Balancing queues</option>
                    <option value="other">Other</option>
                </select>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-slate-200 flex items-center justify-end gap-2 shrink-0">
            <button type="button" id="headerRescheduleConfirmCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="headerRescheduleConfirmGo" class="{{ $btnPrimary }}">Transfer patients</button>
        </div>
    </div>
</div>

<script>
;(function () {
    if (window.__reschedulingPanelBound) return
    window.__reschedulingPanelBound = true

    var OVERVIEW_URL = "{{ url('/api/rescheduling/overview') }}"
    var SUMMARY_URL = "{{ url('/api/rescheduling/summary') }}"
    var TRANSFER_URL = "{{ url('/api/rescheduling/transfer') }}"
    var DOCTORS_URL = "{{ url('/api/doctors') }}"
    var APPOINTMENTS_URL = "{{ url('/api/appointments') }}"
    var role = @json($rescheduleRole);
    var POLL_MS = 45000

    var SEG_BASE = 'h-8 rounded-lg text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 '
    var SEG_ON = 'bg-white text-slate-900 shadow-sm'
    var SEG_OFF = 'text-slate-500 hover:text-slate-800'

    function $(id) { return document.getElementById(id) }

    var state = {
        doctors: [], totals: null, selectedDoctorId: null, selectedAppointmentIds: [],
        pendingTargetId: null, search: '', onlyAffected: false, busy: false, loaded: false
    }

    var loadToken = 0
    var pollTimer = null
    var useSummary = true

    var moveDoctors = []
    var moveDoctorsLoaded = false
    var moveAppointmentId = null
    var moveBusy = false
    var movePicker = null
    var movePickerEl = null

    // ── Helpers ──
    function escapeHtml(input) {
        return String(input == null ? '' : input)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
    }
    function plural(n, one, many) { return n + ' ' + (n === 1 ? one : (many || one + 's')) }
    function initials(name) {
        var w = String(name || '').replace(/^dr\.?\s+/i, '').split(/\s+/).filter(Boolean)
        return ((w[0] ? w[0].charAt(0) : '') + (w.length > 1 ? w[w.length - 1].charAt(0) : '')).toUpperCase() || '?'
    }
    function fmtTime(v) {
        if (!v) return '-'
        return typeof window.mhoFormatTime === 'function' ? window.mhoFormatTime(v) : String(v)
    }
    function fmtDate(iso) {
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(iso || ''))
        if (!m) return String(iso || '')
        var d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]))
        return d.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' })
    }
    function api(path, options) {
        if (typeof window.apiFetch !== 'function') {
            return Promise.resolve({ ok: false, status: 0, json: function () { return Promise.resolve(null) } })
        }
        return window.apiFetch(path, options || { method: 'GET' })
    }
    function toast(message, type) {
        if (typeof window.showToast === 'function') window.showToast(message, type || 'success')
    }
    function showError(message) {
        var box = $('headerRescheduleError')
        if (!box) return
        box.textContent = message || ''
        box.classList.toggle('hidden', !message)
    }
    function setBadge(count) {
        var badge = $('headerRescheduleBadge')
        var btn = $('headerRescheduleButton')
        var value = Number(count) || 0
        if (badge) {
            badge.textContent = value > 99 ? '99+' : (value > 0 ? String(value) : '')
            badge.classList.toggle('hidden', value < 1)
        }
        if (btn) {
            btn.setAttribute('aria-label', value > 0
                ? 'Rescheduling panel, ' + plural(value, 'patient') + ' affected'
                : 'Rescheduling panel')
        }
    }

    function chip(text, tone) {
        var cls = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[0.7rem] font-semibold '
        if (tone === 'rose') cls += 'bg-rose-50 text-rose-700'
        else if (tone === 'amber') cls += 'bg-amber-50 text-amber-700'
        else if (tone === 'green') cls += 'bg-green-50 text-green-700'
        else cls += 'bg-slate-100 text-slate-600'
        return '<span class="' + cls + '">' + escapeHtml(text) + '</span>'
    }

    function emptyState(text, hint) {
        return '<div class="py-10 px-4 text-center"><p class="text-[0.82rem] font-semibold text-slate-600">' + escapeHtml(text) + '</p>'
            + (hint ? '<p class="mt-1 text-[0.75rem] text-slate-400">' + escapeHtml(hint) + '</p>' : '') + '</div>'
    }

    function doctorById(id) {
        for (var i = 0; i < state.doctors.length; i++) {
            if (String(state.doctors[i].doctor_id) === String(id)) return state.doctors[i]
        }
        return null
    }
    function selectedDoctor() { return doctorById(state.selectedDoctorId) }
    function queueRows(doctor) { return doctor && Array.isArray(doctor.queue_patients) ? doctor.queue_patients : [] }

    function sortQueue(rows) {
        return rows.slice().sort(function (a, b) {
            var ac = a.in_closed_window ? 0 : 1, bc = b.in_closed_window ? 0 : 1
            if (ac !== bc) return ac - bc
            var ap = a.priority_level || 5, bp = b.priority_level || 5
            if (ap !== bp) return ap - bp
            return String(a.time || '').localeCompare(String(b.time || ''))
        })
    }
    function isSelected(id) { return state.selectedAppointmentIds.map(String).indexOf(String(id)) !== -1 }
    function keepScroll(box, fn) {
        var top = box ? box.scrollTop : 0
        fn()
        if (box) box.scrollTop = top
    }

    // ── Dialog layers: Escape, focus trap, focus restore ──
    var layers = []
    function focusables(el) {
        return Array.prototype.filter.call(
            el.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'),
            function (n) { return !n.disabled && n.offsetParent !== null }
        )
    }
    function showLayer(el, opener) {
        if (!el) return
        el.classList.remove('hidden')
        el.classList.add('flex')
        layers = layers.filter(function (l) { return l.el !== el })
        layers.push({ el: el, opener: opener || document.activeElement })
        var first = focusables(el)[0]
        if (first) first.focus()
    }
    function hideLayer(el) {
        if (!el) return
        el.classList.add('hidden')
        el.classList.remove('flex')
        var opener = null
        layers = layers.filter(function (l) {
            if (l.el === el) { opener = l.opener; return false }
            return true
        })
        if (opener && document.contains(opener) && opener.focus) opener.focus()
    }
    function hideLayerKeepFocus(el) {
        if (!el) return
        el.classList.add('hidden')
        el.classList.remove('flex')
        layers = layers.filter(function (l) { return l.el !== el })
    }
    function isOpen(id) {
        var el = $(id)
        return !!el && !el.classList.contains('hidden')
    }

    // ── Summary tiles ──
    function tile(label, value, sub, tone) {
        var box = tone === 'rose' ? 'bg-rose-50 border-rose-200' : (tone === 'green' ? 'bg-green-50 border-green-200' : 'bg-white border-slate-200')
        var num = tone === 'rose' ? 'text-rose-700' : (tone === 'green' ? 'text-green-700' : 'text-slate-900')
        return '<div class="rounded-xl border px-3.5 py-2.5 ' + box + '">'
            + '<p class="text-[0.7rem] font-medium text-slate-500">' + escapeHtml(label) + '</p>'
            + '<p class="text-[1.4rem] leading-tight font-bold tabular-nums ' + num + '">' + escapeHtml(value) + '</p>'
            + '<p class="text-[0.7rem] text-slate-500 truncate">' + escapeHtml(sub || '\u00a0') + '</p></div>'
    }

    function renderTotals() {
        var box = $('headerRescheduleTotals')
        if (!box) return
        var t = state.totals
        if (!t) { box.innerHTML = ''; return }
        box.innerHTML =
            tile('Doctors on duty', t.doctors, t.unavailable > 0 ? plural(t.unavailable, 'doctor') + ' with closed hours' : 'All clinics open', 'slate')
            + tile('Waiting in queue', t.waiting, 'Walk-in patients', 'slate')
            + tile('Booked today', t.scheduled, 'Scheduled visits', 'slate')
            + (t.affected > 0
                ? tile('Patients affected', t.affected, 'Need to be moved', 'rose')
                : tile('Patients affected', 0, 'All clear', 'green'))
    }

    function visibleDoctors() {
        var q = state.search.trim().toLowerCase()
        return state.doctors
            .filter(function (d) {
                if (state.onlyAffected && !(d.affected_count > 0 || d.has_closed_window)) return false
                if (!q) return true
                return [d.name, d.designation, d.room_number].join(' ').toLowerCase().indexOf(q) !== -1
            })
            .map(function (d, i) { return { d: d, i: i } })
            .sort(function (a, b) {
                var x = (b.d.affected_count || 0) - (a.d.affected_count || 0)
                return x !== 0 ? x : a.i - b.i
            })
            .map(function (o) { return o.d })
    }

    function renderFilters() {
        var all = $('headerRescheduleFilterAll'), aff = $('headerRescheduleFilterAffected')
        if (all) { all.className = SEG_BASE + (state.onlyAffected ? SEG_OFF : SEG_ON); all.setAttribute('aria-pressed', state.onlyAffected ? 'false' : 'true') }
        if (aff) {
            var n = state.doctors.filter(function (d) { return d.affected_count > 0 || d.has_closed_window }).length
            aff.className = SEG_BASE + (state.onlyAffected ? SEG_ON : SEG_OFF)
            aff.setAttribute('aria-pressed', state.onlyAffected ? 'true' : 'false')
            aff.textContent = n > 0 ? 'Needs attention (' + n + ')' : 'Needs attention'
        }
    }

    function renderDoctors() {
        var box = $('headerRescheduleDoctors')
        if (!box) return
        renderFilters()

        if (!state.doctors.length) {
            box.innerHTML = emptyState('No doctor has clinic hours today.', 'Doctors appear here once they post clinic hours.')
            return
        }
        var list = visibleDoctors()
        if (!list.length) {
            box.innerHTML = emptyState(state.onlyAffected && !state.search ? 'No doctor needs attention right now.' : 'No doctors match your search.',
                state.search || state.onlyAffected ? 'Clear the search or filter to see everyone.' : '')
            return
        }

        keepScroll(box, function () {
            box.innerHTML = list.map(function (d) {
                var selected = String(d.doctor_id) === String(state.selectedDoctorId)
                var closed = !!d.has_closed_window

                var cls = 'w-full text-left rounded-xl border p-3 transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 '
                if (closed) cls += selected ? 'border-rose-400 bg-rose-50 ring-1 ring-rose-300' : 'border-rose-200 bg-white hover:bg-rose-50/50'
                else cls += selected ? 'border-green-500 bg-green-50/70 ring-1 ring-green-500' : 'border-slate-200 bg-white hover:border-green-300'

                var h = '<div class="flex items-center gap-3">'
                h += '<span class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center text-[0.75rem] font-bold ' + (closed ? 'bg-rose-100 text-rose-700' : 'bg-green-100 text-green-700') + '">' + escapeHtml(initials(d.name)) + '</span>'
                h += '<div class="min-w-0 flex-1"><p class="text-[0.84rem] font-semibold text-slate-900 truncate">' + escapeHtml(d.name) + '</p>'
                h += '<p class="text-[0.72rem] text-slate-500 truncate">' + escapeHtml(d.designation || 'No designation')
                if (d.room_number) h += ' &middot; ' + escapeHtml(d.room_number)
                h += '</p></div>' + (closed ? chip('Unavailable', 'rose') : chip('On duty', 'green')) + '</div>'

                h += '<div class="mt-2.5 flex flex-wrap items-center gap-1.5">'
                h += chip(d.queue_waiting + ' waiting', d.queue_waiting ? 'amber' : 'slate')
                h += chip(d.scheduled_count + ' booked', 'slate')
                if (d.affected_count > 0) h += chip(d.affected_count + ' affected', 'rose')
                h += '</div>'

                if (closed) h += '<p class="mt-1.5 text-[0.72rem] font-medium text-rose-600">Closed ' + escapeHtml(d.closed_window_label) + '</p>'
                else if (d.open_window_label) h += '<p class="mt-1.5 text-[0.72rem] text-slate-400">Clinic ' + escapeHtml(d.open_window_label) + '</p>'

                return '<button type="button" aria-pressed="' + (selected ? 'true' : 'false') + '" class="' + cls + '" data-doctor-id="' + escapeHtml(String(d.doctor_id)) + '">' + h + '</button>'
            }).join('')
        })
    }

    // ── Detail column ──
    function patientLinkHtml(row, extraClass) {
        var name = escapeHtml(row.patient_name)
        if (!row.patient_id || typeof window.userProfileLink !== 'function') return name
        return window.userProfileLink({ user_id: row.patient_id }, 'patient', row.patient_name, extraClass) || name
    }

    function queueRowHtml(row) {
        var checked = isSelected(row.appointment_id)
        var html = '<label class="flex items-center gap-3 rounded-xl border px-3 py-2.5 cursor-pointer transition-colors '
        if (checked) html += 'border-green-300 bg-green-50/60'
        else html += row.in_closed_window ? 'border-rose-200 bg-rose-50/50' : 'border-slate-200 bg-white hover:border-slate-300'
        html += '"><input type="checkbox" class="w-4 h-4 accent-green-600 shrink-0 rec-transfer-check" data-appointment-id="' + escapeHtml(String(row.appointment_id)) + '"' + (checked ? ' checked' : '') + ' />'
        if (row.queue_code) html += '<span class="shrink-0 min-w-[2.75rem] text-center rounded-lg bg-slate-100 px-2 py-1 text-[0.72rem] font-bold text-slate-600">' + escapeHtml(row.queue_code) + '</span>'
        html += '<span class="min-w-0 flex-1"><span class="block text-[0.82rem] font-semibold text-slate-800 truncate">' + patientLinkHtml(row) + '</span>'
        html += '<span class="flex flex-wrap items-center gap-1.5 mt-0.5">'
        if (row.service) html += '<span class="text-[0.72rem] text-slate-500 truncate">' + escapeHtml(row.service) + '</span>'
        if (row.priority_level && row.priority_level < 5) html += chip(row.priority_level === 1 ? 'Emergency' : 'Priority', 'rose')
        if (row.in_closed_window) html += chip('In closed hours', 'rose')
        html += '</span></span><span class="shrink-0 text-[0.72rem] text-slate-500">' + escapeHtml(fmtTime(row.time)) + '</span></label>'
        return html
    }

    function scheduledRowHtml(row) {
        var status = String(row.status || '')
        var html = '<div class="flex items-center gap-3 rounded-xl border px-3 py-2.5 '
        html += row.in_closed_window ? 'border-rose-200 bg-rose-50/50' : 'border-slate-200 bg-white'
        html += '"><span class="shrink-0 min-w-[4.25rem] text-[0.8rem] font-bold text-slate-700">' + escapeHtml(fmtTime(row.time)) + '</span>'
        html += '<div class="min-w-0 flex-1"><p class="text-[0.82rem] font-semibold text-slate-800 truncate">' + patientLinkHtml(row) + '</p>'
        html += '<div class="flex flex-wrap items-center gap-1.5 mt-0.5">'
        if (row.service) html += '<span class="text-[0.72rem] text-slate-500 truncate">' + escapeHtml(row.service) + '</span>'
        html += chip(status.charAt(0).toUpperCase() + status.slice(1), 'slate')
        if (row.in_closed_window) html += chip('In closed hours', 'rose')
        html += '</div></div>'
        if (role === 'receptionist') {
            html += '<button type="button" aria-label="Reschedule ' + escapeHtml(row.patient_name || 'patient') + '" class="shrink-0 inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border ' + (row.in_closed_window ? 'border-rose-300 bg-white text-rose-700 hover:bg-rose-50' : 'border-green-200 bg-green-50 text-green-700 hover:bg-green-100') + ' text-[0.75rem] font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 rec-open-reschedule" data-appointment-id="' + escapeHtml(String(row.appointment_id)) + '">Reschedule</button>'
        }
        return html + '</div>'
    }

    function sectionHead(title, hint, right) {
        return '<div class="flex flex-wrap items-center justify-between gap-2 mb-2.5"><div><h4 class="text-[0.85rem] font-semibold text-slate-900">' + title + '</h4>'
            + (hint ? '<p class="text-[0.72rem] text-slate-500">' + hint + '</p>' : '') + '</div>' + (right || '') + '</div>'
    }

    function renderDetail() {
        var box = $('headerRescheduleDetail')
        if (!box) return

        var doctor = selectedDoctor()
        if (!doctor) {
            box.innerHTML = emptyState('Pick a doctor on the left', 'Doctors with affected patients are listed first.')
            syncMoveViews()
            return
        }

        var doctorName = escapeHtml(doctor.name)
        if (doctor.doctor_id && typeof window.userProfileLink === 'function') {
            doctorName = window.userProfileLink({ user_id: doctor.doctor_id }, 'doctor', doctor.name) || doctorName
        }
        var queue = sortQueue(queueRows(doctor))
        var scheduled = Array.isArray(doctor.scheduled_patients) ? doctor.scheduled_patients : []

        var html = '<div class="flex items-center gap-3 flex-wrap">'
        html += '<span class="w-12 h-12 shrink-0 rounded-full flex items-center justify-center text-[0.9rem] font-bold ' + (doctor.has_closed_window ? 'bg-rose-100 text-rose-700' : 'bg-green-100 text-green-700') + '">' + escapeHtml(initials(doctor.name)) + '</span>'
        html += '<div class="min-w-0 flex-1"><h3 class="text-[1.05rem] font-semibold text-slate-900 truncate">' + doctorName + '</h3>'
        html += '<p class="text-[0.78rem] text-slate-500">' + escapeHtml(doctor.designation || 'No designation') + (doctor.room_number ? ' &middot; ' + escapeHtml(doctor.room_number) : '') + '</p></div>'
        html += '<div class="flex flex-wrap items-center gap-1.5">'
        html += doctor.available ? chip('On duty ' + doctor.open_window_label, 'green') : chip('No open clinic hours today', 'rose')
        if (doctor.has_closed_window) html += chip('Closed ' + doctor.closed_window_label, 'rose')
        html += '</div></div>'

        if (doctor.affected_count > 0) {
            html += '<div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[0.8rem] text-rose-800">'
            html += '<p class="font-semibold">' + plural(doctor.affected_count, 'patient') + ' affected by the closed hours ' + escapeHtml(doctor.closed_window_label) + '</p>'
            html += '<p class="mt-0.5 text-rose-700">' + doctor.queue_affected + ' in the walk-in queue, ' + doctor.scheduled_affected + ' booked.</p>'
            if (doctor.queue_affected > 0) {
                html += '<button type="button" id="headerRescheduleSelectAffected" class="mt-2.5 inline-flex items-center h-8 px-3 rounded-lg bg-rose-600 text-[0.75rem] font-semibold text-white hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/40">Select the ' + plural(doctor.queue_affected, 'affected walk-in') + '</button>'
            }
            if (doctor.scheduled_affected > 0) {
                html += '<p class="mt-2 text-rose-700">' + (role === 'receptionist' ? 'Use Reschedule on each booked visit below.' : 'Booked visits are rescheduled by the reception desk.') + '</p>'
            }
            html += '</div>'
        } else {
            html += '<div class="mt-4 rounded-xl border border-green-200 bg-green-50 px-4 py-2.5 text-[0.78rem] font-medium text-green-700">No patients need to be moved for this doctor.</div>'
        }

        // Walk-in queue
        var selectAll = doctor.queue_waiting > 0
            ? '<label class="inline-flex items-center gap-1.5 text-[0.75rem] font-semibold text-slate-600 cursor-pointer"><input type="checkbox" id="headerRescheduleSelectAll" class="w-4 h-4 accent-green-600" /> Select all</label>' : ''
        html += '<div class="mt-6">' + sectionHead('Walk-in queue &middot; ' + doctor.queue_waiting + ' waiting', 'Tick the patients you want to hand over to another doctor.', selectAll)
        html += doctor.queue_waiting
            ? '<div class="space-y-1.5">' + queue.map(queueRowHtml).join('') + '</div>'
            : '<div class="rounded-xl border border-dashed border-slate-200">' + emptyState('Nobody is waiting in this queue.') + '</div>'
        html += '</div>'

        // Booked appointments
        html += '<div class="mt-6">' + sectionHead('Booked today &middot; ' + doctor.scheduled_count, role === 'receptionist' ? 'Use Reschedule to change the doctor, date or time of a visit.' : '')
        html += doctor.scheduled_count
            ? '<div class="space-y-1.5">' + scheduled.map(scheduledRowHtml).join('') + '</div>'
            : '<div class="rounded-xl border border-dashed border-slate-200">' + emptyState('No booked appointments today.') + '</div>'
        html += '</div>'

        // Sticky action bar: always in reach while scrolling a long queue
        if (doctor.queue_waiting > 0) {
            html += '<div class="sticky bottom-0 -mx-5 -mb-5 mt-5 px-5 py-3 bg-white/95 backdrop-blur border-t border-slate-200 flex items-center justify-between gap-3 rounded-b-2xl">'
            html += '<span id="headerRescheduleSelCount" class="text-[0.78rem] font-medium text-slate-600"></span>'
            html += '<button type="button" id="headerRescheduleTransferBtn" class="' + 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap shadow-[0_6px_16px_rgba(22,163,74,0.25)] hover:bg-green-700 disabled:opacity-50 disabled:shadow-none disabled:cursor-not-allowed disabled:hover:bg-green-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40' + '" disabled>Move to another doctor</button></div>'
        }

        keepScroll(box, function () { box.innerHTML = html })
        syncTransferBar()
        syncMoveViews()
    }

    function syncTransferBar() {
        var btn = $('headerRescheduleTransferBtn')
        var all = $('headerRescheduleSelectAll')
        var label = $('headerRescheduleSelCount')
        if (!btn) return

        var total = queueRows(selectedDoctor()).length
        var count = state.selectedAppointmentIds.length

        btn.disabled = state.busy || count < 1
        btn.textContent = count < 1 ? 'Move to another doctor' : 'Move ' + count + ' to another doctor…'
        if (label) label.textContent = count < 1 ? 'No patients selected' : count + ' of ' + total + ' selected'
        if (all) {
            all.checked = total > 0 && count >= total
            all.indeterminate = count > 0 && count < total
        }
    }

    function renderAll() { renderTotals(); renderDoctors(); renderDetail() }

    function renderLoading() {
        var totals = $('headerRescheduleTotals'), doctors = $('headerRescheduleDoctors'), detail = $('headerRescheduleDetail')
        if (totals) totals.innerHTML = '<div class="skeleton h-[74px] rounded-xl"></div><div class="skeleton h-[74px] rounded-xl"></div><div class="skeleton h-[74px] rounded-xl"></div><div class="skeleton h-[74px] rounded-xl"></div>'
        if (doctors) doctors.innerHTML = '<div class="skeleton h-[96px] rounded-xl"></div><div class="skeleton h-[96px] rounded-xl"></div><div class="skeleton h-[96px] rounded-xl"></div>'
        if (detail) detail.innerHTML = '<div class="skeleton h-12 w-64 rounded-lg"></div><div class="skeleton h-40 w-full rounded-xl mt-5"></div><div class="skeleton h-40 w-full rounded-xl mt-5"></div>'
    }

    function renderFailure(message) {
        showError(message)
        var totals = $('headerRescheduleTotals'), doctors = $('headerRescheduleDoctors'), detail = $('headerRescheduleDetail')
        if (totals) totals.innerHTML = ''
        if (doctors) doctors.innerHTML = emptyState('The doctors on duty could not be loaded.')
        if (detail) {
            detail.innerHTML = '<div class="py-10 text-center"><p class="text-[0.8rem] font-medium text-slate-500">Check your connection, then try again.</p>'
                + '<button type="button" id="headerRescheduleRetry" class="mt-3 inline-flex items-center h-9 px-4 rounded-lg bg-green-600 text-[0.78rem] font-semibold text-white hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Try again</button></div>'
        }
    }

    function setUpdated() {
        var el = $('headerRescheduleUpdated')
        if (!el) return
        var n = new Date()
        var h = n.getHours() % 12 || 12
        el.textContent = 'Updated ' + h + ':' + ('0' + n.getMinutes()).slice(-2) + ' ' + (n.getHours() < 12 ? 'AM' : 'PM')
    }

    function pruneSelection() {
        var valid = queueRows(selectedDoctor()).map(function (row) { return String(row.appointment_id) })
        state.selectedAppointmentIds = state.selectedAppointmentIds.filter(function (id) { return valid.indexOf(String(id)) !== -1 })
    }

    function load(silent) {
        var mine = ++loadToken
        var refreshBtn = $('headerRescheduleRefresh')
        var icon = refreshBtn ? refreshBtn.querySelector('svg') : null
        if (icon) icon.classList.add('animate-spin')
        if (refreshBtn && !silent) refreshBtn.disabled = true

        function done() {
            if (mine !== loadToken) return
            var b = $('headerRescheduleRefresh')
            if (b) b.disabled = false
            var i = b ? b.querySelector('svg') : null
            if (i) i.classList.remove('animate-spin')
        }

        return api(OVERVIEW_URL, { method: 'GET' })
            .then(function (response) { return response.json() })
            .then(function (payload) {
                if (mine !== loadToken) return
                if (!payload || !Array.isArray(payload.doctors)) {
                    if (silent && state.loaded) { showError('Could not refresh. Showing the last data loaded.'); return }
                    renderFailure('Could not load the rescheduling data.')
                    return
                }

                state.doctors = payload.doctors || []
                state.totals = payload.totals || null
                state.loaded = true
                setBadge(state.totals ? state.totals.affected : 0)

                if (state.selectedDoctorId && !doctorById(state.selectedDoctorId)) {
                    state.selectedDoctorId = null
                    state.selectedAppointmentIds = []
                    if (closeMoveView()) toast('That doctor is no longer on duty today, so the reschedule was closed.', 'error')
                }
                pruneSelection()

                if (!state.selectedDoctorId && state.doctors.length) {
                    var flagged = state.doctors.filter(function (d) { return d.affected_count > 0 })
                    state.selectedDoctorId = (flagged.length ? flagged[0] : state.doctors[0]).doctor_id
                }

                showError('')
                setUpdated()
                renderAll()
            })
            .catch(function () {
                if (mine !== loadToken) return
                if (silent && state.loaded) { showError('Could not refresh. Showing the last data loaded.'); return }
                renderFailure('Network error while loading the rescheduling data.')
            })
            .then(done, done)
    }

    // ── Open / close ──
    function startPoll() {
        stopPoll()
        pollTimer = setInterval(function () {
            if (document.hidden || state.busy || moveAppointmentId) return
            if (isOpen('headerRescheduleTargetOverlay') || isOpen('headerRescheduleConfirmOverlay')) return
            load(true)
        }, POLL_MS)
    }
    function stopPoll() { if (pollTimer) { clearInterval(pollTimer); pollTimer = null } }

    function open(opener) {
        var modal = $('headerRescheduleModal')
        if (!modal) return
        state.selectedAppointmentIds = []
        showError('')
        if (!state.loaded) renderLoading()
        showLayer(modal, opener)
        load()
        startPoll()
    }

    function close() {
        closeTargetPicker()
        closeConfirm()
        closeMoveView()
        hideLayer($('headerRescheduleModal'))
        stopPoll()
    }

    // ── Transfer: target picker + confirmation ──
    function renderTargets() {
        var list = $('headerRescheduleTargetList')
        var subtitle = $('headerRescheduleTargetSubtitle')
        var source = selectedDoctor()
        if (!list || !source) return

        var count = state.selectedAppointmentIds.length
        if (subtitle) subtitle.textContent = 'Moving ' + plural(count, 'patient') + ' from ' + source.name + '. Only doctors with the same designation can take them.'

        var others = state.doctors.filter(function (d) { return String(d.doctor_id) !== String(source.doctor_id) })
        if (!others.length) { list.innerHTML = emptyState('No other doctor is on duty today.'); return }

        var rows = others.map(function (d) {
            var same = !!d.designation_key && d.designation_key === source.designation_key
            return { d: d, same: same, usable: same && !!d.available }
        })
        var usableRows = rows.filter(function (r) { return r.usable })
        var fewest = usableRows.length > 1 ? Math.min.apply(null, usableRows.map(function (r) { return r.d.queue_waiting })) : null

        rows.sort(function (a, b) {
            if (a.usable !== b.usable) return a.usable ? -1 : 1
            if (a.same !== b.same) return a.same ? -1 : 1
            return a.d.queue_waiting - b.d.queue_waiting
        })

        var html = rows.map(function (r) {
            var d = r.d
            var reason = !r.same ? 'Different designation' : (!d.available ? 'No open clinic hours today' : '')
            var cls = 'w-full text-left rounded-xl border p-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 '
            cls += r.usable ? 'border-slate-200 bg-white hover:border-green-400 hover:bg-green-50/40 cursor-pointer' : 'border-slate-200 bg-slate-50 opacity-60 cursor-not-allowed'

            var h = '<button type="button" class="' + cls + '" data-target-doctor-id="' + escapeHtml(String(d.doctor_id)) + '"' + (r.usable ? '' : ' disabled') + '>'
            h += '<div class="flex items-center gap-3"><span class="w-9 h-9 shrink-0 rounded-full bg-green-100 text-green-700 flex items-center justify-center text-[0.7rem] font-bold">' + escapeHtml(initials(d.name)) + '</span>'
            h += '<div class="min-w-0 flex-1"><p class="text-[0.82rem] font-semibold text-slate-900 truncate">' + escapeHtml(d.name) + '</p>'
            h += '<p class="text-[0.72rem] text-slate-500 truncate">' + escapeHtml(d.designation || 'No designation') + (d.room_number ? ' &middot; ' + escapeHtml(d.room_number) : '') + '</p></div>'
            h += '<div class="shrink-0 flex flex-col items-end gap-1">'
            if (r.usable && fewest !== null && d.queue_waiting === fewest) h += chip('Fewest waiting', 'green')
            h += chip(d.queue_waiting + ' waiting', d.queue_waiting ? 'amber' : 'slate') + '</div></div>'
            if (r.usable && d.open_window_label) h += '<p class="mt-1.5 text-[0.72rem] text-slate-400">Clinic ' + escapeHtml(d.open_window_label) + '</p>'
            if (!r.usable) h += '<p class="mt-1.5 text-[0.72rem] font-semibold text-slate-500">' + escapeHtml(reason) + '</p>'
            return h + '</button>'
        }).join('')

        if (!usableRows.length) {
            html = '<div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[0.75rem] text-amber-800">No doctor can take these patients right now. A doctor must share the same designation and have open clinic hours today.</div>' + html
        }
        list.innerHTML = html
    }

    function openTargetPicker(opener) {
        if (state.selectedAppointmentIds.length < 1) return
        renderTargets()
        showLayer($('headerRescheduleTargetOverlay'), opener)
    }
    function closeTargetPicker() {
        hideLayer($('headerRescheduleTargetOverlay'))
        state.pendingTargetId = null
    }

    function setConfirmError(message) {
        var box = $('headerRescheduleConfirmError')
        if (!box) return
        box.textContent = message || ''
        box.classList.toggle('hidden', !message)
    }

    function renderConfirm() {
        var body = $('headerRescheduleConfirmBody')
        var reason = $('headerRescheduleReason')
        var source = selectedDoctor()
        var target = doctorById(state.pendingTargetId)
        if (!body) return
        if (!source || !target) { body.innerHTML = ''; return }

        var count = state.selectedAppointmentIds.length
        var after = target.queue_waiting + count
        var moving = queueRows(source).filter(function (row) { return isSelected(row.appointment_id) })
        var names = moving.slice(0, 5).map(function (row) { return '<li>' + escapeHtml(row.patient_name) + '</li>' }).join('')
        if (moving.length > 5) names += '<li class="text-slate-500">and ' + (moving.length - 5) + ' more</li>'
        var urgent = moving.filter(function (row) { return row.priority_level && row.priority_level < 5 }).length

        body.innerHTML =
            '<p>Move <span class="font-semibold">' + plural(count, 'patient') + '</span> from <span class="font-semibold">'
            + escapeHtml(source.name) + '</span> to <span class="font-semibold">' + escapeHtml(target.name) + '</span>?</p>'
            + (names ? '<ul class="list-disc pl-5 text-slate-600 text-[0.78rem] space-y-0.5">' + names + '</ul>' : '')
            + '<p class="text-slate-500">' + escapeHtml(target.name) + ' has <span class="font-semibold text-slate-700">' + target.queue_waiting
            + '</span> waiting now and will have <span class="font-semibold text-slate-700">' + after + '</span> after this transfer.</p>'
            + (urgent > 0
                ? '<p class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[0.75rem] text-rose-700">' + plural(urgent, 'emergency or priority patient') + ' included. Make sure ' + escapeHtml(target.name) + ' is ready to see them.</p>'
                : '')

        if (reason) reason.value = source.has_closed_window ? 'doctor_unavailable' : 'queue_balancing'
        setConfirmError('')
    }

    function openConfirm(targetDoctorId, opener) {
        state.pendingTargetId = targetDoctorId
        renderConfirm()
        showLayer($('headerRescheduleConfirmOverlay'), opener)
    }
    function closeConfirm() {
        hideLayer($('headerRescheduleConfirmOverlay'))
        setConfirmError('')
    }

    function confirmTransfer() {
        var targetId = state.pendingTargetId
        var appointmentIds = state.selectedAppointmentIds.slice()
        var go = $('headerRescheduleConfirmGo')
        var reason = $('headerRescheduleReason')
        if (!targetId || appointmentIds.length < 1 || state.busy) return

        state.busy = true
        setConfirmError('')
        if (go) { go.disabled = true; go.textContent = 'Transferring…' }

        api(TRANSFER_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                appointment_ids: appointmentIds.map(Number),
                doctor_id: Number(targetId),
                reason: reason ? reason.value : 'other'
            })
        })
            .then(function (response) {
                return response.json()
                    .then(function (data) { return { ok: response.ok, data: data } })
                    .catch(function () { return { ok: response.ok, data: null } })
            })
            .then(function (result) {
                if (!result.ok) {
                    var message = result.data && result.data.message ? String(result.data.message) : 'The transfer could not be completed. Nothing was changed.'
                    setConfirmError(message)
                    toast(message, 'error')
                    return
                }
                var data = result.data || {}
                var moved = Number(data.transferred) || appointmentIds.length
                toast('Moved ' + plural(moved, 'patient') + ' to '
                    + (data.to_doctor && data.to_doctor.name ? data.to_doctor.name : 'the selected doctor') + '.', 'success')

                state.selectedAppointmentIds = []
                if (data.to_doctor && data.to_doctor.doctor_id) state.selectedDoctorId = data.to_doctor.doctor_id
                closeConfirm()
                closeTargetPicker()
                return load()
            })
            .catch(function () {
                setConfirmError('Network error while transferring patients. Nothing was changed.')
            })
            .then(function () {
                state.busy = false
                var btn = $('headerRescheduleConfirmGo')
                if (btn) { btn.disabled = false; btn.textContent = 'Transfer patients' }
                syncTransferBar()
            })
    }

    // ── Rescheduling one booked visit, inside the panel ──
    function syncMoveViews() {
        var moving = !!moveAppointmentId
        var view = $('headerRescheduleMove')
        var detail = $('headerRescheduleDetail')
        var list = $('headerRescheduleListCol')
        if (view) { view.classList.toggle('hidden', !moving); view.classList.toggle('flex', moving) }
        if (detail) detail.classList.toggle('hidden', moving)
        if (list) list.classList.toggle('hidden', moving)
        if (list && moving) list.classList.add('lg:flex')
    }

    function getPicker() {
        var sel = $('headerMoveDoctor')
        if (!sel || !window.mhoSchedulePicker) return null
        if (movePicker && movePickerEl === sel) return movePicker
        movePickerEl = sel
        movePicker = window.mhoSchedulePicker.create({
            doctorSelect: sel,
            notice: $('headerMoveNotice'),
            calGrid: $('headerMoveCalGrid'),
            calMonth: $('headerMoveCalMonth'),
            calPrev: $('headerMoveCalPrev'),
            calNext: $('headerMoveCalNext'),
            timeBody: $('headerMoveTimeBody'),
            confirmBtn: $('headerMoveConfirm'),
            doctors: function () { return moveDoctors }
        })
        return movePicker
    }

    function setMoveError(message) {
        var box = $('headerMoveError')
        var text = $('headerMoveErrorText')
        if (!box) return
        if (text) text.textContent = message || ''
        box.classList.toggle('hidden', !message)
        box.classList.toggle('flex', !!message)
    }

    function syncMoveSummary() {
        var picker = movePicker
        var btn = $('headerMoveConfirm')
        var sum = $('headerMoveSummary')
        var sel = $('headerMoveDoctor')
        if (!btn || moveBusy) return

        var date = picker && picker.state ? picker.state.selectedDate : null
        var time = picker && picker.state ? picker.state.selectedTime : null
        var ready = !!(moveAppointmentId && date && time && sel && sel.value)

        if (sum) {
            if (ready) {
                var doctorLabel = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : 'the selected doctor'
                sum.textContent = 'New visit: ' + doctorLabel + ' · ' + fmtDate(date) + ' · ' + fmtTime(time)
            }
            sum.classList.toggle('hidden', !ready)
        }
        btn.textContent = ready ? 'Reschedule to ' + fmtDate(date) + ', ' + fmtTime(time) : 'Confirm reschedule'
    }

    function loadMoveDoctors(force) {
        if (moveDoctorsLoaded && !force) return Promise.resolve(true)
        setMoveError('')
        var all = []

        function page(n) {
            return api(DOCTORS_URL + '?per_page=100&page=' + n, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, data: data } })
                })
                .then(function (res) {
                    if (!res.ok) throw new Error('doctors')
                    var d = res.data
                    var rows = d && Array.isArray(d.data) ? d.data : (Array.isArray(d) ? d : [])
                    all = all.concat(rows)
                    var last = d && d.last_page ? Number(d.last_page) : 1
                    if (n < last && n < 10) return page(n + 1)
                })
        }

        return page(1)
            .then(function () {
                if (!all.length) throw new Error('empty')
                moveDoctors = all
                moveDoctorsLoaded = true
                return true
            })
            .catch(function () {
                setMoveError('The list of doctors could not be loaded.')
                return false
            })
    }

    function renderMovePicker() {
        var picker = getPicker()
        if (!picker || !moveAppointmentId || !moveDoctors.length) return
        var current = null
        for (var i = 0; i < moveDoctors.length; i++) {
            if (String(moveDoctors[i].user_id) === String(state.selectedDoctorId)) { current = moveDoctors[i]; break }
        }
        picker.renderDoctorDropdown(moveDoctors, state.selectedDoctorId, current ? current.designation : '')
        picker.renderCalendar()
        picker.loadMonth()
        syncMoveSummary()
    }

    function closeMoveView() {
        var wasMoving = !!moveAppointmentId
        moveAppointmentId = null
        moveBusy = false
        if (movePicker) movePicker.reset()
        setMoveError('')
        var btn = $('headerMoveConfirm'), sum = $('headerMoveSummary')
        if (btn) btn.textContent = 'Confirm reschedule'
        if (sum) sum.classList.add('hidden')
        syncMoveViews()
        return wasMoving
    }

    function openMoveView(appointmentId) {
        var picker = getPicker()
        if (!picker || !appointmentId) return

        var doctor = selectedDoctor()
        var rows = doctor && Array.isArray(doctor.scheduled_patients) ? doctor.scheduled_patients : []
        var row = null
        for (var i = 0; i < rows.length; i++) {
            if (String(rows[i].appointment_id) === String(appointmentId)) { row = rows[i]; break }
        }
        if (!row) return

        moveAppointmentId = row.appointment_id
        var title = $('headerMoveTitle'), subtitle = $('headerMoveSubtitle')
        if (title) title.textContent = 'Rescheduling ' + String(row.patient_name || 'patient')
        if (subtitle) {
            var when = row.time ? 'Now ' + fmtTime(row.time) + ' with ' + doctor.name : ''
            var service = row.service ? String(row.service) : ''
            subtitle.textContent = when && service ? when + ' · ' + service : (when || service || 'Choose a doctor, date and time.')
        }

        showError('')
        picker.reset()
        syncMoveViews()
        renderMovePicker()
        loadMoveDoctors(false).then(function (ok) {
            if (ok && moveAppointmentId) renderMovePicker()
        })
        var back = $('headerMoveBack')
        if (back) back.focus()
    }

    function confirmMove() {
        var picker = getPicker()
        var sel = $('headerMoveDoctor')
        var btn = $('headerMoveConfirm')
        if (!moveAppointmentId || !picker || moveBusy) return
        var doctorId = sel ? sel.value : ''
        var dateIso = picker.state.selectedDate
        var timeStr = picker.state.selectedTime
        if (!doctorId || !dateIso || !timeStr) return

        function restore() {
            moveBusy = false
            if (!btn) return
            btn.disabled = false
            syncMoveSummary()
        }

        moveBusy = true
        if (btn) { btn.disabled = true; btn.textContent = 'Rescheduling…' }
        setMoveError('')

        api(APPOINTMENTS_URL + '/' + encodeURIComponent(moveAppointmentId), {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ doctor_id: doctorId, appointment_datetime: dateIso + ' ' + timeStr + ':00' })
        })
            .then(function (response) {
                return response.json()
                    .then(function (data) { return { ok: response.ok, data: data } })
                    .catch(function () { return { ok: response.ok, data: null } })
            })
            .then(function (result) {
                if (!result.ok) {
                    restore()
                    var message = result.data && result.data.message ? String(result.data.message) : 'Could not reschedule this appointment. Pick another time and try again.'
                    setMoveError(message)
                    toast(message, 'error')
                    return
                }
                moveBusy = false
                closeMoveView()
                toast('Appointment rescheduled to ' + fmtDate(dateIso) + ', ' + fmtTime(timeStr) + '.')
                load()
            })
            .catch(function () {
                restore()
                var message = 'Network error while rescheduling. Nothing was changed.'
                setMoveError(message)
                toast(message, 'error')
            })
    }

    // ── Badge ──
    function refreshBadge() {
        var url = useSummary ? SUMMARY_URL : OVERVIEW_URL
        api(url, { method: 'GET' })
            .then(function (response) {
                if (!response.ok && useSummary) { useSummary = false; return refreshBadge() }
                return response.json().then(function (p) {
                    if (!p) return
                    if (p.totals) setBadge(p.totals.affected)
                    else if (typeof p.affected === 'number') setBadge(p.affected)
                })
            })
            .catch(function () {})
    }

    function refocus(selector) {
        var el = document.querySelector(selector)
        if (el && el.focus) el.focus()
    }

    // ── Events: all delegated ──
    document.addEventListener('click', function (e) {
        var t = e.target
        if (!t || !t.closest) return

        if (t.id === 'headerRescheduleModal') { close(); return }
        if (t.id === 'headerRescheduleTargetOverlay') { closeTargetPicker(); return }
        if (t.id === 'headerRescheduleConfirmOverlay') { closeConfirm(); return }

        var hit
        if ((hit = t.closest('#headerRescheduleButton'))) { open(hit); return }
        if (t.closest('#headerRescheduleClose')) { close(); return }
        if (t.closest('#headerRescheduleRefresh')) {
            var rb = $('headerRescheduleRefresh')
            if (rb && !rb.disabled) { renderLoading(); load() }
            return
        }
        if (t.closest('#headerRescheduleRetry')) { renderLoading(); load(); return }

        if (t.closest('#headerRescheduleFilterAll')) { state.onlyAffected = false; renderDoctors(); return }
        if (t.closest('#headerRescheduleFilterAffected')) { state.onlyAffected = true; renderDoctors(); return }

        if (t.closest('#headerRescheduleDetail a[href]')) { close(); return }

        if ((hit = t.closest('#headerRescheduleDoctors [data-doctor-id]'))) {
            var chosen = hit.getAttribute('data-doctor-id')
            closeMoveView()
            state.selectedDoctorId = chosen
            state.selectedAppointmentIds = []
            renderAll()
            var detailBox = $('headerRescheduleDetail')
            if (detailBox) detailBox.scrollTop = 0
            refocus('#headerRescheduleDoctors [data-doctor-id="' + chosen + '"]')
            return
        }

        if (t.closest('#headerRescheduleSelectAffected')) {
            state.selectedAppointmentIds = queueRows(selectedDoctor())
                .filter(function (row) { return row.in_closed_window })
                .map(function (row) { return String(row.appointment_id) })
            renderDetail()
            refocus('#headerRescheduleTransferBtn')
            return
        }

        if (t.closest('#headerRescheduleTransferBtn')) { openTargetPicker(t.closest('#headerRescheduleTransferBtn')); return }
        if ((hit = t.closest('.rec-open-reschedule'))) { openMoveView(hit.getAttribute('data-appointment-id')); return }

        if (t.closest('#headerRescheduleTargetCancel') || t.closest('#headerRescheduleTargetBack')) { closeTargetPicker(); return }
        if ((hit = t.closest('#headerRescheduleTargetList [data-target-doctor-id]'))) {
            if (hit.disabled) return
            var targetId = hit.getAttribute('data-target-doctor-id')
            var opener = hit
            var pickerLayer = layers.filter(function (l) { return l.el.id === 'headerRescheduleTargetOverlay' })[0]
            if (pickerLayer) opener = pickerLayer.opener
            hideLayerKeepFocus($('headerRescheduleTargetOverlay'))
            openConfirm(targetId, opener)
            return
        }

        if (t.closest('#headerRescheduleConfirmCancel')) { closeConfirm(); return }
        if (t.closest('#headerRescheduleConfirmGo')) { confirmTransfer(); return }

        if (t.closest('#headerMoveBack')) { closeMoveView(); return }
        if (t.closest('#headerMoveRefresh')) { var p = getPicker(); if (p) p.loadMonth(); return }
        if (t.closest('#headerMoveRetry')) {
            loadMoveDoctors(true).then(function (ok) { if (ok && moveAppointmentId) renderMovePicker() })
            return
        }
        if (t.closest('#headerMoveConfirm')) { confirmMove(); return }
        if (t.closest('#headerMoveCalPrev')) {
            var pp = getPicker()
            if (pp) { pp.state.calDate.setMonth(pp.state.calDate.getMonth() - 1); pp.loadMonth() }
            return
        }
        if (t.closest('#headerMoveCalNext')) {
            var pn = getPicker()
            if (pn) { pn.state.calDate.setMonth(pn.state.calDate.getMonth() + 1); pn.loadMonth() }
            return
        }
        if ((hit = t.closest('#headerMoveCalGrid [data-date]'))) {
            var pc = getPicker()
            if (pc && !hit.disabled) pc.chooseDate(hit.getAttribute('data-date'))
            setTimeout(syncMoveSummary, 0)
            return
        }
        if ((hit = t.closest('#headerMoveTimeBody button[data-time]'))) {
            var pt = getPicker()
            if (pt) pt.selectTimeSlot(hit.getAttribute('data-time'))
            setTimeout(syncMoveSummary, 0)
        }
    })

    document.addEventListener('input', function (e) {
        var t = e.target
        if (t && t.id === 'headerRescheduleSearch') {
            state.search = t.value || ''
            renderDoctors()
        }
    })

    document.addEventListener('change', function (e) {
        var t = e.target
        if (!t || !t.closest) return

        var check = t.closest('.rec-transfer-check')
        if (check) {
            var id = String(check.getAttribute('data-appointment-id'))
            var index = state.selectedAppointmentIds.map(String).indexOf(id)
            if (check.checked) { if (index === -1) state.selectedAppointmentIds.push(id) }
            else if (index !== -1) state.selectedAppointmentIds.splice(index, 1)
            var rowLabel = check.closest('label')
            if (rowLabel) {
                rowLabel.classList.toggle('border-green-300', check.checked)
                rowLabel.classList.toggle('bg-green-50/60', check.checked)
            }
            syncTransferBar()
            return
        }

        if (t.id === 'headerRescheduleSelectAll') {
            var doctor = selectedDoctor()
            state.selectedAppointmentIds = t.checked && doctor
                ? queueRows(doctor).map(function (row) { return String(row.appointment_id) })
                : []
            renderDetail()
            refocus('#headerRescheduleSelectAll')
            return
        }

        if (t.id === 'headerMoveDoctor') {
            var picker = getPicker()
            if (!picker) return
            var confirmBtn = $('headerMoveConfirm'), timeBody = $('headerMoveTimeBody')
            picker.state.selectedDate = null
            picker.state.selectedTime = null
            if (confirmBtn) confirmBtn.disabled = true
            picker.renderCalendar()
            picker.loadMonth()
            if (timeBody) timeBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-6">Pick a date to see available times.</div>'
            syncMoveSummary()
        }
    })

    document.addEventListener('keydown', function (e) {
        var top = layers[layers.length - 1]
        if (!top) return

        if (e.key === 'Escape') {
            e.preventDefault()
            if (top.el.id === 'headerRescheduleConfirmOverlay') closeConfirm()
            else if (top.el.id === 'headerRescheduleTargetOverlay') closeTargetPicker()
            else if (moveAppointmentId) closeMoveView()
            else close()
            return
        }

        if (e.key !== 'Tab') return
        var f = focusables(top.el)
        if (!f.length) return
        var first = f[0], last = f[f.length - 1]
        if (!top.el.contains(document.activeElement)) { e.preventDefault(); first.focus(); return }
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus() }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus() }
    })

    document.addEventListener('header:refresh-badges', function () {
        if (isOpen('headerRescheduleModal')) { if (!moveAppointmentId) load(true) }
        else refreshBadge()
    })

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', refreshBadge)
    else refreshBadge()
})()
</script>
@endif