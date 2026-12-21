/* Actual pointer hover, focus, scrolled geometry and screenshots on disposable WordPress pages. */
const fs = require("node:fs");
const path = require("node:path");
const root = process.env.AGARWAL_BROWSER_FIXTURES;
if (!root) throw new Error("Set AGARWAL_BROWSER_FIXTURES.");
const pages = JSON.parse(fs.readFileSync(path.join(root, "pages.json")));
const saved = JSON.parse(fs.readFileSync(path.join(root, "patch-pages.json")));
const cookies = JSON.parse(fs.readFileSync(path.join(root, "cookies.json")));
if ([...Object.values(pages), ...Object.values(saved)].some(p => new URL(p.url).hostname !== "127.0.0.1")) throw new Error("Local fixtures only.");
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let checks = 0;
function check(ok, label) { if (!ok) throw new Error(label); checks++; console.log("PASS: " + label); }
(async () => {
 const target = await (await fetch("http://127.0.0.1:9225/json/new?about:blank", {method:"PUT"})).json();
 const ws = new WebSocket(target.webSocketDebuggerUrl);
 await new Promise(resolve => ws.addEventListener("open", resolve, {once:true}));
 let id = 0; const pending = new Map(); const errors = [];
 ws.addEventListener("message", event => {
  const result = JSON.parse(event.data);
  if (result.id) { const p = pending.get(result.id); if (p) { pending.delete(result.id); result.error ? p.reject(result.error) : p.resolve(result.result); } }
  if (result.method === "Runtime.exceptionThrown") errors.push(result.params.exceptionDetails.text);
 });
 function call(method, params={}) { return new Promise((resolve,reject) => { const key=++id; pending.set(key,{resolve,reject}); ws.send(JSON.stringify({id:key,method,params})); }); }
 async function evaluate(expression) { const r=await call("Runtime.evaluate", {expression,returnByValue:true,awaitPromise:true}); if(r.exceptionDetails)throw new Error(JSON.stringify(r.exceptionDetails)); return r.result.value; }
 async function go(url) { await call("Page.navigate",{url}); await delay(350); for(let i=0;i<100;i++){if(await evaluate(`document.readyState==='complete'&&window.agarwalSiteInitialized===true`))return;await delay(100);}throw new Error("Page failed: "+url); }
 async function shot(name) { const r=await call("Page.captureScreenshot",{format:"png",captureBeyondViewport:false});fs.writeFileSync(path.join(root,name+".png"),Buffer.from(r.data,"base64")); }
 async function hover(selector) {
  await evaluate(`document.querySelector(${JSON.stringify(selector)}).scrollIntoView({block:'center',behavior:'instant'})`); await delay(150);
  const rect=await evaluate(`(()=>{const r=document.querySelector(${JSON.stringify(selector)}).getClientRects()[0];return{x:r.left+r.width/2,y:r.top+r.height/2};})()`);
  await call("Input.dispatchMouseEvent",{type:"mouseMoved",...rect});await delay(120);
 }
 await call("Page.enable");await call("Page.bringToFront");await call("Runtime.enable");await call("Network.enable");
 await call("Network.setCookies",{cookies});
 if(process.env.AGARWAL_PEOPLE_FORMATTING_ONLY) {
  for(const width of [1280,900,640,390]) {
   await call("Emulation.setDeviceMetricsOverride",{width,height:960,deviceScaleFactor:1,mobile:false});
   for(const [kind,set] of [["pods",pages],["saved",saved]]) {
    await go(set.people.url);
    check(await evaluate(`(()=>{const hs=[...document.querySelectorAll('.people-section > h2')];return hs.length===3&&hs.every(h=>{const s=getComputedStyle(h);return s.borderBottomWidth==='1px'&&s.paddingBottom==='20px'&&s.marginBottom==='24px'&&Math.abs(h.getBoundingClientRect().width-h.parentElement.getBoundingClientRect().width)<1;});})()`),`${kind} ${width}px: all three People headings have equal full-width divisions and spacing.`);
    check(await evaluate(`(()=>{const a=document.querySelector('.position'),b=document.querySelector('.pi-description');return Math.abs(b.getBoundingClientRect().top-a.getBoundingClientRect().bottom-24)<1;})()`),`${kind} ${width}px: 24px after PI appointments before biography.`);
    check(await evaluate(`(()=>{const a=document.querySelector('.person-links'),b=document.querySelector('.pi-description');return a.getBoundingClientRect().top-b.getBoundingClientRect().bottom>=23;})()`),`${kind} ${width}px: contact separation retained.`);
    check(await evaluate(`(()=>{const cards=document.querySelectorAll('.phd-grid > .member-card');return cards.length>=2&&getComputedStyle(cards[0]).borderTopWidth==='0px'&&getComputedStyle(cards[1]).borderTopWidth===${JSON.stringify(width<=760?'1px':'0px')};})()`),`${kind} ${width}px: first PhD row has no duplicate divider; subsequent rows keep theirs.`);
    check(await evaluate(`(()=>{const t=document.querySelector('.alumni-table-wrap table');return getComputedStyle(t.tHead).borderBottomWidth==='0px'&&getComputedStyle(t.querySelector('thead th')).borderBottomWidth==='1px';})()`),`${kind} ${width}px: Alumni header uses the same thin rule.`);
    check(await evaluate(`!document.body.innerText.includes('Placeholder entries pending the approved alumni list')&&!document.body.innerText.includes('Six portraits and biographies remain placeholders')`),`${kind} ${width}px: no obsolete People draft explanations.`);
    check(await evaluate(`document.documentElement.scrollWidth<=innerWidth+1`),`${kind} ${width}px: no horizontal page overflow.`);
    for(const [section,label] of [['principal-investigator','pi'],['phd-students','phd'],['alumni','alumni']]) {
     await evaluate(`document.querySelector('#${section}').scrollIntoView({behavior:'instant'})`);await delay(150);
     if(width!==390||kind==='pods')await shot(`patch-people-${kind}-${label}-${width}`);
    }
   }
  }
  check(errors.length===0,'No People-formatting browser exceptions.');
  console.log(`Completed ${checks} People formatting checks.`);
  ws.close();await fetch('http://127.0.0.1:9225/json/close/'+target.id);return;
 }
 for(const authenticated of process.env.AGARWAL_PATCH_INTERACTIONS_ONLY ? [] : [true,false]) {
  if(!authenticated)await call("Network.clearBrowserCookies");
  for(const width of [1280,900,760,640,390]) {
   await call("Emulation.setDeviceMetricsOverride",{width,height:960,deviceScaleFactor:1,mobile:false});
   for(const [kind,set] of [["pods",pages],["saved",saved]]) {
    for(const slug of ["people","research"]) {
     await go(set[slug].url);
     check(await evaluate(`document.documentElement.scrollWidth<=innerWidth+1`),`${kind} ${slug} ${width}px: no page overflow (${authenticated?'admin':'visitor'}).`);
     check(await evaluate(`!document.body.innerText.includes('Six portraits and biographies remain placeholders')`),`${kind} ${slug}: no editorial placeholder explanation.`);
     if(slug==='people') {
      check(await evaluate(`(()=>{const a=document.querySelector('.person-links'),b=document.querySelector('.pi-description');return a.getBoundingClientRect().top-b.getBoundingClientRect().bottom>=23;})()`),`${kind} PI contact row has at least 24px separation.`);
     }
     const menu=slug==='people'?'.people-nav':'.research-nav';
     if(width<=960) {
      check(await evaluate(`(()=>{const m=document.querySelector('${menu}'),s=getComputedStyle(m);return s.position==='sticky'&&s.borderTopWidth===s.borderBottomWidth&&s.borderTopWidth==='1px'&&[...m.querySelectorAll('a')].every(a=>getComputedStyle(a).borderBottomWidth==='0px');})()`),`${kind} ${slug}: equal full-width rules, no per-link bottom lines.`);
     }
     await evaluate(`document.querySelector('${slug==='people'?'#phd-students':'#nanophotonics'}')?.scrollIntoView()`);await delay(450);
     // Use the second real section rather than assuming a particular Research anchor spelling.
     await evaluate(`(()=>{const m=document.querySelector('${menu}');document.querySelector(m.querySelectorAll('a')[1].hash).scrollIntoView();})()`);await delay(650);
     check(await evaluate(`(()=>{const m=document.querySelector('${menu}'),s=getComputedStyle(m),r=m.getBoundingClientRect();return s.position==='sticky'&&Math.abs(r.top-parseFloat(s.top))<2;})()`),`${kind} ${slug}: navigation stays visible after scrolling at ${width}px.`);
     check(await evaluate(`(()=>{const a=document.querySelector('${menu}').querySelectorAll('a');return a[1].getAttribute('aria-current')==='location'&&a[0].getAttribute('aria-current')===null;})()`),`${kind} ${slug}: scroll updates selected section.`);
     if(width<=760) {
      await evaluate(`window.scrollTo(0,0)`);await delay(350);
      check(await evaluate(`document.querySelectorAll('.site-header .navigation-toggle').length===1`),`${kind} ${slug}: exactly one menu toggle.`);
      await evaluate(`document.querySelector('.navigation-toggle').focus();document.querySelector('.navigation-toggle').click()`);
      check(await evaluate(`document.querySelector('.navigation-toggle').getAttribute('aria-expanded')==='true'&&document.querySelector('.main-nav').hidden===false&&document.querySelectorAll('.main-nav a').length===6`),`${kind} ${slug}: one click exposes all six destinations.`);
      check(await evaluate(`[...document.querySelectorAll('.site-header button')].filter(b=>b.getBoundingClientRect().width>0&&getComputedStyle(b).visibility!=='hidden').length===1`),`${kind} ${slug}: no menu inside the open menu.`);
      if(authenticated&&kind==='saved'&&width===640)await shot(`patch-${slug}-640-menu-open`);
      await call("Input.dispatchKeyEvent",{type:"keyDown",key:"Escape",code:"Escape",windowsVirtualKeyCode:27});
      check(await evaluate(`document.querySelector('.main-nav').hidden`),`${kind} ${slug}: Escape closes disclosure.`);
     }
     if(authenticated&&kind==='saved'&&[900,640,390].includes(width)) {
      await evaluate(`document.querySelector('${slug==='people'?'.person-links':'.selected-papers'}')?.scrollIntoView({block:'center'})`);await delay(350);
      await shot(`patch-${slug}-${width}`);
     }
    }
   }
  }
 }
 await call("Emulation.setDeviceMetricsOverride",{width:900,height:960,deviceScaleFactor:1,mobile:false});
 await call("Network.setCookies",{cookies});
 for(const [kind,set] of [["pods",pages],["saved",saved]]) {
  for(const slug of ["home","news"]) {
   await go(set[slug].url);
   const selector=kind==='saved'?'.wp-block-post-title a':slug==='home'?'.selected-news h3 a':'.news-list h2 a';
   await hover(selector);
   await shot(`patch-${kind}-${slug}-hover`);
   check(await evaluate(`getComputedStyle(document.querySelector(${JSON.stringify(selector)})).textDecorationLine.includes('underline')`),`${kind} ${slug}: real pointer hover underlines News headline.`);
   await call("Input.dispatchKeyEvent",{type:"keyDown",key:"Tab",code:"Tab",windowsVirtualKeyCode:9});
   await evaluate(`document.querySelector(${JSON.stringify(selector)}).focus()`);
   check(await evaluate(`getComputedStyle(document.querySelector(${JSON.stringify(selector)})).outlineStyle!=='none'`),`${kind} ${slug}: headline has keyboard-focus indicator.`);
   await shot(`patch-${kind}-${slug}-focus`);
  }
  await go(set.research.url);await hover('.paper-link > a');
  check(await evaluate(`getComputedStyle(document.querySelector('.paper-link')).textDecorationLine==='none'&&getComputedStyle(document.querySelector('.paper-link > a')).textDecorationLine==='underline'&&getComputedStyle(document.querySelector('.paper-link span')).textDecorationLine==='none'`),`${kind} Research: single title-only underline; journal/year undecorated.`);
  await shot(`patch-${kind}-research-hover`);
 }
 await go(pages.publications.url);
 for(const query of ['Ge-Sb','Ge–Sb','Ge - Sb','Ge₂Sb₂Te₅','Ge2Sb2Te5']) {
  await evaluate(`(()=>{const i=document.querySelector('#paper-search');i.value=${JSON.stringify(query)};i.dispatchEvent(new Event('input',{bubbles:true}));})()`);
  check(await evaluate(`document.querySelector('#publication-list').textContent.includes('Reversible switching')`),`Browser search finds chemical fixture: ${query}`);
 }
 check(await evaluate(`document.querySelector('#publication-list').textContent.includes('O. Alpha, T. Beta, T. Gamma, R. Agarwal')`),`Browser citation retains three other authors and comma before Ritesh, without et al. or a middle dot.`);
 await shot('patch-chemical-search');
 await go(pages.people.url);
 check(await evaluate(`document.querySelectorAll('.member-bio-details').length>0&&[...document.querySelectorAll('.member-bio-details')].every(d=>!d.open)`),'Bios exist and start collapsed.');
 await evaluate(`document.querySelector('#phd-students').scrollIntoView({behavior:'instant'})`);await delay(180);
 await shot('patch-pods-people-bios-closed');
 await evaluate(`document.querySelector('.member-bio-details summary').click()`);
 check(await evaluate(`document.querySelectorAll('.member-bio-details[open]').length===1`),'One bio opens independently.');
 await shot('patch-pods-people-bio-open');
 await call("Emulation.setDeviceMetricsOverride",{width:640,height:960,deviceScaleFactor:1,mobile:false});
 await go(pages.research.url);
 await evaluate(fs.readFileSync(path.join(__dirname,'..','script.js'),'utf8'));
 check(await evaluate(`document.querySelectorAll('.navigation-toggle').length===1`),'Re-executing script does not duplicate menu controls.');
 check(await evaluate(`(()=>{const ul=document.querySelector('nav.main-nav .wp-block-navigation__container'),s=getComputedStyle(ul);return s.borderTopWidth==='0px'&&s.marginTop==='0px';})()`),'The inner menu list has no duplicate separator or root-menu spacing.');
 await evaluate(`document.querySelector('.navigation-toggle').focus();document.querySelector('.navigation-toggle').click()`);
 await shot('patch-research-640-menu-open');
 await evaluate(`document.querySelector('.navigation-toggle').click();(()=>{const a=[...document.querySelectorAll('.research-nav a')].at(-1);document.querySelector(a.hash).scrollIntoView({behavior:'instant'});})()`);await delay(250);
 check(await evaluate(`(()=>{const m=document.querySelector('.research-nav'),a=m.querySelector('a[aria-current="location"]'),x=m.getBoundingClientRect(),r=a.getBoundingClientRect();return r.left>=x.left-1&&r.right<=x.right+1;})()`),'The active Research tab remains visible inside the horizontally scrollable section bar.');
 await call("Emulation.setDeviceMetricsOverride",{width:1280,height:960,deviceScaleFactor:1,mobile:false});
 for(const slug of ['people','research']) {
  await go(saved[slug].url);
  const menu=slug==='people'?'.people-nav':'.research-nav';
  check(await evaluate(`(()=>{const m=document.querySelector('${menu}'),r=m.getBoundingClientRect();return r.width===210&&[...m.querySelectorAll('a')].every(a=>Math.abs(a.getBoundingClientRect().width-r.width)<1);})()`),`Wide ${slug} sidebar rules span the same width.`);
  await evaluate(`(()=>{const m=document.querySelector('${menu}');document.querySelector(m.querySelectorAll('a')[1].hash).scrollIntoView({behavior:'instant'});})()`);await delay(200);
  await shot(`patch-${slug}-1280`);
 }
 check(errors.length===0,'No uncaught browser exceptions: '+errors.join('; '));
 console.log(`Completed ${checks} frontend patch checks.`);
 ws.close();await fetch('http://127.0.0.1:9225/json/close/'+target.id);
})().catch(error=>{console.error(error);process.exit(1);});
