<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $table = 'services';

    protected $primaryKey = 'service_id';

    public $timestamps = false;

    protected $fillable = [
        'service_name',
        'service_category',
        'service_dept',
        'room_number',
        'requires_consultation',
        'service_type',
        'description',
        'price',
        'duration_minutes',
        'is_active',
        'default_supplies', 
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'bool',
        'requires_consultation' => 'bool',
        'duration_minutes' => 'integer',
        'default_supplies' => 'array',
    ];

    public function appointments()
    {
        return $this->belongsToMany(Appointment::class, 'appointment_services', 'service_id', 'appointment_id');
    }
}
