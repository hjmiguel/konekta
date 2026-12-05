/* Konekta theme customizations. Generated from versioned project assets. */
/* Konekta: página de detalhe estilo Airbnb (fase 1) */
(function(){try{
var det=document.querySelector('[class*="bc_detail_"]');if(!det)return;
var type=(det.className.match(/bc_detail_(\w+)/)||[])[1]||'';
var I=window.KN_I18N||{};function tr(k,f){return I[k]||f;}
var LABEL={hotel:tr('type_hotel','Hotel'),space:tr('type_space','Alojamentos'),boat:tr('type_boat','Experiência'),tour:tr('type_tour','Tour'),event:tr('type_event','Evento'),car:tr('type_car','Rent-a-Car')};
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
 var h='<div class="kn-titlebar"><h1>'+(h1?h1.innerHTML:'')+'</h1><div class="kn-actions"><a href="#" class="kn-share"><i class="fa fa-share-square-o"></i> '+tr('share','Partilhar')+'</a><a href="#" class="kn-save"><i class="fa fa-heart-o"></i> '+tr('save','Guardar')+'</a></div></div>';
 var n=Math.min(imgs.length,5);if(n===4)n=3;if(n===2)n=1;
 if(n){h+='<div class="kn-mosaic kn-m'+n+'">';for(var i=0;i<n;i++){h+='<a href="#" data-i="'+i+'" class="kn-mi kn-mi-'+i+'"><img src="'+imgs[i]+'" alt="'+txt(h1)+'"'+(i?' loading="lazy"':'')+'></a>';}
 if(imgs.length>1)h+='<button type="button" class="kn-allphotos"><i class="fa fa-th"></i> '+tr('all_photos','Mostrar todas as fotos')+'</button>';h+='</div>';}
 top.innerHTML=h;row.parentNode.insertBefore(top,row);
 function openGal(i){if(!fe)return;try{fe.show({index:i||0,time:0});fe.requestFullScreen();}catch(e){}}
 top.querySelectorAll('.kn-mi').forEach(function(a){a.addEventListener('click',function(ev){ev.preventDefault();openGal(+a.getAttribute('data-i'));});});
 var ap=top.querySelector('.kn-allphotos');if(ap)ap.addEventListener('click',function(){openGal(0)});
 var wish=document.querySelector('.g-gallery .service-wishlist, .service-wishlist');
 var sv=top.querySelector('.kn-save');sv.addEventListener('click',function(ev){ev.preventDefault();if(wish){wish.click();setTimeout(function(){sv.classList.toggle('active',wish.classList.contains('active'))},600);}});
 if(wish&&wish.classList.contains('active'))sv.classList.add('active');
 top.querySelector('.kn-share').addEventListener('click',function(ev){ev.preventDefault();var d={title:document.title,url:location.href};if(navigator.share){navigator.share(d).catch(function(){})}else{try{navigator.clipboard.writeText(location.href);alert(tr('link_copied','Link copiado.'))}catch(e){prompt(tr('copy_link','Copie o link:'),location.href)}}});
 /* resumo */
 var parts=[];document.querySelectorAll('.g-space-feature .item, .g-boat-feature .item, .g-tour-feature .item, .g-car-feature .item').forEach(function(it){var nm=txt(it.querySelector('.name'));var all=txt(it.querySelector('.info')||it);var val=all.replace(nm,'').trim();if(!val||/Localiza/i.test(nm))return;var lb=nm.replace(/^N\.?º de /i,'').replace(/^Máximo de /i,'').toLowerCase();if(/convidad|hóspede/.test(lb))lb='pessoas';if(val==='1')lb=lb.replace(/s$/,'').replace('casas de banho','casa de banho').replace('pessoa','pessoa');parts.push(val+' '+lb);});
 var revCount=txt(document.querySelector('.g-header .text-rating')).match(/\d+/);revCount=revCount?+revCount[0]:0;
 var score=txt(document.querySelector('.g-header .score')).match(/[\d.,]+/);score=score?score[0]:'';
 var city=addr||'';
 var s='<div id="kn-summary"><h2>'+(LABEL[type]||'')+(city?' '+tr('in_city','em')+' '+city:'')+'</h2>';
 if(parts.length)s+='<p class="kn-facts">'+parts.join(' · ')+'</p>';
 s+='<p class="kn-rating">'+(revCount?'<i class="fa fa-star"></i> '+score+' · <a href="#bc-reviews">'+revCount+' '+tr('reviews','avaliações')+'</a>':'<span class="kn-new"><i class="fa fa-star"></i> '+tr('new_listing','Novo no Konekta')+'</span>')+'</p></div>';
 /* anfitrião */
 var own=document.querySelector('.owner-info');var oname=txt(own&&own.querySelector('.media-heading'));var since=txt(own&&own.querySelector('.media-body p'));
 if(!oname||oname.indexOf('@')>-1)oname=tr('team','Equipa Konekta');
 var avatar=own&&own.querySelector('.avatar-cover');var av=avatar?avatar.style.backgroundImage:'';
 s+='<div id="kn-host" class="kn-sep"><span class="kn-avatar" style="'+(av?'background-image:'+av:'')+'"></span><div><strong>'+tr('host','Anfitrião: ')+oname+'</strong><span>'+(since||tr('verified_partner','Parceiro verificado Konekta'))+'</span></div></div>';
 /* destaques */
 var pool=(txt(document.querySelector('.g-all-attribute'))+' '+txt(document.querySelector('.g-attributes'))+' '+txt(document.querySelector('.g-overview'))).toLowerCase();
 var H=[[/piscina/,'fa-tint',tr('pool','Piscina'),tr('pool_desc','Relaxe na piscina durante a estadia.')],[/beira[- ]mar|praia|vista para o mar|junto ao mar/,'fa-sun-o',tr('sea','Junto ao mar'),tr('sea_desc','Praia e mar a poucos passos.')],[/ar condicionado|climatizad/,'fa-snowflake-o',tr('air_conditioning','Ar condicionado'),tr('air_desc','Espaços climatizados para o seu conforto.')],[/wi-?fi|internet/,'fa-wifi',tr('wifi','Wi-Fi'),tr('wifi_desc','Ligação à internet disponível.')],[/kitchenette|cozinha/,'fa-cutlery',tr('kitchen','Cozinha'),tr('kitchen_desc','Prepare as suas refeições à vontade.')],[/restaurante|restaura/,'fa-coffee',tr('restaurant','Restaurante'),tr('restaurant_desc','Refeições disponíveis no local.')],[/24 horas|24h/,'fa-clock-o',tr('reception','Receção 24 horas'),tr('reception_desc','Apoio a qualquer hora.')],[/monitor|instrutor|guia/,'fa-user',tr('guided','Acompanhamento'),tr('guided_desc','Monitores experientes durante a atividade.')]];
 var hl='';var c=0;H.forEach(function(x){if(c<3&&x[0].test(pool)){hl+='<div class="kn-hl"><i class="fa '+x[1]+'"></i><div><strong>'+x[2]+'</strong><span>'+x[3]+'</span></div></div>';c++;}});
 if(hl)s+='<div id="kn-highlights" class="kn-sep">'+hl+'</div>';
 var sum=document.createElement('div');sum.innerHTML=s;while(sum.firstChild)left.insertBefore(sum.firstChild,left.firstChild&&left.firstChild);
 var hdr=document.querySelector('.g-header');if(hdr)left.insertBefore(document.getElementById('kn-highlights')||document.getElementById('kn-host'),hdr);
 /* ordem correta: resumo, anfitrião, destaques no topo da coluna */
 ['kn-highlights','kn-host','kn-summary'].forEach(function(id){var e=document.getElementById(id);if(e)left.insertBefore(e,left.firstChild);});
 /* descrição com Mostrar mais */
 var ds=document.querySelector('.g-overview .description');
 if(ds&&ds.scrollHeight>260){ds.classList.add('kn-clamp');var b=document.createElement('button');b.type='button';b.className='kn-more';b.textContent=tr('show_more','Mostrar mais');b.addEventListener('click',function(){var o=ds.classList.toggle('kn-open');b.textContent=o?'Mostrar menos':tr('show_more','Mostrar mais');});ds.parentNode.insertBefore(b,ds.nextSibling);}
 /* comodidades: título e botão mostrar todas */
 document.querySelectorAll('.g-attributes .list-attributes').forEach(function(l){var items=l.querySelectorAll('.item');if(items.length>10){l.classList.add('kn-cut');var b=document.createElement('button');b.type='button';b.className='kn-more';b.textContent=tr('show_amenities','Mostrar todas as :count comodidades').replace(':count',items.length);b.addEventListener('click',function(){l.classList.remove('kn-cut');b.remove();});l.parentNode.appendChild(b);}});
 /* barra de navegação ao fazer scroll */
 var book=document.querySelector('.bc_single_book_wrap')||document.querySelector('.hotel_rooms_form');
 var price=txt(document.querySelector('.bc_single_book_wrap .form-head'));
 var secs=[['kn-top',tr('photos','Fotos')],[document.querySelector('.g-all-attribute, .g-attributes')?'@attr':'',tr('amenities','Comodidades')],[document.querySelector('.g-location')?'@loc':'',tr('location','Localização')],['bc-reviews',tr('reviews','Avaliações')]];
 var nav='<div id="kn-navbar"><div class="container"><nav>';
 secs.forEach(function(x){if(x[0])nav+='<a href="#" data-t="'+x[0]+'">'+x[1]+'</a>';});
 nav+='</nav><div class="kn-nb-right">'+(price?'<span class="kn-nb-price">'+price+'</span>':'')+'<a href="#" class="kn-nb-book">'+(type==='hotel'?tr('see_rooms','Ver quartos'):tr('book','Reservar'))+'</a></div></div></div>';
 var nb=document.createElement('div');nb.innerHTML=nav;nb=nb.firstChild;document.body.appendChild(nb);
 function target(t){if(t==='@attr')return document.querySelector('.g-all-attribute, .g-attributes');if(t==='@loc')return document.querySelector('.g-location');return document.querySelector('.'+t+', #'+t);}
 function go(el){if(!el)return;var y=el.getBoundingClientRect().top+window.pageYOffset-90;window.scrollTo({top:y,behavior:'smooth'});}
 nb.querySelectorAll('nav a').forEach(function(a){a.addEventListener('click',function(ev){ev.preventDefault();go(target(a.getAttribute('data-t')));});});
 nb.querySelector('.kn-nb-book').addEventListener('click',function(ev){ev.preventDefault();go(book);});
 function onScroll(){var r=top.getBoundingClientRect();nb.classList.toggle('show',r.bottom<0);}
 window.addEventListener('scroll',onScroll,{passive:true});onScroll();
}
if(document.readyState==='complete')init();else window.addEventListener('load',function(){init()});
}catch(e){console.error('[Konekta] detail airbnb',e);}})();


