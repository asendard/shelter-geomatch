const {spawn,spawnSync}=require('node:child_process');
const {once}=require('node:events');
const env={...process.env};
delete env.SGM_NEW_PASSWORD;
delete env.SGM_GEO_KEY;
delete env.OSRM_BASE_URL;
env.SGM_TILES=env.TEST_TILES==='1'?'1':'0';
const server=spawn('php',['-d','display_errors=0','-d','upload_max_filesize=5M','-S','127.0.0.1:8037','-t','public'],{env,windowsHide:true,stdio:['ignore','ignore','pipe']});
(async()=>{
 try{
  const [output]=await once(server.stderr,'data');
  if(!output.toString().includes('started')){
   const [next]=await once(server.stderr,'data');
   if(!next.toString().includes('started'))throw Error('Periksa port 8037');
  }
  server.stderr.resume();
  const run=spawnSync(process.execPath,['tests/ui.cjs'],{stdio:'inherit',windowsHide:true,timeout:90000});
  process.exitCode=run.status??1;
 }finally{server.kill()}
})().catch(()=>{process.exitCode=1});


