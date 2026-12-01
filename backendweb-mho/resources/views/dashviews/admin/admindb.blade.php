<div class="space-y-5">
    @php
        $metrics = $adminMetrics ?? [];
        $sectionKey = $section ?? 'overview';
        if ($sectionKey === 'medical-background-viewer') {
            $sectionKey = 'patient-records';
        }

        $sectionTitles = [
            'user-management' => 'User Management',
            'doctor-management' => 'Staff Management',
            'services-management' => 'Services Management',
            'medicines-management' => 'Medicines',
            'lab-inventory' => 'Laboratory Inventory',
            'appointments' => 'Appointments',
            'laboratory-history' => 'Laboratory History',
            'referrals' => 'Referrals History',
            'patient-records' => 'Patient Records',
            'verification-oversight' => 'Verification Oversight',
            'reports' => 'Reports',
            'statistics' => 'Statistics',
            'barangay-management' => 'Barangay Management',
            'chatbot-management' => 'Chatbot Management',
            'logs' => 'Logs',
            'settings' => 'Settings',
        ];

        $sectionSubtitles = [
            'user-management' => 'Invite users, change roles, suspend or activate accounts, and view dependents.',
            'doctor-management' => 'Manage doctor and receptionist profiles, schedules, and license information.',
            'services-management' => 'Add, edit, and remove clinic services and update their prices.',
            'medicines-management' => 'Manage the medicine list and which medicines are active.',
            'lab-inventory' => 'Track laboratory stock levels, expiry dates, and every stock movement.',
            'appointments' => 'Monitor appointments across all doctors and dates.',
            'laboratory-history' => 'Monitor laboratory requests and results across all patients.',
            'referrals' => 'One row per patient with every referral to another facility and the history behind it.',
            'patient-records' => 'Review patient medical backgrounds and visit history.',
            'verification-oversight' => 'Review and override patient verification requests, with document viewing and audit logs.',
            'reports' => 'View transactions, income trends, appointments, and no-show analytics.',
            'statistics' => 'See patients per barangay, popular services, common reasons for visit, and prescribed medicines.',
            'barangay-management' => 'Add, rename, or remove the barangays patients can be assigned to.',
            'chatbot-management' => 'Manage chatbot questions, options, and conversation flow.',
            'logs' => 'View system logs and filter them by user or action.',
            'settings' => 'Configure clinic info, queue behavior, payment methods, and account settings.',
        ];

        // ── Redesign tokens: flat white cards on a light-grey page, solid green accent ──
        // (set the layout <body> to bg-[#f1f3f2] so the cards stand out)
        $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
        $navCard = $cardBase . ' admin-nav-card cursor-pointer transition-all hover:border-green-300 hover:shadow-[0_8px_24px_rgba(22,163,74,0.10)] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
        $linkBtn = 'inline-flex items-center gap-1 h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
        // The mock's refresh control is a plain `.pill` (white surface, hairline
        // outline, ink text) - only the header's primary action is green, so a
        // green refresh next to the greeting read as a second primary button.
        $pillBtn = 'inline-flex items-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
        $dashUrl = route('dashboard', ['role' => 'admin']);

        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    @endphp

    @if ($sectionKey === 'overview')
        {{-- The overview is the dashboard root, so there is no trail to walk -
             it carries just the static page name, styled and sized exactly like
             the section pages' breadcrumb so the header reads the same on every
             page. app.blade.php lifts it into #headerBreadcrumbSlot. --}}
        <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
            <span class="truncate font-semibold text-ink" aria-current="page">Dashboard</span>
        </nav>

        {{-- ── Greeting ── --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-[1.65rem] leading-tight font-bold tracking-tight text-slate-900 mb-1">{{ $greeting }}, Admin</h1>
                <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}. Here is how the clinic is doing today.</p>
            </div>
            <button type="button" id="adminOverviewRefresh" class="{{ $pillBtn }} self-start sm:self-auto" aria-label="Refresh dashboard">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>

        {{-- ── Key numbers (each card opens the matching page) ── --}}
        {{-- Icon chips follow the mock's `.ico`: one soft-green tile with a green
             glyph on every card, not a solid saturated tile with a white glyph. --}}
        <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['id' => 'adminMetricPatientCount', 'label' => 'Total patients', 'hint' => 'Open patient records', 'icon' => 'lucide-users', 'section' => 'patient-records', 'sk' => 'w-16'],
                ['id' => 'adminMetricDoctorCount', 'label' => 'Total doctors', 'hint' => 'Open staff management', 'icon' => 'lucide-stethoscope', 'section' => 'doctor-management', 'sk' => 'w-16'],
                ['id' => 'adminMetricAppointmentsToday', 'label' => 'Appointments today', 'hint' => 'Open appointments', 'icon' => 'lucide-calendar', 'section' => 'appointments', 'sk' => 'w-16'],
                ['id' => 'adminMetricRevenueToday', 'label' => 'Income today', 'hint' => 'Open reports', 'icon' => 'lucide-circle-dollar-sign', 'section' => 'reports', 'sk' => 'w-24'],
            ] as $m)
                <div class="{{ $navCard }} p-5" role="button" tabindex="0"
                     aria-label="{{ $m['label'] }}. {{ $m['hint'] }}"
                     data-nav-url="{{ route('dashboard', ['role' => 'admin', 'section' => $m['section']]) }}">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-dynamic-component :component="$m['icon']" class="w-[18px] h-[18px]" /></span>
                        <span class="text-[0.82rem] font-medium text-mute">{{ $m['label'] }}</span>
                    </div>
                    <div id="{{ $m['id'] }}" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums"><span class="skeleton h-8 {{ $m['sk'] }}"></span></div>
                    <div class="mt-3 inline-flex items-center gap-1 text-[0.72rem] font-medium text-green-700">{{ $m['hint'] }}<x-lucide-arrow-up-right class="w-[13px] h-[13px]" /></div>
                </div>
            @endforeach
        </div>

        {{-- ── Clinic insights ── --}}
        <section id="adminClinicInsights" class="{{ $cardBase }} p-5 sm:p-6" aria-labelledby="adminClinicInsightsTitle">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-lucide-sparkles class="w-[18px] h-[18px]" /></span>
                    <h2 id="adminClinicInsightsTitle" class="text-[0.95rem] font-semibold text-slate-900">Clinic insights</h2>
                </div>
                <div class="inline-flex max-w-full items-center gap-0.5 overflow-x-auto rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Clinic insight period">
                    <button type="button" id="adminInsightTabToday" class="rounded-lg bg-white px-3.5 py-2.5 text-[0.78rem] font-semibold text-slate-900 shadow-sm whitespace-nowrap" role="tab" aria-selected="true" aria-controls="adminInsightPanelToday" data-insight-tab="today">Today</button>
                    <button type="button" id="adminInsightTab14Days" class="rounded-lg px-3.5 py-2.5 text-[0.78rem] font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap" role="tab" aria-selected="false" aria-controls="adminInsightPanel14Days" tabindex="-1" data-insight-tab="14days">Last 14 days</button>
                    <button type="button" id="adminInsightTab12Months" class="rounded-lg px-3.5 py-2.5 text-[0.78rem] font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap" role="tab" aria-selected="false" aria-controls="adminInsightPanel12Months" tabindex="-1" data-insight-tab="12months">Last 12 months</button>
                </div>
            </div>

            <div id="adminInsightPanelToday" class="mt-5 grid gap-5 lg:grid-cols-[1.4fr_1fr]" role="tabpanel" aria-labelledby="adminInsightTabToday" data-insight-panel="today">
                <div class="min-w-0">
                    <p id="adminInsightTodayHeadline" class="text-[1.2rem] leading-snug font-bold tracking-tight text-slate-900">Loading today's clinic activity...</p>
                    <p id="adminInsightTodayText" class="mt-2 text-[0.84rem] leading-relaxed text-slate-600">Preparing today's appointment and income summary.</p>
                </div>
                <div class="flex min-w-0 flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-[0.68rem] font-semibold uppercase tracking-[0.08em] text-slate-600">Next steps</h3>
                    <div class="flex items-start gap-2.5 text-[0.78rem] leading-relaxed text-slate-700"><x-lucide-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-green-700" /><span id="adminInsightTodayStep1">Confirm today's doctor schedule can cover the appointment load.</span></div>
                    <div class="flex items-start gap-2.5 text-[0.78rem] leading-relaxed text-slate-700"><x-lucide-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-green-700" /><span id="adminInsightTodayStep2">Check queue settings if waiting times grow.</span></div>
                </div>
            </div>

            <div id="adminInsightPanel14Days" class="hidden mt-5 grid gap-5 lg:grid-cols-[1.4fr_1fr]" role="tabpanel" aria-labelledby="adminInsightTab14Days" data-insight-panel="14days">
                <div class="min-w-0">
                    <p id="adminInsight14DaysHeadline" class="text-[1.2rem] leading-snug font-bold tracking-tight text-slate-900">Loading appointment trends...</p>
                    <p id="adminInsight14DaysText" class="mt-2 text-[0.84rem] leading-relaxed text-slate-600">Preparing the last 14 days summary.</p>
                </div>
                <div class="flex min-w-0 flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-[0.68rem] font-semibold uppercase tracking-[0.08em] text-slate-600">Next steps</h3>
                    <div class="flex items-start gap-2.5 text-[0.78rem] leading-relaxed text-slate-700"><x-lucide-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-green-700" /><span id="adminInsight14DaysStep1">Review whether weekend slots match demand.</span></div>
                    <div class="flex items-start gap-2.5 text-[0.78rem] leading-relaxed text-slate-700"><x-lucide-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-green-700" /><span id="adminInsight14DaysStep2">Use the busiest day when planning doctor schedules.</span></div>
                </div>
            </div>

            <div id="adminInsightPanel12Months" class="hidden mt-5 grid gap-5 lg:grid-cols-[1.4fr_1fr]" role="tabpanel" aria-labelledby="adminInsightTab12Months" data-insight-panel="12months">
                <div class="min-w-0">
                    <p id="adminInsight12MonthsHeadline" class="text-[1.2rem] leading-snug font-bold tracking-tight text-slate-900">Loading income trends...</p>
                    <p id="adminInsight12MonthsText" class="mt-2 text-[0.84rem] leading-relaxed text-slate-600">Preparing the last 12 months summary.</p>
                </div>
                <div class="flex min-w-0 flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-[0.68rem] font-semibold uppercase tracking-[0.08em] text-slate-600">Next steps</h3>
                    <div class="flex items-start gap-2.5 text-[0.78rem] leading-relaxed text-slate-700"><x-lucide-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-green-700" /><span id="adminInsight12MonthsStep1">Open Reports to see which services bring in the most.</span></div>
                    <div class="flex items-start gap-2.5 text-[0.78rem] leading-relaxed text-slate-700"><x-lucide-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-green-700" /><span id="adminInsight12MonthsStep2">Compare this month's final total with last month's.</span></div>
                </div>
            </div>
        </section>

        {{-- ── Charts (not clickable, so hovering a chart never navigates by accident) ── --}}
        <div class="grid gap-4 grid-cols-1 lg:grid-cols-[1.6fr_1fr]">
            <div class="{{ $cardBase }} p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-[0.95rem] font-semibold text-slate-900">Appointments per day</h2>
                        <p class="text-xs text-slate-500">Last 14 days</p>
                    </div>
                    <button type="button" class="{{ $linkBtn }}" data-nav-url="{{ route('dashboard', ['role' => 'admin', 'section' => 'appointments']) }}">View all</button>
                </div>
                <div class="mt-2 mb-1 flex items-baseline gap-2">
                    <span id="adminApptTotal" class="text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</span>
                    <span class="text-xs font-medium text-slate-500">total appointments</span>
                </div>
                <div id="adminAppointmentsPerDayChart" class="relative w-full h-[230px]"><div class="skeleton w-full h-full"></div></div>
            </div>

            <div class="{{ $cardBase }} p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-[0.95rem] font-semibold text-slate-900">Income per month</h2>
                        <p class="text-xs text-slate-500">Last 12 months, paid transactions only</p>
                    </div>
                    <button type="button" class="{{ $linkBtn }}" data-nav-url="{{ route('dashboard', ['role' => 'admin', 'section' => 'reports']) }}">View reports</button>
                </div>
                <div class="mt-2 mb-1 flex items-baseline gap-2">
                    <span id="adminRevTotal" class="text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</span>
                    <span class="text-xs font-medium text-slate-500">total income</span>
                </div>
                <div id="adminRevenuePerMonthChart" class="relative w-full h-[230px]"><div class="skeleton w-full h-full"></div></div>
            </div>
        </div>

        <script>
            // Chart renderers - called after fresh overview data arrives (see initAdminOverview).
            (function () {
                var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                var MONTHS_FULL = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                var TEXT = '#64748b';
                var GRID = '#e2e8f0';

                function toNum(v) { var n = typeof v === 'number' ? v : parseFloat(v || '0'); return isFinite(n) ? n : 0; }
                function esc(s) {
                    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                }
                function niceAxis(maxValue, targetTicks) {
                    var max = Math.max(1, Math.ceil(maxValue));
                    var steps = [1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000, 2500, 5000, 10000, 20000, 25000, 50000, 100000, 200000, 250000, 500000];
                    var raw = max / Math.max(1, targetTicks), step = steps[steps.length - 1];
                    for (var i = 0; i < steps.length; i++) { if (steps[i] >= raw) { step = steps[i]; break; } }
                    return { step: step, top: Math.ceil(max / step) * step };
                }
                function compactMoney(v) {
                    var n = toNum(v);
                    if (n >= 1000000) return '₱' + (n / 1000000).toFixed(n % 1000000 === 0 ? 0 : 1) + 'M';
                    if (n >= 1000) return '₱' + (n / 1000).toFixed(n % 1000 === 0 ? 0 : 1) + 'k';
                    return '₱' + n.toLocaleString('en-US');
                }
                function fullMoney(v) { return '₱' + toNum(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
                function parts3(label) { return /^(\d{4})-(\d{2})(?:-(\d{2}))?/.exec(String(label || '')); }
                function shortDay(l) { var m = parts3(l); return m && m[3] ? MONTHS[parseInt(m[2], 10) - 1] + ' ' + m[3] : String(l || ''); }
                function shortMonth(l) { var m = parts3(l); return m ? MONTHS[parseInt(m[2], 10) - 1] : String(l || ''); }
                function longDay(l) { var m = parts3(l); return m && m[3] ? MONTHS_FULL[parseInt(m[2], 10) - 1] + ' ' + parseInt(m[3], 10) + ', ' + m[1] : String(l || ''); }
                function longMonth(l) { var m = parts3(l); return m ? MONTHS_FULL[parseInt(m[2], 10) - 1] + ' ' + m[1] : String(l || ''); }
                function labelIndexes(count, target) {
                    if (count <= 0) return [];
                    var stride = Math.max(1, Math.ceil(count / Math.max(1, target))), out = [];
                    for (var i = 0; i < count; i += stride) out.push(i);
                    var last = out[out.length - 1];
                    if (last !== count - 1) { if (count - 1 - last < stride / 2) out[out.length - 1] = count - 1; else out.push(count - 1); }
                    return out;
                }
                function hoverBand(x, y, width, height, tipLabel, tipValue) {
                    return '<rect class="admin-chart-hit" x="' + x.toFixed(2) + '" y="' + y.toFixed(2) + '" width="' + Math.max(1, width).toFixed(2) + '" height="' + height.toFixed(2) +
                        '" fill="transparent" data-tip-label="' + esc(tipLabel) + '" data-tip-value="' + esc(tipValue) + '" />';
                }
                function emptyStateSvg(w, h, message) {
                    return '<svg viewBox="0 0 ' + w + ' ' + h + '" class="w-full h-full" role="img" aria-label="' + esc(message) + '">' +
                        '<rect x="0.5" y="0.5" width="' + (w - 1) + '" height="' + (h - 1) + '" rx="12" fill="#f8fafc" stroke="' + GRID + '" />' +
                        '<text x="' + (w / 2) + '" y="' + (h / 2) + '" text-anchor="middle" font-size="12" fill="' + TEXT + '">' + esc(message) + '</text></svg>';
                }

                // One delegated tooltip per container (property handlers so re-renders never stack).
                function attachHover(container) {
                    var tip = container.querySelector('.admin-chart-tip');
                    if (!tip) {
                        tip = document.createElement('div');
                        tip.className = 'admin-chart-tip';
                        tip.style.cssText = 'position:absolute;display:none;pointer-events:none;z-index:20;background:#16a34a;color:#fff;border-radius:10px;padding:6px 10px;' +
                            'font-size:0.72rem;line-height:1.35;font-weight:600;white-space:nowrap;box-shadow:0 10px 30px rgba(22,163,74,0.35)';
                        container.appendChild(tip);
                    }
                    function hitFrom(e) { return (e.target && e.target.closest) ? e.target.closest('.admin-chart-hit') : null; }
                    function place(e) {
                        var c = container.getBoundingClientRect(), x = e.clientX - c.left, y = e.clientY - c.top;
                        tip.style.left = Math.max(4, Math.min(x - tip.offsetWidth / 2, c.width - tip.offsetWidth - 4)) + 'px';
                        tip.style.top = Math.max(4, y - tip.offsetHeight - 10) + 'px';
                    }
                    function show(e) {
                        var hit = hitFrom(e);
                        if (!hit || !container.contains(hit)) return;
                        tip.innerHTML = '<div style="opacity:0.8;font-weight:500">' + (hit.getAttribute('data-tip-label') || '') + '</div><div>' + (hit.getAttribute('data-tip-value') || '') + '</div>';
                        tip.style.display = 'block';
                        place(e);
                    }
                    container.onmouseover = show;
                    container.onclick = function (e) {
                        var hit = hitFrom(e);
                        if (!hit || !container.contains(hit)) return;
                        if (e.stopPropagation) e.stopPropagation();
                        show(e);
                    };
                    container.onmousemove = function (e) { if (tip.style.display === 'block') place(e); };
                    container.onmouseout = function (e) {
                        var next = e.relatedTarget;
                        if (next && next.closest && next.closest('.admin-chart-hit')) return;
                        tip.style.display = 'none';
                    };
                }

                // Dashed horizontal grid, no baseline emphasis (matches the reference)
                function drawAxis(parts, o) {
                    var tickCount = Math.max(1, Math.round(o.top / o.step));
                    for (var t = 0; t <= tickCount; t++) {
                        var v = t * o.step, y = o.yFor(v);
                        parts.push('<line x1="' + o.padL + '" y1="' + y.toFixed(2) + '" x2="' + (o.w - o.padR) + '" y2="' + y.toFixed(2) + '" stroke="' + GRID + '" stroke-dasharray="' + (t === 0 ? '0' : '4 4') + '" />');
                        parts.push('<text x="' + (o.padL - 8) + '" y="' + (y + 4).toFixed(2) + '" text-anchor="end" font-size="11" fill="' + TEXT + '">' + esc(o.fmt(v)) + '</text>');
                    }
                }

                function finish(container, w, h, parts, aria) {
                    container.innerHTML = '<svg viewBox="0 0 ' + w + ' ' + h + '" class="w-full h-full" role="img" aria-label="' + esc(aria) + '">' + parts.join('') + '</svg>';
                    attachHover(container);
                }

                // Catmull-Rom -> cubic bezier so the line is smooth; y is clamped to the
                // baseline so the curve never dips below zero.
                function smoothPath(pts, baseY) {
                    var d = 'M' + pts[0][0].toFixed(2) + ',' + pts[0][1].toFixed(2);
                    for (var i = 0; i < pts.length - 1; i++) {
                        var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
                        var c1y = Math.min(baseY, p1[1] + (p2[1] - p0[1]) / 6), c2y = Math.min(baseY, p2[1] - (p3[1] - p1[1]) / 6);
                        d += ' C' + (p1[0] + (p2[0] - p0[0]) / 6).toFixed(2) + ',' + c1y.toFixed(2) + ' ' + (p2[0] - (p3[0] - p1[0]) / 6).toFixed(2) + ',' + c2y.toFixed(2) + ' ' + p2[0].toFixed(2) + ',' + p2[1].toFixed(2);
                    }
                    return d;
                }

                window.renderAdminLineChart = function (container, labels, values, color, emptyMessage) {
                    if (!container) return;
                    var w = 560, h = 230, padL = 40, padR = 14, padT = 14, padB = 30;
                    var innerW = w - padL - padR, innerH = h - padT - padB, baseY = padT + innerH;
                    var series = (values || []).map(toNum), labelList = labels || [];

                    if (!series.length) {
                        container.innerHTML = emptyStateSvg(w, h, emptyMessage || 'No data available yet.');
                        return attachHover(container);
                    }
                    var maxVal = Math.max.apply(null, series.concat([0]));
                    var axis = niceAxis(maxVal, 4), top = axis.top;
                    function yFor(v) { return padT + (innerH - (v / top) * innerH); }
                    function xFor(i) { return series.length > 1 ? padL + i * (innerW / (series.length - 1)) : padL + innerW / 2; }

                    var parts = ['<defs><linearGradient id="adminApptGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity="0.22"/><stop offset="1" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>'];
                    drawAxis(parts, { top: top, step: axis.step, yFor: yFor, padL: padL, padR: padR, w: w, fmt: function (v) { return v.toLocaleString('en-US'); } });
                    labelIndexes(series.length, 5).forEach(function (idx) {
                        parts.push('<text x="' + xFor(idx).toFixed(2) + '" y="' + (baseY + 19) + '" text-anchor="middle" font-size="11" fill="' + TEXT + '">' + esc(shortDay(labelList[idx])) + '</text>');
                    });

                    if (maxVal <= 0) {
                        parts.push('<line x1="' + padL + '" y1="' + yFor(0).toFixed(2) + '" x2="' + (w - padR) + '" y2="' + yFor(0).toFixed(2) + '" stroke="' + color + '" stroke-width="2.5" stroke-dasharray="6 5" stroke-linecap="round" />');
                        parts.push('<text x="' + (padL + innerW / 2) + '" y="' + (padT + innerH / 2) + '" text-anchor="middle" font-size="12" fill="' + TEXT + '">' + esc(emptyMessage || 'No data in this range.') + '</text>');
                    } else {
                        var pts = series.map(function (v, i) { return [xFor(i), yFor(v)]; });
                        var line = series.length > 1 ? smoothPath(pts, baseY) : 'M' + pts[0][0] + ',' + pts[0][1];
                        if (series.length > 1) {
                            parts.push('<path d="' + line + ' L' + pts[pts.length - 1][0].toFixed(2) + ',' + baseY + ' L' + pts[0][0].toFixed(2) + ',' + baseY + ' Z" fill="url(#adminApptGrad)" />');
                        }
                        parts.push('<path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round" />');
                        var lp = pts[pts.length - 1];
                        parts.push('<circle cx="' + lp[0].toFixed(2) + '" cy="' + lp[1].toFixed(2) + '" r="8" fill="' + color + '" opacity="0.18" />');
                        parts.push('<circle cx="' + lp[0].toFixed(2) + '" cy="' + lp[1].toFixed(2) + '" r="4" fill="#fff" stroke="' + color + '" stroke-width="2.5" />');
                    }
                    for (var b = 0; b < series.length; b++) {
                        var left = b === 0 ? padL : (xFor(b - 1) + xFor(b)) / 2;
                        var right = b === series.length - 1 ? (w - padR) : (xFor(b) + xFor(b + 1)) / 2;
                        parts.push(hoverBand(left, padT, right - left, innerH, longDay(labelList[b]), series[b].toLocaleString('en-US') + ' appointment' + (series[b] === 1 ? '' : 's')));
                    }
                    finish(container, w, h, parts, 'Line chart of appointments per day for the last ' + series.length + ' days');
                };

                window.renderAdminBarChart = function (container, labels, values, color, emptyMessage) {
                    if (!container) return;
                    var w = 440, h = 230, padL = 46, padR = 10, padT = 14, padB = 30;
                    var innerW = w - padL - padR, innerH = h - padT - padB, baseY = padT + innerH;
                    var series = (values || []).map(toNum), labelList = labels || [];

                    if (!series.length) {
                        container.innerHTML = emptyStateSvg(w, h, emptyMessage || 'No data available yet.');
                        return attachHover(container);
                    }
                    var maxVal = Math.max.apply(null, series.concat([0]));
                    var axis = niceAxis(maxVal, 4), top = axis.top;
                    function yFor(v) { return padT + (innerH - (v / top) * innerH); }

                    var parts = [];
                    drawAxis(parts, { top: top, step: axis.step, yFor: yFor, padL: padL, padR: padR, w: w, fmt: compactMoney });
                    var slot = innerW / series.length, barW = Math.min(26, Math.max(3, slot * 0.6));
                    series.forEach(function (v, i) {
                        var barH = (v / top) * innerH;
                        if (barH <= 0) return;
                        // The newest month is the solid one; earlier months are softer.
                        parts.push('<rect x="' + (padL + i * slot + (slot - barW) / 2).toFixed(2) + '" y="' + yFor(v).toFixed(2) + '" width="' + barW.toFixed(2) +
                            '" height="' + barH.toFixed(2) + '" rx="6" fill="' + color + '" opacity="' + (i === series.length - 1 ? 1 : 0.4) + '" />');
                    });
                    labelIndexes(series.length, 6).forEach(function (idx) {
                        parts.push('<text x="' + (padL + idx * slot + slot / 2).toFixed(2) + '" y="' + (baseY + 19) + '" text-anchor="middle" font-size="11" fill="' + TEXT + '">' + esc(shortMonth(labelList[idx])) + '</text>');
                    });
                    if (maxVal <= 0) {
                        parts.push('<text x="' + (padL + innerW / 2) + '" y="' + (padT + innerH / 2) + '" text-anchor="middle" font-size="12" fill="' + TEXT + '">' + esc(emptyMessage || 'No data in this range.') + '</text>');
                    }
                    series.forEach(function (v, i) {
                        parts.push(hoverBand(padL + i * slot, padT, slot, innerH, longMonth(labelList[i]), fullMoney(v)));
                    });
                    finish(container, w, h, parts, 'Bar chart of income per month for the last ' + series.length + ' months');
                };
            })();
        </script>

        {{-- ── Recent activity ── --}}
        <div class="{{ $cardBase }} overflow-hidden">
            <div class="flex items-start justify-between gap-3 px-4 sm:px-5 py-4">
                <div>
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Recent activity</h2>
                    <p class="text-xs text-slate-500">The latest actions recorded in the audit log.</p>
                </div>
                <button type="button" class="{{ $linkBtn }}" data-nav-url="{{ route('dashboard', ['role' => 'admin', 'section' => 'logs']) }}">Open logs</button>
            </div>
            <div class="px-3 sm:px-4 overflow-x-auto scrollbar-hidden">
                <table id="adminRecentActivitiesTable" class="min-w-full text-left text-xs text-slate-600">
                    <thead>
                        {{-- A marked line under the head is what separates it from
                             the rows; the row dividers use the app's `line` tier
                             rather than slate-100, which was too faint to read. --}}
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            <th class="py-2.5 px-3 font-semibold rounded-l-lg">User</th>
                            <th class="py-2.5 px-3 font-semibold">Action</th>
                            <th class="py-2.5 px-3 font-semibold hidden md:table-cell">Record</th>
                            <th class="py-2.5 px-3 font-semibold text-right rounded-r-lg">When</th>
                        </tr>
                    </thead>
                    <tbody id="adminRecentActivitiesBody">
                        @for ($i = 0; $i < 8; $i++)
                        <tr class="border-b border-line">
                            <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-8 h-8 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>
                            <td class="py-3 px-3"><span class="skeleton h-3 w-36"></span></td>
                            <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-20"></span></td>
                            <td class="py-3 px-3"><span class="skeleton h-3 w-24 ml-auto"></span></td>
                        </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                <span id="adminRecentActivitiesCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                <div id="adminRecentActivitiesPagination" class="flex items-center gap-1.5"></div>
            </div>
        </div>

<script>
// Data-driven renderers for the overview. initAdminOverview() runs on every shell show.
(function () {
    var page = { perPage: 8, current: 1, rows: [] };
    var overviewRequestToken = 0;

    function numberFormat(n) { return Number(n || 0).toLocaleString('en-US'); }
    function moneyFormat(n) { return '₱' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function escapeHtml(s) {
        return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function setMetric(id, text) { var el = document.getElementById(id); if (el) el.textContent = text; }
    function sum(arr) { return (arr || []).reduce(function (a, v) { return a + (parseFloat(v) || 0); }, 0); }
    function mean(arr) { return arr && arr.length ? sum(arr) / arr.length : null; }
    function formatAverage(value) {
        var rounded = Math.round(value * 10) / 10;
        return rounded % 1 === 0 ? String(rounded) : rounded.toFixed(1);
    }
    function parseDayLabel(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value || ''));
        return match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]), 12) : null;
    }
    function formatInsightDay(value) {
        var date = parseDayLabel(value);
        return date ? new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'short', day: 'numeric' }).format(date) : '';
    }
    function formatInsightMonth(value) {
        var match = /^(\d{4})-(\d{2})$/.exec(String(value || ''));
        if (!match) return String(value || '');
        return new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' }).format(new Date(Number(match[1]), Number(match[2]) - 1, 1, 12));
    }
    function setClinicInsightContent(period, headline, text, steps) {
        var prefix = period === 'today' ? 'Today' : (period === '14days' ? '14Days' : '12Months');
        setMetric('adminInsight' + prefix + 'Headline', headline);
        setMetric('adminInsight' + prefix + 'Text', text);
        setMetric('adminInsight' + prefix + 'Step1', steps[0]);
        setMetric('adminInsight' + prefix + 'Step2', steps[1]);
    }
    function updateClinicInsights(data) {
        var metrics = data && data.metrics ? data.metrics : {};
        var charts = data && data.charts ? data.charts : {};
        var appointments = charts.appointmentsPerDay || {};
        var appointmentLabels = Array.isArray(appointments.labels) ? appointments.labels : [];
        var appointmentValues = Array.isArray(appointments.values) ? appointments.values.map(function (value) { return parseFloat(value) || 0; }) : [];
        var todayAppointments = Math.max(0, parseInt(metrics.appointmentsToday, 10) || 0);
        var doctorCount = Math.max(0, parseInt(metrics.doctorCount, 10) || 0);
        var todayIncome = parseFloat(metrics.revenueToday) || 0;
        var usualAppointments = mean(appointmentValues);
        var todayHeadline = todayAppointments === 0
            ? 'No appointments recorded today.'
            : (usualAppointments !== null && todayAppointments > usualAppointments ? 'A busy day: ' : 'Today: ') +
                numberFormat(todayAppointments) + ' appointment' + (todayAppointments === 1 ? '' : 's') +
                (doctorCount > 0 ? ' for ' + numberFormat(doctorCount) + ' registered doctor' + (doctorCount === 1 ? '' : 's') + '.' : '.');
        var todayDetails = [];
        if (usualAppointments !== null) {
            var difference = todayAppointments - usualAppointments;
            if (Math.abs(difference) < 0.5) {
                todayDetails.push('That is close to the 14-day average of ' + formatAverage(usualAppointments) + ' appointments a day.');
            } else {
                todayDetails.push('That is about ' + formatAverage(Math.abs(difference)) + ' ' + (difference > 0 ? 'above' : 'below') +
                    ' the 14-day average of ' + formatAverage(usualAppointments) + ' appointments a day.');
            }
        } else {
            todayDetails.push('There is not enough recent appointment data to establish a daily average yet.');
        }
        if (doctorCount > 0 && todayAppointments > 0) {
            todayDetails.push('That works out to about ' + formatAverage(todayAppointments / doctorCount) + ' appointments per registered doctor.');
        }
        if (todayAppointments > 0) {
            todayDetails.push('Income collected today is ' + moneyFormat(todayIncome) + ', about ' + moneyFormat(todayIncome / todayAppointments) + ' per appointment.');
        } else {
            todayDetails.push('Income collected today is ' + moneyFormat(todayIncome) + '.');
        }
        setClinicInsightContent('today', todayHeadline, todayDetails.join(' '), [
            "Confirm today's scheduled doctors can cover the appointment load.",
            'Check queue settings if waiting times grow.'
        ]);

        var weekdayValues = [];
        var weekendValues = [];
        var busiest = null;
        var fourteenDayTotal = 0;
        appointmentValues.forEach(function (value, index) {
            var dateLabel = appointmentLabels[index];
            var date = parseDayLabel(dateLabel);
            fourteenDayTotal += value;
            if (date) {
                (date.getDay() === 0 || date.getDay() === 6 ? weekendValues : weekdayValues).push(value);
                if (!busiest || value > busiest.value) busiest = { label: dateLabel, value: value };
            }
        });
        var weekdayAverage = mean(weekdayValues);
        var weekendAverage = mean(weekendValues);
        var fourteenDayHeadline = fourteenDayTotal > 0
            ? numberFormat(fourteenDayTotal) + ' appointments in the last 14 days' +
                (weekdayAverage !== null && weekendAverage !== null && weekdayAverage > weekendAverage ? ', mostly on weekdays.' : '.')
            : 'No appointments were recorded in the last 14 days.';
        var fourteenDayDetails = [];
        if (weekdayAverage !== null && weekendAverage !== null) {
            fourteenDayDetails.push('Weekdays average ' + formatAverage(weekdayAverage) + ' appointments a day and weekends average ' + formatAverage(weekendAverage) + '.');
        }
        if (busiest && busiest.value > 0) {
            fourteenDayDetails.push(formatInsightDay(busiest.label) + ' was the busiest day with ' + numberFormat(busiest.value) + ' appointments.');
        } else {
            fourteenDayDetails.push('Keep monitoring daily activity as new appointments are recorded.');
        }
        setClinicInsightContent('14days', fourteenDayHeadline, fourteenDayDetails.join(' '), [
            weekdayAverage !== null && weekendAverage !== null && weekendAverage < weekdayAverage
                ? 'Review whether weekend hours match the lower appointment demand.'
                : 'Keep weekend staffing aligned with the appointment volume.',
            busiest && busiest.value > 0
                ? 'Use ' + formatInsightDay(busiest.label) + "'s peak when planning doctor schedules."
                : 'Use the daily appointment chart to guide doctor scheduling.'
        ]);

        var revenue = charts.revenuePerMonth || {};
        var revenueLabels = Array.isArray(revenue.labels) ? revenue.labels : [];
        var revenueValues = Array.isArray(revenue.values) ? revenue.values.map(function (value) { return parseFloat(value) || 0; }) : [];
        var twelveMonthTotal = sum(revenueValues);
        var firstMonthIndex = 0;
        var lastCompleteMonthIndex = Math.max(0, revenueValues.length - 2);
        var currentMonthIndex = revenueValues.length - 1;
        var firstMonth = formatInsightMonth(revenueLabels[firstMonthIndex]);
        var lastCompleteMonth = formatInsightMonth(revenueLabels[lastCompleteMonthIndex]);
        var currentMonth = formatInsightMonth(revenueLabels[currentMonthIndex]);
        var firstMonthIncome = revenueValues[firstMonthIndex] || 0;
        var lastCompleteIncome = revenueValues[lastCompleteMonthIndex] || 0;
        var currentMonthIncome = revenueValues[currentMonthIndex] || 0;
        var incomeChange = firstMonthIncome > 0 ? ((lastCompleteIncome - firstMonthIncome) / firstMonthIncome) * 100 : null;
        var currentMonthPaceText = '';
        var asOfDate = appointmentLabels.length ? parseDayLabel(appointmentLabels[appointmentLabels.length - 1]) : null;
        var currentMonthMatch = /^(\d{4})-(\d{2})$/.exec(String(revenueLabels[currentMonthIndex] || ''));
        if (asOfDate && currentMonthMatch &&
            asOfDate.getFullYear() === Number(currentMonthMatch[1]) &&
            asOfDate.getMonth() + 1 === Number(currentMonthMatch[2])) {
            var elapsedDays = asOfDate.getDate();
            var daysInMonth = new Date(Number(currentMonthMatch[1]), Number(currentMonthMatch[2]), 0).getDate();
            if (elapsedDays > 0 && daysInMonth > 0) {
                var projectedIncome = currentMonthIncome * daysInMonth / elapsedDays;
                var paceDescription = 'at the current pace, projected income is ' + moneyFormat(projectedIncome);
                if (lastCompleteIncome > 0) {
                    var paceRatio = projectedIncome / lastCompleteIncome;
                    paceDescription += paceRatio >= 0.9 && paceRatio <= 1.1
                        ? ', close to ' + lastCompleteMonth
                        : (paceRatio > 1.1 ? ', above ' : ', below ') + lastCompleteMonth;
                }
                currentMonthPaceText = ' After ' + elapsedDays + ' days, it is ' + paceDescription + '.';
            }
        }
        var twelveMonthHeadline;
        if (!revenueValues.length) {
            twelveMonthHeadline = 'Income data is unavailable for the last 12 months.';
        } else if (incomeChange === null) {
            twelveMonthHeadline = twelveMonthTotal > 0
                ? 'Paid transaction income has grown since ' + firstMonth + '.'
                : 'No paid transaction income was recorded in the last 12 months.';
        } else if (Math.abs(incomeChange) < 0.5) {
            twelveMonthHeadline = 'Income is holding steady since ' + firstMonth + '.';
        } else {
            twelveMonthHeadline = 'Income is ' + (incomeChange > 0 ? 'up' : 'down') + ' about ' + formatAverage(Math.abs(incomeChange)) + '% since ' + firstMonth + '.';
        }
        var twelveMonthDetails = revenueValues.length > 1
            ? 'Paid transactions recorded ' + moneyFormat(firstMonthIncome) + ' in ' + firstMonth + ' and ' +
                moneyFormat(lastCompleteIncome) + ' in ' + lastCompleteMonth + '. ' + currentMonth + ' has reached ' +
                moneyFormat(currentMonthIncome) + ' so far.' + currentMonthPaceText + ' The 12-month total is ' + moneyFormat(twelveMonthTotal) + '.'
            : 'The 12-month total is ' + moneyFormat(twelveMonthTotal) + '.';
        setClinicInsightContent('12months', twelveMonthHeadline, twelveMonthDetails, [
            'Open Reports to see which services contribute most to income.',
            "Compare this month's final total with last month's once the month closes."
        ]);
    }
    function setClinicInsightPeriod(period) {
        var tabs = document.querySelectorAll('#adminClinicInsights [data-insight-tab]');
        var panels = document.querySelectorAll('#adminClinicInsights [data-insight-panel]');
        Array.prototype.forEach.call(tabs, function (tab) {
            var selected = tab.getAttribute('data-insight-tab') === period;
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            tab.tabIndex = selected ? 0 : -1;
            tab.className = 'rounded-lg px-3.5 py-2.5 text-[0.78rem] font-semibold whitespace-nowrap ' +
                (selected ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900');
        });
        Array.prototype.forEach.call(panels, function (panel) {
            panel.classList.toggle('hidden', panel.getAttribute('data-insight-panel') !== period);
        });
    }
    function showClinicInsightsError() {
        ['today', '14days', '12months'].forEach(function (period) {
            setClinicInsightContent(period, 'Clinic insights unavailable', 'The dashboard could not load data for this period. Refresh to try again.', [
                'Use the dashboard refresh button to reload clinic data.',
                'Check the connection and try again later.'
            ]);
        });
    }
    function humanTable(name) {
        var v = String(name || '').replace(/_/g, ' ').trim();
        return v ? v.charAt(0).toUpperCase() + v.slice(1) : '';
    }
    function initials(email) {
        var words = String(email || '').split(/[\s@._-]+/).filter(Boolean);
        return (words.slice(0, 2).map(function (w) { return w.charAt(0); }).join('') || '?').toUpperCase();
    }
    // Display name for an account, falling back to the address when the record
    // carries no name at all.
    function userName(u) {
        if (!u) return '';
        var parts = [u.firstname, u.middlename, u.lastname].filter(function (p) {
            return p != null && String(p).trim() !== '';
        });
        return parts.length ? parts.join(' ').trim() : String(u.email || '');
    }
    // A link to an account's profile. Administrators are linked to their audit
    // trail instead: reading a log entry must not hand out somebody's whole
    // profile, and for an admin the trail is the only part that is theirs.
    function accountLink(user, label) {
        if (!user || user.user_id == null || typeof window.userProfileLink !== 'function') return '';
        var isAdmin = String(user.role || '').toLowerCase() === 'admin';
        return window.userProfileLink(user, user.role, label, '', isAdmin) || '';
    }
    // The role belongs beside the account: an entry that reads only
    // "admin2@test.com" leaves the reader guessing what that account is.
    function roleSuffix(role) {
        var key = String(role == null ? '' : role).trim().toLowerCase();
        if (!key) return '';
        var label = key.replace(/_/g, ' ').replace(/\b[a-z]/g, function (c) { return c.toUpperCase(); });
        return ' <span class="text-[0.7rem] font-medium text-slate-400">(' + escapeHtml(label) + ')</span>';
    }
    function setFooter(text) { var el = document.getElementById('adminRecentActivitiesCount'); if (el) el.textContent = text; }

    function activityMessage(title, body, retry) {
        var tbody = document.getElementById('adminRecentActivitiesBody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="4" class="py-12 text-center"><div class="flex flex-col items-center gap-2 px-4">' +
            '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
            '<div class="text-[0.78rem] text-slate-500 max-w-xs">' + body + '</div>' +
            (retry ? '<button type="button" data-overview-retry class="mt-2 inline-flex items-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700">Try again</button>' : '') +
            '</div></td></tr>';
        var pag = document.getElementById('adminRecentActivitiesPagination');
        if (pag) pag.innerHTML = '';
        setFooter('');
    }

    function rowHtml(log) {
        var email = log.user_email ? String(log.user_email) : '';
        var role = log.user_role ? String(log.user_role).toLowerCase() : '';
        var userCell;
        if (!email) {
            userCell = '<span class="text-slate-500">System</span>';
        } else {
            userCell = (accountLink({ user_id: log.user_id, email: email, role: role }, email) || escapeHtml(email)) + roleSuffix(role);
        }
        // When the record is an account, name it instead of printing the table
        // it lives in - "Users #12" tells the reader nothing. The id stays
        // beside it so two people with one name stay told apart.
        var recordUser = log.record_user || null;
        var recordName = userName(recordUser);
        var record;
        if (recordUser && recordName) {
            record = (accountLink(recordUser, recordName) || escapeHtml(recordName)) + roleSuffix(recordUser.role) +
                ' <span class="text-slate-400">#' + escapeHtml(recordUser.user_id) + '</span>';
        } else if (log.table_name || log.record_id != null) {
            record = escapeHtml(humanTable(log.table_name)) + (log.record_id != null ? ' <span class="text-slate-400">#' + escapeHtml(log.record_id) + '</span>' : '');
        } else {
            record = '<span class="text-slate-400">-</span>';
        }

        return '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
            '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                '<span class="w-8 h-8 shrink-0 rounded-full bg-green-50 text-green-700 text-[0.68rem] font-semibold flex items-center justify-center">' + (email ? escapeHtml(initials(email)) : 'S') + '</span>' +
                '<span class="text-[0.8rem] font-semibold text-slate-800 truncate max-w-[220px]">' + userCell + '</span>' +
            '</div></td>' +
            '<td class="py-3 px-3 text-[0.8rem] text-slate-700">' + escapeHtml(log.action || 'Action') + '</td>' +
            '<td class="py-3 px-3 text-[0.78rem] text-slate-600 hidden md:table-cell whitespace-nowrap">' + record + '</td>' +
            '<td class="py-3 px-3 text-[0.78rem] text-slate-500 text-right whitespace-nowrap">' + escapeHtml(log.created_at || '-') + '</td>' +
            '</tr>';
    }

    function renderActivityPage() {
        var tbody = document.getElementById('adminRecentActivitiesBody');
        var pag = document.getElementById('adminRecentActivitiesPagination');
        if (!tbody || !pag) return;

        var total = page.rows.length;
        var pages = Math.max(1, Math.ceil(total / page.perPage));
        page.current = Math.min(Math.max(1, page.current), pages);
        var start = (page.current - 1) * page.perPage;
        var end = Math.min(start + page.perPage, total);

        tbody.innerHTML = page.rows.slice(start, end).map(rowHtml).join('');
        setFooter('Showing ' + (start + 1) + '–' + end + ' of ' + total + ' recent actions');

        if (pages <= 1) { pag.innerHTML = ''; return; }

        var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors ';
        var on = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer';
        var off = base + 'border-slate-200 bg-white text-slate-300 cursor-default';
        var act = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]';
        var first = Math.max(1, page.current - 2), last = Math.min(pages, first + 4);
        first = Math.max(1, last - 4);

        var html = '<button type="button" class="' + (page.current === 1 ? off : on) + '" data-act-page="prev"' + (page.current === 1 ? ' disabled' : '') + '>‹ Prev</button>';
        for (var i = first; i <= last; i++) {
            html += '<button type="button" class="' + (i === page.current ? act : on) + '" data-act-page="' + i + '"' + (i === page.current ? ' aria-current="page"' : '') + '>' + i + '</button>';
        }
        html += '<button type="button" class="' + (page.current === pages ? off : on) + '" data-act-page="next"' + (page.current === pages ? ' disabled' : '') + '>Next ›</button>';
        pag.innerHTML = html;
    }

    function renderActivityRows(logs) {
        page.rows = logs || [];
        page.current = 1;
        if (!page.rows.length) {
            activityMessage('No activity yet', 'Actions taken in the system will show up here.', false);
            return;
        }
        renderActivityPage();
    }

    function loadFailed() {
        ['adminMetricPatientCount', 'adminMetricDoctorCount', 'adminMetricAppointmentsToday', 'adminMetricRevenueToday'].forEach(function (id) { setMetric(id, '-'); });
        setMetric('adminApptTotal', '-');
        setMetric('adminRevTotal', '-');
        showClinicInsightsError();
        ['adminAppointmentsPerDayChart', 'adminRevenuePerMonthChart'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.innerHTML = '<div class="w-full h-full rounded-xl bg-slate-50 flex items-center justify-center text-[0.78rem] text-slate-500">Could not load this chart.</div>';
        });
        activityMessage('Could not load the dashboard', 'Check your connection and try again.', true);
    }

    function navigate(url) {
        if (!url) return;
        if (typeof window.navigateSpa === 'function') window.navigateSpa(url);
        else window.location.href = url;
    }

    function loadOverview() {
        if (typeof window.fetchDashboardData !== 'function') { loadFailed(); return; }
        var btn = document.getElementById('adminOverviewRefresh');
        var icon = btn ? btn.querySelector('svg') : null;
        if (icon) icon.classList.add('animate-spin');

        // Only the newest call may touch the DOM.
        var token = ++overviewRequestToken;

        window.fetchDashboardData('overview').then(function (body) {
            if (token !== overviewRequestToken) return;
            if (!body || !body.ok || !body.data) { loadFailed(); return; }
            var d = body.data;

            if (d.metrics) {
                setMetric('adminMetricPatientCount', numberFormat(d.metrics.patientCount));
                setMetric('adminMetricDoctorCount', numberFormat(d.metrics.doctorCount));
                setMetric('adminMetricAppointmentsToday', numberFormat(d.metrics.appointmentsToday));
                setMetric('adminMetricRevenueToday', moneyFormat(d.metrics.revenueToday));
            }

            if (d.charts) {
                var appt = d.charts.appointmentsPerDay || { labels: [], values: [] };
                var rev = d.charts.revenuePerMonth || { labels: [], values: [] };
                if (window.renderAdminLineChart) {
                    window.renderAdminLineChart(document.getElementById('adminAppointmentsPerDayChart'), appt.labels || [], appt.values || [], '#16a34a', 'No appointments in the last 14 days.');
                }
                if (window.renderAdminBarChart) {
                    window.renderAdminBarChart(document.getElementById('adminRevenuePerMonthChart'), rev.labels || [], rev.values || [], '#16a34a', 'No paid transactions in the last 12 months.');
                }
                // Period totals are now the big number on each chart card
                setMetric('adminApptTotal', numberFormat(sum(appt.values)));
                setMetric('adminRevTotal', moneyFormat(sum(rev.values)));
            }

            updateClinicInsights(d);
            renderActivityRows(d.recentAuditLogs || []);
        }).catch(function () {
            if (token !== overviewRequestToken) return;
            loadFailed();
        }).finally(function () {
            if (token !== overviewRequestToken) return;
            if (icon) icon.classList.remove('animate-spin');
        });
    }

    window.initAdminOverview = function () {
        // Property handlers (not addEventListener) so re-running on an SPA cache hit cannot double-navigate.
        var anchor = document.getElementById('adminOverviewRefresh');
        var overviewRoot = anchor ? anchor.closest('div.space-y-5') : null;
        (overviewRoot || document).querySelectorAll('[data-nav-url]').forEach(function (el) {
            el.onclick = function (event) {
                var inner = event.target.closest('button, a, select, input, textarea, label');
                if (inner && inner !== el) return;
                navigate(el.getAttribute('data-nav-url'));
            };
            el.onkeydown = function (event) {
                if (event.target !== el || el.tagName === 'BUTTON') return;
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                navigate(el.getAttribute('data-nav-url'));
            };
        });

        var refresh = document.getElementById('adminOverviewRefresh');
        if (refresh) refresh.onclick = loadOverview;

        var insightTabs = Array.prototype.slice.call(document.querySelectorAll('#adminClinicInsights [data-insight-tab]'));
        insightTabs.forEach(function (tab, index) {
            tab.onclick = function () { setClinicInsightPeriod(tab.getAttribute('data-insight-tab')); };
            tab.onkeydown = function (event) {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
                event.preventDefault();
                var direction = event.key === 'ArrowRight' ? 1 : -1;
                var nextIndex = (index + direction + insightTabs.length) % insightTabs.length;
                var nextTab = insightTabs[nextIndex];
                setClinicInsightPeriod(nextTab.getAttribute('data-insight-tab'));
                nextTab.focus();
            };
        });
        setClinicInsightPeriod('today');

        var pag = document.getElementById('adminRecentActivitiesPagination');
        if (pag) pag.onclick = function (e) {
            var b = e.target.closest ? e.target.closest('button[data-act-page]') : null;
            if (!b || b.disabled) return;
            var p = b.getAttribute('data-act-page');
            if (p === 'prev') page.current--;
            else if (p === 'next') page.current++;
            else page.current = parseInt(p, 10) || 1;
            renderActivityPage();
        };

        var body = document.getElementById('adminRecentActivitiesBody');
        if (body) body.onclick = function (e) {
            if (e.target.closest && e.target.closest('[data-overview-retry]')) loadOverview();
        };

        loadOverview();
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.initAdminOverview);
    else window.initAdminOverview();
})();
</script>

    @else
        @php
            $title = $sectionTitles[$sectionKey] ?? 'Admin';
            $subtitle = $sectionSubtitles[$sectionKey] ?? 'Administrative workspace';
            $known = isset($sectionTitles[$sectionKey]);

            if ($sectionKey === 'patient-records' && request()->filled('barangay_id')) {
                $barangayScopeName = trim((string) request('barangay_name', ''));
                $title = 'Patients in '.($barangayScopeName !== '' ? $barangayScopeName : 'this Barangay');
                $subtitle = 'Patients registered in this barangay. Use Back to return to Statistics.';
            } elseif ($sectionKey === 'patient-records' && request()->filled('from_opol')) {
                $inOpol = (string) request('from_opol') === '1';
                $title = $inOpol ? 'Patients in Opol' : 'Patients outside Opol';
                $subtitle = ($inOpol ? 'Patients registered in Opol.' : 'Patients registered outside Opol.').' Use Back to return to Statistics.';
            }
        @endphp

        {{-- Page title. The trail is written here but displayed in the header:
             app.blade.php moves this element into #headerBreadcrumbSlot, which is
             why it carries no bottom margin and is styled for the header.
             Minimal on purpose - a text separator, no icons. --}}
        <div>
            <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
                {{-- data-spa-nav rather than data-nav-url: that handler binds on
                     document, so the link keeps working once the element has been
                     moved out of the page's own click delegation. --}}
                <a href="{{ $dashUrl }}" data-spa-nav="1" class="shrink-0 font-medium text-mute rounded transition-colors hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Dashboard</a>
                <span class="shrink-0 text-slate-400" aria-hidden="true">/</span>
                {{-- Same size as the "Dashboard" link - only the weight and
                     colour lift it, so the trail stays one line of equal text. --}}
                <span class="truncate font-semibold text-ink" aria-current="page">{{ $title }}</span>
            </nav>
            <h1 class="text-[1.65rem] leading-tight font-bold tracking-tight text-slate-900 mb-1">{{ $title }}</h1>
            <p class="text-sm text-slate-500 max-w-3xl">{{ $subtitle }}</p>
        </div>

        @if ($sectionKey === 'user-management')
            @include('dashviews.admin.manage_user')
        @elseif ($sectionKey === 'doctor-management')
            @include('dashviews.admin.staff_management')
        @elseif ($sectionKey === 'services-management')
            @include('dashviews.admin.services_management')
        @elseif ($sectionKey === 'medicines-management')
            @include('dashviews.admin.medicines_management')
        @elseif ($sectionKey === 'lab-inventory')
            @include('dashviews.admin.laboratory_inventory')
        @elseif ($sectionKey === 'appointments')
            @include('dashviews.admin.appointments_view')
        @elseif ($sectionKey === 'laboratory-history')
            @include('dashviews.admin.laboratory_history')
        @elseif ($sectionKey === 'referrals')
            @include('dashviews.admin.referral_history')
        @elseif ($sectionKey === 'patient-records')
            @include('dashviews.admin.patient_records')
        @elseif ($sectionKey === 'verification-oversight')
            @include('dashviews.admin.verification_approvals')
        @elseif ($sectionKey === 'reports')
            @include('dashviews.admin.reports_analytics')
        @elseif ($sectionKey === 'statistics')
            @include('dashviews.admin.statistics_report')
        @elseif ($sectionKey === 'barangay-management')
            @include('dashviews.admin.barangay_management')
        @elseif ($sectionKey === 'chatbot-management')
            @include('dashviews.admin.chatbot_management')
        @elseif ($sectionKey === 'logs')
            @include('dashviews.admin.audit_logs')
        @elseif ($sectionKey === 'settings')
            @include('dashviews.admin.system_settings')
        @endif

        @unless ($known)
            <div class="{{ $cardBase }} py-16 px-4 text-center">
                <div class="text-sm font-semibold text-slate-700">This page does not exist</div>
                <p class="mt-1 text-[0.78rem] text-slate-500">Go back to the dashboard and pick a page from the menu.</p>
                <a href="{{ $dashUrl }}" data-nav-url="{{ $dashUrl }}" class="mt-4 inline-flex items-center h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors">Back to dashboard</a>
            </div>
        @endunless
    @endif
</div>