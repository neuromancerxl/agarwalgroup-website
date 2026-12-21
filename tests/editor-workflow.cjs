/* Exercise ordinary Edit Page: choose, add, remove, reorder, save, reload, preview. */
const fs=require('node:fs'),path=require('node:path');
const {execFileSync}=require('node:child_process');
const root=process.env.AGARWAL_BROWSER_FIXTURES;
if(!root)throw new Error('Set AGARWAL_BROWSER_FIXTURES.');
const fixture=JSON.parse(fs.readFileSync(path.join(root,'workflow-pages.json')));
const cookies=JSON.parse(fs.readFileSync(path.join(root,'cookies.json')));
const origin=new URL(fixture.pages.home.url).origin;
if(new URL(origin).hostname!=='127.0.0.1')throw new Error('Disposable localhost only.');
const delay=ms=>new Promise(resolve=>setTimeout(resolve,ms));
let checks=0;
function check(ok,label){if(!ok)throw new Error(label);checks++;console.log('PASS: '+label);}
(async()=>{
 const target=await(await fetch('http://127.0.0.1:9225/json/new?about:blank',{method:'PUT'})).json();
 const ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise(resolve=>ws.addEventListener('open',resolve,{once:true}));
 let id=0;const pending=new Map(),errors=[];
 ws.addEventListener('message',event=>{const r=JSON.parse(event.data);if(r.id){const p=pending.get(r.id);if(p){clearTimeout(p.timer);pending.delete(r.id);r.error?p.reject(r.error):p.resolve(r.result);}}if(r.method==='Runtime.exceptionThrown')errors.push(r.params.exceptionDetails.exception?.description||r.params.exceptionDetails.text);});
 ws.addEventListener('close',()=>{for(const p of pending.values()){clearTimeout(p.timer);p.reject(new Error('Isolated test tab closed unexpectedly.'));}pending.clear();});
 function call(method,params={}){return new Promise((resolve,reject)=>{if(ws.readyState!==WebSocket.OPEN)return reject(new Error('Test browser connection closed.'));const key=++id,timer=setTimeout(()=>{pending.delete(key);reject(new Error('Browser command timed out: '+method));},60000);pending.set(key,{resolve,reject,timer});ws.send(JSON.stringify({id:key,method,params}));});}
 async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(JSON.stringify(r.exceptionDetails));return r.result.value;}
 async function waitFor(expression,label,timeout=60000){const until=Date.now()+timeout;while(Date.now()<until){if(await evaluate(expression))return;await delay(150);}throw new Error('Timed out: '+label);}
 async function shot(name){const r=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync(path.join(root,name+'.png'),Buffer.from(r.data,'base64'));}
 async function go(url){await call('Page.navigate',{url});await delay(250);await waitFor(`document.readyState==='complete'`,'load '+url);}
 const allBlocks=`(()=>{const out=[];function walk(items){for(const b of items){out.push(b);walk(b.innerBlocks||[]);}}walk(wp.data.select('core/block-editor').getBlocks());return out;})()`;
 const doc=`(document.querySelector('iframe[name="editor-canvas"]')?.contentDocument||document)`;
 async function edit(slug){await go(origin+'/wp-admin/post.php?post='+fixture.pages[slug].id+'&action=edit');await waitFor(`!!window.wp?.data?.select('core/block-editor')?.getBlocks()?.length`,'editor ready');await evaluate(`wp.data.dispatch('core/preferences').set('core/edit-post','welcomeGuide',false);document.querySelector('.components-guide__close-button')?.click();`);await waitFor(`(${allBlocks}).some(b=>b.name==='agarwal/${slug==='people'?'person':slug==='home'?'slideshow':'media'}')`,'existing layout prepared in '+slug);await delay(300);}
 async function block(name,index=0){return evaluate(`(${allBlocks}).filter(b=>b.name===${JSON.stringify(name)})[${index}]`);}
 async function selectBlock(clientId){await evaluate(`wp.data.dispatch('core/block-editor').selectBlock(${JSON.stringify(clientId)})`);await waitFor(`!!${doc}.querySelector('[data-block="${clientId}"] .agarwal-block-controls')`,'inline controls');}
 async function clickPreview(clientId,selector){
  const target=`${doc}.querySelector('[data-block="${clientId}"] ${selector}')`;
  await waitFor(`!!${target}`,'card preview is visible');
  await evaluate(`${target}.scrollIntoView({block:'center',behavior:'instant'})`);await delay(200);
  const point=await evaluate(`(()=>{const r=${target}.getBoundingClientRect(),f=document.querySelector('iframe[name="editor-canvas"]')?.getBoundingClientRect();return{x:r.left+r.width/2+(f?.left||0),y:r.top+Math.min(r.height/2,12)+(f?.top||0)};})()`);
  await call('Input.dispatchMouseEvent',{type:'mouseMoved',...point});
  await call('Input.dispatchMouseEvent',{type:'mousePressed',...point,button:'left',clickCount:1});
  await call('Input.dispatchMouseEvent',{type:'mouseReleased',...point,button:'left',clickCount:1});
  await waitFor(`wp.data.select('core/block-editor').getSelectedBlockClientId()===${JSON.stringify(clientId)}`,'click selects the individual card, not its entire layout');
  await waitFor(`!!${doc}.querySelector('[data-block="${clientId}"] .agarwal-block-controls')`,'controls appear after an actual mouse click');
 }
 async function choose(clientId,label,record){
  console.log('Selecting '+label+': '+record.label);
  await selectBlock(clientId);
  const input=`(()=>{const d=${doc},c=d.querySelector('[data-block="${clientId}"] .agarwal-block-controls'),l=[...c.querySelectorAll('label')].find(x=>x.textContent.trim()===${JSON.stringify(label)});return l?d.getElementById(l.htmlFor):null;})()`;
  await waitFor(`!!${input}`,'record picker '+label);
  await evaluate(`(()=>{const i=${input};i.focus();i.select();})()`);
  await call('Input.insertText',{text:record.label});
  await waitFor(`[...${doc}.querySelectorAll('[role="option"]')].some(o=>o.textContent.trim()===${JSON.stringify(record.label)})`,'record option '+record.label);
  await evaluate(`[...${doc}.querySelectorAll('[role="option"]')].find(o=>o.textContent.trim()===${JSON.stringify(record.label)}).click()`);
 }
 async function button(clientId,text){await selectBlock(clientId);await evaluate(`(()=>{const c=${doc}.querySelector('[data-block="${clientId}"] .agarwal-block-controls'),b=[...c.querySelectorAll('button')].find(b=>b.textContent.trim()===${JSON.stringify(text)});if(!b)throw new Error('Missing button '+${JSON.stringify(text)});b.click();})()`);}
 async function save(){await evaluate(`wp.data.dispatch('core/editor').savePost()`);await waitFor(`!wp.data.select('core/editor').isSavingPost()&&!wp.data.select('core/editor').isEditedPostDirty()`,'normal Update completes');}
 try{
  await call('Page.enable');await call('Page.bringToFront');await call('Runtime.enable');await call('Network.enable');await call('Network.setCookies',{cookies});
  await call('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});
  if(process.env.AGARWAL_EDITOR_SELECTION_REVIEW){
   for(const width of [1440,900]){
    await call('Emulation.setDeviceMetricsOverride',{width,height:1100,deviceScaleFactor:1,mobile:false});
    for(const slug of ['research','people']){
     await edit(slug);const b=await block(slug==='research'?'agarwal/media':'agarwal/person');
     await clickPreview(b.clientId,slug==='research'?'.research-figure':'.member-heading h3');
     await waitFor(`!${doc}.querySelector('.components-spinner')`,'fully loaded editor previews',90000);
     await evaluate(`${doc}.querySelector('[data-block="${b.clientId}"] .agarwal-block-controls').scrollIntoView({block:'center',behavior:'instant'});${doc}.activeElement?.blur()`);
     await shot('synced-'+slug+'-controls-'+width);
     if(slug==='research'){
      const papers=await block('agarwal/paper-list');await clickPreview(papers.clientId,'.paper-link');
      await evaluate(`${doc}.querySelector('[data-block="${papers.clientId}"] .agarwal-block-controls').scrollIntoView({block:'center',behavior:'instant'});${doc}.activeElement?.blur()`);
      await shot('synced-research-papers-'+width);
     }
    }
   }
   console.log('Synced-pattern selection screenshots complete.');return;
  }
  if(process.env.AGARWAL_EDITOR_VISUAL_ONLY){
   for(const width of [1440,900,640]){
    await call('Emulation.setDeviceMetricsOverride',{width,height:1100,deviceScaleFactor:1,mobile:false});
    for(const slug of ['home','people']){
     await edit(slug);const b=await block(slug==='home'?'agarwal/media':'agarwal/person');await selectBlock(b.clientId);
     if(slug==='home')await waitFor(`(()=>{const r=${doc}.querySelector('[data-block="${b.clientId}"]');return !!r?.querySelector('figcaption')&&!!r.querySelector('img')?.naturalWidth;})()`,'loaded editor image and caption');
     else await waitFor(`!!${doc}.querySelector('[data-block="${b.clientId}"] .member-bio-details')`,'loaded editor biography');
     await waitFor(`!${doc}.querySelector('.components-spinner')`,'all block previews finish loading',90000);
     await delay(250);await evaluate(`${doc}.activeElement?.blur()`);
     console.log(JSON.stringify(await evaluate(`(()=>{let e=${doc}.querySelector('[data-block="${b.clientId}"] .agarwal-block-controls');const a=[];while(e&&a.length<5){const s=e.ownerDocument.defaultView.getComputedStyle(e);a.push({tag:e.tagName,cls:e.className,display:s.display,columns:s.gridTemplateColumns,children:[...e.children].map(c=>({tag:c.tagName,cls:c.className,display:c.ownerDocument.defaultView.getComputedStyle(c).display}))});e=e.parentElement;}return a;})()`)));
     await shot('editor-'+slug+'-'+width);
    }
   }
   await call('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});
   await go(fixture.pages.home.url);
   await evaluate(`document.querySelector('.slide-controls button:nth-child(3)').click();document.querySelector('.slide-controls button:nth-child(3)').click()`);
   await delay(500);
   check(await evaluate(`getComputedStyle(document.querySelector('.hero-phase')).boxShadow.includes('rgb(153, 0, 0)')&&getComputedStyle(document.querySelector('.hero-quantum')).boxShadow==='none'`),'The visible red underline settles on Phase rather than the previous topic.');
   await shot('editor-workflow-home-public');
   console.log('Editor visual captures complete.');return;
  }
  await edit('home');
  check(await evaluate(`wp.data.select('core/editor').isEditedPostDirty()`),'Opening the old Home layout prepares an unsaved change in the normal editor.');
  check(await evaluate(`(${allBlocks}).filter(b=>b.name==='core/gallery').length===0&&(${allBlocks}).filter(b=>b.name==='agarwal/media').length===3`),'The bare old Gallery becomes three editable Media Cards in place.');
  const raw=await evaluate(`wp.apiFetch({path:'/wp/v2/pages/${fixture.pages.home.id}?context=edit'}).then(p=>p.content.raw)`);
  check(raw.includes('wp:gallery'),'Preparation has not changed the published Home content.');
  await evaluate(`document.querySelector('button[aria-label^="Undo"]').click()`);
  await waitFor(`(${allBlocks}).some(b=>b.name==='core/gallery')`,'normal Undo restores the saved Gallery');
  check(true,'Normal WordPress Undo reverses the prepared layout.');
  await evaluate(`document.querySelector('button[aria-label^="Redo"]').click()`);
  await waitFor(`(${allBlocks}).some(b=>b.name==='agarwal/slideshow')`,'normal Redo restores editable cards');
  const homeMedia=['quantum.webp','structured-light.webp','phase.webp'].map(file=>fixture.choices.media_card.find(c=>c.label==='Identifier home'+file));
  for(let i=0;i<3;i++){
   const b=await block('agarwal/media',i);await choose(b.clientId,'Media Card',homeMedia[i]);
   await waitFor(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(b.clientId)}).attributes.mediaId===${JSON.stringify(homeMedia[i].value)}`,'media choice persisted in editor');
  }
  let first=await block('agarwal/media',0);await button(first.clientId,'Remove image');
  check(await evaluate(`!wp.data.select('core/block-editor').getBlock(${JSON.stringify(first.clientId)}).attributes.mediaId&&!wp.data.select('core/block-editor').getBlock(${JSON.stringify(first.clientId)}).attributes.legacyContent`),'Remove image clears the page placement and old fallback, without deleting uploads.');
  await choose(first.clientId,'Media Card',homeMedia[0]);
  const paperList=await block('agarwal/paper-list');
  check(!!paperList,'Home papers are an editable selection list.');
  let paperIds=paperList.attributes.paperIds;
  for(const record of fixture.choices.publication.filter(r=>!paperIds.includes(Number(r.value))).slice(0,4)){
   await choose(paperList.clientId,'Add Publication',record);paperIds=await evaluate(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(paperList.clientId)}).attributes.paperIds`);
  }
  check(paperIds.length>7,'The real editor lets the user add an eighth and ninth paper.');
  const news=await block('agarwal/news');
  let newsIds=news.attributes.newsIds;
  for(const record of fixture.choices.lab_news.filter(r=>!newsIds.includes(Number(r.value))).slice(0,3)){
   await choose(news.clientId,'Add News story',record);newsIds=await evaluate(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(news.clientId)}).attributes.newsIds`);
  }
  check(newsIds.length>2,'The real editor lets the user add more than two Home stories.');
  await selectBlock(news.clientId);
  const priorNews=newsIds.slice();
  await evaluate(`(()=>{const row=[...${doc}.querySelectorAll('[data-block="${news.clientId}"] .agarwal-block-controls .agarwal-record-control')].at(-1);[...row.querySelectorAll('button')].find(b=>b.getAttribute('aria-label')==='Move up').click();})()`);
  const movedNews=await evaluate(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(news.clientId)}).attributes.newsIds`);
  check(movedNews.at(-2)===priorNews.at(-1)&&movedNews.at(-1)===priorNews.at(-2),'The visible move-up control reorders chosen news.');
  await evaluate(`(()=>{const row=[...${doc}.querySelectorAll('[data-block="${news.clientId}"] .agarwal-block-controls .agarwal-record-control')].at(-1);[...row.querySelectorAll('button')].find(b=>b.textContent.trim()==='Remove').click();})()`);
  check(await evaluate(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(news.clientId)}).attributes.newsIds.length===${priorNews.length-1}`),'The visible Remove control removes a news placement.');
  // Select more than a catalog page as well: the renderer must not silently stop at ten.
  newsIds=fixture.choices.lab_news.map(r=>Number(r.value));
  await evaluate(`wp.data.dispatch('core/block-editor').updateBlockAttributes(${JSON.stringify(news.clientId)},{newsIds:${JSON.stringify(newsIds)}})`);
  const slideshow=await block('agarwal/slideshow');
  await evaluate(`wp.data.dispatch('core/block-editor').insertBlocks(wp.blocks.createBlock('agarwal/media',{mediaId:${JSON.stringify(homeMedia[0].value)},topic:'quantum'}),3,${JSON.stringify(slideshow.clientId)})`);
  await waitFor(`(${allBlocks}).filter(b=>b.name==='agarwal/media').length===4`,'fourth slide');
  const fourth=await block('agarwal/media',3);
  await waitFor(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(fourth.clientId)}).attributes.placement==='home'`,'new slide inherits Home placement');
  check(true,'Additional slides inherit Home framing without another placement setup.');
  await selectBlock(first.clientId);await shot('editor-home-card-controls');
  await save();await edit('home');
  check(await evaluate(`!wp.data.select('core/editor').isEditedPostDirty()`),'Reloading a saved connected page does not repeatedly rewrite it.');
  check((await block('agarwal/paper-list')).attributes.paperIds.length===paperIds.length,'All selected papers survive Save and reload.');
  check((await block('agarwal/news')).attributes.newsIds.length===newsIds.length,'All selected news stories survive Save and reload.');
  check(await evaluate(`(${allBlocks}).every(b=>b.isValid!==false)`),'The saved connected Home layout contains no invalid blocks.');
  await edit('people');
  check(await evaluate(`!(${allBlocks}).some(b=>b.name==='core/block')`),'People opens with individual blocks instead of a whole synced-pattern selection.');
  let person=await block('agarwal/person',0);
  await clickPreview(person.clientId,'.member-heading h3');
  check(true,'Clicking a PhD name reveals that card\'s selector and photo controls.');
  check(!!person.attributes.personId,'An unambiguous existing PhD is already connected once; no name-to-name form.');
  await selectBlock(person.clientId);await waitFor(`!!${doc}.querySelector('[data-block="${person.clientId}"] .member-bio-details')`,'bio preview');
  await evaluate(`${doc}.querySelector('[data-block="${person.clientId}"] .member-bio-details summary').click()`);
  check(await evaluate(`${doc}.querySelector('[data-block="${person.clientId}"] .member-bio-details').open`),'The collapsible bio can be opened directly in Edit Page.');
  await shot('editor-people-card-controls');
  const image=await evaluate(`wp.apiFetch({path:'/wp/v2/media?per_page=1'}).then(items=>({id:items[0].id,url:items[0].source_url}))`);
  await button(person.clientId,'Choose photo');
  await waitFor(`!!document.querySelector('.media-modal')`,'standard Media Library dialog');
  await evaluate(`document.querySelector('.media-modal #menu-item-browse')?.click()`);
  await waitFor(`!!document.querySelector('.media-modal [data-id="${image.id}"]')`,'existing uploaded photo');
  await evaluate(`document.querySelector('.media-modal [data-id="${image.id}"]').click();document.querySelector('.media-modal .media-button-select').click()`);
  await waitFor(`wp.data.select('core/block-editor').getBlock(${JSON.stringify(person.clientId)}).attributes.photoId===${image.id}`,'chosen photo attached to this card');
  check(true,'Choose photo uses the standard Media Library and an existing uploaded file.');
  await button(person.clientId,'Remove photo');
  check(await evaluate(`(()=>{const a=wp.data.select('core/block-editor').getBlock(${JSON.stringify(person.clientId)}).attributes;return a.photoSelected&&a.photoId===0;})()`),'Remove photo explicitly restores the placeholder without deleting the uploaded file.');
  const secondPerson=await block('agarwal/person',1);
  await evaluate(`wp.data.dispatch('core/block-editor').updateBlockAttributes(${JSON.stringify(secondPerson.clientId)},{photoId:${image.id},photoSelected:true})`);
  const remove=await block('agarwal/person',6);
  await evaluate(`wp.data.dispatch('core/block-editor').removeBlocks(${JSON.stringify(remove.clientId)})`);
  await evaluate(`wp.data.dispatch('core/block-editor').insertBlocks(wp.blocks.createBlock('core/paragraph',{content:'An ordinary editable page paragraph.'}))`);
  await save();await edit('people');
  check(await evaluate(`(${allBlocks}).filter(b=>b.name==='agarwal/person').length===6`),'Removing a PhD placement survives Save and reload.');
  check(await evaluate(`wp.data.select('core/editor').getEditedPostContent().includes('An ordinary editable page paragraph.')`),'Ordinary freeform page content can still be added and saved.');
  check(await evaluate(`(${allBlocks}).every(b=>b.isValid!==false)`),'The saved People layout contains no invalid blocks.');
  check((await block('agarwal/person',1)).attributes.photoId===image.id,'The chosen photo ID survives the normal page save and reload.');
  await edit('research');
  check(await evaluate(`!(${allBlocks}).some(b=>b.name==='core/block')`),'Research opens with individual blocks instead of an Edit pattern wrapper.');
  const researchList=await block('agarwal/paper-list');
  await clickPreview(researchList.clientId,'.paper-link');
  check(true,'Clicking a Research paper opens the same selection controls as Home.');
  const replacement=fixture.choices.publication.find(r=>!researchList.attributes.paperIds.includes(Number(r.value)));
  await choose(researchList.clientId,'Publication 1',replacement);
  check((await block('agarwal/paper-list')).attributes.paperIds[0]===Number(replacement.value),'The Research paper choice can be replaced directly on the page.');
  const researchMedia=['quantum.webp','structured-light.webp','phase.webp'].map(file=>fixture.choices.media_card.find(c=>c.label==='Identifier research'+file));
  for(let i=0;i<3;i++){const b=await block('agarwal/media',i);if(i===0){await clickPreview(b.clientId,'.research-figure');check(true,'Clicking the Research image exposes its Media Card picker.');}await choose(b.clientId,'Media Card',researchMedia[i]);}
  await save();await edit('research');
  check((await block('agarwal/paper-list')).attributes.paperIds[0]===Number(replacement.value)&&!await evaluate(`wp.data.select('core/editor').isEditedPostDirty()`),'Research selections survive Save/reload without reattaching or dirtying the layout.');
  await selectBlock((await block('agarwal/paper-list')).clientId);await shot('synced-research-paper-controls');
  await go(fixture.pages.home.url);
  check(await evaluate(`document.querySelectorAll('.agarwal-slides > figure').length===4`),'Four saved slides render on the public page.');
  check(await evaluate(`document.querySelectorAll('.agarwal-slides figcaption').length===4&&[...document.querySelectorAll('.agarwal-slides figcaption')].every(c=>c.textContent.includes('Explanation. Paper.'))`),'The selected Pods captions render on every slide.');
  check(await evaluate(`getComputedStyle(document.querySelector('.agarwal-slides > figure > img')).backgroundColor==='rgb(25, 20, 22)'`),'The Pods background HEX reaches the public image frame.');
  check(await evaluate(`document.querySelector('.hero-quantum').classList.contains('active-topic')`),'The first slide activates the Quantum heading underline.');
  await evaluate(`document.querySelector('.slide-controls button:nth-child(3)').click();document.querySelector('.slide-controls button:nth-child(3)').click()`);
  check(await evaluate(`document.querySelector('.hero-phase').classList.contains('active-topic')`),'Next changes the red emphasis to the Phase heading.');
  check(await evaluate(`document.querySelectorAll('.selected-news article').length===${newsIds.length}`),'All chosen news stories render, including beyond ten.');
  check(await evaluate(`document.querySelectorAll('.home-papers .paper-row').length===${paperIds.length}`),'All chosen Home papers render, including beyond seven.');
  await shot('editor-workflow-home-public');
  await go(fixture.pages.people.url);
  check(await evaluate(`document.querySelectorAll('.member-card').length===6&&document.querySelectorAll('.member-bio-details').length>0&&[...document.querySelectorAll('.member-bio-details')].every(d=>!d.open)`),'The saved public PhD cards have closed bios and no removed card.');
  check(await evaluate(`!document.querySelectorAll('.member-card')[0].querySelector('.member-heading img')&&!!document.querySelectorAll('.member-card')[1].querySelector('.member-heading img')`),'Saved photo removal and selection reach the corresponding public PhD cards.');
  await evaluate(`document.querySelector('#phd-students').scrollIntoView({behavior:'instant'});document.querySelector('.member-bio-details summary').click()`);
  check(await evaluate(`document.querySelectorAll('.member-bio-details[open]').length===1`),'One public bio opens independently.');await shot('editor-workflow-people-public');
  await go(fixture.pages.research.url);
  check(await evaluate(`document.querySelectorAll('.research-figure figcaption').length===3`),'Research captions use the separately chosen Research records.');
  await go(origin+'/wp-admin/themes.php');
  check(await evaluate(`![...document.querySelectorAll('#adminmenu a')].some(a=>a.textContent.trim()==='Agarwal content update')`),'No separate content-update menu is required or shown.');
  check(errors.length===0,'No uncaught editor/browser exceptions: '+errors.join('; '));
  if(!process.env.AGARWAL_TEST_PHP||!process.env.AGARWAL_TEST_WP)throw new Error('Set the guarded PHP and WordPress paths for the preservation check.');
  const records=JSON.parse(execFileSync(process.env.AGARWAL_TEST_PHP,[path.join(__dirname,'http-state.php'),'records'],{encoding:'utf8',env:process.env}));
  check(records.hash===fixture.snapshot,'Actual editor selection, photo changes, removal, and page saves preserve every Pods and attachment record.');
  for(const [slug,pattern] of Object.entries(fixture.patterns||{})){
   const saved=JSON.parse(execFileSync(process.env.AGARWAL_TEST_PHP,[path.join(__dirname,'http-state.php'),'source',String(pattern.id)],{encoding:'utf8',env:process.env}));
   check(saved.content===pattern.content,'Saving '+slug+' leaves its original shared pattern unchanged.');
  }
  console.log(`Completed ${checks} complete editor workflow checks.`);
 }catch(error){await shot('editor-workflow-failure').catch(()=>{});console.error('Browser exceptions:',errors);throw error;}
 finally{ws.close();await fetch('http://127.0.0.1:9225/json/close/'+target.id);}
})().catch(error=>{console.error(error);process.exit(1);});
