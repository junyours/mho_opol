<div class="space-y-5">

    {{-- ── Page tabs ── --}}
    <div role="tablist" aria-label="Patient registration views" class="flex flex-wrap items-center gap-2">
        <button id="receptionPatientTabRecords" type="button" role="tab" aria-selected="true" aria-controls="receptionPatientRecordsPanel" class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright border-brand bg-brand text-white">
            <x-lucide-clipboard-list class="w-4 h-4" />
            Patient records
        </button>
        <button id="receptionPatientTabRegister" type="button" role="tab" aria-selected="false" aria-controls="receptionRegisterPatientPanel" tabindex="-1" class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright border-slate-200 bg-white text-ink hover:border-brand-bright hover:text-brand">
            <x-lucide-user-plus class="w-4 h-4" />
            Register patient
        </button>
    </div>

    {{-- ═════════════ REGISTER PATIENT ═════════════ --}}
    <div id="receptionRegisterPatientPanel" role="tabpanel" aria-labelledby="receptionPatientTabRegister" class="hidden">
        <div id="receptionRegisterPatientError" class="hidden"></div>
        <div id="receptionRegisterPatientSuccess" class="hidden"></div>
        <pre id="receptionRegisterPatientCredentials" class="hidden"></pre>

        <form id="receptionRegisterPatientForm" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" novalidate>

            <div class="lg:col-span-8 space-y-5 min-w-0">

                {{-- 1. Who --}}
                <section class="bg-white border border-slate-200/70 rounded-2xl p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-green-50 border border-green-200 text-[0.7rem] font-semibold text-green-700">1</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Who are you registering?</h2>
                            <p class="text-xs text-slate-500">Children and family members are registered as dependents under a parent patient.</p>
                        </div>
                    </div>

                    <input id="reception_patient_is_dependent" type="checkbox" class="sr-only">
                    <div class="flex flex-col sm:flex-row gap-3" role="group" aria-label="Registration type">
                        <button type="button" data-reg-mode="patient" class="reception-reg-mode flex-1 min-w-0 rounded-xl border px-4 py-3 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-green-600 bg-green-50 ring-1 ring-green-200">
                            <span class="flex items-center gap-2 text-[0.82rem] font-semibold text-slate-900">
                                <x-lucide-user class="w-4 h-4 text-green-700" /> Adult / regular patient
                            </span>
                            <span class="mt-0.5 block text-[0.72rem] text-slate-500">Has their own record and can get portal access.</span>
                        </button>
                        <button type="button" data-reg-mode="dependent" class="reception-reg-mode flex-1 min-w-0 rounded-xl border px-4 py-3 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white hover:bg-slate-50">
                            <span class="flex items-center gap-2 text-[0.82rem] font-semibold text-slate-900">
                                <x-lucide-baby class="w-4 h-4 text-slate-500" /> Dependent
                            </span>
                            <span class="mt-0.5 block text-[0.72rem] text-slate-500">Linked to a parent or guardian who is already registered.</span>
                        </button>
                    </div>

                    <div id="receptionDependentParentSection" class="hidden mt-5 pt-5 border-t border-line">
                        <label for="reception_parent_search" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Parent or guardian <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input id="reception_parent_search" type="text" readonly class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none cursor-pointer pr-24" placeholder="Choose the parent patient">
                            <input id="reception_parent_user_id" type="hidden">
                            <button id="receptionPrParentPickerBtn" type="button" class="inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-green-200 bg-green-50 text-[0.75rem] font-semibold text-green-700 whitespace-nowrap transition-colors hover:bg-green-100 absolute right-1 top-1 h-8">Browse</button>
                        </div>
                        <div id="receptionParentPreview" class="hidden mt-3 rounded-xl border border-green-200 bg-green-50/60 p-3">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-brand-soft text-brand">
                                    <x-lucide-user class="w-[18px] h-[18px]" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div id="receptionParentPreviewName" class="truncate text-[0.82rem] font-semibold text-slate-900"></div>
                                    <div id="receptionParentPreviewAddress" class="truncate text-[0.72rem] text-slate-500 mt-0.5"></div>
                                    <div id="receptionParentPreviewContact" class="truncate text-[0.72rem] text-slate-500"></div>
                                </div>
                                <button type="button" id="receptionPrParentRemoveBtn" aria-label="Remove parent" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                                    <x-lucide-x class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                        <div id="receptionDependentRelationshipSection" class="hidden mt-3 sm:max-w-xs">
                            <label for="reception_dependent_relationship" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Relationship to the dependent <span class="text-red-500">*</span></label>
                            <select id="reception_dependent_relationship" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                                <option value="">Select</option>
                                <option value="mother">Mother</option>
                                <option value="father">Father</option>
                                <option value="guardian">Guardian</option>
                            </select>
                        </div>
                    </div>
                </section>

                {{-- 2. Personal --}}
                <section class="bg-white border border-slate-200/70 rounded-2xl p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-green-50 border border-green-200 text-[0.7rem] font-semibold text-green-700">2</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Personal details</h2>
                            <p class="text-xs text-slate-500">Enter the name as it appears on the patient's ID.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="min-w-0">
                            <label for="reception_patient_firstname" class="block text-[0.72rem] font-medium text-slate-600 mb-1">First name <span class="text-red-500">*</span></label>
                            <input id="reception_patient_firstname" type="text" required autocomplete="off" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="e.g. Juan">
                        </div>
                        <div class="min-w-0">
                            <label for="reception_patient_middlename" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Middle name <span class="text-slate-400">(optional)</span></label>
                            <input id="reception_patient_middlename" type="text" autocomplete="off" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="e.g. Santos">
                        </div>
                        <div class="min-w-0">
                            <label for="reception_patient_lastname" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Last name <span class="text-red-500">*</span></label>
                            <input id="reception_patient_lastname" type="text" required autocomplete="off" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="e.g. Dela Cruz">
                        </div>
                        <div class="min-w-0 sm:col-span-2">
                            <label for="reception_patient_birthdate" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Birthdate <span class="text-red-500">*</span></label>
                            <div class="flex items-center gap-3">
                                <input id="reception_patient_birthdate" type="date" required class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none sm:max-w-[13rem]">
                                <span id="receptionBirthAge" class="text-[0.78rem] font-medium text-slate-500"></span>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label class="block text-[0.72rem] font-medium text-slate-600 mb-1" id="reception_patient_sex_label">Sex <span class="text-red-500">*</span></label>
                            <select id="reception_patient_sex" required class="sr-only" tabindex="-1" aria-hidden="true">
                                <option value="">Select</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                            <div class="flex gap-2" role="group" aria-labelledby="reception_patient_sex_label">
                                <button type="button" data-sex="male" class="reception-sex-btn flex-1 h-10 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Male</button>
                                <button type="button" data-sex="female" class="reception-sex-btn flex-1 h-10 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Female</button>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 3. Contact & address --}}
                <section class="bg-white border border-slate-200/70 rounded-2xl p-5">
                    <div class="flex items-start gap-3 mb-4">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-green-50 border border-green-200 text-[0.7rem] font-semibold text-green-700">3</span>
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Address and contact</h2>
                            <p id="receptionAddressHelp" class="text-xs text-slate-500">Where the patient lives, and how to reach them.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2 min-w-0">
                            <label id="reception_patient_from_opol_label" class="block text-[0.72rem] font-medium text-slate-600 mb-1">From Opol? <span class="text-red-500">*</span></label>
                            <select id="reception_patient_from_opol" class="sr-only" tabindex="-1" aria-hidden="true">
                                <option value="" selected disabled>Select…</option>
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                            <div class="flex gap-2" role="group" aria-labelledby="reception_patient_from_opol_label">
                                <button type="button" data-opol="1" class="reception-opol-btn flex-1 h-10 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Yes</button>
                                <button type="button" data-opol="0" class="reception-opol-btn flex-1 h-10 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">No</button>
                            </div>
                            <p id="reception_from_opol_help" class="mt-1 text-[0.72rem] text-amber-600">Choose Yes or No first - this decides which barangays are available.</p>
                        </div>
                        <div class="sm:col-span-2 min-w-0">
                            <label id="reception_patient_philhealth_member_label" class="block text-[0.72rem] font-medium text-slate-600 mb-1">PhilHealth member? <span class="text-red-500">*</span></label>
                            <select id="reception_patient_philhealth_member" class="sr-only" tabindex="-1" aria-hidden="true">
                                <option value="" selected disabled>Select…</option>
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                            </select>
                            <div class="flex gap-2" role="group" aria-labelledby="reception_patient_philhealth_member_label">
                                <button type="button" data-philhealth="1" class="reception-philhealth-btn flex-1 h-10 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Yes</button>
                                <button type="button" data-philhealth="0" class="reception-philhealth-btn flex-1 h-10 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">No</button>
                            </div>
                            <p id="reception_philhealth_help" class="mt-1 text-[0.72rem] text-slate-400">Choose Yes if the patient has a PhilHealth membership.</p>
                        </div>
                        <div class="sm:col-span-2 min-w-0">
                            <label for="reception_patient_type" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Patient type (optional)</label>
                            <select id="reception_patient_type" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                                <option value="none">None / Regular</option>
                                <option value="senior">Senior citizen</option>
                                <option value="pwd">PWD</option>
                                <option value="pregnant">Pregnant</option>
                                <option value="hinterlands">Hinterlands</option>
                            </select>
                            <p class="mt-1 text-[0.72rem] text-slate-400">Preselects the patient type for mobile verification, so the patient only needs to show an ID.</p>
                        </div>
                        <div class="sm:col-span-2 min-w-0">
                            <label id="reception_patient_barangay_label" for="reception_patient_barangay_display" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Barangay <span class="text-red-500" id="reception_patient_barangay_req">*</span></label>
                            <div class="relative">
                                <input id="reception_patient_barangay_display" type="text" readonly class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-slate-100 px-3 text-[0.8rem] text-slate-400 placeholder:text-slate-400 transition-colors outline-none cursor-not-allowed pr-36" placeholder="Select From Opol first" disabled>
                                <input id="reception_patient_barangay_id" type="hidden">
                                <button type="button" id="reception_patient_barangay_btn" class="inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-xl border border-slate-200 bg-slate-50 text-[0.75rem] font-medium text-slate-400 whitespace-nowrap transition-colors cursor-not-allowed absolute inset-y-1 right-1" disabled>Select barangay</button>
                            </div>
                            <p id="reception_barangay_help" class="mt-1 text-[0.72rem] text-slate-400"></p>
                        </div>
                        <div class="sm:col-span-2 min-w-0">
                            <label for="reception_patient_address" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Address <span class="text-red-500">*</span></label>
                            <input id="reception_patient_address" type="text" required autocomplete="off" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="House no., street, sitio / purok">
                        </div>
                        <div class="min-w-0">
                            <label id="reception_patient_contact_label" for="reception_patient_contact" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Contact number (optional)</label>
                            <input id="reception_patient_contact" type="tel" inputmode="tel" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="+63 917 555 0123" maxlength="18">
                            <div class="mt-1 text-[0.72rem] text-slate-400">Mobile number starting with 9.</div>
                        </div>
                        <div class="min-w-0">
                            <label id="reception_patient_email_label" for="reception_patient_email" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Email (optional)</label>
                            <input id="reception_patient_email" type="email" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="name@example.com">
                            <div class="mt-1 text-[0.72rem] text-slate-400">Needed only if the patient will use the portal.</div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Summary / submit --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-4 min-w-0">
                <div class="bg-white border border-slate-200/70 rounded-2xl p-5">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Ready to register?</h2>
                    <p id="receptionProgressText" class="text-xs text-slate-500 mt-0.5">0 of 5 required fields done.</p>
                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div id="receptionProgressBar" class="h-full w-0 rounded-full bg-green-600 transition-all duration-200"></div>
                    </div>

                    <ul id="receptionChecklist" class="mt-4 space-y-2 text-[0.78rem]">
                        <li data-check="parent" class="hidden items-center gap-2 text-slate-500"><span class="rec-dot"></span>Parent or guardian</li>
                        <li data-check="name" class="flex items-center gap-2 text-slate-500"><span class="rec-dot"></span>First and last name</li>
                        <li data-check="birthdate" class="flex items-center gap-2 text-slate-500"><span class="rec-dot"></span>Birthdate</li>
                        <li data-check="sex" class="flex items-center gap-2 text-slate-500"><span class="rec-dot"></span>Sex</li>
                        <li data-check="barangay" class="flex items-center gap-2 text-slate-500"><span class="rec-dot"></span>Barangay</li>
                        <li data-check="address" class="flex items-center gap-2 text-slate-500"><span class="rec-dot"></span>Address</li>
                        <li data-check="fromOpol" class="flex items-center gap-2 text-slate-500"><span class="rec-dot"></span>From Opol</li>
                    </ul>

                    <button id="receptionRegisterPatientSubmit" type="submit" class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600 w-full mt-5 h-10">Register patient</button>
                    <p id="receptionRegisterPatientHint" class="mt-3 text-[0.72rem] leading-relaxed text-slate-400">
                        Email and contact number are optional. If email is omitted, the patient can still be registered and the portal can be activated later from Patient Details.
                    </p>
                </div>
            </aside>
        </form>
    </div>

    {{-- ═════════════ PATIENT RECORDS ═════════════ --}}
    <div id="receptionPatientRecordsPanel" role="tabpanel" aria-labelledby="receptionPatientTabRecords" class="space-y-5">

        <div class="bg-white border border-slate-200/70 rounded-2xl p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
                <div>
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Filters</h2>
                    <p class="text-xs text-slate-500">Search by name, match a patient from known details, or narrow by age group.</p>
                </div>
                <button type="button" id="receptionPrRefreshBtn" class="inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright self-start">
                    <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                    Refresh
                </button>
            </div>

            <div id="receptionPrPatientsError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-6 min-w-0">
                    <label for="reception_pr_patients_search" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Search patient name</label>
                    <input id="reception_pr_patients_search" type="text" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="Search by name (starts with)">
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="reception_pr_sort" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Sort &amp; Filter</label>
                    <select id="reception_pr_sort" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                        <option value="visit_asc">Last Visit ASC</option>
                        <option value="visit_desc">Last Visit DESC</option>
                    </select>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label for="reception_pr_residency" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Residency</label>
                    <select id="reception_pr_residency" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none">
                        <option value="">All</option>
                        <option value="1">Opol resident</option>
                        <option value="0">Outside Opol</option>
                    </select>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <button type="button" id="receptionPrMatchBtn" class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                        <x-lucide-user-search class="w-[15px] h-[15px] shrink-0" />
                        Match a patient
                    </button>
                </div>
            </div>

            <div id="receptionPrMatchActiveBar" class="hidden mt-3 flex-wrap items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50/60 px-3 py-2">
                <div class="flex items-center gap-2 min-w-0 flex-1">
                    <x-lucide-user-search class="w-4 h-4 text-green-700 shrink-0" />
                    <span class="text-[0.75rem] font-semibold text-green-800 truncate" id="receptionPrMatchSummary">Deep matching active</span>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="receptionPrMatchEditBtn" class="inline-flex items-center gap-1 h-8 px-2.5 rounded-lg border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700">
                        <x-lucide-pencil class="w-[13px] h-[13px]" /> Edit
                    </button>
                    <button type="button" id="receptionPrMatchExitBtn" title="Clear deep matching and restore search" class="inline-flex items-center gap-1 h-8 px-2.5 rounded-lg border border-red-200 bg-white text-[0.72rem] font-semibold text-red-700 whitespace-nowrap transition-colors hover:bg-red-50">
                        <x-lucide-x class="w-[13px] h-[13px]" /> Clear
                    </button>
                </div>
            </div>

            <div class="mt-4">
                <div class="block text-[0.72rem] font-medium text-slate-600 mb-1">Age group</div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="reception-pr-age-filter inline-flex items-center gap-2 h-9 px-3 rounded-xl border text-[0.75rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-green-600 bg-green-600 text-white" data-age-filter="all">All <span id="receptionPrAgeCountAll" class="inline-flex items-center rounded-full bg-white/20 px-2 py-0.5 text-[0.68rem] font-semibold text-white tabular-nums">0</span></button>
                    <button type="button" class="reception-pr-age-filter inline-flex items-center gap-2 h-9 px-3 rounded-xl border text-[0.75rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-age-filter="0_5">Infants/Toddlers&nbsp;(0–5) <span id="receptionPrAgeCount0_5" class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-semibold text-slate-700 tabular-nums">0</span></button>
                    <button type="button" class="reception-pr-age-filter inline-flex items-center gap-2 h-9 px-3 rounded-xl border text-[0.75rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-age-filter="6_12">School Age&nbsp;(6–12) <span id="receptionPrAgeCount6_12" class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-semibold text-slate-700 tabular-nums">0</span></button>
                    <button type="button" class="reception-pr-age-filter inline-flex items-center gap-2 h-9 px-3 rounded-xl border text-[0.75rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-age-filter="13_19">Adolescents&nbsp;(13–19) <span id="receptionPrAgeCount13_19" class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-semibold text-slate-700 tabular-nums">0</span></button>
                    <button type="button" class="reception-pr-age-filter inline-flex items-center gap-2 h-9 px-3 rounded-xl border text-[0.75rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-age-filter="20_64">Adults&nbsp;(20–64) <span id="receptionPrAgeCount20_64" class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-semibold text-slate-700 tabular-nums">0</span></button>
                    <button type="button" class="reception-pr-age-filter inline-flex items-center gap-2 h-9 px-3 rounded-xl border text-[0.75rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-age-filter="65_up">Senior Citizens&nbsp;(65+) <span id="receptionPrAgeCount65Up" class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-semibold text-slate-700 tabular-nums">0</span></button>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200/70 rounded-2xl overflow-hidden">
            <div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[420px] md:min-h-[610px]">
                <table class="min-w-[640px] w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                            <th class="py-2.5 px-3 font-semibold rounded-l-lg">Patient</th>
                            <th class="py-2.5 px-3 font-semibold hidden lg:table-cell">Residency</th>
                            <th class="py-2.5 px-3 font-semibold hidden lg:table-cell">PhilHealth member</th>
                            <th class="py-2.5 px-3 font-semibold hidden lg:table-cell">Barangay</th>
                            <th class="py-2.5 px-3 font-semibold hidden xl:table-cell">Address</th>
                            <th class="py-2.5 px-3 font-semibold hidden sm:table-cell">Age</th>
                            <th class="py-2.5 px-3 font-semibold hidden md:table-cell">Sex</th>
                            <th class="py-2.5 px-3 font-semibold hidden md:table-cell">Type</th>
                            <th class="py-2.5 px-3 font-semibold text-right rounded-r-lg">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="reception_pr_patients_table_body">
                        <tr>
                            <td colspan="9" class="py-4 text-center text-[0.78rem] text-slate-400">Loading patients…</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
                <span id="receptionPrResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
                <div id="receptionPrPagination" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>
    </div>
</div>

<style>
    .rec-dot { width: 1rem; height: 1rem; border-radius: 9999px; border: 1.5px solid #cbd5e1; flex-shrink: 0; background: #fff; }
    #receptionChecklist li.is-done { color: #15803d; }
    #receptionChecklist li.is-done .rec-dot { border-color: #16a34a; background: #16a34a url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center/70% no-repeat; }
</style>

{{-- ═════ Modals ═════ --}}

{{-- Register confirmation --}}
<div id="receptionRegisterPatientConfirmOverlay" class="hidden fixed inset-0 z-[90] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md max-h-[90vh] flex flex-col bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]">
        <div class="px-5 py-4 border-b border-line flex items-start gap-3 shrink-0">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-amber-50 border border-amber-100 text-amber-700">
                <x-lucide-info class="w-[18px] h-[18px]" />
            </span>
            <div class="min-w-0">
                <h3 id="receptionRegisterPatientConfirmMessage" class="text-[0.95rem] font-semibold text-slate-900">Register this patient?</h3>
                <p id="receptionRegisterPatientConfirmSubtitle" class="text-[0.75rem] text-slate-500">Check the details below before confirming.</p>
            </div>
        </div>
        <div id="receptionRegisterPatientConfirmDetails" class="px-5 py-4 overflow-y-auto min-h-0 space-y-2"></div>
        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button" id="receptionRegisterPatientConfirmCancel" class="inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Go back</button>
            <button type="button" id="receptionRegisterPatientConfirmOk" class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600">Confirm registration</button>
        </div>
    </div>
</div>

{{-- Parent picker --}}
<div id="receptionPrParentPickerOverlay" class="hidden fixed inset-0 z-[80] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-5xl h-[88vh] bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)] overflow-hidden grid grid-cols-1 md:grid-cols-2">
        <div class="border-b md:border-b-0 md:border-r border-line flex flex-col min-h-0">
            <div class="px-5 py-4 border-b border-line shrink-0 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[0.95rem] font-semibold text-slate-900">Select parent</div>
                    <div class="text-[0.75rem] text-slate-500">Choose the parent or guardian of the dependent.</div>
                </div>
                <button type="button" id="receptionPrParentPickerClose" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="px-5 py-3 border-b border-line shrink-0">
                <label for="receptionPrParentPickerSearch" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Search</label>
                <input id="receptionPrParentPickerSearch" type="text" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="Name, email, contact or address">
                <button type="button" id="receptionPrParentMatchBtn" class="mt-2 w-full h-9 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700">
                    <x-lucide-user-search class="w-[14px] h-[14px]" /> Match a patient
                </button>
                <div id="receptionPrParentMatchBar" class="hidden mt-2 items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50/60 px-3 py-1.5">
                    <span id="receptionPrParentMatchSummary" class="text-[0.72rem] font-semibold text-green-800 truncate">Matching active</span>
                    <button type="button" id="receptionPrParentMatchClearBtn" class="shrink-0 inline-flex items-center gap-1 h-7 px-2 rounded-lg border border-red-200 bg-white text-[0.7rem] font-semibold text-red-700 hover:bg-red-50">
                        <x-lucide-x class="w-3 h-3" /> Clear
                    </button>
                </div>
                <div id="receptionPrParentPickerListLabel" class="mt-2 text-[0.72rem] text-slate-500">Latest patients</div>
            </div>
            <div id="receptionPrParentPickerListBody" class="flex-1 overflow-y-auto p-4 space-y-2 scrollbar-hidden">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Loading patients…</div>
            </div>
        </div>
        <div class="flex flex-col min-h-0 bg-slate-50/60">
            <div class="px-5 py-4 border-b border-line shrink-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Details</div>
                <div class="text-[0.75rem] text-slate-500">Review the selected patient before confirming.</div>
            </div>
            <div id="receptionPrParentPickerDetailBody" class="flex-1 overflow-y-auto p-5">
                <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a patient to view details.</div>
            </div>
            <div class="px-5 py-4 border-t border-line bg-white shrink-0 flex flex-wrap items-center justify-end gap-2">
                <button type="button" id="receptionPrParentPickerCancel" class="inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Cancel</button>
                <button type="button" id="receptionPrParentPickerConfirmBtn" class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600" disabled>Select parent</button>
            </div>
        </div>
    </div>
</div>

{{-- Barangay picker --}}
<div id="receptionBarangayPickerOverlay" class="hidden fixed inset-0 z-[85] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-md h-[85vh] bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Choose barangay</div>
                <div class="text-[0.75rem] text-slate-500">Tap a barangay to select it.</div>
            </div>
            <button type="button" id="receptionBarangayPickerClose" aria-label="Close" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="px-5 py-3 border-b border-line shrink-0">
            <label for="receptionBarangayPickerSearch" class="block text-[0.72rem] font-medium text-slate-600 mb-1">Search</label>
            <div class="relative">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><x-lucide-search class="w-[14px] h-[14px]" /></span>
                <input id="receptionBarangayPickerSearch" type="text" autocomplete="off" class="w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none pl-9" placeholder="Search barangay">
            </div>
        </div>
        <div id="receptionBarangayPickerListBody" class="flex-1 overflow-y-auto p-4 space-y-1.5 scrollbar-hidden">
            <div class="py-8 text-center text-[0.78rem] text-slate-400">Loading barangays…</div>
        </div>
        <div class="px-5 py-4 border-t border-line flex items-center justify-between gap-2 shrink-0">
            <button type="button" id="receptionBarangayPickerClear" class="inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Clear selection</button>
            <button type="button" id="receptionBarangayPickerCancel" class="inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Cancel</button>
        </div>
    </div>
</div>

{{-- Match Modal --}}
<div id="receptionPrMatchModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 items-center justify-center p-4">
    <div class="w-full max-w-2xl max-h-[90vh] bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex flex-col">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
            <div>
                <div class="text-sm font-semibold text-slate-900">Match a patient</div>
                <div class="text-[0.72rem] text-slate-500">Fill in any details you know - the closest matches will be returned.</div>
            </div>
            <button type="button" id="receptionPrMatchModalClose" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                <x-lucide-x class="w-[20px] h-[20px]" />
            </button>
        </div>

        <div class="px-5 py-4 overflow-y-auto scrollbar-hidden shrink">
            <div id="receptionPrMatchModalError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="receptionPrMatchLastname" class="block text-[0.7rem] text-slate-600 mb-1">Last name</label>
                    <input type="text" id="receptionPrMatchLastname" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Dela Cruz">
                </div>
                <div>
                    <label for="receptionPrMatchFirstname" class="block text-[0.7rem] text-slate-600 mb-1">First name</label>
                    <input type="text" id="receptionPrMatchFirstname" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Juan">
                </div>
                <div>
                    <label for="receptionPrMatchMiddlename" class="block text-[0.7rem] text-slate-600 mb-1">Middle name</label>
                    <input type="text" id="receptionPrMatchMiddlename" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Santos">
                </div>
                <div>
                    <label for="receptionPrMatchSex" class="block text-[0.7rem] text-slate-600 mb-1">Sex</label>
                    <select id="receptionPrMatchSex" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                        <option value="">- Any -</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div>
                    <label for="receptionPrMatchBirthdate" class="block text-[0.7rem] text-slate-600 mb-1">Birthdate</label>
                    <input type="date" id="receptionPrMatchBirthdate" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                </div>
                <div>
                    <label for="receptionPrMatchNationality" class="block text-[0.7rem] text-slate-600 mb-1">Nationality</label>
                    <input type="text" id="receptionPrMatchNationality" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Filipino">
                </div>
                <div class="sm:col-span-2">
                    <label for="receptionPrMatchAddress" class="block text-[0.7rem] text-slate-600 mb-1">Address</label>
                    <input type="text" id="receptionPrMatchAddress" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Brgy. San Isidro, Lopez, Quezon">
                </div>
                <div>
                    <label for="receptionPrMatchPhilhealth" class="block text-[0.7rem] text-slate-600 mb-1">PHIC / PhilHealth No.</label>
                    <input type="text" id="receptionPrMatchPhilhealth" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. 12-345678901-2">
                </div>
                <div>
                    <label for="receptionPrMatchEmail" class="block text-[0.7rem] text-slate-600 mb-1">Email</label>
                    <input type="text" id="receptionPrMatchEmail" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. juan@example.com">
                </div>
                <div>
                    <label for="receptionPrMatchContactNumber" class="block text-[0.7rem] text-slate-600 mb-1">Contact number</label>
                    <input type="tel" id="receptionPrMatchContactNumber" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. +63 917 123 4567">
                </div>
            </div>
        </div>

        <div class="px-5 py-4 border-t border-line flex items-center justify-between gap-2 shrink-0">
            <button type="button" id="receptionPrMatchClearBtn" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[0.75rem] font-semibold text-slate-600 hover:bg-slate-50">
                <x-lucide-eraser class="w-[14px] h-[14px]" />
                Clear all fields
            </button>
            <button type="button" id="receptionPrMatchSearchBtn" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-[0.75rem] font-semibold text-white hover:bg-indigo-700">
                <x-lucide-search class="w-[14px] h-[14px]" />
                Search patient
            </button>
        </div>
    </div>
</div>

{{-- Patient Details Modal --}}
<div id="receptionPrViewOverlay" class="hidden fixed inset-0 z-[60] bg-slate-900/40 items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)] flex flex-col">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
            <div>
                <div id="receptionPrViewTitle" class="text-sm font-semibold text-slate-900">Patient Details</div>
                <div id="receptionPrViewSubtitle" class="text-[0.72rem] text-slate-500">View patient profile information.</div>
            </div>
            <button type="button" id="receptionPrViewClose" class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                <x-lucide-x class="w-[20px] h-[20px]" />
            </button>
        </div>

        <div id="receptionPrViewTabs" class="px-5 py-3 border-b border-line flex items-center gap-1.5 overflow-x-auto scrollbar-hidden shrink-0">
            <button type="button" class="reception-pr-view-tab px-3 py-1.5 rounded-xl text-[0.75rem] font-semibold border border-green-600 bg-green-600 text-white" data-view-tab="profile">Profile Info</button>
            <button type="button" class="reception-pr-view-tab px-3 py-1.5 rounded-xl text-[0.75rem] font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="verification">Type &amp; Verification</button>
            <button type="button" class="reception-pr-view-tab px-3 py-1.5 rounded-xl text-[0.75rem] font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="background">Medical Background</button>
            <button type="button" class="reception-pr-view-tab px-3 py-1.5 rounded-xl text-[0.75rem] font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="visits">Visit History</button>
            <button type="button" class="reception-pr-view-tab px-3 py-1.5 rounded-xl text-[0.75rem] font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="vitals">Vitals History</button>
            <button type="button" id="receptionPrViewTabDependentsBtn" class="reception-pr-view-tab px-3 py-1.5 rounded-xl text-[0.75rem] font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" data-view-tab="dependents">Dependents</button>
        </div>

        <div id="receptionPrViewBody" class="p-5 overflow-y-auto flex-1">
            {{-- Profile Info Tab --}}
            <div id="receptionPrViewTabProfile" class="reception-pr-view-tab-content min-h-[420px]">
                <div class="flex gap-2 mb-4">
                    <button type="button" id="receptionPrViewEditBtn" class="inline-flex items-center gap-1 text-[0.78rem] font-semibold text-green-700 hover:text-green-800 transition-colors">
                        Edit Info
                    </button>
                </div>

                <div id="receptionPrViewProfileDisplay">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-5">
                        <div class="md:col-span-3 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Last name</label>
                                    <div id="receptionPrDetailLastname" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">First name</label>
                                    <div id="receptionPrDetailFirstname" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Middle name</label>
                                    <div id="receptionPrDetailMiddlename" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Sex</label>
                                    <div id="receptionPrDetailSex" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Birthdate</label>
                                    <div id="receptionPrDetailBirthdate" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Civil status</label>
                                    <div id="receptionPrDetailCivilStatus" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Nationality</label>
                                    <div id="receptionPrDetailNationality" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Occupation</label>
                                    <div id="receptionPrDetailOccupation" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[0.7rem] text-slate-600 mb-1">Barangay</label>
                                <div id="receptionPrDetailBarangay" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">-</div>
                            </div>
                            <div>
                                <label class="block text-[0.7rem] text-slate-600 mb-1">Address</label>
                                <div id="receptionPrDetailAddress" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">-</div>
                            </div>
                            <hr class="border-line">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">PHIC Number</label>
                                    <div id="receptionPrDetailPhic" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact</label>
                                    <div id="receptionPrDetailEmergContact" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact number</label>
                                <div id="receptionPrDetailEmergNumber" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                                <div class="text-[0.72rem] font-semibold text-slate-700 mb-3">Profile Photo</div>
                                <div class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                                    <div id="receptionPrViewProfilePic">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    </div>
                                </div>
                                <div class="mt-4 space-y-3 text-left">
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Contact number</label>
                                    <div id="receptionPrDetailContact" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">-</div>
                                    <div>
                                        <label class="block text-[0.7rem] text-slate-600 mb-1">Email</label>
                                        <div id="receptionPrDetailEmail" class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg break-all">-</div>
                                    </div>
                                    <div id="receptionPrDetailPortalCard" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                                        <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Patient Portal</div>
                                        <div id="receptionPrDetailPortalStatus" class="mt-1 text-[0.8rem] font-semibold">-</div>
                                        <div id="receptionPrDetailPortalHint" class="mt-1 text-[0.72rem]">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="receptionPrViewProfileEdit" class="hidden">
                    <div id="receptionPrViewEditError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
                    <form id="receptionPrViewEditForm" class="grid grid-cols-1 md:grid-cols-5 gap-5">
                        <div class="md:col-span-3 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="receptionPrViewEditLastname" class="block text-[0.7rem] text-slate-600 mb-1">Last name</label>
                                    <input id="receptionPrViewEditLastname" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                                <div>
                                    <label for="receptionPrViewEditFirstname" class="block text-[0.7rem] text-slate-600 mb-1">First name</label>
                                    <input id="receptionPrViewEditFirstname" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                                <div>
                                    <label for="receptionPrViewEditMiddlename" class="block text-[0.7rem] text-slate-600 mb-1">Middle name <span class="text-slate-400">(optional)</span></label>
                                    <input id="receptionPrViewEditMiddlename" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="N/A">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[0.7rem] text-slate-600 mb-1">Sex</label>
                                    <div class="flex items-center gap-4 pt-1">
                                        <label class="flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                            <input type="radio" name="receptionPrViewEditSex" value="Male" class="rounded-full text-green-600 focus:ring-green-500"> Male
                                        </label>
                                        <label class="flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                            <input type="radio" name="receptionPrViewEditSex" value="Female" class="rounded-full text-green-600 focus:ring-green-500"> Female
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <label for="receptionPrViewEditBirthdate" class="block text-[0.7rem] text-slate-600 mb-1">Birthdate</label>
                                    <input id="receptionPrViewEditBirthdate" type="date" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                                <div>
                                    <label for="receptionPrViewEditCivilStatus" class="block text-[0.7rem] text-slate-600 mb-1">Civil status</label>
                                    <select id="receptionPrViewEditCivilStatus" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                        <option value="">Select</option>
                                        <option value="Single">Single</option>
                                        <option value="Married">Married</option>
                                        <option value="Annulled">Annulled</option>
                                        <option value="Legally Separated">Legally Separated</option>
                                        <option value="Widowed">Widowed</option>
                                        <option value="Divorced">Divorced</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="receptionPrViewEditNationalitySelect" class="block text-[0.7rem] text-slate-600 mb-1">Nationality</label>
                                    <div id="receptionPrViewEditNationalityField" class="flex gap-2">
                                        <select id="receptionPrViewEditNationalitySelect" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                            <option value="">None</option>
                                            <option value="Filipino">Filipino</option>
                                            <option value="__others__">Other/s specify</option>
                                        </select>
                                        <input id="receptionPrViewEditNationality" type="text" class="w-0 hidden rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Please specify">
                                    </div>
                                </div>
                                <div>
                                    <label for="receptionPrViewEditOccupation" class="block text-[0.7rem] text-slate-600 mb-1">Occupation</label>
                                    <input id="receptionPrViewEditOccupation" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                            </div>
                            <div>
                                <label for="receptionPrViewEditBarangayDisplay" class="block text-[0.7rem] text-slate-600 mb-1">Barangay</label>
                                <div class="relative">
                                    <input id="receptionPrViewEditBarangayDisplay" type="text" readonly class="w-full cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-2 pr-32 text-xs text-slate-800 placeholder:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="No barangay selected">
                                    <input id="receptionPrViewEditBarangay" type="hidden">
                                    <button type="button" id="receptionPrViewEditBarangayBtn" class="absolute inset-y-1 right-1 inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-[0.7rem] font-semibold text-slate-700 hover:bg-slate-100">Select barangay</button>
                                </div>
                            </div>
                            <div>
                                <label for="receptionPrViewEditAddress" class="block text-[0.7rem] text-slate-600 mb-1">Address</label>
                                <textarea id="receptionPrViewEditAddress" rows="3" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none resize-y" placeholder="House no., street, sitio / purok"></textarea>
                            </div>
                            <hr class="border-line">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="receptionPrViewEditPhilhealth" class="block text-[0.7rem] text-slate-600 mb-1">PHIC Number</label>
                                    <input id="receptionPrViewEditPhilhealth" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="01-234567890-1" maxlength="14">
                                </div>
                                <div>
                                    <label for="receptionPrViewEditEmergencyContact" class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact</label>
                                    <input id="receptionPrViewEditEmergencyContact" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                </div>
                            </div>
                            <div>
                                <label for="receptionPrViewEditEmergencyContactNumber" class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact number</label>
                                <input id="receptionPrViewEditEmergencyContactNumber" type="tel" inputmode="tel" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="+63 917 555 0123" maxlength="18">
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                                <div class="text-[0.72rem] font-semibold text-slate-700 mb-3">Profile Photo</div>
                                <div id="receptionPrViewEditProfilePreview" class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </div>
                                <div class="mt-3">
                                    <label for="receptionPrViewEditProfileUpload" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-green-200 bg-green-50 text-[0.72rem] font-semibold text-green-700 hover:bg-green-100 cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        Upload photo
                                    </label>
                                    <input id="receptionPrViewEditProfileUpload" type="file" accept="image/*" class="hidden">
                                </div>
                                <div class="mt-4 space-y-3 text-left">
                                    <div>
                                        <label for="receptionPrViewEditEmail" class="block text-[0.7rem] text-slate-600 mb-1">Email</label>
                                        <input id="receptionPrViewEditEmail" type="email" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Email address">
                                        <div class="mt-1 text-[0.68rem] text-slate-400">Optional until the patient portal is activated.</div>
                                    </div>
                                    <div id="receptionPrViewPortalCard" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                                        <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Patient Portal</div>
                                        <div id="receptionPrViewPortalStatus" class="mt-1 text-[0.8rem] font-semibold">-</div>
                                        <div id="receptionPrViewPortalHint" class="mt-1 text-[0.72rem]">-</div>
                                        <button type="button" id="receptionPrViewActivatePortalBtn" class="mt-3 inline-flex items-center justify-center gap-2 rounded-xl border border-green-200 bg-green-50 px-3 py-2 text-[0.75rem] font-semibold text-green-700 hover:bg-green-100 disabled:cursor-not-allowed disabled:opacity-60">
                                            <span id="receptionPrViewActivatePortalSpinner" class="hidden w-3.5 h-3.5 border-2 border-green-300 border-t-green-700 rounded-full animate-spin"></span>
                                            <span id="receptionPrViewActivatePortalLabel">Activate Patient Portal</span>
                                        </button>
                                        <button type="button" id="receptionPrViewResendCredentialsBtn" class="mt-2 hidden w-full items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[0.75rem] font-semibold text-amber-700 hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-60">
                                            <span id="receptionPrViewResendCredentialsSpinner" class="hidden w-3.5 h-3.5 border-2 border-amber-300 border-t-amber-700 rounded-full animate-spin"></span>
                                            <span id="receptionPrViewResendCredentialsLabel">Resend Credentials</span>
                                        </button>
                                    </div>
                                    <div>
                                        <label for="receptionPrViewEditContact" class="block text-[0.7rem] text-slate-600 mb-1">Contact number</label>
                                        <input id="receptionPrViewEditContact" type="tel" inputmode="tel" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="+63 917 555 0123" maxlength="18">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="md:col-span-5 flex items-center justify-end gap-2 pt-2 border-t border-line">
                            <button type="button" id="receptionPrViewEditCancel" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                            <button type="submit" id="receptionPrViewEditSave" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors disabled:opacity-60 disabled:hover:bg-green-600">
                                <span id="receptionPrViewEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                <span id="receptionPrViewEditSaveLabel">Save changes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Type & Verification Tab --}}
            <div id="receptionPrViewTabVerification" class="hidden reception-pr-view-tab-content min-h-[420px]">
                <div class="space-y-3">
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                        <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Verification status</div>
                        <div id="receptionPrViewVerificationStatus" class="text-[0.8rem] font-semibold text-slate-800 mt-1">-</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                        <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Patient type</div>
                        <div id="receptionPrViewPatientType" class="text-[0.8rem] font-semibold text-slate-800 mt-1">-</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                        <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Verification ID</div>
                        <div id="receptionPrViewVerificationId" class="text-[0.8rem] font-semibold text-slate-800 mt-1">-</div>
                    </div>
                </div>
            </div>

            {{-- Medical Background Tab --}}
            <div id="receptionPrViewTabBackground" class="hidden reception-pr-view-tab-content min-h-[420px]"></div>
            {{-- Visit History Tab --}}
            <div id="receptionPrViewTabVisits" class="hidden reception-pr-view-tab-content min-h-[420px]"></div>
            {{-- Vitals History Tab --}}
            <div id="receptionPrViewTabVitals" class="hidden reception-pr-view-tab-content min-h-[420px]"></div>
            {{-- Dependents Tab --}}
            <div id="receptionPrViewTabDependents" class="hidden reception-pr-view-tab-content min-h-[420px]"></div>
        </div>
    </div>
</div>

{{-- Visit Details Modal --}}
<div id="recVisitDetailOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)]">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between sticky top-0 bg-white z-10">
            <div>
                <div class="text-sm font-semibold text-slate-900">Visit Details</div>
                <div id="recVisitDetailSubtitle" class="text-[0.72rem] text-slate-500">Appointment and clinical information.</div>
            </div>
            <button type="button" id="recVisitDetailClose" class="text-slate-400 hover:text-slate-600">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="p-5 space-y-4" id="recVisitDetailBody">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Appointment date</div>
                    <div id="recVisitDetailDate" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Doctor</div>
                    <div id="recVisitDetailDoctor" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Services inquired</div>
                <div id="recVisitDetailServices" class="text-[0.8rem] text-slate-700 mt-1">-</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Fees</div>
                    <div id="recVisitDetailFees" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Payment status</div>
                    <div id="recVisitDetailPayment" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Status</div>
                    <div id="recVisitDetailStatus" class="mt-1">-</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                    <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Appointment type</div>
                    <div id="recVisitDetailApptType" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Diagnosis</div>
                <div id="recVisitDetailDiagnosis" class="text-[0.8rem] text-slate-700 mt-1">-</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Treatment notes</div>
                <div id="recVisitDetailTreatment" class="text-[0.8rem] text-slate-700 mt-1">-</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Prescriptions</div>
                <div id="recVisitDetailPrescriptions" class="text-[0.8rem] text-slate-700 mt-1">-</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">
                <div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Laboratory</div>
                <div id="recVisitDetailLab" class="text-[0.8rem] text-slate-700 mt-1">-</div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Patient Modal (drawer duplicate; kept for JS compatibility) --}}
