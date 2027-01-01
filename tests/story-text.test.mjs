import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { StoryText } from '../frontend/src/components/ui/StoryText.ts';

const { renderToStaticMarkup } = createRequire(new URL('../frontend/package.json', import.meta.url))('react-dom/server');
const render = content => renderToStaticMarkup(StoryText({ content }));

test('studio stories keep plain text, escaped entities and paragraph structure', () => {
  assert.match(render('First line\nA < B'), /First line\nA &lt; B/);
  assert.equal(render('<p>Art &amp; <em>design</em></p><h1>Build</h1>'),
    '<div class="story-text"><p>Art &amp; <em>design</em></p><h2>Build</h2></div>');
  assert.equal(render(null), '');
});

test('story markup keeps safe links and text without active content or copied attributes', () => {
  const html = render('<p style="color:red">Hello<script>bad()</script><a href="/work" onclick="bad()">Work</a><a href="javascript:bad()">Text</a></p>');
  assert.equal(html, '<div class="story-text"><p>Hello<a href="/work">Work</a>Text</p></div>');
});