/* ---- migrated footer logic ---- */
/* Konekta: preço "On request" em português, sem "desde" */
(function(){try{function fix(){document.querySelectorAll('.text-price,.text-lg').forEach(function(e){if(e.children.length===0&&e.textContent.trim()==='On request'){e.textContent='Sob consulta';var box=e.closest('.g-price,.form-head,.price-wrapper,.info')||e.parentElement.parentElement;if(!box)return;var w=document.createTreeWalker(box,NodeFilter.SHOW_TEXT);var n;while(n=w.nextNode()){if(/^\s*(desde|from)\s*$/i.test(n.nodeValue))n.nodeValue='';}}});}
function btns(){document.querySelectorAll('a,button,span').forEach(function(e){if(e.children.length===0){var s=e.textContent.trim();if(s==='Request a quote')e.textContent='Pedir orçamento';}});}
var _f=fix;fix=function(){_f();btns();};
if(document.readyState!=='loading')fix();else document.addEventListener('DOMContentLoaded',fix);setTimeout(fix,1500);}catch(e){console.error('[Konekta] price on request',e);}})();

/* ---- migrated footer logic ---- */
/* Konekta: resultados de pesquisa com mapa (só ao pesquisar, não no menu) */
(function(){try{document.addEventListener('submit',function(ev){var f=ev.target;if(!f||f.tagName!=='FORM'||(f.method||'get').toLowerCase()!=='get')return;
var p='';try{p=new URL(f.action||location.href,location.href).pathname;}catch(e){return;}
if(!/^\/(en\/|fr\/)?(hotel|space|tour|boat|event|car)\/?$/.test(p))return;
var i=f.querySelector('input[name="_layout"]');if(!i){i=document.createElement('input');i.type='hidden';i.name='_layout';f.appendChild(i);}i.value='map';},true);}catch(e){console.error('[Konekta] map search form',e);}})();

/* ---- migrated footer logic ---- */
/* Konekta: traducao e correcoes da pagina de detalhe */
(function(){try{var L=(document.documentElement.lang||'pt').slice(0,2);
var LAB={pt:{hotel:'Hotel em ',space:'Alojamento inteiro em ',boat:'Experiência em ',tour:'Tour em ',event:'Evento em ',car:'Viatura em '},en:{hotel:'Hotel in ',space:'Entire place in ',boat:'Experience in ',tour:'Tour in ',event:'Event in ',car:'Car in '},fr:{hotel:'Hôtel à ',space:'Logement entier à ',boat:'Expérience à ',tour:'Circuit à ',event:'Événement à ',car:'Voiture à '}};
var T={en:{'Partilhar':'Share','Guardar':'Save','Mostrar todas as fotos':'Show all photos','Novo no Konekta':'New on Konekta','Anfitrião: ':'Host: ','Equipa Konekta':'Konekta Team','Parceiro verificado Konekta':'Verified Konekta partner','Piscina':'Swimming pool','Relaxe na piscina durante a estadia.':'Relax by the pool during your stay.','Junto ao mar':'By the sea','Praia e mar a poucos passos.':'Beach and sea just steps away.','Ar condicionado':'Air conditioning','Espaços climatizados para o seu conforto.':'Air-conditioned spaces for your comfort.','Ligação à internet disponível.':'Internet connection available.','Cozinha':'Kitchen','Prepare as suas refeições à vontade.':'Cook your own meals.','Restaurante':'Restaurant','Refeições disponíveis no local.':'Meals available on site.','Receção 24 horas':'24-hour reception','Apoio a qualquer hora.':'Help at any time.','Acompanhamento':'Guided','Monitores experientes durante a atividade.':'Experienced guides during the activity.','Mostrar mais':'Show more','Mostrar menos':'Show less','Fotos':'Photos','Comodidades':'Amenities','Localização':'Location','Avaliações':'Reviews','Reservar':'Book','Ver quartos':'See rooms',' avaliações':' reviews'},
fr:{'Partilhar':'Partager','Guardar':'Enregistrer','Mostrar todas as fotos':'Afficher toutes les photos','Novo no Konekta':'Nouveau sur Konekta','Anfitrião: ':'Hôte : ','Equipa Konekta':'Équipe Konekta','Parceiro verificado Konekta':'Partenaire vérifié Konekta','Piscina':'Piscine','Relaxe na piscina durante a estadia.':'Détendez-vous à la piscine pendant votre séjour.','Junto ao mar':'Au bord de la mer','Praia e mar a poucos passos.':'Plage et mer à deux pas.','Ar condicionado':'Climatisation','Espaços climatizados para o seu conforto.':'Espaces climatisés pour votre confort.','Ligação à internet disponível.':'Connexion internet disponible.','Cozinha':'Cuisine','Prepare as suas refeições à vontade.':'Préparez vos repas librement.','Restaurante':'Restaurant','Refeições disponíveis no local.':'Repas disponibles sur place.','Receção 24 horas':'Réception 24 h/24','Apoio a qualquer hora.':'Assistance à toute heure.','Acompanhamento':'Accompagnement','Monitores experientes durante a atividade.':'Moniteurs expérimentés.','Mostrar mais':'Afficher plus','Mostrar menos':'Afficher moins','Fotos':'Photos','Comodidades':'Équipements','Localização':'Emplacement','Avaliações':'Avis','Reservar':'Réserver','Ver quartos':'Voir les chambres',' avaliações':' avis'}};
var FACT={en:[['casas de banho','bathrooms'],['casa de banho','bathroom'],['quartos','bedrooms'],['quarto','bedroom'],['pessoas','guests'],['pessoa','guest'],['camas','beds'],['cama','bed']],fr:[['casas de banho','salles de bain'],['casa de banho','salle de bain'],['quartos','chambres'],['quarto','chambre'],['pessoas','personnes'],['pessoa','personne'],['camas','lits'],['cama','lit']]};
var MON={pt:['jan.','fev.','mar.','abr.','mai.','jun.','jul.','ago.','set.','out.','nov.','dez.'],en:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],fr:['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.']};
var EN=MON.en;
function tr(root,map){var w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);var n;while(n=w.nextNode()){var v=n.nodeValue,t=v.trim();if(map[t]!==undefined){n.nodeValue=v.replace(t,map[t]);}else{for(var k in map){if(k.charAt(0)===' '&&v.indexOf(k)>-1)n.nodeValue=v.replace(k,map[k]);}}}}
function fix(tries){var sm=document.getElementById('kn-summary');if(!sm){if((tries||0)<60)setTimeout(function(){fix((tries||0)+1)},250);return;}
var det=document.querySelector('[class*="bc_detail_"]');var type=det?(det.className.match(/bc_detail_(\w+)/)||[])[1]:'';
var h2=sm.querySelector('h2');if(h2&&LAB[L]&&LAB[L][type]){var city=h2.textContent.split(' em ').slice(1).join(' em ').trim();h2.textContent=city?LAB[L][type]+city:LAB[L][type].replace(/ (em|in|à) $/,'');}
var host=document.getElementById('kn-host');if(host){var av=host.querySelector('.kn-avatar');if(av&&(!/\.(png|jpe?g|webp)/.test(av.getAttribute('style')||'')||/avatar\.png/.test(av.getAttribute('style')||''))){av.style.backgroundImage='url(/uploads/0000/6/2026/10/16/konekta-favicon.png)';av.style.backgroundSize='60%';av.style.backgroundRepeat='no-repeat';av.style.backgroundPosition='center';av.style.backgroundColor='#fff';av.style.border='1px solid #eee';}
var sp=host.querySelector('span:not(.kn-avatar)');if(sp){var m=sp.textContent.match(/([A-Z][a-z]{2})\s+(\d{4})/);if(m){var i=EN.indexOf(m[1]);if(i>-1){var pre={pt:'Membro desde',en:'Member since',fr:'Membre depuis'}[L];sp.textContent=pre+' '+MON[L][i]+' '+m[2];}}}}
if(L!=='pt'&&T[L]){['kn-top','kn-summary','kn-host','kn-highlights','kn-navbar'].forEach(function(id){var e=document.getElementById(id);if(e)tr(e,T[L]);});document.querySelectorAll('.kn-more').forEach(function(b){tr(b,T[L]);});
var f=sm.querySelector('.kn-facts');if(f){var s=f.textContent;FACT[L].forEach(function(p){s=s.split(p[0]).join(p[1]);});f.textContent=s;}}}
if(document.readyState==='complete')fix();else window.addEventListener('load',function(){fix()});}catch(e){console.error('[Konekta] detail translations',e);}})();

