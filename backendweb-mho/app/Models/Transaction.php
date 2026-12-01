<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'transactions';

    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'appointment_id',
        'processed_by',
        'amount',
        'discount_amount',
        'discount_type',
        'payment_mode',
        'payment_status',
        'reference_number',
        'receipt_path',
        'transaction_datetime',
        'visit_datetime',
        'diagnosis',
        'treatment_notes',
        'money_paid',
        'money_change',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'money_paid' => 'decimal:2',
        'money_change' => 'decimal:2',
        'transaction_datetime' => 'datetime',
        'visit_datetime' => 'datetime',
        'diagnosis' => 'encrypted',
        'treatment_notes' => 'encrypted',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'appointment_id');
    }

    /**
     * The staff member who handled this transaction at the counter.
     *
     * Deliberately NOT named `processedBy`: the relation would serialise to
     * `processed_by` and shadow the integer column of the same name.
     */
    public function processedByUser()
    {
        return $this->belongsTo(User::class, 'processed_by', 'user_id');
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class, 'transaction_id', 'transaction_id');
    }
}
