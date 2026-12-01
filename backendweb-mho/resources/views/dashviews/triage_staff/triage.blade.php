@php
    $metrics = $triageMetrics ?? [];
    $sectionKey = $section ?? 'overview';
    $sectionTitles = [
        'register-patient' => 'Register Patient',
        'settings-triage' => 'Settings',
    ];

    $newRegistrationsToday = (int) ($metrics['newRegistrationsToday'] ?? 0);
    $totalPatients = (int) ($metrics['totalPatients'] ?? 0);

    // Design tokens (same system as the admin / doctor dashboards)
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $chip     = 'w-9 h-9 shrink-0 rounded-[10px] flex items-center justify-center bg-brand-soft text-brand';
    $kpiChip  = 'w-11 h-11 shrink-0 rounded-xl flex items-center justify-center bg-brand-soft text-brand';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $actionTile = 'group flex items-center gap-4 min-w-0 p-4 sm:p-5 bg-white border border-slate-200/70 rounded-2xl transition-colors hover:border-green-300 hover:bg-green-50/30 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';

    $hourNow  = (int) now()->format('G');
    $greeting = $hourNow < 12 ? 'Good morning' : ($hourNow < 18 ? 'Good afternoon' : 'Good evening');
    $registerUrl = route('dashboard', ['role' => 'triage_staff', 'section' => 'register-patient', 'tab' => 'register']);
    $recordsUrl  = route('dashboard', ['role' => 'triage_staff', 'section' => 'register-patient', 'tab' => 'records']);
@endphp

<div class="space-y-6">
    @if ($sectionKey === 'overview')
        <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
            <span class="truncate font-semibold text-ink" aria-current="page">Dashboard</span>
        </nav>

        {{-- ── Page header ── --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-[1.65rem] leading-tight font-bold tracking-tight text-slate-900 mb-1">{{ $greeting }}</h1>
                <p class="text-sm text-slate-500">Triage staff workspace &middot; register patients and view patient records.</p>
            </div>
            <a href="{{ $registerUrl }}" class="{{ $btnPrimary }}">
                <x-lucide-user-plus class="w-4 h-4" />
                Register patient
            </a>
        </div>

        {{-- ── KPI cards ── --}}
        <div class="grid gap-5 grid-cols-1 sm:grid-cols-2">
            <div class="flex items-center gap-4 min-w-0 p-4 sm:p-5 {{ $cardBase }}">
                <div class="{{ $kpiChip }}"><x-lucide-user-plus class="w-5 h-5" /></div>
                <div class="min-w-0">
                    <div class="text-[0.78rem] font-medium text-mute truncate">New registrations today</div>
                    <div class="mt-0.5 text-[1.75rem] leading-none font-bold tabular-nums text-ink" id="triageMetricNewRegistrations"><span class="skeleton h-7 w-14"></span></div>
                </div>
            </div>
            <div class="flex items-center gap-4 min-w-0 p-4 sm:p-5 {{ $cardBase }}">
                <div class="{{ $kpiChip }}"><x-lucide-users class="w-5 h-5" /></div>
                <div class="min-w-0">
                    <div class="text-[0.78rem] font-medium text-mute truncate">Total patients</div>
                    <div class="mt-0.5 text-[1.75rem] leading-none font-bold tabular-nums text-ink" id="triageMetricTotalPatients"><span class="skeleton h-7 w-14"></span></div>
                </div>
            </div>
        </div>

        {{-- ── Quick actions ── --}}
        <section class="{{ $cardBase }} overflow-hidden">
            <div class="flex items-center gap-3 px-4 sm:px-5 py-4 border-b border-line">
                <div class="{{ $chip }}"><x-lucide-zap class="w-[18px] h-[18px]" /></div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold text-ink">Quick actions</h2>
                    <p class="text-[0.72rem] text-mute mt-0.5">Common triage tasks</p>
                </div>
            </div>
            <div class="p-4 sm:p-5 grid gap-5 grid-cols-1 sm:grid-cols-2">
                <a href="{{ $registerUrl }}" class="{{ $actionTile }}">
                    <div class="{{ $kpiChip }}"><x-lucide-user-plus class="w-5 h-5" /></div>
                    <div class="min-w-0">
                        <div class="text-[0.9rem] font-semibold text-ink">Register patient</div>
                        <div class="text-[0.75rem] text-mute mt-0.5">Add a new patient to the system</div>
                    </div>
                    <x-lucide-chevron-right class="ml-auto w-4 h-4 shrink-0 text-slate-300 transition-colors group-hover:text-brand" />
                </a>
                <a href="{{ $recordsUrl }}" class="{{ $actionTile }}">
                    <div class="{{ $kpiChip }}"><x-lucide-folder-open class="w-5 h-5" /></div>
                    <div class="min-w-0">
                        <div class="text-[0.9rem] font-semibold text-ink">View patient records</div>
                        <div class="text-[0.75rem] text-mute mt-0.5">Search and review existing records</div>
                    </div>
                    <x-lucide-chevron-right class="ml-auto w-4 h-4 shrink-0 text-slate-300 transition-colors group-hover:text-brand" />
                </a>
            </div>
        </section>

        <script>
            ;(function () {
                function setMetrics(values) {
                    var metricIds = {
                        newRegistrationsToday: 'triageMetricNewRegistrations',
                        totalPatients: 'triageMetricTotalPatients'
                    }
                    Object.keys(metricIds).forEach(function (key) {
                        var el = document.getElementById(metricIds[key])
                        if (!el) return
                        el.textContent = values ? Number(values[key] != null ? values[key] : 0).toLocaleString() : '—'
                    })
                }

                function initTriageOverview() {
                    if (typeof window.fetchDashboardData !== 'function') return
                    window.fetchDashboardData('overview')
                        .then(function (body) {
                            if (!body || !body.ok || !body.data) { setMetrics(null); return }
                            setMetrics(body.data.metrics || {})
                        })
                        .catch(function () { setMetrics(null) })
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initTriageOverview)
                } else {
                    initTriageOverview()
                }
            })()
        </script>
    @else
        @php
            $sectionTitle = $sectionTitles[$sectionKey] ?? 'Triage Staff workspace';
            $dashUrl = route('dashboard', ['role' => 'triage_staff']);
        @endphp
        <nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
            <a href="{{ $dashUrl }}" data-spa-nav="1" class="shrink-0 font-medium text-mute rounded transition-colors hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Dashboard</a>
            <span class="shrink-0 text-slate-400" aria-hidden="true">/</span>
            <span class="truncate font-semibold text-ink" aria-current="page">{{ $sectionTitle }}</span>
        </nav>

        @if ($sectionKey === 'register-patient')
            @include('dashviews.triage_staff.triage_register_patient')
        @elseif ($sectionKey === 'settings-triage')
            @include('dashviews.triage_staff.triage_settings')
        @endif
    @endif
</div>