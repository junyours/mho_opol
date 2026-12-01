<?php

namespace App\Http\LabControllers;

use App\Events\QueueUpdated;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\Queue;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Vital;
// use Illuminate\Support\Facades\Auth;



class LabController extends Controller
{
    /*
    |--------------------------------------------------------------------
    | SECTION ROUTER
    |--------------------------------------------------------------------
    */
    public function sectionData(string $section, Request $request): array
    {
        switch ($section) {
            case 'laboratory-records':
                return $this->categoryRecordsGrouped('Laboratory');
            case 'ultrasound-records':
                return ['records' => $this->categoryRecords('Ultrasound')];
            case 'xray-records':
                return ['records' => $this->categoryRecords('X-Ray')];
            case 'results':
                return $this->resultsList();
            case 'records':
                return $this->patientRecords($request);
            case 'records-view':
                return $this->recordView($request);
            case 'view-details':
                return $this->viewDetails($request);
            case 'xray-result':
            case 'ultrasound-result':
            case 'laboratory-result':
                return $this->examResultData($request);
            case 'vital-signs':
                return $this->vitalSigns($request);
            case 'overview':
            default:
                return $this->overview();
        }
    }

    public function storeResult(Request $request, $id)
    {
        // Only laboratory personnel (or admins) may save lab results.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'laboratory_personnel', 'laboratory'], true)) {
            abort(403);
        }

        $labRequest = LabRequest::with(['appointmentService.appointment.patient'])->find($id);

        if (!$labRequest) {
            return response()->json(['ok' => false, 'message' => 'Lab request not found.'], 404);
        }

        // ✅ FIX (restored): Decode the incoming payload so we can merge it
        // with existing data instead of blindly overwriting it.
        $incomingRaw = $request->input('result_data');
        $incoming = is_string($incomingRaw) ? json_decode($incomingRaw, true) : $incomingRaw;
        if (!is_array($incoming)) {
            $incoming = [];
        }

        $labResult = LabResult::firstOrNew(['lab_request_id' => $id]);

        // ✅ FIX (restored): Load the EXISTING result data (if any) to
        // preserve supplies and images when the incoming payload doesn't
        // include them.
        $existing = null;
        if ($labResult->exists && !empty($labResult->result)) {
            $existing = json_decode($labResult->result, true);
            if (!is_array($existing)) {
                $existing = null;
            }
        }

        // ✅ FIX (restored): Guarantee every key exists as the correct type.
        // This makes the frontend's Array.isArray(savedSupplies) check pass
        // even when the result was originally saved without any supplies.
        if (!array_key_exists('supplies', $incoming) || !is_array($incoming['supplies'])) {
            if (is_array($existing) && array_key_exists('supplies', $existing) && is_array($existing['supplies'])) {
                $incoming['supplies'] = $existing['supplies'];
            } else {
                $incoming['supplies'] = [];
            }
        }

        if (!array_key_exists('images', $incoming) || !is_array($incoming['images'])) {
            $incoming['images'] = (is_array($existing) && isset($existing['images']) && is_array($existing['images']))
                ? $existing['images']
                : [];
        }

        if (!array_key_exists('fields', $incoming) || !is_array($incoming['fields'])) {
            $incoming['fields'] = (is_array($existing) && isset($existing['fields']) && is_array($existing['fields']))
                ? $existing['fields']
                : [];
        }

        $labResult->lab_request_id = $id;
        $labResult->result         = json_encode($incoming);
        $labResult->findings       = $request->input('findings');
        $labResult->performed_by   = auth()->id() ?? null;
        $labResult->status         = 'released';
        $labResult->completed_at   = now();
        $labResult->released_at    = now();
        $labResult->save();

        $labRequest->status = 'completed';
        $labRequest->save();

        // The laboratory work for this service is finished. A laboratory service is
        // closed here when nobody else owns it: a DIRECT lab
        // (requires_consultation = false), or any lab on a visit that carries no
        // consultation at all - a lab-only walk-in, where the flag only records that
        // the test normally wants a consultation and the front desk checked the
        // patient's outside referral papers instead. Without this the service would
        // sit at awaiting_lab with no doctor attached to finalize it. Laboratory
        // services that hang off a consultation stay awaiting_lab - the doctor
        // finalizes them from the consultation screen after reviewing the result.
        $appointmentService = $labRequest->appointmentService;
        $appointment = $appointmentService ? $appointmentService->appointment : null;

        $hasConsultation = $appointment
            ? $appointment->services->contains(
                fn ($service) => strtolower(trim((string) $service->service_category)) === 'consultation'
            )
            : false;

        $labOwnsService = $appointmentService
            && $appointmentService->service
            && strtolower(trim((string) $appointmentService->service->service_category)) === 'laboratory'
            && ((bool) $appointmentService->service->requires_consultation === false || ! $hasConsultation);

        if ($labOwnsService
            && ! in_array((string) $appointmentService->status, ['completed', 'cancelled'], true)) {
            $appointmentService->status = 'completed';
            $appointmentService->completed_by = (int) ($labResult->performed_by ?? auth()->id());
            $appointmentService->completed_at = now();
            $appointmentService->save();
        }

