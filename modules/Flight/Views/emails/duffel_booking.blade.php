<!doctype html>
<html lang="pt">
<head><meta charset="utf-8"><title>Konekta | Confirmação de voo</title></head>
<body style="margin:0;padding:0;background:#f4f2f7;color:#191728;font-family:Arial,sans-serif;line-height:1.5">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f2f7">
<tr><td align="center" style="padding:24px 10px">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff">
    <tr>
        <td style="background:#191728;color:#ffffff;padding:26px 26px 22px;border-bottom:5px solid #c91452">
            <div style="font-size:16px;font-weight:bold;letter-spacing:2px">KONEKTA</div>
            <h1 style="font-size:27px;line-height:1.2;margin:12px 0 3px">Confirmação de voo</h1>
            <p lang="en" style="font-size:14px;color:#ded8e9;margin:0">Flight confirmation</p>
        </td>
    </tr>
    <tr><td style="padding:24px 26px 12px">
        @if($testMode)
            <p style="margin:0 0 16px;padding:9px 12px;background:#fff5db;color:#64470b;font-size:13px"><strong>Ambiente de teste / Test environment</strong></p>
        @endif
        <p style="margin:0 0 6px">Olá, {{ $booking->first_name }}.</p>
        @if($hasAttachment)
            <p style="margin:0 0 4px">A confirmação da sua viagem está pronta. Consulte o PDF em anexo para ver os dados de voo.</p>
            <p lang="en" style="margin:0;color:#5b5769;font-size:14px">Your flight confirmation is ready. See the attached PDF for your flight details.</p>
        @endif
    </td></tr>
    <tr><td style="padding:8px 26px 16px">
        <table role="presentation" cellspacing="0" cellpadding="0" width="100%" style="background:#f8f1f6">
            <tr><td style="padding:13px 14px 0;color:#75163b;font-size:13px">Companhia aérea / Airline</td></tr>
            <tr><td style="padding:4px 14px 6px;font-size:17px;font-weight:bold">
                @php $logoSrc = !empty($logo) ? $message->embedData(base64_decode($logo[2]), 'airline-logo.jpg', 'image/jpeg') : null; @endphp
                @if($logoSrc)
                    <img src="{{ $logoSrc }}" alt="{{ $airline ?: $carrierCode }}" height="34" style="display:inline-block;vertical-align:middle;border:0;height:34px;width:auto;max-width:160px">
                @else
                    <span style="display:inline-block;vertical-align:middle;padding:6px 12px;background:#ededed;border:1px solid #8c8c8c;font-size:16px;font-weight:bold;color:#191728">{{ $carrierCode ?: 'VOO' }}</span>
                @endif
                @if($airline)<span style="vertical-align:middle;padding-left:8px">{{ $airline }}</span>@endif
            </td></tr>
            @if($flightOrder->booking_reference)
                <tr><td style="padding:13px 14px 0;color:#75163b;font-size:13px">Localizador da companhia / Airline reference</td></tr>
                <tr><td style="padding:0 14px 6px;font-size:21px;font-weight:bold">{{ $flightOrder->booking_reference }}</td></tr>
            @endif
            <tr><td style="padding:10px 14px 0;color:#75163b;font-size:13px">Reserva Konekta / Konekta booking</td></tr>
            <tr><td style="padding:0 14px 12px;font-size:17px;font-weight:bold">{{ $booking->code }}</td></tr>
        </table>
    </td></tr>
    @if($slices)
    <tr><td style="padding:0 26px 8px">
        <h2 style="margin:4px 0 10px;font-size:19px">Itinerário <span style="font-size:13px;font-weight:normal;color:#5b5769">/ Itinerary</span></h2>
        @foreach($slices as $slice)
            @foreach($slice['segments'] ?? [] as $segment)
                @php
                    $number = ($segment['marketing_carrier']['iata_code'] ?? '').($segment['marketing_carrier_flight_number'] ?? '');
                    $airline = $segment['operating_carrier']['name'] ?? $segment['marketing_carrier']['name'] ?? '';
                    $departure = !empty($segment['departing_at']) ? \Carbon\Carbon::parse($segment['departing_at'])->format('d/m/Y H:i') : null;
                    $arrival = !empty($segment['arriving_at']) ? \Carbon\Carbon::parse($segment['arriving_at'])->format('d/m/Y H:i') : null;
                @endphp
                <p style="border-left:3px solid #c91452;background:#faf9fc;padding:9px 12px;margin:0 0 8px">
                    <strong>{{ $segment['origin']['iata_code'] ?? '' }} → {{ $segment['destination']['iata_code'] ?? '' }}</strong>
                    @if($number || $airline)<span style="font-size:13px;color:#5b5769"> · {{ $number }} {{ $airline }}</span>@endif
                    @if($departure || $arrival)<br><span style="font-size:14px">{{ $departure ?? '—' }} → {{ $arrival ?? '—' }}</span>@endif
                </p>
            @endforeach
        @endforeach
        <p style="margin:4px 0 0;color:#5b5769;font-size:12px">Horários locais / Local times</p>
    </td></tr>
    @endif
    <tr><td style="padding:12px 26px 23px">
        <p style="margin:0 0 12px"><strong>Total da reserva / Booking total</strong> · Kz {{ number_format($booking->total, 0, ',', '.') }}</p>
        <p style="margin:0 0 16px;font-size:14px">Consulte a companhia operadora para o check-in e o cartão de embarque.<br>
        <span lang="en" style="color:#5b5769">Check with the operating airline for check-in and your boarding pass.</span></p>
        <a href="{{ route('user.booking_history') }}" style="display:inline-block;padding:10px 16px;background:#a51248;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none">Minhas reservas / My bookings</a>
    </td></tr>
    <tr><td style="border-top:1px solid #e4ddeb;padding:15px 26px;color:#5b5769;font-size:13px">Escritório de venda / Sales office: Konekta · <a style="color:#75163b" href="mailto:info@konekta.ao">info@konekta.ao</a></td></tr>
</table>
</td></tr>
</table>
</body>
</html>
