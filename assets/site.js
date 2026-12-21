{
const D=JSON.parse(document.getElementById('dati').textContent),T=D.servizi.map(s=>({...s,prezzi:Object.fromEntries(s.prezzi)}));
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const esc=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const api=async(a,d)=>{let r,j;try{r=await fetch('api.php?a='+a,d?{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)}:{});j=await r.json()}catch{throw Error('Connessione assente. Controlla internet e riprova.')}if(!r.ok)throw Object.assign(Error(j.errore||'Riprova tra poco.'),{cod:r.status});return j};
const ZONE=[['testa','Testa','l',.065,'la testa',104,42],['collo','Collo','r',.125,'il collo',126,83],['spalle','Spalle','r',.245,'le spalle',158,112],['schiena','Schiena','l',.27,'la schiena',103,142],['lombari','Lombari','r',.385,'la zona lombare',136,208],['braccia','Braccia','l',.39,'le braccia',60,196],['mani','Mani','l',.51,'le mani',50,274],['gambe','Gambe','r',.70,'le gambe',142,384],['piedi','Piedi','l',.90,'i piedi',98,490]];
let zona='',durata=0;
const linee=()=>{const m=$('#mos').getBoundingClientRect(),k=$('#fig').getScreenCTM();if(!m.width||!k)return;
 $('#lin').innerHTML=ZONE.map(z=>{const b=$(`.z[data-z=${z[0]}]`).getBoundingClientRect(),x=k.a*z[5]+k.e-m.left,y=k.d*z[6]+k.f-m.top,X=(z[2]==='l'?b.right:b.left)-m.left,Y=b.top+b.height/2-m.top,g=X+(x-X)*.45;
 return`<g class="${z[0]===zona?'on':''}"><path d="M${X} ${Y}H${g}L${x} ${y}"/><circle cx="${x}" cy="${y}" r="5"/></g>`}).join('')};
const disegna=()=>{$$('[data-l]').forEach(e=>e.classList.toggle('on',e.dataset.l===zona));linee()};
$('#fig').onclick=e=>{const b=e.target.closest('[data-z]');if(b)scegli(b.dataset.z)};
$('#zone').innerHTML=ZONE.map(z=>`<button class="z ${z[2]}" style="top:${z[3]*100}%" data-z="${z[0]}" aria-pressed="false">${z[1]}</button>`).join('');
const scegli=z=>{zona=zona===z?'':z;pulisci();aggiorna();disegna()};
$('#zone').onclick=e=>{const b=e.target.closest('[data-z]');if(b)scegli(b.dataset.z)};

/* ── Ricerca: accenti, sinonimi, parole a metà, errori di battitura ── */
const norm=s=>s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,' ').trim();
const STOP=new Set('ho mal male di a al alla alle ai il la le lo i gli un una per con e che mi fa fanno da in del della delle dei massaggio massaggi massaggiatrice massaggiatore terapia terapie terapeutico terapeutici terapeutica domicilio casa provincia donna donne vicino me vorrei cerco dolore dolori sento minuti min mia mio mie miei'.split(' '));
const dist=(a,b)=>{let p=[...Array(b.length+1).keys()];for(let i=1;i<=a.length;i++){const c=[i];for(let j=1;j<=b.length;j++)c[j]=Math.min(p[j]+1,c[j-1]+1,p[j-1]+(a[i-1]!==b[j-1]));p=c}return p[b.length]};
const IDX=T.map(t=>({t,a:norm(t.nome).split(' '),b:norm(t.zone.join(' ')).split(' '),c:norm(t.parole+' '+t.testo).split(' ')}));
const voto=(w,list,peso)=>{let m=0;for(const x of list){if(x===w)return peso;if(w.length>2&&x.startsWith(w))m=Math.max(m,peso*.8);else if(w.length>3&&x.length>3&&(x.slice(0,-1)===w.slice(0,-1)||dist(w,x)<=(w.length>6?2:1)))m=Math.max(m,peso*.6)}return m};
const luogo=q=>{const n=' '+norm(q)+' ';return D.comuni.find(c=>n.includes(' '+norm(c[0])+' '))||D.comuni.find(c=>norm(q).split(' ').some(w=>w.length>4&&norm(c[0]).split(' ').some(x=>x.length>4&&(x.startsWith(w)||dist(w,x)<=1))))};
const senza=q=>{const l=luogo(q);if(!l)return norm(q);const p=norm(l[0]).split(' ');return norm(q).split(' ').filter(w=>!p.some(x=>x===w||(w.length>4&&x.length>4&&(x.startsWith(w)||dist(w,x)<=1)))).join(' ')};
const trova=q=>{const tutte=senza(q).split(' ').filter(Boolean);const min=tutte.find(w=>['30','45','60','90'].includes(w));const ws=tutte.filter(w=>!STOP.has(w)&&!/^\d+$/.test(w));
 return IDX.map(x=>{if(min&&!x.t.prezzi[min])return[0,x.t];if(!ws.length)return[1,x.t];let s=0,ok=0;for(const w of ws){const v=Math.max(voto(w,x.a,5),voto(w,x.b,4-x.b.length*.2),voto(w,x.c,3));if(v)ok++;s+=v}return[ok>=ws.length/2?s:0,x.t]}).filter(x=>x[0]>0).sort((a,b)=>b[0]-a[0]).map(x=>x[1])};
