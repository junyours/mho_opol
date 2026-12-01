<style>
  /* ===== PRINT: show only the Patient Records card, hide the rest of the app ===== */
  .labRecPrintOnly { display: none; }
  #labRecordsPrintRoot,
  #labRecordsPrintRoot * { border-color: #0f172a !important; }
  @media print {
    body.labRecordsPrintMode * { visibility: hidden !important; }
    body.labRecordsPrintMode #labRecordsPrintRoot,
    body.labRecordsPrintMode #labRecordsPrintRoot * { visibility: visible !important; }
    body.labRecordsPrintMode #labRecordsPrintRoot {
      position: fixed; top: 0; left: 0; width: 100%; margin: 0; padding: 16px;
      z-index: 99999; background: #fff;
    }
    body.labRecordsPrintMode #labRecordsPrintRoot .labRecNoPrint { display: none !important; }
    body.labRecordsPrintMode #labRecordsPrintRoot .labRecPrintOnly { display: block !important; }
    body.labRecordsPrintMode #labRecordsPrintRoot .bg-white { box-shadow: none !important; border: none !important; }
  }
  #labRecordsPrintRoot .labRecTable tbody td { font-variant-numeric: tabular-nums; }
</style>

<div class="space-y-5" id="labRecordsPrintRoot">

    {{-- Page header (title only; actions live in the toolbar below) --}}
    <div>
        <h1 class="mb-1 text-2xl font-semibold text-slate-900">Patient Records</h1>
        <p class="text-sm text-slate-500">Manage and view patient records across the facility.</p>
        <p class="mt-1 text-xs text-slate-500 labRecPrintOnly" id="labRecordsPrintedOn"></p>
    </div>

    <div class="overflow-hidden bg-white border shadow-sm border-slate-200 rounded-2xl">

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-slate-200 bg-slate-50/40 labRecNoPrint">

            {{-- Left: search --}}
            <div class="relative w-full sm:w-80">
                <x-lucide-search class="absolute w-4 h-4 -translate-y-1/2 pointer-events-none text-slate-400 left-3 top-1/2" />
                <input type="text" id="labRecordsSearch"
                       class="w-full h-10 rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-[0.875rem] text-slate-800 placeholder:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none transition-all"
                       placeholder="Search patient name or ID" autocomplete="off">
            </div>

            {{-- Right: date range + actions --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center h-10 gap-2 px-3 bg-white border rounded-xl border-slate-200">
                    <label for="labRecordsResidency" class="text-[0.8rem] font-medium text-slate-500">Sort &amp; Filter</label>
                    <select id="labRecordsResidency" class="h-full text-[0.8rem] text-slate-700 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                        <option value="">All</option>
                        <option value="1">Opol resident</option>
                        <option value="0">Outside Opol</option>
                    </select>
                </div>

                {{-- Date range as one grouped control --}}
                <div class="flex items-center h-10 gap-2 px-3 transition-all bg-white border rounded-xl border-slate-200 focus-within:border-green-500 focus-within:ring-2 focus-within:ring-green-200">
                    <label for="labRecordsDateFrom" class="text-[0.8rem] font-medium text-slate-500">From</label>
                    <input type="date" id="labRecordsDateFrom"
                           class="h-full text-[0.875rem] text-slate-700 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                    <span class="w-px h-4 bg-slate-200"></span>
                    <label for="labRecordsDateTo" class="text-[0.8rem] font-medium text-slate-500">To</label>
                    <input type="date" id="labRecordsDateTo"
                           class="h-full text-[0.875rem] text-slate-700 bg-transparent border-0 p-0 focus:ring-0 outline-none">
                </div>

                <button type="button" id="labRecordsClearFilters"
                        class="hidden h-10 rounded-xl px-3 text-[0.875rem] font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition-colors">
                    Clear filters
                </button>

                <span class="hidden w-px h-6 mx-1 sm:block bg-slate-200"></span>

                <button type="button" id="labRecordsRefreshBtn"
                        class="inline-flex items-center h-10 gap-2 px-3.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-[0.875rem] font-semibold hover:bg-slate-50 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-green-200 transition-colors">
                    <x-lucide-rotate-cw class="w-4 h-4 text-slate-500" />
                    Refresh
                </button>
                <button type="button" id="labRecordsPrintBtn"
                        class="inline-flex items-center h-10 gap-2 px-3.5 rounded-xl bg-green-600 text-white text-[0.875rem] font-semibold hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-300 transition-colors">
                    <x-lucide-printer class="w-4 h-4" />
                    Print
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[400px]">
            <table class="w-full text-left text-[0.875rem] text-slate-600 whitespace-nowrap labRecTable">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        {{-- ✅ GITANGGAL ANG Sr# UG ID code DINHI --}}
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Patient name</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Residency</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">PhilHealth member</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Birthday</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Gender</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Age</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Date</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Time</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Status</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold text-right labRecNoPrint">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="labRecordsTableBody">
                    <tr>
                        {{-- Gi-usab gikan sa 12 ngadto sa 10 ang colspan --}}
                        <td colspan="10" class="px-4 py-16 text-center">
                            <div class="flex flex-col items-center gap-2.5">
                                <div class="flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400">
                                    <x-lucide-folder-open class="w-5 h-5" />
                                </div>
                                <p class="text-sm font-medium text-slate-600">No patient records found</p>
                                <p class="text-[0.82rem] text-slate-400">Records will appear here once the backend is connected.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Footer --}}
        <div class="flex items-center justify-between px-5 py-3 border-t border-slate-200 bg-slate-50/40 labRecNoPrint">
            <p class="text-sm text-slate-500" id="labRecordsCount">Showing 0 of 0 records</p>
            <div class="flex items-center gap-1">
                <button type="button" aria-label="Previous page" class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-400 text-[0.875rem] hover:border-green-400 hover:text-green-600 disabled:opacity-40" disabled>‹</button>
                <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-green-600 text-white text-[0.875rem] font-semibold">1</span>
                <button type="button" aria-label="Next page" class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-400 text-[0.875rem] hover:border-green-400 hover:text-green-600 disabled:opacity-40" disabled>›</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (typeof window.apiFetch !== 'function') return

    var searchEl = document.getElementById('labRecordsSearch')
    var dateFromEl = document.getElementById('labRecordsDateFrom')
    var dateToEl = document.getElementById('labRecordsDateTo')
    var residencyFilterEl = document.getElementById('labRecordsResidency')
    var clearBtn = document.getElementById('labRecordsClearFilters')
    var refreshBtn = document.getElementById('labRecordsRefreshBtn')
    var printBtn = document.getElementById('labRecordsPrintBtn')
    var body = document.getElementById('labRecordsTableBody')
    var countEl = document.getElementById('labRecordsCount')
    var printedOnEl = document.getElementById('labRecordsPrintedOn')

    var allRows = []

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
    }

    function safeAge(dobStr, fallback) {
        if (!dobStr) return fallback != null ? fallback : null
        var dob = new Date(dobStr)
        if (isNaN(dob.getTime())) return fallback != null ? fallback : null

        var today = new Date()
        var age = today.getFullYear() - dob.getFullYear()
        var monthDiff = today.getMonth() - dob.getMonth()
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
            age--
        }
        return age >= 0 ? age : (fallback != null ? fallback : null)
    }

    function statusBadge(status) {
        var map = {
            confirmed: { cls: 'bg-emerald-50 text-emerald-700 border-emerald-200', dot: 'bg-emerald-500' },
            pending:   { cls: 'bg-orange-50 text-orange-700 border-orange-200',   dot: 'bg-orange-500' }
        }
        var s = map[status] || { cls: 'bg-slate-50 text-slate-600 border-slate-200', dot: 'bg-slate-400' }
        return '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[0.8rem] font-semibold ' + s.cls + '">' +
            '<span class="w-1.5 h-1.5 rounded-full ' + s.dot + '"></span>' +
            escapeHtml(status.charAt(0).toUpperCase() + status.slice(1)) + '</span>'
    }

    function renderRows(rows) {
        if (!body) return
        if (!rows.length) {
            body.innerHTML =
                // Gi-usab gikan sa 12 ngadto sa 10 ang colspan
                '<tr><td colspan="10" class="px-4 py-16 text-center">' +
                '<div class="flex flex-col items-center gap-2.5">' +
                '<div class="flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg></div>' +
                '<p class="text-sm font-medium text-slate-600">No matching records</p>' +
                '<p class="text-[0.82rem] text-slate-400">Try a different search term or date range.</p>' +
                '</div></td></tr>'
            if (countEl) countEl.textContent = 'Showing 0 of ' + allRows.length + ' records'
            return
        }

        var html = ''
        rows.forEach(function (r, i) {
            var status = String(r.status || 'pending').toLowerCase()
            var philhealthMember = r.philhealth_member === true || r.philhealth_member === 1 || String(r.philhealth_member) === '1'
            var age = safeAge(r.dob, r.age)
            // Rows whose request has no linked patient account cannot open a
            // profile, so the action is dropped instead of rendering blank.
            var profileBtn = r.patient_id
                ? '<button type="button" data-lab-open-profile="' + escapeHtml(r.patient_id) + '" class="inline-flex items-center px-3 py-1.5 mr-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-[0.8rem] font-semibold hover:bg-slate-50 hover:border-slate-300 transition-colors">Details &amp; history</button>'
                : ''
            html += '<tr class="transition-colors hover:bg-slate-50">' +
                // ✅ GITANGGAL ANG Sr# UG ID code DINHI
                '<td class="px-5 py-3.5"><div class="flex items-center gap-3">' +
                '<span class="flex items-center justify-center w-8 h-8 rounded-full bg-green-100 text-green-700 text-[0.75rem] font-bold shrink-0">' + escapeHtml(r.initials || '-') + '</span>' +
                '<span class="font-medium text-slate-900">' + escapeHtml(r.full_name || r.patient_name || 'Unknown Patient') + '</span></div></td>' +
                '<td class="px-5 py-3.5">' + (r.from_opol === true || r.from_opol === 1 || String(r.from_opol) === '1'
                    ? '<span class="inline-flex px-2 py-0.5 rounded-md bg-green-50 border border-green-200 text-green-700 text-[0.75rem] font-semibold whitespace-nowrap">Opol resident</span>'
                    : '<span class="inline-flex px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200 text-slate-600 text-[0.75rem] font-semibold whitespace-nowrap">Outside Opol</span>') + '</td>' +
                '<td class="px-5 py-3.5">' + (philhealthMember
                    ? '<span class="inline-flex px-2 py-0.5 rounded-md bg-green-50 border border-green-200 text-green-700 text-[0.75rem] font-semibold whitespace-nowrap">Yes</span>'
                    : '<span class="inline-flex px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200 text-slate-600 text-[0.75rem] font-semibold whitespace-nowrap">No</span>') + '</td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(r.dob || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(r.gender || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(age != null ? age : '-') + '</td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(r.date || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(r.time || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + statusBadge(status) + '</td>' +
                '<td class="px-5 py-3.5 text-right labRecNoPrint">' +
                profileBtn +
                '<a href="' + escapeHtml(r.view_url || '/dashboard/laboratory?role=laboratory&section=records&view=1') + '" data-spa-nav="1" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-green-200 bg-green-50 text-green-700 text-[0.8rem] font-semibold hover:bg-green-100 transition-colors">View</a></td>' +
                '</tr>'
        })
        body.innerHTML = html
        if (countEl) countEl.textContent = 'Showing ' + rows.length + ' of ' + allRows.length + ' records'
    }

    function applyFilters() {
        var q = (searchEl ? searchEl.value : '').trim().toLowerCase()
        var dFrom = dateFromEl ? dateFromEl.value : ''
        var dTo = dateToEl ? dateToEl.value : ''
        var residency = residencyFilterEl ? residencyFilterEl.value : ''
        var filtered = allRows.filter(function (r) {
            if (q) {
                var haystack = [r.full_name, r.patient_name, r.patient_id, r.first_name, r.last_name].join(' ').toLowerCase()
                if (haystack.indexOf(q) === -1) return false
            }
            // A one-sided range is open-ended on the missing side.
            if (dFrom && (!r.date_raw || r.date_raw < dFrom)) return false
            if (dTo && (!r.date_raw || r.date_raw > dTo)) return false
            if (residency !== '' && String(r.from_opol === true || r.from_opol === 1 || String(r.from_opol) === '1' ? 1 : 0) !== residency) return false
            return true
        })
        if (clearBtn) clearBtn.classList.toggle('hidden', !(q || dFrom || dTo || residency))
        renderRows(filtered)
    }

    function setRefreshing(isLoading) {
        if (!refreshBtn) return
        var icon = refreshBtn.querySelector('svg')
        refreshBtn.disabled = isLoading
        refreshBtn.classList.toggle('opacity-70', isLoading)
        if (icon) icon.classList.toggle('animate-spin', isLoading)
    }

    function loadData() {
        if (typeof window.fetchDashboardData !== 'function') return
        setRefreshing(true)
        window.fetchDashboardData('records')
            .then(function (payload) {
                var rows = (payload && payload.data && Array.isArray(payload.data.records)) ? payload.data.records : []
                allRows = rows
                applyFilters()
            })
            .catch(function () {
                allRows = []
                renderRows([])
            })
            .then(function () { setRefreshing(false) })
    }

    if (searchEl) searchEl.addEventListener('input', applyFilters)
    if (dateFromEl) dateFromEl.addEventListener('change', applyFilters)
    if (dateToEl) dateToEl.addEventListener('change', applyFilters)
    if (residencyFilterEl) residencyFilterEl.addEventListener('change', applyFilters)
    if (clearBtn) clearBtn.addEventListener('click', function () {
        if (searchEl) searchEl.value = ''
        if (dateFromEl) dateFromEl.value = ''
        if (dateToEl) dateToEl.value = ''
        if (residencyFilterEl) residencyFilterEl.value = ''
        applyFilters()
    })
    if (refreshBtn) refreshBtn.addEventListener('click', loadData)

    // "Details & history" opens the full user-profile page for that patient.
    // Rows are rebuilt on every load, so the handler is delegated.
    if (body) {
        body.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-lab-open-profile]')
            if (!btn || typeof window.openPatientProfilePage !== 'function') return
            var patientId = btn.getAttribute('data-lab-open-profile')
            if (patientId) window.openPatientProfilePage(patientId)
        })
    }

    // ===== Print: only this card should appear on the printed page =====
    if (printBtn) printBtn.addEventListener('click', function () {
        if (printedOnEl) printedOnEl.textContent = 'Printed on ' + new Date().toLocaleString()
        document.body.classList.add('labRecordsPrintMode')
        window.print()
    })
    window.addEventListener('afterprint', function () {
        document.body.classList.remove('labRecordsPrintMode')
    })

    loadData()
})();
</script>