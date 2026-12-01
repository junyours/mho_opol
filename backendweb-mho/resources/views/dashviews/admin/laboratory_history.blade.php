@php
    // Same tokens as the admin dashboard so every page reads as one system.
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
                <p class="text-xs text-slate-500">Narrow the list by patient, requested date or status.</p>
            </div>
            <button type="button" id="adminLabRefreshBtn" class="{{ $pillBtn }} self-start">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>

        <div id="adminLabError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

        {{-- Five columns so the date range can hold TWO inputs: a date field has
             its own minimum width and refuses to shrink, so at one column the
             pair spilled over the Status select beside it. `min-w-0` on the row
             and the inputs lets them contract instead of overlapping. --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 md:items-end">
            <div>
                <label for="admin_lab_search" class="{{ $label }}">Search</label>
                <input id="admin_lab_search" type="text" class="{{ $field }} min-w-0" placeholder="Patient name">
            </div>
            <div class="sm:col-span-2 md:col-span-2">
                <label class="{{ $label }}">Requested date range</label>
                <div class="flex items-center gap-2 min-w-0">
                    <input id="admin_lab_date_from" type="date" class="{{ $field }} min-w-0" title="From date">
                    <span class="text-[0.72rem] text-slate-400">to</span>
                    <input id="admin_lab_date_to" type="date" class="{{ $field }} min-w-0" title="To date">
                </div>
            </div>
            <div>
                <label for="admin_lab_status" class="{{ $label }}">Status</label>
                <select id="admin_lab_status" class="{{ $field }}">
                    <option value="">All</option>
                    <option value="queued">Queued</option>
                    <option value="processing">Processing</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div>
                <label for="admin_lab_sort" class="{{ $label }}">Sort</label>
                <select id="admin_lab_sort" class="{{ $field }}">
                    <option value="newest" selected>Newest first</option>
                    <option value="oldest">Oldest first</option>
                </select>
            </div>
        </div>
    </div>

    {{-- ── Table ── --}}
    <div class="{{ $cardBase }} overflow-hidden">
        <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[400px]">
            <table class="min-w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-3 font-semibold rounded-l-lg">Patient</th>
                        <th class="py-2.5 px-3 font-semibold">Service</th>
                        <th class="py-2.5 px-3 font-semibold hidden lg:table-cell">Department</th>
                        <th class="py-2.5 px-3 font-semibold whitespace-nowrap">Requested</th>
                        <th class="py-2.5 px-3 font-semibold">Status</th>
                        <th class="py-2.5 px-3 font-semibold whitespace-nowrap hidden md:table-cell">Performed by</th>
                        <th class="py-2.5 px-3 font-semibold text-right rounded-r-lg">Actions</th>
                    </tr>
                </thead>
                <tbody id="admin_lab_table_body">
                    @for ($i = 0; $i < 6; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>
                        <td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>
                        <td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-20"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>
                        <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-24"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        <div id="adminLabPagination" class="flex items-center justify-end gap-1.5 flex-wrap px-4 sm:px-5 py-3.5 border-t border-line"></div>
    </div>
</div>

<!-- Laboratory History Modal -->
<div id="adminLabHistoryOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none rounded-2xl bg-white border border-slate-200/70 shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex flex-col md:flex-row overflow-hidden">
        <!-- History list (left) -->
        <div class="w-full md:w-1/2 flex-1 md:flex-none border-b md:border-b-0 md:border-r border-slate-200 flex flex-col min-h-0">
            <div class="px-4 py-3.5 border-b border-line shrink-0 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[0.95rem] font-semibold text-slate-900">Laboratory history</div>
                    <div id="adminLabHistorySubtitle" class="text-[0.75rem] text-slate-500 truncate">Loading…</div>
                </div>
                <button type="button" id="adminLabHistoryClose" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div class="px-4 py-3 border-b border-line shrink-0 grid grid-cols-3 gap-2.5">
                <div class="col-span-2">
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Requested date range</label>
                    <div class="flex items-center gap-1.5">
                        <input id="adminLabHistoryDateFrom" type="date" class="{{ $fieldSm }}" title="From date">
                        <span class="text-[0.7rem] text-slate-400">to</span>
                        <input id="adminLabHistoryDateTo" type="date" class="{{ $fieldSm }}" title="To date">
                    </div>
                </div>
                <div>
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Status</label>
                    <select id="adminLabHistoryStatus" class="{{ $fieldSm }}">
                        <option value="">All</option>
                        <option value="queued">Queued</option>
                        <option value="processing">Processing</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </div>
            <div id="adminLabHistoryBody" class="flex-1 overflow-y-auto p-3 space-y-2">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>
            </div>
        </div>
        <!-- Detail panel (right) -->
        <div class="w-full md:w-1/2 flex-1 md:flex-none flex flex-col min-h-0 bg-slate-50/60">
            <div class="px-4 py-3.5 border-b border-slate-200 shrink-0 flex items-center justify-between bg-white">
                <div class="text-[0.95rem] font-semibold text-slate-900">Lab request details</div>
            </div>
            <div id="adminLabDetailBody" class="flex-1 overflow-y-auto p-4">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a laboratory request to view details.</div>
            </div>
            <div class="px-4 py-3 border-t border-slate-200 shrink-0 bg-white flex items-center gap-3">
                <div class="flex-1">
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Change status</label>
                    <select id="adminLabDetailStatusSelect" class="{{ $field }} disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed" disabled>
                        <option value="">Select status</option>
                        <option value="queued">Queued</option>
                        <option value="processing">Processing</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <button id="adminLabDetailUpdateBtn" type="button" class="shrink-0 self-end inline-flex items-center justify-center h-10 px-4 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed" disabled>Update Status</button>
            </div>
        </div>
    </div>
</div>

{{-- Laboratory Result Preview Modal --}}
<div id="adminLabResultModal" class="hidden fixed inset-0 z-[70] bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] rounded-2xl bg-white border border-slate-200/70 shadow-[0_20px_60px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Laboratory result</div>
                <div class="text-[0.75rem] text-slate-500">Printable laboratory result.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="adminLabResultPrintBtn" class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="adminLabResultCloseBtn" class="{{ $pillBtn }} justify-center">
                    Close
                </button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="adminLabResultIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
        var errorBox = document.getElementById('adminLabError')
        var dateFromInput = document.getElementById('admin_lab_date_from')
        var dateToInput = document.getElementById('admin_lab_date_to')
        var statusSelect = document.getElementById('admin_lab_status')
        var sortSelect = document.getElementById('admin_lab_sort')
        var searchInput = document.getElementById('admin_lab_search')
        var tableBody = document.getElementById('admin_lab_table_body')

        var labs = []
        var labLoading = false
        var labPerPage = 10
        var labCurrentPage = 1
        var labMeta = { current_page: 1, last_page: 1, total: 0 }

        // Placeholder rows shown while the requests load (same shape as a real
        // row, so the layout does not jump when the data arrives).
        function labSkeletonRows() {
            var row = '<tr class="border-b border-line">' +
                '<td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>' +
                '<td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-20"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-28"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>' +
                '<td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>' +
            '</tr>'
            var out = ''
            for (var i = 0; i < 6; i++) out += row
            return out
        }

        // ── Pagination ──
        // Always shows the first and last page plus a window around the current
        // one, with "…" marking skipped ranges, so any page is reachable in one
        // click from any other page (the old window only ever moved forward).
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

        function renderLabPagination() {
            var pagination = document.getElementById('adminLabPagination')
            if (!pagination) return
            var total = labMeta.total
            var totalPages = labMeta.last_page
            var current = labMeta.current_page
            if (total === 0) {
                pagination.innerHTML = '<span class="text-[0.75rem] text-slate-400 mr-auto">No entries</span>'
                return
            }
            var from = (current - 1) * labPerPage + 1
            var to = Math.min(current * labPerPage, total)
            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var html = '<span class="text-[0.75rem] text-slate-500 mr-auto">Showing ' + from + '–' + to + ' of ' + total + ' entries</span>'
            if (totalPages > 1) {
                html += '<button type="button" class="' + (current === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (current === 1 ? ' disabled' : '') + '>‹ Prev</button>'
                pageList(current, totalPages).forEach(function (p) {
                    if (p === 'gap') {
                        html += '<span class="px-1 text-[0.72rem] text-slate-400 select-none">…</span>'
                    } else {
                        html += '<button type="button" class="' + (p === current ? btnActive : btnInactive) + '" data-page="' + p + '"' + (p === current ? ' aria-current="page"' : '') + '>' + p + '</button>'
                    }
                })
                html += '<button type="button" class="' + (current === totalPages ? btnDisabled : btnInactive) + '" data-page="next"' + (current === totalPages ? ' disabled' : '') + '>Next ›</button>'
            }
            pagination.innerHTML = html
            pagination.querySelectorAll('button[data-page]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.disabled) return
                    var p = btn.getAttribute('data-page')
                    if (p === 'prev') labCurrentPage = current - 1
                    else if (p === 'next') labCurrentPage = current + 1
                    else labCurrentPage = parseInt(p, 10) || 1
                    // The full list is already in memory, so a page change only
                    // re-renders; it no longer re-downloads every request.
                    renderLabRequests()
                })
            })
        }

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

        function labStatusBadge(status) {
            var key = String(status || '').toLowerCase()
            var map = {
                queued: 'bg-amber-50 text-amber-700 border-amber-100',
                processing: 'bg-sky-50 text-sky-700 border-sky-100',
                completed: 'bg-green-50 text-green-700 border-green-100',
                cancelled: 'bg-rose-50 text-rose-700 border-rose-100'
            }
            var dots = {
                queued: 'bg-amber-500',
                processing: 'bg-sky-500',
                completed: 'bg-green-500',
                cancelled: 'bg-rose-500'
            }
            var cls = map[key] || 'bg-slate-50 text-slate-600 border-slate-200'
            var dot = dots[key] || 'bg-slate-400'
            var label = key ? key.charAt(0).toUpperCase() + key.slice(1).replace(/_/g, ' ') : 'Pending'
            return '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap ' + cls + '"><span class="w-1.5 h-1.5 rounded-full ' + dot + '"></span>' + escapeHtml(label) + '</span>'
        }

        // ── Lab request data accessors ──
        function labService(lr) {
            var appSvc = lr.appointment_service || lr.appointmentService || null
            return appSvc && appSvc.service ? appSvc.service : null
        }

        function labPatient(lr) {
            var appSvc = lr.appointment_service || lr.appointmentService || null
            var appt = appSvc && appSvc.appointment ? appSvc.appointment : null
            return appt && appt.patient ? appt.patient : null
        }

        function labPatientId(lr) {
            var appSvc = lr.appointment_service || lr.appointmentService || null
            var appt = appSvc && appSvc.appointment ? appSvc.appointment : null
            return appt ? (appt.patient_id || (appt.patient && appt.patient.user_id) || '') : ''
        }

        function labResultOf(lr) {
            return lr.lab_result || lr.labResult || {}
        }

        function labPerformedBy(lr) {
            var result = labResultOf(lr)
            var pb = result.performed_by || result.performedBy || null
            var parts = []
            if (pb) {
                if (pb.firstname) parts.push(String(pb.firstname))
                if (pb.middlename) parts.push(String(pb.middlename))
                if (pb.lastname) parts.push(String(pb.lastname))
            }
            return parts.join(' ').trim() || (pb && pb.email ? String(pb.email) : '-')
        }

        // The raw performer object, for linking the name to that person's profile.
        function labPerformedByUser(lr) {
            var result = labResultOf(lr)
            return result.performed_by || result.performedBy || null
        }

        function labSeeResultButton(lr) {
            var result = labResultOf(lr)
            var hasResult = lr.lab_request_id && result.lab_result_id
            return hasResult
                ? '<button type="button" data-view-lab-result="' + escapeHtml(String(lr.lab_request_id)) + '" class="inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-purple-300 bg-purple-100 text-[0.75rem] font-semibold text-purple-800 whitespace-nowrap transition-colors hover:bg-purple-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500">See result</button>'
                : '<span class="text-[0.72rem] text-slate-400">No result yet</span>'
        }

        // ── History modal state ──
        var historyOverlay = document.getElementById('adminLabHistoryOverlay')
        var historyClose = document.getElementById('adminLabHistoryClose')
        var historySubtitle = document.getElementById('adminLabHistorySubtitle')
        var historyBody = document.getElementById('adminLabHistoryBody')
        var historyDateFrom = document.getElementById('adminLabHistoryDateFrom')
        var historyDateTo = document.getElementById('adminLabHistoryDateTo')
        var historyStatus = document.getElementById('adminLabHistoryStatus')
        var detailBody = document.getElementById('adminLabDetailBody')
        var detailStatusSelect = document.getElementById('adminLabDetailStatusSelect')
        var detailUpdateBtn = document.getElementById('adminLabDetailUpdateBtn')

        var historyPatientId = null
        var historyLabs = []

        function resetDetailStatusControl() {
            if (detailStatusSelect) {
                detailStatusSelect.value = ''
                detailStatusSelect.disabled = true
            }
            if (detailUpdateBtn) {
                detailUpdateBtn.disabled = true
            }
            window.__adminCurrentLabRequestId = null
        }

        function openHistoryModal(patientId, patientName) {
            historyPatientId = patientId
            if (historySubtitle) historySubtitle.textContent = patientName || 'Patient #' + patientId
            if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history…</div>'
            if (detailBody) detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a laboratory request to view details.</div>'
            if (historyDateFrom) historyDateFrom.value = ''
            if (historyDateTo) historyDateTo.value = ''
            if (historyStatus) historyStatus.value = ''
            resetDetailStatusControl()
            if (historyOverlay) {
                historyOverlay.classList.remove('hidden')
                historyOverlay.classList.add('flex')
            }
            loadPatientLabHistory(patientId)
        }

        function closeHistoryModal() {
            if (historyOverlay) {
                historyOverlay.classList.add('hidden')
                historyOverlay.classList.remove('flex')
            }
            historyPatientId = null
            historyLabs = []
            resetDetailStatusControl()
        }

        function loadPatientLabHistory(patientId) {
            if (!patientId) return Promise.resolve()
            return apiFetch("{{ url('/laboratory/requests') }}?per_page=100&patient_id=" + encodeURIComponent(patientId), { method: 'GET' })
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
                    historyLabs = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    if (historySubtitle) historySubtitle.textContent = (historyLabs[0] ? personLabel(labPatient(historyLabs[0])) : 'Patient #' + patientId) + ' - ' + historyLabs.length + ' lab request(s)'
                    renderHistory()
                })
                .catch(function () {
                    if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Network error loading history.</div>'
                })
        }

        function renderHistory() {
            if (!historyBody) return
            var filtered = historyLabs.slice()

            var selDateFrom = historyDateFrom ? historyDateFrom.value : ''
            var selDateTo = historyDateTo ? historyDateTo.value : ''
            var selStatus = historyStatus ? historyStatus.value : ''

            if (selDateFrom) filtered = filtered.filter(function (lr) { return (lr.requested_at || '').slice(0, 10) >= selDateFrom })
            if (selDateTo) filtered = filtered.filter(function (lr) { return (lr.requested_at || '').slice(0, 10) <= selDateTo })
            if (selStatus) filtered = filtered.filter(function (lr) { return String(lr.status || '') === selStatus })

            filtered.sort(function (a, b) {
                return ((b.requested_at || '') > (a.requested_at || '')) ? 1 : -1
            })

            if (!filtered.length) {
                historyBody.innerHTML = '<div class="flex flex-col items-center justify-center gap-2 py-12 px-4 text-center"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">No matching laboratory requests</div><div class="text-[0.78rem] text-slate-500 max-w-xs">Try changing the filters above.</div></div>'
                return
            }

            var html = ''
            filtered.forEach(function (lr) {
                var svc = labService(lr)
                var svcName = svc && svc.service_name ? String(svc.service_name) : 'Laboratory'
                var dept = svc && svc.service_dept ? String(svc.service_dept) : '-'
                var reqText = lr.requested_at ? mhoFormatDateTime(lr.requested_at) : '-'
                var pbName = labPerformedBy(lr)
                html += '<div class="rounded-xl border border-slate-200 bg-white p-3 transition-all hover:border-green-300 hover:shadow-[0_6px_18px_rgba(22,163,74,0.08)] cursor-pointer admin-lab-history-row" data-lab-request-id="' + lr.lab_request_id + '">' +
                    '<div class="flex items-center justify-between gap-2 mb-1">' +
                        '<span class="text-[0.8rem] font-semibold text-slate-800">' + escapeHtml(reqText) + '</span>' +
                        labStatusBadge(lr.status) +
                    '</div>' +
                    '<div class="text-[0.75rem] text-slate-500 mb-2.5">' + escapeHtml(svcName) + ' · ' + escapeHtml(dept) + ' · ' + (window.userProfileLink(labPerformedByUser(lr), 'laboratory_personnel', pbName) || escapeHtml(pbName)) + '</div>' +
                    '<div class="flex items-center justify-between gap-2">' +
                        labSeeResultButton(lr) +
                        '<button type="button" class="text-[0.72rem] font-semibold text-green-700 hover:text-green-800 admin-lab-history-details" data-lab-request-id="' + lr.lab_request_id + '">View Details →</button>' +
                    '</div>' +
                '</div>'
            })
            historyBody.innerHTML = html

            historyBody.querySelectorAll('.admin-lab-history-details').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    var id = this.getAttribute('data-lab-request-id')
                    var found = null
                    historyLabs.forEach(function (x) { if (String(x.lab_request_id) === String(id)) found = x })
                    renderLabDetail(found)
                })
            })
            historyBody.querySelectorAll('.admin-lab-history-row').forEach(function (row) {
                row.addEventListener('click', function () {
                    var id = this.getAttribute('data-lab-request-id')
                    var found = null
                    historyLabs.forEach(function (x) { if (String(x.lab_request_id) === String(id)) found = x })
                    renderLabDetail(found)
                })
            })
            bindLabResultButtons(historyBody)
        }

        function renderLabDetail(lr) {
            if (!detailBody) return
            if (!lr) {
                detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a laboratory request to view details.</div>'
                return
            }
            var svc = labService(lr)
            var svcName = svc && svc.service_name ? String(svc.service_name) : 'Laboratory'
            var dept = svc && svc.service_dept ? String(svc.service_dept) : '-'
            var reqText = lr.requested_at ? mhoFormatDateTime(lr.requested_at) : '-'
            var pbName = labPerformedBy(lr)
            var result = labResultOf(lr)
            var hasResult = lr.lab_request_id && result.lab_result_id

            var card = 'rounded-xl border border-slate-200 bg-white p-3.5'
            var cardTitle = 'text-[0.8rem] font-semibold text-slate-900 mb-2.5'

            var html = '<div class="space-y-3">' +
                '<div class="' + card + '">' +
                    '<div class="' + cardTitle + '">Laboratory request</div>' +
                    '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' +
                        '<div class="text-slate-500">Service</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(svcName) + '</div>' +
                        '<div class="text-slate-500">Department</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(dept) + '</div>' +
                        '<div class="text-slate-500">Requested At</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(reqText) + '</div>' +
                        '<div class="text-slate-500">Status</div>' +
                        '<div>' + labStatusBadge(lr.status) + '</div>' +
                        '<div class="text-slate-500">Performed By</div>' +
                        '<div class="text-slate-800 font-medium">' + (window.userProfileLink(labPerformedByUser(lr), 'laboratory_personnel', pbName) || escapeHtml(pbName)) + '</div>' +
                    '</div>' +
                '</div>'
            if (lr.remarks) {
                html += '<div class="' + card + '">' +
                    '<div class="' + cardTitle + '">Remarks</div>' +
                    '<div class="text-[0.78rem] text-slate-800">' + escapeHtml(lr.remarks) + '</div>' +
                '</div>'
            }
            if (hasResult) {
                var rStatus = result.status ? String(result.status) : ''
                var findings = result.findings ? escapeHtml(result.findings) : '<span class="text-slate-400">-</span>'
                var notes = result.notes ? escapeHtml(result.notes) : '<span class="text-slate-400">-</span>'
                var rLabel = rStatus ? rStatus.charAt(0).toUpperCase() + rStatus.slice(1) : '-'
                html += '<div class="' + card + '">' +
                    '<div class="' + cardTitle + '">Result</div>' +
                    '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' +
                        '<div class="text-slate-500">Status</div>' +
                        '<div class="text-slate-800 font-medium">' + escapeHtml(rLabel) + '</div>' +
                        '<div class="text-slate-500">Findings</div>' +
                        '<div class="text-slate-800">' + findings + '</div>' +
                        '<div class="text-slate-500">Notes</div>' +
                        '<div class="text-slate-800">' + notes + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="text-right">' + labSeeResultButton(lr) + '</div>'
            }
            html += '</div>'
            detailBody.innerHTML = html
            bindLabResultButtons(detailBody)

            // Enable status select
            var currentStatus = String(lr.status || '').toLowerCase()
            if (detailStatusSelect) {
                detailStatusSelect.value = currentStatus
                detailStatusSelect.disabled = false
            }
            if (detailUpdateBtn) {
                detailUpdateBtn.disabled = false
            }
            // Store current lab request ID for status update
            window.__adminCurrentLabRequestId = lr.lab_request_id || null
        }

        // ── Laboratory Result Preview Modal ──
        var labResultModal = document.getElementById('adminLabResultModal')
        var labResultIframe = document.getElementById('adminLabResultIframe')
        var labResultPrintBtn = document.getElementById('adminLabResultPrintBtn')
        var labResultCloseBtn = document.getElementById('adminLabResultCloseBtn')

        // The print route sits behind auth:sanctum, so a bare iframe src sends no
        // Authorization header and the modal would render the web login instead of
        // the result. The HTML is fetched with the bearer token and injected.
        function openLabResultPreview(resultId) {
            if (!labResultModal || !labResultIframe || !resultId) return
            labResultModal.classList.remove('hidden')
            labResultIframe.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;}</style></head><body><div>Loading preview&hellip;</div></body></html>'
            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
            var headers = { 'Accept': 'text/html' }
            if (token) headers['Authorization'] = 'Bearer ' + token
            fetch('{{ url('/print/lab-results') }}/' + encodeURIComponent(String(resultId)), { method: 'GET', headers: headers })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
                .then(function (res) {
                    if (!res.ok || !res.html) {
                        if (typeof showToast === 'function') showToast('Failed to load the laboratory result preview.', 'error')
                        labResultIframe.srcdoc = ''
                        return
                    }
                    labResultIframe.srcdoc = res.html
                })
                .catch(function () {
                    if (typeof showToast === 'function') showToast('Network error while loading the laboratory result.', 'error')
                    labResultIframe.srcdoc = ''
                })
        }

        function closeLabResultPreview() {
            if (!labResultModal) return
            labResultModal.classList.add('hidden')
            if (labResultIframe) labResultIframe.srcdoc = ''
        }

        // Scoped delegated binding: "See result" buttons render inside innerHTML
        // after each render, so bind directly to the fresh elements. Scoping to
        // their containers avoids colliding with other views on this page.
        function bindLabResultButtons(scope) {
            if (!scope) return
            scope.querySelectorAll('[data-view-lab-result]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    var id = this.getAttribute('data-view-lab-result')
                    if (id) openLabResultPreview(id)
                })
            })
        }

        // ── History modal events ──
        if (historyClose) historyClose.addEventListener('click', closeHistoryModal)
        if (historyOverlay) {
            historyOverlay.addEventListener('click', function (e) {
                if (e.target === historyOverlay) closeHistoryModal()
            })
        }
        if (historyDateFrom) historyDateFrom.addEventListener('change', renderHistory)
        if (historyDateTo) historyDateTo.addEventListener('change', renderHistory)
        if (historyStatus) historyStatus.addEventListener('change', renderHistory)

        // ── Status update handler ──
        if (detailUpdateBtn) {
            detailUpdateBtn.addEventListener('click', function () {
                var labId = window.__adminCurrentLabRequestId
                if (!labId) return
                var newStatus = detailStatusSelect ? detailStatusSelect.value : ''
                if (!newStatus) {
                    if (typeof showToast === 'function') showToast('Please select a status.', 'error')
                    return
                }
                detailUpdateBtn.disabled = true
                detailUpdateBtn.textContent = 'Updating...'
                apiFetch("{{ url('/laboratory/requests') }}/" + encodeURIComponent(labId) + "/status", {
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
                        // Refresh the table and re-render the open detail panel
                        // from fresh data so both show the new status.
                        loadLabRequests(labCurrentPage)
                        loadPatientLabHistory(historyPatientId).then(function () {
                            var found = null
                            historyLabs.forEach(function (x) { if (String(x.lab_request_id) === String(labId)) found = x })
                            renderLabDetail(found)
                        })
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

        // ── Lab result preview modal events ──
        if (labResultCloseBtn) labResultCloseBtn.addEventListener('click', closeLabResultPreview)
        if (labResultPrintBtn && labResultIframe) {
            labResultPrintBtn.addEventListener('click', function () {
                var iframeWin = labResultIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }
        if (labResultModal) {
            labResultModal.addEventListener('click', function (e) {
                if (e.target === labResultModal) closeLabResultPreview()
            })
        }
        if (!window.__adminLabResultKeydownBound) {
            window.__adminLabResultKeydownBound = true
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && labResultModal && !labResultModal.classList.contains('hidden')) {
                    closeLabResultPreview()
                }
            })
        }

        function loadLabRequests(page) {
            if (!tableBody) return
            labLoading = true
            tableBody.innerHTML = labSkeletonRows()
            showError('')
            page = page || 1
            labCurrentPage = page

            var pool = []
            var seenPids = {}
            var serverPage = 1
            var maxServerPages = 100
            var baseUrl = "{{ url('/laboratory/requests') }}?per_page=100"

            function fetchNext() {
                if (serverPage > maxServerPages) { finish(pool, page); return }

                apiFetch(baseUrl + '&page=' + serverPage, { method: 'GET' })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data }
                        }).catch(function () { return { ok: false, data: null } })
                    })
                    .then(function (result) {
                        if (!result.ok) { finish(pool, page); return }

                        var items = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                        items.forEach(function (lr) {
                            var pid = labPatientId(lr)
                            if (pid) seenPids[pid] = true
                            pool.push(lr)
                        })

                        var lastServerPage = result.data.last_page || serverPage

                        if (items.length === 0 || serverPage >= lastServerPage) {
                            finish(pool, page)
                        } else {
                            serverPage++
                            fetchNext()
                        }
                    })
                    .catch(function () { finish(pool, page) })
            }

            fetchNext()

            function finish(pool, page) {
                // No redundant rows: the endpoint returns requested_at DESC, so
                // keeping the first occurrence per patient = most recent lab.
                var seen = {}
                var unique = []
                pool.forEach(function (lr) {
                    var pid = labPatientId(lr)
                    if (!pid) { unique.push(lr); return }
                    if (seen[pid]) return
                    seen[pid] = true
                    unique.push(lr)
                })
                labs = unique
                labLoading = false
                labCurrentPage = page
                renderLabRequests()
            }
        }

        function renderLabRequests() {
            if (!tableBody) return
            if (labLoading) {
                tableBody.innerHTML = labSkeletonRows()
                return
            }

            var selectedDateFrom = dateFromInput ? dateFromInput.value : ''
            var selectedDateTo = dateToInput ? dateToInput.value : ''
            var selectedStatus = statusSelect ? statusSelect.value : ''
            var selectedSort = sortSelect ? sortSelect.value : 'newest'
            var query = searchInput ? searchInput.value.toLowerCase().trim() : ''

            // Filter
            var filtered = labs.slice()
            if (selectedDateFrom) {
                filtered = filtered.filter(function (lr) {
                    return (lr.requested_at || '').slice(0, 10) >= selectedDateFrom
                })
            }
            if (selectedDateTo) {
                filtered = filtered.filter(function (lr) {
                    return (lr.requested_at || '').slice(0, 10) <= selectedDateTo
                })
            }
            if (selectedStatus) {
                filtered = filtered.filter(function (lr) {
                    return String(lr.status || '') === selectedStatus
                })
            }
            if (query) {
                filtered = filtered.filter(function (lr) {
                    return personLabel(labPatient(lr), '').toLowerCase().indexOf(query) !== -1
                })
            }

            // Apply sort order (descending by default, ascending if 'oldest')
            var sorted = filtered.slice()
            sorted.sort(function (a, b) {
                var da = a.requested_at || ''
                var db = b.requested_at || ''
                if (selectedSort === 'oldest') {
                    if (da < db) return -1; if (da > db) return 1; return 0
                }
                if (da < db) return 1; if (da > db) return -1; return 0
            })

            // Pagination is computed from the filtered list, so the entry count
            // and the number of pages always match what is actually listed.
            var total = sorted.length
            var totalPages = Math.max(1, Math.ceil(total / labPerPage))
            labCurrentPage = Math.min(Math.max(1, labCurrentPage), totalPages)
            labMeta = { current_page: labCurrentPage, last_page: totalPages, total: total }

            var pageStart = (labCurrentPage - 1) * labPerPage
            sorted = sorted.slice(pageStart, pageStart + labPerPage)

            if (!sorted.length) {
                tableBody.innerHTML = '<tr><td colspan="7" class="py-14 text-center"><div class="flex flex-col items-center justify-center gap-2 px-4"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">No laboratory requests found</div><div class="text-[0.78rem] text-slate-500 max-w-xs">Try a different search or change the filters above.</div></div></td></tr>'
                renderLabPagination()
                return
            }

            var html = ''
            sorted.forEach(function (lr) {
                var patient = labPatient(lr)
                var patientName = personLabel(patient, 'Patient #' + labPatientId(lr))
                var svc = labService(lr)
                var svcName = svc && svc.service_name ? String(svc.service_name) : 'Laboratory'
                var dept = svc && svc.service_dept ? String(svc.service_dept) : '-'
                var reqText = lr.requested_at ? mhoFormatDateTime(lr.requested_at) : '-'
                var pbName = labPerformedBy(lr)
                html += '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                    '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                        '<span class="w-8 h-8 shrink-0 rounded-full bg-green-50 text-green-700 text-[0.68rem] font-semibold flex items-center justify-center">' + escapeHtml(initials(patientName)) + '</span>' +
                        '<span class="text-[0.8rem] font-semibold text-slate-800 truncate max-w-[220px]">' + (window.userProfileLink(patient, 'patient', patientName) || escapeHtml(patientName)) + '</span>' +
                    '</div></td>' +
                    '<td class="py-3 px-3 text-[0.8rem] text-slate-700">' + escapeHtml(svcName) + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden lg:table-cell">' + escapeHtml(dept) + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-600 whitespace-nowrap">' + escapeHtml(reqText) + '</td>' +
                    '<td class="py-3 px-3">' + labStatusBadge(lr.status) + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 whitespace-nowrap hidden md:table-cell">' + (window.userProfileLink(labPerformedByUser(lr), 'laboratory_personnel', pbName) || escapeHtml(pbName)) + '</td>' +
                    '<td class="py-3 px-3 text-right whitespace-nowrap">' +
                        labSeeResultButton(lr) +
                        '<button type="button" class="admin-lab-see-history ml-1.5 inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40" data-patient-id="' + escapeHtml(labPatientId(lr)) + '" data-patient-name="' + escapeHtml(patientName) + '">See History</button>' +
                    '</td>' +
                '</tr>'
            })
            tableBody.innerHTML = html

            bindLabResultButtons(tableBody)
            tableBody.querySelectorAll('.admin-lab-see-history').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var pid = this.getAttribute('data-patient-id')
                    var pname = this.getAttribute('data-patient-name')
                    openHistoryModal(pid, pname)
                })
            })
            renderLabPagination()
        }

        // Every filter is applied to the list already in memory, so changing one
        // just goes back to page 1 and re-renders (no re-download per keystroke).
        function reloadLabs() {
            labCurrentPage = 1
            renderLabRequests()
        }

        if (dateFromInput) dateFromInput.addEventListener('change', reloadLabs)
        if (dateToInput) dateToInput.addEventListener('change', reloadLabs)
        if (statusSelect) statusSelect.addEventListener('change', reloadLabs)
        if (sortSelect) sortSelect.addEventListener('change', reloadLabs)
        if (searchInput) searchInput.addEventListener('input', reloadLabs)

        var labRefreshBtn = document.getElementById('adminLabRefreshBtn')
        if (labRefreshBtn) {
            labRefreshBtn.addEventListener('click', function () { loadLabRequests(labCurrentPage) })
        }

        loadLabRequests(1)
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>