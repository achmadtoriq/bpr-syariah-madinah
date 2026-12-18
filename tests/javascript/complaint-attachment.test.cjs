const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const MB = 1024 * 1024;
function setup({outputSize = 200000, width = 3000, height = 2000} = {}) {
    const elements = {};
    for (const id of ['complaint-attachment', 'complaint-attachment-preview', 'complaint-attachment-image', 'complaint-attachment-name', 'complaint-file-status', 'complaint-attachment-remove']) {
        elements[id] = {hidden:true, textContent:'', files:[], handlers:{}, attrs:{}, value:'',
            addEventListener(event, fn){this.handlers[event] = fn;},
            setCustomValidity(value){this.validityMessage = value;},
            setAttribute(key,value){this.attrs[key] = value;},
            removeAttribute(key){delete this.attrs[key];}, focus(){}};
    }
    const canvas = {getContext:()=>({fillRect(){},drawImage(){}}),toBlob(fn,type,quality){canvas.quality = quality; fn({size:outputSize,type});}};
    const context = {
        document:{getElementById:id=>elements[id],createElement:()=>canvas},
        window:{addEventListener(){}},
        URL:{createObjectURL:()=> 'blob:local-preview',revokeObjectURL(){}},
        Image:class{naturalWidth=width;naturalHeight=height;set src(value){this.onload();}},
        File:class{constructor(parts,name,options){Object.assign(this,options);this.name=name;this.size=parts[0].size;}},
        DataTransfer:class{files=[];items={add:file=>this.files.push(file)};},
    };
    vm.runInNewContext(fs.readFileSync('public/assets/js/complaint-attachment.js','utf8'),context);
    return {elements,canvas,input:elements['complaint-attachment'],status:elements['complaint-file-status'],preview:elements['complaint-attachment-preview']};
}
(async () => {
    const s = setup();
    s.input.files = [{name:'bukti.png',type:'image/png',size:4*MB}];
    await s.input.handlers.change();
    assert.equal(s.input.files[0].type,'image/jpeg');
    assert.equal(s.input.files[0].name,'bukti.jpg');
    assert.equal(s.input.files[0].size,200000);
    assert.equal(s.canvas.width,1920);
    assert.equal(s.canvas.height,1280);
    assert.equal(s.input.validityMessage,'');
    assert.equal(s.elements['complaint-attachment-image'].hidden,false);
    assert.equal(s.preview.hidden,false);
    for (const file of [{name:'besar.jpg',type:'image/jpeg',size:6*MB},{name:'virus.svg',type:'image/svg+xml',size:100}]) {
        s.input.files=[file]; await s.input.handlers.change();
        assert(s.input.validityMessage);
        assert.equal(s.elements['complaint-attachment-image'].hidden,true);
    }
    const pdf={name:'bukti.pdf',type:'application/pdf',size:4*MB};
    s.input.files=[pdf]; await s.input.handlers.change();
    assert.equal(s.input.files[0],pdf);
    assert.equal(s.input.validityMessage,'');
    assert.equal(s.elements['complaint-attachment-image'].hidden,true);
    const large=setup({outputSize:2*MB});large.input.files=[{name:'bukti.jpg',type:'image/jpeg',size:3*MB}];
    await large.input.handlers.change();assert(large.input.validityMessage.includes('1 MB'));
    const resolution=setup({width:6000,height:5000});resolution.input.files=[{name:'bukti.jpg',type:'image/jpeg',size:MB}];
    await resolution.input.handlers.change();assert(resolution.input.validityMessage.includes('24 megapiksel'));
    s.input.files=[];await s.elements['complaint-attachment-remove'].handlers.click();
    assert.equal(s.preview.hidden,true);assert.equal(s.input.validityMessage,'');assert.equal(s.status.textContent,'');
    console.log('PASS: kompresi, resize, preview, PDF, batas ukuran/resolusi, penolakan format, dan hapus berkas.');
})().catch(error=>{console.error(error);process.exitCode=1;});
