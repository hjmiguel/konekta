/* Konekta: página de detalhe estilo Airbnb (fase 1) */
(function(){
var det=document.querySelector('[class*="bc_detail_"]');if(!det)return;
var type=(det.className.match(/bc_detail_(\w+)/)||[])[1]||'';
var LABEL={hotel:'Alojamento',space:'Espaço para eventos',boat:'Experiência',tour:'Tour',event:'Evento',car:'Rent-a-Car'};
function txt(e){return e?e.textContent.replace(/\s+/g,' ').trim():'';}
function init(tries){
 if(document.getElementById('kn-top'))return;
 var fe=window.jQuery&&jQuery('.g-gallery .fotorama').data('fotorama');
 if(!fe&&(tries||0)<30)return setTimeout(function(){init((tries||0)+1)},250);
 var imgs=fe?fe.data.map(function(x){return x.img}):[];
 var row=document.querySelector('.bc_content > .container > .row');if(!row)return;
 var left=row.children[0],right=row.children[1];
 var h1=document.querySelector('.g-header h1');var addr=txt(document.querySelector('.g-header .address'));
 document.body.classList.add('kn-detail','kn-type-'+type);
 /* topo: título + ações + mosaico */
 var top=document.createElement('div');top.id='kn-top';
 var h='<div class="kn-titlebar"><h1>'+(h1?h1.innerHTML:'')+'</h1><div class="kn-actions"><a href="#" class="kn-share"><i class="fa fa-share-square-o"></i> Partilhar</a><a href="#" class="kn-save"><i class="fa fa-heart-o"></i> Guardar</a></div></div>';
 var n=Math.min(imgs.length,5);if(n===4)n=3;if(n===2)n=1;
 if(n){h+='<div class="kn-mosaic kn-m'+n+'">';for(var i=0;i<n;i++){h+='<a href="#" data-i="'+i+'" class="kn-mi kn-mi-'+i+'"><img src="'+imgs[i]+'" alt="'+txt(h1)+'"'+(i?' loading="lazy"':'')+'></a>';}
 if(imgs.length>1)h+='<button type="button" class="kn-allphotos"><i class="fa fa-th"></i> Mostrar todas as fotos</button>';h+='</div>';}
 top.innerHTML=h;row.parentNode.insertBefore(top,row);
 function openGal(i){if(!fe)return;try{fe.show({index:i||0,time:0});fe.requestFullScreen();}catch(e){}}
 top.querySelectorAll('.kn-mi').forEach(function(a){a.addEventListener('click',function(ev){ev.preventDefault();openGal(+a.getAttribute('data-i'));});});
 var ap=top.querySelector('.kn-allphotos');if(ap)ap.addEventListener('click',function(){openGal(0)});
 var wish=document.querySelector('.g-gallery .service-wishlist, .service-wishlist');
 var sv=top.querySelector('.kn-save');sv.addEventListener('click',function(ev){ev.preventDefault();if(wish){wish.click();setTimeout(function(){sv.classList.toggle('active',wish.classList.contains('active'))},600);}});
 if(wish&&wish.classList.contains('active'))sv.classList.add('active');
 top.querySelector('.kn-share').addEventListener('click',function(ev){ev.preventDefault();var d={title:document.title,url:location.href};if(navigator.share){navigator.share(d).catch(function(){})}else{try{navigator.clipboard.writeText(location.href);alert('Link copiado.')}catch(e){prompt('Copie o link:',location.href)}}});
 /* resumo */
 var parts=[];document.querySelectorAll('.g-space-feature .item, .g-boat-feature .item, .g-tour-feature .item, .g-car-feature .item').forEach(function(it){var nm=txt(it.querySelector('.name'));var all=txt(it.querySelector('.info')||it);var val=all.replace(nm,'').trim();if(!val||/Localiza/i.test(nm))return;var lb=nm.replace(/^N\.?º de /i,'').replace(/^Máximo de /i,'').toLowerCase();if(/convidad|hóspede/.test(lb))lb='pessoas';if(val==='1')lb=lb.replace(/s$/,'').replace('casas de banho','casa de banho').replace('pessoa','pessoa');parts.push(val+' '+lb);});
 var revCount=txt(document.querySelector('.g-header .text-rating')).match(/\d+/);revCount=revCount?+revCount[0]:0;
 var score=txt(document.querySelector('.g-header .score')).match(/[\d.,]+/);score=score?score[0]:'';
 var city=addr||'';
 var s='<div id="kn-summary"><h2>'+(LABEL[type]||'')+(city?' em '+city:'')+'</h2>';
 if(parts.length)s+='<p class="kn-facts">'+parts.join(' · ')+'</p>';
 s+='<p class="kn-rating">'+(revCount?'<i class="fa fa-star"></i> '+score+' · <a href="#bc-reviews">'+revCount+' avaliações</a>':'<span class="kn-new"><i class="fa fa-star"></i> Novo no Konekta</span>')+'</p></div>';
 /* anfitrião */
 var own=document.querySelector('.owner-info');var oname=txt(own&&own.querySelector('.media-heading'));var since=txt(own&&own.querySelector('.media-body p'));
 if(!oname||oname.indexOf('@')>-1)oname='Equipa Konekta';
 var avatar=own&&own.querySelector('.avatar-cover');var av=avatar?avatar.style.backgroundImage:'';
 s+='<div id="kn-host" class="kn-sep"><span class="kn-avatar" style="'+(av?'background-image:'+av:'')+'"></span><div><strong>Anfitrião: '+oname+'</strong><span>'+(since||'Parceiro verificado Konekta')+'</span></div></div>';
 /* destaques */
 var pool=(txt(document.querySelector('.g-all-attribute'))+' '+txt(document.querySelector('.g-attributes'))+' '+txt(document.querySelector('.g-overview'))).toLowerCase();
 var H=[[/piscina/,'fa-tint','Piscina','Relaxe na piscina durante a estadia.'],[/beira[- ]mar|praia|vista para o mar|junto ao mar/,'fa-sun-o','Junto ao mar','Praia e mar a poucos passos.'],[/ar condicionado|climatizad/,'fa-snowflake-o','Ar condicionado','Espaços climatizados para o seu conforto.'],[/wi-?fi|internet/,'fa-wifi','Wi-Fi','Ligação à internet disponível.'],[/kitchenette|cozinha/,'fa-cutlery','Cozinha','Prepare as suas refeições à vontade.'],[/restaurante|restaura/,'fa-coffee','Restaurante','Refeições disponíveis no local.'],[/24 horas|24h/,'fa-clock-o','Receção 24 horas','Apoio a qualquer hora.'],[/monitor|instrutor|guia/,'fa-user','Acompanhamento','Monitores experientes durante a atividade.']];
 var hl='';var c=0;H.forEach(function(x){if(c<3&&x[0].test(pool)){hl+='<div class="kn-hl"><i class="fa '+x[1]+'"></i><div><strong>'+x[2]+'</strong><span>'+x[3]+'</span></div></div>';c++;}});
 if(hl)s+='<div id="kn-highlights" class="kn-sep">'+hl+'</div>';
 var sum=document.createElement('div');sum.innerHTML=s;while(sum.firstChild)left.insertBefore(sum.firstChild,left.firstChild&&left.firstChild);
 var hdr=document.querySelector('.g-header');if(hdr)left.insertBefore(document.getElementById('kn-highlights')||document.getElementById('kn-host'),hdr);
 /* ordem correta: resumo, anfitrião, destaques no topo da coluna */
 ['kn-highlights','kn-host','kn-summary'].forEach(function(id){var e=document.getElementById(id);if(e)left.insertBefore(e,left.firstChild);});
 /* descrição com Mostrar mais */
 var ds=document.querySelector('.g-overview .description');
 if(ds&&ds.scrollHeight>260){ds.classList.add('kn-clamp');var b=document.createElement('button');b.type='button';b.className='kn-more';b.textContent='Mostrar mais';b.addEventListener('click',function(){var o=ds.classList.toggle('kn-open');b.textContent=o?'Mostrar menos':'Mostrar mais';});ds.parentNode.insertBefore(b,ds.nextSibling);}
 /* comodidades: título e botão mostrar todas */
 document.querySelectorAll('.g-attributes .list-attributes').forEach(function(l){var items=l.querySelectorAll('.item');if(items.length>10){l.classList.add('kn-cut');var b=document.createElement('button');b.type='button';b.className='kn-more';b.textContent='Mostrar todas as '+items.length+' comodidades';b.addEventListener('click',function(){l.classList.remove('kn-cut');b.remove();});l.parentNode.appendChild(b);}});
 /* barra de navegação ao fazer scroll */
 var book=document.querySelector('.bc_single_book_wrap')||document.querySelector('.hotel_rooms_form');
 var price=txt(document.querySelector('.bc_single_book_wrap .form-head'));
 var secs=[['kn-top','Fotos'],[document.querySelector('.g-all-attribute, .g-attributes')?'@attr':'','Comodidades'],[document.querySelector('.g-location')?'@loc':'','Localização'],['bc-reviews','Avaliações']];
 var nav='<div id="kn-navbar"><div class="container"><nav>';
 secs.forEach(function(x){if(x[0])nav+='<a href="#" data-t="'+x[0]+'">'+x[1]+'</a>';});
 nav+='</nav><div class="kn-nb-right">'+(price?'<span class="kn-nb-price">'+price+'</span>':'')+'<a href="#" class="kn-nb-book">'+(type==='hotel'?'Ver quartos':'Reservar')+'</a></div></div></div>';
 var nb=document.createElement('div');nb.innerHTML=nav;nb=nb.firstChild;document.body.appendChild(nb);
 function target(t){if(t==='@attr')return document.querySelector('.g-all-attribute, .g-attributes');if(t==='@loc')return document.querySelector('.g-location');return document.querySelector('.'+t+', #'+t);}
 function go(el){if(!el)return;var y=el.getBoundingClientRect().top+window.pageYOffset-90;window.scrollTo({top:y,behavior:'smooth'});}
 nb.querySelectorAll('nav a').forEach(function(a){a.addEventListener('click',function(ev){ev.preventDefault();go(target(a.getAttribute('data-t')));});});
 nb.querySelector('.kn-nb-book').addEventListener('click',function(ev){ev.preventDefault();go(book);});
 function onScroll(){var r=top.getBoundingClientRect();nb.classList.toggle('show',r.bottom<0);}
 window.addEventListener('scroll',onScroll,{passive:true});onScroll();
}
if(document.readyState==='complete')init();else window.addEventListener('load',function(){init()});
})();
