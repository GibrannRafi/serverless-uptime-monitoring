<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany; 

class Site extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'url', 'status', 'last_checked', 'user_id'];

    protected $casts = [
        'last_checked' => 'datetime',
    ];


    public function logs(): HasMany
    {
        return $this->hasMany(CheckLog::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
