<?php

namespace Modules\Flight\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Booking\Models\Booking;
use Modules\Flight\Emails\DuffelBookingEmail;
use Modules\Flight\Models\Airline;
use Modules\Flight\Models\Airport;
use Modules\Flight\Models\DuffelFlightOrder;
use Modules\Flight\Models\Flight;
use RuntimeException;

class DuffelBookingService
{
    public const TITLE_GENDERS = ['mr' => 'm', 'mrs' => 'f', 'miss' => 'f', 'ms' => 'f'];
    private DuffelClient $client;
    private DuffelPricing $pricing;

    public function __construct(DuffelClient $client, DuffelPricing $pricing)
    {
        $this->client = $client;
        $this->pricing = $pricing;
    }

    public function createBooking(array $offer, string $offerRequestId, array $passengerInput, array $contact, string $paymentMethod = 'multicaixa_express'): Booking
    {
        $simulation = config('services.duffel.mode') === 'test' && (bool) config('services.duffel.simulate_payments');
        if ($paymentMethod === 'multicaixa_express') {
            if (!$simulation) $this->assertProxyPaySandboxConfigured();
            if (strtolower((string) setting_item('currency_main')) !== 'aoa') throw new RuntimeException(__('ProxyPay requires Angolan Kwanza (AOA) as the main currency.'));
        }
        $quote = $this->pricing->quote($offer);
        $summary = $this->pricing->summary($offer);
        if (empty($summary['slices'][0]['segments'])) throw new RuntimeException(__('This flight offer is incomplete.'));

        $passengers = $this->buildPassengers($offer, $passengerInput, strtoupper((string) ($contact['country'] ?? 'AO')));
        $firstSegment = $summary['slices'][0]['segments'][0];
        $lastSlice = end($summary['slices']);
        $lastSegment = end($lastSlice['segments']);
        $firstCarrier = $firstSegment['operating_carrier'] ?? $firstSegment['marketing_carrier'] ?? [];

        [$flight, $booking, $integration] = DB::transaction(function () use ($offer, $offerRequestId, $passengers, $contact, $quote, $summary, $firstSegment, $lastSegment, $firstCarrier, $simulation, $paymentMethod) {
            $origin = $this->airport($firstSegment['origin'] ?? []);
            $destination = $this->airport($lastSegment['destination'] ?? []);
            $carrier = Airline::firstOrCreate(['name' => $firstCarrier['name'] ?? __('Airline')]);

            $departure = Carbon::parse($firstSegment['departing_at']);
            $arrival = Carbon::parse($lastSegment['arriving_at']);
            $flight = new Flight();
            $flight->fill([
                'title' => trim(($firstSegment['origin']['iata_code'] ?? '') . ' – ' . ($lastSegment['destination']['iata_code'] ?? '')),
                'code' => 'DUFFEL-' . strtoupper(substr(sha1($offer['id']), 0, 10)),
                'departure_time' => $departure,
                'arrival_time' => $arrival,
                'duration' => round($this->pricing->minutes($offer['total_duration'] ?? null) / 60, 2),
                'airport_from' => $origin->id,
                'airport_to' => $destination->id,
                'airline_id' => $carrier->id,
                'min_price' => $quote['selling_aoa'],
                'status' => 'duffel_order',
            ]);
            $flight->save();

            $booking = new Booking();
            $booking->object_model = 'flight';
            $booking->object_id = $flight->id;
            $booking->customer_id = auth()->id();
            $booking->vendor_id = null;
            $booking->status = Booking::DRAFT;
            $booking->total = $quote['selling_aoa'];
            $booking->total_before_fees = $quote['selling_aoa'];
            $booking->total_before_discount = $quote['selling_aoa'];
            $booking->total_guests = count($passengers);
            $booking->currency = 'AOA';
            $booking->start_date = $departure->format('Y-m-d H:i:s');
            $booking->end_date = $arrival->format('Y-m-d H:i:s');
            $booking->email = $contact['email'];
            $booking->first_name = $contact['first_name'];
            $booking->last_name = $contact['last_name'];
            $booking->phone = $contact['phone'];
            $booking->country = $contact['country'] ?? 'AO';
            $booking->nif = $contact['nif'] ?? null;
            $booking->commission = 0;
            $booking->vendor_service_fee_amount = 0;
            $booking->vendor_service_fee = '[]';
            $booking->buyer_fees = '[]';
            $booking->paid = 0;
            $booking->pay_now = $quote['selling_aoa'];
            $booking->gateway = $paymentMethod === 'multicaixa_express' ? 'proxypay' : 'viaja_ja_pague_depois';
            $booking->create_user = auth()->id();
            $booking->save();

            $integration = DuffelFlightOrder::create([
                'booking_id' => $booking->id,
                'flight_id' => $flight->id,
                'duffel_offer_request_id' => $offerRequestId,
                'duffel_offer_id' => $offer['id'],
                'order_type' => !empty($offer['payment_requirements']['requires_instant_payment']) ? 'instant' : 'hold',
                'status' => 'awaiting_payment',
                'currency' => $quote['currency'],
                'offer_amount' => $quote['offer_amount'],
                'selling_amount_aoa' => $quote['selling_aoa'],
                'exchange_rate' => $quote['exchange_rate'],
                'margin_amount_aoa' => $quote['margin_aoa'],
                'offer_expires_at' => !empty($offer['expires_at']) ? Carbon::parse($offer['expires_at']) : null,
                'passengers_encrypted' => Crypt::encryptString(json_encode($passengers)),
                'offer_snapshot' => $offer,
            ]);

            $booking->addMeta('duffel_flight_order_id', (string) $integration->id);
            $booking->addMeta('duffel_payment_method', $paymentMethod);
            $booking->addMeta('duffel_mode', 'test');
            $booking->addMeta('duffel_simulated_payment', $simulation ? '1' : '0');
            $booking->addMeta('duffel_offer_id', $offer['id']);
            $booking->addMeta('locale', app()->getLocale());
            $booking->addMeta('proxypay_expiry_minutes', $this->referenceMinutes());
            return [$flight, $booking, $integration];
        });

        if ($integration->order_type === 'hold') {
            try {
                $response = $this->client->request('POST', '/air/orders', [], ['data' => [
                    'type' => 'hold',
                    'selected_offers' => [$integration->duffel_offer_id],
                    'passengers' => $passengers,
                ]], 'duffel-flight-hold-' . $integration->id);
                $order = $response['data'] ?? [];
                $integration->duffel_order_id = $order['id'] ?? null;
                $integration->order_snapshot = $this->safeOrderSnapshot($order);
                $integration->payment_required_by = !empty($order['payment_required_by']) ? Carbon::parse($order['payment_required_by']) : null;
                $integration->status = 'held';
                $integration->save();
                if (empty($order['total_amount']) || empty($order['total_currency'])
                    || strtoupper($order['total_currency']) !== $quote['currency']
                    || abs((float) $order['total_amount'] - (float) $quote['offer_amount']) > 0.009) {
                    throw new RuntimeException('Duffel hold price differs from the quoted offer');
                }
                $minutesLeft = $integration->payment_required_by ? now()->diffInMinutes($integration->payment_required_by, false) : $this->referenceMinutes();
                if ($minutesLeft < 5) throw new RuntimeException('Duffel hold expires too soon for a Multicaixa reference');
                $booking->addMeta('proxypay_expiry_minutes', min($this->referenceMinutes(), $minutesLeft));
            } catch (\Throwable $e) {
                $integration->status = 'hold_failed';
                $integration->save();
                $booking->status = Booking::CANCELLED;
                $booking->save();
                Log::error('Duffel hold order creation failed', ['booking_id' => $booking->id, 'exception' => class_basename($e)]);
                throw new RuntimeException(__('Could not hold this flight. Please choose another offer.'));
            }
        } elseif ($integration->offer_expires_at) {
            $minutesLeft = now()->diffInMinutes($integration->offer_expires_at, false);
            if ($minutesLeft < 5) throw new RuntimeException(__('This flight offer is about to expire. Search again.'));
            $booking->addMeta('proxypay_expiry_minutes', min($this->referenceMinutes(), $minutesLeft));
        }

        return $booking;
    }

