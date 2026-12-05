@php
    $duffelOrder = \Modules\Flight\Models\DuffelFlightOrder::where('booking_id',$booking->id)->first();
    $duffelSnapshot = $duffelOrder->order_snapshot ?? $duffelOrder->offer_snapshot ?? [];
@endphp
<div class="booking-review">
    <h4 class="booking-review-title">{{ __('Flight booking') }}</h4>
    <div class="booking-review-content">
        <div class="review-section">
            <ul class="review-list">
                <li><div class="label">{{ __('Booking status') }}</div><div class="val">{{ $booking->statusName }}</div></li>
                <li><div class="label">{{ __('Airline booking reference') }}</div><div class="val"><strong>{{ $duffelOrder->booking_reference ?: __('Pending airline confirmation') }}</strong></div></li>
                <li><div class="label">{{ __('Konekta booking number') }}</div><div class="val">{{ $booking->code }}</div></li>
                @if($booking->getMeta('proxypay_reference_id') && $booking->status === 'unpaid')
                    <li><div class="label">{{ __('Multicaixa reference (test)') }}</div><div class="val"><strong>{{ $booking->getMeta('proxypay_entity_id') }} / {{ $booking->getMeta('proxypay_reference_id') }}</strong><br>{{ __('Valid until') }} {{ $booking->getMeta('proxypay_expires_at') }}</div></li>
                @endif
            </ul>
        </div>
        <div class="review-section">
            <h5>{{ __('Itinerary') }}</h5>
            @foreach(($duffelSnapshot['slices'] ?? []) as $slice)
                @foreach(($slice['segments'] ?? []) as $segment)
                    <div class="duffel-booking-segment">
                        <strong>{{ $segment['origin']['iata_code'] ?? '' }} → {{ $segment['destination']['iata_code'] ?? '' }}</strong><br>
                        {{ isset($segment['departing_at']) ? display_datetime($segment['departing_at']) : '' }} – {{ isset($segment['arriving_at']) ? display_datetime($segment['arriving_at']) : '' }}<br>
                        <small>{{ __('Operated by') }} {{ $segment['operating_carrier']['name'] ?? $segment['marketing_carrier']['name'] ?? '' }}</small>
                    </div>
                @endforeach
            @endforeach
        </div>
        <div class="review-section total-review">
            <ul class="review-list">
                <li><div class="label">{{ __('Exchange rate') }}</div><div class="val">{{ $duffelOrder->exchange_rate }} {{ $duffelOrder->currency }}/AOA</div></li>
                <li><div class="label">{{ __('Konekta margin') }}</div><div class="val">Kz {{ number_format($duffelOrder->margin_amount_aoa,0,',','.') }}</div></li>
                <li class="final-total"><div class="label">{{ __('Total') }}</div><div class="val">{{ format_money($booking->total) }}</div></li>
                <li><div class="label">{{ __('Paid') }}</div><div class="val">{{ format_money($booking->paid) }}</div></li>
            </ul>
        </div>
    </div>
</div>