const q=$('#q'),sg=$('#sugg'),minPr=t=>Math.min(...Object.values(t.prezzi));
const pulisci=()=>{q.value='';sg.hidden=true;$('#qx').hidden=true};
q.oninput=()=>{const v=q.value.trim();$('#qx').hidden=!v;if(v&&zona){zona='';disegna()}aggiorna();sg.hidden=v.length<2;if(v.length<2)return;
 const r=trova(v).slice(0,4),l=luogo(v);sg.innerHTML=(l?`<a class="qui" href="${l[1]}">Vengo a casa tua: ${esc(l[0])}</a>`:'')+r.map(t=>`<button data-p="${esc(t.id)}">${esc(t.nome)}<span>da ${minPr(t)} €</span></button>`).join('')+(r.length?'':'<p>Nessun massaggio con queste parole. Prova “collo” o “gambe”.</p>')};
$('#qx').onclick=()=>{pulisci();aggiorna();q.focus()};
$('#fcerca').onsubmit=e=>{e.preventDefault();sg.hidden=true;q.blur();$('#massaggi').scrollIntoView()};
const aggiorna=()=>{const v=q.value.trim();let r=v?trova(v):T.filter(t=>!zona||t.zone.includes(zona));if(zona)r=[...r].sort((a,b)=>a.zone.length-b.zone.length);
 const tot=r.length;if(durata)r=r.filter(t=>t.prezzi[durata]);const z=ZONE.find(x=>x[0]===zona),num=n=>n===1?'1 massaggio':n+' massaggi';
 $('#conta').textContent=v?`${num(tot)} per “${v}”`:z?`${num(tot)} per ${z[4]}`:'Tocca una zona del corpo';$('#titm').textContent=v?`Risultati per “${v}”`:z?`Massaggi per ${z[4]}`:'Tutti i massaggi';
 $$('.z').forEach(b=>b.setAttribute('aria-pressed',b.dataset.z===zona));
 $('#durate').innerHTML=[0,30,45,60,90].map(d=>`<button class="f" data-d="${d}" aria-pressed="${d===durata}">${d?d+' min':'Tutti'}</button>`).join('');
 $('#lista-m').innerHTML=r.map(t=>`<li><h3>${esc(t.nome)}</h3><p>${esc(t.testo)}</p><div class="giu"><div class="pr">${Object.entries(t.prezzi).map(([m,e])=>`<span>${m} min <b>${e} €</b></span>`).join('')}</div><button class="btn" data-p="${esc(t.id)}">Prenota</button></div><a class="altro" href="${esc(t.url||'massaggio-'+t.id)}">Scopri di più</a></li>`).join('')||'<li><p>Nessun massaggio con questa scelta.</p><div class="giu"><button class="btn vuoto" id="tutti">Mostra tutti</button></div></li>'};
$('#durate').onclick=e=>{const b=e.target.closest('[data-d]');if(b){durata=+b.dataset.d;aggiorna();$(`[data-d="${durata}"]`).focus()}};
$('#lista-m').addEventListener('click',e=>{if(e.target.id==='tutti'){zona='';durata=0;pulisci();aggiorna();disegna()}});

/* ── Prenotazione in tre passi ── */
const dlg=$('#pren');let S={},giorni=null,scheda=false;
const loc=(g,o)=>new Date(g+'T12:00').toLocaleDateString('it',o),eu=()=>T.find(t=>t.id===S.id);
const passo=n=>{[1,2,3,4].forEach(k=>$('#p'+k).hidden=k!==n);$('#passi').hidden=n===4;$$('#passi li').forEach((l,k)=>l.className=k<n?'on':'');$('#pt').textContent=n===4?'Richiesta inviata':'Prenota';
 if(S.id){const a=`<b>${esc(eu().nome)}</b>, ${S.min} min, ${eu().prezzi[S.min]} €`;$('#r2').innerHTML=a;$('#r3').innerHTML=a+(S.g?`<br>${loc(S.g,{weekday:'long',day:'numeric',month:'long'})} alle ${S.o}`:'')}dlg.scrollTop=0};
