@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version')) }}">
@endpush
@section('content')
<main class="duffel-flights container py-5">
    @if($testMode)<div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>@endif
    @include('admin.message')
    @if($results === null)
    <header class="duffel-heading"><h1>{{ __('Find flights') }}</h1><p>{{ __('Search real-time flight offers with Konekta.') }}</p></header>
    <form method="get" action="{{ route('flight.duffel.results') }}" class="duffel-search-form" data-duffel-search>
        <div class="duffel-field"><label for="duffel-origin">{{ __('From') }}</label><input id="duffel-origin" name="origin" value="{{ old('origin', $searchInput['origin'] ?? 'LAD') }}" maxlength="80" autocomplete="off" placeholder="{{ __('City or airport') }}" data-suggest-url="{{ route('flight.duffel.suggestions') }}" required><div class="duffel-suggestions" data-for="duffel-origin"></div></div>
        <button type="button" class="btn btn-outline-primary" data-swap-airports aria-label="{{ __('Swap airports') }}">⇄</button>
        <div class="duffel-field"><label for="duffel-destination">{{ __('To') }}</label><input id="duffel-destination" name="destination" value="{{ old('destination', $searchInput['destination'] ?? '') }}" maxlength="80" autocomplete="off" placeholder="{{ __('City or airport') }}" data-suggest-url="{{ route('flight.duffel.suggestions') }}" required><div class="duffel-suggestions" data-for="duffel-destination"></div></div>
        <div class="duffel-field"><label for="duffel-departure">{{ __('Departure') }}</label><input type="date" id="duffel-departure" name="departure_date" value="{{ old('departure_date', $searchInput['departure_date'] ?? '') }}" min="{{ now()->toDateString() }}" required></div>
        <div class="duffel-field duffel-return-field"><label for="duffel-return">{{ __('Return (optional)') }}</label><input type="date" id="duffel-return" name="return_date" value="{{ old('return_date', $searchInput['return_date'] ?? '') }}" min="{{ now()->toDateString() }}"></div>
        <details style="grid-column:1/-1"><summary>{{ __('Travelers and cabin class') }}</summary><div class="duffel-passenger-fields">
        <div class="duffel-field"><label for="duffel-adults">{{ __('Adults') }}</label><input type="number" id="duffel-adults" name="adults" min="1" max="9" value="{{ old('adults', $searchInput['adults'] ?? 1) }}" required></div>
        <div class="duffel-field"><label for="duffel-children">{{ __('Children') }}</label><input type="number" id="duffel-children" name="children" min="0" max="8" value="{{ old('children', $searchInput['children'] ?? 0) }}"></div>
        <div class="duffel-field"><label for="duffel-infants">{{ __('Infants') }}</label><input type="number" id="duffel-infants" name="infants" min="0" max="8" value="{{ old('infants', $searchInput['infants'] ?? 0) }}"></div>
        <div class="duffel-field"><label for="duffel-cabin">{{ __('Cabin class') }}</label><select id="duffel-cabin" name="cabin_class"><option value="economy" @selected(old('cabin_class', $searchInput['cabin_class'] ?? 'economy') === 'economy')>{{ __('Economy') }}</option><option value="premium_economy" @selected(old('cabin_class', $searchInput['cabin_class'] ?? 'economy') === 'premium_economy')>{{ __('Premium economy') }}</option><option value="business" @selected(old('cabin_class', $searchInput['cabin_class'] ?? 'economy') === 'business')>{{ __('Business') }}</option><option value="first" @selected(old('cabin_class', $searchInput['cabin_class'] ?? 'economy') === 'first')>{{ __('First') }}</option></select></div>
        </div></details>
        <label><input name="stops" type="checkbox" value="0" @checked((string) old('stops', $searchInput['stops'] ?? 'any') === '0')> {{ __('Direct flights') }}</label>
        <label><input name="checked_bag" type="checkbox" value="1" @checked(old('checked_bag', $searchInput['checked_bag'] ?? false))> {{ __('Checked baggage included') }}</label>
        <button class="btn btn-primary duffel-search-button" type="submit">{{ __('Search flights') }}</button>
    </form>

        <section class="duffel-popular"><h2>{{ __('Popular destinations from Luanda') }}</h2><div class="duffel-destination-list">
            @foreach($popularDestinations as $place)<button type="button" class="duffel-destination-chip" data-destination="{{ $place['code'] }}">{{ $place['name'] }} · {{ $place['code'] }}</button>@endforeach
        </div></section>
    @else
        <header class="duffel-heading">
            <h1>{{ $searchInput['origin'] }} → {{ $searchInput['destination'] }}</h1>
            <p>{{ $searchInput['departure_date'] }}{{ !empty($searchInput['return_date']) ? ' – '.$searchInput['return_date'] : '' }}</p>
            <a href="{{ route('flight.search', collect($searchInput)->except('page')->all()) }}">{{ __('Change search') }}</a>
        </header>
        <section class="duffel-results" aria-live="polite">
            <div class="duffel-results-heading"><h2>{{ __('Available flights') }} <small>{{ $results->total() }}</small></h2>
                <form method="get" action="{{ route('flight.duffel.results') }}" class="duffel-filter-form">
                    <input type="hidden" name="origin" value="{{ $searchPayload['slices'][0]['origin'] }}"><input type="hidden" name="destination" value="{{ $searchPayload['slices'][0]['destination'] }}">
                    <input type="hidden" name="departure_date" value="{{ $searchPayload['slices'][0]['departure_date'] }}">
                    @if(isset($searchPayload['slices'][1]))<input type="hidden" name="return_date" value="{{ $searchPayload['slices'][1]['departure_date'] }}">@endif
                    <input type="hidden" name="adults" value="{{ collect($searchPayload['passengers'])->where('type','adult')->count() }}"><input type="hidden" name="children" value="{{ collect($searchPayload['passengers'])->where('type','child')->count() }}"><input type="hidden" name="infants" value="{{ collect($searchPayload['passengers'])->where('type','infant_without_seat')->count() }}"><input type="hidden" name="cabin_class" value="{{ $searchPayload['cabin_class'] }}">
                    <label>{{ __('Stops') }} <select name="stops"><option value="any">{{ __('Any') }}</option><option value="0" @selected(request('stops')==='0')>{{ __('Direct') }}</option><option value="1" @selected(request('stops')==='1')>{{ __('Up to 1 stop') }}</option><option value="2" @selected(request('stops')==='2')>{{ __('Up to 2 stops') }}</option></select></label>
                    <label>{{ __('Airline') }} <select name="airline"><option value="">{{ __('Any airline') }}</option>@foreach($airlines ?? [] as $code=>$name)<option value="{{ $code }}" @selected(request('airline')===$code)>{{ $name }} ({{ $code }})</option>@endforeach</select></label>
                    <label>{{ __('Departure time') }} <select name="departure_period"><option value="any">{{ __('Any time') }}</option><option value="morning" @selected(request('departure_period')==='morning')>{{ __('Morning') }}</option><option value="afternoon" @selected(request('departure_period')==='afternoon')>{{ __('Afternoon') }}</option><option value="evening" @selected(request('departure_period')==='evening')>{{ __('Evening') }}</option><option value="night" @selected(request('departure_period')==='night')>{{ __('Night') }}</option></select></label>
                    <label><input name="checked_bag" type="checkbox" value="1" @checked(request()->boolean('checked_bag'))> {{ __('Checked baggage included') }}</label>
                    <label>{{ __('Min price (AOA)') }} <input name="min_price" type="number" min="0" step="any" value="{{ request('min_price') }}"></label>
                    <label>{{ __('Max price (AOA)') }} <input name="max_price" type="number" min="0" step="any" value="{{ request('max_price') }}" style="width:120px"></label>
                    <label>{{ __('Sort by') }} <select name="sort"><option value="cheapest" @selected(request('sort','cheapest')==='cheapest')>{{ __('Cheapest') }}</option><option value="highest" @selected(request('sort')==='highest')>{{ __('Highest price') }}</option><option value="fastest" @selected(request('sort')==='fastest')>{{ __('Fastest') }}</option></select></label>
                    <button type="submit" class="btn btn-outline-primary">{{ __('Apply') }}</button>
                </form>
            </div>
            @forelse($results as $offer)
                <article class="duffel-offer-card">
                    <div class="duffel-offer-carrier">
                        @php $carrier = $offer['konekta_summary']['slices'][0]['carriers'][0] ?? ($offer['owner'] ?? []); @endphp
                        @if(str_starts_with($carrier['logo_symbol_url'] ?? '', 'https://assets.duffel.com/img/airlines/'))
                            <img src="{{ $carrier['logo_symbol_url'] }}" alt="" loading="lazy" referrerpolicy="no-referrer" data-carrier-logo>
                        @endif
                        <span class="duffel-carrier-mark" data-carrier-fallback>{{ substr($carrier['iata_code'] ?? '✈',0,3) }}</span>
                        <span><strong>{{ $carrier['name'] ?? __('Airline') }}</strong><small>{{ $carrier['iata_code'] ?? '' }}</small></span>
                    </div>
                    <div class="duffel-offer-slices">
                        @foreach($offer['konekta_summary']['slices'] as $slice)
                            <div class="duffel-flight-leg">
                                <div><strong>{{ $slice['origin'] }} → {{ $slice['destination'] }}</strong><small>{{ $slice['departing_at'] ? \Carbon\Carbon::parse($slice['departing_at'])->format('d/m H:i') : '' }} – {{ $slice['arriving_at'] ? \Carbon\Carbon::parse($slice['arriving_at'])->format('d/m H:i') : '' }}</small></div>
                                <span>{{ $slice['stops'] === 0 ? __('Direct') : trans_choice(':count stop|:count stops',$slice['stops'],['count'=>$slice['stops']]) }}</span>
                                <small>{{ app(\Modules\Flight\Services\DuffelPricing::class)->formatDuration($slice['duration'] ?? null) }}</small>
                                <small>{{ __('Carry-on baggage') }}: {{ $slice['carry_on_bags'] ?: __('Check fare conditions') }} · {{ __('Checked baggage') }}: {{ $slice['checked_bags'] ?: __('Check fare conditions') }}</small>
                                @foreach($slice['carriers'] as $segmentCarrier)<small class="duffel-operating-carrier">{{ __('Operated by') }} {{ $segmentCarrier['name'] }}</small>@endforeach
                            </div>
                        @endforeach
                    </div>
                    <div class="duffel-offer-extras">
                        @foreach(['change_conditions' => __('Changes'), 'refund_conditions' => __('Refund')] as $ruleKey => $ruleLabel)
                            @php $rule = $offer['konekta_summary'][$ruleKey]; @endphp
                            <span>{{ $ruleLabel }}: {{ !isset($rule['allowed']) ? __('Check fare conditions') : ($rule['allowed'] ? __('Allowed') : __('Not allowed')) }}
                                @if(!empty($rule['allowed']) && isset($rule['penalty_amount'], $rule['penalty_currency']))
                                    · {{ $rule['penalty_amount'] }} {{ $rule['penalty_currency'] }}
                                @endif
                            </span>
                        @endforeach
                        @if($offer['konekta_summary']['expires_at'])<span data-countdown="{{ $offer['konekta_summary']['expires_at'] }}">{{ __('Offer expires') }}: <time>{{ \Carbon\Carbon::parse($offer['konekta_summary']['expires_at'])->diffForHumans() }}</time></span>@endif
                    </div>
                    <div class="duffel-offer-buy"><strong>Kz {{ number_format($offer['konekta_price']['selling_aoa'],0,',','.') }}</strong><small>{{ __('Total for :count passengers', ['count'=>count($offer['passengers'] ?? [])]) }}</small>
                        <a class="btn btn-primary" href="{{ route('flight.duffel.book',['offerId'=>$offer['id'],'request_id'=>$offerRequestId]) }}">{{ __('Select flight') }}</a>
                    </div>
                </article>
            @empty
                <p class="alert alert-info">{{ __('No flight offers found for those dates. Try another date or destination.') }}</p>
            @endforelse
            @if($results->hasPages())
                <nav aria-label="{{ __('Results pages') }}" class="d-flex gap-3 align-items-center mt-4">
                    @if($results->previousPageUrl())<a class="btn btn-outline-primary" href="{{ $results->previousPageUrl() }}">{{ __('Previous') }}</a>@endif
                    <span>{{ __('Page :page', ['page' => $results->currentPage()]) }}</span>
                    @if($results->nextPageUrl())<a class="btn btn-outline-primary" href="{{ $results->nextPageUrl() }}">{{ __('Next') }}</a>@endif
                </nav>
            @endif
        </section>
    @endif
</main>
@endsection
@push('js')
<script src="{{ asset('module/flight/js/duffel.js?_ver='.config('app.asset_version')) }}" defer></script>
@endpush
