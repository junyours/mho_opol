@php
    // Same tokens as the Overview and Reports pages. The page title, breadcrumb and
    // subtitle come from the admin shell, so this partial must NOT print its own h1.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $presetBtn  = 'inline-flex items-center h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $kpiChip    = 'w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand';
    $kpiNum     = 'mt-4 text-[1.9rem] leading-tight font-bold tracking-tight text-slate-900 tabular-nums';
    $badge      = 'shrink-0 inline-flex items-center h-6 px-2.5 rounded-full bg-slate-100 text-[0.7rem] font-semibold text-slate-600';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';

    $kpis = [
        ['id' => 'statTotalPatients',  'sub' => 'statBarangayCaption', 'label' => 'Total patients',      'icon' => 'lucide-users',        'w' => 'w-16'],
        ['id' => 'statTopBarangay',    'sub' => 'statTopBarangayCaption', 'label' => 'Top barangay',     'icon' => 'lucide-map-pin',      'w' => 'w-28'],
        ['id' => 'statTotalServices',  'sub' => 'statTopServiceCaption', 'label' => 'Services rendered', 'icon' => 'lucide-stethoscope',  'w' => 'w-16'],
        ['id' => 'statTotalMedicines', 'sub' => 'statMedicinesCaption', 'label' => 'Medicines dispensed', 'icon' => 'lucide-pill',        'w' => 'w-16'],
    ];
@endphp

