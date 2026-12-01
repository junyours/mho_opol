<?php

namespace App\Http\Controllers;

use App\Models\LogEntry;
use App\Models\Notification;
use App\Models\PatientVerification;
use App\Support\EncryptedFile;
use App\Support\PiiSearch;
use Illuminate\Http\Request;

class PatientVerificationController extends Controller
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

        $currentUser = $request->user();
        $isPatient = $currentUser && $currentUser->role === 'patient';

        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'date_desc');

        $query = PatientVerification::query()
            ->with(['patient', 'verifier'])
            ->when($isPatient, function ($q) use ($currentUser) {
                $q->where('patient_id', $currentUser->user_id);
            })
            ->when($request->query('status'), function ($q) use ($request) {
                $q->where('status', $request->query('status'));
            })
            ->when($request->query('type'), function ($q) use ($request) {
                $type = strtolower(trim((string) $request->query('type')));

                if ($type === 'none' || $type === 'regular') {
                    $q->whereNull('type');

                    return;
                }

                $q->where('type', $type);
            })
            ->when($request->query('patient_id'), function ($q) use ($request) {
                $q->where('patient_id', $request->query('patient_id'));
            });

        $applySort = function ($q) use ($sort) {
            return $sort === 'date_asc' ? $q->oldest('verification_id') : $q->latest('verification_id');
        };

        if ($search === '') {
            return $applySort($query)->paginate($perPage);
        }

        // Indexed fast path: the patient's name is encrypted at rest, so only a
        // complete value can be matched from its blind index. Email stays
        // plaintext and keeps its normal LIKE behaviour.
        $indexed = (clone $query)->where(function ($w) use ($search) {
            $w->where('verification_id', (int) $search)
                ->orWhereHas('patient', function ($p) use ($search) {
                    $p->where('email', 'like', '%'.$search.'%');
                    PiiSearch::orWhereIndexed($p, $search);
                });
        });

        $result = $applySort($indexed)->paginate($perPage);

        if ($result->total() > 0) {
            return $result;
        }

        // PHP fallback so partial names ("Rey" → "Reyes") still resolve.
        $patientIds = PiiSearch::userIdsMatching($search);

        if ($patientIds === []) {
            return $result;
        }

        return $applySort((clone $query)->whereIn('patient_id', $patientIds))->paginate($perPage);
    }

    public function store(Request $request)
    {
        $currentUser = $request->user();
        $isPatient = $currentUser && $currentUser->role === 'patient';

        $data = $request->validate([
            'patient_id' => [$isPatient ? 'sometimes' : 'required', 'exists:users,user_id'],
            'type' => ['required', 'in:none,senior,pwd,pregnant,hinterlands'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'document' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,doc,docx'],
            'document_path' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string'],
        ]);

        if (($data['type'] ?? '') === 'none') {
            $data['type'] = null;
        }

        if ($isPatient) {
            $data['patient_id'] = $currentUser->user_id;
            $data['status'] = 'pending';
            unset($data['document_path']);
        }

        if (! isset($data['status'])) {
            $data['status'] = 'pending';
        }

        $pendingExists = PatientVerification::query()
            ->where('patient_id', $data['patient_id'])
            ->where('status', 'pending')
            ->exists();

        if ($pendingExists) {
            return response()->json([
                'message' => 'A pending verification request already exists for this patient.',
            ], 422);
        }

        if ($isPatient && ! $request->hasFile('document')) {
            return response()->json([
                'message' => 'Verification document is required.',
            ], 422);
        }

        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('verifications/'.$data['patient_id'], 'public');
            $data['document_path'] = $path;
        }

        if (! $isPatient && in_array($data['status'], ['approved', 'rejected'], true)) {
            $data['verified_by'] = optional($request->user())->user_id;
            $data['verified_at'] = now();
        }

        $verification = PatientVerification::create($data);

        if ($isPatient) {
            $patientName = optional($verification->patient)->email ?? 'A patient';
            $verificationId = $verification->verification_id;
            Notification::notifyAdmins(
                '[New Verification] A patient submitted a verification request.',
                'system',
                'New Verification Request',
                $verificationId,
                'patient_verifications'
            );
            Notification::notifyReceptionists(
                'A patient submitted a ' . ($verification->type ?? '') . ' verification request.',
                'system',
                'New Verification Request',
                $verificationId,
                'patient_verifications'
            );
        }

        return response()->json($verification->load(['patient', 'verifier']), 201);
    }

    public function show(Request $request, PatientVerification $patientVerification)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient' && $patientVerification->patient_id !== $currentUser->user_id) {
            abort(403);
        }

        return $patientVerification->load(['patient', 'verifier']);
    }

    public function update(Request $request, PatientVerification $patientVerification)
    {
        $currentUser = $request->user();
        $isPatient = $currentUser && $currentUser->role === 'patient';

        if ($isPatient && (int) $patientVerification->patient_id !== (int) $currentUser->user_id) {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['sometimes', 'in:pending,approved,rejected'],
            'remarks' => ['sometimes', 'nullable', 'string'],
            'type' => ['sometimes', 'in:none,senior,pwd,pregnant,hinterlands'],
            'document' => ['sometimes', 'nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,doc,docx'],
        ]);

        // A patient may only complete their own pending request - the front desk
        // may have preselected the patient type at registration, so the patient
        // just attaches the ID here. They can never set the review status.
        if ($isPatient) {
            if ($patientVerification->status !== 'pending') {
                abort(403);
            }
            unset($data['status'], $data['remarks']);
            // A type chosen by the front desk at registration stands: the
            // patient only contributes the ID. When nothing was preselected,
            // they may still choose their own type.
            if ($patientVerification->type !== null) {
                unset($data['type']);
            }
        }

        if (array_key_exists('type', $data) && $data['type'] === 'none') {
            $data['type'] = null;
        }

        if ($request->hasFile('document')) {
            if ($patientVerification->document_path) {
                EncryptedFile::delete($patientVerification->document_path);
            }
            $data['document_path'] = $request->file('document')->store(
                'verifications/'.$patientVerification->patient_id,
                'public'
            );
        }

        $originalStatus = $patientVerification->status;

        $patientVerification->update($data);

        if (array_key_exists('status', $data)) {
            if (in_array($data['status'], ['approved', 'rejected'], true)) {
                $patientVerification->verified_by = optional($request->user())->user_id;
                $patientVerification->verified_at = now();
                $patientVerification->save();
            } elseif ($data['status'] === 'pending') {
                $patientVerification->verified_by = null;
                $patientVerification->verified_at = null;
                $patientVerification->save();
            }

            LogEntry::create([
                'user_id' => optional($request->user())->user_id,
                'action' => 'patient_verification_status_changed',
                'table_name' => 'patient_verifications',
                'record_id' => $patientVerification->verification_id,
                'details' => json_encode([
                    'from' => $originalStatus,
                    'to' => $data['status'],
                    'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : null,
                ]),
                'created_at' => now(),
            ]);
        }

        if (array_key_exists('status', $data)) {
            $patient = $patientVerification->patient;
            if ($patient && $patient->role === 'patient' && $data['status'] === 'approved' && $patient->is_first_login) {
                $patient->is_first_login = false;
                $patient->save();
            }
        }

        $this->notifyPatientForVerificationStatus($patientVerification, $originalStatus, (string) ($patientVerification->status ?? ''));

        return $patientVerification->refresh()->load(['patient', 'verifier']);
    }

    public function destroy(Request $request, PatientVerification $patientVerification)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        EncryptedFile::delete($patientVerification->document_path);

        $patientVerification->delete();

        return response()->json([
            'message' => 'Verification deleted',
        ]);
    }

    public function stats(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $counts = PatientVerification::query()
            ->selectRaw('status, COUNT(*) as total_count')
            ->groupBy('status')
            ->pluck('total_count', 'status');

        return response()->json([
            'pending' => (int) ($counts['pending'] ?? 0),
            'approved' => (int) ($counts['approved'] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
        ]);
    }

    public function auditLogs(Request $request, PatientVerification $patientVerification)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        return LogEntry::with('user')
            ->where('table_name', 'patient_verifications')
            ->where('record_id', $patientVerification->verification_id)
            ->latest('created_at')
            ->limit(100)
            ->get();
    }

    public function document(Request $request, PatientVerification $patientVerification)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient' && $patientVerification->patient_id !== $currentUser->user_id) {
            abort(403);
        }

        LogEntry::write(
            $currentUser ? (int) $currentUser->user_id : null,
            'access_verification_document',
            'patient_verifications',
            (int) $patientVerification->verification_id,
            [
                'patient_id' => (int) $patientVerification->patient_id,
            ],
            120
        );

        $response = EncryptedFile::response($patientVerification->document_path);
        if ($response === null) {
            abort(404);
        }

        return $response;
    }

    private function notifyPatientForVerificationStatus(PatientVerification $patientVerification, ?string $before, ?string $after): void
    {
        $previous = strtolower(trim((string) $before));
        $current = strtolower(trim((string) $after));
        $patientId = (int) ($patientVerification->patient_id ?? 0);

        if ($patientId < 1 || $current === '' || $current === $previous) {
            return;
        }

        $message = match ($current) {
            'approved' => '[Verification Approved] Your verification request was approved.',
            'rejected' => '[Verification Rejected] Your verification request was rejected.',
            default => null,
        };

        if ($message !== null) {
            Notification::notifyUsers(
                [$patientId],
                $message,
                'system',
                'Verification ' . ucfirst($current),
                $patientVerification->verification_id,
                'patient_verifications'
            );
        }
    }
}
