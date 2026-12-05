<?php

use Modules\Booking\Models\Booking;

?>
<div class="row booking-success-notice">
    <div class="col-lg-8 col-md-8">
        <div class="d-flex align-items-center">
            @if(in_array($booking->status , ['cancelled','unpaid',Booking::DRAFT]))
                <img src="{{url('images/ico_warning.svg')}}" alt="Payment Success">
                <div class="notice-success">
                    <p class="line1"><span>{{$booking->first_name}},</span>
                        {{__('Your Booking Order is :name yet!',['name'=>$booking->status_name])}}
                    </p>
                    <p class="line2">{{__('The order detail is saved in the Booking history.')}}</p>
                    @if($note = $gateway->getOption("payment_note"))
                        <div class="line2">{!! clean($note) !!}</div>
                    @endif
                </div>
            @else
                <img src="{{url('images/ico_success.svg')}}" alt="Payment Success">
                <div class="notice-success">
                    <p class="line1"><span>{{$booking->first_name}},</span>
                        {{__('your booking was submitted successfully!')}}
                    </p>
                    <p class="line2">{{__('Booking details has been sent to:')}} <span>{{$booking->email}}</span></p>
                    @if($note = $gateway->getOption("payment_note"))
                        <div class="line2">{!! clean($note) !!}</div>
                    @endif
                </div>
            @endif
        </div>
    </div>
    <div class="col-lg-4 col-md-4">
        <ul class="booking-info-detail">
            <li><span>{{__('Booking Number')}}:</span> {{$booking->id}}</li>
            <li><span>{{__('Booking Date')}}:</span> {{display_date($booking->created_at)}}</li>
            @if(!empty($gateway))
                <li><span>{{__('Payment Method')}}:</span> {{$gateway->name}}</li>
            @endif
            @if($booking->getMeta('proxypay_reference_id'))
                <li><strong>{{__('Pay with Multicaixa Express or ATM')}}</strong></li>
                @if($entity = $booking->getMeta('proxypay_entity_id'))<li><span>{{__('Entity')}}:</span> {{$entity}}</li>@endif
                <li><span>{{__('Payment reference')}}:</span> <strong>{{$booking->getMeta('proxypay_reference_id')}}</strong></li>
                <li><span>{{__('Amount')}}:</span> {{format_money($booking->pay_now)}}</li>
                @if($expires = $booking->getMeta('proxypay_expires_at'))<li><span>{{__('Valid until')}}:</span> {{$expires}}</li>@endif
                <li>{{__('Your booking will be confirmed automatically after ProxyPay confirms the payment.')}}</li>
            @endif
            <li><span>{{__('Booking Status')}}:</span> <span class="badge badge-primary badge-{{ $booking->status }}">{{ $booking->status_name }}</span></li>
        </ul>
    </div>
</div>
