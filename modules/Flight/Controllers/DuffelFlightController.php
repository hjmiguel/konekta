<?php

namespace Modules\Flight\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Carbon\Carbon;
use Modules\Booking\Models\Booking;
use Modules\Flight\Services\DuffelBookingService;
use Modules\Flight\Services\DuffelClient;
use Modules\Flight\Services\DuffelPricing;
use RuntimeException;

class DuffelFlightController extends Controller
{
    private DuffelClient $client;
    private DuffelPricing $pricing;
    private DuffelBookingService $bookings;

    public function __construct(DuffelClient $client, DuffelPricing $pricing, DuffelBookingService $bookings)
    {
        $this->client = $client;
        $this->pricing = $pricing;
        $this->bookings = $bookings;
    }

    public function index()
    {
        return view('Flight::frontend.duffel.search', [
            'testMode' => true,
            'popularDestinations' => [
                ['code' => 'LIS', 'name' => 'Lisboa'],
                ['code' => 'GRU', 'name' => 'São Paulo'],
                ['code' => 'JNB', 'name' => 'Joanesburgo'],
                ['code' => 'DXB', 'name' => 'Dubai'],
                ['code' => 'CDG', 'name' => 'Paris'],
            ],
            'results' => null,
        ]);
    }

    public function suggestions(Request $request)
    {
        $query = trim((string) $request->query('query'));
        if (mb_strlen($query) < 2 || mb_strlen($query) > 80) return response()->json(['data' => []]);
        $key = 'duffel.places.' . sha1(mb_strtolower($query));
        try {
            $data = Cache::remember($key, 300, function () use ($query) {
                return $this->client->request('GET', '/places/suggestions', ['query' => $query])['data'] ?? [];
            });
            return response()->json(['data' => $data]);
        } catch (\Throwable $e) {
            return response()->json(['data' => [], 'message' => __('Flight search is temporarily unavailable.')], 503);
        }
    }

