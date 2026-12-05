@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version')) }}">
@endpush
@section('content')
<main class="duffel-flights container py-5">
    <div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>
    <section class="duffel-price-check">
        <h1>{{ __('Simulate test payment') }}</h1>
        <p>{{ __('This button simulates the Multicaixa payment callback. No real payment or payment reference will be created.') }}</p>
        <p><strong>{{ __('Konekta booking number') }}:</strong> {{ $booking->code }}</p>
        <p><strong>{{ __('Test amount') }}:</strong> Kz {{ number_format($booking->total, 0, ',', '.') }}</p>
        <form method="post" action="{{ request()->fullUrl() }}">
            @csrf
            <button type="submit" class="btn btn-primary duffel-search-button">{{ __('Simulate payment and issue test booking') }}</button>
        </form>
    </section>
</main>
@endsection
