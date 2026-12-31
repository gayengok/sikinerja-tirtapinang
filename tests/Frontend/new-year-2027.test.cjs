const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const code = fs.readFileSync(path.join(__dirname,'../../public/js/new-year-2027.js'),'utf8');
const min = 60 * 1000;
function run({splash=false, eligible=true, login=false, preview=false, referrer='', navType='navigate', start='2027-01-05T01:00:00Z'}={}) {
    let now=Date.parse(start), active=splash, timer, delay, visits=0, cleared=false;
    class Clock extends Date { static now(){return now;} }
    const events={}, buttonEvents={}, windowEvents={};
    const popup={dataset:{login:login?'1':'0',preview:preview?'1':'0'},open:false,showModal(){this.open=true;visits++},close(){this.open=false;events.close?.()},querySelector(){return {addEventListener:(event,fn)=>buttonEvents[event]=fn}},addEventListener:(event,fn)=>events[event]=fn};
    const document={getElementById:()=>eligible?popup:null,documentElement:{classList:{contains:()=>active}},referrer,visibilityState:'visible',addEventListener:(event,fn)=>events[event]=fn};
    const window={location:{origin:'https://app.test'},performance:{getEntriesByType:()=>[{type:navType}]},addEventListener:(event,fn)=>windowEvents[event]=fn};
    vm.runInNewContext(code,{document,window,Date:Clock,URL,setTimeout:(fn,ms)=>{timer=fn;delay=ms;return 1},clearTimeout:()=>cleared=true});
    return {popup,events,buttonEvents,windowEvents,visits:()=>visits,delay:()=>delay,cleared:()=>cleared,
        finishSplash(){active=false;events['sikinerja:splash-ended']?.();},
        expire(){timer?.();},advance(ms){now+=ms;},
        hide(){document.visibilityState='hidden';events.visibilitychange?.();},
        resume(){document.visibilityState='visible';events.visibilitychange?.();},
        blur(){windowEvents.blur?.();}, focus(){windowEvents.focus?.();}
    };
}
test('fresh login from same-origin waits for splash and closes in five seconds',()=>{
    const p=run({splash:true,login:true,referrer:'https://app.test/login'});
    assert.equal(p.visits(),0); p.finishSplash(); assert.equal(p.visits(),1);
    assert.equal(p.delay(),5000); p.expire(); assert.equal(p.popup.open,false);
});
test('reopening website without logout shows greeting every new launch',()=>{
    assert.equal(run().visits(),1);assert.equal(run().visits(),1);
    assert.equal(run({referrer:'https://external.test/'}).visits(),1);
});
test('normal internal page changes, refresh and back/forward never cause initial greeting',()=>{
    assert.equal(run({referrer:'https://app.test/pegawai/dashboard'}).visits(),0);
    assert.equal(run({navType:'reload'}).visits(),0);
    assert.equal(run({navType:'back_forward'}).visits(),0);
    assert.equal(run({eligible:false}).visits(),0);
});
test('X and quick background switches do not replay greeting',()=>{
    const p=run();p.buttonEvents.click();assert.equal(p.popup.open,false);assert.equal(p.cleared(),true);
    p.hide();p.advance(2*min);p.resume();assert.equal(p.visits(),1);
    p.blur();p.advance(1*min);p.focus();assert.equal(p.visits(),1);
});
test('morning to afternoon in same tab resumes greeting even after navigating internally',()=>{
    const p=run({referrer:'https://app.test/pegawai/dashboard'});assert.equal(p.visits(),0);
    p.hide();p.blur();p.advance(7*60*min);p.resume();p.focus();
    assert.equal(p.visits(),1);assert.equal(p.delay(),5000);p.expire();
    p.blur();p.advance(30*min);p.focus();assert.equal(p.visits(),2);
});
test('back-forward cache only reopens after long absence',()=>{
    const p=run();p.windowEvents.pagehide();p.advance(2*min);p.windowEvents.pageshow({persisted:true});
    assert.equal(p.popup.open,false);assert.equal(p.visits(),1);
    p.windowEvents.pagehide();p.advance(40*min);p.windowEvents.pageshow({persisted:true});
    assert.equal(p.visits(),2);
});
test('WIB date expiry also blocks a page left open overnight',()=>{
    const p=run({start:'2027-01-10T16:50:00Z'});assert.equal(p.visits(),1);
    p.hide();p.advance(40*min);p.resume();assert.equal(p.visits(),1);
    assert.equal(run({start:'2027-01-11T00:00:00Z'}).visits(),0);
    assert.equal(run({start:'2027-01-11T00:00:00Z',preview:true}).visits(),1);
});
