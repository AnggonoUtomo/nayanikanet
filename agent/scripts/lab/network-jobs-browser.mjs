import {spawn} from 'node:child_process';
import {readFile,writeFile,mkdir} from 'node:fs/promises';
import path from 'node:path';
const root=process.cwd(), scratch=path.join(root,'storage/framework/testing/vs023-browser');
await mkdir(scratch,{recursive:true});
const fixture=JSON.parse(await readFile(path.join(root,'storage/app/private/network-jobs/TASK-NN-023/browser-fixture.json'),'utf8'));
const privateRoot=path.join(root,'storage/app/private/network-jobs/TASK-NN-023');
const testEnv={...process.env,APP_ENV:'testing',APP_DEBUG:'false',APP_URL:'http://127.0.0.1:8025',DB_DATABASE:'nayanikanet_testing',DB_URL:'',CACHE_STORE:'array',SESSION_DRIVER:'file',QUEUE_CONNECTION:'database',DB_QUEUE:'vs023-browser',INERTIA_SSR_ENABLED:'false',LARAVEL_PUBLIC_PATH:path.join(root,'public')};
const php=process.env.PHP_BINARY ?? 'C:/laragon/bin/php/php-8.4.16-Win32-vs17-x64/php.exe';
const server=process.env.NETWORK_BROWSER_EXTERNAL_SERVER==='1'?{on(){},kill(){}}:spawn(php,['-S','127.0.0.1:8025',path.join(root,'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],{cwd:path.join(root,'public'),windowsHide:true,stdio:'ignore',env:testEnv});
await new Promise((resolve,reject)=>{server.on('error',reject);setTimeout(resolve,600);});
const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless','--disable-gpu','--disable-background-networking','--no-first-run','--no-default-browser-check','--remote-debugging-port=0',`--user-data-dir=${path.join(scratch,'profile-'+Date.now())}`,'about:blank'],{windowsHide:true,stdio:['ignore','ignore','pipe']});
process.on('exit',()=>{chrome.kill();server.kill();});
let stderr='';
const endpoint=await new Promise((resolve,reject)=>{const timer=setTimeout(()=>reject(new Error('Browser gagal mulai: '+stderr.slice(-300))),45000);chrome.stderr.on('data',b=>{stderr+=b;const m=stderr.match(/DevTools listening on (ws:\/\/[^\s]+)/);if(m){clearTimeout(timer);resolve(m[1]);}});chrome.on('error',reject);});
const ws=new WebSocket(endpoint);await new Promise((resolve,reject)=>{const t=setTimeout(()=>reject(new Error('Koneksi DevTools melewati batas')),10000);ws.addEventListener('open',()=>{clearTimeout(t);resolve();},{once:true});ws.addEventListener('error',reject,{once:true});});
let n=0;const pending=new Map(),events=[],errors=[];
ws.addEventListener('close',()=>{for(const p of pending.values())p.reject(new Error('Koneksi browser tertutup'));pending.clear();});
chrome.on('close',code=>{if(code)errors.push('BROWSER_EXIT_'+code);});
ws.addEventListener('message',e=>{const d=JSON.parse(e.data);if(d.id){const p=pending.get(d.id);if(p){pending.delete(d.id);d.error?p.reject(new Error(d.error.message)):p.resolve(d.result);}}else {events.push(d);if(d.method==='Runtime.exceptionThrown')errors.push(d.params.exceptionDetails.text+': '+(d.params.exceptionDetails.exception?.description??''));if(d.method==='Log.entryAdded'&&d.params.entry.level==='error')errors.push(d.params.entry.text);}});
const send=(method,params={},sessionId)=>new Promise((resolve,reject)=>{const id=++n;const timer=setTimeout(()=>{pending.delete(id);reject(new Error('Batas waktu DevTools: '+method));},10000);pending.set(id,{resolve:value=>{clearTimeout(timer);resolve(value);},reject:error=>{clearTimeout(timer);reject(error);}});ws.send(JSON.stringify({id,method,params,sessionId}));});
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
const pendingOnly=process.argv.includes('--pending-only');
const proof=pendingOnly?JSON.parse(await readFile(path.join(root,'tasks/plans/TASK-NN-023/evidence/browser-acceptance.json'),'utf8')):{status:'FAIL',source:'SYNTHETIC_BROWSER_FIXTURE',checks:{},errors:[]};
if(pendingOnly){delete proof.failure;proof.status='FAIL';proof.reused_checks_from_unchanged_ui=true;}
const child=async args=>new Promise((resolve,reject)=>{const p=spawn(php,args,{cwd:root,windowsHide:true,stdio:'ignore',env:testEnv});const timer=setTimeout(()=>{p.kill();reject(new Error('Proses testing melewati batas'));},20000);p.on('error',reject);p.on('close',code=>{clearTimeout(timer);code===0?resolve():reject(new Error('Proses testing gagal'));});});
let session;
const c=(method,params={})=>send(method,params,session);
const evaluate=async expression=>{const r=await c('Runtime.evaluate',{expression,returnByValue:true});if(r.exceptionDetails)throw new Error('Pemeriksaan DOM gagal');return r.result.value;};
const check=(ok,message)=>{if(!ok)throw new Error(message);};
const wait=async(fn,label)=>{for(let i=0;i<75;i++){if(await fn())return;await sleep(150);}throw new Error('Menunggu: '+label);};
const nav=async url=>{await c('Page.navigate',{url:'http://127.0.0.1:8025'+url});await wait(()=>evaluate('document.readyState === "complete"'),'halaman');await sleep(350);};
const box=async selector=>evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e)return null;const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2,width:r.width,height:r.height};})()`);
const click=async selector=>{const b=await box(selector);check(b&&b.width&&b.height,'Elemen tidak terlihat '+selector);await c('Input.dispatchMouseEvent',{type:'mousePressed',x:b.x,y:b.y,button:'left',clickCount:1});await c('Input.dispatchMouseEvent',{type:'mouseReleased',x:b.x,y:b.y,button:'left',clickCount:1});};
const text=async(selector,value)=>{await click(selector);await c('Input.insertText',{text:value});};
const button=async label=>{const selector=await evaluate(`(()=>{const els=[...document.querySelectorAll('button')];const i=els.findIndex(e=>e.textContent.trim()===${JSON.stringify(label)});return i<0?null:'button:nth-of-type(1)';})()`);const b=await evaluate(`(()=>{const e=[...document.querySelectorAll('button')].find(e=>e.textContent.trim()===${JSON.stringify(label)});if(!e)return null;e.scrollIntoView({block:'center'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2};})()`);check(b,'Tombol tidak ditemukan: '+label);await c('Input.dispatchMouseEvent',{type:'mousePressed',...b,button:'left',clickCount:1});await c('Input.dispatchMouseEvent',{type:'mouseReleased',...b,button:'left',clickCount:1});};
const shot=async name=>{const r=await c('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});await writeFile(path.join(scratch,name),Buffer.from(r.data,'base64'));};
const login=async role=>{const target=await send('Target.createTarget',{url:'about:blank',browserContextId:(await send('Target.createBrowserContext')).browserContextId});session=(await send('Target.attachToTarget',{targetId:target.targetId,flatten:true})).sessionId;await c('Page.enable');await c('Runtime.enable');await c('Log.enable');await c('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});await nav('/login');await wait(()=>evaluate('document.querySelector("#email") && !document.querySelector("fieldset")?.disabled'),'form masuk');await text('#email',fixture.users[role].email);await text('#password',fixture.password);await click('button.primary-button');await wait(()=>evaluate('!location.pathname.startsWith("/login")'),'masuk');};
try {
    console.log('Browser: operasi pelanggan sintetis; tidak menghubungi router.');
    await child(['agent/scripts/lab/network-jobs-browser-fixture.php','refresh']);
    await login('network-admin');await nav('/tenant/select');await nav('/tenant/network-jobs?account='+fixture.account_id);
    await wait(()=>evaluate('document.body.innerText.includes("Layanan pelanggan")'),'halaman operasi');
    if(pendingOnly){
        await button('Hentikan layanan');await wait(()=>evaluate('!!document.querySelector("[role=dialog]")'),'popup');await text('#network-reason','Pemeriksaan status menunggu pada data sintetis');await click('[role=dialog] input[type=checkbox]');await click('[role=dialog] button[type=submit]');await wait(()=>evaluate('!document.querySelector("[role=dialog]")'),'permintaan tersimpan');
        proof.checks.pending_not_success=await evaluate('(()=>{const text=document.querySelector("tbody")?.innerText??"";return text.includes("Menunggu")&&!text.includes("Terverifikasi");})()');await shot('network-jobs-pending.png');
    }else{
    proof.checks.page_and_sidebar=await evaluate('document.body.innerText.includes("Operasi Pelanggan")&&!!document.querySelector("a[href*=network-jobs]")');
    proof.checks.target_selected=await evaluate('document.querySelector("#network-account").value!==""');
    await shot('network-jobs-desktop.png');
    await button('Hentikan layanan');await wait(()=>evaluate('!!document.querySelector("[role=dialog]")'),'popup penghentian');
    proof.checks.popup_and_focus=await evaluate('document.querySelector("[role=dialog]").dataset.presentation==="dialog"&&document.querySelector("[role=dialog]").contains(document.activeElement)');
    proof.checks.confirm_required=await evaluate('document.querySelector("[role=dialog] button[type=submit]").disabled');
    await shot('network-suspend-popup-desktop.png');
    await c('Emulation.setDeviceMetricsOverride',{width:320,height:960,deviceScaleFactor:1,mobile:true});await sleep(350);
    proof.checks.mobile_dialog=await evaluate('(()=>{const r=document.querySelector("[role=dialog]").getBoundingClientRect();return document.documentElement.scrollWidth<=320&&r.left>=0&&r.right<=320;})()');
    await shot('network-suspend-popup-mobile.png');
    await c('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});await sleep(250);
    await text('#network-reason','Permintaan UI sintetis tanpa perangkat nyata');await click('[role=dialog] input[type=checkbox]');proof.checks.confirmed_input=await evaluate('document.querySelector("#network-reason").value.length>=5&&document.querySelector("[role=dialog] input[type=checkbox]").checked');await click('[role=dialog] button[type=submit]');
    await wait(()=>evaluate('!document.querySelector("[role=dialog]")'),'permintaan tersimpan');
    proof.checks.pending_not_success=await evaluate('(document.querySelector("tbody")?.innerText??"").includes("Menunggu")&&!(document.querySelector("tbody")?.innerText??"").includes("Terverifikasi")');
    await c('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
    await button('Rincian hasil');await wait(()=>evaluate('!!document.querySelector("[role=dialog]")'),'rincian');
    proof.checks.history_and_unknown=await evaluate('document.querySelector("[role=dialog]").innerText.includes("Riwayat tahap")&&document.querySelector("[role=dialog]").innerText.includes("Belum diketahui")');
    await shot('network-history-pending.png');await button('Tutup');
    await button('Batalkan tugas');await wait(()=>evaluate('!!document.querySelector("[role=dialog]")'),'pembatalan');await button('Ya, batalkan');
    await wait(()=>evaluate('!document.querySelector("[role=dialog]")'),'batal tersimpan');proof.checks.cancelled=await evaluate('document.body.innerText.includes("Dibatalkan")');
    await login('owner');await nav('/tenant/select');await nav('/tenant/network-jobs?account='+fixture.account_id);
    proof.checks.owner_read_only=await evaluate('document.body.innerText.includes("Riwayat operasi")&&![...document.querySelectorAll("button")].some(b=>["Hentikan layanan","Pulihkan layanan","Periksa hasil","Batalkan tugas","Siapkan akses tulis"].includes(b.textContent.trim()))');
    await shot('network-owner-readonly.png');
    for(const role of ['admin','cashier']){await login(role);await nav('/tenant/select');proof.checks[role+'_hidden']=await evaluate('![...document.querySelectorAll("a[href]")].some(a=>new URL(a.href).pathname.startsWith("/tenant/network-jobs"))');}
    }
    proof.errors=errors;check(!errors.length,'Ada kesalahan konsol');check(Object.values(proof.checks).every(v=>v===true),'Pemeriksaan UI gagal');proof.status='PASS';
}catch(e){proof.failure=String(e.message).slice(0,180);await shot('failure.png').catch(()=>{});process.exitCode=1;}
finally{await mkdir(path.join(root,'tasks/plans/TASK-NN-023/evidence'),{recursive:true});await writeFile(path.join(root,'tasks/plans/TASK-NN-023/evidence/browser-acceptance.json'),JSON.stringify(proof,null,2));console.log(JSON.stringify(proof));ws.close();chrome.kill();server.kill();}
