const {chromium}=require('playwright-core'), assert=require('node:assert/strict');
if(!process.env.TEST_NAME)throw new Error('Gunakan tests/run.ps1');
const url='http://127.0.0.1:8037/';
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try{
 const page=await browser.newPage();
 page.setDefaultTimeout(4500);
 const errors=[];
 page.on('pageerror',e=>errors.push(e.name));
 const req=page.request;assert.equal((await req.get(url+'candidate.php')).status(),403);
 const post=async (form,path='')=>(await req.post(url+path,{form})).status();
 const token=()=>page.locator('[name=csrf]').first().inputValue();
 const click=async s=>{await Promise.all([page.waitForNavigation(),page.locator(s).first().click()]);};
 assert.equal(await post({},'geoapify.php'),401);
 assert.equal(await post({action:'save'}),401);
 for(const path of ['master.csv','.env','config.php','storage/audit.sql','schema.sql'])assert.equal((await req.get(url+path)).status(),404);
 for(const role of ['hr_lead','hr_staff','it_admin']){
 await page.goto(url);
 assert.equal(await post({action:'login'}),403);
 const sid=async()=> (await page.context().cookies()).find(c=>c.name.startsWith('sgm')).value;
 const before=await sid();
 await page.fill('[name=username]',process.env.TEST_NAME+role);
 await page.fill('[name=password]',process.env.SGM_NEW_PASSWORD);
 await click('button');
 assert.notEqual(await sid(),before);
 const csrf=await token();assert.equal((await req.get(url+'health.php')).status(),role==='it_admin'?200:403);
 assert.equal(await post({action:'save'}),403);
 if(role!=='hr_lead')assert.equal(await post({action:'export',csrf}),403);
 if(role==='hr_staff')assert.equal(await post({action:'save',csrf}),403);
 if(role==='it_admin')assert.equal(await post({action:'bulk',csrf}),403);
 if(role==='hr_lead'){
 assert.equal(await post({q:'Cengkareng',csrf},'geoapify.php'),503);
 assert.equal(await post({q:'Cengkareng'},'geoapify.php'),403);
  await page.fill('#addressInput','Cengkareng');
 await page.getByText('Coba lagi').waitFor();
 for(const q of ['Cengkareng Jakarta','Cipinang','Tebet','Kalibata','Palmerah']){
  await page.fill('#addressInput',q);
  await page.locator('.address-option').first().click();
  assert.match(await page.inputValue('#selectedCoordinates'),/^-6\.\d+,106\.\d+$/);
  console.log(q,'GeoNames PASS');
 }
 await page.goto(url+'candidate.php');
 for(const width of [320,360,390,768,1366]){
  await page.setViewportSize({width,height:800});
  await page.fill('#addressInput','Tebet');
  await page.locator('.address-option').first().waitFor();
  assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  await page.press('#addressInput','ArrowDown');
  await page.keyboard.press('Enter');
  await click('#preview');
  await click('button[value=simulate]');
  assert.match(await page.innerText('body'),/Simulasi selesai/);
  await page.goto(url+'candidate.php');
 }
  await page.context().grantPermissions(['geolocation'],{origin:url});
 await page.context().setGeolocation({latitude:-6.2316,longitude:106.84605,accuracy:50});
 await page.click('#gps');await page.locator('.address-option').first().waitFor();
 assert.match(await page.innerText('body'),/Perkiraan GPS/);
 await page.context().clearPermissions();
 await page.goto(url+'candidate.php');
 await page.setViewportSize({width:360,height:800});await page.screenshot({path:'docs/candidate.png',fullPage:true});
 console.log('candidate PASS');
 await page.goto(url);

 await page.fill('#addressInput','https://maps.app.goo.gl/abc');
 await click('#preview');
 assert.match(await page.innerText('body'),/Tautan pendek/);
 await page.fill('#addressInput','-6.2,106.8');
 await page.locator('#addressInput').press('Tab');
 assert.equal(await page.evaluate(()=>document.activeElement.id),'preview');
 await Promise.all([page.waitForNavigation(),page.keyboard.press('Enter')]);
 await click('#review button');
 assert.equal(await page.locator('.cards section').count(),3);
 await page.goto(url);
 let calls=0;
 await page.route('**/geoapify.php',r=>{calls++;return r.fulfill({json:[{address:'Patokan simulasi',latitude:-6.200000000012345,longitude:106.80000000009876}]})});
 await page.fill('#addressInput','Pa');await page.waitForTimeout(400);assert.equal(calls,0);
 await page.fill('#addressInput','Patokan');
 await page.click('.address-option');assert.equal(calls,1);
 await click('#preview');await click('#review button');
 assert.equal(await page.locator('.cards section').count(),3);
 assert.equal(await page.locator('.leaflet-marker-icon').count(),4);
 assert.match(await page.innerText('body'),/3 dari 4/);
 if(process.env.TEST_TILES==='1'){await page.waitForTimeout(2500);console.log('Loaded tiles',await page.locator('.leaflet-tile-loaded').count());}
 for(const width of [320,360,390,768,1366]){
 await page.setViewportSize({width,height:840});
 assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'overflow '+width);
 if(process.env.TEST_TILES==='1')await page.screenshot({path:'docs/ui-'+width+'.png',fullPage:true});
  if(width===360||width===1366){
  await page.evaluate(require('axe-core').source);
  const issues=await page.evaluate(async()=> (await axe.run(document,{runOnly:['wcag2a','wcag2aa','wcag21aa']})).violations.map(v=>[v.id,v.nodes.map(n=>n.target).slice(0,3)]));
  console.log('axe',width,JSON.stringify(issues));assert.deepEqual(issues,[]);
 }
 console.log(width,'PASS');
 }
 await page.goto(url+'?tab=bulk');
 const upload=async file=>{await page.setInputFiles('[type=file]',file);await click('section button');};
 await upload({name:'x.csv',mimeType:'text/csv',buffer:Buffer.from('<?php echo 1;')});
 assert(await page.locator('[role=alert]').count());
 await upload({name:'x.csv',mimeType:'text/csv',buffer:Buffer.from('kode,lokasi\nDEMO,"-6.2,106.8"\n=1,?\nTEST,invalid')});
 assert.equal(await page.locator('article').count(),3);
 assert.equal(await page.locator('article .error').count(),2);
 const dl=page.waitForEvent('download');
 await page.getByText('Ekspor hasil CSV').click();
 assert(require('fs').readFileSync(await (await dl).path(),'utf8').includes("'=1"));
 await upload('storage/test.xlsx');
 assert.equal(await page.locator('.cards section').count(),3);
 await page.goto(url+'?tab=master');
 await page.selectOption('#state','pending');
 assert.equal(await page.locator('details:visible').count(),1);
 await page.locator('details:visible summary').click();
 await click('details[open] button');
 assert.match(await page.innerText('body'),/berhasil disimpan/);
 }
 await click('.ghost');
 assert.equal(await post({action:'search',csrf}),401);
 console.log(role,'PASS');
 }
 assert.deepEqual(errors,[]);
 const bad={action:'login',username:process.env.TEST_NAME,csrf:await token()};
 for(let i=0;i<5;i++)assert.equal(await post(bad),200);
 assert.equal(await post(bad),429);
 console.log('lockout PASS');
 }finally{await browser.close()}
})().catch(e=>{console.error(e.message.slice(0,170),e.stack.split('\n').filter(x=>x.includes('ui.cjs')).pop());process.exitCode=1});






