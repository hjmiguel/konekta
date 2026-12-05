<!doctype html>
<html lang="{{ app()->getLocale() }}"><body style="margin:0;background:#f7f7f7;font-family:Arial,sans-serif;color:#222;padding:24px">
<table role="presentation" width="100%" style="max-width:600px;margin:auto;background:#fff;border-radius:8px"><tr><td style="padding:32px">
<h1 style="font-size:22px">{{ $reminder ? __('A reminder to review :name', ['name'=>$serviceName]) : __('How was your stay at :name?', ['name'=>$serviceName]) }}</h1>
<p>{{ $reminder ? __('We would still love to hear about your experience.') : __('Your stay has ended. Please share your experience with other travellers.') }}</p>
<p style="text-align:center;margin:32px 0"><a href="{{ $reviewUrl }}" style="background:#E21C5B;color:#fff;text-decoration:none;padding:14px 24px;border-radius:5px;display:inline-block;font-weight:bold">{{ __('Review now') }}</a></p>
<p>{{ __('The Mbanji Team') }}</p>
</td></tr></table></body></html>
