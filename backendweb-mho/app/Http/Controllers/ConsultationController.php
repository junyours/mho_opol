<?php

namespace App\Http\Controllers;

use App\Events\QueueUpdated;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Queue;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsultationController extends Controller
{
    
    public function submit(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'appointment_id' => ['required', 'integer', 'exists:appointments,appointment_id'],
            'doctor_id'      => ['required', 'integer', 'exists:users,user_id'],
            'diagnosis'      => ['nullable', 'string'],
            'treatment_notes'=> ['nullable', 'string'],
            'notes'          => ['nullable', 'string'],
            'queue_id'       => ['nullable', 'integer', 'exists:queues,queue_id'],

            // Prescription items (minimal - dosage/frequency/duration/instructions are nullable)
            'items'           => ['nullable', 'array'],
            'items.*.medicine_id'   => ['required_with:items', 'integer', 'exists:medicines,medicine_id'],
            'items.*.medicine_name' => ['nullable', 'string'],
            'items.*.dosage'        => ['nullable', 'string'],
            'items.*.frequency'     => ['nullable', 'string'],
            'items.*.duration'      => ['nullable', 'string'],
            'items.*.instructions'  => ['nullable', 'string'],
        ]);

        $appointmentId = (int) $data['appointment_id'];
        $doctorId = (int) $data['doctor_id'];
        $items = $data['items'] ?? [];

        return DB::transaction(function () use ($appointmentId, $doctorId, $items, $data, $currentUser) {

            // 1. The doctor completes the appointment's consultation service(s)
            //    individually from the consultation screen ("Finish Consultation").
            //    This endpoint never auto-completes services - the front end only
            //    allows submission once every consultation-category service (and
            //    every lab service that required a consultation) is completed or
            //    cancelled. Direct laboratory services may still be pending.
            $appointment = Appointment::query()->findOrFail($appointmentId);

            // Idempotency guard: a transaction is created exactly once, on the
            // first consultation submission. Its existence means the
            // consultation (and prescription) was already recorded - reject
            // re-submission so the doctor can't duplicate the transaction,
            // prescription and items (e.g. mixed appointments whose laboratory
            // service keeps the queue alive after the consultation is saved).
            $alreadySubmitted = Transaction::query()
                ->where('appointment_id', $appointmentId)
                ->exists();
            if ($alreadySubmitted) {
                abort(422, 'This consultation has already been submitted for this appointment.');
            }

            // 2. Recalculate the overall appointment status from its services.
            //    The doctor never sets awaiting_payment manually.
            $appointment->refresh();
            $appointment->recalculateStatus();

            // 3. Consultation queue handling (walk-ins / front desk flow).
            //    queues.status is not the source of truth - it only frees the
            //    doctor's slot. If laboratory services are still pending the
            //    queue is marked done (the patient continues through the
            //    laboratory queue); otherwise it reflects awaiting_payment.
            $queueId = ! empty($data['queue_id']) ? (int) $data['queue_id'] : null;
            if (! $queueId) {
                $appointment->loadMissing('queue');
                if ($appointment->relationLoaded('queue') && $appointment->queue) {
                    $queueId = (int) $appointment->queue->queue_id;
                }
            }
            if ($queueId) {
                $queueStatus = ((string) $appointment->status === 'awaiting_payment') ? 'awaiting_payment' : 'done';
                Queue::query()->where('queue_id', $queueId)
                    ->where('queue_type', 'consultation')
                    ->update(['status' => $queueStatus]);

                // Broadcast the queue update so the doctor queue view refreshes in realtime
                $updatedQueue = Queue::query()->with(['appointment.patient', 'appointment.doctor', 'appointment.services'])
                    ->where('queue_id', $queueId)
                    ->first();
                if ($updatedQueue) {
                    $queueDoctorId = $updatedQueue->appointment ? (int) $updatedQueue->appointment->doctor_id : null;
                    event(new QueueUpdated($queueDoctorId, $updatedQueue->toArray()));
                }
            }

            // 4. Create transaction with minimal fields (payment is pending)
            $transaction = Transaction::create([
                'appointment_id'  => $appointmentId,
                'payment_status'  => 'pending',
                'payment_mode'    => null,
                'amount'          => 0,
                'discount_amount' => 0,
                'discount_type'   => 'none',
                'diagnosis'       => $data['diagnosis'] ?? null,
                'treatment_notes' => $data['treatment_notes'] ?? null,
                'visit_datetime'  => now(),
            ]);

            // 5. Create prescription
            $prescription = Prescription::create([
                'transaction_id'      => $transaction->transaction_id,
                'doctor_id'           => $doctorId,
                'notes'               => $data['notes'] ?? null,
                'prescribed_datetime' => now(),
            ]);

            // 6. Create prescription items. Created one at a time rather than as a
            // bulk insert() because the query builder skips casts and would store
            // the prescription fields as plaintext.
            foreach ($items as $item) {
                PrescriptionItem::create([
                    'prescription_id' => $prescription->prescription_id,
                    'medicine_id'     => (int) $item['medicine_id'],
                    'medicine_name'   => $item['medicine_name'] ?? null,
                    'dosage'          => $item['dosage'] ?? null,
                    'frequency'       => $item['frequency'] ?? null,
                    'duration'        => $item['duration'] ?? null,
                    'instructions'    => $item['instructions'] ?? null,
                ]);
            }

            // 7. Return the prescription with full relationships loaded
            return response()->json(
                $prescription->fresh()->load([
                    'doctor',
                    'transaction.appointment.patient',
                    'items.medicine',
                ]),
                201
            );
        });
    }
}
