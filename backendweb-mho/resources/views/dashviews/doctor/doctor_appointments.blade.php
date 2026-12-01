<div class="bg-white border border-slate-200/70 rounded-2xl p-5">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-[0.95rem] font-semibold text-slate-900">My Appointments</h2>
        <span class="text-[0.72rem] text-slate-400 uppercase tracking-widest">Time &amp; days</span>
    </div>
    <p class="text-xs text-slate-500 mb-3">
        Review your upcoming and past appointments. Switch between the table and calendar views, or filter by date, status, or type.
    </p>

    <div id="doctorManageDateHeader" class="hidden mb-3 rounded-xl border border-green-200 bg-green-50/60 px-3.5 py-2 text-[0.78rem] font-semibold text-green-800"></div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
        <div class="flex flex-wrap items-center gap-2">
            <button id="doctorManageCalendarToggle" type="button" class="inline-flex items-center gap-2 h-9 px-4 rounded-xl border border-green-600 bg-green-600 text-white text-[0.78rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                <x-lucide-calendar class="w-[15px] h-[15px]" />
                <span id="doctorManageCalendarToggleText">Table view</span>
            </button>
            <button id="doctorManageTodayOnlyBtn" type="button" class="inline-flex items-center gap-2 h-9 px-4 rounded-xl border border-green-600 bg-green-600 text-white text-[0.78rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                Show today only
            </button>
            <button id="doctorManageClearFilterBtn" type="button" style="display:none" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-xl border border-red-200 bg-white text-[0.78rem] font-semibold text-red-700 transition-colors hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40">
                <x-lucide-x class="w-[14px] h-[14px]" />
                Clear filter
            </button>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" id="doctorManageRefreshBtn" class="inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>
    </div>

    <div class="grid gap-3 grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 items-end mb-4">
        <div class="sm:col-span-2 lg:col-span-4 min-w-0">
            <label for="doctorManageApptSearch" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Search</label>
            <input id="doctorManageApptSearch" type="text" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="Search by patient name or email">
        </div>
        <div class="lg:col-span-3 min-w-0">
            <label for="doctorManageServiceSearch" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Service</label>
            <div class="relative">
                <input id="doctorManageServiceSearch" type="text" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="All services" autocomplete="off">
                <input id="doctorManageServiceId" type="hidden">
                <div id="doctorManageServiceResults" class="hidden absolute left-0 right-0 top-full mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-[0_12px_30px_rgba(15,23,42,0.12)] max-h-64 overflow-y-auto overscroll-contain z-50"></div>
            </div>
        </div>
        <div class="lg:col-span-2 min-w-0">
            <label for="doctorManageSort" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Sort by date</label>
            <select id="doctorManageSort" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                <option value="latest">Latest first</option>
                <option value="oldest">Oldest first</option>
            </select>
        </div>
        <div class="lg:col-span-2 min-w-0">
            <label for="doctorManageStatus" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Status</label>
            <select id="doctorManageStatus" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                <option value="">All statuses</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
                <option value="no_show">No-show</option>
            </select>
        </div>
        <div class="lg:col-span-1 min-w-0">
            <label for="doctorManageType" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Type</label>
            <select id="doctorManageType" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                <option value="">All</option>
                <option value="scheduled">Scheduled</option>
                <option value="walk_in">Walk In</option>
            </select>
        </div>
    </div>

    {{-- Table view --}}
    <div id="doctorManageTableArea" class="hidden">
        <div class="{{ 'bg-white border border-slate-200/70 rounded-2xl' }} overflow-hidden">
            <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[420px]">
                <table class="min-w-[760px] w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            <th class="py-2.5 px-3 font-semibold text-left whitespace-nowrap rounded-l-lg">Date</th>
                            <th class="py-2.5 px-3 font-semibold text-left whitespace-nowrap">Time</th>
                            <th class="py-2.5 px-3 font-semibold text-left whitespace-nowrap">Patient</th>
                            <th class="py-2.5 px-3 font-semibold text-left whitespace-nowrap">Service</th>
                            <th class="py-2.5 px-3 font-semibold text-left whitespace-nowrap">Status</th>
                            <th class="py-2.5 px-3 font-semibold text-left whitespace-nowrap">Type</th>
                            <th class="py-2.5 px-3 font-semibold text-right whitespace-nowrap rounded-r-lg">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="doctorManageAppointmentTableBody"></tbody>
                </table>
            </div>
                  <div id="doctorManageAppointmentTableFooter" class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                <span id="doctorManageAppointmentMeta" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                <div id="doctorManagePagination" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>
        <pre id="doctorManageAppointmentResult" class="hidden mt-3 text-[0.68rem] text-slate-600 bg-slate-50 border border-line rounded-xl px-3 py-2 overflow-x-auto"></pre>
    </div>

    {{-- Calendar view --}}
    <div id="doctorManageCalendarArea">
        <div class="bg-white border border-slate-200/70 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between">
                <button id="doctorManageCalDatePrev" type="button" aria-label="Previous month" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border border-slate-200 bg-white text-slate-600 hover:text-slate-800">‹</button>
                <div id="doctorManageCalMonthLabel" class="text-[0.95rem] font-semibold text-slate-900"></div>
                <button id="doctorManageCalDateNext" type="button" aria-label="Next month" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border border-slate-200 bg-white text-slate-600 hover:text-slate-800">›</button>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-7 gap-1.5 text-[0.72rem] text-slate-500 mb-3 text-center font-medium">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div id="doctorManageCalDateGrid" class="grid grid-cols-7 grid-rows-[repeat(6,1fr)] gap-1.5 h-[520px]"></div>
            </div>
        </div>
    </div>
