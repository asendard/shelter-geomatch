const {spawn,execFileSync}=require('node:child_process');
const {once}=require('node:events');
const {setTimeout:delay}=require('node:timers/promises');
const {chromium}=require('playwright-core');
const {login,acceptance,demoFlow}=require('./ui.cjs');
const env={...process.env,SGM_TILES:'0'};
if(!/^qa[a-f0-9]{12}$/.test(env.TEST_NAME))throw Error('Gunakan tests/run.ps1');
const php=(...args)=>execFileSync('php',['-d','display_errors=0',...args],{env,windowsHide:true,stdio:'pipe'});
async function run(browser,demo){
 env.SGM_DEMO=demo?'1':'0';
 env.SGM_DSN='mysql:host=127.0.0.1;dbname=sgm_'+(demo?'demo_':'')+env.TEST_NAME+';charset=utf8mb4';
 const release=!demo&&env.TEST_RELEASE;
 const setup=release?release+'/setup.php':'setup.php';
 const fixture=op=>php('tests/fixture.php',op);
 fixture('init');
 try{
  php(setup,'migrate');php(setup,'migrate');php(setup,'check');
  if(demo){php('setup.php','demo');console.log(php('tests/budget.php').toString().trim());}
  else{fixture('seed');php('tests/xlsx.php');}
  for(const role of ['hr_lead','hr_staff','it_admin'])php(setup,role==='it_admin'?'admin':'user',env.TEST_NAME+role,role);
  const serverEnv={...env};delete serverEnv.SGM_NEW_PASSWORD;
  for(let i=1;i<=(demo?1:3);i++){
   const server=spawn('php',['-d','display_errors=0','-d','upload_max_filesize=5M','-S','127.0.0.1:8037','-t',release?release+'/public':'public'],{env:serverEnv,windowsHide:true,stdio:'ignore'});
   const ended=once(server,'exit');
   try{
    await delay(600);
    if(server.exitCode!==null)throw Error('Port 8037 tidak tersedia');
    if(demo){await demoFlow(browser);continue;}
    const p=await browser.newPage();
    await login(p,'hr_lead');
    console.log('Restart '+i+' login PASS');
    if(i===3)await acceptance(browser,p,fixture);
    await p.close();
   }finally{server.kill();await ended;}
  }
 }finally{fixture('drop');}
}
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try{await run(browser,false);if(!env.TEST_RELEASE)await run(browser,true);}finally{await browser.close();}
})().catch(e=>{
 console.error(e.name,e.status??'',String(e.message).split('\n')[0].slice(0,120),e.stack.split('\n').filter(x=>x.includes('.cjs:')).slice(0,2));
 process.exitCode=1;
});
