@php
    // Same tokens as the other redesigned admin pages. Title, breadcrumb and
    // subtitle come from the admin shell, so no h1 here.
    $cardBase   = 'bg-white border border-slate-200/70 rounded-2xl';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-green-600 text-[0.8rem] font-semibold text-white whitespace-nowrap transition-colors hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 whitespace-nowrap transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-60 disabled:cursor-not-allowed';
    $pillBtn    = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl border border-slate-200 bg-white text-[13px] font-semibold text-ink whitespace-nowrap transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright disabled:opacity-60 disabled:cursor-not-allowed';
    $field      = 'w-full min-w-0 h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-400 transition-colors hover:border-slate-300 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none disabled:bg-slate-50 disabled:text-slate-400';
    $label      = 'block text-[0.72rem] font-medium text-slate-600 mb-1';
    $hint       = 'mt-1 text-[0.72rem] text-slate-500';
    $showBtn    = 'absolute z-10 right-1.5 top-1/2 -translate-y-1/2 h-7 px-2 rounded-md text-[0.72rem] font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';

    $tabOff     = 'settings-tab-btn px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold text-left whitespace-nowrap transition-colors border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';

    $tabs = [
        ['key' => 'profile',   'text' => 'Profile',   'icon' => 'lucide-user'],
        ['key' => 'password',  'text' => 'Password',  'icon' => 'lucide-lock'],
        ['key' => 'signature', 'text' => 'Signature', 'icon' => 'lucide-pen-line'],
    ];
@endphp

