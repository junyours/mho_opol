<style>
  /* ===== PRINT: show only the Ultrasound Records card, hide the rest of the app ===== */
  .labUsPrintOnly { display: none; }
  #labUsRecordsPrintRoot,
  #labUsRecordsPrintRoot * { border-color: #0f172a !important; }
  @media print {
    body.labUsPrintMode * { visibility: hidden !important; }
    body.labUsPrintMode #labUsRecordsPrintRoot,
    body.labUsPrintMode #labUsRecordsPrintRoot * { visibility: visible !important; }
    body.labUsPrintMode #labUsRecordsPrintRoot {
      position: fixed; top: 0; left: 0; width: 100%; margin: 0; padding: 16px;
      z-index: 99999; background: #fff;
    }
    body.labUsPrintMode #labUsRecordsPrintRoot .labUsNoPrint { display: none !important; }
    body.labUsPrintMode #labUsRecordsPrintRoot .labUsPrintOnly { display: block !important; }
    body.labUsPrintMode #labUsRecordsPrintRoot .bg-white { box-shadow: none !important; border: none !important; }
  }
</style>

<div class="space-y-5" id="labUsRecordsPrintRoot">

    {{-- Page header (title only; actions live in the toolbar below) --}}
    <div>
        <h1 class="mb-1 text-2xl font-semibold text-slate-900">Ultrasound Records</h1>
        <p class="text-sm text-slate-500">List of all ultrasound patient results.</p>
        <p class="mt-1 text-xs text-slate-500 labUsPrintOnly" id="labUsPrintedOn"></p>
    </div>

    <div class="overflow-hidden bg-white border shadow-sm border-slate-200 rounded-2xl">

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-slate-200 bg-slate-50/40 labUsNoPrint">
            <div class="relative w-full sm:w-80">
                <x-lucide-search class="absolute w-4 h-4 -translate-y-1/2 pointer-events-none text-slate-400 left-3 top-1/2" />
                <input type="text" id="labUsRecSearch"
                       class="w-full h-10 rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-[0.875rem] text-slate-800 placeholder:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none transition-all"
                       placeholder="Search patient name or service" autocomplete="off">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="labUsRecStatusFilter" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.875rem] text-slate-700 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                    <option value="">All statuses</option>
                    <option value="awaiting_result">Awaiting result</option>
                    <option value="completed">Completed</option>
                </select>

                <span class="hidden w-px h-6 mx-1 sm:block bg-slate-200"></span>

                <button type="button" id="labUsRecResetBtn"
                        class="inline-flex items-center h-10 gap-2 px-3.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-[0.875rem] font-semibold hover:bg-slate-50 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-green-200 transition-colors">
                    <x-lucide-rotate-cw class="w-4 h-4 text-slate-500" />
                    Reset
                </button>
                <button type="button" id="labUsRecPrintBtn"
                        class="inline-flex items-center h-10 gap-2 px-3.5 rounded-xl bg-green-600 text-white text-[0.875rem] font-semibold hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-300 transition-colors">
                    <x-lucide-printer class="w-4 h-4" />
                    Print
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[400px]">
            <table class="w-full text-left text-[0.875rem] text-slate-600 whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Patient name</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Services</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Exam date</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Status</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold text-right labUsNoPrint">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="labUsRecTableBody">
                    <tr>
                        <td colspan="5" class="px-4 py-16 text-center">
                            <div class="flex flex-col items-center gap-2.5">
                                <div class="flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400">
                                    <x-lucide-activity class="w-5 h-5" />
                                </div>
                                <p class="text-sm font-medium text-slate-600">No ultrasound records found</p>
                                <p class="text-[0.82rem] text-slate-400">Records will appear here once the backend is connected.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Footer --}}
        <div class="flex items-center justify-between px-5 py-3 border-t border-slate-200 bg-slate-50/40 labUsNoPrint">
            <p class="text-sm text-slate-500" id="labUsRecCount">Showing 0 records</p>
        </div>
    </div>
</div>

{{-- ── View Services modal (lives outside the print root, so it never shows up when printing) ── --}}
<div id="labUsRecModal" class="hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-[2px] items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="labUsRecModalTitle">
    <div class="w-full max-w-2xl max-h-[85vh] rounded-2xl bg-white shadow-[0_20px_80px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-slate-200 shrink-0">
            <div class="flex items-center min-w-0 gap-3">
                <div class="flex items-center justify-center w-10 h-10 text-purple-600 rounded-full bg-purple-50 shrink-0">
                    <x-lucide-activity class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-base font-semibold truncate text-slate-900" id="labUsRecModalTitle">Patient Services</h2>
                    <p class="text-[0.82rem] text-slate-500 mt-0.5" id="labUsRecModalSub">Ultrasound services for this patient</p>
                </div>
            </div>
            <button type="button" id="labUsRecModalClose" aria-label="Close" class="flex items-center justify-center transition-colors rounded-lg w-9 h-9 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
        <div class="flex-1 min-h-0 p-6 overflow-y-auto bg-slate-50/40" id="labUsRecModalBody">
            <p class="py-8 text-sm text-center text-slate-400">No services available.</p>
        </div>
    </div>
