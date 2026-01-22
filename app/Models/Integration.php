<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'name',
        'platform',
        'credentials',
        'status',
        'last_sync_at',
    ];

    protected $casts = [
        'credentials' => 'encrypted:array', // Encrypt API keys
        'last_sync_at' => 'datetime',
    ];

    protected $hidden = [
        'credentials',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function webhooks()
    {
        return $this->hasMany(Webhook::class);
    }
}
