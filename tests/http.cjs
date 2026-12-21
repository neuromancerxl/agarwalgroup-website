/* Real localhost HTTP requests, including WordPress nonce and draft/apply/restore handling. */
const fs = require("node:fs");
const path = require("node:path");
const { execFileSync } = require("node:child_process");
const root = process.env.AGARWAL_BROWSER_FIXTURES;
const php = process.env.AGARWAL_TEST_PHP;
if (!root || !php || !process.env.AGARWAL_TEST_WP) throw new Error("Local audit fixture paths are required.");
const pages = JSON.parse(fs.readFileSync(path.join(root, "pages.json")));
const origin = new URL(pages.home.url).origin;
if (new URL(origin).hostname !== "127.0.0.1") throw new Error("Only localhost is accepted.");
const cookie = JSON.parse(fs.readFileSync(path.join(root, "cookies.json"))).map(c => c.name + "=" + c.value).join("; ");
let checks = 0;
function check(ok, label) { if (!ok) throw new Error(label); checks++; console.log("PASS: " + label); }
function state(action, id = "") { return JSON.parse(execFileSync(php, [path.join(__dirname, "http-state.php"), action, String(id)], { encoding: "utf8", env: process.env })); }
async function request(url, opts = {}) { const response = await fetch(url, { redirect: "manual", ...opts }); return { status: response.status, text: await response.text() }; }
const admin = origin + "/wp-admin/themes.php?page=agarwal-content-update";
async function post(fields, authenticated = true) {
  return request(admin, { method: "POST", headers: { "Content-Type": "application/x-www-form-urlencoded", ...(authenticated ? { Cookie: cookie } : {}) }, body: new URLSearchParams(fields) });
}
(async () => {
  for (const [slug, page] of Object.entries(pages)) {
    const response = await request(page.url);
    check(response.status === 200 && !/Fatal error:|Parse error:|Uncaught TypeError/.test(response.text), "Anonymous " + slug + " returns a clean HTTP 200.");
  }
  const home = await request(pages.home.url);
  const theme = /(?:src|href)="([^"]*\/themes\/[^/]+)\/(?:style\.css|script\.js|images\/penn-engineering\.png)/.exec(home.text)?.[1];
  check(!!theme, "Theme assets resolve from WordPress rather than a hardcoded Penn path.");
  for (const file of ["style.css", "script.js", "publications.js", "images/penn-engineering.png", "fonts/manrope-regular.ttf", "fonts/manrope-semibold.ttf", "fonts/instrument-serif.ttf"]) {
    const response = await request(theme + "/" + file);
    check(response.status === 200 && response.text.length > 0, "Required asset returns HTTP 200: " + file);
  }
  const catalog = new URL(pages.publications.url); catalog.searchParams.set("ag_search", "Test Journal");
  const result = await request(catalog.href);
  check(result.status === 200 && (result.text.match(/class="paper-row"/g) || []).length === 1, "Actual HTTP search works without browser JavaScript.");
  catalog.searchParams.delete("ag_search"); catalog.searchParams.set("ag_search[]", "x"); catalog.searchParams.set("ag_page[]", "1");
  check((await request(catalog.href)).status === 200, "Malformed array query parameters do not crash the server.");
  const anonymousChoices = await request(origin + "/?rest_route=/agarwal/v1/choices");
  check([401, 403].includes(anonymousChoices.status), "HTTP editor-choice endpoint refuses anonymous callers.");
  const records = state("records"); const original = state("source", pages.home.id);
  const anonymousPost = await post({ source_id: original.id, agarwal_content_action: "preview" }, false);
  check([302, 303, 401, 403].includes(anonymousPost.status) && state("source", original.id).hash === original.hash, "Unauthenticated upgrade POST cannot alter the source page.");
  const badNonce = await post({ source_id: original.id, agarwal_content_action: "preview", _wpnonce: "invalid" });
  // Admin chrome can already have committed HTTP 200 before WordPress renders wp_nonce_ays().
  const afterBadNonce = state("source", original.id);
  check([200, 403].includes(badNonce.status) && badNonce.text.includes("The link you followed has expired") && afterBadNonce.hash === original.hash && afterBadNonce.draft === original.draft, "WordPress rejects an invalid upgrade nonce before changing content.");
  const screen = await request(admin, { headers: { Cookie: cookie } });
  const nonce = /name="_wpnonce" value="([^"]+)"/.exec(screen.text)?.[1];
  check(screen.status === 200 && !!nonce, "Authorized administrator can open the real conversion screen.");
  const base = { source_id: String(original.id), _wpnonce: nonce };
  const prepared = await post({ ...base, agarwal_content_action: "preview" });
  const draft = state("source", original.id).draft;
  check(prepared.status === 200 && draft > 0 && state("source", original.id).hash === original.hash, "HTTP preparation creates a draft while preserving the original page.");
  const withoutReview = await post({ ...base, agarwal_content_action: "apply" });
  check(withoutReview.text.includes("Confirm that you reviewed") && state("source", original.id).hash === original.hash, "Apply requires the explicit reviewed/backup checkbox.");
  const restNonce = state("nonce");
  async function save(id, content) {
    const response = await request(origin + "/?rest_route=/wp/v2/pages/" + id, { method: "POST", headers: { Cookie: cookie, "X-WP-Nonce": restNonce, "Content-Type": "application/json" }, body: JSON.stringify({ content }) });
    check(response.status === 200, "WordPress REST editor saves the isolated fixture page.");
  }
  await save(draft, original.content + "\n<!-- wp:paragraph --><p>Reviewed HTTP fixture marker.</p><!-- /wp:paragraph -->");
  const applied = await post({ ...base, agarwal_content_action: "apply", reviewed: "1" });
  const after = state("source", original.id);
  check(applied.text.includes("Reviewed content applied") && after.content.includes("Reviewed HTTP fixture marker."), "Reviewed draft applies through the actual HTTP form.");
  check(after.status === original.status && after.url === original.url && after.title === original.title, "HTTP apply preserves source status, URL, and title.");
  const restored = await post({ ...base, agarwal_content_action: "restore", reviewed: "1" });
  check(restored.text.includes("Previous page content restored") && state("source", original.id).hash === original.hash, "HTTP rollback restores the exact original content.");
  await post({ ...base, agarwal_content_action: "preview" });
  await save(original.id, original.content + "\n<!-- wp:paragraph --><p>Newer original edit.</p><!-- /wp:paragraph -->");
  const changed = state("source", original.id);
  const stale = await post({ ...base, agarwal_content_action: "apply", reviewed: "1" });
  check(stale.text.includes("original page changed") && state("source", original.id).hash === changed.hash, "HTTP apply refuses to overwrite a newer original-page edit.");
  await save(original.id, original.content);
  const finalRecords = state("records");
  check(finalRecords.count === records.count && finalRecords.hash === records.hash, "All HTTP conversion operations preserve every Pods and attachment record.");
  console.log(`Completed ${checks} HTTP checks.`);
})().catch(error => { console.error(error); process.exit(1); });
