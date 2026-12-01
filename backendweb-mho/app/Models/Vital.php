<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vital extends Model
{
    use HasFactory;

    protected $table = 'vitals';

    protected $primaryKey = 'vital_id';

    public $timestamps = false;

    protected $fillable = [
        'patient_id',
        'appointment_id',
        'height_cm',
        'weight_kg',
        'blood_pressure',
        'temperature',
        'pulse_rate',
        'recorded_at',
    ];

    protected $casts = [
        // Encrypted vitals come back as numeric strings, not floats/ints, so
        // they can no longer be aggregated or ordered in SQL.
        'height_cm' => 'encrypted',
        'weight_kg' => 'encrypted',
        'blood_pressure' => 'encrypted',
        'temperature' => 'encrypted',
        'pulse_rate' => 'encrypted',
        'recorded_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id', 'user_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'appointment_id');
    }
}
