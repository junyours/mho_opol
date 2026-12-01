<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ request()->hasSession() ? csrf_token() : '' }}">
    <title>@yield('title') | Opol Primary Healthcare</title>
    @vite('resources/css/app.css')
    @vite('resources/js/app.js')
      <link rel="stylesheet" href="{{ asset('assets/fonts/css/stylefont.css') }}">
    <link rel="icon" type="image/x-icon" href="/images/logoMHOV2.ico">
    <style>
        .scrollbar-hidden {
            scrollbar-width: none;
        }

        .scrollbar-hidden::-webkit-scrollbar {
            width: 0;
            height: 0;
        }

        /* Skeleton loaders for dynamic regions (shown until fresh data replaces them) */
        .skeleton {
            background: linear-gradient(90deg, var(--color-slate-100) 25%, var(--color-slate-200) 37%, var(--color-slate-100) 63%);
            background-size: 400% 100%;
            animation: skeleton-shimmer 1.4s ease infinite;
            border-radius: 6px;
            display: inline-block;
            line-height: 1;
        }
        @keyframes skeleton-shimmer {
            0% { background-position: 100% 50%; }
            100% { background-position: 0 50%; }
        }

        /* Toast notifications */
        #toast-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            gap: 12px;
            pointer-events: none;
        }
        #toast-container .toast {
            pointer-events: auto;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 22px;
            border-radius: 14px;
            font-size: 0.9rem;
            font-weight: 600;
            line-height: 1.4;
            box-shadow: 0 10px 40px rgba(15,23,42,0.18);
            transform: translateX(120%);
            opacity: 0;
            transition: transform 0.4s cubic-bezier(0.22,1,0.36,1), opacity 0.35s ease;
            max-width: 460px;
            min-width: 280px;
            word-break: break-word;
            letter-spacing: 0.01em;
        }
        #toast-container .toast.show {
            transform: translateX(0);
            opacity: 1;
        }
        #toast-container .toast.hide {
            transform: translateX(120%);
            opacity: 0;
        }
        #toast-container .toast.toast-success {
            background: #ecfdf5;
            border: 2px solid #34d399;
            color: #064e3b;
        }
        #toast-container .toast.toast-error {
            background: #fef2f2;
            border: 2px solid #f87171;
            color: #7f1d1d;
        }
        #toast-container .toast.toast-info {
            background: #eff6ff;
            border: 2px solid #60a5fa;
            color: #1e3a5f;
        }
        #toast-container .toast svg {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
        }
        #toast-container .toast .toast-close {
            margin-left: auto;
            cursor: pointer;
            opacity: 0.4;
            flex-shrink: 0;
            transition: opacity 0.15s;
        }
        #toast-container .toast .toast-close:hover {
            opacity: 0.8;
        }
    </style>