</div>

<script>
(function () {
    if (typeof window.apiFetch !== 'function') return

    var searchEl = document.getElementById('labUsRecSearch')
    var statusEl = document.getElementById('labUsRecStatusFilter')
    var resetBtn = document.getElementById('labUsRecResetBtn')
    var printBtn = document.getElementById('labUsRecPrintBtn')
    var body = document.getElementById('labUsRecTableBody')
    var countEl = document.getElementById('labUsRecCount')
    var modal = document.getElementById('labUsRecModal')
    var modalClose = document.getElementById('labUsRecModalClose')
    var modalBody = document.getElementById('labUsRecModalBody')
    var modalTitle = document.getElementById('labUsRecModalTitle')
    var modalSub = document.getElementById('labUsRecModalSub')
    var printedOnEl = document.getElementById('labUsPrintedOn')

    var allRows = []      // flat records from the backend
    var allPatients = []  // grouped: one row per patient

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
    }

    function statusBadge(st) {
        st = String(st || 'awaiting_result').toLowerCase()
        var done = st === 'completed'
        var cls = done ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-orange-50 text-orange-700 border-orange-200'
        var dot = done ? 'bg-emerald-500' : 'bg-orange-500'
        return '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[0.8rem] font-semibold ' + cls + '">' +
            '<span class="w-1.5 h-1.5 rounded-full ' + dot + '"></span>' + (done ? 'Completed' : 'Awaiting result') + '</span>'
    }

    function dateValue(d) {
        var t = Date.parse(d || '')
        return isNaN(t) ? 0 : t
    }

    // ===== Group flat records into one row per patient, with unique services =====
    function groupRows(rows) {
        var map = {}, order = []
        rows.forEach(function (r) {
            var key = String(r.patient_name || '').trim().toLowerCase()
            if (!map[key]) {
                map[key] = { patient_name: r.patient_name, services: [], exam_date: r.exam_date || '' }
                order.push(key)
            }
            var g = map[key]
            var svcName = String(r.service_name || '').trim() || 'Unknown Service'
            var st = String(r.status || 'awaiting_result').toLowerCase()

            // Dedupe: same service + same exam date = same item
            var existing = null
            for (var i = 0; i < g.services.length; i++) {
                if (g.services[i].service_name.toLowerCase() === svcName.toLowerCase() &&
                    g.services[i].exam_date === (r.exam_date || '')) { existing = g.services[i]; break }
            }
            if (existing) {
                // Prefer the completed record if there are two of the same
                if (existing.status !== 'completed' && st === 'completed') {
                    existing.id = r.id
                    existing.status = st
                }
            } else {
                g.services.push({ id: r.id, service_name: svcName, exam_date: r.exam_date || '', status: st })
            }
            if (dateValue(r.exam_date) > dateValue(g.exam_date)) g.exam_date = r.exam_date
        })

        return order.map(function (k) {
            var g = map[k]
            g.service_count = g.services.length
            g.display_service = g.services.length ? g.services[0].service_name : 'N/A'
            g.overall_status = g.services.every(function (s) { return s.status === 'completed' })
                ? 'completed' : 'awaiting_result'
            return g
        })
    }

    function closeModal() {
        if (!modal) return
        modal.classList.add('hidden')
        modal.classList.remove('flex')
    }

    function openServices(patient) {
        if (!modal || !patient) return
        if (modalTitle) modalTitle.textContent = patient.patient_name || 'Patient Services'
        if (modalSub) modalSub.textContent = 'Ultrasound services for this patient'
        if (modalBody) {
            var services = Array.isArray(patient.services) ? patient.services : []
            if (!services.length) {
                modalBody.innerHTML = '<p class="py-8 text-sm text-center text-slate-400">No ultrasound services for this patient.</p>'
            } else {
                var html = '<div class="space-y-3">'
                services.forEach(function (svc) {
                    var st = String(svc.status || 'awaiting_result').toLowerCase()
                    var url = '/dashboard/laboratory?role=laboratory&section=results&view=' + encodeURIComponent(svc.id || '') + '&type=ultrasound'
                    var sub = (st === 'completed' ? 'Result released' : 'Result pending') + (svc.exam_date ? ' • ' + escapeHtml(svc.exam_date) : '')
                    html += '<div class="flex items-center justify-between gap-4 p-4 bg-white border rounded-xl border-slate-200">' +
                        '<div class="min-w-0"><div class="text-[0.9rem] font-semibold truncate text-slate-800">' + escapeHtml(svc.service_name || 'Unknown Service') + '</div>' +
                        '<div class="text-[0.8rem] text-slate-400 mt-0.5">' + sub + '</div></div>' +
                        '<div class="flex items-center gap-3 shrink-0">' + statusBadge(st) +
                        (st === 'completed'
                            ? '<a href="' + url + '" data-spa-nav="1" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-green-200 bg-green-50 text-green-700 text-[0.8rem] font-semibold hover:bg-green-100 transition-colors">View</a>'
                            : '<a href="' + url + '" data-spa-nav="1" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors">Encode result</a>') +
                        '</div></div>'
                })
                html += '</div>'
                modalBody.innerHTML = html
            }
        }
        modal.classList.remove('hidden')
        modal.classList.add('flex')
    }

    function renderRows(rows) {
        if (!body) return
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="5" class="px-4 py-16 text-center">' +
                '<div class="flex flex-col items-center gap-2.5">' +
                '<div class="flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></div>' +
                '<p class="text-sm font-medium text-slate-600">No matching records</p>' +
                '<p class="text-[0.82rem] text-slate-400">Try a different search term or status.</p></div></td></tr>'
            if (countEl) countEl.textContent = 'Showing 0 of ' + allPatients.length + ' records'
            return
        }

        var html = ''
        rows.forEach(function (p, i) {
            html += '<tr class="transition-colors hover:bg-slate-50" data-status="' + escapeHtml(p.overall_status) + '">' +
                '<td class="px-5 py-3.5 font-medium text-slate-900">' + escapeHtml(p.patient_name || '-') + '</td>' +
                '<td class="px-5 py-3.5"><div class="flex items-center gap-2">' +
                '<span class="font-medium text-slate-800">' + escapeHtml(p.display_service || 'N/A') + '</span>' +
                (p.service_count > 1 ? '<button type="button" class="inline-flex items-center px-2 py-0.5 rounded-md bg-green-50 text-green-700 text-[0.78rem] font-semibold hover:bg-green-100 transition-colors labUsNoPrint" data-open-services="' + i + '">+' + (p.service_count - 1) + ' more</button>' : '') +
                '</div></td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(p.exam_date || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + statusBadge(p.overall_status) + '</td>' +
                '<td class="px-5 py-3.5 text-right labUsNoPrint"><button type="button" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-green-200 bg-green-50 text-green-700 text-[0.8rem] font-semibold hover:bg-green-100 transition-colors" data-open-services="' + i + '">View services</button></td>' +
                '</tr>'
        })
        body.innerHTML = html
        if (countEl) countEl.textContent = 'Showing ' + rows.length + ' of ' + allPatients.length + ' records'

        body.querySelectorAll('[data-open-services]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openServices(rows[Number(this.getAttribute('data-open-services'))])
            })
        })
    }

    function applyFilters() {
        var q = (searchEl ? searchEl.value : '').trim().toLowerCase()
        var st = statusEl ? statusEl.value : ''
        var filtered = allPatients.filter(function (p) {
            if (q) {
                var haystack = [p.patient_name, p.services.map(function (s) { return s.service_name }).join(' ')].join(' ').toLowerCase()
                if (haystack.indexOf(q) === -1) return false
            }
            if (st && p.overall_status !== st) return false
            return true
        })
        renderRows(filtered)
    }

    function setRefreshing(isLoading) {
        if (!resetBtn) return
        var icon = resetBtn.querySelector('svg')
        resetBtn.disabled = isLoading
        resetBtn.classList.toggle('opacity-70', isLoading)
        if (icon) icon.classList.toggle('animate-spin', isLoading)
    }

    function loadData() {
        if (typeof window.fetchDashboardData !== 'function') return
        setRefreshing(true)
        window.fetchDashboardData('ultrasound-records')
            .then(function (payload) {
                allRows = (payload && payload.data && Array.isArray(payload.data.records)) ? payload.data.records : []
                allPatients = groupRows(allRows)
                applyFilters()
            })
            .catch(function () {
                allRows = []
                allPatients = []
                renderRows([])
            })
            .then(function () { setRefreshing(false) })
    }

    if (searchEl) searchEl.addEventListener('input', applyFilters)
    if (statusEl) statusEl.addEventListener('change', applyFilters)
    if (resetBtn) resetBtn.addEventListener('click', function () {
        if (searchEl) searchEl.value = ''
        if (statusEl) statusEl.value = ''
        applyFilters()
        loadData()
    })
    if (modalClose) modalClose.addEventListener('click', closeModal)
    if (modal) modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal()
    })
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) closeModal()
    })

    // ===== Print: only this card should appear on the printed page =====
    if (printBtn) printBtn.addEventListener('click', function () {
        if (printedOnEl) printedOnEl.textContent = 'Printed on ' + new Date().toLocaleString()
        document.body.classList.add('labUsPrintMode')
        window.print()
    })
    window.addEventListener('afterprint', function () {
        document.body.classList.remove('labUsPrintMode')
    })

    loadData()
})();
</script>