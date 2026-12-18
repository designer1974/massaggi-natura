// Google Analytics parte solo se la visitatrice accetta. La scelta resta salvata sul suo telefono.
{const s=document.currentScript,id=s.dataset.ga,b=document.getElementById('cookie'),K='cookie-ok';
let scelta=null;try{scelta=localStorage.getItem(K)}catch{}
window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};
gtag('consent','default',{analytics_storage:'denied',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});
let caricato=false;const avvia=()=>{if(caricato)return;caricato=true;gtag('consent','update',{analytics_storage:'granted'});gtag('js',new Date());gtag('config',id,{anonymize_ip:true});const x=document.createElement('script');x.async=true;x.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(id);document.head.append(x)};
window.traccia=(n,p)=>{if(caricato)gtag('event',n,p||{})};
const decidi=v=>{try{localStorage.setItem(K,v)}catch{}b.hidden=true;if(v==='si')avvia();else if(caricato)location.reload()};
if(scelta==='si')avvia();else if(scelta!=='no')b.hidden=false;
document.addEventListener('click',e=>{const c=e.target.closest('[data-ck]');if(c){e.preventDefault();if(c.dataset.ck==='apri')b.hidden=false;else decidi(c.dataset.ck);return}
 const w=e.target.closest('a[href^="https://wa.me"]');if(w)traccia('contatto_whatsapp');if(e.target.closest('[data-apri],[data-p]'))traccia('apre_prenotazione')});}
