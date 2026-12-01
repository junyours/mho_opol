
<div id="mhoPatientMatchModal" class="hidden fixed inset-0 z-[95] bg-slate-900/40 items-center justify-center p-4">
    <div class="w-full max-w-2xl max-h-[90vh] rounded-2xl bg-white border border-slate-200 shadow-[0_12px_30px_rgba(15,23,42,0.24)] flex flex-col">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
            <div>
                <div id="mhoPatientMatchTitle" class="text-sm font-semibold text-slate-900">Match a patient</div>
                <div id="mhoPatientMatchSubtitle" class="text-[0.72rem] text-slate-500">Fill in any details you know - the closest matches will be returned.</div>
            </div>
            <button type="button" id="mhoPatientMatchModalClose" class="text-slate-400 hover:text-slate-600">
                <x-lucide-x class="w-[20px] h-[20px]" />
            </button>
        </div>

        <div class="px-5 py-4 overflow-y-auto scrollbar-hidden shrink">
            <div id="mhoPatientMatchError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="mhoPatientMatchLastname" class="block text-[0.7rem] text-slate-600 mb-1">Last name</label>
                    <input type="text" id="mhoPatientMatchLastname" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Dela Cruz">
                </div>
                <div>
                    <label for="mhoPatientMatchFirstname" class="block text-[0.7rem] text-slate-600 mb-1">First name</label>
                    <input type="text" id="mhoPatientMatchFirstname" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Juan">
                </div>
                <div>
                    <label for="mhoPatientMatchMiddlename" class="block text-[0.7rem] text-slate-600 mb-1">Middle name</label>
                    <input type="text" id="mhoPatientMatchMiddlename" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Santos">
                </div>
                <div>
                    <label for="mhoPatientMatchSex" class="block text-[0.7rem] text-slate-600 mb-1">Sex</label>
                    <select id="mhoPatientMatchSex" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                        <option value="">- Any -</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div>
                    <label for="mhoPatientMatchBirthdate" class="block text-[0.7rem] text-slate-600 mb-1">Birthdate</label>
                    <input type="date" id="mhoPatientMatchBirthdate" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none">
                </div>
                <div>
                    <label for="mhoPatientMatchNationality" class="block text-[0.7rem] text-slate-600 mb-1">Nationality</label>
                    <input type="text" id="mhoPatientMatchNationality" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Filipino">
                </div>
                <div class="sm:col-span-2">
                    <label for="mhoPatientMatchAddress" class="block text-[0.7rem] text-slate-600 mb-1">Address</label>
                    <input type="text" id="mhoPatientMatchAddress" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. Brgy. San Isidro, Opol">
                </div>
                <div>
                    <label for="mhoPatientMatchPhilhealth" class="block text-[0.7rem] text-slate-600 mb-1">PHIC / PhilHealth No.</label>
                    <input type="text" id="mhoPatientMatchPhilhealth" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. 12-345678901-2">
                </div>
                <div>
                    <label for="mhoPatientMatchEmail" class="block text-[0.7rem] text-slate-600 mb-1">Email</label>
                    <input type="text" id="mhoPatientMatchEmail" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. juan@example.com">
                </div>
                <div>
                    <label for="mhoPatientMatchContactNumber" class="block text-[0.7rem] text-slate-600 mb-1">Contact number</label>
                    <input type="tel" id="mhoPatientMatchContactNumber" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="e.g. +63 917 123 4567">
                </div>
            </div>
        </div>

        <div class="px-5 py-4 border-t border-line shrink-0 flex items-center justify-between gap-2">
            <button type="button" id="mhoPatientMatchClearBtn" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[0.75rem] font-semibold text-slate-600 hover:bg-slate-50">
                <x-lucide-eraser class="w-[14px] h-[14px]" />
                Clear
            </button>
            <button type="button" id="mhoPatientMatchSearchBtn" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-[0.75rem] font-semibold text-white hover:bg-indigo-700">
                <x-lucide-user-search class="w-[14px] h-[14px]" />
                <span id="mhoPatientMatchSearchLabel">Search patients</span>
            </button>
        </div>
    </div>
