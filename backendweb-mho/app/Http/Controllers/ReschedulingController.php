<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use App\Models\LogEntry;
use App\Models\Notification;
use App\Models\Queue;
use App\Models\User;
use App\Support\DoctorAvailabilityImpact as Impact;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Front-desk view of "who is working today, who is waiting, and what to do when
 * a doctor suddenly closes part of their clinic hours".
 *
 * Availability is a boolean on the weekly doctor_schedules rows, so a close can
 * only be expressed per weekday + time range; `DoctorAvailabilityImpact` turns
 * that into the calendar date and the patients it puts at risk.
 */
class ReschedulingController extends Controller
{
    /**
     * Doctors on duty today with their live queue, their booked list, any closed
     * windows, and how many patients each of those windows affects.
     */
    public function overview(Request $request)
    {
        $this->authorizeFrontDesk($request);

        $date = $request->filled('date') ? Carbon::parse($request->query('date')) : now();
        $dayKey = Impact::dayKeyFor($date);
        $isoDate = $date->toDateString();

        $slotRowsByDoctor = DoctorSchedule::query()
            ->with('doctor')
            ->where('day_of_week', $dayKey)
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn ($row) => (int) $row->doctor_id);

        $queueByDoctor = Queue::query()
            ->with(['appointment.patient', 'appointment.services'])
            ->whereIn('status', Queue::ACTIVE_STATUSES)
            ->whereDate('queue_datetime', $isoDate)
            ->orderBy('queue_number')
            ->get()
            ->groupBy(fn ($row) => (int) optional($row->appointment)->doctor_id);

        $scheduledByDoctor = Appointment::query()
            ->with(['patient', 'services'])
            ->whereNotNull('doctor_id')
            ->where('appointment_type', 'scheduled')
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('appointment_datetime', $isoDate)
            ->orderBy('appointment_datetime')
            ->get()
            ->groupBy(fn ($appointment) => (int) $appointment->doctor_id);

        $doctors = [];

        foreach ($slotRowsByDoctor as $doctorId => $slotRows) {
            $doctor = $slotRows->first()->doctor;
            if (! $doctor) {
                continue;
            }

            $openWindows = Impact::openWindows($slotRows);
            $closedWindows = Impact::closedWindows($slotRows);

            $queuePatients = ($queueByDoctor[(int) $doctorId] ?? collect())
                ->map(function (Queue $row) use ($closedWindows) {
                    $appointment = $row->appointment;
                    $at = $row->queue_datetime ?: optional($appointment)->appointment_datetime;

                    return [
                        'queue_id' => (int) $row->queue_id,
                        'appointment_id' => (int) $row->appointment_id,
                        'patient_id' => (int) optional($appointment)->patient_id,
                        'patient_name' => Impact::personName(optional($appointment)->patient),
                        'queue_code' => (string) ($row->queue_code ?? ''),
                        'queue_number' => $row->queue_number === null ? null : (int) $row->queue_number,
                        'priority_level' => (int) ($row->priority_level ?? 5),
                        'status' => (string) $row->status,
                        'time' => $at ? $at->format('H:i') : null,
                        'service' => $this->serviceSummary($appointment),
                        'in_closed_window' => Impact::inWindows(
                            Impact::minutes($at ? $at->format('H:i:s') : null),
                            $closedWindows
                        ),
                    ];
                })
                ->values()
                ->all();

            $scheduledPatients = ($scheduledByDoctor[(int) $doctorId] ?? collect())
                ->map(function (Appointment $appointment) use ($closedWindows) {
                    $at = $appointment->appointment_datetime;

                    return [
                        'appointment_id' => (int) $appointment->appointment_id,
                        'patient_id' => (int) $appointment->patient_id,
                        'patient_name' => Impact::personName($appointment->patient),
                        'status' => (string) $appointment->status,
                        'time' => $at ? $at->format('H:i') : null,
                        'datetime' => $at ? $at->format('Y-m-d H:i') : null,
                        'service' => $this->serviceSummary($appointment),
                        'in_closed_window' => Impact::inWindows(
                            Impact::minutes($at ? $at->format('H:i:s') : null),
                            $closedWindows
                        ),
                    ];
                })
                ->values()
                ->all();

            $queueAffected = count(array_filter($queuePatients, fn ($row) => $row['in_closed_window']));
            $scheduledAffected = count(array_filter($scheduledPatients, fn ($row) => $row['in_closed_window']));

            $doctors[] = [
                'doctor_id' => (int) $doctorId,
                'name' => Impact::personName($doctor, 'Doctor'),
                'designation' => (string) ($doctor->designation ?? ''),
                'designation_key' => $this->designationKey($doctor->designation),
                'room_number' => (string) ($slotRows->first()->room_number ?? ''),
                'available' => $openWindows !== [],
                'has_closed_window' => $closedWindows !== [],
                'open_window_label' => Impact::label($openWindows),
                'closed_window_label' => Impact::label($closedWindows),
                'queue_waiting' => count($queuePatients),
                'queue_affected' => $queueAffected,
                'scheduled_count' => count($scheduledPatients),
                'scheduled_affected' => $scheduledAffected,
                'affected_count' => $queueAffected + $scheduledAffected,
                'queue_patients' => $queuePatients,
                'scheduled_patients' => $scheduledPatients,
            ];
        }

