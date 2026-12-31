const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const blade = fs.readFileSync(path.join(__dirname,'../../resources/views/pegawai/absensi/kalender-kerja.blade.php'),'utf8');
const base = {title:'Kamis', holiday:false, state:'excused', marker:'excused', schedule:'07:30–16:30 WIB', entry:'09:02:43 WIB', exit:null, note:'Internal note'};
const days = {
    izin:{...base,label:'Izin',leave_name:'Izin',description:'Keperluan keluarga'},
    cuti:{...base,label:'Cuti',leave_name:'Cuti Tahunan',description:'Cuti resmi: 123'},
    sakit:{...base,label:'Cuti',leave_name:'Cuti Sakit',description:'Cuti resmi: 456'},
    normal:{...base,label:'Absen lengkap',state:'complete',marker:'complete',exit:'16:30 WIB'},
};
function run() {
    const elements = new Map();
    function el() {
        return {hidden:false,textContent:'',children:[],events:{},classList:{toggle(){}},
            addEventListener(k,fn){this.events[k]=fn},querySelector(){return el()},querySelectorAll(){return [el()]},
            showModal(){},close(){},append(x){this.children.push(x)},replaceChildren(){this.children=[]}};
    }
    const buttons = Object.keys(days).map(k=>Object.assign(el(),{dataset:{calendarDate:k}}));
    const summaryButton = Object.assign(el(),{dataset:{summary:'excused'}});
    const document={getElementById(id){if(!elements.has(id))elements.set(id,el());return elements.get(id)},
        querySelector:()=>el(),querySelectorAll:sel=>sel==='[data-calendar-date]'?buttons:[summaryButton],createElement:()=>el()};
    const js = blade.match(/<script>\s*([\s\S]*?)<\/script>/)[1]
        .replace('@json($days)',JSON.stringify(days)).replace('@json($summary)',JSON.stringify({excused:[days.izin,days.cuti,days.sakit]}));
    vm.runInNewContext(js,{document});
    return {get:id=>document.getElementById(id),click:k=>buttons.find(b=>b.dataset.calendarDate===k).events.click(),summary:()=>summaryButton.events.click()};
}
test('izin shows reason without schedule or attendance times; normal restores them',()=>{
    const p=run();p.click('izin');
    assert.equal(p.get('workCalendarPunchSection').hidden,true);
    assert.equal(p.get('workCalendarScheduleSection').hidden,true);
    assert.equal(p.get('workCalendarDetailEntry').textContent,'');
    assert.equal(p.get('workCalendarReasonSection').hidden,false);
    assert.equal(p.get('workCalendarDetailReason').textContent,'Keperluan keluarga');
    p.click('normal');
    assert.equal(p.get('workCalendarReasonSection').hidden,true);
    assert.equal(p.get('workCalendarDetailReason').textContent,'');
    assert.equal(p.get('workCalendarPunchSection').hidden,false);
    assert.equal(p.get('workCalendarDetailExit').textContent,'16:30 WIB');
});
test('cuti shows only leave type without official reference or punch times',()=>{
    const p=run();for(const [k,label] of [['cuti','Cuti Tahunan'],['sakit','Cuti Sakit']]){
        p.click(k);assert.equal(p.get('workCalendarDetailStatus').textContent,label);
        assert.equal(p.get('workCalendarPunchSection').hidden,true);
        assert.equal(p.get('workCalendarScheduleSection').hidden,true);
        assert.equal(p.get('workCalendarReasonSection').hidden,true);
        assert.equal(p.get('workCalendarDetailNote').textContent,'');
    }
});
test('monthly leave list has reason for izin and only leave name for cuti',()=>{
    const p=run();p.summary();const items=p.get('workCalendarSummaryList').children;
    assert.deepEqual(items[0].children.map(x=>x.textContent),['Kamis','Izin','Keperluan keluarga']);
    assert.deepEqual(items[1].children.map(x=>x.textContent),['Kamis','Cuti Tahunan']);
    assert.deepEqual(items[2].children.map(x=>x.textContent),['Kamis','Cuti Sakit']);
});
