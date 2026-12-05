@if($booking->getMeta('duffel_flight_order_id'))
@php $duffelOrder = \Modules\Flight\Models\DuffelFlightOrder::where('booking_id',$booking->id)->first(); @endphp
<tr>
    <td class="booking-history-type"><i class="icofont-airplane"></i><small>{{ __('Flight') }}</small></td>
    <td>{{ $booking->service->title ?? __('Flight booking') }}<br><small>{{ __('Airline reference') }}: {{ $duffelOrder->booking_reference ?? __('Pending') }}</small></td>
    <td class="a-hidden">{{ display_date($booking->created_at) }}</td>
    <td class="a-hidden">{{ display_datetime($booking->start_date) }}<br>{{ display_datetime($booking->end_date) }}</td>
    <td>{{ format_money($booking->total) }}</td><td>{{ format_money($booking->paid) }}</td><td>{{ format_money($booking->total-$booking->paid) }}</td>
    <td class="{{ $booking->status }} a-hidden">{{ $booking->statusName }}</td>
    <td><a class="btn btn-xs btn-primary" href="{{ $booking->getDetailUrl() }}">{{ __('Details') }}</a>
        <a href="{{ route('user.booking.invoice',['code'=>$booking->code]) }}" class="btn btn-xs btn-primary open-new-window mt-1" onclick="window.open(this.href);return false">{{ __('Invoice') }}</a>
    </td>
</tr>
@else
<tr>
    <td class="booking-history-type">
        @if($service = $booking->service)
            <i class="{{$service->getServiceIconFeatured()}}"></i>
        @endif
        <small>{{$booking->object_model}}</small>
    </td>
    <td>
        @if($service = $booking->service)
            {!! clean($service->title) !!}
            ({!! clean($service->code) !!})
        @else
            {{__("[Deleted]")}}
        @endif
    </td>
    <td class="a-hidden">{{display_date($booking->created_at)}}</td>
    <td class="a-hidden">
        {{__("Departure time")}} : {{display_datetime($booking->start_date)}} <br>
        {{__("Arrival Time ")}} : {{display_datetime($booking->end_date)}} <br>
        {{__("Duration")}} : {{__(':duration hrs',['duration'=>@$booking->service->duration])}}

    </td>
    <td>{{format_money($booking->total)}}</td>
    <td>{{format_money($booking->paid)}}</td>
    <td>{{format_money($booking->total - $booking->paid)}}</td>
    <td class="{{$booking->status}} a-hidden">{{$booking->statusName}}</td>
    <td width="2%">
        @if($service = $booking->service)
            <a class="btn btn-xs btn-primary btn-info-booking" data-ajax="{{route('booking.modal',['booking'=>$booking])}}" data-toggle="modal" data-id="{{$booking->id}}" data-target="#modal_booking_detail">
                <i class="fa fa-info-circle"></i>{{__("Details")}}
            </a>
        @endif
        <a href="{{route('user.booking.invoice',['code'=>$booking->code])}}" class="btn btn-xs btn-primary btn-info-booking open-new-window mt-1" onclick="window.open(this.href); return false;">
            <i class="fa fa-print"></i>{{__("Invoice")}}
        </a>
        @if($booking->status == 'unpaid')
            <a href="{{route('booking.checkout',['code'=>$booking->code])}}" class="btn btn-xs btn-primary btn-info-booking open-new-window mt-1">
                {{__("Pay now")}}
            </a>
        @endif
    </td>
</tr>
@endif
