@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version')) }}">
@endpush
@section('content')
<main class="duffel-flights container py-5">
    @if($testMode)<div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>@endif
    @include('admin.message')
    <header class="duffel-heading"><h1>{{ __('Find flights') }}</h1><p>{{ __('Search real-time flight offers with Konekta.') }}</p></header>
    <form method="post" action="{{ route('flight.duffel.search') }}" class="duffel-search-form" data-duffel-search>
        @csrf
        <div class="duffel-field"><label for="duffel-origin">{{ __('From') }}</label><input id="duffel-origin" name="origin" value="{{ old('origin','LAD') }}" maxlength="3" autocomplete="off" data-suggest-url="{{ route('flight.duffel.suggestions') }}" required><div class="duffel-suggestions" data-for="duffel-origin"></div></div>
        <div class="duffel-field"><label for="duffel-destination">{{ __('To') }}</label><input id="duffel-destination" name="destination" value="{{ old('destination') }}" maxlength="3" autocomplete="off" data-suggest-url="{{ route('flight.duffel.suggestions') }}" required><div class="duffel-suggestions" data-for="duffel-destination"></div></div>
        <div class="duffel-field"><label for="duffel-departure">{{ __('Departure') }}</label><input type="date" id="duffel-departure" name="departure_date" value="{{ old('departure_date') }}" min="{{ now()->toDateString() }}" required></div>
        <div class="duffel-field duffel-return-field"><label for="duffel-return">{{ __('Return (optional)') }}</label><input type="date" id="duffel-return" name="return_date" value="{{ old('return_date') }}" min="{{ now()->toDateString() }}"></div>
        <div class="duffel-field"><label for="duffel-adults">{{ __('Adults') }}</label><input type="number" id="duffel-adults" name="adults" min="1" max="9" value="{{ old('adults',1) }}" required></div>
        <div class="duffel-field"><label for="duffel-children">{{ __('Children') }}</label><input type="number" id="duffel-children" name="children" min="0" max="8" value="{{ old('children',0) }}"></div>
        <div class="duffel-field"><label for="duffel-infants">{{ __('Infants') }}</label><input type="number" id="duffel-infants" name="infants" min="0" max="8" value="{{ old('infants',0) }}"></div>
        <div class="duffel-field"><label for="duffel-cabin">{{ __('Cabin class') }}</label><select id="duffel-cabin" name="cabin_class"><option value="economy">{{ __('Economy') }}</option><option value="premium_economy">{{ __('Premium economy') }}</option><option value="business">{{ __('Business') }}</option><option value="first">{{ __('First') }}</option></select></div>
        <button class="btn btn-primary duffel-search-button" type="submit">{{ __('Search flights') }}</button>
    </form>

    @if(!$results)
        <section class="duffel-popular"><h2>{{ __('Popular destinations from Luanda') }}</h2><div class="duffel-destination-list">
            @foreach($popularDestinations as $place)<button type="button" class="duffel-destination-chip" data-destination="{{ $place['code'] }}">{{ $place['name'] }} · {{ $place['code'] }}</button>@endforeach
        </div></section>
    @elseif(count($results))
        <section class="duffel-results" aria-live="polite">
            <div class="duffel-results-heading"><h2>{{ __('Available flights') }} <small>{{ count($results) }}</small></h2>
                <form method="post" action="{{ route('flight.duffel.search') }}" class="duffel-filter-form">
                    @csrf
                    <input type="hidden" name="origin" value="{{ $searchPayload['slices'][0]['origin'] }}"><input type="hidden" name="destination" value="{{ $searchPayload['slices'][0]['destination'] }}">
                    <input type="hidden" name="departure_date" value="{{ $searchPayload['slices'][0]['departure_date'] }}">
                    @if(isset($searchPayload['slices'][1]))<input type="hidden" name="return_date" value="{{ $searchPayload['slices'][1]['departure_date'] }}">@endif
                    <input type="hidden" name="adults" value="{{ collect($searchPayload['passengers'])->where('type','adult')->count() }}"><input type="hidden" name="children" value="{{ collect($searchPayload['passengers'])->where('type','child')->count() }}"><input type="hidden" name="infants" value="{{ collect($searchPayload['passengers'])->where('type','infant_without_seat')->count() }}"><input type="hidden" name="cabin_class" value="{{ $searchPayload['cabin_class'] }}">
                    <label>{{ __('Stops') }} <select name="stops"><option value="any">{{ __('Any') }}</option><option value="0" @selected(request('stops')==='0')>{{ __('Direct') }}</option><option value="1" @selected(request('stops')==='1')>{{ __('Up to 1 stop') }}</option><option value="2" @selected(request('stops')==='2')>{{ __('Up to 2 stops') }}</option></select></label>
                    <label>{{ __('Airline') }} <select name="airline"><option value="">{{ __('Any airline') }}</option>@foreach($airlines ?? [] as $code=>$name)<option value="{{ $code }}" @selected(request('airline')===$code)>{{ $name }} ({{ $code }})</option>@endforeach</select></label>
                    <label>{{ __('Departure time') }} <select name="departure_period"><option value="any">{{ __('Any time') }}</option><option value="morning" @selected(request('departure_period')==='morning')>{{ __('Morning') }}</option><option value="afternoon" @selected(request('departure_period')==='afternoon')>{{ __('Afternoon') }}</option><option value="evening" @selected(request('departure_period')==='evening')>{{ __('Evening') }}</option><option value="night" @selected(request('departure_period')==='night')>{{ __('Night') }}</option></select></label>
                    <label>{{ __('Max price (AOA)') }} <input name="max_price" type="number" min="0" step="1000" value="{{ request('max_price') }}" style="width:120px"></label>
                    <label>{{ __('Sort by') }} <select name="sort"><option value="cheapest" @selected(request('sort','cheapest')==='cheapest')>{{ __('Cheapest') }}</option><option value="fastest" @selected(request('sort')==='fastest')>{{ __('Fastest') }}</option></select></label>
                    <button type="submit" class="btn btn-outline-primary">{{ __('Apply') }}</button>
                </form>
            </div>
            @foreach($results as $offer)
                <article class="duffel-offer-card">
                    <div class="duffel-offer-carrier">
                        @php $carrier = $offer['konekta_summary']['slices'][0]['carriers'][0] ?? ($offer['owner'] ?? []); @endphp
                        @if(!empty($carrier['logo_symbol_url']))<img src="{{ $carrier['logo_symbol_url'] }}" alt="{{ $carrier['name'] ?? '' }}" loading="lazy">@else<span class="duffel-carrier-mark">{{ substr($carrier['iata_code'] ?? '✈',0,2) }}</span>@endif
                        <span><strong>{{ $carrier['name'] ?? __('Airline') }}</strong><small>{{ $carrier['iata_code'] ?? '' }}</small></span>
                    </div>
                    <div class="duffel-offer-slices">
                        @foreach($offer['konekta_summary']['slices'] as $slice)
                            <div class="duffel-flight-leg">
                                <div><strong>{{ $slice['origin'] }} → {{ $slice['destination'] }}</strong><small>{{ $slice['departing_at'] ? \Carbon\Carbon::parse($slice['departing_at'])->format('d/m H:i') : '' }} – {{ $slice['arriving_at'] ? \Carbon\Carbon::parse($slice['arriving_at'])->format('d/m H:i') : '' }}</small></div>
                                <span>{{ $slice['stops'] === 0 ? __('Direct') : trans_choice(':count stop|:count stops',$slice['stops'],['count'=>$slice['stops']]) }}</span>
                                <small>{{ app(\Modules\Flight\Services\DuffelPricing::class)->formatDuration($slice['duration'] ?? null) }}</small>
                                @foreach($slice['carriers'] as $segmentCarrier)<small class="duffel-operating-carrier">{{ __('Operated by') }} {{ $segmentCarrier['name'] }}</small>@endforeach
                            </div>
                        @endforeach
                    </div>
                    <div class="duffel-offer-extras">
                        <span>{{ __('Baggage') }}: {{ $offer['konekta_summary']['baggage'] ? implode(', ', $offer['konekta_summary']['baggage']) : __('Check fare conditions') }}</span>
                        <span>{{ __('Changes') }}: {{ $offer['konekta_summary']['changeable'] ? __('Allowed') : __('Not included') }}</span>
                        <span>{{ __('Refund') }}: {{ $offer['konekta_summary']['refundable'] ? __('Allowed') : __('Not included') }}</span>
                        @if($offer['konekta_summary']['expires_at'])<span data-countdown="{{ $offer['konekta_summary']['expires_at'] }}">{{ __('Offer expires') }}: <time>{{ \Carbon\Carbon::parse($offer['konekta_summary']['expires_at'])->diffForHumans() }}</time></span>@endif
                    </div>
                    <div class="duffel-offer-buy"><strong>Kz {{ number_format($offer['konekta_price']['selling_aoa'],0,',','.') }}</strong><small>{{ __('Total for :count passengers', ['count'=>count($offer['passengers'] ?? [])]) }}</small>
                        <a class="btn btn-primary" href="{{ route('flight.duffel.book',['offerId'=>$offer['id'],'request_id'=>$offerRequestId]) }}">{{ __('Select flight') }}</a>
                    </div>
                </article>
            @endforeach
        </section>
    @elseif($results)
        <p class="alert alert-info">{{ __('No flight offers found for those dates. Try another date or destination.') }}</p>
    @endif
</main>
@endsection
@push('js')
<script src="{{ asset('module/flight/js/duffel.js?_ver='.config('app.asset_version')) }}" defer></script>
@endpush