    public function search(Request $request)
    {
        $validated = $request->validate([
            'origin' => ['required', 'regex:/^[A-Z]{3}$/'],
            'destination' => ['required', 'regex:/^[A-Z]{3}$/', 'different:origin'],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['nullable', 'date', 'after_or_equal:departure_date'],
            'adults' => ['required', 'integer', 'min:1', 'max:9'],
            'children' => ['nullable', 'integer', 'min:0', 'max:8'],
            'infants' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cabin_class' => ['required', 'in:economy,premium_economy,business,first'],
        ]);
        $adults = (int) $validated['adults'];
        $children = (int) ($validated['children'] ?? 0);
        $infants = (int) ($validated['infants'] ?? 0);
        if ($adults + $children + $infants > 9 || $infants > $adults) {
            return back()->withInput()->withErrors(['adults' => __('Duffel allows up to 9 passengers and one infant per adult.')]);
        }

        $slices = [[
            'origin' => strtoupper($validated['origin']),
            'destination' => strtoupper($validated['destination']),
            'departure_date' => $validated['departure_date'],
        ]];
        if (!empty($validated['return_date'])) {
            $slices[] = ['origin' => strtoupper($validated['destination']), 'destination' => strtoupper($validated['origin']), 'departure_date' => $validated['return_date']];
        }
        $passengers = [];
        for ($i = 0; $i < $adults; $i++) $passengers[] = ['type' => 'adult'];
        for ($i = 0; $i < $children; $i++) $passengers[] = ['type' => 'child'];
        for ($i = 0; $i < $infants; $i++) $passengers[] = ['type' => 'infant_without_seat'];

        $payload = ['data' => [
            'slices' => $slices,
            'passengers' => $passengers,
            'cabin_class' => $validated['cabin_class'],
        ]];
        $cacheKey = 'duffel.offer_request.' . sha1(json_encode($payload));
        try {
            $result = Cache::remember($cacheKey, 300, function () use ($payload) {
                return $this->client->request('POST', '/air/offer_requests', ['return_offers' => 'true'], $payload);
            });
            $requestData = $result['data'] ?? [];
            $offers = $requestData['offers'] ?? [];
            $rows = [];
            foreach ($offers as $offer) {
                try {
                    $offer['konekta_price'] = $this->pricing->quote($offer);
                    $offer['konekta_summary'] = $this->pricing->summary($offer);
                    $rows[] = $offer;
                } catch (\Throwable $e) {
                    continue;
                }
            }
            $airlines = [];
            foreach ($rows as $offer) foreach ($offer['konekta_summary']['slices'] as $slice) foreach ($slice['carriers'] as $carrier) {
                if (!empty($carrier['iata_code'])) $airlines[$carrier['iata_code']] = $carrier['name'] ?? $carrier['iata_code'];
            }
            $maxStops = $request->input('stops', 'any');
            if (in_array($maxStops, ['0', '1', '2'], true)) {
                $rows = array_values(array_filter($rows, function ($offer) use ($maxStops) {
                    $max = 0;
                    foreach ($offer['konekta_summary']['slices'] as $slice) $max = max($max, $slice['stops']);
                    return $max <= (int) $maxStops;
                }));
            }
            $airline = strtoupper((string) $request->input('airline'));
            if ($airline) {
                $rows = array_values(array_filter($rows, function ($offer) use ($airline) {
                    foreach ($offer['konekta_summary']['slices'] as $slice) foreach ($slice['carriers'] as $carrier) if (($carrier['iata_code'] ?? '') === $airline) return true;
                    return false;
                }));
            }
            $departurePeriod = (string) $request->input('departure_period', 'any');
            if ($departurePeriod !== 'any') {
                $ranges = ['morning' => [5,12], 'afternoon' => [12,17], 'evening' => [17,22], 'night' => [22,29]];
                if (isset($ranges[$departurePeriod])) {
                    [$fromHour, $toHour] = $ranges[$departurePeriod];
                    $rows = array_values(array_filter($rows, function ($offer) use ($fromHour, $toHour) {
                        $departingAt = $offer['konekta_summary']['slices'][0]['departing_at'] ?? null;
                        if (!$departingAt) return false;
                        $hour = (int) date('G', strtotime($departingAt));
                        return $toHour === 29 ? ($hour >= 22 || $hour < 5) : ($hour >= $fromHour && $hour < $toHour);
                    }));
                }
            }
            $maxPrice = (float) $request->input('max_price', 0);
            if ($maxPrice > 0) $rows = array_values(array_filter($rows, function ($offer) use ($maxPrice) { return $offer['konekta_price']['selling_aoa'] <= $maxPrice; }));
            $sort = $request->input('sort', 'cheapest');
            usort($rows, function ($a, $b) use ($sort) {
                if ($sort === 'fastest') return $this->pricing->minutes($a['total_duration'] ?? null) <=> $this->pricing->minutes($b['total_duration'] ?? null);
                return $a['konekta_price']['selling_aoa'] <=> $b['konekta_price']['selling_aoa'];
            });

            return view('Flight::frontend.duffel.search', [
                'testMode' => true,
                'popularDestinations' => [],
                'results' => $rows,
                'offerRequestId' => $requestData['id'] ?? '',
                'searchInput' => $validated,
                'searchPayload' => $payload['data'],
                'airlines' => $airlines,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Duffel search failed', ['reason' => class_basename($e)]);
            return back()->withInput()->with('error', __('Flight search is temporarily unavailable. Please try again.'));
        }
    }

    public function bookForm(Request $request, string $offerId)
    {
        try {
            $offerResponse = $this->client->request('GET', '/air/offers/' . rawurlencode($offerId));
            $offer = $offerResponse['data'] ?? [];
            if (!$offer || ($offer['expires_at'] ?? null) && Carbon::parse($offer['expires_at'])->isPast()) {
                return redirect()->route('flight.search')->with('error', __('This flight offer has expired. Search again.'));
            }
            $offer['konekta_price'] = $this->pricing->quote($offer);
            $profile = auth()->user();
            return view('Flight::frontend.duffel.passengers', [
                'offer' => $offer,
                'quote' => $offer['konekta_price'],
                'summary' => $this->pricing->summary($offer),
                'offerRequestId' => (string) $request->query('request_id', ''),
                'profile' => $profile,
            ]);
        } catch (\Throwable $e) {
            return redirect()->route('flight.search')->with('error', __('This flight offer is no longer available. Search again.'));
        }
    }

    public function storeBooking(Request $request)
    {
        $validated = $request->validate([
            'offer_id' => ['required', 'string', 'max:80'],
            'offer_request_id' => ['nullable', 'string', 'max:80'],
            'expected_offer_amount' => ['required', 'numeric', 'min:0'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'size:2'],
            'passengers' => ['required', 'array', 'min:1', 'max:9'],
            'passengers.*.given_name' => ['required', 'string', 'max:100'],
            'passengers.*.family_name' => ['required', 'string', 'max:100'],
            'passengers.*.born_on' => ['required', 'date', 'before:today'],
            'passengers.*.title' => ['required', 'in:mr,mrs,miss,ms,dr'],
            'passengers.*.gender' => ['required', 'in:f,m'],
            'passengers.*.email' => ['required', 'email', 'max:255'],
            'passengers.*.phone_number' => ['required', 'string', 'max:30'],
            'passengers.*.passport_number' => ['nullable', 'string', 'max:30'],
            'passengers.*.passport_expires_on' => ['nullable', 'date', 'after:today'],
            'passengers.*.passport_issuing_country' => ['nullable', 'string', 'size:2'],
            'accept_terms' => ['accepted'],
        ]);

        try {
            $fresh = $this->client->request('GET', '/air/offers/' . rawurlencode($validated['offer_id']));
            $offer = $fresh['data'] ?? [];
            if (!$offer || count($offer['passengers'] ?? []) !== count($validated['passengers'])) {
                throw new RuntimeException(__('Passenger count does not match this offer.'));
            }
            foreach ($offer['passengers'] as $index => $offerPassenger) {
                if (!empty($offerPassenger['identity_documents_required'])) {
                    $passenger = $validated['passengers'][$index] ?? [];
                    if (empty($passenger['passport_number']) || empty($passenger['passport_expires_on']) || empty($passenger['passport_issuing_country'])) {
                        throw new RuntimeException(__('Passport details are required for this flight.'));
                    }
                }
            }
            if (!empty($offer['expires_at']) && Carbon::parse($offer['expires_at'])->isPast()) {
                throw new RuntimeException(__('This flight offer has expired. Search again.'));
            }
            if (abs((float) $offer['total_amount'] - (float) $validated['expected_offer_amount']) > 0.009) {
                $latest = $this->pricing->quote($offer);
                return redirect()->route('flight.duffel.book', ['offerId' => $validated['offer_id']])
                    ->with('price_changed', ['old_amount' => $validated['expected_offer_amount'], 'new_quote' => $latest]);
            }

            $booking = $this->bookings->createBooking($offer, $validated['offer_request_id'] ?? '', $validated['passengers'], [
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'country' => strtoupper($validated['country'] ?? 'AO'),
                'nif' => auth()->user()->nif ?? null,
            ]);

            if (config('services.duffel.mode') === 'test' && (bool) config('services.duffel.simulate_payments')) {
                return redirect()->to(URL::temporarySignedRoute('flight.duffel.simulate.show', now()->addHours(2), ['booking' => $booking->id]));
            }

            $gateways = get_payment_gateways();
            $gateway = $gateways['proxypay'] ?? null;
            if (!$gateway) throw new RuntimeException(__('ProxyPay sandbox is not available.'));
            $gateway->process($request, $booking, $booking->service);
            return redirect($booking->getDetailUrl());
        } catch (\Throwable $e) {
            if (isset($booking) && $booking->getMeta('duffel_flight_order_id')) {
                try {
                    $integration = \Modules\Flight\Models\DuffelFlightOrder::find((int) $booking->getMeta('duffel_flight_order_id'));
                    if ($integration && $integration->status !== 'issued') {
                        $integration->status = 'payment_setup_failed';
                        $integration->save();
                        $booking->status = Booking::CANCELLED;
                        $booking->save();
                    }
                } catch (\Throwable $cleanupError) {
                    Log::warning('Duffel local checkout cleanup failed', ['booking_id' => $booking->id]);
                }
            }
            Log::warning('Duffel flight booking submission failed', ['reason' => class_basename($e)]);
            return back()->withInput()->with('error', $e instanceof RuntimeException ? $e->getMessage() : __('Could not continue this flight booking. Please try again.'));
        }
    }

    public function showSimulatedPayment(Booking $booking)
    {
        abort_unless(config('services.duffel.mode') === 'test' && (bool) config('services.duffel.simulate_payments'), 404);
        abort_unless($booking->getMeta('duffel_simulated_payment') === '1' && $booking->getMeta('duffel_flight_order_id'), 404);
        return view('Flight::frontend.duffel.payment-simulation', ['booking' => $booking]);
    }

    public function simulatePayment(Request $request, Booking $booking)
    {
        abort_unless(config('services.duffel.mode') === 'test' && (bool) config('services.duffel.simulate_payments'), 404);
        abort_unless($booking->getMeta('duffel_simulated_payment') === '1' && $booking->getMeta('duffel_flight_order_id'), 404);

        $integration = $this->bookings->orderForBooking($booking);
        if (!$integration) abort(404);
        if ($integration->status === 'issued' || $booking->status === Booking::PAID) return redirect($booking->getDetailUrl());

        $issued = $this->bookings->completeProxyPayPayment($booking);
        if ($issued) {
            $booking->paid = $booking->total;
            $booking->markAsPaid();
            return redirect($booking->getDetailUrl())->with('success', __('Duffel test booking issued. No real payment or Multicaixa reference was used.'));
        }

        $booking->status = Booking::PROCESSING;
        $booking->save();
        $this->bookings->sendUpdate($booking, __('Flight booking is being checked'), __('The simulated test payment was accepted, but automatic ticketing needs review. Our team will contact you shortly.'));
        return redirect($booking->getDetailUrl())->with('error', __('The test payment was simulated, but the flight could not be issued automatically.'));
    }
}
