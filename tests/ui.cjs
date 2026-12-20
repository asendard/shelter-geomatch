const assert=require('node:assert/strict');
const fs=require('node:fs');
const {randomBytes}=require('node:crypto');
const url='http://127.0.0.1:8037/';
const name=process.env.TEST_NAME;
const password=process.env.SGM_NEW_PASSWORD;
const errors=[];
const click=async(p,s)=>Promise.all([p.waitForNavigation(),p.locator(s).first().click()]);
const token=p=>p.locator('[name=csrf]').first().inputValue();
const post=async(p,form,path='')=>(await p.request.post(url+path,{form})).status();
const get=async(p,path)=>(await p.request.get(url+path)).status();
async function login(p,role,secret=password,allowed=true){
 p.on('pageerror',e=>errors.push(e.name));
 p.setDefaultTimeout(6000);
 await p.goto(url);
 const session=async()=> (await p.context().cookies()).find(c=>c.name.startsWith('sgm')).value;
 const before=await session();
 await p.fill('[name=username]',name+role);
 await p.fill('[name=password]',secret);
 await click(p,'button');
 if(!allowed){assert.equal(await p.locator('.error').count(),1);return;}
 assert((await session())!==before);
 assert.equal(await p.locator('#addressInput').count(),1);
}
async function search(p,text){
 await p.fill('#addressInput',text);
 await click(p,'#preview');
}
async function layouts(p){
 for(const width of [320,360,390,768,1366]){
  await p.setViewportSize({width,height:840});
  assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'overflow '+width);
  if(width===360||width===1366){
   await p.screenshot({path:'storage/qa-'+width+'.png',fullPage:true});
   await p.evaluate(require('axe-core').source);
   const issues=await p.evaluate(async()=> (await axe.run(document,{runOnly:['wcag2a','wcag2aa','wcag21aa']})).violations.map(v=>v.id));
   if(issues.length)console.log('axe',width,issues);
   assert.deepEqual(issues,[]);
  }
 }
 console.log('320/360/390/768/1366 + axe 360/1366 PASS');
}
async function acceptance(browser,p,fixture){
 const guest=await browser.newPage();
 await guest.goto(url);
 assert.equal(await post(guest,{},'geoapify.php'),401);
 assert.equal(await post(guest,{action:'save'}),401);
 assert.equal(await post(guest,{action:'login'}),403);
 for(const file of ['master.csv','.env','config.php','storage/review.json','schema.sql','vendor/autoload.php','dist/shelter-geomatch-v1.0.zip'])assert.equal(await get(guest,file),404);
 const csrf=await token(p);
 assert.equal(await get(p,'?tab=admin'),403);
 assert.equal(await get(p,'?client=2'),403);
 assert.equal(await get(p,'candidate.php'),process.env.TEST_RELEASE?404:403);
 assert.equal(await get(p,'health.php'),403);
 assert.equal(await post(p,{action:'save'}),403);
 assert.equal(await post(p,{q:'Tebet',csrf},'geoapify.php'),503);
 assert.equal(await post(p,{q:'Tebet'},'geoapify.php'),403);
 await p.fill('#addressInput','Tebet');
 await p.getByText('Coba lagi').waitFor();
 await click(p,'.address-option');
 assert.match(await p.inputValue('#selectedCoordinates'),/^-6\.\d+,106\.\d+$/);
 assert.equal(await p.locator('.rows section').count(),3);
 assert.equal(await p.locator('.preview section').count(),1);
 assert.match(await p.innerText('.coverage'),/12 dari 14/);
 await search(p,'https://maps.app.goo.gl/abc');
 assert.match(await p.innerText('.error'),/tautan pendek/);
 await search(p,'-6.2,106.8');
 assert.equal(await p.locator('.leaflet-marker-icon').count(),4);
 assert.match(await p.innerText('.method'),/garis lurus/);
 const old=await p.inputValue('#selectedCoordinates');
 await Promise.all([p.waitForNavigation(),p.click('#map',{position:{x:116,y:100}})]);
 assert.notEqual(await p.inputValue('#selectedCoordinates'),old);
 assert.match(await p.innerText('#quality'),/disesuaikan/);
 await layouts(p);
 const sort=async v=>Promise.all([p.waitForNavigation(),p.selectOption('[name=sort]',v)]);
 await sort('straight');
 assert.match(await p.innerText('.method'),/Rute tidak diminta/);
 await sort('minutes');
 await p.fill('[name=max_minutes]','10');await click(p,'#preview');
 assert.match(await p.innerText('.method'),/tidak diterapkan/);
 await sort('road');
 for(const n of ['1','5','10','all','3']){
  await Promise.all([p.waitForNavigation(),p.selectOption('#search [name=count]',n)]);
  assert.equal(await p.locator('.rows section').count(),n==='all'?12:+n);
 }
 await p.fill('[name=radius]','0.01');await search(p,'-6.2,106.8');
 assert.equal(await p.locator('.rows section,#whatsapp').count(),0);
 assert.equal(await p.locator('.preview section').count(),1);
 await search(p,'-6.41,106.2');
 assert.match(await p.innerText('article'),/radius/);
 await p.goto(url+'?tab=bulk');
 const upload=async file=>{await p.setInputFiles('[type=file]',file);await click(p,'section button');};
 await upload({name:'x.csv',mimeType:'text/csv',buffer:Buffer.from('<?php echo 1;')});
 assert(await p.locator('[role=alert]').count());
 await upload({name:'x.csv',mimeType:'text/csv',buffer:Buffer.from('kode,lokasi\nTEST,"-6.2,106.8"\n=1,?\nTEST,invalid')});
 assert.equal(await p.locator('article').count(),3);
 assert.equal(await p.locator('article .error').count(),2);
 const payload=await p.inputValue('[name=payload]'),sig=await p.inputValue('[name=sig]');
 const dl=p.waitForEvent('download');await p.getByText('Ekspor hasil CSV').click();
 const csv=fs.readFileSync(await (await dl).path(),'utf8');
 assert(csv.includes("'=1")&&!csv.includes('Usulan'));
 await upload('storage/test.xlsx');
 assert.equal(await p.locator('.cards section').count(),3);
 await p.goto(url+'?tab=master');
 await p.selectOption('#state','pending');
 assert.equal(await p.locator('details[data-status]:visible').count(),2);
 await p.locator('details[data-status]:visible summary').first().click();
 await click(p,'details[open] form button');
 assert.match(await p.innerText('body'),/berhasil disimpan/);
 console.log('HR Lead, CSV/XLSX, radius, fallback, map PASS');
 const staff=await browser.newPage();await login(staff,'hr_staff');
 for(const action of ['save','create','export','bulk','admin_code','admin_update']){
  assert.equal(await post(staff,{action,csrf:await token(staff),client:'1'}),403);
 }
 for(const path of ['?tab=admin','?tab=bulk','?tab=template','health.php','?tab=master&client=2'])assert.equal(await get(staff,path),403);
 await search(staff,'-6.2,106.8');
 await staff.evaluate(()=>Object.defineProperty(navigator,'clipboard',{value:{writeText:t=>window.testCopy=t}}));
 await staff.fill('#recipient','Contoh');await staff.click('#whatsapp');
 const copied=await staff.evaluate(()=>window.testCopy);
 assert(copied.includes('Contoh')&&copied.includes('Uji 1')&&!copied.includes('Usulan'));
 const it=await browser.newPage();await login(it,'it_admin');
 assert.equal(await get(it,'health.php'),200);
 assert.equal(await get(it,'?tab=bulk'),403);
 const adminPost=async data=>post(it,{csrf:await token(it),...data},'?tab=admin');
 await adminPost({action:'admin_client',name:'JNE Express',id:'2',active:'on'});
 assert.equal(await get(p,'?client=2'),403);
 await it.goto(url+'?tab=master&client=2');
 await it.click('.new-site summary');
 await it.fill('[name=name]','Uji 1');await it.fill('[name=region]','Wilayah klien kedua');
 await it.fill('[name=url]','https://www.google.com/maps/?q=-6.2,106.8');
 await click(it,'.new-site button');
 await it.click('details[data-status] summary');
 await it.fill('[name=lat]','-6.21');await it.fill('[name=lon]','106.81');
 await it.fill('[name=note]','Bukti simulasi');await it.check('[name=verified]');
 await click(it,'details[data-status] form button');
 await adminPost({action:'admin_client',name:'JNE Express',id:'2',active:'on'});
 await p.goto(url+'?client=2');await search(p,'-6.2,106.8');
 assert.equal(await p.locator('.cards section').count(),1);
 assert.match(await p.innerText('.cards'),/klien kedua/);
 assert.equal(await post(p,{action:'export',csrf,client:'2',payload,sig},'?tab=bulk&client=2'),403);
 await p.goto(url+'?tab=bulk&client=2');await upload('storage/test.xlsx');
 assert.equal(await p.locator('.cards section').count(),1);
 console.log('RBAC, client isolation, copy PASS');
 await accounts(browser,it,staff,guest,fixture);
 assert.deepEqual(errors,[]);
}
async function accounts(browser,it,staff,g,fixture){
 const admin=url+'?tab=admin';
 await it.goto(admin);
 await it.click('main details:first-of-type summary >> nth=0');
 await it.fill('input[name=name]:visible',name+'pending');
 await click(it,'details[open] button');
 const issued=async(role)=>{
  await it.goto(admin);
  const target='[data-user="'+name+role+'"]';
  await it.click(target+' summary');
  await it.check(target+' form:last-child [name=confirmed]');
  await click(it,target+' form:last-child button');
  return it.innerText('#issued');
 };
 const redeem=async(code,secret)=>{
  await g.goto(url+'?tab=activate');
  await g.fill('[name=code]',code);await g.fill('[name=new_password]',secret);
  await click(g,'button');
 };
 const fresh=()=>randomBytes(18).toString('hex');
 const secret=fresh();
 await redeem(await issued('pending'),secret);
 await login(g,'pending',secret);
 await click(g,'.ghost');
 const outdated=await issued('hr_staff');
 fixture('expire');await redeem(outdated,secret);
 assert.match(await g.innerText('.error'),/kedaluwarsa/);
 const code=await issued('hr_staff');
 await redeem(code,secret);
 assert.equal(await get(staff,'geoapify.php'),401);
 await redeem(code,fresh());
 assert.match(await g.innerText('.error'),/kedaluwarsa/);
 await login(g,'hr_staff',secret);
 await g.goto(url+'?tab=account');
 const next=fresh();
 await g.fill('[name=current]',fresh());await g.fill('[name=new_password]',next);
 await click(g,'main button');assert.match(await g.innerText('.error'),/salah/);
 await g.fill('[name=current]',secret);await g.fill('[name=new_password]',next);await click(g,'main button');
 await login(g,'hr_staff',next);
 await it.goto(admin);
 const t='[data-user="'+name+'hr_staff"]';
 await it.click(t+' summary');await it.uncheck(t+' [name=active]');
 await it.check(t+' form:first-of-type [name=confirmed]');await click(it,t+' form:first-of-type button');
 assert.equal(await get(g,'geoapify.php'),401);
 const recover=async suffix=>{
  await g.goto(url+'?tab=forgot');await g.fill('[name=username]',name+suffix);await click(g,'button');
  return g.innerText('[role=status]');
 };
 assert.equal(await recover('hr_lead'),await recover('unknown'));
 const bad={action:'login',username:name,csrf:await token(g)};
 for(let i=0;i<5;i++)assert.equal(await post(g,bad),200);
 assert.equal(await post(g,bad),429);
 console.log('Invite, activate, reset, expiry, reuse, revoke, change, disable, recovery, lockout PASS');
}
async function demoFlow(browser){
 const page=await browser.newPage();
 await login(page,'hr_lead',password,false);await login(page,'it_admin');
 await page.goto(url+'candidate.php');
 await page.setViewportSize({width:320,height:800});
 await page.fill('#addressInput','Tebet');await page.locator('.address-option').first().waitFor();
 await page.press('#addressInput','ArrowDown');await page.keyboard.press('Enter');
 await click(page,'#preview');await click(page,'button[value=simulate]');
 assert.match(await page.innerText('body'),/Simulasi selesai/);
 await page.goto(url+'candidate.php');
 await page.context().grantPermissions(['geolocation'],{origin:url});
 await page.context().setGeolocation({latitude:-6.2316,longitude:106.84605,accuracy:50});
 await page.click('#gps');await page.locator('.address-option').first().waitFor();
 assert.match(await page.innerText('body'),/Perkiraan GPS/);
 await page.close();assert.deepEqual(errors,[]);
 console.log('Demo IT only + candidate + GPS PASS');
}
module.exports={login,acceptance,demoFlow};
