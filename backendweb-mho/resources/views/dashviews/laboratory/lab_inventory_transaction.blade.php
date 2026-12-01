{{-- Laboratory inventory transactions. Same design language as the inventory page:
     rounded outer card, round-icon stat cards, search left / filters right, soft bordered table,
     "Showing x-y of z" footer with the same pager. IDs and API contract are unchanged.
     Supports packed items: pieces_used, pack_before, pack_after. --}}
@php
    $card = 'bg-white border border-slate-200/70 rounded-2xl';
    $field = 'h-10 rounded-lg border border-slate-200 bg-white px-3 text-base sm:text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-bright focus:border-transparent';
    $stats = [
        ['id' => 'invTxStatIn', 'label' => 'Units received', 'icon' => 'lucide-arrow-down-to-line', 'desc' => 'Total units added through stock in.'],
        ['id' => 'invTxStatOut', 'label' => 'Units used', 'icon' => 'lucide-arrow-up-from-line', 'desc' => 'Total units taken out for lab and imaging work.'],
        ['id' => 'invTxStatAdj', 'label' => 'Adjustments', 'icon' => 'lucide-sliders-horizontal', 'desc' => 'Stock corrections after recounts or losses.'],
        ['id' => 'invTxStatDmg', 'label' => 'Damages', 'icon' => 'lucide-triangle-alert', 'desc' => 'Damaged or broken stock removed from the count.'],
        ['id' => 'invTxStatTotal', 'label' => 'Total transactions', 'icon' => 'lucide-list', 'desc' => 'Every recorded stock movement.'],
    ];
@endphp

<div class="mb-4">
    <h2 class="text-xl font-bold text-slate-900">Inventory transactions</h2>
    <p class="mt-1 text-sm text-slate-500">
        Every stock in, stock out, adjustment, and damage for laboratory supplies.
    </p>
</div>