/* ---- migrated footer logic ---- */
/* Konekta: detalhe EN/FR (resumo, anfitriao, destaques) */
(function(){try{var L=(document.documentElement.lang||'pt').slice(0,2);if(L==='pt')return;
var W={en:{bed:['bedroom','bedrooms'],bath:['bathroom','bathrooms'],guest:['guest','guests'],host:'Host: ',team:'Konekta Team'},fr:{bed:['chambre','chambres'],bath:['salle de bain','salles de bain'],guest:['personne','personnes'],host:'Hôte : ',team:'Équipe Konekta'}}[L];
var HL=[[/pool|piscine/i,'fa-tint',{en:['Swimming pool','Relax by the pool during your stay.'],fr:['Piscine','Détendez-vous à la piscine pendant votre séjour.']}],[/beach|plage|sea view|vue sur la mer/i,'fa-sun-o',{en:['By the sea','Beach and sea just steps away.'],fr:['Au bord de la mer','Plage et mer à deux pas.']}],[/air condition|climatis/i,'fa-snowflake-o',{en:['Air conditioning','Air-conditioned spaces for your comfort.'],fr:['Climatisation','Espaces climatisés pour votre confort.']}],[/wi-?fi|internet/i,'fa-wifi',{en:['Wi-Fi','Internet connection available.'],fr:['Wi-Fi','Connexion internet disponible.']}],[/kitchen|cuisine/i,'fa-cutlery',{en:['Kitchen','Cook your own meals.'],fr:['Cuisine','Préparez vos repas librement.']}],[/restaurant/i,'fa-coffee',{en:['Restaurant','Meals available on site.'],fr:['Restaurant','Repas disponibles sur place.']}],[/furnished|meublé/i,'fa-home',{en:['Fully furnished','Ready to move in, with everything you need.'],fr:['Entièrement meublé','Prêt à vivre, avec tout le nécessaire.']}]];
function t(e){return e?e.textContent.replace(/\s+/g,' ').trim():'';}
function run(n){var sm=document.getElementById('kn-summary');if(!sm){if((n||0)<60)setTimeout(function(){run((n||0)+1)},300);return;}
var parts=[];document.querySelectorAll('.g-space-feature .item, .g-boat-feature .item, .g-tour-feature .item, .g-car-feature .item').forEach(function(it){var nm=t(it.querySelector('.name')).toLowerCase();var all=t(it.querySelector('.info')||it);var val=(all.match(/\d+/)||[''])[0];if(!val)return;var k=/bath|bain/.test(nm)?'bath':/bed|lit|chambre|room/.test(nm)?'bed':/guest|people|person|pax|max/.test(nm)?'guest':'';if(!k)return;parts.push(val+' '+W[k][val==='1'?0:1]);});
var f=sm.querySelector('.kn-facts');if(f){if(parts.length)f.textContent=parts.join(' · ');else f.remove();}
var hs=document.querySelector('#kn-host strong');if(hs)hs.textContent=hs.textContent.replace('Anfitrião: ',W.host).replace('Equipa Konekta',W.team);
var pool=(t(document.querySelector('.g-all-attribute'))+' '+t(document.querySelector('.g-attributes'))+' '+t(document.querySelector('.g-overview'))).toLowerCase();
var hl='',c=0;HL.forEach(function(x){if(c<3&&x[0].test(pool)){var s=x[2][L];hl+='<div class="kn-hl"><i class="fa '+x[1]+'"></i><div><strong>'+s[0]+'</strong><span>'+s[1]+'</span></div></div>';c++;}});
var box=document.getElementById('kn-highlights');if(hl){if(!box){box=document.createElement('div');box.id='kn-highlights';box.className='kn-sep';var host=document.getElementById('kn-host');if(!host||!host.parentNode)return;host.parentNode.insertBefore(box,host.nextSibling);}box.innerHTML=hl;}}
if(document.readyState==='complete')run();else window.addEventListener('load',function(){run()});}catch(e){console.error('[Konekta] detail EN FR',e);}})();

/* ---- migrated footer logic ---- */
/* Konekta UX: cartoes, inspiracao, detalhe */
(function(){try{/* Styles moved to konekta.css. */
var st=document.createElement('style');/* Styles moved to konekta.css. */
var L=(document.documentElement.lang||'pt').slice(0,2);if(['pt','en','fr'].indexOf(L)<0)L='pt';var P=L==='pt'?'':'/'+L;var WA=(window.KN_CONFIG&&window.KN_CONFIG.whatsapp)||'';
var S={pt:{nw:'Novo',fav:'Favorito dos hóspedes',total:'Total',nights:'noites',night:'noite',insp:'Inspiração para escapadelas',tabs:['Popular','Praias','Natureza','Cidades'],guests:'pessoas',msg:'Enviar mensagem',wa:'WhatsApp',note:'Apoio local em Angola, antes e durante a estadia',safe:'Para sua segurança, pague e comunique sempre através da Konekta.',rep:'Denunciar este anúncio',exp:'Explore outras opções',apt:'Alojamentos',hot:'Hotéis',tour:'Tours',exp2:'Experiências',ev:'Eventos',vil:'Vivendas',res:'Resorts'},
en:{nw:'New',fav:'Guest favourite',total:'Total',nights:'nights',night:'night',insp:'Inspiration for future getaways',tabs:['Popular','Beaches','Nature','Cities'],guests:'guests',msg:'Send a message',wa:'WhatsApp',note:'Local support in Angola, before and during your stay',safe:'For your safety, always pay and communicate through Konekta.',rep:'Report this listing',exp:'Explore other options',apt:'Apartments',hot:'Hotels',tour:'Tours',exp2:'Experiences',ev:'Events',vil:'Villas',res:'Resorts'},
fr:{nw:'Nouveau',fav:'Coup de cœur des voyageurs',total:'Total',nights:'nuits',night:'nuit',insp:'Idées pour vos prochaines escapades',tabs:['Populaire','Plages','Nature','Villes'],guests:'personnes',msg:'Envoyer un message',wa:'WhatsApp',note:'Assistance locale en Angola, avant et pendant le séjour',safe:'Pour votre sécurité, payez et communiquez toujours via Konekta.',rep:'Signaler cette annonce',exp:'Découvrez d\'autres options',apt:'Appartements',hot:'Hôtels',tour:'Circuits',exp2:'Expériences',ev:'Événements',vil:'Villas',res:'Resorts'}}[L];
var CT={pt:'Cidade do Cabo',en:'Cape Town',fr:'Le Cap'}[L];
function t(e){return e?e.textContent.replace(/\s+/g,' ').trim():'';}
function fmt(n){return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g,'.');}
function pd(s){var m=(s||'').match(/(\d{1,2})\/(\d{1,2})\/(\d{4})/);return m?new Date(+m[3],+m[2]-1,+m[1]):null;}
function cards(){var q=new URLSearchParams(location.search);var a=pd(q.get('start')),b=pd(q.get('end'));var n=(a&&b)?Math.round((b-a)/864e5):0;
document.querySelectorAll('.item-loop, .item-tour').forEach(function(c){if(c.dataset.kn)return;c.dataset.kn=1;var th=c.querySelector('.thumb-image');
var rv=t(c.querySelector('.service-review .review'));var cnt=(rv.match(/\d+/)||['0'])[0];var sc=parseFloat((t(c.querySelector('.service-review .rate'))||'').replace(',','.'))||0;
if(th&&!th.querySelector('.sale_info,.kn-badge')){var lb=cnt==='0'?S.nw:(sc>=4.8?S.fav:'');if(lb){var bd=document.createElement('span');bd.className='kn-badge';bd.textContent=lb;th.insertBefore(bd,th.firstChild);}}
if(n>0){var pr=c.querySelector('.price-wrapper .text-price');if(pr&&/noite|night|nuit/i.test(t(pr))){var v=parseInt(t(pr).replace(/[^\d]/g,''),10);if(v){var tl=document.createElement('p');tl.className='kn-total';tl.innerHTML=S.total+': <b>'+fmt(v*n)+' Kz</b> · '+n+' '+(n===1?S.night:S.nights);var tt=c.querySelector('.item-title');if(tt)tt.parentNode.insertBefore(tl,tt.nextSibling);}}}});}
function lk(path,loc){return P+path+'?location_id='+loc;}
function inspire(){var home=/^\/(en|fr)?\/?$/.test(location.pathname);var ft=document.querySelector('.bc_footer');if(!home||!ft||document.getElementById('kn-inspire')||(window.KN_CONFIG&&window.KN_CONFIG.inspiration===false))return;
var D=[[['Luanda',S.apt,'/space',12],['Mussulo',S.vil,'/space',13],['Luanda',S.hot,'/hotel',12],['Namibe',S.res,'/hotel',17],['Lubango',S.tour,'/tour',16],[CT,S.apt,'/space',20],['Mussulo',S.exp2,'/boat',13],['Luanda',S.ev,'/event',12]],
[['Mussulo',S.vil,'/space',13],['Mussulo',S.exp2,'/boat',13],['Namibe',S.res,'/hotel',17],['Benguela',S.tour,'/tour',14],['Lobito',S.tour,'/tour',15],[CT,S.apt,'/space',20]],
[['Lubango',S.tour,'/tour',16],['Icolo e Bengo',S.hot,'/hotel',18],['Namibe',S.tour,'/tour',17],['Cuanza Norte',S.tour,'/tour',19],['Icolo e Bengo',S.exp2,'/boat',18]],
[['Luanda',S.hot,'/hotel',12],['Luanda',S.ev,'/event',12],['Luanda',S.apt,'/space',12],['Benguela',S.hot,'/hotel',14],['Lubango',S.hot,'/hotel',16],[CT,S.apt,'/space',20]]];
var w=document.createElement('section');w.id='kn-inspire';var h='<div class="container"><h2>'+S.insp+'</h2><div class="kn-tabs">';S.tabs.forEach(function(x,i){h+='<a data-i="'+i+'"'+(i?'':' class="on"')+'>'+x+'</a>';});h+='</div>';
D.forEach(function(g,i){h+='<div class="kn-grid" data-g="'+i+'"'+(i?' style="display:none"':'')+'>';g.forEach(function(x){h+='<a href="'+lk(x[2],x[3])+'">'+x[0]+'<span>'+x[1]+'</span></a>';});h+='</div>';});
w.innerHTML=h+'</div>';ft.parentNode.insertBefore(w,ft);w.querySelectorAll('.kn-tabs a').forEach(function(a){a.addEventListener('click',function(){w.querySelectorAll('.kn-tabs a').forEach(function(x){x.classList.remove('on')});a.classList.add('on');w.querySelectorAll('.kn-grid').forEach(function(g){g.style.display=g.dataset.g===a.dataset.i?'':'none';});});});}
var IC=[[/ar condicionado|air condition|climatis/,'fa-snowflake-o'],[/piscina|pool|piscine/,'fa-tint'],[/wi-?fi|internet/,'fa-wifi'],[/cozinha|kitchen|cuisine/,'fa-cutlery'],[/estacionamento|parking/,'fa-car'],[/pequeno-almo|breakfast|petit-d/,'fa-coffee'],[/jacuzzi/,'fa-bath'],[/churrasq|barbecue|grill/,'fa-fire'],[/terra|varanda|balcon|balcony/,'fa-sun-o'],[/lavar|washing|lave-linge|lavandaria|laundry|blanchisserie/,'fa-refresh'],[/praia|beach|plage/,'fa-umbrella'],[/mobilad|furnished|meubl/,'fa-home'],[/\btv\b|télévision/,'fa-television'],[/casa de banho|bathroom|salle de bain/,'fa-bath'],[/limpeza|cleaning|ménage/,'fa-magic'],[/quartos|room service|en chambre/,'fa-bell'],[/restaura|bar/,'fa-glass'],[/animais|pets|animaux/,'fa-paw'],[/bagag|luggage/,'fa-suitcase'],[/navette|shuttle|transporte/,'fa-bus']];
function detail(n){var sm=document.getElementById('kn-summary');var det=document.querySelector('[class*="bc_detail_"]');if(!det)return;if(!sm){if((n||0)<60)setTimeout(function(){detail((n||0)+1)},300);return;}
if(document.getElementById('kn-explore'))return;var type=(det.className.match(/bc_detail_(\w+)/)||[])[1]||'space';
var bd=window.bc_booking_data||{};var mg=+bd.max_guests||0;var f=sm.querySelector('.kn-facts');
if(mg>0){var gtxt=mg+' '+S.guests;if(f){if(f.textContent.indexOf(S.guests)<0)f.textContent=gtxt+' · '+f.textContent;}else{var p=document.createElement('p');p.className='kn-facts';p.textContent=gtxt;var h2=sm.querySelector('h2');h2.parentNode.insertBefore(p,h2.nextSibling);}}
document.querySelectorAll('.g-attributes .item, .g-all-attribute .item').forEach(function(it){if(it.querySelector('img')){var oi=it.querySelector('i.kn-ic');if(oi)oi.remove();return;}var x=t(it).toLowerCase();var c='fa-check';for(var i=0;i<IC.length;i++){if(IC[i][0].test(x)){c=IC[i][1];break;}}var ic=it.querySelector('i');if(ic){ic.className='fa '+c+' kn-ic';}else{var e=document.createElement('i');e.className='fa '+c+' kn-ic';it.insertBefore(e,it.firstChild);}});
var host=document.getElementById('kn-host');if(host&&!document.getElementById('kn-hostbtns')){var box=host.querySelector('div')||host;var nt=document.createElement('span');nt.className='kn-note';nt.textContent=S.note;box.appendChild(nt);
var b=document.createElement('div');b.id='kn-hostbtns';function mk(cls,href,ic,tx){var a=document.createElement('a');if(cls)a.className=cls;a.setAttribute('href',href);var i=document.createElement('i');i.className='fa '+ic;a.appendChild(i);a.appendChild(document.createTextNode(' '+tx));b.appendChild(a);return a;}var m1=mk('','#','fa-envelope-o',S.msg);m1.setAttribute('data-toggle','modal');m1.setAttribute('data-target','#enquiry_form_modal');if(WA){var m2=mk('wa','https://wa'+'.me/'+WA,'fa-whatsapp',S.wa);m2.target='_blank';}box.appendChild(b);}
var tgt=document.querySelector('.bc_single_book_wrap')||document.querySelector('.hotel_rooms_form');if(tgt&&!document.querySelector('.kn-safe')){var sf=document.createElement('div');sf.innerHTML='<p class="kn-safe"><i class="fa fa-shield"></i><span>'+S.safe+'</span></p><a class="kn-report" href="mailto:'+(window.KN_CONFIG&&window.KN_CONFIG.reportEmail||'info@btouch.ao')+'?subject='+encodeURIComponent(S.rep+': '+document.title)+'&body='+encodeURIComponent(location.href)+'"><i class="fa fa-flag-o"></i> '+S.rep+'</a>';tgt.parentNode.insertBefore(sf,tgt.nextSibling);}
var row=document.querySelector('.bc_content > .container > .row');var left=row&&row.children[0];if(left&&!window.matchMedia('(max-width:767px)').matches){var ex=document.createElement('div');ex.id='kn-explore';var M={hotel:S.hot,space:S.apt,tour:S.tour,boat:S.exp2,event:S.ev,car:'Rent-a-Car'};var mod='/'+type;
var locs=[['Luanda',12],['Mussulo',13],['Benguela',14],['Lubango',16],['Namibe',17],[CT,20]];var hh=document.createElement('h3');hh.textContent=S.exp;ex.appendChild(hh);var gr=document.createElement('div');gr.className='kn-grid';ex.appendChild(gr);function la(href,a1,a2){var a=document.createElement('a');a.setAttribute('href',href);a.appendChild(document.createTextNode(a1));var sp=document.createElement('span');sp.textContent=a2;a.appendChild(sp);gr.appendChild(a);}var lab=M[type]?M[type]:'';locs.forEach(function(l){la(lk(mod,l[1]),l[0],lab);});
[['/hotel',S.hot],['/space',S.apt],['/tour',S.tour],['/boat',S.exp2],['/event',S.ev]].forEach(function(m){if(m[0]!==mod)la(P+m[0],'Angola',m[1]);});left.appendChild(ex);}}
function run(){cards();inspire();setTimeout(function(){detail(0)},1200);}
if(document.readyState==='complete')run();else window.addEventListener('load',run);setTimeout(cards,2500);}catch(e){console.error('[Konekta] cards inspiration detail',e);}})();

