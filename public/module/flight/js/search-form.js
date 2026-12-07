let placeListId = 0;

function connectPlaceInput(form, input) {
    const field = input.closest('.kn-flight-place');
    const list = field.querySelector('[data-place-options]');
    const status = field.querySelector('[data-place-status]');
    const options = () => [...list.querySelectorAll('[role="option"]')];
    const codePattern = /^[a-z]{3}$/i;
    let controller;
    let timer;
    let active = -1;

    list.id = `kn-flight-places-${++placeListId}`;
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', input.labels[0].textContent.trim());
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');
    input.pattern = '[A-Za-z]{3}';

    function close() {
        clearTimeout(timer);
        controller?.abort();
        active = -1;
        list.hidden = true;
        list.replaceChildren();
        status.textContent = '';
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }

    function select(option) {
        input.value = option.dataset.code;
        close();
        input.dispatchEvent(new Event('change', {bubbles: true}));
    }

    async function show(query) {
        const request = new AbortController();
        controller = request;
        try {
            const url = new URL(form.dataset.suggestUrl, location.href);
            url.searchParams.set('query', query);
            const response = await fetch(url, {signal: request.signal, headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error('Airport suggestions unavailable');
            const {data} = await response.json();
            if (request.signal.aborted || document.activeElement !== input) return;
            const places = (data ?? []).filter((place) => codePattern.test(place?.iata_code)).slice(0, 8);
            for (const [index, place] of places.entries()) {
                const option = document.createElement('div');
                const name = document.createElement('span');
                const code = document.createElement('strong');
                name.textContent = place.name || place.city_name || place.iata_code;
                code.textContent = place.iata_code;
                option.id = `${list.id}-${index}`;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.dataset.code = place.iata_code.toUpperCase();
                option.append(name, code);
                option.addEventListener('pointerdown', (event) => event.preventDefault());
                option.addEventListener('click', () => select(option));
                list.append(option);
            }
            if (places.length) {
                list.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            } else {
                status.textContent = form.dataset.noPlaces;
            }
        } catch {
            if (!request.signal.aborted) status.textContent = form.dataset.placesUnavailable;
        }
    }

    input.addEventListener('input', () => {
        close();
        const query = input.value.trim();
        if (query.length >= 2) timer = setTimeout(() => show(query), 250);
    });
    input.addEventListener('blur', () => {
        close();
        const code = input.value.trim();
        if (codePattern.test(code)) input.value = code.toUpperCase();
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') return close();
        const entries = options();
        if (!entries.length) return;
        if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            select(entries[active]);
        }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            active = active < 0 ? (step === 1 ? 0 : entries.length - 1) : (active + step + entries.length) % entries.length;
            entries.forEach((option, index) => option.setAttribute('aria-selected', String(active === index)));
            input.setAttribute('aria-activedescendant', entries[active].id);
            entries[active].scrollIntoView({block: 'nearest'});
        }
    });
}

