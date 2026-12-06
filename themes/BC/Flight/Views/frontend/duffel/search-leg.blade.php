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
    <label class="kn-flight-date">
        <span>{{ __('Departure') }}</span>
        <input type="date" name="{{ $fieldName('departure_date') }}" data-leg-field="departure_date"
               min="{{ $today }}" value="{{ $value($prefix.'departure_date') }}" required>
    </label>
    @if($isFirst)
        <label class="kn-flight-date" data-return-field>
            <span>{{ __('Return') }}</span>
            <input type="date" name="return_date" min="{{ $today }}" value="{{ $value('return_date') }}">
        </label>
    @else
        <button type="button" class="kn-flight-remove" data-remove-leg aria-label="{{ __('Remove flight') }}" hidden>×</button>
    @endif
</div>
