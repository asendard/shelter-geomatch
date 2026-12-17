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
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'© OpenStreetMap contributors'})
  .on('tileerror',()=>document.querySelector('#mapInfo').textContent='Peta jalan gagal dimuat. Gunakan daftar atau tautan Maps.').addTo(m);
 }
 points.forEach((p,i)=>L.marker(p,{title:i?'Rekomendasi '+i:'Domisili',icon:L.divIcon({html:i?String(i):'D',className:i?'site':'origin',iconSize:[30,30]})}).addTo(m));
 m.fitBounds(points,{padding:[35,35],maxZoom:15});
}
if(mapNode&&!window.L)document.querySelector('#mapInfo').textContent='Peta tidak tersedia. Gunakan tautan Maps.';
if(input){
input.addEventListener('input',()=>{if(mapNode)document.querySelector('#review').hidden=true;document.querySelectorAll('article').forEach(a=>a.hidden=true);});
const form=input.closest('form');
let timer, controller;
const direct=v=>/^https?:\/\//i.test(v)||/^-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?$/.test(v);
function message(text){list.replaceChildren();const el=document.createElement('p');el.className='address-message';el.textContent=text;list.append(el);}
input.addEventListener('input',()=>{
 clearTimeout(timer);controller?.abort();coords.value='';statusText.textContent='';list.replaceChildren();
 const q=input.value.trim();if(q.length<3||direct(q))return;
 timer=setTimeout(async()=>{
  const current=new AbortController();controller=current;message('Mencari alamat...');
  try{
   const timeout=setTimeout(()=>current.abort('timeout'),5000); const response=await fetch('geoapify.php',{method:'POST',body:new URLSearchParams({q,csrf:form.elements.csrf.value}),signal:current.signal,cache:'no-store'});
   const data=await response.json();clearTimeout(timeout);if(current.signal.aborted)return;
   if(!response.ok)throw new Error(data.error||'Pencarian gagal.');
   if(!Array.isArray(data)||!data.length){message('Alamat tidak ditemukan. Coba nama jalan atau kelurahan.');return;}
   list.replaceChildren();
   for(const place of data){const b=document.createElement('button');b.type='button';b.className='address-option';b.textContent='📍 '+place.address;b.addEventListener('click',()=>{input.value=place.address;coords.value=place.latitude+','+place.longitude;statusText.textContent='Lokasi dipilih. Pastikan sesuai domisili.';list.replaceChildren();});list.append(b);}
  }catch(e){if(controller===current&&(!current.signal.aborted||current.signal.reason==='timeout')){message(current.signal.aborted?'Waktu pencarian habis. Gunakan koordinat.':e.message);const retry=document.createElement('button');retry.type='button';retry.textContent='Coba lagi';retry.onclick=()=>input.dispatchEvent(new Event('input'));list.append(retry);}}
 },300);
});
form.addEventListener('submit',e=>{clearTimeout(timer);controller?.abort();if(!coords.value&&!direct(input.value.trim())){e.preventDefault();message('Pilih alamat dari rekomendasi atau masukkan koordinat pin.');}});
}
