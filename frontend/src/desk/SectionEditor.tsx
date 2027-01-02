'use client';
import { NoticeEditor } from './NoticeEditor';
import type { Notice } from '@/components/SiteNotice';
import { useState, useRef, useEffect } from 'react';
import { ArrowDown, ArrowUp, GripVertical, Monitor, Smartphone } from 'lucide-react';
import { Modal, Skeleton, Failure } from './Controls';
import { api, useDesk } from './client';
import styles from './Cms.module.css';

type Block = { key: string; title: string; subtitle: string; active: boolean };
type Layout = {
  notice:Notice;
  history: { blocks: Block[]; kind: string; due?: number; id: number; created_at: string }[];
  current: Block[];
  labels: Record<string, string>;
};
function Preview({ width, blocks, close }: { width: number; blocks: Block[]; close: () => void }) {
  const frame = useRef<HTMLIFrameElement>(null);
  const host = useRef<HTMLDivElement>(null);
  const [scale, resize] = useState(1),
    [ready, mark] = useState(false);
  useEffect(() => {
    function receive(event: MessageEvent) {
      const target = frame.current?.contentWindow;
      if (
        target &&
        event.origin === location.origin &&
        event.source === target &&
        event.data === 'homepage-ready'
      ) {
        target.postMessage({ layout: blocks }, location.origin);
        mark(true);
      }
    }
    window.addEventListener('message', receive, true);
    const observer = new ResizeObserver(([entry]) => resize(Math.min(1, entry.contentRect.width / width)));
    observer.observe(host.current!);
    return () => {
      observer.disconnect();
      window.removeEventListener('message', receive, true);
    };
  }, [blocks, width]);
  return (
    <Modal title="Homepage preview" wide close={close}>
      {!ready && <p role="status">Loading your preview…</p>}
      <div ref={host} className={styles.preview}>
        <iframe
          title="Unpublished homepage"
          src="/"
          sandbox="allow-scripts allow-same-origin"
          ref={frame}
          style={{
            width,
            height: 'calc(70dvh / ' + scale + ')',
            transform: 'scale(' + scale + ')',
            marginLeft: 'max(0px,calc((100% - ' + width + 'px) / 2))',
          }}
        />
      </div>
    </Modal>
  );
}

