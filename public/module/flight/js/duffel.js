(function(){
    'use strict';
    document.querySelectorAll('[data-suggest-url]').forEach(function(input){
        var box=document.querySelector('[data-for="'+input.id+'"]');
        if(!box)return;
        var timer;
        var active=-1;
        input.addEventListener('input',function(){
            window.clearTimeout(timer);
            var query=input.value.trim();
            active=-1;
            box.replaceChildren();
            if(query.length<2){box.innerHTML='';return;}
            timer=window.setTimeout(function(){
                fetch(input.dataset.suggestUrl+'?query='+encodeURIComponent(query),{headers:{'Accept':'application/json'}})
                    .then(function(response){return response.ok?response.json():{data:[]};})
                    .then(function(result){
                        if(input.value.trim()!==query || document.activeElement!==input)return;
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
        input.addEventListener('keydown',function(event){
            var buttons=box.querySelectorAll('button');
            if(event.key==='Escape'){box.replaceChildren();active=-1;return;}
            if(!buttons.length)return;
            if(event.key==='ArrowDown'||event.key==='ArrowUp'){
                event.preventDefault();
                active=(active<0&&event.key==='ArrowUp')?buttons.length-1:(active+(event.key==='ArrowDown'?1:-1)+buttons.length)%buttons.length;
                buttons.forEach(function(button,index){button.classList.toggle('active',index===active);});
                buttons[active].scrollIntoView({block:'nearest'});
            }
            if(event.key==='Enter'&&active>=0){event.preventDefault();buttons[active].click();active=-1;}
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

document.querySelectorAll('[data-swap-airports]').forEach((button) => {
    button.addEventListener('click', () => {
        const origin = document.getElementById('duffel-origin');
        const destination = document.getElementById('duffel-destination');
        if (origin && destination) [origin.value, destination.value] = [destination.value, origin.value];
    });
});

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

document.querySelectorAll('[data-passenger-wizard]').forEach((form) => {
    const panels = [...form.querySelectorAll('[data-passenger-step]')];
    const progress = form.querySelector('[data-step-progress]');
    const previous = form.querySelector('[data-step-back]');
    const next = form.querySelector('[data-step-next]');
    const review = form.querySelector('[data-review-travelers]');
    const actions = form.querySelector('[data-wizard-actions]');
    if (!panels.length || !progress || !previous || !next || !review || !actions) return;
    const last = panels.length - 1;
    let step = 0;

    function render(focus = false) {
        panels.forEach((panel, index) => { panel.hidden = index !== step; });
        previous.hidden = step === 0;
        next.hidden = step === last;
        progress.textContent = `${step + 1} / ${panels.length}`;
        if (step === last) {
            const fields = new FormData(form);
            const contact = document.createElement('li');
            contact.textContent = [fields.get('first_name'), fields.get('last_name'), fields.get('email'), fields.get('phone')].filter(Boolean).join(' · ');
            review.replaceChildren(contact);
            for (let index = 0; index < last - 1; index++) {
                const get = (name) => fields.get(`passengers[${index}][${name}]`);
                const item = document.createElement('li');
                item.textContent = `${get('given_name')} ${get('family_name')} · ${get('born_on')}`;
                review.append(item);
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

    function advance() {
        const invalid = valid(panels[step]);
        if (invalid) return invalid.reportValidity();
        if (step < last) {
            step++;
            render(true);
        }
    }

    form.noValidate = true;
    actions.hidden = false;
    previous.addEventListener('click', () => {
        if (step > 0) {
            step--;
            render(true);
        }
    });
    next.addEventListener('click', advance);
    form.addEventListener('submit', (event) => {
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
            invalid.reportValidity();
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
