<?php

namespace App\Http\Controllers;

use App\Http\LabControllers\LabController;
use App\Http\LabControllers\LabRequestController;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\LabRequest;
use App\Models\LogEntry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentServiceController extends Controller
{
    /**
     *
     * @var list<string>
     */
    private const EDITABLE_APPOINTMENT_STATUSES = ['confirmed', 'awaiting_payment'];

    /**
     *
     * @var list<string>
     */
    private const SCHEDULED_ONLY_DEPARTMENTS = [
        'obsterician - gynecologist',
        'obstetrician - gynecologist',
        'general surgeon',
    ];

    
    public function updateStatus(Request $request, AppointmentService $appointmentService)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,awaiting_lab,completed,cancelled'],
        ]);

        $status = $data['status'];

        // Direct laboratory services (those that do not require consultation)
        // are processed by the laboratory workflow - the lab request / result
        // release flow owns their status, never this override endpoint.
        $appointmentService->loadMissing('service');
        if ($appointmentService->service
            && strtolower((string) $appointmentService->service->service_category) === 'laboratory'
            && $appointmentService->service->requires_consultation !== true) {
            abort(422, 'This service\'s status is managed by the laboratory workflow.');
        }

        // Laboratory services may now be completed by the doctor through the
        // consultation flow (marking a lab "not needed", or finalizing it after
        // the result is released) - the front end gates those actions.

        if ($status === 'completed') {
            $appointmentService->completed_by = (int) $currentUser->user_id;
            $appointmentService->completed_at = now();
        } elseif ((string) $appointmentService->status === 'completed' && $status !== 'completed') {
           
            $appointmentService->completed_by = null;
            $appointmentService->completed_at = null;
        }

        $appointmentService->status = $status;
        $appointmentService->save();

        // The appointment status is derived from its services - recalculate it
        // after every service-level action.
        $appointmentService->loadMissing('appointment');
        if ($appointmentService->appointment) {
            $appointmentService->appointment->recalculateStatus();

            // A laboratory service can be finished (or dropped as "not needed")
            // from here, so its laboratory queue is advanced too - otherwise the
            // entry keeps reading "serving" after the work behind it is over.
            LabController::advanceLabQueue($appointmentService->appointment);
        }

        $appointmentService->load(['service', 'appointment.patient', 'completedBy']);

        return response()->json($appointmentService);
    }

   
    public function store(Request $request, Appointment $appointment)
    {
        $currentUser = $request->user();
        if (! $currentUser || ! in_array($currentUser->role, ['admin', 'doctor'], true)) {
            abort(403);
        }

        if (! $this->isEditable($appointment)) {
            return response()->json([
                'message' => 'Services can only be added before the visit is closed.',
                'code' => 'APPOINTMENT_LOCKED',
                'appointment_status' => (string) $appointment->status,
            ], 422);
        }

        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,service_id'],
        ]);

        $service = Service::query()->findOrFail((int) $data['service_id']);

        if ($service->is_active !== true) {
            return response()->json([
                'message' => 'Selected service is inactive.',
                'code' => 'SERVICE_INACTIVE',
            ], 422);
        }

        $appointment->loadMissing('services');

        $serviceId = (int) $service->service_id;
        $alreadyAttached = $appointment->services
            ->contains(fn ($attached) => (int) $attached->service_id === $serviceId);

        if ($alreadyAttached) {
            return response()->json([
                'message' => 'This service is already part of the appointment.',
                'code' => 'SERVICE_ALREADY_ADDED',
            ], 422);
        }

        $category = $this->categoryOf($service);
        $requiresConsultation = $category === 'laboratory' && $service->requires_consultation === true;

        // A service the doctor has to work through needs an attending doctor on
        // the appointment - same requirement the booking flow enforces.
        if (($category === 'consultation' || $requiresConsultation) && ! (int) $appointment->doctor_id) {
            return response()->json([
                'message' => 'A doctor is required for the selected service.',
                'code' => 'DOCTOR_REQUIRED',
            ], 422);
        }

        // A laboratory service flagged requires_consultation is only meaningful
        // when the appointment already carries the consultation it hangs off.
        if ($requiresConsultation) {
            $hasConsultation = $appointment->services
                ->contains(fn ($attached) => $this->categoryOf($attached) === 'consultation');

            if (! $hasConsultation) {
                return response()->json([
                    'message' => 'This service requires a consultation.',
                    'code' => 'LAB_REQUIRES_CONSULTATION',
                ], 422);
            }
        }

        if ($category === 'consultation') {
            $newDept = $this->deptOf($service);

            $existingDepts = $appointment->services
                ->filter(fn ($attached) => $this->categoryOf($attached) === 'consultation')
                ->map(fn ($attached) => $this->deptOf($attached))
                ->filter(fn ($dept) => $dept !== '');

            // One consultation department per appointment, as in booking.
            if ($newDept !== '' && $existingDepts->isNotEmpty() && ! $existingDepts->contains($newDept)) {
                return response()->json([
                    'message' => 'All consultation services must be from the same department.',
                    'code' => 'SERVICE_GROUP_MISMATCH',
                ], 422);
            }

            if (strtolower(trim((string) $appointment->appointment_type)) === 'walk_in'
                && in_array($newDept, self::SCHEDULED_ONLY_DEPARTMENTS, true)) {
                return response()->json([
                    'message' => 'Selected service is only available for scheduled appointments.',
                    'code' => 'SERVICE_SCHEDULED_ONLY',
                ], 422);
            }

            // The attending doctor must actually cover the added service.
            $doctor = User::query()->find((int) $appointment->doctor_id);
            $doctorSpec = $doctor ? strtolower(trim((string) ($doctor->designation ?? ''))) : '';
            if ($doctorSpec !== '' && $newDept !== ''
                && ! str_contains($doctorSpec, $newDept) && ! str_contains($newDept, $doctorSpec)) {
                return response()->json([
                    'message' => 'The attending doctor does not match the chosen service.',
                    'code' => 'DESIGNATION_MISMATCH',
                ], 422);
            }
        }

        $appointmentService = DB::transaction(function () use ($appointment, $service, $serviceId, $category) {
            $appointmentService = AppointmentService::create([
                'appointment_id' => (int) $appointment->appointment_id,
                'service_id' => $serviceId,
                'status' => 'pending',
            ]);

            // Direct laboratory services are enqueued by the laboratory workflow
            // the moment they exist on the appointment, exactly as if they had
            // been booked that way.
            if ($category === 'laboratory' && $service->requires_consultation !== true) {
                LabRequestController::ensureDirectLabRequests($appointment->refresh(), true);
            }

            // The appointment status is derived from its services: a new pending
            // service re-opens an awaiting_payment visit until it is delivered.
            $appointment->refresh()->recalculateStatus();

            return $appointmentService;
        });

        LogEntry::write(
            (int) $currentUser->user_id,
            'appointment_service_added',
            'appointments',
            (int) $appointment->appointment_id,
            [
                'appointment_service_id' => (int) $appointmentService->id,
                'service_id' => $serviceId,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Service added to the appointment.',
            'appointment_service' => $appointmentService->load('service'),
            'appointment' => $this->appointmentWithServices($appointment),
        ], 201);
    }

    
    public function destroy(Request $request, Appointment $appointment, AppointmentService $appointmentService)
    {
        $currentUser = $request->user();
        if (! $currentUser || ! in_array($currentUser->role, ['admin', 'doctor'], true)) {
            abort(403);
        }

        if ((int) $appointmentService->appointment_id !== (int) $appointment->appointment_id) {
            abort(404);
        }

        if (! $this->isEditable($appointment)) {
            return response()->json([
                'message' => 'Services can only be removed before the visit is closed.',
                'code' => 'APPOINTMENT_LOCKED',
                'appointment_status' => (string) $appointment->status,
            ], 422);
        }

        if ((string) $appointmentService->status !== 'pending') {
            return response()->json([
                'message' => 'Only a service that has not been started can be removed.',
                'code' => 'SERVICE_NOT_REMOVABLE',
                'service_status' => (string) $appointmentService->status,
            ], 422);
        }

        if (LabRequest::query()->where('appointment_service_id', (int) $appointmentService->id)->exists()) {
            return response()->json([
                'message' => 'This service already has a laboratory request and can no longer be removed.',
                'code' => 'SERVICE_HAS_LAB_REQUEST',
            ], 422);
        }

        $remaining = AppointmentService::query()
            ->where('appointment_id', (int) $appointment->appointment_id)
            ->count();

        if ($remaining <= 1) {
            return response()->json([
                'message' => 'The appointment must keep at least one service.',
                'code' => 'LAST_SERVICE',
            ], 422);
        }

        $serviceId = (int) $appointmentService->service_id;
        $appointmentServiceId = (int) $appointmentService->id;

        DB::transaction(function () use ($appointment, $appointmentService) {
            $appointmentService->delete();
            $appointment->refresh()->recalculateStatus();
        });

        LogEntry::write(
            (int) $currentUser->user_id,
            'appointment_service_removed',
            'appointments',
            (int) $appointment->appointment_id,
            [
                'appointment_service_id' => $appointmentServiceId,
                'service_id' => $serviceId,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Service removed from the appointment.',
            'appointment' => $this->appointmentWithServices($appointment),
        ]);
    }

    private function isEditable(Appointment $appointment): bool
    {
        return in_array(
            strtolower(trim((string) $appointment->status)),
            self::EDITABLE_APPOINTMENT_STATUSES,
            true
        );
    }

    private function categoryOf(Service $service): string
    {
        return strtolower(trim((string) $service->service_category));
    }

    
    private function deptOf(Service $service): string
    {
        $dept = strtolower(trim((string) $service->service_dept));

        if ($dept === '') {
            $name = (string) ($service->service_name ?? '');
            $dept = strtolower(trim(explode(':', $name, 2)[0] ?? $name));
        }

        return $dept;
    }

    
    private function appointmentWithServices(Appointment $appointment): Appointment
    {
        $appointment->load('services');

        $pivotIds = $appointment->services->pluck('pivot.id')->filter();

        if ($pivotIds->isNotEmpty()) {
            $labRequests = LabRequest::with('labResult')
                ->whereIn('appointment_service_id', $pivotIds)
                ->get()
                ->keyBy('appointment_service_id');

            $appointment->services->each(function ($service) use ($labRequests) {
                $service->pivot->lab_request = $labRequests->get((int) $service->pivot->id);
            });
        }

        return $appointment;
    }
}
