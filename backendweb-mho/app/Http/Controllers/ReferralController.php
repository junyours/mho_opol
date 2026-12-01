<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\LogEntry;
use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReferralController extends Controller
{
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

        $query = Referral::query()->with(['patient', 'doctor', 'appointment']);

        if ($currentUser && $currentUser->role === 'patient') {
            $query->whereIn('patient_id', $currentUser->accessiblePatientIds());
        } elseif ($request->filled('patient_id')) {
            $patientId = (int) $request->query('patient_id');
            $query->where('patient_id', $patientId);

            LogEntry::write(
                $currentUser ? (int) $currentUser->user_id : null,
                'access_patient_referrals',
                'patients',
                $patientId,
                [],
                120
            );
        }

        if ($request->filled('appointment_id')) {
            $query->where('appointment_id', (int) $request->query('appointment_id'));
        }

        // The referring physician's own register ("my referrals").
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', (int) $request->query('doctor_id'));
        }

        return $query->orderByDesc('created_at')->orderByDesc('referral_id')->paginate($perPage);
    }

    public function store(Request $request)
    {
        // Filing a referral is the referring physician's job: admin and
        // reception accounts have read-only access to the register.
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role !== 'doctor') {
            abort(403);
        }

        $data = $request->validate([
            // A consultation is optional: a patient may be referred without
            // having been seen, so the appointment only enriches the record.
            'appointment_id'          => ['nullable', 'integer', 'exists:appointments,appointment_id'],
            'patient_id'              => ['nullable', 'integer', 'exists:users,user_id'],
            'doctor_id'               => ['nullable', 'integer', 'exists:users,user_id'],
            'destination_hospital'    => ['required', 'string', 'max:150'],
            'destination_department'  => ['required', 'string', 'max:150'],
            'transfer_reason'         => ['required', 'string'],
            'urgency_level'           => ['required', Rule::in(Referral::URGENCY_LEVELS)],
        ]);

        $appointment = ! empty($data['appointment_id'])
            ? Appointment::query()->find($data['appointment_id'])
            : null;

        // With a consultation the patient is taken from it - that chart is
        // authoritative. Without one the patient has to be named explicitly.
        $patientId = $appointment
            ? (int) $appointment->patient_id
            : (int) ($data['patient_id'] ?? 0);

        if ($patientId <= 0) {
            return response()->json([
                'message' => 'A patient is required when the referral has no consultation.',
                'code' => 'PATIENT_REQUIRED',
            ], 422);
        }

        $referral = Referral::create([
            'appointment_id'         => $appointment ? (int) $appointment->appointment_id : null,
            'patient_id'             => $patientId,
            'doctor_id'              => $data['doctor_id']
                ?? ($appointment ? $appointment->doctor_id : (int) $currentUser->user_id),
            'destination_hospital'   => $data['destination_hospital'],
            'destination_department' => $data['destination_department'],
            'transfer_reason'        => $data['transfer_reason'],
            'urgency_level'          => $data['urgency_level'],
        ]);

        LogEntry::write(
            $currentUser ? (int) $currentUser->user_id : null,
            'referral_created',
            'referrals',
            (int) $referral->referral_id,
            [
                'patient_id'     => (int) $referral->patient_id,
                'appointment_id' => $referral->appointment_id ? (int) $referral->appointment_id : null,
                'urgency_level'  => $referral->urgency_level,
            ]
        );

        return response()->json($referral->load(['patient', 'doctor']), 201);
    }

    public function show(Request $request, Referral $referral)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient'
            && ! $currentUser->canAccessPatientId((int) $referral->patient_id)) {
            abort(403);
        }

        return $referral->load(['patient', 'doctor', 'appointment']);
    }
}
