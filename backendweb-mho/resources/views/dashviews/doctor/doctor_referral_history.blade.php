@php
    // Same tokens as the admin referral history / dashboard so every page reads as one system.
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn  = 'inline-flex items-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $field    = 'w-full h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $fieldSm  = 'w-full h-8 rounded-lg border border-slate-200 bg-white px-2 text-[0.72rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $label    = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
@endphp

<div class="space-y-5">

    {{-- ── Filters ── --}}
    <div class="{{ $cardBase }} p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
            <div>
                <h2 class="text-[0.95rem] font-semibold text-slate-900">Referral History</h2>
                <p class="text-xs text-slate-500">Referrals filed for your patients, newest first. "My referrals" narrows the register to the ones you filed yourself.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="referralHistoryMineBtn" aria-pressed="false" class="{{ $pillBtn }}" title="Show only the referrals you filed">
                    <x-lucide-user class="w-[15px] h-[15px]" />
                    My referrals
                </button>
                <button type="button" id="referralHistoryRefreshBtn" class="{{ $pillBtn }}">
                    <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                    Refresh
                </button>
            </div>
        </div>

        <div id="referralHistoryError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 md:items-end">
            <div>
                <label for="referral_search" class="{{ $label }}">Search</label>
                <input id="referral_search" type="text" placeholder="Patient or doctor name" class="{{ $field }} min-w-0">
            </div>
            <div class="sm:col-span-2 md:col-span-2">
                <label class="{{ $label }}">Referred on</label>
                <div class="flex items-center gap-2 min-w-0">
                    <input id="referral_date_from" type="date" class="{{ $field }} min-w-0" title="From date">
                    <span class="text-[0.72rem] text-slate-400">to</span>
                    <input id="referral_date_to" type="date" class="{{ $field }} min-w-0" title="To date">
                </div>
            </div>
            <div>
                <label for="referral_hospital" class="{{ $label }}">Destination hospital</label>
                <select id="referral_hospital" class="{{ $field }}">
                    <option value="">All hospitals</option>
                </select>
            </div>
            <div>
                <label for="referral_urgency" class="{{ $label }}">Urgency</label>
                <select id="referral_urgency" class="{{ $field }}">
                    <option value="">All levels</option>
                    <option value="routine">Routine</option>
                    <option value="urgent">Urgent</option>
                    <option value="stat">Stat / Emergency</option>
                </select>
            </div>
        </div>
    </div>

    {{-- ── Table ── --}}
    <div class="{{ $cardBase }} overflow-hidden">
        <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[400px]">
            <table class="min-w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-3 font-semibold rounded-l-lg">Patient</th>
                        <th class="py-2.5 px-3 font-semibold">Referred to</th>
                        <th class="py-2.5 px-3 font-semibold hidden lg:table-cell">Department</th>
                        <th class="py-2.5 px-3 font-semibold">Urgency</th>
                        <th class="py-2.5 px-3 font-semibold whitespace-nowrap hidden md:table-cell">Referring doctor</th>
                        <th class="py-2.5 px-3 font-semibold text-right rounded-r-lg">Actions</th>
                    </tr>
                </thead>
                <tbody id="referralHistoryTbody">
                    @for ($i = 0; $i < 6; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>
                        <td class="py-3 px-3"><span class="skeleton h-3 w-32"></span></td>
                        <td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>
                        <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-28"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        <div id="referralHistoryPagination" class="flex items-center justify-end gap-1.5 flex-wrap px-4 sm:px-5 py-3.5 border-t border-line"></div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- Referral History Modal (two panels: the patient's referrals | the selected slip) --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div id="adminReferralHistoryOverlay" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl h-[90vh] max-h-none rounded-2xl bg-white border border-slate-200/70 shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex flex-col md:flex-row overflow-hidden">
        <!-- History list (left) -->
        <div class="w-full md:w-1/2 flex-1 md:flex-none border-b md:border-b-0 md:border-r border-slate-200 flex flex-col min-h-0">
            <div class="px-4 py-3.5 border-b border-line shrink-0 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[0.95rem] font-semibold text-slate-900">Referral history</div>
                    <div id="adminReferralHistorySubtitle" class="text-[0.75rem] text-slate-500 truncate">Loading&hellip;</div>
                </div>
                <button type="button" id="adminReferralHistoryClose" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-x class="w-[18px] h-[18px]" />
                </button>
            </div>
            <div class="px-4 py-3 border-b border-line shrink-0 grid grid-cols-3 gap-2.5">
                <div class="col-span-2">
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Date range</label>
                    <div class="flex items-center gap-1.5">
                        <input id="adminReferralHistoryDateFrom" type="date" class="{{ $fieldSm }}" title="From date">
                        <span class="text-[0.7rem] text-slate-400">to</span>
                        <input id="adminReferralHistoryDateTo" type="date" class="{{ $fieldSm }}" title="To date">
                    </div>
                </div>
                <div>
                    <label class="block text-[0.68rem] font-medium text-slate-500 mb-1">Urgency</label>
                    <select id="adminReferralHistoryUrgency" class="{{ $fieldSm }}">
                        <option value="">All</option>
                        <option value="routine">Routine</option>
                        <option value="urgent">Urgent</option>
                        <option value="stat">Stat / Emergency</option>
                    </select>
                </div>
            </div>
            <div id="adminReferralHistoryBody" class="flex-1 overflow-y-auto p-3 space-y-2 scrollbar-hidden">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history&hellip;</div>
            </div>
        </div>
        <!-- Detail panel (right) -->
        <div class="w-full md:w-1/2 flex-1 md:flex-none flex flex-col min-h-0 bg-slate-50/60">
            <div class="px-4 py-3.5 border-b border-slate-200 shrink-0 flex items-center justify-between bg-white">
                <div class="text-[0.95rem] font-semibold text-slate-900">Referral details</div>
            </div>
            <div id="adminReferralDetailBody" class="flex-1 overflow-y-auto p-4 scrollbar-hidden">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a referral to view details.</div>
            </div>
            <div class="px-4 py-3 border-t border-slate-200 shrink-0 bg-white flex items-center justify-end gap-3">
                <button id="adminReferralSeeBtn" type="button" class="shrink-0 inline-flex items-center justify-center h-10 px-4 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed" disabled>See Referral</button>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════ --}}
{{-- Referral Receipt Modal --}}
{{-- ═══════════════════════════════════════════════════════════════════ --}}
<div id="referralReceiptModal" class="hidden fixed inset-0 z-[70] bg-slate-900/60 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] rounded-2xl bg-white border border-slate-200/70 shadow-[0_20px_60px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Referral receipt</div>
                <div id="referralReceiptSubtitle" class="text-[0.75rem] text-slate-500">Printable referral slip.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="referralReceiptPrintBtn" class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="referralReceiptCloseBtn" class="{{ $pillBtn }} justify-center">
                    Close
                </button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="referralReceiptIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

