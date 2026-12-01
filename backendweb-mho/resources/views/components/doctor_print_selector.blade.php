<div id="doctorPrintSelectorModal" class="hidden fixed inset-0 z-[120] items-center justify-center bg-ink/50 p-3 sm:p-5" role="dialog" aria-modal="true" aria-labelledby="doctorPrintSelectorTitle">
    <div class="w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-2xl border border-hairline bg-card shadow-[0_24px_80px_rgba(15,26,21,0.22)]">
        <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-hairline bg-card px-5 py-4">
            <div>
                <h2 id="doctorPrintSelectorTitle" class="text-base font-semibold text-ink">Generate prints</h2>
                <p id="doctorPrintSelectorDescription" class="mt-1 text-xs text-mute">Choose a document and the visit details to fill in.</p>
            </div>
            <button id="doctorPrintSelectorClose" type="button" aria-label="Close print selector" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-mute hover:bg-brand-soft hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright/40">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 6-12 12M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="space-y-5 px-5 py-4">
            <fieldset id="doctorPrintAutofillSettings">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <legend class="text-xs font-semibold text-ink">Autofill these fields</legend>
                    <div class="flex items-center gap-3">
                        <button id="doctorPrintFillAll" type="button" class="text-[0.68rem] font-semibold text-brand hover:underline">Fill all</button>
                        <button id="doctorPrintClearAll" type="button" class="text-[0.68rem] font-semibold text-mute hover:text-ink">Clear all</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-2 rounded-xl border border-hairline bg-canvas p-3 sm:grid-cols-2">
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="patient_name" class="rounded border-hairline text-brand focus:ring-brand-bright"> Patient name</label>
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="patient_details" class="rounded border-hairline text-brand focus:ring-brand-bright"> Patient demographics</label>
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="doctor_name" class="rounded border-hairline text-brand focus:ring-brand-bright"> Doctor name</label>
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="doctor_details" class="rounded border-hairline text-brand focus:ring-brand-bright"> Doctor credentials / signature</label>
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="visit_details" class="rounded border-hairline text-brand focus:ring-brand-bright"> Visit date and details</label>
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="diagnosis" class="rounded border-hairline text-brand focus:ring-brand-bright"> Diagnosis / findings</label>
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="treatment" class="rounded border-hairline text-brand focus:ring-brand-bright"> Treatment notes</label>
                    <label class="flex items-center gap-2 text-xs text-ink"><input type="checkbox" data-print-field="prescription_items" class="rounded border-hairline text-brand focus:ring-brand-bright"> Prescription items</label>
                </div>
                <p class="mt-1.5 text-[0.68rem] text-mute">All fields are filled by default. Uncheck any fields you want left blank.</p>
            </fieldset>

            <div id="doctorPrintSelectorError" class="hidden rounded-xl border border-danger/30 bg-danger/5 px-3 py-2 text-xs text-danger" role="alert"></div>
            <div id="doctorPrintPrescriptionWarning" class="hidden rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900" role="alert">
                <p class="font-semibold">No medicines are attached to this consultation.</p>
                <p class="mt-1">Continue to generate a prescription print without medicine items, optionally filled with the visit details.</p>
                <div class="mt-3 flex justify-end gap-2">
                    <button id="doctorPrintPrescriptionCancel" type="button" class="rounded-lg border border-amber-300 bg-card px-3 py-1.5 font-semibold text-amber-900 hover:bg-amber-100">Cancel</button>
                    <button id="doctorPrintPrescriptionContinue" type="button" class="rounded-lg bg-amber-700 px-3 py-1.5 font-semibold text-white hover:bg-amber-800">Continue</button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3" role="group" aria-label="Print type">
                <button type="button" data-doctor-print-select-kind="summary" aria-pressed="true" class="rounded-xl border border-brand bg-brand-soft px-3 py-2.5 text-xs font-semibold text-brand">Summary Print</button>
                <button type="button" data-doctor-print-select-kind="prescription" aria-pressed="false" class="rounded-xl border border-hairline bg-card px-3 py-2.5 text-xs font-semibold text-ink hover:bg-canvas">Prescription Print</button>
                <button type="button" data-doctor-print-select-kind="certificate" aria-pressed="false" class="rounded-xl border border-hairline bg-card px-3 py-2.5 text-xs font-semibold text-ink hover:bg-canvas">Medical Certificate Print</button>
            </div>
            <button id="doctorPrintGenerateButton" type="button" aria-busy="false" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-3 py-2.5 text-xs font-semibold text-white hover:bg-[#15803d] disabled:cursor-wait disabled:opacity-80">
                <svg id="doctorPrintGenerateSpinner" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <span id="doctorPrintGenerateLabel">Generate Summary Print</span>
            </button>
        </div>
    </div>
</div>

<div id="doctorPrintPreviewModal" class="hidden fixed inset-0 z-[130] items-center justify-center bg-ink/50 p-3 sm:p-5" role="dialog" aria-modal="true" aria-labelledby="doctorPrintPreviewTitle">
    <div class="flex h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-hairline bg-card shadow-[0_24px_80px_rgba(15,26,21,0.22)]">
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-hairline px-4 py-3 sm:px-5">
            <h2 id="doctorPrintPreviewTitle" class="text-sm font-semibold text-ink">Print preview</h2>
            <div class="flex items-center gap-2">
                <button id="doctorPrintPreviewPrint" type="button" class="inline-flex h-9 items-center gap-2 rounded-xl bg-brand px-3.5 text-xs font-semibold text-white hover:bg-[#15803d]">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                    Print / PDF
                </button>
                <button id="doctorPrintPreviewClose" type="button" class="inline-flex h-9 items-center rounded-xl border border-hairline bg-card px-3.5 text-xs font-semibold text-ink hover:bg-canvas">Close</button>
            </div>
        </div>
        <div id="doctorPrintPreviewError" class="hidden mx-4 mt-3 rounded-xl border border-danger/30 bg-danger/5 px-3 py-2 text-xs text-danger" role="alert"></div>
        <iframe id="doctorPrintPreviewIframe" title="Print preview" src="about:blank" class="min-h-0 flex-1 border-0 bg-canvas"></iframe>
    </div>
</div>
<iframe id="doctorPrintDirectIframe" title="Direct print document" aria-hidden="true" class="pointer-events-none fixed bottom-0 right-0 h-px w-px border-0"></iframe>

<script>
    (function () {
        var modal = document.getElementById('doctorPrintSelectorModal');
        var openButton = document.getElementById('headerGeneratePrintsButton');
        var closeButton = document.getElementById('doctorPrintSelectorClose');
        var selectorTitle = document.getElementById('doctorPrintSelectorTitle');
        var selectorDescription = document.getElementById('doctorPrintSelectorDescription');
        var autofillSettings = document.getElementById('doctorPrintAutofillSettings');
        var errorBox = document.getElementById('doctorPrintSelectorError');
        var warningBox = document.getElementById('doctorPrintPrescriptionWarning');
        var continueButton = document.getElementById('doctorPrintPrescriptionContinue');
        var cancelWarningButton = document.getElementById('doctorPrintPrescriptionCancel');
        var generateButton = document.getElementById('doctorPrintGenerateButton');
        var generateButtonLabel = document.getElementById('doctorPrintGenerateLabel');
        var generateSpinner = document.getElementById('doctorPrintGenerateSpinner');
        var kindButtons = modal ? Array.prototype.slice.call(modal.querySelectorAll('[data-doctor-print-select-kind]')) : [];
        var fieldInputs = modal ? Array.prototype.slice.call(modal.querySelectorAll('[data-print-field]')) : [];
        var previewModal = document.getElementById('doctorPrintPreviewModal');
        var previewIframe = document.getElementById('doctorPrintPreviewIframe');
        var previewTitle = document.getElementById('doctorPrintPreviewTitle');
        var previewError = document.getElementById('doctorPrintPreviewError');
        var previewPrintButton = document.getElementById('doctorPrintPreviewPrint');
        var previewCloseButton = document.getElementById('doctorPrintPreviewClose');
        var directPrintIframe = document.getElementById('doctorPrintDirectIframe');
        var context = { appointmentId: null, transactionId: null, prescriptionId: null, hasPrescription: false };
        var blankShellOnly = false;
        var activeKind = 'summary';
        var nextPrintRequestId = 0;
        var previewRequestId = 0;
        var directRequestId = 0;
        var readinessTimeout = null;

        if (!modal || !previewModal || !previewIframe) return;

        function clearReadinessTimeout() {
            if (readinessTimeout !== null) {
                window.clearTimeout(readinessTimeout);
                readinessTimeout = null;
            }
        }

        function startReadinessTimeout(requestId, direct) {
            clearReadinessTimeout();
            readinessTimeout = window.setTimeout(function () {
                var requestIsPending = direct
                    ? directRequestId === requestId
                    : previewRequestId === requestId;
                if (!requestIsPending) return;
                previewRequestId = 0;
                directRequestId = 0;
                readinessTimeout = null;
                setGenerateLoading(false);
                showError('The print document did not finish loading. Please try again.');
            }, 20000);
        }

        function showError(message) {
            if (!errorBox) return;
            errorBox.textContent = message || '';
            errorBox.classList.toggle('hidden', !message);
        }

        function showPreviewError(message) {
            if (!previewError) return;
            previewError.textContent = message || '';
            previewError.classList.toggle('hidden', !message);
        }

        function showWarning(visible) {
            if (warningBox) warningBox.classList.toggle('hidden', !visible);
        }

        function selectedFields() {
            if (blankShellOnly) return [];
            return fieldInputs.filter(function (input) { return input.checked; }).map(function (input) {
                return input.getAttribute('data-print-field');
            });
        }

        function setActiveKind(kind) {
            if (['summary', 'prescription', 'certificate'].indexOf(kind) === -1) return;
            activeKind = kind;
            kindButtons.forEach(function (button) {
                var active = button.getAttribute('data-doctor-print-select-kind') === kind;
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
                button.classList.toggle('border-brand', active);
                button.classList.toggle('bg-brand-soft', active);
                button.classList.toggle('text-brand', active);
                button.classList.toggle('border-hairline', !active);
                button.classList.toggle('bg-card', !active);
                button.classList.toggle('text-ink', !active);
            });
            if (generateButtonLabel) generateButtonLabel.textContent = generateLabel(kind);
        }

        function generateLabel(kind) {
            var label = kind === 'summary' ? 'Summary' : (kind === 'prescription' ? 'Prescription' : 'Medical Certificate');
            return 'Generate ' + label + ' Print';
        }

        function setGenerateLoading(loading) {
            if (!generateButton) return;
            generateButton.disabled = loading;
            generateButton.setAttribute('aria-busy', loading ? 'true' : 'false');
            if (autofillSettings) autofillSettings.disabled = loading;
            if (generateSpinner) generateSpinner.classList.toggle('hidden', !loading);
            if (generateButtonLabel) {
                generateButtonLabel.textContent = loading ? 'Preparing print...' : generateLabel(activeKind);
            }
        }

        function openSelector(seed, preferredKind, blankOnly) {
            seed = seed || {};
            clearReadinessTimeout();
            previewRequestId = 0;
            directRequestId = 0;
            setGenerateLoading(false);
            blankShellOnly = !!blankOnly || !(seed.transactionId || seed.appointmentId || seed.prescriptionId);
            context = blankShellOnly
                ? { appointmentId: null, transactionId: null, prescriptionId: null, hasPrescription: false }
                : {
                    appointmentId: seed.appointmentId != null ? String(seed.appointmentId) : null,
                    transactionId: seed.transactionId != null ? String(seed.transactionId) : null,
                    prescriptionId: seed.prescriptionId != null ? String(seed.prescriptionId) : null,
                    hasPrescription: seed.hasPrescription != null ? !!seed.hasPrescription : !!seed.prescriptionId
                };
            fieldInputs.forEach(function (input) { input.checked = true; });
            if (autofillSettings) autofillSettings.classList.toggle('hidden', blankShellOnly);
            if (selectorTitle) selectorTitle.textContent = blankShellOnly ? 'Generate blank prints' : 'Generate prints for this visit';
            if (selectorDescription) {
                    selectorDescription.textContent = blankShellOnly
                        ? ''
                        : 'All visit details are selected by default. Uncheck any fields you want left blank.';
                    selectorDescription.classList.toggle('hidden', blankShellOnly);
            }
            setActiveKind(preferredKind || 'summary');
            showError('');
            showWarning(false);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeSelector() {
            clearReadinessTimeout();
            previewRequestId = 0;
            directRequestId = 0;
            setGenerateLoading(false);
            previewIframe.srcdoc = '';
            if (directPrintIframe) directPrintIframe.srcdoc = '';
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            showWarning(false);
            showError('');
        }

        function closePreview() {
            previewRequestId = 0;
            previewModal.classList.add('hidden');
            previewModal.classList.remove('flex');
            previewIframe.srcdoc = '';
            showPreviewError('');
        }

        function printUrl(kind) {
            var query = new URLSearchParams();
            query.set('fill', selectedFields().join(','));
            if (context.appointmentId) query.set('appointment_id', context.appointmentId);

            if (kind === 'summary') {
                return context.transactionId
                    ? "{{ url('/print/consultations') }}/" + encodeURIComponent(context.transactionId) + '?' + query.toString()
                    : "{{ url('/print/consultation-shell') }}?" + query.toString();
            }
            if (kind === 'prescription') {
                if (context.prescriptionId) {
                    return "{{ url('/print/prescriptions') }}/" + encodeURIComponent(context.prescriptionId) + '?' + query.toString();
                }
                if (context.transactionId) query.set('transaction_id', context.transactionId);
                return "{{ url('/print/prescription-shell') }}?" + query.toString();
            }
            if (context.transactionId) query.set('transaction_id', context.transactionId);
            query.set('embed', '1');
            return "{{ url('/print/medical-certificate') }}?" + query.toString();
        }

        function openPreview(kind) {
            setGenerateLoading(true);
            showError('');
            showPreviewError('');
            var title = kind === 'summary' ? 'Consultation Summary' : (kind === 'prescription' ? 'Prescription' : 'Medical Certificate');
            if (previewTitle) previewTitle.textContent = title;
            previewModal.classList.add('hidden');
            previewModal.classList.remove('flex');
            previewIframe.srcdoc = '';
            var requestId = ++nextPrintRequestId;
            previewRequestId = requestId;
            directRequestId = 0;
            startReadinessTimeout(requestId, false);

            var headers = { Accept: 'text/html' };
            var url = printUrl(kind);
            try {
                var token = window.localStorage ? window.localStorage.getItem('api_token') : null;
                if (token) headers.Authorization = 'Bearer ' + token;
            } catch (_) {}
            fetch(url, { method: 'GET', headers: headers, credentials: 'same-origin' })
                .then(function (response) {
                    return response.text().then(function (html) {
                        if (!response.ok || !html) throw new Error('The print preview could not be loaded (' + response.status + ').');
                        return html;
                    });
                })
                .then(function (html) {
                    if (previewRequestId !== requestId) return;
                    previewIframe.setAttribute('data-print-query', new URL(url, window.location.href).search);
                    previewIframe.setAttribute('data-print-request-id', String(requestId));
                    previewIframe.srcdoc = html;
                })
                .catch(function (error) {
                    if (previewRequestId !== requestId) return;
                    previewRequestId = 0;
                    clearReadinessTimeout();
                    setGenerateLoading(false);
                    showError(error && error.message ? error.message : 'The print preview could not be loaded.');
                });
        }

        function openDirectPrint(kind) {
            setGenerateLoading(true);
            showError('');
            if (!directPrintIframe) {
                setGenerateLoading(false);
                showError('The print frame is unavailable. Please try again.');
                return;
            }

            var requestId = ++nextPrintRequestId;
            directRequestId = requestId;
            previewRequestId = 0;
            startReadinessTimeout(requestId, true);
            var headers = { Accept: 'text/html' };
            var url = printUrl(kind);
            try {
                var token = window.localStorage ? window.localStorage.getItem('api_token') : null;
                if (token) headers.Authorization = 'Bearer ' + token;
            } catch (_) {}
            fetch(url, { method: 'GET', headers: headers, credentials: 'same-origin' })
                .then(function (response) {
                    return response.text().then(function (html) {
                        if (!response.ok || !html) throw new Error('The print document could not be loaded (' + response.status + ').');
                        return html;
                    });
                })
                .then(function (html) {
                    if (directRequestId !== requestId) return;
                    directPrintIframe.setAttribute('data-print-query', new URL(url, window.location.href).search);
                    directPrintIframe.setAttribute('data-print-request-id', String(requestId));
                    directPrintIframe.srcdoc = html;
                })
                .catch(function (error) {
                    if (directRequestId !== requestId) return;
                    directRequestId = 0;
                    clearReadinessTimeout();
                    setGenerateLoading(false);
                    showError(error && error.message ? error.message : 'The print document could not be loaded.');
                });
        }

        function handlePrintAction(kind) {
            showError('');
            showWarning(false);
            if (kind === 'prescription' && (context.appointmentId || context.transactionId) && !context.hasPrescription) {
                showWarning(true);
                return;
            }
            if (blankShellOnly) openDirectPrint(kind);
            else openPreview(kind);
        }

        if (openButton) openButton.addEventListener('click', function () { openSelector(null, 'summary', true); });
        if (closeButton) closeButton.addEventListener('click', closeSelector);
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeSelector();
        });
        kindButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                setActiveKind(button.getAttribute('data-doctor-print-select-kind'));
            });
        });
        if (generateButton) generateButton.addEventListener('click', function () { handlePrintAction(activeKind); });
        if (continueButton) continueButton.addEventListener('click', function () {
            showWarning(false);
            openPreview('prescription');
        });
        if (cancelWarningButton) cancelWarningButton.addEventListener('click', function () { showWarning(false); });
        if (previewCloseButton) previewCloseButton.addEventListener('click', closePreview);
        previewModal.addEventListener('click', function (event) {
            if (event.target === previewModal) closePreview();
        });
        if (previewPrintButton) previewPrintButton.addEventListener('click', function () {
            var frame = previewIframe.contentWindow;
            if (frame) {
                frame.focus();
                frame.print();
            }
        });

        window.addEventListener('message', function (event) {
            if ((event.origin !== window.location.origin && event.origin !== 'null') || !event.data || event.data.type !== 'doctor-print-ready') return;
            if (previewRequestId && event.source === previewIframe.contentWindow &&
                event.data.frameId === previewIframe.id && String(event.data.requestId) === String(previewRequestId)) {
                previewRequestId = 0;
                clearReadinessTimeout();
                setGenerateLoading(false);
                previewModal.classList.remove('hidden');
                previewModal.classList.add('flex');
                return;
            }
            if (directRequestId && directPrintIframe && event.source === directPrintIframe.contentWindow &&
                event.data.frameId === directPrintIframe.id && String(event.data.requestId) === String(directRequestId)) {
                directRequestId = 0;
                clearReadinessTimeout();
                setGenerateLoading(false);
                var frame = directPrintIframe.contentWindow;
                if (!frame) {
                    showError('The print document could not be opened.');
                    return;
                }
                try {
                    frame.focus();
                    frame.print();
                } catch (error) {
                    showError(error && error.message ? error.message : 'The print dialog could not be opened.');
                }
            }
        });

        var fillAllButton = document.getElementById('doctorPrintFillAll');
        var clearAllButton = document.getElementById('doctorPrintClearAll');
        if (fillAllButton) fillAllButton.addEventListener('click', function () {
            fieldInputs.forEach(function (input) { input.checked = true; });
        });
        if (clearAllButton) clearAllButton.addEventListener('click', function () {
            fieldInputs.forEach(function (input) { input.checked = false; });
        });
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            if (!previewModal.classList.contains('hidden')) closePreview();
            else if (!modal.classList.contains('hidden')) closeSelector();
        });

        fieldInputs.forEach(function (input) { input.checked = true; });
        window.openDoctorPrintSelector = function (seed, preferredKind) { openSelector(seed, preferredKind, false); };
    })();
</script>
