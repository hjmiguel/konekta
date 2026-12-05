<div class="" style="">
    <div class="b-container">
        <div class="b-header">
            @php
                $email_header = setting_item_with_lang('email_header');
                $email_logo = get_file_url(setting_item('logo_id'));
                if ($email_logo && !preg_match('#^https?://#i', $email_logo)) $email_logo = url($email_logo);
            @endphp
            @if($email_header)
                {!! $email_header !!}
            @elseif($email_logo)
                <a href="{{ url('/') }}" style="display:inline-block;background:#fff;border-radius:8px;padding:7px 12px;line-height:0">
                    <img src="{{ $email_logo }}" alt="Konekta" style="max-height:48px;width:auto;max-width:220px">
                </a>
            @else
                <h1 class="site-title">Konekta</h1>
            @endif
        </div>
    </div>
</div>
