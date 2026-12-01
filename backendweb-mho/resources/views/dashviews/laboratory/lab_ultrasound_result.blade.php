<div class="space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ url('/dashboard/laboratory?role=laboratory&section=results') }}"
                data-spa-nav="1"
                class="flex items-center justify-center w-8 h-8 transition-colors bg-white border rounded-lg border-slate-200 text-slate-500 hover:border-green-400 hover:text-green-600">
                    <x-lucide-arrow-left class="w-4 h-4" />
                </a>
                <div>
                    <h1 class="mb-1 text-2xl font-semibold text-slate-900">Ultrasound Result</h1>
                    <p class="text-sm text-slate-500" id="labUsResSubtitle">Upload ultrasound images and encode the diagnosis.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="labUsResPrintBtn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 text-[0.72rem] font-semibold hover:border-green-400 hover:text-green-600 transition-colors">
                    <x-lucide-printer class="w-3.5 h-3.5" />
                    Print
                </button>

                <button type="button" id="labUsResEditBtn" class="hidden inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 text-white text-[0.72rem] font-semibold hover:bg-amber-600 transition-colors shadow-sm">
                    <x-lucide-pencil class="w-3.5 h-3.5" />
                    Edit Result
                </button>

                <button type="button" id="labUsResSaveBtn" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-green-600 text-white text-[0.72rem] font-semibold hover:bg-green-700 transition-colors shadow-sm">
                    <x-lucide-save class="w-3.5 h-3.5" />
                    <span id="labUsResSaveBtnLabel">Save Result</span>
                </button>
            </div>
        </div>

        {{-- ══════════ TABS + PANELS WRAPPER ══════════ --}}
        <div>

        {{-- ── Top-level tabs: Ultrasound Result / Supplies Used ── --}}
        <div class="flex overflow-hidden border rounded-t-2xl border-slate-200">
            <button type="button" id="labUsResMainTabResult"
                class="flex-1 px-5 py-3 text-sm font-semibold text-white transition-colors bg-green-600">
                Ultrasound Result
            </button>
            <button type="button" id="labUsResMainTabSupplies"
                class="flex-1 px-5 py-3 text-sm font-semibold text-green-700 transition-colors bg-white border-l border-slate-200">
                Supplies Used
            </button>
        </div>

        {{-- ══════════════════ PANEL 1: ULTRASOUND RESULT ══════════════════ --}}
        <div id="labUsResPanelResult" class="space-y-6">

            {{-- Patient Information --}}
            <div class="overflow-hidden bg-white border shadow-xl border-line rounded-2xl">
                <div class="flex items-center gap-3 px-6 py-5 border-b border-line bg-gradient-to-r from-blue-50/60 to-white">
                    <div class="flex items-center justify-center w-10 h-10 text-blue-600 border border-blue-100 rounded-xl bg-blue-50">
                        <x-lucide-user class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-slate-800">Patient Information</h2>
                        <p class="text-[0.78rem] text-slate-500 mt-0.5">Details for this ultrasound exam</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-6 p-6 sm:grid-cols-3 lg:grid-cols-4">
                    <div><p class="text-[0.68rem] font-semibold uppercase tracking-widest text-slate-400 mb-1.5">Patient ID</p><p class="text-base font-bold text-slate-800" id="labUsResPatientId">-</p></div>
                    <div><p class="text-[0.68rem] font-semibold uppercase tracking-widest text-slate-400 mb-1.5">Date of Birth</p><p class="text-base font-bold text-slate-800" id="labUsResDob">-</p></div>
                    <div><p class="text-[0.68rem] font-semibold uppercase tracking-widest text-slate-400 mb-1.5">Gender</p><p class="text-base font-bold capitalize text-slate-800" id="labUsResGender">-</p></div>
                    <div><p class="text-[0.68rem] font-semibold uppercase tracking-widest text-slate-400 mb-1.5">Exam Date</p><p class="text-base font-bold text-slate-800" id="labUsResExamDate">-</p></div>
                    <div><p class="text-[0.68rem] font-semibold uppercase tracking-widest text-slate-400 mb-1.5">Address</p><p class="text-base font-bold text-slate-800" id="labUsResAddress">-</p></div>
                    <div><p class="text-[0.68rem] font-semibold uppercase tracking-widest text-slate-400 mb-1.5">Physician</p><p class="text-base font-bold text-slate-800" id="labUsResPhysician">-</p></div>
                </div>
            </div>

            {{-- Ultrasound Images --}}
            <div class="overflow-hidden bg-white border shadow-xl border-line rounded-2xl">
                <div class="flex items-center justify-between gap-3 px-6 py-5 border-b border-line">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center w-10 h-10 text-blue-600 border border-blue-100 rounded-xl bg-blue-50">
                            <x-lucide-image class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold tracking-tight text-slate-800">Ultrasound Images</h2>
                            <p class="text-[0.78rem] text-slate-500 mt-0.5">Click an image to preview</p>
                        </div>
                    </div>
                    <label id="labUsResUploadLabel" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors cursor-pointer">
                        <x-lucide-upload class="w-4 h-4" />
                        Upload Image
                        <input type="file" id="labUsResFileInput" accept="image/*" multiple class="hidden">
                    </label>
                </div>
                <div class="p-6">
                    <div id="labUsResImageGrid" class="grid grid-cols-3 gap-4">
                        <div class="py-16 text-center border-2 border-dashed col-span-full border-slate-200 rounded-2xl">
                            <div class="flex flex-col items-center gap-2">
                                <div class="flex items-center justify-center w-16 h-16 rounded-full bg-slate-50 text-slate-300">
                                    <x-lucide-image class="w-8 h-8" />
                                </div>
                                <p class="text-slate-400 text-[0.85rem] font-medium">No ultrasound images uploaded</p>
                                <p class="text-slate-400 text-[0.75rem]">Uploaded images will appear here once the backend is connected.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Diagnosis --}}
            <div class="overflow-hidden bg-white border shadow-xl border-line rounded-2xl">
                <div class="flex items-center gap-3 px-6 py-5 border-b border-line bg-gradient-to-r from-emerald-50/60 to-white">
                    <div class="flex items-center justify-center w-10 h-10 border rounded-xl bg-emerald-50 border-emerald-100 text-emerald-600">
                        <x-lucide-activity class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-slate-800">Sonographer Report</h2>
                        <p class="text-[0.78rem] text-slate-500 mt-0.5">Ultrasound findings</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-3">
                    <label class="flex flex-col">
                        <span class="flex items-center gap-1.5 text-[0.75rem] font-semibold text-emerald-600 uppercase tracking-wide">
                            <x-lucide-search class="w-3.5 h-3.5" />
                            Findings
                        </span>
                        <textarea class="labUsResInput mt-1.5 w-full h-72 rounded-xl border border-slate-200 px-3 py-2.5 text-sm leading-relaxed focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none resize-none" placeholder="Findings..."></textarea>
                    </label>
                    <label class="flex flex-col">
                        <span class="flex items-center gap-1.5 text-[0.75rem] font-semibold text-emerald-600 uppercase tracking-wide">
                            <x-lucide-lightbulb class="w-3.5 h-3.5" />
                            Impression
                        </span>
                        <textarea class="labUsResInput mt-1.5 w-full h-72 rounded-xl border border-slate-200 px-3 py-2.5 text-sm leading-relaxed focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none resize-none" placeholder="Overall impression..."></textarea>
                    </label>
                    <label class="flex flex-col">
                        <span class="flex items-center gap-1.5 text-[0.75rem] font-semibold text-emerald-600 uppercase tracking-wide">
                            <x-lucide-message-circle class="w-3.5 h-3.5" />
                            Remarks
                        </span>
                        <textarea class="labUsResInput mt-1.5 w-full h-72 rounded-xl border border-slate-200 px-3 py-2.5 text-sm leading-relaxed focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none resize-none" placeholder="Optional remarks..."></textarea>
                    </label>
                </div>
            </div>

        </div>
        {{-- ══════════════════ END PANEL 1 ══════════════════ --}}

        {{-- ══════════════════ PANEL 2: SUPPLIES USED ══════════════════ --}}
        <div id="labUsResPanelSupplies" class="hidden space-y-6">
            <div class="overflow-hidden bg-white border shadow-xl border-line rounded-2xl">

                {{-- Patient info --}}
                <div class="grid grid-cols-2 gap-4 px-6 py-4 border-b border-line sm:grid-cols-3 lg:grid-cols-5">
                    <div>
                        <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Patient ID</p>
                        <p class="text-sm font-bold text-slate-800" id="labUsResSuppliesPatientId">-</p>
                    </div>
                    <div>
                        <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Date of Birth</p>
                        <p class="text-sm font-bold text-slate-800" id="labUsResSuppliesDob">-</p>
                    </div>
                    <div>
                        <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Gender</p>
                        <p class="text-sm font-bold capitalize text-slate-800" id="labUsResSuppliesGender">-</p>
                    </div>
                    <div>
                        <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Exam Date</p>
                        <p class="text-sm font-bold text-slate-800" id="labUsResSuppliesExamDate">-</p>
                    </div>
                    <div>
                        <p class="text-[0.62rem] font-semibold uppercase tracking-widest text-slate-400 mb-1">Address</p>
                        <p class="text-sm font-bold text-slate-800" id="labUsResSuppliesAddress">-</p>
                    </div>
                </div>

                {{-- Supplies list --}}
                <div class="px-6 py-5 border-t border-slate-200/70">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Supplies used</p>
                            <p class="text-[0.72rem] text-slate-500">Enter the supplies and quantity used during this service. <span class="text-red-500">Required before you can save the result.</span></p>
                        </div>
                        <button type="button" id="labUsResSuppliesAddRow"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-green-200 bg-white text-green-700 text-[0.72rem] font-semibold hover:bg-green-50 transition-colors flex-shrink-0">
                            <x-lucide-plus class="w-3.5 h-3.5" />
                            Add More Item
                        </button>
                    </div>

                    <div id="labUsResSuppliesRows" class="space-y-4"></div>
                </div>

                {{-- Reason + reference --}}
                <div class="px-6 py-5 border-t border-slate-200/70">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="labUsResSuppliesReason" class="block mb-1 text-[0.7rem] text-slate-500">Reason <span class="text-red-500">*</span></label>
                            <select id="labUsResSuppliesReason" class="w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none focus:border-green-400 focus:ring-2 focus:ring-green-100">
                                <option value="Used for Ultrasound Examination">Used for Ultrasound Examination</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label for="labUsResSuppliesRef" class="block mb-1 text-[0.7rem] text-slate-500">Reference number</label>
                            <input id="labUsResSuppliesRef" type="text" maxlength="100" class="w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none placeholder:text-slate-400 focus:border-green-400 focus:ring-2 focus:ring-green-100" placeholder="e.g. AUTO-OUT-2026-001">
                        </div>
                        <div id="labUsResSuppliesReasonOtherWrap" class="hidden sm:col-span-2">
                            <label for="labUsResSuppliesReasonOther" class="block mb-1 text-[0.7rem] text-slate-500">Specify reason</label>
                            <input id="labUsResSuppliesReasonOther" type="text" maxlength="500" class="w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none placeholder:text-slate-400 focus:border-green-400 focus:ring-2 focus:ring-green-100" placeholder="Please specify the reason">
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-end gap-3 px-6 py-5 border-t border-slate-200/70">
                    <button type="button" id="labUsResSuppliesCancel" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Result</button>
                </div>
            </div>
        </div>
        {{-- ══════════════════ END PANEL 2 ══════════════════ --}}

        </div>

    </div>

    {{-- ── Lightbox ── --}}
    <div id="labUsResLightbox" class="hidden fixed inset-0 z-[90] bg-black/85 items-center justify-center p-6">
        <button type="button" id="labUsResLightboxClose" class="absolute flex items-center justify-center text-white rounded-full top-4 right-4 w-9 h-9 bg-white/10 hover:bg-white/20">
            <x-lucide-x class="w-5 h-5" />
        </button>
        <img id="labUsResLightboxImg" src="" alt="Ultrasound preview" class="object-contain max-w-full max-h-full shadow-2xl rounded-xl">
    </div>

    <style>
        #labUsResPanelResult > div:first-child,
        #labUsResPanelSupplies > div:first-child {
            border-top-left-radius: 0;
            border-top-right-radius: 0;
            border-top-width: 0;
        }

        #labUsResImageGrid .xr-img-frame {
            position: relative;
            width: 100%;
            height: 430px;
            background-color: #0f172a;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: zoom-in;
            border: 1px solid #e2e8f0;
        }
        #labUsResImageGrid .xr-img-frame img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }
        #labUsResImageGrid .xr-img-remove {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            background: rgba(0,0,0,0.65);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.15s;
        }
        #labUsResImageGrid .xr-img-frame:hover .xr-img-remove {
            opacity: 1;
        }
        #labUsResImageGrid.is-readonly .xr-img-remove {
            display: none;
        }
        .labUsResInput[readonly] {
            background-color: #F8FAFC;
            color: #334155;
            cursor: not-allowed;
        }
    </style>

    <script>
    (function () {
        var fileInput = document.getElementById('labUsResFileInput')
        var uploadLabel = document.getElementById('labUsResUploadLabel')
        var grid = document.getElementById('labUsResImageGrid')
        var lightbox = document.getElementById('labUsResLightbox')
        var lightboxImg = document.getElementById('labUsResLightboxImg')
        var lightboxClose = document.getElementById('labUsResLightboxClose')
        var printBtn = document.getElementById('labUsResPrintBtn')
        var saveBtn = document.getElementById('labUsResSaveBtn')
        var saveBtnLabel = document.getElementById('labUsResSaveBtnLabel')
        var editBtn = document.getElementById('labUsResEditBtn')
        var subtitle = document.getElementById('labUsResSubtitle')

        var files = []
        var isReadOnly = false

        // Supplies previously saved WITH this result.
        var savedSupplies = null

        // Supplies defined on the SERVICE itself (from admin panel).
        var serviceDefaultSupplies = null
        var serviceFetchPromise = null

        // ══════ Top-level tabs ══════
        var mainTabResult = document.getElementById('labUsResMainTabResult')
        var mainTabSupplies = document.getElementById('labUsResMainTabSupplies')
        var panelResult = document.getElementById('labUsResPanelResult')
        var panelSupplies = document.getElementById('labUsResPanelSupplies')

        function setMainTab(tab) {
            var onResult = tab === 'result'
            if (panelResult) panelResult.classList.toggle('hidden', !onResult)
            if (panelSupplies) panelSupplies.classList.toggle('hidden', onResult)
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

        function getParam(k) {
            var m = window.location.search.match(new RegExp('[?&]' + k + '=([^&]+)'))
            return m ? decodeURIComponent(m[1]) : null
        }

        function renderGrid() {
            if (!grid) return
            if (!files.length) {
                grid.innerHTML = '<div class="py-16 text-center border-2 border-dashed col-span-full border-slate-200 rounded-2xl">' +
                    '<div class="flex flex-col items-center gap-2">' +
                    '<div class="flex items-center justify-center w-16 h-16 rounded-full bg-slate-50 text-slate-300"><svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg></div>' +
                    '<p class="text-slate-400 text-[0.85rem] font-medium">No ultrasound images uploaded</p>' +
                    '<p class="text-slate-400 text-[0.75rem]">Uploaded images will appear here once the backend is connected.</p></div></div>'
                return
            }
            var html = ''
            files.forEach(function (f, i) {
                html += '<div class="xr-img-frame" data-img-index="' + i + '">' +
                    '<img src="' + f.url + '" alt="Ultrasound ' + (i + 1) + '">' +
                    (isReadOnly ? '' :
                        '<button type="button" class="xr-img-remove" data-remove-index="' + i + '">' +
                        '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>') +
                    '</div>'
            })
            grid.innerHTML = html

            grid.querySelectorAll('[data-img-index]').forEach(function (el) {
                el.addEventListener('click', function () {
                    var img = files[Number(this.getAttribute('data-img-index'))]
                    if (img && lightbox && lightboxImg) {
                        lightboxImg.src = img.url
                        lightbox.classList.remove('hidden')
                        lightbox.classList.add('flex')
                    }
                })
            })
            grid.querySelectorAll('[data-remove-index]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    files.splice(Number(this.getAttribute('data-remove-index')), 1)
                    renderGrid()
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
                    renderGrid()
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

        // Print - the print route sits behind auth:sanctum, so the printable HTML is
        // fetched with the bearer token and injected into a hidden iframe as srcdoc.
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

                    var oldFrame = document.getElementById('labUsResPrintFrame')
                    if (oldFrame) oldFrame.remove()

                    var frame = document.createElement('iframe')
                    frame.id = 'labUsResPrintFrame'
                    frame.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;'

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

        function collectFindings() {
            var fields = {}
            document.querySelectorAll('.labUsResInput').forEach(function (input) {
                var label = input.closest('label')
                var key = label ? label.querySelector('span').textContent.trim() : 'field'
                fields[key] = input.value
            })
            return fields
        }

        function setReadOnlyMode(readOnly) {
            isReadOnly = readOnly
            document.querySelectorAll('.labUsResInput').forEach(function (input) {
                if (readOnly) {
                    input.setAttribute('readonly', 'readonly')
                } else {
                    input.removeAttribute('readonly')
                }
            })
            if (uploadLabel) uploadLabel.style.display = readOnly ? 'none' : ''
            if (saveBtn) saveBtn.classList.toggle('hidden', readOnly)
            if (editBtn) editBtn.classList.toggle('hidden', !readOnly)
            if (subtitle) {
                subtitle.textContent = readOnly
                    ? 'Viewing completed ultrasound result (read-only).'
                    : 'Upload ultrasound images and encode the diagnosis.'
            }
            if (grid) grid.classList.toggle('is-readonly', readOnly)
            renderGrid()
        }

        if (editBtn) editBtn.addEventListener('click', function () {
            setReadOnlyMode(false)
            if (typeof window.showToast === 'function') window.showToast('You can now edit this result.', 'info')
        })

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

            var labRequestId = getParam('view') || getParam('id')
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

            var fields = collectFindings()

            var payload = {
                result_data: JSON.stringify({
                    exam_type: 'ultrasound',
                    images: files.map(function (f) { return f.url }),
                    fields: fields,
                    supplies: supplyRows.map(function (r) {
                        return {
                            inventory_id: r.inventory_id, name: r.name, unit: r.unit, quantity: r.quantity,
                            entered_qty: r.entered, entered_unit: r.enteredUnit
                        }
                    })
                }),
                findings: fields['Impression'] || '',
            }

            setSaving(true)

            window.apiFetch('/laboratory/results/' + labRequestId, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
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
                var allOk = results.every(function (res) { return res && res.ok === true })

                // Item stock changed on the server: force a fresh load next time.
                inventoryItemsLoaded = false

                if (allOk) {
                    if (typeof window.showToast === 'function') {
                        window.showToast(
                            (supplyDelta.length || packTx.length)
                                ? 'Ultrasound result saved and supplies recorded successfully!'
                                : 'Ultrasound result updated successfully!',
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
                    if (typeof window.showToast === 'function') window.showToast('Result was saved, but some supplies failed to record. Please check stock levels.', 'error')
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

        function populateSavedResult(d) {
            if (!d) return

            var resultData = null
            if (d.result_data) {
                try {
                    resultData = typeof d.result_data === 'string' ? JSON.parse(d.result_data) : d.result_data
                } catch (e) {
                    resultData = null
                }
            }

            if (resultData) {
                if (Array.isArray(resultData.images)) {
                    files = resultData.images.map(function (url) { return { url: url } })
                }
                if (resultData.fields) {
                    document.querySelectorAll('.labUsResInput').forEach(function (input) {
                        var label = input.closest('label')
                        var key = label ? label.querySelector('span').textContent.trim() : null
                        if (key && resultData.fields[key] != null) input.value = resultData.fields[key]
                    })
                }

                if (Array.isArray(resultData.supplies)) {
                    savedSupplies = resultData.supplies
                } else if (resultData.fields) {
                    savedSupplies = []
                }

                renderGrid()
            }

            var alreadyCompleted = (d.status && ['released', 'verified', 'archived'].includes(String(d.status).toLowerCase())) || !!d.result_data
            if (alreadyCompleted) setReadOnlyMode(true)
        }

        var labRequestId = getParam('view') || getParam('id')

        if (labRequestId && typeof window.fetchDashboardData === 'function') {
            window.fetchDashboardData('ultrasound-result', { view: labRequestId })
                .then(function (payload) {
                    var d = (payload && payload.data) ? payload.data : {}
                    var set = function (id, v) { var el = document.getElementById(id); if (el) el.textContent = String(v == null ? '-' : v) }
                    set('labUsResPatientId', d.patient_id)
                    set('labUsResDob', d.dob)
                    set('labUsResGender', d.gender)
                    set('labUsResExamDate', d.exam_date)
                    set('labUsResBarangay', d.barangay_name)
                    set('labUsResAddress', d.address)
                    set('labUsResPhysician', d.physician)

                    set('labUsResSuppliesPatientId', d.patient_id)
                    set('labUsResSuppliesDob', d.dob)
                    set('labUsResSuppliesGender', d.gender)
                    set('labUsResSuppliesExamDate', d.exam_date)
                    set('labUsResSuppliesAddress', d.address)

                    // Fetch the SERVICE's default_supplies so a brand-new result
                    // can pre-populate the Supplies Used tab.
                    var svcId = d.service_id ?? d.serviceId ?? (d.service && d.service.service_id) ?? null
                    if (svcId) {
                        serviceFetchPromise = window.apiFetch('/api/services/' + encodeURIComponent(svcId), { method: 'GET' })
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

                    populateSavedResult(d)

                    // Pre-load + seed supply rows so clicking Edit already has them.
                    if ((savedSupplies && savedSupplies.length) || svcId) {
                        loadInventoryItemsForSupplies()
                    }
                })
                .catch(function () { /* silent */ })
        }

        // ══════════════════════════════════════════════════════════════
        // SUPPLIES USED
        // ══════════════════════════════════════════════════════════════
        var suppliesRowsBody = document.getElementById('labUsResSuppliesRows')
        var suppliesAddRowBtn = document.getElementById('labUsResSuppliesAddRow')
        var suppliesReasonSelect = document.getElementById('labUsResSuppliesReason')
        var suppliesReasonOtherWrap = document.getElementById('labUsResSuppliesReasonOtherWrap')
        var suppliesReasonOther = document.getElementById('labUsResSuppliesReasonOther')
        var suppliesRef = document.getElementById('labUsResSuppliesRef')
        var suppliesCancelBtn = document.getElementById('labUsResSuppliesCancel')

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
        // PACK CALCULATION (same formula as the backend and the lab result page)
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

            // Priority 1: supplies saved WITH this result.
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

            // Priority 2: the SERVICE's default supplies (from admin panel).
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

            // Fallback: one empty row.
            addSupplyRow()
        }

        function loadInventoryItemsForSupplies() {
            var doSeed = function () {
                if (!suppliesRowsBody.querySelector('.labUsResSupplyRow')) {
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
                        document.querySelectorAll('.labUsResSupplyItemSelect').forEach(function (sel) {
                            sel.innerHTML = '<option value="">Could not load items</option>'
                        })
                        doSeed()
                        if (typeof window.showToast === 'function') window.showToast('Could not load inventory items.', 'error')
                    })
            }

            // Wait for the service fetch first, so default_supplies are available
            // before we seed rows for a brand-new result.
            if (serviceFetchPromise && !serviceDefaultSupplies) {
                serviceFetchPromise.finally(proceedWithSeed)
            } else {
                proceedWithSeed()
            }
        }

        function selectedItemIds(exceptSelect) {
            var ids = {}
            suppliesRowsBody.querySelectorAll('.labUsResSupplyItemSelect').forEach(function (sel) {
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
            suppliesRowsBody.querySelectorAll('.labUsResSupplyItemSelect').forEach(function (sel) {
                var row = sel.closest('.labUsResSupplyRow')
                var preset = row ? row.getAttribute('data-preset-inventory-id') : null
                populateItemSelect(sel, sel.value || preset)
            })
        }

        function syncUnitForRow(row, mode) {
            if (!row) return
            var select = row.querySelector('.labUsResSupplyItemSelect')
            var unitSel = row.querySelector('.labUsResSupplyUnitSelect')
            var packBox = row.querySelector('.labUsResSupplyPack')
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
            var select = row.querySelector('.labUsResSupplyItemSelect')
            var qtyInput = row.querySelector('.labUsResSupplyQty')
            var unitSel = row.querySelector('.labUsResSupplyUnitSelect')
            var packBox = row.querySelector('.labUsResSupplyPack')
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
            suppliesRowsBody.querySelectorAll('.labUsResSupplyRow').forEach(function (row) {
                var presetUnit = row.getAttribute('data-preset-unit')
                row.removeAttribute('data-preset-unit')
                syncUnitForRow(row, presetUnit)
            })
        }

        function addSupplyRow(preset) {
            supplyRowCount++
            var fieldCls = 'w-full px-3 py-2.5 text-[0.8rem] rounded-lg border border-slate-200 bg-white text-slate-800 outline-none placeholder:text-slate-400 focus:border-green-400 focus:ring-2 focus:ring-green-100'
            var labelCls = 'block mb-1 text-[0.7rem] text-slate-500'
            var qtyVal = (preset && preset.quantity != null) ? preset.quantity : 1

            var row = document.createElement('div')
            row.className = 'labUsResSupplyRow grid grid-cols-1 gap-4 pb-4 border-b sm:grid-cols-12 sm:items-end border-slate-200/70 last:border-b-0 last:pb-0'
            row.setAttribute('data-row-id', 'supplyRow' + supplyRowCount)
            if (preset && preset.inventory_id != null) {
                row.setAttribute('data-preset-inventory-id', String(preset.inventory_id))
            }
            if (preset && preset.unitMode) {
                row.setAttribute('data-preset-unit', String(preset.unitMode))
            }
            row.innerHTML =
                '<div class="sm:col-span-4">' +
                    '<label class="' + labelCls + '">Supply item</label>' +
                    '<select class="labUsResSupplyItemSelect ' + fieldCls + '">' +
                        '<option value="">Loading items...</option>' +
                    '</select>' +
                '</div>' +
                '<div class="sm:col-span-2">' +
                    '<label class="' + labelCls + '">Quantity</label>' +
                    '<input type="number" min="1" step="1" value="' + escapeHtml(qtyVal) + '" class="labUsResSupplyQty ' + fieldCls + '">' +
                '</div>' +
                '<div class="sm:col-span-2">' +
                    '<label class="' + labelCls + '">Quantity per pack</label>' +
                    '<div class="labUsResSupplyPack flex items-center h-[42px] px-3 text-[0.8rem] rounded-lg border border-slate-200 bg-slate-100 text-slate-600">-</div>' +
                '</div>' +
                '<div class="sm:col-span-2">' +
                    '<label class="' + labelCls + '">Unit</label>' +
                    '<select class="labUsResSupplyUnitSelect ' + fieldCls + '">' +
                        '<option value="base">-</option>' +
                    '</select>' +
                '</div>' +
                '<div class="flex sm:col-span-2 sm:justify-end">' +
                    '<button type="button" aria-label="Remove item" class="labUsResSupplyRemove inline-flex items-center justify-center h-10 px-4 mb-px rounded-lg border border-rose-200 bg-white text-[0.78rem] font-semibold text-rose-600 hover:bg-rose-50 hover:border-rose-300 transition-colors">Remove</button>' +
                '</div>'
            suppliesRowsBody.appendChild(row)

            var select = row.querySelector('.labUsResSupplyItemSelect')
            if (inventoryItemsLoaded) {
                populateItemSelect(select, preset && preset.inventory_id)
                var presetUnit = row.getAttribute('data-preset-unit')
                row.removeAttribute('data-preset-unit')
                syncUnitForRow(row, presetUnit)
                refreshItemSelects()
            }

            select.addEventListener('change', function () {
                syncUnitForRow(row, 'base')
                refreshItemSelects()
            })

            row.querySelector('.labUsResSupplyQty').addEventListener('input', function () { updatePackPreview(row) })
            row.querySelector('.labUsResSupplyUnitSelect').addEventListener('change', function () { updatePackPreview(row) })

            row.querySelector('.labUsResSupplyRemove').addEventListener('click', function () {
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
            suppliesRowsBody.querySelectorAll('.labUsResSupplyRow').forEach(function (row) {
                var select = row.querySelector('.labUsResSupplyItemSelect')
                var qtyInput = row.querySelector('.labUsResSupplyQty')
                var unitSel = row.querySelector('.labUsResSupplyUnitSelect')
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