<div class="space-y-5" id="statisticsRoot">

    {{-- ── Toolbar ── --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-slate-500" id="statUpdated" aria-live="polite">Loading the latest figures…</p>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="statRefreshBtn" class="{{ $pillBtn }}" aria-label="Refresh statistics">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
            <button type="button" id="statReportBtn" class="{{ $btnPrimary }}" aria-haspopup="dialog">
                <x-lucide-file-bar-chart class="w-[15px] h-[15px]" />
                Generate report
            </button>
        </div>
    </div>

    {{-- ── Error banner (shown only when loading fails) ── --}}
    <div id="statError" class="hidden items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3" role="alert">
        <p class="text-[0.8rem] text-red-700">We could not load the statistics. Check your connection and try again.</p>
        <button type="button" id="statRetryBtn" class="inline-flex items-center h-8 px-3 rounded-lg bg-red-600 text-[0.75rem] font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40">Try again</button>
    </div>

    {{-- ── Key numbers ── --}}
    <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpis as $k)
            <div class="{{ $cardBase }} p-5 min-w-0">
                <div class="flex items-center gap-2.5">
                    <span class="{{ $kpiChip }}"><x-dynamic-component :component="$k['icon']" class="w-[18px] h-[18px]" /></span>
                    <span class="text-[0.82rem] font-medium text-mute">{{ $k['label'] }}</span>
                </div>
                <div id="{{ $k['id'] }}" class="{{ $kpiNum }} truncate"><span class="skeleton h-8 {{ $k['w'] }}"></span></div>
                <div id="{{ $k['sub'] }}" class="mt-3 truncate text-[0.72rem] text-slate-500"><span class="skeleton h-3 w-24"></span></div>
            </div>
        @endforeach
    </div>

    {{-- ── Where patients live: Opol vs outside Opol ── --}}
    <div class="{{ $cardBase }} p-5" id="statGeo">
        <div id="statGeoBody">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="{{ $kpiChip }}"><x-lucide-map-pin class="w-[18px] h-[18px]" /></span>
                <div class="min-w-0">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Where patients live</h2>
                    <p class="text-xs text-slate-500">Pick a group to see its patients and breakdown.</p>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                <div class="skeleton h-[136px] rounded-2xl"></div>
                <div class="skeleton h-[136px] rounded-2xl"></div>
            </div>
        </div>
    </div>

    {{-- ── Monthly chart + top lists side by side ── --}}
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.6fr_1fr]">
    <div class="{{ $cardBase }} p-5 min-w-0">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="{{ $kpiChip }}"><x-lucide-chart-column class="w-[18px] h-[18px]" /></span>
                <div class="min-w-0">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Patients served per month</h2>
                    <p class="text-xs text-slate-500">Different patients seen each month, last 12 months.</p>
                </div>
            </div>
            <span class="{{ $badge }}">Last 12 months</span>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                <div class="text-[0.72rem] text-slate-500">Total served</div>
                <div class="mt-1 text-xl font-bold tabular-nums text-slate-900" id="statServedTotal">–</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                <div class="text-[0.72rem] text-slate-500">Monthly average</div>
                <div class="mt-1 text-xl font-bold tabular-nums text-slate-900" id="statServedAverage">–</div>
            </div>
            <div class="rounded-xl border border-green-200 bg-green-50/60 p-3.5">
                <div class="text-[0.72rem] text-green-700">Busiest month</div>
                <div class="mt-1 text-xl font-bold tabular-nums text-slate-900" id="statServedPeak">–</div>
                <div class="text-[0.72rem] text-slate-500" id="statServedPeakLabel">&nbsp;</div>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto scrollbar-hidden">
            <div id="statServedChart" class="relative h-[260px]" style="min-width: 640px;"><div class="skeleton w-full h-full"></div></div>
        </div>
        <p class="mt-2 text-[0.72rem] text-slate-400">Hover or tap a bar to see the exact number for that month.</p>
    </div>

    {{-- ── Top lists: one card, one list at a time ── --}}
    <div class="{{ $cardBase }} p-5 min-w-0 flex flex-col">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="{{ $kpiChip }}"><x-lucide-trophy class="w-[18px] h-[18px]" /></span>
            <div class="min-w-0">
                <h2 class="text-[0.95rem] font-semibold text-slate-900" id="statListTitle">Popular services</h2>
                <p class="text-xs text-slate-500" id="statListSub">Most requested by patients</p>
            </div>
        </div>
        <div id="statTabs" role="tablist" aria-label="Top lists" class="mt-4 flex w-full gap-1 rounded-xl bg-slate-100 p-1">
            @foreach (['services' => 'Services', 'reasons' => 'Reasons', 'medicines' => 'Medicines', 'visits' => 'Visits'] as $key => $text)
                <button type="button" role="tab" id="statTab-{{ $key }}" data-tab="{{ $key }}" aria-controls="statTopList"
                    class="flex-1 h-8 rounded-lg px-2 text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">{{ $text }}</button>
            @endforeach
        </div>
        <div id="statTopList" role="tabpanel" aria-live="polite" class="mt-2 flex-1">
            @for ($i = 0; $i < 6; $i++)<div class="skeleton h-9 rounded-lg mt-2"></div>@endfor
        </div>
    </div>
    </div>

    {{-- ══ Generate report modal ══ --}}
    <div id="statReportModal" class="hidden fixed inset-0 z-[90] bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6 overflow-y-auto">
        <div class="min-h-full flex items-center justify-center">
            <div id="statReportCard" role="dialog" aria-modal="true" aria-labelledby="statReportTitle" class="w-full max-w-lg {{ $modalCard }} transition-all duration-200">
                <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                    <div class="min-w-0">
                        <h3 id="statReportTitle" class="text-[0.95rem] font-semibold text-slate-900">Generate statistics report</h3>
                        <p id="statReportSubtitle" class="mt-1 text-[0.78rem] text-slate-500">Pick the dates to cover, then preview the report here before printing.</p>
                    </div>
                    <button type="button" id="statReportClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-4 h-4" /></button>
                </div>

                <div id="statReportForm" class="px-5 py-4 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[0.72rem] font-medium text-slate-500 mr-1">Quick range</span>
                        <button type="button" class="{{ $presetBtn }}" data-qr="today">Today</button>
                        <button type="button" class="{{ $presetBtn }}" data-qr="7d">Last 7 days</button>
                        <button type="button" class="{{ $presetBtn }}" data-qr="month">This month</button>
                    </div>
                    <div>
                        <label for="statReportType" class="{{ $label }}">Report type</label>
                        <select id="statReportType" class="{{ $field }}">
                            <option value="date">Single date</option>
                            <option value="range">Date range</option>
                        </select>
                    </div>
                    <div>
                        <label for="statReportScope" class="{{ $label }}">Coverage</label>
                        <select id="statReportScope" class="{{ $field }}">
                            <option value="all">All patients</option>
                            <option value="opol">Patients in Opol only</option>
                            <option value="outside">Patients outside Opol only</option>
                            <option value="barangay">Specific barangay only</option>
                        </select>
                    </div>
                    <div id="statReportBarangayWrap" class="hidden">
                        <label class="{{ $label }}">Barangay</label>
                        {{-- Custom picker: the option list gets a fixed height and
                             scrolls instead of stretching over the form. --}}
                        <div class="relative" id="statReportBarangayPicker">
                            <input type="hidden" id="statReportBarangay" value="">
                            <button type="button" id="statReportBarangayToggle" aria-haspopup="listbox" aria-expanded="false"
                                class="{{ $field }} flex items-center justify-between gap-2 text-left">
                                <span id="statReportBarangayValue" class="truncate text-slate-400">Select a barangay…</span>
                                <x-lucide-chevron-down class="w-4 h-4 shrink-0 text-slate-400" />
                            </button>
                            <div id="statReportBarangayPanel" role="listbox" class="hidden absolute left-0 right-0 top-full z-30 mt-1 max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl"></div>
                        </div>
                    </div>
                    <div id="statSingleWrap">
                        <label for="statReportDate" class="{{ $label }}">Date</label>
                        <input id="statReportDate" type="date" class="{{ $field }}">
                    </div>
                    <div id="statRangeWrap" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label for="statReportStart" class="{{ $label }}">Starting date</label>
                            <input id="statReportStart" type="date" class="{{ $field }}">
                        </div>
                        <div class="min-w-0">
                            <label for="statReportEnd" class="{{ $label }}">End date</label>
                            <input id="statReportEnd" type="date" class="{{ $field }}">
                        </div>
                    </div>
                    <div id="statReportFeedback" class="hidden rounded-xl border px-3 py-2 text-[0.78rem]" role="status"></div>
                </div>

                <div id="statReportPreviewWrap" class="hidden px-5 py-4">
                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                        <iframe id="statReportFrame" title="Statistics report preview" class="block w-full h-[68vh] bg-white"></iframe>
                    </div>
                </div>

                <div id="statReportInitialActions" class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4">
                    <button type="button" id="statReportCancel" class="{{ $btnGhost }}">Cancel</button>
                    <button type="button" id="statReportSubmit" class="{{ $btnPrimary }}">Generate report</button>
                </div>
                <div id="statReportPreviewActions" class="hidden flex-wrap items-center justify-between gap-2 border-t border-line px-5 py-4">
                    <button type="button" id="statReportReset" class="{{ $btnGhost }}">Change dates</button>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="statReportDone" class="{{ $btnGhost }}">Close</button>
                        <button type="button" id="statReportPrint" class="{{ $btnPrimary }}">
                            <x-lucide-printer class="w-[14px] h-[14px]" />
                            Download / Print
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══ Live data ══
         The shell is cached by the SPA, so nothing here is server-rendered with figures.
         Everything is drawn from GET /dashboard/data?section=statistics on every show.
         Payload: barangayDistribution [{barangay_id, barangay_name, patient_count, is_official}],
         residency {opol, outside, recentOpol [{name, place, created_at}], recentOutside [...]},
         topServices / topReasons / topMedicines [{label, total}], topVisits [{label, total, patient_id}],
         servicesTotal, medicinesTotal, medicinesDistinct, patientsServedPerMonth {labels:['YYYY-MM'], values:[int]} --}}
    <script>
    (function () {
        var root = document.getElementById('statisticsRoot');
        if (!root || typeof window.fetchDashboardData !== 'function') return;

        var $ = function (id) { return document.getElementById(id); };
        var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        var MONTHS_FULL = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        var GREEN = '#16a34a', GRID = '#e2e8f0', TEXT = '#64748b';

        // Tokens for the JS-rendered "Where patients live" card.
        var CHIP = 'w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand';
        var BADGE = 'shrink-0 inline-flex items-center h-6 px-2.5 rounded-full bg-slate-100 text-[0.7rem] font-semibold text-slate-600';
        var FIELD = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
        var BTN = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
        var ICONS = {
            pin: '<svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
            home: '<svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
            compass: '<svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>'
        };

        var st = {
            off: [], oth: [], max: 1, data: null, tab: 'services',
            residency: { opol: 0, outside: 0 }, recentOpol: [], recentOutside: [],
            geo: { scope: null, mode: 'all', q: '', showAll: false }
        };
        var token = 0;

        function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
        function num(v) { var n = Number(v); return isFinite(n) ? n : 0; }
        function fmt(v) { return num(v).toLocaleString('en-US'); }
        function setText(id, t, title) { var el = $(id); if (!el) return; el.textContent = t; if (title !== undefined) el.title = title; }
        function monthLabel(key, full) {
            var m = /^(\d{4})-(\d{2})/.exec(String(key || ''));
            if (!m) return String(key || '');
            var i = parseInt(m[2], 10) - 1;
            return full ? MONTHS_FULL[i] + ' ' + m[1] : MONTHS[i] + " '" + m[1].slice(2);
        }

        // ── Where patients live: Opol vs outside Opol ──
        // Outside Opol stays ONE group - it is never split by city or
        // municipality. Only the Opol side drills into barangays.
        function geoAllCount() { return num(st.residency.opol) + num(st.residency.outside); }
        function geoPct(n) { var all = geoAllCount(); return all > 0 ? Math.round((n / all) * 100) : 0; }

        function geoHeader() {
            return '<div class="flex items-center gap-2.5 min-w-0">' +
                '<span class="' + CHIP + '">' + ICONS.pin + '</span>' +
                '<div class="min-w-0"><h2 class="text-[0.95rem] font-semibold text-slate-900">Where patients live</h2>' +
                '<p class="text-xs text-slate-500">Pick a group to see its patients and breakdown.</p></div></div>';
        }

        function geoCard(key, icon, title, sub, n) {
            var share = geoPct(n);
            return '<button type="button" data-geo-go="' + key + '" class="group text-left rounded-2xl border border-slate-200 bg-white p-5 transition-colors hover:border-green-300 hover:bg-green-50/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' +
                '<div class="flex items-center justify-between"><span class="' + CHIP + '">' + icon + '</span>' +
                '<span class="text-[0.72rem] font-medium text-slate-400 group-hover:text-green-700">View details &rarr;</span></div>' +
                '<div class="mt-4 text-[0.82rem] font-medium text-mute">' + title + '</div>' +
                '<div class="mt-1 flex items-baseline gap-2"><span class="text-[2.2rem] leading-none font-bold tabular-nums text-slate-900">' + fmt(n) + '</span>' +
                '<span class="text-[0.78rem] font-semibold text-green-700">' + share + '%</span></div>' +
                '<div class="mt-1 text-[0.72rem] text-slate-500">' + sub + '</div>' +
                '<div class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-green-600" style="width:' + share + '%"></div></div>' +
                '</button>';
        }

        function geoHome() {
            return geoHeader() +
                '<div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">' +
                geoCard('opol', ICONS.home, 'Patients in Opol', 'Registered as living in an Opol barangay', num(st.residency.opol)) +
                geoCard('outside', ICONS.compass, 'Patients outside Opol', 'Registered as not from Opol', num(st.residency.outside)) +
                '</div>';
        }

        function geoWhen(iso) {
            if (!iso) return '';
            var d = new Date(iso);
            if (isNaN(d.getTime())) return '';
            var today = new Date(); today.setHours(0, 0, 0, 0);
            var then = new Date(d.getFullYear(), d.getMonth(), d.getDate());
            var days = Math.round((today - then) / 86400000);
            if (days <= 0) return 'Today';
            if (days === 1) return 'Yesterday';
            if (days < 7) return days + ' days ago';
            return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        }

        function geoRecentRows(opol) {
            var rows = opol ? (st.recentOpol || []) : (st.recentOutside || []);
            if (!rows.length) return '<p class="py-8 text-center text-[0.8rem] text-slate-500">No patients on file yet.</p>';
            return rows.map(function (r) {
                return '<div class="flex items-center gap-3 px-3.5 py-2.5 border-b border-line last:border-0">' +
                    '<span class="min-w-0 flex-1 truncate text-[0.82rem] font-medium text-slate-800">' + esc(r.name) + '</span>' +
                    '<span class="hidden sm:block text-[0.75rem] text-slate-500 truncate">' + esc(opol ? (r.place || 'No barangay') : 'Outside Opol') + '</span>' +
                    '<span class="shrink-0 text-[0.72rem] text-slate-400">' + esc(geoWhen(r.created_at)) + '</span></div>';
            }).join('');
        }

        function geoAllView(opol) {
            var top = opol ? (st.off || []).filter(function (r) { return r.count > 0; }).slice(0, 3) : [];
            var h = '';
            if (top.length) {
                h += '<div class="flex flex-wrap items-center gap-2 mb-3"><span class="text-[0.72rem] font-medium text-slate-500 mr-1">Top barangays</span>' +
                    top.map(function (r) { return '<span class="' + BADGE + '">' + esc(r.name) + ' · ' + fmt(r.count) + '</span>'; }).join('') + '</div>';
            }
            var rows = opol ? (st.recentOpol || []) : (st.recentOutside || []);
            h += '<div class="rounded-xl border border-slate-200 overflow-hidden">' + geoRecentRows(opol) +
                (rows.length ? '<div class="bg-slate-50 px-3.5 py-2.5 text-center text-[0.75rem] text-slate-500">Showing the latest ' + rows.length + '. Use &ldquo;Open records&rdquo; above to see everyone.</div>' : '') +
                '</div>';
            return h;
        }

        function geoBarangayRow(r, i, max) {
            var top3 = i < 3;
            var share = max > 0 ? Math.max(4, Math.round((r.count / max) * 100)) : 0;
            return '<button type="button" data-geo-barangay="' + esc(r.id) + '" data-geo-barangay-name="' + esc(r.name) + '" ' +
                'class="text-left rounded-xl border border-slate-200 bg-white px-3.5 py-3 transition-colors hover:border-green-300 hover:bg-green-50/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' +
                '<div class="flex items-center justify-between gap-2"><span class="truncate text-[0.82rem] font-semibold text-slate-700">' +
                '<span class="text-[0.7rem] tabular-nums ' + (top3 ? 'text-green-700' : 'text-slate-400') + ' mr-1.5">#' + (i + 1) + '</span>' + esc(r.name) +
                '</span><span class="shrink-0 text-[0.9rem] font-bold tabular-nums text-slate-900">' + fmt(r.count) + '</span></div>' +
                '<div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full ' + (top3 ? 'bg-green-600' : 'bg-green-400/80') + '" style="width:' + share + '%"></div></div></button>';
        }

        function geoByView() {
            var q = st.geo.q.trim().toLowerCase();
            // The barangay drill-down lists the official Opol barangays only;
            // barangays added through Barangay Management stay out of it.
            var all = (st.off || []).slice().sort(function (a, b) { return b.count - a.count; });
            var max = all.length ? all[0].count : 0;
            var list = q ? all.filter(function (r) { return r.name.toLowerCase().indexOf(q) > -1; }) : all;
            var more = !q && !st.geo.showAll && list.length > 8;
            var shown = more ? list.slice(0, 8) : list;
            var h = '<div class="flex items-center gap-2 mb-3">' +
                '<input id="statGeoSearch" type="search" class="' + FIELD + ' md:max-w-xs" placeholder="Search barangay…" value="' + esc(st.geo.q) + '" autocomplete="off">' +
                '<span class="' + BADGE + ' tabular-nums">' + list.length + ' of ' + all.length + '</span></div>';
            h += '<div class="grid grid-cols-1 gap-2 md:grid-cols-2">' +
                (shown.length ? shown.map(function (r, i) { return geoBarangayRow(r, i, max); }).join('')
                    : '<p class="col-span-full py-8 text-center text-[0.8rem] text-slate-500">No match.</p>') + '</div>';
            if (more) h += '<button type="button" data-geo-more class="mt-3 w-full h-10 rounded-xl border border-slate-200 bg-slate-50 text-[0.78rem] font-semibold text-slate-700 hover:border-green-300 hover:bg-green-50/60">Show all ' + list.length + ' barangays</button>';
            return h;
        }

        function geoModeBtn(mode, label) {
            var on = st.geo.mode === mode;
            return '<button type="button" data-geo-mode="' + mode + '" class="flex-1 h-8 rounded-lg px-3 text-[0.75rem] font-semibold transition-colors ' +
                (on ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800') + '">' + label + '</button>';
        }

        function geoDrill() {
            var opol = st.geo.scope === 'opol';
            var n = opol ? num(st.residency.opol) : num(st.residency.outside);
            var title = opol ? 'Patients in Opol' : 'Patients outside Opol';
            var seg = opol
                ? '<div class="flex gap-1 rounded-xl bg-slate-100 p-1 sm:w-64">' + geoModeBtn('all', 'All patients') + geoModeBtn('by', 'By barangay') + '</div>'
                : '';
            var h = '<nav class="flex items-center gap-1.5 text-[0.78rem]" aria-label="Breadcrumb">' +
                '<button type="button" data-geo-go="" class="font-semibold text-green-700 hover:underline">Where patients live</button>' +
                '<span class="text-slate-300">›</span><span class="font-medium text-slate-700">' + title + '</span></nav>';
            h += '<div class="mt-3 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">' +
                '<div class="flex items-baseline gap-2"><span class="text-[1.9rem] leading-none font-bold tabular-nums text-slate-900">' + fmt(n) + '</span>' +
                '<span class="text-[0.82rem] text-mute">patients · ' + geoPct(n) + '% of all</span></div>' +
                '<div class="flex flex-col gap-2 sm:flex-row sm:items-center">' + seg +
                '<button type="button" data-geo-records="' + (opol ? '1' : '0') + '" class="' + BTN + '">Open ' + fmt(n) + ' records</button></div></div>';
            h += '<div class="mt-4">' + (opol && st.geo.mode === 'by' ? geoByView() : geoAllView(opol)) + '</div>';
            return h;
        }

        function drawGeo() {
            var box = $('statGeoBody');
            if (!box) return;
            var focusSearch = document.activeElement && document.activeElement.id === 'statGeoSearch';
            box.innerHTML = st.geo.scope ? geoDrill() : geoHome();
            if (focusSearch) {
                var input = $('statGeoSearch');
                if (input) { input.focus(); input.setSelectionRange(input.value.length, input.value.length); }
            }
        }

        function geoNavigate(params) {
            if (typeof window.navigateSpa !== 'function') return;
            var url; try { url = new URL(window.location.href); } catch (e) { return; }
            url.searchParams.set('section', 'patient-records');
            ['barangay_id', 'barangay_name', 'from_opol'].forEach(function (k) { url.searchParams.delete(k); });
            Object.keys(params).forEach(function (k) {
                if (params[k] != null && params[k] !== '') url.searchParams.set(k, params[k]);
            });
            window.navigateSpa(url.toString());
        }

        // ── Top lists: plain rows (rank, name, number), one tab at a time ──
        var TABS = {
            services:  { key: 'topServices',  title: 'Popular services',          sub: 'Most requested by patients' },
            reasons:   { key: 'topReasons',   title: 'Reasons for visit',         sub: 'Most common complaints' },
            medicines: { key: 'topMedicines', title: 'Medicines prescribed',      sub: 'Most dispensed medicines' },
            visits:    { key: 'topVisits',    title: 'Patients with most visits', sub: 'Counts every served visit. Select a name to open the patient.', unit: 'visit', link: true }
        };
        var TAB_ON = 'bg-white text-slate-900 shadow-sm', TAB_OFF = 'text-slate-500 hover:text-slate-800';

        function drawLists() {
            var el = $('statTopList'), t = TABS[st.tab];
            if (!el || !st.data) return;
            var rows = st.data[t.key] || [];
            if (!rows.length) { el.innerHTML = '<p class="py-10 text-center text-[0.8rem] text-slate-500">Nothing to show yet.</p>'; return; }
            el.innerHTML = rows.map(function (r, i) {
                var v = num(r.total), label = esc(r.label);
                var name = (t.link && r.patient_id != null && window.userProfileLink)
                    ? (window.userProfileLink({ user_id: r.patient_id }, 'patient', r.label, 'text-[0.82rem]') || label) : label;
                var u = t.unit ? ' <span class="font-normal text-slate-400">' + (v === 1 ? t.unit : t.unit + 's') + '</span>' : '';
                return '<div class="flex items-start gap-3 py-2.5 border-b border-line last:border-0">' +
                    '<span class="w-5 shrink-0 pt-px text-[0.75rem] tabular-nums text-slate-400">' + (i + 1) + '</span>' +
                    '<span class="min-w-0 flex-1 break-words text-[0.82rem] leading-snug text-slate-800">' + name + '</span>' +
                    '<span class="shrink-0 text-[0.82rem] font-semibold tabular-nums text-slate-900">' + fmt(v) + u + '</span></div>';
            }).join('');
        }
        function setTab(key) {
            if (!TABS[key]) return;
            st.tab = key;
            Array.prototype.forEach.call($('statTabs').querySelectorAll('[data-tab]'), function (b) {
                var on = b.getAttribute('data-tab') === key;
                b.className = b.className.replace(TAB_ON, '').replace(TAB_OFF, '').trim() + ' ' + (on ? TAB_ON : TAB_OFF);
                b.setAttribute('aria-selected', on ? 'true' : 'false');
                b.setAttribute('tabindex', on ? '0' : '-1');
            });
            $('statTopList').setAttribute('aria-labelledby', 'statTab-' + key);
            setText('statListTitle', TABS[key].title);
            setText('statListSub', TABS[key].sub);
            drawLists();
        }

        // ── Monthly bar chart (same look as the Reports income chart) ──
        function niceAxis(max, ticks) {
            var steps = [1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000, 2500, 5000, 10000, 20000, 25000, 50000];
            var raw = Math.max(1, max) / ticks, step = steps[steps.length - 1];
            for (var i = 0; i < steps.length; i++) { if (steps[i] >= raw) { step = steps[i]; break; } }
            return { step: step, top: Math.ceil(Math.max(1, max) / step) * step };
        }
        function drawServed(labels, values) {
            var box = $('statServedChart');
            if (!labels.length) { box.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.8rem] text-slate-500">No patients have been served in the last 12 months.</div>'; return; }
            var w = 900, h = 260, padL = 46, padR = 14, padT = 16, padB = 32, innerW = w - padL - padR, innerH = h - padT - padB, baseY = padT + innerH;
            var peak = Math.max.apply(null, values.concat([0])), ax = niceAxis(peak, 4);
            var yFor = function (v) { return padT + innerH - (v / ax.top) * innerH; };
            var slot = innerW / values.length, bw = Math.min(34, Math.max(4, slot * 0.62)), p = [];
            for (var t = 0; t <= Math.round(ax.top / ax.step); t++) {
                var y = yFor(t * ax.step);
                p.push('<line x1="' + padL + '" y1="' + y.toFixed(2) + '" x2="' + (w - padR) + '" y2="' + y.toFixed(2) + '" stroke="' + GRID + '" stroke-dasharray="' + (t === 0 ? '0' : '4 4') + '"/>');
                p.push('<text x="' + (padL - 8) + '" y="' + (y + 4).toFixed(2) + '" text-anchor="end" font-size="11" fill="' + TEXT + '">' + fmt(t * ax.step) + '</text>');
            }
            values.forEach(function (v, i) {
                var bh = (v / ax.top) * innerH; if (bh <= 0) return;
                p.push('<rect x="' + (padL + i * slot + (slot - bw) / 2).toFixed(2) + '" y="' + yFor(v).toFixed(2) + '" width="' + bw.toFixed(2) + '" height="' + bh.toFixed(2) + '" rx="6" fill="' + GREEN + '" opacity="' + (v === peak ? 1 : 0.55) + '"/>');
            });
            labels.forEach(function (l, i) {
                p.push('<text x="' + (padL + i * slot + slot / 2).toFixed(2) + '" y="' + (baseY + 19) + '" text-anchor="middle" font-size="11" fill="' + TEXT + '">' + esc(monthLabel(l, false)) + '</text>');
            });
            values.forEach(function (v, i) {
                p.push('<rect class="stat-hit" x="' + (padL + i * slot).toFixed(2) + '" y="' + padT + '" width="' + slot.toFixed(2) + '" height="' + innerH + '" fill="transparent" data-l="' + esc(monthLabel(labels[i], true)) + '" data-v="' + esc(fmt(v) + (v === 1 ? ' patient' : ' patients')) + '"/>');
            });
            box.innerHTML = '<svg viewBox="0 0 ' + w + ' ' + h + '" class="w-full h-full" role="img" aria-label="Bar chart of patients served per month. Busiest month: ' + esc(peak ? monthLabel(labels[values.indexOf(peak)], true) + ', ' + fmt(peak) + ' patients' : 'none') + '">' + p.join('') + '</svg>';

            var tip = document.createElement('div');
            tip.style.cssText = 'position:absolute;display:none;pointer-events:none;z-index:20;background:#16a34a;color:#fff;border-radius:10px;padding:6px 10px;font-size:0.72rem;line-height:1.35;font-weight:600;white-space:nowrap;box-shadow:0 10px 30px rgba(22,163,74,0.35)';
            box.appendChild(tip);
            var hit = function (e) { return e.target && e.target.closest ? e.target.closest('.stat-hit') : null; };
            var show = function (e) {
                var b = hit(e); if (!b) return;
                tip.innerHTML = '<div style="opacity:.8;font-weight:500">' + b.getAttribute('data-l') + '</div><div>' + b.getAttribute('data-v') + '</div>';
                tip.style.display = 'block';
                var c = box.getBoundingClientRect();
                tip.style.left = Math.max(4, Math.min(e.clientX - c.left - tip.offsetWidth / 2, c.width - tip.offsetWidth - 4)) + 'px';
                tip.style.top = Math.max(4, e.clientY - c.top - tip.offsetHeight - 10) + 'px';
            };
            box.onmouseover = show; box.onmousemove = show; box.onclick = show;
            box.onmouseout = function (e) { var n = e.relatedTarget; if (!(n && n.closest && n.closest('.stat-hit'))) tip.style.display = 'none'; };
        }

        // ── Load + render ──
        function render(d) {
            var bar = (d.barangayDistribution || []).filter(function (r) { return r && r.barangay_id != null; }).map(function (r) {
                return { id: r.barangay_id, name: String(r.barangay_name || ''), count: num(r.patient_count), official: !!r.is_official };
            });
            st.max = bar.reduce(function (m, r) { return Math.max(m, r.count); }, 0) || 1;
            // Official and added barangays are ranked separately, each starting at #1.
            st.off = bar.filter(function (r) { return r.official; }).map(function (r, i) { r.rank = i + 1; return r; });
            st.oth = bar.filter(function (r) { return !r.official; }).map(function (r, i) { r.rank = i + 1; return r; });

            var res = (d.residency && typeof d.residency === 'object') ? d.residency : {};
            st.residency = { opol: num(res.opol), outside: num(res.outside) };
            st.recentOpol = res.recentOpol || [];
            st.recentOutside = res.recentOutside || [];
            drawGeo();
            fillBarangayOptions();

            var totalPatients = bar.reduce(function (s, r) { return s + r.count; }, 0), top = bar[0];
            var topSvc = d.topServices && d.topServices[0];
            setText('statTotalPatients', fmt(totalPatients));
            setText('statBarangayCaption', 'Across ' + bar.length + ' barangays');
            setText('statTopBarangay', top ? top.name : '–', top ? top.name : '');
            setText('statTopBarangayCaption', top ? fmt(top.count) + ' patients' : 'No patients yet');
            setText('statTotalServices', fmt(d.servicesTotal));
            setText('statTopServiceCaption', topSvc ? 'Most requested: ' + topSvc.label : 'No services yet');
            setText('statTotalMedicines', fmt(d.medicinesTotal));
            setText('statMedicinesCaption', fmt(d.medicinesDistinct) + ' different medicines');

            st.data = d;
            drawLists();

            var s = d.patientsServedPerMonth || {}, labels = s.labels || [], values = (s.values || []).map(num);
            var total = values.reduce(function (a, v) { return a + v; }, 0), peak = Math.max.apply(null, values.concat([0]));
            var pi = peak > 0 ? values.indexOf(peak) : -1;
            setText('statServedTotal', fmt(total));
            setText('statServedAverage', fmt(Math.round(total / Math.max(1, values.length))));
            setText('statServedPeak', fmt(peak));
            setText('statServedPeakLabel', pi >= 0 ? monthLabel(labels[pi], true) : 'No data yet');
            drawServed(labels, values);
        }

        function failed() {
            $('statError').classList.remove('hidden'); $('statError').classList.add('flex');
            setText('statUpdated', 'Could not refresh. Showing the last figures loaded, if any.');
            ['statTotalPatients', 'statTopBarangay', 'statTotalServices', 'statTotalMedicines'].forEach(function (id) { var e = $(id); if (e && e.querySelector('.skeleton')) e.textContent = '–'; });
            ['statBarangayCaption', 'statTopBarangayCaption', 'statTopServiceCaption', 'statMedicinesCaption'].forEach(function (id) { var e = $(id); if (e && e.querySelector('.skeleton')) e.textContent = ''; });
            ['statGeoBody', 'statTopList'].forEach(function (id) {
                var e = $(id); if (e && e.querySelector('.skeleton')) e.innerHTML = '<p class="col-span-full py-8 text-center text-[0.8rem] text-slate-500">Could not load this section.</p>';
            });
            var c = $('statServedChart'); if (c && c.querySelector('.skeleton')) c.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.8rem] text-slate-500">Could not load this chart.</div>';
        }

        function load() {
            var mine = ++token, icon = $('statRefreshBtn') && $('statRefreshBtn').querySelector('svg');
            if (icon) icon.classList.add('animate-spin');
            $('statError').classList.add('hidden'); $('statError').classList.remove('flex');
            window.fetchDashboardData('statistics').then(function (body) {
                if (mine !== token) return;
                if (!body || !body.ok || !body.data) { failed(); return; }
                render(body.data);
                var n = new Date(), h = n.getHours() % 12 || 12, m = ('0' + n.getMinutes()).slice(-2);
                setText('statUpdated', 'Updated today at ' + h + ':' + m + ' ' + (n.getHours() < 12 ? 'AM' : 'PM') + '.');
            }).catch(function () { if (mine === token) failed(); })
              .finally(function () { if (mine === token && icon) icon.classList.remove('animate-spin'); });
        }

        // ── Events (property handlers so re-showing the cached shell never stacks them) ──
        var geoBox = $('statGeoBody');
        if (geoBox) {
            geoBox.onclick = function (e) {
                var t = e.target;
                if (!t || !t.closest) return;

                var go = t.closest('[data-geo-go]');
                if (go) {
                    st.geo.scope = go.getAttribute('data-geo-go') || null;
                    st.geo.mode = 'all'; st.geo.q = ''; st.geo.showAll = false;
                    drawGeo();
                    return;
                }
                var mode = t.closest('[data-geo-mode]');
                if (mode) {
                    st.geo.mode = mode.getAttribute('data-geo-mode');
                    st.geo.q = ''; st.geo.showAll = false;
                    drawGeo();
                    return;
                }
                var more = t.closest('[data-geo-more]');
                if (more) { st.geo.showAll = true; drawGeo(); return; }
                var brgy = t.closest('[data-geo-barangay]');
                if (brgy) {
                    geoNavigate({
                        barangay_id: brgy.getAttribute('data-geo-barangay'),
                        barangay_name: brgy.getAttribute('data-geo-barangay-name') || ''
                    });
                    return;
                }
                var recs = t.closest('[data-geo-records]');
                if (recs) geoNavigate({ from_opol: recs.getAttribute('data-geo-records') });
            };
            geoBox.oninput = function (e) {
                if (e.target && e.target.id === 'statGeoSearch') { st.geo.q = e.target.value; drawGeo(); }
            };
        }
        $('statRefreshBtn').onclick = load;
        $('statRetryBtn').onclick = load;
        $('statTabs').onclick = function (e) { var b = e.target.closest('[data-tab]'); if (b) setTab(b.getAttribute('data-tab')); };
        $('statTabs').onkeydown = function (e) {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            var keys = Object.keys(TABS), i = keys.indexOf(st.tab) + (e.key === 'ArrowRight' ? 1 : -1);
            var next = keys[(i + keys.length) % keys.length];
            setTab(next); $('statTab-' + next).focus(); e.preventDefault();
        };
        setTab('services');

        // ══ Report modal ══
        var modal = $('statReportModal'), frame = $('statReportFrame'), lastFocus = null, previewLoaded = false;
        var typeSel = $('statReportType'), dateIn = $('statReportDate'), startIn = $('statReportStart'), endIn = $('statReportEnd');
        var scopeSel = $('statReportScope'), barangaySel = $('statReportBarangay');
        var barangayBtn = $('statReportBarangayToggle'), barangayPanel = $('statReportBarangayPanel'), barangayValue = $('statReportBarangayValue');
        var ENDPOINT = "{{ url('/api/statistics/report/print') }}";
        var pad2 = function (v) { return String(v).padStart(2, '0'); };
        var iso = function (d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); };

        function feedback(msg, tone) {
            var f = $('statReportFeedback');
            if (!msg) { f.className = 'hidden rounded-xl border px-3 py-2 text-[0.78rem]'; f.textContent = ''; return; }
            f.className = 'rounded-xl border px-3 py-2 text-[0.78rem] ' + (tone === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-slate-200 bg-slate-50 text-slate-600');
            f.textContent = msg;
        }
        function syncType() {
            var range = typeSel.value === 'range';
            $('statSingleWrap').classList.toggle('hidden', range);
            $('statRangeWrap').classList.toggle('hidden', !range);
            feedback('');
        }
        function syncScope() {
            var isBarangay = !!scopeSel && scopeSel.value === 'barangay';
            $('statReportBarangayWrap').classList.toggle('hidden', !isBarangay);
            if (!isBarangay) setBarangayPanelOpen(false);
            feedback('');
        }

        function setBarangayPanelOpen(open) {
            if (!barangayPanel || !barangayBtn) return;
            barangayPanel.classList.toggle('hidden', !open);
            barangayBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function syncBarangayLabel() {
            if (!barangayValue) return;
            var label = '';
            if (barangayPanel && barangaySel && barangaySel.value) {
                var opts = barangayPanel.querySelectorAll('[data-barangay-option]');
                for (var i = 0; i < opts.length; i++) {
                    if (opts[i].getAttribute('data-barangay-option') === barangaySel.value) {
                        label = opts[i].textContent.trim();
                        break;
                    }
                }
            }
            barangayValue.textContent = label || 'Select a barangay…';
            barangayValue.className = 'truncate ' + (label ? 'text-slate-800' : 'text-slate-400');
        }

        // The barangay picker is filled from the distribution loaded above, so
        // the report can be limited to one barangay by name, not by typing an id.
        function fillBarangayOptions() {
            if (!barangaySel || !barangayPanel) return;
            var rows = (st.off || []).concat(st.oth || []).filter(function (r) { return r.id != null; });
            var current = barangaySel.value;
            barangayPanel.innerHTML = rows.length ? rows.map(function (r) {
                var on = String(r.id) === current;
                return '<button type="button" role="option" data-barangay-option="' + esc(r.id) + '" aria-selected="' + on + '" ' +
                    'class="w-full flex items-center justify-between gap-2 px-3 py-2 text-left text-[0.8rem] ' +
                    (on ? 'bg-green-50 font-semibold text-green-800' : 'text-slate-700 hover:bg-slate-50') + '">' + esc(r.name) + '</button>';
            }).join('') : '<p class="px-3 py-2 text-[0.8rem] text-slate-500">No barangays on file.</p>';
            if (current && !rows.some(function (r) { return String(r.id) === current; })) barangaySel.value = '';
            syncBarangayLabel();
        }
        function setMode(preview) {
            $('statReportCard').classList.toggle('max-w-lg', !preview);
            $('statReportCard').classList.toggle('max-w-7xl', preview);
            $('statReportForm').classList.toggle('hidden', preview);
            $('statReportPreviewWrap').classList.toggle('hidden', !preview);
            $('statReportInitialActions').classList.toggle('hidden', preview);
            $('statReportInitialActions').classList.toggle('flex', !preview);
            $('statReportPreviewActions').classList.toggle('hidden', !preview);
            $('statReportPreviewActions').classList.toggle('flex', preview);
            setText('statReportTitle', preview ? 'Statistics report preview' : 'Generate statistics report');
            setText('statReportSubtitle', preview ? 'Check the report, then print it or save it as PDF.' : 'Pick the dates to cover, then preview the report here before printing.');
        }
        function resetModal(clearDates) {
            previewLoaded = false; frame.srcdoc = ''; setMode(false); feedback('');
            setBarangayPanelOpen(false);
            if (clearDates) { var t = iso(new Date()); typeSel.value = 'date'; dateIn.value = t; startIn.value = t; endIn.value = t; }
            syncType();
            syncScope();
        }
        function focusables() {
            return Array.prototype.filter.call(modal.querySelectorAll('button, select, input, iframe'), function (el) { return !el.disabled && el.offsetParent !== null; });
        }
        function openModal() { lastFocus = document.activeElement; modal.classList.remove('hidden'); resetModal(false); typeSel.focus(); }
        function closeModal() { modal.classList.add('hidden'); resetModal(false); if (lastFocus && lastFocus.focus) lastFocus.focus(); }

        function generate() {
            var params = [], s = $('statReportSubmit');
            if (typeSel.value === 'range') {
                if (!startIn.value || !endIn.value) { feedback('Choose both a starting date and an end date.', 'error'); return; }
                if (startIn.value > endIn.value) { feedback('The end date must be on or after the starting date.', 'error'); return; }
                params.push('start_date=' + encodeURIComponent(startIn.value));
                params.push('end_date=' + encodeURIComponent(endIn.value));
            } else {
                if (!dateIn.value) { feedback('Choose a date.', 'error'); return; }
                params.push('start_date=' + encodeURIComponent(dateIn.value));
                params.push('end_date=' + encodeURIComponent(dateIn.value));
            }
            var scope = scopeSel ? scopeSel.value : 'all';
            params.push('scope=' + encodeURIComponent(scope));
            if (scope === 'barangay') {
                if (!barangaySel || !barangaySel.value) { feedback('Choose the barangay to report on.', 'error'); return; }
                params.push('barangay_id=' + encodeURIComponent(barangaySel.value));
            }
            var q = '?' + params.join('&');
            s.disabled = true; s.textContent = 'Preparing report…'; feedback('Generating the report preview…');
            var tk = null; try { tk = window.localStorage ? window.localStorage.getItem('api_token') : null; } catch (e) {}
            var headers = { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' };
            if (tk) headers['Authorization'] = 'Bearer ' + tk;
            fetch(ENDPOINT + q + '&embed=1', { headers: headers, credentials: 'same-origin' })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, status: r.status, html: html }; }); })
                .then(function (r) {
                    if (!r.ok) throw new Error(r.status === 403 ? 'You are not allowed to generate this report.' : 'We could not generate the report. Please try again.');
                    previewLoaded = false; frame.srcdoc = r.html; setMode(true); feedback('');
                    var done = $('statReportPrint'); if (done) done.focus();
                })
                .catch(function (err) { feedback(err && err.message ? err.message : 'We could not generate the report. Please try again.', 'error'); })
                .finally(function () { s.disabled = false; s.textContent = 'Generate report'; });
        }

        function printPreview() {
            if (!previewLoaded || !frame.contentWindow) return;
            var orig = document.title, label = typeSel.value === 'range' ? (startIn.value === endIn.value ? startIn.value : startIn.value + ' - ' + endIn.value) : dateIn.value;
            document.title = 'OPOL MHO - Geographic Statistics Report ' + (label || '');
            frame.contentWindow.focus(); frame.contentWindow.print();
            setTimeout(function () { document.title = orig; }, 100);
        }

        frame.onload = function () { previewLoaded = true; };
        $('statReportBtn').onclick = openModal;
        $('statReportClose').onclick = closeModal;
        $('statReportCancel').onclick = closeModal;
        $('statReportDone').onclick = closeModal;
        $('statReportSubmit').onclick = generate;
        $('statReportReset').onclick = function () { resetModal(false); };
        $('statReportPrint').onclick = printPreview;
        typeSel.onchange = syncType;
        if (scopeSel) scopeSel.onchange = syncScope;
        if (barangayBtn) barangayBtn.onclick = function () {
            setBarangayPanelOpen(barangayPanel.classList.contains('hidden'));
        };
        if (barangayPanel) barangayPanel.onclick = function (e) {
            var opt = e.target.closest ? e.target.closest('[data-barangay-option]') : null;
            if (!opt) return;
            barangaySel.value = opt.getAttribute('data-barangay-option');
            fillBarangayOptions();
            setBarangayPanelOpen(false);
            if (barangayBtn) barangayBtn.focus();
            feedback('');
        };
        modal.onclick = function (e) {
            if (!e.target.closest || !e.target.closest('#statReportBarangayPicker')) setBarangayPanelOpen(false);
            if (e.target === modal) closeModal();
        };
        modal.onkeydown = function (e) {
            if (e.key === 'Escape') {
                // The open picker swallows the first Escape.
                if (barangayPanel && !barangayPanel.classList.contains('hidden')) {
                    e.preventDefault();
                    setBarangayPanelOpen(false);
                    if (barangayBtn) barangayBtn.focus();
                    return;
                }
                e.preventDefault(); closeModal(); return;
            }
            if (e.key !== 'Tab') return;
            var f = focusables(); if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        };
        Array.prototype.forEach.call(modal.querySelectorAll('[data-qr]'), function (b) {
            b.onclick = function () {
                var now = new Date(), k = b.getAttribute('data-qr'), t = iso(now);
                if (k === 'today') { typeSel.value = 'date'; dateIn.value = t; }
                else {
                    typeSel.value = 'range'; endIn.value = t;
                    startIn.value = k === '7d' ? iso(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6)) : iso(new Date(now.getFullYear(), now.getMonth(), 1));
                }
                syncType();
            };
        });

        var today = iso(new Date());
        dateIn.value = today; startIn.value = today; endIn.value = today;
        load();
    })();
    </script>
</div>