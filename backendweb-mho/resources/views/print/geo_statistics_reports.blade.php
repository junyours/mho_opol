<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OPOL MHO - Geographic Statistics Report - {{ $reportPeriodLabel ?? '' }}</title>
    @vite('resources/css/app.css')
    <style>
        @page {
            margin: 12mm;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .report-shell {
                border: 0 !important;
                box-shadow: none !important;
                padding-bottom: 32px !important;
            }
            .print-page-footer {
                display: block !important;
            }
            /* A barangay table split mid-row reads as two different barangays. */
            tr { break-inside: avoid; }
            section { break-inside: auto; }
        }

        * {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
            border-color: #0f172a !important;
        }

        /* Tabular numerals keep stacked counts aligned by digit */
        .num {
            font-variant-numeric: tabular-nums;
            text-align: right;
        }

        /* Fixed column grids - never collapse to a single column in print */
        .print-cols-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .print-cols-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .print-cols-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }

        .print-page-footer {
            display: none;
            position: fixed;
            bottom: 6mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7.5pt;
            color: #777;
            z-index: 1000;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    @php
      
        $clinicName = $clinicName ?? 'OPOL PRIMARY HEALTHCARE CLINIC';
        $generatedOn = $generatedOn ?? now();
        $generatedBy = $generatedBy ?? 'Administrator';
        $reportPeriodLabel = $reportPeriodLabel ?? 'As of '.now()->format('F j, Y');
        // Report coverage chosen in the Generate report modal. "outside" prints
        // a single group instead of a barangay table.
        $reportScope = $reportScope ?? 'all';
        $reportScopeLabel = $reportScopeLabel ?? 'All patients';
        $scopeServedTotal = (int) ($scopeServedTotal ?? 0);
        $outsideScope = $reportScope === 'outside';

       
        $barangayRows = [];
        foreach (($barangayDistribution ?? []) as $row) {
            $row = (array) $row;
            if (! isset($row['barangay_name'])) {
                continue;
            }

            $barangayRows[] = [
                'name' => (string) $row['barangay_name'],
                'count' => (int) ($row['patient_count'] ?? 0),
                'official' => (bool) ($row['is_official'] ?? false),
                // The "Unassigned" row carries no barangay, so it is not part
                // of any ranking and is reported on its own line.
                'assigned' => ($row['barangay_id'] ?? null) !== null,
            ];
        }

        $assignedRows = array_values(array_filter($barangayRows, fn (array $row): bool => $row['assigned']));
        $unassignedCount = array_sum(array_column(
            array_filter($barangayRows, fn (array $row): bool => ! $row['assigned']),
            'count'
        ));

        $officialBarangays = array_values(array_filter($assignedRows, fn (array $row): bool => $row['official']));
        $otherBarangays = array_values(array_filter($assignedRows, fn (array $row): bool => ! $row['official']));

        $barangayTotal = count($assignedRows);
        // Outside-Opol patients are not counted per barangay, so their total
        // comes straight from the scope query instead of the barangay rows.
        $totalPatients = $outsideScope ? $scopeServedTotal : array_sum(array_column($assignedRows, 'count'));
        $officialTotal = array_sum(array_column($officialBarangays, 'count'));
        $otherTotal = array_sum(array_column($otherBarangays, 'count'));
        $topBarangay = $assignedRows[0] ?? null;
        $topCount = (int) ($topBarangay['count'] ?? 0);
    
        $barangaysCovered = count(array_filter($assignedRows, fn (array $row): bool => $row['count'] > 0));

      
        $shareOf = fn (int $count): string => $totalPatients > 0
            ? number_format(($count / $totalPatients) * 100, 1)
            : '0.0';

      
        $servedPayload = is_array($patientsServedPerMonth ?? null) ? $patientsServedPerMonth : [];
        $servedLabels = array_values((array) ($servedPayload['labels'] ?? []));
        $servedCounts = array_values((array) ($servedPayload['values'] ?? []));

        $servedMonths = [];
        foreach ($servedLabels as $index => $monthKey) {
            $servedMonths[] = [
                'label' => (string) $monthKey,
                'value' => (int) ($servedCounts[$index] ?? 0),
            ];
        }

        $servedValues = array_column($servedMonths, 'value');
        $servedTotal = array_sum($servedValues);
        $servedAverage = (int) round($servedTotal / max(1, count($servedMonths)));
        $servedPeak = $servedValues ? max($servedValues) : 0;
        $servedPeakIndex = $servedPeak > 0 ? array_search($servedPeak, $servedValues, true) : false;

        $monthLong = function (string $key): string {
            $time = strtotime($key.'-01');

            return $time ? date('F Y', $time) : $key;
        };

        $servedPeakLabel = $servedPeakIndex === false ? '-' : $monthLong($servedMonths[$servedPeakIndex]['label']);
    @endphp

    @unless ($embedded ?? false)
        <div class="no-print sticky top-0 z-10 bg-white/90 backdrop-blur border-b border-slate-200 px-4 py-3">
            <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
                <div class="text-sm font-semibold text-slate-900">Geographic Statistics Report</div>
                <button type="button" onclick="window.print()" class="px-3 py-2 rounded-xl bg-green-900 text-white text-[0.78rem] font-semibold hover:bg-green-800">Print / Save as PDF</button>
            </div>
        </div>
    @endunless

    <div class="max-w-7xl mx-auto p-4 md:p-6">
        <div class="report-shell bg-white border border-slate-200 rounded-3xl p-6 md:p-8">

            {{-- ===== LETTERHEAD ===== --}}
            <div class="border-b-4 border-double border-slate-900 pb-4">
                <div class="flex items-start gap-4">
                    <img src="{{ asset('images/MHOLogoV2.png') }}" alt="{{ $clinicName }} logo"
                         class="letterhead-logo w-16 h-16 object-contain flex-shrink-0 mt-0.5">

                    <div class="flex-1 min-w-0">
                        <div class="text-[0.78rem] font-semibold uppercase tracking-[0.35em] text-slate-500">
                            {{ $clinicName }}
                        </div>
                        <h1 class="mt-1 text-2xl font-bold tracking-wide text-slate-900">GEOGRAPHIC STATISTICS REPORT</h1>
                        <div class="mt-1 text-[0.78rem] text-slate-500">{{ $outsideScope ? 'Patients outside Opol served during the report period, by month' : 'Patients served during the report period, by barangay and by month' }}</div>
                    </div>
                </div>

                <div class="mt-5 print-cols-4 gap-4 text-[0.84rem]">
                    <div>
                        <div class="text-[0.72rem] uppercase tracking-widest text-slate-400">Report Period</div>
                        <div class="mt-1 font-semibold text-slate-900">{{ $reportPeriodLabel }}</div>
                    </div>
                    <div>
                        <div class="text-[0.72rem] uppercase tracking-widest text-slate-400">Coverage</div>
                        <div class="mt-1 font-semibold text-slate-900">{{ $reportScopeLabel }}</div>
                    </div>
                    <div>
                        <div class="text-[0.72rem] uppercase tracking-widest text-slate-400">Generated On</div>
                        <div class="mt-1 font-semibold text-slate-900">{{ $generatedOn->format('F j, Y') }}</div>
                        <div class="text-slate-600">{{ mho_time($generatedOn) }}</div>
                    </div>
                    <div>
                        <div class="text-[0.72rem] uppercase tracking-widest text-slate-400">Generated By</div>
                        <div class="mt-1 font-semibold text-slate-900">{{ $generatedBy }}</div>
                    </div>
                </div>
            </div>

            {{-- ===== 1. SUMMARY ===== --}}
            <section class="mt-6">
                <div class="border-b border-slate-300 pb-2">
                    <h2 class="text-sm font-bold tracking-[0.2em] text-slate-900">1. SUMMARY</h2>
                </div>
                <div class="overflow-x-auto mt-3">
                    <table class="min-w-full text-left text-[0.84rem] text-slate-700">
                        <thead>
                            <tr class="border-b border-slate-200 text-[0.72rem] uppercase tracking-widest text-slate-400">
                                <th class="py-2 pr-4 font-semibold">Metric</th>
                                <th class="py-2 pr-0 font-semibold text-right">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Total Patients Served</td>
                                <td class="py-2 pr-0 font-semibold num">{{ number_format($totalPatients) }}</td>
                            </tr>
                            @unless ($outsideScope)
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Barangays Covered</td>
                                <td class="py-2 pr-0 font-semibold">
                                    <span class="num">{{ number_format($barangaysCovered) }}</span>
                                    <span class="text-slate-500">of {{ number_format($barangayTotal) }} on file</span>
                                </td>
                            </tr>
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Official Barangays on File</td>
                                <td class="py-2 pr-0 font-semibold num">{{ number_format(count($officialBarangays)) }}</td>
                            </tr>
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Other Barangays on File</td>
                                <td class="py-2 pr-0 font-semibold num">{{ number_format(count($otherBarangays)) }}</td>
                            </tr>
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Barangay Served Most</td>
                                <td class="py-2 pr-0 font-semibold">
                                    {{ $topCount > 0 ? ($topBarangay['name'] ?? '-') : '-' }}
                                    <span class="num text-slate-500">({{ number_format($topCount) }})</span>
                                </td>
                            </tr>
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Patients Served With No Barangay On File</td>
                                <td class="py-2 pr-0 font-semibold num">{{ number_format($unassignedCount) }}</td>
                            </tr>
                            @endunless
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Months Covered</td>
                                <td class="py-2 pr-0 font-semibold num">{{ number_format(count($servedMonths)) }}</td>
                            </tr>
                            <tr class="border-b border-line">
                                <td class="py-2 pr-4">Monthly Average Served</td>
                                <td class="py-2 pr-0 font-semibold num">{{ number_format($servedAverage) }}</td>
                            </tr>
                            <tr>
                                <td class="py-2 pr-4">Peak Month</td>
                                <td class="py-2 pr-0 font-semibold">
                                    {{ $servedPeakLabel }}
                                    <span class="num text-slate-500">({{ number_format($servedPeak) }})</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- ===== 2. PATIENTS SERVED BY BARANGAY / OUTSIDE OPOL ===== --}}
            <section class="mt-6">
                <div class="border-b border-slate-300 pb-2">
                    <h2 class="text-sm font-bold tracking-[0.2em] text-slate-900">2. {{ $outsideScope ? 'PATIENTS OUTSIDE OPOL' : 'PATIENTS SERVED BY BARANGAY' }}</h2>
                </div>

                @if ($outsideScope)
                    {{-- Outside Opol is reported as one group: these patients are
                         not split by city or municipality. --}}
                    <p class="mt-2 text-[0.72rem] text-slate-500">
                        Patients whose record is not from Opol are counted together, without a city or municipality breakdown.
                    </p>
                    <div class="overflow-x-auto mt-3">
                        <table class="min-w-full text-left text-[0.84rem] text-slate-700">
                            <thead>
                                <tr class="border-b border-slate-200 text-[0.72rem] uppercase tracking-widest text-slate-400">
                                    <th class="py-2 pr-4 font-semibold">Group</th>
                                    <th class="py-2 pr-0 font-semibold text-right">Patients Served</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-t-2 border-slate-300 text-[0.84rem] font-semibold text-slate-900">
                                    <td class="py-2 pr-4">Patients outside Opol</td>
                                    <td class="py-2 pr-0 num">{{ number_format($scopeServedTotal) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @else
                {{-- 2.1 - the 14 seeded PSA PSGC barangays --}}
                <div class="mt-3">
                    <h3 class="text-[0.76rem] font-bold uppercase tracking-widest text-slate-500">
                        2.1 Official Barangays ({{ count($officialBarangays) }})
                    </h3>
                    <p class="mt-1 text-[0.72rem] text-slate-500">
                        The 14 Opol barangays on file, ranked by patients served in the period.
                    </p>
                    <div class="overflow-x-auto mt-2">
                        <table class="min-w-full text-left text-[0.8rem] text-slate-700">
                            <thead>
                                <tr class="border-b border-slate-200 text-[0.68rem] uppercase tracking-widest text-slate-400">
                                    <th class="py-2 pr-3 font-semibold w-10">No.</th>
                                    <th class="py-2 pr-3 font-semibold">Barangay</th>
                                    <th class="py-2 pr-3 font-semibold text-right w-28">Patients Served</th>
                                    <th class="py-2 pr-0 font-semibold text-right w-24">% of Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($officialBarangays as $row)
                                    <tr class="border-b border-line last:border-0">
                                        <td class="py-2 pr-3 num text-slate-400">{{ $loop->iteration }}</td>
                                        <td class="py-2 pr-3">{{ $row['name'] }}</td>
                                        <td class="py-2 pr-3 num font-semibold text-slate-900">{{ number_format($row['count']) }}</td>
                                        <td class="py-2 pr-0 num text-slate-500">{{ $shareOf($row['count']) }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-3 text-slate-500">No official barangays on file.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-slate-300 text-[0.8rem] font-semibold text-slate-900">
                                    <td class="py-2 pr-3" colspan="2">Subtotal - Official</td>
                                    <td class="py-2 pr-3 num">{{ number_format($officialTotal) }}</td>
                                    <td class="py-2 pr-0 num text-slate-500">{{ $shareOf($officialTotal) }}%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- 2.2 - barangays added through Barangay Management. Ranked
                     apart from the official ones, never mixed in with them. --}}
                @if (! empty($otherBarangays))
                    <div class="mt-5">
                        <h3 class="text-[0.76rem] font-bold uppercase tracking-widest text-slate-500">
                            2.2 Other Barangays ({{ count($otherBarangays) }})
                        </h3>
                        <p class="mt-1 text-[0.72rem] text-slate-500">
                            Outside the 14 official Opol barangays, ranked separately.
                        </p>
                        <div class="overflow-x-auto mt-2">
                            <table class="min-w-full text-left text-[0.8rem] text-slate-700">
                                <thead>
                                    <tr class="border-b border-slate-200 text-[0.68rem] uppercase tracking-widest text-slate-400">
                                        <th class="py-2 pr-3 font-semibold w-10">No.</th>
                                        <th class="py-2 pr-3 font-semibold">Barangay</th>
                                        <th class="py-2 pr-3 font-semibold text-right w-28">Patients Served</th>
                                        <th class="py-2 pr-0 font-semibold text-right w-24">% of Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($otherBarangays as $row)
                                        <tr class="border-b border-line last:border-0">
                                            <td class="py-2 pr-3 num text-slate-400">{{ $loop->iteration }}</td>
                                            <td class="py-2 pr-3">{{ $row['name'] }}</td>
                                            <td class="py-2 pr-3 num font-semibold text-slate-900">{{ number_format($row['count']) }}</td>
                                            <td class="py-2 pr-0 num text-slate-500">{{ $shareOf($row['count']) }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="border-t border-slate-300 text-[0.8rem] font-semibold text-slate-900">
                                        <td class="py-2 pr-3" colspan="2">Subtotal - Other</td>
                                        <td class="py-2 pr-3 num">{{ number_format($otherTotal) }}</td>
                                        <td class="py-2 pr-0 num text-slate-500">{{ $shareOf($otherTotal) }}%</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- 2.3 - served patients with no barangay recorded. Not a
                     barangay, so it closes the section instead of joining a
                     ranking. --}}
                <div class="overflow-x-auto mt-5">
                    <table class="min-w-full text-left text-[0.82rem] text-slate-700">
                        <tbody>
                            <tr class="border-t-2 border-slate-300 text-[0.82rem] font-semibold text-slate-900">
                                <td class="py-2 pr-3" colspan="2">GRAND TOTAL - Patients served in a barangay</td>
                                <td class="py-2 pr-3 num">{{ number_format($totalPatients) }}</td>
                                <td class="py-2 pr-0 num text-slate-500">100.0%</td>
                            </tr>
                            <tr class="border-t border-slate-200 text-slate-600">
                                <td class="py-2 pr-3" colspan="2">Patients served with no barangay on file</td>
                                <td class="py-2 pr-3 num">{{ number_format($unassignedCount) }}</td>
                                <td class="py-2 pr-0"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @endif
            </section>

            {{-- ===== 3. PATIENTS SERVED PER MONTH ===== --}}
            <section class="mt-6">
                <div class="border-b border-slate-300 pb-2">
                    <h2 class="text-sm font-bold tracking-[0.2em] text-slate-900">3. PATIENTS SERVED PER MONTH</h2>
                </div>
                <p class="mt-2 text-[0.72rem] text-slate-500">Every month the report period touches - distinct patients served each month, oldest first.</p>

                <div class="overflow-x-auto mt-3">
                    <table class="min-w-full text-left text-[0.8rem] text-slate-700">
                        <thead>
                            <tr class="border-b border-slate-200 text-[0.68rem] uppercase tracking-widest text-slate-400">
                                <th class="py-2 pr-3 font-semibold">Month</th>
                                <th class="py-2 pr-0 font-semibold text-right w-32">Patients Served</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($servedMonths as $month)
                                <tr class="border-b border-line last:border-0">
                                    <td class="py-2 pr-3">{{ $monthLong($month['label']) }}</td>
                                    <td class="py-2 pr-0 num font-semibold {{ $month['value'] > 0 ? 'text-slate-900' : 'text-slate-400' }}">{{ number_format($month['value']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="py-3 text-slate-500">No served-patient data available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if (! empty($servedMonths))
                            <tfoot>
                                <tr class="border-t-2 border-slate-300 text-[0.8rem] font-semibold text-slate-900">
                                    <td class="py-2 pr-3">TOTAL - Report period</td>
                                    <td class="py-2 pr-0 num">{{ number_format($servedTotal) }}</td>
                                </tr>
                                <tr class="border-t border-slate-200 text-slate-600">
                                    <td class="py-2 pr-3">Monthly average</td>
                                    <td class="py-2 pr-0 num">{{ number_format($servedAverage) }}</td>
                                </tr>
                                <tr class="border-t border-slate-200 text-slate-600">
                                    <td class="py-2 pr-3">Peak month - {{ $servedPeakLabel }}</td>
                                    <td class="py-2 pr-0 num">{{ number_format($servedPeak) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </section>

            {{-- ===== 4. NOTES ===== --}}
            <section class="mt-6">
                <div class="border-b border-slate-300 pb-2">
                    <h2 class="text-sm font-bold tracking-[0.2em] text-slate-900">4. NOTES</h2>
                </div>
                <ul class="mt-3 space-y-1.5 text-[0.76rem] text-slate-600">
                    @if ($reportScope !== 'all')
                        <li>&bull; Coverage: {{ $reportScopeLabel }}. Every figure in this report covers only that group.</li>
                    @endif
                    @if ($outsideScope)
                        <li>&bull; Patients outside Opol are reported as one group and are never grouped by city or municipality.</li>
                    @endif
                    <li>&bull; Every count in this report covers the report period shown above, and nothing outside it.</li>
                    <li>&bull; Patients are counted by the barangay recorded on their patient record. A barangay where nobody was served is listed with a zero count.</li>
                    <li>&bull; "Served" counts a patient only once every service on the visit is finished - completed, or awaiting payment at the cashier. Bookings that were cancelled or missed are never counted.</li>
                    <li>&bull; A patient with more than one finished visit in the period is counted once per barangay, not once per visit.</li>
                    <li>&bull; The 14 official Opol barangays and the barangays added through Barangay Management are ranked separately and are never combined.</li>
                    <li>&bull; Patients with no barangay on file are reported on their own line and are excluded from the barangay rankings.</li>
                </ul>
            </section>

            {{-- ===== 5. SIGNATORY ===== --}}
            <div class="mt-10 border-t border-slate-300 pt-8 print-cols-2 gap-8 text-[0.84rem]">
                <div>
                    <div class="text-slate-600 mb-8">Prepared by:</div>
                    @if (! empty($generatedBySignature))
                        <img src="{{ $generatedBySignature }}" alt="Signature of {{ $generatedBy }}" class="h-14 object-contain">
                    @else
                        <div class="border-b border-slate-500 w-64 max-w-full"></div>
                    @endif
                    <div class="mt-2 font-semibold text-slate-900">{{ $generatedBy }}</div>
                    <div class="text-slate-600">{{ $generatedByRole ?? 'Administrator' }}</div>
                </div>
                <div class="md:text-right text-slate-600">
                    Generated using {{ $clinicName }} System
                </div>
            </div>
        </div>
    </div>

    <div class="print-page-footer">OPOL MHO | Geographic Statistics Report | {{ $reportPeriodLabel }}</div>
</body>
</html>
