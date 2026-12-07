@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version').'&checkout=4') }}">
@endpush
@section('content')
@php
    [
        $checkoutHeading, $travelersLabel, $reviewLabel, $summaryHeading,
        $baseFareLabel, $taxLabel, $offerTotalLabel, $differentContactLabel,
        $phoneLabel, $continueToTravelersLabel, $reviewBookingLabel,
        $editContactLabel, $editTravelerLabel, $travelerPositionLabel, $processPaymentLabel,
    ] = match (strtolower(substr(app()->getLocale(), 0, 2))) {
        'pt' => ['Pré-reservar voo', 'Viajantes', 'Revisão', 'Resumo da reserva', 'Tarifa base', 'Impostos', 'Total da oferta', 'Usar um contacto diferente para este viajante', 'Telefone com indicativo', 'Continuar para viajantes', 'Rever pré-reserva', 'Editar contacto', 'Editar viajante', 'Viajante :number de :total', 'Processar pagamento'],
        'fr' => ['Préréserver le vol', 'Voyageurs', 'Vérification', 'Récapitulatif de la réservation', 'Tarif de base', 'Taxes', 'Total de l’offre', 'Utiliser des coordonnées différentes pour ce voyageur', 'Téléphone avec indicatif', 'Continuer vers les voyageurs', 'Vérifier la préréservation', 'Modifier le contact', 'Modifier le voyageur', 'Voyageur :number sur :total', 'Traiter le paiement'],
        default => ['Pre-book flight', 'Travelers', 'Review', 'Booking summary', 'Base fare', 'Taxes', 'Offer total', 'Use different contact details for this traveler', 'Phone with country code', 'Continue to travelers', 'Review pre-booking', 'Edit contact', 'Edit traveler', 'Traveler :number of :total', 'Process payment'],
    };
    $checkoutDraft ??= [];
    $checkoutInput = fn ($key, $default = '') => old($key, data_get($checkoutDraft, $key, $default));
    [$authPrompt, $authResumeHint] = match (strtolower(substr(app()->getLocale(), 0, 2))) {
        'pt' => ['Entre na sua conta para continuar', 'Depois de entrar, pode preencher os dados dos viajantes para o voo escolhido.'],
        'fr' => ['Connectez-vous pour continuer', 'Après connexion, renseignez les voyageurs du vol sélectionné.'],
        default => ['Sign in to continue', 'After signing in, enter the traveler details for your selected flight.'],
    };
    $travelerCount = count($offer['passengers'] ?? []);
    $profileCountry = $profile->country ?? '';
    $contactCountry = preg_match('/^[a-z]{2}$/i', $profileCountry) ? strtoupper($profileCountry) : 'AO';