        // Doctors with patients in limbo first, then the fully closed ones, then
        // alphabetical - so the reason the panel was opened is at the top.
        usort($doctors, function (array $a, array $b) {
            return [$b['affected_count'], $b['has_closed_window'], $a['name']]
                <=> [$a['affected_count'], $a['has_closed_window'], $b['name']];
        });

        return response()->json([
            'date' => $isoDate,
            'day' => $dayKey,
            'doctors' => $doctors,
            'totals' => [
                'doctors' => count($doctors),
                'available' => count(array_filter($doctors, fn ($d) => $d['available'])),
                'unavailable' => count(array_filter($doctors, fn ($d) => $d['has_closed_window'])),
                'waiting' => array_sum(array_column($doctors, 'queue_waiting')),
                'scheduled' => array_sum(array_column($doctors, 'scheduled_count')),
                'affected' => array_sum(array_column($doctors, 'affected_count')),
            ],
        ]);
    }

    /**
     * Badge poll: how many patients today fall inside a closed window.
     *
     * The panel polls this every 45s, so it only counts - it never loads patient
     * names, services or queue rows, which `overview()` has to do for the list.
     */
    public function summary(Request $request)
    {
        $this->authorizeFrontDesk($request);

        $date = $request->filled('date') ? Carbon::parse($request->query('date')) : now();
        $dayKey = Impact::dayKeyFor($date);
        $isoDate = $date->toDateString();

        $slotRowsByDoctor = DoctorSchedule::query()
            ->where('day_of_week', $dayKey)
            ->orderBy('start_time')
            ->get(['doctor_id', 'day_of_week', 'start_time', 'end_time', 'is_available'])
            ->groupBy(fn ($row) => (int) $row->doctor_id);

        $queueTimesByDoctor = Queue::query()
            ->join('appointments', 'queues.appointment_id', '=', 'appointments.appointment_id')
            ->whereIn('queues.status', Queue::ACTIVE_STATUSES)
            ->whereDate('queues.queue_datetime', $isoDate)
            ->whereNull('appointments.deleted_at')
            ->get(['queues.queue_datetime', 'appointments.doctor_id'])
            ->groupBy(fn ($row) => (int) $row->doctor_id);

        $scheduledTimesByDoctor = Appointment::query()
            ->whereNotNull('doctor_id')
            ->where('appointment_type', 'scheduled')
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('appointment_datetime', $isoDate)
            ->get(['doctor_id', 'appointment_datetime'])
            ->groupBy(fn ($appointment) => (int) $appointment->doctor_id);

        $affected = 0;

        foreach ($slotRowsByDoctor as $doctorId => $slotRows) {
            $closedWindows = Impact::closedWindows($slotRows);
            if ($closedWindows === []) {
                continue;
            }

            foreach ($queueTimesByDoctor[(int) $doctorId] ?? [] as $row) {
                $at = $row->queue_datetime ? Carbon::parse((string) $row->queue_datetime) : null;
                if (Impact::inWindows(Impact::minutes($at?->format('H:i:s')), $closedWindows)) {
                    $affected++;
                }
            }

            foreach ($scheduledTimesByDoctor[(int) $doctorId] ?? [] as $appointment) {
                $at = $appointment->appointment_datetime ? Carbon::parse((string) $appointment->appointment_datetime) : null;
                if (Impact::inWindows(Impact::minutes($at?->format('H:i:s')), $closedWindows)) {
                    $affected++;
                }
            }
        }

        return response()->json([
            'date' => $isoDate,
            'affected' => $affected,
        ]);
    }

    /**
     * Move a batch of one doctor's patients onto another doctor of the same
     * designation. The queue has no doctor column, so this reassigns the
     * appointments (exactly what the single "Change Doctor" action does) and
     * parks each live walk-in at the back of the receiving doctor's queue.
     */
    public function transfer(Request $request)
    {
        $actor = $this->authorizeFrontDesk($request);

        $data = $request->validate([
            'appointment_ids' => ['required', 'array', 'min:1'],
            'appointment_ids.*' => ['required', 'integer', 'exists:appointments,appointment_id'],
            'doctor_id' => ['required', 'integer', 'exists:users,user_id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['appointment_ids'])));

        $target = User::query()->find((int) $data['doctor_id']);
        if (! $target || $target->role !== 'doctor') {
            return $this->reject('That account is not a doctor.', 'TARGET_NOT_DOCTOR');
        }

        $appointments = Appointment::query()->whereIn('appointment_id', $ids)->get();
        if ($appointments->count() !== count($ids)) {
            return $this->reject('Some of those appointments could not be found.', 'APPOINTMENTS_MISSING');
        }

        $sourceIds = $appointments->pluck('doctor_id')->filter()->unique();
        if ($sourceIds->count() > 1) {
            return $this->reject('Transfer one doctor\'s patients at a time.', 'MIXED_SOURCES');
        }

        $sourceId = (int) ($sourceIds->first() ?? 0);
        if ($sourceId === (int) $target->user_id) {
            return $this->reject('Those patients are already assigned to that doctor.', 'SAME_DOCTOR');
        }

        $sourceDoctor = $sourceId > 0 ? User::query()->find($sourceId) : null;
        $sourceKey = $this->designationKey($sourceDoctor?->designation);
        if ($sourceKey === '' || $sourceKey !== $this->designationKey($target->designation)) {
            return $this->reject(
                'Patients can only be transferred to a doctor with the same designation.',
                'DESIGNATION_MISMATCH'
            );
        }

        $targetRows = DoctorSchedule::query()
            ->where('doctor_id', (int) $target->user_id)
            ->where('day_of_week', Impact::dayKeyFor(now()))
            ->get();
        if (Impact::openWindows($targetRows) === []) {
            return $this->reject(
                Impact::personName($target, 'That doctor').' has no open clinic hours today.',
                'TARGET_UNAVAILABLE'
            );
        }

        $waitingBefore = $this->activeQueueWaiting((int) $target->user_id);
        $patientIds = [];

        DB::transaction(function () use ($appointments, $target, &$patientIds) {
            $nextNumber = $this->nextQueueNumber();

            foreach ($appointments as $appointment) {
                $appointment->doctor_id = (int) $target->user_id;
                $appointment->save();
                $patientIds[] = (int) $appointment->patient_id;

                // A live walk-in carries its queue row along; parking it at the
                // back keeps the receiving queue's order unambiguous.
                $queue = Queue::query()
                    ->where('appointment_id', (int) $appointment->appointment_id)
                    ->whereIn('status', Queue::ACTIVE_STATUSES)
                    ->first();

                if ($queue) {
                    $queue->queue_number = $nextNumber;
                    $queue->save();
                    $nextNumber++;
                }
            }
        });

        $waitingAfter = $this->activeQueueWaiting((int) $target->user_id);
        $transferred = $appointments->count();
        $patientIds = array_values(array_unique(array_filter($patientIds)));
        $targetName = Impact::personName($target, 'Doctor');

        if ($patientIds !== []) {
            Notification::notifyUsers(
                $patientIds,
                '[Doctor Changed] Your doctor has been changed to '.$targetName
                .'. Your queue place carries over - please proceed to their clinic.',
                'queue',
                'Doctor Changed'
            );
        }

        LogEntry::write(
            (int) $actor->user_id,
            'queue_patients_transferred',
            'appointments',
            null,
            [
                'appointment_ids' => $ids,
                'from_doctor_id' => $sourceId,
                'to_doctor_id' => (int) $target->user_id,
                'transferred' => $transferred,
            ]
        );

        return response()->json([
            'transferred' => $transferred,
            'from_doctor' => [
                'doctor_id' => $sourceId,
                'name' => Impact::personName($sourceDoctor, 'Unassigned'),
            ],
            'to_doctor' => [
                'doctor_id' => (int) $target->user_id,
                'name' => $targetName,
                'designation' => (string) ($target->designation ?? ''),
            ],
            'target_waiting_before' => $waitingBefore,
            'target_waiting_after' => $waitingAfter,
        ]);
    }

    private function authorizeFrontDesk(Request $request): User
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'receptionist'], true)) {
            abort(403);
        }

        return $user;
    }

    private function reject(string $message, string $code)
    {
        return response()->json(['message' => $message, 'code' => $code], 422);
    }

    /** Same-designation matching is exact on a normalized string. */
    private function designationKey(?string $designation): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $designation) ?? ''));
    }

    private function serviceSummary(?Appointment $appointment): string
    {
        if (! $appointment || ! $appointment->relationLoaded('services')) {
            return '';
        }

        $names = $appointment->services->pluck('service_name')->filter()->values();
        if ($names->isEmpty()) {
            return '';
        }

        $first = (string) $names->first();

        return $names->count() > 1 ? $first.' +'.($names->count() - 1).' more' : $first;
    }

    /** Walk-in / consultation rows still waiting to be seen by this doctor today. */
    private function activeQueueWaiting(int $doctorId): int
    {
        return Queue::query()
            ->whereIn('status', Queue::ACTIVE_STATUSES)
            ->whereDate('queue_datetime', now()->toDateString())
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $doctorId))
            ->count();
    }

    /** Next free queue number for today, so transferred rows never collide. */
    private function nextQueueNumber(): int
    {
        $max = Queue::query()
            ->whereDate('queue_datetime', now()->toDateString())
            ->where('queue_type', 'consultation')
            ->max('queue_number');

        return ((int) $max) + 1;
    }
}