    public function completeProxyPayPayment(Booking $booking): bool
    {
        $integrationId = (int) $booking->getMeta('duffel_flight_order_id');
        $integration = DuffelFlightOrder::findOrFail($integrationId);
        if ($integration->status === 'issued') return true;
        if (in_array($integration->status, ['price_changed', 'offer_expired', 'payment_received_issue'], true)) return false;

        try {
            if ($integration->order_type === 'hold') {
                if (!$integration->duffel_order_id || ($integration->payment_required_by && $integration->payment_required_by->isPast())) {
                    $integration->status = 'offer_expired';
                    $integration->save();
                    return false;
                }
                $orderResponse = $this->client->request('GET', '/air/orders/' . rawurlencode($integration->duffel_order_id));
                $order = $orderResponse['data'] ?? [];
                if (empty($order['total_amount']) || empty($order['total_currency'])) throw new RuntimeException('Duffel order total missing');
                if (strtoupper($order['total_currency']) !== $integration->currency
                    || abs((float) $order['total_amount'] - (float) $integration->offer_amount) > 0.009) {
                    $integration->status = 'price_changed';
                    $integration->order_snapshot = $this->safeOrderSnapshot($order);
                    $integration->save();
                    return false;
                }
                $paymentResponse = $this->client->request('POST', '/air/payments', [], ['data' => [
                    'order_id' => $integration->duffel_order_id,
                    'payment' => [
                        'type' => 'balance',
                        'amount' => (string) $order['total_amount'],
                        'currency' => (string) $order['total_currency'],
                    ],
                ]], 'duffel-flight-payment-' . $integration->id);
                $payment = $paymentResponse['data'] ?? [];
                if (($payment['status'] ?? '') !== 'succeeded') throw new RuntimeException('Duffel balance payment not succeeded');
                $integration->duffel_payment_id = $payment['id'] ?? null;
                $orderResponse = $this->client->request('GET', '/air/orders/' . rawurlencode($integration->duffel_order_id));
                $order = $orderResponse['data'] ?? $order;
            } else {
                if ($integration->offer_expires_at && $integration->offer_expires_at->isPast()) {
                    $integration->status = 'offer_expired';
                    $integration->save();
                    return false;
                }
                $offerResponse = $this->client->request('GET', '/air/offers/' . rawurlencode($integration->duffel_offer_id));
                $offer = $offerResponse['data'] ?? [];
                $latestQuote = $this->pricing->quote($offer);
                if ($latestQuote['selling_aoa'] > (float) $integration->selling_amount_aoa || (float) $offer['total_amount'] > (float) $integration->offer_amount) {
                    $integration->offer_amount = $offer['total_amount'];
                    $integration->status = 'price_changed';
                    $integration->offer_snapshot = $offer;
                    $integration->save();
                    return false;
                }
                $passengers = json_decode(Crypt::decryptString($integration->passengers_encrypted), true) ?: [];
                $orderResponse = $this->client->request('POST', '/air/orders', [], ['data' => [
                    'type' => 'instant',
                    'selected_offers' => [$integration->duffel_offer_id],
                    'passengers' => $passengers,
                    'payments' => [[
                        'type' => 'balance',
                        'amount' => (string) $offer['total_amount'],
                        'currency' => (string) $offer['total_currency'],
                    ]],
                ]], 'duffel-flight-instant-' . $integration->id);
                $order = $orderResponse['data'] ?? [];
                $integration->duffel_payment_id = $order['payments'][0]['id'] ?? null;
            }

            if (empty($order['id'])) throw new RuntimeException('Duffel order ID missing after payment');
            $integration->duffel_order_id = $order['id'];
            $integration->booking_reference = $order['booking_reference'] ?? null;
            $integration->order_snapshot = $this->safeOrderSnapshot($order);
            $integration->status = 'issued';
            $integration->passengers_encrypted = null;
            $integration->save();
            if ($integration->flight) {
                $integration->flight->title = __('Flight booking') . ' ' . ($integration->booking_reference ?: $booking->code);
                $integration->flight->code = $integration->booking_reference ?: $booking->code;
                $integration->flight->save();
            }
            $this->sendBookingEmail($booking, $integration, $order);
            return true;
        } catch (\Throwable $e) {
            $integration->status = 'payment_received_issue';
            $integration->save();
            $booking->status = Booking::PROCESSING;
            $booking->save();
            Log::error('Duffel order/payment needs admin review', ['booking_id' => $booking->id, 'duffel_order_row_id' => $integration->id]);
            $this->notifyAdmin($booking);
            return false;
        }
    }