<script>
(function () {
    function onReady() {
        if (typeof window.apiFetch !== 'function') return;

        var referralsUrl = "{{ url('/api/referrals') }}";
        var receiptBase = "{{ url('/print/referrals') }}";
        // The signed-in doctor, for the "My referrals" filter.
        var currentDoctorId = {{ (int) (auth()->id() ?? 0) }};
        var myReferralsOnly = false;

        var tbody = document.getElementById('referralHistoryTbody');
        var pagEl = document.getElementById('referralHistoryPagination');
        if (!tbody) return;

        var perPage = 10;

        // One entry per patient: the pool below holds every referral, and the
        // table renders only the newest one for each patient.
        var pool = [];
        var groups = [];
        var currentPage = 1;
        var lastPage = 1;
        var total = 0;

        var searchInput = document.getElementById('referral_search');
        var dateFromInput = document.getElementById('referral_date_from');
        var dateToInput = document.getElementById('referral_date_to');
        var hospitalSelect = document.getElementById('referral_hospital');
        var urgencySelect = document.getElementById('referral_urgency');

        // ── History modal state ──
        var historyOverlay = document.getElementById('adminReferralHistoryOverlay');
        var historyClose = document.getElementById('adminReferralHistoryClose');
        var historySubtitle = document.getElementById('adminReferralHistorySubtitle');
        var historyBody = document.getElementById('adminReferralHistoryBody');
        var historyDateFrom = document.getElementById('adminReferralHistoryDateFrom');
        var historyDateTo = document.getElementById('adminReferralHistoryDateTo');
        var historyUrgency = document.getElementById('adminReferralHistoryUrgency');
        var detailBody = document.getElementById('adminReferralDetailBody');
        var seeBtn = document.getElementById('adminReferralSeeBtn');

        // Receipt modal
        var receiptModal = document.getElementById('referralReceiptModal');
        var receiptIframe = document.getElementById('referralReceiptIframe');
        var receiptPrintBtn = document.getElementById('referralReceiptPrintBtn');
        var receiptCloseBtn = document.getElementById('referralReceiptCloseBtn');
        var receiptSubtitle = document.getElementById('referralReceiptSubtitle');

        var historyReferrals = [];
        var selectedReferralId = null;

        function esc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function personName(u, fallback) {
            if (!u) return fallback || '-';
            var parts = [u.firstname, u.middlename, u.lastname].filter(function (v) { return String(v || '').trim() !== ''; });
            var name = parts.join(' ').trim();
            return name || u.email || fallback || '-';
        }

        // Two-letter initials for the avatar beside a patient's name.
        function initials(name) {
            var words = String(name || '').split(/[\s@._#-]+/).filter(Boolean);
            return (words.slice(0, 2).map(function (w) { return w.charAt(0); }).join('') || '?').toUpperCase();
        }

        // Clickable profile link when the account exists, plain text otherwise.
        function personCell(u, role, label) {
            var text = label || '-';
            if (u && u.user_id != null) {
                // Never let a physician open his own profile from the register.
                if (role === 'doctor' && currentDoctorId && String(u.user_id) === String(currentDoctorId)) return esc(text);
                if (typeof window.userProfileLink === 'function') {
                    var link = window.userProfileLink(u, role, text);
                    if (link) return link;
                }
            }
            return esc(text);
        }

        function urgencyBadge(level) {
            var key = String(level || '').toLowerCase();
            var map = {
                routine: 'bg-slate-50 text-slate-600 border-slate-200',
                urgent: 'bg-amber-50 text-amber-700 border-amber-100',
                stat: 'bg-rose-50 text-rose-700 border-rose-100'
            };
            var dots = {
                routine: 'bg-slate-400',
                urgent: 'bg-amber-500',
                stat: 'bg-rose-500'
            };
            var labels = { routine: 'Routine', urgent: 'Urgent', stat: 'Stat / Emergency' };
            var cls = map[key] || map.routine;
            var dot = dots[key] || dots.routine;
            var label = labels[key] || (key ? key.charAt(0).toUpperCase() + key.slice(1) : 'Unknown');
            return '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.7rem] font-semibold border whitespace-nowrap ' + cls + '"><span class="w-1.5 h-1.5 rounded-full ' + dot + '"></span>' + esc(label) + '</span>';
        }

        function fmtDateTime(value) {
            if (typeof window.mhoFormatDateTime === 'function') {
                var out = window.mhoFormatDateTime(value);
                return out === '-' ? '' : out;
            }
            return value ? String(value) : '';
        }

        function referredAt(ref) {
            return ref.created_at || ref.referral_date || '';
        }

        // Placeholder rows shown while the referrals load (same shape as a real
        // row, so the layout does not jump when the data arrives).
        function skeletonRows() {
            var row = '<tr class="border-b border-line">' +
                '<td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-3 w-32"></span></td>' +
                '<td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-5 w-20 rounded-full"></span></td>' +
                '<td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-28"></span></td>' +
                '<td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>' +
            '</tr>';
            var out = '';
            for (var i = 0; i < 6; i++) out += row;
            return out;
        }

        // ── Data load ──
        // The register is paged server-side; every page is pulled so the
        // per-patient grouping is never truncated by a single page.
        function loadReferrals() {
            tbody.innerHTML = skeletonRows();

            var collected = [];
            var serverPage = 1;
            var maxServerPages = 100;

            function fetchNext() {
                if (serverPage > maxServerPages) { finish(collected); return; }

                var query = '?per_page=100&page=' + serverPage;
                if (myReferralsOnly && currentDoctorId) query += '&doctor_id=' + currentDoctorId;
                apiFetch(referralsUrl + query, { method: 'GET' })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data };
                        }).catch(function () { return { ok: false, data: null }; });
                    })
                    .then(function (result) {
                        if (!result.ok) { finish(collected); return; }

                        var items = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []);
                        items.forEach(function (ref) { collected.push(ref); });

                        var lastServerPage = result.data.last_page || serverPage;
                        if (items.length === 0 || serverPage >= lastServerPage) {
                            finish(collected);
                        } else {
                            serverPage++;
                            fetchNext();
                        }
                    })
                    .catch(function () { finish(collected); });
            }

            fetchNext();

            function finish(items) {
                pool = items;
                buildHospitalOptions();
                render();
            }
        }

        function buildHospitalOptions() {
            if (!hospitalSelect) return;
            var selected = hospitalSelect.value;
            var seen = {};
            var options = [];
            pool.forEach(function (ref) {
                var h = String(ref.destination_hospital || '').trim();
                if (!h || seen[h]) return;
                seen[h] = true;
                options.push(h);
            });
            options.sort();
            var html = '<option value="">All hospitals</option>';
            options.forEach(function (h) {
                html += '<option value="' + esc(h) + '"' + (h === selected ? ' selected' : '') + '>' + esc(h) + '</option>';
            });
            hospitalSelect.innerHTML = html;
        }

        // Collapse the pool to one row per patient, newest referral first.
        function buildGroups(rows) {
            var seenPatient = {};
            var grouped = [];
            rows.forEach(function (ref) {
                var pid = ref.patient_id || (ref.patient && ref.patient.user_id) || '';
                if (!pid) { grouped.push({ patientId: '', latest: ref, items: [ref] }); return; }
                if (seenPatient[pid]) {
                    seenPatient[pid].items.push(ref);
                    return;
                }
                var group = { patientId: pid, latest: ref, items: [ref] };
                seenPatient[pid] = group;
                grouped.push(group);
            });
            return grouped;
        }

        function render() {
            var query = searchInput ? searchInput.value.toLowerCase().trim() : '';
            var from = dateFromInput ? dateFromInput.value : '';
            var to = dateToInput ? dateToInput.value : '';
            var hospital = hospitalSelect ? hospitalSelect.value : '';
            var urgency = urgencySelect ? urgencySelect.value : '';

            var filtered = pool.slice();
            if (query) {
                filtered = filtered.filter(function (ref) {
                    var p = personName(ref.patient, '').toLowerCase();
                    var d = personName(ref.doctor, '').toLowerCase();
                    return p.indexOf(query) !== -1 || d.indexOf(query) !== -1;
                });
            }
            if (from) {
                filtered = filtered.filter(function (ref) { return String(referredAt(ref)).slice(0, 10) >= from; });
            }
            if (to) {
                filtered = filtered.filter(function (ref) { return String(referredAt(ref)).slice(0, 10) <= to; });
            }
            if (hospital) {
                filtered = filtered.filter(function (ref) { return String(ref.destination_hospital || '') === hospital; });
            }
            if (urgency) {
                filtered = filtered.filter(function (ref) { return String(ref.urgency_level || '').toLowerCase() === urgency; });
            }

            // Newest first, so the first referral seen per patient is its latest.
            filtered.sort(function (a, b) {
                var da = String(referredAt(a));
                var db = String(referredAt(b));
                if (da === db) return (b.referral_id || 0) - (a.referral_id || 0);
                return da < db ? 1 : -1;
            });

            groups = buildGroups(filtered);

            total = groups.length;
            lastPage = Math.max(1, Math.ceil(total / perPage));
            if (currentPage > lastPage) currentPage = lastPage;

            var start = (currentPage - 1) * perPage;
            var pageGroups = groups.slice(start, start + perPage);

            if (!pageGroups.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="py-14 text-center"><div class="flex flex-col items-center justify-center gap-2 px-4"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">No referrals found</div><div class="text-[0.78rem] text-slate-500 max-w-xs">Try a different search or change the filters above.</div></div></td></tr>';
                renderPagination();
                return;
            }

            var html = '';
            pageGroups.forEach(function (group) {
                var ref = group.latest;
                var patient = ref.patient || null;
                var doctor = ref.doctor || null;
                var patientLabel = personName(patient, 'Patient #' + group.patientId);
                html += '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                    '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                        '<span class="w-8 h-8 shrink-0 rounded-full bg-green-50 text-green-700 text-[0.68rem] font-semibold flex items-center justify-center">' + esc(initials(patientLabel)) + '</span>' +
                        '<span class="text-[0.8rem] font-semibold text-slate-800 truncate max-w-[220px]">' + personCell(patient, 'patient', patientLabel) + '</span>' +
                    '</div></td>' +
                    '<td class="py-3 px-3 text-[0.8rem] text-slate-700">' + esc(ref.destination_hospital || '-') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden lg:table-cell">' + esc(ref.destination_department || '-') + '</td>' +
                    '<td class="py-3 px-3">' + urgencyBadge(ref.urgency_level) + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-700 whitespace-nowrap hidden md:table-cell">' + personCell(doctor, 'doctor', personName(doctor, 'Doctor #' + (ref.doctor_id || ''))) + '</td>' +
                    '<td class="py-3 px-3 text-right whitespace-nowrap">' +
                        '<button type="button" class="admin-referral-history inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40" data-patient-id="' + esc(group.patientId) + '" data-patient-name="' + esc(patientLabel) + '">' +
                            'See Referral History' +
                        '</button>' +
                    '</td>' +
                '</tr>';
            });
            tbody.innerHTML = html;

            tbody.querySelectorAll('.admin-referral-history').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openHistoryModal(this.getAttribute('data-patient-id'), this.getAttribute('data-patient-name'));
                });
            });

            renderPagination();
        }

        // ── Pagination ──
        // Always shows the first and last page plus a window around the current
        // one, with "…" marking skipped ranges, so any page is reachable in one
        // click from any other page (the old window only ever moved forward).
        function pageList(current, totalPages) {
            if (totalPages <= 7) {
                var all = [];
                for (var p = 1; p <= totalPages; p++) all.push(p);
                return all;
            }
            var start = Math.max(2, current - 1);
            var end = Math.min(totalPages - 1, current + 1);
            if (current <= 3) { start = 2; end = 4; }
            if (current >= totalPages - 2) { start = totalPages - 3; end = totalPages - 1; }
            var out = [1];
            if (start > 2) out.push('gap');
            for (var i = start; i <= end; i++) out.push(i);
            if (end < totalPages - 1) out.push('gap');
            out.push(totalPages);
            return out;
        }

        function renderPagination() {
            if (!pagEl) return;
            if (total === 0) {
                pagEl.innerHTML = '<span class="text-[0.75rem] text-slate-400 mr-auto">No entries</span>';
                return;
            }
            var from = (currentPage - 1) * perPage + 1;
            var to = Math.min(currentPage * perPage, total);
            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors ';
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer';
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default';
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]';

            var html = '<span class="text-[0.75rem] text-slate-500 mr-auto">Showing ' + from + '&ndash;' + to + ' of ' + total + ' entries</span>';
            if (lastPage > 1) {
                html += '<button type="button" class="' + (currentPage === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (currentPage === 1 ? ' disabled' : '') + '>&lsaquo; Prev</button>';
                pageList(currentPage, lastPage).forEach(function (p) {
                    if (p === 'gap') {
                        html += '<span class="px-1 text-[0.72rem] text-slate-400 select-none">&hellip;</span>';
                    } else {
                        html += '<button type="button" class="' + (p === currentPage ? btnActive : btnInactive) + '" data-page="' + p + '"' + (p === currentPage ? ' aria-current="page"' : '') + '>' + p + '</button>';
                    }
                });
                html += '<button type="button" class="' + (currentPage === lastPage ? btnDisabled : btnInactive) + '" data-page="next"' + (currentPage === lastPage ? ' disabled' : '') + '>Next &rsaquo;</button>';
            }
            pagEl.innerHTML = html;

            pagEl.querySelectorAll('button[data-page]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.disabled) return;
                    var p = btn.getAttribute('data-page');
                    if (p === 'prev') currentPage--;
                    else if (p === 'next') currentPage++;
                    else currentPage = parseInt(p, 10) || 1;
                    render();
                });
            });
        }

        // ── History modal ──
        function openHistoryModal(patientId, patientName) {
            if (historySubtitle) historySubtitle.textContent = patientName || ('Patient #' + patientId);
            if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading history&hellip;</div>';
            resetDetail();
            if (historyDateFrom) historyDateFrom.value = '';
            if (historyDateTo) historyDateTo.value = '';
            if (historyUrgency) historyUrgency.value = '';
            if (historyOverlay) {
                historyOverlay.classList.remove('hidden');
                historyOverlay.classList.add('flex');
            }
            loadPatientHistory(patientId);
        }

        function closeHistoryModal() {
            if (historyOverlay) {
                historyOverlay.classList.add('hidden');
                historyOverlay.classList.remove('flex');
            }
            historyReferrals = [];
            resetDetail();
        }

        function resetDetail() {
            selectedReferralId = null;
            if (seeBtn) seeBtn.disabled = true;
            if (detailBody) detailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a referral to view details.</div>';
        }

        function loadPatientHistory(patientId) {
            if (!patientId) {
                if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No referrals on file.</div>';
                return;
            }
            apiFetch(referralsUrl + '?per_page=100&patient_id=' + encodeURIComponent(patientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data };
                    }).catch(function () { return { ok: false, data: null }; });
                })
                .then(function (result) {
                    if (!result.ok) {
                        if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Failed to load history.</div>';
                        return;
                    }
                    historyReferrals = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []);
                    if (historySubtitle) {
                        historySubtitle.textContent = (historyReferrals[0] ? personName(historyReferrals[0].patient) : 'Patient #' + patientId) +
                            ' - ' + historyReferrals.length + ' referral(s)';
                    }
                    renderHistory();
                })
                .catch(function () {
                    if (historyBody) historyBody.innerHTML = '<div class="text-center text-[0.78rem] text-red-500 py-8">Network error loading history.</div>';
                });
        }

        function renderHistory() {
            if (!historyBody) return;

            var from = historyDateFrom ? historyDateFrom.value : '';
            var to = historyDateTo ? historyDateTo.value : '';
            var urgency = historyUrgency ? historyUrgency.value : '';

            var filtered = historyReferrals.slice();
            if (from) filtered = filtered.filter(function (ref) { return String(referredAt(ref)).slice(0, 10) >= from; });
            if (to) filtered = filtered.filter(function (ref) { return String(referredAt(ref)).slice(0, 10) <= to; });
            if (urgency) filtered = filtered.filter(function (ref) { return String(ref.urgency_level || '').toLowerCase() === urgency; });

            filtered.sort(function (a, b) {
                var da = String(referredAt(a));
                var db = String(referredAt(b));
                if (da === db) return (b.referral_id || 0) - (a.referral_id || 0);
                return da < db ? 1 : -1;
            });

            if (!filtered.length) {
                historyBody.innerHTML = '<div class="flex flex-col items-center justify-center gap-2 py-12 px-4 text-center"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><div class="text-sm font-semibold text-slate-700">No matching referrals</div><div class="text-[0.78rem] text-slate-500 max-w-xs">Try changing the filters above.</div></div>';
                return;
            }

            var html = '';
            filtered.forEach(function (ref) {
                var dt = fmtDateTime(referredAt(ref)) || '-';
                var doctor = personName(ref.doctor, '-');
                html += '<div class="rounded-xl border border-slate-200 bg-white p-3 transition-all hover:border-green-300 hover:shadow-[0_6px_18px_rgba(22,163,74,0.08)] cursor-pointer admin-referral-row" data-referral-id="' + esc(ref.referral_id) + '">' +
                    '<div class="flex items-center justify-between gap-2 mb-1">' +
                        '<span class="text-[0.8rem] font-semibold text-slate-800">' + esc(dt) + '</span>' +
                        urgencyBadge(ref.urgency_level) +
                    '</div>' +
                    '<div class="text-[0.75rem] text-slate-600 mb-1">' + esc(ref.destination_hospital || '-') + (ref.destination_department ? ' &middot; ' + esc(ref.destination_department) : '') + '</div>' +
                    '<div class="text-[0.75rem] text-slate-500 mb-2">' + personCell(ref.doctor, 'doctor', doctor) + '</div>' +
                    '<button type="button" class="text-[0.72rem] font-semibold text-green-700 hover:text-green-800 admin-referral-details" data-referral-id="' + esc(ref.referral_id) + '">View Details &rarr;</button>' +
                '</div>';
            });
            historyBody.innerHTML = html;

            historyBody.querySelectorAll('.admin-referral-details').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectReferral(this.getAttribute('data-referral-id'));
                });
            });
            historyBody.querySelectorAll('.admin-referral-row').forEach(function (row) {
                row.addEventListener('click', function () {
                    selectReferral(this.getAttribute('data-referral-id'));
                });
            });
        }

        function selectReferral(referralId) {
            var ref = null;
            for (var i = 0; i < historyReferrals.length; i++) {
                if (String(historyReferrals[i].referral_id) === String(referralId)) { ref = historyReferrals[i]; break; }
            }
            if (!ref || !detailBody) return;

            selectedReferralId = ref.referral_id != null ? ref.referral_id : null;
            if (seeBtn) seeBtn.disabled = selectedReferralId == null;

            var patient = ref.patient || null;
            var doctor = ref.doctor || null;
            var appt = ref.appointment || null;
            var patientLabel = personName(patient, 'Patient #' + (ref.patient_id || ''));
            var doctorLabel = personName(doctor, 'Doctor #' + (ref.doctor_id || ''));

            var apptRows = detailRow('Referral no.', ref.referral_id ? 'REF-' + String(ref.referral_id).padStart(5, '0') : '-') +
                detailRow('Date filed', fmtDateTime(referredAt(ref)) || '-') +
                detailRow('Urgency', urgencyBadge(ref.urgency_level));

            var destRows = detailRow('Hospital', ref.destination_hospital || '-') +
                detailRow('Department', ref.destination_department || '-');

            var peopleRows = detailRow('Patient', personCell(patient, 'patient', patientLabel)) +
                detailRow('Referring doctor', personCell(doctor, 'doctor', doctorLabel)) +
                detailRow('Consultation', appt && appt.appointment_datetime ? fmtDateTime(appt.appointment_datetime) : '-');

            var html = '<div class="space-y-3">' +
                detailBlock('Referral', apptRows) +
                detailBlock('Referred to', destRows) +
                detailBlock('Patient & physician', peopleRows) +
                '<div class="rounded-xl border border-slate-200 bg-white p-3.5">' +
                    '<div class="text-[0.8rem] font-semibold text-slate-900 mb-2.5">Reason for referral</div>' +
                    '<div class="text-[0.78rem] text-slate-800 whitespace-pre-line">' + esc(ref.transfer_reason || '-') + '</div>' +
                '</div>' +
            '</div>';
            detailBody.innerHTML = html;
        }

        function detailRow(label, value) {
            return '<div class="text-slate-500">' + esc(label) + '</div>' +
                '<div class="text-slate-800 font-medium">' + (value == null || value === '' ? '<span class="text-slate-400">-</span>' : value) + '</div>';
        }

        function detailBlock(title, rowsHtml) {
            return '<div class="rounded-xl border border-slate-200 bg-white p-3.5">' +
                '<div class="text-[0.8rem] font-semibold text-slate-900 mb-2.5">' + esc(title) + '</div>' +
                '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' + rowsHtml + '</div>' +
            '</div>';
        }

        // ── Receipt ──
        // The print route sits behind auth:sanctum, so a plain iframe src sends no
        // Authorization header and the modal renders the web login instead of the
        // slip. The HTML is fetched with the bearer token and injected.
        function loadReferralReceipt(url) {
            if (!receiptIframe) return;
            receiptIframe.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;}</style></head><body><div>Loading preview&hellip;</div></body></html>';
            var token = null;
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
            var headers = { 'Accept': 'text/html' };
            if (token) headers['Authorization'] = 'Bearer ' + token;
            fetch(url, { method: 'GET', headers: headers })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }); })
                .then(function (res) {
                    if (!res.ok || !res.html) {
                        if (typeof showToast === 'function') showToast('Failed to load the referral slip.', 'error')
                        receiptIframe.srcdoc = '';
                        return;
                    }
                    receiptIframe.srcdoc = res.html;
                })
                .catch(function () {
                    if (typeof showToast === 'function') showToast('Network error while loading the referral slip.', 'error')
                    receiptIframe.srcdoc = '';
                });
        }

        function openReferralReceipt(referralId) {
            if (!receiptModal || !receiptIframe) return;
            if (receiptSubtitle) receiptSubtitle.textContent = 'Referral #' + referralId;
            receiptModal.classList.remove('hidden');
            receiptModal.classList.add('flex');
            loadReferralReceipt(receiptBase + '/' + encodeURIComponent(referralId));
        }

        function closeReferralReceipt() {
            if (!receiptModal) return;
            receiptModal.classList.add('hidden');
            receiptModal.classList.remove('flex');
            if (receiptIframe) receiptIframe.srcdoc = '';
        }

        // ── Wiring ──
        if (seeBtn) {
            seeBtn.addEventListener('click', function () {
                if (selectedReferralId != null) openReferralReceipt(selectedReferralId);
            });
        }
        if (historyClose) historyClose.addEventListener('click', closeHistoryModal);
        if (historyOverlay) {
            historyOverlay.addEventListener('click', function (e) {
                if (e.target === historyOverlay) closeHistoryModal();
            });
        }
        [historyDateFrom, historyDateTo, historyUrgency].forEach(function (el) {
            if (!el) return;
            el.addEventListener('change', renderHistory);
        });
        if (receiptCloseBtn) receiptCloseBtn.addEventListener('click', closeReferralReceipt);
        if (receiptPrintBtn && receiptIframe) {
            receiptPrintBtn.addEventListener('click', function () {
                var win = receiptIframe.contentWindow;
                if (win) { win.focus(); win.print(); }
            });
        }
        if (receiptModal) {
            receiptModal.addEventListener('click', function (e) {
                if (e.target === receiptModal) closeReferralReceipt();
            });
        }

        var refreshBtn = document.getElementById('referralHistoryRefreshBtn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () {
                currentPage = 1;
                loadReferrals();
            });
        }

        // "My referrals": re-reads the register scoped to the signed-in doctor
        // (the API filters on doctor_id, which is the referring physician).
        var mineBtn = document.getElementById('referralHistoryMineBtn');
        if (mineBtn) {
            mineBtn.addEventListener('click', function () {
                myReferralsOnly = !myReferralsOnly;
                mineBtn.setAttribute('aria-pressed', myReferralsOnly ? 'true' : 'false');
                mineBtn.classList.toggle('border-green-600', myReferralsOnly);
                mineBtn.classList.toggle('bg-green-600', myReferralsOnly);
                mineBtn.classList.toggle('text-white', myReferralsOnly);
                mineBtn.classList.toggle('hover:bg-green-700', myReferralsOnly);
                mineBtn.classList.toggle('border-slate-200', !myReferralsOnly);
                mineBtn.classList.toggle('bg-white', !myReferralsOnly);
                mineBtn.classList.toggle('text-slate-700', !myReferralsOnly);
                currentPage = 1;
                loadReferrals();
            });
        }

        [searchInput, dateFromInput, dateToInput, hospitalSelect, urgencySelect].forEach(function (el) {
            if (!el) return;
            el.addEventListener(el.tagName === 'INPUT' && el.type === 'text' ? 'input' : 'change', function () {
                currentPage = 1;
                render();
            });
        });

        if (!window.__referralHistoryEscBound) {
            window.__referralHistoryEscBound = true;
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return;
                var rModal = document.getElementById('referralReceiptModal');
                if (rModal && !rModal.classList.contains('hidden')) {
                    rModal.classList.add('hidden');
                    rModal.classList.remove('flex');
                    var frame = document.getElementById('referralReceiptIframe');
                    if (frame) frame.srcdoc = '';
                    return;
                }
                var hOverlay = document.getElementById('adminReferralHistoryOverlay');
                if (hOverlay && !hOverlay.classList.contains('hidden')) {
                    hOverlay.classList.add('hidden');
                    hOverlay.classList.remove('flex');
                }
            });
        }

        loadReferrals();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady);
    } else {
        onReady();
    }
})();
</script>