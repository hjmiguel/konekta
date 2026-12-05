<div class="b-footer" style="margin-top:0px">
    <div class="b-container">
        @php $email_footer = setting_item_with_lang('email_footer'); @endphp
        @if($email_footer)
            {!! $email_footer !!}
        @else
            <p style="text-align:center">{{ __('Konekta · BTouch, Luanda') }}</p>
        @endif
    </div>
</div>