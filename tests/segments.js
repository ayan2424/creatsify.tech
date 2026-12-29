const assert = require('node:assert/strict');
const estimate = require('../frontend/src/desk/sms.js');
assert.equal(estimate('').segments,0);
assert.equal(estimate('a'.repeat(160)).segments,1);
assert.equal(estimate('^'.repeat(81)).segments,2);
assert.equal(estimate('ب'.repeat(70)).segments,1);
assert.equal(estimate('ب'.repeat(71)).segments,2);
assert.equal(estimate('𐐀'.repeat(36)).segments,2);
console.log('PASS GSM extension, UTF-16 and Urdu SMS estimates');
