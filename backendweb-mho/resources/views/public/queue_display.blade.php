<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Queue Display - Opol Primary Healthcare</title>
    @vite('resources/css/app.css')
    @vite('resources/js/app.js')
    <link rel="stylesheet" href="{{ asset('assets/fonts/css/stylefont.css') }}">
    <link rel="icon" type="image/x-icon" href="/images/logoMHOV2.ico">
    <style>
        .scrollbar-hidden { scrollbar-width: none; }
        .scrollbar-hidden::-webkit-scrollbar { width: 0; height: 0; }
        .font-queue { font-family: Helvetica, Arial, sans-serif; font-variant-numeric: tabular-nums; }

        /* Smooth cross-fade between carousel pages */
        .q-fade { transition: opacity 220ms ease; }
        .q-fade.q-out { opacity: 0; }

        /* One card per row. A short last page (e.g. a single card) keeps the
           same card height and is centered in the panel instead of stretching. */
        .q-stack {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: var(--q-gap, 0.75rem);
        }
        .q-stack > * {
            flex: 0 0 calc((100% - (var(--q-rows, 4) - 1) * var(--q-gap, 0.75rem)) / var(--q-rows, 4));
            min-height: 0;
        }

        /* Remarks clamp to 2 lines so a long note never grows a card */
        .q-clamp { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

        /* Card layout: two columns, one row per "line", so the room - or the
           reason - under the queue code sits on the same line as the doctor's
           name on the other side of the divider. */
        .q-card {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            column-gap: 0.75rem;
            align-items: stretch;
        }
        .q-cell {
            display: flex;
            align-items: center;
            min-width: 0;
        }
        .q-cell--line { padding-top: 0.125rem; }
        /* The divider: each right-hand cell draws a segment that overhangs into
           the rows above and below, so the segments merge into one unbroken
           line, and the first/last ones reach through the card's py-2 padding.
           The colour is inherited from the cell's own border-* utility, so it
           follows the card tone. */
        .q-cell--right {
            position: relative;
        }
        .q-cell--right::before {
            content: "";
            position: absolute;
            top: -0.5rem;
            bottom: -0.5rem;
            left: 0;
            width: 0;
            border-left: 1px solid;
            border-color: inherit;
        }
        .q-remark { font-size: 0.8rem; max-width: 11rem; }

        /* Thin auto-progress bar under each carousel header */
        .q-bar { height: 3px; border-radius: 999px; overflow: hidden; }
        .q-bar > i { display: block; height: 100%; width: 0; border-radius: 999px; }

        /* Hide chrome in fullscreen */
        :fullscreen #qdHeader, :-webkit-full-screen #qdHeader { display: none; }
        :fullscreen body, :-webkit-full-screen body { overflow: hidden; }
        :fullscreen #qdRoot, :-webkit-full-screen #qdRoot { height: 100vh; }
    </style>
</head>
<body class="min-h-screen bg-slate-950 text-white overflow-hidden">
<div id="qdRoot" class="h-screen flex flex-col">

    {{-- ── Slim header ─────────────────────────────────────────────────── --}}
    <header id="qdHeader" class="shrink-0 flex items-center justify-between gap-4 px-6 md:px-8 py-3 border-b border-slate-800/80">
        <div class="min-w-0 flex items-baseline gap-4">
            <div class="text-sm md:text-base font-semibold text-white">Opol Primary Healthcare</div>
            <div class="text-[0.75rem] md:text-sm text-slate-400 tracking-wide">
                <span id="qdDate"></span>
                @if ($doctorId)
                    <span class="text-slate-500"> · Dr. #{{ $doctorId }}</span>
                @endif
            </div>
        </div>
        <button id="qdFullscreen" type="button"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-100 text-[0.78rem] font-semibold">
            <x-lucide-fullscreen class="w-[16px] h-[16px]" />
            Full screen
        </button>
    </header>

    {{-- ── Main 3-zone grid: equal thirds — Now Serving | Waiting | Hold + Skipped ── --}}
    <main class="flex-1 min-h-0 grid grid-cols-12 gap-4 p-4 md:p-5">

        {{-- ═══════════ ZONE 1 — NOW SERVING (hero, 4 cols) ═══════════ --}}
        <section aria-label="Now serving"
                 class="col-span-12 lg:col-span-4 min-w-0 min-h-0 flex flex-col rounded-3xl border border-green-500/25 bg-gradient-to-b from-green-950/20 to-slate-900/40 overflow-hidden">
            <div class="shrink-0 flex items-center justify-between gap-3 px-5 md:px-6 py-3 border-b border-green-500/20">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-green-400 shadow-[0_0_12px_rgba(74,222,128,0.9)]"></span>
                    <h2 class="text-sm md:text-base font-semibold text-green-300 uppercase tracking-[0.28em] truncate">Now serving</h2>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <div id="qdNowPager" class="flex items-center gap-1.5"></div>
                    <div id="qdNowMeta" class="text-[0.78rem] text-slate-400 tabular-nums"></div>
                </div>
            </div>
            <div id="qdNowGrid" class="q-fade flex-1 min-h-0 q-stack p-4 md:p-5" style="--q-rows: 4"></div>
            <div id="qdNowEmpty"
                 class="hidden flex-1 flex items-center justify-center px-6 text-sm md:text-base text-slate-500 text-center">
                No queue is currently being served.
            </div>
            <div class="shrink-0 q-bar bg-green-950 mx-4 mb-4 hidden" data-progress="now"><i class="bg-green-400/80"></i></div>
            <div id="qdError"
                 class="hidden shrink-0 mx-4 mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-2 text-[0.8rem] text-red-200"></div>
        </section>

        {{-- ═══════════ ZONE 2 — WAITING (big, 4 cols) ═══════════ --}}
        <section aria-label="Waiting"
                 class="col-span-12 lg:col-span-4 min-w-0 min-h-0 flex flex-col rounded-3xl border border-sky-500/25 bg-slate-900/40 overflow-hidden">
            <header class="shrink-0 flex items-center justify-between gap-3 px-5 md:px-6 py-3 border-b border-sky-500/20">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-400"></span>
                    <h2 class="text-sm md:text-base font-semibold text-sky-300 uppercase tracking-[0.28em] truncate">Waiting</h2>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <div id="qdWaitPager" class="flex items-center gap-1.5"></div>
                    <div id="qdWaitMeta" class="text-[0.78rem] text-slate-400 tabular-nums"></div>
                </div>
            </header>
            <div id="qdWaitList" class="q-fade flex-1 min-h-0 q-stack p-4 md:p-5" style="--q-rows: 4"></div>
            <div class="shrink-0 q-bar bg-slate-800 mx-4 mb-4 hidden" data-progress="wait"><i class="bg-sky-400/80"></i></div>
        </section>

        {{-- ═══════════ ZONE 3 — SIDE: HOLD + SKIPPED (4 cols) ═══════════ --}}
        <div class="col-span-12 lg:col-span-4 min-w-0 min-h-0 grid grid-rows-2 gap-4">

            {{-- On hold --}}
            <section aria-label="On hold"
                     class="min-h-0 flex flex-col rounded-3xl border border-violet-500/25 bg-violet-950/20 overflow-hidden">
                <header class="shrink-0 flex items-center justify-between gap-3 px-4 md:px-5 py-2.5 border-b border-violet-500/20">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full bg-violet-400"></span>
                        <h2 class="text-xs md:text-sm font-semibold text-violet-300 uppercase tracking-[0.26em] truncate">On hold</h2>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <div id="qdHoldPager" class="flex items-center gap-1.5"></div>
                        <div id="qdHoldMeta" class="text-[0.72rem] text-slate-400 tabular-nums"></div>
                    </div>
                </header>
                <div id="qdHoldList" class="q-fade flex-1 min-h-0 q-stack p-3" style="--q-rows: 2; --q-gap: 0.625rem"></div>
                <div class="shrink-0 q-bar bg-violet-950 mx-3 mb-3 hidden" data-progress="hold"><i class="bg-violet-400/80"></i></div>
            </section>

            {{-- Skipped --}}
            <section aria-label="Skipped"
                     class="min-h-0 flex flex-col rounded-3xl border border-amber-500/25 bg-amber-950/15 overflow-hidden">
                <header class="shrink-0 flex items-center justify-between gap-3 px-4 md:px-5 py-2.5 border-b border-amber-500/20">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        <h2 class="text-xs md:text-sm font-semibold text-amber-300 uppercase tracking-[0.26em] truncate">Skipped</h2>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <div id="qdSkipPager" class="flex items-center gap-1.5"></div>
                        <div id="qdSkipMeta" class="text-[0.72rem] text-slate-400 tabular-nums"></div>
                    </div>
                </header>
                <div id="qdSkipList" class="q-fade flex-1 min-h-0 q-stack p-3" style="--q-rows: 2; --q-gap: 0.625rem"></div>
                <div class="shrink-0 q-bar bg-amber-950 mx-3 mb-3 hidden" data-progress="skip"><i class="bg-amber-400/80"></i></div>
            </section>
        </div>
    </main>
</div>

<script>
(function () {
    // ── Config ────────────────────────────────────────────────────────────
    var NOW_PAGE_SIZE   = 4;    // Now serving: 4 stacked cards per page
    var WAIT_PAGE_SIZE  = 4;    // Waiting: 4 stacked cards per page
    var SIDE_PAGE_SIZE  = 2;    // Hold / Skipped: 2 stacked cards per page
    var ROTATE_MS       = 9000; // #carousel timer — page swap interval (ms)

    var date     = @json($date);
    var doctorId = @json($doctorId);
    if (!date) {
        var now = new Date();
        var y = now.getFullYear();
        var m = String(now.getMonth() + 1).padStart(2, '0');
        var d = String(now.getDate()).padStart(2, '0');
        date = y + '-' + m + '-' + d;
    }

    // ── DOM refs ──────────────────────────────────────────────────────────
    var elDate     = document.getElementById('qdDate');
    var elFull     = document.getElementById('qdFullscreen');
    var elError    = document.getElementById('qdError');
    var elNowGrid  = document.getElementById('qdNowGrid');
    var elNowEmpty = document.getElementById('qdNowEmpty');

    // ── Helpers ───────────────────────────────────────────────────────────
    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function pad3(n) {
        var s = String(n == null ? '' : n);
        if (!s) return '---';
        while (s.length < 3) s = '0' + s;
        return s;
    }

    // Queue number with breathing room around the dash
    function qNumber(item) {
        if (item && item.queue_code) return String(item.queue_code).replace('-', ' - ');
        if (item && item.queue_number != null) return pad3(item.queue_number);
        return '---';
    }

    // "101" → "ROOM 101"; anything that already names the room keeps its own
    // label ("Laboratory Room 1" → "LABORATORY ROOM 1"). Always uppercase.
    function roomLabel(r) {
        if (r == null) return '';
        var s = String(r).trim().toUpperCase();
        if (!s) return '';
        return /^[0-9]+$/.test(s) ? 'ROOM ' + s : s;
    }

    // "Juan Dela Cruz" → "J.D. Cruz" — first + middle initials, full surname.
    function displayName(raw, fallback) {
        if (!raw) return fallback || '—';
        var n = String(raw).trim();
        if (!n) return fallback || '—';

        // Email fallback: use the local part.
        var at = n.indexOf('@');
        if (at > -1) n = n.substring(0, at).replace(/[^A-Za-z\s]/g, ' ');
        // Skip ID-shaped strings.
        if (n.indexOf('#') > -1 || /^[0-9\s]+$/.test(n)) return fallback || '—';

        n = n.replace(/^(dr\.?|dra\.?)\s+/i, '');
        var parts = n.split(/\s+/).filter(Boolean);
        if (!parts.length) return fallback || '—';
        if (parts.length === 1) return parts[0];

        var surname = parts[parts.length - 1];
        var inits = parts.slice(0, -1).map(function (p) {
            return p.charAt(0).toUpperCase();
        }).join('.');
        return inits + '. ' + surname;
    }

    function waitLabel(min) {
        if (min == null) return '';
        var n = parseInt(min, 10);
        if (isNaN(n) || n < 1) return '';
        return '~' + n + '–' + (n + 5) + ' min';
    }

    function remarksOf(q) {
        if (!q) return '';
        return String(q.remarks || q.reason || q.hold_reason || q.skip_reason || '').trim();
    }

    // ── Card design ───────────────────────────────────────────────────────
    // One layout for every zone; the tone only swaps the palette so the eye
    // maps colour → state instantly. Sized for a wall-mounted TV: the same
    // type scale is used whether the panel holds 4 cards or 2.

    var TONES = {
        now:  { card: 'border-green-500/40 bg-gradient-to-b from-green-900/25 to-slate-900/60 shadow-[0_0_60px_rgba(34,197,94,0.15)]',   divider: 'border-green-500/20', num: 'text-white',       name: 'text-white',        doc: 'text-sky-200',  meta: 'text-slate-400'     },
        wait: { card: 'border-sky-500/25 bg-slate-900/60 shadow-[0_0_60px_rgba(56,189,248,0.15)]',                                        divider: 'border-white/10',     num: 'text-white',       name: 'text-slate-100',    doc: 'text-sky-300',  meta: 'text-slate-400'     },
        hold: { card: 'border-violet-500/25 bg-violet-950/35 shadow-[0_0_60px_rgba(139,92,246,0.18)]',                                    divider: 'border-white/10',     num: 'text-violet-100',  name: 'text-violet-100/95', doc: 'text-violet-300', meta: 'text-violet-300/70' },
        skip: { card: 'border-amber-500/25 bg-amber-950/30 shadow-[0_0_60px_rgba(245,158,11,0.15)]',                                      divider: 'border-white/10',     num: 'text-amber-100',   name: 'text-amber-100/95',  doc: 'text-amber-300',  meta: 'text-amber-300/70'  }
    };

    // One card per row: queue code + room on the left, patient/doctor names and
    // the estimated time on the right. Hold/skipped cards drop the room and the
    // estimate; their reason takes the room's place - bracketed - on the same
    // grid row as the doctor's name, so the two line up across the divider.
    function queueCard(item, tone) {
        var t       = TONES[tone];
        var isSide  = tone === 'hold' || tone === 'skip';
        var qn      = qNumber(item);
        var room    = isSide ? '' : roomLabel(item && item.room_number != null ? item.room_number : '');
        var pat     = displayName(item && item.patient && item.patient.name ? item.patient.name : '', 'P.');
        var doc     = displayName(item && item.doctor && item.doctor.name ? item.doctor.name : '', '');
        var est     = isSide ? '' : waitLabel(item && item.estimated_wait_minutes != null ? item.estimated_wait_minutes : null);
        var rem     = isSide ? remarksOf(item) : '';
        var sub     = rem ? '[ ' + esc(rem) + ' ]' : esc(room);
        var subCls  = rem
            ? 'q-remark font-semibold ' + t.meta + ' q-clamp'
            : 'text-[0.72rem] font-semibold tracking-wide ' + t.meta + ' truncate';

        return '' +
        '<div class="q-card h-full min-h-0 min-w-0 rounded-2xl border ' + t.card + ' px-3.5 py-2 overflow-hidden">' +
            // Row 1: queue code | patient name
            '<div class="q-cell min-w-0 font-queue font-bold ' + t.num + ' leading-none whitespace-pre text-[clamp(1.4rem,2.2vw,2rem)]">' + esc(qn) + '</div>' +
            '<div class="q-cell q-cell--right min-w-0 pl-3 ' + t.divider + ' text-[clamp(1rem,1.6vw,1.3rem)] font-bold ' + t.name + ' leading-tight truncate">' + esc(pat) + '</div>' +
            // Row 2: room / reason | doctor's name
            '<div class="q-cell q-cell--line min-w-0 ' + subCls + '">' + sub + '</div>' +
            '<div class="q-cell q-cell--line q-cell--right min-w-0 pl-3 ' + t.divider + ' text-[clamp(0.72rem,1.05vw,0.92rem)] font-semibold ' + t.doc + ' truncate">' + (doc ? 'Dr. ' + esc(doc) : '—') + '</div>' +
            // Row 3 (right column only): estimated wait
            (est ? '<div class="q-cell"></div><div class="q-cell q-cell--line q-cell--right min-w-0 pl-3 ' + t.divider + ' text-[0.66rem] ' + t.meta + ' truncate">Est. time: ' + esc(est) + '</div>' : '') +
        '</div>';
    }

    function emptyCard(text) {
        return '<div class="w-full flex items-center justify-center text-center px-4 text-sm md:text-base text-slate-500">' + esc(text) + '</div>';
    }

    // ── Carousel state ────────────────────────────────────────────────────
    var lists = {
        now: {
            items: [],
            page: 0,
            size: NOW_PAGE_SIZE,
            el:   elNowGrid,
            pager:document.getElementById('qdNowPager'),
            meta: document.getElementById('qdNowMeta'),
            progress: 'now'
        },
        wait: {
            items: [],
            page: 0,
            size: WAIT_PAGE_SIZE,
            el:   document.getElementById('qdWaitList'),
            pager:document.getElementById('qdWaitPager'),
            meta: document.getElementById('qdWaitMeta'),
            progress: 'wait'
        },
        hold: {
            items: [],
            page: 0,
            size: SIDE_PAGE_SIZE,
            el:   document.getElementById('qdHoldList'),
            pager:document.getElementById('qdHoldPager'),
            meta: document.getElementById('qdHoldMeta'),
            progress: 'hold'
        },
        skip: {
            items: [],
            page: 0,
            size: SIDE_PAGE_SIZE,
            el:   document.getElementById('qdSkipList'),
            pager:document.getElementById('qdSkipPager'),
            meta: document.getElementById('qdSkipMeta'),
            progress: 'skip'
        }
    };

    function totalPages(list) {
        return Math.max(1, Math.ceil(list.items.length / list.size));
    }

    function pagerDots(list) {
        var total = totalPages(list);
        if (total <= 1) return '';
        var html = '';
        for (var i = 0; i < total; i++) {
            html += '<span class="h-1.5 rounded-full transition-all ' +
                (i === list.page ? 'w-4 bg-white/80' : 'w-1.5 bg-white/25') + '"></span>';
        }
        return html;
    }

    function renderNow(list) {
        var el = list.el;
        if (!el) return;
        var start = list.page * list.size;
        var page  = list.items.slice(start, start + list.size);

        if (!page.length) {
            el.innerHTML = '';
            el.className = 'hidden';
            if (elNowEmpty) elNowEmpty.classList.remove('hidden');
            return;
        }

        if (elNowEmpty) elNowEmpty.classList.add('hidden');
        el.className = 'q-fade flex-1 min-h-0 q-stack p-4 md:p-5';
        el.innerHTML = page.map(function (i) { return queueCard(i, 'now'); }).join('');
    }

    function renderWaiting(list) {
        var el = list.el;
        if (!el) return;
        var start = list.page * list.size;
        var page  = list.items.slice(start, start + list.size);

        if (!page.length) {
            el.innerHTML = emptyCard('No patients waiting.');
            return;
        }
        el.innerHTML = page.map(function (i) { return queueCard(i, 'wait'); }).join('');
    }

    function renderSide(list, tone, emptyText) {
        var el = list.el;
        if (!el) return;
        var start = list.page * list.size;
        var page  = list.items.slice(start, start + list.size);

        if (!page.length) {
            el.innerHTML = emptyCard(emptyText);
            return;
        }
        el.innerHTML = page.map(function (i) { return queueCard(i, tone); }).join('');
    }

    function renderList(key) {
        var list = lists[key];
        var total = totalPages(list);
        if (list.page >= total) list.page = 0;

        if (key === 'now') renderNow(list);
        else if (key === 'wait') renderWaiting(list);
        else if (key === 'hold') renderSide(list, 'hold', 'No patients on hold.');
        else renderSide(list, 'skip', 'No skipped patients.');

        if (list.pager) list.pager.innerHTML = pagerDots(list);

        var bar = document.querySelector('[data-progress="' + list.progress + '"]');
        if (bar) bar.classList.toggle('hidden', total <= 1);
    }

    // ── Progress bars ─────────────────────────────────────────────────────
    function restartProgress() {
        document.querySelectorAll('[data-progress]').forEach(function (wrap) {
            if (wrap.classList.contains('hidden')) return;
            var bar = wrap.firstElementChild;
            if (!bar) return;
            bar.style.transition = 'none';
            bar.style.width = '0%';
            void bar.offsetWidth;
            bar.style.transition = 'width ' + ROTATE_MS + 'ms linear';
            bar.style.width = '100%';
        });
    }

    // ── Page rotation ─────────────────────────────────────────────────────
    function advancePages() {
        Object.keys(lists).forEach(function (key) {
            var list = lists[key];
            var total = totalPages(list);
            if (total <= 1 || !list.el) return;
            list.el.classList.add('q-out');
            setTimeout(function () {
                list.page = (list.page + 1) % total;
                renderList(key);
                list.el.classList.remove('q-out');
            }, 220);
        });
        setTimeout(restartProgress, 240);
    }
    // #carousel timer — advances every panel to its next page
    setInterval(advancePages, ROTATE_MS);

    // ── Error box ─────────────────────────────────────────────────────────
    function showError(msg) {
        if (!elError) return;
        elError.textContent = msg || '';
        elError.classList.toggle('hidden', !msg);
    }

    // ── Render full payload ───────────────────────────────────────────────
    function render(payload) {
        if (elDate) elDate.textContent = 'Date: ' + (payload && payload.date ? payload.date : date);

        // Now serving + the three carousels
        lists.now.items = payload && Array.isArray(payload.now_serving) ? payload.now_serving : [];
        lists.wait.items = payload && Array.isArray(payload.next)    ? payload.next    : [];
        lists.hold.items = payload && Array.isArray(payload.on_hold) ? payload.on_hold : [];
        lists.skip.items = payload && Array.isArray(payload.skipped) ? payload.skipped : [];

        // Meta counts
        var counts = payload && payload.counts ? payload.counts : null;
        if (lists.now.meta) lists.now.meta.textContent = lists.now.items.length ? (lists.now.items.length + ' serving') : '';
        if (lists.wait.meta) lists.wait.meta.textContent = counts && counts.waiting != null ? (counts.waiting + ' in line') : (lists.wait.items.length ? lists.wait.items.length + ' in line' : '');
        if (lists.hold.meta) lists.hold.meta.textContent = lists.hold.items.length ? (lists.hold.items.length + ' on hold') : '';
        if (lists.skip.meta) lists.skip.meta.textContent = lists.skip.items.length ? (lists.skip.items.length + ' skipped') : '';

        // Redraw in place — page index is preserved so a live update doesn't jump the carousel
        renderList('now');
        renderList('wait');
        renderList('hold');
        renderList('skip');
        restartProgress();
    }

    // ── Fetch ─────────────────────────────────────────────────────────────
    function load() {
        showError('');
        var url = "{{ route('queue.display.data') }}" + '?date=' + encodeURIComponent(date || '');
        if (doctorId) url += '&doctor_id=' + encodeURIComponent(doctorId);

        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(render)
            .catch(function () { /* silent — polling will retry */ });
    }

    // ── Fullscreen ────────────────────────────────────────────────────────
    if (elFull) {
        elFull.addEventListener('click', function () {
            try {
                if (!document.fullscreenElement) document.documentElement.requestFullscreen();
                else document.exitFullscreen();
            } catch (_) {}
        });
    }

    // ── Kick off ──────────────────────────────────────────────────────────
    load();

    // ── Realtime (Reverb public channel) ──────────────────────────────────
    (function () {
        function attach() {
            if (typeof window.Echo === 'undefined' || !window.Echo) return false;
            try {
                window.Echo.channel('queue.display')
                    .listen('.queue.updated', function () { load(); });
                return true;
            } catch (e) {
                console.error('[QueueDisplay] Echo subscribe failed:', e);
            }
            return false;
        }
        if (!attach()) {
            setTimeout(function () {
                if (!attach()) setInterval(load, 30000);   // polling fallback
            }, 1500);
        }
    })();
})();
</script>
</body>
</html>