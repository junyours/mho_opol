<div id="labVdRoot" class="flex flex-col h-full bg-slate-50 text-slate-800">
    <div class="flex items-center justify-between gap-3 p-4 mb-4 shrink-0" id="topNavArea">
        <div class="flex items-center gap-3">
            <a href="#" id="labVdBack" data-spa-nav="1"
               class="flex items-center justify-center w-8 h-8 transition-colors bg-white border rounded-lg border-slate-200 text-slate-500 hover:border-emerald-400 hover:text-emerald-600">
                <x-lucide-arrow-left class="w-4 h-4" />
            </a>
            <div>
                <h1 class="mb-1 text-xl font-semibold text-slate-900" id="labVdTitle">Service Details</h1>
                <p class="text-xs text-slate-500" id="labVdSub">Result details for this service</p>
            </div>
        </div>
        <div id="labVdTopPrintSlot"></div>
    </div>

    <div id="labVdContent" class="flex-1 w-full min-h-0 overflow-y-auto">
        <div class="flex items-center justify-center h-full">
            <p class="text-[0.8rem] text-slate-400 text-center py-8">Loading…</p>
        </div>
    </div>
</div>

<!-- Lightbox for full image preview -->
<div id="labVdImgLightbox" class="hidden fixed inset-0 z-[95] bg-black/85 items-center justify-center p-6">
    <button type="button" id="labVdImgLightboxClose" class="absolute flex items-center justify-center text-white transition rounded-full top-4 right-4 w-9 h-9 bg-white/10 hover:bg-white/20">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
    <img id="labVdImgLightboxImg" src="" alt="Result image preview" class="object-contain max-w-full max-h-full shadow-2xl rounded-xl">
</div>

<!-- Slide-in Modal for Findings / Impression / Remarks -->
<div id="labVdResultModal" class="fixed inset-0 z-[100] hidden">
    <!-- Blurred Backdrop -->
    <div id="labVdResultBackdrop" class="absolute inset-0 transition-opacity duration-300 opacity-0 bg-slate-900/40 backdrop-blur-sm"></div>
    
    <!-- Slide-in Panel -->
    <div id="labVdResultPanel" class="absolute top-0 right-0 flex flex-col w-full h-full max-w-md transition-transform duration-300 ease-out transform translate-x-full bg-white shadow-2xl">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 shrink-0">
            <h3 class="text-sm font-bold tracking-wide text-slate-900">RADIOLOGY RESULT</h3>
            <button id="labVdResultClose" class="flex items-center justify-center w-8 h-8 transition-colors rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <!-- Modal Body (Scrollable) -->
        <div id="labVdResultBody" class="flex-1 p-5 space-y-4 overflow-y-auto custom-scrollbar">
            <!-- Content injected by JS -->
        </div>
    </div>
</div>

