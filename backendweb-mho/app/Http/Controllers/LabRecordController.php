<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use Illuminate\Http\Request;

/**
 * Patient-facing laboratory records feed used by the mobile app's
 * Records → Lab Result sub-tabs (X-Ray / Ultrasound / Laboratory).
 *
 * The mobile screens expect a paginated payload keyed by `data`, with each
 * row carrying the requesting doctor, the service name and the decoded
 * result. Only finished results are exposed, and the query is always scoped
 * to the patients the caller can access (self + dependents).
 */
class LabRecordController extends Controller
{
    private const COMPLETED_STATUSES = ['verified', 'released', 'archived'];

    public function index(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        $perPage = (int) $request->query('per_page', 100);
        if ($perPage < 1) {
            $perPage = 100;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $type = strtolower(trim((string) $request->query('type', 'laboratory')));
        $department = match ($type) {
            'xray', 'x-ray' => 'x-ray',
            'ultrasound' => 'ultrasound',
            default => 'laboratory',
        };

        $patientIds = $currentUser->accessiblePatientIds();

        $paginator = LabRequest::with([
            'appointmentService.appointment.patient',
            'appointmentService.appointment.doctor',
            'appointmentService.service',
            'labResult.performedBy',
        ])
            ->whereHas('labResult', function ($q) {
                $q->whereIn('status', self::COMPLETED_STATUSES);
            })
            ->whereHas('appointmentService.service', function ($q) use ($department) {
                $q->whereRaw('LOWER(service_dept) = ?', [$department]);
            })
            ->whereHas('appointmentService.appointment', function ($q) use ($patientIds) {
                $q->whereIn('patient_id', $patientIds);
            })
            ->orderByDesc('requested_at')
            ->orderByDesc('lab_request_id')
            ->paginate($perPage);

        return $paginator->through(fn (LabRequest $labRequest) => $this->present($labRequest, $department));
    }

    /**
     * Shape one lab request into what the mobile sub-tabs render.
     */
    private function present(LabRequest $labRequest, string $department): array
    {
        $appointment = optional($labRequest->appointmentService)->appointment;
        $service = optional($labRequest->appointmentService)->service;
        $result = $labRequest->labResult;
        $doctor = $appointment ? $appointment->doctor : null;
        $patient = $appointment ? $appointment->patient : null;

        $decoded = [];
        if ($result && is_string($result->result) && trim($result->result) !== '') {
            $parsed = json_decode($result->result, true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        }

        $recordedAt = optional($result)->completed_at
            ?? optional($result)->released_at
            ?? $labRequest->requested_at;

        $record = [
            'id' => $labRequest->lab_request_id,
            'result_datetime' => optional($recordedAt)->toIso8601String(),
            'created_at' => optional($labRequest->created_at)->toIso8601String(),
            'doctor' => $doctor ? [
                'firstname' => $doctor->firstname,
                'lastname' => $doctor->lastname,
            ] : null,
            'service_name' => $service->service_name ?? null,
            'patient_id' => $patient->user_id ?? null,
            'patient_name' => $patient
                ? trim(implode(' ', array_filter([
                    $patient->firstname,
                    $patient->middlename,
                    $patient->lastname,
                ])))
                : null,
            'findings' => $result->findings ?? null,
            'notes' => $result->notes ?? $labRequest->remarks ?? null,
            'status' => $result->status ?? null,
            // Nothing from a still-open visit is printable, so the mobile
            // cards gate their "See result" action on this.
            'appointment_status' => optional($appointment)->status,
            // The printable result form restates the patient's demographics in
            // its header strip, alongside the releasing medical technologist.
            'patient_age' => optional(optional($patient)->birthdate)->age,
            'patient_sex' => $patient->sex ?? null,
            'patient_address' => $patient->address ?? null,
            'performed_by_name' => $this->fullName(optional($result)->performedBy),
            'performed_by_signature_url' => optional(optional($result)->performedBy)->signature_url,
        ];

        if (is_array($decoded['images'] ?? null)) {
            $record['images'] = array_values(array_filter($decoded['images'], 'is_string'));
        }

        if ($department === 'laboratory') {
            return $record + [
                'panel_name' => $service->service_name ?? 'Laboratory Panel',
                'items' => $this->itemsFromFields($decoded['fields'] ?? null),
            ];
        }

        if ($department === 'ultrasound') {
            return $record + [
                'exam_type' => $decoded['examination'] ?? $service->service_name ?? 'Ultrasound',
            ];
        }

        // `result.exam_type` is only a discriminator ('xray' / 'ultrasound'),
        // never a human label, so the service name is the meaningful value.
        return $record + [
            'body_part' => $decoded['body_part'] ?? $service->service_name ?? 'X-Ray',
        ];
    }

    /** Full display name of a related user, or null when there is none. */
    private function fullName($user): ?string
    {
        if (! $user) {
            return null;
        }

        $name = trim(implode(' ', array_filter([
            $user->firstname,
            $user->middlename,
            $user->lastname,
        ])));

        return $name !== '' ? $name : null;
    }

    /**
     * Lab results are stored as a JSON map of field => value, which the mobile
     * table renders as test / result / reference rows.
     */
    private function itemsFromFields($fields): array
    {
        if (! is_array($fields)) {
            return [];
        }

        $items = [];
        $index = 0;

        foreach ($fields as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $items[] = [
                'id' => $index++,
                'test_name' => (string) $name,
                'result' => is_scalar($value) ? (string) $value : json_encode($value),
                'unit' => '',
                'reference_range' => '-',
                'flag' => '',
            ];
        }

        return $items;
    }
}
