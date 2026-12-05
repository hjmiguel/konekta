<?php

namespace Modules\Flight\Models;

use Illuminate\Database\Eloquent\Model;

class DuffelFlightOrder extends Model
{
    protected $table = 'bc_duffel_flight_orders';
    protected $guarded = [];

    protected $casts = [
        'offer_snapshot' => 'array',
        'order_snapshot' => 'array',
        'offer_expires_at' => 'datetime',
        'payment_required_by' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(\Modules\Booking\Models\Booking::class, 'booking_id');
    }

    public function flight()
    {
        return $this->belongsTo(Flight::class, 'flight_id');
    }
}
