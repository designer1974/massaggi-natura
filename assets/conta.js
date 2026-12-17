// Conta la visita in modo anonimo.
{const p=()=>document.hidden||fetch('api.php?a=ping',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}'}).catch(()=>{});p();setInterval(p,45000)}