function connectDateRange(form, range, departure, returnDate) {
    const trigger = range.querySelector('summary');
    const valueLabel = range.querySelector('[data-range-value]');
    const prompt = range.querySelector('[data-range-prompt]');
    const calendar = range.querySelector('[data-calendar-months]');
    const panels = [...calendar.querySelectorAll('[data-month-panel]')];
    const wideCalendar = window.matchMedia('(min-width: 768px)');
    const previous = range.querySelector('[data-month-step="-1"]');
    const locale = document.documentElement.lang || 'pt';
    const format = (options) => new Intl.DateTimeFormat(locale, {...options, timeZone: 'UTC'});
    const shortDate = format({day: '2-digit', month: '2-digit', year: 'numeric'});
    const fullDate = format({dateStyle: 'full'});
    const monthName = format({month: 'long', year: 'numeric'});
    const weekday = format({weekday: 'short'});
    const fromISO = (value) => new Date(value + 'T00:00:00Z');
    const iso = (date) => date.toISOString().slice(0, 10);
    const dateAt = (date, month, day) => new Date(Date.UTC(date.getUTCFullYear(), month, day));
    const firstOfMonth = (date, offset = 0) => dateAt(date, date.getUTCMonth() + offset, 1);
    const minimum = fromISO(departure.min);
    let month = firstOfMonth(minimum);
    let selectingReturn = false;

    for (const weekdays of calendar.querySelectorAll('[data-calendar-weekdays]')) {
        for (let day = 4; day <= 10; day++) {
            const cell = document.createElement('span');
            cell.textContent = weekday.format(new Date(Date.UTC(2021, 0, day)));
            weekdays.append(cell);
        }
    }

    function updateValue() {
        const selected = [departure.value, returnDate.value].filter(Boolean);
        valueLabel.textContent = selected.map((date) => shortDate.format(fromISO(date))).join(' – ') || range.dataset.choose;
        prompt.textContent = selectingReturn ? range.dataset.return : range.dataset.departure;
    }

    function renderPanel(panel, visibleMonth) {
        panel.querySelector('[data-calendar-month]').textContent = monthName.format(visibleMonth);
        const cells = document.createDocumentFragment();
        const offset = (visibleMonth.getUTCDay() + 6) % 7;
        for (let index = 0; index < offset; index++) cells.append(document.createElement('span'));
        const length = dateAt(visibleMonth, visibleMonth.getUTCMonth() + 1, 0).getUTCDate();
        for (let day = 1; day <= length; day++) {
            const date = dateAt(visibleMonth, visibleMonth.getUTCMonth(), day);
            const key = iso(date);
            const button = document.createElement('button');
            const endpoint = key === departure.value || key === returnDate.value;
            button.type = 'button';
            button.dataset.calendarDate = key;
            button.textContent = day;
            button.disabled = date < minimum;
            button.setAttribute('aria-label', fullDate.format(date));
            button.setAttribute('aria-pressed', String(endpoint));
            button.classList.toggle('in-range', key > departure.value && key < returnDate.value);
            cells.append(button);
        }
        panel.querySelector('[data-calendar-days]').replaceChildren(cells);
    }

    function renderCalendar(focusDate) {
        previous.disabled = month <= firstOfMonth(minimum);
        for (const [index, panel] of panels.entries()) {
            panel.hidden = index === 1 && !wideCalendar.matches;
            if (!panel.hidden) renderPanel(panel, firstOfMonth(month, index));
        }
        if (focusDate) calendar.querySelector(`[data-month-panel]:not([hidden]) [data-calendar-date="${focusDate}"]`)?.focus();
    }

    range.addEventListener('toggle', () => {
        if (!range.open) return;
        selectingReturn = Boolean(departure.value && !returnDate.value);
        const start = departure.value && departure.value >= iso(minimum) ? departure.value : iso(minimum);
        month = firstOfMonth(fromISO(start));
        updateValue();
        renderCalendar(start);
    });
    wideCalendar.addEventListener('change', () => {
        if (range.open) renderCalendar();
    });
    for (const button of range.querySelectorAll('[data-month-step]')) {
        button.addEventListener('click', () => {
            month = firstOfMonth(month, Number(button.dataset.monthStep));
            renderCalendar();
            if (button.disabled) calendar.querySelector('button:not(:disabled)')?.focus();
        });
    }
    calendar.addEventListener('click', (event) => {
        const button = event.target.closest('[data-calendar-date]');
        if (!button || button.disabled) return;
        const date = button.dataset.calendarDate;
        if (selectingReturn && date >= departure.value) {
            returnDate.value = date;
            selectingReturn = false;
            range.open = false;
            trigger.focus();
        } else {
            departure.value = date;
            returnDate.value = '';
            selectingReturn = true;
            renderCalendar(date);
        }
        updateValue();
        form.dispatchEvent(new Event('change'));
    });
    calendar.addEventListener('keydown', (event) => {
        const offsets = {ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7};
        const offset = offsets[event.key];
        if (offset === undefined || !event.target.dataset.calendarDate) return;
        event.preventDefault();
        const date = fromISO(event.target.dataset.calendarDate);
        date.setUTCDate(date.getUTCDate() + offset);
        if (date < minimum) return;
        if (!calendar.querySelector(`[data-month-panel]:not([hidden]) [data-calendar-date="${iso(date)}"]`)) {
            month = date < month ? firstOfMonth(date) : firstOfMonth(month, 1);
        }
        renderCalendar(iso(date));
    });
    range.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !range.open) return;
        event.preventDefault();
        range.open = false;
        trigger.focus();
    });
    document.addEventListener('pointerdown', (event) => {
        if (!range.contains(event.target)) range.open = false;
    });
    for (const input of [departure, returnDate]) {
        input.addEventListener('invalid', (event) => {
            if (range.hidden) return;
            event.preventDefault();
            range.open = true;
            trigger.focus();
        });
    }
    return (roundTrip) => {
        range.hidden = !roundTrip;
        departure.closest('[data-departure-field]').hidden = roundTrip;
        if (!roundTrip) range.open = false;
        updateValue();
    };
}

