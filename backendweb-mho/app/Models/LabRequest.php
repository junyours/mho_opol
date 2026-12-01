<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabRequest extends Model
{
    protected $primaryKey = 'lab_request_id';

    protected $fillable = [
        'appointment_service_id',
        'requested_by',
        'status',
        'requested_at',
        'remarks',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'remarks' => 'encrypted',
    ];

    // Relationships
    public function appointmentService()
    {
        return $this->belongsTo(AppointmentService::class, 'appointment_service_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function labResult()
    {
        return $this->hasOne(LabResult::class, 'lab_request_id');
    }
}