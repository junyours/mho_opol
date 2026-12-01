<?php

namespace App\Http\Controllers;

use App\Models\AppointmentService;
use App\Models\LogEntry;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\TreasuryRecord;
use App\Models\User;
use Illuminate\Http\Request;

class TreasuryController extends Controller
{
    private const ALLOWED_ROLES = ['receptionist', 'admin', 'doctor'];

    public function summary(Request $request)
    {
        $this->authorizeAccess($request->user());

        $today = now()->toDateString();

        $record = TreasuryRecord::query()
            ->with(['recordedBy'])
            ->where('record_date', $today)
            ->first();

        return response()->json([
            'today' => $today,
            'today_recorded' => (bool) $record,
            'record' => $record,
            'totals' => $this->computeTotals(now()->startOfDay(), now()->endOfDay()),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess($request->user());

        $data = $request->validate([
            'cash_on_hand' => ['required', 'numeric', 'min:0'],
            'confirm' => ['sometimes', 'boolean'],
        ]);

        $today = now()->toDateString();
        $start = now()->startOfDay();
        $end = now()->endOfDay();

        $existing = TreasuryRecord::query()->where('record_date', $today)->first();
        if ($existing && strtolower((string) $existing->status) !== 'invalidated') {
            return response()->json([
                'message' => 'Today\'s income has already been recorded and remitted.',
                'code' => 'TODAY_ALREADY_RECORDED',
            ], 422);
        }
        if ($existing) {
            // The previous record was invalidated by an admin, so the receptionist
            // may re-record today's income. Supersede the invalidated record.
            $existing->delete();
        }

        $totals = $this->computeTotals($start, $end);
        $cash = round((float) $data['cash_on_hand'], 2);
        $difference = round($cash - (float) $totals['total_income'], 2);
        $status = abs($difference) < 0.005 ? 'matched' : 'mismatched';

        // Validate mode: assess the cash against today's income WITHOUT saving.
        // The record is only created when the receptionist confirms (confirm=true).
        if (! $request->boolean('confirm')) {
            return response()->json([
                'message' => $status === 'matched'
                    ? 'Your cash on hand matches the recorded income.'
                    : 'Your total cash on hand does not match the recorded income.',
                'assessment' => true,
                'status' => $status,
                'difference' => $difference,
                'totals' => $totals,
                'cash_on_hand' => $cash,
            ]);
        }

        $record = TreasuryRecord::create([
            'recorded_by' => (int) $request->user()->user_id,
            'record_date' => $today,
            'total_patients_handled' => (int) $totals['total_patients_handled'],
            'total_services_covered' => (int) $totals['total_services_covered'],
            'total_income' => $totals['total_income'],
            'cash_on_hand' => $cash,
            'difference' => $difference,
            'status' => $status,
        ]);

        LogEntry::write(
            (int) $request->user()->user_id,
            'treasury_recorded',
            'treasury_records',
            (int) $record->treasury_id,
            [
                'record_date' => $today,
                'total_income' => $totals['total_income'],
                'cash_on_hand' => $cash,
                'status' => $status,
            ]
        );

        return response()->json([
            'message' => 'Today\'s income recorded successfully.',
            'record' => $record->load('recordedBy'),
            'totals' => $totals,
        ], 201);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request->user());

        $perPage = (int) $request->query('per_page', 10);
        if ($perPage < 1) {
            $perPage = 10;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $start = $this->normalizeDate($request->query('start_date'));
        $end = $this->normalizeDate($request->query('end_date'));

        // Legacy single-date param: treat it as a one-day range so existing
        // consumers keep working while callers migrate to start_date/end_date.
        if ($start === null && $end === null) {
            $legacy = $this->normalizeDate($request->query('date'));
            $start = $legacy;
            $end = $legacy;
        }

        // A one-sided range stays open-ended on the missing side, so "from"
        // alone means "everything since" rather than a single day.
        $records = TreasuryRecord::query()
            ->with(['recordedBy', 'overriddenBy'])
            ->when($start !== null, fn ($q) => $q->where('record_date', '>=', $start))
            ->when($end !== null, fn ($q) => $q->where('record_date', '<=', $end))
            ->orderByDesc('record_date')
            ->orderByDesc('treasury_id')
            ->paginate($perPage);

        return $records;
    }

    public function show(Request $request, TreasuryRecord $record)
    {
        $this->authorizeAccess($request->user());

        return $record->load(['recordedBy', 'overriddenBy']);
    }

    public function override(Request $request, TreasuryRecord $record)
    {
        $user = $request->user();
        if (! $user || strtolower((string) $user->role) !== 'admin') {
            abort(403);
        }

        $data = $request->validate([
            'override_total_patients_handled' => ['nullable', 'integer', 'min:0'],
            'override_total_services_covered' => ['nullable', 'integer', 'min:0'],
            'override_total_income' => ['nullable', 'numeric', 'min:0'],
            'override_cash_on_hand' => ['nullable', 'numeric', 'min:0'],
            'override_notes' => ['nullable', 'string'],
            'set_invalidated' => ['sometimes', 'boolean'],
        ]);

        $setInvalidated = $request->boolean('set_invalidated');

        // Snapshot the values before the correction so the audit trail shows
        // exactly what the administrator changed.
        $before = [
            'patients' => (int) $record->total_patients_handled,
            'services' => (int) $record->total_services_covered,
            'income' => round((float) $record->total_income, 2),
            'cash' => round((float) $record->cash_on_hand, 2),
            'status' => (string) $record->status,
        ];

        $record->update([
            'overridden_by' => (int) $user->user_id,
            'overridden_at' => now(),
            'status' => $setInvalidated ? 'invalidated' : $record->status,
            'override_total_patients_handled' => array_key_exists('override_total_patients_handled', $data) && $data['override_total_patients_handled'] !== null ? (int) $data['override_total_patients_handled'] : null,
            'override_total_services_covered' => array_key_exists('override_total_services_covered', $data) && $data['override_total_services_covered'] !== null ? (int) $data['override_total_services_covered'] : null,
            'override_total_income' => array_key_exists('override_total_income', $data) && $data['override_total_income'] !== null ? round((float) $data['override_total_income'], 2) : null,
            'override_cash_on_hand' => array_key_exists('override_cash_on_hand', $data) && $data['override_cash_on_hand'] !== null ? round((float) $data['override_cash_on_hand'], 2) : null,
            'override_notes' => isset($data['override_notes']) && trim((string) $data['override_notes']) !== '' ? trim((string) $data['override_notes']) : null,
        ]);

        // Effective values after the correction (an override that was left
        // blank keeps the recorded figure).
        $after = [
            'patients' => $record->override_total_patients_handled !== null ? (int) $record->override_total_patients_handled : (int) $record->total_patients_handled,
            'services' => $record->override_total_services_covered !== null ? (int) $record->override_total_services_covered : (int) $record->total_services_covered,
            'income' => $record->override_total_income !== null ? round((float) $record->override_total_income, 2) : round((float) $record->total_income, 2),
            'cash' => $record->override_cash_on_hand !== null ? round((float) $record->override_cash_on_hand, 2) : round((float) $record->cash_on_hand, 2),
            'status' => (string) $record->status,
        ];

        LogEntry::write(
            (int) $user->user_id,
            $setInvalidated ? 'treasury_invalidated' : 'treasury_overridden',
            'treasury_records',
            (int) $record->treasury_id,
            [
                'record_date' => (string) $record->record_date,
                'recorded_by' => $this->userDisplayName($record->recordedBy, 'Unknown'),
                'changed_by' => $this->userDisplayName($user, 'Administrator'),
                'status_before' => $before['status'],
                'status_after' => $after['status'],
                'patients_before' => $before['patients'],
                'patients_after' => $after['patients'],
                'services_before' => $before['services'],
                'services_after' => $after['services'],
                'income_before' => $before['income'],
                'income_after' => $after['income'],
                'cash_before' => $before['cash'],
                'cash_after' => $after['cash'],
                'notes' => $record->override_notes,
                'invalidated' => $setInvalidated,
                'fields' => array_keys($data),
            ]
        );

        $this->notifyReceptionistsOfOverride($record, $user, $setInvalidated);

        return $record->refresh()->load(['recordedBy', 'overriddenBy']);
    }

    /**
     * Tells the front desk that a remittance it filed has been changed.
     *
     * The day's collection is recorded by whoever was on the desk, so the alert
     * goes to that account; when the record was filed by somebody else (or that
     * account is no longer active) every receptionist is told instead, so the
     * change is never announced to nobody.
     *
     * The notification is typed `payment` (treasury has no type of its own) and
     * carries no reference row - `notifications.reference_table` has no treasury
     * entry - so the header recognises it by the `[Treasury ...]` marker its
     * message opens with and routes the front desk to the Treasury screen.
     */
    private function notifyReceptionistsOfOverride(TreasuryRecord $record, User $admin, bool $invalidated): void
    {
        $record->loadMissing('recordedBy');
        $recorder = $record->recordedBy;

        $date = $record->record_date ? $record->record_date->format('F j, Y') : 'today';
        $adminName = $this->userDisplayName($admin, 'An administrator');
        $recordNo = (int) $record->treasury_id;

        if ($invalidated) {
            $title = 'Treasury Invalidated';
            $message = '[Treasury Invalidated] '.$adminName.' invalidated the '.$date
                .' remittance (record #'.$recordNo.'). Record the day\'s income again with the correct cash on hand.';
        } else {
            $income = $record->override_total_income !== null ? (float) $record->override_total_income : (float) $record->total_income;
            $cash = $record->override_cash_on_hand !== null ? (float) $record->override_cash_on_hand : (float) $record->cash_on_hand;

            $title = 'Treasury Overridden';
            $message = '[Treasury Overridden] '.$adminName.' corrected the '.$date
                .' remittance (record #'.$recordNo.') to ₱'.number_format($income, 2)
                .' income against ₱'.number_format($cash, 2).' cash on hand.';
        }

        // The account that filed the remittance is told first; if it can no
        // longer receive alerts, every receptionist is told instead so the
        // correction is never announced to nobody.
        $recorderId = ($recorder && strtolower((string) $recorder->status) === 'active')
            ? (int) $recorder->user_id
            : null;

        try {
            if ($recorderId !== null) {
                Notification::notifyUsers([$recorderId], $message, 'payment', $title);
                return;
            }

            Notification::notifyReceptionists($message, 'payment', $title);
        } catch (\Throwable $e) {
            // The correction is already saved; a failed alert must not turn the
            // request into an error.
        }
    }

    public function printReceipt(Request $request, TreasuryRecord $record)
    {
        $this->authorizeAccess($request->user());

        $record->loadMissing(['recordedBy']);

        $income = $record->override_total_income !== null ? (float) $record->override_total_income : (float) $record->total_income;
        $cash = $record->override_cash_on_hand !== null ? (float) $record->override_cash_on_hand : (float) $record->cash_on_hand;
        $services = $record->override_total_services_covered !== null ? (int) $record->override_total_services_covered : (int) $record->total_services_covered;

        return response()->view('print.remit_receipt', [
            'clinicName' => 'OPOL PRIMARY HEALTHCARE CLINIC',
            'embedded' => $request->boolean('embed'),
            'reportPeriodLabel' => $record->record_date ? $record->record_date->format('F j, Y') : '',
            'generatedOn' => $record->created_at ?: now(),
            'generatedBy' => $this->userDisplayName($record->recordedBy, 'Administrator'),
            'generatedByRole' => $this->roleLabel($record->recordedBy?->role),
            'summary' => [
                'total_services_covered' => $services,
                'total_income' => $income,
                'remitted_cash' => $cash,
            ],
        ]);
    }

    private function computeTotals(\Carbon\Carbon $start, \Carbon\Carbon $end): array
    {
        $paidToday = Transaction::query()
            ->with('appointment')
            ->where('payment_status', 'paid')
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('transaction_datetime', [$start, $end])
                    ->orWhere(function ($w) use ($start, $end) {
                        $w->whereNull('transaction_datetime')
                            ->whereBetween('created_at', [$start, $end]);
                    });
            })
            ->get();

        $totalIncome = round((float) $paidToday->sum(fn ($t) => (float) ($t->amount ?? 0) - (float) ($t->discount_amount ?? 0)), 2);
        $totalPatients = $paidToday->pluck('appointment.patient_id')->filter()->unique()->count();

        $appointmentIds = $paidToday->pluck('appointment_id')->filter()->unique()->values();
        $totalServices = $appointmentIds->isNotEmpty()
            ? AppointmentService::query()->whereIn('appointment_id', $appointmentIds)->count()
            : 0;

        return [
            'total_income' => $totalIncome,
            'total_services_covered' => (int) $totalServices,
            'total_patients_handled' => (int) $totalPatients,
        ];
    }

    private function authorizeAccess(?User $user): void
    {
        if (! $user || ! in_array(strtolower((string) $user->role), self::ALLOWED_ROLES, true)) {
            abort(403);
        }
    }

    private function userDisplayName($user, string $fallback = 'User'): string
    {
        if (! $user) {
            return $fallback;
        }

        $name = trim(implode(' ', array_filter([
            $user->firstname ?? null,
            $user->middlename ?? null,
            $user->lastname ?? null,
        ], function ($value) {
            return trim((string) $value) !== '';
        })));

        if ($name !== '') {
            return $name;
        }

        return trim((string) ($user->email ?? '')) !== '' ? (string) $user->email : $fallback;
    }

    private function roleLabel(?string $role): string
    {
        return match (strtolower(trim((string) $role))) {
            'admin' => 'Admin',
            'doctor' => 'Doctor',
            'receptionist' => 'Receptionist',
            'laboratory_personnel' => 'Laboratory Personnel',
            'triage_staff' => 'Triage Staff',
            'patient' => 'Patient',
            default => 'Administrator',
        };
    }
}
