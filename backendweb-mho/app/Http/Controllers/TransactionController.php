<?php

namespace App\Http\Controllers;

use App\Events\AppointmentSlotUpdated;
use App\Models\Appointment;
use App\Models\LogEntry;
use App\Models\Notification;
use App\Models\Queue;
use App\Models\Transaction;
use App\Support\EncryptedFile;
use App\Support\PiiSearch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'patient_id' => ['nullable', 'integer'],
            'processed_by' => ['nullable', 'integer', 'exists:users,user_id'],
            'service_id' => ['nullable', 'integer', 'exists:services,service_id'],
            'search' => ['nullable', 'string'],
            'order' => ['nullable', 'in:latest,oldest'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'appointment_type' => ['nullable', 'string'],
            'payment_status' => ['nullable', 'string'],
            'group_by_patient' => ['nullable', 'boolean'],
        ]);

        $query = Transaction::with([
            'appointment.patient',
            'appointment.doctor',
            'appointment.services',
            // Only the fields the "Processed by" column and its profile link
            // need - the full user record would add ~1.5 KB to every row.
            'processedByUser' => fn ($q) => $q->select(['user_id', 'firstname', 'middlename', 'lastname', 'role', 'designation']),
        ]);

        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            $query->whereHas('appointment', function ($q) use ($currentUser) {
                $q->whereIn('patient_id', $currentUser->accessiblePatientIds());
            });
        } elseif ($request->filled('patient_id')) {
            $patientId = (int) $request->query('patient_id');
            $query->whereHas('appointment', function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            });
        }

        // "Transactions this receptionist handled" - the staff profile filters
        // on the column rather than the audit log, which only covers part of the
        // history.
        if ($request->filled('processed_by')) {
            $query->where('processed_by', (int) $request->query('processed_by'));
        }

        if ($request->filled('service_id')) {
            $serviceId = (int) $request->query('service_id');
            $query->whereHas('appointment.services', function ($q) use ($serviceId) {
                $q->where('services.service_id', $serviceId);
            });
        }

        // appointment_type lives on the appointment, not the transaction, so it
        // is matched through the relation. The filter UI sends "walk-in" while
        // the column stores "walk_in", so the value is normalised here.
        if ($request->filled('appointment_type')) {
            $appointmentType = str_replace('-', '_', strtolower(trim((string) $request->query('appointment_type'))));
            if ($appointmentType === 'walkin') {
                $appointmentType = 'walk_in';
            }

            if (in_array($appointmentType, ['walk_in', 'scheduled'], true)) {
                $query->whereHas('appointment', function ($q) use ($appointmentType) {
                    $q->where('appointment_type', $appointmentType);
                });
            }
        }

        if ($request->filled('payment_status')) {
            $paymentStatus = strtolower(trim((string) $request->query('payment_status')));
            if (in_array($paymentStatus, ['pending', 'paid', 'failed'], true)) {
                $query->where('payment_status', $paymentStatus);
            }
        }

        $search = trim((string) $request->query('search', ''));
        $searchActive = $search !== '';

        // Snapshot of the filters only - the search predicate is added to a
        // copy so the PHP fallback below still sees the unfiltered candidate set.
        $baseQuery = clone $query;

        if ($searchActive) {
            $contains = '%'.$search.'%';

            $query->where(function ($q) use ($search, $contains) {
                $q->where('reference_number', 'like', $contains);

                if (is_numeric($search)) {
                    $q->orWhere('transaction_id', (int) $search);
                }

                // The patient's name is encrypted, so only a complete value can
                // be matched from the blind index; partial matches fall through
                // to searchTransactionsInPhp().
                $q->orWhereHas('appointment.patient', function ($p) use ($search, $contains) {
                    $p->where('email', 'like', $contains);
                    PiiSearch::orWhereIndexed($p, $search);
                });
            });
        }

        if ($request->filled('start_date') || $request->filled('end_date')) {
            $startRaw = $request->query('start_date');
            $endRaw = $request->query('end_date');
            $start = $startRaw ? Carbon::parse($startRaw)->startOfDay() : null;
            $end = $endRaw ? Carbon::parse($endRaw)->endOfDay() : null;

            // A one-sided range stays open-ended on the missing side, so "from"
            // alone means "everything since" rather than a single day.
            if ($start || $end) {
                $query->where(function ($q) use ($start, $end) {
                    $q->whereBetween('transaction_datetime', [
                        $start ?: '1970-01-01 00:00:00',
                        $end ?: '2999-12-31 23:59:59',
                    ])->orWhere(function ($w) use ($start, $end) {
                        $w->whereNull('transaction_datetime');
                        if ($start) {
                            $w->where('created_at', '>=', $start);
                        }
                        if ($end) {
                            $w->where('created_at', '<=', $end);
                        }
                    });
                });
            }
        }

        $order = (string) $request->query('order', 'latest');
        $ordered = $query->orderByRaw('transaction_datetime IS NULL ASC');
        if ($order === 'oldest') {
            $ordered->orderBy('transaction_datetime')->orderBy('transaction_id');
        } else {
            $ordered->orderByDesc('transaction_datetime')->orderByDesc('transaction_id');
        }

        $page = (int) $request->query('page', 1);
        if ($page < 1) {
            $page = 1;
        }

        if ($request->boolean('group_by_patient')) {
            // Collapsing the rows into one row per patient needs the whole
            // filtered set in hand, so the query is not paginated here - the
            // patient count is what gets paginated instead.
            $rows = $ordered->get();

            // Same hybrid fallback as below: when the blind index finds
            // nothing, retry with the patient name resolved to patient ids.
            if ($searchActive && $rows->isEmpty()) {
                $rows = $this->searchTransactionsInPhp($baseQuery, $search, $order);
            }

            return $this->paginateByPatient($rows, $perPage, $page, $order, $request->query());
        }

        $result = $ordered->paginate($perPage);

        // Hybrid search: the blind index only matches complete values, so a
        // partial patient name finds nothing above. Retry with the name
        // resolved to patient ids and the substring rules applied to those.
        if ($searchActive && $result->total() === 0) {
            $result = PiiSearch::paginateCollection(
                $this->searchTransactionsInPhp($baseQuery, $search, $order),
                $perPage,
                $page,
                $request->query()
            );
        }

        return $result;
    }

    /**
     * One row per patient instead of one row per transaction.
     *
     * The patient's most recent transaction is kept as the row, while the fees
     * of every transaction that patient made on that same day are summed into
     * the "day_gross" / "day_discount" / "day_net" attributes, so the list can
     * show the day's billed amount, what was waived, and the cash received.
     * Pagination therefore counts patients, not transactions.
     */
    private function paginateByPatient(Collection $transactions, int $perPage, int $page, string $order, array $query): LengthAwarePaginator
    {
        $groups = [];

        foreach ($transactions as $tx) {
            $key = $this->patientGroupKey($tx);
            $sortKey = $this->transactionSortKey($tx);

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'latest' => $tx,
                    'sortKey' => $sortKey,
                    'day' => $this->transactionDay($tx),
                    'day_gross' => 0.0,
                    'day_discount' => 0.0,
                    'day_net' => 0.0,
                    'day_count' => 0,
                ];
                continue;
            }

            if ($sortKey > $groups[$key]['sortKey']) {
                $groups[$key]['latest'] = $tx;
                $groups[$key]['sortKey'] = $sortKey;
                $groups[$key]['day'] = $this->transactionDay($tx);
            }
        }

        // Every transaction that happened on the kept day counts towards the
        // grouped total shown in the list.
        foreach ($transactions as $tx) {
            $key = $this->patientGroupKey($tx);
            if (! isset($groups[$key])) {
                continue;
            }
            if ($this->transactionDay($tx) !== $groups[$key]['day']) {
                continue;
            }
            $groups[$key]['day_gross'] += (float) ($tx->amount ?? 0);
            $groups[$key]['day_discount'] += (float) ($tx->discount_amount ?? 0);
            $groups[$key]['day_net'] += $this->transactionNet($tx);
            $groups[$key]['day_count']++;
        }

        $rows = [];
        foreach ($groups as $group) {
            $tx = $group['latest'];
            $tx->setAttribute('day_gross', round($group['day_gross'], 2));
            $tx->setAttribute('day_discount', round($group['day_discount'], 2));
            $tx->setAttribute('day_net', round($group['day_net'], 2));
            $tx->setAttribute('day_transaction_count', $group['day_count']);
            $tx->setAttribute('group_day', $group['day']);
            $tx->setAttribute('group_sort_key', $group['sortKey']);
            $rows[] = $tx;
        }

        usort($rows, function ($a, $b) use ($order) {
            $left = (int) $a->getAttribute('group_sort_key');
            $right = (int) $b->getAttribute('group_sort_key');

            return $order === 'oldest' ? ($left <=> $right) : ($right <=> $left);
        });

        $total = count($rows);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));

        return new LengthAwarePaginator(
            array_slice($rows, ($page - 1) * $perPage, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $query]
        );
    }

    /**
     * A transaction without a linked patient is grouped on its own.
     */
    private function patientGroupKey(Transaction $tx): string
    {
        $patient = $tx->appointment ? $tx->appointment->patient : null;

        return $patient ? 'patient:'.$patient->user_id : 'transaction:'.$tx->transaction_id;
    }

    private function transactionDay(Transaction $tx): string
    {
        $raw = $tx->transaction_datetime ?: $tx->created_at;

        return $raw ? Carbon::parse($raw)->toDateString() : '';
    }

    private function transactionSortKey(Transaction $tx): int
    {
        $raw = $tx->transaction_datetime ?: $tx->created_at;
        $timestamp = $raw ? Carbon::parse($raw)->getTimestamp() : 0;

        return ($timestamp * 1000) + (int) $tx->transaction_id;
    }

    private function transactionNet(Transaction $tx): float
    {
        return max(0, (float) $tx->amount - (float) $tx->discount_amount);
    }

    /**
     * Fallback for the transaction search.
     *
     * The patient's name is encrypted and cannot be matched partially in SQL,
     * so PiiSearch::userIdsMatching() resolves it to a list of patient ids
     * first (it inspects every user, not a fixed window). Every remaining
     * predicate - the plaintext reference number and the numeric id - is
     * expressible in SQL, so nothing is decrypted or capped here and a match
     * cannot be skipped.
     *
     * @return Collection<int, Transaction>
     */
    private function searchTransactionsInPhp($baseQuery, string $search, string $order): Collection
    {
        $patientIds = PiiSearch::userIdsMatching($search);
        $contains = '%'.$search.'%';

        $query = (clone $baseQuery)->orderByRaw('transaction_datetime IS NULL ASC');

        if ($order === 'oldest') {
            $query->orderBy('transaction_datetime')->orderBy('transaction_id');
        } else {
            $query->orderByDesc('transaction_datetime')->orderByDesc('transaction_id');
        }

        $query->where(function ($q) use ($search, $contains, $patientIds) {
            $q->where('reference_number', 'like', $contains);

            if (is_numeric($search)) {
                $q->orWhere('transaction_id', (int) $search);
            }

            if ($patientIds !== []) {
                $q->orWhereHas('appointment', function ($appointment) use ($patientIds) {
                    $appointment->whereIn('patient_id', $patientIds);
                });
            }
        });

        return $query->get()->values();
    }

    public function store(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        if ($this->dailyIncomeLockedFor($currentUser)) {
            return response()->json([
                'message' => 'Today\'s income has already been recorded and remitted. No new payments can be recorded until tomorrow.',
                'code' => 'DAILY_INCOME_RECORDED',
            ], 422);
        }

        $data = $request->validate([
            'appointment_id' => ['required', 'exists:appointments,appointment_id'],
            // The money columns are DECIMAL(10,2), so cap them at the largest value
            // they can hold rather than letting MySQL reject the insert.
            'amount' => ['nullable', 'numeric', 'max:99999999.99'],
            'discount_amount' => ['nullable', 'numeric', 'max:99999999.99'],
            'discount_type' => ['nullable', 'in:none,senior,pwd,local_resident'],
            'payment_mode' => ['nullable', 'in:cash,gcash'],
            'payment_status' => ['nullable', 'in:pending,paid,failed'],
            'reference_number' => ['nullable', 'string'],
            'receipt' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'transaction_datetime' => ['nullable', 'date'],
            'visit_datetime' => ['nullable', 'date'],
            'diagnosis' => ['nullable', 'string'],
            'treatment_notes' => ['nullable', 'string'],
            'money_paid' => ['nullable', 'numeric', 'max:99999999.99'],
        ]);

        $appointment = Appointment::query()->with('services')->findOrFail((int) $data['appointment_id']);

        // Only allow transactions for "awaiting_payment" appointments
        $appointmentStatus = strtolower(trim((string) ($appointment->status ?? '')));
        if ($appointmentStatus !== 'awaiting_payment') {
            return response()->json([
                'message' => 'Payment can only be recorded for appointments with "Awaiting_payment" status.',
                'code' => 'APPOINTMENT_NOT_AWAITING_PAYMENT',
                'appointment_status' => $appointmentStatus,
            ], 422);
        }

        if (! isset($data['discount_type'])) {
            $data['discount_type'] = 'none';
        }

        if (! isset($data['amount']) || $data['amount'] === null || $data['amount'] === '') {
            $data['amount'] = (float) $appointment->services->sum(function ($service) {
                return (float) ($service->price ?? 0);
            });
        }

        // Discount rates live here. Senior and PWD share one rate; a pregnant
        // patient is a priority, not a discounted one, so it has no rate.
        // Local residents of the 14 official Opol barangays are fully subsidised.
        $discountRates = [
            'none' => 0.0,
            'pwd' => 0.20,
            'senior' => 0.20,
            'local_resident' => 1.0,
        ];
        $selectedDiscountType = (string) ($data['discount_type'] ?? 'none');
        if (! array_key_exists($selectedDiscountType, $discountRates)) {
            $selectedDiscountType = 'none';
        }
        $data['discount_type'] = $selectedDiscountType;
        $baseAmount = (float) ($data['amount'] ?? 0);
        if ($baseAmount < 0) {
            $baseAmount = 0;
            $data['amount'] = 0;
        }
        $data['discount_amount'] = round($baseAmount * (float) $discountRates[$selectedDiscountType], 2);

        // Handle money_paid and auto-calculate money_change
        if (isset($data['money_paid']) && $data['money_paid'] !== null && $data['money_paid'] !== '') {
            $paid = (float) $data['money_paid'];
            $netAmount = (float) ($data['amount'] ?? 0) - (float) ($data['discount_amount'] ?? 0);
            if ($netAmount < 0) $netAmount = 0;
            $data['money_change'] = round(max(0, $paid - $netAmount), 2);
        }

        if (! isset($data['payment_status']) || ! $data['payment_status']) {
            $data['payment_status'] = 'pending';
        }

        if (($data['payment_status'] ?? 'pending') === 'paid' && (! isset($data['payment_mode']) || ! $data['payment_mode'])) {
            $data['payment_mode'] = 'cash';
        }

        if (array_key_exists('transaction_datetime', $data) && ! $data['transaction_datetime']) {
            unset($data['transaction_datetime']);
        }

        if (($data['payment_status'] ?? 'pending') === 'paid' && (! isset($data['transaction_datetime']) || ! $data['transaction_datetime'])) {
            $data['transaction_datetime'] = now();
        }

        if (! isset($data['reference_number']) || trim((string) $data['reference_number']) === '') {
            $data['reference_number'] = $this->generateReferenceNumber();
        }

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = EncryptedFile::store($request->file('receipt'), 'receipts');
        }
        unset($data['receipt']);

        $transaction = Transaction::where('appointment_id', $data['appointment_id'])->first();
        if ($transaction) {
            $originalPaymentStatus = (string) ($transaction->payment_status ?? '');
            $updateData = $data;
            unset($updateData['appointment_id']);
            if ($receiptPath) {
                EncryptedFile::delete($transaction->receipt_path);
                $updateData['receipt_path'] = $receiptPath;
            }
            // The counter who recorded the payment owns it from then on; a later
            // correction (an admin override, a re-print) must not rewrite that.
            if (! $transaction->processed_by) {
                $updateData['processed_by'] = optional($request->user())->user_id ?: null;
            }
            $transaction->update($updateData);
            $this->markLinkedAppointmentCompleted((int) $transaction->appointment_id);
            $this->broadcastAppointmentChanged((int) $transaction->appointment_id);
            $this->notifyReceptionistsForPaymentStatus($transaction, $originalPaymentStatus, (string) ($transaction->payment_status ?? ''));
            $this->notifyPatientForPaymentStatus($transaction, $originalPaymentStatus, (string) ($transaction->payment_status ?? ''));

            LogEntry::write(
                optional($request->user())->user_id ? (int) $request->user()->user_id : null,
                'transaction_updated',
                'transactions',
                (int) $transaction->transaction_id,
                [
                    'appointment_id' => (int) $transaction->appointment_id,
                    'payment_status' => (string) ($transaction->payment_status ?? ''),
                ]
            );

            return response()->json($transaction->refresh()->load('appointment'), 200);
        }

        if ($receiptPath) {
            $data['receipt_path'] = $receiptPath;
        }

        $data['processed_by'] = optional($request->user())->user_id ?: null;

        $transaction = Transaction::create($data);
        $this->markLinkedAppointmentCompleted((int) $transaction->appointment_id);
        $this->broadcastAppointmentChanged((int) $transaction->appointment_id);
        $this->notifyReceptionistsForPaymentStatus($transaction, null, (string) ($transaction->payment_status ?? ''));
        $this->notifyPatientForPaymentStatus($transaction, null, (string) ($transaction->payment_status ?? ''));

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'transaction_created',
            'transactions',
            (int) $transaction->transaction_id,
            [
                'appointment_id' => (int) $transaction->appointment_id,
                'payment_status' => (string) ($transaction->payment_status ?? ''),
            ]
        );

        return response()->json($transaction->load('appointment'), 201);
    }

    public function printPaymentReceipt(Request $request, $transactionId)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(403);
        }

        $transaction = Transaction::query()->find((int) $transactionId);
        if (! $transaction) {
            abort(404);
        }

        $transaction->loadMissing(['appointment.patient', 'appointment.doctor', 'appointment.services']);
        $patientId = (int) ($transaction->appointment?->patient_id ?? 0);
        if (strtolower((string) $currentUser->role) === 'patient'
            && ($patientId < 1 || ! $currentUser->canAccessPatientId($patientId))) {
            abort(403);
        }

        return response()->view('print.payment_receipt', [
            'transactionId' => (int) $transaction->transaction_id,
            'transaction' => $transaction,
            'embedded' => $request->boolean('embed'),
        ]);
    }

    public function show(Transaction $transaction)
    {
        $currentUser = request()->user();
        if ($currentUser && $currentUser->role === 'patient') {
            $transaction->loadMissing('appointment');
            $patientId = $transaction->appointment ? (int) $transaction->appointment->patient_id : 0;
            if (! $patientId || ! $currentUser->canAccessPatientId($patientId)) {
                abort(403);
            }
        }

        return $transaction->load([
            'appointment.patient',
            'appointment.doctor',
            'appointment.services',
            'prescriptions.doctor',
            'prescriptions.items.medicine',
            'processedByUser' => fn ($q) => $q->select(['user_id', 'firstname', 'middlename', 'lastname', 'role', 'designation']),
        ]);
    }

    public function printReport(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || strtolower((string) $currentUser->role) !== 'admin') {
            abort(403);
        }

        $data = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $start = ! empty($data['start_date'])
            ? Carbon::parse($data['start_date'])->startOfDay()
            : now()->startOfDay();
        $end = ! empty($data['end_date'])
            ? Carbon::parse($data['end_date'])->endOfDay()
            : $start->copy()->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $transactions = Transaction::query()
            ->with([
                'appointment.patient',
                'appointment.doctor',
                'appointment.services',
            ])
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('transaction_datetime', [$start, $end])
                    ->orWhere(function ($inner) use ($start, $end) {
                        $inner->whereNull('transaction_datetime')
                            ->whereBetween('created_at', [$start, $end]);
                    });
            })
            ->orderByRaw('COALESCE(transaction_datetime, created_at) asc')
            ->orderBy('transaction_id')
            ->get();

        $paidTransactions = $transactions->filter(function (Transaction $transaction) {
            return strtolower(trim((string) $transaction->payment_status)) === 'paid';
        })->values();

        $summary = [
            'total_transactions' => $transactions->count(),
            'paid_transactions' => $transactions->filter(fn (Transaction $transaction) => strtolower(trim((string) $transaction->payment_status)) === 'paid')->count(),
            'pending_payments' => $transactions->filter(fn (Transaction $transaction) => strtolower(trim((string) $transaction->payment_status)) === 'pending')->count(),
            'failed_payments' => $transactions->filter(fn (Transaction $transaction) => strtolower(trim((string) $transaction->payment_status)) === 'failed')->count(),
            'gross_revenue' => round((float) $paidTransactions->sum(fn (Transaction $transaction) => (float) ($transaction->amount ?? 0)), 2),
            'total_discounts' => round((float) $paidTransactions->sum(fn (Transaction $transaction) => (float) ($transaction->discount_amount ?? 0)), 2),
        ];
        $summary['net_revenue'] = round($summary['gross_revenue'] - $summary['total_discounts'], 2);

        $discountSummary = collect([
            'none' => ['label' => 'None', 'count' => 0, 'total' => 0.0],
            'senior' => ['label' => 'Senior', 'count' => 0, 'total' => 0.0],
            'pwd' => ['label' => 'PWD', 'count' => 0, 'total' => 0.0],
        ]);

        $paidTransactions->groupBy(function (Transaction $transaction) {
            $type = strtolower(trim((string) ($transaction->discount_type ?? 'none')));

            return $type !== '' ? $type : 'none';
        })->each(function ($group, $type) use ($discountSummary) {
            $discountSummary->put($type, [
                'label' => $this->discountTypeLabel($type),
                'count' => $group->count(),
                'total' => round((float) $group->sum(fn (Transaction $transaction) => (float) ($transaction->discount_amount ?? 0)), 2),
            ]);
        });

        $paymentStatusSummary = collect(['paid', 'pending', 'failed'])->map(function (string $status) use ($transactions) {
            return [
                'label' => ucfirst($status),
                'count' => $transactions->filter(function (Transaction $transaction) use ($status) {
                    return strtolower(trim((string) $transaction->payment_status)) === $status;
                })->count(),
            ];
        });

        $paymentModeSummary = $paidTransactions
            ->groupBy(function (Transaction $transaction) {
                $mode = strtolower(trim((string) ($transaction->payment_mode ?? '')));

                return $mode !== '' ? $mode : 'unspecified';
            })
            ->map(function ($group, $mode) {
                $gross = round((float) $group->sum(fn (Transaction $transaction) => (float) ($transaction->amount ?? 0)), 2);
                $discounts = round((float) $group->sum(fn (Transaction $transaction) => (float) ($transaction->discount_amount ?? 0)), 2);

                return [
                    'label' => $this->paymentModeLabel($mode),
                    'transactions' => $group->count(),
                    'revenue' => round($gross - $discounts, 2),
                ];
            })
            ->values();

        $dailyRevenue = $paidTransactions
            ->groupBy(function (Transaction $transaction) {
                return $this->resolveTransactionDate($transaction)->format('Y-m-d');
            })
            ->map(function ($group, $dateKey) {
                $gross = round((float) $group->sum(fn (Transaction $transaction) => (float) ($transaction->amount ?? 0)), 2);
                $discounts = round((float) $group->sum(fn (Transaction $transaction) => (float) ($transaction->discount_amount ?? 0)), 2);

                return [
                    'date_key' => $dateKey,
                    'date_label' => Carbon::parse($dateKey)->format('M j, Y'),
                    'transactions' => $group->count(),
                    'revenue' => round($gross - $discounts, 2),
                ];
            })
            ->sortBy('date_key')
            ->values();

        $transactionRows = $transactions->map(function (Transaction $transaction) {
            $appointment = $transaction->appointment;
            $services = $appointment && $appointment->relationLoaded('services')
                ? $appointment->services->map(function ($service) {
                    return trim((string) ($service->service_name ?? ''));
                })->filter()->values()->all()
                : [];
            $amount = round((float) ($transaction->amount ?? 0), 2);
            $discountAmount = round((float) ($transaction->discount_amount ?? 0), 2);

            return [
                'transaction_id' => (int) $transaction->transaction_id,
                'date_label' => $this->resolveTransactionDate($transaction)->format('M j, Y g:i A'),
                'patient_name' => $this->userDisplayName(optional($appointment)->patient, 'Patient'),
                'doctor_name' => $this->userDisplayName(optional($appointment)->doctor, 'Doctor'),
                'services' => $services,
                'amount' => $amount,
                'discount_type' => $this->discountTypeLabel((string) ($transaction->discount_type ?? 'none')),
                'discount_amount' => $discountAmount,
                'net_amount' => round($amount - $discountAmount, 2),
                'status' => ucfirst(strtolower(trim((string) ($transaction->payment_status ?? 'unknown')))),
                'payment_mode' => $this->paymentModeLabel((string) ($transaction->payment_mode ?? '')),
            ];
        });

        return response()->view('print.transaction_report', [
            'clinicName' => 'OPOL PRIMARY HEALTHCARE CLINIC',
            'embedded' => $request->boolean('embed'),
            'reportPeriodLabel' => $start->isSameDay($end)
                ? $start->format('F j, Y')
                : $start->format('F j, Y').' - '.$end->format('F j, Y'),
            'generatedOn' => now(),
            'generatedBy' => $this->userDisplayName($currentUser, 'Administrator'),
            'summary' => $summary,
            'discountSummary' => $discountSummary->values(),
            'paymentStatusSummary' => $paymentStatusSummary,
            'paymentModeSummary' => $paymentModeSummary,
            'dailyRevenue' => $dailyRevenue,
            'transactionRows' => $transactionRows,
        ]);
    }

    public function update(Request $request, Transaction $transaction)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        if ($this->dailyIncomeLockedFor($currentUser)) {
            return response()->json([
                'message' => 'Today\'s income has already been recorded and remitted. Payment records cannot be modified until tomorrow.',
                'code' => 'DAILY_INCOME_RECORDED',
            ], 422);
        }

        $data = $request->validate([
            'amount' => ['sometimes', 'numeric'],
            'discount_amount' => ['sometimes', 'numeric'],
            'discount_type' => ['sometimes', 'in:none,senior,pwd,local_resident'],
            'payment_mode' => ['sometimes', 'in:cash,gcash'],
            'payment_status' => ['sometimes', 'in:pending,paid,failed'],
            'reference_number' => ['sometimes', 'nullable', 'string'],
            'receipt' => ['sometimes', 'nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'transaction_datetime' => ['sometimes', 'nullable', 'date'],
            'visit_datetime' => ['sometimes', 'nullable', 'date'],
            'diagnosis' => ['sometimes', 'nullable', 'string'],
            'treatment_notes' => ['sometimes', 'nullable', 'string'],
        ]);

        if (array_key_exists('payment_status', $data) && $data['payment_status'] === 'paid') {
            if (! array_key_exists('payment_mode', $data) && ! $transaction->payment_mode) {
                $data['payment_mode'] = 'cash';
            }
            if (array_key_exists('transaction_datetime', $data) && ! $data['transaction_datetime']) {
                unset($data['transaction_datetime']);
            }
            if (! array_key_exists('transaction_datetime', $data) && ! $transaction->transaction_datetime) {
                $data['transaction_datetime'] = now();
            }
        }

        if ($request->hasFile('receipt')) {
            $path = EncryptedFile::store($request->file('receipt'), 'receipts');
            EncryptedFile::delete($transaction->receipt_path);
            $data['receipt_path'] = $path;
        }
        unset($data['receipt']);

        $originalPaymentStatus = (string) ($transaction->payment_status ?? '');

        // Only claim an unclaimed transaction - the original cashier stays on
        // record through later corrections and admin overrides.
        if (! $transaction->processed_by) {
            $data['processed_by'] = $currentUser ? (int) $currentUser->user_id : null;
        }

        $transaction->update($data);
        $this->markLinkedAppointmentCompleted((int) $transaction->appointment_id);
        $this->notifyReceptionistsForPaymentStatus($transaction, $originalPaymentStatus, (string) ($transaction->payment_status ?? ''));
        $this->notifyPatientForPaymentStatus($transaction, $originalPaymentStatus, (string) ($transaction->payment_status ?? ''));

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'transaction_updated',
            'transactions',
            (int) $transaction->transaction_id,
            [
                'appointment_id' => (int) $transaction->appointment_id,
                'fields' => array_keys($data),
            ]
        );

        return $transaction->refresh()->load([
            'appointment.patient',
            'appointment.doctor',
            'prescriptions.doctor',
            'prescriptions.items.medicine',
        ]);
    }

    public function destroy(Transaction $transaction)
    {
        $currentUser = request()->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $transaction->delete();

        LogEntry::write(
            optional(request()->user())->user_id ? (int) request()->user()->user_id : null,
            'transaction_deleted',
            'transactions',
            (int) $transaction->transaction_id,
            [
                'appointment_id' => (int) $transaction->appointment_id,
            ]
        );

        return response()->json([
            'message' => 'Transaction deleted',
        ]);
    }

    private function generateReferenceNumber(): string
    {
        do {
            $reference = 'TXN-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (Transaction::query()->where('reference_number', $reference)->exists());

        return $reference;
    }

    private function notifyReceptionistsForPaymentStatus(Transaction $transaction, ?string $before, ?string $after): void
    {
        $previous = strtolower(trim((string) $before));
        $current = strtolower(trim((string) $after));

        if ($current === '' || $current === $previous) {
            return;
        }

        $message = match ($current) {
            'pending' => '[Payment Pending] A transaction is awaiting payment.',
            'paid' => '[Payment Completed] A payment was successfully completed.',
            'failed' => '[Payment Failed] A payment transaction failed.',
            default => null,
        };

        if ($message !== null) {
            Notification::notifyReceptionists(
                $message,
                'payment',
                'Payment Update',
                $transaction->transaction_id,
                'payments'
            );
        }
    }

    private function notifyPatientForPaymentStatus(Transaction $transaction, ?string $before, ?string $after): void
    {
        $previous = strtolower(trim((string) $before));
        $current = strtolower(trim((string) $after));

        if ($current === '' || $current === $previous || $current !== 'paid') {
            return;
        }

        $transaction->loadMissing('appointment');
        $patientId = (int) ($transaction->appointment?->patient_id ?? 0);
        if ($patientId < 1) {
            return;
        }

        Notification::notifyUsers(
            [$patientId],
            '[Payment Received] Your payment was completed.',
            'payment',
            'Payment Received',
            $transaction->transaction_id,
            'payments'
        );
    }

    /**
     * Tells every open screen that this appointment's billing changed.
     *
     * The patient's dashboard reads a bill off the appointment itself, and a
     * payment recorded as pending raises no patient notification - so without
     * this the card would keep showing the pre-discount amount until the
     * patient left the screen and came back. The appointment is sent with the
     * same relations the /appointments feed carries, so listeners that
     * re-render from the payload keep working.
     */
    private function broadcastAppointmentChanged(int $appointmentId): void
    {
        if ($appointmentId < 1) {
            return;
        }

        $appointment = Appointment::query()
            ->with(['patient', 'doctor', 'queue', 'services', 'transaction'])
            ->find($appointmentId);

        if (! $appointment) {
            return;
        }

        event(new AppointmentSlotUpdated($appointment->doctor_id, $appointment->toArray()));
    }

    private function markLinkedAppointmentCompleted(int $appointmentId): void
    {
        if ($appointmentId < 1) {
            return;
        }

        $appointment = Appointment::query()->find($appointmentId);
        if (! $appointment) {
            return;
        }

        $hasPaidTransaction = Transaction::query()
            ->where('appointment_id', $appointmentId)
            ->where('payment_status', 'paid')
            ->exists();

        if (! $hasPaidTransaction) {
            return;
        }

        if ((string) $appointment->status !== 'completed') {
            $appointment->status = 'completed';
            $appointment->save();
        }

        Queue::query()
            ->where('appointment_id', (int) $appointment->appointment_id)
            ->whereIn('status', ['waiting', 'serving', 'awaiting_payment'])
            ->update(['status' => 'done']);
    }

    private function resolveTransactionDate(Transaction $transaction): Carbon
    {
        if ($transaction->transaction_datetime instanceof Carbon) {
            return $transaction->transaction_datetime->copy();
        }

        if ($transaction->created_at instanceof Carbon) {
            return $transaction->created_at->copy();
        }

        return now();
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

        $email = trim((string) ($user->email ?? ''));
        if ($email !== '') {
            return $email;
        }

        return $fallback;
    }

    private function discountTypeLabel(?string $type): string
    {
        return match (strtolower(trim((string) $type))) {
            'senior' => 'Senior',
            'pwd' => 'PWD',
            'local_resident' => 'Local Resident Subsidy',
            default => 'None',
        };
    }

    private function paymentModeLabel(?string $mode): string
    {
        return match (strtolower(trim((string) $mode))) {
            'cash' => 'Cash',
            'gcash' => 'GCash',
            'card' => 'Card',
            default => 'Unspecified',
        };
    }

    private function dailyIncomeLockedFor($user): bool
    {
        if ($user && strtolower((string) $user->role) === 'admin') {
            return false;
        }

        // Locked only when today's record exists AND it was not invalidated.
        // An invalidated record unlocks payments so the receptionist can keep
        // recording and then re-remit today's income.
        $record = \App\Models\TreasuryRecord::query()
            ->where('record_date', now()->toDateString())
            ->first();

        return $record !== null && strtolower((string) $record->status) !== 'invalidated';
    }
}
