<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    use HasFactory;
    protected $fillable = [
        'integration_id',
        'url',
        'authentication_type',
        'username',
        'password',
        'api_key',
        'status',
        'subscribed_statuses',
        'retry_count',
        'last_retry_at',
    ];

    protected $casts = [
        'subscribed_statuses' => 'array',
        'last_retry_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
        'api_key',
    ];

    public function integration()
    {
        return $this->belongsTo(Integration::class);
    }

    public function logs()
    {
        return $this->hasMany(WebhookLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE';
    }

    public function shouldNotify(string $status): bool
    {
        return in_array($status, $this->subscribed_statuses);
    }
}
