<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    /**
     * Routine / Urgent / Stat(Emergency). Ordered least to most urgent, which is
     * also the order they are offered in the referral form.
     *
     * @var list<string>
     */
    public const URGENCY_LEVELS = ['routine', 'urgent', 'stat'];

    protected $table = 'referrals';
    protected $primaryKey = 'referral_id';

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'doctor_id',
        'destination_hospital',
        'destination_department',
        'transfer_reason',
        'urgency_level',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'appointment_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id', 'user_id');
    }

    /**
     * The referring physician. Null once their account is deleted.
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id', 'user_id');
    }
}
