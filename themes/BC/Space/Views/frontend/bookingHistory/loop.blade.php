<tr>
    <td class="booking-history-type">
        @if($service = $booking->service)
            <i class="{{$service->getServiceIconFeatured()}}"></i>
        @endif
        <small>{{$booking->object_model}}</small>
    </td>
    <td>
        @if($service = $booking->service)
            @php
                $translation = $service->translate();
            @endphp
            <a target="_blank" href="{{$service->getDetailUrl()}}">
                {{$translation->title}}
            </a>
        @else
            {{__("[Deleted]")}}
        @endif
    </td>
    <td class="a-hidden">{{display_date($booking->created_at)}}</td>
    <td class="a-hidden">
        {{__("Start date")}} : {{display_date($booking->start_date)}} <br>
        {{__("End date")}} : {{display_date($booking->end_date)}} <br>
        {{__("Duration")}} :
        @if($booking->getMeta("booking_type") == "by_day")
            @if($booking->duration_days <= 1)
                {{__(':count day',['count'=>$booking->duration_days])}}
            @else
                {{__(':count days',['count'=>$booking->duration_days])}}
            @endif
        @endif
        @if($booking->getMeta("booking_type") == "by_night")
            @if($booking->duration_nights <= 1)
                {{__(':count night',['count'=>$booking->duration_nights])}}
            @else
                {{__(':count nights',['count'=>$booking->duration_nights])}}
            @endif
        @endif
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
        @if(in_array($booking->status, ["unpaid", "processing"]) && $booking->getMeta("proxypay_reference_id"))
            <button type="button" class="btn btn-xs btn-primary mt-1 kn-open-payment-reference"
                data-title="{{__("Pay with Multicaixa Express or ATM")}}"
                data-entity-label="{{__("Entity")}}" data-entity="{{$booking->getMeta("proxypay_entity_id")}}"
                data-reference-label="{{__("Payment reference")}}" data-reference="{{$booking->getMeta("proxypay_reference_id")}}"
                data-amount-label="{{__("Amount")}}" data-amount="{{format_money($booking->pay_now)}}"
                data-expiry-label="{{__("Valid until")}}" data-expiry="{{$booking->getMeta("proxypay_expires_at")}}"
                data-instructions="{{__("Use the reference in Multicaixa Express or at an ATM.")}}"
                data-close-label="{{__("Close")}}" data-copy-label="{{__("Copy")}}" data-copied-label="{{__("Copied")}}">
                {{__("See payment reference")}}
            </button>
        @endif
        @once
            @push('js')
                <script>
                    (function () {
                        if (window.konektaPaymentReferenceModalReady) return;
                        window.konektaPaymentReferenceModalReady = true;
                        document.addEventListener('click', function (event) {
                            var trigger = event.target.closest('.kn-open-payment-reference');
                            if (!trigger) return;
                            var overlay = document.createElement('div');
                            overlay.style.cssText = 'position:fixed;inset:0;z-index:20000;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;padding:16px;';
                            var modal = document.createElement('div');
                            modal.setAttribute('role', 'dialog');
                            modal.setAttribute('aria-modal', 'true');
                            modal.style.cssText = 'position:relative;background:#fff;color:#222;width:100%;max-width:460px;border-radius:8px;padding:24px;box-shadow:0 12px 40px rgba(0,0,0,.25);';
                            function add(tag, text, css) { var node=document.createElement(tag); node.textContent=text || ''; if(css) node.style.cssText=css; modal.appendChild(node); return node; }
                            var close = add('button', '×', 'position:absolute;right:12px;top:8px;border:0;background:none;font-size:28px;cursor:pointer;');
                            close.type='button'; close.setAttribute('aria-label', trigger.dataset.closeLabel);
                            add('h3', trigger.dataset.title, 'margin:0 32px 18px 0;font-size:20px;');
                            [['entityLabel','entity'],['referenceLabel','reference'],['amountLabel','amount'],['expiryLabel','expiry']].forEach(function (pair) {
                                var value=trigger.dataset[pair[1]];
                                if (!value) return;
                                var row=add('p', '', 'margin:10px 0;display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid #eee;padding-bottom:8px;');
                                var label=document.createElement('span'); label.textContent=trigger.dataset[pair[0]]+':';
                                var strong=document.createElement('strong'); strong.textContent=value;
                                row.appendChild(label); row.appendChild(strong);
                            });
                            add('p', trigger.dataset.instructions, 'margin:18px 0;font-size:13px;');
                            var actions=add('div', '', 'display:flex;gap:8px;justify-content:flex-end;');
                            if (trigger.dataset.reference) {
                                var copy=document.createElement('button'); copy.type='button'; copy.className='btn btn-default'; copy.textContent=trigger.dataset.copyLabel;
                                copy.addEventListener('click', function () {
                                    var value=trigger.dataset.reference;
                                    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(value);
                                    else { var input=document.createElement('textarea'); input.value=value; document.body.appendChild(input); input.select(); document.execCommand('copy'); input.remove(); }
                                    copy.textContent=trigger.dataset.copiedLabel;
                                });
                                actions.appendChild(copy);
                            }
                            var closeButton=document.createElement('button'); closeButton.type='button'; closeButton.className='btn btn-primary'; closeButton.textContent=trigger.dataset.closeLabel; actions.appendChild(closeButton);
                            function dismiss(){ overlay.remove(); document.removeEventListener('keydown', onKey); }
                            function onKey(e){ if(e.key==='Escape') dismiss(); }
                            close.addEventListener('click', dismiss); closeButton.addEventListener('click', dismiss);
                            overlay.addEventListener('click', function(e){ if(e.target===overlay) dismiss(); });
                            document.addEventListener('keydown', onKey);
                            overlay.appendChild(modal); document.body.appendChild(overlay); close.focus();
                        });
                    })();
                </script>
            @endpush
        @endonce
        @if($booking->status === 'completed' && setting_item($booking->object_model.'_enable_review') && !\Modules\Review\Models\Review::where('booking_id', $booking->id)->exists())
            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('review.booking.form', now()->addDays(30), ['bookingId' => $booking->id, 'lang' => app()->getLocale()]) }}" class="btn btn-xs btn-primary mt-1">{{__('Review')}}</a>
        @endif
        @if($booking->status == 'unpaid')
            <a href="{{route('booking.checkout',['code'=>$booking->code])}}" class="btn btn-xs btn-primary btn-info-booking open-new-window mt-1">
                {{__("Pay now")}}
            </a>
        @endif
    </td>
</tr>
