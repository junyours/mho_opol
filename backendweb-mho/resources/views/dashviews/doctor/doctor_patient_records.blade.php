@php
    // Same tokens as the admin Patient Records view so every page reads as one system.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-green-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $btnSoft    = 'inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-green-200 bg-green-50 text-[0.75rem] font-semibold text-green-700 whitespace-nowrap transition-colors hover:bg-green-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:cursor-not-allowed disabled:opacity-60';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $textarea   = 'w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none resize-y';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $readout    = 'text-[0.8rem] text-slate-800 px-3 py-2 min-h-[2.5rem] bg-slate-50/60 border border-line rounded-xl break-words';
    $infoCard   = 'rounded-xl border border-slate-200 bg-white px-4 py-3';
    $infoLabel  = 'text-[0.72rem] font-medium text-slate-500';
    $modalCard  = 'bg-white border border-slate-200/70 rounded-2xl shadow-[0_20px_60px_rgba(15,23,42,0.28)]';
    $closeBtn   = 'shrink-0 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $tabBase    = 'doctor-pr-view-tab shrink-0 whitespace-nowrap h-9 px-3.5 rounded-xl text-[0.78rem] font-semibold border transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $tabOff     = 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
    $tabOn      = 'border-green-600 bg-green-600 text-white';
    $chipBase   = 'doctor-pr-age-filter inline-flex items-center gap-2 h-9 px-3 rounded-xl border text-[0.75rem] font-semibold whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $chipOff    = 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
    $chipOn     = 'border-green-600 bg-green-600 text-white';
    $badgeOff   = 'inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[0.68rem] font-semibold text-slate-700 tabular-nums';
    $badgeOn    = 'inline-flex items-center rounded-full bg-white/20 px-2 py-0.5 text-[0.68rem] font-semibold text-white tabular-nums';
@endphp

<div class="space-y-5">

    {{-- ── Filters ── --}}
    <div class="{{ $cardBase }} p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between mb-4">
            <div>
                <h2 class="text-[0.95rem] font-semibold text-slate-900">Filters</h2>
                <p class="text-xs text-slate-500">Search by name, match a patient from known details, or narrow by age group.</p>
            </div>
            <button type="button" id="doctorPrRefreshBtn" class="{{ $pillBtn }} self-start">
                <x-lucide-refresh-cw class="w-[15px] h-[15px]" />
                Refresh
            </button>
        </div>

        <div id="doctorPrPatientsError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-2 lg:col-span-6 min-w-0">
                <label for="doctor_pr_patients_search" class="{{ $label }}">Search patient name</label>
                <input id="doctor_pr_patients_search" type="text" class="{{ $field }}" placeholder="Search by name (starts with)">
            </div>
            <div class="lg:col-span-2 min-w-0">
                <label for="doctor_pr_sort" class="{{ $label }}">Sort &amp; Filter</label>
                <select id="doctor_pr_sort" class="{{ $field }}">
                    <option value="visit_asc">Last Visit ASC</option>
                    <option value="visit_desc">Last Visit DESC</option>
                </select>
            </div>
            <div class="lg:col-span-2 min-w-0">
                <label for="doctor_pr_residency" class="{{ $label }}">Residency</label>
                <select id="doctor_pr_residency" class="{{ $field }}">
                    <option value="">All</option>
                    <option value="1">Opol resident</option>
                    <option value="0">Outside Opol</option>
                </select>
            </div>
            <div class="lg:col-span-2 min-w-0">
                <button type="button" id="doctorPrMatchBtn" class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                    <x-lucide-user-search class="w-[15px] h-[15px] shrink-0" />
                    Match a patient
                </button>
            </div>
        </div>

        <div id="doctorPrMatchActiveBar" class="hidden mt-3 flex-wrap items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50/60 px-3 py-2">
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <x-lucide-user-search class="w-4 h-4 text-green-700 shrink-0" />
                <span class="text-[0.75rem] font-semibold text-green-800 truncate" id="doctorPrMatchSummary">Deep matching active</span>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="doctorPrMatchEditBtn" class="inline-flex items-center gap-1 h-8 px-2.5 rounded-lg border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700">
                    <x-lucide-pencil class="w-[13px] h-[13px]" />
                    Edit
                </button>
                <button type="button" id="doctorPrMatchExitBtn" title="Clear deep matching and restore search" class="inline-flex items-center gap-1 h-8 px-2.5 rounded-lg border border-red-200 bg-white text-[0.72rem] font-semibold text-red-700 whitespace-nowrap transition-colors hover:bg-red-50">
                    <x-lucide-x class="w-[13px] h-[13px]" />
                    Clear
                </button>
            </div>
        </div>

        <div class="mt-4">
            <div class="{{ $label }}">Age group</div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="{{ $chipBase }} {{ $chipOn }}" data-age-filter="all">
                    All
                    <span id="doctorPrAgeCountAll" class="{{ $badgeOn }}">0</span>
                </button>
                <button type="button" class="{{ $chipBase }} {{ $chipOff }}" data-age-filter="0_5">
                    Infants/Toddlers&nbsp;(0–5)
                    <span id="doctorPrAgeCount0_5" class="{{ $badgeOff }}">0</span>
                </button>
                <button type="button" class="{{ $chipBase }} {{ $chipOff }}" data-age-filter="6_12">
                    School Age&nbsp;(6–12)
                    <span id="doctorPrAgeCount6_12" class="{{ $badgeOff }}">0</span>
                </button>
                <button type="button" class="{{ $chipBase }} {{ $chipOff }}" data-age-filter="13_19">
                    Adolescents&nbsp;(13–19)
                    <span id="doctorPrAgeCount13_19" class="{{ $badgeOff }}">0</span>
                </button>
                <button type="button" class="{{ $chipBase }} {{ $chipOff }}" data-age-filter="20_64">
                    Adults&nbsp;(20–64)
                    <span id="doctorPrAgeCount20_64" class="{{ $badgeOff }}">0</span>
                </button>
                <button type="button" class="{{ $chipBase }} {{ $chipOff }}" data-age-filter="65_up">
                    Senior Citizens&nbsp;(65+)
                    <span id="doctorPrAgeCount65Up" class="{{ $badgeOff }}">0</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── Table ── --}}
    <div class="{{ $cardBase }} overflow-hidden">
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
                <tbody id="doctor_pr_patients_table_body">
                    @for ($i = 0; $i < 10; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3 px-3"><div class="flex items-center gap-3"><span class="skeleton w-9 h-9 rounded-full"></span><span class="skeleton h-3 w-32"></span></div></td>
                        <td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-14"></span></td>
                        <td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-10"></span></td>
                        <td class="py-3 px-3 hidden lg:table-cell"><span class="skeleton h-3 w-20"></span></td>
                        <td class="py-3 px-3 hidden xl:table-cell"><span class="skeleton h-3 w-40"></span></td>
                        <td class="py-3 px-3 hidden sm:table-cell"><span class="skeleton h-3 w-8"></span></td>
                        <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-12"></span></td>
                        <td class="py-3 px-3 hidden md:table-cell"><span class="skeleton h-3 w-14"></span></td>
                        <td class="py-3 px-3"><span class="skeleton h-8 w-40 rounded-lg ml-auto"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        {{-- Same footer as the admin Patient Records table: count on the left,
             page numbers on the right. --}}
        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <span id="doctorPrResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="doctorPrPagination" class="flex items-center gap-1.5 flex-wrap"></div>
        </div>
    </div>
</div>

{{-- ── Match a patient modal ── --}}
<div id="doctorPrMatchModal" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-2xl max-h-[90vh] {{ $modalCard }} flex flex-col">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Match a patient</div>
                <div class="text-[0.75rem] text-slate-500">Fill in any details you know - the closest matches will be returned.</div>
            </div>
            <button type="button" id="doctorPrMatchModalClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>

        <div class="px-5 py-4 overflow-y-auto scrollbar-hidden min-h-0">
            <div id="doctorPrMatchModalError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <label for="doctorPrMatchLastname" class="{{ $label }}">Last name</label>
                    <input type="text" id="doctorPrMatchLastname" class="{{ $field }}" placeholder="e.g. Dela Cruz">
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchFirstname" class="{{ $label }}">First name</label>
                    <input type="text" id="doctorPrMatchFirstname" class="{{ $field }}" placeholder="e.g. Juan">
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchMiddlename" class="{{ $label }}">Middle name</label>
                    <input type="text" id="doctorPrMatchMiddlename" class="{{ $field }}" placeholder="e.g. Santos">
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchSex" class="{{ $label }}">Sex</label>
                    <select id="doctorPrMatchSex" class="{{ $field }}">
                        <option value="">- Any -</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchBirthdate" class="{{ $label }}">Birthdate</label>
                    <input type="date" id="doctorPrMatchBirthdate" class="{{ $field }}">
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchNationality" class="{{ $label }}">Nationality</label>
                    <input type="text" id="doctorPrMatchNationality" class="{{ $field }}" placeholder="e.g. Filipino">
                </div>
                <div class="sm:col-span-2 min-w-0">
                    <label for="doctorPrMatchAddress" class="{{ $label }}">Address</label>
                    <input type="text" id="doctorPrMatchAddress" class="{{ $field }}" placeholder="e.g. Brgy. San Isidro, Lopez, Quezon">
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchPhilhealth" class="{{ $label }}">PHIC / PhilHealth No.</label>
                    <input type="text" id="doctorPrMatchPhilhealth" class="{{ $field }}" placeholder="e.g. 12-345678901-2">
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchEmail" class="{{ $label }}">Email</label>
                    <input type="text" id="doctorPrMatchEmail" class="{{ $field }}" placeholder="e.g. juan@example.com">
                </div>
                <div class="min-w-0">
                    <label for="doctorPrMatchContactNumber" class="{{ $label }}">Contact number</label>
                    <input type="tel" id="doctorPrMatchContactNumber" class="{{ $field }}" placeholder="e.g. +63 917 123 4567">
                </div>
            </div>
        </div>

        <div class="px-5 py-4 border-t border-line flex flex-wrap items-center justify-between gap-2 shrink-0">
            <button type="button" id="doctorPrMatchClearBtn" class="{{ $btnGhost }}">
                <x-lucide-eraser class="w-[14px] h-[14px]" />
                Clear all fields
            </button>
            <button type="button" id="doctorPrMatchSearchBtn" class="{{ $btnPrimary }}">
                <x-lucide-search class="w-[14px] h-[14px]" />
                Search patient
            </button>
        </div>
    </div>
</div>

{{-- ── Patient details modal ── --}}
<div id="doctorPrViewOverlay" class="hidden fixed inset-0 z-[60] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] {{ $modalCard }} flex flex-col">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div id="doctorPrViewTitle" class="text-[0.95rem] font-semibold text-slate-900">Patient Details</div>
                <div id="doctorPrViewSubtitle" class="text-[0.75rem] text-slate-500">View patient profile information.</div>
            </div>
            <button type="button" id="doctorPrViewClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>

        {{-- Hidden while the modal is opened from "Take Vitals", which uses
             this same modal as a vitals-only screen. --}}
        <div id="doctorPrViewTabStrip" class="px-5 py-3 border-b border-line flex items-center gap-1.5 overflow-x-auto scrollbar-hidden shrink-0">
            <button type="button" class="{{ $tabBase }} {{ $tabOn }}" data-view-tab="profile">Profile Info</button>
            <button type="button" class="{{ $tabBase }} {{ $tabOff }}" data-view-tab="verification">Type &amp; Verification</button>
            <button type="button" class="{{ $tabBase }} {{ $tabOff }}" data-view-tab="background">Medical Background</button>
            <button type="button" class="{{ $tabBase }} {{ $tabOff }}" data-view-tab="visits">Visit History</button>
            <button type="button" class="{{ $tabBase }} {{ $tabOff }}" data-view-tab="vitals">Vitals History</button>
            <button type="button" class="{{ $tabBase }} {{ $tabOff }}" data-view-tab="lab">Laboratory History</button>
            <button type="button" id="doctorPrViewTabDependentsBtn" class="{{ $tabBase }} {{ $tabOff }}" data-view-tab="dependents">Dependents</button>
        </div>

        <div id="doctorPrViewBody" class="p-5 overflow-y-auto flex-1 min-h-0">
            {{-- Profile Info Tab --}}
            <div id="doctorPrViewTabProfile" class="doctor-pr-view-tab-content h-[420px] overflow-y-auto">
                {{-- Edit mode toggle --}}
                <div class="flex gap-2 mb-4">
                    <button type="button" id="doctorPrViewEditBtn" class="inline-flex items-center gap-1 h-8 px-1 text-[0.8rem] font-semibold text-green-700 hover:text-green-800 transition-colors">
                        Edit Info
                    </button>
                </div>

                {{-- ===== DISPLAY MODE ===== --}}
                <div id="doctorPrViewProfileDisplay">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-5">
                        <div class="md:col-span-3 space-y-3 min-w-0">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Last name</label>
                                    <div id="prDetailLastname" class="{{ $readout }}">-</div>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ $label }}">First name</label>
                                    <div id="prDetailFirstname" class="{{ $readout }}">-</div>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Middle name</label>
                                    <div id="prDetailMiddlename" class="{{ $readout }}">-</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Sex</label>
                                    <div id="prDetailSex" class="{{ $readout }}">-</div>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Birthdate</label>
                                    <div id="prDetailBirthdate" class="{{ $readout }}">-</div>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Civil status</label>
                                    <div id="prDetailCivilStatus" class="{{ $readout }}">-</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Nationality</label>
                                    <div id="prDetailNationality" class="{{ $readout }}">-</div>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Occupation</label>
                                    <div id="prDetailOccupation" class="{{ $readout }}">-</div>
                                </div>
                            </div>
                            <div>
                                <label class="{{ $label }}">Barangay</label>
                                <div id="prDetailBarangay" class="{{ $readout }}">-</div>
                            </div>
                            <div>
                                <label class="{{ $label }}">Address</label>
                                <div id="prDetailAddress" class="{{ $readout }}">-</div>
                            </div>
                            <hr class="border-line">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="min-w-0">
                                    <label class="{{ $label }}">PHIC Number</label>
                                    <div id="prDetailPhic" class="{{ $readout }}">-</div>
                                </div>
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Emergency contact</label>
                                    <div id="prDetailEmergContact" class="{{ $readout }}">-</div>
                                </div>
                            </div>
                            <div>
                                <label class="{{ $label }}">Emergency contact number</label>
                                <div id="prDetailEmergNumber" class="{{ $readout }}">-</div>
                            </div>
                        </div>
                        <div class="md:col-span-2 min-w-0">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                                <div class="text-[0.8rem] font-semibold text-slate-900 mb-3">Profile photo</div>
                                <div class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                                    <div id="doctorPrViewProfilePic">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    </div>
                                </div>
                                <div class="mt-4 text-left space-y-3">
                                    <div>
                                        <label class="{{ $label }}">Contact number</label>
                                        <div id="prDetailContact" class="{{ $readout }}">-</div>
                                    </div>
                                    <div>
                                        <label class="{{ $label }}">Email</label>
                                        <div id="prDetailEmail" class="{{ $readout }} break-all">-</div>
                                    </div>
                                    <div id="prDetailPortalCard" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                                        <div class="text-[0.72rem] font-medium text-slate-500">Patient portal</div>
                                        <div id="prDetailPortalStatus" class="mt-1 text-[0.82rem] font-semibold">-</div>
                                        <div id="prDetailPortalHint" class="mt-1 text-[0.75rem]">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===== EDIT MODE ===== --}}
                <div id="doctorPrViewProfileEdit" class="hidden">
                    <div id="doctorPrViewEditError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>
                    <form id="doctorPrViewEditForm" class="grid grid-cols-1 md:grid-cols-5 gap-5">
                        <div class="md:col-span-3 space-y-3 min-w-0">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditLastname" class="{{ $label }}">Last name</label>
                                    <input id="doctorPrViewEditLastname" type="text" class="{{ $field }}">
                                </div>
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditFirstname" class="{{ $label }}">First name</label>
                                    <input id="doctorPrViewEditFirstname" type="text" class="{{ $field }}">
                                </div>
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditMiddlename" class="{{ $label }}">Middle name <span class="text-slate-400">(optional)</span></label>
                                    <input id="doctorPrViewEditMiddlename" type="text" class="{{ $field }}" placeholder="N/A">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="min-w-0">
                                    <label class="{{ $label }}">Sex</label>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 h-10">
                                        <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                                            <input type="radio" name="doctorPrViewEditSex" value="Male" class="rounded-full text-green-600 focus:ring-green-500"> Male
                                        </label>
                                        <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                                            <input type="radio" name="doctorPrViewEditSex" value="Female" class="rounded-full text-green-600 focus:ring-green-500"> Female
                                        </label>
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditBirthdate" class="{{ $label }}">Birthdate</label>
                                    <input id="doctorPrViewEditBirthdate" type="date" class="{{ $field }}">
                                </div>
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditCivilStatus" class="{{ $label }}">Civil status</label>
                                    <select id="doctorPrViewEditCivilStatus" class="{{ $field }}">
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
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditNationalitySelect" class="{{ $label }}">Nationality</label>
                                    <div id="doctorPrViewEditNationalityField" class="flex gap-2 min-w-0">
                                        <select id="doctorPrViewEditNationalitySelect" class="{{ $field }}">
                                            <option value="">None</option>
                                            <option value="Filipino">Filipino</option>
                                            <option value="__others__">Other/s specify</option>
                                        </select>
                                        <input id="doctorPrViewEditNationality" type="text" class="hidden w-0 min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="Please specify">
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditOccupation" class="{{ $label }}">Occupation</label>
                                    <input id="doctorPrViewEditOccupation" type="text" class="{{ $field }}">
                                </div>
                            </div>
                            <div>
                                <label for="doctorPrViewEditAddress" class="{{ $label }}">Address</label>
                                <textarea id="doctorPrViewEditAddress" rows="3" class="{{ $textarea }}" placeholder="Street, barangay, municipality"></textarea>
                            </div>
                            <hr class="border-line">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditPhilhealth" class="{{ $label }}">PHIC Number</label>
                                    <input id="doctorPrViewEditPhilhealth" type="text" class="{{ $field }}" placeholder="01-234567890-1" maxlength="14">
                                </div>
                                <div class="min-w-0">
                                    <label for="doctorPrViewEditEmergencyContact" class="{{ $label }}">Emergency contact</label>
                                    <input id="doctorPrViewEditEmergencyContact" type="text" class="{{ $field }}">
                                </div>
                            </div>
                            <div>
                                <label for="doctorPrViewEditEmergencyContactNumber" class="{{ $label }}">Emergency contact number</label>
                                <input id="doctorPrViewEditEmergencyContactNumber" type="tel" inputmode="tel" class="{{ $field }}" placeholder="+63 917 555 0123" maxlength="18">
                            </div>
                        </div>
                        <div class="md:col-span-2 min-w-0">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                                <div class="text-[0.8rem] font-semibold text-slate-900 mb-3">Profile photo</div>
                                <div id="doctorPrViewEditProfilePreview" class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </div>
                                <div class="mt-3">
                                    <label for="doctorPrViewEditProfileUpload" class="{{ $btnSoft }} cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        Upload photo
                                    </label>
                                    <input id="doctorPrViewEditProfileUpload" type="file" accept="image/*" class="hidden">
                                </div>
                                <div class="mt-4 text-left space-y-3">
                                    <div>
                                        <label for="doctorPrViewEditContact" class="{{ $label }}">Contact number</label>
                                        <input id="doctorPrViewEditContact" type="tel" inputmode="tel" class="{{ $field }}" placeholder="+63 917 555 0123" maxlength="18">
                                    </div>
                                    <div>
                                        <label for="doctorPrViewEditEmail" class="{{ $label }}">Email</label>
                                        <input id="doctorPrViewEditEmail" type="email" class="{{ $field }}" placeholder="Email address">
                                        <div class="mt-1 text-[0.72rem] text-slate-400">Optional until the patient portal is activated.</div>
                                    </div>
                                    <div id="doctorPrViewPortalCard" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                                        <div class="text-[0.72rem] font-medium text-slate-500">Patient portal</div>
                                        <div id="doctorPrViewPortalStatus" class="mt-1 text-[0.82rem] font-semibold">-</div>
                                        <div id="doctorPrViewPortalHint" class="mt-1 text-[0.75rem]">-</div>
                                        <button type="button" id="doctorPrViewActivatePortalBtn" class="{{ $btnSoft }} mt-3 w-full">
                                            <span id="doctorPrViewActivatePortalSpinner" class="hidden w-3.5 h-3.5 border-2 border-green-300 border-t-green-700 rounded-full animate-spin"></span>
                                            <span id="doctorPrViewActivatePortalLabel">Activate Patient Portal</span>
                                        </button>
                                        <button type="button" id="doctorPrViewResendCredentialsBtn" class="mt-2 hidden w-full items-center justify-center gap-2 h-9 rounded-xl border border-amber-200 bg-amber-50 px-3 text-[0.75rem] font-semibold text-amber-700 whitespace-nowrap transition-colors hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-60">
                                            <span id="doctorPrViewResendCredentialsSpinner" class="hidden w-3.5 h-3.5 border-2 border-amber-300 border-t-amber-700 rounded-full animate-spin"></span>
                                            <span id="doctorPrViewResendCredentialsLabel">Resend Credentials</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="md:col-span-5 flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-line">
                            <button type="button" id="doctorPrViewEditCancel" class="{{ $btnGhost }}">Cancel</button>
                            <button type="submit" id="doctorPrViewEditSave" class="{{ $btnPrimary }}">
                                <span id="doctorPrViewEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                <span id="doctorPrViewEditSaveLabel">Save changes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Type & Verification Tab --}}
            <div id="doctorPrViewTabVerification" class="hidden doctor-pr-view-tab-content min-h-[420px]">
                <div class="space-y-3">
                    <div class="{{ $infoCard }}">
                        <div class="{{ $infoLabel }}">Verification status</div>
                        <div id="doctorPrViewVerificationStatus" class="text-[0.85rem] font-semibold text-slate-800 mt-1">-</div>
                    </div>
                    <div class="{{ $infoCard }}">
                        <div class="{{ $infoLabel }}">Patient type</div>
                        <div id="doctorPrViewPatientType" class="text-[0.85rem] font-semibold text-slate-800 mt-1">-</div>
                    </div>
                    <div class="{{ $infoCard }}">
                        <div class="{{ $infoLabel }}">Verification ID</div>
                        <div id="doctorPrViewVerificationId" class="text-[0.85rem] font-semibold text-slate-800 mt-1">-</div>
                    </div>
                </div>
            </div>

            {{-- Medical Background Tab --}}
            <div id="doctorPrViewTabBackground" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            {{-- Visit History Tab --}}
            <div id="doctorPrViewTabVisits" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            {{-- Vitals History Tab --}}
            <div id="doctorPrViewTabVitals" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            {{-- Laboratory History Tab --}}
            <div id="doctorPrViewTabLab" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
            {{-- Dependents Tab --}}
            <div id="doctorPrViewTabDependents" class="hidden doctor-pr-view-tab-content min-h-[420px]"></div>
        </div>
    </div>
</div>

{{-- Lab Result Preview Modal --}}
<div id="prLabResultModal" class="hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Laboratory result</div>
                <div id="prLabResultSubtitle" class="text-[0.75rem] text-slate-500">Laboratory result preview.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="prLabResultPrintBtn" class="{{ $btnPrimary }}">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="prLabResultCloseBtn" class="{{ $pillBtn }}">Close</button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="prLabResultIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

{{-- Prescription Receipt Modal --}}
<div id="prRxReceiptModal" class="hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shrink-0">
            <div>
                <div id="prRxReceiptTitle" class="text-[0.95rem] font-semibold text-slate-900">Prescription Receipt</div>
                <div id="prRxReceiptSubtitle" class="text-[0.75rem] text-slate-500">Printable prescription slip.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="prRxReceiptPrintBtn" class="{{ $btnPrimary }}">
                    <x-lucide-printer class="w-4 h-4" />
                    Print / PDF
                </button>
                <button type="button" id="prRxReceiptCloseBtn" class="{{ $pillBtn }}">Close</button>
            </div>
        </div>
        <div class="flex-1 min-h-0 bg-slate-50">
            <iframe id="prRxReceiptIframe" src="" class="w-full h-full border-0" style="min-height: 70vh;"></iframe>
        </div>
    </div>
</div>

@php
    // Filing a referral is the referring physician's job, so the action is gated
    // on the signed-in account; other roles only ever read the register.
    //
    // The dashboard shell can render this section with no server-side user (the
    // page ships as a guest shell that the client hydrates with its bearer
    // token), so the role falls back to the shell's $role. Without that
    // fallback auth()->user() is null, the modal markup is dropped entirely and
    // the "Refer patient" button ends up with no dialog to open.
    $prReferralAccount = auth()->user();
    $prCanFileReferral = strtolower((string) ($prReferralAccount->role ?? ($role ?? 'doctor'))) === 'doctor';
@endphp

@if ($prCanFileReferral)
{{-- Create Referral Modal - filed straight from a patient row, so no
     consultation has to be picked first. --}}
<div id="prReferralModal" class="hidden fixed inset-0 z-[95] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[85vh] {{ $modalCard }} flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
            <div>
                <div class="text-[0.95rem] font-semibold text-slate-900">Create Referral</div>
                <div class="text-[0.75rem] text-slate-500 mt-0.5">Refer this patient to another facility.</div>
            </div>
            <button type="button" id="prReferralClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-5 py-4 space-y-3 scrollbar-hidden">
            <div class="rounded-xl border border-green-100 bg-green-50/60 px-3 py-2.5">
                <div class="text-[0.68rem] uppercase tracking-widest text-green-700 mb-1">Patient</div>
                <div id="prReferralPatient" class="text-[0.85rem] font-semibold text-slate-900">-</div>
                <div class="text-[0.72rem] text-slate-500 mt-0.5">No consultation attached - the referral is filed on the patient's chart.</div>
            </div>

            <div>
                <label for="prReferralHospital" class="block text-[0.75rem] font-medium text-slate-700 mb-1">Destination hospital <span class="text-red-500">*</span></label>
                <input id="prReferralHospital" type="text" maxlength="150" placeholder="e.g. Northern Mindanao Medical Center" class="{{ $field }}">
            </div>

            <div>
                <label for="prReferralDepartment" class="block text-[0.75rem] font-medium text-slate-700 mb-1">Destination department <span class="text-red-500">*</span></label>
                <input id="prReferralDepartment" type="text" maxlength="150" placeholder="e.g. Cardiology" class="{{ $field }}">
            </div>

            <div>
                <label for="prReferralUrgency" class="block text-[0.75rem] font-medium text-slate-700 mb-1">Urgency level <span class="text-red-500">*</span></label>
                <select id="prReferralUrgency" class="{{ $field }}">
                    <option value="routine">Routine</option>
                    <option value="urgent">Urgent</option>
                    <option value="stat">Stat / Emergency</option>
                </select>
            </div>

            <div>
                <label for="prReferralReason" class="block text-[0.75rem] font-medium text-slate-700 mb-1">Reason for referral / clinical summary <span class="text-red-500">*</span></label>
                <textarea id="prReferralReason" rows="5" placeholder="Working diagnosis, relevant findings, and what the receiving facility should do next." class="{{ $textarea }}"></textarea>
            </div>

            <div id="prReferralFeedback" class="hidden rounded-lg border px-3 py-2 text-[0.75rem]"></div>
        </div>

        <div class="px-5 py-4 border-t border-line flex items-center justify-end gap-2 shrink-0">
            <button type="button" id="prReferralCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="prReferralSave" class="{{ $btnPrimary }}">Create Referral</button>
        </div>
    </div>
