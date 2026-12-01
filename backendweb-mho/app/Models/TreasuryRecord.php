<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TreasuryRecord extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'treasury_records';

    protected $primaryKey = 'treasury_id';

    protected $fillable = [
        'recorded_by',
        'record_date',
        'total_patients_handled',
        'total_services_covered',
        'total_income',
        'cash_on_hand',
        'difference',
        'status',
        'overridden_by',
        'override_total_patients_handled',
        'override_total_services_covered',
        'override_total_income',
        'override_cash_on_hand',
        'override_notes',
        'overridden_at',
    ];

    protected $casts = [
        'record_date' => 'date:Y-m-d',
        'total_patients_handled' => 'integer',
        'total_services_covered' => 'integer',
        'total_income' => 'decimal:2',
        'cash_on_hand' => 'decimal:2',
        'difference' => 'decimal:2',
        'override_total_patients_handled' => 'integer',
        'override_total_services_covered' => 'integer',
        'override_total_income' => 'decimal:2',
        'override_cash_on_hand' => 'decimal:2',
        'overridden_at' => 'datetime',
    ];

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by', 'user_id');
    }

    public function overriddenBy()
    {
        return $this->belongsTo(User::class, 'overridden_by', 'user_id');
    }
}
