// Run from the repository root. --staged reads the Git index, never unstaged edits.
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { posix } from 'node:path';
const { dirname, join } = posix;
import { pathToFileURL } from 'node:url';

const plans = ['MASTER-PLAN-EN.md', 'MASTER-PLAN-ROMAN-URDU.md'];
const baseline = ['M00', ...[8, 6, 7, 6, 6, 4, 9, 5].flatMap((count, group) =>
  Array.from({ length: count }, (_, i) => `P${group}.${i + 1}`))];

baseline.splice(baseline.indexOf("P0.7"), 0, "P0.6A");

function parse(source, language, historical = false) {
  const version = source.match(/^Version (\d+\.\d+)$/m)?.[1];
  assert.ok(version, 'Missing plan version');
  const sections = new Map();
  const phases = [];
  const [intro, ...parts] = source.split(/^## (?=(?:M00|P\d+) — )/m);
  sections.set('intro', intro);
  for (const part of parts) {
    const [heading, ...items] = part.split(/^### /m);
    const group = heading.split(' ')[0];
    assert.ok(items.length, `Empty milestone ${group}`);
    sections.set('heading ' + group, heading);
    for (const item of items) {
      const match = item.match(/^(M00|P\d+\.\d+[A-Z]?) \[(planned|active|blocked|done)\] (.+)$/m);
      assert.ok(match, 'Invalid phase heading ' + item.split('\n')[0]);
      const [, id, status, title] = match;
      assert.equal(id.split('.')[0], group, 'Wrong milestone for ' + id);
      assert.ok(!sections.has(id), 'Duplicate ' + id);
      assert.ok(item.includes(language ? '**Jaanch** — ' : '**Acceptance** — '), 'Missing test for ' + id);
      sections.set(id, item.trim());
      phases.push({ group, id, status, title });
    }
  }
  if (!historical) assert.deepEqual(phases.map(p => p.id).filter(id => baseline.includes(id)), baseline, 'Baseline phase missing or reordered');
  return { version, sections, phases };
}

export function checkPlans(read, previous) {
  const [en, ur] = plans.map((file, i) => parse(read(file), i));
  assert.equal(en.version, ur.version, 'Version mismatch');
  const outline = plan => plan.phases.map(({ group, id, status }) => [group, id, status]);
  assert.deepEqual(outline(en), outline(ur), 'Phase order or status mismatch');
  if (previous) {
    const changes = [en, ur].map((plan, i) => {
      const before = previous(plans[i]);
      const old = before ? parse(before, i, true).sections : new Map();
      return [...new Set([...old.keys(), ...plan.sections.keys()])]
        .filter(key => old.get(key) !== plan.sections.get(key)).sort();
    });
    assert.deepEqual(changes[0], changes[1], 'Edit corresponding sections in both languages');
  }
  const roadmap = read('ROADMAP.md');
  const files = [...plans, 'ROADMAP.md', 'DECISIONS.md', 'CHANGELOG.md', 'STATE.md'];
  for (const group of new Set(en.phases.map(p => p.group))) {
    const name = `phases/${group}.md`;
    files.push(name);
    const rows = en.phases.flatMap(({ group: key, id, title, status }, i) =>
      key === group ? [`- [${status === 'done' ? 'x' : ' '}] **${id}** ${title} / ${ur.phases[i].title}`] : []);
    assert.deepEqual(read(name).split('\n').filter(line => line.startsWith('- [')), rows, name + ' out of sync');
    const count = rows.filter(row => row.startsWith('- [x]')).length;
    const line = roadmap.split('\n').find(row => row.startsWith(`| [${group}](${name}) |`));
    assert.ok(line?.endsWith(`| ${count}/${rows.length} |`), group + ' roadmap count mismatch');
  }
  for (const file of files) {
    for (const [, link] of read(file).matchAll(/\]\(([^:#)]+\.md)\)/g)) {
      assert.ok(read(join(dirname(file), link)), 'Broken planning link ' + link);
    }
  }
  return en.phases.length;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const git = (...args) => execFileSync('git', args, { encoding: 'utf8' });
  const staged = process.argv.includes('--staged');
  const read = file => staged ? git('show', ':' + join('.planning', file)) : readFileSync('.planning/' + file, 'utf8');
  const tracked = git('ls-tree', '--name-only', 'HEAD:.planning').split('\n');
  const previous = file => tracked.includes(file) ? git('show', 'HEAD:.planning/' + file) : '';
  const count = checkPlans(read, previous);
  console.log(`PASS ${count} phases, bilingual structure, changed sections, checklists, counts and links`);
}
