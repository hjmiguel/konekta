@php
    $airportCodes = [
        'lisboa' => 'LIS',
        'porto' => 'OPO',
        'rio-de-janeiro' => 'GIG',
        'cidade-do-cabo' => 'CPT',
        'bruxelas' => 'BRU',
        'berlim' => 'BER',
    ];
    $homeAction = ltrim((string) request()->route()?->getActionName(), '\\');
    $locationSlugs = collect($rows ?? [])->pluck('slug');
    $showFeaturedFlights = $homeAction === \App\Http\Controllers\HomeController::class.'@index'
        && $to_location_detail
        && $locationSlugs->contains('lisboa')
        && $locationSlugs->contains('porto')
        && $locationSlugs->diff(array_keys($airportCodes))->isEmpty()
        && \Illuminate\Support\Facades\Route::has('flight.search');
@endphp
@if($showFeaturedFlights)
    @php
        [$airlineHeading, $flightHeading, $flightIntro, $searchLabel, $fromLuanda] = match (strtolower(substr(app()->getLocale(), 0, 2))) {
            'pt' => ['Companhias aéreas em destaque', 'Voos em destaque', 'Seleccionámos estes destinos para si.', 'Pesquisar voos', 'A partir de Luanda'],
            'fr' => ['Compagnies aériennes à la une', 'Vols à la une', 'Des destinations sélectionnées pour vous.', 'Rechercher des vols', 'Au départ de Luanda'],
            default => ['Featured Airlines', 'Featured Flights', 'These alluring destinations are picked just for you.', 'Search flights', 'From Luanda'],
        };
        $airlines = [
            'DT' => 'TAAG Angola Airlines',
            'TP' => 'TAP Air Portugal',
            'EK' => 'Emirates',
            'AF' => 'Air France',
            'LH' => 'Lufthansa',
            'QR' => 'Qatar Airways',
            'ET' => 'Ethiopian Airlines',
            'TK' => 'Turkish Airlines',
        ];
        $airlineAssets = 'https://assets.duffel.com/img/airlines/for-light-background/full-color-logo/';
    @endphp
    <div class="container kn-featured-home">
        <section class="kn-featured-airlines" aria-labelledby="kn-featured-airlines">
            <h2 id="kn-featured-airlines">{{ $airlineHeading }}</h2>
            <ul>
                @foreach($airlines as $code => $airline)
                    <li>
                        <img src="{{ $airlineAssets.$code.'.svg' }}" alt="" width="66" height="42" loading="lazy" referrerpolicy="no-referrer">
                        <span>{{ $airline }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="kn-home-flights" aria-labelledby="kn-featured-flights">
            <header>
                <h2 id="kn-featured-flights">{{ $flightHeading }}</h2>
                <p>{{ $flightIntro }}</p>
            </header>
            <div class="kn-home-flight-grid">
                @foreach($rows as $location)
                    @php
                        $translation = $location->translate();
                        $imageUrl = $location->getImageUrl();
                        $airport = $airportCodes[$location->slug];
                        $searchUrl = route('flight.search', ['origin' => 'LAD', 'destination' => $airport]);
                    @endphp
                    <a class="kn-home-flight-card" href="{{ $searchUrl }}" aria-label="{{ $searchLabel }} · {{ $fromLuanda }} → {{ $translation->name }}">
                        @if($imageUrl)
                            <img src="{{ $imageUrl }}" alt="" width="400" height="230" loading="lazy">
                        @endif
                        <div class="kn-home-flight-text">
                            <span>{{ $fromLuanda }}</span>
                            <div><h3>{{ $translation->name }}</h3><span>{{ $airport }}</span></div>
                        </div>
                        <span class="kn-home-flight-action" aria-hidden="true">{{ $searchLabel }} <i class="fa fa-long-arrow-right"></i></span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
@else
<div class="container">
    <div class="bc-list-locations @if(!empty($layout)) {{ $layout }} @endif">
        <div class="title">
            {{$title}}
        </div>
        @if(!empty($desc))
            <div class="sub-title">
                {{$desc}}
            </div>
        @endif
        @if(!empty($rows))
            <div class="list-item">
                <div class="row">
                    @foreach($rows as $key=>$row)
                        <?php
                        $size_col = 4;
                        if( !empty($layout) and (  $layout == "style_2" or $layout == "style_3" or $layout == "style_4" )){
                            $size_col = 4;
                        }else{
                            if($key == 0){
                                $size_col = 8;
                            }
                        }
                        ?>
                        <div class="col-lg-{{$size_col}} col-md-6">
                            @include('Location::frontend.blocks.list-locations.loop')
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endif
