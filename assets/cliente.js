{
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const api=async(a,d)=>{let r,j;try{r=await fetch('api.php?a='+a,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)});j=await r.json()}catch{throw Error('Connessione assente. Controlla internet e riprova.')}if(!r.ok)throw Error(j.errore||'Riprova tra poco.');return j};
const modulo=(id,f)=>{const m=$(id);if(!m)return;m.onsubmit=async e=>{e.preventDefault();const er=m.querySelector('.er'),b=m.querySelector('button');er.hidden=true;b.disabled=true;try{await f()}catch(x){er.textContent=x.message;er.hidden=false}b.disabled=false}};
$$('[data-t]').forEach(b=>b.onclick=()=>{$$('[data-t]').forEach(x=>{x.setAttribute('aria-selected',x===b);$('#'+x.dataset.t).hidden=x!==b});$('#fine').hidden=true});
modulo('#fe',async()=>{await api('accedi',{tel:$('#e-t').value,password:$('#e-p').value});location.reload()});
modulo('#fr',async()=>{const r=await api('registra',{nome:$('#r-n').value,tel:$('#r-t').value,privacy:$('#r-p').checked});$('#fr').hidden=true;$('#fine').hidden=false;$('#fine a').href=r.wa;$('#e-t').value=$('#r-t').value});
modulo('#fn',async()=>{await api('nuovapw',{nuova:$('#n-p').value,vecchia:$('#n-v')?.value});location.reload()});
if($('#fuori'))$('#fuori').onclick=async()=>{await api('fuori',{}).catch(()=>{});location.reload()};
$$('[data-annulla]').forEach(b=>b.onclick=async()=>{if(!b.dataset.sicura){b.dataset.sicura=1;b.textContent='Tocca ancora per annullare';setTimeout(()=>{delete b.dataset.sicura;b.textContent='Annulla'},4000);return}try{await api('annulla',{id:b.dataset.annulla});location.reload()}catch(x){$('#ea').textContent=x.message;$('#ea').hidden=false}});
}
