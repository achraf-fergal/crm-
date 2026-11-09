<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginHistory extends Model
{
    protected $fillable = [

        'user_id',

        'ip_address',

        'browser',

        'platform',

        'device',

        'status',

        'login_at',

        'logout_at',

        'duration',

    ];

    protected $casts = [

        'login_at' => 'datetime',

        'logout_at' => 'datetime',

    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFormattedDurationAttribute(): string
    {
        if (is_null($this->duration)) {
            return '-';
        }

        $seconds = (int) $this->duration;

        if ($seconds < 60) {
            return $seconds.'s';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %02dmin', $hours, $minutes);
        }

        return sprintf('%dmin %02ds', $minutes, $secs);
    }
}
