<?php

namespace App\Http\Controllers;

use App\Events\QueueUpdated;
use App\Http\LabControllers\LabRequestController;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Conversation;
use App\Models\DoctorSchedule;
use App\Models\MedicalBackground;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Queue;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        // Auto-mark past-day queues as no_show. `done` and `awaiting_payment` are
        // preserved: awaiting_payment means the patient already received every
        // service and is only at the cashier, and it is a locked status everywhere
        // else in this controller - sweeping it destroyed served visits.
        Queue::whereDate('queue_datetime', '<', now()->toDateString())
            ->whereNotIn('status', ['done', 'awaiting_payment', Queue::STATUS_UNQUEUED])
            ->update(['status' => 'no_show']);

        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $query = Queue::with(['appointment.patient', 'appointment.doctor', 'appointment.services']);

        $currentUser = $request->user();
        $isPatient = $currentUser && $currentUser->role === 'patient';

        if ($isPatient) {
            $query->whereHas('appointment', function ($q) use ($currentUser) {
                $q->whereIn('patient_id', $currentUser->accessiblePatientIds());
            });
        }

        if ($request->filled('doctor_id')) {
            $doctorId = $request->query('doctor_id');
            $query->whereHas('appointment', function ($q) use ($doctorId) {
                $q->where('doctor_id', $doctorId);
            });
        }

        if ($request->filled('date')) {
            $date = $request->query('date');
            $query->whereDate('queue_datetime', $date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $paginator = $query
            ->orderByDesc('queue_datetime')
            ->paginate($perPage);

        $defaultMinutesPerPatient = (int) env('QUEUE_MINUTES_PER_PATIENT', 10);
        if ($defaultMinutesPerPatient < 1) {
            $defaultMinutesPerPatient = 10;
        }
        if ($defaultMinutesPerPatient > 120) {
            $defaultMinutesPerPatient = 120;
        }

        $doctorDateCache = [];
        $snapshotForDoctorDate = function (?int $doctorId, string $date, string $queueType) use (&$doctorDateCache, $defaultMinutesPerPatient): array {
            $key = ($doctorId ?? 0).'|'.$date.'|'.$queueType;
            if (array_key_exists($key, $doctorDateCache)) {
                return (array) $doctorDateCache[$key];
            }

            $items = $this->queuesForLine($doctorId, $date, $queueType);

            $durations = [];
            foreach ($items as $row) {
                $row->loadMissing('appointment.services');
                $total = 0;
                foreach (($row->appointment?->services ?? []) as $service) {
                    $minutes = (int) ($service->duration_minutes ?? 0);
                    if ($minutes > 0) {
                        $total += $minutes;
                    }
                }
                if ($total < 1) {
                    $total = $defaultMinutesPerPatient;
                }
                $durations[] = $total;
            }

            $avg = $defaultMinutesPerPatient;
            if (count($durations)) {
                $avg = (int) round(array_sum($durations) / count($durations));
                if ($avg < 1) {
                    $avg = $defaultMinutesPerPatient;
                }
                if ($avg > 120) {
                    $avg = 120;
                }
            }

            $sorted = $items->sort(fn (Queue $a, Queue $b) => $this->compareQueueOrder($a, $b))->values();

            $positions = [];
            foreach ($sorted as $idx => $row) {
                $positions[(int) $row->queue_id] = (int) $idx + 1;
            }

            $doctorDateCache[$key] = [
                'avg' => $avg,
                'positions' => $positions,
            ];

            return (array) $doctorDateCache[$key];
        };

        $paginator->getCollection()->transform(function (Queue $queue) use ($snapshotForDoctorDate, $defaultMinutesPerPatient) {
            $queue->loadMissing('appointment.services');

            $doctorId = $queue->appointment ? $queue->appointment->doctor_id : null;
            $date = $queue->queue_datetime ? $queue->queue_datetime->toDateString() : now()->toDateString();
            $queueType = strtolower(trim((string) $queue->queue_type)) ?: 'consultation';
            $isLaboratory = $queueType === 'laboratory';

            // A consultation row needs its doctor to be placed, because that
            // line belongs to the doctor. A laboratory row does not: the lab is
            // one shared line, so it is ranked the same way the lab board ranks
            // it - otherwise its ETA stayed on "Calculating" for every order
            // that had no doctor assigned yet.
            if (! $doctorId && ! $isLaboratory) {
                $queue->position = null;
                $queue->estimated_wait_minutes = null;
                $queue->avg_service_minutes = null;

                return $queue;
            }

            $snapshot = $snapshotForDoctorDate(
                $isLaboratory ? null : (int) $doctorId,
                $date,
                $queueType
            );
            $positions = is_array($snapshot['positions'] ?? null) ? $snapshot['positions'] : [];
            $position = $positions[(int) $queue->queue_id] ?? null;

            $avgMinutes = (int) ($snapshot['avg'] ?? $defaultMinutesPerPatient);
            if ($avgMinutes < 1) {
                $avgMinutes = $defaultMinutesPerPatient;
            }

            $aheadCount = $position ? max(0, ((int) $position) - 1) : null;
            $estimatedWait = $queue->status === 'serving' ? 0 : ($aheadCount != null ? max(0, $aheadCount * $avgMinutes) : null);

            $queue->position = $position;
            $queue->estimated_wait_minutes = $estimatedWait;
            $queue->avg_service_minutes = $avgMinutes;

            return $queue;
        });

        return $paginator;
    }

    public function activeExists(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || ! in_array((string) $currentUser->role, ['admin', 'receptionist'], true)) {
            abort(403);
        }

        $request->validate([
            'patient_id' => ['required', 'integer', 'exists:users,user_id'],
        ]);

        $patientId = (int) $request->query('patient_id');
        $date = now()->toDateString();

        $exists = Queue::query()
            ->whereDate('queue_datetime', $date)
            ->whereIn('status', array_merge(Queue::activeStatuses(), ['awaiting_payment', Queue::STATUS_UNQUEUED]))
            ->whereHas('appointment', function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            })
            ->exists();

        return response()->json([
            'exists' => $exists,
        ]);
    }

    public function store(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            return response()->json([
                'message' => 'Patients cannot enter the queue directly.',
            ], 403);
        }

        $data = $request->validate([
            'appointment_id' => ['required', 'exists:appointments,appointment_id'],
            'force_duplicate_patient' => ['nullable', 'boolean'],
        ]);

        $queueAt = now();
        $date = $queueAt->toDateString();
        $appointment = Appointment::query()
            ->with(['patient'])
            ->find((int) $data['appointment_id']);

        if (! $appointment) {
            return response()->json([
                'message' => 'Appointment not found.',
            ], 404);
        }

        $duplicateAppointment = Queue::query()
            ->where('appointment_id', (int) $data['appointment_id'])
            ->whereDate('queue_datetime', $date)
            ->whereIn('status', array_merge(Queue::activeStatuses(), [Queue::STATUS_UNQUEUED]))
            ->where(function ($q) {
                // Only consultation queues block a new queue entry - a
                // laboratory queue created for direct-lab walk-ins must not
                // prevent the consultation queue from being created too.
                $q->where('queue_type', 'consultation')
                    ->orWhereNull('queue_type');
            })
            ->exists();

        if ($duplicateAppointment) {
            return response()->json([
                'message' => 'This appointment is already in the queue.',
            ], 422);
        }

        $patientId = (int) ($appointment->patient_id ?? 0);
        $forceDuplicatePatient = (bool) ($data['force_duplicate_patient'] ?? false);
        if ($patientId > 0) {
            $duplicatePatient = Queue::query()
                ->whereDate('queue_datetime', $date)
                // Ignore queues created for THIS same appointment - a direct-lab
                // walk-in already has its laboratory queue auto-created, which
                // must not block the consultation queue for the same visit.
                ->where('appointment_id', '!=', (int) $data['appointment_id'])
                ->whereIn('status', array_merge(Queue::activeStatuses(), ['awaiting_payment', Queue::STATUS_UNQUEUED]))
                ->whereHas('appointment', function ($q) use ($patientId) {
                    $q->where('patient_id', $patientId);
                })
                ->exists();

            if ($duplicatePatient && ! $forceDuplicatePatient) {
                return response()->json([
                    'message' => 'This patient is already in the queue.',
                ], 422);
            }
        }

        $max = Queue::whereDate('queue_datetime', $date)->max('queue_number');
        $queueNumber = ((int) $max) + 1;

        $queue = Queue::create([
            'appointment_id' => (int) $data['appointment_id'],
            'queue_number' => $queueNumber,
            'queue_datetime' => $queueAt,
            'status' => 'waiting',
        ]);

        // Direct laboratory services skip the doctor - enqueue them for the
        // laboratory workflow right away (same visit).
        LabRequestController::ensureDirectLabRequests($appointment, true);

        $queue->load(['appointment.patient', 'appointment.doctor']);
        $this->broadcastQueueUpdated(
            $queue->appointment ? (int) $queue->appointment->doctor_id : null,
            $queue
        );

        return response()->json($queue, 201);
    }

    public function callNext(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || ! in_array((string) $currentUser->role, ['admin', 'receptionist', 'doctor', 'laboratory_personnel'], true)) {
            abort(403);
        }

        $data = $request->validate([
            'doctor_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'queue_type' => ['nullable', 'in:consultation,laboratory'],
        ]);

        // Laboratory queue call-next - a small service-specific queue handled
        // by lab personnel. It never touches the doctor/consultation logic.
        if (($data['queue_type'] ?? 'consultation') === 'laboratory') {
            return $this->callNextLaboratory();
        }

        $selectedDoctorId = array_key_exists('doctor_id', $data) && $data['doctor_id'] !== null
            ? (int) $data['doctor_id']
            : null;

        $isDoctorUser = (string) $currentUser->role === 'doctor';
        if ($isDoctorUser) {
            $ownDoctorId = (int) $currentUser->user_id;
            if ($selectedDoctorId && $selectedDoctorId !== $ownDoctorId) {
                return response()->json([
                    'message' => 'Doctors can only call patients from their own queue.',
                    'code' => 'DOCTOR_QUEUE_MISMATCH',
                ], 403);
            }

            $selectedDoctorId = $ownDoctorId;
        }

        if ($selectedDoctorId) {
            $isDoctor = User::query()
                ->where('user_id', $selectedDoctorId)
                ->where('role', 'doctor')
                ->exists();
            if (! $isDoctor) {
                return response()->json([
                    'message' => 'Selected doctor is invalid.',
                    'code' => 'INVALID_DOCTOR',
                ], 422);
            }
        }

        $now = now();
        $date = $now->toDateString();

        // Consultation call-next must only ever touch consultation queues. A
        // mixed walk-in also has a laboratory queue for the same doctor, and it
        // must never be pulled into (or block) the doctor/consultation flow.
        $consultationScope = function ($q) {
            $q->where('queue_type', 'consultation')
                ->orWhereNull('queue_type');
        };

        if ($isDoctorUser && $selectedDoctorId) {
            $doctorServingCount = Queue::query()
                ->whereDate('queue_datetime', $date)
                ->where('status', 'serving')
                ->where($consultationScope)
                ->whereHas('appointment', function ($q) use ($selectedDoctorId) {
                    $q->where('doctor_id', $selectedDoctorId);
                })
                ->count();

            if ($doctorServingCount > 0) {
                return response()->json([
                    'message' => 'You still have a patient marked as serving.',
                    'code' => 'DOCTOR_SLOT_OCCUPIED',
                ], 422);
            }

            $nextForDoctor = DB::transaction(function () use ($date, $selectedDoctorId, $consultationScope) {
                $candidate = Queue::query()
                    ->with(['appointment.patient', 'appointment.doctor'])
                    ->whereDate('queue_datetime', $date)
                    ->where('status', Queue::STATUS_WAITING)
                    ->where($consultationScope)
                    ->whereHas('appointment', function ($q) use ($selectedDoctorId) {
                        $q->where('doctor_id', $selectedDoctorId);
                    })
                    ->orderByRaw($this->priorityOrderExpression().' ASC')
                    ->orderByRaw('COALESCE(queue_number, 999999) ASC')
                    ->orderByRaw('COALESCE(queue_datetime, NOW()) ASC')
                    ->orderBy('queue_id')
                    ->lockForUpdate()
                    ->first();

                if (! $candidate) {
                    return null;
                }

                return $this->markQueueAsServing($candidate);
            });

            if (! $nextForDoctor) {
                return response()->json([
                    'message' => 'No waiting patients are queued for you right now.',
                    'code' => 'NO_WAITING_FOR_SELECTED_DOCTOR',
                    'meta' => [
                        'selected_doctor_id' => $selectedDoctorId,
                    ],
                ], 422);
            }

            $this->broadcastQueueUpdated($selectedDoctorId, $nextForDoctor);

            return response()->json([
                'queue' => $nextForDoctor,
                'meta' => [
                    'selected_doctor_id' => $selectedDoctorId,
                ],
            ]);
        }

        $dayKey = strtolower($now->format('D'));
        $time = $now->format('H:i:s');

        $activeDoctorIds = DoctorSchedule::query()
            ->where('day_of_week', $dayKey)
            ->where('is_available', true)
            ->where('start_time', '<=', $time)
            ->where('end_time', '>=', $time)
            ->pluck('doctor_id')
            ->unique()
            ->values()
            ->all();

        if (! count($activeDoctorIds)) {
            $activeDoctorIds = DoctorSchedule::query()
                ->where('day_of_week', $dayKey)
                ->where('is_available', true)
                ->pluck('doctor_id')
                ->unique()
                ->values()
                ->all();
        }

        $activeDoctorIds = array_slice(array_map(fn ($v) => (int) $v, $activeDoctorIds), 0, 4);
        $capacity = count($activeDoctorIds);

        if ($capacity < 1) {
            return response()->json([
                'message' => 'No active doctors are available right now.',
                'code' => 'NO_ACTIVE_DOCTORS',
            ], 422);
        }

        if ($selectedDoctorId) {
            $selectedDoctorIsActive = in_array($selectedDoctorId, $activeDoctorIds, true);
            if (! $selectedDoctorIsActive) {
                return response()->json([
                    'message' => 'Selected doctor is not in an active schedule right now.',
                    'code' => 'DOCTOR_NOT_ACTIVE',
                ], 422);
            }
        }

        $servingDoctorIds = Queue::query()
            ->with('appointment')
            ->whereDate('queue_datetime', $date)
            ->where('status', 'serving')
            ->where($consultationScope)
            ->get()
            ->map(function (Queue $q) {
                return (int) ($q->appointment?->doctor_id ?? 0);
            })
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $occupied = Queue::query()
            ->whereDate('queue_datetime', $date)
            ->where('status', 'serving')
            ->where($consultationScope)
            ->count();
        if ($occupied >= $capacity) {
            return response()->json([
                'message' => 'There are still '.$occupied.'/'.$capacity.' patients currently being served. Please wait until one slot is available.',
                'code' => 'SERVING_SLOTS_FULL',
                'meta' => [
                    'capacity' => $capacity,
                    'occupied' => $occupied,
                ],
            ], 422);
        }

        $availableDoctorIds = array_values(array_diff($activeDoctorIds, $servingDoctorIds));
        if (! $selectedDoctorId && ! count($availableDoctorIds)) {
            return response()->json([
                'message' => 'No serving slots are currently available.',
                'code' => 'NO_AVAILABLE_SLOTS',
            ], 422);
        }

        if ($selectedDoctorId) {
            if (in_array($selectedDoctorId, $servingDoctorIds, true)) {
                return response()->json([
                    'message' => 'Selected doctor is still serving a patient.',
                    'code' => 'DOCTOR_SLOT_OCCUPIED',
                ], 422);
            }
            $availableDoctorIds = [$selectedDoctorId];
        }

        $next = DB::transaction(function () use ($date, $availableDoctorIds, $consultationScope) {
            $candidate = Queue::query()
                ->with(['appointment.patient', 'appointment.doctor'])
                ->whereDate('queue_datetime', $date)
                ->where('status', Queue::STATUS_WAITING)
                ->where($consultationScope)
                ->whereHas('appointment', function ($q) use ($availableDoctorIds) {
                    $q->whereIn('doctor_id', $availableDoctorIds);
                })
                ->orderByRaw($this->priorityOrderExpression().' ASC')
                ->orderByRaw('COALESCE(queue_number, 999999) ASC')
                ->orderByRaw('COALESCE(queue_datetime, NOW()) ASC')
                ->orderBy('queue_id')
                ->lockForUpdate()
                ->first();

            if (! $candidate) {
                return null;
            }

            return $this->markQueueAsServing($candidate);
        });

        if (! $next) {
            $waitingForActiveDoctors = Queue::query()
                ->whereDate('queue_datetime', $date)
                ->where('status', 'waiting')
                ->where($consultationScope)
                ->whereHas('appointment', function ($q) use ($activeDoctorIds) {
                    $q->whereIn('doctor_id', $activeDoctorIds);
                })
                ->count();
            $waitingForSelectedDoctor = null;
            if ($selectedDoctorId) {
                $waitingForSelectedDoctor = Queue::query()
                    ->whereDate('queue_datetime', $date)
                    ->where('status', 'waiting')
                    ->where($consultationScope)
                    ->whereHas('appointment', function ($q) use ($selectedDoctorId) {
                        $q->where('doctor_id', $selectedDoctorId);
                    })
                    ->count();
            }
            return response()->json([
                'message' => $selectedDoctorId
                    ? (($waitingForSelectedDoctor ?? 0) > 0
                        ? 'Selected doctor has waiting patients but is not available for call-next yet.'
                        : 'No waiting patients are queued for the selected doctor right now.')
                    : ($waitingForActiveDoctors > 0
                        ? 'Waiting patients exist, but all active serving slots are currently occupied.'
                        : 'No waiting patients are eligible to be called right now.'),
                'code' => $selectedDoctorId ? 'NO_WAITING_FOR_SELECTED_DOCTOR' : 'NO_ELIGIBLE_WAITING',
                'meta' => [
                    'capacity' => $capacity,
                    'occupied' => $occupied,
                    'waiting_for_active_doctors' => $waitingForActiveDoctors,
                    'waiting_for_selected_doctor' => $waitingForSelectedDoctor,
                    'selected_doctor_id' => $selectedDoctorId,
                ],
            ], 422);
        }

        $this->broadcastQueueUpdated(
            $next->appointment ? (int) $next->appointment->doctor_id : null,
            $next
        );

        return response()->json([
            'queue' => $next,
            'meta' => [
                'capacity' => $capacity,
                'selected_doctor_id' => $selectedDoctorId,
            ],
        ]);
    }

    /**
     * Call the next waiting patient in the laboratory queue.
     * queues.status only tracks the patient's position - the actual service
     * lifecycle lives on appointment_services.status / lab_requests.status.
     */
    private function callNextLaboratory()
    {
        $today = now()->toDateString();

        $next = DB::transaction(function () use ($today) {
            return Queue::query()
                ->with(['appointment.patient', 'appointment.doctor'])
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'laboratory')
                ->where('status', Queue::STATUS_WAITING)
                ->orderByRaw($this->priorityOrderExpression().' ASC')
                ->orderBy('queue_number')
                ->orderBy('queue_id')
                ->lockForUpdate()
                ->first();
        });

        if (! $next) {
            return response()->json([
                'message' => 'No waiting patients are in the laboratory queue right now.',
                'code' => 'NO_WAITING_LABORATORY',
            ], 422);
        }

        $next = $this->markQueueAsServing($next);

        $this->broadcastQueueUpdated(
            $next->appointment ? (int) $next->appointment->doctor_id : null,
            $next
        );

        return response()->json([
            'queue' => $next,
            'meta' => ['queue_type' => 'laboratory'],
        ]);
    }

    public function join(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role !== 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'doctor_id' => ['required', 'exists:users,user_id'],
            'reason_for_visit' => ['nullable', 'string'],
            'patient_id' => ['sometimes', 'exists:users,user_id'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'exists:services,service_id'],
        ]);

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

        $targetPatientId = (int) $currentUser->user_id;
        if ($request->filled('patient_id')) {
            $candidate = (int) $request->input('patient_id');
            if (! $currentUser->canAccessPatientId($candidate)) {
                abort(403);
            }
            $targetPatientId = $candidate;
        }

        $today = now()->toDateString();
        $currentDayKey = strtolower(now()->format('D'));
        $currentTime = now()->format('H:i:s');
        $activeExists = Queue::query()
            ->whereDate('queue_datetime', $today)
            ->whereIn('status', array_merge(Queue::activeStatuses(), [Queue::STATUS_UNQUEUED]))
            ->whereHas('appointment', function ($q) use ($targetPatientId) {
                $q->where('patient_id', $targetPatientId);
            })
            ->exists();

        if ($activeExists) {
            return response()->json([
                'message' => 'You already have an active queue entry.',
            ], 422);
        }

        $hasActiveSchedule = DoctorSchedule::query()
            ->where('doctor_id', (int) $data['doctor_id'])
            ->where('day_of_week', $currentDayKey)
            ->where('is_available', true)
            ->where('start_time', '<=', $currentTime)
            ->where('end_time', '>=', $currentTime)
            ->exists();

        if (! $hasActiveSchedule) {
            return response()->json([
                'message' => 'Selected doctor is not in an active schedule right now.',
                'code' => 'DOCTOR_NOT_ACTIVE',
            ], 422);
        }

        $serviceIds = array_values(array_unique(array_map('intval', $data['service_ids'] ?? [])));
        if (! count($serviceIds)) {
            return response()->json([
                'message' => 'Service is required.',
                'code' => 'SERVICE_REQUIRED',
            ], 422);
        }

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

        $serviceGroups = $services
            ->map(function (Service $service) {
                $serviceName = (string) ($service->service_name ?? '');
                $serviceCategory = strtolower(trim(explode(':', $serviceName, 2)[0] ?? $serviceName));
                return trim($serviceCategory);
            })
            ->filter(fn ($v) => (string) $v !== '')
            ->unique()
            ->values();

        if ($serviceGroups->count() > 1) {
            return response()->json([
                'message' => 'All selected services must match the first chosen service.',
                'code' => 'SERVICE_GROUP_MISMATCH',
            ], 422);
        }

        // A walk-in cannot be made up only of scheduled-only services.
        // The rule comes from the service record itself, not a name list.
        $serviceTypes = $services
            ->map(fn (Service $service) => strtolower(trim((string) $service->service_type)))
            ->filter(fn ($v) => (string) $v !== '')
            ->unique()
            ->values();

        if ($serviceTypes->count() === 1 && $serviceTypes->first() === 'scheduled') {
            return response()->json([
                'message' => 'Selected service is only available for scheduled appointments.',
                'code' => 'SERVICE_SCHEDULED_ONLY',
            ], 422);
        }

        $doctorSpec = strtolower(trim((string) ($doctor->designation ?? '')));
        if ($doctorSpec !== '') {
            foreach ($services as $service) {
                $serviceName = (string) ($service->service_name ?? '');
                $serviceCategory = strtolower(trim(explode(':', $serviceName, 2)[0] ?? $serviceName));
                $serviceCategory = trim($serviceCategory);
                if ($serviceCategory === '') {
                    continue;
                }

                $matches = str_contains($doctorSpec, $serviceCategory) || str_contains($serviceCategory, $doctorSpec);
                if (! $matches) {
                    return response()->json([
                        'message' => 'Selected doctor does not match the chosen service.',
                        'code' => 'DESIGNATION_MISMATCH',
                    ], 422);
                }
            }
        }

        $priorityLevel = 5;

        $result = DB::transaction(function () use ($currentUser, $data, $targetPatientId, $priorityLevel, $serviceIds) {
            $appointment = Appointment::create([
                'patient_id' => $targetPatientId,
                'doctor_id' => (int) $data['doctor_id'],
                'created_by' => $currentUser->user_id,
                'appointment_datetime' => now(),
                'appointment_type' => 'walk_in',
                'status' => 'confirmed',
                'reason_for_visit' => $data['reason_for_visit'] ?? null,
                'priority_level' => $priorityLevel,
            ]);

            $appointment->services()->sync($serviceIds);

            $queueAt = now();
            $date = $queueAt->toDateString();
            $max = Queue::whereDate('queue_datetime', $date)->max('queue_number');
            $queueNumber = ((int) $max) + 1;

            $queue = Queue::create([
                'appointment_id' => $appointment->appointment_id,
                'queue_number' => $queueNumber,
                'queue_datetime' => $queueAt,
                'status' => 'waiting',
                'priority_level' => $priorityLevel,
            ]);

            return $queue->load(['appointment.patient', 'appointment.doctor', 'appointment.services']);
        });

        $this->broadcastQueueUpdated((int) $data['doctor_id'], $result);

        return response()->json($result, 201);
    }

    public function show(Request $request, Queue $queue)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            $queue->loadMissing('appointment');
            if (! $queue->appointment || ! $currentUser->canAccessPatientId((int) $queue->appointment->patient_id)) {
                abort(403);
            }
        }

        return $queue->load(['appointment.patient', 'appointment.doctor']);
    }

    public function update(Request $request, Queue $queue)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $previousStatus = (string) $queue->status;
        $previousQueueNumber = (int) $queue->queue_number;

        $data = $request->validate([
            'queue_number' => ['sometimes', 'integer'],
            'queue_datetime' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'in:waiting,serving,awaiting_payment,done,cancelled,no_show,skipped,on_hold,un_queued'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:255'],
            'priority_level' => ['sometimes', 'integer'],
            'requeue_position' => ['sometimes', 'in:last,second,specific'],
            'position' => ['sometimes', 'integer', 'min:1'],
        ]);

        $nextStatus = array_key_exists('status', $data) ? $data['status'] : null;

        // Laboratory queues are a service-specific queue - they are never paid
        // at this stage and never force the appointment into completed.
        $isLabQueue = strtolower(trim((string) $queue->queue_type)) === 'laboratory';

        // Lock: if queue is in a terminal/locked state, reject further modifications
        $lockedStatuses = ['awaiting_payment', 'done', 'cancelled', 'no_show'];
        $currentStatus = strtolower(trim((string) $queue->status));
        if ($currentStatus === Queue::STATUS_UNQUEUED
            && $nextStatus !== null
            && ! in_array($nextStatus, [Queue::STATUS_UNQUEUED, Queue::STATUS_WAITING], true)) {
            return response()->json([
                'message' => 'Unqueued patients must be added back to the queue before changing their status.',
                'code' => 'QUEUE_REENTRY_REQUIRED',
            ], 422);
        }

        if ($currentStatus === Queue::STATUS_UNQUEUED && $nextStatus === Queue::STATUS_WAITING) {
            $placement = $request->validate([
                'requeue_position' => ['required', 'in:last,second,specific'],
                'position' => ['required_if:requeue_position,specific', 'nullable', 'integer', 'min:1'],
            ]);
            $data = array_merge($data, $placement);
        }
        if (in_array($currentStatus, $lockedStatuses, true)) {
            return response()->json([
                'message' => 'Queue entry is locked and cannot be modified. Current status: ' . $currentStatus . '.',
                'code' => 'QUEUE_LOCKED',
            ], 422);
        }

        if ($nextStatus === 'done' && ! $isLabQueue) {
            $queue->loadMissing('appointment');
            $appointmentId = (int) (optional($queue->appointment)->appointment_id ?? 0);

            $hasPaidTransaction = $appointmentId > 0
                ? Transaction::query()
                    ->where('appointment_id', $appointmentId)
                    ->where('payment_status', 'paid')
                    ->exists()
                : false;

            if (! $hasPaidTransaction) {
                return response()->json([
                    'message' => 'Queue can only be marked done after the appointment payment is recorded.',
                    'code' => 'QUEUE_DONE_REQUIRES_PAYMENT',
                ], 422);
            }
        }

        DB::transaction(function () use ($queue, $data, $nextStatus, $isLabQueue, $currentStatus) {
            $payload = $data;
            unset($payload['requeue_position'], $payload['position']);
            $queue->loadMissing('appointment');

            $date = $queue->queue_datetime ? $queue->queue_datetime->toDateString() : now()->toDateString();
            $doctorId = (int) ($queue->appointment?->doctor_id ?? 0);

            if ($currentStatus === Queue::STATUS_UNQUEUED && $nextStatus === Queue::STATUS_WAITING) {
                $queueType = strtolower(trim((string) $queue->queue_type)) ?: 'consultation';
                $line = $this->queuesForLine($doctorId, $date, $queueType, true)
                    ->sort(fn (Queue $a, Queue $b) => $this->compareQueueOrder($a, $b))
                    ->values();
                $insertionPosition = match ($data['requeue_position']) {
                    'second' => min(1, $line->count()),
                    'specific' => (int) $data['position'] - 1,
                    default => $line->count(),
                };

                if ($insertionPosition > $line->count()) {
                    throw ValidationException::withMessages([
                        'position' => 'The specified position is beyond the end of this queue.',
                    ]);
                }

                $line->splice($insertionPosition, 0, [$queue]);
                foreach ($line->values() as $index => $lineQueue) {
                    $lineQueue->update(['queue_number' => $index + 1]);
                }
            } elseif ($nextStatus === Queue::STATUS_SKIPPED) {
                $skipCount = max(0, (int) ($queue->skip_count ?? 0)) + 1;

                $allActive = Queue::query()
                    ->whereDate('queue_datetime', $date)
                    ->whereIn('status', [Queue::STATUS_WAITING, Queue::STATUS_SKIPPED, Queue::STATUS_SERVING, Queue::STATUS_ON_HOLD])
                    ->when($doctorId > 0, function ($query) use ($doctorId) {
                        $query->whereHas('appointment', function ($subQuery) use ($doctorId) {
                            $subQuery->where('doctor_id', $doctorId);
                        });
                    })
                    ->orderBy('queue_number')
                    ->lockForUpdate()
                    ->get();

                $currentIdx = $allActive->search(function ($q) use ($queue) {
                    return $q->queue_id === $queue->queue_id;
                });

                if ($currentIdx === false) {
                    $currentIdx = $allActive->count() - 1;
                }

                $newIdx = min($currentIdx + $skipCount, $allActive->count() - 1);
                $items = collect($allActive);
                $movingItem = $items->splice($currentIdx, 1)->first();
                if ($movingItem) {
                    $items->splice($newIdx, 0, [$movingItem]);
                }

                foreach ($items->values() as $i => $q) {
                    $q->update(['queue_number' => $i + 1]);
                }

                $payload['skip_count'] = $skipCount;
            } elseif ($nextStatus === Queue::STATUS_SERVING) {
                $payload['skip_turns_remaining'] = 0;
            } elseif ($nextStatus !== null) {
                $payload['skip_turns_remaining'] = 0;
            }

            // Record the reason for hold, skip, and unqueue actions. Other
            // statuses clear the remark when the patient returns to the flow.
            if ($nextStatus !== null) {
                if (in_array($nextStatus, [Queue::STATUS_ON_HOLD, Queue::STATUS_SKIPPED, Queue::STATUS_UNQUEUED], true)) {
                    $remark = trim((string) ($payload['remarks'] ?? ''));
                    $payload['remarks'] = $remark !== '' ? $remark : match ($nextStatus) {
                        Queue::STATUS_ON_HOLD => Queue::DEFAULT_HOLD_REMARK,
                        Queue::STATUS_UNQUEUED => Queue::DEFAULT_UNQUEUED_REMARK,
                        default => Queue::DEFAULT_SKIP_REMARK,
                    };
                } else {
                    $payload['remarks'] = null;
                }
            }

            $queue->update($payload);

            if ($nextStatus === 'serving' && ! $isLabQueue) {
                $servingDoctorId = $queue->appointment ? $queue->appointment->doctor_id : null;
                $servingDate = $queue->queue_datetime ? $queue->queue_datetime->toDateString() : null;

                if ($servingDoctorId && $servingDate) {
                    Queue::query()
                        ->where('queue_id', '!=', $queue->queue_id)
                        ->whereHas('appointment', function ($q) use ($servingDoctorId) {
                            $q->where('doctor_id', $servingDoctorId);
                        })
                        ->whereDate('queue_datetime', $servingDate)
                        ->where('status', 'serving')
                        ->update(['status' => 'waiting']);

                    $this->activateSkippedQueuesAfterCall((int) $servingDoctorId, $servingDate, (int) $queue->queue_id);
                }
            }

            if ($nextStatus === 'done') {
                $queue->loadMissing('appointment');
                $appointment = $queue->appointment;

                if ($appointment && (string) $appointment->status !== 'completed') {
                    // The visit status is derived from its services, never from
                    // the queue. Closing a consultation queue while laboratory
                    // work is still outstanding used to force the appointment to
                    // `completed`: that state is terminal for recalculateStatus()
                    // and the cashier may only record payment on
                    // `awaiting_payment`, so a finished consult+lab visit could
                    // never be paid.
                    $hasOutstandingService = AppointmentService::query()
                        ->where('appointment_id', (int) $appointment->appointment_id)
                        ->whereIn('status', ['pending', 'in_progress', 'awaiting_lab'])
                        ->exists();

                    if ($isLabQueue || $hasOutstandingService) {
                        // Laboratory queue completion never forces the appointment
                        // into completed - its status is derived from its services.
                        $appointment->recalculateStatus();
                    } else {
                        $appointment->update(['status' => 'completed']);
                    }
                }
            }
        });

        $queue->refresh()->load(['appointment.patient', 'appointment.doctor']);

        // Notify doctor when manually set to serving
        if ($nextStatus === 'serving' && $queue->appointment?->patient) {
            $doctorId = (int) ($queue->appointment->doctor_id ?? 0);
            if ($doctorId > 0) {
                $patientName = trim(($queue->appointment->patient->firstname ?? '') . ' ' . ($queue->appointment->patient->lastname ?? ''));
                if (!$patientName) $patientName = 'a patient';
                Notification::notifyUsers(
                    [$doctorId],
                    '[Serving] You are now serving ' . $patientName . '.',
                    'queue',
                    'Now Serving',
                    $queue->queue_id,
                    'queues'
                );
            }
        }

        $statusChanged = array_key_exists('status', $data) && (string) $queue->status !== $previousStatus;
        $queueNumberChanged = array_key_exists('queue_number', $data) && (int) $queue->queue_number !== $previousQueueNumber;

        // Also detect implicit queue number changes (e.g., skip re-ordering renumbers all entries)
        if (! $queueNumberChanged && (int) $queue->queue_number !== $previousQueueNumber) {
            $queueNumberChanged = true;
        }

        if (($statusChanged || $queueNumberChanged) && $queue->appointment) {
            $appointment = $queue->appointment;
            $conversation = Conversation::ensureForPatient((int) $appointment->patient_id);

            $messageText = null;
            $notificationTitle = 'Queue Update';
            $notificationBody = null;
            $statusText = null;
            if ($statusChanged) {
                if ($queue->status === 'waiting') {
                    $notificationBody = 'You are now waiting in the queue.';
                    $statusText = 'Waiting';
                } elseif ($queue->status === 'serving') {
                    $notificationBody = 'You are now being called. Please proceed to the consultation area.';
                    $statusText = 'Being Called';
                } elseif ($queue->status === 'awaiting_payment') {
                    $notificationBody = 'Your consultation is done and payment is pending.';
                    $statusText = 'Awaiting_payment';
                } elseif ($queue->status === 'done') {
                    $notificationBody = 'Your queue entry is marked as done. Thank you!';
                    $statusText = 'Done';
                } elseif ($queue->status === 'cancelled') {
                    $notificationBody = 'Your queue entry was cancelled.';
                    $statusText = 'Cancelled';
                } elseif ($queue->status === 'skipped') {
                    $notificationTitle = 'Queue Skipped';
                    $notificationBody = 'Your queue entry was temporarily skipped and will be called again.';
                    $statusText = 'Skipped';
                } elseif ($queue->status === 'on_hold') {
                    $notificationTitle = 'Queue On Hold';
                    $notificationBody = 'Your queue entry has been placed on hold.';
                    $statusText = 'On Hold';
                }
            }

            $ordinalSuffix = function ($n) {
                $suffixes = ['th', 'st', 'nd', 'rd'];
                $mod100 = $n % 100;
                return $n . ($mod100 >= 11 && $mod100 <= 13 ? 'th' : ($suffixes[$n % 10] ?? 'th'));
            };

            // For skip operations, ALWAYS include position (even if queue_number didn't change)
            // For other operations, only include position when queue_number actually changed
            if ($queueNumberChanged || ($statusChanged && $queue->status === 'skipped')) {
                // The patient's real place in their own line, matching the app
                // and the board. queue_number is one daily sequence shared by
                // both lines and every doctor, so it drifted from the position
                // the patient is actually shown.
                $position = $this->effectivePosition($queue) ?? (int) $queue->queue_number;

                $positionMessage = null;
                if ($position === 2) {
                    $positionMessage = 'You are at position 2. You are next in line ->please be ready.';
                } elseif ($position === 3) {
                    $positionMessage = 'You are at position 3. You are nearing your turn, get ready.';
                } elseif ($position === 4 || $position === 5) {
                    $positionMessage = 'You are now in position '.$ordinalSuffix($position).' ->near your turn.';
                } elseif (in_array($position, [6, 7, 8, 9, 10], true)) {
                    $positionMessage = 'You are at position '.$ordinalSuffix($position).' in the queue.';
                } else {
                    $positionMessage = 'Your queue position is now '.$ordinalSuffix($position).'.';
                }

                // Combine with existing status message instead of overwriting
                if ($notificationBody && $positionMessage) {
                    $notificationBody = $notificationBody.' '.$positionMessage;
                } elseif ($positionMessage) {
                    $notificationBody = $positionMessage;
                }
            }

            if ($notificationBody) {
                $messageText = 'Queue update: '.$notificationBody;
            }

            if ($messageText) {
                Message::create([
                    'conversation_id' => $conversation->conversation_id,
                    'sender' => 'bot',
                    'message_text' => $messageText,
                ]);

                Notification::notifyUsers(
                    [(int) $appointment->patient_id],
                    '['.$notificationTitle.'] '.$notificationBody,
                    'appointment',
                    $statusText ?? $notificationTitle,
                    $queue->queue_id,
                    'queues'
                );
            }

            // When positions change (e.g. skip re-ordering), notify ALL affected patients
            if ($queueNumberChanged || ($statusChanged && $queue->status === 'skipped')) {
                $allAffected = Queue::with(['appointment.patient'])
                    ->whereDate('queue_datetime', $queue->queue_datetime)
                    ->whereIn('status', [Queue::STATUS_WAITING, Queue::STATUS_SKIPPED])
                    ->where('queue_id', '!=', $queue->queue_id)
                    ->orderBy('queue_number')
                    ->get();

                foreach ($allAffected as $affectedQ) {
                    $pos = $this->effectivePosition($affectedQ) ?? (int) $affectedQ->queue_number;
                    $posMsg = null;

                    if ($pos === 2) {
                        $posMsg = 'Your queue position has been updated. You are at position 2 -> next in line, please be ready.';
                    } elseif ($pos === 3) {
                        $posMsg = 'Your queue position has been updated. You are at position 3 -> nearing your turn, get ready.';
                    } elseif ($pos === 4 || $pos === 5) {
                        $posMsg = 'Your queue position has been updated. You are now in position '.$ordinalSuffix($pos).' -> near your turn.';  
                    } elseif (in_array($pos, [6, 7, 8, 9, 10], true)) {
                        $posMsg = 'Your queue position has been updated. You are at position '.$ordinalSuffix($pos).' in the queue.';
                    } else {
                        $posMsg = 'Your queue position has been updated. You are now at position '.$ordinalSuffix($pos).'.';
                    }

                    $affConv = Conversation::ensureForPatient((int) $affectedQ->appointment->patient_id);

                    Message::create([
                        'conversation_id' => $affConv->conversation_id,
                        'sender' => 'bot',
                        'message_text' => 'Queue update: '.$posMsg,
                    ]);

                    Notification::notifyUsers(
                        [(int) $affectedQ->appointment->patient_id],
                        '[Queue Position Update] '.$posMsg,
                        'appointment',
                        'Position Updated',
                        $affectedQ->queue_id,
                        'queues'
                    );
                }
            }
        }

        // When a queue advances (called/completed), notify remaining active patients of improved position
        $advancingStatuses = ['serving', 'awaiting_payment', 'done', 'cancelled', 'no_show', Queue::STATUS_UNQUEUED];
        $isAdvancing = $statusChanged && in_array($queue->status, $advancingStatuses, true);
        if ($isAdvancing && $queue->appointment) {
            $advancingDoctorId = (int) ($queue->appointment->doctor_id ?? 0);
            $advancingType = strtolower(trim((string) $queue->queue_type)) ?: 'consultation';
            $isLabAdvance = $advancingType === 'laboratory';

            // Only the line that actually moved is re-counted: a laboratory row
            // finishing must not renumber the consultation queue, and the lab is
            // one shared line rather than the doctor's own - the same split
            // queuesForLine() and the display boards use.
            $allRemaining = Queue::with(['appointment.patient'])
                ->whereDate('queue_datetime', $queue->queue_datetime ? $queue->queue_datetime->toDateString() : now()->toDateString())
                ->whereIn('status', [Queue::STATUS_WAITING, Queue::STATUS_SKIPPED])
                ->when(
                    $isLabAdvance,
                    fn ($q) => $q->where('queue_type', 'laboratory'),
                    fn ($q) => $q->where(function ($sub) {
                        $sub->where('queue_type', 'consultation')->orWhereNull('queue_type');
                    })
                )
                ->when(! $isLabAdvance && $advancingDoctorId > 0, function ($q) use ($advancingDoctorId) {
                    $q->whereHas('appointment', function ($sub) use ($advancingDoctorId) {
                        $sub->where('doctor_id', $advancingDoctorId);
                    });
                })
                ->get()
                ->sort(fn (Queue $a, Queue $b) => $this->compareQueueOrder($a, $b))
                ->values();

            foreach ($allRemaining as $i => $remainingQ) {
                // Where this patient now stands in their own line - the same
                // number the board shows, priority jumps included.
                $effectivePos = $this->effectivePosition($remainingQ) ?? ($i + 1);

                // If a skipped queue reaches position 1, automatically reactivate it to waiting
                if ($effectivePos === 1 && $remainingQ->status === Queue::STATUS_SKIPPED) {
                    $remainingQ->update(['status' => Queue::STATUS_WAITING]);
                    // Also send a notification about reactivation
                    if ($remainingQ->appointment?->patient_id) {
                        $reactivateConv = Conversation::ensureForPatient((int) $remainingQ->appointment->patient_id);
                        Message::create([
                            'conversation_id' => $reactivateConv->conversation_id,
                            'sender' => 'bot',
                            'message_text' => 'Queue update: You are now next in line. Please be ready.',
                        ]);
                    }
                }

                if ($effectivePos > 10) continue; // Only notify top 10 positions

                $posMsg = null;
                if ($effectivePos === 1) {
                    $posMsg = 'The queue has advanced ->you are next in line, please be ready.';
                } elseif ($effectivePos === 2) {
                    $posMsg = 'The queue has advanced ->you are now at position 2. Next in line, please be ready.';
                } elseif ($effectivePos === 3) {
                    $posMsg = 'The queue has advanced ->you are now at position 3. Nearing your turn, get ready.';
                } elseif ($effectivePos === 4 || $effectivePos === 5) {
                    $posMsg = 'The queue has advanced ->you are now in position '.$ordinalSuffix($effectivePos).' ->near your turn.';
                } elseif (in_array($effectivePos, [6, 7, 8, 9, 10], true)) {
                    $posMsg = 'The queue has advanced ->you are now at position '.$ordinalSuffix($effectivePos).' in the queue.';
                }

                if ($posMsg && $remainingQ->appointment?->patient_id) {
                    $affConv = Conversation::ensureForPatient((int) $remainingQ->appointment->patient_id);
                    Message::create([
                        'conversation_id' => $affConv->conversation_id,
                        'sender' => 'bot',
                        'message_text' => 'Queue update: '.$posMsg,
                    ]);
                    Notification::notifyUsers(
                        [(int) $remainingQ->appointment->patient_id],
                        '[Queue Position Update] '.$posMsg,
                        'appointment',
                        'Position Updated',
                        $remainingQ->queue_id,
                        'queues'
                    );
                }
            }
        }

        $this->broadcastQueueUpdated(
            $queue->appointment ? (int) $queue->appointment->doctor_id : null,
            $queue
        );

        return $queue;
    }

    public function move(Request $request, Queue $queue)
    {
        // Lock: prevent moving queue entries in terminal/locked states
        $lockedStatuses = ['awaiting_payment', 'done', 'cancelled', 'no_show'];
        $currentStatus = strtolower(trim((string) $queue->status));
        if (in_array($currentStatus, $lockedStatuses, true)) {
            return response()->json([
                'message' => 'Queue entry is locked and cannot be moved. Current status: ' . $currentStatus . '.',
                'code' => 'QUEUE_LOCKED',
            ], 422);
        }

        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $direction = $data['direction'];

        $todayQueues = Queue::query()
            ->whereDate('queue_datetime', $queue->queue_datetime ? $queue->queue_datetime->toDateString() : now()->toDateString())
            // Reorder only within the same queue type so laboratory queues never
            // get shuffled around by consultation-queue moves (or vice versa).
            ->where('queue_type', (string) $queue->queue_type)
            ->whereIn('status', ['waiting', 'serving', 'skipped', 'on_hold'])
            ->orderBy('queue_number')
            ->get()
            ->values();

        $currentIndex = $todayQueues->search(function ($q) use ($queue) {
            return (int) $q->queue_id === (int) $queue->queue_id;
        });

        if ($currentIndex === false) {
            return response()->json(['message' => 'Queue entry not found in today\'s active queue.'], 404);
        }

        $swapIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;

        if ($swapIndex < 0 || $swapIndex >= $todayQueues->count()) {
            return response()->json(['message' => 'Cannot move further '.$direction.'.'], 422);
        }

        $swapQueue = $todayQueues->get($swapIndex);
        $currentNumber = (int) $queue->queue_number;
        $swapNumber = (int) $swapQueue->queue_number;

        DB::transaction(function () use ($queue, $swapQueue, $currentNumber, $swapNumber) {
            $queue->update(['queue_number' => $swapNumber]);
            $swapQueue->update(['queue_number' => $currentNumber]);
        });

        $queue->refresh()->load(['appointment.patient', 'appointment.doctor', 'appointment.services']);
        $swapQueue->refresh()->load(['appointment.patient', 'appointment.doctor', 'appointment.services']);

        $this->broadcastQueueUpdated(
            $queue->appointment ? (int) $queue->appointment->doctor_id : null,
            $queue
        );

        return response()->json([
            'message' => 'Queue entry moved '.$direction.'.',
            'queue' => $queue,
        ]);
    }

    private function broadcastQueueUpdated(?int $doctorId, ?Queue $queue = null): void
    {
        $payload = null;
        if ($queue) {
            $queue->loadMissing(['appointment.patient', 'appointment.doctor', 'appointment.services']);
            $payload = $queue->toArray();
        }

        event(new QueueUpdated($doctorId, $payload));
    }

    private function isDoctorUnavailable(int $doctorId): bool
    {
        $payload = Cache::store('file')->get('doctor_availability:'.$doctorId);
        return is_array($payload) && ($payload['is_available'] ?? null) === false;
    }

    private function priorityOrderExpression(string $column = 'priority_level'): string
    {
        return "CASE COALESCE($column, 5) WHEN 1 THEN 1 WHEN 2 THEN 2 ELSE 5 END";
    }

    /**
     * Every queue row that shares one line with the given doctor / type.
     *
     * Consultation is a per-doctor line, the laboratory is one shared line -
     * the split that index(), callNext() and the display boards all use. Kept
     * here so a second caller cannot drift from it, which is how the position
     * numbers in the queue messages ended up disagreeing with the screens.
     *
     * @return Collection<int, Queue>
     */
    private function queuesForLine(?int $doctorId, string $date, string $queueType, bool $lockForUpdate = false): Collection
    {
        $query = Queue::query()
            ->with(['appointment.services'])
            ->whereDate('queue_datetime', $date)
            ->whereIn('status', Queue::activeStatuses())
            ->when(
                $queueType === 'laboratory',
                fn ($query) => $query->where('queue_type', 'laboratory'),
                fn ($query) => $query->where(function ($sub) {
                    $sub->where('queue_type', 'consultation')->orWhereNull('queue_type');
                })
            )
            ->when(
                $queueType !== 'laboratory' && $doctorId,
                fn ($query) => $query->whereHas('appointment', function ($sub) use ($doctorId) {
                    $sub->where('doctor_id', $doctorId);
                })
            );

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * Where this queue actually stands in its own line, 1-based - the same
     * number the queue board and the patient app show.
     *
     * `queue_number` is not that number: it is one daily sequence shared by
     * both lines and every doctor, so a patient sent to the laboratory after a
     * few consultations was told "position 8" while the board showed them 2nd.
     *
     * Returns null for a consultation row with no doctor: there is no line to
     * place it in, which is what the API reports for it too.
     */
    private function effectivePosition(Queue $queue): ?int
    {
        $queue->loadMissing('appointment');

        $doctorId = (int) ($queue->appointment?->doctor_id ?? 0);
        $queueType = strtolower(trim((string) $queue->queue_type)) ?: 'consultation';
        $isLaboratory = $queueType === 'laboratory';

        if (! $doctorId && ! $isLaboratory) {
            return null;
        }

        $date = $queue->queue_datetime
            ? $queue->queue_datetime->toDateString()
            : now()->toDateString();

        $line = $this->queuesForLine($isLaboratory ? null : $doctorId, $date, $queueType)
            ->sort(fn (Queue $a, Queue $b) => $this->compareQueueOrder($a, $b))
            ->values();

        $index = $line->search(
            fn (Queue $row) => (int) $row->queue_id === (int) $queue->queue_id
        );

        return $index === false ? null : (int) $index + 1;
    }

    private function compareQueueOrder(Queue $a, Queue $b): int
    {
        $statusRank = function (?string $status): int {
            return match (strtolower(trim((string) $status))) {
                Queue::STATUS_WAITING, Queue::STATUS_SKIPPED => 0,
                Queue::STATUS_SERVING => 1,
                Queue::STATUS_ON_HOLD => 2,
                Queue::STATUS_AWAITING_PAYMENT => 3,
                Queue::STATUS_DONE => 4,
                Queue::STATUS_CANCELLED => 5,
                Queue::STATUS_NO_SHOW => 6,
                default => 7,
            };
        };

        $statusCompare = $statusRank($a->status) <=> $statusRank($b->status);
        if ($statusCompare !== 0) {
            return $statusCompare;
        }

        $priorityCompare = (Queue::sanitizePriorityLevel($a->priority_level) ?? 5)
            <=> (Queue::sanitizePriorityLevel($b->priority_level) ?? 5);
        if ($priorityCompare !== 0) {
            return $priorityCompare;
        }

        $numberCompare = (int) ($a->queue_number ?? 999999) <=> (int) ($b->queue_number ?? 999999);
        if ($numberCompare !== 0) {
            return $numberCompare;
        }

        $timeCompare = (optional($a->queue_datetime)?->getTimestamp() ?? PHP_INT_MAX)
            <=> (optional($b->queue_datetime)?->getTimestamp() ?? PHP_INT_MAX);
        if ($timeCompare !== 0) {
            return $timeCompare;
        }

        return (int) ($a->queue_id ?? 0) <=> (int) ($b->queue_id ?? 0);
    }

    private function markQueueAsServing(Queue $queue): Queue
    {
        $queue->loadMissing('appointment');

        $queue->update([
            'status' => Queue::STATUS_SERVING,
            'skip_turns_remaining' => 0,
        ]);

        $doctorId = (int) ($queue->appointment?->doctor_id ?? 0);
        $date = $queue->queue_datetime ? $queue->queue_datetime->toDateString() : null;
        $queueType = strtolower(trim((string) $queue->queue_type)) ?: 'consultation';

        if ($doctorId > 0 && $date) {
            $this->activateSkippedQueuesAfterCall($doctorId, $date, (int) $queue->queue_id, $queueType);
        }

        return $queue->refresh()->load(['appointment.patient', 'appointment.doctor']);
    }

    private function activateSkippedQueuesAfterCall(int $doctorId, string $date, ?int $exceptQueueId = null, string $queueType = 'consultation'): void
    {
        // Set ALL skipped queues for this doctor/date back to waiting immediately
        Queue::query()
            ->whereDate('queue_datetime', $date)
            ->where('queue_type', $queueType)
            ->where('status', Queue::STATUS_SKIPPED)
            ->when($exceptQueueId, function ($query) use ($exceptQueueId) {
                $query->where('queue_id', '!=', $exceptQueueId);
            })
            ->whereHas('appointment', function ($query) use ($doctorId) {
                $query->where('doctor_id', $doctorId);
            })
            ->update([
                'status' => Queue::STATUS_WAITING,
                'skip_turns_remaining' => 0,
            ]);
    }

    public function destroy(Request $request, Queue $queue)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $queue->loadMissing('appointment');
        $doctorId = $queue->appointment ? (int) $queue->appointment->doctor_id : null;

        $queue->delete();

        $this->broadcastQueueUpdated($doctorId);

        return response()->json([
            'message' => 'Queue entry deleted',
        ]);
    }
}
