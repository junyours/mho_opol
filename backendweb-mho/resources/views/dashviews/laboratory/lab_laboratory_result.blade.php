<div class="space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ url('/dashboard/laboratory?role=laboratory&section=results') }}"
               data-spa-nav="1"
               class="flex items-center justify-center w-8 h-8 transition-colors bg-white border rounded-lg border-slate-200 text-slate-500 hover:border-green-400 hover:text-green-600">
                <x-lucide-arrow-left class="w-4 h-4" />
            </a>
            <div>
                <h1 class="mb-1 text-2xl font-semibold text-slate-900">Laboratory Result</h1>
                <p class="text-sm text-slate-500" id="labLabResSubtitle">Encode the laboratory examination result for this patient.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" id="labLabResPrintBtn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 text-[0.72rem] font-semibold hover:border-green-400 hover:text-green-600 transition-colors">
                <x-lucide-printer class="w-3.5 h-3.5" />
                Print
            </button>

            <button type="button" id="labLabResEditBtn" class="hidden inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 text-white text-[0.72rem] font-semibold hover:bg-amber-600 transition-colors shadow-sm">
                <x-lucide-pencil class="w-3.5 h-3.5" />
                Edit Result
            </button>

            <button type="button" id="labLabResSaveBtn" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-green-600 text-white text-[0.72rem] font-semibold hover:bg-green-700 transition-colors shadow-sm disabled:opacity-60 disabled:cursor-not-allowed">
                <x-lucide-save class="w-3.5 h-3.5" />
                <span id="labLabResSaveBtnLabel">Save Result</span>
            </button>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3" id="labLabResExamSelector">
        <span class="text-[0.75rem] font-semibold text-slate-600">Examination:</span>
        <div class="flex flex-wrap gap-1.5">
            <button type="button" class="labLabResTypeBtn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-green-600 text-white text-[0.72rem] font-semibold transition-colors" data-type="fecalysis">
                Fecalysis
            </button>
            <button type="button" class="labLabResTypeBtn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 text-[0.72rem] font-semibold hover:border-green-300 transition-colors" data-type="urinalysis">
                Urinalysis
            </button>
            <button type="button" class="labLabResTypeBtn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 text-[0.72rem] font-semibold hover:border-green-300 transition-colors" data-type="cbc">
                CBC
            </button>
            <button type="button" class="labLabResTypeBtn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 text-[0.72rem] font-semibold hover:border-green-300 transition-colors" data-type="other">
                Other
            </button>
        </div>
    </div>

    <div>

    <div class="flex overflow-hidden border rounded-t-2xl border-slate-200">
        <button type="button" id="labLabResMainTabResult"
            class="flex-1 px-5 py-3 text-sm font-semibold text-white transition-colors bg-green-600">
            Laboratory Result
        </button>
        <button type="button" id="labLabResMainTabSupplies"
            class="flex-1 px-5 py-3 text-sm font-semibold text-green-700 transition-colors bg-white border-l border-slate-200">
            Supplies Used
        </button>
    </div>

    <div id="labLabResPanelResult" class="space-y-6">

    <div class="overflow-hidden bg-white border shadow-xl border-line rounded-2xl">
        <div class="px-6 py-5 text-center border-b border-line bg-gradient-to-r from-emerald-50/50 via-white to-emerald-50/50">
            <p class="text-[0.68rem] text-slate-500">Republic of the Philippines</p>
            <p class="text-[0.68rem] text-slate-500">Province of Misamis Oriental</p>
            <p class="text-[0.68rem] text-slate-500">City/Municipality of Opol</p>
            <h2 class="mt-1 text-base font-bold tracking-wide text-slate-900">OPOL MUNICIPAL HEALTH CENTER</h2>
            <p class="text-[0.7rem] text-slate-500 mt-0.5">Opol, Misamis Oriental</p>
            <div class="inline-flex items-center gap-2 mt-2 px-3 py-1 rounded-full bg-white border border-emerald-100 text-emerald-700 text-[0.7rem] font-semibold">
                <x-lucide-flask-conical class="w-3.5 h-3.5" />
                LABORATORY RESULT FORM
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 px-6 py-4 border-b border-line sm:grid-cols-3 lg:grid-cols-5">
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Patient</p>
                <p class="text-sm font-bold text-slate-800" id="labLabResPatient">-</p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Age / Sex</p>
                <p class="text-sm font-bold text-slate-800" id="labLabResAgeSex">-</p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Date</p>
                <p class="text-sm font-bold text-slate-800" id="labLabResDate">-</p>
            </div>
            <div>
                <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Address</p>
                <p class="text-sm font-bold text-slate-800" id="labLabResAddress">-</p>
            </div>
        </div>

        <div class="p-6 space-y-6">
            {{-- Fecalysis --}}
<section data-exam-section="fecalysis">
    <div class="flex items-center justify-center gap-2 mb-3">
        <h3 class="text-sm font-semibold text-slate-800">FECALYSIS RESULT</h3>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <p class="text-[0.7rem] font-semibold text-slate-500 uppercase tracking-wide mb-2 text-center">Macroscopic Examination</p>
            <div class="overflow-hidden border rounded-xl border-slate-200">
                <table class="w-full text-[0.78rem]">
                    <tbody class="divide-y divide-line">
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700 w-1/2">COLOR</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Color" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">CONSISTENCY</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Consistency" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <p class="text-[0.7rem] font-semibold text-slate-500 uppercase tracking-wide mb-2 text-center">Microscopic Examination</p>
            <div class="overflow-hidden border rounded-xl border-slate-200">
                <table class="w-full text-[0.78rem]">
                    <tbody class="divide-y divide-line">
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700 w-1/2">PUS CELLS</td>
                            <td class="px-3.5 py-2">
                                <div class="flex items-center gap-1.5">
                                    <input type="text" data-field="Pus Cells" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="/HPF">
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">RED BLOOD CELLS</td>
                            <td class="px-3.5 py-2">
                                <div class="flex items-center gap-1.5">
                                    <input type="text" data-field="Red Blood Cells" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="/HPF">
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">BACTERIA</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Bacteria" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">FAT GLOBULES</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Fat Globules" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">AMOEBA</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Amoeba" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">OVA EGG</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Ova Egg" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">RESULT</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Result" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

            {{-- Urinalysis --}}
<section data-exam-section="urinalysis" class="hidden">
    <div class="flex items-center justify-center gap-2 mb-3">
        <h3 class="text-sm font-semibold text-slate-800">URINALYSIS RESULT</h3>
    </div>

    <div class="overflow-hidden border rounded-xl border-slate-200">
        <table class="w-full text-[0.78rem]">
            <tbody class="divide-y divide-line">
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700 w-1/3">COLOR</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Color" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">SP. GRAVITY</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Sp. Gravity" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">REACTION</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Reaction" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">SUGAR</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Sugar" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">PROTEIN</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Protein" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">TRANSPARENCY</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Transparency" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <p class="text-[0.7rem] font-semibold text-slate-500 uppercase tracking-wide mt-5 mb-2 text-center">Microscopic</p>
    <div class="overflow-hidden border rounded-xl border-slate-200">
        <table class="w-full text-[0.78rem]">
            <tbody class="divide-y divide-line">
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700 w-1/3">PUS CELLS</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Pus Cells" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">RBC</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="RBC" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">EPITHELIUM</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Epithelium" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">BACTERIA</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Bacteria" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">CRYSTAL</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Crystal" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">MUCOUS THREADS</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Mucous Threads" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
                <tr>
                    <td class="px-3.5 py-2.5 font-medium text-slate-700">OTHERS</td>
                    <td class="px-3.5 py-2"><input type="text" data-field="Others" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

            {{-- CBC --}}
