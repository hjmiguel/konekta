<?php

namespace Modules\Flight\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Modules\Booking\Models\Booking;
use Modules\Flight\Services\DuffelBookingService;
use Modules\Flight\Services\DuffelClient;
use Modules\Flight\Services\DuffelPricing;
use RuntimeException;

class DuffelFlightController extends Controller
{
    private const PAYMENT_METHODS = [
        'viaja_ja_pague_depois' => 'Viaja Já, Pague Depois',
        'multicaixa_express' => 'Multicaixa Express',
    ];

    private const DEFAULT_PAYMENT_METHOD = 'viaja_ja_pague_depois';
    private const FLEX_DAYS = 3;
    private const FLEX_SEARCHES_PER_MINUTE = 6;
    private const CHECKOUT_DRAFT = 'flight.checkout_draft';
    private DuffelClient $client;
    private DuffelPricing $pricing;
    private DuffelBookingService $bookings;

    public function __construct(DuffelClient $client, DuffelPricing $pricing, DuffelBookingService $bookings)
    {
        $this->client = $client;
        $this->pricing = $pricing;
        $this->bookings = $bookings;
    }

    public function index(Request $request)
    {
        $searchInput = array_filter($request->only([
            'trip_type', 'origin', 'destination', 'departure_date', 'return_date', 'adults', 'children', 'infants', 'cabin_class', 'stops', 'checked_bag',
        ]), 'is_string');
        $legs = $request->query('legs', []);
        $searchInput['legs'] = is_array($legs) ? array_slice($legs, 0, 3) : [];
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
            'searchInput' => $searchInput,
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
        $flexQuote = $request->boolean('flex_quote');
        if ($flexQuote && (!$request->isMethod('get') || !$request->hasValidSignature())) {
            abort(403);
        }
        $requestedAirlines = $request->input('airline', []);
        if (!is_array($requestedAirlines)) {
            $request->merge(['airline' => $requestedAirlines === '' ? [] : [$requestedAirlines]]);
        }
        $validator = Validator::make($request->all(), [
            'stops' => ['nullable', 'in:any,0,1,2'],
            'checked_bag' => ['nullable', 'boolean'],
            'airline' => ['nullable', 'array', 'max:20'],
            'airline.*' => ['regex:/^[A-Z0-9]{2}$/i'],
            'departure_period' => ['nullable', 'in:any,morning,afternoon,evening,night'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'in:cheapest,highest,fastest'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'flex_anchor' => ['nullable', 'date_format:Y-m-d'],
            'trip_type' => ['nullable', 'in:round_trip,one_way,multi_city'],
            'origin' => ['required', 'regex:/\A[A-Z]{3}\z/i'],
            'destination' => ['required', 'regex:/\A[A-Z]{3}\z/i'],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['exclude_if:trip_type,one_way,multi_city', 'required_if:trip_type,round_trip', 'nullable', 'date', 'after_or_equal:departure_date'],
            'legs' => ['exclude_unless:trip_type,multi_city', 'required', 'array', 'list', 'min:1', 'max:3'],
            'legs.*' => ['array:origin,destination,departure_date', 'required'],
            'legs.*.origin' => ['required', 'regex:/\A[A-Z]{3}\z/i'],
            'legs.*.destination' => ['required', 'regex:/\A[A-Z]{3}\z/i'],
            'legs.*.departure_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'adults' => ['required', 'integer', 'min:1', 'max:9'],
            'children' => ['nullable', 'integer', 'min:0', 'max:8'],
            'infants' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cabin_class' => ['required', 'in:economy,premium_economy,business,first'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('flight.search')->withInput()->withErrors($validator);
        }
        $validated = $validator->validated();
        $adults = (int) $validated['adults'];
        $children = (int) ($validated['children'] ?? 0);
        $infants = (int) ($validated['infants'] ?? 0);
        if ($adults + $children + $infants > 9 || $infants > $adults) {
            return redirect()->route('flight.search')->withInput()->withErrors(['adults' => __('Duffel allows up to 9 passengers and one infant per adult.')]);
        }

        $requestedLegs = [
            array_intersect_key($validated, array_flip(['origin', 'destination', 'departure_date'])),
            ...($validated['legs'] ?? []),
        ];
        $slices = [];
        $previousDate = null;
        foreach ($requestedLegs as $index => $leg) {
            $origin = strtoupper($leg['origin']);
            $destination = strtoupper($leg['destination']);
            $fieldPrefix = $index === 0 ? '' : 'legs.'.($index - 1).'.';
            if ($origin === $destination) {
                return redirect()->route('flight.search')->withInput()
                    ->withErrors([$fieldPrefix.'destination' => __('Choose a different destination.')]);
            }
            $date = Carbon::parse($leg['departure_date'])->toDateString();
            if ($previousDate !== null && $date < $previousDate) {
                return redirect()->route('flight.search')->withInput()
                    ->withErrors([$fieldPrefix.'departure_date' => __('Choose a date on or after the previous flight.')]);
            }
            $slices[] = ['origin' => $origin, 'destination' => $destination, 'departure_date' => $date];
            $previousDate = $date;
        }
        if (!empty($validated['return_date'])) {
            $slices[] = [
                'origin' => $slices[0]['destination'],
                'destination' => $slices[0]['origin'],
                'departure_date' => Carbon::parse($validated['return_date'])->toDateString(),
            ];
        }
        if ($request->isMethod('post')) {
            return redirect()->route('flight.duffel.results', $validated, 303);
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
            $result = $flexQuote
                ? $this->flexSearch($cacheKey, $payload)
                : Cache::remember($cacheKey, 300, fn () => $this->client->request('POST', '/air/offer_requests', ['return_offers' => 'true'], $payload));
            if ($result === null) {
                return response()->json(['price' => null], 429);
            }
            $requestData = $result['data'] ?? [];
            $offers = $requestData['offers'] ?? [];
            $rows = [];
            foreach ($offers as $offer) {
                try {
                    if (empty($offer['id']) || empty($offer['expires_at']) || Carbon::parse($offer['expires_at'])->isPast()) {
                        continue;
                    }
                    $offer['konekta_price'] = $this->pricing->quote($offer);
                    $offer['konekta_summary'] = $this->pricing->summary($offer);
                    $rows[$offer['id']] = $offer;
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
            $selectedAirlines = array_values(array_filter(array_map('strtoupper', $validated['airline'] ?? [])));
            if ($selectedAirlines) {
                $rows = array_values(array_filter($rows, function ($offer) use ($selectedAirlines) {
                    foreach ($offer['konekta_summary']['slices'] as $slice) foreach ($slice['carriers'] as $carrier) if (in_array(($carrier['iata_code'] ?? ''), $selectedAirlines, true)) return true;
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
            if ($request->boolean('checked_bag')) {
                $rows = array_filter($rows, fn ($offer) => $offer['konekta_summary']['checked_bag_included']);
            }
            $minPrice = (float) ($validated['min_price'] ?? 0);
            $maxPrice = isset($validated['max_price']) ? (float) $validated['max_price'] : INF;
            $rows = array_filter($rows, fn ($offer) => $offer['konekta_price']['selling_aoa'] >= $minPrice
                && $offer['konekta_price']['selling_aoa'] <= $maxPrice);
            $cheapest = $rows ? min(array_column(array_column($rows, 'konekta_price'), 'selling_aoa')) : null;
            if ($flexQuote) {
                return response()->json(['price' => $cheapest]);
            }
            $sort = $validated['sort'] ?? 'cheapest';
            usort($rows, static function ($a, $b) use ($sort) {
                $price = $a['konekta_price']['selling_aoa'] <=> $b['konekta_price']['selling_aoa'];
                return match ($sort) {
                    'fastest' => ($a['konekta_summary']['duration_minutes'] <=> $b['konekta_summary']['duration_minutes']) ?: $price,
                    'highest' => -$price,
                    default => $price,
                };
            });
            $page = (int) ($validated['page'] ?? 1);
            $results = new LengthAwarePaginator(array_slice($rows, ($page - 1) * 10, 10), count($rows), 10, $page, [
                'path' => route('flight.duffel.results'),
                'query' => $validated,
            ]);

            return view('Flight::frontend.duffel.search', [
                'testMode' => true,
                'popularDestinations' => [],
                'results' => $results,
                'offerRequestId' => $requestData['id'] ?? '',
                'searchInput' => $validated,
                'itinerary' => $slices,
                'airlines' => $airlines,
                'flexDates' => ($validated['trip_type'] ?? null) === 'multi_city'
                    ? []
                    : $this->flexDates($validated, $slices, $cheapest),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Duffel search failed', ['reason' => class_basename($e)]);
            if ($flexQuote) {
                return response()->json(['price' => null], 503);
            }
            return redirect()->route('flight.search')->withInput()->with('error', __('Flight search is temporarily unavailable. Please try again.'));
        }
    }

    private function flexSearch(string $cacheKey, array $payload): ?array
    {
        if (($cached = Cache::get($cacheKey)) !== null) {
            return $cached;
        }

        return Cache::lock($cacheKey.'.flex', 40)->block(2, function () use ($cacheKey, $payload) {
            if (($cached = Cache::get($cacheKey)) !== null) {
                return $cached;
            }
            $limitKey = 'duffel.flex-search';
            $allowed = Cache::lock($limitKey.'.lock', 5)->block(1, function () use ($limitKey) {
                if (RateLimiter::tooManyAttempts($limitKey, self::FLEX_SEARCHES_PER_MINUTE)) {
                    return false;
                }
                RateLimiter::hit($limitKey, 60);
                return true;
            });
            if (!$allowed) {
                return null;
            }

            return Cache::remember($cacheKey, 300, fn () => $this->client->request(
                'POST', '/air/offer_requests', ['return_offers' => 'true'], $payload, retry: false
            ));
        });
    }

    private function flexDates(array $search, array $slices, ?float $cheapest): array
    {
        $departure = Carbon::parse($slices[0]['departure_date']);
        $return = isset($slices[1]) ? Carbon::parse($slices[1]['departure_date']) : null;
        $anchor = isset($search['flex_anchor']) ? Carbon::parse($search['flex_anchor']) : $departure;
        if (abs($anchor->diffInDays($departure)) > self::FLEX_DAYS) {
            $anchor = $departure;
        }
        unset($search['page']);
        $search['flex_anchor'] = $anchor->toDateString();
        $today = now()->toDateString();
        $expiration = now()->addMinutes(10);
        $dates = [];
        for ($day = -self::FLEX_DAYS; $day <= self::FLEX_DAYS; $day++) {
            $date = $anchor->copy()->addDays($day);
            $departureDate = $date->toDateString();
            $shift = (int) $departure->diffInDays($date, false);
            $returnDate = $return?->copy()->addDays($shift)->toDateString();
            $query = array_replace($search, ['departure_date' => $departureDate, 'return_date' => $returnDate]);
            $selected = $shift === 0;
            $available = $departureDate >= $today;
            $dates[] = [
                'departure' => $departureDate,
                'return' => $returnDate,
                'selected' => $selected,
                'past' => !$available,
                'price' => $selected ? $cheapest : null,
                'href' => $available ? route('flight.duffel.results', $query) : null,
                'quote' => $available && !$selected
                    ? URL::temporarySignedRoute('flight.duffel.results', $expiration, $query + ['flex_quote' => 1])
                    : null,
            ];
        }
        return $dates;
    }

    public function bookForm(Request $request, string $offerId)
    {
        try {
            $offerResponse = $this->client->request('GET', '/air/offers/' . rawurlencode($offerId));
            $offer = $offerResponse['data'] ?? [];
            if (!$offer || ($offer['expires_at'] ?? null) && Carbon::parse($offer['expires_at'])->isPast()) {
                return redirect()->route('flight.search')->with('error', __('This flight offer has expired. Search again.'));
            }
            if (!empty($offer['passenger_identity_documents_required'])
                && !in_array('passport', $offer['supported_passenger_identity_document_types'] ?? [], true)) {
                return redirect()->route('flight.search')->with('error', __('This offer requires a document that cannot be entered online.'));
            }
            $offer['konekta_price'] = $this->pricing->quote($offer);
            $profile = $request->user();
            $offerRequestId = (string) $request->query('request_id', '');
            if (!$profile) {
                $request->session()->put('url.intended', $this->checkoutUrl($offerId, $offerRequestId));
            }
            return response()->view('Flight::frontend.duffel.passengers', [
                'offer' => $offer,
                'quote' => $offer['konekta_price'],
                'summary' => $this->pricing->summary($offer),
                'offerRequestId' => $offerRequestId,
                'profile' => $profile,
                'checkoutDraft' => $profile ? $this->checkoutDraft($request, $offerId) : [],
                'paymentOptions' => self::PAYMENT_METHODS,
                'defaultPaymentOption' => self::DEFAULT_PAYMENT_METHOD,
            ])->header('Cache-Control', 'private, no-store');
        } catch (\Throwable $e) {
            return redirect()->route('flight.search')->with('error', __('This flight offer is no longer available. Search again.'));
        }
    }

    public function storeBooking(Request $request)
    {
        if (!$request->user()) {
            $offerId = $request->input('offer_id');
            $offerRequestId = $request->input('offer_request_id', '');
            if (!is_string($offerId) || !preg_match('/\Aoff_[A-Za-z0-9]+\z/', $offerId) || strlen($offerId) > 80) {
                return redirect()->route('flight.search', [], 303);
            }

            return redirect()->to($this->checkoutUrl(
                $offerId,
                is_string($offerRequestId) && strlen($offerRequestId) <= 80 ? $offerRequestId : '',
            ), 303);
        }

        $simulatePayment = $this->canSimulatePayment();
        $validated = $request->validate([
            'offer_id' => ['required', 'string', 'max:80'],
            'offer_request_id' => ['nullable', 'string', 'max:80'],
            'expected_offer_amount' => ['required', 'numeric', 'min:0'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'size:2'],
            'passengers' => ['required', 'array', 'min:1', 'max:9'],
            'passengers.*' => ['array:given_name,family_name,born_on,title,gender,email,phone_number,passport_number,passport_expires_on,passport_issuing_country'],
            'passengers.*.given_name' => ['required', 'string', 'max:100'],
            'passengers.*.family_name' => ['required', 'string', 'max:100'],
            'passengers.*.born_on' => ['required', 'date', 'before:today'],
            'passengers.*.title' => ['required', 'in:mr,mrs,miss,ms,dr'],
            'passengers.*.gender' => ['required', 'in:f,m'],
            'passengers.*.email' => ['nullable', 'email', 'max:255'],
            'passengers.*.phone_number' => ['nullable', 'string', 'max:30'],
            'passengers.*.passport_number' => ['nullable', 'string', 'max:30'],
            'passengers.*.passport_expires_on' => ['nullable', 'date', 'after:today'],
            'passengers.*.passport_issuing_country' => ['nullable', 'string', 'size:2'],
            'accept_terms' => ['accepted'],
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_keys(self::PAYMENT_METHODS))],
        ]);

        foreach ($validated['passengers'] as $index => $passenger) {
            $gender = DuffelBookingService::TITLE_GENDERS[$passenger['title']] ?? null;
            if ($gender && $gender !== $passenger['gender']) {
                throw ValidationException::withMessages([
                    "passengers.$index.gender" => str_starts_with(app()->getLocale(), 'pt')
                        ? 'Seleccione um tratamento compatível com o sexo indicado no documento.'
                        : __('Choose a title consistent with the sex on the travel document.'),
                ]);
            }
        }

        try {
            $fresh = $this->client->request('GET', '/air/offers/' . rawurlencode($validated['offer_id']));
            $offer = $fresh['data'] ?? [];
            if (!$offer || count($offer['passengers'] ?? []) !== count($validated['passengers'])) {
                throw new RuntimeException(__('Passenger count does not match this offer.'));
            }
            if (!empty($offer['passenger_identity_documents_required'])
                && !in_array('passport', $offer['supported_passenger_identity_document_types'] ?? [], true)) {
                throw new RuntimeException(__('This offer requires a document that cannot be entered online.'));
            }
            foreach ($offer['passengers'] as $index => $offerPassenger) {
                if (!empty($offer['passenger_identity_documents_required']) || !empty($offerPassenger['identity_documents_required'])) {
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
                return redirect()->route('flight.duffel.book', ['offerId' => $validated['offer_id'], 'request_id' => $validated['offer_request_id'] ?? null])
                    ->withInput()->with('price_changed', ['old_amount' => $validated['expected_offer_amount'], 'new_quote' => $latest]);
            }

            $passengers = array_map(function (array $passenger) use ($validated): array {
                $passenger['email'] = $passenger['email'] ?? $validated['email'];
                $passenger['phone_number'] = $passenger['phone_number'] ?? $validated['phone'];

                return $passenger;
            }, $validated['passengers']);
            $leadTraveler = reset($passengers);
            $paymentMethod = $validated['payment_method'];
            $booking = $this->bookings->createBooking($offer, $validated['offer_request_id'] ?? '', $passengers, [
                'first_name' => $validated['first_name'] ?? $leadTraveler['given_name'],
                'last_name' => $validated['last_name'] ?? $leadTraveler['family_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'country' => strtoupper($validated['country'] ?? 'AO'),
                'nif' => auth()->user()->nif ?? null,
            ], $paymentMethod);
            if ($request->session()->get(self::CHECKOUT_DRAFT.'.offer_id') === $validated['offer_id']) {
                $request->session()->forget(self::CHECKOUT_DRAFT);
            }

            $booking->addMeta('duffel_payment_method', $paymentMethod);

            if ($paymentMethod === 'viaja_ja_pague_depois') {
                $booking->addMeta('duffel_financing_status', 'pending_review');
                $booking->status = Booking::PROCESSING;
                $booking->save();
                $this->bookings->sendUpdate(
                    $booking,
                    __('Viaja Já, Pague Depois — em análise'),
                    __('Recebemos o seu pedido de financiamento. A emissão do bilhete só avança depois da decisão autorizada e da revalidação da tarifa.')
                );
                return redirect($booking->getDetailUrl())->with('success', __('O seu pedido Viaja Já, Pague Depois está em análise.'));
            }

            if ($simulatePayment) {
                $booking->addMeta('duffel_simulated_payment_method', $paymentMethod);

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

    private function checkoutUrl(string $offerId, string $offerRequestId): string
    {
        return route('flight.duffel.book', [
            'offerId' => $offerId,
            'request_id' => $offerRequestId !== '' ? $offerRequestId : null,
        ]);
    }

    private function checkoutDraft(Request $request, string $offerId): array
    {
        $draft = $request->session()->get(self::CHECKOUT_DRAFT);
        if (!$draft) {
            return [];
        }
        if ($draft['expires_at'] <= now()->timestamp) {
            $request->session()->forget(self::CHECKOUT_DRAFT);
            return [];
        }
        if ($draft['offer_id'] !== $offerId) {
            return [];
        }

        return Crypt::decrypt($draft['data']);
    }

    private function canSimulatePayment(): bool
    {
        return config('services.duffel.mode') === 'test' && (bool) config('services.duffel.simulate_payments');
    }

    public function showSimulatedPayment(Booking $booking)
    {
        abort_unless($this->canSimulatePayment(), 404);
        abort_unless($booking->getMeta('duffel_simulated_payment') === '1' && $booking->getMeta('duffel_flight_order_id'), 404);
        $method = $booking->getMeta('duffel_simulated_payment_method', self::DEFAULT_PAYMENT_METHOD);

        return view('Flight::frontend.duffel.payment-simulation', [
            'booking' => $booking,
            'paymentMethodLabel' => self::PAYMENT_METHODS[$method] ?? self::PAYMENT_METHODS[self::DEFAULT_PAYMENT_METHOD],
        ]);
    }

    public function simulatePayment(Request $request, Booking $booking)
    {
        abort_unless($this->canSimulatePayment(), 404);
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
