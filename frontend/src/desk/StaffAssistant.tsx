'use client';
import { useEffect, useState } from 'react';
import { Copy, FilePenLine } from 'lucide-react';
import { api, useDesk } from './client';
import { Modal } from './Controls';
import styles from './StaffAssistant.module.css';
type Match = { id: number; label: string };
type Choices = Record<string, [string, string]>;
export function StaffAssistant({ close }: { close: () => void }) {
  const { toast } = useDesk();
  const [options, load] = useState<Choices>({}),
    [type, choose] = useState(''),
    [q, search] = useState(''),
    [id, pick] = useState('');
  const [rows, list] = useState<Match[]>([]),
    [text, write] = useState(''),
    [busy, wait] = useState(false),
    [error, fail] = useState('');
  const analytics = type === 'analytics';
  useEffect(() => {
    let active = true;
    api<{ options: Choices }>('/assistant')
      .then(({ options }) => {
        if (active) {
          load(options);
          choose(Object.keys(options)[0] || '');
        }
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, []);
  useEffect(() => {
    if (!type || analytics) return;
    let active = true;
    const timer = setTimeout(
      () =>
        api<{ rows: Match[] }>('/assistant?' + new URLSearchParams({ type, q }))
          .then(({ rows }) => {
            if (active) {
              list(rows);
              pick(String(rows[0]?.id || ''));
            }
          })
          .catch((e) => {
            if (active) fail(e.message);
          }),
      180,
    );
    return () => {
      active = false;
      clearTimeout(timer);
    };
  }, [type, q, analytics]);
  function clear() {
    list([]);
    pick('');
    write('');
    fail('');
  }
  async function draft() {
    wait(true);
    fail('');
    try {
      write((await api<{ draft: string }>('/assistant', { type, id })).draft);
    } catch (e) {
      write('');
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <Modal title="Staff assistant" close={close}>
      <div className={'stack ' + styles.body}>
        <p>Prepare a local draft. Review facts and approvals in the original workspace before using it.</p>
        <label>
          Draft type
          <select
            className="field"
            disabled={busy}
            value={type}
            onChange={(e) => {
              clear();
              search('');
              choose(e.target.value);
            }}
          >
            {Object.entries(options).map(([key, [name]]) => (
              <option key={key} value={key}>
                {name}
              </option>
            ))}
          </select>
        </label>
        {type && !analytics && (
          <>
            <label>
              Find in {options[type][1]}
              <input
                className="field"
                value={q}
                disabled={busy}
                placeholder="Title or record ID"
                onChange={(e) => {
                  clear();
                  search(e.target.value);
                }}
              />
            </label>
            <label>
              Source record
              <select
                className="field"
                disabled={busy}
                value={id}
                onChange={(e) => {
                  pick(e.target.value);
                  write('');
                }}
              >
                {!rows.length && <option value="">No matching records</option>}
                {rows.map((row) => (
                  <option key={row.id} value={row.id}>
                    #{row.id} · {row.label}
                  </option>
                ))}
              </select>
            </label>
          </>
        )}
        {error && <p role="alert">{error}</p>}
        {!text ? (
          <button className="btn primary" disabled={busy || (!id && !analytics)} onClick={draft}>
            <FilePenLine size={16} />
            {busy ? 'Preparing…' : 'Prepare draft'}
          </button>
        ) : (
          <>
            <label>
              Editable draft
              <textarea rows={8} className="field" value={text} onChange={(e) => write(e.target.value)} />
            </label>
            <button
              className="btn primary"
              onClick={async () => {
                try {
                  await navigator.clipboard.writeText(text);
                  toast('Draft copied');
                } catch {
                  fail('Select the draft and copy it manually.');
                }
              }}
            >
              <Copy size={16} />
              Copy draft
            </button>
          </>
        )}
      </div>
    </Modal>
  );
}