<div class="{{ $cardBase }} overflow-visible" id="accRoot">
    <div class="p-4 sm:p-6">
        <div class="flex flex-col md:flex-row gap-5">

            {{-- ── Side nav ── --}}
            <div class="flex md:flex-col gap-2 shrink-0" role="tablist" aria-label="Account settings" aria-orientation="vertical" id="accTabs">
                @foreach ($tabs as $t)
                    <button id="accTab-{{ $t['key'] }}" type="button" role="tab"
                        aria-selected="false" tabindex="-1"
                        aria-controls="accPanel-{{ $t['key'] }}"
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

                {{-- ═════ PROFILE ═════ --}}
                <div id="accPanel-profile" role="tabpanel" aria-labelledby="accTab-profile" class="hidden max-w-2xl">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Your profile</h2>
                    <p class="text-xs text-slate-500">Your name and photo appear across the system.</p>

                    <form id="accProfileForm" class="mt-5 space-y-5" novalidate>
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="relative w-20 h-20 shrink-0 rounded-full border border-slate-200 bg-brand-soft overflow-hidden flex items-center justify-center">
                                <img id="accPhoto" src="" alt="Your profile photo" class="hidden w-full h-full object-cover">
                                <span id="accInitials" class="text-xl font-bold text-brand">?</span>
                            </div>
                            <div class="min-w-0">
                                <button type="button" id="accPhotoBtn" class="{{ $pillBtn }}">
                                    <x-lucide-camera class="w-[15px] h-[15px]" />
                                    Choose photo
                                </button>
                                <input id="accPhotoInput" type="file" accept="image/png,image/jpeg,image/webp" class="hidden">
                                <p class="{{ $hint }}" id="accPhotoHint">JPG or PNG, up to 5 MB.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="min-w-0">
                                <label for="accFirst" class="{{ $label }}">First name</label>
                                <input id="accFirst" type="text" autocomplete="given-name" class="{{ $field }}" disabled>
                            </div>
                            <div class="min-w-0">
                                <label for="accMiddle" class="{{ $label }}">Middle name <span class="text-slate-400">(optional)</span></label>
                                <input id="accMiddle" type="text" autocomplete="additional-name" class="{{ $field }}" disabled>
                            </div>
                            <div class="min-w-0">
                                <label for="accLast" class="{{ $label }}">Last name</label>
                                <input id="accLast" type="text" autocomplete="family-name" class="{{ $field }}" disabled>
                            </div>
                        </div>

                        <div id="accFb-profile" class="hidden rounded-xl border px-3.5 py-2.5 text-[0.78rem]" role="status"></div>

                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" id="accProfileDiscard" class="{{ $btnGhost }} hidden">Discard changes</button>
                            <button type="submit" id="accProfileSave" class="{{ $btnPrimary }}" disabled>
                                <span id="accProfileSpin" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                Save profile
                            </button>
                        </div>
                    </form>
                </div>

                {{-- ═════ PASSWORD ═════ --}}
                <div id="accPanel-password" role="tabpanel" aria-labelledby="accTab-password" class="hidden max-w-xl">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Change your password</h2>
                    <p class="text-xs text-slate-500">For your security, confirm your current password first.</p>

                    <ol class="mt-5 flex items-center gap-3 text-[0.8rem]" aria-label="Steps">
                        <li id="accStep1" class="flex items-center gap-2 font-semibold"></li>
                        <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
                        <li id="accStep2" class="flex items-center gap-2 font-semibold"></li>
                    </ol>

                    {{-- Step 1 --}}
                    <form id="accVerifyForm" class="mt-5 space-y-4" novalidate>
                        <div>
                            <label for="accCurrent" class="{{ $label }}">Current password</label>
                            <div class="relative">
                                <input id="accCurrent" type="password" autocomplete="current-password" class="{{ $field }} pr-16">
                                <button type="button" data-pw-toggle="accCurrent" aria-pressed="false" aria-label="Show current password" class="{{ $showBtn }}">Show</button>
                            </div>
                        </div>
                        <div id="accFb-verify" class="hidden rounded-xl border px-3.5 py-2.5 text-[0.78rem]" role="status"></div>
                        <div class="flex justify-end">
                            <button type="submit" id="accVerifyBtn" class="{{ $btnPrimary }}">
                                <span id="accVerifySpin" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                <span id="accVerifyLabel">Continue</span>
                            </button>
                        </div>
                    </form>

                    {{-- Step 2 --}}
                    <form id="accChangeForm" class="hidden mt-5 space-y-4" novalidate>
                        <div class="rounded-xl border border-green-200 bg-green-50 px-3.5 py-2.5 text-[0.78rem] text-green-800" id="accVerifiedNote"></div>
                        <div>
                            <label for="accNew" class="{{ $label }}">New password</label>
                            <div class="relative">
                                <input id="accNew" type="password" autocomplete="new-password" class="{{ $field }} pr-16">
                                <button type="button" data-pw-toggle="accNew" aria-pressed="false" aria-label="Show new password" class="{{ $showBtn }}">Show</button>
                            </div>
                            <x-password-checklist for="accNew" />
                        </div>
                        <div>
                            <label for="accConfirm" class="{{ $label }}">Confirm new password</label>
                            <div class="relative">
                                <input id="accConfirm" type="password" autocomplete="new-password" class="{{ $field }} pr-16">
                                <button type="button" data-pw-toggle="accConfirm" aria-pressed="false" aria-label="Show confirmation password" class="{{ $showBtn }}">Show</button>
                            </div>
                            <p id="accMatch" class="{{ $hint }}" aria-live="polite"></p>
                        </div>
                        <div id="accFb-change" class="hidden rounded-xl border px-3.5 py-2.5 text-[0.78rem]" role="status"></div>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" id="accBack" class="{{ $btnGhost }}">Back</button>
                            <button type="submit" id="accChangeBtn" class="{{ $btnPrimary }}" disabled>
                                <span id="accChangeSpin" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                Save new password
                            </button>
                        </div>
                    </form>
                </div>

                {{-- ═════ SIGNATURE ═════ --}}
                <div id="accPanel-signature" role="tabpanel" aria-labelledby="accTab-signature" class="hidden max-w-xl">
                    <h2 class="text-[0.95rem] font-semibold text-slate-900">Your signature</h2>
                    <p class="text-xs text-slate-500">Printed on receipts and documents you sign.</p>

                    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="mx-auto w-full max-w-sm h-32 rounded-xl border-2 border-dashed border-slate-200 bg-white flex items-center justify-center overflow-hidden">
                            <img id="accSigImg" src="" alt="Your signature" class="hidden h-full w-full object-contain">
                            <span id="accSigEmpty" class="text-[0.78rem] text-slate-400">No signature uploaded yet</span>
                        </div>
                        <p class="mt-3 text-center text-[0.75rem] text-slate-500">For best print results, upload a signature on a 1200 x 240 px canvas (5:1 ratio). Use dark ink on a plain white or transparent background; white areas are removed automatically.</p>
                        <p id="accSigRatioWarning" class="hidden mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[0.72rem] text-amber-800" role="status"></p>
                    </div>

                    <input id="accSigInput" type="file" accept="image/png,image/jpeg,image/webp" class="hidden">
                    <div id="accFb-signature" class="hidden mt-4 rounded-xl border px-3.5 py-2.5 text-[0.78rem]" role="status"></div>

                    <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                        <button type="button" id="accSigBtn" class="{{ $pillBtn }}">
                            <x-lucide-upload class="w-[15px] h-[15px]" />
                            <span id="accSigBtnLabel">Upload signature</span>
                        </button>
                        <button type="button" id="accSigSave" class="{{ $btnPrimary }}" disabled>
                            <span id="accSigSpin" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                            Save signature
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function $(id) { return document.getElementById(id); }

    function boot() {
        var root = document.getElementById('accRoot');
        if (!root) return;

        var URLS = {
            user: "{{ url('/api/user') }}", users: "{{ url('/api/users') }}",
            photo: "{{ url('/api/users/me/profile-picture') }}", sig: "{{ url('/api/users/me/signature') }}",
            verify: "{{ url('/api/users/me/password/verify') }}", change: "{{ url('/api/users/me/password/change') }}"
        };
        var TABS = ['profile', 'password', 'signature'];
        var TAB_ON  = 'settings-tab-btn px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold text-left whitespace-nowrap transition-colors border border-green-500/40 bg-green-50 text-green-700 hover:bg-green-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
        var TAB_OFF = 'settings-tab-btn px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold text-left whitespace-nowrap transition-colors border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
        var MAX_BYTES = 5 * 1024 * 1024;
        var me = { id: null, first: '', middle: '', last: '', photo: '', sig: '' };
        var pendingPhoto = null, pendingSig = null, photoUrl = null, sigUrl = null, active = 'profile';

        function toast(msg, type) { if (typeof showToast === 'function') showToast(msg, type || 'success'); }

        function fb(key, msg, tone) {
            var el = $('accFb-' + key); if (!el) return;
            if (!msg) { el.className = 'hidden rounded-xl border px-3.5 py-2.5 text-[0.78rem]'; el.textContent = ''; return; }
            el.classList.remove('hidden');
            el.className = 'rounded-xl border px-3.5 py-2.5 text-[0.78rem] ' + (key === 'signature' ? 'mt-4 ' : '') +
                (tone === 'error' ? 'border-red-200 bg-red-50 text-red-700' : tone === 'success' ? 'border-green-200 bg-green-50 text-green-800' : 'border-slate-200 bg-slate-50 text-slate-600');
            el.textContent = msg;
        }
        function request(url, opts) {
            if (typeof apiFetch !== 'function') return Promise.reject(new Error('no-api'));
            return apiFetch(url, opts).then(function (r) {
                return r.json().catch(function () { return null; }).then(function (d) { return { ok: r.ok, status: r.status, data: d }; });
            });
        }
        function msgOf(res, fallback) {
            var d = res && res.data;
            if (d && d.message) return String(d.message);
            if (d && d.errors) { var k = Object.keys(d.errors)[0]; if (k && d.errors[k] && d.errors[k][0]) return String(d.errors[k][0]); }
            return fallback;
        }
        function checkImage(file) {
            if (!file) return 'No file was selected.';
            if (!/^image\//.test(file.type)) return 'Please choose an image file (JPG or PNG).';
            if (file.size > MAX_BYTES) return 'That image is larger than 5 MB. Choose a smaller one.';
            return '';
        }

        // ── Tabs ──
        function setTab(key) {
            if (TABS.indexOf(key) === -1) key = 'profile';
            active = key;
            TABS.forEach(function (k) {
                var on = k === key, t = $('accTab-' + k);
                if (!t) return;
                t.className = on ? TAB_ON : TAB_OFF;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.setAttribute('tabindex', on ? '0' : '-1');
                var panel = $('accPanel-' + k);
                if (panel) panel.classList.toggle('hidden', !on);
            });
        }
        var tabsEl = $('accTabs');
        if (tabsEl) {
            tabsEl.onclick = function (e) { var b = e.target.closest('[data-tab]'); if (b) setTab(b.getAttribute('data-tab')); };
            tabsEl.onkeydown = function (e) {
                if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
                var forward = (e.key === 'ArrowRight' || e.key === 'ArrowDown');
                var next = TABS[(TABS.indexOf(active) + (forward ? 1 : TABS.length - 1)) % TABS.length];
                setTab(next);
                var bt = $('accTab-' + next); if (bt) bt.focus();
                e.preventDefault();
            };
        }

        // ═════ Profile ═════
        var inFirst = $('accFirst'), inMiddle = $('accMiddle'), inLast = $('accLast');
        function names() { return { first: inFirst.value.trim(), middle: inMiddle.value.trim(), last: inLast.value.trim() }; }
        function namesDirty() { var n = names(); return n.first !== me.first || n.middle !== me.middle || n.last !== me.last; }
        function syncProfile() {
            var n = names(), dirty = namesDirty() || !!pendingPhoto;
            var save = $('accProfileSave'); if (save) save.disabled = !dirty || !me.id;
            var disc = $('accProfileDiscard'); if (disc) disc.classList.toggle('hidden', !dirty);
            var img = $('accPhoto'), initials = $('accInitials');
            if (img && initials && (img.classList.contains('hidden') || !img.getAttribute('src'))) {
                initials.textContent = ((n.first.charAt(0) + n.last.charAt(0)) || '?').toUpperCase();
            }
        }
        function showPhoto(src) {
            var img = $('accPhoto'), initials = $('accInitials');
            if (!img || !initials) return;
            if (src) { img.src = src; img.classList.remove('hidden'); initials.classList.add('hidden'); }
            else { img.removeAttribute('src'); img.classList.add('hidden'); initials.classList.remove('hidden'); }
        }
        function fillProfile() {
            inFirst.value = me.first; inMiddle.value = me.middle; inLast.value = me.last;
            [inFirst, inMiddle, inLast].forEach(function (i) { i.disabled = false; });
            pendingPhoto = null;
            if (photoUrl) { URL.revokeObjectURL(photoUrl); photoUrl = null; }
            showPhoto(me.photo);
            var hint = $('accPhotoHint'); if (hint) hint.textContent = 'JPG or PNG, up to 5 MB.';
            var btn = $('accPhotoBtn'); if (btn && btn.lastChild) btn.lastChild.textContent = me.photo ? ' Change photo' : ' Choose photo';
            syncProfile();
        }
        function loadMe() {
            fb('profile', 'Loading your details…', 'info');
            request(URLS.user, { method: 'GET' }).then(function (res) {
                if (!res.ok || !res.data) throw new Error('load');
                var u = res.data;
                me = { id: u.user_id ? String(u.user_id) : null, first: u.firstname || '', middle: u.middlename || '', last: u.lastname || '', photo: u.prof_path_url || '', sig: u.signature_url || '' };
                fillProfile(); fb('profile', '');
                showSig(me.sig ? me.sig + '?t=' + Date.now() : '');
            }).catch(function () { fb('profile', 'We could not load your details. Refresh the page and try again.', 'error'); });
        }
        [inFirst, inMiddle, inLast].forEach(function (i) { i.oninput = function () { fb('profile', ''); syncProfile(); }; });

        $('accPhotoBtn').onclick = function () { $('accPhotoInput').click(); };
        $('accPhotoInput').onchange = function () {
            var file = this.files && this.files[0]; this.value = '';
            if (!file) return;
            var bad = checkImage(file); if (bad) { fb('profile', bad, 'error'); return; }
            fb('profile', '');
            pendingPhoto = file;
            if (photoUrl) URL.revokeObjectURL(photoUrl);
            photoUrl = URL.createObjectURL(file);
            showPhoto(photoUrl);
            var hint = $('accPhotoHint'); if (hint) hint.textContent = 'New photo selected. Save your profile to keep it.';
            syncProfile();
        };
        $('accProfileDiscard').onclick = function () { fb('profile', ''); fillProfile(); };

        function profileBusy(on) {
            var s = $('accProfileSave'), sp = $('accProfileSpin'), d = $('accProfileDiscard');
            if (s) s.disabled = on;
            if (sp) sp.classList.toggle('hidden', !on);
            if (d) d.disabled = on;
        }
        $('accProfileForm').onsubmit = function (e) {
            e.preventDefault();
            if ($('accProfileSave').disabled) return;
            if (!me.id) { fb('profile', 'Your account details have not loaded yet. Refresh and try again.', 'error'); return; }
            var n = names();
            if (!n.first) { fb('profile', 'Enter your first name.', 'error'); inFirst.focus(); return; }
            if (!n.last) { fb('profile', 'Enter your last name.', 'error'); inLast.focus(); return; }
            fb('profile', ''); profileBusy(true);

            var photoStep = Promise.resolve(true);
            if (pendingPhoto) {
                var fd = new FormData(); fd.append('prof_path', pendingPhoto);
                photoStep = request(URLS.photo, { method: 'POST', body: fd }).then(function (res) {
                    if (!res.ok) throw new Error(msgOf(res, 'We could not upload your photo.'));
                    return true;
                });
            }
            photoStep.then(function () {
                if (!namesDirty()) return null;
                return request(URLS.users + '/' + encodeURIComponent(me.id), {
                    method: 'PUT', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ firstname: n.first, middlename: n.middle, lastname: n.last })
                }).then(function (res) { if (!res.ok) throw new Error(msgOf(res, 'We could not update your name.')); });
            }).then(function () {
                toast('Profile updated.'); fb('profile', 'Profile updated.', 'success'); loadMe();
            }).catch(function (err) {
                fb('profile', err && err.message && err.message !== 'no-api' ? err.message : 'Network problem while saving. Check your connection and try again.', 'error');
            }).then(function () { profileBusy(false); syncProfile(); });
        };

        // ═════ Password ═════
        var KEY_TOKEN = 'opol_admin_pw_verify_token', KEY_EXP = 'opol_admin_pw_verify_expires_at', KEY_COOL = 'opol_admin_pw_verify_cooldown_until';
        var token = null, cooldown = null;
        function lget(k) { try { return window.localStorage ? window.localStorage.getItem(k) : null; } catch (e) { return null; } }
        function lset(k, v) { try { if (window.localStorage) window.localStorage.setItem(k, v); } catch (e) {} }
        function ldel(k) { try { if (window.localStorage) window.localStorage.removeItem(k); } catch (e) {} }
        function clearToken() { ldel(KEY_TOKEN); ldel(KEY_EXP); token = null; }

        function stepDot(n, state) {
            var cls = state === 'done' ? 'bg-green-600 text-white' : state === 'on' ? 'bg-green-600 text-white' : 'bg-slate-100 text-slate-500';
            return '<span class="w-6 h-6 rounded-full flex items-center justify-center text-[0.72rem] font-bold ' + cls + '">' +
                (state === 'done' ? '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>' : n) + '</span>';
        }
        function setStep(step) {
            var vf = $('accVerifyForm'), cf = $('accChangeForm');
            if (vf) vf.classList.toggle('hidden', step !== 1);
            if (cf) cf.classList.toggle('hidden', step !== 2);
            var s1 = $('accStep1'), s2 = $('accStep2');
            if (s1) s1.innerHTML = stepDot(1, step === 1 ? 'on' : 'done') + '<span class="' + (step === 1 ? 'text-slate-900' : 'text-slate-500') + '">Verify</span>';
            if (s2) s2.innerHTML = stepDot(2, step === 2 ? 'on' : 'off') + '<span class="' + (step === 2 ? 'text-slate-900' : 'text-slate-400') + '">New password</span>';
            if (step === 2) {
                var left = Math.max(1, Math.ceil((parseInt(lget(KEY_EXP) || '0', 10) - Date.now()) / 60000));
                var note = $('accVerifiedNote');
                if (note) note.textContent = 'Current password confirmed. Choose a new password within ' + left + (left === 1 ? ' minute.' : ' minutes.');
            }
        }
        function resetPasswordForm() {
            ['accCurrent', 'accNew', 'accConfirm'].forEach(function (id) { var el = $(id); if (el) el.value = ''; });
            if (typeof window.mhoRefreshPasswordChecklist === 'function') window.mhoRefreshPasswordChecklist($('accNew'));
            syncChange();
        }
        function syncChange() {
            var a = $('accNew').value, b = $('accConfirm').value, m = $('accMatch');
            if (!b) { m.textContent = ''; m.className = 'mt-1 text-[0.72rem] text-slate-500'; }
            else if (a === b) { m.textContent = 'Passwords match.'; m.className = 'mt-1 text-[0.72rem] text-green-700'; }
            else { m.textContent = 'Passwords do not match yet.'; m.className = 'mt-1 text-[0.72rem] text-red-600'; }
            var btn = $('accChangeBtn'); if (btn) btn.disabled = !(a && b && a === b);
        }
        $('accNew').oninput = syncChange; $('accConfirm').oninput = syncChange;

        function stopCooldown() { if (cooldown) { clearInterval(cooldown); cooldown = null; } }
        function endCooldown() { stopCooldown(); ldel(KEY_COOL); $('accVerifyBtn').disabled = false; $('accVerifyLabel').textContent = 'Continue'; }
        function startCooldown(seconds) {
            stopCooldown();
            var left = parseInt(seconds, 10); if (!left || left < 1) return;
            lset(KEY_COOL, String(Date.now() + left * 1000));
            $('accVerifyBtn').disabled = true; $('accVerifyLabel').textContent = 'Try again in ' + left + 's';
            cooldown = setInterval(function () {
                left -= 1;
                if (left <= 0) endCooldown(); else $('accVerifyLabel').textContent = 'Try again in ' + left + 's';
            }, 1000);
        }

        $('accVerifyForm').onsubmit = function (e) {
            e.preventDefault();
            var btn = $('accVerifyBtn'); if (btn.disabled) return;
            var cur = $('accCurrent').value;
            if (!cur) { fb('verify', 'Enter your current password.', 'error'); $('accCurrent').focus(); return; }
            fb('verify', ''); btn.disabled = true; $('accVerifySpin').classList.remove('hidden');
            request(URLS.verify, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ current_password: cur }) })
                .then(function (res) {
                    if (!res.ok) {
                        if (res.status === 429) {
                            fb('verify', 'Too many attempts. Wait a moment before trying again.', 'error');
                            startCooldown(res.data && res.data.retry_after ? res.data.retry_after : 300); return;
                        }
                        var m = msgOf(res, 'That password is not correct.');
                        if (res.data && typeof res.data.tries_remaining === 'number') m += ' You have ' + res.data.tries_remaining + (res.data.tries_remaining === 1 ? ' try' : ' tries') + ' left.';
                        fb('verify', m, 'error'); btn.disabled = false; return;
                    }
                    token = res.data && res.data.token ? String(res.data.token) : null;
                    if (!token) { fb('verify', 'Verification did not complete. Please try again.', 'error'); btn.disabled = false; return; }
                    var secs = parseInt(res.data.expires_in, 10); secs = isNaN(secs) || secs < 1 ? 600 : secs;
                    lset(KEY_TOKEN, token); lset(KEY_EXP, String(Date.now() + secs * 1000));
                    $('accCurrent').value = ''; endCooldown(); fb('change', ''); setStep(2); $('accNew').focus();
                })
                .catch(function () { fb('verify', 'Network problem while checking your password. Try again.', 'error'); btn.disabled = false; })
                .then(function () { $('accVerifySpin').classList.add('hidden'); });
        };

        $('accBack').onclick = function () { clearToken(); resetPasswordForm(); fb('change', ''); fb('verify', ''); setStep(1); $('accCurrent').focus(); };

        $('accChangeForm').onsubmit = function (e) {
            e.preventDefault();
            var btn = $('accChangeBtn'); if (btn.disabled) return;
            if (!token) { fb('verify', 'Please confirm your current password first.', 'error'); setStep(1); return; }
            var next = $('accNew').value, conf = $('accConfirm').value;
            fb('change', ''); btn.disabled = true; $('accChangeSpin').classList.remove('hidden');
            request(URLS.change, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ token: token, password: next, password_confirmation: conf }) })
                .then(function (res) {
                    if (!res.ok) {
                        fb('change', msgOf(res, 'We could not update your password.'), 'error');
                        if (res.data && res.data.code === 'PASSWORD_VERIFY_REQUIRED') { clearToken(); setStep(1); fb('verify', 'Your confirmation expired. Enter your current password again.', 'error'); }
                        btn.disabled = false; return;
                    }
                    clearToken(); resetPasswordForm(); setStep(1); fb('change', '');
                    toast('Password updated.'); fb('verify', 'Your password was updated.', 'success');
                })
                .catch(function () { fb('change', 'Network problem while saving. Check your connection and try again.', 'error'); btn.disabled = false; })
                .then(function () { $('accChangeSpin').classList.add('hidden'); });
        };

        // ═════ Signature ═════
        function showSig(src) {
            var img = $('accSigImg'), empty = $('accSigEmpty'), lbl = $('accSigBtnLabel');
            if (!img || !empty) return;
            if (src) { img.src = src; img.classList.remove('hidden'); empty.classList.add('hidden'); }
            else { img.removeAttribute('src'); img.classList.add('hidden'); empty.classList.remove('hidden'); }
            if (lbl) lbl.textContent = me.sig || pendingSig ? 'Replace signature' : 'Upload signature';
        }
        function updateSignatureRatioWarning(width, height) {
            var warning = $('accSigRatioWarning');
            if (!warning) return;
            if (!width || !height) { warning.classList.add('hidden'); warning.textContent = ''; return; }
            var ratio = width / height;
            if (Math.abs(ratio - 5) <= 0.5) { warning.classList.add('hidden'); warning.textContent = ''; return; }
            warning.textContent = 'This image is ' + width + ' x ' + height + ' px (' + ratio.toFixed(1) + ':1), outside the suggested 5:1 ratio. It may look small or unclear in print. Re-crop to 1200 x 240 px for best results.';
            warning.classList.remove('hidden');
        }
        function processSignature(file) {
            return new Promise(function (resolve) {
                var reader = new FileReader();
                reader.onerror = function () { resolve(file); };
                reader.onload = function (e) {
                    var img = new Image();
                    img.onerror = function () { resolve(file); };
                    img.onload = function () {
                        updateSignatureRatioWarning(img.naturalWidth, img.naturalHeight);
                        var c = document.createElement('canvas'), ctx = c.getContext('2d');
                        var w = img.naturalWidth, h = img.naturalHeight;
                        if (w > 600) { h = Math.round(h * (600 / w)); w = 600; }
                        c.width = w; c.height = h; ctx.drawImage(img, 0, 0, w, h);
                        var data = ctx.getImageData(0, 0, w, h), px = data.data;
                        for (var i = 0; i < px.length; i += 4) { if (px[i] > 200 && px[i + 1] > 200 && px[i + 2] > 200) px[i + 3] = 0; }
                        ctx.putImageData(data, 0, 0);
                        c.toBlob(function (blob) { resolve(blob || file); }, 'image/png');
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            });
        }
        $('accSigBtn').onclick = function () { $('accSigInput').click(); };
        $('accSigInput').onchange = function () {
            var file = this.files && this.files[0]; this.value = '';
            if (!file) return;
            updateSignatureRatioWarning(0, 0);
            var bad = checkImage(file); if (bad) { fb('signature', bad, 'error'); return; }
            fb('signature', '');
            processSignature(file).then(function (blob) {
                pendingSig = blob;
                if (sigUrl) URL.revokeObjectURL(sigUrl);
                sigUrl = URL.createObjectURL(blob);
                showSig(sigUrl);
                $('accSigSave').disabled = false;
                fb('signature', 'Preview only. Select Save signature to keep it.', 'info');
            });
        };
        $('accSigSave').onclick = function () {
            var btn = this; if (btn.disabled || !pendingSig) return;
            fb('signature', ''); btn.disabled = true; $('accSigSpin').classList.remove('hidden');
            var fd = new FormData(); fd.append('signature', pendingSig, 'signature.png');
            request(URLS.sig, { method: 'POST', body: fd }).then(function (res) {
                if (!res.ok) { fb('signature', msgOf(res, 'We could not upload your signature.'), 'error'); btn.disabled = false; return; }
                pendingSig = null; if (sigUrl) { URL.revokeObjectURL(sigUrl); sigUrl = null; }
                toast('Signature saved.'); fb('signature', 'Signature saved.', 'success'); loadMe();
            }).catch(function () { fb('signature', 'Network problem while uploading. Try again.', 'error'); btn.disabled = false; })
              .then(function () { $('accSigSpin').classList.add('hidden'); });
        };

        // ── Start this card ──
        setTab('profile');
        setStep(1);
        var exp = parseInt(lget(KEY_EXP) || '0', 10), saved = lget(KEY_TOKEN);
        if (saved && exp > Date.now()) { token = saved; setStep(2); } else { clearToken(); }
        var coolLeft = Math.ceil((parseInt(lget(KEY_COOL) || '0', 10) - Date.now()) / 1000);
        if (coolLeft > 0) startCooldown(coolLeft); else ldel(KEY_COOL);
        syncChange();
        loadMe();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    if (typeof MutationObserver === 'function') {
        var mo = new MutationObserver(function () {
            if (document.getElementById('accRoot')) { mo.disconnect(); boot(); }
        });
        mo.observe(document.body, { childList: true, subtree: true });
    }
})();
</script>