        // Notify the requesting doctor that the lab result is now available.
        if ($appointment && $appointment->doctor_id) {
            $patient = $appointment->patient;
            $patientName = $this->fullName($patient);
            $patientLabel = $patient
                ? ($patientName !== 'Unknown' ? $patientName : ('Patient #' . $patient->user_id))
                : 'the patient';
            \App\Models\Notification::notifyUsers(
                [(int) $appointment->doctor_id],
                'Lab result for ' . $patientLabel . ' is available.',
                'lab',
                'Lab Result Available',
                $labRequest->lab_request_id,
                'lab_requests'
            );
        }

        if ($appointment) {
            $appointment->recalculateStatus();

            // When every service is done the appointment moves to awaiting_payment -
            // mirror that on its consultation queue so the front desk sees it.
            if ((string) $appointment->status === 'awaiting_payment') {
                $consultQueue = Queue::query()
                    ->where('appointment_id', (int) $appointment->appointment_id)
                    ->where('queue_type', 'consultation')
                    ->latest('queue_id')
                    ->first();
                if ($consultQueue && (string) $consultQueue->status !== 'awaiting_payment') {
                    $consultQueue->update(['status' => 'awaiting_payment']);
                    QueueUpdated::dispatch(
                        $appointment->doctor_id ? (int) $appointment->doctor_id : null,
                        $consultQueue->load(['appointment.patient', 'appointment.services'])->toArray()
                    );
                }
            }

            // ══════ RESOLVED: kept the pulled (Updated upstream) call -
            // advanceLabQueue() below is declared `public static`, so it's
            // called via self:: to match. ══════
            self::advanceLabQueue($appointment);

            // Keep realtime queue counters in sync after lab queue changes.
            $labQueue = Queue::query()
                ->whereDate('queue_datetime', now()->toDateString())
                ->where('queue_type', 'laboratory')
                ->where('appointment_id', (int) $appointment->appointment_id)
                ->latest('queue_id')
                ->first();
            QueueUpdated::dispatch(
                $appointment->doctor_id ? (int) $appointment->doctor_id : null,
                $labQueue ? $labQueue->load(['appointment.patient', 'appointment.services'])->toArray() : null
            );
        }

