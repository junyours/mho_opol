@props(['role' => 'admin'])

@php
    $roleKey = strtolower($role ?? 'admin');

    // Shared button styles, matching the mock's `.pill` / `.ib`:
    // 40px tall, 12px radius, 1px outline, white surface, 13px semibold.
    $btnBase = 'relative inline-flex items-center justify-center gap-2 h-10 rounded-xl border text-[13px] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    // `slate-200` is the app's contrast-tuned outline tier (see app.css) rather
    // than the mock's paler #e6ebe8, which vanished against the canvas - the
    // neutral and icon buttons read as outline-less with it.
    $btnNeutral = $btnBase . ' px-3.5 border-slate-200 bg-card text-ink hover:border-brand-bright hover:text-brand';
    $btnPrimary = $btnBase . ' px-3.5 border-brand bg-brand text-white hover:border-[#15803d] hover:bg-[#15803d]';
    $btnIcon = $btnBase . ' w-10 border-slate-200 bg-card text-mute hover:border-brand-bright hover:text-brand';
    $badgeClass = 'hidden absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-danger ring-2 ring-canvas text-white text-[0.62rem] font-semibold leading-[18px] text-center';
@endphp

{{-- The mock keeps this bar borderless, but with a translucent background it
     then floats into the page with nothing separating it. A hairline plus a
     short downward shadow lifts it off the content instead of fusing with it:
     the line reads as the panel edge, the shadow as the elevation. --}}
<header class="sticky top-0 z-30 h-16 px-4 sm:px-7 flex items-center justify-between gap-3 bg-canvas/90 backdrop-blur-[8px] border-b border-slate-200/70 shadow-[0_8px_20px_-14px_rgba(15,26,21,0.35)]">
    {{-- The page renders its own trail and app.blade.php moves that element up
         into this slot, on load and after every SPA navigation. The header is
         never re-rendered by the SPA, so a copy written into it here would still
         name the previous section after a click. Pages that render no trail (the
         admin overview) simply leave this empty. --}}
    <div class="flex items-center gap-2 min-w-0 flex-1">
             <button id="mobileSidebarToggle" type="button" aria-label="Open navigation menu"
                 aria-controls="sidebar-aside" aria-expanded="false"
                 class="inline-flex md:hidden shrink-0 items-center justify-center w-10 h-10 rounded-xl border border-slate-200 bg-card text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">
                 <x-lucide-menu class="w-5 h-5" />
             </button>
             <div id="headerBreadcrumbSlot" class="flex items-center gap-2 min-w-0"></div>
    </div>
    <div class="relative flex items-center gap-2">

        @if (in_array($roleKey, ['admin', 'receptionist'], true))
        <!-- Rescheduling Panel Button -->
        <button id="headerRescheduleButton" type="button" title="Reassign &amp; Reschedule Patients" aria-label="Reassign &amp; Reschedule Patients" class="{{ $btnPrimary }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                <line x1="16" y1="2" x2="16" y2="6" />
                <line x1="8" y1="2" x2="8" y2="6" />
                <line x1="3" y1="10" x2="21" y2="10" />
                <path d="M12 14v4" />
                <path d="M10 16h4" />
            </svg>
            <span class="hidden xl:inline">Reassign &amp; Reschedule Patients</span>
            <span id="headerRescheduleBadge" class="{{ $badgeClass }}"></span>
        </button>
        @endif

        @if ($roleKey === 'receptionist')
        <!-- Messages Button -->
        <button id="headerMessagesButton" type="button" title="Messages" aria-label="Messages" class="{{ $btnNeutral }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
            </svg>
            <span class="hidden lg:inline">Messages</span>
            <span id="headerMessagesBadge" class="{{ $badgeClass }}"></span>
        </button>
        @endif

        @if ($roleKey === 'doctor')
        <!-- Doctor print selector -->
        <button id="headerGeneratePrintsButton" type="button" title="Generate Prints" aria-label="Generate Prints" class="{{ $btnIcon }} sm:w-auto sm:px-3.5">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 9V2h12v7"/>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <path d="M6 14h12v8H6z"/>
                <path d="M18 12h.01"/>
            </svg>
            <span class="hidden sm:inline">Generate Prints</span>
        </button>
        <!-- Queue Button -->
        <button id="headerQueueButton" type="button" title="My Queue" aria-label="My Queue" class="{{ $btnPrimary }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="8" y1="6" x2="21" y2="6"/>
                <line x1="8" y1="12" x2="21" y2="12"/>
                <line x1="8" y1="18" x2="21" y2="18"/>
                <line x1="3" y1="6" x2="3.01" y2="6"/>
                <line x1="3" y1="12" x2="3.01" y2="12"/>
                <line x1="3" y1="18" x2="3.01" y2="18"/>
            </svg>
            <span class="hidden sm:inline">My Queue</span>
        </button>
        @endif

        @if (in_array($roleKey, ['laboratory', 'laboratory_personnel'], true))
        <!-- Lab Queue Button -->
        <button id="labQueueButton" type="button" title="Lab Queue" aria-label="Lab Queue" class="{{ $btnPrimary }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="8" y1="6" x2="21" y2="6"/>
                <line x1="8" y1="12" x2="21" y2="12"/>
                <line x1="8" y1="18" x2="21" y2="18"/>
                <line x1="3" y1="6" x2="3.01" y2="6"/>
                <line x1="3" y1="12" x2="3.01" y2="12"/>
                <line x1="3" y1="18" x2="3.01" y2="18"/>
            </svg>
            <span class="hidden sm:inline">Lab Queue</span>
        </button>
        @endif

        <span class="hidden sm:block w-px h-6 bg-hairline mx-1" aria-hidden="true"></span>

        <!-- Notifications Button -->
        <button id="headerNotificationButton" type="button" title="Notifications" aria-label="Notifications" class="{{ $btnIcon }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
            </svg>
            <span class="sr-only">Notifications</span>
            <span id="headerNotificationBadge" class="{{ $badgeClass }}"></span>
        </button>

        <div id="headerNotificationPanel" class="hidden absolute right-0 top-12 z-40 w-[22rem] max-w-[calc(100vw-2rem)] max-h-[28rem] bg-card border border-hairline rounded-2xl shadow-[0_12px_40px_rgba(15,23,42,0.14)] overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <p class="text-[0.85rem] font-semibold text-slate-900">Notifications</p>
                <button id="headerMarkAllReadBtn" type="button" class="rounded-md px-2 py-1 text-[0.7rem] font-semibold text-green-700 transition-colors hover:bg-green-50 hover:text-green-800">Mark all as read</button>
            </div>
            <div id="headerNotificationBody" class="max-h-72 overflow-y-auto scrollbar-hidden">
                <div class="px-4 py-6 text-[0.78rem] text-slate-400 text-center">
                    Loading notifications...
                </div>
            </div>
            <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-2.5">
                <button id="headerSeeMoreBtn" type="button" class="w-full text-center text-[0.75rem] font-semibold text-green-700 hover:text-green-800">See all notifications</button>
            </div>
        </div>
    </div>