/* ---- migrated footer logic ---- */
/* Konekta mobile: barra, destaques, selo */
(function(){try{var L=(document.documentElement.lang||'pt').slice(0,2);if(['pt','en','fr'].indexOf(L)<0)L='pt';
var st=document.createElement('style');/* Styles moved to konekta.css. */
var S={pt:{night:'/ noite',nc:'Ainda não será cobrado',nw:'Novo no Konekta',ver:'Parceiro verificado Konekta',H:{beach:['Junto à praia','A praia fica a poucos passos.'],pool:['Piscina na propriedade','Mergulhe sem sair de casa.'],group:['Ideal para grupos','Espaço para até N pessoas.'],jac:['Jacuzzi','Para relaxar ao fim do dia.'],bbq:['Churrasqueira','Grelhados ao ar livre com o grupo.'],ready:['Pronto a habitar','Totalmente mobilado e climatizado.'],kit:['Cozinha equipada','Prepare as suas refeições à vontade.'],rest:['Restaurante no local','Refeições sem sair do hotel.'],bkf:['Pequeno-almoço buffet','Comece o dia no hotel.'],ac:['Ar condicionado','Espaços climatizados para o seu conforto.']}},
en:{night:'/ night',nc:'You won\'t be charged yet',nw:'New on Konekta',ver:'Verified Konekta partner',H:{beach:['By the beach','The beach is just steps away.'],pool:['Pool on site','Take a dip without leaving home.'],group:['Great for groups','Room for up to N guests.'],jac:['Jacuzzi','Unwind at the end of the day.'],bbq:['Barbecue grill','Outdoor grilling with your group.'],ready:['Ready to move in','Fully furnished and air-conditioned.'],kit:['Equipped kitchen','Cook your own meals.'],rest:['Restaurant on site','Meals without leaving the hotel.'],bkf:['Buffet breakfast','Start the day at the hotel.'],ac:['Air conditioning','Air-conditioned spaces for your comfort.']}},
fr:{night:'/ nuit',nc:'Aucun montant ne sera débité pour le moment',nw:'Nouveau sur Konekta',ver:'Partenaire vérifié Konekta',H:{beach:['Au bord de la plage','La plage est à deux pas.'],pool:['Piscine sur place','Baignez-vous sans quitter la maison.'],group:['Idéal pour les groupes','De la place pour N personnes.'],jac:['Jacuzzi','Pour se détendre en fin de journée.'],bbq:['Barbecue','Grillades en plein air en groupe.'],ready:['Prêt à vivre','Entièrement meublé et climatisé.'],kit:['Cuisine équipée','Préparez vos repas librement.'],rest:['Restaurant sur place','Repas sans quitter l\'hôtel.'],bkf:['Petit-déjeuner buffet','Commencez la journée à l\'hôtel.'],ac:['Climatisation','Espaces climatisés pour votre confort.']}}}[L];
var IC={beach:'fa-umbrella',pool:'fa-tint',group:'fa-users',jac:'fa-bath',bbq:'fa-fire',ready:'fa-home',kit:'fa-cutlery',rest:'fa-glass',bkf:'fa-coffee',ac:'fa-snowflake-o'};
function has(id){return !!document.querySelector('.g-attributes .term-'+id+', .g-all-attribute .term-'+id);}
function bar(type){var m=document.querySelector('.bc-more-book-mobile');if(!m||m.dataset.kn)return;m.dataset.kn=1;
if(type==='space'||type==='hotel'){if(type==='space'){var pf=m.querySelector('.prefix');if(pf)pf.style.display='none';}var tp=m.querySelector('.text-price');if(tp){var u=document.createElement('span');u.className='kn-unit';u.textContent=S.night;tp.parentNode.appendChild(u);}}
var rv=m.querySelector('.service-review');if(rv&&/^\s*0\b/.test((rv.querySelector('.review')||{}).textContent||'')){rv.innerHTML='';var nw=document.createElement('span');nw.className='kn-newm';nw.textContent=S.nw;rv.appendChild(nw);}
var r=m.querySelector('.right');if(r&&!r.querySelector('.kn-nocharge')){var n=document.createElement('small');n.className='kn-nocharge';n.textContent=S.nc;r.appendChild(n);}
var db=document.querySelector('.bc_single_book_wrap .submit-group, .bc_single_book_wrap .btn-primary');if(db&&!document.querySelector('.bc_single_book_wrap .kn-nocharge')){var n2=document.createElement('small');n2.className='kn-nocharge';n2.textContent=S.nc;(db.closest('.submit-group')||db).parentNode.appendChild(n2);}}
function hl(type){var box=document.getElementById('kn-highlights');var sm=document.getElementById('kn-summary');if(!sm)return false;var mg=+((window.bc_booking_data||{}).max_guests)||0;var c=[];
if(has(129))c.push('beach');if(has(30))c.push('pool');if(mg>=8)c.push('group');if(has(125))c.push('jac');if(has(126))c.push('bbq');if(has(130)&&has(26))c.push('ready');if(has(28)||has(119))c.push('kit');if(has(50))c.push('rest');if(has(120))c.push('bkf');if(has(26)||has(118))c.push('ac');
c=c.filter(function(x,i){return c.indexOf(x)===i;}).slice(0,3);if(!c.length)return true;
if(!box){box=document.createElement('div');box.id='kn-highlights';box.className='kn-sep';var host=document.getElementById('kn-host');(host||sm).parentNode.insertBefore(box,(host||sm).nextSibling);}box.innerHTML='';
c.forEach(function(k){var d=document.createElement('div');d.className='kn-hl';var i=document.createElement('i');i.className='fa '+IC[k];d.appendChild(i);var w=document.createElement('div');var s=document.createElement('strong');s.textContent=S.H[k][0];var p=document.createElement('span');p.textContent=S.H[k][1].replace('N',mg);w.appendChild(s);w.appendChild(p);d.appendChild(w);box.appendChild(d);});return true;}
function badge(){var sp=document.querySelector('#kn-host span:not(.kn-avatar):not(.kn-note)');if(!sp||sp.dataset.kn)return;sp.dataset.kn=1;var tx=sp.textContent.trim();var already=/^(?:Parceiro verificado Konekta|Verified Konekta partner|Partenaire v\u00e9rifi\u00e9 Konekta)$/i.test(tx);sp.textContent='';var i=document.createElement('i');i.className='fa fa-check-circle kn-verified';sp.appendChild(i);sp.appendChild(document.createTextNode(S.ver+(already?'':' \u00b7 '+tx)));}
function go(n){var det=document.querySelector('[class*="bc_detail_"]');if(!det)return;var type=(det.className.match(/bc_detail_(\w+)/)||[])[1]||'';bar(type);
if(!document.getElementById('kn-summary')){if((n||0)<40)setTimeout(function(){go((n||0)+1)},300);return;}hl(type);badge();}
function start(){setTimeout(function(){go(0)},1800);}if(document.readyState==='complete')start();else window.addEventListener('load',start);}catch(e){console.error('[Konekta] verified partner badge',e);}})();