        // ✅ FIX (restored): Return the merged supplies so the frontend can
        // sync its state (savedSupplies) right after saving.
        return response()->json([
            'ok' => true,
            'status' => $labResult->status,
            'supplies' => $incoming['supplies'],
        ]);
    }

    /**
     * Finish the appointment's laboratory queue once every laboratory service is
     * done, then automatically call the next waiting laboratory patient when no
     * one is being served. queues.status only tracks the patient's position -
     * the appointment status is derived from appointment_services instead.
     */
    public static function advanceLabQueue(?Appointment $appointment): void
    {
        if (! $appointment) {
            return;
        }

        $today = now()->toDateString();

        $queues = Queue::query()
            ->whereDate('queue_datetime', $today)
            ->where('queue_type', 'laboratory')
            ->where('appointment_id', (int) $appointment->appointment_id)
            ->whereIn('status', Queue::activeStatuses())
            ->get();

        if ($queues->isEmpty()) {
            return;
        }

        // An appointment may hold several laboratory queues: one grouped queue
        // for direct laboratory services (appointment_service_id null) plus one
        // queue per doctor-requested lab (appointment_service_id set). Mark each
        // queue done once the lab service(s) it represents are finished.
        foreach ($queues as $queue) {
            $queueServiceId = (int) ($queue->appointment_service_id ?? 0);

            if ($queueServiceId > 0) {
                // Per-service queue: done when that exact service is finished, or
                // when the laboratory work behind it already has a result. A lab
                // that required a consultation keeps its appointment service at
                // awaiting_lab until the doctor finalizes it, so the service
                // status alone would leave the queue reading "serving" long after
                // the result was released.
                $isDone = AppointmentService::query()
                    ->whereKey($queueServiceId)
                    ->whereIn('status', ['completed', 'cancelled'])
                    ->exists();

                if (! $isDone) {
                    $isDone = LabRequest::query()
                        ->where('appointment_service_id', $queueServiceId)
                        ->where(function ($q) {
                            $q->where('status', 'completed')
                                ->orWhereHas('labResult', function ($r) {
                                    $r->whereIn('status', ['verified', 'released', 'archived']);
                                });
                        })
                        ->exists();
                }
            } else {
                // Grouped direct-lab queue: done when every direct laboratory
                // service of the appointment is finished.
                $isDone = ! AppointmentService::query()
                    ->where('appointment_id', (int) $appointment->appointment_id)
                    ->whereIn('status', ['pending', 'in_progress', 'awaiting_lab'])
                    ->whereHas('service', function ($q) {
                        $q->where('service_category', 'laboratory')
                            ->where('requires_consultation', false);
                    })
                    ->exists();
            }

            if ($isDone && (string) $queue->status !== 'done') {
                $queue->update(['status' => 'done']);
            }
        }

        // Automatically call the next waiting laboratory patient when nobody is served.
        $beingServed = Queue::query()
            ->whereDate('queue_datetime', $today)
            ->where('queue_type', 'laboratory')
            ->where('status', 'serving')
            ->exists();

        if (! $beingServed) {
            $next = Queue::query()
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'laboratory')
                ->where('status', 'waiting')
                ->orderByRaw('CASE COALESCE(priority_level, 5) WHEN 1 THEN 1 WHEN 2 THEN 2 ELSE 5 END ASC')
                ->orderBy('queue_number')
                ->orderBy('queue_id')
                ->first();

            if ($next) {
                $next->update(['status' => 'serving']);
            }
        }
    }

    public function releaseResult(Request $request, $id)
    {
        // Only laboratory personnel (or admins) may release results.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'laboratory_personnel', 'laboratory'], true)) {
            abort(403);
        }

        $labResult = LabResult::where('lab_request_id', $id)->first();

        if (!$labResult) {
            return response()->json(['ok' => false, 'message' => 'No result found to release.'], 404);
        }

        $labResult->status      = 'released';
        $labResult->released_at = now();
        $labResult->save();

        return response()->json(['ok' => true, 'status' => $labResult->status]);
    }

    /*
    |--------------------------------------------------------------------
    | PRINT - renders print.lab_result_print (web route /print/lab-results/{id})
    |--------------------------------------------------------------------
    */
    public function printResult(Request $request, $id)
    {
        // Only authorized staff may view laboratory result printouts.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor', 'laboratory_personnel', 'laboratory'], true)) {
            abort(403);
        }

        $labRequest = LabRequest::with([
            'appointmentService.appointment.patient',
            'appointmentService.appointment.doctor',
            'appointmentService.service',
            'labResult.performedBy',
        ])->find($id);

        if (! $labRequest) {
            abort(404);
        }

        $appointment = optional($labRequest->appointmentService)->appointment;
        $patient     = optional($appointment)->patient;
        $doctor      = optional($appointment)->doctor;
        $service     = optional($labRequest->appointmentService)->service;
        $labResult   = $labRequest->labResult;

        $images     = [];
        $resultText = '';
        if ($labResult && $labResult->result) {
            $decoded = json_decode($labResult->result, true);
            if (is_array($decoded)) {
                if (! empty($decoded['images']) && is_array($decoded['images'])) {
                    $images = $decoded['images'];
                }
                $resultText = $this->formatResultForPrint($decoded);
            } else {
                $resultText = $labResult->result;
            }
        }

        $performedByName = null;
        if ($labResult && $labResult->performedBy) {
            // personalInformation is an accessor on User (not a relation), so it
            // can't be eager-loaded - resolve it lazily here.
            $performedByName = optional($labResult->performedBy->personalInformation)->full_name;
        }

        return view('print.lab_result_print', [
            'clinicName'      => 'OPOL MUNICIPAL HEALTH CENTER',
            'labResultId'     => $labRequest->lab_request_id,
            'patientName'     => $this->fullName($patient),
            'patientId'       => $patient->user_id ?? null,
            'patientAge' => ($patient && $patient->birthdate) ? $patient->birthdate->age : null,
            'patientGender'   => $patient->sex ?? null,
            'patientAddress'  => $patient->address ?? null,
            'patientBarangay' => $patient->barangay_name ?? null,
            'patientFromOpol' => (bool) ($patient->from_opol ?? false),
            'patientPhilhealthMember' => (bool) ($patient->philhealth_member ?? false),
            'serviceName'     => $service->service_name ?? null,
            'physician'       => $doctor ? ('Dr. '.$doctor->firstname.' '.$doctor->lastname) : null,
            'performedByName' => $performedByName,
            'signatureUrl'    => $labResult && $labResult->performedBy ? $labResult->performedBy->signature_url : null,
            'completedAt'     => $labResult ? $labResult->completed_at : null,
            'releasedAt'      => $labResult ? $labResult->released_at : null,
            'result'          => $resultText,
            'findings'        => $labResult ? $labResult->findings : null,
            'notes'           => $labResult ? $labResult->notes : null,
            'attachmentPath'  => $labResult ? $labResult->attachment_path : null,
            'staffRemarks'    => $labResult ? $labResult->staff_remarks : null,
            'images'          => $images,
        ]);
    }

    /*
    |--------------------------------------------------------------------
    | OVERVIEW
    |--------------------------------------------------------------------
    */
    private function overview(): array
{
    $totalRecords     = LabRequest::count();
    $completedStatuses = ['verified', 'released', 'archived'];
 
    $pendingResults = LabRequest::where(function ($query) use ($completedStatuses) {
        $query->whereDoesntHave('labResult')
              ->orWhereHas('labResult', function ($q) use ($completedStatuses) {
                  $q->whereNotIn('status', $completedStatuses);
              });
    })->count();
 
    $completedResults = LabRequest::whereHas('labResult', function ($q) use ($completedStatuses) {
        $q->whereIn('status', $completedStatuses);
    })->count();
 
    // Rolling last-7-days (today - 6 .. today), same as before. Each day
    // now also breaks total records down by department (service_dept),
    // so the chart can show Total Records / X-Ray / Ultrasound / Laboratory
    // for whichever day is selected.
    $weeklyRecords = collect(range(6, 0))->map(function ($i) use ($completedStatuses) {
        $date = now()->subDays($i)->toDateString();
 
        $dayRequests = LabRequest::whereDate('requested_at', $date)
            ->with('appointmentService.service')
            ->get();
 
        $total = $dayRequests->count();
 
        $completed = $dayRequests->filter(function ($req) use ($completedStatuses) {
            return $req->labResult && in_array($req->labResult->status, $completedStatuses, true);
        })->count();
        $pending = $total - $completed;
 
        $deptOf = function ($req) {
            return strtolower(trim((string) optional(optional($req->appointmentService)->service)->service_dept));
        };
 
        $laboratory = $dayRequests->filter(fn ($req) => $deptOf($req) === 'laboratory')->count();
        $xray       = $dayRequests->filter(fn ($req) => in_array($deptOf($req), ['x-ray', 'xray'], true))->count();
        $ultrasound = $dayRequests->filter(fn ($req) => $deptOf($req) === 'ultrasound')->count();
 
        $departments = $dayRequests->pluck('appointmentService.service.service_dept')
            ->filter()
            ->unique()
            ->count();
 
        return [
            'label'       => now()->subDays($i)->format('D'),   // Mon, Tue, Wed...
            'date'        => $date,                              // 2026-09-14
            'count'       => $total,
            'pending'     => $pending,
            'completed'   => $completed,
            'departments' => $departments,
            'xray'        => $xray,        // ADDED
            'ultrasound'  => $ultrasound,  // ADDED
            'laboratory'  => $laboratory,  // ADDED
        ];
    })->values();
 
    $pendingList = LabRequest::with(['appointmentService.appointment.patient', 'appointmentService.service'])
        ->where(function ($query) use ($completedStatuses) {
            $query->whereDoesntHave('labResult')
                  ->orWhereHas('labResult', function ($q) use ($completedStatuses) {
                      $q->whereNotIn('status', $completedStatuses);
                  });
        })
        ->latest('requested_at')
        ->take(10)
        ->get()
        ->map(function ($req) {
            $patient = optional(optional($req->appointmentService)->appointment)->patient;
            $service = optional($req->appointmentService)->service;
 
            $dept = strtolower($service->service_dept ?? 'laboratory');
            $type = match (true) {
                str_contains($dept, 'x') => 'xray',
                str_contains($dept, 'ultra') => 'ultrasound',
                default => 'laboratory',
            };
 
            return [
                'patient_name' => $this->fullName($patient),
                'service_name' => $service->service_name ?? '-',
                'department'   => $service->service_dept ?? '-',
                'date'         => optional($req->requested_at)->format('M d, Y'),
                'encode_url'   => url('/dashboard/laboratory?role=laboratory&section=results&view=' . $req->lab_request_id . '&type=' . $type),
            ];
        })
        ->values();
 
    return [
        'total_records'        => $totalRecords,
        'pending_results'      => $pendingResults,
        'completed_results'    => $completedResults,
        'departments'          => 3, // static summary count (Lab, Ultrasound, X-Ray) - used by stat cards only
        'weekly_records'       => $weeklyRecords,
        'pending_results_list' => $pendingList,
    ];
}

    /*
    |--------------------------------------------------------------------
    | LABORATORY RECORDS  (section=laboratory-records)
    |--------------------------------------------------------------------
    */
    private function categoryRecordsGrouped(string $category): array
    {
        $rows = LabRequest::with(['appointmentService.appointment.patient', 'appointmentService.service', 'labResult'])
            ->whereHas('appointmentService.service', function ($q) use ($category) {
                $q->where('service_dept', $category); // CHANGED: service_category -> service_dept
            })
            ->latest('requested_at')
            ->get()
            ->groupBy(function ($req) {
                return optional(optional($req->appointmentService)->appointment)->patient_id;
            })
            ->map(function ($group) {
                $first = $group->first();
                $patient = optional(optional($first->appointmentService)->appointment)->patient;

                $services = $group->map(function ($req) {
                    $service = optional($req->appointmentService)->service;
                    $isDone = $req->labResult && in_array($req->labResult->status, ['verified', 'released', 'archived']);
                    return [
                        'id'           => $req->lab_request_id,
                        'service_name' => $service->service_name ?? 'Unknown Service',
                        'status'       => $isDone ? 'completed' : 'awaiting_result',
                    ];
                })->values();

                $overallStatus = $services->contains(fn ($s) => $s['status'] === 'awaiting_result')
                    ? 'awaiting_result'
                    : 'completed';

                return [
                    'patient_id'      => $patient->user_id ?? null,
                    'last_name'       => $patient->lastname ?? '-',
                    'first_name'      => $patient->firstname ?? '-',
                    'middle_name'     => $patient->middlename ?? '',
                    'display_service' => $services->first()['service_name'] ?? 'N/A',
                    'service_count'   => $services->count(),
                    'overall_status'  => $overallStatus,
                    'services'        => $services,
                ];
            })
            ->values();

        return ['records' => $rows];
    }

    /*
    |--------------------------------------------------------------------
    | X-RAY & ULTRASOUND RECORDS  (section=xray-records / ultrasound-records)
    |--------------------------------------------------------------------
    */
    private function categoryRecords(string $category): array
    {
        $rows = LabRequest::with(['appointmentService.appointment.patient', 'appointmentService.service', 'labResult'])
            ->whereHas('appointmentService.service', function ($q) use ($category) {
                $q->where('service_dept', $category); // CHANGED: service_category -> service_dept
            })
            ->latest('requested_at')
            ->get()
            ->map(function ($req) {
                $patient = optional(optional($req->appointmentService)->appointment)->patient;
                $service = optional($req->appointmentService)->service;
                $isDone = $req->labResult && in_array($req->labResult->status, ['verified', 'released', 'archived']);

                return [
                    'id'           => $req->lab_request_id,
                    'patient_id'   => $patient->user_id ?? null,
                    'patient_name' => $this->fullName($patient),
                    'service_name' => $service->service_name ?? '-',
                    'exam_date'    => optional($req->requested_at)->format('M d, Y'),
                    'status'       => $isDone ? 'completed' : 'awaiting_result',
                ];
            })
            ->values();

        return $rows->toArray();
    }

    /*
    |--------------------------------------------------------------------
    | RESULTS LIST (section=results)
    |--------------------------------------------------------------------
    */
    private function resultsList(): array
    {
        $rows = LabRequest::with(['appointmentService.appointment.patient', 'appointmentService.service', 'labResult'])
            ->latest('requested_at')
            ->get()
            ->map(function ($req) {
                $patient = optional(optional($req->appointmentService)->appointment)->patient;
                $service = optional($req->appointmentService)->service;
                $isDone  = $req->labResult && in_array($req->labResult->status, ['verified', 'released', 'archived']);

                // CHANGED: gikan sa service_dept na (dili service_category)
                $dept = strtolower($service->service_dept ?? 'laboratory');
                $department = match ($dept) {
                    'x-ray' => 'xray',
                    'ultrasound' => 'ultrasound',
                    default => 'laboratory',
                };

                return [
                    'result_id'    => $req->lab_request_id,
                    'patient_id'   => $patient->user_id ?? null,
                    'last_name'    => $patient->lastname ?? '-',
                    'first_name'   => $patient->firstname ?? '-',
                    'middle_name'  => $patient->middlename ?? '',
                    'service_name' => $service->service_name ?? '-',
                    'department'   => $department,
                    'status'       => $isDone ? 'completed' : 'awaiting_result',
                ];
            })
            ->values();

        return [
            'lab_count'        => $rows->where('department', 'laboratory')->count(),
            'xray_count'       => $rows->where('department', 'xray')->count(),
            'ultrasound_count' => $rows->where('department', 'ultrasound')->count(),
            'total_count'      => $rows->count(),
            'results'          => $rows,
        ];
    }

    /*
    |--------------------------------------------------------------------
    | PATIENT RECORDS (section=records)
    |--------------------------------------------------------------------
    */
    private function patientRecords(Request $request): array
{
    $labRequests = LabRequest::with(['appointmentService.appointment.patient', 'appointmentService.service', 'labResult'])
        ->get()
        ->groupBy(function ($req) {
            // Usa ka row matag PATIENT (dili matag appointment).
            // Kung walay patient, ayaw i-merge - i-keep ang matag request.
            $patientId = optional(optional($req->appointmentService)->appointment)->patient_id;
            return $patientId ?: 'req_' . $req->lab_request_id;
        });

    $rows = $labRequests->map(function ($group) {
        // Completed lab requests ra sa patient
        $completedServices = $group->filter(function ($req) {
            return $req->labResult && in_array($req->labResult->status, ['verified', 'released', 'archived']);
        });

        if ($completedServices->isEmpty()) {
            return null;
        }

        // Pilia ang pinakabag-o nga completed request (by appointment date/time)
        $latest = $completedServices->sortByDesc(function ($req) {
            $appt = optional($req->appointmentService)->appointment;
            return optional($appt)->appointment_datetime?->timestamp ?? 0;
        })->first();

        $appointment = optional($latest->appointmentService)->appointment;
        $patient     = optional($appointment)->patient;

        $initials = '';
        if ($patient) {
            $initials = mb_substr($patient->firstname ?? '', 0, 1) . mb_substr($patient->lastname ?? '', 0, 1);
        }

        return [
            'patient_id'   => $patient->user_id ?? null,
            'full_name'    => $this->fullName($patient),
            'initials'     => strtoupper($initials) ?: '-',
            'dob'          => optional(optional($patient)->birthdate)->format('Y-m-d'),
            'gender'       => $patient->sex ?? null,
            'from_opol'    => (bool) optional($patient)->from_opol,
            'philhealth_member' => (bool) optional($patient)->philhealth_member,
            'age'          => ($patient && $patient->birthdate) ? now()->diffInYears($patient->birthdate) : null,
            'date'         => optional($appointment)->appointment_datetime?->format('M d, Y'),
            'time'         => optional($appointment)->appointment_datetime?->format('h:i A'),
            'date_raw'     => optional($appointment)->appointment_datetime?->format('Y-m-d'),
            'status'       => 'confirmed',
            'service_name' => optional(optional($latest->appointmentService)->service)->service_name ?? '-',
            'view_url'     => url('/dashboard/laboratory?role=laboratory&section=records&view=' . $latest->lab_request_id),
        ];
    })
    ->filter()
    ->values();

    return ['records' => $rows];
}

    /*
    |--------------------------------------------------------------------
    | RECORD VIEW - all completed services of the patient (section=records-view)
    |--------------------------------------------------------------------
    | Gi-click nga lab request -> makit-an ang pasyente -> ipakita ang TANAN
    | completed services niya (tanang appointments), dili lang ang usa ka appointment.
    */
    private function recordView(Request $request): array
    {
        $id = $request->query('view');
        $labRequest = LabRequest::with(['appointmentService.appointment.patient'])->find($id);

        if (!$labRequest) {
            return [];
        }

        $appointment = optional($labRequest->appointmentService)->appointment;
        $patient = optional($appointment)->patient;

        // Status nga giisip nga "done"
        $doneStatuses = ['verified', 'released', 'archived', 'completed', 'final'];

        $query = LabRequest::with([
                'appointmentService.service',
                'appointmentService.appointment',
                'labResult',
            ])
            ->orderByDesc('requested_at');

        if ($patient) {
            // Tanang lab requests sa SAMANG pasyente (gamit ang user_id sa patient)
            $query->whereHas('appointmentService.appointment.patient', function ($q) use ($patient) {
                $q->where('user_id', $patient->user_id);
            });
        } else {
            // Fallback: kung walay patient, usa ka appointment ra
            $query->whereHas('appointmentService', function ($q) use ($appointment) {
                $q->where('appointment_id', optional($appointment)->appointment_id);
            });
        }

        $allRequests = $query->get();

        $services = $allRequests->map(function ($req) use ($doneStatuses) {
            $service = optional($req->appointmentService)->service;
            $reqAppointment = optional($req->appointmentService)->appointment;
            $isDone = $req->labResult
                && in_array(strtolower((string) $req->labResult->status), $doneStatuses, true);

            $findings = [];
            $images = [];
            if ($req->labResult && $req->labResult->result) {
                $decoded = json_decode($req->labResult->result, true);
                if (is_array($decoded) && isset($decoded['fields'])) {
                    $findings = $decoded['fields'];
                }
                if (is_array($decoded) && isset($decoded['images'])) {
                    $images = $decoded['images'];
                }
            }

            return [
                'lab_request_id'   => $req->getKey(),
                'name'             => $service->service_name ?? 'Unknown Service',
                'status'           => $isDone ? 'completed' : 'awaiting_result',
                'findings'         => $findings,
                'images'           => $images,
                'encoded_by'       => optional($req->labResult)->performed_by,
                'date_time'        => optional($req->requested_at)->format('M d, Y h:i A'),
                'appointment_date' => optional(optional($reqAppointment)->appointment_datetime)->format('M d, Y'),
            ];
        })
        ->filter(fn ($s) => $s['status'] === 'completed')
        ->values();

        return [
            'patient_id' => $patient->user_id ?? null,
            'full_name'  => $this->fullName($patient),
            'age'        => ($patient && $patient->birthdate) ? $patient->birthdate->age : null,
            'gender'     => $patient->sex ?? null,
            'date'       => optional($appointment)->appointment_datetime?->format('M d, Y'),
            'time'       => optional($appointment)->appointment_datetime?->format('h:i A'),
            'services'   => $services,
        ];
    }


