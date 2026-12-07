<?php

namespace Modules\Flight\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Booking\Models\Booking;
use Modules\Flight\Models\DuffelFlightOrder;
use Modules\Flight\Services\FlightTicketPdf;

class DuffelBookingEmail extends Mailable
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public DuffelFlightOrder $flightOrder;
    private array $ticketDetails;

    public function __construct(Booking $booking, DuffelFlightOrder $flightOrder, array $order)
    {
        $this->booking = $booking;
        $this->flightOrder = $flightOrder;
        $this->ticketDetails = [
            'live_mode' => $order['live_mode'] ?? null,
            'airline' => $order['owner']['name'] ?? null,
            'passengers' => array_map(
                fn (array $passenger) => array_intersect_key($passenger, array_flip(['id', 'given_name', 'family_name'])),
                $order['passengers'] ?? [],
            ),
            'documents' => array_values(array_map(
                fn (array $document) => array_intersect_key($document, array_flip(['unique_identifier', 'passenger_ids'])),
                array_filter($order['documents'] ?? [], fn (array $document) => ($document['type'] ?? null) === 'electronic_ticket'),
            )),
        ];
    }

    public function build()
    {
        $order = $this->flightOrder->order_snapshot ?? [];
        $slices = ($order['slices'] ?? []) ?: ($this->flightOrder->offer_snapshot['slices'] ?? []);
        $testMode = !($this->ticketDetails['live_mode'] ?? (config('services.duffel.mode') === 'live'));
        $reference = $this->flightOrder->booking_reference;
        $bookingCode = (string) $this->booking->code;
        $subject = ($testMode ? '[TESTE] ' : '').'Konekta | Confirmação de voo / Flight confirmation | '.($reference ?: $bookingCode);
        $email = $this->subject($subject)->view('Flight::emails.duffel_booking', [
            'slices' => $slices,
            'airline' => $this->ticketDetails['airline'],
            'testMode' => $testMode,
            'hasAttachment' => $this->flightOrder->status === 'issued',
        ]);

        if ($this->flightOrder->status === 'issued') {
            $pdf = (new FlightTicketPdf())->render($this->ticketDetails, $slices, $bookingCode, $reference, $testMode);
            $filename = 'Konekta-Itinerario-'.preg_replace('/[^A-Za-z0-9-]+/', '-', $bookingCode).'.pdf';
            $email->attachData($pdf, $filename, ['mime' => 'application/pdf']);
        }

        return $email;
    }
}
