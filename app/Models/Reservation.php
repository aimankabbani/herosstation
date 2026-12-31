<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    public const NEW = 'new';
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';

    protected $attributes = ['status' => self::NEW];

    protected $fillable = [
        'user_id',
        'site_id',
        'date',
        'time',
        'note',
        'phone_number',
        'customer_phone',
        'locale',
        'status',
        'requested_date',
        'requested_time',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
