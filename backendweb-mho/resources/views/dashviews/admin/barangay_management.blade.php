@php
    // Same design tokens as Services Management so the two admin pages read as
    // one system.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $svcField   = 'h-10 rounded-lg border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $svcToolbar = 'h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-700 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $svcLabel   = 'block text-[0.75rem] font-medium text-slate-600 mb-1';
    $svcBtnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $svcBtnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 hover:bg-slate-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed';
    $svcOverlay = 'hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4';
    $svcModal   = 'w-full rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)] overflow-hidden';
    $svcClose   = 'w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
@endphp

<div id="adminBarangayRoot" class="space-y-5">

    {{-- ── Add barangay (collapsed until needed; the whole card opens it) ── --}}
    <div id="adminBarangayFormCard" class="{{ $cardBase }} p-4 sm:p-5 cursor-pointer">
        <div class="flex items-center justify-between gap-3">
            <button type="button" id="admin_barangay_form_toggle" class="flex items-center gap-3 text-left">
                <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-lucide-plus class="w-[18px] h-[18px]" /></span>
                <span>
                    <span class="block text-[0.9rem] font-semibold text-slate-900">Add barangay</span>
                    <span class="block text-[0.75rem] text-slate-500">Create a new barangay entry with its official PSGC code.</span>
                </span>
            </button>
            <button type="button" id="admin_barangay_form_toggle_btn" class="inline-flex items-center h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 transition-colors">Show</button>
        </div>

        <div id="admin_barangay_form_body" class="hidden">
            <form id="adminAddBarangayForm" class="mt-5 pt-5 border-t border-line grid gap-4 grid-cols-1 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label for="admin_barangay_name" class="{{ $svcLabel }}">Barangay name</label>
                    <input id="admin_barangay_name" type="text" maxlength="255" class="{{ $svcField }} w-full" required placeholder="e.g. Balulang">
                </div>
                <div class="md:col-span-2">
                    <label for="admin_barangay_code" class="{{ $svcLabel }}">Barangay code</label>
                    <input id="admin_barangay_code" type="text" maxlength="20" class="{{ $svcField }} w-full" required placeholder="e.g. 1004321017">
                </div>

                <div class="md:col-span-4 flex items-center justify-end gap-2 pt-1">
                    <button type="submit" id="adminAddBarangayBtn" class="{{ $svcBtnPrimary }}">
                        <span id="adminAddBarangaySpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span>Add Barangay</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Main card: filters + table ── --}}
    <div class="{{ $cardBase }} overflow-visible">

        <div class="p-4 sm:p-5 border-b border-line">
            <div class="flex flex-col gap-3 md:flex-row md:items-end">
                <div class="flex-1">
                    <label for="admin_barangay_search" class="{{ $svcLabel }}">Search barangays</label>
                    <div class="relative">
                        <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="admin_barangay_search" type="text" autocomplete="off" class="{{ $svcToolbar }} w-full pl-9" placeholder="Search by name or code">
                    </div>
                </div>
                <div class="w-full md:w-56">
                    <label for="admin_barangay_type_filter" class="{{ $svcLabel }}">Type</label>
                    <select id="admin_barangay_type_filter" class="{{ $svcToolbar }} w-full">
                        <option value="">All</option>
                        <option value="official">Official (14)</option>
                        <option value="custom">Outside</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="overflow-visible scrollbar-hidden min-h-[450px]">
            <table class="min-w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-4 sm:px-5 font-semibold">Barangay</th>
                        <th class="py-2.5 px-4 font-semibold">Barangay code</th>
                        <th class="py-2.5 px-4 font-semibold">Type</th>
                        <th class="py-2.5 px-4 sm:px-5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="admin_barangay_table_body">
                    @for ($i = 0; $i < 5; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-3 w-32"></span></td>
                        <td class="py-3.5 px-4"><span class="skeleton h-3 w-24"></span></td>
                        <td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td>
                        <td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-28 ml-auto"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <span id="adminBarangayCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="adminBarangayPagination" class="flex items-center gap-1.5"></div>
        </div>
    </div>
</div>

{{-- ══════════ Confirm dialog ══════════ --}}
<div id="adminBarangayConfirmOverlay" class="{{ $svcOverlay }} z-[90]" role="dialog" aria-modal="true" aria-labelledby="adminBarangayConfirmMessage">
    <div class="{{ $svcModal }} max-w-md">
        <div class="px-5 py-4 border-b border-line">
            <div class="flex items-start gap-3">
                <div id="adminBarangayConfirmIcon" class="w-9 h-9 shrink-0 rounded-xl bg-amber-50 ring-1 ring-amber-100 flex items-center justify-center text-amber-700">
                    <x-lucide-info class="w-[18px] h-[18px]" />
                </div>
                <div class="flex-1">
                    <h3 id="adminBarangayConfirmMessage" class="text-sm font-semibold text-slate-900">Confirm action</h3>
                    <p class="text-[0.75rem] text-slate-500 mt-0.5">Please review before confirming</p>
                </div>
            </div>
        </div>
        <div class="px-5 py-4">
            <div id="adminBarangayConfirmDetails" class="bg-slate-50 rounded-xl border border-line p-4 text-[0.8rem] text-slate-700 leading-relaxed space-y-2">
                <div class="flex items-start gap-2 text-slate-600">
                    <x-lucide-alert-circle class="w-3.5 h-3.5 mt-0.5 text-slate-400 flex-shrink-0" />
                    <span class="text-slate-700">Are you sure you want to perform this action?</span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-200 text-xs text-amber-700 bg-amber-50/60 -mx-2 px-2 py-1.5 rounded-md flex items-center gap-2">
                    <x-lucide-info class="w-3.5 h-3.5" />
                    <span>This action cannot be undone</span>
                </div>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-line flex items-center justify-end gap-2">
            <button type="button" id="adminBarangayConfirmCancel" class="{{ $svcBtnGhost }}">Cancel</button>
            <button type="button" id="adminBarangayConfirmOk" class="{{ $svcBtnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

{{-- ══════════ Row "more actions" menu ══════════ --}}
<div id="adminBarangayRowMenu" class="hidden fixed z-[70] w-44 rounded-xl border border-slate-200 bg-white p-1 shadow-[0_12px_32px_rgba(15,23,42,0.16)]" role="menu"></div>

{{-- ══════════ Edit barangay modal ══════════ --}}
<div id="adminBarangayEditOverlay" class="{{ $svcOverlay }} z-50" role="dialog" aria-modal="true" aria-labelledby="adminBarangayEditTitle">
    <div class="{{ $svcModal }} max-w-lg">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div id="adminBarangayEditTitle" class="text-sm font-semibold text-slate-900">Edit barangay</div>
                <div id="adminBarangayEditSubtitle" class="text-[0.75rem] text-slate-500 truncate">Update the barangay details.</div>
            </div>
            <button type="button" id="adminBarangayEditClose" aria-label="Close" class="{{ $svcClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="p-5 max-h-[75vh] overflow-y-auto">
            <div id="adminBarangayEditError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
            <form id="adminBarangayEditForm" class="grid grid-cols-1 gap-4">
                <div>
                    <label for="adminBarangayEditName" class="{{ $svcLabel }}">Barangay name</label>
                    <input id="adminBarangayEditName" type="text" maxlength="255" class="{{ $svcField }} w-full" required>
                </div>
                <div>
                    <label for="adminBarangayEditCode" class="{{ $svcLabel }}">Barangay code</label>
                    <input id="adminBarangayEditCode" type="text" maxlength="20" class="{{ $svcField }} w-full" required>
                </div>
                <div class="flex items-start justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5">
                    <div class="min-w-0">
                        <label for="adminBarangayEditOfficial" class="block cursor-pointer text-[0.75rem] font-semibold text-slate-700">Official barangay</label>
                        <p class="mt-0.5 text-[0.68rem] leading-relaxed text-slate-500">
                            Official means one of the 14 PSA PSGC barangays of Opol. Official and outside barangays are ranked separately in Statistics.
                        </p>
                    </div>
                    <label class="relative mt-0.5 inline-flex shrink-0 cursor-pointer items-center">
                        <input id="adminBarangayEditOfficial" type="checkbox" class="peer sr-only">
                        <span class="block h-5 w-9 rounded-full bg-slate-300 transition-colors duration-150 peer-checked:bg-green-500 peer-focus-visible:ring-2 peer-focus-visible:ring-green-300"></span>
                        <span class="pointer-events-none absolute left-0.5 top-0.5 block h-4 w-4 rounded-full bg-white shadow transition-transform duration-150 peer-checked:translate-x-4"></span>
                    </label>
                </div>
                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" id="adminBarangayEditCancel" class="{{ $svcBtnGhost }}">Cancel</button>
                    <button type="submit" id="adminBarangayEditSave" class="{{ $svcBtnPrimary }}">
                        <span id="adminBarangayEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span>Save changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
            var addForm = document.getElementById('adminAddBarangayForm')
            var nameInput = document.getElementById('admin_barangay_name')
            var codeInput = document.getElementById('admin_barangay_code')
            var addBtn = document.getElementById('adminAddBarangayBtn')
            var addSpinner = document.getElementById('adminAddBarangaySpinner')
            var searchInput = document.getElementById('admin_barangay_search')
            var typeFilter = document.getElementById('admin_barangay_type_filter')
            var tableBody = document.getElementById('admin_barangay_table_body')
            var countChip = document.getElementById('adminBarangayCount')
            var pagination = document.getElementById('adminBarangayPagination')
            var formToggle = document.getElementById('admin_barangay_form_toggle')
            var formToggleBtn = document.getElementById('admin_barangay_form_toggle_btn')
            var formBody = document.getElementById('admin_barangay_form_body')
            var formCard = document.getElementById('adminBarangayFormCard')

            var editOverlay = document.getElementById('adminBarangayEditOverlay')
            var editClose = document.getElementById('adminBarangayEditClose')
            var editCancel = document.getElementById('adminBarangayEditCancel')
            var editForm = document.getElementById('adminBarangayEditForm')
            var editSubtitle = document.getElementById('adminBarangayEditSubtitle')
            var editError = document.getElementById('adminBarangayEditError')
            var editName = document.getElementById('adminBarangayEditName')
            var editCode = document.getElementById('adminBarangayEditCode')
            var editOfficial = document.getElementById('adminBarangayEditOfficial')
            var editSave = document.getElementById('adminBarangayEditSave')
            var editSpinner = document.getElementById('adminBarangayEditSpinner')

            var confirmOverlay = document.getElementById('adminBarangayConfirmOverlay')
            var confirmMessage = document.getElementById('adminBarangayConfirmMessage')
            var confirmDetails = document.getElementById('adminBarangayConfirmDetails')
            var confirmIcon = document.getElementById('adminBarangayConfirmIcon')
            var confirmOk = document.getElementById('adminBarangayConfirmOk')
            var confirmCancel = document.getElementById('adminBarangayConfirmCancel')

            var rowMenu = document.getElementById('adminBarangayRowMenu')
            var rowMenuAnchor = null

            var barangays = []
            var editingId = null
            var confirmResolver = null
            var barangayCurrentPage = 1
            var barangayMeta = { current_page: 1, last_page: 1, total: 0, per_page: 10 }
            var barangayPerPage = 10

            if (!tableBody) return

            function escapeHtml(text) {
                return String(text || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;')
            }

            function readApiResult(response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, status: response.status, data: data }
                }).catch(function () {
                    return { ok: response.ok, status: response.status, data: null }
                })
            }

            function readApiMessage(result, fallback) {
                if (!result) return fallback
                if (result.data && result.data.errors) {
                    var all = []
                    Object.keys(result.data.errors).forEach(function (key) {
                        var val = result.data.errors[key]
                        if (Array.isArray(val)) val.forEach(function (item) { all.push(String(item)) })
                        else if (val != null) all.push(String(val))
                    })
                    if (all.length) return all.join(' ')
                }
                if (result.data && result.data.message) return String(result.data.message)
                return fallback
            }

            function showInlineBox(el, message) {
                if (!el) return
                el.textContent = message || ''
                el.classList.toggle('hidden', !message)
            }

            function showError(message) {
                if (message && typeof window.showToast === 'function') window.showToast(message, 'error')
            }
            function showSuccess(message) {
                if (message && typeof window.showToast === 'function') window.showToast(message, 'success')
            }

            function findBarangay(id) {
                var key = String(id)
                for (var i = 0; i < barangays.length; i++) {
                    if (String(barangays[i].barangay_id) === key) return barangays[i]
                }
                return null
            }

            function hasActiveFilter() {
                var query = searchInput ? String(searchInput.value || '').trim() : ''
                var type = typeFilter ? String(typeFilter.value || '') : ''
                return !!(query || type)
            }

            // ── Pagination (same layout as Services Management) ──
            function renderBarangayPagination() {
                if (!pagination) return
                var total = barangayMeta.total
                var countEl = countChip
                if (total === 0) {
                    if (countEl) countEl.textContent = 'No barangays'
                    pagination.innerHTML = ''
                    return
                }
                var totalPages = barangayMeta.last_page
                var currentPage = barangayMeta.current_page
                var perPage = barangayMeta.per_page || barangayPerPage
                var from = (currentPage - 1) * perPage + 1
                var to = Math.min(currentPage * perPage, total)
                if (countEl) countEl.textContent = 'Showing ' + from + '–' + to + ' of ' + total

                if (totalPages <= 1) { pagination.innerHTML = ''; return }

                var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
                var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
                var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
                var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'

                var first = Math.max(1, currentPage - 2)
                var last = Math.min(totalPages, first + 4)
                first = Math.max(1, last - 4)

                var html = '<button type="button" class="' + (currentPage === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (currentPage === 1 ? ' disabled' : '') + '>‹ Prev</button>'
                if (first > 1) {
                    html += '<button type="button" class="' + btnInactive + '" data-page="1">1</button>'
                    if (first > 2) html += '<span class="px-1 text-slate-400">…</span>'
                }
                for (var i = first; i <= last; i++) {
                    html += '<button type="button" class="' + (i === currentPage ? btnActive : btnInactive) + '" data-page="' + i + '"' + (i === currentPage ? ' aria-current="page"' : '') + '>' + i + '</button>'
                }
                if (last < totalPages) {
                    if (last < totalPages - 1) html += '<span class="px-1 text-slate-400">…</span>'
                    html += '<button type="button" class="' + btnInactive + '" data-page="' + totalPages + '">' + totalPages + '</button>'
                }
                html += '<button type="button" class="' + (currentPage === totalPages ? btnDisabled : btnInactive) + '" data-page="next"' + (currentPage === totalPages ? ' disabled' : '') + '>Next ›</button>'
                pagination.innerHTML = html

                pagination.querySelectorAll('button[data-page]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        if (btn.disabled) return
                        var p = btn.getAttribute('data-page')
                        if (p === 'prev') barangayCurrentPage = Math.max(1, currentPage - 1)
                        else if (p === 'next') barangayCurrentPage = Math.min(totalPages, currentPage + 1)
                        else barangayCurrentPage = parseInt(p, 10) || 1
                        loadBarangays()
                    })
                })
            }

            // ── Row "more actions" menu ──
            var ICON_MORE = '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/></svg>'
            var ICON_TRASH = '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>'

            function closeRowMenu() {
                if (rowMenu) rowMenu.classList.add('hidden')
                rowMenuAnchor = null
            }

            function openRowMenu(anchor, barangay) {
                if (!rowMenu) return
                var isOfficial = !!barangay.is_official
                var itemClass = 'w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[0.78rem] font-medium transition-colors '

                // Official barangays (the 14 PSA PSGC ones) cannot be deleted
                // from this UI; the delete item is dimmed and non-interactive.
                var deleteItem = isOfficial
                    ? '<button type="button" role="menuitem" disabled title="One of the 14 official Opol barangays" class="' + itemClass + 'text-slate-300 cursor-not-allowed">' + ICON_TRASH + 'Delete</button>'
                    : '<button type="button" role="menuitem" data-action="delete" class="' + itemClass + 'text-rose-700 hover:bg-rose-50">' + ICON_TRASH + 'Delete</button>'

                rowMenu.innerHTML = deleteItem

                var deleteBtn = rowMenu.querySelector('[data-action="delete"]')
                if (deleteBtn) {
                    deleteBtn.addEventListener('click', function () {
                        closeRowMenu()
                        requestDelete(barangay.barangay_id)
                    })
                }

                rowMenu.classList.remove('hidden')
                var rect = anchor.getBoundingClientRect()
                var menuW = rowMenu.offsetWidth
                var menuH = rowMenu.offsetHeight
                var left = Math.max(8, Math.min(rect.right - menuW, window.innerWidth - menuW - 8))
                var top = rect.bottom + 4
                if (top + menuH > window.innerHeight - 8) top = Math.max(8, rect.top - menuH - 4)
                rowMenu.style.left = left + 'px'
                rowMenu.style.top = top + 'px'
                rowMenuAnchor = anchor
            }

            document.addEventListener('click', function (e) {
                if (!rowMenu || rowMenu.classList.contains('hidden')) return
                if (rowMenu.contains(e.target)) return
                closeRowMenu()
            })
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeRowMenu() })
            window.addEventListener('resize', closeRowMenu)
            window.addEventListener('scroll', closeRowMenu, true)

            // ── Table render ──
            function renderTable() {
                renderBarangayPagination()

                if (!barangays.length) {
                    tableBody.innerHTML = '<tr><td colspan="4" class="py-16 text-center"><div class="flex flex-col items-center justify-center gap-2.5 px-4">' +
                        '<div class="w-12 h-12 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div>' +
                        '<div class="text-sm font-semibold text-slate-700">' + (hasActiveFilter() ? 'No barangays match your filters' : 'No barangays yet') + '</div>' +
                        '<div class="text-[0.78rem] text-slate-500 max-w-xs">' + (hasActiveFilter() ? 'Try a different search or clear the filters.' : 'Use “Add barangay” above to create the first entry.') + '</div>' +
                    '</div></td></tr>'
                    return
                }

                tableBody.innerHTML = barangays.map(function (row) {
                    var isOfficial = !!row.is_official
                    var badge = isOfficial
                        ? '<span class="inline-flex items-center gap-1.5 rounded-full border border-green-100 bg-green-50 text-green-700 px-2.5 py-0.5 text-[0.72rem] font-semibold"><span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>Official</span>'
                        : '<span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 text-slate-600 px-2.5 py-0.5 text-[0.72rem] font-semibold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Outside</span>'

                    var actionBtn = 'h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40'

                    return '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                        '<td class="py-3 px-4 sm:px-5 text-[0.82rem] font-semibold text-ink">' + escapeHtml(row.barangay_name) + '</td>' +
                        '<td class="py-3 px-4 text-[0.78rem] text-slate-500 tabular-nums whitespace-nowrap">' + escapeHtml(row.barangay_code) + '</td>' +
                        '<td class="py-3 px-4">' + badge + '</td>' +
                        '<td class="py-3 px-4 sm:px-5">' +
                            '<div class="flex items-center justify-end gap-1.5">' +
                                '<button type="button" class="' + actionBtn + ' admin-barangay-edit" data-barangay-id="' + escapeHtml(String(row.barangay_id)) + '">Edit</button>' +
                                '<button type="button" class="admin-barangay-more w-8 h-8 shrink-0 rounded-lg border border-slate-200 bg-white flex items-center justify-center text-slate-500 hover:border-green-300 hover:bg-green-50 hover:text-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40" data-barangay-id="' + escapeHtml(String(row.barangay_id)) + '" aria-haspopup="menu" aria-label="More actions">' + ICON_MORE + '</button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>'
                }).join('')

                tableBody.querySelectorAll('.admin-barangay-edit').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        openEdit(this.getAttribute('data-barangay-id'))
                    })
                })

                tableBody.querySelectorAll('.admin-barangay-more').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.stopPropagation()
                        var id = this.getAttribute('data-barangay-id')
                        var row = findBarangay(id)
                        if (!row) return
                        if (rowMenuAnchor === this && rowMenu && !rowMenu.classList.contains('hidden')) {
                            closeRowMenu()
                            return
                        }
                        openRowMenu(this, row)
                    })
                })
            }

            // ── Load ──
            function loadBarangays() {
                closeRowMenu()
                tableBody.innerHTML = '<tr class="border-b border-line"><td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-3 w-32"></span></td><td class="py-3.5 px-4"><span class="skeleton h-3 w-24"></span></td><td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td><td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-28 ml-auto"></span></td></tr>'.repeat(5)

                var query = searchInput ? String(searchInput.value || '').trim() : ''
                var type = typeFilter ? String(typeFilter.value || '') : ''
                var params = 'per_page=' + barangayPerPage + '&page=' + barangayCurrentPage
                if (query) params += '&search=' + encodeURIComponent(query)
                if (type) params += '&type=' + encodeURIComponent(type)

                apiFetch("{{ url('/api/barangays/manage') }}?" + params, { method: 'GET' })
                    .then(readApiResult)
                    .then(function (result) {
                        if (!result.ok) {
                            showError(readApiMessage(result, 'Failed to load barangays.'))
                            tableBody.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-[0.78rem] text-slate-400">Unable to load barangays.</td></tr>'
                            return
                        }
                        var payload = result.data || {}
                        barangayMeta = {
                            current_page: payload.current_page || 1,
                            last_page: payload.last_page || 1,
                            total: payload.total || 0,
                            per_page: payload.per_page || barangayPerPage
                        }
                        if (barangayCurrentPage > barangayMeta.last_page && barangayMeta.last_page >= 1) {
                            barangayCurrentPage = barangayMeta.last_page
                            loadBarangays()
                            return
                        }
                        barangays = Array.isArray(payload.data) ? payload.data : []
                        renderTable()
                    })
                    .catch(function () {
                        showError('Network error while loading barangays.')
                        tableBody.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-[0.78rem] text-slate-400">Unable to load barangays.</td></tr>'
                    })
            }

            function setAddSubmitting(isSubmitting) {
                if (addBtn) addBtn.disabled = !!isSubmitting
                if (addSpinner) addSpinner.classList.toggle('hidden', !isSubmitting)
            }
            function setEditSubmitting(isSubmitting) {
                if (editSave) editSave.disabled = !!isSubmitting
                if (editSpinner) editSpinner.classList.toggle('hidden', !isSubmitting)
            }

            // ── Confirm modal ──
            function closeConfirm(result) {
                if (confirmOverlay) {
                    confirmOverlay.classList.add('hidden')
                    confirmOverlay.classList.remove('flex')
                }
                var resolver = confirmResolver
                confirmResolver = null
                if (typeof resolver === 'function') resolver(!!result)
            }

            function confirmAction(message, options) {
                return new Promise(function (resolve) {
                    if (!confirmOverlay || !confirmMessage || !confirmOk || !confirmCancel) {
                        resolve(window.confirm(message || 'Are you sure?'))
                        return
                    }
                    confirmMessage.textContent = message || 'Are you sure?'
                    var danger = !!(options && options.danger)
                    var confirmText = options && options.confirmText ? String(options.confirmText) : 'Confirm'
                    confirmOk.textContent = confirmText
                    confirmOk.className = danger
                        ? 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-rose-600 text-white text-[0.8rem] font-semibold hover:bg-rose-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/50 disabled:opacity-50 disabled:cursor-not-allowed'
                        : 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed'

                    if (confirmIcon) {
                        confirmIcon.classList.toggle('bg-rose-50', danger)
                        confirmIcon.classList.toggle('ring-rose-100', danger)
                        confirmIcon.classList.toggle('text-rose-700', danger)
                        confirmIcon.classList.toggle('bg-amber-50', !danger)
                        confirmIcon.classList.toggle('ring-amber-100', !danger)
                        confirmIcon.classList.toggle('text-amber-700', !danger)
                    }

                    if (confirmDetails) {
                        var details = (options && options.details) ? options.details : ''
                        if (details) {
                            confirmDetails.innerHTML = details
                            confirmDetails.classList.remove('hidden')
                        } else {
                            confirmDetails.innerHTML = ''
                            confirmDetails.classList.add('hidden')
                        }
                    }

                    confirmResolver = resolve
                    confirmOverlay.classList.remove('hidden')
                    confirmOverlay.classList.add('flex')
                })
            }

            if (confirmOk) confirmOk.addEventListener('click', function () { closeConfirm(true) })
            if (confirmCancel) confirmCancel.addEventListener('click', function () { closeConfirm(false) })
            if (confirmOverlay) {
                confirmOverlay.addEventListener('click', function (e) {
                    if (e.target === confirmOverlay) closeConfirm(false)
                })
            }

            // ── Edit modal ──
            function openEdit(id) {
                var row = findBarangay(id)
                if (!row || !editOverlay) return

                editingId = String(row.barangay_id)
                showInlineBox(editError, '')
                setEditSubmitting(false)
                if (editName) editName.value = row.barangay_name || ''
                if (editCode) editCode.value = row.barangay_code || ''
                if (editOfficial) editOfficial.checked = !!row.is_official
                if (editSubtitle) {
                    editSubtitle.textContent = row.is_official
                        ? 'Official Opol barangay - ranked on its own in Statistics.'
                        : 'Outside barangay - shown under "Other barangay/s" in Statistics.'
                }
                editOverlay.classList.remove('hidden')
                editOverlay.classList.add('flex')
                if (editName) editName.focus()
            }

            function closeEdit() {
                if (!editOverlay) return
                editOverlay.classList.add('hidden')
                editOverlay.classList.remove('flex')
                editingId = null
            }

            if (editClose) editClose.addEventListener('click', closeEdit)
            if (editCancel) editCancel.addEventListener('click', closeEdit)
            if (editOverlay) {
                editOverlay.addEventListener('click', function (e) {
                    if (e.target === editOverlay) closeEdit()
                })
            }

            // ── Delete ──
            function requestDelete(id) {
                var row = findBarangay(id)
                if (!row) return
                if (row.is_official) {
                    showError('Official Opol barangays cannot be deleted.')
                    return
                }

                confirmAction('Delete barangay "' + row.barangay_name + '"?', {
                    confirmText: 'Delete',
                    danger: true,
                    details: '<div class="text-xs text-slate-500 leading-relaxed">This removes <span class="font-semibold text-slate-700">' + escapeHtml(row.barangay_name) + '</span> from the barangay list. Barangays that patients are already assigned to cannot be deleted.</div>'
                }).then(function (confirmed) {
                    if (!confirmed) return
                    apiFetch("{{ url('/api/barangays') }}/" + encodeURIComponent(id), { method: 'DELETE' })
                        .then(readApiResult)
                        .then(function (result) {
                            if (!result.ok) {
                                showError(readApiMessage(result, 'Failed to delete barangay.'))
                                return
                            }
                            showSuccess((result.data && result.data.message) ? result.data.message : 'Barangay deleted.')
                            loadBarangays()
                        })
                        .catch(function () { showError('Network error while deleting barangay.') })
                })
            }

            // ── Toggles ──
            function setFormOpen(open) {
                if (!formBody || !formToggleBtn) return
                formBody.classList.toggle('hidden', !open)
                formToggleBtn.textContent = open ? 'Hide' : 'Show'
                if (formCard) formCard.classList.toggle('cursor-pointer', !open)
            }

            if (formToggle) {
                formToggle.addEventListener('click', function (e) {
                    e.stopPropagation()
                    setFormOpen(!formBody || formBody.classList.contains('hidden'))
                })
            }
            if (formToggleBtn) {
                formToggleBtn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    setFormOpen(!formBody || formBody.classList.contains('hidden'))
                })
            }
            if (formCard) {
                formCard.addEventListener('click', function (e) {
                    if (formBody && formBody.contains(e.target)) return
                    if (formToggle && formToggle.contains(e.target)) return
                    if (formToggleBtn && formToggleBtn.contains(e.target)) return
                    setFormOpen(!formBody || formBody.classList.contains('hidden'))
                })
            }

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    barangayCurrentPage = 1
                    loadBarangays()
                })
            }
            if (typeFilter) {
                typeFilter.addEventListener('change', function () {
                    barangayCurrentPage = 1
                    loadBarangays()
                })
            }

            // ── Add form ──
            if (addForm) {
                addForm.addEventListener('submit', function (event) {
                    event.preventDefault()
                    var name = nameInput ? String(nameInput.value || '').trim() : ''
                    var code = codeInput ? String(codeInput.value || '').trim() : ''
                    if (!name) { showError('Barangay name is required.'); return }
                    if (!code) { showError('Barangay code is required.'); return }

                    setAddSubmitting(true)
                    apiFetch("{{ url('/api/barangays') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ barangay_name: name, barangay_code: code })
                    })
                        .then(readApiResult)
                        .then(function (result) {
                            setAddSubmitting(false)
                            if (!result.ok) {
                                showError(readApiMessage(result, 'Failed to add barangay.'))
                                return
                            }
                            if (nameInput) nameInput.value = ''
                            if (codeInput) codeInput.value = ''
                            showSuccess((result.data && result.data.message) ? result.data.message : 'Barangay added.')
                            loadBarangays()
                        })
                        .catch(function () {
                            setAddSubmitting(false)
                            showError('Network error while adding barangay.')
                        })
                })
            }

            // ── Edit form ──
            if (editForm) {
                editForm.addEventListener('submit', function (event) {
                    event.preventDefault()
                    if (!editingId) return
                    var name = editName ? String(editName.value || '').trim() : ''
                    var code = editCode ? String(editCode.value || '').trim() : ''
                    if (!name) { showInlineBox(editError, 'Barangay name is required.'); return }
                    if (!code) { showInlineBox(editError, 'Barangay code is required.'); return }

                    setEditSubmitting(true)
                    apiFetch("{{ url('/api/barangays') }}/" + encodeURIComponent(editingId), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            barangay_name: name,
                            barangay_code: code,
                            is_official: !!(editOfficial && editOfficial.checked)
                        })
                    })
                        .then(readApiResult)
                        .then(function (result) {
                            setEditSubmitting(false)
                            if (!result.ok) {
                                showInlineBox(editError, readApiMessage(result, 'Failed to update barangay.'))
                                return
                            }
                            closeEdit()
                            showSuccess((result.data && result.data.message) ? result.data.message : 'Barangay updated.')
                            loadBarangays()
                        })
                        .catch(function () {
                            setEditSubmitting(false)
                            showInlineBox(editError, 'Network error while updating barangay.')
                        })
                })
            }

            loadBarangays()
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>