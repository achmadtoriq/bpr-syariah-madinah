const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const button = {disabled:false,innerHTML:'<svg></svg>Simpan pembaruan'};
const form = {handlers:{},attrs:{},querySelector:()=>button,
    addEventListener(event,handler){this.handlers[event]=handler;},
    setAttribute(name,value){this.attrs[name]=value;},removeAttribute(name){delete this.attrs[name];}};
const loading = {open:false,handlers:{},addEventListener(event,handler){this.handlers[event]=handler;},
    showModal(){this.open=true;},close(){this.open=false;}};
const windowHandlers = {};
vm.runInNewContext(fs.readFileSync('public/assets/js/complaint-update.js','utf8'),{
    document:{getElementById:id=>id==='complaint-update-form'?form:loading},
    window:{addEventListener:(event,handler)=>windowHandlers[event]=handler},
});
let blocked = 0;
const event = {preventDefault(){blocked++;}};
form.handlers.submit(event);
assert.equal(blocked,0); // First POST retains native multipart/CSRF behavior.
assert.equal(button.disabled,true);
assert.equal(button.textContent,'Menyimpan…');
assert.equal(form.attrs['aria-busy'],'true');
assert.equal(loading.open,true);
form.handlers.submit(event);assert.equal(blocked,1);
loading.handlers.cancel(event);assert.equal(blocked,2);assert.equal(loading.open,true);
windowHandlers.pageshow();
assert.equal(button.disabled,false);assert.equal(button.innerHTML,'<svg></svg>Simpan pembaruan');
assert.equal(loading.open,false);assert.equal(form.attrs['aria-busy'],undefined);
form.handlers.submit(event);assert.equal(blocked,2);assert.equal(loading.open,true);
console.log('PASS: loading simpan, POST normal, blokir klik ganda/Escape, dan pulih saat kembali ke halaman.');