/* ---- migrated footer logic ---- */
/* Konekta mobile layout */
(function(){try{if(!window.matchMedia('(max-width:767px)').matches)return;var L=(document.documentElement.lang||'pt').slice(0,2);if(['pt','en','fr'].indexOf(L)<0)L='pt';
var S={pt:{where:'Para onde vai?',map:'Mapa',list:'Lista',all:'Mostrar todas as N comodidades'},en:{where:'Where are you going?',map:'Map',list:'List',all:'Show all N amenities'},fr:{where:'Où allez-vous ?',map:'Carte',list:'Liste',all:'Afficher les N équipements'}}[L];
/* Styles moved to konekta.css. */
var st=document.createElement('style');/* Styles moved to konekta.css. */document.body.classList.add('kn-m');
function el(tag,cls,txt){var e=document.createElement(tag);if(cls)e.className=cls;if(txt)e.textContent=txt;return e;}
function ic(name){return el('i','fa '+name);}
function home(){var f=document.querySelector('.bc-form-search-all');if(f&&!f.querySelector('.kn-pill')){var tc=f.querySelector('.tab-content');if(tc){var b=el('button','kn-pill');b.type='button';b.appendChild(ic('fa-search'));b.appendChild(document.createTextNode(S.where));tc.parentNode.insertBefore(b,tc);b.addEventListener('click',function(){f.classList.toggle('kn-open');});f.querySelectorAll('.nav-tabs a').forEach(function(a){a.addEventListener('click',function(){f.classList.add('kn-open');});});}}
if(/^\/(en|fr)?\/?$/.test(location.pathname)){var rows=[];document.querySelectorAll('.item-loop, .item-tour').forEach(function(c){var col=c.closest('[class*=col-]');var r=col&&col.parentElement;if(r&&rows.indexOf(r)<0&&!r.closest('.bc_search_map'))rows.push(r);});rows.forEach(function(r){r.classList.add('kn-hscroll');});}}
function map(){if(!document.body.classList.contains('has-search-map')||document.querySelector('.kn-mapbar'))return;var bar=el('div','kn-mapbar');var b=el('button','',S.map);b.type='button';b.insertBefore(ic('fa-map-o'),b.firstChild);bar.appendChild(b);document.body.appendChild(bar);
b.addEventListener('click',function(){var o=document.body.classList.toggle('kn-mapopen');b.textContent=' '+(o?S.list:S.map);b.insertBefore(ic(o?'fa-list':'fa-map-o'),b.firstChild);setTimeout(function(){window.dispatchEvent(new Event('resize'));},150);});}
function detail(n){var tp=document.getElementById('kn-top');if(!document.querySelector('[class*="bc_detail_"]'))return;if(!tp){if((n||0)<40)setTimeout(function(){detail((n||0)+1)},300);return;}if(tp.querySelector('.kn-car'))return;
var imgs=[];try{var fe=window.jQuery&&jQuery('.g-gallery .fotorama').data('fotorama');if(fe)imgs=fe.data.map(function(x){return x.img;});}catch(e){}if(!imgs.length)tp.querySelectorAll('.kn-mosaic img').forEach(function(i){imgs.push(i.src);});
if(imgs.length){var car=el('div','kn-car');var tr=el('div','kn-track');imgs.forEach(function(s,i){var im=document.createElement('img');im.src=s;if(i)im.loading='lazy';tr.appendChild(im);});car.appendChild(tr);var cnt=el('span','kn-count','1 / '+imgs.length);car.appendChild(cnt);
tr.addEventListener('scroll',function(){cnt.textContent=(Math.round(tr.scrollLeft/tr.clientWidth)+1)+' / '+imgs.length;},{passive:true});
var fab=el('div','kn-fab');var bk=el('a');bk.setAttribute('href','#');bk.appendChild(ic('fa-angle-left'));bk.addEventListener('click',function(e){e.preventDefault();if(history.length>1)history.back();else location.href='/';});
var r=el('div','r');var sh=el('a');sh.setAttribute('href','#');sh.appendChild(ic('fa-share-square-o'));sh.addEventListener('click',function(e){e.preventDefault();var s=tp.querySelector('.kn-share');if(s)s.click();});
var sv=el('a');sv.setAttribute('href','#');sv.appendChild(ic('fa-heart-o'));sv.addEventListener('click',function(e){e.preventDefault();var s=tp.querySelector('.kn-save');if(s){s.click();setTimeout(function(){sv.firstChild.className='fa '+(s.classList.contains('active')?'fa-heart':'fa-heart-o');},700);}});
r.appendChild(sh);r.appendChild(sv);fab.appendChild(bk);fab.appendChild(r);car.appendChild(fab);tp.insertBefore(car,tp.firstChild);}
document.querySelectorAll('.g-attributes .list-attributes').forEach(function(l){var it=l.querySelectorAll('.item');if(it.length>6&&!l.dataset.knm){l.dataset.knm=1;for(var i=6;i<it.length;i++)it[i].classList.add('kn-mhide');var b=el('button','kn-mmore',S.all.replace('N',it.length));b.type='button';b.addEventListener('click',function(){l.querySelectorAll('.kn-mhide').forEach(function(x){x.classList.remove('kn-mhide');});b.remove();});l.parentNode.insertBefore(b,l.nextSibling);}});}
function run(){home();map();detail(0);setTimeout(home,2000);}if(document.readyState==='complete')run();else window.addEventListener('load',run);}catch(e){console.error('[Konekta] mobile layout',e);}})();

/* Reservation card presentation, native Booking Core calculations retained. */
(function(){try{
    var I=window.KN_I18N||{};
    function tr(k,f){return I[k]||f;}
    function serviceType(){var m=document.body.className.match(/kn-type-([a-z]+)/);return m?m[1]:'';}
    function bookingRoot(){return document.querySelector('.bc_single_book_wrap')||document.querySelector('#hotel-rooms.hotel_rooms_form');}
    function closeSheet(root){if(!root)return;root.classList.remove('show');document.body.classList.remove('kn-booking-open');}
    function syncPrice(){
        var nav=document.querySelector('#kn-navbar .kn-nb-price');if(!nav)return;
        var total=document.querySelector('.bc_single_book_wrap .form-section-total li:first-child .price');
        var base=document.querySelector('.bc_single_book_wrap .form-head .price .text-lg');
        var value=total&&total.textContent.trim()?total.textContent.trim():(base?base.textContent.trim():'');
        if(value)nav.textContent=value;
    }
    function decorateDates(root){
        root.querySelectorAll('.form-date-field').forEach(function(field){
            var wrapper=field.querySelector('.date-wrapper');if(!wrapper||wrapper.querySelector('.kn-date-cells'))return;
            var display=wrapper.querySelector('.render');if(!display)return;
            var range=/kn-type-(space|hotel|car)/.test(document.body.className);
            var labels=range?[tr('check_in','Check-in'),tr('checkout','Checkout')]:[tr('date','Data')];
            var cells=document.createElement('div');cells.className='kn-date-cells'+(range?' kn-date-range':'');
            labels.forEach(function(label){var cell=document.createElement('div');cell.className='kn-date-cell';var title=document.createElement('strong');title.textContent=label;var value=document.createElement('span');value.className='kn-date-value';cell.appendChild(title);cell.appendChild(value);cells.appendChild(cell);});
            wrapper.insertBefore(cells,wrapper.firstChild);
            function update(){
                var raw=(display.textContent||'').replace(/\s+/g,' ').trim();
                var bits=range?raw.split(/\s+(?:-|–|—|to|até|au)\s+/i):[raw];
                cells.querySelectorAll('.kn-date-value').forEach(function(el,i){el.textContent=(bits[i]||bits[0]||tr('select_date','Selecionar')).trim();});
                display.setAttribute('aria-hidden','true');
            }
            update();new MutationObserver(update).observe(display,{childList:true,subtree:true,characterData:true});
        });
    }
    function attachHistoryBadge(root){
        if(!root||root.dataset.knPriceHistory)return;root.dataset.knPriceHistory='1';
        var type=serviceType(),data=window.bc_booking_data||{};if(!type||!data.id||!window.fetch)return;
        fetch('/konekta/price-indicator/'+encodeURIComponent(type)+'/'+encodeURIComponent(data.id),{credentials:'same-origin',headers:{'Accept':'application/json'}})
            .then(function(r){if(!r.ok)throw new Error('history unavailable');return r.json();})
            .then(function(d){
                if(!d.show)return;
                var badge=document.createElement('div');badge.className='kn-price-indicator'+(d.manual?' kn-price-special':'');
                var icon=document.createElement('i');icon.className='fa '+(d.manual?'fa-tag':'fa-tag');badge.appendChild(icon);
                badge.appendChild(document.createTextNode(d.manual?tr('special_price','Preço especial'):tr('below_average','Este preço está abaixo da média para 60 dias')));
                var card=root.querySelector('.bc_single_book')||root;card.insertBefore(badge,card.firstChild);
            }).catch(function(){});
    }
    function observeSheet(root){
        if(!root||root.dataset.knSheet)return;root.dataset.knSheet='1';
        var card=root.querySelector('.bc_single_book');if(card){var close=document.createElement('button');close.type='button';close.className='kn-sheet-close';close.setAttribute('aria-label',tr('close','Fechar'));close.innerHTML='<i class="fa fa-times"></i>';close.addEventListener('click',function(){closeSheet(root);});card.insertBefore(close,card.firstChild);}
        var observer=new MutationObserver(function(){document.body.classList.toggle('kn-booking-open',root.classList.contains('show'));});observer.observe(root,{attributes:true,attributeFilter:['class']});
        document.addEventListener('click',function(ev){if(document.body.classList.contains('kn-booking-open')&&ev.target===document.body)closeSheet(root);});
        document.addEventListener('keydown',function(ev){if(ev.key==='Escape')closeSheet(root);});
    }
    function enhance(){
        var root=bookingRoot();if(!root)return false;
        root.classList.add('kn-booking-card');decorateDates(root);observeSheet(root);attachHistoryBadge(root);syncPrice();
        var type=serviceType();var value=root.querySelector('.form-head .price .value');
        if(value&&(type==='space'||type==='hotel')&&!value.querySelector('.kn-price-unit')){var unit=document.createElement('span');unit.className='kn-price-unit';unit.textContent=' '+tr('night','/ noite');value.appendChild(unit);}
        var group=root.querySelector('.form-content');if(group&&!group.querySelector('.kn-guests-heading')){var guestFields=group.querySelectorAll('.form-guest-search');if(guestFields.length>1){var heading=document.createElement('strong');heading.className='kn-guests-heading';heading.textContent=tr('guests','Hóspedes');guestFields[0].parentNode.insertBefore(heading,guestFields[0]);}}
        root.querySelectorAll('.submit-group .btn span').forEach(function(label){label.textContent=tr('reserve','Reservar');});
        var total=document.querySelector('.bc_single_book_wrap .form-section-total');
        if(total&&!total.dataset.knObserve){total.dataset.knObserve='1';new MutationObserver(syncPrice).observe(total,{childList:true,subtree:true,characterData:true});}
        return true;
    }
    function run(tries){if(enhance())return;if((tries||0)<50)setTimeout(function(){run((tries||0)+1)},300);}
    if(document.readyState==='complete'||document.readyState==='interactive')run(0);else document.addEventListener('DOMContentLoaded',function(){run(0);});
}catch(e){console.error('[Konekta] mobile booking card',e);}})();


