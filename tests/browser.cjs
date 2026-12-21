/* Node 22+ and a disposable localhost WordPress/Edge CDP session. No npm dependencies. */
const fs = require("node:fs");
const path = require("node:path");
const root = process.env.AGARWAL_BROWSER_FIXTURES;
if (!root) throw new Error("Set AGARWAL_BROWSER_FIXTURES to the local test directory.");
const pages = JSON.parse(fs.readFileSync(path.join(root, "pages.json")));
const cookies = JSON.parse(fs.readFileSync(path.join(root, "cookies.json")));
const origin = new URL(pages.home.url).origin;
if (Object.values(pages).some(p => new URL(p.url).hostname !== "127.0.0.1")) throw new Error("Only localhost fixtures are accepted.");
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let checks = 0;
function check(value, message) { if (!value) throw new Error(message); checks++; console.log("PASS: " + message); }

(async () => {
  const target = await (await fetch("http://127.0.0.1:9225/json/new?about:blank", { method: "PUT" })).json();
  const ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise(resolve => ws.addEventListener("open", resolve, { once: true }));
  let id = 0; const pending = new Map(); const errors = [];
  ws.addEventListener("message", event => {
    const result = JSON.parse(event.data);
    if (result.id) { const promise = pending.get(result.id); if (promise) { pending.delete(result.id); result.error ? promise.reject(result.error) : promise.resolve(result.result); } }
    if (result.method === "Runtime.exceptionThrown") errors.push(result.params.exceptionDetails.text + ": " + (result.params.exceptionDetails.exception?.description || ""));
  });
  function call(method, params = {}) { return new Promise((resolve, reject) => { const key = ++id; pending.set(key, { resolve, reject }); ws.send(JSON.stringify({ id: key, method, params })); }); }
  async function evaluate(expression) { const result = await call("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true }); if (result.exceptionDetails) throw new Error(JSON.stringify(result.exceptionDetails)); return result.result.value; }
  async function waitFor(expression, label, timeout = 25000) { const until = Date.now() + timeout; while (Date.now() < until) { if (await evaluate(expression)) return; await delay(180); } throw new Error("Timed out: " + label); }
  async function go(url, editor = false) { await call("Page.navigate", { url }); await delay(200); await waitFor(editor ? 'document.readyState !== "loading"' : 'document.readyState === "complete"', url, editor ? 45000 : 25000); }
  await call("Page.enable"); await call("Page.bringToFront"); await call("Runtime.enable"); await call("Network.enable");
  await call("Network.setCookies", { cookies });
  if (process.env.AGARWAL_PLACEHOLDERS_ONLY) {
    const slots = JSON.parse(fs.readFileSync(path.join(root, "placeholder-pages.json")));
    for (const width of [1280, 390]) {
      await call("Emulation.setDeviceMetricsOverride", { width, height: 900, deviceScaleFactor: 1, mobile: width === 390 });
      for (const [slug, page] of Object.entries(slots)) {
        await go(page.url);
        check(await evaluate(`document.documentElement.scrollWidth<=innerWidth+1`), `Placeholder ${slug} fits ${width}px.`);
        check(await evaluate(`document.querySelectorAll('main img').length===0&&document.querySelectorAll('main .image-placeholder').length>=1`), `Placeholder ${slug} uses framed text with no sample image.`);
        if (width === 390) {
          const shot = await call("Page.captureScreenshot", { format: "png" });
          fs.writeFileSync(path.join(root, "placeholder-" + slug + "-phone.png"), Buffer.from(shot.data, "base64"));
        }
      }
    }
    await go(origin + "/wp-admin/post.php?post=" + slots.people.id + "&action=edit", true);
    await waitFor(`!!window.wp?.data?.select('core/block-editor')?.getBlocks()?.length`, "empty PI image editor", 45000);
    const patterns = JSON.parse(fs.readFileSync(path.join(root, "patterns.json")));
    for (const [name, markup] of Object.entries(patterns)) {
      check(await evaluate(`(() => {let valid=true;function walk(items){items.forEach(b=>{if(b.isValid===false)valid=false;walk(b.innerBlocks||[]);});}walk(wp.blocks.parse(${JSON.stringify(markup)}));return valid;})()`), "Placeholder starting layout validates: " + name);
    }
    check(errors.length === 0, "No uncaught placeholder browser exceptions.");
    console.log(`Completed ${checks} placeholder browser checks.`);
    ws.close(); await fetch("http://127.0.0.1:9225/json/close/" + target.id); return;
  }
  for (const width of process.env.AGARWAL_EDITORS_ONLY ? [] : [1280, 390]) {
    await call("Emulation.setDeviceMetricsOverride", { width, height: 900, deviceScaleFactor: 1, mobile: width === 390 });
    await call("Emulation.setTouchEmulationEnabled", { enabled: width === 390 });
    for (const [slug, page] of Object.entries(pages)) {
      await go(page.url);
      // Request off-screen lazy figures explicitly before testing every image's bytes.
      await evaluate(`document.querySelectorAll('main img').forEach(img => {img.loading='eager';})`);
      await waitFor(`Array.from(document.querySelectorAll('main img')).every(img => img.complete)`, slug + " image requests");
      const result = await evaluate(`({
        overflow: document.documentElement.scrollWidth > innerWidth + 1,
        brand: document.querySelector('.site-name')?.textContent.trim(),
        links: Array.from(document.querySelectorAll('.main-nav a')).map(a => ({ text:a.textContent.trim(),size:getComputedStyle(a).fontSize,weight:getComputedStyle(a).fontWeight })),
        header: getComputedStyle(document.querySelector('.site-header')).backgroundColor,
        broken: Array.from(document.querySelectorAll('main img')).filter(img => !img.complete || !img.naturalWidth).length
      })`);
      check(!result.overflow, `${slug} at ${width}px has no page-wide horizontal overflow.`);
      check(result.brand === "Agarwal Lab", `${slug} uses the approved wordmark.`);
      check(result.header === "rgb(1, 31, 91)", `${slug} uses Penn Blue.`);
      check(result.links.find(a => a.text === "Home") && result.links.every(a => a.weight === "400" && a.size === result.links[0].size), `${slug} Home matches all other navigation items.`);
      check(result.broken === 0, `${slug} images load.`);
      if (slug === "home") {
        const slides = await evaluate(`({ total:document.querySelectorAll('.agarwal-slides > figure').length,visible:Array.from(document.querySelectorAll('.agarwal-slides > figure')).filter(s => !s.hidden).length,controls:!!document.querySelector('.slide-controls') })`);
        check(slides.total === 3 && slides.visible === 1 && slides.controls, `Home slideshow displays one of three images at ${width}px.`);
        await evaluate(`document.querySelector('.slide-controls button:nth-child(3)').click()`);
        check(await evaluate(`document.querySelector('.photonics-slide').hidden === false`), "Structured-light slide displays after Next.");
        check(await evaluate(`document.querySelector('.hero-photonics').classList.contains('active-topic')`), "Hero emphasis follows the selected slide.");
      }
      if (width === 390) {
        check(await evaluate(`document.querySelector('.navigation-toggle').getAttribute('aria-expanded') === 'false' && document.querySelector('.main-nav').hidden`), `${slug} phone menu starts closed.`);
        await evaluate(`document.querySelector('.navigation-toggle').focus();document.querySelector('.navigation-toggle').click()`);
        check(await evaluate(`!document.querySelector('.main-nav').hidden && document.querySelector('.main-nav').getBoundingClientRect().height < innerHeight * .6`), `${slug} phone menu expands below the header without a full-screen panel.`);
        await call("Input.dispatchKeyEvent", { type: "keyDown", key: "Escape", code: "Escape", windowsVirtualKeyCode: 27 });
        check(await evaluate(`document.querySelector('.main-nav').hidden`), "Escape closes the phone menu.");
      }
      if (slug === "people") {
        check(await evaluate(`Array.from(document.querySelectorAll('.member-bio-details')).every(d => !d.open)`), "All biographies start collapsed.");
        await evaluate(`document.querySelector('.member-bio-details summary').click()`);
        check(await evaluate(`document.querySelectorAll('.member-bio-details[open]').length === 1`), "Opening one biography leaves the others collapsed.");
        await evaluate(`document.querySelector('#alumni').scrollIntoView()`); await delay(1100);
        check(await evaluate(`document.querySelector('.people-nav a[aria-current="location"]').hash === '#alumni'`), "Section navigation follows scrolling to Alumni.");
        await evaluate(`document.querySelector('#principal-investigator').scrollIntoView()`); await delay(1100);
        check(await evaluate(`document.querySelector('.people-nav a[aria-current="location"]').hash === '#principal-investigator'`), "Old section selection clears when returning to PI.");
      }
      if (slug === "publications") {
        await waitFor(`document.querySelector('.publication-topics button')`, "live publication filters");
        check(await evaluate(`document.querySelectorAll('#publication-list .paper-row').length === 10`), "Publication catalog paginates at ten rows.");
        await evaluate(`const input=document.querySelector('#paper-search');input.value='Test Journal';input.dispatchEvent(new Event('input',{bubbles:true}));`);
        check(await evaluate(`document.querySelectorAll('#publication-list .paper-row').length === 1 && !!document.querySelector('#publication-list sub')`), "Live filtering preserves formula markup.");
      }
      if (width === 390 && ["home", "people", "news"].includes(slug)) {
        const screenshot = await call("Page.captureScreenshot", { format: "png", captureBeyondViewport: false });
        fs.writeFileSync(path.join(root, slug + "-phone.png"), Buffer.from(screenshot.data, "base64"));
      }
    }
  }
  // Real Gutenberg parsing validates native and custom blocks in saved pages.
  for (const slug of ["home", "people", "research", "publications", "news"]) {
    await call("Emulation.setDeviceMetricsOverride", { width: 1280, height: 1000, deviceScaleFactor: 1, mobile: false });
    await go(origin + "/wp-admin/post.php?post=" + pages[slug].id + "&action=edit", true);
    await waitFor(`!!window.wp?.data?.select('core/block-editor')?.getBlocks()?.length`, slug + " editor", 45000);
    const invalid = await evaluate(`(() => {const bad=[];function walk(blocks){blocks.forEach(b=>{if(b.isValid===false)bad.push(b.name);walk(b.innerBlocks||[]);});}walk(wp.data.select('core/block-editor').getBlocks());return bad;})()`);
    check(invalid.length === 0, `${slug} opens in the real WordPress editor without invalid blocks (${invalid.join(', ')}).`);
  }
  const patterns = JSON.parse(fs.readFileSync(path.join(root, "patterns.json")));
  for (const [name, markup] of Object.entries(patterns)) {
    const invalid = await evaluate(`(() => {const bad=[];function walk(items){items.forEach(b=>{if(b.isValid===false)bad.push(b.name);walk(b.innerBlocks||[]);});}walk(wp.blocks.parse(${JSON.stringify(markup)}));return bad;})()`);
    check(invalid.length === 0, "Fresh starting layout validates: " + name + " (" + invalid.join(", ") + ").");
  }
  await go(origin + "/wp-admin/post.php?post=" + pages.home.id + "&action=edit", true);
  await evaluate(`if(window.wp?.data?.dispatch('core/preferences'))wp.data.dispatch('core/preferences').set('core/edit-post','welcomeGuide',false);document.querySelector('.components-guide__close-button')?.click();`);
  await waitFor(`(() => {const d=document.querySelector('iframe[name="editor-canvas"]')?.contentDocument||document;return d.querySelectorAll('.agarwal-editor-slides figure figcaption').length===3;})()`, "three editor slide previews", 45000);
  await waitFor(`(() => {const d=document.querySelector('iframe[name="editor-canvas"]')?.contentDocument||document;return Array.from(d.querySelectorAll('.agarwal-editor-slides figure img')).length===3&&Array.from(d.querySelectorAll('.agarwal-editor-slides figure img')).every(img=>img.complete&&img.naturalWidth>0&&img.getBoundingClientRect().height>20);})()`, "visible editor images", 20000);
  const frames = await evaluate(`(() => {const d=document.querySelector('iframe[name="editor-canvas"]')?.contentDocument||document;return Array.from(d.querySelectorAll('.agarwal-editor-slides figure')).map(f=>({image:f.querySelector('img').getBoundingClientRect().bottom,caption:f.querySelector('figcaption').getBoundingClientRect().top}));})()`);
  check(frames.length === 3 && frames.every(f => f.caption >= f.image - 1), "All three editor captions sit beneath their images without overlap.");
  const editorShot = await call("Page.captureScreenshot", { format: "png" });
  fs.writeFileSync(path.join(root, "home-editor.png"), Buffer.from(editorShot.data, "base64"));
  await call("Emulation.setEmulatedMedia", { features: [{ name: "prefers-reduced-motion", value: "no-preference" }] });
  // Playback intentionally pauses for a hidden tab or hovered figure. Start the timing
  // check in a visible tab with the pointer outside the slideshow.
  await call("Page.bringToFront");
  await call("Input.dispatchMouseEvent", { type: "mouseMoved", x: 0, y: 0 });
  await go(pages.home.url);
  const first = await evaluate(`document.querySelector('.slide-controls > span').textContent`);
  await delay(4300);
  check(await evaluate(`document.querySelector('.slide-controls > span').textContent`) !== first, "Automatic playback advances after four seconds.");
  await call("Emulation.setEmulatedMedia", { features: [{ name: "prefers-reduced-motion", value: "reduce" }] });
  await go(pages.home.url);
  const reduced = await evaluate(`document.querySelector('.slide-controls > span').textContent`);
  await delay(4300);
  check(await evaluate(`document.querySelector('.slide-controls > span').textContent`) === reduced && await evaluate(`document.querySelector('.slide-controls button').textContent==='Play'`), "Reduced-motion preference starts playback paused.");
  await call("Network.clearBrowserCookies");
  await go(pages.publications.url);
  check(await evaluate(`!document.querySelector('#wpadminbar') && !!document.querySelector('#publication-list .paper-row')`), "Logged-out visitors receive the published catalog without admin UI.");
  check(errors.length === 0, "No uncaught browser exceptions: " + errors.join("; "));
  console.log(`Completed ${checks} browser checks.`);
  ws.close(); await fetch("http://127.0.0.1:9225/json/close/" + target.id);
})().catch(error => { console.error(error); process.exit(1); });
