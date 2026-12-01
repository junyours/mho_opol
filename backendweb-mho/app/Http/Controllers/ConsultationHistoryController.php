<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\AttachesLabRequests;
use App\Support\PiiSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsultationHistoryController extends Controller
{
    use AttachesLabRequests;

    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 10);
        if ($perPage < 1) {
            $perPage = 10;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $currentUser = $request->user();
        $searchTerm = $request->query('search');

        $sortOrder = $request->query('sort', 'desc');
        if (!in_array($sortOrder, ['asc', 'desc'])) {
            $sortOrder = 'desc';
        }

   
        $doctorId = $request->query('doctor_id');

        // Optional visit-date range. A visit is dated by its visit_datetime and
        // falls back to the transaction's own timestamp when that was never set.
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        // Consultation history spans every patient's PHI, so callers without a
        // clinical/administrative role (e.g. patients) are limited to the
        // records they are allowed to see.
        $staffRoles = ['admin', 'doctor', 'receptionist', 'triage_staff', 'laboratory_personnel'];
        $patientScope = null;
        if (! $currentUser || ! in_array($currentUser->role, $staffRoles, true)) {
            $patientScope = $currentUser ? $currentUser->accessiblePatientIds() : [];
        }

        try {
            $latestTxnQuery = DB::table('transactions as t')
                ->select(DB::raw('MAX(t.transaction_id) as transaction_id'))
                ->join('appointments as a', 't.appointment_id', '=', 'a.appointment_id');

            // Apply doctor filter if provided
            if ($doctorId) {
                $latestTxnQuery->where('a.doctor_id', (int) $doctorId);
            }

            if ($patientScope !== null) {
                $latestTxnQuery->whereIn('a.patient_id', $patientScope);
            }

            // Apply search on the inner query. Patient names are encrypted, so
            // the LIKE comparison is replaced by resolving the matching patient
            // ids in PHP (blind index first, then a bounded substring scan).
            if ($searchTerm) {
                $matchIds = PiiSearch::userIdsMatching((string) $searchTerm);

                if ($matchIds === []) {
                    // No patient matches - force an empty result rather than
                    // silently dropping the filter.
                    $latestTxnQuery->whereRaw('1 = 0');
                } else {
                    $latestTxnQuery->whereIn('a.patient_id', $matchIds);
                }
            }

            $latestTxnIds = $latestTxnQuery
                ->groupBy('a.patient_id')
                ->pluck('transaction_id');
        } catch (\Exception $e) {
            $query = Transaction::query();
            if ($doctorId) {
                $query->whereHas('appointment', function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                });
            }
            if ($patientScope !== null) {
                $query->whereHas('appointment', function ($q) use ($patientScope) {
                    $q->whereIn('patient_id', $patientScope);
                });
            }
            $latestTxnIds = $query
                ->orderBy('visit_datetime', 'desc')
                ->orderBy('transaction_id', 'desc')
                ->limit(1000)
                ->pluck('transaction_id');
        }

        if ($latestTxnIds->isEmpty()) {
            return response()->json([
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ]);
        }

        // Build main query with these IDs
        $query = Transaction::with([
            'appointment.patient',
            'appointment.doctor',
            'appointment.services',
            'prescriptions.doctor',
            'prescriptions.items.medicine',
        ])
        ->whereIn('transaction_id', $latestTxnIds)
        ->orderBy('visit_datetime', $sortOrder)
        ->orderBy('transaction_id', $sortOrder === 'asc' ? 'asc' : 'desc');

        if ($dateFrom && $dateTo) {
            $query->whereRaw('DATE(COALESCE(visit_datetime, transaction_datetime)) BETWEEN ? AND ?', [$dateFrom, $dateTo]);
        } elseif ($dateFrom) {
            $query->whereRaw('DATE(COALESCE(visit_datetime, transaction_datetime)) >= ?', [$dateFrom]);
        } elseif ($dateTo) {
            $query->whereRaw('DATE(COALESCE(visit_datetime, transaction_datetime)) <= ?', [$dateTo]);
        }

        $paginator = $query->paginate($perPage);

        // Each row needs to know whether its consultation produced a lab result
        // so the action column can offer a "Lab result" printout.
        $this->attachLabRequests(collect($paginator->items()));

        return $paginator;
    }
}
