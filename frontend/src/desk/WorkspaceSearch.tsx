'use client';

import Link from 'next/link';
import { useEffect, useRef, useState } from 'react';
import { ArrowUpRight, FileText, History, type LucideIcon } from 'lucide-react';
import { api } from './client';
import { Empty, Modal } from './Controls';

type Result = { href: string; label: string; group: string };
type Page = { href: string; label: string; Icon: LucideIcon };

export function WorkspaceSearch({ pages, close }: { pages: Page[]; close: () => void }) {
  const [query, set] = useState('');
  const [results, list] = useState<Result[]>([]);
  const [loading, wait] = useState(true);
  const [error, fail] = useState(false);
  const [retry, refresh] = useState(0);
  const field = useRef<HTMLInputElement>(null);
  const links = useRef<HTMLDivElement>(null);
  const term = query.trim();
  const matches = pages.filter((page) => page.label.toLowerCase().includes(term.toLowerCase()));

  useEffect(() => {
    list([]);
    fail(false);
    if (term.length === 1) {
      wait(false);
      return;
    }
    let active = true;
    wait(true);
    const timer = setTimeout(
      () => {
        api<{ results: Result[] }>('/search?q=' + encodeURIComponent(term))
          .then((data) => {
            if (active) list(data.results);
          })
          .catch(() => {
            if (active) fail(true);
          })
          .finally(() => {
            if (active) wait(false);
          });
      },
      term ? 220 : 0,
    );
    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, [term, retry]);

  const RecordIcon = term ? FileText : History;
  return (
    <Modal title="Search workspace" close={close}>
      <div
        className="stack"
        onKeyDown={(event) => {
          if (event.nativeEvent.isComposing || event.altKey || event.ctrlKey || event.metaKey) return;
          const choices = Array.from(links.current?.querySelectorAll('a') || []);
          if (!choices.length) return;
          if (event.key === 'Enter' && event.target === field.current) {
            event.preventDefault();
            if (!loading || matches.some((p) => p.label.toLowerCase() === term.toLowerCase()))
              choices[0].click();
          }
          if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
          event.preventDefault();
          const index = choices.indexOf(event.target as HTMLAnchorElement);
          const next =
            index < 0 && event.key === 'ArrowUp'
              ? choices.length - 1
              : index + (event.key === 'ArrowDown' ? 1 : -1);
          (choices[next] || field.current)?.focus();
        }}
      >
        <input
          ref={field}
          data-initial-focus
          type="search"
          aria-label="Search"
          placeholder="Find a page or record"
          className="field"
          value={query}
          maxLength={90}
          onChange={(e) => set(e.target.value)}
        />
        <div ref={links} className="command-list">
          {loading && <small role="status">Looking for records…</small>}
          {error && (
            <button className="btn" onClick={() => refresh((n) => n + 1)}>
              Retry record search
            </button>
          )}
          {!!results.length && <h3>{term ? 'Records' : 'Recently opened'}</h3>}
          {results.map((record) => (
            <Link key={record.href} href={record.href} prefetch={false} onClick={close}>
              <RecordIcon />
              <span>{record.label}</span>
              <small>{record.group}</small>
            </Link>
          ))}
          {!!matches.length && <h3>Pages</h3>}
          {matches.map(({ label, href, Icon }) => (
            <Link key={href} href={href} prefetch={false} onClick={close}>
              <Icon />
              <span>{label}</span>
              <ArrowUpRight />
            </Link>
          ))}
          {!loading && !error && !matches.length && !results.length && (
            <Empty>
              {term.length < 2
                ? 'Type at least two characters to find records.'
                : 'No matching pages or records.'}
            </Empty>
          )}
        </div>
      </div>
    </Modal>
  );
}
