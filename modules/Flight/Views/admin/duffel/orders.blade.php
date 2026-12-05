@extends('admin.layouts.app')
@section('content')
<div class="container-fluid">
    <h1>{{ __('Duffel flight orders') }}</h1>
    <div class="alert alert-warning">{{ __('Test mode only. Orders and balance are simulated; no live Duffel access is enabled.') }}</div>
    @include('admin.message')
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>{{ __('Konekta booking') }}</th><th>{{ __('Duffel order') }}</th><th>{{ __('Passenger') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th>{{ __('Refund quote') }}</th><th>{{ __('Actions') }}</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                <td>@if($row->booking)<a href="{{ $row->booking->getDetailUrl() }}">#{{ $row->booking_id }}</a>@else #{{ $row->booking_id }} @endif<br><small>{{ $row->booking->email ?? '' }}</small></td>
                <td>{{ $row->duffel_order_id ?: __('Not issued yet') }}<br><small>{{ __('Airline booking reference') }}: {{ $row->booking_reference ?: '—' }}</small></td>
                <td>{{ $row->booking->first_name ?? '' }} {{ $row->booking->last_name ?? '' }}</td>
                <td>Kz {{ number_format($row->selling_amount_aoa,0,',','.') }}<br><small>{{ $row->offer_amount }} {{ $row->currency }}</small></td>
                <td><span class="badge badge-info">{{ __(ucfirst(str_replace('_',' ',$row->status))) }}</span>@if($row->payment_required_by)<br><small>{{ __('Pay by') }} {{ $row->payment_required_by->format('d/m/Y H:i') }}</small>@endif</td>
                <td>@if($row->refund_amount !== null){{ $row->refund_amount }} {{ $row->refund_currency }}@else — @endif</td>
                <td>
                    @if($row->status==='issued')<form method="post" action="{{ route('flight.admin.duffel.cancel.quote',$row->id) }}">@csrf<button class="btn btn-sm btn-warning" type="submit">{{ __('Get refund quote') }}</button></form>@endif
                    @if($row->status==='cancellation_quoted')
                        <form method="post" action="{{ route('flight.admin.duffel.cancel.confirm',$row->id) }}" class="mt-2">@csrf
                            <label><input type="checkbox" name="confirm_refund" value="1" required> {{ __('Confirm refund quote of :amount :currency', ['amount'=>$row->refund_amount,'currency'=>$row->refund_currency]) }}</label>
                            <button class="btn btn-sm btn-danger" type="submit">{{ __('Confirm Duffel cancellation') }}</button>
                        </form>
                    @endif
                    @if($row->status==='payment_received_issue')<span class="text-danger">{{ __('Payment received: manual resolution required') }}</span>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7">{{ __('No Duffel orders yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $rows->links() }}
</div>
@endsection
