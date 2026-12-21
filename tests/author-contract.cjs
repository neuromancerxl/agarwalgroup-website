/* Run the actual PHP formatter and browser fallback against the same explicit examples. */
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const {execFileSync} = require('node:child_process');
const php = process.env.AGARWAL_TEST_PHP;
if (!php) throw new Error('Set AGARWAL_TEST_PHP to the PHP executable.');
const cases = JSON.parse(execFileSync(php,[path.join(__dirname,'author-contract.php')],{encoding:'utf8'}));
const source = fs.readFileSync(path.join(__dirname,'..','publications.js'),'utf8');
const guard = 'if (!publicationList) return;';
if (!source.includes(guard)) throw new Error('Browser formatter entry point changed; update this test harness.');
const context = {document:{getElementById:()=>null,querySelector:()=>null}};
vm.createContext(context);
vm.runInContext(source.replace(guard,'globalThis.authorFormatter = formatAuthors; return;'),context,{timeout:1000});
let checks=0;
for (const test of cases) {
 for (const [implementation,actual] of [
  ['PHP',test.actual],
  ['browser fallback',context.authorFormatter(test)],
  ['browser server-supplied text',context.authorFormatter({...test,authorText:test.actual})]
 ]) {
  if (actual!==test.expected || actual.includes('·')) throw new Error(`${test.label} (${implementation}): expected ${JSON.stringify(test.expected)}, got ${JSON.stringify(actual)}`);
  checks++;
 }
 console.log(`PASS: ${test.label}: ${test.actual || '(empty)'}`);
}
console.log(`Completed ${checks} exact-output author contract checks.`);
