<?php

namespace App\Http\Controllers;

use App\Models\LogEntry;
use App\Models\Transaction;
use App\Support\AttachesLabRequests;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    use AttachesLabRequests;

    public function index(Request $request)
    {
        $currentUser = $request->user();

        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $query = Transaction::with([
            'appointment.patient',
            'appointment.doctor',
            'appointment.services',
            'prescriptions.doctor',
            'prescriptions.items.medicine',
        ]);

        if ($currentUser && $currentUser->role === 'patient') {
            // A patient may narrow this to a single account they can access
            // (themselves or a dependent). Previously the parameter was ignored
            // for patients, so a dependent's record list also showed the
            // guardian's own visits.
            $patientIds = $currentUser->accessiblePatientIds();

            if ($request->filled('patient_id')) {
                $patientId = (int) $request->input('patient_id');
                if (! $currentUser->canAccessPatientId($patientId)) {
                    abort(403);
                }
                $patientIds = [$patientId];
            }

            $query->whereHas('appointment', function ($q) use ($patientIds) {
                $q->whereIn('patient_id', $patientIds);
            });
        } elseif ($request->filled('patient_id')) {
            $patientId = (int) $request->input('patient_id');
            $query->whereHas('appointment', function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            });

            LogEntry::write(
                $currentUser ? (int) $currentUser->user_id : null,
                'access_patient_visits',
                'patients',
                $patientId,
                [],
                120
            );
        }

        if ($request->filled('doctor_id')) {
            $doctorId = (int) $request->input('doctor_id');
            $query->whereHas('appointment', function ($q) use ($doctorId) {
                $q->where('doctor_id', $doctorId);
            });
        }

        $visits = $query->orderByDesc('visit_datetime')->orderByDesc('transaction_id')->paginate($perPage);

        $this->attachLabRequests(collect($visits->items()));

        return $visits;
    }


    public function show(Request $request, Transaction $visit)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            $visit->loadMissing('appointment');
            if (! $visit->appointment || ! $currentUser->canAccessPatientId((int) $visit->appointment->patient_id)) {
                abort(403);
            }
        }

        $visit->load([
            'appointment.patient',
            'appointment.doctor',
            'appointment.services',
            'prescriptions.doctor',
            'prescriptions.items.medicine',
        ]);

        $this->attachLabRequests(collect([$visit]));

        return $visit;
    }
}
