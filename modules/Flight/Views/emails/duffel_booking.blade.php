<!doctype html>
<html lang="{{ app()->getLocale() }}"><body style="font-family:Arial,sans-serif;color:#222;line-height:1.55">
<div style="max-width:680px;margin:0 auto;padding:24px">
    <h1 style="color:#e21c5b">{{ __('Flight booking confirmed') }}</h1>
    <p>{{ __('Hello :name, your flight booking has been issued.', ['name'=>$booking->first_name]) }}</p>
    <p><strong>{{ __('Airline booking reference') }}:</strong> {{ $flightOrder->booking_reference ?: __('Pending') }}<br>
       <strong>{{ __('Konekta booking number') }}:</strong> {{ $booking->code }}</p>
    <h2>{{ __('Itinerary') }}</h2>
    @foreach(($flightOrder->order_snapshot['slices'] ?? []) as $slice)
        @foreach(($slice['segments'] ?? []) as $segment)
            <p style="border-left:3px solid #e21c5b;padding-left:12px">
                <strong>{{ $segment['origin']['iata_code'] ?? '' }} → {{ $segment['destination']['iata_code'] ?? '' }}</strong><br>
                {{ $segment['departing_at'] ?? '' }} – {{ $segment['arriving_at'] ?? '' }}<br>
                {{ __('Operated by') }} {{ $segment['operating_carrier']['name'] ?? $segment['marketing_carrier']['name'] ?? '' }}
            </p>
        @endforeach
    @endforeach
    <p>{{ __('Total paid') }}: Kz {{ number_format($booking->total,0,',','.') }}</p>
    <p>{{ __('This email is your booking confirmation. Keep your airline reference available for check-in.') }}</p>
    <p>{{ __('Equipa Mbanji') }}</p>
</div>
</body></html>
