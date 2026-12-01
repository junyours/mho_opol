<div class="space-y-5">
    <div>
        <h1 class="mb-1 text-2xl font-semibold text-slate-900">Medical Results</h1>
        <p class="text-sm text-slate-500">List of all patient results across departments.</p>
    </div>

    {{-- ── Stat cards ── --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        <div class="p-5 bg-white rounded-2xl shadow-[0_2px_12px_rgba(15,23,42,0.07)]">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center rounded-full w-9 h-9 bg-slate-100 text-slate-600">
                        <x-lucide-flask-conical class="w-4 h-4" />
                    </div>
                    <span class="text-sm font-semibold text-slate-800">Laboratory</span>
                </div>
                <svg class="w-4 h-4 text-slate-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
            </div>
            <div class="text-3xl font-bold text-slate-800" id="labResStatLab"><span class="inline-block w-12 h-8 skeleton"></span></div>
            <p class="mt-1.5 max-w-[15rem] text-[0.8rem] leading-snug text-slate-400">Lab results</p>
        </div>

        <div class="p-5 bg-white rounded-2xl shadow-[0_2px_12px_rgba(15,23,42,0.07)]">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center rounded-full w-9 h-9 bg-slate-100 text-slate-600">
                        <x-lucide-scan-line class="w-4 h-4" />
                    </div>
                    <span class="text-sm font-semibold text-slate-800">X-Ray</span>
                </div>
                <svg class="w-4 h-4 text-slate-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
            </div>
            <div class="text-3xl font-bold text-slate-800" id="labResStatXray"><span class="inline-block w-12 h-8 skeleton"></span></div>
            <p class="mt-1.5 max-w-[15rem] text-[0.8rem] leading-snug text-slate-400">X-Ray results</p>
        </div>

        <div class="p-5 bg-white rounded-2xl shadow-[0_2px_12px_rgba(15,23,42,0.07)]">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center rounded-full w-9 h-9 bg-slate-100 text-slate-600">
                        <x-lucide-activity class="w-4 h-4" />
                    </div>
                    <span class="text-sm font-semibold text-slate-800">Ultrasound</span>
                </div>
                <svg class="w-4 h-4 text-slate-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
            </div>
            <div class="text-3xl font-bold text-slate-800" id="labResStatUs"><span class="inline-block w-12 h-8 skeleton"></span></div>
            <p class="mt-1.5 max-w-[15rem] text-[0.8rem] leading-snug text-slate-400">Ultrasound results</p>
        </div>

        <div class="p-5 bg-white rounded-2xl shadow-[0_2px_12px_rgba(15,23,42,0.07)]">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center rounded-full w-9 h-9 bg-slate-100 text-slate-600">
                        <x-lucide-clipboard-list class="w-4 h-4" />
                    </div>
                    <span class="text-sm font-semibold text-slate-800">Total results</span>
                </div>
                <svg class="w-4 h-4 text-slate-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
            </div>
            <div class="text-3xl font-bold text-slate-800" id="labResStatTotal"><span class="inline-block w-12 h-8 skeleton"></span></div>
            <p class="mt-1.5 max-w-[15rem] text-[0.8rem] leading-snug text-slate-400">All medical results</p>
        </div>
    </div>

    {{-- ── Results table ── --}}
    <div class="overflow-hidden bg-white border shadow-sm border-slate-200 rounded-2xl">

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-slate-200 bg-slate-50/40">
            <div class="relative w-full sm:w-80">
                <x-lucide-search class="absolute w-4 h-4 -translate-y-1/2 pointer-events-none text-slate-400 left-3 top-1/2" />
                <input type="text" id="labResSearch"
                       class="w-full h-10 rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-[0.875rem] text-slate-800 placeholder:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none transition-all"
                       placeholder="Search patient name or service" autocomplete="off">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="labResStatusFilter" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.875rem] text-slate-700 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                    <option value="">All statuses</option>
                    <option value="awaiting_result">Awaiting result</option>
                    <option value="completed">Completed</option>
                </select>
                <select id="labResDeptFilter" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.875rem] text-slate-700 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                    <option value="">All departments</option>
                    <option value="laboratory">Laboratory</option>
                    <option value="xray">X-Ray</option>
                    <option value="ultrasound">Ultrasound</option>
                </select>
                <button type="button" id="labResClearBtn"
                        class="hidden h-10 rounded-xl px-3 text-[0.875rem] font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition-colors">
                    Clear filters
                </button>
                <span class="hidden w-px h-6 mx-1 sm:block bg-slate-200"></span>
                <button type="button" id="labResRefreshBtn"
                        class="inline-flex items-center h-10 gap-2 px-3.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-[0.875rem] font-semibold hover:bg-slate-50 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-green-200 transition-colors">
                    <x-lucide-rotate-cw class="w-4 h-4 text-slate-500" />
                    Refresh
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[400px]">
            <table class="w-full text-left text-[0.875rem] text-slate-600 whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Last name</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">First name</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Middle name</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Service</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Department</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold">Status</th>
                        <th class="px-5 py-3 text-[0.82rem] font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="labResTableBody">
                    <tr>
                        <td colspan="7" class="px-4 py-16 text-center">
                            <div class="flex flex-col items-center gap-2.5">
                                <div class="flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400">
                                    <x-lucide-clipboard-list class="w-5 h-5" />
                                </div>
                                <p class="text-sm font-medium text-slate-600">No medical results</p>
                                <p class="text-[0.82rem] text-slate-400">Results will appear here once the backend is connected.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Footer --}}
        <div class="flex items-center justify-between px-5 py-3 border-t border-slate-200 bg-slate-50/40">
            <p class="text-sm text-slate-500" id="labResCount">Showing 0 of 0 records</p>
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

    var searchEl = document.getElementById('labResSearch')
    var statusEl = document.getElementById('labResStatusFilter')
    var deptEl = document.getElementById('labResDeptFilter')
    var clearBtn = document.getElementById('labResClearBtn')
    var refreshBtn = document.getElementById('labResRefreshBtn')
    var body = document.getElementById('labResTableBody')
    var countEl = document.getElementById('labResCount')

    var allRows = []

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
    }

    function categoryFor(name) {
        var s = String(name || '').toLowerCase()
        if (s.indexOf('ultrasound') !== -1 || s.indexOf('utz') !== -1 || s.indexOf('abdomen') !== -1 || s.indexOf('transvaginal') !== -1 || s.indexOf('doppler') !== -1 || s.indexOf('thyroid') !== -1 || s.indexOf('breast') !== -1 || s.indexOf('renal') !== -1 || s.indexOf('pelvic') !== -1) return 'ultrasound'
        if (s.indexOf('lab') !== -1 || s.indexOf('urinalysis') !== -1 || s.indexOf('fecalysis') !== -1 || s.indexOf('cbc') !== -1 || s.indexOf('blood') !== -1 || s.indexOf('urine') !== -1 || s.indexOf('stool') !== -1 || s.indexOf('glucose') !== -1 || s.indexOf('lipid') !== -1 || s.indexOf('chemistry') !== -1 || s.indexOf('hematology') !== -1 || s.indexOf('cholesterol') !== -1 || s.indexOf('sugar') !== -1) return 'laboratory'
        return 'xray'
    }

    function statusBadge(status) {
        var s = String(status || 'awaiting_result').toLowerCase()
        var cfg = {
            completed:       { cls: 'bg-emerald-50 text-emerald-700 border-emerald-200', dot: 'bg-emerald-500', label: 'Completed' },
            in_progress:     { cls: 'bg-blue-50 text-blue-700 border-blue-200',          dot: 'bg-blue-500',    label: 'Processing' },
            awaiting_result: { cls: 'bg-orange-50 text-orange-700 border-orange-200',    dot: 'bg-orange-500',  label: 'Awaiting result' }
        }
        var c = cfg[s] || cfg.awaiting_result
        return '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[0.8rem] font-semibold ' + c.cls + '">' +
            '<span class="w-1.5 h-1.5 rounded-full ' + c.dot + '"></span>' + c.label + '</span>'
    }

    function deptBadge(dept) {
        var cfg = {
            laboratory: { cls: 'bg-purple-50 text-purple-700 border-purple-100', label: 'Laboratory' },
            ultrasound: { cls: 'bg-blue-50 text-blue-700 border-blue-100',       label: 'Ultrasound' },
            xray:       { cls: 'bg-slate-100 text-slate-700 border-slate-200',   label: 'X-Ray' }
        }
        var c = cfg[dept] || { cls: 'bg-slate-100 text-slate-700 border-slate-200', label: escapeHtml(dept) }
        return '<span class="inline-flex px-2.5 py-0.5 rounded-md border text-[0.8rem] font-medium ' + c.cls + '">' + c.label + '</span>'
    }

    function renderRows(rows) {
        if (!body) return
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="7" class="px-4 py-16 text-center">' +
                '<div class="flex flex-col items-center gap-2.5">' +
                '<div class="flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/></svg></div>' +
                '<p class="text-sm font-medium text-slate-600">No matching results</p>' +
                '<p class="text-[0.82rem] text-slate-400">Try a different search term or filter.</p>' +
                '</div></td></tr>'
            if (countEl) countEl.textContent = 'Showing 0 of ' + allRows.length + ' records'
            return
        }

        var html = ''
        rows.forEach(function (r, i) {
            var dept = r.department || categoryFor(r.service_name)
            var encodeUrl = '/dashboard/laboratory?role=laboratory&section=results&view=' + encodeURIComponent(r.result_id || r.id || i) + '&type=' + encodeURIComponent(dept)
            var action = (r.status || 'awaiting_result') === 'completed'
                ? '<span class="text-slate-300">-</span>'
                : '<a href="' + encodeUrl + '" data-spa-nav="1" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>Input result</a>'
            html += '<tr class="transition-colors hover:bg-slate-50">' +
                '<td class="px-5 py-3.5 font-medium text-slate-900">' + escapeHtml(r.last_name || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(r.first_name || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + escapeHtml(r.middle_name || '-') + '</td>' +
                '<td class="px-5 py-3.5 font-medium text-slate-800">' + escapeHtml(r.service_name || '-') + '</td>' +
                '<td class="px-5 py-3.5">' + deptBadge(dept) + '</td>' +
                '<td class="px-5 py-3.5">' + statusBadge(r.status) + '</td>' +
                '<td class="px-5 py-3.5 text-right">' + action + '</td>' +
                '</tr>'
        })
        body.innerHTML = html
        if (countEl) countEl.textContent = 'Showing ' + rows.length + ' of ' + allRows.length + ' records'
    }

    function applyFilters() {
        var q = (searchEl ? searchEl.value : '').trim().toLowerCase()
        var st = statusEl ? statusEl.value : ''
        var dp = deptEl ? deptEl.value : ''
        var filtered = allRows.filter(function (r) {
            if (q) {
                var haystack = [r.first_name, r.last_name, r.middle_name, r.service_name].join(' ').toLowerCase()
                if (haystack.indexOf(q) === -1) return false
            }
            if (st && String(r.status || '').toLowerCase() !== st) return false
            if (dp) {
                var dept = r.department || categoryFor(r.service_name)
                if (dept !== dp) return false
            }
            return true
        })
        if (clearBtn) clearBtn.classList.toggle('hidden', !(q || st || dp))
        renderRows(filtered)
    }

    function setStat(id, v) {
        var el = document.getElementById(id)
        if (el) el.textContent = String(v == null ? '0' : v)
    }

    function updateStats(rows, d) {
        var counts = { laboratory: 0, xray: 0, ultrasound: 0 }
        rows.forEach(function (r) {
            var dept = r.department || categoryFor(r.service_name)
            if (counts[dept] != null) counts[dept]++
        })
        setStat('labResStatLab', d.lab_count != null ? d.lab_count : counts.laboratory)
        setStat('labResStatXray', d.xray_count != null ? d.xray_count : counts.xray)
        setStat('labResStatUs', d.ultrasound_count != null ? d.ultrasound_count : counts.ultrasound)
        setStat('labResStatTotal', d.total_count != null ? d.total_count : rows.length)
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
        window.fetchDashboardData('results')
            .then(function (payload) {
                var rows = (payload && payload.data && Array.isArray(payload.data.results)) ? payload.data.results : []
                var d = (payload && payload.data) ? payload.data : {}
                allRows = rows
                updateStats(rows, d)
                applyFilters()
            })
            .catch(function () {
                allRows = []
                updateStats([], {})
                renderRows([])
            })
            .then(function () { setRefreshing(false) })
    }

    if (searchEl) searchEl.addEventListener('input', applyFilters)
    if (statusEl) statusEl.addEventListener('change', applyFilters)
    if (deptEl) deptEl.addEventListener('change', applyFilters)
    if (clearBtn) clearBtn.addEventListener('click', function () {
        if (searchEl) searchEl.value = ''
        if (statusEl) statusEl.value = ''
        if (deptEl) deptEl.value = ''
        applyFilters()
    })
    if (refreshBtn) refreshBtn.addEventListener('click', loadData)

    loadData()
})();
</script>