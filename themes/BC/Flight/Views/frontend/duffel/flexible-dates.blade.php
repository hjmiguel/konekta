@php
    $portuguese = str_starts_with(app()->getLocale(), 'pt');
    $label = fn ($pt, $en) => $portuguese ? $pt : __($en);
@endphp
<section class="kn-flex-dates" data-flex-dates
         data-no-flights="{{ $label('Sem voos', 'No flights') }}"
         data-unavailable="{{ $label('Preço indisponível', 'Price unavailable') }}"
         data-loaded="{{ $label('Comparação de datas concluída.', 'Date comparison complete.') }}"
         aria-labelledby="kn-flex-dates-heading">
    <h2 id="kn-flex-dates-heading">{{ $label('Compare preços por data', 'Compare prices by date') }}</h2>
    <p>{{ $label('Preço mais baixo encontrado para a sua pesquisa.', 'Lowest fare found for your search.') }}</p>
    <div class="kn-flex-dates-grid">
        @foreach($flexDates as $option)
            @php
                $tag = $option['href'] ? 'a' : 'div';
                $departing = \Carbon\Carbon::parse($option['departure'])->locale(app()->getLocale());
                $returning = $option['return'] ? \Carbon\Carbon::parse($option['return'])->locale(app()->getLocale()) : null;
            @endphp
            <{{ $tag }} class="kn-flex-date" data-flex-date
                @if($option['href']) href="{{ $option['href'] }}" @endif
                @if($option['quote']) data-flex-quote="{{ $option['quote'] }}" @endif
                @if($option['price'] !== null) data-flex-price="{{ $option['price'] }}" @endif
                @if($option['selected']) aria-current="date" @endif
                @if($option['past']) aria-disabled="true" @endif>
                <span class="kn-flex-date-day">{{ $departing->translatedFormat('D, d M') }}</span>
                @if($returning)
                    <span class="kn-flex-date-return">{{ __('Return') }} {{ $returning->translatedFormat('d M') }}</span>
                @endif
                <strong data-flex-fare>
                    @if($option['price'] !== null)
                        {{ $pricing->formatAoa($option['price']) }}
                    @elseif($option['past'])
                        {{ $label('Data passada', 'Past date') }}
                    @elseif($option['quote'])
                        {{ $label('A pesquisar…', 'Searching…') }}
                    @else
                        {{ $label('Sem voos', 'No flights') }}
                    @endif
                </strong>
                <span class="kn-flex-date-badge" data-flex-cheapest hidden>{{ $label('Mais barato', 'Lowest fare') }}</span>
            </{{ $tag }}>
        @endforeach
    </div>
    <span class="sr-only" role="status" data-flex-status></span>
</section>

@push('css')
<style>
    .kn-flex-dates { margin: 0 0 24px; padding: 16px; border: 1px solid #e5e4ea; border-radius: 16px; background: #fff; }
    .kn-flex-dates h2 { margin: 0; color: #181827; font-size: 18px; }
    .kn-flex-dates p { margin: 5px 0 12px; color: #575765; font-size: 13px; }
    .kn-flex-dates-grid { display: grid; grid-template-columns: repeat(7, minmax(128px, 1fr)); gap: 8px; overflow-x: auto; padding: 2px; }
    .kn-flex-date { display: flex; flex-direction: column; gap: 3px; min-width: 0; padding: 10px 9px; border: 1px solid #e5e4ea; border-radius: 10px; color: #262536; background: #faf9fb; font-size: 13px; }
    .kn-flex-date:is(:hover, :focus-visible, [aria-current="date"]) { color: #77143f; border-color: #bd285d; text-decoration: none; }
    .kn-flex-date[aria-current="date"] { background: #fcebf2; box-shadow: inset 0 -3px #bd285d; }
    .kn-flex-date[aria-disabled="true"] { color: #666674; }
    .kn-flex-date-day { text-transform: capitalize; font-weight: 600; }
    .kn-flex-date-return { color: #575765; font-size: 12px; }
    .kn-flex-date strong { margin-top: 3px; }
    .kn-flex-date-badge { align-self: start; margin-top: 3px; padding: 1px 6px; border-radius: 99px; background: #e1f3e8; color: #235942; font-size: 11px; font-weight: 600; }
    .kn-flex-date-badge[hidden] { display: none; }
    @media (max-width: 575px) { .kn-flex-dates { padding: 12px; } }
</style>
@endpush

@push('js')
<script>
(() => {
    const comparison = document.querySelector('[data-flex-dates]');
    if (!comparison) return;

    const grid = comparison.querySelector('.kn-flex-dates-grid');
    const selected = grid.querySelector('[aria-current="date"]');
    if (selected && grid.scrollWidth > grid.clientWidth) {
        const distance = selected.getBoundingClientRect().left - grid.getBoundingClientRect().left;
        grid.scrollLeft = distance - (grid.clientWidth - selected.offsetWidth) / 2;
    }

    const dates = [...comparison.querySelectorAll('[data-flex-date]')];
    const queue = dates.filter(date => date.dataset.flexQuote);
    const format = new Intl.NumberFormat('pt-PT', {maximumFractionDigits: 0});

    async function loadDates() {
        while (queue.length) {
            const date = queue.shift();
            const fare = date.querySelector('[data-flex-fare]');
            try {
                const response = await fetch(date.dataset.flexQuote, {
                    headers: {'Accept': 'application/json'},
                    credentials: 'same-origin',
                    signal: AbortSignal.timeout(38000),
                });
                if (!response.ok) throw new Error('Price request failed');
                const {price} = await response.json();
                if (typeof price === 'number' && Number.isFinite(price) && price > 0) {
                    date.dataset.flexPrice = price;
                    fare.textContent = 'Kz ' + format.format(price);
                } else {
                    fare.textContent = comparison.dataset.noFlights;
                }
            } catch {
                fare.textContent = comparison.dataset.unavailable;
            }
        }
    }

    Promise.all([loadDates(), loadDates()]).then(() => {
        const priced = dates.filter(date => date.dataset.flexPrice);
        if (priced.length) {
            const cheapest = Math.min(...priced.map(date => Number(date.dataset.flexPrice)));
            const winner = priced.find(date => Number(date.dataset.flexPrice) === cheapest);
            winner.querySelector('[data-flex-cheapest]').hidden = false;
        }
        comparison.querySelector('[data-flex-status]').textContent = comparison.dataset.loaded;
    });
})();
</script>
@endpush