/*
|--------------------------------------------------------------------
| VITAL SIGNS - per-patient vitals (section=vital-signs)
|--------------------------------------------------------------------
*/
private function vitalSigns(Request $request): array
{
    $id = $request->query('view');
    $labRequest = LabRequest::with(['appointmentService.appointment.patient'])->find($id);
    if (!$labRequest) {
        return [];
    }
    $appointment = optional($labRequest->appointmentService)->appointment;
    $patient = optional($appointment)->patient;
    $vitalsList = Vital::where('patient_id', $patient->user_id ?? null)
        ->orderBy('recorded_at', 'desc')
        ->get();
    $latest = $vitalsList->first();
    return [
        'patient_id'     => $patient->user_id ?? null,
        'full_name'      => $this->fullName($patient),
        'age'            => ($patient && $patient->birthdate) ? $patient->birthdate->age : null,
        'gender'         => $patient->sex ?? null,
        'height_cm'      => $latest->height_cm ?? null,
        'weight_kg'      => $latest->weight_kg ?? null,
        'blood_pressure' => $latest->blood_pressure ?? null,
        'temperature'    => $latest->temperature ?? null,
        'pulse_rate'     => $latest->pulse_rate ?? null,
        'recorded_at'    => optional($latest)->recorded_at?->format('M d, Y h:i A'),
        // History excludes the latest record (already shown above as the
        // current vitals) - slice(1) skips index 0, which is $latest since
        // the list is already sorted newest-first.
        'history' => $vitalsList->slice(1)->map(function ($v) {
            return [
                'recorded_at'    => optional($v->recorded_at)->format('M d, Y h:i A'),
                'height_cm'      => $v->height_cm,
                'weight_kg'      => $v->weight_kg,
                'blood_pressure' => $v->blood_pressure,
                'temperature'    => $v->temperature,
                'pulse_rate'     => $v->pulse_rate,
            ];
        })->values(),
    ];
}

    /*
    |--------------------------------------------------------------------
    | VIEW DETAILS - single service detail (section=view-details)
    |--------------------------------------------------------------------
    */
    private function viewDetails(Request $request): array
{
    $id = $request->query('view');
    $index = (int) $request->query('service', -1);

    $labRequest = LabRequest::with(['appointmentService.appointment.patient'])->find($id);

    if (!$labRequest || $index < 0) {
        return [];
    }

    $appointment = optional($labRequest->appointmentService)->appointment;
    $patient = optional($appointment)->patient;

    $allRequests = LabRequest::with(['appointmentService.service', 'labResult'])
        ->whereHas('appointmentService', function ($q) use ($appointment) {
            $q->where('appointment_id', optional($appointment)->appointment_id);
        })
        ->get();

    $services = $allRequests->map(function ($req) {
        $service = optional($req->appointmentService)->service;
        $isDone = $req->labResult && in_array($req->labResult->status, ['verified', 'released', 'archived']);

        $findings = [];
        $images = [];
        if ($req->labResult && $req->labResult->result) {
            $decoded = json_decode($req->labResult->result, true);
            if (is_array($decoded) && isset($decoded['fields'])) {
                $findings = $decoded['fields'];
            }
            if (is_array($decoded) && isset($decoded['images'])) {
                $images = $decoded['images'];
            }
        }

        return [
            'name'       => $service->service_name ?? 'Unknown Service',
            'status'     => $isDone ? 'completed' : 'awaiting_result',
            'findings'   => $findings,
            'images'     => $images,
            'encoded_by' => optional($req->labResult)->performed_by,
            'date_time'  => optional($req->requested_at)->format('M d, Y h:i A'),
            'category'   => $this->categoryFor($service->service_name ?? ''),
        ];
    })
    ->filter(fn ($s) => $s['status'] === 'completed')
    ->values();

    $service = $services->get($index);

    if (!$service) {
        return [];
    }

    $service['full_name']   = $this->fullName($patient);
    $service['patient_id']  = $patient->user_id ?? null;
    $service['gender']      = $patient->sex ?? null;
    $service['age'] = ($patient && $patient->birthdate) ? $patient->birthdate->age : null;

    $performedBy = $service['encoded_by'] ?? null;
    $radiologist = null;
    if ($performedBy) {
        $user = User::find($performedBy);
        $radiologist = $user ? ($user->personalInformation->full_name ?? null) : null;
    }
    $service['radiologist'] = $radiologist;

    return $service;
}

    /*
    |--------------------------------------------------------------------
    | EXAM RESULT DATA
    |--------------------------------------------------------------------
    */
    private function examResultData(Request $request): array
{
    $id = $request->query('view');
    $labRequest = LabRequest::with([
        'appointmentService.appointment.patient',
        'appointmentService.appointment.doctor',
        'appointmentService.service', // ADDED - needed to get service_name
        'labResult',
    ])->find($id);

    if (!$labRequest) {
        return [];
    }

    $appointment = optional($labRequest->appointmentService)->appointment;
    $patient     = optional($appointment)->patient;
    $doctor      = optional($appointment)->doctor;
    $service     = optional($labRequest->appointmentService)->service; // ADDED
    $labResult   = $labRequest->labResult;

    // ✅ FIX (restored): Always return result_data as a JSON string that is
    // guaranteed to contain `supplies`, `images`, and `fields` as arrays.
    // Without this the frontend's Array.isArray(saved.supplies) check fails
    // and it keeps thinking there are no saved supplies on edit/reload.
    $resultData = null;
    if ($labResult && !empty($labResult->result)) {
        $decoded = is_string($labResult->result)
            ? json_decode($labResult->result, true)
            : $labResult->result;

        if (is_array($decoded)) {
            if (!array_key_exists('supplies', $decoded) || !is_array($decoded['supplies'])) {
                $decoded['supplies'] = [];
            }
            if (!array_key_exists('images', $decoded) || !is_array($decoded['images'])) {
                $decoded['images'] = [];
            }
            if (!array_key_exists('fields', $decoded) || !is_array($decoded['fields'])) {
                $decoded['fields'] = [];
            }
            $resultData = json_encode($decoded);
        } else {
            $resultData = $labResult->result;
        }
    }

    return [
        'patient_id'    => $patient->user_id ?? null,
        'full_name'     => $this->fullName($patient),
        'dob'           => optional(optional($patient)->birthdate)->format('Y-m-d'),
        'age'           => ($patient && $patient->birthdate) ? $patient->birthdate->age : null,
        'gender'        => $patient->sex ?? null,
        'exam_date'     => optional($appointment)->appointment_datetime?->format('M d, Y'),
        'address'       => $patient->address ?? null,
        'barangay_name' => $patient->barangay_name ?? null,
        'physician'     => $doctor ? ('Dr. ' . $doctor->firstname . ' ' . $doctor->lastname) : null,
        'result_data'   => $resultData,
        'findings'      => $labResult->findings ?? null,
        'status'        => $labResult->status ?? null,
        'service_id'    => $service->service_id ?? null,
        'service_name'  => $service->service_name ?? null, // ADDED - this is what tells us CBC vs Fecalysis
    ];
}


