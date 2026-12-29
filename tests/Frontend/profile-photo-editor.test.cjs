const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const mod = {exports:{}};
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../../public/js/profile-photo-editor.js'),'utf8'),{module:mod});
const geometry = (...args) => ({...mod.exports.geometry(...args)});
test('portrait and landscape cover the square without leaving a gap', () => {
    assert.deepEqual(geometry(1200,600,1,0,0), {w:1024,h:512,x:0,y:0});
    assert.deepEqual(geometry(600,1200,1,0,0), {w:512,h:1024,x:0,y:0});
});
test('drag stays within the bounds of the photo', () => {
    const g=geometry(1200,600,1,10000,-10000);
    assert.equal(g.x,256);
    assert.equal(Math.abs(g.y),0);
});
test('zoom expands drag allowance while preserving a square crop', () => {
    const g=geometry(512,512,3,10000,-10000);
    assert.deepEqual(g,{w:1536,h:1536,x:512,y:-512});
});