function connectFlightSearch(form) {
    const firstLeg = form.querySelector('[data-flight-leg]');
    const extraLegs = form.querySelector('[data-extra-legs]');
    const template = form.querySelector('[data-leg-template]');
    const addButton = form.querySelector('[data-add-leg]');
    const tripTypes = form.querySelector('[data-trip-types]');
    const returnDate = form.elements.return_date;
    const travelers = form.querySelector('.kn-flight-travelers');
    const summary = form.querySelector('[data-traveler-summary]');
    const field = (leg, name) => leg.querySelector(`[data-leg-field="${name}"]`);
    const legRows = () => [firstLeg, ...extraLegs.children];
    const departureDate = field(firstLeg, 'departure_date');
    const today = departureDate.min;
    const dateRange = firstLeg.querySelector('[data-date-range]');
    const updateRangeMode = dateRange ? connectDateRange(form, dateRange, departureDate, returnDate) : null;

    function connectLeg(leg) {
        const origin = field(leg, 'origin');
        const destination = field(leg, 'destination');
        const swap = leg.querySelector('[data-swap-places]');
        connectPlaceInput(form, origin);
        connectPlaceInput(form, destination);
        swap.hidden = false;
        swap.addEventListener('click', () => {
            [origin.value, destination.value] = [destination.value, origin.value];
            updateConstraints();
        });
        leg.querySelector('[data-remove-leg]')?.addEventListener('click', () => {
            leg.remove();
            updateMode();
            addButton.focus();
        });
    }

    function addLeg(focus) {
        const leg = template.content.firstElementChild.cloneNode(true);
        const previous = extraLegs.lastElementChild || firstLeg;
        field(leg, 'origin').value = field(previous, 'destination').value;
        extraLegs.append(leg);
        connectLeg(leg);
        if (focus) {
            updateMode();
            field(leg, 'destination').focus();
        }
    }

    function updateConstraints() {
        let minimum = today;
        for (const leg of legRows()) {
            const departure = field(leg, 'departure_date');
            const origin = field(leg, 'origin').value.trim().toUpperCase();
            const destination = field(leg, 'destination');
            destination.setCustomValidity(origin && origin === destination.value.trim().toUpperCase() ? form.dataset.sameAirport : '');
            departure.min = minimum;
            if (departure.value > minimum) minimum = departure.value;
        }
        returnDate.min = departureDate.value || today;

        const {adults, children, infants, cabin_class: cabin} = form.elements;
        const count = Number(adults.value) + Number(children.value) + Number(infants.value);
        const template = count === 1 ? form.dataset.traveler : form.dataset.travelers;
        summary.textContent = `${template.replace(':count', count)} · ${cabin.selectedOptions[0].textContent}`;
        infants.setCustomValidity(count > 9 || Number(infants.value) > Number(adults.value) ? form.dataset.passengerLimit : '');
    }

    function updateMode() {
        const mode = form.elements.trip_type.value;
        const multiCity = mode === 'multi_city';
        const roundTrip = mode === 'round_trip';
        returnDate.closest('[data-return-field]').hidden = !roundTrip || Boolean(updateRangeMode);
        returnDate.disabled = !roundTrip;
        returnDate.required = roundTrip;
        updateRangeMode?.(roundTrip);
        extraLegs.hidden = !multiCity;
        if (multiCity && !extraLegs.children.length) addLeg(false);
        for (const [index, leg] of [...extraLegs.children].entries()) {
            for (const input of leg.querySelectorAll('input')) {
                input.disabled = !multiCity;
                input.name = `legs[${index}][${input.dataset.legField}]`;
            }
            leg.querySelector('[data-remove-leg]').hidden = extraLegs.children.length <= 1;
        }
        addButton.hidden = !multiCity || extraLegs.children.length >= 3;
        updateConstraints();
    }

    for (const stepper of travelers.querySelectorAll('[data-passenger-stepper]')) {
        const input = stepper.querySelector('input');
        for (const button of stepper.querySelectorAll('[data-step]')) {
            button.hidden = false;
            button.addEventListener('click', () => {
                if (button.dataset.step === 'up') input.stepUp();
                else input.stepDown();
                updateConstraints();
            });
        }
    }
    legRows().forEach(connectLeg);
    addButton.addEventListener('click', () => addLeg(true));
    tripTypes.addEventListener('change', updateMode);
    tripTypes.hidden = false;
    form.addEventListener('input', updateConstraints);
    form.addEventListener('change', updateConstraints);
    travelers.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && travelers.open) {
            travelers.open = false;
            travelers.querySelector('summary').focus();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (!travelers.contains(event.target)) travelers.open = false;
    });
    form.addEventListener('invalid', (event) => {
        if (travelers.contains(event.target)) travelers.open = true;
    }, true);
    window.addEventListener('pageshow', updateMode);
    updateMode();
}

document.querySelectorAll('[data-flight-search]').forEach(connectFlightSearch);

document.querySelectorAll('.duffel-destination-chip[data-destination]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.closest('.duffel-flights')?.querySelector('[data-flight-search] [data-leg-field="destination"]');
        if (!input) return;
        input.value = button.dataset.destination;
        input.dispatchEvent(new Event('change', {bubbles: true}));
        input.focus();
    });
});