<div id="receptionPrEditOverlay" class="hidden fixed inset-0 z-[60] bg-slate-900/40 items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)]">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between">
            <div>
                <div class="text-sm font-semibold text-slate-900">Edit Patient Info</div>
                <div id="receptionPrEditSubtitle" class="text-[0.72rem] text-slate-500">Update patient profile information.</div>
            </div>
            <button type="button" id="receptionPrEditClose" class="text-slate-400 hover:text-slate-600">
                <x-lucide-x class="w-[20px] h-[20px]" />
            </button>
        </div>
        <div class="p-5">
            <div id="receptionPrEditError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
            <form id="receptionPrEditForm" class="grid grid-cols-1 md:grid-cols-5 gap-5">
                <div class="md:col-span-3 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="receptionPrEditLastname" class="block text-[0.7rem] text-slate-600 mb-1">Last name</label>
                            <input id="receptionPrEditLastname" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                        </div>
                        <div>
                            <label for="receptionPrEditFirstname" class="block text-[0.7rem] text-slate-600 mb-1">First name</label>
                            <input id="receptionPrEditFirstname" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                        </div>
                        <div>
                            <label for="receptionPrEditMiddlename" class="block text-[0.7rem] text-slate-600 mb-1">Middle name <span class="text-slate-400">(optional)</span></label>
                            <input id="receptionPrEditMiddlename" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="N/A">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[0.7rem] text-slate-600 mb-1">Sex</label>
                            <div class="flex items-center gap-4 pt-1">
                                <label class="flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                    <input type="radio" name="receptionPrEditSex" value="Male" class="rounded-full text-green-600 focus:ring-green-500"> Male
                                </label>
                                <label class="flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                    <input type="radio" name="receptionPrEditSex" value="Female" class="rounded-full text-green-600 focus:ring-green-500"> Female
                                </label>
                            </div>
                        </div>
                        <div>
                            <label for="receptionPrEditBirthdate" class="block text-[0.7rem] text-slate-600 mb-1">Birthdate</label>
                            <input id="receptionPrEditBirthdate" type="date" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                        </div>
                        <div>
                            <label for="receptionPrEditCivilStatus" class="block text-[0.7rem] text-slate-600 mb-1">Civil status</label>
                            <select id="receptionPrEditCivilStatus" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                <option value="">Select</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Annulled">Annulled</option>
                                <option value="Legally Separated">Legally Separated</option>
                                <option value="Widowed">Widowed</option>
                                <option value="Divorced">Divorced</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="receptionPrEditNationalitySelect" class="block text-[0.7rem] text-slate-600 mb-1">Nationality</label>
                            <div id="receptionPrEditNationalityField" class="flex gap-2">
                                <select id="receptionPrEditNationalitySelect" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                                    <option value="">None</option>
                                    <option value="Filipino">Filipino</option>
                                    <option value="__others__">Other/s specify</option>
                                </select>
                                <input id="receptionPrEditNationality" type="text" class="w-0 hidden rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Please specify">
                            </div>
                        </div>
                        <div>
                            <label for="receptionPrEditOccupation" class="block text-[0.7rem] text-slate-600 mb-1">Occupation</label>
                            <input id="receptionPrEditOccupation" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[0.7rem] text-slate-600 mb-1">From Opol? <span class="text-red-500">*</span></label>
                        <div class="flex gap-2" role="group" aria-labelledby="receptionPrEditFromOpolLabel">
                            <button type="button" id="receptionPrEditFromOpolYes" class="flex-1 rounded-lg border px-3 py-2 text-xs font-semibold transition-colors">Yes</button>
                            <button type="button" id="receptionPrEditFromOpolNo" class="flex-1 rounded-lg border px-3 py-2 text-xs font-semibold transition-colors">No</button>
                        </div>
                    </div>
                    <div>
                        <label for="receptionPrEditBarangayDisplay" class="block text-[0.7rem] text-slate-600 mb-1">Barangay</label>
                        <div class="relative">
                            <input id="receptionPrEditBarangayDisplay" type="text" readonly class="w-full cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-2 pr-32 text-xs text-slate-800 placeholder:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="No barangay selected">
                            <input id="receptionPrEditBarangay" type="hidden">
                            <button type="button" id="receptionPrEditBarangayBtn" class="absolute inset-y-1 right-1 inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-[0.7rem] font-semibold text-slate-700 hover:bg-slate-100">Select barangay</button>
                        </div>
                    </div>
                    <div>
                        <label for="receptionPrEditAddress" class="block text-[0.7rem] text-slate-600 mb-1">Address</label>
                        <textarea id="receptionPrEditAddress" rows="3" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none resize-y" placeholder="House no., street, sitio / purok"></textarea>
                    </div>
                    <hr class="border-line">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="receptionPrEditPhilhealth" class="block text-[0.7rem] text-slate-600 mb-1">PHIC Number</label>
                            <input id="receptionPrEditPhilhealth" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="01-234567890-1" maxlength="14">
                        </div>
                        <div>
                            <label for="receptionPrEditEmergencyContact" class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact</label>
                            <input id="receptionPrEditEmergencyContact" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                        </div>
                    </div>
                    <div>
                        <label for="receptionPrEditEmergencyContactNumber" class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact number</label>
                        <input id="receptionPrEditEmergencyContactNumber" type="tel" inputmode="tel" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="+63 917 555 0123" maxlength="18">
                    </div>
                </div>
                <div class="md:col-span-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                        <div class="text-[0.72rem] font-semibold text-slate-700 mb-3">Profile Photo</div>
                        <div id="receptionPrEditProfilePreview" class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <div class="mt-3">
                            <label for="receptionPrEditProfileUpload" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-green-200 bg-green-50 text-[0.72rem] font-semibold text-green-700 hover:bg-green-100 cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Upload photo
                            </label>
                            <input id="receptionPrEditProfileUpload" type="file" accept="image/*" class="hidden">
                        </div>
                        <div class="mt-4 text-left">
                            <label for="receptionPrEditContact" class="block text-[0.7rem] text-slate-600 mb-1">Contact number</label>
                            <input id="receptionPrEditContact" type="tel" inputmode="tel" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="+63 917 555 0123" maxlength="18">
                        </div>
                    </div>
                </div>
                <div class="md:col-span-5 flex items-center justify-end gap-2 pt-2 border-t border-line">
                    <button type="button" id="receptionPrEditCancel" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                    <button type="submit" id="receptionPrEditSave" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors disabled:opacity-60 disabled:hover:bg-green-600">
                        <span id="receptionPrEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span id="receptionPrEditSaveLabel">Save changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Confirm Modal --}}
<div id="receptionPrEditConfirmOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)] p-4">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-700">
                <x-lucide-info class="w-[18px] h-[18px]" />
            </div>
            <div class="flex-1">
                <div class="text-sm font-semibold text-slate-900">Confirm</div>
                <div id="receptionPrEditConfirmMessage" class="text-[0.78rem] text-slate-600 mt-0.5">Are you sure?</div>
            </div>
        </div>
        <div class="mt-4 flex items-center justify-end gap-2">
            <button type="button" id="receptionPrEditConfirmCancel" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
            <button type="button" id="receptionPrEditConfirmOk" class="px-3 py-2 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700">Confirm</button>
        </div>
    </div>
</div>

{{-- Resend Credentials Modal --}}
<div id="receptionPrResendOverlay" class="hidden fixed inset-0 z-[91] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4 transition-all duration-200">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-line overflow-hidden">
        <div class="px-5 pt-5 pb-3 border-b border-line bg-gradient-to-r from-white to-amber-50/40">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 flex-shrink-0">
                    <x-lucide-refresh-cw class="w-5 h-5" />
                </div>
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-slate-800 tracking-tight">Reset &amp; resend credentials</h3>
                    <p class="text-xs text-slate-500 mt-0.5">A new temporary password will be emailed to the patient.</p>
                </div>
            </div>
        </div>
        <div class="px-5 py-4 bg-white">
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 flex items-start gap-2.5">
                <x-lucide-alert-circle class="w-4 h-4 mt-0.5 text-amber-600 flex-shrink-0" />
                <p class="text-[0.82rem] text-amber-800 leading-relaxed">Are you sure you want to <span class="font-semibold">reset and resend credentials</span>? The patient's current password will stop working and a new temporary one will be emailed.</p>
            </div>
            <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-left">
                <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Email</div>
                <div id="receptionPrResendEmail" class="text-[0.8rem] font-semibold text-slate-800 break-all">-</div>
            </div>
        </div>
        <div class="px-5 py-4 bg-slate-50/50 border-t border-line">
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" id="receptionPrResendCancel" class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-slate-200 focus:ring-offset-1">Cancel</button>
                <button type="button" id="receptionPrResendOk" class="px-5 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 shadow-sm transition-all duration-150 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-amber-600" disabled>
                    <span id="receptionPrResendOkLabel">Confirm Reset</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Tab Drawer --}}
<div id="receptionPrTabDrawer" class="fixed top-0 right-0 md:right-[560px] z-[49] h-full w-full max-w-[480px] bg-white border-l border-slate-200 shadow-xl hidden">
    <div class="h-full flex flex-col">
        <div class="flex items-center justify-between px-4 py-3 border-b border-line shrink-0">
            <div>
                <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Patient records</div>
                <div id="receptionPrTabDrawerTitle" class="text-[0.82rem] font-semibold text-slate-900 mt-1">Medical background</div>
            </div>
            <button type="button" id="receptionPrTabDrawerClose" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800">
                <x-lucide-x class="w-[16px] h-[16px]" />
            </button>
        </div>
        <div id="receptionPrTabDrawerBody" class="flex-1 overflow-y-auto p-4 scrollbar-hidden">
            <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a tab to view records.</div>
        </div>
    </div>
</div>

<x-patient-match-modal />