export default function SectionEditor() {
  const { can, toast, confirm } = useDesk();
  const edit = can('sections.edit');
  const [data, load] = useState<Layout>(),
    [error, fail] = useState(''),
    [retry, restart] = useState(0),
    [busy, wait] = useState(false);
  const [blocks, set] = useState<Block[]>([]),
    [revision, select] = useState(0),
    [dirty, mark] = useState(false),
    [width, preview] = useState(0);
  const [when, schedule] = useState('');
  const dragged = useRef<number | null>(null);
  function choose(layout: Layout, id: number) {
    const revision = layout.history.find((row) => Number(row.id) === id);
    select(Number(revision?.id || 0));
    set(revision?.blocks || layout.current);
    mark(false);
    fail('');
    const url = new URL(location.href);
    if (revision) url.searchParams.set('revision', String(id));
    else url.searchParams.delete('revision');
    history.replaceState(history.state, '', url);
  }
  useEffect(() => {
    let active = true;
    fail('');
    api<Layout>('/cms/sections')
      .then((layout) => {
        if (active) {
          load(layout);
          choose(layout, Number(new URLSearchParams(location.search).get('revision')));
        }
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, [retry]);
  if (!data) return error ? <Failure message={error} retry={() => restart((n) => n + 1)} /> : <Skeleton />;
  const pending = data.history[0]?.due;
  async function save(action: 'publish' | 'draft' | 'schedule') {
    const due = Math.floor(Date.parse(when) / 1000);
    if (action === 'schedule' && (!Number.isFinite(due) || due <= Date.now()/1000)) {
      fail('Choose a future date and time.');
      return;
    }
    if (pending && !(await confirm('This save cancels the previous schedule. Continue?'))) return;
    if (action === 'schedule' && !(await confirm('Publish this version on ' + new Date(when).toLocaleString() + '?'))) return;
    if (action === 'publish' && !(await confirm('Publish this layout on the public homepage?'))) return;
    fail('');
    wait(true);
    try {
      const response = await api<Layout>('/cms/sections', {
        action,
        due: action === 'schedule' ? due : undefined,
        blocks: Object.fromEntries(blocks.map((b) => [b.key, b])),
        version: Number(data?.history[0]?.id || 0),
      });
      load(response);
      schedule('');
      choose(response, action !== 'publish' ? Number(response.history[0].id) : 0);
      toast(action === 'schedule' ? 'Homepage scheduled.' : action === 'draft' ? 'Private draft saved.' : 'Published. Refresh the homepage in one minute.');
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  function change(i: number, patch: Partial<Block>) {
    set((prev) => prev.map((block, index) => (i === index ? { ...block, ...patch } : block)));
    mark(true);
  }
  function move(i: number, next: number) {
    if (!edit || busy || next === i) return;
    const list = [...blocks];
    list.splice(next, 0, ...list.splice(i, 1));
    const keys = list.map((b) => b.key);
    if (keys[0] !== 'hero' || keys.at(-1) !== 'contact' || keys.indexOf('services') > keys.indexOf('work')) {
      toast('Keep hero first, contact last and services before work.');
      return;
    }
    set(list);
    mark(true);
  }
  return (
    <div className="stack">
      <div className="row spread">
        <h1>Homepage editor</h1>
        <select
          className="field"
          disabled={busy}
          aria-label="Load revision"
          value={revision}
          onChange={async (e) => {
            const id = Number(e.target.value);
            if (!dirty || (await confirm('Discard your unsaved edits?'))) choose(data, id);
          }}
        >
          <option value={0}>Current homepage</option>
          {data.history.map((h) => (
            <option key={h.id} value={h.id}>
              #{h.id} · {h.kind} · {h.created_at}
            </option>
          ))}
        </select>
      </div>
      {edit && can('sections.publish') && data.notice && <NoticeEditor initial={data.notice} />}
      <p>Blank text keeps the original design. Reorder sections using the arrows or drag handle.</p>
      <div className="row">
        <button className="btn" onClick={() => preview(390)}>
          <Smartphone size={16} />
          Mobile preview
        </button>
        <button className="btn" onClick={() => preview(1280)}>
          <Monitor size={16} />
          Desktop preview
        </button>
        {edit && (
          <button className="btn" disabled={busy} onClick={() => save('draft')}>
            Save draft
          </button>
        )}
        {edit && can('sections.publish') && (
          <button className="btn primary" disabled={busy} onClick={() => save('publish')}>
            Publish layout
          </button>
        )}
        {dirty && <small role="status">Unsaved changes</small>}
      </div>
      {pending && <p role="status">Scheduled for {new Date(pending*1000).toLocaleString()}. Save a draft to cancel.</p>}
      {edit && can('sections.publish') && <div className="row">
        <label>Publish in your local time
          <input className="field" type="datetime-local" value={when} onChange={e => schedule(e.target.value)} />
        </label>
        <button className="btn" disabled={!when || busy} onClick={() => save('schedule')}>Schedule layout</button>
      </div>}
      {error && <p role="alert">{error}</p>}
      {blocks.map((block, index) => {
        const fixed = ['hero', 'contact'].includes(block.key),
          label = data.labels[block.key];
        return (
          <section
            key={block.key}
            className={'panel stack ' + styles.block}
            onDragOver={(e) => {
              if (dragged.current !== null) e.preventDefault();
            }}
            onDrop={(e) => {
              e.preventDefault();
              if (dragged.current !== null) move(dragged.current, index);
              dragged.current = null;
            }}
          >
            <div className="row spread">
              <label className={styles.check}>
                <input
                  type="checkbox"
                  disabled={!edit || busy}
                  checked={block.active}
                  onChange={(e) => change(index, { active: e.target.checked })}
                />
                {label}
              </label>
              {!fixed && edit && (
                <div className="row">
                  <span
                    draggable
                    onDragStart={(e) => {
                      dragged.current = index;
                      e.dataTransfer.setData('text/plain', block.key);
                    }}
                    onDragEnd={() => {
                      dragged.current = null;
                    }}
                  >
                    <GripVertical size={18} />
                  </span>
                  <button
                    className="icon-btn"
                    aria-label={label + ' up'}
                    disabled={busy || index === 1}
                    onClick={() => move(index, index - 1)}
                  >
                    <ArrowUp size={16} />
                  </button>
                  <button
                    className="icon-btn"
                    aria-label={label + ' down'}
                    disabled={busy || index === blocks.length - 2}
                    onClick={() => move(index, index + 1)}
                  >
                    <ArrowDown size={16} />
                  </button>
                </div>
              )}
            </div>
            {block.key !== 'marquee_tech' && (
              <div className={styles.grid}>
                <input
                  className="field"
                  disabled={!edit || busy}
                  maxLength={64}
                  name={'blocks[' + block.key + '][title]'}
                  aria-label={label + ' heading'}
                  placeholder="Heading"
                  value={block.title}
                  onChange={(e) => change(index, { title: e.target.value })}
                />
                {block.key !== 'reviews' && (
                  <input
                    className="field"
                    disabled={!edit || busy}
                    maxLength={180}
                    aria-label={label + ' description'}
                    placeholder="Description"
                    value={block.subtitle}
                    onChange={(e) => change(index, { subtitle: e.target.value })}
                  />
                )}
              </div>
            )}
          </section>
        );
      })}
      {!!width && <Preview width={width} blocks={blocks} close={() => preview(0)} />}
    </div>
  );
}
