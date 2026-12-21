/* Real localhost HTTP: public output, nonce/permission checks, and read-only editor preparation. */
const fs=require('node:fs'),path=require('node:path'),{execFileSync}=require('node:child_process');
const root=process.env.AGARWAL_BROWSER_FIXTURES,php=process.env.AGARWAL_TEST_PHP;
if(!root||!php||!process.env.AGARWAL_TEST_WP)throw new Error('Set the disposable WordPress, browser-fixture and PHP paths.');
const pages=JSON.parse(fs.readFileSync(path.join(root,'pages.json')));
const legacy=JSON.parse(fs.readFileSync(path.join(root,'patch-pages.json')));
const origin=new URL(pages.home.url).origin;
if(new URL(origin).hostname!=='127.0.0.1')throw new Error('Localhost only.');
const cookie=JSON.parse(fs.readFileSync(path.join(root,'cookies.json'))).map(c=>c.name+'='+c.value).join('; ');
let checks=0;function check(ok,label){if(!ok)throw new Error(label);checks++;console.log('PASS: '+label);}
function state(action,id=''){return JSON.parse(execFileSync(php,[path.join(__dirname,'http-state.php'),action,String(id)],{encoding:'utf8',env:process.env}));}
async function get(url,auth=false){const r=await fetch(url,{headers:auth?{Cookie:cookie}:{},redirect:'manual'});return{status:r.status,text:await r.text()};}
(async()=>{
 const before=state('records'),source=state('source',legacy.home.id),nonce=state('nonce');
 for(const [slug,page]of Object.entries(pages)){const r=await get(page.url);check(r.status===200&&!/Fatal error:|Parse error:|Uncaught TypeError/.test(r.text),'Anonymous '+slug+' returns a clean HTTP 200.');}
 const home=await get(pages.home.url),theme=/(?:src|href)="([^"]*\/themes\/[^/]+)\/(?:style\.css|script\.js)/.exec(home.text)?.[1];
 check(!!theme,'Theme asset paths resolve from WordPress.');
 for(const file of ['style.css','script.js','publications.js','blocks/page-editor.js','images/penn-engineering.png','fonts/manrope-regular.ttf']){const r=await get(theme+'/'+file);check(r.status===200&&r.text.length>0,'Required asset loads: '+file);}
 const search=new URL(pages.publications.url);search.searchParams.set('ag_search','Test Journal');const result=await get(search.href);
 check(result.status===200&&(result.text.match(/class="paper-row"/g)||[]).length===1,'Publication search works without JavaScript.');
 const endpoint=origin+'/?rest_route=/agarwal/v1/editor-layout';
 async function prepare(body,auth=true,token=nonce){const r=await fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/json',...(auth?{Cookie:cookie}:{}),...(token?{'X-WP-Nonce':token}:{})},body:JSON.stringify(body)});const text=await r.text();let data;try{data=JSON.parse(text);}catch{}return{status:r.status,text,data};}
 const body={postId:source.id,content:source.content};
 check((await prepare(body,false,null)).status>=400,'Anonymous editor preparation is denied.');
 check((await prepare(body,true,null)).status>=400,'Cookie-only preparation without a REST nonce is denied.');
 check((await prepare(body,true,'invalid')).status===403,'An invalid REST nonce is rejected.');
 check((await prepare({...body,postId:0})).status>=400,'An absent page ID cannot fall back to global post state.');
 check((await prepare({...body,content:[]})).status===400,'Malformed page content is rejected.');
 const prepared=await prepare(body);
 check(prepared.status===200&&prepared.data?.changed&&prepared.data.content.includes('wp:agarwal/slideshow'),'Authorized preparation returns editable Home blocks through actual HTTP.');
 const repeated=await prepare({...body,content:prepared.data.content});
 check(repeated.status===200&&repeated.data.changed===false,'Repeated preparation is idempotent.');
 check(state('source',source.id).hash===source.hash,'The editor-preparation request never saves over the published page.');
 const admin=await get(origin+'/wp-admin/themes.php',true);
 check(admin.status===200&&!admin.text.includes('themes.php?page=agarwal-content-update'),'The old separate content-update menu is absent.');
 check(state('records').hash===before.hash,'All HTTP checks preserve every Pods record and attachment.');
 console.log(`Completed ${checks} HTTP checks.`);
})().catch(e=>{console.error(e);process.exit(1);});