/* ===== JavaScript migrated from Body scripts (2026-10-20) ===== */

/* Konekta: cartao de reserva estilo Airbnb (todos os servicos) */
(function(){try{
var L=(document.documentElement.lang||'pt').slice(0,2);
var ALL={
pt:{ci:'Check-in',co:'Checkout',dt:'Data',pu:'Levantamento',dr:'Devolução',sel:'Adicionar data',g:'Hóspedes',h1:'hóspede',hn:'hóspedes',p:'Pessoas',p1:'pessoa',pn:'pessoas',b:'Bilhetes',b1:'bilhete',bn:'bilhetes',mx:'Máximo de %d hóspedes',nt:' / noite',bk:'Reservar agora',pl:'Local de levantamento',dl:'Local de devolução',ad:'Indique a morada',dy:' / dia',from:'desde '},
en:{ci:'Check-in',co:'Checkout',dt:'Date',pu:'Pick-up',dr:'Drop-off',sel:'Add date',g:'Guests',h1:'guest',hn:'guests',p:'People',p1:'person',pn:'people',b:'Tickets',b1:'ticket',bn:'tickets',mx:'Maximum %d guests',nt:' / night',bk:'Book now',pl:'Pick-up location',dl:'Drop-off location',ad:'Enter address',dy:' / day',from:'from '},
fr:{ci:'Arrivée',co:'Départ',dt:'Date',pu:'Prise en charge',dr:'Restitution',sel:'Ajouter une date',g:'Voyageurs',h1:'voyageur',hn:'voyageurs',p:'Personnes',p1:'personne',pn:'personnes',b:'Billets',b1:'billet',bn:'billets',mx:'%d voyageurs maximum',nt:' / nuit',bk:'Réserver maintenant',pl:'Lieu de prise en charge',dl:'Lieu de restitution',ad:'Saisissez l’adresse',dy:' / jour',from:'à partir de '}};
var S=ALL[L]?ALL[L]:ALL.pt;
var CFG={
 space:{cells:['ci','co'],grp:['g','h1','hn'],unit:'nt'},
 car:{cells:['pu','dr'],grp:null,unit:'dy'},
 tour:{cells:['dt'],grp:['p','p1','pn'],unit:''},
 boat:{cells:['dt'],grp:['p','p1','pn'],unit:''},
 event:{cells:['dt'],grp:['b','b1','bn'],unit:''}};
function fmt(d){if(!d)return S.sel;var p=String(d).split('-');return p.length===3?p[2]+'/'+p[1]+'/'+p[0]:d;}
function cell(lbl){var c=document.createElement('div');c.className='kn-dcell';var b=document.createElement('strong');b.textContent=lbl;var s=document.createElement('span');c.appendChild(b);c.appendChild(s);return c;}
function go(n){
 var app=document.querySelector('#bc_space_book_app,#bc_car_book_app,#bc_tour_book_app,#bc_boat_book_app,#bc_event_book_app');if(!app)return;
 var type=app.id.split('_')[1];var C=CFG[type];
 var vm=app.__vue__;var fc=app.querySelector('.form-content');var dw=app.querySelector('.date-wrapper');
 if(!vm||!fc||!dw){if(n<40)setTimeout(function(){go(n+1)},250);return;}
 var root=app.closest('.bc_single_book_wrap');if(!root||root.classList.contains('kn-bk2'))return;
 root.classList.add('kn-bk2','kn-t-'+type);
 var cells=document.createElement('div');cells.className='kn-dcells';
 var cs=C.cells.map(function(k){var c=cell(S[k]);cells.appendChild(c);return c;});
 dw.insertBefore(cells,dw.firstChild);
 var gs=fc.querySelectorAll('.form-guest-search');var gw=null;
 if(C.grp&&gs.length&&gs[0].parentNode!==fc){gw=gs[0].parentNode;gw.classList.add('kn-gbox');gw.setAttribute('data-l',S[C.grp[0]]);
  var mx=(window.bc_booking_data||{}).max_guests;if(type==='space'&&mx)gs[gs.length-1].setAttribute('data-max',S.mx.replace('%d',mx));
  gw.addEventListener('click',function(e){if(e.target===gw)gw.classList.toggle('kn-open');setTimeout(upd,60);});
  document.addEventListener('click',function(e){if(!gw.contains(e.target))gw.classList.remove('kn-open');});}
 var val=app.querySelector('.form-head .price .value');if(val&&C.unit)val.setAttribute('data-n',S[C.unit]);
 var lab=app.querySelector('.form-head .price .label');if(lab&&!C.unit)lab.textContent=S.from;
 function rows(){
  var list=[];[].forEach.call(fc.children,function(el){el.classList.remove('kn-row','kn-first','kn-last');
   if(el.classList.contains('form-section-group')||el.classList.contains('kn-guests-heading'))return;
   if(el.offsetParent===null&&!el.classList.contains('form-date-field'))return;
   if(!el.classList.contains('form-group')&&!el.classList.contains('kn-gbox'))return;
   el.classList.add('kn-row');if(el.classList.contains('form-date-field'))list.unshift(el);else list.push(el);});
  if(list.length){list[0].classList.add('kn-first');list[list.length-1].classList.add('kn-last');}
 }
 function upd(){
  cs[0].lastChild.textContent=fmt(vm.start_date);if(cs[1])cs[1].lastChild.textContent=fmt(vm.end_date);
  if(gw){var t=0;gw.querySelectorAll('input[type=number]').forEach(function(i){t+=parseInt(i.value,10)||0;});
   if(type==='space')t=(parseInt(vm.adults,10)||0)+(parseInt(vm.children,10)||0);
   gw.setAttribute('data-s',t+' '+(t===1?S[C.grp[1]]:S[C.grp[2]]));}
  var ok=C.cells.length>1?!!(vm.start_date&&vm.end_date):!!vm.start_date;
  root.classList.toggle('kn-hasdates',ok);rows();
 }
 ['start_date','end_date','adults','children','person_types','ticket_types','hour','day','number'].forEach(function(k){if(k in vm.$data)vm.$watch(k,function(){setTimeout(upd,30);},{deep:true});});
 if(type==='car'){var LB=app.querySelectorAll('.form-date-field>.form-section-group>label');if(LB[0])LB[0].textContent=S.pl;if(LB[1])LB[1].textContent=S.dl;app.querySelectorAll('.form-date-field>.form-section-group input').forEach(function(i){i.setAttribute('placeholder',S.ad);});}
 app.querySelectorAll('.submit-group .btn span').forEach(function(s){s.textContent=S.bk;});
 upd();setTimeout(upd,800);
}
if(document.readyState==='complete')setTimeout(function(){go(0)},300);else window.addEventListener('load',function(){setTimeout(function(){go(0)},300);});
}catch(e){console.error('[Konekta] reservation card all services',e);}})();


/* Konekta: cartao de reserva estilo Airbnb (hotel) */
(function(){try{
var L=(document.documentElement.lang||'pt').slice(0,2);
var T={pt:['Check-in','Checkout','Adicionar data'],en:['Check-in','Checkout','Add date'],fr:['Arriv\u00e9e','D\u00e9part','Ajouter une date']};var S=T[L]?T[L]:T.pt;
function fmt(d){if(!d)return S[2];var p=String(d).split('-');return p.length===3?p[2]+'/'+p[1]+'/'+p[0]:d;}
function go(n){var app=document.getElementById('hotel-rooms');if(!app)return;var vm=app.__vue__;var row=app.querySelector('.form-search-row');var dw=row&&row.querySelector('.date-wrapper');
 if(!vm||!dw){if(n<40)setTimeout(function(){go(n+1)},250);return;}
 if(row.classList.contains('kn-hc'))return;row.classList.add('kn-hc');app.classList.add('kn-hotel');
 var cells=document.createElement('div');cells.className='kn-dcells';var cs=[0,1].map(function(i){var c=document.createElement('div');c.className='kn-dcell';var b=document.createElement('strong');b.textContent=S[i];var s=document.createElement('span');c.appendChild(b);c.appendChild(s);cells.appendChild(c);return s;});
 dw.insertBefore(cells,dw.firstChild);
 function upd(){cs[0].textContent=fmt(vm.start_date);cs[1].textContent=fmt(vm.end_date);}
 vm.$watch('start_date',upd);vm.$watch('end_date',upd);upd();}
if(document.readyState==='complete')setTimeout(function(){go(0)},300);else window.addEventListener('load',function(){setTimeout(function(){go(0)},300);});
}catch(e){console.error('[Konekta] hotel reservation card',e);}})();