<section data-exam-section="cbc" class="hidden">
    <div class="flex items-center justify-center gap-2 mb-5">
        <h3 class="text-sm font-semibold tracking-wide uppercase text-slate-800">COMPLETE BLOOD COUNT</h3>
    </div>

    <div class="overflow-hidden border rounded-xl border-slate-200">
        <table class="w-full text-[0.78rem]">
            <thead>
                <tr class="border-b bg-slate-100 border-slate-200">
                    <th class="w-1/3 px-4 py-3 font-semibold text-left text-slate-700"></th>
                    <th class="w-1/3 px-4 py-3 font-semibold text-left text-slate-700">RESULT</th>
                    <th class="w-1/3 px-4 py-3 font-semibold text-left text-slate-700">NORMAL</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">White Blood Cell (WBC)</td>
                    <td class="px-4 py-3"><input type="text" data-field="WBC Count" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">5,000 – 10,000 cells/mm³</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Red Blood Cell (RBC)</td>
                    <td class="px-4 py-3"><input type="text" data-field="RBC Count" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600 text-[0.72rem] leading-snug">F: 4.0–5.5 x 10/L<br>M: 4.5–5.9 x 10/L</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Hemoglobin</td>
                    <td class="px-4 py-3"><input type="text" data-field="Hemoglobin" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600 text-[0.72rem] leading-snug">F: 11.7 – 14.5 g/dL<br>M: 13.7 – 16.7 g/dL</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Hematocrit</td>
                    <td class="px-4 py-3"><input type="text" data-field="Hematocrit" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600 text-[0.72rem] leading-snug">F: 36.1 – 44.3 vol%<br>M: 40.5 – 49.7 vol%</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Platelet Count</td>
                    <td class="px-4 py-3"><input type="text" data-field="Platelet Count" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">150–450x10/L</td>
                </tr>

                <tr class="border-t-2 bg-slate-50 border-t-slate-200">
                    <td colspan="3" class="px-4 py-2.5 font-semibold text-slate-700 uppercase text-[0.75rem] tracking-wide">RED BLOOD CELL INDICES</td>
                </tr>

                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Mean Cell Volume (MCV)</td>
                    <td class="px-4 py-3"><input type="text" data-field="MCV" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">82–90 fL</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Mean Cell Hemoglobin (MCH)</td>
                    <td class="px-4 py-3"><input type="text" data-field="MCH" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">27–31 pg</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Mean Cell Hemoglobin Concentration (MCHC)</td>
                    <td class="px-4 py-3"><input type="text" data-field="MCHC" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">32–36g/dL</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">RDW-C</td>
                    <td class="px-4 py-3"><input type="text" data-field="RDW-C" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">11–16 %</td>
                </tr>

                <tr class="border-t-2 bg-slate-50 border-t-slate-200">
                    <td colspan="3" class="px-4 py-2.5 font-semibold text-slate-700 uppercase text-[0.75rem] tracking-wide">DIFFERENTIAL COUNT</td>
                </tr>

                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Neutrophils</td>
                    <td class="px-4 py-3"><input type="text" data-field="Neutrophils" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">50.0–62.0%</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Lymphocytes</td>
                    <td class="px-4 py-3"><input type="text" data-field="Lymphocytes" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">20.0–40.0%</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Monocytes</td>
                    <td class="px-4 py-3"><input type="text" data-field="Monocytes" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">4.0–10.0%</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Eosinophils</td>
                    <td class="px-4 py-3"><input type="text" data-field="Eosinophils" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">0.0–5.0%</td>
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-800">Basophils</td>
                    <td class="px-4 py-3"><input type="text" data-field="Basophils" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                    <td class="px-4 py-3 text-slate-600">0.0–1.0%</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
            {{-- Other --}}
        <section data-exam-section="other" class="hidden">
            <div class="flex items-center justify-center gap-2 mb-3">
                <h3 class="text-sm font-semibold text-slate-800">LABORATORY RESULT</h3>
            </div>

            <div class="overflow-hidden border rounded-xl border-slate-200">
                <table class="w-full text-[0.78rem]">
                    <thead>
                        <tr class="bg-sky-100 text-[0.7rem] font-semibold text-slate-700">
                            <th class="text-left px-3.5 py-2.5 w-[30%]">LAB TEST</th>
                            <th class="text-left px-3.5 py-2.5 w-[25%]">RESULTS</th>
                            <th class="text-left px-3.5 py-2.5 w-[20%]">UNIT</th>
                            <th class="text-left px-3.5 py-2.5 w-[25%]">REFERENCE RANGE</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr class="bg-white">
                            <td class="px-3.5 py-2.5 font-semibold text-slate-800" colspan="4">LIPID PROFILE</td>
                        </tr>
                        <tr class="bg-white">
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">CHOLESTEROL</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Cholesterol_Results" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                            <td class="px-3.5 py-2 text-slate-600">mg/dL</td>
                            <td class="px-3.5 py-2 text-slate-600">150–200</td>
                        </tr>
                        <tr class="bg-white">
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">TRIGLYCERIDE</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="Triglyceride_Results" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                            <td class="px-3.5 py-2 text-slate-600">mg/dL</td>
                            <td class="px-3.5 py-2 text-slate-600">30–150</td>
                        </tr>
                        <tr class="bg-white">
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">HDL-C</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="HDL-C_Results" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                            <td class="px-3.5 py-2 text-slate-600">mg/dL</td>
                            <td class="px-3.5 py-2 text-slate-600">40–60</td>
                        </tr>
                        <tr class="bg-white">
                            <td class="px-3.5 py-2.5 font-medium text-slate-700">LDL-C</td>
                            <td class="px-3.5 py-2"><input type="text" data-field="LDL-C_Results" class="labLabResInput w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-[0.78rem] focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="-"></td>
                            <td class="px-3.5 py-2 text-slate-600">mg/dL</td>
                            <td class="px-3.5 py-2 text-slate-600">&lt;150</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

            {{-- Signatures --}}
            <div class="grid grid-cols-1 gap-6 pt-4 border-t sm:grid-cols-2 border-line">
                <div class="text-center sm:pr-16">
                    <div class="h-14 flex items-end justify-center -mb-1.5">
                        <img src="{{ asset('images/signature.png') }}"
                             alt="Medical Technologist Signature"
                             class="max-h-16 max-w-[200px] w-auto object-contain"
                             style="mix-blend-mode: multiply;"
                             onerror="this.style.display='none'">
                    </div>
                    <div>
                        <p class="text-[0.68rem] font-semibold text-slate-700 uppercase tracking-wide leading-snug">
                            GLEZEAL J. MACALISANG, RMT / GLENN D. ARACENA, RMT / AIRA COLEEN MURING, RMT
                        </p>
                        <p class="mt-1 text-base font-bold text-slate-900">Medical Technologist</p>
                        <p class="text-[0.65rem] text-slate-500 mt-1">
                            LIC.NO. 0108927 / LIC.NO. 0045183 / LIC.NO. 0090878
                        </p>
                    </div>
                </div>
                <div class="text-center sm:pl-16">
                    <div class="h-14 flex items-end justify-center -mb-1.5">
                        <img src="{{ asset('images/signature.png') }}"
                             alt="Pathologist Signature"
                             class="max-h-16 max-w-[200px] w-auto object-contain"
                             style="mix-blend-mode: multiply;"
                             onerror="this.style.display='none'">
                    </div>
                    <div>
                        <p class="text-[0.8rem] text-slate-700">RAMON M. NERY, M.D</p>
                        <p class="text-[0.9rem] font-bold text-slate-900 uppercase tracking-wide mt-1">Pathologist</p>
                        <p class="text-[0.65rem] text-slate-400 mt-0.5">LIC.NO.52588</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="overflow-hidden bg-white border shadow-xl border-line rounded-2xl">
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-line">
            <div class="flex items-center gap-2.5">
                <div class="flex items-center justify-center w-8 h-8 text-green-600 border border-green-100 rounded-xl bg-green-50">
                    <x-lucide-paperclip class="w-4 h-4" />
                </div>
                <div>
                    <h2 class="text-sm font-semibold tracking-tight text-slate-800">Attachments</h2>
                    <p class="text-[0.7rem] text-slate-500 mt-0.5">Attach result images - click an image to preview</p>
                </div>
            </div>
            <label id="labLabResUploadLabel" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-green-600 text-white text-[0.72rem] font-semibold hover:bg-green-700 transition-colors cursor-pointer">
                <x-lucide-upload class="w-3.5 h-3.5" />
                Upload Image
                <input type="file" id="labLabResFileInput" accept="image/*" multiple class="hidden">
            </label>
        </div>
        <div class="p-5">
            <div id="labLabResImageGrid" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                <div class="py-10 text-center border-2 border-dashed col-span-full border-slate-200 rounded-2xl">
                    <div class="flex flex-col items-center gap-2">
                        <div class="flex items-center justify-center rounded-full w-14 h-14 bg-slate-50 text-slate-300">
                            <x-lucide-image class="w-7 h-7" />
                        </div>
                        <p class="text-slate-400 text-[0.8rem] font-medium">No images attached</p>
                        <p class="text-slate-400 text-[0.7rem]">Attached images are saved with the result and appear on the printed report.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    </div>

    {{-- ══════════════════ PANEL 2: SUPPLIES USED ══════════════════ --}}
    <div id="labLabResPanelSupplies" class="hidden space-y-6">
        <div class="overflow-hidden border shadow-xl bg-slate-50/70 border-line rounded-2xl">

            <div class="grid grid-cols-2 gap-4 px-6 py-4 bg-white border-b border-line rounded-t-2xl sm:grid-cols-3 lg:grid-cols-5">
                <div>
                    <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Patient</p>
                    <p class="text-sm font-bold text-slate-800" id="labLabResSuppliesPatient">-</p>
                </div>
                <div>
                    <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Age / Sex</p>
                    <p class="text-sm font-bold text-slate-800" id="labLabResSuppliesAgeSex">-</p>
                </div>
                <div>
                    <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Date</p>
                    <p class="text-sm font-bold text-slate-800" id="labLabResSuppliesDate">-</p>
                </div>
                <div>
                    <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Address</p>
                    <p class="text-sm font-bold text-slate-800" id="labLabResSuppliesAddress">-</p>
                </div>
                <div>
                    <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Service</p>
                    <p class="text-sm font-bold text-slate-800" id="labLabResSuppliesService">-</p>
                </div>
            </div>

            <div class="px-6 py-5 border-t border-slate-200/70">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Supplies used</p>
                        <p class="text-[0.72rem] text-slate-500">Enter the supplies and quantity used during this service. <span class="text-red-500">Required before you can save the result.</span></p>
                    </div>
                    <button type="button" id="labLabResSuppliesAddRow"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-green-200 bg-white text-green-700 text-[0.72rem] font-semibold hover:bg-green-50 transition-colors flex-shrink-0">
                        <x-lucide-plus class="w-3.5 h-3.5" />
                        Add More Item
                    </button>
                </div>

                <div id="labLabResSuppliesRows" class="space-y-4"></div>
            </div>

            <div class="px-6 py-5 border-t border-slate-200/70">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="labLabResSuppliesReason" class="block mb-1 text-[0.7rem] text-slate-500">Reason <span class="text-red-500">*</span></label>
                        <select id="labLabResSuppliesReason" class="w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none focus:border-green-400 focus:ring-2 focus:ring-green-100">
                            <option value="Used for Laboratory Examination">Used for Laboratory Examination</option>
                            <option value="Used for Fecalysis">Used for Fecalysis</option>
                            <option value="Used for Urinalysis">Used for Urinalysis</option>
                            <option value="Used for CBC">Used for CBC</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label for="labLabResSuppliesRef" class="block mb-1 text-[0.7rem] text-slate-500">Reference number</label>
                        <input id="labLabResSuppliesRef" type="text" maxlength="100" class="w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none placeholder:text-slate-400 focus:border-green-400 focus:ring-2 focus:ring-green-100" placeholder="e.g. AUTO-OUT-2026-001">
                    </div>
                    <div id="labLabResSuppliesReasonOtherWrap" class="hidden sm:col-span-2">
                        <label for="labLabResSuppliesReasonOther" class="block mb-1 text-[0.7rem] text-slate-500">Specify reason</label>
                        <input id="labLabResSuppliesReasonOther" type="text" maxlength="500" class="w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none placeholder:text-slate-400 focus:border-green-400 focus:ring-2 focus:ring-green-100" placeholder="Please specify the reason">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 px-6 py-5 border-t border-slate-200/70">
                <button type="button" id="labLabResSuppliesCancel" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Result</button>
            </div>
        </div>
    </div>

    </div>

