@php
    // Same design tokens as the dashboard and User Management
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $vInput = 'h-10 rounded-lg border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    // Toolbar controls use rounded-xl at h-10, like the dashboard's pill.
    $vToolbarInput = 'h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-700 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $vLabel = 'block text-[0.75rem] font-medium text-slate-600 mb-1';
    $vBtnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $vBtnGhost = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 hover:bg-slate-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed';
    $vBtnDanger = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-[0.8rem] font-semibold hover:bg-rose-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/30 disabled:opacity-50 disabled:cursor-not-allowed';
    // Same as the dashboard's pill: white surface, hairline outline, ink text.
    $vIconBtn = 'w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $vOverlay = 'hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4';
    $vModal = 'w-full rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)]';
    $vClose = 'w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    // Clickable KPI card: same hover as the dashboard's navCard.
    $vStat = $cardBase . ' admin-verif-stat-card text-left p-5 cursor-pointer transition-all hover:border-green-300 hover:shadow-[0_8px_24px_rgba(22,163,74,0.10)] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $vStatLabel = 'flex items-center gap-2.5 text-[0.82rem] font-medium text-mute';
    $vChip = 'admin-verif-type-chip shrink-0 h-8 px-3 rounded-full border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
@endphp

<style>
    #adminVerifRoot .vf-chips { scrollbar-width: none; }
    #adminVerifRoot .vf-chips::-webkit-scrollbar { display: none; }
</style>

