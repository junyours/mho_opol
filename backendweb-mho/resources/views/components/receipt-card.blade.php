@props(['transaction' => null])
@php
    $tx = $transaction;
    $txAppt = $tx?->appointment;
    $txPatient = $txAppt?->patient;
    $txDoctor = $txAppt?->doctor;
    $txServices = $tx ? collect($txAppt?->services ?? []) : collect();
    $txGross = $tx ? (float) $tx->amount : 0;
    $txDisc = $tx ? (float) $tx->discount_amount : 0;
    $txNet = max(0, $txGross - $txDisc);
    $txPaid = $tx ? (float) $tx->money_paid : 0;
    $txChange = $tx ? (float) $tx->money_change : 0;
    $txPending = $tx && strtolower((string) $tx->payment_status) === 'pending';
    $txFmt = fn ($v) => 'PHP ' . number_format((float) $v, 2);
    $txPatientName = $txPatient ? trim(implode(' ', array_filter([$txPatient->firstname, $txPatient->middlename, $txPatient->lastname]))) : '-';
    $txDoctorName = $txDoctor ? trim(implode(' ', array_filter([$txDoctor->firstname, $txDoctor->lastname]))) : '-';
    $txDate = $tx && $tx->transaction_datetime ? mho_datetime($tx->transaction_datetime) : '-';
@endphp
<div id="receiptRoot" data-state="finalized" class="max-w-sm mx-auto">
    <div class="receipt-shell bg-white border border-slate-200 rounded-t-2xl px-6 pt-6 pb-5">

        {{-- ===== HEADER ===== --}}
        <div class="flex flex-col items-center text-center">
            <img src="{{ asset('images/MHOLogoV2.png') }}" alt="Opol MHO logo" class="letterhead-logo mb-2">
            <div class="text-[0.68rem] uppercase tracking-[0.3em] text-slate-400">Opol Primary Healthcare</div>
            <div class="text-[0.68rem] text-slate-400">Municipal Health Office</div>

            <div class="mt-3 receipt-accent">
                <span class="state-finalized text-base font-bold tracking-wide">OFFICIAL RECEIPT</span>
                <span class="state-review text-base font-bold tracking-wide">PAYMENT REVIEW</span>
            </div>

            <div class="mt-1 flex items-center gap-2 text-[0.72rem] text-slate-400">
                <span>Ref #<span class="receipt-txn-id">{{ $tx ? ($tx->reference_number ?: '-') : '' }}</span></span>
                <span id="receiptMeta">@if ($tx) ·  {{ $txDate }} @else ·  - @endif</span>
            </div>
        </div>

        <div class="border-t border-dashed border-slate-300 my-4"></div>

        {{-- ===== PATIENT / DOCTOR ===== --}}
        <div class="space-y-1 text-[0.85rem]">
            <div class="flex justify-between gap-3">
                <span class="text-slate-500">Patient</span>
                <span class="receipt-patient font-semibold text-slate-900 text-right">{{ $txPatientName }}</span>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-slate-500">Doctor</span>
                <span class="receipt-doctor font-semibold text-slate-900 text-right">{{ $txDoctorName }}</span>
            </div>
        </div>

        {{-- ===== SERVICES ===== --}}
        <div class="border-t border-dashed border-slate-300 mt-4 pt-3">
            <div class="text-[0.68rem] uppercase tracking-widest text-slate-400 mb-2">Services</div>
            <div class="receipt-services space-y-1 text-[0.85rem] receipt-figures">
                @forelse ($txServices as $txSvc)
                    <div class="flex justify-between text-[0.85rem] receipt-figures">
                        <span class="text-slate-700">{{ $txSvc->service_name }}</span>
                        <span class="text-slate-800 font-medium">{{ $txFmt($txSvc->price) }}</span>
                    </div>
                @empty
                    <div class="flex justify-between text-slate-400">
                        <span>-</span>
                        <span>-</span>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ===== AMOUNTS ===== --}}
        <div class="border-t border-dashed border-slate-300 mt-4 pt-3 space-y-1 text-[0.85rem] receipt-figures">
            <div class="flex justify-between">
                <span class="text-slate-500">Gross Amount</span>
                <span class="receipt-gross text-slate-700">{{ $txPending ? '-' : $txFmt($txGross) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Discount Type</span>
                <span class="receipt-discount-type text-slate-700">{{ $txPending ? '-' : ($tx ? $tx->discount_type : 'none') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Discount Amount</span>
                <span class="receipt-discount-amount text-slate-700">{{ $txPending ? '-' : $txFmt($txDisc) }}</span>
            </div>
        </div>

        <div class="border-t border-dashed border-slate-300 mt-3 pt-3 receipt-figures">
            <div class="flex justify-between items-baseline">
                <span class="text-sm font-bold text-slate-900">Net Amount</span>
                <span class="receipt-net text-base font-bold text-slate-900">{{ $txPending ? '-' : $txFmt($txNet) }}</span>
            </div>
        </div>

        <div class="mt-3 space-y-1 text-[0.85rem] receipt-figures">
            <div class="flex justify-between">
                <span class="text-slate-500">Payment Mode</span>
                <span class="receipt-mode text-slate-700 capitalize">{{ $txPending ? '-' : ($tx ? $tx->payment_mode : 'cash') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Transaction Date</span>
                <span class="receipt-date text-slate-700">{{ $txDate }}</span>
            </div>
        </div>

        {{-- ===== PAID / CHANGE ===== --}}
        <div class="border-t-2 border-dashed border-slate-400 mt-4 pt-3 receipt-figures">
            <div class="flex justify-between items-baseline">
                <span class="text-slate-600">Paid</span>
                <span class="receipt-paid receipt-accent text-lg font-bold">{{ $txPending ? '-' : $txFmt($txPaid) }}</span>
            </div>
            <div class="flex justify-between items-baseline mt-1">
                <span class="text-slate-500">Change</span>
                <span class="receipt-change font-semibold text-slate-700">{{ $txPending ? '-' : $txFmt($txChange) }}</span>
            </div>
        </div>

        <div class="border-t border-dashed border-slate-300 mt-4 pt-3 text-center">
            <div class="state-finalized text-[0.72rem] text-slate-400">Thank you for your payment!</div>
            <div class="state-review text-[0.72rem] text-amber-700">Please verify before confirming.</div>
        </div>
    </div>

    {{-- torn perforated edge --}}
    <div class="receipt-torn" aria-hidden="true"></div>
</div>