const apri=id=>{S={};const lu=luogo(q.value);if(lu)$('#f-c').value=lu[0];const v=q.value.trim(),r=id?T.filter(t=>t.id===id):v?trova(v):zona?T.filter(t=>t.zone.includes(zona)):T,l=r.length?r:T;
 $('#scelte').innerHTML=l.flatMap(t=>Object.entries(t.prezzi).map(([m,e])=>`<button data-s="${esc(t.id)}" data-m="${m}"><span>${esc(t.nome)}<small>${m} minuti</small></span><b>${e} €</b></button>`)).join('')+(l.length<T.length?'<button data-tutti><span>Vedi tutti i massaggi</span></button>':'');
 passo(1);if(!dlg.open)dlg.showModal();document.documentElement.style.overflow='hidden';if(!scheda){scheda=true;ping()}
 const solo=id&&Object.keys(l[0].prezzi);if(solo&&solo.length===1)prendi(id,+solo[0])};
const prendi=(id,m)=>{S={id,min:m};passo(2);calendario()};
const calendario=async()=>{$('#e2').hidden=true;$('#avanti').disabled=true;$('#ore').innerHTML='';$('#cal').innerHTML='<p style="grid-column:1/-1">Cerco gli orari liberi…</p>';const io=S;
 try{giorni=(await api('liberi&min='+S.min)).giorni}catch(e){$('#cal').innerHTML='';$('#e2').textContent=e.message;$('#e2').hidden=false;return}if(io!==S)return;
 const k=Object.keys(giorni),vuoti=(new Date(k[0]+'T12:00').getDay()+6)%7;
 $('#cal').innerHTML=['lun','mar','mer','gio','ven','sab','dom'].map(x=>`<i>${x}</i>`).join('')+'<span></span>'.repeat(vuoti)+k.map((g,n)=>{const d=+g.slice(8);return`<button data-g="${g}"${giorni[g].length?'':' disabled'} aria-label="${loc(g,{weekday:'long',day:'numeric',month:'long'})}">${d}${n===0||d===1?`<small>${loc(g,{month:'short'})}</small>`:''}</button>`}).join('');
 const p=k.find(g=>giorni[g].length);if(p)giorno(p);else{$('#e2').textContent='Non ci sono orari liberi per questa durata. Scrivimi su WhatsApp.';$('#e2').hidden=false}};
const giorno=g=>{S.g=g;S.o='';$('#avanti').disabled=true;$$('#cal [data-g]').forEach(b=>{b.classList.toggle('sel',b.dataset.g===g);b.setAttribute('aria-pressed',b.dataset.g===g)});$('#ore').innerHTML=giorni[g].map(o=>`<button data-o="${o}" aria-pressed="false">${o}</button>`).join('')};
$('#scelte').onclick=e=>{const b=e.target.closest('button');if(!b)return;if('tutti'in b.dataset){zona='';pulisci();aggiorna();disegna();apri()}else prendi(b.dataset.s,+b.dataset.m)};
$('#cal').onclick=e=>{const b=e.target.closest('[data-g]');if(b)giorno(b.dataset.g)};
$('#ore').onclick=e=>{const b=e.target.closest('[data-o]');if(!b)return;S.o=b.dataset.o;$$('#ore button').forEach(x=>{x.classList.toggle('sel',x===b);x.setAttribute('aria-pressed',x===b)});$('#avanti').disabled=false;$('#avanti').scrollIntoView({block:'nearest'})};
$('#avanti').onclick=()=>passo(3);$$('[data-passo]').forEach(b=>b.onclick=()=>passo(+b.dataset.passo));
const ferma=(id,m)=>{$('#e3').textContent=m;$('#e3').hidden=false;$(id)?.focus()};
$('#p3').onsubmit=async e=>{e.preventDefault();const n=$('#f-n'),t=$('#f-t');$('#e3').hidden=true;
 if(n&&n.value.trim().length<2)return ferma('#f-n','Scrivi il tuo nome.');if(t&&t.value.replace(/\D/g,'').length<9)return ferma('#f-t','Controlla il numero WhatsApp.');if(!$('#f-p').checked)return ferma('#f-p','Serve il consenso per inviare la richiesta.');
 const b=$('#manda');b.disabled=true;b.textContent='Invio…';
 try{const r=await api('prenota',{servizio:S.id,minuti:S.min,giorno:S.g,ora:S.o,nome:n?.value,tel:t?.value,comune:$('#f-c').value,nota:$('#f-m').value,privacy:true,sito:$('#f-s').value});$('#r4').textContent=`${r.servizio}, ${r.quando}`;$('#scrivi').href=r.wa;window.traccia?.('generate_lead',{servizio:S.id,minuti:S.min});passo(4)}
 catch(x){if(x.cod===409){passo(2);await calendario();$('#e2').textContent=x.message;$('#e2').hidden=false}else ferma('',x.message)}b.disabled=false;b.textContent='Invia la richiesta'};
