<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebhookLog extends Model
{
    use HasFactory;
    protected $fillable = [
        'webhook_id',
        'order_id',
        'event_type',
        'request_body',
        'response_code',
        'response_body',
        'success',
    ];

    protected $casts = [
        'success' => 'boolean',
    ];

    public function webhook()
    {
        return $this->belongsTo(Webhook::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
