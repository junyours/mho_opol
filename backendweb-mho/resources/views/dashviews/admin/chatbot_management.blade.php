@php
    // Same tokens as the other redesigned admin pages. Title, breadcrumb and
    // subtitle come from the admin shell, so no h1 here.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnRedSoft = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-red-300 bg-red-50 text-[0.8rem] font-semibold text-red-700 whitespace-nowrap transition-colors hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $btnRed     = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-red-600 text-[0.8rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $textarea   = 'w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none resize-none';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $hint       = 'mt-1 text-[0.72rem] text-slate-500';
    $kpiChip    = 'w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
@endphp

<div class="space-y-5" id="cbRoot">

    {{-- ── Toolbar ── --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="w-full sm:max-w-sm">
            <label for="cbSearch" class="{{ $label }}">Find a button</label>
            <input id="cbSearch" type="search" autocomplete="off" class="{{ $field }}" placeholder="Search by button text or reply">
        </div>
        <button type="button" data-act="add-root" class="{{ $btnPrimary }}">
            <x-lucide-plus class="w-[15px] h-[15px]" />
            Add top-level button
        </button>
    </div>

    {{-- ── How it works (one sentence, always visible) ── --}}
    <div class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[0.8rem] text-slate-600">
        <x-lucide-info class="w-4 h-4 shrink-0 mt-0.5 text-slate-400" />
        <p>Patients start with the buttons marked <span class="font-semibold text-slate-800">First screen</span>. Tapping a button shows its reply, plus any buttons you add under it. Select a button on the left to see it as a patient would and to edit it.</p>
    </div>

    <div id="cbError" class="hidden items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3" role="alert">
        <p class="text-[0.8rem] text-red-700" id="cbErrorText">We could not load the chatbot buttons.</p>
        <button type="button" data-act="retry" class="inline-flex items-center h-8 px-3 rounded-lg bg-red-600 text-[0.75rem] font-semibold text-white hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40">Try again</button>
    </div>
    <div id="cbWarn" class="hidden items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[0.8rem] text-amber-800" role="status">
        <x-lucide-alert-triangle class="w-4 h-4 shrink-0 mt-0.5 text-amber-500" />
        <p>No button is set to appear on the first screen yet. Edit a top-level button and turn on “Show on the first screen”.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] items-start">

        {{-- ── Left: menu structure ── --}}
        <div class="{{ $cardBase }} p-5 min-w-0">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="{{ $kpiChip }}"><x-lucide-git-branch class="w-[18px] h-[18px]" /></span>
                    <div class="min-w-0">
                        <h2 class="text-[0.95rem] font-semibold text-slate-900">Chat menu</h2>
                        <p class="text-xs text-slate-500" id="cbCount">Loading…</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0 pt-1">
                    <button type="button" data-act="expand-all" class="text-[0.75rem] font-semibold text-green-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 rounded">Expand all</button>
                    <button type="button" data-act="collapse-all" class="text-[0.75rem] font-semibold text-green-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 rounded">Collapse all</button>
                </div>
            </div>
            <div id="cbTree" class="mt-4 space-y-0.5 min-h-[200px]" aria-label="Chatbot buttons">
                @for ($i = 0; $i < 6; $i++)<div class="skeleton h-9 rounded-lg mb-1"></div>@endfor
            </div>
        </div>

        {{-- ── Right: selected button, shown the way a patient sees it ── --}}
        <div class="{{ $cardBase }} p-5 min-w-0 lg:sticky lg:top-4" id="cbDetail" aria-live="polite">
            <div class="skeleton h-6 w-40 mb-4"></div>
            <div class="skeleton h-40 w-full rounded-xl"></div>
        </div>
    </div>
</div>

{{-- ══ Add / edit modal ══ --}}
<div id="cbFormModal" class="hidden fixed inset-0 z-[90] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="cbFormTitle" class="w-full max-w-lg {{ $modalCard }} overflow-hidden flex flex-col max-h-[92vh]">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 id="cbFormTitle" class="text-[0.95rem] font-semibold text-slate-900">Add button</h3>
                <p id="cbFormSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" id="cbFormClose" aria-label="Close" class="{{ $closeBtn }}"><x-lucide-x class="w-4 h-4" /></button>
        </div>
        <form id="cbForm" class="flex flex-col min-h-0" novalidate>
            <div class="px-5 py-4 overflow-y-auto min-h-0 space-y-4">
                <div id="cbFormError" class="hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700" role="alert"></div>
                <div>
                    <label for="cbFButton" class="{{ $label }}">Button text</label>
                    <input id="cbFButton" type="text" class="{{ $field }}" placeholder="e.g. Clinic hours" autocomplete="off">
                    <p class="{{ $hint }}">This is the label patients tap.</p>
                </div>
                <div>
                    <label for="cbFReply" class="{{ $label }}">Reply from the bot</label>
                    <textarea id="cbFReply" rows="5" class="{{ $textarea }}" placeholder="e.g. We are open Monday to Friday, 8:00 AM to 5:00 PM."></textarea>
                    <p class="{{ $hint }}">Patients see this message after they tap the button.</p>
                </div>
                <div>
                    <label for="cbFParent" class="{{ $label }}">Where should this button appear?</label>
                    <select id="cbFParent" class="{{ $field }}"></select>
                </div>
                <label id="cbFStartWrap" class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 cursor-pointer">
                    <input id="cbFStart" type="checkbox" class="mt-0.5 rounded border-slate-300 text-green-600 focus:ring-green-500">
                    <span>
                        <span class="block text-[0.8rem] font-semibold text-slate-800">Show on the first screen</span>
                        <span class="block text-[0.72rem] text-slate-500">Patients see this button as soon as the chat opens.</span>
                    </span>
                </label>
            </div>
            <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
                <button type="button" id="cbFormCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="submit" id="cbFormSave" class="{{ $btnPrimary }}">
                    <span id="cbFormSpin" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    <span id="cbFormSaveLabel">Save button</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══ Delete confirmation ══ --}}
