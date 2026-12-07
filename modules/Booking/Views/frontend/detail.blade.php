@extends('layouts.app')
@push('css')
    <link href="{{ asset('module/booking/css/checkout.css?_ver='.config('app.asset_version')) }}" rel="stylesheet">
@endpush
@section('content')
    <div class="bc-booking-page padding-content" >
        <div class="container">
            <div class="row booking-success-notice">
                <div class="col-lg-8 col-md-8">
                    <div class="d-flex align-items-center">
                        <img src="{{url('images/ico_success.svg')}}" alt="Payment Success">
                        <div class="notice-success">
                            <p class="line1"><span>{{$booking->first_name}},</span>
                                {{__('your booking was submitted successfully!')}}
                            </p>
                            <p class="line2">{{__('Booking details has been sent to:')}} <span>{{$booking->email}}</span></p>
                            @if($gateway && ($note = $gateway->getOption("payment_note")))
                                <div class="line2">{!! clean($note) !!}</div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <ul class="booking-info-detail">
                        <li><span>{{__('Booking Number')}}:</span> {{$booking->id}}</li>
                        <li><span>{{__('Booking Date')}}:</span> {{display_date($booking->created_at)}}</li>
                        @php
                            $paymentMethodNames = [
                                'viaja_ja_pague_depois' => __('Viaja Já, Pague Já, Depois'),
                                'multicaixa_express' => __('Multicaixa Express'),
                            ];
                            $paymentMethodName = $gateway->name ?? ($paymentMethodNames[$booking->gateway] ?? null);
                        @endphp
                        @if($paymentMethodName)
                            <li><span>{{__('Payment Method')}}:</span> {{$paymentMethodName}}</li>
                        @endif
                        @if($booking->getMeta('proxypay_reference_id'))
                            <li><strong>{{__('Pay with Multicaixa Express or ATM')}}</strong></li>
                            @if($entity = $booking->getMeta('proxypay_entity_id'))
                                <li><span>{{__('Entity')}}:</span> {{$entity}}</li>
                            @endif
                            <li><span>{{__('Payment reference')}}:</span> {{$booking->getMeta('proxypay_reference_id')}}</li>
                            <li><span>{{__('Amount')}}:</span> {{format_money($booking->pay_now)}}</li>
                            @if($expires = $booking->getMeta('proxypay_expires_at'))
                                <li><span>{{__('Valid until')}}:</span> {{$expires}}</li>
                            @endif
                            <li>{{__('Your booking will be confirmed automatically after ProxyPay confirms the payment.')}}</li>
                        @endif
                        <li><span>{{__('Booking Status')}}:</span> {{ $booking->status_name }}</li>
                    </ul>
                </div>
            </div>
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
        </div>
    </div>
@endsection
