// Envoie les fichiers choisis, ou tout un dossier, un par un dans « Ma base »
(()=>{const f=document.getElementById('bin');if(!f)return;const $=x=>document.getElementById(x),t=$('bit'),b=f.querySelector('button'),dos=$('bid');
if(matchMedia('(pointer:coarse)').matches&&!matchMedia('(any-pointer:fine)').matches)$('bidl').hidden=true;
const PAS=/\.(exe|mp4|jpe?g|png|pdf|apk|rar|7z|mmf2?|crdownload|html|md|txt)$/i,OUI=/\.(bin|ori|mpc|mod|fls|flash|dtf|hex|e2p|epr)$/i;
// Dans un dossier entier, ne garde que ce qui ressemble à une lecture de calculateur
const trie=x=>{const p=x.webkitRelativePath.split('/'),n=x.name;if(/mot.{0,4}passe|password/i.test(x.webkitRelativePath)||p.length>4||x.size<32768||x.size>16777216)return'';if(/\.zip$/i.test(n))return/backup|bins-opm/i.test(n)?'ok':'';if(!OUI.test(n)&&/\.[a-z]\w{1,5}$/i.test(n)||PAS.test(n)||x.size%512)return'';if(/off(?![a-z])|ad-?blue|dpf|egr|[_ \-]dtc|immo|rocketdump|ecudecoder/i.test(n))return'off';return'ok'};
const envoie=async(x,src)=>{const q=new FormData,c=f.elements.csrf.value;q.append('csrf',c);q.append('a','bin');q.append('genre',$('big').value);if(src)q.append('source',src);
if(!/\.zip$/i.test(x.name)&&window.CompressionStream&&crypto.subtle){const o=await x.arrayBuffer(),s=[...new Uint8Array(await crypto.subtle.digest('SHA-256',o))].map(v=>v.toString(16).padStart(2,'0')).join('');const k=new FormData;k.append('csrf',c);k.append('a','bconnu');k.append('sha',s);if((await(await fetch('?p=base',{method:'POST',body:k,credentials:'same-origin'})).json()).connu)return{ok:1,n:0};
const z=await new Response(new Blob([o]).stream().pipeThrough(new CompressionStream('gzip'))).blob();if(src&&z.size>o.byteLength*.97)return{ok:0,t:'fichier crypté'};if(z.size>=1024){q.append('gz','1');q.append('fichier',z,x.name)}else q.append('fichier',x)}else q.append('fichier',x);
return(await fetch('?p=base',{method:'POST',body:q,credentials:'same-origin'})).json()};
f.addEventListener('submit',async e=>{e.preventDefault();let off=0,aut=0;const r=[],l=[...$('bif').files].map(x=>[x,'']);for(const x of dos.files){const g=trie(x);if(g==='ok')l.push([x,'Dossier '+x.webkitRelativePath.split('/').slice(0,-1).join(', ')]);else g?off++:aut++}
if(!l.length){t.textContent=dos.files.length?'Aucune lecture de calculateur dans ce dossier.':'Choisis des fichiers ou un dossier.';return}
b.disabled=true;let n=0,d=0,g=0,suite=0;const garde=x=>{x.preventDefault()};addEventListener('beforeunload',garde);
for(let k=0;k<l.length;k++){const[x,src]=l[k];t.textContent='Fichier '+(k+1)+' sur '+l.length+' : '+x.name;if(x.size>16777216){r.push(x.name+' (plus de 16 Mo)');continue}if(PAS.test(x.name)){r.push(x.name+' (pas un bin)');continue}
let j=null;for(let w=0;w<3&&!j;w++)try{j=await envoie(x,src)}catch(_){await new Promise(y=>setTimeout(y,1500*(w+1)))}
if(!j){r.push(x.name+' (envoi raté)');if(++suite>4){r.push('envoi arrêté, relance pour continuer');break}continue}suite=0;if(j.ok){n+=j.n;g+=j.r||0;if(!j.n&&!j.r)d++}else r.push(x.name+' : '+j.t)}
removeEventListener('beforeunload',garde);b.disabled=false;f.reset();t.textContent=n+' rangés'+(g?', '+g+' stages appris':'')+(d?', '+d+' déjà connus':'')+(off?', '+off+' fichiers « OFF » laissés de côté':'')+(aut?', '+aut+' autres fichiers ignorés':'')+(r.length?'. Pas pris ('+r.length+') : '+r.slice(0,30).join(', '):'')+'.'})})();
