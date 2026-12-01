<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalBackground extends Model
{
    use HasFactory;

    protected $table = 'medical_backgrounds';

    protected $primaryKey = 'medical_background_id';

    protected $fillable = [
        'patient_id',
        'category',
        'name',
        'notes',
        'diagnosis_date',
        'procedure_date',
    ];

    protected $casts = [
        // Dates are encrypted too, so they come back as plain date strings
        // rather than Carbon instances.
        'name' => 'encrypted',
        'notes' => 'encrypted',
        'diagnosis_date' => 'encrypted',
        'procedure_date' => 'encrypted',
    ];

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id', 'user_id');
    }
}
