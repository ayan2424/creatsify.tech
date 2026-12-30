import { useState, useEffect } from 'react';
import { api, useDesk } from './client';
type Data = {
  files: { id: number }[];
  updates: {
    author: string;
    kind: string;
    created_at: string;
    body: string;
    name?: string;
    revision?: number;
  }[];
};
export function ProjectSharing({
  project,
  files,
  edit,
}: {
  project: number;
  files: { id: number; name?: string; revision?: number; decision: string }[];
  edit: boolean;
}) {
  const [data, set] = useState<Data>(),
    [issue, fail] = useState(''),
    [busy, wait] = useState(false);
  const { confirm } = useDesk();
  const path = '/portal-project?project=' + project;
  useEffect(() => {
    let active = true;
    api(path)
      .then((d) => {
        if (active) set(d);
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, [path]);
  async function save(kind: string, file?: number, body?: string) {
    if (
      !(await confirm(
        kind === 'hide'
          ? 'Remove this revision from the client portal?'
          : 'Publish this to all contacts of the linked client?',
      ))
    )
      return;
    wait(true);
    fail('');
    try {
      set(await api(path, { project, kind, file, body }));
    } catch (e) {
      fail((e as Error).message);
    } finally {
      wait(false);
    }
  }
  return (
    <details className="panel">
      <summary>Client portal · shared files and updates</summary>
      <div className="stack">
        {issue && <p role="alert">{issue}</p>}
        {data && edit && (
          <>
            <p>Only approved files from this page can be shared. Each revision starts private.</p>
            {files
              .filter((f) => f.decision === 'approved')
              .map((f) => {
                const shared = data.files.some((item) => item.id === f.id);
                return (
                  <div className="row spread" key={f.id}>
                    {f.name} v{f.revision}
                    <button
                      type="button"
                      className="btn"
                      disabled={busy}
                      onClick={() => save(shared ? 'hide' : 'share', f.id)}
                    >
                      {shared ? 'Stop sharing' : 'Share revision'}
                    </button>
                  </div>
                );
              })}
            <form
              className="stack"
              onSubmit={(e) => {
                e.preventDefault();
                save('update', undefined, String(new FormData(e.currentTarget).get('body')));
              }}
            >
              <textarea
                name="body"
                className="field"
                placeholder="Client-facing update"
                aria-label="Client-facing update"
                required
                maxLength={3000}
              />
              <button className="btn" disabled={busy}>
                Publish update
              </button>
            </form>
          </>
        )}
        {data?.updates.map((u, i) => (
          <div key={i}>
            <strong>
              {u.author} · {u.kind} {u.name && u.name + ' v' + u.revision}
            </strong>
            <small> {u.created_at}</small>
            <p>{u.body}</p>
          </div>
        ))}
      </div>
    </details>
  );
}
