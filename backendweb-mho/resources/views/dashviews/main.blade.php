@extends('layouts.app')

@section('title', 'Dashboard')

@section('body')
{{-- ── Auth guard overlay: shown when no valid session ── --}}
<div id="authGuardOverlay" class="hidden fixed inset-0 z-[100] backdrop-blur-sm bg-white/60 flex items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white border border-slate-200 shadow-[0_20px_80px_rgba(15,23,42,0.35)] p-8 text-center">
        <div class="w-14 h-14 mx-auto rounded-full bg-red-50 flex items-center justify-center mb-4">
            <x-lucide-lock class="w-7 h-7 text-red-500" />
        </div>
        <h2 class="text-lg font-bold text-slate-900 mb-2">Session Required</h2>
        <p id="authGuardMessage" class="text-sm text-slate-500 mb-6">Please log in to continue accessing this page.</p>
        <a href="{{ route('webadmin.login') }}"
           class="inline-flex items-center justify-center w-full h-11 rounded-xl bg-gradient-to-br from-green-500 to-green-700 text-white font-semibold shadow-lg hover:from-green-600 hover:to-green-800 transition-colors">
            Log In
        </a>
    </div>
</div>
<script>
    window.__dashboardRole = "{{ strtolower($role ?? 'admin') }}";

    (function () {
        var token = null;
        try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (_) {}
        var overlay = document.getElementById('authGuardOverlay');
        if (!overlay) return;

        var messageEl = document.getElementById('authGuardMessage');
        // Logging in deletes every other token for the account (AuthController
        // login), so the session that was already open here dies with a 401.
        var TAKEN_OVER_MESSAGE = 'Your account has been logged in by another person, please log in again.';
        // A replaced password kills the tokens the same way, but that is not a
        // takeover, so it gets its own wording instead of accusing the user's
        // own reset of being an intruder.
        var PASSWORD_CHANGED_MESSAGE = 'Your password was updated, so this session expired. Please log in again.';
        var DEFAULT_MESSAGE = 'Please log in to continue accessing this page.';

        if (!token) {
            overlay.classList.remove('hidden');
            return;
        }

        function showOverlay(message) {
            if (messageEl) messageEl.textContent = message || DEFAULT_MESSAGE;
            overlay.classList.remove('hidden');
        }

        // A bare 401 says the token died, not why. The server keeps an activity
        // trail of both causes, so ask it once which one happened. What comes back
        // only decides WHICH sentence is shown - the session is already gone.
        var revokedReasonPromise = null;
        function fetchRevokedReason() {
            if (revokedReasonPromise) return revokedReasonPromise;

            var userId = null, uuid = null;
            try {
                userId = window.localStorage ? window.localStorage.getItem('current_user_id') : null;
                uuid = window.localStorage ? window.localStorage.getItem('current_user_uuid') : null;
            } catch (_) { userId = null; }

            if (!userId) {
                revokedReasonPromise = Promise.resolve('');
                return revokedReasonPromise;
            }

            revokedReasonPromise = fetch("{{ url('/api/auth/session-status') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ user_id: userId, uuid: uuid })
            }).then(function (r) {
                return r.ok ? r.json() : null;
            }).then(function (data) {
                return data && data.reason ? String(data.reason) : '';
            }).catch(function () {
                return '';
            });

            return revokedReasonPromise;
        }

        // Only a 401 means the session was replaced or revoked; a network
        // failure must not claim someone else logged in.
        function overlayForStatus(status) {
            if (status !== 401) {
                showOverlay(DEFAULT_MESSAGE);
                return;
            }

            // Show the takeover wording up front, then correct it if the trail
            // says the password was replaced instead. The lookup is a courtesy,
            // so a slow or failed request must never leave the user staring at
            // nothing.
            showOverlay(TAKEN_OVER_MESSAGE);
            fetchRevokedReason().then(function (reason) {
                if (reason === 'password_changed') showOverlay(PASSWORD_CHANGED_MESSAGE);
            });
        }

        function revealContent() {
            var mc = document.getElementById('main-content');
            if (mc) { mc.style.display = ''; return }

            // #main-content is the LAST element of this view, so on a fast host
            // the /api/user answer arrives before the parser has reached it and
            // the lookup above silently returns null - leaving the dashboard
            // hidden behind its own `display:none` for good. Wait for the parse
            // to finish and reveal it then. (Locally the API is slower than the
            // parser, which is why this only ever shows up in production.)
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    var late = document.getElementById('main-content');
                    if (late) late.style.display = '';
                });
            }
        }

        function handleUserData(data) {
            if (!data) { showOverlay(); return }

            // Staff who still owe the forced password change stay on the
            // change-password screen. The login form only redirects there once,
            // so without this a direct hit on /dashboard/... (or a link back to
            // it) walks straight past it and the dashboard loads with the
            // temporary password still valid.
            var lockRole = data && data.role ? String(data.role).toLowerCase() : ''
            if (data.must_change_credentials && lockRole && lockRole !== 'patient') {
                window.location.replace(lockRole === 'admin'
                    ? "{{ route('first.login') }}"
                    : "{{ route('staff.first.login') }}")
                return
            }

            revealContent()

            // Role mismatch redirect
            var expectedRole = "{{ strtolower($role ?? 'admin') }}"
            var actualRole = data && data.role ? String(data.role).toLowerCase() : ''
            var userUuid = data && data.uuid ? String(data.uuid) : ''
            function canonicalLabRole(r) { return (r === 'laboratory' || r === 'laboratory_personnel') ? 'laboratory' : r }
            var canonicalExpected = canonicalLabRole(expectedRole)
            var canonicalActual = canonicalLabRole(actualRole)
            if (actualRole && canonicalActual !== canonicalExpected) {
                var target = "{{ request()->getBaseUrl() }}/dashboard/" + encodeURIComponent(canonicalActual)
                if (canonicalActual !== 'admin' && userUuid) {
                    target += '?user_uuid=' + encodeURIComponent(userUuid)
                }
                window.location.href = target
            }
        }

        if (typeof window.axios === 'function') {
            window.axios.get("{{ url('/api/user') }}", {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            }).then(function (response) {
                if (response.status !== 200) overlayForStatus(response.status)
                else handleUserData(response.data)
            }).catch(function (err) {
                overlayForStatus(err && err.response ? err.response.status : 0)
            });
        } else {
            fetch("{{ url('/api/user') }}", {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            }).then(function (r) {
                return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d } }).catch(function () { return { ok: false, status: r.status, data: null } })
            }).then(function (result) {
                if (!result.ok) overlayForStatus(result.status)
                else handleUserData(result.data)
            }).catch(function () { overlayForStatus(0) });
        }
    })();
