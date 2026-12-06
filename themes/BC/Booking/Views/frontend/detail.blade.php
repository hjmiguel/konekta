@extends('layouts.app')
@push('css')
    <link href="{{ asset('themes/bc/dist/frontend/module/booking/css/checkout.css?_ver='.config('app.asset_version')) }}" rel="stylesheet">
@endpush
@section('content')
    <div class="bc-booking-page padding-content" >
        <div class="container">
            @include ('Booking::frontend/global/booking-detail-notice')
            @if($booking->object_model === 'flight' && $booking->getMeta('duffel_flight_order_id'))
                @include('Flight::frontend.booking.duffel-detail', ['showDuffelContact' => true])
                <a href="{{ route('user.booking_history') }}" class="btn btn-primary">{{ __('Booking History') }}</a>
            @else
            <div class="row booking-success-detail">
                <div class="col-md-8">
                    @include ($service->booking_customer_info_file ?? 'Booking::frontend/booking/booking-customer-info')
                    <div class="text-center">
                        <a href="{{route('user.booking_history')}}" class="btn btn-primary">{{__('Booking History')}}</a>
                    </div>
                </div>
                <div class="col-md-4">
                    @include ($service->checkout_booking_detail_file ?? '')
                </div>
            </div>
            @endif
        </div>
    </div>
@endsection
