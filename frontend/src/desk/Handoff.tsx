import { useState, useEffect } from 'react';
import { api, useDesk } from './client';
type Target = { target: number; elapsed: number; done: boolean };
type Work = {
  priority: string;
  tags: string;
  edit: boolean;
  assign: boolean;
  owner: number;
  ownerName: string;
  revision: number;
  presence: string;
  archived: string;
  flag: number;
  response: Target;
  resolution: Target;
  agents: { id: number; name: string; state: string }[];
  history: { name: string; action: string; body: string; created_at: string }[];
};
function Time({ title, data }: { title: string; data: Target }) {
  return (
    <small className={data.elapsed > data.target ? 'negative' : ''}>
      {title} · {data.done ? 'Completed' : data.elapsed > data.target ? 'Overdue' : 'Open'} · {data.elapsed}/
      {data.target} min
    </small>
  );
}
export function Handoff({
  channel,
  thread,
  owner,
  reload,
}: {
  channel: string;
  thread: string;
  owner?: number;
  reload: () => void;
}) {
  const { user, confirm } = useDesk();
  const [d, set] = useState<Work>(),
    [error, fail] = useState(''),
    [busy, wait] = useState(false),
    [refresh, refreshNow] = useState(0);
  const path = '/inbox/' + channel + '/work?thread=' + thread;
  useEffect(() => {
    let active = true;
    api(path)
      .then((row) => {
        if (active) set(row);
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, [path, owner, refresh]);
  async function save(action: string, value = '', tags = '') {
    if (!d || busy) return;
    if (action === 'transfer' && !(await confirm('Transfer this conversation to the selected teammate?')))
      return;
    wait(true);
    fail('');
    try {
      set(await api(path, { action, value, tags, revision: d.revision, previous: d.owner || 0 }));
      reload();
    } catch (e) {
      fail((e as Error).message);
      refreshNow((n) => n + 1);
    } finally {
      wait(false);
    }
  }
  if (!d) return <small>{error || 'Loading assignment…'}</small>;
  return (
    <div className="stack">
      {error && <p role="alert">{error}</p>}
      <label>
        My availability
        <select
          className="field"
          disabled={busy}
          value={d.presence}
          onChange={(e) => save('presence', e.target.value)}
        >
          <option value="" disabled>
            Set status
          </option>
          {['available', 'away', 'busy'].map((x) => (
            <option key={x}>{x}</option>
          ))}
        </select>
      </label>
      <strong>{d.ownerName || 'Unassigned'}</strong>
      {d.assign && (
        <>
          {channel !== 'chat' &&
            (!d.owner ? (
              <button className="btn" disabled={busy} onClick={() => save('claim')}>
                Claim
              </button>
            ) : (
              (d.owner === user.id || user.role === 'super_admin') && (
                <button className="btn" disabled={busy} onClick={() => save('release')}>
                  Release
                </button>
              )
            ))}
          <select
            className="field"
            aria-label="Transfer owner"
            disabled={busy}
            value=""
            onChange={(e) => save('transfer', e.target.value)}
          >
            <option value="" disabled>
              {d.owner ? 'Transfer to…' : 'Assign to…'}
            </option>
            {d.agents
              .filter((a) => a.id !== d.owner)
              .map((a) => (
                <option key={a.id} value={a.id}>
                  {a.name} · {a.state}
                </option>
              ))}
          </select>
        </>
      )}
      <div className="row">
        <button className="btn" disabled={busy} onClick={() => save(d.flag ? 'read' : 'unread')}>
          {d.flag ? 'Mark read' : 'Mark unread'}
        </button>
        {d.edit && (
          <button disabled={busy} className="btn" onClick={() => save(d.archived ? 'restore' : 'archive')}>
            {d.archived ? 'Restore' : 'Archive'}
          </button>
        )}
      </div>
      <Time title="First response" data={d.response} />
      <Time title="Resolution" data={d.resolution} />
      {d.edit && (
        <>
          <form
            className="stack"
            key={d.priority + d.tags}
            onSubmit={(e) => {
              e.preventDefault();
              const f = new FormData(e.currentTarget);
              save('organize', String(f.get('priority')), String(f.get('tags')));
            }}
          >
            <label>
              Priority
              <select className="field" name="priority" defaultValue={d.priority}>
                {['normal', 'high', 'urgent'].map((s) => (
                  <option key={s}>{s}</option>
                ))}
              </select>
            </label>
            <label>
              Tags
              <input className="field" name="tags" maxLength={150} defaultValue={d.tags} />
            </label>
            <button className="btn" disabled={busy}>
              Save priority & tags
            </button>
          </form>
          <form
            key={d.history.filter((h) => h.action === 'note').length}
            className="stack"
            onSubmit={(e) => {
              e.preventDefault();
              save('note', String(new FormData(e.currentTarget).get('note')));
            }}
          >
            <label>
              Internal note
              <textarea className="field" required maxLength={1500} name="note" />
            </label>
            <button disabled={busy} className="btn">
              Add private note
            </button>
          </form>
        </>
      )}
      <details>
        <summary>Staff history</summary>
        <button className="btn" onClick={() => refreshNow((n) => n + 1)}>
          Refresh
        </button>
        {d.history.map((h, i) => (
          <article key={i}>
            <strong>
              {h.name} · {h.action}
            </strong>
            <p>{h.body}</p>
            <small>{h.created_at}</small>
          </article>
        ))}
      </details>
    </div>
  );
}
