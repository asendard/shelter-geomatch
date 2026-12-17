'use strict';
const input=document.getElementById('addressInput');
const coords=document.getElementById('selectedCoordinates');
const list=document.getElementById('addressSuggestions');
const statusText=document.getElementById('selectedLocation');
const filter=document.querySelector('#filter'),state=document.querySelector('#state');
function filterRows(){
 for(const el of document.querySelectorAll('details')){
  el.hidden=!el.querySelector('summary').textContent.toLowerCase().includes(filter.value.toLowerCase()) || !!state.value&&el.dataset.status!==state.value;
 }
}
filter?.addEventListener('input',filterRows);
state?.addEventListener('change',filterRows);
const mapNode=document.querySelector('#map');
if(mapNode && window.L){
 const m=L.map(mapNode,{scrollWheelZoom:false,zoomAnimation:false,fadeAnimation:false,markerZoomAnimation:false});
 const points=[JSON.parse(mapNode.dataset.pin),...JSON.parse(mapNode.dataset.sites)];
 if(mapNode.dataset.tiles==='1'){
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'<a href="https://www.openstreetmap.org/copyright">© OpenStreetMap contributors</a>'})
  .on('tileerror',()=>document.querySelector('#mapInfo').textContent='Peta jalan gagal dimuat. Gunakan daftar atau tautan Maps.').addTo(m);
 }
 points.forEach((p,i)=>L.marker(p,{title:i?'Rekomendasi '+i:'Domisili',icon:L.divIcon({html:i?String(i):'D',className:i?'site':'origin',iconSize:[30,30]})}).addTo(m));
 m.fitBounds(points,{padding:[35,35],maxZoom:15});
}
if(mapNode&&!window.L)document.querySelector('#mapInfo').textContent='Peta tidak tersedia. Gunakan tautan Maps.';
if(input){
 const form=input.closest('form'),gps=document.querySelector('#gps');
 let timer,controller,directory;
 const direct=v=>/^https?:\/\//i.test(v)||/^[-+\d.,\s]+$/.test(v);
 async function areas(){
  if(!directory){
   const response=await fetch('jakarta.json');
   if(!response.ok)throw new Error();
   directory=await response.json();
  }
  return directory;
 }
 function message(text){
  const el=document.createElement('p');
  el.textContent=text;
  list.replaceChildren(el);
 }
 function choose(place){
  input.value=place.address;
  coords.value=place.latitude+','+place.longitude;
  statusText.textContent='Lokasi dipilih. Periksa kembali sebelum melanjutkan.';
  list.replaceChildren();
  document.querySelector('#preview').focus();
 }
 function options(places){
  for(const place of places){
   const b=document.createElement('button');
   b.type='button'; b.className='address-option';
   b.textContent=place.address;
   b.onclick=()=>choose(place);
   list.append(b);
  }
 }
 function area([name,lat,lon]){
  return {address:name+' · Jakarta (perkiraan wilayah '+lat+', '+lon+')',latitude:lat,longitude:lon};
 }
 async function search(q){
  const active=controller=new AbortController();
  const timeout=setTimeout(()=>active.abort('timeout'),5000);
  let reason='';
  try{
   message('Mencari lokasi…');
   if(!gps){
    const res=await fetch('geoapify.php',{method:'POST',body:new URLSearchParams({q,csrf:form.elements.csrf.value}),signal:active.signal,cache:'no-store'});
    const data=await res.json();
    if(active!==controller)return;
    if([401,403].includes(res.status)){message('Sesi berakhir. Muat ulang dan masuk kembali.');return;}
    if(res.ok&&Array.isArray(data)&&data.length){list.replaceChildren();options(data);return;}
    reason=data.error||'Alamat belum ditemukan.';
   }
  }catch{reason='Pencarian online gagal.';}
  finally{clearTimeout(timeout);}
  if(active!==controller)return;
  const needle=q.toLowerCase().replace(/\b(dki|jakarta)\b/g,'').trim();
  const matches=needle.length>=3?(await areas().catch(()=>[]))
   .filter(([name])=>name.toLowerCase().includes(needle))
   .sort((a,b)=>a[0].length-b[0].length).slice(0,6):[];
  if(active!==controller)return;
  message([reason,matches.length?'Pilihan wilayah Jakarta dari GeoNames. Titik perkiraan, bukan alamat persis.':'Coba nama wilayah Jakarta lain atau gunakan koordinat.'].join(' '));
  options(matches.map(area));
  if(!gps){
   const retry=document.createElement('button');
   retry.type='button';retry.textContent='Coba lagi';retry.onclick=()=>search(q);
   list.append(retry);
  }
 }
 function reset(){
  clearTimeout(timer);controller?.abort();controller=null;
  coords.value='';statusText.textContent='';list.replaceChildren();
  if(mapNode)document.querySelector('#review').hidden=true;
  document.querySelectorAll('article').forEach(a=>a.hidden=true);
 }
 input.addEventListener('input',()=>{
  reset();
  const q=input.value.trim();
  if(q.length>=3&&!direct(q))timer=setTimeout(()=>search(q),350);
 });
 input.addEventListener('keydown',e=>{
  if(e.key==='ArrowDown'){e.preventDefault();list.querySelector('button')?.focus();}
 });
 list.addEventListener('keydown',e=>{
  if(e.key==='Escape'){list.replaceChildren();input.focus();}
  if(e.key==='ArrowDown'||e.key==='ArrowUp'){
   e.preventDefault();
   const next=e.key==='ArrowDown'?e.target.nextElementSibling:e.target.previousElementSibling;
   (next?.matches('button')?next:input).focus();
  }
 });
 gps?.addEventListener('click',()=>{
  reset();
  const job=controller=new AbortController();
  const fail=()=>{if(job===controller)message('GPS tidak tersedia atau di luar Jakarta. Ketik nama wilayah.');};
  if(!navigator.geolocation)return fail();
  message('Menunggu izin lokasi…');
  navigator.geolocation.getCurrentPosition(async ({coords:c})=>{
   const dist=([,x,y])=>Math.hypot(x-c.latitude,y-c.longitude);
   const nearest=(await areas().catch(()=>[])).slice().sort((a,b)=>dist(a)-dist(b))[0];
   if(job!==controller)return;
   if(!nearest||dist(nearest)>.04||c.accuracy>3000)return fail();
   message('Perkiraan GPS ±'+Math.round(c.accuracy)+' m. Pilih jika sesuai.');
   options([area(nearest)]);
  },fail,{timeout:8000});
 });
 form.addEventListener('submit',e=>{
  clearTimeout(timer);controller?.abort();controller=null;
  if(!coords.value&&!direct(input.value.trim())){
   e.preventDefault();
   if(list.querySelector('.address-option'))list.querySelector('.address-option').focus();
   else if(input.value.trim().length>=3)search(input.value.trim());
   else message('Ketik minimal tiga karakter.');
  }
 });
}
for(const button of document.querySelectorAll('.apply-pin')){
 button.addEventListener('click',()=>{
  const form=button.closest('details').querySelector('form');
  const [lat,lon]=JSON.parse(button.dataset.pin);
  form.elements.lat.value=lat;
  form.elements.lon.value=lon;
  form.elements.verified.checked=false;
  form.elements.note.focus();
 });
}
for(const form of document.querySelectorAll('details form')){
 const preview=form.querySelector('.preview-pin');
 const update=()=>{
  const lat=form.elements.lat.value,lon=form.elements.lon.value;
  preview.hidden=!(lat&&lon&&+lat>=-11.5&&+lat<=6.5&&+lon>=94.5&&+lon<=141.5);
  preview.href='https://www.google.com/maps/search/?api=1&query='+encodeURIComponent(lat+','+lon);
 };
 form.addEventListener('input',update);
 form.closest('details').addEventListener('click',update);
 update();
}