/**
 * Helper: Detect if this is a new result or edit of existing
 */
private function hasSupplyChanges(int $labRequestId, array $newSupplies): bool
{
    // Check if this result already exists
    $labResult = LabResult::where('lab_request_id', $labRequestId)->first();

    if (!$labResult) {
        // New result - all supplies should be recorded
        return true;
    }

    // Decode the old result data
    $oldData = json_decode($labResult->result, true);

    // If no supplies were previously recorded, treat as changed
    if (!$oldData || !isset($oldData['supplies'])) {
        return true;
    }

    $oldSupplies = $oldData['supplies'];

    // Compare the JSON representations (order-independent comparison)
    // If they're identical, supplies haven't changed
    $normalize = function ($value) use (&$normalize) {
        if (!is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = $normalize($item);
        }

        if (array_keys($value) === range(0, count($value) - 1)) {
            usort($value, function ($left, $right) {
                return strcmp(json_encode($left), json_encode($right));
            });
        } else {
            ksort($value);
        }

        return $value;
    };

    return json_encode($normalize($oldSupplies))
        !== json_encode($normalize($newSupplies));
}

private function getSupplyDeltas(int $labRequestId, array $currentSupplies): array
{
    $labResult = LabResult::where('lab_request_id', $labRequestId)->first();

    if (!$labResult) {
        // New result - all supplies are "added"
        return [
            'added' => $currentSupplies,
            'modified' => []
        ];
    }

    $oldData = json_decode($labResult->result, true);
    if (!$oldData || !isset($oldData['supplies'])) {
        // No previous supplies - all current are "added"
        return [
            'added' => $currentSupplies,
            'modified' => []
        ];
    }

    $oldSupplies = $oldData['supplies'];
    $added = [];
    $modified = [];

    foreach ($currentSupplies as $current) {
        // Find the original version of this supply
        $origItem = collect($oldSupplies)->firstWhere('inventory_id', $current['inventory_id']);

        if (!$origItem) {
            // This supply wasn't in the original - it's new
            $added[] = $current;
        } elseif (($origItem['quantity'] ?? 0) != ($current['quantity'] ?? 0)) {
            // Quantity changed - it's modified
            $modified[] = $current;
        }
        // If quantity is the same, don't include it (no change)
    }

    return [
        'added' => $added,
        'modified' => $modified
    ];
}

    /*
    |--------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------
    */
    private function fullName($patient): string
    {
        if (!$patient) {
            return 'Unknown';
        }
        return trim(implode(' ', array_filter([
            $patient->firstname ?? null,
            $patient->middlename ?? null,
            $patient->lastname ?? null,
        ])));
    }

    /*
    |--------------------------------------------------------------------
    | PRINT HELPER - turns a saved result_data JSON object into plain
    | lines ("Field: value") so the print template's RESULT section reads
    | like a real report instead of raw JSON.
    |--------------------------------------------------------------------
    */
    private function formatResultForPrint(array $decoded): string
    {
        if (! empty($decoded['fields']) && is_array($decoded['fields'])) {
            $lines = [];
            foreach ($decoded['fields'] as $key => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $lines[] = ucwords((string) $key).': '.$value;
            }
            if ($lines) {
                return implode("\n", $lines);
            }
        }

        if (! empty($decoded['exam_type'])) {
            return 'Examination: '.ucfirst((string) $decoded['exam_type']);
        }

        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /*
    |--------------------------------------------------------------------
    | CATEGORY CLASSIFIER - mirrors categoryFor() in lab_record_view.blade.php
    |--------------------------------------------------------------------
    */
    private function categoryFor(string $name): string
    {
        $s = strtolower($name);

        $ultrasoundTerms = ['ultrasound', 'utz', 'abdomen', 'transvaginal', 'doppler', 'thyroid', 'breast', 'renal', 'pelvic'];
        foreach ($ultrasoundTerms as $term) {
            if (str_contains($s, $term)) {
                return 'ultrasound';
            }
        }

        $laboratoryTerms = ['lab', 'urinalysis', 'fecalysis', 'cbc', 'blood', 'urine', 'stool', 'glucose', 'lipid', 'chemistry', 'hematology', 'cholesterol', 'sugar'];
        foreach ($laboratoryTerms as $term) {
            if (str_contains($s, $term)) {
                return 'laboratory';
            }
        }

        return 'xray';
    }
}