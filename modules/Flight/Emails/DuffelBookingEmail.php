<?php

namespace Modules\Flight\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Booking\Models\Booking;
use Modules\Flight\Models\DuffelFlightOrder;

class DuffelBookingEmail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public DuffelFlightOrder $flightOrder;

    public function __construct(Booking $booking, DuffelFlightOrder $flightOrder)
    {
        $this->booking = $booking;
        $this->flightOrder = $flightOrder;
    }

    public function build()
    {
        return $this->subject(__('Your Konekta flight booking :reference', ['reference' => $this->flightOrder->booking_reference ?: $this->booking->code]))
            ->view('Flight::emails.duffel_booking');
    }
}