{{-- ═════ YOUR EXISTING SCRIPT (unchanged, with 5 patches applied) ═════ --}}
<script>
    ;(function () {
        function onReady() {
        var apiBaseUrl = "{{ url('/api') }}"
        var form = document.getElementById('receptionRegisterPatientForm')
        var errorBox = document.getElementById('receptionRegisterPatientError')
        var successBox = document.getElementById('receptionRegisterPatientSuccess')
        var credentialsBox = document.getElementById('receptionRegisterPatientCredentials')
        var dependentToggle = document.getElementById('reception_patient_is_dependent')
        var parentSection = document.getElementById('receptionDependentParentSection')
        var parentSearchInput = document.getElementById('reception_parent_search')
        var parentUserIdInput = document.getElementById('reception_parent_user_id')
        var parentPreview = document.getElementById('receptionParentPreview')
        var relationshipSection = document.getElementById('receptionDependentRelationshipSection')
        var relationshipSelect = document.getElementById('reception_dependent_relationship')
        var submitButton = document.getElementById('receptionRegisterPatientSubmit')
        var emailLabel = document.getElementById('reception_patient_email_label')
        var contactLabel = document.getElementById('reception_patient_contact_label')
        var hint = document.getElementById('receptionRegisterPatientHint')
        var selectedParent = null
        var successTimer = null

        var confirmOverlay = document.getElementById('receptionRegisterPatientConfirmOverlay')
        var confirmMessage = document.getElementById('receptionRegisterPatientConfirmMessage')
        var confirmSubtitle = document.getElementById('receptionRegisterPatientConfirmSubtitle')
        var confirmDetails = document.getElementById('receptionRegisterPatientConfirmDetails')
        var confirmOk = document.getElementById('receptionRegisterPatientConfirmOk')
        var confirmCancel = document.getElementById('receptionRegisterPatientConfirmCancel')
        var confirmDefaultSubtitle = confirmSubtitle ? confirmSubtitle.textContent : ''
        var confirmDefaultOkLabel = confirmOk ? confirmOk.textContent : 'Confirm'
        var confirmResolver = null

        function escapeHtml(input) {
            var s = String(input == null ? '' : input)
            return s
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        var recBarangayList = []
        var recBarangayById = {}

        var recBarangayFields = [
            { input: 'reception_patient_barangay_id', display: 'reception_patient_barangay_display', button: 'reception_patient_barangay_btn' },
            { input: 'receptionPrEditBarangay', display: 'receptionPrEditBarangayDisplay', button: 'receptionPrEditBarangayBtn' },
            { input: 'receptionPrViewEditBarangay', display: 'receptionPrViewEditBarangayDisplay', button: 'receptionPrViewEditBarangayBtn' }
        ]

        var recBarangayPickerOverlay = document.getElementById('receptionBarangayPickerOverlay')
        var recBarangayPickerSearch = document.getElementById('receptionBarangayPickerSearch')
        var recBarangayPickerListBody = document.getElementById('receptionBarangayPickerListBody')
        var recBarangayPickerClose = document.getElementById('receptionBarangayPickerClose')
        var recBarangayPickerCancel = document.getElementById('receptionBarangayPickerCancel')
        var recBarangayPickerClear = document.getElementById('receptionBarangayPickerClear')
        var recBarangayPickerTarget = null

        function recBarangayNameById(id) {
            var key = String(id == null ? '' : id)
            if (!key || key === '0') return ''
            return recBarangayById[key] || ''
        }

        function recSyncBarangayField(field) {
            var input = document.getElementById(field.input)
            var display = document.getElementById(field.display)
            if (!display) return
            var name = input ? recBarangayNameById(input.value) : ''
            display.value = name
        }

        function recSyncBarangayFields() {
            recBarangayFields.forEach(recSyncBarangayField)
        }

        function recSetBarangayValue(inputId, value) {
            var field = recBarangayFields.find(function (f) { return f.input === inputId })
            var input = document.getElementById(inputId)
            if (input) input.value = value == null || value === '' ? '' : String(value)
            if (field) recSyncBarangayField(field)
        }

        function recBarangayLabel(inputId) {
            var input = document.getElementById(inputId)
            return input ? recBarangayNameById(input.value) : ''
        }

        // Current "From Opol?" value ('', '1' or '0'). Empty means unselected.
        function recFromOpolValue() {
            var opol = document.getElementById('reception_patient_from_opol')
            return opol ? String(opol.value || '').trim() : ''
        }

        // Only show official barangays when the patient is from Opol; only show
        // non-official (outside) barangays when they are not. Gated on selection,
        // and only for the registration field (not the existing-record editors).
        function recFilteredBarangays() {
            var query = recBarangayPickerSearch ? String(recBarangayPickerSearch.value || '').trim().toLowerCase() : ''
            var gateRegisterField = recBarangayPickerTarget === 'reception_patient_barangay_id'
            var opol = gateRegisterField ? recFromOpolValue() : ''
            return recBarangayList.filter(function (b) {
                if (gateRegisterField && opol === '1' && !b.is_official) return false
                if (gateRegisterField && opol === '0' && b.is_official) return false
                if (query && String(b.barangay_name || '').toLowerCase().indexOf(query) === -1) return false
                return true
            })
        }

        function recBarangayOptionHtml(b, current) {
            var id = String(b.barangay_id)
            var isSel = current !== '' && current === id
            return '<button type="button" class="w-full flex items-center gap-2 rounded-xl border px-3 py-2 text-left transition-colors rec-barangay-option ' +
                (isSel ? 'border-green-400 bg-green-50 ring-1 ring-green-200' : 'border-slate-200 bg-white hover:border-green-300 hover:bg-green-50/40') +
                '" data-id="' + escapeHtml(id) + '">' +
                '<span class="flex-1 min-w-0 truncate text-[0.8rem] text-slate-700">' + escapeHtml(String(b.barangay_name || '')) + '</span>' +
                (isSel ? '<span class="shrink-0 text-[0.62rem] font-semibold uppercase tracking-widest text-green-600">Selected</span>' : '') +
            '</button>'
        }

        function recBarangayGroupHtml(title, rows, current) {
            if (!rows.length) return ''
            var html = '<div class="flex items-center gap-2 pt-1">' +
                '<span class="shrink-0 text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400">' + title + '</span>' +
                '<span class="h-px flex-1 bg-slate-200"></span>' +
            '</div>'
            for (var i = 0; i < rows.length; i++) html += recBarangayOptionHtml(rows[i], current)
            return html
        }

        function recRenderBarangayPickerList() {
            if (!recBarangayPickerListBody) return
            var query = recBarangayPickerSearch ? String(recBarangayPickerSearch.value || '').trim() : ''
            var current = recBarangayPickerTarget ? String((document.getElementById(recBarangayPickerTarget) || {}).value || '') : ''
            var rows = recFilteredBarangays()

            if (!rows.length) {
                recBarangayPickerListBody.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">' +
                    (query ? 'No barangay matches that search.' : 'No barangays available for this selection.') +
                    '</div>'
                return
            }

            var official = []
            var outside = []
            rows.forEach(function (b) {
                (b.is_official ? official : outside).push(b)
            })

            recBarangayPickerListBody.innerHTML =
                recBarangayGroupHtml('OFFICIAL BARANGAYS', official, current) +
                recBarangayGroupHtml('OUTSIDE BARANGAYS', outside, current)

            recBarangayPickerListBody.querySelectorAll('.rec-barangay-option').forEach(function (btn) {
                btn.onclick = function () {
                    recSetBarangayValue(recBarangayPickerTarget, this.getAttribute('data-id'))
                    recCloseBarangayPicker()
                }
            })
        }

        function recOpenBarangayPicker(inputId) {
            recBarangayPickerTarget = inputId
            if (recBarangayPickerSearch) recBarangayPickerSearch.value = ''
            if (recBarangayPickerOverlay) {
                recBarangayPickerOverlay.classList.remove('hidden')
                recBarangayPickerOverlay.classList.add('flex')
            }
            if (recBarangayPickerListBody) {
                recBarangayPickerListBody.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">Loading barangays&hellip;</div>'
            }
            recLoadBarangays().then(function () { recRenderBarangayPickerList() })
            if (recBarangayPickerSearch) recBarangayPickerSearch.focus()
        }

        function recCloseBarangayPicker() {
            if (recBarangayPickerOverlay) {
                recBarangayPickerOverlay.classList.add('hidden')
                recBarangayPickerOverlay.classList.remove('flex')
            }
            recBarangayPickerTarget = null
        }

        // Enable/disable the registration barangay field based on the "From Opol?"
        // selection (and dependent mode). When unselected, the field is locked and
        // shows a hint to choose Yes or No first so the correct barangays load.
        function recSyncBarangayGate() {
            var display = document.getElementById('reception_patient_barangay_display')
            var btn = document.getElementById('reception_patient_barangay_btn')
            var hidden = document.getElementById('reception_patient_barangay_id')
            var help = document.getElementById('reception_barangay_help')
            var reqStar = document.getElementById('reception_patient_barangay_req')
            var dep = !!(document.getElementById('reception_patient_is_dependent') || {}).checked
            var opol = recFromOpolValue()
            var opolHelp = document.getElementById('reception_from_opol_help')
            if (opolHelp) opolHelp.textContent = opol === ''
                ? 'Choose Yes or No first - this decides which barangays are available.'
                : 'Opol residents must pick an official barangay.'

            if (dep) {
                // Dependent inherits the parent's address/barangay; not required here.
                var disabled = true
                var helpMsg = 'Inherits from the parent.'
                var required = false
            } else if (opol === '') {
                var disabled = true
                var helpMsg = 'Select From Opol first.'
                var required = false
            } else {
                var disabled = false
                var helpMsg = opol === '1'
                    ? 'Required — pick an official Opol barangay.'
                    : 'Optional — pick an outside barangay, or leave blank.'
                var required = opol === '1'
            }

            if (display) { display.disabled = disabled; display.classList.toggle('cursor-not-allowed', disabled); display.classList.toggle('cursor-pointer', !disabled); display.classList.toggle('bg-slate-100', disabled); display.classList.toggle('bg-white', !disabled); display.classList.toggle('text-slate-400', disabled); display.classList.toggle('text-slate-800', !disabled) }
            if (btn) { btn.disabled = disabled; btn.classList.toggle('cursor-not-allowed', disabled); btn.classList.toggle('bg-slate-50', disabled); btn.classList.toggle('bg-green-50', !disabled); btn.classList.toggle('text-slate-400', disabled); btn.classList.toggle('text-green-700', !disabled); btn.classList.toggle('border-slate-200', disabled); btn.classList.toggle('border-green-200', !disabled) }
            if (hidden) hidden.required = required
            if (reqStar) reqStar.style.display = required ? 'inline' : 'none'
            if (help) help.textContent = helpMsg
        }

        recBarangayFields.forEach(function (field) {
            var display = document.getElementById(field.display)
            if (display) {
                display.onclick = function () { recOpenBarangayPicker(field.input) }
            }
            var btn = document.getElementById(field.button)
            if (btn) {
                btn.onclick = function () { recOpenBarangayPicker(field.input) }
            }
        })

        if (recBarangayPickerClose) {
            recBarangayPickerClose.onclick = function () { recCloseBarangayPicker() }
        }
        if (recBarangayPickerCancel) {
            recBarangayPickerCancel.onclick = function () { recCloseBarangayPicker() }
        }
        if (recBarangayPickerClear) {
            recBarangayPickerClear.onclick = function () {
                recSetBarangayValue(recBarangayPickerTarget, '')
                recCloseBarangayPicker()
            }
        }
        if (recBarangayPickerSearch) {
            recBarangayPickerSearch.oninput = function () { recRenderBarangayPickerList() }
        }

        function recLoadBarangays() {
            return apiFetch(apiBaseUrl + '/barangays', { method: 'GET' })
                .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) {
                    if (!r.ok || !r.data) return
                    var list = Array.isArray(r.data.data) ? r.data.data : (Array.isArray(r.data) ? r.data : [])
                    recBarangayList = list
                    recBarangayById = {}
                    list.forEach(function (b) { recBarangayById[String(b.barangay_id)] = String(b.barangay_name) })
                    recSyncBarangayFields()
                })
                .catch(function () { })
        }

        function isValidPersonName(value) {
            var v = String(value || '').trim()
            if (v === '') {
                return true
            }
            try {
                return /^[\p{L}\p{M}][\p{L}\p{M}\s.'\-\u00B7]*$/u.test(v)
            } catch (_) {
                return /^[A-Za-z][A-Za-z\s.'-]*$/.test(v)
            }
        }

        function normalizePersonName(value) {
            var s = String(value || '').trim()
            if (!s) return ''
            s = s.replace(/\s+/g, ' ')
            s = s.replace(/\s*([.'\-\u00B7])\s*/g, '$1')
            return s
        }

        function showRegisterPatientError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function showRegisterPatientSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function showCredentials(payload) {
            if (!credentialsBox) return
            if (!payload) {
                credentialsBox.textContent = ''
                credentialsBox.classList.add('hidden')
                return
            }
            try {
                credentialsBox.textContent = JSON.stringify(payload, null, 2)
            } catch (_) {
                credentialsBox.textContent = String(payload)
            }
            credentialsBox.classList.remove('hidden')
        }

        function confirmAction(message, detailsHtml, options) {
            return new Promise(function (resolve) {
                if (!confirmOverlay || !confirmMessage || !confirmOk || !confirmCancel) {
                    resolve(window.confirm(message || 'Are you sure?'))
                    return
                }
                options = options || {}
                confirmMessage.textContent = message || 'Are you sure?'
                if (confirmSubtitle) confirmSubtitle.textContent = options.subtitle || confirmDefaultSubtitle
                confirmOk.textContent = options.okLabel || confirmDefaultOkLabel
                if (confirmDetails) {
                    confirmDetails.innerHTML = detailsHtml || ''
                }
                confirmResolver = resolve
                confirmOverlay.classList.remove('hidden')
                confirmOverlay.classList.add('flex')
            })
        }

        function closeConfirm(result) {
            if (confirmOverlay) {
                confirmOverlay.classList.add('hidden')
                confirmOverlay.classList.remove('flex')
            }
            if (confirmSubtitle) confirmSubtitle.textContent = confirmDefaultSubtitle
            if (confirmOk) confirmOk.textContent = confirmDefaultOkLabel
            var resolver = confirmResolver
            confirmResolver = null
            if (typeof resolver === 'function') {
                resolver(!!result)
            }
        }

        if (confirmOk) confirmOk.addEventListener('click', function () { closeConfirm(true) })
        if (confirmCancel) confirmCancel.addEventListener('click', function () { closeConfirm(false) })
        if (confirmOverlay) {
            confirmOverlay.addEventListener('click', function (e) {
                if (e.target === confirmOverlay) closeConfirm(false)
            })
        }

        function normalizePHContact(value) {
            var raw = String(value || '').trim()
            if (!raw) return ''
            var compact = raw.replace(/[^\d+]/g, '')
            if (compact === '+63') return ''

            var digits = compact.replace(/[^\d]/g, '')
            if (!digits) return ''

            if (digits.length === 11 && digits.indexOf('09') === 0) {
                return '+63' + digits.slice(1)
            }
            if (digits.length === 10 && digits.indexOf('9') === 0) {
                return '+63' + digits
            }
            if (digits.length === 12 && digits.indexOf('639') === 0) {
                return '+' + digits
            }
            if (compact.indexOf('+') === 0 && digits.length === 12 && digits.indexOf('639') === 0) {
                return '+' + digits
            }

            return ''
        }

        function isValidPHContact(value) {
            return /^\+639\d{9}$/.test(String(value || ''))
        }

        function setSubmitting(isSubmitting) {
            if (!submitButton) return
            submitButton.disabled = !!isSubmitting
            submitButton.textContent = isSubmitting ? 'Registering…' : (dependentToggle && dependentToggle.checked ? 'Register dependent' : 'Register patient')
        }

        function setParentSelection(parent) {
            selectedParent = parent || null
            if (parentUserIdInput) parentUserIdInput.value = parent && parent.user_id ? String(parent.user_id) : ''

            if (parentPreview) {
                if (!parent) {
                    parentPreview.classList.add('hidden')
                } else {
                    var name = [parent.firstname, parent.middlename, parent.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                    if (!name) name = 'User #' + parent.user_id
                    var nameEl = document.getElementById('receptionParentPreviewName')
                    var addrEl = document.getElementById('receptionParentPreviewAddress')
                    var contactEl = document.getElementById('receptionParentPreviewContact')
                    if (nameEl) nameEl.textContent = name
                    if (addrEl) {
                        var parentBrgy = recBarangayNameById(parent.barangay_id) || String(parent.barangay_name || '')
                        var parentAddr = parent.address ? 'Address: ' + String(parent.address) : ''
                        addrEl.textContent = [parentBrgy ? 'Brgy: ' + parentBrgy : '', parentAddr].filter(function (v) { return !!v }).join(' • ')
                    }
                    if (contactEl) contactEl.textContent = parent.contact_number ? 'Contact: ' + String(parent.contact_number) : ''
                    if (parentSearchInput) parentSearchInput.value = name
                    parentPreview.classList.remove('hidden')
                }
            }

            if (relationshipSection) {
                relationshipSection.classList.toggle('hidden', !(dependentToggle && dependentToggle.checked && !!parent))
            }
            if (relationshipSelect) {
                relationshipSelect.required = !!(dependentToggle && dependentToggle.checked && !!parent)
                if (!parent) relationshipSelect.value = ''
            }

            var addressInput = document.getElementById('reception_patient_address')
            if (addressInput && dependentToggle && dependentToggle.checked && parent && (!String(addressInput.value || '').trim())) {
                if (parent.address) {
                    addressInput.value = String(parent.address)
                }
            }

            // The child lives with the guardian, so residency mirrors the parent.
            // This runs before the barangay below: the barangay list is gated on
            // Opol vs. outside, and picking the parent's barangay while the gate
            // is still wrong would leave the field empty.
            var opolSelect = document.getElementById('reception_patient_from_opol')
            if (opolSelect && dependentToggle && dependentToggle.checked && parent) {
                var parentOpol = (parent.from_opol === true || parent.from_opol === 1 || String(parent.from_opol) === '1') ? '1' : '0'
                if (opolSelect.value !== parentOpol) {
                    opolSelect.value = parentOpol
                    var opolBtn = document.querySelector('.reception-opol-btn[data-opol="' + parentOpol + '"]')
                    if (opolBtn && typeof opolBtn.click === 'function') opolBtn.click()
                }
            }

            var barangayInput = document.getElementById('reception_patient_barangay_id')
            if (barangayInput && dependentToggle && dependentToggle.checked && parent && !String(barangayInput.value || '')) {
                if (parent.barangay_id) {
                    recSetBarangayValue('reception_patient_barangay_id', parent.barangay_id)
                }
            }
        }

        function setDependentMode(on) {
            var enabled = !!on
            if (parentSection) parentSection.classList.toggle('hidden', !enabled)
            if (emailLabel) emailLabel.textContent = 'Email (optional)'
            if (contactLabel) contactLabel.textContent = 'Contact number (optional)'
            var emailInput = document.getElementById('reception_patient_email')
            if (emailInput) emailInput.required = false
            var addressLabel = document.querySelector('label[for="reception_patient_address"]')
            if (addressLabel) addressLabel.innerHTML = enabled ? 'Address (optional)' : 'Address <span class="text-red-500">*</span>'
            var addressRequiredInput = document.getElementById('reception_patient_address')
            if (addressRequiredInput) addressRequiredInput.required = !enabled
            var barangayLabel = document.getElementById('reception_patient_barangay_label')
            if (barangayLabel) barangayLabel.firstChild.textContent = enabled ? 'Barangay (inherits from parent) ' : 'Barangay '
            if (typeof recSyncBarangayGate === 'function') recSyncBarangayGate()
            if (hint) {
                hint.textContent = enabled
                    ? 'Email and contact number are optional for dependent accounts. If email is omitted, activation can be completed later.'
                    : 'Email and contact number are optional. If email is omitted, the patient can still be registered and the portal can be activated later from Patient Details.'
            }
            if (submitButton) submitButton.textContent = enabled ? 'Register dependent' : 'Register patient'
            if (!enabled) {
                if (parentSearchInput) parentSearchInput.value = ''
                setParentSelection(null)
                if (relationshipSection) relationshipSection.classList.add('hidden')
                if (relationshipSelect) {
                    relationshipSelect.required = false
                    relationshipSelect.value = ''
                }
            }
        }

        if (dependentToggle) {
            dependentToggle.addEventListener('change', function () {
                setDependentMode(!!dependentToggle.checked)
            })
            setDependentMode(!!dependentToggle.checked)
        }

        var parentPickerState = { items: [], activeItem: null }
        var parentPickerMatchCriteria = {}

        function parentPickerMatchActive() {
            return Object.keys(parentPickerMatchCriteria).length > 0
        }

        function parentPickerSetMatchBar(criteria) {
            var active = !!criteria && Object.keys(criteria).length > 0
            if (parentPickerMatchBar) {
                parentPickerMatchBar.classList.toggle('hidden', !active)
                parentPickerMatchBar.classList.toggle('flex', active)
            }
            if (parentPickerMatchSummary) {
                var label = active && window.MhoPatientMatch ? window.MhoPatientMatch.summary(criteria) : ''
                parentPickerMatchSummary.textContent = label || 'Deep matching active'
            }
            if (parentPickerSearch) {
                parentPickerSearch.disabled = active
                parentPickerSearch.classList.toggle('opacity-60', active)
                parentPickerSearch.classList.toggle('cursor-not-allowed', active)
            }
        }

        function openParentPicker() {
            if (!parentPickerOverlay) return
            parentPickerState.items = []
            parentPickerState.activeItem = null
            parentPickerMatchCriteria = {}
            parentPickerSetMatchBar(null)
            if (parentPickerSearch) parentPickerSearch.value = ''
            parentPickerOverlay.classList.remove('hidden')
            parentPickerOverlay.classList.add('flex')
            fetchParentPickerPatients('')
        }

        function closeParentPicker() {
            if (!parentPickerOverlay) return
            parentPickerOverlay.classList.add('hidden')
            parentPickerOverlay.classList.remove('flex')
        }

        function fetchParentPickerPatients(query) {
            if (typeof apiFetch !== 'function') return
            var url = "{{ url('/api/patients') }}?per_page=15&parents_only=1"
            var trimmed = String(query || '').trim()
            if (trimmed) url += '&search=' + encodeURIComponent(trimmed)
            Object.keys(parentPickerMatchCriteria).forEach(function (key) {
                var value = String(parentPickerMatchCriteria[key] || '').trim()
                if (value !== '') url += '&' + key + '=' + encodeURIComponent(value)
            })
            if (parentPickerListLabel) parentPickerListLabel.textContent = parentPickerMatchActive() ? 'Match results' : (trimmed ? 'Search results' : 'Latest patients')
            if (parentPickerListBody) parentPickerListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading patients…</div>'
            apiFetch(url, { method: 'GET' })
                .then(function (r) {
                    return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: false, data: null } })
                })
                .then(function (result) {
                    if (!result.ok) {
                        if (parentPickerListBody) parentPickerListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Failed to load patients.</div>'
                        return
                    }
                    var list = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    parentPickerState.items = list
                    renderParentPickerList(list)
                })
                .catch(function () {
                    if (parentPickerListBody) parentPickerListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Network error.</div>'
                })
        }

        function renderParentPickerList(items) {
            if (!parentPickerListBody) return
            if (!items.length) {
                parentPickerListBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No patients found.</div>'
                renderParentPickerDetail(null)
                return
            }
            var activeId = parentPickerState.activeItem ? String(parentPickerState.activeItem.user_id) : null
            var html = ''
            items.forEach(function (p, idx) {
                var name = [p.firstname, p.middlename, p.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                if (!name) name = p.email ? String(p.email) : 'User'
                var meta = []
                if (p.email) meta.push(p.email)
                if (p.contact_number) meta.push(p.contact_number)
                var isActive = activeId && String(p.user_id) === activeId
                html += '<button type="button" class="reception-pr-parent-pick w-full rounded-xl border px-3 py-3 text-left transition-colors ' + (isActive ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50') + '" data-idx="' + idx + '">' +
                    '<div class="text-[0.8rem] font-semibold text-slate-900 truncate">' + escapeHtml(name) + '</div>' +
                    '<div class="mt-1 text-[0.72rem] text-slate-500">' + escapeHtml(meta.join(' • ') || (p.email ? p.email : '')) + '</div>' +
                '</button>'
            })
            parentPickerListBody.innerHTML = html
            Array.prototype.forEach.call(parentPickerListBody.querySelectorAll('button.reception-pr-parent-pick'), function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-idx') || '-1', 10)
                    var chosen = parentPickerState.items[idx]
                    if (chosen) {
                        parentPickerState.activeItem = chosen
                        renderParentPickerList(parentPickerState.items)
                        renderParentPickerDetail(chosen)
                    }
                })
            })
            renderParentPickerDetail(parentPickerState.activeItem)
        }

        function renderParentPickerDetail(patient) {
            if (!parentPickerDetailBody) return
            if (!patient) {
                parentPickerDetailBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Select a patient to view details.</div>'
                updateParentPickerConfirmState()
                return
            }
            var name = [patient.firstname, patient.middlename, patient.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            if (!name) name = 'User #' + patient.user_id
            var age = patient.birthdate ? (function () {
                var bd = new Date(patient.birthdate)
                if (isNaN(bd.getTime())) return ''
                var diff = new Date() - bd
                return Math.floor(diff / 31557600000)
            })() : ''
            parentPickerDetailBody.innerHTML = '' +
                '<div class="space-y-3">' +
                    '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">' +
                        '<div class="flex items-start gap-3">' +
                            '<div class="w-10 h-10 rounded-full bg-green-50 border border-green-200 flex items-center justify-center text-green-600 shrink-0">' +
                                '<svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="5"/><path d="M3 21v-2a7 7 0 0 1 14 0v2"/></svg>' +
                            '</div>' +
                            '<div class="min-w-0 flex-1">' +
                                '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-1">Patient</div>' +
                                '<div class="text-base font-semibold text-slate-900 break-words">' + escapeHtml(name) + '</div>' +
                                '<div class="mt-1 text-[0.78rem] text-slate-500">#' + escapeHtml(patient.user_id) + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">' +
                        '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Patient Summary</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' +
                            '<div class="text-slate-500">Age</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(age ? (age + ' years old') : '-') + '</div>' +
                            '<div class="text-slate-500">Date of Birth</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patient.birthdate ? String(patient.birthdate).slice(0, 10) : '-') + '</div>' +
                            '<div class="text-slate-500">Barangay</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(recBarangayNameById(patient.barangay_id) || patient.barangay_name || '-') + '</div>' +
                            '<div class="text-slate-500">Address</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patient.address || '-') + '</div>' +
                            '<div class="text-slate-500">Sex</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patient.sex ? String(patient.sex) : '-') + '</div>' +
                            '<div class="text-slate-500">Contact</div>' +
                            '<div class="text-slate-800 font-medium">' + escapeHtml(patient.contact_number || '-') + '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            updateParentPickerConfirmState()
        }

        function updateParentPickerConfirmState() {
            if (!parentPickerConfirmBtn) return
            parentPickerConfirmBtn.disabled = !parentPickerState.activeItem
        }

        if (parentSearchInput) {
            parentSearchInput.addEventListener('click', openParentPicker)
        }
        var parentPickerBtn = document.getElementById('receptionPrParentPickerBtn')
        if (parentPickerBtn) {
            parentPickerBtn.addEventListener('click', openParentPicker)
        }

        var parentPickerOverlay = document.getElementById('receptionPrParentPickerOverlay')
        var parentPickerClose = document.getElementById('receptionPrParentPickerClose')
        var parentPickerCancel = document.getElementById('receptionPrParentPickerCancel')
        var parentPickerConfirmBtn = document.getElementById('receptionPrParentPickerConfirmBtn')
        var parentPickerSearch = document.getElementById('receptionPrParentPickerSearch')
        var parentPickerListLabel = document.getElementById('receptionPrParentPickerListLabel')
        var parentPickerListBody = document.getElementById('receptionPrParentPickerListBody')
        var parentPickerDetailBody = document.getElementById('receptionPrParentPickerDetailBody')
        var parentPickerMatchBtn = document.getElementById('receptionPrParentMatchBtn')
        var parentPickerMatchBar = document.getElementById('receptionPrParentMatchBar')
        var parentPickerMatchSummary = document.getElementById('receptionPrParentMatchSummary')
        var parentPickerMatchClearBtn = document.getElementById('receptionPrParentMatchClearBtn')

        if (parentPickerMatchBtn) {
            parentPickerMatchBtn.addEventListener('click', function () {
                if (!window.MhoPatientMatch) return
                window.MhoPatientMatch.open({
                    title: 'Match a parent patient',
                    subtitle: 'Fill in any details you know - only patients matching every filled field are returned.',
                    submitLabel: 'Match patients',
                    onSearch: function (criteria) {
                        parentPickerMatchCriteria = criteria || {}
                        parentPickerSetMatchBar(parentPickerMatchCriteria)
                        if (parentPickerSearch) parentPickerSearch.value = ''
                        fetchParentPickerPatients('')
                    }
                })
            })
        }
        if (parentPickerMatchClearBtn) {
            parentPickerMatchClearBtn.addEventListener('click', function () {
                parentPickerMatchCriteria = {}
                parentPickerSetMatchBar(null)
                if (parentPickerSearch) parentPickerSearch.value = ''
                fetchParentPickerPatients('')
            })
        }

        if (parentPickerClose) parentPickerClose.addEventListener('click', closeParentPicker)
        if (parentPickerCancel) parentPickerCancel.addEventListener('click', closeParentPicker)
        if (parentPickerConfirmBtn) {
            parentPickerConfirmBtn.addEventListener('click', function () {
                var chosen = parentPickerState.activeItem
                if (chosen) {
                    setParentSelection(chosen)
                    closeParentPicker()
                }
            })
        }

        var parentPickerSearchTimer = null
        if (parentPickerSearch) {
            parentPickerSearch.addEventListener('input', function () {
                if (parentPickerMatchActive()) return
                var q = String(parentPickerSearch.value || '').trim()
                if (parentPickerSearchTimer) clearTimeout(parentPickerSearchTimer)
                parentPickerSearchTimer = setTimeout(function () {
                    fetchParentPickerPatients(q)
                }, 300)
            })
        }

        var parentRemoveBtn = document.getElementById('receptionPrParentRemoveBtn')
        if (parentRemoveBtn) {
            parentRemoveBtn.addEventListener('click', function () {
                setParentSelection(null)
                if (parentSearchInput) parentSearchInput.value = ''
            })
        }

        var contactInput = document.getElementById('reception_patient_contact')
        function setupPhoneFormat(input) {
            if (!input) return
            input.addEventListener('input', function () {
                var cursor = this.selectionStart
                var oldLen = this.value.length
                var raw = this.value.replace(/[^\d]/g, '')
                if (raw.startsWith('63')) raw = raw.slice(2)
                if (raw.startsWith('0')) raw = raw.slice(1)
                if (raw.length > 10) raw = raw.slice(0, 10)
                var formatted = raw ? '+63 ' : ''
                if (raw.length > 0) formatted += raw.slice(0,3)
                if (raw.length > 3) formatted += ' ' + raw.slice(3,6)
                if (raw.length > 6) formatted += ' ' + raw.slice(6)
                this.value = formatted
                var newLen = this.value.length
                this.setSelectionRange(cursor + (newLen - oldLen), cursor + (newLen - oldLen))
            })
        }
        setupPhoneFormat(contactInput)

        function fetchPossibleDuplicates(payload) {
            if (typeof apiFetch !== 'function') return Promise.resolve([])
            var parts = [payload.firstname, payload.middlename, payload.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            if (!parts) return Promise.resolve([])

            return apiFetch("{{ url('/api/patients') }}?per_page=10&search=" + encodeURIComponent(parts), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) return []
                    var list = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])

                    function normName(v) {
                        return String(v || '').trim().toLowerCase()
                    }

                    var first = normName(payload.firstname)
                    var middle = normName(payload.middlename)
                    var last = normName(payload.lastname)
                    var birth = String(payload.birthdate || '').trim()
                    var email = normName(payload.email || '')
                    var contact = String(payload.contact_number || '').trim()

                    return list.filter(function (p) {
                        if (!p) return false
                        var pf = normName(p.firstname)
                        var pm = normName(p.middlename)
                        var pl = normName(p.lastname)
                        if (!pf || !pl) return false

                        var sameName = pf === first && pl === last && (middle ? pm === middle : true)
                        if (!sameName) return false

                        var matches = 0
                        if (birth && String(p.birthdate || '').trim() === birth) matches += 1
                        if (email && normName(p.email || '') === email) matches += 1
                        if (contact && String(p.contact_number || '').trim() === contact) matches += 1

                        return matches > 0
                    }).slice(0, 5)
                })
                .catch(function () {
                    return []
                })
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault()

                showRegisterPatientError('')
                showRegisterPatientSuccess('')
                showCredentials(null)

                var firstnameInput = document.getElementById('reception_patient_firstname')
                var middlenameInput = document.getElementById('reception_patient_middlename')
                var lastnameInput = document.getElementById('reception_patient_lastname')
                var birthdateInput = document.getElementById('reception_patient_birthdate')
                var sexInput = document.getElementById('reception_patient_sex')
                var contactInput2 = document.getElementById('reception_patient_contact')
                var addressInput = document.getElementById('reception_patient_address')
                var barangayInput = document.getElementById('reception_patient_barangay_id')
                var emailInput = document.getElementById('reception_patient_email')
                var isDependent = dependentToggle ? !!dependentToggle.checked : false
                var parentId = parentUserIdInput ? parseInt(parentUserIdInput.value || '0', 10) : 0
                var relationship = relationshipSelect ? String(relationshipSelect.value || '') : ''

                var fName = firstnameInput ? normalizePersonName(firstnameInput.value) : ''
                var mName = middlenameInput ? normalizePersonName(middlenameInput.value) : ''
                var lName = lastnameInput ? normalizePersonName(lastnameInput.value) : ''

                if (!isValidPersonName(fName) || (mName !== '' && !isValidPersonName(mName)) || !isValidPersonName(lName)) {
                    showRegisterPatientError('Name fields must contain letters only (accents allowed), plus hyphens, apostrophes, periods, and middle dots.')
                    return
                }

                if (!fName || !lName) {
                    showRegisterPatientError('Firstname and lastname are required.')
                    return
                }

                if (firstnameInput) firstnameInput.value = fName
                if (middlenameInput) middlenameInput.value = mName
                if (lastnameInput) lastnameInput.value = lName

                if (typeof apiFetch !== 'function') {
                    showRegisterPatientError('API client is not available.')
                    return
                }

                var body = {
                    firstname: fName,
                    middlename: mName,
                    lastname: lName,
                    birthdate: birthdateInput ? birthdateInput.value : '',
                    sex: sexInput ? sexInput.value : '',
                    contact_number: '',
                    address: addressInput ? addressInput.value.trim() : ''
                }

                var barangayValue = barangayInput ? String(barangayInput.value || '').trim() : ''
                if (barangayValue) {
                    body.barangay_id = parseInt(barangayValue, 10)
                }

                var opolInput = document.getElementById('reception_patient_from_opol')
                var fromOpolVal = opolInput ? String(opolInput.value || '') : ''
                body.from_opol = fromOpolVal === '1' ? 1 : 0

                var philhealthInput = document.getElementById('reception_patient_philhealth_member')
                var philhealthVal = philhealthInput ? String(philhealthInput.value || '') : ''
                body.philhealth_member = philhealthVal === '1' ? 1 : 0

                var patientTypeInput = document.getElementById('reception_patient_type')
                body.patient_type = patientTypeInput && patientTypeInput.value ? String(patientTypeInput.value) : 'none'

                if (!isDependent && philhealthVal === '') {
                    showRegisterPatientError('Please select whether the patient is a PhilHealth member.')
                    return
                }

                if (!isDependent && fromOpolVal === '') {
                    showRegisterPatientError('Please select whether the patient is from Opol.')
                    return
                }

                if (!body.birthdate) {
                    showRegisterPatientError('Birthdate is required.')
                    return
                }

                if (!body.sex) {
                    showRegisterPatientError('Sex is required.')
                    return
                }

                if (!isDependent && body.from_opol === 1 && !body.barangay_id) {
                    showRegisterPatientError('Barangay is required for Opol residents.')
                    return
                }

                if (!isDependent && !body.address) {
                    showRegisterPatientError('Address is required.')
                    return
                }

                var email = emailInput ? emailInput.value.trim() : ''
                if (email) {
                    body.email = email
                }

                var rawContact = contactInput2 ? contactInput2.value : ''
                var normalizedContact = normalizePHContact(rawContact)
                if (normalizedContact) {
                    if (!isValidPHContact(normalizedContact)) {
                        showRegisterPatientError('Please enter a valid PH contact number (e.g. +639750443410).')
                        return
                    }
                    body.contact_number = normalizedContact
                    if (contactInput2) contactInput2.value = normalizedContact
                } else {
                    delete body.contact_number
                    if (contactInput2) contactInput2.value = '+63'
                }

                var url = isDependent ? "{{ url('/api/dependents') }}" : "{{ url('/api/patients') }}"
                if (isDependent) {
                    if (!parentId) {
                        showRegisterPatientError('Please select the parent patient first.')
                        return
                    }
                    body.parent_user_id = parentId
                    if (!relationship) {
                        showRegisterPatientError('Please select the relationship.')
                        return
                    }
                    body.relationship = relationship
                    if ((!body.address || !String(body.address).trim()) && selectedParent && selectedParent.address) {
                        body.address = String(selectedParent.address)
                    }
                    if (!body.barangay_id && selectedParent && selectedParent.barangay_id) {
                        body.barangay_id = parseInt(selectedParent.barangay_id, 10)
                    }
                }

                function maskHalf(value) {
                    var s = String(value == null ? '' : value)
                    if (!s) return '-'
                    var visible = Math.ceil(s.length / 2)
                    return s.slice(0, visible) + new Array(Math.max(0, s.length - visible) + 1).join('*')
                }

                function buildConfirmDetails(dupes) {
                    var name = [body.firstname, body.middlename, body.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                    var details = '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3">' +
                        '<div class="text-[0.7rem] text-slate-500">Name</div>' +
                        '<div class="text-[0.8rem] font-semibold text-slate-800">' + escapeHtml(name || '-') + '</div>' +
                        '<div class="mt-2 grid grid-cols-2 gap-2">' +
                            '<div>' +
                                '<div class="text-[0.7rem] text-slate-500">Birthdate</div>' +
                                '<div class="text-[0.78rem] text-slate-700">' + escapeHtml(body.birthdate || '-') + '</div>' +
                            '</div>' +
                            '<div>' +
                                '<div class="text-[0.7rem] text-slate-500">Sex</div>' +
                                '<div class="text-[0.78rem] text-slate-700">' + escapeHtml(body.sex || '-') + '</div>' +
                            '</div>' +
                            '<div>' +
                                '<div class="text-[0.7rem] text-slate-500">Contact</div>' +
                                '<div class="text-[0.78rem] text-slate-700">' + escapeHtml(body.contact_number || '-') + '</div>' +
                            '</div>' +
                            '<div>' +
                                '<div class="text-[0.7rem] text-slate-500">Email</div>' +
                                '<div class="text-[0.78rem] text-slate-700">' + escapeHtml(body.email || '-') + '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="mt-2 grid grid-cols-2 gap-2">' +
                            '<div>' +
                                '<div class="text-[0.7rem] text-slate-500">Barangay</div>' +
                                '<div class="text-[0.78rem] text-slate-700">' + escapeHtml(recBarangayLabel('reception_patient_barangay_id') || '-') + '</div>' +
                            '</div>' +
                            '<div>' +
                                '<div class="text-[0.7rem] text-slate-500">Address</div>' +
                                '<div class="text-[0.78rem] text-slate-700">' + escapeHtml(body.address || '-') + '</div>' +
                            '</div>' +
                        '</div>' +
                        (isDependent ? (
                            '<div class="mt-2 grid grid-cols-2 gap-2">' +
                                '<div>' +
                                    '<div class="text-[0.7rem] text-slate-500">Parent</div>' +
                                    '<div class="text-[0.78rem] text-slate-700">' + escapeHtml((selectedParent && selectedParent.firstname ? [selectedParent.firstname, selectedParent.middlename, selectedParent.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim() : '') || ('#' + String(parentId || ''))) + '</div>' +
                                '</div>' +
                                '<div>' +
                                    '<div class="text-[0.7rem] text-slate-500">Relationship</div>' +
                                    '<div class="text-[0.78rem] text-slate-700">' + escapeHtml(relationship || '-') + '</div>' +
                                '</div>' +
                            '</div>'
                        ) : '') +
                    '</div>'

                    if (!dupes || !dupes.length) return details

                    var list = dupes.map(function (p) {
                        var nm = [p.firstname, p.middlename, p.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                        var meta = []
                        if (p.birthdate) meta.push('Birthdate: ' + escapeHtml(p.birthdate))
                        if (p.contact_number) meta.push('Contact: ' + escapeHtml(p.contact_number))
                        if (p.email) meta.push('Email: ' + escapeHtml(p.email))
                        return '<div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2">' +
                            '<div class="text-[0.78rem] font-semibold text-slate-900">' + escapeHtml(nm || (p.email ? p.email : 'Patient')) + '</div>' +
                            '<div class="text-[0.72rem] text-slate-600 mt-0.5">' + (meta.length ? meta.join(' • ') : '') + '</div>' +
                        '</div>'
                    }).join('')

                    return details + '<div class="mt-3">' +
                        '<div class="text-[0.72rem] font-semibold text-slate-700 mb-1">Similar patients found</div>' +
                        '<div class="space-y-2">' + list + '</div>' +
                    '</div>'
                }

                function buildStrongMatchDetails(matches) {
                    var p = matches && matches.length ? matches[0] : null
                    if (!p) return ''
                    var nm = [p.firstname, p.middlename, p.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
                    return '<div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2">' +
                        '<div class="text-[0.7rem] text-amber-700 font-semibold mb-1">Existing patient (masked)</div>' +
                        '<div class="text-[0.78rem] text-slate-900 font-semibold">' + escapeHtml(maskHalf(nm || (p.email ? p.email : 'Patient'))) + '</div>' +
                        '<div class="mt-2 grid grid-cols-2 gap-2 text-[0.75rem] text-slate-700">' +
                            '<div><span class="text-slate-500">Birthdate:</span> ' + escapeHtml(maskHalf(p.birthdate || '-')) + '</div>' +
                            '<div><span class="text-slate-500">Sex:</span> ' + escapeHtml(maskHalf(p.sex || '-')) + '</div>' +
                            '<div><span class="text-slate-500">Contact:</span> ' + escapeHtml(maskHalf(p.contact_number || '-')) + '</div>' +
                            '<div><span class="text-slate-500">Barangay:</span> ' + escapeHtml(recBarangayNameById(p.barangay_id) || p.barangay_name || '-') + '</div>' +
                            '<div><span class="text-slate-500">Address:</span> ' + escapeHtml(maskHalf(p.address || '-')) + '</div>' +
                        '</div>' +
                    '</div>'
                }

                setSubmitting(true)

                fetchPossibleDuplicates(body)
                    .then(function (dupes) {
                        function normalizeText(v) {
                            return String(v || '').trim().toLowerCase().replace(/\s+/g, ' ')
                        }
                        var strongMatches = (dupes || []).filter(function (p) {
                            if (!p) return false
                            return normalizeText(p.firstname) === normalizeText(body.firstname) &&
                                normalizeText(p.middlename) === normalizeText(body.middlename) &&
                                normalizeText(p.lastname) === normalizeText(body.lastname) &&
                                String(p.birthdate || '').trim() === String(body.birthdate || '').trim() &&
                                normalizeText(p.sex) === normalizeText(body.sex) &&
                                String(p.contact_number || '').trim() === String(body.contact_number || '').trim() &&
                                normalizeText(p.address) === normalizeText(body.address)
                        })

                        if (strongMatches.length) {
                            return confirmAction(
                                'There’s a patient with similar info. Do you still want to register this patient?',
                                buildStrongMatchDetails(strongMatches)
                            )
                        }

                        return confirmAction('Register this patient?', buildConfirmDetails(dupes))
                    })
                    .then(function (confirmed) {
                        if (!confirmed) {
                            setSubmitting(false)
                            return
                        }

                        return apiFetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(body)
                        })
                            .then(function (response) {
                                return response.json().then(function (data) {
                                    return { ok: response.ok, status: response.status, data: data }
                                }).catch(function () {
                                    return { ok: response.ok, status: response.status, data: null }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok) {
                                    var message2 = 'Failed to register patient.'
                                    if (result.data && result.data.message) {
                                        message2 = result.data.message
                                    }
                                    showRegisterPatientError(message2)
                                    return
                                }

                                var payload = result.data || null
                                var credentials = payload && payload.credentials ? payload.credentials : null
                                var activation = payload && payload.activation ? payload.activation : null

                                if (isDependent) {
                                    if (activation && activation.requires_email) {
                                        showRegisterPatientSuccess('Dependent registered. ' + (activation.prompt || 'Add email to activate account.'))
                                    } else {
                                        showRegisterPatientSuccess('Dependent has been registered successfully.')
                                    }
                                    showCredentials(null)
                                } else {
                                    if (activation && activation.requires_email) {
                                        showRegisterPatientSuccess('Patient has been registered successfully. ' + (activation.prompt || 'Add an email later to activate the patient portal.'))
                                    } else {
                                        showRegisterPatientSuccess('Patient has been registered successfully. Credentials were sent to the email address.')
                                    }
                                    showCredentials(null)
                                }

                                if (firstnameInput) firstnameInput.value = ''
                                if (middlenameInput) middlenameInput.value = ''
                                if (lastnameInput) lastnameInput.value = ''
                                if (birthdateInput) birthdateInput.value = ''
                                if (sexInput) sexInput.value = ''
                                if (contactInput2) contactInput2.value = '+63'
                                if (addressInput) addressInput.value = ''
                                recSetBarangayValue('reception_patient_barangay_id', '')
                                if (emailInput) emailInput.value = ''
                                if (dependentToggle) dependentToggle.checked = false
                                setDependentMode(false)
                            })
                            .catch(function () {
                                showRegisterPatientError('Network error while registering patient.')
                            })
                            .finally(function () {
                                setSubmitting(false)
                            })
                    })
                    .catch(function () {
                        setSubmitting(false)
                        showRegisterPatientError('Unable to validate registration right now.')
                    })
            })
        }

        // ── Tab switching (PATCH 1) ──
        var tabRegister = document.getElementById('receptionPatientTabRegister')
        var tabRecords = document.getElementById('receptionPatientTabRecords')
        var panelRegister = document.getElementById('receptionRegisterPatientPanel')
        var panelRecords = document.getElementById('receptionPatientRecordsPanel')

        window.switchPatientTab = function (tab) {
            var isRegister = tab === 'register'
            var tabOn = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright border-brand bg-brand text-white'
            var tabOff = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border text-[0.8rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright border-slate-200 bg-white text-ink hover:border-brand-bright hover:text-brand'
            if (tabRegister) {
                tabRegister.className = isRegister ? tabOn : tabOff
                tabRegister.setAttribute('aria-selected', isRegister ? 'true' : 'false')
                tabRegister.tabIndex = isRegister ? 0 : -1
            }
            if (tabRecords) {
                tabRecords.className = isRegister ? tabOff : tabOn
                tabRecords.setAttribute('aria-selected', isRegister ? 'false' : 'true')
                tabRecords.tabIndex = isRegister ? -1 : 0
            }
            if (panelRegister) panelRegister.classList.toggle('hidden', !isRegister)
            if (panelRecords) panelRecords.classList.toggle('hidden', isRegister)
        }

        if (tabRegister) tabRegister.addEventListener('click', function () { window.switchPatientTab('register') })
        if (tabRecords) tabRecords.addEventListener('click', function () { window.switchPatientTab('records') })
        // Start on records
        window.switchPatientTab('records')

        var recDefaultProfilePicHtml = '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>'
        var recPatientsError = document.getElementById('receptionPrPatientsError')
        var recPatientsSearch = document.getElementById('reception_pr_patients_search')
        var recSortSelect = document.getElementById('reception_pr_sort')
        var recResidencySelect = document.getElementById('reception_pr_residency')
        var recPatientsTableBody = document.getElementById('reception_pr_patients_table_body')
        var recPagination = document.getElementById('receptionPrPagination')
        var recPatientsRows = []
        var recPatientsAgeCounts = null
        var recPerPage = 10
        var recCurrentPage = 1
        var recVisibleCount = 6
        var recLastPage = 1
        var recTotal = 0

        var recActiveAgeFilter = 'all'
        var recAgeFilterButtons = Array.prototype.slice.call(document.querySelectorAll('.reception-pr-age-filter'))
        var recAgeCountAll = document.getElementById('receptionPrAgeCountAll')
        var recAgeCount0_5 = document.getElementById('receptionPrAgeCount0_5')
        var recAgeCount6_12 = document.getElementById('receptionPrAgeCount6_12')
        var recAgeCount13_19 = document.getElementById('receptionPrAgeCount13_19')
        var recAgeCount20_64 = document.getElementById('receptionPrAgeCount20_64')
        var recAgeCount65Up = document.getElementById('receptionPrAgeCount65Up')

        var recMatchState = { active: false, criteria: {} }
        var recMatchBtn = document.getElementById('receptionPrMatchBtn')
        var recMatchModal = document.getElementById('receptionPrMatchModal')
        var recMatchModalClose = document.getElementById('receptionPrMatchModalClose')
        var recMatchModalError = document.getElementById('receptionPrMatchModalError')
        var recMatchLastname = document.getElementById('receptionPrMatchLastname')
        var recMatchFirstname = document.getElementById('receptionPrMatchFirstname')
        var recMatchMiddlename = document.getElementById('receptionPrMatchMiddlename')
        var recMatchSex = document.getElementById('receptionPrMatchSex')
        var recMatchBirthdate = document.getElementById('receptionPrMatchBirthdate')
        var recMatchNationality = document.getElementById('receptionPrMatchNationality')
        var recMatchAddress = document.getElementById('receptionPrMatchAddress')
        var recMatchPhilhealth = document.getElementById('receptionPrMatchPhilhealth')
        var recMatchEmail = document.getElementById('receptionPrMatchEmail')
        var recMatchContactNumber = document.getElementById('receptionPrMatchContactNumber')
        var recMatchClearBtn = document.getElementById('receptionPrMatchClearBtn')
        var recMatchSearchBtn = document.getElementById('receptionPrMatchSearchBtn')
        var recMatchActiveBar = document.getElementById('receptionPrMatchActiveBar')
        var recMatchSummary = document.getElementById('receptionPrMatchSummary')
        var recMatchEditBtn = document.getElementById('receptionPrMatchEditBtn')
        var recMatchExitBtn = document.getElementById('receptionPrMatchExitBtn')

        var recViewOverlay = document.getElementById('receptionPrViewOverlay')
        var recViewClose = document.getElementById('receptionPrViewClose')
        var recViewProfilePic = document.getElementById('receptionPrViewProfilePic')
        var recViewEditBtn = document.getElementById('receptionPrViewEditBtn')
        var recViewTitle = document.getElementById('receptionPrViewTitle')
        var recViewSubtitle = document.getElementById('receptionPrViewSubtitle')
        var recViewTabsBar = document.getElementById('receptionPrViewTabs')
        var recViewTabButtons = Array.prototype.slice.call(document.querySelectorAll('.reception-pr-view-tab'))
        var recViewTabContents = {}
        document.querySelectorAll('.reception-pr-view-tab-content').forEach(function (el) {
            var id = el.getAttribute('id') || ''
            var key = id.replace('receptionPrViewTab', '').toLowerCase()
            recViewTabContents[key] = el
        })
        var recPrDetailFirstname = document.getElementById('receptionPrDetailFirstname')
        var recPrDetailMiddlename = document.getElementById('receptionPrDetailMiddlename')
        var recPrDetailLastname = document.getElementById('receptionPrDetailLastname')
        var recPrDetailBirthdate = document.getElementById('receptionPrDetailBirthdate')
        var recPrDetailAddress = document.getElementById('receptionPrDetailAddress')
        var recPrDetailBarangay = document.getElementById('receptionPrDetailBarangay')
        var recPrDetailSex = document.getElementById('receptionPrDetailSex')
        var recPrDetailCivilStatus = document.getElementById('receptionPrDetailCivilStatus')
        var recPrDetailNationality = document.getElementById('receptionPrDetailNationality')
        var recPrDetailContact = document.getElementById('receptionPrDetailContact')
        var recPrDetailEmail = document.getElementById('receptionPrDetailEmail')
        var recPrDetailPhic = document.getElementById('receptionPrDetailPhic')
        var recPrDetailOccupation = document.getElementById('receptionPrDetailOccupation')
        var recPrDetailEmergContact = document.getElementById('receptionPrDetailEmergContact')
        var recPrDetailEmergNumber = document.getElementById('receptionPrDetailEmergNumber')
        var recPrDetailPortalCard = document.getElementById('receptionPrDetailPortalCard')
        var recPrDetailPortalStatus = document.getElementById('receptionPrDetailPortalStatus')
        var recPrDetailPortalHint = document.getElementById('receptionPrDetailPortalHint')
        var recViewVerificationStatus = document.getElementById('receptionPrViewVerificationStatus')
        var recViewPatientType = document.getElementById('receptionPrViewPatientType')
        var recViewVerificationId = document.getElementById('receptionPrViewVerificationId')
        var recViewPortalCard = document.getElementById('receptionPrViewPortalCard')
        var recViewPortalStatus = document.getElementById('receptionPrViewPortalStatus')
        var recViewPortalHint = document.getElementById('receptionPrViewPortalHint')
        var recViewActivatePortalBtn = document.getElementById('receptionPrViewActivatePortalBtn')
        var recViewActivatePortalSpinner = document.getElementById('receptionPrViewActivatePortalSpinner')
        var recViewActivatePortalLabel = document.getElementById('receptionPrViewActivatePortalLabel')
        var recViewResendBtn = document.getElementById('receptionPrViewResendCredentialsBtn')
        var recViewResendSpinner = document.getElementById('receptionPrViewResendCredentialsSpinner')
        var recViewResendLabel = document.getElementById('receptionPrViewResendCredentialsLabel')

        var recResendOverlay = document.getElementById('receptionPrResendOverlay')
        var recResendEmail = document.getElementById('receptionPrResendEmail')
        var recResendOkBtn = document.getElementById('receptionPrResendOk')
        var recResendOkLabel = document.getElementById('receptionPrResendOkLabel')
        var recResendCancelBtn = document.getElementById('receptionPrResendCancel')

        var recMedBgEditingId = null
        var recVitalEditingId = null

        var recPatientEditOverlay = document.getElementById('receptionPrEditOverlay')
        var recPatientEditClose = document.getElementById('receptionPrEditClose')
        var recPatientEditCancel = document.getElementById('receptionPrEditCancel')
        var recPatientEditForm = document.getElementById('receptionPrEditForm')
        var recPatientEditError = document.getElementById('receptionPrEditError')
        var recPatientEditSubtitle = document.getElementById('receptionPrEditSubtitle')
        var recPatientEditFirstname = document.getElementById('receptionPrEditFirstname')
        var recPatientEditMiddlename = document.getElementById('receptionPrEditMiddlename')
        var recPatientEditLastname = document.getElementById('receptionPrEditLastname')
        var recPatientEditSexMale = document.querySelector('input[name="receptionPrEditSex"][value="Male"]')
        var recPatientEditSexFemale = document.querySelector('input[name="receptionPrEditSex"][value="Female"]')
        var recPatientEditBirthdate = document.getElementById('receptionPrEditBirthdate')
        var recPatientEditCivilStatus = document.getElementById('receptionPrEditCivilStatus')
        var recPatientEditNationalitySelect = document.getElementById('receptionPrEditNationalitySelect')
        var recPatientEditNationality = document.getElementById('receptionPrEditNationality')
        var recPatientEditNationalityField = document.getElementById('receptionPrEditNationalityField')
        var recPatientEditAddress = document.getElementById('receptionPrEditAddress')
        var recPatientEditBarangay = document.getElementById('receptionPrEditBarangay')
        var recPatientEditFromOpolYes = document.getElementById('receptionPrEditFromOpolYes')
        var recPatientEditFromOpolNo = document.getElementById('receptionPrEditFromOpolNo')
        var recPatientEditContact = document.getElementById('receptionPrEditContact')
        var recPatientEditPhilhealth = document.getElementById('receptionPrEditPhilhealth')
        var recPatientEditOccupation = document.getElementById('receptionPrEditOccupation')
        var recPatientEditEmergencyContact = document.getElementById('receptionPrEditEmergencyContact')
        var recPatientEditEmergencyContactNumber = document.getElementById('receptionPrEditEmergencyContactNumber')
        var recPatientEditProfileUpload = document.getElementById('receptionPrEditProfileUpload')
        var recPatientEditProfilePreview = document.getElementById('receptionPrEditProfilePreview')
        var recPatientEditSave = document.getElementById('receptionPrEditSave')
        var recPatientEditSpinner = document.getElementById('receptionPrEditSpinner')
        var recPatientEditSaveLabel = document.getElementById('receptionPrEditSaveLabel')

        var recPatientEditConfirmOverlay = document.getElementById('receptionPrEditConfirmOverlay')
        var recPatientEditConfirmMessage = document.getElementById('receptionPrEditConfirmMessage')
        var recPatientEditConfirmOk = document.getElementById('receptionPrEditConfirmOk')
        var recPatientEditConfirmCancel = document.getElementById('receptionPrEditConfirmCancel')
        var recPatientEditConfirmResolver = null
        var recEditingPatientId = null

        var recTabDrawer = document.getElementById('receptionPrTabDrawer')
        var recTabDrawerTitle = document.getElementById('receptionPrTabDrawerTitle')
        var recTabDrawerBody = document.getElementById('receptionPrTabDrawerBody')
        var recTabDrawerClose = document.getElementById('receptionPrTabDrawerClose')

        var recCachedMedBgRows = null
        var recCachedVisitRows = null
        var recCachedVitalRows = null
        var recCachedDependentRows = null
        var recCachedParentData = null
        var recCurrentPatientId = null
        var recVisitFilterFrom = ''
        var recVisitFilterTo = ''
        var recCurrentViewTab = 'profile'
        var recCurrentPanelTab = null
        var recActiveDependentRecord = null
        var recActiveDependentTab = 'background'
        var recActiveDependentMedBgRows = null
        var recActiveDependentVisitRows = null
        var recActiveDependentVitalRows = null
        var recActiveDependentVerification = null

        function recGetPatientTableRows() {
            return document.querySelectorAll('#reception_pr_patients_table_body .reception-pr-patient-row')
        }

        function recEscHtml(text) {
            return String(text || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;')
        }

        function recShowInlineBox(el, message) { if (!el) return; el.textContent = message || ''; el.classList.toggle('hidden', !message) }
        function recShowPatientEditError(message) { recShowInlineBox(recPatientEditError, message); if (message && typeof showToast === 'function') showToast(message, 'error') }
        function recShowPatientEditSuccess(message) { if (message && typeof showToast === 'function') showToast(message, 'success') }

        function recCategoryLabel(key) { var k = String(key || ''); if (k === 'allergy_food') return 'Food'; if (k === 'allergy_drug') return 'Drug'; if (k === 'condition') return 'Condition'; return k || '-' }

        function recBuildCategoryOptions(selected) {
            var sel = String(selected || '')
            var opts = [
                { value: '', label: '- Select -' },
                { value: 'allergy_food', label: 'Food Allergy' },
                { value: 'allergy_drug', label: 'Drug Allergy' },
                { value: 'condition', label: 'Condition' },
            ]
            var html = ''
            opts.forEach(function (o) {
                var selectedAttr = o.value === sel ? ' selected' : ''
                html += '<option value="' + recEscHtml(o.value) + '"' + selectedAttr + '>' + recEscHtml(o.label) + '</option>'
            })
            return html
        }

        function recFullName(p, fallback) {
            if (!p) return fallback || '-'
            var parts = []; if (p.firstname) parts.push(String(p.firstname)); if (p.middlename) parts.push(String(p.middlename)); if (p.lastname) parts.push(String(p.lastname))
            var name = parts.join(' ').trim(); if (name) return name; if (p.email) return String(p.email); return fallback || ''
        }

        function recNameOnly(p) {
            if (!p) return ''; var parts = []; if (p.firstname) parts.push(String(p.firstname)); if (p.middlename) parts.push(String(p.middlename)); if (p.lastname) parts.push(String(p.lastname))
            return parts.join(' ').trim()
        }

        function recAgeFromBirthdate(birthdate) {
            if (!birthdate) return null; var d = new Date(String(birthdate)); if (isNaN(d.getTime())) return null
            var today = new Date(); var age = today.getFullYear() - d.getFullYear(); var m = today.getMonth() - d.getMonth()
            if (m < 0 || (m === 0 && today.getDate() < d.getDate())) age--; if (age < 0) return null; return age
        }

        function recMatchesAgeFilter(age, filterKey) {
            if (filterKey === 'all') return true; if (age == null) return false
            if (filterKey === '0_5') return age >= 0 && age <= 5; if (filterKey === '6_12') return age >= 6 && age <= 12
            if (filterKey === '13_19') return age >= 13 && age <= 19; if (filterKey === '20_64') return age >= 20 && age <= 64
            if (filterKey === '65_up') return age >= 65; return true
        }

        function recDisplayValue(value) { return (value != null && value !== '') ? String(value) : '-' }
        function recSexLabel(value) { var text = recDisplayValue(value); if (text === '-') return text; return text.charAt(0).toUpperCase() + text.slice(1) }

        // ── Age chips (PATCH 2) ──
        function recSetAgeFilterActiveStyles() {
            recAgeFilterButtons.forEach(function (btn) {
                var isActive = (btn.getAttribute('data-age-filter') || '') === recActiveAgeFilter
                ;['border-green-600', 'bg-green-600', 'text-white'].forEach(function (c) { btn.classList.toggle(c, isActive) })
                ;['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50'].forEach(function (c) { btn.classList.toggle(c, !isActive) })
                var badge = btn.querySelector('span')
                if (badge) {
                    badge.classList.toggle('bg-white/20', isActive); badge.classList.toggle('text-white', isActive)
                    badge.classList.toggle('bg-slate-100', !isActive); badge.classList.toggle('text-slate-700', !isActive)
                }
            })
        }

        function recSetText(el, text) { if (!el) return; el.textContent = text == null ? '' : String(text) }

        function recSetViewTabActive(tabKey) {
            recViewTabButtons.forEach(function (btn) {
                var key = btn.getAttribute('data-view-tab') || ''
                btn.classList.remove('bg-green-600', 'text-white', 'border-green-600', 'bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                if (key === tabKey) {
                    btn.classList.add('bg-green-600', 'text-white', 'border-green-600')
                } else {
                    btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                }
            })
        }

        function recFormatRecordedAt(value) { var raw = value ? String(value) : ''; if (!raw) return '-'; return mhoFormatDateTime(raw) }
        function recFormatNumeric(value, decimals) { if (value == null || value === '') return '-'; var num = typeof value === 'number' ? value : parseFloat(value); if (isNaN(num)) return '-'; return num.toFixed(decimals == null ? 1 : decimals) }
        function recFormatCurrency(value) { if (value == null || value === '') return '-'; var num = typeof value === 'number' ? value : parseFloat(value); if (isNaN(num)) return '-'; return 'PHP ' + num.toFixed(2) }

        function recCloseTabDrawer() {
            if (recTabDrawer) recTabDrawer.classList.add('hidden')
            recCurrentPanelTab = null; recActiveDependentRecord = null; recActiveDependentTab = 'background'
            recActiveDependentMedBgRows = null; recActiveDependentVisitRows = null; recActiveDependentVitalRows = null; recActiveDependentVerification = null
        }

        function recOpenTabDrawer() { if (recTabDrawer) recTabDrawer.classList.remove('hidden') }

        function recResetPanelMetaFields() {
            if (recViewVerificationStatus) recViewVerificationStatus.textContent = '-'
            if (recViewPatientType) recViewPatientType.textContent = '-'
            if (recViewVerificationId) recViewVerificationId.textContent = '-'
        }

        function recSetPatientEditSubmitting(isSubmitting) {
            if (recPatientEditSave) recPatientEditSave.disabled = !!isSubmitting
            if (recPatientEditSpinner) recPatientEditSpinner.classList.toggle('hidden', !isSubmitting)
            if (recPatientEditSaveLabel) recPatientEditSaveLabel.textContent = isSubmitting ? 'Saving...' : 'Save changes'
        }

        function recUpdatePatientProfilePreview(path) {
            if (!recPatientEditProfilePreview) return
            if (path) recPatientEditProfilePreview.innerHTML = '<img src="' + String(path).replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
            else recPatientEditProfilePreview.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
        }

        function recFormatPhone(val) { var s = String(val || '').replace(/[^\d]/g, ''); if (s.startsWith('63')) s = s.slice(2); if (s.startsWith('0')) s = s.slice(1); if (s.length === 10) return '+63 ' + s.slice(0, 3) + ' ' + s.slice(3, 6) + ' ' + s.slice(6); return val || '' }
        function recParsePhoneRaw(val) { var s = String(val || '').replace(/[^\d]/g, ''); if (s.startsWith('63')) return '+' + s; if (s.startsWith('0')) return '+63' + s.slice(1); return s ? '+63' + s : '' }
        function recFormatPhilhealth(val) { var s = String(val || '').replace(/[^\d]/g, ''); if (s.length >= 2 && s.length <= 4) return s.slice(0, 2) + '-' + s.slice(2); if (s.length > 4 && s.length <= 11) return s.slice(0, 2) + '-' + s.slice(2, 11) + '-' + s.slice(11); if (s.length > 11) return s.slice(0, 2) + '-' + s.slice(2, 11) + '-' + s.slice(11, 12); return s }

        function recNormalizePhilippinesNumber(value) {
            var raw = String(value || '').trim(); if (!raw) return ''
            raw = raw.replace(/\s+/g, '').replace(/-/g, '')
            if (raw.startsWith('+63')) return raw; if (raw.startsWith('63')) return '+' + raw
            if (raw.startsWith('0') && raw.length >= 2) return '+63' + raw.slice(1)
            if (/^\d+$/.test(raw)) return '+63' + raw; return raw
        }

        function recIsValidPhilippinesNumber(value) { return /^\+63\d{10}$/.test(recNormalizePhilippinesNumber(value)) }
        function recIsValidName(value) { var v = String(value || '').trim(); if (v === '') return true; return /^[A-Za-z][A-Za-z\s.'-]*$/.test(v) }
        function recPortalIsActivated(patient) { return !!(patient && patient.account_activated) }
        function recPortalStatusText(patient) { return recPortalIsActivated(patient) ? 'Activated' : 'Not activated' }
        function recPortalHintText(patient) {
            if (recPortalIsActivated(patient)) {
                return patient && patient.must_change_credentials
                    ? 'Temporary credentials were sent. Patient must change them on first login.'
                    : 'Patient portal access is active.'
            }
            return 'Patient is fully registered. Add an email and activate the portal whenever they are ready.'
        }
        function recSyncPortalDisplay(patient) {
            recSetText(recPrDetailEmail, patient && patient.email ? patient.email : '-')
            recSetText(recPrDetailPortalStatus, recPortalStatusText(patient))
            recSetText(recPrDetailPortalHint, recPortalHintText(patient))
            if (recPrDetailPortalCard) {
                var activated = recPortalIsActivated(patient)
                recPrDetailPortalCard.classList.toggle('bg-orange-50', !activated)
                recPrDetailPortalCard.classList.toggle('border-orange-200', !activated)
                recPrDetailPortalCard.classList.toggle('bg-green-50', activated)
                recPrDetailPortalCard.classList.toggle('border-green-200', activated)
                recPrDetailPortalStatus.classList.toggle('text-orange-700', !activated)
                recPrDetailPortalStatus.classList.toggle('text-green-700', activated)
                recPrDetailPortalHint.classList.toggle('text-orange-600', !activated)
                recPrDetailPortalHint.classList.toggle('text-green-600', activated)
            }
        }
        function recSyncPortalEditState(patient) {
            recSetText(recViewPortalStatus, recPortalStatusText(patient))
            recSetText(recViewPortalHint, recPortalHintText(patient))
            if (recViewPortalCard) {
                var activated = recPortalIsActivated(patient)
                recViewPortalCard.classList.toggle('bg-orange-50', !activated)
                recViewPortalCard.classList.toggle('border-orange-200', !activated)
                recViewPortalCard.classList.toggle('bg-green-50', activated)
                recViewPortalCard.classList.toggle('border-green-200', activated)
                recViewPortalStatus.classList.toggle('text-orange-700', !activated)
                recViewPortalStatus.classList.toggle('text-green-700', activated)
                recViewPortalHint.classList.toggle('text-orange-600', !activated)
                recViewPortalHint.classList.toggle('text-green-600', activated)
            }
            var activated = recPortalIsActivated(patient)
            if (recViewActivatePortalBtn) {
                recViewActivatePortalBtn.disabled = activated
                recViewActivatePortalBtn.classList.toggle('hidden', activated)
            }
            if (recViewResendBtn) {
                recViewResendBtn.disabled = !activated
                recViewResendBtn.classList.toggle('hidden', !activated)
            }
        }

        function recLoadPatients(page) {
            if (!recPatientsTableBody) return
            page = page || recCurrentPage
            recPatientsTableBody.innerHTML = '<tr><td colspan="9" class="py-4 text-center text-[0.78rem] text-slate-400">Loading patients…</td></tr>'
            recShowInlineBox(recPatientsError, '')
            var url = "{{ url('/api/patients') }}" + '?per_page=10&page=' + page + '&include_counts=1'
            if (recResidencySelect && recResidencySelect.value !== '') url += '&from_opol=' + encodeURIComponent(recResidencySelect.value)
            if (recMatchState && recMatchState.active) {
                var matchCrit = recMatchState.criteria || {}
                Object.keys(matchCrit).forEach(function (k) { if (String(matchCrit[k] || '') !== '') url += '&' + k + '=' + encodeURIComponent(matchCrit[k]) })
            }
            url += '&order_by=visit_asc'
            apiFetch(url, { method: 'GET' })
                .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) {
                    if (!r.ok || !r.data) { recPatientsRows = []; recPatientsAgeCounts = null; recCurrentPage = 1; recLastPage = 1; recTotal = 0; recUpdateAgeCounts(); recRenderPatientTable(); return }
                    var raw = Array.isArray(r.data.data) ? r.data.data.slice() : (Array.isArray(r.data) ? r.data.slice() : [])
                    recPatientsRows = raw.map(function (p) {
                        return { user_id: p.user_id, firstname: p.firstname || '', middlename: p.middlename || '', lastname: p.lastname || '', birthdate: p.birthdate || '', sex: p.sex || '', barangay_id: p.barangay_id || null, barangay_name: p.barangay_name || '', address: p.address || '', contact_number: p.contact_number || '', email: p.email || '', account_type: p.account_type || '', verification_status: p.verification_status || '', verification_type: p.verification_type || '', verification_id: p.verification_id || '', philhealth_number: p.philhealth_number || '', nationality: p.nationality || '', civil_status: p.civil_status || '', occupation: p.occupation || '', emergency_contact: p.emergency_contact || '', emergency_contact_number: p.emergency_contact_number || '', profile_photo_url: p.profile_photo_url || '', is_dependent: p.is_dependent || false, parent_user_id: p.parent_user_id || null, account_activated: !!p.account_activated, is_first_login: !!p.is_first_login, must_change_credentials: !!p.must_change_credentials, from_opol: p.from_opol }
                    })
                    recCurrentPage = r.data.current_page || page
                    recLastPage = r.data.last_page || 1
                    recTotal = r.data.total || raw.length
                    recPatientsAgeCounts = r.data.age_counts || null
                    recUpdateAgeCounts()
                    recRenderPatientTable()
                })
                .catch(function () { recPatientsRows = []; recPatientsAgeCounts = null; recCurrentPage = 1; recLastPage = 1; recTotal = 0; recRenderPatientTable() })
        }

        function recUpdateAgeCounts() {
            var counts = recPatientsAgeCounts || { all: 0, '0_5': 0, '6_12': 0, '13_19': 0, '20_64': 0, '65_up': 0 }
            if (!recPatientsAgeCounts) {
                recPatientsRows.forEach(function (p) {
                    var age = recAgeFromBirthdate(p.birthdate)
                    counts.all++
                    if (age == null) return
                    if (recMatchesAgeFilter(age, '0_5')) counts['0_5']++
                    else if (recMatchesAgeFilter(age, '6_12')) counts['6_12']++
                    else if (recMatchesAgeFilter(age, '13_19')) counts['13_19']++
                    else if (recMatchesAgeFilter(age, '20_64')) counts['20_64']++
                    else if (recMatchesAgeFilter(age, '65_up')) counts['65_up']++
                })
            }
            recSetText(recAgeCountAll, counts.all); recSetText(recAgeCount0_5, counts['0_5']); recSetText(recAgeCount6_12, counts['6_12'])
            recSetText(recAgeCount13_19, counts['13_19']); recSetText(recAgeCount20_64, counts['20_64']); recSetText(recAgeCount65Up, counts['65_up'])
        }

        function recFilterPatients(page) {
            if (!recPatientsTableBody) return
            page = page || 1
            recPatientsTableBody.innerHTML = '<tr><td colspan="9" class="py-4 text-center text-[0.78rem] text-slate-400">Loading patients…</td></tr>'
            recShowInlineBox(recPatientsError, '')
            var q = (recPatientsSearch && recPatientsSearch.value ? String(recPatientsSearch.value).trim() : '')
            var sort = (recSortSelect && recSortSelect.value ? String(recSortSelect.value) : 'visit_asc')
            var url = "{{ url('/api/patients') }}" + '?per_page=10&page=' + page + '&include_counts=1'
            if (recMatchState && recMatchState.active) {
                var matchCrit = recMatchState.criteria || {}
                Object.keys(matchCrit).forEach(function (k) { if (String(matchCrit[k] || '') !== '') url += '&' + k + '=' + encodeURIComponent(matchCrit[k]) })
            } else if (q) {
                url += '&search=' + encodeURIComponent(q)
            }
            if (sort) url += '&order_by=' + encodeURIComponent(sort)
            if (recResidencySelect && recResidencySelect.value !== '') url += '&from_opol=' + encodeURIComponent(recResidencySelect.value)
            apiFetch(url, { method: 'GET' })
                .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) {
                    if (!r.ok || !r.data) { recPatientsRows = []; recPatientsAgeCounts = null; recCurrentPage = 1; recLastPage = 1; recTotal = 0; recUpdateAgeCounts(); recRenderPatientTable(); return }
                    var raw = Array.isArray(r.data.data) ? r.data.data.slice() : (Array.isArray(r.data) ? r.data.slice() : [])
                    recPatientsRows = raw.map(function (p) {
                        return { user_id: p.user_id, firstname: p.firstname || '', middlename: p.middlename || '', lastname: p.lastname || '', birthdate: p.birthdate || '', sex: p.sex || '', barangay_id: p.barangay_id || null, barangay_name: p.barangay_name || '', address: p.address || '', contact_number: p.contact_number || '', email: p.email || '', account_type: p.account_type || '', verification_status: p.verification_status || '', verification_type: p.verification_type || '', verification_id: p.verification_id || '', philhealth_number: p.philhealth_number || '', nationality: p.nationality || '', civil_status: p.civil_status || '', occupation: p.occupation || '', emergency_contact: p.emergency_contact || '', emergency_contact_number: p.emergency_contact_number || '', profile_photo_url: p.profile_photo_url || '', is_dependent: p.is_dependent || false, parent_user_id: p.parent_user_id || null, account_activated: !!p.account_activated, is_first_login: !!p.is_first_login, must_change_credentials: !!p.must_change_credentials, from_opol: p.from_opol }
                    })
                    recCurrentPage = r.data.current_page || page
                    recLastPage = r.data.last_page || 1
                    recTotal = r.data.total || raw.length
                    recPatientsAgeCounts = r.data.age_counts || null
                    recUpdateAgeCounts()
                    recRenderPatientTable()
                })
                .catch(function () { recPatientsRows = []; recPatientsAgeCounts = null; recCurrentPage = 1; recLastPage = 1; recTotal = 0; recRenderPatientTable() })
        }

        // ── Table rows (PATCH 4) ──
        function recRenderPatientTable() {
            if (!recPatientsTableBody) return
            var filtered = recPatientsRows.filter(function (p) {
                var age = recAgeFromBirthdate(p.birthdate)
                return recMatchesAgeFilter(age, recActiveAgeFilter)
            })
            if (!filtered.length) {
                recPatientsTableBody.innerHTML = '<tr><td colspan="9" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No patients found.</span><button type="button" onclick="window.switchPatientTab(\'register\')" class="mt-1 inline-flex items-center gap-1 text-[0.78rem] font-semibold text-green-700 hover:text-green-800 underline underline-offset-2">Register a new patient</button></div></td></tr>'
                if (recPagination) recPagination.innerHTML = ''
                var countEl0 = document.getElementById('receptionPrResultCount'); if (countEl0) countEl0.textContent = 'No entries'
                return
            }
            var html = ''
            filtered.forEach(function (p) {
                var patientId = p && p.user_id != null ? String(p.user_id) : ''
                var name = recNameOnly(p) || (p && p.email ? String(p.email) : '')
                var address = p && p.address ? String(p.address) : ''
                var barangay = p && p.barangay_name ? String(p.barangay_name) : ''
                var fromOpol = p ? (p.from_opol === true || p.from_opol === 1 || String(p.from_opol) === '1') : false
                var philhealthMember = p ? (p.philhealth_member === true || p.philhealth_member === 1 || String(p.philhealth_member) === '1') : false
                var age = recAgeFromBirthdate(p && p.birthdate ? String(p.birthdate) : null)
                var sex = p && p.sex ? String(p.sex) : ''
                var verificationType = p && p.verification_type ? String(p.verification_type) : ''
                var profileImg = p && p.profile_photo_url ? String(p.profile_photo_url) : ''
                html += '<tr class="reception-pr-patient-row border-b border-slate-300 last:border-0" data-patient-id="' + recEscHtml(patientId) + '">' +
                    '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                        (profileImg
                            ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-10 h-10 shrink-0 rounded-lg object-cover border border-slate-200">'
                            : '<div class="w-10 h-10 shrink-0 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>') +
                        '<span class="truncate text-[0.8rem] font-semibold text-slate-800">' + recEscHtml(name) + '</span></div></td>' +
                    '<td class="py-3 px-3 hidden lg:table-cell">' + (fromOpol
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-green-50 border border-green-200 text-green-700 text-[0.72rem] font-semibold whitespace-nowrap">Opol resident</span>'
                        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-50 border border-slate-200 text-slate-600 text-[0.72rem] font-semibold whitespace-nowrap">Outside Opol</span>') + '</td>' +
                    '<td class="py-3 px-3 hidden lg:table-cell">' + (philhealthMember
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-green-50 border border-green-200 text-green-700 text-[0.72rem] font-semibold whitespace-nowrap">Yes</span>'
                        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-50 border border-slate-200 text-slate-600 text-[0.72rem] font-semibold whitespace-nowrap">No</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden lg:table-cell">' + (barangay ? recEscHtml(barangay) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden xl:table-cell">' + (address ? recEscHtml(address) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden sm:table-cell">' + (age != null ? recEscHtml(age) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden md:table-cell">' + (sex ? recEscHtml(sex.charAt(0).toUpperCase() + sex.slice(1)) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden md:table-cell">' + (verificationType ? recEscHtml(verificationType.charAt(0).toUpperCase() + verificationType.slice(1)) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 whitespace-nowrap"><div class="inline-flex items-center justify-end gap-2">' +
                        '<button type="button" class="reception-pr-open-panel inline-flex h-9 shrink-0 items-center gap-2 px-3 rounded-xl border border-slate-200 bg-white text-slate-700 text-[0.78rem] font-semibold hover:bg-slate-50 whitespace-nowrap" data-patient-id="' + recEscHtml(patientId) + '">View Details &amp; History</button>' +
                        '<button type="button" class="reception-pr-open-vitals inline-flex h-9 shrink-0 items-center gap-2 px-3 rounded-xl border border-amber-300 bg-amber-100 text-amber-800 text-[0.72rem] font-semibold hover:bg-amber-200 whitespace-nowrap" data-patient-id="' + recEscHtml(patientId) + '">Take Vitals</button>' +
                    '</div></td>' +
                '</tr>'
            })
            recPatientsTableBody.innerHTML = html
            recRenderPagination()
            recBindPatientRowClicks()
        }

        // ── Pagination (PATCH 5) ──
        function recRenderPagination() {
            if (!recPagination) return
            var countEl = document.getElementById('receptionPrResultCount')
            var per = recPerPage || 10, cur = recCurrentPage || 1, totalPages = recLastPage || 1
            if (countEl) countEl.textContent = recTotal > 0 ? 'Showing ' + (((cur - 1) * per) + 1) + '–' + Math.min(cur * per, recTotal) + ' of ' + recTotal : 'No entries'
            if (recTotal === 0 || totalPages <= 1) { recPagination.innerHTML = ''; return }
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors whitespace-nowrap '
            var inactive = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var disabled = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var active = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var first = Math.max(1, cur - 2), last = Math.min(totalPages, first + 4)
            first = Math.max(1, last - 4)
            var html = '<button type="button" class="' + (cur === 1 ? disabled : inactive) + '" data-page="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) { html += '<button type="button" class="' + inactive + '" data-page="1">1</button>'; if (first > 2) html += '<span class="px-1 text-slate-400">…</span>' }
            for (var i = first; i <= last; i++) html += '<button type="button" class="' + (i === cur ? active : inactive) + '" data-page="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
            if (last < totalPages) { if (last < totalPages - 1) html += '<span class="px-1 text-slate-400">…</span>'; html += '<button type="button" class="' + inactive + '" data-page="' + totalPages + '">' + totalPages + '</button>' }
            html += '<button type="button" class="' + (cur === totalPages ? disabled : inactive) + '" data-page="next"' + (cur === totalPages ? ' disabled' : '') + '>Next ›</button>'
            recPagination.innerHTML = html
            recPagination.querySelectorAll('button[data-page]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var p = b.getAttribute('data-page'), target = cur
                    if (p === 'prev' && cur > 1) target = cur - 1
                    else if (p === 'next' && cur < totalPages) target = cur + 1
                    else if (p !== 'prev' && p !== 'next') target = parseInt(p, 10)
                    if (target === cur) return
                    var q = (recPatientsSearch && recPatientsSearch.value ? String(recPatientsSearch.value).trim() : '')
                    if (q || (recMatchState && recMatchState.active)) recFilterPatients(target); else recLoadPatients(target)
                })
            })
        }

        function recBindPatientRowClicks() {
            var rows = recGetPatientTableRows()
            rows.forEach(function (row) {
                row.addEventListener('click', function (e) {
                    if (e.target.closest('.reception-pr-open-panel')) { var pid = row.getAttribute('data-patient-id'); if (pid) recOpenFullProfile(pid) }
                })
                var viewBtn = row.querySelector('.reception-pr-open-panel')
                if (viewBtn) { viewBtn.addEventListener('click', function (e) { e.stopPropagation(); var pid = row.getAttribute('data-patient-id'); if (pid) recOpenFullProfile(pid) }) }
                var vitalsBtn = row.querySelector('.reception-pr-open-vitals')
                if (vitalsBtn) { vitalsBtn.addEventListener('click', function (e) { e.stopPropagation(); var pid = row.getAttribute('data-patient-id'); if (pid) recOpenPatientPanel(pid, 'vitals') }) }
            })
        }

        function recOpenFullProfile(patientId) {
            if (typeof window.openPatientProfilePage !== 'function') {
                recOpenPatientPanel(patientId)
                return
            }
            window.openPatientProfilePage(patientId)
        }

        function recOpenPatientPanel(patientId, initialTab) {
            recCurrentPatientId = patientId
            recViewEditModeToggle(false)
            recCachedMedBgRows = null; recCachedVisitRows = null; recCachedVitalRows = null; recCachedDependentRows = null; recCachedParentData = null
            recCloseTabDrawer()
            var row = recPatientsTableBody ? recPatientsTableBody.querySelector('.reception-pr-patient-row[data-patient-id="' + patientId + '"]') : null
            var patientData = recPatientsRows.find(function (p) { return String(p.user_id) === String(patientId) })
            if (!patientData && row) {
                var nameEl = row.querySelector('td:nth-child(2)')
                patientData = { user_id: patientId, firstname: '', lastname: '', middlename: '', birthdate: '', sex: '', barangay_id: null, barangay_name: '', address: '', contact_number: '', email: '' }
                if (nameEl) { var parts = (nameEl.textContent || '').trim().split(' '); patientData.firstname = parts[0] || ''; patientData.lastname = parts.slice(1).join(' ') || '' }
            }
            if (!patientData) return
            var fullName = recFullName(patientData, 'Patient #' + patientId)
            var depBtn = document.getElementById('receptionPrViewTabDependentsBtn')
            var isDependent = patientData && patientData.is_dependent
            if (depBtn) depBtn.textContent = isDependent ? 'Parent/Guardian' : 'Dependents'
            recSetText(recPrDetailFirstname, patientData.firstname || '-')
            recSetText(recPrDetailMiddlename, patientData.middlename || '-')
            recSetText(recPrDetailLastname, patientData.lastname || '-')
            var birthdateStr = patientData && patientData.birthdate ? String(patientData.birthdate) : ''
            if (birthdateStr) {
                var age = recAgeFromBirthdate(birthdateStr)
                recSetText(recPrDetailBirthdate, birthdateStr.substring(0, 10) + (age != null ? ' (Age: ' + age + ')' : ''))
            } else {
                recSetText(recPrDetailBirthdate, '-')
            }
            recSetText(recPrDetailBarangay, recBarangayNameById(patientData.barangay_id) || patientData.barangay_name || '-')
            recSetText(recPrDetailAddress, patientData.address || '-')
            recSetText(recPrDetailSex, recSexLabel(patientData.sex))
            recSetText(recPrDetailContact, recFormatPhone(patientData.contact_number))
            if (recViewProfilePic) recViewProfilePic.innerHTML = patientData.profile_photo_url ? '<img src="' + String(patientData.profile_photo_url).replace(/"/g, '&quot;') + '" class="w-full h-full object-cover" alt="">' : recDefaultProfilePicHtml
            recSetText(recPrDetailCivilStatus, patientData.civil_status || '-')
            recSetText(recPrDetailNationality, patientData.nationality || '-')
            recSetText(recPrDetailPhic, recFormatPhilhealth(patientData.philhealth_number))
            recSetText(recPrDetailOccupation, patientData.occupation || '-')
            recSetText(recPrDetailEmergContact, patientData.emergency_contact || '-')
            recSetText(recPrDetailEmergNumber, recFormatPhone(patientData.emergency_contact_number))
            recSyncPortalDisplay(patientData)
            recOpenViewModal(initialTab || 'profile')
            recLoadPatientPanelData(patientId)
        }

        function recLoadPatientPanelData(patientId) {
            recCurrentPatientId = patientId
            recCachedMedBgRows = null; recCachedVisitRows = null; recCachedVitalRows = null; recCachedDependentRows = null; recCachedParentData = null
            recResetPanelMetaFields()

            var medBgReq = apiFetch(apiBaseUrl + "/medical-backgrounds?per_page=15&patient_id=" + encodeURIComponent(patientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var visitsReq = apiFetch(apiBaseUrl + "/visits?per_page=15&patient_id=" + encodeURIComponent(patientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var vitalsReq = apiFetch(apiBaseUrl + "/vitals?per_page=15&patient_id=" + encodeURIComponent(patientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var verificationReq = apiFetch(apiBaseUrl + "/patient-verifications?per_page=1&patient_id=" + encodeURIComponent(patientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var dependentsReq = apiFetch(apiBaseUrl + "/users/" + encodeURIComponent(patientId) + "/dependents", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            Promise.all([medBgReq, visitsReq, vitalsReq, verificationReq, dependentsReq])
                .then(function (results) {
                    if (String(patientId || '') !== String(recCurrentPatientId || '')) return

                    var medBgRes = results[0]
                    recCachedMedBgRows = (!medBgRes || !medBgRes.ok || !medBgRes.data)
                        ? []
                        : (Array.isArray(medBgRes.data.data) ? medBgRes.data.data : (Array.isArray(medBgRes.data) ? medBgRes.data : []))

                    var visitsRes = results[1]
                    recCachedVisitRows = (!visitsRes || !visitsRes.ok || !visitsRes.data)
                        ? []
                        : (Array.isArray(visitsRes.data.data) ? visitsRes.data.data : (Array.isArray(visitsRes.data) ? visitsRes.data : []))

                    var vitalsRes = results[2]
                    recCachedVitalRows = (!vitalsRes || !vitalsRes.ok || !vitalsRes.data)
                        ? []
                        : (Array.isArray(vitalsRes.data.data) ? vitalsRes.data.data : (Array.isArray(vitalsRes.data) ? vitalsRes.data : []))

                    var verRes = results[3]
                    if (!verRes || !verRes.ok || !verRes.data) {
                        if (recViewVerificationStatus) recViewVerificationStatus.textContent = '-'
                        if (recViewPatientType) recViewPatientType.textContent = '-'
                        if (recViewVerificationId) recViewVerificationId.textContent = '-'
                    } else {
                        var verRows = Array.isArray(verRes.data.data) ? verRes.data.data : (Array.isArray(verRes.data) ? verRes.data : [])
                        var latest = verRows && verRows.length ? verRows[0] : null
                        var verStatus = latest && latest.status ? String(latest.status) : 'Not submitted'
                        if (recViewVerificationStatus) recViewVerificationStatus.textContent = verStatus
                        if (recViewPatientType) recViewPatientType.textContent = latest && latest.type ? String(latest.type) : '-'
                        var isVerified = verStatus.toLowerCase() === 'verified' || verStatus.toLowerCase() === 'approved'
                        if (recViewVerificationId) {
                            if (isVerified && latest && latest.document_url) {
                                var docUrl = String(latest.document_url)
                                recViewVerificationId.innerHTML = '<a href="#" data-document-url="' + docUrl.replace(/"/g, '&quot;') + '" class="text-green-700 underline hover:text-green-800">View ID</a>'
                            } else {
                                recViewVerificationId.textContent = isVerified ? '-' : '-'
                            }
                        }
                    }

                    var dependentsRes = results[4]
                    recCachedDependentRows = (!dependentsRes || !dependentsRes.ok || !dependentsRes.data)
                        ? []
                        : (Array.isArray(dependentsRes.data) ? dependentsRes.data : (Array.isArray(dependentsRes.data.data) ? dependentsRes.data.data : []))

                    if (recCurrentViewTab && recCurrentViewTab !== 'profile' && recCurrentViewTab !== 'verification') {
                        recSetViewTab(recCurrentViewTab)
                    }
                })
                .catch(function () {
                    if (String(patientId || '') !== String(recCurrentPatientId || '')) return
                    recCachedMedBgRows = []
                    recCachedVisitRows = []
                    recCachedVitalRows = []
                    recCachedDependentRows = []
                })
        }

        function recLoadAndShowTab(tabKey, patientId) {
            if (!recTabDrawerBody) return
            recCurrentPanelTab = tabKey
            recOpenTabDrawer()
            if (tabKey === 'background') { recSetText(recTabDrawerTitle, 'Medical background'); recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading…</div>'; recLoadMedicalBackground(patientId) }
            else if (tabKey === 'visits') { recSetText(recTabDrawerTitle, 'Visit history'); recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading…</div>'; recLoadVisitHistory(patientId) }
            else if (tabKey === 'vitals') { recSetText(recTabDrawerTitle, 'Vitals history'); recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading…</div>'; recLoadVitalsHistory(patientId) }
            else if (tabKey === 'dependents') { recSetText(recTabDrawerTitle, 'Dependents'); recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading…</div>'; recLoadDependents(patientId) }
        }

        function recLoadMedicalBackground(patientId) {
            var url = "{{ url('/api/patients') }}/" + encodeURIComponent(patientId) + '/medical-background'
            apiFetch(url, { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) {
                    var rows = r.ok && r.data && Array.isArray(r.data.records) ? r.data.records : []
                    recCachedMedBgRows = rows
                    if (recCurrentPanelTab === 'background') recRenderMedBg(rows)
                })
                .catch(function () { recCachedMedBgRows = []; if (recCurrentPanelTab === 'background') recRenderMedBg([]) })
        }

        function recRenderMedBg(rows) {
            if (!recTabDrawerBody) return
            if (!rows || !rows.length) { recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No medical background records.</div>'; return }
            var html = '<div class="space-y-2">'
            rows.forEach(function (r) {
                var type = String(r.type || '').toLowerCase()
                var badge = type === 'allergy_food' ? 'bg-amber-100 text-amber-800' : (type === 'allergy_drug' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800')
                html += '<div class="rounded-xl border border-slate-200 p-3">' +
                    '<div class="flex items-start justify-between"><div><span class="inline-flex px-2 py-0.5 rounded-full text-[0.68rem] font-semibold ' + badge + '">' + recEscHtml(recCategoryLabel(r.type)) + '</span>' +
                    '<span class="ml-2 text-[0.78rem] font-semibold text-slate-900">' + recEscHtml(r.name || '-') + '</span></div>' +
                    '<span class="text-[0.7rem] text-slate-400">' + recEscHtml(recFormatRecordedAt(r.created_at)) + '</span></div>' +
                    '<div class="mt-1 text-[0.74rem] text-slate-600">' + recEscHtml(r.description || '-') + '</div>' +
                '</div>'
            })
            html += '</div>'
            recTabDrawerBody.innerHTML = html
        }

        function recLoadVisitHistory(patientId) {
            var url = "{{ url('/api/patients') }}/" + encodeURIComponent(patientId) + '/visits'
            apiFetch(url, { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) {
                    var rows = r.ok && r.data && Array.isArray(r.data.data) ? r.data.data : (r.ok && Array.isArray(r.data) ? r.data : [])
                    recCachedVisitRows = rows
                    if (recCurrentPanelTab === 'visits') recRenderVisits(rows)
                })
                .catch(function () { recCachedVisitRows = []; if (recCurrentPanelTab === 'visits') recRenderVisits([]) })
        }

        function recRenderVisits(rows) {
            if (!recTabDrawerBody) return
            if (!rows || !rows.length) { recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No visit history.</div>'; return }
            var html = '<div class="overflow-x-auto"><table class="min-w-full text-left text-xs text-slate-600"><thead><tr class="border-b border-slate-300 text-[0.68rem] uppercase tracking-widest text-slate-400"><th class="py-2 pr-3 font-semibold">Date</th><th class="py-2 pr-3 font-semibold">Doctor</th><th class="py-2 pr-3 font-semibold">Diagnosis</th><th class="py-2 pr-3 font-semibold">Status</th></tr></thead><tbody>'
            rows.forEach(function (v) {
                var doctorName = v.doctor ? recFullName(v.doctor, '-') : '-'
                var diagnosis = v.diagnosis || '-'
                var status = String(v.status || 'pending').charAt(0).toUpperCase() + String(v.status || 'pending').slice(1)
                html += '<tr class="border-b border-slate-300"><td class="py-2 pr-3">' + recEscHtml(recFormatRecordedAt(v.appointment_date || v.created_at)) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(doctorName) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(diagnosis) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(status) + '</td></tr>'
            })
            html += '</tbody></table></div>'
            recTabDrawerBody.innerHTML = html
        }

        function recLoadVitalsHistory(patientId) {
            var url = "{{ url('/api/patients') }}/" + encodeURIComponent(patientId) + '/vitals'
            apiFetch(url, { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) {
                    var rows = r.ok && r.data && Array.isArray(r.data.data) ? r.data.data : (r.ok && Array.isArray(r.data) ? r.data : [])
                    recCachedVitalRows = rows
                    if (recCurrentPanelTab === 'vitals') recRenderVitals(rows)
                })
                .catch(function () { recCachedVitalRows = []; if (recCurrentPanelTab === 'vitals') recRenderVitals([]) })
        }

        function recRenderVitals(rows) {
            if (!recTabDrawerBody) return
            if (!rows || !rows.length) { recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">No vitals history.</div>'; return }
            var html = '<div class="overflow-x-auto"><table class="min-w-full text-left text-xs text-slate-600"><thead><tr class="border-b border-slate-300 text-[0.68rem] uppercase tracking-widest text-slate-400"><th class="py-2 pr-3 font-semibold">Date</th><th class="py-2 pr-3 font-semibold">BP</th><th class="py-2 pr-3 font-semibold">HR</th><th class="py-2 pr-3 font-semibold">RR</th><th class="py-2 pr-3 font-semibold">Temp</th><th class="py-2 pr-3 font-semibold">O2 Sat</th></tr></thead><tbody>'
            rows.forEach(function (v) {
                html += '<tr class="border-b border-slate-300"><td class="py-2 pr-3">' + recEscHtml(recFormatRecordedAt(v.recorded_at || v.created_at)) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(recDisplayValue(v.blood_pressure)) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(recFormatNumeric(v.heart_rate, 0)) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(recFormatNumeric(v.respiratory_rate, 0)) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(recFormatNumeric(v.temperature, 1)) + '</td>' +
                    '<td class="py-2 pr-3">' + recEscHtml(recFormatNumeric(v.oxygen_saturation, 0)) + '</td></tr>'
            })
            html += '</tbody></table></div>'
            recTabDrawerBody.innerHTML = html
        }

        function recLoadDependents(patientId) {
            var url = "{{ url('/api/users') }}/" + encodeURIComponent(patientId) + '/dependents'
            apiFetch(url, { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) {
                    var rows = r.ok && r.data && Array.isArray(r.data.data) ? r.data.data : (r.ok && Array.isArray(r.data) ? r.data : [])
                    recCachedDependentRows = rows
                    if (recCurrentPanelTab === 'dependents') recRenderDependents(rows)
                })
                .catch(function () { recCachedDependentRows = []; if (recCurrentPanelTab === 'dependents') recRenderDependents([]) })
        }

        function recRenderDependents(rows) {
            if (!recTabDrawerBody) return
            if (!rows || !rows.length) { recTabDrawerBody.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">No dependents found for this patient.</div></div>'; return }
            var html = '<div class="space-y-3">'
            rows.forEach(function (dep) {
                var name = recFullName(dep, '-')
                html += '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">' +
                    '<div class="flex items-center justify-between gap-3">' +
                        '<div class="min-w-0 flex-1">' +
                            '<div class="text-[0.82rem] font-semibold text-slate-900">' + recEscHtml(name) + '</div>' +
                            '<div class="mt-1 flex items-center gap-3 text-[0.72rem] text-slate-500">' +
                                '<span>' + recEscHtml(recDisplayValue(dep.birthdate)) + '</span>' +
                                '<span class="text-slate-300">|</span>' +
                                '<span>' + recEscHtml(recSexLabel(dep.sex)) + '</span>' +
                                '<span class="text-slate-300">|</span>' +
                                '<span>' + recEscHtml(recDisplayValue(dep.relationship || dep.dependent_relationship)) + '</span>' +
                            '</div>' +
                        '</div>' +
                        '<button type="button" class="reception-pr-view-dep-btn px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-green-600 hover:bg-green-50 hover:border-green-200 whitespace-nowrap" data-dep-id="' + dep.user_id + '">View</button>' +
                    '</div>' +
                '</div>'
            })
            html += '</div>'
            recTabDrawerBody.innerHTML = html
            recBindDepViewButtons()
        }

        function recBindDepViewButtons() {
            if (!recTabDrawerBody) return
            var btns = recTabDrawerBody.querySelectorAll('.reception-pr-view-dep-btn')
            btns.forEach(function (b) {
                b.addEventListener('click', function (e) { e.stopPropagation(); var did = b.getAttribute('data-dep-id'); if (did) recShowDependentRecords(did) })
            })
        }

        function recShowDependentRecords(depId) {
            recActiveDependentRecord = recCachedDependentRows ? recCachedDependentRows.find(function (d) { return String(d.user_id) === String(depId) }) : null
            if (!recActiveDependentRecord) return
            recActiveDependentTab = 'background'
            recActiveDependentMedBgRows = null; recActiveDependentVisitRows = null; recActiveDependentVitalRows = null; recActiveDependentVerification = null
            recOpenTabDrawer()
            recSetText(recTabDrawerTitle, recFullName(recActiveDependentRecord, 'Dependent') + ' - Background')
            recTabDrawerBody.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Loading…</div>'
            var url = "{{ url('/api/patients') }}/" + encodeURIComponent(depId) + '/medical-background'
            apiFetch(url, { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                .then(function (r) { recActiveDependentMedBgRows = r.ok && r.data && Array.isArray(r.data.records) ? r.data.records : []; if (recActiveDependentTab === 'background') recRenderMedBg(recActiveDependentMedBgRows) })
                .catch(function () { recActiveDependentMedBgRows = []; if (recActiveDependentTab === 'background') recRenderMedBg([]) })
        }

        function recOpenEditModal(patientId) {
            if (!recPatientEditOverlay) return
            var patient = recPatientsRows.find(function (p) { return String(p.user_id) === String(patientId) })
            if (!patient) return
            recEditingPatientId = patientId
            recSetText(recPatientEditError, '')
            recPatientEditError.classList.add('hidden')
            recSetText(recPatientEditSubtitle, 'Updating: ' + recFullName(patient, ''))
            if (recPatientEditFirstname) recPatientEditFirstname.value = patient.firstname || ''
            if (recPatientEditMiddlename) recPatientEditMiddlename.value = patient.middlename || ''
            if (recPatientEditLastname) recPatientEditLastname.value = patient.lastname || ''
            if (recPatientEditSexMale) recPatientEditSexMale.checked = String(patient.sex || '').toLowerCase() === 'male'
            if (recPatientEditSexFemale) recPatientEditSexFemale.checked = String(patient.sex || '').toLowerCase() === 'female'
            if (recPatientEditBirthdate) recPatientEditBirthdate.value = patient.birthdate || ''
            if (recPatientEditCivilStatus) recPatientEditCivilStatus.value = patient.civil_status || ''
            if (recPatientEditNationalitySelect) {
                var nat = String(patient.nationality || '')
                if (['Filipino', '', 'None'].indexOf(nat) === -1) { recPatientEditNationalitySelect.value = '__others__'; if (recPatientEditNationality) { recPatientEditNationality.value = nat; recPatientEditNationality.classList.remove('hidden', 'w-0'); recPatientEditNationality.classList.add('w-full'); recPatientEditNationalitySelect.classList.add('hidden', 'w-0') } }
                else { recPatientEditNationalitySelect.value = nat || ''; if (recPatientEditNationality) { recPatientEditNationality.classList.add('hidden', 'w-0'); recPatientEditNationalitySelect.classList.remove('hidden', 'w-0') } }
            }
            if (recPatientEditAddress) recPatientEditAddress.value = patient.address || ''
            if (recPatientEditBarangay) recPatientEditBarangay.value = patient.barangay_id ? String(patient.barangay_id) : ''
            recSetEditFromOpol(!!(patient && (patient.from_opol === true || patient.from_opol === 1 || String(patient.from_opol) === '1')))
            if (recPatientEditContact) recPatientEditContact.value = recFormatPhone(patient.contact_number)
            if (recPatientEditPhilhealth) recPatientEditPhilhealth.value = patient.philhealth_number || ''
            if (recPatientEditOccupation) recPatientEditOccupation.value = patient.occupation || ''
            if (recPatientEditEmergencyContact) recPatientEditEmergencyContact.value = patient.emergency_contact || ''
            if (recPatientEditEmergencyContactNumber) recPatientEditEmergencyContactNumber.value = recFormatPhone(patient.emergency_contact_number)
            recUpdatePatientProfilePreview(patient.profile_photo_url || '')
            recPatientEditOverlay.classList.add('flex'); recPatientEditOverlay.classList.remove('hidden')
        }

        function recCloseEditModal() {
            if (recPatientEditOverlay) { recPatientEditOverlay.classList.add('hidden'); recPatientEditOverlay.classList.remove('flex') }
            recEditingPatientId = null
        }

        function recSetEditFromOpol(value) {
            if (!recPatientEditFromOpolYes || !recPatientEditFromOpolNo) return
            var active = ['border-green-600', 'bg-green-50', 'ring-1', 'ring-green-200']
            var idle = ['border-slate-200', 'bg-white', 'hover:bg-slate-50']
            ;[recPatientEditFromOpolYes, recPatientEditFromOpolNo].forEach(function (b, i) {
                var on = (i === 0 && value) || (i === 1 && !value)
                active.forEach(function (c) { b.classList.toggle(c, on) })
                idle.forEach(function (c) { b.classList.toggle(c, !on) })
                b.setAttribute('aria-pressed', on ? 'true' : 'false')
            })
        }

        function recShowEditConfirm(message, okLabel) {
            return new Promise(function (resolve) {
                recPatientEditConfirmResolver = resolve
                if (recPatientEditConfirmMessage) recPatientEditConfirmMessage.textContent = message || 'Are you sure?'
                if (recPatientEditConfirmOk) recPatientEditConfirmOk.textContent = okLabel || 'Confirm'
                if (recPatientEditConfirmOverlay) { recPatientEditConfirmOverlay.classList.add('flex'); recPatientEditConfirmOverlay.classList.remove('hidden') }
            })
        }

        function recCloseEditConfirm() {
            if (recPatientEditConfirmOverlay) { recPatientEditConfirmOverlay.classList.add('hidden'); recPatientEditConfirmOverlay.classList.remove('flex') }
            if (recPatientEditConfirmOk) recPatientEditConfirmOk.textContent = 'Confirm'
            if (recPatientEditConfirmResolver) { recPatientEditConfirmResolver(false); recPatientEditConfirmResolver = null }
        }

        function recResolveEditConfirm(value) {
            if (recPatientEditConfirmOverlay) { recPatientEditConfirmOverlay.classList.add('hidden'); recPatientEditConfirmOverlay.classList.remove('flex') }
            if (recPatientEditConfirmOk) recPatientEditConfirmOk.textContent = 'Confirm'
            if (recPatientEditConfirmResolver) { recPatientEditConfirmResolver(value); recPatientEditConfirmResolver = null }
        }

        function recBuildTableHtml(headers, rowsHtml, emptyMessage, loadingMessage) {
            var headerHtml = headers.map(function (header) {
                return '<th class="py-2 pr-4 font-semibold">' + recEscHtml(header) + '</th>'
            }).join('')
            var bodyHtml = rowsHtml
            if (!bodyHtml) {
                var message = loadingMessage || emptyMessage
                bodyHtml = '<tr><td colspan="' + headers.length + '" class="py-4 text-center text-[0.78rem] text-slate-400">' + recEscHtml(message) + '</td></tr>'
            }
            return '<div class="overflow-x-auto"><table class="min-w-full text-left text-xs text-slate-600"><thead><tr class="border-b border-slate-300 text-[0.68rem] uppercase tracking-widest text-slate-400">' + headerHtml + '</tr></thead><tbody>' + bodyHtml + '</tbody></table></div>'
        }

        function recRenderViewTabContent(tabKey) {
            var container = recViewTabContents[tabKey]
            if (!container) return
            if (tabKey === 'background') {
                var headers = ['Category', 'Name', 'Diagnosis Date', 'Procedure Date', 'Notes', '']
                if (recCachedMedBgRows == null) {
                    container.innerHTML = recBuildTableHtml(headers, '', 'No medical background entries found.', 'Loading medical background entries...')
                    return
                }
                var rowsHtml = ''
                recCachedMedBgRows.forEach(function (row) {
                    var rowId = row && row.medical_background_id ? String(row.medical_background_id) : ''
                    var rawDate = row && row.diagnosis_date ? String(row.diagnosis_date) : ''
                    var diagnosisDate = rawDate ? rawDate.slice(0, 10) : ''
                    var procedureDate = row && row.procedure_date ? String(row.procedure_date).slice(0, 10) : ''
                    if (recMedBgEditingId === rowId) {
                        var prefix = 'recmedbg-edit-' + rowId
                        var catOpts = recBuildCategoryOptions(row.category)
                        var dtPicker = '<input type="date" value="' + recEscHtml(diagnosisDate) + '" class="' + prefix + '-date w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                        var procPicker = '<input type="date" value="' + recEscHtml(procedureDate) + '" class="' + prefix + '-proc w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                        var notesInput = '<input type="text" value="' + recEscHtml(row && row.notes ? String(row.notes) : '') + '" class="' + prefix + '-notes w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="Notes">'
                        rowsHtml += '<tr class="border-b border-amber-200 bg-amber-50/40">' +
                            '<td class="py-2 pr-4"><select class="' + prefix + '-cat w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' + catOpts + '</select></td>' +
                            '<td class="py-2 pr-4"><input type="text" value="' + recEscHtml(row && row.name ? String(row.name) : '') + '" class="' + prefix + '-name w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400"></td>' +
                            '<td class="py-2 pr-4">' + dtPicker + '</td>' +
                            '<td class="py-2 pr-4">' + procPicker + '</td>' +
                            '<td class="py-2 pr-4">' + notesInput + '</td>' +
                            '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                                '<button type="button" class="recmedbg-edit-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-medbg-id="' + recEscHtml(rowId) + '">Save</button>' +
                                '<button type="button" class="recmedbg-edit-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-medbg-id="' + recEscHtml(rowId) + '">Cancel</button>' +
                            '</td>' +
                        '</tr>'
                    } else {
                        rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + recEscHtml(recCategoryLabel(row.category)) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + recEscHtml(row && row.name ? String(row.name) : '-') + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (diagnosisDate ? recEscHtml(diagnosisDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (procedureDate ? recEscHtml(procedureDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (row && row.notes ? recEscHtml(String(row.notes)) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-right"><button type="button" class="recmedbg-edit-btn text-[0.65rem] font-semibold text-green-600 hover:text-green-700 underline" data-medbg-id="' + recEscHtml(rowId) + '">Edit</button></td>' +
                        '</tr>'
                    }
                })
                var headerHtml = '<div class="flex items-center justify-between mb-3">' +
                    '<div class="text-[0.72rem] font-semibold text-slate-700">Medical Background</div>' +
                    '<button type="button" class="recmedbg-add-btn text-[0.7rem] font-semibold text-green-700 hover:text-green-800 underline">+ Add entry</button>' +
                '</div>'
                container.innerHTML = headerHtml + recBuildTableHtml(headers, rowsHtml, 'No medical background entries found.')
            } else if (tabKey === 'visits') {
                var headers = ['Doctor', 'Visit date', 'Fees', 'Status', 'Action']
                if (recCachedVisitRows == null) {
                    container.innerHTML = recBuildTableHtml(headers, '', 'No visits found.', 'Loading visit history...')
                    return
                }
                var visitFilterBar = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
                    '<div class="text-[0.72rem] font-semibold text-slate-700 mr-1">Visit History</div>' +
                    '<div class="flex-1"></div>' +
                    '<input type="date" value="' + recEscHtml(recVisitFilterFrom) + '" class="rec-visit-filter-from rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="From date">' +
                    '<span class="text-[0.7rem] text-slate-400">to</span>' +
                    '<input type="date" value="' + recEscHtml(recVisitFilterTo) + '" class="rec-visit-filter-to rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="To date">' +
                    '<button type="button" class="rec-visit-filter-clear text-[0.7rem] font-semibold text-green-700 hover:text-green-800 underline">Clear</button>' +
                '</div>'
                var filteredVisits = (recVisitFilterFrom || recVisitFilterTo)
                    ? recCachedVisitRows.filter(function (visit) {
                        var raw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime).slice(0, 10) : ''
                        if (!raw) return true
                        if (recVisitFilterFrom && raw < recVisitFilterFrom) return false
                        if (recVisitFilterTo && raw > recVisitFilterTo) return false
                        return true
                    })
                    : recCachedVisitRows
                var rowsHtml = ''
                filteredVisits.forEach(function (visit) {
                    var appointment = visit && visit.appointment ? visit.appointment : null
                    var doctor = appointment && appointment.doctor ? appointment.doctor : null
                    var dateRaw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime) : ''
                    var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
                    var apptStatus = (appointment && appointment.status) ? String(appointment.status) : ''
                    var statusColors = { pending:'bg-amber-50 text-amber-700 border-amber-200', confirmed:'border-orange-200 bg-orange-50 text-orange-700', completed:'border-green-200 bg-green-50 text-green-700', cancelled:'bg-red-50 text-red-700 border-red-200', no_show:'bg-slate-100 text-slate-600 border-slate-200', awaiting_payment:'border-purple-200 bg-purple-50 text-purple-700', waiting:'bg-amber-50 text-amber-700 border-amber-100', serving:'bg-blue-50 text-blue-700 border-blue-100', done:'bg-emerald-50 text-emerald-700 border-emerald-100', skipped:'bg-orange-50 text-orange-700 border-orange-100', on_hold:'bg-purple-50 text-purple-700 border-purple-100' }
                    var statusClass = statusColors[apptStatus] || 'bg-slate-50 text-slate-600 border-line'
                    var statusLabel = apptStatus ? apptStatus.charAt(0).toUpperCase() + apptStatus.slice(1).replace(/_/g, ' ') : '-'
                    rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + recEscHtml(recFullName(doctor, 'Doctor')) + '</td>' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + recEscHtml(dateText) + '</td>' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + recEscHtml(recFormatCurrency(visit && visit.amount != null ? visit.amount : '')) + '</td>' +
                        '<td class="py-2 pr-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-medium border ' + statusClass + '">' + recEscHtml(statusLabel) + '</span></td>' +
                        '<td class="py-2 pr-4"><button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-300 rec-visit-detail-btn" data-visit=\'' + recEscHtml(JSON.stringify(visit).replace(/'/g, '&#39;')) + '\'>Details</button></td>' +
                    '</tr>'
                })
                container.innerHTML = visitFilterBar + recBuildTableHtml(headers, rowsHtml, 'No visits found.')
                var vFrom = container.querySelector('.rec-visit-filter-from')
                var vTo = container.querySelector('.rec-visit-filter-to')
                var vClear = container.querySelector('.rec-visit-filter-clear')
                if (vFrom) vFrom.addEventListener('change', function () { recVisitFilterFrom = vFrom.value; recSetViewTab('visits') })
                if (vTo) vTo.addEventListener('change', function () { recVisitFilterTo = vTo.value; recSetViewTab('visits') })
                if (vClear) vClear.addEventListener('click', function () { recVisitFilterFrom = ''; recVisitFilterTo = ''; recSetViewTab('visits') })
            } else if (tabKey === 'vitals') {
                var headers = ['Recorded', 'Height (cm)', 'Weight (kg)', 'BP', 'Temp', 'Pulse', '']
                if (recCachedVitalRows == null) {
                    container.innerHTML = recBuildTableHtml(headers, '', 'No vitals found.', 'Loading vitals history...')
                    return
                }
                var rowsHtml = ''
                recCachedVitalRows.forEach(function (vital) {
                    var vitalId = vital && vital.vital_id ? String(vital.vital_id) : ''
                    var recorded = recFormatRecordedAt(vital && vital.recorded_at ? vital.recorded_at : (vital && vital.appointment_datetime ? vital.appointment_datetime : ''))
                    var height = vital && vital.height_cm != null ? recFormatNumeric(vital.height_cm, 1) : '-'
                    var weight = vital && vital.weight_kg != null ? recFormatNumeric(vital.weight_kg, 1) : '-'
                    var bp = vital && vital.blood_pressure ? String(vital.blood_pressure) : '-'
                    var temp = vital && vital.temperature != null ? recFormatNumeric(vital.temperature, 1) : '-'
                    var pulse = vital && vital.pulse_rate != null ? String(vital.pulse_rate) : '-'
                    if (recVitalEditingId === vitalId) {
                        var vprefix = 'recvital-edit-' + vitalId
                        var inputCls = vprefix + '-in w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400'
                        rowsHtml += '<tr class="border-b border-amber-200 bg-amber-50/40">' +
                            '<td class="py-2 pr-4 text-[0.72rem] text-slate-500 whitespace-nowrap">' + recEscHtml(recorded) + '</td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" value="' + recEscHtml(vital && vital.height_cm != null ? vital.height_cm : '') + '" class="' + vprefix + '-height ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" value="' + recEscHtml(vital && vital.weight_kg != null ? vital.weight_kg : '') + '" class="' + vprefix + '-weight ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="text" maxlength="20" value="' + recEscHtml(vital && vital.blood_pressure ? vital.blood_pressure : '') + '" placeholder="120/80" class="' + vprefix + '-bp ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="0.1" value="' + recEscHtml(vital && vital.temperature != null ? vital.temperature : '') + '" class="' + vprefix + '-temp ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="1" value="' + recEscHtml(vital && vital.pulse_rate != null ? vital.pulse_rate : '') + '" class="' + vprefix + '-pulse ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                                '<button type="button" class="recvital-edit-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-vital-id="' + recEscHtml(vitalId) + '">Save</button>' +
                                '<button type="button" class="recvital-edit-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-vital-id="' + recEscHtml(vitalId) + '">Cancel</button>' +
                            '</td>' +
                        '</tr>'
                    } else {
                        rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-700 whitespace-nowrap">' + recEscHtml(recorded) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + recEscHtml(height) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + recEscHtml(weight) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + recEscHtml(bp) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + recEscHtml(temp) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + recEscHtml(pulse) + '</td>' +
                            '<td class="py-2 pr-4 text-right"><button type="button" class="recvital-edit-btn text-[0.65rem] font-semibold text-green-600 hover:text-green-700 underline" data-vital-id="' + recEscHtml(vitalId) + '">Edit</button></td>' +
                        '</tr>'
                    }
                })
                var headerHtml = '<div class="flex items-center justify-between mb-3">' +
                    '<div class="text-[0.72rem] font-semibold text-slate-700">Vitals History</div>' +
                    '<button type="button" class="recvital-add-btn text-[0.7rem] font-semibold text-green-700 hover:text-green-800 underline">+ Add vitals</button>' +
                '</div>'
                container.innerHTML = headerHtml + recBuildTableHtml(headers, rowsHtml, 'No vitals found.')
            } else if (tabKey === 'dependents') {
                var patient = recCurrentPatientId ? recFindPatientById(recCurrentPatientId) : null
                var isDependent = patient && patient.is_dependent
                var depBtn = document.getElementById('receptionPrViewTabDependentsBtn')
                if (depBtn) depBtn.textContent = isDependent ? 'Parent/Guardian' : 'Dependents'

                if (window._recShowingDependentProfile) {
                    renderRecDependentProfileInline(container)
                    return
                }

                if (isDependent) {
                    var parentId = patient.parent_user_id
                    if (!parentId) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">No parent/guardian linked to this account.</div></div>'
                        return
                    }
                    if (!recCachedParentData) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">Loading parent information...</div></div>'
                        fetchRecParentData(parentId)
                        return
                    }
                    renderRecParentOrDependentCards(container, [recCachedParentData], 'parent')
                } else {
                    if (recCachedDependentRows == null) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">Loading dependents...</div></div>'
                        return
                    }
                    if (!recCachedDependentRows.length) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">No dependents found for this patient.</div></div>'
                        return
                    }
                    renderRecParentOrDependentCards(container, recCachedDependentRows, 'dependent')
                }
            }
        }

        function recVitalsHasUnsavedChanges() {
            if (!recVitalsContainer) return false

            var newRows = recVitalsContainer.querySelectorAll('tr[data-new-row]')
            for (var i = 0; i < newRows.length; i++) {
                var inputs = newRows[i].querySelectorAll('input')
                for (var j = 0; j < inputs.length; j++) {
                    if (String(inputs[j].value || '').trim() !== '') return true
                }
            }

            if (!recVitalEditingId) return false
            var original = (recCachedVitalRows || []).find(function (vital) {
                return vital && String(vital.vital_id) === String(recVitalEditingId)
            })
            if (!original) return false

            var prefix = 'recvital-edit-' + recVitalEditingId
            var fields = [
                ['height', 'height_cm'],
                ['weight', 'weight_kg'],
                ['bp', 'blood_pressure'],
                ['temp', 'temperature'],
                ['pulse', 'pulse_rate'],
            ]
            return fields.some(function (field) {
                var input = recVitalsContainer.querySelector('.' + prefix + '-' + field[0])
                var current = input ? String(input.value || '').trim() : ''
                var saved = original[field[1]] == null ? '' : String(original[field[1]]).trim()
                return current !== saved
            })
        }

        function recCanDiscardVitals(onConfirmed) {
            if (recVitalsContainer && recVitalsContainer.querySelector('.recvital-new-save:disabled, .recvital-edit-save:disabled')) {
                if (typeof showToast === 'function') showToast('Please wait for the vitals save to finish.', 'info')
                return
            }
            if (!recVitalsHasUnsavedChanges()) {
                onConfirmed()
                return
            }
            if (!confirmOverlay || !confirmMessage || !confirmOk || !confirmCancel) {
                if (typeof showToast === 'function') showToast('Unable to open the discard confirmation. Your vitals were kept.', 'error')
                return
            }
            confirmAction(
                'Discard unsaved vitals?',
                '<p class="text-[0.8rem] text-slate-600">You have unsaved changes to these vitals. Do you want to discard your input?</p>',
                { subtitle: 'You can keep editing or discard these measurements.', okLabel: 'Discard changes' }
            )
                .then(function (confirmed) {
                    if (confirmed) onConfirmed()
                })
        }

        function recDiscardVitalsDraft() {
            recVitalEditingId = null
            if (!recVitalsContainer) return
            recVitalsContainer.querySelectorAll('tr[data-new-row]').forEach(function (row) { row.remove() })
        }

        function recSetViewTab(tabKey, bypassVitalsGuard) {
            if (!tabKey || !recCurrentPatientId) return
            if (!bypassVitalsGuard && recCurrentViewTab === 'vitals' && (tabKey !== 'vitals' || recVitalsHasUnsavedChanges())) {
                recCanDiscardVitals(function () {
                    recDiscardVitalsDraft()
                    recSetViewTab(tabKey, true)
                })
                return
            }
            recCurrentViewTab = tabKey
            recSetViewTabActive(tabKey)
            Object.keys(recViewTabContents).forEach(function (key) {
                if (recViewTabContents[key]) {
                    recViewTabContents[key].classList.toggle('hidden', key !== tabKey)
                }
            })
            recRenderViewTabContent(tabKey)
        }

        function recApplyViewScope(initialTab) {
            var vitalsOnly = initialTab === 'vitals'
            if (recViewTabsBar) recViewTabsBar.classList.toggle('hidden', vitalsOnly)
            recSetText(recViewTitle, vitalsOnly ? 'Vitals History' : 'Patient Details')
            recSetText(recViewSubtitle, vitalsOnly ? 'Vitals recorded for the selected patient.' : 'View patient profile information.')
        }

        function recOpenViewModal(initialTab) {
            recMedBgEditingId = null
            recVitalEditingId = null
            if (recViewOverlay) {
                recViewOverlay.classList.remove('hidden')
                recViewOverlay.classList.add('flex')
            }
            recApplyViewScope(initialTab)
            recSetViewTab(initialTab || 'profile')
        }

        function recCloseViewModal(force) {
            if (force !== true) {
                recCanDiscardVitals(function () { recCloseViewModal(true) })
                return false
            }
            recDiscardVitalsDraft()
            recCurrentPatientId = null
            recMedBgEditingId = null
            recVitalEditingId = null
            recCachedMedBgRows = null
            recCachedVisitRows = null
            recCachedVitalRows = null
            recCachedDependentRows = null
            recCachedParentData = null
            recVisitFilterFrom = ''
            recVisitFilterTo = ''
            window._recShowingDependentProfile = false
            window._recDependentProfileId = null
            var depBtn = document.getElementById('receptionPrViewTabDependentsBtn')
            if (depBtn) depBtn.textContent = 'Dependents'
            recViewEditModeToggle(false)
            if (recViewOverlay) {
                recViewOverlay.classList.add('hidden')
                recViewOverlay.classList.remove('flex')
            }
            return true
        }

        function recPopulateViewEditForm(patient) {
            if (!patient) return
            var ev = function (input) { return (input != null && input !== '') ? String(input) : '' }
            var editLastname = document.getElementById('receptionPrViewEditLastname')
            var editFirstname = document.getElementById('receptionPrViewEditFirstname')
            var editMiddlename = document.getElementById('receptionPrViewEditMiddlename')
            var editBirthdate = document.getElementById('receptionPrViewEditBirthdate')
            var editCivilStatus = document.getElementById('receptionPrViewEditCivilStatus')
            var editNationalitySelect = document.getElementById('receptionPrViewEditNationalitySelect')
            var editNationality = document.getElementById('receptionPrViewEditNationality')
            var editOccupation = document.getElementById('receptionPrViewEditOccupation')
            var editAddress = document.getElementById('receptionPrViewEditAddress')
            var barangay = document.getElementById('receptionPrViewEditBarangay')
            var editPhilhealth = document.getElementById('receptionPrViewEditPhilhealth')
            var editEmergencyContact = document.getElementById('receptionPrViewEditEmergencyContact')
            var editEmergencyContactNumber = document.getElementById('receptionPrViewEditEmergencyContactNumber')
            var editContact = document.getElementById('receptionPrViewEditContact')
            var editEmail = document.getElementById('receptionPrViewEditEmail')
            var editProfilePreview = document.getElementById('receptionPrViewEditProfilePreview')
            var editProfileUpload = document.getElementById('receptionPrViewEditProfileUpload')

            if (editLastname) editLastname.value = ev(patient && patient.lastname)
            if (editFirstname) editFirstname.value = ev(patient && patient.firstname)
            if (editMiddlename) editMiddlename.value = ev(patient && patient.middlename)
            if (editBirthdate) editBirthdate.value = patient && patient.birthdate ? String(patient.birthdate).substring(0, 10) : ''
            if (editCivilStatus) editCivilStatus.value = patient && patient.civil_status ? String(patient.civil_status) : ''
            var sexRadios = document.querySelectorAll('input[name="receptionPrViewEditSex"]')
            var patientSex = patient && patient.sex ? String(patient.sex) : ''
            sexRadios.forEach(function (r) { r.checked = r.value === patientSex })

            var natl = patient && patient.nationality ? String(patient.nationality) : ''
            if (editNationalitySelect && editNationality) {
                var isOther = natl && natl !== 'Filipino'
                editNationalitySelect.value = isOther ? '__others__' : (natl || '')
                if (isOther) {
                    editNationalitySelect.className = 'w-[30%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    editNationality.className = 'w-[70%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    editNationality.classList.remove('hidden')
                    editNationality.value = natl
                } else {
                    editNationalitySelect.className = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    editNationality.classList.add('hidden')
                    editNationality.value = ''
                }
            }
            if (editOccupation) editOccupation.value = ev(patient && patient.occupation)
            if (editAddress) editAddress.value = patient && patient.address ? String(patient.address) : ''
            recSetBarangayValue('receptionPrViewEditBarangay', patient && patient.barangay_id ? String(patient.barangay_id) : '')
            if (editPhilhealth) editPhilhealth.value = patient && patient.philhealth_number ? String(patient.philhealth_number) : ''
            if (editEmergencyContact) editEmergencyContact.value = ev(patient && patient.emergency_contact)
            if (editEmergencyContactNumber) editEmergencyContactNumber.value = ev(patient && patient.emergency_contact_number)
            if (editContact) editContact.value = patient && patient.contact_number ? String(patient.contact_number) : ''
            if (editEmail) editEmail.value = ev(patient && patient.email)
            recSyncPortalEditState(patient)

            var profileImg = patient && patient.prof_path_url ? String(patient.prof_path_url) : ''
            if (editProfilePreview) {
                editProfilePreview.innerHTML = profileImg
                    ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                    : '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
            }

            if (editProfileUpload) {
                editProfileUpload.value = ''
                editProfileUpload.onchange = function () {
                    var file = this.files && this.files[0]
                    if (!file) return
                    var reader = new FileReader()
                    reader.onload = function (e) {
                        if (editProfilePreview) {
                            editProfilePreview.innerHTML = '<img src="' + e.target.result + '" alt="" class="w-full h-full object-cover">'
                        }
                    }
                    reader.readAsDataURL(file)
                }
            }
        }

        function recViewEditModeToggle(showEdit) {
            var display = document.getElementById('receptionPrViewProfileDisplay')
            var edit = document.getElementById('receptionPrViewProfileEdit')
            var editBtn = document.getElementById('receptionPrViewEditBtn')
            if (display) display.classList.toggle('hidden', showEdit)
            if (edit) edit.classList.toggle('hidden', !showEdit)
            if (editBtn) {
                if (showEdit) {
                    editBtn.innerHTML = 'Cancel'
                    editBtn.classList.add('text-slate-500', 'hover:text-slate-700')
                    editBtn.classList.remove('text-green-700', 'hover:text-green-800')
                } else {
                    editBtn.innerHTML = 'Edit Info'
                    editBtn.classList.remove('text-slate-500', 'hover:text-slate-700')
                    editBtn.classList.add('text-green-700', 'hover:text-green-800')
                }
            }
        }

        function recMatchBuildSummary(criteria) {
            var parts = []
            if (criteria.match_last_name) parts.push('Last: ' + criteria.match_last_name)
            if (criteria.match_first_name) parts.push('First: ' + criteria.match_first_name)
            if (criteria.match_middle_name) parts.push('Middle: ' + criteria.match_middle_name)
            if (criteria.match_sex) parts.push('Sex: ' + criteria.match_sex.charAt(0).toUpperCase() + criteria.match_sex.slice(1))
            if (criteria.match_birthdate) parts.push('DOB: ' + criteria.match_birthdate)
            if (criteria.match_nationality) parts.push('Nat: ' + criteria.match_nationality)
            if (criteria.match_address) parts.push('Addr: ' + criteria.match_address)
            if (criteria.match_philhealth) parts.push('PHIC: ' + criteria.match_philhealth)
            if (criteria.match_email) parts.push('Email: ' + criteria.match_email)
            if (criteria.match_contact_number) parts.push('Contact: ' + criteria.match_contact_number)
            return parts.length ? 'Matching · ' + parts.join(' · ') : 'Deep matching active'
        }

        function recMatchCollect() {
            return {
                match_last_name: (recMatchLastname && recMatchLastname.value || '').trim(),
                match_first_name: (recMatchFirstname && recMatchFirstname.value || '').trim(),
                match_middle_name: (recMatchMiddlename && recMatchMiddlename.value || '').trim(),
                match_sex: recMatchSex ? recMatchSex.value : '',
                match_birthdate: (recMatchBirthdate && recMatchBirthdate.value || '').trim(),
                match_nationality: (recMatchNationality && recMatchNationality.value || '').trim(),
                match_address: (recMatchAddress && recMatchAddress.value || '').trim(),
                match_philhealth: (recMatchPhilhealth && recMatchPhilhealth.value || '').trim(),
                match_email: (recMatchEmail && recMatchEmail.value || '').trim(),
                match_contact_number: (recMatchContactNumber && recMatchContactNumber.value || '').trim()
            }
        }

        function recMatchFill(values) {
            values = values || {}
            if (recMatchLastname) recMatchLastname.value = values.match_last_name || ''
            if (recMatchFirstname) recMatchFirstname.value = values.match_first_name || ''
            if (recMatchMiddlename) recMatchMiddlename.value = values.match_middle_name || ''
            if (recMatchSex) recMatchSex.value = values.match_sex || ''
            if (recMatchBirthdate) recMatchBirthdate.value = values.match_birthdate || ''
            if (recMatchNationality) recMatchNationality.value = values.match_nationality || ''
            if (recMatchAddress) recMatchAddress.value = values.match_address || ''
            if (recMatchPhilhealth) recMatchPhilhealth.value = values.match_philhealth || ''
            if (recMatchEmail) recMatchEmail.value = values.match_email || ''
            if (recMatchContactNumber) recMatchContactNumber.value = values.match_contact_number || ''
        }

        function recMatchClearFields() {
            recMatchFill({})
        }

        // ── Match button state (PATCH 3) ──
        function recMatchSetActive(active) {
            recMatchState.active = !!active
            if (recPatientsSearch) {
                recPatientsSearch.disabled = recMatchState.active
                recPatientsSearch.classList.toggle('opacity-60', recMatchState.active)
                recPatientsSearch.classList.toggle('cursor-not-allowed', recMatchState.active)
            }
            if (recMatchActiveBar) {
                recMatchActiveBar.classList.toggle('hidden', !recMatchState.active)
                recMatchActiveBar.classList.toggle('flex', recMatchState.active)
            }
            if (recMatchBtn) {
                ;['border-green-600', 'bg-green-600', 'text-white', 'hover:bg-green-700'].forEach(function (c) { recMatchBtn.classList.toggle(c, recMatchState.active) })
                ;['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-green-50'].forEach(function (c) { recMatchBtn.classList.toggle(c, !recMatchState.active) })
            }
        }

        function recMatchOpenModal() {
            if (recMatchModalError) recShowInlineBox(recMatchModalError, '')
            if (recMatchModal) {
                recMatchModal.classList.remove('hidden')
                recMatchModal.classList.add('flex')
            }
            if (recMatchFirstname) recMatchFirstname.focus()
        }

        function recMatchCloseModal() {
            if (recMatchModal) {
                recMatchModal.classList.add('hidden')
                recMatchModal.classList.remove('flex')
            }
        }

        function recMatchExit() {
            recMatchState.criteria = {}
            if (recMatchSummary) recMatchSummary.textContent = ''
            recMatchSetActive(false)
            recMatchClearFields()
            recCurrentPage = 1
            var q = (recPatientsSearch && recPatientsSearch.value ? String(recPatientsSearch.value).trim() : '')
            if (q) { recFilterPatients(1) } else { recLoadPatients(1) }
        }

        if (recMatchBtn) {
            recMatchBtn.addEventListener('click', function () {
                recMatchOpenModal()
            })
        }

        if (recMatchModal) {
            recMatchModal.addEventListener('click', function (e) {
                if (e.target === recMatchModal) recMatchCloseModal()
            })
        }
        if (recMatchModalClose) recMatchModalClose.addEventListener('click', recMatchCloseModal)

        if (recMatchSearchBtn) {
            recMatchSearchBtn.addEventListener('click', function () {
                var values = recMatchCollect()
                var hasAny = Object.keys(values).some(function (k) { return values[k] !== '' })
                if (!hasAny) {
                    recShowInlineBox(recMatchModalError, 'Please fill in at least one detail to search.')
                    return
                }
                var criteria = {}
                Object.keys(values).forEach(function (k) { if (values[k] !== '') criteria[k] = values[k] })
                recMatchState.criteria = criteria
                if (recMatchSummary) recMatchSummary.textContent = recMatchBuildSummary(criteria)
                recMatchSetActive(true)
                recActiveAgeFilter = 'all'
                recSetAgeFilterActiveStyles()
                recCurrentPage = 1
                recFilterPatients(1)
                recMatchCloseModal()
            })
        }

        if (recMatchClearBtn) {
            recMatchClearBtn.addEventListener('click', function () {
                recMatchClearFields()
                if (recMatchFirstname) recMatchFirstname.focus()
            })
        }

        if (recMatchEditBtn) {
            recMatchEditBtn.addEventListener('click', function () {
                recMatchFill(recMatchState.criteria || {})
                recMatchOpenModal()
            })
        }

        if (recMatchExitBtn) {
            recMatchExitBtn.addEventListener('click', recMatchExit)
        }

        if (recMatchPhilhealth) {
            recMatchPhilhealth.addEventListener('input', function () {
                var raw = this.value.replace(/[^\d]/g, '')
                if (raw.length > 12) raw = raw.slice(0, 12)
                var s = raw
                if (s.length >= 2 && s.length <= 4) s = s.slice(0, 2) + '-' + s.slice(2)
                else if (s.length > 4 && s.length <= 11) s = s.slice(0, 2) + '-' + s.slice(2, 11) + '-' + s.slice(11)
                else if (s.length > 11) s = s.slice(0, 2) + '-' + s.slice(2, 11) + '-' + s.slice(11, 12)
                this.value = s
            })
        }
        setupPhoneFormat(recMatchContactNumber)

        if (recPatientsSearch) { var recSearchTimer = null; recPatientsSearch.addEventListener('input', function () { if (recSearchTimer) clearTimeout(recSearchTimer); recSearchTimer = setTimeout(function () { recFilterPatients() }, 300) }) }
        if (recSortSelect) recSortSelect.addEventListener('change', function () { recFilterPatients() })
        if (recResidencySelect) recResidencySelect.addEventListener('change', function () { recFilterPatients(1) })

        recAgeFilterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                recActiveAgeFilter = btn.getAttribute('data-age-filter') || 'all'
                recSetAgeFilterActiveStyles()
                recCurrentPage = 1
                recRenderPatientTable()
            })
        })

        if (document.getElementById('receptionPrRefreshBtn')) document.getElementById('receptionPrRefreshBtn').addEventListener('click', function () { recLoadPatients() })

        if (recViewClose) recViewClose.addEventListener('click', recCloseViewModal)
        if (recViewOverlay) recViewOverlay.addEventListener('click', function (e) { if (e.target === recViewOverlay) recCloseViewModal() })

        if (recViewEditBtn) recViewEditBtn.addEventListener('click', function () {
            if (!recCurrentPatientId) return
            var isEditing = !document.getElementById('receptionPrViewProfileEdit').classList.contains('hidden')
            if (isEditing) {
                recViewEditModeToggle(false)
            } else {
                var patient = recFindPatientById(recCurrentPatientId)
                if (patient) { recPopulateViewEditForm(patient); recViewEditModeToggle(true) }
            }
        })

        recViewTabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tabKey = this.getAttribute('data-view-tab') || 'profile'
                recSetViewTab(tabKey)
            })
        })

        var recBgContainer = recViewTabContents['background']
        if (recBgContainer) {
            recBgContainer.addEventListener('click', function (e) {
                var addBtn = e.target.closest('.recmedbg-add-btn')
                if (addBtn) {
                    e.preventDefault()
                    var tbody = recBgContainer.querySelector('table tbody')
                    if (!tbody) return
                    var uid = 'new-' + Date.now()
                    var dtPicker = '<input type="date" class="recmedbg-' + uid + '-date w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                    var tr = document.createElement('tr')
                    tr.className = 'border-b border-green-200 bg-green-50/40'
                    tr.setAttribute('data-new-row', uid)
                    tr.innerHTML =
                        '<td class="py-2 pr-4">' +
                            '<select class="recmedbg-' + uid + '-cat w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' +
                                recBuildCategoryOptions('') +
                            '</select>' +
                        '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="text" class="recmedbg-' + uid + '-name w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="e.g. Penicillin">' +
                        '</td>' +
                        '<td class="py-2 pr-4">' + dtPicker + '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="date" class="recmedbg-' + uid + '-proc w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' +
                        '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="text" class="recmedbg-' + uid + '-notes w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="Notes">' +
                        '</td>' +
                        '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                            '<button type="button" class="recmedbg-new-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-new-uid="' + uid + '">Save</button>' +
                            '<button type="button" class="recmedbg-new-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-new-uid="' + uid + '">Cancel</button>' +
                        '</td>'
                    tbody.insertBefore(tr, tbody.firstChild)
                    return
                }

                var editBtn = e.target.closest('.recmedbg-edit-btn')
                if (editBtn) {
                    recMedBgEditingId = editBtn.getAttribute('data-medbg-id') || null
                    recRenderViewTabContent('background')
                    return
                }

                var editCancel = e.target.closest('.recmedbg-edit-cancel')
                if (editCancel) {
                    recMedBgEditingId = null
                    recRenderViewTabContent('background')
                    return
                }

                var editSave = e.target.closest('.recmedbg-edit-save')
                if (editSave && !editSave.disabled) {
                    var rowId = editSave.getAttribute('data-medbg-id')
                    if (!rowId) return
                    var prefix = 'recmedbg-edit-' + rowId
                    var catEl = recBgContainer.querySelector('.' + prefix + '-cat')
                    var nameEl = recBgContainer.querySelector('.' + prefix + '-name')
                    var dateEl = recBgContainer.querySelector('.' + prefix + '-date')
                    var procEl = recBgContainer.querySelector('.' + prefix + '-proc')
                    var notesEl = recBgContainer.querySelector('.' + prefix + '-notes')
                    if (!catEl || !nameEl) return
                    var category = catEl.value
                    var name = nameEl.value.trim()
                    if (!category || !name) {
                        if (typeof showToast === 'function') showToast('Category and Name are required.', 'error')
                        return
                    }
                    var diagnosisDate = dateEl ? dateEl.value || null : null
                    var procedureDate = procEl ? procEl.value || null : null
                    var notes = notesEl ? notesEl.value.trim() || null : null
                    editSave.disabled = true
                    editSave.textContent = 'Saving...'
                    var payload = {
                        category: category,
                        name: name,
                        diagnosis_date: diagnosisDate,
                        procedure_date: procedureDate,
                        notes: notes,
                    }
                    window.apiFetch(apiBaseUrl + '/medical-backgrounds/' + encodeURIComponent(rowId), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    }).then(function (res) {
                        if (!res.ok) throw new Error('Update failed')
                        recMedBgEditingId = null
                        if (typeof showToast === 'function') showToast('Entry updated.', 'success')
                        apiFetch(apiBaseUrl + "/medical-backgrounds?per_page=15&patient_id=" + encodeURIComponent(recCurrentPatientId), { method: 'GET' })
                            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                            .then(function (result) {
                                recCachedMedBgRows = (!result || !result.ok || !result.data) ? [] : (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []))
                                recRenderViewTabContent('background')
                            })
                    }).catch(function () {
                        editSave.disabled = false
                        editSave.textContent = 'Save'
                        if (typeof showToast === 'function') showToast('Failed to update entry.', 'error')
                    })
                    return
                }

                var saveBtn = e.target.closest('.recmedbg-new-save')
                if (!saveBtn || saveBtn.disabled) return
                var uid = saveBtn.getAttribute('data-new-uid')
                if (!uid) return
                var prefix = 'recmedbg-' + uid
                var catEl = recBgContainer.querySelector('.' + prefix + '-cat')
                var nameEl = recBgContainer.querySelector('.' + prefix + '-name')
                var dateEl = recBgContainer.querySelector('.' + prefix + '-date')
                var procEl = recBgContainer.querySelector('.' + prefix + '-proc')
                var notesEl = recBgContainer.querySelector('.' + prefix + '-notes')
                if (!catEl || !nameEl) return
                var category = catEl.value
                var name = nameEl.value.trim()
                if (!category || !name) {
                    if (typeof showToast === 'function') showToast('Category and Name are required.', 'error')
                    return
                }
                var diagnosisDate = dateEl ? dateEl.value || null : null
                var procedureDate = procEl ? procEl.value || null : null
                var notes = notesEl ? notesEl.value.trim() || null : null
                saveBtn.disabled = true
                saveBtn.textContent = 'Saving...'
                var payload = {
                    patient_id: recCurrentPatientId,
                    category: category,
                    name: name,
                    diagnosis_date: diagnosisDate,
                    procedure_date: procedureDate,
                    notes: notes,
                }
                window.apiFetch(apiBaseUrl + '/medical-backgrounds', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                }).then(function (res) {
                    if (!res.ok) throw new Error('Save failed')
                    if (typeof showToast === 'function') showToast('Entry added.', 'success')
                    apiFetch(apiBaseUrl + "/medical-backgrounds?per_page=15&patient_id=" + encodeURIComponent(recCurrentPatientId), { method: 'GET' })
                        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                        .then(function (result) {
                            recCachedMedBgRows = (!result || !result.ok || !result.data) ? [] : (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []))
                            recRenderViewTabContent('background')
                        })
                }).catch(function () {
                    saveBtn.disabled = false
                    saveBtn.textContent = 'Save'
                    if (typeof showToast === 'function') showToast('Failed to save entry.', 'error')
                })
            })

            recBgContainer.addEventListener('click', function (e) {
                var cancelBtn = e.target.closest('.recmedbg-new-cancel')
                if (!cancelBtn) return
                var uid = cancelBtn.getAttribute('data-new-uid')
                if (!uid) return
                var row = recBgContainer.querySelector('tr[data-new-row="' + uid + '"]')
                if (row) row.remove()
            })
        }

        var recVitalsContainer = recViewTabContents['vitals']
        if (recVitalsContainer) {
            var recReloadVitals = function () {
                apiFetch(apiBaseUrl + "/vitals?per_page=15&patient_id=" + encodeURIComponent(recCurrentPatientId), { method: 'GET' })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                    .then(function (result) {
                        recCachedVitalRows = (!result || !result.ok || !result.data) ? [] : (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []))
                        recRenderViewTabContent('vitals')
                    })
            }
            var recVitalsPayload = function (prefix) {
                var bpEl = recVitalsContainer.querySelector('.' + prefix + '-bp')
                var heightEl = recVitalsContainer.querySelector('.' + prefix + '-height')
                var weightEl = recVitalsContainer.querySelector('.' + prefix + '-weight')
                var tempEl = recVitalsContainer.querySelector('.' + prefix + '-temp')
                var pulseEl = recVitalsContainer.querySelector('.' + prefix + '-pulse')
                if (!bpEl || !heightEl || !weightEl || !tempEl || !pulseEl) return null
                var bp = bpEl.value.trim()
                var height = heightEl.value.trim()
                var weight = weightEl.value.trim()
                var temp = tempEl.value.trim()
                var pulse = pulseEl.value.trim()
                var payload = {
                    blood_pressure: bp || null,
                    height_cm: height !== '' ? parseFloat(height) : null,
                    weight_kg: weight !== '' ? parseFloat(weight) : null,
                    temperature: temp !== '' ? parseFloat(temp) : null,
                    pulse_rate: pulse !== '' ? parseInt(pulse, 10) : null,
                }
                var hasAny = payload.blood_pressure != null || payload.height_cm != null || payload.weight_kg != null || payload.temperature != null || payload.pulse_rate != null
                if (!hasAny) return null
                return payload
            }
            var recVitalsRowInputs = function (uid) {
                var prefix = 'recvital-' + uid
                var cls = prefix + '-in w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400'
                return '<td class="py-2 pr-4 text-[0.72rem] text-slate-500 whitespace-nowrap">Now</td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" class="' + prefix + '-height ' + cls + '" placeholder="cm"></td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" class="' + prefix + '-weight ' + cls + '" placeholder="kg"></td>' +
                    '<td class="py-2 pr-4"><input type="text" maxlength="20" class="' + prefix + '-bp ' + cls + '" placeholder="120/80"></td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="0.1" class="' + prefix + '-temp ' + cls + '" placeholder="°C"></td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="1" class="' + prefix + '-pulse ' + cls + '" placeholder="bpm"></td>' +
                    '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                        '<button type="button" class="recvital-new-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-new-uid="' + uid + '">Save</button>' +
                        '<button type="button" class="recvital-new-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-new-uid="' + uid + '">Cancel</button>' +
                    '</td>'
            }

            recVitalsContainer.addEventListener('click', function (e) {
                function recAddNewVitalsRow() {
                    var tbody = recVitalsContainer.querySelector('table tbody')
                    if (!tbody) return
                    var uid = 'new-' + Date.now()
                    var tr = document.createElement('tr')
                    tr.className = 'border-b border-green-200 bg-green-50/40'
                    tr.setAttribute('data-new-row', uid)
                    tr.innerHTML = recVitalsRowInputs(uid)
                    tbody.insertBefore(tr, tbody.firstChild)
                }

                var addBtn = e.target.closest('.recvital-add-btn')
                if (addBtn) {
                    e.preventDefault()
                    if (recVitalEditingId || recVitalsContainer.querySelector('tr[data-new-row]')) {
                        recCanDiscardVitals(function () {
                            recDiscardVitalsDraft()
                            recRenderViewTabContent('vitals')
                            recAddNewVitalsRow()
                        })
                        return
                    }
                    recAddNewVitalsRow()
                    return
                }

                var editBtn = e.target.closest('.recvital-edit-btn')
                if (editBtn) {
                    var nextVitalId = editBtn.getAttribute('data-vital-id') || null
                    if (recVitalEditingId || recVitalsContainer.querySelector('tr[data-new-row]')) {
                        recCanDiscardVitals(function () {
                            recDiscardVitalsDraft()
                            recVitalEditingId = nextVitalId
                            recRenderViewTabContent('vitals')
                        })
                        return
                    }
                    recVitalEditingId = nextVitalId
                    recRenderViewTabContent('vitals')
                    return
                }

                var editCancel = e.target.closest('.recvital-edit-cancel')
                if (editCancel) {
                    recCanDiscardVitals(function () {
                        recDiscardVitalsDraft()
                        recRenderViewTabContent('vitals')
                    })
                    return
                }

                var editSave = e.target.closest('.recvital-edit-save')
                if (editSave && !editSave.disabled) {
                    var vitalId = editSave.getAttribute('data-vital-id')
                    if (!vitalId) return
                    var prefix = 'recvital-edit-' + vitalId
                    var payload = recVitalsPayload(prefix)
                    if (!payload) {
                        if (typeof showToast === 'function') showToast('Provide at least one vital sign.', 'error')
                        return
                    }
                    editSave.disabled = true
                    editSave.textContent = 'Saving...'
                    payload.patient_id = recCurrentPatientId
                    window.apiFetch(apiBaseUrl + '/vitals/' + encodeURIComponent(vitalId), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    }).then(function (res) {
                        if (!res.ok) throw new Error('Update failed')
                        recVitalEditingId = null
                        if (typeof showToast === 'function') showToast('Vitals updated.', 'success')
                        recReloadVitals()
                    }).catch(function () {
                        editSave.disabled = false
                        editSave.textContent = 'Save'
                        if (typeof showToast === 'function') showToast('Failed to update vitals.', 'error')
                    })
                    return
                }

                var saveBtn = e.target.closest('.recvital-new-save')
                if (!saveBtn || saveBtn.disabled) return
                var uid = saveBtn.getAttribute('data-new-uid')
                if (!uid) return
                var prefix = 'recvital-' + uid
                var payload = recVitalsPayload(prefix)
                if (!payload) {
                    if (typeof showToast === 'function') showToast('Provide at least one vital sign.', 'error')
                    return
                }
                saveBtn.disabled = true
                saveBtn.textContent = 'Saving...'
                payload.patient_id = recCurrentPatientId
                window.apiFetch(apiBaseUrl + '/vitals', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                }).then(function (res) {
                    if (!res.ok) throw new Error('Save failed')
                    if (typeof showToast === 'function') showToast('Vitals added.', 'success')
                    recReloadVitals()
                }).catch(function () {
                    saveBtn.disabled = false
                    saveBtn.textContent = 'Save'
                    if (typeof showToast === 'function') showToast('Failed to save vitals.', 'error')
                })
            })

            recVitalsContainer.addEventListener('click', function (e) {
                var cancelBtn = e.target.closest('.recvital-new-cancel')
                if (!cancelBtn) return
                var uid = cancelBtn.getAttribute('data-new-uid')
                if (!uid) return
                var row = recVitalsContainer.querySelector('tr[data-new-row="' + uid + '"]')
                if (!row) return
                recCanDiscardVitals(function () { row.remove() })
            })
        }

        if (recTabDrawerClose) recTabDrawerClose.addEventListener('click', function () { recCloseTabDrawer() })

        if (recPatientEditClose) recPatientEditClose.addEventListener('click', function () { recCloseEditModal() })
        if (recPatientEditCancel) recPatientEditCancel.addEventListener('click', function () { recCloseEditModal() })

        if (recPatientEditConfirmCancel) recPatientEditConfirmCancel.addEventListener('click', function () { recCloseEditConfirm() })
        if (recPatientEditConfirmOk) recPatientEditConfirmOk.addEventListener('click', function () { recResolveEditConfirm(true) })

        if (recPatientEditNationalitySelect) {
            recPatientEditNationalitySelect.addEventListener('change', function () {
                if (this.value === '__others__') {
                    if (recPatientEditNationality) { recPatientEditNationality.classList.remove('hidden', 'w-0'); recPatientEditNationality.classList.add('w-full') }
                    this.classList.add('hidden', 'w-0')
                }
            })
        }

        if (recPatientEditProfileUpload) {
            recPatientEditProfileUpload.addEventListener('change', function () {
                var file = this.files && this.files[0]
                if (!file) { recUpdatePatientProfilePreview(''); return }
                recUpdatePatientProfilePreview(URL.createObjectURL(file))
            })
        }

        if (recPatientEditFromOpolYes) recPatientEditFromOpolYes.addEventListener('click', function () { recSetEditFromOpol(true) })
        if (recPatientEditFromOpolNo) recPatientEditFromOpolNo.addEventListener('click', function () { recSetEditFromOpol(false) })

        if (recPatientEditForm) {
            recPatientEditForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!recEditingPatientId) return
                recShowPatientEditError('')
                var body = { firstname: recPatientEditFirstname ? String(recPatientEditFirstname.value).trim() : '', middlename: recPatientEditMiddlename ? String(recPatientEditMiddlename.value).trim() : '', lastname: recPatientEditLastname ? String(recPatientEditLastname.value).trim() : '', sex: recPatientEditSexMale && recPatientEditSexMale.checked ? 'Male' : (recPatientEditSexFemale && recPatientEditSexFemale.checked ? 'Female' : ''), birthdate: recPatientEditBirthdate ? String(recPatientEditBirthdate.value).trim() : '', civil_status: recPatientEditCivilStatus ? String(recPatientEditCivilStatus.value).trim() : '', nationality: recPatientEditNationalitySelect && recPatientEditNationalitySelect.value === '__others__' ? (recPatientEditNationality ? String(recPatientEditNationality.value).trim() : '') : (recPatientEditNationalitySelect ? String(recPatientEditNationalitySelect.value).trim() : ''), barangay_id: recPatientEditBarangay && recPatientEditBarangay.value ? parseInt(recPatientEditBarangay.value, 10) : null, from_opol: !!(recPatientEditFromOpolYes && recPatientEditFromOpolYes.getAttribute('aria-pressed') === 'true'), address: recPatientEditAddress ? String(recPatientEditAddress.value).trim() : '', contact_number: recPatientEditContact ? recParsePhoneRaw(recPatientEditContact.value) : '', philhealth_number: recPatientEditPhilhealth ? String(recPatientEditPhilhealth.value).trim() : '', occupation: recPatientEditOccupation ? String(recPatientEditOccupation.value).trim() : '', emergency_contact: recPatientEditEmergencyContact ? String(recPatientEditEmergencyContact.value).trim() : '', emergency_contact_number: recPatientEditEmergencyContactNumber ? recParsePhoneRaw(recPatientEditEmergencyContactNumber.value) : '' }
                recShowEditConfirm('Save changes for this patient?', 'Confirm changes')
                    .then(function (confirmed) {
                        if (!confirmed) return
                        recSetPatientEditSubmitting(true)
                        var url = "{{ url('/api/patients') }}/" + encodeURIComponent(recEditingPatientId)
                        apiFetch(url, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
                            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: false, data: null } }) })
                            .then(function (r) {
                                if (!r.ok) { recShowPatientEditError(r.data && r.data.message ? r.data.message : 'Failed to update patient.'); return }
                                recShowPatientEditSuccess('Patient updated successfully.')
                                recCloseEditModal()
                                if (recCurrentPatientId === recEditingPatientId) recOpenPatientPanel(recEditingPatientId)
                                recFilterPatients()
                            })
                            .catch(function () { recShowPatientEditError('Network error.') })
                            .finally(function () { recSetPatientEditSubmitting(false) })
                    })
                    .catch(function () { recSetPatientEditSubmitting(false) })
            })
        }

        var recViewEditForm = document.getElementById('receptionPrViewEditForm')
        var recViewEditSave = document.getElementById('receptionPrViewEditSave')
        var recViewEditSpinner = document.getElementById('receptionPrViewEditSpinner')
        var recViewEditSaveLabel = document.getElementById('receptionPrViewEditSaveLabel')
        var recViewEditError = document.getElementById('receptionPrViewEditError')
        var recViewEditSaveConfirming = false
        if (recViewEditForm) {
            recViewEditForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!recCurrentPatientId) return
                if (recViewEditError) { recViewEditError.classList.add('hidden'); recViewEditError.textContent = '' }
                if (recViewEditSaveConfirming) {
                    recViewEditSaveConfirming = false
                } else {
                    recShowEditConfirm('Are you sure you want to save these changes?', 'Confirm changes')
                        .then(function (confirmed) {
                            if (!confirmed) return
                            recViewEditSaveConfirming = true
                            if (recViewEditForm) recViewEditForm.dispatchEvent(new Event('submit', { cancelable: true }))
                        })
                    return
                }
                if (recViewEditSave) recViewEditSave.disabled = true
                if (recViewEditSpinner) recViewEditSpinner.classList.remove('hidden')
                if (recViewEditSaveLabel) recViewEditSaveLabel.textContent = 'Saving...'

                var firstname = document.getElementById('receptionPrViewEditFirstname')
                var lastname = document.getElementById('receptionPrViewEditLastname')
                var middlename = document.getElementById('receptionPrViewEditMiddlename')
                var birthdate = document.getElementById('receptionPrViewEditBirthdate')
                var civilStatus = document.getElementById('receptionPrViewEditCivilStatus')
                var editNationalitySelect = document.getElementById('receptionPrViewEditNationalitySelect')
                var editNationality = document.getElementById('receptionPrViewEditNationality')
                var occupation = document.getElementById('receptionPrViewEditOccupation')
                var address = document.getElementById('receptionPrViewEditAddress')
                var barangay = document.getElementById('receptionPrViewEditBarangay')
                var philhealth = document.getElementById('receptionPrViewEditPhilhealth')
                var emergencyContact = document.getElementById('receptionPrViewEditEmergencyContact')
                var emergencyContactNumber = document.getElementById('receptionPrViewEditEmergencyContactNumber')
                var contact = document.getElementById('receptionPrViewEditContact')
                var email = document.getElementById('receptionPrViewEditEmail')

                var sexVal = ''
                document.querySelectorAll('input[name="receptionPrViewEditSex"]').forEach(function (r) {
                    if (r.checked) sexVal = r.value
                })

                var natlVal = ''
                if (editNationalitySelect) {
                    natlVal = editNationalitySelect.value === '__others__'
                        ? (editNationality ? editNationality.value : '')
                        : editNationalitySelect.value
                }

                var payload = {
                    firstname: firstname ? firstname.value.trim() : '',
                    lastname: lastname ? lastname.value.trim() : '',
                    middlename: middlename ? middlename.value.trim() : '',
                    birthdate: birthdate ? birthdate.value : null,
                    sex: sexVal,
                    civil_status: civilStatus ? civilStatus.value : '',
                    nationality: natlVal,
                    occupation: occupation ? occupation.value.trim() : '',
                    barangay_id: barangay && barangay.value ? parseInt(barangay.value, 10) : null,
                    address: address ? address.value.trim() : '',
                    email: email ? email.value.trim() : '',
                    philhealth_number: philhealth ? philhealth.value.trim() : '',
                    emergency_contact: emergencyContact ? emergencyContact.value.trim() : '',
                    emergency_contact_number: emergencyContactNumber ? emergencyContactNumber.value.trim() : '',
                    contact_number: contact ? contact.value.trim() : '',
                }

                var uploadInput = document.getElementById('receptionPrViewEditProfileUpload')
                var fd = new FormData()
                fd.append('_method', 'PUT')
                for (var key in payload) {
                    if (payload.hasOwnProperty(key)) {
                        fd.append(key, payload[key] === null ? '' : payload[key])
                    }
                }
                if (uploadInput && uploadInput.files && uploadInput.files[0]) {
                    fd.append('profile_photo', uploadInput.files[0])
                }

                var url = "{{ url('/api/patients') }}/" + encodeURIComponent(recCurrentPatientId)
                apiFetch(url, { method: 'POST', body: fd }, false)
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data }
                        }).catch(function () {
                            return { ok: false, data: null }
                        })
                    })
                    .then(function (r) {
                        if (recViewEditSave) recViewEditSave.disabled = false
                        if (recViewEditSpinner) recViewEditSpinner.classList.add('hidden')
                        if (recViewEditSaveLabel) recViewEditSaveLabel.textContent = 'Save changes'

                        if (!r || !r.ok) {
                            var msg = (r && r.data && r.data.message) ? String(r.data.message) : 'Failed to save patient info.'
                            if (recViewEditError) {
                                recViewEditError.textContent = msg
                                recViewEditError.classList.remove('hidden')
                            }
                            if (typeof showToast === 'function') showToast(msg, 'error')
                            return
                        }

                        if (typeof showToast === 'function') showToast('Patient updated successfully.', 'success')
                        var merged = r.data && r.data.patient ? r.data.patient : (r.data || {})
                        if (merged && merged.user_id != null) {
                            var found = recPatientsRows.find(function (p) { return String(p.user_id) === String(recCurrentPatientId) })
                            if (found) {
                                Object.assign(found, merged)
                            }
                        }
                        recViewEditModeToggle(false)
                        recRenderPatientTable()
                        if (recCurrentPatientId) recOpenPatientPanel(recCurrentPatientId)
                    })
                    .catch(function () {
                        if (recViewEditSave) recViewEditSave.disabled = false
                        if (recViewEditSpinner) recViewEditSpinner.classList.add('hidden')
                        if (recViewEditSaveLabel) recViewEditSaveLabel.textContent = 'Save changes'
                        if (recViewEditError) {
                            recViewEditError.textContent = 'An unexpected error occurred.'
                            recViewEditError.classList.remove('hidden')
                        }
                        if (typeof showToast === 'function') showToast('Network error.', 'error')
                    })
            })
        }

        if (recViewActivatePortalBtn) {
            recViewActivatePortalBtn.addEventListener('click', function () {
                if (!recCurrentPatientId) return
                var patient = recFindPatientById(recCurrentPatientId)
                if (patient && patient.account_activated) {
                    if (typeof showToast === 'function') showToast('Patient portal is already activated.', 'success')
                    recSyncPortalEditState(patient)
                    return
                }

                var emailInput = document.getElementById('receptionPrViewEditEmail')
                var emailValue = emailInput ? String(emailInput.value || '').trim() : ''
                if (!emailValue) {
                    if (recViewEditError) {
                        recViewEditError.textContent = 'Enter an email first before activating the patient portal.'
                        recViewEditError.classList.remove('hidden')
                    }
                    return
                }

                confirmAction(
                    'Activate patient portal for this patient?',
                    '<div class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-left">' +
                        '<div class="text-[0.7rem] text-slate-500">Email</div>' +
                        '<div class="text-[0.8rem] font-semibold text-slate-800 break-all">' + recEscHtml(emailValue) + '</div>' +
                    '</div>'
                ).then(function (confirmed) {
                    if (!confirmed) return
                    if (recViewEditError) {
                        recViewEditError.classList.add('hidden')
                        recViewEditError.textContent = ''
                    }
                    recViewActivatePortalBtn.disabled = true
                    if (recViewActivatePortalSpinner) recViewActivatePortalSpinner.classList.remove('hidden')
                    if (recViewActivatePortalLabel) recViewActivatePortalLabel.textContent = 'Activating...'

                    apiFetch("{{ url('/api/patients') }}/" + encodeURIComponent(recCurrentPatientId) + '/activate-portal', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ email: emailValue })
                    })
                        .then(function (response) {
                            return response.json().then(function (data) {
                                return { ok: response.ok, data: data }
                            }).catch(function () {
                                return { ok: false, data: null }
                            })
                        })
                        .then(function (result) {
                            if (!result.ok) {
                                var message = result.data && result.data.message ? String(result.data.message) : 'Failed to activate patient portal.'
                                if (recViewEditError) {
                                    recViewEditError.textContent = message
                                    recViewEditError.classList.remove('hidden')
                                }
                                if (typeof showToast === 'function') showToast(message, 'error')
                                return
                            }

                            var merged = result.data && result.data.patient ? result.data.patient : (result.data || {})
                            if (merged && merged.user_id != null) {
                                var found = recPatientsRows.find(function (p) { return String(p.user_id) === String(recCurrentPatientId) })
                                if (found) Object.assign(found, merged)
                            }

                            if (typeof showToast === 'function') {
                                showToast('Patient portal activated. Temporary credentials were emailed.', 'success')
                            }
                            recViewEditModeToggle(false)
                            if (recCurrentPatientId) recOpenPatientPanel(recCurrentPatientId)
                        })
                        .catch(function () {
                            if (recViewEditError) {
                                recViewEditError.textContent = 'Network error while activating patient portal.'
                                recViewEditError.classList.remove('hidden')
                            }
                            if (typeof showToast === 'function') showToast('Network error.', 'error')
                        })
                        .finally(function () {
                            if (recViewActivatePortalSpinner) recViewActivatePortalSpinner.classList.add('hidden')
                            if (recViewActivatePortalLabel) recViewActivatePortalLabel.textContent = 'Activate Patient Portal'
                            var latestPatient = recFindPatientById(recCurrentPatientId)
                            if (latestPatient && latestPatient.account_activated) {
                                recSyncPortalEditState(latestPatient)
                            } else {
                                recViewActivatePortalBtn.disabled = false
                            }
                        })
                })
            })
        }

        var recResendConfirmResolver = null
        var recResendCountdownTimer = null
        var recResendHoldSeconds = 3

        function recOpenResendCredentialsConfirm(email) {
            return new Promise(function (resolve) {
                if (!recResendOverlay || !recResendOkBtn || !recResendCancelBtn) {
                    resolve(window.confirm('Are you sure you want to reset and resend credentials?'))
                    return
                }
                recResendConfirmResolver = resolve
                if (recResendEmail) recResendEmail.textContent = email || '-'
                recResendOverlay.classList.remove('hidden')
                recResendOverlay.classList.add('flex')
                recStartResendCountdown()
            })
        }

        function recStartResendCountdown() {
            recStopResendCountdown()
            var left = recResendHoldSeconds
            if (recResendOkBtn) recResendOkBtn.disabled = true
            if (recResendOkLabel) recResendOkLabel.textContent = 'Confirm Reset (' + left + 's)'
            recResendCountdownTimer = setInterval(function () {
                left--
                if (left > 0) {
                    if (recResendOkLabel) recResendOkLabel.textContent = 'Confirm Reset (' + left + 's)'
                } else {
                    recStopResendCountdown()
                    if (recResendOkLabel) recResendOkLabel.textContent = 'Confirm Reset'
                    if (recResendOkBtn) recResendOkBtn.disabled = false
                }
            }, 1000)
        }

        function recStopResendCountdown() {
            if (recResendCountdownTimer) {
                clearInterval(recResendCountdownTimer)
                recResendCountdownTimer = null
            }
        }

        function recCloseResendConfirm(confirmed) {
            recStopResendCountdown()
            if (recResendOverlay) {
                recResendOverlay.classList.add('hidden')
                recResendOverlay.classList.remove('flex')
            }
            var resolver = recResendConfirmResolver
            recResendConfirmResolver = null
            if (typeof resolver === 'function') resolver(!!confirmed)
        }

        if (recResendOkBtn) {
            recResendOkBtn.addEventListener('click', function () {
                if (!recResendOkBtn.disabled) recCloseResendConfirm(true)
            })
        }
        if (recResendCancelBtn) recResendCancelBtn.addEventListener('click', function () { recCloseResendConfirm(false) })
        if (recResendOverlay) {
            recResendOverlay.addEventListener('click', function (e) {
                if (e.target === recResendOverlay) recCloseResendConfirm(false)
            })
        }

        if (recViewResendBtn) {
            recViewResendBtn.addEventListener('click', function () {
                if (!recCurrentPatientId) return
                var patient = recFindPatientById(recCurrentPatientId)
                if (patient && !patient.account_activated) {
                    if (typeof showToast === 'function') showToast('Activate the patient portal first.', 'error')
                    return
                }
                var emailInput = document.getElementById('receptionPrViewEditEmail')
                var emailValue = emailInput ? String(emailInput.value || '').trim() : ''
                if (!emailValue) {
                    if (recViewEditError) {
                        recViewEditError.textContent = 'Enter the patient email first before resending credentials.'
                        recViewEditError.classList.remove('hidden')
                    }
                    return
                }
                recOpenResendCredentialsConfirm(emailValue).then(function (confirmed) {
                    if (!confirmed) return
                    if (recViewEditError) {
                        recViewEditError.classList.add('hidden')
                        recViewEditError.textContent = ''
                    }
                    if (recViewResendBtn) recViewResendBtn.disabled = true
                    if (recViewResendSpinner) recViewResendSpinner.classList.remove('hidden')
                    if (recViewResendLabel) recViewResendLabel.textContent = 'Resending...'

                    apiFetch("{{ url('/api/patients') }}/" + encodeURIComponent(recCurrentPatientId) + '/resend-credentials', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ email: emailValue })
                    })
                        .then(function (response) {
                            return response.json().then(function (data) {
                                return { ok: response.ok, data: data }
                            }).catch(function () {
                                return { ok: false, data: null }
                            })
                        })
                        .then(function (result) {
                            if (!result.ok) {
                                var message = result.data && result.data.message ? String(result.data.message) : 'Failed to resend credentials.'
                                if (recViewEditError) {
                                    recViewEditError.textContent = message
                                    recViewEditError.classList.remove('hidden')
                                }
                                if (typeof showToast === 'function') showToast(message, 'error')
                                return
                            }
                            var merged = result.data && result.data.patient ? result.data.patient : (result.data || {})
                            if (merged && merged.user_id != null) {
                                var found = recPatientsRows.find(function (p) { return String(p.user_id) === String(recCurrentPatientId) })
                                if (found) Object.assign(found, merged)
                            }
                            if (typeof showToast === 'function') {
                                showToast('Credentials reset. New temporary password was emailed to the patient.', 'success')
                            }
                            recViewEditModeToggle(false)
                            if (recCurrentPatientId) recOpenPatientPanel(recCurrentPatientId)
                        })
                        .catch(function () {
                            if (recViewEditError) {
                                recViewEditError.textContent = 'Network error while resending credentials.'
                                recViewEditError.classList.remove('hidden')
                            }
                            if (typeof showToast === 'function') showToast('Network error.', 'error')
                        })
                        .finally(function () {
                            if (recViewResendSpinner) recViewResendSpinner.classList.add('hidden')
                            if (recViewResendLabel) recViewResendLabel.textContent = 'Resend Credentials'
                            var latestPatient = recFindPatientById(recCurrentPatientId)
                            if (latestPatient && latestPatient.account_activated) {
                                recSyncPortalEditState(latestPatient)
                            } else {
                                if (recViewResendBtn) recViewResendBtn.disabled = false
                            }
                        })
                })
            })
        }

        var recViewEditCancel = document.getElementById('receptionPrViewEditCancel')
        if (recViewEditCancel) {
            recViewEditCancel.addEventListener('click', function () {
                recViewEditModeToggle(false)
                if (recViewEditError) {
                    recViewEditError.classList.add('hidden')
                    recViewEditError.textContent = ''
                }
            })
        }

        var recViewEditPhilhealth = document.getElementById('receptionPrViewEditPhilhealth')
        if (recViewEditPhilhealth) {
            recViewEditPhilhealth.addEventListener('input', function () {
                var raw = this.value.replace(/[^\d]/g, '')
                if (raw.length > 12) raw = raw.slice(0, 12)
                this.value = recFormatPhilhealth(raw)
            })
        }

        var recViewEditNationalitySelect = document.getElementById('receptionPrViewEditNationalitySelect')
        var recViewEditNationality = document.getElementById('receptionPrViewEditNationality')
        if (recViewEditNationalitySelect) {
            recViewEditNationalitySelect.addEventListener('change', function () {
                if (this.value === '__others__') {
                    if (recViewEditNationality) {
                        recViewEditNationality.classList.remove('hidden')
                        this.className = 'w-[30%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                        recViewEditNationality.className = 'w-[70%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    }
                } else {
                    if (recViewEditNationality) {
                        recViewEditNationality.classList.add('hidden')
                        this.className = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                        recViewEditNationality.value = ''
                    }
                }
            })
        }

        var recViewEditContact = document.getElementById('receptionPrViewEditContact')
        if (recViewEditContact) setupPhoneFormat(recViewEditContact)
        var recViewEditEmergNumber = document.getElementById('receptionPrViewEditEmergencyContactNumber')
        if (recViewEditEmergNumber) setupPhoneFormat(recViewEditEmergNumber)

        function recFindPatientById(id) {
            if (!recPatientsRows) return null
            return recPatientsRows.find(function (p) { return String(p.user_id) === String(id) }) || null
        }

        var recVisitDetailOverlay = document.getElementById('recVisitDetailOverlay')
        var recVisitDetailClose = document.getElementById('recVisitDetailClose')
        if (recVisitDetailClose) {
            recVisitDetailClose.addEventListener('click', function () {
                if (recVisitDetailOverlay) { recVisitDetailOverlay.classList.add('hidden'); recVisitDetailOverlay.classList.remove('flex') }
            })
        }
        if (recVisitDetailOverlay) {
            recVisitDetailOverlay.addEventListener('click', function (e) {
                if (e.target === recVisitDetailOverlay) { recVisitDetailOverlay.classList.add('hidden'); recVisitDetailOverlay.classList.remove('flex') }
            })
        }
        function openRecVisitDetail(visit) {
            if (!recVisitDetailOverlay || !visit) return
            var appt = visit.appointment || {}
            var doctor = appt.doctor || {}
            var services = appt.services || []
            var prescriptions = visit.prescriptions || []
            var dateRaw = visit.visit_datetime || visit.transaction_datetime || ''
            var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
            var dateEl = document.getElementById('recVisitDetailDate'); if (dateEl) dateEl.textContent = dateText
            var doctorEl = document.getElementById('recVisitDetailDoctor'); if (doctorEl) doctorEl.textContent = recFullName(doctor, 'Doctor')
            var svcHtml = services.length
                ? services.map(function (s) {
                    var name = s.service_name || 'Unknown service'
                    var desc = s.description ? s.description : ''
                    var price = s.price != null ? recFormatCurrency(s.price) : ''
                    var parts = [name]
                    if (desc) parts.push('<span class="text-slate-400">' + recEscHtml(desc) + '</span>')
                    if (price) parts.push('<span class="font-medium text-slate-600">' + price + '</span>')
                    return '<div class="flex flex-wrap items-baseline gap-x-2">' + parts.join(' ') + '</div>'
                }).join('')
                : '-'
            var svcEl = document.getElementById('recVisitDetailServices'); if (svcEl) svcEl.innerHTML = svcHtml
            var feesEl = document.getElementById('recVisitDetailFees'); if (feesEl) feesEl.textContent = recFormatCurrency(visit.amount != null ? visit.amount : '')
            var payStatus = visit.payment_status ? String(visit.payment_status) : '-'
            var payEl = document.getElementById('recVisitDetailPayment'); if (payEl) payEl.textContent = payStatus.charAt(0).toUpperCase() + payStatus.slice(1)
            var apptStatus = appt.status ? String(appt.status) : ''
            var sc = ({ pending:'bg-amber-50 text-amber-700 border-amber-200', confirmed:'border-orange-200 bg-orange-50 text-orange-700', completed:'border-green-200 bg-green-50 text-green-700', cancelled:'bg-red-50 text-red-700 border-red-200', no_show:'bg-slate-100 text-slate-600 border-slate-200', awaiting_payment:'border-purple-200 bg-purple-50 text-purple-700', waiting:'bg-amber-50 text-amber-700 border-amber-100', serving:'bg-blue-50 text-blue-700 border-blue-100', done:'bg-emerald-50 text-emerald-700 border-emerald-100', skipped:'bg-orange-50 text-orange-700 border-orange-100', on_hold:'bg-purple-50 text-purple-700 border-purple-100' })[apptStatus] || 'bg-slate-50 text-slate-600 border-line'
            var sl = apptStatus ? apptStatus.charAt(0).toUpperCase() + apptStatus.slice(1).replace(/_/g, ' ') : '-'
            var statusEl = document.getElementById('recVisitDetailStatus')
            if (statusEl) statusEl.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-medium border ' + sc + '">' + recEscHtml(sl) + '</span>'
            var apptTypeEl = document.getElementById('recVisitDetailApptType'); if (apptTypeEl) apptTypeEl.textContent = appt.appointment_type ? String(appt.appointment_type).replace(/_/g, '-') : '-'
            var diagEl = document.getElementById('recVisitDetailDiagnosis'); if (diagEl) diagEl.textContent = visit.diagnosis || '-'
            var txEl = document.getElementById('recVisitDetailTreatment'); if (txEl) txEl.textContent = visit.treatment_notes || '-'
            var rxHtml = ''
            if (prescriptions.length) {
                rxHtml = prescriptions.map(function (rx) {
                    var items = (rx.items || []).map(function (item) {
                        var med = item.medicine || {}
                        var medName = item.medicine_name || med.brand_name || med.generic_name || '-'
                        return medName + (item.dosage ? ' (' + item.dosage + ')' : '')
                    }).join(', ')
                    return items || (rx.notes || 'Prescription')
                }).join('; ')
            }
            var rxEl = document.getElementById('recVisitDetailPrescriptions'); if (rxEl) rxEl.textContent = rxHtml || '-'
            var labServices = services.filter(function (s) {
                return String(s.service_category || '').toLowerCase() === 'laboratory'
            }).map(function (s) {
                return s.service_name || 'Laboratory'
            })
            var labEl = document.getElementById('recVisitDetailLab')
            if (labEl) labEl.textContent = labServices.length ? labServices.join(', ') : '-'
            recVisitDetailOverlay.classList.remove('hidden')
            recVisitDetailOverlay.classList.add('flex')
        }

        if (!window.__receptionRegisterClickBound) {
            window.__receptionRegisterClickBound = true
            document.addEventListener('click', function (e) {
            var btn = e.target.closest('.rec-visit-detail-btn')
            if (!btn) return
            try {
                var visitData = JSON.parse(btn.getAttribute('data-visit') || '{}')
                openRecVisitDetail(visitData)
            } catch (err) { /* ignore */ }
            })
        }

        window._recShowingDependentProfile = false
        window._recDependentProfileId = null

        function fetchRecParentData(parentId) {
            apiFetch("{{ url('/api/users') }}/" + encodeURIComponent(parentId), { method: 'GET' })
                .then(function (r) { return r.json() })
                .then(function (data) {
                    if (data && !data.error) recCachedParentData = data
                    else recCachedParentData = null
                    recRenderViewTabContent('dependents')
                })
                .catch(function () { recCachedParentData = null; recRenderViewTabContent('dependents') })
        }

        function renderRecParentOrDependentCards(container, rows, type) {
            var html = '<div class="space-y-3">'
            rows.forEach(function (person) {
                var pid = person && person.user_id != null ? String(person.user_id) : ''
                var age = recAgeFromBirthdate(person && person.birthdate ? String(person.birthdate) : null)
                var profileImg = person && person.prof_path_url ? String(person.prof_path_url) : ''
                html += '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 cursor-pointer hover:border-slate-300 transition-colors rec-' + type + '-card" data-' + type + '-id="' + recEscHtml(pid) + '">' +
                    '<div class="flex items-center gap-4">' +
                        '<div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0">' +
                            (profileImg ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">' : '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>') +
                        '</div>' +
                        '<div class="flex-1 min-w-0 space-y-1">' +
                            '<div class="text-[0.82rem] font-semibold text-slate-900 truncate">' + recEscHtml(recFullName(person, type === 'parent' ? 'Parent' : 'Dependent')) + '</div>' +
                            '<div class="text-[0.76rem] text-slate-500">Age: <span class="text-slate-700">' + recEscHtml(age == null ? '-' : String(age)) + '</span> &middot; Sex: <span class="text-slate-700">' + recEscHtml(recSexLabel(person && person.sex)) + '</span></div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            })
            html += '</div>'
            container.innerHTML = html
            container._depClickHandler && container.removeEventListener('click', container._depClickHandler)
            container._depClickHandler = function (e) {
                var card = e.target.closest('.rec-parent-card, .rec-dependent-card')
                if (card) {
                    var id = card.getAttribute('data-parent-id') || card.getAttribute('data-dependent-id')
                    if (id) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">Loading profile...</div></div>'
                        showRecDependentProfileInline(id)
                    }
                }
            }
            container.addEventListener('click', container._depClickHandler)
        }

        function showRecDependentProfileInline(personId) {
            var container = recViewTabContents['dependents']
            if (!container) return
            window._recShowingDependentProfile = true
            window._recDependentProfileId = personId
            apiFetch("{{ url('/api/users') }}/" + encodeURIComponent(personId), { method: 'GET' })
                .then(function (r) { return r.json() })
                .then(function (user) {
                    if (!user || user.error) {
                        container.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Failed to load profile.</div>'
                        window._recShowingDependentProfile = false
                        return
                    }
                    renderRecDependentProfileInline(container, user)
                })
                .catch(function () {
                    container.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Failed to load profile.</div>'
                    window._recShowingDependentProfile = false
                })
        }

        function renderRecDependentProfileInline(container, userData) {
            var user = userData || null
            if (!user && window._recDependentProfileId) {
                var allRows = recCachedDependentRows || []
                user = allRows.find(function (r) { return String(r.user_id) === String(window._recDependentProfileId) }) || null
            }
            if (!user) {
                container.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Profile data not available.</div>'
                window._recShowingDependentProfile = false
                return
            }
            var profileImg = user.prof_path_url || ''
            container.innerHTML =
                '<div class="space-y-4">' +
                    '<button type="button" class="inline-flex items-center gap-1.5 text-[0.78rem] font-semibold text-slate-500 hover:text-slate-700 rec-profile-back-btn">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>' +
                        'Back to list' +
                    '</button>' +
                    '<div class="grid grid-cols-1 md:grid-cols-5 gap-5">' +
                        '<div class="md:col-span-3 space-y-3">' +
                            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Last name</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.lastname || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">First name</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.firstname || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Middle name</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.middlename || '-') + '</div></div>' +
                            '</div>' +
                            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Sex</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(recSexLabel(user.sex)) + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Birthdate</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(String(user.birthdate || '').slice(0, 10) || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Civil status</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.civil_status || '-') + '</div></div>' +
                            '</div>' +
                            '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Nationality</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.nationality || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Occupation</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.occupation || '-') + '</div></div>' +
                            '</div>' +
                            '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Barangay</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">' + recEscHtml(recBarangayNameById(user.barangay_id) || user.barangay_name || '-') + '</div></div>' +
                            '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Address</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">' + recEscHtml(user.address || '-') + '</div></div>' +
                            '<hr class="border-line">' +
                            '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">PHIC Number</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.philhealth_number || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.emergency_contact || '-') + '</div></div>' +
                            '</div>' +
                            '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact number</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.emergency_contact_number || '-') + '</div></div>' +
                        '</div>' +
                        '<div class="md:col-span-2">' +
                            '<div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">' +
                                '<div class="text-[0.72rem] font-semibold text-slate-700 mb-3">Profile Photo</div>' +
                                '<div class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">' +
                                    (profileImg ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">' : '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>') +
                                '</div>' +
                                '<div class="mt-4 text-left">' +
                                    '<label class="block text-[0.7rem] text-slate-600 mb-1">Contact number</label>' +
                                    '<div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + recEscHtml(user.contact_number || '-') + '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            var backBtn = container.querySelector('.rec-profile-back-btn')
            if (backBtn) {
                backBtn.addEventListener('click', function () {
                    window._recShowingDependentProfile = false
                    window._recDependentProfileId = null
                    recRenderViewTabContent('dependents')
                })
            }
        }

        recSetViewTabActive('profile')
        recSetAgeFilterActiveStyles()
        recUpdateAgeCounts()
        recLoadBarangays()
        recLoadPatients()
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady)
    } else {
        onReady()
    }
})()
</script>