<div id="adminVerifRoot" class="space-y-5">

    {{-- Status overview: each card doubles as a filter.
         Color lives only on the status dot; numbers stay slate-900 like the dashboard KPIs. --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <button type="button" data-status-filter="" class="{{ $vStat }}" title="Show all requests">
            <div class="{{ $vStatLabel }}"><span class="w-2 h-2 rounded-full bg-slate-400"></span>All requests</div>
            <div id="admin_verif_stat_total" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Show all</div>
        </button>
        <button type="button" data-status-filter="pending" class="{{ $vStat }}" title="Show pending requests only">
            <div class="{{ $vStatLabel }}"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Pending</div>
            <div id="admin_verif_stat_pending" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Waiting for review</div>
        </button>
        <button type="button" data-status-filter="approved" class="{{ $vStat }}" title="Show approved requests only">
            <div class="{{ $vStatLabel }}"><span class="w-2 h-2 rounded-full bg-green-500"></span>Approved</div>
            <div id="admin_verif_stat_approved" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Verified patients</div>
        </button>
        <button type="button" data-status-filter="rejected" class="{{ $vStat }}" title="Show rejected requests only">
            <div class="{{ $vStatLabel }}"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Rejected</div>
            <div id="admin_verif_stat_rejected" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Need a new document</div>
        </button>
    </div>

    <div class="{{ $cardBase }} overflow-hidden">

        {{-- Toolbar --}}
        <div class="p-4 sm:p-5 border-b border-line space-y-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input id="admin_verif_search" type="text" autocomplete="off" aria-label="Search verifications" class="{{ $vToolbarInput }} w-full pl-9 pr-9" placeholder="Search by patient name, email or request ID">
                    <button type="button" id="adminVerifSearchClear" aria-label="Clear search" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-md items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <x-lucide-x class="w-[14px] h-[14px]" />
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <select id="admin_verif_sort" aria-label="Sort requests" class="{{ $vToolbarInput }}">
                        <option value="date_desc">Newest first</option>
                        <option value="date_asc">Oldest first</option>
                    </select>
                    <button type="button" id="adminVerifRefreshBtn" title="Refresh list" aria-label="Refresh list" class="{{ $vIconBtn }}">
                        <x-lucide-refresh-cw class="w-[16px] h-[16px]" />
                    </button>
                </div>
            </div>

            <div class="vf-chips flex items-center gap-2 overflow-x-auto pb-0.5" id="admin_verif_type_chips" role="group" aria-label="Filter by verification type">
                <button type="button" data-type-filter="" class="{{ $vChip }}">All types</button>
                <button type="button" data-type-filter="senior" class="{{ $vChip }}">Senior</button>
                <button type="button" data-type-filter="pwd" class="{{ $vChip }}">PWD</button>
                <button type="button" data-type-filter="pregnant" class="{{ $vChip }}">Pregnant</button>
                <button type="button" data-type-filter="hinterlands" class="{{ $vChip }}">Hinterlands</button>
                <button type="button" data-type-filter="none" class="{{ $vChip }}">Regular</button>
            </div>

            <div id="adminVerifActiveFilters" class="hidden flex-wrap items-center gap-2 text-[0.75rem]"></div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto scrollbar-hidden min-h-[420px]">
            <table class="min-w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-4 sm:px-5 font-semibold">Patient</th>
                        <th class="py-2.5 px-4 font-semibold">Type</th>
                        <th class="py-2.5 px-4 font-semibold">Status</th>
                        <th class="py-2.5 px-4 font-semibold hidden md:table-cell">Uploaded</th>
                        <th class="py-2.5 px-4 font-semibold hidden lg:table-cell">Reviewed by</th>
                        <th class="py-2.5 px-4 sm:px-5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="admin_verif_table_body">
                    @for ($i = 0; $i < 5; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3.5 px-4 sm:px-5"><div class="flex items-center gap-3"><span class="skeleton w-9 h-9 rounded-full"></span><div class="space-y-1.5"><span class="skeleton h-3 w-32"></span><span class="skeleton h-3 w-40"></span></div></div></td>
                        <td class="py-3.5 px-4"><span class="skeleton h-5 w-16"></span></td>
                        <td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td>
                        <td class="py-3.5 px-4 hidden md:table-cell"><span class="skeleton h-3 w-20"></span></td>
                        <td class="py-3.5 px-4 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>
                        <td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-20 ml-auto"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <span id="adminVerifResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="adminVerifPagination" class="flex items-center gap-1.5"></div>
        </div>
    </div>
</div>

{{-- ══════════ Review panel ══════════ --}}
<div id="adminVerifDocPanelOverlay" class="{{ $vOverlay }} z-[80]">
    <div role="dialog" aria-modal="true" aria-labelledby="adminVerifPanelTitle" class="{{ $vModal }} max-w-4xl h-[90vh] flex flex-col md:flex-row overflow-hidden">
        {{-- History (left / top) --}}
        <div class="md:w-[40%] max-h-[35%] md:max-h-none border-b md:border-b-0 md:border-r border-slate-200 flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0">
                <div id="adminVerifPanelTitle" class="text-sm font-semibold text-slate-900">Upload history</div>
                <div id="adminVerifDocPanelSubtitle" class="text-[0.75rem] text-slate-500 truncate">Loading...</div>
            </div>
            <div id="adminVerifHistoryBody" class="flex-1 overflow-y-auto p-3 space-y-2">
                <div class="text-center text-[0.78rem] text-slate-500 py-8">Loading history...</div>
            </div>
        </div>

        {{-- Details (right / bottom) --}}
        <div class="flex-1 flex flex-col min-h-0 bg-slate-50/50">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-center justify-between gap-3 bg-white">
                <div class="text-sm font-semibold text-slate-900">Patient details</div>
                <button type="button" id="adminVerifDocPanelClose" aria-label="Close" class="{{ $vClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="shrink-0 px-5 py-3 border-b border-line bg-white">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="adminVerifApproveBtn" class="{{ $vBtnPrimary }} flex-1 sm:flex-none">Approve</button>
                    <button type="button" id="adminVerifRejectBtn" class="{{ $vBtnDanger }} flex-1 sm:flex-none">Reject</button>
                    <button type="button" id="adminVerifOverrideBtn" class="{{ $vBtnGhost }} sm:ml-auto flex-1 sm:flex-none">Override status</button>
                </div>
                <p id="adminVerifFinalHint" class="hidden mt-2 text-[0.75rem] text-slate-600"></p>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                <div id="adminVerifPatientCard" class="rounded-xl border border-slate-200/70 bg-white p-4">
                    <div class="text-[0.78rem] text-slate-500">Select a request.</div>
                </div>
                <div>
                    <div class="text-[0.75rem] font-medium text-slate-600 mb-1.5">Latest uploaded document</div>
                    <div id="adminVerifDocMainWrap" class="rounded-xl border border-slate-200/70 bg-white overflow-hidden h-[16rem] flex items-center justify-center text-[0.78rem] text-slate-500 transition cursor-default">
                        Select a request.
                    </div>
                    <div id="adminVerifDocHint" class="mt-2 text-[0.75rem] text-slate-500">Image previews can be opened fullscreen for a closer look.</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Fullscreen image viewer --}}
    <div id="adminVerifImageViewer" role="dialog" aria-modal="true" aria-label="Document viewer" class="hidden fixed inset-0 z-[95] bg-slate-950/90 p-4 md:p-6">
        <div class="flex h-full flex-col">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div id="adminVerifImageViewerTitle" class="truncate text-sm font-semibold text-white">Verification document</div>
                <div class="flex items-center gap-2">
                    <button type="button" id="adminVerifZoomOut" aria-label="Zoom out" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 bg-white/10 text-white hover:bg-white/20"><x-lucide-minus class="w-[16px] h-[16px]" /></button>
                    <button type="button" id="adminVerifZoomReset" aria-label="Reset zoom" class="h-10 rounded-lg border border-white/15 bg-white/10 px-3 text-[0.78rem] font-semibold text-white hover:bg-white/20">100%</button>
                    <button type="button" id="adminVerifZoomIn" aria-label="Zoom in" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 bg-white/10 text-white hover:bg-white/20"><x-lucide-plus class="w-[16px] h-[16px]" /></button>
                    <button type="button" id="adminVerifImageViewerClose" aria-label="Close viewer" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/15 bg-white/10 text-white hover:bg-white/20"><x-lucide-x class="w-[16px] h-[16px]" /></button>
                </div>
            </div>
            <div id="adminVerifImageViewerStage" class="relative flex-1 overflow-hidden rounded-2xl border border-white/10 bg-slate-900/80">
                <img id="adminVerifImageViewerImg" src="" alt="Verification document" class="absolute inset-0 h-full w-full object-contain select-none" style="transform: translate(0px, 0px) scale(1); transform-origin: center center;" draggable="false">
            </div>
        </div>
    </div>
</div>

{{-- ══════════ Approve / reject / override confirmation ══════════ --}}
<div id="adminVerifActionOverlay" class="{{ $vOverlay }} z-[90]">
    <div role="dialog" aria-modal="true" aria-labelledby="adminVerifActionTitle" class="{{ $vModal }} max-w-lg max-h-[90vh] overflow-y-auto p-5">
        <div class="flex items-start gap-3">
            <div id="adminVerifActionIcon" class="w-9 h-9 shrink-0 rounded-xl bg-brand-soft flex items-center justify-center text-brand">
                <x-lucide-shield-check class="w-[18px] h-[18px]" />
            </div>
            <div class="flex-1 min-w-0">
                <div id="adminVerifActionTitle" class="text-sm font-semibold text-slate-900">Confirm</div>
                <div id="adminVerifActionMessage" class="text-[0.8rem] text-slate-600 mt-0.5"></div>
            </div>
        </div>
        <div id="adminVerifActionDetails" class="mt-4 text-[0.78rem] text-slate-700 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3"></div>
        <div id="adminVerifActionDocWrap" class="mt-3 rounded-xl border border-slate-200 bg-slate-50 overflow-hidden h-32 flex items-center justify-center text-[0.75rem] text-slate-500">No document preview.</div>
        <div id="adminVerifRejectReasonWrap" class="hidden mt-4">
            <label for="adminVerifRejectReason" class="{{ $vLabel }}">Reason for rejecting</label>
            <select id="adminVerifRejectReason" class="{{ $vInput }} w-full">
                <option value="Blurry document">Blurry document</option>
                <option value="Invalid Document">Invalid document</option>
                <option value="Expired Document">Expired document</option>
                <option value="Mismatch Information">Information does not match</option>
                <option value="Cropped Document">Cropped document</option>
            </select>
            <p class="mt-1.5 text-[0.75rem] text-slate-500">The patient will see this reason.</p>
        </div>
        <div id="adminVerifOverrideStatusWrap" class="hidden mt-4">
            <label for="adminVerifOverrideStatus" class="{{ $vLabel }}">New status</label>
            <select id="adminVerifOverrideStatus" class="{{ $vInput }} w-full">
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
            <p class="mt-1.5 text-[0.75rem] text-slate-500">This replaces the current status and is saved in the audit log.</p>
        </div>
        <div class="mt-5 flex items-center justify-end gap-2">
            <button id="adminVerifActionCancel" type="button" class="{{ $vBtnGhost }}">Cancel</button>
            <button id="adminVerifActionConfirm" type="button" class="{{ $vBtnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
            // Selected chip is soft green so solid green stays reserved for the primary action.
            var CHIP_ON = ['bg-green-50', 'text-green-700', 'border-green-300']
            var CHIP_OFF = ['bg-white', 'text-slate-600', 'border-slate-200', 'hover:bg-slate-50']
            var STAT_ON = ['ring-2', 'ring-green-500/40', 'border-green-300']
            var STATUS_STYLES = {
                pending: { pill: 'bg-amber-50 text-amber-700 border-amber-100', dot: 'bg-amber-500', label: 'Pending' },
                approved: { pill: 'bg-green-50 text-green-700 border-green-100', dot: 'bg-green-500', label: 'Approved' },
                rejected: { pill: 'bg-rose-50 text-rose-700 border-rose-100', dot: 'bg-rose-500', label: 'Rejected' }
            }
            var TYPE_LABELS = { senior: 'Senior', pwd: 'PWD', pregnant: 'Pregnant', hinterlands: 'Hinterlands', none: 'Regular', regular: 'Regular' }

            // ───────────── State ─────────────
            var state = { page: 1, q: '', status: '', type: '', sort: 'date_desc', items: null, payload: null, reqId: 0, error: false }
            var searchTimer = null

            // ───────────── Element refs ─────────────
            function $(id) { return document.getElementById(id) }
            var rootEl = $('adminVerifRoot')
            var searchInput = $('admin_verif_search')
            var searchClear = $('adminVerifSearchClear')
            var sortSelect = $('admin_verif_sort')
            var refreshBtn = $('adminVerifRefreshBtn')
            var tableBody = $('admin_verif_table_body')

            var docPanelOverlay = $('adminVerifDocPanelOverlay')
            var docPanelClose = $('adminVerifDocPanelClose')
            var docPanelSubtitle = $('adminVerifDocPanelSubtitle')
            var patientCard = $('adminVerifPatientCard')
            var docMainWrap = $('adminVerifDocMainWrap')
            var docHint = $('adminVerifDocHint')
            var historyBody = $('adminVerifHistoryBody')
            var panelApproveBtn = $('adminVerifApproveBtn')
            var panelRejectBtn = $('adminVerifRejectBtn')
            var overrideBtn = $('adminVerifOverrideBtn')
            var finalHint = $('adminVerifFinalHint')

            var actionOverlay = $('adminVerifActionOverlay')
            var actionTitle = $('adminVerifActionTitle')
            var actionMessage = $('adminVerifActionMessage')
            var actionDetails = $('adminVerifActionDetails')
            var actionDocWrap = $('adminVerifActionDocWrap')
            var actionCancel = $('adminVerifActionCancel')
            var actionConfirm = $('adminVerifActionConfirm')
            var actionIcon = $('adminVerifActionIcon')
            var rejectReasonWrap = $('adminVerifRejectReasonWrap')
            var rejectReasonSelect = $('adminVerifRejectReason')
            var overrideStatusWrap = $('adminVerifOverrideStatusWrap')
            var overrideStatusSelect = $('adminVerifOverrideStatus')

            var imageViewer = $('adminVerifImageViewer')
            var imageViewerTitle = $('adminVerifImageViewerTitle')
            var imageViewerStage = $('adminVerifImageViewerStage')
            var imageViewerImg = $('adminVerifImageViewerImg')
            var imageViewerClose = $('adminVerifImageViewerClose')
            var zoomInButton = $('adminVerifZoomIn')
            var zoomOutButton = $('adminVerifZoomOut')
            var zoomResetButton = $('adminVerifZoomReset')
            var viewer = { scale: 1, offsetX: 0, offsetY: 0, dragging: false, startX: 0, startY: 0 }

            var currentPanelVerif = null
            var currentHistoryRows = []
            var actionResolver = null
            var actionDelayTimer = null
            var actionCountdownTimer = null
            var actionLabel = 'Confirm'
            var actionBtnClass = ''
            var lastFocus = null

            // ───────────── Helpers ─────────────
            function showError(message) {
                if (message && typeof showToast === 'function') showToast(message, 'error')
            }
            function showSuccess(message) {
                if (message && typeof showToast === 'function') showToast(message, 'success')
            }
            function escapeHtml(text) {
                return String(text == null ? '' : text)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
            }
            function cap(s) {
                var v = String(s == null ? '' : s)
                return v.charAt(0).toUpperCase() + v.slice(1)
            }
            // userProfileLink lives in another file; never let a missing helper break the page.
            function profileLink(user, role, label) {
                if (user && typeof window.userProfileLink === 'function') {
                    return window.userProfileLink(user, role, label) || escapeHtml(label)
                }
                return escapeHtml(label)
            }
            function openOverlay(el) { if (el) { el.classList.remove('hidden'); el.classList.add('flex') } }
            function closeOverlay(el) { if (el) { el.classList.add('hidden'); el.classList.remove('flex') } }
            function isOpen(el) { return !!el && !el.classList.contains('hidden') }
            function apiJson(response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data }
                }).catch(function () {
                    return { ok: response.ok, data: null }
                })
            }

            function statusPill(status) {
                var key = String(status || '').toLowerCase()
                var st = STATUS_STYLES[key] || { pill: 'bg-slate-50 text-slate-600 border-slate-200', dot: 'bg-slate-400', label: key ? cap(key) : 'Unknown' }
                return '<span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[0.72rem] font-semibold ' + st.pill + '"><span class="w-1.5 h-1.5 rounded-full ' + st.dot + '"></span>' + escapeHtml(st.label) + '</span>'
            }
            function typeLabel(type) {
                var key = String(type || '').toLowerCase()
                // A regular verification stores no type at all.
                return TYPE_LABELS[key] || (key ? cap(key) : 'Regular')
            }
            function statusText(value) {
                var key = String(value || '').toLowerCase()
                return key ? cap(key) : 'Unknown'
            }
            function getPatientLabel(v) {
                var p = v && v.patient ? v.patient : null
                if (!p) return 'Unknown'
                var name = ((p.firstname || '') + ' ' + (p.middlename || '') + ' ' + (p.lastname || '')).trim().replace(/\s+/g, ' ')
                return name || p.email || ('Patient #' + p.user_id)
            }
            function getVerifierLabel(v) {
                var u = v && v.verifier ? v.verifier : null
                if (!u) return ''
                var name = ((u.firstname || '') + ' ' + (u.lastname || '')).trim()
                return name || u.email || ('User #' + u.user_id)
            }
            function initialsFor(label) {
                var words = String(label || '').split(/[\s@._-]+/).filter(Boolean)
                return (words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('') || '?').toUpperCase()
            }
            function itemId(v) { return v && (v.verification_id || v.id) }

            // Dates
            function normalizeDateValue(value) {
                if (!value) return null
                var text = String(value).trim()
                if (!text) return null
                var match = text.match(/^(\d{4})-(\d{2})-(\d{2})/)
                if (match) {
                    var parsed = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
                    return isNaN(parsed.getTime()) ? null : parsed
                }
                var date = new Date(text)
                return isNaN(date.getTime()) ? null : date
            }
            function calculateAge(value) {
                var date = normalizeDateValue(value)
                if (!date) return null
                var today = new Date()
                var age = today.getFullYear() - date.getFullYear()
                var m = today.getMonth() - date.getMonth()
                if (m < 0 || (m === 0 && today.getDate() < date.getDate())) age--
                return age < 0 ? null : age
            }
            // One readable format everywhere: "March 4, 1958 (age 68)"
            function formatBirthdate(value) {
                var date = normalizeDateValue(value)
                if (!date) return 'Not submitted'
                var text = date.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })
                var age = calculateAge(value)
                return age === null ? text : text + ' (age ' + age + ')'
            }
            function formatShortDate(value) {
                var date = normalizeDateValue(value)
                return date ? date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '-'
            }
            function fieldValue(value, fallback) {
                var text = String(value || '').trim()
                return text || (fallback || '-')
            }

            // ───────────── Stats ─────────────
            function loadStats() {
                apiFetch("{{ url('/api/patient-verifications-stats') }}", { method: 'GET' })
                    .then(apiJson)
                    .then(function (result) {
                        if (!result.ok || !result.data) return
                        var p = Number(result.data.pending) || 0
                        var a = Number(result.data.approved) || 0
                        var r = Number(result.data.rejected) || 0
                        $('admin_verif_stat_pending').textContent = String(p)
                        $('admin_verif_stat_approved').textContent = String(a)
                        $('admin_verif_stat_rejected').textContent = String(r)
                        $('admin_verif_stat_total').textContent = String(p + a + r)
                    })
                    .catch(function () {})
            }

            // ───────────── Listing ─────────────
            function buildQuery(page) {
                var params = ['per_page=10', 'page=' + encodeURIComponent(page || 1)]
                if (state.status) params.push('status=' + encodeURIComponent(state.status))
                if (state.type) params.push('type=' + encodeURIComponent(state.type))
                if (state.q.trim()) params.push('search=' + encodeURIComponent(state.q.trim()))
                params.push('sort=' + encodeURIComponent(state.sort))
                return params.join('&')
            }

            function skeletonRows() {
                var row = '<tr class="border-b border-line"><td class="py-3.5 px-4 sm:px-5"><div class="flex items-center gap-3"><span class="skeleton w-9 h-9 rounded-full"></span><div class="space-y-1.5"><span class="skeleton h-3 w-32"></span><span class="skeleton h-3 w-40"></span></div></div></td><td class="py-3.5 px-4"><span class="skeleton h-5 w-16"></span></td><td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td><td class="py-3.5 px-4 hidden md:table-cell"><span class="skeleton h-3 w-20"></span></td><td class="py-3.5 px-4 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td><td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-20 ml-auto"></span></td></tr>'
                return row + row + row + row + row
            }

            function messageRow(title, body, buttonHtml) {
                return '<tr><td colspan="6" class="py-16 text-center"><div class="flex flex-col items-center justify-center gap-2.5 px-4">' +
                    '<div class="w-12 h-12 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg></div>' +
                    '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
                    '<div class="text-[0.78rem] text-slate-500 max-w-xs">' + body + '</div>' +
                    (buttonHtml || '') +
                    '</div></td></tr>'
            }

            function hasFilters() { return !!(state.q.trim() || state.status || state.type) }

            function loadVerifications(page) {
                state.page = page || 1
                state.error = false
                var myReq = ++state.reqId
                if (tableBody) tableBody.innerHTML = skeletonRows()
                var countEl = $('adminVerifResultCount')
                if (countEl) countEl.textContent = 'Loading requests…'
                var pag = $('adminVerifPagination')
                if (pag) pag.innerHTML = ''
                if (refreshBtn && refreshBtn.querySelector('svg')) refreshBtn.querySelector('svg').classList.add('animate-spin')

                apiFetch("{{ url('/api/patient-verifications') }}?" + buildQuery(state.page), { method: 'GET' })
                    .then(apiJson)
                    .then(function (result) {
                        if (myReq !== state.reqId) return // a newer request replaced this one
                        if (!result.ok || !result.data) {
                            state.error = true
                            renderList()
                            return
                        }
                        state.payload = result.data
                        state.items = dedupeByPatient(Array.isArray(result.data.data) ? result.data.data : [])
                        renderList()
                    })
                    .catch(function () {
                        if (myReq !== state.reqId) return
                        state.error = true
                        renderList()
                    })
                    .finally(function () {
                        if (myReq !== state.reqId) return
                        if (refreshBtn && refreshBtn.querySelector('svg')) refreshBtn.querySelector('svg').classList.remove('animate-spin')
                    })
            }

            // One row per patient (their latest request); the full history is in the review panel.
            function dedupeByPatient(items) {
                var sorted = items.slice().sort(function (a, b) {
                    var da = String(a && a.created_at ? a.created_at : '')
                    var db = String(b && b.created_at ? b.created_at : '')
                    return da < db ? 1 : (da > db ? -1 : 0)
                })
                var seen = {}
                return sorted.filter(function (v) {
                    var pid = v && (v.patient_id || (v.patient && v.patient.user_id))
                    if (!pid) return true
                    if (seen[pid]) return false
                    seen[pid] = true
                    return true
                })
            }

            function rowHtml(v) {
                var id = itemId(v)
                var status = String(v.status || '').toLowerCase()
                var label = getPatientLabel(v)
                var email = v.patient && v.patient.email ? v.patient.email : ''
                var verifier = getVerifierLabel(v)
                var hasDoc = !!v.document_path
                // Pending rows get a soft-green "Review" so they stand out in the queue
                // without a column of solid green buttons competing with the page.
                var reviewClass = status === 'pending'
                    ? 'bg-green-50 border-green-200 text-green-700 hover:bg-green-100 hover:border-green-300'
                    : 'bg-white border-slate-200 text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700'
                var btn = hasDoc
                    ? '<button type="button" data-verif-review="' + escapeHtml(id) + '" class="h-8 px-3 rounded-lg border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 ' + reviewClass + '">' + (status === 'pending' ? 'Review' : 'View') + '</button>'
                    : '<span class="text-[0.75rem] text-slate-500 whitespace-nowrap">No document</span>'

                return '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                    '<td class="py-3 px-4 sm:px-5"><div class="flex items-center gap-3 min-w-0">' +
                        '<span class="w-9 h-9 shrink-0 rounded-full bg-brand-soft text-brand ring-1 ring-green-100 text-[0.72rem] font-semibold flex items-center justify-center">' + escapeHtml(initialsFor(label)) + '</span>' +
                        '<div class="min-w-0"><div class="text-[0.82rem] font-semibold text-ink truncate max-w-[220px]">' + profileLink(v.patient, 'patient', label) + '</div>' +
                        '<div class="text-[0.72rem] text-slate-500 truncate max-w-[220px]">' + (email ? escapeHtml(email) : '&nbsp;') + '</div></div>' +
                    '</div></td>' +
                    '<td class="py-3 px-4"><span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[0.72rem] font-medium text-slate-700 whitespace-nowrap">' + escapeHtml(typeLabel(v.type)) + '</span></td>' +
                    '<td class="py-3 px-4">' + statusPill(status) + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-500 hidden md:table-cell whitespace-nowrap">' + escapeHtml(formatShortDate(v.created_at)) + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-500 hidden lg:table-cell whitespace-nowrap">' + (verifier ? profileLink(v.verifier, null, verifier) : '<span class="text-slate-400">Not reviewed yet</span>') + '</td>' +
                    '<td class="py-3 px-4 sm:px-5 text-right">' + btn + '</td>' +
                    '</tr>'
            }

            function renderList() {
                if (!tableBody) return
                renderChips()
                renderStatCards()
                renderFilterTags()
                if (searchClear) {
                    searchClear.classList.toggle('hidden', !state.q)
                    searchClear.classList.toggle('inline-flex', !!state.q)
                }

                var countEl = $('adminVerifResultCount')
                var pag = $('adminVerifPagination')

                if (state.error) {
                    tableBody.innerHTML = messageRow('Could not load verifications', 'Check your connection and try again.',
                        '<button type="button" data-verif-retry class="mt-2 inline-flex items-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors">Try again</button>')
                    if (countEl) countEl.textContent = ''
                    if (pag) pag.innerHTML = ''
                    return
                }

                var items = state.items || []
                if (!items.length) {
                    tableBody.innerHTML = hasFilters()
                        ? messageRow('No requests match your filters', 'Try a different search, or clear the filters to see everything.',
                            '<button type="button" data-clear-filter="all" class="mt-2 inline-flex items-center justify-center h-9 px-4 rounded-lg border border-slate-200 bg-white text-slate-700 text-[0.78rem] font-semibold hover:bg-slate-50 transition-colors">Clear filters</button>')
                        : messageRow('No verification requests yet', 'When patients upload a document to verify their account, it will show up here.', '')
                    if (countEl) countEl.textContent = 'No requests'
                    if (pag) pag.innerHTML = ''
                    return
                }

                tableBody.innerHTML = items.map(rowHtml).join('')
                renderFooter(state.payload || {})
            }

            function renderFooter(payload) {
                var countEl = $('adminVerifResultCount')
                var pag = $('adminVerifPagination')
                if (!countEl || !pag) return
                var total = Number(payload.total) || 0
                var lastPage = Number(payload.last_page) || 1
                var current = Number(payload.current_page) || 1
                var perPage = Number(payload.per_page) || 10
                var from = payload.from || ((current - 1) * perPage + 1)
                var to = payload.to || Math.min(current * perPage, total)
                countEl.textContent = total ? 'Showing ' + from + '–' + to + ' of ' + total : 'No requests'

                if (lastPage <= 1) { pag.innerHTML = ''; return }

                var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
                var on = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
                var off = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
                var act = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
                var first = Math.max(1, current - 2)
                var last = Math.min(lastPage, first + 4)
                first = Math.max(1, last - 4)

                var html = '<button type="button" class="' + (current === 1 ? off : on) + '" data-page="prev"' + (current === 1 ? ' disabled' : '') + '>‹ Prev</button>'
                if (first > 1) {
                    html += '<button type="button" class="' + on + '" data-page="1">1</button>'
                    if (first > 2) html += '<span class="px-1 text-slate-400">…</span>'
                }
                for (var i = first; i <= last; i++) {
                    html += '<button type="button" class="' + (i === current ? act : on) + '" data-page="' + i + '"' + (i === current ? ' aria-current="page"' : '') + '>' + i + '</button>'
                }
                if (last < lastPage) {
                    if (last < lastPage - 1) html += '<span class="px-1 text-slate-400">…</span>'
                    html += '<button type="button" class="' + on + '" data-page="' + lastPage + '">' + lastPage + '</button>'
                }
                html += '<button type="button" class="' + (current === lastPage ? off : on) + '" data-page="next"' + (current === lastPage ? ' disabled' : '') + '>Next ›</button>'
                pag.innerHTML = html
            }

            function renderChips() {
                Array.prototype.forEach.call(document.querySelectorAll('#admin_verif_type_chips .admin-verif-type-chip'), function (chip) {
                    var on = (chip.getAttribute('data-type-filter') || '') === state.type
                    CHIP_ON.forEach(function (c) { chip.classList.toggle(c, on) })
                    CHIP_OFF.forEach(function (c) { chip.classList.toggle(c, !on) })
                    chip.setAttribute('aria-pressed', on ? 'true' : 'false')
                })
            }
            function renderStatCards() {
                Array.prototype.forEach.call(document.querySelectorAll('.admin-verif-stat-card'), function (card) {
                    var on = (card.getAttribute('data-status-filter') || '') === state.status && state.status !== ''
                    STAT_ON.forEach(function (c) { card.classList.toggle(c, on) })
                    card.setAttribute('aria-pressed', on ? 'true' : 'false')
                })
            }
            function renderFilterTags() {
                var box = $('adminVerifActiveFilters')
                if (!box) return
                var tagClass = 'inline-flex items-center gap-1 rounded-full bg-green-50 border border-green-100 pl-2.5 pr-1 py-0.5 text-green-800 font-medium'
                var tags = []
                function tag(label, key) {
                    return '<span class="' + tagClass + '">' + escapeHtml(label) + '<button type="button" data-clear-filter="' + key + '" aria-label="Remove filter" class="w-4 h-4 rounded-full inline-flex items-center justify-center text-green-700 hover:bg-green-100">×</button></span>'
                }
                if (state.q.trim()) tags.push(tag('Search: “' + state.q.trim() + '”', 'q'))
                if (state.status) tags.push(tag('Status: ' + (STATUS_STYLES[state.status] ? STATUS_STYLES[state.status].label : cap(state.status)), 'status'))
                if (state.type) tags.push(tag('Type: ' + typeLabel(state.type), 'type'))
                if (!tags.length) {
                    box.classList.add('hidden'); box.classList.remove('flex'); box.innerHTML = ''
                    return
                }
                box.innerHTML = '<span class="text-slate-500">Filtered by</span>' + tags.join('') +
                    '<button type="button" data-clear-filter="all" class="ml-1 font-semibold text-slate-500 hover:text-green-700 underline-offset-2 hover:underline">Clear all</button>'
                box.classList.remove('hidden'); box.classList.add('flex')
            }

            function setFilter(key, value) {
                state[key] = value
                loadVerifications(1)
            }
            function clearFilter(key) {
                if (key === 'all' || key === 'q') { state.q = ''; if (searchInput) searchInput.value = '' }
                if (key === 'all' || key === 'status') state.status = ''
                if (key === 'all' || key === 'type') state.type = ''
                loadVerifications(1)
            }

            // ───────────── Document preview ─────────────
            function documentUrl(verificationId) {
                return "{{ url('/api/patient-verifications') }}/" + encodeURIComponent(String(verificationId)) + "/document"
            }
            function revokePreviewUrl(target) {
                if (!target) return
                var previousUrl = target.getAttribute('data-object-url')
                if (previousUrl && window.URL && typeof window.URL.revokeObjectURL === 'function') window.URL.revokeObjectURL(previousUrl)
                target.removeAttribute('data-object-url')
            }
            function documentExtension(path) {
                var value = String(path || '')
                var dot = value.lastIndexOf('.')
                return dot === -1 ? '' : value.slice(dot + 1).toLowerCase()
            }
            function isImageDocument(contentType, ext) {
                if (String(contentType || '').indexOf('image/') === 0) return true
                return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].indexOf(String(ext || '').toLowerCase()) !== -1
            }
            function isPdfDocument(contentType, ext) {
                return String(contentType || '').indexOf('pdf') !== -1 || String(ext || '').toLowerCase() === 'pdf'
            }
            function setPreviewHtml(target, html) {
                if (!target) return
                revokePreviewUrl(target)
                target.removeAttribute('data-preview-image-url')
                target.removeAttribute('data-preview-title')
                target.classList.remove('cursor-zoom-in', 'hover:border-green-300')
                target.classList.add('cursor-default')
                target.innerHTML = html
            }

            // The document route is bearer-authenticated, so fetch it with the token and
            // show it from a blob URL (an <img> pointing at the API would get a 401).
            function fetchDocumentAsset(verification) {
                if (!verification || !verification.document_path) return Promise.reject(new Error('No document available.'))
                var ext = documentExtension(verification.document_path)
                return apiFetch(documentUrl(itemId(verification)), { method: 'GET', responseType: 'blob' })
                    .then(function (response) {
                        if (!response.ok) throw new Error('Failed to load document.')
                        var contentType = response.headers.get('Content-Type') || ''
                        return response.blob().then(function (blob) {
                            if (!window.URL || typeof window.URL.createObjectURL !== 'function' || !blob || !blob.size) {
                                throw new Error('Preview is not supported in this browser.')
                            }
                            return { url: window.URL.createObjectURL(blob), contentType: contentType || blob.type || '', extension: ext }
                        })
                    })
            }

            function setZoomable(target, asset, title, enabled) {
                if (!target) return
                target.removeAttribute('data-preview-image-url')
                target.removeAttribute('data-preview-title')
                target.classList.remove('cursor-zoom-in', 'hover:border-green-300')
                target.classList.add('cursor-default')
                if (!enabled || !asset || !asset.url) {
                    if (target === docMainWrap && docHint) docHint.textContent = 'Image previews can be opened fullscreen for a closer look.'
                    return
                }
                target.setAttribute('data-preview-image-url', asset.url)
                target.setAttribute('data-preview-title', title || 'Verification document')
                target.classList.remove('cursor-default')
                target.classList.add('cursor-zoom-in', 'hover:border-green-300')
                if (target === docMainWrap && docHint) docHint.textContent = 'Click the image to open it fullscreen and zoom in.'
            }

            function renderDocumentAsset(target, asset, title, options) {
                if (!target || !asset) return
                options = options || {}
                revokePreviewUrl(target)
                if (String(asset.url || '').indexOf('blob:') === 0) target.setAttribute('data-object-url', asset.url)

                if (isImageDocument(asset.contentType, asset.extension)) {
                    setZoomable(target, asset, title, !!options.zoomable)
                    target.innerHTML = '<div class="relative h-full w-full bg-white"><img src="' + escapeHtml(asset.url) + '" alt="' + escapeHtml(title || 'Verification document') + '" class="h-full w-full object-contain bg-white">' +
                        (options.zoomable ? '<div class="pointer-events-none absolute bottom-3 right-3 rounded-full bg-slate-900/75 px-3 py-1 text-[0.7rem] font-semibold text-white">Click to enlarge</div>' : '') + '</div>'
                    return
                }
                setZoomable(target, null, '', false)
                if (isPdfDocument(asset.contentType, asset.extension)) {
                    target.innerHTML = '<iframe src="' + escapeHtml(asset.url) + '" class="w-full h-full bg-white" title="' + escapeHtml(title || 'Verification document preview') + '"></iframe>'
                    return
                }
                target.innerHTML = '<div class="px-4 text-center"><div class="text-[0.78rem] text-slate-500 mb-3">A preview is not available for this file type.</div>' +
                    '<a href="' + escapeHtml(asset.url) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center h-9 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 hover:bg-slate-50">Open document</a></div>'
            }

            function loadDocumentPreview(target, verification, emptyMessage, loadingMessage, title, options) {
                if (!target) return Promise.resolve()
                if (!verification || !verification.document_path) {
                    setPreviewHtml(target, '<div class="text-[0.78rem] text-slate-500">' + escapeHtml(emptyMessage || 'No document uploaded.') + '</div>')
                    return Promise.resolve()
                }
                setPreviewHtml(target, '<div class="inline-flex items-center gap-2 text-[0.78rem] text-slate-500"><span class="w-4 h-4 border-2 border-slate-300 border-t-green-600 rounded-full animate-spin"></span><span>' + escapeHtml(loadingMessage || 'Loading document...') + '</span></div>')
                return fetchDocumentAsset(verification)
                    .then(function (asset) { renderDocumentAsset(target, asset, title, options) })
                    .catch(function () { setPreviewHtml(target, '<div class="px-4 text-center text-[0.78rem] text-slate-500">Could not load the document. Close this panel and try again.</div>') })
            }

            // ───────────── Fullscreen viewer ─────────────
            // The image fills the stage with object-contain, so 100% always shows
            // the whole document; zooming scales it up from the centre.
            function applyViewerTransform() {
                if (imageViewerImg) {
                    imageViewerImg.style.transform = 'translate(' + viewer.offsetX + 'px, ' + viewer.offsetY + 'px) scale(' + viewer.scale + ')'
                }
                if (zoomResetButton) zoomResetButton.textContent = Math.round(viewer.scale * 100) + '%'
            }
            function resetViewer() {
                viewer.scale = 1; viewer.offsetX = 0; viewer.offsetY = 0
                applyViewerTransform()
            }
            function setViewerScale(next) {
                viewer.scale = Math.max(1, Math.min(6, next))
                if (viewer.scale === 1) { viewer.offsetX = 0; viewer.offsetY = 0 }
                applyViewerTransform()
            }
            function closeImageViewer() {
                viewer.dragging = false
                if (imageViewer) imageViewer.classList.add('hidden')
                if (imageViewerImg) imageViewerImg.removeAttribute('src')
                resetViewer()
            }
            function openImageViewer(url, title) {
                if (!imageViewer || !imageViewerImg || !url) return
                if (imageViewerTitle) imageViewerTitle.textContent = title || 'Verification document'
                imageViewer.classList.remove('hidden')
                imageViewerImg.setAttribute('src', url)
                resetViewer()
                if (imageViewerClose) imageViewerClose.focus()
            }

            // ───────────── Review panel ─────────────
            function updatePanelActionButtons(verification) {
                var status = String(verification && verification.status || '').toLowerCase()
                var isFinal = status === 'approved' || status === 'rejected'
                if (panelApproveBtn) panelApproveBtn.disabled = isFinal
                if (panelRejectBtn) panelRejectBtn.disabled = isFinal
                if (finalHint) {
                    finalHint.classList.toggle('hidden', !isFinal)
                    finalHint.textContent = isFinal ? 'This request is already ' + status + '. Use Override status if it needs to change.' : ''
                }
            }

            function renderPatientSummary(verification) {
                if (!patientCard) return
                var patient = verification && verification.patient ? verification.patient : null
                if (!patient) {
                    patientCard.innerHTML = '<div class="text-[0.78rem] text-slate-500">Patient details are not available for this request.</div>'
                    return
                }
                function row(k, v) {
                    return '<div class="grid grid-cols-3 gap-3"><dt class="text-[0.75rem] text-slate-500">' + k + '</dt><dd class="col-span-2 text-[0.8rem] text-slate-800 break-words">' + v + '</dd></div>'
                }
                patientCard.innerHTML = '<dl class="space-y-2">' +
                    row('Name', '<span class="font-semibold">' + profileLink(patient, 'patient', getPatientLabel(verification)) + '</span>') +
                    row('Date of birth', escapeHtml(formatBirthdate(patient.birthdate))) +
                    row('Sex', escapeHtml(fieldValue(patient.sex))) +
                    row('Barangay', escapeHtml(fieldValue(patient.barangay_name, 'Not on file'))) +
                    row('Address', escapeHtml(fieldValue(patient.address, 'Not submitted'))) +
                    row('Type', escapeHtml(typeLabel(verification.type))) +
                    row('Status', statusPill(verification.status)) +
                    '</dl>'
            }

            function setMainDocumentPreview(v) {
                return loadDocumentPreview(docMainWrap, v, 'No document was uploaded for this request.', 'Loading document...', 'Verification document preview', { zoomable: true })
            }

            function showRecord(v) {
                currentPanelVerif = v
                if (docPanelSubtitle) docPanelSubtitle.textContent = getPatientLabel(v)
                renderPatientSummary(v)
                updatePanelActionButtons(v)
                setMainDocumentPreview(v)
            }

            function renderHistory(rows) {
                if (!historyBody) return
                var items = Array.isArray(rows) ? rows : []
                currentHistoryRows = items
                if (!items.length) {
                    historyBody.innerHTML = '<div class="py-10 text-center text-[0.78rem] text-slate-500">No upload history found.</div>'
                    return
                }
                var currentId = currentPanelVerif ? String(itemId(currentPanelVerif)) : ''
                historyBody.innerHTML = items.map(function (entry) {
                    var id = String(itemId(entry) || '')
                    var remarks = entry && entry.remarks ? String(entry.remarks) : ''
                    var selected = id && id === currentId
                    return '<button type="button" class="admin-verif-history-card w-full text-left rounded-xl border p-3 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 ' +
                        (selected ? 'border-green-400 bg-green-50/60' : 'border-slate-200 bg-white hover:border-green-300') + '" data-id="' + escapeHtml(id) + '">' +
                        '<div class="flex items-center justify-between gap-2 mb-1">' +
                            '<span class="text-[0.8rem] font-semibold text-slate-800">' + escapeHtml(typeLabel(entry.type)) + '</span>' + statusPill(entry.status) +
                        '</div>' +
                        '<div class="text-[0.75rem] text-slate-600 mb-1">' + (remarks ? escapeHtml(remarks) : '<span class="text-slate-500">No remarks</span>') + '</div>' +
                        '<div class="text-[0.72rem] text-slate-500">Uploaded ' + escapeHtml(formatShortDate(entry.created_at)) + '</div>' +
                        '</button>'
                }).join('')
            }

            function openDocumentPanelFor(verification) {
                if (!verification) return
                lastFocus = document.activeElement
                closeImageViewer()
                showRecord(verification)
                openOverlay(docPanelOverlay)
                if (docPanelClose) docPanelClose.focus()

                if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-500 py-8">Loading history...</div>'
                var patientId = verification.patient_id || 0
                if (!patientId) { renderHistory([]); return }

                apiFetch("{{ url('/api/patient-verifications') }}?per_page=15&patient_id=" + encodeURIComponent(String(patientId)), { method: 'GET' })
                    .then(apiJson)
                    .then(function (result) {
                        if (!result.ok || !result.data) { renderHistory([]); return }
                        var rows = Array.isArray(result.data.data) ? result.data.data : []
                        rows.sort(function (a, b) {
                            var da = String(a && a.created_at ? a.created_at : '')
                            var db = String(b && b.created_at ? b.created_at : '')
                            return da < db ? 1 : (da > db ? -1 : 0)
                        })
                        renderHistory(rows)
                    })
                    .catch(function () { renderHistory([]) })
            }

            function closeDocPanel() {
                if (!docPanelOverlay) return
                closeImageViewer()
                closeOverlay(docPanelOverlay)
                revokePreviewUrl(docMainWrap)
                if (patientCard) patientCard.innerHTML = '<div class="text-[0.78rem] text-slate-500">Select a request.</div>'
                if (docMainWrap) docMainWrap.innerHTML = 'Select a request.'
                if (historyBody) historyBody.innerHTML = ''
                if (docPanelSubtitle) docPanelSubtitle.textContent = 'Loading...'
                currentHistoryRows = []
                currentPanelVerif = null
                if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus()
            }

            // ───────────── Action modal ─────────────
            function closeActionModal(result) {
                closeOverlay(actionOverlay)
                if (actionDelayTimer) { clearTimeout(actionDelayTimer); actionDelayTimer = null }
                if (actionCountdownTimer) { clearInterval(actionCountdownTimer); actionCountdownTimer = null }
                if (actionConfirm) { actionConfirm.disabled = false; actionConfirm.textContent = actionLabel }
                if (rejectReasonWrap) rejectReasonWrap.classList.add('hidden')
                if (overrideStatusWrap) overrideStatusWrap.classList.add('hidden')
                setPreviewHtml(actionDocWrap, '<div class="text-[0.75rem] text-slate-500">No document preview.</div>')
                var resolver = actionResolver
                actionResolver = null
                if (typeof resolver === 'function') resolver(result || null)
            }

            var CONFIRM_BASE = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg text-[0.8rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 disabled:opacity-50 disabled:cursor-not-allowed '
            var CONFIRM_STYLES = {
                approved: CONFIRM_BASE + 'bg-green-600 text-white hover:bg-green-700 focus-visible:ring-green-500/40',
                rejected: CONFIRM_BASE + 'bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500/40',
                override: CONFIRM_BASE + 'bg-amber-600 text-white hover:bg-amber-700 focus-visible:ring-amber-500/40'
            }
            var ICON_STYLES = {
                approved: 'w-9 h-9 shrink-0 rounded-xl bg-brand-soft flex items-center justify-center text-brand',
                rejected: 'w-9 h-9 shrink-0 rounded-xl bg-rose-50 ring-1 ring-rose-100 flex items-center justify-center text-rose-700',
                override: 'w-9 h-9 shrink-0 rounded-xl bg-amber-50 ring-1 ring-amber-100 flex items-center justify-center text-amber-700'
            }

            function openActionModal(kind, verification) {
                return new Promise(function (resolve) {
                    if (!actionOverlay || !actionConfirm) { resolve(null); return }
                    var patient = verification && verification.patient ? verification.patient : null
                    function li(k, v) { return '<li><span class="font-semibold text-slate-800">' + k + ':</span> ' + v + '</li>' }
                    actionDetails.innerHTML = '<ul class="space-y-1">' +
                        li('Patient', profileLink(patient, 'patient', getPatientLabel(verification))) +
                        li('Date of birth', escapeHtml(formatBirthdate(patient ? patient.birthdate : null))) +
                        li('Sex', escapeHtml(fieldValue(patient ? patient.sex : '', '-'))) +
                        li('Barangay', escapeHtml(fieldValue(patient ? patient.barangay_name : '', 'Not on file'))) +
                        li('Type', escapeHtml(typeLabel(verification.type))) +
                        li('Current status', escapeHtml(statusText(verification.status))) +
                        '</ul>'

                    void loadDocumentPreview(actionDocWrap, verification, 'No document preview.', 'Loading preview...', 'Verification action preview', { zoomable: false })

                    if (rejectReasonWrap) rejectReasonWrap.classList.toggle('hidden', kind !== 'rejected')
                    if (overrideStatusWrap) overrideStatusWrap.classList.toggle('hidden', kind !== 'override')
                    if (kind === 'rejected') {
                        actionTitle.textContent = 'Reject this request?'
                        actionMessage.textContent = 'The patient will be asked to upload a new document.'
                        actionLabel = 'Reject request'
                    } else if (kind === 'override') {
                        actionTitle.textContent = 'Override status'
                        actionMessage.textContent = 'Set the status by hand. Use this to correct a mistake.'
                        actionLabel = 'Override status'
                        if (overrideStatusSelect) overrideStatusSelect.value = String(verification.status || 'pending').toLowerCase()
                    } else {
                        actionTitle.textContent = 'Approve this request?'
                        actionMessage.textContent = 'The patient will be marked as verified.'
                        actionLabel = 'Approve request'
                    }
                    actionConfirm.className = CONFIRM_STYLES[kind] || CONFIRM_STYLES.approved
                    if (actionIcon) actionIcon.className = ICON_STYLES[kind] || ICON_STYLES.approved

                    actionResolver = resolve
                    openOverlay(actionOverlay)

                    // Short delay so a decision is never confirmed by accident.
                    actionConfirm.disabled = true
                    var countdown = 3
                    actionConfirm.textContent = actionLabel + ' (' + countdown + 's)'
                    actionCountdownTimer = setInterval(function () {
                        countdown--
                        if (countdown < 1) { clearInterval(actionCountdownTimer); actionCountdownTimer = null; return }
                        actionConfirm.textContent = actionLabel + ' (' + countdown + 's)'
                    }, 1000)
                    actionDelayTimer = setTimeout(function () {
                        if (actionCountdownTimer) { clearInterval(actionCountdownTimer); actionCountdownTimer = null }
                        actionConfirm.disabled = false
                        actionConfirm.textContent = actionLabel
                        actionDelayTimer = null
                    }, 3000)
                })
            }

            function updateVerificationStatus(id, status, remarks) {
                return apiFetch("{{ url('/api/patient-verifications') }}/" + id, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: status, remarks: remarks || '' })
                }).then(apiJson)
            }

            function runAction(kind) {
                if (!currentPanelVerif) return
                var verifId = itemId(currentPanelVerif)
                if (!verifId) return
                var record = currentPanelVerif

                openActionModal(kind, record).then(function (result) {
                    if (!result) return
                    var newStatus = kind === 'override' ? result.overrideStatus : kind
                    if (!newStatus) return
                    if (kind === 'override' && newStatus === String(record.status || '').toLowerCase()) {
                        showSuccess('The status is already ' + newStatus + '. Nothing changed.')
                        return
                    }
                    updateVerificationStatus(String(verifId), newStatus, result.remarks || '').then(function (res) {
                        if (!res || !res.ok) {
                            showError((res && res.data && res.data.message) || 'Could not update the verification status.')
                            return
                        }
                        showSuccess(kind === 'approved' ? 'Verification approved.' : kind === 'rejected' ? 'Verification rejected.' : 'Status changed to ' + newStatus + '.')
                        loadStats()
                        loadVerifications(state.page)
                        if (isOpen(docPanelOverlay)) {
                            // Keep the patient details if the response leaves them out
                            var merged = Object.assign({}, record, res.data || {})
                            if (!merged.patient) merged.patient = record.patient
                            openDocumentPanelFor(merged)
                        }
                    }).catch(function () {
                        showError('Network error while updating the verification status.')
                    })
                })
            }

            // ───────────── Events ─────────────
            if (rootEl) {
                rootEl.addEventListener('click', function (e) {
                    var t = e.target
                    if (!t || !t.closest) return

                    var review = t.closest('button[data-verif-review]')
                    if (review) {
                        var id = review.getAttribute('data-verif-review')
                        var selected = (state.items || []).filter(function (v) { return String(itemId(v)) === String(id) })[0]
                        if (!selected) { showError('Could not find the selected request.'); return }
                        openDocumentPanelFor(selected)
                        return
                    }
                    var statCard = t.closest('button[data-status-filter]')
                    if (statCard) {
                        var next = statCard.getAttribute('data-status-filter') || ''
                        setFilter('status', next === state.status ? '' : next)
                        return
                    }
                    var chip = t.closest('button[data-type-filter]')
                    if (chip) { setFilter('type', chip.getAttribute('data-type-filter') || ''); return }
                    var clearBtn = t.closest('button[data-clear-filter]')
                    if (clearBtn) { clearFilter(clearBtn.getAttribute('data-clear-filter')); return }
                    if (t.closest('button[data-verif-retry]')) { loadVerifications(state.page); return }

                    var pageBtn = t.closest('#adminVerifPagination button[data-page]')
                    if (pageBtn && !pageBtn.disabled) {
                        var p = pageBtn.getAttribute('data-page')
                        var cur = Number(state.payload && state.payload.current_page) || state.page
                        var last = Number(state.payload && state.payload.last_page) || 1
                        var go = p === 'prev' ? Math.max(1, cur - 1) : p === 'next' ? Math.min(last, cur + 1) : (parseInt(p, 10) || 1)
                        loadVerifications(go)
                    }
                })
            }

            // Search waits until typing pauses instead of calling the API on every key
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    state.q = searchInput.value
                    clearTimeout(searchTimer)
                    searchTimer = setTimeout(function () { loadVerifications(1) }, 300)
                    if (searchClear) {
                        searchClear.classList.toggle('hidden', !state.q)
                        searchClear.classList.toggle('inline-flex', !!state.q)
                    }
                })
            }
            if (searchClear) searchClear.addEventListener('click', function () { clearFilter('q'); if (searchInput) searchInput.focus() })
            if (sortSelect) sortSelect.addEventListener('change', function () { setFilter('sort', sortSelect.value) })
            if (refreshBtn) refreshBtn.addEventListener('click', function () { loadStats(); loadVerifications(state.page) })

            // Review panel
            if (docPanelClose) docPanelClose.addEventListener('click', closeDocPanel)
            if (docPanelOverlay) docPanelOverlay.addEventListener('click', function (e) { if (e.target === docPanelOverlay) closeDocPanel() })
            if (historyBody) {
                historyBody.addEventListener('click', function (e) {
                    var card = e.target.closest ? e.target.closest('.admin-verif-history-card') : null
                    if (!card) return
                    var id = card.getAttribute('data-id')
                    var found = currentHistoryRows.filter(function (r) { return String(itemId(r)) === String(id) })[0]
                    if (!found) return
                    // Keep the patient details the list row already has
                    if (!found.patient && currentPanelVerif) found = Object.assign({}, found, { patient: currentPanelVerif.patient })
                    showRecord(found)
                    renderHistory(currentHistoryRows)
                })
            }
            if (docMainWrap) {
                docMainWrap.addEventListener('click', function () {
                    var url = docMainWrap.getAttribute('data-preview-image-url')
                    if (url) openImageViewer(url, docMainWrap.getAttribute('data-preview-title'))
                })
            }
            if (panelApproveBtn) panelApproveBtn.addEventListener('click', function () { runAction('approved') })
            if (panelRejectBtn) panelRejectBtn.addEventListener('click', function () { runAction('rejected') })
            if (overrideBtn) overrideBtn.addEventListener('click', function () { runAction('override') })

            // Image viewer
            if (imageViewerClose) imageViewerClose.addEventListener('click', closeImageViewer)
            if (imageViewer) imageViewer.addEventListener('click', function (e) { if (e.target === imageViewer) closeImageViewer() })
            if (zoomInButton) zoomInButton.addEventListener('click', function () { setViewerScale(viewer.scale + 0.25) })
            if (zoomOutButton) zoomOutButton.addEventListener('click', function () { setViewerScale(viewer.scale - 0.25) })
            if (zoomResetButton) zoomResetButton.addEventListener('click', resetViewer)
            if (imageViewerStage) {
                imageViewerStage.addEventListener('wheel', function (e) {
                    e.preventDefault()
                    setViewerScale(viewer.scale + (e.deltaY < 0 ? 0.2 : -0.2))
                }, { passive: false })
                imageViewerStage.addEventListener('mousedown', function (e) {
                    if (viewer.scale <= 1) return
                    viewer.dragging = true
                    viewer.startX = e.clientX - viewer.offsetX
                    viewer.startY = e.clientY - viewer.offsetY
                })
            }

            // Action modal
            if (actionCancel) actionCancel.addEventListener('click', function () { closeActionModal(null) })
            if (actionOverlay) actionOverlay.addEventListener('click', function (e) { if (e.target === actionOverlay) closeActionModal(null) })
            if (actionConfirm) {
                actionConfirm.addEventListener('click', function () {
                    var rejecting = rejectReasonWrap && !rejectReasonWrap.classList.contains('hidden')
                    var overriding = overrideStatusWrap && !overrideStatusWrap.classList.contains('hidden')
                    closeActionModal({
                        confirmed: true,
                        // The chosen rejection reason is sent as the remarks the patient sees
                        remarks: rejecting && rejectReasonSelect ? rejectReasonSelect.value : '',
                        overrideStatus: overriding && overrideStatusSelect ? overrideStatusSelect.value : null
                    })
                })
            }

            // Global listeners: replaced (never stacked) each time this view is shown
            if (window.__adminVerifOnKey) document.removeEventListener('keydown', window.__adminVerifOnKey)
            window.__adminVerifOnKey = function (e) {
                if (e.key !== 'Escape') return
                // Close only the top-most layer
                if (isOpen(actionOverlay)) { closeActionModal(null); return }
                if (imageViewer && !imageViewer.classList.contains('hidden')) { closeImageViewer(); return }
                if (isOpen(docPanelOverlay)) { closeDocPanel() }
            }
            document.addEventListener('keydown', window.__adminVerifOnKey)

            if (window.__adminVerifOnMove) document.removeEventListener('mousemove', window.__adminVerifOnMove)
            window.__adminVerifOnMove = function (e) {
                if (!viewer.dragging) return
                viewer.offsetX = e.clientX - viewer.startX
                viewer.offsetY = e.clientY - viewer.startY
                applyViewerTransform()
            }
            document.addEventListener('mousemove', window.__adminVerifOnMove)

            if (window.__adminVerifOnUp) document.removeEventListener('mouseup', window.__adminVerifOnUp)
            window.__adminVerifOnUp = function () { viewer.dragging = false }
            document.addEventListener('mouseup', window.__adminVerifOnUp)

            // ───────────── Go ─────────────
            renderChips()
            renderStatCards()
            loadStats()
            loadVerifications(1)
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>