/* Konekta: checkout simplificado (dados do perfil, NIF opcional) */
(function(){try{
var L=(document.documentElement.lang||'pt').slice(0,2);
var ALL={
pt:{t:'Os seus dados',e:'Editar',nif:'NIF (para fatura)',opt:'opcional',nifph:'Ex.: 5417000000',msg:'Adicionar mensagem para o anfitrião',msgph:'Hora de chegada, pedidos especiais...'},
en:{t:'Your details',e:'Edit',nif:'Tax ID / NIF (for invoice)',opt:'optional',nifph:'e.g. 5417000000',msg:'Add a message for the host',msgph:'Arrival time, special requests...'},
fr:{t:'Vos coordonnées',e:'Modifier',nif:'NIF (pour la facture)',opt:'facultatif',nifph:'ex. 5417000000',msg:"Ajouter un message pour l'hôte",msgph:"Heure d'arrivée, demandes spéciales..."}};
var S=ALL[L]?ALL[L]:ALL.pt;
function q(n){return document.querySelector('[name="'+n+'"]');}
function col(el){if(!el)return null;var g=el.closest('.form-group');if(!g)return el.closest('[class*="col-"]')||el.parentNode;var c=g.parentNode;return c&&/col-/.test(c.className)?c:g;}
function fire(el){['input','change'].forEach(function(t){el.dispatchEvent(new Event(t,{bubbles:true}));});}
function go(n){
 var fn=q('first_name'),ad=q('address_line_1');
 if(!fn||!ad){if(n<30)setTimeout(function(){go(n+1)},300);return;}
 if(document.body.classList.contains('kn-co'))return;document.body.classList.add('kn-co');
 var ln=q('last_name'),em=q('email'),ph=q('phone'),ct=q('country'),notes=q('customer_notes');
 ['address_line_1','address_line_2','city','state','zip_code'].forEach(function(k){var c=col(q(k));if(c)c.classList.add('kn-hide');});
 if(ct&&!ct.value&&ct.querySelector('option[value="AO"]')){ct.value='AO';fire(ct);}
 var row=col(fn)&&col(fn).parentNode;
 var NAT=!!document.querySelector('input[name*="nif" i]');
 var full=!NAT&&fn.value&&ln&&ln.value&&em&&em.value&&ph&&ph.value&&ct&&ct.value;
 /* NIF */
 var nifBox=document.createElement('div');nifBox.className='kn-nif';
 var nl=document.createElement('label');nl.textContent=S.nif+' ';var no=document.createElement('span');no.textContent='('+S.opt+')';nl.appendChild(no);
 var ni=document.createElement('input');ni.type='text';ni.className='form-control';ni.setAttribute('placeholder',S.nifph);ni.setAttribute('inputmode','numeric');ni.setAttribute('maxlength','20');
 nifBox.appendChild(nl);nifBox.appendChild(ni);
 /* mensagem */
 var mBox=null,mi=null;
 if(notes){var nc=col(notes);if(nc)nc.classList.add('kn-hide');
  mBox=document.createElement('div');mBox.className='kn-msg';
  var ml=document.createElement('a');ml.href='#';ml.textContent='+ '+S.msg;
  mi=document.createElement('textarea');mi.className='form-control';mi.setAttribute('rows','3');mi.setAttribute('placeholder',S.msgph);mi.style.display='none';
  ml.addEventListener('click',function(e){e.preventDefault();mi.style.display='block';ml.style.display='none';mi.focus();});
  mBox.appendChild(ml);mBox.appendChild(mi);}
 function sync(){if(!notes)return;var v=(!NAT&&ni.value.trim()?'NIF: '+ni.value.trim()+'\n':'')+(mi?mi.value:'');notes.value=v;fire(notes);}
 ni.addEventListener('input',sync);if(mi)mi.addEventListener('input',sync);
 if(notes&&notes.value){var m0=notes.value.match(/^NIF: (.*)\n?/);if(m0){ni.value=m0[1];}if(mi){mi.value=notes.value.replace(/^NIF: .*\n?/,'');if(mi.value){mi.style.display='block';mi.previousSibling.style.display='none';}}}
 /* resumo */
 if(row){
  var after=col(ph)?col(ph).parentNode:row;if(after!==row&&!after.contains(fn)){}
  if(full){
   [fn,ln,em,ph,ct].forEach(function(x){var c=col(x);if(c)c.classList.add('kn-pf');});
   var sm=document.createElement('div');sm.className='kn-sum';
   var h=document.createElement('div');h.className='kn-sum-h';var st=document.createElement('strong');st.textContent=S.t;var ed=document.createElement('a');ed.href='#';ed.textContent=S.e;h.appendChild(st);h.appendChild(ed);
   var b=document.createElement('div');b.className='kn-sum-b';
   function fill(){b.textContent='';[fn.value+' '+ln.value,em.value,ph.value].forEach(function(t){var d=document.createElement('div');d.textContent=t;b.appendChild(d);});}
   fill();sm.appendChild(h);sm.appendChild(b);
   ed.addEventListener('click',function(e){e.preventDefault();var o=document.body.classList.toggle('kn-coedit');sm.classList.toggle('kn-editing',o);fill();});
   row.parentNode.insertBefore(sm,row);
  }
  if(!NAT){after.parentNode.insertBefore(nifBox,after.nextSibling);if(mBox)nifBox.parentNode.insertBefore(mBox,nifBox.nextSibling);}else if(mBox){var nn=document.querySelector('input[name*="nif" i]');var anc=nn.closest('.form-group')||nn.parentNode;anc.parentNode.insertBefore(mBox,anc.nextSibling);}
 }
}
if(document.readyState==='complete')setTimeout(function(){go(0)},300);else window.addEventListener('load',function(){setTimeout(function(){go(0)},300);});
}catch(e){console.error('[Konekta] simplified checkout',e);}})();


