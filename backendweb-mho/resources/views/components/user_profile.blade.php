{{--
    Full-page User Profile display (ADMIN view) - served by the API.

    REDESIGN NOTES
    - Every id, data-up-* attribute, and hidden/flex toggle pattern is unchanged,
      so the existing JS (openUserProfilePage, openPatientProfilePage,
      closeUserProfilePage, upRenderPhoto, upOpenConfirm ...) keeps working.
    - Actions (Generate records / Edit Info / Cancel / Save) now live in a sticky
      top bar, so Save changes is always on screen while editing.
    - Detail sections are one continuous form split by dividers (no card inside a
      card), with a plain title + one-line description instead of the uppercase
      corner tags.
    - Only the main action is green. Secondary actions are white pills, destructive
      actions are rose. Orange/amber buttons were removed.
    - All modals share one shell (header / body / footer) so they look the same.

    Opened from the header "User Profile" dropdown via
    window.openUserProfilePage('doctor' | 'receptionist' | 'laboratory_personnel'
                              | 'triage_staff' | 'patient')
    and from patient tables via window.openPatientProfilePage(userId).
    layouts/app.blade.php calls window.closeUserProfilePage() before swapping
    #main-content, because this page lives outside that container.
--}}
@php
    // ── Design tokens (same family as the admin dashboard redesign) ──
    $cardBase  = 'bg-white border border-slate-200/70 rounded-2xl';
    $pill      = 'inline-flex items-center gap-2 h-9 px-3.5 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-ink transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $btnPrimary = 'inline-flex items-center justify-center gap-1.5 h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold transition-colors hover:bg-green-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnGhost   = 'inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-lg border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $btnDanger  = 'inline-flex items-center justify-center gap-1.5 h-9 px-4 rounded-lg bg-rose-600 text-white text-[0.78rem] font-semibold transition-colors hover:bg-rose-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/40';
    $inpBase    = 'w-full rounded-lg border border-slate-200 bg-white px-3 text-[0.82rem] text-ink placeholder:text-slate-400 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none';
    $inp        = $inpBase . ' h-10';
    $area       = $inpBase . ' py-2';
    $lbl        = 'block text-[0.72rem] font-medium text-slate-600 mb-1.5';
    $viewLbl    = 'text-[0.72rem] font-medium text-mute';
    $viewVal    = 'mt-0.5 text-[0.85rem] font-medium text-ink break-words';
    $trigger    = 'flex items-center justify-between gap-2 h-10 rounded-lg border border-slate-200 bg-white px-3 cursor-pointer hover:border-green-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $callout    = 'hidden rounded-xl border px-3 py-2 text-[0.78rem]';

    // ── Modal shell ──
    $backdrop = 'hidden fixed inset-0 bg-slate-950/45 backdrop-blur-sm p-4 sm:p-6';
    $mCard    = 'w-full rounded-2xl border border-slate-200/70 bg-white shadow-[0_24px_80px_rgba(15,23,42,0.22)] overflow-hidden flex flex-col max-h-[92vh]';
    $mHead    = 'flex items-start justify-between gap-3 border-b border-line px-5 py-4 shrink-0';
    $mTitle   = 'text-[0.95rem] font-semibold text-ink';
    $mSub     = 'mt-0.5 text-xs text-mute';
    $mClose   = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700';
    $mBody    = 'px-5 py-4 overflow-y-auto';
    $mFoot    = 'flex items-center justify-end gap-2 border-t border-line bg-slate-50/60 px-5 py-3.5 shrink-0';

    $grid3 = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-4';
    $grid4 = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-5 gap-y-4';
    $grid2 = 'grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4';

    // ── Small builders so each section stays readable ──
    $head = fn (string $t, string $s) => '<div class="mb-4"><h2 class="text-[0.92rem] font-semibold text-ink">' . $t . '</h2><p class="mt-0.5 text-xs text-mute">' . $s . '</p></div>';

    // Read-only values. Field = [data-up-view key, label, adminOnly?]
    $view = function (array $fields, string $grid) use ($viewLbl, $viewVal) {
        $h = '<div data-up-view-block class="' . $grid . '">';
        foreach ($fields as $f) {
            $h .= '<div class="' . (($f[2] ?? false) ? 'up-admin-only' : '') . '"><p class="' . $viewLbl . '">' . $f[1] . '</p>'
                . '<p data-up-view="' . $f[0] . '" class="' . $viewVal . '">-</p></div>';
        }
        return $h . '</div>';
    };

    // Text-like input for edit mode.
    $input = function (array $f) use ($lbl, $inp) {
        $id = $f['id'] ?? null;
        $t  = $f['t'] ?? 'text';
        return '<div class="' . (!empty($f['adm']) ? 'up-admin-only' : '') . '">'
            . '<label' . ($id ? ' for="' . $id . '"' : '') . ' class="' . $lbl . '">' . $f['l'] . (!empty($f['opt']) ? ' <span class="font-normal text-slate-400">(optional)</span>' : '') . '</label>'
            . '<input' . ($id ? ' id="' . $id . '"' : '') . ' data-up-input="' . $f['k'] . '" type="' . $t . '"'
            . ($t === 'tel' ? ' inputmode="tel"' : '')
            . (isset($f['ph']) ? ' placeholder="' . $f['ph'] . '"' : '')
            . (isset($f['max']) ? ' maxlength="' . $f['max'] . '"' : '')
            . ' class="' . $inp . '"></div>';
    };

    $radios = function (string $label, string $name, array $opts) use ($lbl) {
        $h = '<div><span class="' . $lbl . '">' . $label . '</span><div class="flex items-center gap-5 h-10">';
        foreach ($opts as $o) {
            $h .= '<label class="inline-flex items-center gap-1.5 text-[0.82rem] text-slate-700 cursor-pointer"><input type="radio" name="' . $name . '" value="' . $o . '" class="text-green-600 focus:ring-green-500"> ' . $o . '</label>';
        }
        return $h . '</div></div>';
    };

    // Schedule helpers
    $days = ['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'];
    $rollerBtn = 'ups-day-roller-btn flex-shrink-0 h-9 px-3 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 whitespace-nowrap transition-colors cursor-pointer hover:bg-slate-50 hover:border-slate-300';
    $roller = function (string $id, bool $withSelect, string $wrapClass, string $style = '') use ($days, $rollerBtn) {
        $h = '<select id="' . $id . '" class="hidden" aria-hidden="true"><option value="">Select</option>';
        foreach ($days as $v => $l) { $h .= '<option value="' . $v . '">' . $l . '</option>'; }
        $h .= '</select><div id="' . $id . '_roller" class="' . $wrapClass . '"' . ($style ? ' style="' . $style . '"' : '') . '>';
        if ($withSelect) { $h .= '<button type="button" class="' . $rollerBtn . '" data-value="">Select</button>'; }
        foreach ($days as $v => $l) { $h .= '<button type="button" class="' . $rollerBtn . '" data-value="' . $v . '">' . $l . '</button>'; }
        return $h . '</div>';
    };
    $timeSel = 'w-16 h-10 rounded-lg border border-slate-200 bg-white px-2 text-xs text-ink focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none';
    $timePick = fn (string $p) => '<input type="hidden" id="ups_sched_' . $p . '_time"><div class="flex items-center gap-1">'
        . '<select id="ups_sched_' . $p . '_hour" class="' . $timeSel . '"></select><span class="text-xs font-medium text-slate-400">:</span>'
        . '<select id="ups_sched_' . $p . '_minute" class="' . $timeSel . '"></select>'
        . '<select id="ups_sched_' . $p . '_ampm" class="' . $timeSel . '"><option value="AM">AM</option><option value="PM">PM</option></select></div>';
@endphp

<div id="userProfilePage" class="hidden fixed inset-0 z-[70] bg-[#f1f3f2] overflow-y-auto">

    {{-- ══ Sticky top bar: back + role preview on the left, page actions on the right ══ --}}
    <div class="sticky top-0 z-20 border-b border-slate-200/60 bg-[#f1f3f2]/90 backdrop-blur">
        <div class="max-w-[1500px] mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3 flex-wrap">

            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" id="userProfileBackBtn" title="Close profile view" class="{{ $pill }}">
                    <x-lucide-arrow-left class="w-[15px] h-[15px]" />
                    <span id="userProfileBackLabel">Close profile view</span>
                </button>

                {{-- Role switcher (front-end preview only). Hidden when the profile is opened in place of the dashboard content. --}}
                <div id="upPreviewRoleWrap" class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1">
                    <span class="px-1.5 text-[0.68rem] font-medium text-slate-400">Preview role</span>
                    @foreach (['doctor' => 'Doctor', 'receptionist' => 'Receptionist', 'laboratory_personnel' => 'Lab Personnel', 'triage_staff' => 'Triage Staff', 'patient' => 'Patient'] as $v => $l)
                        <button type="button" data-up-role="{{ $v }}" class="up-role-pill px-3 py-1.5 rounded-lg text-[0.72rem] font-semibold text-slate-600 hover:bg-slate-100">{{ $l }}</button>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                {{-- Generate records (patient role, admin/doctor viewer only) --}}
                <button type="button" id="upExportBtn" class="hidden {{ $pill }}">
                    <x-lucide-download class="w-[15px] h-[15px]" />
                    Generate records
                </button>

                <button type="button" id="userProfileEditBtn" class="{{ $btnPrimary }}">
                    <x-lucide-pencil class="w-[14px] h-[14px]" />
                    <span id="userProfileEditLabel">Edit Info</span>
                </button>

                {{-- Edit mode actions: always on screen because the bar is sticky. --}}
                <div data-up-edit-block class="hidden flex items-center gap-2">
                    <button type="button" id="userProfileEditCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                    <button type="button" id="userProfileEditSaveBtn" class="{{ $btnPrimary }}">Save changes</button>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-[1500px] mx-auto px-4 sm:px-6 py-5 space-y-4">

        {{-- ══ Hero / identity ══ --}}
        <div class="{{ $cardBase }} p-5 sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center">
                <div class="flex items-center gap-4 sm:gap-5 min-w-0 flex-1">
                    {{-- Filled with the real photo by upRenderPhoto(); the icon is the no-photo fallback. --}}
                    <div id="upHeroAvatar" class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-slate-50 border border-line flex items-center justify-center text-slate-300 overflow-hidden shrink-0">
                        <x-lucide-user class="w-9 h-9" />
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 id="upHeroName" class="text-[1.4rem] leading-tight font-bold tracking-tight text-slate-900">-</h1>
                            <span id="upHeroRoleBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border bg-green-50 text-green-700 border-green-200">-</span>
                            <span id="upHeroActiveBadge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border bg-green-50 text-green-700 border-green-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                <span>-</span>
                            </span>
                            {{-- Patient type verification badge (patient role only) --}}
                            <span id="upHeroVerifyBadge" class="hidden inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border bg-green-50 text-green-700 border-green-200">
                                <x-lucide-check class="w-[11px] h-[11px]" />
                                <span id="upHeroVerifyLabel">Verified</span>
                            </span>
                        </div>
                        <p id="upHeroDesignation" class="mt-1 text-sm text-slate-500">-</p>
                    </div>
                </div>

                {{-- Quick stats (role dependent, rendered by JS) --}}
                <div id="upHeroStats" class="grid grid-cols-2 sm:grid-cols-3 gap-2 shrink-0 empty:hidden"></div>
            </div>

            <div class="mt-5 pt-5 border-t border-line grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-x-6 gap-y-4">
                {{-- Employee # - staff only, the patient view has no employee record --}}
                <div id="upHeroUserIdWrap">
                    <p id="upHeroUserIdLabel" class="{{ $viewLbl }}">Employee #</p>
                    <p id="upHeroUserId" class="mt-0.5 text-[0.82rem] text-ink">-</p>
                </div>
                <div class="min-w-0">
                    <p class="{{ $viewLbl }}">Email</p>
                    <p id="upHeroEmail" class="mt-0.5 text-[0.82rem] text-ink break-words">-</p>
                </div>
                <div>
                    <p class="{{ $viewLbl }}">Contact number</p>
                    <p id="upHeroContact" class="mt-0.5 text-[0.82rem] text-ink">-</p>
                </div>
                <div>
                    <p id="upHeroHireDateLabel" class="{{ $viewLbl }}">Hire date</p>
                    <p id="upHeroHireDate" class="mt-0.5 text-[0.82rem] text-ink">-</p>
                </div>
                <div>
                    <p class="{{ $viewLbl }}">Last login</p>
                    <p id="upHeroLastLogin" class="mt-0.5 text-[0.82rem] text-ink">-</p>
                </div>
            </div>
        </div>

        {{-- ══ Tabs ══ --}}
        <div class="{{ $cardBase }} overflow-hidden">
            <div class="border-b border-line px-4 sm:px-5">
                <div class="overflow-x-auto pt-2 scrollbar-hidden">
                    <div id="upTabBar" class="flex items-center gap-1 whitespace-nowrap"></div>
                </div>
            </div>

            <div class="p-5 sm:p-6">

                {{-- ================= TAB: Profile details ================= --}}
                <div data-up-panel="profile">
                    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

                        {{-- Left: role-dependent sections, one continuous form --}}
                        <div class="xl:col-span-2">

                            {{-- ============ STAFF VARIANT ============ --}}
                            <div data-up-role-only="staff" class="divide-y divide-line">

                                <section class="pb-6">
                                    {!! $head('Personal information', 'Name, contact details and employment status.') !!}
                                    {!! $view([
                                        ['position', 'Position'], ['firstName', 'First name'], ['middleName', 'Middle name'],
                                        ['lastName', 'Last name'], ['sex', 'Sex'], ['birthdate', 'Birthdate'],
                                        ['email', 'Email'], ['contact', 'Contact number'], ['employmentStatus', 'Employment status', true],
                                    ], $grid3) !!}

                                    <div data-up-edit-block class="hidden {{ $grid3 }}">
                                        <div>
                                            <label for="upInputPosition" class="{{ $lbl }}">Position</label>
                                            <select id="upInputPosition" data-up-input="position" class="{{ $inp }}">
                                                <option value="doctor">Doctor</option>
                                                <option value="receptionist">Receptionist</option>
                                                <option value="triage_staff">Triage Staff</option>
                                                <option value="laboratory_personnel">Lab Personnel</option>
                                            </select>
                                        </div>
                                        {!! $input(['k' => 'firstName', 'l' => 'First name', 'id' => 'upInputFirstName']) !!}
                                        {!! $input(['k' => 'middleName', 'l' => 'Middle name', 'id' => 'upInputMiddleName', 'opt' => true, 'ph' => 'N/A']) !!}
                                        {!! $input(['k' => 'lastName', 'l' => 'Last name', 'id' => 'upInputLastName']) !!}
                                        {!! $radios('Sex', 'upInputSex', ['Male', 'Female']) !!}
                                        {!! $input(['k' => 'birthdate', 'l' => 'Birthdate', 'id' => 'upInputBirthdate', 't' => 'date']) !!}
                                        {!! $input(['k' => 'email', 'l' => 'Email', 'id' => 'upInputEmail', 't' => 'email']) !!}
                                        {!! $input(['k' => 'contact', 'l' => 'Contact number', 'id' => 'upInputContact', 't' => 'tel', 'ph' => '+63 917 555 0123', 'max' => 18]) !!}
                                        <div class="up-admin-only">
                                            <label for="upInputEmploymentStatus" class="{{ $lbl }}">Employment status</label>
                                            <select id="upInputEmploymentStatus" data-up-input="employmentStatus" class="{{ $inp }}">
                                                <option value="">-</option>
                                                <option value="contractual">Contractual</option>
                                                <option value="permanent">Permanent</option>
                                            </select>
                                        </div>
                                    </div>
                                </section>

                                <section class="py-6">
                                    {!! $head('Credentials &amp; designation', 'Licence and insurance numbers, and the department this staff member handles.') !!}
                                    {!! $view([
                                        ['prcLicense', 'PRC license number', true], ['philhealth', 'PHIC number', true],
                                        ['ptrNumber', 'PTR number', true], ['designation', 'Designation'],
                                    ], $grid4) !!}

                                    <div data-up-edit-block class="hidden {{ $grid4 }}">
                                        {!! $input(['k' => 'prcLicense', 'l' => 'PRC license number', 'id' => 'upInputPrcLicense', 'adm' => true, 'ph' => '7-digit number', 'max' => 7]) !!}
                                        {!! $input(['k' => 'philhealth', 'l' => 'PHIC number', 'id' => 'upInputPhilhealth', 'adm' => true, 'ph' => '01-234567890-1', 'max' => 14]) !!}
                                        {!! $input(['k' => 'ptrNumber', 'l' => 'PTR number', 'id' => 'upInputPtrNumber', 'adm' => true]) !!}
                                        <div>
                                            <span class="{{ $lbl }}">Designation</span>
                                            <input id="upInputDesignation" data-up-input="designation" type="hidden" value="">
                                            {{-- The field is the trigger for the picker. --}}
                                            <div id="upDesignationDisplay" role="button" tabindex="0" class="{{ $trigger }}">
                                                <span id="upDesignationDisplayText" class="min-w-0 truncate text-[0.82rem] text-slate-400">Select designation</span>
                                                <x-lucide-chevron-down class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                            </div>
                                        </div>
                                    </div>
                                </section>

                                <section class="pt-6">
                                    {!! $head('Emergency contact &amp; service', 'Who to call in an emergency, and service dates.') !!}
                                    {!! $view([
                                        ['emergencyName', 'Emergency contact'], ['emergencyNumber', 'Emergency contact number'],
                                        ['activeInService', 'Active in service'], ['hireDate', 'Hire date'],
                                    ], $grid4) !!}

                                    <div data-up-edit-block class="hidden {{ $grid4 }}">
                                        {!! $input(['k' => 'emergencyName', 'l' => 'Emergency contact (name)', 'id' => 'upInputEmergencyName']) !!}
                                        {!! $input(['k' => 'emergencyNumber', 'l' => 'Emergency contact number', 'id' => 'upInputEmergencyNumber', 't' => 'tel', 'ph' => '+63 917 555 0123', 'max' => 18]) !!}
                                        {!! $radios('Active in service?', 'upInputActive', ['Yes', 'No']) !!}
                                        {!! $input(['k' => 'hireDate', 'l' => 'Hire date', 'id' => 'upInputHireDate', 't' => 'date']) !!}
                                    </div>
                                </section>
                            </div>

                            {{-- ============ PATIENT VARIANT ============ --}}
                            <div data-up-role-only="patient" class="hidden divide-y divide-line">

                                <section class="pb-6">
                                    {!! $head('Personal information', 'Name, sex, birthdate and civil details.') !!}
                                    {!! $view([
                                        ['firstName', 'First name'], ['middleName', 'Middle name'], ['lastName', 'Last name'],
                                        ['sex', 'Sex'], ['birthdate', 'Birthdate'], ['civilStatus', 'Civil status'],
                                        ['nationality', 'Nationality'], ['occupation', 'Occupation'],
                                    ], $grid3) !!}

                                    <div data-up-edit-block class="hidden {{ $grid3 }}">
                                        {!! $input(['k' => 'firstName', 'l' => 'First name']) !!}
                                        {!! $input(['k' => 'middleName', 'l' => 'Middle name', 'opt' => true, 'ph' => 'N/A']) !!}
                                        {!! $input(['k' => 'lastName', 'l' => 'Last name']) !!}
                                        {!! $radios('Sex', 'upInputSex', ['Male', 'Female']) !!}
                                        {!! $input(['k' => 'birthdate', 'l' => 'Birthdate', 't' => 'date']) !!}
                                        <div>
                                            <label class="{{ $lbl }}">Civil status</label>
                                            <select data-up-input="civilStatus" class="{{ $inp }}">
                                                <option value="">-</option>
                                                @foreach (['Single', 'Married', 'Annulled', 'Legally Separated', 'Widowed', 'Divorced'] as $cs)
                                                    <option value="{{ $cs }}">{{ $cs }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        {!! $input(['k' => 'nationality', 'l' => 'Nationality']) !!}
                                        {!! $input(['k' => 'occupation', 'l' => 'Occupation']) !!}
                                    </div>
                                </section>

                                <section class="py-6">
                                    {!! $head('Address &amp; barangay', 'Where the patient lives.') !!}
                                    {!! $view([['barangay', 'Barangay'], ['address', 'Address']], $grid2) !!}

                                    <div data-up-edit-block class="hidden {{ $grid2 }}">
                                        <div>
                                            <span class="{{ $lbl }}">Barangay</span>
                                            {{-- Same picker as patient registration. --}}
                                            <input id="upInputBarangay" data-up-input="barangayId" type="hidden">
                                            <div id="upBarangayDisplay" role="button" tabindex="0" class="{{ $trigger }}">
                                                <span id="upBarangayDisplayText" class="min-w-0 truncate text-[0.82rem] text-slate-400">Select barangay</span>
                                                <x-lucide-chevron-down class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                            </div>
                                        </div>
                                        {!! $input(['k' => 'address', 'l' => 'Address', 'ph' => 'House no., street, sitio']) !!}
                                    </div>
                                </section>

                                <section class="py-6">
                                    {!! $head('Opol residency', 'Whether the patient is an Opol resident.') !!}

                                    {{-- Easy to spot at a glance: a green badge for Opol
                                         residents, a neutral one otherwise. --}}
                                    <div data-up-view-block>
                                        <span id="upOpolBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[0.75rem] font-semibold border bg-slate-100 text-slate-600 border-slate-200">
                                            <x-lucide-map-pin class="w-3.5 h-3.5" id="upOpolBadgeIcon" />
                                            <span id="upOpolBadgeText">-</span>
                                        </span>
                                    </div>

                                    {{-- Only staff/admin may flip this; the patient's own
                                         session never sees the control. --}}
                                    <div data-up-opol-editable data-up-edit-block
                                         class="hidden {{ $grid2 }}">
                                        {!! $radios('Is this patient from Opol?', 'upInputOpol', ['Yes', 'No']) !!}
                                        <p class="text-xs text-mute">Controls the Local Resident Subsidy flag.</p>
                                    </div>
                                </section>

                                <section class="py-6">
                                    {!! $head('PHIC &amp; emergency contact', 'Insurance coverage and who to call in an emergency.') !!}
                                    {!! $view([['philhealthMember', 'PhilHealth member'], ['philhealth', 'PHIC number'], ['emergencyName', 'Emergency contact'], ['emergencyNumber', 'Emergency contact number']], $grid3) !!}

                                    <div data-up-edit-block class="hidden {{ $grid3 }}">
                                        {!! $radios('Is this patient a PhilHealth member?', 'upInputPhilhealthMember', ['Yes', 'No']) !!}
                                        {!! $input(['k' => 'philhealth', 'l' => 'PHIC number', 'ph' => '01-234567890-1', 'max' => 14]) !!}
                                        <p id="upPhilhealthMemberHint" class="text-xs text-mute">Choose Yes to enter a PHIC number.</p>
                                        {!! $input(['k' => 'emergencyName', 'l' => 'Emergency contact (name)']) !!}
                                        {!! $input(['k' => 'emergencyNumber', 'l' => 'Emergency contact number', 't' => 'tel', 'ph' => '+63 917 555 0123', 'max' => 18]) !!}
                                    </div>
                                </section>

                                {{-- Read-only, stays visible while editing. Titled "Registration" so it
                                     is not confused with the Patient Portal actions card on the right. --}}
                                <section class="pt-6">
                                    {!! $head('Registration', 'When the patient registered and whether the portal is active.') !!}
                                    <div class="{{ $grid2 }}">
                                        <div>
                                            <p class="{{ $viewLbl }}">Portal status</p>
                                            <p data-up-view="portalStatus" class="{{ $viewVal }}">-</p>
                                        </div>
                                        <div>
                                            <p class="{{ $viewLbl }}">Registered</p>
                                            <p data-up-view="registeredAt" class="{{ $viewVal }}">-</p>
                                        </div>
                                    </div>
                                </section>
                            </div>
                        </div>

                        {{-- Right: photo, account and admin actions (shared by every role) --}}
                        <div class="flex flex-col gap-4">

                            {{-- Photo --}}
                            <div class="rounded-xl border border-line bg-slate-50/60 p-4 text-center">
                                <div class="text-[0.78rem] font-semibold text-ink mb-3">Profile photo</div>
                                <div id="upPhotoPreview" class="w-28 h-28 mx-auto rounded-2xl bg-white border border-line flex items-center justify-center text-slate-300 overflow-hidden">
                                    <x-lucide-user class="w-11 h-11" />
                                </div>
                                {{-- Photo picking only exists while editing, so the file is saved by the same Save changes request. --}}
                                <div data-up-edit-block class="hidden mt-3">
                                    <label for="upPhotoUpload" class="{{ $pill }} cursor-pointer">
                                        <x-lucide-upload class="w-[14px] h-[14px]" />
                                        Upload photo
                                    </label>
                                    <input id="upPhotoUpload" type="file" accept="image/*" class="hidden">
                                    <p class="mt-2 text-[0.7rem] text-slate-400">PNG or JPG, up to 2 MB.</p>
                                </div>
                            </div>

                            {{-- Account --}}
                            <div class="rounded-xl border border-line p-4">
                                <h2 class="text-[0.78rem] font-semibold text-ink mb-1">Account</h2>
                                <div class="divide-y divide-line">
                                    <div class="flex items-center justify-between gap-3 py-2.5">
                                        <span id="upAccountUsernameLabel" class="text-[0.75rem] text-mute">Username</span>
                                        <span id="upAccountUsername" class="text-[0.8rem] font-medium text-ink text-right break-all">-</span>
                                    </div>
                                    <div id="upAccountIdRow" class="flex items-center justify-between gap-3 py-2.5">
                                        <span id="upAccountIdLabel" class="text-[0.75rem] text-mute">Employee #</span>
                                        <span id="upAccountUserId" class="text-[0.8rem] font-medium text-ink">-</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 py-2.5 pb-0">
                                        <span class="text-[0.75rem] text-mute">Account created</span>
                                        <span id="upAccountCreated" class="text-[0.8rem] font-medium text-ink">-</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Patient Portal actions (patient role only) --}}
                            <div data-up-role-only="patient" class="hidden rounded-xl border border-line p-4">
                                <div class="flex items-center gap-2.5 mb-1">
                                    <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-lucide-monitor class="w-[16px] h-[16px]" /></span>
                                    <h2 class="text-[0.85rem] font-semibold text-ink">Patient portal</h2>
                                </div>
                                <p class="text-xs text-mute mb-4">Send portal access to this patient.</p>

                                <label for="upPortalEmail" class="{{ $lbl }}">Email</label>
                                <input id="upPortalEmail" type="email" data-up-input="email" class="{{ $inp }} disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500" placeholder="Email address" disabled>
                                <div class="mt-1.5 text-[0.7rem] text-slate-400">Optional until the patient portal is activated.</div>

                                <div id="upPortalCard" class="mt-4 rounded-xl bg-slate-50 border border-line px-3.5 py-3">
                                    <div class="text-[0.72rem] font-medium text-mute">Status</div>
                                    <div id="upPortalStatus" class="mt-0.5 text-[0.85rem] font-semibold">-</div>
                                    <div id="upPortalHint" class="mt-1 text-xs">-</div>
                                    <button type="button" id="upActivatePortalBtn" class="{{ $btnPrimary }} mt-3 w-full">
                                        <span id="upActivatePortalSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                        <span id="upActivatePortalLabel">Activate Patient Portal</span>
                                    </button>
                                    <button type="button" id="upPortalResendBtn" class="{{ $btnGhost }} mt-2 hidden w-full">
                                        <span id="upPortalResendSpinner" class="hidden w-3.5 h-3.5 border-2 border-slate-300 border-t-slate-600 rounded-full animate-spin"></span>
                                        <span id="upPortalResendLabel">Resend Credentials</span>
                                    </button>
                                </div>

                                <div id="upPortalFeedback" class="hidden"></div>
                            </div>

                            {{-- Force password change. Admin only: hidden for every other signed-in role. Ordered last. --}}
                            <div id="upForcePasswordCard" class="rounded-xl border border-line p-4" style="order: 9">
                                <div class="flex items-center gap-2.5 mb-1">
                                    <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-rose-50 text-rose-600"><x-lucide-key-round class="w-[16px] h-[16px]" /></span>
                                    <h2 class="text-[0.85rem] font-semibold text-ink">Force password change</h2>
                                </div>
                                <p class="text-xs text-mute mb-4">Set a new password for this user. They will be signed out of other devices.</p>

                                <div class="space-y-3">
                                    <div>
                                        <label for="upNewPassword" class="{{ $lbl }}">New password</label>
                                        <div class="relative">
                                            <input id="upNewPassword" type="password" class="{{ $inp }} pr-14" placeholder="At least 8 characters">
                                            <button type="button" data-up-toggle="upNewPassword" class="absolute right-2 top-1/2 -translate-y-1/2 px-1.5 py-1 text-[0.68rem] font-semibold text-slate-500 hover:text-slate-700">Show</button>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="upConfirmPassword" class="{{ $lbl }}">Confirm new password</label>
                                        <div class="relative">
                                            <input id="upConfirmPassword" type="password" class="{{ $inp }} pr-14" placeholder="Re-type new password">
                                            <button type="button" data-up-toggle="upConfirmPassword" class="absolute right-2 top-1/2 -translate-y-1/2 px-1.5 py-1 text-[0.68rem] font-semibold text-slate-500 hover:text-slate-700">Show</button>
                                        </div>
                                        {{-- Under the confirm field so the two boxes stay together. --}}
                                        <x-password-checklist for="upNewPassword" />
                                    </div>

                                    <label class="flex items-start gap-2 text-[0.75rem] text-slate-700 cursor-pointer">
                                        <input id="upRequireChange" type="checkbox" checked class="mt-0.5 rounded text-green-600 focus:ring-green-500">
                                        <span>Require this user to change the password at next login</span>
                                    </label>

                                    <div id="upPasswordHint" class="hidden rounded-lg border border-slate-200 bg-white px-3 py-2 text-[0.75rem]"></div>

                                    <button type="button" id="upPasswordSubmit" class="{{ $btnDanger }} w-full">Update password</button>
                                </div>
                            </div>

                            {{-- Resend credentials for STAFF accounts (patients have it in the portal card). Admin only. --}}
                            <div id="upStaffResendCard" data-up-role-only="staff" class="rounded-xl border border-line p-4" style="order: 10">
                                <div class="flex items-center gap-2.5 mb-1">
                                    <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-lucide-send class="w-[16px] h-[16px]" /></span>
                                    <h2 class="text-[0.85rem] font-semibold text-ink">Resend credentials</h2>
                                </div>
                                <p class="text-xs text-mute mb-4">Reset this account's password and email a new temporary one.</p>
                                <button type="button" id="upStaffResendBtn" class="{{ $btnGhost }} w-full">Resend Credentials</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= Role-specific panels (rendered by JS) ================= --}}
                <div id="upRolePanels"></div>
            </div>
        </div>
    </div>
</div>

{{-- ================= EXPORT / GENERATE REPORT MODAL ================= --}}
<div id="upExportModal" class="{{ $backdrop }} z-[95]">
    <div class="min-h-full flex items-center justify-center">
        <div id="upExportCard" class="{{ $mCard }} max-w-lg transition-all duration-200">
            <div class="{{ $mHead }}">
                <div>
                    <h3 id="upExportTitle" class="{{ $mTitle }}">Generate patient medical record</h3>
                    <p id="upExportSubtitle" class="{{ $mSub }}">Choose a single date or a custom date range, then generate a report preview inside this window.</p>
                </div>
                <button type="button" id="upExportCloseBtn" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>

            <div id="upExportFormWrap" class="{{ $mBody }} space-y-4">
                <div class="rounded-xl border border-line bg-slate-50 px-3 py-2.5">
                    <div class="{{ $viewLbl }}">Patient</div>
                    <div id="upExportSubject" class="mt-0.5 text-[0.85rem] font-semibold text-ink">-</div>
                </div>

                <div>
                    <label for="upExportType" class="{{ $lbl }}">Report type</label>
                    <select id="upExportType" class="{{ $inp }}">
                        <option value="date">Single date</option>
                        <option value="range">Date range</option>
                    </select>
                </div>

                <div id="upExportSingleWrap">
                    <label for="upExportDate" class="{{ $lbl }}">Date</label>
                    <input id="upExportDate" type="date" class="{{ $inp }}">
                </div>

                <div id="upExportRangeWrap" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="upExportStartDate" class="{{ $lbl }}">Starting date</label>
                        <input id="upExportStartDate" type="date" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upExportEndDate" class="{{ $lbl }}">End date</label>
                        <input id="upExportEndDate" type="date" class="{{ $inp }}">
                    </div>
                </div>

                <div id="upExportFeedback" class="{{ $callout }}"></div>
            </div>

            <div id="upExportPreviewWrap" class="hidden px-5 py-4">
                <div class="rounded-xl border border-line overflow-hidden bg-slate-50">
                    <iframe id="upExportPreviewFrame" title="Patient medical record preview" class="block w-full h-[68vh] bg-white"></iframe>
                </div>
            </div>

            <div id="upExportInitialActions" class="{{ $mFoot }}">
                <button type="button" id="upExportCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upExportSubmitBtn" class="{{ $btnPrimary }}">Generate Report</button>
            </div>

            <div id="upExportPreviewActions" class="hidden flex items-center justify-between gap-2 border-t border-line bg-slate-50/60 px-5 py-3.5">
                <button type="button" id="upExportResetBtn" class="{{ $btnGhost }}">Generate Another Report</button>
                <div class="flex items-center gap-2">
                    <button type="button" id="upExportPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                    <button type="button" id="upExportPrintBtn" class="{{ $btnPrimary }}">Download / Print</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ================= TRANSACTION DETAILS MODAL ================= --}}
<div id="upTxnDetailsModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-md">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Transaction details</h3>
                    <p class="{{ $mSub }}">Full details of the recorded payment.</p>
                </div>
                <button type="button" id="upTxnDetailsClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div id="upTxnDetailsBody" class="{{ $mBody }}"></div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upTxnDetailsOverrideBtn" class="hidden {{ $btnGhost }}">Override Details</button>
                <button type="button" id="upTxnDetailsPrintBtn" class="hidden {{ $btnPrimary }}">Print Receipt</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= TRANSACTION OVERRIDE MODAL (admin only) ================= --}}
<div id="upTxnOverrideModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-lg">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Override transaction</h3>
                    <p class="{{ $mSub }}">Correct the payment details recorded in case of wrong inputs.</p>
                </div>
                <button type="button" id="upTxnOverrideClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="{{ $mBody }}">
                <div id="upTxnOverrideError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
                <p id="upTxnOverrideMeta" class="text-xs text-mute mb-4"></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3.5">
                    <div>
                        <label for="upTxnOverrideAmount" class="{{ $lbl }}">Gross amount (&#8369;)</label>
                        <input id="upTxnOverrideAmount" type="number" min="0" step="0.01" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upTxnOverrideDiscountAmount" class="{{ $lbl }}">Discount amount (&#8369;)</label>
                        <input id="upTxnOverrideDiscountAmount" type="number" min="0" step="0.01" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upTxnOverrideDiscountType" class="{{ $lbl }}">Discount type</label>
                        <select id="upTxnOverrideDiscountType" class="{{ $inp }}">
                            <option value="none">None</option>
                            <option value="senior">Senior</option>
                            <option value="pwd">PWD</option>
                        </select>
                    </div>
                    <div>
                        <label for="upTxnOverridePaymentMode" class="{{ $lbl }}">Payment mode</label>
                        <select id="upTxnOverridePaymentMode" class="{{ $inp }}">
                            <option value="cash">Cash</option>
                            <option value="gcash">GCash</option>
                        </select>
                    </div>
                    <div>
                        <label for="upTxnOverridePaymentStatus" class="{{ $lbl }}">Payment status</label>
                        <select id="upTxnOverridePaymentStatus" class="{{ $inp }}">
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                            <option value="failed">Failed</option>
                        </select>
                    </div>
                    <div>
                        <label for="upTxnOverrideReference" class="{{ $lbl }}">Reference number</label>
                        <input id="upTxnOverrideReference" type="text" class="{{ $inp }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="upTxnOverrideDatetime" class="{{ $lbl }}">Transaction date / time</label>
                        <input id="upTxnOverrideDatetime" type="datetime-local" class="{{ $inp }}">
                    </div>
                </div>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upTxnOverrideCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upTxnOverrideSave" class="{{ $btnPrimary }}">
                    <span id="upTxnOverrideSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    Save Override
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ================= PAYMENT RECEIPT PREVIEW MODAL ================= --}}
<div id="upTxnPreviewModal" class="{{ $backdrop }} z-[97]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-7xl max-h-[94vh]">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Payment receipt preview</h3>
                    <p class="{{ $mSub }}">Review the receipt here, then print it or save it as PDF when ready.</p>
                </div>
                <button type="button" id="upTxnPreviewClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="px-5 py-4 bg-slate-50 flex-1 overflow-auto">
                <iframe id="upTxnPreviewFrame" title="Payment receipt preview" class="block w-full h-[72vh] bg-white rounded-xl border border-line"></iframe>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upTxnPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                <button type="button" id="upTxnPreviewPrintBtn" class="{{ $btnPrimary }}">Download / Print</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= VISIT DETAILS MODAL ================= --}}
<div id="upVisitDetailsModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-3xl">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Visit details</h3>
                    <p id="upVisitDetailsSubtitle" class="{{ $mSub }}">Everything recorded for this visit.</p>
                </div>
                <button type="button" id="upVisitDetailsClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div id="upVisitDetailsBody" class="{{ $mBody }} flex-1"></div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upVisitDetailsCloseBtn" class="{{ $btnGhost }}">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= LAB REQUEST / RESULT DETAILS MODAL ================= --}}
<div id="upLabDetailsModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-3xl">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Laboratory request details</h3>
                    <p id="upLabDetailsSubtitle" class="{{ $mSub }}">Everything recorded for this request.</p>
                </div>
                <button type="button" id="upLabDetailsClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div id="upLabDetailsBody" class="{{ $mBody }} flex-1"></div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upLabDetailsCloseBtn" class="{{ $btnGhost }}">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= LAB STATUS OVERRIDE MODAL ================= --}}
<div id="upLabOverrideModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-lg">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Override lab request status</h3>
                    <p class="{{ $mSub }}">Correct the request status in case of wrong inputs.</p>
                </div>
                <button type="button" id="upLabOverrideClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="{{ $mBody }}">
                <div id="upLabOverrideError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
                <p id="upLabOverrideMeta" class="text-xs text-mute mb-4"></p>
                <label for="upLabOverrideStatus" class="{{ $lbl }}">Request status</label>
                <select id="upLabOverrideStatus" class="{{ $inp }}">
                    <option value="queued">Queued</option>
                    <option value="processing">Processing</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upLabOverrideCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upLabOverrideSave" class="{{ $btnPrimary }}">
                    <span id="upLabOverrideSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    Save Override
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ================= INVENTORY MOVEMENT DETAILS MODAL ================= --}}
<div id="upInvTxDetailsModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-3xl">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Stock movement details</h3>
                    <p id="upInvTxDetailsSubtitle" class="{{ $mSub }}">What was recorded, and any admin correction.</p>
                </div>
                <button type="button" id="upInvTxDetailsClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div id="upInvTxDetailsBody" class="{{ $mBody }} flex-1"></div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upInvTxDetailsCloseBtn" class="{{ $btnGhost }}">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= INVENTORY MOVEMENT OVERRIDE MODAL ================= --}}
<div id="upInvTxOverrideModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-lg">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Override stock movement</h3>
                    <p class="{{ $mSub }}">Correct a wrongly recorded movement. The item's stock on hand is realigned to match.</p>
                </div>
                <button type="button" id="upInvTxOverrideClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="{{ $mBody }}">
                <div id="upInvTxOverrideError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
                <p id="upInvTxOverrideMeta" class="text-xs text-mute mb-4"></p>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="upInvTxOverrideQty" class="{{ $lbl }}">Quantity</label>
                        <input id="upInvTxOverrideQty" type="number" min="0" step="1" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upInvTxOverridePrev" class="{{ $lbl }}">Previous stock</label>
                        <input id="upInvTxOverridePrev" type="number" min="0" step="1" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upInvTxOverrideNew" class="{{ $lbl }}">New stock</label>
                        <input id="upInvTxOverrideNew" type="number" min="0" step="1" class="{{ $inp }}">
                    </div>
                </div>

                <p id="upInvTxOverrideHint" class="mt-2 text-[0.72rem] text-mute"></p>

                <label for="upInvTxOverrideReason" class="{{ $lbl }} mt-4">Reason for the override <span class="text-red-500">*</span></label>
                <textarea id="upInvTxOverrideReason" rows="3" maxlength="500" class="{{ $area }}" placeholder="e.g. Mistyped quantity - the delivery slip shows 20, not 200"></textarea>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upInvTxOverrideCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upInvTxOverrideSave" class="{{ $btnPrimary }}">
                    <span id="upInvTxOverrideSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                    Save Override
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ================= DOCUMENT PREVIEW MODAL ================= --}}
<div id="upDocPreviewModal" class="{{ $backdrop }} z-[97]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-7xl max-h-[94vh]">
            <div class="{{ $mHead }}">
                <div>
                    <h3 id="upDocPreviewTitle" class="{{ $mTitle }}">Document preview</h3>
                    <p id="upDocPreviewSubtitle" class="{{ $mSub }}">Review the document here, then print it or save it as PDF when ready.</p>
                </div>
                <button type="button" id="upDocPreviewClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="px-5 py-4 bg-slate-50 flex-1 overflow-auto">
                <iframe id="upDocPreviewFrame" title="Document preview" class="block w-full h-[72vh] bg-white rounded-xl border border-line"></iframe>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upDocPreviewCloseBtn" class="{{ $btnGhost }}">Close</button>
                <button type="button" id="upDocPreviewPrintBtn" class="{{ $btnPrimary }}">Download / Print</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= MEDICAL BACKGROUND ENTRY MODAL ================= --}}
<div id="upMbModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-lg">
            <div class="{{ $mHead }}">
                <div>
                    <h3 id="upMbTitle" class="{{ $mTitle }}">Add medical background entry</h3>
                    <p class="{{ $mSub }}">Saved to the patient's medical background record.</p>
                </div>
                <button type="button" id="upMbCloseBtn" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>

            <div class="{{ $mBody }} space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3.5">
                    <div>
                        <label for="upMbCategory" class="{{ $lbl }}">Category</label>
                        <select id="upMbCategory" class="{{ $inp }}">
                            <option value="">- Select -</option>
                            <option value="allergy_food">Food Allergy</option>
                            <option value="allergy_drug">Drug Allergy</option>
                            <option value="condition">Condition</option>
                            <option value="history_present_illness">History of Present Illness</option>
                            <option value="family_social_history">Family / Social History</option>
                            <option value="surgical_history">Surgical History</option>
                        </select>
                    </div>
                    <div>
                        <label for="upMbName" class="{{ $lbl }}">Name</label>
                        <input id="upMbName" type="text" class="{{ $inp }}" placeholder="e.g. Penicillin">
                    </div>
                    <div>
                        <label for="upMbDiagnosisDate" class="{{ $lbl }}">Diagnosis date</label>
                        <input id="upMbDiagnosisDate" type="date" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upMbProcedureDate" class="{{ $lbl }}">Procedure date</label>
                        <input id="upMbProcedureDate" type="date" class="{{ $inp }}">
                    </div>
                </div>
                <div>
                    <label for="upMbNotes" class="{{ $lbl }}">Notes</label>
                    <textarea id="upMbNotes" rows="3" class="{{ $area }}" placeholder="Optional notes"></textarea>
                </div>
                <div id="upMbFeedback" class="{{ $callout }}"></div>
            </div>

            <div class="{{ $mFoot }}">
                <button type="button" id="upMbCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upMbSaveBtn" class="{{ $btnPrimary }}">Save entry</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= VITALS MODAL ================= --}}
<div id="upVitalsModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-lg">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Record vitals</h3>
                    <p id="upVitalsSubject" class="{{ $mSub }}">Vitals are timestamped on save.</p>
                </div>
                <button type="button" id="upVitalsCloseBtn" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>

            <div class="{{ $mBody }} space-y-3.5">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-3.5">
                    <div>
                        <label for="upVitalsHeight" class="{{ $lbl }}">Height (cm)</label>
                        <input id="upVitalsHeight" type="number" step="0.01" min="0" max="999.99" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upVitalsWeight" class="{{ $lbl }}">Weight (kg)</label>
                        <input id="upVitalsWeight" type="number" step="0.01" min="0" max="999.99" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upVitalsBp" class="{{ $lbl }}">Blood pressure</label>
                        <input id="upVitalsBp" type="text" maxlength="20" class="{{ $inp }}" placeholder="120/80">
                    </div>
                    <div>
                        <label for="upVitalsTemp" class="{{ $lbl }}">Temperature (&deg;C)</label>
                        <input id="upVitalsTemp" type="number" step="0.1" min="0" max="99.9" class="{{ $inp }}">
                    </div>
                    <div>
                        <label for="upVitalsPulse" class="{{ $lbl }}">Pulse rate</label>
                        <input id="upVitalsPulse" type="number" min="0" max="999" class="{{ $inp }}">
                    </div>
                </div>
                <div id="upVitalsFeedback" class="{{ $callout }}"></div>
            </div>

            <div class="{{ $mFoot }}">
                <button type="button" id="upVitalsCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upVitalsSaveBtn" class="{{ $btnPrimary }}">Save vitals</button>
            </div>
        </div>
    </div>
</div>

{{-- ============= LINK ACCOUNT (dependent <-> guardian) MODAL ============= --}}
{{-- Two panels, the same shape as the parent picker in Register Patient: a
     searchable / deep-matchable list on the left, the selected account's
     details on the right, with the relationship and the confirm underneath.
     It works in both directions - a dependent profile links itself to a
     guardian, any other patient profile adopts an existing account as one of
     their dependents. --}}
<div id="upLinkModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="w-full max-w-5xl h-[88vh] overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_24px_80px_rgba(15,23,42,0.22)] grid grid-cols-1 md:grid-cols-2">
            {{-- Left: choose the account --}}
            <div class="flex min-h-0 flex-col border-b border-line md:border-b-0 md:border-r">
                <div class="flex shrink-0 items-start justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <h3 id="upLinkTitle" class="{{ $mTitle }}">Link account</h3>
                        <p id="upLinkSubject" class="{{ $mSub }}">Choose the account to link.</p>
                    </div>
                    <button type="button" id="upLinkCloseBtn" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
                </div>
                <div class="shrink-0 border-b border-line px-5 py-3">
                    <label for="upLinkSearch" class="{{ $lbl }}">Search</label>
                    <input id="upLinkSearch" type="text" autocomplete="off" class="{{ $inp }}" placeholder="Name, email, contact or address">
                    <button type="button" id="upLinkMatchBtn" class="mt-2 inline-flex h-9 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white text-[0.78rem] font-semibold text-slate-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700">
                        <x-lucide-user-search class="w-[14px] h-[14px]" /> Match a patient
                    </button>
                    <div id="upLinkMatchBar" class="mt-2 hidden items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50/60 px-3 py-1.5">
                        <span id="upLinkMatchSummary" class="truncate text-[0.72rem] font-semibold text-green-800">Deep matching active</span>
                        <button type="button" id="upLinkMatchClearBtn" class="inline-flex h-7 shrink-0 items-center gap-1 rounded-lg border border-red-200 bg-white px-2 text-[0.7rem] font-semibold text-red-700 hover:bg-red-50">
                            <x-lucide-x class="w-3 h-3" /> Clear
                        </button>
                    </div>
                    <div id="upLinkListLabel" class="mt-2 text-[0.72rem] text-slate-500">Latest patients</div>
                </div>
                <div id="upLinkList" class="flex-1 space-y-2 overflow-y-auto p-4">
                    <div class="py-8 text-center text-[0.78rem] text-slate-400">Loading accounts…</div>
                </div>
            </div>

            {{-- Right: review the account, pick the relationship, confirm --}}
            <div class="flex min-h-0 flex-col bg-slate-50/60">
                <div class="shrink-0 border-b border-line px-5 py-4">
                    <div class="{{ $mTitle }}">Details</div>
                    <div class="{{ $mSub }}">Review the selected account before linking.</div>
                </div>
                <div class="shrink-0 px-5 pt-3">
                    <div id="upLinkFeedback" class="{{ $callout }}"></div>
                </div>
                <div id="upLinkDetail" class="flex-1 overflow-y-auto p-5">
                    <div class="py-8 text-center text-[0.78rem] text-slate-400">Select an account to view details.</div>
                </div>
                <div class="shrink-0 space-y-3 border-t border-line bg-white px-5 py-3.5">
                    <div>
                        <label for="upLinkRelationship" class="{{ $lbl }}">Relationship <span class="text-red-500">*</span></label>
                        <select id="upLinkRelationship" class="{{ $inp }}">
                            <option value="">Select</option>
                            <option value="mother">Mother</option>
                            <option value="father">Father</option>
                            <option value="guardian">Guardian</option>
                        </select>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" id="upLinkCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                        <button type="button" id="upLinkConfirmBtn" class="{{ $btnPrimary }}" disabled>Link account</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ============= MATCH A PATIENT (deep match) MODAL ============= --}}
{{-- The same field set as the shared Match-a-patient modal, scoped to this
     component with upMatch* ids so it can stack above the link modal. Every
     filled field has to match on the API side. --}}
<div id="upMatchModal" class="{{ $backdrop }} z-[98]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-2xl">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Match a patient</h3>
                    <p class="{{ $mSub }}">Fill in any details you know - the closest matches are returned.</p>
                </div>
                <button type="button" id="upMatchCloseBtn" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="{{ $mBody }}">
                <div id="upMatchError" class="{{ $callout }}"></div>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="upMatchLastname" class="{{ $lbl }}">Last name</label>
                        <input type="text" id="upMatchLastname" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. Dela Cruz">
                    </div>
                    <div>
                        <label for="upMatchFirstname" class="{{ $lbl }}">First name</label>
                        <input type="text" id="upMatchFirstname" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. Juan">
                    </div>
                    <div>
                        <label for="upMatchMiddlename" class="{{ $lbl }}">Middle name</label>
                        <input type="text" id="upMatchMiddlename" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. Santos">
                    </div>
                    <div>
                        <label for="upMatchSex" class="{{ $lbl }}">Sex</label>
                        <select id="upMatchSex" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200">
                            <option value="">- Any -</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div>
                        <label for="upMatchBirthdate" class="{{ $lbl }}">Birthdate</label>
                        <input type="date" id="upMatchBirthdate" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200">
                    </div>
                    <div>
                        <label for="upMatchNationality" class="{{ $lbl }}">Nationality</label>
                        <input type="text" id="upMatchNationality" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. Filipino">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="upMatchAddress" class="{{ $lbl }}">Address</label>
                        <input type="text" id="upMatchAddress" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. Brgy. San Isidro, Opol">
                    </div>
                    <div>
                        <label for="upMatchPhilhealth" class="{{ $lbl }}">PHIC / PhilHealth No.</label>
                        <input type="text" id="upMatchPhilhealth" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. 12-345678901-2">
                    </div>
                    <div>
                        <label for="upMatchEmail" class="{{ $lbl }}">Email</label>
                        <input type="text" id="upMatchEmail" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. juan@example.com">
                    </div>
                    <div>
                        <label for="upMatchContactNumber" class="{{ $lbl }}">Contact number</label>
                        <input type="tel" id="upMatchContactNumber" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-200" placeholder="e.g. +63 917 123 4567">
                    </div>
                </div>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upMatchClearBtn" class="{{ $btnGhost }}">Clear</button>
                <button type="button" id="upMatchSearchBtn" class="{{ $btnPrimary }}">Match patients</button>
            </div>
        </div>
    </div>
</div>

{{-- ============= LINK CONFIRM MODAL ============= --}}
<div id="upLinkConfirmModal" class="{{ $backdrop }} z-[97]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-md">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Confirm link</h3>
                    <p class="{{ $mSub }}">This changes who can see and manage the dependent's records.</p>
                </div>
                <button type="button" id="upLinkConfirmCloseBtn" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="{{ $mBody }}">
                <p id="upLinkConfirmMessage" class="text-[0.85rem] leading-relaxed text-slate-700"></p>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upLinkConfirmCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upLinkConfirmOkBtn" class="{{ $btnPrimary }}">Yes, link</button>
            </div>
        </div>
    </div>
</div>

{{-- ============= UNLINK CONFIRM MODAL ============= --}}
<div id="upUnlinkModal" class="{{ $backdrop }} z-[97]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-md">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Confirm unlink</h3>
                    <p class="{{ $mSub }}">The account keeps its own records; only the guardian link is removed.</p>
                </div>
                <button type="button" id="upUnlinkCloseBtn" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="{{ $mBody }}">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 flex items-start gap-2.5">
                    <x-lucide-circle-alert class="w-4 h-4 mt-0.5 text-amber-600 shrink-0" />
                    <p id="upUnlinkMessage" class="text-[0.82rem] leading-relaxed text-amber-800"></p>
                </div>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upUnlinkCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upUnlinkOkBtn" class="{{ $btnPrimary }}">Yes, unlink</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= RESEND CREDENTIALS CONFIRM MODAL ================= --}}
<div id="upResendModal" class="{{ $backdrop }} z-[96]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-md">
            <div class="{{ $mHead }}">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-full bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600"><x-lucide-refresh-cw class="w-[16px] h-[16px]" /></span>
                    <div>
                        <h3 class="{{ $mTitle }}">Reset &amp; resend credentials</h3>
                        <p class="{{ $mSub }}">A new temporary password will be emailed to the address below.</p>
                    </div>
                </div>
            </div>
            <div class="{{ $mBody }} space-y-3">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 flex items-start gap-2.5">
                    <x-lucide-circle-alert class="w-4 h-4 mt-0.5 text-amber-600 shrink-0" />
                    <p class="text-[0.82rem] text-amber-800 leading-relaxed">Are you sure you want to <span class="font-semibold">reset and resend credentials</span>? This account's current password will stop working and a new temporary one will be emailed.</p>
                </div>
                <div>
                    <label for="upResendEmail" class="{{ $lbl }}">Send to email</label>
                    <input id="upResendEmail" type="email" class="{{ $inp }}" placeholder="name@example.com">
                </div>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upResendCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upResendOkBtn" class="{{ $btnDanger }}">Confirm Reset</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= MANAGE SCHEDULE MODAL (doctor) ================= --}}
{{-- Same add / edit / delete / time-table flow as staff management, scoped to the
     doctor whose profile is open. Ids are prefixed ups_ so they never collide. --}}
<style>
    .ups-day-roller-btn.active {
        background-color: #16a34a !important;
        color: white !important;
        border-color: #16a34a !important;
    }
    .ups-day-roller-btn.active:hover {
        background-color: #15803d !important;
        border-color: #15803d !important;
    }
    /* Weekly timetable: one column per day, folding down as the card narrows. */
    .up-sched-week { display: grid; grid-template-columns: 1fr; gap: 0.5rem; }
    @media (min-width: 640px)  { .up-sched-week { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .up-sched-week { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    @media (min-width: 1536px) { .up-sched-week { grid-template-columns: repeat(7, minmax(0, 1fr)); } }
</style>
<div id="upsScheduleModal" class="hidden fixed inset-0 z-[97] bg-slate-950/45 backdrop-blur-sm items-center justify-center p-4">
    <div class="w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200/70 shadow-[0_24px_80px_rgba(15,23,42,0.22)]">
        <div class="sticky top-0 z-10 bg-white px-5 py-4 border-b border-line flex items-start justify-between gap-3">
            <div>
                <div class="{{ $mTitle }}" id="upsScheduleTitle">Manage schedule</div>
                <div class="{{ $mSub }}" id="upsScheduleSubtitle">Add time slots and view existing schedules.</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="upsScheduleRefreshBtn" class="{{ $pill }}">
                    <x-lucide-refresh-cw class="w-[14px] h-[14px]" />
                    Refresh
                </button>
                <button type="button" id="upsScheduleClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
        </div>

        <div class="p-5">
            <div id="upsScheduleError" class="hidden"></div>
            <div id="upsScheduleSuccess" class="hidden"></div>

            <div class="flex items-center justify-between mb-3">
                <button type="button" id="upsScheduleAddToggle" class="text-[0.78rem] font-semibold text-green-600 hover:text-green-700 underline underline-offset-2 cursor-pointer">+ Add schedule</button>
            </div>

            <div id="upsScheduleFormWrap" class="hidden">
                <form id="upsScheduleForm" class="mb-5 grid gap-3 grid-cols-1 md:grid-cols-8 items-start rounded-xl border border-line bg-slate-50/60 p-4">
                    <div class="md:col-span-4">
                        <label class="{{ $lbl }}">From day</label>
                        {!! $roller('ups_sched_from_day', true, 'flex gap-1.5 overflow-x-auto pb-0.5 scrollbar-hidden', '-webkit-overflow-scrolling:touch;scrollbar-width:none;') !!}
                    </div>
                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Start time</label>
                        {!! $timePick('start') !!}
                    </div>
                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">End time</label>
                        {!! $timePick('end') !!}
                    </div>
                    <div class="md:col-span-4">
                        <label class="{{ $lbl }}">To day <span class="font-normal text-slate-400">(single-day)</span></label>
                        {!! $roller('ups_sched_to_day', true, 'flex gap-1.5 overflow-x-auto pb-0.5 scrollbar-hidden', '-webkit-overflow-scrolling:touch;scrollbar-width:none;') !!}
                    </div>
                    <div class="md:col-span-2">
                        <label for="ups_sched_max" class="{{ $lbl }}">Max patients</label>
                        <input id="ups_sched_max" type="number" min="1" class="{{ $inp }}" placeholder="Optional">
                    </div>
                    <div class="md:col-span-2">
                        <label for="ups_sched_room" class="{{ $lbl }}">Room (optional)</label>
                        <input id="ups_sched_room" type="text" maxlength="255" class="{{ $inp }}" placeholder="e.g. 101 or Lab A">
                    </div>
                    <input type="hidden" id="ups_sched_slot_minutes" value="30">
                    <div class="md:col-span-8 flex justify-end pt-1">
                        <button type="submit" id="upsScheduleSubmit" class="{{ $btnPrimary }}">
                            <span id="upsScheduleSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                            <span id="upsScheduleSubmitLabel">Generate schedule</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Doctor-only: a physician may not add or delete clinic hours, so the
                 editor collapses to setting availability for a day or a time range. --}}
            <div id="upsScheduleToggleCard" class="mb-5 hidden rounded-xl border border-line bg-white p-4">
                <h4 class="text-[0.8rem] font-semibold text-ink mb-3">Toggle availability</h4>
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:flex-1 min-w-0">
                        <label class="{{ $lbl }}">Day</label>
                        {!! $roller('ups_toggle_day', false, 'flex flex-wrap gap-1.5') !!}
                    </div>
                    <div class="w-full sm:w-[130px]">
                        <label for="ups_toggle_start" class="{{ $lbl }}">Start</label>
                        <input type="text" id="ups_toggle_start" class="{{ $inp }}" placeholder="e.g. 8am">
                    </div>
                    <div class="w-full sm:w-[130px]">
                        <label for="ups_toggle_end" class="{{ $lbl }}">End</label>
                        <input type="text" id="ups_toggle_end" class="{{ $inp }}" placeholder="e.g. 5pm">
                    </div>
                    <div class="flex gap-2">
                        <button type="button" id="upsToggleUnavailable" class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-lg border border-rose-200 bg-white text-rose-600 text-xs font-semibold transition-colors hover:bg-rose-50 disabled:opacity-60">Unavailable</button>
                        <button type="button" id="upsToggleAvailable" class="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-lg bg-green-600 text-white text-xs font-semibold transition-colors hover:bg-green-700 disabled:opacity-60">Available</button>
                    </div>
                </div>
                <p class="mt-2.5 text-[0.7rem] text-slate-400">Only clinic hours already set by the admin can be toggled. Pick one or more cells in the weekly schedule, then mark them available or unavailable.</p>
            </div>

            {{-- Doctor self-service: clickable weekly timetable. --}}
            <div id="upsSelfScheduleSection" class="hidden">
                <div class="border-t border-line pt-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-[0.8rem] font-semibold text-ink">Weekly schedule</h4>
                        <span class="inline-block rounded-full bg-slate-100 px-2.5 py-0.5 text-[0.65rem] font-medium text-slate-500">Click cells to select, click again to deselect</span>
                    </div>
                    <div id="upsSelfTimetable" class="mt-2"></div>
                </div>
            </div>

            <div id="upsScheduleExistingBlock" class="border-t border-line pt-4">
                <h4 class="text-[0.8rem] font-semibold text-ink mb-3">Existing schedules</h4>

                <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex items-center gap-2" id="upsScheduleBulkActions">
                        <button type="button" id="upsScheduleSelectAll" class="{{ $btnGhost }}">Select all</button>
                        <button type="button" id="upsScheduleClearAll" class="{{ $btnGhost }}">Clear</button>
                        <button type="button" id="upsScheduleDeleteSelected" class="{{ $btnDanger }}">Delete selected</button>
                    </div>
                    <div class="w-full sm:w-48">
                        <label for="upsScheduleDayFilter" class="{{ $lbl }}">Filter by day</label>
                        <select id="upsScheduleDayFilter" class="{{ $inp }}">
                            <option value="">All days</option>
                            <option value="mon">Monday</option>
                            <option value="tue">Tuesday</option>
                            <option value="wed">Wednesday</option>
                            <option value="thu">Thursday</option>
                            <option value="fri">Friday</option>
                            <option value="sat">Saturday</option>
                            <option value="sun">Sunday</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="upsScheduleTtRefreshBtn" class="hidden {{ $btnGhost }}">Refresh</button>
                        <button type="button" id="upsScheduleTimeTableViewBtn" class="{{ $btnGhost }}">Time Table view</button>
                    </div>
                </div>

                {{-- Grouped by day, first slot visible and the rest behind "Show all". --}}
                <div id="upsScheduleList" class="space-y-3 max-h-[300px] overflow-y-auto"></div>

                {{-- Time table view (hidden by default). --}}
                <div id="upsScheduleTimeTableView" class="hidden mt-2"></div>
            </div>
        </div>
    </div>
</div>

{{-- ================= SHARED CONFIRM MODAL ================= --}}
{{-- Wording, tone and the confirm callback are set by upOpenConfirm(). --}}
<div id="upConfirmModal" class="{{ $backdrop }} z-[98]">
    <div class="min-h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-md">
            <div class="{{ $mHead }}">
                <div class="flex items-start gap-3">
                    <div id="upConfirmIconWrap" class="w-9 h-9 rounded-full bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600 shrink-0">
                        <x-lucide-circle-alert class="w-[16px] h-[16px]" />
                    </div>
                    <div>
                        <h3 id="upConfirmTitle" class="{{ $mTitle }}">Confirm</h3>
                        <p id="upConfirmSubtitle" class="{{ $mSub }}"></p>
                    </div>
                </div>
            </div>
            <div class="{{ $mBody }}">
                {{-- Who the action lands on. Filled by upOpenConfirm() when the caller passes `user`. --}}
                <div id="upConfirmUserCard" class="hidden flex mb-3 items-center gap-3 rounded-xl border border-line bg-slate-50 px-3 py-2.5">
                    <div id="upConfirmUserInitials" class="w-10 h-10 rounded-full bg-white border border-line flex items-center justify-center text-[0.8rem] font-semibold text-slate-600 shrink-0"></div>
                    <div class="min-w-0 flex-1">
                        <div id="upConfirmUserName" class="text-[0.86rem] font-semibold text-ink truncate"></div>
                        <div id="upConfirmUserMeta" class="text-[0.72rem] text-mute truncate"></div>
                    </div>
                </div>
                <p id="upConfirmMessage" class="text-[0.82rem] text-slate-600 leading-relaxed"></p>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upConfirmCancelBtn" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upConfirmOkBtn" class="{{ $btnDanger }}"><span id="upConfirmOkLabel">Confirm</span></button>
            </div>
        </div>
    </div>
</div>

{{-- Designation picker. Mirrors the service-management "Choose department" modal,
     minus the add-new and delete controls. --}}
<div id="upDesignationOverlay" class="hidden fixed inset-0 z-[98] bg-slate-950/45 backdrop-blur-sm items-center justify-center p-4">
    <div class="w-full max-w-md h-[70vh] rounded-2xl bg-white border border-slate-200/70 shadow-[0_24px_80px_rgba(15,23,42,0.22)] flex flex-col overflow-hidden">
        <div class="{{ $mHead }}">
            <div>
                <div class="{{ $mTitle }}">Choose designation</div>
                <div class="{{ $mSub }}">Select the department this staff member handles.</div>
            </div>
            <button type="button" id="upDesignationClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <div>
                <label for="upDesignationSearch" class="{{ $lbl }}">Search designation</label>
                <input id="upDesignationSearch" type="text" class="{{ $inp }}" placeholder="Type to filter departments">
            </div>
            <div>
                <div class="{{ $viewLbl }} mb-1.5">Existing departments</div>
                <div id="upDesignationList" class="space-y-1.5"></div>
            </div>
        </div>
        <div class="{{ $mFoot }}">
            <button type="button" id="upDesignationCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="upDesignationSelect" class="{{ $btnPrimary }}" disabled>Select designation</button>
        </div>
    </div>
</div>

{{-- Barangay picker: the patient's address, chosen the same way patient registration
     does it. Official Opol barangays first, rows added through Barangay Management follow. --}}
<div id="upBarangayOverlay" class="hidden fixed inset-0 z-[98] bg-slate-950/45 backdrop-blur-sm items-center justify-center p-4">
    <div class="w-full max-w-md h-[70vh] rounded-2xl bg-white border border-slate-200/70 shadow-[0_24px_80px_rgba(15,23,42,0.22)] flex flex-col overflow-hidden">
        <div class="{{ $mHead }}">
            <div>
                <div class="{{ $mTitle }}">Choose barangay</div>
                <div class="{{ $mSub }}">The official Opol barangays are listed first.</div>
            </div>
            <button type="button" id="upBarangayClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            <div>
                <label for="upBarangaySearch" class="{{ $lbl }}">Search barangay</label>
                <input id="upBarangaySearch" type="text" class="{{ $inp }}" placeholder="Type to filter barangays">
            </div>
            <div>
                <div class="{{ $viewLbl }} mb-1.5">Existing barangays</div>
                <div id="upBarangayList" class="space-y-1.5"></div>
            </div>
        </div>
        <div class="{{ $mFoot }} !justify-start">
            <button type="button" id="upBarangayClear" class="{{ $btnGhost }}">Clear</button>
            <div class="flex-1"></div>
            <button type="button" id="upBarangayCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="upBarangaySelect" class="{{ $btnPrimary }}" disabled>Select barangay</button>
        </div>
    </div>
</div>

{{-- ================= CREATE REFERRAL MODAL ================= --}}
{{-- Filed from the patient's Referral history tab by the referring physician.
     The confirmation that follows reuses the shared confirm modal. --}}
<div id="upReferralModal" class="mb-0 {{ $backdrop }} z-[98]">
    <div class="h-full flex items-center justify-center">
        <div class="{{ $mCard }} max-w-lg max-h-full">
            <div class="{{ $mHead }}">
                <div>
                    <h3 class="{{ $mTitle }}">Create referral</h3>
                    <p class="{{ $mSub }}">Refer this patient to another facility.</p>
                </div>
                <button type="button" id="upReferralClose" class="{{ $mClose }}" aria-label="Close"><x-lucide-x class="w-4 h-4" /></button>
            </div>
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-3.5">
                <div class="rounded-xl border border-green-100 bg-green-50/60 px-3 py-2.5">
                    <div class="text-[0.72rem] font-medium text-green-700">Patient</div>
                    <div id="upReferralPatient" class="mt-0.5 text-[0.85rem] font-semibold text-ink">-</div>
                </div>
                <div>
                    <label for="upReferralAppointment" class="{{ $lbl }}">Consultation <span class="font-normal text-slate-400">(optional)</span></label>
                    <select id="upReferralAppointment" class="{{ $inp }}">
                        <option value="">Loading consultations&hellip;</option>
                    </select>
                    <p id="upReferralAppointmentHint" class="mt-1.5 text-[0.7rem] text-slate-400">Optional - attach the referral to a consultation, or leave it blank to refer without one.</p>
                </div>
                <div>
                    <label for="upReferralHospital" class="{{ $lbl }}">Destination hospital <span class="text-red-500">*</span></label>
                    <input id="upReferralHospital" type="text" maxlength="150" placeholder="e.g. Northern Mindanao Medical Center" class="{{ $inp }}">
                </div>
                <div>
                    <label for="upReferralDepartment" class="{{ $lbl }}">Destination department <span class="text-red-500">*</span></label>
                    <input id="upReferralDepartment" type="text" maxlength="150" placeholder="e.g. Cardiology" class="{{ $inp }}">
                </div>
                <div>
                    <label for="upReferralUrgency" class="{{ $lbl }}">Urgency level <span class="text-red-500">*</span></label>
                    <select id="upReferralUrgency" class="{{ $inp }}">
                        <option value="routine">Routine</option>
                        <option value="urgent">Urgent</option>
                        <option value="stat">Stat / Emergency</option>
                    </select>
                </div>
                <div>
                    <label for="upReferralReason" class="{{ $lbl }}">Reason for referral / clinical summary <span class="text-red-500">*</span></label>
                    <textarea id="upReferralReason" rows="5" placeholder="Working diagnosis, relevant findings, and what the receiving facility should do next." class="{{ $area }}"></textarea>
                </div>
                <div id="upReferralFeedback" class="{{ $callout }}"></div>
            </div>
            <div class="{{ $mFoot }}">
                <button type="button" id="upReferralCancel" class="{{ $btnGhost }}">Cancel</button>
                <button type="button" id="upReferralSave" class="{{ $btnPrimary }}">Create Referral</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        'use strict'

        var apiBaseUrl = "{{ request()->getBasePath() }}/api"
        var labRequestsUrl = "{{ url('/laboratory/requests') }}"
        var labInventoryTxUrl = "{{ url('/laboratory/inventory-transactions') }}"

        function upApiMessage(res, fallback) {
            var data = res && res.data ? res.data : null
            if (data && data.errors) {
                var keys = Object.keys(data.errors)
                if (keys.length && data.errors[keys[0]] && data.errors[keys[0]][0]) {
                    return String(data.errors[keys[0]][0])
                }
            }
            if (data && data.message) return String(data.message)
            return fallback
        }

        function upRequest(path, options) {
            var fn = window.apiFetch
            if (typeof fn !== 'function') return Promise.resolve({ ok: false, status: 0, data: null })
            return fn(apiBaseUrl + path, options || { method: 'GET' }).then(function (res) {
                return res.json().then(function (data) {
                    return { ok: res.ok, status: res.status, data: data }
                }).catch(function () {
                    return { ok: res.ok, status: res.status, data: null }
                })
            })
        }

        function upGet(path) {
            return upRequest(path, { method: 'GET' })
        }

        // Same as upGet but for an absolute URL (laboratory routes are mounted
        // outside the /api prefix, so they need their own base).
        function upGetUrl(url) {
            var fn = window.apiFetch
            if (typeof fn !== 'function') return Promise.resolve({ ok: false, status: 0, data: null })
            return fn(url, { method: 'GET' }).then(function (res) {
                return res.json().then(function (data) {
                    return { ok: res.ok, status: res.status, data: data }
                }).catch(function () {
                    return { ok: res.ok, status: res.status, data: null }
                })
            })
        }

        function upUnwrap(res) {
            if (!res || !res.ok || !res.data) return { ok: false, rows: [], total: 0 }
            var d = res.data
            var rows = Array.isArray(d.data) ? d.data : (Array.isArray(d) ? d : [])
            var total = (d && typeof d.total === 'number') ? d.total : rows.length
            return { ok: true, rows: rows, total: total }
        }

        function upCollect(path) { return upGet(path).then(upUnwrap) }
        function upCollectUrl(url) { return upGetUrl(url).then(upUnwrap) }

        // Raw fetch that keeps the response Content-Type - the report preview
        // returns HTML, which window.apiFetch would have to parse as JSON.
        function fetchWithAuth(url, options) {
            options = options || {}
            options.headers = options.headers || {}
            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (e) { token = null }
            if (token) options.headers['Authorization'] = 'Bearer ' + token
            options.headers['X-Requested-With'] = 'XMLHttpRequest'
            options.credentials = 'include'
            return fetch(url, options)
        }

        // =====================================================================
        // FORMATTERS
        // =====================================================================
        function upText(value, fallback) {
            if (value === null || value === undefined) return fallback || ''
            var s = String(value).trim()
            return s === '' ? (fallback || '') : s
        }

        function upName(user, fallback) {
            if (!user) return fallback || '-'
            var parts = []
            if (user.firstname) parts.push(String(user.firstname))
            if (user.middlename) parts.push(String(user.middlename))
            if (user.lastname) parts.push(String(user.lastname))
            var name = parts.join(' ').trim()
            if (name) return name
            if (user.email) return String(user.email)
            return upText(user.user_id ? ('#' + user.user_id) : '', fallback || '-')
        }

        function upLastFirst(user) {
            if (!user) return '-'
            var parts = []
            if (user.lastname) parts.push(String(user.lastname) + ',')
            if (user.firstname) parts.push(String(user.firstname))
            if (user.middlename) parts.push(String(user.middlename).charAt(0) + '.')
            return parts.join(' ').trim() || upName(user)
        }

        function upDateOnly(value) {
            var s = upText(value, '')
            if (!s) return ''
            var m = s.match(/^(\d{4}-\d{2}-\d{2})/)
            return m ? m[1] : s
        }

        function upDateTime(value) {
            if (typeof window.mhoFormatDateTime === 'function') {
                var out = window.mhoFormatDateTime(value)
                return out === '-' ? '' : out
            }
            return upText(value, '')
        }

        function upTimeOnly(value) {
            if (value === null || value === undefined || value === '') return ''
            if (typeof window.mhoFormatTime === 'function') {
                var out = window.mhoFormatTime(value)
                return out === '-' ? '' : out
            }
            return upText(value, '')
        }

        function upNum(value, decimals) {
            if (value === null || value === undefined || value === '') return ''
            var n = Number(value)
            if (isNaN(n)) return String(value)
            return n.toFixed(decimals == null ? 1 : decimals)
        }

        function upMoney(value) {
            if (value === null || value === undefined || value === '') return ''
            var n = Number(value)
            if (isNaN(n)) return String(value)
            return 'PHP ' + n.toFixed(2)
        }

        function upTitle(value) {
            var s = upText(value, '')
            if (!s) return ''
            return s.charAt(0).toUpperCase() + s.slice(1).replace(/_/g, ' ')
        }

        function upAge(birthdate) {
            var iso = upDateOnly(birthdate)
            if (!iso) return ''
            var d = new Date(iso)
            if (isNaN(d.getTime())) return ''
            var today = new Date()
            var age = today.getFullYear() - d.getFullYear()
            var m = today.getMonth() - d.getMonth()
            if (m < 0 || (m === 0 && today.getDate() < d.getDate())) age--
            return age < 0 ? '' : String(age)
        }

        function upServiceNames(appointment) {
            var services = appointment && appointment.services ? appointment.services : []
            var names = []
            for (var i = 0; i < services.length; i++) {
                var name = services[i] && services[i].service_name ? String(services[i].service_name) : ''
                if (name) names.push(name)
            }
            return names.join(', ')
        }

        function upIsoToday() {
            var d = new Date()
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
        }

        function upCategoryLabel(key) {
            var k = upText(key, '')
            if (k === 'allergy_food') return 'Food allergy'
            if (k === 'allergy_drug') return 'Drug allergy'
            if (k === 'condition') return 'Condition'
            if (k === 'history_present_illness') return 'Present illness'
            if (k === 'family_social_history') return 'Family / social'
            if (k === 'surgical_history') return 'Surgical'
            return k || '-'
        }

        // =====================================================================
        // BADGE HELPERS
        // =====================================================================
        var UP_BADGE_CLASS = {
            'Completed': 'bg-green-50 text-green-700 border-green-200',
            'Confirmed': 'bg-green-50 text-green-700 border-green-200',
            'Verified': 'bg-green-50 text-green-700 border-green-200',
            'Paid': 'bg-green-50 text-green-700 border-green-200',
            'Released': 'bg-green-50 text-green-700 border-green-200',
            'Activated': 'bg-green-50 text-green-700 border-green-200',
            'Archived': 'bg-slate-50 text-slate-600 border-slate-200',
            'Received': 'bg-sky-50 text-sky-700 border-sky-200',
            'Waiting': 'bg-sky-50 text-sky-700 border-sky-200',
            'In progress': 'bg-sky-50 text-sky-700 border-sky-200',
            'Processing': 'bg-sky-50 text-sky-700 border-sky-200',
            'Scheduled': 'bg-sky-50 text-sky-700 border-sky-200',
            'Called': 'bg-sky-50 text-sky-700 border-sky-200',
            'Pending': 'bg-amber-50 text-amber-700 border-amber-200',
            'For review': 'bg-amber-50 text-amber-700 border-amber-200',
            'Urgent': 'bg-amber-50 text-amber-700 border-amber-200',
            'No show': 'bg-amber-50 text-amber-700 border-amber-200',
            'Awaiting payment': 'bg-purple-50 text-purple-700 border-purple-200',
            'Queued': 'bg-amber-50 text-amber-700 border-amber-200',
            'Sample collected': 'bg-sky-50 text-sky-700 border-sky-200',
            'Draft': 'bg-slate-50 text-slate-600 border-slate-200',
            'Not activated': 'bg-amber-50 text-amber-700 border-amber-200',
            'Walk-in': 'bg-sky-50 text-sky-700 border-sky-200',
            'Cancelled': 'bg-red-50 text-red-700 border-red-200',
            'Failed': 'bg-red-50 text-red-700 border-red-200',
            'Refunded': 'bg-red-50 text-red-700 border-red-200',
            'Emergency': 'bg-red-50 text-red-700 border-red-200'
        }

        function upBadge(label) {
            var cls = UP_BADGE_CLASS[label] || 'bg-slate-50 text-slate-600 border-slate-200'
            return '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.68rem] font-semibold border whitespace-nowrap ' + cls + '">' + upEscape(label) + '</span>'
        }

        function upEscape(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
        }

        // =====================================================================
        // DOM REFS + STATE
        // =====================================================================
        var page = document.getElementById('userProfilePage')
        if (!page) return

        var tabBar = document.getElementById('upTabBar')
        var rolePanels = document.getElementById('upRolePanels')
        var profilePanel = page.querySelector('[data-up-panel="profile"]')
        var editButton = document.getElementById('userProfileEditBtn')
        var backButton = document.getElementById('userProfileBackBtn')
        var previewRoleWrap = document.getElementById('upPreviewRoleWrap')
        var heroStats = document.getElementById('upHeroStats')
        var exportButton = document.getElementById('upExportBtn')
        var photoPreview = document.getElementById('upPhotoPreview')
        var photoUpload = document.getElementById('upPhotoUpload')
        var photoDefaultHtml = photoPreview ? photoPreview.innerHTML : ''
        var heroAvatar = document.getElementById('upHeroAvatar')
        var heroAvatarDefaultHtml = heroAvatar ? heroAvatar.innerHTML : ''

        // Pagination is per role + tab, mirroring the other table views.
        var UP_ROWS_PER_PAGE = 10
        var UP_PAGE_WINDOW = 6
        // The dashboard header sits at z-30 and this page at z-[70]; the header
        // is lifted here while the page is open so its dropdowns stay usable.
        var UP_HEADER_Z = 80
        // A staff account with no sign-in for this many days reads as inactive.
        var UP_INACTIVE_DAYS = 30
        var upTableState = {}
        var upTabCache = {}
        var upBarangaysLoaded = false
        var upBarangayList = []
        var upBarangayById = {}
        var upBarangayPick = null
        var upBarangaySearch = ''
        var upBarangayOpen = false
        var upDesignationDeptsLoaded = false
        var upDesignationDepts = []
        var upDesignationPick = null
        var upDesignationSearch = ''
        var upDesignationOpen = false

        var upState = {
            role: 'doctor',
            tab: 'profile',
            editing: false,
            user: null,
            stats: [],
            verificationType: null,
            // True while the page stands in for the dashboard content instead
            // of covering it as an overlay.
            embedded: false,
            // Views that were on screen before the current one. Opening the
            // profile while a profile is already open pushes onto this stack,
            // so closing steps back one level instead of dropping everything.
            stack: [],
            // Audit-only view: opened from a log row that points at another
            // account, so the reader gets that account's audit trail and
            // nothing else of it.
            activityOnly: false
        }

        // =====================================================================
        // TAB LOADERS (one per DB-backed tab)
        // Every loader resolves to { rows: [{ c: [cells], ctx: {} }], total }
        // =====================================================================
        function upRow(cells, ctx) { return { c: cells, ctx: ctx || {} } }

        // The receptionist's own intake - the appointments they booked, not the
        // whole clinic's list.
        function loadCreatedAppointments(user) {
            return upCollect('/appointments?per_page=100&created_by=' + encodeURIComponent(user.user_id)).then(function (res) {
                var rows = res.rows.map(function (a) {
                    var patient = a.patient || null
                    var doctor = a.doctor || null
                    return upRow([
                        upDateTime(a.appointment_datetime),
                        upPatientCell(patient),
                        doctor && doctor.user_id != null
                            ? { l: { label: upName(doctor, 'Doctor'), role: 'doctor', user: doctor } }
                            : upName(doctor, 'Doctor'),
                        upServiceNames(a),
                        a.appointment_type === 'walk_in' ? 'Walk-in' : 'Scheduled',
                        { b: upTitle(a.status) }
                    ], {
                        patientId: patient ? patient.user_id : null,
                        patientName: upName(patient, ''),
                        transactionId: upTxId(a)
                    })
                })
                return { rows: rows, total: res.total }
            })
        }

        // Vitals this staff member recorded. The vitals table has no recorder
        // column, so the backend resolves the actor from its own audit log.
        function loadRecordedVitals(user) {
            return upCollect('/vitals-recorded?per_page=100&user_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var rows = res.rows.map(function (v) {
                    var patient = v.patient || null
                    return upRow([
                        upDateTime(v.recorded_at),
                        upPatientCell(patient),
                        upNum(v.height_cm, 1),
                        upNum(v.weight_kg, 1),
                        upText(v.blood_pressure, ''),
                        upNum(v.temperature, 1),
                        v.pulse_rate === null || v.pulse_rate === undefined || v.pulse_rate === '' ? '' : String(v.pulse_rate)
                    ], { patientId: patient ? patient.user_id : null, patientName: upName(patient, '') })
                })
                return { rows: rows, total: res.total }
            })
        }

        // Who handled the transaction at the counter. Clickable by default: the
        // name opens that staff member's profile. The receptionist's own
        // Transactions tab passes `false`, since every row there is that same
        // receptionist's own work and linking to yourself is noise.
        function upProcessedByCell(t, clickable) {
            var staff = t ? (t.processed_by_user || t.processedByUser || null) : null
            if (!staff || staff.user_id == null) return ''
            var label = upName(staff, '')
            if (clickable === false) return label
            return { l: { label: label, role: staff.role || 'receptionist', user: staff } }
        }

        // Transaction rows are shared by the patient and receptionist tabs: the
        // patient's own profile does not need a Patient column (it is always
        // them), while the receptionist's roster does. The cell order is
        // date / [patient] / reference / service / amount / status / processed by
        // and each tab declares matching columns.
        function upTransactionCells(t, withPatient, clickableProcessedBy) {
            var appt = t.appointment || null
            var patient = appt && appt.patient ? appt.patient : null
            var cells = [upDateTime(t.transaction_datetime || t.visit_datetime)]
            if (withPatient) cells.push(upPatientCell(patient))
            cells.push(upText(t.reference_number, '-'))
            cells.push(upServiceNames(appt))
            cells.push(upMoney(t.amount))
            cells.push({ b: upTitle(t.payment_status) })
            cells.push(upProcessedByCell(t, clickableProcessedBy))

            return upRow(cells, {
                patientId: patient ? patient.user_id : null,
                patientName: upName(patient, ''),
                transactionId: t.transaction_id != null ? t.transaction_id : null
            })
        }

        // The patient profile lists the patient's own transactions; the
        // receptionist profile lists the ones that receptionist processed.
        function loadTransactions(user) {
            var path = '/transactions?per_page=100'
            if (user) path += '&patient_id=' + encodeURIComponent(user.user_id)
            return upCollect(path).then(function (res) {
                return {
                    rows: res.rows.map(function (t) { return upTransactionCells(t, false) }),
                    total: res.total
                }
            })
        }

        function loadProcessedTransactions(user) {
            if (!user) return Promise.resolve({ rows: [], total: 0 })
            return upCollect('/transactions?per_page=100&processed_by=' + encodeURIComponent(user.user_id)).then(function (res) {
                return {
                    // The viewer IS the processor here, so the name is shown as
                    // plain text rather than a link back to this same profile.
                    rows: res.rows.map(function (t) { return upTransactionCells(t, true, false) }),
                    total: res.total
                }
            })
        }

        function loadDoctorPatients(user) {
            return upCollect('/visits?per_page=100&doctor_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var order = []
                var map = {}
                res.rows.forEach(function (visit) {
                    var appt = visit.appointment || null
                    var patient = appt && appt.patient ? appt.patient : null
                    if (!patient) return
                    var id = String(patient.user_id)
                    if (!map[id]) {
                        map[id] = {
                            patient: patient,
                            name: upName(patient),
                            barangay: upText(patient.barangay_name, ''),
                            visits: 0,
                            last: visit.visit_datetime || visit.transaction_datetime || ''
                        }
                        order.push(id)
                    }
                    map[id].visits++
                    var stamp = visit.visit_datetime || visit.transaction_datetime || ''
                    if (stamp && stamp > map[id].last) map[id].last = stamp
                })
                var rows = order.map(function (id) {
                    var item = map[id]
                    return upRow([
                        upPatientCell(item.patient),
                        item.barangay,
                        String(item.visits),
                        upDateTime(item.last)
                    ], { patientId: Number(id), patientName: item.name })
                })
                return { rows: rows, total: rows.length }
            })
        }

        function loadDoctorAppointments(user) {
            return upCollect('/appointments?per_page=100&doctor_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var rows = res.rows.map(function (a) {
                    var patient = a.patient || null
                    return upRow([
                        upDateTime(a.appointment_datetime),
                        upPatientCell(patient),
                        upServiceNames(a),
                        a.appointment_type === 'walk_in' ? 'Walk-in' : 'Scheduled',
                        { b: upTitle(a.status) }
                    ], {
                        patientId: patient ? patient.user_id : null,
                        patientName: upName(patient, ''),
                        transactionId: upTxId(a)
                    })
                })
                return { rows: rows, total: res.total }
            })
        }

        // Referrals this doctor issued to another facility. The register is read
        // on a doctor's profile by admins and reception staff, so there is no
        // create action here - only the slip.
        function loadDoctorReferrals(user) {
            return upCollect('/referrals?per_page=100&doctor_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var rows = res.rows.map(function (ref) {
                    var patient = ref.patient || null
                    var reason = upText(ref.transfer_reason, '')
                    return upRow([
                        upDateTime(ref.created_at),
                        upPatientCell(patient),
                        upText(ref.destination_hospital, ''),
                        upText(ref.destination_department, ''),
                        { b: upUrgencyLabel(ref.urgency_level) },
                        reason.length > 80 ? reason.slice(0, 80) + '...' : reason
                    ], { referralId: ref.referral_id })
                })
                return { rows: rows, total: res.total }
            })
        }

        function upUrgencyLabel(level) {
            var key = String(level || '').toLowerCase()
            if (key === 'routine') return 'Routine'
            if (key === 'urgent') return 'Urgent'
            if (key === 'stat') return 'Stat / Emergency'
            return upTitle(level)
        }

        function upReferralRowActions(ctx) {
            if (!ctx || ctx.referralId == null || ctx.referralId === '') return []
            return [{ label: 'See Referral', tone: 'purple' }]
        }

        function upDoctorCell(doctor) {
            if (!doctor || doctor.user_id == null) return upName(doctor, 'Doctor')
            return { l: { label: upName(doctor, 'Doctor'), role: 'doctor', user: doctor } }
        }

        // Referrals filed for this patient. Reading them is a clinical job, so
        // the tab is offered to doctors, admins and reception staff; only the
        // referring physician gets to file a new one.
        function loadPatientReferrals(user) {
            return upCollect('/referrals?per_page=100&patient_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var rows = res.rows.map(function (ref) {
                    var reason = upText(ref.transfer_reason, '')
                    return upRow([
                        upDateTime(ref.created_at),
                        upText(ref.destination_hospital, ''),
                        upText(ref.destination_department, ''),
                        { b: upUrgencyLabel(ref.urgency_level) },
                        upDoctorCell(ref.doctor),
                        reason.length > 80 ? reason.slice(0, 80) + '...' : reason
                    ], { referralId: ref.referral_id })
                })
                return { rows: rows, total: res.total }
            })
        }

        // A doctor can hold more than one page of slots, so every page is pulled
        // in - a single page would silently drop whole days off the timetable.
        function loadDoctorSchedule(user) {
            var byDay = { mon: [], tue: [], wed: [], thu: [], fri: [], sat: [], sun: [] }
            var total = 0

            // Every base slot is kept - including the ones flipped unavailable -
            // so the summary can show the full clinic hours with a status label
            // instead of silently dropping the unavailable rows.
            function absorb(rows) {
                rows.forEach(function (row) {
                    var day = upText(row.day_of_week, '').toLowerCase()
                    if (!byDay[day]) return
                    var start = upTimeOnly(row.start_time)
                    var end = upTimeOnly(row.end_time)
                    byDay[day].push({ label: start + ' - ' + end, available: row.is_available !== false })
                })
            }

            function collected() {
                var labels = [['mon', 'Monday'], ['tue', 'Tuesday'], ['wed', 'Wednesday'], ['thu', 'Thursday'], ['fri', 'Friday'], ['sat', 'Saturday'], ['sun', 'Sunday']]
                var days = labels.map(function (pair) {
                    return { day: pair[1], slots: byDay[pair[0]] }
                })
                return { days: days, total: total }
            }

            function fetchPage(page) {
                return upRequest('/doctor-schedules?per_page=200&doctor_id=' + encodeURIComponent(user.user_id) + '&page=' + page, { method: 'GET' })
                    .then(function (res) {
                        if (!res.ok || !res.data) throw new Error(upApiMessage(res, 'Failed to load the schedule.'))
                        var rows = Array.isArray(res.data.data) ? res.data.data : []
                        total += rows.length
                        absorb(rows)
                        var lastPage = parseInt(res.data.last_page ? res.data.last_page : 1, 10)
                        if (isNaN(lastPage) || lastPage < 1) lastPage = 1
                        if (page < lastPage) return fetchPage(page + 1)
                        return collected()
                    })
            }

            return fetchPage(1)
        }

        // Everything the lab-request / lab-result viewers and links need. Kept
        // as a small object because it travels in the row context, not the whole
        // request.
        function upLabCtx(lr, result) {
            var appSvc = lr.appointment_service || lr.appointmentService || null
            var appt = appSvc && appSvc.appointment ? appSvc.appointment : null
            var svc = appSvc && appSvc.service ? appSvc.service : null
            var patient = appt && appt.patient ? appt.patient : null
            var performedBy = result ? (result.performed_by || result.performedBy || null) : null

            return {
                requestId: lr.lab_request_id != null ? lr.lab_request_id : null,
                patientId: patient && patient.user_id != null ? patient.user_id : null,
                patientName: upName(patient, ''),
                lab: {
                    requestCode: lr.lab_request_id ? ('LAB-' + String(lr.lab_request_id).padStart(5, '0')) : '',
                    status: lr.status || '',
                    requestedAt: lr.requested_at || '',
                    remarks: lr.remarks || '',
                    service: upText(svc && svc.service_name, 'Laboratory'),
                    department: upText(svc && svc.service_dept, ''),
                    price: svc && svc.price != null ? svc.price : null,
                    physician: upName(appt && appt.doctor ? appt.doctor : null, ''),
                    patientName: upName(patient, ''),
                    result: result ? {
                        status: result.status || '',
                        findings: result.findings || '',
                        result: result.result || '',
                        notes: result.notes || '',
                        staffRemarks: result.staff_remarks || '',
                        completedAt: result.completed_at || '',
                        releasedAt: result.released_at || '',
                        performedBy: upName(performedBy, '')
                    } : null
                }
            }
        }

        // The patient name opens that patient's profile.
        function upPatientCell(patient) {
            if (!patient || patient.user_id == null) return upName(patient)
            return { l: { label: upName(patient), role: 'patient', user: patient } }
        }

        function loadLabRequests() {
            return upCollectUrl(labRequestsUrl + '?per_page=100').then(function (res) {
                var rows = res.rows.map(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var appt = appSvc && appSvc.appointment ? appSvc.appointment : null
                    var patient = appt && appt.patient ? appt.patient : null
                    var svc = appSvc && appSvc.service ? appSvc.service : null
                    return upRow([
                        upText(lr.lab_request_id ? ('LAB-' + String(lr.lab_request_id).padStart(5, '0')) : '', ''),
                        upPatientCell(patient),
                        upText(svc && svc.service_name, 'Laboratory'),
                        upDateTime(lr.requested_at),
                        { b: upTitle(lr.status) }
                    ], upLabCtx(lr, null))
                })
                return { rows: rows, total: res.total }
            })
        }

        function loadLabResults() {
            return upCollectUrl(labRequestsUrl + '?per_page=100').then(function (res) {
                var rows = []
                res.rows.forEach(function (lr) {
                    var result = lr.lab_result || lr.labResult || null
                    if (!result) return
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var appt = appSvc && appSvc.appointment ? appSvc.appointment : null
                    var patient = appt && appt.patient ? appt.patient : null
                    var svc = appSvc && appSvc.service ? appSvc.service : null
                    rows.push(upRow([
                        upDateTime(result.released_at || result.completed_at || lr.requested_at),
                        upPatientCell(patient),
                        upText(svc && svc.service_name, 'Laboratory'),
                        upText(result.findings, ''),
                        { b: upTitle(result.status) }
                    ], upLabCtx(lr, result)))
                })
                return { rows: rows, total: rows.length }
            })
        }

        // Stock movements recorded BY the laboratory personnel being viewed. The
        // list endpoint filters on user_id, so this stays a single request.
        function loadInventoryTransactions(user) {
            if (!user) return Promise.resolve({ rows: [], total: 0 })

            return upGetUrl(labInventoryTxUrl + '?per_page=100&user_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var payload = (res && res.ok && res.data) ? res.data : null
                var page = payload && payload.transactions ? payload.transactions : null
                var list = (page && Array.isArray(page.data)) ? page.data : []

                var rows = list.map(function (t) {
                    var ctx = upInvTxCtx(t)
                    var diff = ctx.newQuantity - ctx.previousQuantity
                    var sign = diff > 0 ? '+' : (diff < 0 ? '\u2212' : '')

                    return upRow([
                        upDateTime(ctx.recordedAt),
                        ctx.itemName,
                        upTitle(ctx.type.replace(/_/g, ' ')),
                        sign + Math.abs(ctx.quantity) + (ctx.unit ? ' ' + ctx.unit : ''),
                        ctx.previousQuantity + ' \u2192 ' + ctx.newQuantity,
                        ctx.reason
                    ], ctx)
                })

                return { rows: rows, total: rows.length }
            })
        }

        // The row context travels inside the action button's data attribute, so
        // it carries just what the details and override modals need.
        function upInvTxCtx(t) {
            var item = t && t.item ? t.item : null

            return {
                id: t.inventory_transaction_id,
                itemName: item && item.item_name ? item.item_name : 'Deleted item',
                unit: item && item.unit ? item.unit : '',
                type: String(t.type || ''),
                quantity: Number(t.quantity) || 0,
                previousQuantity: Number(t.previous_quantity) || 0,
                newQuantity: Number(t.new_quantity) || 0,
                reason: t.reason || '',
                reference: t.reference_number || '',
                recordedAt: t.created_at || '',
                recordedBy: upName(t.user, ''),
                overriddenAt: t.overridden_at || '',
                overriddenBy: t.overridden_at ? upName(t.overrider, 'Administrator') : '',
                overrideNotes: t.override_notes || '',
                originalQuantity: t.original_quantity,
                originalPreviousQuantity: t.original_previous_quantity,
                originalNewQuantity: t.original_new_quantity
            }
        }

        function upInvTxRowActions(ctx) {
            var actions = [{ label: 'See details', tone: 'grey', action: 'Inventory details' }]

            // Correcting a recorded movement is an administrative override.
            if (upSignedInRole() === 'admin') {
                actions.push({ label: 'Override', tone: 'amber', action: 'Override inventory' })
            }

            return actions
        }

        function loadMedicalBackground(user) {
            return upCollect('/medical-backgrounds?per_page=100&patient_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var rows = res.rows.map(function (row) {
                    return upRow([
                        upCategoryLabel(row.category),
                        upText(row.name, ''),
                        upDateOnly(row.diagnosis_date),
                        upDateOnly(row.procedure_date),
                        upText(row.notes, '')
                    ], { record: row })
                })
                return { rows: rows, total: res.total }
            })
        }

        function loadVisits(user) {
            var path = '/visits?per_page=100'
            if (user) path += '&patient_id=' + encodeURIComponent(user.user_id)
            return upCollect(path).then(function (res) {
                var rows = res.rows.map(function (visit) {
                    var appt = visit.appointment || null
                    var doctor = appt && appt.doctor ? appt.doctor : null
                    var patient = appt && appt.patient ? appt.patient : null
                    var services = (appt && appt.services) ? appt.services : []
                    // One receipt button per prescription this visit produced;
                    // the summary is what the details viewer lists.
                    var prescriptions = (visit.prescriptions || []).map(function (rx) {
                        var items = (rx.items || []).map(function (item) {
                            var med = item.medicine || {}
                            var name = item.medicine_name || med.brand_name || med.generic_name || ''
                            return name + (item.dosage ? ' (' + item.dosage + ')' : '')
                        }).filter(function (text) { return !!text })
                        return {
                            id: rx.prescription_id != null ? rx.prescription_id : null,
                            summary: items.join(', ') || rx.notes || 'Prescription'
                        }
                    })
                    return upRow([
                        { l: { label: upName(doctor, 'Doctor'), role: 'doctor', user: doctor } },
                        upDateTime(visit.visit_datetime || visit.transaction_datetime),
                        upMoney(visit.amount),
                        { b: upTitle(appt && appt.status) }
                    ], {
                        patientId: patient ? patient.user_id : null,
                        patientName: upName(patient, ''),
                        // GET /api/visits serves Transaction rows, so the visit
                        // IS the transaction the consultation summary prints.
                        transactionId: visit.transaction_id != null ? visit.transaction_id : upTxId(appt),
                        visit: {
                            dateTime: visit.visit_datetime || visit.transaction_datetime || '',
                            doctor: upName(doctor, 'Doctor'),
                            services: services.map(function (s) {
                                var line = upText(s && s.service_name, 'Service')
                                if (s && s.description) line += ' - ' + String(s.description)
                                if (s && s.price != null) line += ' : ' + upMoney(s.price)
                                return line
                            }),
                            labServices: services.filter(function (s) {
                                return String(s && s.service_category || '').toLowerCase() === 'laboratory'
                            }).map(function (s) { return upText(s && s.service_name, 'Laboratory') }),
                            amount: visit.amount,
                            paymentStatus: visit.payment_status || '',
                            apptStatus: (appt && appt.status) || '',
                            apptType: (appt && appt.appointment_type) || '',
                            diagnosis: visit.diagnosis || '',
                            treatment: visit.treatment_notes || '',
                            prescriptions: prescriptions.map(function (p) { return p.summary })
                        },
                        prescriptions: prescriptions
                    })
                })
                return { rows: rows, total: res.total }
            })
        }

        function loadVitals(user) {
            var path = '/vitals?per_page=15'
            if (user) path += '&patient_id=' + encodeURIComponent(user.user_id)
            return upCollect(path).then(function (res) {
                var rows = res.rows.map(function (vital) {
                    return upRow([
                        upDateTime(vital.recorded_at || vital.appointment_datetime),
                        upNum(vital.height_cm, 1),
                        upNum(vital.weight_kg, 1),
                        upText(vital.blood_pressure, ''),
                        upNum(vital.temperature, 1),
                        vital.pulse_rate === null || vital.pulse_rate === undefined || vital.pulse_rate === '' ? '' : String(vital.pulse_rate)
                    ], {})
                })
                return { rows: rows, total: res.total }
            })
        }

        function loadDependents(user) {
            return upCollect('/users/' + encodeURIComponent(user.user_id) + '/dependents').then(function (res) {
                var rows = res.rows.map(function (dep) {
                    return upRow([
                        { l: { label: upName(dep), role: dep.role || 'patient', user: dep } },
                        upTitle(dep.relationship),
                        upDateOnly(dep.birthdate),
                        upAge(dep.birthdate),
                        upText(dep.sex, '')
                    ], { patientId: dep.user_id, patientName: upName(dep), linkedUserId: dep.user_id })
                })
                return { rows: rows, total: res.total }
            })
        }

        // A dependent patient has no dependents of their own, so the same tab
        // lists the guardian/parent account the patient is attached to instead.
        function loadDependentsOrGuardian(user) {
            if (user && user.is_dependent) return loadGuardian(user)
            return loadDependents(user)
        }

        function loadGuardian(user) {
            if (!user || !user.parent_user_id) return Promise.resolve({ rows: [], total: 0 })
            return upGet('/users/' + encodeURIComponent(user.parent_user_id)).then(function (res) {
                var parent = res.ok && res.data ? res.data : null
                if (parent && parent.data) parent = parent.data
                if (!parent || parent.user_id == null) return { rows: [], total: 0 }
                return {
                    rows: [upRow([
                        { l: { label: upName(parent), role: parent.role || 'patient', user: parent } },
                        'Guardian',
                        upDateOnly(parent.birthdate),
                        upAge(parent.birthdate),
                        upText(parent.sex, '')
                    ], { patientId: parent.user_id, patientName: upName(parent), linkedUserId: user.user_id })],
                    total: 1
                }
            }).catch(function () { return { rows: [], total: 0 } })
        }

        // Dependents and guardians are linked by staff only (the same split as
        // creating a dependent), so patients see the list without actions.
        function upDependentRowActions(ctx) {
            var role = upSignedInRole()
            if (['admin', 'receptionist', 'triage_staff'].indexOf(role) === -1) return []
            if (!ctx || ctx.linkedUserId == null) return []
            return [{ label: 'Unlink', action: 'Unlink account', payload: String(ctx.linkedUserId), tone: 'rose' }]
        }

        function loadPatientLab(user) {
            return upCollectUrl(labRequestsUrl + '?per_page=100&patient_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var departments = {}
                res.rows.forEach(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var svc = appSvc && appSvc.service ? appSvc.service : null
                    var dept = upText(svc && svc.service_dept, '')
                    if (dept) departments[dept] = true
                })
                var rows = res.rows.map(function (lr) {
                    var appSvc = lr.appointment_service || lr.appointmentService || null
                    var svc = appSvc && appSvc.service ? appSvc.service : null
                    var result = lr.lab_result || lr.labResult || null
                    var performedBy = result ? (result.performed_by || result.performedBy || null) : null
                    return upRow([
                        upText(svc && svc.service_name, 'Laboratory'),
                        upText(svc && svc.service_dept, ''),
                        upDateTime(lr.requested_at),
                        performedBy && performedBy.user_id != null
                            ? { l: { label: upName(performedBy, ''), role: performedBy.role || 'laboratory_personnel', user: performedBy } }
                            : '',
                        { b: upTitle(lr.status) }
                    ], { requestId: lr.lab_request_id })
                })
                return { rows: rows, total: res.total, options: Object.keys(departments).sort() }
            })
        }

        // Admin-only audit trail for the account being viewed: the actions that
        // account ITSELF performed (auth logins, records it created/updated),
        // not the entries other users created against it.
        function loadActivityLogs(user) {
            if (!user) return Promise.resolve({ rows: [], total: 0 })
            return upCollect('/activity-logs?per_page=100&user_id=' + encodeURIComponent(user.user_id)).then(function (res) {
                var rows = res.rows.map(function (log) {
                    var actor = log && log.actor ? log.actor : null
                    var actorName = upName(actor, 'System')
                    if (actor && actor.role) actorName += ' (' + String(actor.role).replace(/_/g, ' ') + ')'
                    var actionLabel = log && log.action ? upTitle(String(log.action).replace(/_/g, ' ')) : ''
                    return upRow([
                        upText(log && log.created_at, ''),
                        actorName,
                        actionLabel
                    ], {})
                })
                return { rows: rows, total: res.total }
            })
        }

        // =====================================================================
        // ROLE META - one user per role, tabs limited to what the DB backs
        // =====================================================================
        var UP_ROLE_META = {
            doctor: {
                label: 'Doctor',
                badgeClass: 'bg-green-50 text-green-700 border-green-200',
                tabs: [
                    { key: 'patients', label: 'Patients handled', columns: ['Patient', 'Barangay', 'Visits', 'Last seen'], dateCol: 3, load: loadDoctorPatients },
                    { key: 'appointments', label: 'Appointment history', columns: ['Date', 'Patient', 'Service', 'Type', 'Status'], dateCol: 0, load: loadDoctorAppointments, rowActions: upApptRowActions },
                    // Referrals this physician issued to another facility. Admins,
                    // reception and lab staff oversee the register; the physician
                    // himself only reads his own (see selfOnlyRoles).
                    { key: 'referrals', label: 'Referral history', columns: ['Referral date', 'Patient', 'Referred to', 'Department', 'Urgency', 'Reason'], dateCol: 0, visibleTo: ['admin', 'receptionist', 'doctor', 'laboratory', 'laboratory_personnel'], selfOnlyRoles: ['doctor'], load: loadDoctorReferrals, rowActions: upReferralRowActions },
                    { key: 'schedule', label: 'Manage schedule', type: 'schedule', load: loadDoctorSchedule }
                ]
            },
            receptionist: {
                label: 'Receptionist',
                badgeClass: 'bg-sky-50 text-sky-700 border-sky-200',
                tabs: [
                    // The counter's own roster: what THIS receptionist handled,
                    // with the patient and the handler both linked.
                    { key: 'transactions', label: 'Transactions', columns: ['Date', 'Patient', 'Reference', 'Service', 'Amount', 'Status', 'Processed by'], dateCol: 0, load: loadProcessedTransactions, rowActions: upTxnRowActions },
                    { key: 'created', label: 'Appointments created', columns: ['Date', 'Patient', 'Doctor', 'Service', 'Type', 'Status'], dateCol: 0, load: loadCreatedAppointments, rowActions: upApptRowActions }
                ]
            },
            laboratory_personnel: {
                label: 'Lab Personnel',
                badgeClass: 'bg-violet-50 text-violet-700 border-violet-200',
                tabs: [
                    { key: 'requests', label: 'Lab requests', columns: ['Request ID', 'Patient', 'Test', 'Requested', 'Status'], dateCol: 3, load: loadLabRequests, rowActions: upLabRequestRowActions },
                    { key: 'results', label: 'Results released', columns: ['Date', 'Patient', 'Test', 'Findings', 'Status'], dateCol: 0, load: loadLabResults, rowActions: upLabReleasedRowActions },
                    // Stock movements this account recorded. Auditing them is an
                    // administrative job, so the tab is offered to admins and to
                    // fellow laboratory personnel only.
                    { key: 'inventory', label: 'Inventory Transactions', columns: ['When', 'Item', 'Type', 'Quantity', 'Stock', 'Reason'], dateCol: 0, visibleTo: ['admin', 'laboratory_personnel'], load: loadInventoryTransactions, rowActions: upInvTxRowActions }
                ]
            },
            triage_staff: {
                label: 'Triage Staff',
                badgeClass: 'bg-teal-50 text-teal-700 border-teal-200',
                tabs: [
                    { key: 'vitals', label: 'Vitals registered', columns: ['Recorded', 'Patient', 'Height (cm)', 'Weight (kg)', 'BP', 'Temp', 'Pulse'], dateCol: 0, load: loadRecordedVitals }
                ]
            },
            patient: {
                label: 'Patient',
                badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                tabs: [
                    // The submitted patient-type verification and the uploaded
                    // ID itself. Reviewing it is a staff job, so patients never
                    // see this tab even though the profile is theirs.
                    { key: 'verification', label: 'Verification', type: 'verification', visibleTo: ['admin', 'receptionist', 'doctor', 'triage_staff'], load: loadPatientVerification },
                    { key: 'transactions', label: 'Transaction history', columns: ['Date', 'Reference', 'Service', 'Amount', 'Status', 'Processed by'], dateCol: 0, load: loadTransactions, rowActions: upTxnRowActions },
                    { key: 'background', label: 'Medical background', columns: ['Category', 'Name', 'Diagnosis date', 'Procedure date', 'Notes'], dateCol: 2, action: 'Add entry', rowAction: 'Edit', load: loadMedicalBackground },
                    { key: 'visits', label: 'Visit history', columns: ['Doctor', 'Visit date', 'Fees', 'Status'], dateCol: 1, load: loadVisits, rowActions: upVisitRowActions },
                    { key: 'vitals', label: 'Vitals history', columns: ['Recorded', 'Height (cm)', 'Weight (kg)', 'BP', 'Temp', 'Pulse'], dateCol: 0, action: 'Add Vitals', load: loadVitals },
                    { key: 'dependents', label: 'Dependents', columns: ['Name', 'Relation', 'Birthdate', 'Age', 'Sex'], dateRange: false, action: 'Link account', actionRoles: ['admin', 'receptionist', 'triage_staff'], rowActions: upDependentRowActions, load: loadDependentsOrGuardian },
                    { key: 'lab', label: 'Laboratory history', columns: ['Service', 'Department', 'Requested', 'Performed by', 'Status'], dateCol: 2, load: loadPatientLab, rowActions: upLabRowActions },
                    // Referrals issued for this patient. Reading the register is a
                    // clinical/oversight job, so the tab is staff-facing only; the
                    // referring physician can file a new one from here.
                    { key: 'referrals', label: 'Referral history', columns: ['Referral date', 'Referred to', 'Department', 'Urgency', 'Referring doctor', 'Reason'], dateCol: 0, visibleTo: ['admin', 'doctor', 'receptionist'], action: 'Create Referral', actionRoles: ['doctor'], load: loadPatientReferrals, rowActions: upReferralRowActions }
                ]
            },
            // An administrator is neither a clinician nor a patient, so the
            // account has no role-specific history of its own - only the audit
            // trail appended below. Without this entry upSetRole() fell back to
            // `doctor`, and an admin account rendered as a physician.
            admin: {
                label: 'Admin',
                badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
                tabs: []
            }
        }

        // Activity Logs is an audit view: it is offered on your OWN profile for
        // every role, and on anyone's profile for an admin. Appended here
        // instead of being repeated in each role block above.
        Object.keys(UP_ROLE_META).forEach(function (roleKey) {
            UP_ROLE_META[roleKey].tabs.push({
                key: 'activity',
                label: 'Activity Logs',
                columns: ['When', 'User', 'Action'],
                dateCol: 0,
                selfOrAdmin: true,
                load: loadActivityLogs
            })
        })

        // ── Date helpers (drive the history range filters) ──
        function upParseDate(value) {
            if (!value) return ''
            var raw = String(value).split(' - ')[0].trim()
            var iso = raw.match(/^(\d{4})-(\d{2})-(\d{2})/)
            if (iso) return iso[1] + '-' + iso[2] + '-' + iso[3]
            var parsed = new Date(raw)
            if (isNaN(parsed.getTime())) return ''
            var month = parsed.getMonth() + 1
            var day = parsed.getDate()
            return parsed.getFullYear() + '-' + (month < 10 ? '0' : '') + month + '-' + (day < 10 ? '0' : '') + day
        }

        function upCellText(cell) {
            if (cell && typeof cell === 'object' && cell.b) return String(cell.b)
            if (cell && typeof cell === 'object' && cell.l) return String(cell.l.label == null ? '' : cell.l.label)
            return String(cell == null ? '' : cell)
        }

        // Range + select filters are applied before pagination.
        function upFilterRows(tab, state) {
            var rows = tab.rows || []
            var hasRange = tab.dateRange !== false && (state.from || state.to)
            var hasSelect = !!(tab.filter && state.filter)
            if (!hasRange && !hasSelect) return rows
            var dateCol = tab.dateCol == null ? 0 : tab.dateCol
            var filterCol = tab.filter ? tab.filter.col : -1
            return rows.filter(function (row) {
                var cells = row.c || []
                if (hasRange) {
                    var iso = upParseDate(cells[dateCol])
                    if (iso) {
                        if (state.from && iso < state.from) return false
                        if (state.to && iso > state.to) return false
                    }
                }
                if (hasSelect && upCellText(cells[filterCol]) !== state.filter) return false
                return true
            })
        }

        // Row-action button colours: grey is the neutral record read, amber the
        // money/print override, purple the clinical documents.
        var UP_ACTION_TONES = {
            grey: 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
            amber: 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100',
            purple: 'border-purple-200 bg-purple-50 text-purple-700 hover:bg-purple-100',
            rose: 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100'
        }

        // Overflow-menu item colours (the 3-dot "more actions" panel) - same
        // tones as the inline buttons, flattened to a text/hover pair.
        var UP_MENU_TONES = {
            grey: 'text-slate-700 hover:bg-slate-50',
            amber: 'text-amber-800 hover:bg-amber-50',
            purple: 'text-purple-700 hover:bg-purple-50',
            rose: 'text-rose-700 hover:bg-rose-50'
        }

        // An appointment carries its linked transaction, and the receipt
        // endpoints are keyed on the transaction id.
        function upTxId(appointment) {
            var tx = appointment && appointment.transaction ? appointment.transaction : null
            if (!tx) return null
            return tx.transaction_id != null ? tx.transaction_id : (tx.id != null ? tx.id : null)
        }

        // Transactions get a per-row action list instead of one action: the
        // details viewer is open to every role, the receipt to admin +
        // receptionist, and the override to admin only (same split as the
        // reports & analytics transaction table).
        function upTxnRowActions(ctx) {
            if (!ctx || ctx.transactionId == null || ctx.transactionId === '') return []
            var signedIn = upSignedInRole()
            var actions = [{ label: 'See details', tone: 'grey' }]
            if (signedIn === 'admin' || signedIn === 'receptionist') actions.push({ label: 'Print receipt', tone: 'grey' })
            if (signedIn === 'admin') actions.push({ label: 'Override', tone: 'amber' })
            return actions
        }

        // Visit history: the details viewer is open to every role that may read
        // a patient record; the prescription receipt and the consultation
        // summary are the privileged ones and stay with doctors and admins - the
        // same split the patient-records modal uses.
        function upVisitRowActions(ctx) {
            if (!ctx) return []
            var actions = [{ label: 'Details', tone: 'grey' }]
            var signedIn = upSignedInRole()
            if (signedIn !== 'admin' && signedIn !== 'doctor') return actions
            var rx = ctx.prescriptions || []
            for (var i = 0; i < rx.length; i++) {
                if (!rx[i] || rx[i].id == null) continue
                actions.push({
                    label: rx.length > 1 ? ('Prescription Receipt ' + (i + 1)) : 'Prescription Receipt',
                    action: 'Prescription Receipt',
                    payload: rx[i].id,
                    tone: 'amber'
                })
            }
            if (ctx.transactionId != null && ctx.transactionId !== '') {
                actions.push({ label: 'Consultation Summary', action: 'Generate Consultation Summary', tone: 'purple' })
            }
            return actions
        }

        // Laboratory history: seeing the released result is a record read, but
        // receptionists do not open laboratory results, so the printed result is
        // withheld from them.
        function upLabRowActions(ctx) {
            if (!ctx || ctx.requestId == null || ctx.requestId === '') return []
            if (upSignedInRole() === 'receptionist') return []
            return [{ label: 'See result', tone: 'purple' }]
        }

        // Lab requests: the details viewer is a record read; overriding the
        // request's lifecycle status is an admin correction, so it follows the
        // same gate as the transaction override.
        function upLabRequestRowActions(ctx) {
            if (!ctx || ctx.requestId == null || ctx.requestId === '') return []
            var actions = [{ label: 'See details', action: 'See lab details', tone: 'grey' }]
            if (upSignedInRole() === 'admin') actions.push({ label: 'Override status', tone: 'amber' })
            return actions
        }

        // Released results: details plus the printed result, which stays hidden
        // from receptionists (see upLabRowActions).
        function upLabReleasedRowActions(ctx) {
            if (!ctx || ctx.requestId == null || ctx.requestId === '') return []
            var actions = [{ label: 'See details', action: 'See lab details', tone: 'grey' }]
            if (upSignedInRole() !== 'receptionist') actions.push({ label: 'See result', tone: 'purple' })
            return actions
        }

        // The consultation summary is the doctor/admin counterpart of the
        // payment receipt, so it follows the same gate.
        function upApptRowActions(ctx) {
            if (!ctx || ctx.transactionId == null || ctx.transactionId === '') return []
            var signedIn = upSignedInRole()
            if (signedIn !== 'admin' && signedIn !== 'doctor') return []
            return [{ label: 'Generate Consultation Summary', tone: 'purple' }]
        }

        // ── Real table markup (same convention as the other dashboard tables) ──
        // The tab cache and the per-table filter/page state are both scoped to
        // the ACCOUNT on screen. Keying them on role + tab alone made one
        // patient's rows - or its empty result - show up for the next patient.
        function upTabScopeKey(tab, roleKey) {
            var role = roleKey || upState.role
            var id = (upState.user && upState.user.user_id != null) ? String(upState.user.user_id) : 'none'
            return role + ':' + id + ':' + tab.key
        }

        function upTableMarkup(tab, roleKey, loading) {
            var stateKey = upTabScopeKey(tab, roleKey)
            var state = upTableState[stateKey] || { page: 1, from: '', to: '', filter: '' }
            if (state.from == null) state.from = ''
            if (state.to == null) state.to = ''
            if (state.filter == null) state.filter = ''
            upTableState[stateKey] = state

            var allRows = tab.rows || []
            var rows = upFilterRows(tab, state)
            var total = rows.length
            var tabLabel = upTabLabel(tab)
            var totalPages = Math.max(1, Math.ceil(total / UP_ROWS_PER_PAGE))
            if (state.page > totalPages) state.page = totalPages
            var currentPage = state.page

            var slice = rows.slice((currentPage - 1) * UP_ROWS_PER_PAGE, (currentPage - 1) * UP_ROWS_PER_PAGE + UP_ROWS_PER_PAGE)

            var hasActions = !!tab.rowAction || !!tab.rowActions
            var totalCols = tab.columns.length + (hasActions ? 1 : 0)
            var head = ''
            for (var c = 0; c < tab.columns.length; c++) {
                head += '<th class="py-2.5 px-3 font-semibold text-left whitespace-nowrap' +
                    (c === 0 ? ' rounded-l-lg' : '') +
                    (!hasActions && c === tab.columns.length - 1 ? ' rounded-r-lg' : '') + '">' +
                    upEscape(tab.columns[c]) + '</th>'
            }
            if (hasActions) {
                head += '<th class="py-2.5 px-3 font-semibold text-right whitespace-nowrap rounded-r-lg">Actions</th>'
            }

            var body = ''
            if (!slice.length) {
                var emptyText = loading ? ('Loading ' + String(tab.label).toLowerCase() + '...') : ('No ' + String(tab.label).toLowerCase() + ' found.')
                body = '<tr><td colspan="' + totalCols + '" class="py-12 text-center">' +
                    '<div class="flex flex-col items-center justify-center gap-2.5">' +
                    '<div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center text-slate-300">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>' +
                    '</div>' +
                    '<span class="text-sm font-medium text-slate-400">' + upEscape(emptyText) + '</span>' +
                    '</div></td></tr>'
            } else {
                for (var r = 0; r < slice.length; r++) {
                    var cells = slice[r].c || []
                    body += '<tr class="border-b border-slate-300 last:border-0 hover:bg-slate-50/60 transition-colors">'
                    for (var i = 0; i < tab.columns.length; i++) {
                        var cell = cells[i]
                        if (cell && typeof cell === 'object' && cell.l) {
                            // A name that opens another account's profile (the
                            // doctor on a visit, the performer of a lab result,
                            // a dependent / guardian).
                            var link = cell.l
                            var linkJson = upEscape(JSON.stringify({
                                role: link.role || 'patient',
                                user: link.user || null,
                                userId: link.userId != null ? link.userId : null
                            }))
                            body += '<td class="py-3 px-3 whitespace-nowrap"><button type="button" data-up-link="' + linkJson + '" class="text-left text-[0.78rem] font-semibold text-green-700 hover:text-green-800 hover:underline">' + upEscape(link.label) + '</button></td>'
                        } else if (cell && typeof cell === 'object' && cell.b) {
                            body += '<td class="py-3 px-3 whitespace-nowrap">' + upBadge(cell.b) + '</td>'
                        } else if (cell === '' || cell == null) {
                            body += '<td class="py-3 px-3 text-[0.78rem] text-slate-400">-</td>'
                        } else {
                            body += '<td class="py-3 px-3 text-[0.78rem] ' + (i === 0 ? 'text-slate-700' : 'text-slate-500') + '">' + upEscape(cell) + '</td>'
                        }
                    }
                    if (hasActions) {
                        var rowCtx = slice[r].ctx || {}
                        var ctxJson = upEscape(JSON.stringify(rowCtx))
                        var rowButtons = []
                        if (tab.rowActions) {
                            var tabActions = tab.rowActions(rowCtx) || []
                            for (var ai = 0; ai < tabActions.length; ai++) rowButtons.push(tabActions[ai])
                        }
                        if (tab.rowAction) rowButtons.push(tab.rowAction)

                        // An entry is either a plain label or
                        // { label, action, payload, tone } - the payload is only
                        // used on the click, so one row can offer the same
                        // action for several records (e.g. one receipt button
                        // per prescription).
                        var btnDefs = []
                        for (var bi = 0; bi < rowButtons.length; bi++) {
                            var btnDef = rowButtons[bi]
                            var isObj = btnDef && typeof btnDef === 'object'
                            var defLabel = isObj ? btnDef.label : btnDef
                            btnDefs.push({
                                label: defLabel,
                                action: (isObj && btnDef.action) ? btnDef.action : defLabel,
                                payload: (isObj && btnDef.payload != null) ? String(btnDef.payload) : '',
                                tone: (isObj && btnDef.tone) ? btnDef.tone : 'grey'
                            })
                        }

                        body += '<td class="py-3 px-3 text-right whitespace-nowrap">'
                        if (btnDefs.length > 2) {
                            // More than two row actions collapse into a 3-dot
                            // "more actions" menu (same pattern as the doctor
                            // patient-records table).
                            body += '<div class="relative inline-block text-left" data-up-menu>'
                            body += '<button type="button" data-up-menu-toggle aria-haspopup="true" aria-expanded="false" aria-label="More actions" class="inline-flex items-center justify-center w-8 h-8 bg-white border rounded-lg border-slate-200 text-slate-500 hover:border-green-300 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">'
                            body += '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/></svg>'
                            body += '</button>'
                            body += '<div data-up-menu-panel class="absolute right-0 z-20 hidden w-52 py-1 bg-white border shadow-lg rounded-xl border-slate-200 ' + (r >= slice.length - 2 ? 'bottom-full mb-1' : 'top-full mt-1') + '">'
                            for (var di = 0; di < btnDefs.length; di++) {
                                var d = btnDefs[di]
                                body += '<button type="button" data-up-action="' + upEscape(d.action) + '" data-up-action-payload="' + upEscape(d.payload) + '" data-up-row="' + ctxJson + '" class="w-full flex items-center gap-2 px-3 py-2 text-left text-[0.78rem] font-medium border-0 bg-transparent rounded-none ' + (UP_MENU_TONES[d.tone] || UP_MENU_TONES.grey) + '">' + upEscape(d.label) + '</button>'
                            }
                            body += '</div></div>'
                        } else {
                            body += '<div class="inline-flex items-center justify-end gap-2">'
                            for (var ii = 0; ii < btnDefs.length; ii++) {
                                var ib = btnDefs[ii]
                                body += '<button type="button" data-up-action="' + upEscape(ib.action) + '" data-up-action-payload="' + upEscape(ib.payload) + '" data-up-row="' + ctxJson + '" class="inline-flex items-center gap-1 h-8 px-3 rounded-xl border ' + UP_ACTION_TONES[ib.tone] + ' text-[0.72rem] font-semibold whitespace-nowrap">' + upEscape(ib.label) + '</button>'
                            }
                            body += '</div>'
                        }
                        body += '</td>'
                    }
                    body += '</tr>'
                }
            }

            // Header rows. The title/count always comes first. A header action
            // (+ Add entry / + Add Vitals) shares THAT row, which keeps it off
            // the date-range filter row; the filters then get a row of their own
            // so the two never sit side by side.
            var filterBits = ''
            if (tab.dateRange !== false) {
                filterBits += '<input type="date" data-up-filter="from" value="' + upEscape(state.from) + '" class="h-8 rounded-xl border border-slate-200 bg-white px-2.5 text-[0.75rem] text-slate-700 outline-none focus:border-green-500" title="From date">'
                filterBits += '<span class="text-[0.75rem] text-slate-400">to</span>'
                filterBits += '<input type="date" data-up-filter="to" value="' + upEscape(state.to) + '" class="h-8 rounded-xl border border-slate-200 bg-white px-2.5 text-[0.75rem] text-slate-700 outline-none focus:border-green-500" title="To date">'
            }

            if (tab.filter) {
                var filterOptions = '<option value="">' + upEscape(tab.filter.allLabel || 'All') + '</option>'
                for (var oi = 0; oi < tab.filter.options.length; oi++) {
                    filterOptions += '<option value="' + upEscape(tab.filter.options[oi]) + '"' + (state.filter === tab.filter.options[oi] ? ' selected' : '') + '>' + upEscape(tab.filter.options[oi]) + '</option>'
                }
                filterBits += '<select data-up-filter="filter" class="h-8 rounded-xl border border-slate-200 bg-white px-2.5 text-[0.75rem] text-slate-700 outline-none focus:border-green-500" title="' + upEscape(tab.filter.label) + '">' + filterOptions + '</select>'
            }

            if (tab.dateRange !== false || tab.filter) {
                filterBits += '<button type="button" data-up-filter-clear="1" class="text-[0.75rem] font-semibold text-green-700 hover:text-green-800 underline">Clear</button>'
            }

            var actionBit = ''
            // An action may be role-restricted even when the tab itself is not:
            // admins and reception read the patient referral register, but only
            // the referring physician may file a new referral.
            if (tab.action && (!tab.actionRoles || tab.actionRoles.indexOf(upSignedInRole()) !== -1)) {
                // Filing a referral wears the same blue as the "Refer patient"
                // trigger in the record tables; other actions stay green.
                var actionCls = tab.action === 'Create Referral'
                    ? 'border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100'
                    : 'border-green-300 bg-green-100 text-green-800 hover:bg-green-200'
                actionBit = '<button type="button" data-up-action="' + upEscape(tab.action) + '" class="inline-flex items-center gap-1 h-8 px-3 rounded-xl border ' + actionCls + ' text-[0.72rem] font-semibold whitespace-nowrap">+ ' + upEscape(tab.action) + '</button>'
            }

            var bar = '<div class="flex flex-wrap items-center gap-2 px-4 sm:px-5 py-3.5 border-b border-slate-200">'
            bar += '<div class="min-w-0">'
            bar += '<h2 class="text-sm font-semibold text-slate-900">' + upEscape(tabLabel) + '</h2>'
            bar += '<p class="text-[0.75rem] text-slate-500">' + total + ' of ' + allRows.length + ' record' + (allRows.length === 1 ? '' : 's') + '</p>'
            bar += '</div>'
            bar += '<div class="flex-1"></div>'
            if (actionBit) {
                bar += actionBit
            } else {
                bar += filterBits
            }
            bar += '</div>'
            if (actionBit && filterBits) {
                bar += '<div class="flex flex-wrap items-center gap-2 px-4 sm:px-5 py-2.5 border-b border-slate-200"><div class="flex-1"></div>' + filterBits + '</div>'
            }

            // Footer count mirrors the dashboard tables ("Showing x-y of z").
            var countLabel = 'No entries'
            if (total > 0) {
                var rangeStart = (currentPage - 1) * UP_ROWS_PER_PAGE + 1
                var rangeEnd = rangeStart + slice.length - 1
                countLabel = 'Showing ' + rangeStart + '&ndash;' + rangeEnd + ' of ' + total
            }

            var html = ''
            html += '<div class="rounded-2xl border border-slate-200 overflow-hidden" data-up-table="' + upEscape(stateKey) + '">'
            html += bar
            html += '<div data-up-table-msg class="hidden mx-4 my-3 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-[0.72rem] text-green-700"></div>'
            html += '<div class="px-3 sm:px-4 overflow-x-auto overflow-y-auto scrollbar-hidden min-h-[340px]">'
            html += '<table class="min-w-full text-left text-xs text-slate-600">'
            html += '<thead><tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">' + head + '</tr></thead>'
            html += '<tbody>' + body + '</tbody>'
            html += '</table>'
            html += '</div>'
            html += '<div class="flex flex-col gap-3 border-t border-slate-200 px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">'
            html += '<span class="text-[0.75rem] text-slate-500">' + countLabel + '</span>'
            html += upPaginationMarkup(stateKey, total, currentPage, totalPages)
            html += '</div>'
            html += '</div>'
            return html
        }

        // ── Pagination (same pager as the dashboard tables) ──
        function upPaginationMarkup(stateKey, total, currentPage, totalPages) {
            if (total === 0) return ''
            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'

            var html = '<div class="up-pagination flex items-center gap-1.5 flex-wrap" data-up-pager="' + upEscape(stateKey) + '">'
            html += '<button type="button" class="' + (currentPage === 1 ? btnDisabled : btnInactive) + '" data-up-page="prev"' + (currentPage === 1 ? ' disabled' : '') + '>&lsaquo; Prev</button>'

            var windowStart = Math.floor((currentPage - 1) / UP_PAGE_WINDOW) * UP_PAGE_WINDOW + 1
            var windowEnd = Math.min(windowStart + UP_PAGE_WINDOW - 1, totalPages)
            if (windowStart > 1) {
                html += '<button type="button" class="' + btnInactive + '" data-up-page="prev-window" title="Previous set">&hellip;</button>'
            }
            for (var i = windowStart; i <= windowEnd; i++) {
                html += '<button type="button" class="' + (i === currentPage ? btnActive : btnInactive) + '" data-up-page="' + i + '"' + (i === currentPage ? ' aria-current="page"' : '') + '>' + i + '</button>'
            }
            if (windowEnd < totalPages) {
                html += '<button type="button" class="' + btnInactive + '" data-up-page="next-window" title="Next set">&hellip;</button>'
            }
            html += '<button type="button" class="' + (currentPage === totalPages ? btnDisabled : btnInactive) + '" data-up-page="next"' + (currentPage === totalPages ? ' disabled' : '') + '>Next &rsaquo;</button>'
            html += '</div>'
            return html
        }

        // ── Schedule tab (doctor) - read-only weekly summary ──
        // The summary stays read-only; the "Manage schedule" button opens the
        // full modal (add / edit / delete slots) ported below.
        function upScheduleMarkup(days) {
            var list = days || []
            var html = '<div class="rounded-2xl border border-slate-200 overflow-hidden">'
            html += '<div class="flex flex-wrap items-center gap-2 px-4 sm:px-5 py-3.5 border-b border-slate-200">'
            html += '<div class="min-w-0">'
            html += '<h2 class="text-sm font-semibold text-slate-900">' + (upCanManageDoctorSchedule() ? 'Manage schedule' : 'Schedule') + '</h2>'
            html += '<p class="text-[0.75rem] text-slate-500">Weekly clinic availability from the doctor schedule</p>'
            html += '</div>'
            html += '<div class="flex-1"></div>'
            html += '<div class="flex items-center gap-2">'
            // Refetches the schedule and swaps the grid for a loading state.
            html += '<button type="button" data-ups-refresh class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl border border-orange-200 bg-orange-50 text-[0.72rem] font-semibold text-orange-700 hover:bg-orange-100">'
            html += '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"></path><path d="M21 3v5h-5"></path><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"></path><path d="M8 16H3v5"></path></svg>'
            html += 'Refresh</button>'
            // Read-only for every role that cannot write a schedule (reception,
            // triage, lab): the grid shows, the editor does not.
            if (upCanManageDoctorSchedule()) {
                html += '<button type="button" data-ups-open class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl bg-green-600 text-[0.72rem] font-semibold text-white hover:bg-green-700">'
                html += '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>'
                html += 'Manage schedule</button>'
            }
            html += '</div>'
            html += '</div>'
            if (!list.length) {
                html += '<div class="py-12 text-center text-sm font-medium text-slate-400">Loading schedule...</div>'
                html += '</div>'
                return html
            }
            html += '<div class="p-4">'
            html += '<div class="up-sched-week">'
            for (var i = 0; i < list.length; i++) {
                // The day order matches UPS_DAYS, so the timetable column picks
                // up the same colour the modal's time-table view uses.
                var dayKey = UPS_DAYS[i] || ''
                var color = UPS_DAY_COLORS[dayKey] || { bg: '#f8fafc', head: '#e2e8f0', text: '#334155', border: '#cbd5e1' }
                var slots = list[i].slots || []
                html += '<div class="rounded-xl border overflow-hidden" style="background:' + color.bg + ';border-color:' + color.border + '">'
                html += '<div class="px-2 py-1.5 text-center text-[0.66rem] font-bold uppercase tracking-wide" style="background:' + color.head + ';color:' + color.text + '">' + upEscape(list[i].day) + '</div>'
                html += '<div class="p-2 flex flex-col gap-1.5">'
                if (!slots.length) {
                    html += '<div class="rounded-lg border border-dashed border-slate-200 px-2 py-3 text-center text-[0.63rem] font-semibold text-slate-400">Not scheduled</div>'
                } else {
                    for (var s = 0; s < slots.length; s++) {
                        // Cached summaries from before this change held plain
                        // strings; treat those as available.
                        var slot = slots[s]
                        var label = (slot && typeof slot === 'object') ? slot.label : slot
                        var available = (slot && typeof slot === 'object') ? slot.available !== false : true
                        html += '<div class="rounded-lg border px-2 py-1.5 text-center text-[0.66rem] font-semibold ' + (available ? 'bg-white text-slate-700' : 'bg-rose-50 text-rose-600') + '" style="border-color:' + (available ? color.border : '#fecaca') + '">'
                        html += upEscape(label)
                        html += '<div class="mt-0.5 text-[0.56rem] font-bold uppercase tracking-wide ' + (available ? 'text-emerald-600' : 'text-rose-500') + '">' + (available ? 'Available' : 'Unavailable') + '</div>'
                        html += '</div>'
                    }
                }
                html += '</div></div>'
            }
            html += '</div></div></div>'
            return html
        }

        // =====================================================================
        // MANAGE SCHEDULE MODAL (doctor)
        // Ported from dashviews/admin/staff_management.blade.php: the same
        // "Add Schedule" form, the same grouped existing-schedule list with
        // per-slot availability, bulk delete and the same time-table view.
        // Only the element ids differ (ups_*) so the two copies cannot clash.
        // =====================================================================
        var UPS_DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
        var UPS_DAY_LABELS = {
            mon: 'Monday', tue: 'Tuesday', wed: 'Wednesday', thu: 'Thursday',
            fri: 'Friday', sat: 'Saturday', sun: 'Sunday'
        }
        var UPS_DAY_COLORS = {
            mon: { bg: '#eff6ff', head: '#dbeafe', text: '#1e40af', border: '#bfdbfe' },
            tue: { bg: '#fefce8', head: '#fef9c3', text: '#854d0e', border: '#fde68a' },
            wed: { bg: '#f0fdf4', head: '#dcfce7', text: '#166534', border: '#bbf7d0' },
            thu: { bg: '#fdf4ff', head: '#fae8ff', text: '#86198f', border: '#f5d0fe' },
            fri: { bg: '#fff7ed', head: '#ffedd5', text: '#9a3412', border: '#fed7aa' },
            sat: { bg: '#f1f5f9', head: '#e2e8f0', text: '#334155', border: '#cbd5e1' },
            sun: { bg: '#fef2f2', head: '#fecaca', text: '#991b1b', border: '#fecaca' }
        }
        var upsDoctorId = null
        var upsEditingId = null
        var upsSchedules = []
        var upsListWired = false
        var upsTimetableVisible = false
        var upsTimetableRendered = false
        // True when the signed-in physician is managing his own clinic hours:
        // he may only flip availability, never add, edit or delete slots.
        var upsSelfMode = false

        function upsEl(id) { return document.getElementById(id) }

        function upsFeedback(id, tone, message) {
            upFeedback(upsEl(id), tone, message, 'mb-3 rounded-lg border px-3 py-2 text-[0.75rem] ')
        }

        function upsError(message) { upsFeedback('upsScheduleError', message ? 'error' : '', message) }
        function upsSuccess(message) { upsFeedback('upsScheduleSuccess', message ? 'success' : '', message) }

        function upsPad2(n) { return String(n).padStart(2, '0') }

        function upsNormalizeDay(raw) {
            var v = String(raw == null ? '' : raw).trim().toLowerCase()
            if (!v) return ''
            var map = {
                sun: 'sun', sunday: 'sun',
                mon: 'mon', monday: 'mon',
                tue: 'tue', tues: 'tue', tuesday: 'tue',
                wed: 'wed', wednesday: 'wed',
                thu: 'thu', thur: 'thu', thurs: 'thu', thursday: 'thu',
                fri: 'fri', friday: 'fri',
                sat: 'sat', saturday: 'sat'
            }
            return map[v] || map[v.slice(0, 3)] || ''
        }

        function upsTo24(hour12, minute, ampm) {
            var h = parseInt(hour12, 10)
            if (isNaN(h) || h < 1 || h > 12) return ''
            var m = String(minute || '')
            if (!/^\d{2}$/.test(m)) return ''
            var ap = String(ampm || '').toLowerCase().trim()
            if (ap !== 'am' && ap !== 'pm') return ''
            var base = h % 12
            if (ap === 'pm') base += 12
            return upsPad2(base) + ':' + m
        }

        function upsNormalizeTime(raw) {
            var value = String(raw == null ? '' : raw).trim()
            if (!value) return ''
            var hhmm = value.match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/)
            if (hhmm) {
                var h = parseInt(hhmm[1], 10)
                if (!isNaN(h) && h >= 0 && h <= 23) return upsPad2(h) + ':' + hhmm[2]
            }
            var compact = value.match(/^(\d{1,2})(?::?(\d{2}))?\s*([AaPp][Mm])$/)
            if (compact) return upsTo24(compact[1], compact[2] || '00', compact[3])
            return ''
        }

        function upsMinutes(hhmm) {
            var t = String(hhmm || '').slice(0, 5)
            if (!/^\d{2}:\d{2}$/.test(t)) return NaN
            var parts = t.split(':')
            return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10)
        }

        function upsFromMinutes(total) {
            var h = Math.floor(total / 60)
            var m = total % 60
            return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m
        }

        function upsTwelve(h24) {
            var h12 = h24 % 12
            return h12 === 0 ? 12 : h12
        }

        // "08:00" -> "8:00 AM"
        function upsHourLabel(hhmm) {
            var t = upsNormalizeTime(hhmm)
            if (!t) return ''
            var parts = t.split(':')
            var h24 = parseInt(parts[0], 10)
            return upsTwelve(h24) + ':' + parts[1] + ' ' + (h24 >= 12 ? 'PM' : 'AM')
        }

        // "08:00" -> "8AM", "08:30" -> "8:30AM" (time-table axis labels)
        function upsHourCompact(hhmm) {
            var t = upsNormalizeTime(hhmm)
            if (!t) return ''
            var parts = t.split(':')
            var h24 = parseInt(parts[0], 10)
            var suffix = h24 >= 12 ? 'PM' : 'AM'
            return parts[1] === '00' ? String(upsTwelve(h24)) + suffix : String(upsTwelve(h24)) + ':' + parts[1] + suffix
        }

        // ── Time dropdowns (hour / minute / AM-PM mirroring a hidden value) ──
        function upsSyncTime(prefix) {
            var hourEl = upsEl('ups_sched_' + prefix + '_hour')
            var minEl = upsEl('ups_sched_' + prefix + '_minute')
            var ampmEl = upsEl('ups_sched_' + prefix + '_ampm')
            var hidden = upsEl('ups_sched_' + prefix + '_time')
            if (!hourEl || !minEl || !ampmEl || !hidden) return
            hidden.value = (hourEl.value && minEl.value && ampmEl.value)
                ? upsTo24(hourEl.value, minEl.value, ampmEl.value)
                : ''
        }

        function upsReadTime(prefix) {
            var hidden = upsEl('ups_sched_' + prefix + '_time')
            return hidden ? String(hidden.value || '') : ''
        }

        function upsSetTime(prefix, rawValue) {
            var hourEl = upsEl('ups_sched_' + prefix + '_hour')
            var minEl = upsEl('ups_sched_' + prefix + '_minute')
            var ampmEl = upsEl('ups_sched_' + prefix + '_ampm')
            if (!hourEl || !minEl || !ampmEl) return
            var t = upsNormalizeTime(rawValue)
            if (t) {
                var parts = t.split(':')
                var h24 = parseInt(parts[0], 10)
                hourEl.value = String(upsTwelve(h24))
                minEl.value = parts[1]
                ampmEl.value = h24 >= 12 ? 'PM' : 'AM'
            } else {
                hourEl.value = '8'
                minEl.value = '00'
                ampmEl.value = 'AM'
            }
            upsSyncTime(prefix)
        }

        function upsPopulateTimes() {
            ['start', 'end'].forEach(function (prefix) {
                var hourEl = upsEl('ups_sched_' + prefix + '_hour')
                var minEl = upsEl('ups_sched_' + prefix + '_minute')
                var ampmEl = upsEl('ups_sched_' + prefix + '_ampm')
                if (hourEl && !hourEl.options.length) {
                    for (var h = 1; h <= 12; h++) {
                        var opt = document.createElement('option')
                        opt.value = String(h)
                        opt.textContent = String(h)
                        hourEl.appendChild(opt)
                    }
                }
                if (minEl && !minEl.options.length) {
                    for (var m = 0; m < 60; m += 30) {
                        var label = m < 10 ? '0' + m : String(m)
                        var optM = document.createElement('option')
                        optM.value = label
                        optM.textContent = label
                        minEl.appendChild(optM)
                    }
                }
                upsSetTime(prefix, '')
                var onChange = function () { upsSyncTime(prefix) }
                if (hourEl) hourEl.addEventListener('change', onChange)
                if (minEl) minEl.addEventListener('change', onChange)
                if (ampmEl) ampmEl.addEventListener('change', onChange)
            })
        }

        // ── Day rollers (horizontally scrollable day picker) ──
        function upsSyncRoller(selectId, rollerId) {
            var select = upsEl(selectId)
            var roller = upsEl(rollerId)
            if (!select || !roller) return
            var value = select.value || ''
            var btns = roller.querySelectorAll('.ups-day-roller-btn')
            Array.prototype.forEach.call(btns, function (btn) {
                btn.classList.toggle('active', btn.getAttribute('data-value') === value)
            })
        }

        function upsSetupRoller(selectId, rollerId) {
            var roller = upsEl(rollerId)
            if (!roller) return
            roller.addEventListener('click', function (event) {
                var btn = event.target && event.target.closest ? event.target.closest('.ups-day-roller-btn') : null
                if (!btn) return
                var select = upsEl(selectId)
                if (!select) return
                select.value = btn.getAttribute('data-value') || ''
                upsSyncRoller(selectId, rollerId)
            })
            upsSyncRoller(selectId, rollerId)
        }

        function upsResetDays() {
            var from = upsEl('ups_sched_from_day')
            var to = upsEl('ups_sched_to_day')
            if (from) from.value = ''
            if (to) to.value = ''
            upsSyncRoller('ups_sched_from_day', 'ups_sched_from_day_roller')
            upsSyncRoller('ups_sched_to_day', 'ups_sched_to_day_roller')
        }

        function upsResetForm() {
            upsEditingId = null
            upsSetTime('start', '')
            upsSetTime('end', '')
            var max = upsEl('ups_sched_max')
            var room = upsEl('ups_sched_room')
            if (max) max.value = ''
            if (room) room.value = ''
            upsResetDays()
            var label = upsEl('upsScheduleSubmitLabel')
            if (label) label.textContent = 'Generate schedule'
            upsSetSubmitting(false)
        }

        function upsSetSubmitting(busy) {
            var submit = upsEl('upsScheduleSubmit')
            var spinner = upsEl('upsScheduleSpinner')
            var label = upsEl('upsScheduleSubmitLabel')
            if (submit) submit.disabled = !!busy
            if (spinner) spinner.classList.toggle('hidden', !busy)
            if (label) {
                label.textContent = upsEditingId
                    ? (busy ? 'Saving...' : 'Save changes')
                    : (busy ? 'Saving...' : 'Generate schedule')
            }
        }

        // Loads every page of this doctor's schedules in one pass.
        function upsFetchAll(doctorId, onSuccess, onFailure) {
            var perPage = 200
            var all = []

            function fail(message) {
                if (typeof onFailure === 'function') onFailure(message || 'Failed to load schedules.')
            }

            function fetchPage(page) {
                upRequest('/doctor-schedules?doctor_id=' + encodeURIComponent(doctorId)
                    + '&per_page=' + perPage + '&page=' + page, { method: 'GET' })
                    .then(function (res) {
                        if (!res.ok || !res.data) {
                            if (res.status === 401) return fail('Session expired. Please log in again.')
                            if (res.status === 403) return fail('Your account does not have permission to view this doctor\u2019s schedules.')
                            return fail(upApiMessage(res, 'Failed to load schedules.'))
                        }
                        var payload = res.data
                        var items = Array.isArray(payload && payload.data) ? payload.data : []
                        all = all.concat(items)
                        var lastPage = parseInt(payload && payload.last_page ? payload.last_page : 1, 10)
                        if (isNaN(lastPage) || lastPage < 1) lastPage = 1
                        if (page < lastPage) return fetchPage(page + 1)
                        if (typeof onSuccess === 'function') onSuccess(all)
                    })
                    .catch(function () { fail('Network error while loading schedules.') })
            }

            fetchPage(1)
        }

        function upsLoadSchedules(doctorId, onComplete) {
            var listEl = upsEl('upsScheduleList')
            if (!listEl || !doctorId) return
            upsSchedules = []
            listEl.innerHTML = '<div class="text-[0.78rem] text-slate-500">Loading schedules...</div>'
            upsError('')
            upsSuccess('')

            upsFetchAll(doctorId, function (all) {
                upsSchedules = Array.isArray(all) ? all : []
                upsRenderGrouped()
                // The physician's clickable timetable reads the same rows.
                if (upsSelfMode) upsRenderSelfTimetable()
                upsWireBulkActions(doctorId)
                // The weekly summary in the tab behind the modal reads the
                // same rows, so it is refreshed on every write.
                upsRefreshTab()
                if (typeof onComplete === 'function') onComplete()

                if (upsListWired) return
                upsListWired = true

                listEl.addEventListener('click', function (event) {
                    var target = event.target
                    if (!target || !target.closest) return

                    var toggleBtn = target.closest('button.ups-schedule-toggle[data-day]')
                    if (toggleBtn) {
                        var container = upsEl('upsScheduleDay_' + toggleBtn.getAttribute('data-day'))
                        if (container) {
                            var extras = container.querySelectorAll('.ups-schedule-extra')
                            var allHidden = true
                            Array.prototype.forEach.call(extras, function (el) {
                                if (!el.classList.contains('hidden')) allHidden = false
                            })
                            Array.prototype.forEach.call(extras, function (el) {
                                el.classList.toggle('hidden', !allHidden)
                            })
                            toggleBtn.textContent = allHidden ? 'Retract' : 'Show all'
                        }
                        return
                    }

                    var editBtn = target.closest('button.ups-schedule-edit[data-schedule-id]')
                    if (editBtn) {
                        var slot = upsFindSlot(editBtn.getAttribute('data-schedule-id'))
                        if (!slot) return
                        upsEditingId = String(slot.schedule_id)
                        var from = upsEl('ups_sched_from_day')
                        var to = upsEl('ups_sched_to_day')
                        if (from) from.value = upsNormalizeDay(slot.day_of_week || '')
                        if (to) to.value = ''
                        upsSyncRoller('ups_sched_from_day', 'ups_sched_from_day_roller')
                        upsSyncRoller('ups_sched_to_day', 'ups_sched_to_day_roller')
                        upsSetTime('start', slot.start_time || '')
                        upsSetTime('end', slot.end_time || '')
                        var max = upsEl('ups_sched_max')
                        var room = upsEl('ups_sched_room')
                        if (max) max.value = slot.max_patients != null ? String(slot.max_patients) : ''
                        if (room) room.value = slot.room_number != null ? String(slot.room_number) : ''
                        var wrap = upsEl('upsScheduleFormWrap')
                        var addToggle = upsEl('upsScheduleAddToggle')
                        if (wrap) wrap.classList.remove('hidden')
                        if (addToggle) addToggle.textContent = '- Cancel'
                        upsSetSubmitting(false)
                        upsError('')
                        return
                    }

                    var deleteBtn = target.closest('button.ups-schedule-delete[data-schedule-id]')
                    if (deleteBtn) {
                        var doomed = upsFindSlot(deleteBtn.getAttribute('data-schedule-id'))
                        if (!doomed) return
                        upsError('')
                        upsSuccess('')
                        upOpenConfirm({
                            title: 'Delete this schedule slot?',
                            subtitle: upName(upState.user),
                            message: (upsHourLabel(doomed.start_time) || 'This slot') + ' \u2013 ' + (upsHourLabel(doomed.end_time) || '') + ' on ' + (UPS_DAY_LABELS[upsNormalizeDay(doomed.day_of_week)] || 'this day') + '. This cannot be undone.',
                            okLabel: 'Delete',
                            tone: 'danger',
                            lockSeconds: 3,
                            onConfirm: function () {
                                upsBulkDelete({
                                    doctor_id: parseInt(String(upsDoctorId), 10),
                                    schedule_ids: [parseInt(String(doomed.schedule_id), 10)]
                                }, 'Schedule deleted.')
                            }
                        })
                    }
                })

                listEl.addEventListener('change', function (event) {
                    var sel = event.target && event.target.closest ? event.target.closest('select.ups-schedule-availability') : null
                    if (!sel || !upsDoctorId) return
                    var id = parseInt(String(sel.getAttribute('data-schedule-id')), 10)
                    if (isNaN(id)) return
                    var available = sel.value === '1'
                    var revert = function () { sel.value = available ? '0' : '1' }
                    // A physician only ever flips his own slots, and the API
                    // accepts that through the caller-scoped toggle endpoint.
                    if (upsSelfMode) {
                        upsToggleSlot(available, upsFindSlot(id))
                        return
                    }
                    upOpenConfirm({
                        title: available ? 'Mark this slot available?' : 'Mark this slot unavailable?',
                        subtitle: upName(upState.user),
                        message: available
                            ? 'Patients will be able to book this slot again.'
                            : 'Patients will no longer be able to book this slot.',
                        okLabel: available ? 'Mark available' : 'Mark unavailable',
                        tone: available ? 'primary' : 'danger',
                        onConfirm: function () {
                            upRequest('/doctor-schedules/bulk-availability', {
                                method: 'PATCH',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ schedule_ids: [id], is_available: available })
                            }).then(function (res) {
                                if (!res.ok) {
                                    upsError(upApiMessage(res, 'Failed to update availability.'))
                                    revert()
                                    return
                                }
                                upsSuccess('Slot set to ' + (available ? 'Available' : 'Unavailable') + '.')
                                upsLoadSchedules(String(upsDoctorId))
                            }).catch(function () {
                                upsError('Network error while updating availability.')
                                revert()
                            })
                        },
                        onCancel: revert
                    })
                })
            }, function (message) {
                upsSchedules = []
                listEl.innerHTML = '<div class="text-[0.78rem] text-slate-500">' + upEscape(message) + '</div>'
                upsRenderTimetable([])
            })
        }

        function upsFindSlot(scheduleId) {
            var id = String(scheduleId == null ? '' : scheduleId)
            for (var i = 0; i < upsSchedules.length; i++) {
                if (String(upsSchedules[i] && upsSchedules[i].schedule_id) === id) return upsSchedules[i]
            }
            return null
        }

        function upsRenderGrouped() {
            var listEl = upsEl('upsScheduleList')
            if (!listEl) return
            var filterEl = upsEl('upsScheduleDayFilter')
            var filter = filterEl ? String(filterEl.value || '').toLowerCase() : ''

            if (!upsSchedules.length) {
                listEl.innerHTML = '<div class="text-[0.78rem] text-slate-500">No schedules found.</div>'
                return
            }

            var grouped = {}
            UPS_DAYS.forEach(function (day) { grouped[day] = [] })
            upsSchedules.forEach(function (slot) {
                var key = upsNormalizeDay(slot && slot.day_of_week)
                if (!key || !grouped[key]) return
                if (filter && filter !== key) return
                grouped[key].push(slot)
            })

            UPS_DAYS.forEach(function (day) {
                grouped[day].sort(function (a, b) {
                    var sa = String(a && a.start_time ? a.start_time : '').slice(0, 5)
                    var sb = String(b && b.start_time ? b.start_time : '').slice(0, 5)
                    if (sa < sb) return -1
                    if (sa > sb) return 1
                    return (parseInt(a && a.schedule_id, 10) || 0) - (parseInt(b && b.schedule_id, 10) || 0)
                })
            })

            var html = ''
            UPS_DAYS.forEach(function (day) {
                var rows = grouped[day] || []
                if (!rows.length) return
                html += '<div class="rounded-xl border border-slate-200 bg-white p-3">'
                html += '<div class="flex items-center justify-between mb-2">'
                html += '<div class="text-[0.72rem] font-semibold text-slate-900">' + UPS_DAY_LABELS[day] + '</div>'
                html += '<div class="flex items-center gap-2">'
                html += '<div class="text-[0.7rem] text-slate-400">' + rows.length + ' slot(s)</div>'
                if (rows.length > 1) {
                    html += '<button type="button" class="ups-schedule-toggle text-[0.68rem] font-semibold text-green-600 hover:text-green-700 underline" data-day="' + day + '">Show all</button>'
                }
                html += '</div></div>'
                html += '<div id="upsScheduleDay_' + day + '">'

                rows.forEach(function (slot, index) {
                    var start = String(slot && slot.start_time ? slot.start_time : '').slice(0, 5)
                    var end = String(slot && slot.end_time ? slot.end_time : '').slice(0, 5)
                    var id = slot && slot.schedule_id != null ? String(slot.schedule_id) : ''
                    var unavailable = slot && slot.is_available === false
                    var hidden = index > 0 ? ' hidden ups-schedule-extra' : ''

                    html += '<div class="flex items-center justify-between gap-3 rounded-lg border border-line bg-slate-50/60 px-3 py-2 mb-1' + hidden + '">'
                    html += '<label class="flex items-center gap-2">'
                    // The row checkboxes feed the admin's bulk delete, so the
                    // physician's self-service view leaves them out.
                    if (!upsSelfMode) {
                        html += '<input type="checkbox" class="ups-schedule-check rounded border-slate-300 text-green-600 focus:ring-green-500" data-schedule-id="' + upEscape(id) + '">'
                    }
                    html += '<span class="text-[0.78rem] text-slate-700 font-semibold">' + upEscape((upsHourLabel(start) || start) + '\u2013' + (upsHourLabel(end) || end)) + '</span>'
                    html += '</label>'
                    html += '<div class="flex items-center gap-2 shrink-0">'
                    html += '<select class="ups-schedule-availability text-[0.72rem] font-semibold rounded-lg border px-2 py-1 outline-none cursor-pointer ' + (unavailable ? 'text-rose-700 bg-rose-50 border-rose-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200') + '" data-schedule-id="' + upEscape(id) + '">'
                    html += '<option value="1"' + (unavailable ? '' : ' selected') + '>Available</option>'
                    html += '<option value="0"' + (unavailable ? ' selected' : '') + '>Unavailable</option>'
                    html += '</select>'
                    // Editing and deleting clinic hours stays with the admin.
                    if (!upsSelfMode) {
                        html += '<button type="button" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50 transition-colors ups-schedule-edit" data-schedule-id="' + upEscape(id) + '">Edit</button>'
                        html += '<button type="button" class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-[0.72rem] font-semibold text-rose-700 hover:bg-rose-100 transition-colors ups-schedule-delete" data-schedule-id="' + upEscape(id) + '">Delete</button>'
                    }
                    html += '</div></div>'
                })

                html += '</div></div>'
            })

            listEl.innerHTML = html || '<div class="text-[0.78rem] text-slate-500">No schedules found for the selected filter.</div>'
        }

        function upsCheckedIds() {
            var listEl = upsEl('upsScheduleList')
            if (!listEl) return []
            var ids = []
            Array.prototype.forEach.call(listEl.querySelectorAll('.ups-schedule-check'), function (box) {
                if (!box || !box.checked) return
                var id = parseInt(String(box.getAttribute('data-schedule-id')), 10)
                if (!isNaN(id)) ids.push(id)
            })
            return ids
        }

        function upsSetBulkBusy(busy) {
            ['upsScheduleSelectAll', 'upsScheduleClearAll', 'upsScheduleDeleteSelected'].forEach(function (id) {
                var btn = upsEl(id)
                if (!btn) return
                btn.disabled = !!busy
                btn.classList.toggle('opacity-60', !!busy)
                btn.classList.toggle('cursor-not-allowed', !!busy)
            })
        }

        function upsWireBulkActions(doctorId) {
            var filterEl = upsEl('upsScheduleDayFilter')
            if (filterEl) filterEl.onchange = function () { upsRenderGrouped() }

            var selectAll = upsEl('upsScheduleSelectAll')
            if (selectAll) {
                selectAll.onclick = function () {
                    var listEl = upsEl('upsScheduleList')
                    if (!listEl) return
                    Array.prototype.forEach.call(listEl.querySelectorAll('.ups-schedule-check'), function (box) { box.checked = true })
                }
            }

            var clearAll = upsEl('upsScheduleClearAll')
            if (clearAll) {
                clearAll.onclick = function () {
                    var listEl = upsEl('upsScheduleList')
                    if (!listEl) return
                    Array.prototype.forEach.call(listEl.querySelectorAll('.ups-schedule-check'), function (box) { box.checked = false })
                }
            }

            var deleteSelected = upsEl('upsScheduleDeleteSelected')
            if (deleteSelected) {
                deleteSelected.onclick = function () {
                    upsError('')
                    upsSuccess('')
                    var ids = upsCheckedIds()
                    if (!ids.length) {
                        upsError('Select at least one schedule.')
                        return
                    }
                    upOpenConfirm({
                        title: 'Delete ' + ids.length + ' schedule slot(s)?',
                        subtitle: upName(upState.user),
                        message: 'The selected slots are removed permanently.',
                        okLabel: 'Delete selected',
                        tone: 'danger',
                        lockSeconds: 3,
                        onConfirm: function () {
                            upsBulkDelete({ doctor_id: parseInt(String(doctorId), 10), schedule_ids: ids }, 'Selected schedules deleted.')
                        }
                    })
                }
            }
        }

        function upsBulkDelete(payload, successMessage) {
            if (!payload || !payload.doctor_id) return
            upsSetBulkBusy(true)
            upRequest('/doctor-schedules/bulk-delete', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (res) {
                if (!res.ok) {
                    upsError(upApiMessage(res, 'Failed to delete schedules.'))
                    return
                }
                var deleted = res.data && res.data.deleted != null ? parseInt(res.data.deleted, 10) : null
                var message = successMessage || 'Schedules deleted successfully.'
                if (deleted != null && !isNaN(deleted)) message += ' Deleted ' + deleted + '.'
                upsSuccess(message)
                upsResetForm()
                upsLoadSchedules(String(payload.doctor_id))
            }).catch(function () {
                upsError('Network error while deleting schedules.')
            }).finally(function () {
                upsSetBulkBusy(false)
            })
        }

        function upsRenderTimetable(schedules) {
            var ttEl = upsEl('upsScheduleTimeTableView')
            if (!ttEl) return
            var empty = '<div class="text-[0.78rem] text-slate-500 p-4 text-center">No schedules to display.</div>'
            if (!schedules || !schedules.length) {
                ttEl.innerHTML = empty
                return
            }

            var perDay = {}
            var earliest = null
            var latest = null
            var interval = Infinity

            schedules.forEach(function (slot) {
                var day = upsNormalizeDay(slot && slot.day_of_week)
                if (!perDay[day]) perDay[day] = []
                perDay[day].push(slot)

                var startMin = upsMinutes(slot && slot.start_time)
                var endMin = upsMinutes(slot && slot.end_time)
                if (isNaN(startMin) || isNaN(endMin)) return
                if (earliest === null || startMin < earliest) earliest = startMin
                if (latest === null || endMin > latest) latest = endMin
                var diff = endMin - startMin
                if (diff > 0 && diff < interval) interval = diff
            })

            if (earliest === null || latest === null || interval === Infinity) {
                ttEl.innerHTML = empty
                return
            }

            // One row per distinct start time across every day of the week.
            var rows = []
            for (var m = earliest; m < latest; m += interval) {
                var rowEnd = Math.min(m + interval, latest)
                rows.push({ start: m, end: rowEnd, label: upsHourCompact(upsFromMinutes(m)) + '\u2013' + upsHourCompact(upsFromMinutes(rowEnd)) })
            }

            var html = '<div class="overflow-x-auto"><table class="w-full text-[0.72rem] border-collapse">'
            html += '<tr><td class="p-1.5 font-semibold text-slate-600 text-center border" style="min-width:70px">Time</td>'
            UPS_DAYS.forEach(function (day) {
                var color = UPS_DAY_COLORS[day]
                html += '<td class="p-1.5 font-semibold text-center border" style="background:' + color.head + ';color:' + color.text + ';border-color:' + color.border + ';min-width:110px">' + UPS_DAY_LABELS[day] + '</td>'
            })
            html += '</tr>'

            rows.forEach(function (row) {
                html += '<tr>'
                html += '<td class="p-1.5 text-center font-medium text-slate-600 border bg-slate-50/80">' + row.label + '</td>'
                UPS_DAYS.forEach(function (day) {
                    var color = UPS_DAY_COLORS[day]
                    var match = null
                    var daySlots = perDay[day] || []
                    for (var i = 0; i < daySlots.length; i++) {
                        var startMin = upsMinutes(daySlots[i].start_time)
                        var endMin = upsMinutes(daySlots[i].end_time)
                        if (isNaN(startMin) || isNaN(endMin)) continue
                        if (startMin <= row.start && endMin >= row.end) { match = daySlots[i]; break }
                    }
                    if (match) {
                        var unavailable = match.is_available === false
                        var detail = match.room_number != null ? 'Room ' + match.room_number : ''
                        if (match.max_patients != null) detail += (detail ? ' | ' : '') + 'Max ' + match.max_patients
                        html += '<td class="p-1.5 text-center border" style="background:' + color.bg + ';border-color:' + color.border + '">'
                        html += '<div class="font-semibold" style="color:' + color.text + '">'
                        html += '<span class="inline-flex items-center justify-center w-2 h-2 rounded-full ' + (unavailable ? 'bg-rose-500' : 'bg-emerald-500') + ' mr-1"></span>'
                        html += (unavailable ? 'Unavailable' : 'Available')
                        html += '</div>'
                        if (detail) html += '<div class="text-[0.65rem] text-slate-500 mt-0.5">' + upEscape(detail) + '</div>'
                        html += '</td>'
                    } else {
                        html += '<td class="p-1.5 text-center border" style="background:' + color.bg + ';border-color:' + color.border + '"><span class="text-slate-300">-</span></td>'
                    }
                })
                html += '</tr>'
            })

            html += '</table></div>'
            ttEl.innerHTML = html
        }

        function upsSetTimetable(show) {
            upsTimetableVisible = !!show
            var listEl = upsEl('upsScheduleList')
            var ttEl = upsEl('upsScheduleTimeTableView')
            var button = upsEl('upsScheduleTimeTableViewBtn')
            var refresh = upsEl('upsScheduleTtRefreshBtn')
            if (!listEl || !ttEl) return
            if (upsTimetableVisible) {
                if (!upsTimetableRendered) {
                    upsRenderTimetable(upsSchedules)
                    upsTimetableRendered = true
                }
                listEl.classList.add('hidden')
                ttEl.classList.remove('hidden')
                if (button) button.textContent = 'Day view'
                if (refresh) refresh.classList.remove('hidden')
            } else {
                listEl.classList.remove('hidden')
                ttEl.classList.add('hidden')
                if (button) button.textContent = 'Time Table view'
                if (refresh) refresh.classList.add('hidden')
            }
        }

        // Keeps the read-only weekly summary (the tab behind the modal) in
        // step after any write, so closing the modal never shows stale slots.
        function upsRefreshTab() {
            if (!upState.user || upState.role !== 'doctor' || upState.tab !== 'schedule') return
            var tab = upFindTab(UP_ROLE_META[upState.role], 'schedule')
            if (!tab) return
            upCollect('/doctor-schedules?per_page=100&doctor_id=' + encodeURIComponent(upState.user.user_id)).then(function (res) {
                var byDay = {}
                res.rows.forEach(function (row) {
                    var day = String(row.day_of_week || '').toLowerCase()
                    if (!byDay[day]) byDay[day] = []
                    // Unavailable rows stay in the list so the summary can label
                    // them instead of dropping the slot entirely.
                    var start = upTimeOnly(row.start_time)
                    var end = upTimeOnly(row.end_time)
                    byDay[day].push({ label: start + ' - ' + end, available: row.is_available !== false })
                })
                var labels = [['mon', 'Monday'], ['tue', 'Tuesday'], ['wed', 'Wednesday'], ['thu', 'Thursday'], ['fri', 'Friday'], ['sat', 'Saturday'], ['sun', 'Sunday']]
                upTabCache[upTabScopeKey(tab)] = {
                    days: labels.map(function (pair) {
                        return { day: pair[1], slots: byDay[pair[0]] || [] }
                    }),
                    total: res.rows.length
                }
                if (rolePanels) rolePanels.innerHTML = upTabPanel(tab, false)
            })
        }

        // The schedule tab's Refresh button: blanks the panel to a loading state
        // and refetches the doctor's schedule from the API.
        function upRefreshScheduleTab() {
            if (!upState.user || upState.role !== 'doctor') return
            var tab = upFindTab(UP_ROLE_META[upState.role], 'schedule')
            if (!tab) return
            if (rolePanels) {
                rolePanels.innerHTML = '<div class="rounded-2xl border border-slate-200 p-4"><div class="py-12 text-center text-sm font-medium text-slate-400">Loading schedule...</div></div>'
            }
            loadDoctorSchedule(upState.user).then(function (result) {
                upTabCache[upTabScopeKey(tab)] = result || { days: [], total: 0 }
                upApplyTabCache(tab)
                if (upState.tab === 'schedule' && rolePanels) rolePanels.innerHTML = upTabPanel(tab, false)
            }).catch(function () {
                if (upState.tab === 'schedule' && rolePanels) {
                    rolePanels.innerHTML = '<div class="rounded-2xl border border-slate-200 p-4"><div class="py-12 text-center text-sm font-medium text-rose-500">Failed to load the schedule. Please try again.</div></div>'
                }
            })
        }

        // ── Availability toggle (doctor editing his own clinic hours) ──
        // A physician cannot add or delete clinic hours, so his modal drops the
        // editor and keeps only this: pick a day (optionally narrowed to a
        // start/end range) and flip it available or unavailable. The API resolves
        // the doctor from the caller, so no doctor_id travels with the request.
        function upsSetToggleBusy(busy) {
            ['upsToggleUnavailable', 'upsToggleAvailable'].forEach(function (id) {
                var btn = upsEl(id)
                if (!btn) return
                btn.disabled = !!busy
                btn.classList.toggle('opacity-60', !!busy)
            })
        }

        function upsToggleSlot(isAvailable, slot) {
            if (!upsDoctorId) return
            var day
            var start
            var end
            if (slot) {
                day = upsNormalizeDay(slot.day_of_week)
                start = upsNormalizeTime(slot.start_time)
                end = upsNormalizeTime(slot.end_time)
            } else {
                day = upsNormalizeDay(upsEl('ups_toggle_day') ? upsEl('ups_toggle_day').value : '')
                start = upsNormalizeTime(upsEl('ups_toggle_start') ? upsEl('ups_toggle_start').value : '')
                end = upsNormalizeTime(upsEl('ups_toggle_end') ? upsEl('ups_toggle_end').value : '')
            }
            upsError('')
            upsSuccess('')
            if (!day) { upsError('Pick the day you want to change.'); return }
            // Blank times mean the whole day, matching the hint on the card.
            if (!start && !end) {
                start = '00:00'
                end = '23:59'
            } else if (!start || !end) {
                upsError('Enter both a start and an end time, or leave both blank for the whole day.')
                return
            }
            if (upsMinutes(end) <= upsMinutes(start)) { upsError('End time must be after start time.'); return }

            upsSetToggleBusy(true)
            upRequest('/doctor-schedules/toggle-slot', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    day_of_week: day,
                    start_time: start,
                    end_time: end,
                    is_available: !!isAvailable
                })
            }).then(function (res) {
                upsSetToggleBusy(false)
                if (!res.ok) {
                    var failure = upApiMessage(res, 'Failed to update availability.')
                    // Re-read so the row select never drifts from the database.
                    upsLoadSchedules(String(upsDoctorId), function () { upsError(failure) })
                    return
                }
                upsLoadSchedules(String(upsDoctorId), function () {
                    upsSuccess(isAvailable ? 'Slots marked available.' : 'Slots marked unavailable.')
                })
            }).catch(function () {
                upsSetToggleBusy(false)
                upsLoadSchedules(String(upsDoctorId), function () {
                    upsError('Network error while updating availability.')
                })
            })
        }

        // ── Doctor self-service timetable (ported from doctor_settings) ──
        // The physician selects one or many 1-hour cells and flips their
        // availability, exactly like the My Schedule panel in doctor_settings.
        var upsSelfSlots = []

        function upsSelfSlotKey(day, startMin, endMin) { return day + '|' + startMin + '|' + endMin }

        function upsSelfToggleCell(day, startMin, endMin) {
            var key = upsSelfSlotKey(day, startMin, endMin)
            var idx = -1
            for (var i = 0; i < upsSelfSlots.length; i++) {
                if (upsSelfSlotKey(upsSelfSlots[i].day, upsSelfSlots[i].startMin, upsSelfSlots[i].endMin) === key) { idx = i; break }
            }
            if (idx >= 0) upsSelfSlots.splice(idx, 1)
            else upsSelfSlots.push({ day: day, startMin: startMin, endMin: endMin })
            upsSelfSyncToggleInputs()
            upsRenderSelfTimetable()
        }

        // Mirrors the selection back onto the Toggle Availability card: the day
        // roller takes the shared day (when there is one) and the start / end
        // boxes show the earliest start and the latest end of the selection.
        function upsSelfSyncToggleInputs() {
            var dayEl = upsEl('ups_toggle_day')
            var startEl = upsEl('ups_toggle_start')
            var endEl = upsEl('ups_toggle_end')
            if (!upsSelfSlots.length) {
                if (dayEl) dayEl.value = ''
                upsSyncRoller('ups_toggle_day', 'ups_toggle_day_roller')
                if (startEl) startEl.value = ''
                if (endEl) endEl.value = ''
                return
            }
            var firstDay = upsSelfSlots[0].day
            var allSameDay = upsSelfSlots.every(function (s) { return s.day === firstDay })
            if (dayEl) {
                dayEl.value = allSameDay ? firstDay : ''
                upsSyncRoller('ups_toggle_day', 'ups_toggle_day_roller')
            }
            var minStart = upsSelfSlots[0].startMin
            var maxEnd = upsSelfSlots[0].endMin
            for (var i = 1; i < upsSelfSlots.length; i++) {
                if (upsSelfSlots[i].startMin < minStart) minStart = upsSelfSlots[i].startMin
                if (upsSelfSlots[i].endMin > maxEnd) maxEnd = upsSelfSlots[i].endMin
            }
            if (startEl) startEl.value = upsHourCompact(upsFromMinutes(minStart))
            if (endEl) endEl.value = upsHourCompact(upsFromMinutes(maxEnd))
        }

        // Base clinic hours the admin set. A toggle may only land on one of
        // these boundaries, same rule doctor_settings enforces.
        function upsSelfValidHours() {
            var hours = {}
            upsSchedules.forEach(function (s) {
                var st = upsMinutes(upsNormalizeTime(s && s.start_time))
                var en = upsMinutes(upsNormalizeTime(s && s.end_time))
                if (!isNaN(st)) hours[st] = true
                if (!isNaN(en)) hours[en] = true
            })
            return hours
        }

        function upsRenderSelfTimetable() {
            var ttEl = upsEl('upsSelfTimetable')
            if (!ttEl) return
            if (!upsSchedules.length) {
                ttEl.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-6">No schedules set. Contact admin to set your base schedule.</div>'
                return
            }
            var dayColors = UPS_DAY_COLORS
            var daySchedules = {}
            var globalEarliest = 480
            var globalLatest = 1020

            upsSchedules.forEach(function (s) {
                var dk = upsNormalizeDay(s && s.day_of_week)
                if (!dk) return
                if (!daySchedules[dk]) daySchedules[dk] = []
                daySchedules[dk].push(s)
                var stMin = upsMinutes(upsNormalizeTime(s.start_time))
                var enMin = upsMinutes(upsNormalizeTime(s.end_time))
                if (!isNaN(stMin) && stMin < globalEarliest) globalEarliest = stMin
                if (!isNaN(enMin) && enMin > globalLatest) globalLatest = enMin
            })

            globalEarliest = Math.floor(globalEarliest / 60) * 60
            globalLatest = Math.ceil(globalLatest / 60) * 60

            var timeRows = []
            for (var tm = globalEarliest; tm < globalLatest; tm += 60) {
                var rowEnd = Math.min(tm + 60, globalLatest)
                timeRows.push({ startMin: tm, endMin: rowEnd, label: upsHourCompact(upsFromMinutes(tm)) + '\u2013' + upsHourCompact(upsFromMinutes(rowEnd)) })
            }

            var html = '<div class="overflow-x-auto"><table id="upsSelfTtTable" class="w-full text-[0.72rem] border-collapse">'
            html += '<tr><td class="p-1.5 font-semibold text-slate-600 text-center border bg-slate-50/80" style="min-width:70px">Time</td>'
            UPS_DAYS.forEach(function (dk) {
                var c = dayColors[dk] || dayColors.mon
                html += '<td class="p-1.5 font-semibold text-center border" style="background:' + c.head + ';color:' + c.text + ';border-color:' + c.border + ';min-width:110px">' + UPS_DAY_LABELS[dk] + '</td>'
            })
            html += '</tr>'

            timeRows.forEach(function (row) {
                html += '<tr>'
                html += '<td class="p-1.5 text-center font-medium text-slate-600 border bg-slate-50/80">' + row.label + '</td>'
                UPS_DAYS.forEach(function (dk) {
                    var c = dayColors[dk] || dayColors.mon
                    var slots = daySchedules[dk] || []
                    var matching = []
                    slots.forEach(function (sch) {
                        var sMin = upsMinutes(upsNormalizeTime(sch.start_time))
                        var eMin = upsMinutes(upsNormalizeTime(sch.end_time))
                        if (!isNaN(sMin) && !isNaN(eMin) && sMin >= row.startMin && eMin <= row.endMin) matching.push(sch)
                    })

                    if (matching.length) {
                        var allAvail = matching.every(function (sch) { return sch.is_available !== false })
                        var statusLabel = allAvail ? 'Available' : 'Unavailable'
                        var statusColor = allAvail ? 'bg-emerald-500' : 'bg-rose-500'
                        var txtColor = allAvail ? c.text : '#991b1b'
                        var first = matching[0]
                        var txt = first.room_number != null ? 'Room ' + first.room_number : ''
                        if (first.max_patients != null) txt += (txt ? ' | ' : '') + 'Max ' + first.max_patients

                        var isSelected = false
                        var selKey = upsSelfSlotKey(dk, row.startMin, row.endMin)
                        for (var si = 0; si < upsSelfSlots.length; si++) {
                            if (upsSelfSlotKey(upsSelfSlots[si].day, upsSelfSlots[si].startMin, upsSelfSlots[si].endMin) === selKey) { isSelected = true; break }
                        }
                        var selStyle = isSelected ? 'outline:3px solid #16a34a;outline-offset:-2px;' : ''
                        html += '<td class="p-1.5 text-center border cursor-pointer select-none transition-all hover:brightness-95" style="background:' + c.bg + ';border-color:' + c.border + ';' + selStyle + '" data-day="' + dk + '" data-start="' + row.startMin + '" data-end="' + row.endMin + '">' +
                            '<div class="font-semibold" style="color:' + txtColor + '">' +
                                '<span class="status-dot inline-flex items-center justify-center w-2 h-2 rounded-full ' + statusColor + ' mr-1"></span>' +
                                '<span class="status-label">' + statusLabel + '</span>' +
                            '</div>' +
                            (txt ? '<div class="text-[0.65rem] text-slate-500 mt-0.5">' + txt + '</div>' : '') +
                        '</td>'
                    } else {
                        html += '<td class="p-1.5 text-center border" style="background:' + c.bg + ';border-color:' + c.border + '"><span class="text-slate-300">\u2014</span></td>'
                    }
                })
                html += '</tr>'
            })
            html += '</table></div>'
            ttEl.innerHTML = html

            var tbl = upsEl('upsSelfTtTable')
            if (tbl) {
                tbl.addEventListener('click', function (e) {
                    var td = e.target && e.target.closest ? e.target.closest('td[data-day]') : null
                    if (!td) return
                    var day = td.getAttribute('data-day')
                    var start = parseInt(td.getAttribute('data-start'), 10)
                    var end = parseInt(td.getAttribute('data-end'), 10)
                    if (!isNaN(start) && !isNaN(end) && day) upsSelfToggleCell(day, start, end)
                })
            }
        }

        // Flips just the touched cells in place, no full re-render (matches the
        // doctor_settings updateTtCellsInPlace behaviour).
        function upsSelfUpdateCellsInPlace(isAvailable) {
            var tab = upsEl('upsSelfTtTable')
            if (!tab) return
            upsSelfSlots.forEach(function (sel) {
                var cell = tab.querySelector('td[data-day="' + sel.day + '"][data-start="' + sel.startMin + '"][data-end="' + sel.endMin + '"]')
                if (!cell) return
                var dot = cell.querySelector('.status-dot')
                if (dot) dot.className = 'status-dot inline-flex items-center justify-center w-2 h-2 rounded-full ' + (isAvailable ? 'bg-emerald-500' : 'bg-rose-500') + ' mr-1'
                var labelEl = cell.querySelector('.status-label')
                if (labelEl) {
                    labelEl.textContent = isAvailable ? 'Available' : 'Unavailable'
                    labelEl.style.color = isAvailable ? '' : '#991b1b'
                }
                cell.style.outline = ''
                cell.style.outlineOffset = ''
                upsSchedules.forEach(function (ls) {
                    var dk = upsNormalizeDay(ls.day_of_week)
                    var sMin = upsMinutes(upsNormalizeTime(ls.start_time))
                    var eMin = upsMinutes(upsNormalizeTime(ls.end_time))
                    if (dk === sel.day && sMin >= sel.startMin && eMin <= sel.endMin) ls.is_available = isAvailable
                })
            })
            upsSelfSlots = []
            upsSelfSyncToggleInputs()
        }

        function upsSelfToggleAvailability(isAvailable) {
            var valid = upsSelfValidHours()
            var day = upsNormalizeDay(upsEl('ups_toggle_day') ? upsEl('ups_toggle_day').value : '')
            var startText = upsEl('ups_toggle_start') ? upsEl('ups_toggle_start').value : ''
            var endText = upsEl('ups_toggle_end') ? upsEl('ups_toggle_end').value : ''
            var start = upsMinutes(upsNormalizeTime(startText))
            var end = upsMinutes(upsNormalizeTime(endText))
            upsError('')
            upsSuccess('')
            if (!day) { upsError('Select a day.'); return }
            if (isNaN(start) || startText === '') { upsError('Enter a valid start time (e.g. 8am).'); return }
            if (isNaN(end) || endText === '') { upsError('Enter a valid end time (e.g. 5pm).'); return }
            if (!valid[start]) { upsError('Start time "' + startText + '" is not in your schedule.'); return }
            if (!valid[end]) { upsError('End time "' + endText + '" is not in your schedule.'); return }
            if (start >= end) { upsError('End time must be after start time.'); return }

            var btn = isAvailable ? upsEl('upsToggleAvailable') : upsEl('upsToggleUnavailable')
            if (btn) { btn.disabled = true; btn.classList.add('opacity-60') }

            upRequest('/doctor-schedules/toggle-slot', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    day_of_week: day,
                    start_time: upsFromMinutes(start),
                    end_time: upsFromMinutes(end),
                    is_available: !!isAvailable
                })
            }).then(function (res) {
                if (btn) { btn.disabled = false; btn.classList.remove('opacity-60') }
                if (!res.ok) {
                    upsError(upApiMessage(res, 'Failed to update availability.'))
                    return
                }
                upsSuccess(isAvailable ? 'Slots marked as available.' : 'Slots marked as unavailable.')
                upsSelfUpdateCellsInPlace(isAvailable)
                upsRefreshTab()
            }).catch(function () {
                if (btn) { btn.disabled = false; btn.classList.remove('opacity-60') }
                upsError('Network error while updating availability.')
            })
        }

        // Applies the viewer's permissions to the modal: an admin keeps the full
        // editor, a physician sees only the availability controls.
        function upsApplyMode() {
            var card = upsEl('upsScheduleToggleCard')
            var addToggle = upsEl('upsScheduleAddToggle')
            var formWrap = upsEl('upsScheduleFormWrap')
            var bulk = upsEl('upsScheduleBulkActions')
            var subtitle = upsEl('upsScheduleSubtitle')
            var existingBlock = upsEl('upsScheduleExistingBlock')
            var selfSection = upsEl('upsSelfScheduleSection')
            if (card) card.classList.toggle('hidden', !upsSelfMode)
            if (addToggle) addToggle.classList.toggle('hidden', upsSelfMode)
            if (bulk) bulk.classList.toggle('hidden', upsSelfMode)
            // A physician gets the clickable weekly timetable (doctor_settings
            // style) instead of the admin's grouped slot list with checkboxes.
            if (existingBlock) existingBlock.classList.toggle('hidden', upsSelfMode)
            if (selfSection) selfSection.classList.toggle('hidden', !upsSelfMode)
            if (upsSelfMode && formWrap) formWrap.classList.add('hidden')
            if (subtitle) {
                subtitle.textContent = upsSelfMode
                    ? 'Set your clinic hours available or unavailable (resets daily).'
                    : 'Add time slots and view existing schedules.'
            }
        }

        function upsOpen() {
            var modal = upsEl('upsScheduleModal')
            if (!modal || !upState.user) return
            // Belt and braces: the opener button is not rendered for roles that
            // may not write a schedule, and neither is the editor.
            if (!upCanManageDoctorSchedule()) return
            upsDoctorId = String(upState.user.user_id)
            // A physician managing his own profile only flips availability; an
            // admin keeps the add / edit / delete editor.
            upsSelfMode = upSignedInRole() === 'doctor'
            upsSelfSlots = []
            upsResetForm()
            upsSelfSyncToggleInputs()
            var wrap = upsEl('upsScheduleFormWrap')
            var addToggle = upsEl('upsScheduleAddToggle')
            if (wrap) wrap.classList.add('hidden')
            if (addToggle) addToggle.textContent = '+ Add Schedule'
            upsApplyMode()
            var title = upsEl('upsScheduleTitle')
            if (title) title.textContent = 'Manage Schedule | ' + upName(upState.user)
            upsSetTimetable(false)
            upsTimetableRendered = false
            modal.classList.remove('hidden')
            modal.classList.add('flex')
            upsLoadSchedules(upsDoctorId)
        }

        function upsClose() {
            var modal = upsEl('upsScheduleModal')
            if (modal) {
                modal.classList.add('hidden')
                modal.classList.remove('flex')
            }
            upsDoctorId = null
            upsResetForm()
            upsSelfSlots = []
            upsError('')
            upsSuccess('')
            var wrap = upsEl('upsScheduleFormWrap')
            var addToggle = upsEl('upsScheduleAddToggle')
            if (wrap) wrap.classList.add('hidden')
            if (addToggle) addToggle.textContent = '+ Add Schedule'
        }

        // The modal's Refresh: swap whichever view is on screen for a loading
        // state, refetch this doctor's slots and re-render. Shared by the header
        // Refresh and the Time Table view's Refresh.
        function upsRefreshSchedule() {
            if (!upsDoctorId) return
            if (upsSelfMode) {
                var selfTt = upsEl('upsSelfTimetable')
                if (selfTt) selfTt.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-6">Loading schedule...</div>'
            } else if (upsTimetableVisible) {
                var adminTt = upsEl('upsScheduleTimeTableView')
                if (adminTt) adminTt.innerHTML = '<div class="text-center text-[0.78rem] text-slate-400 py-6">Loading schedule...</div>'
            }
            upsTimetableRendered = false
            upsLoadSchedules(String(upsDoctorId), function () {
                if (upsTimetableVisible) {
                    upsRenderTimetable(upsSchedules)
                    upsTimetableRendered = true
                }
            })
        }

        function upsSubmit() {
            if (!upsDoctorId) {
                upsError('Select a doctor to manage schedules.')
                return
            }
            upsError('')
            upsSuccess('')

            upsSyncTime('start')
            upsSyncTime('end')
            var start = upsReadTime('start')
            var end = upsReadTime('end')
            var fromDay = upsNormalizeDay(upsEl('ups_sched_from_day') ? upsEl('ups_sched_from_day').value : '')
            var toDay = upsNormalizeDay(upsEl('ups_sched_to_day') ? upsEl('ups_sched_to_day').value : '')
            var maxEl = upsEl('ups_sched_max')
            var roomEl = upsEl('ups_sched_room')
            var slotEl = upsEl('ups_sched_slot_minutes')
            var slotMinutes = slotEl && slotEl.value ? parseInt(String(slotEl.value), 10) : 30
            if (!slotMinutes || isNaN(slotMinutes)) slotMinutes = 30

            if (!start || !end) {
                upsError('Start time and end time are required.')
                return
            }
            if (!fromDay) {
                upsError('Day is required.')
                return
            }
            var startMinutes = upsMinutes(start)
            var endMinutes = upsMinutes(end)
            if (isNaN(startMinutes) || isNaN(endMinutes) || endMinutes <= startMinutes) {
                upsError('End time must be after start time.')
                return
            }
            if (!upsEditingId && (endMinutes - startMinutes) % slotMinutes !== 0) {
                upsError('Time range must be divisible by ' + slotMinutes + ' minutes.')
                return
            }

            var body = {}
            if (maxEl && maxEl.value) body.max_patients = parseInt(maxEl.value, 10)
            var roomRaw = roomEl ? String(roomEl.value || '').trim() : ''
            if (roomRaw !== '') {
                // Free text - a room may be "101" or "Lab A".
                body.room_number = roomRaw
            } else {
                body.room_number = null
            }

            var path = '/doctor-schedules'
            var method = 'POST'
            if (upsEditingId) {
                path += '/' + encodeURIComponent(upsEditingId)
                method = 'PUT'
                body.day_of_week = fromDay
                body.start_time = start
                body.end_time = end
            } else {
                body.doctor_id = parseInt(String(upsDoctorId), 10)
                body.from_day = fromDay
                body.to_day = toDay
                body.start_time = start
                body.end_time = end
                body.slot_minutes = slotMinutes
            }

            upsSetSubmitting(true)
            upRequest(path, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            }).then(function (res) {
                if (!res.ok) {
                    upsError(upApiMessage(res, 'Failed to save schedule.'))
                    return
                }
                var message = upsEditingId ? 'Slot updated.' : 'Slots generated.'
                if (!upsEditingId && res.data && (res.data.created != null || res.data.updated != null)) {
                    var created = parseInt(res.data.created || 0, 10)
                    var updated = parseInt(res.data.updated || 0, 10)
                    if (isNaN(created)) created = 0
                    if (isNaN(updated)) updated = 0
                    message = 'Slots generated. Created ' + created + ', updated ' + updated + '.'
                }
                upsSuccess(message)
                upsResetForm()
                upsLoadSchedules(String(upsDoctorId))
            }).catch(function () {
                upsError('Network error while saving schedule.')
            }).finally(function () {
                upsSetSubmitting(false)
            })
        }

        // =====================================================================
        // RENDERERS
        // =====================================================================
        function upTabClass(on) {
            return 'up-tab px-3 py-2 -mb-px text-[0.78rem] font-semibold border-b-2 transition-colors ' +
                (on ? 'border-green-600 text-green-700' : 'border-transparent text-slate-500 hover:text-slate-700')
        }

        function upFindTab(meta, key) {
            var tabs = (meta && meta.tabs) || []
            for (var i = 0; i < tabs.length; i++) {
                if (tabs[i].key === key) return tabs[i]
            }
            return null
        }

        function upSetText(id, value) {
            var el = document.getElementById(id)
            if (el) el.textContent = (value === undefined || value === null || value === '') ? '\u2014' : value
        }

        // The dependents tab doubles as the guardian/parent tab for a dependent
        // patient: same list, opposite direction of the relationship.
        function upTabLabel(tab) {
            if (tab.key === 'dependents' && upState.user && upState.user.is_dependent) return 'Guardian / Parent'
            // Only an admin - or the physician on his own profile - may act on
            // the schedule, so everybody else reads it plainly as "Schedule".
            if (tab.key === 'schedule' && !upCanManageDoctorSchedule()) return 'Schedule'
            return tab.label
        }

        function upIsOwnProfile() {
            return typeof window.mhoIsSignedInUser === 'function' && window.mhoIsSignedInUser(upState.user)
        }

        // A user may open the audit trail on their own profile whatever their
        // role; an admin may open it on anyone's. Mirrors the rule enforced by
        // DashboardController::activityLogs() - this is presentation only.
        function upCanViewActivityTrail() {
            if (upSignedInRole() === 'admin') return true
            return upIsOwnProfile()
        }

        function upRenderTabs() {
            if (!tabBar) return
            var meta = UP_ROLE_META[upState.role]
            var tabs = (meta && meta.tabs) || []

            // Audit-only: the trail is the whole view, so the profile-details
            // tab is dropped with the rest and never rendered.
            if (upState.activityOnly) {
                var trail = null
                for (var t = 0; t < tabs.length; t++) {
                    if (tabs[t].key === 'activity') { trail = tabs[t]; break }
                }
                tabBar.innerHTML = trail
                    ? '<button type="button" data-up-tab="activity" class="' + upTabClass(true) + '">' + upEscape(upTabLabel(trail)) + '</button>'
                    : ''
                return
            }

            var html = '<button type="button" data-up-tab="profile" class="' + upTabClass(upState.tab === 'profile') + '">Profile details</button>'
            for (var i = 0; i < tabs.length; i++) {
                if (tabs[i].adminOnly && upSignedInRole() !== 'admin') continue
                if (tabs[i].selfOrAdmin && !upCanViewActivityTrail()) continue
                if (tabs[i].selfOnlyRoles && tabs[i].selfOnlyRoles.indexOf(upSignedInRole()) !== -1 && !upIsOwnProfile()) continue
                if (tabs[i].visibleTo && tabs[i].visibleTo.indexOf(upSignedInRole()) === -1) continue
                html += '<button type="button" data-up-tab="' + upEscape(tabs[i].key) + '" class="' + upTabClass(upState.tab === tabs[i].key) + '">' + upEscape(upTabLabel(tabs[i])) + '</button>'
            }
            tabBar.innerHTML = html
        }

        function upApplyTabCache(tab) {
            var cached = upTabCache[upTabScopeKey(tab)]
            if (tab.type === 'schedule') return cached || null
            if (tab.type === 'verification') {
                tab.verification = cached ? (cached.verification || null) : null
                tab.document = cached ? (cached.document || null) : null
                return cached || null
            }
            tab.rows = cached ? cached.rows : []
            if (tab.key === 'lab' && cached && cached.options && cached.options.length) {
                tab.filter = { col: 1, label: 'Department', allLabel: 'All departments', options: cached.options }
            }
            return cached || null
        }

        function upSetTab(key) {
            // Audit-only views render one tab, so nothing else is reachable
            // even when a caller asks for it by name.
            if (upState.activityOnly) key = 'activity'
            upState.tab = key
            var meta = UP_ROLE_META[upState.role]
            var buttons = tabBar ? tabBar.querySelectorAll('[data-up-tab]') : []
            Array.prototype.forEach.call(buttons, function (btn) {
                btn.className = upTabClass(btn.getAttribute('data-up-tab') === key)
            })

            // Edit Info belongs to the profile details tab only - the historical
            // tabs are read-only (patients keep Generate records there). Leaving
            // the tab also drops editing mode so the form is never left applied.
            if (key !== 'profile') {
                if (upState.editing) upSetEditing(false)
                if (editButton) {
                    editButton.classList.add('hidden')
                    editButton.classList.remove('inline-flex')
                }
            } else if (editButton) {
                editButton.classList.remove('hidden')
                editButton.classList.add('inline-flex')
            }

            if (key === 'profile') {
                if (profilePanel) profilePanel.classList.remove('hidden')
                if (rolePanels) {
                    rolePanels.classList.add('hidden')
                    rolePanels.innerHTML = ''
                }
                return
            }

            if (profilePanel) profilePanel.classList.add('hidden')
            if (!rolePanels) return

            rolePanels.classList.remove('hidden')
            var tab = upFindTab(meta, key)
            // Gated tabs stay unreachable by name even if their button was
            // never rendered (e.g. a stale tab key restored from state).
            if (tab && tab.adminOnly && upSignedInRole() !== 'admin') tab = null
            if (tab && tab.selfOrAdmin && !upCanViewActivityTrail()) tab = null
            if (tab && tab.selfOnlyRoles && tab.selfOnlyRoles.indexOf(upSignedInRole()) !== -1 && !upIsOwnProfile()) tab = null
            if (tab && tab.visibleTo && tab.visibleTo.indexOf(upSignedInRole()) === -1) tab = null
            if (!tab) {
                rolePanels.innerHTML = ''
                return
            }
            upLoadTab(tab)
        }

        // Renders the current tab from cache, or fetches it once and re-renders.
        function upLoadTab(tab) {
            var cacheKey = upTabScopeKey(tab)
            var cached = upTabCache[cacheKey]

            if (cached) {
                upApplyTabCache(tab)
                if (rolePanels) rolePanels.innerHTML = upTabPanel(tab, false)
                return Promise.resolve()
            }

            if (rolePanels) rolePanels.innerHTML = upTabPanel(tab, true)

            // Every loader needs the resolved role user; the profile renders again
            // once resolution finishes (see upSetRole).
            if (!upState.user) return Promise.resolve()

            var subject = tab.scoped === false ? null : upState.user
            return Promise.resolve(tab.load(subject, upState.role)).then(function (result) {
                upTabCache[cacheKey] = result || { rows: [], total: 0 }
                upApplyTabCache(tab)
                if (upState.tab === tab.key && rolePanels) rolePanels.innerHTML = upTabPanel(tab, false)
            }).catch(function () {
                upTabCache[cacheKey] = { rows: [], total: 0 }
                upApplyTabCache(tab)
                if (upState.tab === tab.key && rolePanels) {
                    rolePanels.innerHTML = upTabPanel(tab, false)
                    upTableFeedback('Could not load this list. Please try again.')
                }
            })
        }

        function upTabPanel(tab, loading) {
            if (tab.type === 'schedule') {
                var cached = upTabCache[upTabScopeKey(tab)]
                return upScheduleMarkup(cached ? cached.days : null)
            }
            if (tab.type === 'verification') return upVerificationMarkup(tab, loading)
            return upTableMarkup(tab, upState.role, loading)
        }

        function upSetEditing(on) {
            upState.editing = !!on
            var portalEmail = document.getElementById('upPortalEmail')
            if (portalEmail) portalEmail.disabled = !upState.editing
            Array.prototype.forEach.call(page.querySelectorAll('[data-up-view-block]'), function (el) {
                el.classList.toggle('hidden', upState.editing)
            })
            Array.prototype.forEach.call(page.querySelectorAll('[data-up-edit-block]'), function (el) {
                el.classList.toggle('hidden', !upState.editing)
            })
            // The Opol residency flag is set by staff/admin only. A patient
            // editing their own profile must never see the control, so it is
            // gated on the signed-in role on top of the edit-mode toggle above.
            var viewerIsStaff = upSignedInRole() !== 'patient'
            Array.prototype.forEach.call(page.querySelectorAll('[data-up-opol-editable]'), function (el) {
                el.classList.toggle('hidden', !(upState.editing && viewerIsStaff))
            })
            // Edit Info shares the action bar with the Cancel / Save changes
            // pair, so it steps aside while editing.
            if (editButton && upState.tab === 'profile') {
                editButton.classList.toggle('hidden', upState.editing)
                editButton.classList.toggle('inline-flex', !upState.editing)
            }
            // Entering edit mode always re-seeds the controls from the loaded
            // record, so the role dropdown cannot keep a stale selection and a
            // cancelled edit leaves no leftovers behind.
            if (upState.editing) upRenderFields()
        }

        // ── Field mapping: DB column -> markup key ──
        // Only doctors and lab personnel carry a designation; the remaining
        // staff roles have none, so the field is locked for them.
        function upHasDesignation(roleKey) {
            return roleKey === 'doctor' || roleKey === 'laboratory_personnel'
        }

        function upViewValue(key, user, roleKey) {
            if (!user) return ''
            var isPatient = roleKey === 'patient'
            switch (key) {
                // Position is the account role, never the designation, so a doctor
                // with no designation set still reads as "Doctor" here.
                case 'position': return UP_ROLE_META[roleKey]
                    ? UP_ROLE_META[roleKey].label
                    : upTitle(user.role)
                case 'firstName': return upText(user.firstname, '')
                case 'middleName': return upText(user.middlename, '')
                case 'lastName': return upText(user.lastname, '')
                case 'sex': return upText(user.sex, '')
                case 'birthdate': return upDateOnly(user.birthdate)
                case 'email': return upText(user.email, '')
                case 'contact': return upText(user.contact_number, '')
                case 'employmentStatus': return upTitle(user.employment_status)
                case 'prcLicense': return upText(user.prc_license, '')
                case 'philhealth': return upText(user.philhealth_number, '')
                case 'philhealthMember': return user.philhealth_member ? 'Yes' : 'No'
                case 'ptrNumber': return upText(user.ptr_number, '')
                case 'designation': return upText(user.designation, '')
                case 'emergencyName': return upText(user.emergency_contact, '')
                case 'emergencyNumber': return upText(user.emergency_contact_number, '')
                case 'activeInService': return user.active_in_service ? 'Yes' : 'No'
                case 'hireDate': return upDateOnly(user.hire_date)
                case 'civilStatus': return upText(user.civil_status, '')
                case 'nationality': return upText(user.nationality, '')
                case 'occupation': return upText(user.occupation, '')
                case 'barangay': return upText(user.barangay_name, '')
                case 'address': return upText(user.address, '')
                case 'portalStatus': return isPatient ? upPortalStatusText(user) : ''
                case 'registeredAt': return upDateOnly(user.created_at)
                default: return ''
            }
        }

        function upRenderHero() {
            var roleKey = upState.role
            var meta = UP_ROLE_META[roleKey]
            var user = upState.user
            var isPatient = roleKey === 'patient'

            upSetText('upHeroName', user ? upLastFirst(user) : '-')
            upSetText('upHeroDesignation', user
                ? (isPatient ? (user.is_dependent ? 'Dependent patient' : 'Patient') : upText(user.designation, meta.label))
                : '')

            var roleBadge = document.getElementById('upHeroRoleBadge')
            if (roleBadge) {
                roleBadge.textContent = meta.label
                roleBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border ' + meta.badgeClass
            }

            var activeBadge = document.getElementById('upHeroActiveBadge')
            if (activeBadge) {
                var active = isPatient
                    ? { on: !!(user && user.account_activated), onLabel: 'Portal active', offLabel: 'Portal inactive' }
                    : { on: !!(user && !upIsInactive(user)), onLabel: 'Active', offLabel: 'Inactive' }
                activeBadge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border ' +
                    (active.on ? 'bg-green-50 text-green-700 border-green-200' : 'bg-slate-100 text-slate-500 border-slate-200')
                var activeLabel = activeBadge.querySelector('span:last-child')
                if (activeLabel) activeLabel.textContent = active.on ? active.onLabel : active.offLabel
                activeBadge.title = isPatient
                    ? 'Whether the patient can sign in to the mobile portal.'
                    : (active.on
                        ? 'Signed in within the last ' + UP_INACTIVE_DAYS + ' days.'
                        : 'No sign-in recorded in the last ' + UP_INACTIVE_DAYS + ' days.')
            }

            // Employee # is a staff-only identifier; the patient view has no
            // equivalent, so the whole slot is dropped there.
            var empWrap = document.getElementById('upHeroUserIdWrap')
            if (empWrap) empWrap.classList.toggle('hidden', isPatient)
            upSetText('upHeroUserId', user ? upText(user.employee_number, '') : '')
            upSetText('upHeroHireDateLabel', isPatient ? 'Registered on' : 'Hire date')
            upSetText('upHeroEmail', user ? upText(user.email, '') : '')
            upSetText('upHeroContact', user ? upText(user.contact_number, '') : '')
            upSetText('upHeroHireDate', user ? (isPatient ? upDateOnly(user.created_at) : upDateOnly(user.hire_date)) : '')
            upSetText('upHeroLastLogin', user ? upLastLoginText(user) : '')

            upRenderStats()
        }

        // ── Activity recency - drives the Active/Inactive badge ──
        // An account is considered inactive once it has gone a month without a
        // sign-in; last_login_at is null for accounts that never signed in, so
        // created_at stands in as the reference point.
        function upLastLoginText(user) {
            if (!user) return ''
            return user.last_login_at ? upDateOnly(user.last_login_at) : 'Never'
        }

        function upIsInactive(user) {
            if (!user) return false
            var iso = upParseDate(upText(user.last_login_at, '') || upText(user.created_at, ''))
            if (!iso) return false
            var then = new Date(iso + 'T00:00:00')
            if (isNaN(then.getTime())) return false
            return (Date.now() - then.getTime()) > UP_INACTIVE_DAYS * 24 * 60 * 60 * 1000
        }

        function upRenderStats() {
            if (!heroStats) return
            var stats = upState.stats || []
            var html = ''
            for (var i = 0; i < stats.length; i++) {
                html += '<div class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-center min-w-[92px]">'
                html += '<p class="text-[0.63rem] uppercase tracking-wider text-slate-400 font-semibold">' + upEscape(stats[i].label) + '</p>'
                html += '<p class="text-[0.95rem] font-semibold text-slate-800 mt-0.5">' + upEscape(stats[i].value) + '</p>'
                html += '</div>'
            }
            heroStats.innerHTML = html
        }

        // ── Patient type verification badge (patient role only) ──
        // The approved verification's type is what the badge reports: an
        // approved "none" request reads as a plain verified patient, while
        // senior/pwd/pregnant are called out by name.
        var UP_VERIFY_LABELS = {
            pwd: 'PWD Patient',
            pregnant: 'Pregnant Patient',
            senior: 'Senior Patient',
            hinterlands: 'Hinterlands Patient'
        }

        function upRenderVerification() {
            var badge = document.getElementById('upHeroVerifyBadge')
            if (!badge) return
            var user = upState.user
            if (upState.role !== 'patient' || !user) {
                // `.inline-flex` outranks `.hidden` in the compiled stylesheet,
                // so the display class has to go as well.
                badge.classList.add('hidden')
                badge.classList.remove('inline-flex')
                return
            }
            var pending = !!user.has_pending_verification
            var type = upState.verificationType
            var label = document.getElementById('upHeroVerifyLabel')
            if (pending) {
                badge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border bg-amber-50 text-amber-700 border-amber-200'
                badge.title = 'A patient type verification is still awaiting approval.'
                if (label) label.textContent = 'Pending verification'
                return
            }
            badge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border bg-green-50 text-green-700 border-green-200'
            badge.title = type
                ? 'Patient account verified as ' + UP_VERIFY_LABELS[type] + '.'
                : 'Patient account verified.'
            if (label) label.textContent = UP_VERIFY_LABELS[type] || 'Verified Patient'
        }

        // Pulls the single approved verification that decides the badge label.
        function upLoadVerification() {
            if (upState.role !== 'patient' || !upState.user) {
                upState.verificationType = null
                upRenderVerification()
                return Promise.resolve()
            }
            var patientId = upState.user.user_id
            return upCollect('/patient-verifications?per_page=1&status=approved&patient_id=' + encodeURIComponent(patientId)).then(function (res) {
                if (upState.role !== 'patient' || !upState.user || upState.user.user_id !== patientId) return
                var row = res.rows.length ? res.rows[0] : null
                upState.verificationType = row && row.type ? String(row.type).toLowerCase() : null
                upRenderVerification()
            }).catch(function () {
                if (upState.role !== 'patient' || !upState.user || upState.user.user_id !== patientId) return
                upState.verificationType = null
                upRenderVerification()
            })
        }

        // ── Verification tab: the submitted request plus the uploaded ID ──
        // The document route is bearer-authenticated, so the bytes are fetched
        // with the token and shown from a blob: URL. Pointing the <img> at the
        // API URL would send only the session cookie and come back 401.
        var upVerificationDocUrl = null

        function upReleaseVerificationDoc() {
            if (upVerificationDocUrl && window.URL && typeof window.URL.revokeObjectURL === 'function') {
                window.URL.revokeObjectURL(upVerificationDocUrl)
            }
            upVerificationDocUrl = null
            // Cached panels still point at the revoked URL, so drop those
            // entries and let the tab fetch the document again.
            var suffix = ':verification'
            Object.keys(upTabCache).forEach(function (key) {
                if (key.slice(-suffix.length) === suffix) delete upTabCache[key]
            })
        }

        function upVerificationDocKind(path, contentType) {
            var type = String(contentType || '').toLowerCase()
            if (type.indexOf('image/') === 0) return 'image'
            if (type.indexOf('pdf') !== -1) return 'pdf'
            var ext = String(path || '').split('.').pop().toLowerCase()
            if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].indexOf(ext) !== -1) return 'image'
            return ext === 'pdf' ? 'pdf' : ''
        }

        function upFetchVerificationDoc(url, path) {
            upReleaseVerificationDoc()
            if (!url || typeof window.apiFetch !== 'function') return Promise.resolve(null)

            return window.apiFetch(url, { method: 'GET', responseType: 'blob' })
                .then(function (response) {
                    if (!response.ok) throw new Error('Failed to load document.')
                    var contentType = response.headers ? (response.headers.get('Content-Type') || '') : ''
                    return response.blob().then(function (blob) {
                        if (!blob || !blob.size || !window.URL || typeof window.URL.createObjectURL !== 'function') {
                            throw new Error('Preview is not supported in this browser.')
                        }
                        upVerificationDocUrl = window.URL.createObjectURL(blob)
                        return { url: upVerificationDocUrl, kind: upVerificationDocKind(path, contentType || blob.type) }
                    })
                })
                .catch(function () {
                    upVerificationDocUrl = null
                    return null
                })
        }

        function loadPatientVerification(patient) {
            var patientId = patient && patient.user_id != null ? patient.user_id : null
            if (!patientId) return Promise.resolve({ rows: [], total: 0, verification: null, document: null })

            return upCollect('/patient-verifications?per_page=1&sort=date_desc&patient_id=' + encodeURIComponent(patientId))
                .then(function (res) {
                    var row = res.rows.length ? res.rows[0] : null
                    if (!row || !row.document_path) {
                        upReleaseVerificationDoc()
                        return { rows: [], total: 0, verification: row, document: null }
                    }
                    return upFetchVerificationDoc(row.document_url, row.document_path).then(function (doc) {
                        return { rows: [], total: 0, verification: row, document: doc }
                    })
                })
                .catch(function () {
                    return { rows: [], total: 0, verification: null, document: null }
                })
        }

        function upVerificationMarkup(tab, loading) {
            var row = tab.verification || null
            var doc = tab.document || null

            var html = '<div class="rounded-2xl border border-slate-200 overflow-hidden">'
            html += '<div class="px-4 sm:px-5 py-3.5 border-b border-slate-200">'
            html += '<h2 class="text-sm font-semibold text-slate-900">Patient verification</h2>'
            html += '<p class="text-[0.75rem] text-slate-500">Patient type request and the uploaded ID document</p>'
            html += '</div>'

            if (loading) {
                html += '<div class="py-12 text-center text-sm font-medium text-slate-400">Loading verification...</div></div>'
                return html
            }
            if (!row) {
                html += '<div class="py-12 text-center text-sm font-medium text-slate-400">No verification submitted.</div></div>'
                return html
            }

            html += '<div class="p-4">'
            var status = String(row.status || '').toLowerCase()
            var statusClass = status === 'approved'
                ? 'bg-green-50 text-green-700 border-green-200'
                : (status === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200')

            html += '<div class="flex flex-wrap items-center gap-2 mb-4">'
            html += '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border ' + statusClass + '">' + upEscape(upTitle(row.status) || 'Unknown') + '</span>'
            html += '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[0.68rem] font-semibold border bg-slate-50 text-slate-600 border-slate-200">' + upEscape(UP_VERIFY_LABELS[String(row.type || '').toLowerCase()] || upTitle(row.type) || 'No type') + '</span>'
            html += '</div>'

            var facts = [
                ['Submitted', upDateOnly(row.created_at)],
                ['Verified by', row.verifier ? upName(row.verifier, '') : ''],
                ['Verified on', upDateOnly(row.verified_at)]
            ]
            html += '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">'
            for (var i = 0; i < facts.length; i++) {
                html += '<div class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">'
                html += '<p class="text-[0.63rem] uppercase tracking-wider text-slate-400 font-semibold">' + upEscape(facts[i][0]) + '</p>'
                html += '<p class="text-[0.8rem] font-semibold text-slate-800 mt-0.5">' + upEscape(facts[i][1] || '-') + '</p>'
                html += '</div>'
            }
            html += '</div>'

            if (upText(row.remarks, '')) {
                html += '<div class="rounded-xl border border-slate-200 px-3 py-2 mb-4">'
                html += '<p class="text-[0.63rem] uppercase tracking-wider text-slate-400 font-semibold">Remarks</p>'
                html += '<p class="text-[0.78rem] text-slate-700 mt-0.5 whitespace-pre-line">' + upEscape(row.remarks) + '</p>'
                html += '</div>'
            }

            html += '<div class="rounded-xl border border-slate-200 overflow-hidden">'
            html += '<div class="flex items-center justify-between gap-2 px-3 py-2.5 border-b border-slate-200 bg-slate-50">'
            html += '<p class="text-[0.72rem] text-slate-500 font-semibold">Uploaded ID document</p>'
            if (row.document_url) {
                html += '<a href="#" data-document-url="' + upEscape(row.document_url) + '" class="text-[0.72rem] font-semibold text-green-700 underline hover:text-green-800">Open full size</a>'
            }
            html += '</div>'

            if (doc && doc.kind === 'image') {
                html += '<div class="bg-white p-3 flex items-center justify-center min-h-[320px]">'
                html += '<img src="' + upEscape(doc.url) + '" alt="Patient ID document" class="max-h-[520px] w-auto object-contain rounded-lg border border-line" />'
                html += '</div>'
            } else if (doc && doc.kind === 'pdf') {
                html += '<iframe src="' + upEscape(doc.url) + '" title="Patient ID document" class="w-full h-[520px] bg-white"></iframe>'
            } else if (doc) {
                html += '<div class="px-3 py-10 text-center text-sm font-medium text-slate-400">This file cannot be previewed here - use "Open full size".</div>'
            } else {
                html += '<div class="px-3 py-10 text-center text-sm font-medium text-slate-400">No document uploaded.</div>'
            }
            html += '</div>'

            html += '</div></div>'
            return html
        }

        // ── Patient Portal card (same behaviour as the patient_records modal) ──
        function upPortalIsActivated(user) { return !!(user && user.account_activated) }

        function upPortalStatusText(user) {
            return upPortalIsActivated(user) ? 'Activated' : 'Not activated'
        }

        function upPortalHintText(user) {
            if (upPortalIsActivated(user)) return 'The patient can sign in to the mobile portal with the email above.'
            var email = upText(user && user.email, '')
            return email
                ? 'Portal access will be emailed to ' + email + '.'
                : 'Add an email address first, then activate the portal.'
        }

        function upSyncPortal() {
            var user = upState.user
            var activated = upPortalIsActivated(user)

            var statusEl = document.getElementById('upPortalStatus')
            if (statusEl) {
                statusEl.textContent = upPortalStatusText(user)
                statusEl.className = 'mt-1 text-[0.8rem] font-semibold ' + (activated ? 'text-green-700' : 'text-amber-700')
            }
            var hintEl = document.getElementById('upPortalHint')
            if (hintEl) {
                hintEl.className = 'mt-1 text-[0.72rem] ' + (activated ? 'text-slate-500' : 'text-amber-700')
                hintEl.textContent = upPortalHintText(user)
            }
            var activateBtn = document.getElementById('upActivatePortalBtn')
            if (activateBtn) {
                activateBtn.classList.toggle('hidden', activated)
                activateBtn.classList.toggle('inline-flex', !activated)
            }
            var resendBtn = document.getElementById('upPortalResendBtn')
            if (resendBtn) {
                // Only staff who may actually call resend-credentials see it, and
                // only once the portal is activated - there are no credentials to
                // resend before that. `inline-flex` is the button's base display
                // class, so it has to be removed too or `hidden` loses.
                var canResend = activated && upCanResendCredentials()
                resendBtn.classList.toggle('hidden', !canResend)
                resendBtn.classList.toggle('inline-flex', canResend)
            }
        }

        // ── Inline feedback banners ──
        var UP_FEEDBACK_BASE = 'rounded-2xl border px-3 py-2 text-[0.78rem] '
        var UP_HINT_BASE = 'rounded-lg border px-3 py-2 text-[0.72rem] '

        function upFeedback(el, tone, message, base) {
            if (!el) return
            // Success banners are transient confirmations; without this they stayed
            // on screen long after the action and read like stale/cached output.
            if (el.__upFeedbackTimer) {
                clearTimeout(el.__upFeedbackTimer)
                el.__upFeedbackTimer = null
            }
            if (!message) {
                el.className = 'hidden'
                el.textContent = ''
                return
            }
            var cls = base || UP_FEEDBACK_BASE
            if (tone === 'error') cls += 'border-rose-200 bg-rose-50 text-rose-700'
            else if (tone === 'success') cls += 'border-emerald-200 bg-emerald-50 text-emerald-700'
            else cls += 'border-slate-200 bg-slate-50 text-slate-600'
            el.className = cls
            el.textContent = message
            if (tone === 'success') {
                el.__upFeedbackTimer = setTimeout(function () {
                    el.__upFeedbackTimer = null
                    el.className = 'hidden'
                    el.textContent = ''
                }, 4000)
            }
        }

        function upToast(message, tone) {
            if (!message) return
            if (typeof window.showToast === 'function') {
                window.showToast(message, tone === 'error' ? 'error' : (tone === 'success' ? 'success' : 'info'))
            }
        }

        // Table-level feedback (sits above the table markup).
        function upTableFeedback(message, tone) {
            var el = rolePanels ? rolePanels.querySelector('[data-up-table-msg]') : null
            if (!el) return
            if (!message) { el.className = 'hidden'; el.textContent = ''; return }
            el.className = 'mb-3 rounded-lg border px-3 py-2 text-[0.72rem] ' +
                (tone === 'success' ? 'border-green-200 bg-green-50 text-green-700' : 'border-rose-200 bg-rose-50 text-rose-700')
            el.textContent = message
        }

        // ── Field rendering: view values + edit inputs ──
        function upRenderFields() {
            var user = upState.user
            var roleKey = upState.role

            Array.prototype.forEach.call(page.querySelectorAll('[data-up-view]'), function (el) {
                var key = el.getAttribute('data-up-view')
                var value = upViewValue(key, user, roleKey)
                el.textContent = value === '' ? '\u2014' : value
            })

            Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputSex"]'), function (radio) {
                radio.checked = !!user && String(user.sex || '').toLowerCase() === String(radio.value).toLowerCase()
            })

            Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputActive"]'), function (radio) {
                var on = !!(user && user.active_in_service)
                radio.checked = String(radio.value).toLowerCase() === 'yes' ? on : !on
            })

            Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputOpol"]'), function (radio) {
                var on = !!(user && user.from_opol)
                radio.checked = String(radio.value).toLowerCase() === 'yes' ? on : !on
            })

            Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputPhilhealthMember"]'), function (radio) {
                var on = !!(user && user.philhealth_member)
                radio.checked = String(radio.value).toLowerCase() === 'yes' ? on : !on
                radio.onchange = upSyncPhilhealthGate
            })

            // Opol residency badge - green when the patient is an Opol resident,
            // neutral slate when not, and hidden entirely for non-patient roles.
            var opolBadge = document.getElementById('upOpolBadge')
            if (opolBadge) {
                var fromOpol = !!(roleKey === 'patient' && user && user.from_opol)
                opolBadge.classList.toggle('hidden', roleKey !== 'patient')
                opolBadge.classList.toggle('bg-green-50', fromOpol)
                opolBadge.classList.toggle('text-green-700', fromOpol)
                opolBadge.classList.toggle('border-green-200', fromOpol)
                opolBadge.classList.toggle('bg-slate-100', !fromOpol)
                opolBadge.classList.toggle('text-slate-600', !fromOpol)
                opolBadge.classList.toggle('border-slate-200', !fromOpol)
                upSetText('upOpolBadgeText', roleKey !== 'patient' ? '' : (fromOpol ? 'Opol resident' : 'Outside Opol'))
            }

            Array.prototype.forEach.call(page.querySelectorAll('[data-up-input]'), function (el) {
                var key = el.getAttribute('data-up-input')
                var value = ''
                if (user) {
                    if (key === 'position') value = upText(user.role, roleKey)
                    else if (key === 'firstName') value = upText(user.firstname, '')
                    else if (key === 'middleName') value = upText(user.middlename, '')
                    else if (key === 'lastName') value = upText(user.lastname, '')
                    else if (key === 'birthdate') value = upDateOnly(user.birthdate)
                    else if (key === 'email') value = upText(user.email, '')
                    else if (key === 'contact') value = upText(user.contact_number, '')
                    else if (key === 'employmentStatus') value = upText(user.employment_status, '')
                    else if (key === 'prcLicense') value = upText(user.prc_license, '')
                    else if (key === 'philhealth') value = upText(user.philhealth_number, '')
                    else if (key === 'ptrNumber') value = upText(user.ptr_number, '')
                    else if (key === 'designation') value = upText(user.designation, '')
                    else if (key === 'emergencyName') value = upText(user.emergency_contact, '')
                    else if (key === 'emergencyNumber') value = upText(user.emergency_contact_number, '')
                    else if (key === 'hireDate') value = upDateOnly(user.hire_date)
                    else if (key === 'civilStatus') value = upText(user.civil_status, '')
                    else if (key === 'nationality') value = upText(user.nationality, '')
                    else if (key === 'occupation') value = upText(user.occupation, '')
                    else if (key === 'address') value = upText(user.address, '')
                    else if (key === 'barangayId') value = user.barangay_id == null ? '' : String(user.barangay_id)
                }
                el.value = value
            })

            // Runs after the values above are filled, so a non-member never
            // keeps a stale PHIC number in the locked field.
            upSyncPhilhealthGate()

            // Receptionists and triage staff hold no designation, so the picker is
            // locked for them instead of silently accepting a value.
            var locked = !upHasDesignation(roleKey)
            var designationDisplay = document.getElementById('upDesignationDisplay')
            if (designationDisplay) {
                // `bg-white` is dropped while locked - it otherwise wins over
                // `bg-slate-100` and the field looks editable.
                designationDisplay.classList.toggle('bg-white', !locked)
                designationDisplay.classList.toggle('bg-slate-100', locked)
                designationDisplay.classList.toggle('cursor-not-allowed', locked)
                designationDisplay.classList.toggle('cursor-pointer', !locked)
            }
            upSyncDesignationDisplay(locked)
            upSyncBarangayDisplay()
        }

        function upRenderAccount() {
            var user = upState.user
            var isPatient = upState.role === 'patient'
            upSetText('upAccountUsernameLabel', isPatient ? 'Portal email' : 'Email')
            upSetText('upAccountUsername', user ? upText(user.email, '') : '')
            // The row itself is dropped for patients - the internal user id is not
            // something the patient view needs to surface.
            var idRow = document.getElementById('upAccountIdRow')
            if (idRow) idRow.classList.toggle('hidden', isPatient)
            upSetText('upAccountUserId', user ? upText(user.employee_number, '') : '')
            upSetText('upAccountCreated', user ? upDateOnly(user.created_at) : '')
        }

        // One photo, two places: the hero card at the top of the page and the
        // dedicated Profile Photo card in the profile tab. Both fall back to
        // the inline SVG placeholder when the account has no image on disk.
        function upRenderPhoto() {
            var url = upState.user && upState.user.prof_path_url ? String(upState.user.prof_path_url) : ''
            var img = url
                ? '<img src="' + upEscape(url) + '" alt="Profile photo" class="w-full h-full object-cover">'
                : ''

            if (heroAvatar) heroAvatar.innerHTML = img || heroAvatarDefaultHtml
            if (!photoPreview) return
            photoPreview.innerHTML = img || photoDefaultHtml
        }

        // Barangay options feed the patient address card. The list is kept in
        // memory because the picker is rebuilt on every open, and the id -> name
        // map is what the field text is resolved from.
        function upLoadBarangays() {
            if (upBarangaysLoaded) return Promise.resolve()
            upBarangaysLoaded = true
            return upCollect('/barangays').then(function (res) {
                upBarangayList = res.rows
                upBarangayById = {}
                for (var i = 0; i < res.rows.length; i++) {
                    upBarangayById[String(res.rows[i].barangay_id)] = String(res.rows[i].barangay_name || '')
                }
                upSyncBarangayDisplay()
            }).catch(function () {
                upBarangaysLoaded = false
            })
        }

        // The saved value lives in the hidden input; the field text is what is read.
        function upSyncBarangayDisplay() {
            var input = document.getElementById('upInputBarangay')
            var text = document.getElementById('upBarangayDisplayText')
            if (!text) return
            var value = input ? String(input.value || '').trim() : ''
            var name = value && value !== '0' ? (upBarangayById[value] || '') : ''
            text.textContent = name || 'Select barangay'
            text.classList.toggle('text-slate-400', !name)
            text.classList.toggle('text-slate-800', !!name)
        }

        // Whether the patient-profiled "From Opol?" flag is currently Yes.
        // Returns null when no radio has been picked (not editing / other role).
        function upCurrentOpolYes() {
            var radios = page.querySelectorAll('input[name="upInputOpol"]')
            for (var i = 0; i < radios.length; i++) {
                if (radios[i].checked) return String(radios[i].value).toLowerCase() === 'yes'
            }
            return null
        }

        // A PHIC number only exists for a PhilHealth member, so the number field
        // stays locked (and empty) until "Yes" is picked on the membership radios.
        function upSyncPhilhealthGate() {
            var radios = page.querySelectorAll('input[name="upInputPhilhealthMember"]')
            if (!radios.length) return
            var isMember = false
            for (var i = 0; i < radios.length; i++) {
                if (radios[i].checked) isMember = String(radios[i].value).toLowerCase() === 'yes'
            }
            var scope = page.querySelector('[data-up-role-only="patient"]')
            var input = scope ? scope.querySelector('[data-up-input="philhealth"]') : null
            if (input) {
                input.disabled = !isMember
                input.classList.toggle('bg-slate-100', !isMember)
                input.classList.toggle('cursor-not-allowed', !isMember)
                if (!isMember) input.value = ''
            }
            var hint = document.getElementById('upPhilhealthMemberHint')
            if (hint) {
                hint.textContent = isMember
                    ? 'PHIC number can be entered below.'
                    : 'Choose Yes to enter a PHIC number.'
            }
        }

        // When the "From Opol?" flag changes while editing a patient, drop any
        // barangay that no longer fits (official vs outside) and refresh the picker.
        function upSyncBarangayOpolGate() {
            var input = document.getElementById('upInputBarangay')
            var opolYes = upState.role === 'patient' ? upCurrentOpolYes() : null
            if (input && opolYes !== null && String(input.value || '')) {
                var keep = false
                for (var i = 0; i < upBarangayList.length; i++) {
                    if (String(upBarangayList[i].barangay_id) !== String(input.value)) continue
                    keep = upBarangayList[i].is_official === opolYes
                    break
                }
                if (!keep) {
                    input.value = ''
                    upSyncBarangayDisplay()
                }
            }
            if (upBarangayOpen) upRenderBarangayList()
        }

        function upBarangayOptionHtml(b, current) {
            var id = String(b.barangay_id)
            var isSel = current !== '' && current === id
            return '<div class="flex items-center gap-2 rounded-xl border px-3 py-2 cursor-pointer transition-colors up-brgy-option ' +
                (isSel ? 'border-green-400 bg-green-50 ring-1 ring-green-200' : 'border-slate-200 bg-white hover:border-green-300 hover:bg-green-50/40') +
                '" data-id="' + upEscape(id) + '">' +
                '<input type="radio" class="rounded-full border-slate-300 text-green-600 focus:ring-green-500" ' + (isSel ? 'checked' : '') + '>' +
                '<span class="flex-1 min-w-0 truncate text-[0.8rem] text-slate-700">' + upEscape(String(b.barangay_name || '')) + '</span>' +
            '</div>'
        }

        // Official first: those are the 14 PSA barangays of Opol, the ones a local
        // patient actually lives in. Rows added later through Barangay Management
        // follow under their own heading. A heading is only worth its row when
        // something follows it, so a search that empties a group drops it too.
        function upBarangayGroupHtml(title, rows, current) {
            if (!rows.length) return ''
            var html = '<div class="flex items-center gap-2 pt-1">' +
                '<span class="shrink-0 text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400">' + title + '</span>' +
                '<span class="h-px flex-1 bg-slate-200"></span>' +
            '</div>'
            for (var i = 0; i < rows.length; i++) html += upBarangayOptionHtml(rows[i], current)
            return html
        }

        function upRenderBarangayList() {
            var list = document.getElementById('upBarangayList')
            var selectBtn = document.getElementById('upBarangaySelect')
            if (!list) return
            if (!upBarangayList.length) {
                list.innerHTML = '<div class="text-[0.75rem] text-slate-400">No barangays available. Reopen the picker to retry.</div>'
                if (selectBtn) selectBtn.disabled = true
                return
            }
            var query = upBarangaySearch.trim().toLowerCase()
            // When editing a patient's profile the barangay options depend on the
            // "From Opol?" flag: residents pick an official barangay, non-residents
            // may pick an outside (non-official) barangay or none at all.
            var opolYes = upState.role === 'patient' ? upCurrentOpolYes() : null
            var official = []
            var outside = []
            for (var i = 0; i < upBarangayList.length; i++) {
                var b = upBarangayList[i]
                if (query && String(b.barangay_name || '').toLowerCase().indexOf(query) === -1) {
                    continue
                }
                if (opolYes === true && !b.is_official) continue
                if (opolYes === false && b.is_official) continue
                if (b.is_official) official.push(b)
                else outside.push(b)
            }
            var current = upBarangayPick == null ? '' : String(upBarangayPick)
            if (!official.length && !outside.length) {
                list.innerHTML = '<div class="text-[0.75rem] text-slate-400">No barangay matches "' +
                    upEscape(upBarangaySearch.trim()) + '".</div>'
                // Filtering a picked value off screen does not unpick it.
                if (selectBtn) selectBtn.disabled = !upBarangayPick
                return
            }
            list.innerHTML =
                upBarangayGroupHtml('OFFICIAL BARANGAYS', official, current) +
                upBarangayGroupHtml('OUTSIDE BARANGAYS', outside, current)
            Array.prototype.forEach.call(list.querySelectorAll('.up-brgy-option'), function (row) {
                row.addEventListener('click', function () {
                    upBarangayPick = this.getAttribute('data-id')
                    upRenderBarangayList()
                })
            })
            if (selectBtn) selectBtn.disabled = !upBarangayPick
        }

        function upOpenBarangayModal() {
            var input = document.getElementById('upInputBarangay')
            var search = document.getElementById('upBarangaySearch')
            upBarangayOpen = true
            upBarangayPick = input && String(input.value || '').trim() ? String(input.value).trim() : null
            // Each open starts from the full list.
            upBarangaySearch = ''
            if (search) search.value = ''
            upRenderBarangayList()
            upLoadBarangays().then(function () {
                if (upBarangayOpen) upRenderBarangayList()
            })
            var overlay = document.getElementById('upBarangayOverlay')
            if (overlay) {
                overlay.classList.remove('hidden')
                overlay.classList.add('flex')
            }
            if (search) search.focus()
        }

        function upCloseBarangayModal() {
            upBarangayOpen = false
            upBarangayPick = null
            var overlay = document.getElementById('upBarangayOverlay')
            if (overlay) {
                overlay.classList.add('hidden')
                overlay.classList.remove('flex')
            }
        }

        // One write path for both "Select barangay" and "Clear": the hidden input
        // and the field text can never drift apart.
        function upApplyBarangayPick() {
            var input = document.getElementById('upInputBarangay')
            if (input) input.value = upBarangayPick || ''
            upSyncBarangayDisplay()
            upCloseBarangayModal()
        }

        function upWireBarangayPicker() {
            var overlay = document.getElementById('upBarangayOverlay')
            var display = document.getElementById('upBarangayDisplay')
            var closeBtn = document.getElementById('upBarangayClose')
            var cancelBtn = document.getElementById('upBarangayCancel')
            var selectBtn = document.getElementById('upBarangaySelect')
            var clearBtn = document.getElementById('upBarangayClear')
            var search = document.getElementById('upBarangaySearch')

            // The field is the only trigger, so it opens the picker.
            if (display) {
                display.addEventListener('click', upOpenBarangayModal)
                display.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault()
                        upOpenBarangayModal()
                    }
                })
            }
            if (search) {
                search.addEventListener('input', function () {
                    upBarangaySearch = this.value
                    upRenderBarangayList()
                })
            }
            if (closeBtn) closeBtn.addEventListener('click', upCloseBarangayModal)
            if (cancelBtn) cancelBtn.addEventListener('click', upCloseBarangayModal)
            if (selectBtn) selectBtn.addEventListener('click', upApplyBarangayPick)
            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    upBarangayPick = null
                    upApplyBarangayPick()
                })
            }
            if (overlay) {
                overlay.addEventListener('click', function (e) {
                    if (e.target === overlay) upCloseBarangayModal()
                })
            }
            // Toggling "From Opol?" (patient edit) refilters the barangay options
            // and drops any selection that no longer fits the chosen residency.
            Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputOpol"]'), function (radio) {
                radio.addEventListener('change', upSyncBarangayOpolGate)
            })
        }

        // A designation is matched against a service's department to decide which
        // staff handles it, so the picker offers the departments that actually
        // exist in the active catalogue.
        function upLoadDesignationOptions() {
            if (upDesignationDeptsLoaded) return Promise.resolve()
            upDesignationDeptsLoaded = true
            return upGet('/services?per_page=1&with_departments=1').then(function (res) {
                var departments = res.ok && res.data ? res.data.departments : null
                if (!Array.isArray(departments)) {
                    upDesignationDeptsLoaded = false
                    return
                }
                var merged = {}
                for (var i = 0; i < departments.length; i++) {
                    var name = String(departments[i] == null ? '' : departments[i]).trim()
                    if (name) merged[name.toLowerCase()] = name
                }
                upDesignationDepts = Object.keys(merged).map(function (k) { return merged[k] })
                  .sort(function (a, b) { return a.localeCompare(b) })
                if (upDesignationOpen) upRenderDesignationList()
            }).catch(function () {
                upDesignationDeptsLoaded = false
            })
        }

        function upRenderDesignationList() {
            var list = document.getElementById('upDesignationList')
            var selectBtn = document.getElementById('upDesignationSelect')
            if (!list) return
            if (!upDesignationDepts.length) {
                list.innerHTML = '<div class="text-[0.75rem] text-slate-400">No departments in the service catalogue yet.</div>'
                if (selectBtn) selectBtn.disabled = true
                return
            }
            var query = upDesignationSearch.trim().toLowerCase()
            var visible = []
            for (var i = 0; i < upDesignationDepts.length; i++) {
                if (!query || upDesignationDepts[i].toLowerCase().indexOf(query) !== -1) {
                    visible.push(upDesignationDepts[i])
                }
            }
            if (!visible.length) {
                list.innerHTML = '<div class="text-[0.75rem] text-slate-400">No department matches "' +
                    upEscape(upDesignationSearch.trim()) + '".</div>'
                // Filtering a picked value off screen does not unpick it.
                if (selectBtn) selectBtn.disabled = !upDesignationPick
                return
            }
            var html = ''
            for (var j = 0; j < visible.length; j++) {
                var name = visible[j]
                var isSel = upDesignationPick && upDesignationPick.toLowerCase() === name.toLowerCase()
                html += '<div class="flex items-center gap-2 rounded-xl border px-3 py-2 cursor-pointer transition-colors up-desig-option ' +
                    (isSel ? 'border-green-400 bg-green-50 ring-1 ring-green-200' : 'border-slate-200 bg-white hover:border-green-300 hover:bg-green-50/40') +
                    '" data-value="' + upEscape(name) + '">' +
                    '<input type="radio" class="rounded-full border-slate-300 text-green-600 focus:ring-green-500" ' + (isSel ? 'checked' : '') + '>' +
                    '<span class="flex-1 min-w-0 truncate text-[0.8rem] text-slate-700">' + upEscape(name) + '</span>' +
                '</div>'
            }
            list.innerHTML = html
            Array.prototype.forEach.call(list.querySelectorAll('.up-desig-option'), function (row) {
                row.addEventListener('click', function () {
                    upDesignationPick = this.getAttribute('data-value')
                    upRenderDesignationList()
                })
            })
            if (selectBtn) selectBtn.disabled = !upDesignationPick
        }

        // The saved value lives in the hidden input; the field text is what is read.
        function upSyncDesignationDisplay(locked) {
            var input = document.getElementById('upInputDesignation')
            var text = document.getElementById('upDesignationDisplayText')
            if (!text) return
            // Roles without a designation show a dash rather than a prompt, since
            // the picker cannot be opened for them.
            var value = locked ? '' : (input ? String(input.value || '').trim() : '')
            text.textContent = locked ? '-' : (value || 'Select designation')
            text.classList.toggle('text-slate-400', !locked && !value)
            text.classList.toggle('text-slate-500', !!locked)
            text.classList.toggle('text-slate-800', !locked && !!value)
        }

        function upOpenDesignationModal() {
            var input = document.getElementById('upInputDesignation')
            var search = document.getElementById('upDesignationSearch')
            upDesignationOpen = true
            upDesignationPick = input ? String(input.value || '').trim() : ''
            // A saved value that is no longer in the catalogue starts unselected.
            if (upDesignationPick && !upDesignationDepts.some(function (d) {
                return d.toLowerCase() === upDesignationPick.toLowerCase()
            })) {
                upDesignationPick = ''
            }
            // Each open starts from the full list.
            upDesignationSearch = ''
            if (search) search.value = ''
            upRenderDesignationList()
            upLoadDesignationOptions().then(function () {
                if (upDesignationOpen) upRenderDesignationList()
            })
            var overlay = document.getElementById('upDesignationOverlay')
            if (overlay) {
                overlay.classList.remove('hidden')
                overlay.classList.add('flex')
            }
            if (search) search.focus()
        }

        function upCloseDesignationModal() {
            upDesignationOpen = false
            upDesignationPick = null
            var overlay = document.getElementById('upDesignationOverlay')
            if (overlay) {
                overlay.classList.add('hidden')
                overlay.classList.remove('flex')
            }
        }

        function upApplyDesignationPick() {
            if (!upDesignationPick) return
            var input = document.getElementById('upInputDesignation')
            if (input) input.value = upDesignationPick
            upSyncDesignationDisplay()
            upCloseDesignationModal()
        }

        function upWireDesignationPicker() {
            var overlay = document.getElementById('upDesignationOverlay')
            var display = document.getElementById('upDesignationDisplay')
            var closeBtn = document.getElementById('upDesignationClose')
            var cancelBtn = document.getElementById('upDesignationCancel')
            var selectBtn = document.getElementById('upDesignationSelect')
            var search = document.getElementById('upDesignationSearch')

            // The field is the only trigger, so it opens the picker unless the
            // role has no designation and the field is locked.
            function openFromField() {
                if (display && display.classList.contains('cursor-not-allowed')) return
                upOpenDesignationModal()
            }
            if (display) {
                display.addEventListener('click', openFromField)
                display.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault()
                        openFromField()
                    }
                })
            }
            if (search) {
                search.addEventListener('input', function () {
                    upDesignationSearch = this.value
                    upRenderDesignationList()
                })
            }
            if (closeBtn) closeBtn.addEventListener('click', upCloseDesignationModal)
            if (cancelBtn) cancelBtn.addEventListener('click', upCloseDesignationModal)
            if (selectBtn) selectBtn.addEventListener('click', upApplyDesignationPick)
            if (overlay) {
                overlay.addEventListener('click', function (e) {
                    if (e.target === overlay) upCloseDesignationModal()
                })
            }
        }

        // =====================================================================
        // ROLE RESOLUTION - one real user per role
        //   staff roles : first row of GET /api/staff whose role matches
        //   patient     : most recently registered row of GET /api/patients
        // =====================================================================
        var upResolveCache = {}

        function upClearTabCache(role) {
            var prefix = role + ':'
            Object.keys(upTabCache).forEach(function (key) {
                if (key.indexOf(prefix) === 0) delete upTabCache[key]
            })
        }

        // One specific patient, for the records tables. Resolves to null when
        // the row cannot be read, which the caller renders as "no account".
        function upFetchPatient(userId) {
            return upGet('/patients/' + encodeURIComponent(userId)).then(function (res) {
                return res.ok && res.data ? res.data : null
            })
        }

        // A name in a history table (the doctor on a visit, the performer of a
        // lab result, the cashier on a transaction, a dependent or guardian)
        // opens that account's profile. The row usually carries a trimmed user
        // object, so the full record is fetched and the embedded one is only a
        // fallback.
        function upOpenLinkedProfile(role, user, userId, activityOnly) {
            var id = (userId != null) ? userId : (user && user.user_id != null ? user.user_id : null)
            if (id == null) return Promise.resolve(null)

            return upGet('/users/' + encodeURIComponent(id)).then(function (res) {
                var data = res.ok && res.data ? res.data : null
                if (data && data.data) data = data.data
                if (data && data.user_id != null) {
                    return upShowProfile(true, data.role || role || 'patient', data, activityOnly)
                }
                if (user && user.user_id != null) {
                    return upShowProfile(true, user.role || role || 'patient', user, activityOnly)
                }
                upToast('Could not open that profile.', 'error')
                return null
            })
        }

        function upResolveRoleUser(role) {
            if (upResolveCache[role]) return Promise.resolve(upResolveCache[role])

            if (role === 'patient') {
                return upCollect('/patients?per_page=15&order_by=created_desc').then(function (res) {
                    var user = res.rows.length ? res.rows[0] : null
                    if (user) upResolveCache[role] = user
                    return user
                }).catch(function () { return null })
            }

            // GET /api/staff has no role filter, so scan the page for the first match.
            return upCollect('/staff?per_page=100').then(function (res) {
                var found = null
                for (var i = 0; i < res.rows.length; i++) {
                    if (res.rows[i].role === role) { found = res.rows[i]; break }
                }
                if (found) upResolveCache[role] = found
                return found
            }).catch(function () { return null })
        }

        // ── Hero quick stats - counts come from the paginator totals ──
        function upLoadStats() {
            var role = upState.role
            var user = upState.user
            upState.stats = []
            upRenderStats()
            if (!user) return Promise.resolve()

            var scoped = encodeURIComponent(user.user_id)
            var requests = []
            var labels = []

            // An administrator has no clinical history to count: the patient
            // queries below would return three zeroes and read as broken data.
            if (role === 'admin') {
                upState.stats = []
                upRenderStats()
                return Promise.resolve()
            }

            if (role === 'doctor') {
                requests.push(upCollect('/visits?per_page=1&doctor_id=' + scoped))
                labels.push('Visits recorded')
                requests.push(upCollect('/appointments?per_page=1&doctor_id=' + scoped))
                labels.push('Appointments')
            } else if (role === 'receptionist') {
                requests.push(upCollect('/transactions?per_page=1'))
                labels.push('Transactions')
                // Matches the "Appointments created" tab below it.
                requests.push(upCollect('/appointments?per_page=1&created_by=' + scoped))
                labels.push('Appointments created')
            } else if (role === 'laboratory_personnel') {
                // The hero card mirrors the "Results released" tab - what the
                // laboratory has actually released, not the requests it received.
                // Reusing the tab loader keeps the two numbers identical.
                requests.push(loadLabResults().then(function (res) {
                    return { ok: true, total: res.total }
                }))
                labels.push('Results released')
            } else if (role === 'triage_staff') {
                // Matches the "Vitals registered" tab below it.
                requests.push(upCollect('/vitals-recorded?per_page=1&user_id=' + scoped))
                labels.push('Vitals registered')
            } else {
                requests.push(upCollect('/visits?per_page=1&patient_id=' + scoped))
                labels.push('Visits')
                requests.push(upCollectUrl(labRequestsUrl + '?per_page=1&patient_id=' + scoped))
                labels.push('Lab requests')
                requests.push(upCollect('/vitals?per_page=1&patient_id=' + scoped))
                labels.push('Vitals recorded')
            }

            return Promise.all(requests).then(function (results) {
                var stats = []
                for (var i = 0; i < results.length; i++) {
                    stats.push({ label: labels[i], value: String(results[i] && results[i].ok ? results[i].total : 0) })
                }
                upState.stats = stats
                upRenderStats()
            }).catch(function () {
                upState.stats = []
                upRenderStats()
            })
        }

        // ── Full profile render ──
        function upRenderAll() {
            upRenderHero()
            upRenderFields()
            upRenderAccount()
            upApplyAccountGates()
            upRenderPhoto()
            upRenderVerification()
            upSyncPortal()
            upRenderTabs()
            upSetTab(upState.tab || 'profile')
        }

        function upShowMissingUser(role) {
            var meta = UP_ROLE_META[role]
            upSetText('upHeroName', 'No ' + (meta ? meta.label.toLowerCase() : 'user') + ' account found')
            if (heroStats) heroStats.innerHTML = ''
            if (rolePanels) {
                rolePanels.classList.add('hidden')
                rolePanels.innerHTML = ''
            }
            if (profilePanel) profilePanel.classList.remove('hidden')
            upToast('No user account exists for this role yet.', 'error')
        }

        // Mirrors PatientController::printPatientReport, which aborts 403 for
        // every role except admin and doctor.
        function upCanGenerateRecords() {
            var signedIn = String(window.__dashboardRole || '').toLowerCase()
            return signedIn === 'admin' || signedIn === 'doctor'
        }

        function upSignedInRole() {
            return String(window.__dashboardRole || '').toLowerCase()
        }

        // The password reset writes through PUT /users/{user}, which the API
        // only lets an admin apply to somebody else - so the card is an admin
        // tool and is hidden from every other signed-in role.
        function upCanForcePasswordChange() {
            return upSignedInRole() === 'admin'
        }

        // Editing clinic hours writes through the doctor-schedules endpoints: an
        // admin manages anyone's, and a doctor manages only his own - the API
        // refuses a doctor writing another physician's schedule. Everybody else
        // (reception, triage, lab) reads the weekly grid only - no editor.
        function upCanManageDoctorSchedule() {
            var signedIn = upSignedInRole()
            if (signedIn === 'admin') return true
            return signedIn === 'doctor' && upIsOwnProfile()
        }

        // Patient resets (POST /patients/{id}/resend-credentials) are offered to
        // admin, receptionist and triage staff. Staff resets write through the
        // admin-tier /users endpoint, so they stay admin-only - exactly the same
        // gate as Force Password Change.
        function upCanResendCredentials() {
            var signedIn = upSignedInRole()
            if (upState.role !== 'patient') {
                return signedIn === 'admin'
            }
            return signedIn === 'admin' || signedIn === 'receptionist' || signedIn === 'triage_staff'
        }

        // Applied on every profile render (see upRenderAll) because the viewer's
        // role never changes while a profile is open.
        function upApplyAccountGates() {
            var card = document.getElementById('upForcePasswordCard')
            if (card) card.classList.toggle('hidden', !upCanForcePasswordChange())

            // Staff credential resend. Patients keep the button inside their
            // Patient Portal card instead. upSetRole() also toggles `hidden` on
            // this card (it is a [data-up-role-only="staff"] block), so the role
            // is re-checked here - upRenderAll() runs last, so this wins.
            var staffResend = document.getElementById('upStaffResendCard')
            if (staffResend) {
                var showStaffResend = upState.role !== 'patient' && upCanResendCredentials()
                staffResend.classList.toggle('hidden', !showStaffResend)
            }

            // Licensing and employment details are an admin view: a staff member
            // who opens another staff member's profile does not get to read the
            // PRC / PHIC / PTR numbers or the employment status.
            var showStaffCredentials = upSignedInRole() === 'admin'
            Array.prototype.forEach.call(page.querySelectorAll('.up-admin-only'), function (el) {
                el.classList.toggle('hidden', !showStaffCredentials)
            })
        }

        // ── Switch role (role pills and window.openUserProfilePage) ──
        // `explicitUser` bypasses the role lookup: the records tables open one
        // named patient instead of "the most recent one".
        function upSetRole(role, explicitUser) {
            if (!UP_ROLE_META[role]) role = 'doctor'
            upState.role = role
            var meta = UP_ROLE_META[role]
            // An audit-only view has no profile details tab to fall back to.
            if (upState.activityOnly) upState.tab = 'activity'
            else if (upState.tab !== 'profile' && !upFindTab(meta, upState.tab)) upState.tab = 'profile'

            Array.prototype.forEach.call(page.querySelectorAll('[data-up-role-only="staff"]'), function (block) {
                block.classList.toggle('hidden', role === 'patient')
            })
            Array.prototype.forEach.call(page.querySelectorAll('[data-up-role-only="patient"]'), function (block) {
                block.classList.toggle('hidden', role !== 'patient')
            })
            Array.prototype.forEach.call(page.querySelectorAll('[data-up-role]'), function (pill) {
                var on = pill.getAttribute('data-up-role') === role
                pill.className = 'up-role-pill px-3 py-1.5 rounded-lg text-[0.72rem] font-semibold ' +
                    (on ? 'bg-green-50 text-green-700' : 'text-slate-600 hover:bg-slate-100')
            })

            // The report endpoint is keyed on patient_id, and the controller
            // only serves admin and doctor, so the button follows BOTH the
            // role on screen and the signed-in role: triage and reception
            // staff can read a profile but cannot generate the record from it.
            // The display class is swapped alongside `hidden` because
            // `.inline-flex` outranks `.hidden` in the compiled stylesheet.
            var canExport = role === 'patient' && upCanGenerateRecords()
            if (exportButton) {
                exportButton.classList.toggle('hidden', !canExport)
                exportButton.classList.toggle('inline-flex', canExport)
            }

            upState.editing = false
            upSetEditing(false)
            upState.user = null
            upRenderHero()
            upRenderTabs()
            upSetTab(upState.tab)

            return (explicitUser ? Promise.resolve(explicitUser) : upResolveRoleUser(role)).then(function (user) {
                if (upState.role !== role) return null
                if (!user) {
                    upShowMissingUser(role)
                    return null
                }
                upState.user = user
                upState.verificationType = null
                upRenderAll()
                if (role === 'patient') {
                    upLoadBarangays().then(function () {
                        if (upState.role === 'patient') upRenderFields()
                    })
                    upLoadVerification()
                } else if (upHasDesignation(role)) {
                    upLoadDesignationOptions()
                }
                return upLoadStats()
            })
        }

        // =====================================================================
        // WRITES - these mirror the patient_records modal calls exactly
        // =====================================================================
        // Reads the input that belongs to the role currently on screen first: the
        // patient and staff blocks both carry a few of the same keys, and only
        // the visible one has been edited.
        function upInputValue(key) {
            var variant = upState.role === 'patient' ? 'patient' : 'staff'
            var scope = page.querySelector('[data-up-role-only="' + variant + '"]:not(.hidden)')
            var el = (scope ? scope.querySelector('[data-up-input="' + key + '"]') : null) || page.querySelector('[data-up-input="' + key + '"]')
            return el ? String(el.value == null ? '' : el.value).trim() : ''
        }

        function upCollectPayload() {
            var isPatient = upState.role === 'patient'
            var sex = ''
            Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputSex"]'), function (radio) {
                if (radio.checked) sex = radio.value
            })

            // Names, birthdate, sex, email, contact and emergency details exist on
            // every role; the rest is role specific (see UserController::update).
            var payload = {
                firstname: upInputValue('firstName'),
                lastname: upInputValue('lastName'),
                middlename: upInputValue('middleName'),
                birthdate: upInputValue('birthdate') || null,
                sex: sex,
                email: upInputValue('email'),
                contact_number: upInputValue('contact'),
                emergency_contact: upInputValue('emergencyName'),
                emergency_contact_number: upInputValue('emergencyNumber'),
                philhealth_number: upInputValue('philhealth'),
            }

            if (isPatient) {
                payload.civil_status = upInputValue('civilStatus')
                payload.nationality = upInputValue('nationality')
                payload.occupation = upInputValue('occupation')
                payload.address = upInputValue('address')
                payload.barangay_id = upInputValue('barangayId') || null
                // FormData stringifies a JS boolean into "true"/"false", which
                // Laravel's boolean rule rejects; the 1/0 form is accepted.
                var fromOpol = false
                Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputOpol"]'), function (radio) {
                    if (radio.checked) fromOpol = String(radio.value).toLowerCase() === 'yes'
                })
                payload.from_opol = fromOpol ? '1' : '0'

                var philhealthMember = false
                Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputPhilhealthMember"]'), function (radio) {
                    if (radio.checked) philhealthMember = String(radio.value).toLowerCase() === 'yes'
                })
                payload.philhealth_member = philhealthMember ? '1' : '0'
                if (!philhealthMember) payload.philhealth_number = ''
            } else {
                payload.role = upInputValue('position') || upState.role
                payload.employment_status = upInputValue('employmentStatus') || null
                payload.prc_license = upInputValue('prcLicense')
                payload.ptr_number = upInputValue('ptrNumber')
                // Roles that hold no designation leave the key out entirely, which
                // is the same as the locked control never being submitted.
                if (upHasDesignation(upState.role)) payload.designation = upInputValue('designation')
                payload.hire_date = upInputValue('hireDate') || null
                var activeInService = false
                Array.prototype.forEach.call(page.querySelectorAll('input[name="upInputActive"]'), function (radio) {
                    if (radio.checked) activeInService = String(radio.value).toLowerCase() === 'yes'
                })
                // FormData stringifies a JS boolean into "true"/"false", which
                // Laravel's boolean rule rejects with "must be true or false" -
                // the 1/0 form is what the rule actually accepts.
                payload.active_in_service = activeInService ? '1' : '0'
            }

            return payload
        }

        function upSaveEdit() {
            var user = upState.user
            if (!user) return
            var saveBtn = document.getElementById('userProfileEditSaveBtn')
            var payload = upCollectPayload()

            // Multipart + _method spoofing is the pattern the patient_records modal
            // uses, and it is what carries the optional prof_path photo.
            var fd = new FormData()
            fd.append('_method', 'PUT')
            Object.keys(payload).forEach(function (key) {
                fd.append(key, payload[key] === null ? '' : payload[key])
            })
            if (photoUpload && photoUpload.files && photoUpload.files[0]) {
                fd.append('prof_path', photoUpload.files[0])
            }

            if (saveBtn) {
                saveBtn.disabled = true
                saveBtn.textContent = 'Saving...'
            }

            // Patients go through PUT /api/patients/{id} and everyone else through
            // PUT /api/users/{id} - the same two routes the patient-records modal
            // and the admin user editor use.
            var route = upState.role === 'patient' ? '/patients/' : '/users/'
            window.apiFetch(apiBaseUrl + route + encodeURIComponent(user.user_id), { method: 'POST', body: fd })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, status: res.status, data: data }
                    }).catch(function () {
                        return { ok: res.ok, status: res.status, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok) {
                        upToast(upApiMessage(result, 'Failed to save changes.'), 'error')
                        return
                    }
                    var merged = result.data && result.data.data ? result.data.data : result.data
                    if (merged && merged.user_id != null) {
                        upState.user = merged
                        upResolveCache[upState.role] = merged
                    }
                    if (photoUpload) photoUpload.value = ''
                    upClearTabCache(upState.role)
                    upState.editing = false
                    upSetEditing(false)
                    upRenderAll()
                    upToast('Changes saved.', 'success')
                })
                .catch(function () {
                    upToast('Network error while saving changes.', 'error')
                })
                .finally(function () {
                    if (saveBtn) {
                        saveBtn.disabled = false
                        saveBtn.textContent = 'Save changes'
                    }
                })
        }

        // Validation runs before the dialog, so the user never confirms an
        // update the server would reject anyway.
        function upValidatePassword() {
            var newPass = document.getElementById('upNewPassword')
            var confirmPass = document.getElementById('upConfirmPassword')
            var hint = document.getElementById('upPasswordHint')
            var value = newPass ? String(newPass.value || '') : ''
            var again = confirmPass ? String(confirmPass.value || '') : ''

            if (!value) {
                upFeedback(hint, 'error', 'Enter a new password.', UP_HINT_BASE)
                return false
            }
            if (value !== again) {
                upFeedback(hint, 'error', 'The two passwords do not match.', UP_HINT_BASE)
                return false
            }
            // Mirrors the server rule: 8+ chars with upper, lower, number and symbol.
            if (value.length < 8 || !/[a-z]/.test(value) || !/[A-Z]/.test(value) || !/\d/.test(value) || !/[^A-Za-z0-9]/.test(value)) {
                upFeedback(hint, 'error', 'Use at least 8 characters including uppercase, lowercase, a number and a symbol.', UP_HINT_BASE)
                return false
            }
            upFeedback(hint, '', '')
            return true
        }

        function upRequestPasswordChange() {
            var user = upState.user
            if (!user || !upValidatePassword()) return
            var requireChange = document.getElementById('upRequireChange')
            var force = !!(requireChange && requireChange.checked)
            upOpenConfirm({
                title: 'Force a password change?',
                subtitle: 'The sign-in password for this account will be replaced.',
                user: user,
                message: 'The password is replaced immediately and every device signed in to this account is signed out.'
                    + (force
                        ? ' They must also set a new password the next time they sign in.'
                        : ' They will keep using the password you set here.'),
                okLabel: 'Update password',
                tone: 'danger',
                lockSeconds: 3,
                onConfirm: upSubmitPassword
            })
        }

        function upSubmitPassword() {
            var user = upState.user
            if (!user) return
            var newPass = document.getElementById('upNewPassword')
            var confirmPass = document.getElementById('upConfirmPassword')
            var requireChange = document.getElementById('upRequireChange')
            var force = !!(requireChange && requireChange.checked)
            var hint = document.getElementById('upPasswordHint')
            var btn = document.getElementById('upPasswordSubmit')

            if (!upValidatePassword()) return
            var value = newPass ? String(newPass.value || '') : ''

            var body = {
                password: value,
                // Sent on every call, not only when the box is ticked. The
                // endpoint clears is_first_login only when it receives
                // must_change_credentials=false, so omitting the pair left the
                // "must change" flag set and the user was still forced to pick
                // a new password even with the box unchecked.
                is_first_login: force,
                must_change_credentials: force
            }

            if (btn) {
                btn.disabled = true
                btn.textContent = 'Updating...'
            }

            upRequest('/users/' + encodeURIComponent(user.user_id), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            }).then(function (res) {
                if (!res.ok) {
                    upFeedback(hint, 'error', upApiMessage(res, 'Failed to update the password.'), UP_HINT_BASE)
                    return
                }
                if (newPass) newPass.value = ''
                if (confirmPass) confirmPass.value = ''
                upFeedback(hint, 'success', 'Password updated.', UP_HINT_BASE)
                upToast('Password updated.', 'success')
                upClearTabCache(upState.role)
            }).catch(function () {
                upFeedback(hint, 'error', 'Network error while updating the password.', UP_HINT_BASE)
            }).finally(function () {
                if (btn) {
                    btn.disabled = false
                    btn.textContent = 'Update password'
                }
            })
        }

        // ── Shared confirmation dialog ──
        // Every irreversible write in this view asks first. The optional
        // lockSeconds holds the confirm button down for a moment so a stray
        // double-click cannot fire a password reset.
        var upConfirmState = null
        var upConfirmTimer = null

        function upStopConfirmCountdown() {
            if (upConfirmTimer) {
                clearInterval(upConfirmTimer)
                upConfirmTimer = null
            }
        }

        function upConfirmLabel(text) {
            var label = document.getElementById('upConfirmOkLabel')
            if (label) label.textContent = text
        }

        function upLockConfirm(seconds) {
            var btn = document.getElementById('upConfirmOkBtn')
            if (!btn) return
            upStopConfirmCountdown()
            var state = upConfirmState || {}
            var okLabel = state.okLabel || 'Confirm'
            if (!seconds) {
                btn.disabled = false
                upConfirmLabel(okLabel)
                return
            }
            var left = seconds
            btn.disabled = true
            upConfirmLabel(okLabel + ' (' + left + ')')
            upConfirmTimer = setInterval(function () {
                left--
                if (left > 0) {
                    upConfirmLabel(okLabel + ' (' + left + ')')
                    return
                }
                upStopConfirmCountdown()
                btn.disabled = false
                upConfirmLabel(okLabel)
            }, 1000)
        }

        function upOpenConfirm(options) {
            var modal = document.getElementById('upConfirmModal')
            if (!modal) return
            upConfirmState = options || {}
            var danger = upConfirmState.tone !== 'primary'

            var title = document.getElementById('upConfirmTitle')
            var subtitle = document.getElementById('upConfirmSubtitle')
            var message = document.getElementById('upConfirmMessage')
            var icon = document.getElementById('upConfirmIconWrap')
            var btn = document.getElementById('upConfirmOkBtn')

            if (title) title.textContent = upConfirmState.title || 'Confirm'
            if (subtitle) subtitle.textContent = upConfirmState.subtitle || ''
            if (message) message.textContent = upConfirmState.message || ''

            // Optional identity card, so a destructive action on an account
            // shows WHO it lands on rather than a name buried in the subtitle.
            var userCard = document.getElementById('upConfirmUserCard')
            var target = upConfirmState.user || null
            if (userCard) {
                userCard.classList.toggle('hidden', !target)
                if (target) {
                    var fullName = upName(target, '')
                    var initialsEl = document.getElementById('upConfirmUserInitials')
                    var nameEl = document.getElementById('upConfirmUserName')
                    var metaEl = document.getElementById('upConfirmUserMeta')
                    var words = fullName.split(/\s+/).filter(Boolean)
                    var initials = words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('')
                    if (initialsEl) initialsEl.textContent = initials ? initials.toUpperCase() : '?'
                    if (nameEl) nameEl.textContent = fullName
                    if (metaEl) {
                        var meta = [target.email || '']
                        if (target.role) meta.push(upTitle(String(target.role).replace(/_/g, ' ')))
                        metaEl.textContent = meta.filter(Boolean).join(' \u00b7 ')
                    }
                }
            }
            if (icon) {
                icon.className = 'w-10 h-10 rounded-full border flex items-center justify-center flex-shrink-0 ' +
                    (danger ? 'bg-rose-50 border-rose-200 text-rose-600' : 'bg-green-50 border-green-200 text-green-600')
            }
            if (btn) {
                btn.className = 'px-5 py-2 rounded-lg text-white text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60 ' +
                    (danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-green-600 hover:bg-green-700')
            }

            upLockConfirm(upConfirmState.lockSeconds || 0)
            modal.classList.remove('hidden')
        }

        function upCloseConfirm() {
            var modal = document.getElementById('upConfirmModal')
            if (modal) modal.classList.add('hidden')
            upStopConfirmCountdown()
            upConfirmState = null
        }

        function upConfirmAccept() {
            var state = upConfirmState
            upCloseConfirm()
            if (state && typeof state.onConfirm === 'function') state.onConfirm()
        }

        // Cancel path. The optional onCancel lets a caller roll back whatever
        // it changed optimistically (e.g. an availability dropdown).
        function upCancelConfirm() {
            var state = upConfirmState
            upCloseConfirm()
            if (state && typeof state.onCancel === 'function') state.onCancel()
        }

        // ── Patient Portal: activate + reset/resend credentials ──
        function upRequestActivatePortal() {
            var user = upState.user
            if (!user) return
            var emailInput = document.getElementById('upPortalEmail')
            var feedback = document.getElementById('upPortalFeedback')
            var email = emailInput ? String(emailInput.value || '').trim() : ''
            if (!email) {
                upFeedback(feedback, 'error', 'Enter an email address before activating the patient portal.')
                return
            }
            upOpenConfirm({
                title: 'Activate the patient portal?',
                subtitle: upName(user),
                message: 'Portal access with temporary credentials will be emailed to ' + email + '.',
                okLabel: 'Activate portal',
                tone: 'primary',
                onConfirm: upActivatePortal
            })
        }

        function upActivatePortal() {
            var user = upState.user
            if (!user) return
            var emailInput = document.getElementById('upPortalEmail')
            var feedback = document.getElementById('upPortalFeedback')
            var btn = document.getElementById('upActivatePortalBtn')
            var spinner = document.getElementById('upActivatePortalSpinner')
            var label = document.getElementById('upActivatePortalLabel')

            var email = emailInput ? String(emailInput.value || '').trim() : ''
            if (!email) {
                upFeedback(feedback, 'error', 'Enter an email address before activating the patient portal.')
                return
            }

            if (btn) btn.disabled = true
            if (spinner) spinner.classList.remove('hidden')
            if (label) label.textContent = 'Activating...'

            upRequest('/patients/' + encodeURIComponent(user.user_id) + '/activate-portal', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email })
            }).then(function (res) {
                if (!res.ok) {
                    var errMsg = upApiMessage(res, 'Failed to activate the patient portal.')
                    upFeedback(feedback, 'error', errMsg)
                    upToast(errMsg, 'error')
                    return
                }
                var merged = res.data && res.data.patient ? res.data.patient : null
                if (merged && merged.user_id != null) {
                    upState.user = merged
                    upResolveCache.patient = merged
                }
                // The activation is already saved; only the email may have
                // failed to queue, so the message says which happened.
                var mailQueued = !(res.data && res.data.credentials_emailed === false)
                var okMsg = mailQueued
                    ? 'Patient portal activated. Temporary credentials were emailed to ' + email + '.'
                    : 'Patient portal activated, but the credentials email could not be queued. Use Resend Credentials once mail is available.'
                upFeedback(feedback, mailQueued ? 'success' : 'info', okMsg)
                upToast(okMsg, mailQueued ? 'success' : 'info')
                // Card refresh must not turn a completed activation into a
                // reported failure - the catch below is for request errors only.
                try {
                    upSyncPortal()
                    upRenderVerification()
                    upLoadStats()
                } catch (e) { /* ignore refresh issues */ }
            }).catch(function () {
                upFeedback(feedback, 'error', 'Network error while activating the patient portal.')
                upToast('Network error while activating the patient portal.', 'error')
            }).finally(function () {
                if (btn) btn.disabled = false
                if (spinner) spinner.classList.add('hidden')
                if (label) label.textContent = 'Activate Patient Portal'
            })
        }

        function upOpenResendModal() {
            var modal = document.getElementById('upResendModal')
            if (!modal || !upState.user) return
            // Credentials only exist after activation, so a stale/forced click on
            // a non-activated patient says why instead of asking for an email.
            if (upState.role === 'patient' && !upPortalIsActivated(upState.user)) {
                upToast('Activate the patient portal before resending credentials.', 'error')
                return
            }
            // The address is editable on purpose: resending is also how a wrong
            // or missing email gets corrected, which is why the plain email
            // field was removed from the admin's edit-user form.
            var emailEl = document.getElementById('upResendEmail')
            if (emailEl) {
                // Prefer whatever is on screen (the staff variant and the patient
                // portal both carry an email input) over the stored record.
                var typed = upInputValue('email')
                emailEl.value = typed || (upState.user.email ? String(upState.user.email) : '')
            }
            modal.classList.remove('hidden')
        }

        function upCloseResendModal() {
            var modal = document.getElementById('upResendModal')
            if (modal) modal.classList.add('hidden')
        }

        function upConfirmResend() {
            var user = upState.user
            if (!user) return
            var okBtn = document.getElementById('upResendOkBtn')
            var feedback = document.getElementById('upPortalFeedback')
            var emailEl = document.getElementById('upResendEmail')
            var email = emailEl ? String(emailEl.value || '').trim() : ''
            var isPatient = upState.role === 'patient'

            // Nothing to resend until the portal exists; check this before the
            // email field so the reason shown is the real one.
            if (isPatient && !upPortalIsActivated(user)) {
                upCloseResendModal()
                upFeedback(feedback, 'error', 'Activate the patient portal before resending credentials.')
                upToast('Activate the patient portal before resending credentials.', 'error')
                return
            }

            // Staff profiles have no portal feedback box (their resend card sits
            // beside the force-password card), so the toast carries the result.
            // The patient banner lives inside the portal card and can be
            // scrolled out of view, so every outcome is toasted for both roles.
            function notify(tone, message) {
                if (isPatient) upFeedback(feedback, tone, message)
                upToast(message, tone === 'error' ? 'error' : (tone === 'info' ? 'info' : 'success'))
            }

            // Patients go through their own endpoint; staff resets are admin-only
            // and live under /users.
            var endpoint = (isPatient ? '/patients/' : '/users/')
                + encodeURIComponent(user.user_id) + '/resend-credentials'

            if (!email) {
                upCloseResendModal()
                notify('error', 'Enter the email address to send the credentials to.')
                return
            }

            if (okBtn) {
                okBtn.disabled = true
                okBtn.textContent = 'Resetting...'
            }

            upRequest(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email })
            }).then(function (res) {
                if (!res.ok) {
                    upCloseResendModal()
                    // A 502 means the password was reset but the mail was
                    // refused - never report that as a success.
                    notify('error', upApiMessage(res, 'Failed to resend credentials.'))
                    return
                }
                var payload = res.data || {}
                var merged = payload.patient || payload.user || null
                if (merged && merged.user_id != null) {
                    upState.user = merged
                    if (isPatient) upResolveCache.patient = merged
                    var emailValue = String(merged.email || '')
                    Array.prototype.forEach.call(page.querySelectorAll('[data-up-input="email"]'), function (input) {
                        input.value = emailValue
                    })
                    Array.prototype.forEach.call(page.querySelectorAll('[data-up-view="email"]'), function (value) {
                        value.textContent = emailValue || '\u2014'
                    })
                    upSetText('upAccountUsername', emailValue)
                }
                upCloseResendModal()
                // The password reset already succeeded; the email may still have
                // failed to queue, and saying it was sent would be a lie.
                var mailQueued = payload.credentials_emailed !== false
                notify(
                    mailQueued ? 'success' : 'info',
                    mailQueued
                        ? 'Credentials reset. A new temporary password was emailed to ' + email + '.'
                        : 'Credentials reset, but the new password email could not be queued. Resend again once mail is available.'
                )
                // Refreshing the card must never turn a completed reset into a
                // reported failure - the catch below is for request errors only.
                try { upSyncPortal() } catch (e) { /* ignore refresh issues */ }
            }).catch(function () {
                upCloseResendModal()
                notify('error', 'Network error while resending credentials.')
            }).finally(function () {
                if (okBtn) {
                    okBtn.disabled = false
                    okBtn.textContent = 'Confirm Reset'
                }
            })
        }

        // ── Medical background entry modal (patient role) ──
        var upMbEditingId = null

        function upOpenMbModal(record) {
            var modal = document.getElementById('upMbModal')
            if (!modal) return
            upMbEditingId = record && record.medical_background_id ? record.medical_background_id : null

            var title = document.getElementById('upMbTitle')
            if (title) title.textContent = upMbEditingId ? 'Edit medical background entry' : 'Add medical background entry'

            var category = document.getElementById('upMbCategory')
            var name = document.getElementById('upMbName')
            var diagnosis = document.getElementById('upMbDiagnosisDate')
            var procedure = document.getElementById('upMbProcedureDate')
            var notes = document.getElementById('upMbNotes')

            if (category) category.value = record && record.category ? String(record.category) : ''
            if (name) name.value = record && record.name ? String(record.name) : ''
            if (diagnosis) diagnosis.value = upDateOnly(record && record.diagnosis_date)
            if (procedure) procedure.value = upDateOnly(record && record.procedure_date)
            if (notes) notes.value = record && record.notes ? String(record.notes) : ''

            upFeedback(document.getElementById('upMbFeedback'), '', '')
            modal.classList.remove('hidden')
        }

        function upCloseMbModal() {
            var modal = document.getElementById('upMbModal')
            if (modal) modal.classList.add('hidden')
            upMbEditingId = null
        }

        function upSaveMb() {
            var user = upState.user
            if (!user) return
            var category = document.getElementById('upMbCategory')
            var nameEl = document.getElementById('upMbName')
            var diagnosis = document.getElementById('upMbDiagnosisDate')
            var procedure = document.getElementById('upMbProcedureDate')
            var notesEl = document.getElementById('upMbNotes')
            var feedback = document.getElementById('upMbFeedback')
            var saveBtn = document.getElementById('upMbSaveBtn')

            var categoryValue = category ? String(category.value || '') : ''
            var name = nameEl ? String(nameEl.value || '').trim() : ''
            if (!categoryValue || !name) {
                upFeedback(feedback, 'error', 'Category and name are required.')
                return
            }

            var editingId = upMbEditingId
            var payload = {
                category: categoryValue,
                name: name,
                diagnosis_date: diagnosis && diagnosis.value ? diagnosis.value : null,
                procedure_date: procedure && procedure.value ? procedure.value : null,
                notes: notesEl && notesEl.value.trim() ? notesEl.value.trim() : null
            }
            var path = '/medical-backgrounds'
            if (editingId) path += '/' + encodeURIComponent(editingId)
            else payload.patient_id = user.user_id

            if (saveBtn) {
                saveBtn.disabled = true
                saveBtn.textContent = 'Saving...'
            }

            upRequest(path, {
                method: editingId ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (res) {
                if (!res.ok) {
                    upFeedback(feedback, 'error', upApiMessage(res, 'Failed to save the entry.'))
                    return
                }
                upCloseMbModal()
                upToast(editingId ? 'Entry updated.' : 'Entry added.', 'success')
                upReloadCurrentTab()
            }).catch(function () {
                upFeedback(feedback, 'error', 'Network error while saving the entry.')
            }).finally(function () {
                if (saveBtn) {
                    saveBtn.disabled = false
                    saveBtn.textContent = 'Save entry'
                }
            })
        }

        // ── Vitals modal (triage + patient) ──
        var upVitalsPatientId = null
        var upVitalsInitialValues = null
        var upVitalsSaving = false

        function upVitalsFormValues() {
            return ['upVitalsHeight', 'upVitalsWeight', 'upVitalsBp', 'upVitalsTemp', 'upVitalsPulse'].map(function (id) {
                var input = document.getElementById(id)
                return input ? String(input.value || '').trim() : ''
            })
        }

        function upVitalsHasUnsavedChanges() {
            return !!(upVitalsInitialValues && JSON.stringify(upVitalsFormValues()) !== JSON.stringify(upVitalsInitialValues))
        }

        function upOpenVitalsModal(patientId, patientName) {
            var modal = document.getElementById('upVitalsModal')
            if (!modal) return
            upVitalsPatientId = patientId || (upState.user ? upState.user.user_id : null)

            var subject = document.getElementById('upVitalsSubject')
            if (subject) {
                subject.textContent = patientName
                    ? 'Recording vitals for ' + patientName + '.'
                    : 'Vitals are timestamped on save.'
            }

            var fields = ['upVitalsHeight', 'upVitalsWeight', 'upVitalsBp', 'upVitalsTemp', 'upVitalsPulse']
            for (var i = 0; i < fields.length; i++) {
                var el = document.getElementById(fields[i])
                if (el) el.value = ''
            }
            upVitalsInitialValues = upVitalsFormValues()
            upFeedback(document.getElementById('upVitalsFeedback'), '', '')
            modal.classList.remove('hidden')
        }

        function upCloseVitalsModal(force) {
            if (force !== true && upVitalsSaving) {
                upToast('Please wait for the vitals save to finish.', 'info')
                return false
            }
            if (force !== true && upVitalsHasUnsavedChanges()) {
                if (!document.getElementById('upConfirmModal')) {
                    upToast('Unable to open the discard confirmation. Your vitals were kept.', 'error')
                    return false
                }
                upOpenConfirm({
                    title: 'Discard unsaved vitals?',
                    message: 'You have unsaved changes to these vitals. Do you want to discard your input?',
                    okLabel: 'Discard changes',
                    tone: 'danger',
                    onConfirm: function () { upCloseVitalsModal(true) }
                })
                return false
            }
            var modal = document.getElementById('upVitalsModal')
            if (modal) modal.classList.add('hidden')
            upVitalsInitialValues = null
            return true
        }

        function upSaveVitals() {
            var patientId = upVitalsPatientId
            var feedback = document.getElementById('upVitalsFeedback')
            var saveBtn = document.getElementById('upVitalsSaveBtn')
            if (!patientId) {
                upFeedback(feedback, 'error', 'No patient selected for this vitals entry.')
                return
            }

            function value(id) {
                var el = document.getElementById(id)
                return el ? String(el.value || '').trim() : ''
            }

            var height = value('upVitalsHeight')
            var weight = value('upVitalsWeight')
            var pressure = value('upVitalsBp')
            var temperature = value('upVitalsTemp')
            var pulse = value('upVitalsPulse')

            // The API rejects an all-empty vitals row with this same message.
            if (!height && !weight && !pressure && !temperature && !pulse) {
                upFeedback(feedback, 'error', 'Provide at least one vital sign or close the modal to skip.')
                return
            }

            var payload = { patient_id: patientId }
            if (height) payload.height_cm = height
            if (weight) payload.weight_kg = weight
            if (pressure) payload.blood_pressure = pressure
            if (temperature) payload.temperature = temperature
            if (pulse) payload.pulse_rate = pulse

            if (saveBtn) {
                saveBtn.disabled = true
                saveBtn.textContent = 'Saving...'
            }
            upVitalsSaving = true

            upRequest('/vitals', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (res) {
                if (!res.ok) {
                    upFeedback(feedback, 'error', upApiMessage(res, 'Failed to save vitals.'))
                    return
                }
                upCloseVitalsModal(true)
                upToast('Vitals added.', 'success')
                upReloadCurrentTab()
            }).catch(function () {
                upFeedback(feedback, 'error', 'Network error while saving vitals.')
            }).finally(function () {
                upVitalsSaving = false
                if (saveBtn) {
                    saveBtn.disabled = false
                    saveBtn.textContent = 'Save vitals'
                }
            })
        }

        // ── Transaction modals (See details / Print receipt / Override) ──
        // Ported from the reports & analytics transaction table so the profile
        // page's transaction history offers the same actions. The row buttons
        // themselves are role-filtered in upTxnRowActions.
        var upTxnDetailsId = null
        var upTxnCurrent = null
        var upTxnDetailsModal = document.getElementById('upTxnDetailsModal')
        var upTxnDetailsBody = document.getElementById('upTxnDetailsBody')
        var upTxnPreviewModal = document.getElementById('upTxnPreviewModal')
        var upTxnPreviewFrame = document.getElementById('upTxnPreviewFrame')
        var upTxnOverrideModal = document.getElementById('upTxnOverrideModal')

        function upTwo(v) { return String(v).padStart(2, '0') }

        // ISO timestamp → the wall-clock value <input type="datetime-local"> wants.
        function upLocalInputValue(value) {
            if (!value) return ''
            var d = new Date(value)
            if (isNaN(d.getTime())) return ''
            return d.getFullYear() + '-' + upTwo(d.getMonth() + 1) + '-' + upTwo(d.getDate()) + 'T' + upTwo(d.getHours()) + ':' + upTwo(d.getMinutes())
        }

        function upTxnMoney(value) {
            var n = Number(value || 0)
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        }

        function upTxnStatusBadge(status) {
            var s = String(status || '').toLowerCase()
            var cls = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.68rem] font-semibold border '
            if (s === 'paid') cls += 'bg-emerald-50 text-emerald-700 border-emerald-100'
            else if (s === 'pending') cls += 'bg-amber-50 text-amber-700 border-amber-100'
            else if (s === 'failed') cls += 'bg-rose-50 text-rose-700 border-rose-100'
            else cls += 'bg-slate-50 text-slate-600 border-line'
            return '<span class="' + cls + '">' + upEscape(s || 'unknown') + '</span>'
        }

        function upOpenTxnDetails(id) {
            if (id == null || id === '') return
            upTxnDetailsId = id
            if (upTxnDetailsBody) upTxnDetailsBody.innerHTML = '<p class="text-sm text-slate-400 py-6 text-center">Loading details...</p>'
            if (upTxnDetailsModal) upTxnDetailsModal.classList.remove('hidden')

            // The privileged actions stay hidden unless this viewer may use them.
            var signedIn = upSignedInRole()
            var printBtn = document.getElementById('upTxnDetailsPrintBtn')
            var overrideBtn = document.getElementById('upTxnDetailsOverrideBtn')
            if (printBtn) printBtn.classList.toggle('hidden', !(signedIn === 'admin' || signedIn === 'receptionist'))
            if (overrideBtn) overrideBtn.classList.toggle('hidden', signedIn !== 'admin')

            upGet('/transactions/' + encodeURIComponent(id)).then(function (res) {
                if (!res.ok || !res.data) {
                    if (upTxnDetailsBody) upTxnDetailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Failed to load transaction details.</p>'
                    return
                }
                upRenderTxnDetails(res.data)
            }).catch(function () {
                if (upTxnDetailsBody) upTxnDetailsBody.innerHTML = '<p class="text-sm text-red-600 py-6 text-center">Network error while loading details.</p>'
            })
        }

        function upRenderTxnDetails(tx) {
            if (!upTxnDetailsBody) return
            var appt = tx.appointment || null
            var gross = Number(tx.amount || 0)
            var disc = Number(tx.discount_amount || 0)
            var net = Math.max(0, gross - disc)
            var svcs = appt && Array.isArray(appt.services) ? appt.services : []
            var line = function (label, value) {
                return '<div class="flex items-center justify-between gap-3 px-4 py-2.5"><span class="text-xs text-slate-500">' + label + '</span><span class="text-sm font-bold text-slate-900 text-right">' + value + '</span></div>'
            }
            var servicesHtml = svcs.length
                ? '<div class="px-4 py-2.5"><div class="text-xs text-slate-500 mb-1.5">Services</div><div class="space-y-1">' +
                    svcs.map(function (s) {
                        return '<div class="flex items-center justify-between gap-3 text-[0.8rem]"><span class="text-slate-700">' + upEscape(s.service_name) + '</span><span class="font-semibold text-slate-900">&#8369;' + upTxnMoney(s.price) + '</span></div>'
                    }).join('') +
                '</div></div>'
                : line('Services', '-')
            var processedBy = tx.processed_by_user || tx.processedByUser || null
            var processedByLabel = processedBy
                ? upEscape(upName(processedBy) + (processedBy.role ? ' (' + upTitle(String(processedBy.role).replace(/_/g, ' ')) + ')' : ''))
                : '-'

            upTxnDetailsBody.innerHTML =
                '<div class="rounded-xl border border-slate-200 divide-y divide-line">' +
                    line('Patient', upEscape(upName(appt ? appt.patient : null))) +
                    line('Doctor', upEscape(upName(appt ? appt.doctor : null))) +
                    servicesHtml +
                    line('Gross amount', '&#8369;' + upTxnMoney(gross)) +
                    line('Discount type', upEscape(tx.discount_type || 'none')) +
                    line('Discount amount', '&#8369;' + upTxnMoney(disc)) +
                    line('Net amount', '&#8369;' + upTxnMoney(net)) +
                    line('Payment mode', upEscape(String(tx.payment_mode || 'cash').toUpperCase())) +
                    line('Status', upTxnStatusBadge(tx.payment_status)) +
                    line('Reference #', upEscape(tx.reference_number || '-')) +
                    line('Paid', '&#8369;' + upTxnMoney(tx.money_paid)) +
                    line('Change', '&#8369;' + upTxnMoney(tx.money_change)) +
                    line('Processed by', processedByLabel) +
                    line('Transaction date', upEscape(upDateTime(tx.transaction_datetime) || '-')) +
                '</div>'
        }

        function upCloseTxnDetails() {
            if (upTxnDetailsModal) upTxnDetailsModal.classList.add('hidden')
        }

        // The print route answers with HTML, which window.apiFetch would try to
        // parse as JSON - hence the plain authenticated fetch + iframe srcdoc.
        function upPrintTxnReceipt(id) {
            if (id == null || id === '') return
            fetchWithAuth(apiBaseUrl + '/transactions/' + encodeURIComponent(id) + '/print?embed=1', {
                headers: { 'Accept': 'text/html' }
            })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
                .then(function (res) {
                    if (!res.ok || !res.html) { upToast('Failed to load the payment receipt.', 'error'); return }
                    if (upTxnPreviewFrame) upTxnPreviewFrame.srcdoc = res.html
                    if (upTxnPreviewModal) upTxnPreviewModal.classList.remove('hidden')
                })
                .catch(function () { upToast('Network error while loading the payment receipt.', 'error') })
        }

        function upCloseTxnPreview() {
            if (upTxnPreviewFrame) upTxnPreviewFrame.srcdoc = ''
            if (upTxnPreviewModal) upTxnPreviewModal.classList.add('hidden')
        }

        function upTxnOverrideFeedback(message) {
            var box = document.getElementById('upTxnOverrideError')
            if (!box) return
            if (!message) {
                box.textContent = ''
                box.classList.add('hidden')
                return
            }
            box.textContent = message
            box.classList.remove('hidden')
        }

        function upOpenTxnOverride(id) {
            if (id == null || id === '') return
            if (upSignedInRole() !== 'admin') {
                upToast('Only admins may override a transaction.', 'error')
                return
            }
            var meta = document.getElementById('upTxnOverrideMeta')
            var amount = document.getElementById('upTxnOverrideAmount')
            var discountAmount = document.getElementById('upTxnOverrideDiscountAmount')
            var discountType = document.getElementById('upTxnOverrideDiscountType')
            var paymentMode = document.getElementById('upTxnOverridePaymentMode')
            var paymentStatus = document.getElementById('upTxnOverridePaymentStatus')
            var reference = document.getElementById('upTxnOverrideReference')
            var datetime = document.getElementById('upTxnOverrideDatetime')

            upTxnOverrideFeedback('')
            upTxnCurrent = null
            if (upTxnOverrideModal) upTxnOverrideModal.classList.remove('hidden')
            if (meta) meta.textContent = 'Loading transaction...'
            if (amount) amount.value = ''
            if (discountAmount) discountAmount.value = ''
            if (discountType) discountType.value = 'none'
            if (paymentMode) paymentMode.value = 'cash'
            if (paymentStatus) paymentStatus.value = 'pending'
            if (reference) reference.value = ''
            if (datetime) datetime.value = ''

            upGet('/transactions/' + encodeURIComponent(id)).then(function (res) {
                if (!res.ok || !res.data) {
                    if (meta) meta.textContent = 'Failed to load the transaction.'
                    return
                }
                var cur = res.data
                upTxnCurrent = cur
                var appt = cur.appointment || null
                if (meta) {
                    meta.textContent = 'Txn #' + cur.transaction_id + ' - ' + upName(appt ? appt.patient : null) +
                        ' - recorded ' + (upDateTime(cur.transaction_datetime) || '-') + '.'
                }
                if (amount) amount.value = cur.amount != null ? cur.amount : ''
                if (discountAmount) discountAmount.value = cur.discount_amount != null ? cur.discount_amount : ''
                if (discountType) discountType.value = cur.discount_type || 'none'
                if (paymentMode) paymentMode.value = cur.payment_mode || 'cash'
                if (paymentStatus) paymentStatus.value = cur.payment_status || 'pending'
                if (reference) reference.value = cur.reference_number || ''
                if (datetime) datetime.value = upLocalInputValue(cur.transaction_datetime)
            }).catch(function () {
                if (meta) meta.textContent = 'Network error while loading the transaction.'
            })
        }

        function upCloseTxnOverride() {
            if (upTxnOverrideModal) upTxnOverrideModal.classList.add('hidden')
            upTxnCurrent = null
        }

        function upSaveTxnOverride() {
            upTxnOverrideFeedback('')
            if (!upTxnCurrent) return
            var saveBtn = document.getElementById('upTxnOverrideSave')
            var spinner = document.getElementById('upTxnOverrideSpinner')
            var amount = document.getElementById('upTxnOverrideAmount')
            var discountAmount = document.getElementById('upTxnOverrideDiscountAmount')
            var discountType = document.getElementById('upTxnOverrideDiscountType')
            var paymentMode = document.getElementById('upTxnOverridePaymentMode')
            var paymentStatus = document.getElementById('upTxnOverridePaymentStatus')
            var reference = document.getElementById('upTxnOverrideReference')
            var datetime = document.getElementById('upTxnOverrideDatetime')

            // amount / discount_amount are validated as numeric when present, so
            // an empty field must be omitted rather than sent as null.
            var payload = {
                discount_type: discountType ? discountType.value : 'none',
                payment_mode: paymentMode ? paymentMode.value : 'cash',
                payment_status: paymentStatus ? paymentStatus.value : 'pending',
                reference_number: reference && reference.value !== '' ? String(reference.value).trim() : null,
                transaction_datetime: datetime && datetime.value !== '' ? datetime.value : null
            }
            if (amount && amount.value !== '' && !isNaN(Number(amount.value))) {
                payload.amount = Number(amount.value)
            }
            if (discountAmount && discountAmount.value !== '' && !isNaN(Number(discountAmount.value))) {
                payload.discount_amount = Number(discountAmount.value)
            }

            if (saveBtn) saveBtn.disabled = true
            if (spinner) spinner.classList.remove('hidden')

            fetchWithAuth(apiBaseUrl + '/transactions/' + encodeURIComponent(upTxnCurrent.transaction_id), {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (res) {
                    if (saveBtn) saveBtn.disabled = false
                    if (spinner) spinner.classList.add('hidden')
                    if (!res.ok || !res.data) {
                        upTxnOverrideFeedback(res.data && res.data.message ? String(res.data.message) : 'Failed to save the override.')
                        return
                    }
                    upCloseTxnOverride()
                    upToast('Transaction override saved.', 'success')
                    if (upTxnDetailsId) upOpenTxnDetails(upTxnDetailsId)
                    upReloadCurrentTab()
                })
                .catch(function () {
                    if (saveBtn) saveBtn.disabled = false
                    if (spinner) spinner.classList.add('hidden')
                    upTxnOverrideFeedback('Network error while saving the override.')
                })
        }

        (function wireUpTxnModals() {
            var detailsClose = document.getElementById('upTxnDetailsClose')
            if (detailsClose) detailsClose.addEventListener('click', upCloseTxnDetails)
            if (upTxnDetailsModal) upTxnDetailsModal.addEventListener('click', function (e) { if (e.target === upTxnDetailsModal) upCloseTxnDetails() })

            var detailsPrint = document.getElementById('upTxnDetailsPrintBtn')
            if (detailsPrint) detailsPrint.addEventListener('click', function () { if (upTxnDetailsId) upPrintTxnReceipt(upTxnDetailsId) })
            var detailsOverride = document.getElementById('upTxnDetailsOverrideBtn')
            if (detailsOverride) detailsOverride.addEventListener('click', function () { if (upTxnDetailsId) upOpenTxnOverride(upTxnDetailsId) })

            var previewClose = document.getElementById('upTxnPreviewClose')
            if (previewClose) previewClose.addEventListener('click', upCloseTxnPreview)
            var previewCloseBtn = document.getElementById('upTxnPreviewCloseBtn')
            if (previewCloseBtn) previewCloseBtn.addEventListener('click', upCloseTxnPreview)
            if (upTxnPreviewModal) upTxnPreviewModal.addEventListener('click', function (e) { if (e.target === upTxnPreviewModal) upCloseTxnPreview() })
            var previewPrint = document.getElementById('upTxnPreviewPrintBtn')
            if (previewPrint) previewPrint.addEventListener('click', function () {
                if (upTxnPreviewFrame && upTxnPreviewFrame.contentWindow) {
                    try {
                        upTxnPreviewFrame.contentWindow.focus()
                        upTxnPreviewFrame.contentWindow.print()
                    } catch (e) {
                        upToast('Receipt loaded. Use the print dialog to print it.', 'info')
                    }
                }
            })

            var overrideClose = document.getElementById('upTxnOverrideClose')
            if (overrideClose) overrideClose.addEventListener('click', upCloseTxnOverride)
            var overrideCancel = document.getElementById('upTxnOverrideCancel')
            if (overrideCancel) overrideCancel.addEventListener('click', upCloseTxnOverride)
            if (upTxnOverrideModal) upTxnOverrideModal.addEventListener('click', function (e) { if (e.target === upTxnOverrideModal) upCloseTxnOverride() })
            var overrideSave = document.getElementById('upTxnOverrideSave')
            if (overrideSave) overrideSave.addEventListener('click', upSaveTxnOverride)
        })()

        // =====================================================================
        // VISIT DETAILS + DOCUMENT PREVIEW (prescription receipt / lab result)
        // The same fields and the same printable endpoints the patient-records
        // modal uses, rebuilt for the full-page profile.
        // =====================================================================
        var upVisitDetailsModal = document.getElementById('upVisitDetailsModal')
        var upVisitDetailsBody = document.getElementById('upVisitDetailsBody')
        var upVisitDetailsSubtitle = document.getElementById('upVisitDetailsSubtitle')
        var upDocPreviewModal = document.getElementById('upDocPreviewModal')
        var upDocPreviewTitle = document.getElementById('upDocPreviewTitle')
        var upDocPreviewFrame = document.getElementById('upDocPreviewFrame')

        function upDetailRow(label, value) {
            var text = (value === null || value === undefined || value === '') ? '-' : String(value)
            return '<div class="text-slate-500">' + upEscape(label) + '</div>' +
                '<div class="text-slate-800 font-medium break-words">' + upEscape(text) + '</div>'
        }

        function upDetailBlock(title, rowsHtml) {
            return '<div class="rounded-2xl border border-slate-200 bg-white p-3 mb-3">' +
                '<div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">' + upEscape(title) + '</div>' +
                '<div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[0.78rem]">' + rowsHtml + '</div>' +
            '</div>'
        }

        function upOpenVisitDetails(visit) {
            if (!upVisitDetailsModal || !upVisitDetailsBody || !visit) return
            if (upVisitDetailsSubtitle) upVisitDetailsSubtitle.textContent = upName(upState.user, 'Visit record')

            var apptRows = upDetailRow('Date & time', upDateTime(visit.dateTime)) +
                upDetailRow('Doctor', visit.doctor) +
                upDetailRow('Type', String(visit.apptType || '').replace(/_/g, '-')) +
                upDetailRow('Status', upTitle(visit.apptStatus))

            var payRows = upDetailRow('Services', (visit.services || []).join('; ')) +
                upDetailRow('Fees', upMoney(visit.amount)) +
                upDetailRow('Payment status', upTitle(visit.paymentStatus))

            var careRows = upDetailRow('Diagnosis', visit.diagnosis) +
                upDetailRow('Treatment', visit.treatment) +
                upDetailRow('Prescriptions', (visit.prescriptions || []).join('; ')) +
                upDetailRow('Laboratory services', (visit.labServices || []).join(', '))

            upVisitDetailsBody.innerHTML = upDetailBlock('Visit', apptRows) +
                upDetailBlock('Services & payment', payRows) +
                upDetailBlock('Diagnosis & treatment', careRows)

            upVisitDetailsModal.classList.remove('hidden')
        }

        function upCloseVisitDetails() {
            if (!upVisitDetailsModal) return
            upVisitDetailsModal.classList.add('hidden')
            if (upVisitDetailsBody) upVisitDetailsBody.innerHTML = ''
        }

        // Every print route (/print/lab-results/{id}, /print/prescriptions/{id},
        // ...) sits behind auth:sanctum. Pointing an iframe straight at the URL
        // sends no Authorization header, so the request is treated as a guest and
        // the modal renders the web login page. Fetching the HTML with the bearer
        // token and injecting it as srcdoc keeps the preview authenticated.
        function upDocPreviewLoading() {
            return '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;}</style></head><body><div>Loading preview&hellip;</div></body></html>'
        }

        function upDocPreviewUnavailable(label) {
            return '<!DOCTYPE html><html><head><style>body{font-family:ui-sans-serif,system-ui,sans-serif;background:#fff;color:#94a3b8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;font-size:14px;text-align:center;}</style></head><body><div>' + upEscape(label || 'Document') + ' preview is unavailable.<br>Please close and try again.</div></body></html>'
        }

        function upOpenDocPreview(title, url) {
            if (!upDocPreviewModal || !upDocPreviewFrame || !url) return
            if (upDocPreviewTitle) upDocPreviewTitle.textContent = title || 'Document preview'
            upDocPreviewFrame.srcdoc = upDocPreviewLoading()
            upDocPreviewModal.classList.remove('hidden')
            fetchWithAuth(url, { headers: { 'Accept': 'text/html' } })
                .then(function (r) { return r.text().then(function (html) { return { ok: r.ok, html: html } }).catch(function () { return { ok: r.ok, html: '' } }) })
                .then(function (res) {
                    if (!res.ok || !res.html) { upDocPreviewFrame.srcdoc = upDocPreviewUnavailable(title); return }
                    upDocPreviewFrame.srcdoc = res.html
                })
                .catch(function () { upDocPreviewFrame.srcdoc = upDocPreviewUnavailable(title) })
        }

        function upCloseDocPreview() {
            if (!upDocPreviewModal) return
            upDocPreviewModal.classList.add('hidden')
            if (upDocPreviewFrame) upDocPreviewFrame.srcdoc = ''
        }

        // ── Laboratory request / result details ──
        var upLabDetailsModal = document.getElementById('upLabDetailsModal')
        var upLabDetailsBody = document.getElementById('upLabDetailsBody')
        var upLabDetailsSubtitle = document.getElementById('upLabDetailsSubtitle')

        // lab_results.result is free-form: plain narrative for some tests, a
        // JSON blob holding a base64 attachment for imaging ones. Only the
        // readable narrative belongs in the details viewer - the attachment
        // travels with the printed result behind "See result".
        function upLabReadableResult(value) {
            var text = (typeof value === 'string') ? value : ''
            if (!text) return ''
            if (text.length > 300) return ''
            if (text.indexOf('base64,') !== -1) return ''
            var head = text.charAt(0)
            if (head === '{' || head === '[') return ''
            return text
        }

        function upOpenLabDetails(lab) {
            if (!upLabDetailsModal || !upLabDetailsBody || !lab) return
            if (upLabDetailsSubtitle) upLabDetailsSubtitle.textContent = upText(lab.requestCode, 'Laboratory request')

            var requestRows = upDetailRow('Request ID', lab.requestCode) +
                upDetailRow('Patient', lab.patientName) +
                upDetailRow('Test', lab.service) +
                upDetailRow('Department', lab.department) +
                upDetailRow('Requesting physician', lab.physician) +
                upDetailRow('Requested', upDateTime(lab.requestedAt)) +
                upDetailRow('Status', upTitle(lab.status)) +
                upDetailRow('Remarks', lab.remarks)

            var html = upDetailBlock('Request', requestRows)

            if (lab.result) {
                html += upDetailBlock('Result', upDetailRow('Result status', upTitle(lab.result.status)) +
                    upDetailRow('Performed by', lab.result.performedBy) +
                    upDetailRow('Completed', upDateTime(lab.result.completedAt)) +
                    upDetailRow('Released', upDateTime(lab.result.releasedAt)) +
                    upDetailRow('Findings', lab.result.findings) +
                    upDetailRow('Result', upLabReadableResult(lab.result.result)) +
                    upDetailRow('Notes', lab.result.notes) +
                    upDetailRow('Staff remarks', lab.result.staffRemarks))
            }

            upLabDetailsBody.innerHTML = html
            upLabDetailsModal.classList.remove('hidden')
        }

        function upCloseLabDetails() {
            if (!upLabDetailsModal) return
            upLabDetailsModal.classList.add('hidden')
            if (upLabDetailsBody) upLabDetailsBody.innerHTML = ''
        }

        // ── Admin-only lab request status override ──
        var upLabOverrideModal = document.getElementById('upLabOverrideModal')
        var upLabOverrideRequestId = null

        function upLabOverrideFeedback(message) {
            var el = document.getElementById('upLabOverrideError')
            if (!el) return
            if (!message) {
                el.className = 'hidden'
                el.textContent = ''
                return
            }
            el.className = 'mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700'
            el.textContent = message
        }

        function upOpenLabOverride(requestId, lab) {
            if (requestId == null || requestId === '') return
            if (upSignedInRole() !== 'admin') {
                upToast('Only admins may override a lab request status.', 'error')
                return
            }
            var meta = document.getElementById('upLabOverrideMeta')
            var status = document.getElementById('upLabOverrideStatus')

            upLabOverrideFeedback('')
            upLabOverrideRequestId = String(requestId)
            if (meta) {
                meta.textContent = upText(lab && lab.requestCode, 'Lab request') +
                    (lab && lab.patientName ? ' - ' + lab.patientName : '') +
                    (lab && lab.service ? ' - ' + lab.service : '') +
                    (lab && lab.status ? ' (currently ' + upTitle(lab.status) + ')' : '') + '.'
            }
            if (status) status.value = (lab && lab.status) ? String(lab.status) : 'queued'
            if (upLabOverrideModal) upLabOverrideModal.classList.remove('hidden')
        }

        function upCloseLabOverride() {
            if (upLabOverrideModal) upLabOverrideModal.classList.add('hidden')
            upLabOverrideRequestId = null
        }

        function upSaveLabOverride() {
            upLabOverrideFeedback('')
            if (upLabOverrideRequestId == null) return
            var status = document.getElementById('upLabOverrideStatus')
            var saveBtn = document.getElementById('upLabOverrideSave')
            var spinner = document.getElementById('upLabOverrideSpinner')
            if (!status) return

            // The laboratory routes sit outside the /api prefix, so they are
            // plain web routes guarded by CSRF. window.apiFetch goes through
            // axios, which echoes the XSRF-TOKEN cookie back for us - a raw
            // fetch would be rejected with "CSRF token mismatch".
            var request = window.apiFetch
            if (typeof request !== 'function') {
                upLabOverrideFeedback('Cannot reach the server from this page.')
                return
            }

            if (saveBtn) saveBtn.disabled = true
            if (spinner) spinner.classList.remove('hidden')

            request(labRequestsUrl + '/' + encodeURIComponent(upLabOverrideRequestId) + '/status', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: status.value })
            })
                .then(function (r) {
                    return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } })
                })
                .then(function (res) {
                    if (saveBtn) saveBtn.disabled = false
                    if (spinner) spinner.classList.add('hidden')
                    if (!res.ok) {
                        upLabOverrideFeedback(upApiMessage(res, 'Failed to override the status.'))
                        return
                    }
                    upCloseLabOverride()
                    upToast('Lab request status updated.', 'success')
                    upReloadCurrentTab()
                })
                .catch(function () {
                    if (saveBtn) saveBtn.disabled = false
                    if (spinner) spinner.classList.add('hidden')
                    upLabOverrideFeedback('Network error while saving the override.')
                })
        }

        // ── Inventory movement details ──
        var upInvTxDetailsModal = document.getElementById('upInvTxDetailsModal')
        var upInvTxDetailsBody = document.getElementById('upInvTxDetailsBody')

        function upOpenInvTxDetails(ctx) {
            if (!upInvTxDetailsModal || !upInvTxDetailsBody || !ctx) return

            var subtitle = document.getElementById('upInvTxDetailsSubtitle')
            if (subtitle) subtitle.textContent = upText(ctx.itemName, 'Stock movement')

            var movement = upDetailRow('Item', ctx.itemName) +
                upDetailRow('Movement', upTitle(String(ctx.type || '').replace(/_/g, ' '))) +
                upDetailRow('Quantity', String(ctx.quantity) + (ctx.unit ? ' ' + ctx.unit : '')) +
                upDetailRow('Stock', ctx.previousQuantity + ' \u2192 ' + ctx.newQuantity) +
                upDetailRow('Recorded', upDateTime(ctx.recordedAt)) +
                upDetailRow('Recorded by', ctx.recordedBy) +
                upDetailRow('Reference', ctx.reference) +
                upDetailRow('Reason', ctx.reason)

            var html = upDetailBlock('Movement', movement)

            if (ctx.overriddenAt) {
                html += upDetailBlock('Admin override',
                    upDetailRow('Corrected by', ctx.overriddenBy) +
                    upDetailRow('Corrected on', upDateTime(ctx.overriddenAt)) +
                    upDetailRow('Note', ctx.overrideNotes) +
                    upDetailRow('Original quantity', ctx.originalQuantity) +
                    upDetailRow('Original stock', ctx.originalPreviousQuantity + ' \u2192 ' + ctx.originalNewQuantity))
            }

            upInvTxDetailsBody.innerHTML = html
            upInvTxDetailsModal.classList.remove('hidden')
        }

        function upCloseInvTxDetails() {
            if (!upInvTxDetailsModal) return
            upInvTxDetailsModal.classList.add('hidden')
            if (upInvTxDetailsBody) upInvTxDetailsBody.innerHTML = ''
        }

        // ── Admin-only inventory movement override ──
        var upInvTxOverrideModal = document.getElementById('upInvTxOverrideModal')
        var upInvTxOverrideId = null

        function upInvTxOverrideFeedback(message) {
            var el = document.getElementById('upInvTxOverrideError')
            if (!el) return
            if (!message) {
                el.className = 'hidden'
                el.textContent = ''
                return
            }
            el.className = 'mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700'
            el.textContent = message
        }

        function upInvTxOverrideHint(type) {
            if (type === 'in') return 'New stock must equal previous stock + quantity.'
            if (type === 'out') return 'New stock must equal previous stock \u2212 quantity.'
            return 'Quantity must equal the difference between previous stock and new stock.'
        }

        function upOpenInvTxOverride(ctx) {
            if (!ctx || ctx.id == null) return
            if (upSignedInRole() !== 'admin') {
                upToast('Only admins may override a recorded stock movement.', 'error')
                return
            }

            upInvTxOverrideFeedback('')
            upInvTxOverrideId = String(ctx.id)

            var meta = document.getElementById('upInvTxOverrideMeta')
            if (meta) {
                meta.textContent = upText(ctx.itemName, 'Stock movement') +
                    ' - recorded as ' + upTitle(String(ctx.type || '').replace(/_/g, ' ')) +
                    ': quantity ' + ctx.quantity + ', stock ' + ctx.previousQuantity + ' \u2192 ' + ctx.newQuantity + '.'
            }

            var hint = document.getElementById('upInvTxOverrideHint')
            if (hint) hint.textContent = upInvTxOverrideHint(ctx.type)

            var qty = document.getElementById('upInvTxOverrideQty')
            var prev = document.getElementById('upInvTxOverridePrev')
            var next = document.getElementById('upInvTxOverrideNew')
            var reason = document.getElementById('upInvTxOverrideReason')
            if (qty) qty.value = ctx.quantity
            if (prev) prev.value = ctx.previousQuantity
            if (next) next.value = ctx.newQuantity
            if (reason) reason.value = ''

            if (upInvTxOverrideModal) upInvTxOverrideModal.classList.remove('hidden')
        }

        function upCloseInvTxOverride() {
            if (upInvTxOverrideModal) upInvTxOverrideModal.classList.add('hidden')
            upInvTxOverrideId = null
        }

        function upSaveInvTxOverride() {
            upInvTxOverrideFeedback('')
            if (upInvTxOverrideId == null) return

            var qty = document.getElementById('upInvTxOverrideQty')
            var prev = document.getElementById('upInvTxOverridePrev')
            var next = document.getElementById('upInvTxOverrideNew')
            var reason = document.getElementById('upInvTxOverrideReason')
            var saveBtn = document.getElementById('upInvTxOverrideSave')
            var spinner = document.getElementById('upInvTxOverrideSpinner')

            var body = {
                quantity: Number(qty ? qty.value : 0),
                previous_quantity: Number(prev ? prev.value : 0),
                new_quantity: Number(next ? next.value : 0),
                reason: upText(reason ? reason.value : '', '')
            }

            if (!body.reason) {
                upInvTxOverrideFeedback('Please give a reason for the override.')
                return
            }

            var request = window.apiFetch
            if (typeof request !== 'function') {
                upInvTxOverrideFeedback('Cannot reach the server from this page.')
                return
            }

            if (saveBtn) saveBtn.disabled = true
            if (spinner) spinner.classList.remove('hidden')

            request(labInventoryTxUrl + '/' + encodeURIComponent(upInvTxOverrideId) + '/override', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            })
                .then(function (r) {
                    return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } })
                })
                .then(function (res) {
                    if (saveBtn) saveBtn.disabled = false
                    if (spinner) spinner.classList.add('hidden')

                    if (!res.ok) {
                        upInvTxOverrideFeedback(upApiMessage(res, 'Unable to override that stock movement.'))
                        return
                    }

                    upToast('The recorded stock movement was overridden.', 'success')
                    upCloseInvTxOverride()
                    upReloadCurrentTab()
                })
                .catch(function () {
                    if (saveBtn) saveBtn.disabled = false
                    if (spinner) spinner.classList.add('hidden')
                    upInvTxOverrideFeedback('Network error while saving the override.')
                })
        }

        (function wireUpVisitModals() {
            var visitClose = document.getElementById('upVisitDetailsClose')
            if (visitClose) visitClose.addEventListener('click', upCloseVisitDetails)
            var visitCloseBtn = document.getElementById('upVisitDetailsCloseBtn')
            if (visitCloseBtn) visitCloseBtn.addEventListener('click', upCloseVisitDetails)
            if (upVisitDetailsModal) upVisitDetailsModal.addEventListener('click', function (e) { if (e.target === upVisitDetailsModal) upCloseVisitDetails() })

            var docClose = document.getElementById('upDocPreviewClose')
            if (docClose) docClose.addEventListener('click', upCloseDocPreview)
            var docCloseBtn = document.getElementById('upDocPreviewCloseBtn')
            if (docCloseBtn) docCloseBtn.addEventListener('click', upCloseDocPreview)
            if (upDocPreviewModal) upDocPreviewModal.addEventListener('click', function (e) { if (e.target === upDocPreviewModal) upCloseDocPreview() })
            var docPrint = document.getElementById('upDocPreviewPrintBtn')
            if (docPrint) docPrint.addEventListener('click', function () {
                if (upDocPreviewFrame && upDocPreviewFrame.contentWindow) {
                    try {
                        upDocPreviewFrame.contentWindow.focus()
                        upDocPreviewFrame.contentWindow.print()
                    } catch (e) {
                        upToast('Document loaded. Use the print dialog to print it.', 'info')
                    }
                }
            })

            var labClose = document.getElementById('upLabDetailsClose')
            if (labClose) labClose.addEventListener('click', upCloseLabDetails)
            var labCloseBtn = document.getElementById('upLabDetailsCloseBtn')
            if (labCloseBtn) labCloseBtn.addEventListener('click', upCloseLabDetails)
            if (upLabDetailsModal) upLabDetailsModal.addEventListener('click', function (e) { if (e.target === upLabDetailsModal) upCloseLabDetails() })

            var labOvClose = document.getElementById('upLabOverrideClose')
            if (labOvClose) labOvClose.addEventListener('click', upCloseLabOverride)
            var labOvCancel = document.getElementById('upLabOverrideCancel')
            if (labOvCancel) labOvCancel.addEventListener('click', upCloseLabOverride)
            if (upLabOverrideModal) upLabOverrideModal.addEventListener('click', function (e) { if (e.target === upLabOverrideModal) upCloseLabOverride() })
            var labOvSave = document.getElementById('upLabOverrideSave')
            if (labOvSave) labOvSave.addEventListener('click', upSaveLabOverride)

            var invClose = document.getElementById('upInvTxDetailsClose')
            if (invClose) invClose.addEventListener('click', upCloseInvTxDetails)
            var invCloseBtn = document.getElementById('upInvTxDetailsCloseBtn')
            if (invCloseBtn) invCloseBtn.addEventListener('click', upCloseInvTxDetails)
            if (upInvTxDetailsModal) upInvTxDetailsModal.addEventListener('click', function (e) { if (e.target === upInvTxDetailsModal) upCloseInvTxDetails() })

            var invOvClose = document.getElementById('upInvTxOverrideClose')
            if (invOvClose) invOvClose.addEventListener('click', upCloseInvTxOverride)
            var invOvCancel = document.getElementById('upInvTxOverrideCancel')
            if (invOvCancel) invOvCancel.addEventListener('click', upCloseInvTxOverride)
            if (upInvTxOverrideModal) upInvTxOverrideModal.addEventListener('click', function (e) { if (e.target === upInvTxOverrideModal) upCloseInvTxOverride() })
            var invOvSave = document.getElementById('upInvTxOverrideSave')
            if (invOvSave) invOvSave.addEventListener('click', upSaveInvTxOverride)
        })()

        // =====================================================================
        // LINK ACCOUNT (dependent <-> guardian)
        //
        // One modal, two directions: a dependent profile offers to attach itself
        // to a guardian, every other patient profile offers to adopt an existing
        // account as a dependent. The API call names both sides either way.
        // =====================================================================
        var upLinkState = { mode: 'dependent', selected: null, matchCriteria: {}, unlink: null }

        function upLinkNameOf(u) {
            if (!u) return ''
            var name = [u.firstname, u.middlename, u.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            return name || (u.email ? String(u.email) : ('User #' + u.user_id))
        }

        // ── Deep match ──────────────────────────────────────────────────────
        // The same field set the shared Match-a-patient modal collects. It is
        // rebuilt here with upMatch* ids so it can stack above the link modal
        // without colliding with the copy already on the register page.
        var upMatchFieldIds = {
            match_last_name: 'upMatchLastname',
            match_first_name: 'upMatchFirstname',
            match_middle_name: 'upMatchMiddlename',
            match_sex: 'upMatchSex',
            match_birthdate: 'upMatchBirthdate',
            match_nationality: 'upMatchNationality',
            match_address: 'upMatchAddress',
            match_philhealth: 'upMatchPhilhealth',
            match_email: 'upMatchEmail',
            match_contact_number: 'upMatchContactNumber'
        }

        function upMatchField(key) {
            return document.getElementById(upMatchFieldIds[key] || '')
        }

        function upMatchCollect() {
            var criteria = {}
            Object.keys(upMatchFieldIds).forEach(function (key) {
                var el = upMatchField(key)
                var value = el ? String(el.value || '').trim() : ''
                if (value !== '') criteria[key] = value
            })
            return criteria
        }

        function upMatchClear() {
            Object.keys(upMatchFieldIds).forEach(function (key) {
                var el = upMatchField(key)
                if (el) el.value = ''
            })
            upFeedback(document.getElementById('upMatchError'), '', '')
        }

        // The recap shown above the results, e.g.
        // "Matching Name: Juan Dela Cruz | Sex: male | Born: 1990-01-01".
        function upMatchSummary(criteria) {
            if (!criteria) return ''
            var parts = []
            var name = [criteria.match_first_name, criteria.match_middle_name, criteria.match_last_name]
                .filter(function (v) { return String(v || '').trim() !== '' })
                .join(' ')
            if (name) parts.push('Name: ' + name)
            if (criteria.match_sex) parts.push('Sex: ' + criteria.match_sex)
            if (criteria.match_birthdate) parts.push('Born: ' + criteria.match_birthdate)
            if (criteria.match_nationality) parts.push('Nationality: ' + criteria.match_nationality)
            if (criteria.match_philhealth) parts.push('PHIC: ' + criteria.match_philhealth)
            if (criteria.match_email) parts.push('Email: ' + criteria.match_email)
            if (criteria.match_contact_number) parts.push('Contact: ' + criteria.match_contact_number)
            if (criteria.match_address) parts.push('Address: ' + criteria.match_address)
            return parts.length ? ('Matching ' + parts.join(' | ')) : ''
        }

        function upMatchOpen() {
            var modal = document.getElementById('upMatchModal')
            if (!modal) return
            upMatchClear()
            modal.classList.remove('hidden')
            var first = upMatchField('match_first_name') || upMatchField('match_last_name')
            if (first) first.focus()
        }

        function upMatchClose() {
            var modal = document.getElementById('upMatchModal')
            if (modal) modal.classList.add('hidden')
        }

        function upMatchRun() {
            var criteria = upMatchCollect()
            if (!Object.keys(criteria).length) {
                upFeedback(document.getElementById('upMatchError'), 'error', 'Please fill in at least one detail to search.')
                return
            }
            upLinkState.matchCriteria = criteria
            upLinkSetMatchBar(criteria)
            var search = document.getElementById('upLinkSearch')
            if (search) search.value = ''
            upMatchClose()
            upLinkFetch('')
        }

        function upLinkMatchActive() {
            return Object.keys(upLinkState.matchCriteria).length > 0
        }

        function upLinkSetMatchBar(criteria) {
            var active = !!criteria && Object.keys(criteria).length > 0
            var bar = document.getElementById('upLinkMatchBar')
            var summary = document.getElementById('upLinkMatchSummary')
            var search = document.getElementById('upLinkSearch')
            if (bar) {
                bar.classList.toggle('hidden', !active)
                bar.classList.toggle('flex', active)
            }
            if (summary) summary.textContent = active ? (upMatchSummary(criteria) || 'Deep matching active') : ''
            if (search) {
                // The match criteria replace the free-text search, so the field
                // is disabled while a match is running.
                search.disabled = active
                search.classList.toggle('opacity-60', active)
                search.classList.toggle('cursor-not-allowed', active)
            }
        }

        function upOpenLinkAccountModal() {
            var modal = document.getElementById('upLinkModal')
            var user = upState.user
            if (!modal || !user) return

            upLinkState.mode = user.is_dependent ? 'guardian' : 'dependent'
            upLinkState.selected = null
            upLinkState.matchCriteria = {}

            var title = document.getElementById('upLinkTitle')
            var subject = document.getElementById('upLinkSubject')
            if (title) title.textContent = upLinkState.mode === 'guardian' ? 'Link to a guardian' : 'Link a dependent'
            if (subject) {
                subject.textContent = upLinkState.mode === 'guardian'
                    ? upLinkNameOf(user) + ' will be attached to the guardian you pick.'
                    : upLinkNameOf(user) + ' will become the guardian of the account you pick.'
            }

            var rel = document.getElementById('upLinkRelationship')
            if (rel) rel.value = ''
            var search = document.getElementById('upLinkSearch')
            if (search) search.value = ''
            var listLabel = document.getElementById('upLinkListLabel')
            if (listLabel) listLabel.textContent = upLinkState.mode === 'guardian' ? 'Latest guardians' : 'Latest patients'

            upLinkSetMatchBar(null)
            upLinkRenderDetail(null)
            upFeedback(document.getElementById('upLinkFeedback'), '', '')
            upLinkUpdateConfirm()
            modal.classList.remove('hidden')
            upLinkFetch('')
        }

        function upCloseLinkAccountModal() {
            var modal = document.getElementById('upLinkModal')
            if (modal) modal.classList.add('hidden')
        }

        function upLinkFetch(query) {
            var body = document.getElementById('upLinkList')
            if (body) body.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">Loading accounts…</div>'

            // A new result set invalidates whatever was picked from the old one.
            upLinkState.selected = null
            upLinkRenderDetail(null)

            // Guardians have to be standalone patients, which is exactly what
            // parents_only filters for. For a dependent, any patient will do -
            // the ones that cannot be adopted are dropped below.
            var url = "{{ url('/api/patients') }}?per_page=15" + (upLinkState.mode === 'guardian' ? '&parents_only=1' : '')
            var trimmed = String(query || '').trim()
            if (trimmed) url += '&search=' + encodeURIComponent(trimmed)
            Object.keys(upLinkState.matchCriteria).forEach(function (key) {
                var value = String(upLinkState.matchCriteria[key] || '').trim()
                if (value !== '') url += '&' + key + '=' + encodeURIComponent(value)
            })

            var listLabel = document.getElementById('upLinkListLabel')
            if (listLabel) {
                listLabel.textContent = upLinkMatchActive()
                    ? 'Match results'
                    : (trimmed ? 'Search results' : (upLinkState.mode === 'guardian' ? 'Latest guardians' : 'Latest patients'))
            }

            upGetUrl(url).then(function (res) {
                var list = res.ok && res.data
                    ? (Array.isArray(res.data.data) ? res.data.data : (Array.isArray(res.data) ? res.data : []))
                    : []
                var selfId = String(upState.user ? upState.user.user_id : '')
                list = list.filter(function (p) {
                    if (String(p.user_id) === selfId) return false
                    if (upLinkState.mode === 'guardian') return !p.is_dependent
                    return !p.is_dependent && !p.parent_user_id
                })
                upLinkRenderList(list)
            }).catch(function () {
                if (body) body.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">Network error.</div>'
            })
        }

        function upLinkRenderList(items) {
            var body = document.getElementById('upLinkList')
            if (!body) return

            if (!items.length) {
                body.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">No accounts found.</div>'
                upLinkRenderDetail(null)
                return
            }

            var activeId = upLinkState.selected ? String(upLinkState.selected.user_id) : null
            var html = ''
            items.forEach(function (p, idx) {
                var meta = []
                if (p.email) meta.push(String(p.email))
                if (p.contact_number) meta.push(String(p.contact_number))
                var isActive = activeId && String(p.user_id) === activeId
                html += '<button type="button" class="up-link-pick w-full rounded-xl border px-3 py-3 text-left transition-colors ' +
                    (isActive ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-white hover:border-green-200 hover:bg-slate-50') +
                    '" data-idx="' + idx + '">' +
                    '<div class="truncate text-[0.8rem] font-semibold text-slate-900">' + upEscape(upLinkNameOf(p)) + '</div>' +
                    '<div class="mt-1 truncate text-[0.72rem] text-slate-500">' + upEscape(meta.join(' • ')) + '</div>' +
                '</button>'
            })
            body.innerHTML = html

            Array.prototype.forEach.call(body.querySelectorAll('button.up-link-pick'), function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-idx') || '-1', 10)
                    var chosen = items[idx]
                    if (!chosen) return
                    upLinkState.selected = chosen
                    upLinkRenderList(items)
                })
            })
            upLinkRenderDetail(upLinkState.selected)
        }

        function upLinkAge(birthdate) {
            if (!birthdate) return ''
            var bd = new Date(birthdate)
            if (isNaN(bd.getTime())) return ''
            return Math.floor((new Date() - bd) / 31557600000)
        }

        // Right panel: who the staff member is about to attach, so the link is
        // never confirmed against a name alone.
        function upLinkRenderDetail(patient) {
            var body = document.getElementById('upLinkDetail')
            if (!body) return

            if (!patient) {
                body.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-400">Select an account to view details.</div>'
                upLinkUpdateConfirm()
                return
            }

            var age = upLinkAge(patient.birthdate)
            var barangay = upBarangayById[String(patient.barangay_id)] || patient.barangay_name || '-'
            var roleNote = upLinkState.mode === 'guardian'
                ? 'Will be linked as the guardian of this account'
                : 'Will be linked as a dependent of this account'
            var rows = [
                ['Age', age ? (age + ' years old') : '-'],
                ['Date of birth', patient.birthdate ? String(patient.birthdate).slice(0, 10) : '-'],
                ['Sex', patient.sex ? String(patient.sex) : '-'],
                ['Barangay', barangay],
                ['Address', patient.address || '-'],
                ['Contact', patient.contact_number || '-'],
                ['Email', patient.email || '-']
            ]
            var summary = ''
            rows.forEach(function (row) {
                summary += '<div class="text-slate-500">' + upEscape(row[0]) + '</div>' +
                    '<div class="break-words font-medium text-slate-800">' + upEscape(row[1]) + '</div>'
            })

            body.innerHTML = '' +
                '<div class="space-y-3">' +
                    '<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">' +
                        '<div class="flex items-start gap-3">' +
                            '<div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-green-200 bg-green-50 text-green-600">' +
                                '<svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="5"/><path d="M3 21v-2a7 7 0 0 1 14 0v2"/></svg>' +
                            '</div>' +
                            '<div class="min-w-0 flex-1">' +
                                '<div class="mb-1 text-[0.68rem] uppercase tracking-widest text-slate-400">Patient</div>' +
                                '<div class="break-words text-base font-semibold text-slate-900">' + upEscape(upLinkNameOf(patient)) + '</div>' +
                                '<div class="mt-1 text-[0.78rem] text-slate-500">#' + upEscape(patient.user_id) + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="rounded-2xl border border-green-200 bg-green-50/70 px-3 py-2 text-[0.75rem] font-semibold text-green-800">' + upEscape(roleNote) + '</div>' +
                    '<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">' +
                        '<div class="mb-2 text-[0.68rem] uppercase tracking-widest text-slate-400">Patient Summary</div>' +
                        '<div class="grid grid-cols-2 gap-x-3 gap-y-2 text-[0.78rem]">' + summary + '</div>' +
                    '</div>' +
                '</div>'
            upLinkUpdateConfirm()
        }

        function upLinkUpdateConfirm() {
            var btn = document.getElementById('upLinkConfirmBtn')
            var rel = document.getElementById('upLinkRelationship')
            if (!btn) return
            btn.disabled = !upLinkState.selected || !rel || !rel.value
        }

        function upLinkRelationshipLabel() {
            var rel = document.getElementById('upLinkRelationship')
            var value = rel ? String(rel.value || '') : ''
            return value ? value.charAt(0).toUpperCase() + value.slice(1) : ''
        }

        // Whichever side the profile represents, the confirmation names both.
        function upLinkNames() {
            var selfName = upLinkNameOf(upState.user)
            var selectedName = upLinkNameOf(upLinkState.selected)
            return upLinkState.mode === 'guardian'
                ? { dependent: selfName, guardian: selectedName }
                : { dependent: selectedName, guardian: selfName }
        }

        function upLinkSubmit() {
            var feedback = document.getElementById('upLinkFeedback')
            var rel = document.getElementById('upLinkRelationship')

            if (!upLinkState.selected || !upState.user) {
                upFeedback(feedback, 'error', 'Choose an account to link.')
                return
            }
            if (!rel || !rel.value) {
                upFeedback(feedback, 'error', 'Choose the relationship first.')
                return
            }

            upFeedback(feedback, '', '')
            var names = upLinkNames()
            var message = document.getElementById('upLinkConfirmMessage')
            if (message) {
                message.textContent = 'Are you sure you want to link ' + names.dependent + ' to ' + names.guardian +
                    ' with relationship ' + upLinkRelationshipLabel() + '?'
            }
            var modal = document.getElementById('upLinkConfirmModal')
            if (modal) modal.classList.remove('hidden')
        }

        function upLinkConfirmClose() {
            var modal = document.getElementById('upLinkConfirmModal')
            if (modal) modal.classList.add('hidden')
        }

        function upLinkConfirmOk() {
            var feedback = document.getElementById('upLinkFeedback')
            var rel = document.getElementById('upLinkRelationship')
            var selfId = upState.user ? upState.user.user_id : null
            if (!upLinkState.selected || !selfId || !rel || !rel.value) {
                upLinkConfirmClose()
                return
            }

            var dependentId = upLinkState.mode === 'guardian' ? selfId : upLinkState.selected.user_id
            var parentId = upLinkState.mode === 'guardian' ? upLinkState.selected.user_id : selfId
            var okBtn = document.getElementById('upLinkConfirmOkBtn')

            upLinkConfirmClose()
            if (okBtn) okBtn.disabled = true

            upRequest('/patients/' + encodeURIComponent(dependentId) + '/link-parent', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ parent_user_id: parentId, relationship: rel.value })
            }).then(function (res) {
                if (okBtn) okBtn.disabled = false
                if (!res.ok) {
                    upFeedback(feedback, 'error', upApiMessage(res, 'Could not link this account.'))
                    return
                }

                // The tab this profile shows depends on is_dependent, so the
                // local copy has to move with the link before reloading it.
                if (upState.user) {
                    upState.user.is_dependent = upLinkState.mode === 'guardian'
                    upState.user.parent_user_id = upLinkState.mode === 'guardian' ? parentId : null
                }
                upCloseLinkAccountModal()
                upReloadCurrentTab()
            }).catch(function () {
                if (okBtn) okBtn.disabled = false
                upFeedback(feedback, 'error', 'Network error. Please try again.')
            })
        }

        // Unlinking is destructive for the guardian's access, so it goes through
        // a confirmation too. The row context names the two accounts.
        function upConfirmUnlinkAccount(dependentId, ctx) {
            if (!dependentId) return

            var self = upState.user
            var selfName = upLinkNameOf(self)
            var rowName = ctx && ctx.patientName ? String(ctx.patientName) : ''
            var dependentName = self && self.is_dependent ? selfName : (rowName || 'this account')
            var guardianName = self && self.is_dependent ? (rowName || 'the guardian') : selfName

            upLinkState.unlink = { id: String(dependentId) }
            var message = document.getElementById('upUnlinkMessage')
            if (message) {
                message.textContent = 'Are you sure you want to unlink ' + dependentName + ' from ' + guardianName + '?'
            }
            var modal = document.getElementById('upUnlinkModal')
            if (modal) modal.classList.remove('hidden')
        }

        function upUnlinkClose() {
            var modal = document.getElementById('upUnlinkModal')
            if (modal) modal.classList.add('hidden')
        }

        function upUnlinkConfirmOk() {
            var pending = upLinkState.unlink
            if (!pending || !pending.id) {
                upUnlinkClose()
                return
            }

            var id = pending.id
            var okBtn = document.getElementById('upUnlinkOkBtn')

            upUnlinkClose()
            if (okBtn) okBtn.disabled = true

            upRequest('/patients/' + encodeURIComponent(id) + '/link-parent', { method: 'DELETE' }).then(function (res) {
                if (okBtn) okBtn.disabled = false
                if (!res.ok) {
                    upTableFeedback(upApiMessage(res, 'Could not unlink this account.'))
                    return
                }

                if (upState.user && String(upState.user.user_id) === id) {
                    upState.user.is_dependent = false
                    upState.user.parent_user_id = null
                }
                upLinkState.unlink = null
                upReloadCurrentTab()
            }).catch(function () {
                if (okBtn) okBtn.disabled = false
                upTableFeedback('Network error. Please try again.')
            })
        }

        // Re-fetch the visible tab after a write so the table reflects the change.
        function upReloadCurrentTab() {
            upClearTabCache(upState.role)
            upLoadStats()
            var tab = upFindTab(UP_ROLE_META[upState.role], upState.tab)
            if (tab) upLoadTab(tab)
        }

        // =====================================================================
        // GENERATE RECORDS - direct port of the patient_records report modal
        // The preview endpoint answers with HTML, so this is the one call that
        // cannot go through window.apiFetch (it would parse the body as JSON).
        // =====================================================================
        var upExportModal = document.getElementById('upExportModal')
        var upExportCard = document.getElementById('upExportCard')
        var upExportFormWrap = document.getElementById('upExportFormWrap')
        var upExportTitle = document.getElementById('upExportTitle')
        var upExportSubtitle = document.getElementById('upExportSubtitle')
        var upExportSubject = document.getElementById('upExportSubject')
        var upExportType = document.getElementById('upExportType')
        var upExportDate = document.getElementById('upExportDate')
        var upExportStartDate = document.getElementById('upExportStartDate')
        var upExportEndDate = document.getElementById('upExportEndDate')
        var upExportSingleWrap = document.getElementById('upExportSingleWrap')
        var upExportRangeWrap = document.getElementById('upExportRangeWrap')
        var upExportFeedback = document.getElementById('upExportFeedback')
        var upExportPreviewWrap = document.getElementById('upExportPreviewWrap')
        var upExportPreviewFrame = document.getElementById('upExportPreviewFrame')
        var upExportInitialActions = document.getElementById('upExportInitialActions')
        var upExportPreviewActions = document.getElementById('upExportPreviewActions')
        var upExportCloseBtn = document.getElementById('upExportCloseBtn')
        var upExportCancelBtn = document.getElementById('upExportCancelBtn')
        var upExportSubmitBtn = document.getElementById('upExportSubmitBtn')
        var upExportResetBtn = document.getElementById('upExportResetBtn')
        var upExportPreviewCloseBtn = document.getElementById('upExportPreviewCloseBtn')
        var upExportPrintBtn = document.getElementById('upExportPrintBtn')
        var upExportPreviewLoaded = false

        function upExportSyncInputs() {
            var isRange = upExportType && upExportType.value === 'range'
            if (upExportSingleWrap) upExportSingleWrap.classList.toggle('hidden', isRange)
            if (upExportRangeWrap) upExportRangeWrap.classList.toggle('hidden', !isRange)
            upFeedback(upExportFeedback, '', '')
        }

        function upExportSetMode(mode) {
            var previewMode = mode === 'preview'
            if (upExportCard) {
                upExportCard.classList.toggle('max-w-lg', !previewMode)
                upExportCard.classList.toggle('max-w-7xl', previewMode)
            }
            // The form wrapper is hidden in preview mode - the frame replaces it.
            if (upExportFormWrap) upExportFormWrap.classList.toggle('hidden', previewMode)
            if (upExportPreviewWrap) upExportPreviewWrap.classList.toggle('hidden', !previewMode)
            if (upExportInitialActions) {
                upExportInitialActions.classList.toggle('hidden', previewMode)
                upExportInitialActions.classList.toggle('flex', !previewMode)
            }
            if (upExportPreviewActions) {
                upExportPreviewActions.classList.toggle('hidden', !previewMode)
                upExportPreviewActions.classList.toggle('flex', previewMode)
            }
            if (upExportTitle) upExportTitle.textContent = previewMode ? 'Patient medical record preview' : 'Generate patient medical record'
            if (upExportSubtitle) {
                upExportSubtitle.textContent = previewMode
                    ? 'Review the generated report here, then print it or save it as PDF when ready.'
                    : 'Choose a single date or a custom date range, then generate a report preview inside this window.'
            }
        }

        function upExportReset(clearDates) {
            upExportPreviewLoaded = false
            if (upExportPreviewFrame) upExportPreviewFrame.srcdoc = ''
            upExportSetMode('form')
            upFeedback(upExportFeedback, '', '')
            if (clearDates) {
                var today = upIsoToday()
                if (upExportType) upExportType.value = 'date'
                if (upExportDate) upExportDate.value = today
                if (upExportStartDate) upExportStartDate.value = today
                if (upExportEndDate) upExportEndDate.value = today
            }
            upExportSyncInputs()
        }

        function upExportOpen() {
            if (!upExportModal || !upState.user) return
            if (upExportSubject) upExportSubject.textContent = upName(upState.user, 'Patient #' + upState.user.user_id)
            upExportModal.classList.remove('hidden')
            upExportReset(false)
        }

        function upExportClose() {
            if (!upExportModal) return
            upExportModal.classList.add('hidden')
            upExportReset(false)
        }

        function upExportBuildQuery() {
            var user = upState.user
            if (!user) throw new Error('No patient selected.')
            var base = '?patient_id=' + encodeURIComponent(user.user_id)
            if (upExportType && upExportType.value === 'range') {
                var start = String(upExportStartDate ? upExportStartDate.value || '' : '').trim()
                var end = String(upExportEndDate ? upExportEndDate.value || '' : '').trim()
                if (!start || !end) throw new Error('Starting date and end date are required.')
                return base + '&start_date=' + encodeURIComponent(start) + '&end_date=' + encodeURIComponent(end)
            }
            var single = String(upExportDate ? upExportDate.value || '' : '').trim()
            if (!single) throw new Error('Date is required.')
            return base + '&start_date=' + encodeURIComponent(single) + '&end_date=' + encodeURIComponent(single)
        }

        function upExportGenerate() {
            try {
                var query = upExportBuildQuery()
                if (!upExportSubmitBtn) return

                upExportSubmitBtn.disabled = true
                upExportSubmitBtn.textContent = 'Preparing report...'
                upFeedback(upExportFeedback, 'info', 'Generating report preview...')

                // apiBaseUrl rather than a literal '/api/...': the app is served
                // from a sub-path here, so a root-relative URL would miss it.
                fetchWithAuth(apiBaseUrl + '/patients/report/print' + query + '&embed=1', {
                    headers: { 'Accept': 'text/html' }
                }).then(function (response) {
                    return response.text().then(function (html) {
                        return { ok: response.ok, status: response.status, html: html }
                    })
                }).then(function (result) {
                    if (!result.ok) {
                        if (result.status === 403) throw new Error('You are not allowed to generate this report.')
                        if (result.status === 401) throw new Error('Authentication required. Please log in again.')
                        if (result.status === 422) {
                            try {
                                var errData = JSON.parse(result.html)
                                throw new Error(errData && errData.message ? errData.message : 'Validation error.')
                            } catch (e) {
                                throw new Error('Validation error.')
                            }
                        }
                        var snippet = (result.html || '').substring(0, 120)
                        throw new Error('Server error (HTTP ' + result.status + ': ' + snippet + ')')
                    }
                    if (!upExportPreviewFrame) throw new Error('Report preview is unavailable.')
                    upExportPreviewLoaded = false
                    upExportPreviewFrame.srcdoc = result.html
                    upExportSetMode('preview')
                    upFeedback(upExportFeedback, '', '')
                }).catch(function (error) {
                    upFeedback(upExportFeedback, 'error', error && error.message ? error.message : 'Failed to generate patient medical record.')
                }).finally(function () {
                    if (upExportSubmitBtn) {
                        upExportSubmitBtn.disabled = false
                        upExportSubmitBtn.textContent = 'Generate Report'
                    }
                })
            } catch (error) {
                upFeedback(upExportFeedback, 'error', error && error.message ? error.message : 'Please review the report dates.')
                if (upExportSubmitBtn) {
                    upExportSubmitBtn.disabled = false
                    upExportSubmitBtn.textContent = 'Generate Report'
                }
            }
        }

        function upExportPrint() {
            if (!upExportPreviewFrame || !upExportPreviewFrame.contentWindow || !upExportPreviewLoaded) return

            var originalTitle = document.title
            document.title = 'OPOL MHO - Patient Medical Record'
            upExportPreviewFrame.contentWindow.focus()
            upExportPreviewFrame.contentWindow.print()
            setTimeout(function () { document.title = originalTitle }, 100)
        }

        // =====================================================================
        // CREATE REFERRAL (patient profile)
        // =====================================================================
        var upReferralModal = document.getElementById('upReferralModal')
        var upReferralClose = document.getElementById('upReferralClose')
        var upReferralCancel = document.getElementById('upReferralCancel')
        var upReferralSave = document.getElementById('upReferralSave')
        var upReferralPatient = document.getElementById('upReferralPatient')
        var upReferralAppointment = document.getElementById('upReferralAppointment')
        var upReferralAppointmentHint = document.getElementById('upReferralAppointmentHint')
        var upReferralHospital = document.getElementById('upReferralHospital')
        var upReferralDepartment = document.getElementById('upReferralDepartment')
        var upReferralUrgency = document.getElementById('upReferralUrgency')
        var upReferralReason = document.getElementById('upReferralReason')
        var upReferralFeedback = document.getElementById('upReferralFeedback')
        var upReferralSubmitting = false

        function upReferralSetFeedback(message, tone) {
            if (!upReferralFeedback) return
            if (!message) {
                upReferralFeedback.className = 'hidden rounded-lg border px-3 py-2 text-[0.75rem]'
                upReferralFeedback.textContent = ''
                return
            }
            upReferralFeedback.className = 'rounded-lg border px-3 py-2 text-[0.75rem] ' +
                (tone === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-green-200 bg-green-50 text-green-700')
            upReferralFeedback.textContent = message
        }

        function upReferralSetSubmitting(flag) {
            upReferralSubmitting = !!flag
            if (upReferralSave) {
                upReferralSave.disabled = upReferralSubmitting
                upReferralSave.textContent = upReferralSubmitting ? 'Creating\u2026' : 'Create Referral'
            }
            if (upReferralCancel) upReferralCancel.disabled = upReferralSubmitting
        }

        // The patient is the profile being viewed; the consultation list is that
        // patient's own appointments, newest first. A consultation is optional -
        // a patient may be referred before they have ever been seen.
        function upLoadReferralConsultations(patientId) {
            if (!upReferralAppointment) return
            var withoutOption = '<option value="">No consultation - refer without one</option>'
            upReferralAppointment.innerHTML = withoutOption
            if (!patientId) {
                if (upReferralAppointmentHint) upReferralAppointmentHint.textContent = 'The referral will be filed without a consultation.'
                return
            }
            upCollect('/appointments?per_page=100&patient_id=' + encodeURIComponent(patientId) + '&order=latest').then(function (res) {
                var rows = res.rows || []
                if (!rows.length) {
                    upReferralAppointment.innerHTML = withoutOption
                    if (upReferralAppointmentHint) upReferralAppointmentHint.textContent = 'This patient has no consultations on file; the referral will be filed without one.'
                    return
                }
                var html = '<option value="">No consultation - refer without one</option>'
                rows.forEach(function (a) {
                    var label = upDateTime(a.appointment_datetime) +
                        (a.appointment_type ? ' - ' + upTitle(String(a.appointment_type).replace(/_/g, ' ')) : '') +
                        (a.status ? ' (' + upTitle(String(a.status).replace(/_/g, ' ')) + ')' : '')
                    html += '<option value="' + upEscape(a.appointment_id) + '">' + upEscape(label) + '</option>'
                })
                upReferralAppointment.innerHTML = html
                if (upReferralAppointmentHint) upReferralAppointmentHint.textContent = 'Optional - attach the referral to a consultation, or leave it blank to refer without one.'
            })
        }

        function upOpenReferralCreateModal() {
            if (!upReferralModal) return
            var user = upState.user || {}
            if (upReferralPatient) upReferralPatient.textContent = upName(user, 'Patient')
            if (upReferralHospital) upReferralHospital.value = ''
            if (upReferralDepartment) upReferralDepartment.value = ''
            if (upReferralUrgency) upReferralUrgency.value = 'routine'
            if (upReferralReason) upReferralReason.value = ''
            upReferralSetFeedback('')
            upReferralSetSubmitting(false)
            upReferralModal.classList.remove('hidden')
            upLoadReferralConsultations(user.user_id)
            if (upReferralHospital) upReferralHospital.focus()
        }

        function upCloseReferralCreateModal() {
            if (!upReferralModal) return
            upReferralModal.classList.add('hidden')
            upReferralSetSubmitting(false)
        }

        function upSubmitReferral() {
            if (upReferralSubmitting) return
            var appointmentId = upReferralAppointment ? upReferralAppointment.value : ''
            var hospital = upReferralHospital ? upReferralHospital.value.trim() : ''
            var department = upReferralDepartment ? upReferralDepartment.value.trim() : ''
            var urgency = upReferralUrgency ? upReferralUrgency.value : 'routine'
            var reason = upReferralReason ? upReferralReason.value.trim() : ''
            var patientId = (upState.user && upState.user.user_id) ? String(upState.user.user_id) : ''

            if (!patientId) {
                upReferralSetFeedback('Select the patient this referral is for.', 'error')
                return
            }
            if (!hospital || !department || !reason) {
                upReferralSetFeedback('Destination hospital, destination department and reason are all required.', 'error')
                return
            }

            upReferralSetFeedback('')
            upReferralSetSubmitting(true)

            upRequest('/referrals', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    patient_id: patientId,
                    appointment_id: appointmentId ? appointmentId : null,
                    destination_hospital: hospital,
                    destination_department: department,
                    urgency_level: urgency,
                    transfer_reason: reason
                })
            }).then(function (res) {
                upReferralSetSubmitting(false)
                if (!res.ok) {
                    var errs = res.data && res.data.errors ? res.data.errors : null
                    var firstErr = errs ? errs[Object.keys(errs)[0]] : null
                    var msg = (firstErr && firstErr[0]) || (res.data && res.data.message)
                    upReferralSetFeedback(msg || 'Failed to create the referral.', 'error')
                    return
                }

                var referral = res.data || {}
                var user = upState.user || {}
                var dest = [referral.destination_hospital, referral.destination_department].filter(Boolean).join(' - ')
                upCloseReferralCreateModal()
                // Confirmation first: the receipt opens only if the user asks for it.
                upOpenConfirm({
                    title: 'Referral created',
                    subtitle: upName(user, ''),
                    message: (referral.referral_id ? 'Referral #' + referral.referral_id : 'The referral') +
                        ' for ' + upName(user, 'the patient') + (dest ? ' to ' + dest : '') +
                        ' has been filed. You can now view and print the referral slip.',
                    okLabel: 'See Referral / Print',
                    tone: 'primary',
                    onConfirm: function () {
                        if (referral.referral_id) {
                            upOpenDocPreview('Referral Receipt', '{{ url('/print/referrals') }}/' + encodeURIComponent(referral.referral_id))
                        }
                    }
                })
                upReloadActiveTab()
            }).catch(function () {
                upReferralSetSubmitting(false)
                upReferralSetFeedback('Network error creating the referral.', 'error')
            })
        }

        // Refresh the tab the referral was filed from so the new row shows up.
        function upReloadActiveTab() {
            var tab = upFindTab(UP_ROLE_META[upState.role], upState.tab)
            if (!tab || !tab.load || !upState.user) return
            delete upTabCache[upTabScopeKey(tab)]
            upLoadTab(tab)
        }

        if (upReferralSave) upReferralSave.addEventListener('click', upSubmitReferral)
        if (upReferralCancel) upReferralCancel.addEventListener('click', upCloseReferralCreateModal)
        if (upReferralClose) upReferralClose.addEventListener('click', upCloseReferralCreateModal)
        if (upReferralModal) {
            upReferralModal.addEventListener('click', function (event) {
                if (event.target === upReferralModal) upCloseReferralCreateModal()
            })
        }

        // =====================================================================
        // EVENT WIRING
        // =====================================================================
        Array.prototype.forEach.call(page.querySelectorAll('[data-up-role]'), function (pill) {
            pill.addEventListener('click', function () {
                // Browsing by role is a different view from an audit-only entry,
                // so it drops that restriction instead of inheriting it.
                upState.activityOnly = false
                upSetRole(pill.getAttribute('data-up-role'))
            })
        })

        if (tabBar) {
            tabBar.addEventListener('click', function (event) {
                var btn = event.target && event.target.closest ? event.target.closest('[data-up-tab]') : null
                if (btn) upSetTab(btn.getAttribute('data-up-tab'))
            })
        }

        // Table region: pager, filters, clear and the per-row / header actions.
        function upRerenderActiveTable() {
            var tab = upFindTab(UP_ROLE_META[upState.role], upState.tab)
            if (tab && rolePanels) rolePanels.innerHTML = upTabPanel(tab, false)
        }

        function upActiveTableState(el) {
            var table = el && el.closest ? el.closest('[data-up-table]') : null
            if (!table) return null
            return upTableState[table.getAttribute('data-up-table')] || null
        }

        // Row overflow menu (the 3-dot "more actions" trigger). Only one panel
        // is open at a time; clicking anywhere outside the menu closes it.
        function upCloseRowMenus() {
            if (!rolePanels) return
            var panels = rolePanels.querySelectorAll('[data-up-menu-panel]')
            for (var i = 0; i < panels.length; i++) panels[i].classList.add('hidden')
            var toggles = rolePanels.querySelectorAll('[data-up-menu-toggle]')
            for (var j = 0; j < toggles.length; j++) toggles[j].setAttribute('aria-expanded', 'false')
        }

        if (rolePanels) {
            rolePanels.addEventListener('click', function (event) {
                var target = event.target && event.target.closest ? event.target : null
                if (!target) return

                var menuToggle = target.closest('[data-up-menu-toggle]')
                if (menuToggle) {
                    var menu = menuToggle.closest('[data-up-menu]')
                    var panel = menu ? menu.querySelector('[data-up-menu-panel]') : null
                    var wasOpen = panel ? !panel.classList.contains('hidden') : false
                    upCloseRowMenus()
                    if (panel && !wasOpen) {
                        panel.classList.remove('hidden')
                        menuToggle.setAttribute('aria-expanded', 'true')
                    }
                    return
                }
                if (!target.closest('[data-up-menu]')) upCloseRowMenus()

                var linkBtn = target.closest('[data-up-link]')
                if (linkBtn) {
                    var link = {}
                    try { link = JSON.parse(linkBtn.getAttribute('data-up-link') || '{}') || {} } catch (e) { link = {} }
                    upOpenLinkedProfile(link.role, link.user, link.userId)
                    return
                }

                var actionBtn = target.closest('[data-up-action]')
                if (actionBtn) {
                    var action = actionBtn.getAttribute('data-up-action')
                    var payload = actionBtn.getAttribute('data-up-action-payload') || ''
                    var ctx = {}
                    var raw = actionBtn.getAttribute('data-up-row')
                    if (raw) { try { ctx = JSON.parse(raw) || {} } catch (e) { ctx = {} } }
                    upCloseRowMenus()

                    if (action === 'Add entry') upOpenMbModal(null)
                    else if (action === 'Edit') upOpenMbModal(ctx.record || null)
                    else if (action === 'Add Vitals') {
                        upOpenVitalsModal(ctx.patientId || (upState.user ? upState.user.user_id : null), ctx.patientName || '')
                    }
                    else if (action === 'See details') upOpenTxnDetails(ctx.transactionId)
                    else if (action === 'Print receipt') upPrintTxnReceipt(ctx.transactionId)
                    else if (action === 'Override') upOpenTxnOverride(ctx.transactionId)
                    else if (action === 'Inventory details') upOpenInvTxDetails(ctx)
                    else if (action === 'Override inventory') upOpenInvTxOverride(ctx)
                    else if (action === 'Details') upOpenVisitDetails(ctx.visit || null)
                    else if (action === 'See lab details') upOpenLabDetails(ctx.lab || null)
                    else if (action === 'Override status') upOpenLabOverride(ctx.requestId, ctx.lab || null)
                    else if (action === 'Prescription Receipt') {
                        if (payload) upOpenDocPreview('Prescription Receipt', '{{ url('/print/prescriptions') }}/' + encodeURIComponent(payload))
                    }
                    else if (action === 'See result') {
                        if (ctx.requestId) upOpenDocPreview('Laboratory Result', '{{ url('/print/lab-results') }}/' + encodeURIComponent(ctx.requestId) + '?embed=1')
                    }
                    else if (action === 'See Referral') {
                        if (ctx.referralId) upOpenDocPreview('Referral Receipt', '{{ url('/print/referrals') }}/' + encodeURIComponent(ctx.referralId))
                    }
                    else if (action === 'Create Referral') upOpenReferralCreateModal()
                    else if (action === 'Link account') upOpenLinkAccountModal()
                    else if (action === 'Unlink account') upConfirmUnlinkAccount(payload, ctx)
                    else if (action === 'Generate Consultation Summary') {
                        if (ctx.transactionId) upOpenDocPreview('Consultation Summary', '{{ url('/print/consultations') }}/' + encodeURIComponent(ctx.transactionId))
                    }
                    return
                }

                var clearBtn = target.closest('[data-up-filter-clear]')
                if (clearBtn) {
                    var clearState = upActiveTableState(clearBtn)
                    if (!clearState) return
                    clearState.from = ''
                    clearState.to = ''
                    clearState.filter = ''
                    clearState.page = 1
                    upRerenderActiveTable()
                    return
                }

                var pageBtn = target.closest('[data-up-page]')
                if (pageBtn) {
                    var state = upActiveTableState(pageBtn)
                    if (!state) return
                    var tab = upFindTab(UP_ROLE_META[upState.role], upState.tab)
                    if (!tab) return
                    var rows = upFilterRows(tab, state)
                    var totalPages = Math.max(1, Math.ceil(rows.length / UP_ROWS_PER_PAGE))
                    var next = state.page
                    var step = pageBtn.getAttribute('data-up-page')
                    if (step === 'prev') next = state.page - 1
                    else if (step === 'next') next = state.page + 1
                    else if (step === 'prev-window') next = state.page - UP_PAGE_WINDOW
                    else if (step === 'next-window') next = state.page + UP_PAGE_WINDOW
                    else next = parseInt(step, 10)
                    if (isNaN(next)) return
                    state.page = Math.min(Math.max(1, next), totalPages)
                    upRerenderActiveTable()
                }
            })

            rolePanels.addEventListener('change', function (event) {
                var target = event.target
                if (!target || !target.getAttribute) return
                var key = target.getAttribute('data-up-filter')
                if (!key) return
                var state = upActiveTableState(target)
                if (!state) return
                state[key] = target.value
                state.page = 1
                upRerenderActiveTable()
            })
        }

        // A row menu closes when the click lands outside of it.
        document.addEventListener('click', function (event) {
            var el = event.target
            if (el && el.closest && el.closest('[data-up-menu]')) return
            upCloseRowMenus()
        })

        if (editButton) editButton.addEventListener('click', function () { upSetEditing(!upState.editing) })

        var editCancelButton = document.getElementById('userProfileEditCancelBtn')
        if (editCancelButton) {
            editCancelButton.addEventListener('click', function () {
                upSetEditing(false)
                upRenderFields()
            })
        }

        var editSaveButton = document.getElementById('userProfileEditSaveBtn')
        if (editSaveButton) {
            // Saving rewrites the record, so it asks first.
            editSaveButton.addEventListener('click', function () {
                if (!upState.user) return
                upOpenConfirm({
                    title: 'Save these changes?',
                    subtitle: upName(upState.user),
                    message: 'The profile details are updated immediately.',
                    okLabel: 'Save changes',
                    tone: 'primary',
                    onConfirm: upSaveEdit
                })
            })
        }

        Array.prototype.forEach.call(page.querySelectorAll('[data-up-toggle]'), function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-up-toggle'))
                if (!input) return
                var showing = input.type === 'text'
                input.type = showing ? 'password' : 'text'
                btn.textContent = showing ? 'Show' : 'Hide'
            })
        })

        // Both writes are irreversible, so they raise the confirm dialog
        // (the password one holds its button for 3 s to stop misclicks).
        var passwordSubmitBtn = document.getElementById('upPasswordSubmit')
        if (passwordSubmitBtn) passwordSubmitBtn.addEventListener('click', function () { upRequestPasswordChange() })

        var activatePortalBtn = document.getElementById('upActivatePortalBtn')
        if (activatePortalBtn) activatePortalBtn.addEventListener('click', function () { upRequestActivatePortal() })

        var confirmModal = document.getElementById('upConfirmModal')
        var confirmCancelBtn = document.getElementById('upConfirmCancelBtn')
        var confirmOkBtn = document.getElementById('upConfirmOkBtn')
        if (confirmCancelBtn) confirmCancelBtn.addEventListener('click', upCancelConfirm)
        if (confirmOkBtn) confirmOkBtn.addEventListener('click', upConfirmAccept)
        if (confirmModal) {
            confirmModal.addEventListener('click', function (event) {
                if (event.target === confirmModal) upCancelConfirm()
            })
        }

        // ── Manage schedule modal (doctor) ──
        upsPopulateTimes()
        upsSetupRoller('ups_sched_from_day', 'ups_sched_from_day_roller')
        upsSetupRoller('ups_sched_to_day', 'ups_sched_to_day_roller')
        // The physician's availability card: a day roller plus the two toggle
        // buttons, both routed through the caller-scoped toggle endpoint.
        upsSetupRoller('ups_toggle_day', 'ups_toggle_day_roller')
        var upsToggleUnavailable = document.getElementById('upsToggleUnavailable')
        var upsToggleAvailable = document.getElementById('upsToggleAvailable')
        if (upsToggleUnavailable) {
            upsToggleUnavailable.addEventListener('click', function () { upsSelfToggleAvailability(false) })
        }
        if (upsToggleAvailable) {
            upsToggleAvailable.addEventListener('click', function () { upsSelfToggleAvailability(true) })
        }

        var upsModal = document.getElementById('upsScheduleModal')
        var upsCloseBtn = document.getElementById('upsScheduleClose')
        var upsAddToggle = document.getElementById('upsScheduleAddToggle')
        var upsFormWrap = document.getElementById('upsScheduleFormWrap')
        var upsForm = document.getElementById('upsScheduleForm')
        var upsTimetableBtn = document.getElementById('upsScheduleTimeTableViewBtn')
        var upsTtRefreshBtn = document.getElementById('upsScheduleTtRefreshBtn')
        var upsScheduleRefreshBtn = document.getElementById('upsScheduleRefreshBtn')

        if (upsCloseBtn) upsCloseBtn.addEventListener('click', upsClose)
        if (upsScheduleRefreshBtn) upsScheduleRefreshBtn.addEventListener('click', upsRefreshSchedule)
        if (upsModal) {
            upsModal.addEventListener('click', function (event) {
                if (event.target === upsModal) upsClose()
            })
        }
        if (upsAddToggle && upsFormWrap) {
            upsAddToggle.addEventListener('click', function () {
                var hidden = upsFormWrap.classList.contains('hidden')
                if (hidden) {
                    // Opening the form fresh clears any slot left from Edit.
                    upsResetForm()
                    upsFormWrap.classList.remove('hidden')
                    upsAddToggle.textContent = '- Cancel'
                } else {
                    upsResetForm()
                    upsFormWrap.classList.add('hidden')
                    upsAddToggle.textContent = '+ Add Schedule'
                }
            })
        }
        if (upsForm) {
            upsForm.addEventListener('submit', function (event) {
                event.preventDefault()
                upsSubmit()
            })
        }
        if (upsTimetableBtn) {
            upsTimetableBtn.addEventListener('click', function () { upsSetTimetable(!upsTimetableVisible) })
        }
        if (upsTtRefreshBtn) {
            upsTtRefreshBtn.addEventListener('click', upsRefreshSchedule)
        }

        // The schedule tab is re-rendered on every load, so the opener is
        // delegated from the panel container instead of bound per render.
        if (rolePanels) {
            rolePanels.addEventListener('click', function (event) {
                if (!event.target || !event.target.closest) return
                var refreshBtn = event.target.closest('[data-ups-refresh]')
                if (refreshBtn) { upRefreshScheduleTab(); return }
                var btn = event.target.closest('[data-ups-open]')
                if (btn) upsOpen()
            })
        }

        var portalResendBtn = document.getElementById('upPortalResendBtn')
        if (portalResendBtn) portalResendBtn.addEventListener('click', function () { upOpenResendModal() })

        // Same modal, opened from the staff-only card next to Force Password.
        var staffResendBtn = document.getElementById('upStaffResendBtn')
        if (staffResendBtn) staffResendBtn.addEventListener('click', function () { upOpenResendModal() })

        var resendModal = document.getElementById('upResendModal')
        var resendCancelBtn = document.getElementById('upResendCancelBtn')
        var resendOkBtn = document.getElementById('upResendOkBtn')
        if (resendCancelBtn) resendCancelBtn.addEventListener('click', upCloseResendModal)
        if (resendOkBtn) resendOkBtn.addEventListener('click', function () { upConfirmResend() })
        if (resendModal) {
            resendModal.addEventListener('click', function (event) {
                if (event.target === resendModal) upCloseResendModal()
            })
        }

        var mbModal = document.getElementById('upMbModal')
        var mbCloseBtn = document.getElementById('upMbCloseBtn')
        var mbCancelBtn = document.getElementById('upMbCancelBtn')
        var mbSaveBtn = document.getElementById('upMbSaveBtn')
        if (mbCloseBtn) mbCloseBtn.addEventListener('click', upCloseMbModal)
        if (mbCancelBtn) mbCancelBtn.addEventListener('click', upCloseMbModal)
        if (mbSaveBtn) mbSaveBtn.addEventListener('click', function () { upSaveMb() })
        if (mbModal) {
            mbModal.addEventListener('click', function (event) {
                if (event.target === mbModal) upCloseMbModal()
            })
        }

        var vitalsModal = document.getElementById('upVitalsModal')
        var vitalsCloseBtn = document.getElementById('upVitalsCloseBtn')
        var vitalsCancelBtn = document.getElementById('upVitalsCancelBtn')
        var vitalsSaveBtn = document.getElementById('upVitalsSaveBtn')
        if (vitalsCloseBtn) vitalsCloseBtn.addEventListener('click', upCloseVitalsModal)
        if (vitalsCancelBtn) vitalsCancelBtn.addEventListener('click', upCloseVitalsModal)
        if (vitalsSaveBtn) vitalsSaveBtn.addEventListener('click', function () { upSaveVitals() })
        if (vitalsModal) {
            vitalsModal.addEventListener('click', function (event) {
                if (event.target === vitalsModal) upCloseVitalsModal()
            })
        }

        // Link-account modal: search or deep match on the left, review on the
        // right, then one confirmation before anything is written.
        var upLinkModal = document.getElementById('upLinkModal')
        var upLinkSearchInput = document.getElementById('upLinkSearch')
        var upLinkRelationshipSelect = document.getElementById('upLinkRelationship')
        var upLinkMatchBtn = document.getElementById('upLinkMatchBtn')
        var upLinkMatchClearBtn = document.getElementById('upLinkMatchClearBtn')
        if (document.getElementById('upLinkCloseBtn')) document.getElementById('upLinkCloseBtn').addEventListener('click', upCloseLinkAccountModal)
        if (document.getElementById('upLinkCancelBtn')) document.getElementById('upLinkCancelBtn').addEventListener('click', upCloseLinkAccountModal)
        if (document.getElementById('upLinkConfirmBtn')) document.getElementById('upLinkConfirmBtn').addEventListener('click', upLinkSubmit)
        if (upLinkRelationshipSelect) upLinkRelationshipSelect.addEventListener('change', upLinkUpdateConfirm)
        if (upLinkMatchBtn) upLinkMatchBtn.addEventListener('click', upMatchOpen)
        if (upLinkMatchClearBtn) {
            upLinkMatchClearBtn.addEventListener('click', function () {
                upLinkState.matchCriteria = {}
                upLinkSetMatchBar(null)
                if (upLinkSearchInput) upLinkSearchInput.value = ''
                upLinkFetch('')
            })
        }
        if (upLinkSearchInput) {
            var upLinkSearchTimer = null
            upLinkSearchInput.addEventListener('input', function () {
                if (upLinkMatchActive()) return
                if (upLinkSearchTimer) clearTimeout(upLinkSearchTimer)
                upLinkSearchTimer = setTimeout(function () {
                    upLinkFetch(upLinkSearchInput.value)
                }, 250)
            })
        }
        if (upLinkModal) {
            upLinkModal.addEventListener('click', function (event) {
                if (event.target === upLinkModal) upCloseLinkAccountModal()
            })
        }

        // Match-a-patient modal, opened from inside the link modal.
        var upMatchModal = document.getElementById('upMatchModal')
        if (document.getElementById('upMatchCloseBtn')) document.getElementById('upMatchCloseBtn').addEventListener('click', upMatchClose)
        if (document.getElementById('upMatchClearBtn')) document.getElementById('upMatchClearBtn').addEventListener('click', upMatchClear)
        if (document.getElementById('upMatchSearchBtn')) document.getElementById('upMatchSearchBtn').addEventListener('click', upMatchRun)
        if (upMatchModal) {
            upMatchModal.addEventListener('click', function (event) {
                if (event.target === upMatchModal) upMatchClose()
            })
        }

        // Link / unlink confirmations.
        var upLinkConfirmModal = document.getElementById('upLinkConfirmModal')
        if (document.getElementById('upLinkConfirmCloseBtn')) document.getElementById('upLinkConfirmCloseBtn').addEventListener('click', upLinkConfirmClose)
        if (document.getElementById('upLinkConfirmCancelBtn')) document.getElementById('upLinkConfirmCancelBtn').addEventListener('click', upLinkConfirmClose)
        if (document.getElementById('upLinkConfirmOkBtn')) document.getElementById('upLinkConfirmOkBtn').addEventListener('click', upLinkConfirmOk)
        if (upLinkConfirmModal) {
            upLinkConfirmModal.addEventListener('click', function (event) {
                if (event.target === upLinkConfirmModal) upLinkConfirmClose()
            })
        }
        var upUnlinkModalEl = document.getElementById('upUnlinkModal')
        if (document.getElementById('upUnlinkCloseBtn')) document.getElementById('upUnlinkCloseBtn').addEventListener('click', upUnlinkClose)
        if (document.getElementById('upUnlinkCancelBtn')) document.getElementById('upUnlinkCancelBtn').addEventListener('click', upUnlinkClose)
        if (document.getElementById('upUnlinkOkBtn')) document.getElementById('upUnlinkOkBtn').addEventListener('click', upUnlinkConfirmOk)
        if (upUnlinkModalEl) {
            upUnlinkModalEl.addEventListener('click', function (event) {
                if (event.target === upUnlinkModalEl) upUnlinkClose()
            })
        }

        // Export modal: default to today, then wire the whole report flow.
        var upExportDefaultDate = upIsoToday()
        if (upExportDate) upExportDate.value = upExportDefaultDate
        if (upExportStartDate) upExportStartDate.value = upExportDefaultDate
        if (upExportEndDate) upExportEndDate.value = upExportDefaultDate
        if (upExportPreviewFrame) {
            upExportPreviewFrame.addEventListener('load', function () { upExportPreviewLoaded = true })
        }
        if (upExportType) upExportType.addEventListener('change', upExportSyncInputs)
        if (exportButton) exportButton.addEventListener('click', function () { upExportOpen() })
        if (upExportCloseBtn) upExportCloseBtn.addEventListener('click', upExportClose)
        if (upExportCancelBtn) upExportCancelBtn.addEventListener('click', upExportClose)
        if (upExportSubmitBtn) upExportSubmitBtn.addEventListener('click', function () { upExportGenerate() })
        if (upExportResetBtn) upExportResetBtn.addEventListener('click', function () { upExportReset(true) })
        if (upExportPreviewCloseBtn) upExportPreviewCloseBtn.addEventListener('click', upExportClose)
        if (upExportPrintBtn) upExportPrintBtn.addEventListener('click', function () { upExportPrint() })
        if (upExportModal) {
            upExportModal.addEventListener('click', function (event) {
                if (event.target === upExportModal) upExportClose()
            })
        }

        // Local preview for the picked avatar (the file itself is uploaded on save).
        if (photoUpload) {
            photoUpload.addEventListener('change', function () {
                var file = photoUpload.files && photoUpload.files[0]
                if (!file || !photoPreview) return
                var reader = new FileReader()
                reader.onload = function (event) {
                    photoPreview.innerHTML = '<img src="' + upEscape(event.target.result) + '" alt="Profile photo" class="w-full h-full object-cover">'
                }
                reader.readAsDataURL(file)
            })
        }

        // Escape closes the topmost open modal, then the page itself.
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return
            var closers = [
                [confirmModal, upCancelConfirm],
                [upsModal, upsClose],
                [upExportModal, upExportClose],
                [resendModal, upCloseResendModal],
                [mbModal, upCloseMbModal],
                [vitalsModal, upCloseVitalsModal]
            ]
            for (var i = 0; i < closers.length; i++) {
                var modal = closers[i][0]
                if (modal && !modal.classList.contains('hidden')) {
                    closers[i][1]()
                    return
                }
            }
            if (!page.classList.contains('hidden')) upClosePage()
        })

        // =====================================================================
        // PAGE OPEN / CLOSE - the header dropdown and the record tables drive these
        // =====================================================================
        // Opened from the header the page is a fixed overlay that sits under the
        // dashboard header. Opened from a patient-records table it takes the
        // dashboard content's place, so the overlay positioning and the
        // test-only role switcher are dropped.
        function upHeaderHeight() {
            var header = document.querySelector('header')
            return header ? header.offsetHeight : 0
        }

        // The header is z-30 while this page is z-[70], so the header's
        // notification dropdown and the two fixed header modals painted behind
        // the profile. Lifting the header above the page keeps them reachable;
        // the notifications/messages modals are siblings of the header, not
        // children, so they are lifted as well.
        function upSetHeaderLayer(on) {
            var lifted = on ? String(UP_HEADER_Z) : ''
            var header = document.querySelector('header')
            if (header) header.style.zIndex = lifted
            var headerModals = ['headerNotificationsModal', 'headerMessagesModal']
            for (var i = 0; i < headerModals.length; i++) {
                var modal = document.getElementById(headerModals[i])
                if (modal) modal.style.zIndex = lifted
            }
        }

        // Because those overlays float above this page, a name clicked inside
        // one of them - a patient in the rescheduling panel, the person in an
        // open conversation, a notification's target - would open the profile
        // *behind* the overlay that asked for it. They are parked instead and
        // put back when the profile closes, so the desk returns to the panel it
        // started from instead of losing its place.
        var UP_HEADER_OVERLAYS = ['headerRescheduleModal', 'headerMessagesModal', 'headerNotificationsModal']
        var upParkedHeaderOverlays = []

        function upParkHeaderOverlays() {
            // Opening one profile from another keeps the first capture: those
            // overlays are already parked and stay parked until this page
            // itself closes.
            if (upParkedHeaderOverlays.length) return
            for (var i = 0; i < UP_HEADER_OVERLAYS.length; i++) {
                var overlay = document.getElementById(UP_HEADER_OVERLAYS[i])
                if (!overlay || overlay.classList.contains('hidden')) continue
                overlay.classList.add('hidden')
                overlay.classList.remove('flex')
                upParkedHeaderOverlays.push(UP_HEADER_OVERLAYS[i])
            }
        }

        function upRestoreHeaderOverlays() {
            var parked = upParkedHeaderOverlays
            upParkedHeaderOverlays = []
            for (var i = 0; i < parked.length; i++) {
                var overlay = document.getElementById(parked[i])
                if (!overlay) continue
                overlay.classList.remove('hidden')
                overlay.classList.add('flex')
            }
        }

        function upSetEmbedded(on) {
            upState.embedded = !!on
            // Inline styles, not classes: `fixed inset-0` comes from utility
            // classes whose order in the compiled stylesheet cannot be relied
            // on to lose against a `static` class.
            page.style.position = on ? 'static' : ''
            page.style.inset = on ? 'auto' : ''
            page.classList.toggle('flex-1', !!on)
            // Overlay mode sits below the dashboard header now, so it starts
            // under it instead of hiding its first rows behind the bar.
            page.style.top = on ? 'auto' : upHeaderHeight() + 'px'

            if (previewRoleWrap) {
                previewRoleWrap.classList.toggle('hidden', !!on)
                previewRoleWrap.classList.toggle('flex', !on)
            }
        }

        // Embedded mode borrows the dashboard's content slot; overlay mode hands
        // it back (it is covered by the page anyway).
        function upContentSlot(embedded) {
            var mainContent = document.getElementById('main-content')
            if (mainContent) mainContent.style.display = embedded ? 'none' : ''
        }

        // What "Close profile view" has to restore: the view on screen now.
        function upSnapshot() {
            if (page.classList.contains('hidden')) return null
            return { role: upState.role, tab: upState.tab, user: upState.user, embedded: upState.embedded, activityOnly: upState.activityOnly }
        }

        // `activityOnly` opens the account's audit trail and nothing else: the
        // log tables use it for rows that point at another account, so reading
        // someone's audit entry never doubles as opening their whole profile.
        function upShowProfile(embedded, role, user, activityOnly) {
            // Opening while a profile is already on screen stacks instead of
            // replacing, so closing steps back one level.
            var previous = upSnapshot()
            if (previous) upState.stack.push(previous)

            upState.activityOnly = !!activityOnly

            upSetEmbedded(embedded)
            upContentSlot(embedded)
            // Anything the header had open is parked first: it floats above this
            // page, so leaving it up would hide the profile it just asked for.
            upParkHeaderOverlays()
            upSetHeaderLayer(true)
            page.classList.remove('hidden')
            page.scrollTop = 0

            return upSetRole(role, user)
        }

        // The generic back button: step back to the view that was on screen
        // before this one, or leave the page when there is nothing to restore.
        function upBack() {
            upSetEditing(false)
            upCloseConfirm()
            upCloseDesignationModal()
            upCloseBarangayModal()
            upsClose()
            upCloseTxnDetails()
            upCloseTxnPreview()
            upCloseTxnOverride()
            upCloseVisitDetails()
            upCloseDocPreview()
            upCloseLabDetails()
            upCloseLabOverride()

            var previous = upState.stack.pop()
            if (!previous) {
                upClosePage()
                return Promise.resolve(null)
            }

            upSetEmbedded(previous.embedded)
            upContentSlot(previous.embedded)
            page.classList.remove('hidden')
            page.scrollTop = 0
            // The tab is restored before the render so upSetRole keeps it
            // instead of falling back to the profile tab.
            upState.tab = previous.tab || 'profile'
            upState.activityOnly = !!previous.activityOnly
            return upSetRole(previous.role, previous.user)
        }

        // `skipOverlayRestore` is for the SPA shell, which closes this page as
        // part of changing section: a parked header panel must not reappear on
        // top of the section that replaced it.
        function upClosePage(skipOverlayRestore) {
            upState.stack = []
            upSetEditing(false)
            upCloseConfirm()
            upCloseDesignationModal()
            upCloseBarangayModal()
            upsClose()
            upCloseTxnDetails()
            upCloseTxnPreview()
            upCloseTxnOverride()
            upCloseVisitDetails()
            upCloseDocPreview()
            upCloseLabDetails()
            upCloseLabOverride()
            page.classList.add('hidden')
            page.scrollTop = 0
            upContentSlot(false)
            upReleaseVerificationDoc()
            upSetHeaderLayer(false)
            upSetEmbedded(false)
            page.style.top = ''
            // Hand the desk back whatever it had open when this page was asked for.
            if (skipOverlayRestore) upParkedHeaderOverlays = []
            else upRestoreHeaderOverlays()
        }

        if (backButton) backButton.addEventListener('click', function () { upBack() })

        // `user` is optional: pass a staff object to open that exact account
        // (Staff Management's "View & Edit Info" action), or omit it to fall
        // back to the first account of that role.
        // Embedded, exactly like the patient profile the records tables open:
        // the page takes the dashboard content's place instead of overlaying it.
        window.openUserProfilePage = function (role, user) {
            return upShowProfile(true, role || 'doctor', user || null)
        }

        // The signed-in user's OWN profile, same embedded view. Drives the
        // "View full page" button in every Settings > Edit Profile card.
        // The record is re-read from /api/user so the page shows the account
        // that is signed in right now, and nothing privileged leaks: the
        // admin-only blocks (licensing/employment details, force password
        // change, staff credential resend) are gated on upSignedInRole(), not
        // on the role being displayed, so they stay hidden for staff.
        window.openOwnProfilePage = function () {
            // The dashboard URL canonicalises lab staff to `laboratory`, which
            // is not a profile role - normalise it back first.
            var signedIn = upSignedInRole()
            var role = signedIn === 'laboratory' ? 'laboratory_personnel' : signedIn

            var pending = (typeof window.apiFetch === 'function')
                ? window.apiFetch("{{ url('/api/user') }}", { method: 'GET' })
                    .then(function (response) { return response.ok ? response.json() : null })
                    .catch(function () { return null })
                : Promise.resolve(null)

            return pending.then(function (user) {
                return upShowProfile(true, (user && user.role) || role, user || null)
            })
        }

        // One delegated handler for every "View full page" button. Bound on
        // document so it survives the dashboard swapping #main-content.
        document.addEventListener('click', function (e) {
            var trigger = e.target && e.target.closest ? e.target.closest('[data-view-full-page]') : null
            if (!trigger) return
            e.preventDefault()
            window.openOwnProfilePage()
        })

        // Same thing, but for the data tables: a row usually carries only a
        // trimmed user object (an id and a name), so the full record is
        // re-fetched first and the embedded object is only a fallback.
        window.openLinkedUserProfile = function (role, user, userId, activityOnly) {
            var id = userId != null ? userId : (user && user.user_id != null ? user.user_id : null)
            return upOpenLinkedProfile(role || (user && user.role) || 'patient', user || null, id, activityOnly)
        }

        // Renders a clickable user name for the admin/data tables: pass the row's
        // user object, the role to open and the label to display. Returns '' when
        // there is no account to link to, so callers can fall back to plain text.
        //
        // Only the fields a fallback render needs are embedded: clicking
        // re-fetches the full record by id, so carrying the whole user would just
        // bloat every cell's markup and drag columns like `firstname_hash` into
        // the page source for no benefit.
        var UP_LINK_USER_FIELDS = ['user_id', 'firstname', 'middlename', 'lastname', 'role', 'email', 'designation']

        function upLinkUserPayload(user) {
            var trimmed = {}
            for (var i = 0; i < UP_LINK_USER_FIELDS.length; i++) {
                var key = UP_LINK_USER_FIELDS[i]
                if (user[key] !== undefined) trimmed[key] = user[key]
            }
            return trimmed
        }

        // ── Who is looking at this page ──
        // A name that belongs to the signed-in user is never rendered as a link
        // back to their own profile. The uuid is written by the login page, so
        // it is known synchronously; the numeric id is filled in once from
        // /api/user for the rows that only carry `user_id`.
        var upViewerUuid = null
        var upViewerUserId = null
        try { upViewerUuid = window.localStorage ? window.localStorage.getItem('current_user_uuid') : null } catch (err) { upViewerUuid = null }

        window.mhoIsSignedInUser = function (user) {
            if (!user) return false
            if (upViewerUuid && user.uuid && String(user.uuid) === String(upViewerUuid)) return true
            if (upViewerUserId != null && user.user_id != null && String(user.user_id) === String(upViewerUserId)) return true
            return false
        }

        if (typeof window.apiFetch === 'function') {
            window.apiFetch("{{ url('/api/user') }}", { method: 'GET' })
                .then(function (response) { return response.ok ? response.json() : null })
                .then(function (user) {
                    if (!user) return
                    if (user.uuid) upViewerUuid = String(user.uuid)
                    if (user.user_id != null) upViewerUserId = String(user.user_id)
                })
                .catch(function () {})
        }

        // `activityOnly` opens the account's audit trail instead of its profile.
        // The log tables pass it for every row that names an account, so reading
        // an audit entry never doubles as opening somebody's full profile.
        window.userProfileLink = function (user, role, label, extraClass, activityOnly) {
            if (!user || user.user_id == null) return ''
            var text = String(label == null ? '' : label).trim()
            if (!text) text = 'View profile'
            // Your own name is plain text - there is nowhere to navigate to.
            if (window.mhoIsSignedInUser(user)) return upEscape(text)
            var payload = JSON.stringify({
                role: role || user.role || 'patient',
                userId: user.user_id,
                user: upLinkUserPayload(user),
                activityOnly: !!activityOnly
            })
            return '<button type="button" data-up-open-user="' + upEscape(payload) +
                '" class="text-left font-semibold text-green-700 hover:text-green-800 hover:underline' +
                (extraClass ? ' ' + extraClass : '') + '">' + upEscape(text) + '</button>'
        }

        // One delegated handler for every link rendered by userProfileLink().
        // Bound on document, in the capture phase, so it survives the dashboard
        // swapping sections and so a link inside a clickable row opens the
        // profile instead of the row's own click handler.
        document.addEventListener('click', function (e) {
            var trigger = e.target && e.target.closest ? e.target.closest('[data-up-open-user]') : null
            if (!trigger) return
            e.stopPropagation()
            // Kept, so a link rendered inside a <label> (the rescheduling panel's
            // patient rows) does not also toggle the control the label wraps.
            e.preventDefault()
            var payload = null
            try { payload = JSON.parse(trigger.getAttribute('data-up-open-user') || 'null') } catch (err) { payload = null }
            if (!payload || !payload.user) return
            // Never open your own profile from one of these links.
            if (window.mhoIsSignedInUser(payload.user)) return
            window.openLinkedUserProfile(payload.role, payload.user, payload.userId, payload.activityOnly)
        }, true)

        // Full profile page for ONE patient, shown in place of the dashboard
        // content. Drives the "View Details & History" action in the patient
        // record tables.
        window.openPatientProfilePage = function (userId) {
            var id = parseInt(userId, 10)
            if (!id) return Promise.resolve(null)
            return upShowProfile(true, 'patient', upFetchPatient(id))
        }

        // Called by the SPA shell in layouts/app.blade.php before a section
        // change: this page lives outside #main-content, so a content swap
        // would otherwise leave it on screen. Nothing is handed back here -
        // a parked header panel would land on top of the new section.
        window.closeUserProfilePage = function () { upClosePage(true) }

        upWireDesignationPicker()
        upWireBarangayPicker()
        upSetEditing(false)
    })();
</script>