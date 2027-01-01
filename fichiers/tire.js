// Récupère les paquets chiffrés un par un
(()=>{const f=document.getElementById('tir'),t=document.getElementById('tit');if(!f)return;f.addEventListener('submit',async e=>{e.preventDefault();const b=f.querySelector('button'),n=+f.elements.nb.value;b.disabled=true;let r=0,s=0,d=0;const p=[];
for(let i=1;i<=n;i++){t.textContent='Paquet '+i+' sur '+n+', '+r+' rangés';let j=null;for(let w=0;w<3&&!j;w++)try{const q=new FormData;q.append('csrf',f.elements.csrf.value);q.append('a','tire');q.append('lot',f.elements.lot.value);q.append('i',i);j=await(await fetch('?p=base',{method:'POST',body:q,credentials:'same-origin'})).json()}catch(_){await new Promise(y=>setTimeout(y,2000))}
if(j&&j.ok){r+=j.n;s+=j.r||0;d+=(j.t||0)-(j.n||0)+(j.dj||0)}else{p.push(i+' : '+(j?j.t:'pas de réponse'));if(j&&j.plein)break}}
b.disabled=false;t.textContent='Fini. '+r+' rangés, '+s+' stages appris, '+d+' déjà connus. '+(p.length?'Ratés : '+p.join(', '):'Aucun raté.')})})();
