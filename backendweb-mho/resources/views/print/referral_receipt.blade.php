<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Referral - Opol Primary Healthcare</title>
    @vite('resources/css/app.css')
    <style>
        @page {
            margin: 10mm 12mm;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .ref-shell {
                border: 0 !important;
                box-shadow: none !important;
            }
            .print-page-footer {
                display: block !important;
            }
        }

        * {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
            border-color: #0f172a !important;
        }

        .print-page-footer {
            display: none;
            position: fixed;
            bottom: 6mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7.5pt;
            color: #777;
            z-index: 1000;
        }

        .letterhead-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }

        /* Ruled writing area for the free-text clinical summary, like a real pad */
        .ref-ruled-lines {
            background-image: repeating-linear-gradient(
                to bottom,
                transparent 0,
                transparent 34px,
                #0f172a 34px,
                #0f172a 35px
            );
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">

    <div class="max-w-[1150px] mx-auto p-4 md:p-6">
        <div id="refError" class="hidden mb-4 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-[0.85rem] text-red-700"></div>

        <div class="ref-shell bg-white border border-slate-200 rounded-3xl overflow-hidden">

            {{-- ===== LETTERHEAD (full width) ===== --}}
            <div class="border-b-4 border-double border-slate-900 px-6 md:px-8 pt-6 pb-4 flex items-start justify-between gap-4">
                <div class="flex items-start gap-4">
                    <img src="{{ asset('images/MHOLogoV2.png') }}" alt="Opol MHO logo"
                         class="letterhead-logo flex-shrink-0 mt-0.5">
                    <div class="min-w-0">
                        <div class="text-[0.78rem] font-semibold uppercase tracking-[0.35em] text-slate-500">
                            Opol Primary Healthcare
                        </div>
                        <h1 class="mt-1 text-2xl font-bold tracking-wide text-slate-900">REFERRAL</h1>
                    </div>
                </div>
                <div class="text-right shrink-0 pt-1">
                    <div class="text-[0.7rem] uppercase tracking-widest text-slate-400">Reference</div>
                    <div id="refMeta" class="text-[0.85rem] font-medium text-slate-600 mt-1">Loading…</div>
                </div>
            </div>

            {{-- ===== PATIENT & DOCTOR STRIP ===== --}}
            <div class="grid grid-cols-2 md:grid-cols-3 divide-x divide-line border-b border-line px-6 md:px-8">
                <div class="py-3 pr-4">
                    <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Patient</div>
                    <div id="refPatientName" class="text-sm font-semibold text-slate-900 mt-1">-</div>
                </div>
                <div class="py-3 px-4">
                    <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Referring Doctor</div>
                    <div id="refDoctorName" class="text-sm font-semibold text-slate-900 mt-1">-</div>
                </div>
                <div class="py-3 pl-4">
                    <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Doctor Info</div>
                    <div id="refDoctorInfo" class="text-[0.78rem] text-slate-600 mt-1">-</div>
                </div>
            </div>

            {{-- ===== REFERRAL DESTINATION ===== --}}
            <div class="px-6 md:px-8 py-6">
                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-line">
                        <div class="px-4 py-3">
                            <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Referred To (Hospital)</div>
                            <div id="refHospital" class="text-[0.88rem] font-semibold text-slate-900 mt-1">-</div>
                        </div>
                        <div class="px-4 py-3">
                            <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Department</div>
                            <div id="refDepartment" class="text-[0.88rem] font-semibold text-slate-900 mt-1">-</div>
                        </div>
                        <div class="px-4 py-3">
                            <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Urgency</div>
                            <div id="refUrgency" class="mt-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[0.68rem] font-semibold border border-slate-200 bg-slate-50 text-slate-600">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="border-t border-line grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-line">
                        <div class="px-4 py-3">
                            <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Consultation Date</div>
                            <div id="refConsultDate" class="text-[0.82rem] text-slate-700 mt-1">-</div>
                        </div>
                        <div class="px-4 py-3">
                            <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Generated</div>
                            <div id="refGenerated" class="text-[0.82rem] text-slate-700 mt-1">-</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== CLINICAL SUMMARY / REASON FOR REFERRAL ===== --}}
            <div class="border-t border-line px-6 md:px-8 py-5">
                <div class="text-[0.68rem] uppercase tracking-widest text-slate-400">Reason for Referral / Clinical Summary</div>
                <div id="refReason" class="ref-ruled-lines mt-2 min-h-[150px] text-[0.85rem] text-slate-700 whitespace-pre-line leading-[35px]">-</div>
            </div>

            {{-- ===== FOOTER: SIGNATURE ===== --}}
            <div class="border-t border-line px-6 md:px-8 py-5 flex items-end justify-between gap-6">
                <div class="text-[0.72rem] text-slate-400">
                    This referral is valid only when signed by the referring Doctor.
                </div>

                <div class="text-right shrink-0">
                    <div id="refSignatureBox" class="h-16 w-56 flex items-center justify-center text-[0.78rem] text-slate-400 border-b border-slate-300">
                        No signature
                    </div>
                    <div id="refSignatureName" class="mt-2 text-[0.85rem] font-semibold text-slate-900">-</div>
                    <div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mt-0.5">Doctor Signature</div>
                </div>
            </div>
        </div>
    </div>

    <div class="print-page-footer">Opol Primary Healthcare</div>

    <script>
        (function () {
            function mhoFormatTime(value) {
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
            function mhoFormatDateTime(value) {
                if (value === null || value === undefined || value === '') return '-'
                var raw = String(value).replace('T', ' ').trim()
                var dm = raw.match(/^(\d{4}-\d{2}-\d{2})(?:\s+(\d{1,2}:\d{2}(?::\d{2})?))?/)
                if (!dm) return String(value)
                return dm[2] ? dm[1] + ' ' + mhoFormatTime(dm[2]) : dm[1]
            }
            var referralId = {{ (int) $referralId }};
            var errorBox = document.getElementById('refError');

            var refMeta = document.getElementById('refMeta');
            var patientName = document.getElementById('refPatientName');
            var doctorName = document.getElementById('refDoctorName');
            var doctorInfo = document.getElementById('refDoctorInfo');
            var hospitalEl = document.getElementById('refHospital');
            var departmentEl = document.getElementById('refDepartment');
            var urgencyEl = document.getElementById('refUrgency');
            var consultDateEl = document.getElementById('refConsultDate');
            var generatedEl = document.getElementById('refGenerated');
            var reasonEl = document.getElementById('refReason');
            var sigBox = document.getElementById('refSignatureBox');
            var sigName = document.getElementById('refSignatureName');

            function showError(message) {
                if (!errorBox) return;
                errorBox.textContent = message || '';
                errorBox.classList.toggle('hidden', !message);
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function apiFetch(path, options) {
                if (window.apiFetch) return window.apiFetch(path, options || {});
                var token = null;
                try { token = window.localStorage ? window.localStorage.getItem('api_token') : null; } catch (_) { token = null; }
                var headers = (options && options.headers) ? Object.assign({}, options.headers) : {};
                if (token) headers['Authorization'] = 'Bearer ' + token;
                if (!headers['Accept']) headers['Accept'] = 'application/json';
                return fetch(path, Object.assign({}, options, { headers: headers }));
            }

            function nameForUser(u, fallback) {
                if (!u) return fallback || '-';
                var parts = [u.firstname, u.middlename, u.lastname].filter(function (v) { return String(v || '').trim() !== ''; });
                var name = parts.join(' ').trim();
                return name || fallback || ('User #' + (u.user_id || ''));
            }

            // Routine / Urgent / Stat (Emergency) - the badge tone carries the
            // clinical urgency, so it must survive printing.
            function urgencyBadge(level) {
                var key = String(level || '').toLowerCase();
                var meta = {
                    routine: { label: 'Routine', cls: 'border-slate-200 bg-slate-50 text-slate-600' },
                    urgent: { label: 'Urgent', cls: 'border-amber-200 bg-amber-50 text-amber-700' },
                    stat: { label: 'Stat / Emergency', cls: 'border-red-200 bg-red-50 text-red-700' }
                }[key] || { label: level ? String(level) : '-', cls: 'border-slate-200 bg-slate-50 text-slate-600' };
                return '<span class="inline-flex items-center px-2 py-0.5 rounded text-[0.68rem] font-semibold border ' + meta.cls + '">' + escapeHtml(meta.label) + '</span>';
            }

            function renderSignature(doctorUser) {
                if (!sigBox || !sigName) return;
                var docName = nameForUser(doctorUser, 'Doctor');
                sigName.textContent = docName;

                var signatureUrl = doctorUser && doctorUser.signature_url ? String(doctorUser.signature_url) : '';
                if (!signatureUrl) {
                    sigBox.textContent = 'No signature';
                    return;
                }

                sigBox.innerHTML = '<img alt="Signature" src="' + escapeHtml(signatureUrl) + '?t=' + Date.now() + '" class="max-h-16 max-w-full object-contain">';
            }

            function load() {
                showError('');
                apiFetch("{{ url('/api/referrals') }}/" + encodeURIComponent(String(referralId)), { method: 'GET' })
                    .then(function (res) {
                        return res.text().then(function (txt) {
                            var data = null;
                            try { data = txt ? JSON.parse(txt) : null; } catch (_) { data = null; }
                            return { ok: res.ok, status: res.status, data: data };
                        });
                    })
                    .then(function (result) {
                        if (!result.ok || !result.data) {
                            showError('Unable to load referral. Please ensure you are logged in.');
                            return;
                        }

                        var ref = result.data;
                        var appt = ref.appointment || null;
                        var patient = ref.patient || (appt && appt.patient ? appt.patient : null);
                        var doctor = ref.doctor || (appt && appt.doctor ? appt.doctor : null);

                        if (refMeta) refMeta.textContent = 'Referral #' + (ref.referral_id != null ? ref.referral_id : '-');

                        if (patientName) patientName.textContent = nameForUser(patient, 'Patient');

                        if (doctorName) doctorName.textContent = nameForUser(doctor, 'Doctor');
                        if (doctorInfo) {
                            var dmeta = [];
                            if (doctor && doctor.designation) dmeta.push(doctor.designation);
                            if (doctor && doctor.prc_license) dmeta.push('Lic: ' + doctor.prc_license);
                            doctorInfo.textContent = dmeta.length ? dmeta.join(' • ') : '-';
                        }

                        if (hospitalEl) hospitalEl.textContent = ref.destination_hospital || '-';
                        if (departmentEl) departmentEl.textContent = ref.destination_department || '-';
                        if (urgencyEl) urgencyEl.innerHTML = urgencyBadge(ref.urgency_level);
                        if (consultDateEl) {
                            consultDateEl.textContent = (appt && appt.appointment_datetime)
                                ? mhoFormatDateTime(appt.appointment_datetime)
                                : '-';
                        }
                        if (generatedEl) generatedEl.textContent = mhoFormatDateTime(ref.created_at);
                        if (reasonEl) reasonEl.textContent = ref.transfer_reason || '-';

                        renderSignature(doctor);
                    })
                    .catch(function () {
                        showError('Network error while loading referral.');
                    });
            }

            load();
        })();
    </script>
</body>
</html>