</div>

<!-- Doctor Patient History Modal -->
<div id="doctorManageHistoryOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex overflow-hidden">
        <!-- History list (left) -->
        <div class="w-1/2 border-r border-slate-200 flex flex-col min-h-0">
            <div id="doctorManageHistListSection" class="flex flex-col min-h-0 h-full">
                <div class="px-5 py-4 border-b border-line shrink-0 flex items-center justify-between">
                    <div>
                        <div class="text-[0.95rem] font-semibold text-slate-900">Patient History</div>
                        <div id="doctorManageHistSubtitle" class="text-[0.75rem] text-slate-500">Loading&hellip;</div>
                    </div>
                    <button type="button" id="doctorManageHistClose" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                        <x-lucide-x class="w-[18px] h-[18px]" />
                    </button>
                </div>
                <div class="px-5 py-3 border-b border-line shrink-0 grid grid-cols-5 gap-2">
                    <div>
                        <label class="block text-[0.72rem] font-medium text-slate-600 mb-1">Search</label>
                        <input id="doctorManageHistSearch" type="text" placeholder="Search&hellip;" class="w-full min-w-0 h-8 rounded-xl border border-slate-200 bg-white px-2 text-[0.7rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[0.72rem] font-medium text-slate-600 mb-1">Date range</label>
                        <div class="flex items-center gap-1">
                            <input id="doctorManageHistDateFrom" type="date" class="w-full min-w-0 h-8 rounded-xl border border-slate-200 bg-white px-2 text-[0.7rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" title="From date">
                            <span class="text-[0.7rem] text-slate-400">to</span>
                            <input id="doctorManageHistDateTo" type="date" class="w-full min-w-0 h-8 rounded-xl border border-slate-200 bg-white px-2 text-[0.7rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" title="To date">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[0.72rem] font-medium text-slate-600 mb-1">Status</label>
                        <select id="doctorManageHistStatus" class="w-full min-w-0 h-8 rounded-xl border border-slate-200 bg-white px-2 text-[0.7rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                            <option value="">All</option>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="no_show">No-show</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[0.72rem] font-medium text-slate-600 mb-1">Type</label>
                        <select id="doctorManageHistType" class="w-full min-w-0 h-8 rounded-xl border border-slate-200 bg-white px-2 text-[0.7rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                            <option value="">All</option>
                            <option value="walk_in">Walk In</option>
                            <option value="scheduled">Scheduled</option>
                        </select>
                    </div>
                </div>
                <div id="doctorManageHistBody" class="flex-1 overflow-y-auto p-3 space-y-2 scrollbar-hidden">
                    <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history&hellip;</div>
                </div>
                <div class="px-5 py-3 border-t border-line shrink-0 text-center">
                    <button id="doctorManageHistSeeMore" type="button" class="inline-flex items-center gap-1 px-4 py-1.5 rounded-xl border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-300 disabled:opacity-40 disabled:cursor-not-allowed transition-colors" disabled>See more</button>
                </div>
            </div>
            <!-- NO Change Appointment panel -->
        </div>
        <!-- Detail panel (right) with status actions -->
        <div id="doctorManageHistDetailPanel" class="w-1/2 flex flex-col min-h-0 bg-slate-50/50">
            <div class="px-5 py-4 border-b border-slate-200 shrink-0 flex items-center justify-between bg-white">
                <div class="text-[0.95rem] font-semibold text-slate-900">Appointment Details</div>
            </div>
            <div id="doctorManageHistDetailBody" class="flex-1 overflow-y-auto p-4 scrollbar-hidden">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>
            </div>
        </div>
    </div>
</div>

