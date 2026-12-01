@php
    // Same tokens as the other redesigned pages. Title, breadcrumb and
    // subtitle come from the shell, so no h1 here.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60 disabled:cursor-not-allowed';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none disabled:bg-slate-50 disabled:text-slate-400';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $hint       = 'mt-1 text-[0.72rem] text-slate-500';
    $showBtn    = 'absolute z-10 right-1.5 top-1/2 -translate-y-1/2 h-7 px-2 rounded-md text-[0.72rem] font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';

    $tabOff     = 'reception-settings-tab-btn px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold text-left whitespace-nowrap transition-colors border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';

    $tabs = [
        ['key' => 'profile',  'text' => 'Edit Profile',    'icon' => 'lucide-user'],
        ['key' => 'password', 'text' => 'Change Password', 'icon' => 'lucide-lock'],
    ];
@endphp

<div class="{{ $cardBase }} overflow-visible" id="receptionAccountRoot">
    <div class="p-4 sm:p-6">

        {{-- Feedback areas (kept for JS compatibility; messages surface as toasts) --}}
        <div id="receptionAccountNotice" class="hidden mb-3 rounded-xl border px-3.5 py-2.5 text-[0.78rem]"></div>
        <div id="receptionAccountError" class="hidden mb-3 rounded-xl border px-3.5 py-2.5 text-[0.78rem]"></div>

        <div class="flex flex-col md:flex-row gap-5">

            {{-- ── Side nav ── --}}
            <div class="flex md:flex-col gap-2 shrink-0" role="tablist" aria-label="Account settings" aria-orientation="vertical" id="receptionSettingsTabs">
                @foreach ($tabs as $t)
                    <button id="receptionSettingsTab{{ $t['key'] === 'profile' ? 'Profile' : 'Password' }}" type="button" role="tab"
                        aria-selected="{{ $t['key'] === 'profile' ? 'true' : 'false' }}"
                        tabindex="{{ $t['key'] === 'profile' ? '0' : '-1' }}"
                        aria-controls="receptionSettings{{ $t['key'] === 'profile' ? 'Profile' : 'Password' }}Panel"
                        data-tab="{{ $t['key'] }}"
                        class="{{ $tabOff }}">
                        <span class="inline-flex items-center gap-2">
                            <x-dynamic-component :component="$t['icon']" class="w-[16px] h-[16px]" />
                            {{ $t['text'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- ── Panels ── --}}
            <div class="flex-1 min-w-0">

                {{-- ═════ EDIT PROFILE ═════ --}}
                <div id="receptionSettingsProfilePanel" role="tabpanel" aria-labelledby="receptionSettingsTabProfile" class="max-w-2xl">
                    <div class="flex items-center justify-between gap-3 mb-2">
                        <div>
                            <h2 class="text-[0.95rem] font-semibold text-slate-900">Your profile</h2>
                            <p class="text-xs text-slate-500">Update your name, profile picture, and personal details.</p>
                        </div>
                        {{-- Opens this same account in the full profile page — read-only for staff. --}}
                        <button type="button" data-view-full-page class="{{ $pillBtn }} shrink-0">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                                <polyline points="15 3 21 3 21 9" />
                                <line x1="10" y1="14" x2="21" y2="3" />
                            </svg>
                            View full page
                        </button>
                    </div>

                    <form id="receptionSettingsProfileForm" class="mt-5 space-y-5" novalidate>
                        {{-- Profile picture --}}
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="relative w-20 h-20 shrink-0 rounded-full border border-slate-200 bg-brand-soft overflow-hidden flex items-center justify-center">
                                <img id="receptionSettingsProfilePreview" src="" alt="Your profile photo" class="hidden w-full h-full object-cover">
                                <div id="receptionSettingsProfilePlaceholder" class="w-full h-full flex items-center justify-center text-brand">
                                    <x-lucide-user class="w-8 h-8" />
                                </div>
                            </div>
                            <div class="min-w-0">
                                <button type="button" id="receptionSettingsProfileUploadBtn" class="{{ $pillBtn }}">
                                    <x-lucide-camera class="w-[15px] h-[15px]" />
                                    Choose photo
                                </button>
                                <input id="receptionSettingsProfileUploadInput" type="file" accept="image/png,image/jpeg,image/webp" class="hidden">
                                <p class="{{ $hint }}">JPG or PNG, up to 5 MB.</p>
                            </div>
                        </div>

                        {{-- Name fields --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="min-w-0">
                                <label for="reception_settings_lastname" class="{{ $label }}">Last name</label>
                                <input id="reception_settings_lastname" type="text" autocomplete="family-name" class="{{ $field }}">
                            </div>
                            <div class="min-w-0">
                                <label for="reception_settings_firstname" class="{{ $label }}">First name</label>
                                <input id="reception_settings_firstname" type="text" autocomplete="given-name" class="{{ $field }}">
                            </div>
                            <div class="min-w-0">
                                <label for="reception_settings_middlename" class="{{ $label }}">Middle name <span class="text-slate-400">(optional)</span></label>
                                <input id="reception_settings_middlename" type="text" autocomplete="additional-name" class="{{ $field }}" placeholder="N/A">
                            </div>
                        </div>

                        {{-- Sex + Birthdate + Contact --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="min-w-0">
                                <label class="{{ $label }}">Sex</label>
                                <div class="flex items-center gap-4 pt-1.5">
                                    <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                                        <input type="radio" name="receptionSettingsSex" value="Male" class="rounded-full text-green-600 focus:ring-green-500"> Male
                                    </label>
                                    <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                                        <input type="radio" name="receptionSettingsSex" value="Female" class="rounded-full text-green-600 focus:ring-green-500"> Female
                                    </label>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <label for="reception_settings_birthdate" class="{{ $label }}">Birthdate</label>
                                <input id="reception_settings_birthdate" type="date" class="{{ $field }}">
                            </div>
                            <div class="min-w-0">
                                <label for="reception_settings_contact" class="{{ $label }}">Contact number</label>
                                <input id="reception_settings_contact" type="text" autocomplete="tel" class="{{ $field }}" placeholder="09xx xxx xxxx">
                            </div>
                        </div>

                        <hr class="border-line">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <label for="reception_settings_prc" class="{{ $label }}">PRC License Number</label>
                                <input id="reception_settings_prc" type="text" class="{{ $field }}" placeholder="7-digit number" maxlength="7">
                            </div>
                            <div class="min-w-0">
                                <label for="reception_settings_phic" class="{{ $label }}">PHIC Number</label>
                                <input id="reception_settings_phic" type="text" class="{{ $field }}" placeholder="01-234567890-1" maxlength="14">
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="reception_settings_ptr" class="{{ $label }}">PTR Number</label>
                            <input id="reception_settings_ptr" type="text" class="{{ $field }}">
                        </div>

                        <hr class="border-line">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <label for="reception_settings_emergency_contact" class="{{ $label }}">Emergency contact (name)</label>
                                <input id="reception_settings_emergency_contact" type="text" class="{{ $field }}">
                            </div>
                            <div class="min-w-0">
                                <label for="reception_settings_emergency_contact_number" class="{{ $label }}">Emergency contact number</label>
                                <input id="reception_settings_emergency_contact_number" type="tel" inputmode="tel" class="{{ $field }}" placeholder="+63 917 555 0123" maxlength="18">
                            </div>
                        </div>

                        <div class="min-w-0">
                            <label for="reception_settings_address" class="{{ $label }}">Address</label>
                            <input id="reception_settings_address" type="text" autocomplete="street-address" class="{{ $field }}">
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                            <button type="submit" id="receptionSettingsProfileSave" class="{{ $btnPrimary }}">
                                <span id="receptionSettingsProfileSaveSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                Save profile
                            </button>
                        </div>
                    </form>
                </div>

                {{-- ═════ CHANGE PASSWORD ═════ --}}
                <div id="receptionSettingsPasswordPanel" role="tabpanel" aria-labelledby="receptionSettingsTabPassword" class="hidden max-w-xl">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Account password</h2>
                    <p class="text-xs text-slate-500">Verify your current password before setting a new one.</p>

                    <ol class="mt-5 flex items-center gap-3 text-[0.8rem]" aria-label="Steps">
                        <li id="receptionStep1" class="flex items-center gap-2 font-semibold"></li>
                        <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
                        <li id="receptionStep2" class="flex items-center gap-2 font-semibold"></li>
                    </ol>

                    {{-- Idle --}}
                    <div id="receptionSettingsAccountIdle" class="mt-5">
                        <button type="button" id="receptionSettings_account_start" class="{{ $pillBtn }}">
                            <x-lucide-key class="w-[15px] h-[15px]" />
                            Change password
                        </button>
                    </div>

                    {{-- Step 1: verify --}}
                    <div id="receptionSettingsAccountVerifyStep" class="hidden mt-5 space-y-4">
                        <div>
                            <label for="receptionSettings_current_password" class="{{ $label }}">Current password</label>
                            <div class="relative">
                                <input id="receptionSettings_current_password" type="password" autocomplete="current-password" class="{{ $field }} pr-16">
                                <button type="button" data-pw-toggle="receptionSettings_current_password" aria-pressed="false" aria-label="Show current password" class="{{ $showBtn }}">Show</button>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" id="receptionSettings_account_cancel" class="{{ $btnGhost }}">Cancel</button>
                            <button type="button" id="receptionSettings_account_verify" class="{{ $btnPrimary }}">
                                <span id="receptionSettingsAccountVerifySpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                <span id="receptionSettingsAccountVerifyLabel">Continue</span>
                            </button>
                        </div>
                    </div>

                    {{-- Step 2: new password --}}
                    <div id="receptionSettingsAccountChangeStep" class="hidden mt-5 space-y-4">
                        <div class="rounded-xl border border-green-200 bg-green-50 px-3.5 py-2.5 text-[0.78rem] text-green-800" id="receptionVerifiedNote">
                            Current password confirmed. Choose a new password.
                        </div>
                        <div>
                            <label for="receptionSettings_new_password" class="{{ $label }}">New password</label>
                            <div class="relative">
                                <input id="receptionSettings_new_password" type="password" autocomplete="new-password" class="{{ $field }} pr-16">
                                <button type="button" data-pw-toggle="receptionSettings_new_password" aria-pressed="false" aria-label="Show new password" class="{{ $showBtn }}">Show</button>
                            </div>
                            <x-password-checklist for="receptionSettings_new_password" />
                        </div>
                        <div>
                            <label for="receptionSettings_confirm_password" class="{{ $label }}">Confirm new password</label>
                            <div class="relative">
                                <input id="receptionSettings_confirm_password" type="password" autocomplete="new-password" class="{{ $field }} pr-16">
                                <button type="button" data-pw-toggle="receptionSettings_confirm_password" aria-pressed="false" aria-label="Show confirmation password" class="{{ $showBtn }}">Show</button>
                            </div>
                            <p id="receptionSettingsMatch" class="{{ $hint }}" aria-live="polite"></p>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" id="receptionSettings_account_back" class="{{ $btnGhost }}">Back</button>
                            <button type="button" id="receptionSettings_account_save" class="{{ $btnPrimary }}">
                                <span id="receptionSettingsAccountSaveSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                Save new password
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Confirm overlay (kept from the receptionist file; same IDs) --}}
<div id="receptionSettingsConfirmOverlay" class="hidden fixed inset-0 z-[70] bg-slate-900/40 backdrop-blur-[2px] items-center justify-center p-4">
    <div class="w-full max-w-sm {{ $cardBase }} shadow-[0_20px_60px_rgba(15,23,42,0.28)] p-5">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-amber-50 border border-amber-100 text-amber-700">
                <x-lucide-info class="w-[18px] h-[18px]" />
            </span>
            <div class="flex-1 min-w-0">
                <div class="text-[0.95rem] font-semibold text-slate-900">Confirm</div>
                <div id="receptionSettingsConfirmMessage" class="mt-0.5 text-[0.8rem] text-slate-600">Are you sure?</div>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
            <button type="button" id="receptionSettingsConfirmCancel" class="{{ $btnGhost }}">Cancel</button>
            <button type="button" id="receptionSettingsConfirmOk" class="{{ $btnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
            var currentUserId = null
            var pendingProfileFile = null

            // Same tab tokens the reference uses, keyed off the receptionist button classes.
            var TAB_ON  = 'reception-settings-tab-btn px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold text-left whitespace-nowrap transition-colors border border-green-500/40 bg-green-50 text-green-700 hover:bg-green-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40'
            var TAB_OFF = 'reception-settings-tab-btn px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold text-left whitespace-nowrap transition-colors border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40'
            var TABS = ['profile', 'password']

            var tabProfile = document.getElementById('receptionSettingsTabProfile')
            var tabPassword = document.getElementById('receptionSettingsTabPassword')
            var panelProfile = document.getElementById('receptionSettingsProfilePanel')
            var panelPassword = document.getElementById('receptionSettingsPasswordPanel')
            var tabsEl = document.getElementById('receptionSettingsTabs')

            var activeTab = 'profile'
            function setActiveSettingsTab(tab) {
                if (TABS.indexOf(tab) === -1) tab = 'profile'
                activeTab = tab
                TABS.forEach(function (k) {
                    var on = k === tab
                    var btn = k === 'profile' ? tabProfile : tabPassword
                    var panel = k === 'profile' ? panelProfile : panelPassword
                    if (btn) {
                        btn.className = on ? TAB_ON : TAB_OFF
                        btn.setAttribute('aria-selected', on ? 'true' : 'false')
                        btn.setAttribute('tabindex', on ? '0' : '-1')
                    }
                    if (panel) panel.classList.toggle('hidden', !on)
                })
            }

            if (tabsEl) {
                tabsEl.addEventListener('click', function (e) {
                    var b = e.target.closest ? e.target.closest('[data-tab]') : null
                    if (b) setActiveSettingsTab(b.getAttribute('data-tab'))
                })
                tabsEl.addEventListener('keydown', function (e) {
                    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return
                    var forward = (e.key === 'ArrowRight' || e.key === 'ArrowDown')
                    var next = TABS[(TABS.indexOf(activeTab) + (forward ? 1 : TABS.length - 1)) % TABS.length]
                    setActiveSettingsTab(next)
                    var bt = next === 'profile' ? tabProfile : tabPassword
                    if (bt) bt.focus()
                    e.preventDefault()
                })
            }
            setActiveSettingsTab('profile')

            // ── Feedback area helpers ──
            var accountNotice = document.getElementById('receptionAccountNotice')
            var accountError = document.getElementById('receptionAccountError')

            function showAccountError(message) {
                if (message && typeof showToast === 'function') showToast(message, 'error')
                if (!accountError) return
                if (message) {
                    accountError.textContent = message
                    accountError.className = 'mb-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-[0.78rem] text-red-700'
                } else {
                    accountError.textContent = ''
                    accountError.className = 'hidden mb-3 rounded-xl border px-3.5 py-2.5 text-[0.78rem]'
                }
            }

            function showAccountNotice(message) {
                if (!accountNotice) return
                if (message) {
                    accountNotice.textContent = message
                    accountNotice.className = 'mb-3 rounded-xl border border-green-200 bg-green-50 px-3.5 py-2.5 text-[0.78rem] text-green-800'
                } else {
                    accountNotice.textContent = ''
                    accountNotice.className = 'hidden mb-3 rounded-xl border px-3.5 py-2.5 text-[0.78rem]'
                }
            }

            // ── Confirm overlay ──
            var confirmOverlay = document.getElementById('receptionSettingsConfirmOverlay')
            var confirmMessage = document.getElementById('receptionSettingsConfirmMessage')
            var confirmOk = document.getElementById('receptionSettingsConfirmOk')
            var confirmCancel = document.getElementById('receptionSettingsConfirmCancel')
            var confirmResolver = null
            var confirmCountdownTimer = null
            var confirmOkOriginalText = null

            function stopConfirmCountdown() {
                if (confirmCountdownTimer) {
                    clearInterval(confirmCountdownTimer)
                    confirmCountdownTimer = null
                }
                if (confirmOk) {
                    confirmOk.disabled = false
                    confirmOk.classList.remove('opacity-60', 'cursor-not-allowed')
                    if (confirmOkOriginalText != null) confirmOk.textContent = confirmOkOriginalText
                }
                confirmOkOriginalText = null
            }

            function closeConfirm(result) {
                if (confirmOverlay) {
                    confirmOverlay.classList.add('hidden')
                    confirmOverlay.classList.remove('flex')
                }
                stopConfirmCountdown()
                var resolver = confirmResolver
                confirmResolver = null
                if (typeof resolver === 'function') resolver(!!result)
            }

            function confirmAction(message, options) {
                return new Promise(function (resolve) {
                    if (!confirmOverlay || !confirmMessage || !confirmOk || !confirmCancel) {
                        resolve(window.confirm(message || 'Are you sure?'))
                        return
                    }
                    stopConfirmCountdown()
                    confirmMessage.textContent = message || 'Are you sure?'
                    var confirmText = options && options.confirmText ? String(options.confirmText) : 'Confirm'
                    confirmOk.textContent = confirmText
                    confirmOkOriginalText = confirmText
                    confirmResolver = resolve
                    confirmOverlay.classList.remove('hidden')
                    confirmOverlay.classList.add('flex')
                    var countdownSeconds = options && options.countdownSeconds ? parseInt(String(options.countdownSeconds), 10) : 0
                    if (!countdownSeconds || isNaN(countdownSeconds) || countdownSeconds < 1) return
                    confirmOk.disabled = true
                    confirmOk.classList.add('opacity-60', 'cursor-not-allowed')
                    var remaining = countdownSeconds
                    confirmOk.textContent = confirmText + ' (' + remaining + ')'
                    confirmCountdownTimer = setInterval(function () {
                        remaining -= 1
                        if (remaining <= 0) { stopConfirmCountdown(); return }
                        if (confirmOk) confirmOk.textContent = confirmText + ' (' + remaining + ')'
                    }, 1000)
                })
            }

            if (confirmOk) confirmOk.addEventListener('click', function () { closeConfirm(true) })
            if (confirmCancel) confirmCancel.addEventListener('click', function () { closeConfirm(false) })
            if (confirmOverlay) {
                confirmOverlay.addEventListener('click', function (e) {
                    if (e.target === confirmOverlay) closeConfirm(false)
                })
            }

            // ── Load current user ──
            function loadCurrentUser() {
                if (typeof apiFetch !== 'function') return
                apiFetch("{{ url('/api/user') }}", { method: 'GET' })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, status: response.status, data: data }
                        }).catch(function () {
                            return { ok: response.ok, status: response.status, data: null }
                        })
                    })
                    .then(function (result) {
                        if (!result.ok || !result.data) return
                        var user = result.data
                        currentUserId = user.user_id ? String(user.user_id) : null
                        var fn = document.getElementById('reception_settings_firstname')
                        var mn = document.getElementById('reception_settings_middlename')
                        var ln = document.getElementById('reception_settings_lastname')
                        var bd = document.getElementById('reception_settings_birthdate')
                        var sexRadios = document.querySelectorAll('input[name="receptionSettingsSex"]')
                        var addr = document.getElementById('reception_settings_address')
                        var contact = document.getElementById('reception_settings_contact')
                        var prc = document.getElementById('reception_settings_prc')
                        var phic = document.getElementById('reception_settings_phic')
                        var ptr = document.getElementById('reception_settings_ptr')
                        var ec = document.getElementById('reception_settings_emergency_contact')
                        var ecn = document.getElementById('reception_settings_emergency_contact_number')
                        if (fn) fn.value = user.firstname || ''
                        if (mn) mn.value = user.middlename || ''
                        if (ln) ln.value = user.lastname || ''
                        if (bd) bd.value = user.birthdate || ''
                        if (addr) addr.value = user.address || ''
                        if (contact) contact.value = user.contact_number || ''
                        if (prc) prc.value = user.prc_license || ''
                        if (phic) phic.value = user.philhealth_number || ''
                        if (ptr) ptr.value = user.ptr_number || ''
                        if (ec) ec.value = user.emergency_contact || ''
                        if (ecn) ecn.value = user.emergency_contact_number || ''
                        if (sexRadios && user.sex) {
                            sexRadios.forEach(function (r) { r.checked = r.value === user.sex })
                        }
                        if (user.prof_path_url) {
                            var preview = document.getElementById('receptionSettingsProfilePreview')
                            var placeholder = document.getElementById('receptionSettingsProfilePlaceholder')
                            if (preview) { preview.src = user.prof_path_url; preview.classList.remove('hidden') }
                            if (placeholder) placeholder.classList.add('hidden')
                        }
                    })
                    .catch(function () {})
            }

            // ── Profile picture upload ──
            var uploadBtn = document.getElementById('receptionSettingsProfileUploadBtn')
            var uploadInput = document.getElementById('receptionSettingsProfileUploadInput')
            var profilePreview = document.getElementById('receptionSettingsProfilePreview')
            var profilePlaceholder = document.getElementById('receptionSettingsProfilePlaceholder')

            if (uploadBtn && uploadInput) {
                uploadBtn.addEventListener('click', function () { uploadInput.click() })
                uploadInput.addEventListener('change', function () {
                    var file = uploadInput.files && uploadInput.files[0]
                    if (!file) return
                    pendingProfileFile = file
                    var reader = new FileReader()
                    reader.onload = function (e) {
                        if (profilePreview) { profilePreview.src = e.target.result; profilePreview.classList.remove('hidden') }
                        if (profilePlaceholder) profilePlaceholder.classList.add('hidden')
                    }
                    reader.readAsDataURL(file)
                })
            }

            // ── Save profile ──
            var profileForm = document.getElementById('receptionSettingsProfileForm')
            var profileSave = document.getElementById('receptionSettingsProfileSave')
            var profileSaveSpinner = document.getElementById('receptionSettingsProfileSaveSpinner')

            function setProfileSubmitting(isSubmitting) {
                if (profileSave) profileSave.disabled = !!isSubmitting
                if (profileSaveSpinner) profileSaveSpinner.classList.toggle('hidden', !isSubmitting)
            }

            function buildProfilePayload() {
                var fn = document.getElementById('reception_settings_firstname')
                var mn = document.getElementById('reception_settings_middlename')
                var ln = document.getElementById('reception_settings_lastname')
                var bd = document.getElementById('reception_settings_birthdate')
                var sexRadios = document.querySelectorAll('input[name="receptionSettingsSex"]')
                var addr = document.getElementById('reception_settings_address')
                var contact = document.getElementById('reception_settings_contact')
                var prc = document.getElementById('reception_settings_prc')
                var phic = document.getElementById('reception_settings_phic')
                var ptr = document.getElementById('reception_settings_ptr')
                var ec = document.getElementById('reception_settings_emergency_contact')
                var ecn = document.getElementById('reception_settings_emergency_contact_number')
                var payload = {
                    firstname: fn ? String(fn.value || '').trim() : '',
                    lastname: ln ? String(ln.value || '').trim() : '',
                    middlename: mn ? String(mn.value || '').trim() : '',
                    address: addr ? String(addr.value || '').trim() : '',
                    contact_number: contact ? String(contact.value || '').trim() : '',
                    prc_license: prc ? String(prc.value || '').trim() : '',
                    philhealth_number: phic ? String(phic.value || '').trim() : '',
                    ptr_number: ptr ? String(ptr.value || '').trim() : '',
                    emergency_contact: ec ? String(ec.value || '').trim() : '',
                    emergency_contact_number: ecn ? String(ecn.value || '').trim() : ''
                }
                var birthdate = bd ? String(bd.value || '').trim() : ''
                if (birthdate) payload.birthdate = birthdate
                if (sexRadios) {
                    sexRadios.forEach(function (r) { if (r.checked) payload.sex = r.value })
                }
                return payload
            }

            if (profileForm) {
                profileForm.addEventListener('submit', function (e) {
                    e.preventDefault()
                    if (profileSave && profileSave.disabled) return

                    var namePayload = buildProfilePayload()

                    confirmAction('Are you sure you want to update your profile?', { confirmText: 'Update' })
                        .then(function (confirmed) {
                            if (!confirmed) return

                            showAccountError('')
                            showAccountNotice('')
                            setProfileSubmitting(true)

                            function doSaveName() {
                                apiFetch("{{ url('/api/users') }}/" + encodeURIComponent(currentUserId), {
                                    method: 'PUT',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify(namePayload)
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
                                        var msg = (result.data && result.data.message) ? result.data.message : 'Unable to update profile.'
                                        showAccountError(msg)
                                        return
                                    }
                                    showAccountNotice('Profile updated.')
                                    loadCurrentUser()
                                })
                                .catch(function () {
                                    showAccountError('Network error while updating profile.')
                                })
                                .finally(function () {
                                    setProfileSubmitting(false)
                                })
                            }

                            if (pendingProfileFile) {
                                var fd = new FormData()
                                fd.append('prof_path', pendingProfileFile)
                                apiFetch("{{ url('/api/users/me/profile-picture') }}", { method: 'POST', body: fd })
                                    .then(function () {
                                        pendingProfileFile = null
                                        doSaveName()
                                    })
                                    .catch(function () {
                                        showAccountError('Network error while uploading picture.')
                                        setProfileSubmitting(false)
                                    })
                            } else {
                                doSaveName()
                            }
                        })
                })
            }

            // ── Password change ──
            var currentPassword = document.getElementById('receptionSettings_current_password')
            var newPassword = document.getElementById('receptionSettings_new_password')
            var confirmPassword = document.getElementById('receptionSettings_confirm_password')
            var accountSave = document.getElementById('receptionSettings_account_save')
            var accountStart = document.getElementById('receptionSettings_account_start')
            var accountCancel = document.getElementById('receptionSettings_account_cancel')
            var accountVerify = document.getElementById('receptionSettings_account_verify')
            var accountBack = document.getElementById('receptionSettings_account_back')
            var verifySpinner = document.getElementById('receptionSettingsAccountVerifySpinner')
            var verifyLabel = document.getElementById('receptionSettingsAccountVerifyLabel')
            var saveSpinner = document.getElementById('receptionSettingsAccountSaveSpinner')
            var accountIdle = document.getElementById('receptionSettingsAccountIdle')
            var accountVerifyStep = document.getElementById('receptionSettingsAccountVerifyStep')
            var accountChangeStep = document.getElementById('receptionSettingsAccountChangeStep')
            var passwordVerifyToken = null
            var cooldownTimer = null

            var passwordTokenKey = 'opol_reception_pw_verify_token'
            var passwordTokenExpKey = 'opol_reception_pw_verify_expires_at'
            var passwordCooldownUntilKey = 'opol_reception_pw_verify_cooldown_until'

            function safeLocalGet(key) { try { return window.localStorage ? window.localStorage.getItem(key) : null } catch (_) { return null } }
            function safeLocalSet(key, value) { try { if (window.localStorage) window.localStorage.setItem(key, value) } catch (_) {} }
            function safeLocalRemove(key) { try { if (window.localStorage) window.localStorage.removeItem(key) } catch (_) {} }

            function persistPasswordToken(token, expiresInSeconds) {
                if (!token) return
                var ms = parseInt(String(expiresInSeconds || 0), 10)
                ms = isNaN(ms) || ms < 1 ? 600 : ms
                safeLocalSet(passwordTokenKey, String(token))
                safeLocalSet(passwordTokenExpKey, String(Date.now() + ms * 1000))
            }

            function clearPasswordToken() {
                safeLocalRemove(passwordTokenKey)
                safeLocalRemove(passwordTokenExpKey)
                passwordVerifyToken = null
            }

            function persistCooldown(seconds) {
                var s = parseInt(String(seconds || 0), 10)
                if (isNaN(s) || s < 1) return
                safeLocalSet(passwordCooldownUntilKey, String(Date.now() + s * 1000))
            }

            function clearCooldown() { safeLocalRemove(passwordCooldownUntilKey) }

            // Step indicators: dots with checkmark once the previous step is done.
            function stepDot(n, state) {
                var cls = state === 'done' ? 'bg-green-600 text-white' : state === 'on' ? 'bg-green-600 text-white' : 'bg-slate-100 text-slate-500'
                return '<span class="w-6 h-6 rounded-full flex items-center justify-center text-[0.72rem] font-bold ' + cls + '">' +
                    (state === 'done' ? '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>' : n) + '</span>'
            }
            function paintSteps(step) {
                var s1 = document.getElementById('receptionStep1')
                var s2 = document.getElementById('receptionStep2')
                if (s1) s1.innerHTML = stepDot(1, step === 'verify' ? 'on' : 'done') + '<span class="' + (step === 'verify' ? 'text-slate-900' : 'text-slate-500') + '">Verify</span>'
                if (s2) s2.innerHTML = stepDot(2, step === 'change' ? 'on' : 'off') + '<span class="' + (step === 'change' ? 'text-slate-900' : 'text-slate-400') + '">New password</span>'
            }

            function setAccountStep(step) {
                if (accountIdle) accountIdle.classList.toggle('hidden', step !== 'idle')
                if (accountVerifyStep) accountVerifyStep.classList.toggle('hidden', step !== 'verify')
                if (accountChangeStep) accountChangeStep.classList.toggle('hidden', step !== 'change')
                paintSteps(step)
            }

            function setVerifySubmitting(isSubmitting) {
                if (accountVerify) {
                    if (isSubmitting) accountVerify.disabled = true
                    else if (!cooldownTimer) accountVerify.disabled = false
                }
                if (verifySpinner) verifySpinner.classList.toggle('hidden', !isSubmitting)
            }

            function setSaveSubmitting(isSubmitting) {
                if (accountSave) accountSave.disabled = !!isSubmitting
                if (saveSpinner) saveSpinner.classList.toggle('hidden', !isSubmitting)
            }

            function stopCooldown() {
                if (cooldownTimer) { clearInterval(cooldownTimer); cooldownTimer = null }
            }

            function startCooldown(seconds) {
                stopCooldown()
                var remaining = parseInt(String(seconds || 0), 10)
                if (!remaining || remaining < 1) return
                persistCooldown(remaining)
                if (accountVerify) {
                    accountVerify.disabled = true
                    accountVerify.classList.add('opacity-60', 'cursor-not-allowed')
                    if (verifyLabel) verifyLabel.textContent = 'Try again (' + remaining + ')'
                }
                cooldownTimer = setInterval(function () {
                    remaining -= 1
                    if (remaining <= 0) {
                        stopCooldown()
                        clearCooldown()
                        if (accountVerify) {
                            accountVerify.disabled = false
                            accountVerify.classList.remove('opacity-60', 'cursor-not-allowed')
                            if (verifyLabel) verifyLabel.textContent = 'Continue'
                        }
                        return
                    }
                    if (accountVerify && verifyLabel) verifyLabel.textContent = 'Try again (' + remaining + ')'
                }, 1000)
            }

            function restoreCooldownIfAny() {
                var raw = safeLocalGet(passwordCooldownUntilKey)
                if (!raw) return
                var until = parseInt(String(raw || ''), 10)
                if (isNaN(until) || until <= 0) { clearCooldown(); return }
                var remaining = Math.ceil((until - Date.now()) / 1000)
                if (remaining > 0) startCooldown(remaining)
                else clearCooldown()
            }

            function restorePasswordTokenIfAny() {
                var token = safeLocalGet(passwordTokenKey)
                var expRaw = safeLocalGet(passwordTokenExpKey)
                if (!token || !expRaw) { clearPasswordToken(); return }
                var exp = parseInt(String(expRaw || ''), 10)
                if (isNaN(exp) || exp <= Date.now()) { clearPasswordToken(); return }
                passwordVerifyToken = String(token)
                setAccountStep('change')
            }

            // Password match helper (kept from the receptionist file; the reference uses syncChange)
            var matchHint = document.getElementById('receptionSettingsMatch')
            function syncMatch() {
                if (!matchHint || !newPassword || !confirmPassword) return
                var a = newPassword.value, b = confirmPassword.value
                if (!b) { matchHint.textContent = ''; matchHint.className = 'mt-1 text-[0.72rem] text-slate-500' }
                else if (a === b) { matchHint.textContent = 'Passwords match.'; matchHint.className = 'mt-1 text-[0.72rem] text-green-700' }
                else { matchHint.textContent = 'Passwords do not match yet.'; matchHint.className = 'mt-1 text-[0.72rem] text-red-600' }
            }
            if (newPassword) newPassword.addEventListener('input', syncMatch)
            if (confirmPassword) confirmPassword.addEventListener('input', syncMatch)

            function saveAccount() {
                if (!passwordVerifyToken) {
                    showAccountError('Please verify your current password first.')
                    setAccountStep('verify')
                    return
                }
                var next = newPassword ? String(newPassword.value || '') : ''
                var confirm = confirmPassword ? String(confirmPassword.value || '') : ''
                if (!next || !confirm) { showAccountError('Please enter and confirm your new password.'); return }
                if (next !== confirm) { showAccountError('New password and confirmation do not match.'); return }
                if (typeof apiFetch !== 'function') { showAccountError('API client is not available.'); return }
                showAccountError('')
                showAccountNotice('')
                confirmAction('Are you sure you want to change your password?', { confirmText: 'Change', countdownSeconds: 3 })
                    .then(function (confirmed) {
                        if (!confirmed) return
                        setSaveSubmitting(true)
                        apiFetch("{{ url('/api/users/me/password/change') }}", {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ token: passwordVerifyToken, password: next, password_confirmation: confirm })
                        })
                        .then(function (response) {
                            return response.json().then(function (data) { return { ok: response.ok, status: response.status, data: data } }).catch(function () { return { ok: response.ok, status: response.status, data: null } })
                        })
                        .then(function (result) {
                            if (!result.ok) {
                                var msg = (result.data && result.data.message) ? result.data.message : 'Unable to update password.'
                                showAccountError(msg)
                                if (result.data && result.data.code === 'PASSWORD_VERIFY_REQUIRED') { clearPasswordToken(); setAccountStep('verify') }
                                return
                            }
                            clearPasswordToken()
                            if (currentPassword) currentPassword.value = ''
                            if (newPassword) newPassword.value = ''
                            if (confirmPassword) confirmPassword.value = ''
                            if (typeof window.mhoRefreshPasswordChecklist === 'function') window.mhoRefreshPasswordChecklist(newPassword)
                            syncMatch()
                            showAccountError('')
                            showAccountNotice('Password updated.')
                            setAccountStep('idle')
                        })
                        .catch(function () { showAccountError('Network error while updating password.') })
                        .finally(function () { setSaveSubmitting(false) })
                    })
            }

            function verifyCurrentPassword() {
                if (typeof apiFetch !== 'function') { showAccountError('API client is not available.'); return }
                var current = currentPassword ? String(currentPassword.value || '') : ''
                if (!current) { showAccountError('Please enter your current password.'); return }
                showAccountError('')
                showAccountNotice('')
                setVerifySubmitting(true)
                apiFetch("{{ url('/api/users/me/password/verify') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ current_password: current })
                })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, status: response.status, data: data } }).catch(function () { return { ok: response.ok, status: response.status, data: null } })
                })
                .then(function (result) {
                    if (!result.ok) {
                        if (result.status === 429) {
                            var retry = result.data && result.data.retry_after ? parseInt(result.data.retry_after, 10) : 300
                            showAccountError('Too many attempts. Please try again later.')
                            startCooldown(retry)
                            return
                        }
                        var msg = (result.data && result.data.message) ? result.data.message : 'Verification failed.'
                        if (result.data && typeof result.data.tries_remaining === 'number') msg += ' Tries remaining: ' + result.data.tries_remaining
                        showAccountError(msg)
                        return
                    }
                    passwordVerifyToken = result.data && result.data.token ? String(result.data.token) : null
                    if (!passwordVerifyToken) { showAccountError('Verification token missing. Please try again.'); return }
                    var expiresIn = result.data && result.data.expires_in ? parseInt(result.data.expires_in, 10) : 600
                    persistPasswordToken(passwordVerifyToken, expiresIn)
                    if (currentPassword) currentPassword.value = ''
                    stopCooldown()
                    clearCooldown()
                    if (accountVerify) {
                        accountVerify.disabled = false
                        accountVerify.classList.remove('opacity-60', 'cursor-not-allowed')
                        if (verifyLabel) verifyLabel.textContent = 'Continue'
                    }
                    setAccountStep('change')
                })
                .catch(function () { showAccountError('Network error while verifying password.') })
                .finally(function () { setVerifySubmitting(false) })
            }

            if (accountSave) accountSave.addEventListener('click', saveAccount)
            if (accountStart) accountStart.addEventListener('click', function () {
                showAccountError(''); showAccountNotice(''); clearPasswordToken(); setAccountStep('verify')
                if (currentPassword) currentPassword.focus()
            })
            if (accountCancel) accountCancel.addEventListener('click', function () {
                showAccountError(''); showAccountNotice(''); clearPasswordToken(); stopCooldown(); clearCooldown()
                if (currentPassword) currentPassword.value = ''
                setAccountStep('idle')
            })
            if (accountBack) accountBack.addEventListener('click', function () {
                showAccountError(''); showAccountNotice(''); clearPasswordToken()
                if (newPassword) newPassword.value = ''
                if (confirmPassword) confirmPassword.value = ''
                if (typeof window.mhoRefreshPasswordChecklist === 'function') window.mhoRefreshPasswordChecklist(newPassword)
                syncMatch()
                setAccountStep('verify')
            })
            if (accountVerify) accountVerify.addEventListener('click', verifyCurrentPassword)

            setAccountStep('idle')
            restoreCooldownIfAny()
            restorePasswordTokenIfAny()
            syncMatch()
            loadCurrentUser()
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>