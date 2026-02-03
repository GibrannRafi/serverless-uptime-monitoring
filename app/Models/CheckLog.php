<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckLog extends Model
{
    protected $fillable = [
        'site_id',
        'response_code',
        'response_time',
        'status',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class);
    }
}
