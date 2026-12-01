<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OPOL MHO - Laboratory Result #{{ $labResultId ?? '' }}</title>
    @vite('resources/css/app.css')
    <style>
        @page { margin: 10mm 10mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .report-shell { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
        }
        * {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
            border-color: #0f172a !important;
        }

        /* Fixed column grids - never collapse in print */
        .print-cols-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .print-cols-5 { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); }

        /* Paper-form table: plain cells with full grid lines, no input boxes (used by all exams) */
        .lab-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 0.78rem;
            color: #1e293b;
            border: 1px solid #0f172a;
        }
        .lab-grid th,
        .lab-grid td {
            border: 1px solid #0f172a;
            padding: 0.4rem 0.7rem;
            vertical-align: middle;
        }
        .lab-grid thead th {
            text-align: center;
            font-weight: 600;
            letter-spacing: 0.02em;
        }
        .lab-grid tr { break-inside: avoid; page-break-inside: avoid; }
        .lab-grid .name { text-align: left; font-weight: 500; }
        .lab-grid .res { text-align: center; font-weight: 600; }
        .lab-grid .norm { text-align: center; font-size: 0.72rem; line-height: 1.35; color: #334155; }
        .lab-grid .sec td { text-align: left; font-weight: 700; text-transform: uppercase; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">

<div class="max-w-4xl p-3 mx-auto md:p-5">
    <div class="overflow-hidden bg-white border shadow-xl report-shell border-line rounded-2xl">

        {{-- ══════ CLINIC HEADER ══════ --}}
        <div class="px-6 py-4 text-center border-b border-line bg-gradient-to-r from-emerald-50/50 via-white to-emerald-50/50">

            <p class="text-[0.68rem] text-slate-500 leading-none">Republic of the Philippines</p>
            <p class="text-[0.68rem] text-slate-500 leading-none mt-0.5">Province of Misamis Oriental</p>
            <p class="text-[0.68rem] text-slate-500 leading-none mt-0.5">City/Municipality of Opol</p>

            {{-- Logo absolutely anchored to the left of the centered title --}}
            <div class="relative inline-flex items-center justify-center mt-1.5">
                <img src="{{ asset('images/MHOLogoV2.png') }}"
                     alt="Logo"
                     class="absolute left-0 object-contain -translate-y-1/2 top-1/2 w-11 h-11">
                <h2 class="text-base font-bold leading-none tracking-wide text-slate-900 pl-14">
                    OPOL MUNICIPAL HEALTH CENTER
                </h2>
            </div>

            <p class="text-[0.7rem] text-slate-500 leading-none mt-0.5">Opol, Misamis Oriental</p>

            <div class="inline-flex items-center gap-1.5 mt-1.5 px-3 py-1 rounded-full bg-white border border-emerald-100 text-emerald-700 text-[0.7rem] font-semibold">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2v7.31"/><path d="M14 9.3V2"/><path d="M8.5 2h7"/><path d="M14 9.3a6.5 6.5 0 1 1-4 0"/><path d="M5.52 16h12.96"/></svg>
                LABORATORY RESULT FORM
            </div>
        </div>

        {{-- ══════ PATIENT INFO ══════ --}}
        <div class="gap-4 px-6 py-4 border-b print-cols-5 border-line">
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Patient</p>
                <p class="text-sm font-bold text-slate-800">{{ $patientName ?? '-' }}</p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Age / Sex</p>
                <p class="text-sm font-bold text-slate-800">
                    @php
                        $parts = [];
                        if (!empty($patientAge)) $parts[] = $patientAge.' yrs';
                        if (!empty($patientGender)) $parts[] = ucfirst($patientGender);
                    @endphp
                    {{ $parts ? implode(' / ', $parts) : '-' }}
                </p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Date</p>
                <p class="text-sm font-bold text-slate-800">{{ $completedAt ? $completedAt->format('M j, Y') : '-' }}</p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Address</p>
                <p class="text-sm font-bold text-slate-800">{{ $patientAddress ?? '-' }}</p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Service</p>
                <p class="text-sm font-bold text-slate-800">{{ $serviceName ?? 'Laboratory' }}</p>
            </div>
        </div>

        {{-- ══════ PATIENT CATEGORY ══════ --}}
        <div class="gap-4 px-6 py-3 border-b print-cols-2 border-line">
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">From Opol</p>
                <p class="text-sm font-bold text-slate-800">{{ $patientFromOpol ? 'Yes' : 'No' }}</p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">PhilHealth Member</p>
                <p class="text-sm font-bold text-slate-800">{{ $patientPhilhealthMember ? 'Yes' : 'No' }}</p>
            </div>
        </div>

        {{-- ══════ RESULT BODY ══════ --}}
        @php
            $resultMap = [];
            if (!empty($result)) {
                foreach (explode("\n", $result) as $line) {
                    $line = trim($line);
                    if ($line === '') continue;
                    $p = explode(':', $line, 2);
                    if (count($p) === 2) {
                        $resultMap[trim($p[0])] = trim($p[1]);
                    }
                }
            }
            $val = function ($key) use ($resultMap) {
                return isset($resultMap[$key]) && $resultMap[$key] !== '' ? $resultMap[$key] : '-';
            };
            $examLower = strtolower($serviceName ?? '');
        @endphp

        <div class="p-6 space-y-6">

            {{-- ── FECALYSIS ── --}}
            @if (str_contains($examLower, 'fecal') || str_contains($examLower, 'stool'))
                <div class="text-center">
                    <h3 class="text-sm font-semibold tracking-wide uppercase text-slate-800">FECALYSIS RESULT</h3>
                </div>

                <table class="lab-grid">
                    <colgroup>
                        <col style="width: 45%">
                        <col style="width: 55%">
                    </colgroup>
                    <tbody>
                        <tr class="sec"><td colspan="2">Macroscopic Examination</td></tr>
                        @foreach (['Color', 'Consistency'] as $f)
                            <tr>
                                <td class="name">{{ strtoupper($f) }}</td>
                                <td class="res">{{ $val($f) }}</td>
                            </tr>
                        @endforeach

                        <tr class="sec"><td colspan="2">Microscopic Examination</td></tr>
                        @foreach (['Pus Cells','Red Blood Cells','Bacteria','Fat Globules','Amoeba','Ova Egg','Result'] as $f)
                            <tr>
                                <td class="name">{{ strtoupper($f) }}</td>
                                <td class="res">{{ $val($f) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- ── URINALYSIS ── --}}
            @if (str_contains($examLower, 'urinal') || str_contains($examLower, 'urine'))
                <div class="text-center">
                    <h3 class="text-sm font-semibold tracking-wide uppercase text-slate-800">URINALYSIS RESULT</h3>
                </div>

                <table class="lab-grid">
                    <colgroup>
                        <col style="width: 45%">
                        <col style="width: 55%">
                    </colgroup>
                    <tbody>
                        <tr class="sec"><td colspan="2">Physical / Chemical</td></tr>
                        @foreach (['Color','Sp. Gravity','Reaction','Sugar','Protein','Transparency'] as $f)
                            <tr>
                                <td class="name">{{ strtoupper($f) }}</td>
                                <td class="res">{{ $val($f) }}</td>
                            </tr>
                        @endforeach

                        <tr class="sec"><td colspan="2">Microscopic</td></tr>
                        @foreach (['Pus Cells','RBC','Epithelium','Bacteria','Crystal','Mucous Threads','Others'] as $f)
                            <tr>
                                <td class="name">{{ strtoupper($f) }}</td>
                                <td class="res">{{ $val($f) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- ── CBC ── --}}
            @if (str_contains($examLower, 'cbc') || str_contains($examLower, 'blood count'))
                @php
                    // TOTAL of the differential count. Uses a saved "Total" if present, otherwise sums the five values.
                    $total = $resultMap['Total'] ?? '';
                    if ($total === '') {
                        $sum = 0; $any = false;
                        foreach (['Neutrophils', 'Lymphocytes', 'Monocytes', 'Eosinophils', 'Basophils'] as $k) {
                            if (isset($resultMap[$k]) && $resultMap[$k] !== '') {
                                $sum += (float) preg_replace('/[^0-9.\-]/', '', $resultMap[$k]);
                                $any = true;
                            }
                        }
                        $total = $any ? rtrim(rtrim(number_format($sum, 1, '.', ''), '0'), '.') : '-';
                    }
                @endphp

                <div class="text-center">
                    <h3 class="text-sm font-semibold tracking-wide uppercase text-slate-800">COMPLETE BLOOD COUNT</h3>
                </div>

                <table class="lab-grid">
                    <colgroup>
                        <col style="width: 38%">
                        <col style="width: 24%">
                        <col style="width: 38%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th></th>
                            <th>RESULT</th>
                            <th>NORMAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="name">White Blood Cell (WBC)</td>
                            <td class="res">{{ $val('WBC Count') }}</td>
                            <td class="norm">5,000 – 10,000 cells/mm³</td>
                        </tr>
                        <tr>
                            <td class="name">Red Blood Cell (RBC)</td>
                            <td class="res">{{ $val('RBC Count') }}</td>
                            <td class="norm">F: 4.0–5.5 x 10/L<br>M: 4.5–5.9 x 10/L</td>
                        </tr>
                        <tr>
                            <td class="name">Hemoglobin</td>
                            <td class="res">{{ $val('Hemoglobin') }}</td>
                            <td class="norm">F: 11.7 – 14.5 g/dL<br>M: 13.7 – 16.7 g/dL</td>
                        </tr>
                        <tr>
                            <td class="name">Hematocrit</td>
                            <td class="res">{{ $val('Hematocrit') }}</td>
                            <td class="norm">F: 36.1 – 44.3 vol%<br>M: 40.5 – 49.7 vol%</td>
                        </tr>
                        <tr>
                            <td class="name" style="font-weight:700">Platelet Count</td>
                            <td class="res">{{ $val('Platelet Count') }}</td>
                            <td class="norm">150–450x10/L</td>
                        </tr>

                        <tr class="sec">
                            <td colspan="3">Red Blood Cell Indices</td>
                        </tr>

                        <tr>
                            <td class="name">Mean Cell Volume (MCV)</td>
                            <td class="res">{{ $val('MCV') }}</td>
                            <td class="norm">82–90 fL</td>
                        </tr>
                        <tr>
                            <td class="name">Mean Cell Hemoglobin (MCH)</td>
                            <td class="res">{{ $val('MCH') }}</td>
                            <td class="norm">27–31 pg</td>
                        </tr>
                        <tr>
                            <td class="name">Mean Cell Hemoglobin Concentration (MCHC)</td>
                            <td class="res">{{ $val('MCHC') }}</td>
                            <td class="norm">32–36 g/dL</td>
                        </tr>
                        <tr>
                            <td class="name">RDW-C</td>
                            <td class="res">{{ $val('RDW-C') }}</td>
                            <td class="norm">11–16 %</td>
                        </tr>

                        <tr class="sec">
                            <td colspan="3">Differential Count</td>
                        </tr>

                        <tr>
                            <td class="name">Neutrophils</td>
                            <td class="res">{{ $val('Neutrophils') }}</td>
                            <td class="norm">50.0–62.0%</td>
                        </tr>
                        <tr>
                            <td class="name">Lymphocytes</td>
                            <td class="res">{{ $val('Lymphocytes') }}</td>
                            <td class="norm">20.0–40.0%</td>
                        </tr>
                        <tr>
                            <td class="name">Monocytes</td>
                            <td class="res">{{ $val('Monocytes') }}</td>
                            <td class="norm">4.0–10.0%</td>
                        </tr>
                        <tr>
                            <td class="name">Eosinophils</td>
                            <td class="res">{{ $val('Eosinophils') }}</td>
                            <td class="norm">0.0–5.0%</td>
                        </tr>
                        <tr>
                            <td class="name">Basophils</td>
                            <td class="res">{{ $val('Basophils') }}</td>
                            <td class="norm">0.0–1.0%</td>
                        </tr>
                        <tr>
                            <td class="name" style="font-weight:700; text-transform:uppercase">Total</td>
                            <td class="res">{{ $total }}</td>
                            <td class="norm">%</td>
                        </tr>
                    </tbody>
                </table>
            @endif

            {{-- ── OTHER (fallback) ── --}}
            @if (!str_contains($examLower, 'fecal') && !str_contains($examLower, 'stool')
                && !str_contains($examLower, 'urinal') && !str_contains($examLower, 'urine')
                && !str_contains($examLower, 'cbc') && !str_contains($examLower, 'blood count'))
                <div class="text-center">
                    <h3 class="text-sm font-semibold tracking-wide uppercase text-slate-800">LABORATORY RESULT</h3>
                </div>

                <table class="lab-grid">
                    <colgroup>
                        <col style="width: 45%">
                        <col style="width: 55%">
                    </colgroup>
                    <tbody>
                        @forelse ($resultMap as $label => $value)
                            <tr>
                                <td class="name">{{ $label }}</td>
                                <td class="res">{{ $value !== '' ? $value : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td class="name" colspan="2">No result recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif

            {{-- ── ATTACHMENTS ── --}}
            @if (!empty($images) && is_array($images))
                <div>
                    <p class="text-[0.7rem] font-semibold text-slate-500 uppercase tracking-wide mb-2">Attachments</p>
                    <div class="space-y-2">
                        @foreach ($images as $image)
                            @if (is_string($image) && $image !== '')
                                <div class="flex justify-center">
                                    <img src="{{ $image }}" alt="Attachment" class="max-h-[20rem] w-auto max-w-full object-contain rounded-lg border border-slate-200">
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- ── SIGNATURES ── --}}
            <div class="gap-6 pt-4 border-t print-cols-2 border-line">
                <div class="text-center">
                    <div class="h-14 flex items-end justify-center -mb-1.5">
                        @if (!empty($signatureUrl))
                            <img src="{{ $signatureUrl }}" alt="Signature" class="max-h-16 max-w-[200px] w-auto object-contain" style="mix-blend-mode: multiply;">
                        @endif
                    </div>
                    <p class="text-[0.68rem] font-semibold text-slate-700 uppercase tracking-wide leading-snug">
                        GLEZEAL J. MACALISANG, RMT / GLENN D. ARACENA, RMT / AIRA COLEEN MURING, RMT
                    </p>
                    <p class="mt-1 text-base font-bold text-slate-900">Medical Technologist</p>
                    <p class="text-[0.65rem] text-slate-500 mt-1">
                        LIC.NO. 0108927 / LIC.NO. 0045183 / LIC.NO. 0090878
                    </p>
                </div>
                <div class="text-center">
                    <div class="h-14 flex items-end justify-center -mb-1.5">
                        @if (!empty($signatureUrl))
                            <img src="{{ $signatureUrl }}" alt="Signature" class="max-h-16 max-w-[200px] w-auto object-contain" style="mix-blend-mode: multiply;">
                        @endif
                    </div>
                    <p class="text-[0.8rem] text-slate-700">RAMON M. NERY, M.D</p>
                    <p class="text-[0.9rem] font-bold text-slate-900 uppercase tracking-wide mt-1">Pathologist</p>
                    <p class="text-[0.65rem] text-slate-400 mt-0.5">LIC.NO.52588</p>
                </div>
            </div>

        </div>
    </div>
</div>


</body>
</html>