</div>

<script>
;(function () {
    var modal = document.getElementById('mhoPatientMatchModal')
    if (!modal) return
  
    if (modal.getAttribute('data-mho-patient-match-ready') === '1') return
    modal.setAttribute('data-mho-patient-match-ready', '1')

    var titleEl = document.getElementById('mhoPatientMatchTitle')
    var subtitleEl = document.getElementById('mhoPatientMatchSubtitle')
    var searchLabelEl = document.getElementById('mhoPatientMatchSearchLabel')
    var errorEl = document.getElementById('mhoPatientMatchError')
    var closeBtn = document.getElementById('mhoPatientMatchModalClose')
    var clearBtn = document.getElementById('mhoPatientMatchClearBtn')
    var searchBtn = document.getElementById('mhoPatientMatchSearchBtn')

    var fields = {
        match_last_name: document.getElementById('mhoPatientMatchLastname'),
        match_first_name: document.getElementById('mhoPatientMatchFirstname'),
        match_middle_name: document.getElementById('mhoPatientMatchMiddlename'),
        match_sex: document.getElementById('mhoPatientMatchSex'),
        match_birthdate: document.getElementById('mhoPatientMatchBirthdate'),
        match_nationality: document.getElementById('mhoPatientMatchNationality'),
        match_address: document.getElementById('mhoPatientMatchAddress'),
        match_philhealth: document.getElementById('mhoPatientMatchPhilhealth'),
        match_email: document.getElementById('mhoPatientMatchEmail'),
        match_contact_number: document.getElementById('mhoPatientMatchContactNumber')
    }

    var options = null

    function setText(el, text) { if (el) el.textContent = text == null ? '' : String(text) }

    function showError(message) {
        if (!errorEl) return
        if (!message) {
            errorEl.classList.add('hidden')
            errorEl.textContent = ''
            return
        }
        errorEl.textContent = message
        errorEl.classList.remove('hidden')
    }

    function clearFields() {
        Object.keys(fields).forEach(function (key) {
            if (fields[key]) fields[key].value = ''
        })
    }

    function collect() {
        var values = {}
        Object.keys(fields).forEach(function (key) {
            values[key] = fields[key] ? String(fields[key].value || '').trim() : ''
        })
        return values
    }

    
    function summary(criteria) {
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

    function openModal(opts) {
        options = opts || {}
        setText(titleEl, options.title || 'Match a patient')
        setText(subtitleEl, options.subtitle || 'Fill in any details you know - the closest matches will be returned.')
        setText(searchLabelEl, options.submitLabel || 'Search patients')
        showError('')
        clearFields()
        modal.classList.remove('hidden')
        modal.classList.add('flex')
        var first = fields.match_first_name || fields.match_last_name
        if (first) first.focus()
    }

    function closeModal() {
        modal.classList.add('hidden')
        modal.classList.remove('flex')
        showError('')
    }

    function runSearch() {
        var values = collect()
        var criteria = {}
        Object.keys(values).forEach(function (key) {
            if (values[key] !== '') criteria[key] = values[key]
        })
        if (!Object.keys(criteria).length) {
            showError('Please fill in at least one detail to search.')
            return
        }
        var handler = options && options.onSearch
        closeModal()
        if (typeof handler === 'function') handler(criteria)
    }

    if (closeBtn) closeBtn.addEventListener('click', closeModal)
    if (clearBtn) clearBtn.addEventListener('click', clearFields)
    if (searchBtn) searchBtn.addEventListener('click', runSearch)
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal()
    })
  
    if (!window.__mhoPatientMatchEscapeBound) {
        window.__mhoPatientMatchEscapeBound = true
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape' || !window.MhoPatientMatch) return
            if (window.MhoPatientMatch.isOpen()) window.MhoPatientMatch.close()
        })
    }

    window.MhoPatientMatch = {
        open: openModal,
        close: closeModal,
        collect: collect,
        summary: summary,
        isOpen: function () { return !modal.classList.contains('hidden') }
    }
})()
</script>