/* Konekta: referencia Multicaixa em popup */
(function(){try{
var L=(document.documentElement.lang||'pt').slice(0,2);
var ALL={
pt:{t:'Pague com Multicaixa',s:'Use o Multicaixa Express ou um ATM',ent:'Entidade',ref:'Referência',val:'Valor',until:'Válido até',cp:'Copiar',ok:'Copiado',how:'No Multicaixa Express ou ATM: Pagamentos > Pagamento por referência. Insira a entidade, a referência e o valor.',auto:'A reserva fica confirmada automaticamente após o pagamento.',close:'Fechar',see:'Ver referência de pagamento',hd:'a sua reserva aguarda pagamento.',sub:'O detalhe da reserva fica guardado no seu histórico.'},
en:{t:'Pay with Multicaixa',s:'Use Multicaixa Express or an ATM',ent:'Entity',ref:'Reference',val:'Amount',until:'Valid until',cp:'Copy',ok:'Copied',how:'In Multicaixa Express or at an ATM: Payments > Payment by reference. Enter the entity, reference and amount.',auto:'Your booking is confirmed automatically after payment.',close:'Close',see:'See payment reference',hd:'your booking is awaiting payment.',sub:'The booking details are saved in your booking history.'},
fr:{t:'Payer avec Multicaixa',s:'Utilisez Multicaixa Express ou un distributeur',ent:'Entité',ref:'Référence',val:'Montant',until:"Valable jusqu'au",cp:'Copier',ok:'Copié',how:'Dans Multicaixa Express ou au distributeur : Paiements > Paiement par référence. Saisissez l’entité, la référence et le montant.',auto:'Votre réservation est confirmée automatiquement après le paiement.',close:'Fermer',see:'Voir la référence de paiement',hd:'votre réservation est en attente de paiement.',sub:'Le détail de la réservation est enregistré dans votre historique.'}};
var S=ALL[L]?ALL[L]:ALL.pt;
function find(re){var best=null;document.querySelectorAll('li,p,div,tr,dd,span').forEach(function(e){var t=e.textContent.replace(/\s+/g,' ').trim();if(t.length<90&&re.test(t)&&t.replace(re,'').replace(/^[\s:]+/,'').trim()){if(!best||best.contains(e))best=e;}});if(!best)return '';return best.textContent.replace(/\s+/g,' ').trim().replace(re,'').replace(/^[\s:]+/,'').trim();}
function grp(r){return r.replace(/\D/g,'').replace(/(\d{3})(?=\d)/g,'$1 ');}
function row(lbl,val,copy){var r=document.createElement('div');r.className='kn-ref-row';var a=document.createElement('span');a.textContent=lbl;var b=document.createElement('strong');b.textContent=val;r.appendChild(a);r.appendChild(b);
 if(copy){var c=document.createElement('button');c.type='button';c.className='kn-ref-cp';c.textContent=S.cp;c.addEventListener('click',function(){var v=copy;try{navigator.clipboard.writeText(v);}catch(e){}c.textContent=S.ok;setTimeout(function(){c.textContent=S.cp;},1500);});r.appendChild(c);}return r;}
function go(){
 if(!/\/booking\//.test(location.pathname))return;
 var ref=find(/^(Payment reference|Refer[eê]ncia de pagamento|Refer[eê]ncia|Référence de paiement)\s*:?/i);
 if(!ref||!/\d{6,}/.test(ref))return;
 ref=ref.match(/\d[\d\s]{5,}\d/)[0].replace(/\s/g,'');
 var ent=(find(/^(Entity|Entidade|Entité)\s*:?/i).match(/\d+/)||[''])[0];
 var val=find(/^(Valor|Amount|Montant)\s*:?/i);
 var until=find(/^(Valid until|V[aá]lido at[eé]|Valable jusqu.au)\s*:?/i);
 /* traduz cabecalho e linhas em ingles */
 var tw=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT,null),nd;
 while((nd=tw.nextNode())){var v=nd.nodeValue;
  if(/Your Booking Order is .* yet!/.test(v))nd.nodeValue=v.replace(/\s*Your Booking Order is .* yet!/,' '+S.hd);
  else if(/The order detail is saved in the Booking history\./.test(v))nd.nodeValue=v.replace(/The order detail is saved in the Booking history\./,S.sub);
  else{var M=[[/Pay with Multicaixa Express or ATM/,S.s],[/^\s*Entity:/,S.ent+':'],[/^\s*Payment reference:/,S.ref+':'],[/^\s*Valid until:/,S.until+':'],[/Your booking will be confirmed automatically after ProxyPay confirms the payment\./,S.auto]];M.forEach(function(m){if(m[0].test(nd.nodeValue))nd.nodeValue=nd.nodeValue.replace(m[0],m[1]);});}}
 /* modal */
 var ov=document.createElement('div');ov.className='kn-ref-ov';
 var bx=document.createElement('div');bx.className='kn-ref-box';bx.setAttribute('role','dialog');
 var x=document.createElement('button');x.type='button';x.className='kn-ref-x';x.setAttribute('aria-label',S.close);x.textContent='×';
 var h=document.createElement('h3');h.textContent=S.t;var s=document.createElement('p');s.className='kn-ref-s';s.textContent=S.s;
 bx.appendChild(x);bx.appendChild(h);bx.appendChild(s);
 if(ent)bx.appendChild(row(S.ent,ent,ent));
 bx.appendChild(row(S.ref,grp(ref),ref));
 if(val)bx.appendChild(row(S.val,val,null));
 if(until)bx.appendChild(row(S.until,until,null));
 var p1=document.createElement('p');p1.className='kn-ref-how';p1.textContent=S.how;var p2=document.createElement('p');p2.className='kn-ref-auto';p2.textContent=S.auto;
 var cl=document.createElement('button');cl.type='button';cl.className='kn-ref-close';cl.textContent=S.close;
 bx.appendChild(p1);bx.appendChild(p2);bx.appendChild(cl);ov.appendChild(bx);document.body.appendChild(ov);
 function open(){ov.classList.add('show');document.body.style.overflow='hidden';}
 function shut(){ov.classList.remove('show');document.body.style.overflow='';}
 x.addEventListener('click',shut);cl.addEventListener('click',shut);ov.addEventListener('click',function(e){if(e.target===ov)shut();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape')shut();});
 /* botao para reabrir */
 var again=document.createElement('button');again.type='button';again.className='kn-ref-again';again.textContent=S.see;again.addEventListener('click',open);
 var anchor=null;document.querySelectorAll('li,p,div').forEach(function(e){var t=e.textContent.replace(/\s+/g,' ').trim();if(t.length<90&&/^(Payment reference|Refer)/i.test(t)&&(!anchor||anchor.contains(e)))anchor=e;});
 if(anchor&&anchor.parentNode)anchor.parentNode.insertBefore(again,anchor.nextSibling);
 if(/Por pagar|Unpaid|Non pay|Pendente|Pending/i.test(document.body.textContent))open();
}
if(document.readyState==='complete')setTimeout(go,300);else window.addEventListener('load',function(){setTimeout(go,300);});
}catch(e){console.error('[Konekta] Multicaixa popup',e);}})();


/* Konekta: pagina da reserva (layout) */
(function(){try{
if(!/\/booking\//.test(location.pathname))return;
var L=(document.documentElement.lang||'pt').slice(0,2);
var ALL={
pt:{n:'Reserva n.º',pend:'Aguarda pagamento',ok:'Reserva confirmada',bad:'Reserva cancelada',sp:'Pague com a referência Multicaixa abaixo para garantir a sua reserva.',sok:'Enviámos a confirmação para o seu email.',sbad:'Esta reserva já não está ativa.',next:'Próximos passos',s1:'Pague a referência no Multicaixa Express ou num ATM',s1b:'até',s2:'A reserva fica confirmada automaticamente e recebe um email',s3:'Os contactos do anfitrião ficam disponíveis no seu histórico',print:'Imprimir comprovativo',contact:'Contactar a Konekta',subj:'Reserva n.º '},
en:{n:'Booking no.',pend:'Awaiting payment',ok:'Booking confirmed',bad:'Booking cancelled',sp:'Pay with the Multicaixa reference below to secure your booking.',sok:'We sent the confirmation to your email.',sbad:'This booking is no longer active.',next:'Next steps',s1:'Pay the reference in Multicaixa Express or at an ATM',s1b:'by',s2:'Your booking is confirmed automatically and you get an email',s3:'The host contacts become available in your history',print:'Print receipt',contact:'Contact Konekta',subj:'Booking no. '},
fr:{n:'Réservation n°',pend:'En attente de paiement',ok:'Réservation confirmée',bad:'Réservation annulée',sp:'Payez avec la référence Multicaixa ci-dessous pour garantir votre réservation.',sok:'Nous avons envoyé la confirmation à votre email.',sbad:"Cette réservation n'est plus active.",next:'Prochaines étapes',s1:'Payez la référence dans Multicaixa Express ou au distributeur',s1b:"avant le",s2:'La réservation est confirmée automatiquement et vous recevez un email',s3:"Les coordonnées de l'hôte sont disponibles dans votre historique",print:'Imprimer le reçu',contact:'Contacter Konekta',subj:'Réservation n° '}};
var S=ALL[L]?ALL[L]:ALL.pt;
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e;}
function findLi(re){var r=null;document.querySelectorAll('li').forEach(function(li){var t=li.textContent.replace(/\s+/g,' ').trim();if(t.length<120&&re.test(t))r=r||li;});return r;}
function val(li,re){return li?li.textContent.replace(/\s+/g,' ').trim().replace(re,'').replace(/^[\s:]+/,'').trim():'';}
function go(n){
 var numRe=/^(N[uú]mero da reserva|Booking Number|Num[eé]ro de r[eé]servation)\s*:?/i;
 var liNum=findLi(numRe);
 if(!liNum){if(n<20)setTimeout(function(){go(n+1)},300);return;}
 if(document.body.classList.contains('kn-bd'))return;document.body.classList.add('kn-bd');
 var list=liNum.parentNode;list.classList.add('kn-paycard');
 var notice=list.closest('.row')||list.parentNode.parentNode;notice.classList.add('kn-notice');
 var num=val(liNum,numRe);
 var liSt=findLi(/^(Estado da reserva|Booking Status|Statut)/i);var st=liSt?val(liSt,/^(Estado da reserva|Booking Status|Statut de la r[eé]servation)\s*:?/i):'';
 var kind=/pag[oa]$|paid|completed|confirm|conclu/i.test(st)&&!/por pagar|unpaid/i.test(st)?'ok':(/cancel|expir|fail|falh|anul/i.test(st)?'bad':'pend');
 var until=val(findLi(/^(V[aá]lido at[eé]|Valid until|Valable)/i),/^(V[aá]lido at[eé]|Valid until|Valable jusqu.au)\s*:?/i);
 /* coluna esquerda: banner + passos */
 var lc=null;[].forEach.call(notice.children,function(c){if(!c.contains(list))lc=lc||c;});
 var ban=el('div','kn-bstatus kn-st-'+kind);
 var hd0=el('div','kn-bs-head');hd0.appendChild(el('span','kn-bs-num',S.n+' '+num));hd0.appendChild(el('span','kn-bs-badge',st||S.pend));
 ban.appendChild(hd0);ban.appendChild(el('h2','kn-bs-t',kind==='ok'?S.ok:kind==='bad'?S.bad:S.pend));ban.appendChild(el('p','kn-bs-s',kind==='ok'?S.sok:kind==='bad'?S.sbad:S.sp));
 if(kind==='pend'){var stp=el('div','kn-steps');stp.appendChild(el('strong',null,S.next));var ol=el('ol');ol.appendChild(el('li',null,S.s1+(until?' '+S.s1b+' '+until:'')+'.'));ol.appendChild(el('li',null,S.s2+'.'));ol.appendChild(el('li',null,S.s3+'.'));stp.appendChild(ol);ban.appendChild(stp);}
 if(lc){lc.classList.add('kn-left');lc.insertBefore(ban,lc.firstChild);}else notice.parentNode.insertBefore(ban,notice);
 /* texto tecnico */
 var tw=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT,null),nd;while((nd=tw.nextNode())){if(/\(ProxyPay\)/.test(nd.nodeValue))nd.nodeValue=nd.nodeValue.replace(/\s*\(ProxyPay\)/,'');}
 /* os seus dados: esconder linhas vazias */
 document.querySelectorAll('.kn-notice ~ * li, .booking-success-detail li, .info-form li').forEach(function(li){if(li.closest('.kn-paycard'))return;var k=li.children;if(k.length>=2){var v=k[k.length-1].textContent.trim();if(!v)li.classList.add('kn-empty');}});
 document.querySelectorAll('div').forEach(function(d){if(d.children.length===2&&d.parentNode&&d.parentNode.children.length>4&&/^(Morada|Cidade|Prov[ií]ncia|C[oó]digo postal|Address|City|State|Zip|Pedidos especiais|Adresse|Ville)/i.test(d.children[0].textContent.trim())&&!d.children[1].textContent.trim())d.classList.add('kn-empty');});
 /* acoes */
 var hist=null;document.querySelectorAll('a.btn').forEach(function(a){if(/booking-history/.test(a.getAttribute('href')||''))hist=a;});
 if(hist){var bar=el('div','kn-actions-bar');hist.parentNode.insertBefore(bar,hist);
  var pr=el('a','btn kn-btn-o',S.print);pr.href='#';pr.addEventListener('click',function(e){e.preventDefault();window.print();});
  var ct=el('a','btn kn-btn-o',S.contact);var em=(window.KN_CONFIG&&KN_CONFIG.reportEmail)||'info@btouch.ao';ct.href='mailto:'+em+String.fromCharCode(63)+'subject'+String.fromCharCode(61)+encodeURIComponent(S.subj+num);
  bar.appendChild(ct);bar.appendChild(pr);bar.appendChild(hist);}
}
if(document.readyState==='complete')setTimeout(function(){go(0)},400);else window.addEventListener('load',function(){setTimeout(function(){go(0)},400);});
}catch(e){console.error('[Konekta] booking page layout',e);}})();
