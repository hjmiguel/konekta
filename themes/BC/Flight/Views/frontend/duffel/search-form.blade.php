@once('konekta-flight-search-assets')
    @push('css')
        <link rel="stylesheet" href="{{ asset('module/flight/css/search-form.css?v=3') }}">
    @endpush
    @push('js')
        <script src="{{ asset('module/flight/js/search-form.js?v=2') }}" defer></script>
    @endpush
@endonce

@php
    $value = function ($key, $default = '') use ($searchInput) {
        $value = old($key, data_get($searchInput, $key, $default));
        return is_scalar($value) ? (string) $value : $default;
    };
    $tripType = $value('trip_type', ($value('departure_date') && !$value('return_date')) ? 'one_way' : 'round_trip');
    $tripTypes = ['round_trip' => __('Round trip'), 'one_way' => __('One-way'), 'multi_city' => __('Multi-city')];
    $tripType = isset($tripTypes[$tripType]) ? $tripType : 'round_trip';
    $cabinClasses = ['economy' => __('Economy'), 'premium_economy' => __('Premium economy'), 'business' => __('Business'), 'first' => __('First')];
    $today = now()->toDateString();
    $additionalLegs = old('legs', $searchInput['legs'] ?? []);
    $legCount = is_array($additionalLegs) ? min(count($additionalLegs), 3) : 0;
@endphp

<form method="get" action="{{ route('flight.duffel.results') }}" class="kn-flight-search" data-flight-search
      data-suggest-url="{{ route('flight.duffel.suggestions') }}"
      data-traveler="{{ __(':count traveler') }}" data-travelers="{{ __(':count travelers') }}"
      data-same-airport="{{ __('Choose a different destination.') }}"
      data-passenger-limit="{{ __('Duffel allows up to 9 passengers and one infant per adult.') }}"
      data-no-places="{{ __('No matching airports or cities.') }}"
      data-places-unavailable="{{ __('Airport suggestions are temporarily unavailable. Enter an IATA code.') }}">
    @if($showTestNotice ?? false)
        <p class="kn-flight-notice">{{ __('Test mode: flights are not real') }}</p>
    @endif
    <fieldset class="kn-flight-types" data-trip-types hidden>
        <legend class="sr-only">{{ __('Trip type') }}</legend>
        @foreach($tripTypes as $type => $label)
            <label>
                <input type="radio" name="trip_type" value="{{ $type }}" @checked($tripType === $type)>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </fieldset>

    <div class="kn-flight-primary">
        @include('Flight::frontend.duffel.search-leg', ['prefix' => '', 'isFirst' => true])
        <details class="kn-flight-travelers" @if($errors->hasAny(['adults', 'children', 'infants', 'cabin_class'])) open @endif>
            <summary class="kn-flight-date">
                <span>{{ __('Travelers and cabin class') }}</span>
                <span class="kn-flight-traveler-value">
                    <span data-traveler-summary>{{ __('Choose') }}</span>
                    <i class="fa fa-user-o" aria-hidden="true"></i>
                </span>
            </summary>
            <div class="kn-flight-traveler-panel">
                @foreach(['adults' => [__('Adults'), __('12 years and older'), 1], 'children' => [__('Children'), __('2 to 11 years'), 0], 'infants' => [__('Infants'), __('Under 2 years'), 0]] as $name => [$label, $age, $minimum])
                    <div class="kn-flight-passenger">
                        <span>{{ $label }}<small>{{ $age }}</small></span>
                        <div class="kn-flight-stepper" data-passenger-stepper>
                            <button type="button" data-step="down" aria-label="{{ __('Fewer :travelers', ['travelers' => $label]) }}" hidden>−</button>
                            <input type="number" name="{{ $name }}" aria-label="{{ $label }}" value="{{ $value($name, $minimum) }}"
                                   min="{{ $minimum }}" max="{{ $name === 'adults' ? 9 : 8 }}" required>
                            <button type="button" data-step="up" aria-label="{{ __('More :travelers', ['travelers' => $label]) }}" hidden>+</button>
                        </div>
                    </div>
                @endforeach
                <label class="kn-flight-cabin">
                    {{ __('Cabin class') }}
                    <select name="cabin_class">
                        @foreach($cabinClasses as $class => $label)
                            <option value="{{ $class }}" @selected($value('cabin_class', 'economy') === $class)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </details>
    </div>

    <div class="kn-flight-legs" data-extra-legs @if($tripType !== 'multi_city') hidden @endif>
        @for($index = 0; $index < $legCount; $index++)
            @include('Flight::frontend.duffel.search-leg', ['prefix' => 'legs.'.$index.'.', 'isFirst' => false])
        @endfor
    </div>
    <template data-leg-template>
        @include('Flight::frontend.duffel.search-leg', ['prefix' => 'legs.__index__.', 'isFirst' => false])
    </template>
    <button type="button" class="kn-flight-add" data-add-leg hidden>+ {{ __('Add flight') }}</button>

    <div class="kn-flight-footer">
        <div class="kn-flight-options">
            <label><input type="checkbox" name="stops" value="0" @checked($value('stops') === '0')> {{ __('Direct flights only') }}</label>
            <label><input type="checkbox" name="checked_bag" value="1" @checked($value('checked_bag') === '1')> {{ __('Checked baggage included') }}</label>
        </div>
        <button class="btn btn-primary kn-flight-submit" type="submit">
            <i class="fa fa-search" aria-hidden="true"></i> {{ __('Search flights') }}
        </button>
    </div>
</form>