<div class="{{ $card }} p-4 sm:p-5 space-y-4">

    {{-- ── Summary ── --}}
    <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-5">
        @foreach ($stats as $s)
            <div class="min-h-[150px] p-5 bg-white border border-slate-200/70 rounded-[18px]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5 text-sm font-semibold text-ink">
                        <span class="flex items-center justify-center w-8 h-8 rounded-full shrink-0 bg-slate-100 text-ink"><x-dynamic-component :component="$s['icon']" class="w-4 h-4" /></span>
                        {{ $s['label'] }}
                    </div>
                    <x-lucide-ellipsis class="w-[18px] h-[18px] text-ink" aria-hidden="true" />
                </div>
                <div id="{{ $s['id'] }}" class="mt-[18px] mb-2 text-[28px] font-semibold leading-none tracking-tight tabular-nums text-ink">-</div>
                <div class="text-[11px] leading-normal text-slate-500 max-w-[85%]">{{ $s['desc'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- ── Toolbar ── --}}
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center">
        {{-- Left: search --}}
        <div class="relative flex-1 xl:max-w-sm">
            <label for="invTxSearch" class="sr-only">Search transactions</label>
            <x-lucide-search class="absolute w-4 h-4 -translate-y-1/2 pointer-events-none text-slate-400 left-3 top-1/2" />
            <input id="invTxSearch" type="search" autocomplete="off" placeholder="Search item, reference number or reason" class="{{ $field }} w-full pl-9">
        </div>

        {{-- Right: filters --}}
        <div class="flex flex-wrap items-center gap-2 xl:ml-auto xl:flex-nowrap">
            <div class="w-full sm:w-44">
                <label for="invTxTypeFilter" class="sr-only">Filter by type</label>
                <select id="invTxTypeFilter" class="{{ $field }} w-full">
                    <option value="">All types</option>
                    <option value="in">Stock in</option>
                    <option value="out">Stock out</option>
                    <option value="adjustment">Adjustment</option>
                    <option value="damaged">Damage</option>
                </select>
            </div>
            <div class="flex items-center w-full gap-2 sm:w-auto">
                <label for="invTxFrom" class="sr-only">From date</label>
                <input id="invTxFrom" type="date" class="{{ $field }} w-full sm:w-40">
                <span class="text-xs text-slate-400">to</span>
                <label for="invTxTo" class="sr-only">To date</label>
                <input id="invTxTo" type="date" class="{{ $field }} w-full sm:w-40">
            </div>
        </div>
    </div>

    {{-- ── Table ── --}}
    <div class="overflow-hidden border rounded-xl border-slate-200">
        <div id="invTxTableWrap" class="overflow-x-auto transition-opacity scrollbar-hidden">
            <table id="invTxTable" class="min-w-full text-xs text-left text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-4 font-semibold">Date</th>
                        <th class="py-2.5 px-4 font-semibold">Item</th>
                        <th class="py-2.5 px-4 font-semibold">Type</th>
                        <th class="py-2.5 px-4 font-semibold">Quantity</th>
                        <th class="py-2.5 px-4 font-semibold">Stock</th>
                        <th class="py-2.5 px-4 font-semibold">Reference</th>
                        <th class="py-2.5 px-4 font-semibold">Recorded by</th>
                        <th class="py-2.5 px-4 font-semibold">Reason</th>
                        <th class="py-2.5 px-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="invTxTableBody">
                    @for ($i = 0; $i < 6; $i++)
                        <tr class="border-b invtx-skeleton border-line last:border-0">
                            <td class="px-4 py-3"><span class="block w-24 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-32 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-16 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-12 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-16 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-20 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-24 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-32 h-3 skeleton"></span></td>
                            <td class="px-4 py-3"><span class="block w-8 h-3 ml-auto skeleton"></span></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 px-4 sm:px-5 py-3.5 border-t border-line md:flex-row md:items-center md:justify-between">
            <span id="invTxCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="invTxPagination" class="flex items-center gap-1.5 flex-wrap"></div>
        </div>
    </div>
</div>

<!-- ===== Transaction Detail Modal (view only) ===== -->
<div id="invTxDamageModal" class="fixed inset-0 z-50 items-center justify-center hidden p-4 bg-slate-900/50 backdrop-blur-sm">
    <div class="w-full max-w-6xl overflow-hidden bg-white shadow-xl rounded-2xl">
        <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-line">
            <div>
                <h3 id="invTxDetailTitle" class="text-base font-semibold text-slate-900">Transaction details</h3>
                <p id="invTxDetailSub" class="text-[0.78rem] text-slate-500"></p>
            </div>
            <button type="button" id="invTxDamageClose" aria-label="Close"
                class="flex items-center justify-center w-8 h-8 rounded-lg shrink-0 text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>
        <div id="invTxDamageBody" class="max-h-[75vh] overflow-y-auto">
            <!-- filled by JS -->
        </div>
        <div class="flex items-center justify-end px-5 py-4 border-t border-line">
            <button type="button" id="invTxDamageDone"
                class="inline-flex items-center justify-center h-10 px-4 text-[13px] font-semibold bg-white border rounded-xl border-slate-200 text-ink hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    ;(function () {
        var API_URL = "{{ url('/laboratory/inventory-transactions') }}"
        var DETAIL_URL = "{{ url('/laboratory/inventory-transactions') }}"

        var searchInput = document.getElementById('invTxSearch')
        var typeFilter = document.getElementById('invTxTypeFilter')
        var fromInput = document.getElementById('invTxFrom')
        var toInput = document.getElementById('invTxTo')
        var tableWrap = document.getElementById('invTxTableWrap')
        var countEl = document.getElementById('invTxCount')

        var searchTimer = null
        var loadSeq = 0
        var state = { page: 1, lastPage: 1, total: 0, from: 0, to: 0 }

        var TYPE_META = {
            'in':         { label: 'Stock in',   cls: 'bg-emerald-50 text-emerald-700 border-emerald-100' },
            'out':        { label: 'Stock out',  cls: 'bg-rose-50 text-rose-700 border-rose-100' },
            'adjustment': { label: 'Adjustment', cls: 'bg-amber-50 text-amber-700 border-amber-100' },
            'damaged':    { label: 'Damage',     cls: 'bg-red-50 text-red-700 border-red-100' }
        }

        function escapeHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function parseResponse(response) {
            return response.json().then(function (data) {
                return { ok: response.ok, status: response.status, data: data }
            }).catch(function () {
                return { ok: response.ok, status: response.status, data: null }
            })
        }

        function formatNumber(n) {
            var v = Number(n)
            return isNaN(v) ? '0' : v.toLocaleString('en-US')
        }

        function formatDateTime(value) {
            if (!value) return '-'
            var d = new Date(value)
            if (isNaN(d.getTime())) return escapeHtml(value)
            var date = d.toLocaleDateString('en-CA')
            var time = d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })
            return '<div class="font-medium text-slate-700">' + escapeHtml(date) + '</div>' +
                '<div class="text-[0.7rem] text-slate-400">' + escapeHtml(time) + '</div>'
        }

        function formatDateTimeInline(value) {
            if (!value) return '—'
            var d = new Date(value)
            if (isNaN(d.getTime())) return escapeHtml(value)
            return escapeHtml(d.toLocaleDateString('en-CA') + ' ' + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }))
        }

        function personName(u) {
            if (!u) return ''
            var name = [u.firstname, u.middlename, u.lastname].filter(function (v) { return v }).join(' ').trim()
            return name || u.email || ''
        }

        /* ---------- Packed item helpers ---------- */
        function hasPieces(t) {
            return t && t.pieces_used != null && Number(t.pieces_used) > 0
        }

        function hasPackInfo(t) {
            return t && t.pack_before != null && t.pack_after != null
        }

        function piecesLabel(n) {
            var v = Number(n) || 0
            return formatNumber(v) + (v === 1 ? ' pc' : ' pcs')
        }

        function packArrowHtml(t) {
            return piecesLabel(t.pack_before) + ' <span class="text-slate-300">\u2192</span> ' + piecesLabel(t.pack_after)
        }

        function renderSummary(summary) {
            var s = summary || {}
            document.getElementById('invTxStatIn').textContent    = formatNumber(s.stock_in)
            document.getElementById('invTxStatOut').textContent   = formatNumber(s.stock_out)
            document.getElementById('invTxStatAdj').textContent   = formatNumber(s.adjustments)
            document.getElementById('invTxStatDmg').textContent   = formatNumber(s.damages)
            document.getElementById('invTxStatTotal').textContent = formatNumber(s.total)
        }

        function messageRow(html) {
            return '<tr><td colspan="9" class="py-16 text-center">' + html + '</td></tr>'
        }

        // Quantity cell: pieces used (if any) + boxes taken from stock.
        function quantityCellHtml(t, sign, unit) {
            var boxes = Number(t.quantity) || 0

            if (hasPieces(t)) {
                var html = '<div>\u2212' + escapeHtml(piecesLabel(t.pieces_used)) + '</div>'
                html += '<div class="text-[0.7rem] font-normal text-slate-400">' +
                    (boxes > 0
                        ? escapeHtml(formatNumber(boxes)) + (unit ? ' ' + escapeHtml(unit) : '') + ' from stock'
                        : 'from open pack') +
                    '</div>'
                return html
            }

            return sign + formatNumber(t.quantity) +
                (unit ? ' <span class="font-normal text-slate-400">' + escapeHtml(unit) + '</span>' : '')
        }

        // Stock cell: stock count change + open pack change (if any).
        function stockCellHtml(t, prev, next) {
            var html = '<div>' + formatNumber(prev) + ' <span class="text-slate-300">\u2192</span> <span class="font-medium text-slate-700">' + formatNumber(next) + '</span></div>'
            if (hasPackInfo(t)) {
                html += '<div class="text-[0.7rem] text-slate-400">Open pack: ' + packArrowHtml(t) + '</div>'
            }
            return html
        }

        function renderRows(list) {
            var tbody = document.getElementById('invTxTableBody')
            if (!tbody) return

            if (!list || !list.length) {
                tbody.innerHTML = messageRow(
                    '<div class="flex flex-col items-center justify-center gap-2">' +
                        '<div class="flex items-center justify-center rounded-full w-11 h-11 bg-slate-100 text-slate-400">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>' +
                        '</div>' +
                        '<span class="text-sm font-semibold text-slate-700">No transactions found</span>' +
                        '<span class="text-[0.8rem] text-slate-500">Record a stock in or stock out to see it here.</span>' +
                    '</div>'
                )
                return
            }

            tbody.innerHTML = list.map(function (t) {
                var meta = TYPE_META[t.type] || { label: String(t.type || '-'), cls: 'bg-slate-50 text-slate-600 border-slate-200' }
                var prev = Number(t.previous_quantity) || 0
                var next = Number(t.new_quantity) || 0
                var diff = next - prev
                var sign = diff > 0 ? '+' : (diff < 0 ? '\u2212' : '')
                var qtyClass = (diff > 0) ? 'text-emerald-700' : ((diff < 0 || hasPieces(t)) ? 'text-rose-700' : 'text-slate-700')
                var itemName = t.item && t.item.item_name ? t.item.item_name : ''
                var unit = t.item && t.item.unit ? t.item.unit : ''
                var by = personName(t.user)
                var reason = t.reason || ''
                // Backend primary key is inventory_transaction_id (there is no plain "id").
                var txId = t.inventory_transaction_id != null ? t.inventory_transaction_id : t.id

                return '<tr class="align-top border-b border-line last:border-0 invtx-row hover:bg-slate-50/70">' +
                    '<td class="px-4 py-3 text-[0.78rem] whitespace-nowrap">' + formatDateTime(t.created_at) + '</td>' +
                    '<td class="px-4 py-3 text-[0.82rem] font-semibold text-ink min-w-[170px]">' + (itemName ? escapeHtml(itemName) : '<span class="font-normal text-slate-400">Deleted item</span>') + '</td>' +
                    '<td class="px-4 py-3 text-[0.78rem]"><span class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-[0.7rem] font-medium border ' + meta.cls + '">' + escapeHtml(meta.label) + '</span></td>' +
                    '<td class="px-4 py-3 text-[0.8rem] font-semibold tabular-nums whitespace-nowrap ' + qtyClass + '">' + quantityCellHtml(t, sign, unit) + '</td>' +
                    '<td class="px-4 py-3 text-[0.78rem] text-slate-500 tabular-nums whitespace-nowrap">' + stockCellHtml(t, prev, next) + '</td>' +
                    '<td class="px-4 py-3 text-[0.78rem] text-slate-500">' + (t.reference_number ? escapeHtml(t.reference_number) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="px-4 py-3 text-[0.78rem] text-slate-700">' + (by ? escapeHtml(by) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="px-4 py-3 text-[0.78rem] text-slate-500 max-w-[220px] truncate" title="' + escapeHtml(reason) + '">' + (reason ? escapeHtml(reason) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="px-4 py-3 text-right">' +
                        '<button type="button" class="invtx-view-btn inline-flex items-center justify-center h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-ink whitespace-nowrap hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright" data-id="' + escapeHtml(txId) + '">View details</button>' +
                    '</td>' +
                '</tr>'
            }).join('')

            tbody.querySelectorAll('.invtx-view-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openDamageModal(btn.getAttribute('data-id'))
                })
            })
        }

        function renderPagination() {
            var pagination = document.getElementById('invTxPagination')
            if (!pagination) return

            if (state.total === 0) {
                if (countEl) countEl.innerHTML = '&nbsp;'
                pagination.innerHTML = ''
                return
            }

            if (countEl) {
                countEl.textContent = 'Showing ' + formatNumber(state.from) + '\u2013' + formatNumber(state.to) + ' of ' + formatNumber(state.total) + ' entr' + (state.total === 1 ? 'y' : 'ies')
            }

            var total = state.lastPage, cur = state.page
            if (total <= 1) { pagination.innerHTML = ''; return }

            var set = {}
            ;[1, total, cur - 1, cur, cur + 1].forEach(function (n) { if (n >= 1 && n <= total) set[n] = true })
            var nums = Object.keys(set).map(Number).sort(function (a, b) { return a - b })
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var on = base + 'border-slate-200 bg-white text-slate-600 hover:bg-brand-soft hover:border-brand-bright hover:text-brand'
            var off = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var act = base + 'bg-brand text-white border-transparent'

            var html = '<button type="button" data-page="' + (cur - 1) + '" class="' + (cur === 1 ? off : on) + '"' + (cur === 1 ? ' disabled' : '') + '>\u2039 Prev</button>'
            var prev = 0
            nums.forEach(function (n) {
                if (prev && n - prev > 1) html += '<span class="px-1 text-slate-400" aria-hidden="true">\u2026</span>'
                html += '<button type="button" data-page="' + n + '" class="' + (n === cur ? act : on) + '"' + (n === cur ? ' aria-current="page"' : '') + '>' + n + '</button>'
                prev = n
            })
            html += '<button type="button" data-page="' + (cur + 1) + '" class="' + (cur === total ? off : on) + '"' + (cur === total ? ' disabled' : '') + '>Next \u203A</button>'
            pagination.innerHTML = html

            pagination.querySelectorAll('button[data-page]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.disabled) return
                    loadTransactions(parseInt(btn.getAttribute('data-page'), 10) || 1)
                })
            })
        }

        function loadTransactions(page) {
            var seq = ++loadSeq
            var params = ['page=' + (page || 1)]
            var search = searchInput ? searchInput.value.trim() : ''
            if (search) params.push('search=' + encodeURIComponent(search))
            if (typeFilter && typeFilter.value) params.push('type=' + encodeURIComponent(typeFilter.value))
            if (fromInput && fromInput.value) params.push('from=' + encodeURIComponent(fromInput.value))
            if (toInput && toInput.value) params.push('to=' + encodeURIComponent(toInput.value))

            if (tableWrap) tableWrap.classList.add('opacity-60')

            return apiFetch(API_URL + '?' + params.join('&'), { method: 'GET' })
                .then(parseResponse)
                .then(function (result) {
                    if (seq !== loadSeq) return

                    var tbody = document.getElementById('invTxTableBody')
                    if (!result.ok || !result.data) {
                        if (tbody) {
                            tbody.innerHTML = messageRow('<span class="text-[0.78rem] text-red-600">Failed to load transactions. Try again.</span>')
                        }
                        return
                    }

                    var pg = result.data.transactions || {}
                    var rows = pg.data || []
                    var per = Number(pg.per_page) || rows.length || 1
                    state.page = Number(pg.current_page) || 1
                    state.lastPage = Number(pg.last_page) || 1
                    state.total = Number(pg.total) || 0
                    state.from = Number(pg.from) || (rows.length ? (state.page - 1) * per + 1 : 0)
                    state.to = Number(pg.to) || (state.from + rows.length - 1)

                    renderSummary(result.data.summary)
                    renderRows(rows)
                    renderPagination()
                })
                .catch(function () {
                    if (seq !== loadSeq) return
                    var tbody = document.getElementById('invTxTableBody')
                    if (tbody) {
                        tbody.innerHTML = messageRow('<span class="text-[0.78rem] text-red-600">Network error while loading transactions.</span>')
                    }
                })
                .finally(function () {
                    if (seq === loadSeq && tableWrap) tableWrap.classList.remove('opacity-60')
                })
        }

        /* ---------- Detail Modal (view only) ---------- */
        var damageModal = document.getElementById('invTxDamageModal')
        var damageBody = document.getElementById('invTxDamageBody')
        var damageClose = document.getElementById('invTxDamageClose')
        var damageDone = document.getElementById('invTxDamageDone')
        var detailTitle = document.getElementById('invTxDetailTitle')
        var detailSub = document.getElementById('invTxDetailSub')

        // Plain label + value (no box), like the patient "Personal information" view.
        function viewField(label, valueHtml, spanClass) {
            return '<div class="min-w-0 ' + (spanClass || '') + '">' +
                '<div class="text-[0.75rem] text-slate-500">' + escapeHtml(label) + '</div>' +
                '<div class="mt-1 text-[0.9rem] font-medium text-slate-900 break-words">' + valueHtml + '</div>' +
            '</div>'
        }

        // Section with a title + subtitle and a 3-column grid; sections are separated by a divider line.
        function viewSection(title, subtitle, fieldsHtml, withDivider) {
            return '<section class="' + (withDivider ? 'pt-5 mt-5 border-t border-slate-200' : '') + '">' +
                '<h4 class="text-sm font-semibold text-slate-900">' + escapeHtml(title) + '</h4>' +
                '<p class="text-[0.75rem] text-slate-500 mb-4">' + escapeHtml(subtitle) + '</p>' +
                '<div class="grid gap-x-6 gap-y-5 sm:grid-cols-3">' + fieldsHtml + '</div>' +
            '</section>'
        }

        // The inventory damage form saves: "Damage report - TYPE (date YYYY-MM-DD, location: LOC) - DESCRIPTION"
        function parseDamageReason(reason) {
            var out = { type: '', date: '', location: '', description: '' }
            var text = String(reason || '').trim()
            if (!text) return out
            var m = /^Damage report\s*-\s*(.*?)\s*\(date\s+(\d{4}-\d{2}-\d{2})(?:,\s*location:\s*([\s\S]*?))?\)(?:\s*-\s*([\s\S]*))?$/.exec(text)
            if (m) {
                out.type = (m[1] || '').trim()
                out.date = (m[2] || '').trim()
                out.location = (m[3] || '').trim()
                out.description = (m[4] || '').trim()
            } else {
                out.description = text
            }
            return out
        }

        // Accepts whatever the API returns for the photo and turns it into a usable URL.
        function resolveImageUrl(t) {
            var v = t.damaged_image_url || t.damage_image_url || t.damaged_image || t.damage_image ||
                t.damaged_image_path || t.image_url || t.image || t.photo_url || t.photo || null
            if (!v) return null
            v = String(v)
            // asset() builds the URL from APP_URL; if that differs from the host you are browsing on,
            // the image breaks. Keep only the /storage/... part so it loads from the current host.
            var storageAt = v.indexOf('/storage/')
            if (storageAt > -1) return v.slice(storageAt)
            if (/^(https?:)?\/\//.test(v) || v.indexOf('data:') === 0 || v.charAt(0) === '/') return v
            return '/storage/' + v.replace(/^public\//, '')
        }

        function photoCard(imageUrl) {
            var placeholderIcon = '<svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>'
            var fallback = '<div class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 text-slate-300">' + placeholderIcon +
                '<span class="text-[0.75rem] font-medium text-slate-400">No photo attached</span></div>'

            var area
            if (imageUrl) {
                // The fallback sits behind the image; if the image fails, it is removed and the fallback shows.
                area = '<a href="' + escapeHtml(imageUrl) + '" target="_blank" rel="noopener" class="relative block flex-1 w-full min-h-[220px] overflow-hidden border-y border-slate-200 bg-slate-50">' +
                    fallback +
                    '<img data-damage-img src="' + escapeHtml(imageUrl) + '" alt="Damage photo" class="absolute inset-0 object-cover w-full h-full">' +
                '</a>'
            } else {
                area = '<div class="relative flex-1 w-full min-h-[220px] overflow-hidden border-y border-slate-200 bg-slate-50">' + fallback + '</div>'
            }

            return '<aside class="flex flex-col overflow-hidden text-center bg-white border rounded-2xl border-slate-200">' +
                '<h4 class="px-5 pt-5 pb-3 text-[0.78rem] font-semibold text-slate-900">Damage Supplies</h4>' +
                area +
                '<p class="px-5 py-3 text-[0.72rem] text-slate-500">' + (imageUrl ? 'Click the photo to open it in a new tab.' : 'No photo was uploaded for this report.') + '</p>' +
            '</aside>'
        }

        function openDamageModal(id) {
            if (!damageModal || !damageBody) return
            if (!id || id === 'undefined') return
            damageBody.innerHTML = '<div class="py-10 text-center text-[0.8rem] text-slate-400">Loading…</div>'
            detailTitle.textContent = 'Transaction details'
            detailSub.textContent = ''
            damageModal.classList.remove('hidden')
            damageModal.classList.add('flex')

            apiFetch(DETAIL_URL + '/' + encodeURIComponent(id), { method: 'GET' })
                .then(parseResponse)
                .then(function (result) {
                    if (!result.ok || !result.data || !result.data.transaction) {
                        damageBody.innerHTML = '<div class="py-10 text-center text-[0.8rem] text-red-600">Failed to load details.</div>'
                        return
                    }

                    var t = result.data.transaction
                    var isDamage = t.type === 'damaged' || t.type === 'damage'
                    var itemName = t.item && t.item.item_name ? t.item.item_name : 'Deleted item'
                    var unit = t.item && t.item.unit ? ' ' + escapeHtml(t.item.unit) : ''
                    var by = personName(t.user) || '—'
                    var ref = t.reference_number || '—'
                    var typeMeta = TYPE_META[t.type] || (isDamage ? TYPE_META.damaged : { label: String(t.type || '-'), cls: 'bg-slate-50 text-slate-600 border-slate-200' })
                    var prev = Number(t.previous_quantity) || 0
                    var next = Number(t.new_quantity) || 0
                    var diff = next - prev
                    var sign = diff > 0 ? '+' : (diff < 0 ? '\u2212' : '')
                    var qtyColor = diff > 0 ? 'text-emerald-700' : ((diff < 0 || hasPieces(t)) ? 'text-rose-700' : 'text-slate-900')
                    var qtyHtml = '<span class="' + qtyColor + '">' + sign + formatNumber(t.quantity) + unit + '</span>'
                    var stockHtml = formatNumber(prev) + ' <span class="text-slate-300">\u2192</span> ' + formatNumber(next) + unit

                    detailTitle.textContent = isDamage ? 'Damage report' : typeMeta.label + ' details'
                    detailSub.textContent = itemName

                    var infoTitle, infoSub, infoFields
                    if (isDamage) {
                        var d = parseDamageReason(t.reason)
                        infoTitle = 'Damage information'
                        infoSub = 'Item, quantity, type and date of the damage.'
                        infoFields =
                            viewField('Item', escapeHtml(itemName)) +
                            viewField('Stock', stockHtml) +
                            viewField('Location', d.location ? escapeHtml(d.location) : '—') +
                            viewField('Damaged quantity', qtyHtml) +
                            viewField('Damage type', d.type ? escapeHtml(d.type) : '—') +
                            viewField('Date damaged', d.date ? escapeHtml(d.date) : '—') +
                            viewField('Description', d.description ? escapeHtml(d.description) : '—', 'sm:col-span-3')
                    } else {
                        infoTitle = 'Transaction information'
                        infoSub = 'Item, quantity and stock change.'
                        infoFields =
                            viewField('Item', escapeHtml(itemName), 'sm:col-span-2') +
                            viewField('Type', '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.7rem] font-medium border ' + typeMeta.cls + '">' + escapeHtml(typeMeta.label) + '</span>') +
                            viewField(hasPieces(t) ? 'Boxes taken from stock' : 'Quantity', qtyHtml) +
                            viewField('Stock', stockHtml)

                        if (hasPieces(t)) {
                            infoFields += viewField('Pieces used', '<span class="text-rose-700">\u2212' + escapeHtml(piecesLabel(t.pieces_used)) + '</span>')
                        }
                        if (hasPackInfo(t)) {
                            infoFields += viewField('Open pack', packArrowHtml(t))
                        }

                        infoFields += viewField('Reason', t.reason ? escapeHtml(t.reason) : '—', 'sm:col-span-3')
                    }

                    var recordFields =
                        viewField('Reference number', escapeHtml(ref)) +
                        viewField('Recorded by', escapeHtml(by)) +
                        viewField('Recorded on', formatDateTimeInline(t.created_at))

                    var infoCard =
                        '<div class="min-w-0">' +
                            viewSection(infoTitle, infoSub, infoFields, false) +
                            viewSection('Record details', 'Who recorded this and when.', recordFields, true) +
                        '</div>'

                    damageBody.innerHTML = isDamage
                        ? '<div class="grid gap-4 p-5 lg:grid-cols-[minmax(0,1fr)_380px]">' + infoCard + photoCard(resolveImageUrl(t)) + '</div>'
                        : '<div class="p-5">' + infoCard + '</div>'

                    // If the photo URL is broken, drop the <img> so the "No photo" placeholder behind it shows.
                    damageBody.querySelectorAll('img[data-damage-img]').forEach(function (img) {
                        img.addEventListener('error', function () { img.remove() })
                    })
                })
                .catch(function () {
                    damageBody.innerHTML = '<div class="py-10 text-center text-[0.8rem] text-red-600">Network error while loading details.</div>'
                })
        }

        function closeDamageModal() {
            if (!damageModal) return
            damageModal.classList.add('hidden')
            damageModal.classList.remove('flex')
        }

        if (damageClose) damageClose.addEventListener('click', closeDamageModal)
        if (damageDone) damageDone.addEventListener('click', closeDamageModal)
        if (damageModal) {
            damageModal.addEventListener('click', function (e) {
                if (e.target === damageModal) closeDamageModal()
            })
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDamageModal()
        })

        /* ---------- Filters ---------- */
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimer)
                searchTimer = setTimeout(function () { loadTransactions(1) }, 300)
            })
        }
        ;[typeFilter, fromInput, toInput].forEach(function (el) {
            if (el) el.addEventListener('change', function () { loadTransactions(1) })
        })

        loadTransactions(1)
    })()
</script>