</header>

@if ($roleKey === 'receptionist')
<!-- Messages Modal (must be outside <header> - backdrop-filter on header breaks fixed positioning) -->
<div id="headerMessagesModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
    <div class="w-full max-w-4xl h-[85vh] mx-4 rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between gap-4 px-5 py-4 border-b border-slate-100 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-green-50 ring-1 ring-green-100 text-green-600 flex items-center justify-center">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-slate-900">Patient Messages</h2>
                    <p class="text-xs text-slate-500 truncate">Chat with patients for doctor reassignment and queue updates.</p>
                </div>
            </div>
            <button type="button" id="headerMessagesModalClose" aria-label="Close" class="w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <!-- Modal Body - inner panels handle scrolling -->
        <div class="flex-1 min-h-0 p-5">
            @include('dashviews.receptionist.recept_message')
        </div>
    </div>
</div>
@endif

@if (in_array($roleKey, ['admin', 'receptionist'], true))
{{-- The header owns the schedule picker so it is available everywhere: the
     rescheduling panel below mounts one, and the booking screen mounts its own
     two from the same exposed factory. --}}
<x-schedule-picker />
<x-rescheduling-panel :role="$roleKey" />
@endif

<!-- All Notifications Modal (must be outside <header> - backdrop-filter on header breaks fixed positioning) -->
<div id="headerNotificationsModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
    <div class="w-full max-w-2xl h-[80vh] mx-4 rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between gap-4 px-5 py-4 border-b border-slate-100 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-green-50 ring-1 ring-green-100 text-green-600 flex items-center justify-center">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                        <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-slate-900">All Notifications</h2>
                    <p class="text-xs text-slate-500">Browse your full notification history.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="headerNotificationsModalMarkAll" class="rounded-md px-2 py-1 text-[0.72rem] font-semibold text-green-700 transition-colors hover:bg-green-50 hover:text-green-800">Mark all as read</button>
                <button type="button" id="headerNotificationsModalClose" aria-label="Close" class="w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
                </button>
            </div>
        </div>
        <!-- Filters -->
        <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center gap-x-4 gap-y-2 shrink-0">
            <label class="flex items-center gap-2">
                <span class="text-xs font-medium text-slate-500">From</span>
                <input type="date" id="headerNotificationsDateFrom" class="text-xs rounded-lg border border-slate-200 px-2 py-1.5 bg-white text-slate-700 focus:outline-none focus:border-green-400 focus:ring-2 focus:ring-green-500/20">
            </label>
            <label class="flex items-center gap-2">
                <span class="text-xs font-medium text-slate-500">To</span>
                <input type="date" id="headerNotificationsDateTo" class="text-xs rounded-lg border border-slate-200 px-2 py-1.5 bg-white text-slate-700 focus:outline-none focus:border-green-400 focus:ring-2 focus:ring-green-500/20">
            </label>
            <label class="flex items-center gap-2">
                <span class="text-xs font-medium text-slate-500">Type</span>
                <select id="headerNotificationsTypeFilter" class="text-xs rounded-lg border border-slate-200 px-2 py-1.5 bg-white text-slate-700 focus:outline-none focus:border-green-400 focus:ring-2 focus:ring-green-500/20">
                    <option value="">All types</option>
                    <option value="appointment">Appointment</option>
                    <option value="queue">Queue</option>
                    <option value="payment">Payment</option>
                    <option value="lab">Laboratory</option>
                    <option value="system">System</option>
                    <option value="medical_record">Medical Record</option>
                    <option value="message">Message</option>
                </select>
            </label>
            <button id="headerNotificationsApplyFilter" type="button" class="ml-auto h-8 px-3.5 rounded-lg bg-green-600 text-xs font-semibold text-white hover:bg-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">Apply</button>
        </div>
        <!-- Modal Body -->
        <div id="headerNotificationsModalBody" class="flex-1 min-h-0 overflow-y-auto scrollbar-hidden">
            <div class="px-3 py-3 text-[0.75rem] text-slate-400">Loading notifications...</div>
        </div>
        <!-- Load more / End -->
        <div class="px-5 py-3 border-t border-slate-100 shrink-0">
            <button id="headerNotificationsLoadMore" type="button" class="hidden w-full h-9 rounded-lg border border-slate-200 bg-white text-center text-xs font-semibold text-green-700 hover:bg-green-50 hover:border-green-300 disabled:opacity-60">Load more</button>
            <p id="headerNotificationsEndText" class="hidden w-full text-center text-xs text-slate-400">End of notifications.</p>
        </div>
    </div>
