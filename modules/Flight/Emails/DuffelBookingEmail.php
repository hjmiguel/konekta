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
        $offer = $flightOrder->offer_snapshot ?? [];
        $carrier = ($order['owner'] ?? []) ?: ($offer['owner'] ?? null);
        $currency = $order['total_currency'] ?? null;
        $this->ticketDetails = [
            'live_mode' => $order['live_mode'] ?? null,
            'carrier' => $carrier,
            'conditions' => $order['conditions'] ?? $offer['conditions'] ?? [],
            'slices' => $order['slices'] ?? [],
            'fare_brand' => $order['slices'][0]['fare_brand_name'] ?? $offer['slices'][0]['fare_brand_name'] ?? null,
            'base_fare' => isset($order['base_amount'], $currency) ? $order['base_amount'].' '.$currency : null,
            'taxes' => isset($order['tax_amount'], $currency) ? $order['tax_amount'].' '.$currency : null,
            'total' => 'AOA '.number_format($booking->total, 0, ',', '.'),
            'payment' => $booking->getMeta('duffel_simulated_payment') === '1'
                ? 'Simulação de pagamento'
                : ($booking->gateway === 'proxypay' ? 'MULTICAIXA por referência' : null),
            'issued_at' => now('Africa/Luanda')->toIso8601String(),
            'sales_terms_url' => get_page_url(setting_item('booking_term_conditions')),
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
        $firstCarrier = $this->ticketDetails['carrier'] ?? $slices[0]['segments'][0]['marketing_carrier'] ?? [];
        $carrierCode = strtoupper((string) ($firstCarrier['iata_code'] ?? ''));
        $email = $this->subject($subject)->view('Flight::emails.duffel_booking', [
            'slices' => $slices,
            'carrierCode' => $carrierCode,
            'logo' => $carrierCode !== '' ? (new FlightTicketPdf())->logo($carrierCode) : null,
            'airline' => $firstCarrier['name'] ?? null,
            'testMode' => $testMode,
            'hasAttachment' => $this->flightOrder->status === 'issued',
        ]);

        if ($this->flightOrder->status === 'issued') {
            $pdf = (new FlightTicketPdf())->render($this->ticketDetails, $this->ticketDetails['slices'] ?: $slices, $bookingCode, $reference, $testMode);
            $filename = 'Konekta-Itinerario-'.preg_replace('/[^A-Za-z0-9-]+/', '-', $bookingCode).'.pdf';
            $email->attachData($pdf, $filename, ['mime' => 'application/pdf']);
        }

        return $email;
    }
}
