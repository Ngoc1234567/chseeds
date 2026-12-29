// Node 22+, Chrome with --remote-debugging-port=9224, and a disposable local WordPress site.
import fs from 'node:fs/promises';
const base = process.env.MX_BASE_URL || 'http://127.0.0.1:8094';
const debug = process.env.MX_DEBUG_URL || 'http://127.0.0.1:9224';
const output = process.env.MX_SCREENSHOT_DIR || '/tmp/mam-xanh-tools/screenshots';
await fs.mkdir(output, {recursive: true});
const targets = await (await fetch(`${debug}/json/list`)).json();
const target = targets.find(target => target.type === 'page');
const socket = new WebSocket(target.webSocketDebuggerUrl);
await new Promise(resolve => socket.addEventListener('open', resolve, {once:true}));
let id = 0; const pending = new Map(); const errors = [];
socket.addEventListener('message', ({data}) => { const event = JSON.parse(data); if(event.id){const waiter=pending.get(event.id);if(waiter){pending.delete(event.id);event.error?waiter.reject(event.error):waiter.resolve(event.result);}} if(event.method==='Runtime.exceptionThrown')errors.push(event.params.exceptionDetails.text); if(event.method==='Network.responseReceived'&&event.params.response.status>=400)errors.push(`${event.params.response.status} ${event.params.response.url}`); });
const send = (method, params={}) => new Promise((resolve,reject)=>{const next=++id;pending.set(next,{resolve,reject});socket.send(JSON.stringify({id:next,method,params}));});
const evaluate = async expression => { const value=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true}); if(value.exceptionDetails)throw new Error(JSON.stringify(value.exceptionDetails));return value.result.value; };
const wait = ms => new Promise(resolve=>setTimeout(resolve,ms));
const check = (truth, message) => {if(!truth)throw new Error(`FAIL: ${message}`);console.log(`PASS: ${message}`);};
await send('Page.enable');await send('Page.bringToFront');await send('Emulation.setFocusEmulationEnabled',{enabled:true});await send('Runtime.enable');await send('Network.enable');await send('Network.setCacheDisabled',{cacheDisabled:true});
async function visit(path,width=1440) {await send('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:false});await send('Page.navigate',{url:base+path});await wait(300);for(let n=0;n<100;n++){await wait(100);if(await evaluate('document.readyState === "complete"'))break;}await wait(150);}
await visit('/');
check(await evaluate('document.querySelectorAll(".category-card").length===6'), 'Six homepage categories');
check(await evaluate('document.querySelectorAll(".products-section").length===6'), 'Six homepage product sections');
check(await evaluate('document.querySelectorAll("h1").length===1'), 'One homepage H1');
check(await evaluate('document.querySelectorAll("[data-slide]").length===3'), 'Three hero slides');
await evaluate('document.querySelector("[data-pause]").click();document.querySelector("[data-next]").click()');
check(await evaluate('!document.querySelectorAll("[data-slide]")[1].hidden'), 'Slider next control');
await evaluate('document.querySelector("[data-prev]").click()');
check(await evaluate('!document.querySelectorAll("[data-slide]")[0].hidden'), 'Slider previous control');
await evaluate('document.querySelector("[data-open-search]").click()');
check(await evaluate('document.querySelector(".search-dialog").open && document.activeElement.name==="s"'), 'Search dialog focuses search input');
await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape'});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape'});await wait(100);
check(await evaluate('!document.querySelector(".search-dialog").open'), 'Escape closes search');
for (const width of [1440,1024,768,390,320]) {
 await visit('/',width);
 check(await evaluate('document.documentElement.scrollWidth<=innerWidth'),`Homepage no horizontal overflow at ${width}px`);
 const broken = await evaluate('[...document.images].filter(img=>!img.complete||img.naturalWidth===0).filter(img=>img.loading!=="lazy").map(img=>img.src)');check(broken.length===0,`Hero image loaded at ${width}px`);
 if(width===1440||width===390)await fs.writeFile(`${output}/home-${width}.png`,Buffer.from((await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false})).data,'base64'));
}
await evaluate('document.querySelector(".menu-toggle").click()');check(await evaluate('document.querySelector(".primary-nav").classList.contains("is-open")'),'Mobile menu opens');
await evaluate('document.querySelector(".submenu-toggle").click()');check(await evaluate('document.querySelector(".submenu-toggle").getAttribute("aria-expanded")==="true"'),'Mobile submenu opens');
await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape'});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape'});await wait(100);
for(const path of ['/hat-giong/','/danh-muc/rau-mam/','/hat-giong/demo-01-01/','/gioi-thieu/','/lien-he/','/?s=c%E1%BA%A3i&post_type=seed_product']) {
 for(const width of [1440,1024,768,390,320]) {await visit(path,width);check(await evaluate('document.documentElement.scrollWidth<=innerWidth'),`${path} no overflow at ${width}px`);check(await evaluate('document.querySelectorAll("h1").length===1'),`${path} has one H1`);}
}
await visit('/hat-giong/');check(await evaluate('document.querySelectorAll(".catalog-content .product-card").length===12'),'Archive has 12 products');
check(await evaluate('document.querySelectorAll(".pagination a").length>=4'),'Archive has pagination');
await visit('/hat-giong/page/2/');check(await evaluate('document.querySelectorAll(".catalog-content .product-card").length===12'),'Second archive page has 12 products');
await visit('/danh-muc/rau-mam/',390);check(await evaluate('document.querySelectorAll(".catalog-content .product-card").length===6'),'Taxonomy contains six matching products');
await evaluate('document.querySelector(".filter-open").click()');check(await evaluate('document.querySelector(".catalog-sidebar").classList.contains("is-open")'),'Mobile filter opens');
await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape'});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape'});await wait(100);check(await evaluate('!document.querySelector(".catalog-sidebar").classList.contains("is-open")'),'Escape closes filter');
await visit('/?s=zzzz-nothing&post_type=seed_product');check(await evaluate('!!document.querySelector(".empty-state")'),'Empty search state');
await visit('/?s=%3Cscript%3Ewindow.__xss%3Dtrue%3C%2Fscript%3E&post_type=seed_product');check(await evaluate('!window.__xss'),'Search query escaped');
await visit('/hat-giong/demo-01-01/');check(await evaluate('![...document.querySelectorAll(".product-grid .product-card a")].some(a=>a.href===location.href)'),'Related cards exclude current product');
await evaluate('document.querySelector("[data-gallery-main]").click()');check(await evaluate('document.querySelector(".image-dialog").open'),'Product image dialog opens');
await visit('/lien-he/');check(await evaluate('!document.querySelector("iframe") && !document.querySelector("a[href^=tel]")'),'No invented contact or map');
check(errors.length===0,`No browser exceptions or failed requests: ${JSON.stringify(errors)}`);
socket.close();console.log(`Screenshots: ${output}`);
