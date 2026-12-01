<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Medical Certificate - Opol Primary Healthcare</title>
    @vite('resources/css/app.css')
    <style>
        @page {
            size: letter portrait;
            margin: 0.35in;
        }

        @media print {
            .no-print { display: none !important; }
            html, body { background: #fff !important; }
            .page-wrap { padding: 0 !important; max-width: none !important; }
            .cert-shell {
                border: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                min-height: 0 !important;
            }
        }

        * {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
            border-color: #0f172a !important;
        }

        .letterhead-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }

        .cert-shell {
            min-height: 10.3in;
            display: flex;
            flex-direction: column;
        }

        .cert-body {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 0.9rem;
            line-height: 1.45;
            color: #0f172a;
        }

        .filled {
            display: flex;
            align-items: flex-end;
            width: 100%;
            min-height: 1.65rem;
            padding: 0 0.3rem 0.1rem;
            border-bottom: 1px solid #0f172a;
            font-weight: 700;
            text-transform: uppercase;
            overflow-wrap: anywhere;
        }

        .write-line {
            border-bottom: 1px solid #0f172a;
            height: 1.5rem;
        }

        .cert-field-value {
            display: flex;
            align-items: flex-end;
            width: 100%;
            min-height: 1.65rem;
            padding: 0 0.3rem 0.1rem;
            border-bottom: 1px solid #0f172a;
            overflow-wrap: anywhere;
        }

        .cert-field-label {
            margin-top: 0.1rem;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 0.56rem;
            line-height: 1.1;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #475569;
        }

        .cert-fill-line {
            width: 100%;
            min-height: 1.45rem;
            border-bottom: 1px solid #0f172a;
        }

        .check-box {
            display: inline-block;
            width: 0.95rem;
            height: 0.95rem;
            border: 1.5px solid #0f172a;
            margin-right: 0.5rem;
            vertical-align: -0.12rem;
            flex-shrink: 0;
        }

        .section-label {
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: #475569;
        }

        .embedded-preview .no-print {
            display: none !important;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900{{ request()->boolean('embed') ? ' embedded-preview' : '' }}">

    <div class="page-wrap max-w-[816px] mx-auto p-3 md:p-4">

        <div class="no-print flex items-center justify-between gap-3 mb-4">
        <div class="text-[0.85rem] text-slate-500">Medical Certificate &middot; print on Letter portrait</div>
            <button id="consultationPrintBtn" type="button"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-[0.85rem] font-semibold text-white hover:bg-slate-700">
                Print Certificate
            </button>
        </div>

        <div id="consultationPrintError" class="hidden no-print mb-4 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-[0.85rem] text-red-700"></div>

        <div class="cert-shell bg-white border border-slate-200 rounded-3xl overflow-hidden">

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
            <div class="px-6 pt-4 text-center">
                <h1 class="text-2xl font-bold tracking-[0.2em] text-slate-900" style="font-family: Georgia, 'Times New Roman', serif;">MEDICAL CERTIFICATE</h1>
            </div>

            {{-- ===== DATE ===== --}}
            <div class="px-6 pt-2 flex justify-end text-[0.82rem]" style="font-family: Georgia, 'Times New Roman', serif;">
                <div class="w-44">
                    <div class="cert-fill-line"></div>
                    <div class="cert-field-label text-right">Date issued</div>
                </div>
            </div>

            {{-- ===== BODY ===== --}}
            <div class="cert-body px-6 pt-3 pb-1 flex-1">

                <p class="font-semibold">TO WHOM IT MAY CONCERN:</p>

                <p class="mt-2">This is to certify that the following patient:</p>

                <div class="mt-1 grid grid-cols-12 gap-x-4 gap-y-2">
                    <div class="col-span-12">
                        <div id="consultationPatientName" class="filled">&nbsp;</div>
                        <div class="cert-field-label">Patient name</div>
                    </div>
                    <div class="col-span-4">
                        <div id="consultationPatientAge" class="cert-field-value"></div>
                        <div class="cert-field-label">Age (years)</div>
                    </div>
                    <div class="col-span-4">
                        <div id="consultationPatientSex" class="cert-field-value"></div>
                        <div class="cert-field-label">Sex</div>
                    </div>
                    <div class="col-span-4">
                        <div id="consultationVisitDate" class="cert-field-value"></div>
                        <div class="cert-field-label">Date seen</div>
                    </div>
                    <div class="col-span-12">
                        <div id="consultationPatientAddress" class="cert-field-value"></div>
                        <div class="cert-field-label">Residential address</div>
                    </div>
                </div>

                <p class="mt-3">was seen, examined, and/or treated at this facility for the following:</p>

                <div class="mt-3">
                    <div class="section-label">Diagnosis / Findings</div>
                    <div id="consultationDiagnosis" class="write-line" style="height:auto; min-height:1.5rem; padding:.2rem 0;"></div>
                    <div class="write-line"></div>
                    <div class="write-line"></div>
                </div>

                <div class="mt-3">
                    <div class="section-label">Remarks / Recommendation</div>
                    <div class="mt-1 space-y-2">
                        <div class="grid grid-cols-12 items-end gap-x-3 gap-y-2">
                            <div class="col-span-12 flex items-center text-[0.82rem] sm:col-span-5">
                                <span class="check-box"></span>
                                <span>Advised rest for</span>
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <div class="cert-fill-line"></div>
                                <div class="cert-field-label">Days</div>
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <div class="cert-fill-line"></div>
                                <div class="cert-field-label">From</div>
                            </div>
                            <div class="col-span-4 sm:col-span-3">
                                <div class="cert-fill-line"></div>
                                <div class="cert-field-label">To</div>
                            </div>
                        </div>
                        <div class="grid grid-cols-12 items-end gap-x-3 gap-y-2">
                            <div class="col-span-12 flex items-center text-[0.82rem] sm:col-span-8">
                                <span class="check-box"></span>
                                <span>Fit to return to work / school on</span>
                            </div>
                            <div class="col-span-12 sm:col-span-4">
                                <div class="cert-fill-line"></div>
                                <div class="cert-field-label">Date</div>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center text-[0.88rem]">
                                <span class="check-box"></span>
                                <span class="text-[0.82rem]">Others</span>
                            </div>
                            <div id="consultationTreatment" class="write-line" style="height:auto; min-height:1.5rem; padding:.2rem 0;"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <p>This certificate is issued upon the request of the above-named patient for:</p>
                    <div class="mt-1 cert-fill-line"></div>
                    <div class="cert-field-label">Purpose</div>
                </div>
            </div>

            {{-- ===== SIGNATORY ===== --}}
            <div class="px-6 pb-4 pt-4 flex items-end justify-between gap-6" style="font-family: Georgia, 'Times New Roman', serif;">
                <div class="w-32 h-16 border border-dashed border-slate-400 flex items-center justify-center text-center text-[0.62rem] uppercase tracking-widest text-slate-400">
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
                Not valid without the official dry seal and the signature of the attending physician.
                <span id="consultationMeta" class="hidden"></span>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var transactionId = @json($transactionId ? (int) $transactionId : null);
            var frameQuery = window.frameElement && window.frameElement.getAttribute('data-print-query');
            var printQuery = new URLSearchParams(frameQuery || window.location.search);
            var appointmentId = printQuery.get('appointment_id');
            var requestedFields = printQuery.has('fill')
                ? printQuery.get('fill').split(',').filter(Boolean)
                : ['patient_name', 'patient_details', 'doctor_name', 'doctor_details', 'visit_details', 'diagnosis', 'treatment', 'prescription_items'];
            function fillEnabled(field) { return requestedFields.indexOf(field) !== -1; }
            var errorBox = document.getElementById('consultationPrintError');
            var printBtn = document.getElementById('consultationPrintBtn');
            var patientNameEl = document.getElementById('consultationPatientName');
            var doctorNameEl = document.getElementById('consultationDoctorName');
            var doctorDesignationEl = document.getElementById('consultationDoctorDesignation');
            var doctorLicenseEl = document.getElementById('consultationDoctorLicense');
            var doctorSignatureEl = document.getElementById('consultationDoctorSignature');
            var patientAgeEl = document.getElementById('consultationPatientAge');
            var patientSexEl = document.getElementById('consultationPatientSex');
            var patientAddressEl = document.getElementById('consultationPatientAddress');
            var visitDateEl = document.getElementById('consultationVisitDate');
            var diagnosisEl = document.getElementById('consultationDiagnosis');
            var treatmentEl = document.getElementById('consultationTreatment');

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

            function fetchJson(path) {
                return apiFetch(path, { method: 'GET' }).then(function (res) {
                    return res.text().then(function (txt) {
                        var data = null;
                        try { data = txt ? JSON.parse(txt) : null; } catch (_) { data = null; }
                        return { ok: res.ok, data: data };
                    });
                });
            }

            function patientAge(birthdate) {
                if (!birthdate) return '';
                var date = new Date(String(birthdate).slice(0, 10) + 'T00:00:00');
                if (isNaN(date.getTime())) return '';
                var today = new Date();
                var age = today.getFullYear() - date.getFullYear();
                var monthDiff = today.getMonth() - date.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < date.getDate())) age--;
                return age >= 0 ? String(age) : '';
            }

            function render(tx, appt) {
                var blank = '\u00a0';
                var patient = appt && appt.patient ? appt.patient : null;
                var doctor = appt && appt.doctor ? appt.doctor : null;
                if (tx && Array.isArray(tx.prescriptions)) {
                    tx.prescriptions.forEach(function (rx) {
                        if (!doctor && rx.doctor) doctor = rx.doctor;
                    });
                }

                if (patientNameEl) patientNameEl.textContent = fillEnabled('patient_name') ? nameForUser(patient, '') || blank : blank;
                if (patientAgeEl) patientAgeEl.textContent = fillEnabled('patient_details') ? patientAge(patient && patient.birthdate) || blank : blank;
                if (patientSexEl) patientSexEl.textContent = fillEnabled('patient_details') && patient && patient.sex ? patient.sex : blank;
                if (patientAddressEl) {
                    var address = patient && (patient.address || patient.home_address || patient.street_address);
                    patientAddressEl.textContent = fillEnabled('patient_details') && address ? String(address) : blank;
                }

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
                var visitDate = tx && (tx.visit_datetime || tx.transaction_datetime)
                    ? (tx.visit_datetime || tx.transaction_datetime)
                    : (appt && appt.appointment_datetime ? appt.appointment_datetime : '');
                if (visitDateEl) visitDateEl.textContent = fillEnabled('visit_details') && visitDate ? String(visitDate).slice(0, 10) : blank;
                if (diagnosisEl) diagnosisEl.textContent = fillEnabled('diagnosis') && tx && tx.diagnosis ? String(tx.diagnosis) : '';
                if (treatmentEl) treatmentEl.textContent = fillEnabled('treatment') && tx && tx.treatment_notes ? String(tx.treatment_notes) : '';
            }

            function renderPage() {
                showError('');
                if (!transactionId && !appointmentId) {
                    render(null, null);
                    signalPrintReady();
                    return;
                }
                var path = transactionId
                    ? "{{ url('/api/transactions') }}/" + encodeURIComponent(String(transactionId))
                    : "{{ url('/api/appointments') }}/" + encodeURIComponent(String(appointmentId));
                fetchJson(path).then(function (result) {
                    if (!result.ok || !result.data) {
                        showError('Unable to load patient and doctor details. Please ensure you are logged in.');
                        signalPrintReady();
                        return;
                    }
                    var tx = transactionId ? result.data : (result.data.transaction || null);
                    var appt = transactionId ? (result.data.appointment || null) : result.data;
                    render(tx, appt);
                    signalPrintReady();
                }).catch(function () {
                    showError('Unable to load patient and doctor details. Please try again.');
                    signalPrintReady();
                });
            }

            if (printBtn) {
                printBtn.addEventListener('click', function () {
                    window.print();
                });
            }

            renderPage();
        })();
    </script>
</body>
</html>