document.addEventListener('click',e=>{if(!e.target.closest('.cerca'))sg.hidden=true;const b=e.target.closest('[data-p]');if(b){sg.hidden=true;apri(b.dataset.p)}else if(e.target.closest('[data-apri]'))apri()});
$$('dialog').forEach(d=>{d.onclose=()=>document.documentElement.style.overflow='';d.onclick=e=>{if(e.target===d||e.target.closest('[data-chiudi]'))d.close()}});

/* ── Insegna, video, installazione ── */
const ping=async()=>{if(document.hidden)return;try{const r=await api('ping',{scheda});const st=$('#stato'),t=r.testo.charAt(0).toLowerCase()+r.testo.slice(1);st.className='stato '+(r.aperto?'aperto':'chiuso');st.querySelector('b').textContent=r.aperto?'Aperta':'Chiusa';st.querySelector('span').textContent=t;st.setAttribute('aria-label',`${r.aperto?'Aperta':'Chiusa'}, ${t}. Vai agli orari`)}catch{}};
const bv=$('#bv'),pb=$('#pausa');bv.muted=true;const stato=()=>{pb.setAttribute('aria-label',bv.paused?'Avvia il video':'Ferma il video');pb.querySelector('use').setAttribute('href','assets/icone.svg#'+(bv.paused?'pla':'pau'))};
bv.onplay=bv.onpause=stato;pb.onclick=()=>bv.paused?bv.play().catch(()=>{}):bv.pause();if(matchMedia('(prefers-reduced-motion:reduce)').matches){bv.autoplay=false;bv.pause()}else bv.play().catch(()=>{});stato();
let ev=null;const ip=$('#ipop'),sola=matchMedia('(display-mode:standalone)').matches||navigator.standalone,K='app-no',OK='app-ok';
const hoApp=()=>{try{return!!localStorage.getItem(OK)}catch{return false}},giaInstallata=()=>{try{localStorage.setItem(OK,Date.now())}catch{}ip.hidden=true;$('#inst').hidden=true;$('#inst2').hidden=true};
if(sola)giaInstallata();navigator.getInstalledRelatedApps?.().then(a=>{if(a&&a.length)giaInstallata()}).catch(()=>{});
const mem2={get(){try{return+localStorage.getItem(K)||0}catch{return 0}},set(){try{localStorage.setItem(K,Date.now())}catch{}}};
const installa=async()=>{ip.hidden=true;if(ev){ev.prompt();const r=await ev.userChoice.catch(()=>({}));ev=null;r.outcome==='accepted'?giaInstallata():mem2.set()}else{try{localStorage.setItem(K,Date.now()+46*864e5)}catch{}$('#dinst').showModal()}};
const proponi=()=>{if(sola||hoApp()||Date.now()-mem2.get()<14*864e5)return;const ck=$('#cookie');if(dlg.open||(ck&&!ck.hidden))return setTimeout(proponi,4000);ip.hidden=false};
if(sola||hoApp()){$('#inst').hidden=true;$('#inst2').hidden=true}else setTimeout(proponi,6000);
addEventListener('beforeinstallprompt',e=>{e.preventDefault();ev=e});addEventListener('appinstalled',giaInstallata);
$('#ip-si').onclick=installa;$('#ip-no').onclick=()=>{ip.hidden=true;mem2.set()};$('#inst').onclick=installa;$('#inst2').onclick=e=>{e.preventDefault();installa()};
navigator.serviceWorker?.register('sw.js').catch(()=>{});
aggiorna();new ResizeObserver(linee).observe($('#mos'));document.fonts?.ready.then(linee);ping();setInterval(ping,45000);document.addEventListener('visibilitychange',ping);
{const u=new URLSearchParams(location.search),c=u.get('comune');if(c&&[...$('#f-c').options].some(o=>o.value===c))$('#f-c').value=c;if(location.hash==='#prenota'){const m=u.get('massaggio');apri(T.some(t=>t.id===m)?m:undefined)}}
}
