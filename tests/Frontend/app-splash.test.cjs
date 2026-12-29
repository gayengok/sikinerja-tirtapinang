const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const code = fs.readFileSync(path.join(__dirname, '../../public/js/app-splash.js'), 'utf8');

function launch({type='navigate',referrer='',authenticated=true,authEvent='',reduced=false,hostname='app.test-prod',search='',raf=false}={}) {
    let counter = 0;
    const classes = new Set(), timers = new Map(), events = {}, frames = [], dispatched = [];
    const classList = {add:(...x)=>x.forEach(a=>classes.add(a)),remove:(...x)=>x.forEach(a=>classes.delete(a))};
    const performance = {getEntriesByType:()=>[{type}]};
    const window = {performance,matchMedia:()=>({matches:reduced}),addEventListener:(n,cb)=>{events['window:'+n]=cb;}};
    if (raf) window.requestAnimationFrame = cb => frames.push(cb);
    const document = {
        documentElement:{classList},
        currentScript:{dataset:{authenticated:authenticated?'1':'0',splashEvent:authEvent}},
        referrer,readyState:'loading',
        addEventListener:(n,cb)=>{events[n]=cb;},
        dispatchEvent:event=>dispatched.push(event.type)
    };
    vm.runInNewContext(code,{window,document,performance,location:{origin:'https://app.test',hostname,search},URL,URLSearchParams,Event:class { constructor(type){this.type=type;} },setTimeout:(cb,ms)=>{timers.set(++counter,{cb,ms});return counter;},clearTimeout:id=>timers.delete(id)});
    return {classes,timers,events,frames,dispatched,active:()=>classes.has('sikinerja-splash-active')};
}

test('authenticated direct/cold launch displays splash; ordinary guest launch does not',()=>{
    assert(launch().active());
    assert(!launch({authenticated:false}).active());
});
test('successful login and logout show the splash even on same-origin redirect',()=>{
    const referrer='https://app.test/';
    assert(launch({referrer,authEvent:'login'}).active());
    assert(launch({referrer,authenticated:false,authEvent:'logout'}).active());
    assert(!launch({referrer,authenticated:false,authEvent:'login'}).active());
    assert(!launch({referrer,authEvent:'logout'}).active());
});
test('internal navigation, reload and back/forward skip splash',()=>{
    assert(!launch({type:'reload',authEvent:'login'}).active());
    assert(!launch({type:'back_forward',authEvent:'logout',authenticated:false}).active());
    assert(!launch({referrer:'https://app.test/dashboard'}).active());
});
test('two paint frames precede 3.4 second greeting and 400ms exit',()=>{
    const boot=launch({raf:true});
    boot.events.DOMContentLoaded();
    assert(![...boot.timers.values()].some(x=>x.ms===3400));
    boot.frames.shift()();
    assert(![...boot.timers.values()].some(x=>x.ms===3400));
    boot.frames.shift()();
    [...boot.timers.values()].find(x=>x.ms===3400).cb();
    assert(boot.classes.has('sikinerja-splash-exit'));
    [...boot.timers.values()].find(x=>x.ms===400).cb();
    assert(!boot.active());
    assert.deepEqual(boot.dispatched,['sikinerja:splash-ended']);
});
test('slow loading is bounded, and cached page does not keep overlay',()=>{
    const boot=launch();
    [...boot.timers.values()].find(x=>x.ms===5000).cb();
    assert(boot.classes.has('sikinerja-splash-exit'));
    const cached=launch();
    cached.events['window:pagehide']();
    assert(!cached.active());
    assert.deepEqual(cached.dispatched,[]);
});
test('reduced motion preserves greeting but skips decorative exit',()=>{
    const boot=launch({reduced:true});
    boot.events.DOMContentLoaded();
    [...boot.timers.values()].find(x=>x.ms===3400).cb();
    assert(!boot.active());
});
test('local preview forces display on refresh; production cannot force it',()=>{
    const boot=launch({type:'reload',hostname:'127.0.0.1',search:'?splash_preview=1'});
    assert(boot.active());
    assert(boot.classes.has('sikinerja-splash-preview'));
    boot.events.DOMContentLoaded();
    [...boot.timers.values()].find(x=>x.ms===3400).cb();
    assert(boot.classes.has('sikinerja-splash-exit'));
    assert(!launch({type:'reload',hostname:'sikinerja.tirtapinang.id',search:'?splash_preview=1'}).active());
});
