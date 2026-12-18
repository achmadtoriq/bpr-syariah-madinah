const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
function setup() {
 const field={name:'csrf_test_name',value:'old-token'};
 const button={disabled:false,innerHTML:'Kirim pengaduan'};
 const loading={open:false,handlers:{},showModal(){this.open=true;},close(){this.open=false;},addEventListener(event,handler){this.handlers[event]=handler;}};
 const windowHandlers={};
 const notice={hidden:true,textContent:'',scrollIntoView(){}};
 const form={dataset:{},action:'https://example.test/pengaduan',querySelector:()=>button,querySelectorAll:()=>[field],setAttribute(){},removeAttribute(){},addEventListener(type,callback){this.handler=callback;}};
 const state={field,button,notice,form,loading,windowHandlers,sends:0,requests:[]};
 const context={URL,window:{location:{href:form.action},addEventListener(event,handler){windowHandlers[event]=handler;}},document:{getElementById:id=>id==='complaint-form'?form:(id==='complaint-submit-error'?notice:(id==='complaint-loading'?loading:null))},HTMLFormElement:{prototype:{submit(){state.sends++;}}},fetch(url,options){return new Promise((resolve,reject)=>state.requests.push({url,options,resolve,reject}));}};
 vm.createContext(context);vm.runInContext(fs.readFileSync('public/assets/js/complaint-form.js','utf8'),context);
 return state;
}
(async()=>{
 const s=setup(),event={preventDefault(){}};
 const first=s.form.handler(event),second=s.form.handler(event);
 assert.equal(s.requests.length,1);
 assert.equal(s.button.disabled,true);
 assert.equal(s.loading.open,true);assert.equal(s.button.textContent,'Mengirim…');
 let cancelled=false;s.loading.handlers.cancel({preventDefault(){cancelled=true;}});assert(cancelled);
 assert.equal(s.requests[0].url.pathname,'/pengaduan/csrf');
 assert.equal(s.requests[0].options.credentials,'same-origin');
 assert.equal(s.requests[0].options.cache,'no-store');
 s.requests[0].resolve({ok:true,json:async()=>({name:'csrf_test_name',hash:'fresh-token'})});
 await first;await second;
 assert.equal(s.field.value,'fresh-token');assert.equal(s.sends,1);
 assert.equal(s.loading.open,true);
 s.windowHandlers.pageshow();assert.equal(s.loading.open,false);assert.equal(s.button.disabled,false);assert.equal(s.button.innerHTML,'Kirim pengaduan');
 const failed=setup(),pending=failed.form.handler(event);
 failed.requests[0].reject(new Error('offline'));await pending;
 assert.equal(failed.sends,0);assert.equal(failed.field.value,'old-token');
 assert.equal(failed.button.disabled,false);assert.equal(failed.notice.hidden,false);
 assert.equal(failed.loading.open,false);assert.equal(failed.button.innerHTML,'Kirim pengaduan');
 console.log('PASS: token diperbarui sebelum kirim, klik ganda dicegah, dan koneksi gagal mempertahankan formulir.');
})().catch(e=>{console.error(e);process.exitCode=1;});