</div>

{{-- ── Lightbox ── --}}
<div id="labLabResLightbox" class="hidden fixed inset-0 z-[90] bg-black/85 items-center justify-center p-6">
    <button type="button" id="labLabResLightboxClose" class="absolute flex items-center justify-center text-white rounded-full top-4 right-4 w-9 h-9 bg-white/10 hover:bg-white/20">
        <x-lucide-x class="w-5 h-5" />
    </button>
    <img id="labLabResLightboxImg" src="" alt="Result image preview" class="object-contain max-w-full max-h-full shadow-2xl rounded-xl">
</div>

<style>
    #labLabResPanelResult > div:first-child,
    #labLabResPanelSupplies > div:first-child {
        border-top-left-radius: 0;
        border-top-right-radius: 0;
        border-top-width: 0;
    }

    #labLabResImageGrid .llr-img {
        position: relative;
        aspect-ratio: 4 / 3;
        background-color: #000;
        border-radius: 12px;
        overflow: hidden;
        cursor: zoom-in;
        border: 1px solid #e2e8f0;
    }
    #labLabResImageGrid .llr-img img {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
    }
    #labLabResImageGrid .llr-img-remove {
        position: absolute;
        top: 8px;
        right: 8px;
        width: 26px;
        height: 26px;
        border-radius: 9999px;
        background: rgba(0,0,0,0.55);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.15s;
    }
    #labLabResImageGrid .llr-img:hover .llr-img-remove {
        opacity: 1;
    }
    #labLabResImageGrid.is-readonly .llr-img-remove {
        display: none;
    }
