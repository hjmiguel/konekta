(function(){
    'use strict';
    document.querySelectorAll('[data-suggest-url]').forEach(function(input){
        var box=document.querySelector('[data-for="'+input.id+'"]');
        if(!box)return;
        var timer;
        input.addEventListener('input',function(){
            window.clearTimeout(timer);
            var query=input.value.trim();
            if(query.length<2){box.innerHTML='';return;}
            timer=window.setTimeout(function(){
                fetch(input.dataset.suggestUrl+'?query='+encodeURIComponent(query),{headers:{'Accept':'application/json'}})
                    .then(function(response){return response.ok?response.json():{data:[]};})
                    .then(function(result){
                        box.innerHTML='';
                        (result.data||[]).slice(0,8).forEach(function(place){
                            if(!place.iata_code)return;
                            var button=document.createElement('button');
                            button.type='button';
                            button.textContent=(place.name||place.city_name||place.iata_code)+' · '+place.iata_code;
                            button.addEventListener('click',function(){input.value=place.iata_code;box.innerHTML='';});
                            box.appendChild(button);
                        });
                    }).catch(function(){box.innerHTML='';});
            },250);
        });
        document.addEventListener('click',function(event){if(!box.contains(event.target)&&event.target!==input)box.innerHTML='';});
    });
    document.querySelectorAll('[data-destination]').forEach(function(button){
        button.addEventListener('click',function(){var dest=document.getElementById('duffel-destination');if(dest){dest.value=button.dataset.destination;dest.focus();}});
    });
    document.querySelectorAll('[data-countdown]').forEach(function(el){
        var end=Date.parse(el.dataset.countdown);
        if(!Number.isFinite(end))return;
        var time=el.querySelector('time');
        function update(){var seconds=Math.max(0,Math.floor((end-Date.now())/1000));if(time){time.textContent=seconds<60?seconds+'s':Math.floor(seconds/60)+'m '+(seconds%60)+'s';}if(seconds===0)el.classList.add('text-danger');}
        update();window.setInterval(update,1000);
    });
})();

document.querySelectorAll('[data-carrier-logo]').forEach((logo) => {
    const fallback = logo.parentElement.querySelector('[data-carrier-fallback]');
    function sync() {
        const loaded = logo.naturalWidth > 0;
        logo.hidden = !loaded;
        if (fallback) fallback.hidden = loaded;
    }
    logo.addEventListener('load', sync);
    logo.addEventListener('error', sync);
    if (logo.complete) sync();
});

document.querySelectorAll('[data-traveler-index]').forEach((traveler) => {
    const title = traveler.querySelector('[data-traveler-title]');
    const gender = traveler.querySelector('[data-traveler-gender]');
    if (!title || !gender) return;

    const linkedGender = () => title.selectedOptions[0]?.dataset.gender;
    if (!gender.value && linkedGender()) gender.value = linkedGender();

    title.addEventListener('change', () => {
        if (linkedGender()) gender.value = linkedGender();
    });
    gender.addEventListener('change', () => {
        if (gender.value && linkedGender() && gender.value !== linkedGender()) title.value = '';
    });
});

document.querySelectorAll('[data-passenger-wizard]').forEach((form) => {
    const panels = [...form.querySelectorAll('[data-passenger-step]')];
    const progress = form.querySelector('[data-step-progress]');
    const previous = form.querySelector('[data-step-back]');
    const next = form.querySelector('[data-step-next]');
    const review = form.querySelector('[data-review-travelers]');
    const actions = form.querySelector('[data-wizard-actions]');
    if (!panels.length || !progress || !previous || !next || !review || !actions) return;
    const last = panels.length - 1;
    const authRequired = form.hasAttribute('data-auth-required');
    let step = form.hasAttribute('data-resume-review') ? last : 0;
    let returnToReview = false;
    const nextText = next.textContent;

    function render(focus = false) {
        panels.forEach((panel, index) => { panel.hidden = index !== step; });
        previous.hidden = authRequired || (step === 0 && !returnToReview);
        next.hidden = step === last;
        next.textContent = returnToReview
            ? (panels[last].querySelector('h2')?.textContent || nextText)
            : (panels[step].dataset.nextLabel || nextText);
        for (const label of form.querySelectorAll('[data-phase-label]')) {
            if (label.dataset.phaseLabel === panels[step].dataset.checkoutPhase) label.setAttribute('aria-current', 'step');
            else label.removeAttribute('aria-current');
        }
        progress.textContent = `${step + 1} / ${panels.length}`;
        if (step === last) {
            const itinerary = form.closest('.kn-checkout-grid')?.querySelector('.kn-checkout-offer-details');
            if (itinerary) itinerary.open = true;
            const fields = new FormData(form);
            function reviewItem(text, editLabel, panelIndex) {
                const item = document.createElement('li');
                const summary = document.createElement('span');
                summary.textContent = text;
                item.append(summary);
                if (!authRequired && editLabel && panelIndex >= 0) {
                    const edit = document.createElement('button');
                    edit.type = 'button';
                    edit.textContent = editLabel;
                    edit.addEventListener('click', () => {
                        step = panelIndex;
                        returnToReview = true;
                        render(true);
                    });
                    item.append(edit);
                }
                return item;
            }

            const contact = [fields.get('first_name'), fields.get('last_name'), fields.get('email'), fields.get('phone')].filter(Boolean).join(' · ');
            review.replaceChildren(reviewItem(contact, form.dataset.editContact, 0));
            const travelers = [...form.querySelectorAll('[data-traveler-index]')];
            const travelerIndexes = travelers.length
                ? travelers.map((traveler) => traveler.dataset.travelerIndex)
                : Array.from({length: last - 1}, (_, index) => index);
            for (const index of travelerIndexes) {
                const get = (name) => fields.get(`passengers[${index}][${name}]`);
                const panelIndex = panels.findIndex((panel) => panel.dataset.travelerIndex === String(index));
                const edit = form.dataset.editTraveler ? `${form.dataset.editTraveler} ${Number(index) + 1}` : '';
                review.append(reviewItem(`${get('given_name')} ${get('family_name')} · ${get('born_on')}`, edit, panelIndex));
            }
        }
        if (focus) {
            const title = panels[step].querySelector('h2');
            if (title) {
                title.tabIndex = -1;
                title.focus();
            }
        }
    }

    function valid(panel) {
        return [...panel.querySelectorAll('input, select')].find((field) => !field.checkValidity());
    }

    function reportInvalid(field) {
        const disclosure = field.closest('details');
        if (disclosure) disclosure.open = true;
        field.reportValidity();
    }

    function advance() {
        const invalid = valid(panels[step]);
        if (invalid) return reportInvalid(invalid);
        if (step < last) {
            step = returnToReview ? last : step + 1;
            returnToReview = false;
            render(true);
        }
    }

    form.noValidate = true;
    actions.hidden = false;
    previous.addEventListener('click', () => {
        if (step > 0 || returnToReview) {
            step = returnToReview ? last : step - 1;
            returnToReview = false;
            render(true);
        }
    });
    next.addEventListener('click', advance);
    form.addEventListener('submit', (event) => {
        if (authRequired) {
            event.preventDefault();
            return;
        }
        if (step < last) {
            event.preventDefault();
            advance();
            return;
        }
        for (const [index, panel] of panels.entries()) {
            const invalid = valid(panel);
            if (!invalid) continue;
            event.preventDefault();
            step = index;
            render(true);
            reportInvalid(invalid);
            return;
        }
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
        } else {
            form.dataset.submitting = 'true';
        }
    });
    window.addEventListener('pageshow', () => { delete form.dataset.submitting; });
    render();
});