</div>
@endif

{{-- Visit Details Modal --}}
<div id="doctorVisitDetailOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto {{ $modalCard }}">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3 sticky top-0 bg-white z-10">
            <div class="min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Visit details</div>
                <div id="doctorVisitDetailSubtitle" class="text-[0.75rem] text-slate-500">Appointment and clinical information.</div>
            </div>
            <button type="button" id="doctorVisitDetailClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>
        <div class="p-5 space-y-3" id="doctorVisitDetailBody">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="{{ $infoCard }} min-w-0">
                    <div class="{{ $infoLabel }}">Appointment date</div>
                    <div id="doctorVisitDetailDate" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
                <div class="{{ $infoCard }} min-w-0">
                    <div class="{{ $infoLabel }}">Doctor</div>
                    <div id="doctorVisitDetailDoctor" class="text-[0.82rem] font-semibold text-slate-800 mt-1 break-words">-</div>
                </div>
            </div>
            <div class="{{ $infoCard }}">
                <div class="{{ $infoLabel }}">Services inquired</div>
                <div id="doctorVisitDetailServices" class="text-[0.8rem] text-slate-700 mt-1">-</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="{{ $infoCard }} min-w-0">
                    <div class="{{ $infoLabel }}">Fees</div>
                    <div id="doctorVisitDetailFees" class="text-[0.82rem] font-semibold text-slate-800 mt-1 tabular-nums">-</div>
                </div>
                <div class="{{ $infoCard }} min-w-0">
                    <div class="{{ $infoLabel }}">Payment status</div>
                    <div id="doctorVisitDetailPayment" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="{{ $infoCard }} min-w-0">
                    <div class="{{ $infoLabel }}">Status</div>
                    <div id="doctorVisitDetailStatus" class="mt-1">-</div>
                </div>
                <div class="{{ $infoCard }} min-w-0">
                    <div class="{{ $infoLabel }}">Appointment type</div>
                    <div id="doctorVisitDetailApptType" class="text-[0.82rem] font-semibold text-slate-800 mt-1">-</div>
                </div>
            </div>
            <div class="{{ $infoCard }}">
                <div class="{{ $infoLabel }}">Diagnosis</div>
                <div id="doctorVisitDetailDiagnosis" class="text-[0.8rem] text-slate-700 mt-1 break-words">-</div>
            </div>
            <div class="{{ $infoCard }}">
                <div class="{{ $infoLabel }}">Treatment notes</div>
                <div id="doctorVisitDetailTreatment" class="text-[0.8rem] text-slate-700 mt-1 break-words">-</div>
            </div>
            <div class="{{ $infoCard }}">
                <div class="{{ $infoLabel }}">Prescriptions</div>
                <div id="doctorVisitDetailPrescriptions" class="text-[0.8rem] text-slate-700 mt-1 break-words">-</div>
            </div>
            <div class="{{ $infoCard }}">
                <div class="{{ $infoLabel }}">Laboratory</div>
                <div id="doctorVisitDetailLabFindings" class="text-[0.8rem] text-slate-700 mt-1 break-words">-</div>
            </div>
        </div>
    </div>
</div>

