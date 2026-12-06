@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('module/flight/css/duffel.css?_ver='.config('app.asset_version').'&checkout=1') }}">
@endpush
@section('content')
<main class="duffel-flights kn-checkout container py-5">
    <div class="duffel-test-banner" role="status">{{ __('Test mode: flights are not real') }}</div>
    @include('admin.message')
    <header class="kn-checkout-header">
        <h1>{{ __('Simulate test payment') }}</h1>
    </header>
    <div class="kn-checkout-grid">
        <section class="kn-checkout-panel kn-checkout-payment" aria-labelledby="kn-test-payment">
            <div class="kn-checkout-method">
                <i class="fa fa-credit-card" aria-hidden="true"></i>
                <div>
                    <h2 id="kn-test-payment">Multicaixa</h2>
                    <p>{{ __('This button simulates the Multicaixa payment callback. No real payment or payment reference will be created.') }}</p>
                </div>
            </div>
            <form method="post" action="{{ request()->fullUrl() }}">
                @csrf
                <button type="submit" class="btn btn-primary kn-checkout-primary">{{ __('Simulate payment and issue test booking') }}</button>
            </form>
        </section>
        <aside class="kn-checkout-summary kn-checkout-panel" aria-labelledby="kn-test-booking">
            <h2 id="kn-test-booking">{{ __('Konekta booking number') }}</h2>
            <p class="kn-checkout-reference">{{ $booking->code }}</p>
            <div class="kn-checkout-total">
                <span>{{ __('Test amount') }}</span>
                <strong>Kz {{ number_format($booking->total, 0, ',', '.') }}</strong>
            </div>
        </aside>
    </div>
</main>
@endsection
