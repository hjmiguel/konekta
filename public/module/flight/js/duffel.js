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
