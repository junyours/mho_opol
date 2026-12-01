{{-- Medicines management (admin).
     The page title, breadcrumb and subtitle come from the shell, so this
     partial starts at the toolbar. One dialog serves both Add and Edit.
     API contract (unchanged): GET/POST /api/medicines, PUT /api/medicines/{id}
     GET accepts: per_page, page, search, is_active (1|0), sort (created_desc|created_asc|name_asc) --}}
@php
    $card = 'bg-white border border-slate-200/70 rounded-2xl';
    $field = 'w-full h-10 rounded-lg border border-slate-200 bg-white px-3 text-base sm:text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-bright focus:border-transparent';
    $area = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-base sm:text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-bright focus:border-transparent resize-y';
    $label = 'block text-[0.78rem] font-medium text-slate-700 mb-1.5';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-brand text-white text-[13px] font-semibold transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright focus-visible:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnGhost = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
@endphp

<style>
    .med-clamp { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    dialog.med-dialog { margin: auto; padding: 0; }
    dialog.med-dialog::backdrop { background: rgba(15, 23, 42, 0.5); }
</style>

<div id="medRoot" class="space-y-4">

    {{-- ── Toolbar ── --}}
    <div class="{{ $card }} p-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center flex-1 min-w-0">
            <div class="relative flex-1 sm:max-w-sm">
                <label for="medSearch" class="sr-only">Search medicines</label>
                <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input id="medSearch" type="search" autocomplete="off" placeholder="Search generic or brand name" class="{{ $field }} pl-9">
            </div>

            <div id="medStatusSeg" role="group" aria-label="Filter by status" class="inline-flex self-start rounded-lg bg-slate-100 p-0.5">
                <button type="button" data-status="" aria-pressed="true" class="h-9 px-3 rounded-md text-[0.78rem] font-semibold">All</button>
                <button type="button" data-status="1" aria-pressed="false" class="h-9 px-3 rounded-md text-[0.78rem] font-semibold">Active</button>
                <button type="button" data-status="0" aria-pressed="false" class="h-9 px-3 rounded-md text-[0.78rem] font-semibold">Inactive</button>
            </div>

            <div class="sm:w-44">
                <label for="medSort" class="sr-only">Sort medicines</label>
                <select id="medSort" class="{{ $field }}">
                    <option value="created_desc">Newest first</option>
                    <option value="created_asc">Oldest first</option>
                    <option value="name_asc">Name A to Z</option>
                </select>
            </div>
        </div>

        <button type="button" id="medAddBtn" class="{{ $btnPrimary }} self-start lg:self-auto">
            <x-lucide-plus class="w-4 h-4" />
            Add medicine
        </button>
    </div>

    {{-- ── List ── --}}
    <div class="{{ $card }} overflow-hidden">
        <div id="medState" class="hidden" aria-live="polite"></div>

        <div id="medList">
            {{-- Desktop table --}}
            <div class="hidden md:block overflow-x-auto scrollbar-hidden">
                <table class="min-w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            <th class="py-2.5 px-4 font-semibold">Medicine</th>
                            <th class="py-2.5 px-4 font-semibold">Category</th>
                            <th class="py-2.5 px-4 font-semibold">Indications</th>
                            <th class="py-2.5 px-4 font-semibold">Contraindications</th>
                            <th class="py-2.5 px-4 font-semibold">Status</th>
                            <th class="py-2.5 px-4 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="medTableBody"></tbody>
                </table>
            </div>
            {{-- Mobile cards --}}
            <div id="medCardList" class="md:hidden"></div>
        </div>

        <div class="flex flex-col gap-3 px-4 sm:px-5 py-3.5 border-t border-line md:flex-row md:items-center md:justify-between">
            <span id="medCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="medPager" class="flex items-center gap-1.5 flex-wrap"></div>
        </div>
    </div>
</div>

{{-- ── Add / edit dialog ── --}}
<dialog id="medFormDialog" class="med-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="medFormTitle">
    <form id="medForm" novalidate>
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="medFormTitle" class="text-base font-semibold text-slate-900">Add medicine</h2>
                <p id="medFormSubtitle" class="text-[0.78rem] text-slate-500 truncate">Fill in the details. Only the generic name is required.</p>
            </div>
            <button type="button" id="medFormClose" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        <div class="px-5 py-4 max-h-[70vh] overflow-y-auto space-y-4">
            <div id="medFormError" role="alert" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.8rem] text-red-700"></div>

            <div id="medDupBox" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3">
                <div class="flex items-start gap-2 text-[0.8rem] font-semibold text-amber-800">
                    <x-lucide-alert-circle class="w-4 h-4 mt-0.5 shrink-0" />
                    <span>A similar medicine is already stored. Check it before saving another.</span>
                </div>
                <div id="medDupList" class="mt-2 space-y-1.5"></div>
            </div>

            <div>
                <label for="medGeneric" class="{{ $label }}">Generic name <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="medGeneric" type="text" maxlength="255" required autocomplete="off" class="{{ $field }}" placeholder="e.g. Amoxicillin" aria-describedby="medGenericErr">
                <p id="medGenericErr" class="hidden mt-1 text-[0.75rem] text-red-600">Enter the generic name.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="medBrand" class="{{ $label }}">Brand name</label>
                    <input id="medBrand" type="text" maxlength="255" autocomplete="off" class="{{ $field }}" placeholder="Optional">
                </div>
                <div>
                    <label for="medCategory" class="{{ $label }}">Category</label>
                    <input id="medCategory" type="text" maxlength="100" list="medCategoryOptions" autocomplete="off" class="{{ $field }}" placeholder="Pick or type a new one">
                    <datalist id="medCategoryOptions"></datalist>
                </div>
            </div>

            <div>
                <label for="medIndications" class="{{ $label }}">Indications</label>
                <textarea id="medIndications" rows="3" class="{{ $area }}" placeholder="What the medicine is used for (optional)"></textarea>
            </div>

            <div>
                <label for="medContra" class="{{ $label }}">Contraindications</label>
                <textarea id="medContra" rows="3" class="{{ $area }}" placeholder="When it should not be given (optional)"></textarea>
            </div>
        </div>

        <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-end gap-2">
            <button type="button" id="medFormCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="submit" id="medFormSave" class="{{ $btnPrimary }}">
                <span id="medFormSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                <span id="medFormSaveLabel">Save medicine</span>
            </button>
        </div>
    </form>
