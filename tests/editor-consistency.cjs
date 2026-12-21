/* Real editor: three matching paper lists, square portraits, and adding an eighth PhD. */
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto'),{execFileSync}=require('node:child_process');
const root=process.env.AGARWAL_BROWSER_FIXTURES,php=process.env.AGARWAL_TEST_PHP;
if(!root||!php||!process.env.AGARWAL_TEST_WP)throw new Error('Set guarded local WordPress, PHP, and fixture paths.');
const fixture=JSON.parse(fs.readFileSync(path.join(root,'consistency-pages.json'))),cookies=JSON.parse(fs.readFileSync(path.join(root,'cookies.json')));
const origin=new URL(fixture.pages.research.url).origin;if(new URL(origin).hostname!=='127.0.0.1')throw new Error('Localhost only.');
const delay=ms=>new Promise(r=>setTimeout(r,ms));let checks=0;function check(ok,label){if(!ok)throw new Error(label);checks++;console.log('PASS: '+label);}
function snapshot(){return JSON.parse(execFileSync(php,[path.join(__dirname,'http-state.php'),'records'],{encoding:'utf8',env:process.env})).hash;}
(async()=>{
 const target=await(await fetch('http://127.0.0.1:9225/json/new?about:blank',{method:'PUT'})).json(),ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));
 let id=0;const pending=new Map(),errors=[];
 ws.addEventListener('message',e=>{const r=JSON.parse(e.data);if(r.id){const p=pending.get(r.id);if(p){clearTimeout(p.timer);pending.delete(r.id);r.error?p.reject(r.error):p.resolve(r.result);}}if(r.method==='Runtime.exceptionThrown')errors.push(r.params.exceptionDetails.text);});
 function call(method,params={}){return new Promise((resolve,reject)=>{const key=++id,timer=setTimeout(()=>{pending.delete(key);reject(new Error('CDP timeout: '+method));},45000);pending.set(key,{resolve,reject,timer});ws.send(JSON.stringify({id:key,method,params}));});}
 async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(JSON.stringify(r.exceptionDetails));return r.result.value;}
 async function wait(expression,label){const end=Date.now()+60000;while(Date.now()<end){if(await evaluate(expression))return;await delay(100);}throw new Error('Timed out: '+label);}
 const doc=`(document.querySelector('iframe[name="editor-canvas"]')?.contentDocument||document)`;
 const all=`(()=>{const out=[];function walk(items){for(const b of items){out.push(b);walk(b.innerBlocks||[]);}}walk(wp.data.select('core/block-editor').getBlocks());return out;})()`;
 async function edit(slug){await call('Page.navigate',{url:origin+'/wp-admin/post.php?post='+fixture.pages[slug].id+'&action=edit'});await wait(`!!window.wp?.data?.select('core/block-editor')?.getBlocks()?.length`,'editor ready');await evaluate(`wp.data.dispatch('core/preferences').set('core/edit-post','welcomeGuide',false);document.querySelector('.components-guide__close-button')?.click()`);await wait(`(${all}).some(b=>b.name==='agarwal/${slug==='research'?'paper-list':'phd-grid'}')`,'prepared blocks');}
 async function blocks(name){return evaluate(`(${all}).filter(b=>b.name===${JSON.stringify(name)})`);}
 async function mouseClick(expression){await wait(`!!(${expression})`,'click target');await evaluate(`(${expression}).scrollIntoView({block:'center',behavior:'instant'})`);await delay(180);const point=await evaluate(`(()=>{const e=(${expression}),r=e.getBoundingClientRect(),f=e.ownerDocument!==document?document.querySelector('iframe[name="editor-canvas"]')?.getBoundingClientRect():null;return{x:r.left+r.width/2+(f?.left||0),y:r.top+Math.min(12,r.height/2)+(f?.top||0)};})()`);await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...point});await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...point});}
 async function select(b,selector){await mouseClick(`${doc}.querySelector('[data-block="${b.clientId}"] ${selector}')`);await wait(`wp.data.select('core/block-editor').getSelectedBlockClientId()===${JSON.stringify(b.clientId)}&&!!${doc}.querySelector('[data-block="${b.clientId}"] .agarwal-block-controls')`,'inline controls');}
 async function choose(b,label,record){const input=`(()=>{const d=${doc},c=d.querySelector('[data-block="${b.clientId}"] .agarwal-block-controls'),l=[...c.querySelectorAll('label')].find(x=>x.textContent.trim()===${JSON.stringify(label)});return l?d.getElementById(l.htmlFor):null;})()`;await wait(`!!${input}`,'record picker');await evaluate(`${input}.focus();${input}.select()`);await call('Input.insertText',{text:record.label});const option=`[...${doc}.querySelectorAll('[role="option"]')].find(x=>x.textContent.trim()===${JSON.stringify(record.label)})`;await wait(`!!(${option})`,'record option');await evaluate(`(${option}).click()`);}
 async function save(){await evaluate(`wp.data.dispatch('core/editor').savePost()`);await wait(`!wp.data.select('core/editor').isSavingPost()&&!wp.data.select('core/editor').isEditedPostDirty()`,'normal Save');}
 async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});fs.writeFileSync(path.join(root,name+'.png'),Buffer.from(s.data,'base64'));}
 const before=snapshot();
 try{
  await call('Page.enable');await call('Page.bringToFront');await call('Runtime.enable');await call('Network.enable');await call('Network.setCookies',{cookies});await call('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});
  await edit('research');let lists=await blocks('agarwal/paper-list');
  check(lists.length===3&&(await blocks('agarwal/paper')).length===0,'QM, Nanophotonics, and PCM use the same list editor.');
  const choices=await evaluate(`wp.apiFetch({path:'/agarwal/v1/choices'})`);
  const expected=[];
  for(let index=0;index<3;index++){
   const b=lists[index];await select(b,'.paper-link');
   check(await evaluate(`!![...${doc}.querySelectorAll('[data-block="${b.clientId}"] .agarwal-block-controls label')].find(x=>x.textContent==='Add Publication')`),'Section '+(index+1)+' has the same Add Publication control.');
   if(index){const replacement=choices.publication.find(r=>!b.attributes.paperIds.map(String).includes(String(r.value)));await choose(b,'Publication 2',replacement);expected[index]=Number(replacement.value);}
  }
  check((await blocks('agarwal/paper-list'))[1].attributes.paperIds[2]===fixture.missing[1],'Replacing one unavailable Nano selection preserves the other unresolved slot.');
  await save();await edit('research');lists=await blocks('agarwal/paper-list');
  check(lists[1].attributes.paperIds[1]===expected[1]&&lists[2].attributes.paperIds[1]===expected[2]&&lists[1].attributes.paperIds[2]===fixture.missing[1],'Resolved and unresolved selections both survive Save/reload.');
  const nano=lists[1];await select(nano,'.paper-link');
  const extra=choices.publication.find(r=>!nano.attributes.paperIds.map(String).includes(String(r.value)));await choose(nano,'Add Publication',extra);
  await evaluate(`(()=>{const rows=${doc}.querySelectorAll('[data-block="${nano.clientId}"] .agarwal-block-controls .agarwal-record-control');[...rows[2].querySelectorAll('button')].find(b=>b.textContent.trim()==='Remove').click();})()`);
  check((await blocks('agarwal/paper-list'))[1].attributes.paperIds.length===3&&!(await blocks('agarwal/paper-list'))[1].attributes.paperIds.includes(fixture.missing[1]),'The common Nano controls add a paper and remove an unavailable placement.');
  await save();await shot('consistent-research-list-controls');
  await edit('people');let people=await blocks('agarwal/person');
  check(people.length===7&&(await blocks('agarwal/phd-grid')).length===1,'All seven existing PhD cards remain in the editable grid.');
  await wait(`!!${doc}.querySelector('.member-photo-frame img')?.naturalWidth`,'portrait preview');
  check(await evaluate(`(()=>{const e=${doc}.querySelector('.member-photo-frame img'),r=e.getBoundingClientRect(),f=e.closest('.member-photo-frame').getBoundingClientRect();return Math.abs(r.width-r.height)<1&&Math.abs(f.width-f.height)<1&&getComputedStyle(e).objectFit==='cover';})()`),'The portrait upload is cropped into a square in the editor.');
  const add=`[...${doc}.querySelectorAll('.agarwal-editor-phd-grid button')].find(b=>b.textContent.trim()==='Add PhD card')`;
  await mouseClick(add);await wait(`(${all}).filter(b=>b.name==='agarwal/person').length===8`,'eighth PhD card');
  people=await blocks('agarwal/person');const added=people[7];
  await wait(`!!${doc}.querySelector('[data-block="${added.clientId}"] .agarwal-block-controls')`,'new card controls');
  await choose(added,'Person',choices.person.find(p=>Number(p.value)===fixture.futureId));
  await evaluate(`[...${doc}.querySelectorAll('[data-block="${added.clientId}"] .agarwal-block-controls button')].find(b=>b.textContent.trim()==='Choose photo').click()`);
  await wait(`!!document.querySelector('.media-modal')`,'Media Library');await evaluate(`document.querySelector('.media-modal #menu-item-browse')?.click()`);
  await wait(`!!document.querySelector('.media-modal [data-id="${fixture.portraitId}"]')`,'portrait upload');await evaluate(`document.querySelector('.media-modal [data-id="${fixture.portraitId}"]').click()`);
  await wait(`document.querySelector('.media-modal .media-button-select')?.disabled===false`,'photo ready');await evaluate(`document.querySelector('.media-modal .media-button-select').click()`);
  await wait(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(added.clientId)}).attributes.photoId===${fixture.portraitId}`,'photo selected');
  check(true,'Add PhD card creates an eighth card with a chosen future student and Media Library photo.');
  await wait(`!!${doc}.querySelector('[data-block="${added.clientId}"] .member-photo-frame img')?.naturalWidth`,'new square photo preview');
  await shot('phd-eighth-card-controls');await save();await edit('people');people=await blocks('agarwal/person');
  check(people.length===8&&Number(people[7].attributes.personId)===fixture.futureId&&people[7].attributes.photoId===fixture.portraitId,'The eighth student and selected photo survive Save/reload.');
  check(await evaluate(`(${all}).every(b=>b.isValid!==false)`),'The saved PhD container and cards contain no invalid blocks.');
  await call('Emulation.setDeviceMetricsOverride',{width:390,height:1000,deviceScaleFactor:1,mobile:true});
  await wait(`!!${doc}.querySelector('.member-photo-frame img')`,'mobile portrait');
  check(await evaluate(`[...${doc}.querySelectorAll('.member-photo-frame')].every(e=>{const r=e.getBoundingClientRect();return Math.abs(r.width-r.height)<1;})`),'Editor photo frames remain square at phone width.');
  await call('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});
  await call('Page.navigate',{url:fixture.pages.people.url});await wait(`document.readyState==='complete'&&document.querySelectorAll('.member-card').length===8`,'public eight PhD cards');
  check(await evaluate(`[...document.querySelectorAll('.member-photo-frame')].every(e=>{const r=e.getBoundingClientRect();return Math.abs(r.width-r.height)<1;})`),'Public uploaded photo frames are square too.');
  check(await evaluate(`[...document.querySelectorAll('.member-card h3')].some(e=>e.textContent==='Future PhD fixture')`),'The newly added PhD renders publicly.');
  await evaluate(`[...document.querySelectorAll('.member-card')].at(-1).scrollIntoView({block:'center',behavior:'instant'})`);await shot('phd-eighth-card-public');
  await call('Emulation.setDeviceMetricsOverride',{width:390,height:1000,deviceScaleFactor:1,mobile:true});
  check(await evaluate(`[...document.querySelectorAll('.member-photo-frame')].every(e=>{const r=e.getBoundingClientRect();return Math.abs(r.width-r.height)<1;})`),'Public phone photo frames remain square.');
  check(crypto.createHash('sha256').update(fs.readFileSync(fixture.portraitFile)).digest('hex')===fixture.portraitHash,'The original portrait upload is unchanged.');
  check(snapshot()===before,'Page editing preserves every Pods record and attachment record.');check(errors.length===0,'No uncaught browser exceptions.');console.log('Completed '+checks+' editor-consistency browser checks.');
 }catch(error){await shot('editor-consistency-failure').catch(()=>{});throw error;}finally{ws.close();await fetch('http://127.0.0.1:9225/json/close/'+target.id);}
})().catch(e=>{console.error(e);process.exit(1);});
