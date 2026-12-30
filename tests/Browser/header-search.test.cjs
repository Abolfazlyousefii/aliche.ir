const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup() {
  class Element {
    constructor() { this.listeners = {}; this.children = []; this.hidden = true; this.value = ''; this.classList = {add(){}, remove(){}}; }
    addEventListener(name, callback) { this.listeners[name] = callback; }
    setAttribute() {}
    contains() { return false; }
    appendChild(child) { if (child.fragment) this.children.push(...child.children); else this.children.push(child); }
    set innerHTML(value) { this.children = []; this.html = value; }
    get innerHTML() { return this.html; }
    focus() {}
  }
  const elements = Object.fromEntries(['.search-trigger','#headerSearchPanel','#siteSearchInput','.header-search-results','.header-search-form'].map(key => [key,new Element()]));
  elements['.header-search-form'].action = 'https://example.test/search';
  const requests = []; const timers = new Map(); let timerId = 0;
  const context = {
    qs: selector => elements[selector], URL, AbortController,
    document: {addEventListener(){}, createElement: () => new Element(), createDocumentFragment: () => Object.assign(new Element(), {fragment:true})},
    window: {location:{href:'https://example.test/posts'}, setTimeout(fn){timers.set(++timerId,fn);return timerId;}, clearTimeout(id){timers.delete(id);}},
    fetch(url, options){return new Promise((resolve,reject)=>requests.push({url:String(url),options,resolve,reject}));}
  };
  const source = fs.readFileSync(process.argv[2] || 'work/phase2/source/public_html/assets/js/main.js','utf8');
  const marker = source.includes('  // Bootstrap Collapse') ? '  // Bootstrap Collapse' : '  // Top navigation dropdowns';
  vm.runInNewContext(source.slice(source.indexOf('  // Header search'),source.indexOf(marker)),context);
  const input = elements['#siteSearchInput']; const results = elements['.header-search-results'];
  const type = value => {input.value = value; input.listeners.input(); for (const [id,fn] of [...timers]) {timers.delete(id);fn();}};
  const flush = async () => {for(let i=0;i<8;i++) await Promise.resolve();};
  return {elements,input,results,requests,type,flush};
}

test('Enter lets the real search form submit to the content search page', () => {
  const app = setup(); app.input.value = 'مشاغل'; let prevented = false;
  app.elements['.header-search-form'].listeners.submit?.({preventDefault(){prevented=true;}});
  assert.equal(prevented,false);
});

test('typing finds published news and renders titles as text', async () => {
  const app=setup(); app.type('مشاغل'); assert.equal(app.requests.length,1);
  assert.equal(new URL(app.requests[0].url).searchParams.get('q'),'مشاغل');
  app.requests[0].resolve({ok:true,json:async()=>({items:[{title:'مشاغل <img onerror=alert(1)>',type:'اخبار',url:'https://example.test/news/mobile'}]})});
  await app.flush();
  const link = app.results.children.find(child=>child.href==='https://example.test/news/mobile');
  assert.ok(link); assert.equal(link.children[0].textContent,'مشاغل <img onerror=alert(1)>');
  assert.equal(link.children[0].innerHTML,undefined);
});

test('a late response cannot replace results for the newest query', async () => {
  const app=setup(); app.type('قدیمی'); app.type('جدید'); assert.equal(app.requests.length,2);
  app.requests[1].resolve({ok:true,json:async()=>({items:[{title:'جدید',type:'اخبار',url:'https://example.test/news/new'}]})}); await app.flush();
  app.requests[0].resolve({ok:true,json:async()=>({items:[{title:'قدیمی',type:'اخبار',url:'https://example.test/news/old'}]})}); await app.flush();
  assert.ok(app.results.children.some(child=>child.href==='https://example.test/news/new'));
  assert.ok(!app.results.children.some(child=>child.href==='https://example.test/news/old'));
});

test('a network failure retains a usable link to the full search page', async () => {
  const app=setup(); app.type('مشاغل'); assert.equal(app.requests.length,1);
  app.requests[0].reject(new Error('offline')); await app.flush();
  assert.ok(app.results.children.some(child=>child.href==='https://example.test/search?q=%D9%85%D8%B4%D8%A7%D8%BA%D9%84'));
});

test('contact stays available even when eight content suggestions match', async () => {
  const app=setup(); app.type('تلفن');
  app.requests[0].resolve({ok:true,json:async()=>({items:Array.from({length:8},(_,i)=>({title:'تلفن '+i,type:'اخبار',url:'https://example.test/news/'+i}))})});
  await app.flush();
  assert.ok(app.results.children.some(child=>child.href==='https://example.test/contact'));
});