    public function orderForBooking(Booking $booking): ?DuffelFlightOrder
    {
        return DuffelFlightOrder::where('booking_id', $booking->id)->first();
    }

    public function safeOrderSnapshot(array $order): array
    {
        $safe = [];
        foreach (['id', 'booking_reference', 'total_amount', 'total_currency', 'payment_status', 'payment_required_by'] as $key) {
            if (array_key_exists($key, $order)) $safe[$key] = $order[$key];
        }
        if (!empty($order['slices']) && is_array($order['slices'])) {
            $safe['slices'] = [];
            foreach ($order['slices'] as $slice) {
                $safeSlice = [];
                foreach (['id', 'origin', 'destination', 'duration'] as $key) {
                    if (array_key_exists($key, $slice)) $safeSlice[$key] = $slice[$key];
                }
                $safeSlice['segments'] = [];
                foreach (($slice['segments'] ?? []) as $segment) {
                    $safeSegment = [];
                    foreach (['id', 'origin', 'destination', 'departing_at', 'arriving_at', 'duration', 'marketing_carrier', 'operating_carrier', 'marketing_carrier_flight_number', 'operating_carrier_flight_number', 'aircraft'] as $key) {
                        if (array_key_exists($key, $segment)) $safeSegment[$key] = $segment[$key];
                    }
                    $safeSlice['segments'][] = $safeSegment;
                }
                $safe['slices'][] = $safeSlice;
            }
        }
        return $safe;
    }