</script>
<button id="mobileSidebarBackdrop" type="button" aria-label="Close navigation menu"
    class="hidden fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[1px]">
</button>
<div class="flex min-h-screen">
    <x-sidebar :role="$role" />

    {{-- min-w-0: a flex item defaults to min-width:auto, so without it this column
         can never shrink below its widest child's min-content width. The profile
         page's tab strip is one long nowrap row (10 tabs), which forced the column
         past the viewport instead of letting the strip's own overflow-x-auto
         scroll - the card's right edge ended up off-screen. --}}
    <div class="flex-1 min-w-0 flex flex-col min-h-screen">
        <x-header :role="$role" />

        @if (strtolower($role ?? '') === 'doctor')
        <!-- Queue Modal (outside header component to access view data) -->
        <div id="doctorQueueModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center bg-black/70">
            <div class="w-full max-w-4xl h-[85vh] mx-4 rounded-2xl bg-white border border-slate-200 shadow-[0_20px_80px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-line shrink-0">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">My Queue</h2>
                        <p class="text-xs text-slate-500">Only today's queue entries assigned to you are shown here.</p>
                    </div>
                    <button type="button" id="doctorQueueModalClose" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
                <div class="flex-1 min-h-0 p-5 flex flex-col">
                    @include('dashviews.doctor.doctor_queue')
                </div>
            </div>
        </div>
        @endif

        @if (in_array(strtolower($role ?? ''), ['laboratory', 'laboratory_personnel'], true))
        <!-- Laboratory Queue Modal (outside header component to access view data) -->
        <div id="labQueueModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center bg-black/70">
            <div class="w-full max-w-4xl h-[85vh] mx-4 rounded-2xl bg-white border border-slate-200 shadow-[0_20px_80px_rgba(15,23,42,0.35)] flex flex-col overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-line shrink-0">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Laboratory Queue</h2>
                        <p class="text-xs text-slate-500">Today's laboratory queue entries (queue type: laboratory).</p>
                    </div>
                    <button type="button" id="labQueueModalClose" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
                <div class="flex-1 min-h-0 p-5 flex flex-col">
                    @include('dashviews.laboratory.lab_queue')
                </div>
            </div>
        </div>
        @endif

        @if (in_array(strtolower($role ?? ''), ['admin', 'doctor', 'receptionist', 'triage_staff', 'laboratory', 'laboratory_personnel'], true))
        {{-- Full-page User Profile view: the header dropdown opens it as an
             overlay, and the patient-records tables open one patient's profile
             in place of the dashboard content. --}}
        @include('components.user_profile')
        @endif

        <div id="main-content" class="flex-1 min-w-0 p-3 sm:p-4 lg:p-8" style="display:none" data-shell-safe="{{ in_array(strtolower($role ?? ''), ['admin', 'receptionist', 'doctor', 'triage_staff']) ? '1' : '0' }}">
            @php
                $mapping = [
                    'admin' => 'admindb',
                    'doctor' => 'doctordb',
                    'receptionist' => 'receptdb',
                    'patient' => 'patientdb',
                    'laboratory' => 'labdb',
                    'laboratory_personnel' => 'labdb', // legacy alias
                    'triage_staff' => 'triage',
                ];

                $key = $mapping[$role] ?? null;
                $folder = in_array($role, ['laboratory', 'laboratory_personnel'], true) ? 'laboratory' : $role;
                $viewName = $key ? 'dashviews.' . $folder . '.' . $key : null;
            @endphp

            @if ($viewName)
                @includeIf($viewName)
            @endif
        </div>
    </div>
</div>

<script>
    ;(function () {
        var expectedRole = "{{ strtolower($role ?? 'admin') }}"
        if (expectedRole && expectedRole !== 'patient') {
            var applyNoAutocomplete = function (root) {
                var scope = root && root.querySelectorAll ? root : document

                var forms = scope.querySelectorAll('form')
                Array.prototype.forEach.call(forms, function (form) {
                    form.setAttribute('autocomplete', 'off')

                    if (!form.querySelector('[data-autofill-trap="1"]')) {
                        var trapUser = document.createElement('input')
                        trapUser.setAttribute('type', 'text')
                        trapUser.setAttribute('tabindex', '-1')
                        trapUser.setAttribute('autocomplete', 'username')
                        trapUser.setAttribute('name', 'fake_username_' + Math.random().toString(16).slice(2))
                        trapUser.setAttribute('data-autofill-trap', '1')
                        trapUser.style.position = 'absolute'
                        trapUser.style.left = '-9999px'
                        trapUser.style.width = '1px'
                        trapUser.style.height = '1px'
                        trapUser.style.opacity = '0'

                        var trapPass = document.createElement('input')
                        trapPass.setAttribute('type', 'password')
                        trapPass.setAttribute('tabindex', '-1')
                        trapPass.setAttribute('autocomplete', 'current-password')
                        trapPass.setAttribute('name', 'fake_password_' + Math.random().toString(16).slice(2))
                        trapPass.setAttribute('data-autofill-trap', '1')
                        trapPass.style.position = 'absolute'
                        trapPass.style.left = '-9999px'
                        trapPass.style.width = '1px'
                        trapPass.style.height = '1px'
                        trapPass.style.opacity = '0'

                        form.prepend(trapPass)
                        form.prepend(trapUser)
                    }
                })

                var fields = scope.querySelectorAll('input, textarea')
                Array.prototype.forEach.call(fields, function (el) {
                    var tag = (el.tagName || '').toLowerCase()
                    if (tag !== 'input' && tag !== 'textarea') return
                    var type = (el.getAttribute('type') || '').toLowerCase()
                    if (type === 'hidden') return
                    if (type === 'checkbox' || type === 'radio' || type === 'submit' || type === 'button' || type === 'file') {
                        return
                    }
                    el.setAttribute('autocomplete', 'off')
                    el.setAttribute('autocapitalize', 'off')
                    el.setAttribute('autocorrect', 'off')
                    el.setAttribute('spellcheck', 'false')
                    el.setAttribute('data-lpignore', 'true')
                    el.setAttribute('data-form-type', 'other')

                    if (el.disabled) {
                        return
                    }
                    if (el.hasAttribute('readonly')) {
                        return
                    }
                    if (el.getAttribute('data-no-autofill-readonly') === '1') {
                        return
                    }

                    el.setAttribute('data-no-autofill-readonly', '1')
                    el.setAttribute('readonly', 'readonly')
                    el.addEventListener('focus', function () {
                        if (el.getAttribute('data-no-autofill-readonly') === '1') {
                            el.removeAttribute('readonly')
                            el.removeAttribute('data-no-autofill-readonly')
                        }
                    }, { once: true })
                })
            }

            applyNoAutocomplete(document)

            try {
                var observer = new MutationObserver(function (mutations) {
                    mutations.forEach(function (m) {
                        Array.prototype.forEach.call(m.addedNodes || [], function (node) {
                            if (!node || node.nodeType !== 1) return
                            applyNoAutocomplete(node)
                        })
                    })
                })
                observer.observe(document.documentElement, { childList: true, subtree: true })
            } catch (e) {
            }
        }
        if (typeof apiFetch !== 'function') return

        // Preserve user_uuid in all sidebar nav links
        ;(function () {
            var uuidMatch = window.location.search.match(/[?&]user_uuid=([^&]+)/)
            var uuid = uuidMatch ? decodeURIComponent(uuidMatch[1]) : null
            if (uuid) {
                var sidebar = document.querySelector('[data-sidebar]') || document.querySelector('nav, .sidebar, aside')
                if (sidebar) {
                    sidebar.querySelectorAll('a[href*="/dashboard/"]').forEach(function (link) {
                        var url = new URL(link.href, window.location.origin)
                        if (!url.searchParams.has('user_uuid')) {
                            url.searchParams.set('user_uuid', uuid)
                            link.href = url.toString()
                        }
                    })
                }
            }
        })()
    })()
</script>
@endsection
