@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css') }}?v={{ config('app.asset_version') }}-results-2">
    @if($results === null)
        <style>
            .duffel-flights.kn-flight-search-page { max-width: none; }
            .kn-flight-search-page .duffel-heading { margin-bottom: 24px !important; }
            .bc-form-search-all.bc-form-search-slider.kn-flight-page-search { min-height: 0; padding: 0 !important; background: none; }
            .kn-flight-page-search .g-form-control, .kn-flight-page-search .nav-tabs { margin-top: 0 !important; }
        </style>
    @endif
@endpush
@section('content')
<main class="duffel-flights py-5 {{ $results === null ? 'kn-flight-search-page' : 'container' }}">
    @if($results === null)
        <div class="container">
            @include('admin.message')
            <header class="duffel-heading">
                <h1>{{ __('Find flights') }}</h1>
                <p>{{ __('Search real-time flight offers with Konekta.') }}</p>
            </header>
            <div class="page-template-content">
                <div class="bc-form-search-all bc-form-search-slider kn-flight-page-search">
                    @php
                        $tabSearch = [
                            'service_types' => ['flight', 'visa'],
                            'flightSearchInput' => $searchInput,
                            'showFlightTestNotice' => $testMode,
                            'hide_form_search' => false,
                            'modelBlock' => [
                                'title_for_flight' => __('Flights'),
                                'title_for_visa' => app()->getLocale() === 'pt' ? 'Vistos' : __('Visas'),
                            ],
                        ];
                    @endphp
                    @include('Template::frontend.blocks.form-search-all-service.form-search', $tabSearch)
                </div>
            </div>

            <section class="duffel-popular">
                <h2>{{ __('Popular destinations from Luanda') }}</h2>
                <div class="duffel-destination-list">
                    @foreach($popularDestinations as $place)
                        <button type="button" class="duffel-destination-chip" data-destination="{{ $place['code'] }}">{{ $place['name'] }} · {{ $place['code'] }}</button>
                    @endforeach
                </div>
            </section>
        </div>
    @else
        @if($testMode)<div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>@endif
        @include('admin.message')
        @php
            $journey = \Illuminate\Support\Arr::only($searchInput, [
                'trip_type', 'origin', 'destination', 'departure_date', 'return_date', 'legs',
                'adults', 'children', 'infants', 'cabin_class', 'flex_anchor',
            ]);
            $routeLabel = implode(' / ', array_map(fn ($leg) => $leg['origin'].' → '.$leg['destination'], $itinerary));
            $dateLabel = implode(' · ', array_map(fn ($leg) => \Carbon\Carbon::parse($leg['departure_date'])->locale(app()->getLocale())->translatedFormat('d M Y'), $itinerary));
            $pricing = app(\Modules\Flight\Services\DuffelPricing::class);
            $cabinLabels = ['economy' => __('Economy'), 'premium_economy' => __('Premium economy'), 'business' => __('Business'), 'first' => __('First')];
        @endphp
        <header class="kn-results-route">
            <div>
                <h1>{{ $routeLabel }}</h1>
                <p>{{ $dateLabel }} · {{ $cabinLabels[$searchInput['cabin_class']] }}</p>
            </div>
            <details class="kn-results-edit">
                <summary>{{ __('Change search') }}</summary>
                @include('Flight::frontend.duffel.search-form')
            </details>
        </header>

        @if(!empty($flexDates))
            @includeIf('Flight::frontend.duffel.flexible-dates')
        @endif

        <div class="kn-results-grid">
            <aside class="kn-results-sidebar">
                <details open>
                    <summary>{{ __('Filters') }}</summary>
                    <form id="kn-results-filters" method="get" action="{{ route('flight.duffel.results') }}">
                        @foreach(\Illuminate\Support\Arr::dot($journey) as $key => $value)
                            @if(is_scalar($value))
                                <input type="hidden" name="{{ preg_replace('/\.([^.]+)/', '[$1]', $key) }}" value="{{ $value }}">
                            @endif
                        @endforeach

                        <fieldset class="kn-results-stops">
                            <legend>{{ __('Stops') }}</legend>
                            @foreach(['any' => __('Any'), 0 => __('Direct'), 1 => __('Up to 1 stop'), 2 => __('Up to 2 stops')] as $value => $label)
                                <label><input type="radio" name="stops" value="{{ $value }}" @checked((string) $value === request('stops', 'any'))> {{ $label }}</label>
                            @endforeach
                        </fieldset>
                    <fieldset class="duffel-airline-filter">
                        <legend>{{ __('Airlines') }}</legend>
                        @php $selectedAirlines = array_filter((array) request('airline', [])); @endphp
                        <p class="duffel-airline-help">{{ __('Select one or more airlines') }}</p>
                        @foreach($airlines ?? [] as $code=>$name)
                            <label class="duffel-airline-option">
                                <input type="checkbox" name="airline[]" value="{{ $code }}" @checked(in_array($code, $selectedAirlines, true))>
                                <img src="https://assets.duffel.com/img/airlines/for-light-background/full-color-logo/{{ $code }}.svg" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.hidden=true">
                                <span>{{ $name }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                        <label>
                            {{ __('Departure time') }}
                            <select name="departure_period">
                                @foreach(['any' => __('Any time'), 'morning' => __('Morning'), 'afternoon' => __('Afternoon'), 'evening' => __('Evening'), 'night' => __('Night')] as $value => $label)
                                    <option value="{{ $value }}" @selected(request('departure_period', 'any') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    @php
                        $priceFloor = 0;
                        $priceCeiling = 2000000;
                        $selectedMinPrice = max($priceFloor, min((int) request('min_price', $priceFloor), $priceCeiling));
                        $selectedMaxPrice = max($selectedMinPrice, min((int) request('max_price', $priceCeiling), $priceCeiling));
                    @endphp
                    <fieldset class="duffel-price-filter" data-price-range data-floor="{{ $priceFloor }}" data-ceiling="{{ $priceCeiling }}">
                        <legend>{{ __('Price range') }}</legend>
                        <div class="duffel-price-values"><output data-price-min-label></output><output data-price-max-label></output></div>
                        <div class="duffel-range-sliders">
                            <input type="range" min="{{ $priceFloor }}" max="{{ $priceCeiling }}" step="1000" value="{{ $selectedMinPrice }}" aria-label="{{ __('Min price (AOA)') }}" data-price-min>
                            <input type="range" min="{{ $priceFloor }}" max="{{ $priceCeiling }}" step="1000" value="{{ $selectedMaxPrice }}" aria-label="{{ __('Max price (AOA)') }}" data-price-max>
                        </div>
                        <input name="min_price" type="hidden" value="{{ $selectedMinPrice }}" data-price-min-input>
                        <input name="max_price" type="hidden" value="{{ $selectedMaxPrice }}" data-price-max-input>
                    </fieldset>
                        <label class="kn-results-checkbox"><input name="checked_bag" type="checkbox" value="1" @checked(request()->boolean('checked_bag'))> {{ __('Checked baggage included') }}</label>
                        <div class="kn-results-filter-actions">
                            <button type="submit" class="btn btn-primary">{{ __('Apply') }}</button>
                            <a href="{{ route('flight.duffel.results', $journey) }}">{{ __('Reset') }}</a>
                        </div>
                    </form>
                </details>
            </aside>

            <section class="kn-results-list" aria-labelledby="kn-results-title">
                <header class="kn-results-list-heading">
                    <h2 id="kn-results-title">{{ __('Available flights') }} <span>{{ $results->total() }}</span></h2>
                    <div class="kn-results-sort">
                        <label for="kn-results-order">{{ __('Sort by') }}</label>
                        <select id="kn-results-order" name="sort" form="kn-results-filters">
                            <option value="cheapest" @selected(request('sort', 'cheapest') === 'cheapest')>{{ __('Cheapest') }}</option>
                            <option value="fastest" @selected(request('sort') === 'fastest')>{{ __('Fastest') }}</option>
                            <option value="highest" @selected(request('sort') === 'highest')>{{ __('Highest price') }}</option>
                        </select>
                        <button class="btn btn-outline-primary" type="submit" form="kn-results-filters">{{ __('Apply') }}</button>
                    </div>
                </header>
                @forelse($results as $offer)
                    @php
                        $summary = $offer['konekta_summary'];
                        $carrier = $summary['slices'][0]['carriers'][0] ?? ($offer['owner'] ?? []);
                        $logo = $carrier['logo_symbol_url'] ?? '';
                    @endphp
                    <article class="kn-results-card">
                        <div class="duffel-offer-carrier kn-results-carrier">
                            @if(str_starts_with($logo, 'https://assets.duffel.com/img/airlines/'))
                                <img src="{{ $logo }}" alt="" loading="lazy" referrerpolicy="no-referrer" data-carrier-logo>
                            @endif
                            <span class="duffel-carrier-mark" data-carrier-fallback aria-hidden="true">{{ substr($carrier['iata_code'] ?? '✈', 0, 3) }}</span>
                            <strong>{{ $carrier['name'] ?? __('Airline') }}</strong>
                        </div>

                        <div class="kn-results-timelines">
                            @foreach($summary['slices'] as $slice)
                                @php
                                    $departure = $slice['departing_at'] ? \Carbon\Carbon::parse($slice['departing_at']) : null;
                                    $arrival = $slice['arriving_at'] ? \Carbon\Carbon::parse($slice['arriving_at']) : null;
                                @endphp
                                <div class="kn-results-timeline">
                                    <div class="kn-results-endpoint">
                                        <strong>{{ $departure?->format('H:i') ?? __('N/A') }}</strong>
                                        <span>{{ $slice['origin'] }}</span>
                                        <small>{{ $departure?->format('d/m') }}</small>
                                    </div>
                                    <div class="kn-results-duration">
                                        <span>{{ $pricing->formatDuration($slice['duration']) }}</span>
                                        <span class="kn-results-track" aria-hidden="true"></span>
                                        <small>{{ $slice['stops'] === 0 ? __('Direct') : trans_choice(':count stop|:count stops', $slice['stops'], ['count' => $slice['stops']]) }}</small>
                                    </div>
                                    <div class="kn-results-endpoint">
                                        <strong>{{ $arrival?->format('H:i') ?? __('N/A') }}</strong>
                                        <span>{{ $slice['destination'] }}</span>
                                        <small>{{ $arrival?->format('d/m') }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="kn-results-fare">
                            <strong>{{ $pricing->formatAoa($offer['konekta_price']['selling_aoa']) }}</strong>
                            <small>{{ __('Total for :count passengers', ['count' => count($offer['passengers'] ?? [])]) }}</small>
                            <a class="btn btn-primary" href="{{ route('flight.duffel.book', ['offerId' => $offer['id'], 'request_id' => $offerRequestId]) }}">{{ __('Select flight') }}</a>
                        </div>

                        <details class="kn-results-details">
                            <summary>{{ __('Details') }}</summary>
                            @foreach($summary['slices'] as $slice)
                                <section class="kn-results-segments">
                                    <h3>{{ $slice['origin'] }} → {{ $slice['destination'] }}</h3>
                                    <ol>
                                        @foreach($slice['segments'] as $segment)
                                            @php
                                                $airline = $segment['marketing_carrier'] ?? [];
                                                $operator = $segment['operating_carrier']['name'] ?? null;
                                            @endphp
                                            <li>
                                                <strong>{{ $segment['origin']['iata_code'] ?? '' }} → {{ $segment['destination']['iata_code'] ?? '' }}</strong>
                                                <span>{{ $airline['name'] ?? $operator ?? '' }} {{ $airline['iata_code'] ?? '' }}{{ $segment['marketing_carrier_flight_number'] ?? '' }}</span>
                                                @if($operator && $operator !== ($airline['name'] ?? null))
                                                    <span>{{ __('Operated by') }} {{ $operator }}</span>
                                                @endif
                                                @if(!empty($segment['departing_at']) && !empty($segment['arriving_at']))
                                                    <span>{{ \Carbon\Carbon::parse($segment['departing_at'])->format('d/m H:i') }} → {{ \Carbon\Carbon::parse($segment['arriving_at'])->format('d/m H:i') }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                    <p>{{ __('Carry-on baggage') }} · {{ $slice['carry_on_bags'] ?: __('Check fare conditions') }}<br>
                                        {{ __('Checked baggage') }} · {{ $slice['checked_bags'] ?: __('Check fare conditions') }}</p>
                                </section>
                            @endforeach
                            <div class="kn-results-conditions">
                                @foreach(['change_conditions' => __('Changes'), 'refund_conditions' => __('Refund')] as $key => $label)
                                    @php $rule = $summary[$key]; @endphp
                                    <span>{{ $label }} · {{ !isset($rule['allowed']) ? __('Check fare conditions') : ($rule['allowed'] ? __('Allowed') : __('Not allowed')) }}
                                        @if(!empty($rule['allowed']) && isset($rule['penalty_amount'], $rule['penalty_currency']))
                                            · {{ $rule['penalty_amount'] }} {{ $rule['penalty_currency'] }}
                                        @endif
                                    </span>
                                @endforeach
                                @if($summary['expires_at'])
                                    <span data-countdown="{{ $summary['expires_at'] }}">{{ __('Offer expires') }} · <time>{{ \Carbon\Carbon::parse($summary['expires_at'])->diffForHumans() }}</time></span>
                                @endif
                            </div>
                        </details>
                    </article>
                @empty
                    <p class="kn-results-empty">{{ __('No flight offers found for those dates. Try another date or destination.') }}</p>
                @endforelse

                @if($results->hasPages())
                    <nav class="kn-results-pagination" aria-label="{{ __('Results pages') }}">
                        @if($results->previousPageUrl())<a class="btn btn-outline-primary" href="{{ $results->previousPageUrl() }}">{{ __('Previous') }}</a>@endif
                        <span>{{ __('Page :page', ['page' => $results->currentPage()]) }}</span>
                        @if($results->nextPageUrl())<a class="btn btn-outline-primary" href="{{ $results->nextPageUrl() }}">{{ __('Next') }}</a>@endif
                    </nav>
                @endif
            </section>
        </div>
    @endif
</main>
@endsection
@push('js')
<script src="{{ asset('module/flight/js/duffel.js?_ver='.config('app.asset_version')) }}" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-price-range]').forEach(function (range) {
    var min = range.querySelector('[data-price-min]'), max = range.querySelector('[data-price-max]');
    var minInput = range.querySelector('[data-price-min-input]'), maxInput = range.querySelector('[data-price-max-input]');
    var minLabel = range.querySelector('[data-price-min-label]'), maxLabel = range.querySelector('[data-price-max-label]');
    var format = function (value) { return new Intl.NumberFormat('pt-AO').format(value) + ' Kz'; };
    var render = function () {
      if (+min.value > +max.value) { if (document.activeElement === min) max.value = min.value; else min.value = max.value; }
      minInput.value = min.value; maxInput.value = max.value;
      minLabel.textContent = format(min.value); maxLabel.textContent = format(max.value);
      range.style.setProperty('--range-start', ((min.value - min.min) / (min.max - min.min)) * 100 + '%');
      range.style.setProperty('--range-end', ((max.value - max.min) / (max.max - max.min)) * 100 + '%');
    };
    min.addEventListener('input', render); max.addEventListener('input', render); render();
  });
});
</script>
@endpush
