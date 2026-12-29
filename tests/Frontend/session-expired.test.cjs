const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const script = fs.readFileSync(path.join(__dirname, '../../public/js/animated-errors.js'), 'utf8');

function run() {
    let time = 0, tick, cleared = false;
    const redirected = [], events = {};
    const login = { href: 'https://app.test/', addEventListener: (name, fn) => events[name] = fn };
    const seconds = { textContent: '5' };
    const document = { getElementById: id => id === 'expiredLogin' ? login : seconds };
    const window = {location: {replace: url => redirected.push(url)}, addEventListener: (name, fn) => events[name] = fn};
    vm.runInNewContext(script, {document, window, Date: {now: () => time},
        setInterval: fn => { tick = fn; return 1; }, clearInterval: () => { cleared = true; }});
    return { redirected, seconds, events, advance: ms => { time += ms; if (!cleared) tick(); } };
}
test('after five seconds open fresh login with replace instead of reloading a POST', () => {
    const page = run();
    page.advance(2000);
    assert.equal(page.seconds.textContent, 3);
    assert.deepEqual(page.redirected, []);
    page.advance(3000);
    assert.deepEqual(page.redirected, ['https://app.test/']);
    page.advance(5000);
    assert.equal(page.redirected.length, 1);
});
test('manual login immediately navigates and cancels timer', () => {
    const page = run();
    let prevented = false;
    page.events.click({preventDefault: () => { prevented = true; }});
    assert(prevented);
    assert.deepEqual(page.redirected, ['https://app.test/']);
    page.advance(5000);
    assert.equal(page.redirected.length, 1);
});
