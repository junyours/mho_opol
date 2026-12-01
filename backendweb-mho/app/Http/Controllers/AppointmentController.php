<?php

namespace App\Http\Controllers;

use App\Events\AppointmentSlotUpdated;
use App\Http\LabControllers\LabRequestController;
use App\Models\Appointment;
use App\Models\Conversation;
use App\Models\DoctorSchedule;
use App\Models\LogEntry;
use App\Models\MedicalBackground;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Queue;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Support\PiiSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class AppointmentController extends Controller
{
    /**
     * How many open (pending/confirmed) bookings a single patient may hold at
     * once. The patient app mirrors this number so its copy matches the rule
     * the server actually enforces.
     */
    public const MAX_OPEN_APPOINTMENTS = 5;

    /**
     * How close to the appointment time a CONFIRMED booking must be before the
     * patient can no longer cancel it outright - inside this window the
     * cancellation becomes a request reception has to approve. The patient app
     * mirrors this value so its confirmation copy is accurate.
     */
    public const CANCEL_REQUEST_WINDOW_HOURS = 24;

    public function index(Request $request)
    {
     
        Appointment::where('appointment_type', 'scheduled')
            ->where('status', 'confirmed')
            ->whereDate('appointment_datetime', '<', now()->toDateString())
            ->update(['status' => 'no_show']);

        // A past-day walk-in that is not finished becomes a no-show. Note the
        // protected list: `awaiting_payment` means every service was already
        // delivered and the patient is only at the cashier, so it must never be
        // swept - doing so erased served visits and blocked TransactionController
        // from ever recording their payment.
        Appointment::where('appointment_type', 'walk_in')
            ->whereNotIn('status', ['completed', 'cancelled', 'awaiting_payment'])
            ->whereDate('appointment_datetime', '<', now()->toDateString())
            ->update(['status' => 'no_show']);

        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'search' => ['nullable', 'string'],
            'order' => ['nullable', 'in:latest,oldest'],
            'service_id' => ['nullable', 'integer', 'exists:services,service_id'],
            'created_by' => ['nullable', 'integer', 'exists:users,user_id'],
            'today_only' => ['nullable', 'boolean'],
            'unique_patients' => ['nullable', 'boolean'],
            'with_counts' => ['nullable', 'boolean'],
        ]);

        $query = Appointment::with(['patient', 'doctor', 'queue', 'services', 'transaction']);

        $currentUser = $request->user();

        if ($currentUser && $currentUser->role === 'patient') {
            $query->whereIn('patient_id', $currentUser->accessiblePatientIds());
        } elseif ($request->filled('patient_id')) {
            $query->where('patient_id', $request->query('patient_id'));
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->query('doctor_id'));
        }

        // Who booked the appointment - lets a receptionist see their own intake.
        if ($request->filled('created_by')) {
            $query->where('created_by', (int) $request->query('created_by'));
        }

        if ($request->filled('appointment_type')) {
            $rawType = strtolower(trim((string) $request->query('appointment_type')));
            $normalizedType = str_replace(['-', ' '], '_', $rawType);

            if (in_array($normalizedType, ['walk_in', 'walkin'], true)) {
                $query->whereIn('appointment_type', ['walk_in', 'walk-in', 'walk in', 'walkin']);
            } elseif ($normalizedType === 'scheduled') {
                $query->where('appointment_type', 'scheduled');
            } else {
                $query->where('appointment_type', $request->query('appointment_type'));
            }
        }

        if ($request->filled('status')) {
            // Accepts a comma-separated list so one screen can ask for several
            // states at once - the app's Upcoming tab wants pending requests
            // alongside confirmed bookings. A single value behaves exactly as
            // it did before.
            $statuses = array_values(array_filter(array_map(
                fn ($value) => trim((string) $value),
                explode(',', (string) $request->query('status'))
            )));

            if ($statuses !== []) {
                $query->whereIn('status', $statuses);
            }
        }

        if ($request->filled('service_id')) {
            $serviceId = (int) $request->query('service_id');
            $query->whereHas('services', function ($q) use ($serviceId) {
                $q->where('services.service_id', $serviceId);
            });
        }

        $search = trim((string) $request->query('search', ''));
        $searchActive = $search !== '';

        // Snapshot of the filters only - the search predicate is added to a
        // copy so the PHP fallback below still sees the unfiltered candidate set.
        $baseQuery = clone $query;

        if ($searchActive) {
            $contains = '%'.$search.'%';

            $query->where(function ($q) use ($search, $contains) {
                // Every encrypted column can only be matched exactly, through
                // its blind index. Partial matches are handled by
                // searchAppointmentsInPhp().
                PiiSearch::orWhereIndexed($q, $search, [
                    'reason_for_visit' => ['reason_for_visit_hash', false],
                ]);

                if (is_numeric($search)) {
                    $q->orWhere('appointment_id', (int) $search);
                }

                $q->orWhereHas('patient', function ($p) use ($search, $contains) {
                    $p->where('email', 'like', $contains);
                    PiiSearch::orWhereIndexed($p, $search);
                });

                $q->orWhereHas('doctor', function ($d) use ($search, $contains) {
                    $d->where('email', 'like', $contains)
                        ->orWhere('prc_license', 'like', $contains)
                        ->orWhere('designation', 'like', $contains);
                    PiiSearch::orWhereIndexed($d, $search);
                });

                $q->orWhereHas('queue', function ($qu) use ($contains) {
                    $qu->where('queue_code', 'like', $contains);
                });
            });
        }

        if ($request->boolean('queue_request_only')) {
            $query->where('appointment_type', 'scheduled')->whereNull('appointment_datetime');
        }

        if ($request->boolean('upcoming_only')) {
            $query->whereNotNull('appointment_datetime')
                ->where('appointment_datetime', '>=', now());
        }

        if ($request->filled('start_date') || $request->filled('end_date')) {
            $startRaw = $request->query('start_date', null);
            $endRaw = $request->query('end_date', null);

            $start = $startRaw ? Carbon::parse($startRaw)->startOfDay() : null;
            $end = $endRaw ? Carbon::parse($endRaw)->endOfDay() : null;

            // A one-sided range stays open-ended on the missing side, so "from"
            // alone means "everything since" rather than a single day.
            if ($start || $end) {
                $query->whereNotNull('appointment_datetime');
                if ($start) {
                    $query->where('appointment_datetime', '>=', $start);
                }
                if ($end) {
                    $query->where('appointment_datetime', '<=', $end);
                }
            }
        }

        if ($request->boolean('today_only')) {
            $query->whereNotNull('appointment_datetime')
                ->whereDate('appointment_datetime', now()->toDateString());
        }

  
        // Same rule, but for scheduled appointments. This compares against the
        // day boundary like the sweep above: comparing to Carbon::now() flipped a
        // booking to no-show the moment its time passed, even on the same day the
        // patient was still expected.
        Appointment::where('appointment_type', 'scheduled')
            ->where('status', 'confirmed')
            ->whereDate('appointment_datetime', '<', now()->toDateString())
            ->update(['status' => 'no_show']);

        $order = (string) $request->query('order', 'oldest');

        $ordered = $query->orderByRaw('appointment_datetime IS NULL ASC');
        if ($order === 'latest') {
            $ordered->orderByDesc('appointment_datetime')->orderByDesc('appointment_id');
        } else {
            $ordered->orderBy('appointment_datetime')->orderByDesc('appointment_id');
        }

        // Status breakdown for the filtered set, so the admin records view can
        // render its counter cards from a single request. Computed against the
        // full filtered query (every appointment), before any unique-patients
        // narrowing - the cards would otherwise under-count once pagination and
        // dedup remove rows from the visible page.
        $counts = null;
        if ($request->boolean('with_counts')) {
            $counts = (clone $query)
                ->selectRaw('COUNT(*) as total,
                    SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = "no_show" THEN 1 ELSE 0 END) as no_show,
                    SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled')
                ->first();
        }

        // "One latest appointment per patient" is applied server-side so the
        // records screen can paginate normally instead of downloading the whole
        // history to deduplicate in the browser. MAX(appointment_id) matches the
        // client's former "most recent first" pick and is index-friendly.
        $uniquePatients = $request->boolean('unique_patients');
        if ($uniquePatients) {
            // Eloquent's `pluck()` on an aggregate query overrides the raw
            // MAX() select with a plain column select, which MySQL rejects under
            // ONLY_FULL_GROUP_BY ("expression #1 of SELECT list is not in GROUP
            // BY clause"). Fetching the rows first and plucking from the
            // resulting Collection keeps the GROUP BY aggregate intact.
            $latestPerPatient = (clone $ordered)
                ->toBase()
                ->reorder()
                ->groupBy('patient_id')
                ->get([
                    DB::raw('MAX(appointment_id) as appointment_id'),
                ])
                ->pluck('appointment_id');
            $ordered->whereIn('appointment_id', $latestPerPatient);
        }

        $appointments = $ordered->paginate($perPage);

        // Hybrid search: the blind index only matches complete values, so a
        // partial term ("Rey" → "Reyes") finds nothing above. Retry by
        // decrypting the whole candidate set with the substring rules in PHP.
        if ($searchActive && $appointments->total() === 0) {
            $appointments = PiiSearch::paginateCollection(
                $this->searchAppointmentsInPhp($baseQuery, $search, $order, $uniquePatients ? $latestPerPatient : null),
                $perPage,
                (int) $request->query('page', 1),
                $request->query()
            );
        }

        // Attach the latest lab request (+ result) to each service pivot so the
        // doctor's "select appointment" cards can render lab progress badges
        // (Awaiting Lab / Lab Complete) without an extra round-trip.
        $appointments->getCollection()->each(function ($appointment) {
            $pivotIds = $appointment->services->pluck('pivot.id')->filter();
            if ($pivotIds->isEmpty()) {
                return;
            }
            $labRequests = \App\Models\LabRequest::with('labResult')
                ->whereIn('appointment_service_id', $pivotIds)
                ->get()
                ->keyBy('appointment_service_id');
            $appointment->services->each(function ($service) use ($labRequests) {
                $service->pivot->lab_request = $labRequests->get((int) $service->pivot->id);
            });
        });

        if ($counts !== null) {
            $payload = $appointments->toArray();
            $payload['counts'] = [
                'total' => (int) $counts->total,
                'completed' => (int) $counts->completed,
                'no_show' => (int) $counts->no_show,
                'cancelled' => (int) $counts->cancelled,
            ];
            return $payload;
        }

        return $appointments;
    }

    /**
     * PHP fallback for the appointment search.
     *
     *
     * @return Collection<int, Appointment>
     */
    private function searchAppointmentsInPhp($baseQuery, string $search, string $order, $uniqueIds = null): Collection
    {
        $userIds = array_flip(PiiSearch::userIdsMatching($search));
        $ids = [];

        (clone $baseQuery)
            ->withoutEagerLoads()
            ->reorder('appointment_id')
            ->select(['appointment_id', 'patient_id', 'doctor_id', 'reason_for_visit'])
            ->chunkById(PiiSearch::SCAN_CHUNK, function (Collection $rows) use (&$ids, $search, $userIds) {
                foreach ($rows as $appointment) {
                    if (PiiSearch::contains($appointment->reason_for_visit, $search)
                        || (is_numeric($search) && (int) $search === (int) $appointment->appointment_id)
                        || isset($userIds[(int) $appointment->patient_id])
                        || isset($userIds[(int) $appointment->doctor_id])) {
                        $ids[] = (int) $appointment->appointment_id;
                    }
                }
            }, 'appointment_id', 'appointment_id');

        if ($ids === []) {
            return new Collection();
        }

        $query = (clone $baseQuery)
            ->whereIn('appointment_id', $ids);

        if ($uniqueIds) {
            $uniqueIds = is_array($uniqueIds) ? $uniqueIds : $uniqueIds->all();
            if ($uniqueIds !== []) {
                $query->whereIn('appointment_id', $uniqueIds);
            }
        }

        $query->orderByRaw('appointment_datetime IS NULL ASC');

        if ($order === 'latest') {
            $query->orderByDesc('appointment_datetime')->orderByDesc('appointment_id');
        } else {
            $query->orderBy('appointment_datetime')->orderByDesc('appointment_id');
        }

        return $query->limit(PiiSearch::RESULT_CAP)->get()->values();
    }

    public function activeExists(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(403);
        }

        $patientIds = [];
        if ($currentUser->role === 'patient') {
            if ($request->filled('patient_id')) {
                $patientId = (int) $request->query('patient_id');
                if (! $currentUser->canAccessPatientId($patientId)) {
                    abort(403);
                }
                $patientIds = [$patientId];
            } else {
                $patientIds = [(int) $currentUser->user_id];
            }
        } elseif (in_array((string) $currentUser->role, ['admin', 'receptionist', 'doctor'], true)) {
            $request->validate([
                'patient_id' => ['required', 'integer', 'exists:users,user_id'],
            ]);

            $patientIds = [(int) $request->query('patient_id')];
        } else {
            abort(403);
        }

       
        $typeFilter = str_replace(
            ['-', ' '],
            '_',
            strtolower(trim((string) $request->query('appointment_type', '')))
        );

        $query = Appointment::query()
            ->whereIn('patient_id', $patientIds)
            ->whereIn('status', ['pending', 'confirmed']);

        if ($typeFilter !== '') {
            $query->where('appointment_type', $typeFilter);
        }

        // The patient app needs more than a yes/no now. It enforces a cap of
        // MAX_OPEN_APPOINTMENTS open bookings and allows several bookings as
        // long as they are on different days, and it lists the bookings already
        // held inside its confirmation sheet. Returning them here saves the app
        // a second round trip against /appointments.
        $openAppointments = (clone $query)
            ->with(['doctor', 'services'])
            ->orderByRaw('appointment_datetime IS NULL ASC')
            ->orderBy('appointment_datetime')
            ->get();

        $days = $openAppointments
            ->map(fn ($appointment) => $appointment->appointment_datetime
                ? Carbon::parse((string) $appointment->appointment_datetime)->toDateString()
                : null)
            ->filter()
            ->unique()
            ->values();

        return response()->json([
            'exists' => $openAppointments->isNotEmpty(),
            'count' => $openAppointments->count(),
            'max' => self::MAX_OPEN_APPOINTMENTS,
            'can_book' => $openAppointments->count() < self::MAX_OPEN_APPOINTMENTS,
            'days' => $days,
            'appointments' => $openAppointments->map(function ($appointment) {
                $doctor = $appointment->doctor;
                $doctorName = $doctor
                    ? trim('Dr. '.trim((string) ($doctor->firstname ?? '').' '.(string) ($doctor->lastname ?? '')))
                    : '';

                return [
                    'appointment_id' => (int) $appointment->appointment_id,
                    'status' => (string) $appointment->status,
                    'appointment_datetime' => $appointment->appointment_datetime
                        ? Carbon::parse((string) $appointment->appointment_datetime)->toIso8601String()
                        : null,
                    'doctor_name' => $doctorName !== 'Dr.' ? $doctorName : null,
                    'services' => $appointment->services
                        ->map(fn ($service) => (string) ($service->service_name ?? ''))
                        ->filter()
                        ->values(),
                ];
            })->values(),
            'patient_ids' => $patientIds,
        ]);
    }

    /**
     * Patient-initiated cancellation. Far enough ahead of the visit the booking
     * is cancelled outright. Inside the late window (CANCEL_REQUEST_WINDOW_HOURS)
     * the cancellation has to be reviewed by reception, so the appointment is
     * parked back on `pending` - which is exactly what the reception
     * "Appointment requests" tab lists - and reception either cancels it or
     * restores it to `confirmed`.
     *
     * A still-`pending` booking has no confirmed slot to protect, so its
     * cancellation is always immediate.
     */
    public function requestCancellation(Request $request, Appointment $appointment)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(403);
        }

        $patientId = (int) $appointment->patient_id;

        if ($currentUser->role === 'patient') {
            if (! $currentUser->canAccessPatientId($patientId)) {
                abort(403);
            }
        } elseif (! in_array((string) $currentUser->role, ['admin', 'receptionist'], true)) {
            abort(403);
        }

        $status = strtolower(trim((string) $appointment->status));

        if (! in_array($status, ['pending', 'confirmed'], true)) {
            return response()->json([
                'message' => 'This appointment can no longer be cancelled.',
                'code' => 'APPOINTMENT_NOT_CANCELLABLE',
                'status' => $status,
            ], 422);
        }

        $patientName = trim(
            (string) ($appointment->patient->firstname ?? '').' '.(string) ($appointment->patient->lastname ?? '')
        );
        $patientLabel = $patientName !== '' ? $patientName : 'A patient';
        $whenLabel = $appointment->appointment_datetime
            ? Carbon::parse((string) $appointment->appointment_datetime)->format('F j, Y')
            : 'an unscheduled date';

        $lateWindow = $status === 'confirmed'
            && $appointment->appointment_datetime !== null
            && now()->greaterThanOrEqualTo(
                Carbon::parse((string) $appointment->appointment_datetime)
                    ->subHours(self::CANCEL_REQUEST_WINDOW_HOURS)
            );

        if ($lateWindow) {
            // Keeps its doctor and datetime on purpose: reception tells a
            // cancellation request apart from a brand-new booking request by
            // the fact that a cancel request already has a doctor assigned.
            $appointment->update(['status' => 'pending']);
            $appointment->load(['patient', 'doctor', 'services']);

            Notification::notifyReceptionists(
                '[Cancellation Request] '.$patientLabel.' asked to cancel their appointment on '.$whenLabel.'.',
                'appointment',
                'Cancellation Request',
                (int) $appointment->appointment_id,
                'appointments'
            );

            LogEntry::write(
                (int) ($currentUser->user_id ?? 0) ?: null,
                'appointment_cancellation_requested',
                'appointments',
                (int) $appointment->appointment_id,
                ['patient_id' => $patientId, 'previous_status' => $status]
            );

            return response()->json([
                'appointment_id' => (int) $appointment->appointment_id,
                'status' => 'pending',
                'mode' => 'requested',
                'message' => 'Your cancellation request was sent to the clinic for approval.',
            ]);
        }

        $appointment->update(['status' => 'cancelled']);
        $appointment->load(['patient', 'doctor', 'services']);

        Notification::notifyReceptionists(
            '[Appointment Cancelled] '.$patientLabel.' cancelled their appointment on '.$whenLabel.'.',
            'appointment',
            'Appointment Cancelled',
            (int) $appointment->appointment_id,
            'appointments'
        );

        LogEntry::write(
            (int) ($currentUser->user_id ?? 0) ?: null,
            'appointment_cancelled',
            'appointments',
            (int) $appointment->appointment_id,
            ['patient_id' => $patientId, 'previous_status' => $status]
        );

        // Keeps any open doctor dashboard in step with the freed-up slot.
        if ($appointment->doctor_id) {
            event(new AppointmentSlotUpdated($appointment->doctor_id, $appointment->toArray()));
        }

        return response()->json([
            'appointment_id' => (int) $appointment->appointment_id,
            'status' => 'cancelled',
            'mode' => 'cancelled',
            'message' => 'Your appointment has been cancelled.',
        ]);
    }

    public function store(Request $request)
    {
        $currentUser = $request->user();
        $isPatient = $currentUser && $currentUser->role === 'patient';
        $isReceptionist = $currentUser && $currentUser->role === 'receptionist';

        $queueRequest = $request->boolean('queue_request');

        $data = $request->validate([
            'patient_id' => [$isPatient ? 'sometimes' : 'required', 'exists:users,user_id'],
            'doctor_id' => ['nullable', 'exists:users,user_id'],
            'appointment_datetime' => ['nullable', 'date'],
            'appointment_type' => ['required', 'in:walk_in,scheduled'],
            'status' => ['nullable', 'in:pending,confirmed,awaiting_payment,completed,cancelled,no_show'],
            'reason_for_visit' => ['nullable', 'string'],
            'priority_level' => ['nullable', 'integer'],
            'service_id' => ['nullable', 'exists:services,service_id'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:services,service_id'],
            'force_duplicate_queue' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['doctor_id'])) {
            $doctor = User::query()->find((int) $data['doctor_id']);
            if (! $doctor || $doctor->role !== 'doctor') {
                return response()->json([
                    'message' => 'Selected doctor is invalid.',
                    'code' => 'INVALID_DOCTOR',
                ], 422);
            }
            if ($this->isDoctorUnavailable((int) $doctor->user_id)) {
                return response()->json([
                    'message' => 'Doctor is currently unavailable.',
                    'code' => 'DOCTOR_UNAVAILABLE',
                ], 422);
            }
        }

        if ($isPatient) {
            $targetPatientId = $currentUser->user_id;
            if ($request->filled('patient_id')) {
                $candidate = (int) $request->input('patient_id');
                if (! $currentUser->canAccessPatientId($candidate)) {
                    abort(403);
                }
                $targetPatientId = $candidate;
            }

            $data['patient_id'] = $targetPatientId;
            $data['appointment_type'] = 'scheduled';
        }

        // One booking per calendar day, plus a cap of MAX_OPEN_APPOINTMENTS open
        // bookings. Enforced for every scheduled booking rather than only the
        // patient's own, so a booking reception makes on a patient's behalf
        // follows exactly the same rules the patient app advertises.
        if ($data['appointment_type'] === 'scheduled') {
            $patientId = (int) ($data['patient_id'] ?? 0);

            if ($patientId > 0) {
                // Scheduled only: a walk-in must not count towards either limit,
                // otherwise being seen today would block (or falsely "conflict
                // with") a booking the patient is entitled to make.
                $openAppointments = Appointment::query()
                    ->where('patient_id', $patientId)
                    ->where('appointment_type', 'scheduled')
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->get(['appointment_id', 'appointment_datetime']);

                if ($openAppointments->count() >= self::MAX_OPEN_APPOINTMENTS) {
                    return response()->json([
                        'message' => ($isPatient ? 'You already have' : 'This patient already has').' the maximum of '.self::MAX_OPEN_APPOINTMENTS.' booked appointments. Complete or cancel one to book again.',
                        'code' => 'MAX_APPOINTMENTS_REACHED',
                        'max' => self::MAX_OPEN_APPOINTMENTS,
                    ], 422);
                }

                if (! empty($data['appointment_datetime'])) {
                    $requestedDay = Carbon::parse($data['appointment_datetime'])->toDateString();

                    $sameDay = $openAppointments->contains(
                        fn ($appointment) => $appointment->appointment_datetime
                            && Carbon::parse((string) $appointment->appointment_datetime)->toDateString() === $requestedDay
                    );

                    if ($sameDay) {
                        return response()->json([
                            'message' => ($isPatient ? 'You already have' : 'This patient already has').' an appointment on '.$requestedDay.'. Please choose a different day.',
                            'code' => 'SAME_DAY_APPOINTMENT_EXISTS',
                            'date' => $requestedDay,
                        ], 422);
                    }
                }
            }
        }

        if ($data['appointment_type'] === 'walk_in' && $isReceptionist) {
            $patientId = (int) ($data['patient_id'] ?? 0);
            $forceDuplicateQueue = (bool) ($data['force_duplicate_queue'] ?? false);
            if ($patientId > 0) {
                $date = now()->toDateString();
                // `awaiting_payment` is queued as a terminal status by the model,
                // but for this guard it still means the patient is mid-visit -
                // parked at the cashier. Reception's own pre-check
                // (/api/queues/active-exists) and the patient picker's in_queue
                // flag already treat it that way, so the server matches them
                // rather than accepting a second visit the UI would have refused.
                $alreadyQueued = Queue::query()
                    ->whereDate('queue_datetime', $date)
                    ->whereIn('status', array_merge(Queue::ACTIVE_STATUSES, [Queue::STATUS_AWAITING_PAYMENT, Queue::STATUS_UNQUEUED]))
                    ->whereHas('appointment', function ($q) use ($patientId) {
                        $q->where('patient_id', $patientId);
                    })
                    ->exists();

                if ($alreadyQueued && ! $forceDuplicateQueue) {
                    return response()->json([
                        'message' => 'This patient is already in the queue.',
                        'code' => 'PATIENT_ALREADY_IN_QUEUE',
                    ], 422);
                }
            }
        }

        if ($data['appointment_type'] === 'scheduled' && ! $queueRequest && empty($data['appointment_datetime'])) {
            return response()->json([
                'message' => 'Appointment datetime is required.',
            ], 422);
        }

        if (($data['status'] ?? null) === 'completed') {
            return response()->json([
                'message' => 'Appointments can only be marked completed after payment is recorded.',
                'code' => 'APPOINTMENT_COMPLETION_REQUIRES_PAYMENT',
            ], 422);
        }

        $serviceIds = [];
        if (array_key_exists('service_ids', $data) && is_array($data['service_ids'])) {
            $serviceIds = array_values(array_filter(array_map(fn ($v) => (int) $v, $data['service_ids']), fn ($v) => $v > 0));
        }
        if (array_key_exists('service_id', $data) && $data['service_id']) {
            $serviceIds[] = (int) $data['service_id'];
        }
        $serviceIds = array_values(array_unique($serviceIds));

        if ($isPatient && ! count($serviceIds)) {
            return response()->json([
                'message' => 'Service is required.',
                'code' => 'SERVICE_REQUIRED',
            ], 422);
        }

        unset($data['service_id'], $data['service_ids'], $data['force_duplicate_queue']);

        // Consultation services (or labs flagged requires_consultation) need a
        // doctor; a lab-only set where no service needs a consultation can be
        // registered without assigning a doctor.
        $requiresDoctor = true;
        $services = collect();
        if (count($serviceIds)) {
            $services = Service::query()
                ->whereIn('service_id', $serviceIds)
                ->get();

            $inactive = $services->firstWhere('is_active', false);
            if ($inactive) {
                return response()->json([
                    'message' => 'Selected service is inactive.',
                    'code' => 'SERVICE_INACTIVE',
                ], 422);
            }

            $consultationDepts = $services
                ->filter(fn (Service $service) => strtolower(trim((string) $service->service_category)) === 'consultation')
                ->map(fn (Service $service) => strtolower(trim((string) $service->service_dept)))
                ->filter(fn ($v) => (string) $v !== '')
                ->unique()
                ->values();

            if ($consultationDepts->count() > 1) {
                return response()->json([
                    'message' => 'All consultation services must be from the same department.',
                    'code' => 'SERVICE_GROUP_MISMATCH',
                ], 422);
            }

            $labRequiresConsultation = $services->contains(
                fn (Service $service) => strtolower(trim((string) $service->service_category)) === 'laboratory'
                    && (bool) $service->requires_consultation === true
            );
            $hasConsultation = $services->contains(
                fn (Service $service) => strtolower(trim((string) $service->service_category)) === 'consultation'
            );
            // A walk-in may take a laboratory service on its own even when the
            // service is flagged requires_consultation: the front desk checks the
            // patient's referral papers from the outside clinic at the counter, so
            // the consultation the flag implies already happened elsewhere.
            // Scheduled bookings keep the rule - a laboratory booked online still
            // needs the consultation it hangs off.
            $isWalkIn = strtolower(trim((string) ($data['appointment_type'] ?? ''))) === 'walk_in';
            if ($labRequiresConsultation && ! $hasConsultation && ! $isWalkIn) {
                return response()->json([
                    'message' => 'This service requires a consultation.',
                    'code' => 'LAB_REQUIRES_CONSULTATION',
                ], 422);
            }

            // Only a consultation needs an attending doctor. A laboratory service
            // is owned end to end by the laboratory workflow when it stands alone,
            // so a lab-only walk-in is registered without one.
            $requiresDoctor = $hasConsultation;

            // A walk-in cannot be made up only of scheduled-only services.
            // The rule comes from the service record itself, not a name list.
            $serviceTypes = $services
                ->map(fn (Service $service) => strtolower(trim((string) $service->service_type)))
                ->filter(fn ($v) => (string) $v !== '')
                ->unique()
                ->values();

            if ($data['appointment_type'] === 'walk_in' && $serviceTypes->count() === 1 && $serviceTypes->first() === 'scheduled') {
                return response()->json([
                    'message' => 'Selected service is only available for scheduled appointments.',
                    'code' => 'SERVICE_SCHEDULED_ONLY',
                ], 422);
            }
        }

        // A booking made by a patient is a request: it arrives with no doctor and
        // a date-only datetime, and the receptionist assigns the doctor and time
        // when approving it.
        $isPatientRequest = $isPatient
            && (string) $data['appointment_type'] === 'scheduled'
            && empty($data['doctor_id']);

        if ($requiresDoctor && empty($data['doctor_id']) && ! $isPatientRequest) {
            return response()->json([
                'message' => 'A doctor is required for the selected services.',
                'code' => 'DOCTOR_REQUIRED',
            ], 422);
        }

        // A request is validated by day, because its midnight placeholder would
        // read as a past datetime for today's date.
        if ($isPatientRequest && ! empty($data['appointment_datetime'])) {
            if (Carbon::parse($data['appointment_datetime'])->startOfDay()->lt(now()->startOfDay())) {
                return response()->json([
                    'message' => 'Requested date must not be in the past.',
                    'code' => 'DATETIME_IN_PAST',
                ], 422);
            }
        }

        if (! empty($data['appointment_datetime']) && ! $isPatientRequest) {
            $dt = Carbon::parse($data['appointment_datetime']);
            $doctorId = (int) ($data['doctor_id'] ?? 0);

            if ($data['appointment_type'] === 'scheduled' && $dt->isPast()) {
                return response()->json([
                    'message' => 'Appointment datetime must be in the future.',
                    'code' => 'DATETIME_IN_PAST',
                ], 422);
            }

            $dayKey = strtolower($dt->format('D'));
            $timeValue = $dt->format('H:i:s');

            $isToday = $dt->toDateString() === now()->toDateString();

            $daySchedules = DoctorSchedule::query()
                ->where('doctor_id', $doctorId)
                ->where('day_of_week', $dayKey)
                ->when($isToday, function ($q) {
                    $q->where('is_available', true);
                })
                ->orderBy('start_time')
                ->get();

            if ($daySchedules->isEmpty()) {
                return response()->json([
                    'message' => 'Doctor is not available at the selected time.',
                    'code' => 'DOCTOR_NOT_AVAILABLE',
                ], 422);
            }

            $slotMinutes = 30;
            $intervals = [];

            foreach ($daySchedules as $row) {
                $startStr = (string) $row->start_time;
                $endStr = (string) $row->end_time;

                $startStr = str_contains($startStr, ':') ? $startStr : '';
                $endStr = str_contains($endStr, ':') ? $endStr : '';
                if ($startStr === '' || $endStr === '') {
                    continue;
                }

                $startTime = Carbon::createFromFormat('H:i:s', substr($startStr, 0, 8));
                $endTime = Carbon::createFromFormat('H:i:s', substr($endStr, 0, 8));

                $startMin = ((int) $startTime->format('H')) * 60 + (int) $startTime->format('i');
                $endMin = ((int) $endTime->format('H')) * 60 + (int) $endTime->format('i');

                if ($endMin <= $startMin) {
                    continue;
                }

                $intervals[] = [$startMin, $endMin];
            }

            usort($intervals, fn ($a, $b) => $a[0] <=> $b[0]);

            $merged = [];
            foreach ($intervals as $interval) {
                if (empty($merged)) {
                    $merged[] = $interval;
                    continue;
                }
                $lastIdx = count($merged) - 1;
                [$ls, $le] = $merged[$lastIdx];
                [$cs, $ce] = $interval;
                if ($cs <= $le) {
                    $merged[$lastIdx] = [$ls, max($le, $ce)];
                } else {
                    $merged[] = $interval;
                }
            }

            $selectedMin = ((int) $dt->format('H')) * 60 + (int) $dt->format('i');
            $allowed = [];
            foreach ($merged as [$startMin, $endMin]) {
                for ($m = $startMin; $m + $slotMinutes <= $endMin; $m += $slotMinutes) {
                    $allowed[$m] = true;
                }
            }

            if (! isset($allowed[$selectedMin])) {
                return response()->json([
                    'message' => 'Selected time slot is not available.',
                    'code' => 'SLOT_INVALID',
                ], 422);
            }

            $slotStart = $dt->copy()->seconds(0);
            $slotEnd = $slotStart->copy()->addMinutes($slotMinutes);

            $existingDoctorAppointments = Appointment::query()
                ->where('doctor_id', $doctorId)
                ->whereNotNull('appointment_datetime')
                ->where('appointment_type', 'scheduled')
                ->where('status', '!=', 'cancelled')
                ->whereDate('appointment_datetime', $slotStart->toDateString())
                ->get(['appointment_id', 'appointment_datetime']);

            foreach ($existingDoctorAppointments as $appt) {
                $existingStart = Carbon::parse((string) $appt->appointment_datetime)->seconds(0);
                $existingEnd = $existingStart->copy()->addMinutes($slotMinutes);
                if ($existingStart->lt($slotEnd) && $existingEnd->gt($slotStart)) {
                    return response()->json([
                        'message' => 'Selected time slot already has an appointment.',
                        'code' => 'DOCTOR_CONFLICT',
                    ], 422);
                }
            }

            $patientId = (int) ($data['patient_id'] ?? 0);
            if ($patientId > 0) {
                $existingPatientAppointments = Appointment::query()
                    ->where('patient_id', $patientId)
                    ->whereNotNull('appointment_datetime')
                    ->where('appointment_type', 'scheduled')
                    ->where('status', '!=', 'cancelled')
                    ->whereDate('appointment_datetime', $slotStart->toDateString())
                    ->get(['appointment_id', 'appointment_datetime']);

                foreach ($existingPatientAppointments as $appt) {
                    $existingStart = Carbon::parse((string) $appt->appointment_datetime)->seconds(0);
                    $existingEnd = $existingStart->copy()->addMinutes($slotMinutes);
                    if ($existingStart->lt($slotEnd) && $existingEnd->gt($slotStart)) {
                        return response()->json([
                            'message' => 'Patient already has an appointment in the selected time slot.',
                            'code' => 'PATIENT_CONFLICT',
                        ], 422);
                    }
                }
            }

            if (count($serviceIds)) {
                $doctor = User::query()->find($doctorId);

                if ($doctor) {
                    $doctorSpec = strtolower(trim((string) ($doctor->designation ?? '')));
                    $doctorSpec = trim($doctorSpec);

                    if ($doctorSpec !== '') {
                        foreach ($services as $service) {
                            if (strtolower(trim((string) $service->service_category)) === 'laboratory') {
                                continue;
                            }
                            $serviceDept = trim(strtolower(trim((string) ($service->service_dept ?? ''))));
                            if ($serviceDept === '') {
                                $serviceName = (string) ($service->service_name ?? '');
                                $serviceDept = trim(strtolower(trim(explode(':', $serviceName, 2)[0] ?? $serviceName)));
                            }
                            if ($serviceDept === '') {
                                continue;
                            }

                            $matches = str_contains($doctorSpec, $serviceDept) || str_contains($serviceDept, $doctorSpec);
                            if (! $matches) {
                                return response()->json([
                                    'message' => 'Selected doctor does not match the chosen service.',
                                    'code' => 'DESIGNATION_MISMATCH',
                                ], 422);
                            }
                        }
                    }
                }
            }
        }

        $data['created_by'] = $request->user()->user_id ?? null;

        if ($isReceptionist) {
            $data['status'] = 'confirmed';
        } elseif (! isset($data['status'])) {
            $data['status'] = 'pending';
        }

        if ($data['appointment_type'] === 'walk_in' && (! isset($data['appointment_datetime']) || $data['appointment_datetime'] === null)) {
            $data['appointment_datetime'] = now();
        }

        $appointment = DB::transaction(function () use ($data, $serviceIds) {
            $appointment = Appointment::create($data);
            if (count($serviceIds)) {
                $appointment->services()->sync(array_map(fn ($v) => (int) $v, $serviceIds));
            }
            return $appointment;
        });

        $appointment->load(['patient', 'doctor', 'services']);

        // Walk-in patients are present now - direct laboratory services skip the
        // doctor and are enqueued for the laboratory workflow right away.
        if ((string) $appointment->appointment_type === 'walk_in') {
            LabRequestController::ensureDirectLabRequests($appointment, true);

            // Surface the laboratory queue code so the reception screen can pop
            // the queue card immediately for lab-only walk-ins (no doctor).
            $labQueue = Queue::query()
                ->where('appointment_id', (int) $appointment->appointment_id)
                ->where('queue_type', 'laboratory')
                ->whereDate('queue_datetime', now()->toDateString())
                ->whereIn('status', array_merge(Queue::activeStatuses(), [Queue::STATUS_UNQUEUED]))
                ->first();

            if ($labQueue) {
                $appointment->setAttribute('queue_code', $labQueue->queue_code);
            }
        }

        if ((string) $appointment->appointment_type === 'scheduled' && $appointment->appointment_datetime) {
            $this->notifyDoctorNewAppointment($appointment);
        }

        if ((string) $appointment->appointment_type === 'walk_in' && $appointment->appointment_datetime) {
            $doctorId = (int) ($appointment->doctor_id ?? 0);
            if ($doctorId > 0) {
                $scheduledAt = $appointment->appointment_datetime instanceof Carbon
                    ? $appointment->appointment_datetime
                    : Carbon::parse((string) $appointment->appointment_datetime);
                Notification::notifyUsers(
                    [$doctorId],
                    '[Walk-in Appointment] A new walk-in appointment has been assigned to you on '.$scheduledAt->format('F j \a\t g:i A').'.',
                    'appointment',
                    'New Walk-in Appointment',
                    $appointment->appointment_id,
                    'appointments'
                );
            }
        }

        if ($isPatient && (string) $appointment->appointment_type === 'scheduled' && $appointment->appointment_datetime) {
            // A patient booking is a request the receptionist still has to review,
            // so the alert names the patient and deep-links to the requests tab.
            $requestPatientName = trim(
                (string) ($appointment->patient->firstname ?? '').' '.(string) ($appointment->patient->lastname ?? '')
            );

            Notification::notifyReceptionists(
                '[Appointment Request] '.($requestPatientName !== '' ? $requestPatientName : 'A patient').' submitted an appointment request.',
                'appointment',
                'Appointment Request',
                $appointment->appointment_id,
                'appointments'
            );
        }

        if ($isReceptionist && (string) $appointment->appointment_type === 'walk_in') {
            Notification::notifyReceptionists(
                    '[Walk-in Appointment] A walk-in appointment was registered.',
                    'appointment',
                    'Walk-in Appointment',
                    $appointment->appointment_id,
                    'appointments'
                );
        }

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'appointment_created',
            'appointments',
            (int) $appointment->appointment_id,
            [
                'patient_id' => (int) $appointment->patient_id,
                'doctor_id' => (int) $appointment->doctor_id,
                'status' => (string) ($appointment->status ?? ''),
            ]
        );

        // Broadcast slot update via Reverb
        if ($appointment->doctor_id) {
            event(new AppointmentSlotUpdated($appointment->doctor_id, $appointment->toArray()));
        }

        return response()->json($appointment, 201);
    }

    public function show(Appointment $appointment)
    {
        $currentUser = request()->user();
        if ($currentUser && $currentUser->role === 'patient') {
            if (! $currentUser->canAccessPatientId((int) $appointment->patient_id)) {
                abort(403);
            }
        }

        $appointment->load(['patient', 'doctor', 'queue', 'transaction', 'transaction.prescriptions.items.medicine', 'services']);

        // Attach the latest lab request (+ result) to each service pivot so the
        // consultation screen can render lab-flow actions ("View results",
        // "Complete lab") without an extra round-trip.
        $pivotIds = $appointment->services->pluck('pivot.id')->filter();
        if ($pivotIds->isNotEmpty()) {
            $labRequests = \App\Models\LabRequest::with('labResult')
                ->whereIn('appointment_service_id', $pivotIds)
                ->get()
                ->keyBy('appointment_service_id');
            $appointment->services->each(function ($service) use ($labRequests) {
                $service->pivot->lab_request = $labRequests->get((int) $service->pivot->id);
            });
        }

        return $appointment;
    }

    public function update(Request $request, Appointment $appointment)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $previousDoctorId = (int) $appointment->doctor_id;
        $previousStatus = (string) ($appointment->status ?? '');
        $previousDatetime = $appointment->appointment_datetime
            ? $appointment->appointment_datetime->format('Y-m-d H:i:s')
            : null;

        $data = $request->validate([
            'patient_id' => ['sometimes', 'exists:users,user_id'],
            'doctor_id' => ['sometimes', 'exists:users,user_id'],
            'appointment_datetime' => ['sometimes', 'date'],
            'appointment_type' => ['sometimes', 'in:walk_in,scheduled'],
            'status' => ['sometimes', 'in:pending,confirmed,awaiting_payment,completed,cancelled,no_show'],
            'reason_for_visit' => ['sometimes', 'nullable', 'string'],
            'priority_level' => ['sometimes', 'integer'],
            'check_in_time' => ['sometimes', 'nullable', 'date'],
            'service_id' => ['sometimes', 'nullable', 'exists:services,service_id'],
            'service_ids' => ['sometimes', 'array'],
            'service_ids.*' => ['integer', 'exists:services,service_id'],
        ]);

        $serviceIds = null;
        if (array_key_exists('service_ids', $data) || array_key_exists('service_id', $data)) {
            $ids = [];
            if (array_key_exists('service_ids', $data) && is_array($data['service_ids'])) {
                $ids = array_values(array_filter(array_map(fn ($v) => (int) $v, $data['service_ids']), fn ($v) => $v > 0));
            }
            if (array_key_exists('service_id', $data) && $data['service_id']) {
                $ids[] = (int) $data['service_id'];
            }
            $ids = array_values(array_unique($ids));
            unset($data['service_id'], $data['service_ids']);

            $services = collect();
            if (count($ids)) {
                $services = Service::query()
                    ->whereIn('service_id', $ids)
                    ->get();

                $inactive = $services->firstWhere('is_active', false);
                if ($inactive) {
                    return response()->json([
                        'message' => 'Selected service is inactive.',
                        'code' => 'SERVICE_INACTIVE',
                    ], 422);
                }

                $consultationDepts = $services
                    ->filter(fn (Service $service) => strtolower(trim((string) $service->service_category)) === 'consultation')
                    ->map(fn (Service $service) => strtolower(trim((string) $service->service_dept)))
                    ->filter(fn ($v) => (string) $v !== '')
                    ->unique()
                    ->values();

                if ($consultationDepts->count() > 1) {
                    return response()->json([
                        'message' => 'All consultation services must be from the same department.',
                        'code' => 'SERVICE_GROUP_MISMATCH',
                    ], 422);
                }

                $labRequiresConsultation = $services->contains(
                    fn (Service $service) => strtolower(trim((string) $service->service_category)) === 'laboratory'
                        && (bool) $service->requires_consultation === true
                );
                $hasConsultation = $services->contains(
                    fn (Service $service) => strtolower(trim((string) $service->service_category)) === 'consultation'
                );
                if ($labRequiresConsultation && ! $hasConsultation) {
                    return response()->json([
                        'message' => 'This service requires a consultation.',
                        'code' => 'LAB_REQUIRES_CONSULTATION',
                    ], 422);
                }

                $doctorIdForCheck = array_key_exists('doctor_id', $data) ? (int) ($data['doctor_id'] ?? 0) : (int) $appointment->doctor_id;
                $doctor = $doctorIdForCheck > 0 ? User::query()->find($doctorIdForCheck) : null;
                if ($doctor) {
                    $doctorSpec = strtolower(trim((string) ($doctor->designation ?? '')));
                    $doctorSpec = trim($doctorSpec);

                    if ($doctorSpec !== '') {
                        foreach ($services as $service) {
                            if (strtolower(trim((string) $service->service_category)) === 'laboratory') {
                                continue;
                            }
                            $serviceDept = trim(strtolower(trim((string) ($service->service_dept ?? ''))));
                            if ($serviceDept === '') {
                                $serviceName = (string) ($service->service_name ?? '');
                                $serviceDept = trim(strtolower(trim(explode(':', $serviceName, 2)[0] ?? $serviceName)));
                            }
                            if ($serviceDept === '') {
                                continue;
                            }

                            $matches = str_contains($doctorSpec, $serviceDept) || str_contains($serviceDept, $doctorSpec);
                            if (! $matches) {
                                return response()->json([
                                    'message' => 'Selected doctor does not match the chosen service.',
                                    'code' => 'DESIGNATION_MISMATCH',
                                ], 422);
                            }
                        }
                    }
                }
            }

            $serviceIds = $ids;
        }

        if (array_key_exists('doctor_id', $data)) {
            $doctor = User::query()->find((int) $data['doctor_id']);
            if (! $doctor || $doctor->role !== 'doctor') {
                return response()->json([
                    'message' => 'Selected doctor is invalid.',
                    'code' => 'INVALID_DOCTOR',
                ], 422);
            }
            if ($this->isDoctorUnavailable((int) $doctor->user_id)) {
                return response()->json([
                    'message' => 'Doctor is currently unavailable.',
                    'code' => 'DOCTOR_UNAVAILABLE',
                ], 422);
            }
        }

        if (array_key_exists('status', $data) && $data['status'] === 'completed') {
            $hasPaidTransaction = Transaction::query()
                ->where('appointment_id', (int) $appointment->appointment_id)
                ->where('payment_status', 'paid')
                ->exists();

            if (! $hasPaidTransaction) {
                return response()->json([
                    'message' => 'Appointments can only be marked completed after payment is recorded.',
                    'code' => 'APPOINTMENT_COMPLETION_REQUIRES_PAYMENT',
                ], 422);
            }
        }

        DB::transaction(function () use ($appointment, $data, $serviceIds) {
            $appointment->update($data);
            if ($serviceIds !== null) {
                $appointment->services()->sync(array_map(fn ($v) => (int) $v, $serviceIds));
            }

            // Auto-update linked queue to "awaiting_payment" when appointment is marked as awaiting_payment
            if (array_key_exists('status', $data) && $data['status'] === 'awaiting_payment') {
                Queue::query()
                    ->where('appointment_id', (int) $appointment->appointment_id)
                    ->whereNotIn('status', ['done', 'cancelled', 'no_show', 'skipped', 'awaiting_payment'])
                    ->update(['status' => 'awaiting_payment']);
            }
        });

        $appointment->refresh();
        $this->notifyPatientForAppointmentStatusChange($appointment, $previousStatus, (string) ($appointment->status ?? ''));
        $this->notifyPatientForReschedule($appointment, $previousDatetime, $previousStatus);

        $doctorChanged = array_key_exists('doctor_id', $data) && (int) $appointment->doctor_id !== $previousDoctorId;
        // Reception approves a request with a single PUT that assigns the
        // doctor *and* flips the status to confirmed. That first assignment is
        // an approval, not a reassignment, so the two must not be told apart
        // by the doctor id alone or the patient is told their doctor was
        // "reassigned" the moment their booking was accepted.
        $approvedNow = strtolower(trim((string) $appointment->status)) === 'confirmed'
            && strtolower(trim($previousStatus)) !== 'confirmed';

        if ($approvedNow || $doctorChanged) {
            $appointment->loadMissing(['patient', 'doctor']);
            $newDoctorName = trim(implode(' ', array_filter([
                $appointment->doctor?->firstname,
                $appointment->doctor?->lastname,
            ])));
            if ($newDoctorName === '') {
                $newDoctorName = 'Doctor #'.$appointment->doctor_id;
            }

            $conversation = Conversation::ensureForPatient((int) $appointment->patient_id);

            Message::create([
                'conversation_id' => $conversation->conversation_id,
                'sender' => 'bot',
                'message_text' => $approvedNow
                    ? $this->appointmentApprovalLine($appointment)
                    : 'Your doctor has been reassigned to '.$newDoctorName.'.',
            ]);
        }

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'appointment_updated',
            'appointments',
            (int) $appointment->appointment_id,
            [
                'fields' => array_keys($data),
            ]
        );

        // Broadcast slot update via Reverb
        if ($appointment->doctor_id) {
            event(new AppointmentSlotUpdated($appointment->doctor_id, $appointment->toArray()));
        }

        return $appointment->load(['patient', 'doctor', 'queue', 'transaction', 'transaction.prescriptions.items.medicine', 'services']);
    }

    private function isDoctorUnavailable(int $doctorId): bool
    {
        $payload = Cache::store('file')->get('doctor_availability:'.$doctorId);
        return is_array($payload) && ($payload['is_available'] ?? null) === false;
    }

    private function notifyPatientForAppointmentStatusChange(Appointment $appointment, ?string $before, ?string $after): void
    {
        $previous = strtolower(trim((string) $before));
        $current = strtolower(trim((string) $after));
        $patientId = (int) ($appointment->patient_id ?? 0);

        if ($patientId < 1 || $current === '' || $current === $previous) {
            return;
        }

        $message = match ($current) {
            'confirmed' => '[Appointment Approved] '.$this->appointmentApprovalLine($appointment),
            'cancelled' => '[Appointment Rejected] Your appointment was rejected.',
            default => null,
        };

        if ($message !== null) {
            $title = $current === 'confirmed' ? 'Appointment Approved' : 'Appointment Rejected';
            Notification::notifyUsers(
                [$patientId],
                $message,
                'appointment',
                $title,
                $appointment->appointment_id,
                'appointments'
            );
        }
    }

 
    /**
     * The single wording the patient sees when a booking is approved. Shared by
     * the notification card and the chatbot message so the two can never drift
     * apart - both read "approved on <date> at <time>, with <doctor>".
     */
    private function appointmentApprovalLine(Appointment $appointment): string
    {
        $appointment->loadMissing('doctor');

        $parts = [];

        $at = $appointment->appointment_datetime;
        if ($at) {
            $parts[] = Carbon::parse((string) $at)->format('M j, Y g:i A');
        }

        $doctorName = trim(implode(' ', array_filter([
            $appointment->doctor?->firstname,
            $appointment->doctor?->lastname,
        ])));
        if ($doctorName !== '') {
            $parts[] = 'Dr. '.$doctorName;
        }

        if (empty($parts)) {
            return 'Your appointment has been approved.';
        }

        return 'Your appointment has been approved on '.implode(', ', $parts).'.';
    }

    private function notifyPatientForReschedule(Appointment $appointment, ?string $before, ?string $previousStatus): void
    {
        $at = $appointment->appointment_datetime;
        $patientId = (int) ($appointment->patient_id ?? 0);

        if (! $at || $patientId < 1 || $before === null) {
            return;
        }

        if ($before === $at->format('Y-m-d H:i:s')) {
            return;
        }

        $status = strtolower(trim((string) $appointment->status));
        if ($status !== strtolower(trim((string) $previousStatus))) {
            return;
        }

        if (in_array($status, ['cancelled', 'completed', 'no_show'], true)) {
            return;
        }

        $appointment->loadMissing('doctor');
        $doctorName = trim(implode(' ', array_filter([
            $appointment->doctor?->firstname,
            $appointment->doctor?->lastname,
        ])));

        Notification::notifyUsers(
            [$patientId],
            '[Appointment Rescheduled] Your appointment has been rescheduled to '
            .$at->format('M j, Y g:i A')
            .($doctorName !== '' ? ' with Dr. '.$doctorName : '').'.',
            'appointment',
            'Appointment Rescheduled',
            $appointment->appointment_id,
            'appointments'
        );
    }

    private function notifyDoctorNewAppointment(Appointment $appointment): void
    {
        $doctorId = (int) ($appointment->doctor_id ?? 0);
        if ($doctorId < 1 || ! $appointment->appointment_datetime) {
            return;
        }

        $scheduledAt = $appointment->appointment_datetime instanceof Carbon
            ? $appointment->appointment_datetime
            : Carbon::parse((string) $appointment->appointment_datetime);

        Notification::notifyUsers(
            [$doctorId],
            '[New Appointment] You have a new appointment on '.$scheduledAt->format('F j \a\t g:i A').'.',
            'appointment',
            'New Appointment',
            $appointment->appointment_id,
            'appointments'
        );
    }

   
    public function updateStatus(Request $request, Appointment $appointment)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:confirmed,completed,cancelled,no_show'],
        ]);

        $appointment->status = $data['status'];
        $appointment->save();

        return response()->json($appointment);
    }

    public function destroy(Appointment $appointment)
    {
        $currentUser = request()->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $doctorId = (int) $appointment->doctor_id;
        $appointmentData = $appointment->toArray();

        $appointment->delete();

        LogEntry::write(
            optional(request()->user())->user_id ? (int) request()->user()->user_id : null,
            'appointment_deleted',
            'appointments',
            (int) $appointment->appointment_id,
            [
                'patient_id' => (int) $appointment->patient_id,
                'doctor_id' => (int) $appointment->doctor_id,
            ]
        );

        // Broadcast slot update via Reverb
        if ($doctorId) {
            event(new AppointmentSlotUpdated($doctorId, $appointmentData));
        }

        return response()->json([
            'message' => 'Appointment deleted',
        ]);
    }
}