</dialog>

{{-- ── Confirm (used only for deactivating) ── --}}
<dialog id="medConfirmDialog" class="med-dialog w-[calc(100%-2rem)] max-w-sm rounded-2xl bg-white border border-slate-200 shadow-2xl" aria-labelledby="medConfirmTitle">
    <div class="px-5 pt-5 pb-4">
        <h2 id="medConfirmTitle" class="text-base font-semibold text-slate-900">Deactivate medicine?</h2>
        <p id="medConfirmText" class="mt-1.5 text-[0.85rem] text-slate-600"></p>
    </div>
    <div class="px-5 py-4 border-t border-line bg-slate-50/60 flex items-center justify-end gap-2">
        <button type="button" id="medConfirmCancel" class="{{ $btnGhost }}">Cancel</button>
        <button type="button" id="medConfirmOk" class="{{ $btnPrimary }}">Deactivate</button>
    </div>
</dialog>

<script>
;(function () {
    function init() {
        var API = "{{ url('/api/medicines') }}"
        var PER_PAGE = 10
        var DEFAULT_CATEGORIES = ['Antibiotic', 'Analgesic', 'Antipyretic', 'Antihistamine', 'Anti-inflammatory', 'Antacid', 'Cough & Cold', 'Vitamins & Supplements', 'Gastrointestinal', 'Respiratory', 'Dermatological', 'Cardiovascular']

        function $(id) { return document.getElementById(id) }
        var el = {
            search: $('medSearch'), sort: $('medSort'), seg: $('medStatusSeg'), add: $('medAddBtn'),
            state: $('medState'), list: $('medList'), body: $('medTableBody'), cards: $('medCardList'),
            count: $('medCount'), pager: $('medPager'),
            dlg: $('medFormDialog'), form: $('medForm'), title: $('medFormTitle'), subtitle: $('medFormSubtitle'),
            formClose: $('medFormClose'), formCancel: $('medFormCancel'), formErr: $('medFormError'),
            dupBox: $('medDupBox'), dupList: $('medDupList'),
            generic: $('medGeneric'), genericErr: $('medGenericErr'), brand: $('medBrand'), category: $('medCategory'),
            catOptions: $('medCategoryOptions'), indications: $('medIndications'), contra: $('medContra'),
            save: $('medFormSave'), spinner: $('medFormSpinner'), saveLabel: $('medFormSaveLabel'),
            cdlg: $('medConfirmDialog'), cText: $('medConfirmText'), cOk: $('medConfirmOk'), cCancel: $('medConfirmCancel')
        }
        if (!el.state || !el.form) return

        var S = { page: 1, meta: { total: 0, last_page: 1 }, rows: [], status: '', sort: 'created_desc', token: 0, editingId: null, dupAck: false, saving: false }
        var searchTimer = null

        // ---------- helpers ----------
        function esc(v) {
            return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;')
        }
        function norm(v) { return String(v || '').toLowerCase().replace(/[^a-z0-9]+/g, '') }
        function cap(v) { v = String(v || '').trim(); return v ? v.charAt(0).toUpperCase() + v.slice(1) : '' }
        function toast(msg, type) { if (msg && typeof showToast === 'function') showToast(msg, type) }
        function apiJson(url, opts) {
            return apiFetch(url, opts).then(function (r) {
                return r.json().catch(function () { return {} }).then(function (d) { return { ok: r.ok, data: d } })
            })
        }
        function readMsg(res, fallback) {
            var d = res && res.data
            if (d && d.errors) {
                var all = []
                Object.keys(d.errors).forEach(function (k) {
                    var v = d.errors[k]
                    if (Array.isArray(v)) v.forEach(function (x) { all.push(String(x)) })
                    else if (v != null) all.push(String(v))
                })
                if (all.length) return all.join(' ')
            }
            return d && d.message ? String(d.message) : fallback
        }
        function dash(v) { return v ? esc(v) : '<span class="text-slate-400">-</span>' }

        var ICON_BOX = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>'
        var BTN_PRIMARY = 'inline-flex items-center justify-center h-9 px-4 rounded-lg bg-brand text-white text-[0.78rem] font-semibold hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright'
        var BTN_GHOST = 'inline-flex items-center justify-center h-9 px-4 rounded-lg border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright'

        // ---------- states ----------
        function show(kind, html) {
            var rows = kind === 'rows'
            el.list.classList.toggle('hidden', !rows)
            el.state.classList.toggle('hidden', rows)
            el.state.setAttribute('aria-busy', kind === 'loading' ? 'true' : 'false')
            if (!rows) el.state.innerHTML = html
        }
        function stateBox(title, body, actions) {
            return '<div class="py-14 px-4 flex flex-col items-center text-center gap-2">' +
                '<div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">' + ICON_BOX + '</div>' +
                '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
                '<div class="text-[0.8rem] text-slate-500 max-w-sm">' + body + '</div>' +
                (actions ? '<div class="mt-2 flex items-center gap-2">' + actions + '</div>' : '') + '</div>'
        }
        function skeleton() {
            var out = ''
            for (var i = 0; i < 6; i++) {
                out += '<div class="flex items-center gap-4 px-5 py-4 border-b border-line last:border-0">' +
                    '<span class="skeleton block h-4 w-40"></span><span class="skeleton block h-4 w-24"></span>' +
                    '<span class="skeleton block h-4 flex-1"></span><span class="skeleton block h-6 w-16 rounded-full"></span></div>'
            }
            return out
        }
        function hasFilters() { return !!(el.search.value.trim() || S.status !== '') }

        // ---------- loading ----------
        function query(page) {
            var p = ['per_page=' + PER_PAGE, 'page=' + page, 'sort=' + encodeURIComponent(S.sort)]
            var q = el.search.value.trim()
            if (q) p.push('search=' + encodeURIComponent(q))
            if (S.status !== '') p.push('is_active=' + S.status)
            return API + '?' + p.join('&')
        }

        // Safety net: if the API ignores a filter, the page is still filtered here.
        function clientFilter(rows) {
            var q = el.search.value.toLowerCase().trim()
            var out = rows.filter(function (m) {
                if (S.status !== '' && !!m.is_active !== (S.status === '1')) return false
                if (!q) return true
                return [m.generic_name, m.brand_name, m.medicine_category, m.indications, m.contraindications]
                    .join(' ').toLowerCase().indexOf(q) !== -1
            })
            out.sort(function (a, b) {
                if (S.sort === 'name_asc') return String(a.generic_name || '').localeCompare(String(b.generic_name || ''))
                var ta = Date.parse(a.created_at) || 0, tb = Date.parse(b.created_at) || 0
                return S.sort === 'created_asc' ? ta - tb : tb - ta
            })
            return out
        }

        function load(page) {
            S.page = page || 1
            var token = ++S.token
            show('loading', skeleton())
            apiJson(query(S.page), { method: 'GET' }).then(function (res) {
                if (token !== S.token) return
                if (!res.ok) { fail(); return }
                var d = res.data
                S.rows = Array.isArray(d.data) ? d.data : (Array.isArray(d) ? d : [])
                S.meta = { total: d.total != null ? d.total : S.rows.length, last_page: d.last_page || 1 }
                S.page = d.current_page || S.page
                render()
            }).catch(function () { if (token === S.token) fail() })
        }

        function fail() {
            S.rows = []; S.meta = { total: 0, last_page: 1 }
            el.count.innerHTML = '&nbsp;'; el.pager.innerHTML = ''
            show('error', stateBox('Could not load medicines', 'Check your connection and try again.', '<button type="button" data-state="retry" class="' + BTN_PRIMARY + '">Try again</button>'))
        }

        // ---------- rendering ----------
        function badge(active) {
            return active
                ? '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.7rem] font-medium border bg-emerald-50 text-emerald-700 border-emerald-100">Active</span>'
                : '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.7rem] font-medium border bg-slate-50 text-slate-600 border-slate-200">Inactive</span>'
        }
        function chip(cat) {
            return cat ? '<span class="inline-flex items-center rounded-md bg-brand-soft text-brand px-2 py-0.5 text-[0.72rem] font-medium">' + esc(cap(cat)) + '</span>' : '<span class="text-slate-400">-</span>'
        }
        function actions(m) {
            var id = esc(m.medicine_id)
            var toggle = m.is_active
                ? '<button type="button" data-action="deactivate" data-id="' + id + '" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-rose-700 hover:bg-rose-50 hover:border-rose-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Deactivate</button>'
                : '<button type="button" data-action="activate" data-id="' + id + '" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-brand hover:bg-brand-soft hover:border-brand-bright focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Activate</button>'
            return '<button type="button" data-action="edit" data-id="' + id + '" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Edit</button>' + toggle
        }
        function nameCell(m) {
            return '<div class="font-semibold text-[0.82rem] text-ink">' + esc(m.generic_name || '-') + '</div>' +
                (m.brand_name ? '<div class="text-[0.75rem] text-slate-500">' + esc(m.brand_name) + '</div>' : '')
        }
        function clamp(text) {
            return text ? '<div class="med-clamp" title="' + esc(text) + '">' + esc(text) + '</div>' : '<span class="text-slate-400">-</span>'
        }

        function render() {
            var rows = clientFilter(S.rows)
            if (!rows.length) {
                el.count.innerHTML = '&nbsp;'; el.pager.innerHTML = ''
                if (hasFilters()) {
                    show('empty', stateBox('No medicines match', 'Try a different search or clear the filters.', '<button type="button" data-state="clear" class="' + BTN_GHOST + '">Clear filters</button>'))
                } else {
                    show('empty', stateBox('No medicines yet', 'Add the first medicine to start building the list.', '<button type="button" data-state="add" class="' + BTN_PRIMARY + '">Add medicine</button>'))
                }
                return
            }

            var table = '', cards = ''
            rows.forEach(function (m) {
                table += '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors align-top">' +
                    '<td class="py-3 px-4 min-w-[170px]">' + nameCell(m) + '</td>' +
                    '<td class="py-3 px-4 whitespace-nowrap">' + chip(m.medicine_category) + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-600 max-w-[260px]">' + clamp(m.indications) + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-600 max-w-[260px]">' + clamp(m.contraindications) + '</td>' +
                    '<td class="py-3 px-4 whitespace-nowrap">' + badge(!!m.is_active) + '</td>' +
                    '<td class="py-3 px-4"><div class="flex items-center justify-end gap-2">' + actions(m) + '</div></td></tr>'

                cards += '<div class="p-4 border-b border-line last:border-0 space-y-2.5">' +
                    '<div class="flex items-start justify-between gap-3"><div class="min-w-0">' + nameCell(m) + '</div>' + badge(!!m.is_active) + '</div>' +
                    (m.medicine_category ? '<div>' + chip(m.medicine_category) + '</div>' : '') +
                    (m.indications ? '<div class="text-[0.78rem] text-slate-600"><span class="font-semibold text-slate-700">Used for: </span>' + esc(m.indications) + '</div>' : '') +
                    (m.contraindications ? '<div class="text-[0.78rem] text-slate-600"><span class="font-semibold text-slate-700">Avoid when: </span>' + esc(m.contraindications) + '</div>' : '') +
                    '<div class="flex items-center gap-2 pt-1">' + actions(m) + '</div></div>'
            })
            el.body.innerHTML = table
            el.cards.innerHTML = cards
            show('rows')

            var from = (S.page - 1) * PER_PAGE + 1
            var to = from + S.rows.length - 1
            el.count.textContent = 'Showing ' + from + '–' + to + ' of ' + S.meta.total + ' medicine' + (S.meta.total === 1 ? '' : 's')
            renderPager()
        }

        function renderPager() {
            var total = S.meta.last_page, cur = S.page
            if (total <= 1) { el.pager.innerHTML = ''; return }
            var set = {}
            ;[1, total, cur - 1, cur, cur + 1].forEach(function (n) { if (n >= 1 && n <= total) set[n] = true })
            var nums = Object.keys(set).map(Number).sort(function (a, b) { return a - b })
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var on = base + 'border-slate-200 bg-white text-slate-600 hover:bg-brand-soft hover:border-brand-bright hover:text-brand'
            var off = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var act = base + 'bg-brand text-white border-transparent'
            var html = '<button type="button" data-page="' + (cur - 1) + '" class="' + (cur === 1 ? off : on) + '"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            var prev = 0
            nums.forEach(function (n) {
                if (prev && n - prev > 1) html += '<span class="px-1 text-slate-400" aria-hidden="true">…</span>'
                html += '<button type="button" data-page="' + n + '" class="' + (n === cur ? act : on) + '"' + (n === cur ? ' aria-current="page"' : '') + '>' + n + '</button>'
                prev = n
            })
            html += '<button type="button" data-page="' + (cur + 1) + '" class="' + (cur === total ? off : on) + '"' + (cur === total ? ' disabled' : '') + '>Next ›</button>'
            el.pager.innerHTML = html
        }

        // ---------- status filter look ----------
        function paintSeg() {
            el.seg.querySelectorAll('button').forEach(function (b) {
                var onNow = b.getAttribute('data-status') === S.status
                b.setAttribute('aria-pressed', onNow ? 'true' : 'false')
                b.className = 'h-9 px-3 rounded-md text-[0.78rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright ' +
                    (onNow ? 'bg-white text-ink shadow-sm' : 'text-slate-500 hover:text-ink')
            })
        }

        // ---------- category suggestions ----------
        function categoryPool() {
            var seen = {}, out = []
            S.rows.concat([]).forEach(function (m) {
                var c = String(m.medicine_category || '').trim()
                if (c && !seen[c.toLowerCase()]) { seen[c.toLowerCase()] = true; out.push(c) }
            })
            DEFAULT_CATEGORIES.forEach(function (c) { if (!seen[c.toLowerCase()]) { seen[c.toLowerCase()] = true; out.push(c) } })
            return out.sort(function (a, b) { return a.toLowerCase() < b.toLowerCase() ? -1 : 1 })
        }
        function fillCategories() {
            el.catOptions.innerHTML = categoryPool().map(function (c) { return '<option value="' + esc(c) + '"></option>' }).join('')
        }
        function canonicalCategory(v) {
            v = String(v || '').trim()
            if (!v) return ''
            var hit = categoryPool().filter(function (c) { return c.toLowerCase() === v.toLowerCase() })[0]
            return hit || v
        }

        // ---------- form dialog ----------
        function setFormError(msg) { el.formErr.textContent = msg || ''; el.formErr.classList.toggle('hidden', !msg) }
        function setGenericInvalid(bad) {
            el.genericErr.classList.toggle('hidden', !bad)
            el.generic.setAttribute('aria-invalid', bad ? 'true' : 'false')
            el.generic.classList.toggle('border-red-400', bad)
        }
        function setSaving(on) {
            S.saving = on
            el.save.disabled = on
            el.spinner.classList.toggle('hidden', !on)
        }
        function resetDup() {
            S.dupAck = false
            el.dupBox.classList.add('hidden')
            el.dupList.innerHTML = ''
            el.saveLabel.textContent = S.editingId ? 'Save changes' : 'Save medicine'
        }

        function openForm(medicine) {
            S.editingId = medicine ? medicine.medicine_id : null
            setFormError(''); setGenericInvalid(false); setSaving(false); resetDup(); fillCategories()
            el.title.textContent = medicine ? 'Edit medicine' : 'Add medicine'
            el.subtitle.textContent = medicine ? (medicine.generic_name || 'Medicine #' + medicine.medicine_id) : 'Fill in the details. Only the generic name is required.'
            el.generic.value = medicine ? (medicine.generic_name || '') : ''
            el.brand.value = medicine ? (medicine.brand_name || '') : ''
            el.category.value = medicine ? cap(medicine.medicine_category || '') : ''
            el.indications.value = medicine ? (medicine.indications || '') : ''
            el.contra.value = medicine ? (medicine.contraindications || '') : ''
            el.saveLabel.textContent = medicine ? 'Save changes' : 'Save medicine'
            if (!el.dlg.open) el.dlg.showModal()
            el.generic.focus()
        }
        function closeForm() { if (el.dlg.open) el.dlg.close() }

        function findDuplicates(body) {
            var g = norm(body.generic_name), b = norm(body.brand_name)
            function similar(m) {
                var mg = norm(m.generic_name), mb = norm(m.brand_name)
                if (g && mg && (g === mg || g.indexOf(mg) !== -1 || mg.indexOf(g) !== -1)) return true
                if (b && mb && (b === mb || b.indexOf(mb) !== -1 || mb.indexOf(b) !== -1)) return true
                return false
            }
            // Ask the server (whole list), then merge with what is already on screen.
            return apiJson(API + '?per_page=20&page=1&search=' + encodeURIComponent(body.generic_name), { method: 'GET' })
                .then(function (res) {
                    var fromApi = res.ok ? (Array.isArray(res.data.data) ? res.data.data : []) : []
                    var seen = {}, out = []
                    fromApi.concat(S.rows).forEach(function (m) {
                        if (!m || seen[m.medicine_id] || !similar(m)) return
                        seen[m.medicine_id] = true; out.push(m)
                    })
                    return out.slice(0, 3)
                }).catch(function () { return [] })
        }

        function showDup(matches) {
            el.dupList.innerHTML = matches.map(function (m) {
                return '<div class="rounded-lg bg-white border border-amber-100 px-3 py-2 text-[0.78rem]">' +
                    '<div class="font-semibold text-slate-900">' + esc(m.generic_name || '-') + (m.brand_name ? ' <span class="font-normal text-slate-500">(' + esc(m.brand_name) + ')</span>' : '') + '</div>' +
                    '<div class="text-slate-500">' + (m.is_active ? 'Active' : 'Inactive') + (m.medicine_category ? ' · ' + esc(cap(m.medicine_category)) : '') + '</div></div>'
            }).join('')
            el.dupBox.classList.remove('hidden')
            el.saveLabel.textContent = 'Save anyway'
            S.dupAck = true
        }

        function persist(body) {
            setSaving(true); setFormError('')
            var editing = S.editingId
            var req = editing
                ? apiJson(API + '/' + editing, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
                : apiJson(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
            req.then(function (res) {
                if (!res.ok) { setFormError(readMsg(res, 'Could not save the medicine. Please try again.')); return }
                closeForm()
                toast(editing ? 'Medicine updated.' : 'Medicine added.', 'success')
                load(editing ? S.page : 1)
            }).catch(function () {
                setFormError('Network error. Your changes were not saved.')
            }).then(function () { setSaving(false) })
        }

        el.form.addEventListener('submit', function (e) {
            e.preventDefault()
            if (S.saving) return
            var generic = el.generic.value.trim()
            if (!generic) { setGenericInvalid(true); el.generic.focus(); return }
            setGenericInvalid(false)
            var body = {
                generic_name: generic,
                medicine_category: canonicalCategory(el.category.value),
                brand_name: el.brand.value.trim(),
                indications: el.indications.value.trim(),
                contraindications: el.contra.value.trim()
            }
            if (S.editingId || S.dupAck) { persist(body); return }
            if (!S.editingId) body.is_active = true
            setSaving(true)
            findDuplicates(body).then(function (matches) {
                setSaving(false)
                if (matches.length) showDup(matches)
                else persist(body)
            })
        })

        ;[el.generic, el.brand].forEach(function (input) {
            input.addEventListener('input', function () {
                if (input === el.generic) setGenericInvalid(false)
                if (S.dupAck) resetDup()
            })
        })
        el.formClose.addEventListener('click', closeForm)
        el.formCancel.addEventListener('click', closeForm)

        // ---------- status change ----------
        function setActive(id, makeActive) {
            return apiJson(API + '/' + id, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ is_active: makeActive }) })
                .then(function (res) {
                    if (!res.ok) { toast(readMsg(res, 'Could not update the medicine.'), 'error'); return }
                    toast(makeActive ? 'Medicine activated.' : 'Medicine deactivated.', 'success')
                    load(S.page)
                }).catch(function () { toast('Network error. The medicine was not updated.', 'error') })
        }

        var confirmResolve = null
        function askDeactivate(name) {
            return new Promise(function (resolve) {
                confirmResolve = resolve
                el.cText.textContent = (name || 'This medicine') + ' will no longer be offered when prescribing. You can activate it again at any time.'
                el.cdlg.showModal()
                el.cCancel.focus()
            })
        }
        function endConfirm(result) {
            var r = confirmResolve; confirmResolve = null
            if (el.cdlg.open) el.cdlg.close()
            if (r) r(result)
        }
        el.cOk.addEventListener('click', function () { endConfirm(true) })
        el.cCancel.addEventListener('click', function () { endConfirm(false) })
        el.cdlg.addEventListener('close', function () { if (confirmResolve) endConfirm(false) })
        el.cdlg.addEventListener('click', function (e) { if (e.target === el.cdlg) endConfirm(false) })

        // ---------- events ----------
        function findRow(id) {
            return S.rows.filter(function (m) { return String(m.medicine_id) === String(id) })[0]
        }
        function onRowClick(e) {
            var btn = e.target.closest ? e.target.closest('button[data-action]') : null
            if (!btn) return
            var m = findRow(btn.getAttribute('data-id'))
            if (!m) return
            var action = btn.getAttribute('data-action')
            if (action === 'edit') openForm(m)
            else if (action === 'activate') setActive(m.medicine_id, true)
            else if (action === 'deactivate') {
                askDeactivate(m.generic_name).then(function (ok) { if (ok) setActive(m.medicine_id, false) })
            }
        }
        el.body.addEventListener('click', onRowClick)
        el.cards.addEventListener('click', onRowClick)

        el.state.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-state]') : null
            if (!b) return
            var k = b.getAttribute('data-state')
            if (k === 'retry') load(S.page)
            else if (k === 'add') openForm(null)
            else if (k === 'clear') {
                el.search.value = ''; S.status = ''; paintSeg(); load(1)
            }
        })

        el.pager.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-page]') : null
            if (!b || b.disabled) return
            load(parseInt(b.getAttribute('data-page'), 10) || 1)
        })

        el.seg.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button[data-status]') : null
            if (!b) return
            S.status = b.getAttribute('data-status')
            paintSeg(); load(1)
        })
        el.sort.addEventListener('change', function () { S.sort = el.sort.value; load(1) })
        el.search.addEventListener('input', function () {
            clearTimeout(searchTimer)
            searchTimer = setTimeout(function () { load(1) }, 300)
        })
        el.add.addEventListener('click', function () { openForm(null) })

        paintSeg()
        load(1)
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init)
    else init()
})()
</script>