<script>
(function () {
    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
    }

    function toBullets(text) {
        if (!text) return []
        return String(text)
            .split(/(?<=[.!?])\s+|\n+/)
            .map(function (s) { return s.trim() })
            .filter(function (s) { return s.length > 0 })
    }

    function param(name) {
        var m = window.location.search.match(new RegExp('[?&]' + name + '=([^&]+)'))
        return m ? decodeURIComponent(m[1]) : ''
    }

    var viewId = param('view')
    var serviceIndex = param('service')

    var backEl = document.getElementById('labVdBack')
    if (backEl) {
        backEl.href = '{{ url('/dashboard/laboratory') }}?role=laboratory&section=records&view=' + encodeURIComponent(viewId)
    }

    var lightbox = document.getElementById('labVdImgLightbox')
    var lightboxImg = document.getElementById('labVdImgLightboxImg')
    var lightboxClose = document.getElementById('labVdImgLightboxClose')

    function openLightbox(url) {
        if (url && lightbox && lightboxImg) {
            lightboxImg.src = url
            lightbox.classList.remove('hidden')
            lightbox.classList.add('flex')
        }
    }
    if (lightboxClose) lightboxClose.addEventListener('click', function () {
        lightbox.classList.add('hidden'); lightbox.classList.remove('flex')
    })
    if (lightbox) lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) { lightbox.classList.add('hidden'); lightbox.classList.remove('flex') }
    })

    // ── Result Modal Logic ──
    var resultModal = document.getElementById('labVdResultModal')
    var resultBackdrop = document.getElementById('labVdResultBackdrop')
    var resultPanel = document.getElementById('labVdResultPanel')
    var resultClose = document.getElementById('labVdResultClose')
    var resultBody = document.getElementById('labVdResultBody')

    function openResultModal() {
        if (!resultModal) return
        resultModal.classList.remove('hidden')
        // Trigger reflow to ensure transition plays
        void resultModal.offsetWidth
        resultBackdrop.classList.remove('opacity-0')
        resultBackdrop.classList.add('opacity-100')
        resultPanel.classList.remove('translate-x-full')
        resultPanel.classList.add('translate-x-0')
        document.body.style.overflow = 'hidden'
    }

    function closeResultModal() {
        if (!resultModal) return
        resultBackdrop.classList.remove('opacity-100')
        resultBackdrop.classList.add('opacity-0')
        resultPanel.classList.remove('translate-x-0')
        resultPanel.classList.add('translate-x-full')
        document.body.style.overflow = ''
        setTimeout(function () {
            resultModal.classList.add('hidden')
        }, 300)
    }

    if (resultClose) resultClose.addEventListener('click', closeResultModal)
    if (resultBackdrop) resultBackdrop.addEventListener('click', closeResultModal)

    function pick(findings, aliases) {
        var keys = Object.keys(findings || {})
        for (var i = 0; i < keys.length; i++) {
            var k = keys[i].trim().toLowerCase()
            if (aliases.indexOf(k) !== -1) return { key: keys[i], value: findings[keys[i]] }
        }
        return null
    }

    function normalizeExamType(raw) {
        if (!raw) return null
        var t = String(raw).toLowerCase().trim()
        if (t.indexOf('cbc') !== -1 || t.indexOf('complete blood') !== -1 || t.indexOf('blood count') !== -1) return 'cbc'
        if (t.indexOf('urinal') !== -1 || t.indexOf('urine') !== -1) return 'urinalysis'
        if (t.indexOf('fecal') !== -1 || t.indexOf('stool') !== -1) return 'fecalysis'
        return null
    }

    var ICONS = {
        user: '<svg viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6 text-slate-400"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>',
        findings: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-emerald-600"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',
        impression: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-emerald-600"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',
        remarks: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-emerald-600"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>',
        download: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>',
        imagePlaceholder: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-slate-300"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>',
        print: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>'
    }

    if (!document.getElementById('labVdPrintStyle')) {
        var printStyle = document.createElement('style')
        printStyle.id = 'labVdPrintStyle'
        printStyle.innerHTML =
            '#labVdPrintArea, #labVdPrintArea * { border-color: #0f172a !important; }' +
            '@media print {' +
                'body * { visibility: hidden; }' +
                '#labVdPrintArea, #labVdPrintArea * { visibility: visible; }' +
                '#labVdPrintArea {' +
                    'position: absolute;' +
                    'left: 0;' +
                    'top: 0;' +
                    'width: 100%;' +
                    'margin: 0 !important;' +
                    'padding: 0 !important;' +
                '}' +
                '#topNavArea, #labVdImgLightbox, #labVdResultModal { display: none !important; }' +
                '#labVdPrintArea .rounded-2xl, #labVdPrintArea .rounded-xl {' +
                    'box-shadow: none !important;' +
                    'border: 1px solid #0f172a !important;' +
                '}' +
                '#labVdPrintArea h2 { font-size: 1.5rem !important; }' +
                '#labVdPrintArea h3 { font-size: 1.2rem !important; }' +
                '#labVdPrintArea p { font-size: 1rem !important; }' +
                '#labVdPrintArea table { font-size: 1rem !important; }' +
                '#labVdPrintArea th, #labVdPrintArea td { padding: 12px 16px !important; }' +
                '#labVdPrintArea img { max-width: 90px !important; }' +
            '}'
        document.head.appendChild(printStyle)
    }

    function valueBox(findings, field) {
        var v = findings ? findings[field] : null
        var display = (v == null || v === '') ? '-' : escapeHtml(v)
        var textClass = (v == null || v === '') ? 'text-slate-400' : 'text-slate-800'
        return '<div class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[0.78rem] ' + textClass + '">' + display + '</div>'
    }

    function twoColRow(label, findings, field, normal) {
        return '<tr>' +
            '<td class="px-3.5 py-2.5 font-medium text-slate-700 w-1/3">' + escapeHtml(label) + '</td>' +
            '<td class="px-3.5 py-2">' + valueBox(findings, field) + '</td>' +
            (normal != null ? '<td class="px-3.5 py-2.5 text-slate-500 text-[0.72rem] leading-snug">' + normal + '</td>' : '') +
            '</tr>'
    }

        function renderCbcTable(findings) {
        var html = '<div class="flex items-center justify-center gap-2 mb-5">' +
            '<h3 class="text-sm font-semibold text-slate-800 uppercase tracking-wide">COMPLETE BLOOD COUNT</h3></div>'

        // Main CBC table (matches the encode form exactly)
        html += '<div class="overflow-hidden border rounded-xl border-slate-200">' +
            '<table class="w-full text-[0.78rem]"><thead>' +
            '<tr class="bg-slate-100 border-b border-slate-200">' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3"></th>' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3">RESULT</th>' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3">NORMAL</th></tr></thead>' +
            '<tbody class="divide-y divide-slate-200">' +
            twoColRow('White Blood Cell (WBC)', findings, 'WBC Count', '5,000 – 10,000 cells/mm³') +
            twoColRow('Red Blood Cell (RBC)', findings, 'RBC Count', 'F: 4.0–5.5 x 10/L<br>M: 4.5–5.9 x 10/L') +
            twoColRow('Hemoglobin', findings, 'Hemoglobin', 'F: 11.7 – 14.5 g/dL<br>M: 13.7 – 16.7 g/dL') +
            twoColRow('Hematocrit', findings, 'Hematocrit', 'F: 36.1 – 44.3 vol%<br>M: 40.5 – 49.7 vol%') +
            twoColRow('Platelet Count', findings, 'Platelet Count', '150–450x10/L') +
            '</tbody></table></div>'

        // RED BLOOD CELL INDICES
        html += '<p class="text-[0.7rem] font-semibold text-slate-700 uppercase text-[0.75rem] tracking-wide mt-5 mb-2">RED BLOOD CELL INDICES</p>' +
            '<div class="overflow-hidden border rounded-xl border-slate-200">' +
            '<table class="w-full text-[0.78rem]"><thead>' +
            '<tr class="bg-slate-100 border-b border-slate-200">' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3"></th>' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3">RESULT</th>' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3">NORMAL</th></tr></thead>' +
            '<tbody class="divide-y divide-slate-200">' +
            twoColRow('Mean Cell Volume (MCV)', findings, 'MCV', '82–90 fL') +
            twoColRow('Mean Cell Hemoglobin (MCH)', findings, 'MCH', '27–31 pg') +
            twoColRow('Mean Cell Hemoglobin Concentration (MCHC)', findings, 'MCHC', '32–36 g/dL') +
            twoColRow('RDW-C', findings, 'RDW-C', '11–16 %') +
            '</tbody></table></div>'

        // DIFFERENTIAL COUNT
        html += '<p class="text-[0.7rem] font-semibold text-slate-700 uppercase text-[0.75rem] tracking-wide mt-5 mb-2">DIFFERENTIAL COUNT</p>' +
            '<div class="overflow-hidden border rounded-xl border-slate-200">' +
            '<table class="w-full text-[0.78rem]"><thead>' +
            '<tr class="bg-slate-100 border-b border-slate-200">' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3"></th>' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3">RESULT</th>' +
            '<th class="text-left px-4 py-3 font-semibold text-slate-700 w-1/3">NORMAL</th></tr></thead>' +
            '<tbody class="divide-y divide-slate-200">' +
            twoColRow('Neutrophils', findings, 'Neutrophils', '50.0–62.0%') +
            twoColRow('Lymphocytes', findings, 'Lymphocytes', '20.0–40.0%') +
            twoColRow('Monocytes', findings, 'Monocytes', '4.0–10.0%') +
            twoColRow('Eosinophils', findings, 'Eosinophils', '0.0–5.0%') +
            twoColRow('Basophils', findings, 'Basophils', '0.0–1.0%') +
            '</tbody></table></div>'

        return html
    }

    function renderFecalysisTable(findings) {
        var html = '<div class="flex items-center justify-center gap-2 mb-3">' +
            '<h3 class="text-sm font-semibold text-slate-800">FECALYSIS RESULT</h3></div>'

        html += '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">' +
            '<div><p class="text-[0.7rem] font-semibold text-slate-500 uppercase tracking-wide mb-2 text-center">Macroscopic Examination</p>' +
            '<div class="overflow-hidden border rounded-xl border-slate-200"><table class="w-full text-[0.78rem]"><tbody class="divide-y divide-line">' +
            twoColRow('COLOR', findings, 'Color') +
            twoColRow('CONSISTENCY', findings, 'Consistency') +
            '</tbody></table></div></div>' +

            '<div><p class="text-[0.7rem] font-semibold text-slate-500 uppercase tracking-wide mb-2 text-center">Microscopic Examination</p>' +
            '<div class="overflow-hidden border rounded-xl border-slate-200"><table class="w-full text-[0.78rem]"><tbody class="divide-y divide-line">' +
            twoColRow('PUS CELLS', findings, 'Pus Cells') +
            twoColRow('RED BLOOD CELLS', findings, 'Red Blood Cells') +
            twoColRow('BACTERIA', findings, 'Bacteria') +
            twoColRow('FAT GLOBULES', findings, 'Fat Globules') +
            twoColRow('AMOEBA', findings, 'Amoeba') +
            twoColRow('OVA EGG', findings, 'Ova Egg') +
            twoColRow('RESULT', findings, 'Result') +
            '</tbody></table></div></div>' +
            '</div>'

        return html
    }

    function renderUrinalysisTable(findings) {
        var html = '<div class="flex items-center justify-center gap-2 mb-3">' +
            '<h3 class="text-sm font-semibold text-slate-800">URINALYSIS RESULT</h3></div>'

        html += '<div class="overflow-hidden border rounded-xl border-slate-200"><table class="w-full text-[0.78rem]"><tbody class="divide-y divide-line">' +
            twoColRow('COLOR', findings, 'Color') +
            twoColRow('SP. GRAVITY', findings, 'Sp. Gravity') +
            twoColRow('REACTION', findings, 'Reaction') +
            twoColRow('SUGAR', findings, 'Sugar') +
            twoColRow('PROTEIN', findings, 'Protein') +
            twoColRow('TRANSPARENCY', findings, 'Transparency') +
            '</tbody></table></div>'

        html += '<p class="text-[0.7rem] font-semibold text-slate-500 uppercase tracking-wide mt-5 mb-2 text-center">Microscopic</p>' +
            '<div class="overflow-hidden border rounded-xl border-slate-200"><table class="w-full text-[0.78rem]"><tbody class="divide-y divide-line">' +
            twoColRow('PUS CELLS', findings, 'Pus Cells') +
            twoColRow('RBC', findings, 'RBC') +
            twoColRow('EPITHELIUM', findings, 'Epithelium') +
            twoColRow('BACTERIA', findings, 'Bacteria') +
            twoColRow('CRYSTAL', findings, 'Crystal') +
            twoColRow('MUCOUS THREADS', findings, 'Mucous Threads') +
            twoColRow('OTHERS', findings, 'Others') +
            '</tbody></table></div>'

        return html
    }

    function renderOtherTable(findings) {
        function testRow(label, field, unit, range) {
            return '<tr class="bg-white">' +
                '<td class="px-3.5 py-2.5 font-medium text-slate-700">' + escapeHtml(label) + '</td>' +
                '<td class="px-3.5 py-2">' + valueBox(findings, field) + '</td>' +
                '<td class="px-3.5 py-2 text-slate-600">' + unit + '</td>' +
                '<td class="px-3.5 py-2 text-slate-600">' + range + '</td>' +
                '</tr>'
        }

        var html = '<div class="flex items-center justify-center gap-2 mb-3">' +
            '<h3 class="text-sm font-semibold text-slate-800">LABORATORY RESULT</h3></div>'

        html += '<div class="overflow-hidden border rounded-xl border-slate-200"><table class="w-full text-[0.78rem]">' +
            '<thead><tr class="bg-sky-100 text-[0.7rem] font-semibold text-slate-700">' +
            '<th class="text-left px-3.5 py-2.5 w-[30%]">LAB TEST</th>' +
            '<th class="text-left px-3.5 py-2.5 w-[25%]">RESULTS</th>' +
            '<th class="text-left px-3.5 py-2.5 w-[20%]">UNIT</th>' +
            '<th class="text-left px-3.5 py-2.5 w-[25%]">REFERENCE RANGE</th></tr></thead>' +
            '<tbody class="divide-y divide-line">' +
            '<tr class="bg-white"><td class="px-3.5 py-2.5 font-semibold text-slate-800" colspan="4">LIPID PROFILE</td></tr>' +
            testRow('CHOLESTEROL', 'Cholesterol_Results', 'mg/dL', '150–200') +
            testRow('TRIGLYCERIDE', 'Triglyceride_Results', 'mg/dL', '30–150') +
            testRow('HDL-C', 'HDL-C_Results', 'mg/dL', '40–60') +
            testRow('LDL-C', 'LDL-C_Results', 'mg/dL', '&lt;150') +
            '</tbody></table></div>'

        return html
    }

    function renderGenericFindings(findings) {
        var keys = Object.keys(findings || {})
        if (!keys.length) {
            return '<div class="p-5 text-sm text-center bg-white border border-slate-200 rounded-2xl text-slate-400">No result details available for this service.</div>'
        }
        var html = '<div class="p-5 space-y-4 bg-white border border-slate-200 rounded-2xl">'
        keys.forEach(function (k) {
            var value = findings[k]
            var isFindings = k.trim().toLowerCase() === 'findings'
            html += '<div class="p-4 border rounded-xl bg-slate-50 border-line">' +
                '<p class="mb-2 text-xs font-semibold tracking-wide uppercase text-slate-500">' + escapeHtml(k) + '</p>'
            if (isFindings) {
                var bullets = toBullets(value)
                html += bullets.length
                    ? '<ul class="pl-4 space-y-1 list-disc">' + bullets.map(function (b) { return '<li class="text-sm leading-relaxed text-slate-700">' + escapeHtml(b) + '</li>' }).join('') + '</ul>'
                    : '<p class="text-sm text-slate-400">-</p>'
            } else {
                html += '<p class="text-sm leading-relaxed text-slate-700">' + (value ? escapeHtml(value) : '<span class="text-slate-400">-</span>') + '</p>'
            }
            html += '</div>'
        })
        html += '</div>'
        return html
    }

    function renderLabLayout(s) {
        var findings = s.findings || {}
        var type = normalizeExamType(s.name) || normalizeExamType(s.exam_type)

        var inner
        if (type === 'cbc') {
            inner = renderCbcTable(findings)
        } else if (type === 'fecalysis') {
            inner = renderFecalysisTable(findings)
        } else if (type === 'urinalysis') {
            inner = renderUrinalysisTable(findings)
        } else {
            var otherKeys = ['Cholesterol_Results', 'Triglyceride_Results', 'HDL-C_Results', 'LDL-C_Results']
            var looksLikeOther = otherKeys.some(function (k) { return Object.prototype.hasOwnProperty.call(findings, k) })
            inner = looksLikeOther ? renderOtherTable(findings) : renderGenericFindings(findings)
        }

        var clinicHeader =
            '<div class="px-6 py-5 border-b border-line bg-gradient-to-r from-emerald-50/50 via-white to-emerald-50/50 rounded-t-2xl">' +
                '<div class="flex items-center justify-center gap-3">' +
                    '<img src="/images/LogoMHO.png" alt="Opol MHO Logo" class="flex-shrink-0 object-contain w-17 h-17" style="margin-top: 20px;" />' +
                    '<div class="text-center">' +
                        '<p class="text-[0.68rem] text-slate-500">Republic of the Philippines</p>' +
                        '<p class="text-[0.68rem] text-slate-500">Province of Misamis Oriental</p>' +
                        '<p class="text-[0.68rem] text-slate-500">City/Municipality of Opol</p>' +
                        '<h2 class="mt-1 text-base font-bold tracking-wide text-slate-900">OPOL MUNICIPAL HEALTH CENTER</h2>' +
                        '<p class="text-[0.7rem] text-slate-500 mt-0.5">Opol, Misamis Oriental</p>' +
                    '</div>' +
                '</div>' +
                '<div class="flex justify-center">' +
                    '<div class="inline-flex items-center gap-2 mt-2 px-3 py-1 rounded-full bg-white border border-emerald-100 text-emerald-700 text-[0.7rem] font-semibold">' +
                        ICONS.findings +
                        'LABORATORY VIEW FORM' +
                    '</div>' +
                '</div>' +
            '</div>'

        document.getElementById('labVdContent').innerHTML =
            '<div class="p-6"><div id="labVdPrintArea" class="overflow-hidden bg-white border shadow-xl border-line rounded-2xl">' +
                clinicHeader +
                '<div class="p-6">' + inner + '</div>' +
            '</div></div>'

        var printSlot = document.getElementById('labVdTopPrintSlot')
        if (printSlot) {
            printSlot.innerHTML =
                '<button id="labVdPrintBtn" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-medium shadow-sm hover:border-emerald-300 hover:text-emerald-600 transition-colors">' +
                    ICONS.print + ' Print' +
                '</button>'
            var printBtn = document.getElementById('labVdPrintBtn')
            if (printBtn) printBtn.addEventListener('click', function () { window.print() })
        }
    }

    function renderRadiologyLayout(s) {
        var printSlot = document.getElementById('labVdTopPrintSlot')
        if (printSlot) printSlot.innerHTML = ''

        var findings = s.findings || {}

        s.xrays = s.xrays || (Array.isArray(s.images) ? s.images.slice() : [])

        var findingsField = pick(findings, ['findings'])
        var impressionField = pick(findings, ['impression'])
        var remarksField = pick(findings, ['remarks', 'recommendation', 'recommendations'])

        var findingsBullets = findingsField ? toBullets(findingsField.value) : []
        var impressionBullets = impressionField ? toBullets(impressionField.value) : []
        var remarksBullets = remarksField ? toBullets(remarksField.value) : []

        var currentImages = s.xrays

        // ── Thumbnails: always render at least 3 slots. Enlarged to h-[220px].
        var totalSlots = Math.max(3, currentImages.length)
        var thumbsHtml = ''
        for (var i = 0; i < totalSlots; i++) {
            var url = currentImages[i]
            if (url) {
                var activeClass = i === 0 ? 'border-emerald-400 shadow-sm' : 'border-slate-200 hover:border-emerald-200'
                thumbsHtml += '<div class="relative">' +
                    '<button type="button" data-vd-thumb="' + i + '" class="w-full overflow-hidden text-left border-2 rounded-xl ' +
                    activeClass + ' bg-white transition-colors">' +
                    '<img src="' + escapeHtml(url) + '" class="w-full h-[280px] object-cover bg-slate-100" alt="Scan">' +
                    '<div class="px-3 py-2 bg-white border-t border-line">' +
                        '<div class="flex items-center justify-between text-[10px]">' +
                            '<span class="pr-2 font-medium truncate text-slate-800">' + escapeHtml(s.name || 'Analysis') + '</span>' +
                        '</div>' +
                        '<div class="text-[10px] text-slate-400 mt-1">' + escapeHtml(s.date_time || '') + '</div>' +
                    '</div>' +
                    '</button>' +
                '</div>'
            } else {
                thumbsHtml += '<div class="w-full overflow-hidden border-2 border-dashed rounded-xl border-slate-200 bg-slate-50">' +
                    '<div class="w-full h-[220px] flex flex-col items-center justify-center gap-1.5 bg-slate-50">' +
                        ICONS.imagePlaceholder +
                        '<span class="text-[10px] text-slate-400">Empty slot</span>' +
                    '</div>' +
                    '</div>'
            }
        }

        var html = 
        '<div class="flex flex-col w-full text-sm bg-white border shadow-xl rounded-2xl border-line lg:flex-row">' +

            // LEFT COLUMN (X-Rays + thumbnails only, no scrollbar, grows naturally)
            '<div id="labVdThumbCol" class="w-full lg:w-[280px] flex flex-col border-r border-slate-200 bg-white shrink-0 p-4">' +
                '<div class="pr-1 space-y-3">' +
                    thumbsHtml +
                '</div>' +
            '</div>' +

            // MIDDLE COLUMN (Main Viewer) - wider, with floating action buttons on top. Height is matched to the thumbnail column via JS so both stay level.
            '<div id="labVdImgArea" class="flex-[2] relative bg-black flex items-center justify-center overflow-hidden">' +
                // Floating action buttons row inside image area (Download + View Result together, up top)
                '<div class="absolute left-0 right-0 z-10 flex items-center justify-center gap-2 top-4">' +
                    (currentImages.length
                        ? '<button id="labVdDownloadBtn" class="px-4 py-1.5 rounded-lg border border-emerald-200 text-emerald-600 flex items-center gap-2 hover:bg-emerald-50 transition-colors text-xs font-medium cursor-pointer bg-white/90 backdrop-blur-sm shadow-sm">' +
                            ICONS.download + ' Download' +
                          '</button>'
                        : '') +
                    '<button id="labVdViewResultBtn" class="px-4 py-1.5 rounded-lg border border-emerald-200 text-emerald-600 flex items-center gap-2 hover:bg-emerald-50 transition-colors text-xs font-medium cursor-pointer bg-white/90 backdrop-blur-sm shadow-sm">' +
                        ICONS.findings + ' View Result' +
                    '</button>' +
                '</div>' +
                (currentImages.length
                    ? '<img id="labVdMainImg" src="' + escapeHtml(currentImages[0]) + '" class="object-cover w-full h-full bg-black" alt="Radiology Viewer">'
                    : '<div class="flex items-center justify-center w-full"><p class="text-sm text-slate-400">No image available in X-Rays.</p></div>') +
            '</div>' +

        '</div>'

        if (!document.getElementById('darkLabScrollbarStyle')) {
            var style = document.createElement('style');
            style.id = 'darkLabScrollbarStyle';
            style.innerHTML = '.custom-scrollbar::-webkit-scrollbar { width: 4px; } .custom-scrollbar::-webkit-scrollbar-track { background: transparent; } .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; } .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }';
            document.head.appendChild(style);
        }

        document.getElementById('labVdContent').innerHTML = html

        // ── Populate Modal Body with Findings, Impression, Remarks ──
        if (resultBody) {
            resultBody.innerHTML =
                renderLightPanel('findings', 'FINDINGS', findingsBullets.length
                    ? '<ul class="list-disc pl-4 space-y-1.5">' + findingsBullets.map(function (b) { return '<li class="text-xs leading-relaxed text-slate-700">' + escapeHtml(b) + '</li>' }).join('') + '</ul>'
                    : '<p class="text-xs text-slate-400">-</p>') +

                renderLightPanel('impression', 'IMPRESSION', impressionBullets.length
                    ? '<ul class="list-disc pl-4 space-y-1.5">' + impressionBullets.map(function (b) { return '<li class="text-xs leading-relaxed text-slate-700">' + escapeHtml(b) + '</li>' }).join('') + '</ul>'
                    : (impressionField && impressionField.value
                        ? '<p class="text-xs leading-relaxed text-slate-700">' + escapeHtml(impressionField.value) + '</p>'
                        : '<p class="text-xs text-slate-400">-</p>')) +

                '<div class="p-4 bg-white border shadow-sm border-slate-200 rounded-xl">' +
                    '<div class="flex items-center gap-2 mb-3">' + ICONS.remarks +
                        '<p class="text-xs font-semibold tracking-wide uppercase text-slate-900">REMARKS</p>' +
                    '</div>' +
                    (remarksBullets.length
                        ? '<ul class="list-disc pl-4 space-y-1.5 mb-4">' + remarksBullets.map(function (b) { return '<li class="text-xs leading-relaxed text-slate-700">' + escapeHtml(b) + '</li>' }).join('') + '</ul>'
                        : (remarksField && remarksField.value
                            ? '<p class="mb-4 text-xs leading-relaxed text-slate-700">' + escapeHtml(remarksField.value) + '</p>'
                            : '<p class="mb-4 text-xs text-slate-400">-</p>')) +
                    
                    '<div class="pt-4 border-t border-line text-[11px] text-slate-500 space-y-1">' +
                        '<p>Radiologist: <span class="text-slate-700">' + escapeHtml(s.radiologist || '-') + '</span></p>' +
                        '<p>Date: <span class="text-slate-700">' + escapeHtml(s.date_time || '-') + '</span></p>' +
                    '</div>' +
                '</div>'
        }

        // ── Bind View Result button to open the modal ──
        var viewResultBtn = document.getElementById('labVdViewResultBtn')
        if (viewResultBtn) {
            viewResultBtn.addEventListener('click', openResultModal)
        }

        document.querySelectorAll('[data-vd-thumb]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var index = Number(this.getAttribute('data-vd-thumb'))
                var url = currentImages[index]
                var mainImg = document.getElementById('labVdMainImg')
                if (url && mainImg) { mainImg.src = url }
                document.querySelectorAll('[data-vd-thumb]').forEach(function (b) {
                    b.classList.remove('border-emerald-400', 'shadow-sm')
                    b.classList.add('border-slate-200')
                })
                this.classList.remove('border-slate-200')
                this.classList.add('border-emerald-400', 'shadow-sm')
            })
        })

        var mainImgEl = document.getElementById('labVdMainImg')
        if (mainImgEl) mainImgEl.addEventListener('click', function () { openLightbox(this.src) })

        // ── Keep the main image area exactly as tall as the thumbnail column, so both edges line up and the image never overflows past the bottom ──
        var thumbColEl = document.getElementById('labVdThumbCol')
        var imgAreaEl = document.getElementById('labVdImgArea')
        if (thumbColEl && imgAreaEl) {
            var matchHeight = function () {
                var h = thumbColEl.offsetHeight
                if (h > 0) {
                    imgAreaEl.style.height = h + 'px'
                    imgAreaEl.style.maxHeight = h + 'px'
                }
            }
            matchHeight()
            if (window.requestAnimationFrame) { requestAnimationFrame(matchHeight) }
            setTimeout(matchHeight, 60)
            setTimeout(matchHeight, 300)
            if (mainImgEl) {
                if (mainImgEl.complete) { matchHeight() } else { mainImgEl.addEventListener('load', matchHeight) }
            }
            window.addEventListener('resize', matchHeight)
        }
        
        var downloadBtn = document.getElementById('labVdDownloadBtn')
        if (downloadBtn) {
            downloadBtn.addEventListener('click', function() {
                var currentMainImg = document.getElementById('labVdMainImg')
                if (currentMainImg && currentMainImg.src) {
                    var a = document.createElement('a')
                    a.href = currentMainImg.src
                    var filename = currentMainImg.src.split('/').pop() || 'radiology_scan.jpg'
                    a.download = filename
                    document.body.appendChild(a)
                    a.click()
                    document.body.removeChild(a)
                }
            })
        }
    }

    function renderLightPanel(iconKey, title, innerHtml) {
        return '<div class="p-4 bg-white border shadow-sm border-slate-200 rounded-xl">' +
            '<div class="flex items-center gap-2 mb-3">' + (ICONS[iconKey] || '') +
            '<p class="text-xs font-semibold tracking-wide uppercase text-slate-900">' + escapeHtml(title) + '</p></div>' +
            innerHtml +
            '</div>'
    }

    function render(s) {
        if (document.getElementById('labVdTitle')) document.getElementById('labVdTitle').textContent = s.name || 'Service Details'
        if (document.getElementById('labVdSub')) document.getElementById('labVdSub').textContent = 'Status: ' + (s.status || '-')

        if (s.category === 'xray' || s.category === 'ultrasound') {
            renderRadiologyLayout(s)
        } else {
            renderLabLayout(s)
        }
    }

    if (typeof window.fetchDashboardData === 'function') {
        window.fetchDashboardData('view-details', { view: viewId, service: serviceIndex })
            .then(function (payload) {
                var s = (payload && payload.data) ? payload.data : {}
                render(s)
            })
            .catch(function () {
                document.getElementById('labVdContent').innerHTML =
                    '<div class="flex items-center justify-center h-full">' +
                    '<p class="text-[0.8rem] text-red-500 text-center py-8">Failed to load service details.</p>' +
                    '</div>'
            })  
    }
})();
</script>