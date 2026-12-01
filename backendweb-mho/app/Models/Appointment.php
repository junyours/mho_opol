<?php

namespace App\Models;

use App\Models\Concerns\HasBlindIndexes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use HasBlindIndexes;
    use HasFactory;
    use SoftDeletes;

    /**
     * Statuses that mean the visit actually happened.
     *

     *
     * @var list<string>
     */
    public const SERVED_STATUSES = ['awaiting_payment', 'completed'];

    protected $table = 'appointments';

    protected $primaryKey = 'appointment_id';

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'created_by',
        'appointment_datetime',
        'appointment_type',
        'status',
        'reason_for_visit',
        'priority_level',
        'check_in_time',
    ];

    protected $casts = [
        'appointment_datetime' => 'datetime',
        'check_in_time' => 'datetime',
        'reason_for_visit' => 'encrypted',
    ];

    protected function blindIndexMap(): array
    {
        return [
            'reason_for_visit' => 'reason_for_visit_hash',
        ];
    }

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id', 'user_id');
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id', 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function queue()
    {
        // Consultation-scoped: an appointment may also have a laboratory queue
        // (direct-lab walk-ins) - consultation flows (doctor consultation,
        // reception queue, payment) must always resolve the consultation queue,
        // never the laboratory one.
        return $this->hasOne(Queue::class, 'appointment_id', 'appointment_id')
            ->where(function ($q) {
                $q->where('queue_type', 'consultation')
                    ->orWhereNull('queue_type');
            });
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class, 'appointment_id', 'appointment_id');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'appointment_services', 'appointment_id', 'service_id')
            ->withPivot(['id', 'status', 'completed_by', 'completed_at']);
    }

   
    public function recalculateStatus(): void
    {
        if (in_array((string) $this->status, ['completed', 'cancelled', 'no_show'], true)) {
            return;
        }

        $hasActiveService = AppointmentService::query()
            ->where('appointment_id', $this->appointment_id)
            ->whereIn('status', ['pending', 'in_progress', 'awaiting_lab'])
            ->exists();

        $newStatus = $hasActiveService ? 'confirmed' : 'awaiting_payment';

        if ((string) $this->status !== $newStatus) {
            $this->update(['status' => $newStatus]);
        }
    }
}
