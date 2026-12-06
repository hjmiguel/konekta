@php
    $duffelOrder = \Modules\Flight\Models\DuffelFlightOrder::where('booking_id', $booking->id)->first();
    $duffelSnapshot = $duffelOrder->order_snapshot ?? $duffelOrder->offer_snapshot ?? [];
@endphp
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version').'&checkout=1') }}">
@endpush
<section class="booking-review kn-checkout-confirmation" aria-labelledby="kn-confirmation-title">
    <header class="kn-confirmation-header">
        <div>
            <h4 id="kn-confirmation-title">{{ __('Flight booking') }}</h4>
            <span>{{ __('Konekta booking number') }} <strong>{{ $booking->code }}</strong></span>
        </div>
        <span class="kn-confirmation-status">{{ $booking->statusName }}</span>
    </header>
    <div class="kn-confirmation-body">
        <div class="kn-confirmation-reference">
            <span>{{ __('Airline booking reference') }}</span>
            <strong>{{ ($duffelOrder->booking_reference ?? null) ?: __('Pending airline confirmation') }}</strong>
        </div>
        @if($booking->getMeta('proxypay_reference_id') && $booking->status === 'unpaid')
            <div class="kn-confirmation-reference">
                <span>{{ __('Multicaixa reference (test)') }}</span>
                <strong>{{ $booking->getMeta('proxypay_entity_id') }} / {{ $booking->getMeta('proxypay_reference_id') }}</strong>
                <small>{{ __('Valid until') }} {{ $booking->getMeta('proxypay_expires_at') }}</small>
            </div>
        @endif
        @if(!empty($duffelSnapshot['slices']))
            <h5>{{ __('Itinerary') }}</h5>
            <ol class="kn-checkout-itinerary">
                @foreach($duffelSnapshot['slices'] as $slice)
                    @foreach($slice['segments'] ?? [] as $segment)
                        <li>
                            <strong>{{ $segment['origin']['iata_code'] ?? '' }} → {{ $segment['destination']['iata_code'] ?? '' }}</strong>
                            @if(!empty($segment['departing_at']) && !empty($segment['arriving_at']))
                                <span>{{ display_datetime($segment['departing_at']) }} – {{ display_datetime($segment['arriving_at']) }}</span>
                            @endif
                            @if($carrier = $segment['operating_carrier']['name'] ?? $segment['marketing_carrier']['name'] ?? null)
                                <span>{{ __('Operated by') }} {{ $carrier }}</span>
                            @endif
                        </li>
                    @endforeach
                @endforeach
            </ol>
        @endif
        <div class="kn-checkout-total"><span>{{ __('Total') }}</span><strong>{{ format_money($booking->total) }}</strong></div>
        <p class="kn-confirmation-paid">{{ __('Paid') }} <strong>{{ format_money($booking->paid) }}</strong></p>
        @if($duffelOrder)
            <details class="kn-confirmation-price">
                <summary>{{ __('Price Details') }}</summary>
                <p>{{ __('Exchange rate') }} · {{ $duffelOrder->exchange_rate }} {{ $duffelOrder->currency }}/AOA</p>
                <p>{{ __('Konekta margin') }} · Kz {{ number_format($duffelOrder->margin_amount_aoa, 0, ',', '.') }}</p>
            </details>
        @endif
    </div>
</section>
