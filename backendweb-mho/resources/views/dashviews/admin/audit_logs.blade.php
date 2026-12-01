@php
    // Same tokens as the Overview, Reports and Statistics pages. The page title,
    // breadcrumb and subtitle come from the admin shell, so no h1 here.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $thBase     = 'py-2.5 px-3 font-semibold whitespace-nowrap';
    $tabOff     = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';

    $panels = [
        'audit' => [
            'tab'         => 'Activity logs',
            'placeholder' => 'Search by user, action or record',
            'cols'        => ['When', 'User', 'Action', 'Record'],
        ],
        'treasury' => [
            'tab'         => 'Treasury audit',
            'placeholder' => 'Search by admin, action or record',
            'cols'        => ['When', 'User', 'Action', 'Record'],
        ],
        'access' => [
            'tab'         => 'Record access logs',
            'placeholder' => 'Search by user, table or record ID',
            'cols'        => ['When', 'User', 'Record'],
        ],
    ];
    $skelWidths = ['w-28', 'w-36', 'w-24', 'w-20'];
@endphp

<div role="tablist" aria-label="Log views" class="mb-4 flex flex-wrap items-center gap-2" id="logsTabs">
    @foreach ($panels as $key => $p)
        <button id="logsTab-{{ $key }}" type="button" role="tab" aria-selected="false" tabindex="-1"
            aria-controls="logsPanel-{{ $key }}" data-tab="{{ $key }}" class="{{ $tabOff }}">
            @if ($key === 'audit')
                <x-lucide-activity class="w-4 h-4" />
            @elseif ($key === 'treasury')
                <x-lucide-banknote class="w-4 h-4" />
            @else
                <x-lucide-shield-check class="w-4 h-4" />
            @endif
            {{ $p['tab'] }}
            <span id="logsCount-{{ $key }}" class="hidden ml-1.5 align-middle rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-semibold tabular-nums text-slate-600"></span>
        </button>
    @endforeach
</div>

