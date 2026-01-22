<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\StatusMapper;

class Order extends Model
{
    use HasFactory;
    protected $fillable = [
        'integration_id',
        'platform',
        'platform_order_number',
        'platform_shipment_id',
        'customer_first_name',
        'customer_last_name',
        'total_price',
        'currency',
        'platform_status',
        'order_date',
        'raw_data',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'raw_data' => 'array',
    ];

    // Expose normalized status in API responses without changing DB schema
    protected $appends = [
        'normalized_status',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function integration()
    {
        return $this->belongsTo(Integration::class);
    }

    // Derived: cross-platform status value for UI/reporting
    public function getNormalizedStatusAttribute(): string
    {
        return StatusMapper::normalize($this->platform, $this->platform_status);
    }
}