    public function sendUpdate(Booking $booking, string $subject, string $message): void
    {
        if (!$booking->email) return;
        try {
            $old = app()->getLocale();
            try {
                app()->setLocale($booking->getMeta('locale', 'pt'));
                Mail::send('Flight::emails.duffel_update', ['booking' => $booking, 'subject' => $subject, 'messageText' => $message], function ($mail) use ($booking, $subject) {
                    $mail->to($booking->email)->subject($subject);
                });
            } finally {
                app()->setLocale($old);
            }
        } catch (\Throwable $e) {
            Log::warning('Duffel customer update email failed', ['booking_id' => $booking->id]);
        }
    }

    private function buildPassengers(array $offer, array $input, string $contactCountry = 'AO'): array
    {
        $duffelPassengers = $offer['passengers'] ?? [];
        if (count($duffelPassengers) !== count($input)) throw new RuntimeException(__('Please provide details for each passenger.'));
        $result = [];
        $infantIds = [];
        foreach ($duffelPassengers as $offerPassenger) {
            if (($offerPassenger['type'] ?? '') === 'infant_without_seat') $infantIds[] = $offerPassenger['id'];
        }
        $infantIndex = 0;
        foreach (array_values($input) as $index => $person) {
            $passenger = [
                'id' => $duffelPassengers[$index]['id'],
                'type' => $duffelPassengers[$index]['type'] ?? 'adult',
                'title' => $person['title'],
                'given_name' => trim($person['given_name']),
                'family_name' => trim($person['family_name']),
                'born_on' => $person['born_on'],
                'gender' => $person['gender'],
                'email' => $person['email'],
                'phone_number' => $this->normalizePhoneNumber($person['phone_number'], $contactCountry),
            ];
            if ($passenger['type'] === 'adult') {
                if (isset($infantIds[$infantIndex])) {
                    $passenger['infant_passenger_id'] = $infantIds[$infantIndex];
                    $infantIndex++;
                }
            }
            if (!empty($person['passport_number'])) {
                $passenger['identity_documents'] = [[
                    'type' => 'passport',
                    'unique_identifier' => strtoupper(trim($person['passport_number'])),
                    'expires_on' => $person['passport_expires_on'],
                    'issuing_country_code' => strtoupper($person['passport_issuing_country']),
                ]];
            }
            $result[] = $passenger;
        }
        return $result;
    }

    private function normalizePhoneNumber(string $phone, string $country): string
    {
        $phone = trim($phone);
        $digits = preg_replace('/\D+/', '', $phone);
        if (strpos($phone, '+') === 0) {
            $normalized = '+' . $digits;
        } elseif (strtoupper($country) === 'AO') {
            if (strpos($digits, '244') === 0) $digits = substr($digits, 3);
            $normalized = '+244' . ltrim($digits, '0');
        } else {
            throw new RuntimeException(__('Enter a phone number with its international country code.'));
        }
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $normalized)) {
            throw new RuntimeException(__('Enter a valid passenger phone number.'));
        }
        return $normalized;
    }

    private function airport(array $data): Airport
    {
        $code = strtoupper((string) ($data['iata_code'] ?? ''));
        if (!$code) throw new RuntimeException('Duffel offer is missing airport codes');
        return Airport::firstOrCreate(['code' => $code], ['name' => $data['name'] ?? $code, 'status' => 'publish']);
    }

    private function referenceMinutes(): int
    {
        return min(1440, max(5, (int) setting_item('flight_duffel_reference_minutes', 30)));
    }

    private function assertProxyPaySandboxConfigured(): void
    {
        $gateways = get_payment_gateways();
        $gateway = $gateways['proxypay'] ?? null;
        if (!$gateway || !$gateway->isAvailable() || !$gateway->getOption('sandbox') || !trim((string) $gateway->getOption('sandbox_api_key'))) {
            throw new RuntimeException(__('Flight payments require the payment service to be enabled and configured.'));
        }
    }

    private function sendBookingEmail(Booking $booking, DuffelFlightOrder $integration, array $order): void
    {
        if (!$booking->email) return;
        try {
            $old = app()->getLocale();
            try {
                app()->setLocale($booking->getMeta('locale', 'pt'));
                Mail::to($booking->email)->send(new DuffelBookingEmail($booking, $integration, $order));
            } finally {
                app()->setLocale($old);
            }
        } catch (\Throwable $e) {
            Log::warning('Duffel booking confirmation email failed', ['booking_id' => $booking->id]);
        }
    }

    private function notifyAdmin(Booking $booking): void
    {
        $email = setting_item('admin_email');
        if (!$email) return;
        try {
            Mail::raw(__('Duffel flight booking :code needs manual review after Multicaixa payment.', ['code' => $booking->code]), function ($mail) use ($email) {
                $mail->to($email)->subject(__('Duffel booking needs manual review'));
            });
        } catch (\Throwable $e) {
            Log::warning('Duffel admin alert email failed', ['booking_id' => $booking->id]);
        }
    }
}
