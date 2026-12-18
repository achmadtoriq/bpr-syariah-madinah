const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const timers = new Map();
let nextTimer = 0;
const requests = [];
const context = {
    URL, AbortController,
    setTimeout(fn) { timers.set(++nextTimer, fn); return nextTimer; },
    clearTimeout(id) { timers.delete(id); },
    window: {location:{origin:'https://example.test',assign(){}},history:{replaceState(...args){context.lastUrl=args[2];}}},
    fetch(url, options) { return new Promise((resolve, reject) => requests.push({url,options,resolve,reject})); },
};
vm.createContext(context);
vm.runInContext(fs.readFileSync('public/assets/js/inbox-search.js','utf8'),context);
const app = context.inboxLiveSearch('', 'https://example.test/inbox?page=9');
app.$refs = {inboxResults:{innerHTML:'original'}, searchInput:{focus(){}}};
app.selectedEmails = [99];
const reply = (request, html, ids, total) => request.resolve({ok:true,status:200,redirected:false,json:async()=>({html,ids,total})});
(async()=>{
    app.searchTerm='k'; app.queueSearch();
    app.searchTerm='ke'; app.queueSearch();
    app.searchTerm='kent'; app.queueSearch();
    assert.equal(timers.size,1);
    const timer=[...timers.values()][0]; timers.clear();
    const first=timer();
    assert.equal(requests.length,1);
    assert.equal(new URL(requests[0].url).searchParams.get('q'),'kent');
    assert.equal(new URL(requests[0].url).searchParams.has('page'),false);
    app.searchTerm='deposito';
    const second=app.searchInbox();
    assert.equal(requests[0].options.signal.aborted,true);
    reply(requests[1],'new-results',[2],1); await second;
    reply(requests[0],'stale-results',[1],1); await first;
    assert.equal(app.$refs.inboxResults.innerHTML,'new-results');
    assert.equal(app.selectedEmails.length,0);
    assert.equal(context.lastUrl,'/inbox?q=deposito');
    const reset=app.resetSearch();
    assert.equal(new URL(requests[2].url).searchParams.has('q'),false);
    reply(requests[2],'all-results',[1,2],2); await reset;
    const failed=app.searchInbox();
    requests[3].reject(new Error('offline')); await failed;
    assert.equal(app.$refs.inboxResults.innerHTML,'all-results');
    assert.match(app.searchError,/belum berhasil/);
    assert.equal(app.searching,false);
    app.disposeSearch();
    console.log('PASS: debounce, pencarian seluruh data, pembatalan respons lama, reset, dan kegagalan koneksi.');
})().catch(error=>{console.error(error);process.exitCode=1;});
