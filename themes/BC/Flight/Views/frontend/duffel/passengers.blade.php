@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version')) }}">
@endpush
@section('content')
<main class="duffel-flights container py-5">
    <div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>
    @include('admin.message')
    <h1>{{ __('Passenger details') }}</h1>
    <div class="duffel-price-check">
        <strong>{{ __('Current flight price') }}: Kz {{ number_format($quote['selling_aoa'],0,',','.') }}</strong>
        <span>{{ __('Duffel offer') }}: {{ $quote['currency'] }} {{ number_format($quote['offer_amount'],2,',','.') }}</span>
        @if(session('price_changed'))<p class="alert alert-warning">{{ __('The flight price changed. Review the updated total before continuing.') }} <strong>Kz {{ number_format($quote['selling_aoa'],0,',','.') }}</strong></p>@endif
    </div>
    <form method="post" action="{{ route('flight.duffel.book.store') }}" class="duffel-passenger-form" data-passenger-wizard>
        <p data-step-progress aria-live="polite"></p>
        @csrf
        <input type="hidden" name="offer_id" value="{{ $offer['id'] }}">
        <input type="hidden" name="offer_request_id" value="{{ $offerRequestId }}">
        <input type="hidden" name="expected_offer_amount" value="{{ $quote['offer_amount'] }}">
        <section class="duffel-contact-fields" data-passenger-step>
            <h2>{{ __('Booking contact') }}</h2>
            <label>{{ __('First name') }}<input name="first_name" value="{{ old('first_name',$profile->first_name ?? '') }}" required></label>
            <label>{{ __('Last name') }}<input name="last_name" value="{{ old('last_name',$profile->last_name ?? '') }}" required></label>
            <label>{{ __('Email') }}<input type="email" name="email" value="{{ old('email',$profile->email ?? '') }}" required></label>
            <label>{{ __('Phone') }}<input name="phone" value="{{ old('phone',$profile->phone ?? '') }}" required></label>
            <label>{{ __('Country code') }}<input name="country" value="{{ old('country',$profile->country ?? 'AO') }}" minlength="2" maxlength="2" required></label>
        </section>
        @foreach($offer['passengers'] ?? [] as $index => $offerPassenger)
            <section class="duffel-passenger-card" data-passenger-step>
                <h2>{{ __('Passenger :number', ['number'=>$index+1]) }} <small>{{ __(ucfirst(str_replace('_',' ',$offerPassenger['type'] ?? 'adult'))) }}</small></h2>
                <div class="duffel-passenger-fields">
                    <label>{{ __('Given name (as in passport)') }}<input name="passengers[{{ $index }}][given_name]" value="{{ old("passengers.$index.given_name", $index === 0 ? ($profile->first_name ?? '') : '') }}" autocomplete="given-name" required></label>
                    <label>{{ __('Family name (as in passport)') }}<input name="passengers[{{ $index }}][family_name]" value="{{ old("passengers.$index.family_name", $index === 0 ? ($profile->last_name ?? '') : '') }}" autocomplete="family-name" required></label>
                    <label>{{ __('Date of birth') }}<input type="date" name="passengers[{{ $index }}][born_on]" value="{{ old("passengers.$index.born_on", $index === 0 ? ($profile->birthday ?? '') : '') }}" required></label>
                    <label>{{ __('Title') }}<select name="passengers[{{ $index }}][title]" required><option value="">{{ __('Select') }}</option><option value="mr" @selected(old("passengers.$index.title")==='mr')>{{ __('Mr') }}</option><option value="mrs" @selected(old("passengers.$index.title")==='mrs')>{{ __('Mrs') }}</option><option value="miss" @selected(old("passengers.$index.title")==='miss')>{{ __('Miss') }}</option><option value="ms" @selected(old("passengers.$index.title")==='ms')>{{ __('Ms') }}</option><option value="dr" @selected(old("passengers.$index.title")==='dr')>{{ __('Dr') }}</option></select></label>
                    <label>{{ __('Gender') }}<select name="passengers[{{ $index }}][gender]" required><option value="">{{ __('Select') }}</option><option value="f" @selected(old("passengers.$index.gender")==='f')>{{ __('Female') }}</option><option value="m" @selected(old("passengers.$index.gender")==='m')>{{ __('Male') }}</option></select></label>
                    <label>{{ __('Email') }}<input type="email" name="passengers[{{ $index }}][email]" value="{{ old("passengers.$index.email", $index === 0 ? ($profile->email ?? '') : '') }}" required></label>
                    <label>{{ __('Phone') }}<input name="passengers[{{ $index }}][phone_number]" value="{{ old("passengers.$index.phone_number", $index === 0 ? ($profile->phone ?? '') : '') }}" required></label>
                    @if(!empty($offer['passenger_identity_documents_required']) || !empty($offerPassenger['identity_documents_required']))
                        <label>{{ __('Passport number') }}<input name="passengers[{{ $index }}][passport_number]" value="{{ old("passengers.$index.passport_number") }}" required></label>
                        <label>{{ __('Passport expiry') }}<input type="date" name="passengers[{{ $index }}][passport_expires_on]" value="{{ old("passengers.$index.passport_expires_on") }}" required></label>
                        <label>{{ __('Passport issuing country') }}<input name="passengers[{{ $index }}][passport_issuing_country]" value="{{ old("passengers.$index.passport_issuing_country") }}" minlength="2" maxlength="2" required></label>
                    @endif
                </div>
            </section>
        @endforeach
        <section data-passenger-step data-passenger-review>
        <h2>{{ __('Review your booking') }}</h2>
        <ul data-review-travelers></ul>
        @foreach($summary['slices'] as $slice)
            <p><strong>{{ $slice['origin'] }} → {{ $slice['destination'] }}</strong>
            {{ $slice['departing_at'] ? \Carbon\Carbon::parse($slice['departing_at'])->format('d/m/Y H:i') : '' }}
            – {{ $slice['arriving_at'] ? \Carbon\Carbon::parse($slice['arriving_at'])->format('d/m/Y H:i') : '' }}
            · {{ __('Checked baggage') }}: {{ $slice['checked_bags'] ?: __('Check fare conditions') }}</p>
        @endforeach
        <p><strong>{{ __('Current flight price') }}: Kz {{ number_format($quote['selling_aoa'],0,',','.') }}</strong></p>
        <p class="duffel-reference-note">{{ __('A Multicaixa reference will be created in ProxyPay sandbox. No real payment will be taken.') }}</p>
        <label class="duffel-terms"><input type="checkbox" name="accept_terms" value="1" required> {{ __('I have read and accept the terms and conditions.') }}</label>
        <button type="submit" class="btn btn-primary duffel-search-button">{{ __('Continue to Multicaixa sandbox') }}</button>
        </section>
        <div data-wizard-actions hidden class="mt-3">
            <button type="button" class="btn btn-outline-primary" data-step-back>{{ __('Previous') }}</button>
            <button type="button" class="btn btn-primary" data-step-next>{{ __('Next') }}</button>
        </div>
    </form>
</main>
@endsection
@push('js')
<script src="{{ asset('module/flight/js/duffel.js?_ver='.config('app.asset_version')) }}" defer></script>
@endpush
