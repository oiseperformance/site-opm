(()=>{
// éthanol : économie selon les kilomètres et la consommation
document.querySelectorAll('.ge').forEach(g=>{const q=s=>g.querySelector(s),k=q('[data-k=km]'),c=q('[data-k=co]'),n=v=>Math.round(v).toLocaleString('fr-FR').replace(/\s/g,'\u00a0');
const f=()=>{const e=Math.round(k.value/100*c.value*(1.89-.88*1.25)/10)*10;q('[data-o=km]').textContent=n(+k.value)+'\u00a0km';q('[data-o=co]').textContent=c.value.replace('.',',')+'\u00a0L/100';q('[data-o=an]').textContent=n(e)+'\u00a0€';q('[data-o=mo]').textContent=Math.ceil(300/(e/12))+'\u00a0mois';q('[data-o=ci]').textContent=n(e*5-300)+'\u00a0€';
[k,c].forEach(i=>i.style.setProperty('--p',(i.value-i.min)/(i.max-i.min)*100+'%'))};k.oninput=c.oninput=f;f()});
// devis rapide
const d=document.querySelector('.dv');if(!d)return;const p=d.querySelector('.dp'),v=d.querySelector('input'),w=d.querySelector('.dw');let b='';
const maj=()=>{const t='Bonjour, je voudrais un prix.'+(b?'\nBesoin : '+b:'')+(v.value.trim()?'\nVoiture : '+v.value.trim():'');w.href='https://wa.me/33622132561?text='+encodeURIComponent(t)};
d.querySelectorAll('.dc button').forEach(x=>x.onclick=()=>{d.querySelectorAll('.dc button').forEach(o=>o.setAttribute('aria-pressed',o===x));b=x.dataset.b;p.innerHTML='<b></b><span></span>';p.firstChild.textContent=x.dataset.p;p.lastChild.textContent=x.dataset.t;maj()});v.oninput=maj;maj()})()
