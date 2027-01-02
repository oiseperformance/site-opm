// Automatique ou sur mesure : le choix fait à l'accueil suit le client jusqu'à l'envoi
(()=>{const lit=()=>{try{return localStorage.getItem('fsflux')}catch(e){return null}},garde=v=>{try{localStorage.setItem('fsflux',v)}catch(e){}};
for(const a of document.querySelectorAll('[data-flux]'))a.addEventListener('click',()=>garde(a.dataset.flux));
const R=[...document.querySelectorAll('#env [name=flux]')];if(!R.length)return;const u=new URLSearchParams(location.search).get('m'),v=['auto','manuel'].includes(u)?u:lit(),T=x=>(window.LANG_TR&&window.LANG_TR(x))||x,go=document.getElementById('go');
const dit=()=>{const m=R[1].checked;if(go)go.textContent=T(m?'Envoyer à l’atelier':'Envoyer le fichier');if(window.livraison)window.livraison()};if(v)for(const r of R)r.checked=r.value===v;for(const r of R)r.addEventListener('change',()=>{garde(r.value);dit()});dit()})();
