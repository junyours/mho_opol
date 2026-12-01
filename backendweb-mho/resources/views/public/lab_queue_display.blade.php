<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laboratory Queue Display - Opol Primary Healthcare</title>
    @vite('resources/css/app.css')
    @vite('resources/js/app.js')
    <link rel="stylesheet" href="{{ asset('assets/fonts/css/stylefont.css') }}">
    <link rel="icon" type="image/x-icon" href="/images/logoMHOV2.ico">
    <style>
        .scrollbar-hidden { scrollbar-width: none; }
        .scrollbar-hidden::-webkit-scrollbar { width: 0; height: 0; }
        .font-queue { font-family: Helvetica, Arial, sans-serif; }

        /* Auto-sliding vertical loop (only runs when the list is taller than its column) */
        @keyframes queueMarquee {
            from { transform: translateY(0); }
            to   { transform: translateY(-50%); }
        }
        .queueTrack.isScrolling { animation: queueMarquee var(--dur, 20s) linear infinite; will-change: transform; }

        /* Soft fade at the top/bottom of each column */
        .queueFade {
            -webkit-mask-image: linear-gradient(to bottom, transparent 0, #000 16px, #000 calc(100% - 16px), transparent 100%);
                    mask-image: linear-gradient(to bottom, transparent 0, #000 16px, #000 calc(100% - 16px), transparent 100%);
        }

        :fullscreen #queueDisplayHeader { display: none; }
        :-webkit-full-screen #queueDisplayHeader { display: none; }
        :-moz-full-screen #queueDisplayHeader { display: none; }
        :fullscreen body { overflow: hidden; }
        :-webkit-full-screen body { overflow: hidden; }
        :-moz-full-screen body { overflow: hidden; }
    </style>
</head>
<body class="min-h-screen text-white bg-slate-950">
<div class="flex flex-col min-h-screen lg:h-screen lg:overflow-hidden">

    {{-- Header --}}
    <div id="queueDisplayHeader" class="flex items-center justify-between px-6 py-4 border-b md:px-10 border-slate-800 shrink-0">
        <div>
            <div class="text-[0.75rem] text-slate-400 uppercase tracking-widest">Opol Clinic</div>
            <div class="text-lg font-semibold text-white md:text-xl">Laboratory Queue Display</div>
            <div class="text-[0.75rem] text-slate-400 mt-0.5">
                <span id="queueDisplayDateLabel"></span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button id="queueDisplayFullscreen" type="button" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-800 text-slate-100 text-[0.78rem] font-semibold hover:bg-slate-700">
                <x-lucide-fullscreen class="w-[18px] h-[18px]" />
                Full screen
            </button>
        </div>
    </div>

    {{-- ═════════ SERVING (top band) — always 3 cards: X-Ray, Laboratory, Ultrasound ═════════ --}}
    <section class="px-6 py-8 border-b md:px-10 md:py-10 border-slate-800 shrink-0 bg-slate-950">
        <div class="mb-6 text-lg tracking-[0.3em] text-center text-green-300 uppercase md:text-3xl">Serving</div>
        <div id="queueNowServingGrid" class="grid items-start grid-cols-1 gap-5 md:grid-cols-3"></div>
        <div id="queueDisplayError" class="hidden max-w-2xl mx-auto mt-4 rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-[0.85rem] text-red-200"></div>
    </section>

    {{-- ═════════ WAITING | ON HOLD | SKIPPED ═════════ --}}
    <section class="grid flex-1 min-h-0 grid-cols-1 lg:grid-cols-3">

        {{-- Waiting --}}
        <div class="flex flex-col min-h-[320px] lg:min-h-0 p-5 md:p-6 border-b lg:border-b-0 lg:border-r border-slate-800">
            <div class="flex items-center justify-between mb-3 shrink-0">
                <div class="text-lg md:text-xl text-sky-300 uppercase tracking-[0.25em]">Waiting</div>
                <div id="queueNextMeta" class="px-2.5 py-0.5 rounded-full bg-sky-500/10 border border-sky-500/20 text-[0.75rem] font-semibold text-sky-300"></div>
            </div>
            <div id="queueNextList" class="relative flex-1 min-h-0 overflow-hidden queueFade"></div>
        </div>

        {{-- On Hold --}}
        <div class="flex flex-col min-h-[320px] lg:min-h-0 p-5 md:p-6 border-b lg:border-b-0 lg:border-r border-slate-800">
            <div class="flex items-center justify-between mb-3 shrink-0">
                <div class="text-lg md:text-xl text-violet-300 uppercase tracking-[0.25em]">On Hold</div>
                <div id="queueOnHoldMeta" class="px-2.5 py-0.5 rounded-full bg-violet-500/10 border border-violet-500/20 text-[0.75rem] font-semibold text-violet-300"></div>
            </div>
            <div id="queueOnHoldList" class="relative flex-1 min-h-0 overflow-hidden queueFade"></div>
        </div>

        {{-- Skipped --}}
        <div class="flex flex-col min-h-[320px] lg:min-h-0 p-5 md:p-6">
            <div class="flex items-center justify-between mb-3 shrink-0">
                <div class="text-lg md:text-xl text-amber-300 uppercase tracking-[0.25em]">Skipped</div>
                <div id="queueSkippedMeta" class="px-2.5 py-0.5 rounded-full bg-amber-500/10 border border-amber-500/20 text-[0.75rem] font-semibold text-amber-300"></div>
            </div>
            <div id="queueSkippedList" class="relative flex-1 min-h-0 overflow-hidden queueFade"></div>
        </div>
    </section>
</div>

<script>
    (function () {
        function localDateIso() {
            var now = new Date();
            var y = now.getFullYear();
            var m = String(now.getMonth() + 1).padStart(2, '0');
            var d = String(now.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + d;
        }
        var date = @json($date);
        if (!date) {
            date = localDateIso();
        }

        var doctorId = @json($doctorId);

        var dateLabel = document.getElementById('queueDisplayDateLabel');
        var btnFullscreen = document.getElementById('queueDisplayFullscreen');

        var errorBox = document.getElementById('queueDisplayError');
        var nowGrid = document.getElementById('queueNowServingGrid');
        var nextList = document.getElementById('queueNextList');
        var nextMeta = document.getElementById('queueNextMeta');
        var onHoldList = document.getElementById('queueOnHoldList');
        var onHoldMeta = document.getElementById('queueOnHoldMeta');
        var skippedList = document.getElementById('queueSkippedList');
        var skippedMeta = document.getElementById('queueSkippedMeta');

        var lastPayload = null;
        var SCROLL_SPEED = 35; // pixels per second for the auto-slide

        function showError(message) {
            if (!errorBox) return;
            errorBox.textContent = message || '';
            errorBox.classList.toggle('hidden', !message);
        }

        function escapeHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function pad3(n) {
            var s = String(n == null ? '' : n);
            if (!s) return '---';
            while (s.length < 3) s = '0' + s;
            return s;
        }

        function displayQueueLabel(item, sideSpaces) {
            var code = '';
            if (item && item.queue_code) {
                code = String(item.queue_code);
            } else if (item && item.queue_number != null) {
                return pad3(item.queue_number);
            } else {
                return '---';
            }
            // Add spacing around the dash
            var s = sideSpaces || 1;
            var sp = '';
            for (var i = 0; i < s; i++) sp += ' ';
            return code.replace('-', sp + '-' + sp);
        }

        function waitLabel(minutes) {
            if (minutes == null) return '';
            var n = parseInt(minutes, 10);
            if (isNaN(n) || n < 1) return '';
            return 'Est. ' + n + 'min - ' + (n + 5) + 'min';
        }

        function formatDisplayName(rawName, fallback) {
            if (!rawName) return fallback || '---';
            var name = String(rawName).trim();
            if (!name) return fallback || '---';

            // Email fallback: show first 5 chars + ..... + @domain
            var atIdx = name.indexOf('@');
            if (atIdx > -1) {
                var prefix = name.substring(0, atIdx);
                var domain = name.substring(atIdx);
                if (prefix.length > 5) {
                    return prefix.substring(0, 5) + '.....' + domain;
                }
                return name;
            }

            // Skip any fallback that contains # or ID patterns - return empty instead
            if (name.indexOf('#') > -1 || /^[0-9]+$/.test(name.replace(/\s/g, ''))) {
                return fallback || '---';
            }

            // Parse as "First Middle Last" or "First Last"
            var parts = name.split(/\s+/).filter(function (p) { return p.length > 0; });
            if (parts.length === 0) return fallback || '---';

            var last = parts[parts.length - 1];
            var firstInit = parts[0].charAt(0).toUpperCase() + '.';
            var middleInit = '';
            if (parts.length >= 3 && parts[1].length > 0) {
                middleInit = ' ' + parts[1].charAt(0).toUpperCase() + '.';
            }
            return firstInit + middleInit + ' ' + last;
        }

        function drDisplayName(rawName, fallback) {
            var n = formatDisplayName(rawName, fallback);
            if (!n || n === fallback || n.indexOf('@') > -1) return n;
            return 'Dr. ' + n;
        }

        function patientDisplayName(rawName, fallback) {
            return formatDisplayName(rawName, fallback);
        }

        // ── Card themes for the three lower columns ──
        var THEMES = {
            waiting: {
                box: 'border-slate-800 bg-slate-900/40',
                num: 'text-white', pat: 'text-slate-300', wait: 'text-slate-400',
                doc: 'text-sky-200', prio: 'text-slate-500'
            },
            hold: {
                box: 'border-violet-800/40 bg-violet-900/20',
                num: 'text-violet-100', pat: 'text-violet-200/80', wait: 'text-violet-300/60',
                doc: 'text-violet-200', prio: 'text-violet-400/50'
            },
            skipped: {
                box: 'border-amber-800/40 bg-amber-900/20',
                num: 'text-amber-100', pat: 'text-amber-200/80', wait: 'text-amber-300/60',
                doc: 'text-amber-200', prio: 'text-amber-400/50'
            }
        };

        // mb-3 (not space-y) so the duplicated halves of the looping track are exactly equal
        function queueCard(q, theme) {
            var t = THEMES[theme];
            var qn = displayQueueLabel(q, 2);
            var docName = drDisplayName(q.doctor && q.doctor.name ? q.doctor.name : '', '');
            var patName = patientDisplayName(q.patient && q.patient.name ? q.patient.name : '', '');
            var wait = theme === 'waiting' ? waitLabel(q && q.estimated_wait_minutes != null ? q.estimated_wait_minutes : null) : '';
            // Hold / skipped cards carry the reason the staff picked.
            var remark = theme === 'waiting' ? '' : String(q && q.remarks ? q.remarks : '').trim();
            return '' +
                '<div class="mb-3 border rounded-2xl ' + t.box + ' px-4 py-3">' +
                    '<div class="flex items-center justify-between gap-3">' +
                        '<div class="min-w-0">' +
                            '<div class="text-lg font-bold whitespace-pre md:text-2xl font-queue ' + t.num + '">' + escapeHtml(qn) + '</div>' +
                            '<div class="text-sm md:text-base ' + t.pat + ' mt-0.5 truncate">' + (patName || 'Patient') + '</div>' +
                            (remark ? '<div class="text-xs ' + t.wait + ' mt-0.5 truncate">' + escapeHtml(remark) + '</div>' : '') +
                            (wait ? '<div class="text-xs ' + t.wait + ' mt-0.5">' + escapeHtml(wait) + '</div>' : '') +
                        '</div>' +
                        '<div class="text-right shrink-0">' +
                            '<div class="text-sm font-semibold ' + t.doc + '">' + (docName || 'Doctor') + '</div>' +
                            (q && q.priority_level != null ? '<div class="text-[0.68rem] ' + t.prio + ' mt-0.5">Priority ' + escapeHtml(q.priority_level) + '</div>' : '') +
                        '</div>' +
                    '</div>' +
                '</div>';
        }

        // ── Fixed rooms shown in the Serving band (always 3 cards) ──
        // The matcher checks several fields of each "now_serving" item.
        // Adjust the regex or the fields in roomKeyText() if your data uses other names.
        var ROOMS = [
            { label: 'X-Ray Room',      match: /(x[\s-]?ray|xray|radiolog)/i },
            { label: 'Laboratory Room', match: /(laborator|\blab\b)/i },
            { label: 'Ultrasound Room', match: /(ultra[\s-]?sound|\butz\b|sonog)/i }
        ];

        function roomKeyText(item) {
            var copy = {};
            for (var k in item) {
                if (k !== 'patient' && k !== 'doctor') copy[k] = item[k];
            }
            try { return JSON.stringify(copy); } catch (_) { return ''; }
        }

        // Collect the requested service names of a queue item (field name differs per API,
        // so several common shapes are checked).
        function serviceNames(item) {
            var out = [];
            function add(v) {
                if (v == null || v === '') return;
                if (Array.isArray(v)) { v.forEach(add); return; }
                if (typeof v === 'object') {
                    add(v.service_name || v.name || v.service || v.title);
                    return;
                }
                String(v).split(',').forEach(function (part) {
                    var t = part.trim();
                    if (t && !/^[0-9]+$/.test(t) && out.indexOf(t) === -1) out.push(t);
                });
            }
            ['services', 'requested_services', 'requested_service', 'service_names', 'service_name', 'service']
                .forEach(function (k) { add(item[k]); });
            if (!out.length && item.appointment) add(item.appointment.services);
            if (!out.length && item.appointment_service) add(item.appointment_service.service || item.appointment_service);
            return out.join(', ');
        }

        function servingCard(room, items) {
            // Room name is always shown on top; cards only appear when someone is being served
            var title =
                '<div class="mb-3 text-base md:text-2xl font-semibold tracking-[0.2em] uppercase text-center text-green-300">' + escapeHtml(room.label) + '</div>';

            var cards = items.map(function (item) {
                var qn = displayQueueLabel(item);
                var docName = drDisplayName(item.doctor && item.doctor.name ? item.doctor.name : '', '');
                var patName = patientDisplayName(item.patient && item.patient.name ? item.patient.name : '', '');
                var svc = serviceNames(item);
                return '' +
                    '<div class="mb-4 rounded-3xl bg-slate-900/60 border border-slate-700 shadow-[0_0_50px_rgba(8,47,73,0.7)]">' +
                        '<div class="flex flex-col items-center justify-center gap-1 px-6 py-5 text-center">' +
                            '<div class="text-5xl font-bold tracking-wider text-white whitespace-pre md:text-7xl font-queue">' + escapeHtml(qn) + '</div>' +
                        '</div>' +
                        '<div class="flex items-center justify-between gap-4 px-6 pb-4">' +
                            '<div class="min-w-0 text-lg font-semibold text-left truncate md:text-2xl text-sky-200">' + (docName || 'Doctor') + '</div>' +
                            '<div class="min-w-0 max-w-[55%] text-base font-medium text-right truncate md:text-xl text-slate-300" title="' + escapeHtml(svc) + '">' + escapeHtml(svc) + '</div>' +
                        '</div>' +
                        '<div class="px-6 pt-3 pb-4 text-center border-t border-slate-700/50">' +
                            '<div class="text-xl font-semibold text-white truncate md:text-3xl">' + (patName || 'Patient') + '</div>' +
                        '</div>' +
                    '</div>';
            }).join('');

            return '<div>' + title + cards + '</div>';
        }

        function renderServing(serving) {
            if (!nowGrid) return;
            var LAB_INDEX = 1; // unmatched items default to Laboratory Room (this is the lab display)
            var buckets = ROOMS.map(function () { return []; });

            serving.forEach(function (it) {
                var text = roomKeyText(it);
                var idx = -1;
                for (var i = 0; i < ROOMS.length; i++) {
                    if (ROOMS[i].match.test(text)) { idx = i; break; }
                }
                if (idx === -1) idx = LAB_INDEX;
                buckets[idx].push(it);
            });

            nowGrid.innerHTML = ROOMS.map(function (room, i) {
                return servingCard(room, buckets[i]);
            }).join('');
        }

        /**
         * Fill a column. If the cards are taller than the column, the list is
         * duplicated and slid upward in a seamless loop. Skips the re-render when
         * nothing changed so the slide doesn't restart on every poll.
         */
        function setColumn(listEl, cardsHtml, emptyHtml) {
            if (!listEl) return;
            var html = cardsHtml.join('');
            var sig = html || 'empty';
            if (listEl.getAttribute('data-sig') === sig) return;
            listEl.setAttribute('data-sig', sig);

            if (!cardsHtml.length) {
                listEl.innerHTML = emptyHtml;
                return;
            }

            listEl.innerHTML = '<div class="queueTrack">' + html + '</div>';
            var track = listEl.firstChild;
            if (track.scrollHeight > listEl.clientHeight + 4) {
                track.innerHTML = html + html; // second copy makes the loop seamless
                var half = track.scrollHeight / 2;
                track.style.setProperty('--dur', Math.max(8, Math.round(half / SCROLL_SPEED)) + 's');
                track.classList.add('isScrolling');
            }
        }

        function emptyBox(text) {
            return '<div class="rounded-2xl border border-slate-800 bg-slate-900/40 px-4 py-4 text-[0.85rem] text-slate-300">' + text + '</div>';
        }

        function render(payload) {
            lastPayload = payload;
            if (dateLabel) dateLabel.textContent = 'Date: ' + (payload && payload.date ? payload.date : date);

            // ── Serving (3 fixed room cards) ──
            var serving = payload && Array.isArray(payload.now_serving) ? payload.now_serving : [];
            renderServing(serving);

            // ── Waiting (accepts payload.waiting or the existing payload.next) ──
            var waiting = payload && Array.isArray(payload.waiting) ? payload.waiting
                        : (payload && Array.isArray(payload.next) ? payload.next : []);
            var counts = payload && payload.counts ? payload.counts : null;
            if (nextMeta) {
                var waitingCount = counts && counts.waiting != null ? counts.waiting : waiting.length;
                nextMeta.textContent = waitingCount;
            }
            setColumn(nextList, waiting.map(function (q) { return queueCard(q, 'waiting'); }), emptyBox('No patients waiting.'));

            // ── On Hold ──
            var onHold = payload && Array.isArray(payload.on_hold) ? payload.on_hold : [];
            if (onHoldMeta) onHoldMeta.textContent = onHold.length;
            setColumn(onHoldList, onHold.map(function (q) { return queueCard(q, 'hold'); }), emptyBox('No patients on hold.'));

            // ── Skipped ──
            var skipped = payload && Array.isArray(payload.skipped) ? payload.skipped : [];
            if (skippedMeta) skippedMeta.textContent = skipped.length;
            setColumn(skippedList, skipped.map(function (q) { return queueCard(q, 'skipped'); }), emptyBox('No skipped patients.'));
        }

        function load() {
            showError('');
            var url = "{{ route('queue.display.data') }}" + '?date=' + encodeURIComponent(date || '') + '&queue_type=laboratory';
            if (doctorId) {
                url += '&doctor_id=' + encodeURIComponent(doctorId);
            }
            // Use native fetch - this page is anonymous so window.axios may not be available
            var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
            fetch(url, { headers: headers })
                .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                .then(function (data) {
                    render(data);
                })
                .catch(function () {
                    // silent fail - polling will retry
                });
        }

        if (btnFullscreen) {
            btnFullscreen.addEventListener('click', function () {
                try {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen();
                    } else {
                        document.exitFullscreen();
                    }
                } catch (_) {
                }
            });
        }

        // Column heights change on resize / fullscreen, so re-measure whether each list needs to slide
        var resizeTimer = null;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                [nextList, onHoldList, skippedList].forEach(function (el) { if (el) el.removeAttribute('data-sig'); });
                if (lastPayload) render(lastPayload);
            }, 250);
        });

        // Draw the 3 empty room cards right away, before the first fetch returns
        renderServing([]);
        load();

        // ── Realtime via Reverb (public channel) ──
        (function () {
            function attachEchoListener() {
                if (typeof window.Echo !== 'undefined' && window.Echo) {
                    try {
                        window.Echo.channel('queue.display')
                            .listen('.queue.updated', function (data) {
                                var timeReceived = Date.now();
                                if (data && data.fired_at) {
                                    var absoluteDelay = timeReceived - data.fired_at;
                                    console.log('[QueueDisplay] Reverb fired: ' + absoluteDelay + 'ms');
                                }
                                document.dispatchEvent(new CustomEvent('queue:updated', { detail: data }));
                                load();
                            });
                        console.log('[QueueDisplay] Echo listener attached to queue.display (public channel)');
                        return true;
                    } catch (e) {
                        console.error('[QueueDisplay] Echo subscribe failed:', e);
                    }
                }
                return false;
            }

            // Try immediately - Vite module may not be loaded yet on standalone public page
            if (!attachEchoListener()) {
                console.log('[QueueDisplay] Echo not ready yet, retrying in 1.5s...');
                setTimeout(function () {
                    if (!attachEchoListener()) {
                        console.warn('[QueueDisplay] Echo not available - using 30s polling fallback');
                        setInterval(load, 30000);
                    }
                }, 1500);
            }
        })();
    })();
</script>
</body>
</html>