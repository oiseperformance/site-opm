// Ré-indexation de la Biblio par petits lots : la page montre où il en est.
(()=>{const f=document.getElementById('rix'),t=document.getElementById('rit');if(!f)return;const b=f.querySelector('button'),va=async a=>{const d=new FormData(f);d.set('a',a);const r=await fetch('?p=bilan',{method:'POST',body:d});return r.json()};
if(+f.dataset.n){b.textContent='Reprendre la lecture';t.textContent='La dernière lecture n’est pas finie : '+f.dataset.n+' fichiers à lire.'}
f.addEventListener('submit',async e=>{e.preventDefault();b.disabled=true;t.textContent='Je prépare la lecture…';let rate=0,pr=+f.dataset.n>0;
for(;;){try{if(!pr){await va('reindex');pr=true}const r=await va('apanalyse');rate=0;t.textContent='Encore '+r.reste+' fichiers à lire. Garde cette page ouverte.';if(!r.reste||!r.fait)break}catch(x){if(++rate>3){t.textContent='La lecture s’est arrêtée. Recharge la page, puis appuie sur « Reprendre la lecture ».';b.disabled=false;return}await new Promise(o=>setTimeout(o,1500))}}
location.href='?p=bilan&fini=1'})})();
