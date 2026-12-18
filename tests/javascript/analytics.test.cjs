const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync('public/assets/js/analytics.js', 'utf8');

class Element {
    constructor(tag, parent = null, data = {}) { this.tag = tag; this.parent = parent; this.dataset = data; }
    matches(selector) { return selector.split(',').map(s => s.trim()).includes(this.tag); }
    closest(selector) {
        for (let e = this; e; e = e.parent) {
            if ((selector === 'button' && e.tag === 'button')
                || (selector === 'a[href]' && e.tag === 'a' && e.href)
                || (selector === '[data-analytics-calculator]' && e.dataset.analyticsCalculator)
                || (selector === '[data-analytics-contact]' && e.dataset.analyticsContact)) return e;
        }
        return null;
    }
}
function setup(host = 'bprsmadinahlamongan.co.id') {
    const listeners = {};
    const scripts = [];
    const document = {
        title: 'Tabungan Syariah',
        referrer: 'https://example.com/search?email=private@example.com',
        currentScript: { dataset: { measurementId: 'G-SFW0V8Q25M', pageUrl: 'https://bprsmadinahlamongan.co.id/tabungan?phone=081234#secret' } },
        addEventListener: (type, fn) => { listeners[type] = fn; },
        createElement: () => ({}),
        head: { appendChild: tag => scripts.push(tag) },
    };
    const window = { location: { hostname: host, href: 'https://' + host + '/tabungan?phone=081234' } };
    const context = vm.createContext({ window, document, Element, URL, Date, Set, encodeURIComponent });
    vm.runInContext(source, context);
    return { listeners, scripts, window, context, events: () => (window.dataLayer || []).map(args => Array.from(args)).filter(args => args[0] === 'event') };
}
const app = setup();
assert.equal(app.scripts.length, 1);
assert.equal(app.events().filter(e => e[1] === 'page_view').length, 1);
assert.equal(app.events()[0][2].page_location, 'https://bprsmadinahlamongan.co.id/tabungan');
assert.equal(app.events()[0][2].page_referrer, 'https://example.com');
for (const [href, eventName] of [
    ['https://wa.me/6282229995259?text=Nama%20Rahasia%2008123456', 'whatsapp_click'],
    ['tel:0322314999', 'phone_click'],
    ['https://maps.google.com/?q=Alamat', 'directions_click'],
]) {
    const a = new Element('a'); a.href = href;
    app.listeners.click({ target: new Element('i', a) });
    assert.equal(app.events().at(-1)[1], eventName);
}
app.listeners.click({ target: new Element('button', null, { analyticsContact: 'whatsapp' }) });
assert.equal(app.events().at(-1)[1], 'whatsapp_click');
const calculator = new Element('div', null, { analyticsCalculator: 'deposito' });
const input = new Element('input', calculator); input.value = '50000000';
app.listeners.change({ target: input });
app.listeners.change({ target: input });
app.listeners.click({ target: new Element('button', calculator) });
assert.equal(app.events().filter(e => e[1] === 'calculator_use').length, 1);
const parameters = JSON.stringify(app.window.dataLayer.map(args => Array.from(args)));
for (const privateValue of ['private@example.com', '081234', 'Rahasia', '50000000', 'link_url', 'link_text']) assert(!parameters.includes(privateValue), privateValue);
vm.runInContext(source, app.context);
assert.equal(app.scripts.length, 1);
assert.equal(setup('localhost').scripts.length, 0);
console.log('PASS: page view tunggal; klik kontak; kalkulator sekali per jenis; parameter URL dan input tidak dikirim; localhost diabaikan.');
