<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $html_class ?? '' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php event(new \Modules\Layout\Events\LayoutBeginHead()); @endphp

    @include('Layout::parts.favicon')

    @include('Layout::parts.seo-meta')
    <link href="{{ asset('libs/bootstrap/css/bootstrap.css') }}" rel="stylesheet">
    <link href="{{ asset('libs/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
    <link href="{{ asset('libs/ionicons/css/ionicons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('libs/icofont/icofont.min.css') }}" rel="stylesheet">
    <link href="{{ asset('libs/select2/css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ asset('themes/bc/dist/frontend/css/notification.css') }}" rel="newest stylesheet">
    <link href="{{ asset('themes/bc/dist/frontend/css/app.css?_ver=' . config('app.asset_version')) }}" rel="stylesheet">

    <link rel="stylesheet" type="text/css" href="{{ asset('libs/daterange/daterangepicker.css') }}">
    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel='stylesheet' id='google-font-css-css'
        href='https://fonts.googleapis.com/css?family=Poppins%3A300%2C400%2C500%2C600&display=swap' type='text/css'
        media='all' />

    @if (setting_item('cookie_agreement_type') == 'cookie_consent')
        <link rel="stylesheet" href="{{ asset('libs/cookie-consent/cookieconsent.css') }}" media="print"
            onload="this.media='all'">
    @endif

    {!! \App\Helpers\Assets::css() !!}
    {!! \App\Helpers\Assets::js() !!}
    @include('Layout::parts.global-script')
    <!-- Styles -->
    @stack('css')
    {{-- Custom Style --}}
    <link href="{{ route('core.style.customCss') }}" rel="stylesheet">
    <link href="{{ asset('libs/carousel-2/owl.carousel.css') }}" rel="stylesheet">
    @if (setting_item_with_lang('enable_rtl'))
        <link href="{{ asset('themes/bc/dist/frontend/css/rtl.css') }}" rel="stylesheet">
    @endif
    @if (!is_demo_mode())
        {!! setting_item('head_scripts') !!}
        {!! setting_item_with_lang_raw('head_scripts') !!}
    @endif

    @php $knCssVersion = @filemtime(public_path('themes/konekta/css/konekta.css')) ?: '20261019'; @endphp
    <link rel="stylesheet" href="{{ asset('themes/konekta/css/konekta.css') }}?v={{ $knCssVersion }}">

</head>

<body
    class="frontend-page {{ !empty($row->header_style) ? 'header-' . $row->header_style : 'header-normal' }} {{ $body_class ?? '' }} @if (setting_item_with_lang('enable_rtl')) is-rtl @endif @if (is_api()) is_api @endif">
    @if (!is_demo_mode())
        {!! setting_item('body_scripts') !!}
        {!! setting_item_with_lang_raw('body_scripts') !!}
    @endif
    <div class="bc_wrap">
        @if (auth()->user() and (!empty($adminbar_buttons) || is_admin()) and empty(request('preview')))
            @include('Layout::parts.adminbar')
        @endif
        @if (!is_api())
            @include('Layout::parts.topbar')
            @include('Layout::parts.header')
        @endif

        @yield('content')

        @include('Layout::parts.footer')
    </div>
    @php $knJsVersion = @filemtime(public_path('themes/konekta/js/konekta.js')) ?: '20261019'; @endphp
    <script>
        @php
            $knI18n = [
                'share' => __('Konekta.share'), 'save' => __('Konekta.save'), 'all_photos' => __('Konekta.all_photos'),
                'link_copied' => __('Konekta.link_copied'), 'copy_link' => __('Konekta.copy_link'),
                'type_hotel' => __('Konekta.type_hotel'), 'type_space' => __('Konekta.type_space'),
                'type_boat' => __('Konekta.type_boat'), 'type_tour' => __('Konekta.type_tour'),
                'type_event' => __('Konekta.type_event'), 'type_car' => __('Konekta.type_car'), 'in_city' => __('Konekta.in_city'),
                'reviews' => __('Konekta.reviews'), 'new_listing' => __('Konekta.new_listing'), 'team' => __('Konekta.team'),
                'host' => __('Konekta.host'), 'verified_partner' => __('Konekta.verified_partner'),
                'pool' => __('Konekta.pool'), 'pool_desc' => __('Konekta.pool_desc'), 'sea' => __('Konekta.sea'),
                'sea_desc' => __('Konekta.sea_desc'), 'air_conditioning' => __('Konekta.air_conditioning'),
                'air_desc' => __('Konekta.air_desc'), 'wifi' => __('Konekta.wifi'), 'wifi_desc' => __('Konekta.wifi_desc'),
                'kitchen' => __('Konekta.kitchen'), 'kitchen_desc' => __('Konekta.kitchen_desc'),
                'restaurant' => __('Konekta.restaurant'), 'restaurant_desc' => __('Konekta.restaurant_desc'),
                'reception' => __('Konekta.reception'), 'reception_desc' => __('Konekta.reception_desc'),
                'guided' => __('Konekta.guided'), 'guided_desc' => __('Konekta.guided_desc'),
                'show_more' => __('Konekta.show_more'), 'show_less' => __('Konekta.show_less'),
                'show_amenities' => __('Konekta.show_amenities'), 'photos' => __('Konekta.photos'),
                'amenities' => __('Konekta.amenities'), 'location' => __('Konekta.location'), 'book' => __('Konekta.book'),
                'see_rooms' => __('Konekta.see_rooms'),
                'total' => __('Konekta.total'), 'from' => __('Konekta.from'), 'night' => __('Konekta.night'),
                'check_in' => __('Konekta.check_in'), 'checkout' => __('Konekta.checkout'), 'guests' => __('Konekta.guests'),
                'date' => __('Konekta.date'), 'people' => __('Konekta.people'), 'tickets' => __('Konekta.tickets'),
                'pick_up' => __('Konekta.pick_up'), 'drop_off' => __('Konekta.drop_off'), 'reserve' => __('Konekta.reserve'),
                'not_charged' => __('Konekta.not_charged'), 'report_listing' => __('Konekta.report_listing'),
                'below_average' => __('Konekta.below_average'), 'special_price' => __('Konekta.special_price'), 'close' => __('Konekta.close'), 'select_date' => __('Konekta.select_date')
            ];
        @endphp
        window.KN_I18N = @json($knI18n);
        window.KN_CONFIG = {
            whatsapp: @json((string) setting_item('konekta_whatsapp', '')),
            reportEmail: @json((string) setting_item('konekta_report_email', 'info@btouch.ao')),
            inspiration: @json((bool) setting_item('konekta_inspiration_enabled', '1')),
            autoPriceBadge: @json((bool) setting_item('konekta_price_badge_enabled', '1')),
            priceThreshold: @json((float) setting_item('konekta_price_badge_threshold', '5'))
        };
    </script>
    <script src="{{ asset('themes/konekta/js/konekta.js') }}?v={{ $knJsVersion }}" defer></script>
    @include('demo_script')
</body>

</html>
