<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consultation Summary - Opol Primary Healthcare</title>
    @vite('resources/css/app.css')
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        @media print {
            .no-print { display: none !important; }
            html, body { min-height: 0 !important; margin: 0 !important; background: #fff !important; }
            .page-wrap { padding: 0 !important; max-width: none !important; }
            .rx-shell {
                border: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                min-height: 0 !important;
                height: 192mm;
            }
        }

        * {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
            border-color: #0f172a !important;
        }

        /* ---------- Shell ---------- */
        .rx-shell {
            min-height: 7.4in;
            display: flex;
            flex-direction: column;
        }

        .rx-body {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 0.9rem;
            line-height: 1.45;
            color: #0f172a;
        }

        .letterhead-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }

        /* ---------- Field pattern: value on a line, caption beneath ---------- */
        .rx-field-value {
            display: flex;
            align-items: flex-end;
            width: 100%;
            min-height: 1.65rem;
            padding: 0 0.3rem 0.1rem;
            border-bottom: 1px solid #0f172a;
            overflow-wrap: anywhere;
        }

        .rx-field-value.is-strong {
            font-weight: 700;
            text-transform: uppercase;
        }

        .rx-field-label {
            margin-top: 0.1rem;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 0.56rem;
            line-height: 1.1;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #475569;
        }

        .section-label {
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: #475569;
        }

        /* ---------- Ruled writing area (text sits on the lines) ---------- */
        .rx-ruled {
            --line-h: 1.65rem;
            min-height: calc(var(--line-h) * 4);
            padding: 0 0.3rem;
            line-height: var(--line-h);
            white-space: pre-line;
            overflow-wrap: anywhere;
            background-image: repeating-linear-gradient(
                to bottom,
                transparent 0,
                transparent calc(var(--line-h) - 1px),
                #0f172a calc(var(--line-h) - 1px),
                #0f172a var(--line-h)
            );
        }

        /* ---------- Prescription table ---------- */
        .rx-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5px solid #0f172a;
            font-size: 0.82rem;
        }

        .rx-table th,
        .rx-table td {
            border: 1px solid #0f172a;
            padding: 0.25rem 0.5rem;
            text-align: left;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .rx-table th {
            background: #f1f5f9;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 0.58rem;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: #475569;
        }

        .rx-table td { height: 1.7rem; }
        .rx-table td.med { font-weight: 700; }
        .rx-table td.empty-note { color: #475569; font-style: italic; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">

    <div class="page-wrap max-w-[1150px] mx-auto p-3 md:p-4">

        <div id="consultationPrintError" class="hidden no-print mb-4 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-[0.85rem] text-red-700"></div>

        <div class="rx-shell bg-white border border-slate-200 rounded-3xl overflow-hidden">

            {{-- ===== LETTERHEAD ===== --}}
            <div class="border-b-4 border-double border-slate-900 px-6 pt-4 pb-3 flex items-center justify-center gap-4 text-center">
                <img src="{{ asset('images/MHOLogoV2.png') }}" alt="Opol MHO logo" class="letterhead-logo flex-shrink-0">
                <div>
                    <div class="text-[0.7rem] uppercase tracking-[0.3em] text-slate-500">Republic of the Philippines</div>
                    <div class="text-lg font-bold uppercase tracking-wide text-slate-900 leading-tight mt-0.5">Opol Primary Healthcare</div>
                    <div class="text-[0.78rem] text-slate-600">Municipal Health Office &middot; Opol, Misamis Oriental</div>
                </div>
            </div>

            {{-- ===== TITLE ===== --}}
            <div class="px-6 pt-3 text-center">
                <h1 class="text-2xl font-bold tracking-[0.2em] text-slate-900" style="font-family: Georgia, 'Times New Roman', serif;">CONSULTATION SUMMARY</h1>
            </div>

            {{-- ===== BODY ===== --}}
            <div class="rx-body px-6 pt-3 pb-3 flex-1 flex flex-col gap-3">

                {{-- Patient + Visit --}}
                <div class="grid grid-cols-12 gap-x-4 gap-y-2">
                    <div class="col-span-6">
                        <div id="consultationPatientName" class="rx-field-value is-strong">&nbsp;</div>
                        <div class="rx-field-label">Patient name</div>
                    </div>
                    <div class="col-span-2">
                        <div id="consultationPatientSex" class="rx-field-value">&nbsp;</div>
                        <div class="rx-field-label">Sex</div>
                    </div>
                    <div class="col-span-2">
                        <div id="consultationPatientDob" class="rx-field-value">&nbsp;</div>
                        <div class="rx-field-label">Date of birth</div>
                    </div>
                    <div class="col-span-2">
                        <div id="consultationVisitDate" class="rx-field-value">&nbsp;</div>
                        <div class="rx-field-label">Date of visit</div>
                    </div>

                    <div class="col-span-12">
                        <div id="consultationReason" class="rx-field-value">&nbsp;</div>
                        <div class="rx-field-label">Reason for visit</div>
                    </div>
                </div>

                {{-- Diagnosis + Treatment --}}
                <div class="grid grid-cols-2 gap-x-6">
                    <div>
                        <div class="section-label">Diagnosis / Findings</div>
                        <div id="consultationDiagnosis" class="rx-ruled mt-1">&nbsp;</div>
                    </div>
                    <div>
                        <div class="section-label">Treatment Notes</div>
                        <div id="consultationTreatment" class="rx-ruled mt-1">&nbsp;</div>
                    </div>
                </div>

                {{-- Prescription --}}
                <div class="flex-1">
                    <div class="section-label mb-1">Prescription Items</div>
                    <table class="rx-table">
                        <colgroup>
                            <col style="width: 30%">
                            <col style="width: 13%">
                            <col style="width: 15%">
                            <col style="width: 13%">
                            <col style="width: 29%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Dosage</th>
                                <th>Frequency</th>
                                <th>Duration</th>
                                <th>Instructions</th>
                            </tr>
                        </thead>
                        <tbody id="consultationItemsBody"></tbody>
                    </table>
                </div>
            </div>

            {{-- ===== SIGNATORY ===== --}}
            <div class="px-6 pb-3 pt-1 flex items-end justify-between gap-6" style="font-family: Georgia, 'Times New Roman', serif;">
                <div class="w-32 h-14 border border-dashed border-slate-400 flex items-center justify-center text-center text-[0.62rem] uppercase tracking-widest text-slate-400">
                    Official<br>Dry Seal
                </div>

                <div class="w-72 text-center">
                    <div class="flex h-8 items-end justify-center">
                        <img id="consultationDoctorSignature" class="hidden max-h-8 max-w-full object-contain" alt="Doctor digital signature">
                    </div>
                    <div id="consultationDoctorName" class="border-t border-slate-900 pt-1 text-[0.95rem] font-bold uppercase">&nbsp;</div>
                    <div id="consultationDoctorDesignation" class="text-[0.78rem] text-slate-600">Attending Physician</div>
                    <div class="text-[0.78rem] text-slate-600">
                        PRC License No.: <span id="consultationDoctorLicense" class="font-semibold text-slate-900">&nbsp;</span>
                    </div>
                </div>
            </div>

            {{-- ===== FOOTER ===== --}}
            <div class="border-t border-slate-300 px-6 py-1 text-center text-[0.62rem] tracking-wide text-slate-500">
                This consultation summary is valid only with the signature of the attending physician.
            </div>
        </div>
    </div>

    <script>
        (function () {
            var MIN_ROWS = 5;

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

            var transactionId = @json($transactionId ? (int) $transactionId : null);
            var frameQuery = window.frameElement && window.frameElement.getAttribute('data-print-query');
            var printQuery = new URLSearchParams(frameQuery || window.location.search);
            var appointmentId = printQuery.get('appointment_id');
            var requestedFields = printQuery.has('fill')
                ? printQuery.get('fill').split(',').filter(Boolean)
                : ['patient_name', 'patient_details', 'doctor_name', 'doctor_details', 'visit_details', 'diagnosis', 'treatment', 'prescription_items'];
            function fillEnabled(field) { return requestedFields.indexOf(field) !== -1; }

            var blank = '\u00a0';
            var errorBox = document.getElementById('consultationPrintError');
            var patientNameEl = document.getElementById('consultationPatientName');
            var patientSexEl = document.getElementById('consultationPatientSex');
            var patientDobEl = document.getElementById('consultationPatientDob');
            var visitDateEl = document.getElementById('consultationVisitDate');
            var reasonEl = document.getElementById('consultationReason');
            var diagnosisEl = document.getElementById('consultationDiagnosis');
            var treatmentEl = document.getElementById('consultationTreatment');
            var itemsBody = document.getElementById('consultationItemsBody');
            var doctorNameEl = document.getElementById('consultationDoctorName');
            var doctorDesignationEl = document.getElementById('consultationDoctorDesignation');
            var doctorLicenseEl = document.getElementById('consultationDoctorLicense');
            var doctorSignatureEl = document.getElementById('consultationDoctorSignature');

            function showError(message) {
                if (!errorBox) return;
                errorBox.textContent = message || '';
                errorBox.classList.toggle('hidden', !message);
            }

            function signalPrintReady() {
                if (doctorSignatureEl && !doctorSignatureEl.classList.contains('hidden') && !doctorSignatureEl.complete) return;
                var frame = window.frameElement;
                if (!frame || window.parent === window) return;
                window.parent.postMessage({
                    type: 'doctor-print-ready',
                    frameId: frame.id,
                    requestId: frame.getAttribute('data-print-request-id')
                }, window.location.origin === 'null' ? '*' : window.location.origin);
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
                if (!u) return fallback || '';
                var parts = [u.firstname, u.middlename, u.lastname].filter(function (v) { return String(v || '').trim() !== ''; });
                var name = parts.join(' ').trim();
                return name || fallback || '';
            }

            function medicineName(item) {
                var med = item && item.medicine ? item.medicine : null;
                if (med) {
                    var generic = med.generic_name || '';
                    var brand = med.brand_name || '';
                    if (generic && brand) return generic + ' (' + brand + ')';
                    return generic || brand || ('Medicine #' + (med.medicine_id || ''));
                }
                return item && item.medicine_name ? item.medicine_name : ('Medicine #' + (item && item.medicine_id ? item.medicine_id : ''));
            }

            function fetchJson(path) {
                return apiFetch(path, { method: 'GET' }).then(function (res) {
                    return res.text().then(function (txt) {
                        var data = null;
                        try { data = txt ? JSON.parse(txt) : null; } catch (_) { data = null; }
                        return { ok: res.ok, data: data };
                    });
                });
            }

            function blankRows(count) {
                var row = '<tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr>';
                return new Array(Math.max(0, count) + 1).join(row);
            }

            function renderRecord(tx, appt) {
                var patient = appt && appt.patient ? appt.patient : null;
                var doctor = appt && appt.doctor ? appt.doctor : null;
                var prescriptions = tx && Array.isArray(tx.prescriptions) ? tx.prescriptions : [];
                var allItems = [];

                prescriptions.forEach(function (rx) {
                    (rx.items || []).forEach(function (item) { allItems.push(item); });
                    if (!doctor && rx.doctor) doctor = rx.doctor;
                });

                /* Patient */
                if (patientNameEl) patientNameEl.textContent = fillEnabled('patient_name') ? nameForUser(patient, '') || blank : blank;
                if (patientSexEl) patientSexEl.textContent = fillEnabled('patient_details') && patient && patient.sex ? patient.sex : blank;
                if (patientDobEl) patientDobEl.textContent = fillEnabled('patient_details') && patient && patient.birthdate ? String(patient.birthdate).slice(0, 10) : blank;

                /* Visit */
                var dt = tx ? (tx.visit_datetime || tx.transaction_datetime || '') : '';
                if (!dt && appt && appt.appointment_datetime) dt = appt.appointment_datetime;
                if (visitDateEl) visitDateEl.textContent = fillEnabled('visit_details') && dt ? mhoFormatDateTime(dt) : blank;
                if (reasonEl) reasonEl.textContent = fillEnabled('visit_details') && appt && appt.reason_for_visit ? String(appt.reason_for_visit) : blank;

                /* Clinical */
                if (diagnosisEl) diagnosisEl.textContent = fillEnabled('diagnosis') && tx && tx.diagnosis ? String(tx.diagnosis) : blank;
                if (treatmentEl) treatmentEl.textContent = fillEnabled('treatment') && tx && tx.treatment_notes ? String(tx.treatment_notes) : blank;

                /* Doctor / signatory */
                if (doctorNameEl) {
                    var doctorName = fillEnabled('doctor_name') ? nameForUser(doctor, '') : '';
                    doctorNameEl.textContent = doctorName ? ('Dr. ' + doctorName.replace(/^dr\.?\s+/i, '')) : blank;
                }
                if (doctorDesignationEl) {
                    doctorDesignationEl.textContent = fillEnabled('doctor_details') && doctor
                        ? (doctor.designation || 'Attending Physician')
                        : blank;
                }
                if (doctorLicenseEl) {
                    doctorLicenseEl.textContent = fillEnabled('doctor_details') && doctor && doctor.prc_license ? doctor.prc_license : blank;
                }
                if (doctorSignatureEl) {
                    doctorSignatureEl.classList.add('hidden');
                    doctorSignatureEl.removeAttribute('src');
                    doctorSignatureEl.onload = null;
                    doctorSignatureEl.onerror = null;
                    if (fillEnabled('doctor_name') && fillEnabled('doctor_details') && doctor && doctor.signature_url) {
                        var signatureUrl = String(doctor.signature_url);
                        signatureUrl += (signatureUrl.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
                        doctorSignatureEl.onload = signalPrintReady;
                        doctorSignatureEl.onerror = function () {
                            doctorSignatureEl.classList.add('hidden');
                            showError('The doctor digital signature could not be loaded.');
                            signalPrintReady();
                        };
                        doctorSignatureEl.src = signatureUrl;
                        doctorSignatureEl.classList.remove('hidden');
                    }
                }

                /* Prescription table (always padded to MIN_ROWS so it reads as a form) */
                if (itemsBody) {
                    if (!fillEnabled('prescription_items')) {
                        itemsBody.innerHTML = blankRows(MIN_ROWS);
                    } else if (allItems.length) {
                        itemsBody.innerHTML = allItems.map(function (item) {
                            return '' +
                                '<tr>' +
                                    '<td class="med">' + escapeHtml(medicineName(item)) + '</td>' +
                                    '<td>' + escapeHtml(item.dosage || '-') + '</td>' +
                                    '<td>' + escapeHtml(item.frequency || '-') + '</td>' +
                                    '<td>' + escapeHtml(item.duration || '-') + '</td>' +
                                    '<td>' + escapeHtml(item.instructions || '-') + '</td>' +
                                '</tr>';
                        }).join('') + blankRows(MIN_ROWS - allItems.length);
                    } else if (tx) {
                        itemsBody.innerHTML =
                            '<tr><td colspan="5" class="empty-note">No prescription items recorded.</td></tr>' +
                            blankRows(MIN_ROWS - 1);
                    } else {
                        itemsBody.innerHTML = blankRows(MIN_ROWS);
                    }
                }

                signalPrintReady();
            }

            function render() {
                showError('');
                if (!transactionId && !appointmentId) {
                    renderRecord(null, null);
                    return;
                }
                var path = transactionId
                    ? "{{ url('/api/transactions') }}/" + encodeURIComponent(String(transactionId))
                    : "{{ url('/api/appointments') }}/" + encodeURIComponent(String(appointmentId));
                fetchJson(path).then(function (result) {
                    if (!result.ok || !result.data) {
                        showError('Unable to load consultation details. Please ensure you are logged in.');
                        signalPrintReady();
                        return;
                    }
                    var tx = transactionId ? result.data : (result.data.transaction || null);
                    var appt = transactionId ? (result.data.appointment || null) : result.data;
                    renderRecord(tx, appt);
                }).catch(function () {
                    showError('Network error while loading consultation details.');
                    signalPrintReady();
                });
            }

            render();
        })();
    </script>
</body>
</html>