<div class="bc-more-book-mobile">
    <div class="container">
        <div class="left">
            <div class="g-price">
                <div class="prefix">
                    <span class="fr_text">{{__("from")}}</span>
                </div>
                <div class="price ml-1">
                    @if($row->isQuoteOnly())
                        <strong>{{ __('On request') }}</strong>
                    @else
                        @if($row->price_per_hour > 0)<div><strong>{{ format_money($row->price_per_hour) }}</strong><small>{{ __("/per hour") }}</small></div>@endif
                        @if($row->price_per_day > 0)<div><strong>{{ format_money($row->price_per_day) }}</strong><small>{{ __("/per day") }}</small></div>@endif
                    @endif
                </div>
            </div>
        </div>
        <div class="right">
            @if(!$row->isQuoteOnly() && $row->getBookingEnquiryType() === "book")
                <a class="btn btn-primary bc-button-book-mobile">{{__("Book Now")}}</a>
            @else
                <a class="btn btn-primary" data-toggle="modal" data-target="#enquiry_form_modal">{{ $row->isQuoteOnly() ? __('Request a quote') : __('Contact Now') }}</a>
            @endif
        </div>
    </div>
</div>
