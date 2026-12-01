<?php

namespace App\Models;

use App\Models\LabRequest;
use Illuminate\Database\Eloquent\Model;

class LabResult extends Model
{
    protected $primaryKey = 'lab_result_id';

    protected $fillable = [
        'lab_request_id',
        'performed_by',
        'result',
        'findings',
        'notes',
        'attachment_path',
        'staff_remarks',
        'status',
        'completed_at',
        'released_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'released_at'  => 'datetime',
        'result' => 'encrypted',
        'findings' => 'encrypted',
        'notes' => 'encrypted',
        'staff_remarks' => 'encrypted',
    ];

    public function labRequest()
    {
        return $this->belongsTo(LabRequest::class, 'lab_request_id');
    }

    public function performedBy()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}