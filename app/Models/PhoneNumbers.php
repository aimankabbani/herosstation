<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhoneNumbers extends Model
{
    public const JOBS = ['student', 'engineer', 'doctor', 'teacher', 'employee', 'business_owner', 'other'];

    public const FEEDBACK = ['excellent', 'very_good', 'good', 'intermediate'];

    protected $table = 'phone_numbers';

    protected $fillable = [
        'phone',
        'hall_id',
        'site_id',
        'name',
        'gender',
        'date_of_birth',
        'job',
        'job_other',
        'feedback',
        'feedback_note',
        'occurrence_count'
    ];

    protected $casts = [
        'created_at' => 'datetime:Y-d-m H:i',
    ];

    public function hall()
    {
        return $this->belongsTo(Halls::class);
    }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }
}
