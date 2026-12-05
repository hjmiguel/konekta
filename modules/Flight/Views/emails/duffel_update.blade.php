<!doctype html><html lang="{{ app()->getLocale() }}"><body style="font-family:Arial,sans-serif;color:#222;line-height:1.55"><div style="max-width:680px;margin:auto;padding:24px">
    <h1 style="color:#e21c5b">{{ $subject }}</h1>
    <p>{{ $messageText }}</p>
    <p>{{ __('Konekta booking number') }}: {{ $booking->code }}</p>
    <p><a href="{{ $booking->getDetailUrl() }}" style="background:#e21c5b;color:white;padding:12px 18px;border-radius:6px;text-decoration:none">{{ __('View booking') }}</a></p>
    <p>{{ __('Equipa Mbanji') }}</p>
</div></body></html>