{{-- ═════ NEW: register-form visual helpers (mode buttons, sex buttons, age, checklist) ═════ --}}
<script>
    ;(function () {
        function onReady() {
            var form = document.getElementById('receptionRegisterPatientForm')
            if (!form) return

            var toggle = document.getElementById('reception_patient_is_dependent')
            var modeBtns = Array.prototype.slice.call(form.querySelectorAll('.reception-reg-mode'))
            var sexSelect = document.getElementById('reception_patient_sex')
            var sexBtns = Array.prototype.slice.call(form.querySelectorAll('.reception-sex-btn'))
            var opolSelect = document.getElementById('reception_patient_from_opol')
            var opolBtns = Array.prototype.slice.call(form.querySelectorAll('.reception-opol-btn'))
            var philhealthSelect = document.getElementById('reception_patient_philhealth_member')
            var philhealthBtns = Array.prototype.slice.call(form.querySelectorAll('.reception-philhealth-btn'))
            var birthInput = document.getElementById('reception_patient_birthdate')
            var ageOut = document.getElementById('receptionBirthAge')
            var addressHelp = document.getElementById('receptionAddressHelp')
            var bar = document.getElementById('receptionProgressBar')
            var progressText = document.getElementById('receptionProgressText')
            var items = {}
            form.querySelectorAll('#receptionChecklist li').forEach(function (li) { items[li.getAttribute('data-check')] = li })

            function val(id) { var el = document.getElementById(id); return el ? String(el.value || '').trim() : '' }

            function paintMode() {
                var dep = !!(toggle && toggle.checked)
                modeBtns.forEach(function (b) {
                    var on = (b.getAttribute('data-reg-mode') === 'dependent') === dep
                    ;['border-green-600', 'bg-green-50', 'ring-1', 'ring-green-200'].forEach(function (c) { b.classList.toggle(c, on) })
                    ;['border-slate-200', 'bg-white', 'hover:bg-slate-50'].forEach(function (c) { b.classList.toggle(c, !on) })
                    b.setAttribute('aria-pressed', on ? 'true' : 'false')
                })
                if (addressHelp) addressHelp.textContent = dep
                    ? 'Leave blank to use the parent\u2019s address and barangay.'
                    : 'Where the patient lives, and how to reach them.'
            }

            // Mode buttons drive the existing checkbox, which your main script listens on.
            modeBtns.forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!toggle) return
                    var wantDep = b.getAttribute('data-reg-mode') === 'dependent'
                    if (toggle.checked === wantDep) return
                    toggle.checked = wantDep
                    toggle.dispatchEvent(new Event('change', { bubbles: true }))
                })
            })
            if (toggle) toggle.addEventListener('change', function () { paintMode(); refresh() })

            function paintSex() {
                sexBtns.forEach(function (b) {
                    var on = b.getAttribute('data-sex') === (sexSelect ? sexSelect.value : '')
                    ;['border-green-600', 'bg-green-600', 'text-white'].forEach(function (c) { b.classList.toggle(c, on) })
                    ;['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50'].forEach(function (c) { b.classList.toggle(c, !on) })
                    b.setAttribute('aria-pressed', on ? 'true' : 'false')
                })
            }
            // Sex buttons drive the hidden select that the main script reads.
            sexBtns.forEach(function (b) {
                b.addEventListener('click', function () {
                    if (sexSelect) sexSelect.value = b.getAttribute('data-sex')
                    paintSex(); refresh()
                })
            })

            function paintOpol() {
                opolBtns.forEach(function (b) {
                    var on = b.getAttribute('data-opol') === (opolSelect ? opolSelect.value : '')
                    ;['border-green-600', 'bg-green-600', 'text-white'].forEach(function (c) { b.classList.toggle(c, on) })
                    ;['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50'].forEach(function (c) { b.classList.toggle(c, !on) })
                    b.setAttribute('aria-pressed', on ? 'true' : 'false')
                })
            }
            // From Opol? buttons drive the hidden select the main script reads.
            opolBtns.forEach(function (b) {
                b.addEventListener('click', function () {
                    var isYes = b.getAttribute('data-opol') === '1'
                    if (opolSelect) opolSelect.value = b.getAttribute('data-opol')
                    // Clear any barangay that no longer fits the chosen category.
                    var regBarangay = document.getElementById('reception_patient_barangay_id')
                    if (regBarangay && String(regBarangay.value || '')) {
                        var chosen = recBarangayById[String(regBarangay.value)]
                        var chosenOfficial = null
                        recBarangayList.forEach(function (bb) { if (String(bb.barangay_id) === String(regBarangay.value)) chosenOfficial = !!bb.is_official })
                        if (chosenOfficial !== null && chosenOfficial !== isYes) recSetBarangayValue('reception_patient_barangay_id', '')
                    }
                    // Unlock the barangay field the moment a residency is chosen, so
                    // it is clickable and opens the picker immediately.
                    var depNow = !!(document.getElementById('reception_patient_is_dependent') || {}).checked
                    var unlocked = !depNow
                    var disp = document.getElementById('reception_patient_barangay_display')
                    var btn = document.getElementById('reception_patient_barangay_btn')
                    if (disp) {
                        disp.disabled = !unlocked
                        disp.classList.toggle('cursor-not-allowed', !unlocked)
                        disp.classList.toggle('cursor-pointer', unlocked)
                        disp.classList.toggle('bg-slate-100', !unlocked)
                        disp.classList.toggle('bg-white', unlocked)
                        disp.classList.toggle('text-slate-400', !unlocked)
                        disp.classList.toggle('text-slate-800', unlocked)
                    }
                    if (btn) {
                        btn.disabled = !unlocked
                        btn.classList.toggle('cursor-not-allowed', !unlocked)
                        btn.classList.toggle('bg-slate-50', !unlocked)
                        btn.classList.toggle('bg-green-50', unlocked)
                        btn.classList.toggle('text-slate-400', !unlocked)
                        btn.classList.toggle('text-green-700', unlocked)
                        btn.classList.toggle('border-slate-200', !unlocked)
                        btn.classList.toggle('border-green-200', unlocked)
                    }
                    if (typeof recSyncBarangayGate === 'function') recSyncBarangayGate()
                    paintOpol(); refresh()
                })
            })

            function paintPhilhealth() {
                philhealthBtns.forEach(function (b) {
                    var on = b.getAttribute('data-philhealth') === (philhealthSelect ? philhealthSelect.value : '')
                    ;['border-green-600', 'bg-green-600', 'text-white'].forEach(function (c) { b.classList.toggle(c, on) })
                    ;['border-slate-200', 'bg-white', 'text-slate-700', 'hover:bg-slate-50'].forEach(function (c) { b.classList.toggle(c, !on) })
                    b.setAttribute('aria-pressed', on ? 'true' : 'false')
                })
            }
            // PhilHealth member? buttons drive the hidden select the main script reads.
            philhealthBtns.forEach(function (b) {
                b.addEventListener('click', function () {
                    if (philhealthSelect) philhealthSelect.value = b.getAttribute('data-philhealth')
                    paintPhilhealth()
                })
            })

            function paintAge() {
                if (!ageOut) return
                var v = birthInput ? birthInput.value : ''
                var d = v ? new Date(v) : null
                if (!d || isNaN(d.getTime()) || d > new Date()) { ageOut.textContent = d && d > new Date() ? 'Birthdate is in the future' : ''; return }
                var now = new Date(), y = now.getFullYear() - d.getFullYear(), m = now.getMonth() - d.getMonth()
                if (m < 0 || (m === 0 && now.getDate() < d.getDate())) { y--; m += 12 }
                if (now.getDate() < d.getDate()) m = (m + 11) % 12
                ageOut.textContent = y >= 1 ? y + (y === 1 ? ' year old' : ' years old') : m + (m === 1 ? ' month old' : ' months old')
            }

            function refresh() {
                var dep = !!(toggle && toggle.checked)
                var opolVal = opolSelect ? String(opolSelect.value || '') : ''
                var fromOpol = opolVal !== ''
                var checks = {
                    parent: !!val('reception_parent_user_id'),
                    name: !!val('reception_patient_firstname') && !!val('reception_patient_lastname'),
                    birthdate: !!val('reception_patient_birthdate'),
                    sex: !!val('reception_patient_sex'),
                    barangay: !!val('reception_patient_barangay_id'),
                    address: !!val('reception_patient_address'),
                    fromOpol: fromOpol
                }
                var required = dep ? ['parent', 'name', 'birthdate', 'sex'] : ['name', 'birthdate', 'sex', 'barangay', 'address', 'fromOpol']
                var barangayNeeded = !dep && opolVal === '1'
                var done = 0
                Object.keys(items).forEach(function (k) {
                    var li = items[k]
                    var needed = required.indexOf(k) !== -1
                    if (k === 'barangay') needed = barangayNeeded
                    var optionalDep = dep && (k === 'barangay' || k === 'address')
                    li.classList.toggle('hidden', !needed && !optionalDep)
                    li.classList.toggle('flex', needed || optionalDep)
                    li.classList.toggle('is-done', checks[k])
                    if (needed && checks[k]) done++
                })
                var denom = dep ? required.length : required.length - (barangayNeeded ? 0 : 1)
                var pct = denom ? Math.round((done / denom) * 100) : 0
                if (bar) bar.style.width = pct + '%'
                if (progressText) progressText.textContent = done >= denom
                    ? 'All required fields are filled in.'
                    : done + ' of ' + denom + ' required fields done.'
                paintAge(); paintSex(); paintOpol(); paintPhilhealth()
                if (typeof recSyncBarangayGate === 'function') recSyncBarangayGate()
            }

            form.addEventListener('input', refresh)
            form.addEventListener('change', refresh)
            setInterval(refresh, 500)

            paintMode(); refresh()
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>