{{-- Legacy "Edit patient info" modal --}}
<div id="doctorPrEditOverlay" class="hidden fixed inset-0 z-[60] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-4xl max-h-[90vh] overflow-y-auto {{ $modalCard }}">
        <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Edit patient info</div>
                <div id="doctorPrEditSubtitle" class="text-[0.75rem] text-slate-500">Update patient profile information.</div>
            </div>
            <button type="button" id="doctorPrEditClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[18px] h-[18px]" />
            </button>
        </div>
        <div class="p-5">
            <div id="doctorPrEditError" class="hidden mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700"></div>
            <form id="doctorPrEditForm" class="grid grid-cols-1 md:grid-cols-5 gap-5">
                <div class="md:col-span-3 space-y-3 min-w-0">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="min-w-0">
                            <label for="doctorPrEditLastname" class="{{ $label }}">Last name</label>
                            <input id="doctorPrEditLastname" type="text" class="{{ $field }}">
                        </div>
                        <div class="min-w-0">
                            <label for="doctorPrEditFirstname" class="{{ $label }}">First name</label>
                            <input id="doctorPrEditFirstname" type="text" class="{{ $field }}">
                        </div>
                        <div class="min-w-0">
                            <label for="doctorPrEditMiddlename" class="{{ $label }}">Middle name <span class="text-slate-400">(optional)</span></label>
                            <input id="doctorPrEditMiddlename" type="text" class="{{ $field }}" placeholder="N/A">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="min-w-0">
                            <label class="{{ $label }}">Sex</label>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 h-10">
                                <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                                    <input type="radio" name="doctorPrEditSex" value="Male" class="rounded-full text-green-600 focus:ring-green-500"> Male
                                </label>
                                <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                                    <input type="radio" name="doctorPrEditSex" value="Female" class="rounded-full text-green-600 focus:ring-green-500"> Female
                                </label>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="doctorPrEditBirthdate" class="{{ $label }}">Birthdate</label>
                            <input id="doctorPrEditBirthdate" type="date" class="{{ $field }}">
                        </div>
                        <div class="min-w-0">
                            <label for="doctorPrEditCivilStatus" class="{{ $label }}">Civil status</label>
                            <select id="doctorPrEditCivilStatus" class="{{ $field }}">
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
                        <div class="min-w-0">
                            <label for="doctorPrEditNationalitySelect" class="{{ $label }}">Nationality</label>
                            <div id="doctorPrEditNationalityField" class="flex gap-2 min-w-0">
                                <select id="doctorPrEditNationalitySelect" class="{{ $field }}">
                                    <option value="">None</option>
                                    <option value="Filipino">Filipino</option>
                                    <option value="__others__">Other/s specify</option>
                                </select>
                                <input id="doctorPrEditNationality" type="text" class="hidden w-0 min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="Please specify">
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="doctorPrEditOccupation" class="{{ $label }}">Occupation</label>
                            <input id="doctorPrEditOccupation" type="text" class="{{ $field }}">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[0.7rem] text-slate-600 mb-1">From Opol? <span class="text-red-500">*</span></label>
                        <div class="flex gap-2" role="group" aria-labelledby="doctorPrEditFromOpolLabel">
                            <button type="button" id="doctorPrEditFromOpolYes" class="flex-1 rounded-lg border px-3 py-2 text-xs font-semibold transition-colors">Yes</button>
                            <button type="button" id="doctorPrEditFromOpolNo" class="flex-1 rounded-lg border px-3 py-2 text-xs font-semibold transition-colors">No</button>
                        </div>
                    </div>
                    <div>
                        <label for="doctorPrEditAddress" class="{{ $label }}">Address</label>
                        <textarea id="doctorPrEditAddress" rows="3" class="{{ $textarea }}" placeholder="Street, barangay, municipality"></textarea>
                    </div>
                    <hr class="border-line">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label for="doctorPrEditPhilhealth" class="{{ $label }}">PHIC Number</label>
                            <input id="doctorPrEditPhilhealth" type="text" class="{{ $field }}" placeholder="01-234567890-1" maxlength="14">
                        </div>
                        <div class="min-w-0">
                            <label for="doctorPrEditEmergencyContact" class="{{ $label }}">Emergency contact</label>
                            <input id="doctorPrEditEmergencyContact" type="text" class="{{ $field }}">
                        </div>
                    </div>
                    <div>
                        <label for="doctorPrEditEmergencyContactNumber" class="{{ $label }}">Emergency contact number</label>
                        <input id="doctorPrEditEmergencyContactNumber" type="tel" inputmode="tel" class="{{ $field }}" placeholder="+63 917 555 0123" maxlength="18">
                    </div>
                </div>
                <div class="md:col-span-2 min-w-0">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">
                        <div class="text-[0.8rem] font-semibold text-slate-900 mb-3">Profile photo</div>
                        <div id="doctorPrEditProfilePreview" class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <div class="mt-3">
                            <label for="doctorPrEditProfileUpload" class="{{ $btnSoft }} cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Upload photo
                            </label>
                            <input id="doctorPrEditProfileUpload" type="file" accept="image/*" class="hidden">
                        </div>
                        <div class="mt-4 text-left">
                            <label for="doctorPrEditContact" class="{{ $label }}">Contact number</label>
                            <input id="doctorPrEditContact" type="tel" inputmode="tel" class="{{ $field }}" placeholder="+63 917 555 0123" maxlength="18">
                        </div>
                    </div>
                </div>
                <div class="md:col-span-5 flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-line">
                    <button type="button" id="doctorPrEditCancel" class="{{ $btnGhost }}">Cancel</button>
                    <button type="submit" id="doctorPrEditSave" class="{{ $btnPrimary }}">
                        <span id="doctorPrEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span id="doctorPrEditSaveLabel">Save changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="doctorPrEditConfirmOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-sm {{ $modalCard }} p-5">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 shrink-0 rounded-[9px] bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-700">
                <x-lucide-info class="w-[18px] h-[18px]" />
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Confirm</div>
                <div id="doctorPrEditConfirmMessage" class="text-[0.8rem] text-slate-600 mt-0.5">Are you sure?</div>
                <div id="doctorPrEditConfirmDetails" class="mt-2"></div>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <button type="button" id="doctorPrEditConfirmCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="doctorPrEditConfirmOk" class="{{ $btnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

<!-- Resend Credentials Confirm Modal -->
<div id="doctorPrResendOverlay" class="hidden fixed inset-0 z-[91] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4 transition-all duration-200">
    <div class="w-full max-w-md {{ $modalCard }} overflow-hidden">
        <div class="px-5 pt-5 pb-4 border-b border-line">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 shrink-0 rounded-[9px] bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600">
                    <x-lucide-refresh-cw class="w-5 h-5" />
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-[0.95rem] font-semibold text-slate-900">Reset &amp; resend credentials</h3>
                    <p class="text-xs text-slate-500 mt-0.5">A new temporary password will be emailed to the patient.</p>
                </div>
            </div>
        </div>
        <div class="px-5 py-4">
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 flex items-start gap-2.5">
                <x-lucide-alert-circle class="w-4 h-4 mt-0.5 text-amber-600 shrink-0" />
                <p class="text-[0.82rem] text-amber-800 leading-relaxed">Are you sure you want to <span class="font-semibold">reset and resend credentials</span>? The patient's current password will stop working and a new temporary one will be emailed.</p>
            </div>
            <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-left">
                <div class="text-[0.72rem] font-medium text-slate-500">Email</div>
                <div id="doctorPrResendEmail" class="text-[0.82rem] font-semibold text-slate-800 break-all">-</div>
            </div>
        </div>
        <div class="px-5 py-4 bg-slate-50/50 border-t border-line">
            <div class="flex flex-wrap items-center justify-end gap-2.5">
                <button type="button" id="doctorPrResendCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="doctorPrResendOk" class="inline-flex items-center justify-center h-9 px-4 rounded-xl bg-amber-600 text-[0.78rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-amber-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/50 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-amber-600" disabled>
                    <span id="doctorPrResendOkLabel">Confirm Reset</span>
                </button>
            </div>
        </div>
    </div>
</div>

<div id="doctorPrTabDrawer" class="fixed top-0 right-0 md:right-[560px] z-[49] h-full w-full max-w-[480px] bg-white border-l border-slate-200 shadow-xl hidden">
    <div class="h-full flex flex-col">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-line shrink-0">
            <div class="min-w-0">
                <div class="text-[0.72rem] font-medium text-slate-500">Patient records</div>
                <div id="doctorPrTabDrawerTitle" class="text-[0.85rem] font-semibold text-slate-900 mt-0.5 truncate">Medical background</div>
            </div>
            <button type="button" id="doctorPrTabDrawerClose" aria-label="Close" class="{{ $closeBtn }}">
                <x-lucide-x class="w-[16px] h-[16px]" />
            </button>
        </div>
        <div id="doctorPrTabDrawerBody" class="flex-1 overflow-y-auto p-4 scrollbar-hidden">
            <div class="text-center text-[0.78rem] text-slate-400 py-8">Select a tab to view records.</div>
        </div>
    </div>
</div>

{{-- ===== GENERATE PATIENT RECORDS REPORT MODAL ===== --}}
<div id="doctorPrReportModal" class="hidden fixed inset-0 z-[90] bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6 overflow-y-auto">
    <div class="min-h-full flex items-center justify-center">
        <div id="doctorPrReportModalCard" class="w-full max-w-lg {{ $modalCard }} transition-all duration-200">
            <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                <div class="min-w-0">
                    <h3 id="doctorPrReportModalTitle" class="text-[0.95rem] font-semibold text-slate-900">Generate patient medical record</h3>
                    <p id="doctorPrReportModalSubtitle" class="mt-1 text-[0.78rem] text-slate-500">Choose a single date or a custom date range, then generate a report preview inside this window.</p>
                </div>
                <button type="button" id="doctorPrReportModalCloseBtn" aria-label="Close" class="{{ $closeBtn }}">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            </div>

            <div id="doctorPrReportModalForm" class="px-5 py-4 space-y-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                    <div class="text-[0.72rem] font-medium text-slate-500">Patient</div>
                    <div id="doctorPrReportPatientName" class="text-[0.85rem] font-semibold text-slate-800 mt-0.5 break-words">-</div>
                </div>

                <div id="doctorPrReportFormFields">
                    <label for="doctorPrReportType" class="{{ $label }}">Report type</label>
                    <select id="doctorPrReportType" class="{{ $field }}">
                        <option value="date">Single date</option>
                        <option value="range">Date range</option>
                    </select>
                </div>

                <div id="doctorPrReportSingleDateWrap">
                    <label for="doctorPrReportDate" class="{{ $label }}">Date</label>
                    <input id="doctorPrReportDate" type="date" class="{{ $field }}">
                </div>

                <div id="doctorPrReportRangeWrap" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="min-w-0">
                        <label for="doctorPrReportStartDate" class="{{ $label }}">Starting date</label>
                        <input id="doctorPrReportStartDate" type="date" class="{{ $field }}">
                    </div>
                    <div class="min-w-0">
                        <label for="doctorPrReportEndDate" class="{{ $label }}">End date</label>
                        <input id="doctorPrReportEndDate" type="date" class="{{ $field }}">
                    </div>
                </div>

                <div id="doctorPrReportFeedback" class="hidden rounded-xl border px-3 py-2 text-[0.78rem]"></div>
            </div>

            <div id="doctorPrReportPreviewWrap" class="hidden px-5 py-4">
                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                    <iframe id="doctorPrReportPreviewFrame" title="Patient medical record preview" class="block w-full h-[68vh] bg-white"></iframe>
                </div>
            </div>

            <div id="doctorPrReportInitialActions" class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4">
                <button type="button" id="doctorPrReportCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="doctorPrReportSubmitBtn" class="{{ $btnPrimary }}">Generate Report</button>
            </div>

            <div id="doctorPrReportPreviewActions" class="hidden flex-wrap items-center justify-between gap-2 border-t border-line px-5 py-4">
                <button type="button" id="doctorPrReportResetBtn" class="{{ $btnGhost }}">Generate Another Report</button>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="doctorPrReportPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                    <button type="button" id="doctorPrReportPrintBtn" class="{{ $btnPrimary }}">Download / Print</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
        var apiBaseUrl = "{{ request()->getBasePath() }}/api"
        var defaultProfilePicHtml = '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>'
        var patientsError = document.getElementById('doctorPrPatientsError')
        var patientsSearch = document.getElementById('doctor_pr_patients_search')
        var sortSelect = document.getElementById('doctor_pr_sort')
        var residencySelect = document.getElementById('doctor_pr_residency')
        var patientsTableBody = document.getElementById('doctor_pr_patients_table_body')
        var pagination = document.getElementById('doctorPrPagination')
        var resultCount = document.getElementById('doctorPrResultCount')
        var patientRows = []
        var patientMeta = { current_page: 1, last_page: 1, total: 0, per_page: 15 }
        var patientAgeCounts = null
        var currentPage = 1

        var activeAgeFilter = 'all'
        var ageFilterButtons = Array.prototype.slice.call(document.querySelectorAll('.doctor-pr-age-filter'))
        var ageCountAll = document.getElementById('doctorPrAgeCountAll')
        var ageCount0_5 = document.getElementById('doctorPrAgeCount0_5')
        var ageCount6_12 = document.getElementById('doctorPrAgeCount6_12')
        var ageCount13_19 = document.getElementById('doctorPrAgeCount13_19')
        var ageCount20_64 = document.getElementById('doctorPrAgeCount20_64')
        var ageCount65Up = document.getElementById('doctorPrAgeCount65Up')

        // Deep patient matching state
        var doctorPrMatchState = { active: false, criteria: {} }
        var doctorPrMatchBtn = document.getElementById('doctorPrMatchBtn')
        var doctorPrMatchModal = document.getElementById('doctorPrMatchModal')
        var doctorPrMatchModalClose = document.getElementById('doctorPrMatchModalClose')
        var doctorPrMatchModalError = document.getElementById('doctorPrMatchModalError')
        var doctorPrMatchLastname = document.getElementById('doctorPrMatchLastname')
        var doctorPrMatchFirstname = document.getElementById('doctorPrMatchFirstname')
        var doctorPrMatchMiddlename = document.getElementById('doctorPrMatchMiddlename')
        var doctorPrMatchSex = document.getElementById('doctorPrMatchSex')
        var doctorPrMatchBirthdate = document.getElementById('doctorPrMatchBirthdate')
        var doctorPrMatchNationality = document.getElementById('doctorPrMatchNationality')
        var doctorPrMatchAddress = document.getElementById('doctorPrMatchAddress')
        var doctorPrMatchPhilhealth = document.getElementById('doctorPrMatchPhilhealth')
        var doctorPrMatchEmail = document.getElementById('doctorPrMatchEmail')
        var doctorPrMatchContactNumber = document.getElementById('doctorPrMatchContactNumber')
        var doctorPrMatchClearBtn = document.getElementById('doctorPrMatchClearBtn')
        var doctorPrMatchSearchBtn = document.getElementById('doctorPrMatchSearchBtn')
        var doctorPrMatchActiveBar = document.getElementById('doctorPrMatchActiveBar')
        var doctorPrMatchSummary = document.getElementById('doctorPrMatchSummary')
        var doctorPrMatchEditBtn = document.getElementById('doctorPrMatchEditBtn')
        var doctorPrMatchExitBtn = document.getElementById('doctorPrMatchExitBtn')

        var viewOverlay = document.getElementById('doctorPrViewOverlay')
        var viewClose = document.getElementById('doctorPrViewClose')
        var viewProfilePic = document.getElementById('doctorPrViewProfilePic')
        var viewEditBtn = document.getElementById('doctorPrViewEditBtn')
        var viewTabButtons = Array.prototype.slice.call(document.querySelectorAll('.doctor-pr-view-tab'))
        var viewTabContents = {}
        document.querySelectorAll('.doctor-pr-view-tab-content').forEach(function (el) {
            var id = el.getAttribute('id') || ''
            var key = id.replace('doctorPrViewTab', '').toLowerCase()
            viewTabContents[key] = el
        })
        var prDetailFirstname = document.getElementById('prDetailFirstname')
        var prDetailMiddlename = document.getElementById('prDetailMiddlename')
        var prDetailLastname = document.getElementById('prDetailLastname')
        var prDetailBirthdate = document.getElementById('prDetailBirthdate')
        var prDetailAddress = document.getElementById('prDetailAddress')
        var prDetailBarangay = document.getElementById('prDetailBarangay')
        var prDetailSex = document.getElementById('prDetailSex')
        var prDetailCivilStatus = document.getElementById('prDetailCivilStatus')
        var prDetailNationality = document.getElementById('prDetailNationality')
        var prDetailContact = document.getElementById('prDetailContact')
        var prDetailEmail = document.getElementById('prDetailEmail')
        var prDetailPortalCard = document.getElementById('prDetailPortalCard')
        var prDetailPortalStatus = document.getElementById('prDetailPortalStatus')
        var prDetailPortalHint = document.getElementById('prDetailPortalHint')
        var prDetailPhic = document.getElementById('prDetailPhic')
        var prDetailOccupation = document.getElementById('prDetailOccupation')
        var prDetailEmergContact = document.getElementById('prDetailEmergContact')
        var prDetailEmergNumber = document.getElementById('prDetailEmergNumber')
        var viewVerificationStatus = document.getElementById('doctorPrViewVerificationStatus')
        var viewPatientType = document.getElementById('doctorPrViewPatientType')
        var viewVerificationId = document.getElementById('doctorPrViewVerificationId')

        var medBgEditingId = null
        var vitalEditingId = null
        var currentViewTab = 'profile'

        var patientEditOverlay = document.getElementById('doctorPrEditOverlay')
        var patientEditClose = document.getElementById('doctorPrEditClose')
        var patientEditCancel = document.getElementById('doctorPrEditCancel')
        var patientEditForm = document.getElementById('doctorPrEditForm')
        var patientEditError = document.getElementById('doctorPrEditError')
        var patientEditSubtitle = document.getElementById('doctorPrEditSubtitle')
        var patientEditFirstname = document.getElementById('doctorPrEditFirstname')
        var patientEditMiddlename = document.getElementById('doctorPrEditMiddlename')
        var patientEditLastname = document.getElementById('doctorPrEditLastname')
        var patientEditSexMale = document.querySelector('input[name="doctorPrEditSex"][value="Male"]')
        var patientEditSexFemale = document.querySelector('input[name="doctorPrEditSex"][value="Female"]')
        var patientEditBirthdate = document.getElementById('doctorPrEditBirthdate')
        var patientEditCivilStatus = document.getElementById('doctorPrEditCivilStatus')
        var patientEditNationalitySelect = document.getElementById('doctorPrEditNationalitySelect')
        var patientEditNationality = document.getElementById('doctorPrEditNationality')
        var patientEditNationalityField = document.getElementById('doctorPrEditNationalityField')
        var patientEditAddress = document.getElementById('doctorPrEditAddress')
        var patientEditFromOpolYes = document.getElementById('doctorPrEditFromOpolYes')
        var patientEditFromOpolNo = document.getElementById('doctorPrEditFromOpolNo')
        var patientEditContact = document.getElementById('doctorPrEditContact')
        var patientEditPhilhealth = document.getElementById('doctorPrEditPhilhealth')
        var patientEditOccupation = document.getElementById('doctorPrEditOccupation')
        var patientEditEmergencyContact = document.getElementById('doctorPrEditEmergencyContact')
        var patientEditEmergencyContactNumber = document.getElementById('doctorPrEditEmergencyContactNumber')
        var patientEditProfileUpload = document.getElementById('doctorPrEditProfileUpload')
        var patientEditProfilePreview = document.getElementById('doctorPrEditProfilePreview')
        var patientEditSave = document.getElementById('doctorPrEditSave')
        var patientEditSpinner = document.getElementById('doctorPrEditSpinner')
        var patientEditSaveLabel = document.getElementById('doctorPrEditSaveLabel')

        var doctorViewPortalCard = document.getElementById('doctorPrViewPortalCard')
        var doctorViewPortalStatus = document.getElementById('doctorPrViewPortalStatus')
        var doctorViewPortalHint = document.getElementById('doctorPrViewPortalHint')
        var doctorViewActivatePortalBtn = document.getElementById('doctorPrViewActivatePortalBtn')
        var doctorViewActivatePortalSpinner = document.getElementById('doctorPrViewActivatePortalSpinner')
        var doctorViewActivatePortalLabel = document.getElementById('doctorPrViewActivatePortalLabel')
        var doctorViewResendBtn = document.getElementById('doctorPrViewResendCredentialsBtn')
        var doctorViewResendSpinner = document.getElementById('doctorPrViewResendCredentialsSpinner')
        var doctorViewResendLabel = document.getElementById('doctorPrViewResendCredentialsLabel')

        var doctorResendOverlay = document.getElementById('doctorPrResendOverlay')
        var doctorResendEmail = document.getElementById('doctorPrResendEmail')
        var doctorResendOkBtn = document.getElementById('doctorPrResendOk')
        var doctorResendOkLabel = document.getElementById('doctorPrResendOkLabel')
        var doctorResendCancelBtn = document.getElementById('doctorPrResendCancel')

        var patientEditConfirmOverlay = document.getElementById('doctorPrEditConfirmOverlay')
        var patientEditConfirmMessage = document.getElementById('doctorPrEditConfirmMessage')
        var patientEditConfirmOk = document.getElementById('doctorPrEditConfirmOk')
        var patientEditConfirmCancel = document.getElementById('doctorPrEditConfirmCancel')
        var patientEditConfirmResolver = null
        var editingPatientId = null

        var tabDrawer = document.getElementById('doctorPrTabDrawer')
        var tabDrawerTitle = document.getElementById('doctorPrTabDrawerTitle')
        var tabDrawerBody = document.getElementById('doctorPrTabDrawerBody')
        var tabDrawerClose = document.getElementById('doctorPrTabDrawerClose')
        var viewTabStrip = document.getElementById('doctorPrViewTabStrip')

        var cachedMedBgRows = null
        var cachedVisitRows = null
        var cachedVitalRows = null
        var cachedLabRows = null
        // Client-side filter state for the data-driven tabs
        var labFilterDept = ''
        var labFilterFrom = ''
        var labFilterTo = ''
        var visitFilterFrom = ''
        var visitFilterTo = ''
        var medBgFilterFrom = ''
        var medBgFilterTo = ''
        var vitalFilterFrom = ''
        var vitalFilterTo = ''
        var cachedDependentRows = null
        var cachedParentData = null
        var currentPatientId = null
        // True while the Patient Details modal was opened from the "Take
        // Vitals" action: the other tabs are hidden so it is purely the
        // vitals screen.
        var vitalsOnlyModal = false
        var activeDependentRecord = null
        var activeDependentTab = 'background'
        var activeDependentMedBgRows = null
        var activeDependentVisitRows = null
        var activeDependentVitalRows = null
        var activeDependentVerification = null

        function escapeHtml(text) {
            return String(text || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function showInlineBox(el, message) {
            if (!el) return
            el.textContent = message || ''
            el.classList.toggle('hidden', !message)
        }

        function showPatientEditError(message) {
            showInlineBox(patientEditError, message)
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function showPatientEditSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function categoryLabel(key) {
            var k = String(key || '')
            if (k === 'allergy_food') return 'Food'
            if (k === 'allergy_drug') return 'Drug'
            if (k === 'condition') return 'Condition'
            return k || '-'
        }

        function buildCategoryOptions(selected) {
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
                html += '<option value="' + escapeHtml(o.value) + '"' + selectedAttr + '>' + escapeHtml(o.label) + '</option>'
            })
            return html
        }

        function fullName(p, fallback) {
            if (!p) return fallback || '-'
            var parts = []
            if (p.firstname) parts.push(String(p.firstname))
            if (p.middlename) parts.push(String(p.middlename))
            if (p.lastname) parts.push(String(p.lastname))
            var name = parts.join(' ').trim()
            if (name) return name
            if (p.email) return String(p.email)
            return fallback || ('#' + (p.user_id || ''))
        }

        function nameOnly(p) {
            if (!p) return ''
            var parts = []
            if (p.firstname) parts.push(String(p.firstname))
            if (p.middlename) parts.push(String(p.middlename))
            if (p.lastname) parts.push(String(p.lastname))
            return parts.join(' ').trim()
        }

        function ageFromBirthdate(birthdate) {
            if (!birthdate) return null
            var d = new Date(String(birthdate))
            if (isNaN(d.getTime())) return null
            var today = new Date()
            var age = today.getFullYear() - d.getFullYear()
            var m = today.getMonth() - d.getMonth()
            if (m < 0 || (m === 0 && today.getDate() < d.getDate())) age--
            if (age < 0) return null
            return age
        }

        function matchesAgeFilter(age, filterKey) {
            if (filterKey === 'all') return true
            if (age == null) return false
            if (filterKey === '0_5') return age >= 0 && age <= 5
            if (filterKey === '6_12') return age >= 6 && age <= 12
            if (filterKey === '13_19') return age >= 13 && age <= 19
            if (filterKey === '20_64') return age >= 20 && age <= 64
            if (filterKey === '65_up') return age >= 65
            return true
        }

        function displayValue(value) {
            return (value != null && value !== '') ? String(value) : '-'
        }

        function sexLabel(value) {
            var text = displayValue(value)
            if (text === '-') return text
            return text.charAt(0).toUpperCase() + text.slice(1)
        }

        function setAgeFilterActiveStyles() {
            ageFilterButtons.forEach(function (btn) {
                var key = btn.getAttribute('data-age-filter') || ''
                var isActive = key === activeAgeFilter
                btn.classList.remove('bg-green-600', 'text-white', 'border-green-600', 'bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                if (isActive) {
                    btn.classList.add('bg-green-600', 'text-white', 'border-green-600')
                } else {
                    btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                }
            })
        }

        function setText(el, text) {
            if (!el) return
            el.textContent = text == null ? '' : String(text)
        }

        function setViewTabActive(tabKey) {
            viewTabButtons.forEach(function (btn) {
                var key = btn.getAttribute('data-view-tab') || ''
                btn.classList.remove('bg-green-600', 'text-white', 'border-green-600', 'bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                if (key === tabKey) {
                    btn.classList.add('bg-green-600', 'text-white', 'border-green-600')
                } else {
                    btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200', 'hover:bg-slate-50')
                }
            })
        }

        function renderViewTabContent(tabKey) {
            var container = viewTabContents[tabKey]
            if (!container) return
            if (tabKey === 'background') {
                var headers = ['Category', 'Name', 'Diagnosis Date', 'Procedure Date', 'Notes', '']
                if (cachedMedBgRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No medical background entries found.', 'Loading medical background entries...')
                    return
                }
                var filteredMedBg = (medBgFilterFrom || medBgFilterTo)
                    ? cachedMedBgRows.filter(function (row) {
                        var raw = row && (row.diagnosis_date || row.procedure_date) ? String(row.diagnosis_date || row.procedure_date).slice(0, 10) : ''
                        if (!raw) return true
                        if (medBgFilterFrom && raw < medBgFilterFrom) return false
                        if (medBgFilterTo && raw > medBgFilterTo) return false
                        return true
                    })
                    : cachedMedBgRows
                var rowsHtml = ''
                filteredMedBg.forEach(function (row) {
                    var rowId = row && row.medical_background_id ? String(row.medical_background_id) : ''
                    var rawDate = row && row.diagnosis_date ? String(row.diagnosis_date) : ''
                    var diagnosisDate = rawDate ? rawDate.slice(0, 10) : ''
                    var procedureDate = row && row.procedure_date ? String(row.procedure_date).slice(0, 10) : ''
                    // Per-row edit mode
                    if (medBgEditingId === rowId) {
                        var prefix = 'medbg-edit-' + rowId
                        var catOpts = buildCategoryOptions(row.category)
                        var dtPicker = '<input type="date" value="' + escapeHtml(diagnosisDate) + '" class="' + prefix + '-date w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                        var procPicker = '<input type="date" value="' + escapeHtml(procedureDate) + '" class="' + prefix + '-proc w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                        var notesInput = '<input type="text" value="' + escapeHtml(row && row.notes ? String(row.notes) : '') + '" class="' + prefix + '-notes w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="Notes">'
                        rowsHtml += '<tr class="border-b border-amber-200 bg-amber-50/40">' +
                            '<td class="py-2 pr-4"><select class="' + prefix + '-cat w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' + catOpts + '</select></td>' +
                            '<td class="py-2 pr-4"><input type="text" value="' + escapeHtml(row && row.name ? String(row.name) : '') + '" class="' + prefix + '-name w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400"></td>' +
                            '<td class="py-2 pr-4">' + dtPicker + '</td>' +
                            '<td class="py-2 pr-4">' + procPicker + '</td>' +
                            '<td class="py-2 pr-4">' + notesInput + '</td>' +
                            '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                                '<button type="button" class="medbg-edit-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-medbg-id="' + escapeHtml(rowId) + '">Save</button>' +
                                '<button type="button" class="medbg-edit-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-medbg-id="' + escapeHtml(rowId) + '">Cancel</button>' +
                            '</td>' +
                        '</tr>'
                    } else {
                        rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(categoryLabel(row.category)) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(row && row.name ? String(row.name) : '-') + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (diagnosisDate ? escapeHtml(diagnosisDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (procedureDate ? escapeHtml(procedureDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (row && row.notes ? escapeHtml(String(row.notes)) : '<span class="text-slate-400">-</span>') + '</td>' +
                            '<td class="py-2 pr-4 text-right"><button type="button" class="medbg-edit-btn text-[0.65rem] font-semibold text-green-600 hover:text-green-700 underline" data-medbg-id="' + escapeHtml(rowId) + '">Edit</button></td>' +
                        '</tr>'
                    }
                })
                // One row: title, date range, Clear and the Add entry action.
                var headerHtml = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
                    '<div class="text-[0.72rem] font-semibold text-slate-700 mr-1">Medical Background</div>' +
                    '<div class="flex-1"></div>' +
                    '<input type="date" value="' + escapeHtml(medBgFilterFrom) + '" class="pr-medbg-filter-from rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="From date">' +
                    '<span class="text-[0.7rem] text-slate-400">to</span>' +
                    '<input type="date" value="' + escapeHtml(medBgFilterTo) + '" class="pr-medbg-filter-to rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="To date">' +
                    '<button type="button" class="pr-medbg-filter-clear text-[0.7rem] font-semibold text-green-700 hover:text-green-800 underline">Clear</button>' +
                    '<button type="button" class="medbg-add-btn px-2.5 py-1 rounded-lg border border-green-200 bg-green-50 text-[0.7rem] font-semibold text-green-700 hover:bg-green-100">+ Add entry</button>' +
                '</div>'
                container.innerHTML = headerHtml + buildTableHtml(headers, rowsHtml, 'No medical background entries found.')
                var mbFrom = container.querySelector('.pr-medbg-filter-from')
                var mbTo = container.querySelector('.pr-medbg-filter-to')
                var mbClear = container.querySelector('.pr-medbg-filter-clear')
                if (mbFrom) mbFrom.addEventListener('change', function () { medBgFilterFrom = mbFrom.value; setViewTab('background') })
                if (mbTo) mbTo.addEventListener('change', function () { medBgFilterTo = mbTo.value; setViewTab('background') })
                if (mbClear) mbClear.addEventListener('click', function () { medBgFilterFrom = ''; medBgFilterTo = ''; setViewTab('background') })
            } else if (tabKey === 'visits') {
                var headers = ['Doctor', 'Visit date', 'Fees', 'Status', 'Action']
                if (cachedVisitRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No visits found.', 'Loading visit history...')
                    return
                }
                var visitFilterBar = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
                    '<div class="text-[0.72rem] font-semibold text-slate-700 mr-1">Visit History</div>' +
                    '<div class="flex-1"></div>' +
                    '<input type="date" value="' + escapeHtml(visitFilterFrom) + '" class="pr-visit-filter-from rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="From date">' +
                    '<span class="text-[0.7rem] text-slate-400">to</span>' +
                    '<input type="date" value="' + escapeHtml(visitFilterTo) + '" class="pr-visit-filter-to rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="To date">' +
                    '<button type="button" class="pr-visit-filter-clear text-[0.7rem] font-semibold text-green-700 hover:text-green-800 underline">Clear</button>' +
                '</div>'
                var filteredVisits = (visitFilterFrom || visitFilterTo)
                    ? cachedVisitRows.filter(function (visit) {
                        var raw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime).slice(0, 10) : ''
                        if (!raw) return true
                        if (visitFilterFrom && raw < visitFilterFrom) return false
                        if (visitFilterTo && raw > visitFilterTo) return false
                        return true
                    })
                    : cachedVisitRows
                var rowsHtml = ''
                filteredVisits.forEach(function (visit) {
                    var appointment = visit && visit.appointment ? visit.appointment : null
                    var doctor = appointment && appointment.doctor ? appointment.doctor : null
                    var dateRaw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime) : ''
                    var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
                    var apptStatus = (appointment && appointment.status) ? String(appointment.status) : ''
                    var statusColors = {
                        pending: 'bg-amber-50 text-amber-700 border-amber-200',
                        confirmed: 'border-orange-200 bg-orange-50 text-orange-700',
                        completed: 'border-green-200 bg-green-50 text-green-700',
                        cancelled: 'bg-red-50 text-red-700 border-red-200',
                        no_show: 'bg-slate-100 text-slate-600 border-slate-200',
                        awaiting_payment: 'border-purple-200 bg-purple-50 text-purple-700',
                        waiting: 'bg-amber-50 text-amber-700 border-amber-100',
                        serving: 'bg-blue-50 text-blue-700 border-blue-100',
                        done: 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        skipped: 'bg-orange-50 text-orange-700 border-orange-100',
                        on_hold: 'bg-purple-50 text-purple-700 border-purple-100',
                    }
                    var statusClass = statusColors[apptStatus] || 'bg-slate-50 text-slate-600 border-line'
                    var statusLabel = apptStatus ? apptStatus.charAt(0).toUpperCase() + apptStatus.slice(1).replace(/_/g, ' ') : '-'
                    // One "Prescription Receipt" action per prescription this visit
                    // produced; the receipt itself is the printable slip served by
                    // /print/prescriptions/{id}, shown in an iframe.
                    var rxList = Array.isArray(visit.prescriptions) ? visit.prescriptions : []
                    var rxButtons = rxList.map(function (rx) {
                        var rxId = rx && rx.prescription_id ? String(rx.prescription_id) : ''
                        if (!rxId) return ''
                        return '<button type="button" class="doctor-rec-rx-receipt mt-1 block w-full px-2.5 py-1 rounded-lg border border-green-200 bg-green-50 text-[0.7rem] font-semibold text-green-700 hover:bg-green-100" data-rx-id="' + escapeHtml(rxId) + '">Prescription Receipt</button>'
                    }).join('')
                    rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(fullName(doctor, 'Doctor')) + '</td>' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(dateText) + '</td>' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(formatCurrency(visit && visit.amount != null ? visit.amount : '')) + '</td>' +
                        '<td class="py-2 pr-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-medium border ' + statusClass + '">' + escapeHtml(statusLabel) + '</span></td>' +
                        '<td class="py-2 pr-4 whitespace-nowrap align-top"><button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-300 doctor-rec-visit-detail-btn" data-visit=\'' + escapeHtml(JSON.stringify(visit).replace(/'/g, '&#39;')) + '\'>Details</button>' + rxButtons + '</td>' +
                    '</tr>'
                })
                container.innerHTML = visitFilterBar + buildTableHtml(headers, rowsHtml, 'No visits found.')
                var vFrom = container.querySelector('.pr-visit-filter-from')
                var vTo = container.querySelector('.pr-visit-filter-to')
                var vClear = container.querySelector('.pr-visit-filter-clear')
                if (vFrom) vFrom.addEventListener('change', function () { visitFilterFrom = vFrom.value; setViewTab('visits') })
                if (vTo) vTo.addEventListener('change', function () { visitFilterTo = vTo.value; setViewTab('visits') })
                if (vClear) vClear.addEventListener('click', function () { visitFilterFrom = ''; visitFilterTo = ''; setViewTab('visits') })
            } else if (tabKey === 'vitals') {
                var headers = ['Recorded', 'Height (cm)', 'Weight (kg)', 'BP', 'Temp', 'Pulse', '']
                if (cachedVitalRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No vitals found.', 'Loading vitals history...')
                    return
                }
                var filteredVitals = (vitalFilterFrom || vitalFilterTo)
                    ? cachedVitalRows.filter(function (vital) {
                        var raw = vital && (vital.recorded_at || vital.appointment_datetime) ? String(vital.recorded_at || vital.appointment_datetime).slice(0, 10) : ''
                        if (!raw) return true
                        if (vitalFilterFrom && raw < vitalFilterFrom) return false
                        if (vitalFilterTo && raw > vitalFilterTo) return false
                        return true
                    })
                    : cachedVitalRows
                var rowsHtml = ''
                filteredVitals.forEach(function (vital) {
                    var vitalId = vital && vital.vital_id ? String(vital.vital_id) : ''
                    var recorded = formatRecordedAt(vital && vital.recorded_at ? vital.recorded_at : (vital && vital.appointment_datetime ? vital.appointment_datetime : ''))
                    var height = vital && vital.height_cm != null ? formatNumeric(vital.height_cm, 1) : '-'
                    var weight = vital && vital.weight_kg != null ? formatNumeric(vital.weight_kg, 1) : '-'
                    var bp = vital && vital.blood_pressure ? String(vital.blood_pressure) : '-'
                    var temp = vital && vital.temperature != null ? formatNumeric(vital.temperature, 1) : '-'
                    var pulse = vital && vital.pulse_rate != null ? String(vital.pulse_rate) : '-'
                    if (vitalEditingId === vitalId) {
                        var vprefix = 'vital-edit-' + vitalId
                        var inputCls = vprefix + '-in w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400'
                        rowsHtml += '<tr class="border-b border-amber-200 bg-amber-50/40">' +
                            '<td class="py-2 pr-4 text-[0.72rem] text-slate-500 whitespace-nowrap">' + escapeHtml(recorded) + '</td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" value="' + escapeHtml(vital && vital.height_cm != null ? vital.height_cm : '') + '" class="' + vprefix + '-height ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" value="' + escapeHtml(vital && vital.weight_kg != null ? vital.weight_kg : '') + '" class="' + vprefix + '-weight ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="text" maxlength="20" value="' + escapeHtml(vital && vital.blood_pressure ? vital.blood_pressure : '') + '" placeholder="120/80" class="' + vprefix + '-bp ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="0.1" value="' + escapeHtml(vital && vital.temperature != null ? vital.temperature : '') + '" class="' + vprefix + '-temp ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4"><input type="number" min="0" step="1" value="' + escapeHtml(vital && vital.pulse_rate != null ? vital.pulse_rate : '') + '" class="' + vprefix + '-pulse ' + inputCls + '"></td>' +
                            '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                                '<button type="button" class="vital-edit-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-vital-id="' + escapeHtml(vitalId) + '">Save</button>' +
                                '<button type="button" class="vital-edit-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-vital-id="' + escapeHtml(vitalId) + '">Cancel</button>' +
                            '</td>' +
                        '</tr>'
                    } else {
                        rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-700 whitespace-nowrap">' + escapeHtml(recorded) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(height) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(weight) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(bp) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(temp) + '</td>' +
                            '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(pulse) + '</td>' +
                            '<td class="py-2 pr-4 text-right"><button type="button" class="vital-edit-btn text-[0.65rem] font-semibold text-green-600 hover:text-green-700 underline" data-vital-id="' + escapeHtml(vitalId) + '">Edit</button></td>' +
                        '</tr>'
                    }
                })
                // One row: title, date range, Clear and the Add vitals action.
                var headerHtml = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
                    '<div class="text-[0.72rem] font-semibold text-slate-700 mr-1">Vitals History</div>' +
                    '<div class="flex-1"></div>' +
                    '<input type="date" value="' + escapeHtml(vitalFilterFrom) + '" class="pr-vital-filter-from rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="From date">' +
                    '<span class="text-[0.7rem] text-slate-400">to</span>' +
                    '<input type="date" value="' + escapeHtml(vitalFilterTo) + '" class="pr-vital-filter-to rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="To date">' +
                    '<button type="button" class="pr-vital-filter-clear text-[0.7rem] font-semibold text-green-700 hover:text-green-800 underline">Clear</button>' +
                    '<button type="button" class="vital-add-btn px-2.5 py-1 rounded-lg border border-green-200 bg-green-50 text-[0.7rem] font-semibold text-green-700 hover:bg-green-100">+ Add vitals</button>' +
                '</div>'
                container.innerHTML = headerHtml + buildTableHtml(headers, rowsHtml, 'No vitals found.')
                var vtFrom = container.querySelector('.pr-vital-filter-from')
                var vtTo = container.querySelector('.pr-vital-filter-to')
                var vtClear = container.querySelector('.pr-vital-filter-clear')
                if (vtFrom) vtFrom.addEventListener('change', function () {
                    var nextValue = vtFrom.value
                    vtFrom.value = vitalFilterFrom
                    canDiscardVitals(function () {
                        discardVitalsDraft()
                        vitalFilterFrom = nextValue
                        setViewTab('vitals')
                    })
                })
                if (vtTo) vtTo.addEventListener('change', function () {
                    var nextValue = vtTo.value
                    vtTo.value = vitalFilterTo
                    canDiscardVitals(function () {
                        discardVitalsDraft()
                        vitalFilterTo = nextValue
                        setViewTab('vitals')
                    })
                })
                if (vtClear) vtClear.addEventListener('click', function () {
                    canDiscardVitals(function () {
                        discardVitalsDraft()
                        vitalFilterFrom = ''
                        vitalFilterTo = ''
                        setViewTab('vitals')
                    })
                })
            } else if (tabKey === 'lab') {
                var headers = ['Service', 'Department', 'Requested', 'Performed by', 'Status', 'Action']
                if (cachedLabRows == null) {
                    container.innerHTML = buildTableHtml(headers, '', 'No laboratory results found.', 'Loading laboratory history...')
                    return
                }
                var deptSet = {}
                cachedLabRows.forEach(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var dept = appSvc && appSvc.service && appSvc.service.service_dept ? String(appSvc.service.service_dept) : ''
                    if (dept) deptSet[dept] = true
                })
                var deptOptions = Object.keys(deptSet).sort().map(function (d) {
                    return '<option value="' + escapeHtml(d) + '"' + (labFilterDept === d ? ' selected' : '') + '>' + escapeHtml(d) + '</option>'
                }).join('')
                var labFilterBar = '<div class="flex flex-wrap items-center gap-2 mb-3">' +
                    '<div class="text-[0.72rem] font-semibold text-slate-700 mr-1">Laboratory History</div>' +
                    '<div class="flex-1"></div>' +
                    '<select class="pr-lab-filter-dept rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="Filter by department">' +
                        '<option value="">All departments</option>' + deptOptions +
                    '</select>' +
                    '<input type="date" value="' + escapeHtml(labFilterFrom) + '" class="pr-lab-filter-from rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="From date">' +
                    '<span class="text-[0.7rem] text-slate-400">to</span>' +
                    '<input type="date" value="' + escapeHtml(labFilterTo) + '" class="pr-lab-filter-to rounded-lg border border-slate-200 px-2 py-1 text-[0.7rem] text-slate-600 outline-none focus:border-green-400" title="To date">' +
                    '<button type="button" class="pr-lab-filter-clear text-[0.7rem] font-semibold text-green-700 hover:text-green-800 underline">Clear</button>' +
                '</div>'
                var filteredLab = cachedLabRows.filter(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    if (labFilterDept) {
                        var dept = appSvc && appSvc.service && appSvc.service.service_dept ? String(appSvc.service.service_dept) : ''
                        if (dept !== labFilterDept) return false
                    }
                    var raw = lr.requested_at ? String(lr.requested_at).slice(0, 10) : ''
                    if (raw) {
                        if (labFilterFrom && raw < labFilterFrom) return false
                        if (labFilterTo && raw > labFilterTo) return false
                    }
                    return true
                })
                var labRowsHtml = ''
                filteredLab.forEach(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var svc = appSvc && appSvc.service ? appSvc.service : null
                    var svcName = svc && svc.service_name ? String(svc.service_name) : 'Laboratory'
                    var dept = svc && svc.service_dept ? String(svc.service_dept) : '-'
                    var reqRaw = lr.requested_at ? String(lr.requested_at) : ''
                    var reqText = reqRaw ? mhoFormatDateTime(reqRaw) : '-'
                    var lrStatus = lr.status ? String(lr.status) : ''
                    var lrColors = {
                        queued: 'bg-amber-50 text-amber-700 border-amber-200',
                        processing: 'bg-sky-50 text-sky-700 border-sky-200',
                        completed: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        cancelled: 'bg-rose-50 text-rose-700 border-rose-200',
                    }
                    var lrColor = lrColors[lrStatus] || 'bg-slate-100 text-slate-600 border-slate-200'
                    var lrLabel = lrStatus ? lrStatus.charAt(0).toUpperCase() + lrStatus.slice(1).replace(/_/g, ' ') : 'Pending'
                    // The lab request's result arrives through the lab_result
                    // relation, which Eloquent snake_cases in the JSON payload
                    // (labResult is a defensive fallback for camelCased data).
                    var result = lr.lab_result || lr.labResult || {}
                    var performedBy = result.performed_by || result.performedBy || null
                    var pbParts = []
                    if (performedBy) {
                        if (performedBy.firstname) pbParts.push(String(performedBy.firstname))
                        if (performedBy.middlename) pbParts.push(String(performedBy.middlename))
                        if (performedBy.lastname) pbParts.push(String(performedBy.lastname))
                    }
                    var pbName = pbParts.join(' ').trim() || (performedBy && performedBy.email ? String(performedBy.email) : '-')
                    var hasResult = lr.lab_request_id && result.lab_result_id
                    var actionHtml = hasResult
                        ? '<button type="button" data-view-lab-result="' + escapeHtml(String(lr.lab_request_id)) + '" class="inline-flex items-center gap-1 rounded-lg border border-purple-200 bg-purple-50 px-2.5 py-1 text-[0.68rem] font-semibold text-purple-700 hover:bg-purple-100 focus:outline-none focus:ring-2 focus:ring-purple-200">See result</button>'
                        : '<span class="text-[0.68rem] text-slate-400">No result yet</span>'
                    labRowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(svcName) + '</td>' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(dept) + '</td>' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-500 whitespace-nowrap">' + escapeHtml(reqText) + '</td>' +
                        '<td class="py-2 pr-4 text-[0.78rem] text-slate-500 whitespace-nowrap">' + escapeHtml(pbName) + '</td>' +
                        '<td class="py-2 pr-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-medium border ' + lrColor + '">' + escapeHtml(lrLabel) + '</span></td>' +
                        '<td class="py-2 pr-4 text-right">' + actionHtml + '</td>' +
                    '</tr>'
                })
                container.innerHTML = labFilterBar + buildTableHtml(headers, labRowsHtml, 'No laboratory results found for this patient.')
                var dSelect = container.querySelector('.pr-lab-filter-dept')
                var lFrom = container.querySelector('.pr-lab-filter-from')
                var lTo = container.querySelector('.pr-lab-filter-to')
                var lClear = container.querySelector('.pr-lab-filter-clear')
                if (dSelect) dSelect.addEventListener('change', function () { labFilterDept = dSelect.value; setViewTab('lab') })
                if (lFrom) lFrom.addEventListener('change', function () { labFilterFrom = lFrom.value; setViewTab('lab') })
                if (lTo) lTo.addEventListener('change', function () { labFilterTo = lTo.value; setViewTab('lab') })
                if (lClear) lClear.addEventListener('click', function () { labFilterDept = ''; labFilterFrom = ''; labFilterTo = ''; setViewTab('lab') })
            } else if (tabKey === 'dependents') {
                var patient = currentPatientId ? findPatientById(currentPatientId) : null
                var isDependent = patient && patient.is_dependent
                var depBtn = document.getElementById('doctorPrViewTabDependentsBtn')
                if (depBtn) depBtn.textContent = isDependent ? 'Parent/Guardian' : 'Dependents'

                if (window._doctorShowingDependentProfile) {
                    renderDependentProfileInline(container)
                    return
                }

                if (isDependent) {
                    var parentId = patient.parent_user_id
                    if (!parentId) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">No parent/guardian linked to this account.</div></div>'
                        return
                    }
                    if (!cachedParentData) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">Loading parent information...</div></div>'
                        fetchDoctorParentData(parentId)
                        return
                    }
                    renderParentOrDependentCards(container, [cachedParentData], 'parent')
                } else {
                    if (cachedDependentRows == null) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">Loading dependents...</div></div>'
                        return
                    }
                    if (!cachedDependentRows.length) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-12 flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No dependents found for this patient.</span></div></div>'
                        return
                    }
                    renderParentOrDependentCards(container, cachedDependentRows, 'dependent')
                }
            }
        }

        function vitalsHaveUnsavedChanges() {
            if (!vitalsContainer) return false

            var newRows = vitalsContainer.querySelectorAll('tr[data-new-row]')
            for (var i = 0; i < newRows.length; i++) {
                var inputs = newRows[i].querySelectorAll('input')
                for (var j = 0; j < inputs.length; j++) {
                    if (String(inputs[j].value || '').trim() !== '') return true
                }
            }

            if (!vitalEditingId) return false
            var original = (cachedVitalRows || []).find(function (vital) {
                return vital && String(vital.vital_id) === String(vitalEditingId)
            })
            if (!original) return false

            var prefix = 'vital-edit-' + vitalEditingId
            var fields = [
                ['height', 'height_cm'],
                ['weight', 'weight_kg'],
                ['bp', 'blood_pressure'],
                ['temp', 'temperature'],
                ['pulse', 'pulse_rate'],
            ]
            return fields.some(function (field) {
                var input = vitalsContainer.querySelector('.' + prefix + '-' + field[0])
                var current = input ? String(input.value || '').trim() : ''
                var saved = original[field[1]] == null ? '' : String(original[field[1]]).trim()
                return current !== saved
            })
        }

        function canDiscardVitals(onConfirmed) {
            if (vitalsContainer && vitalsContainer.querySelector('.vital-new-save:disabled, .vital-edit-save:disabled')) {
                if (typeof showToast === 'function') showToast('Please wait for the vitals save to finish.', 'info')
                return
            }
            if (!vitalsHaveUnsavedChanges()) {
                onConfirmed()
                return
            }
            if (!patientEditConfirmOverlay || !patientEditConfirmMessage || !patientEditConfirmOk || !patientEditConfirmCancel) {
                if (typeof showToast === 'function') showToast('Unable to open the discard confirmation. Your vitals were kept.', 'error')
                return
            }
            var confirmDetails = document.getElementById('doctorPrEditConfirmDetails')
            if (confirmDetails) confirmDetails.innerHTML = ''
            confirmPatientEditAction('You have unsaved changes to these vitals. Do you want to discard your input?', 'Discard changes')
                .then(function (confirmed) {
                    if (confirmed) onConfirmed()
                })
        }

        function discardVitalsDraft() {
            vitalEditingId = null
            if (!vitalsContainer) return
            vitalsContainer.querySelectorAll('tr[data-new-row]').forEach(function (row) { row.remove() })
        }

        function setViewTab(tabKey, bypassVitalsGuard) {
            if (!tabKey || !currentPatientId) return
            if (!bypassVitalsGuard && currentViewTab === 'vitals' && (tabKey !== 'vitals' || vitalsHaveUnsavedChanges())) {
                canDiscardVitals(function () {
                    discardVitalsDraft()
                    setViewTab(tabKey, true)
                })
                return
            }
            currentViewTab = tabKey
            setViewTabActive(tabKey)
            Object.keys(viewTabContents).forEach(function (key) {
                if (viewTabContents[key]) {
                    viewTabContents[key].classList.toggle('hidden', key !== tabKey)
                }
            })
            renderViewTabContent(tabKey)
        }

        function openViewModal(initialTab, vitalsOnly) {
            vitalsOnlyModal = !!vitalsOnly
            medBgEditingId = null
            vitalEditingId = null
            // The history rows are cached module-wide, not per patient, so they
            // are dropped on every open: otherwise a modal opened for one
            // patient paints the previously viewed patient's rows until the
            // fresh fetch lands (and keeps them if that fetch fails).
            cachedMedBgRows = null
            cachedVisitRows = null
            cachedVitalRows = null
            cachedLabRows = null
            // "Take Vitals" reuses this modal as a vitals-only screen: the tab
            // strip is hidden and the modal locks to the vitals tab.
            if (viewTabStrip) {
                viewTabStrip.classList.toggle('hidden', vitalsOnlyModal)
                viewTabStrip.classList.toggle('flex', !vitalsOnlyModal)
            }
            // Same presentation as the reception/triage vitals-only screen: named
            // "Vitals History" with a vitals-scoped subtitle, never the profile copy.
            var viewTitleEl = document.getElementById('doctorPrViewTitle')
            if (viewTitleEl) viewTitleEl.textContent = vitalsOnlyModal ? 'Vitals History' : 'Patient Details'
            var viewSubtitleEl = document.getElementById('doctorPrViewSubtitle')
            if (viewSubtitleEl) viewSubtitleEl.textContent = vitalsOnlyModal ? 'Vitals recorded for the selected patient.' : 'View patient profile information.'
            if (viewOverlay) {
                viewOverlay.classList.remove('hidden')
                viewOverlay.classList.add('flex')
            }
            var patient = currentPatientId ? findPatientById(currentPatientId) : null
            var depBtn = document.getElementById('doctorPrViewTabDependentsBtn')
            if (depBtn) depBtn.textContent = (patient && patient.is_dependent) ? 'Parent/Guardian' : 'Dependents'
            setViewTab(vitalsOnlyModal ? 'vitals' : (initialTab || 'profile'))
        }

        function closeViewModal(force) {
            if (force !== true) {
                canDiscardVitals(function () { closeViewModal(true) })
                return false
            }
            discardVitalsDraft()
            currentPatientId = null
            medBgEditingId = null
            vitalEditingId = null
            cachedMedBgRows = null
            cachedVisitRows = null
            cachedVitalRows = null
            cachedLabRows = null
            labFilterDept = ''
            labFilterFrom = ''
            labFilterTo = ''
            visitFilterFrom = ''
            visitFilterTo = ''
            medBgFilterFrom = ''
            medBgFilterTo = ''
            vitalFilterFrom = ''
            vitalFilterTo = ''
            cachedDependentRows = null
            cachedParentData = null
            vitalsOnlyModal = false
            if (viewTabStrip) {
                viewTabStrip.classList.remove('hidden')
                viewTabStrip.classList.add('flex')
            }
            var viewTitleEl = document.getElementById('doctorPrViewTitle')
            if (viewTitleEl) viewTitleEl.textContent = 'Patient Details'
            var viewSubtitleEl = document.getElementById('doctorPrViewSubtitle')
            if (viewSubtitleEl) viewSubtitleEl.textContent = 'View patient profile information.'
            window._doctorShowingDependentProfile = false
            window._doctorDependentProfileId = null
            var depBtn = document.getElementById('doctorPrViewTabDependentsBtn')
            if (depBtn) depBtn.textContent = 'Dependents'
            // Reset to display mode
            viewEditModeToggle(false)
            if (viewOverlay) {
                viewOverlay.classList.add('hidden')
                viewOverlay.classList.remove('flex')
            }
            return true
        }

        function formatRecordedAt(value) {
            var raw = value ? String(value) : ''
            if (!raw) return '-'
            return mhoFormatDateTime(raw)
        }

        function formatNumeric(value, decimals) {
            if (value == null || value === '') return '-'
            var num = typeof value === 'number' ? value : parseFloat(value)
            if (isNaN(num)) return '-'
            return num.toFixed(decimals == null ? 1 : decimals)
        }

        function formatCurrency(value) {
            if (value == null || value === '') return '-'
            var num = typeof value === 'number' ? value : parseFloat(value)
            if (isNaN(num)) return '-'
            return 'PHP ' + num.toFixed(2)
        }

        function closeTabDrawer() {
            if (tabDrawer) {
                tabDrawer.classList.add('hidden')
            }
            currentPanelTab = null
            activeDependentRecord = null
            activeDependentTab = 'background'
            activeDependentMedBgRows = null
            activeDependentVisitRows = null
            activeDependentVitalRows = null
            activeDependentVerification = null
        }

        function setPatientEditSubmitting(isSubmitting) {
            if (patientEditSave) patientEditSave.disabled = !!isSubmitting
            if (patientEditSpinner) patientEditSpinner.classList.toggle('hidden', !isSubmitting)
            if (patientEditSaveLabel) patientEditSaveLabel.textContent = isSubmitting ? 'Saving...' : 'Save changes'
        }

        function setPatientEditFromOpol(value) {
            if (!patientEditFromOpolYes || !patientEditFromOpolNo) return
            var active = ['border-green-600', 'bg-green-50', 'ring-1', 'ring-green-200']
            var idle = ['border-slate-200', 'bg-white', 'hover:bg-slate-50']
            ;[patientEditFromOpolYes, patientEditFromOpolNo].forEach(function (b, i) {
                var on = (i === 0 && value) || (i === 1 && !value)
                active.forEach(function (c) { b.classList.toggle(c, on) })
                idle.forEach(function (c) { b.classList.toggle(c, !on) })
                b.setAttribute('aria-pressed', on ? 'true' : 'false')
            })
        }

        function updatePatientProfilePreview(path) {
            if (!patientEditProfilePreview) return
            if (path) {
                patientEditProfilePreview.innerHTML = '<img src="' + String(path).replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
            } else {
                patientEditProfilePreview.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
            }
        }

        function formatPhone(val) {
            var s = String(val || '').replace(/[^\d]/g, '')
            if (s.startsWith('63')) s = s.slice(2)
            if (s.startsWith('0')) s = s.slice(1)
            if (s.length === 10) return '+63 ' + s.slice(0, 3) + ' ' + s.slice(3, 6) + ' ' + s.slice(6)
            return val || ''
        }

        function parsePhoneRaw(val) {
            var s = String(val || '').replace(/[^\d]/g, '')
            if (s.startsWith('63')) return '+' + s
            if (s.startsWith('0')) return '+63' + s.slice(1)
            return s ? '+63' + s : ''
        }

        function formatPhilhealth(val) {
            var s = String(val || '').replace(/[^\d]/g, '')
            if (s.length >= 2 && s.length <= 4) return s.slice(0, 2) + '-' + s.slice(2)
            if (s.length > 4 && s.length <= 11) return s.slice(0, 2) + '-' + s.slice(2, 11) + '-' + s.slice(11)
            if (s.length > 11) return s.slice(0, 2) + '-' + s.slice(2, 11) + '-' + s.slice(11, 12)
            return s
        }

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
                if (raw.length > 0) formatted += raw.slice(0, 3)
                if (raw.length > 3) formatted += ' ' + raw.slice(3, 6)
                if (raw.length > 6) formatted += ' ' + raw.slice(6)
                this.value = formatted
                var newLen = this.value.length
                this.setSelectionRange(cursor + (newLen - oldLen), cursor + (newLen - oldLen))
            })
        }

        function normalizePhilippinesNumber(value) {
            var raw = String(value || '').trim()
            if (!raw) return ''
            raw = raw.replace(/\s+/g, '').replace(/-/g, '')
            if (raw.startsWith('+63')) return raw
            if (raw.startsWith('63')) return '+' + raw
            if (raw.startsWith('0') && raw.length >= 2) return '+63' + raw.slice(1)
            if (/^\d+$/.test(raw)) return '+63' + raw
            return raw
        }

        function isValidPhilippinesNumber(value) {
            var normalized = normalizePhilippinesNumber(value)
            return /^\+63\d{10}$/.test(normalized)
        }

        function isValidName(value) {
            var v = String(value || '').trim()
            if (v === '') return true
            return /^[A-Za-z][A-Za-z\s.'-]*$/.test(v)
        }

        function openPatientEditModal(patient) {
            if (!patientEditOverlay || !patient) return
            editingPatientId = patient && patient.user_id ? String(patient.user_id) : null
            showPatientEditError('')
            setPatientEditSubmitting(false)

            var fullName = fullNameForEdit(patient)
            if (patientEditSubtitle) patientEditSubtitle.textContent = 'Editing - ' + fullName
            if (patientEditFirstname) patientEditFirstname.value = patient.firstname || ''
            if (patientEditMiddlename) patientEditMiddlename.value = patient.middlename || ''
            if (patientEditLastname) patientEditLastname.value = patient.lastname || ''
            if (patientEditSexMale) patientEditSexMale.checked = patient.sex === 'Male'
            if (patientEditSexFemale) patientEditSexFemale.checked = patient.sex === 'Female'
            if (patientEditBirthdate) {
                var birthdate = patient.birthdate || ''
                patientEditBirthdate.value = birthdate ? String(birthdate).slice(0, 10) : ''
            }
            if (patientEditCivilStatus) patientEditCivilStatus.value = patient.civil_status || ''
            if (patientEditNationalitySelect && patientEditNationality && patientEditNationalityField) {
                var nat = (patient.nationality || '').trim()
                if (!nat || nat === 'None' || nat === 'Filipino') {
                    patientEditNationalitySelect.value = nat === 'Filipino' ? 'Filipino' : ''
                    patientEditNationalitySelect.className = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    patientEditNationality.classList.add('hidden')
                    patientEditNationality.value = ''
                } else {
                    patientEditNationalitySelect.value = '__others__'
                    patientEditNationalitySelect.className = 'w-[30%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    patientEditNationality.classList.remove('hidden')
                    patientEditNationality.className = 'w-[70%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    patientEditNationality.value = nat
                }
            }
            if (patientEditAddress) patientEditAddress.value = patient.address || ''
            setPatientEditFromOpol(!!(patient && (patient.from_opol === true || patient.from_opol === 1 || String(patient.from_opol) === '1')))
            if (patientEditContact) patientEditContact.value = patient.contact_number ? formatPhone(patient.contact_number) : ''
            if (patientEditPhilhealth) {
                var phicRaw = patient.philhealth_number || ''
                patientEditPhilhealth.value = phicRaw ? formatPhilhealth(phicRaw) : ''
            }
            if (patientEditOccupation) patientEditOccupation.value = patient.occupation || ''
            if (patientEditEmergencyContact) patientEditEmergencyContact.value = patient.emergency_contact || ''
            if (patientEditEmergencyContactNumber) {
                var emergencyRaw = patient.emergency_contact_number || ''
                patientEditEmergencyContactNumber.value = emergencyRaw ? formatPhone(emergencyRaw) : ''
            }

            updatePatientProfilePreview(patient.prof_path_url || patient.prof_path || null)

            if (patientEditProfileUpload) patientEditProfileUpload.value = ''
            patientEditOverlay.classList.remove('hidden')
            patientEditOverlay.classList.add('flex')
        }

        function fullNameForEdit(patient) {
            if (!patient) return 'Patient'
            var full = ((patient.firstname || '') + ' ' + (patient.lastname || '')).trim()
            if (full) return full
            return patient.email || ('Patient #' + (patient.user_id || ''))
        }

        function closePatientEditModal() {
            if (!patientEditOverlay) return
            patientEditOverlay.classList.add('hidden')
            patientEditOverlay.classList.remove('flex')
            editingPatientId = null
            showInlineBox(patientEditError, '')
        }

        function confirmPatientEditAction(message, okLabel) {
            return new Promise(function (resolve) {
                if (!patientEditConfirmOverlay || !patientEditConfirmMessage || !patientEditConfirmOk || !patientEditConfirmCancel) {
                    resolve(window.confirm(message || 'Are you sure?'))
                    return
                }
                patientEditConfirmMessage.textContent = message || 'Are you sure?'
                if (patientEditConfirmOk) patientEditConfirmOk.textContent = okLabel || 'Confirm'
                patientEditConfirmResolver = resolve
                patientEditConfirmOverlay.classList.remove('hidden')
                patientEditConfirmOverlay.classList.add('flex')
            })
        }

        function closePatientEditConfirm(result) {
            if (patientEditConfirmOverlay) {
                patientEditConfirmOverlay.classList.add('hidden')
                patientEditConfirmOverlay.classList.remove('flex')
            }
            if (patientEditConfirmOk) patientEditConfirmOk.textContent = 'Confirm'
            var resolver = patientEditConfirmResolver
            patientEditConfirmResolver = null
            if (typeof resolver === 'function') resolver(!!result)
        }

        function mergePatientRecord(updatedPatient) {
            if (!updatedPatient || updatedPatient.user_id == null) return
            var updatedId = String(updatedPatient.user_id)
            var merged = updatedPatient
            var found = false
            for (var i = 0; i < patientRows.length; i++) {
                if (patientRows[i] && String(patientRows[i].user_id) === updatedId) {
                    merged = Object.assign({}, patientRows[i], updatedPatient)
                    patientRows[i] = merged
                    found = true
                    break
                }
            }
            if (!found) {
                patientRows.push(updatedPatient)
                merged = updatedPatient
            }

            if (currentPatientId && currentPatientId === updatedId) {
                populatePatientDetails(merged)
            }
            renderPatients()
        }

        function buildTableHtml(headers, rowsHtml, emptyMessage, loadingMessage) {
            var headerHtml = headers.map(function (header) {
                return '<th class="py-2 pr-4 font-semibold">' + escapeHtml(header) + '</th>'
            }).join('')
            var bodyHtml = rowsHtml
            if (!bodyHtml) {
                var message = loadingMessage || emptyMessage
                if (loadingMessage) {
                    bodyHtml = '<tr><td colspan="' + headers.length + '" class="py-4 text-center text-[0.78rem] text-slate-400">' + escapeHtml(message) + '</td></tr>'
                } else {
                    bodyHtml = '<tr><td colspan="' + headers.length + '" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">' + escapeHtml(message) + '</span></div></td></tr>'
                }
            }
            return '<div class="overflow-x-auto"><table class="min-w-full text-left text-xs text-slate-600"><thead><tr class="border-b border-slate-300 text-[0.68rem] uppercase tracking-widest text-slate-400">' + headerHtml + '</tr></thead><tbody>' + bodyHtml + '</tbody></table></div>'
        }

        function renderDrawerTable(headers, rowsHtml, emptyMessage, loadingMessage) {
            tabDrawerBody.innerHTML = buildTableHtml(headers, rowsHtml, emptyMessage, loadingMessage)
        }

        function renderDrawerMedicalBackground(entries) {
            var headers = ['Category', 'Name', 'Diagnosis Date', 'Procedure Date', 'Notes']
            if (entries == null) {
                renderDrawerTable(headers, '', 'No medical background entries found.', 'Loading medical background entries...')
                return
            }
            var rowsHtml = ''
            entries.forEach(function (row) {
                var diagnosisDate = row && row.diagnosis_date ? String(row.diagnosis_date).slice(0, 10) : ''
                var procedureDate = row && row.procedure_date ? String(row.procedure_date) : ''
                rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(categoryLabel(row.category)) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(row && row.name ? String(row.name) : '-') + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (diagnosisDate ? escapeHtml(diagnosisDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (procedureDate ? escapeHtml(procedureDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (row && row.notes ? escapeHtml(String(row.notes)) : '<span class="text-slate-400">-</span>') + '</td>' +
                '</tr>'
            })
            renderDrawerTable(headers, rowsHtml, 'No medical background entries found.')
        }

        function renderDrawerVisits(rows) {
            var headers = ['Doctor', 'Visit date', 'Fees', 'Action']
            if (rows == null) {
                renderDrawerTable(headers, '', 'No visits found.', 'Loading visit history...')
                return
            }
            var rowsHtml = ''
            rows.forEach(function (visit) {
                var appointment = visit && visit.appointment ? visit.appointment : null
                var doctor = appointment && appointment.doctor ? appointment.doctor : null
                var dateRaw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime) : ''
                var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
                rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(fullName(doctor, 'Doctor')) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(dateText) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(formatCurrency(visit && visit.amount != null ? visit.amount : '')) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem]">' +
                        '<button type="button" class="doctor-pr-open-vitals-tab inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-[0.72rem] font-semibold hover:bg-slate-50">Open Vitals</button>' +
                    '</td>' +
                '</tr>'
            })
            renderDrawerTable(headers, rowsHtml, 'No visits found.')

            tabDrawerBody.querySelectorAll('.doctor-pr-open-vitals-tab').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setPanelTab('vitals')
                })
            })
        }

        function renderDrawerVitals(rows) {
            var headers = ['Recorded', 'Height (cm)', 'Weight (kg)', 'BP', 'Temp', 'Pulse']
            if (rows == null) {
                renderDrawerTable(headers, '', 'No vitals found.', 'Loading vitals history...')
                return
            }
            var rowsHtml = ''
            rows.forEach(function (vital) {
                var recorded = formatRecordedAt(vital && vital.recorded_at ? vital.recorded_at : (vital && vital.appointment_datetime ? vital.appointment_datetime : ''))
                var height = vital && vital.height_cm != null ? formatNumeric(vital.height_cm, 1) : '-'
                var weight = vital && vital.weight_kg != null ? formatNumeric(vital.weight_kg, 1) : '-'
                var bp = vital && vital.blood_pressure ? String(vital.blood_pressure) : '-'
                var temp = vital && vital.temperature != null ? formatNumeric(vital.temperature, 1) : '-'
                var pulse = vital && vital.pulse_rate != null ? String(vital.pulse_rate) : '-'
                rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(recorded) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(height) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(weight) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(bp) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(temp) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(pulse) + '</td>' +
                '</tr>'
            })
            renderDrawerTable(headers, rowsHtml, 'No vitals found.')
        }

        function renderDependentsList(rows) {
            if (rows == null) {
                tabDrawerBody.innerHTML = '<div class="space-y-3">' +
                    '<div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-[0.78rem] text-slate-600">Loading dependents...</div>' +
                '</div>'
                return
            }

            if (!rows.length) {
                tabDrawerBody.innerHTML = '<div class="space-y-3">' +
                    '<div class="rounded-2xl border border-slate-200 bg-white px-4 py-12 flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No dependents found for this patient.</span></div>' +
                '</div>'
                return
            }

            var html = '<div class="space-y-3">'
            rows.forEach(function (dependent) {
                var dependentId = dependent && dependent.user_id != null ? String(dependent.user_id) : ''
                var age = ageFromBirthdate(dependent && dependent.birthdate ? String(dependent.birthdate) : null)
                var profileImg = dependent && dependent.prof_path_url ? String(dependent.prof_path_url) : ''
                html += '<button type="button" class="doctor-pr-dependent-card w-full text-left rounded-2xl border border-slate-200 bg-white p-4 hover:bg-slate-50 transition-colors" data-dependent-id="' + escapeHtml(dependentId) + '">' +
                    '<div class="flex items-center gap-4">' +
                        '<div class="w-16 h-16 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0">' +
                            (profileImg
                                ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                                : '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>') +
                        '</div>' +
                        '<div class="flex-1 min-w-0 space-y-1">' +
                            '<div class="text-[0.82rem] font-semibold text-slate-900 truncate">' + escapeHtml(fullName(dependent, 'Dependent')) + '</div>' +
                            '<div class="text-[0.76rem] text-slate-500">Age: <span class="text-slate-700">' + escapeHtml(age == null ? '-' : String(age)) + '</span></div>' +
                            '<div class="text-[0.76rem] text-slate-500">Sex: <span class="text-slate-700">' + escapeHtml(sexLabel(dependent && dependent.sex)) + '</span></div>' +
                        '</div>' +
                    '</div>' +
                '</button>'
            })
            html += '</div>'
            tabDrawerBody.innerHTML = html

            tabDrawerBody.querySelectorAll('.doctor-pr-dependent-card').forEach(function (card) {
                card.addEventListener('click', function () {
                    var dependentId = this.getAttribute('data-dependent-id')
                    if (!dependentId) return
                    openDependentRecord(dependentId)
                })
            })
        }

        function renderDependentRecordView() {
            if (!tabDrawerBody || !activeDependentRecord) return

            var record = activeDependentRecord
            if (tabDrawerTitle) tabDrawerTitle.textContent = fullName(record, 'Dependent')
            var profileImg = record && record.prof_path_url ? String(record.prof_path_url) : ''
            var birthdate = record && record.birthdate ? String(record.birthdate) : ''
            var age = ageFromBirthdate(birthdate)
            var verificationStatus = activeDependentVerification && activeDependentVerification.status ? String(activeDependentVerification.status) : 'Not submitted'
            var patientType = activeDependentVerification && activeDependentVerification.type ? String(activeDependentVerification.type) : '-'
            var verificationHtml = '-'
            if (activeDependentVerification && activeDependentVerification.document_url) {
                verificationHtml = '<a href="#" data-document-url="' + String(activeDependentVerification.document_url).replace(/"/g, '&quot;') + '" class="text-green-700 underline hover:text-green-800">View ID</a>'
            }

            var contentHtml = ''
            if (activeDependentTab === 'background') {
                contentHtml = buildTableHtml(
                    ['Category', 'Name', 'Diagnosis Date', 'Procedure Date', 'Notes'],
                    buildDependentMedicalRows(activeDependentMedBgRows),
                    'No medical background entries found.',
                    'Loading medical background entries...'
                )
            } else if (activeDependentTab === 'visits') {
                contentHtml = buildTableHtml(
                    ['Doctor', 'Visit date', 'Fees', 'Action'],
                    buildDependentVisitRows(activeDependentVisitRows),
                    'No visits found.',
                    'Loading visit history...'
                )
            } else {
                contentHtml = buildTableHtml(
                    ['Recorded', 'Height (cm)', 'Weight (kg)', 'BP', 'Temp', 'Pulse'],
                    buildDependentVitalRows(activeDependentVitalRows),
                    'No vitals found.',
                    'Loading vitals history...'
                )
            }

            var html = ''
            html += '<div class="space-y-4">'
            html += '<div class="flex items-center justify-between gap-3">' +
                '<button type="button" class="doctor-pr-dependent-back inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-[0.76rem] font-semibold hover:bg-slate-50">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>' +
                    'Back' +
                '</button>' +
                '<div class="text-right min-w-0">' +
                    '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Dependent record</div>' +
                    '<div class="text-[0.82rem] font-semibold text-slate-900 truncate">' + escapeHtml(fullName(record, 'Dependent')) + '</div>' +
                '</div>' +
            '</div>'

            html += '<div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">' +
                '<div class="px-4 py-4 border-b border-line">' +
                    '<div class="flex gap-4">' +
                        '<div class="w-16 h-16 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0 self-start">' +
                            (profileImg
                                ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                                : '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>') +
                        '</div>' +
                        '<div class="flex-1 flex gap-x-5 gap-y-[3px] text-[0.78rem]">' +
                            '<div class="flex-1 space-y-[3px]">' +
                                '<div><span class="text-slate-500">First name:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.firstname)) + '</span></div>' +
                                '<div><span class="text-slate-500">Middle Name:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.middlename)) + '</span></div>' +
                                '<div><span class="text-slate-500">Last Name:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.lastname)) + '</span></div>' +
                                '<div><span class="text-slate-500">Date Of Birth:</span> <span class="text-slate-800 ml-1">' + escapeHtml(birthdate ? birthdate.substring(0, 10) + (age != null ? ' (Age: ' + age + ')' : '') : '-') + '</span></div>' +
                                '<div><span class="text-slate-500">Barangay:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.barangay_name)) + '</span></div>' +
                                '<div><span class="text-slate-500">Address:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.address)) + '</span></div>' +
                                '<div><span class="text-slate-500">Sex:</span> <span class="text-slate-800 ml-1">' + escapeHtml(sexLabel(record && record.sex)) + '</span></div>' +
                                '<div><span class="text-slate-500">Civil status:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.civil_status)) + '</span></div>' +
                            '</div>' +
                            '<div class="flex-1 space-y-[3px]">' +
                                '<div><span class="text-slate-500">Nationality:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.nationality)) + '</span></div>' +
                                '<div><span class="text-slate-500">Contact Number:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.contact_number)) + '</span></div>' +
                                '<div><span class="text-slate-500">PHIC #:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.philhealth_number)) + '</span></div>' +
                                '<div><span class="text-slate-500">Occupation:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.occupation)) + '</span></div>' +
                                '<div><span class="text-slate-500">Emergency contact:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.emergency_contact)) + '</span></div>' +
                                '<div><span class="text-slate-500">Emergency Contact Number:</span> <span class="text-slate-800 ml-1">' + escapeHtml(displayValue(record && record.emergency_contact_number)) + '</span></div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="px-4 pt-4 pb-3 border-b border-line">' +
                    '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Patient records</div>' +
                    '<div class="flex flex-wrap items-center gap-2">' +
                        '<button type="button" class="doctor-pr-dependent-tab px-3 py-2 rounded-xl text-[0.78rem] font-semibold border ' + (activeDependentTab === 'background' ? 'border-green-600 bg-green-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50') + '" data-dependent-tab="background">Medical background</button>' +
                        '<button type="button" class="doctor-pr-dependent-tab px-3 py-2 rounded-xl text-[0.78rem] font-semibold border ' + (activeDependentTab === 'visits' ? 'border-green-600 bg-green-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50') + '" data-dependent-tab="visits">Visit history</button>' +
                        '<button type="button" class="doctor-pr-dependent-tab px-3 py-2 rounded-xl text-[0.78rem] font-semibold border ' + (activeDependentTab === 'vitals' ? 'border-green-600 bg-green-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50') + '" data-dependent-tab="vitals">Vitals history</button>' +
                    '</div>' +
                '</div>' +
                '<div class="px-4 py-4 space-y-3 border-b border-line">' +
                    '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3"><div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Verification status</div><div class="text-[0.8rem] font-semibold text-slate-800 mt-1">' + escapeHtml(verificationStatus) + '</div></div>' +
                    '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3"><div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Patient type</div><div class="text-[0.8rem] font-semibold text-slate-800 mt-1">' + escapeHtml(patientType) + '</div></div>' +
                    '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-3"><div class="text-[0.65rem] uppercase tracking-widest text-slate-400">Verification ID</div><div class="text-[0.8rem] font-semibold text-slate-800 mt-1">' + verificationHtml + '</div></div>' +
                '</div>' +
                '<div class="px-4 py-4">' + contentHtml + '</div>' +
            '</div>'
            html += '</div>'

            tabDrawerBody.innerHTML = html

            var backBtn = tabDrawerBody.querySelector('.doctor-pr-dependent-back')
            if (backBtn) {
                backBtn.addEventListener('click', function () {
                    activeDependentRecord = null
                    activeDependentTab = 'background'
                    activeDependentMedBgRows = null
                    activeDependentVisitRows = null
                    activeDependentVitalRows = null
                    activeDependentVerification = null
                    renderTabDrawerContent('dependents')
                })
            }

            tabDrawerBody.querySelectorAll('.doctor-pr-dependent-tab').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeDependentTab = this.getAttribute('data-dependent-tab') || 'background'
                    renderDependentRecordView()
                })
            })

            tabDrawerBody.querySelectorAll('.doctor-pr-dependent-open-vitals-tab').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeDependentTab = 'vitals'
                    renderDependentRecordView()
                })
            })
        }

        function buildDependentMedicalRows(entries) {
            if (entries == null || !entries.length) return ''
            var rowsHtml = ''
            entries.forEach(function (row) {
                var diagnosisDate = row && row.diagnosis_date ? String(row.diagnosis_date).slice(0, 10) : ''
                var procedureDate = row && row.procedure_date ? String(row.procedure_date) : ''
                rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(categoryLabel(row.category)) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(displayValue(row && row.name)) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (diagnosisDate ? escapeHtml(diagnosisDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (procedureDate ? escapeHtml(procedureDate) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + (row && row.notes ? escapeHtml(String(row.notes)) : '<span class="text-slate-400">-</span>') + '</td>' +
                '</tr>'
            })
            return rowsHtml
        }

        function buildDependentVisitRows(rows) {
            if (rows == null || !rows.length) return ''
            var rowsHtml = ''
            rows.forEach(function (visit) {
                var appointment = visit && visit.appointment ? visit.appointment : null
                var doctor = appointment && appointment.doctor ? appointment.doctor : null
                var dateRaw = visit && (visit.visit_datetime || visit.transaction_datetime) ? String(visit.visit_datetime || visit.transaction_datetime) : ''
                var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
                rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(fullName(doctor, 'Doctor')) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(dateText) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(formatCurrency(visit && visit.amount != null ? visit.amount : '')) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem]"><button type="button" class="doctor-pr-dependent-open-vitals-tab inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-[0.72rem] font-semibold hover:bg-slate-50">Open Vitals</button></td>' +
                '</tr>'
            })
            return rowsHtml
        }

        function buildDependentVitalRows(rows) {
            if (rows == null || !rows.length) return ''
            var rowsHtml = ''
            rows.forEach(function (vital) {
                var recorded = formatRecordedAt(vital && vital.recorded_at ? vital.recorded_at : (vital && vital.appointment_datetime ? vital.appointment_datetime : ''))
                var height = vital && vital.height_cm != null ? formatNumeric(vital.height_cm, 1) : '-'
                var weight = vital && vital.weight_kg != null ? formatNumeric(vital.weight_kg, 1) : '-'
                var bp = vital && vital.blood_pressure ? String(vital.blood_pressure) : '-'
                var temp = vital && vital.temperature != null ? formatNumeric(vital.temperature, 1) : '-'
                var pulse = vital && vital.pulse_rate != null ? String(vital.pulse_rate) : '-'
                rowsHtml += '<tr class="border-b border-slate-300 last:border-0">' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-700">' + escapeHtml(recorded) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(height) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(weight) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(bp) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(temp) + '</td>' +
                    '<td class="py-2 pr-4 text-[0.78rem] text-slate-500">' + escapeHtml(pulse) + '</td>' +
                '</tr>'
            })
            return rowsHtml
        }

        function openDependentRecord(dependentId) {
            if (!dependentId || !Array.isArray(cachedDependentRows)) return
            var found = null
            for (var i = 0; i < cachedDependentRows.length; i++) {
                if (cachedDependentRows[i] && String(cachedDependentRows[i].user_id) === String(dependentId)) {
                    found = cachedDependentRows[i]
                    break
                }
            }
            if (!found) return

            activeDependentRecord = found
            activeDependentTab = 'background'
            activeDependentMedBgRows = null
            activeDependentVisitRows = null
            activeDependentVitalRows = null
            activeDependentVerification = null
            renderDependentRecordView()

            var depId = String(dependentId)
            var medBgReq = apiFetch(apiBaseUrl + "/medical-backgrounds?per_page=15&patient_id=" + encodeURIComponent(depId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var visitsReq = apiFetch(apiBaseUrl + "/visits?per_page=15&patient_id=" + encodeURIComponent(depId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var vitalsReq = apiFetch(apiBaseUrl + "/vitals?per_page=15&patient_id=" + encodeURIComponent(depId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var verificationReq = apiFetch(apiBaseUrl + "/patient-verifications?per_page=1&patient_id=" + encodeURIComponent(depId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            Promise.all([medBgReq, visitsReq, vitalsReq, verificationReq])
                .then(function (results) {
                    if (!activeDependentRecord || String(activeDependentRecord.user_id) !== depId) return
                    activeDependentMedBgRows = (!results[0] || !results[0].ok || !results[0].data) ? [] : (Array.isArray(results[0].data.data) ? results[0].data.data : (Array.isArray(results[0].data) ? results[0].data : []))
                    activeDependentVisitRows = (!results[1] || !results[1].ok || !results[1].data) ? [] : (Array.isArray(results[1].data.data) ? results[1].data.data : (Array.isArray(results[1].data) ? results[1].data : []))
                    activeDependentVitalRows = (!results[2] || !results[2].ok || !results[2].data) ? [] : (Array.isArray(results[2].data.data) ? results[2].data.data : (Array.isArray(results[2].data) ? results[2].data : []))

                    var verificationRows = (!results[3] || !results[3].ok || !results[3].data) ? [] : (Array.isArray(results[3].data.data) ? results[3].data.data : (Array.isArray(results[3].data) ? results[3].data : []))
                    activeDependentVerification = verificationRows.length ? verificationRows[0] : null
                    renderDependentRecordView()
                })
                .catch(function () {
                    if (!activeDependentRecord || String(activeDependentRecord.user_id) !== depId) return
                    activeDependentMedBgRows = []
                    activeDependentVisitRows = []
                    activeDependentVitalRows = []
                    activeDependentVerification = null
                    renderDependentRecordView()
                })
        }

        function renderTabDrawerContent(key) {
            if (!tabDrawerTitle || !tabDrawerBody) return
            if (key === 'background') {
                tabDrawerTitle.textContent = 'Medical background'
                renderDrawerMedicalBackground(cachedMedBgRows)
            } else if (key === 'visits') {
                tabDrawerTitle.textContent = 'Visit history'
                renderDrawerVisits(cachedVisitRows)
            } else if (key === 'vitals') {
                tabDrawerTitle.textContent = 'Vitals history'
                renderDrawerVitals(cachedVitalRows)
            } else if (key === 'dependents') {
                if (activeDependentRecord) {
                    tabDrawerTitle.textContent = fullName(activeDependentRecord, 'Dependent')
                    renderDependentRecordView()
                } else {
                    tabDrawerTitle.textContent = 'Dependents'
                    renderDependentsList(cachedDependentRows)
                }
            }
        }

        function setPanelTab(key) {
            if (!currentPatientId) return
            if (key === 'dependents') {
                activeDependentRecord = null
                activeDependentTab = 'background'
                activeDependentMedBgRows = null
                activeDependentVisitRows = null
                activeDependentVitalRows = null
                activeDependentVerification = null
            }
            currentPanelTab = key
            syncTabButtonState()
            openTabDrawer()
            renderTabDrawerContent(key)
        }

        // Same window as the Appointments and Staff Management tables: centred on
        // the current page, with page 1 and the last page always pinned and an
        // ellipsis only where pages were skipped.
        function renderPagination() {
            if (!pagination) return
            var total = patientMeta.total || 0
            var totalPages = patientMeta.last_page || 1
            var per = patientMeta.per_page || 10
            var cur = patientMeta.current_page || 1
            var from = ((cur - 1) * per) + 1
            var to = Math.min(cur * per, total)
            currentPage = cur

            if (resultCount) {
                resultCount.textContent = total > 0 ? 'Showing ' + from + '–' + to + ' of ' + total : 'No entries'
            }
            if (total === 0 || totalPages <= 1) {
                pagination.innerHTML = ''
                return
            }

            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors whitespace-nowrap '
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var first = Math.max(1, cur - 2), lastShown = Math.min(totalPages, first + 4)
            first = Math.max(1, lastShown - 4)

            var html = '<button type="button" class="' + (cur === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) {
                html += '<button type="button" class="' + btnInactive + '" data-page="1">1</button>'
                if (first > 2) html += '<span class="px-1 text-slate-400">…</span>'
            }
            for (var i = first; i <= lastShown; i++) {
                html += '<button type="button" class="' + (i === cur ? btnActive : btnInactive) + '" data-page="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
            }
            if (lastShown < totalPages) {
                if (lastShown < totalPages - 1) html += '<span class="px-1 text-slate-400">…</span>'
                html += '<button type="button" class="' + btnInactive + '" data-page="' + totalPages + '">' + totalPages + '</button>'
            }
            html += '<button type="button" class="' + (cur === totalPages ? btnDisabled : btnInactive) + '" data-page="next"' + (cur === totalPages ? ' disabled' : '') + '>Next ›</button>'
            pagination.innerHTML = html

            pagination.querySelectorAll('button[data-page]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var page = btn.getAttribute('data-page')
                    if (page === 'prev' && cur > 1) loadPatients(cur - 1)
                    else if (page === 'next' && cur < totalPages) loadPatients(cur + 1)
                    else if (page !== 'prev' && page !== 'next') loadPatients(parseInt(page, 10))
                })
            })
        }

        function loadPatients(page) {
            if (!patientsTableBody) return
            patientsTableBody.innerHTML = '<tr><td colspan="9" class="py-4 text-center text-[0.78rem] text-slate-400">Loading patients…</td></tr>'
            showInlineBox(patientsError, '')
            page = page || 1

            var query = patientsSearch ? String(patientsSearch.value || '').trim() : ''
            var sortValue = sortSelect ? String(sortSelect.value || 'visit_asc') : 'visit_asc'
            var params = 'per_page=10&page=' + page
            if (doctorPrMatchState.active) {
                var matchCrit = doctorPrMatchState.criteria || {}
                Object.keys(matchCrit).forEach(function (k) {
                    if (String(matchCrit[k] || '') !== '') params += '&' + k + '=' + encodeURIComponent(matchCrit[k])
                })
            } else if (query) {
                params += '&search=' + encodeURIComponent(query)
            }
            if (activeAgeFilter !== 'all') params += '&age_filter=' + encodeURIComponent(activeAgeFilter)
            if (residencySelect && residencySelect.value !== '') params += '&from_opol=' + encodeURIComponent(residencySelect.value)
            params += '&order_by=' + encodeURIComponent(sortValue)
            params += '&include_counts=1'
            apiFetch(apiBaseUrl + "/patients?" + params, { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: false, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        patientRows = []
                        patientMeta = { current_page: 1, last_page: 1, total: 0, per_page: 10 }
                        patientAgeCounts = null
                        showInlineBox(patientsError, 'Failed to load patients.')
                        renderPatients()
                        return
                    }
                    patientRows = Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                    patientMeta = {
                        current_page: result.data.current_page || 1,
                        last_page: result.data.last_page || 1,
                        total: result.data.total || 0,
                        per_page: result.data.per_page || 10
                    }
                    patientAgeCounts = result.data.age_counts || null
                    renderPatients()
                })
                .catch(function () {
                    patientRows = []
                    patientMeta = { current_page: 1, last_page: 1, total: 0, per_page: 10 }
                    patientAgeCounts = null
                    showInlineBox(patientsError, 'Failed to load patients.')
                    renderPatients()
                })
        }

             function renderPatients() {
            if (!patientsTableBody) return
            var base = (patientRows || []).slice()

            // Update age counters from API response (covers all patients, not just current page)
            var counts = patientAgeCounts || { all: 0, '0_5': 0, '6_12': 0, '13_19': 0, '20_64': 0, '65_up': 0 }
            // Fallback to computing from current page if API counts not available
            if (!patientAgeCounts) {
                ;(patientRows || []).forEach(function (p) {
                    var a = ageFromBirthdate(p && p.birthdate ? String(p.birthdate) : null)
                    counts.all++
                    if (a == null) return
                    if (a >= 0 && a <= 5) counts['0_5']++
                    else if (a >= 6 && a <= 12) counts['6_12']++
                    else if (a >= 13 && a <= 19) counts['13_19']++
                    else if (a >= 20 && a <= 64) counts['20_64']++
                    else if (a >= 65) counts['65_up']++
                })
            }
            var countAllEl = document.getElementById('doctorPrAgeCountAll')
            var count0_5El = document.getElementById('doctorPrAgeCount0_5')
            var count6_12El = document.getElementById('doctorPrAgeCount6_12')
            var count13_19El = document.getElementById('doctorPrAgeCount13_19')
            var count20_64El = document.getElementById('doctorPrAgeCount20_64')
            var count65UpEl = document.getElementById('doctorPrAgeCount65Up')
            if (countAllEl) countAllEl.textContent = String(counts.all)
            if (count0_5El) count0_5El.textContent = String(counts['0_5'])
            if (count6_12El) count6_12El.textContent = String(counts['6_12'])
            if (count13_19El) count13_19El.textContent = String(counts['13_19'])
            if (count20_64El) count20_64El.textContent = String(counts['20_64'])
            if (count65UpEl) count65UpEl.textContent = String(counts['65_up'])

            if (!base.length) {
                patientsTableBody.innerHTML = '<tr><td colspan="8" class="py-12 text-center"><div class="flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div><span class="text-sm font-medium text-slate-400">No patients found.</span></div></td></tr>'
                renderPagination()
                return
            }

            var html = ''
            base.forEach(function (patient) {
                var patientId = patient && patient.user_id != null ? String(patient.user_id) : ''
                var name = fullName(patient, 'Patient')
                var address = patient && patient.address ? String(patient.address) : ''
                var age = ageFromBirthdate(patient && patient.birthdate ? String(patient.birthdate) : null)
                var sex = patient && patient.sex ? String(patient.sex) : ''
                var verificationType = patient && patient.verification_type ? String(patient.verification_type) : ''
                var profileImg = patient && patient.prof_path_url ? String(patient.prof_path_url) : ''
                var barangay = patient && patient.barangay_name ? String(patient.barangay_name) : ''
                var fromOpol = patient ? (patient.from_opol === true || patient.from_opol === 1 || String(patient.from_opol) === '1') : false
                var philhealthMember = patient ? (patient.philhealth_member === true || patient.philhealth_member === 1 || String(patient.philhealth_member) === '1') : false
                html += '<tr class="doctor-pr-patient-row border-b border-slate-300 last:border-0 hover:bg-slate-50/60 transition-colors">' +
                    '<td class="py-3 px-3"><div class="flex items-center gap-3 min-w-0">' +
                        (profileImg
                            ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-10 h-10 shrink-0 rounded-lg object-cover border border-slate-200">'
                            : '<div class="w-10 h-10 shrink-0 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>'
                        ) +
                    '<span class="truncate text-[0.8rem] font-semibold text-slate-800">' + escapeHtml(name) + '</span></div></td>' +
                    '<td class="py-3 px-3 hidden lg:table-cell">' + (fromOpol
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-green-50 border border-green-200 text-green-700 text-[0.72rem] font-semibold whitespace-nowrap">Opol resident</span>'
                        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-50 border border-slate-200 text-slate-600 text-[0.72rem] font-semibold whitespace-nowrap">Outside Opol</span>') + '</td>' +
                    '<td class="py-3 px-3 hidden lg:table-cell">' + (philhealthMember
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-green-50 border border-green-200 text-green-700 text-[0.72rem] font-semibold whitespace-nowrap">Yes</span>'
                        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-50 border border-slate-200 text-slate-600 text-[0.72rem] font-semibold whitespace-nowrap">No</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden lg:table-cell">' + (barangay ? escapeHtml(barangay) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden xl:table-cell">' + (address ? escapeHtml(address) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden sm:table-cell">' + (age != null ? escapeHtml(age) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden md:table-cell">' + (sex ? escapeHtml(sex.charAt(0).toUpperCase() + sex.slice(1)) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-[0.78rem] text-slate-500 hidden md:table-cell">' + (verificationType ? escapeHtml(verificationType.charAt(0).toUpperCase() + verificationType.slice(1)) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-3 text-right whitespace-nowrap">' +
                        '<div class="inline-flex items-center justify-end gap-1.5">' +
                            '<button type="button" class="doctor-pr-open-panel inline-flex items-center gap-1 h-8 px-3 rounded-xl border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 whitespace-nowrap transition-colors" data-patient-id="' + escapeHtml(patientId) + '">View Details &amp; History</button>' +
                            '<div class="relative" data-doctor-pr-menu>' +
                                '<button type="button" data-doctor-pr-action="menu" aria-haspopup="true" aria-expanded="false" aria-label="More actions" ' +
                                    'class="inline-flex items-center justify-center w-8 h-8 bg-white border rounded-lg border-slate-200 text-slate-500 hover:border-green-300 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' +
                                    '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>' +
                                '</button>' +
                                '<div data-doctor-pr-menu-panel class="absolute right-0 z-20 hidden w-48 py-1 mt-1 bg-white border shadow-lg rounded-xl border-slate-200">' +
                                    '<button type="button" class="doctor-pr-open-vitals w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-amber-800 hover:bg-amber-50 border-0 bg-transparent rounded-none" data-patient-id="' + escapeHtml(patientId) + '">Take Vitals</button>' +
                                    '<button type="button" class="doctor-pr-refer-patient w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-blue-700 hover:bg-blue-50 border-0 bg-transparent rounded-none" data-patient-id="' + escapeHtml(patientId) + '" data-patient-name="' + escapeHtml(name) + '">Refer patient</button>' +
                                    '<button type="button" class="doctor-pr-generate-records w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium text-green-700 hover:bg-green-50 border-0 bg-transparent rounded-none" data-patient-id="' + escapeHtml(patientId) + '">Generate Records</button>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</td>' +
                '</tr>'
            })
            patientsTableBody.innerHTML = html
            renderPagination()
        }

        function findPatientById(patientId) {
            var value = String(patientId || '')
            for (var i = 0; i < (patientRows || []).length; i++) {
                if (patientRows[i] && String(patientRows[i].user_id) === value) return patientRows[i]
            }
            return null
        }

        function doctorPortalIsActivated(patient) { return !!(patient && patient.account_activated) }
        function doctorPortalStatusText(patient) { return doctorPortalIsActivated(patient) ? 'Activated' : 'Not activated' }
        function doctorPortalHintText(patient) {
            if (doctorPortalIsActivated(patient)) {
                return patient && patient.must_change_credentials
                    ? 'Temporary credentials were sent. Patient must change them on first login.'
                    : 'Patient portal access is active.'
            }
            return 'Patient is fully registered. Add an email and activate the portal whenever they are ready.'
        }
        function doctorSyncPortalDisplay(patient) {
            setText(prDetailEmail, patient && patient.email ? patient.email : '-')
            setText(prDetailPortalStatus, doctorPortalStatusText(patient))
            setText(prDetailPortalHint, doctorPortalHintText(patient))
            if (prDetailPortalCard) {
                var activated = doctorPortalIsActivated(patient)
                prDetailPortalCard.classList.toggle('bg-orange-50', !activated)
                prDetailPortalCard.classList.toggle('border-orange-200', !activated)
                prDetailPortalCard.classList.toggle('bg-green-50', activated)
                prDetailPortalCard.classList.toggle('border-green-200', activated)
                prDetailPortalStatus.classList.toggle('text-orange-700', !activated)
                prDetailPortalStatus.classList.toggle('text-green-700', activated)
                prDetailPortalHint.classList.toggle('text-orange-600', !activated)
                prDetailPortalHint.classList.toggle('text-green-600', activated)
            }
        }
        function doctorSyncPortalEditState(patient) {
            setText(doctorViewPortalStatus, doctorPortalStatusText(patient))
            setText(doctorViewPortalHint, doctorPortalHintText(patient))
            if (doctorViewPortalCard) {
                var activated = doctorPortalIsActivated(patient)
                doctorViewPortalCard.classList.toggle('bg-orange-50', !activated)
                doctorViewPortalCard.classList.toggle('border-orange-200', !activated)
                doctorViewPortalCard.classList.toggle('bg-green-50', activated)
                doctorViewPortalCard.classList.toggle('border-green-200', activated)
                doctorViewPortalStatus.classList.toggle('text-orange-700', !activated)
                doctorViewPortalStatus.classList.toggle('text-green-700', activated)
                doctorViewPortalHint.classList.toggle('text-orange-600', !activated)
                doctorViewPortalHint.classList.toggle('text-green-600', activated)
            }
            var activated = doctorPortalIsActivated(patient)
            if (doctorViewActivatePortalBtn) {
                doctorViewActivatePortalBtn.disabled = activated
                doctorViewActivatePortalBtn.classList.toggle('hidden', activated)
            }
            if (doctorViewResendBtn) {
                doctorViewResendBtn.disabled = !activated
                doctorViewResendBtn.classList.toggle('hidden', !activated)
            }
        }

        function resetPanelMetaFields() {
            if (viewVerificationStatus) viewVerificationStatus.textContent = '-'
            if (viewPatientType) viewPatientType.textContent = '-'
            if (viewVerificationId) viewVerificationId.textContent = '-'
        }

        function loadPatientPanelData(patientId) {
            currentPatientId = String(patientId || '')
            cachedMedBgRows = null
            cachedVisitRows = null
            cachedVitalRows = null
            cachedLabRows = null
            cachedDependentRows = null
            cachedParentData = null
            activeDependentRecord = null
            activeDependentTab = 'background'
            activeDependentMedBgRows = null
            activeDependentVisitRows = null
            activeDependentVitalRows = null
            activeDependentVerification = null
            resetPanelMetaFields()

            var medBgReq = apiFetch(apiBaseUrl + "/medical-backgrounds?per_page=15&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var visitsReq = apiFetch(apiBaseUrl + "/visits?per_page=100&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var vitalsReq = apiFetch(apiBaseUrl + "/vitals?per_page=15&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var labReq = apiFetch('{{ url('/laboratory/requests') }}' + "?per_page=100&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var verificationReq = apiFetch(apiBaseUrl + "/patient-verifications?per_page=1&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            var dependentsReq = apiFetch(apiBaseUrl + "/users/" + encodeURIComponent(currentPatientId) + "/dependents", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })

            Promise.all([medBgReq, visitsReq, vitalsReq, verificationReq, dependentsReq, labReq])
                .then(function (results) {
                    if (String(patientId || '') !== currentPatientId) return

                    var medBgRes = results[0]
                    cachedMedBgRows = (!medBgRes || !medBgRes.ok || !medBgRes.data)
                        ? []
                        : (Array.isArray(medBgRes.data.data) ? medBgRes.data.data : (Array.isArray(medBgRes.data) ? medBgRes.data : []))

                    var visitsRes = results[1]
                    cachedVisitRows = (!visitsRes || !visitsRes.ok || !visitsRes.data)
                        ? []
                        : (Array.isArray(visitsRes.data.data) ? visitsRes.data.data : (Array.isArray(visitsRes.data) ? visitsRes.data : []))

                    var vitalsRes = results[2]
                    cachedVitalRows = (!vitalsRes || !vitalsRes.ok || !vitalsRes.data)
                        ? []
                        : (Array.isArray(vitalsRes.data.data) ? vitalsRes.data.data : (Array.isArray(vitalsRes.data) ? vitalsRes.data : []))

                    var verRes = results[3]
                    if (!verRes || !verRes.ok || !verRes.data) {
                        if (viewVerificationStatus) viewVerificationStatus.textContent = '-'
                        if (viewPatientType) viewPatientType.textContent = '-'
                        if (viewVerificationId) viewVerificationId.textContent = '-'
                    } else {
                        var verRows = Array.isArray(verRes.data.data) ? verRes.data.data : (Array.isArray(verRes.data) ? verRes.data : [])
                        var latest = verRows && verRows.length ? verRows[0] : null
                        var verStatus = latest && latest.status ? String(latest.status) : 'Not submitted'
                        var verType = latest && latest.type ? String(latest.type) : '-'
                        if (viewVerificationStatus) viewVerificationStatus.textContent = verStatus
                        if (viewPatientType) viewPatientType.textContent = verType
                        // Only show verification details when verified/approved
                        var isVerified = verStatus.toLowerCase() === 'verified' || verStatus.toLowerCase() === 'approved'
                        if (viewVerificationId) {
                            if (isVerified && latest && latest.document_url) {
                                var docUrl = String(latest.document_url)
                                viewVerificationId.innerHTML = '<a href="#" data-document-url="' + docUrl.replace(/"/g, '&quot;') + '" class="text-green-700 underline hover:text-green-800">View ID</a>'
                            } else {
                                viewVerificationId.textContent = isVerified ? '-' : '-'
                            }
                        }
                    }

                    var dependentsRes = results[4]
                    cachedDependentRows = (!dependentsRes || !dependentsRes.ok || !dependentsRes.data)
                        ? []
                        : (Array.isArray(dependentsRes.data) ? dependentsRes.data : (Array.isArray(dependentsRes.data.data) ? dependentsRes.data.data : []))

                    var labRes = results[5]
                    cachedLabRows = (!labRes || !labRes.ok || !labRes.data)
                        ? []
                        : (Array.isArray(labRes.data.data) ? labRes.data.data : (Array.isArray(labRes.data) ? labRes.data : []))

                    // Re-render current view tab if it's a data-driven tab
                    if (currentViewTab && currentViewTab !== 'profile' && currentViewTab !== 'verification') {
                        setViewTab(currentViewTab)
                    }
                })
                .catch(function () {
                    if (String(patientId || '') !== currentPatientId) return
                    cachedMedBgRows = []
                    cachedVisitRows = []
                    cachedVitalRows = []
                    cachedLabRows = []
                    cachedDependentRows = []
                })
        }

        function populatePatientDetails(patient) {
            var address = patient && patient.address ? String(patient.address) : ''
            var age = ageFromBirthdate(patient && patient.birthdate ? String(patient.birthdate) : null)
            var contact = patient && patient.contact_number ? String(patient.contact_number) : ''
            var profileImg = patient && patient.prof_path_url ? String(patient.prof_path_url) : ''
            var value = function (input) { return (input != null && input !== '') ? String(input) : '-' }

            if (viewProfilePic) {
                viewProfilePic.innerHTML = profileImg
                    ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                    : defaultProfilePicHtml
            }

            if (prDetailFirstname) prDetailFirstname.textContent = value(patient && patient.firstname)
            if (prDetailMiddlename) prDetailMiddlename.textContent = value(patient && patient.middlename)
            if (prDetailLastname) prDetailLastname.textContent = value(patient && patient.lastname)
            if (prDetailBirthdate) {
                var birthdate = patient && patient.birthdate ? String(patient.birthdate) : ''
                prDetailBirthdate.textContent = birthdate ? birthdate.substring(0, 10) + (age != null ? ' (Age: ' + age + ')' : '') : '-'
            }
            if (prDetailBarangay) prDetailBarangay.textContent = value(patient && patient.barangay_name)
            if (prDetailAddress) prDetailAddress.textContent = value(address)
            if (prDetailSex) prDetailSex.textContent = value(patient && patient.sex)
            if (prDetailCivilStatus) prDetailCivilStatus.textContent = value(patient && patient.civil_status)
            if (prDetailNationality) prDetailNationality.textContent = value(patient && patient.nationality)
            if (prDetailContact) prDetailContact.textContent = value(contact)
            if (prDetailPhic) prDetailPhic.textContent = value(patient && patient.philhealth_number)
            if (prDetailOccupation) prDetailOccupation.textContent = value(patient && patient.occupation)
            if (prDetailEmergContact) prDetailEmergContact.textContent = value(patient && patient.emergency_contact)
            if (prDetailEmergNumber) prDetailEmergNumber.textContent = value(patient && patient.emergency_contact_number)
            doctorSyncPortalDisplay(patient)
        }

        function searchAndRender() {
            currentPage = 1
            loadPatients(1)
        }

        if (patientsSearch) patientsSearch.addEventListener('input', searchAndRender)
        if (sortSelect) sortSelect.addEventListener('change', searchAndRender)
        if (residencySelect) residencySelect.addEventListener('change', searchAndRender)

        // ── Deep patient matching ─────────────────────────────────────────
        function doctorPrMatchBuildSummary(criteria) {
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

        function doctorPrMatchCollect() {
            return {
                match_last_name: (doctorPrMatchLastname && doctorPrMatchLastname.value || '').trim(),
                match_first_name: (doctorPrMatchFirstname && doctorPrMatchFirstname.value || '').trim(),
                match_middle_name: (doctorPrMatchMiddlename && doctorPrMatchMiddlename.value || '').trim(),
                match_sex: doctorPrMatchSex ? doctorPrMatchSex.value : '',
                match_birthdate: (doctorPrMatchBirthdate && doctorPrMatchBirthdate.value || '').trim(),
                match_nationality: (doctorPrMatchNationality && doctorPrMatchNationality.value || '').trim(),
                match_address: (doctorPrMatchAddress && doctorPrMatchAddress.value || '').trim(),
                match_philhealth: (doctorPrMatchPhilhealth && doctorPrMatchPhilhealth.value || '').trim(),
                match_email: (doctorPrMatchEmail && doctorPrMatchEmail.value || '').trim(),
                match_contact_number: (doctorPrMatchContactNumber && doctorPrMatchContactNumber.value || '').trim()
            }
        }

        function doctorPrMatchFill(values) {
            values = values || {}
            if (doctorPrMatchLastname) doctorPrMatchLastname.value = values.match_last_name || ''
            if (doctorPrMatchFirstname) doctorPrMatchFirstname.value = values.match_first_name || ''
            if (doctorPrMatchMiddlename) doctorPrMatchMiddlename.value = values.match_middle_name || ''
            if (doctorPrMatchSex) doctorPrMatchSex.value = values.match_sex || ''
            if (doctorPrMatchBirthdate) doctorPrMatchBirthdate.value = values.match_birthdate || ''
            if (doctorPrMatchNationality) doctorPrMatchNationality.value = values.match_nationality || ''
            if (doctorPrMatchAddress) doctorPrMatchAddress.value = values.match_address || ''
            if (doctorPrMatchPhilhealth) doctorPrMatchPhilhealth.value = values.match_philhealth || ''
            if (doctorPrMatchEmail) doctorPrMatchEmail.value = values.match_email || ''
            if (doctorPrMatchContactNumber) doctorPrMatchContactNumber.value = values.match_contact_number || ''
        }

        function doctorPrMatchClearFields() {
            doctorPrMatchFill({})
        }

        function doctorPrMatchSetActive(active) {
            doctorPrMatchState.active = !!active
            if (patientsSearch) {
                patientsSearch.disabled = doctorPrMatchState.active
                patientsSearch.classList.toggle('opacity-60', doctorPrMatchState.active)
                patientsSearch.classList.toggle('cursor-not-allowed', doctorPrMatchState.active)
            }
            if (doctorPrMatchActiveBar) {
                doctorPrMatchActiveBar.classList.toggle('hidden', !doctorPrMatchState.active)
                doctorPrMatchActiveBar.classList.toggle('flex', doctorPrMatchState.active)
            }
            if (doctorPrMatchBtn) {
                if (doctorPrMatchState.active) {
                    doctorPrMatchBtn.classList.remove('border-indigo-200', 'bg-indigo-50', 'text-indigo-700', 'hover:bg-indigo-100')
                    doctorPrMatchBtn.classList.add('border-indigo-600', 'bg-indigo-600', 'text-white', 'hover:bg-indigo-700')
                } else {
                    doctorPrMatchBtn.classList.add('border-indigo-200', 'bg-indigo-50', 'text-indigo-700', 'hover:bg-indigo-100')
                    doctorPrMatchBtn.classList.remove('border-indigo-600', 'bg-indigo-600', 'text-white', 'hover:bg-indigo-700')
                }
            }
        }

        function doctorPrMatchOpenModal() {
            if (doctorPrMatchModalError) showInlineBox(doctorPrMatchModalError, '')
            if (doctorPrMatchModal) {
                doctorPrMatchModal.classList.remove('hidden')
                doctorPrMatchModal.classList.add('flex')
            }
            if (doctorPrMatchFirstname) doctorPrMatchFirstname.focus()
        }

        function doctorPrMatchCloseModal() {
            if (doctorPrMatchModal) {
                doctorPrMatchModal.classList.add('hidden')
                doctorPrMatchModal.classList.remove('flex')
            }
        }

        function doctorPrMatchExit() {
            doctorPrMatchState.criteria = {}
            if (doctorPrMatchSummary) doctorPrMatchSummary.textContent = ''
            doctorPrMatchSetActive(false)
            doctorPrMatchClearFields()
            currentPage = 1
            loadPatients(1)
        }

        if (doctorPrMatchBtn) {
            doctorPrMatchBtn.addEventListener('click', function () {
                doctorPrMatchOpenModal()
            })
        }

        if (doctorPrMatchModal) {
            doctorPrMatchModal.addEventListener('click', function (e) {
                if (e.target === doctorPrMatchModal) doctorPrMatchCloseModal()
            })
        }
        if (doctorPrMatchModalClose) doctorPrMatchModalClose.addEventListener('click', doctorPrMatchCloseModal)

        if (doctorPrMatchSearchBtn) {
            doctorPrMatchSearchBtn.addEventListener('click', function () {
                var values = doctorPrMatchCollect()
                var hasAny = Object.keys(values).some(function (k) { return values[k] !== '' })
                if (!hasAny) {
                    showInlineBox(doctorPrMatchModalError, 'Please fill in at least one detail to search.')
                    return
                }
                var criteria = {}
                Object.keys(values).forEach(function (k) { if (values[k] !== '') criteria[k] = values[k] })
                doctorPrMatchState.criteria = criteria
                if (doctorPrMatchSummary) doctorPrMatchSummary.textContent = doctorPrMatchBuildSummary(criteria)
                doctorPrMatchSetActive(true)
                activeAgeFilter = 'all'
                setAgeFilterActiveStyles()
                currentPage = 1
                loadPatients(1)
                doctorPrMatchCloseModal()
            })
        }

        if (doctorPrMatchClearBtn) {
            doctorPrMatchClearBtn.addEventListener('click', function () {
                doctorPrMatchClearFields()
                if (doctorPrMatchFirstname) doctorPrMatchFirstname.focus()
            })
        }

        if (doctorPrMatchEditBtn) {
            doctorPrMatchEditBtn.addEventListener('click', function () {
                doctorPrMatchFill(doctorPrMatchState.criteria || {})
                doctorPrMatchOpenModal()
            })
        }

        if (doctorPrMatchExitBtn) {
            doctorPrMatchExitBtn.addEventListener('click', doctorPrMatchExit)
        }

        if (doctorPrMatchPhilhealth) {
            doctorPrMatchPhilhealth.addEventListener('input', function () {
                var raw = this.value.replace(/[^\d]/g, '')
                if (raw.length > 12) raw = raw.slice(0, 12)
                this.value = formatPhilhealth(raw)
            })
        }
        setupPhoneFormat(doctorPrMatchContactNumber)

        setupPhoneFormat(patientEditContact)
        setupPhoneFormat(patientEditEmergencyContactNumber)

        // View edit form - phone formatting
        var viewEditContact = document.getElementById('doctorPrViewEditContact')
        var viewEditEmergNumber = document.getElementById('doctorPrViewEditEmergencyContactNumber')
        setupPhoneFormat(viewEditContact)
        setupPhoneFormat(viewEditEmergNumber)

        // View edit form - nationality select
        var viewEditNationalitySelect = document.getElementById('doctorPrViewEditNationalitySelect')
        var viewEditNationality = document.getElementById('doctorPrViewEditNationality')
        if (viewEditNationalitySelect && viewEditNationality) {
            viewEditNationalitySelect.addEventListener('change', function () {
                if (this.value === '__others__') {
                    this.className = 'w-[30%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    viewEditNationality.className = 'w-[70%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    viewEditNationality.classList.remove('hidden')
                    viewEditNationality.focus()
                } else {
                    this.className = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    viewEditNationality.classList.add('hidden')
                    viewEditNationality.value = ''
                }
            })
        }

        // View edit form - philhealth formatting
        var viewEditPhilhealth = document.getElementById('doctorPrViewEditPhilhealth')
        if (viewEditPhilhealth) {
            viewEditPhilhealth.addEventListener('input', function () {
                var raw = this.value.replace(/[^\d]/g, '')
                if (raw.length > 12) raw = raw.slice(0, 12)
                this.value = formatPhilhealth(raw)
            })
        }

        if (patientEditNationalitySelect && patientEditNationality) {
            patientEditNationalitySelect.addEventListener('change', function () {
                if (this.value === '__others__') {
                    this.className = 'w-[30%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    patientEditNationality.className = 'w-[70%] rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    patientEditNationality.classList.remove('hidden')
                    patientEditNationality.focus()
                } else {
                    this.className = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none'
                    patientEditNationality.classList.add('hidden')
                    patientEditNationality.value = ''
                }
            })
        }

        if (patientEditPhilhealth) {
            patientEditPhilhealth.addEventListener('input', function () {
                var raw = this.value.replace(/[^\d]/g, '')
                if (raw.length > 12) raw = raw.slice(0, 12)
                this.value = formatPhilhealth(raw)
            })
        }

        if (patientEditProfileUpload) {
            patientEditProfileUpload.addEventListener('change', function () {
                var file = this.files && this.files[0]
                if (!file) return
                var reader = new FileReader()
                reader.onload = function (e) {
                    updatePatientProfilePreview(e.target.result)
                }
                reader.readAsDataURL(file)
            })
        }

        if (patientEditConfirmOk) {
            patientEditConfirmOk.addEventListener('click', function () { closePatientEditConfirm(true) })
        }
        if (patientEditConfirmCancel) {
            patientEditConfirmCancel.addEventListener('click', function () { closePatientEditConfirm(false) })
        }
        if (patientEditConfirmOverlay) {
            patientEditConfirmOverlay.addEventListener('click', function (e) {
                if (e.target === patientEditConfirmOverlay) closePatientEditConfirm(false)
            })
        }

        if (patientEditClose) patientEditClose.addEventListener('click', closePatientEditModal)
        if (patientEditFromOpolYes) patientEditFromOpolYes.addEventListener('click', function () { setPatientEditFromOpol(true) })
        if (patientEditFromOpolNo) patientEditFromOpolNo.addEventListener('click', function () { setPatientEditFromOpol(false) })
        if (patientEditCancel) patientEditCancel.addEventListener('click', closePatientEditModal)
        if (patientEditOverlay) {
            patientEditOverlay.addEventListener('click', function (e) {
                if (e.target === patientEditOverlay) closePatientEditModal()
            })
        }

        function populateViewEditForm(patient) {
            if (!patient) return
            var ev = function (input) { return (input != null && input !== '') ? String(input) : '' }
            var editLastname = document.getElementById('doctorPrViewEditLastname')
            var editFirstname = document.getElementById('doctorPrViewEditFirstname')
            var editMiddlename = document.getElementById('doctorPrViewEditMiddlename')
            var editBirthdate = document.getElementById('doctorPrViewEditBirthdate')
            var editCivilStatus = document.getElementById('doctorPrViewEditCivilStatus')
            var editNationalitySelect = document.getElementById('doctorPrViewEditNationalitySelect')
            var editNationality = document.getElementById('doctorPrViewEditNationality')
            var editOccupation = document.getElementById('doctorPrViewEditOccupation')
            var editAddress = document.getElementById('doctorPrViewEditAddress')
            var editPhilhealth = document.getElementById('doctorPrViewEditPhilhealth')
            var editEmergencyContact = document.getElementById('doctorPrViewEditEmergencyContact')
            var editEmergencyContactNumber = document.getElementById('doctorPrViewEditEmergencyContactNumber')
            var editContact = document.getElementById('doctorPrViewEditContact')
            var editEmail = document.getElementById('doctorPrViewEditEmail')
            var editProfilePreview = document.getElementById('doctorPrViewEditProfilePreview')
            var editProfileUpload = document.getElementById('doctorPrViewEditProfileUpload')

            if (editLastname) editLastname.value = ev(patient && patient.lastname)
            if (editFirstname) editFirstname.value = ev(patient && patient.firstname)
            if (editMiddlename) editMiddlename.value = ev(patient && patient.middlename)
            if (editBirthdate) editBirthdate.value = patient && patient.birthdate ? String(patient.birthdate).substring(0, 10) : ''
            if (editCivilStatus) editCivilStatus.value = patient && patient.civil_status ? String(patient.civil_status) : ''
            // Sex radio
            var sexRadios = document.querySelectorAll('input[name="doctorPrViewEditSex"]')
            var patientSex = patient && patient.sex ? String(patient.sex) : ''
            sexRadios.forEach(function (r) { r.checked = r.value === patientSex })

            // Nationality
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
            if (editPhilhealth) editPhilhealth.value = patient && patient.philhealth_number ? String(patient.philhealth_number) : ''
            if (editEmergencyContact) editEmergencyContact.value = ev(patient && patient.emergency_contact)
            if (editEmergencyContactNumber) editEmergencyContactNumber.value = ev(patient && patient.emergency_contact_number)
            if (editContact) editContact.value = patient && patient.contact_number ? String(patient.contact_number) : ''
            if (editEmail) editEmail.value = patient && patient.email ? String(patient.email) : ''
            doctorSyncPortalEditState(patient)

            // Profile photo preview
            var profileImg = patient && patient.prof_path_url ? String(patient.prof_path_url) : ''
            if (editProfilePreview) {
                editProfilePreview.innerHTML = profileImg
                    ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                    : '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
            }

            // Re-attach file upload listener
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

        function viewEditModeToggle(showEdit) {
            var display = document.getElementById('doctorPrViewProfileDisplay')
            var edit = document.getElementById('doctorPrViewProfileEdit')
            var editBtn = document.getElementById('doctorPrViewEditBtn')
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

        if (viewEditBtn) {
            viewEditBtn.addEventListener('click', function () {
                if (!currentPatientId) return
                var isEditing = document.getElementById('doctorPrViewProfileEdit') && !document.getElementById('doctorPrViewProfileEdit').classList.contains('hidden')
                if (isEditing) {
                    // Cancel - switch back to display
                    viewEditModeToggle(false)
                    return
                }
                // Switch to edit mode - populate form
                var patient = findPatientById(currentPatientId)
                if (!patient) return
                populateViewEditForm(patient)
                viewEditModeToggle(true)
            })
        }

        // View edit form submit
        var doctorPrViewEditForm = document.getElementById('doctorPrViewEditForm')
        var doctorPrViewEditSave = document.getElementById('doctorPrViewEditSave')
        var doctorPrViewEditSpinner = document.getElementById('doctorPrViewEditSpinner')
        var doctorPrViewEditSaveLabel = document.getElementById('doctorPrViewEditSaveLabel')
        var doctorPrViewEditError = document.getElementById('doctorPrViewEditError')
        var doctorPrViewEditCancel = document.getElementById('doctorPrViewEditCancel')
        var doctorViewEditSaveConfirming = false

        if (doctorPrViewEditCancel) {
            doctorPrViewEditCancel.addEventListener('click', function () {
                viewEditModeToggle(false)
                if (doctorPrViewEditError) {
                    doctorPrViewEditError.classList.add('hidden')
                    doctorPrViewEditError.textContent = ''
                }
            })
        }

        if (doctorPrViewEditForm) {
            doctorPrViewEditForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!currentPatientId) return
                if (doctorPrViewEditError) {
                    doctorPrViewEditError.classList.add('hidden')
                    doctorPrViewEditError.textContent = ''
                }
                if (doctorViewEditSaveConfirming) {
                    doctorViewEditSaveConfirming = false
                } else {
                    confirmPatientEditAction('Are you sure you want to save these changes?', 'Confirm changes')
                        .then(function (confirmed) {
                            if (!confirmed) return
                            doctorViewEditSaveConfirming = true
                            if (doctorPrViewEditForm) doctorPrViewEditForm.dispatchEvent(new Event('submit', { cancelable: true }))
                        })
                    return
                }
                if (doctorPrViewEditSave) doctorPrViewEditSave.disabled = true
                if (doctorPrViewEditSpinner) doctorPrViewEditSpinner.classList.remove('hidden')
                if (doctorPrViewEditSaveLabel) doctorPrViewEditSaveLabel.textContent = 'Saving...'

                var firstname = document.getElementById('doctorPrViewEditFirstname')
                var lastname = document.getElementById('doctorPrViewEditLastname')
                var middlename = document.getElementById('doctorPrViewEditMiddlename')
                var birthdate = document.getElementById('doctorPrViewEditBirthdate')
                var civilStatus = document.getElementById('doctorPrViewEditCivilStatus')
                var editNationalitySelect = document.getElementById('doctorPrViewEditNationalitySelect')
                var editNationality = document.getElementById('doctorPrViewEditNationality')
                var occupation = document.getElementById('doctorPrViewEditOccupation')
                var address = document.getElementById('doctorPrViewEditAddress')
                var philhealth = document.getElementById('doctorPrViewEditPhilhealth')
                var emergencyContact = document.getElementById('doctorPrViewEditEmergencyContact')
                var emergencyContactNumber = document.getElementById('doctorPrViewEditEmergencyContactNumber')
                var contact = document.getElementById('doctorPrViewEditContact')
                var email = document.getElementById('doctorPrViewEditEmail')

                var sexVal = ''
                document.querySelectorAll('input[name="doctorPrViewEditSex"]').forEach(function (r) {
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
                    address: address ? address.value.trim() : '',
                    philhealth_number: philhealth ? philhealth.value.trim() : '',
                    emergency_contact: emergencyContact ? emergencyContact.value.trim() : '',
                    emergency_contact_number: emergencyContactNumber ? emergencyContactNumber.value.trim() : '',
                    email: email ? email.value.trim() : '',
                    contact_number: contact ? contact.value.trim() : '',
                }

                var uploadInput = document.getElementById('doctorPrViewEditProfileUpload')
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

                apiFetch(apiBaseUrl + '/patients/' + encodeURIComponent(currentPatientId), {
                    method: 'POST',
                    body: fd,
                }, false)
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data }
                        }).catch(function () {
                            return { ok: false, data: null }
                        })
                    })
                    .then(function (result) {
                        if (doctorPrViewEditSave) doctorPrViewEditSave.disabled = false
                        if (doctorPrViewEditSpinner) doctorPrViewEditSpinner.classList.add('hidden')
                        if (doctorPrViewEditSaveLabel) doctorPrViewEditSaveLabel.textContent = 'Save changes'

                        if (!result || !result.ok) {
                            var msg = (result && result.data && result.data.message) ? String(result.data.message) : 'Failed to save patient info.'
                            if (doctorPrViewEditError) {
                                doctorPrViewEditError.textContent = msg
                                doctorPrViewEditError.classList.remove('hidden')
                            }
                            if (typeof showToast === 'function') showToast(msg, 'error')
                            return
                        }

                        // Update display and switch back
                        var merged = result.data || {}
                        mergePatientRecord(merged)
                        viewEditModeToggle(false)
                        if (typeof showToast === 'function') showToast('Patient updated successfully.', 'success')
                    })
                    .catch(function (err) {
                        if (doctorPrViewEditSave) doctorPrViewEditSave.disabled = false
                        if (doctorPrViewEditSpinner) doctorPrViewEditSpinner.classList.add('hidden')
                        if (doctorPrViewEditSaveLabel) doctorPrViewEditSaveLabel.textContent = 'Save changes'
                        if (doctorPrViewEditError) {
                            doctorPrViewEditError.textContent = 'An unexpected error occurred.'
                            doctorPrViewEditError.classList.remove('hidden')
                        }
                        if (typeof showToast === 'function') showToast('Network error.', 'error')
                    })
            })
        }

        // ── Activate Patient Portal button ──
        if (doctorViewActivatePortalBtn) {
            doctorViewActivatePortalBtn.addEventListener('click', function () {
                if (!currentPatientId) return
                var patient = findPatientById(currentPatientId)
                if (patient && patient.account_activated) {
                    if (typeof showToast === 'function') showToast('Patient portal is already activated.', 'success')
                    doctorSyncPortalEditState(patient)
                    return
                }

                var emailInput = document.getElementById('doctorPrViewEditEmail')
                var emailValue = emailInput ? String(emailInput.value || '').trim() : ''
                if (!emailValue) {
                    if (doctorPrViewEditError) {
                        doctorPrViewEditError.textContent = 'Enter an email first before activating the patient portal.'
                        doctorPrViewEditError.classList.remove('hidden')
                    }
                    return
                }

                if (!patientEditConfirmOverlay || !patientEditConfirmMessage || !patientEditConfirmOk || !patientEditConfirmCancel) {
                    if (typeof showToast === 'function') showToast('Confirmation dialog not available.', 'error')
                    return
                }
                patientEditConfirmMessage.textContent = 'Activate patient portal for this patient?'
                var confirmHtml = '<div class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-left">' +
                    '<div class="text-[0.7rem] text-slate-500">Email</div>' +
                    '<div class="text-[0.8rem] font-semibold text-slate-800 break-all">' + escapeHtml(emailValue) + '</div>' +
                '</div>'
                var confirmDetails = document.getElementById('doctorPrEditConfirmDetails')
                if (confirmDetails) confirmDetails.innerHTML = confirmHtml
                patientEditConfirmResolver = function (confirmed) {
                    patientEditConfirmResolver = null
                    if (!confirmed) return
                    if (doctorPrViewEditError) {
                        doctorPrViewEditError.classList.add('hidden')
                        doctorPrViewEditError.textContent = ''
                    }
                    doctorViewActivatePortalBtn.disabled = true
                    if (doctorViewActivatePortalSpinner) doctorViewActivatePortalSpinner.classList.remove('hidden')
                    if (doctorViewActivatePortalLabel) doctorViewActivatePortalLabel.textContent = 'Activating...'

                    apiFetch(apiBaseUrl + '/patients/' + encodeURIComponent(currentPatientId) + '/activate-portal', {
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
                                if (doctorPrViewEditError) {
                                    doctorPrViewEditError.textContent = message
                                    doctorPrViewEditError.classList.remove('hidden')
                                }
                                if (typeof showToast === 'function') showToast(message, 'error')
                                return
                            }

                            var merged = result.data && result.data.patient ? result.data.patient : (result.data || {})
                            if (merged && merged.user_id != null) {
                                mergePatientRecord(merged)
                            }

                            if (typeof showToast === 'function') {
                                showToast('Patient portal activated. Temporary credentials were emailed.', 'success')
                            }
                            viewEditModeToggle(false)
                            if (currentPatientId) loadPatientPanelData(currentPatientId)
                        })
                        .catch(function () {
                            if (doctorPrViewEditError) {
                                doctorPrViewEditError.textContent = 'Network error while activating patient portal.'
                                doctorPrViewEditError.classList.remove('hidden')
                            }
                            if (typeof showToast === 'function') showToast('Network error.', 'error')
                        })
                        .finally(function () {
                            if (doctorViewActivatePortalSpinner) doctorViewActivatePortalSpinner.classList.add('hidden')
                            if (doctorViewActivatePortalLabel) doctorViewActivatePortalLabel.textContent = 'Activate Patient Portal'
                            var latestPatient = findPatientById(currentPatientId)
                            if (latestPatient && latestPatient.account_activated) {
                                doctorSyncPortalEditState(latestPatient)
                            } else {
                                doctorViewActivatePortalBtn.disabled = false
                            }
                        })
                }
                patientEditConfirmOverlay.classList.remove('hidden')
                patientEditConfirmOverlay.classList.add('flex')
            })
        }

        // ── Resend Credentials modal helpers ──
        var doctorResendConfirmResolver = null
        var doctorResendCountdownTimer = null
        var doctorResendHoldSeconds = 3

        function doctorOpenResendCredentialsConfirm(email) {
            return new Promise(function (resolve) {
                if (!doctorResendOverlay || !doctorResendOkBtn || !doctorResendCancelBtn) {
                    resolve(window.confirm('Are you sure you want to reset and resend credentials?'))
                    return
                }
                doctorResendConfirmResolver = resolve
                if (doctorResendEmail) doctorResendEmail.textContent = email || '-'
                doctorResendOverlay.classList.remove('hidden')
                doctorResendOverlay.classList.add('flex')
                doctorStartResendCountdown()
            })
        }

        function doctorStartResendCountdown() {
            doctorStopResendCountdown()
            var left = doctorResendHoldSeconds
            if (doctorResendOkBtn) doctorResendOkBtn.disabled = true
            if (doctorResendOkLabel) doctorResendOkLabel.textContent = 'Confirm Reset (' + left + 's)'
            doctorResendCountdownTimer = setInterval(function () {
                left--
                if (left > 0) {
                    if (doctorResendOkLabel) doctorResendOkLabel.textContent = 'Confirm Reset (' + left + 's)'
                } else {
                    doctorStopResendCountdown()
                    if (doctorResendOkLabel) doctorResendOkLabel.textContent = 'Confirm Reset'
                    if (doctorResendOkBtn) doctorResendOkBtn.disabled = false
                }
            }, 1000)
        }

        function doctorStopResendCountdown() {
            if (doctorResendCountdownTimer) {
                clearInterval(doctorResendCountdownTimer)
                doctorResendCountdownTimer = null
            }
        }

        function doctorCloseResendConfirm(confirmed) {
            doctorStopResendCountdown()
            if (doctorResendOverlay) {
                doctorResendOverlay.classList.add('hidden')
                doctorResendOverlay.classList.remove('flex')
            }
            var resolver = doctorResendConfirmResolver
            doctorResendConfirmResolver = null
            if (typeof resolver === 'function') resolver(!!confirmed)
        }

        if (doctorResendOkBtn) {
            doctorResendOkBtn.addEventListener('click', function () {
                if (!doctorResendOkBtn.disabled) doctorCloseResendConfirm(true)
            })
        }
        if (doctorResendCancelBtn) doctorResendCancelBtn.addEventListener('click', function () { doctorCloseResendConfirm(false) })
        if (doctorResendOverlay) {
            doctorResendOverlay.addEventListener('click', function (e) {
                if (e.target === doctorResendOverlay) doctorCloseResendConfirm(false)
            })
        }

        // ── Resend Credentials button ──
        if (doctorViewResendBtn) {
            doctorViewResendBtn.addEventListener('click', function () {
                if (!currentPatientId) return
                var patient = findPatientById(currentPatientId)
                if (patient && !patient.account_activated) {
                    if (typeof showToast === 'function') showToast('Activate the patient portal first.', 'error')
                    return
                }
                var emailInput = document.getElementById('doctorPrViewEditEmail')
                var emailValue = emailInput ? String(emailInput.value || '').trim() : ''
                if (!emailValue) {
                    if (doctorPrViewEditError) {
                        doctorPrViewEditError.textContent = 'Enter the patient email first before resending credentials.'
                        doctorPrViewEditError.classList.remove('hidden')
                    }
                    return
                }
                doctorOpenResendCredentialsConfirm(emailValue).then(function (confirmed) {
                    if (!confirmed) return
                    if (doctorPrViewEditError) {
                        doctorPrViewEditError.classList.add('hidden')
                        doctorPrViewEditError.textContent = ''
                    }
                    if (doctorViewResendBtn) doctorViewResendBtn.disabled = true
                    if (doctorViewResendSpinner) doctorViewResendSpinner.classList.remove('hidden')
                    if (doctorViewResendLabel) doctorViewResendLabel.textContent = 'Resending...'

                    apiFetch(apiBaseUrl + '/patients/' + encodeURIComponent(currentPatientId) + '/resend-credentials', {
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
                                if (doctorPrViewEditError) {
                                    doctorPrViewEditError.textContent = message
                                    doctorPrViewEditError.classList.remove('hidden')
                                }
                                if (typeof showToast === 'function') showToast(message, 'error')
                                return
                            }
                            var merged = result.data && result.data.patient ? result.data.patient : (result.data || {})
                            if (merged && merged.user_id != null) {
                                mergePatientRecord(merged)
                            }
                            if (typeof showToast === 'function') {
                                showToast('Credentials reset. New temporary password was emailed to the patient.', 'success')
                            }
                            viewEditModeToggle(false)
                            if (currentPatientId) loadPatientPanelData(currentPatientId)
                        })
                        .catch(function () {
                            if (doctorPrViewEditError) {
                                doctorPrViewEditError.textContent = 'Network error while resending credentials.'
                                doctorPrViewEditError.classList.remove('hidden')
                            }
                            if (typeof showToast === 'function') showToast('Network error.', 'error')
                        })
                        .finally(function () {
                            if (doctorViewResendSpinner) doctorViewResendSpinner.classList.add('hidden')
                            if (doctorViewResendLabel) doctorViewResendLabel.textContent = 'Resend Credentials'
                            var latestPatient = findPatientById(currentPatientId)
                            if (latestPatient && latestPatient.account_activated) {
                                doctorSyncPortalEditState(latestPatient)
                            } else {
                                if (doctorViewResendBtn) doctorViewResendBtn.disabled = false
                            }
                        })
                })
            })
        }

        if (patientEditForm) {
            patientEditForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!editingPatientId) return
                if (patientEditSave && patientEditSave.disabled) return

                showPatientEditError('')

                var firstname = patientEditFirstname ? String(patientEditFirstname.value || '').trim() : ''
                var middlename = patientEditMiddlename ? String(patientEditMiddlename.value || '').trim() : ''
                var lastname = patientEditLastname ? String(patientEditLastname.value || '').trim() : ''
                var contact = patientEditContact ? String(patientEditContact.value || '').trim() : ''

                if (!isValidName(firstname) || !isValidName(middlename) || !isValidName(lastname)) {
                    showPatientEditError('Name fields must contain letters only.')
                    return
                }
                if (contact && contact !== '+63' && !isValidPhilippinesNumber(contact)) {
                    showPatientEditError('Contact number must be a valid PH number starting with +63 and 10 digits.')
                    return
                }

                confirmPatientEditAction('Are you sure you want to save these changes?', 'Confirm changes')
                    .then(function (confirmed) {
                        if (!confirmed) return

                        setPatientEditSubmitting(true)

                        var formData = new FormData()
                        formData.append('_method', 'PUT')

                        function val(el) { return el ? String(el.value || '').trim() : '' }
                        function appendIf(key, value) {
                            if (value !== null && value !== undefined && value !== '') formData.append(key, value)
                        }

                        appendIf('firstname', val(patientEditFirstname))
                        formData.append('middlename', val(patientEditMiddlename) || '')
                        appendIf('lastname', val(patientEditLastname))
                        var sexVal = patientEditSexMale && patientEditSexMale.checked ? 'Male' : (patientEditSexFemale && patientEditSexFemale.checked ? 'Female' : null)
                        appendIf('sex', sexVal)
                        appendIf('birthdate', val(patientEditBirthdate))
                        appendIf('civil_status', val(patientEditCivilStatus))
                        var nationalityVal = ''
                        if (patientEditNationalitySelect) {
                            if (patientEditNationalitySelect.value === '__others__') {
                                nationalityVal = patientEditNationality ? String(patientEditNationality.value || '').trim() : ''
                            } else {
                                nationalityVal = patientEditNationalitySelect.value
                            }
                        }
                        appendIf('nationality', nationalityVal)
                        appendIf('address', val(patientEditAddress))
                        formData.append('from_opol', !!(patientEditFromOpolYes && patientEditFromOpolYes.getAttribute('aria-pressed') === 'true') ? 1 : 0)
                        appendIf('occupation', val(patientEditOccupation))
                        appendIf('emergency_contact', val(patientEditEmergencyContact))
                        var emergencyContactNumber = val(patientEditEmergencyContactNumber)
                        appendIf('emergency_contact_number', emergencyContactNumber ? parsePhoneRaw(emergencyContactNumber) : null)
                        var philhealthRaw = val(patientEditPhilhealth).replace(/[^\d]/g, '')
                        appendIf('philhealth_number', philhealthRaw)
                        var contactRaw = val(patientEditContact)
                        appendIf('contact_number', contactRaw ? parsePhoneRaw(contactRaw) : null)

                        if (patientEditProfileUpload && patientEditProfileUpload.files && patientEditProfileUpload.files[0]) {
                            formData.append('prof_path', patientEditProfileUpload.files[0])
                        }

                        apiFetch(apiBaseUrl + '/patients/' + encodeURIComponent(editingPatientId), {
                            method: 'POST',
                            body: formData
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
                                    if (result.status === 422 && result.data && result.data.errors) {
                                        var firstKey = Object.keys(result.data.errors)[0]
                                        var message = firstKey && result.data.errors[firstKey] && result.data.errors[firstKey][0]
                                            ? result.data.errors[firstKey][0]
                                            : 'Validation error.'
                                        showPatientEditError(String(message))
                                    } else {
                                        var fallback = result.data && result.data.message ? result.data.message : 'Failed to update patient.'
                                        showPatientEditError(String(fallback))
                                    }
                                    return
                                }

                                mergePatientRecord(result.data || {})
                                closePatientEditModal()
                                showPatientEditSuccess('Changes saved.')
                            })
                            .catch(function () {
                                showPatientEditError('Network error while updating patient.')
                            })
                            .finally(function () {
                                setPatientEditSubmitting(false)
                            })
                    })
                    .catch(function () {})
            })
        }

        if (ageFilterButtons.length) {
            ageFilterButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeAgeFilter = this.getAttribute('data-age-filter') || 'all'
                    setAgeFilterActiveStyles()
                    currentPage = 1
                    loadPatients(1)
                })
            })
        }

        if (patientsTableBody) {
            patientsTableBody.addEventListener('click', function (event) {
                var target = event && event.target ? event.target : null

                var vitalsBtn = target && target.closest ? target.closest('.doctor-pr-open-vitals') : null
                if (vitalsBtn) {
                    var vitalsPatientId = vitalsBtn.getAttribute('data-patient-id')
                    if (!vitalsPatientId) return
                    viewEditModeToggle(false)
                    currentPatientId = String(vitalsPatientId)
                    var vitalsPatient = findPatientById(vitalsPatientId)
                    populatePatientDetails(vitalsPatient)
                    // Same Patient Details modal, opened as a vitals-only screen.
                    openViewModal('vitals', true)
                    loadPatientPanelData(vitalsPatientId)
                    return
                }

                var btn = target && target.closest ? target.closest('.doctor-pr-open-panel') : null
                if (!btn) return

                var patientId = btn.getAttribute('data-patient-id')
                if (!patientId) return

                // The full profile page takes over the dashboard content. The
                // modal below is still the entry point for the vitals action
                // and the record generation.
                if (typeof window.openPatientProfilePage === 'function') {
                    window.openPatientProfilePage(patientId)
                    return
                }

                // Reset to display mode first
                viewEditModeToggle(false)
                // Set currentPatientId so setViewTab works
                currentPatientId = String(patientId)
                var patient = findPatientById(patientId)
                populatePatientDetails(patient)
                openViewModal()
                loadPatientPanelData(patientId)
            })
        }

        if (viewClose) viewClose.addEventListener('click', closeViewModal)
        if (tabDrawerClose) tabDrawerClose.addEventListener('click', closeTabDrawer)
        if (viewOverlay) {
            viewOverlay.addEventListener('click', function (e) {
                if (e.target === viewOverlay) closeViewModal()
            })
        }

        // View tab switching
        viewTabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tabKey = this.getAttribute('data-view-tab') || 'profile'
                setViewTab(tabKey)
            })
        })

        // Medical Background click handlers: add entry, edit, save, cancel
        var bgContainer = viewTabContents['background']
        if (bgContainer) {
            bgContainer.addEventListener('click', function (e) {
                // + Add entry button
                var addBtn = e.target.closest('.medbg-add-btn')
                if (addBtn) {
                    e.preventDefault()
                    var tbody = bgContainer.querySelector('table tbody')
                    if (!tbody) return
                    var uid = 'new-' + Date.now()
                    var dtPicker = '<input type="date" class="medbg-' + uid + '-date w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">'
                    var tr = document.createElement('tr')
                    tr.className = 'border-b border-green-200 bg-green-50/40'
                    tr.setAttribute('data-new-row', uid)
                    tr.innerHTML =
                        '<td class="py-2 pr-4">' +
                            '<select class="medbg-' + uid + '-cat w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' +
                                buildCategoryOptions('') +
                            '</select>' +
                        '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="text" class="medbg-' + uid + '-name w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="e.g. Penicillin">' +
                        '</td>' +
                        '<td class="py-2 pr-4">' + dtPicker + '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="date" class="medbg-' + uid + '-proc w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400">' +
                        '</td>' +
                        '<td class="py-2 pr-4">' +
                            '<input type="text" class="medbg-' + uid + '-notes w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400" placeholder="Notes">' +
                        '</td>' +
                        '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                            '<button type="button" class="medbg-new-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-new-uid="' + uid + '">Save</button>' +
                            '<button type="button" class="medbg-new-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-new-uid="' + uid + '">Cancel</button>' +
                        '</td>'
                    tbody.insertBefore(tr, tbody.firstChild)
                    return
                }

                // Edit existing entry button
                var editBtn = e.target.closest('.medbg-edit-btn')
                if (editBtn) {
                    medBgEditingId = editBtn.getAttribute('data-medbg-id') || null
                    renderViewTabContent('background')
                    return
                }

                // Cancel editing existing entry
                var editCancel = e.target.closest('.medbg-edit-cancel')
                if (editCancel) {
                    medBgEditingId = null
                    renderViewTabContent('background')
                    return
                }

                // Save edited entry
                var editSave = e.target.closest('.medbg-edit-save')
                if (editSave && !editSave.disabled) {
                    var rowId = editSave.getAttribute('data-medbg-id')
                    if (!rowId) return
                    var prefix = 'medbg-edit-' + rowId
                    var catEl = bgContainer.querySelector('.' + prefix + '-cat')
                    var nameEl = bgContainer.querySelector('.' + prefix + '-name')
                    var dateEl = bgContainer.querySelector('.' + prefix + '-date')
                    var procEl = bgContainer.querySelector('.' + prefix + '-proc')
                    var notesEl = bgContainer.querySelector('.' + prefix + '-notes')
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
                        medBgEditingId = null
                        if (typeof showToast === 'function') showToast('Entry updated.', 'success')
                        // Reload only medical backgrounds for immediate UI update
                        apiFetch(apiBaseUrl + "/medical-backgrounds?per_page=15&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                            .then(function (result) {
                                cachedMedBgRows = (!result || !result.ok || !result.data) ? [] : (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []))
                                renderViewTabContent('background')
                            })
                    }).catch(function () {
                        editSave.disabled = false
                        editSave.textContent = 'Save'
                        if (typeof showToast === 'function') showToast('Failed to update entry.', 'error')
                    })
                    return
                }

                // Save new entry
                var saveBtn = e.target.closest('.medbg-new-save')
                if (!saveBtn || saveBtn.disabled) return
                var uid = saveBtn.getAttribute('data-new-uid')
                if (!uid) return
                var prefix = 'medbg-' + uid
                var catEl = bgContainer.querySelector('.' + prefix + '-cat')
                var nameEl = bgContainer.querySelector('.' + prefix + '-name')
                var dateEl = bgContainer.querySelector('.' + prefix + '-date')
                var procEl = bgContainer.querySelector('.' + prefix + '-proc')
                var notesEl = bgContainer.querySelector('.' + prefix + '-notes')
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
                    patient_id: currentPatientId,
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
                    // Reload only medical backgrounds for immediate UI update
                    apiFetch(apiBaseUrl + "/medical-backgrounds?per_page=15&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                        .then(function (result) {
                            cachedMedBgRows = (!result || !result.ok || !result.data) ? [] : (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []))
                            renderViewTabContent('background')
                        })
                }).catch(function () {
                    saveBtn.disabled = false
                    saveBtn.textContent = 'Save'
                    if (typeof showToast === 'function') showToast('Failed to save entry.', 'error')
                })
            })

            // Cancel new entry (delegated)
            bgContainer.addEventListener('click', function (e) {
                var cancelBtn = e.target.closest('.medbg-new-cancel')
                if (!cancelBtn) return
                var uid = cancelBtn.getAttribute('data-new-uid')
                if (!uid) return
                var row = bgContainer.querySelector('tr[data-new-row="' + uid + '"]')
                if (row) row.remove()
            })
        }

        // Vitals History click handlers: add entry, edit, save, cancel
        var vitalsContainer = viewTabContents['vitals']
        if (vitalsContainer) {
            var reloadVitals = function () {
                apiFetch(apiBaseUrl + "/vitals?per_page=15&patient_id=" + encodeURIComponent(currentPatientId), { method: 'GET' })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                    .then(function (result) {
                        cachedVitalRows = (!result || !result.ok || !result.data) ? [] : (Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : []))
                        renderViewTabContent('vitals')
                    })
            }
            var vitalsPayload = function (prefix) {
                var bpEl = vitalsContainer.querySelector('.' + prefix + '-bp')
                var heightEl = vitalsContainer.querySelector('.' + prefix + '-height')
                var weightEl = vitalsContainer.querySelector('.' + prefix + '-weight')
                var tempEl = vitalsContainer.querySelector('.' + prefix + '-temp')
                var pulseEl = vitalsContainer.querySelector('.' + prefix + '-pulse')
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
            var vitalsRowInputs = function (uid) {
                var prefix = 'vital-' + uid
                var cls = prefix + '-in w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs text-slate-700 outline-none focus:border-green-400'
                return '<td class="py-2 pr-4 text-[0.72rem] text-slate-500 whitespace-nowrap">Now</td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" class="' + prefix + '-height ' + cls + '" placeholder="cm"></td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="0.01" class="' + prefix + '-weight ' + cls + '" placeholder="kg"></td>' +
                    '<td class="py-2 pr-4"><input type="text" maxlength="20" class="' + prefix + '-bp ' + cls + '" placeholder="120/80"></td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="0.1" class="' + prefix + '-temp ' + cls + '" placeholder="°C"></td>' +
                    '<td class="py-2 pr-4"><input type="number" min="0" step="1" class="' + prefix + '-pulse ' + cls + '" placeholder="bpm"></td>' +
                    '<td class="py-2 pr-4 text-right whitespace-nowrap">' +
                        '<button type="button" class="vital-new-save px-2 py-1 rounded-lg border border-green-300 bg-green-600 text-[0.7rem] font-semibold text-white hover:bg-green-700 disabled:opacity-50" data-new-uid="' + uid + '">Save</button>' +
                        '<button type="button" class="vital-new-cancel ml-1 px-2 py-1 rounded-lg border border-slate-200 bg-white text-[0.7rem] font-semibold text-slate-500 hover:bg-slate-50" data-new-uid="' + uid + '">Cancel</button>' +
                    '</td>'
            }

            vitalsContainer.addEventListener('click', function (e) {
                function addNewVitalsRow() {
                    var tbody = vitalsContainer.querySelector('table tbody')
                    if (!tbody) return
                    var uid = 'new-' + Date.now()
                    var tr = document.createElement('tr')
                    tr.className = 'border-b border-green-200 bg-green-50/40'
                    tr.setAttribute('data-new-row', uid)
                    tr.innerHTML = vitalsRowInputs(uid)
                    tbody.insertBefore(tr, tbody.firstChild)
                }

                // + Add vitals button
                var addBtn = e.target.closest('.vital-add-btn')
                if (addBtn) {
                    e.preventDefault()
                    if (vitalEditingId || vitalsContainer.querySelector('tr[data-new-row]')) {
                        canDiscardVitals(function () {
                            discardVitalsDraft()
                            renderViewTabContent('vitals')
                            addNewVitalsRow()
                        })
                        return
                    }
                    addNewVitalsRow()
                    return
                }

                // Edit existing entry button
                var editBtn = e.target.closest('.vital-edit-btn')
                if (editBtn) {
                    var nextVitalId = editBtn.getAttribute('data-vital-id') || null
                    if (vitalEditingId || vitalsContainer.querySelector('tr[data-new-row]')) {
                        canDiscardVitals(function () {
                            discardVitalsDraft()
                            vitalEditingId = nextVitalId
                            renderViewTabContent('vitals')
                        })
                        return
                    }
                    vitalEditingId = nextVitalId
                    renderViewTabContent('vitals')
                    return
                }

                // Cancel editing existing entry
                var editCancel = e.target.closest('.vital-edit-cancel')
                if (editCancel) {
                    canDiscardVitals(function () {
                        discardVitalsDraft()
                        renderViewTabContent('vitals')
                    })
                    return
                }

                // Save edited entry
                var editSave = e.target.closest('.vital-edit-save')
                if (editSave && !editSave.disabled) {
                    var vitalId = editSave.getAttribute('data-vital-id')
                    if (!vitalId) return
                    var prefix = 'vital-edit-' + vitalId
                    var payload = vitalsPayload(prefix)
                    if (!payload) {
                        if (typeof showToast === 'function') showToast('Provide at least one vital sign.', 'error')
                        return
                    }
                    editSave.disabled = true
                    editSave.textContent = 'Saving...'
                    payload.patient_id = currentPatientId
                    window.apiFetch(apiBaseUrl + '/vitals/' + encodeURIComponent(vitalId), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    }).then(function (res) {
                        if (!res.ok) throw new Error('Update failed')
                        vitalEditingId = null
                        if (typeof showToast === 'function') showToast('Vitals updated.', 'success')
                        reloadVitals()
                    }).catch(function () {
                        editSave.disabled = false
                        editSave.textContent = 'Save'
                        if (typeof showToast === 'function') showToast('Failed to update vitals.', 'error')
                    })
                    return
                }

                // Save new entry
                var saveBtn = e.target.closest('.vital-new-save')
                if (!saveBtn || saveBtn.disabled) return
                var uid = saveBtn.getAttribute('data-new-uid')
                if (!uid) return
                var prefix = 'vital-' + uid
                var payload = vitalsPayload(prefix)
                if (!payload) {
                    if (typeof showToast === 'function') showToast('Provide at least one vital sign.', 'error')
                    return
                }
                saveBtn.disabled = true
                saveBtn.textContent = 'Saving...'
                payload.patient_id = currentPatientId
                window.apiFetch(apiBaseUrl + '/vitals', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                }).then(function (res) {
                    if (!res.ok) throw new Error('Save failed')
                    if (typeof showToast === 'function') showToast('Vitals added.', 'success')
                    reloadVitals()
                }).catch(function () {
                    saveBtn.disabled = false
                    saveBtn.textContent = 'Save'
                    if (typeof showToast === 'function') showToast('Failed to save vitals.', 'error')
                })
            })

            // Cancel new entry (delegated)
            vitalsContainer.addEventListener('click', function (e) {
                var cancelBtn = e.target.closest('.vital-new-cancel')
                if (!cancelBtn) return
                var uid = cancelBtn.getAttribute('data-new-uid')
                if (!uid) return
                var row = vitalsContainer.querySelector('tr[data-new-row="' + uid + '"]')
                if (!row) return
                canDiscardVitals(function () { row.remove() })
            })
        }

        setAgeFilterActiveStyles()
        closeViewModal()
        loadPatients(1)

        var prRefreshBtn = document.getElementById('doctorPrRefreshBtn')
        if (prRefreshBtn) {
            prRefreshBtn.addEventListener('click', function () { loadPatients(1) })
        }

        // ── Generate Patient Records Report ──

        function todayIsoDate() {
            var d = new Date()
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
        }

        function fetchWithAuth(url, options) {
            options = options || {}
            options.headers = options.headers || {}
            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
            if (token) {
                options.headers['Authorization'] = 'Bearer ' + token
            }
            options.headers['X-Requested-With'] = 'XMLHttpRequest'
            options.credentials = 'include'
            return fetch(url, options)
        }

        var prReportModal = document.getElementById('doctorPrReportModal')
        var prReportModalCard = document.getElementById('doctorPrReportModalCard')
        var prReportModalCloseBtn = document.getElementById('doctorPrReportModalCloseBtn')
        var prReportModalTitle = document.getElementById('doctorPrReportModalTitle')
        var prReportModalSubtitle = document.getElementById('doctorPrReportModalSubtitle')
        var prReportModalForm = document.getElementById('doctorPrReportModalForm')
        var prReportPreviewWrap = document.getElementById('doctorPrReportPreviewWrap')
        var prReportPreviewFrame = document.getElementById('doctorPrReportPreviewFrame')
        var prReportInitialActions = document.getElementById('doctorPrReportInitialActions')
        var prReportPreviewActions = document.getElementById('doctorPrReportPreviewActions')
        var prReportCancelBtn = document.getElementById('doctorPrReportCancelBtn')
        var prReportSubmitBtn = document.getElementById('doctorPrReportSubmitBtn')
        var prReportResetBtn = document.getElementById('doctorPrReportResetBtn')
        var prReportPreviewCloseBtn = document.getElementById('doctorPrReportPreviewCloseBtn')
        var prReportPrintBtn = document.getElementById('doctorPrReportPrintBtn')
        var prReportType = document.getElementById('doctorPrReportType')
        var prReportDate = document.getElementById('doctorPrReportDate')
        var prReportStartDate = document.getElementById('doctorPrReportStartDate')
        var prReportEndDate = document.getElementById('doctorPrReportEndDate')
        var prReportSingleDateWrap = document.getElementById('doctorPrReportSingleDateWrap')
        var prReportRangeWrap = document.getElementById('doctorPrReportRangeWrap')
        var prReportFeedback = document.getElementById('doctorPrReportFeedback')
        var prReportPatientName = document.getElementById('doctorPrReportPatientName')

        var prReportSelectedPatientId = null
        var prReportPreviewLoaded = false

        function prReportSetFeedback(message, tone) {
            if (!prReportFeedback) return
            if (!message) {
                prReportFeedback.className = 'hidden rounded-2xl border px-3 py-2 text-[0.78rem]'
                prReportFeedback.textContent = ''
                return
            }
            var cls = 'rounded-2xl border px-3 py-2 text-[0.78rem] '
            if (tone === 'error') cls += 'border-rose-200 bg-rose-50 text-rose-700'
            else if (tone === 'success') cls += 'border-emerald-200 bg-emerald-50 text-emerald-700'
            else cls += 'border-slate-200 bg-slate-50 text-slate-600'
            prReportFeedback.className = cls
            prReportFeedback.textContent = message
        }

        function prReportSyncInputs() {
            var isRange = prReportType && prReportType.value === 'range'
            if (prReportSingleDateWrap) prReportSingleDateWrap.classList.toggle('hidden', isRange)
            if (prReportRangeWrap) prReportRangeWrap.classList.toggle('hidden', !isRange)
            prReportSetFeedback('', '')
        }

        function prReportSetModalMode(mode) {
            var previewMode = mode === 'preview'
            if (prReportModalCard) {
                prReportModalCard.classList.toggle('max-w-lg', !previewMode)
                prReportModalCard.classList.toggle('max-w-7xl', previewMode)
            }
            if (prReportModalForm) prReportModalForm.classList.toggle('hidden', previewMode)
            if (prReportPreviewWrap) prReportPreviewWrap.classList.toggle('hidden', !previewMode)
            if (prReportInitialActions) {
                prReportInitialActions.classList.toggle('hidden', previewMode)
                prReportInitialActions.classList.toggle('flex', !previewMode)
            }
            if (prReportPreviewActions) {
                prReportPreviewActions.classList.toggle('hidden', !previewMode)
                prReportPreviewActions.classList.toggle('flex', previewMode)
            }
            if (prReportModalTitle) prReportModalTitle.textContent = previewMode ? 'Patient medical record preview' : 'Generate patient medical record'
            if (prReportModalSubtitle) {
                prReportModalSubtitle.textContent = previewMode
                    ? 'Review the generated report here, then print it or save it as PDF when ready.'
                    : 'Choose a single date or a custom date range, then generate a report preview inside this window.'
            }
        }

        function prReportResetModal(clearDates) {
            prReportPreviewLoaded = false
            if (prReportPreviewFrame) prReportPreviewFrame.srcdoc = ''
            prReportSetModalMode('form')
            prReportSetFeedback('', '')
            if (clearDates) {
                var defaultDate = todayIsoDate()
                if (prReportType) prReportType.value = 'date'
                if (prReportDate) prReportDate.value = defaultDate
                if (prReportStartDate) prReportStartDate.value = defaultDate
                if (prReportEndDate) prReportEndDate.value = defaultDate
            }
            prReportSyncInputs()
        }

        function prReportOpenModal(patientId) {
            if (!prReportModal) return
            prReportSelectedPatientId = patientId
            var patient = findPatientById(patientId)
            if (prReportPatientName) {
                prReportPatientName.textContent = patient ? fullName(patient, 'Patient #' + patientId) : 'Patient #' + patientId
            }
            prReportModal.classList.remove('hidden')
            prReportResetModal(false)
        }

        function prReportCloseModal() {
            if (!prReportModal) return
            prReportModal.classList.add('hidden')
            prReportResetModal(false)
            prReportSelectedPatientId = null
        }

        function prReportBuildQuery() {
            if (!prReportSelectedPatientId) throw new Error('No patient selected.')
            var mode = prReportType ? prReportType.value : 'date'
            var base = '?patient_id=' + encodeURIComponent(prReportSelectedPatientId)
            if (mode === 'range') {
                var start = String(prReportStartDate ? prReportStartDate.value || '' : '').trim()
                var end = String(prReportEndDate ? prReportEndDate.value || '' : '').trim()
                if (!start || !end) throw new Error('Starting date and end date are required.')
                return base + '&start_date=' + encodeURIComponent(start) + '&end_date=' + encodeURIComponent(end)
            }
            var singleDate = String(prReportDate ? prReportDate.value || '' : '').trim()
            if (!singleDate) throw new Error('Date is required.')
            return base + '&start_date=' + encodeURIComponent(singleDate) + '&end_date=' + encodeURIComponent(singleDate)
        }

        function prReportOpenPrintableReport() {
            try {
                var query = prReportBuildQuery()
                if (!prReportSubmitBtn) return

                prReportSubmitBtn.disabled = true
                prReportSubmitBtn.textContent = 'Preparing report...'
                prReportSetFeedback('Generating report preview...', 'info')

                fetchWithAuth('/api/patients/report/print' + query + '&embed=1', {
                    headers: { 'Accept': 'text/html' }
                })
                .then(function (response) {
                    return response.text().then(function (html) {
                        return { ok: response.ok, status: response.status, html: html }
                    })
                })
                .then(function (result) {
                    if (!result.ok) {
                        if (result.status === 403) throw new Error('You are not allowed to generate this report.')
                        if (result.status === 401) throw new Error('Authentication required. Please log in again.')
                        if (result.status === 422) {
                            try {
                                var errData = JSON.parse(result.html)
                                var msg = errData && errData.message ? errData.message : 'Validation error.'
                                throw new Error(msg)
                            } catch (e) {
                                throw new Error('Validation error.')
                            }
                        }
                        var snippet = (result.html || '').substring(0, 120)
                        throw new Error('Server error (HTTP ' + result.status + ': ' + snippet + ')')
                    }
                    if (!prReportPreviewFrame) throw new Error('Report preview is unavailable.')
                    prReportPreviewLoaded = false
                    prReportPreviewFrame.srcdoc = result.html
                    prReportSetModalMode('preview')
                    prReportSetFeedback('', '')
                })
                .catch(function (error) {
                    prReportSetFeedback(error && error.message ? error.message : 'Failed to generate patient medical record.', 'error')
                })
                .finally(function () {
                    if (prReportSubmitBtn) {
                        prReportSubmitBtn.disabled = false
                        prReportSubmitBtn.textContent = 'Generate Report'
                    }
                })
            } catch (error) {
                prReportSetFeedback(error && error.message ? error.message : 'Please review the report dates.', 'error')
                if (prReportSubmitBtn) {
                    prReportSubmitBtn.disabled = false
                    prReportSubmitBtn.textContent = 'Generate Report'
                }
            }
        }

        function prReportPrintPreview() {
            if (!prReportPreviewFrame || !prReportPreviewFrame.contentWindow || !prReportPreviewLoaded) return

            var origTitle = document.title
            document.title = 'OPOL MHO - Patient Medical Record'

            prReportPreviewFrame.contentWindow.focus()
            prReportPreviewFrame.contentWindow.print()

            setTimeout(function () {
                document.title = origTitle
            }, 100)
        }

        var prReportDefaultDate = todayIsoDate()
        if (prReportDate) prReportDate.value = prReportDefaultDate
        if (prReportStartDate) prReportStartDate.value = prReportDefaultDate
        if (prReportEndDate) prReportEndDate.value = prReportDefaultDate
        if (prReportPreviewFrame) {
            prReportPreviewFrame.addEventListener('load', function () {
                prReportPreviewLoaded = true
            })
        }

        if (prReportType) prReportType.addEventListener('change', prReportSyncInputs)

        // Delegate click on Generate Records buttons
        if (patientsTableBody) {
            patientsTableBody.addEventListener('click', function (event) {
                var target = event && event.target ? event.target : null
                var btn = target && target.closest ? target.closest('.doctor-pr-generate-records') : null
                if (!btn) return
                var patientId = btn.getAttribute('data-patient-id')
                if (!patientId) return
                prReportOpenModal(patientId)
            })
        }

        if (prReportModalCloseBtn) prReportModalCloseBtn.addEventListener('click', prReportCloseModal)
        if (prReportCancelBtn) prReportCancelBtn.addEventListener('click', prReportCloseModal)
        if (prReportSubmitBtn) prReportSubmitBtn.addEventListener('click', prReportOpenPrintableReport)
        if (prReportResetBtn) prReportResetBtn.addEventListener('click', function () { prReportResetModal(true) })
        if (prReportPreviewCloseBtn) prReportPreviewCloseBtn.addEventListener('click', prReportCloseModal)
        if (prReportPrintBtn) prReportPrintBtn.addEventListener('click', prReportPrintPreview)
        if (prReportModal) {
            prReportModal.addEventListener('click', function (event) {
                if (event.target === prReportModal) prReportCloseModal()
            })
        }
        if (!window.__doctorPatientRecordsKeydownBound) {
            window.__doctorPatientRecordsKeydownBound = true
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && prReportModal && !prReportModal.classList.contains('hidden')) {
                    prReportCloseModal()
                }
            })
        }

                // ── Close all open ⋮ menus in the patient table ──
        function closeDoctorPrMenus() {
            if (!patientsTableBody) return
            patientsTableBody.querySelectorAll('[data-doctor-pr-menu-panel]').forEach(function(p) { p.classList.add('hidden') })
            patientsTableBody.querySelectorAll('button[data-doctor-pr-action="menu"]').forEach(function(b) { b.setAttribute('aria-expanded', 'false') })
        }

        // Delegate the ⋮ toggle (bound once via the __doctorPrMenuBound guard)
        if (!window.__doctorPrMenuBound) {
            window.__doctorPrMenuBound = true

            document.addEventListener('click', function (e) {
                // Toggle: any click on the ⋮ button
                var toggle = e.target.closest ? e.target.closest('button[data-doctor-pr-action="menu"]') : null
                if (toggle) {
                    e.stopPropagation()
                    var wrap = toggle.closest('[data-doctor-pr-menu]')
                    if (!wrap) return
                    var panel = wrap.querySelector('[data-doctor-pr-menu-panel]')
                    var isOpen = panel && !panel.classList.contains('hidden')
                    closeDoctorPrMenus()
                    if (panel && !isOpen) {
                        panel.classList.remove('hidden')
                        toggle.setAttribute('aria-expanded', 'true')
                    }
                    return
                }

                // Any click on one of the row's menu items closes the menu (the
                // action itself is handled by the existing delegated listeners).
                var itemBtn = e.target.closest ? e.target.closest('[data-doctor-pr-menu-panel] button') : null
                if (itemBtn) {
                    closeDoctorPrMenus()
                    return
                }

                // Any click outside the menu closes it.
                if (!e.target.closest || !e.target.closest('[data-doctor-pr-menu]')) {
                    closeDoctorPrMenus()
                }
            })

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeDoctorPrMenus()
            })
        }
        // ── Visit Details Modal ──
        var doctorVisitDetailOverlay = document.getElementById('doctorVisitDetailOverlay')
        var doctorVisitDetailClose = document.getElementById('doctorVisitDetailClose')
        var doctorVisitDetailBody = document.getElementById('doctorVisitDetailBody')

        if (doctorVisitDetailClose) {
            doctorVisitDetailClose.addEventListener('click', function () {
                if (doctorVisitDetailOverlay) { doctorVisitDetailOverlay.classList.add('hidden'); doctorVisitDetailOverlay.classList.remove('flex') }
            })
        }
        if (doctorVisitDetailOverlay) {
            doctorVisitDetailOverlay.addEventListener('click', function (e) {
                if (e.target === doctorVisitDetailOverlay) { doctorVisitDetailOverlay.classList.add('hidden'); doctorVisitDetailOverlay.classList.remove('flex') }
            })
        }

        // ── Laboratory Result Preview Modal (same-page popup) ──
        var prLabResultModal = document.getElementById('prLabResultModal')
        var prLabResultIframe = document.getElementById('prLabResultIframe')
        var prLabResultPrintBtn = document.getElementById('prLabResultPrintBtn')
        var prLabResultCloseBtn = document.getElementById('prLabResultCloseBtn')

        // The print route sits behind auth:sanctum, so a bare iframe src sends no
        // Authorization header and the modal would render the web login instead of
        // the result. The HTML is fetched with the bearer token and injected.
        function openLabResultPreview(resultId) {
            if (!prLabResultModal || !prLabResultIframe || !resultId) return
            prLabResultModal.classList.remove('hidden')
            prLabResultModal.classList.add('flex')
            prLabResultIframe.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;}</style></head><body><div>Loading preview&hellip;</div></body></html>'
            fetchWithAuth('{{ url('/print/lab-results') }}/' + encodeURIComponent(resultId) + '?embed=1', {
                headers: { 'Accept': 'text/html' }
            })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
                .then(function (res) {
                    if (!res.ok || !res.html) {
                        if (typeof showToast === 'function') showToast('Failed to load the laboratory result preview.', 'error')
                        prLabResultIframe.srcdoc = ''
                        return
                    }
                    prLabResultIframe.srcdoc = res.html
                })
                .catch(function () {
                    if (typeof showToast === 'function') showToast('Network error while loading the laboratory result.', 'error')
                    prLabResultIframe.srcdoc = ''
                })
        }

        function closeLabResultPreview() {
            if (!prLabResultModal) return
            prLabResultModal.classList.add('hidden')
            prLabResultModal.classList.remove('flex')
            if (prLabResultIframe) prLabResultIframe.srcdoc = ''
        }

        if (prLabResultCloseBtn) {
            prLabResultCloseBtn.addEventListener('click', closeLabResultPreview)
        }

        if (prLabResultModal) {
            prLabResultModal.addEventListener('click', function (e) {
                if (e.target === prLabResultModal) closeLabResultPreview()
            })
        }

        if (prLabResultPrintBtn && prLabResultIframe) {
            prLabResultPrintBtn.addEventListener('click', function () {
                var iframeWin = prLabResultIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }

        document.addEventListener('click', function (e) {
            var viewLabBtn = e.target.closest('[data-view-lab-result]')
            if (viewLabBtn) {
                e.preventDefault()
                e.stopPropagation()
                var labResultId = String(viewLabBtn.getAttribute('data-view-lab-result') || '')
                if (labResultId) openLabResultPreview(labResultId)
            }
        })

        // ── Prescription Receipt Modal (same-page popup) ──
        var prRxReceiptModal = document.getElementById('prRxReceiptModal')
        var prRxReceiptIframe = document.getElementById('prRxReceiptIframe')
        var prRxReceiptPrintBtn = document.getElementById('prRxReceiptPrintBtn')
        var prRxReceiptCloseBtn = document.getElementById('prRxReceiptCloseBtn')

        function prLoadPrintPreview(frame, url, label) {
            if (!frame) return
            frame.srcdoc = '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;}</style></head><body><div>Loading preview&hellip;</div></body></html>'
            fetchWithAuth(url, { headers: { 'Accept': 'text/html' } })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
                .then(function (res) {
                    if (!res.ok || !res.html) {
                        if (typeof showToast === 'function') showToast('Failed to load the ' + label + ' preview.', 'error')
                        frame.srcdoc = ''
                        return
                    }
                    frame.srcdoc = res.html
                })
                .catch(function () {
                    if (typeof showToast === 'function') showToast('Network error while loading the ' + label + ' preview.', 'error')
                    frame.srcdoc = ''
                })
        }

        function openRxReceiptPreview(prescriptionId) {
            if (!prRxReceiptModal || !prRxReceiptIframe || !prescriptionId) return
            var titleEl = document.getElementById('prRxReceiptTitle')
            if (titleEl) titleEl.textContent = 'Prescription Receipt'
            var subtitleEl = document.getElementById('prRxReceiptSubtitle')
            if (subtitleEl) subtitleEl.textContent = 'Printable prescription slip.'
            prRxReceiptModal.classList.remove('hidden')
            prRxReceiptModal.classList.add('flex')
            prLoadPrintPreview(prRxReceiptIframe, '{{ url('/print/prescriptions') }}/' + encodeURIComponent(prescriptionId), 'prescription')
        }

        function openPrDocPreview(title, subtitle, url) {
            if (!prRxReceiptModal || !prRxReceiptIframe || !url) return
            var titleEl = document.getElementById('prRxReceiptTitle')
            if (titleEl) titleEl.textContent = title || 'Document'
            var subtitleEl = document.getElementById('prRxReceiptSubtitle')
            if (subtitleEl) subtitleEl.textContent = subtitle || ''
            prRxReceiptModal.classList.remove('hidden')
            prRxReceiptModal.classList.add('flex')
            prLoadPrintPreview(prRxReceiptIframe, url, 'document')
        }

        function closeRxReceiptPreview() {
            if (!prRxReceiptModal) return
            prRxReceiptModal.classList.add('hidden')
            prRxReceiptModal.classList.remove('flex')
            if (prRxReceiptIframe) prRxReceiptIframe.srcdoc = ''
        }

        if (prRxReceiptCloseBtn) {
            prRxReceiptCloseBtn.addEventListener('click', closeRxReceiptPreview)
        }

        if (prRxReceiptModal) {
            prRxReceiptModal.addEventListener('click', function (e) {
                if (e.target === prRxReceiptModal) closeRxReceiptPreview()
            })
        }

        // ── Create Referral, filed from a patient row ──
        var prReferralModal = document.getElementById('prReferralModal')
        var prReferralPatientEl = document.getElementById('prReferralPatient')
        var prReferralHospital = document.getElementById('prReferralHospital')
        var prReferralDepartment = document.getElementById('prReferralDepartment')
        var prReferralUrgency = document.getElementById('prReferralUrgency')
        var prReferralReason = document.getElementById('prReferralReason')
        var prReferralFeedback = document.getElementById('prReferralFeedback')
        var prReferralClose = document.getElementById('prReferralClose')
        var prReferralCancel = document.getElementById('prReferralCancel')
        var prReferralSave = document.getElementById('prReferralSave')
        var prReferralPatientId = null
        var prReferralSubmitting = false

        function prReferralSetFeedback(message, tone) {
            if (!prReferralFeedback) return
            if (!message) {
                prReferralFeedback.className = 'hidden rounded-lg border px-3 py-2 text-[0.75rem]'
                prReferralFeedback.textContent = ''
                return
            }
            prReferralFeedback.className = 'rounded-lg border px-3 py-2 text-[0.75rem] ' +
                (tone === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-green-200 bg-green-50 text-green-700')
            prReferralFeedback.textContent = message
        }

        function prReferralSetSubmitting(isSubmitting) {
            prReferralSubmitting = !!isSubmitting
            if (prReferralSave) {
                prReferralSave.disabled = prReferralSubmitting
                prReferralSave.textContent = prReferralSubmitting ? 'Creating\u2026' : 'Create Referral'
            }
            if (prReferralCancel) prReferralCancel.disabled = prReferralSubmitting
        }

        function prOpenReferralModal(patientId, patientName) {
            if (!prReferralModal) return
            prReferralPatientId = patientId ? String(patientId) : null
            if (prReferralPatientEl) prReferralPatientEl.textContent = patientName || 'Patient'
            if (prReferralHospital) prReferralHospital.value = ''
            if (prReferralDepartment) prReferralDepartment.value = ''
            if (prReferralUrgency) prReferralUrgency.value = 'routine'
            if (prReferralReason) prReferralReason.value = ''
            prReferralSetFeedback('')
            prReferralSetSubmitting(false)
            prReferralModal.classList.remove('hidden')
            prReferralModal.classList.add('flex')
            if (prReferralHospital) prReferralHospital.focus()
        }

        function prCloseReferralModal() {
            if (!prReferralModal) return
            prReferralModal.classList.add('hidden')
            prReferralModal.classList.remove('flex')
            prReferralSetSubmitting(false)
        }

        function prSubmitReferral() {
            if (prReferralSubmitting) return
            if (!prReferralPatientId) {
                prReferralSetFeedback('No patient selected for this referral.', 'error')
                return
            }
            var hospital = prReferralHospital ? prReferralHospital.value.trim() : ''
            var department = prReferralDepartment ? prReferralDepartment.value.trim() : ''
            var urgency = prReferralUrgency ? prReferralUrgency.value : 'routine'
            var reason = prReferralReason ? prReferralReason.value.trim() : ''
            if (!hospital || !department || !reason) {
                prReferralSetFeedback('Destination hospital, destination department and reason are all required.', 'error')
                return
            }
            prReferralSetFeedback('')
            prReferralSetSubmitting(true)

            apiFetch(apiBaseUrl + '/referrals', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    patient_id: prReferralPatientId,
                    appointment_id: null,
                    destination_hospital: hospital,
                    destination_department: department,
                    urgency_level: urgency,
                    transfer_reason: reason
                })
            })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data }
                }).catch(function () { return { ok: response.ok, data: null } })
            })
            .then(function (result) {
                prReferralSetSubmitting(false)
                if (!result.ok) {
                    var errs = result.data && result.data.errors ? result.data.errors : null
                    var firstErr = errs ? errs[Object.keys(errs)[0]] : null
                    prReferralSetFeedback((firstErr && firstErr[0]) || (result.data && result.data.message) || 'Failed to create the referral.', 'error')
                    return
                }
                var referral = result.data || {}
                prCloseReferralModal()
                if (typeof showToast === 'function') showToast('Referral filed. You can now print the referral slip.', 'success')
                if (referral.referral_id) {
                    openPrDocPreview('Referral Slip', 'Printable referral slip.',
                        '{{ url('/print/referrals') }}/' + encodeURIComponent(referral.referral_id))
                }
            })
            .catch(function () {
                prReferralSetSubmitting(false)
                prReferralSetFeedback('Network error creating the referral.', 'error')
            })
        }

        if (patientsTableBody) {
            patientsTableBody.addEventListener('click', function (event) {
                var target = event && event.target ? event.target : null
                var referBtn = target && target.closest ? target.closest('.doctor-pr-refer-patient') : null
                if (!referBtn) return
                prOpenReferralModal(referBtn.getAttribute('data-patient-id'), referBtn.getAttribute('data-patient-name'))
            })
        }
        if (prReferralSave) prReferralSave.addEventListener('click', prSubmitReferral)
        if (prReferralCancel) prReferralCancel.addEventListener('click', prCloseReferralModal)
        if (prReferralClose) prReferralClose.addEventListener('click', prCloseReferralModal)
        if (prReferralModal) {
            prReferralModal.addEventListener('click', function (e) {
                if (e.target === prReferralModal) prCloseReferralModal()
            })
        }

        if (prRxReceiptPrintBtn && prRxReceiptIframe) {
            prRxReceiptPrintBtn.addEventListener('click', function () {
                var iframeWin = prRxReceiptIframe.contentWindow
                if (iframeWin) {
                    iframeWin.focus()
                    iframeWin.print()
                }
            })
        }

        document.addEventListener('click', function (e) {
            var rxBtn = e.target.closest('.doctor-rec-rx-receipt')
            if (!rxBtn) return
            e.preventDefault()
            e.stopPropagation()
            var rxId = String(rxBtn.getAttribute('data-rx-id') || '')
            if (rxId) openRxReceiptPreview(rxId)
        })

        function recordsOpenVisitDetail(visit) {
            if (!doctorVisitDetailOverlay || !visit) return
            var appt = visit.appointment || {}
            var doctor = appt.doctor || {}
            var services = Array.isArray(appt.services) ? appt.services : []
            var prescriptions = Array.isArray(visit.prescriptions) ? visit.prescriptions : []

            var dateRaw = visit.visit_datetime || visit.transaction_datetime || ''
            var dateText = dateRaw ? mhoFormatDateTime(dateRaw) : '-'
            setTextById('doctorVisitDetailDate', dateText)
            setTextById('doctorVisitDetailDoctor', fullName(doctor, 'Doctor'))

            var svcHtml = services.length
                ? services.map(function (s) {
                    var name = s.service_name || 'Unknown service'
                    var desc = s.description ? s.description : ''
                    var price = s.price != null ? formatCurrency(s.price) : ''
                    var parts = [name]
                    if (desc) parts.push('<span class="text-slate-400">' + escapeHtml(desc) + '</span>')
                    if (price) parts.push('<span class="font-medium text-slate-600">' + price + '</span>')
                    return '<div class="flex flex-wrap items-baseline gap-x-2">' + parts.join(' ') + '</div>'
                }).join('')
                : '-'
            var svcEl = document.getElementById('doctorVisitDetailServices')
            if (svcEl) svcEl.innerHTML = svcHtml
            setTextById('doctorVisitDetailFees', formatCurrency(visit.amount != null ? visit.amount : ''))

            var payStatus = visit.payment_status ? String(visit.payment_status) : '-'
            setTextById('doctorVisitDetailPayment', payStatus.charAt(0).toUpperCase() + payStatus.slice(1))

            var apptStatus = appt.status ? String(appt.status) : ''
            var statusColors = {
                pending: 'bg-amber-50 text-amber-700 border-amber-200',
                confirmed: 'border-orange-200 bg-orange-50 text-orange-700',
                completed: 'border-green-200 bg-green-50 text-green-700',
                cancelled: 'bg-red-50 text-red-700 border-red-200',
                no_show: 'bg-slate-100 text-slate-600 border-slate-200',
                awaiting_payment: 'border-purple-200 bg-purple-50 text-purple-700',
                waiting: 'bg-amber-50 text-amber-700 border-amber-100',
                serving: 'bg-blue-50 text-blue-700 border-blue-100',
                done: 'bg-emerald-50 text-emerald-700 border-emerald-100',
                skipped: 'bg-orange-50 text-orange-700 border-orange-100',
                on_hold: 'bg-purple-50 text-purple-700 border-purple-100',
            }
            var sc = statusColors[apptStatus] || 'bg-slate-50 text-slate-600 border-line'
            var sl = apptStatus ? apptStatus.charAt(0).toUpperCase() + apptStatus.slice(1).replace(/_/g, ' ') : '-'
            var statusEl = document.getElementById('doctorVisitDetailStatus')
            if (statusEl) statusEl.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-medium border ' + sc + '">' + escapeHtml(sl) + '</span>'

            var apptType = appt.appointment_type ? String(appt.appointment_type).replace(/_/g, '-') : '-'
            setTextById('doctorVisitDetailApptType', apptType)

            setTextById('doctorVisitDetailDiagnosis', visit.diagnosis || '-')
            setTextById('doctorVisitDetailTreatment', visit.treatment_notes || '-')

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
            setTextById('doctorVisitDetailPrescriptions', rxHtml || '-')

            // ── Laboratory services inquired ──
            var labServices = services.filter(function (s) {
                return String(s.service_category || '').toLowerCase() === 'laboratory'
            }).map(function (s) {
                return s.service_name || 'Laboratory'
            })
            var labEl = document.getElementById('doctorVisitDetailLabFindings')
            if (labEl) labEl.textContent = labServices.length ? labServices.join(', ') : '-'

            doctorVisitDetailOverlay.classList.remove('hidden')
            doctorVisitDetailOverlay.classList.add('flex')
        }

        // Helper: setTextContent if element exists
        function setTextById(id, val) {
            var el = document.getElementById(id)
            if (el) el.textContent = val
        }

        // ── Visit detail button delegation ──
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.doctor-rec-visit-detail-btn')
            if (!btn) return
            try {
                var visitData = JSON.parse(btn.getAttribute('data-visit') || '{}')
                recordsOpenVisitDetail(visitData)
            } catch (err) { console.error('Visit detail open failed:', err) }
        })

        // ── Dependents / Parent inline profile view ──
        window._doctorShowingDependentProfile = false
        window._doctorDependentProfileId = null

        function fetchDoctorParentData(parentId) {
            apiFetch(apiBaseUrl + '/users/' + encodeURIComponent(parentId), { method: 'GET' })
                .then(function (r) { return r.json() })
                .then(function (data) {
                    if (data && !data.error) cachedParentData = data
                    else cachedParentData = null
                    renderViewTabContent('dependents')
                })
                .catch(function () { cachedParentData = null; renderViewTabContent('dependents') })
        }

        function renderParentOrDependentCards(container, rows, type) {
            var html = '<div class="space-y-3">'
            rows.forEach(function (person) {
                var pid = person && person.user_id != null ? String(person.user_id) : ''
                var age = ageFromBirthdate(person && person.birthdate ? String(person.birthdate) : null)
                var profileImg = person && person.prof_path_url ? String(person.prof_path_url) : ''
                html += '<div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 cursor-pointer hover:border-slate-300 transition-colors doctor-' + type + '-card" data-' + type + '-id="' + escapeHtml(pid) + '">' +
                    '<div class="flex items-center gap-4">' +
                        '<div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0">' +
                            (profileImg
                                ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                                : '<div class="w-full h-full flex items-center justify-center text-slate-400"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>') +
                        '</div>' +
                        '<div class="flex-1 min-w-0 space-y-1">' +
                            '<div class="text-[0.82rem] font-semibold text-slate-900 truncate">' + escapeHtml(fullName(person, type === 'parent' ? 'Parent' : 'Dependent')) + '</div>' +
                            '<div class="text-[0.76rem] text-slate-500">Age: <span class="text-slate-700">' + escapeHtml(age == null ? '-' : String(age)) + '</span> &middot; Sex: <span class="text-slate-700">' + escapeHtml(sexLabel(person && person.sex)) + '</span></div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            })
            html += '</div>'
            container.innerHTML = html

            // Bind click handlers via delegation
            container._depClickHandler && container.removeEventListener('click', container._depClickHandler)
            container._depClickHandler = function (e) {
                var card = e.target.closest('.doctor-parent-card, .doctor-dependent-card')
                if (card) {
                    var id = card.getAttribute('data-parent-id') || card.getAttribute('data-dependent-id')
                    if (id) {
                        container.innerHTML = '<div class="space-y-3"><div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-4 py-4 text-[0.78rem] text-slate-500">Loading profile...</div></div>'
                        showDependentProfileInline(id)
                    }
                }
            }
            container.addEventListener('click', container._depClickHandler)
        }

        function showDependentProfileInline(personId) {
            var container = viewTabContents['dependents']
            if (!container) return
            window._doctorShowingDependentProfile = true
            window._doctorDependentProfileId = personId

            // Fetch user data
            apiFetch(apiBaseUrl + '/users/' + encodeURIComponent(personId), { method: 'GET' })
                .then(function (r) { return r.json() })
                .then(function (user) {
                    if (!user || user.error) {
                        container.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Failed to load profile.</div>'
                        window._doctorShowingDependentProfile = false
                        return
                    }
                    renderDependentProfileInline(container, user)
                })
                .catch(function () {
                    container.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Failed to load profile.</div>'
                    window._doctorShowingDependentProfile = false
                })
        }

        function formatBirthdate(val) {
            if (!val) return '-'
            return String(val).slice(0, 10)
        }

        function renderDependentProfileInline(container, userData) {
            var user = userData || null
            if (!user && window._doctorDependentProfileId) {
                var allRows = cachedDependentRows || []
                user = allRows.find(function (r) { return String(r.user_id) === String(window._doctorDependentProfileId) }) || null
            }
            if (!user) {
                container.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-8">Profile data not available.</div>'
                window._doctorShowingDependentProfile = false
                return
            }

            var profileImg = user.prof_path_url || ''
            container.innerHTML =
                '<div class="space-y-4">' +
                    '<button type="button" class="inline-flex items-center gap-1.5 text-[0.78rem] font-semibold text-slate-500 hover:text-slate-700 doctor-profile-back-btn">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>' +
                        'Back to list' +
                    '</button>' +
                    '<div class="grid grid-cols-1 md:grid-cols-5 gap-5">' +
                        '<div class="md:col-span-3 space-y-3">' +
                            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Last name</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.lastname || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">First name</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.firstname || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Middle name</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.middlename || '-') + '</div></div>' +
                            '</div>' +
                            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Sex</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(sexLabel(user.sex)) + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Birthdate</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(formatBirthdate(user.birthdate)) + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Civil status</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.civil_status || '-') + '</div></div>' +
                            '</div>' +
                            '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Nationality</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.nationality || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Occupation</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.occupation || '-') + '</div></div>' +
                            '</div>' +
                            '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Barangay</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">' + escapeHtml(user.barangay_name || '-') + '</div></div>' +
                            '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Address</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg min-h-[2.5rem]">' + escapeHtml(user.address || '-') + '</div></div>' +
                            '<hr class="border-line">' +
                            '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">PHIC Number</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.philhealth_number || '-') + '</div></div>' +
                                '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.emergency_contact || '-') + '</div></div>' +
                            '</div>' +
                            '<div><label class="block text-[0.7rem] text-slate-600 mb-1">Emergency contact number</label><div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.emergency_contact_number || '-') + '</div></div>' +
                        '</div>' +
                        '<div class="md:col-span-2">' +
                            '<div class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 text-center">' +
                                '<div class="text-[0.72rem] font-semibold text-slate-700 mb-3">Profile Photo</div>' +
                                '<div class="w-32 h-32 mx-auto rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">' +
                                    (profileImg
                                        ? '<img src="' + profileImg.replace(/"/g, '&quot;') + '" alt="" class="w-full h-full object-cover">'
                                        : '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>') +
                                '</div>' +
                                '<div class="mt-4 text-left">' +
                                    '<label class="block text-[0.7rem] text-slate-600 mb-1">Contact number</label>' +
                                    '<div class="text-xs text-slate-800 px-3 py-2 bg-slate-50/60 border border-line rounded-lg">' + escapeHtml(user.contact_number || '-') + '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'

            var backBtn = container.querySelector('.doctor-profile-back-btn')
            if (backBtn) {
                backBtn.addEventListener('click', function () {
                    window._doctorShowingDependentProfile = false
                    window._doctorDependentProfileId = null
                    renderViewTabContent('dependents')
                })
            }
        }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>