{{-- Consultation Receipt Modal --}}
<div id="doctorManageConsultReceiptModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Consultation Summary</div>
                <div id="doctorManageConsultReceiptSubtitle" class="text-[0.75rem] text-slate-500">Printable consultation summary.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="doctorManageConsultReceiptPrintBtn" class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="doctorManageConsultReceiptCloseBtn" class="inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    Close
                </button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="doctorManageConsultReceiptIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
        // ── Helper functions ──

        function escapeHtml(str) {
            var s = String(str == null ? '' : str)
            return s
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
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

        function apiFetch(path, options) {
            // Use the global window.apiFetch (includes Bearer token)
            if (typeof window.apiFetch === 'function') {
                return window.apiFetch(path, options || {})
            }
            if (!options) options = {}
            if (!options.headers) options.headers = {}
            options.headers['X-Requested-With'] = 'XMLHttpRequest'
            options.headers['Accept'] = 'application/json'
            var token = document.querySelector('meta[name="csrf-token"]')
            if (token) options.headers['X-CSRF-TOKEN'] = token.getAttribute('content')
            // Try to get Bearer token from localStorage like the global version
            var apiToken = null
            try { apiToken = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { apiToken = null }
            if (apiToken) options.headers['Authorization'] = 'Bearer ' + apiToken
            return fetch(path, options)
        }

        function normalizeText(value) {
            return String(value || '').trim().toLowerCase()
        }

        function formatLocalDateIso(dateObj) {
            var d = dateObj instanceof Date ? dateObj : new Date()
            var y = d.getFullYear()
            var m = String(d.getMonth() + 1).padStart(2, '0')
            var day = String(d.getDate()).padStart(2, '0')
            return String(y) + '-' + m + '-' + day
        }

        function safeIsoParts(iso) {
            var raw = String(iso || '').replace('T', ' ')
            if (raw.length >= 16) raw = raw.slice(0, 16)
            var datePart = raw.slice(0, 10)
            var timePart = raw.slice(11, 16)
            return { date: datePart, time: timePart }
        }

        function personName(person, fallback) {
            var parts = person ? [person.firstname, person.middlename, person.lastname] : []
            var name = parts.filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            return name || fallback || '-'
        }

        // The signed-in account, so a name never links back to its own profile.
        var apptCurrentUserId = {{ (int) (auth()->id() ?? 0) }}

        // Clickable name that opens the account's profile; the signed-in user's
        // own name stays plain text.
        function profileNameCell(person, role, label) {
            if (!person || person.user_id == null) return escapeHtml(label)
            if (apptCurrentUserId && String(person.user_id) === String(apptCurrentUserId)) return escapeHtml(label)
            if (typeof window.userProfileLink === 'function') {
                var link = window.userProfileLink(person, role, label)
                if (link) return link
            }
            return escapeHtml(label)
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

        function manageStatusLabel(appt) {
            var status = appt && appt.status ? String(appt.status) : ''
            if (!status) return ''
            if (status === 'confirmed') {
                if (appt && appt.check_in_time) return 'checked-in'
            }
            return status.replace(/_/g, ' ')
        }

        function manageRowHtml(appt) {
            if (!appt) return ''
            var id = appt.id || appt.appointment_id || ''
            var patient = appt.patient || {}
            var patientFallback = patient && patient.email ? String(patient.email) : ''
            var patientName = personName(patient, patientFallback)
            var when = safeIsoParts(appt && appt.appointment_datetime ? String(appt.appointment_datetime) : '')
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

            var apptTypeRaw = String(appt && appt.appointment_type ? appt.appointment_type : '').toLowerCase()
            var isWalkIn = apptTypeRaw === 'walk_in' || apptTypeRaw === 'walk-in' || apptTypeRaw === 'walk in'
            var apptTypeLabel = isWalkIn ? 'Walk In' : (apptTypeRaw === 'scheduled' ? 'Scheduled' : (apptTypeRaw || '-'))
            var typeClass = isWalkIn ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-purple-200 bg-purple-50 text-purple-700'
            var typeDisplay = apptTypeRaw ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] border ' + typeClass + '">' + escapeHtml(apptTypeLabel) + '</span>' : '-'

            return (
                '<tr class="border-b border-slate-300 last:border-0 hover:bg-slate-50/60 transition-colors" data-appointment-id="' + escapeHtml(id) + '">' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-700 whitespace-nowrap">' + escapeHtml(when.date || '-') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap tabular-nums">' + escapeHtml(when.time ? mhoFormatTime(when.time) : '-') + '</td>' +
                    '<td class="py-3 px-3 text-[0.8rem] font-semibold text-slate-800 break-words min-w-[12rem]">' + profileNameCell(patient, 'patient', patientName) + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 truncate max-w-[14rem]" title="' + escapeHtml(serviceText.replace(/"/g, '&quot;')) + '">' + escapeHtml(serviceText) + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap">' + statusDisplay + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap">' + typeDisplay + '</td>' +
                    '<td class="py-3 px-3 text-right whitespace-nowrap">' +
                        '<button type="button" class="manage-see-history-btn inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 whitespace-nowrap transition-colors" data-patient-id="' + escapeHtml(patient && patient.user_id != null ? patient.user_id : '') + '" data-patient-name="' + escapeHtml(patientName) + '">See details &amp; History</button>' +
                    '</td>' +
                '</tr>'
            )
        }

        function renderManageAppointments(list) {
            if (!manageTableBody) return
            var rows = Array.isArray(list) ? list : []
            if (!rows.length) {
                manageTableBody.innerHTML = '<tr><td colspan="7" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No appointments found.</span></div></td></tr>'
                             var pag = document.getElementById('doctorManagePagination')
                if (pag) pag.innerHTML = ''
                return
            }
            manageTableBody.innerHTML = rows.map(manageRowHtml).join('')
            renderManagePagination()
        }

            function renderManagePagination() {
            var pag = document.getElementById('doctorManagePagination')
            if (!pag) return
            if (manageTotal === 0 || manageLastPage <= 1) { pag.innerHTML = ''; return }
            var totalPages = manageLastPage
            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var html = '<button type="button" class="' + (manageCurrentPage === 1 ? btnDisabled : btnInactive) + '" data-manage-page="prev"' + (manageCurrentPage === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            var ws = Math.max(1, manageCurrentPage - Math.floor(manageVisibleCount / 2))
            var we = Math.min(ws + manageVisibleCount - 1, totalPages)
            if (we - ws + 1 < manageVisibleCount) ws = Math.max(1, we - manageVisibleCount + 1)
            if (ws > 1) {
                html += '<button type="button" class="' + btnInactive + '" data-manage-page="1">1</button>'
                if (ws > 2) html += '<span class="px-1 text-slate-400">…</span>'
            }
            for (var i = ws; i <= we; i++) {
                html += '<button type="button" class="' + (i === manageCurrentPage ? btnActive : btnInactive) + '" data-manage-page="' + i + '">' + i + '</button>'
            }
            if (we < totalPages) {
                if (we < totalPages - 1) html += '<span class="px-1 text-slate-400">…</span>'
                html += '<button type="button" class="' + btnInactive + '" data-manage-page="' + totalPages + '">' + totalPages + '</button>'
            }
            html += '<button type="button" class="' + (manageCurrentPage === totalPages ? btnDisabled : btnInactive) + '" data-manage-page="next"' + (manageCurrentPage === totalPages ? ' disabled' : '') + '>Next ›</button>'
            pag.innerHTML = html
            pag.querySelectorAll('button[data-manage-page]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var p = b.getAttribute('data-manage-page')
                    if (p === 'prev' && manageCurrentPage > 1) { manageCurrentPage-- }
                    else if (p === 'next' && manageCurrentPage < totalPages) { manageCurrentPage++ }
                    else if (p !== 'prev' && p !== 'next') { manageCurrentPage = parseInt(p, 10) }
                    else return
                    var fn = typeof loadManageAppointments === 'function' ? loadManageAppointments : null
                    if (fn) fn()
                })
            })
        }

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
            var total = Math.ceil(cells.length / 7) * 7
            while (cells.length < total) cells.push('')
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
            apiFetch("{{ url('/api/appointments') }}?start_date=" + encodeURIComponent(startDate) + "&end_date=" + encodeURIComponent(endDate) + "&per_page=200&doctor_id=" + encodeURIComponent(doctorId), { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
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
                    manageMonthAppointments = map
                    renderManageCalendar()
                })
                .catch(function () {
                    manageMonthAppointments = {}
                    renderManageCalendar()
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
            manageTableBody.innerHTML = '<tr><td colspan="7" class="py-4 text-center text-[0.78rem] text-slate-400">Loading appointments&hellip;</td></tr>'

            var baseUrl = "{{ url('/api/appointments') }}" + '?per_page=10'
            var order = manageSortSelect && manageSortSelect.value ? String(manageSortSelect.value) : 'latest'
            baseUrl += '&order=' + encodeURIComponent(order === 'oldest' ? 'oldest' : 'latest')

            var now = new Date()
            var startIso = ''
            var endIso = ''
            var hasDateFilter = false
            // An explicit range always wins over the calendar-day and
            // "today only" modes. A one-sided range is open-ended.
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
            // Show all dates mode: no start/end date so every appointment is returned
            if (hasDateFilter) {
                if (startIso) baseUrl += '&start_date=' + encodeURIComponent(startIso)
                if (endIso) baseUrl += '&end_date=' + encodeURIComponent(endIso)
            }

            // Always filter by the current doctor
            baseUrl += '&doctor_id=' + encodeURIComponent(doctorId)

            var search = manageSearchInput ? normalizeText(manageSearchInput.value) : ''
            if (search) baseUrl += '&search=' + encodeURIComponent(search)

            var serviceId = manageServiceId && manageServiceId.value ? parseInt(manageServiceId.value, 10) : 0
            if (serviceId) baseUrl += '&service_id=' + encodeURIComponent(serviceId)

            var statusFilter = manageStatusSelect && manageStatusSelect.value ? String(manageStatusSelect.value) : ''
            if (statusFilter) baseUrl += '&status=' + encodeURIComponent(statusFilter)

            var typeFilter = manageTypeSelect && manageTypeSelect.value ? String(manageTypeSelect.value) : ''
            if (typeFilter) baseUrl += '&appointment_type=' + encodeURIComponent(typeFilter)

            // The backend deduplicates to the latest appointment per patient and
            // paginates that result server-side, so only the single requested page
            // is ever downloaded and the response meta drives the pagination.
            baseUrl += '&unique_patients=1&page=' + encodeURIComponent(page)

            apiFetch(baseUrl, { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result.ok) {
                        finish({ data: [], current_page: page, last_page: 1, total: 0 })
                        return
                    }
                    if (!result.data || !Array.isArray(result.data.data)) {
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

                if (manageMeta) {
                    var scopeLabel = manageFilterDate ? manageFilterDate : (manageShowTodayOnly ? startIso : 'all dates')
                    manageMeta.textContent = manageTotal > 0
                        ? 'Showing ' + (((manageCurrentPage - 1) * 10) + 1) + '–' + Math.min(manageCurrentPage * 10, manageTotal) + ' of ' + manageTotal + ' · ' + scopeLabel
                        : 'No appointments'
                }
                setManageSubmitting(false)
            }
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

        function setManageSubmitting(isSubmitting) {
            var disabled = !!isSubmitting
            if (manageSortSelect) manageSortSelect.disabled = disabled
            if (manageStatusSelect) manageStatusSelect.disabled = disabled
            if (manageTypeSelect) manageTypeSelect.disabled = disabled
            if (manageRefreshBtn) manageRefreshBtn.disabled = disabled
            if (manageTodayOnlyBtn) manageTodayOnlyBtn.disabled = disabled
        }

        function showManageError(message) {
            if (message && typeof showToast === 'function') {
                showToast(message, 'error')
            }
        }

        function showManageSuccess(message) {
            if (message && typeof showToast === 'function') {
                showToast(message, 'success')
            }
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

        function updateManageTodayButton() {
            if (!manageTodayOnlyBtn) return
            manageTodayOnlyBtn.textContent = manageShowTodayOnly ? 'Show today only' : 'Show all dates'
            if (manageShowTodayOnly) {
                manageTodayOnlyBtn.classList.add('bg-green-600', 'text-white', 'border-green-600', 'hover:bg-green-700', 'hover:border-green-700')
                manageTodayOnlyBtn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
            } else {
                manageTodayOnlyBtn.classList.remove('bg-green-600', 'text-white', 'border-green-600', 'hover:bg-green-700', 'hover:border-green-700')
                manageTodayOnlyBtn.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
            }
        }

        function wordPrefixMatch(value, query) {
            var v = normalizeText(value || '')
            var q = normalizeText(query || '')
            if (!q) return true
            if (!v) return false
            if (v.indexOf(q) === 0) return true
            return v.split(/\s+/).some(function (part) { return part.indexOf(q) === 0 })
        }

        function openManageHistoryModal(patientId, patientName) {
            manageHistoryPatientId = patientId
            manageHistoryPage = 1
            manageHistoryTotalPages = 1
            manageHistoryAppointments = []
            if (manageHistSubtitle) manageHistSubtitle.textContent = patientName || 'Loading&hellip;'
            if (manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history&hellip;</div>'
            if (manageHistDetailBody) manageHistDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select an appointment to view details.</div>'
            if (manageHistSearch) manageHistSearch.value = ''
            if (manageHistDateFrom) manageHistDateFrom.value = ''
            if (manageHistDateTo) manageHistDateTo.value = ''
            if (manageHistStatus) manageHistStatus.value = ''
            if (manageHistType) manageHistType.value = ''
            if (manageHistSeeMore) manageHistSeeMore.disabled = true
            if (manageHistOverlay) {
                manageHistOverlay.classList.remove('hidden')
                manageHistOverlay.classList.add('flex')
            }
            loadManagePatientHistory(patientId)
        }

        function closeManageHistoryModal() {
            if (manageHistOverlay) {
                manageHistOverlay.classList.add('hidden')
                manageHistOverlay.classList.remove('flex')
            }
            manageHistoryPatientId = ''
            manageHistoryAppointments = []
        }

        function fetchManagePatientHistory(patientId, page, append) {
            if (!patientId || typeof apiFetch !== 'function') return Promise.resolve()
            var search = manageHistSearch ? encodeURIComponent(manageHistSearch.value.trim()) : ''
            var url = "{{ url('/api/appointments') }}?per_page=10&page=" + page + "&patient_id=" + encodeURIComponent(patientId)
            if (search) url += '&search=' + search
            return apiFetch(url, { method: 'GET' })
                .then(function (response) { return readResponse(response) })
                .then(function (result) {
                    if (!result || !result.ok || !result.data) {
                        if (!append && manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Failed to load history.</div>'
                        return
                    }
                    var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    var total = parseInt(result.data.total || result.data.count || result.data.length || 0, 10)
                    manageHistoryTotalPages = parseInt(result.data.last_page || Math.ceil(total / 10) || 1, 10)
                    if (append) {
                        manageHistoryAppointments = manageHistoryAppointments.concat(Array.isArray(raw) ? raw.slice() : [])
                    } else {
                        manageHistoryAppointments = Array.isArray(raw) ? raw.slice() : []
                    }
                    if (manageHistSubtitle) {
                        manageHistSubtitle.textContent = (manageHistSubtitle.textContent || '').replace(/\s*\(.*records.*\)/i, '') + ' (' + String(manageHistoryAppointments.length) + ' records' + (manageHistoryTotalPages > 1 ? ', ' + String(manageHistoryTotalPages) + ' pages' : '') + ')'
                    }
                    if (manageHistSeeMore) {
                        manageHistSeeMore.disabled = page >= manageHistoryTotalPages
                    }
                    renderManagePatientHistory()
                })
                .catch(function () {
                    if (!append) {
                        if (manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Network error.</div>'
                    }
                })
        }

        function loadManagePatientHistory(patientId) {
            if (!patientId || typeof apiFetch !== 'function') return
            manageHistoryPatientId = patientId
            manageHistoryPage = 1
            manageHistoryAppointments = []
            if (manageHistBody) manageHistBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history&hellip;</div>'
            if (manageHistSeeMore) manageHistSeeMore.disabled = true
            fetchManagePatientHistory(patientId, 1, false)
        }

        function loadMoreManagePatientHistory() {
            var nextPage = manageHistoryPage + 1
            if (nextPage > manageHistoryTotalPages) {
                if (manageHistSeeMore) manageHistSeeMore.disabled = true
                return
            }
            if (manageHistSeeMore) { manageHistSeeMore.disabled = true; manageHistSeeMore.textContent = 'Loading\u2026' }
            fetchManagePatientHistory(manageHistoryPatientId, nextPage, true).then(function () {
                manageHistoryPage = nextPage
                if (manageHistSeeMore) {
                    manageHistSeeMore.textContent = 'See more'
                    manageHistSeeMore.disabled = nextPage >= manageHistoryTotalPages
                }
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
                var w = safeIsoParts(a && a.appointment_datetime ? String(a.appointment_datetime) : '')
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
                    serviceInfo = serviceParts[0] + ' <span class="text-green-600 font-medium">...' + (serviceParts.length - 1) + ' more &rsaquo;</span>'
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
                        '<span class="text-[0.7rem] font-semibold text-green-700">View Details &rarr;</span>' +
                    '</button>'
                )
            }).join('')
        }

        function renderManageApptDetail(appt) {
            if (!appt || !manageHistDetailBody) {
                if (manageHistDetailBody) manageHistDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No appointment selected.</div>'
                return
            }

            var patient = appt.patient || {}
            var doctor = appt.doctor || {}
            var patientName = personName(patient, 'N/A')
            var doctorName = personName(doctor, 'N/A')
            var stLabel = manageStatusLabel(appt)
            var apptId = appt.id || appt.appointment_id || ''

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

            var dt = appt.appointment_datetime ? mhoFormatDateTime(appt.appointment_datetime) : '-'
            var tx = appt.transaction || null
            var services = Array.isArray(appt.services) ? appt.services : []
            var serviceRows = services.length ? services.map(function (s) {
                var sn = String(s && s.service_name ? s.service_name : '').trim()
                var sd = String(s && s.description ? s.description : '').trim()
                var sp = s && s.price != null ? '\u20B1' + String(s.price) : ''
                var parts = [sn]
                if (sd) parts.push(String(sd))
                if (sp) parts.push(sp)
                return '<div class="text-[0.7rem] text-slate-800">' + escapeHtml(parts.join(' - ')) + '</div>'
            }).join('') : '<div class="text-[0.72rem] text-slate-400">-</div>'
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
                            '<button type="button" class="text-[0.72rem] font-semibold text-green-700 hover:text-green-800 underline underline-offset-2" onclick="window.openManageConsultReceipt(\'' + String(txId).replace(/'/g, "\\'") + '\')">Generate Consultation Summary</button>' +
                        '</div>' :
                    '') +
                    '<div class="rounded-xl border border-slate-200 bg-white p-3">' +
                        '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Appointment</div>' +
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
                        '</div>' +
                    '</div>' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-3">' +
                        '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Services & Payment</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[0.78rem]">' +
                            '<div class="text-slate-500">Services</div>' +
                            '<div class="text-slate-800">' + serviceRows + '</div>' +
                            '<div class="text-slate-500">Gross Amount</div>' +
                            '<div class="text-slate-800 font-medium">\u20B1' + escapeHtml(Number(amount).toFixed(2)) + '</div>' +
                            '<div class="text-slate-500">Discount (' + escapeHtml(discountType !== 'none' ? discountType.toUpperCase() : 'None') + ')</div>' +
                            '<div class="text-slate-800">-\u20B1' + escapeHtml(Number(discountAmount).toFixed(2)) + '</div>' +
                            '<div class="text-slate-500 font-semibold">Net</div>' +
                            '<div class="text-slate-800 font-bold text-green-700">\u20B1' + escapeHtml(net.toFixed(2)) + '</div>' +
                            '<div class="text-slate-500">Payment Mode</div>' +
                            '<div class="text-slate-800">' + (tx ? escapeHtml(tx.payment_mode || '-') : '-') + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="rounded-xl border border-slate-200 bg-white p-3">' +
                        '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Diagnosis & Treatment</div>' +
                        '<div class="text-[0.78rem] space-y-2">' +
                            '<div><span class="text-slate-500">Diagnosis:</span><br><span class="text-slate-800">' + escapeHtml(diagnosis) + '</span></div>' +
                            '<div><span class="text-slate-500">Treatment Notes:</span><br><span class="text-slate-800">' + escapeHtml(treatment) + '</span></div>' +
                        '</div>' +
                    '</div>' +
                    '<div id="doctorManageHistPrescriptionsWrap" class="rounded-xl border border-slate-200 bg-white p-3">' +
                        '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Prescriptions & Medicines</div>' +
                        '<div class="text-[0.78rem] text-slate-400">Loading prescriptions&hellip;</div>' +
                    '</div>' +
                '</div>'

            if (txId && typeof apiFetch === 'function') {
                apiFetch("{{ url('/api/prescriptions') }}?per_page=20&transaction_id=" + encodeURIComponent(txId), { method: 'GET' })
                    .then(function (response) { return readResponse(response) })
                    .then(function (result) {
                        var wrap = document.getElementById('doctorManageHistPrescriptionsWrap')
                        if (!wrap) return
                        var items = (result && result.ok && result.data) ? (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])) : []
                        if (!items.length) {
                            wrap.innerHTML =
                                '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Prescriptions & Medicines</div>' +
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
                                    rxHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                                        '<td class="py-1 pr-2 font-medium">' + escapeHtml(it.medicine_name || '-') + '</td>' +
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
                            '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Prescriptions & Medicines</div>' +
                            rxHtml
                    })
                    .catch(function () {
                        var wrap = document.getElementById('doctorManageHistPrescriptionsWrap')
                        if (wrap) {
                            wrap.innerHTML =
                                '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Prescriptions & Medicines</div>' +
                                '<div class="text-[0.78rem] text-slate-500">Failed to load prescriptions.</div>'
                        }
                    })
            } else {
                var wrap = document.getElementById('doctorManageHistPrescriptionsWrap')
                if (wrap) {
                    wrap.innerHTML =
                        '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Prescriptions & Medicines</div>' +
                        '<div class="text-[0.78rem] text-slate-500">No info.</div>'
                }
            }
        }

        // ── Consultation Receipt Modal ──
        // The print route sits behind auth:sanctum, so a plain iframe src sends no
        // Authorization header and the modal renders the web login instead of the
        // document. The HTML is fetched with the bearer token and injected.
        function loadManageConsultReceipt(frame, url) {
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

        window.openManageConsultReceipt = function (txId) {
            if (!manageConsultReceiptModal || !manageConsultReceiptIframe || !txId) return
            manageConsultReceiptModal.classList.remove('hidden')
            loadManageConsultReceipt(manageConsultReceiptIframe, '{{ url('/print/consultations') }}/' + encodeURIComponent(String(txId)))
        }

        function closeManageConsultReceipt() {
            if (!manageConsultReceiptModal) return
            manageConsultReceiptModal.classList.add('hidden')
            if (manageConsultReceiptIframe) manageConsultReceiptIframe.srcdoc = ''
        }

        // ── Variable declarations ──
        var doctorId = {{ $currentUser?->user_id ?? 'null' }};

        var manageResult = document.getElementById('doctorManageAppointmentResult')
        var manageSearchInput = document.getElementById('doctorManageApptSearch')
        var manageServiceSearch = document.getElementById('doctorManageServiceSearch')
        var manageServiceId = document.getElementById('doctorManageServiceId')
        var manageServiceResults = document.getElementById('doctorManageServiceResults')
        var manageSortSelect = document.getElementById('doctorManageSort')
        var manageStatusSelect = document.getElementById('doctorManageStatus')
        var manageTypeSelect = document.getElementById('doctorManageType')
        var manageTableBody = document.getElementById('doctorManageAppointmentTableBody')
        var manageMeta = document.getElementById('doctorManageAppointmentMeta')
        var manageRefreshBtn = document.getElementById('doctorManageRefreshBtn')
        var manageTodayOnlyBtn = document.getElementById('doctorManageTodayOnlyBtn')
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
        var manageDateHeader = document.getElementById('doctorManageDateHeader')
        var manageClearFilterBtn = document.getElementById('doctorManageClearFilterBtn')
        var manageDateFromEl = document.getElementById('doctorManageDateFrom')
        var manageDateToEl = document.getElementById('doctorManageDateTo')

        var manageHistOverlay = document.getElementById('doctorManageHistoryOverlay')
        var manageHistClose = document.getElementById('doctorManageHistClose')
        var manageHistSubtitle = document.getElementById('doctorManageHistSubtitle')
        var manageHistBody = document.getElementById('doctorManageHistBody')
        var manageHistDetailBody = document.getElementById('doctorManageHistDetailBody')
        var manageHistSearch = document.getElementById('doctorManageHistSearch')
        var manageHistDateFrom = document.getElementById('doctorManageHistDateFrom')
        var manageHistDateTo = document.getElementById('doctorManageHistDateTo')
        var manageHistStatus = document.getElementById('doctorManageHistStatus')
        var manageHistType = document.getElementById('doctorManageHistType')
        var manageHistSeeMore = document.getElementById('doctorManageHistSeeMore')
        var manageHistoryPatientId = ''
        var manageHistoryAppointments = []
        var manageHistoryPage = 1
        var manageHistoryTotalPages = 1
        var manageHistorySearchTimer = null

        var manageConsultReceiptModal = document.getElementById('doctorManageConsultReceiptModal')
        var manageConsultReceiptIframe = document.getElementById('doctorManageConsultReceiptIframe')
        var manageConsultReceiptPrintBtn = document.getElementById('doctorManageConsultReceiptPrintBtn')
        var manageConsultReceiptCloseBtn = document.getElementById('doctorManageConsultReceiptCloseBtn')

        var manageCalMonth = new Date()
        manageCalMonth.setDate(1)
        var manageMonthAppointments = {}
        var manageCalMonthLabel = document.getElementById('doctorManageCalMonthLabel')
        var manageCalDateGrid = document.getElementById('doctorManageCalDateGrid')
        var manageCalDatePrev = document.getElementById('doctorManageCalDatePrev')
        var manageCalDateNext = document.getElementById('doctorManageCalDateNext')
        var manageTableArea = document.getElementById('doctorManageTableArea')
        var manageCalendarArea = document.getElementById('doctorManageCalendarArea')
        var manageCalendarToggle = document.getElementById('doctorManageCalendarToggle')
        var manageCalendarToggleText = document.getElementById('doctorManageCalendarToggleText')
        var manageShowCalendar = true

        // ── Event listeners ──

        // Search input (debounced 250ms)
        if (manageSearchInput) {
            manageSearchInput.addEventListener('input', function () {
                if (manageSearchTimer) clearTimeout(manageSearchTimer)
                manageSearchTimer = setTimeout(function () {
                    manageCurrentPage = 1
                    loadManageAppointments()
                }, 250)
            })
        }

        // Service search focus/input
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

        // Service results click (select service)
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

        // Sort select change
        if (manageSortSelect) {
            manageSortSelect.addEventListener('change', function () {
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        // Status select change
        if (manageStatusSelect) {
            manageStatusSelect.addEventListener('change', function () {
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        // Type select change
        if (manageTypeSelect) {
            manageTypeSelect.addEventListener('change', function () {
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        // Refresh button click
        if (manageRefreshBtn) {
            manageRefreshBtn.addEventListener('click', function () {
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        // Today only button click
        if (manageTodayOnlyBtn) {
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
                updateManageTodayButton()
                manageCurrentPage = 1
                loadManageAppointments()
            })
        }

        // ── Patient History Modal event listeners ──

        // History search (debounced 300ms)
        if (manageHistSearch) {
            manageHistSearch.addEventListener('input', function () {
                if (manageHistorySearchTimer) clearTimeout(manageHistorySearchTimer)
                manageHistorySearchTimer = setTimeout(function () {
                    if (manageHistoryPatientId) loadManagePatientHistory(manageHistoryPatientId)
                }, 300)
            })
        }

        // History date/status/type filter changes - reload from page 1
        function reloadManagePatientHistory() {
            if (manageHistoryPatientId) loadManagePatientHistory(manageHistoryPatientId)
        }
        if (manageHistDateFrom) manageHistDateFrom.addEventListener('change', reloadManagePatientHistory)
        if (manageHistDateTo) manageHistDateTo.addEventListener('change', reloadManagePatientHistory)
        if (manageHistStatus) manageHistStatus.addEventListener('change', reloadManagePatientHistory)
        if (manageHistType) manageHistType.addEventListener('change', reloadManagePatientHistory)

        // See more button
        if (manageHistSeeMore) {
            manageHistSeeMore.addEventListener('click', function () {
                if (manageHistSeeMore.disabled) return
                loadMoreManagePatientHistory()
            })
        }

        // Consultation Receipt Modal events
        if (manageConsultReceiptCloseBtn) {
            manageConsultReceiptCloseBtn.addEventListener('click', closeManageConsultReceipt)
        }
        if (manageConsultReceiptPrintBtn && manageConsultReceiptIframe) {
            manageConsultReceiptPrintBtn.addEventListener('click', function () {
                var iframeWin = manageConsultReceiptIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }
        if (manageConsultReceiptModal) {
            manageConsultReceiptModal.addEventListener('click', function (e) {
                if (e.target === manageConsultReceiptModal) closeManageConsultReceipt()
            })
        }
        if (!window.__doctorApptsKeydownBound) {
            window.__doctorApptsKeydownBound = true
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && manageConsultReceiptModal && !manageConsultReceiptModal.classList.contains('hidden')) {
                    closeManageConsultReceipt()
                }
            })
        }

        // Calendar toggle click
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

        // Calendar prev/next month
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

        // Calendar date grid click (select date to filter)
        if (manageCalDateGrid) {
            manageCalDateGrid.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('button[data-date]') : null
                if (!btn || btn.disabled) return
                var dateIso = btn.getAttribute('data-date') || ''
                if (!dateIso) return
                manageFilterDate = dateIso
                // The calendar day drives the filter, so an explicit range is cleared.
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

        // Clear filter button click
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

        // ── Date range filter ──
        function manageDateRangeChanged() {
            // An explicit range overrides the calendar-day and "today only" modes.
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

        // See Details button click (delegated on table body)
        if (manageTableBody) {
            manageTableBody.addEventListener('click', function (e) {
                var btn = e.target.closest('.manage-see-history-btn')
                if (btn) {
                    var pid = btn.getAttribute('data-patient-id')
                    var pname = btn.getAttribute('data-patient-name')
                    if (pid) openManageHistoryModal(pid, pname)
                }
            })
        }

        // History item click (delegated on history body)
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

        // Click outside service results to close
        if (!window.__doctorApptsClickBound) {
            window.__doctorApptsClickBound = true
            document.addEventListener('click', function (e) {
                if (!manageServiceResults || !manageServiceSearch) return
                if (manageServiceSearch.contains(e.target) || manageServiceResults.contains(e.target)) return
                manageServiceResults.classList.add('hidden')
            })
        }

        // ── Initial Load ──
        updateManageTodayButton()
        loadManageAppointments()
        loadManageMonthAppointments()

        // Calendar starts ON by default
        manageShowCalendar = true
        manageTableArea.classList.add('hidden')
        manageCalendarArea.classList.remove('hidden')
        if (manageCalendarToggle) {
            manageCalendarToggle.classList.add('bg-green-600', 'text-white', 'border-green-600')
            manageCalendarToggle.classList.remove('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50', 'hover:border-slate-300')
        }
        if (manageCalendarToggleText) manageCalendarToggleText.textContent = 'Table view'

        // ── Echo Listener ──
        if (typeof window.Echo !== 'undefined' && window.Echo && doctorId && !window.__doctorApptsEchoBound) {
            window.__doctorApptsEchoBound = true
            window.Echo.private('appointments.' + doctorId)
                .listen('.appointment.updated', function (e) {
                    loadManageAppointments()
                    loadManageMonthAppointments()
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