<div id="cbConfirmModal" class="hidden fixed inset-0 z-[96] bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4">
    <div role="alertdialog" aria-modal="true" aria-labelledby="cbConfirmTitle" aria-describedby="cbConfirmMsg" class="w-full max-w-md {{ $modalCard }} overflow-hidden">
        <div class="px-5 py-4 border-b border-line">
            <h3 id="cbConfirmTitle" class="text-[0.95rem] font-semibold text-slate-900">Delete this button?</h3>
        </div>
        <div class="px-5 py-4">
            <p id="cbConfirmMsg" class="text-sm text-slate-600 leading-relaxed"></p>
        </div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2">
            <button type="button" id="cbConfirmCancel" class="{{ $btnGhost }}">Keep it</button>
            <button type="button" id="cbConfirmOk" class="{{ $btnRed }}">Delete</button>
        </div>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('cbRoot');
    if (!root) return;

    var API = "{{ url('/api/chatbot/options') }}";
    var T = @json(['primary' => $btnPrimary, 'ghost' => $btnGhost, 'redSoft' => $btnRedSoft]);
    var $ = function (id) { return document.getElementById(id); };
    var S = { items: [], state: 'loading', sel: null, q: '', closed: {}, busy: false };
    var token = 0;

    function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function toast(msg, type) { if (typeof showToast === 'function') showToast(msg, type || 'success'); }
    function svg(path, cls) { return '<svg class="' + (cls || 'w-4 h-4') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + path + '</svg>'; }
    var ICON = {
        chev: '<path d="m9 18 6-6-6-6"/>', up: '<path d="m18 15-6-6-6 6"/>', down: '<path d="m6 9 6 6 6-6"/>',
        plus: '<path d="M5 12h14"/><path d="M12 5v14"/>', edit: '<path d="M21.2 5.6a2.1 2.1 0 0 0-3-3L3 17.8V21h3.2z"/>',
        trash: '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        bot: '<path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>'
    };

    // ── Data helpers (everything is derived from the flat list) ──
    function normalize(o) {
        return {
            id: Number(o.id), parent_id: o.parent_id ? Number(o.parent_id) : null,
            button_text: String(o.button_text || ''), response_text: String(o.response_text || ''),
            is_starting_option: !!o.is_starting_option, sort_order: Number(o.sort_order) || 0
        };
    }
    function flatten(tree, out) {
        (tree || []).forEach(function (n) { out.push(n); flatten(n.children, out); });
        return out;
    }
    function byId(id) { for (var i = 0; i < S.items.length; i++) if (S.items[i].id === Number(id)) return S.items[i]; return null; }
    function kids(pid) {
        return S.items.filter(function (o) { return (o.parent_id || null) === (pid || null); })
            .sort(function (a, b) { return a.sort_order - b.sort_order || a.id - b.id; });
    }
    function descendants(id) {
        var out = [];
        kids(id).forEach(function (k) { out.push(k); out = out.concat(descendants(k.id)); });
        return out;
    }
    function pathOf(id) {
        var out = [], o = byId(id), guard = 0;
        while (o && guard++ < 50) { out.unshift(o); o = o.parent_id ? byId(o.parent_id) : null; }
        return out;
    }
    function matches(o, q) {
        if ((o.button_text + ' ' + o.response_text).toLowerCase().indexOf(q) > -1) return true;
        return kids(o.id).some(function (k) { return matches(k, q); });
    }

    // ── Left: menu tree ──
    function treeHtml(list, depth, q) {
        return list.map(function (o) {
            if (q && !matches(o, q)) return '';
            var ch = kids(o.id), has = ch.length > 0, open = q ? true : !S.closed[o.id], sel = o.id === S.sel;
            var badge = '';
            if (!o.parent_id) badge = o.is_starting_option
                ? '<span class="shrink-0 rounded-full bg-green-100 px-2 py-0.5 text-[0.65rem] font-semibold text-green-700">First screen</span>'
                : '<span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[0.65rem] font-semibold text-amber-700">Not on first screen</span>';
            if (has) badge += '<span class="shrink-0 text-[0.7rem] tabular-nums text-slate-400">' + ch.length + '</span>';
            var html = '<div class="flex items-center gap-1" style="padding-left:' + (depth * 18) + 'px">' +
                (has ? '<button type="button" data-toggle="' + o.id + '" aria-expanded="' + open + '" aria-label="' + (open ? 'Collapse ' : 'Expand ') + esc(o.button_text) + '" class="w-7 h-7 shrink-0 rounded-md flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' +
                    svg(ICON.chev, 'w-4 h-4 transition-transform ' + (open ? 'rotate-90' : '')) + '</button>' : '<span class="w-7 shrink-0"></span>') +
                '<button type="button" data-select="' + o.id + '"' + (sel ? ' aria-current="true"' : '') + ' class="flex-1 min-w-0 flex items-center justify-between gap-2 h-9 rounded-lg px-2.5 text-left text-[0.8rem] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 ' +
                    (sel ? 'bg-green-50 text-green-800 font-semibold ring-1 ring-green-200' : 'text-slate-700 hover:bg-slate-50') + '">' +
                    '<span class="truncate">' + esc(o.button_text || '(no text)') + '</span><span class="flex items-center gap-2">' + badge + '</span></button></div>';
            if (has && open) html += treeHtml(ch, depth + 1, q);
            return html;
        }).join('');
    }
    function renderTree() {
        var el = $('cbTree'), q = S.q.trim().toLowerCase();
        if (S.state === 'loading') return;
        if (S.state === 'error') { el.innerHTML = '<p class="py-10 text-center text-[0.8rem] text-slate-500">Could not load the buttons.</p>'; return; }
        $('cbCount').textContent = S.items.length ? S.items.length + (S.items.length === 1 ? ' button' : ' buttons') : 'No buttons yet';
        if (!S.items.length) {
            el.innerHTML = '<div class="py-10 text-center"><p class="text-sm font-semibold text-slate-700">No buttons yet</p><p class="mt-1 text-[0.78rem] text-slate-500">Add your first button to start building the chat.</p></div>';
            return;
        }
        var html = treeHtml(kids(null), 0, q);
        el.innerHTML = html || '<p class="py-10 text-center text-[0.8rem] text-slate-500">No buttons match “' + esc(S.q.trim()) + '”.</p>';
    }

    // ── Right: the selected button, as a patient sees it ──
    function renderDetail() {
        var el = $('cbDetail');
        if (S.state === 'loading') return;
        if (S.state === 'error') { el.innerHTML = '<p class="py-10 text-center text-[0.8rem] text-slate-500">Could not load the buttons.</p>'; return; }
        var o = byId(S.sel);
        if (!o) {
            el.innerHTML = '<div class="py-12 text-center"><div class="mx-auto w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand">' + svg(ICON.bot, 'w-5 h-5') + '</div>' +
                '<p class="mt-3 text-sm font-semibold text-slate-700">' + (S.items.length ? 'Select a button' : 'Build your first chat button') + '</p>' +
                '<p class="mt-1 text-[0.78rem] text-slate-500 max-w-xs mx-auto">' + (S.items.length ? 'Pick one from the menu to see what patients see.' : 'Top-level buttons are what patients see when the chat opens.') + '</p>' +
                (S.items.length ? '' : '<button type="button" data-act="add-root" class="' + T.primary + ' mt-4">' + svg(ICON.plus, 'w-[15px] h-[15px]') + 'Add top-level button</button>') + '</div>';
            return;
        }
        var path = pathOf(o.id), ch = kids(o.id), sibs = kids(o.parent_id), pos = sibs.indexOf(o), parent = o.parent_id ? byId(o.parent_id) : null;

        var crumbs = path.slice(0, -1).map(function (p) {
            return '<button type="button" data-select="' + p.id + '" class="hover:text-green-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 rounded">' + esc(p.button_text) + '</button><span class="text-slate-300 mx-1">/</span>';
        }).join('');

        var chips = ch.length ? ch.map(function (c) {
            return '<button type="button" data-select="' + c.id + '" class="rounded-full border border-green-300 bg-white px-3.5 py-1.5 text-[0.78rem] font-semibold text-green-700 hover:bg-green-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' + esc(c.button_text) + '</button>';
        }).join('') : '';

        var reply = o.response_text.trim()
            ? '<span class="whitespace-pre-line">' + esc(o.response_text) + '</span>'
            : '<span class="italic text-slate-400">No reply written yet. Edit this button to add one.</span>';

        var move = function (dir, icon, text, disabled) {
            return '<button type="button" data-act="' + dir + '" aria-label="' + text + '" ' + (disabled || S.busy ? 'disabled ' : '') +
                'class="w-8 h-8 rounded-lg border border-slate-200 bg-white flex items-center justify-center text-slate-500 hover:border-green-300 hover:bg-green-50 hover:text-green-700 disabled:opacity-40 disabled:hover:bg-white disabled:hover:border-slate-200 disabled:hover:text-slate-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' + svg(icon, 'w-4 h-4') + '</button>';
        };
        var row = function (label, html) {
            return '<div class="flex items-center justify-between gap-4 px-4 py-2.5"><span class="shrink-0 text-xs text-slate-500">' + label + '</span><span class="min-w-0 text-right text-[0.82rem] font-semibold text-slate-900">' + html + '</span></div>';
        };

        el.innerHTML =
            '<div class="text-[0.75rem] text-slate-500 min-w-0 truncate">' + (crumbs || 'Top level') + '</div>' +
            '<h2 class="mt-1 text-[1.05rem] font-semibold text-slate-900 break-words">' + esc(o.button_text || '(no text)') + '</h2>' +
            '<div class="mt-3 flex flex-wrap items-center gap-2">' +
                '<button type="button" data-act="add-child" class="' + T.primary + '">' + svg(ICON.plus, 'w-[15px] h-[15px]') + 'Add a button under this</button>' +
                '<button type="button" data-act="edit" class="' + T.ghost + '">' + svg(ICON.edit, 'w-[15px] h-[15px]') + 'Edit</button>' +
                '<button type="button" data-act="delete" class="' + T.redSoft + '"' + (S.busy ? ' disabled' : '') + '>' + svg(ICON.trash, 'w-[15px] h-[15px]') + 'Delete</button>' +
            '</div>' +

            '<h3 class="mt-5 text-[0.82rem] font-semibold text-slate-900">What patients see</h3>' +
            '<p class="text-xs text-slate-500">Tap a button below to follow the conversation.</p>' +
            '<div class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">' +
                '<div class="flex justify-end"><div class="max-w-[85%] rounded-2xl rounded-br-md bg-green-600 px-3.5 py-2 text-[0.8rem] font-medium text-white break-words">' + esc(o.button_text) + '</div></div>' +
                '<div class="flex items-start gap-2"><span class="w-7 h-7 shrink-0 rounded-full bg-brand-soft text-brand flex items-center justify-center">' + svg(ICON.bot, 'w-4 h-4') + '</span>' +
                    '<div class="max-w-[85%] rounded-2xl rounded-tl-md border border-slate-200 bg-white px-3.5 py-2.5 text-[0.82rem] leading-relaxed text-slate-800 break-words">' + reply + '</div></div>' +
                (chips ? '<div class="flex flex-wrap gap-2 pl-9">' + chips + '</div>'
                       : '<p class="pl-9 text-[0.75rem] text-slate-500">No buttons under this reply, so the conversation ends here.</p>') +
            '</div>' +

            '<h3 class="mt-5 text-[0.82rem] font-semibold text-slate-900">Settings</h3>' +
            '<div class="mt-2 rounded-xl border border-slate-200 divide-y divide-line">' +
                row('Appears', parent ? 'Under “' + esc(parent.button_text) + '”' : (o.is_starting_option ? 'On the first screen' : '<span class="text-amber-700">Top level, not on first screen</span>')) +
                row('Order', '<span class="inline-flex items-center gap-2">' + (sibs.length > 1 ? 'No. ' + (pos + 1) + ' of ' + sibs.length : 'Only button here') +
                    (sibs.length > 1 ? move('up', ICON.up, 'Move up', pos === 0) + move('down', ICON.down, 'Move down', pos === sibs.length - 1) : '') + '</span>') +
                row('Buttons under it', String(ch.length)) +
            '</div>';
    }

    function render() {
        renderTree(); renderDetail();
        var warn = $('cbWarn'), show = S.state === 'ready' && S.items.length && !S.items.some(function (o) { return !o.parent_id && o.is_starting_option; });
        warn.classList.toggle('hidden', !show); warn.classList.toggle('flex', !!show);
    }

    // ── Loading ──
    function setError(on, text) {
        var b = $('cbError');
        b.classList.toggle('hidden', !on); b.classList.toggle('flex', !!on);
        if (text) $('cbErrorText').textContent = text;
    }
    function load(opts) {
        opts = opts || {};
        var mine = ++token, before = {};
        S.items.forEach(function (o) { before[o.id] = true; });
        if (!S.items.length) S.state = 'loading';
        setError(false);
        return apiFetch(API, { method: 'GET' })
            .then(function (r) { return r.json().catch(function () { return null; }).then(function (d) { return { ok: r.ok, data: d }; }); })
            .then(function (res) {
                if (mine !== token) return;
                if (!res.ok || !res.data) throw new Error('load');
                var flat = Array.isArray(res.data.flat) && res.data.flat.length ? res.data.flat : flatten(res.data.tree, []);
                S.items = flat.map(normalize);
                S.state = 'ready';
                var added = S.items.filter(function (o) { return !before[o.id]; });
                if (opts.select != null && byId(opts.select)) S.sel = Number(opts.select);
                else if (opts.selectNew && added.length) S.sel = added[added.length - 1].id;
                else if (!byId(S.sel)) S.sel = (kids(null)[0] || {}).id || null;
            })
            .catch(function () {
                if (mine !== token) return;
                S.state = S.items.length ? 'ready' : 'error';
                setError(true, 'We could not load the chatbot buttons. Check your connection and try again.');
            })
            .finally(function () { if (mine === token) { S.busy = false; render(); } });
    }
    function errMsg(data, fallback) {
        if (data && data.message) return String(data.message);
        if (data && data.errors) { var k = Object.keys(data.errors)[0]; if (k && data.errors[k] && data.errors[k][0]) return String(data.errors[k][0]); }
        return fallback;
    }
    function save(o, patch) {
        var b = { parent_id: o.parent_id, button_text: o.button_text, response_text: o.response_text, is_starting_option: o.is_starting_option, sort_order: o.sort_order };
        Object.keys(patch).forEach(function (k) { b[k] = patch[k]; });
        return apiFetch(API + '/' + encodeURIComponent(o.id), { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(b) });
    }

    // ── Modals (focus moves in, is trapped, and returns on close) ──
    function wireModal(el, onClose) {
        el.onclick = function (e) { if (e.target === el) onClose(); };
        el.onkeydown = function (e) {
            if (e.key === 'Escape') { e.preventDefault(); onClose(); return; }
            if (e.key !== 'Tab') return;
            var f = Array.prototype.filter.call(el.querySelectorAll('button, input, select, textarea'), function (x) { return !x.disabled && x.offsetParent !== null; });
            if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        };
    }
    function showModal(el, focusEl) { el._last = document.activeElement; el.classList.remove('hidden'); el.classList.add('flex'); if (focusEl) focusEl.focus(); }
    function hideModal(el) { el.classList.add('hidden'); el.classList.remove('flex'); if (el._last && el._last.focus && document.body.contains(el._last)) el._last.focus(); }

    // ── Add / edit form ──
    var form = { mode: 'create', id: null };
    var fModal = $('cbFormModal');
    function parentOptions(excludeId) {
        var skip = {};
        if (excludeId) { skip[excludeId] = true; descendants(excludeId).forEach(function (d) { skip[d.id] = true; }); }
        var out = [];
        (function walk(pid) {
            kids(pid).forEach(function (o) {
                if (!skip[o.id]) { out.push({ id: o.id, label: pathOf(o.id).map(function (p) { return p.button_text; }).join(' › ') }); walk(o.id); }
            });
        })(null);
        return out;
    }
    function syncStartWrap() { $('cbFStartWrap').classList.toggle('hidden', $('cbFParent').value !== ''); }
    function formError(msg, field) {
        var b = $('cbFormError');
        b.textContent = msg || ''; b.classList.toggle('hidden', !msg);
        ['cbFButton', 'cbFReply'].forEach(function (id) { $(id).removeAttribute('aria-invalid'); });
        if (msg && field) { field.setAttribute('aria-invalid', 'true'); field.focus(); }
    }
    function formBusy(on) {
        $('cbFormSave').disabled = on; $('cbFormSpin').classList.toggle('hidden', !on);
        $('cbFormSaveLabel').textContent = on ? 'Saving…' : 'Save button';
    }
    function openForm(mode, id, parentId) {
        form.mode = mode; form.id = id || null;
        var o = id ? byId(id) : null, parent = parentId ? byId(parentId) : null;
        $('cbFormTitle').textContent = mode === 'edit' ? 'Edit button' : (parent ? 'Add a button under “' + parent.button_text + '”' : 'Add a top-level button');
        $('cbFormSubtitle').textContent = mode === 'edit' ? 'Changes apply as soon as you save.' : (parent ? 'Patients see it after they tap “' + parent.button_text + '”.' : 'Patients see it when the chat opens, if you turn on “Show on the first screen”.');
        var sel = $('cbFParent');
        sel.innerHTML = '<option value="">First screen (top level)</option>' + parentOptions(mode === 'edit' ? id : null).map(function (p) { return '<option value="' + p.id + '">Under: ' + esc(p.label) + '</option>'; }).join('');
        sel.value = mode === 'edit' ? (o.parent_id ? String(o.parent_id) : '') : (parentId ? String(parentId) : '');
        $('cbFButton').value = o ? o.button_text : '';
        $('cbFReply').value = o ? o.response_text : '';
        $('cbFStart').checked = o ? o.is_starting_option : !parentId;
        syncStartWrap(); formError(''); formBusy(false);
        showModal(fModal, $('cbFButton'));
    }
    function closeForm() { hideModal(fModal); }
    wireModal(fModal, closeForm);
    $('cbFormClose').onclick = closeForm;
    $('cbFormCancel').onclick = closeForm;
    $('cbFParent').onchange = syncStartWrap;

    $('cbForm').onsubmit = function (e) {
        e.preventDefault();
        if ($('cbFormSave').disabled) return;
        var text = $('cbFButton').value.trim(), reply = $('cbFReply').value.trim();
        if (!text) { formError('Enter the button text patients will tap.', $('cbFButton')); return; }
        if (!reply) { formError('Write the reply patients should get.', $('cbFReply')); return; }
        formError('');
        var pid = $('cbFParent').value ? parseInt($('cbFParent').value, 10) : null;
        var current = form.id ? byId(form.id) : null;
        var order = (current && (current.parent_id || null) === pid) ? current.sort_order
            : kids(pid).reduce(function (m, s) { return Math.max(m, s.sort_order + 1); }, 0);
        var body = { parent_id: pid, button_text: text, response_text: reply, is_starting_option: pid ? false : $('cbFStart').checked, sort_order: order };

        formBusy(true);
        apiFetch(form.mode === 'edit' ? API + '/' + encodeURIComponent(form.id) : API, {
            method: form.mode === 'edit' ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body)
        }).then(function (r) { return r.json().catch(function () { return null; }).then(function (d) { return { ok: r.ok, data: d }; }); })
          .then(function (res) {
              formBusy(false);
              if (!res.ok) { formError(errMsg(res.data, 'We could not save this button. Please try again.')); return; }
              var wasEdit = form.mode === 'edit', editedId = form.id;
              if (pid) S.closed[pid] = false;
              closeForm();
              toast(wasEdit ? 'Button updated.' : 'Button added.');
              load(wasEdit ? { select: editedId } : { selectNew: true });
          })
          .catch(function () { formBusy(false); formError('Network problem while saving. Check your connection and try again.'); });
    };

    // ── Delete ──
    var cModal = $('cbConfirmModal'), cResolve = null, cTimer = null;
    function settleConfirm(v) {
        if (cTimer) { clearInterval(cTimer); cTimer = null; }
        hideModal(cModal);
        if (cResolve) { var r = cResolve; cResolve = null; r(v); }
    }
    function confirmDelete(message, seconds) {
        return new Promise(function (resolve) {
            cResolve = resolve;
            $('cbConfirmMsg').textContent = message;
            var ok = $('cbConfirmOk'), left = seconds;
            ok.disabled = left > 0; ok.textContent = left > 0 ? 'Delete (' + left + 's)' : 'Delete';
            if (left > 0) cTimer = setInterval(function () {
                left -= 1;
                if (left <= 0) { clearInterval(cTimer); cTimer = null; ok.disabled = false; ok.textContent = 'Delete'; }
                else ok.textContent = 'Delete (' + left + 's)';
            }, 1000);
            showModal(cModal, $('cbConfirmCancel'));
        });
    }
    wireModal(cModal, function () { settleConfirm(false); });
    $('cbConfirmCancel').onclick = function () { settleConfirm(false); };
    $('cbConfirmOk').onclick = function () { if (!this.disabled) settleConfirm(true); };

    function deleteSelected() {
        var o = byId(S.sel); if (!o) return;
        var n = descendants(o.id).length;
        var msg = n ? '“' + o.button_text + '” and the ' + n + (n === 1 ? ' button' : ' buttons') + ' under it will be permanently deleted. Patients will no longer see them.'
                     : '“' + o.button_text + '” will be permanently deleted. Patients will no longer see it.';
        confirmDelete(msg, n ? 3 : 0).then(function (yes) {
            if (!yes) return;
            S.busy = true; render();
            apiFetch(API + '/' + encodeURIComponent(o.id), { method: 'DELETE' })
                .then(function (r) {
                    if (!r.ok) { S.busy = false; render(); toast('We could not delete this button.', 'error'); return; }
                    toast('Button deleted.');
                    load({ select: o.parent_id || null });
                })
                .catch(function () { S.busy = false; render(); toast('Network problem while deleting. Try again.', 'error'); });
        });
    }

    // ── Reordering (replaces typing a "display order" number) ──
    function moveSelected(dir) {
        var o = byId(S.sel); if (!o || S.busy) return;
        var sibs = kids(o.parent_id), i = sibs.indexOf(o), j = i + dir;
        if (j < 0 || j >= sibs.length) return;
        sibs.splice(i, 1); sibs.splice(j, 0, o);
        var jobs = [];
        sibs.forEach(function (s, idx) { if (s.sort_order !== idx) { s.sort_order = idx; jobs.push(save(s, {})); } });
        S.busy = true; render();
        Promise.all(jobs).then(function (rs) {
            if (rs.some(function (r) { return !r.ok; })) toast('We could not change the order.', 'error');
        }).catch(function () { toast('Network problem while changing the order.', 'error'); })
          .then(function () { load({ select: o.id }); });
    }

    // ── Events: one delegated handler on the card (a property, so re-showing the
    //    cached shell can never stack handlers) ──
    root.onclick = function (e) {
        var t = e.target; if (!t.closest) return;
        var sel = t.closest('[data-select]');
        if (sel) {
            var id = Number(sel.getAttribute('data-select'));
            S.sel = id;
            pathOf(id).forEach(function (p) { S.closed[p.id] = false; });
            render(); return;
        }
        var tog = t.closest('[data-toggle]');
        if (tog) { var k = tog.getAttribute('data-toggle'); S.closed[k] = !S.closed[k]; renderTree(); return; }
        var a = t.closest('[data-act]'); if (!a) return;
        switch (a.getAttribute('data-act')) {
            case 'add-root': openForm('create', null, null); break;
            case 'add-child': openForm('create', null, S.sel); break;
            case 'edit': openForm('edit', S.sel, null); break;
            case 'delete': deleteSelected(); break;
            case 'up': moveSelected(-1); break;
            case 'down': moveSelected(1); break;
            case 'retry': S.state = 'loading'; load(); break;
            case 'expand-all': S.closed = {}; renderTree(); break;
            case 'collapse-all': S.items.forEach(function (o) { if (kids(o.id).length) S.closed[o.id] = true; }); renderTree(); break;
        }
    };
    $('cbSearch').oninput = function () { S.q = this.value; renderTree(); };

    load();
})();
</script>