</style>

<script>
(function () {
    var typeBtns = document.querySelectorAll('.labLabResTypeBtn')
    var sections = document.querySelectorAll('[data-exam-section]')
    var printBtn = document.getElementById('labLabResPrintBtn')
    var saveBtn = document.getElementById('labLabResSaveBtn')
    var saveBtnLabel = document.getElementById('labLabResSaveBtnLabel')
    var editBtn = document.getElementById('labLabResEditBtn')
    var subtitleEl = document.getElementById('labLabResSubtitle')
    var fileInput = document.getElementById('labLabResFileInput')
    var uploadLabel = document.getElementById('labLabResUploadLabel')
    var imgGrid = document.getElementById('labLabResImageGrid')
    var lightbox = document.getElementById('labLabResLightbox')
    var lightboxImg = document.getElementById('labLabResLightboxImg')
    var lightboxClose = document.getElementById('labLabResLightboxClose')
    var currentType = 'fecalysis'
    var lockedType = null
    var isReadOnly = false
    var files = []

    var resolvedServiceId = null
    var savedSupplies = null
    var serviceDefaultSupplies = null
    var serviceFetchPromise = null

    var mainTabResult = document.getElementById('labLabResMainTabResult')
    var mainTabSupplies = document.getElementById('labLabResMainTabSupplies')
    var panelResult = document.getElementById('labLabResPanelResult')
    var panelSupplies = document.getElementById('labLabResPanelSupplies')
    var examSelector = document.getElementById('labLabResExamSelector')

    function setMainTab(tab) {
        var onResult = tab === 'result'
        if (panelResult) panelResult.classList.toggle('hidden', !onResult)
        if (panelSupplies) panelSupplies.classList.toggle('hidden', onResult)
        if (examSelector) examSelector.classList.toggle('hidden', !onResult)
        if (mainTabResult) {
            mainTabResult.className = onResult
                ? 'flex-1 px-5 py-3 text-sm font-semibold transition-colors bg-green-600 text-white'
                : 'flex-1 px-5 py-3 text-sm font-semibold transition-colors bg-white text-green-700 border-r border-slate-200'
        }
        if (mainTabSupplies) {
            mainTabSupplies.className = !onResult
                ? 'flex-1 px-5 py-3 text-sm font-semibold transition-colors bg-green-600 text-white'
                : 'flex-1 px-5 py-3 text-sm font-semibold transition-colors bg-white text-green-700 border-l border-slate-200'
        }
        if (!onResult) loadInventoryItemsForSupplies()
    }
    if (mainTabResult) mainTabResult.addEventListener('click', function () { setMainTab('result') })
    if (mainTabSupplies) mainTabSupplies.addEventListener('click', function () { setMainTab('supplies') })

    setMainTab('result')

    function showType(type) {
        currentType = type
        sections.forEach(function (s) {
            s.classList.toggle('hidden', s.getAttribute('data-exam-section') !== type)
        })
        typeBtns.forEach(function (b) {
            var active = b.getAttribute('data-type') === type
            var isLocked = lockedType && b.getAttribute('data-type') !== lockedType

            if (isLocked) {
                b.disabled = true
                b.className = 'labLabResTypeBtn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-line bg-slate-50 text-slate-300 text-[0.72rem] font-semibold cursor-not-allowed opacity-60'
            } else {
                b.disabled = false
                b.className = active
                    ? 'labLabResTypeBtn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-green-600 text-white text-[0.72rem] font-semibold transition-colors'
                    : 'labLabResTypeBtn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 text-[0.72rem] font-semibold hover:border-green-300 transition-colors'
            }
        })
    }

    function lockToType(type) {
        lockedType = type
        showType(type)
    }

    typeBtns.forEach(function (b) {
        b.addEventListener('click', function () {
            if (lockedType) return
            showType(this.getAttribute('data-type'))
        })
    })

    if (printBtn) printBtn.addEventListener('click', function () {
        var id = getParam('view') || getParam('id')
        if (!id) {
            window.print()
            return
        }

        var token = null
        try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
        var headers = { 'Accept': 'text/html' }
        if (token) headers['Authorization'] = 'Bearer ' + token

        fetch('/print/lab-results/' + encodeURIComponent(id), { method: 'GET', headers: headers })
            .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
            .then(function (res) {
                if (!res.ok || !res.html) {
                    if (typeof window.showToast === 'function') window.showToast('Unable to load the printable report.', 'error')
                    return
                }

                var oldFrame = document.getElementById('labLabResPrintFrame')
                if (oldFrame) oldFrame.remove()

                var frame = document.createElement('iframe')
                frame.id = 'labLabResPrintFrame'
                frame.style.position = 'fixed'
                frame.style.right = '0'
                frame.style.bottom = '0'
                frame.style.width = '0'
                frame.style.height = '0'
                frame.style.border = '0'
                frame.style.visibility = 'hidden'

                frame.onload = function () {
                    try {
                        frame.contentWindow.focus()
                        frame.contentWindow.print()
                    } catch (e) {
                        console.error('Print failed:', e)
                    }
                    setTimeout(function () { frame.remove() }, 60000)
                }

                frame.srcdoc = res.html
                document.body.appendChild(frame)
            })
            .catch(function () {
                if (typeof window.showToast === 'function') window.showToast('Network error while loading the printable report.', 'error')
            })
    })

    function renderImageGrid() {
        if (!imgGrid) return
        if (!files.length) {
            imgGrid.innerHTML = '<div class="py-10 text-center border-2 border-dashed col-span-full border-slate-200 rounded-2xl">' +
                '<div class="flex flex-col items-center gap-2">' +
                '<div class="flex items-center justify-center rounded-full w-14 h-14 bg-slate-50 text-slate-300"><svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg></div>' +
                '<p class="text-slate-400 text-[0.8rem] font-medium">No images attached</p>' +
                '<p class="text-slate-400 text-[0.7rem]">Attached images are saved with the result and appear on the printed report.</p></div></div>'
            return
        }
        var html = ''
        files.forEach(function (f, i) {
            html += '<div class="llr-img" data-img-index="' + i + '">' +
                '<img src="' + f.url + '" alt="Attachment ' + (i + 1) + '">' +
                (isReadOnly ? '' :
                    '<button type="button" class="llr-img-remove" data-remove-index="' + i + '">' +
                    '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>') +
                '</div>'
        })
        imgGrid.innerHTML = html

        imgGrid.querySelectorAll('[data-img-index]').forEach(function (el) {
            el.addEventListener('click', function () {
                var img = files[Number(this.getAttribute('data-img-index'))]
                if (img && lightbox && lightboxImg) {
                    lightboxImg.src = img.url
                    lightbox.classList.remove('hidden')
                    lightbox.classList.add('flex')
                }
            })
        })
        imgGrid.querySelectorAll('[data-remove-index]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation()
                files.splice(Number(this.getAttribute('data-remove-index')), 1)
                renderImageGrid()
            })
        })
    }

    if (fileInput) fileInput.addEventListener('change', function () {
        var selected = Array.prototype.slice.call(this.files || [])
        selected.forEach(function (file) {
            if (!file.type.match(/^image\//)) return
            var reader = new FileReader()
            reader.onload = function (e) {
                files.push({ url: e.target.result })
                renderImageGrid()
            }
            reader.readAsDataURL(file)
        })
        this.value = ''
    })

    if (lightboxClose) lightboxClose.addEventListener('click', function () {
        lightbox.classList.add('hidden')
        lightbox.classList.remove('flex')
    })
    if (lightbox) lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) {
            lightbox.classList.add('hidden')
            lightbox.classList.remove('flex')
        }
    })

    function getParam(k) {
        var m = window.location.search.match(new RegExp('[?&]' + k + '=([^&]+)'))
        return m ? decodeURIComponent(m[1]) : null
    }

    function normalizeExamType(raw) {
        if (!raw) return null
        var t = String(raw).toLowerCase().trim()
        if (t.indexOf('cbc') !== -1 || t.indexOf('complete blood') !== -1 || t.indexOf('blood count') !== -1) return 'cbc'
        if (t.indexOf('urinal') !== -1 || t.indexOf('urine') !== -1) return 'urinalysis'
        if (t.indexOf('fecal') !== -1 || t.indexOf('stool') !== -1) return 'fecalysis'
        return null
    }

    function collectActiveFields() {
        var section = document.querySelector('[data-exam-section="' + currentType + '"]')
        if (!section) return {}
        var data = {}
        section.querySelectorAll('input.labLabResInput[data-field]').forEach(function (input) {
            data[input.getAttribute('data-field')] = input.value
        })
        return data
    }

    function populateFields(fields) {
        if (!fields) return
        document.querySelectorAll('input.labLabResInput[data-field]').forEach(function (input) {
            var key = input.getAttribute('data-field')
            if (Object.prototype.hasOwnProperty.call(fields, key)) {
                input.value = fields[key] == null ? '' : fields[key]
            }
        })
    }

    function setReadOnlyMode(readOnly) {
        isReadOnly = readOnly
        document.querySelectorAll('input.labLabResInput').forEach(function (input) {
            input.readOnly = readOnly
            input.disabled = readOnly
            input.classList.toggle('bg-slate-50', readOnly)
            input.classList.toggle('text-slate-600', readOnly)
            input.classList.toggle('cursor-not-allowed', readOnly)
        })
        if (saveBtn) {
            saveBtn.classList.toggle('hidden', readOnly)
        }
        if (editBtn) {
            editBtn.classList.toggle('hidden', !readOnly)
        }
        if (uploadLabel) {
            uploadLabel.style.display = readOnly ? 'none' : ''
        }
        if (imgGrid) {
            imgGrid.classList.toggle('is-readonly', readOnly)
        }
        renderImageGrid()
        if (subtitleEl) {
            subtitleEl.textContent = readOnly
                ? 'Viewing the encoded laboratory result for this patient.'
                : 'Encode the laboratory examination result for this patient.'
        }
    }

    if (editBtn) editBtn.addEventListener('click', function () {
        setReadOnlyMode(false)
        if (typeof window.showToast === 'function') window.showToast('You can now edit this result.', 'info')
    })

    function parseResultData(raw) {
        if (!raw) return null
        if (typeof raw === 'object') return raw
        try {
            return JSON.parse(raw)
        } catch (e) {
            return null
        }
    }

    function setSaving(isSaving) {
        if (!saveBtn) return
        saveBtn.disabled = isSaving
        if (saveBtnLabel) saveBtnLabel.textContent = isSaving ? 'Saving...' : 'Save Result'
    }

    function computeSupplyDelta(currentRows, saved) {
        var savedList = saved || []
        var delta = []
        currentRows.forEach(function (row) {
            var prev = savedList.find(function (s) {
                return Number(s.inventory_id) === Number(row.inventory_id)
            })
            var prevQty = prev ? Number(prev.quantity || 0) : 0
            var diff = row.quantity - prevQty
            if (diff > 0) {
                delta.push({
                    inventory_id: row.inventory_id,
                    name: row.name,
                    quantity: diff,
                    stock: row.stock
                })
            }
        })
        return delta
    }

    // Generic POST to the transactions endpoint -> { ok: bool, ... }
    function postTransaction(body) {
        return window.apiFetch(TRANSACTIONS_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        }).then(function (resp) {
            if (!resp.ok) {
                return resp.json().then(function (data) {
                    return { ok: false, data: data, status: resp.status }
                }).catch(function () {
                    return { ok: false, status: resp.status, error: 'HTTP ' + resp.status }
                })
            }
            return resp.json().then(function (data) {
                return { ok: true, data: data }
            }).catch(function () {
                // Saved on the server even if the body is not JSON.
                return { ok: true }
            })
        }).catch(function (err) {
            return { ok: false, error: 'Network error: ' + err.message }
        })
    }

    // ══════════════════════════════════════════════════════════════
    // SAVE RESULT
    // ══════════════════════════════════════════════════════════════
    if (saveBtn) saveBtn.addEventListener('click', function () {
        if (isReadOnly) return

        var labRequestId = getParam('id') || getParam('view')
        if (!labRequestId) {
            if (typeof window.showToast === 'function') window.showToast('Missing lab request ID.', 'error')
            return
        }

        var supplyRows = collectSupplyRows()
        var hasPreviouslySavedSupplies = Array.isArray(savedSupplies)

        if (!supplyRows.length && !hasPreviouslySavedSupplies) {
            if (typeof window.showToast === 'function') window.showToast('Please add at least one supply used (Supplies Used tab) before saving the result.', 'error')
            setMainTab('supplies')
            return
        }

        if (!supplyRows.length && hasPreviouslySavedSupplies) {
            savedSupplies = []
        }

        // ─── PACKED items: only the NEW pieces (delta) are sent to the backend ───
        var packRows = supplyRows.filter(function (r) { return r.packed })
        var packTx = packRows.filter(function (r) { return r.deltaPieces > 0 })

        for (var i = 0; i < packTx.length; i++) {
            var pr = packTx[i]
            if (pr.stockDeduction > pr.stock) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Not enough stock for "' + pr.name + '". Need ' + pr.stockDeduction + ' box(es), only ' + pr.stock + ' available.', 'error')
                }
                setMainTab('supplies')
                return
            }
        }

        // ─── LOOSE items (pack size = 1): stock out transaction ───
        var looseRows = supplyRows.filter(function (r) { return !r.packed })
        var supplyDelta = computeSupplyDelta(looseRows, savedSupplies)
        var overStock = supplyDelta.find(function (r) { return r.quantity > r.stock })
        if (overStock) {
            if (typeof window.showToast === 'function') window.showToast('Not enough stock for "' + overStock.name + '". Only ' + overStock.stock + ' available.', 'error')
            setMainTab('supplies')
            return
        }

        var reason = ''
        var reference = ''
        if (supplyDelta.length || packTx.length) {
            var reasonValue = suppliesReasonSelect ? suppliesReasonSelect.value : ''
            reason = reasonValue
            if (reasonValue === 'Other') {
                reason = suppliesReasonOther ? suppliesReasonOther.value.trim() : ''
                if (!reason) {
                    if (typeof window.showToast === 'function') window.showToast('Please specify the reason for the supplies used.', 'error')
                    setMainTab('supplies')
                    if (suppliesReasonOther) suppliesReasonOther.focus()
                    return
                }
            }
            if (!reason) {
                if (typeof window.showToast === 'function') window.showToast('Select a reason for the supplies used.', 'error')
                setMainTab('supplies')
                return
            }
            reference = suppliesRef ? suppliesRef.value.trim() : ''
        }

        setSaving(true)

        var resultPayload = {
            result_data: JSON.stringify({
                exam_type: currentType,
                fields: collectActiveFields(),
                images: files.map(function (f) { return f.url }),
                supplies: supplyRows.map(function (r) {
                    return {
                        inventory_id: r.inventory_id, name: r.name, unit: r.unit, quantity: r.quantity,
                        entered_qty: r.entered, entered_unit: r.enteredUnit
                    }
                }),
            }),
        }

        window.apiFetch('/laboratory/results/' + labRequestId, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(resultPayload)
        })
        .then(function (r) { return r.json() })
        .then(function (res) {
            if (!res || !res.ok) {
                throw new Error('save_failed')
            }

            var requests = []

            // Loose items -> quantity
            supplyDelta.forEach(function (r) {
                requests.push(postTransaction({
                    inventory_id: r.inventory_id,
                    type: 'out',
                    quantity: r.quantity,
                    reference_number: reference || null,
                    reason: reason
                }))
            })

            // Packed items -> pieces_used (backend updates stock AND quantity_per_pack)
            packTx.forEach(function (r) {
                requests.push(postTransaction({
                    inventory_id: r.inventory_id,
                    type: 'out',
                    pieces_used: r.deltaPieces,
                    reference_number: reference || null,
                    reason: reason
                }))
            })

            return Promise.all(requests)
        })
        .then(function (results) {
            var failures = results.filter(function (res) { return !res || res.ok !== true })
            var allOk = failures.length === 0

            // Item stock changed on the server: force a fresh load next time.
            inventoryItemsLoaded = false

            if (allOk) {
                if (typeof window.showToast === 'function') {
                    window.showToast(
                        (supplyDelta.length || packTx.length)
                            ? 'Result saved and supplies recorded successfully!'
                            : 'Result updated successfully!',
                        'success'
                    )
                }
                savedSupplies = supplyRows.map(function (r) {
                    return {
                        inventory_id: r.inventory_id, quantity: r.quantity,
                        entered_qty: r.entered, entered_unit: r.enteredUnit
                    }
                })
                setReadOnlyMode(true)
            } else {
                console.error('Some supplies failed:', failures)
                if (typeof window.showToast === 'function') window.showToast('Result was saved, but some supplies failed to record. Please check the inventory.', 'error')
            }
        })
        .catch(function (err) {
            if (err && err.message === 'save_failed') {
                if (typeof window.showToast === 'function') window.showToast('Failed to save result.', 'error')
            } else {
                if (typeof window.showToast === 'function') window.showToast('Error saving result.', 'error')
            }
        })
        .finally(function () {
            setSaving(false)
        })
    })

    var labRequestId = getParam('view') || getParam('id')
    var urlType = normalizeExamType(getParam('type') || getParam('exam_type') || getParam('examination') || getParam('service'))

    if (labRequestId && typeof window.fetchDashboardData === 'function') {
        window.fetchDashboardData('laboratory-result', { view: labRequestId })
            .then(function (payload) {
                var d = (payload && payload.data) ? payload.data : {}
                var set = function (id, v) { var el = document.getElementById(id); if (el) el.textContent = (v == null || v === '') ? '-' : String(v) }

                set('labLabResPatient', d.full_name)
                set('labLabResDate', d.exam_date)
                set('labLabResAddress', d.address)

                set('labLabResSuppliesPatient', d.full_name)
                set('labLabResSuppliesDate', d.exam_date)
                set('labLabResSuppliesAddress', d.address)
                set('labLabResSuppliesService', d.service_name)

                resolvedServiceId = d.service_id ?? d.serviceId ?? (d.service && d.service.service_id) ?? null

                if (resolvedServiceId) {
                    serviceFetchPromise = window.apiFetch('/api/services/' + encodeURIComponent(resolvedServiceId), { method: 'GET' })
                        .then(function (r) { return r.json() })
                        .then(function (svcPayload) {
                            var svc = (svcPayload && svcPayload.data) ? svcPayload.data : svcPayload
                            if (svc && Array.isArray(svc.default_supplies)) {
                                serviceDefaultSupplies = svc.default_supplies
                            }
                            return serviceDefaultSupplies
                        })
                        .catch(function () { return null })
                }

                var ageSex = []
                if (d.age != null) ageSex.push(d.age + ' yrs')
                if (d.gender) ageSex.push(d.gender)
                set('labLabResAgeSex', ageSex.length ? ageSex.join(' / ') : null)
                set('labLabResSuppliesAgeSex', ageSex.length ? ageSex.join(' / ') : null)

                var dbType = normalizeExamType(d.service_name)

                var saved = parseResultData(d.result_data)
                var completedStatuses = ['released', 'verified', 'archived']
                var alreadyCompleted = !!(saved && saved.fields) || completedStatuses.indexOf(d.status) !== -1

                var resolvedType = (saved && normalizeExamType(saved.exam_type)) || dbType || urlType || 'other'

                lockToType(resolvedType)

                if (saved && saved.fields) {
                    populateFields(saved.fields)
                }

                if (saved && Array.isArray(saved.images)) {
                    files = saved.images.map(function (url) { return { url: url } })
                }

                if (saved && Array.isArray(saved.supplies)) {
                    savedSupplies = saved.supplies
                } else if (saved && saved.fields) {
                    savedSupplies = []
                } else {
                    savedSupplies = null
                }

                if ((savedSupplies && savedSupplies.length) || resolvedServiceId) {
                    loadInventoryItemsForSupplies()
                }

                if (alreadyCompleted) {
                    setReadOnlyMode(true)
                }
            })
            .catch(function () {
                if (urlType) {
                    lockToType(urlType)
                } else {
                    showType('fecalysis')
                }
            })
    } else {
        var set = function (id, v) { var el = document.getElementById(id); if (el && v) el.textContent = v }
        set('labLabResPatient', getParam('patient'))
        set('labLabResAgeSex', getParam('agesex'))
        set('labLabResDate', getParam('date'))
        set('labLabResBarangay', getParam('barangay'))
        set('labLabResAddress', getParam('address'))
        set('labLabResSuppliesPatient', getParam('patient'))
        set('labLabResSuppliesAgeSex', getParam('agesex'))
        set('labLabResSuppliesDate', getParam('date'))
        set('labLabResSuppliesAddress', getParam('address'))
        set('labLabResSuppliesService', getParam('service'))

        if (urlType) {
            lockToType(urlType)
        } else {
            showType('fecalysis')
        }
    }

    var suppliesRowsBody = document.getElementById('labLabResSuppliesRows')
    var suppliesAddRowBtn = document.getElementById('labLabResSuppliesAddRow')
    var suppliesReasonSelect = document.getElementById('labLabResSuppliesReason')
    var suppliesReasonOtherWrap = document.getElementById('labLabResSuppliesReasonOtherWrap')
    var suppliesReasonOther = document.getElementById('labLabResSuppliesReasonOther')
    var suppliesRef = document.getElementById('labLabResSuppliesRef')
    var suppliesCancelBtn = document.getElementById('labLabResSuppliesCancel')

    var TRANSACTIONS_URL = "{{ url('/laboratory/inventory-transactions') }}"
    var ITEMS_URL = "{{ url('/laboratory/inventory-items') }}"

    var inventoryItems = []
    var inventoryItemsLoaded = false
    var supplyRowCount = 0
    var suppliesSeeded = false

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
    }

    function itemKey(it) { return it.item_id ?? it.id }
    function getItemById(id) {
        for (var i = 0; i < inventoryItems.length; i++) {
            if (String(itemKey(inventoryItems[i])) === String(id)) return inventoryItems[i]
        }
        return null
    }
    function fullPackOf(item) {
        var p = Number(item && item.pack_size)
        return p >= 1 ? p : 1
    }
    // null / '' / undefined -> full pack (same as the backend); 0 -> empty pack.
    function currentQpp(item) {
        var raw = item ? item.quantity_per_pack : null
        if (raw == null || raw === '') return fullPackOf(item)
        var q = Number(raw)
        if (isNaN(q)) return fullPackOf(item)
        return Math.max(0, q)
    }
    function savedQtyFor(id) {
        if (!Array.isArray(savedSupplies)) return 0
        for (var i = 0; i < savedSupplies.length; i++) {
            if (Number(savedSupplies[i].inventory_id) === Number(id)) return Number(savedSupplies[i].quantity) || 0
        }
        return 0
    }

    // ══════════════════════════════════════════════════════════════
    // PACK CALCULATION (same formula as the backend)
    //   usedTotal   = total pieces entered for this result
    //   deltaPieces = only the NEW pieces (usedTotal - already saved) -> what gets sent
    //   The open pack (quantity_per_pack) is ALREADY reduced by earlier saves,
    //   so the delta is applied on top of the current open pack.
    // ══════════════════════════════════════════════════════════════
    function calcPack(item, usedTotal) {
        var full = fullPackOf(item)
        var open = currentQpp(item)
        var delta = Math.max(0, usedTotal - savedQtyFor(itemKey(item)))
        var boxes, packAfter, shortage

        if (delta <= open) {
            boxes = 0
            shortage = 0
            packAfter = open - delta
        } else {
            shortage = delta - open
            boxes = Math.ceil(shortage / full)
            packAfter = (boxes * full) - shortage
        }

        return {
            full: full,
            open: open,
            delta: delta,
            boxes: boxes,
            shortage: shortage,
            packAfter: packAfter
        }
    }

    function seedSuppliesFromServiceDefaults() {
        if (suppliesSeeded) return
        suppliesSeeded = true

        if (savedSupplies && savedSupplies.length) {
            savedSupplies.forEach(function (entry) {
                var hasEntered = entry.entered_qty != null
                addSupplyRow({
                    inventory_id: entry.inventory_id,
                    quantity: hasEntered ? entry.entered_qty : entry.quantity,
                    unitMode: hasEntered ? entry.entered_unit : 'base'
                })
            })
            return
        }

        if (serviceDefaultSupplies && serviceDefaultSupplies.length) {
            serviceDefaultSupplies.forEach(function (entry) {
                addSupplyRow({
                    inventory_id: entry.inventory_id,
                    quantity: entry.quantity || 1,
                    unitMode: 'base'
                })
            })
            return
        }

        addSupplyRow()
    }

    function loadInventoryItemsForSupplies() {
        var doSeed = function () {
            if (!suppliesRowsBody.querySelector('.labLabResSupplyRow')) {
                seedSuppliesFromServiceDefaults()
            }
        }

        var proceedWithSeed = function () {
            if (inventoryItemsLoaded) {
                refreshAllRows()
                doSeed()
                return
            }
            window.apiFetch(ITEMS_URL + '?per_page=200&page=1', { method: 'GET' })
                .then(function (r) { return r.json() })
                .then(function (data) {
                    inventoryItems = Array.isArray(data.data) ? data.data : []
                    inventoryItemsLoaded = true
                    refreshAllRows()
                    doSeed()
                })
                .catch(function () {
                    inventoryItemsLoaded = false
                    document.querySelectorAll('.labLabResSupplyItemSelect').forEach(function (sel) {
                        sel.innerHTML = '<option value="">Could not load items</option>'
                    })
                    doSeed()
                    if (typeof window.showToast === 'function') window.showToast('Could not load inventory items.', 'error')
                })
        }

        if (serviceFetchPromise && !serviceDefaultSupplies) {
            serviceFetchPromise.finally(proceedWithSeed)
        } else {
            proceedWithSeed()
        }
    }

    function selectedItemIds(exceptSelect) {
        var ids = {}
        suppliesRowsBody.querySelectorAll('.labLabResSupplyItemSelect').forEach(function (sel) {
            if (sel !== exceptSelect && sel.value) ids[String(sel.value)] = true
        })
        return ids
    }

    function populateItemSelect(select, selectedId) {
        var taken = selectedItemIds(select)
        var html = '<option value="">Select an item</option>'
        inventoryItems.forEach(function (it) {
            var id = itemKey(it)
            var isCurrent = selectedId != null && selectedId !== '' && String(selectedId) === String(id)
            if (taken[String(id)] && !isCurrent) return
            html += '<option value="' + escapeHtml(id) + '" data-stock="' + escapeHtml(it.quantity ?? 0) + '"' + (isCurrent ? ' selected' : '') + '>' +
                escapeHtml(it.name || it.item_name || '') + '</option>'
        })
        select.innerHTML = html
    }

    function refreshItemSelects() {
        suppliesRowsBody.querySelectorAll('.labLabResSupplyItemSelect').forEach(function (sel) {
            populateItemSelect(sel, sel.value)
        })
    }

    function syncUnitForRow(row, mode) {
        if (!row) return
        var select = row.querySelector('.labLabResSupplyItemSelect')
        var unitSel = row.querySelector('.labLabResSupplyUnitSelect')
        var packBox = row.querySelector('.labLabResSupplyPack')
        if (!select || !unitSel || !packBox) return

        var keep = mode || unitSel.value || 'base'
        var item = getItemById(select.value)
        if (!item) {
            unitSel.innerHTML = '<option value="base">-</option>'
            unitSel.value = 'base'
            packBox.textContent = '-'
            return
        }

        var pack = fullPackOf(item)
        var unit = item.unit || 'Unit'
        packBox.textContent = pack + (pack === 1 ? ' pc' : ' pcs')

        if (pack > 1) {
            unitSel.innerHTML = '<option value="base">Piece</option><option value="pack">' + escapeHtml(unit) + '</option>'
        } else {
            unitSel.innerHTML = '<option value="base">' + escapeHtml(unit) + '</option>'
        }
        unitSel.value = (keep === 'pack' && pack > 1) ? 'pack' : 'base'
        updatePackPreview(row)
    }

    // Preview: "N pcs left" or "Refill X box(es) -> Y pcs left"
    function updatePackPreview(row) {
        if (!row) return
        var select = row.querySelector('.labLabResSupplyItemSelect')
        var qtyInput = row.querySelector('.labLabResSupplyQty')
        var unitSel = row.querySelector('.labLabResSupplyUnitSelect')
        var packBox = row.querySelector('.labLabResSupplyPack')
        if (!select || !qtyInput || !unitSel || !packBox) return

        var item = getItemById(select.value)
        if (!item) { packBox.textContent = '-'; packBox.removeAttribute('title'); return }

        var full = fullPackOf(item)
        if (full <= 1) { packBox.textContent = '1 pc'; packBox.removeAttribute('title'); return }

        var entered = Number(qtyInput.value || 0)
        if (isNaN(entered) || entered < 0) entered = 0
        var used = entered * (unitSel.value === 'pack' ? full : 1)
        var stock = Number(item.quantity) || 0
        var c = calcPack(item, used)

        if (c.boxes === 0) {
            packBox.innerHTML = '<span class="font-semibold text-slate-800">' + c.packAfter + (c.packAfter === 1 ? ' pc' : ' pcs') + '</span>' +
                '<span class="ml-1.5 text-[0.7rem] text-slate-400">of ' + full + ' pcs</span>'
            packBox.title = c.delta + (c.delta === 1 ? ' pc' : ' pcs') + ' used from open pack, ' + c.packAfter + ' pcs left'
        } else {
            var enoughStock = c.boxes <= stock
            var color = enoughStock ? 'text-amber-600' : 'text-red-600'
            var label = enoughStock ? 'Refill' : 'Short'

            packBox.innerHTML =
                '<span class="font-semibold ' + color + '">' + label + ' ' + c.boxes + (c.boxes === 1 ? ' box' : ' boxes') + '</span>' +
                '<span class="ml-1.5 text-[0.7rem] text-slate-400">\u2192 ' + c.packAfter + ' pcs left</span>'
            packBox.title = c.delta + ' used, ' + c.open + ' in open pack, need ' + c.boxes + ' box(es) from stock. New open pack: ' + c.packAfter + ' pcs. Stock: ' + stock
        }
    }

    function refreshAllRows() {
        refreshItemSelects()
        suppliesRowsBody.querySelectorAll('.labLabResSupplyRow').forEach(function (row) {
            syncUnitForRow(row)
        })
    }

    function addSupplyRow(preset) {
        supplyRowCount++
        var fieldCls = 'w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none placeholder:text-slate-400 focus:border-green-400 focus:ring-2 focus:ring-green-100'
        var labelCls = 'block mb-1 text-[0.7rem] text-slate-500'

        var qtyVal = (preset && preset.quantity != null) ? preset.quantity : 1

        var row = document.createElement('div')
        row.className = 'labLabResSupplyRow grid grid-cols-1 gap-4 pb-4 border-b sm:grid-cols-12 sm:items-end border-slate-200/70 last:border-b-0 last:pb-0'
        row.setAttribute('data-row-id', 'supplyRow' + supplyRowCount)
        row.innerHTML =
            '<div class="sm:col-span-4">' +
                '<label class="' + labelCls + '">Supply item</label>' +
                '<select class="labLabResSupplyItemSelect ' + fieldCls + '">' +
                    '<option value="">Loading items...</option>' +
                '</select>' +
            '</div>' +
            '<div class="sm:col-span-2">' +
                '<label class="' + labelCls + '">Quantity</label>' +
                '<input type="number" min="1" step="1" value="' + escapeHtml(qtyVal) + '" class="labLabResSupplyQty ' + fieldCls + '">' +
            '</div>' +
            '<div class="sm:col-span-2">' +
                '<label class="' + labelCls + '">Quantity per pack</label>' +
                '<div class="labLabResSupplyPack flex items-center h-[42px] px-3 text-[0.8rem] rounded-lg border border-slate-200 bg-slate-100 text-slate-600">-</div>' +
            '</div>' +
            '<div class="sm:col-span-2">' +
                '<label class="' + labelCls + '">Unit</label>' +
                '<select class="labLabResSupplyUnitSelect ' + fieldCls + '">' +
                    '<option value="base">-</option>' +
                '</select>' +
            '</div>' +
            '<div class="flex sm:col-span-2 sm:justify-end">' +
                '<button type="button" aria-label="Remove item" class="labLabResSupplyRemove inline-flex items-center justify-center h-10 px-4 mb-px rounded-lg border border-rose-200 bg-white text-[0.78rem] font-semibold text-rose-600 hover:bg-rose-50 hover:border-rose-300 transition-colors">Remove</button>' +
            '</div>'
        suppliesRowsBody.appendChild(row)

        var select = row.querySelector('.labLabResSupplyItemSelect')
        if (inventoryItemsLoaded) {
            populateItemSelect(select, preset && preset.inventory_id)
            syncUnitForRow(row, preset && preset.unitMode)
            refreshItemSelects()
        }

        select.addEventListener('change', function () {
            syncUnitForRow(row, 'base')
            refreshItemSelects()
        })

        row.querySelector('.labLabResSupplyQty').addEventListener('input', function () { updatePackPreview(row) })
        row.querySelector('.labLabResSupplyUnitSelect').addEventListener('change', function () { updatePackPreview(row) })

        row.querySelector('.labLabResSupplyRemove').addEventListener('click', function () {
            row.remove()
            refreshItemSelects()
        })
    }

    if (suppliesAddRowBtn) suppliesAddRowBtn.addEventListener('click', function () { addSupplyRow() })

    if (suppliesReasonSelect) {
        suppliesReasonSelect.addEventListener('change', function () {
            var isOther = suppliesReasonSelect.value === 'Other'
            if (suppliesReasonOtherWrap) suppliesReasonOtherWrap.classList.toggle('hidden', !isOther)
            if (isOther && suppliesReasonOther) suppliesReasonOther.focus()
        })
    }

    if (suppliesCancelBtn) suppliesCancelBtn.addEventListener('click', function () {
        setMainTab('result')
    })

    // ══════════════════════════════════════════════════════════════
    // COLLECT ROWS
    // ══════════════════════════════════════════════════════════════
    function collectSupplyRows() {
        var rows = []
        suppliesRowsBody.querySelectorAll('.labLabResSupplyRow').forEach(function (row) {
            var select = row.querySelector('.labLabResSupplyItemSelect')
            var qtyInput = row.querySelector('.labLabResSupplyQty')
            var unitSel = row.querySelector('.labLabResSupplyUnitSelect')
            var opt = select.options[select.selectedIndex]
            var id = select.value
            var entered = Number(qtyInput.value || 0)
            if (!id || isNaN(entered) || entered <= 0) return

            var item = getItemById(id)
            var full = fullPackOf(item)
            var mode = unitSel ? unitSel.value : 'base'
            var mult = (mode === 'pack' && full > 1) ? full : 1
            var unitOpt = unitSel ? unitSel.options[unitSel.selectedIndex] : null
            var used = entered * mult
            var packed = full > 1

            var deltaPieces = 0
            var stockDeduction = 0
            if (packed) {
                var c = calcPack(item, used)
                deltaPieces = c.delta
                stockDeduction = c.boxes
            }

            rows.push({
                inventory_id: Number(id),
                name: opt ? opt.text : '',
                unit: unitOpt ? unitOpt.text : '',
                stock: opt ? Number(opt.getAttribute('data-stock') || 0) : 0,
                entered: entered,
                enteredUnit: mode,
                quantity: used,
                packed: packed,
                deltaPieces: deltaPieces,
                stockDeduction: stockDeduction
            })
        })
        return rows
    }
})();
</script>