</head>
<body class="font-sans min-h-screen bg-canvas text-slate-800">

    <script>
        // Deployment base path: '' at a domain root, '/OpolMHO/mho-backend/public'
        // when the app lives in a sub-directory. Bundled assets (resources/js/*)
        // cannot read Blade, so hand them the value here - a root-relative URL
        // would otherwise resolve against the host root and 404.
        window.__APP_BASE__ = "{{ request()->getBasePath() }}";

        // Reverb connection details for the browser. Bundled JS cannot read the
        // server's .env, and Vite bakes VITE_* in at build time - so a build made
        // for one host pointed every other host at the wrong Reverb (or signed
        // channel auth with the wrong app, which Reverb rejects with 4009
        // "Connection is unauthorized"). Handing the live values to the page
        // keeps echo.js in step with whatever .env this deployment runs on.
        window.__REVERB_CONFIG__ = {
            key: "{{ config('reverb.client.key') }}",
            host: "{{ config('reverb.client.host') }}",
            port: "{{ config('reverb.client.port') }}",
            scheme: "{{ config('reverb.client.scheme') }}"
        };

        window.apiFetch = function (path, options) {
            var token = null
            try {
                if (window.localStorage) {
                    token = window.localStorage.getItem('api_token')
                }
            } catch (e) {
                token = null
            }

            var method = (options && options.method) ? options.method : 'GET'
            var reqHeaders = (options && options.headers) ? Object.assign({}, options.headers) : {}
            reqHeaders['Accept'] = 'application/json'

            if (token) {
                reqHeaders['Authorization'] = 'Bearer ' + token
            }

            // Routes registered in the "web" middleware group (the /laboratory/*
            // API is one of them) are CSRF-protected, and the native-fetch
            // fallback below does not get axios's automatic X-XSRF-TOKEN header
            // - so those POSTs failed with "CSRF token mismatch". Attach the
            // token from the meta tag to every mutating request; axios sends it
            // too, where it simply takes precedence over the cookie value.
            if (method.toUpperCase() !== 'GET' && method.toUpperCase() !== 'HEAD') {
                var csrfMeta = document.querySelector('meta[name="csrf-token"]')
                var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : ''
                if (csrfToken && !reqHeaders['X-CSRF-TOKEN']) {
                    reqHeaders['X-CSRF-TOKEN'] = csrfToken
                }
            }

            // Binary payloads (uploaded documents, images) must skip the axios
            // branch, which parses JSON, and callers need the raw Response
            // accessors - so they always go through fetch and get them back.
            var wantsBinary = !!(options && options.responseType === 'blob')

            // Use axios if available, fall back to fetch
            if (!wantsBinary && typeof window.axios === 'function') {
                var axiosConfig = {
                    method: method,
                    url: path,
                    headers: reqHeaders,
                    timeout: 30000,
                }
                if (options && options.body && method !== 'GET') {
                    axiosConfig.data = options.body
                }
                if (options && options.signal) {
                    axiosConfig.signal = options.signal
                }
                return window.axios(axiosConfig).then(function (response) {
                    return {
                        ok: response.status >= 200 && response.status < 300,
                        status: response.status,
                        json: function () { return Promise.resolve(response.data) },
                        text: function () { return Promise.resolve(JSON.stringify(response.data)) },
                    }
                }).catch(function (err) {
                    if (err && err.response) {
                        return {
                            ok: false,
                            status: err.response.status,
                            json: function () { return Promise.resolve(err.response.data) },
                            text: function () { return Promise.resolve(JSON.stringify(err.response.data)) },
                        }
                    }
                    return {
                        ok: false,
                        status: 0,
                        json: function () { return Promise.resolve(null) },
                        text: function () { return Promise.resolve('') },
                    }
                })
            }

            // Fallback to native fetch
            var fetchOptions = { method: method, headers: reqHeaders, credentials: 'same-origin' }
            if (options && options.body && method !== 'GET') {
                fetchOptions.body = options.body
            }
            if (options && options.signal) {
                fetchOptions.signal = options.signal
            }
            return fetch(path, fetchOptions).then(function (response) {
                return {
                    ok: response.ok,
                    status: response.status,
                    headers: response.headers,
                    blob: function () { return response.blob() },
                    json: function () { return response.json() },
                    text: function () { return response.text() },
                }
            }).catch(function (err) {
                return {
                    ok: false,
                    status: 0,
                    json: function () { return Promise.resolve(null) },
                    text: function () { return Promise.resolve('') },
                }
            })
        }

    
        window.mhoDiscountLabel = function (type) {
            var key = String(type == null ? '' : type).toLowerCase().trim()
            if (key === 'senior') return 'Senior'
            if (key === 'pwd') return 'PWD'
            if (key === 'local_resident') return 'Local Resident Subsidy'
            return 'None'
        }

        
        window.mhoDiscountText = function (gross, discount, type) {
            var value = Number(discount || 0)
            if (!(value > 0)) return 'None'
            var base = Number(gross || 0)
            var percent = base > 0 ? Math.round((value / base) * 100) : 0
            return window.mhoDiscountLabel(type) + ' \u00b7 ' + percent + '% \u00b7 \u20b1' + value.toFixed(2)
        }

       
        
        window.mhoOpenProtectedDocument = function (path) {
            if (!path) return Promise.resolve(false)

            var target = path
            try {
                target = new URL(path, window.location.origin).toString()
            } catch (e) {
                target = path
            }

            // Claim the tab while the click gesture is still fresh - a window
            // opened after the awaited fetch counts as a popup and gets blocked.
            var tab = null
            try {
                tab = window.open('', '_blank')
            } catch (e) {
                tab = null
            }

            return window.apiFetch(target, { method: 'GET', responseType: 'blob' })
                .then(function (response) {
                    if (!response.ok) throw new Error('Failed to load document.')
                    return response.blob()
                })
                .then(function (blob) {
                    if (!blob || !blob.size || !window.URL || typeof window.URL.createObjectURL !== 'function') {
                        throw new Error('Preview is not supported in this browser.')
                    }

                    var objectUrl = window.URL.createObjectURL(blob)

                    if (tab && !tab.closed) {
                        tab.location.href = objectUrl
                    } else {
                        var link = document.createElement('a')
                        link.href = objectUrl
                        link.target = '_blank'
                        link.rel = 'noopener'
                        document.body.appendChild(link)
                        link.click()
                        document.body.removeChild(link)
                    }

                    // The new tab still has to read the blob, so hold the URL
                    // open rather than revoking it the moment the click returns.
                    window.setTimeout(function () { window.URL.revokeObjectURL(objectUrl) }, 60000)
                    return true
                })
                .catch(function () {
                    if (tab && !tab.closed) tab.close()
                    if (typeof window.showToast === 'function') {
                        window.showToast('Unable to open the uploaded document.', 'error')
                    }
                    return false
                })
        }

        document.addEventListener('click', function (evt) {
            var link = evt.target && evt.target.closest ? evt.target.closest('a[data-document-url]') : null
            if (!link) return
            evt.preventDefault()
            window.mhoOpenProtectedDocument(link.getAttribute('data-document-url'))
        })
    </script>

    <script>
        // ── Global time formatters (single source of truth for 12hr AM/PM display) ──
        // Accepts "HH:MM", "HH:MM:SS", "YYYY-MM-DD HH:MM[:SS]", or ISO "YYYY-MM-DDTHH:MM:SS"
        // (server serializes Manila Y-m-d H:i:s; the T/offset variants are tolerated too).
        // Always returns 12-hour "h:mm AM/PM". Never re-interprets timezones - it only
        // re-formats the string the server already sent, so it is safe on any machine.
        window.mhoFormatTime = function (value) {
            if (value === null || value === undefined || value === '') return '-'
            var raw = String(value).replace('T', ' ').trim()
            var m = raw.match(/(\d{1,2}):(\d{2})(?::(\d{2}))?/)
            if (!m) return String(value)
            var h24 = parseInt(m[1], 10)
            var minute = m[2]
            var ap = h24 >= 12 ? 'PM' : 'AM'
            var h12 = h24 % 12
            if (h12 === 0) h12 = 12
            return h12 + ':' + minute + ' ' + ap
        }

        // Full datetime "YYYY-MM-DD h:mm AM/PM" (e.g. "2025-07-10 2:30 PM").
        // Passes through date-only values unchanged and falls back to the raw string.
        window.mhoFormatDateTime = function (value) {
            if (value === null || value === undefined || value === '') return '-'
            var raw = String(value).replace('T', ' ').trim()
            var dm = raw.match(/^(\d{4}-\d{2}-\d{2})(?:\s+(\d{1,2}:\d{2}(?::\d{2})?))?/)
            if (!dm) return String(value)
            return dm[2] ? dm[1] + ' ' + window.mhoFormatTime(dm[2]) : dm[1]
        }
    </script>

    <script>
        // Fetch fresh data for a dashboard section. Pages call this from their init
        // function every time the cached shell is shown, then replace skeletons.
        window.fetchDashboardData = function (section, extraParams) {
            var role = (window.__dashboardRole || 'admin')
            var params = 'role=' + encodeURIComponent(role) + '&section=' + encodeURIComponent(section || 'overview')
            if (extraParams && typeof extraParams === 'object') {
                Object.keys(extraParams).forEach(function (k) {
                    params += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(extraParams[k])
                })
            }
            if (typeof window.apiFetch === 'function') {
                return window.apiFetch("{{ url('/dashboard/data') }}?" + params, { method: 'GET' })
                    .then(function (r) { return r.json() })
            }
            return Promise.resolve({ ok: false, data: null })
        }
    </script>

    <script>
        ;(function () {
            if (window.__spaDomReadyShimInstalled) return
            window.__spaDomReadyShimInstalled = true

            var nativeAddEventListener = Document.prototype.addEventListener

            Document.prototype.addEventListener = function (type, listener, options) {
                if (
                    this === document &&
                    type === 'DOMContentLoaded' &&
                    typeof listener !== 'undefined' &&
                    document.readyState !== 'loading'
                ) {
                    setTimeout(function () {
                        if (typeof listener === 'function') {
                            listener.call(document, new Event('DOMContentLoaded'))
                            return
                        }
                        if (listener && typeof listener.handleEvent === 'function') {
                            listener.handleEvent(new Event('DOMContentLoaded'))
                        }
                    }, 0)
                    return
                }

                return nativeAddEventListener.call(this, type, listener, options)
            }
        })()
    </script>

    @yield('body')

    <script>
        ;(function () {
            var toggle = document.getElementById('mobileSidebarToggle')
            var backdrop = document.getElementById('mobileSidebarBackdrop')
            var sidebar = document.getElementById('sidebar-aside')
            if (!toggle || !backdrop || !sidebar) return

            var mobileQuery = window.matchMedia('(max-width: 767px)')

            function closeMenu(restoreFocus) {
                document.body.classList.remove('mobile-sidebar-open')
                toggle.setAttribute('aria-expanded', 'false')
                toggle.setAttribute('aria-label', 'Open navigation menu')
                if (restoreFocus && mobileQuery.matches) toggle.focus()
            }

            function openMenu() {
                if (!mobileQuery.matches) return
                document.body.classList.add('mobile-sidebar-open')
                toggle.setAttribute('aria-expanded', 'true')
                toggle.setAttribute('aria-label', 'Close navigation menu')
                var firstLink = sidebar.querySelector('nav a')
                if (firstLink) firstLink.focus()
            }

            toggle.addEventListener('click', function () {
                if (document.body.classList.contains('mobile-sidebar-open')) {
                    closeMenu(false)
                } else {
                    openMenu()
                }
            })

            backdrop.addEventListener('click', function () {
                closeMenu(true)
            })

            sidebar.addEventListener('click', function (event) {
                var target = event.target
                if (target && typeof target.closest === 'function' && target.closest('nav a')) {
                    closeMenu(true)
                }
            })

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && document.body.classList.contains('mobile-sidebar-open')) {
                    closeMenu(true)
                }
            })

            var handleViewportChange = function (event) {
                if (!event.matches) closeMenu(false)
            }
            if (mobileQuery.addEventListener) {
                mobileQuery.addEventListener('change', handleViewportChange)
            } else if (mobileQuery.addListener) {
                mobileQuery.addListener(handleViewportChange)
            }
        })()
    </script>

    <script>
    // ── Update sidebar's active nav indicator ──
    // These class lists MUST mirror $navActive / $navInactive in
    // components/sidebar.blade.php. The sidebar is rendered once by the server and
    // is never re-rendered during SPA navigation, so this function is the only
    // thing that moves the highlight. If the lists drift apart the previous
    // section keeps its highlight and two items light up at once.
    var SIDEBAR_ACTIVE_CLASSES = [
        'sidebar-active-link', 'bg-brand', 'text-white', 'font-semibold',
        'shadow-[0_6px_16px_rgba(3,15,9,0.30)]'
    ];
    var SIDEBAR_INACTIVE_CLASSES = ['text-sidebar-ink', 'hover:bg-sidebar-hover', 'hover:text-white'];
    // The previous design's highlight (green-50 pill + left bar), plus the older
    // gradient, both stripped so a stale highlight can never survive.
    var SIDEBAR_LEGACY_ACTIVE_CLASSES = [
        'bg-green-50', 'text-green-700',
        'before:absolute', 'before:left-0', 'before:top-2', 'before:bottom-2',
        'before:w-[3px]', 'before:rounded-full', 'before:bg-green-600',
        'bg-gradient-to-br', 'from-green-50/20', 'to-green-100/10'
    ];

    function updateSidebarActive(url) {
        var sidebarNav = document.querySelector('#sidebar-aside nav');
        if (!sidebarNav) return;

        // Clear all active states
        var links = sidebarNav.querySelectorAll('a');
        Array.prototype.forEach.call(links, function (link) {
            link.classList.remove.apply(link.classList, SIDEBAR_ACTIVE_CLASSES.concat(SIDEBAR_LEGACY_ACTIVE_CLASSES));
            link.classList.add.apply(link.classList, SIDEBAR_INACTIVE_CLASSES);
            // Find and remove injected badge indicator
            var badge = link.querySelector('.sidebar-active-badge');
            if (badge) badge.remove();
        });

        // Find the matching link and activate it
        var target = null;
        Array.prototype.forEach.call(links, function (link) {
            var href = link.getAttribute('href');
            if (!href) return;
            // Compare by route name + query params (handles relative & absolute URLs)
            try {
                var u = new URL(href, window.location.origin);
                var cur = new URL(url, window.location.origin);
                if (u.pathname === cur.pathname && u.search === cur.search) {
                    target = link;
                }
            } catch (_) {
                if (href === url) target = link;
            }
        });

        // Fallback: match by section= query param in the clicked URL
        if (!target) {
            var section = null;
            try { section = new URL(url, window.location.origin).searchParams.get('section'); } catch (_) {}
            if (section) {
                Array.prototype.forEach.call(links, function (link) {
                    var lh = link.getAttribute('href');
                    if (!lh) return;
                    try {
                        var ls = new URL(lh, window.location.origin).searchParams.get('section');
                        if (ls === section) target = link;
                    } catch (_) {}
                });
            }
        }

        if (target) {
            target.classList.remove.apply(target.classList, SIDEBAR_INACTIVE_CLASSES.concat(SIDEBAR_LEGACY_ACTIVE_CLASSES));
            target.classList.add.apply(target.classList, SIDEBAR_ACTIVE_CLASSES);
            // `sidebar-active-link` is the marker the sidebar's own
            // scroll-into-view logic looks for, so it stays on the link. The nav
            // icon inherits the link colour, so there is nothing else to tint.
            var activeBadge = target.querySelector('.sidebar-active-badge');
            if (activeBadge) activeBadge.remove();
        }
    }

    // ── Custom page loader for SPA-like navigation ──
    // Caches only static page SHELLS (marked data-shell-safe="1" on #main-content).
    // Shell-safe pages cache forever during the session; every time the shell is
    // shown its inline scripts re-run and fetch FRESH data over /dashboard/data.
    // Legacy pages (not yet converted) keep the old capped-cache + refresh behavior.
    (function () {
        var shellCache = {};      // shell-safe pages: static structure + skeletons, cached forever
        var legacyCache = {};     // legacy pages: capped cache, refreshed via __spaCacheLoad
        var legacyMaxSize = 3;
        var navToken = 0;         // race guard: only the latest navigation may apply content
        var mainContent = document.getElementById('main-content');
        if (!mainContent) return;

        function normalizeUrl(url) {
            try {
                return new URL(url, window.location.origin).toString();
            } catch (_) {
                return url;
            }
        }

        // ── Lift the page's breadcrumb into the header ──
        // Pages render their trail inside #main-content with this attribute, but
        // it is displayed in the header's slot. The header itself is rendered
        // once and never re-swapped, so the trail has to be moved on every swap
        // (and once on first paint) or it would describe the previous page.
        function syncHeaderBreadcrumb() {
            var slot = document.getElementById('headerBreadcrumbSlot');
            if (!slot) return;
            var previous = slot.querySelector('[data-header-breadcrumb]');
            if (previous) previous.remove();
            var source = mainContent.querySelector('[data-header-breadcrumb]');
            if (source) slot.appendChild(source);
        }

        function afterContentSwap(url) {
            // Signal to pages that this is an SPA shell load (scripts refresh only their data)
            window.__spaCacheLoad = true
            // Re-run all inline scripts in main-content (init functions fetch fresh data)
            Array.prototype.forEach.call(mainContent.querySelectorAll('script'), function (oldScript) {
                var newScript = document.createElement('script');
                Array.prototype.forEach.call(oldScript.attributes, function (attr) {
                    newScript.setAttribute(attr.name, attr.value);
                });
                newScript.textContent = oldScript.textContent;
                oldScript.parentNode.replaceChild(newScript, oldScript);
            });

            // Update sidebar active nav indicator
            updateSidebarActive(url);

            // Move the new page's trail up into the header
            syncHeaderBreadcrumb();

            // Restore sidebar scroll in case content reflow affected it
            var sidebarEl = document.getElementById('sidebar-aside');
            if (sidebarEl) {
                var saved = null;
                try { saved = window.localStorage.getItem('sidebar_scroll_top'); } catch (_) {}
                if (saved) sidebarEl.scrollTop = parseInt(saved, 10) || 0;
            }
        }

        function showContent(html, url) {
            // The full-page user profile lives outside #main-content, so a
            // section change would otherwise leave it sitting on top of the new
            // page. Ask it to close itself (and hand back the content slot it
            // borrowed) before the swap.
            if (typeof window.closeUserProfilePage === 'function') {
                try { window.closeUserProfilePage() } catch (_) {}
            }
            mainContent.innerHTML = html;
            mainContent.style.opacity = '1';
            window.scrollTo(0, 0);
            history.pushState(null, '', url);
            afterContentSwap(url);
        }

        // Expose SPA navigation globally for non-sidebar links (notifications, Start actions, etc.)
        window.navigateSpa = function (url) {
            url = normalizeUrl(url);

            if (url === normalizeUrl(window.location.href)) {
                updateSidebarActive(url);
                return;
            }

            // Cache hit - show shell instantly, re-run scripts (fresh data fills skeletons)
            if (shellCache[url] !== undefined) {
                var t1 = ++navToken;
                showContent(shellCache[url], url);
                return;
            }
            if (legacyCache[url] !== undefined) {
                var t2 = ++navToken;
                // LRU re-insert so recently used legacy pages survive eviction
                var legacyHtml = legacyCache[url];
                delete legacyCache[url];
                legacyCache[url] = legacyHtml;
                showContent(legacyHtml, url);
                return;
            }

            var token = ++navToken;
            mainContent.style.opacity = '0.4';
            mainContent.style.transition = 'opacity 0.15s';

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    if (token !== navToken) return; // stale response from an older navigation

                    var parser = new DOMParser();
                    var doc = parser.parseFromString(html, 'text/html');
                    var newContent = doc.getElementById('main-content');
                    if (!newContent) {
                        window.location.href = url;
                        return;
                    }
                    var newHtml = newContent.innerHTML;
                    var isShellSafe = newContent.getAttribute('data-shell-safe') === '1';

                    if (isShellSafe) {
                        // Server renders skeletons only; cache the shell for the whole session
                        shellCache[url] = newHtml;
                    } else {
                        // Legacy page: keep a small cache to bound staleness
                        legacyCache[url] = newHtml;
                        var keys = Object.keys(legacyCache);
                        if (keys.length > legacyMaxSize) {
                            delete legacyCache[keys[0]];
                        }
                    }

                    showContent(newHtml, url);
                })
                .catch(function () {
                    window.location.href = url;
                });
        };

        document.addEventListener('click', function (e) {
            var a = e.target.closest('a');
            if (!a) return;
            // Intercept sidebar nav links OR links with data-spa-nav attribute
            var isSidebar = !!a.closest('#sidebar-aside nav');
            var isSpaNav = a.getAttribute('data-spa-nav') === '1';
            if (!isSidebar && !isSpaNav) return;
            // Skip external links, download links, etc.
            if (a.target === '_blank' || a.hasAttribute('download') || a.getAttribute('rel') === 'external') return;
            // Skip if modifier held
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

            var href = a.getAttribute('href');
            if (!href || href === '#' || href.startsWith('javascript:') || href.startsWith('http') && !href.startsWith(window.location.origin)) return;

            e.preventDefault();

            window.navigateSpa(href);
        });

        // Handle back/forward browser navigation
        window.addEventListener('popstate', function () {
            window.location.reload();
        });

        // First paint: the initial page (and its trail) is server-rendered, so
        // move it up once. Later navigations go through afterContentSwap().
        syncHeaderBreadcrumb();
    })();
    </script>

    <div id="toast-container"></div>

    <script>
    function showToast(message, type) {
        if (!message) return
        type = type || 'success'
        var container = document.getElementById('toast-container')
        if (!container) return

        var icons = {
            success: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
            error: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
            info: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
        }

        var toast = document.createElement('div')
        toast.className = 'toast toast-' + type
        toast.innerHTML =
            (icons[type] || icons.info) +
            '<span>' + String(message).replace(/</g, '&lt;') + '</span>' +
            '<span class="toast-close" onclick="this.parentElement.classList.add(\'hide\');setTimeout(function(){this.parentElement.remove()}.bind(this),300)"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></span>'

        container.appendChild(toast)

        // Trigger slide-in
        requestAnimationFrame(function () {
            toast.classList.add('show')
        })

        // Auto-dismiss after 4s
        var dismissTimer = setTimeout(function () {
            dismissToast(toast)
        }, 4000)

        // Remove on click
        toast.addEventListener('click', function (e) {
            if (e.target.closest('.toast-close')) return
            clearTimeout(dismissTimer)
            dismissToast(toast)
        })
    }

    function dismissToast(el) {
        if (!el || el.classList.contains('hide')) return
        el.classList.remove('show')
        el.classList.add('hide')
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el) }, 350)
    }
    </script>
</body>
</html>
