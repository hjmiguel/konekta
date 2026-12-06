@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version').'&checkout=1') }}">
@endpush
@section('content')
<main class="duffel-flights kn-checkout container py-5">
    <div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>
    @include('admin.message')
    <header class="kn-checkout-header">
        <div>
            <a href="{{ route('flight.search') }}" class="kn-checkout-back">‹ {{ __('Search flights') }}</a>
            <h1>{{ __('Passenger details') }}</h1>
        </div>
        <span class="kn-checkout-rail-price">Kz {{ number_format($quote['selling_aoa'], 0, ',', '.') }}</span>
    </header>
    @if(session('price_changed'))
        <p class="alert alert-warning" role="alert">{{ __('The flight price changed. Review the updated total before continuing.') }} <strong>Kz {{ number_format($quote['selling_aoa'], 0, ',', '.') }}</strong></p>
    @endif

    <div class="kn-checkout-grid">
    <form method="post" action="{{ route('flight.duffel.book.store') }}" class="duffel-passenger-form kn-checkout-form" data-passenger-wizard>
        <div class="kn-checkout-progress">
            <ol>
                <li data-phase-label="contact">{{ __('Contact') }}</li>
                <li data-phase-label="travelers">{{ __('Passenger details') }}</li>
                <li data-phase-label="review">{{ __('Confirm') }}</li>
            </ol>
            <span data-step-progress aria-live="polite"></span>
        </div>
        @csrf
        <input type="hidden" name="offer_id" value="{{ $offer['id'] }}">
        <input type="hidden" name="offer_request_id" value="{{ $offerRequestId }}">
        <input type="hidden" name="expected_offer_amount" value="{{ $quote['offer_amount'] }}">
        <section class="duffel-contact-fields kn-checkout-panel" data-passenger-step data-checkout-phase="contact">
            <h2>{{ __('Booking contact') }}</h2>
            <label>{{ __('First name') }}<input name="first_name" autocomplete="given-name" value="{{ old('first_name',$profile->first_name ?? '') }}" required></label>
            <label>{{ __('Last name') }}<input name="last_name" autocomplete="family-name" value="{{ old('last_name',$profile->last_name ?? '') }}" required></label>
            <label>{{ __('Email') }}<input type="email" name="email" autocomplete="email" value="{{ old('email',$profile->email ?? '') }}" required></label>
            <label>{{ __('Phone') }}<input type="tel" name="phone" autocomplete="tel" value="{{ old('phone',$profile->phone ?? '') }}" required></label>
            <label>{{ __('Country code') }}<input name="country" value="{{ old('country',$profile->country ?? 'AO') }}" minlength="2" maxlength="2" required></label>
        </section>
        @foreach($offer['passengers'] ?? [] as $index => $offerPassenger)
            <section class="duffel-passenger-card kn-checkout-panel" data-passenger-step data-checkout-phase="travelers">
                <h2>{{ __('Passenger :number', ['number'=>$index+1]) }} <small>{{ __(ucfirst(str_replace('_',' ',$offerPassenger['type'] ?? 'adult'))) }}</small></h2>
                <div class="duffel-passenger-fields">
                    <label>{{ __('Given name (as in passport)') }}<input name="passengers[{{ $index }}][given_name]" value="{{ old("passengers.$index.given_name", $index === 0 ? ($profile->first_name ?? '') : '') }}" autocomplete="given-name" required></label>
                    <label>{{ __('Family name (as in passport)') }}<input name="passengers[{{ $index }}][family_name]" value="{{ old("passengers.$index.family_name", $index === 0 ? ($profile->last_name ?? '') : '') }}" autocomplete="family-name" required></label>
                    <label>{{ __('Date of birth') }}<input type="date" name="passengers[{{ $index }}][born_on]" value="{{ old("passengers.$index.born_on", $index === 0 ? ($profile->birthday ?? '') : '') }}" required></label>
                    <label>{{ __('Title') }}<select name="passengers[{{ $index }}][title]" required><option value="">{{ __('Select') }}</option><option value="mr" @selected(old("passengers.$index.title")==='mr')>{{ __('Mr') }}</option><option value="mrs" @selected(old("passengers.$index.title")==='mrs')>{{ __('Mrs') }}</option><option value="miss" @selected(old("passengers.$index.title")==='miss')>{{ __('Miss') }}</option><option value="ms" @selected(old("passengers.$index.title")==='ms')>{{ __('Ms') }}</option><option value="dr" @selected(old("passengers.$index.title")==='dr')>{{ __('Dr') }}</option></select></label>
                    <label>{{ __('Gender') }}<select name="passengers[{{ $index }}][gender]" required><option value="">{{ __('Select') }}</option><option value="f" @selected(old("passengers.$index.gender")==='f')>{{ __('Female') }}</option><option value="m" @selected(old("passengers.$index.gender")==='m')>{{ __('Male') }}</option></select></label>
                    <label>{{ __('Email') }}<input type="email" name="passengers[{{ $index }}][email]" value="{{ old("passengers.$index.email", $index === 0 ? ($profile->email ?? '') : '') }}" required></label>
                    <label>{{ __('Phone') }}<input type="tel" name="passengers[{{ $index }}][phone_number]" value="{{ old("passengers.$index.phone_number", $index === 0 ? ($profile->phone ?? '') : '') }}" required></label>
                    @if(!empty($offer['passenger_identity_documents_required']) || !empty($offerPassenger['identity_documents_required']))
                        <label>{{ __('Passport number') }}<input name="passengers[{{ $index }}][passport_number]" value="{{ old("passengers.$index.passport_number") }}" required></label>
                        <label>{{ __('Passport expiry') }}<input type="date" name="passengers[{{ $index }}][passport_expires_on]" value="{{ old("passengers.$index.passport_expires_on") }}" required></label>
                        <label>{{ __('Passport issuing country') }}<input name="passengers[{{ $index }}][passport_issuing_country]" value="{{ old("passengers.$index.passport_issuing_country") }}" minlength="2" maxlength="2" required></label>
                    @endif
                </div>
            </section>
        @endforeach
        <section class="kn-checkout-panel" data-passenger-step data-passenger-review data-checkout-phase="review">
            <h2>{{ __('Confirm') }}</h2>
            <ul class="kn-checkout-review" data-review-travelers></ul>
            <section class="kn-checkout-method" aria-labelledby="kn-booking-method">
                <i class="fa fa-credit-card" aria-hidden="true"></i>
                <div>
                    <h3 id="kn-booking-method">{{ __('Payment method') }} · Multicaixa</h3>
                    @if(config('services.duffel.simulate_payments'))
                        <p>{{ __('This button simulates the Multicaixa payment callback. No real payment or payment reference will be created.') }}</p>
                    @else
                        <p>{{ __('A Multicaixa reference will be created in ProxyPay sandbox. No real payment will be taken.') }}</p>
                    @endif
                </div>
            </section>
            <label class="duffel-terms kn-checkout-terms"><input type="checkbox" name="accept_terms" value="1" required> {{ __('I have read and accept the terms and conditions.') }}</label>
            <button type="submit" class="btn btn-primary kn-checkout-primary">{{ __('Continue to Multicaixa sandbox') }}</button>
        </section>
        <div data-wizard-actions hidden class="kn-checkout-actions">
            <button type="button" class="btn btn-outline-primary" data-step-back>‹ {{ __('Previous') }}</button>
            <button type="button" class="btn btn-primary" data-step-next>{{ __('Next') }} ›</button>
        </div>
    </form>
    <aside class="kn-checkout-summary kn-checkout-panel" aria-labelledby="kn-booking-summary">
        <h2 id="kn-booking-summary">{{ __('Itinerary') }}</h2>
        <ol class="kn-checkout-itinerary">
            @foreach($summary['slices'] as $slice)
                @php
                    $departure = $slice['departing_at'] ? \Carbon\Carbon::parse($slice['departing_at']) : null;
                    $arrival = $slice['arriving_at'] ? \Carbon\Carbon::parse($slice['arriving_at']) : null;
                @endphp
                <li>
                    <strong>{{ $slice['origin'] }} <span aria-hidden="true">→</span> {{ $slice['destination'] }}</strong>
                    @if($departure && $arrival)
                        <span>{{ $departure->format('d/m H:i') }} – {{ $arrival->format('d/m H:i') }}</span>
                    @endif
                    @foreach($slice['carriers'] as $carrier)
                        <span>{{ $carrier['name'] }}</span>
                    @endforeach
                    <dl class="kn-checkout-bags">
                        <div><dt>{{ __('Carry-on baggage') }}</dt><dd>{{ $slice['carry_on_bags'] ?: __('Check fare conditions') }}</dd></div>
                        <div><dt>{{ __('Checked baggage') }}</dt><dd>{{ $slice['checked_bags'] ?: __('Check fare conditions') }}</dd></div>
                    </dl>
                </li>
            @endforeach
        </ol>
        <p class="kn-checkout-travelers">{{ __('Total for :count passengers', ['count' => count($offer['passengers'] ?? [])]) }}</p>
        <div class="kn-checkout-total">
            <span>{{ __('Total') }}</span>
            <strong>Kz {{ number_format($quote['selling_aoa'], 0, ',', '.') }}</strong>
        </div>
    </aside>
    </div>
</main>
@endsection
@push('js')
<script src="{{ asset('module/flight/js/duffel.js?_ver='.config('app.asset_version')) }}" defer></script>
@endpush