<div class="{{ $cardBase }} overflow-visible" id="logsRoot">

    @foreach ($panels as $key => $p)
        <div id="logsPanel-{{ $key }}" role="tabpanel" aria-labelledby="logsTab-{{ $key }}" class="hidden">

            {{-- Filters --}}
            <div class="px-4 sm:px-5 pt-4">
                <div class="grid grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="col-span-2 lg:col-span-4 min-w-0">
                        <label for="logsSearch-{{ $key }}" class="{{ $label }}">Search</label>
                        <input id="logsSearch-{{ $key }}" type="search" autocomplete="off" class="{{ $field }}" placeholder="{{ $p['placeholder'] }}">
                    </div>
                    <div class="min-w-0 lg:col-span-2">
                        <label for="logsFrom-{{ $key }}" class="{{ $label }}">From</label>
                        <input id="logsFrom-{{ $key }}" type="date" class="{{ $field }}">
                    </div>
                    <div class="min-w-0 lg:col-span-2">
                        <label for="logsTo-{{ $key }}" class="{{ $label }}">To</label>
                        <input id="logsTo-{{ $key }}" type="date" class="{{ $field }}">
                    </div>
                    <div class="min-w-0 lg:col-span-2">
                        <label for="logsSort-{{ $key }}" class="{{ $label }}">Order</label>
                        <select id="logsSort-{{ $key }}" class="{{ $field }}">
                            <option value="date_desc">Newest first</option>
                            <option value="date_asc">Oldest first</option>
                        </select>
                    </div>
                    <div class="min-w-0 lg:col-span-2">
                        <button type="button" data-refresh class="{{ $pillBtn }} w-full" aria-label="Refresh logs">
                            <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                            Refresh
                        </button>
                    </div>
                </div>
                <div id="logsClearWrap-{{ $key }}" class="hidden mt-2">
                    <button type="button" data-clear="{{ $key }}" class="text-[0.75rem] font-semibold text-green-700 hover:text-green-800 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 rounded">Clear filters</button>
                </div>
            </div>

            {{-- Table --}}
            <div class="px-3 sm:px-4 mt-3 overflow-x-auto scrollbar-hidden min-h-[420px]">
                <table class="min-w-[620px] w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            @foreach ($p['cols'] as $i => $col)
                                <th class="{{ $thBase }} {{ $i === 0 ? 'rounded-l-lg' : '' }} {{ $loop->last ? 'rounded-r-lg' : '' }}">{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="logsBody-{{ $key }}">
                        @for ($r = 0; $r < 8; $r++)
                            <tr class="border-b border-line">
                                @foreach ($p['cols'] as $i => $col)
                                    <td class="py-3 px-3"><span class="skeleton h-3 {{ $skelWidths[$i] }}"></span></td>
                                @endforeach
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            <div id="logsPager-{{ $key }}" class="flex items-center justify-end gap-1.5 flex-wrap px-4 sm:px-5 py-3.5 border-t border-line"></div>
        </div>
    @endforeach
</div>

{{-- ══ Activity details modal ══
     The record column only has room for a table and an id, so everything the
     entry stored is read here. --}}
<div id="logsDetailsModal" class="hidden fixed inset-0 z-[90] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="logsDetailsTitle" class="w-full max-w-lg {{ $modalCard }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 id="logsDetailsTitle" class="text-[0.95rem] font-semibold text-slate-900">Activity details</h3>
                <p id="logsDetailsSubtitle" class="text-xs text-slate-500 mt-0.5 truncate"></p>
            </div>
            <button type="button" id="logsDetailsClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-4 h-4" /></button>
        </div>
        <div id="logsDetailsBody" class="px-5 py-4 overflow-y-auto min-h-0"></div>
        <div class="px-5 py-4 border-t border-line flex justify-end shrink-0">
            <button type="button" id="logsDetailsDone" class="{{ $btnGhost }}">Close</button>
        </div>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('logsRoot');
    if (!root) return;

    var $ = function (id) { return document.getElementById(id); };
    var KEYS = ['audit', 'treasury', 'access'];
    var PER_PAGE = 10;
    var TAB_ON = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors border-green-600 bg-green-600 text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    var TAB_OFF = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    var TR = 'border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors';
    var COLS = { audit: 4, treasury: 4, access: 3 };

    // state: 'loading' | 'ready' | 'error'
    var S = {};
    KEYS.forEach(function (k) { S[k] = { rows: [], q: '', from: '', to: '', sort: 'date_desc', page: 1, state: 'loading' }; });
    var token = 0, activeTab = 'audit', lastFocus = null;

    function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function human(v) {
        var t = String(v == null ? '' : v).replace(/_/g, ' ').trim();
        return t ? t.charAt(0).toUpperCase() + t.slice(1) : '';
    }

    // ── Cells ──
    function userName(u) {
        if (!u) return '';
        var parts = [u.firstname, u.middlename, u.lastname].filter(function (p) { return p != null && String(p).trim() !== ''; });
        return parts.length ? parts.join(' ').trim() : String(u.email || '');
    }
    // Administrators link to their audit trail instead of their profile, so a log
    // entry never becomes a way to read an admin's whole profile.
    function accountLink(user, label) {
        if (!user || user.user_id == null || typeof window.userProfileLink !== 'function') return '';
        var isAdmin = String(user.role || '').toLowerCase() === 'admin';
        return window.userProfileLink(user, user.role, label, '', isAdmin) || '';
    }
    function roleSuffix(role) {
        var key = String(role == null ? '' : role).trim().toLowerCase();
        return key ? ' <span class="text-[0.7rem] font-medium text-slate-400">(' + esc(human(key).replace(/\b[a-z]/g, function (c) { return c.toUpperCase(); })) + ')</span>' : '';
    }
    function actorCell(log) {
        var email = log.user_email ? String(log.user_email) : '';
        if (!email) return '<span class="text-slate-400">System</span>';
        return (accountLink({ user_id: log.user_id, email: email, role: log.user_role }, email) || esc(email)) + roleSuffix(log.user_role);
    }
    function hasDetails(log) {
        var d = log && log.details;
        return !!d && typeof d === 'object' && Object.keys(d).length > 0;
    }
    // An account record shows as the person it names; anything else keeps its
    // table and id, plus a button onto the full details of the action.
    function recordCell(log, key, withBtn) {
        var ru = log.record_user || null, name = userName(ru);
        if (ru && name) {
            return (accountLink(ru, name) || esc(name)) + roleSuffix(ru.role) + ' <span class="text-slate-400">#' + esc(ru.user_id) + '</span>';
        }
        if (!log.table_name && log.record_id == null) return '<span class="text-slate-400">–</span>';
        var cell = esc(human(log.table_name)) + (log.record_id != null ? ' <span class="text-slate-400">#' + esc(log.record_id) + '</span>' : '');
        if (withBtn && hasDetails(log)) {
            cell += ' <button type="button" data-log-k="' + key + '" data-log-i="' + log._i + '" class="ml-1 align-middle text-[0.72rem] font-semibold text-green-700 hover:text-green-800 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 rounded">See details</button>';
        }
        return cell;
    }

    // ── Filtering, sorting, paging (all in memory) ──
    function rangeInvalid(s) { return !!(s.from && s.to && s.from > s.to); }
    function isFiltered(s) { return !!(s.q.trim() || s.from || s.to); }
    function filtered(k) {
        var s = S[k], q = s.q.trim().toLowerCase();
        if (rangeInvalid(s)) return [];
        var out = s.rows.filter(function (r) {
            if (q && r._s.indexOf(q) === -1) return false;
            var day = String(r.created_at || '').slice(0, 10);
            if (s.from && day < s.from) return false;
            if (s.to && day > s.to) return false;
            return true;
        });
        var dir = s.sort === 'date_asc' ? 1 : -1;
        out.sort(function (a, b) {
            var x = String(a.created_at || ''), y = String(b.created_at || '');
            if (x < y) return -dir;
            if (x > y) return dir;
            return dir === 1 ? b._i - a._i : a._i - b._i;
        });
        return out;
    }
    function prepare(list) {
        return (list || []).map(function (log, i) {
            log._i = i;
            log._s = [log.user_email, log.user_role, log.action, String(log.action || '').replace(/_/g, ' '), log.table_name, log.record_id != null ? '#' + log.record_id : '', userName(log.record_user)]
                .join(' ').toLowerCase();
            return log;
        });
    }

    // ── Rendering ──
    function skeletonRows(k) {
        var w = ['w-28', 'w-36', 'w-24', 'w-20'], out = '';
        for (var r = 0; r < 8; r++) {
            out += '<tr class="border-b border-line">';
            for (var c = 0; c < COLS[k]; c++) out += '<td class="py-3 px-3"><span class="skeleton h-3 ' + w[c] + '"></span></td>';
            out += '</tr>';
        }
        return out;
    }
    function messageRow(k, title, hint, retry) {
        return '<tr><td colspan="' + COLS[k] + '" class="py-14 text-center"><div class="flex flex-col items-center justify-center gap-2 px-4">' +
            '<div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div>' +
            '<div class="text-sm font-semibold text-slate-700">' + esc(title) + '</div>' +
            '<div class="text-[0.78rem] text-slate-500 max-w-xs">' + esc(hint) + '</div>' +
            (retry ? '<button type="button" data-retry class="mt-2 inline-flex items-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700">Try again</button>' : '') +
            '</div></td></tr>';
    }
    function pageList(cur, total) {
        if (total <= 7) { var all = []; for (var p = 1; p <= total; p++) all.push(p); return all; }
        var start = Math.max(2, cur - 1), end = Math.min(total - 1, cur + 1);
        if (cur <= 3) { start = 2; end = 4; }
        if (cur >= total - 2) { start = total - 3; end = total - 1; }
        var out = [1]; if (start > 2) out.push('gap');
        for (var i = start; i <= end; i++) out.push(i);
        if (end < total - 1) out.push('gap');
        out.push(total); return out;
    }
    function pagerHtml(s, total, last) {
        var from = (s.page - 1) * PER_PAGE + 1, to = Math.min(s.page * PER_PAGE, total);
        var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors ';
        var on = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer';
        var off = base + 'border-slate-200 bg-white text-slate-300 cursor-default';
        var act = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]';
        var html = '<span class="text-[0.75rem] text-slate-500 mr-auto">Showing ' + from + '–' + to + ' of ' + total + (isFiltered(s) ? ' matching' : '') + ' entries</span>';
        if (last > 1) {
            html += '<button type="button" class="' + (s.page === 1 ? off : on) + '" data-pg="prev"' + (s.page === 1 ? ' disabled' : '') + '>‹ Prev</button>';
            pageList(s.page, last).forEach(function (p) {
                html += p === 'gap' ? '<span class="px-1 text-[0.72rem] text-slate-400 select-none">…</span>'
                    : '<button type="button" class="' + (p === s.page ? act : on) + '" data-pg="' + p + '"' + (p === s.page ? ' aria-current="page"' : '') + '>' + p + '</button>';
            });
            html += '<button type="button" class="' + (s.page === last ? off : on) + '" data-pg="next"' + (s.page === last ? ' disabled' : '') + '>Next ›</button>';
        }
        return html;
    }

    function render(k) {
        var s = S[k], body = $('logsBody-' + k), pager = $('logsPager-' + k), badge = $('logsCount-' + k);
        $('logsClearWrap-' + k).classList.toggle('hidden', !isFiltered(s));
        if (s.state === 'loading') { body.innerHTML = skeletonRows(k); pager.innerHTML = ''; return; }
        if (s.state === 'error') {
            body.innerHTML = messageRow(k, 'Could not load the logs', 'Check your connection and try again.', true);
            pager.innerHTML = ''; badge.classList.add('hidden'); return;
        }
        badge.textContent = s.rows.length; badge.classList.remove('hidden');

        var list = filtered(k), total = list.length, last = Math.max(1, Math.ceil(total / PER_PAGE));
        s.page = Math.min(Math.max(1, s.page), last);
        if (!s.rows.length) {
            var emptyTitle = k === 'audit' ? 'No activity recorded yet'
                : k === 'treasury' ? 'No treasury corrections recorded yet'
                : 'No record access recorded yet';
            var emptyHint = k === 'treasury'
                ? 'Overrides and invalidations made by an administrator will show up here.'
                : 'New entries will show up here as people use the system.';
            body.innerHTML = messageRow(k, emptyTitle, emptyHint);
            pager.innerHTML = ''; return;
        }
        if (!total) {
            body.innerHTML = messageRow(k, rangeInvalid(s) ? 'The From date is after the To date' : 'No entries match your filters',
                rangeInvalid(s) ? 'Change one of the dates to see results.' : 'Try a different search or widen the date range.');
            pager.innerHTML = ''; return;
        }
        var start = (s.page - 1) * PER_PAGE;
        body.innerHTML = list.slice(start, start + PER_PAGE).map(function (log) {
            var td = function (cls, html) { return '<td class="py-3 px-3 ' + cls + '">' + html + '</td>'; };
            return '<tr class="' + TR + '">' +
                td('text-[0.78rem] text-slate-500 whitespace-nowrap', esc(log.created_at || '–')) +
                td('text-[0.8rem] text-slate-800', actorCell(log)) +
                (k !== 'access' ? td('text-[0.8rem] text-slate-700', esc(human(log.action) || 'Action')) : '') +
                td('text-[0.78rem] text-slate-600 whitespace-nowrap', recordCell(log, k, true)) +
                '</tr>';
        }).join('');
        pager.innerHTML = pagerHtml(s, total, last);
    }

    // ── Tabs ──
    function setTab(key, remember) {
        if (KEYS.indexOf(key) === -1) key = 'audit';
        activeTab = key;
        KEYS.forEach(function (k) {
            var on = k === key, t = $('logsTab-' + k);
            t.className = on ? TAB_ON : TAB_OFF + '';
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.setAttribute('tabindex', on ? '0' : '-1');
            var count = $('logsCount-' + k);
            if (count) count.className = 'ml-1.5 align-middle rounded-full px-2 py-0.5 text-[0.68rem] font-semibold tabular-nums ' + (on ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600') + (count.textContent ? '' : ' hidden');
            $('logsPanel-' + k).classList.toggle('hidden', !on);
        });
        if (remember) { try { localStorage.setItem('admin_logs_tab', key); } catch (e) {} }
    }
    $('logsTabs').onclick = function (e) { var b = e.target.closest('[data-tab]'); if (b) setTab(b.getAttribute('data-tab'), true); };
    $('logsTabs').onkeydown = function (e) {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        var next = KEYS[(KEYS.indexOf(activeTab) + (e.key === 'ArrowRight' ? 1 : KEYS.length - 1)) % KEYS.length];
        setTab(next, true); $('logsTab-' + next).focus(); e.preventDefault();
    };

    // ── Filters ──
    KEYS.forEach(function (k) {
        var s = S[k];
        $('logsSearch-' + k).oninput = function () { s.q = this.value; s.page = 1; render(k); };
        $('logsFrom-' + k).onchange = function () { s.from = this.value; s.page = 1; render(k); };
        $('logsTo-' + k).onchange = function () { s.to = this.value; s.page = 1; render(k); };
        $('logsSort-' + k).onchange = function () { s.sort = this.value; s.page = 1; render(k); };
    });

    // One delegated handler on the card (a property, so re-showing the cached
    // shell can never stack handlers): paging, retry, refresh, clear, details.
    root.onclick = function (e) {
        var t = e.target;
        if (!t.closest) return;
        var pg = t.closest('[data-pg]');
        if (pg && !pg.disabled) {
            var k = activeTab, s = S[k], v = pg.getAttribute('data-pg');
            s.page = v === 'prev' ? s.page - 1 : v === 'next' ? s.page + 1 : parseInt(v, 10) || 1;
            render(k); return;
        }
        if (t.closest('[data-retry]') || t.closest('[data-refresh]')) { load(); return; }
        var clr = t.closest('[data-clear]');
        if (clr) {
            var key = clr.getAttribute('data-clear'), st = S[key];
            st.q = ''; st.from = ''; st.to = ''; st.page = 1;
            $('logsSearch-' + key).value = ''; $('logsFrom-' + key).value = ''; $('logsTo-' + key).value = '';
            render(key); return;
        }
        var d = t.closest('[data-log-i]');
        if (d) {
            var log = S[d.getAttribute('data-log-k')].rows[parseInt(d.getAttribute('data-log-i'), 10)];
            if (log) openDetails(log);
        }
    };

    // ── Loading ──
    function load() {
        var mine = ++token;
        KEYS.forEach(function (k) { S[k].state = 'loading'; render(k); });
        Array.prototype.forEach.call(root.querySelectorAll('[data-refresh] svg'), function (i) { i.classList.add('animate-spin'); });
        var fail = function () { KEYS.forEach(function (k) { S[k].state = 'error'; render(k); }); };

        if (typeof window.fetchDashboardData !== 'function') { fail(); return; }
        window.fetchDashboardData('logs').then(function (body) {
            if (mine !== token) return;
            if (!body || !body.ok || !body.data) { fail(); return; }
            S.audit.rows = prepare(body.data.recentAuditLogs);
            S.treasury.rows = prepare(body.data.recentTreasuryLogs);
            S.access.rows = prepare(body.data.recentAccessLogs);
            KEYS.forEach(function (k) { S[k].state = 'ready'; render(k); });
        }).catch(function () { if (mine === token) fail(); })
          .finally(function () {
              if (mine === token) Array.prototype.forEach.call(root.querySelectorAll('[data-refresh] svg'), function (i) { i.classList.remove('animate-spin'); });
          });
    }

    // ══ Details modal ══
    var modal = $('logsDetailsModal'), mBody = $('logsDetailsBody');
    function detailText(v) {
        if (v == null) return '';
        if (Array.isArray(v)) return v.map(detailText).filter(Boolean).join(', ');
        if (typeof v === 'boolean') return v ? 'Yes' : 'No';
        if (typeof v === 'object') return JSON.stringify(v);
        return String(v);
    }
    function row(label, html) {
        return '<div class="flex items-start justify-between gap-4 px-4 py-2.5"><span class="shrink-0 text-xs text-slate-500">' + esc(label) +
            '</span><span class="min-w-0 text-right text-[0.82rem] font-semibold text-slate-900 break-words">' + html + '</span></div>';
    }
    function openDetails(log) {
        lastFocus = document.activeElement;
        $('logsDetailsSubtitle').textContent = human(log.action) || 'Activity';
        var html = row('When', esc(log.created_at || '–')) + row('User', actorCell(log)) + row('Record', recordCell(log, '', false));
        var d = (log.details && typeof log.details === 'object') ? log.details : {};
        Object.keys(d).forEach(function (key) {
            var v = d[key];
            // An address the endpoint resolved to an account opens that profile.
            if (key === 'email' && typeof v === 'string' && log.details_user) {
                html += row(human(key), accountLink(log.details_user, v) || esc(v)); return;
            }
            html += row(human(key), esc(detailText(v)) || '<span class="text-slate-400">–</span>');
        });
        mBody.innerHTML = '<div class="rounded-xl border border-slate-200 divide-y divide-line">' + html + '</div>' +
            (Object.keys(d).length ? '' : '<p class="mt-3 text-[0.78rem] text-slate-400">This entry stored no extra details.</p>');
        modal.classList.remove('hidden'); modal.classList.add('flex');
        $('logsDetailsClose').focus();
    }
    function closeDetails(restore) {
        modal.classList.add('hidden'); modal.classList.remove('flex');
        if (restore !== false && lastFocus && lastFocus.focus) lastFocus.focus();
    }
    $('logsDetailsClose').onclick = function () { closeDetails(); };
    $('logsDetailsDone').onclick = function () { closeDetails(); };
    modal.onclick = function (e) {
        if (e.target === modal) { closeDetails(); return; }
        // A name inside the panel opens a profile over this page, so the panel
        // steps aside (without stealing focus back) instead of staying on top.
        if (e.target.closest && e.target.closest('[data-up-open-user]')) closeDetails(false);
    };
    modal.onkeydown = function (e) {
        if (e.key === 'Escape') { e.preventDefault(); closeDetails(); return; }
        if (e.key !== 'Tab') return;
        var f = Array.prototype.filter.call(modal.querySelectorAll('button, a[href], input, select'), function (el) { return !el.disabled && el.offsetParent !== null; });
        if (!f.length) return;
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    };

    // ── Start ──
    var initial = 'audit';
    try { if (localStorage.getItem('admin_logs_tab') === 'access') initial = 'access'; } catch (e) {}
    setTab(initial, false);
    load();
})();
</script>