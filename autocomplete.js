'use strict';
const input=document.getElementById('addressInput');
const coords=document.getElementById('selectedCoordinates');
const list=document.getElementById('addressSuggestions');
const statusText=document.getElementById('selectedLocation');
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
   const response=await fetch('geoapify.php',{method:'POST',body:new URLSearchParams({q,csrf:form.elements.csrf.value}),signal:current.signal,cache:'no-store'});
   const data=await response.json();if(current.signal.aborted)return;
   if(!response.ok)throw new Error(data.error||'Pencarian gagal.');
   if(!Array.isArray(data)||!data.length){message('Alamat tidak ditemukan. Coba nama jalan atau kelurahan.');return;}
   list.replaceChildren();
   for(const place of data){const b=document.createElement('button');b.type='button';b.className='address-option';b.textContent='📍 '+place.address;b.addEventListener('click',()=>{input.value=place.address;coords.value=place.latitude+','+place.longitude;statusText.textContent='Lokasi dipilih. Pastikan sesuai domisili.';list.replaceChildren();});list.append(b);}
  }catch(e){if(!current.signal.aborted)message(e.message||'Pencarian gagal.');}
 },500);
});
form.addEventListener('submit',e=>{clearTimeout(timer);controller?.abort();if(!coords.value&&!direct(input.value.trim())){e.preventDefault();message('Pilih alamat dari rekomendasi atau masukkan koordinat pin.');}});
