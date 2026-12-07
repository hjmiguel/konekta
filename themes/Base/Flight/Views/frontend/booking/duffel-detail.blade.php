@php
    $duffelOrder = \Modules\Flight\Models\DuffelFlightOrder::where('booking_id', $booking->id)->first();
    $duffelSnapshot = $duffelOrder->order_snapshot ?? $duffelOrder->offer_snapshot ?? [];
    $travelers = collect(data_get($duffelOrder, 'offer_snapshot.passengers', []))->countBy(fn ($passenger) => $passenger['type'] ?? 'passenger');
    $travelerLabels = ['adult' => __('Adult'), 'child' => __('Child'), 'infant' => __('Infants'), 'infant_without_seat' => __('Infants')];
    $total = round((float) $booking->total, 2);
    $paid = round((float) $booking->paid, 2);
    $balance = max(0, $total - $paid);
    $paymentStatus = $total > 0 && $balance == 0 ? __('Paid') : ($paid > 0 ? __('Partial Payment') : __('Unpaid'));
@endphp
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version').'&checkout=2') }}">
@endpush
<section class="booking-review kn-checkout-confirmation" aria-labelledby="kn-confirmation-{{ $booking->id }}">
    <header class="kn-confirmation-header">
        <h2 id="kn-confirmation-{{ $booking->id }}">{{ __('Flight booking') }}</h2>
        <dl class="kn-confirmation-statuses">
            <div><dt>{{ __('Booking status') }}</dt><dd class="kn-confirmation-status">{{ $booking->statusName }}</dd></div>
            <div><dt>{{ __('Payment') }}</dt><dd class="kn-confirmation-status">{{ $paymentStatus }}</dd></div>
        </dl>
    </header>
    <div class="kn-confirmation-body">
        <dl class="kn-confirmation-meta">
            <div><dt>{{ __('Konekta booking number') }}</dt><dd>{{ $booking->code }}</dd></div>
            @if($booking->created_at)
                <div><dt>{{ __('Booking Date') }}</dt><dd>{{ display_datetime($booking->created_at) }}</dd></div>
            @endif
            <div><dt>{{ __('Airline booking reference') }}</dt><dd>{{ ($duffelOrder->booking_reference ?? null) ?: __('Pending airline confirmation') }}</dd></div>
        </dl>
        @if($booking->getMeta('proxypay_reference_id') && $booking->status === 'unpaid')
            <div class="kn-confirmation-reference">
                <span>{{ __('Multicaixa reference (test)') }}</span>
                <strong>{{ $booking->getMeta('proxypay_entity_id') }} / {{ $booking->getMeta('proxypay_reference_id') }}</strong>
                <small>{{ __('Valid until') }} {{ $booking->getMeta('proxypay_expires_at') }}</small>
            </div>
        @endif
        <div class="kn-confirmation-content">
            <div>
                @if($travelers->isNotEmpty())
                    <section class="kn-confirmation-group">
                        <h3>{{ __('Passenger') }}</h3>
                        <dl class="kn-confirmation-breakdown">
                            @foreach($travelers as $type => $count)
                                <div><dt>{{ $travelerLabels[$type] ?? __('Passenger') }}</dt><dd>{{ $count }}</dd></div>
                            @endforeach
                        </dl>
                    </section>
                @endif
                @if(!empty($duffelSnapshot['slices']))
                    <section class="kn-confirmation-group">
                        <h3>{{ __('Itinerary') }}</h3>
                        @foreach($duffelSnapshot['slices'] as $slice)
                            <ol class="kn-checkout-itinerary">
                                @foreach($slice['segments'] ?? [] as $segment)
                                    @php
                                        $carrier = $segment['operating_carrier']['name'] ?? $segment['marketing_carrier']['name'] ?? null;
                                        $flightNumber = ($segment['marketing_carrier']['iata_code'] ?? '').($segment['marketing_carrier_flight_number'] ?? '');
                                        $logoCarrier = $segment['marketing_carrier'] ?? $segment['operating_carrier'] ?? [];
                                        $logoCode = strtoupper((string) ($logoCarrier['iata_code'] ?? ''));
                                        $logoUrl = null;
                                        if (preg_match('/^[A-Z0-9]{2}$/', $logoCode)) {
                                            $symbol = (string) ($logoCarrier['logo_symbol_url'] ?? '');
                                            $logoUrl = str_starts_with($symbol, 'https://assets.duffel.com/img/airlines/')
                                                ? $symbol
                                                : "https://assets.duffel.com/img/airlines/for-light-background/full-color-logo/$logoCode.svg";
                                        }
                                    @endphp
                                    <li>
                                        <span class="kn-airline-logo" style="display:inline-flex;align-items:center;margin-right:8px;vertical-align:middle">
                                            @if($logoUrl)
                                                <img src="{{ $logoUrl }}" alt="{{ $logoCarrier['name'] ?? $logoCode }}" height="28" loading="lazy" referrerpolicy="no-referrer" style="height:28px;width:auto;max-width:90px" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                            @endif
                                            <b @if($logoUrl) hidden @endif style="padding:3px 8px;background:#ededed;border:1px solid #8c8c8c;font-size:13px">{{ $logoCode ?: 'VOO' }}</b>
                                        </span>
                                        <strong>{{ $segment['origin']['iata_code'] ?? '' }} → {{ $segment['destination']['iata_code'] ?? '' }}</strong>
                                        @if(!empty($segment['departing_at']) && !empty($segment['arriving_at']))
                                            <span>{{ display_datetime($segment['departing_at']) }} – {{ display_datetime($segment['arriving_at']) }}</span>
                                        @endif
                                        @if($flightNumber)
                                            <span>{{ $flightNumber }}</span>
                                        @endif
                                        @if($carrier)
                                            <span>{{ __('Operated by') }} {{ $carrier }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endforeach
                    </section>
                @endif
            </div>
            <div>
                <section class="kn-confirmation-group">
                    <h3>{{ __('Payment') }}</h3>
                    <div class="kn-checkout-total"><span>{{ __('Total') }}</span><strong>{{ format_money($total) }}</strong></div>
                    <dl class="kn-confirmation-breakdown">
                        <div><dt>{{ __('Paid') }}</dt><dd>{{ format_money($paid) }}</dd></div>
                        @if($balance > 0)
                            <div><dt>{{ __('Balance') }}</dt><dd>{{ format_money($balance) }}</dd></div>
                        @endif
                    </dl>
                    @if($duffelOrder)
                        <details class="kn-confirmation-price">
                            <summary>{{ __('Price') }}</summary>
                            <p>{{ __('Exchange rate') }} · {{ $duffelOrder->exchange_rate }} {{ $duffelOrder->currency }}/AOA</p>
                            <p>{{ __('Konekta margin') }} · Kz {{ number_format($duffelOrder->margin_amount_aoa, 0, ',', '.') }}</p>
                        </details>
                    @endif
                </section>
                @if($showDuffelContact ?? false)
                    <section class="kn-confirmation-group">
                        <h3>{{ __('Booking contact') }}</h3>
                        <dl class="kn-confirmation-breakdown">
                            @foreach([__('First name') => trim($booking->first_name.' '.$booking->last_name), __('Email') => $booking->email, __('Phone') => $booking->phone] as $label => $value)
                                @if(filled($value))
                                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                                @endif
                            @endforeach
                        </dl>
                    </section>
                @endif
            </div>
        </div>
    </div>
</section>
