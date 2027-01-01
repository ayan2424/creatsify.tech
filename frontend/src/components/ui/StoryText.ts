import { createElement, Fragment, type ReactNode } from 'react';
import { parseFragment, type DefaultTreeAdapterMap } from 'parse5';

type Child = DefaultTreeAdapterMap['childNode'];
const allowed = new Set(['p', 'h2', 'h3', 'h4', 'blockquote', 'strong', 'b', 'i', 'em', 'ul', 'ol', 'li', 'code', 'pre', 's', 'sub', 'sup', 'div']);
const omit = new Set(['script', 'style', 'iframe', 'object', 'template', 'svg', 'math', 'noscript']);

// Server component. Only the explicitly supported text elements make it into
// React. CMS styles, handlers and arbitrary attributes never reach the page.
function textNodes(nodes: Child[], depth = 0): ReactNode {
  if (depth > 64) return null;
  return nodes.map((node, key) => {
    if ('value' in node) return node.value;
    if (!('tagName' in node) || omit.has(node.tagName)) return null;
    const tag = node.tagName === 'h1' ? 'h2' : node.tagName;
    if (tag === 'br' || tag === 'hr') return createElement(tag, { key });
    const children = textNodes(node.childNodes, depth + 1);
    if (tag === 'a') {
      const href = node.attrs.find(attr => attr.name === 'href')?.value.trim();
      if (href && /^(https?:\/\/|mailto:|\/(?!\/)|#)/i.test(href) && !/[\\\s]/.test(href)) {
        return createElement('a', { key, href }, children);
      }
    }
    return createElement(allowed.has(tag) ? tag : Fragment, { key }, children);
  });
}

export function StoryText({ content }: { content?: string | null }) {
  if (!content) return null;
  if (!/<[a-z][^>]*>/i.test(content)) {
    return createElement('div', { className: 'story-text whitespace-pre-line' }, content);
  }
  return createElement('div', { className: 'story-text' }, textNodes(parseFragment(content).childNodes));
}
