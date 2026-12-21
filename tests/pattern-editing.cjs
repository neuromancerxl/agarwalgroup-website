/* Actual clicks on the unsynced metadata-pattern case reported from Penn. Localhost only. */
const fs=require('node:fs'),path=require('node:path'),{execFileSync}=require('node:child_process');
const root=process.env.AGARWAL_BROWSER_FIXTURES,php=process.env.AGARWAL_TEST_PHP;
if(!root||!php||!process.env.AGARWAL_TEST_WP)throw new Error('Set the guarded local WordPress, PHP and fixture paths.');
const fixture=JSON.parse(fs.readFileSync(path.join(root,'native-pattern-pages.json'))),cookies=JSON.parse(fs.readFileSync(path.join(root,'cookies.json')));
const origin=new URL(fixture.pages.research.url).origin;
if(new URL(origin).hostname!=='127.0.0.1')throw new Error('Localhost fixtures only.');
const delay=ms=>new Promise(r=>setTimeout(r,ms));let checks=0;
function check(ok,label){if(!ok)throw new Error(label);checks++;console.log('PASS: '+label);}
function state(action,id=''){return JSON.parse(execFileSync(php,[path.join(__dirname,'http-state.php'),action,String(id)],{encoding:'utf8',env:process.env}));}
(async()=>{
 const target=await(await fetch('http://127.0.0.1:9225/json/new?about:blank',{method:'PUT'})).json();
 const ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));
 let id=0;const pending=new Map(),errors=[];
 ws.addEventListener('message',event=>{const r=JSON.parse(event.data);if(r.id){const p=pending.get(r.id);if(p){clearTimeout(p.timer);pending.delete(r.id);r.error?p.reject(r.error):p.resolve(r.result);}}if(r.method==='Runtime.exceptionThrown')errors.push(r.params.exceptionDetails.text);});
 function call(method,params={}){return new Promise((resolve,reject)=>{const key=++id,timer=setTimeout(()=>{pending.delete(key);reject(new Error('CDP timeout: '+method));},45000);pending.set(key,{resolve,reject,timer});ws.send(JSON.stringify({id:key,method,params}));});}
 async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(JSON.stringify(r.exceptionDetails));return r.result.value;}
 async function wait(expression,label,timeout=45000){const end=Date.now()+timeout;while(Date.now()<end){if(await evaluate(expression))return;await delay(100);}throw new Error('Timed out: '+label);}
 const doc=`(document.querySelector('iframe[name="editor-canvas"]')?.contentDocument||document)`;
 const all=`(()=>{const out=[];function walk(items){for(const b of items){out.push(b);walk(b.innerBlocks||[]);}}walk(wp.data.select('core/block-editor').getBlocks());return out;})()`;
 async function edit(slug){await call('Page.navigate',{url:origin+'/wp-admin/post.php?post='+fixture.pages[slug].id+'&action=edit'});await wait(`!!window.wp?.data?.select('core/block-editor')?.getBlocks()?.length`,'editor loaded');await evaluate(`wp.data.dispatch('core/preferences').set('core/edit-post','welcomeGuide',false);document.querySelector('.components-guide__close-button')?.click()`);await wait(`(${all}).some(b=>b.name==='agarwal/${slug==='people'?'person':'paper-list'}')`,'native pattern children');await delay(250);}
 async function block(name){return evaluate(`(${all}).find(b=>b.name===${JSON.stringify(name)})`);}
 async function click(b,selector){const element=`${doc}.querySelector('[data-block="${b.clientId}"] ${selector}')`;await wait(`!!${element}`,'preview ready');await evaluate(`${element}.scrollIntoView({block:'center',behavior:'instant'})`);await delay(150);const point=await evaluate(`(()=>{const r=${element}.getBoundingClientRect(),f=document.querySelector('iframe[name="editor-canvas"]')?.getBoundingClientRect();return{x:r.left+r.width/2+(f?.left||0),y:r.top+Math.min(12,r.height/2)+(f?.top||0)};})()`);await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point});await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point});}
 async function choose(b,label,record){
  const input=`(()=>{const d=${doc},c=d.querySelector('[data-block="${b.clientId}"] .agarwal-block-controls'),l=[...c.querySelectorAll('label')].find(x=>x.textContent.trim()===${JSON.stringify(label)});return l?d.getElementById(l.htmlFor):null;})()`;
  await wait(`!!${input}`,'record selector');await evaluate(`${input}.focus();${input}.select()`);await call('Input.insertText',{text:record.label});
  const option=`[...${doc}.querySelectorAll('[role="option"]')].find(o=>o.textContent.trim()===${JSON.stringify(record.label)})`;
  await wait(`!!(${option})`,'published record option');await evaluate(`(${option}).click()`);
 }
 async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});fs.writeFileSync(path.join(root,name+'.png'),Buffer.from(s.data,'base64'));}
 const snapshot=state('records').hash;
 try{
  await call('Page.enable');await call('Page.bringToFront');await call('Runtime.enable');await call('Network.enable');await call('Network.setCookies',{cookies});await call('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});
  for(const slug of ['research','people']){
   await edit(slug);let b=await block(slug==='research'?'agarwal/paper-list':'agarwal/person');
   check(await evaluate(`wp.data.select('core/block-editor').getBlocks()[0].attributes.metadata.patternName===${JSON.stringify('agarwal/'+slug)}`),slug+' reproduces the actual patternName metadata without a core/block reference.');
   const mode=await evaluate(`wp.data.select('core/block-editor').getBlockEditingMode(${JSON.stringify(b.clientId)})`);
   if(process.env.AGARWAL_PATTERN_BEFORE_FIX){
    check(mode==='disabled',slug+' card is disabled by native unsynced-pattern mode before the correction.');
    await click(b,slug==='research'?'.paper-link':'.member-heading h3');await shot('native-'+slug+'-before');continue;
   }
   check(await evaluate(`wp.data.select('core/block-editor').getSettings().disableContentOnlyForUnsyncedPatterns===true`),slug+' receives the Page-editor opt-out through WordPress settings.');
   check(mode==='default',slug+' card is individually editable while retaining its pattern metadata.');
   const choices=await evaluate(`wp.apiFetch({path:'/agarwal/v1/choices'})`),expected=[];
   const targets=slug==='research'?[['agarwal/paper-list','.paper-link'],['agarwal/media','.research-figure']]:[['agarwal/person','.member-heading h3']];
   for(const [name,selector]of targets){
    b=await block(name);await click(b,selector);await wait(`wp.data.select('core/block-editor').getSelectedBlockClientId()===${JSON.stringify(b.clientId)}&&!!${doc}.querySelector('[data-block="${b.clientId}"] .agarwal-block-controls')`,'individual controls from actual mouse click');check(true,slug+' click exposes '+name+' controls instead of selecting the whole pattern.');
    const paper=name==='agarwal/paper-list',media=name==='agarwal/media',field=paper?'paperIds':media?'mediaId':'personId',label=paper?'Publication 1':media?'Media Card':'Person';
    const record=choices[paper?'publication':media?'media_card':'person'].find(r=>Number(r.value)!==Number(paper?b.attributes.paperIds[0]:b.attributes[field])&&(!paper||!b.attributes.paperIds.includes(Number(r.value))));
    if(!record)throw new Error('A replacement fixture record is required.');await choose(b,label,record);
    await wait(`(()=>{const a=wp.data.select('core/block-editor').getBlock(${JSON.stringify(b.clientId)}).attributes;return Number(${paper?'a.paperIds[0]':'a.'+field})===${Number(record.value)};})()`,'new record selected');
    expected.push({name,field,value:Number(record.value)});check(true,slug+' native picker replaces the '+name+' record.');
    await delay(900);await wait(`!${doc}.querySelector('[data-block="${b.clientId}"] .components-spinner')`,'updated record preview');await shot('native-'+slug+'-'+name.split('/')[1]+'-after');
   }
   await evaluate(`wp.data.dispatch('core/editor').savePost()`);await wait(`!wp.data.select('core/editor').isSavingPost()&&!wp.data.select('core/editor').isEditedPostDirty()`,'normal page Save');await edit(slug);b=await block(slug==='research'?'agarwal/paper-list':'agarwal/person');
   check(await evaluate(`wp.data.select('core/block-editor').getBlockEditingMode(${JSON.stringify(b.clientId)})==='default'&&wp.data.select('core/block-editor').getBlocks()[0].attributes.metadata.patternName===${JSON.stringify('agarwal/'+slug)}`),slug+' remains editable after Save/reload with its original patternName retained.');
   for(const item of expected){const saved=await block(item.name);check(Number(item.field==='paperIds'?saved.attributes.paperIds[0]:saved.attributes[item.field])===item.value,slug+' chosen '+item.name+' record survives normal Save/reload.');}
   if(slug==='research'){
    const rootId=await evaluate(`wp.data.select('core/block-editor').getBlocks()[0].clientId`);
    await evaluate(`wp.data.dispatch('core/block-editor').updateBlockAttributes(${JSON.stringify(rootId)},{templateLock:'contentOnly'})`);
    await wait(`wp.data.select('core/block-editor').getBlockEditingMode(${JSON.stringify(b.clientId)})==='disabled'`,'explicit lock still applies');check(true,'Explicit templateLock remains enforced; only automatic unsynced-pattern restriction is disabled.');
   }
  }
  check(state('records').hash===snapshot,'Pods and attachment records remain unchanged.');check(errors.length===0,'No uncaught browser exceptions.');console.log('Completed '+checks+' native-pattern editor checks.');
 }finally{ws.close();await fetch('http://127.0.0.1:9225/json/close/'+target.id);}
})().catch(e=>{console.error(e);process.exit(1);});