@endphp
<main class="duffel-flights kn-checkout container py-5">
    <div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>
    @include('admin.message')
    <header class="kn-checkout-header">
        <div>
            <a href="{{ route('flight.search') }}" class="kn-checkout-back">‹ {{ __('Search flights') }}</a>
            <h1>{{ $checkoutHeading }}</h1>
        </div>
        <span class="kn-checkout-rail-price">Kz {{ number_format($quote['selling_aoa'], 0, ',', '.') }}</span>
    </header>
    @if(session('price_changed') || ($checkoutDraft && abs((float) $checkoutDraft['expected_offer_amount'] - (float) $quote['offer_amount']) > 0.009))
        <p class="alert alert-warning" role="alert">{{ __('The flight price changed. Review the updated total before continuing.') }} <strong>Kz {{ number_format($quote['selling_aoa'], 0, ',', '.') }}</strong></p>
    @endif

    <div class="kn-checkout-grid">
    @if(!$profile)
        <section class="kn-checkout-panel" aria-labelledby="kn-flight-auth-title">
            <h2 id="kn-flight-auth-title">{{ $authPrompt }}</h2>
            <p>{{ $authResumeHint }}</p>
            <div class="kn-checkout-actions">
                <a href="{{ route('login') }}" data-toggle="modal" data-target="#login" class="btn btn-primary">{{ __('Login') }}</a>
                @if(is_enable_registration())
                    <a href="{{ route('auth.register') }}" data-toggle="modal" data-target="#register" class="btn btn-outline-primary">{{ __('Sign Up') }}</a>
                @endif
            </div>
        </section>
    @else
    <form method="post" action="{{ route('flight.duffel.book.store') }}" class="duffel-passenger-form kn-checkout-form" data-passenger-wizard
          @if($checkoutDraft) data-resume-review @endif
          data-edit-contact="{{ $editContactLabel }}" data-edit-traveler="{{ $editTravelerLabel }}">
        <div class="kn-checkout-progress">
            <ol>
                <li data-phase-label="contact">{{ __('Contact') }}</li>
                <li data-phase-label="travelers">{{ $travelersLabel }}</li>
                <li data-phase-label="review">{{ $reviewLabel }}</li>
            </ol>
            <span data-step-progress aria-live="polite"></span>
        </div>
        @csrf
        <input type="hidden" name="offer_id" value="{{ $offer['id'] }}">
        <input type="hidden" name="offer_request_id" value="{{ $offerRequestId }}">
        <input type="hidden" name="expected_offer_amount" value="{{ $quote['offer_amount'] }}">
        <input type="hidden" name="country" value="{{ $checkoutInput('country', $contactCountry) }}">
        <section class="duffel-contact-fields kn-checkout-panel" data-passenger-step data-checkout-phase="contact" data-next-label="{{ $continueToTravelersLabel }}">
            <h2>{{ __('Booking contact') }}</h2>
            <label>{{ __('Email') }}<input type="email" name="email" autocomplete="email" value="{{ $checkoutInput('email',$profile->email ?? '') }}" required></label>
            <label>{{ $phoneLabel }}<input type="tel" name="phone" autocomplete="tel" placeholder="+244 900 000 000" value="{{ $checkoutInput('phone',$profile->phone ?? '') }}" required></label>
        </section>
        @foreach($offer['passengers'] ?? [] as $index => $offerPassenger)
            <section class="kn-checkout-traveler-step" data-passenger-step data-checkout-phase="travelers"
                     data-traveler-index="{{ $index }}" data-next-label="{{ $loop->last ? $reviewBookingLabel : __('Next') }}">
                <h2>{{ __($travelerPositionLabel, ['number' => $loop->iteration, 'total' => $travelerCount]) }}</h2>
                <div class="duffel-passenger-card kn-checkout-panel">
                    <div class="duffel-passenger-fields">
                        <label>{{ __('Given name (as in passport)') }}<input name="passengers[{{ $index }}][given_name]" value="{{ $checkoutInput("passengers.$index.given_name", $index === 0 ? ($profile->first_name ?? '') : '') }}" autocomplete="given-name" required></label>
                        <label>{{ __('Family name (as in passport)') }}<input name="passengers[{{ $index }}][family_name]" value="{{ $checkoutInput("passengers.$index.family_name", $index === 0 ? ($profile->last_name ?? '') : '') }}" autocomplete="family-name" required></label>
                        <label>{{ __('Date of birth') }}<input type="date" name="passengers[{{ $index }}][born_on]" value="{{ $checkoutInput("passengers.$index.born_on", $index === 0 ? ($profile->birthday ?? '') : '') }}" required></label>
                        <label>{{ __('Title') }}
                            <select name="passengers[{{ $index }}][title]" data-traveler-title required>
                                <option value="">{{ __('Select') }}</option>
                                @foreach(['mr' => __('Mr'), 'mrs' => __('Mrs'), 'miss' => __('Miss'), 'ms' => __('Ms'), 'dr' => __('Dr')] as $title => $titleLabel)
                                    <option value="{{ $title }}" data-gender="{{ \Modules\Flight\Services\DuffelBookingService::TITLE_GENDERS[$title] ?? '' }}"
                                        @selected($checkoutInput("passengers.$index.title") === $title)>{{ $titleLabel }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>{{ __('Gender') }}<select name="passengers[{{ $index }}][gender]" data-traveler-gender required><option value="">{{ __('Select') }}</option><option value="f" @selected($checkoutInput("passengers.$index.gender")==='f')>{{ __('Female') }}</option><option value="m" @selected($checkoutInput("passengers.$index.gender")==='m')>{{ __('Male') }}</option></select></label>
                        @if(!empty($offer['passenger_identity_documents_required']) || !empty($offerPassenger['identity_documents_required']))
                            <label>{{ __('Passport number') }}<input name="passengers[{{ $index }}][passport_number]" value="{{ $checkoutInput("passengers.$index.passport_number") }}" required></label>
                            <label>{{ __('Passport expiry') }}<input type="date" name="passengers[{{ $index }}][passport_expires_on]" value="{{ $checkoutInput("passengers.$index.passport_expires_on") }}" required></label>
                            <label>{{ __('Passport issuing country') }}<input name="passengers[{{ $index }}][passport_issuing_country]" value="{{ $checkoutInput("passengers.$index.passport_issuing_country") }}" minlength="2" maxlength="2" required></label>
                        @endif
                    </div>
                    <details class="kn-checkout-traveler-contact" @if($checkoutInput("passengers.$index.email") || $checkoutInput("passengers.$index.phone_number")) open @endif>
                        <summary>{{ $differentContactLabel }}</summary>
                        <div class="duffel-passenger-fields">
                            <label>{{ __('Email') }}<input type="email" name="passengers[{{ $index }}][email]" value="{{ $checkoutInput("passengers.$index.email") }}"></label>
                            <label>{{ $phoneLabel }}<input type="tel" name="passengers[{{ $index }}][phone_number]" placeholder="+244 900 000 000" value="{{ $checkoutInput("passengers.$index.phone_number") }}"></label>
                        </div>
                    </details>
                </div>
            </section>
        @endforeach
        <section class="kn-checkout-panel" data-passenger-step data-passenger-review data-checkout-phase="review">
            <h2>{{ $reviewBookingLabel }}</h2>
            <ul class="kn-checkout-review" data-review-travelers></ul>
            @if(!empty($paymentOptions))
                @php
                    $selectedMethod = $checkoutInput('payment_method', $defaultPaymentOption);
                    $paymentLogos = [
                        'viaja_ja_pague_depois' => 'module/flight/images/viaja-ja-pague-depois.png',
                        'multicaixa_express' => 'module/flight/images/multicaixa-express.jpg',
                    ];
                    $paymentDescriptions = [
                        'viaja_ja_pague_depois' => __('Submit your request for review. Ticketing only continues after authorised financing and fare revalidation.'),
                        'multicaixa_express' => __('Receive a Multicaixa reference in Kz. Payment and ticketing remain subject to the effective airline deadline.'),
                    ];
                @endphp
                <fieldset class="kn-checkout-payment-methods">
                    <legend>{{ __('Payment method') }}</legend>
                    @foreach($paymentOptions as $id => $label)
                        <label class="kn-checkout-payment-option">
                            <input type="radio" name="payment_method" value="{{ $id }}"
                                   @checked($selectedMethod === $id) required>
                            <img class="kn-checkout-payment-logo kn-checkout-payment-logo--{{ $id }}" src="{{ asset($paymentLogos[$id]) }}" alt="{{ $label }}" loading="lazy">
                            <span><strong>{{ $label }}</strong><small>{{ $paymentDescriptions[$id] ?? '' }}</small></span>
                        </label>
                    @endforeach
                </fieldset>
            @else
                <section class="kn-checkout-method" aria-labelledby="kn-booking-method">
                    <i class="fa fa-credit-card" aria-hidden="true"></i>
                    <div>
                        <h3 id="kn-booking-method">{{ __('Payment method') }} · Multicaixa Express</h3>
                        <p>{{ __('A Multicaixa reference will be created in ProxyPay sandbox. No real payment will be taken.') }}</p>
                    </div>
                </section>
            @endif
            <label class="duffel-terms kn-checkout-terms"><input type="checkbox" name="accept_terms" value="1" required> {{ __('I have read and accept the terms and conditions.') }}</label>
            <button type="submit" class="btn btn-primary kn-checkout-primary">{{ $processPaymentLabel }}</button>
        </section>
        <div data-wizard-actions hidden class="kn-checkout-actions">
            <button type="button" class="btn btn-outline-primary" data-step-back>‹ {{ __('Previous') }}</button>
            <button type="button" class="btn btn-primary" data-step-next>{{ __('Next') }} ›</button>
        </div>
    </form>
    @endif
    <aside class="kn-checkout-summary kn-checkout-panel" aria-labelledby="kn-booking-summary">
        @php
            $quoteCurrency = $quote['currency'] ?? '';
            $carrierName = $offer['owner']['name'] ?? data_get($summary, 'slices.0.carriers.0.name');
            $supplierAmounts = [
                $baseFareLabel => ['amount' => $offer['base_amount'] ?? null, 'currency' => $offer['base_currency'] ?? null],
                $taxLabel => ['amount' => $offer['tax_amount'] ?? null, 'currency' => $offer['tax_currency'] ?? null],
            ];
        @endphp
        <h2 id="kn-booking-summary">{{ $summaryHeading }}</h2>
        <p class="kn-checkout-travelers">
            @if($carrierName) {{ $carrierName }} · @endif
            {{ __($travelerCount === 1 ? ':count traveler' : ':count travelers', ['count' => $travelerCount]) }}
        </p>
        <details class="kn-checkout-offer-details">
            <summary>{{ __('Itinerary') }} · {{ __('Baggage') }} · {{ __('Check fare conditions') }}</summary>
            <ol class="kn-checkout-itinerary">
                @foreach($summary['slices'] as $slice)
                    @php
                        $departure = $slice['departing_at'] ? \Carbon\Carbon::parse($slice['departing_at']) : null;
                        $arrival = $slice['arriving_at'] ? \Carbon\Carbon::parse($slice['arriving_at']) : null;
                    $segments = $slice['segments'] ?? [];
                    $lastSegment = $segments ? $segments[array_key_last($segments)] : [];
                    $originName = data_get($segments, '0.origin.name');
                    $destinationName = data_get($lastSegment, 'destination.name');
                    @endphp
                    <li>
                        <strong>
                        {{ $originName ? $originName.' ('.$slice['origin'].')' : $slice['origin'] }}
                        <span aria-hidden="true">→</span>
                        {{ $destinationName ? $destinationName.' ('.$slice['destination'].')' : $slice['destination'] }}
                    </strong>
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
            @foreach(['change_conditions' => __('Changes'), 'refund_conditions' => __('Refund')] as $key => $label)
                @php $rule = $summary[$key] ?? []; @endphp
                @if(isset($rule['allowed']))
                    <p class="kn-checkout-fare-rule">{{ $label }} · {{ $rule['allowed'] ? __('Allowed') : __('Not allowed') }}
                        @if(!empty($rule['allowed']) && isset($rule['penalty_amount'], $rule['penalty_currency']))
                            · {{ $rule['penalty_currency'] }} {{ $rule['penalty_amount'] }}
                        @endif
                    </p>
                @endif
            @endforeach
        </details>
        @if($quoteCurrency && is_numeric($quote['offer_amount'] ?? null))
            <dl class="kn-checkout-fare">
                @foreach($supplierAmounts as $label => $amount)
                    @if($amount['currency'] === $quoteCurrency && is_numeric($amount['amount']))
                        <div><dt>{{ $label }}</dt><dd>{{ $quoteCurrency }} {{ number_format($amount['amount'], 2, ',', '.') }}</dd></div>
                    @endif
                @endforeach
                <div><dt>{{ $offerTotalLabel }}</dt><dd><strong>{{ $quoteCurrency }} {{ number_format($quote['offer_amount'], 2, ',', '.') }}</strong></dd></div>
            </dl>
        @endif
        <div class="kn-checkout-total">
            <span>{{ __('Total') }}</span>
            <strong>Kz {{ number_format($quote['selling_aoa'], 0, ',', '.') }}</strong>
        </div>
        @if(!empty($summary['expires_at']))
            <p class="kn-checkout-expiry">{{ __('Offer expires') }} · <time datetime="{{ $summary['expires_at'] }}">{{ \Carbon\Carbon::parse($summary['expires_at'])->setTimezone('Africa/Luanda')->format('d/m/Y H:i') }}</time></p>
        @endif
    </aside>
    </div>
</main>
@endsection
@push('js')
<script src="{{ asset('module/flight/js/duffel.js?_ver='.config('app.asset_version').'&checkout=6') }}" defer></script>
@endpush
