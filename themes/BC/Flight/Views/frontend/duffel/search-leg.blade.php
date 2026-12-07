@php
    $fieldName = fn ($field) => $isFirst ? $field : 'legs['.explode('.', $prefix)[1].']['.$field.']';
@endphp
<div class="kn-flight-leg" data-flight-leg>
    @foreach(['origin' => __('Departure city or airport'), 'destination' => __('Arrival city or airport')] as $field => $label)
        <div class="kn-flight-place">
            <label>
                <span>{{ $label }}</span>
                <input name="{{ $fieldName($field) }}" data-leg-field="{{ $field }}"
                       value="{{ $value($prefix.$field, $field === 'origin' && $isFirst ? 'LAD' : '') }}"
                       placeholder="{{ __('City or airport') }}" title="{{ __('Select a city or airport, or enter its three-letter IATA code.') }}" autocomplete="off" spellcheck="false" maxlength="80" required>
            </label>
            <div class="kn-flight-suggestions" data-place-options hidden></div>
            <span class="sr-only" role="status" data-place-status></span>
        </div>
        @if($field === 'origin')
            <button type="button" class="kn-flight-swap" data-swap-places aria-label="{{ __('Swap airports') }}" hidden>⇄</button>
        @endif
    @endforeach
    <label class="kn-flight-date" data-departure-field>
        <span>{{ __('Departure') }}</span>
        <input type="date" name="{{ $fieldName('departure_date') }}" data-leg-field="departure_date"
               min="{{ $today }}" value="{{ $value($prefix.'departure_date') }}" required>
    </label>
    @if($isFirst)
        <label class="kn-flight-date" data-return-field>
            <span>{{ __('Return') }}</span>
            <input type="date" name="return_date" min="{{ $today }}" value="{{ $value('return_date') }}">
        </label>
        <details class="kn-flight-date-range" data-date-range
                 data-choose="{{ __('Choose') }}" data-departure="{{ __('Departure') }}" data-return="{{ __('Return') }}" hidden>
            <summary class="kn-flight-date">
                <span>{{ __('Departure') }} – {{ __('Return') }}</span>
                <span class="kn-flight-date-value">
                    <span data-range-value>{{ __('Choose') }}</span>
                    <i class="fa fa-calendar-o" aria-hidden="true"></i>
                </span>
            </summary>
            <div class="kn-flight-calendar">
                <div class="kn-flight-calendar-header">
                    <button type="button" data-month-step="-1" aria-label="{{ __('Previous') }}">‹</button>
                    <p data-range-prompt aria-live="polite"></p>
                    <button type="button" data-month-step="1" aria-label="{{ __('Next') }}">›</button>
                </div>
                <div class="kn-flight-calendar-months" data-calendar-months>
                    @for($month = 0; $month < 2; $month++)
                        <div data-month-panel>
                            <strong data-calendar-month></strong>
                            <div class="kn-flight-calendar-grid" data-calendar-weekdays aria-hidden="true"></div>
                            <div class="kn-flight-calendar-grid" data-calendar-days></div>
                        </div>
                    @endfor
                </div>
            </div>
        </details>
    @else
        <button type="button" class="kn-flight-remove" data-remove-leg aria-label="{{ __('Remove flight') }}" hidden>×</button>
    @endif
</div>
