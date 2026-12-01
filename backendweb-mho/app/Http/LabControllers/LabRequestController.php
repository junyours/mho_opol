<?php

namespace App\Http\LabControllers;

use App\Events\QueueUpdated;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\LabRequest;
use App\Models\Queue;
use Illuminate\Http\Request;

/**
 * Doctor "Request Lab" flow - lab-focused endpoint, kept in the
 * app/Http/LabControllers directory alongside LabController and routed
 * through routes/LabApi.php.
 */
class LabRequestController extends Controller
{
    /**
     * List lab requests (with their results) for a patient. Used by the
     * doctor's patient-records "Laboratory History" tab.
     */
    public function index(Request $request)
    {
        $currentUser = $request->user();

        $request->validate([
            'patient_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) $request->query('per_page', 50);
        if ($perPage < 1) {
            $perPage = 50;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $query = LabRequest::with([
            'appointmentService.appointment.patient',
            'appointmentService.service',
            'labResult.performedBy',
        ]);

        // Optional patient scoping: admins/doctors may list all lab requests
        // (used by the admin Laboratory History section), while patients are
        // always restricted to their own accessible records below.
        if ($request->filled('patient_id')) {
            $query->whereHas('appointmentService.appointment', function ($q) use ($request) {
                $q->where('patient_id', (int) $request->input('patient_id'));
            });
        }

        if ($currentUser && $currentUser->role === 'patient') {
            $query->whereHas('appointmentService.appointment', function ($q) use ($currentUser) {
                $q->whereIn('patient_id', $currentUser->accessiblePatientIds());
            });
        }

        return $query->orderByDesc('requested_at')->orderByDesc('lab_request_id')->paginate($perPage);
    }

    
    public function store(Request $request)
    {
        // Only doctors (or admins) may request laboratory services.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor'], true)) {
            abort(403);
        }

        $data = $request->validate([
            'appointment_service_id' => ['required', 'integer', 'exists:appointment_services,id'],
            'requested_by' => ['nullable', 'integer', 'exists:users,user_id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointmentService = AppointmentService::with(['appointment', 'service'])
            ->find((int) $data['appointment_service_id']);

        if (! $appointmentService) {
            return response()->json([
                'ok' => false,
                'message' => 'Appointment service not found.',
            ], 404);
        }

        // Only laboratory services can be requested through the lab flow.
        if (! $appointmentService->service
            || strtolower(trim((string) $appointmentService->service->service_category)) !== 'laboratory') {
            return response()->json([
                'ok' => false,
                'message' => 'Only laboratory services can be sent to the laboratory.',
                'code' => 'NOT_A_LAB_SERVICE',
            ], 422);
        }

        $requestedBy = $data['requested_by'] ?? $request->user()?->user_id ?? null;

        // Idempotent: reuse an existing lab request for this appointment service.
        $existing = LabRequest::where('appointment_service_id', (int) $appointmentService->id)->exists();

        $labRequest = LabRequest::firstOrCreate(
            ['appointment_service_id' => (int) $appointmentService->id],
            [
                'requested_by' => $requestedBy,
                'status' => 'queued',
                'requested_at' => now(),
                'remarks' => $data['remarks'] ?? null,
            ]
        );

        if ((string) $appointmentService->status !== 'awaiting_lab') {
            $appointmentService->update(['status' => 'awaiting_lab']);
            $appointmentService->loadMissing('appointment');
            if ($appointmentService->appointment) {
                $appointmentService->appointment->recalculateStatus();
            }
        }

        // Put the patient on the laboratory queue. Each doctor-requested lab
        // gets its own queue entry scoped to this appointment service, because
        // the doctor decides individually whether each lab is needed.
        $queue = null;
        $appointment = $appointmentService->appointment;
        if ($appointment) {
            $today = now()->toDateString();
            $appointmentServiceId = (int) $appointmentService->id;

            $queue = Queue::query()
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'laboratory')
                ->where('appointment_id', (int) $appointment->appointment_id)
                ->where('appointment_service_id', $appointmentServiceId)
                ->whereIn('status', array_merge(Queue::activeStatuses(), [Queue::STATUS_UNQUEUED]))
                ->first();

            if (! $queue) {
                $max = Queue::whereDate('queue_datetime', $today)->max('queue_number');
                $queueNumber = ((int) $max) + 1;

                $queue = Queue::create([
                    'appointment_id' => (int) $appointment->appointment_id,
                    'appointment_service_id' => $appointmentServiceId,
                    'queue_type' => 'laboratory',
                    'queue_number' => $queueNumber,
                    'queue_datetime' => now(),
                    'status' => 'waiting',
                    'priority_level' => Queue::sanitizePriorityLevel($appointment->priority_level) ?? 5,
                ]);
            }
        }

        // Keep realtime queue counters in sync (laboratory total + by doctor).
        if ($queue) {
            $doctorId = $appointment && $appointment->doctor_id ? (int) $appointment->doctor_id : null;
            QueueUpdated::dispatch($doctorId, $queue->load(['appointment.patient', 'appointment.services'])->toArray());
        }

        return response()->json([
            'ok' => true,
            'message' => 'Lab request submitted and the patient was added to the laboratory queue.',
            'created' => ! $existing,
            'lab_request' => $labRequest->load(['appointmentService.service']),
            'queue' => $queue ? $queue->load(['appointment.patient', 'appointment.services']) : null,
        ], $existing ? 200 : 201);
    }

    /**
     * Override the status of a single lab request.
     *
     * Used by the admin Laboratory History section ("Change Status" + Update
     * Status). The laboratory workflow sets 'queued' on creation and
     * 'completed' when a result is saved; this endpoint lets staff correct the
     * lifecycle in between (or cancel a request).
     */
    public function updateStatus(Request $request, $id)
    {
        // Same gate as storeResult - only laboratory staff (or admins) may
        // move a lab request through its lifecycle.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'laboratory_personnel', 'laboratory'], true)) {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:queued,processing,completed,cancelled'],
        ]);

        $labRequest = LabRequest::with(['appointmentService.service'])->find($id);

        if (! $labRequest) {
            return response()->json(['ok' => false, 'message' => 'Lab request not found.'], 404);
        }

        $labRequest->status = $data['status'];
        $labRequest->save();

        return response()->json([
            'ok' => true,
            'message' => 'Status updated successfully.',
            'lab_request' => $labRequest,
        ]);
    }

    
    public static function ensureDirectLabRequests(Appointment $appointment, bool $withQueue = true): void
    {
        if (! $appointment) {
            return;
        }

        $appointment->loadMissing(['services']);

        // A laboratory service is enqueued directly when the laboratory owns it: a
        // DIRECT lab (requires_consultation = false), or any lab on a visit that
        // carries no consultation at all - a lab-only walk-in, where the flag only
        // records that the test normally wants a consultation and the front desk
        // checked the patient's outside referral papers instead. Nobody else
        // enqueues that second case, so the laboratory would never see the patient.
        $hasConsultation = collect($appointment->services ?? [])
            ->contains(function ($service) {
                return strtolower(trim((string) $service->service_category)) === 'consultation';
            });

        $directLabServices = collect($appointment->services ?? [])
            ->filter(function ($service) use ($hasConsultation) {
                return strtolower(trim((string) $service->service_category)) === 'laboratory'
                    && ((bool) $service->requires_consultation === false || ! $hasConsultation);
            })
            ->values();

        if ($directLabServices->isEmpty()) {
            return;
        }

        $requestedBy = (int) ($appointment->created_by ?? 0) ?: null;
        $requestedAt = $appointment->appointment_datetime ?? now();

        foreach ($directLabServices as $service) {
            $pivotId = (int) ($service->pivot->id ?? 0);
            if ($pivotId <= 0) {
                continue;
            }

            LabRequest::firstOrCreate(
                ['appointment_service_id' => $pivotId],
                [
                    'requested_by' => $requestedBy,
                    'status' => 'queued',
                    'requested_at' => $requestedAt,
                    'remarks' => null,
                ]
            );
        }

        if (! $withQueue) {
            return;
        }

        // Ensure the patient has one laboratory queue entry (per appointment).
        $today = now()->toDateString();
        $queueExists = Queue::query()
            ->whereDate('queue_datetime', $today)
            ->where('queue_type', 'laboratory')
            ->where('appointment_id', (int) $appointment->appointment_id)
            ->whereIn('status', array_merge(Queue::activeStatuses(), [Queue::STATUS_UNQUEUED]))
            ->exists();

        if (! $queueExists) {
            $max = Queue::whereDate('queue_datetime', $today)->max('queue_number');
            $queueNumber = ((int) $max) + 1;

            $queue = Queue::create([
                'appointment_id' => (int) $appointment->appointment_id,
                'queue_type' => 'laboratory',
                'queue_number' => $queueNumber,
                'queue_datetime' => now(),
                'status' => 'waiting',
                'priority_level' => Queue::sanitizePriorityLevel($appointment->priority_level) ?? 5,
            ]);

            $doctorId = $appointment->doctor_id ? (int) $appointment->doctor_id : null;
            QueueUpdated::dispatch($doctorId, $queue->load(['appointment.patient', 'appointment.services'])->toArray());
        }
    }
}