</div>

<template id="headerIconNotificationAppointment">
    <x-lucide-calendar class="w-4 h-4 text-green-600" />
</template>
<template id="headerIconNotificationPayment">
    <x-lucide-credit-card class="w-4 h-4 text-green-600" />
</template>
<template id="headerIconNotificationSystem">
    <x-lucide-info class="w-4 h-4 text-green-600" />
</template>

<script>
    (function () {
        function headerApiFetch(path, options) {
            var method = (options && options.method) ? options.method : 'GET'
            var reqHeaders = (options && options.headers) ? Object.assign({}, options.headers) : {}
            reqHeaders['Accept'] = 'application/json'

            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (_) { token = null }
            if (token) {
                reqHeaders['Authorization'] = 'Bearer ' + token
            }

            if (typeof window.axios === 'function') {
                var config = { method: method, url: path, headers: reqHeaders }
                if (options && options.body && method !== 'GET') {
                    config.data = options.body
                }
                return window.axios(config).then(function (response) {
                    return { ok: true, status: response.status, json: function () { return Promise.resolve(response.data) }, data: response.data }
                }).catch(function (err) {
                    var resp = (err && err.response) ? err.response : { status: 0, data: null }
                    return { ok: false, status: resp.status, json: function () { return Promise.resolve(resp.data) }, data: resp.data }
                })
            }

            // Fallback to native fetch
            var fetchOptions = { method: method, headers: reqHeaders }
            if (options && options.body && method !== 'GET') {
                fetchOptions.body = options.body
            }
            return fetch(path, fetchOptions).then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, status: response.status, json: function () { return Promise.resolve(data) }, data: data }
                })
            }).catch(function () {
                return { ok: false, status: 0, json: function () { return Promise.resolve(null) }, data: null }
            })
        }

        function renderNotifications(container, items) {
            if (!container) {
                return
            }

            var iconAppointment = (function () {
                var tpl = document.getElementById('headerIconNotificationAppointment')
                return tpl ? String(tpl.innerHTML || '').trim() : ''
            })()
            var iconPayment = (function () {
                var tpl = document.getElementById('headerIconNotificationPayment')
                return tpl ? String(tpl.innerHTML || '').trim() : ''
            })()
            var iconSystem = (function () {
                var tpl = document.getElementById('headerIconNotificationSystem')
                return tpl ? String(tpl.innerHTML || '').trim() : ''
            })()

            function escapeHtml(value) {
                return String(value || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;')
            }

            function timeAgo(dateStr) {
                if (!dateStr) return ''
                var dt = new Date(dateStr)
                if (isNaN(dt.getTime())) return ''
                var now = new Date()
                var diffMs = now - dt
                var diffMin = Math.floor(diffMs / 60000)
                if (diffMin < 1) return 'Just now'
                if (diffMin < 60) return diffMin + 'm ago'
                var diffHrs = Math.floor(diffMin / 60)
                if (diffHrs < 24) return diffHrs + 'h ago'
                var diffDays = Math.floor(diffHrs / 24)
                if (diffDays < 7) return diffDays + 'd ago'
                return dt.toLocaleDateString()
            }

            if (!items || !items.length) {
                container.innerHTML = '<div class="px-3 py-10 text-[0.78rem] text-slate-400 text-center">No notifications at the moment.</div>'
                return
            }

            var html = ''
            items.forEach(function (item) {
                var type = item && item.type ? String(item.type) : 'system'
                var title = item && item.title ? String(item.title) : 'Notification'
                var body = item && item.message ? String(item.message) : ''
                var createdAt = item && item.created_at ? String(item.created_at) : ''
                var timeLabel = timeAgo(createdAt)
                var isUnread = item && (item.read_at === null || item.read_at === undefined || item.is_read === false)
                var nav = item && item.navigation ? item.navigation : null
                var navRoute = nav && nav.route ? nav.route : null
                var notificationId = item && item.notification_id != null ? item.notification_id : ''

                var iconHtml = type === 'appointment' ? iconAppointment : (type === 'payment' ? iconPayment : iconSystem)
                var unreadDot = isUnread ? '<span class="w-2 h-2 rounded-full bg-red-500 shrink-0 mt-1.5" aria-label="Unread"></span>' : ''

                html += '<div class="px-4 py-3 border-b border-slate-100 last:border-0 flex gap-3 transition-colors cursor-pointer notification-item ' + (isUnread ? 'bg-green-50/40 hover:bg-green-50/70' : 'hover:bg-slate-50') + '" data-notification-id="' + escapeHtml(notificationId) + '" data-navigate="' + escapeHtml(navRoute || '') + '">' +
                    '<div class="mt-0.5 shrink-0 w-8 h-8 rounded-full bg-green-50 ring-1 ring-green-100 flex items-center justify-center">' +
                    iconHtml +
                    '</div>' +
                    '<div class="flex-1 min-w-0">' +
                    '<div class="flex items-start justify-between gap-2">' +
                    '<div class="text-[0.8rem] truncate ' + (isUnread ? 'font-semibold text-slate-900' : 'font-medium text-slate-600') + '">' + escapeHtml(title) + '</div>' +
                    unreadDot +
                    '</div>' +
                    '<div class="text-[0.75rem] text-slate-500 line-clamp-2 mt-0.5">' + escapeHtml(body) + '</div>' +
                    '<div class="flex items-center justify-between mt-1.5">' +
                    '<span class="text-[0.68rem] text-slate-400">' + escapeHtml(timeLabel) + '</span>' +
                    (navRoute ? '<span class="text-[0.68rem] text-green-700 font-semibold">' + escapeHtml(nav.label || 'View') + ' →</span>' : '') +
                    '</div>' +
                    '</div>' +
                    '</div>'
            })

            container.innerHTML = html

            // Attach click handlers for notification navigation
            container.querySelectorAll('.notification-item').forEach(function (el) {
                el.addEventListener('click', function () {
                    var notifId = this.getAttribute('data-notification-id')
                    var navigate = this.getAttribute('data-navigate')

                    // Mark as read on click
                    if (notifId) {
                        markSingleNotificationRead(notifId)
                    }

                    // Navigate if route is defined
                    if (navigate) {
                        handleNotificationNavigation(navigate, itemFromElement(el, container))
                    }

                    // Close panel
                    var panel = document.getElementById('headerNotificationPanel')
                    if (panel) panel.classList.add('hidden')

                    // Close the "All Notifications" modal if the click came from inside it
                    if (container.closest('#headerNotificationsModal')) {
                        var notifModal = document.getElementById('headerNotificationsModal')
                        if (notifModal) {
                            notifModal.classList.add('hidden')
                            notifModal.classList.remove('flex')
                        }
                    }
                })
            })
        }

        function itemFromElement(el, container) {
            if (!el || !container) return null
            var idx = Array.from(el.parentNode.children).indexOf(el)
            var items = container._notificationItems || []
            return items[idx] || null
        }

        function markSingleNotificationRead(notifId) {
            headerApiFetch("{{ url('/api/notifications') }}/" + encodeURIComponent(notifId), {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ is_read: true })
            }).catch(function () {})
        }

        function handleNotificationNavigation(route, item) {
            if (!item || !item.navigation) return

            var nav = item.navigation
            var action = nav.action || ''
            var navigateUrl = nav.navigate_url || ''

            // Special action: open messages modal
            if (action === 'open-messages-modal') {
                var msgBtn = document.getElementById('headerMessagesButton')
                if (msgBtn) {
                    msgBtn.click()
                }
                return
            }

            // Special action: open the rescheduling panel (closed clinic hours
            // that stranded patients - see ReschedulingController).
            if (action === 'open-rescheduling-panel') {
                var rescheduleBtn = document.getElementById('headerRescheduleButton')
                if (rescheduleBtn) {
                    rescheduleBtn.click()
                }
                return
            }

            // Use SPA navigation (page roller) - avoids full page reload
            if (navigateUrl) {
                if (typeof window.navigateSpa === 'function') {
                    window.navigateSpa(navigateUrl)
                    return
                }
                // Fallback to full page reload if navigateSpa not available
                window.location.href = navigateUrl
                return
            }

            // Fallback: dispatch custom event for legacy support
            var event = new CustomEvent('notification:navigate', {
                detail: {
                    route: route,
                    notification: item,
                    params: nav.params || {}
                }
            })
            document.dispatchEvent(event)
        }

        function setupEchoListener() {
            if (!window.Echo) return
            // Single subscription point for this header: it owns both the
            // notifications and the messages channel. Subscribing to
            // `notifications.*` anywhere else as well registers the callback
            // twice on the same Echo channel, so every event refreshed the
            // badges twice.
            headerApiFetch("{{ url('/api/me') }}", { method: 'GET' })
                .then(function (response) {
                    return response.json()
                })
                .then(function (userData) {
                    if (!userData || !userData.user_id) return
                    var userId = String(userData.user_id)
                    try {
                        // ── Notification channel ──
                        window.Echo.private('notifications.' + userId)
                            .listen('.notification.new', function () {
                                document.dispatchEvent(new Event('header:refresh-badges'))
                                var panel = document.getElementById('headerNotificationPanel')
                                if (panel && !panel.classList.contains('hidden')) {
                                    loadNotificationPanel(true)
                                }
                            })

                        // ── Messages channel ──
                        window.Echo.private('messages.' + userId)
                            .listen('.message.new', function () {
                                // Refresh badges (message count)
                                document.dispatchEvent(new Event('header:refresh-badges'))
                            })
                    } catch (e) {
                        // Echo setup failed silently
                    }
                })
                .catch(function () {})
        }

        function extractNotificationItems(payload) {
            if (Array.isArray(payload)) {
                return payload
            }
            if (payload && Array.isArray(payload.data)) {
                return payload.data
            }
            if (payload && Array.isArray(payload.notifications)) {
                return payload.notifications
            }
            return []
        }

        function readJsonResult(response) {
            return response.json().then(function (data) {
                return { ok: response.ok, data: data }
            }).catch(function () {
                return { ok: response.ok, data: null }
            })
        }

        function isMessageNotification(item) {
            if (!item) {
                return false
            }

            var type = String(item.type || '').toLowerCase()
            if (type === 'message') {
                return true
            }

            var message = String(item.message || '').trim().toLowerCase()
            return message === 'a patient has sent a message.'
        }

        function formatBadgeCount(count) {
            var numeric = parseInt(count || 0, 10)
            if (!numeric || numeric < 1) {
                return ''
            }

            return numeric > 99 ? '99+' : String(numeric)
        }

        function setBadgeCount(element, count) {
            if (!element) {
                return
            }

            var label = formatBadgeCount(count)
            element.textContent = label
            element.classList.toggle('hidden', label === '')
        }

        function countUnreadBuckets(items) {
            var messageCount = 0
            var notificationCount = 0

            ;(Array.isArray(items) ? items : []).forEach(function (item) {
                if (!item) return
                var isUnread = item.read_at === null || item.read_at === undefined || item.is_read === false
                if (!isUnread) return

                if (isMessageNotification(item)) {
                    messageCount += 1
                    return
                }

                notificationCount += 1
            })

            return {
                messageCount: messageCount,
                notificationCount: notificationCount,
            }
        }

        function fetchNotifications(query) {
            return headerApiFetch("{{ url('/api/notifications') }}" + (query || ''), { method: 'GET' })
                .then(readJsonResult)
        }

        function fetchUnreadCounts() {
            return headerApiFetch("{{ url('/api/notifications/unread-count') }}", { method: 'GET' })
                .then(readJsonResult)
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        return { total: 0, messages: 0, notifications: 0 }
                    }
                    return result.data
                })
                .catch(function () {
                    return { total: 0, messages: 0, notifications: 0 }
                })
        }

        function markNotificationsRead(items) {
            var unreadIds = (Array.isArray(items) ? items : [])
                .filter(function (item) {
                    return item && (item.read_at === null || item.read_at === undefined) && item.notification_id != null
                })
                .map(function (item) {
                    return String(item.notification_id)
                })

            if (!unreadIds.length) {
                return Promise.resolve()
            }

            return Promise.all(unreadIds.map(function (id) {
                return headerApiFetch("{{ url('/api/notifications') }}/" + encodeURIComponent(id), {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ is_read: true })
                }).catch(function () {
                    return null
                })
            })).then(function () {
                return null
            })
        }

        document.addEventListener('DOMContentLoaded', function () {
            var button = document.getElementById('headerNotificationButton')
            var panel = document.getElementById('headerNotificationPanel')
            var body = document.getElementById('headerNotificationBody')
            var notificationBadge = document.getElementById('headerNotificationBadge')
            var messagesBadge = document.getElementById('headerMessagesBadge')
            var msgOpenBtn = document.getElementById('headerMessagesButton')
            var msgModal = document.getElementById('headerMessagesModal')
            var msgCloseBtn = document.getElementById('headerMessagesModalClose')
            var markAllBtn = document.getElementById('headerMarkAllReadBtn')

            // Counts are fetched from several places (opening, read-all,
            // realtime events). A slower earlier response must never overwrite
            // the state a newer one just set, or the dot re-appears after the
            // user already read everything.
            var badgeToken = 0

            function refreshHeaderBadges() {
                var mine = ++badgeToken
                return fetchUnreadCounts()
                    .then(function (counts) {
                        if (mine === badgeToken) {
                            setBadgeCount(messagesBadge, counts.messages)
                            setBadgeCount(notificationBadge, counts.notifications)
                        }
                        return counts
                    })
                    .catch(function () {
                        if (mine === badgeToken) {
                            setBadgeCount(messagesBadge, 0)
                            setBadgeCount(notificationBadge, 0)
                        }
                        return { total: 0, messages: 0, notifications: 0 }
                    })
            }

            function markMessageNotificationsRead() {
                return fetchNotifications('?unread_only=1&per_page=100&exclude_message=0')
                    .then(function (result) {
                        if (!result.ok || !result.data) {
                            return null
                        }

                        var unreadItems = extractNotificationItems(result.data).filter(function (item) {
                            return item && (item.read_at === null || item.read_at === undefined) && isMessageNotification(item)
                        })

                        if (!unreadItems.length) {
                            return null
                        }

                        return markNotificationsRead(unreadItems)
                    })
                    .then(function () {
                        return refreshHeaderBadges()
                    })
                    .catch(function () {
                        return refreshHeaderBadges()
                    })
            }

            // Reflect "read" in the rows already on screen without waiting for
            // a reload - the red dot and bold title go away immediately.
            function markItemsReadLocally(container) {
                if (!container || !Array.isArray(container._notificationItems)) return
                var now = new Date().toISOString()
                container._notificationItems = container._notificationItems.map(function (item) {
                    if (!item) return item
                    if (item.read_at !== null && item.read_at !== undefined && item.is_read !== false) return item
                    var updated = Object.assign({}, item)
                    updated.read_at = now
                    updated.is_read = true
                    return updated
                })
                renderNotifications(container, container._notificationItems)
            }

            // paintLocal: true clears the red dots on screen too (explicit
            // "Mark all as read"). Opening the dropdown marks the rows read
            // server-side but keeps their dots, so the user can still see which
            // ones were new when the list opened.
            function markAllNotificationsRead(containers, paintLocal) {
                // Optimistic: clear the indicator at once; the server call
                // confirms. Bumping the token discards any count request that
                // was already in flight.
                badgeToken++
                setBadgeCount(notificationBadge, 0)
                if (paintLocal) {
                    ;(Array.isArray(containers) ? containers : [containers]).forEach(markItemsReadLocally)
                }

                return headerApiFetch("{{ url('/api/notifications/read-all') }}", {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' }
                })
                    .then(function () { return refreshHeaderBadges() })
                    .catch(function () { return refreshHeaderBadges() })
            }

            function loadNotificationPanel(markAsRead) {
                if (body) {
                    body.innerHTML = '<div class="px-3 py-3 text-[0.75rem] text-slate-400">Loading notifications...</div>'
                }

                return fetchNotifications('?per_page=15')
                    .then(function (result) {
                        if (!result.ok || !result.data) {
                            if (body) {
                                body.innerHTML = '<div class="px-3 py-3 text-[0.75rem] text-slate-400">Unable to load notifications.</div>'
                            }
                            return
                        }

                        var items = extractNotificationItems(result.data)
                        // Store items for later reference
                        body._notificationItems = items
                        renderNotifications(body, items)

                        if (markAsRead === false) {
                            return refreshHeaderBadges()
                        }

                        // The dropdown is open, so these rows have been seen:
                        // mark them read and clear the dot right away.
                        return markAllNotificationsRead(body)
                    })
                    .catch(function () {
                        if (body) {
                            body.innerHTML = '<div class="px-3 py-3 text-[0.75rem] text-slate-400">Unable to load notifications.</div>'
                        }
                    })
            }

            if (!button || !panel) {
                return
            }

            if (button.dataset.headerInitialized === '1') {
                document.dispatchEvent(new Event('header:refresh-badges'))
                return
            }

            button.dataset.headerInitialized = '1'

            refreshHeaderBadges()

            document.addEventListener('header:refresh-badges', function () {
                refreshHeaderBadges()
                if (panel && !panel.classList.contains('hidden')) {
                    // A new notification arrived while the list is open: show
                    // it already marked as read.
                    loadNotificationPanel(true)
                }
            })

            button.addEventListener('click', function (e) {
                e.stopPropagation()
                var isHidden = panel.classList.contains('hidden')
                if (isHidden) {
                    panel.classList.remove('hidden')
                    // Opening the dropdown counts as reading: load the rows and
                    // mark them read in the same pass.
                    loadNotificationPanel(true)
                    return
                }
                panel.classList.add('hidden')
            })

            document.addEventListener('click', function () {
                if (panel && !panel.classList.contains('hidden')) {
                    panel.classList.add('hidden')
                }
            })

            // ── "See more" → All Notifications Modal ──
            var seeMoreBtn = document.getElementById('headerSeeMoreBtn')
            var notifModal = document.getElementById('headerNotificationsModal')
            var notifModalBody = document.getElementById('headerNotificationsModalBody')
            var notifModalClose = document.getElementById('headerNotificationsModalClose')
            var notifDateFrom = document.getElementById('headerNotificationsDateFrom')
            var notifDateTo = document.getElementById('headerNotificationsDateTo')
            var notifTypeFilter = document.getElementById('headerNotificationsTypeFilter')
            var notifApplyFilter = document.getElementById('headerNotificationsApplyFilter')
            var notifLoadMoreBtn = document.getElementById('headerNotificationsLoadMore')
            var notifEndText = document.getElementById('headerNotificationsEndText')

            var notifModalState = { page: 0, hasMore: true, loading: false }

            function buildNotifModalQuery() {
                var params = '?per_page=10'
                // Both sides empty means "no date filter"; a one-sided value is
                // treated as open-ended by the API.
                if (notifDateFrom && notifDateFrom.value) {
                    params += '&start_date=' + encodeURIComponent(notifDateFrom.value)
                }
                if (notifDateTo && notifDateTo.value) {
                    params += '&end_date=' + encodeURIComponent(notifDateTo.value)
                }
                if (notifTypeFilter && notifTypeFilter.value) {
                    params += '&type=' + encodeURIComponent(notifTypeFilter.value)
                }
                return params
            }

            function setNotifModalEndState(hasMore) {
                if (notifLoadMoreBtn) notifLoadMoreBtn.classList.toggle('hidden', !hasMore)
                if (notifEndText) notifEndText.classList.toggle('hidden', hasMore)
            }

            function loadNotificationPage(reset) {
                if (!notifModalBody) return Promise.resolve()
                if (notifModalState.loading) return Promise.resolve()
                notifModalState.loading = true

                if (reset) {
                    notifModalState.page = 1
                    notifModalBody.innerHTML = '<div class="px-3 py-8 text-[0.8rem] text-slate-400 text-center">Loading notifications...</div>'
                    notifModalBody._notificationItems = []
                    setNotifModalEndState(true)
                    if (notifLoadMoreBtn) notifLoadMoreBtn.textContent = 'Load more'
                } else {
                    notifModalState.page += 1
                    if (notifLoadMoreBtn) {
                        notifLoadMoreBtn.textContent = 'Loading...'
                        notifLoadMoreBtn.disabled = true
                    }
                }

                var query = buildNotifModalQuery() + '&page=' + notifModalState.page

                return fetchNotifications(query)
                    .then(function (result) {
                        notifModalState.loading = false
                        if (notifLoadMoreBtn) {
                            notifLoadMoreBtn.textContent = 'Load more'
                            notifLoadMoreBtn.disabled = false
                        }
                        if (!result.ok || !result.data) {
                            if (reset) {
                                notifModalBody.innerHTML = '<div class="px-3 py-8 text-[0.8rem] text-slate-400 text-center">Unable to load notifications.</div>'
                            }
                            return
                        }

                        var paginator = result.data
                        var newItems = extractNotificationItems(paginator)

                        // Dedupe by notification_id (new notifications may arrive between pages)
                        var seenIds = {}
                        var merged = (notifModalBody._notificationItems || []).slice()
                        merged.forEach(function (it) {
                            if (it && it.notification_id != null) seenIds[String(it.notification_id)] = true
                        })
                        newItems.forEach(function (it) {
                            if (!it) return
                            if (it.notification_id != null && seenIds[String(it.notification_id)]) return
                            if (it.notification_id != null) seenIds[String(it.notification_id)] = true
                            merged.push(it)
                        })

                        notifModalBody._notificationItems = merged

                        if (!merged.length) {
                            notifModalBody.innerHTML = '<div class="px-3 py-8 text-[0.8rem] text-slate-400 text-center">No notifications found.</div>'
                            setNotifModalEndState(false)
                            return
                        }

                        renderNotifications(notifModalBody, merged)

                        var currentPage = parseInt(paginator.current_page || notifModalState.page, 10)
                        var lastPage = parseInt(paginator.last_page || 1, 10)
                        notifModalState.hasMore = currentPage < lastPage
                        setNotifModalEndState(notifModalState.hasMore)
                    })
                    .catch(function () {
                        notifModalState.loading = false
                        if (notifLoadMoreBtn) {
                            notifLoadMoreBtn.textContent = 'Load more'
                            notifLoadMoreBtn.disabled = false
                        }
                        if (reset) {
                            notifModalBody.innerHTML = '<div class="px-3 py-8 text-[0.8rem] text-slate-400 text-center">Unable to load notifications.</div>'
                        }
                    })
            }

            function openNotificationsModal() {
                if (!notifModal) return
                notifModal.classList.remove('hidden')
                notifModal.classList.add('flex')
                loadNotificationPage(true)
            }

            function closeNotificationsModal() {
                if (!notifModal) return
                notifModal.classList.add('hidden')
                notifModal.classList.remove('flex')
                notifModalState.loading = false
            }

            if (seeMoreBtn && notifModal) {
                seeMoreBtn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    if (panel) panel.classList.add('hidden')
                    openNotificationsModal()
                })

                if (notifModalClose) {
                    notifModalClose.addEventListener('click', function () {
                        closeNotificationsModal()
                    })
                }

                notifModal.addEventListener('click', function (e) {
                    if (e.target === notifModal) {
                        closeNotificationsModal()
                    }
                })

                if (notifApplyFilter) {
                    notifApplyFilter.addEventListener('click', function () {
                        loadNotificationPage(true)
                    })
                }

                if (notifLoadMoreBtn) {
                    notifLoadMoreBtn.addEventListener('click', function () {
                        if (!notifModalState.loading && notifModalState.hasMore) {
                            loadNotificationPage(false)
                        }
                    })
                }
            }

            // ── Mark All As Read ──
            if (markAllBtn) {
                markAllBtn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    markAllNotificationsRead(body, true)
                })
            }

            // Same action inside the full-history modal.
            var notifModalMarkAll = document.getElementById('headerNotificationsModalMarkAll')
            if (notifModalMarkAll) {
                notifModalMarkAll.addEventListener('click', function (e) {
                    e.stopPropagation()
                    markAllNotificationsRead(notifModalBody, true)
                })
            }

            // ── Real-time Echo listener for new notifications ──
            setupEchoListener()

            // ── Messages Modal toggle ──
            if (msgOpenBtn && msgModal) {
                msgOpenBtn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    msgModal.classList.remove('hidden')
                    msgModal.classList.add('flex')

                    // Refresh conversation data when modal opens
                    var refreshBtn = document.getElementById('receptionMessagesRefresh')
                    if (refreshBtn) refreshBtn.click()

                    markMessageNotificationsRead()
                })

                if (msgCloseBtn) {
                    msgCloseBtn.addEventListener('click', function () {
                        msgModal.classList.add('hidden')
                        msgModal.classList.remove('flex')
                    })
                }

                // Close on backdrop click
                msgModal.addEventListener('click', function (e) {
                    if (e.target === msgModal) {
                        msgModal.classList.add('hidden')
                        msgModal.classList.remove('flex')
                    }
                })
            }

            // ── Queue Modal toggle (for doctors) ──
            var queueBtn = document.getElementById('headerQueueButton')
            var queueModal = document.getElementById('doctorQueueModal')
            var queueCloseBtn = document.getElementById('doctorQueueModalClose')
            if (queueBtn && queueModal) {
                queueBtn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    queueModal.classList.remove('hidden')
                    queueModal.classList.add('flex')
                })
                if (queueCloseBtn) {
                    queueCloseBtn.addEventListener('click', function () {
                        queueModal.classList.add('hidden')
                        queueModal.classList.remove('flex')
                    })
                }
                queueModal.addEventListener('click', function (e) {
                    if (e.target === queueModal) {
                        queueModal.classList.add('hidden')
                        queueModal.classList.remove('flex')
                    }
                })
            }

            // ── Lab Queue Modal toggle (for laboratory / laboratory_personnel) ──
            var labQueueBtn = document.getElementById('labQueueButton')
            var labQueueModal = document.getElementById('labQueueModal')
            var labQueueCloseBtn = document.getElementById('labQueueModalClose')
            if (labQueueBtn && labQueueModal) {
                labQueueBtn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    labQueueModal.classList.remove('hidden')
                    labQueueModal.classList.add('flex')
                })
                if (labQueueCloseBtn) {
                    labQueueCloseBtn.addEventListener('click', function () {
                        labQueueModal.classList.add('hidden')
                        labQueueModal.classList.remove('flex')
                    })
                }
                labQueueModal.addEventListener('click', function (e) {
                    if (e.target === labQueueModal) {
                        labQueueModal.classList.add('hidden')
                        labQueueModal.classList.remove('flex')
                    }
                })
            }

        })

        // ── Escape key closes modals ──
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                var msgModal = document.getElementById('headerMessagesModal');
                if (msgModal && !msgModal.classList.contains('hidden')) {
                    msgModal.classList.add('hidden');
                    msgModal.classList.remove('flex');
                }
                var queueModal = document.getElementById('doctorQueueModal');
                if (queueModal && !queueModal.classList.contains('hidden')) {
                    queueModal.classList.add('hidden');
                    queueModal.classList.remove('flex');
                }
                var labQueueModal = document.getElementById('labQueueModal');
                if (labQueueModal && !labQueueModal.classList.contains('hidden')) {
                    labQueueModal.classList.add('hidden');
                    labQueueModal.classList.remove('flex');
                }
                var notifModal = document.getElementById('headerNotificationsModal');
                if (notifModal && !notifModal.classList.contains('hidden')) {
                    notifModal.classList.add('hidden');
                    notifModal.classList.remove('flex');
                }
            }
        });

        // ── Reverb listener for real-time notifications ──
        // Handled by setupEchoListener() above, which runs once per full page
        // load. A second subscription here double-fired every callback.
    })()
</script>

@if ($roleKey === 'doctor')
    @include('components.doctor_print_selector')
@endif